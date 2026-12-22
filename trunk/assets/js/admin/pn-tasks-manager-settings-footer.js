(function () {
  'use strict';

  // Hide banner image — registered independently so it works even if footer buttons are absent
  var bannerHideBtn = document.getElementById('pn-tasks-manager-banner-hide-btn');
  if (bannerHideBtn) {
    bannerHideBtn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      if (typeof pnTasksManagerSettingsFooter === 'undefined') return;
      if (!confirm(pnTasksManagerSettingsFooter.i18n.confirmHideBanner)) return;

      var wrapper = bannerHideBtn.closest('.pn-tasks-manager-banner-wrapper');
      if (!wrapper) return;

      var overlay = document.createElement('div');
      overlay.className = 'pn-tasks-manager-banner-loader-overlay';
      overlay.innerHTML = '<div class="pn-tasks-manager-waiting pn-tasks-manager-display-block"><div class="pn-tasks-manager-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>';
      wrapper.appendChild(overlay);
      bannerHideBtn.style.display = 'none';

      var fd = new FormData();
      fd.append('action', 'pn_tasks_manager_ajax');
      fd.append('pn_tasks_manager_ajax_type', 'pn_tasks_manager_hide_banner');
      fd.append('pn_tasks_manager_ajax_nonce', pnTasksManagerSettingsFooter.nonce);

      fetch(pnTasksManagerSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res.error_key) {
            wrapper.style.transition = 'opacity 0.3s';
            wrapper.style.opacity = '0';
            setTimeout(function () { wrapper.remove(); }, 300);

            var bannerCheckbox = document.getElementById('pn_tasks_manager_show_banner');
            if (bannerCheckbox) {
              bannerCheckbox.checked = false;
              bannerCheckbox.dispatchEvent(new Event('change', { bubbles: true }));
            }
          } else {
            overlay.remove();
            bannerHideBtn.style.display = '';
          }
        })
        .catch(function () {
          overlay.remove();
          bannerHideBtn.style.display = '';
        });
    });
  }

  var saveBtn = document.getElementById('pn-tasks-manager-settings-save');
  var exportBtn = document.getElementById('pn-tasks-manager-settings-export');
  var importBtn = document.getElementById('pn-tasks-manager-settings-import');
  var fileInput = document.getElementById('pn-tasks-manager-settings-import-file');
  if (!saveBtn) return;

  var menuToggle = document.getElementById('wp-admin-bar-menu-toggle');
  var footer = document.getElementById('pn-tasks-manager-settings-footer');
  if (menuToggle && footer) {
    menuToggle.addEventListener('click', function () {
      setTimeout(function () {
        footer.style.display = document.body.classList.contains('wp-responsive-open') ? 'none' : '';
      }, 0);
    });
  }

  /* Inject save-spinner keyframes */
  var spinStyle = document.createElement('style');
  spinStyle.textContent = '@keyframes pn-tm-save-spin{to{transform:rotate(360deg)}}';
  document.head.appendChild(spinStyle);

  /* Save — dedicated settings endpoint (1.0.125). Posts the form fields
     straight to pn_tasks_manager_settings_save, which saves field by
     field; falls back to the legacy form submit only when the request
     itself fails (transport error or unparseable response). */
  saveBtn.addEventListener('click', function () {
    var form = document.getElementById('pn-tasks-manager-form-setting');
    if (!form) return;
    if (typeof pnTasksManagerSettingsFooter === 'undefined') { jQuery(form).trigger('submit'); return; }

    /* Show loader next to button */
    saveBtn.disabled = true;
    var prev = saveBtn.parentNode.querySelector('.pn-tm-save-loader');
    if (prev) prev.remove();
    var loader = document.createElement('span');
    loader.className = 'pn-tm-save-loader';
    loader.style.cssText = 'display:inline-block;width:18px;height:18px;margin-left:8px;vertical-align:middle;border:2px solid rgba(0,0,0,.15);border-top-color:currentColor;border-radius:50%;animation:pn-tm-save-spin .6s linear infinite;';
    saveBtn.parentNode.insertBefore(loader, saveBtn.nextSibling);

    var done = false;
    function finish() {
      if (done) return;
      done = true;
      saveBtn.disabled = false;
      if (loader.parentNode) loader.remove();
    }
    function legacySubmit() {
      /* Hide loader when the legacy AJAX completes */
      jQuery(document).one('ajaxComplete', finish);
      jQuery(form).trigger('submit');
      setTimeout(finish, 15000);
    }

    var fd;
    try {
      fd = new FormData(form);
    } catch (err) {
      legacySubmit();
      return;
    }
    /* Drop the legacy generic-handler keys; the endpoint reads the
       field names directly. */
    fd.delete('pn_tasks_manager_ajax_keys');
    fd.delete('pn_tasks_manager_ajax_nopriv_type');
    fd.delete('pn_tasks_manager_form_type');
    fd.delete('pn_tasks_manager_form_subtype');
    fd.set('action', 'pn_tasks_manager_ajax');
    fd.set('pn_tasks_manager_ajax_type', 'pn_tasks_manager_settings_save');
    fd.set('pn_tasks_manager_ajax_nonce', pnTasksManagerSettingsFooter.nonce);

    fetch(pnTasksManagerSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        finish();
        var i18n = pnTasksManagerSettingsFooter.i18n;
        if (res.error_key) {
          if (typeof pn_tasks_manager_get_main_message === 'function') pn_tasks_manager_get_main_message(res.error_content || i18n.saveError, 'red');
          return;
        }
        var msg = i18n.savedSuccessfully;
        if (res.skipped && res.skipped.length) {
          msg += ' (' + res.skipped.join(', ') + ')';
        }
        if (typeof pn_tasks_manager_get_main_message === 'function') pn_tasks_manager_get_main_message(msg, 'green');
      })
      .catch(function () {
        legacySubmit();
      });
  });

  exportBtn.addEventListener('click', function () {
    var fd = new FormData();
    fd.append('action', 'pn_tasks_manager_ajax');
    fd.append('pn_tasks_manager_ajax_type', 'pn_tasks_manager_settings_export');
    fd.append('pn_tasks_manager_ajax_nonce', pnTasksManagerSettingsFooter.nonce);
    fetch(pnTasksManagerSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.error_key) { if (typeof pn_tasks_manager_get_main_message === 'function') pn_tasks_manager_get_main_message(pnTasksManagerSettingsFooter.i18n.exportError, 'red'); return; }
        var blob = new Blob([JSON.stringify(res.settings, null, 2)], { type: 'application/json' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'pn-tasks-manager-settings-' + new Date().toISOString().slice(0, 10) + '.json';
        document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
      })
      .catch(function () { if (typeof pn_tasks_manager_get_main_message === 'function') pn_tasks_manager_get_main_message(pnTasksManagerSettingsFooter.i18n.exportError, 'red'); });
  });

  importBtn.addEventListener('click', function () { fileInput.value = ''; fileInput.click(); });

  fileInput.addEventListener('change', function () {
    var file = fileInput.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function (e) {
      var data;
      try { data = JSON.parse(e.target.result); } catch (err) { if (typeof pn_tasks_manager_get_main_message === 'function') pn_tasks_manager_get_main_message(pnTasksManagerSettingsFooter.i18n.invalidFile, 'red'); return; }
      if (!confirm(pnTasksManagerSettingsFooter.i18n.confirmImport)) return;
      var fd = new FormData();
      fd.append('action', 'pn_tasks_manager_ajax');
      fd.append('pn_tasks_manager_ajax_type', 'pn_tasks_manager_settings_import');
      fd.append('pn_tasks_manager_ajax_nonce', pnTasksManagerSettingsFooter.nonce);
      fd.append('settings', JSON.stringify(data));
      fetch(pnTasksManagerSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.error_key) { if (typeof pn_tasks_manager_get_main_message === 'function') pn_tasks_manager_get_main_message(res.error_content || pnTasksManagerSettingsFooter.i18n.importError, 'red'); return; }
          if (typeof pn_tasks_manager_get_main_message === 'function') pn_tasks_manager_get_main_message(pnTasksManagerSettingsFooter.i18n.importSuccess, 'green');
          setTimeout(function () { location.reload(); }, 1500);
        })
        .catch(function () { if (typeof pn_tasks_manager_get_main_message === 'function') pn_tasks_manager_get_main_message(pnTasksManagerSettingsFooter.i18n.importError, 'red'); });
    };
    reader.readAsText(file);
  });

  // -- Recommended plugins --------------------------------------------------

  var rpBtn   = document.getElementById('pn-tasks-manager-settings-recommended');
  var rpPopup = document.getElementById('pn-tasks-manager-recommended-plugins');

  if (rpBtn && rpPopup) {
    rpBtn.addEventListener('click', function () {
      if (window.PN_TASKS_MANAGER_Popups) {
        PN_TASKS_MANAGER_Popups.open('pn-tasks-manager-recommended-plugins');
      }
    });

    rpPopup.addEventListener('click', function (e) {
      var installBtn  = e.target.closest('.pn-tasks-manager-rp-install');
      var activateBtn = e.target.closest('.pn-tasks-manager-rp-activate');

      if (installBtn)  handleRpInstall(installBtn);
      if (activateBtn) handleRpActivate(activateBtn);
    });
  }

  function handleRpInstall(btn) {
    var slug      = btn.getAttribute('data-slug');
    var card      = btn.closest('.pn-tasks-manager-rp-card');
    var actionDiv = card.querySelector('.pn-tasks-manager-rp-action');
    var i18n      = pnTasksManagerSettingsFooter.i18n;

    btn.disabled    = true;
    btn.textContent = i18n.installing;

    var fd = new FormData();
    fd.append('action', 'pn_tasks_manager_ajax');
    fd.append('pn_tasks_manager_ajax_type', 'pn_tm_install_plugin');
    fd.append('pn_tasks_manager_ajax_nonce', pnTasksManagerSettingsFooter.nonce);
    fd.append('slug', slug);

    fetch(pnTasksManagerSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.error_key) {
          btn.disabled    = false;
          btn.textContent = 'Install';
          if (typeof pn_tasks_manager_get_main_message === 'function') {
            pn_tasks_manager_get_main_message(res.error_content || i18n.installError, 'red');
          }
          return;
        }
        actionDiv.innerHTML = '<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-rp-activate" data-slug="' + slug + '">' + i18n.activate + '</button>';
        updateRpBadge(-1);
      })
      .catch(function () {
        btn.disabled    = false;
        btn.textContent = 'Install';
        if (typeof pn_tasks_manager_get_main_message === 'function') {
          pn_tasks_manager_get_main_message(i18n.installError, 'red');
        }
      });
  }

  function handleRpActivate(btn) {
    var slug      = btn.getAttribute('data-slug');
    var card      = btn.closest('.pn-tasks-manager-rp-card');
    var actionDiv = card.querySelector('.pn-tasks-manager-rp-action');
    var i18n      = pnTasksManagerSettingsFooter.i18n;

    btn.disabled    = true;
    btn.textContent = i18n.activating;

    var fd = new FormData();
    fd.append('action', 'pn_tasks_manager_ajax');
    fd.append('pn_tasks_manager_ajax_type', 'pn_tm_activate_plugin');
    fd.append('pn_tasks_manager_ajax_nonce', pnTasksManagerSettingsFooter.nonce);
    fd.append('slug', slug);

    fetch(pnTasksManagerSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.error_key) {
          btn.disabled    = false;
          btn.textContent = i18n.activate;
          if (typeof pn_tasks_manager_get_main_message === 'function') {
            pn_tasks_manager_get_main_message(res.error_content || i18n.activateError, 'red');
          }
          return;
        }
        actionDiv.innerHTML = '<span class="pn-tasks-manager-rp-active-badge">' + i18n.active + '</span>';
        var settingsUrl = (pnTasksManagerSettingsFooter.settingsPages || {})[slug];
        if (settingsUrl) {
          window.open(settingsUrl, '_blank');
        }
      })
      .catch(function () {
        btn.disabled    = false;
        btn.textContent = i18n.activate;
        if (typeof pn_tasks_manager_get_main_message === 'function') {
          pn_tasks_manager_get_main_message(i18n.activateError, 'red');
        }
      });
  }

  function updateRpBadge(delta) {
    var badge = document.querySelector('.pn-tasks-manager-rp-badge');
    if (!badge) return;
    var count = parseInt(badge.textContent, 10) + delta;
    if (count <= 0) {
      badge.remove();
    } else {
      badge.textContent = count;
    }
  }
})();
