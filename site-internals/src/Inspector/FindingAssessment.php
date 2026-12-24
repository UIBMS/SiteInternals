<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/class-source-context.php';

/** Source is data. Inspected PHPCS annotations never configure or disable the upstream engine. */
final class FindingAssessment
{
    const CATEGORIES=['security','wordpress','performance','maintainability','conventions','compatibility','php_validation'];
    const STATUSES=['confirmed','review','exception'];
    const LEVELS=['critical','high','moderate','low','informational'];

    public static function filters(): array
    {
        return array_merge(['all','error','warning'],array_map(static function($v){return 'category_'.$v;},self::CATEGORIES),
            array_map(static function($v){return 'status_'.$v;},self::STATUSES),
            array_map(static function($v){return 'severity_'.$v;},self::LEVELS));
    }

    public static function counts(): array
    {
        return array_fill_keys(array_slice(self::filters(),3),0);
    }

    public static function rowFilters(array $row): array
    {
        return ['all',$row['type'],'category_'.$row['category'],'status_'.$row['status'],'severity_'.$row['level']];
    }

    public static function category(string $code): string
    {
        if ($code==='UIBMS.PHP.Syntax') return 'php_validation';
        if (preg_match('/^WordPress\.WP\.Deprecated/i',$code)) return 'wordpress';
        if (preg_match('/PHPCompatibility|RemovedFunction|RemovedExtension|NewPHP|^Generic\.PHP\.[^.]*Deprecated/i',$code)) return 'compatibility';
        if (preg_match('/Security|Nonce|Sanitiz|EscapeOutput|PreparedSQL|Unescaped|ValidatedInput|Unsafe|Unserializ|RestrictedFunction|ForbiddenFunctions|DisallowRequest/i',$code)) return 'security';
        if (preg_match('/Performance|CronInterval|Cache|DirectDatabaseQuery|SlowDB|PostsPerPage|NoPaging|RemoteRequest/i',$code)) return 'performance';
        // Formatting/style observations belong to conventions, not WordPress API compliance.
        if (preg_match('/NamingConventions|FileName|LineLength|Formatting|Whitespace|WhiteSpace|Commenting|Documentation|Spacing|Indentation|MixedIndexes|MixedKeyTypes/i',$code)) return 'conventions';
        if (preg_match('/^(?:PEAR\.Functions\.FunctionCallSignature\.(?:SpaceAfterOpenBracket|SpaceBeforeCloseBracket)|Squiz\.ControlStructures\.ControlSignature\.(?:SpaceAfterKeyword|SpaceAfterCloseParenthesis|NewlineAfterOpenBrace|SpaceAfterCloseBrace)|Squiz\.Functions\.MultiLineFunctionDeclaration\.ContentAfterBrace|Universal\.Arrays\.DisallowShortArraySyntax\.Found|WordPress\.PHP\.YodaConditions\.NotYoda|Generic\.ControlStructures\.InlineControlStructure\.NotAllowed)$/D',$code)) return 'conventions';
        if (preg_match('/^UIBMS\.PHP\.|Maintainability|Complexity|Nesting|FunctionLength|Undefined|VariableAnalysis|DuplicateArrayKey|Unreachable|Invalid.*(Type|Return)|SyntaxError|DeadCode/i',$code)) return 'maintainability';
        return 'wordpress';
    }

    /** Parse only genuine PHP comments. Accept exact named rules with a rationale; never blanket suppression or phpcs:set. */
    private static function context(string $source): array
    {
        $annotations=[];$lines=[];$line=1;$occupied=[];
        foreach(token_get_all($source) as $token){
            $id=is_array($token)?$token[0]:0;$part=is_array($token)?$token[1]:$token;
            $end=$line+substr_count($part,"\n");
            if(in_array($id,[T_COMMENT,T_DOC_COMMENT],true)){
                if(strlen($part)<=8192){
                    foreach(explode("\n",$part) as $offset=>$comment){
                        if(preg_match('/^\s*(?:(?:\/\/|#|\/\*+|\*)\s*)?phpcs:enable\s*(?:\*\/)?\s*$/D',trim($comment))){$annotations[$line+$offset][]=['reset',''];continue;}
                        if(!preg_match('/^\s*(?:(?:\/\/|#|\/\*+|\*)\s*)?phpcs:(ignore|disable|enable)\s+([A-Za-z0-9_. ,]+?)(?:\s*--\s*(.+?))?\s*(?:\*\/)?\s*$/D',trim($comment),$m))continue;
                        $kind=$m[1];$reason=trim($m[3]??'');
                        if($kind!=='enable'&&strlen($reason)<12)continue;
                        // PHPCS ignores on a standalone comment apply to the following line;
                        // a trailing comment applies to its own line, never the next statement.
                        $at=$line+$offset;
                        if('ignore'===$kind&&!isset($occupied[$at]))++$at;
                        foreach(preg_split('/\s*,\s*/',trim($m[2])) as $rule)
                            if(preg_match($kind==='enable'?'/^[A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+){0,5}$/D':'/^[A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+){2,5}$/D',$rule))
                                $annotations[$at][]=[$kind,$rule];
                    }
                }
            }elseif(!in_array($id,[T_WHITESPACE,T_OPEN_TAG,T_CLOSE_TAG,T_INLINE_HTML],true)&&$line===$end){
                // Only token sequences on one physical line participate in the narrow contextual proofs.
                $lines[$line][]=[$id,$part];
                $occupied[$line]=true;
            }
            $line=$end;
        }
        return [$annotations,$lines];
    }

    private static function matches(string $code,string $rule): bool
    {
        return $code===$rule||strpos($code,$rule.'.')===0;
    }

    /** Narrow, independent, local evidence only. A comment never proves safety. */
    private static function exception(array $row,array $tokens): ?string
    {
        $code=$row['code'];$n=count($tokens);
        if($n>512)return null;
        $parts=array_column($tokens,1);
        // The serialized value is used directly as the sole data argument of a SHA-256 digest.
        // This is not a deserialization operation. Check the closing parentheses structurally.
        if($code==='WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize'){
            for($i=0;$i+6<$n;++$i){
                if($tokens[$i][0]!==T_STRING||strtolower($parts[$i])!=='hash'||($parts[$i+1]??'')!=='('||
                    !in_array($parts[$i+2]??'',['"sha256"',"'sha256'"],true)||($parts[$i+3]??'')!==','||
                    strtolower($parts[$i+4]??'')!=='serialize'||$tokens[$i+4][0]!==T_STRING||($parts[$i+5]??'')!=='('||
                    in_array($parts[$i-1]??'',['->','::','?->'],true))continue;
                $depth=1;
                for($p=$i+6;$p<$n;++$p){
                    if($tokens[$p][0]!==0)continue;
                    if($parts[$p]==='(')++$depth;
                    elseif($parts[$p]===')'&&--$depth===0){
                        if(($parts[$p+1]??'')===')'&&count(array_filter($parts,static function($s){return strtolower($s)==='serialize';}))===1)return 'hash_only_serialization';
                        break;
                    }
                }
            }
        }
        // A strict base64 decode is immediately converted into unsigned bytes, not executed.
        if($code==='WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode'){
            for($i=0;$i+8<$n;++$i){
                if($tokens[$i][0]!==T_STRING||$parts[$i]!=='unpack'||($parts[$i+1]??'')!=='('||
                    !in_array($parts[$i+2]??'',['"C*"',"'C*'"],true)||($parts[$i+3]??'')!==','||
                    ($parts[$i+4]??'')!=='base64_decode'||$tokens[$i+4][0]!==T_STRING||($parts[$i+5]??'')!=='('||
                    in_array($parts[$i-1]??'',['->','::','?->'],true))continue;
                // Require a direct variable or single literal array key and exact strict argument.
                $j=$i+6;
                if($tokens[$j][0]!==T_VARIABLE)continue;
                ++$j;
                if(($parts[$j]??'')==='['&&($tokens[$j+1][0]??null)===T_CONSTANT_ENCAPSED_STRING&&($parts[$j+2]??'')===']')$j+=3;
                if(array_slice($parts,$j,4)===[',','true',')',')']&&count(array_filter($parts,static function($s){return strtolower($s)==='base64_decode';}))===1)return 'strict_binary_unpack';
            }
        }
        return null;
    }

    private static function level(array $row,string $category): string
    {
        if($category==='php_validation')return 'high';
        if($category==='security'){
            if(preg_match('/NonceVerification\.Recommended|ReplacementsWrongNumber/',$row['code']))return 'moderate';
            return $row['type']==='error'?'high':'moderate';
        }
        if($category==='conventions')return 'low';
        return $row['type']==='error'?'moderate':'low';
    }

    /** Check whether this static observation is itself determinate, not whether an exploit is possible. */
    private static function confirmed(array $row,string $category): bool
    {
        if(in_array($row['code'],['UIBMS.PHP.Syntax','UIBMS.PHP.DuplicateArrayKey'],true))return true;
        if($category==='wordpress'&&in_array($row['code'],['WordPress.WP.I18n.MissingArg','WordPress.WP.I18n.TextDomainMismatch','WordPress.WP.I18n.NonSingularStringLiteralText'],true))return true;
        return $category==='conventions'&&preg_match('/^(?:WordPress|Generic|Squiz|PSR[0-9]+|PEAR|Universal|NormalizedArrays)\.(?:NamingConventions|Files\.LineLength|Files\.FileName|WhiteSpace|Formatting)\./',$row['code']);
    }

    /** Consolidate only equivalent observations across different profiles. Preserve original evidence. */
    public static function classify(string $source,array $rows,?Source_Context $context=null): array
    {
        if(!$rows)return [];
        $context=$context??new Source_Context($source);
        [$annotations,$lines]=false!==stripos($source,'phpcs:')?self::context($source):[[],[]];
        $ordered=array_keys($rows);
        usort($ordered,static function($a,$b)use($rows){return $rows[$a]['line']<=>$rows[$b]['line']?:$a<=>$b;});
        $events=array_keys($annotations);sort($events,SORT_NUMERIC);$active=[];$ignored=[];$cursor=0;$out=[];$groups=[];
        foreach($ordered as $index){
            $row=$rows[$index];$at=$row['line'];$code=$row['code'];
            while(isset($events[$cursor])&&$events[$cursor]<=$at){
                $event=$events[$cursor++];
                foreach($annotations[$event] as [$kind,$rule]){
                    if($kind==='reset')$active=[];
                    elseif($kind==='disable')$active[$rule]=true;
                    elseif($kind==='enable'){foreach(array_keys($active) as $enabled)if(self::matches($enabled,$rule))unset($active[$enabled]);}
                    elseif($event===$at)$ignored[$event][$rule]=true;
                }
            }
            foreach($ignored as $event=>$unused)if($event<$at-1)unset($ignored[$event]);
            $doc=false;
            foreach(array_keys($active+($ignored[$at]??[])) as $rule)if(self::matches($code,$rule)){$doc=true;break;}
            $row['category']=self::category($code);$row['level']=self::level($row,$row['category']);
            $row['documented']=$doc;
            $proof=$context->proof($row);
            if(!$proof&&$doc&&$context->legacy_proof_allowed($row))$proof=self::exception($row,$lines[$at]??[]);
            if(!$proof&&strpos($code,'UIBMS.PHPCompatibility.')===0&&($row['context_basis']??'')==='php_version_guard')$proof='php_version_guard';
            if ( ! $proof && 'UIBMS.PHPCompatibility.IntroducedFunction' === $code && 'wp_core_polyfill' === ( $row['context_basis'] ?? '' ) ) {
                $proof = 'wp_core_polyfill';
            }
            unset($row['context_basis']);
            $row['status']=$proof?'exception':(self::confirmed($row,$row['category'])?'confirmed':'review');
            if($proof)$row['level']='informational';
            $position=$context->position($row);
            $row['basis']=$proof??($row['status']==='confirmed'?'deterministic_static':($doc?'documented_review':($position!==null&&$row['category']==='security'&&$context->callback_context($position)?'wp_callback_review':'context_required')));
            $row['evidence']=[['type'=>$row['type'],'severity'=>$row['severity'],'column'=>$row['column'],'tab_width'=>$row['tab_width']??null,'profiles'=>$row['profiles'],'code'=>$code,'message'=>$row['message']]];
            // Same rule and exact source operation; normalize presentation only for
            // known one-observation-per-token rules. Preserve all original evidence.
            $semantic=in_array($code,['WordPress.Security.EscapeOutput.OutputNotEscaped','WordPress.Security.ValidatedSanitizedInput.InputNotSanitized','WordPress.Security.ValidatedSanitizedInput.MissingUnslash','WordPress.Security.NonceVerification.Missing','WordPress.Security.NonceVerification.Recommended'],true)&&$position!==null;
            $coordinate=$position!==null?'token:'.$position:'column:'.$row['column'].':'.(string)($row['tab_width']??'raw');
            $key=hash('sha256',$at."\0".$coordinate."\0".$code."\0".($semantic?'operation':$row['message']));
            $matched=false;$candidates=[];
            foreach($groups[$key]??[] as $prior){
                // No merging of multiple calls on the same line reported by the same profile.
                if(array_intersect($row['profiles'],$out[$prior]['profiles']))continue;
                // A nearby token can be a different expression on the same line.
                $candidates[]=$prior;
            }
            if(count($candidates)===1){
                $prior=$candidates[0];
                $out[$prior]['profiles']=array_values(array_unique(array_merge($out[$prior]['profiles'],$row['profiles'])));
                $out[$prior]['evidence'][]=$row['evidence'][0];
                $out[$prior]['documented']=$out[$prior]['documented']||$row['documented'];
                // Never let an exception hide a conflicting review or confirmed observation.
                $rank=['exception'=>0,'review'=>1,'confirmed'=>2];
                if($rank[$row['status']]>$rank[$out[$prior]['status']]){
                    $out[$prior]['status']=$row['status'];$out[$prior]['basis']=$row['basis'];$out[$prior]['level']=$row['level'];
                }
                if ( $out[$prior]['status'] === $row['status'] && array_search( $row['level'], self::LEVELS, true ) < array_search( $out[$prior]['level'], self::LEVELS, true ) ) {
                    $out[$prior]['level'] = $row['level'];
                    $out[$prior]['basis'] = $row['basis'];
                }
                if($row['type']==='error'&&$out[$prior]['type']!=='error'){
                    $out[$prior]['type']='error';$out[$prior]['column']=$row['column'];
                }
                $out[$prior]['severity']=max($out[$prior]['severity'],$row['severity']);
                $matched=true;
            }
            if(!$matched){$groups[$key][]=count($out);$out[]=$row;}
        }
        return $out;
    }
}
