<?php
/**
 * DesignLock Admin — menus, AJAX handlers, asset loading.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DesignLock_Admin {

	public static function init(): void {
		add_action( 'admin_menu',            array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_bar_menu',        array( __CLASS__, 'admin_bar_badge' ), 100 );
		add_action( 'admin_init',            array( __CLASS__, 'handle_admin_actions' ) );

		$designlock_ajax_hooks = array(
			'designlock_run_scan', 'designlock_set_baseline', 'designlock_dismiss_alert',
			'designlock_mark_all_read', 'designlock_get_alerts', 'designlock_save_settings',
			'designlock_get_dashboard_data', 'designlock_add_lock', 'designlock_remove_lock',
			'designlock_activate_licence', 'designlock_deactivate_licence',
		);
		foreach ( $designlock_ajax_hooks as $designlock_hook ) {
			add_action( 'wp_ajax_' . $designlock_hook, array( __CLASS__, 'handle_ajax' ) );
		}
	}

	public static function register_menu(): void {
		$designlock_unread = DesignLock_Alerts::get_unread_count();
		$designlock_badge  = $designlock_unread > 0
			? ' <span class="awaiting-mod dl-menu-badge">' . esc_html( (string) $designlock_unread ) . '</span>'
			: '';

		add_menu_page(
			esc_html__( 'DesignLock', 'designlock' ),
			esc_html__( 'DesignLock', 'designlock' ) . $designlock_badge,
			DesignLock_Security::REQUIRED_CAP,
			'designlock',
			array( __CLASS__, 'render_dashboard' ),
			'data:image/svg+xml;base64,' . base64_encode( self::get_menu_icon() ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			58
		);
		add_submenu_page( 'designlock', esc_html__( 'Dashboard', 'designlock' ),  esc_html__( 'Dashboard', 'designlock' ),  DesignLock_Security::REQUIRED_CAP, 'designlock',              array( __CLASS__, 'render_dashboard' ) );
		add_submenu_page( 'designlock', esc_html__( 'Alerts', 'designlock' ),     esc_html__( 'Alerts', 'designlock' ) . $designlock_badge, DesignLock_Security::REQUIRED_CAP, 'designlock-alerts',     array( __CLASS__, 'render_alerts' ) );
		add_submenu_page( 'designlock', esc_html__( 'Baselines', 'designlock' ),  esc_html__( 'Baselines', 'designlock' ),  DesignLock_Security::REQUIRED_CAP, 'designlock-baselines',  array( __CLASS__, 'render_baselines' ) );
		add_submenu_page( 'designlock', esc_html__( 'Settings', 'designlock' ),   esc_html__( 'Settings', 'designlock' ),   DesignLock_Security::REQUIRED_CAP, 'designlock-settings',   array( __CLASS__, 'render_settings' ) );
		// Pricing — visible in menu
		$designlock_pricing_label = DesignLock_Licence::is_free()
			? '<span style="color:#2271b1;font-weight:600">\u2728 ' . esc_html__( 'Upgrade', 'designlock' ) . '</span>'
			: esc_html__( 'Licence', 'designlock' );
		add_submenu_page( 'designlock', esc_html__( 'Plans & Pricing', 'designlock' ), $designlock_pricing_label, DesignLock_Security::REQUIRED_CAP, 'designlock-pricing', array( __CLASS__, 'render_pricing' ) );
		// Key Generator — hidden from nav
		add_submenu_page( null, esc_html__( 'Key Generator', 'designlock' ), esc_html__( 'Key Generator', 'designlock' ), DesignLock_Security::REQUIRED_CAP, 'designlock-keygen', array( __CLASS__, 'render_keygen' ) );
	}

	/**
	 * Handle GET-based admin actions (e.g. reset baselines).
	 * Security: page check → capability check → nonce verify → execute.
	 */
	public static function handle_admin_actions(): void {
		$designlock_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'designlock-settings' !== $designlock_page ) {
			return;
		}
		$designlock_action = isset( $_GET['dl_action'] ) ? sanitize_key( wp_unslash( $_GET['dl_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $designlock_action ) ) {
			return;
		}
		if ( ! in_array( $designlock_action, array( 'reset_baselines' ), true ) ) {
			wp_die( esc_html__( 'Unknown action.', 'designlock' ), 400 );
		}
		if ( ! current_user_can( DesignLock_Security::REQUIRED_CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'designlock' ), 403 );
		}
		// Nonce is inside GET for this link-based action — verified here explicitly
		$designlock_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! wp_verify_nonce( $designlock_nonce, 'dl_' . $designlock_action ) ) {
			wp_die( esc_html__( 'Security check failed. Please try again.', 'designlock' ), 403 );
		}
		if ( 'reset_baselines' === $designlock_action ) {
			global $wpdb;
			$designlock_tbl_b = esc_sql( DesignLock_DB::table( 'baselines' ) );
			$designlock_tbl_s = esc_sql( DesignLock_DB::table( 'snapshots' ) );
			$designlock_tbl_a = esc_sql( DesignLock_DB::table( 'alerts' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query( 'TRUNCATE TABLE `' . $designlock_tbl_b . '`' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query( 'TRUNCATE TABLE `' . $designlock_tbl_s . '`' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query( 'TRUNCATE TABLE `' . $designlock_tbl_a . '`' );
			delete_option( 'designlock_last_scan' );
			delete_option( 'designlock_scan_status' );
			delete_option( 'designlock_last_scan_drifts' );
			delete_transient( 'designlock_unread_count' );
			DesignLock_Security::log_event( 'baselines_reset', array( 'user' => get_current_user_id() ) );
			wp_safe_redirect( add_query_arg( array( 'page' => 'designlock-settings', 'dl_notice' => 'reset_done' ), admin_url( 'admin.php' ) ) );
			exit;
		}
	}

	public static function enqueue_assets( string $hook ): void {
		$designlock_pages = array( 'toplevel_page_designlock', 'designlock_page_designlock-alerts', 'designlock_page_designlock-baselines', 'designlock_page_designlock-settings', 'designlock_page_designlock-pricing', 'designlock_page_designlock-keygen' );
		if ( ! in_array( $hook, $designlock_pages, true ) ) {
			return;
		}
		wp_enqueue_style( 'designlock-admin', DESIGNLOCK_PLUGIN_URL . 'admin/css/admin.css', array(), DESIGNLOCK_VERSION );
		wp_enqueue_script( 'designlock-admin', DESIGNLOCK_PLUGIN_URL . 'admin/js/admin.js', array( 'jquery' ), DESIGNLOCK_VERSION, true );
		wp_localize_script( 'designlock-admin', 'DesignLockData', array(
			'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
			'nonce'     => DesignLock_Security::get_ajax_nonce(),
			'siteUrl'   => esc_url( get_site_url() ),
			'pluginUrl' => esc_url( DESIGNLOCK_PLUGIN_URL ),
			'i18n'      => array(
				'scanning'      => esc_html__( 'Scanning your design…', 'designlock' ),
				'scan_complete' => esc_html__( 'Scan complete!', 'designlock' ),
				'scan_error'    => esc_html__( 'Scan failed. Please try again.', 'designlock' ),
				'saving'        => esc_html__( 'Saving…', 'designlock' ),
				'saved'         => esc_html__( 'Saved!', 'designlock' ),
			),
		) );
	}

	public static function admin_bar_badge( \WP_Admin_Bar $wp_admin_bar ): void {
		if ( ! DesignLock_Security::current_user_can() ) {
			return;
		}
		$designlock_unread = DesignLock_Alerts::get_unread_count();
		if ( $designlock_unread < 1 ) {
			return;
		}
		$wp_admin_bar->add_node( array(
			'id'    => 'designlock-bar',
			'title' => '<span class="ab-icon dashicons dashicons-lock"></span> DesignLock <span class="dl-bar-count">' . esc_html( (string) $designlock_unread ) . '</span>',
			'href'  => admin_url( 'admin.php?page=designlock-alerts' ),
			'meta'  => array( 'class' => 'designlock-adminbar' ),
		) );
	}

	/**
	 * Central AJAX dispatcher.
	 * check_ajax_request() verifies nonce + capability + rate limit before any action runs.
	 */
	public static function handle_ajax(): void {
		DesignLock_Security::check_ajax_request();
		// Nonce verified above — downstream $_POST reads are post-verification
		$designlock_action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		switch ( $designlock_action ) {
			case 'designlock_run_scan':
				self::ajax_run_scan();
				break;
			case 'designlock_set_baseline':
				self::ajax_set_baseline();
				break;
			case 'designlock_dismiss_alert':
				self::ajax_dismiss_alert();
				break;
			case 'designlock_mark_all_read':
				DesignLock_Alerts::mark_all_read();
				wp_send_json_success( array( 'message' => __( 'All alerts marked as read.', 'designlock' ) ) );
				break;
			case 'designlock_get_dashboard_data':
				self::ajax_get_dashboard_data();
				break;
			case 'designlock_save_settings':
				self::ajax_save_settings();
				break;
			case 'designlock_add_lock':
				self::ajax_add_lock();
				break;
			case 'designlock_remove_lock':
				self::ajax_remove_lock();
				break;
			case 'designlock_activate_licence':
				self::ajax_activate_licence();
				break;
			case 'designlock_deactivate_licence':
				self::ajax_deactivate_licence();
				break;
			default:
				wp_send_json_error( array( 'message' => __( 'Unknown action.', 'designlock' ) ), 400 );
		}
	}

	private static function ajax_run_scan(): void {
		if ( get_transient( 'designlock_scan_running' ) ) {
			wp_send_json_error( array( 'message' => __( 'A scan is already running. Please wait.', 'designlock' ) ) );
		}
		DesignLock_Cron::run_daily_scan();
		$designlock_drifts = (int) get_option( 'designlock_last_scan_drifts', 0 );
		if ( $designlock_drifts > 0 ) {
			/* translators: %d: number of design drifts found in this scan */
			$designlock_msg = sprintf( _n( 'Scan complete. %d drift detected.', 'Scan complete. %d drifts detected.', $designlock_drifts, 'designlock' ), $designlock_drifts );
		} else {
			$designlock_msg = __( 'Scan complete. Your design is clean!', 'designlock' );
		}
		wp_send_json_success( array(
			'message'      => $designlock_msg,
			'drift_count'  => $designlock_drifts,
			'status'       => get_option( 'designlock_scan_status', 'unknown' ),
			'last_scan'    => get_option( 'designlock_last_scan', '' ),
			'unread_count' => DesignLock_Alerts::get_unread_count(),
		) );
	}

	private static function ajax_set_baseline(): void {
		// Nonce verified in handle_ajax → check_ajax_request()
		$designlock_raw_url  = isset( $_POST['page_url'] ) ? sanitize_text_field( wp_unslash( $_POST['page_url'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$designlock_page_url = DesignLock_Security::sanitize_url( $designlock_raw_url );
		if ( empty( $designlock_page_url ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid page URL.', 'designlock' ) ) );
		}
		$designlock_tokens = DesignLock_Scanner::scan_page( $designlock_page_url );
		if ( isset( $designlock_tokens['error'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not scan page.', 'designlock' ) ) );
		}
		$designlock_saved = 0;
		foreach ( $designlock_tokens as $designlock_tk => $designlock_tv ) {
			if ( DesignLock_DB::save_baseline( array( 'page_url' => $designlock_page_url, 'token_key' => $designlock_tk, 'token_value' => $designlock_tv, 'token_source' => 'manual' ) ) ) {
				++$designlock_saved;
			}
		}
		DesignLock_Security::log_event( 'baseline_set', array( 'page' => $designlock_page_url, 'tokens' => $designlock_saved ) );
		/* translators: %d: number of design tokens saved to baseline */
		/* translators: %d: number of design tokens saved to the baseline */
		wp_send_json_success( array( 'message' => sprintf( __( 'Baseline saved! %d design tokens locked.', 'designlock' ), $designlock_saved ), 'token_count' => $designlock_saved ) );
	}

	private static function ajax_dismiss_alert(): void {
		// Nonce verified in handle_ajax → check_ajax_request()
		$designlock_alert_id = isset( $_POST['alert_id'] ) ? absint( wp_unslash( $_POST['alert_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! $designlock_alert_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid alert ID.', 'designlock' ) ) );
		}
		DesignLock_Alerts::dismiss( $designlock_alert_id );
		wp_send_json_success( array( 'unread_count' => DesignLock_Alerts::get_unread_count() ) );
	}

	private static function ajax_get_dashboard_data(): void {
		wp_send_json_success( array(
			'unread_count'     => DesignLock_Alerts::get_unread_count(),
			'last_scan'        => get_option( 'designlock_last_scan', null ),
			'scan_status'      => get_option( 'designlock_scan_status', 'never' ),
			'last_scan_drifts' => (int) get_option( 'designlock_last_scan_drifts', 0 ),
			'recent_snapshots' => DesignLock_DB::get_recent_snapshots( 5 ),
		) );
	}

	private static function ajax_save_settings(): void {
		// Nonce verified in handle_ajax → check_ajax_request()
		$designlock_clean = DesignLock_Security::sanitize_post_array( array(
			'email_alerts'   => 'bool',
			'alert_email'    => 'email',
			'scan_frequency' => 'text',
		) );
		$designlock_allowed_freqs = array( 'hourly', 'twicedaily', 'daily', 'weekly' );
		if ( ! in_array( $designlock_clean['scan_frequency'] ?? '', $designlock_allowed_freqs, true ) ) {
			$designlock_clean['scan_frequency'] = 'daily';
		}
		$designlock_pages    = array();
		$designlock_site_url = trailingslashit( get_site_url() );
		if ( isset( $_POST['monitored_pages'] ) && is_array( $_POST['monitored_pages'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			foreach ( array_slice( wp_unslash( $_POST['monitored_pages'] ), 0, 20 ) as $designlock_raw_url ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$designlock_url = esc_url_raw( sanitize_text_field( $designlock_raw_url ) );
				if ( empty( $designlock_url ) ) {
					continue;
				}
				if ( strpos( $designlock_url, $designlock_site_url ) !== 0 && $designlock_url !== rtrim( $designlock_site_url, '/' ) ) {
					continue;
				}
				$designlock_pages[] = $designlock_url;
			}
		}
		$designlock_clean['monitored_pages'] = $designlock_pages;
		update_option( 'designlock_settings', $designlock_clean );
		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'designlock' ) ) );
	}

	private static function ajax_add_lock(): void {
		$designlock_data = DesignLock_Security::sanitize_post_array( array( 'scope' => 'text', 'page_url' => 'url', 'css_selector' => 'text', 'token_key' => 'text', 'reason' => 'text' ) );
		if ( empty( $designlock_data['token_key'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Token key is required.', 'designlock' ) ) );
		}
		DesignLock_Locker::add_lock( $designlock_data )
			? wp_send_json_success( array( 'message' => __( 'Lock added.', 'designlock' ) ) )
			: wp_send_json_error( array( 'message' => __( 'Could not add lock.', 'designlock' ) ) );
	}

	private static function ajax_remove_lock(): void {
		// Nonce verified in handle_ajax → check_ajax_request()
		$designlock_lock_id = isset( $_POST['lock_id'] ) ? absint( wp_unslash( $_POST['lock_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! $designlock_lock_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid lock ID.', 'designlock' ) ) );
		}
		DesignLock_Locker::remove_lock( $designlock_lock_id );
		wp_send_json_success( array( 'message' => __( 'Lock removed.', 'designlock' ) ) );
	}

	public static function render_dashboard(): void {
		DesignLock_Security::require_capability();
		include DESIGNLOCK_PLUGIN_DIR . 'admin/views/dashboard.php';
	}
	public static function render_alerts(): void {
		DesignLock_Security::require_capability();
		include DESIGNLOCK_PLUGIN_DIR . 'admin/views/alerts.php';
	}
	public static function render_baselines(): void {
		DesignLock_Security::require_capability();
		include DESIGNLOCK_PLUGIN_DIR . 'admin/views/baselines.php';
	}
	public static function render_settings(): void {
		DesignLock_Security::require_capability();
		include DESIGNLOCK_PLUGIN_DIR . 'admin/views/settings.php';
	}
	public static function render_pricing(): void {
		DesignLock_Security::require_capability();
		include DESIGNLOCK_PLUGIN_DIR . 'admin/views/pricing.php';
	}
	public static function render_keygen(): void {
		DesignLock_Security::require_capability();
		include DESIGNLOCK_PLUGIN_DIR . 'admin/views/keygen.php';
	}

	private static function ajax_activate_licence(): void {
		// Nonce verified in handle_ajax -> check_ajax_request()
		$designlock_raw_key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$designlock_result  = DesignLock_Licence::activate( $designlock_raw_key );
		if ( $designlock_result['success'] ) {
			wp_send_json_success( $designlock_result );
		} else {
			wp_send_json_error( $designlock_result );
		}
	}

	private static function ajax_deactivate_licence(): void {
		DesignLock_Licence::deactivate();
		wp_send_json_success( array( 'message' => __( 'Licence deactivated.', 'designlock' ) ) );
	}

	private static function get_menu_icon(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none"><rect x="4" y="9" width="12" height="9" rx="2" fill="currentColor" opacity="0.9"/><path d="M7 9V6a3 3 0 016 0v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="10" cy="13.5" r="1.5" fill="white"/></svg>';
	}
}
