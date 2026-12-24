<?php
/**
 * Scheduled core check definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Automation;

if (!defined( 'ABSPATH' )) {
exit; }

use UIBMS\WPInternals\Diagnostics\Check;
use UIBMS\WPInternals\Diagnostics\CoreAudit;
use UIBMS\WPInternals\Diagnostics\Finding;

/** Only the two reviewed context-independent Core observations may use a persisted grant. */
final class ScheduledCoreCheck implements Check
{
    /**
     * Id.
     *
     * @var mixed
     */
    private $id;
    /**
     * Grant.
     *
     * @var mixed
     */
    private $grant;
    /**
     * Initialize the instance.
     *
     * @param string $id Id.
     * @param array  $grant Grant.
     * @throws \InvalidArgumentException On failure.
     */
    public function __construct(string $id,array $grant)
    {
        if (!in_array( $id,State::PROFILES['wordpress'],true )) {
throw new \InvalidArgumentException( 'Unsupported scheduled Core check' );
        }
        $this->id=$id;
$this->grant=$grant;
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
    public function available(): bool {
return Grant::valid( $this->grant );}
    /**
     * Run.
     *
     * @return Finding
     */
    public function run(): Finding
    {
        if (!$this->available()) {
return new Finding( $this->id,'restricted','prerequisite_unavailable','engine','site','unknown',array() );
        }
        return (new CoreAudit( $this->id ))->run();
    }
}
