<?php
/**
 * Request input definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Request-boundary normalization only. Callers still enforce their exact
 * allowlists, permission checks, nonces and operation-specific bounds. */
final class RequestInput {

	const MAX_TEXT = 4096;

	/** Read-only input for selection and routing. No request field confers authority. */
	private static function query(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only request normalization. Action handlers verify their own nonces.
		$query = $_GET ?? null;
		return is_array( $query ) ? $query : array();
	}

	/** Form data includes dispatch keys needed before an operation can be identified. */
	private static function body(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Parsing only. Mutations require the handler's action-specific check.
		$body = $_POST ?? null;
		return is_array( $body ) ? $body : null;
	}

	/**
	 * Test a bootstrap hint before WordPress applies request slashing.
	 *
	 * @param string $key Query key.
	 */
	public static function has_query_flag( string $key ): bool {
		$query = self::query();
		return isset( $query[ $key ] ) && is_string( $query[ $key ] ) && strlen( $query[ $key ] ) <= self::MAX_TEXT;
	}

	/**
	 * Missing fields retain the caller's default; malformed present fields
	 * return false, never the default. Do not repair a malformed command.
	 *
	 * @param array  $source Source.
	 * @param string $key Key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public static function scalar( array $source, string $key, $fallback = null ) {
		if ( ! array_key_exists( $key, $source ) ) {
			return $fallback;
		}
		return self::text( $source[ $key ] );
	}

	/**
	 * Text.
	 *
	 * @param mixed $raw Raw.
	 * @return mixed
	 */
	private static function text( $raw ) {
		if ( ! is_string( $raw ) || strlen( $raw ) > self::MAX_TEXT || false !== strpos( $raw, "\0" ) ) {
			return false;
		}
		$value = wp_unslash( $raw );
		if ( ! is_string( $value ) || false !== strpos( $value, "\0" ) ) {
			return false;
		}
		$clean = sanitize_text_field( $value );
		return is_string( $clean ) && $clean === $value ? $clean : false;
	}

	/**
	 * Get.
	 *
	 * @param string $key Key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public static function get( string $key, $fallback = null ) {
		return self::scalar( self::query(), $key, $fallback );
	}

	/**
	 * Free-text search may be normalized. It is not a command, identifier,
	 * nonce or token; callers still apply their length and character policy.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function search( string $key ): string {
		$value = self::bounded_string( self::query(), $key, self::MAX_TEXT );
		return null === $value ? '' : sanitize_text_field( $value );
	}

	/**
	 * Post.
	 *
	 * @param string $key Key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public static function post( string $key, $fallback = null ) {
		$body = self::body();
		return null === $body ? false : self::scalar( $body, $key, $fallback );
	}

	/**
	 * Only send an exact token match to the native verifier. Null means the
	 * request is malformed. Preserve a false result from WordPress separately.
	 *
	 * @param string $action Action.
	 * @param string $field  Nonce field name.
	 * @param string $nonce  Validated POST bytes.
	 */
	private static function verify_merged( string $action, string $field, string $nonce ): ?bool {
		$request = $_REQUEST ?? null;
		if ( '' === \trim( $action ) || -1.0 === (float) $action || '' === \trim( $field ) || '' === $nonce ||
			! \is_array( $request ) || ( $request[ $field ] ?? null ) !== $nonce ) {
			return null;
		}
		return false !== \check_admin_referer( $action, $field );
	}

	/**
	 * Require the nonce in the POST body, not a query-string fallback.
	 * Keep native check_admin_referer and its failure/hook behavior. The caller
	 * must separately check capability, method, and the exact operation.
	 *
	 * @param string $action Action.
	 * @param string $field Field.
	 * @return bool
	 */
	public static function check_post_nonce( string $action, string $field ): bool {
		// Native verification consumes the original merged token. Compare the
		// bytes it will see, not two potentially equivalent unslashed strings.
		$body  = self::body();
		$nonce = $body[ $field ] ?? null;
		if ( 'POST' === self::server( 'REQUEST_METHOD', '' ) && is_string( $nonce ) && '' !== $nonce &&
			strlen( $nonce ) <= self::MAX_TEXT && self::text( $nonce ) === $nonce &&
			( self::body()[ $field ] ?? null ) === $nonce ) {
			$verified = self::verify_merged( $action, $field, $nonce );
			if ( null !== $verified ) {
				return $verified;
			}
		}
		wp_die( esc_html__( 'Request verification failed. Refresh the page and try again.', 'site-internals' ), '', array( 'response' => 403 ) );
		return false;
	}

	/**
	 * Only the two dashboard routing keys are allowed on header-authenticated samplers.
	 *
	 * @param string $view Expected dashboard section.
	 */
	public static function sample_route( string $view ): bool {
		$query = self::query();
		return in_array( $view, array( 'database', 'runtime' ), true ) && 2 === count( $query ) && array() === self::body()
			&& 'wp-internals' === self::scalar( $query, 'page' )
			&& self::scalar( $query, 'wpi_view' ) === $view;
	}

	/**
	 * Server.
	 *
	 * @param string $key Key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public static function server( string $key, $fallback = null ) {
		return self::scalar( $_SERVER, $key, $fallback );
	}

	/**
	 * Bound a single string before unslashing. Callers validate its specific grammar.
	 *
	 * @param array  $source Request collection.
	 * @param string $key    Field name.
	 * @param int    $limit  Maximum raw bytes.
	 */
	private static function bounded_string( array $source, string $key, int $limit ): ?string {
		$value = $source[ $key ] ?? null;
		return is_string( $value ) && strlen( $value ) <= $limit ? wp_unslash( $value ) : null;
	}

	/** Accept only bounded, unambiguous ASCII query tokens for scope checks. */
	public static function scope_query(): ?string {
		if ( ! isset( $_SERVER['QUERY_STRING'] ) ) {
			return '';
		}
		$query = self::bounded_string( $_SERVER, 'QUERY_STRING', 2048 );
		return is_string( $query ) && preg_match( '/\A(?:[a-zA-Z0-9._~+&=-]|%20)*\z/D', $query ) ? $query : null;
	}

	/** Preserve percent escapes for the route matcher. Never forward the query. */
	public static function request_path(): ?string {
		$uri = self::bounded_string( $_SERVER, 'REQUEST_URI', 8192 );
		if ( null === $uri ) {
			return null;
		}
		$path = explode( '?', $uri, 2 )[0];
		return 1 === preg_match( '~^/[^\x00-\x20\x7f]*$~D', $path ) ? $path : null;
	}

	/**
	 * PHP SAPI numeric metadata is not a string or a form field.
	 * Preserve the existing strict numeric type contract.
	 *
	 * @param string $key Key.
	 * @return float|null
	 */
	public static function number( string $key ): ?float {
		return self::finite_number( $_SERVER, $key );
	}

	/**
	 * Reject numeric strings and non-finite metadata.
	 *
	 * @param array  $source Server metadata.
	 * @param string $key    Field name.
	 */
	private static function finite_number( array $source, string $key ): ?float {
		$raw = $source[ $key ] ?? null;
		return ( is_float( $raw ) || is_int( $raw ) ) && is_finite( (float) $raw ) ? (float) $raw : null;
	}

	/**
	 * List field.
	 *
	 * @param array  $source Source.
	 * @param string $key Key.
	 * @param int    $max Max.
	 * @return mixed
	 */
	private static function list_field( array $source, string $key, int $max ) {
		if ( ! array_key_exists( $key, $source ) ) {
			return array();
		}
		$raw = $source[ $key ];
		if ( ! is_array( $raw ) || count( $raw ) > $max ) {
			return false;
		}
		$clean = array();
		foreach ( $raw as $index => $value ) {
			$value = self::text( $value );
			if ( false === $value ) {
				return false;
			}
			$clean[ $index ] = $value;
		}
		return $clean;
	}
	/**
	 * Get list.
	 *
	 * @param string $key Key.
	 * @param int    $max Max.
	 * @return mixed
	 */
	public static function get_list( string $key, int $max ) {
		return self::list_field( self::query(), $key, $max );
	}
	/**
	 * Post list.
	 *
	 * @param string $key Key.
	 * @param int    $max Max.
	 * @return mixed
	 */
	public static function post_list( string $key, int $max ) {
		$body = self::body();
		return null === $body ? false : self::list_field( $body, $key, $max );
	}

	/**
	 * Preserve all keys for existing allowlists; invalid scalar fields remain
	 * false. Never recursively traverse arrays or accept them as scalars.
	 *
	 * @param array $source Source.
	 * @return array
	 */
	private static function fields( array $source ): array {
		$result = array();
		foreach ( $source as $key => $value ) {
			$result[ $key ] = self::text( $value );
		}
		return $result;
	}
	/**
	 * Get fields.
	 *
	 * @return array
	 */
	public static function get_fields(): array {
		return self::fields( self::query() );
	}
	/**
	 * Post fields.
	 *
	 * @return array
	 */
	public static function post_fields(): array {
		return self::fields( self::body() ?? array() );
	}
}
