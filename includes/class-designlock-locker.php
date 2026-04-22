<?php
/**
 * DesignLock Locker — Client Lock Mode
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DesignLock_Locker {

	public static function get_locks(): array {
		global $wpdb;
		$designlock_tbl = esc_sql( DesignLock_DB::table( 'locks' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$designlock_results = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM `' . $designlock_tbl . '` WHERE is_active = %d ORDER BY locked_at DESC', 1 ),
			ARRAY_A
		);
		return $designlock_results ?: array();
	}

	public static function add_lock( array $data ): bool {
		global $wpdb;
		$designlock_scopes = array( 'global', 'page', 'element' );
		$designlock_scope  = in_array( $data['scope'] ?? 'global', $designlock_scopes, true ) ? $data['scope'] : 'global';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		return false !== $wpdb->insert(
			DesignLock_DB::table( 'locks' ),
			array(
				'lock_scope'   => $designlock_scope,
				'page_url'     => esc_url_raw( $data['page_url'] ?? '' ),
				'css_selector' => sanitize_text_field( $data['css_selector'] ?? '' ),
				'token_key'    => sanitize_text_field( $data['token_key'] ),
				'lock_reason'  => sanitize_text_field( $data['reason'] ?? '' ),
				'locked_by'    => get_current_user_id(),
				'locked_at'    => current_time( 'mysql' ),
				'is_active'    => 1,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d' )
		);
	}

	public static function remove_lock( int $lock_id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		return false !== $wpdb->update(
			DesignLock_DB::table( 'locks' ),
			array( 'is_active' => 0 ),
			array( 'id' => $lock_id ),
			array( '%d' ),
			array( '%d' )
		);
	}

	public static function is_locked( string $token_key ): bool {
		global $wpdb;
		$designlock_tbl = esc_sql( DesignLock_DB::table( 'locks' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$designlock_count = $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(*) FROM `' . $designlock_tbl . '` WHERE token_key = %s AND is_active = %d', $token_key, 1 )
		);
		return (int) $designlock_count > 0;
	}
}
