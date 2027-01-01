<?php
/**
 * Site-scoped advisory locks.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

defined( 'ABSPATH' ) || exit;

/** A lock and its ownership checks must always use the same connection. */
final class ConnectionLock {
	/**
	 * Original database handle.
	 *
	 * @var object
	 */
	private $db;

	/**
	 * Application-defined site lock identifier.
	 *
	 * @var string
	 */
	private $name;

	/**
	 * Whether this instance has acquired the lock.
	 *
	 * @var bool
	 */
	private $held = false;

	/**
	 * Bind the connection for the entire critical section.
	 *
	 * @param object $db   Current WordPress database connection.
	 * @param string $name Site-specific lock identifier.
	 */
	public function __construct( $db, string $name ) {
		$this->db   = $db;
		$this->name = $name;
	}

	/** Attempt once without waiting or recursively acquiring a held lock. */
	public function acquire(): bool {
		if ( ! $this->held ) {
			$this->held = '1' === (string) $this->db->get_var( $this->db->prepare( 'SELECT GET_LOCK(%s,0)', $this->name ) );
		}
		return $this->held;
	}

	/** Detect a lost session even if WordPress has reconnected. */
	public function owned(): bool {
		return $this->held && '1' === (string) $this->db->get_var( $this->db->prepare( 'SELECT IS_USED_LOCK(%s)=CONNECTION_ID()', $this->name ) );
	}

	/** Release at most once and only after successful acquisition. */
	public function release(): void {
		if ( $this->held ) {
			$this->held = false;
			$this->db->get_var( $this->db->prepare( 'SELECT RELEASE_LOCK(%s)', $this->name ) );
		}
	}
}
