<?php
/**
 * Core function check definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
exit; }
require_once __DIR__.'/engine.php';

/** Fixed synthetic native operations; no arbitrary invocation or rendering. */
final class CoreFunctionCheck implements Check
{
    const LOCAL=array('function.json','function.serialization','function.text_html','function.blocks','function.shortcode','function.url_date','function.metadata');
    const CACHE='function.cache';
    const MEDIA='function.media';
    /**
     * Id.
     *
     * @var mixed
     */
    private $id;
    /**
     * Initialize the instance.
     *
     * @param string $id Id.
     * @throws \InvalidArgumentException On failure.
     */
    public function __construct(string $id)
    {
        if (!in_array( $id,array_merge( self::LOCAL,array(self::CACHE,self::MEDIA) ),true )) {
throw new \InvalidArgumentException( 'Unknown function test' );
        }
        $this->id=$id;
    }
    /**
     * Id.
     *
     * @return string
     */
    public function id(): string {
return $this->id;}
    /**
     * Available.
     *
     * @return bool
     */
    public function available(): bool
    {
        $required=array(
            'function.json'=>array('wp_json_encode','json_decode'),
            'function.serialization'=>array('maybe_serialize','maybe_unserialize'),
            'function.text_html'=>array('sanitize_text_field','esc_html','wp_kses','wp_check_invalid_utf8'),
            'function.blocks'=>array('parse_blocks','serialize_blocks'),
            'function.shortcode'=>array('shortcode_parse_atts'),
            'function.url_date'=>array('wp_parse_url','add_query_arg','wp_date'),
            'function.metadata'=>array('get_option','get_post_type_object','post_type_supports'),
            self::CACHE=>array('wp_cache_add','wp_cache_get','wp_cache_delete','wp_using_ext_object_cache'),
            self::MEDIA=>array('wp_get_image_editor','wp_image_editor_supports','is_wp_error','wp_getimagesize'),
        );
        foreach ($required[$this->id] as $fn) {
if (!function_exists( $fn )) {
return false;
        }
        }
        return true;
    }
    /**
     * Result.
     *
     * @param string $status Status.
     * @param string $code Code.
     * @param array  $evidence Evidence.
     * @param float  $started Started (monotonic ms).
     * @return Finding
     */
    private function result(string $status,string $code,array $evidence,float $started): Finding
    {
        $evidence['duration_ms']=round( min( 60000,max( 0,CoreConfig::monotonic_ms()-$started ) ),3 );
        return new Finding(
            $this->id,
            $status,
            $code,
            'wordpress_function_test',
            'site',
            in_array( $status,array('healthy','warning','information'),true )?'limited':'unknown',
            $evidence
        );
    }
    /**
     * Round trip.
     *
     * @param bool $ok Ok.
     * @param float $start Start (monotonic ms).
     * @return Finding
     */
    private function round_trip(bool $ok,float $start): Finding
    {
return $this->result( $ok?'healthy':'warning',$ok?'function_test_observed':'function_test_mismatch',array('matched'=>$ok),$start );}
    /**
     * Run.
     *
     * @throws \LogicException On failure.
     * @return Finding
     */
    public function run(): Finding
    {
        $start=CoreConfig::monotonic_ms();
        $fixture=array('n'=>7,'text'=>"UIBMS \xc3\xa9",'flag'=>true,'items'=>array(0,null,false));
        switch ($this->id) {
            case 'function.json':
                $encoded=wp_json_encode( $fixture );
                return $this->round_trip( is_string( $encoded )&&strlen( $encoded )<=512&&json_decode( $encoded,true,8 )===$fixture&&json_last_error()===JSON_ERROR_NONE,$start );
            case 'function.serialization':
                $encoded=maybe_serialize( $fixture );
                // Deserialize only the exact serialization of our fixed array.
                // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Verify the native WordPress serialization result against the known primitive fixture.
                return $this->round_trip( is_string( $encoded )&&strlen( $encoded )<=512&&serialize( $fixture ) === $encoded&&maybe_unserialize( $encoded )===$fixture,$start );
            case 'function.text_html':
                $plain="UIBMS \xc3\xa9";
                $escaped=esc_html( 'A < B & C' );
                $clean=wp_kses( '<p><strong>Test</strong><span onclick="x">safe</span></p>',array('p'=>array(),'strong'=>array(),'span'=>array()) );
                $ok=wp_check_invalid_utf8( $plain )===$plain&&sanitize_text_field( '  <b>'.$plain."</b>\n value  " )===$plain.' value'
                    &&'A &lt; B &amp; C' === $escaped&&'<p><strong>Test</strong><span>safe</span></p>' === $clean;
                return $this->round_trip( $ok,$start );
            case 'function.blocks':
                $html="<!-- wp:paragraph -->\n<p>Test</p>\n<!-- /wp:paragraph --><!-- wp:heading {\"level\":3} -->\n<h3>Title</h3>\n<!-- /wp:heading -->";
                $blocks=parse_blocks( $html );
                if (!is_array( $blocks )||count( $blocks )!==2) {
return $this->round_trip( false,$start );
                }
                if (($blocks[0]['blockName']??null)!=='core/paragraph'||($blocks[1]['blockName']??null)!=='core/heading'||($blocks[1]['attrs']['level']??null)!==3) {
return $this->round_trip( false,$start );
                }
                $serialized=serialize_blocks( $blocks );
                return $this->round_trip( is_string( $serialized )&&strlen( $serialized )<=2048&&parse_blocks( $serialized )===$blocks,$start );
            case 'function.shortcode':
                $atts=shortcode_parse_atts( 'name="alpha" count="2" enabled="yes"' );
                return $this->round_trip( array('name'=>'alpha','count'=>'2','enabled'=>'yes') === $atts,$start );
            case 'function.url_date':
                $url='https://example.invalid/path?x=1';
                $parts=wp_parse_url( $url );
                $new=add_query_arg( 'sample','2',$url );
                $ok=is_array( $parts )&&($parts['scheme']??null)==='https'&&($parts['host']??null)==='example.invalid'
                    &&($parts['path']??null)==='/path'&&($parts['query']??null)==='x=1'
                    &&'https://example.invalid/path?x=1&sample=2' === $new
                    &&wp_date( 'Y-m-d H:i:s',946684800,new \DateTimeZone( 'UTC' ) )==='2000-01-01 00:00:00';
                return $this->round_trip( $ok,$start );
            case 'function.metadata':
                $option=get_option( 'blog_public',null );
                $known=in_array( $option,array(0,1,'0','1',false,true),true );
                $type=get_post_type_object( 'post' );
                $registered=is_object( $type )&&isset( $type->name )&&'post' === $type->name;
                $support=post_type_supports( 'post','title' );
                return $this->result(
                    $known&&$registered&&is_bool( $support )?'information':'not_verified',
                    $known&&$registered&&is_bool( $support )?'function_test_metadata_observed':'function_test_metadata_unverified',
                    array('option_shape_known'=>$known,'post_type_registered'=>$registered,'title_support_observed'=>is_bool( $support )),
                    $start
                );
            case self::CACHE:
                return $this->cache( $start );
            case self::MEDIA:
                return $this->media( $start );
        }
        throw new \LogicException( 'Unreachable function test' );
    }
    /**
     * Cache.
     *
     * @param float $start Start.
     * @return Finding
     */
    private function cache(float $start): Finding
    {
        $group='uibms_wpi_function_probe';
$key='probe_'.bin2hex( random_bytes( 16 ) );
        $value=array('probe'=>7,'flag'=>true);
        $added=false;
$matched=false;
$read=false;
$clean=false;
$error=false;
        $external=(bool) wp_using_ext_object_cache();
        try {
            $added=wp_cache_add( $key,$value,$group,60 )===true;
            if ($added) {
                $found=false;
$got=wp_cache_get( $key,$group,false,$found );
                $read=true;
$matched=true === $found&&$got===$value;
            }
        } catch (\Throwable $e) {
$error=true;} finally {
            // Never delete a key unless this request confirmed ownership by add().
            if ($added) {
                try {
                    $deleted=wp_cache_delete( $key,$group )===true;
                    $found=false;
wp_cache_get( $key,$group,false,$found );
                    $clean=$deleted&&false === $found;
                } catch (\Throwable $e) {
$clean=false;}
            }
        }
        $e=array('external_cache'=>$external,'add_confirmed'=>$added,'read_observed'=>$read,'matched'=>$matched);
        if ($added) {
$e['cleanup_verified']=$clean;
        }
        if ($added&&!$clean) {
return $this->result( 'warning','function_test_cleanup_unverified',$e,$start );
        }
        if (!$added||$error||!$read) {
return $this->result( 'not_verified','function_test_cache_unverified',$e,$start );
        }
        return $this->result( $matched?'healthy':'warning',$matched?'function_test_observed':'function_test_mismatch',$e,$start );
    }
    /**
     * Media.
     *
     * @param float $start Start.
     * @return Finding
     */
    private function media(float $start): Finding
    {
        $file=dirname( __DIR__,2 ).'/assets/fixtures/function-probe.png';
        if (is_link( $file )||!is_file( $file )||!is_readable( $file )) {
            return $this->result( 'not_verified','function_test_fixture_unverified',array(),$start );
        }
        // Keep a failed stat distinct from a genuinely small fixture.
        $bytes = @filesize( $file );
        if ( ! is_int( $bytes ) || $bytes < 1 || $bytes > 4096 ) {
            return $this->result( 'not_verified','function_test_fixture_unverified',array(),$start );
        }
        $size=wp_getimagesize( $file );
        if (!is_array( $size )||16 !== $size[0]||16 !== $size[1]||($size['mime']??'')!=='image/png') {
            return $this->result( 'not_verified','function_test_fixture_unverified',array(),$start );
        }
        if (!wp_image_editor_supports( array('mime_type'=>'image/png') )) {
            return $this->result( 'restricted','function_test_editor_unavailable',array(),$start );
        }
        $editor=wp_get_image_editor( $file );
        if (is_wp_error( $editor )||!is_object( $editor )) {
            return $this->result( 'not_verified','function_test_editor_unverified',array(),$start );
        }
        try {
            $before=$editor->get_size();
            if (($before['width']??null)!==16||($before['height']??null)!==16) {
return $this->round_trip( false,$start );
            }
            $res=$editor->resize( 8,8,false );
            if (is_wp_error( $res )||true !== $res) {
return $this->result( 'not_verified','function_test_resize_unverified',array('decoded'=>true),$start );
            }
            $after=$editor->get_size();
$ok=($after['width']??null)===8&&($after['height']??null)===8;
            return $this->result( $ok?'healthy':'warning',$ok?'function_test_observed':'function_test_mismatch',array('decoded'=>true,'matched'=>$ok),$start );
        } finally {
unset( $editor );}
    }
}
