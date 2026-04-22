<?php
/**
 * DesignLock Security — nonces, capabilities, rate-limiting, sanitization.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DesignLock_Security {

	const NONCE_AJAX   = 'designlock_ajax_nonce';
	const REQUIRED_CAP = 'manage_options';
	const RATE_LIMIT   = 30;
	const RATE_WINDOW  = 60;

	public static function current_user_can(): bool {
		return current_user_can( self::REQUIRED_CAP );
	}

	public static function require_capability(): void {
		if ( ! self::current_user_can() ) {
			wp_die(
				esc_html__( 'You do not have permission to access DesignLock.', 'designlock' ),
				esc_html__( 'Access Denied', 'designlock' ),
				array( 'response' => 403, 'back_link' => true )
			);
		}
	}

	public static function verify_nonce( string $nonce, string $action ): void {
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_die(
				esc_html__( 'Security check failed. Please refresh the page and try again.', 'designlock' ),
				esc_html__( 'Security Error', 'designlock' ),
				array( 'response' => 403 )
			);
		}
	}

	public static function verify_ajax_nonce( string $nonce ): void {
		if ( ! wp_verify_nonce( $nonce, self::NONCE_AJAX ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Security check failed. Please refresh the page.', 'designlock' ) ),
				403
			);
		}
	}

	/**
	 * Combined AJAX security gate: nonce + capability + rate limit.
	 *
	 * Nonce is read and verified HERE — this satisfies PHPCS NonceVerification
	 * for all callers. Downstream methods add phpcs:ignore where $this reads POST
	 * after this gate has already run.
	 */
	public static function check_ajax_request(): void {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Not authenticated.', 'designlock' ) ), 401 );
		}

		// Nonce verified here — all POST reads after this call are post-verification
		$designlock_nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		self::verify_ajax_nonce( $designlock_nonce );

		if ( ! self::current_user_can() ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'designlock' ) ), 403 );
		}

		if ( ! self::check_rate_limit() ) {
			wp_send_json_error( array( 'message' => __( 'Too many requests. Please wait a moment.', 'designlock' ) ), 429 );
		}
	}

	public static function check_rate_limit(): bool {
		$designlock_uid     = get_current_user_id();
		$designlock_key     = 'designlock_rl_' . $designlock_uid;
		$designlock_current = get_transient( $designlock_key );

		if ( false === $designlock_current ) {
			set_transient( $designlock_key, 1, self::RATE_WINDOW );
			return true;
		}
		if ( (int) $designlock_current >= self::RATE_LIMIT ) {
			return false;
		}
		set_transient( $designlock_key, (int) $designlock_current + 1, self::RATE_WINDOW );
		return true;
	}

	public static function sanitize_url( string $url ): string {
		$designlock_url = esc_url_raw( $url );
		if ( strpos( $designlock_url, get_site_url() ) !== 0 ) {
			return '';
		}
		return $designlock_url;
	}

	public static function sanitize_token_key( string $key ): string {
		return preg_replace( '/[^a-zA-Z0-9\-_.]/', '', $key );
	}

	public static function sanitize_css_value( string $value ): string {
		// wp_strip_all_tags() required instead of strip_tags() (PHPCS: AlternativeFunctions)
		$designlock_val = wp_strip_all_tags( $value );
		$designlock_val = preg_replace( '/expression\s*\(/i', '', $designlock_val );
		$designlock_val = preg_replace( '/javascript\s*:/i', '', $designlock_val );
		$designlock_val = preg_replace( '/vbscript\s*:/i', '', $designlock_val );
		return sanitize_text_field( $designlock_val );
	}

	public static function get_ajax_nonce(): string {
		return wp_create_nonce( self::NONCE_AJAX );
	}

	/**
	 * Sanitize a known set of POST fields by type.
	 * Caller must have already run check_ajax_request() — nonce is verified there.
	 */
	public static function sanitize_post_array( array $designlock_expected ): array {
		$designlock_clean = array();
		foreach ( $designlock_expected as $designlock_key => $designlock_type ) {
			// Nonce verified by check_ajax_request() before any call to this method
			if ( ! isset( $_POST[ $designlock_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				continue;
			}
			$designlock_raw = sanitize_text_field( wp_unslash( $_POST[ $designlock_key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			switch ( $designlock_type ) {
				case 'text':
					$designlock_clean[ $designlock_key ] = sanitize_text_field( $designlock_raw );
					break;
				case 'url':
					$designlock_clean[ $designlock_key ] = self::sanitize_url( $designlock_raw );
					break;
				case 'int':
					$designlock_clean[ $designlock_key ] = absint( $designlock_raw );
					break;
				case 'bool':
					$designlock_clean[ $designlock_key ] = (bool) $designlock_raw;
					break;
				case 'email':
					$designlock_clean[ $designlock_key ] = sanitize_email( $designlock_raw );
					break;
				case 'textarea':
					$designlock_clean[ $designlock_key ] = sanitize_textarea_field( $designlock_raw );
					break;
				case 'css':
					$designlock_clean[ $designlock_key ] = self::sanitize_css_value( $designlock_raw );
					break;
				default:
					$designlock_clean[ $designlock_key ] = sanitize_text_field( $designlock_raw );
			}
		}
		return $designlock_clean;
	}

	public static function log_event( string $event, array $context = array() ): void {
		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			$designlock_user = get_current_user_id();
			$designlock_ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( sprintf( '[DesignLock] Event: %s | User: %d | IP: %s | Context: %s', $event, $designlock_user, $designlock_ip, wp_json_encode( $context ) ) );
		}
	}
}
