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
              (in_array($r['model']??null,['1.0','1.1'],true)&&array_keys($r['marks'])===['security','wordpress','php','performance','maintainability'])) ||
            !in_array($r['grade']??null,['','A','B','C','D','F'],true)) return null;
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

    public static function label(?array $r,string $version): string
    {
        if (!$r) return __('Not rated','site-internals');
        if (self::stale($r,$version)) return __('Outdated','site-internals');
        if (!empty($r['syntax'])) return __('PHP review needed','site-internals');
        if (!is_int($r['score']??null)) return __('Insufficient coverage','site-internals');
        $label=$r['grade'].' · '.$r['score'].'/100';
        return !empty($r['review'])?$label.' · '.__('Security review','site-internals'):$label;
    }

    public static function fields(array $r,string $version): array
    {
        $stale=self::stale($r,$version);
        $notes=[];
        if ($stale) $notes[]=__('Previous assessment. Inspect again for the current version and rules.','site-internals');
        if (($r['model']??'')!==QualityScore::MODEL) $notes[]=__('The previous grade used different weights and rules. It is not recalculated until a new inspection.','site-internals');
        if ($r['review']) $notes[]=__('Review security practices in the findings.','site-internals');
        if ($r['syntax']) $notes[]=__('The host PHP parser rejected one or more files. Overall grade withheld.','site-internals');
        if ($r['partial']) $notes[]=sprintf(__('Grade withheld. Skipped PHP files: %1$d. Unsupported entries: %2$d.','site-internals'),$r['skipped'],$r['unsafe']);
        if ($r['unknown']) $notes[]=sprintf(__('Dynamic expressions not resolved by static checks: %d.','site-internals'),$r['unknown']);
        return [
            'label'=>self::label($r,$version),
            'overall'=>is_int($r['score'])?$r['grade'].' · '.$r['score'].'/100':__('Unrated','site-internals'),
            'stamp'=>sprintf(__('Saved %1$s · v%2$s · %3$d PHP files · Model %4$s','site-internals'),
                wp_date(get_option('date_format').' '.get_option('time_format'),$r['time']),$r['version'],$r['files'],$r['model']),
            'notice'=>implode(' ',$notes),
            'validation'=>$stale?__('Previous PHP validation','site-internals'):($r['syntax']?__('PHP syntax: review needed','site-internals'):($r['partial']?__('PHP syntax: incomplete','site-internals'):__('PHP syntax: passed on the installed PHP version','site-internals'))),
        ];
    }

    public static function categories(): array
    {
        return ['security'=>__('Security practices','site-internals'),'wordpress'=>__('WordPress standards','site-internals'),
            'performance'=>__('Performance practices','site-internals'),
            'maintainability'=>__('Maintainability','site-internals')];
    }

    public static function render(?array $r,string $version): void
    {
        $display=$r?self::fields($r,$version):[];
        ?>
        <section class="wpi-quality" data-wpi-quality <?php if(!$r)echo 'hidden'; ?>>
            <div class="wpi-quality-head"><strong><?php esc_html_e('Code quality','site-internals'); ?></strong>
            <small class="wpi-muted" data-quality-stamp><?php echo esc_html($display['stamp']??''); ?></small></div>
            <p class="wpi-inspect-coverage" data-quality-notice <?php if(empty($display['notice']))echo 'hidden'; ?>><?php echo esc_html($display['notice']??''); ?></p>
            <small class="wpi-muted" data-quality-validation><?php echo esc_html($display['validation']??''); ?></small>
            <div class="wpi-quality-grid">
                <div class="wpi-quality-mark"><small><?php esc_html_e('UIBMS quality score','site-internals'); ?></small>
                <strong data-quality-overall><?php echo esc_html($display['overall']??''); ?></strong></div>
                <div class="wpi-quality-categories">
                <?php foreach (self::categories() as $key=>$name): $value=$r['marks'][$key]??null; ?>
                    <div class="wpi-quality-line" data-quality-key="<?php echo esc_attr($key); ?>">
                        <span><?php echo esc_html($name); ?></span>
                        <meter aria-label="<?php echo esc_attr($name); ?>" min="0" max="100" low="50" high="80" optimum="100" value="<?php echo esc_attr((string)($value??0)); ?>" <?php if($value===null)echo 'hidden'; ?>></meter>
                        <strong><?php echo esc_html($value===null?'—':$value.'/100'); ?></strong>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>
            <details class="wpi-quality-method"><summary><?php esc_html_e('How this score works','site-internals'); ?></summary>
            <p><?php esc_html_e('Static PHP evidence only. Security practices 40%, WordPress standards 30%, performance practices 15%, maintainability 15%. A dash means insufficient evidence. Only rated categories contribute.','site-internals'); ?></p>
            <p><?php esc_html_e('Each mark reflects finding severity per relevant line of code. Cosmetic formatting checks are excluded; naming conventions carry reduced weight. Repeating the same rule in one file has diminishing weight. A security error caps the overall score at 79. Grades start at A 90, B 80, C 70, D 50 and F below 50.','site-internals'); ?></p>
            <p><?php esc_html_e('PHP syntax is validated separately on the installed runtime. Parser rejection withholds the overall grade. Local checks cover selected array keys, schedules and cache durations. Runtime behaviour, dynamic expressions and cross-file analysis are outside scope. Saved marks describe the inspected snapshot. Same-version file edits require a fresh inspection.','site-internals'); ?></p>
            </details>
        </section>
        <?php
    }

    public static function register(): void
    {
        if (!self::allowed()) return;
        add_filter('manage_plugins_columns',static function($columns){
            $columns['uibms_wpi_quality']=__('Code quality','site-internals');
            return $columns;
        });
        add_action('manage_plugins_custom_column',static function($column,$file,$data){
            if ($column!=='uibms_wpi_quality' || !self::allowed()) return;
            $r=self::read($file);
            $key=hash('sha256',$file);
            $url=add_query_arg(['page'=>'wp-internals','wpi_view'=>'plugins','wpi_plugin_item'=>$key],admin_url('admin.php')).'#wpi-plugin-'.$key;
            ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html(self::label($r,(string)($data['Version']??''))); ?></a><?php
            if ($r) { ?><br><small><?php echo esc_html(wp_date(get_option('date_format'),$r['time'])); ?></small><?php }
        },10,3);
    }
}
