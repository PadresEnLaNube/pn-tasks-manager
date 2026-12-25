/**
 * PN Tasks Manager - Shortcode Configuration
 *
 * Handles the shortcode configuration popup for administrators
 *
 * @package PN_TASKS_MANAGER
 * @since 1.0.62
 */

(function($) {
  'use strict';

  // Open configuration popup
  $(document).on('click', '.pn-tasks-manager-shortcode-config-edit-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();

    const $btn = $(this);
    const shortcodeId = $btn.data('shortcode-id');
    const shortcodeType = $btn.data('shortcode-type');
    const config = $btn.data('config');

    openConfigPopup(shortcodeId, shortcodeType, config);
  });

  // Close (header button, overlay, ESC) is handled by the plugin popup
  // system; resetConfigPopup runs as its afterClose callback.

  // Select image button
  $(document).on('click', '.pn-tasks-manager-shortcode-config-select-image', function(e) {
    e.preventDefault();
    openImagePicker();
  });

  // Remove image button
  $(document).on('click', '.pn-tasks-manager-shortcode-config-remove-image', function(e) {
    e.preventDefault();
    removeImage();
  });

  // Save configuration
  $(document).on('click', '.pn-tasks-manager-shortcode-config-save-btn', function(e) {
    e.preventDefault();
    saveConfiguration();
  });

  // Calendar forecast: the value cap follows the selected mode
  // (or the inherited global mode); the placeholder is the inherited
  // global value, shown only while inheriting.
  function updateCalendarRangeField() {
    var gd = (pnTasksManagerShortcodeConfig && pnTasksManagerShortcodeConfig.globalDefaults) || {};
    var i18n = (pnTasksManagerShortcodeConfig && pnTasksManagerShortcodeConfig.i18n) || {};
    var selected = $('#pn-tasks-manager-shortcode-config-calendar-range-mode').val();
    var mode = selected || gd.custom_calendar_range_mode || 'months';
    var $value = $('#pn-tasks-manager-shortcode-config-calendar-range-value');
    $value.attr('max', mode === 'months' ? 12 : 365);
    $value.attr('placeholder', selected
      ? '' : String(gd.custom_calendar_range_value === undefined ? '' : gd.custom_calendar_range_value));
    // The number always says its unit: label and help follow the selector.
    var $wrapper = $value.closest('.pn-tasks-manager-input-wrapper');
    $wrapper.find('label').first().text(mode === 'days'
      ? (i18n.numberOfDaysToShow || 'Number of days to show')
      : (i18n.numberOfMonthsToShow || 'Number of months to show'));
    $wrapper.find('.pn-tasks-manager-field-description-visible small').first().text(mode === 'days'
      ? (i18n.rangeDaysHelp || '')
      : (i18n.rangeMonthsHelp || ''));
  }
  $(document).on('change', '#pn-tasks-manager-shortcode-config-calendar-range-mode', updateCalendarRangeField);

  // Toggle admin email field visibility
  $(document).on('change', '#pn-tasks-manager-shortcode-config-notify-admin-email', function() {
    if ($(this).is(':checked')) {
      $('.pn-tasks-manager-shortcode-config-admin-email-field').show();
    } else {
      $('.pn-tasks-manager-shortcode-config-admin-email-field').hide();
    }
  });

  /**
   * Set or update a small global-hint label below a checkbox toggle
   */
  function setGlobalHint(inputId, text) {
    var $input = $('#' + inputId);
    // pn-booking-popup-forms-woo-selector-20261220: fields now come from the Forms class wrapper.
    var $group = $input.closest('.pn-tasks-manager-input-wrapper, .pn-tasks-manager-form-group');
    var $hint = $group.find('.pn-tasks-manager-global-hint');
    if (!text) {
      $hint.remove();
      return;
    }
    if ($hint.length === 0) {
      $hint = $('<span class="pn-tasks-manager-global-hint"></span>');
      var $anchor = $group.find('.pn-tasks-manager-input-field, .pn-tasks-manager-form-group-checkbox').first();
      if ($anchor.length) { $anchor.after($hint); } else { $group.append($hint); }
    }
    $hint.text(text);
  }

  /**
   * Set content on a Trumbowyg editor or fallback to textarea
   */
  function setEditorContent(id, content) {
    var $el = $('#' + id);
    if ($el.data('trumbowyg')) {
      $el.trumbowyg('html', content || '');
    } else {
      $el.val(content || '');
    }
  }

  /**
   * Get content from a Trumbowyg editor or fallback to textarea
   */
  function getEditorContent(id) {
    var $el = $('#' + id);
    if ($el.data('trumbowyg')) {
      return $el.trumbowyg('html');
    }
    return $el.val();
  }

  /**
   * Open configuration popup
   */
  function openConfigPopup(shortcodeId, shortcodeType, config) {
    const $popup = $('#pn-tasks-manager-shortcode-config-popup');

    if ($popup.length === 0) {
      return;
    }

    // Set form values
    $('#pn-tasks-manager-shortcode-config-id').val(shortcodeId);
    $('#pn-tasks-manager-shortcode-config-type').val(shortcodeType);
    $('#pn-tasks-manager-shortcode-config-title').val(config.title || '');
    setEditorContent('pn-tasks-manager-shortcode-config-description', config.description);
    $('#pn-tasks-manager-shortcode-config-image-id').val(config.image_id || 0);
    $('#pn-tasks-manager-shortcode-config-image-url').val(config.image_url || '');

    // Show/hide booking-specific fields
    if (shortcodeType === 'booking') {
      $('.pn-tasks-manager-shortcode-config-booking-field').show();
      $('.pn-tasks-manager-shortcode-config-switch-field').css('display', 'flex');

      // Global defaults for placeholder hints
      var gd = (pnTasksManagerShortcodeConfig && pnTasksManagerShortcodeConfig.globalDefaults) || {};
      var i18n = (pnTasksManagerShortcodeConfig && pnTasksManagerShortcodeConfig.i18n) || {};

      // Helper: the placeholder is the inherited global value itself,
      // shown directly in the empty field.
      function globalPlaceholder(val) {
        if (val === undefined || val === null || val === '') return '';
        return String(val);
      }

      // Helper: check if a value is "truthy enabled"
      function isEnabled(val) {
        return val === '1' || val === 1 || val === true || val === 'on';
      }

      // Helper: returns the global hint label for a checkbox
      function globalCheckboxHint(globalVal) {
        return isEnabled(globalVal) ? (i18n.globalEnabled || 'Global: enabled') : (i18n.globalDisabled || 'Global: disabled');
      }

      // Set booking-specific values
      setEditorContent('pn-tasks-manager-shortcode-config-welcome-message', config.welcome_message);
      setEditorContent('pn-tasks-manager-shortcode-config-success-message', config.success_message);
      $('#pn-tasks-manager-shortcode-config-timezone').val(config.timezone || '');

      // Set checkbox values for new fields
      $('#pn-tasks-manager-shortcode-config-show-timezone').prop('checked', isEnabled(config.show_timezone_selector));
      $('#pn-tasks-manager-shortcode-config-require-approval').prop('checked', isEnabled(config.require_approval));
      $('#pn-tasks-manager-shortcode-config-notify-admin-email').prop('checked', isEnabled(config.notify_admin_email));
      $('#pn-tasks-manager-shortcode-config-admin-email').val(config.admin_email || '');
      $('#pn-tasks-manager-shortcode-config-owner').val(config.owner_user_id || 0);
      $('#pn-tasks-manager-shortcode-config-intake').prop('checked', isEnabled(config.intake_enabled));
      // Personal calendar sync: secrets are only ever masked here.
      var extMask = '\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022';
      $('#pn-tasks-manager-shortcode-config-external-calendar-mode').val(config.external_calendar_mode || '');
      $('#pn-tasks-manager-shortcode-config-external-calendar-ical-url').val(isEnabled(config.external_calendar_ical_configured) ? extMask : '');
      $('#pn-tasks-manager-shortcode-config-external-calendar-caldav-url').val(isEnabled(config.external_calendar_caldav_configured) ? extMask : '');
      $('#pn-tasks-manager-shortcode-config-external-calendar-caldav-username').val(config.external_calendar_caldav_username || '');
      $('#pn-tasks-manager-shortcode-config-external-calendar-caldav-password').val(isEnabled(config.external_calendar_password_configured) ? extMask : '');
      var extStatus = '';
      if (config.external_calendar_last_success) {
        extStatus = (i18n.extLastSynced || 'Last synced %1$s, %2$d busy periods cached for this calendar.')
          .replace('%1$s', new Date(config.external_calendar_last_success * 1000).toLocaleString())
          .replace('%2$d', config.external_calendar_event_count || 0);
      } else {
        extStatus = i18n.extNotSynced || 'Not synced yet. Save and the first sync runs within about a minute.';
      }
      if (config.external_calendar_last_error) {
        extStatus += ' ' + (i18n.extLastError || 'Last error: %s.').replace('%s', config.external_calendar_last_error);
      }
      $('#pn-tasks-manager-shortcode-config-external-calendar-status').text(extStatus);
      toggleExternalCalendarFields();
      // Booking-rule overrides: '' inherits the global setting and
      // '0' is a real override, so do not use || fallbacks here.
      $('#pn-tasks-manager-shortcode-config-buffer-before').val(config.custom_buffer_before === undefined || config.custom_buffer_before === null ? '' : config.custom_buffer_before);
      $('#pn-tasks-manager-shortcode-config-buffer-after').val(config.custom_buffer_after === undefined || config.custom_buffer_after === null ? '' : config.custom_buffer_after);
      $('#pn-tasks-manager-shortcode-config-min-notice').val(config.custom_min_notice_hours === undefined || config.custom_min_notice_hours === null ? '' : config.custom_min_notice_hours);
      $('#pn-tasks-manager-shortcode-config-max-advance').val(config.custom_max_advance_days === undefined || config.custom_max_advance_days === null ? '' : config.custom_max_advance_days);
      $('#pn-tasks-manager-shortcode-config-calendar-range-mode').val(config.custom_calendar_range_mode || '');
      $('#pn-tasks-manager-shortcode-config-calendar-range-value').val(config.custom_calendar_range_value === undefined || config.custom_calendar_range_value === null ? '' : config.custom_calendar_range_value);
      updateCalendarRangeField();

      // Set global placeholders on text/number fields: each empty
      // field shows the inherited global value directly.
      $('#pn-tasks-manager-shortcode-config-admin-email').attr('placeholder', globalPlaceholder(gd.admin_email) || 'admin@example.com');
      $('#pn-tasks-manager-shortcode-config-buffer-before').attr('placeholder', globalPlaceholder(gd.custom_buffer_before));
      $('#pn-tasks-manager-shortcode-config-buffer-after').attr('placeholder', globalPlaceholder(gd.custom_buffer_after));
      $('#pn-tasks-manager-shortcode-config-min-notice').attr('placeholder', globalPlaceholder(gd.custom_min_notice_hours));
      $('#pn-tasks-manager-shortcode-config-max-advance').attr('placeholder', globalPlaceholder(gd.custom_max_advance_days));

      // Show/hide admin email field based on checkbox
      if (isEnabled(config.notify_admin_email)) {
        $('.pn-tasks-manager-shortcode-config-admin-email-field').show();
      } else {
        $('.pn-tasks-manager-shortcode-config-admin-email-field').hide();
      }

      // Set custom slots values with global placeholders
      $('#pn-tasks-manager-shortcode-config-custom-slots').prop('checked', isEnabled(config.custom_slots_enabled));
      $('#pn-tasks-manager-shortcode-config-custom-duration').val(config.custom_duration || '');
      $('#pn-tasks-manager-shortcode-config-custom-duration').attr('placeholder', globalPlaceholder(gd.custom_duration || 60));
      $('#pn-tasks-manager-shortcode-config-custom-breaks').prop('checked', isEnabled(config.custom_breaks_enabled));
      $('#pn-tasks-manager-shortcode-config-custom-break-duration').val(config.custom_break_duration || '');
      $('#pn-tasks-manager-shortcode-config-custom-break-duration').attr('placeholder', globalPlaceholder(gd.custom_break_duration || 15));

      // Global hint labels on checkboxes
      setGlobalHint('pn-tasks-manager-shortcode-config-custom-slots', globalCheckboxHint(gd.custom_slots_enabled));
      setGlobalHint('pn-tasks-manager-shortcode-config-custom-breaks', globalCheckboxHint(gd.custom_breaks_enabled));

      // Show/hide custom slots fields
      if (isEnabled(config.custom_slots_enabled)) {
        $('.pn-tasks-manager-shortcode-config-custom-slots-fields').show();
      } else {
        $('.pn-tasks-manager-shortcode-config-custom-slots-fields').hide();
      }

      // Show/hide break duration field
      if (isEnabled(config.custom_breaks_enabled)) {
        $('.pn-tasks-manager-shortcode-config-custom-break-duration-field').show();
      } else {
        $('.pn-tasks-manager-shortcode-config-custom-break-duration-field').hide();
      }

      // Load custom timeslots schedule (per-instance or global fallback)
      loadCustomSchedule(config.custom_timeslots, gd.custom_timeslots);

      // Payment: inherit / require / never, product from the
      // selector, price extracted from the selected option.
      var paymentValue = (config.payment_enabled === '1' || config.payment_enabled === 1 || config.payment_enabled === true) ? '1'
        : (config.payment_enabled === '0' || config.payment_enabled === 0 ? '0' : '');
      $('#pn-tasks-manager-shortcode-config-payment-enabled').val(paymentValue);
      var productValue = (config.payment_product_id === undefined || config.payment_product_id === null || config.payment_product_id === '')
        ? '' : String(config.payment_product_id);
      var $product = $('#pn-tasks-manager-shortcode-config-payment-product-id');
      if (productValue !== '' && productValue !== '0' && $product.find('option[value="' + productValue + '"]').length === 0) {
        var unavailable = (i18n.productUnavailable || 'Product #%s (unavailable)').replace('%s', productValue);
        $product.append($('<option></option>').val(productValue).text(unavailable));
      }
      $product.val(productValue);
      updatePaymentPrice();
      setGlobalHint('pn-tasks-manager-shortcode-config-payment-enabled', globalCheckboxHint(gd.payment_enabled));
      setGlobalHint('pn-tasks-manager-shortcode-config-require-approval', globalCheckboxHint(gd.require_approval));
      setGlobalHint('pn-tasks-manager-shortcode-config-notify-admin-email', globalCheckboxHint(gd.notify_admin_email));
      togglePaymentFields();
    } else {
      $('.pn-tasks-manager-shortcode-config-booking-field').hide();
    }

    // Update image preview
    if (config.image_url) {
      updateImagePreview(config.image_url);
    } else {
      removeImage();
    }

    // Show through the plugin popup system (fixed header/footer).
    PN_TASKS_MANAGER_Popups.open($popup, { afterClose: resetConfigPopup });

    // Hide message
    $('#pn-tasks-manager-shortcode-config-message').hide();
  }

  /**
   * Close configuration popup
   */
  function closeConfigPopup() {
    PN_TASKS_MANAGER_Popups.close('#pn-tasks-manager-shortcode-config-popup');
  }

  function resetConfigPopup() {

    // Reset form and editors
    setEditorContent('pn-tasks-manager-shortcode-config-description', '');
    setEditorContent('pn-tasks-manager-shortcode-config-welcome-message', '');
    setEditorContent('pn-tasks-manager-shortcode-config-success-message', '');

    // Reset checkboxes
    $('#pn-tasks-manager-shortcode-config-show-timezone').prop('checked', false);
    $('#pn-tasks-manager-shortcode-config-require-approval').prop('checked', false);
    $('#pn-tasks-manager-shortcode-config-notify-admin-email').prop('checked', false);
    $('#pn-tasks-manager-shortcode-config-admin-email').val('');
    $('.pn-tasks-manager-shortcode-config-admin-email-field').hide();

    // Reset custom slots fields
    $('#pn-tasks-manager-shortcode-config-custom-slots').prop('checked', false);
    $('#pn-tasks-manager-shortcode-config-custom-breaks').prop('checked', false);
    $('.pn-tasks-manager-shortcode-config-custom-slots-fields').hide();
    $('.pn-tasks-manager-shortcode-config-custom-break-duration-field').hide();
    $('#pn-tasks-manager-shortcode-config-custom-timeslots').val('');

    // Reset payment fields
    $('#pn-tasks-manager-shortcode-config-payment-enabled').val('');
    $('#pn-tasks-manager-shortcode-config-payment-price').val('');
    $('#pn-tasks-manager-shortcode-config-payment-product-id').val('');
    $('.pn-tasks-manager-shortcode-config-payment-fields').hide();

    // Remove global hint labels
    $('.pn-tasks-manager-global-hint').remove();

    $('#pn-tasks-manager-shortcode-config-form')[0].reset();
    removeImage();
  }

  /**
   * Open image picker using a native file input and AJAX upload
   */
  function openImagePicker() {
    var $fileInput = $('#pn-tasks-manager-shortcode-config-file-input');

    if (!$fileInput.length) {
      $fileInput = $('<input type="file" id="pn-tasks-manager-shortcode-config-file-input" accept="image/*" style="display:none;" aria-label="Upload image">');
      $('body').append($fileInput);

      $fileInput.on('change', function() {
        var file = this.files[0];
        if (!file) return;

        var formData = new FormData();
        formData.append('action', 'pn_tasks_manager_ajax');
        formData.append('pn_tasks_manager_ajax_type', 'upload_shortcode_image');
        formData.append('pn_tasks_manager_ajax_nonce', pnTasksManagerShortcodeConfig.nonce);
        formData.append('file', file);

        var $btn = $('.pn-tasks-manager-shortcode-config-select-image');
        $btn.prop('disabled', true);

        $.ajax({
          url: pnTasksManagerShortcodeConfig.ajaxUrl,
          type: 'POST',
          data: formData,
          processData: false,
          contentType: false,
          dataType: 'json',
          success: function(response) {
            if (response && response.success) {
              $('#pn-tasks-manager-shortcode-config-image-id').val(response.attachment_id);
              $('#pn-tasks-manager-shortcode-config-image-url').val(response.url);
              updateImagePreview(response.url);
            }
          },
          complete: function() {
            $btn.prop('disabled', false);
          }
        });

        // Reset so the same file can be selected again
        $fileInput.val('');
      });
    }

    $fileInput.trigger('click');
  }

  /**
   * Update image preview
   */
  function updateImagePreview(imageUrl) {
    const $preview = $('#pn-tasks-manager-shortcode-config-image-preview');
    const $img = $preview.find('img');
    const $noImage = $preview.find('.pn-tasks-manager-shortcode-config-no-image');

    $img.attr('src', imageUrl).show();
    $noImage.hide();
    $('.pn-tasks-manager-shortcode-config-remove-image').show();
  }

  /**
   * Remove image
   */
  function removeImage() {
    const $preview = $('#pn-tasks-manager-shortcode-config-image-preview');
    const $img = $preview.find('img');
    const $noImage = $preview.find('.pn-tasks-manager-shortcode-config-no-image');

    $('#pn-tasks-manager-shortcode-config-image-id').val(0);
    $('#pn-tasks-manager-shortcode-config-image-url').val('');

    $img.attr('src', '').hide();
    $noImage.show();
    $('.pn-tasks-manager-shortcode-config-remove-image').hide();
  }

  /**
   * Save configuration
   */
  function saveConfiguration() {
    const $btn = $('.pn-tasks-manager-shortcode-config-save-btn');
    const $message = $('#pn-tasks-manager-shortcode-config-message');

    const formData = {
      action: 'pn_tasks_manager_ajax',
      pn_tasks_manager_ajax_type: 'save_shortcode_config',
      pn_tasks_manager_ajax_nonce: pnTasksManagerShortcodeConfig.nonce,
      shortcode_id: $('#pn-tasks-manager-shortcode-config-id').val(),
      shortcode_type: $('#pn-tasks-manager-shortcode-config-type').val(),
      title: $('#pn-tasks-manager-shortcode-config-title').val(),
      description: getEditorContent('pn-tasks-manager-shortcode-config-description'),
      image_id: $('#pn-tasks-manager-shortcode-config-image-id').val(),
      image_url: $('#pn-tasks-manager-shortcode-config-image-url').val(),
      welcome_message: getEditorContent('pn-tasks-manager-shortcode-config-welcome-message'),
      success_message: getEditorContent('pn-tasks-manager-shortcode-config-success-message'),
      timezone: $('#pn-tasks-manager-shortcode-config-timezone').val(),
      show_timezone_selector: $('#pn-tasks-manager-shortcode-config-show-timezone').is(':checked') ? '1' : '',
      require_approval: $('#pn-tasks-manager-shortcode-config-require-approval').is(':checked') ? '1' : '',
      notify_admin_email: $('#pn-tasks-manager-shortcode-config-notify-admin-email').is(':checked') ? '1' : '',
      admin_email: $('#pn-tasks-manager-shortcode-config-admin-email').val(),
      owner_user_id: $('#pn-tasks-manager-shortcode-config-owner').val(),
      intake_enabled: $('#pn-tasks-manager-shortcode-config-intake').is(':checked') ? '1' : '',
      custom_slots_enabled: $('#pn-tasks-manager-shortcode-config-custom-slots').is(':checked') ? '1' : '',
      custom_duration: $('#pn-tasks-manager-shortcode-config-custom-duration').val(),
      custom_breaks_enabled: $('#pn-tasks-manager-shortcode-config-custom-breaks').is(':checked') ? '1' : '',
      custom_break_duration: $('#pn-tasks-manager-shortcode-config-custom-break-duration').val(),
      custom_timeslots: collectCustomSchedule(),
      custom_buffer_before: $('#pn-tasks-manager-shortcode-config-buffer-before').val(),
      custom_buffer_after: $('#pn-tasks-manager-shortcode-config-buffer-after').val(),
      custom_min_notice_hours: $('#pn-tasks-manager-shortcode-config-min-notice').val(),
      custom_max_advance_days: $('#pn-tasks-manager-shortcode-config-max-advance').val(),
      custom_calendar_range_mode: $('#pn-tasks-manager-shortcode-config-calendar-range-mode').val(),
      custom_calendar_range_value: $('#pn-tasks-manager-shortcode-config-calendar-range-value').val(),
      external_calendar_mode: $('#pn-tasks-manager-shortcode-config-external-calendar-mode').val(),
      external_calendar_ical_url: $('#pn-tasks-manager-shortcode-config-external-calendar-ical-url').val(),
      external_calendar_caldav_url: $('#pn-tasks-manager-shortcode-config-external-calendar-caldav-url').val(),
      external_calendar_caldav_username: $('#pn-tasks-manager-shortcode-config-external-calendar-caldav-username').val(),
      external_calendar_caldav_password: $('#pn-tasks-manager-shortcode-config-external-calendar-caldav-password').val(),
      payment_enabled: $('#pn-tasks-manager-shortcode-config-payment-enabled').val(),
      payment_product_id: $('#pn-tasks-manager-shortcode-config-payment-product-id').val()
    };

    $btn.prop('disabled', true);
    $message.hide();

    $.ajax({
      url: pnTasksManagerShortcodeConfig.ajaxUrl,
      type: 'POST',
      data: formData,
      dataType: 'json',
      success: function(response) {
        if (response && response.success) {
          $message
            .removeClass('pn-tasks-manager-color-red')
            .addClass('pn-tasks-manager-color-green')
            .html('<i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">check_circle</i> ' + pnTasksManagerShortcodeConfig.i18n.saved)
            .fadeIn();

          // Update the button data with new config
          const $editBtn = $(`.pn-tasks-manager-shortcode-config-edit-btn[data-shortcode-id="${formData.shortcode_id}"]`);
          if ($editBtn.length) {
            $editBtn.data('config', {
              title: formData.title,
              description: formData.description,
              image_id: formData.image_id,
              image_url: formData.image_url,
              welcome_message: formData.welcome_message,
              success_message: formData.success_message,
              timezone: formData.timezone,
              show_timezone_selector: formData.show_timezone_selector,
              require_approval: formData.require_approval,
              notify_admin_email: formData.notify_admin_email,
              admin_email: formData.admin_email,
              owner_user_id: formData.owner_user_id,
              intake_enabled: formData.intake_enabled,
              custom_slots_enabled: formData.custom_slots_enabled,
              custom_duration: formData.custom_duration,
              custom_breaks_enabled: formData.custom_breaks_enabled,
              custom_break_duration: formData.custom_break_duration,
              custom_timeslots: formData.custom_timeslots,
              custom_buffer_before: formData.custom_buffer_before,
              custom_buffer_after: formData.custom_buffer_after,
              custom_min_notice_hours: formData.custom_min_notice_hours,
              custom_max_advance_days: formData.custom_max_advance_days,
              custom_calendar_range_mode: formData.custom_calendar_range_mode,
              custom_calendar_range_value: formData.custom_calendar_range_value,
              external_calendar_mode: formData.external_calendar_mode,
              external_calendar_ical_configured: formData.external_calendar_ical_url ? '1' : '',
              external_calendar_caldav_configured: formData.external_calendar_caldav_url ? '1' : '',
              external_calendar_caldav_username: formData.external_calendar_caldav_username,
              external_calendar_password_configured: formData.external_calendar_caldav_password ? '1' : '',
              payment_enabled: formData.payment_enabled,
              payment_product_id: formData.payment_product_id
            });
          }

          // Reload page after a short delay to show updated content
          setTimeout(function() {
            window.location.reload();
          }, 1500);
        } else {
          $message
            .removeClass('pn-tasks-manager-color-green')
            .addClass('pn-tasks-manager-color-red')
            .html('<i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">error</i> ' + (response.message || pnTasksManagerShortcodeConfig.i18n.error))
            .fadeIn();
        }
      },
      error: function() {
        $message
          .removeClass('pn-tasks-manager-color-green')
          .addClass('pn-tasks-manager-color-red')
          .html('<i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">error</i> ' + pnTasksManagerShortcodeConfig.i18n.error)
          .fadeIn();
      },
      complete: function() {
        $btn.prop('disabled', false);
      }
    });
  }

  // Payment fields show when payment applies: required here, or
  // inherited and enabled globally.
  function togglePaymentFields() {
    var value = $('#pn-tasks-manager-shortcode-config-payment-enabled').val();
    var gd = (pnTasksManagerShortcodeConfig && pnTasksManagerShortcodeConfig.globalDefaults) || {};
    var applies = value === '1' || (value === '' && (gd.payment_enabled === '1' || gd.payment_enabled === 'on'));
    $('.pn-tasks-manager-shortcode-config-payment-fields').toggle(!!applies);
  }

  // Price comes from the selected product option (WooCommerce).
  function updatePaymentPrice() {
    var $option = $('#pn-tasks-manager-shortcode-config-payment-product-id option:selected');
    var price = $option.attr('data-price-html') || $option.attr('data-price') || '';
    $('#pn-tasks-manager-shortcode-config-payment-price').val(price);
  }

  // Personal calendar fields only apply in personal mode.
  function toggleExternalCalendarFields() {
    var personal = $('#pn-tasks-manager-shortcode-config-external-calendar-mode').val() === 'personal';
    $('.pn-tasks-manager-shortcode-config-external-fields').toggle(!!personal);
  }
  $(document).on('change', '#pn-tasks-manager-shortcode-config-external-calendar-mode', toggleExternalCalendarFields);
  $(document).on('change', '#pn-tasks-manager-shortcode-config-payment-enabled', togglePaymentFields);
  $(document).on('change', '#pn-tasks-manager-shortcode-config-payment-product-id', updatePaymentPrice);

  // Toggle custom slots fields visibility
  $(document).on('change', '#pn-tasks-manager-shortcode-config-custom-slots', function() {
    if ($(this).is(':checked')) {
      $('.pn-tasks-manager-shortcode-config-custom-slots-fields').show();
    } else {
      $('.pn-tasks-manager-shortcode-config-custom-slots-fields').hide();
    }
  });

  // Toggle break duration field
  $(document).on('change', '#pn-tasks-manager-shortcode-config-custom-breaks', function() {
    if ($(this).is(':checked')) {
      $('.pn-tasks-manager-shortcode-config-custom-break-duration-field').show();
    } else {
      $('.pn-tasks-manager-shortcode-config-custom-break-duration-field').hide();
    }
  });

  // Day key of a schedule element: data-day when present, otherwise
  // derived from the day checkbox id (...-custom-schedule-day-<day>).
  // The Forms html field passes through wp_kses, which used to strip
  // data-day and break loading/toggling/collecting the schedule.
  var PN_TASKS_MANAGER_DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
  function scheduleDayKey($el) {
    var day = $el.data('day') || $el.closest('.pn-tasks-manager-custom-schedule-day').data('day');
    if (day) return day;
    var $check = $el.hasClass('pn-tasks-manager-custom-schedule-day-enabled')
      ? $el
      : $el.closest('.pn-tasks-manager-custom-schedule-day').find('.pn-tasks-manager-custom-schedule-day-enabled');
    var id = $check.attr('id') || '';
    var match = id.match(/custom-schedule-day-([a-z]+)$/);
    return match ? match[1] : '';
  }
  function scheduleDayContainer(day) {
    var $day = $('.pn-tasks-manager-custom-schedule-day[data-day="' + day + '"]');
    if (!$day.length) {
      $day = $('#pn-tasks-manager-shortcode-config-custom-schedule-day-' + day)
        .closest('.pn-tasks-manager-custom-schedule-day');
    }
    return $day;
  }

  // Toggle day slots visibility
  $(document).on('change', '.pn-tasks-manager-custom-schedule-day-enabled', function() {
    var $day = $(this).closest('.pn-tasks-manager-custom-schedule-day');
    var $slots = $day.find('.pn-tasks-manager-custom-schedule-day-slots');
    if ($(this).is(':checked')) {
      $slots.show();
      // Add a default slot if empty
      if ($day.find('.pn-tasks-manager-custom-schedule-slot').length === 0) {
        addScheduleSlot(scheduleDayKey($(this)), '09:00', '17:00');
      }
    } else {
      $slots.hide();
    }
    updateCustomTimeslotsField();
  });

  // Add time slot
  $(document).on('click', '.pn-tasks-manager-custom-schedule-add-slot', function() {
    var day = scheduleDayKey($(this));
    addScheduleSlot(day, '09:00', '17:00');
    updateCustomTimeslotsField();
  });

  // Remove time slot
  $(document).on('click', '.pn-tasks-manager-custom-schedule-remove-slot', function() {
    $(this).closest('.pn-tasks-manager-custom-schedule-slot').remove();
    updateCustomTimeslotsField();
  });

  // Update hidden field on time change
  $(document).on('change', '.pn-tasks-manager-custom-schedule-start, .pn-tasks-manager-custom-schedule-end', function() {
    updateCustomTimeslotsField();
  });

  function addScheduleSlot(day, startTime, endTime) {
    var $slotList = $('.pn-tasks-manager-custom-schedule-slot-list[data-day="' + day + '"]');
    if (!$slotList.length) {
      $slotList = scheduleDayContainer(day).find('.pn-tasks-manager-custom-schedule-slot-list');
    }
    var html = '<div class="pn-tasks-manager-custom-schedule-slot" style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">';
    html += '<input type="time" aria-label="Start time" class="pn-tasks-manager-custom-schedule-start pn-tasks-manager-field pn-tasks-manager-input" value="' + startTime + '" style="width: auto;">';
    html += '<span>-</span>';
    html += '<input type="time" aria-label="End time" class="pn-tasks-manager-custom-schedule-end pn-tasks-manager-field pn-tasks-manager-input" value="' + endTime + '" style="width: auto;">';
    html += '<button type="button" aria-label="Remove time slot" class="pn-tasks-manager-custom-schedule-remove-slot" style="border: none; background: none; cursor: pointer; color: #999; padding: 4px;"><i class="material-icons-outlined" style="font-size: 18px;">close</i></button>';
    html += '</div>';
    $slotList.append(html);
  }

  function loadCustomSchedule(timeslotsJson, fallbackJson) {
    // Reset all days
    $('.pn-tasks-manager-custom-schedule-day-enabled').prop('checked', false);
    $('.pn-tasks-manager-custom-schedule-day-slots').hide();
    $('.pn-tasks-manager-custom-schedule-slot-list').empty();

    function parseSchedule(json) {
      if (!json) return null;
      try {
        var parsed = typeof json === 'string' ? JSON.parse(json) : json;
      } catch (e) {
        return null;
      }
      if (!parsed || typeof parsed !== 'object') return null;
      // A schedule saved while data-day was stripped has no valid day
      // keys ({"undefined": ...}); treat it as missing so the global
      // schedule shows instead of an empty one.
      var hasValidDay = PN_TASKS_MANAGER_DAYS.some(function(d) {
        return Object.prototype.hasOwnProperty.call(parsed, d);
      });
      return hasValidDay ? parsed : null;
    }

    var timeslots = parseSchedule(timeslotsJson) || parseSchedule(fallbackJson);
    if (!timeslots) return;

    for (var day in timeslots) {
      if (!timeslots.hasOwnProperty(day)) continue;
      if (PN_TASKS_MANAGER_DAYS.indexOf(day) === -1) continue;
      var dayConfig = timeslots[day] || {};

      if (dayConfig.enabled === true || dayConfig.enabled === 1 || dayConfig.enabled === '1' || dayConfig.enabled === 'on') {
        var $day = scheduleDayContainer(day);
        $day.find('.pn-tasks-manager-custom-schedule-day-enabled').prop('checked', true);
        $day.find('.pn-tasks-manager-custom-schedule-day-slots').show();

        if (dayConfig.time_slots && dayConfig.time_slots.length) {
          for (var i = 0; i < dayConfig.time_slots.length; i++) {
            addScheduleSlot(day, dayConfig.time_slots[i].start, dayConfig.time_slots[i].end);
          }
        }
      }
    }

    updateCustomTimeslotsField();
  }

  function collectCustomSchedule() {
    var schedule = {};
    $('.pn-tasks-manager-custom-schedule-day').each(function() {
      var day = scheduleDayKey($(this));
      if (PN_TASKS_MANAGER_DAYS.indexOf(day) === -1) return;
      var enabled = $(this).find('.pn-tasks-manager-custom-schedule-day-enabled').is(':checked');
      var timeSlots = [];

      $(this).find('.pn-tasks-manager-custom-schedule-slot').each(function() {
        var start = $(this).find('.pn-tasks-manager-custom-schedule-start').val();
        var end = $(this).find('.pn-tasks-manager-custom-schedule-end').val();
        if (start && end) {
          timeSlots.push({ start: start, end: end });
        }
      });

      schedule[day] = {
        enabled: enabled,
        time_slots: timeSlots
      };
    });
    return JSON.stringify(schedule);
  }

  function updateCustomTimeslotsField() {
    $('#pn-tasks-manager-shortcode-config-custom-timeslots').val(collectCustomSchedule());
  }

})(jQuery);
