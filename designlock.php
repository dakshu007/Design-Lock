<?php
/**
 * Plugin Name:       DesignLock
 * Plugin URI:        https://designlock.io
 * Description:       Freeze your WordPress design system. Get alerted the moment a plugin update, theme change, or client edit breaks your brand. Build it once. Keep it perfect.
 * Version:           1.0.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Dakshesh
 * Author URI:        https://designlock.io
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       designlock
 * Domain Path:       /languages
 */

// SECURITY: Prevent direct file access
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'Direct access forbidden.' );
}

// CONSTANTS
define( 'DESIGNLOCK_VERSION',     '1.0.0' );
define( 'DESIGNLOCK_PLUGIN_FILE', __FILE__ );
define( 'DESIGNLOCK_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'DESIGNLOCK_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'DESIGNLOCK_DB_VERSION',  '1.0' );
define( 'DESIGNLOCK_MIN_PHP',     '7.4' );
define( 'DESIGNLOCK_MIN_WP',      '5.9' );

// VERSION GATE
function designlock_check_requirements() {
	$designlock_errors = array();

	if ( version_compare( PHP_VERSION, DESIGNLOCK_MIN_PHP, '<' ) ) {
		$designlock_errors[] = sprintf(
			/* translators: 1: required PHP version, 2: current PHP version */
			esc_html__( 'DesignLock requires PHP %1$s or higher. Your server is running PHP %2$s.', 'designlock' ),
			DESIGNLOCK_MIN_PHP,
			PHP_VERSION
		);
	}

	global $wp_version;
	if ( version_compare( $wp_version, DESIGNLOCK_MIN_WP, '<' ) ) {
		$designlock_errors[] = sprintf(
			/* translators: 1: required WP version, 2: current WP version */
			esc_html__( 'DesignLock requires WordPress %1$s or higher. You are running %2$s.', 'designlock' ),
			DESIGNLOCK_MIN_WP,
			$wp_version
		);
	}

	return $designlock_errors;
}

add_action(
	'admin_notices',
	function () {
		$designlock_req_errors = designlock_check_requirements();
		foreach ( $designlock_req_errors as $designlock_req_error ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $designlock_req_error ) . '</p></div>';
		}
	}
);

if ( ! empty( designlock_check_requirements() ) ) {
	return;
}

// AUTOLOAD CORE FILES — prefixed variable to avoid global namespace pollution
$designlock_required_files = array(
	'includes/class-designlock-security.php',
	'includes/class-designlock-db.php',
	'includes/class-designlock-licence.php',
	'includes/class-designlock-scanner.php',
	'includes/class-designlock-locker.php',
	'includes/class-designlock-alerts.php',
	'includes/class-designlock-cron.php',
	'admin/class-designlock-admin.php',
);

foreach ( $designlock_required_files as $designlock_file ) {
	$designlock_path = DESIGNLOCK_PLUGIN_DIR . $designlock_file;
	if ( file_exists( $designlock_path ) ) {
		require_once $designlock_path;
	}
}

// ACTIVATION / DEACTIVATION HOOKS
register_activation_hook(
	__FILE__,
	function () {
		DesignLock_DB::install();
		DesignLock_Cron::schedule();
	}
);
register_deactivation_hook( __FILE__, array( 'DesignLock_Cron', 'deactivate' ) );

// BOOTSTRAP — translations auto-loaded by WordPress since 4.6 (no manual call needed)
add_action(
	'plugins_loaded',
	function () {
		if ( is_admin() ) {
			DesignLock_Admin::init();
		}
		DesignLock_Cron::init();
	}
);
