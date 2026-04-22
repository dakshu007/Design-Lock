<?php
/**
 * DesignLock – Settings View
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
DesignLock_Security::require_capability();

$dl_settings = get_option( 'designlock_settings', array() );
$dl_email    = $dl_settings['alert_email']    ?? get_option( 'admin_email' );
$dl_email_on = ! empty( $dl_settings['email_alerts'] );
$dl_freq     = $dl_settings['scan_frequency'] ?? 'daily';
$dl_m_pages  = $dl_settings['monitored_pages'] ?? array();

// wp_parse_url() required instead of parse_url() (PHPCS: AlternativeFunctions)
$dl_host = wp_parse_url( get_site_url(), PHP_URL_HOST );
?>
<div id="dl-wrap">
<div class="dl-page dl-fade-in">

  <div class="dl-page-header">
    <div class="dl-page-title">
      <div class="dl-page-icon">⚙️</div>
      <div>
        <h1><?php esc_html_e( 'Settings', 'designlock' ); ?></h1>
        <div class="dl-page-subtitle"><?php esc_html_e( 'Configure scanning, alerts and monitoring preferences.', 'designlock' ); ?></div>
      </div>
    </div>
  </div>

  <div class="dl-grid-2">
    <div>
      <form id="dl-settings-form">

        <!-- Scanning -->
        <div class="dl-card dl-section">
          <div class="dl-card-header">
            <span class="dl-card-title">🔍 <?php esc_html_e( 'Scanning', 'designlock' ); ?></span>
          </div>
          <div class="dl-card-body">
            <div class="dl-field">
              <label class="dl-label" for="scan_frequency"><?php esc_html_e( 'Scan Frequency', 'designlock' ); ?></label>
              <select name="scan_frequency" id="scan_frequency" class="dl-select">
                <option value="hourly"     <?php selected( $dl_freq, 'hourly' ); ?>><?php esc_html_e( 'Hourly', 'designlock' ); ?></option>
                <option value="twicedaily" <?php selected( $dl_freq, 'twicedaily' ); ?>><?php esc_html_e( 'Twice Daily', 'designlock' ); ?></option>
                <option value="daily"      <?php selected( $dl_freq, 'daily' ); ?>><?php esc_html_e( 'Daily (Recommended)', 'designlock' ); ?></option>
                <option value="weekly"     <?php selected( $dl_freq, 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'designlock' ); ?></option>
              </select>
            </div>

            <div class="dl-field">
              <label class="dl-label"><?php esc_html_e( 'Additional Pages to Monitor', 'designlock' ); ?></label>
              <div class="dl-pages-list" style="display:flex;flex-direction:column;gap:8px">
                <?php foreach ( $dl_m_pages as $dl_page_url ) : ?>
                  <div class="dl-flex dl-items-center dl-gap-8">
                    <input type="url" class="dl-input dl-page-input"
                           value="<?php echo esc_attr( $dl_page_url ); ?>"
                           placeholder="https://<?php echo esc_attr( $dl_host ); ?>/page">
                    <button type="button" class="dl-btn dl-btn-danger dl-btn-sm dl-remove-page">✕</button>
                  </div>
                <?php endforeach; ?>
                <?php if ( empty( $dl_m_pages ) ) : ?>
                  <div class="dl-flex dl-items-center dl-gap-8">
                    <input type="url" class="dl-input dl-page-input"
                           placeholder="https://<?php echo esc_attr( $dl_host ); ?>/about">
                    <button type="button" class="dl-btn dl-btn-danger dl-btn-sm dl-remove-page">✕</button>
                  </div>
                <?php endif; ?>
              </div>
              <button type="button" class="dl-btn dl-btn-secondary dl-btn-sm dl-add-page" style="margin-top:8px">
                + <?php esc_html_e( 'Add Page', 'designlock' ); ?>
              </button>
              <p style="font-size:11px;color:var(--dl-text-3);margin:8px 0 0">
                <?php esc_html_e( 'Homepage and all published pages are monitored by default.', 'designlock' ); ?>
              </p>
            </div>
          </div>
        </div>

        <!-- Notifications -->
        <div class="dl-card dl-section">
          <div class="dl-card-header">
            <span class="dl-card-title">🔔 <?php esc_html_e( 'Notifications', 'designlock' ); ?></span>
          </div>
          <div class="dl-card-body">
            <div class="dl-field">
              <label class="dl-toggle">
                <input type="checkbox" name="email_alerts" value="1" <?php checked( $dl_email_on ); ?>>
                <span class="dl-toggle-track"></span>
                <span class="dl-toggle-label"><?php esc_html_e( 'Email alerts when drift is detected', 'designlock' ); ?></span>
              </label>
            </div>
            <div class="dl-field">
              <label class="dl-label" for="alert_email"><?php esc_html_e( 'Alert Email Address', 'designlock' ); ?></label>
              <input type="email" name="alert_email" id="alert_email" class="dl-input"
                     value="<?php echo esc_attr( $dl_email ); ?>"
                     placeholder="admin@yoursite.com">
            </div>
          </div>
        </div>

        <button type="submit" class="dl-btn dl-btn-primary dl-btn-lg">
          💾 <?php esc_html_e( 'Save Settings', 'designlock' ); ?>
        </button>

      </form>
    </div>

    <!-- Right: System info + Danger Zone -->
    <div>
      <div class="dl-card dl-section">
        <div class="dl-card-header">
          <span class="dl-card-title"><?php esc_html_e( 'System Info', 'designlock' ); ?></span>
        </div>
        <div class="dl-card-body">
          <?php
          global $wp_version;
          $dl_theme     = wp_get_theme();
          $dl_next_scan = wp_next_scheduled( DesignLock_Cron::HOOK );
          $dl_info      = array(
            __( 'DesignLock Version', 'designlock' ) => DESIGNLOCK_VERSION,
            __( 'WordPress Version', 'designlock' )  => $wp_version,
            __( 'PHP Version', 'designlock' )        => PHP_VERSION,
            /* translators: %1$s: theme name, %2$s: theme version number */
            __( 'Active Theme', 'designlock' )       => sprintf( '%1$s %2$s', $dl_theme->get( 'Name' ), $dl_theme->get( 'Version' ) ),
            __( 'theme.json Support', 'designlock' ) => class_exists( 'WP_Theme_JSON_Resolver' ) ? '✓ Yes' : '✗ No',
            __( 'Next Scheduled Scan', 'designlock' ) => $dl_next_scan
              ? date_i18n( get_option( 'time_format' ) . ' ' . get_option( 'date_format' ), $dl_next_scan )
              : esc_html__( 'Not scheduled', 'designlock' ),
            __( 'DB Version', 'designlock' )         => get_option( 'designlock_db_version', '—' ),
          );
          foreach ( $dl_info as $dl_label => $dl_value ) :
          ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--dl-border)">
            <span style="font-size:12px;color:var(--dl-text-2)"><?php echo esc_html( $dl_label ); ?></span>
            <span style="font-family:var(--dl-mono);font-size:12px;color:var(--dl-teal)"><?php echo esc_html( $dl_value ); ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Danger Zone -->
      <div class="dl-card" style="border-color:rgba(239,68,68,0.2)">
        <div class="dl-card-header" style="background:rgba(239,68,68,0.05)">
          <span class="dl-card-title" style="color:var(--dl-red)">⚠️ <?php esc_html_e( 'Danger Zone', 'designlock' ); ?></span>
        </div>
        <div class="dl-card-body">
          <?php
          // Sanitize GET param before use — nonce check happens in handle_admin_actions()
          $dl_notice = isset( $_GET['dl_notice'] ) ? sanitize_key( wp_unslash( $_GET['dl_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
          if ( 'reset_done' === $dl_notice ) :
          ?>
            <div style="background:var(--dl-teal-dim);border:1px solid rgba(0,212,170,0.2);border-radius:var(--dl-radius-sm);padding:10px 14px;margin-bottom:14px;font-size:13px;color:var(--dl-teal)">
              ✓ <?php esc_html_e( 'All baselines and scan history have been reset.', 'designlock' ); ?>
            </div>
          <?php endif; ?>
          <p style="font-size:13px;color:var(--dl-text-2);margin:0 0 12px">
            <?php esc_html_e( 'Reset all baselines, alerts, and scan history. This cannot be undone.', 'designlock' ); ?>
          </p>
          <?php
          $dl_reset_url = wp_nonce_url(
            add_query_arg( array( 'page' => 'designlock-settings', 'dl_action' => 'reset_baselines' ), admin_url( 'admin.php' ) ),
            'dl_reset_baselines'
          );
          ?>
          <a href="<?php echo esc_url( $dl_reset_url ); ?>"
             class="dl-btn dl-btn-danger dl-btn-sm"
             onclick="return confirm( '<?php esc_attr_e( 'Reset ALL baselines, alerts and scan history? This cannot be undone.', 'designlock' ); ?>' )">
            <?php esc_html_e( 'Reset All Data', 'designlock' ); ?>
          </a>
        </div>
      </div>
    </div>
  </div>

</div>
</div>
