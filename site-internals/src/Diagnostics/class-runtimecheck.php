<?php
/**
 * Runtime check definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

/** First real measurement: no database, filesystem or network work. */
final class RuntimeCheck implements Check
{
    const ID = 'runtime.php_version';

    /**
     * Id.
     *
     * @return string
     */
    public function id(): string {
 return self::ID; }
    /**
     * Available.
     *
     * @return bool
     */
    public function available(): bool {
 return defined( 'PHP_VERSION_ID' ); }
    /**
     * Run.
     *
     * @return Finding
     */
    public function run(): Finding
    {
        return new Finding(
            self::ID,
            'information',
            'runtime_version_observed',
            'php_runtime',
            'runtime',
            'high',
            array('php_version_id' => PHP_VERSION_ID)
        );
    }
}
