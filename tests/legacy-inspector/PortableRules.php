<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;

/**
 * Small, deterministic lexical checks referencing selected WPCS 3.4.1 and
 * Plugin Check 2.2.0 review rules. This is intentionally NOT PHPCS or its
 * full contextual/data-flow interpretation. Every code is prefixed Portable.
 * Upstream source, rule definitions and notices: inspector-engine/official-sources.tar.gz.
 * WPCS (MIT), PHPCS (BSD-3-Clause), Plugin Check (GPL-2.0-or-later).
 */
final class PortableRules
{
    private static function groups(): array
    {
        return array(
            array('WordPress.PHP.DevelopmentFunctions.error_log','warning',5,array('error_log','var_dump','var_export','print_r','trigger_error','set_error_handler','debug_backtrace','debug_print_backtrace','wp_debug_backtrace_summary'),
                '%s() found. Debug code should not normally be used in production.',array('wpcs','plugin_check')),
            array('WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure','warning',5,array('error_reporting','phpinfo'),'%s() can lead to full path disclosure.',array('wpcs','plugin_check')),
            array('WordPress.PHP.DiscouragedPHPFunctions.serialize','warning',5,array('serialize','unserialize'),'%s() uses PHP serialization. Review object injection risk and whether JSON is appropriate.',array('wpcs')),
            array('WordPress.PHP.DiscouragedPHPFunctions.urlencode','warning',5,array('urlencode'),'%s() is discouraged; review whether rawurlencode() is appropriate.',array('wpcs')),
            array('WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration','warning',5,array('error_reporting','ini_restore','apache_setenv','putenv','set_include_path','restore_include_path','magic_quotes_runtime','set_magic_quotes_runtime','dl'),'%s() found. Changing configuration values at runtime is strongly discouraged.',array('wpcs')),
            array('WordPress.PHP.DiscouragedPHPFunctions.system_calls','warning',5,array('exec','passthru','proc_open','shell_exec','system','popen'),'%s() found. PHP system calls are often disabled by server admins.',array('wpcs')),
            array('WordPress.PHP.DiscouragedPHPFunctions.obfuscation','warning',5,array('base64_decode','base64_encode','convert_uudecode','convert_uuencode','str_rot13'),'%s() can be used to obfuscate code which is strongly discouraged. Please verify that the function is used for benign reasons.',array('wpcs')),
            array('WordPress.WP.DiscouragedFunctions.query_posts','warning',5,array('query_posts'),'%s() is discouraged. Use WP_Query instead.',array('wpcs','plugin_check')),
            array('WordPress.WP.DiscouragedFunctions.wp_reset_query','warning',5,array('wp_reset_query'),'%s() is discouraged. Use wp_reset_postdata() instead.',array('wpcs','plugin_check')),
            array('WordPress.WP.AlternativeFunctions.json_encode','warning',5,array('json_encode'),'%s() is discouraged. Use wp_json_encode() instead.',array('wpcs')),
            array('WordPress.WP.AlternativeFunctions.parse_url','warning',5,array('parse_url'),'%s() is discouraged because of inconsistency in the output across PHP versions; use wp_parse_url() instead.',array('wpcs')),
            array('WordPress.WP.AlternativeFunctions.unlink','warning',5,array('unlink'),'%s() is discouraged. Use wp_delete_file() to delete a file.',array('wpcs')),
            array('WordPress.WP.AlternativeFunctions.rename','warning',5,array('rename'),'%s() is discouraged. Use WP_Filesystem::move() to rename a file.',array('wpcs'))
        );
    }

    private static function emptyToken($token): bool
    {return is_array($token)&&in_array($token[0],array(T_WHITESPACE,T_COMMENT,T_DOC_COMMENT),true);}

    private static function code($token)
    {return is_array($token)?$token[0]:$token;}

    private static function isCallableToken($token): bool
    {
        if(!is_array($token))return false;
        return $token[0]===T_STRING||(defined('T_NAME_FULLY_QUALIFIED')&&$token[0]===constant('T_NAME_FULLY_QUALIFIED'));
    }

    public static function scan(string $data,string $file,callable $emit,callable $budget,?array $cursor=null,?callable $pause=null): ?array
    {
        $tokens=token_get_all($data);
        $rules=array();
        foreach(self::groups() as $g)foreach($g[3] as $name)$rules[$name][]=$g;
        $forbidden=array_fill_keys(array('move_uploaded_file','passthru','proc_open','create_function','str_rot13','_cleanup_header_comment','_get_plugin_data_markup_translate','_transition_post_status','_wp_post_revision_fields','do_shortcode_tag','get_post_type_labels','wp_get_sidebars_widgets','wp_get_widget_defaults'),true);
        $database=array_fill_keys(array('mysql_connect','mysql_pconnect','mysql_query','mysql_unbuffered_query','mysql_real_escape_string','mysql_select_db','mysql_close','mysqli_connect','mysqli_real_connect','mysqli_query','mysqli_multi_query','mysqli_prepare','mysqli_execute','mysqli_real_escape_string','mysqli_select_db','mysqli_close','mysqli_stmt_execute','mysqli_stmt_prepare','mysqli_fetch_assoc','mysqli_fetch_array','mysqli_fetch_row'),true);
        $discouraged=array_fill_keys(array('set_time_limit','ini_set','ini_alter','dl'),true);
        // Rule references, not official findings or a security verdict.
        $send=static function(string $code,string $type,int $severity,string $message,array $profiles,int $line,int $column)use($emit,$file): bool {
            return $emit(array('file'=>$file,'line'=>$line,'column'=>$column,'code'=>'Portable.'.$code,
                'type'=>$type,'severity'=>$severity,'message'=>$message,'profiles'=>$profiles));
        };
        if($cursor===null&&substr($data,0,3)==="\xef\xbb\xbf"&&!$send('Generic.Files.ByteOrderMark.Found','error',7,
            'The file contains a UTF-8 byte order mark (BOM).',array('wpcs','plugin_check'),1,1))return null;
        $line=1;$column=1;$previous=null;$previous2=null;$count=count($tokens);$attribute=0;$backtick=false;
        $start=0;
        if($cursor!==null){
            $start=$cursor['i'];$line=$cursor['line'];$column=$cursor['column'];$previous=$cursor['previous'];
            $previous2=$cursor['previous2'];$attribute=$cursor['attribute'];$backtick=$cursor['backtick'];
        }
        $skipCall=array(T_FUNCTION,T_CONST,T_NEW,T_AS,T_OBJECT_OPERATOR,T_DOUBLE_COLON,T_PUBLIC,T_PROTECTED,T_PRIVATE,T_INSTEADOF,T_USE);
        if(defined('T_NULLSAFE_OBJECT_OPERATOR'))$skipCall[]=constant('T_NULLSAFE_OBJECT_OPERATOR');
        for($i=$start;$i<$count;++$i){
            if($i>$start&&$pause!==null&&$pause())return array('i'=>$i,'line'=>$line,'column'=>$column,
                'previous'=>$previous,'previous2'=>$previous2,'attribute'=>$attribute,'backtick'=>$backtick);
            if(($i&255)===0)$budget();
            $token=$tokens[$i];$kind=self::code($token);$value=is_array($token)?$token[1]:$token;
            $atLine=$line;$atColumn=$column;
            $newlines=substr_count($value,"\n");
            if($newlines){$line+=$newlines;$column=strlen($value)-strrpos($value,"\n");}else $column+=strlen($value);
            if(self::emptyToken($token))continue;
            if(defined('T_ATTRIBUTE')&&$kind===constant('T_ATTRIBUTE')){$attribute=1;}
            elseif($attribute&&$kind==='[')++$attribute;
            elseif($attribute&&$kind===']')--$attribute;
            elseif(!$attribute){
                if($kind===T_EVAL&&!$send('Generic.PHP.ForbiddenFunctions.Found','error',7,'The use of function eval() is forbidden.',array('plugin_check'),$atLine,$atColumn))return null;
                if($kind===T_GOTO&&!$send('Generic.PHP.DiscourageGoto.Found','error',7,'The "goto" language construct should not be used.',array('wpcs','plugin_check'),$atLine,$atColumn))return null;
                if($kind===chr(96)){
                    $backtick=!$backtick;
                    if($backtick&&!$send('Generic.PHP.BacktickOperator.Found','error',7,'Use of the backtick operator is forbidden.',array('wpcs','plugin_check'),$atLine,$atColumn))return null;
                }
                if($kind===T_OPEN_TAG_WITH_ECHO&&!$send('Generic.PHP.DisallowShortOpenTag.EchoFound','error',7,'Short echo tags are discouraged by the WordPress coding standard.',array('wpcs','plugin_check'),$atLine,$atColumn))return null;
                if($kind===T_START_HEREDOC&&strpos($value,"<<<'")!==0&&!$send('PluginCheck.CodeAnalysis.Heredoc.NotAllowed','error',7,'Use of heredoc syntax (<<<) is not allowed; use standard strings or inline HTML instead.',array('plugin_check'),$atLine,$atColumn))return null;
                if(self::isCallableToken($token)&&!in_array($previous,$skipCall,true)){
                    $name=strtolower(ltrim($value,'\\'));
                    if(strlen($name)>80||!preg_match('/\A[a-z_][a-z0-9_]*\z/D',$name)){$previous2=$previous;$previous=$kind;continue;}
                    // PHP 7.4 emits a separate namespace separator; skip qualified names.
                    $qualified=$previous===T_NS_SEPARATOR&&$previous2===T_STRING;
                    $reference=$previous==='&'||(is_int($previous)&&strpos(token_name($previous),'T_AMPERSAND_')===0);
                    $declaration=$reference&&$previous2===T_FUNCTION;
                    if(!$qualified&&!$declaration&&($previous!==T_NS_SEPARATOR||!in_array($previous2,$skipCall,true))){
                        if(isset($rules[$name])||isset($forbidden[$name])||isset($discouraged[$name])||isset($database[$name])){
                            $j=$i+1;while($j<$count&&self::emptyToken($tokens[$j]))++$j;
                            if($j<$count&&$tokens[$j]==='('){
                                // First-class callable reference foo(...) is not a call.
                                $k=$j+1;while($k<$count&&self::emptyToken($tokens[$k]))++$k;
                                $ellipsis=$k<$count&&self::code($tokens[$k])===T_ELLIPSIS;
                                if(!$ellipsis){
                                    foreach($rules[$name]??array() as $g)
                                        if(!$send($g[0].'_'.$name,$g[1],$g[2],sprintf($g[4],$name),$g[5],$atLine,$atColumn))return null;
                                    if(isset($forbidden[$name])&&!$send('Generic.PHP.ForbiddenFunctions.Found','error',7,'The use of function '.$name.'() is forbidden.',array('plugin_check'),$atLine,$atColumn))return null;
                                    if(isset($discouraged[$name])&&!$send('Squiz.PHP.DiscouragedFunctions.Discouraged','warning',5,'The use of function '.$name.'() is discouraged.',array('plugin_check'),$atLine,$atColumn))return null;
                                    if(isset($database[$name])&&
                                        !$send('WordPress.DB.RestrictedFunctions.mysql_'.$name,'error',7,'Direct database function '.$name.'() found. Review the WordPress database abstraction API.',array('wpcs','plugin_check'),$atLine,$atColumn))return null;
                                }
                            }
                        }
                    }
                }
                if($kind===T_ECHO||$kind===T_PRINT||$kind===T_OPEN_TAG_WITH_ECHO){
                    $j=$i+1;while($j<$count&&self::emptyToken($tokens[$j]))++$j;
                    if($j<$count&&$tokens[$j]==='('){++$j;while($j<$count&&self::emptyToken($tokens[$j]))++$j;}
                    if($j<$count&&self::code($tokens[$j])===T_VARIABLE&&in_array($tokens[$j][1],array('$_GET','$_POST','$_REQUEST','$_COOKIE','$_SERVER'),true)&&
                        !$send('SiteInternals.DirectRequestOutputReview','warning',5,'Direct output of a request variable found. Review validation and context-appropriate escaping.',array('wpcs'),$atLine,$atColumn))return null;
                }
            }
            $previous2=$previous;$previous=$kind;
        }
        return null;
    }
}

