<?php
/**
 * DesignLock – Baselines View
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
DesignLock_Security::require_capability();

$dl_pages      = DesignLock_Scanner::get_monitored_pages();
$dl_all_locks  = DesignLock_Locker::get_locks();
$dl_can_lock   = DesignLock_Licence::can( 'client_lock_mode' );
$dl_plan_label = DesignLock_Licence::plan_label();
?>
<div id="dl-wrap">
<div class="dl-page dl-fade-in">

  <div class="dl-page-header">
    <div class="dl-page-title">
      <div class="dl-page-icon">📐</div>
      <div>
        <h1><?php esc_html_e( 'Baselines', 'designlock' ); ?></h1>
        <div class="dl-page-subtitle"><?php esc_html_e( 'Your design golden state. Every scan compares against this.', 'designlock' ); ?></div>
      </div>
    </div>
  </div>

  <!-- Pages with baselines -->
  <div class="dl-section">
    <div class="dl-card">
      <div class="dl-card-header">
        <span class="dl-card-title"><?php esc_html_e( 'Monitored Pages', 'designlock' ); ?></span>
        <span style="font-size:12px;color:var(--dl-text-3)"><?php esc_html_e( 'Click "Set Baseline" to lock the current design state for each page', 'designlock' ); ?></span>
      </div>
      <div class="dl-table-wrap">
        <table class="dl-table">
          <thead>
            <tr>
              <th><?php esc_html_e( 'Page', 'designlock' ); ?></th>
              <th><?php esc_html_e( 'Tokens', 'designlock' ); ?></th>
              <th><?php esc_html_e( 'Last Updated', 'designlock' ); ?></th>
              <th><?php esc_html_e( 'Status', 'designlock' ); ?></th>
              <th><?php esc_html_e( 'Action', 'designlock' ); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ( $dl_pages as $dl_page_url ) :
              $dl_baselines   = DesignLock_DB::get_baselines( $dl_page_url );
              $dl_token_count = count( $dl_baselines );
              $dl_last_update = ! empty( $dl_baselines ) ? ( $dl_baselines[0]['updated_at'] ?? $dl_baselines[0]['created_at'] ) : null;
              $dl_label       = str_replace( get_site_url(), '', $dl_page_url ) ?: '/';
            ?>
            <tr>
              <td>
                <div style="font-weight:600;color:var(--dl-text-1);font-size:13px"><?php echo esc_html( $dl_label ); ?></div>
                <div style="font-size:11px;color:var(--dl-text-3)"><?php echo esc_html( $dl_page_url ); ?></div>
              </td>
              <td>
                <span style="font-family:var(--dl-mono);color:var(--dl-primary)">
                  <?php
                  if ( $dl_token_count > 0 ) {
                    /* translators: %d: number of design tokens stored in the baseline */
                    echo esc_html( sprintf( _n( '%d token', '%d tokens', $dl_token_count, 'designlock' ), $dl_token_count ) );
                  } else {
                    echo '—';
                  }
                  ?>
                </span>
              </td>
              <td style="color:var(--dl-text-3);font-size:12px">
                <?php if ( $dl_last_update ) : ?>
                  <?php echo esc_html( human_time_diff( strtotime( $dl_last_update ), current_time( 'timestamp' ) ) . ' ago' ); ?>
                <?php else : ?>
                  <span style="color:var(--dl-red)"><?php esc_html_e( 'Not set', 'designlock' ); ?></span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ( $dl_token_count > 0 ) : ?>
                  <span class="dl-badge dl-badge-clean"><?php esc_html_e( 'Baseline set', 'designlock' ); ?></span>
                <?php else : ?>
                  <span class="dl-badge dl-badge-critical"><?php esc_html_e( 'No baseline', 'designlock' ); ?></span>
                <?php endif; ?>
              </td>
              <td>
                <button class="dl-btn dl-btn-primary dl-btn-sm dl-set-baseline-btn"
                        data-page="<?php echo esc_attr( $dl_page_url ); ?>">
                  <?php echo $dl_token_count > 0 ? esc_html__( 'Update Baseline', 'designlock' ) : esc_html__( 'Set Baseline', 'designlock' ); ?>
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Client Lock Mode — gated behind Guardian/Agency -->
  <div class="dl-grid-2">

    <?php if ( $dl_can_lock ) : ?>
    <!-- UNLOCKED: show the form -->
    <div class="dl-card">
      <div class="dl-card-header">
        <span class="dl-card-title">🔒 <?php esc_html_e( 'Client Lock Mode', 'designlock' ); ?></span>
        <span class="dl-badge dl-badge-clean"><?php echo esc_html( $dl_plan_label ); ?></span>
      </div>
      <div class="dl-card-body">
        <p style="font-size:13px;color:var(--dl-text-2);margin:0 0 16px">
          <?php esc_html_e( 'Lock specific design tokens so editors and clients cannot accidentally change them.', 'designlock' ); ?>
        </p>
        <form id="dl-add-lock-form">
          <div class="dl-field">
            <label class="dl-label"><?php esc_html_e( 'Token to Lock', 'designlock' ); ?></label>
            <input type="text" name="token_key" class="dl-input"
                   placeholder="e.g. theme_json:color/primary" required>
          </div>
          <div class="dl-field">
            <label class="dl-label"><?php esc_html_e( 'Reason (optional)', 'designlock' ); ?></label>
            <input type="text" name="reason" class="dl-input"
                   placeholder="e.g. Brand color — do not change">
          </div>
          <input type="hidden" name="scope" value="global">
          <button type="submit" class="dl-btn dl-btn-primary">
            <?php esc_html_e( 'Add Lock', 'designlock' ); ?>
          </button>
        </form>
      </div>
    </div>

    <?php else : ?>
    <!-- LOCKED: upsell gate -->
    <div class="dl-card dl-pro-gate">
      <div class="dl-card-header" style="background:linear-gradient(135deg,#f0f7ff,#f5f0ff);border-bottom-color:rgba(34,113,177,0.12)">
        <span class="dl-card-title" style="color:var(--dl-primary)">🔒 <?php esc_html_e( 'Client Lock Mode', 'designlock' ); ?></span>
        <span class="dl-badge" style="background:linear-gradient(135deg,#2271b1,#4f46e5);color:white;border:none">
          <?php esc_html_e( 'Guardian+', 'designlock' ); ?>
        </span>
      </div>
      <div class="dl-card-body" style="text-align:center;padding:30px 24px">
        <div style="font-size:36px;margin-bottom:12px">🛡️</div>
        <div style="font-size:15px;font-weight:700;color:var(--dl-text-1);margin-bottom:8px">
          <?php esc_html_e( 'Protect your design system', 'designlock' ); ?>
        </div>
        <p style="font-size:13px;color:var(--dl-text-2);margin:0 0 18px;line-height:1.6;max-width:280px;margin-left:auto;margin-right:auto">
          <?php esc_html_e( 'Lock specific tokens so clients can never accidentally break your brand colors, fonts, or spacing.', 'designlock' ); ?>
        </p>
        <div style="display:flex;flex-direction:column;gap:7px;margin-bottom:20px;text-align:left;max-width:240px;margin-left:auto;margin-right:auto">
          <?php
          $dl_lock_benefits = array(
            __( 'Lock any color, font, or spacing token', 'designlock' ),
            __( 'Add a reason for each lock', 'designlock' ),
            __( 'Global or per-page scope', 'designlock' ),
            __( 'Instant alerts if override is attempted', 'designlock' ),
          );
          foreach ( $dl_lock_benefits as $dl_benefit ) :
          ?>
          <div style="font-size:12px;color:var(--dl-text-2);display:flex;align-items:center;gap:7px">
            <svg width="13" height="13" viewBox="0 0 13 13" fill="none"><circle cx="6.5" cy="6.5" r="6.5" fill="#2271b1" opacity="0.1"/><path d="M3.5 6.5l2 2 4-4" stroke="#2271b1" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <?php echo esc_html( $dl_benefit ); ?>
          </div>
          <?php endforeach; ?>
        </div>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=designlock-pricing' ) ); ?>"
           class="dl-btn dl-btn-primary"
           style="background:linear-gradient(135deg,#2271b1,#4f46e5);border:none;padding:9px 22px">
          ✨ <?php esc_html_e( 'Unlock with Guardian — $29/yr', 'designlock' ); ?>
        </a>
        <div style="font-size:11px;color:var(--dl-text-4);margin-top:8px">
          <?php esc_html_e( 'Or $79 lifetime · 14-day refund guarantee', 'designlock' ); ?>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Active Locks (shown regardless of plan — just empty if no locks) -->
    <div class="dl-card">
      <div class="dl-card-header">
        <span class="dl-card-title"><?php esc_html_e( 'Active Locks', 'designlock' ); ?></span>
        <span style="font-size:12px;color:var(--dl-text-3)">
          <?php
          /* translators: %d: number of active locks */
          echo esc_html( sprintf( _n( '%d active', '%d active', count( $dl_all_locks ), 'designlock' ), count( $dl_all_locks ) ) );
          ?>
        </span>
      </div>
      <?php if ( empty( $dl_all_locks ) ) : ?>
        <div class="dl-empty-state" style="padding:24px">
          <div class="dl-empty-icon"><?php echo $dl_can_lock ? '🔓' : '🔒'; ?></div>
          <div class="dl-empty-title">
            <?php echo $dl_can_lock ? esc_html__( 'No locks set', 'designlock' ) : esc_html__( 'Client Lock Mode locked', 'designlock' ); ?>
          </div>
          <div class="dl-empty-desc">
            <?php echo $dl_can_lock ? esc_html__( 'Add your first lock to protect key design tokens.', 'designlock' ) : esc_html__( 'Upgrade to Guardian to start locking design tokens.', 'designlock' ); ?>
          </div>
        </div>
      <?php else : ?>
        <div class="dl-table-wrap">
          <table class="dl-table">
            <thead>
              <tr>
                <th><?php esc_html_e( 'Token', 'designlock' ); ?></th>
                <th><?php esc_html_e( 'Reason', 'designlock' ); ?></th>
                <th><?php esc_html_e( 'Action', 'designlock' ); ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ( $dl_all_locks as $dl_lock ) : ?>
              <tr>
                <td><code class="dl-mono"><?php echo esc_html( $dl_lock['token_key'] ); ?></code></td>
                <td style="color:var(--dl-text-3);font-size:12px"><?php echo esc_html( $dl_lock['lock_reason'] ?: '—' ); ?></td>
                <td>
                  <button class="dl-btn dl-btn-danger dl-btn-sm dl-remove-lock"
                          data-id="<?php echo esc_attr( $dl_lock['id'] ); ?>">
                    <?php esc_html_e( 'Remove', 'designlock' ); ?>
                  </button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

  </div><!-- .dl-grid-2 -->

</div>
</div>
