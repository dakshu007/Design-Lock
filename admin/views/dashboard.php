<?php
/**
 * DesignLock – Dashboard View
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
DesignLock_Security::require_capability();

$dl_last_scan   = get_option( 'designlock_last_scan', null );
$dl_scan_status = get_option( 'designlock_scan_status', 'never' );
$dl_last_drifts = (int) get_option( 'designlock_last_scan_drifts', 0 );
$dl_unread      = DesignLock_Alerts::get_unread_count();
$dl_snapshots   = DesignLock_DB::get_recent_snapshots( 5 );
$dl_baselines   = DesignLock_DB::get_baselines( trailingslashit( get_site_url() ) );
$dl_has_base    = ! empty( $dl_baselines );

$dl_health = 100;
if ( $dl_unread > 0 )       $dl_health -= min( $dl_unread * 8, 60 );
if ( $dl_last_drifts > 0 )  $dl_health -= min( $dl_last_drifts * 5, 30 );
$dl_health = max( $dl_health, 0 );

$dl_hlabel = $dl_health >= 80 ? __( 'Excellent', 'designlock' ) : ( $dl_health >= 50 ? __( 'Needs Attention', 'designlock' ) : __( 'Critical', 'designlock' ) );
$dl_hcolor = $dl_health >= 80 ? '#00d4aa' : ( $dl_health >= 50 ? '#f59e0b' : '#ef4444' );
$dl_circ   = (float) ( 2 * M_PI * 52 );
$dl_offset = (float) ( $dl_circ - ( $dl_health / 100 ) * $dl_circ );
?>
<div id="dl-wrap">
<div class="dl-page dl-dashboard-page dl-fade-in">

  <div class="dl-page-header">
    <div class="dl-page-title">
      <div class="dl-page-icon">🔒</div>
      <div>
        <h1><?php esc_html_e( 'DesignLock', 'designlock' ); ?> <span style="color:var(--dl-teal);font-size:13px;font-weight:500;margin-left:6px">v<?php echo esc_html( DESIGNLOCK_VERSION ); ?></span></h1>
        <div class="dl-page-subtitle"><?php echo esc_html( get_bloginfo( 'name' ) ); ?> &bull; <?php esc_html_e( 'Design System Monitor', 'designlock' ); ?></div>
      </div>
    </div>
    <div style="display:flex;gap:10px;align-items:center">
      <?php if ( $dl_last_scan ) : ?>
        <span style="font-size:12px;color:var(--dl-text-3)">
          <?php esc_html_e( 'Last scan:', 'designlock' ); ?>
          <span style="color:var(--dl-text-2)"><?php echo esc_html( human_time_diff( strtotime( $dl_last_scan ), current_time( 'timestamp' ) ) . ' ago' ); ?></span>
        </span>
      <?php endif; ?>
      <button class="dl-scan-btn dl-run-scan-btn">
        <svg class="dl-scan-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
        <?php esc_html_e( 'Scan Now', 'designlock' ); ?>
      </button>
    </div>
  </div>

  <?php if ( ! $dl_has_base ) : ?>
  <div class="dl-welcome-banner">
    <div class="dl-welcome-text">
      <h2>👋 <?php esc_html_e( 'Welcome to DesignLock!', 'designlock' ); ?></h2>
      <p><?php esc_html_e( 'Run your first scan to establish your design baseline. DesignLock will then monitor your site automatically every day.', 'designlock' ); ?></p>
    </div>
    <button class="dl-btn dl-btn-primary dl-btn-lg dl-run-scan-btn"><?php esc_html_e( 'Run First Scan →', 'designlock' ); ?></button>
  </div>
  <?php endif; ?>

  <div class="dl-scan-progress" style="margin-bottom:20px">
    <div class="dl-progress-status" style="font-size:12px;color:var(--dl-text-2);margin-bottom:8px"><?php esc_html_e( 'Initializing scan…', 'designlock' ); ?></div>
    <div class="dl-progress-bar-wrap"><div class="dl-progress-bar" style="width:0%"></div></div>
  </div>

  <div class="dl-stats-grid">

    <div class="dl-stat-card <?php echo $dl_unread > 0 ? 'dl-stat-alert' : 'dl-stat-good'; ?>">
      <div class="dl-stat-icon <?php echo $dl_unread > 0 ? 'red' : 'teal'; ?>"><?php echo $dl_unread > 0 ? '🚨' : '✓'; ?></div>
      <div class="dl-stat-value dl-stat-unread"><?php echo esc_html( (string) $dl_unread ); ?></div>
      <div class="dl-stat-label"><?php esc_html_e( 'Open Alerts', 'designlock' ); ?></div>
      <div class="dl-stat-sub">
        <?php if ( $dl_unread > 0 ) : ?>
          <?php
          /* translators: %d: number of unread design drift alerts */
          echo esc_html( sprintf( _n( '%d unread drift', '%d unread drifts', $dl_unread, 'designlock' ), $dl_unread ) );
          ?>
        <?php else : ?>
          <?php esc_html_e( 'No active alerts — all clean', 'designlock' ); ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="dl-stat-card dl-stat-good">
      <div class="dl-stat-icon teal">📐</div>
      <div class="dl-stat-value"><?php echo esc_html( (string) count( $dl_baselines ) ); ?></div>
      <div class="dl-stat-label"><?php esc_html_e( 'Tokens Tracked', 'designlock' ); ?></div>
      <div class="dl-stat-sub"><?php esc_html_e( 'Design tokens in baseline', 'designlock' ); ?></div>
    </div>

    <div class="dl-stat-card <?php echo $dl_last_drifts > 0 ? 'dl-stat-warning' : 'dl-stat-good'; ?>">
      <div class="dl-stat-icon <?php echo $dl_last_drifts > 0 ? 'amber' : 'teal'; ?>">⚡</div>
      <div class="dl-stat-value dl-stat-last-drifts"><?php echo esc_html( (string) $dl_last_drifts ); ?></div>
      <div class="dl-stat-label"><?php esc_html_e( 'Last Scan Drifts', 'designlock' ); ?></div>
      <div class="dl-stat-sub"><?php echo esc_html( 'never' === $dl_scan_status ? __( 'No scan run yet', 'designlock' ) : __( 'From most recent scan', 'designlock' ) ); ?></div>
    </div>

    <div class="dl-stat-card">
      <div class="dl-stat-icon blue">📄</div>
      <div class="dl-stat-value"><?php echo esc_html( (string) count( DesignLock_Scanner::get_monitored_pages() ) ); ?></div>
      <div class="dl-stat-label"><?php esc_html_e( 'Pages Monitored', 'designlock' ); ?></div>
      <div class="dl-stat-sub"><a href="<?php echo esc_url( admin_url( 'admin.php?page=designlock-settings' ) ); ?>" style="color:var(--dl-teal);text-decoration:none"><?php esc_html_e( '+ Add pages →', 'designlock' ); ?></a></div>
    </div>

  </div>

  <div class="dl-grid-2">
    <div>

      <div class="dl-card dl-section">
        <div class="dl-card-header">
          <span class="dl-card-title"><?php esc_html_e( 'Design Health', 'designlock' ); ?></span>
          <?php if ( $dl_has_base ) : ?>
            <span class="dl-badge <?php echo $dl_health >= 80 ? 'dl-badge-clean' : ( $dl_health >= 50 ? 'dl-badge-high' : 'dl-badge-critical' ); ?>"><?php echo esc_html( $dl_hlabel ); ?></span>
          <?php endif; ?>
        </div>
        <div class="dl-health-circle-wrap">
          <?php if ( $dl_has_base ) : ?>
            <div class="dl-health-circle">
              <svg width="120" height="120" viewBox="0 0 120 120">
                <circle cx="60" cy="60" r="52" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="8"/>
                <circle class="dl-health-ring" cx="60" cy="60" r="52" fill="none"
                  stroke="<?php echo esc_attr( $dl_hcolor ); ?>" stroke-width="8" stroke-linecap="round"
                  stroke-dasharray="<?php echo esc_attr( (string) $dl_circ ); ?>"
                  stroke-dashoffset="<?php echo esc_attr( (string) $dl_offset ); ?>"
                  style="transition:stroke-dashoffset 1.2s cubic-bezier(0.4,0,0.2,1)"/>
              </svg>
              <div class="dl-score-text">
                <span class="dl-score-num"><?php echo esc_html( (string) $dl_health ); ?></span>
                <span class="dl-score-label">/100</span>
              </div>
            </div>
            <div class="dl-health-detail">
              <h3><?php echo esc_html( $dl_hlabel ); ?></h3>
              <p><?php
                if ( 100 === $dl_health ) {
                  esc_html_e( 'Perfect. Your design matches its baseline exactly.', 'designlock' );
                } elseif ( $dl_health >= 80 ) {
                  esc_html_e( 'Minor drift detected. Review alerts when convenient.', 'designlock' );
                } elseif ( $dl_health >= 50 ) {
                  esc_html_e( 'Significant drift. Review and resolve open alerts.', 'designlock' );
                } else {
                  esc_html_e( 'Critical drift. Your design has changed significantly.', 'designlock' );
                }
              ?></p>
              <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=designlock-alerts' ) ); ?>" class="dl-btn dl-btn-secondary dl-btn-sm"><?php esc_html_e( 'View Alerts', 'designlock' ); ?></a>
                <button class="dl-btn dl-btn-primary dl-btn-sm dl-run-scan-btn"><?php esc_html_e( 'Rescan', 'designlock' ); ?></button>
              </div>
            </div>
          <?php else : ?>
            <div class="dl-empty-state" style="padding:24px">
              <div class="dl-empty-icon">🎯</div>
              <div class="dl-empty-title"><?php esc_html_e( 'No baseline yet', 'designlock' ); ?></div>
              <div class="dl-empty-desc"><?php esc_html_e( 'Run a scan to create your design baseline.', 'designlock' ); ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="dl-card">
        <div class="dl-card-header"><span class="dl-card-title"><?php esc_html_e( 'Quick Actions', 'designlock' ); ?></span></div>
        <div class="dl-card-body" style="display:flex;flex-direction:column;gap:10px">
          <button class="dl-btn dl-btn-secondary dl-set-baseline-btn" data-page="<?php echo esc_attr( trailingslashit( get_site_url() ) ); ?>" style="justify-content:flex-start">🎯 <?php esc_html_e( 'Set Homepage Baseline', 'designlock' ); ?></button>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=designlock-baselines' ) ); ?>" class="dl-btn dl-btn-secondary" style="justify-content:flex-start">📐 <?php esc_html_e( 'Manage Baselines', 'designlock' ); ?></a>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=designlock-alerts' ) ); ?>" class="dl-btn dl-btn-secondary" style="justify-content:flex-start">🚨 <?php esc_html_e( 'View All Alerts', 'designlock' ); ?>
            <?php if ( $dl_unread > 0 ) : ?><span class="dl-badge dl-badge-critical" style="margin-left:auto"><?php echo esc_html( (string) $dl_unread ); ?></span><?php endif; ?>
          </a>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=designlock-settings' ) ); ?>" class="dl-btn dl-btn-secondary" style="justify-content:flex-start">⚙️ <?php esc_html_e( 'Settings', 'designlock' ); ?></a>
        </div>
      </div>

    </div>

    <div>

      <div class="dl-card dl-section">
        <div class="dl-card-header"><span class="dl-card-title"><?php esc_html_e( 'Recent Scan History', 'designlock' ); ?></span></div>
        <?php if ( empty( $dl_snapshots ) ) : ?>
          <div class="dl-empty-state">
            <div class="dl-empty-icon">🔍</div>
            <div class="dl-empty-title"><?php esc_html_e( 'No scans yet', 'designlock' ); ?></div>
            <div class="dl-empty-desc"><?php esc_html_e( 'Run your first scan to start tracking design changes.', 'designlock' ); ?></div>
          </div>
        <?php else : ?>
          <div class="dl-card-body" style="padding-top:8px;padding-bottom:8px">
            <div class="dl-timeline">
              <?php foreach ( $dl_snapshots as $dl_snap ) :
                $dl_snap_label = str_replace( get_site_url(), '', $dl_snap['page_url'] ) ?: '/';
                $dl_snap_count = (int) $dl_snap['drift_count'];
              ?>
              <div class="dl-timeline-item">
                <div class="dl-timeline-dot <?php echo esc_attr( $dl_snap['status'] ); ?>"></div>
                <div class="dl-timeline-body">
                  <div class="dl-timeline-title">
                    <?php echo esc_html( $dl_snap_label ); ?>
                    <span class="dl-badge <?php echo 'clean' === $dl_snap['status'] ? 'dl-badge-clean' : ( 'drifted' === $dl_snap['status'] ? 'dl-badge-high' : 'dl-badge-critical' ); ?>" style="margin-left:8px">
                      <?php echo esc_html( ucfirst( $dl_snap['status'] ) ); ?>
                    </span>
                  </div>
                  <div class="dl-timeline-meta">
                    <?php echo esc_html( human_time_diff( strtotime( $dl_snap['scanned_at'] ), current_time( 'timestamp' ) ) . ' ago' ); ?>
                    <?php if ( $dl_snap_count > 0 ) : ?>
                      &bull;
                      <?php
                      /* translators: %d: number of design drifts found in this scan */
                      echo esc_html( sprintf( _n( '%d drift', '%d drifts', $dl_snap_count, 'designlock' ), $dl_snap_count ) );
                      ?>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="dl-card">
        <div class="dl-card-header"><span class="dl-card-title"><?php esc_html_e( 'What We Track', 'designlock' ); ?></span></div>
        <div class="dl-card-body" style="display:flex;flex-direction:column;gap:10px">
          <?php
          $dl_tracks = array(
            array( '🎨', __( 'Color Palette', 'designlock' ),   __( 'Primary, secondary & accent colors from theme.json', 'designlock' ), 'critical' ),
            array( '✏️', __( 'Font Families', 'designlock' ),   __( 'All font families registered in your theme', 'designlock' ),         'high' ),
            array( '📏', __( 'Font Sizes', 'designlock' ),      __( 'Typography scale: xs, sm, md, lg, xl, xxl', 'designlock' ),          'medium' ),
            array( '📐', __( 'Spacing Tokens', 'designlock' ),  __( 'Global spacing values and gap presets', 'designlock' ),              'medium' ),
            array( '🔌', __( 'Plugin Versions', 'designlock' ), __( 'All active plugins — detects what update caused drift', 'designlock' ), 'low' ),
            array( '🌐', __( 'Global Styles', 'designlock' ),   __( 'Block editor global styles and overrides', 'designlock' ),           'high' ),
          );
          foreach ( $dl_tracks as $dl_track ) :
            list( $dl_t_icon, $dl_t_title, $dl_t_desc, $dl_t_sev ) = $dl_track;
          ?>
          <div style="display:flex;gap:12px;align-items:flex-start">
            <span style="font-size:16px;flex-shrink:0;margin-top:1px"><?php echo esc_html( $dl_t_icon ); ?></span>
            <div>
              <div style="font-size:13px;font-weight:600;color:var(--dl-text-1)"><?php echo esc_html( $dl_t_title ); ?></div>
              <div style="font-size:11px;color:var(--dl-text-3)"><?php echo esc_html( $dl_t_desc ); ?></div>
            </div>
            <span class="dl-badge dl-badge-<?php echo esc_attr( $dl_t_sev ); ?>" style="margin-left:auto;flex-shrink:0"><?php echo esc_html( ucfirst( $dl_t_sev ) ); ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

    </div>
  </div>

</div>
</div>
