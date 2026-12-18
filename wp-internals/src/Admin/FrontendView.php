<?php
namespace UIBMS\WPInternals\Admin;
if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Support/RequestInput.php';
use UIBMS\WPInternals\Support\RequestInput;

require_once dirname(__DIR__).'/Diagnostics/Frontend.php';
use UIBMS\WPInternals\Diagnostics\Frontend;

final class FrontendView
{
    private static function t(string $value): string {return __($value,'wp-internals');}
    private static function e($value): void {echo esc_html((string)$value);}
    private static function size($bytes): string {return is_int($bytes)?number_format_i18n($bytes).' B':self::t('Not verified');}

    public static function render(): void
    {
        $result=null;$choice='home';
        if (!Frontend::permitted()) {echo '<section class="panel"><p>'.esc_html(self::t('Frontend diagnostics are restricted.')).'</p></section>';return;}
        if ((RequestInput::server('REQUEST_METHOD',''))==='POST' && (RequestInput::post('wpi_frontend_action',''))==='inspect') {
            $candidate=RequestInput::post('wpi_frontend_page');$nonce=RequestInput::post('wpi_frontend_nonce');
            $valid=is_string($candidate)&&is_string($nonce)&&wp_verify_nonce($nonce,'wpi_frontend_inspect');
            foreach (RequestInput::postFields() as $key=>$value) if (!in_array($key,array('wpi_frontend_action','wpi_frontend_page','wpi_frontend_nonce'),true)||!is_string($value)) $valid=false;
            if ($valid) {
                $choice=$candidate;
                try {$result=Frontend::inspect($choice);} catch (\Throwable $error) {$result=array('error'=>'http');}
            } else $result=array('error'=>'restricted');
        }
        ?>
        <section class="panel stack" id="wpi-frontend">
            <h2><?php self::e(self::t('Frontend Diagnostics')); ?></h2>
            <p class="wpi-muted"><?php self::e(self::t('Inspect one public page as an anonymous visitor. No scripts execute in this analysis and no settings change.')); ?></p>
            <form method="post" class="cluster" action="<?php echo esc_url(admin_url('admin.php?page=wp-internals&wpi_view=frontend')); ?>">
                <input type="hidden" name="wpi_frontend_action" value="inspect">
                <input type="hidden" name="wpi_frontend_nonce" value="<?php echo esc_attr(wp_create_nonce('wpi_frontend_inspect')); ?>">
                <label for="wpi-frontend-page"><?php self::e(self::t('Public page')); ?></label>
                <select id="wpi-frontend-page" name="wpi_frontend_page">
                    <option value="home" <?php selected($choice,'home'); ?>><?php self::e(self::t('Homepage')); ?></option>
                    <?php foreach (Frontend::pages() as $page): ?>
                    <option value="<?php echo esc_attr((string)$page->ID); ?>" <?php selected($choice,(string)$page->ID); ?>><?php self::e($page->post_title); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="button button-primary"><?php self::e(self::t('Analyze page')); ?></button>
            </form>
            <p class="wpi-muted"><?php self::e(self::t('Homepage and up to 50 recent published pages. One request, 5-second requested timeout, 512 KiB HTML limit, no asset downloads. Results are not stored.')); ?></p>
            <?php if ($result!==null) self::report($result); ?>
        </section>
        <?php
    }

    private static function report(array $r): void
    {
        if (isset($r['error'])) {
            $messages=array('restricted'=>'Permission or request verification failed.','parser'=>'HTML parsing is unavailable or failed.',
                'target'=>'This page is unavailable or could not be validated as a safe public site URL.',
                'http'=>'A complete successful HTML response was unavailable. Redirects are not followed.',
                'limit'=>'The document exceeded the 512 KiB analysis limit. No partial result is presented.');
            echo '<p role="status">'.esc_html(self::t($messages[$r['error']]??'Analysis unavailable.')).'</p>';return;
        }
        ?>
        <h3><?php self::e(self::t('Document and assets')); ?></h3>
        <dl class="wpi-diagnostic-stats">
            <?php foreach (array('HTML response size'=>self::size($r['html_bytes']),'Request and analysis time'=>number_format_i18n($r['request_ms']).' ms',
                'Asset declarations'=>number_format_i18n($r['total']),'Inspected declarations'=>number_format_i18n(count($r['rows'])),
                'Inline content in inspected declarations'=>self::size($r['inline_bytes']),'Unique known local file sizes'=>self::size($r['known_bytes']),
                'Declarations with unverified file size'=>number_format_i18n($r['unknown']),'Repeated asset declarations'=>number_format_i18n($r['duplicates'])) as $label=>$value): ?>
                <div><dt><?php self::e(self::t($label)); ?></dt><dd><?php self::e($value); ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <p class="wpi-muted"><?php self::e(self::t('File sizes are on disk, not compressed transfer sizes. Inline sizes are parsed text. Request time is not browser load time. WordPress dependency graphs, dynamic imports, runtime execution and unused code cannot be verified from HTML.')); ?></p>
        <?php if ($r['total']>count($r['rows'])): ?><p role="status"><?php self::e(self::t('Partial inventory: only the first 160 declarations were inspected.')); ?></p><?php endif; ?>
        <?php if ($r['base']): ?><p role="status"><?php self::e(self::t('A base element is present; relative asset resolution was withheld.')); ?></p><?php endif; ?>
        <h3><?php self::e(self::t('Optimization advisor')); ?></h3>
        <ul class="ul-disc">
            <?php if ($r['duplicates']): ?><li><?php self::e(self::t('Review repeated identical resource URLs and verify whether the owning component enqueues them more than once.')); ?></li><?php endif; ?>
            <?php if ($r['html_bytes']>262144): ?><li><?php self::e(self::t('Review the large HTML response and unnecessary inline content. This is a review threshold, not a speed score.')); ?></li><?php endif; ?>
            <?php if ($r['unknown']): ?><li><?php self::e(self::t('Inspect unverified or external resources in browser developer tools before drawing size or performance conclusions.')); ?></li><?php endif; ?>
            <li><?php self::e(self::t('Review script ordering, module and async/defer attributes; do not change loading strategy without verifying dependencies. No asset can be proven unused by this scan.')); ?></li>
        </ul>
        <h3><?php self::e(self::t('Asset inventory')); ?></h3>
        <?php foreach ($r['rows'] as $i=>$row): ?>
        <details class="wpi-frontend-resource">
            <summary><strong><?php self::e(($i+1).'. '.self::t($row['kind'])); ?></strong> — <?php self::e($row['label']!==''?$row['label']:self::t($row['source'])); ?> · <?php self::e(self::size($row['bytes'])); ?><?php if ($row['duplicate']) self::e(' · '.self::t('Repeated URL')); ?></summary>
            <p><?php self::e(self::t('Source').': '.self::t($row['source'])); ?> · <?php self::e(self::t('Markup ID').': '.($row['handle']!==''?$row['handle']:self::t('Not provided'))); ?> · <?php self::e(self::t('Loading attributes').': '.($row['mode']!==''?$row['mode']:self::t('None observed'))); ?></p>
        </details>
        <?php endforeach; ?>
        <?php
    }
}
