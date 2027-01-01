<?php
/**
 * Database explorer, exact diagnostics, read-only browser, and progressive maintenance helpers.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Strictly gated, prepared-query helper for the redesigned Database screen.
 *
 * Security invariants:
 * - No arbitrary SQL input or write operations in the Data Browser.
 * - All table and column identifiers are allowlisted against information_schema.
 * - Secret values are masked server-side before returning to the browser.
 * - Serialized PHP values are never passed to unserialize().
 */
final class DatabaseExplorer {

	const CORE_TABLES = array(
		'posts',
		'comments',
		'links',
		'options',
		'postmeta',
		'terms',
		'term_taxonomy',
		'term_relationships',
		'termmeta',
		'commentmeta',
	);

	const ALLOWED_PAGE_SIZES = array( 5, 10, 20, 50 );
	const MAX_FIELD_BYTES    = 16384;
	const MAX_OPT_BYTES      = 268435456; // 256 MiB advisory limit.
	const CLEAN_OPS          = array(
		'transients',
		'auto_drafts',
		'autosaves',
		'spam',
		'trash_comments',
		'revisions',
		'trash_posts',
		'orphan_postmeta',
		'orphan_relationships',
		'orphan_commentmeta',
		'orphan_termmeta',
	);

	const AUTOLOAD_HISTORY_OPT = 'uibms_wpi_autoload_state';
	const MAINT_HISTORY_OPT    = 'uibms_wpi_db_maintenance_history';

	/**
	 * Capability & context gate.
	 *
	 * @return bool
	 */
	public static function permitted(): bool {
		return current_user_can( 'manage_options' )
			&& current_user_can( 'view_site_health_checks' )
			&& ( ! is_multisite() || ( function_exists( 'is_super_admin' ) && is_super_admin() ) );
	}

	/**
	 * Validate a SQL identifier against strict safe characters.
	 *
	 * @param string $name Identifier.
	 * @return bool
	 */
	private static function valid_ident( string $name ): bool {
		return '' !== $name && strlen( $name ) <= 64 && preg_match( '/\A[A-Za-z0-9_]+\z/D', $name ) === 1;
	}

	/**
	 * Quote a pre-validated identifier safely with backticks.
	 *
	 * @param string $name Pre-validated identifier.
	 * @return string
	 */
	private static function q( string $name ): string {
		return '`' . $name . '`';
	}

	/**
	 * Guess owning component for a table short name (prefix stripped).
	 *
	 * @param string $short Table name without $wpdb->prefix.
	 * @return array{type:string,owner:string}
	 */
	public static function attribute_table( string $short ): array {
		if ( in_array( $short, self::CORE_TABLES, true ) || in_array( $short, array( 'users', 'usermeta' ), true ) ) {
			return array(
				'type'  => 'core',
				'owner' => 'WordPress Core',
			);
		}
		$map   = array(
			'actionscheduler_' => 'Action Scheduler',
			'woocommerce_'     => 'WooCommerce',
			'wc_'              => 'WooCommerce',
			'frmt_'            => 'Forminator',
			'e_'               => 'Elementor',
			'elementor_'       => 'Elementor',
			'yoast_'           => 'Yoast SEO',
			'rank_math_'       => 'Rank Math',
			'wf'               => 'Wordfence',
			'litespeed_'       => 'LiteSpeed',
			'gf_'              => 'Gravity Forms',
			'wpforms_'         => 'WPForms',
			'redirection_'     => 'Redirection',
			'wpi_'             => 'Site Internals',
			'uibms_'           => 'Site Internals',
			'wphogkit_'        => 'WP HogKit',
			'mailpoet_'        => 'MailPoet',
			'icl_'             => 'WPML',
		);
		$lower = strtolower( $short );
		foreach ( $map as $prefix => $owner ) {
			if ( 0 === strpos( $lower, $prefix ) ) {
				return array(
					'type'  => 'plugin',
					'owner' => $owner,
				);
			}
		}
		return array(
			'type'  => 'plugin',
			'owner' => 'Plugin',
		);
	}

	/**
	 * Guess owning component for an option name.
	 *
	 * @param string $name Option name.
	 * @return array{group:string,owner:string}
	 */
	public static function attribute_option( string $name ): array {
		$lower = strtolower( $name );
		if ( 0 === strpos( $lower, 'uibms_wpi_' ) || 0 === strpos( $lower, 'wpi_' ) ) {
			return array(
				'group' => 'si',
				'owner' => 'Site Internals',
			);
		}
		if ( 0 === strpos( $lower, 'theme_mods_' ) || 0 === strpos( $lower, 'widget_' ) || 0 === strpos( $lower, 'sidebars_' ) ) {
			return array(
				'group' => 'other',
				'owner' => 'Theme / Widgets',
			);
		}
		$core_exact = array(
			'siteurl',
			'home',
			'blogname',
			'blogdescription',
			'users_can_register',
			'admin_email',
			'start_of_week',
			'use_balanceTags',
			'use_smilies',
			'require_name_email',
			'comments_notify',
			'posts_per_rss',
			'rss_use_excerpt',
			'mailserver_url',
			'mailserver_login',
			'mailserver_pass',
			'mailserver_port',
			'default_category',
			'default_comment_status',
			'default_ping_status',
			'default_pingback_flag',
			'posts_per_page',
			'date_format',
			'time_format',
			'links_updated_date_format',
			'comment_moderation',
			'moderation_notify',
			'permalink_structure',
			'rewrite_rules',
			'hack_file',
			'blog_charset',
			'moderation_keys',
			'active_plugins',
			'category_base',
			'ping_sites',
			'comment_max_links',
			'gmt_offset',
			'default_email_category',
			'recently_edited',
			'template',
			'stylesheet',
			'comment_registration',
			'html_type',
			'use_trackback',
			'default_role',
			'db_version',
			'uploads_use_yearmonth_folders',
			'upload_path',
			'blog_public',
			'default_link_category',
			'show_on_front',
			'tag_base',
			'show_avatars',
			'avatar_rating',
			'upload_url_path',
			'thumbnail_size_w',
			'thumbnail_size_h',
			'thumbnail_crop',
			'medium_size_w',
			'medium_size_h',
			'large_size_w',
			'large_size_h',
			'page_for_posts',
			'page_on_front',
			'timezone_string',
			'cron',
		);
		if ( in_array( $lower, $core_exact, true ) || 0 === strpos( $lower, 'wp_user_roles' ) || 0 === strpos( $lower, '_site_' ) || 0 === strpos( $lower, 'wp_' ) ) {
			return array(
				'group' => 'core',
				'owner' => 'WordPress Core',
			);
		}
		$plugins = array(
			'woocommerce_'     => 'WooCommerce',
			'wc_'              => 'WooCommerce',
			'elementor_'       => 'Elementor',
			'frmt_'            => 'Forminator',
			'forminator_'      => 'Forminator',
			'wphogkit_'        => 'WP HogKit',
			'litespeed_'       => 'LiteSpeed',
			'wpseo'            => 'Yoast SEO',
			'rank_math'        => 'Rank Math',
			'wordfence'        => 'Wordfence',
			'action_scheduler' => 'Action Scheduler',
			'_transient_'      => 'Transient',
		);
		foreach ( $plugins as $prefix => $owner ) {
			if ( 0 === strpos( $lower, $prefix ) ) {
				return array(
					'group' => 'plugin',
					'owner' => $owner,
				);
			}
		}
		return array(
			'group' => 'other',
			'owner' => 'Plugin / Other',
		);
	}

	/**
	 * Public non-attachment post types for safe revision/trash/draft counts and cleanup.
	 *
	 * @return string[]
	 */
	public static function eligible_post_types(): array {
		$types = array( 'post', 'page' );
		if ( function_exists( 'get_post_types' ) ) {
			foreach ( get_post_types( array( 'public' => true ), 'names' ) as $pt ) {
				if ( is_string( $pt ) && 'attachment' !== $pt && self::valid_ident( $pt ) ) {
					$types[] = $pt;
				}
			}
		}
		return array_values( array_unique( $types ) );
	}

	/**
	 * Registered taxonomies attached strictly to post types.
	 *
	 * @return string[]
	 */
	public static function eligible_taxonomies(): array {
		$out = array( 'category', 'post_tag', 'post_format' );
		if ( function_exists( 'get_taxonomies' ) && function_exists( 'get_taxonomy' ) ) {
			foreach ( get_taxonomies( array(), 'names' ) as $tax ) {
				if ( ! is_string( $tax ) || ! self::valid_ident( $tax ) ) {
					continue;
				}
				$obj = get_taxonomy( $tax );
				if ( ! is_object( $obj ) || empty( $obj->object_type ) || ! is_array( $obj->object_type ) ) {
					continue;
				}
				$all_posts = true;
				foreach ( $obj->object_type as $ot ) {
					if ( ! is_string( $ot ) || ! post_type_exists( $ot ) ) {
						$all_posts = false;
						break;
					}
				}
				if ( $all_posts ) {
					$out[] = $tax;
				}
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * List up to 250 base tables matching $wpdb->prefix in the current schema.
	 *
	 * @param mixed     $db wpdb instance.
	 * @param bool|null $partial Whether the inventory is incomplete or unavailable.
	 * @return array<int,array<string,mixed>>
	 */
	public static function tables( $db, ?bool &$partial = null ): array {
		$partial = true;
		if ( ! self::permitted() || ! is_object( $db ) || ! isset( $db->prefix ) || ! self::valid_ident( (string) $db->prefix ) ) {
			return array();
		}
		$prefix   = (string) $db->prefix;
		$like     = $db->esc_like( $prefix ) . '%';
		$previous = $db->suppress_errors( true );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only schema metadata for the Database Explorer screen.
			$rows = $db->get_results(
				$db->prepare(
					"SELECT TABLE_NAME, ENGINE, TABLE_COLLATION, TABLE_ROWS, DATA_LENGTH, INDEX_LENGTH, DATA_FREE
					FROM information_schema.TABLES
					WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND TABLE_NAME LIKE %s
					ORDER BY (COALESCE(DATA_LENGTH,0) + COALESCE(INDEX_LENGTH,0)) DESC LIMIT 251",
					$like
				),
				ARRAY_A
			);
			if ( ! is_array( $rows ) || '' !== $db->last_error ) {
				return array();
			}
			$partial = ! $rows || count( $rows ) > 250;
			$rows    = array_slice( $rows, 0, 250 );
			$out     = array();
			foreach ( $rows as $r ) {
				$name = (string) ( $r['TABLE_NAME'] ?? '' );
				if ( ! self::valid_ident( $name ) || 0 !== strpos( $name, $prefix ) ) {
					$partial = true;
					continue;
				}
				$short = substr( $name, strlen( $prefix ) );
				$attr  = self::attribute_table( $short );
				$data  = is_numeric( $r['DATA_LENGTH'] ?? null ) ? max( 0, (int) $r['DATA_LENGTH'] ) : null;
				$index = is_numeric( $r['INDEX_LENGTH'] ?? null ) ? max( 0, (int) $r['INDEX_LENGTH'] ) : null;
				$free  = is_numeric( $r['DATA_FREE'] ?? null ) ? max( 0, (int) $r['DATA_FREE'] ) : null;
				if ( ! isset( $data, $index, $r['ENGINE'], $r['TABLE_COLLATION'] ) ) {
					$partial = true;
				}
				$out[] = array(
					'name'      => $name,
					'short'     => $short,
					'type'      => $attr['type'],
					'core_ok'   => in_array( $short, self::CORE_TABLES, true ),
					'owner'     => $attr['owner'],
					'engine'    => (string) ( $r['ENGINE'] ?? 'Unknown' ),
					'collation' => (string) ( $r['TABLE_COLLATION'] ?? 'unknown' ),
					'rows'      => is_numeric( $r['TABLE_ROWS'] ?? null ) ? max( 0, (int) $r['TABLE_ROWS'] ) : null,
					'data'      => $data,
					'index'     => $index,
					'free'      => $free,
					'total'     => isset( $data, $index ) ? $data + $index : null,
				);
			}
			return $out;
		} finally {
			$db->suppress_errors( $previous );
		}
	}

	/**
	 * Single-shot server metadata snapshot without starting live polling.
	 *
	 * @param mixed $db wpdb instance.
	 * @return array<string,mixed>
	 */
	public static function server_snapshot( $db ): array {
		$autoload_values = function_exists( 'wp_autoload_values_to_autoload' )
			? array_values( array_unique( array_map( 'strval', (array) wp_autoload_values_to_autoload() ) ) )
			: array( 'yes' );
		$out             = array(
			'version'           => 'Unknown',
			'mariadb'           => false,
			'buffer_pool_bytes' => null,
			'max_connections'   => null,
			'long_query_time'   => null,
			'uptime_sec'        => null,
			'ping_ms'           => null,
			'ext_object_cache'  => function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache(),
			'autoload_values'   => $autoload_values,
		);
		if ( ! self::permitted() || ! is_object( $db ) ) {
			return $out;
		}
		$previous = $db->suppress_errors( true );
		try {
			$start = hrtime( true );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Lightweight connection ping for server snapshot.
			$reply = $db->get_var( 'SELECT 1' );
			if ( '1' === (string) $reply && '' === $db->last_error ) {
				$out['ping_ms'] = round( ( hrtime( true ) - $start ) / 1000000, 3 );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only server version metadata.
			$ver = $db->get_var( 'SELECT VERSION()' );
			if ( is_string( $ver ) && '' === $db->last_error ) {
				$out['mariadb'] = stripos( $ver, 'MariaDB' ) !== false;
				$clean          = $out['mariadb'] && 0 === strpos( $ver, '5.5.5-' ) ? substr( $ver, 6 ) : $ver;
				if ( preg_match( '/\A(\d+\.\d+\.\d+)/', $clean, $m ) ) {
					$out['version'] = ( $out['mariadb'] ? 'MariaDB ' : 'MySQL ' ) . $m[1];
				} else {
					$out['version'] = substr( $ver, 0, 48 );
				}
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only allowlisted global variables.
			$vars = $db->get_results(
				"SHOW GLOBAL VARIABLES WHERE Variable_name IN ('innodb_buffer_pool_size','max_connections','long_query_time')",
				ARRAY_A
			);
			if ( is_array( $vars ) && '' === $db->last_error ) {
				foreach ( $vars as $row ) {
					$k = strtolower( (string) ( $row['Variable_name'] ?? '' ) );
					$v = $row['Value'] ?? null;
					if ( 'innodb_buffer_pool_size' === $k && is_numeric( $v ) ) {
						$out['buffer_pool_bytes'] = (float) $v;
					} elseif ( 'max_connections' === $k && is_numeric( $v ) ) {
						$out['max_connections'] = (int) $v;
					} elseif ( 'long_query_time' === $k && is_numeric( $v ) ) {
						$out['long_query_time'] = (float) $v;
					}
				}
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only server uptime counter.
			$st = $db->get_results( "SHOW GLOBAL STATUS WHERE Variable_name = 'Uptime'", ARRAY_A );
			if ( is_array( $st ) && isset( $st[0]['Value'] ) && is_numeric( $st[0]['Value'] ) && '' === $db->last_error ) {
				$out['uptime_sec'] = (int) $st[0]['Value'];
			}
			return $out;
		} finally {
			$db->suppress_errors( $previous );
		}
	}

	/**
	 * Real table-wide counts fixing the old 256-row blind spot.
	 *
	 * @param mixed $db wpdb instance.
	 * @param int   $keep Revisions to retain per parent.
	 * @return array<string,mixed>
	 */
	public static function exact_counts( $db, int $keep = 5 ): array {
		$keep = max( 1, min( 50, $keep ) );
		$out  = array(
			'options_rows'    => null,
			'autoload_rows'   => null,
			'autoload_bytes'  => null,
			'autoload_groups' => array(
				'core'   => 0,
				'si'     => 0,
				'plugin' => 0,
				'other'  => 0,
			),
			'cleanup'         => array(),
			'total_cleanable' => null,
			'post_types'      => self::eligible_post_types(),
		);
		foreach ( self::CLEAN_OPS as $op ) {
			$out['cleanup'][ $op ] = array(
				'count' => 0,
				'bytes' => 0,
			);
		}
		if ( ! self::permitted() || ! is_object( $db ) ) {
			return $out;
		}
		$autoload_values = function_exists( 'wp_autoload_values_to_autoload' )
			? array_values( array_unique( array_map( 'strval', (array) wp_autoload_values_to_autoload() ) ) )
			: array( 'yes' );
		$autoload_in     = implode( ',', array_fill( 0, count( $autoload_values ), '%s' ) );

		$t_opt  = $db->options;
		$t_post = $db->posts;
		$t_pm   = $db->postmeta;
		$t_com  = $db->comments;
		$t_cm   = $db->commentmeta;
		$t_term = $db->terms;
		$t_tm   = $db->termmeta;
		$t_rel  = $db->term_relationships;
		$t_tt   = $db->term_taxonomy;
		$pts    = $out['post_types'];
		$pt_in  = implode( ',', array_fill( 0, count( $pts ), '%s' ) );
		$now    = time();

		$previous = $db->suppress_errors( true );
		try {
			// 1. Options & autoload totals (bounded to option_name + length, never values).
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Exact autoload summary for Database page.
			$options = $db->get_var( 'SELECT COUNT(*) FROM ' . self::q( $t_opt ) );
			if ( is_numeric( $options ) && '' === $db->last_error ) {
				$out['options_rows'] = (int) $options;
			}
			if ( $autoload_values ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Dynamic placeholder count from core autoload values.
				$arows = $db->get_results(
					$db->prepare(
						'SELECT option_name, OCTET_LENGTH(option_value) AS bytes FROM ' . self::q( $t_opt ) . ' WHERE autoload IN (' . $autoload_in . ')',
						$autoload_values
					),
					ARRAY_A
				);
				if ( is_array( $arows ) && '' === $db->last_error ) {
					$out['autoload_rows']  = count( $arows );
					$out['autoload_bytes'] = 0;
					foreach ( $arows as $ar ) {
						if ( ! is_numeric( $ar['bytes'] ?? null ) ) {
							$out['autoload_bytes'] = null;
							break;
						}
						$b                             = max( 0, (int) $ar['bytes'] );
						$out['autoload_bytes']        += $b;
						$g                             = self::attribute_option( (string) ( $ar['option_name'] ?? '' ) )['group'];
						$out['autoload_groups'][ $g ] += $b;
					}
				}
			}

			$complete = true;
			// 2. Expired DB transients (works even when external object cache is active).
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Count expired MySQL transient pairs only.
			$tr = $db->get_row(
				$db->prepare(
					'SELECT COUNT(*) AS cnt, COALESCE(SUM(OCTET_LENGTH(a.option_value) + OCTET_LENGTH(b.option_value)), 0) AS bytes
					FROM ' . self::q( $t_opt ) . ' a
					JOIN ' . self::q( $t_opt ) . " b ON b.option_name = CONCAT('_transient_', SUBSTRING(a.option_name, 20))
					WHERE LEFT(a.option_name, 19) = '_transient_timeout_'
					AND a.option_value REGEXP '^[0-9]{1,10}$'
					AND CAST(a.option_value AS UNSIGNED) > 0
					AND CAST(a.option_value AS UNSIGNED) < %d",
					$now
				),
				ARRAY_A
			);
			if ( ! is_array( $tr ) || '' !== $db->last_error || ! is_numeric( $tr['cnt'] ?? null ) ) {
				$complete = false;
			} else {
				$out['cleanup']['transients'] = array(
					'count' => max( 0, (int) ( $tr['cnt'] ?? 0 ) ),
					'bytes' => max( 0, (int) ( $tr['bytes'] ?? 0 ) ),
				);
			}

			// 3. Auto-drafts (> 7 days) & trashed posts across public CPTs.
			$cutoff_draft = gmdate( 'Y-m-d H:i:s', $now - 7 * 86400 );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Dynamic placeholder count from registered post types.
			$ad = $db->get_row(
				$db->prepare(
					'SELECT COUNT(*) AS cnt, COALESCE(SUM(OCTET_LENGTH(post_content) + OCTET_LENGTH(post_title)), 0) AS bytes
					FROM ' . self::q( $t_post ) . ' WHERE post_type IN (' . $pt_in . ") AND post_status = 'auto-draft' AND post_modified_gmt < %s",
					array_merge( $pts, array( $cutoff_draft ) )
				),
				ARRAY_A
			);
			if ( ! is_array( $ad ) || '' !== $db->last_error || ! is_numeric( $ad['cnt'] ?? null ) ) {
				$complete = false;
			} else {
				$out['cleanup']['auto_drafts'] = array(
					'count' => max( 0, (int) ( $ad['cnt'] ?? 0 ) ),
					'bytes' => max( 0, (int) ( $ad['bytes'] ?? 0 ) ),
				);
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Dynamic placeholder count from registered post types.
			$tp = $db->get_row(
				$db->prepare(
					'SELECT COUNT(*) AS cnt, COALESCE(SUM(OCTET_LENGTH(post_content) + OCTET_LENGTH(post_title)), 0) AS bytes
					FROM ' . self::q( $t_post ) . ' WHERE post_type IN (' . $pt_in . ") AND post_status = 'trash'",
					$pts
				),
				ARRAY_A
			);
			if ( ! is_array( $tp ) || '' !== $db->last_error || ! is_numeric( $tp['cnt'] ?? null ) ) {
				$complete = false;
			} else {
				$out['cleanup']['trash_posts'] = array(
					'count' => max( 0, (int) ( $tp['cnt'] ?? 0 ) ),
					'bytes' => max( 0, (int) ( $tp['bytes'] ?? 0 ) ),
				);
			}

			// 4. Revisions (keep newest $keep per parent) & old autosaves (> 30d keeping newest per author).
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Exact revision eligibility scan across registered post types.
			$revs = $db->get_results(
				$db->prepare(
					'SELECT r.ID, r.post_parent, r.post_author, r.post_name, r.post_modified_gmt, OCTET_LENGTH(r.post_content) + OCTET_LENGTH(r.post_title) AS bytes
					FROM ' . self::q( $t_post ) . ' r
					JOIN ' . self::q( $t_post ) . ' p ON p.ID = r.post_parent
					WHERE r.post_type = \'revision\' AND r.post_status = \'inherit\'
					AND p.post_type IN (' . $pt_in . ") AND p.post_status NOT IN ('trash','auto-draft')
					ORDER BY r.post_parent ASC, r.ID DESC",
					$pts
				),
				ARRAY_A
			);
			if ( ! is_array( $revs ) || '' !== $db->last_error ) {
				$complete = false;
			} else {
				$seen_rev  = array();
				$seen_auto = array();
				$cutoff_as = $now - 30 * 86400;
				foreach ( $revs as $rv ) {
					$pid   = (int) $rv['post_parent'];
					$bytes = max( 0, (int) $rv['bytes'] );
					$is_as = false !== strpos( (string) $rv['post_name'], $pid . '-autosave' );
					if ( $is_as ) {
						$key               = $pid . ':' . (int) $rv['post_author'];
						$seen_auto[ $key ] = ( $seen_auto[ $key ] ?? 0 ) + 1;
						$ts                = strtotime( (string) $rv['post_modified_gmt'] . ' UTC' );
						if ( $seen_auto[ $key ] > 1 && $ts > 0 && $ts < $cutoff_as ) {
							$out['cleanup']['autosaves']['count']++;
							$out['cleanup']['autosaves']['bytes'] += $bytes;
						}
					} else {
						$seen_rev[ $pid ] = ( $seen_rev[ $pid ] ?? 0 ) + 1;
						if ( $seen_rev[ $pid ] > $keep ) {
							$out['cleanup']['revisions']['count']++;
							$out['cleanup']['revisions']['bytes'] += $bytes;
						}
					}
				}
			}

			// 5. Comments (spam & trash).
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Exact comment counts.
			$com_rows = $db->get_results(
				'SELECT comment_approved, COUNT(*) AS cnt, COALESCE(SUM(OCTET_LENGTH(comment_content)), 0) AS bytes
				FROM ' . self::q( $t_com ) . " WHERE comment_approved IN ('spam','trash') GROUP BY comment_approved",
				ARRAY_A
			);
			if ( ! is_array( $com_rows ) || '' !== $db->last_error ) {
				$complete = false;
			} else {
				foreach ( $com_rows as $cr ) {
					$key                    = 'spam' === $cr['comment_approved'] ? 'spam' : 'trash_comments';
					$out['cleanup'][ $key ] = array(
						'count' => max( 0, (int) $cr['cnt'] ),
						'bytes' => max( 0, (int) $cr['bytes'] ),
					);
				}
			}

			// 6. Orphaned metadata & relationships (no <=32 term count bug; includes custom taxonomies).
			foreach ( array(
				'orphan_postmeta'    => array( $t_pm, 'post_id', $t_post, 'ID' ),
				'orphan_commentmeta' => array( $t_cm, 'comment_id', $t_com, 'comment_ID' ),
				'orphan_termmeta'    => array( $t_tm, 'term_id', $t_term, 'term_id' ),
			) as $key => $spec ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Fixed internal wpdb table names.
				$or = $db->get_row(
					'SELECT COUNT(*) AS cnt, COALESCE(SUM(OCTET_LENGTH(m.meta_key) + OCTET_LENGTH(m.meta_value)), 0) AS bytes
					FROM ' . self::q( $spec[0] ) . ' m
					LEFT JOIN ' . self::q( $spec[2] ) . ' p ON p.' . $spec[3] . ' = m.' . $spec[1] . '
					WHERE m.' . $spec[1] . ' > 0 AND p.' . $spec[3] . ' IS NULL',
					ARRAY_A
				);
				if ( ! is_array( $or ) || '' !== $db->last_error || ! is_numeric( $or['cnt'] ?? null ) ) {
					$complete = false;
				} else {
					$out['cleanup'][ $key ] = array(
						'count' => max( 0, (int) ( $or['cnt'] ?? 0 ) ),
						'bytes' => max( 0, (int) ( $or['bytes'] ?? 0 ) ),
					);
				}
			}

			$taxes = self::eligible_taxonomies();
			if ( $taxes ) {
				$tax_in = implode( ',', array_fill( 0, count( $taxes ), '%s' ) );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Dynamic placeholder count from registered post taxonomies.
				$rel_cnt = $db->get_var(
					$db->prepare(
						'SELECT COUNT(*) FROM ' . self::q( $t_rel ) . ' r
						JOIN ' . self::q( $t_tt ) . ' tt ON tt.term_taxonomy_id = r.term_taxonomy_id
						LEFT JOIN ' . self::q( $t_post ) . ' p ON p.ID = r.object_id
						WHERE p.ID IS NULL AND tt.taxonomy IN (' . $tax_in . ')',
						$taxes
					)
				);
				if ( ! is_numeric( $rel_cnt ) || '' !== $db->last_error ) {
					$complete = false;
				}
				$rel_cnt                                = (int) $rel_cnt;
				$out['cleanup']['orphan_relationships'] = array(
					'count' => max( 0, $rel_cnt ),
					'bytes' => max( 0, $rel_cnt * 16 ),
				);
			}

			if ( ! $complete ) {
				$out['cleanup'] = array();
				return $out;
			}
			$out['total_cleanable'] = 0;
			foreach ( $out['cleanup'] as $entry ) {
				$out['total_cleanable'] += (int) $entry['count'];
			}
			return $out;
		} finally {
			$db->suppress_errors( $previous );
		}
	}

	/**
	 * Check whether an option name looks like a credential or secret (mask value).
	 *
	 * @param string $name Option or column/meta key name.
	 * @return bool
	 */
	public static function is_secret_name( string $name ): bool {
		return preg_match( '/(?:password|passwd|user_pass|activation_key|secret|token|credential|license|api[_-]?key|private[_-]?key|auth[_-]?key|auth[_-]?salt|secure_auth|logged_in[_-]?(?:key|salt|cookie)|nonce[_-]?(?:key|salt)|session[_-]?(?:key|value|token)|cookie)/i', $name ) === 1;
	}

	/**
	 * Check whether an option is core-critical and should not be autoload-toggled.
	 *
	 * @param string $name Option name.
	 * @return bool
	 */
	public static function is_protected_option( string $name ): bool {
		if ( self::is_secret_name( $name ) ) {
			return true;
		}
		$exact = array(
			'siteurl',
			'home',
			'active_plugins',
			'rewrite_rules',
			'wp_user_roles',
			'template',
			'stylesheet',
			'cron',
			'db_version',
			'uibms_wpi_autoload_state',
			'uibms_wpi_db_maintenance_history',
			'uibms_wpi_db_maintenance_plan',
		);
		if ( in_array( strtolower( $name ), $exact, true ) ) {
			return true;
		}
		if ( preg_match( '/\A[a-z0-9_]+user_roles\z/i', $name ) === 1 ) {
			return true;
		}
		return false;
	}

	/**
	 * Global Top-N autoloaded/non-autoloaded options (never returns option values).
	 *
	 * @param mixed $db wpdb instance.
	 * @param array $args Filter/search/sort args.
	 * @return array<string,mixed>
	 */
	public static function autoload_options( $db, array $args = array() ): array {
		$search = sanitize_text_field( (string) ( $args['search'] ?? '' ) );
		$filter = (string) ( $args['filter'] ?? 'all' );
		$sort   = (string) ( $args['sort'] ?? 'size' );
		$limit  = max( 10, min( 200, (int) ( $args['limit'] ?? 60 ) ) );

		if ( ! self::permitted() || ! is_object( $db ) ) {
			return array(
				'items'  => array(),
				'total'  => 0,
				'groups' => array(
					'core'   => 0,
					'si'     => 0,
					'plugin' => 0,
					'other'  => 0,
				),
			);
		}
		$autoload_values = function_exists( 'wp_autoload_values_to_autoload' )
			? array_values( array_unique( array_map( 'strval', (array) wp_autoload_values_to_autoload() ) ) )
			: array( 'yes' );
		$t_opt           = $db->options;
		$where           = array( '1 = 1' );
		$params          = array();

		if ( '' !== $search ) {
			$where[]  = 'option_name LIKE %s';
			$params[] = '%' . $db->esc_like( $search ) . '%';
		}
		if ( 'enabled' === $filter && $autoload_values ) {
			$where[] = 'autoload IN (' . implode( ',', array_fill( 0, count( $autoload_values ), '%s' ) ) . ')';
			$params  = array_merge( $params, $autoload_values );
		} elseif ( 'disabled' === $filter && $autoload_values ) {
			$where[] = 'autoload NOT IN (' . implode( ',', array_fill( 0, count( $autoload_values ), '%s' ) ) . ')';
			$params  = array_merge( $params, $autoload_values );
		}

		$order = 'bytes DESC, option_id DESC';
		if ( 'id' === $sort ) {
			$order = 'option_id DESC';
		} elseif ( 'name' === $sort ) {
			$order = 'option_name ASC';
		}

		$sql      = 'SELECT option_id, option_name, autoload, OCTET_LENGTH(option_value) AS bytes FROM ' . self::q( $t_opt )
			. ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY ' . $order . ' LIMIT %d';
		$params[] = $limit;

		$previous = $db->suppress_errors( true );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Prepared query with allowlisted ORDER BY and WHERE fragments.
			$rows = $db->get_results( $db->prepare( $sql, $params ), ARRAY_A );
			if ( ! is_array( $rows ) || '' !== $db->last_error ) {
				return array(
					'items' => array(),
					'total' => 0,
				);
			}
			$items = array();
			foreach ( $rows as $r ) {
				$raw_name  = (string) ( $r['option_name'] ?? '' );
				$flag      = (string) ( $r['autoload'] ?? '' );
				$bytes     = max( 0, (int) ( $r['bytes'] ?? 0 ) );
				$enabled   = in_array( $flag, $autoload_values, true );
				$secret    = self::is_secret_name( $raw_name );
				$protected = self::is_protected_option( $raw_name );
				if ( 'protected' === $filter && ! $protected ) {
					continue;
				}
				$attr    = self::attribute_option( $raw_name );
				$items[] = array(
					'id'        => (int) $r['option_id'],
					'name'      => $secret ? __( 'Protected secret option (name & value hidden)', 'site-internals' ) : $raw_name,
					'owner'     => $secret ? 'System' : $attr['owner'],
					'group'     => $secret ? 'core' : $attr['group'],
					'bytes'     => $bytes,
					'flag'      => $flag,
					'status'    => $enabled ? 'enabled' : 'disabled',
					'protected' => $protected,
					'secret'    => $secret,
				);
			}
			return array(
				'items' => $items,
				'count' => count( $items ),
			);
		} finally {
			$db->suppress_errors( $previous );
		}
	}

	/**
	 * Safely truncate UTF-8 strings for preview.
	 *
	 * @param string $value Input string.
	 * @param int    $max   Maximum bytes.
	 * @return string
	 */
	private static function utf8_clip( string $value, int $max ): string {
		if ( strlen( $value ) <= $max ) {
			return $value;
		}
		if ( function_exists( 'mb_strcut' ) ) {
			return mb_strcut( $value, 0, $max, 'UTF-8' ) . '…';
		}
		return substr( $value, 0, $max ) . '…';
	}

	/**
	 * Detect value format safely without executing unserialize().
	 *
	 * @param string $value Raw text value.
	 * @return string
	 */
	private static function detect_format( string $value ): string {
		$trimmed = trim( $value );
		if ( '' === $trimmed ) {
			return 'empty';
		}
		if ( ( '{' === $trimmed[0] || '[' === $trimmed[0] ) && null !== json_decode( $trimmed, true ) && JSON_ERROR_NONE === json_last_error() ) {
			return 'json';
		}
		if ( preg_match( '/\A(?:a:\d+:\{|O:\d+:"|s:\d+:"|i:\d+;|b:[01];|N;)/', $trimmed ) === 1 ) {
			return 'serialized';
		}
		return 'string';
	}

	/**
	 * Verify a requested table name belongs to this site's base tables.
	 *
	 * @param mixed  $db    wpdb instance.
	 * @param string $table Requested table name.
	 * @return array<string,mixed>|null
	 */
	private static function resolve_table( $db, string $table ): ?array {
		if ( ! self::valid_ident( $table ) ) {
			return null;
		}
		foreach ( self::tables( $db ) as $t ) {
			if ( $t['name'] === $table ) {
				return $t;
			}
		}
		return null;
	}

	/**
	 * Read column schema and indexes for an allowlisted table.
	 *
	 * @param mixed  $db    wpdb instance.
	 * @param string $table Table name.
	 * @return array<string,mixed>|null
	 */
	public static function table_structure( $db, string $table ): ?array {
		if ( ! self::permitted() || ! is_object( $db ) ) {
			return null;
		}
		$meta = self::resolve_table( $db, $table );
		if ( ! $meta ) {
			return null;
		}
		$previous = $db->suppress_errors( true );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Allowlisted table structure lookup.
			$cols = $db->get_results(
				$db->prepare(
					'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY, COLUMN_DEFAULT, EXTRA
					FROM information_schema.COLUMNS
					WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s
					ORDER BY ORDINAL_POSITION ASC LIMIT 120',
					$meta['name']
				),
				ARRAY_A
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Read-only SHOW INDEX on pre-allowlisted table name.
			$idx_raw = $db->get_results( 'SHOW INDEX FROM ' . self::q( $meta['name'] ), ARRAY_A );
			$indexes = array();
			if ( is_array( $idx_raw ) ) {
				foreach ( $idx_raw as $ix ) {
					$key = (string) ( $ix['Key_name'] ?? '' );
					if ( ! isset( $indexes[ $key ] ) ) {
						$indexes[ $key ] = array(
							'name'        => $key,
							'unique'      => empty( $ix['Non_unique'] ),
							'columns'     => array(),
							'cardinality' => isset( $ix['Cardinality'] ) ? (int) $ix['Cardinality'] : 0,
						);
					}
					$indexes[ $key ]['columns'][] = (string) ( $ix['Column_name'] ?? '' );
				}
			}
			$columns = array();
			if ( is_array( $cols ) ) {
				foreach ( $cols as $c ) {
					$columns[] = array(
						'name'    => (string) ( $c['COLUMN_NAME'] ?? '' ),
						'type'    => (string) ( $c['COLUMN_TYPE'] ?? '' ),
						'null'    => (string) ( $c['IS_NULLABLE'] ?? '' ),
						'key'     => (string) ( $c['COLUMN_KEY'] ?? '' ),
						'default' => $c['COLUMN_DEFAULT'],
						'extra'   => (string) ( $c['EXTRA'] ?? '' ),
					);
				}
			}
			return array(
				'table'   => $meta['name'],
				'columns' => $columns,
				'indexes' => array_values( $indexes ),
			);
		} finally {
			$db->suppress_errors( $previous );
		}
	}

	/**
	 * Strictly read-only paginated row browser with server-side secret masking.
	 *
	 * @param mixed  $db    wpdb instance.
	 * @param string $table Allowlisted table name.
	 * @param array  $args  search, col, limit (5|10|20|50), page, sort, dir.
	 * @return array<string,mixed>|null
	 */
	public static function browse_table( $db, string $table, array $args = array() ): ?array {
		if ( ! self::permitted() || ! is_object( $db ) ) {
			return null;
		}
		$meta = self::resolve_table( $db, $table );
		if ( ! $meta ) {
			return null;
		}
		$struct = self::table_structure( $db, $table );
		if ( ! $struct || empty( $struct['columns'] ) ) {
			return null;
		}
		$all_cols     = array_map(
			static function ( $c ) {
				return $c['name'];
			},
			$struct['columns']
		);
		$display_cols = array_slice( $all_cols, 0, 12 );
		$pk           = $all_cols[0];
		foreach ( $struct['columns'] as $c ) {
			if ( 'PRI' === $c['key'] ) {
				$pk = $c['name'];
				break;
			}
		}

		$limit = (int) ( $args['limit'] ?? 10 );
		if ( ! in_array( $limit, self::ALLOWED_PAGE_SIZES, true ) ) {
			$limit = 10;
		}
		$page   = max( 1, min( 500, (int) ( $args['page'] ?? 1 ) ) );
		$offset = ( $page - 1 ) * $limit;
		$search = trim( sanitize_text_field( (string) ( $args['search'] ?? '' ) ) );
		$col    = (string) ( $args['col'] ?? 'all' );
		$sort   = (string) ( $args['sort'] ?? $pk );
		$dir    = strtolower( (string) ( $args['dir'] ?? 'asc' ) ) === 'desc' ? 'DESC' : 'ASC';

		if ( ! in_array( $sort, $all_cols, true ) ) {
			$sort = $pk;
		}

		$select_parts = array();
		foreach ( $display_cols as $c ) {
			if ( ! self::valid_ident( $c ) ) {
				continue;
			}
			$qc             = self::q( $c );
			$select_parts[] = 'CAST(' . $qc . ' AS CHAR(' . self::MAX_FIELD_BYTES . ')) AS ' . $qc;
			$select_parts[] = 'OCTET_LENGTH(' . $qc . ') AS ' . self::q( '__len_' . $c );
		}

		$where  = '1 = 1';
		$params = array();
		if ( '' !== $search ) {
			$like = '%' . $db->esc_like( $search ) . '%';
			if ( 'all' !== $col && in_array( $col, $display_cols, true ) && ! self::is_secret_name( $col ) ) {
				$where    = self::q( $col ) . ' LIKE %s';
				$params[] = $like;
			} else {
				$parts = array();
				foreach ( array_slice( $display_cols, 0, 6 ) as $c ) {
					if ( ! self::is_secret_name( $c ) ) {
						$parts[]  = 'CAST(' . self::q( $c ) . ' AS CHAR) LIKE %s';
						$params[] = $like;
					}
				}
				if ( $parts ) {
					$where = '(' . implode( ' OR ', $parts ) . ')';
				}
			}
		}

		$previous = $db->suppress_errors( true );
		try {
			$count_sql = 'SELECT COUNT(*) FROM ' . self::q( $meta['name'] ) . ' WHERE ' . $where;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Prepared read-only row count on allowlisted table/columns.
			$total_rows = (int) ( $params ? $db->get_var( $db->prepare( $count_sql, $params ) ) : $db->get_var( $count_sql ) );

			$sql    = 'SELECT ' . implode( ', ', $select_parts ) . ' FROM ' . self::q( $meta['name'] )
				. ' WHERE ' . $where . ' ORDER BY ' . self::q( $sort ) . ' ' . $dir . ' LIMIT %d OFFSET %d';
			$q_args = array_merge( $params, array( $limit, $offset ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Prepared read-only browser query with validated identifiers.
			$raw_rows = $db->get_results( $db->prepare( $sql, $q_args ), ARRAY_A );
			if ( ! is_array( $raw_rows ) || '' !== $db->last_error ) {
				return null;
			}

			$is_options = ( 'options' === $meta['short'] );
			$is_meta    = in_array( $meta['short'], array( 'postmeta', 'usermeta', 'commentmeta', 'termmeta' ), true );
			$rows       = array();

			foreach ( $raw_rows as $rr ) {
				$row_secret = false;
				if ( $is_options && isset( $rr['option_name'] ) && self::is_secret_name( (string) $rr['option_name'] ) ) {
					$row_secret = true;
				}
				if ( $is_meta && isset( $rr['meta_key'] ) && self::is_secret_name( (string) $rr['meta_key'] ) ) {
					$row_secret = true;
				}
				$cells = array();
				foreach ( $display_cols as $c ) {
					$val  = $rr[ $c ] ?? null;
					$len  = isset( $rr[ '__len_' . $c ] ) ? (int) $rr[ '__len_' . $c ] : ( null === $val ? 0 : strlen( (string) $val ) );
					$mask = self::is_secret_name( $c )
						|| ( $row_secret && in_array( $c, array( 'option_value', 'meta_value' ), true ) );
					if ( $mask ) {
						$cells[ $c ] = array(
							'masked' => true,
							'bytes'  => max( 0, $len ),
							'reason' => __( 'Sensitive value masked server-side', 'site-internals' ),
						);
					} elseif ( null === $val ) {
						$cells[ $c ] = array(
							'null'   => true,
							'bytes'  => 0,
							'format' => 'null',
						);
					} else {
						$str         = (string) $val;
						$format      = self::detect_format( $str );
						$cells[ $c ] = array(
							'masked'    => false,
							'null'      => false,
							'bytes'     => max( 0, $len ),
							'format'    => $format,
							'preview'   => self::utf8_clip( $str, 96 ),
							'full'      => self::utf8_clip( $str, self::MAX_FIELD_BYTES ),
							'truncated' => $len > self::MAX_FIELD_BYTES,
						);
					}
				}
				$rows[] = array(
					'pk'    => isset( $rr[ $pk ] ) ? (string) $rr[ $pk ] : '',
					'cells' => $cells,
				);
			}

			return array(
				'table'     => $meta['name'],
				'pk'        => $pk,
				'columns'   => $display_cols,
				'rows'      => $rows,
				'total'     => max( 0, $total_rows ),
				'est_rows'  => $meta['rows'],
				'page'      => $page,
				'limit'     => $limit,
				'pages'     => max( 1, (int) ceil( max( 0, $total_rows ) / $limit ) ),
				'sort'      => $sort,
				'dir'       => strtolower( $dir ),
				'structure' => $struct,
			);
		} finally {
			$db->suppress_errors( $previous );
		}
	}

	/**
	 * Append a clean audit entry to the shared maintenance history option.
	 *
	 * @param array<string,mixed> $entry Entry payload.
	 */
	private static function append_maint_history( array $entry ): void {
		$raw  = get_option( self::MAINT_HISTORY_OPT, false );
		$rows = is_string( $raw ) ? json_decode( $raw, true ) : array();
		if ( ! is_array( $rows ) ) {
			$rows = array();
		}
		$rows[] = array_merge(
			array(
				'token'      => bin2hex( random_bytes( 24 ) ),
				'at'         => time(),
				'user'       => get_current_user_id(),
				'keep'       => 5,
				'next'       => '0:0',
				'signature'  => '',
				'targets'    => array(),
				'corruption' => false,
				'before'     => null,
				'after'      => null,
			),
			$entry
		);
		update_option( self::MAINT_HISTORY_OPT, wp_json_encode( array_slice( $rows, -20 ) ), false );
	}

	/**
	 * Run CHECK TABLE QUICK, ANALYZE TABLE, or backup-confirmed OPTIMIZE TABLE.
	 *
	 * @param mixed  $db        wpdb instance.
	 * @param string $table     Full table name.
	 * @param string $op        check|analyze|optimize.
	 * @param bool   $confirmed Backup confirmation (required for optimize).
	 * @return array<string,mixed>
	 */
	public static function table_operation( $db, string $table, string $op, bool $confirmed = false ): array {
		if ( ! self::permitted() || ! is_object( $db ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Restricted.', 'site-internals' ),
			);
		}
		if ( ! in_array( $op, array( 'check', 'analyze', 'optimize' ), true ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Invalid operation.', 'site-internals' ),
			);
		}
		$meta = self::resolve_table( $db, $table );
		if ( ! $meta ) {
			return array(
				'ok'      => false,
				'message' => __( 'Table not found in current database.', 'site-internals' ),
			);
		}
		if ( 'optimize' === $op ) {
			if ( ! $meta['core_ok'] ) {
				return array(
					'ok'      => false,
					'message' => __( 'Plugin tables are read-only in v1.', 'site-internals' ),
				);
			}
			if ( ! $confirmed ) {
				return array(
					'ok'      => false,
					'message' => __( 'Backup confirmation is required before OPTIMIZE TABLE.', 'site-internals' ),
				);
			}
			if ( $meta['total'] > self::MAX_OPT_BYTES ) {
				return array(
					'ok'      => false,
					'message' => __( 'Table exceeds the 256 MiB online optimize guard.', 'site-internals' ),
				);
			}
		}

		$before   = $meta['total'];
		$previous = $db->suppress_errors( true );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Bound lock wait timeout before table maintenance.
			$old_wait = $db->get_var( 'SELECT @@SESSION.lock_wait_timeout' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Short 3-second lock wait timeout.
			$db->query( 'SET SESSION lock_wait_timeout = 3' );
			$sql = strtoupper( $op ) . ' TABLE ' . self::q( $meta['name'] ) . ( 'check' === $op ? ' QUICK' : '' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Allowlisted maintenance op on verified table identifier.
			$rows = $db->get_results( $sql, ARRAY_A );
			if ( is_numeric( $old_wait ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Restore original lock wait timeout.
				$db->query( $db->prepare( 'SET SESSION lock_wait_timeout = %d', (int) $old_wait ) );
			}
			if ( ! is_array( $rows ) || '' !== $db->last_error ) {
				return array(
					'ok'      => false,
					'message' => __( 'Table operation could not complete.', 'site-internals' ),
				);
			}
			$ok      = false;
			$corrupt = false;
			$notes   = array();
			foreach ( $rows as $r ) {
				$type = strtolower( (string) ( $r['Msg_type'] ?? '' ) );
				$text = (string) ( $r['Msg_text'] ?? '' );
				if ( 'status' === $type && 0 === strcasecmp( trim( $text ), 'OK' ) ) {
					$ok = true;
				}
				if ( preg_match( '/\bcorrupt(?:ed|ion)?\b|marked as crashed/i', $text ) ) {
					$corrupt = true;
				}
				if ( '' !== $text ) {
					$notes[] = $text;
				}
			}
			$after_meta = self::resolve_table( $db, $table );
			$after      = $after_meta ? $after_meta['total'] : $before;
			self::append_maint_history(
				array(
					'operation'  => $op,
					'state'      => $ok ? 'completed' : 'attention',
					'requested'  => 1,
					'done'       => $ok ? 1 : 0,
					'table'      => $meta['core_ok'] ? $meta['short'] : '',
					'corruption' => $corrupt,
					'before'     => $before,
					'after'      => $after,
				)
			);
			return array(
				'ok'      => $ok,
				'corrupt' => $corrupt,
				'before'  => $before,
				'after'   => $after,
				'free'    => $after_meta ? $after_meta['free'] : $meta['free'],
				'notes'   => array_slice( $notes, 0, 5 ),
				'message' => $ok
					? sprintf( '%s TABLE %s → OK', strtoupper( $op ), $meta['name'] )
					: sprintf( '%s TABLE %s returned notices.', strtoupper( $op ), $meta['name'] ),
			);
		} finally {
			$db->suppress_errors( $previous );
		}
	}

	/**
	 * Execute one progressive AJAX cleanup batch (fixes DETAIL_CAP=24, CPTs, object-cache lock, orphan bug).
	 *
	 * @param mixed  $db    wpdb instance.
	 * @param string $op    Operation key.
	 * @param int    $keep  Revisions to keep per parent.
	 * @param int    $limit Batch size (10-100).
	 * @return array<string,mixed>
	 */
	public static function cleanup_batch( $db, string $op, int $keep = 5, int $limit = 50 ): array {
		if ( ! self::permitted() || ! is_object( $db ) || ! in_array( $op, self::CLEAN_OPS, true ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Invalid cleanup operation.', 'site-internals' ),
			);
		}
		$keep  = max( 1, min( 50, $keep ) );
		$limit = max( 10, min( 100, $limit ) );
		$now   = time();
		$done  = 0;
		$pts   = self::eligible_post_types();
		$pt_in = implode( ',', array_fill( 0, count( $pts ), '%s' ) );

		$previous = $db->suppress_errors( true );
		try {
			if ( 'transients' === $op ) {
				// Deletes stale MySQL transient pairs directly (safe with Redis/Memcached active).
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Batched expired MySQL transient pair cleanup.
				$pairs = $db->get_results(
					$db->prepare(
						'SELECT a.option_id AS tid, b.option_id AS vid, a.option_name AS tname, b.option_name AS vname
						FROM ' . self::q( $db->options ) . ' a
						JOIN ' . self::q( $db->options ) . " b ON b.option_name = CONCAT('_transient_', SUBSTRING(a.option_name, 20))
						WHERE LEFT(a.option_name, 19) = '_transient_timeout_'
						AND a.option_value REGEXP '^[0-9]{1,10}$'
						AND CAST(a.option_value AS UNSIGNED) > 0
						AND CAST(a.option_value AS UNSIGNED) < %d
						LIMIT %d",
						$now,
						$limit
					),
					ARRAY_A
				);
				if ( is_array( $pairs ) ) {
					foreach ( $pairs as $p ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Conditional pair delete.
						$n = $db->query(
							$db->prepare(
								'DELETE FROM ' . self::q( $db->options ) . ' WHERE option_id IN (%d, %d)',
								(int) $p['tid'],
								(int) $p['vid']
							)
						);
						if ( is_int( $n ) && $n > 0 ) {
							wp_cache_delete( (string) $p['tname'], 'options' );
							wp_cache_delete( (string) $p['vname'], 'options' );
							++$done;
						}
					}
					wp_cache_delete( 'notoptions', 'options' );
				}
			} elseif ( 'auto_drafts' === $op ) {
				$cutoff = gmdate( 'Y-m-d H:i:s', $now - 7 * 86400 );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Batched eligible auto-draft IDs.
				$ids = $db->get_col(
					$db->prepare(
						'SELECT ID FROM ' . self::q( $db->posts ) . ' WHERE post_type IN (' . $pt_in . ") AND post_status = 'auto-draft' AND post_modified_gmt < %s LIMIT %d",
						array_merge( $pts, array( $cutoff, $limit ) )
					)
				);
				foreach ( (array) $ids as $id ) {
					if ( wp_delete_post( (int) $id, true ) ) {
						++$done;
					}
				}
			} elseif ( 'trash_posts' === $op ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Batched trashed post/CPT IDs.
				$ids = $db->get_col(
					$db->prepare(
						'SELECT ID FROM ' . self::q( $db->posts ) . ' WHERE post_type IN (' . $pt_in . ") AND post_status = 'trash' LIMIT %d",
						array_merge( $pts, array( $limit ) )
					)
				);
				foreach ( (array) $ids as $id ) {
					if ( wp_delete_post( (int) $id, true ) ) {
						++$done;
					}
				}
			} elseif ( 'revisions' === $op || 'autosaves' === $op ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Revision pruning across public CPTs.
				$revs      = $db->get_results(
					$db->prepare(
						'SELECT r.ID, r.post_parent, r.post_author, r.post_name, r.post_modified_gmt
						FROM ' . self::q( $db->posts ) . ' r
						JOIN ' . self::q( $db->posts ) . ' p ON p.ID = r.post_parent
						WHERE r.post_type = \'revision\' AND r.post_status = \'inherit\'
						AND p.post_type IN (' . $pt_in . ") AND p.post_status NOT IN ('trash','auto-draft')
						ORDER BY r.post_parent ASC, r.ID DESC",
						$pts
					),
					ARRAY_A
				);
				$seen_rev  = array();
				$seen_auto = array();
				$cutoff_as = $now - 30 * 86400;
				foreach ( (array) $revs as $rv ) {
					if ( $done >= $limit ) {
						break;
					}
					$pid   = (int) $rv['post_parent'];
					$is_as = false !== strpos( (string) $rv['post_name'], $pid . '-autosave' );
					if ( 'autosaves' === $op && $is_as ) {
						$key               = $pid . ':' . (int) $rv['post_author'];
						$seen_auto[ $key ] = ( $seen_auto[ $key ] ?? 0 ) + 1;
						$ts                = strtotime( (string) $rv['post_modified_gmt'] . ' UTC' );
						if ( $seen_auto[ $key ] > 1 && $ts > 0 && $ts < $cutoff_as ) {
							if ( wp_delete_post_revision( (int) $rv['ID'] ) ) {
								++$done;
							}
						}
					} elseif ( 'revisions' === $op && ! $is_as ) {
						$seen_rev[ $pid ] = ( $seen_rev[ $pid ] ?? 0 ) + 1;
						if ( $seen_rev[ $pid ] > $keep ) {
							if ( wp_delete_post_revision( (int) $rv['ID'] ) ) {
								++$done;
							}
						}
					}
				}
			} elseif ( 'spam' === $op || 'trash_comments' === $op ) {
				$status = 'spam' === $op ? 'spam' : 'trash';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Batched comment IDs.
				$ids = $db->get_col(
					$db->prepare( 'SELECT comment_ID FROM ' . self::q( $db->comments ) . ' WHERE comment_approved = %s LIMIT %d', $status, $limit )
				);
				foreach ( (array) $ids as $id ) {
					if ( wp_delete_comment( (int) $id, true ) ) {
						++$done;
					}
				}
			} elseif ( in_array( $op, array( 'orphan_postmeta', 'orphan_commentmeta', 'orphan_termmeta' ), true ) ) {
				$map                                        = array(
					'orphan_postmeta'    => array( $db->postmeta, 'meta_id', 'post_id', $db->posts, 'ID', 'post_meta' ),
					'orphan_commentmeta' => array( $db->commentmeta, 'meta_id', 'comment_id', $db->comments, 'comment_ID', 'comment_meta' ),
					'orphan_termmeta'    => array( $db->termmeta, 'meta_id', 'term_id', $db->terms, 'term_id', 'term_meta' ),
				);
				list( $t, $pk, $fk, $parent, $ppk, $cache ) = $map[ $op ];
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Fixed internal wpdb table names.
				$rows = $db->get_results(
					$db->prepare(
						'SELECT m.' . $pk . ' AS mid, m.' . $fk . ' AS owner FROM ' . self::q( $t ) . ' m
						LEFT JOIN ' . self::q( $parent ) . ' p ON p.' . $ppk . ' = m.' . $fk . '
						WHERE m.' . $fk . ' > 0 AND p.' . $ppk . ' IS NULL LIMIT %d',
						$limit
					),
					ARRAY_A
				);
				foreach ( (array) $rows as $r ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Delete verified orphan meta ID.
					$n = $db->query( $db->prepare( 'DELETE FROM ' . self::q( $t ) . ' WHERE ' . $pk . ' = %d', (int) $r['mid'] ) );
					if ( is_int( $n ) && $n > 0 ) {
						wp_cache_delete( (int) $r['owner'], $cache );
						++$done;
					}
				}
			} elseif ( 'orphan_relationships' === $op ) {
				$taxes = self::eligible_taxonomies();
				if ( $taxes ) {
					$tax_in = implode( ',', array_fill( 0, count( $taxes ), '%s' ) );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Dynamic placeholder count from registered post taxonomies.
					$rows    = $db->get_results(
						$db->prepare(
							'SELECT r.object_id, r.term_taxonomy_id, tt.taxonomy FROM ' . self::q( $db->term_relationships ) . ' r
							JOIN ' . self::q( $db->term_taxonomy ) . ' tt ON tt.term_taxonomy_id = r.term_taxonomy_id
							LEFT JOIN ' . self::q( $db->posts ) . ' p ON p.ID = r.object_id
							WHERE p.ID IS NULL AND tt.taxonomy IN (' . $tax_in . ') LIMIT %d',
							array_merge( $taxes, array( $limit ) )
						),
						ARRAY_A
					);
					$recount = array();
					foreach ( (array) $rows as $r ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Delete verified orphan term relationship row.
						$n = $db->query(
							$db->prepare(
								'DELETE FROM ' . self::q( $db->term_relationships ) . ' WHERE object_id = %d AND term_taxonomy_id = %d',
								(int) $r['object_id'],
								(int) $r['term_taxonomy_id']
							)
						);
						if ( is_int( $n ) && $n > 0 ) {
							$recount[ (string) $r['taxonomy'] ][] = (int) $r['term_taxonomy_id'];
							++$done;
						}
					}
					foreach ( $recount as $tax => $tt_ids ) {
						wp_update_term_count_now( array_values( array_unique( $tt_ids ) ), $tax );
					}
				}
			}

			$after     = self::exact_counts( $db, $keep );
			$remaining = $after['cleanup'][ $op ]['count'] ?? null;
			if ( 0 === $remaining && $done > 0 ) {
				self::append_maint_history(
					array(
						'operation' => $op,
						'state'     => 'completed',
						'requested' => $done,
						'done'      => $done,
						'table'     => '',
						'keep'      => $keep,
					)
				);
			}
			return array(
				'ok'        => true,
				'op'        => $op,
				'done'      => $done,
				'remaining' => $remaining,
				'counts'    => $after,
			);
		} finally {
			$db->suppress_errors( $previous );
		}
	}

	/**
	 * Toggle a single wp_options.autoload flag with SHA-256 compare-and-swap (works with object cache active).
	 *
	 * @param mixed  $db        wpdb instance.
	 * @param int    $option_id Option ID.
	 * @param string $direction enable|disable.
	 * @return array<string,mixed>
	 */
	public static function toggle_autoload( $db, int $option_id, string $direction ): array {
		if ( ! self::permitted() || ! is_object( $db ) || $option_id < 1 || ! in_array( $direction, array( 'enable', 'disable' ), true ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Invalid autoload toggle.', 'site-internals' ),
			);
		}
		$previous = $db->suppress_errors( true );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read metadata & digest without selecting raw option_value.
			$row = $db->get_row(
				$db->prepare(
					'SELECT option_id, option_name, autoload, OCTET_LENGTH(option_value) AS bytes, SHA2(option_value, 256) AS digest FROM ' . self::q( $db->options ) . ' WHERE option_id = %d LIMIT 1',
					$option_id
				),
				ARRAY_A
			);
			if ( ! is_array( $row ) ) {
				return array(
					'ok'      => false,
					'message' => __( 'Option not found.', 'site-internals' ),
				);
			}
			$name = (string) $row['option_name'];
			if ( self::is_protected_option( $name ) ) {
				return array(
					'ok'      => false,
					'message' => __( 'This option is protected.', 'site-internals' ),
				);
			}
			$from = (string) $row['autoload'];
			$to   = function_exists( 'wp_autoload_values_to_autoload' )
				? ( 'enable' === $direction ? 'on' : 'off' )
				: ( 'enable' === $direction ? 'yes' : 'no' );
			if ( $from === $to ) {
				return array(
					'ok'        => true,
					'option_id' => $option_id,
					'flag'      => $to,
					'from'      => $from,
					'name'      => $name,
				);
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- SHA-256 compare-and-swap on autoload column only.
			$n = $db->query(
				$db->prepare(
					'UPDATE ' . self::q( $db->options ) . ' SET autoload = %s WHERE option_id = %d AND BINARY option_name = %s AND BINARY autoload = %s AND SHA2(option_value, 256) = %s',
					$to,
					$option_id,
					$name,
					$from,
					(string) $row['digest']
				)
			);
			if ( 1 !== $n || '' !== $db->last_error ) {
				return array(
					'ok'      => false,
					'message' => __( 'Option changed concurrently; reload and try again.', 'site-internals' ),
				);
			}
			wp_cache_delete( $name, 'options' );
			wp_cache_delete( 'alloptions', 'options' );
			wp_cache_delete( 'notoptions', 'options' );

			// Persist in Autoload history for instant Restore.
			$raw   = get_option( self::AUTOLOAD_HISTORY_OPT, false );
			$state = is_string( $raw ) ? json_decode( $raw, true ) : null;
			if ( ! is_array( $state ) || ! isset( $state['history'] ) || ! is_array( $state['history'] ) ) {
				$state = array(
					'plan'    => null,
					'history' => array(),
				);
			}
			$entry              = array(
				'token'  => bin2hex( random_bytes( 24 ) ),
				'user'   => get_current_user_id(),
				'at'     => time(),
				'id'     => $option_id,
				'name'   => $name,
				'bytes'  => (int) $row['bytes'],
				'digest' => (string) $row['digest'],
				'from'   => $from,
				'to'     => $to,
				'status' => 'completed',
			);
			$state['history'][] = $entry;
			$state['history']   = array_slice( $state['history'], -20 );
			update_option( self::AUTOLOAD_HISTORY_OPT, wp_json_encode( $state ), false );

			return array(
				'ok'        => true,
				'option_id' => $option_id,
				'name'      => $name,
				'from'      => $from,
				'to'        => $to,
				'status'    => 'enable' === $direction ? 'enabled' : 'disabled',
			);
		} finally {
			$db->suppress_errors( $previous );
		}
	}

	/**
	 * Build combined history list across maintenance + autoload operations.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function combined_history(): array {
		$items = array();
		$m_raw = get_option( self::MAINT_HISTORY_OPT, false );
		$m_arr = is_string( $m_raw ) ? json_decode( $m_raw, true ) : array();
		if ( is_array( $m_arr ) ) {
			foreach ( $m_arr as $r ) {
				if ( ! is_array( $r ) || empty( $r['operation'] ) ) {
					continue;
				}
				$op      = (string) $r['operation'];
				$is_tb   = in_array( $op, array( 'check', 'analyze', 'optimize', 'repair' ), true );
				$items[] = array(
					'at'        => (int) ( $r['at'] ?? 0 ),
					'cat'       => $is_tb ? 'table' : 'cleanup',
					'op'        => ucfirst( str_replace( '_', ' ', $op ) ) . ( ! empty( $r['table'] ) ? ' · ' . $r['table'] : '' ),
					'state'     => (string) ( $r['state'] ?? 'unknown' ),
					'done'      => (int) ( $r['done'] ?? 0 ),
					'requested' => (int) ( $r['requested'] ?? 0 ),
					'before'    => $r['before'] ?? null,
					'after'     => $r['after'] ?? null,
					'option_id' => 0,
					'restore'   => '',
				);
			}
		}
		$a_raw = get_option( self::AUTOLOAD_HISTORY_OPT, false );
		$a_arr = is_string( $a_raw ) ? json_decode( $a_raw, true ) : array();
		if ( is_array( $a_arr ) && ! empty( $a_arr['history'] ) && is_array( $a_arr['history'] ) ) {
			foreach ( $a_arr['history'] as $r ) {
				if ( ! is_array( $r ) || empty( $r['name'] ) ) {
					continue;
				}
				$from    = (string) ( $r['from'] ?? '' );
				$to      = (string) ( $r['to'] ?? '' );
				$dir     = in_array( $from, array( 'yes', 'on', 'auto', 'auto-on' ), true ) ? 'enable' : 'disable';
				$items[] = array(
					'at'        => (int) ( $r['at'] ?? 0 ),
					'cat'       => 'autoload',
					'op'        => (string) $r['name'],
					'state'     => (string) ( $r['status'] ?? 'completed' ),
					'done'      => 1,
					'requested' => 1,
					'before'    => $from,
					'after'     => $to,
					'option_id' => (int) ( $r['id'] ?? 0 ),
					'restore'   => 'completed' === ( $r['status'] ?? '' ) ? $dir : '',
				);
			}
		}
		usort(
			$items,
			static function ( $a, $b ) {
				return ( $b['at'] ?? 0 ) <=> ( $a['at'] ?? 0 );
			}
		);
		return array_slice( $items, 0, 40 );
	}
}
