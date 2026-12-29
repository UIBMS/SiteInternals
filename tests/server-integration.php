<?php
/**
 * SRV-03. Exercise transaction order and recovery with a local fake provider.
 */

use UIBMS\WPInternals\Security\ServerIntegration;
use UIBMS\WPInternals\Security\ServerTransaction;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
require_once dirname( __DIR__ ) . '/site-internals/src/Security/class-servertransaction.php';

final class TestIntegration implements ServerIntegration {
	public $events = array();
	public $owner  = self::MATCHED;
	public $result = 'saved';
	public $fault  = '';
	public $undo   = true;
	public $checks = 0;

	public function record( $event ) {
		$this->events[] = $event;
		if ( $event === $this->fault ) {
			throw new RuntimeException( 'Private provider diagnostic' );
		}
	}
	public function ownership( array $state ): string {
		$this->record( 'inspect' );
		return $this->owner;
	}
	public function apply( array $old, array $next, string $id, bool $enable ): string {
		$this->record( $enable ? 'enable' : 'stage' );
		return $this->result;
	}
	public function verify( array $state ): bool {
		$this->record( 'check' . ++$this->checks );
		return 'mismatch' . $this->checks !== $this->fault;
	}
	public function commit(): void {
		$this->record( 'commit' );
	}
	public function rollback(): bool {
		$this->record( 'undo' );
		return $this->undo;
	}
}

function check_transaction( $overrides, $expected, $order, $enable = true ) {
	$provider = new TestIntegration();
	foreach ( $overrides as $key => $value ) {
		$provider->$key = $value;
	}
	$old     = array( 'previous' );
	$next    = array( 'candidate' );
	$nested  = null;
	$persist = static function ( $state ) use ( $old, $next, $provider, &$nested ) {
		if ( $old === $state ) {
			$provider->record( 'restore' );
			return 'restore-failed' !== $provider->fault;
		}
		$provider->record( $state === $next ? 'save' : 'unexpected' );
		$nested = ServerTransaction::run( $provider, $old, $next, 'nested', true, static function () { return false; } );
		return ! in_array( $provider->fault, array( 'write-failed', 'restore', 'restore-failed', 'undo' ), true );
	};
	$result  = ServerTransaction::run( $provider, $old, $next, 'sample', $enable, $persist );
	if ( $expected !== $result || $order !== implode( ' ', $provider->events ) || ( null !== $nested && 'busy' !== $nested ) ) {
		throw new RuntimeException( $expected . ' expected, got ' . $result . ' with ' . implode( ' ', $provider->events ) );
	}
}

$success = 'inspect enable check1 save check2 commit';
$restore = 'inspect enable check1 save undo restore';
foreach ( array( 'matched', 'absent', 'changed' ) as $owner ) {
	check_transaction( array( 'owner' => $owner ), 'saved', $success );
}
check_transaction( array(), 'saved', 'inspect stage check1 save check2 commit', false );
check_transaction( array( 'owner' => 'ambiguous' ), 'drift', 'inspect' );
check_transaction( array( 'owner' => 'unavailable' ), 'restricted', 'inspect' );
check_transaction( array( 'owner' => 'unknown' ), 'restricted', 'inspect' );
check_transaction( array( 'fault' => 'inspect' ), 'restricted', 'inspect' );
check_transaction( array( 'fault' => 'enable' ), 'verification_failed', 'inspect enable undo' );
check_transaction( array( 'result' => 'upload_http_302' ), 'upload_http_302', 'inspect enable undo' );
check_transaction( array( 'result' => 'private message' ), 'verification_failed', 'inspect enable undo' );
check_transaction( array( 'fault' => 'mismatch1' ), 'rule_write', 'inspect enable check1 undo' );
check_transaction( array( 'fault' => 'mismatch2' ), 'rule_write', 'inspect enable check1 save check2 undo restore' );
check_transaction( array( 'fault' => 'commit' ), 'recovery', $success . ' undo restore' );
check_transaction( array( 'fault' => 'save' ), 'unconfirmed', $restore );
check_transaction( array( 'fault' => 'write-failed' ), 'unconfirmed', $restore );
check_transaction( array( 'fault' => 'write-failed', 'undo' => false ), 'recovery', $restore );
foreach ( array( 'restore-failed', 'restore', 'undo' ) as $fault ) {
	check_transaction( array( 'fault' => $fault ), 'recovery', $restore );
}
check_transaction( array(), 'saved', $success );
echo "PASS server integration ownership, staging, verification, persistence, reentry and recovery\n";
