<?php
/**
 * Plugin advisory view definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once dirname( __DIR__ ).'/Diagnostics/class-componentadvisory.php';
require_once __DIR__.'/class-datedisplay.php';
use UIBMS\WPInternals\Diagnostics\AdvisoryEvidence;
use UIBMS\WPInternals\Diagnostics\ComponentAdvisory;
use UIBMS\WPInternals\Diagnostics\CoreIntelligence;

/** Presentation exclusively for WordPress > Plugins. Never performs a query. */
final class PluginAdvisoryView
{
    const REPORT_URL='https://developer.wordpress.org/plugins/wordpress-org/reporting-plugin-security-issues/';

    /**
     * Status.
     *
     * @param array|null $report Report.
     * @param string     $key Key.
     * @param bool       $eligible Eligible.
     * @return array
     */
    private static function status(?array $report,string $key,bool $eligible): array
    {
        if (!$eligible) {
return array('neutral',__( 'Check unavailable','site-internals' ),'info');
        }
        if (!$report) {
return array('neutral',__( 'Not checked','site-internals' ),'info');
        }
        if (AdvisoryEvidence::status( $key,$report )==='mismatch') {
return array('warning',__( 'Integrity mismatch','site-internals' ),'warning');
        }
        if ($report['total']>0) {
            /* translators: %s: Number of applicable vulnerability records. */
            $title=sprintf( _n( '%s vulnerability detected','%s vulnerabilities detected',$report['total'],'site-internals' ),number_format_i18n( $report['total'] ) );
            return array('danger',$title,'shield-alert');
        }
        if ('recorded' === $report['state']&&time()-$report['at']<=ComponentAdvisory::MAX_AGE&&$report['source_at']>0&&time()-$report['source_at']<=CoreIntelligence::FRESH_SECONDS) {
            return array('success',__( 'No known vulnerabilities','site-internals' ),'check');
        }
        if ('no_advisory_list' === $report['state']) {
return array('neutral',__( 'No advisory data','site-internals' ),'info');
        }
        if (in_array( $report['state'],array('unreachable','rate_limited','identity_unverified','unverified'),true )) {
            return array('warning',__( 'Check unavailable','site-internals' ),'warning');
        }
        return array('warning',__( 'Check incomplete','site-internals' ),'warning');
    }
    /**
     * Date.
     *
     * @param int $time Time.
     * @return string
     */
    private static function date(int $time): string
    {
return $time>0?DateDisplay::format( $time ):__( 'Not provided','site-internals' );}
    /**
     * Range.
     *
     * @param array $advisory Advisory.
     * @return string
     */
    private static function range(array $advisory): string
    {
        $parts=array();
        $operators=array('lt'=>'<','le'=>'≤','eq'=>'=','ne'=>'≠','gt'=>'>','ge'=>'≥');
        foreach (array('min','max') as $side) {
            $values=explode( ' ',$advisory[$side],2 );
            if (count( $values )===2&&isset( $operators[$values[0]] )) {
$parts[]=$operators[$values[0]].' '.$values[1];
            }
        }
        return $parts?implode( ' · ',$parts ):__( 'Not stated','site-internals' );
    }
    /**
     * Severity.
     *
     * @param mixed $score Score.
     * @return array
     */
    private static function severity($score): array
    {
        if (null === $score) {
return array('neutral',__( 'Unscored','site-internals' ));
        }
        if ($score>=9) {
return array('danger',__( 'Critical','site-internals' ));
        }
        if ($score>=7) {
return array('danger',__( 'High','site-internals' ));
        }
        if ($score>=4) {
return array('warning',__( 'Medium','site-internals' ));
        }
        if ($score>0) {
return array('neutral',__( 'Low','site-internals' ));
        }
        return array('neutral',__( 'None','site-internals' ));
    }
    /**
     * References.
     *
     * @param array $advisory Advisory.
     * @return array
     */
    private static function references(array $advisory): array
    {
        $links=array();
        foreach ($advisory['cves'] as $cve) {
$links['https://nvd.nist.gov/vuln/detail/'.$cve]=$cve;
        }
        foreach (array_merge( array($advisory['link']),$advisory['references']??array() ) as $link) {
            if (!AdvisoryEvidence::url( $link )||isset( $links[$link] )) {
continue;
            }
            $host=strtolower( (string) wp_parse_url( $link,PHP_URL_HOST ) );
            $labels=array('wordfence.com'=>'Wordfence','patchstack.com'=>'Patchstack','wpscan.com'=>'WPScan','nist.gov'=>'NVD','cve.org'=>'CVE','mitre.org'=>'CVE','wpvulnerability.com'=>'WPVulnerability','wpvulnerability.net'=>'WPVulnerability','enisa.europa.eu'=>'EUVD','jvn.jp'=>'JVN','cisa.gov'=>'CISA');
            $label=$host;
            foreach ($labels as $domain=>$name) {
if ($host===$domain||substr( $host,-strlen( '.'.$domain ) )==='.' .$domain) {
$label=$name;
break;}
            }
            $links[$link]=$label;
        }
        return $links;
    }
    /**
     * Copy.
     *
     * @param string   $value Value.
     * @param string   $label Label.
     * @param callable $icon Icon.
     */
    private static function copy(string $value,string $label,callable $icon): void
    {
        ?><button type="button" class="wpi-plugin-copy" data-wpi-plugin-copy="<?php echo esc_attr( $value ); ?>" data-copy-ok="<?php esc_attr_e( 'Copied','site-internals' ); ?>" data-copy-failed="<?php esc_attr_e( 'Copy unavailable; select the displayed text.','site-internals' ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" title="<?php echo esc_attr( $label ); ?>"><?php $icon( 'copy' ); ?><span class="screen-reader-text"><?php echo esc_html( $label ); ?></span></button>
        <?php
    }
    /**
     * Report text.
     *
     * @param string $plugin Plugin.
     * @param array  $record Record.
     * @param array  $advisory Advisory.
     * @param array  $links Links.
     * @param string $key Key.
     * @return string
     */
    private static function report_text(string $plugin,array $record,array $advisory,array $links,string $key): string
    {
        $lines=array(__( 'Plugin vulnerability advisory — not independently reproduced','site-internals' ),$plugin.' '.$record['version'],
            'https://wordpress.org/plugins/'.$record['slug'].'/',$advisory['name'],implode( ', ',$advisory['cves'] ),
            __( 'Affected versions:','site-internals' ).' '.self::range( $advisory ),
            __( 'Patched version:','site-internals' ).' '.($advisory['patched']??__( 'Not stated','site-internals' )),
            __( 'Severity:','site-internals' ).' '.self::severity( $advisory['score'] )[1].(null !== $advisory['score']?' (CVSS '.$advisory['score'].')':''),
            __( 'Checked (UTC):','site-internals' ).' '.gmdate( 'Y-m-d H:i:s',$record['at'] ),
            __( 'References:','site-internals' ),);
        foreach ($links as $url=>$label) {
$lines[]=$label.': '.$url;
        }
        if (AdvisoryEvidence::status( $key,$record )==='verified') {
            $lines[]=$record['integrity']['id'];
$lines[]='SHA-256: '.$record['integrity']['hash'];
$lines[]='Site Internals '.$record['integrity']['engine'];
        }
        return implode( "\n",$lines );
    }
    /**
     * Findings.
     *
     * @param string   $plugin Plugin.
     * @param array    $report Report.
     * @param string   $key Key.
     * @param callable $icon Icon.
     */
    private static function findings(string $plugin,array $report,string $key,callable $icon): void
    {
        if (!$report['advisories']) {
return;
        }
        ?>
        <div class="wpi-plugin-vulnerability-table" role="region" aria-label="<?php esc_attr_e( 'Detected vulnerabilities','site-internals' ); ?>" tabindex="0">
            <table>
                <thead><tr><th scope="col">#</th><th scope="col"><?php esc_html_e( 'Vulnerability','site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Severity','site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Affected versions','site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Patched version','site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'References','site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Actions','site-internals' ); ?></th></tr></thead>
                <tbody>
                <?php
                foreach ($report['advisories'] as $index=>$a) :
                    list($tone,$severity)=self::severity( $a['score'] );
                    $links=self::references( $a );
                    $primary=AdvisoryEvidence::url( $a['link'] )?$a['link']:(array_key_first( $links )??'');
                    ?>
                    <tr><td><?php echo esc_html( (string) ($index+1) ); ?></td><th scope="row"><strong><?php echo esc_html( $a['name'] ); ?></strong>
                    <?php
                    if ($a['cves']) :
?>
<small><?php echo esc_html( implode( ', ',$a['cves'] ) ); ?></small><?php endif; ?></th><td><span class="wpi-plugin-severity" data-tone="<?php echo esc_attr( $tone ); ?>"><?php echo esc_html( $severity ); ?></span>
<?php
if (null !== $a['score']) :
?>
<small><?php echo esc_html( 'CVSS '.number_format_i18n( $a['score'],1 ) ); ?></small><?php endif; ?></td><td><?php echo esc_html( self::range( $a ) ); ?></td><td><?php echo esc_html( true === $a['unfixed']?__( 'No known fix','site-internals' ):($a['patched']??__( 'Not stated','site-internals' )) ); ?></td>
                        <td><div class="wpi-plugin-references">
                        <?php
                        foreach ($links as $link=>$label) :
?>
<a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $label ); ?> <?php $icon( 'external' ); ?></a><?php endforeach; ?>
<?php
if (!$links) :
?>
<span class="wpi-muted"><?php esc_html_e( 'Not provided','site-internals' ); ?></span><?php endif; ?></div></td>
                        <td><div class="wpi-plugin-advisory-actions">
                        <?php
                        if ('' !== $primary) :
?>
<a class="wpi-plugin-small-action" href="<?php echo esc_url( $primary ); ?>" target="_blank" rel="noopener noreferrer">
<?php
$icon( 'external' );
esc_html_e( 'View advisory','site-internals' );
?>
</a><?php endif; ?><a class="wpi-plugin-small-action" href="<?php echo esc_url( self::REPORT_URL ); ?>" target="_blank" rel="noopener noreferrer">
<?php
$icon( 'core' );
esc_html_e( 'Report to WordPress','site-internals' );
?>
</a><?php self::copy( self::report_text( $plugin,$report,$a,$links,$key ),__( 'Copy vulnerability report','site-internals' ),$icon ); ?></div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        if ($report['omitted']>0) :
?>
<p class="wpi-muted">
<?php
        echo esc_html(
            sprintf(
            /* translators: %s: Number of additional applicable advisories. */
                _n( '%s additional advisory not displayed.','%s additional advisories not displayed.',$report['omitted'],'site-internals' ),
                number_format_i18n( $report['omitted'] )
            )
        );
            ?>
            </p><?php endif; ?>
        <p class="wpi-plugin-disclosure-note"><?php esc_html_e( 'For published advisories, update or mitigate first. Use private reporting for unresolved security concerns; the check does not reproduce an exploit.','site-internals' ); ?></p>
        <?php
    }
    /**
     * Details.
     *
     * @param string   $plugin Plugin.
     * @param array    $report Report.
     * @param string   $key Key.
     * @param callable $icon Icon.
     */
    private static function details(string $plugin,array $report,string $key,callable $icon): void
    {
        $integrity=AdvisoryEvidence::status( $key,$report );
        if ('mismatch' !== $integrity) {
self::findings( $plugin,$report,$key,$icon );
        }
        if ('verified' === $integrity||'mismatch' === $integrity) :
            $meta=$report['integrity'];
            ?>
            <div class="wpi-plugin-integrity-grid">
                <div><?php $icon( 'fingerprint' ); ?><span><strong><?php esc_html_e( 'Check Integrity ID','site-internals' ); ?></strong><code><?php echo esc_html( $meta['id'] ); ?></code></span><?php self::copy( $meta['id'],__( 'Copy Check ID','site-internals' ),$icon ); ?></div>
                <div><?php $icon( 'layers' ); ?><span><strong><?php esc_html_e( 'Integrity hash (SHA-256)','site-internals' ); ?></strong><code title="<?php echo esc_attr( $meta['hash'] ); ?>"><?php echo esc_html( substr( $meta['hash'],0,18 ).'…'.substr( $meta['hash'],-16 ) ); ?></code></span><?php self::copy( $meta['hash'],__( 'Copy integrity hash','site-internals' ),$icon ); ?></div>
                <div data-tone="<?php echo 'verified' === $integrity?'success':'danger'; ?>"><?php $icon( 'verified' === $integrity?'check':'warning' ); ?><span><strong><?php esc_html_e( 'Integrity status','site-internals' ); ?></strong><span><?php echo esc_html( 'verified' === $integrity?__( 'Verified','site-internals' ):__( 'Mismatch — check again','site-internals' ) ); ?></span></span></div>
            </div>
            <p class="wpi-plugin-integrity-help"><?php esc_html_e( 'Local fingerprint verification of recorded evidence, not proof of authenticity.','site-internals' ); ?></p>
        <?php
        else :
?>
<p class="wpi-muted"><?php esc_html_e( 'Check again to generate an integrity ID for this installed version.','site-internals' ); ?></p>
<?php
        endif;
        $origins=array();
        foreach ($report['advisories'] as $advisory) {
foreach ($advisory['origins']??array() as $origin) {
$origins[$origin]=true;
        }
        }
        ?>
        <div class="wpi-plugin-evidence-meta">
            <span><?php $icon( 'clock' ); ?><span><strong><?php esc_html_e( 'Last checked:','site-internals' ); ?></strong> <?php echo esc_html( self::date( $report['at'] ) ); ?></span></span>
            <span><?php $icon( 'database' ); ?><span><strong><?php esc_html_e( 'Provider:','site-internals' ); ?></strong> WPVulnerability
            <?php
            if ($origins) :
?>
<small><?php echo esc_html( __( 'Advisory origins:','site-internals' ).' '.implode( ', ',array_keys( $origins ) ) ); ?></small><?php endif; ?>
<?php
if ($report['source_at']>0) :
?>
<small><?php echo esc_html( __( 'Source updated:','site-internals' ).' '.self::date( $report['source_at'] ) ); ?></small><?php endif; ?></span></span>
            <?php
            if (isset( $report['integrity'] )) :
?>
<span><?php $icon( 'runtime' ); ?><span><strong><?php esc_html_e( 'Engine:','site-internals' ); ?></strong> <?php echo esc_html( 'Site Internals '.$report['integrity']['engine'] ); ?></span></span><?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render.
     *
     * @param string     $plugin Plugin.
     * @param string     $key Key.
     * @param string     $element_key Element key.
     * @param array|null $report Report.
     * @param array|null $previous Previous.
     * @param bool       $eligible Eligible.
     * @param bool       $allowed Allowed.
     * @param string     $outcome Outcome.
     * @param callable   $form Form.
     * @param callable   $icon Icon.
     */
    public static function render(string $plugin,string $key,string $element_key,?array $report,?array $previous,bool $eligible,bool $allowed,string $outcome,callable $form,callable $icon): void
    {
        list($tone,$status,$status_icon)=self::status( $report,$key,$eligible );
        $attempt_note = array(
            'advisory_saved'               => array( 'success', __( 'Vulnerability check completed and saved.', 'site-internals' ) ),
            'advisory_cached'              => array( 'neutral', __( 'Using the cached advisory response. Source data has not updated yet.', 'site-internals' ) ),
            'advisory_partial'             => array( 'warning', __( 'Check completed, though some advisory records could not be evaluated.', 'site-internals' ) ),
            'advisory_no_advisory_list'    => array( 'neutral', __( 'Check completed. The provider supplied no advisory list for this plugin.', 'site-internals' ) ),
            'advisory_unreachable'         => array( 'warning', __( 'Advisory provider is currently unreachable. Try again later.', 'site-internals' ) ),
            'advisory_rate_limited'        => array( 'warning', __( 'Advisory checks are temporarily rate-limited. Try again later.', 'site-internals' ) ),
            'advisory_identity_unverified' => array( 'warning', __( 'Plugin identity could not be verified with WordPress.org.', 'site-internals' ) ),
            'advisory_unverified'          => array( 'warning', __( 'Advisory response could not be verified.', 'site-internals' ) ),
            'advisory_busy'                => array( 'warning', __( 'Another check is in progress. Try again shortly.', 'site-internals' ) ),
            'advisory_restricted'          => array( 'warning', __( 'Check unavailable for this plugin identity or permission.', 'site-internals' ) ),
            'advisory_failed'              => array( 'warning', __( 'Check could not be completed. Try again.', 'site-internals' ) ),
        );
        ?>
        <section class="wpi-plugin-vulnerabilities" aria-label="<?php esc_attr_e( 'Known vulnerabilities','site-internals' ); ?>">
            <div class="wpi-plugin-vulnerability-heading">
                <div class="wpi-plugin-action-title" data-tone="<?php echo esc_attr( $tone ); ?>"><div><strong><?php esc_html_e( 'Known vulnerabilities','site-internals' ); ?></strong><p class="wpi-muted"><?php esc_html_e( 'Check this installed version against public vulnerability advisories.','site-internals' ); ?></p></div></div>
                <span class="wpi-plugin-vulnerability-pill" data-tone="<?php echo esc_attr( $tone ); ?>" role="status">
                <?php
                $icon( $status_icon );
echo esc_html( $status );
?>
</span>
                <?php $form(); ?>
            </div>
            <?php if ( isset( $attempt_note[ $outcome ] ) ) : ?>
<p class="wpi-plugin-advisory-note" data-tone="<?php echo esc_attr( $attempt_note[ $outcome ][0] ); ?>" role="status"><?php echo esc_html( $attempt_note[ $outcome ][1] ); ?></p><?php endif; ?>
            <details id="wpi-plugin-advisory-details-<?php echo esc_attr( $element_key ); ?>" class="wpi-plugin-vulnerability-details" open>
                <summary aria-label="<?php esc_attr_e( 'Show or hide vulnerability check details','site-internals' ); ?>"><span class="screen-reader-text"><?php esc_html_e( 'Vulnerability check details','site-internals' ); ?></span></summary>
                <div class="wpi-plugin-advisory-body">
                    <?php
                    if (!$eligible) :
?>
<p class="wpi-muted"><?php echo esc_html( !$allowed?__( 'Unavailable with current permissions or installation scope.','site-internals' ):__( 'Refresh plugin updates to verify the public directory identity. Private plugins are not queried.','site-internals' ) ); ?></p>
                    <?php elseif ($report) : ?>
                        <?php
                        if ('no_advisory_list' === $report['state']) :
?>
<p class="wpi-muted"><?php esc_html_e( 'The provider supplied no advisory list for this plugin.','site-internals' ); ?></p>
                        <?php
                        elseif ('partial' === $report['state']) :
?>
<p class="wpi-muted"><?php esc_html_e( 'Some advisory records could not be evaluated.','site-internals' ); ?></p>
                        <?php
                        elseif ('stale' === $report['state']||time()-$report['at']>ComponentAdvisory::MAX_AGE) :
?>
<p class="wpi-muted"><?php esc_html_e( 'Older source data — check again for current results.','site-internals' ); ?></p><?php endif; ?>
                        <?php self::details( $plugin,$report,$key,$icon ); ?>
                        <?php
                        if ($previous&&AdvisoryEvidence::status( $key,$previous )!=='mismatch') :
?>
<details class="wpi-plugin-previous-evidence"><summary><?php esc_html_e( 'Previous complete result','site-internals' ); ?></summary><?php self::details( $plugin,$previous,$key,$icon ); ?></details><?php endif; ?>
                    <?php
                    else :
?>
<p class="wpi-muted"><?php esc_html_e( 'No vulnerability check recorded for this installed version.','site-internals' ); ?></p><?php endif; ?>
                </div>
            </details>
            <p class="wpi-plugin-copy-status" role="status" aria-live="polite"></p>
        </section>
        <?php
    }
}
