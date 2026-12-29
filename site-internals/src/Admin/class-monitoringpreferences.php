<?php
/**
 * Monitoring preferences definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
require_once __DIR__ . '/class-settings.php';
require_once dirname( __DIR__ ) . '/Support/class-inspectionpagination.php';
use UIBMS\WPInternals\Support\InspectionPagination;

/** POL-02: one personal, site-scoped preference record, independent profiles.
 * Keep the original Infrastructure option and flat keys readable by older builds.
 * Never save readings, enable Automation or initialize preferences on GET. */
final class MonitoringPreferences {

	const KEY                  = 'wpi_infrastructure_preferences';
	const MAX_HOURS            = 99;
	const MAX_INTERVAL         = 359999;
	const REPORT_FORMAT_LABELS = array(
		'pdf'  => 'Print / Save as PDF',
		'html' => 'HTML',
		'csv'  => 'CSV',
		'json' => 'JSON',
	);
	const REPORT_DETAIL_LABELS = array(
		'executive' => 'Executive',
		'standard'  => 'Standard',
		'technical' => 'Technical',
	);
	const HISTORY_RANGE_LABELS = array(
		'24h'      => 'Last 24 hours',
		'7d'       => 'Last 7 days',
		'30d'      => 'Last 30 days',
		'retained' => 'All retained observations',
	);
	const DISPLAY_OPTIONS      = array(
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
			'default' => 12,
			'choices' => array( 3, 6, 12 ),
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
	 * T.
	 *
	 * @param string $s S.
	 * @return string
	 */
	private static function t( string $s ): string {
		return TextCatalog::get( $s );}
	/**
	 * E.
	 *
	 * @param mixed $s S.
	 */
	private static function e( $s ): void {
		echo esc_html( (string) $s );}

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults(): array {
		$display = array();
		foreach ( self::DISPLAY_OPTIONS as $key => $option ) {
			$display[ $key ] = $option['default'];
		}
		return array(
			'live'         => true,
			'interval'     => 30,
			'missing_open' => false,
		) + $display +
			array(
				'php' => array(
					'live'     => false,
					'interval' => 30,
				),
			);
	}

	/**
	 * Valid interval.
	 *
	 * @param mixed $n N.
	 * @return bool
	 */
	public static function valid_interval( $n ): bool {
		return is_int( $n ) && $n >= 1 && $n <= self::MAX_INTERVAL; }

	/**
	 * Profile.
	 *
	 * @param mixed $value Value.
	 * @param array $defaults Defaults.
	 * @return array
	 */
	private static function profile( $value, array $defaults ): array {
		if ( ! is_array( $value ) ) {
			return $defaults;
		}
		foreach ( $defaults as $key => $v ) {
			if ( is_bool( $v ) && is_bool( $value[ $key ] ?? null ) ) {
				$defaults[ $key ] = $value[ $key ];
			}
			if ( 'interval' === $key && self::valid_interval( $value[ $key ] ?? null ) ) {
				$defaults[ $key ] = $value[ $key ];
			}
			if ( isset( self::DISPLAY_OPTIONS[ $key ] ) && in_array( $value[ $key ] ?? null, self::DISPLAY_OPTIONS[ $key ]['choices'], true ) ) {
				$defaults[ $key ] = $value[ $key ];
			}
		}
		return $defaults;
	}

	/**
	 * Normalize.
	 *
	 * @param mixed $saved Saved.
	 * @return array
	 */
	public static function normalize( $saved ): array {
		$d   = self::defaults();
		$php = self::profile( is_array( $saved ) ? ( $saved['php'] ?? null ) : null, $d['php'] );
		unset( $d['php'] );
		return self::profile( $saved, $d ) + array( 'php' => $php );
	}

	/**
	 * Infrastructure.
	 *
	 * @param mixed $saved Saved.
	 * @return array
	 */
	public static function infrastructure( $saved ): array {
		return array_intersect_key(
			self::normalize( $saved ),
			array(
				'live'         => true,
				'interval'     => true,
				'missing_open' => true,
			)
		);
	}

	/**
	 * Read.
	 *
	 * @return array
	 */
	public static function read(): array {
		if ( ! current_user_can( 'manage_options' ) || ! function_exists( 'get_user_option' ) ) {
			return self::defaults();
		}
		$prefs = self::normalize( get_user_option( self::KEY ) );
		return Settings::infrastructure_allowed() ? $prefs : array_replace( self::defaults(), array_intersect_key( $prefs, self::DISPLAY_OPTIONS ) );
	}

	/**
	 * Parse profile.
	 *
	 * @param array  $post Post.
	 * @param string $duration_prefix Duration prefix.
	 * @param string $live_key Live key.
	 * @return array|null
	 */
	private static function parse_profile( array $post, string $duration_prefix, string $live_key ): ?array {
		$n = array();
		foreach ( array(
			'hours'   => self::MAX_HOURS,
			'minutes' => 59,
			'seconds' => 59,
		) as $key => $max ) {
			$v = $post[ $duration_prefix . $key ] ?? null;
			if ( ! is_string( $v ) || ! preg_match( '/\A[0-9]{1,2}\z/D', $v ) || (int) $v > $max ) {
				return null;
			}
			$n[ $key ] = (int) $v;
		}
		$interval = $n['hours'] * 3600 + $n['minutes'] * 60 + $n['seconds'];
		$live     = $post[ $live_key ] ?? '0';
		if ( ! self::valid_interval( $interval ) || ! in_array( $live, array( '0', '1' ), true ) ) {
			return null;
		}
		return array(
			'live'     => '1' === $live,
			'interval' => $interval,
		);
	}

	/**
	 * Parse infrastructure.
	 *
	 * @param array $post Post.
	 * @return array|null
	 */
	public static function parse_infrastructure( array $post ): ?array {
		$p       = self::parse_profile( $post, 'wpi_duration_', 'wpi_default_live' );
		$display = $post['wpi_missing_open'] ?? null;
		if ( null === $p || ! in_array( $display, array( '0', '1' ), true ) ) {
			return null;
		}
		return $p + array( 'missing_open' => '1' === $display );
	}

	/**
	 * Old open settings forms without PHP fields preserve the saved PHP profile.
	 * A partial/malformed new profile rejects the entire save.
	 *
	 * @param array $post Post.
	 * @param array $current Current.
	 * @return array|null
	 */
	public static function parse( array $post, array $current ): ?array {
		$infra = self::parse_infrastructure( $post );
		if ( null === $infra ) {
			return null;
		}
		$current = self::normalize( $current );
		$php     = $current['php'];
		$display = self::parse_display( $post, $current );
		if ( null === $display ) {
			return null;
		}
		foreach ( array( 'wpi_php_duration_hours', 'wpi_php_duration_minutes', 'wpi_php_duration_seconds', 'wpi_php_default_live' ) as $key ) {
			if ( array_key_exists( $key, $post ) ) {
				$php = self::parse_profile( $post, 'wpi_php_duration_', 'wpi_php_default_live' );
				if ( null === $php ) {
					return null;
				}
				break;
			}
		}
		return $infra + $display + array( 'php' => $php );
	}

	/**
	 * Validate only the personal display fields, independently of monitoring.
	 *
	 * @param array $post    Form values.
	 * @param array $current Normalized preferences.
	 * @return array|null
	 */
	public static function parse_display( array $post, array $current ): ?array {
		$display = array();
		foreach ( self::DISPLAY_OPTIONS as $key => $option ) {
			$field           = 'wpi_' . $key;
			$display[ $key ] = $current[ $key ];
			if ( array_key_exists( $field, $post ) ) {
				$raw    = $post[ $field ];
				$choice = is_string( $raw ) ? array_search( $raw, array_map( 'strval', $option['choices'] ), true ) : false;
				if ( false === $choice ) {
					return null;
				}
				$display[ $key ] = $option['choices'][ $choice ];
			}
		}
		return $display;
	}

	/**
	 * Duration text.
	 *
	 * @param int $seconds Seconds.
	 * @return string
	 */
	public static function duration_text( int $seconds ): string {
		$h     = intdiv( $seconds, 3600 );
		$m     = intdiv( $seconds % 3600, 60 );
		$s     = $seconds % 60;
		$parts = array();
		if ( $h ) {
			$parts[] = sprintf(
			/* translators: %s: number of hours. */
				__( '%s h', 'site-internals' ),
				$h
			);
		}
		if ( $m ) {
			$parts[] = sprintf(
			/* translators: %s: number of minutes. */
				__( '%s min', 'site-internals' ),
				$m
			);
		}
		if ( $s || ! $parts ) {
			$parts[] = sprintf(
			/* translators: %s: number of seconds. */
				__( '%s s', 'site-internals' ),
				$s
			);
		}
		return implode( ' ', $parts );
	}

	/**
	 * Duration.
	 *
	 * @param int    $seconds Seconds.
	 * @param string $prefix Prefix.
	 * @param bool   $named Named.
	 * @param string $field_prefix Field prefix.
	 */
	public static function duration( int $seconds, string $prefix, bool $named = false, string $field_prefix = 'wpi_duration_' ): void {
		$units = array(
			'hours'   => array( intdiv( $seconds, 3600 ), self::MAX_HOURS, 'Hours', 'hr' ),
			'minutes' => array( intdiv( $seconds % 3600, 60 ), 59, 'Minutes', 'min' ),
			'seconds' => array( $seconds % 60, 59, 'Seconds', 'sec' ),
		);
		?><div class="wpi-infra-duration" role="group" aria-label="<?php self::e( __( 'Refresh interval duration', 'site-internals' ) ); ?>">
		<?php
		$first = true;foreach ( $units as $key => $unit ) :
			if ( ! $first ) :
				?>
<span class="wpi-infra-duration-colon" aria-hidden="true">:</span>
				<?php
endif;
			$first = false;
			?>
			<label class="wpi-infra-duration-unit"><input id="<?php self::e( $prefix . '-' . $key ); ?>" type="number" inputmode="numeric" min="0" max="<?php self::e( $unit[1] ); ?>" step="1" value="<?php self::e( str_pad( (string) $unit[0], 2, '0', STR_PAD_LEFT ) ); ?>" aria-label="<?php self::e( TextCatalog::get( $unit[2] ) ); ?>"
			<?php
			if ( $named ) :
				?>
name="<?php self::e( $field_prefix . $key ); ?>" required<?php endif; ?>><small><?php self::e( TextCatalog::get( $unit[3] ) ); ?></small></label>
		<?php endforeach; ?></div>
		<?php
	}
}
