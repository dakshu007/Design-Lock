<?php
/**
 * DesignLock – Alerts View
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
DesignLock_Security::require_capability();

$dl_alerts = DesignLock_DB::get_alerts( array( 'limit' => 50, 'is_dismissed' => 0 ) );
$dl_unread = DesignLock_Alerts::get_unread_count();
$dl_count  = count( $dl_alerts );
?>
<div id="dl-wrap">
<div class="dl-page dl-fade-in">

  <div class="dl-page-header">
    <div class="dl-page-title">
      <div class="dl-page-icon">🚨</div>
      <div>
        <h1><?php esc_html_e( 'Design Alerts', 'designlock' ); ?></h1>
        <div class="dl-page-subtitle">
          <?php
          /* translators: %d: number of active alerts */
          echo esc_html( sprintf( _n( '%d active alert', '%d active alerts', $dl_count, 'designlock' ), $dl_count ) );
          ?>
        </div>
      </div>
    </div>
    <?php if ( ! empty( $dl_alerts ) ) : ?>
    <div style="display:flex;gap:8px">
      <button class="dl-btn dl-btn-secondary dl-mark-all-read"><?php esc_html_e( 'Mark All Read', 'designlock' ); ?></button>
      <button class="dl-btn dl-btn-primary dl-run-scan-btn"><?php esc_html_e( 'Rescan', 'designlock' ); ?></button>
    </div>
    <?php endif; ?>
  </div>

  <?php if ( empty( $dl_alerts ) ) : ?>
    <div class="dl-card">
      <div class="dl-empty-state">
        <div class="dl-empty-icon">🎉</div>
        <div class="dl-empty-title"><?php esc_html_e( 'No alerts right now!', 'designlock' ); ?></div>
        <div class="dl-empty-desc"><?php esc_html_e( 'Your design is clean and matching its baseline.', 'designlock' ); ?></div>
        <button class="dl-btn dl-btn-primary dl-run-scan-btn" style="margin-top:8px"><?php esc_html_e( 'Run a Scan', 'designlock' ); ?></button>
      </div>
    </div>
  <?php else : ?>
    <div class="dl-card">
      <div class="dl-alert-list">
        <?php foreach ( $dl_alerts as $dl_alert ) :
          $dl_page_label = str_replace( get_site_url(), '', $dl_alert['page_url'] ) ?: '/';
          $dl_is_unread  = ! (bool) $dl_alert['is_read'];
        ?>
        <div class="dl-alert-item <?php echo $dl_is_unread ? 'unread' : ''; ?>"
             data-alert-id="<?php echo esc_attr( $dl_alert['id'] ); ?>">

          <div class="dl-alert-severity <?php echo esc_attr( $dl_alert['severity'] ); ?>"></div>

          <div class="dl-alert-body">
            <div class="dl-alert-title">
              <?php if ( ! $dl_is_unread ) : ?>
                <span class="dl-badge dl-badge-low" style="margin-right:6px"><?php esc_html_e( 'Read', 'designlock' ); ?></span>
              <?php endif; ?>
              <?php echo esc_html( ucfirst( str_replace( array( '_', '/' ), array( ' ', ': ' ), $dl_alert['token_key'] ) ) ); ?>
              <span class="dl-badge dl-badge-<?php echo esc_attr( $dl_alert['severity'] ); ?>" style="margin-left:8px">
                <?php echo esc_html( ucfirst( $dl_alert['severity'] ) ); ?>
              </span>
            </div>
            <div class="dl-alert-meta">
              <span>📄 <?php echo esc_html( $dl_page_label ); ?></span>
              <span>⏱ <?php echo esc_html( human_time_diff( strtotime( $dl_alert['detected_at'] ), current_time( 'timestamp' ) ) . ' ago' ); ?></span>
              <?php if ( $dl_alert['cause'] ) : ?>
                <span>⚡ <?php echo esc_html( $dl_alert['cause'] ); ?></span>
              <?php endif; ?>
            </div>
            <div class="dl-alert-meta" style="margin-top:4px">
              <span><?php esc_html_e( 'Token:', 'designlock' ); ?></span>
              <code class="dl-alert-token"><?php echo esc_html( $dl_alert['token_key'] ); ?></code>
            </div>
            <?php if ( $dl_alert['baseline_val'] || $dl_alert['current_val'] ) : ?>
            <div class="dl-alert-diff">
              <?php if ( $dl_alert['baseline_val'] ) : ?>
                <span class="dl-diff-before" title="<?php esc_attr_e( 'Was', 'designlock' ); ?>">
                  <?php echo esc_html( wp_trim_words( $dl_alert['baseline_val'], 6, '…' ) ); ?>
                </span>
              <?php endif; ?>
              <span class="dl-diff-arrow">→</span>
              <?php if ( $dl_alert['current_val'] ) : ?>
                <span class="dl-diff-after" title="<?php esc_attr_e( 'Now', 'designlock' ); ?>">
                  <?php echo esc_html( wp_trim_words( $dl_alert['current_val'], 6, '…' ) ); ?>
                </span>
              <?php else : ?>
                <span class="dl-diff-after" style="opacity:0.5"><?php esc_html_e( '(removed)', 'designlock' ); ?></span>
              <?php endif; ?>
            </div>
            <?php endif; ?>
          </div>

          <div class="dl-alert-actions">
            <button class="dl-btn dl-btn-secondary dl-btn-sm dl-dismiss-alert"
                    data-id="<?php echo esc_attr( $dl_alert['id'] ); ?>"
                    title="<?php esc_attr_e( 'Dismiss', 'designlock' ); ?>">✕</button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

</div>
</div>
