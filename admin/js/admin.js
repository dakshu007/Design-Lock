/**
 * DesignLock Admin JavaScript
 * Handles: scan trigger, alert dismissal, baseline setting, settings save, toast UI
 */
/* global DesignLockData, jQuery */

(function ($) {
  'use strict';

  // ── TOAST SYSTEM ──────────────────────────────────────────
  const Toast = {
    container: null,

    init() {
      if (!document.getElementById('dl-toast-container')) {
        const el = document.createElement('div');
        el.id = 'dl-toast-container';
        document.body.appendChild(el);
      }
      this.container = document.getElementById('dl-toast-container');
    },

    show(message, type = 'success', duration = 3500) {
      if (!this.container) this.init();

      const icons = { success: '✓', error: '✕', warning: '!' };
      const toast = document.createElement('div');
      toast.className = `dl-toast ${type}`;
      toast.innerHTML = `
        <span style="font-size:14px;font-weight:700">${icons[type] || '•'}</span>
        <span>${message}</span>
      `;

      this.container.appendChild(toast);

      setTimeout(() => {
        toast.classList.add('removing');
        setTimeout(() => toast.remove(), 300);
      }, duration);
    },

    success(msg) { this.show(msg, 'success'); },
    error(msg)   { this.show(msg, 'error', 5000); },
    warning(msg) { this.show(msg, 'warning', 4000); },
  };

  // ── AJAX HELPER ───────────────────────────────────────────
  function dlAjax(action, data = {}, $btn = null) {
    const btnText = $btn ? $btn.html() : null;

    if ($btn) {
      $btn.addClass('loading').prop('disabled', true);
      if (data._loadingText) {
        $btn.html(`<svg class="dl-scan-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg> ${data._loadingText}`);
        delete data._loadingText;
      }
    }

    return $.ajax({
      url:    DesignLockData.ajaxUrl,
      method: 'POST',
      data:   Object.assign({ action, nonce: DesignLockData.nonce }, data),
    })
    .always(() => {
      if ($btn && btnText) {
        $btn.removeClass('loading').prop('disabled', false).html(btnText);
      }
    });
  }

  // ── SCAN ──────────────────────────────────────────────────
  function initScan() {
    $(document).on('click', '.dl-run-scan-btn', function () {
      const $btn  = $(this);
      const $prog = $('.dl-scan-progress');
      const $bar  = $('.dl-progress-bar');
      const $stat = $('.dl-progress-status');

      $prog.addClass('visible');
      $btn.addClass('scanning');

      // Fake progress animation while real scan runs
      let pct = 0;
      const progInterval = setInterval(() => {
        pct = Math.min(pct + (Math.random() * 8 + 2), 90);
        $bar.css('width', pct + '%');
        const msgs = [
          'Reading theme.json tokens…',
          'Checking color palette…',
          'Scanning font families…',
          'Comparing plugin versions…',
          'Analysing global styles…',
          'Checking spacing tokens…',
        ];
        $stat.text(msgs[Math.floor(pct / 15)] || 'Processing…');
      }, 400);

      dlAjax('designlock_run_scan', { _loadingText: DesignLockData.i18n.scanning }, $btn)
        .done((res) => {
          clearInterval(progInterval);
          $bar.css('width', '100%');

          if (res.success) {
            $stat.text(DesignLockData.i18n.scan_complete);
            setTimeout(() => $prog.removeClass('visible'), 1200);

            if (res.data.drift_count > 0) {
              Toast.warning(res.data.message);
            } else {
              Toast.success(res.data.message);
            }

            // Update unread badge
            updateAlertBadge(res.data.unread_count || 0);

            // Reload dashboard stats after short delay
            setTimeout(loadDashboardData, 800);
          } else {
            $stat.text(res.data?.message || DesignLockData.i18n.scan_error);
            Toast.error(res.data?.message || DesignLockData.i18n.scan_error);
            setTimeout(() => $prog.removeClass('visible'), 2000);
          }
        })
        .fail(() => {
          clearInterval(progInterval);
          $prog.removeClass('visible');
          Toast.error(DesignLockData.i18n.scan_error);
        })
        .always(() => {
          $btn.removeClass('scanning');
        });
    });
  }

  // ── BASELINE ──────────────────────────────────────────────
  function initBaseline() {
    $(document).on('click', '.dl-set-baseline-btn', function () {
      const $btn     = $(this);
      const pageUrl  = $btn.data('page') || DesignLockData.siteUrl;

      if (!confirm('Set current design as the baseline for this page? Future scans will compare against this.')) {
        return;
      }

      dlAjax('designlock_set_baseline', { page_url: pageUrl, _loadingText: 'Saving baseline…' }, $btn)
        .done((res) => {
          if (res.success) {
            Toast.success(res.data.message);
            // Update token count display if present
            const $count = $btn.closest('[data-page]').find('.dl-baseline-count');
            if ($count.length) {
              $count.text(res.data.token_count + ' tokens');
            }
          } else {
            Toast.error(res.data?.message || 'Failed to save baseline.');
          }
        })
        .fail(() => Toast.error('Request failed. Please try again.'));
    });
  }

  // ── ALERTS ────────────────────────────────────────────────
  function initAlerts() {
    // Dismiss single alert
    $(document).on('click', '.dl-dismiss-alert', function () {
      const $btn     = $(this);
      const alertId  = $btn.data('id');
      const $item    = $btn.closest('.dl-alert-item');

      dlAjax('designlock_dismiss_alert', { alert_id: alertId }, $btn)
        .done((res) => {
          if (res.success) {
            $item.css({ opacity: 0, transform: 'translateX(20px)', transition: 'all 0.25s ease' });
            setTimeout(() => $item.remove(), 280);
            updateAlertBadge(res.data.unread_count || 0);

            // Show empty state if no more alerts
            if (!$('.dl-alert-item').length) {
              $('.dl-alert-list').html(emptyState('🎉', 'All clear!', 'No alerts right now. Your design is looking good.'));
            }
          } else {
            Toast.error('Failed to dismiss alert.');
          }
        });
    });

    // Mark all read
    $(document).on('click', '.dl-mark-all-read', function () {
      const $btn = $(this);
      dlAjax('designlock_mark_all_read', {}, $btn)
        .done((res) => {
          if (res.success) {
            $('.dl-alert-item.unread').removeClass('unread');
            $('.dl-alert-severity.critical').closest('.dl-alert-item').find('.dl-alert-title').css('opacity', 0.6);
            updateAlertBadge(0);
            Toast.success('All alerts marked as read.');
          }
        });
    });
  }

  // ── SETTINGS ──────────────────────────────────────────────
  function initSettings() {
    $(document).on('submit', '#dl-settings-form', function (e) {
      e.preventDefault();
      const $form = $(this);
      const $btn  = $form.find('[type=submit]');

      // Collect monitored pages
      const pages = [];
      $form.find('.dl-page-input').each(function () {
        const val = $(this).val().trim();
        if (val) pages.push(val);
      });

      const data = {
        email_alerts:    $form.find('[name=email_alerts]').is(':checked') ? 1 : 0,
        alert_email:     $form.find('[name=alert_email]').val(),
        scan_frequency:  $form.find('[name=scan_frequency]').val(),
        _loadingText:    'Saving…',
      };

      // Add pages as array
      pages.forEach((p, i) => {
        data[`monitored_pages[${i}]`] = p;
      });

      dlAjax('designlock_save_settings', data, $btn)
        .done((res) => {
          res.success
            ? Toast.success(res.data.message || 'Settings saved!')
            : Toast.error(res.data?.message || 'Failed to save settings.');
        });
    });

    // Add page field
    $(document).on('click', '.dl-add-page', function () {
      const $list = $('.dl-pages-list');
      const $new  = $('<div class="dl-flex dl-items-center dl-gap-8" style="margin-bottom:8px"></div>');
      $new.html('<input type="url" class="dl-input dl-page-input" placeholder="https://yoursite.com/page" style="flex:1"><button type="button" class="dl-btn dl-btn-danger dl-btn-sm dl-remove-page">✕</button>');
      $list.append($new);
    });

    $(document).on('click', '.dl-remove-page', function () {
      $(this).closest('.dl-flex').remove();
    });
  }

  // ── LOCKS ─────────────────────────────────────────────────
  function initLocks() {
    $(document).on('submit', '#dl-add-lock-form', function (e) {
      e.preventDefault();
      const $form = $(this);
      const $btn  = $form.find('[type=submit]');

      const data = {
        scope:        $form.find('[name=scope]').val(),
        token_key:    $form.find('[name=token_key]').val(),
        reason:       $form.find('[name=reason]').val(),
        _loadingText: 'Adding lock…',
      };

      dlAjax('designlock_add_lock', data, $btn)
        .done((res) => {
          if (res.success) {
            Toast.success('Lock added successfully.');
            $form[0].reset();
            setTimeout(() => location.reload(), 800);
          } else {
            Toast.error(res.data?.message || 'Failed to add lock.');
          }
        });
    });

    $(document).on('click', '.dl-remove-lock', function () {
      const $btn   = $(this);
      const lockId = $btn.data('id');

      if (!confirm('Remove this lock?')) return;

      dlAjax('designlock_remove_lock', { lock_id: lockId }, $btn)
        .done((res) => {
          if (res.success) {
            $btn.closest('tr').fadeOut(200, function () { $(this).remove(); });
            Toast.success('Lock removed.');
          } else {
            Toast.error('Failed to remove lock.');
          }
        });
    });
  }

  // ── DASHBOARD DATA ────────────────────────────────────────
  function loadDashboardData() {
    dlAjax('designlock_get_dashboard_data')
      .done((res) => {
        if (!res.success) return;
        const d = res.data;

        // Update last scan time
        if (d.last_scan) {
          $('.dl-last-scan-time').text(formatDate(d.last_scan));
        }

        // Update unread count
        updateAlertBadge(d.unread_count || 0);

        // Update stats
        $('.dl-stat-unread').text(d.unread_count || 0);
        $('.dl-stat-last-drifts').text(d.last_scan_drifts || 0);

        // Update health score
        const score = calcHealthScore(d.unread_count || 0, d.last_scan_drifts || 0);
        updateHealthScore(score);
      });
  }

  function calcHealthScore(unread, lastDrifts) {
    if (!unread && !lastDrifts) return 100;
    let score = 100;
    score -= Math.min(unread * 8, 60);
    score -= Math.min(lastDrifts * 5, 30);
    return Math.max(score, 0);
  }

  function updateHealthScore(score) {
    const $num    = $('.dl-score-num');
    const $circle = $('.dl-health-ring');

    if ($num.length) {
      animateNumber($num, parseInt($num.text()) || 0, score);
    }

    if ($circle.length) {
      const circumference = 2 * Math.PI * 52; // r=52
      const offset = circumference - (score / 100) * circumference;
      $circle.css({
        'stroke-dasharray':  circumference,
        'stroke-dashoffset': offset,
        stroke: score >= 80 ? '#00d4aa' : score >= 50 ? '#f59e0b' : '#ef4444',
        transition: 'stroke-dashoffset 1s cubic-bezier(0.4,0,0.2,1), stroke 0.5s',
      });
    }
  }

  function animateNumber($el, from, to, duration = 800) {
    const start = performance.now();
    function update(ts) {
      const elapsed = ts - start;
      const progress = Math.min(elapsed / duration, 1);
      const ease = 1 - Math.pow(1 - progress, 3);
      $el.text(Math.round(from + (to - from) * ease));
      if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
  }

  function updateAlertBadge(count) {
    const $badges = $('.dl-menu-badge, .awaiting-mod');
    if (count > 0) {
      $badges.text(count).show();
    } else {
      $badges.hide();
    }
    // Admin bar count
    $('.dl-bar-count').text(count);
    if (count === 0) {
      $('#wp-admin-bar-designlock-bar').hide();
    }
  }

  function formatDate(dateStr) {
    if (!dateStr) return 'Never';
    const d = new Date(dateStr.replace(' ', 'T'));
    if (isNaN(d)) return dateStr;
    const now  = new Date();
    const diff = Math.floor((now - d) / 1000);
    if (diff < 60)    return 'Just now';
    if (diff < 3600)  return Math.floor(diff / 60) + ' min ago';
    if (diff < 86400) return Math.floor(diff / 3600) + ' hrs ago';
    return d.toLocaleDateString();
  }

  function emptyState(icon, title, desc) {
    return `<div class="dl-empty-state">
      <div class="dl-empty-icon">${icon}</div>
      <div class="dl-empty-title">${title}</div>
      <div class="dl-empty-desc">${desc}</div>
    </div>`;
  }

  // ── TABS ──────────────────────────────────────────────────
  function initTabs() {
    $(document).on('click', '.dl-tab', function () {
      const $tab    = $(this);
      const target  = $tab.data('tab');
      const $parent = $tab.closest('[data-tabs]');

      $parent.find('.dl-tab').removeClass('active');
      $tab.addClass('active');

      $parent.find('[data-tab-content]').addClass('dl-hidden');
      $parent.find(`[data-tab-content="${target}"]`).removeClass('dl-hidden');
    });
  }

  // ── INIT ──────────────────────────────────────────────────
  $(document).ready(function () {
    Toast.init();
    initScan();
    initBaseline();
    initAlerts();
    initSettings();
    initLocks();
    initTabs();

    // Load dashboard data on dashboard page
    if ($('.dl-dashboard-page').length) {
      loadDashboardData();
    }

    // Health ring init
    const $score = $('.dl-score-num');
    if ($score.length) {
      const initScore = parseInt($score.text()) || 100;
      updateHealthScore(initScore);
    }
  });

})(jQuery);
