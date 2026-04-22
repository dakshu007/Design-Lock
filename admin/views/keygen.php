<?php
/**
 * DesignLock – Key Generator (Owner only — never link this publicly)
 * Access: /wp-admin/admin.php?page=designlock-keygen
 * Secured by: manage_options + secret token check
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Double security: capability + secret access token stored as WP option
DesignLock_Security::require_capability();

// Owner access token — set this once via WP CLI or directly:
// update_option('designlock_owner_token', 'your-secret-token');
$dl_owner_token   = get_option( 'designlock_owner_token', '' );
$dl_submitted_tok = isset( $_POST['owner_token'] ) ? sanitize_text_field( wp_unslash( $_POST['owner_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
$dl_token_ok      = ! empty( $dl_owner_token ) && hash_equals( $dl_owner_token, $dl_submitted_tok );

// Handle key generation POST
$dl_generated_keys = array();
if ( $dl_token_ok && isset( $_POST['generate'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
	// Nonce verified below
	$dl_gen_nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	if ( wp_verify_nonce( $dl_gen_nonce, 'dl_keygen' ) ) {
		$dl_gen_plan  = isset( $_POST['plan'] ) ? sanitize_key( wp_unslash( $_POST['plan'] ) ) : 'guardian';
		$dl_gen_count = isset( $_POST['count'] ) ? absint( wp_unslash( $_POST['count'] ) ) : 1;
		$dl_gen_plan  = in_array( $dl_gen_plan, array( 'guardian', 'agency' ), true ) ? $dl_gen_plan : 'guardian';
		$dl_gen_count = min( max( 1, $dl_gen_count ), 20 );
		$dl_generated_keys = DesignLock_Licence::generate_key( $dl_gen_plan, $dl_gen_count );
	}
}
?>
<div id="dl-wrap">
<div class="dl-page dl-fade-in">

  <div class="dl-page-header">
    <div class="dl-page-title">
      <div class="dl-page-icon">🔐</div>
      <div>
        <h1><?php esc_html_e( 'Key Generator', 'designlock' ); ?></h1>
        <div class="dl-page-subtitle"><?php esc_html_e( 'Owner-only tool. Do not share this URL.', 'designlock' ); ?></div>
      </div>
    </div>
  </div>

  <?php if ( empty( $dl_owner_token ) ) : ?>
    <div class="dl-card" style="border-left:3px solid var(--dl-amber)">
      <div class="dl-card-body">
        <p style="margin:0;color:var(--dl-amber);font-weight:600">⚠️ <?php esc_html_e( 'Owner token not set.', 'designlock' ); ?></p>
        <p style="margin:8px 0 0;font-size:13px;color:var(--dl-text-2)">
          <?php esc_html_e( 'Run this in your terminal or WP CLI to set your secret token:', 'designlock' ); ?>
        </p>
        <code style="display:block;margin:10px 0;padding:10px 14px;background:var(--dl-surface-3);border-radius:var(--dl-radius-sm);font-family:var(--dl-mono);font-size:12px;color:var(--dl-primary)">
          wp option update designlock_owner_token "YOUR-SECRET-TOKEN-HERE"
        </code>
        <p style="margin:0;font-size:12px;color:var(--dl-text-3)">
          <?php esc_html_e( 'Or use: add_action("init", function(){ update_option("designlock_owner_token","YOUR-TOKEN"); });', 'designlock' ); ?>
        </p>
      </div>
    </div>

  <?php elseif ( ! $dl_token_ok ) : ?>

    <div class="dl-card">
      <div class="dl-card-header">
        <span class="dl-card-title"><?php esc_html_e( 'Owner Authentication', 'designlock' ); ?></span>
      </div>
      <div class="dl-card-body">
        <p style="font-size:13px;color:var(--dl-text-2);margin:0 0 14px">
          <?php esc_html_e( 'Enter your owner token to access the key generator.', 'designlock' ); ?>
        </p>
        <form method="post">
          <?php wp_nonce_field( 'dl_keygen_auth' ); ?>
          <div style="display:flex;gap:10px;max-width:440px">
            <input type="password" name="owner_token" class="dl-input"
                   placeholder="<?php esc_attr_e( 'Your owner token…', 'designlock' ); ?>"
                   required>
            <button type="submit" class="dl-btn dl-btn-primary" style="white-space:nowrap">
              <?php esc_html_e( 'Unlock', 'designlock' ); ?>
            </button>
          </div>
        </form>
      </div>
    </div>

  <?php else : ?>

    <?php if ( ! empty( $dl_generated_keys ) ) : ?>
    <div class="dl-card dl-section" style="border-left:3px solid var(--dl-teal)">
      <div class="dl-card-header">
        <span class="dl-card-title" style="color:var(--dl-teal)">
          ✓ <?php
          /* translators: %d: number of keys generated */
          echo esc_html( sprintf( _n( '%d key generated', '%d keys generated', count( $dl_generated_keys ), 'designlock' ), count( $dl_generated_keys ) ) );
          ?>
        </span>
        <button class="dl-btn dl-btn-secondary dl-btn-sm" id="dl-copy-all-keys">
          <?php esc_html_e( 'Copy All', 'designlock' ); ?>
        </button>
      </div>
      <div class="dl-card-body" id="dl-keys-output">
        <?php foreach ( $dl_generated_keys as $dl_gen_key ) : ?>
        <div class="dl-key-row">
          <code class="dl-key-code"><?php echo esc_html( $dl_gen_key ); ?></code>
          <button class="dl-btn dl-btn-secondary dl-btn-sm dl-copy-single" data-key="<?php echo esc_attr( $dl_gen_key ); ?>">
            <?php esc_html_e( 'Copy', 'designlock' ); ?>
          </button>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="dl-card">
      <div class="dl-card-header">
        <span class="dl-card-title"><?php esc_html_e( 'Generate New Keys', 'designlock' ); ?></span>
      </div>
      <div class="dl-card-body">
        <form method="post">
          <?php wp_nonce_field( 'dl_keygen' ); ?>
          <input type="hidden" name="generate" value="1">
          <input type="hidden" name="owner_token" value="<?php echo esc_attr( $dl_submitted_tok ); ?>">

          <div class="dl-grid-2" style="gap:16px;max-width:520px">
            <div class="dl-field" style="margin-bottom:0">
              <label class="dl-label" for="dl-plan-select"><?php esc_html_e( 'Plan', 'designlock' ); ?></label>
              <select name="plan" id="dl-plan-select" class="dl-select">
                <option value="guardian">Guardian (Pro — $29/yr)</option>
                <option value="agency">Agency (Pro+ — $79/yr)</option>
              </select>
            </div>
            <div class="dl-field" style="margin-bottom:0">
              <label class="dl-label" for="dl-count-input"><?php esc_html_e( 'Quantity (max 20)', 'designlock' ); ?></label>
              <input type="number" name="count" id="dl-count-input" class="dl-input"
                     value="1" min="1" max="20">
            </div>
          </div>

          <div style="margin-top:18px">
            <button type="submit" class="dl-btn dl-btn-primary">
              🔑 <?php esc_html_e( 'Generate Keys', 'designlock' ); ?>
            </button>
          </div>
        </form>

        <div style="margin-top:24px;padding-top:16px;border-top:1px solid var(--dl-border)">
          <div class="dl-card-title" style="margin-bottom:10px"><?php esc_html_e( 'Key Format Reference', 'designlock' ); ?></div>
          <div style="font-size:12px;color:var(--dl-text-2);line-height:1.8">
            <code style="font-family:var(--dl-mono);background:var(--dl-surface-3);padding:2px 6px;border-radius:3px">DL - [PLAN][ID] - [RAND] - [RAND] - [SIGN]</code><br>
            <span style="color:var(--dl-text-3)"><?php esc_html_e( 'PLAN: G = Guardian, A = Agency', 'designlock' ); ?></span><br>
            <span style="color:var(--dl-text-3)"><?php esc_html_e( 'SIGN: HMAC-SHA256 of first 4 segments (tamper-proof)', 'designlock' ); ?></span><br>
            <span style="color:var(--dl-text-3)"><?php esc_html_e( 'Each key is single-site, non-transferable once activated.', 'designlock' ); ?></span>
          </div>
        </div>
      </div>
    </div>

  <?php endif; ?>

</div>
</div>

<script>
(function(){
  // Copy single key
  document.querySelectorAll('.dl-copy-single').forEach(function(btn){
    btn.addEventListener('click', function(){
      navigator.clipboard.writeText(this.dataset.key).then(function(){
        btn.textContent = '✓ Copied!';
        setTimeout(function(){ btn.textContent = '<?php echo esc_js( __( 'Copy', 'designlock' ) ); ?>'; }, 1800);
      });
    });
  });

  // Copy all keys
  var copyAll = document.getElementById('dl-copy-all-keys');
  if(copyAll){
    copyAll.addEventListener('click', function(){
      var keys = Array.from(document.querySelectorAll('.dl-key-code')).map(function(el){ return el.textContent; }).join('\n');
      navigator.clipboard.writeText(keys).then(function(){
        copyAll.textContent = '✓ All Copied!';
        setTimeout(function(){ copyAll.textContent = '<?php echo esc_js( __( 'Copy All', 'designlock' ) ); ?>'; }, 1800);
      });
    });
  }
})();
</script>
