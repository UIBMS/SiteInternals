<?php
/**
 * Php performance definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__.'/class-datedisplay.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

require_once dirname( __DIR__ ).'/Diagnostics/class-infrastructure.php';
use UIBMS\WPInternals\Diagnostics\Infrastructure as InfrastructureCollector;

/** POL-01: an explicitly started, visible-page-only runtime observation. */
final class PhpPerformance
{
    const NONCE='wpi_php_sample';
    const GROUPS=array(
        'runtime'=>array('Runtime & security support',array('runtime.php_version','runtime.lifecycle')),
        'memory'=>array('Memory limits',array('runtime.memory')),
        'limits'=>array('Execution & request limits',array('runtime.request_limits')),
        'extensions'=>array('PHP extensions',array('runtime.extensions')),
        'wordpress'=>array('WordPress readiness',array('runtime.wordpress')),
        'advisor'=>array('Upgrade advisor',array('runtime.database_advisor')),
    );

    /**
     * Permitted.
     *
     * @return bool
     */
    public static function permitted(): bool
    {
 return InfrastructureCollector::permitted(); }

    /**
     * Handle sample.
     */
    public static function handle_sample(): void
    {
        nocache_headers();
        if (!self::permitted()) {
wp_send_json_error( array('code'=>'restricted'),403 );
return; }
        if ((RequestInput::server( 'REQUEST_METHOD','' ))!=='POST') {
wp_send_json_error( array('code'=>'method'),405 );
return; }
        $nonce=RequestInput::server( 'HTTP_X_WPI_PHP_NONCE' );
        if (!is_string( $nonce )||!wp_verify_nonce( $nonce,self::NONCE )) {
wp_send_json_error( array('code'=>'nonce'),403 );
return; }
        if (count( $_GET )!==2 || (RequestInput::get( 'page' ))!=='wp-internals' || (RequestInput::get( 'wpi_view' ))!=='runtime' || !empty( $_POST )) {
            wp_send_json_error( array('code'=>'route'),400 );
return;
        }
        require_once dirname( __DIR__ ).'/Monitoring/class-phpstats.php';
        \UIBMS\WPInternals\Monitoring\PhpStats::exclude_current();
        require_once dirname( __DIR__ ).'/Diagnostics/class-phpperformance.php';
        try {
$sample=\UIBMS\WPInternals\Diagnostics\PhpPerformance::collect(); } catch (\Throwable $e) {
wp_send_json_error( array('code'=>'unavailable'),503 );
return; }
        wp_send_json_success( array('version'=>Menu::VERSION,'sample'=>$sample) );
    }

    /**
     * Read stored statistics and native runtime status, never record this request.
     */
    public static function handle_report(): void
    {
        nocache_headers();
        if (!self::permitted()) {
wp_send_json_error( array('code'=>'restricted'),403 );
return;}
        if ((RequestInput::server( 'REQUEST_METHOD','' ))!=='GET') {
wp_send_json_error( array('code'=>'method'),405 );
return;}
        $nonce=RequestInput::server( 'HTTP_X_WPI_PHP_NONCE' );
        if (!is_string( $nonce )||!wp_verify_nonce( $nonce,self::NONCE )) {
wp_send_json_error( array('code'=>'nonce'),403 );
return;}
        if (count( $_GET )!==2||(RequestInput::get( 'page' ))!=='wp-internals'||(RequestInput::get( 'wpi_view' ))!=='runtime'||!empty( $_POST )) {
            wp_send_json_error( array('code'=>'route'),400 );
return;
        }
        require_once dirname( __DIR__ ).'/Monitoring/class-phpstats.php';
        require_once dirname( __DIR__ ).'/Diagnostics/class-phpperformance.php';
        \UIBMS\WPInternals\Monitoring\PhpStats::exclude_current();
        try {
            $report=\UIBMS\WPInternals\Monitoring\PhpStats::report();
            $runtime=\UIBMS\WPInternals\Diagnostics\PhpPerformance::collect( false );
            $runtime['time_label']=DateDisplay::format( $runtime['time'] );
            $runtime['clock_label']=DateDisplay::clock( $runtime['time'] );
            $report['last_label']=DateDisplay::format( $report['last_at']??null );
            $report['clock_labels']=array();
            $report['date_labels']=array();
            $bucket=intdiv( $report['now'],300 );
            for ($i=0;$i<12;++$i) {
$at=($bucket-$i)*300;
$report['clock_labels'][$at]=DateDisplay::clock( $at );
$report['date_labels'][$at]=DateDisplay::format( $at );}
            wp_send_json_success( array('version'=>Menu::VERSION,'report'=>$report,'runtime'=>$runtime) );
        } catch (\Throwable $e) {
wp_send_json_error( array('code'=>'unavailable'),503 );}
    }

    /**
     * Status text.
     *
     * @param string $status Status.
     * @return string
     */
    private static function status_text(string $status): string
    {
        $labels=array('healthy'=>__( 'Healthy','site-internals' ),'information'=>__( 'Information','site-internals' ),
            'optimization'=>__( 'Opportunity','site-internals' ),'warning'=>__( 'Needs attention','site-internals' ),
            'critical'=>__( 'Critical','site-internals' ),'restricted'=>__( 'Restricted','site-internals' ),'not_verified'=>__( 'Not verified','site-internals' ),);
        return $labels[$status]??__( 'Not verified','site-internals' );
    }

    /**
     * Summary.
     *
     * @param array $ids Ids.
     * @param array $records Records.
     * @return string
     */
    private static function summary(array $ids,array $records): string
    {
        $parts=array();
        foreach ($ids as $id) {
            if (!isset( $records[$id] )) {
continue;
            }
            $r=$records[$id];
            if (in_array( $r['status'],array('critical','warning','optimization','restricted','not_verified'),true )) {
$parts[]=self::status_text( $r['status'] );
            }
            $rows=DiagnosticPresentation::rows( $r );
            $key=array('runtime.php_version'=>'php_version_id','runtime.lifecycle'=>'security_end','runtime.memory'=>'php_memory_bytes',
                'runtime.request_limits'=>'upload_bytes','runtime.wordpress'=>'wp_version','runtime.database_advisor'=>'version',)[$id]??'';
            if ('runtime.extensions' === $id) {
                $e=json_decode( $r['evidence'],true );
$loaded=0;
$missing=0;
                foreach (\UIBMS\WPInternals\Diagnostics\RuntimeDiagnostics::EXTENSIONS as $ext) {
                    if (($e[$ext]??null)===true) {
++$loaded;
                    } elseif (($e[$ext]??null)===false) {
++$missing;
                    }
                }
                $unknown=count( \UIBMS\WPInternals\Diagnostics\RuntimeDiagnostics::EXTENSIONS )-$loaded-$missing;
                if ($loaded+$missing>0) {
$parts[]=sprintf( TextCatalog::get( '%1$d loaded / %2$d not loaded' ),$loaded,$missing );
                }
                if ($unknown>0) {
$parts[]=sprintf( TextCatalog::get( '%d unverified' ),$unknown );
                }
            } else {
                foreach ($rows as $row) {
if ($row[4]===$key && $row[3]) {
$parts[]=$row[1];
break; }
                }
            }
        }
        if (!$parts) {
return count( array_intersect( $ids,array_keys( $records ) ) )?__( 'Recorded; review evidence','site-internals' ):__( 'Not checked','site-internals' );
        }
        return implode( ' · ',array_unique( $parts ) );
    }

    /**
     * Record.
     *
     * @param string   $id Id.
     * @param array    $records Records.
     * @param callable $status Status.
     * @param callable $explain Explain.
     */
    private static function record(string $id,array $records,callable $status,callable $explain): void
    {
        if (!isset( $records[$id] )) { ?>
            <p data-php-check="<?php echo esc_html( $id ); ?>"><strong><?php echo esc_html( RuntimeText::title( $id ) ); ?></strong> · <?php esc_html_e( 'Not checked yet','site-internals' ); ?></p>
        <?php
        return; }
        $r=$records[$id];
$rows=DiagnosticPresentation::rows( $r );
        if ('runtime.extensions' === $id) {
            $e=json_decode( $r['evidence'],true );
            $groups=array(array(),array(),array());
            foreach ($rows as $row) {
$groups[($e[$row[4]]??null)===true?0:1][]=$row;
            }
            foreach (\UIBMS\WPInternals\Diagnostics\RuntimeDiagnostics::EXTENSIONS as $name) {
                if (!is_bool( $e[$name]??null )) {
$groups[2][]=array($name,__( 'Not verified','site-internals' ),__( 'No observation for this extension.','site-internals' ),false,$name,'unavailable');
                }
            }
            $rows=array_merge( ...$groups );
        }
        ?>
        <article class="wpi-result php-record" data-php-check="<?php echo esc_html( $id ); ?>">
            <div class="record-head"><h3><?php echo esc_html( RuntimeText::title( $id ) ); ?></h3><?php $status( $r ); ?></div>
            <p class="muted"><?php echo esc_html( sprintf( TextCatalog::get( 'Recorded %s · PHP runtime' ),DateDisplay::format( $r['measured_at'] ) ) ); ?></p>
            <?php
            if ($rows) :
?>
<table class="evidence"><thead><tr><th scope="col"><?php esc_html_e( 'Measurement','site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Value','site-internals' ); ?></th><th scope="col" class="explanation"><?php esc_html_e( 'Explanation','site-internals' ); ?></th></tr></thead><tbody>
            <?php
            foreach ($rows as $row) :
?>
<tr data-evidence-key="<?php echo esc_html( $row[4] ); ?>"><th scope="row"><?php echo esc_html( $row[0] ); ?></th><td><?php echo esc_html( $row[1] ); ?></td><td class="explanation"><?php echo esc_html( $row[2] ); ?></td></tr><?php endforeach; ?>
            </tbody></table>
            <?php
            else :
?>
<p class="muted"><?php esc_html_e( 'No interpretable measurements are recorded for this result.','site-internals' ); ?></p><?php endif; ?>
            <p><?php echo esc_html( $explain( $r ) ); ?></p>
            <details class="wpi-developer" id="<?php echo esc_html( 'wpi-php-'.str_replace( '.','-',$id ).'-technical' ); ?>"><summary><?php esc_html_e( 'Developer details','site-internals' ); ?></summary><dl>
            <?php
            foreach (array('check_id'=>__( 'Check','site-internals' ),'code'=>__( 'Result code','site-internals' ),'source'=>__( 'Source','site-internals' ),'scope'=>__( 'Scope','site-internals' ),'confidence'=>__( 'Confidence','site-internals' ),'evidence'=>__( 'Raw evidence','site-internals' )) as $key=>$label) :
?>
<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $r[$key] ); ?></dd></div><?php endforeach; ?>
            </dl></details>
        </article>
        <?php
    }

    /**
     * Render.
     *
     * @param array    $findings Findings.
     * @param callable $form Form.
     * @param callable $status Status.
     * @param callable $explain Explain.
     */
    public static function render(array $findings,callable $form,callable $status,callable $explain): void
    {
        require_once dirname( __DIR__ ).'/Diagnostics/engine.php';
        require_once dirname( __DIR__ ).'/Diagnostics/class-runtimediagnostics.php';
        $records=array_column( $findings,null,'check_id' );
        $allowed=self::permitted()&&function_exists( 'wp_create_nonce' );
        $nonce=$allowed?wp_create_nonce( self::NONCE ):'';
        require_once __DIR__.'/class-monitoringpreferences.php';
        $all_prefs=$allowed?MonitoringPreferences::read():MonitoringPreferences::defaults();
        $prefs=$all_prefs['php'];
        require_once __DIR__.'/class-phptaskmanager.php';
        ?>
        <div class="wpi-php-shell"><section class="wpi-php layout design-c" id="wpi-php-performance" data-interval="<?php echo esc_html( $prefs['interval'] ); ?>" data-live-default="<?php echo esc_html( $prefs['live']?'1':'0' ); ?>" data-php-nonce="<?php echo esc_html( $nonce ); ?>" data-report-url="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=runtime' ) ); ?>">
        <?php PhpTaskManager::render( $allowed,$form,$all_prefs['php_report_window'] ); ?>
        <div class="diagnostics"><div class="section-heading"><h2><?php esc_html_e( 'Recorded PHP diagnostics','site-internals' ); ?></h2><small><?php echo esc_html( sprintf( TextCatalog::get( '%d / 7 recorded checks' ),count( $records ) ) ); ?></small></div>
        <?php
        foreach (self::GROUPS as $key=>$group) :
?>
<details class="panel disclosure" id="<?php echo esc_html( 'wpi-php-'.$key ); ?>"
<?php
if ('runtime' === $key) {
echo ' open';}
?>
><summary>
        <?php self::group_icon( $key ); ?><span class="disclosure-title"><?php echo esc_html( TextCatalog::get( $group[0] ) ); ?></span><span class="disclosure-summary"><?php echo esc_html( self::summary( $group[1],$records ) ); ?></span><span class="chevron" aria-hidden="true"></span></summary><div class="disclosure-body">
        <?php
        foreach ($group[1] as $id) {
self::record( $id,$records,$status,$explain );}
?>
        <?php if ('advisor' === $key) : ?>
        <ol class="wpi-upgrade-steps">
                                <li><?php esc_html_e( 'Confirm supported PHP and database versions with your host, including any vendor security backports.', 'site-internals' ); ?></li>
                                <li><?php esc_html_e( 'Back up your files and database and confirm that you can restore them.', 'site-internals' ); ?></li>
                                <li><?php esc_html_e( 'Test compatible WordPress, plugin and theme updates on a staging copy, then test one runtime upgrade at a time.', 'site-internals' ); ?></li>
                                <li><?php esc_html_e( 'Verify key website functions, administration, errors and performance before applying the tested change to production. Keep a rollback plan.', 'site-internals' ); ?></li>
                            </ol>
                            <p class="wpi-muted"><?php esc_html_e( 'Bundled upstream reference reviewed 2026-12-03; refresh within 180 days. Recorded support assessments apply to the measurement date. The advisor does not test installed plugin/theme compatibility or patch status.', 'site-internals' ); ?></p>
                            <p class="cluster"><a href="https://www.php.net/supported-versions.php"><?php esc_html_e( 'PHP support dates', 'site-internals' ); ?></a><a href="https://wordpress.org/about/requirements/"><?php esc_html_e( 'WordPress requirements', 'site-internals' ); ?></a><a href="https://mariadb.org/about/"><?php esc_html_e( 'MariaDB maintenance', 'site-internals' ); ?></a><a href="https://make.wordpress.org/hosting/handbook/server-environment/"><?php esc_html_e( 'Hosting Handbook', 'site-internals' ); ?></a></p>
        <?php endif; ?></div></details><?php endforeach; ?>
        <div class="panel related"><strong><?php esc_html_e( 'Related existing sections','site-internals' ); ?></strong>
            <span><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=site_info' ) ); ?>"><?php esc_html_e( 'Site Information → PHP','site-internals' ); ?></a><small><?php esc_html_e( 'Detailed configuration and extension versions','site-internals' ); ?></small></span>
            <?php
            if (self::permitted()) :
?>
<span><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=infrastructure' ) ); ?>"><?php esc_html_e( 'Infrastructure → OPcache','site-internals' ); ?></a><small><?php esc_html_e( 'Cache runtime evidence','site-internals' ); ?></small></span><?php endif; ?>
            <span><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history&wpi_area=runtime' ) ); ?>"><?php esc_html_e( 'Findings → History & changes','site-internals' ); ?></a><small><?php esc_html_e( 'Recorded diagnostic results','site-internals' ); ?></small></span>
        </div></div></section></div>
        <?php
    }

    /**
     * Meter.
     *
     * @param string $key Key.
     */
    private static function meter(string $key): void
    {
        $labels=array('workers'=>array('PHP workers','Existing FPM workers'),
            'memory'=>array('PHP memory','Sampled admin request'),'opcache'=>array('OPcache memory','Occupied cache capacity'),);
        $item=$labels[$key];
        ?>
        <div class="meter" data-meter="<?php echo esc_html( $key ); ?>"><svg class="ring" viewBox="0 0 120 120" aria-hidden="true" focusable="false">
        <?php
        for ($i=0;$i<24;++$i) :
?>
<line x1="60" y1="4" x2="60" y2="9" class="ring-tick" transform="rotate(<?php echo esc_attr( (string) ($i*15) ); ?> 60 60)"/><?php endfor; ?>
        <circle cx="60" cy="60" r="44" class="ring-track"/><circle cx="60" cy="60" r="44" class="ring-value" stroke-dasharray="0 276.460" transform="rotate(-90 60 60)" visibility="hidden"/>
        <text x="60" y="66" text-anchor="middle" class="ring-text">—</text></svg><strong><?php echo esc_html( TextCatalog::get( $item[0] ) ); ?></strong><span class="meter-value"><?php esc_html_e( 'Not measured','site-internals' ); ?></span><small><?php echo esc_html( TextCatalog::get( $item[1] ) ); ?></small><span class="wpi-php-sr" data-meter-description></span></div>
        <?php
    }

    /**
     * Group icon.
     *
     * @param string $key Key.
     */
    private static function group_icon(string $key): void
    {
        switch ($key) {
        case 'runtime': 
                echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 4 8 8 10 4-2 8-5 8-10V6l-8-3z"/><path d="m9 12 2 2 4-4"/></svg>';
            break;
        case 'memory': 
                echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="7" width="18" height="10"/><path d="M6 17v3m4-3v3m4-3v3m4-3v3M7 10v4m5-4v4m5-4v4"/></svg>';
            break;
        case 'limits': 
                echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 18a9 9 0 1 1 16 0M12 14l5-5"/><circle cx="12" cy="14" r="1"/></svg>';
            break;
        case 'extensions': 
                echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 10 5-10 5L2 8l10-5zM2 12l10 5 10-5M2 16l10 5 10-5"/></svg>';
            break;
        case 'wordpress': 
                echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>';
            break;
        case 'advisor': 
                echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 4 8 8 10 4-2 8-5 8-10V6l-8-3z"/><path d="m9 12 2 2 4-4"/></svg>';
            break;
        }
    }
}
