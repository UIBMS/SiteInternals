<?php
namespace UIBMS\WPInternals\Automation;

if (!defined( 'ABSPATH' )) {
exit; }

use UIBMS\WPInternals\Diagnostics\Check;
use UIBMS\WPInternals\Diagnostics\CoreAudit;
use UIBMS\WPInternals\Diagnostics\Finding;

/** Only the two reviewed context-independent Core observations may use a persisted grant. */
final class ScheduledCoreCheck implements Check
{
    private $id;
    private $grant;
    public function __construct(string $id,array $grant)
    {
        if (!in_array( $id,State::PROFILES['wordpress'],true )) {
throw new \InvalidArgumentException( 'Unsupported scheduled Core check' );
        }
        $this->id=$id;
$this->grant=$grant;
    }
    public function id(): string {
return $this->id;}
    public function available(): bool {
return Grant::valid( $this->grant );}
    public function run(): Finding
    {
        if (!$this->available()) {
return new Finding( $this->id,'restricted','prerequisite_unavailable','engine','site','unknown',array() );
        }
        return (new CoreAudit( $this->id ))->run();
    }
}
