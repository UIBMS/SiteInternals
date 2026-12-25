<?php
/**
 * History definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit; }
require_once __DIR__.'/class-datedisplay.php';
require_once __DIR__.'/class-monitoringpreferences.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

require_once dirname( __DIR__ ).'/History/class-service.php';
require_once __DIR__.'/class-coretext.php';
require_once __DIR__.'/class-databasetext.php';
require_once __DIR__.'/class-runtimetext.php';
require_once __DIR__.'/class-healthtext.php';
require_once __DIR__.'/class-evidencetext.php';

use UIBMS\WPInternals\History\Contract;
use UIBMS\WPInternals\History\Store;
use UIBMS\WPInternals\History\Service;

/** A selected recorded-only view. No writer route or frontend/chart runtime. */
final class History
{
    /**
     * T.
     *
     * @param string $s S.
     * @return string
     */
    private static function t(string $s): string {
return TextCatalog::get( $s );}
    /**
     * E.
     *
     * @param mixed $s S.
     */
    private static function e($s): void {
echo esc_html( (string) $s );}
    private const AREAS=array('core'=>'WordPress','database'=>'Database','runtime'=>'PHP','health'=>'Site Health');
    private const LANES=array('manual_web'=>'Manual web','manual_cli'=>'Manual WP-CLI','scheduled_cron'=>'Scheduled WP-Cron',
        'scheduled_cli'=>'Scheduled WP-CLI','legacy'=>'Legacy / unclassified',);
    /**
     * Title.
     *
     * @param string $id Id.
     * @return string
     */
    public static function title(string $id): string
    {
        if (strpos( $id,'runtime.' )===0) {
return RuntimeText::title( $id );
        }
        if (strpos( $id,'database.' )===0) {
return DatabaseText::title( $id );
        }
        if (strpos( $id,'health.' )===0) {
return HealthText::title( $id );
        }
        return CoreText::title( $id );
    }
    /**
     * Status.
     *
     * @param string $s S.
     * @return string
     */
    private static function status(string $s): string
    {
return TextCatalog::get(
    array('healthy'=>'Healthy','information'=>'Information','optimization'=>'Opportunity','warning'=>'Warning','critical'=>'Critical',
    'restricted'=>'Restricted',
        'not_verified'=>'Not verified',)[$s]??'Not verified'
);}
    /**
     * State.
     *
     * @param string $s S.
     * @return string
     */
    private static function state(string $s): string
    {
        return TextCatalog::get(
            array('none'=>'No preceding comparable observation','changed'=>'Recorded change','unchanged'=>'No change among compared fields',
            'issue'=>'New observed issue','escalated'=>'Observed escalation','recovery'=>'Observed recovery of the compared condition',
            'chronology'=>'Source order or measurement chronology is incompatible','incompatible'=>'Context, method or provenance is incompatible',
            'coverage'=>'Measurement coverage or reference differs',
            'unverified'=>'Comparable evidence unavailable or incomplete',)[$s]??'Not verified'
        );
    }
    /**
     * Date.
     *
     * @param string $at At.
     * @return string
     */
    private static function date(string $at): string
    {
        return DateDisplay::format( $at );
    }
    /**
     * Url.
     *
     * @param string $area Area.
     * @param string $id Id.
     * @param string $lane Lane.
     * @return string
     */
    public static function url(string $area='core',string $id='',string $lane='legacy'): string
    {
        $args=array('page'=>'wp-internals','wpi_view'=>'findings','wpi_tab'=>'history','wpi_area'=>$area,'wpi_lane'=>$lane);
        if ('' !== $id) {
$args['wpi_check']=$id;
        }
        return admin_url( 'admin.php?'.http_build_query( $args,'','&',PHP_QUERY_RFC3986 ) );
    }
    /**
     * Selected.
     *
     * @param mixed  $value Value.
     * @param array  $allowed Allowed.
     * @param string $fallback Fallback.
     * @return string
     */
    private static function selected($value,array $allowed,string $fallback): string
    {
return is_string( $value )&&in_array( $value,$allowed,true )?$value:$fallback;}
    /**
     * Label.
     *
     * @param string $key Key.
     * @param array  $row Row.
     * @return string
     */
    private static function label(string $key,array $row): string
    {
        if ('update_state' === $key) {
return __( 'Cached update observation', 'site-internals' );
        }
        if ('support_state' === $key) {
return __( 'Lifecycle / compatibility observation', 'site-internals' );
        }
        foreach (EvidenceText::rows( $row,true ) as $fact) {
if ($fact[4]===$key) {
return $fact[0];
        }
        }
        return TextCatalog::get( str_replace( '_',' ',$key ) );
    }
    /**
     * Value.
     *
     * @param string $key Key.
     * @param mixed  $value Value.
     * @param array  $row Row.
     * @return string
     */
    private static function value(string $key,$value,array $row): string
    {
        if ('update_state' === $key) {
return TextCatalog::get( 'core_update_reported' === $value?'Update reported':'No update reported by the fresh cache' );
        }
        if ('support_state' === $key) {
            $labels=array('runtime_php_eol'=>'Past upstream PHP security support','runtime_php_near_eol'=>'Approaching upstream PHP security support end',
                'runtime_php_active'=>'Upstream active support','runtime_php_security_only'=>'Upstream security-only support',
                'runtime_wordpress_php_baseline'=>'Below PHP advisory baseline','runtime_wordpress_versions'=>'Versions observed',
                'runtime_mariadb_eol'=>'Past MariaDB community maintenance','runtime_mariadb_maintained'=>'MariaDB community maintenance',
                'runtime_database_below_baseline'=>'Below database advisory baseline','runtime_database_vendor_unknown'=>'Database vendor support unverified',);
            return TextCatalog::get( $labels[$value]??'Not verified' );
        }
        if ('post_bytes' === $key&&0 === $value) {
return __( 'No PHP post-size limit', 'site-internals' );
        }
        foreach (EvidenceText::rows( $row,true ) as $fact) {
if ($fact[4]===$key) {
return $fact[1];
        }
        }
        if (is_array( $value )) {
return implode( '.',$value );
        }
        if (is_bool( $value )) {
return TextCatalog::get( $value?'Yes':'No' );
        }
        return (string) $value;
    }
    /**
     * Delta.
     *
     * @param array $change Change.
     * @return string
     */
    private static function delta(array $change): string
    {
        if (!$change['changed']) {
return __( 'Unchanged', 'site-internals' );
        }
        if (null === $change['delta']) {
return __( 'Changed', 'site-internals' );
        }
        $value=$change['delta'];
$key=$change['key'];
        $decimals=substr( $key,-3 )==='_ms'?3:0;
        $unit=substr( $key,-6 )==='_bytes'?' B':(substr( $key,-3 )==='_ms'?' ms':(substr( $key,-8 )==='_seconds'?' s':''));
        return ($value>0?'+':($value<0?'-':'')).number_format_i18n( abs( $value ),$decimals ).$unit;
    }
    /**
     * Fields.
     *
     * @param array $fields Fields.
     */
    private static function fields(array $fields): void
    {
        foreach ($fields as $name=>$value) {
echo '<input type="hidden" name="'.esc_attr( (string) $name ).'" value="'.esc_attr( (string) $value ).'">';
        }
    }
    /**
     * Select.
     *
     * @param string $name Name.
     * @param string $label Label.
     * @param array  $values Values.
     * @param string $value Value.
     */
    private static function select(string $name,string $label,array $values,string $value): void
    {
        echo '<label class="wpi-history-select">'.esc_html( TextCatalog::get( $label ) ).'<select name="'.esc_attr( (string) $name ).'">';
        foreach ($values as $key=>$text) {
echo '<option value="'.esc_attr( (string) $key ).'"'.($key===$value?' selected':'').'>'.esc_html( $text ).'</option>';
        }
        echo '</select></label>';
    }
    /**
     * Labels.
     *
     * @param array $map Map.
     * @return array
     */
    private static function labels(array $map): array {
return array_map( array(self::class,'t'),$map );}
    /**
     * Render.
     */
    public static function render(): void
    {
        if (!current_user_can( 'manage_options' )) {
return;
        }
        $areas=array();
$checks_by_area=array();
        foreach (Contract::GROUPS as $area=>$ids) {
            foreach ($ids as $id) {
if (Store::allowed( $id )) {
$checks_by_area[$area][$id]=self::title( $id );
            }
            }
            if (!empty( $checks_by_area[$area] )) {
$areas[$area]=TextCatalog::get( self::AREAS[$area] );
            }
        }
        if (!$areas) {
return;
        }
        $area=self::selected( RequestInput::get( 'wpi_area' ),array_keys( $areas ),array_keys( $areas )[0] );
        $checks=$checks_by_area[$area];
        $id=self::selected( RequestInput::get( 'wpi_check' ),array_keys( $checks ),array_keys( $checks )[0] );
        $lanes=self::LANES;
        if (!Contract::eligible( $id )) {
unset( $lanes['scheduled_cron'],$lanes['scheduled_cli'] );}
        $lane=self::selected( RequestInput::get( 'wpi_lane' ),array_keys( $lanes ),'legacy' );
        $range = self::selected(
            RequestInput::get( 'wpi_range' ),
            MonitoringPreferences::DISPLAY_OPTIONS['history_range']['choices'],
            MonitoringPreferences::read()['history_range']
        );
        $before=RequestInput::get( 'wpi_before','' );
$after=RequestInput::get( 'wpi_after','' );
        $before=is_string( $before )?$before:'invalid';
$after=is_string( $after )?$after:'invalid';
        $metric=self::selected( RequestInput::get( 'wpi_metric' ),Contract::trend_metrics( $id ),'' );
        $v=Service::read( $id,$lane,$range,$before,$after );
        self::workspace( $v,$area,$id,$lane,$range,$areas,$checks,$lanes,$metric );
    }
    /**
     * Evidence.
     *
     * @param array  $p P.
     * @param string $label Label.
     */
    private static function evidence(array $p,string $label): void
    {
        $row=$p['finding'];
        ?>
        <article class="panel stack">
            <h4><?php self::e( TextCatalog::get( $label ) ); ?></h4>
            <p><?php self::e( self::date( $row['measured_at'] ) ); ?></p>
            <p><?php self::e( self::status( $row['status'] ) ); ?> · <?php self::e( TextCatalog::get( self::LANES[$p['lane']] ) ); ?></p>
            <p class="wpi-muted"><?php self::e( TextCatalog::get( 0 === $p['revision']?'Method provenance not recorded':($p['complete']?'Eligible recorded observation':'Incomplete or unsupported comparison evidence') ) ); ?></p>
            <details><summary><?php self::e( __( 'Source and recorded evidence', 'site-internals' ) ); ?></summary>
            <dl class="wpi-history-facts">
                <?php
                foreach (array('Source'=>$row['source'],'Scope'=>$row['scope'],'Confidence'=>$row['confidence'],'Execution SAPI'=>$p['sapi'],'Method'=>$p['method'],
                    'Contract revision'=>$p['revision']?$p['revision']:__( 'Unknown', 'site-internals' ),'Captured'=>DateDisplay::format( $p['captured_at']??null ),'Result code'=>$row['code'],) as $key=>$val) :
                    ?>
                <dt><?php self::e( TextCatalog::get( $key ) ); ?></dt><dd><?php self::e( $val ); ?></dd>
                <?php endforeach; ?>
                <?php
                $facts=EvidenceText::rows( $row,true );
usort(
    $facts,
    static function ($a,$b) {
    return (int) $b[3]<=>(int) $a[3];
    } 
);
                foreach ($facts as $fact) :
                ?>
                <dt><?php self::e( $fact[0] ); ?></dt><dd><?php self::e( $fact[1] ); ?></dd>
                <?php endforeach; ?>
            </dl></details>
        </article>
        <?php
    }

    /**
     * The table is authoritative; a compact local SVG is optional.
     *
     * @param array  $points Points.
     * @param string $metric Metric.
     */
    private static function trend(array $points,string $metric): void
    {
        if ('' === $metric||!$points) {
return;
        }
        $data=Service::trend( $points,$metric );
$valid=array_values(
    array_filter(
        $data,
        static function ($p) {
        return null !== $p;
        } 
    ) 
);
        $adjacent=false;
$previous=null;
        foreach ($data as $p) {
if (null !== $p&&null !== $previous) {
$adjacent=true;
        }$previous=$p;}
        if (count( $valid )<2||!$adjacent) {
return;
        }
        $times=array_column( $valid,'at' );
$values=array_column( $valid,'value' );
        $min=min( $values );
$max=max( $values );
$start=min( $times );
$end=max( $times );
        $width=500;
$left=24;
$right=476;
$top=12;
$bottom=130;
        $x=static function ($at) use ($start,$end,$left,$right) {
return $end===$start?($left+$right)/2:$left+($at-$start)/($end-$start)*($right-$left);
};
        $y=static function ($v) use ($min,$max,$top,$bottom) {
return $max===$min?($top+$bottom)/2:$bottom-($v-$min)/($max-$min)*($bottom-$top);
};
        $segments=array();
$segment=array();
        foreach ($data as $point) {
            if (null === $point) {
if ($segment) {
$segments[]=$segment;
            }$segment=array();
continue;}
            $segment[]=array($x( $point['at'] ),$y( $point['value'] ));
        }
        if ($segment) {
$segments[]=$segment;
        }
        ?>
        <figure class="panel stack wpi-history-trend">
            <figcaption><?php self::e( self::label( $metric,$points[0]['finding'] ) ); ?> — <?php self::e( __( 'Comparable recorded observations', 'site-internals' ) ); ?></figcaption>
            <svg viewBox="0 0 500 145" role="img" aria-label="<?php self::e( __( 'Trend of compatible recorded measurements. Exact values are in the table below.', 'site-internals' ) ); ?>" focusable="false">
                <path d="M24 12V130H476" stroke="currentColor" opacity=".3" fill="none"/>
                <?php
                foreach ($segments as $segment) :
if (count( $segment )>1) :
                    $coords=implode(
                        ' ',
                        array_map(
                            static function ($p) {
                            return sprintf( '%.2F,%.2F',$p[0],$p[1] );
                            },
                            $segment 
                        ) 
                    );
                    ?>
                    <polyline points="<?php self::e( $coords ); ?>" fill="none" stroke="currentColor" stroke-width="2"/>
                <?php endif;foreach ($segment as $p) : ?>
                    <circle cx="<?php self::e( sprintf( '%.2F',$p[0] ) ); ?>" cy="<?php self::e( sprintf( '%.2F',$p[1] ) ); ?>" r="3" fill="currentColor"/>
                <?php
                endforeach;
endforeach;
?>
            </svg>
            <p class="wpi-muted"><?php self::e( __( 'Actual UTC spacing; disconnected points are not interpolated. No continuous monitoring or performance claim.', 'site-internals' ) ); ?></p>
            <div class="wpi-history-table"><table><thead><tr><th scope="col"><?php self::e( __( 'Measurement time', 'site-internals' ) ); ?></th><th scope="col"><?php self::e( __( 'Recorded value', 'site-internals' ) ); ?></th></tr></thead><tbody>
            <?php
            foreach ($valid as $p) :
?>
<tr><td><?php self::e( DateDisplay::format( $p['at'] ) ); ?></td><td><?php self::e( number_format_i18n( $p['value'],substr( $metric,-3 )==='_ms'?3:0 ).(substr( $metric,-6 )==='_bytes'?' B':(substr( $metric,-3 )==='_ms'?' ms':'')) ); ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        </figure>
        <?php
    }
    /**
     * Workspace.
     *
     * @param array  $v V.
     * @param string $area Area.
     * @param string $id Id.
     * @param string $lane Lane.
     * @param string $range Range.
     * @param array  $areas Areas.
     * @param array  $checks Checks.
     * @param array  $lanes Lanes.
     * @param string $metric Metric.
     */
    public static function workspace(array $v,string $area,string $id,string $lane,string $range,array $areas,array $checks,array $lanes,string $metric=''): void
    {
        $points=$v['points'];
$fields=array('page'=>'wp-internals','wpi_view'=>'findings','wpi_tab'=>'history');
        ?>
        <section id="wpi-history" class="stack" aria-labelledby="wpi-history-heading">
            <header class="panel wpi-section-head"><div><h2 id="wpi-history-heading"><?php self::e( __( 'History & changes', 'site-internals' ) ); ?></h2>
                <p class="wpi-muted"><?php self::e( __( 'Compare already recorded observations. This page never starts a diagnostic or changes a schedule.', 'site-internals' ) ); ?></p></div></header>
            <div class="cluster" role="group" aria-label="<?php self::e( __( 'Findings sections', 'site-internals' ) ); ?>">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=findings' ) ); ?>"><?php self::e( __( 'Latest findings', 'site-internals' ) ); ?></a>
                <span aria-current="page"><?php self::e( __( 'History & changes', 'site-internals' ) ); ?></span>
            </div>
            <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="panel stack wpi-history-form">
                <?php
                self::fields( $fields );
                self::select( 'wpi_area','Diagnostic area',$areas,$area );
                self::select( 'wpi_check','Recorded check',$checks,$id );
                self::select( 'wpi_lane','Execution context',self::labels( $lanes ),$lane );
                self::select( 'wpi_range','Period',self::labels( MonitoringPreferences::HISTORY_RANGE_LABELS ),$range );
                $metrics=array(''=>__( 'No chart', 'site-internals' ));
                foreach (Contract::trend_metrics( $id ) as $key) {
$metrics[$key]=$points?self::label( $key,$points[0]['finding'] ):TextCatalog::get( str_replace( '_',' ',$key ) );
                }
                if (count( $metrics )>1) {
self::select( 'wpi_metric','Trend metric',$metrics,$metric );
                }
                ?>
                <button type="submit"><?php self::e( __( 'View recorded history', 'site-internals' ) ); ?></button>
            </form>
            <?php
            if ('restricted' === $v['state']) :
?>
<p class="panel" role="status"><?php self::e( __( 'Some historical storage or evidence is unavailable. No complete history can be confirmed. Existing diagnostic records are unchanged.', 'site-internals' ) ); ?></p><?php endif; ?>
            <?php
            if ($v['uncaptured']) :
?>
<p class="panel" role="status"><?php self::e( __( 'Some retained observations lack comparison provenance or have no matching retained history point. Earlier coverage is unknown.', 'site-internals' ) ); ?></p><?php endif; ?>
            <?php if (!$points) : ?>
                <div class="panel"><h3><?php self::e( __( 'No retained observations in this selection', 'site-internals' ) ); ?></h3>
                    <p><?php self::e( __( 'Try a different context, check or period. Older manual results without context are shown in Legacy / unclassified. Missing history is not a healthy result.', 'site-internals' ) ); ?></p></div>
            <?php else : ?>
                <section class="panel stack" aria-labelledby="wpi-history-compare">
                    <h3 id="wpi-history-compare"><?php self::e( self::title( $id ) ); ?> — <?php self::e( __( 'Recorded comparison', 'site-internals' ) ); ?></h3>
                    <p role="status"><?php self::e( 'unavailable' === $v['selection']?__( 'Selected pair is not available in this authorized view.', 'site-internals' ):self::state( $v['comparison']['state'] ) ); ?></p>
                    <p class="wpi-muted"><?php self::e( __( 'Changes describe selected observations, not causes, full-site health, continuous sampling, or guaranteed improvements.', 'site-internals' ) ); ?></p>
                    <?php
                    if ('database' === $area) :
?>
<p class="wpi-muted"><?php self::e( __( 'Sizes are metadata estimates and bounded rolling samples, not disk usage or full database counts. Query times are single observations, not benchmarks.', 'site-internals' ) ); ?></p><?php endif; ?>
                    <?php
                    if ('runtime' === $area) :
?>
<p class="wpi-muted"><?php self::e( __( 'PHP settings apply to the recorded execution context. Lifecycle assessments can change with elapsed time or the dated reference; they do not prove a software change.', 'site-internals' ) ); ?></p><?php endif; ?>
                    <?php if ($v['before']&&$v['after']) : ?>
                    <div class="wpi-history-pair">
                    <?php
                    self::evidence( $v['before'],'Earlier observation' );
self::evidence( $v['after'],'Later observation' );
?>
</div>
                    <?php if ($v['comparison']['changes']) : ?>
                    <div class="wpi-history-table"><table><thead><tr>
                    <?php
                    foreach (array('Measurement','Before','After','Change') as $label) :
?>
<th scope="col"><?php self::e( TextCatalog::get( $label ) ); ?></th><?php endforeach; ?></tr></thead><tbody>
                    <?php foreach ($v['comparison']['changes'] as $c) : ?>
                        <tr><th scope="row"><?php self::e( self::label( $c['key'],$v['after']['finding'] ) ); ?></th>
                        <td><?php self::e( self::value( $c['key'],$c['before'],$v['before']['finding'] ) ); ?></td><td><?php self::e( self::value( $c['key'],$c['after'],$v['after']['finding'] ) ); ?></td>
                        <td><?php self::e( self::delta( $c ) ); ?></td></tr>
                    <?php endforeach; ?></tbody></table></div>
                    <?php
                    endif;
elseif ($v['after']) :
self::evidence( $v['after'],'Latest selected observation' );
endif;
?>
                    <?php if (count( $points )>1) : ?>
                    <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wpi-history-form stack">
                        <?php
                        self::fields( $fields+array('wpi_area'=>$area,'wpi_check'=>$id,'wpi_lane'=>$lane,'wpi_range'=>$range,'wpi_metric'=>$metric) );
                        $options=array();
foreach ($points as $p) {
$options[$p['run']]=self::date( $p['finding']['measured_at'] ).' · '.self::status( $p['finding']['status'] ).' · '.substr( $p['run'],0,8 );
                        }
                        self::select( 'wpi_before','Earlier recorded observation',$options,$v['before']['run']??$points[1]['run'] );
                        self::select( 'wpi_after','Later recorded observation',$options,$v['after']['run']??$points[0]['run'] );
                        ?>
                        <button type="submit"><?php self::e( __( 'Compare selected records', 'site-internals' ) ); ?></button>
                    </form>
                    <?php endif; ?>
                </section>
                <?php self::trend( $points,$metric ); ?>
                <section class="panel stack"><h3><?php self::e( __( 'Timeline', 'site-internals' ) ); ?></h3>
                    <?php $dates=array_column( array_column( $points,'finding' ),'measured_at' ); ?>
                    <p>
                    <?php
                    self::e(
                        sprintf(
                        /* translators: %d: number of retained observations. */
                            __( '%d retained observations in this selection.', 'site-internals' ),
                            count( $points )
                        )
                    );
                        ?>
                        <?php self::e( self::date( min( $dates ) ) ); ?> — <?php self::e( self::date( max( $dates ) ) ); ?></p>
                    <p class="wpi-muted"><?php self::e( __( 'Retention and collection limits can shorten this period. Coverage before the first retained point and uncaptured attempts is unknown. No missing observations have been fabricated.', 'site-internals' ) ); ?></p>
                    <?php
                    foreach ($points as $p) {
self::evidence( $p,'Recorded observation' );}
?>
                </section>
            <?php endif; ?>
            <?php
            if (($v['usable']??null)!==null&&(!$v['after']||$v['usable']['run']!==$v['after']['run'])) {
self::evidence( $v['usable'],'Last retained usable observation (not a new result)' );}
?>
            <?php
            if (null !== $v['older']) {
self::evidence( $v['older'],'Retained source observation outside the selected period' );}
?>
        </section>
        <?php
    }
}
