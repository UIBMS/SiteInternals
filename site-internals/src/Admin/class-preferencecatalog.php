<?php
/**
 * Personal settings shared by the monitoring and display forms.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Support\EvidencePolicy;

require_once dirname( __DIR__ ) . '/Support/class-evidencepolicy.php';

use UIBMS\WPInternals\Support\InspectionPagination;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Support/class-inspectionpagination.php';

/** HC-01. Pure preference definitions without storage or frontend hooks. */
final class PreferenceCatalog {

	const KEY          = 'wpi_infrastructure_preferences';
	const MAX_HOURS    = 99;
	const MAX_INTERVAL = self::MAX_HOURS * 3600 + 3599;

	const DISPLAY_OPTIONS = array(
		'inspector_page_size'          => array(
			'default' => InspectionPagination::DEFAULT_SIZE,
			'choices' => InspectionPagination::SIZES,
		),
		'success_notice_seconds'       => array(
			'default' => 5,
			'choices' => array( 5, 10, 15, 30 ),
		),
		'plugin_inventory_page_size'   => array(
			'default' => 50,
			'choices' => array( 5, 10, 20, 50 ),
		),
		'infrastructure_trend_samples' => array(
			'default' => 12,
			'choices' => array( 6, 12, 24, 60 ),
		),
		'php_report_window'            => array(
			'default' => EvidencePolicy::PHP_DEFAULT,
			'choices' => EvidencePolicy::PHP_WINDOWS,
		),
		'database_chart_samples'       => array(
			'default' => 60,
			'choices' => array( 12, 30, 60 ),
		),
		'history_range'                => array(
			'default' => '7d',
			'choices' => array( '24h', '7d', '30d', 'retained' ),
		),
		'report_format'                => array(
			'default' => 'pdf',
			'choices' => array( 'pdf', 'html', 'csv', 'json' ),
		),
		'report_detail'                => array(
			'default' => 'standard',
			'choices' => array( 'executive', 'standard', 'technical' ),
		),
	);

	/**
	 * Paths match the original record. Choices are exhaustive for display
	 * settings and interval limits are inclusive, in seconds.
	 *
	 * @return array
	 */
	public static function definitions(): array {
		static $definitions = null;
		if ( null !== $definitions ) {
			return $definitions;
		}

		$owners = array(
			'inspector_page_size'          => 'inspector',
			'success_notice_seconds'       => 'shell',
			'plugin_inventory_page_size'   => 'plugins',
			'infrastructure_trend_samples' => 'infrastructure',
			'php_report_window'            => 'monitoring',
			'database_chart_samples'       => 'database',
			'history_range'                => 'history',
			'report_format'                => 'report',
			'report_detail'                => 'report',
		);

		$interval    = array(
			'default' => 30,
			'min'     => 1,
			'max'     => self::MAX_INTERVAL,
		);
		$definitions = array(
			'live'         => array( 'default' => true ),
			'interval'     => $interval,
			'missing_open' => array( 'default' => false ),
		);
		foreach ( self::DISPLAY_OPTIONS as $key => $option ) {
			$definitions[ $key ] = $option + array( 'owner' => $owners[ $key ] );
		}
		$definitions['php.live']     = array(
			'owner'   => 'php',
			'default' => false,
		);
		$definitions['php.interval'] = $interval + array( 'owner' => 'php' );

		foreach ( $definitions as $key => $rule ) {
			$definitions[ $key ] += array(
				'owner'      => 'infrastructure',
				'scope'      => 'user_site',
				'section'    => isset( self::DISPLAY_OPTIONS[ $key ] ) ? 'display' : 'monitoring',
				'type'       => gettype( $rule['default'] ),
				'precedence' => array( 'valid_saved', 'default' ),
			);
		}
		return $definitions;
	}

	/**
	 * Validate typed values after decoding form fields.
	 *
	 * @param string $key   Preference path.
	 * @param mixed  $value Candidate value.
	 * @return bool
	 */
	public static function accepts( string $key, $value ): bool {
		$rule = self::definitions()[ $key ] ?? null;
		if ( ! $rule || gettype( $value ) !== $rule['type'] ) {
			return false;
		}
		if ( isset( $rule['choices'] ) ) {
			return in_array( $value, $rule['choices'], true );
		}
		return ! isset( $rule['min'] ) || ( $value >= $rule['min'] && $value <= $rule['max'] );
	}

	/**
	 * Resolve fields independently. Never promote a malformed or unknown key.
	 *
	 * @param mixed $saved Site-specific record for the current user.
	 * @return array
	 */
	public static function resolve( $saved = array() ): array {
		$record = is_array( $saved ) ? $saved : array();
		$php    = is_array( $record['php'] ?? null ) ? $record['php'] : array();
		$result = array();
		foreach ( self::definitions() as $key => $rule ) {
			$nested = 0 === strpos( $key, 'php.' );
			$field  = $nested ? substr( $key, 4 ) : $key;
			$value  = $nested ? ( $php[ $field ] ?? null ) : ( $record[ $field ] ?? null );
			$value  = self::accepts( $key, $value ) ? $value : $rule['default'];
			if ( $nested ) {
				$result['php'][ $field ] = $value;
			} else {
				$result[ $field ] = $value;
			}
		}
		return $result;
	}
}
