<?php
namespace UIBMS\WPInternals\Admin;

if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Diagnostics/CoreReportStore.php';
require_once dirname(__DIR__).'/Diagnostics/ComponentAccess.php';
require_once dirname(__DIR__).'/Inspector/QualityScore.php';
require_once dirname(__DIR__).'/Inspector/NativeStandards.php';
use UIBMS\WPInternals\Diagnostics\{ComponentAccess,CoreReportStore};
use UIBMS\WPInternals\Inspector\{QualityScore,NativeStandards};

/** Both plugin inventories read the same per-site snapshot. No inspection on GET. */
final class PluginQuality
{
    private static $index=[];
    private static function allowed(): bool
    {
        return !is_multisite() && ComponentAccess::allowed('components.plugins');
    }

    public static function read(string $file): ?array
    {
        if (!self::allowed()) return null;
        global $wpdb;
        $site=(int)get_current_blog_id();
        if (!isset(self::$index[$site])) {
            try {
                $store=new CoreReportStore($wpdb,false,false,false,false,true);
                self::$index[$site]=$store->get('quality_index')??[];
            } catch (\Throwable $e) { self::$index[$site]=[]; }
        }
        $r=self::$index[$site][hash('sha256',$file)][0]??null;
        if (!is_array($r) || ($r['file']??'')!==$file || !is_string($r['version']??null) ||
            !is_int($r['time']??null) || !is_array($r['marks']??null) ||
            !(array_keys($r['marks'])===array_keys(QualityScore::WEIGHTS)||
              (($r['model']??null)==='2.0'&&array_keys($r['marks'])===['security','wordpress','performance','maintainability'])||
              (in_array($r['model']??null,['1.0','1.1'],true)&&array_keys($r['marks'])===['security','wordpress','php','performance','maintainability'])) ||
            !in_array($r['grade']??null,['','A+','A','B','C','D','E','F'],true)) return null;
        foreach (array_merge(array_values($r['marks']),[$r['score']??null]) as $mark) {
            if ($mark!==null && (!is_int($mark) || $mark<0 || $mark>100)) return null;
        }
        return $r;
    }

    public static function stale(array $r,string $version): bool
    {
        return $r['version']!==$version || ($r['model']??'')!==QualityScore::MODEL ||
            ($r['bundle']??'')!==NativeStandards::ARCHIVE_SHA256 || ($r['php']??'')!==PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;
    }

    /** Shared compact and expanded presentation; historical marks never masquerade as current. */
    public static function rating(?array $r,string $version): array
    {
        $grade='';$score='';$status=__('Not rated','site-internals');
        if($r){
            if(self::stale($r,$version))$status=__('Outdated · inspect again','site-internals');
            elseif(!empty($r['syntax']))$status=__('PHP review needed','site-internals');
            elseif(!empty($r['critical_review']))$status=__('Critical security review · grade withheld','site-internals');
            elseif(!is_int($r['score']??null))$status=__('Insufficient coverage','site-internals');
            elseif(in_array($r['grade']??null,['A+','A','B','C','D','E','F'],true)){
                $grade=$r['grade'];$score=$r['score'].'/100';
                $status=!empty($r['review'])?__('Provisional · Security review','site-internals'):(!empty($r['counts']['status_review'])?__('Provisional · Review required','site-internals'):__('Provisional','site-internals'));
            }
        }
        return ['grade'=>$grade,'score_text'=>$score,'rating_status'=>$status,'label'=>trim(implode(' · ',array_filter([$grade,$score,$status])))];
    }

    public static function label(?array $r,string $version): string
    {return self::rating($r,$version)['label'];}

    public static function compact(?array $r,string $version): void
    {
        $d=self::rating($r,$version);
        ?><span class="wpi-grade-box wpi-grade-compact" data-grade="<?php echo esc_attr($d['grade']); ?>" data-quality-compact-grade <?php if($d['grade']==='')echo 'hidden'; ?>><?php echo esc_html($d['grade']); ?></span><span class="wpi-grade-score" data-quality-compact-score <?php if($d['score_text']==='')echo 'hidden'; ?>><?php echo esc_html($d['score_text']); ?></span><small class="wpi-grade-status" data-quality-compact-status><?php echo esc_html($d['rating_status']); ?></small><?php
    }

    public static function fields(array $r,string $version): array
    {
        $stale=self::stale($r,$version);
        $notes=[];
        if ($stale) $notes[]=__('Previous assessment. Inspect again for the current version and rules.','site-internals');
        if (($r['model']??'')!==QualityScore::MODEL) $notes[]=__('The previous grade used different weights and rules. It is not recalculated until a new inspection.','site-internals');
        if (!empty($r['critical_review'])) $notes[]=__('Unresolved critical security observations withhold the grade.','site-internals');
        elseif ($r['review']) $notes[]=__('Security findings require review.','site-internals');
        if ($r['syntax']) $notes[]=__('The host PHP parser rejected one or more files. Overall grade withheld.','site-internals');
        /* translators: %1$d: skipped PHP files; %2$d: unsupported entries. */
        if ($r['partial']) $notes[]=sprintf(__('Partial evidence. Skipped PHP files: %1$d. Unsupported entries: %2$d.','site-internals'),$r['skipped'],$r['unsafe']);
        if(!empty($r['provisional'])&&!$stale)$notes[]=__('Static rating only; review deductions reflect uncertainty, not confirmed defects. Unavailable checks are not passed. Not a verified public rating.','site-internals');
        /* translators: %d: unresolved dynamic expression count. */
        if ($r['unknown']) $notes[]=sprintf(__('Dynamic expressions not resolved by static checks: %d.','site-internals'),$r['unknown']);
        return self::rating($r,$version)+[
            'overall'=>self::rating($r,$version)['score_text'],
            /* translators: %1$s: inspection coverage percentage; %2$s: PHP file coverage percentage. */
            'coverage'=>(($r['model']??'')===QualityScore::MODEL||is_int($r['coverage']??null))?sprintf(__('Inspection coverage: %1$s · PHP file coverage: %2$s (7 check families; equal weight per family/file)','site-internals'),is_int($r['coverage']??null)?$r['coverage'].'%':__('Unknown','site-internals'),is_int($r['file_coverage']??null)?$r['file_coverage'].'%':__('Unknown','site-internals')):__('Coverage not calculated by the previous model.','site-internals'),
            /* translators: %1$s: saved date and time; %2$s: plugin version; %3$d: inspected PHP file count; %4$s: scoring model. */
            'stamp'=>sprintf(__('Saved %1$s · v%2$s · %3$d PHP files · Model %4$s','site-internals'),
                wp_date(get_option('date_format').' '.get_option('time_format'),$r['time']),$r['version'],$r['files'],$r['model']),
            'notice'=>implode(' ',$notes),
            'validation'=>$stale?__('Previous PHP validation','site-internals'):($r['syntax']?__('PHP syntax: review needed','site-internals'):($r['partial']?__('PHP syntax: incomplete','site-internals'):__('PHP syntax: passed on the installed PHP version','site-internals'))),
        ];
    }

    public static function categories(): array
    {
        return ['security'=>__('Security','site-internals'),'wordpress'=>__('WordPress Compliance','site-internals'),
            'performance'=>__('Performance','site-internals'),'maintainability'=>__('Maintainability','site-internals'),
            'conventions'=>__('Coding Conventions','site-internals'),'compatibility'=>__('Compatibility','site-internals')];
    }

    public static function render(?array $r,string $version): void
    {
        $display=$r?self::fields($r,$version):[];
        ?>
        <section class="wpi-quality" data-wpi-quality <?php if(!$r)echo 'hidden'; ?>>
            <div class="wpi-quality-head"><strong><?php esc_html_e('Plugin Quality Index','site-internals'); ?></strong>
            <small class="wpi-muted" data-quality-stamp><?php echo esc_html($display['stamp']??''); ?></small></div>
            <div class="wpi-quality-grid">
                <div class="wpi-quality-mark">
                    <span class="wpi-grade-box wpi-grade-large" data-quality-grade data-grade="<?php echo esc_attr($display['grade']??''); ?>"><?php echo esc_html(($display['grade']??'')?:'—'); ?></span>
                    <div class="wpi-quality-score-copy"><small><?php esc_html_e('Weighted score','site-internals'); ?></small>
                    <strong data-quality-overall><?php echo esc_html(($display['score_text']??'')?:'—'); ?></strong>
                    <small class="wpi-grade-status" data-quality-rating-status><?php echo esc_html($display['rating_status']??''); ?></small></div>
                </div>
                <div class="wpi-quality-categories">
                <?php foreach (self::categories() as $key=>$name): $value=$r['marks'][$key]??null; ?>
                    <div class="wpi-quality-line" data-quality-key="<?php echo esc_attr($key); ?>">
                        <span><?php echo esc_html($name); ?></span>
                        <meter aria-label="<?php echo esc_attr($name); ?>" min="0" max="100" low="50" high="80" optimum="100" value="<?php echo esc_attr((string)($value??0)); ?>" <?php if($value===null)echo 'hidden'; ?>></meter>
                        <strong><?php echo esc_html($value===null?__('N/A','site-internals'):$value.'/100'); ?></strong>
                    </div>
                <?php endforeach; ?>
                    <?php if(isset($r['marks']['php'])): ?>
                    <div class="wpi-quality-line" data-quality-legacy><span><?php esc_html_e('Previous PHP mark','site-internals'); ?></span><strong><?php echo esc_html($r['marks']['php'].'/100'); ?></strong></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="wpi-quality-evidence"><p class="wpi-muted" data-quality-coverage><?php echo esc_html($display['coverage']??''); ?></p>
            <small class="wpi-muted" data-quality-validation><?php echo esc_html($display['validation']??''); ?></small>
            <p class="wpi-inspect-coverage" data-quality-notice <?php if(empty($display['notice']))echo 'hidden'; ?>><?php echo esc_html($display['notice']??''); ?></p></div>
            <details class="wpi-quality-method"><summary><?php esc_html_e('How this score works','site-internals'); ?></summary>
            <p><?php esc_html_e('Model 3.1: Security 35%, WordPress Compliance 20%, Performance 15%, Maintainability 10%, Coding Conventions 10%, Compatibility 10%. N/A means insufficient evidence; only available category weights are normalized. Whole-number marks and weighted scores round down; weighting uses the exact deductions.','site-internals'); ?></p>
            <p><?php esc_html_e('Confirmed unique findings deduct 40/20/8/2 points by critical/high/moderate/low severity in their own category, down to zero. Unresolved reviews deduct 10/5/2/0.5 points by severity, limited to 30 points per category. Justified exceptions and duplicates do not deduct points. Confirmed critical/high security findings cap the score at 39/69. Unresolved high security findings cap the score at 79; unresolved critical security findings withhold the grade. Grades: A+ 95, A 90, B 80, C 70, D 60, E 40, F below 40.','site-internals'); ?></p>
            <p><?php esc_html_e('Coverage is separate from quality: equal family/file units for parser, WPCS, Plugin Check static, local checks, runtime checks, advanced dataflow and cross-version compatibility. The last three are not evaluated. Excluded upstream rules and formatting checks limit the static families. Parser rejection withholds the overall grade. Static scores are provisional estimates, not public certifications. Comments cannot suppress findings; only narrow local proof can validate an exception. Same-version edits require a new inspection.','site-internals'); ?></p>
            </details>
        </section>
        <?php
    }

    public static function register(): void
    {
        if (!self::allowed()) return;
        add_filter('manage_plugins_columns',static function($columns){
            $columns['uibms_wpi_quality']=__('Plugin quality','site-internals');
            return $columns;
        });
        add_action('manage_plugins_custom_column',static function($column,$file,$data){
            if ($column!=='uibms_wpi_quality' || !self::allowed()) return;
            $r=self::read($file);
            $key=hash('sha256',$file);
            $url=add_query_arg(['page'=>'wp-internals','wpi_view'=>'plugins','wpi_plugin_item'=>$key],admin_url('admin.php')).'#wpi-plugin-'.$key;
            ?><a class="wpi-native-quality" href="<?php echo esc_url($url); ?>"><?php self::compact($r,(string)($data['Version']??'')); ?></a><?php
            if ($r) { ?><br><small><?php echo esc_html(wp_date(get_option('date_format'),$r['time'])); ?></small><?php }
        },10,3);
    }
}
