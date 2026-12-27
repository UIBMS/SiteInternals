<?php
/**
 * Plugin quality definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once dirname( __DIR__ ).'/Diagnostics/class-corereportstore.php';
require_once dirname( __DIR__ ).'/Diagnostics/class-componentaccess.php';
require_once dirname( __DIR__ ).'/Inspector/class-qualityscore.php';
require_once dirname( __DIR__ ).'/Inspector/class-nativestandards.php';
use UIBMS\WPInternals\Diagnostics\{ComponentAccess,CoreReportStore};
use UIBMS\WPInternals\Inspector\{QualityScore,NativeStandards,InspectionTarget};
require_once dirname( __DIR__ ).'/Inspector/class-inspectiontarget.php';

/** Both plugin inventories read the same per-site snapshot. No inspection on GET. */
final class PluginQuality
{
    /**
     * Index.
     *
     * @var mixed
     */
    private static $index=array();
    /**
     * Allowed.
     *
     * @return bool
     */
    private static function allowed(): bool
    {
        return !is_multisite() && ComponentAccess::allowed( 'components.plugins' );
    }

    /**
     * Read.
     *
     * @param string $file File.
     * @return array|null
     */
    public static function read(string $file): ?array
    {
        if (!self::allowed()) {
return null;
        }
        global $wpdb;
        $site=(int) get_current_blog_id();
        if (!isset( self::$index[$site] )) {
            try {
                $store=new CoreReportStore( $wpdb,false,false,false,false,true );
                self::$index[$site]=$store->get( 'quality_index' )??array();
            } catch (\Throwable $e) {
self::$index[$site]=array(); }
        }
        $r=self::$index[$site][hash( 'sha256',$file )][0]??null;
        if (!is_array( $r ) || ($r['file']??'')!==$file || !is_string( $r['version']??null ) ||
            !is_int( $r['time']??null ) || !is_array( $r['marks']??null ) ||
            !(array_keys( $r['marks'] )===array_keys( QualityScore::WEIGHTS )||
              (($r['model']??null)==='2.0'&&array_keys( $r['marks'] )===array('security','wordpress','performance','maintainability'))||
              (in_array( $r['model']??null,array('1.0','1.1'),true )&&array_keys( $r['marks'] )===array('security','wordpress','php','performance','maintainability'))) ||
            !in_array( $r['grade']??null,array('','A+','A','B','C','D','E','F'),true )) {
return null;
        }
        foreach (array_merge( array_values( $r['marks'] ),array($r['score']??null) ) as $mark) {
            if (null !== $mark && (!is_int( $mark ) || $mark<0 || $mark>100)) {
return null;
            }
        }
        if ( ( $r['model'] ?? '' ) === QualityScore::MODEL &&
            ( QualityScore::grade( $r['score'] ?? null ) !== $r['grade'] ||
                ( ! empty( $r['partial'] ) && null !== ( $r['score'] ?? null ) ) ) ) {
            return null;
        }
        return $r;
    }

    /**
     * Stale.
     *
     * @param array  $r R.
     * @param string $version Version.
     * @return bool
     */
    public static function stale(array $r,string $version): bool
    {
        if ( $r['version'] !== $version || ( $r['model'] ?? '' ) !== QualityScore::MODEL ||
            ( $r['bundle'] ?? '' ) !== NativeStandards::ARCHIVE_SHA256 || ( $r['php_runtime'] ?? '' ) !== PHP_VERSION ) {
            return true;
        }
        // No background inventory walk: detect main-file or root replacement on admin reads.
        if ( defined( 'WP_PLUGIN_DIR' ) ) {
            $stamp = InspectionTarget::current_stamp( $r['file'] ?? '', $version );
            return ! is_string( $stamp ) || ! is_string( $r['source_stamp'] ?? null ) || ! hash_equals( $r['source_stamp'], $stamp );
        }
        return false;
    }

    /**
     * Shared compact and expanded presentation; historical marks never masquerade as current.
     *
     * @param array|null $r R.
     * @param string     $version Version.
     * @return array
     */
    public static function rating(?array $r,string $version): array
    {
        $grade='';
$score='';
$status=__( 'Not rated','site-internals' );
        if ($r) {
            if (self::stale( $r,$version )) {
$status=__( 'Outdated · inspect again','site-internals' );
            } elseif (!empty( $r['syntax'] )) {
$status=__( 'PHP review needed','site-internals' );
            } elseif (!empty( $r['critical_review'] ) && !is_int( $r['score']??null )) {
$status=__( 'Critical security review · grade withheld','site-internals' );
            } elseif (!empty( $r['partial'] )) {
$status=__( 'Incomplete inspection · grade withheld','site-internals' );
            } elseif (!is_int( $r['score']??null )) {
$status=__( 'Insufficient coverage','site-internals' );
            } elseif (in_array( $r['grade']??null,array('A+','A','B','C','D','E','F'),true )) {
                $grade=$r['grade'];
$score=$r['score'].'/100';
                $status=!empty( $r['critical_review'] )?__( 'Provisional · Critical security review','site-internals' ):(!empty( $r['review'] )?__( 'Provisional · Security review','site-internals' ):(!empty( $r['counts']['status_review'] )?__( 'Provisional · Review required','site-internals' ):__( 'Provisional','site-internals' )));
            }
        }
        return array('grade'=>$grade,'score_text'=>$score,'rating_status'=>$status,'label'=>trim( implode( ' · ',array_filter( array($grade,$score,$status) ) ) ));
    }

    /**
     * Label.
     *
     * @param array|null $r R.
     * @param string     $version Version.
     * @return string
     */
    public static function label(?array $r,string $version): string
    {
return self::rating( $r,$version )['label'];}

    /**
     * Compact.
     *
     * @param array|null $r R.
     * @param string     $version Version.
     */
    public static function compact(?array $r,string $version): void
    {
        $d=self::rating( $r,$version );
        ?><span class="wpi-grade-box wpi-grade-compact" data-grade="<?php echo esc_attr( $d['grade'] ); ?>" data-quality-compact-grade 
        <?php
        if ('' === $d['grade']) {
echo 'hidden';
        }
        ?>
        ><?php echo esc_html( $d['grade'] ); ?></span><span class="wpi-grade-score" data-quality-compact-score 
        <?php
        if ('' === $d['score_text']) {
echo 'hidden';
        }
        ?>
        ><?php echo esc_html( $d['score_text'] ); ?></span><small class="wpi-grade-status" data-quality-compact-status><?php echo esc_html( $d['rating_status'] ); ?></small>
        <?php
    }

    /**
     * Format the unweighted Third-party libraries indicator for PHP and JS rendering.
     *
     * @param array $r Saved assessment.
     * @return array
     */
    public static function vendor_display( array $r ): array {
        $summary  = is_array( $r['vendor_summary'] ?? null ) ? $r['vendor_summary'] : array();
        $files    = (int) ( $summary['files'] ?? ( $r['vendor_files'] ?? 0 ) );
        $findings = (int) ( $summary['findings'] ?? ( $r['vendor_findings'] ?? 0 ) );
        $mark     = $r['vendor_mark'] ?? null;
        $rated    = $files > 0 && is_int( $mark ) && $mark >= 0 && $mark <= 100;
        if ( 0 === $files ) {
            return array(
                'present' => false,
                'mark'    => null,
                'label'   => __( 'None', 'site-internals' ),
                'note'    => __( 'No third-party vendor directories detected.', 'site-internals' ),
            );
        }
        $parts = array();
        /* translators: %d: third-party vendor PHP file count. */
        $parts[] = sprintf( __( '%d vendor files', 'site-internals' ), $files );
        if ( ! empty( $summary['critical'] ) ) {
            /* translators: %d: critical security observations in vendor files. */
            $parts[] = sprintf( __( '%d critical', 'site-internals' ), (int) $summary['critical'] );
        }
        if ( ! empty( $summary['high'] ) ) {
            /* translators: %d: high security observations in vendor files. */
            $parts[] = sprintf( __( '%d high', 'site-internals' ), (int) $summary['high'] );
        }
        if ( ! empty( $summary['compatibility'] ) ) {
            /* translators: %d: compatibility observations in vendor files. */
            $parts[] = sprintf( __( '%d compat', 'site-internals' ), (int) $summary['compatibility'] );
        } elseif ( empty( $summary['critical'] ) && empty( $summary['high'] ) ) {
            /* translators: %d: total universal observations in vendor files. */
            $parts[] = sprintf( __( '%d observations', 'site-internals' ), $findings );
        }
        return array(
            'present' => true,
            'mark'    => $rated ? $mark : null,
            'label'   => $rated ? $mark . '/100' : __( 'N/A', 'site-internals' ),
            'note'    => implode( ' · ', $parts ),
        );
    }

    /**
     * Fields.
     *
     * @param array  $r R.
     * @param string $version Version.
     * @return array
     */
    public static function fields(array $r,string $version): array
    {
        $stale=self::stale( $r,$version );
        $notes=array();
        if ($stale) {
$notes[]=__( 'Previous assessment. Inspect again for the current version and rules.','site-internals' );
        }
        if (($r['model']??'')!==QualityScore::MODEL) {
$notes[]=__( 'The previous assessment used a different scoring model. It is not recalculated until a new inspection.','site-internals' );
        }
        if (!empty( $r['critical_review'] )) {
            if (is_int( $r['score']??null )) {
                /* translators: %d: score ceiling applied for unresolved critical security observations. */
                $notes[]=sprintf( __( 'Unresolved critical security observations cap the score at %d (E).','site-internals' ),QualityScore::CRITICAL_REVIEW_CAP );
            } else {
                $notes[]=__( 'Unresolved critical security observations withhold the grade.','site-internals' );
            }
        } elseif ($r['review']) {
$notes[]=__( 'Security findings require review.','site-internals' );
        }
        if ($r['syntax']) {
$notes[]=__( 'The host PHP parser rejected one or more files. Overall grade withheld.','site-internals' );
        }
        if ($r['partial'] && ($r['model']??'')!==QualityScore::MODEL) {
            /* translators: %1$d: skipped PHP files; %2$d: unsupported entries. */
            $notes[]=sprintf( __( 'Partial evidence. Skipped PHP files: %1$d. Unsupported entries: %2$d.','site-internals' ),$r['skipped'],$r['unsafe'] );
        } elseif ($r['partial']) {
            /* translators: %1$d: skipped PHP files; %2$d: unsupported entries. */
            $notes[]=sprintf( __( 'Partial evidence. Skipped PHP files: %1$d. Unsupported entries: %2$d. The overall grade is withheld; category marks reflect observed evidence only.','site-internals' ),$r['skipped'],$r['unsafe'] );
        }
        if (!empty( $r['provisional'] )&&!$stale) {
$notes[]=__( 'Static rating only; review deductions reflect uncertainty, not confirmed defects. Unavailable checks are not passed. Not a verified public rating.','site-internals' );
        }
        if ( is_array( $r['omissions'] ?? null ) && ! empty( $r['skipped'] ) ) {
            /* translators: %1$d: files omitted for estimated memory; %2$d: files omitted after analyzer failure. */
            $notes[] = sprintf( __( 'File omissions: %1$d memory preflight, %2$d analyzer failure. Individual reasons are available in retained findings.', 'site-internals' ), (int) ( $r['omissions']['memory'] ?? 0 ), (int) ( $r['omissions']['analysis'] ?? 0 ) );
        }
        if ( $r['unknown'] ) {
            /* translators: %d: unresolved dynamic expression count. */
            $notes[] = sprintf( __( 'Dynamic expressions not resolved by static checks: %d.', 'site-internals' ), $r['unknown'] );
        }
        if ( ($r['model'] ?? '' ) === QualityScore::MODEL ) {
            $limited = $r['limited_families'] ?? array();
            $notes[] = __( 'Source snapshot: main-file and plugin-root metadata are checked on display. Nested same-version changes require reinspection.', 'site-internals' );
            if ( isset( $r['rated_weight'] ) && $r['rated_weight'] < 100 ) {
                /* translators: %d: total weight of the categories with available marks. */
                $notes[] = sprintf( __( 'Available categories represent %d%% of the total model weight; the overall score is normalized across rated categories.', 'site-internals' ), (int) $r['rated_weight'] );
            }
            if ( ! empty( $r['vendor_files'] ) ) {
                /* translators: %1$d: third-party vendor PHP file count; %2$d: universal PHP security and compatibility observations in vendor libraries. */
                $notes[] = sprintf( __( 'Third-party vendor files (%1$d) are checked for universal PHP security, syntax and PHP version compatibility (%2$d observations), while WordPress-only conventions are excluded.', 'site-internals' ), (int) $r['vendor_files'], (int) ( $r['vendor_findings'] ?? 0 ) );
            }
            /* translators: %d: number of PHP files with targeted static context checks. */
            $notes[] = sprintf( __( 'Targeted context checks: %d PHP files. Full dataflow coverage is not claimed.', 'site-internals' ), (int) ( $limited['advanced_dataflow'] ?? 0 ) );
            if ( ! empty( $limited['cross_version_compatibility'] ) && is_int( $r['php_minimum'] ?? null ) ) {
                $minimum = intdiv( $r['php_minimum'], 10000 ) . '.' . intdiv( $r['php_minimum'] % 10000, 100 );
                /* translators: %1$s: declared PHP minimum version; %2$s: maximum PHP version; %3$d: PHP files evaluated with selected compatibility rules. */
                $notes[] = sprintf( __( 'Selected compatibility rules: declared PHP %1$s through %2$s, %3$d files. Not a complete version audit.', 'site-internals' ), $minimum, intdiv( $r['php_maximum'], 10000 ) . '.' . intdiv( $r['php_maximum'] % 10000, 100 ), (int) $limited['cross_version_compatibility'] );
            } else {
                $notes[] = __( 'Compatibility is not rated: no supported declared PHP minimum or insufficient source evidence. Detected removed and deprecated PHP APIs remain visible in the findings.', 'site-internals' );
            }
        }
        return self::rating( $r,$version )+array(
            'overall'=>self::rating( $r,$version )['score_text'],
            /* translators: %1$s: inspection coverage percentage; %2$s: PHP file coverage percentage. */
            'coverage'=>(($r['model']??'')===QualityScore::MODEL||is_int( $r['coverage']??null ))?sprintf( __( 'Inspection coverage: %1$s · PHP file coverage: %2$s (7 check families; equal weight per family/file)','site-internals' ),is_int( $r['coverage']??null )?$r['coverage'].'%':__( 'Unknown','site-internals' ),is_int( $r['file_coverage']??null )?$r['file_coverage'].'%':__( 'Unknown','site-internals' ) ):__( 'Coverage not calculated by the previous model.','site-internals' ),
            'stamp'=>sprintf(
                /* translators: %1$s: saved date and time; %2$s: plugin version; %3$d: inspected PHP file count; %4$s: scoring model. */
                __( 'Saved %1$s · v%2$s · %3$d PHP files · Model %4$s','site-internals' ),
                wp_date( get_option( 'date_format' ).' '.get_option( 'time_format' ),$r['time'] ),
                $r['version'],
                $r['files'],
                $r['model']
            ),
            'notice'=>implode( ' ',$notes ),
            'vendor'=>self::vendor_display( $r ),
            'validation'=>$stale?__( 'Previous PHP validation','site-internals' ):($r['syntax']?__( 'PHP syntax: review needed','site-internals' ):($r['partial']?__( 'PHP syntax: incomplete','site-internals' ):__( 'PHP syntax: passed on the installed PHP version','site-internals' ))),
        );
    }

    /**
     * Categories.
     *
     * @return array
     */
    public static function categories(): array
    {
        return array('security'=>__( 'Security','site-internals' ),'wordpress'=>__( 'WordPress Compliance','site-internals' ),
            'performance'=>__( 'Performance','site-internals' ),'maintainability'=>__( 'Maintainability','site-internals' ),
            'conventions'=>__( 'Coding Conventions','site-internals' ),'compatibility'=>__( 'Compatibility','site-internals' ),);
    }

    /**
     * Render.
     *
     * @param array|null    $r R.
     * @param string        $version Version.
     * @param callable|null $actions Optional footer actions renderer (right-aligned beneath Third-party libraries).
     */
    public static function render(?array $r,string $version,?callable $actions=null): void
    {
        $display=$r?self::fields( $r,$version ):array();
        $stale=$r?self::stale( $r,$version ):false;
        $php_range='—';
        if ($r && is_int( $r['php_minimum']??null )) {
            $php_min=intdiv( $r['php_minimum'],10000 ).'.'.intdiv( $r['php_minimum']%10000,100 );
            $php_max=is_int( $r['php_maximum']??null )?intdiv( $r['php_maximum'],10000 ).'.'.intdiv( $r['php_maximum']%10000,100 ):'8.5';
            $php_range=$php_min.'–'.$php_max;
        }
        $syntax_ok=$r && !$stale && empty( $r['syntax'] ) && empty( $r['partial'] );
        $cov_summary=__( 'Scan scope & limits','site-internals' );
        ?>
        <section class="wpi-quality" data-wpi-quality <?php if (!$r) { echo 'hidden'; } ?>>
            <div class="wpi-p-qgrid">
                <div class="wpi-p-qleft">
                    <div class="wpi-p-qscore-head">
                        <span class="wpi-grade-box wpi-grade-large" data-quality-grade data-grade="<?php echo esc_attr( $display['grade']??'' ); ?>"><?php echo esc_html( ($display['grade']??'')!==''?$display['grade']:'—' ); ?></span>
                        <div>
                            <small class="wpi-p-qeyebrow"><?php esc_html_e( 'Overall score','site-internals' ); ?></small>
                            <strong class="wpi-p-qnum" data-quality-overall><?php echo esc_html( ($display['score_text']??'')!==''?$display['score_text']:'—' ); ?></strong>
                        </div>
                    </div>
                    <small class="wpi-grade-status wpi-p-qstatus" data-quality-rating-status><?php echo esc_html( $display['rating_status']??'' ); ?></small>
                    <dl class="wpi-p-qmeta">
                        <div><dt><?php esc_html_e( 'PHP files','site-internals' ); ?></dt><dd data-quality-files><?php echo esc_html( $r?number_format_i18n( (int) ( $r['files']??0 ) ):'0' ); ?></dd></div>
                        <div><dt><?php esc_html_e( 'File coverage','site-internals' ); ?></dt><dd data-quality-file-cov><?php echo esc_html( $r && is_int( $r['file_coverage']??null )?$r['file_coverage'].'%':__( 'Unknown','site-internals' ) ); ?></dd></div>
                        <div><dt><?php esc_html_e( 'Declared PHP','site-internals' ); ?></dt><dd data-quality-php-range><?php echo esc_html( $php_range ); ?></dd></div>
                        <div><dt><?php esc_html_e( 'Syntax check','site-internals' ); ?></dt><dd class="<?php echo $syntax_ok?'wpi-p-qok':''; ?>" data-quality-validation><?php echo esc_html( $syntax_ok?__( 'Passed','site-internals' ):($stale?__( 'Outdated','site-internals' ):(!empty( $r['syntax'] )?__( 'Review needed','site-internals' ):__( 'Incomplete','site-internals' ))) ); ?></dd></div>
                    </dl>
                    <small class="wpi-muted" data-quality-stamp hidden><?php echo esc_html( $display['stamp']??'' ); ?></small>
                </div>
                <div class="wpi-p-qright">
                    <div class="wpi-quality-categories">
                        <?php
                        foreach (self::categories() as $key=>$name) :
                            $value=$r['marks'][$key]??null;
                            ?>
                            <div class="wpi-quality-line" data-quality-key="<?php echo esc_attr( $key ); ?>">
                                <span><?php echo esc_html( $name ); ?></span>
                                <meter aria-label="<?php echo esc_attr( $name ); ?>" min="0" max="100" low="50" high="80" optimum="100" value="<?php echo esc_attr( (string) ($value??0) ); ?>" <?php if (null === $value) { echo 'hidden'; } ?>></meter>
                                <strong><?php echo esc_html( null === $value?__( 'N/A','site-internals' ):$value.'/100' ); ?></strong>
                            </div>
                        <?php endforeach; ?>
                        <?php if (isset( $r['marks']['php'] )) : ?>
                            <div class="wpi-quality-line" data-quality-legacy><span><?php esc_html_e( 'Previous PHP mark','site-internals' ); ?></span><strong><?php echo esc_html( $r['marks']['php'].'/100' ); ?></strong></div>
                        <?php endif; ?>
                    </div>
                    <?php $vendor = $display['vendor'] ?? self::vendor_display( $r ?? array() ); ?>
                    <details class="wpi-quality-vendor" data-quality-vendor>
                        <summary class="wpi-quality-vendor-summary">
                            <span class="wpi-quality-vendor-label"><?php esc_html_e( 'Third-party libraries', 'site-internals' ); ?><small class="wpi-muted"><?php esc_html_e( 'Unweighted · info', 'site-internals' ); ?></small></span>
                            <strong data-quality-vendor-score><?php echo esc_html( $vendor['label'] ); ?></strong>
                        </summary>
                        <div class="wpi-quality-vendor-body">
                            <meter aria-label="<?php esc_attr_e( 'Third-party libraries', 'site-internals' ); ?>" min="0" max="100" low="50" high="80" optimum="100" value="<?php echo esc_attr( (string) ( $vendor['mark'] ?? 0 ) ); ?>" <?php echo null === $vendor['mark'] ? 'hidden' : ''; ?>></meter>
                            <small class="wpi-muted wpi-quality-vendor-note" data-quality-vendor-note><?php echo esc_html( $vendor['note'] ); ?></small>
                        </div>
                    </details>
                    <div class="wpi-p-qfooter">
                        <details class="wpi-p-qlimits">
                            <summary><?php echo esc_html( $cov_summary ); ?></summary>
                            <div class="wpi-p-scope-list">
                                <div>
                                    <strong><?php esc_html_e( 'Checked','site-internals' ); ?></strong>
                                    <span>
                                        <?php
                                        if ( $r ) {
                                            $fc = is_int( $r['file_coverage'] ?? null ) ? $r['file_coverage'] . '%' : __( 'partial','site-internals' );
                                            /* translators: 1: PHP file coverage, 2: file count, 3: PHP version range. */
                                            echo esc_html( sprintf( __( '%1$s of PHP files (%2$s files) — syntax, WordPress coding standards, Plugin Check rules, targeted context checks, and declared PHP compatibility (%3$s).','site-internals' ), $fc, number_format_i18n( (int) ( $r['files'] ?? 0 ) ), $php_range ) );
                                        } else {
                                            esc_html_e( 'Run an inspection to evaluate PHP syntax, WordPress standards, security rules, and compatibility.','site-internals' );
                                        }
                                        ?>
                                    </span>
                                </div>
                                <div>
                                    <strong><?php esc_html_e( 'Not checked','site-internals' ); ?></strong>
                                    <span><?php esc_html_e( 'Runtime behavior, full cross-file dataflow, and live execution on other PHP versions. Static analysis never runs plugin code.','site-internals' ); ?></span>
                                </div>
                                <div>
                                    <strong><?php esc_html_e( 'Score note','site-internals' ); ?></strong>
                                    <span><?php esc_html_e( 'Review deductions reflect uncertainty, not confirmed exploits. This is a private diagnostic assessment, not an official public certification.','site-internals' ); ?></span>
                                </div>
                            </div>
                            <p class="wpi-muted" data-quality-coverage hidden><?php echo esc_html( $display['coverage']??'' ); ?></p>
                            <p class="wpi-muted" data-quality-notice hidden><?php echo esc_html( $display['notice']??'' ); ?></p>
                        </details>
                        <?php if (null !== $actions) : ?>
                            <div class="wpi-p-qactions"><?php $actions(); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php
    }

    /**
     * Explain the current model once, after the plugin inventory.
     */
    public static function render_methodology(): void
    {
        ?>
        <details class="panel wpi-quality-method"><summary><?php esc_html_e( 'How the Plugin Quality Index works','site-internals' ); ?></summary>
            <div class="wpi-quality-method-content">
                <section>
                    <h4><?php echo esc_html( sprintf( /* translators: Scoring model version. */__( 'Category weights · Model %s','site-internals' ),QualityScore::MODEL ) ); ?></h4>
                    <dl class="wpi-quality-method-weights">
                        <?php foreach (QualityScore::WEIGHTS as $key=>$weight) : ?>
                        <div><dt><?php echo esc_html( self::categories()[$key] ); ?></dt><dd><?php echo esc_html( (string) $weight.'%' ); ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <p><?php esc_html_e( 'N/A means insufficient evidence. When only Compatibility is unrated (missing Requires PHP in the main header and readme.txt), the overall score is normalized across the remaining 90% weight. Whole-number marks and weighted scores round down; weighting uses the exact deductions.', 'site-internals' ); ?></p>
                </section>
                <section>
                    <h4><?php esc_html_e( 'Point deductions','site-internals' ); ?></h4>
                    <table class="wpi-quality-method-deductions">
                        <thead><tr><th scope="col"><?php esc_html_e( 'Severity','site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Confirmed','site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Review','site-internals' ); ?></th></tr></thead>
                        <tbody>
                            <?php
                            $levels = array( 'critical' => __( 'Critical', 'site-internals' ), 'high' => __( 'High', 'site-internals' ), 'moderate' => __( 'Moderate', 'site-internals' ), 'low' => __( 'Low', 'site-internals' ) );
                            foreach ( $levels as $level => $level_label ) :
                                ?>
                                <tr><th scope="row"><?php echo esc_html( $level_label ); ?></th><td><?php echo esc_html( '-' . QualityScore::DEDUCTIONS[ $level ] ); ?></td><td><?php echo esc_html( '-' . ( QualityScore::REVIEW_UNITS[ $level ] / 2 ) ); ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p>
                    <?php
                        /* translators: %d: maximum review deduction per category. */
                        echo esc_html( sprintf( __( 'Non-critical deductions scale logarithmically above 1,000 lines of first-party PHP and use per-rule diminishing returns so large codebases are rated fairly. Documented phpcs:ignore rationales reduce non-critical review uncertainty by 50%%. Unresolved reviews are capped at %d points per category. Third-party vendor directories are tracked separately. Justified exceptions and duplicates do not deduct points.', 'site-internals' ), QualityScore::REVIEW_LIMIT ) );
                        ?>
                        </p>
                    <p>
                    <?php
                        /* translators: %1$d: confirmed critical cap; %2$d: confirmed high cap; %3$d: unresolved critical review cap. */
                        echo esc_html( sprintf( __( 'Confirmed critical/high security findings are never diluted by codebase size and cap the score at %1$d/%2$d. Unresolved critical security sinks (eval, command execution, backticks) cap the score at %3$d (E) instead of hiding the grade; grade withholding is reserved for incomplete file coverage or PHP syntax errors.', 'site-internals' ), QualityScore::CRITICAL_CONFIRMED_CAP, QualityScore::HIGH_CONFIRMED_CAP, QualityScore::CRITICAL_REVIEW_CAP ) );
                        ?>
                        </p>
                </section>
                <section>
                    <h4><?php esc_html_e( 'Grading scale','site-internals' ); ?></h4>
                    <dl class="wpi-quality-method-grades">
                        <?php
                        $upper = 100;
                        foreach ( QualityScore::GRADES as $grade => $threshold ) :
                            $range = $threshold . '–' . $upper;
                            $upper = $threshold - 1;
                            ?>
                        <div><dt class="wpi-grade-box" data-grade="<?php echo esc_attr( $grade ); ?>"><?php echo esc_html( $grade ); ?></dt><dd><?php echo esc_html( $range ); ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                </section>
                <section>
                    <h4><?php esc_html_e( 'Coverage and limitations','site-internals' ); ?></h4>
                    <p><?php esc_html_e( 'Coverage is separate from quality: equal family/file units for parser, WPCS, Plugin Check static, local checks, runtime checks, advanced dataflow and cross-version compatibility. Targeted context and selected version checks are reported separately because they do not represent complete coverage of the advanced families. Runtime checks are not evaluated.','site-internals' ); ?></p>
                    <p><?php esc_html_e( 'Parser rejection or incomplete file coverage withholds the overall grade. Static scores are provisional estimates, not public certifications. Comments cannot suppress findings; only independently verified source evidence can validate an exception. Compatibility covers selected rules, not every PHP feature or runtime behavior. A supported declared minimum PHP version is required for a compatibility mark. Ratings describe the inspected source snapshot. Main-file and root metadata changes invalidate the rating; nested same-version edits require a new inspection. Earlier ratings remain historical.','site-internals' ); ?></p>
                </section>
            </div>
        </details>
        <?php
    }

    /**
     * Register.
     */
    public static function register(): void
    {
        if (!self::allowed()) {
return;
        }
        add_filter(
            'manage_plugins_columns',
            static function ($columns) {
            $columns['uibms_wpi_quality']=__( 'Plugin quality','site-internals' );
            return $columns;
            }
        );
        add_action(
            'manage_plugins_custom_column',
            static function ($column,$file,$data) {
            if ('uibms_wpi_quality' !== $column || !self::allowed()) {
            return;
            }
            $r=self::read( $file );
            $key=hash( 'sha256',$file );
            $url=add_query_arg( array('page'=>'wp-internals','wpi_view'=>'plugins','wpi_plugin_item'=>$key),admin_url( 'admin.php' ) ).'#wpi-plugin-'.$key;
            ?>
            <a class="wpi-native-quality" href="<?php echo esc_url( $url ); ?>"><?php self::compact( $r,(string) ($data['Version']??'') ); ?></a>
            <?php
            if ($r) {
            ?>
            <br><small><?php echo esc_html( wp_date( get_option( 'date_format' ),$r['time'] ) ); ?></small>
            <?php
            }
            },
            10,
            3
        );
    }
}
