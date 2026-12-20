<?php
namespace UIBMS\WPInternals\Diagnostics;
if (!defined('ABSPATH')) exit;

/** One explicitly requested anonymous public document; never load on public requests. */
final class Frontend
{
    const BODY_LIMIT = 524288;
    const ROW_LIMIT = 160;
    const PAGE_LIMIT = 50;

    public static function permitted(): bool
    {
        return current_user_can('manage_options') && current_user_can('view_site_health_checks')
            && (!is_multisite() || is_super_admin());
    }

    public static function pages(): array
    {
        return get_posts(array('post_type'=>'page','post_status'=>'publish','has_password'=>false,
            'numberposts'=>self::PAGE_LIMIT,'orderby'=>'ID','order'=>'DESC',
            'no_found_rows'=>true,'update_post_meta_cache'=>false,'update_post_term_cache'=>false));
    }

    private static function origin(array $p): string
    {
        if (!isset($p['scheme'],$p['host']) || !in_array(strtolower($p['scheme']),array('http','https'),true)
            || isset($p['user']) || isset($p['pass'])) return '';
        $scheme=strtolower($p['scheme']);
        return $scheme.'://'.strtolower($p['host']).':'.($p['port']??($scheme==='https'?443:80));
    }

    private static function target(string $choice,bool $optimizer=false): ?string
    {
        $url=home_url('/');
        if ($choice!=='home') {
            if (!preg_match('/\A[1-9][0-9]{0,9}\z/D',$choice)) return null;
            $allowed=false;
            if ($optimizer) {require_once dirname(__DIR__).'/Optimization/Settings.php';$allowed=\UIBMS\WPInternals\Optimization\Settings::page((int)$choice)!==null;}
            else foreach (self::pages() as $page) {
                if ((string)$page->ID===$choice && $page->post_status==='publish' && $page->post_password==='') {
                    $allowed=true; break;
                }
            }
            if (!$allowed) return null;
            $url=get_permalink((int)$choice);
        }
        if (!is_string($url)||strlen($url)>2048||preg_match('/[\x00-\x20\\\\]/',$url)) return null;
        $p=wp_parse_url($url);$home=wp_parse_url(home_url('/'));
        if (!is_array($p)||!is_array($home)||self::origin($p)===''||self::origin($p)!==self::origin($home)
            ||isset($p['fragment'])) return null;
        // Only native plain page permalinks may carry a query; no arbitrary action parameters.
        if (isset($p['query']) && ($optimizer||$choice==='home'||$p['query']!=='page_id='.$choice)) return null;
        return wp_http_validate_url($url) ? $url : null;
    }

    /** Resolve for reporting only. No asset network requests or arbitrary path reads. */
    private static function asset(string $raw,string $page,string $kind): array
    {
        if ($raw===''||strlen($raw)>2048||preg_match('/[\x00-\x20\\\\]/',$raw)) return array('label'=>'','source'=>'unknown','bytes'=>null,'key'=>'');
        $url=\WP_Http::make_absolute_url($raw,$page);
        $p=wp_parse_url($url);$origin=wp_parse_url($page);
        if (!is_array($p)||!is_array($origin)||self::origin($p)==='') return array('label'=>'','source'=>'unknown','bytes'=>null,'key'=>'');
        $same=self::origin($p)===self::origin($origin);$path=$p['path']??'/';
        $key=hash('sha256',self::origin($p).$path.'?'.($p['query']??''));
        if (!$same) return array('label'=>substr($p['host'],0,253),'source'=>'external','bytes'=>null,'key'=>$key);
        $label=substr($path,0,320);
        $roots=array(
            array(plugins_url('/'),WP_PLUGIN_DIR,'plugin'),
            array(get_theme_root_uri(),get_theme_root(),'theme'),
            array(includes_url('/'),ABSPATH.WPINC,'core'),
        );
        foreach ($roots as $root) {
            $prefix=wp_parse_url($root[0]);
            if (!is_array($prefix)||self::origin($prefix)!==self::origin($p)) continue;
            $base=rtrim($prefix['path']??'/','/').'/';
            if (strpos($path,$base)!==0) continue;
            $relative=rawurldecode(substr($path,strlen($base)));
            // Restrict to ordinary CSS/JS files under known WordPress asset directories.
            if (!preg_match('/\A[A-Za-z0-9_@.\/-]{1,320}\z/D',$relative)
                ||preg_match('~(?:^|/)(?:\.|\.\.)(?:/|$)~',$relative)
                ||!preg_match($kind==='stylesheet'?'~\.css$~i':'~\.(?:js|mjs)$~i',$relative)) break;
            $dir=realpath($root[1]);$file=$dir===false?false:realpath($dir.DIRECTORY_SEPARATOR.$relative);
            $bytes=null;
            if ($file!==false && strpos($file,$dir.DIRECTORY_SEPARATOR)===0 && is_file($file) && is_readable($file)) {
                $n=@filesize($file);if (is_int($n)&&$n>=0) $bytes=$n;
            }
            return array('label'=>$label,'source'=>$root[2],'bytes'=>$bytes,'key'=>$key);
        }
        return array('label'=>$label,'source'=>'local','bytes'=>null,'key'=>$key);
    }

    public static function inspect(string $choice,bool $includeCandidates=false): array
    {
        if (!self::permitted()) return array('error'=>'restricted');
        if (!class_exists('DOMDocument')||!class_exists('WP_Http')) return array('error'=>'parser');
        $url=self::target($choice,$includeCandidates);
        if ($url===null) return array('error'=>'target');
        // One anonymous validated HTTP request; do not follow redirects, forward cookies or fetch assets.
        $start=microtime(true);
        $response=wp_safe_remote_get($url,array('timeout'=>5,'redirection'=>0,
            'limit_response_size'=>self::BODY_LIMIT+1,'sslverify'=>true,'cookies'=>array(),
            'headers'=>array('Accept'=>'text/html','Accept-Encoding'=>'identity')));
        if (is_wp_error($response)) return array('error'=>'http');
        $status=(int)wp_remote_retrieve_response_code($response);
        $type=wp_remote_retrieve_header($response,'content-type');
        $body=wp_remote_retrieve_body($response);
        if ($status!==200||!is_string($type)||stripos($type,'text/html')!==0||!is_string($body)||$body==='') return array('error'=>'http');
        if (strlen($body)>self::BODY_LIMIT) return array('error'=>'limit');
        $result=self::parse($body,$url,$includeCandidates);
        $result['html_bytes']=strlen($body);$result['request_ms']=(int)round((microtime(true)-$start)*1000);
        return $result;
    }

    /** Label inline blocks without returning their executable content or data values.
     * Recognize only bounded, fixed signatures; document IDs are evidence, not proof of ownership.
     */
    private static function inlineIdentity(\DOMElement $node,string $kind,string $id): array
    {
        $code=$node->textContent;
        $sample=substr($code,0,4096);
        $type=strtolower(trim($node->getAttribute('type')));
        $label=$kind==='stylesheet'?__('Inline CSS','site-internals'):__('Inline JavaScript','site-internals');
        $signature='';
        if ($kind==='stylesheet') {
            if (preg_match('/\A\s*:root\s*\{/',$sample)) $signature=__('Root CSS variables','site-internals');
            elseif (preg_match('/\A\s*((?:[.#][A-Za-z_][A-Za-z0-9_-]{0,64}|body|html))\s*[{,]/',$sample,$match)) $signature=sprintf(__('Selector %s','site-internals'),$match[1]);
        } else {
            if ($type==='application/ld+json') $label=__('Structured data (JSON-LD)','site-internals');
            elseif ($type==='application/json') $label=__('Embedded JSON data','site-internals');
            elseif ($type==='importmap') $label=__('JavaScript import map','site-internals');
            elseif ($type==='speculationrules') $label=__('Speculative loading rules','site-internals');
            elseif ($type==='module') $label=__('Inline JavaScript module','site-internals');
            elseif (!in_array($type,array('','text/javascript','application/javascript'),true)) $label=__('Embedded script data','site-internals');
            elseif (preg_match('/\b(?:gtag\s*\(|dataLayer\b)/',$sample)) $signature=__('Analytics / tag data','site-internals');
            elseif (preg_match('/\bwp\.i18n\.setLocaleData\s*\(/',$sample)) $signature=__('WordPress translations','site-internals');
            elseif (preg_match('/\bwp\.apiFetch\b/',$sample)) $signature=__('WordPress API configuration','site-internals');
            elseif (preg_match('/\b(?:wpEmojiSettings|_wpemojiSettings)\b/',$sample)) $signature=__('WordPress emoji configuration','site-internals');
            elseif (preg_match('/\b(?:jQuery|\$)\s*\(/',$sample)) $signature=__('jQuery script','site-internals');
        }
        // Never expose arbitrary code, JSON contents, credentials, or query strings.
        $fingerprint=substr(hash('sha256',$code),0,12);
        return array('title'=>$label,'signature'=>$signature,'fingerprint'=>$fingerprint,'identifier'=>$id);
    }

    private static function parse(string $body,string $url,bool $includeCandidates=false): array
    {
        $doc=new \DOMDocument();
        // NONET, no entity expansion or DTD loading. Never render remote markup.
        if (!@$doc->loadHTML($body,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) return array('error'=>'parser');
        $xpath=new \DOMXPath($doc);
        $nodes=$xpath->query('//script|//style|//link[contains(concat(" ",normalize-space(translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"))," ")," stylesheet ")]');
        if ($nodes===false) return array('error'=>'parser');
        $rows=array();$seen=array();$duplicates=0;$inline=0;$known=0;$unknown=0;
        // Base tags change relative resource resolution; report those as unknown instead of guessing.
        $hasBase=$doc->getElementsByTagName('base')->length>0;
        foreach ($nodes as $node) {
            if (count($rows)>=self::ROW_LIMIT) break;
            $tag=$node->nodeName;$kind=$tag==='script'?'script':'stylesheet';
            $raw=$node->getAttribute($tag==='script'?'src':'href');
            $mode=array();
            foreach (array('async','defer','nomodule') as $flag) if ($node->hasAttribute($flag)) $mode[]=$flag;
            if ($node->getAttribute('type')==='module') $mode[]='module';
            if ($tag==='script' && $node->hasAttribute('type') && !in_array(strtolower(trim($node->getAttribute('type'))),array('','module','text/javascript','application/javascript'),true)) $mode[]='nonstandard-type';
            $id=$node->getAttribute('id');$handle=preg_match('/\A[A-Za-z0-9_.-]{1,100}\z/D',$id)?$id:'';
            if (($tag==='script'&&!$node->hasAttribute('src'))||$tag==='style') {
                $size=strlen($node->textContent);$inline+=$size;
                $asset=array('label'=>'','source'=>'inline','bytes'=>$size,'key'=>'');
            } else {
                $asset=$hasBase&&!preg_match('~^https?://~i',$raw)?array('label'=>'','source'=>'unknown','bytes'=>null,'key'=>''):self::asset($raw,$url,$kind);
                if ($asset['bytes']===null) ++$unknown;
                elseif (!isset($seen[$asset['key']])) $known+=$asset['bytes'];
            }
            $duplicate=$asset['key']!==''&&isset($seen[$asset['key']]);
            if ($duplicate) ++$duplicates;
            if ($asset['key']!=='') $seen[$asset['key']]=true;
            unset($asset['key']);
            if ($includeCandidates && $raw!=='' && strlen($raw)<=512 && (!$hasBase||preg_match('~^https?://~i',$raw))) {
                $resolved=\WP_Http::make_absolute_url($raw,$url);
                $parts=wp_parse_url($resolved);
                if (is_array($parts)&&self::origin($parts)!=='') {
                    // External results expose only HTTPS origins, never queries or paths.
                    if ($asset['source']==='external'&&($parts['scheme']??'')==='https'&&!isset($parts['port'])) $asset['candidate']='https://'.strtolower($parts['host']);
                    elseif ($asset['source']!=='inline'&&$asset['source']!=='unknown'&&in_array($kind,array('stylesheet','script'),true)) $asset['candidate']=$resolved;
                }
            }
            if ($includeCandidates&&$asset['source']==='inline') $asset['identity']=self::inlineIdentity($node,$kind,$handle);
            $rows[]=array_merge($asset,array('kind'=>$kind,'handle'=>$handle,'mode'=>implode(', ',$mode),'duplicate'=>$duplicate));
        }
        return array('rows'=>$rows,'total'=>$nodes->length,'duplicates'=>$duplicates,'inline_bytes'=>$inline,
            'known_bytes'=>$known,'unknown'=>$unknown,'base'=>$hasBase);
    }
}
