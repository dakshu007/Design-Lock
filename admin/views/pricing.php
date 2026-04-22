<?php
/**
 * DesignLock – Pricing & Licence View
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
DesignLock_Security::require_capability();

$dl_licence  = DesignLock_Licence::get_licence_data();
$dl_plan     = DesignLock_Licence::plan();
$dl_plans    = DesignLock_Licence::plans();
$dl_is_pro   = DesignLock_Licence::is_pro();
?>
<div id="dl-wrap">
<div class="dl-page dl-fade-in">

  <div class="dl-page-header">
    <div class="dl-page-title">
      <div class="dl-page-icon">💎</div>
      <div>
        <h1><?php esc_html_e( 'Plans & Pricing', 'designlock' ); ?></h1>
        <div class="dl-page-subtitle">
          <?php
          /* translators: %s: current plan label */
          echo esc_html( sprintf( __( 'Current plan: %s', 'designlock' ), DesignLock_Licence::plan_label() ) );
          ?>
        </div>
      </div>
    </div>
    <?php if ( $dl_is_pro ) : ?>
      <span class="dl-badge dl-badge-clean" style="font-size:12px;padding:5px 12px">
        ✓ <?php echo esc_html( DesignLock_Licence::plan_label() ); ?> <?php esc_html_e( 'Active', 'designlock' ); ?>
      </span>
    <?php endif; ?>
  </div>

  <!-- Licence Activation Card -->
  <div class="dl-card dl-section">
    <div class="dl-card-header">
      <span class="dl-card-title">🔑 <?php esc_html_e( 'Licence Key', 'designlock' ); ?></span>
    </div>
    <div class="dl-card-body">
      <?php if ( $dl_is_pro ) : ?>
        <div class="dl-licence-active">
          <div class="dl-licence-active-icon">✓</div>
          <div>
            <div style="font-weight:600;color:var(--dl-text-1);margin-bottom:4px">
              <?php
              /* translators: %s: plan name */
              echo esc_html( sprintf( __( '%s Plan is active', 'designlock' ), DesignLock_Licence::plan_label() ) );
              ?>
            </div>
            <div style="font-size:12px;color:var(--dl-text-3);font-family:var(--dl-mono)">
              <?php echo esc_html( $dl_licence['key'] ?? '' ); ?>
            </div>
            <?php if ( ! empty( $dl_licence['activated_at'] ) ) : ?>
              <div style="font-size:11px;color:var(--dl-text-4);margin-top:4px">
                <?php
                /* translators: %s: activation date */
                echo esc_html( sprintf( __( 'Activated: %s', 'designlock' ), date_i18n( get_option( 'date_format' ), strtotime( $dl_licence['activated_at'] ) ) ) );
                ?>
              </div>
            <?php endif; ?>
          </div>
          <button class="dl-btn dl-btn-secondary dl-btn-sm dl-deactivate-licence" style="margin-left:auto">
            <?php esc_html_e( 'Deactivate', 'designlock' ); ?>
          </button>
        </div>
      <?php else : ?>
        <p style="font-size:13px;color:var(--dl-text-2);margin:0 0 14px">
          <?php esc_html_e( 'Enter your licence key to unlock Guardian or Agency features on this site.', 'designlock' ); ?>
        </p>
        <div style="display:flex;gap:10px;max-width:560px">
          <input type="text"
                 id="dl-licence-input"
                 class="dl-input"
                 placeholder="DL-XXXX-XXXX-XXXX-XXXX"
                 maxlength="22"
                 style="font-family:var(--dl-mono);letter-spacing:1px;text-transform:uppercase">
          <button class="dl-btn dl-btn-primary dl-activate-licence" style="white-space:nowrap">
            <?php esc_html_e( 'Activate Key', 'designlock' ); ?>
          </button>
        </div>
        <div id="dl-licence-msg" style="margin-top:10px;font-size:13px;display:none"></div>
        <p style="font-size:11px;color:var(--dl-text-4);margin:10px 0 0">
          <?php esc_html_e( "Don't have a key? Choose a plan below.", 'designlock' ); ?>
        </p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Pricing Toggle -->
  <div style="display:flex;align-items:center;justify-content:center;gap:14px;margin:28px 0 24px">
    <h2 style="font-size:18px;font-weight:700;color:var(--dl-text-1);margin:0">
      <?php esc_html_e( 'Choose Your Plan', 'designlock' ); ?>
    </h2>
  </div>

  <div style="display:flex;align-items:center;justify-content:center;gap:8px;margin-bottom:28px">
    <button class="dl-price-toggle active" data-billing="yearly" id="dl-toggle-yearly">
      <?php esc_html_e( 'Yearly', 'designlock' ); ?>
      <span class="dl-save-badge"><?php esc_html_e( 'Save 40%', 'designlock' ); ?></span>
    </button>
    <button class="dl-price-toggle" data-billing="lifetime" id="dl-toggle-lifetime">
      <?php esc_html_e( 'Lifetime', 'designlock' ); ?>
    </button>
  </div>

  <!-- Pricing Cards -->
  <div class="dl-pricing-grid">

    <?php foreach ( $dl_plans as $dl_plan_key => $dl_plan_data ) :
      $dl_is_current = ( $dl_plan_key === $dl_plan );
      $dl_is_popular = ! empty( $dl_plan_data['badge'] );
    ?>
    <div class="dl-pricing-card <?php echo $dl_is_popular ? 'dl-pricing-featured' : ''; ?> <?php echo $dl_is_current ? 'dl-pricing-current' : ''; ?>">

      <?php if ( $dl_is_popular ) : ?>
        <div class="dl-pricing-badge"><?php echo esc_html( $dl_plan_data['badge'] ); ?></div>
      <?php endif; ?>

      <?php if ( $dl_is_current ) : ?>
        <div class="dl-pricing-badge dl-pricing-badge-current"><?php esc_html_e( 'Your Plan', 'designlock' ); ?></div>
      <?php endif; ?>

      <div class="dl-pricing-header" style="border-top:3px solid <?php echo esc_attr( $dl_plan_data['color'] ); ?>">
        <div class="dl-pricing-plan-name" style="color:<?php echo esc_attr( $dl_plan_data['color'] ); ?>">
          <?php echo esc_html( $dl_plan_data['name'] ); ?>
        </div>
        <div class="dl-pricing-desc"><?php echo esc_html( $dl_plan_data['description'] ); ?></div>

        <?php if ( $dl_plan_data['price_year'] === 0 ) : ?>
          <div class="dl-pricing-price">
            <span class="dl-price-amount">$0</span>
            <span class="dl-price-period"><?php esc_html_e( 'forever', 'designlock' ); ?></span>
          </div>
        <?php else : ?>
          <div class="dl-pricing-price dl-price-yearly">
            <span class="dl-price-amount">$<?php echo esc_html( (string) $dl_plan_data['price_year'] ); ?></span>
            <span class="dl-price-period"><?php esc_html_e( '/ year', 'designlock' ); ?></span>
          </div>
          <div class="dl-pricing-price dl-price-lifetime" style="display:none">
            <span class="dl-price-amount">$<?php echo esc_html( (string) $dl_plan_data['price_life'] ); ?></span>
            <span class="dl-price-period"><?php esc_html_e( 'one-time', 'designlock' ); ?></span>
          </div>
          <div class="dl-price-note dl-price-note-yearly">
            <?php
            /* translators: %s: monthly equivalent price */
            echo esc_html( sprintf( __( '$%s/mo billed annually', 'designlock' ), number_format( $dl_plan_data['price_year'] / 12, 2 ) ) );
            ?>
          </div>
          <div class="dl-price-note dl-price-note-lifetime" style="display:none">
            <?php esc_html_e( 'Pay once, use forever', 'designlock' ); ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="dl-pricing-features">
        <?php foreach ( $dl_plan_data['features'] as $dl_feature ) : ?>
          <div class="dl-pricing-feature dl-feature-yes">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><circle cx="7" cy="7" r="7" fill="<?php echo esc_attr( $dl_plan_data['color'] ); ?>" opacity="0.12"/><path d="M4 7l2 2 4-4" stroke="<?php echo esc_attr( $dl_plan_data['color'] ); ?>" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <?php echo esc_html( $dl_feature ); ?>
          </div>
        <?php endforeach; ?>

        <?php if ( ! empty( $dl_plan_data['locked'] ) ) : ?>
          <div style="height:1px;background:var(--dl-border);margin:12px 0"></div>
          <?php foreach ( $dl_plan_data['locked'] as $dl_locked_feature ) : ?>
            <div class="dl-pricing-feature dl-feature-no">
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><circle cx="7" cy="7" r="7" fill="#c3c4c7" opacity="0.3"/><path d="M4.5 9.5l5-5M9.5 9.5l-5-5" stroke="#a7aaad" stroke-width="1.5" stroke-linecap="round"/></svg>
              <?php echo esc_html( $dl_locked_feature ); ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="dl-pricing-cta">
        <?php if ( $dl_is_current ) : ?>
          <button class="dl-btn dl-pricing-btn" disabled style="background:var(--dl-surface-3);color:var(--dl-text-3);border-color:var(--dl-border);cursor:default;width:100%;justify-content:center">
            <?php esc_html_e( '✓ Current Plan', 'designlock' ); ?>
          </button>
        <?php elseif ( $dl_plan_data['price_year'] === 0 ) : ?>
          <button class="dl-btn dl-pricing-btn" disabled style="background:var(--dl-surface-3);color:var(--dl-text-3);border-color:var(--dl-border);cursor:default;width:100%;justify-content:center">
            <?php esc_html_e( 'Free Forever', 'designlock' ); ?>
          </button>
        <?php else : ?>
          <a href="https://designlock.io/pricing/?plan=<?php echo esc_attr( $dl_plan_key ); ?>"
             target="_blank" rel="noopener noreferrer"
             class="dl-btn dl-btn-primary dl-pricing-btn"
             style="width:100%;justify-content:center;background:<?php echo esc_attr( $dl_plan_data['color'] ); ?>;border-color:<?php echo esc_attr( $dl_plan_data['color'] ); ?>">
            <?php
            /* translators: %s: plan name */
            echo esc_html( sprintf( __( 'Get %s', 'designlock' ), $dl_plan_data['name'] ) );
            ?>
            <svg width="13" height="13" viewBox="0 0 13 13" fill="none" style="margin-left:2px"><path d="M2 6.5h9M7.5 3 11 6.5 7.5 10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </a>
        <?php endif; ?>
      </div>

    </div>
    <?php endforeach; ?>

  </div><!-- .dl-pricing-grid -->

  <!-- FAQ Strip -->
  <div class="dl-card" style="margin-top:24px">
    <div class="dl-card-header">
      <span class="dl-card-title"><?php esc_html_e( 'Common Questions', 'designlock' ); ?></span>
    </div>
    <div class="dl-card-body">
      <div class="dl-faq-grid">
        <div class="dl-faq-item">
          <div class="dl-faq-q"><?php esc_html_e( 'What is a single-site licence?', 'designlock' ); ?></div>
          <div class="dl-faq-a"><?php esc_html_e( 'Each key activates on one WordPress install. Deactivate to move it to another site anytime.', 'designlock' ); ?></div>
        </div>
        <div class="dl-faq-item">
          <div class="dl-faq-q"><?php esc_html_e( 'Can I upgrade later?', 'designlock' ); ?></div>
          <div class="dl-faq-a"><?php esc_html_e( 'Yes. Simply deactivate your current key and activate your new upgraded key.', 'designlock' ); ?></div>
        </div>
        <div class="dl-faq-item">
          <div class="dl-faq-q"><?php esc_html_e( 'Is there a refund policy?', 'designlock' ); ?></div>
          <div class="dl-faq-a"><?php esc_html_e( '14-day no-questions-asked refund. Just email us at support@designlock.io.', 'designlock' ); ?></div>
        </div>
        <div class="dl-faq-item">
          <div class="dl-faq-q"><?php esc_html_e( 'Does lifetime include future features?', 'designlock' ); ?></div>
          <div class="dl-faq-a"><?php esc_html_e( 'Yes. Lifetime keys get all future updates and features for your plan tier, forever.', 'designlock' ); ?></div>
        </div>
      </div>
    </div>
  </div>

</div>
</div>

<script>
(function(){
  // Billing toggle
  var toggleYearly  = document.getElementById('dl-toggle-yearly');
  var toggleLife    = document.getElementById('dl-toggle-lifetime');
  var yearlyPrices  = document.querySelectorAll('.dl-price-yearly,.dl-price-note-yearly');
  var lifePrices    = document.querySelectorAll('.dl-price-lifetime,.dl-price-note-lifetime');

  function setBilling(mode){
    var isYearly = mode === 'yearly';
    toggleYearly.classList.toggle('active', isYearly);
    toggleLife.classList.toggle('active', !isYearly);
    yearlyPrices.forEach(function(el){ el.style.display = isYearly ? '' : 'none'; });
    lifePrices.forEach(function(el){ el.style.display = isYearly ? 'none' : ''; });
  }

  if(toggleYearly) toggleYearly.addEventListener('click', function(){ setBilling('yearly'); });
  if(toggleLife)   toggleLife.addEventListener('click',   function(){ setBilling('lifetime'); });

  // Key input — auto-format as user types
  var keyInput = document.getElementById('dl-licence-input');
  if(keyInput){
    keyInput.addEventListener('input', function(){
      var val = this.value.replace(/[^A-Za-z0-9]/g,'').toUpperCase();
      var parts = [];
      if(val.length > 0) parts.push(val.substring(0,2) === 'DL' ? 'DL' : val.substring(0,2));
      if(val.length > 2) parts.push(val.substring(2,6));
      if(val.length > 6) parts.push(val.substring(6,10));
      if(val.length > 10) parts.push(val.substring(10,14));
      if(val.length > 14) parts.push(val.substring(14,18));
      this.value = parts.join('-');
    });
  }

  // Activate
  var activateBtn = document.querySelector('.dl-activate-licence');
  var licenceMsg  = document.getElementById('dl-licence-msg');
  if(activateBtn && keyInput){
    activateBtn.addEventListener('click', function(){
      var key = keyInput.value.trim();
      if(!key){ return; }
      activateBtn.disabled = true;
      activateBtn.textContent = '<?php echo esc_js( __( 'Activating…', 'designlock' ) ); ?>';
      fetch(ajaxurl, {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
          action: 'designlock_activate_licence',
          nonce:  (window.DesignLockData && window.DesignLockData.nonce) || '',
          key:    key
        })
      })
      .then(function(r){ return r.json(); })
      .then(function(data){
        licenceMsg.style.display = 'block';
        if(data.success){
          licenceMsg.style.color = 'var(--dl-teal)';
          licenceMsg.textContent = data.data.message;
          setTimeout(function(){ location.reload(); }, 1200);
        } else {
          licenceMsg.style.color = 'var(--dl-red)';
          licenceMsg.textContent = (data.data && data.data.message) || '<?php echo esc_js( __( 'Activation failed. Please try again.', 'designlock' ) ); ?>';
          activateBtn.disabled = false;
          activateBtn.textContent = '<?php echo esc_js( __( 'Activate Key', 'designlock' ) ); ?>';
        }
      })
      .catch(function(){
        licenceMsg.style.display = 'block';
        licenceMsg.style.color = 'var(--dl-red)';
        licenceMsg.textContent = '<?php echo esc_js( __( 'Network error. Please try again.', 'designlock' ) ); ?>';
        activateBtn.disabled = false;
        activateBtn.textContent = '<?php echo esc_js( __( 'Activate Key', 'designlock' ) ); ?>';
      });
    });
  }

  // Deactivate
  var deactivateBtn = document.querySelector('.dl-deactivate-licence');
  if(deactivateBtn){
    deactivateBtn.addEventListener('click', function(){
      if(!confirm('<?php echo esc_js( __( 'Deactivate your licence on this site? You can re-activate on another site.', 'designlock' ) ); ?>')){ return; }
      fetch(ajaxurl, {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
          action: 'designlock_deactivate_licence',
          nonce:  (window.DesignLockData && window.DesignLockData.nonce) || ''
        })
      })
      .then(function(){ location.reload(); });
    });
  }
})();
</script>
