<?php
/**
 * DesignLock Alerts
 * Processes scan drift results into user-facing alerts.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class DesignLock_Alerts {

    /**
     * Process scan results and create alerts for drifts.
     */
    public static function process_drifts( string $page_url, array $drifts ): int {
        $count = 0;
        foreach ( $drifts as $drift ) {
            $saved = DesignLock_DB::save_alert([
                'page_url'     => $page_url,
                'alert_type'   => 'drift',
                'severity'     => $drift['severity'],
                'token_key'    => $drift['token_key'],
                'baseline_val' => $drift['baseline_val'] ?? '',
                'current_val'  => $drift['current_val'] ?? '',
                'cause'        => DesignLock_Scanner::guess_cause( $drift['token_key'] ),
            ]);
            if ( $saved ) {
                $count++;
            }
        }
        delete_transient( 'designlock_unread_count' );
        return $count;
    }

    /**
     * Mark alert as read.
     */
    public static function mark_read( int $alert_id ): bool {
        global $wpdb;
        $table  = DesignLock_DB::table('alerts');
        $result = $wpdb->update( $table, [ 'is_read' => 1 ], [ 'id' => $alert_id ], [ '%d' ], [ '%d' ] );
        delete_transient( 'designlock_unread_count' );
        return false !== $result;
    }

    /**
     * Dismiss an alert (mark read + dismissed).
     */
    public static function dismiss( int $alert_id ): bool {
        global $wpdb;
        $table  = DesignLock_DB::table('alerts');
        $result = $wpdb->update(
            $table,
            [ 'is_dismissed' => 1, 'is_read' => 1 ],
            [ 'id' => $alert_id ],
            [ '%d', '%d' ],
            [ '%d' ]
        );
        delete_transient( 'designlock_unread_count' );
        return false !== $result;
    }

    /**
     * Mark all unread alerts as read.
     */
    public static function mark_all_read(): bool {
        global $wpdb;
        $table  = DesignLock_DB::table('alerts');
        $result = $wpdb->update(
            $table,
            [ 'is_read' => 1 ],
            [ 'is_read' => 0, 'is_dismissed' => 0 ],
            [ '%d' ],
            [ '%d', '%d' ]
        );
        delete_transient( 'designlock_unread_count' );
        return false !== $result;
    }

    /**
     * Get cached unread count (5-minute cache).
     */
    public static function get_unread_count(): int {
        $cached = get_transient( 'designlock_unread_count' );
        if ( false !== $cached ) {
            return (int) $cached;
        }
        $count = DesignLock_DB::get_unread_alert_count();
        set_transient( 'designlock_unread_count', $count, 300 );
        return $count;
    }
}
