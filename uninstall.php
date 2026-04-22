<?php
/**
 * DesignLock Uninstall
 * Runs when user clicks "Delete" on the Plugins page.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit( 'Not allowed.' );
}

require_once plugin_dir_path( __FILE__ ) . 'includes/class-designlock-db.php';

// Only delete data if user opted in (prefixed variables — PHPCS requirement)
$designlock_settings  = get_option( 'designlock_settings', array() );
$designlock_keep_data = ! empty( $designlock_settings['keep_data_on_uninstall'] );

if ( ! $designlock_keep_data ) {
	DesignLock_DB::uninstall();
}

// Always remove the cron
$designlock_timestamp = wp_next_scheduled( 'designlock_daily_scan' );
if ( $designlock_timestamp ) {
	wp_unschedule_event( $designlock_timestamp, 'designlock_daily_scan' );
}
