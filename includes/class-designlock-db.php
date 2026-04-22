<?php
/**
 * DesignLock Database Handler
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DesignLock_DB {

	const TABLE_BASELINES = 'designlock_baselines';
	const TABLE_SNAPSHOTS = 'designlock_snapshots';
	const TABLE_ALERTS    = 'designlock_alerts';
	const TABLE_LOCKS     = 'designlock_locks';

	public static function install(): void {
		global $wpdb;
		$designlock_charset = $wpdb->get_charset_collate();
		$designlock_pfx     = $wpdb->prefix;

		$designlock_sql_b = "CREATE TABLE {$designlock_pfx}designlock_baselines (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			site_url      VARCHAR(500)        NOT NULL,
			page_url      VARCHAR(2083)       NOT NULL,
			token_key     VARCHAR(255)        NOT NULL,
			token_value   TEXT                NOT NULL,
			token_source  VARCHAR(100)        NOT NULL DEFAULT 'css',
			created_at    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			created_by    BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY   (id),
			KEY           idx_page_token (page_url(191), token_key),
			KEY           idx_site (site_url(191))
		) {$designlock_charset};";

		$designlock_sql_s = "CREATE TABLE {$designlock_pfx}designlock_snapshots (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			page_url      VARCHAR(2083)       NOT NULL,
			scan_data     LONGTEXT            NOT NULL,
			scan_hash     VARCHAR(64)         NOT NULL,
			status        ENUM('clean','drifted','error') NOT NULL DEFAULT 'clean',
			drift_count   INT UNSIGNED        NOT NULL DEFAULT 0,
			scanned_at    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY   (id),
			KEY           idx_status (status),
			KEY           idx_scanned (scanned_at),
			KEY           idx_page (page_url(191))
		) {$designlock_charset};";

		$designlock_sql_a = "CREATE TABLE {$designlock_pfx}designlock_alerts (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			page_url      VARCHAR(2083)       NOT NULL,
			alert_type    VARCHAR(100)        NOT NULL DEFAULT 'drift',
			severity      ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
			token_key     VARCHAR(255)        NOT NULL,
			baseline_val  TEXT,
			current_val   TEXT,
			cause         VARCHAR(500),
			is_read       TINYINT(1)          NOT NULL DEFAULT 0,
			is_dismissed  TINYINT(1)          NOT NULL DEFAULT 0,
			detected_at   DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY   (id),
			KEY           idx_read (is_read),
			KEY           idx_dismissed (is_dismissed),
			KEY           idx_detected (detected_at),
			KEY           idx_severity (severity)
		) {$designlock_charset};";

		$designlock_sql_l = "CREATE TABLE {$designlock_pfx}designlock_locks (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			lock_scope    ENUM('global','page','element') NOT NULL DEFAULT 'global',
			page_url      VARCHAR(2083),
			css_selector  VARCHAR(500),
			token_key     VARCHAR(255)        NOT NULL,
			lock_reason   VARCHAR(500),
			locked_by     BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			locked_at     DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
			is_active     TINYINT(1)          NOT NULL DEFAULT 1,
			PRIMARY KEY   (id),
			KEY           idx_scope (lock_scope),
			KEY           idx_active (is_active)
		) {$designlock_charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $designlock_sql_b );
		dbDelta( $designlock_sql_s );
		dbDelta( $designlock_sql_a );
		dbDelta( $designlock_sql_l );

		update_option( 'designlock_db_version', DESIGNLOCK_DB_VERSION );
		update_option( 'designlock_activated_at', current_time( 'mysql' ) );
		update_option( 'designlock_activated_by', get_current_user_id() );
	}

	/**
	 * Return the full prefixed table name — whitelisted only, never user-supplied input.
	 */
	public static function table( string $name ): string {
		global $wpdb;
		$designlock_map = array(
			'baselines' => self::TABLE_BASELINES,
			'snapshots' => self::TABLE_SNAPSHOTS,
			'alerts'    => self::TABLE_ALERTS,
			'locks'     => self::TABLE_LOCKS,
		);
		if ( ! isset( $designlock_map[ $name ] ) ) {
			wp_die( esc_html__( 'Invalid table name requested.', 'designlock' ) );
		}
		return $wpdb->prefix . $designlock_map[ $name ];
	}

	/**
	 * Drop all tables and options on plugin delete.
	 */
	public static function uninstall(): void {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . self::TABLE_BASELINES ) . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . self::TABLE_SNAPSHOTS ) . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . self::TABLE_ALERTS ) . '`' );    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . self::TABLE_LOCKS ) . '`' );     // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		// phpcs:enable
		$designlock_options = array(
			'designlock_db_version', 'designlock_settings', 'designlock_activated_at',
			'designlock_activated_by', 'designlock_last_scan', 'designlock_scan_status',
		);
		foreach ( $designlock_options as $designlock_opt ) {
			delete_option( $designlock_opt );
		}
	}

	/**
	 * Count unread, non-dismissed alerts.
	 */
	public static function get_unread_alert_count(): int {
		global $wpdb;
		// Table name comes from self::table() whitelist — safe to use with esc_sql + string concat outside prepare()
		$designlock_tbl = esc_sql( self::table( 'alerts' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$designlock_count = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM `' . $designlock_tbl . '` WHERE is_read = %d AND is_dismissed = %d', 0, 0 ) );
		return (int) $designlock_count;
	}

	/**
	 * Fetch alerts with optional filters — all params whitelisted or prepared.
	 */
	public static function get_alerts( array $args = array() ): array {
		global $wpdb;
		$designlock_tbl = esc_sql( self::table( 'alerts' ) );

		$designlock_defaults = array(
			'limit'        => 50,
			'offset'       => 0,
			'severity'     => '',
			'is_read'      => null,
			'is_dismissed' => 0,
			'orderby'      => 'detected_at',
			'order'        => 'DESC',
		);
		$designlock_args = wp_parse_args( $args, $designlock_defaults );

		// Whitelist orderby column — never interpolate user input
		$designlock_col_map = array(
			'detected_at' => 'detected_at',
			'severity'    => 'severity',
			'alert_type'  => 'alert_type',
			'is_read'     => 'is_read',
		);
		$designlock_orderby = isset( $designlock_col_map[ $designlock_args['orderby'] ] ) ? $designlock_col_map[ $designlock_args['orderby'] ] : 'detected_at';
		$designlock_order   = 'ASC' === strtoupper( $designlock_args['order'] ) ? 'ASC' : 'DESC';

		// Build WHERE with prepared values only
		$designlock_params = array( (int) $designlock_args['is_dismissed'] );
		$designlock_where  = 'WHERE is_dismissed = %d';

		if ( ! empty( $designlock_args['severity'] ) ) {
			$designlock_where   .= ' AND severity = %s';
			$designlock_params[] = sanitize_text_field( $designlock_args['severity'] );
		}
		if ( null !== $designlock_args['is_read'] ) {
			$designlock_where   .= ' AND is_read = %d';
			$designlock_params[] = (int) $designlock_args['is_read'];
		}
		$designlock_params[] = absint( $designlock_args['limit'] );
		$designlock_params[] = absint( $designlock_args['offset'] );

		// Table name & column names from whitelists above — safe; user values go through prepare()
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$designlock_results = $wpdb->get_results(
			$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				'SELECT * FROM `' . $designlock_tbl . '` ' . $designlock_where . ' ORDER BY ' . $designlock_orderby . ' ' . $designlock_order . ' LIMIT %d OFFSET %d',
				...$designlock_params
			),
			ARRAY_A
		);
		return $designlock_results ?: array();
	}

	/**
	 * Get all baseline tokens for a page URL.
	 */
	public static function get_baselines( string $page_url ): array {
		global $wpdb;
		$designlock_tbl = esc_sql( self::table( 'baselines' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$designlock_results = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM `' . $designlock_tbl . '` WHERE page_url = %s ORDER BY token_key ASC', esc_url_raw( $page_url ) ),
			ARRAY_A
		);
		return $designlock_results ?: array();
	}

	/**
	 * Insert or update a single baseline token.
	 */
	public static function save_baseline( array $data ): bool {
		global $wpdb;
		$designlock_tbl = esc_sql( self::table( 'baselines' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$designlock_existing = $wpdb->get_var(
			$wpdb->prepare( 'SELECT id FROM `' . $designlock_tbl . '` WHERE page_url = %s AND token_key = %s', esc_url_raw( $data['page_url'] ), sanitize_text_field( $data['token_key'] ) )
		);

		if ( $designlock_existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$designlock_result = $wpdb->update(
				self::table( 'baselines' ),
				array( 'token_value' => wp_kses_post( $data['token_value'] ), 'token_source' => sanitize_text_field( $data['token_source'] ?? 'css' ), 'updated_at' => current_time( 'mysql' ) ),
				array( 'id' => (int) $designlock_existing ),
				array( '%s', '%s', '%s' ),
				array( '%d' )
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$designlock_result = $wpdb->insert(
				self::table( 'baselines' ),
				array( 'site_url' => esc_url_raw( get_site_url() ), 'page_url' => esc_url_raw( $data['page_url'] ), 'token_key' => sanitize_text_field( $data['token_key'] ), 'token_value' => wp_kses_post( $data['token_value'] ), 'token_source' => sanitize_text_field( $data['token_source'] ?? 'css' ), 'created_by' => get_current_user_id(), 'created_at' => current_time( 'mysql' ) ),
				array( '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
			);
		}
		return false !== $designlock_result;
	}

	/**
	 * Insert a new alert record.
	 */
	public static function save_alert( array $data ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$designlock_result = $wpdb->insert(
			self::table( 'alerts' ),
			array( 'page_url' => esc_url_raw( $data['page_url'] ), 'alert_type' => sanitize_text_field( $data['alert_type'] ?? 'drift' ), 'severity' => sanitize_text_field( $data['severity'] ?? 'medium' ), 'token_key' => sanitize_text_field( $data['token_key'] ), 'baseline_val' => wp_kses_post( $data['baseline_val'] ?? '' ), 'current_val' => wp_kses_post( $data['current_val'] ?? '' ), 'cause' => sanitize_text_field( $data['cause'] ?? '' ), 'detected_at' => current_time( 'mysql' ) ),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		return false !== $designlock_result;
	}

	/**
	 * Fetch N most recent snapshots.
	 */
	public static function get_recent_snapshots( int $limit = 20 ): array {
		global $wpdb;
		$designlock_tbl = esc_sql( self::table( 'snapshots' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$designlock_results = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM `' . $designlock_tbl . '` ORDER BY scanned_at DESC LIMIT %d', $limit ),
			ARRAY_A
		);
		return $designlock_results ?: array();
	}

	/**
	 * Save a scan snapshot — sanitizes all token values before storage.
	 */
	public static function save_snapshot( array $data ): bool {
		global $wpdb;
		$designlock_raw        = $data['scan_data'] ?? array();
		$designlock_clean_scan = array();
		if ( is_array( $designlock_raw ) ) {
			foreach ( $designlock_raw as $designlock_k => $designlock_v ) {
				$designlock_ck = sanitize_text_field( (string) $designlock_k );
				$designlock_cv = sanitize_text_field( is_string( $designlock_v ) ? $designlock_v : (string) $designlock_v );
				if ( strlen( $designlock_cv ) > 1000 ) {
					$designlock_cv = substr( $designlock_cv, 0, 1000 ) . '[truncated]';
				}
				$designlock_clean_scan[ $designlock_ck ] = $designlock_cv;
			}
		}
		$designlock_json = wp_json_encode( $designlock_clean_scan );
		$designlock_hash = hash( 'sha256', $designlock_json . $data['page_url'] );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$designlock_result = $wpdb->insert(
			self::table( 'snapshots' ),
			array( 'page_url' => esc_url_raw( $data['page_url'] ), 'scan_data' => $designlock_json, 'scan_hash' => $designlock_hash, 'status' => sanitize_text_field( $data['status'] ?? 'clean' ), 'drift_count' => absint( $data['drift_count'] ?? 0 ), 'scanned_at' => current_time( 'mysql' ) ),
			array( '%s', '%s', '%s', '%s', '%d', '%s' )
		);
		return false !== $designlock_result;
	}
}
