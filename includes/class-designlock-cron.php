<?php
/**
 * DesignLock Cron
 * Manages scheduled daily design scans via WordPress cron.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class DesignLock_Cron {

    const HOOK = 'designlock_daily_scan';

    /**
     * Register the cron action callback.
     * Called on plugins_loaded — always registers the hook so WP cron can fire it.
     */
    public static function init(): void {
        add_action( self::HOOK, [ __CLASS__, 'run_daily_scan' ] );
    }

    /**
     * Schedule the daily scan event. Called on plugin activation.
     */
    public static function schedule(): void {
        if ( ! wp_next_scheduled( self::HOOK ) ) {
            wp_schedule_event( time(), 'daily', self::HOOK );
        }
    }

    /**
     * Clean up the scheduled event on plugin deactivation.
     */
    public static function deactivate(): void {
        $timestamp = wp_next_scheduled( self::HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, self::HOOK );
        }
    }

    /**
     * The actual scan job — runs daily or when triggered manually.
     * Protected against concurrent runs with a transient lock.
     */
    public static function run_daily_scan(): void {
        // Prevent overlap if a scan is already running
        if ( get_transient( 'designlock_scan_running' ) ) {
            return;
        }
        set_transient( 'designlock_scan_running', true, 5 * MINUTE_IN_SECONDS );

        update_option( 'designlock_scan_status', 'running' );
        update_option( 'designlock_last_scan', current_time( 'mysql' ) );

        $pages        = DesignLock_Scanner::get_monitored_pages();
        $total_drifts = 0;

        foreach ( $pages as $page_url ) {
            try {
                $current_tokens = DesignLock_Scanner::scan_page( $page_url );

                // Skip pages that returned an error
                if ( isset( $current_tokens['error'] ) ) {
                    DesignLock_DB::save_snapshot([
                        'page_url'    => $page_url,
                        'scan_data'   => $current_tokens,
                        'status'      => 'error',
                        'drift_count' => 0,
                    ]);
                    continue;
                }

                $baselines = DesignLock_DB::get_baselines( $page_url );

                if ( empty( $baselines ) ) {
                    // No baseline yet — save current state as the baseline
                    foreach ( $current_tokens as $key => $value ) {
                        DesignLock_DB::save_baseline([
                            'page_url'     => $page_url,
                            'token_key'    => $key,
                            'token_value'  => $value,
                            'token_source' => 'auto_scan',
                        ]);
                    }
                    $status      = 'clean';
                    $drift_count = 0;
                } else {
                    $drifts      = DesignLock_Scanner::compare_to_baseline( $current_tokens, $baselines );
                    $drift_count = count( $drifts );
                    $new_alerts  = DesignLock_Alerts::process_drifts( $page_url, $drifts );
                    $total_drifts += $new_alerts;
                    $status       = $drift_count > 0 ? 'drifted' : 'clean';
                }

                DesignLock_DB::save_snapshot([
                    'page_url'    => $page_url,
                    'scan_data'   => $current_tokens,
                    'status'      => $status,
                    'drift_count' => $drift_count,
                ]);

            } catch ( Exception $e ) {
                // Log error but never crash the cron job
                if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log( '[DesignLock Cron] Error scanning ' . $page_url . ': ' . $e->getMessage() );
                }
                DesignLock_DB::save_snapshot([
                    'page_url'    => $page_url,
                    'scan_data'   => [ 'error' => $e->getMessage() ],
                    'status'      => 'error',
                    'drift_count' => 0,
                ]);
            }
        }

        update_option( 'designlock_scan_status', 'complete' );
        update_option( 'designlock_last_scan_drifts', $total_drifts );
        delete_transient( 'designlock_scan_running' );
    }
}
