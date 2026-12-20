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

  // Close popup
  $(document).on('click', '.pn-tasks-manager-popup-close-wrapper', function(e) {
    e.preventDefault();
    closeConfigPopup();
  });

  // Close on overlay click
  $(document).on('click', '.pn-tasks-manager-popup-overlay', function(e) {
    e.preventDefault();
    closeConfigPopup();
  });

  // Close with ESC key
  $(document).on('keydown', function(e) {
    if (e.key === 'Escape' && $('#pn-tasks-manager-shortcode-config-popup').is(':visible')) {
      e.preventDefault();
      closeConfigPopup();
    }
  });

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
    var $group = $input.closest('.pn-tasks-manager-form-group');
    var $hint = $group.find('.pn-tasks-manager-global-hint');
    if (!text) {
      $hint.remove();
      return;
    }
    if ($hint.length === 0) {
      $hint = $('<span class="pn-tasks-manager-global-hint"></span>');
      $group.find('.pn-tasks-manager-form-group-checkbox').after($hint);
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

      // Global defaults for placeholder hints
      var gd = (pnTasksManagerShortcodeConfig && pnTasksManagerShortcodeConfig.globalDefaults) || {};
      var i18n = (pnTasksManagerShortcodeConfig && pnTasksManagerShortcodeConfig.i18n) || {};

      // Helper: returns "Global: <value>" placeholder string
      function globalPlaceholder(val) {
        if (!val && val !== 0) return '';
        var tpl = i18n.globalDefault || 'Global: %s';
        return tpl.replace('%s', val);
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
      // Booking-rule overrides: '' inherits the global setting and
      // '0' is a real override, so do not use || fallbacks here.
      $('#pn-tasks-manager-shortcode-config-buffer-before').val(config.custom_buffer_before === undefined || config.custom_buffer_before === null ? '' : config.custom_buffer_before);
      $('#pn-tasks-manager-shortcode-config-buffer-after').val(config.custom_buffer_after === undefined || config.custom_buffer_after === null ? '' : config.custom_buffer_after);
      $('#pn-tasks-manager-shortcode-config-min-notice').val(config.custom_min_notice_hours === undefined || config.custom_min_notice_hours === null ? '' : config.custom_min_notice_hours);
      $('#pn-tasks-manager-shortcode-config-max-advance').val(config.custom_max_advance_days === undefined || config.custom_max_advance_days === null ? '' : config.custom_max_advance_days);

      // Set global placeholders on text/number fields
      $('#pn-tasks-manager-shortcode-config-admin-email').attr('placeholder', globalPlaceholder(gd.admin_email) || 'admin@example.com');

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
      loadCustomSchedule(config.custom_timeslots || gd.custom_timeslots);

      // Set payment values with global placeholders
      $('#pn-tasks-manager-shortcode-config-payment-enabled').prop('checked', isEnabled(config.payment_enabled));
      $('#pn-tasks-manager-shortcode-config-payment-price').val(config.payment_price || '');
      $('#pn-tasks-manager-shortcode-config-payment-price').attr('placeholder', globalPlaceholder(gd.payment_price) || '0.00');
      $('#pn-tasks-manager-shortcode-config-payment-product-id').val(config.payment_product_id || '');
      $('#pn-tasks-manager-shortcode-config-payment-product-id').attr('placeholder', globalPlaceholder(gd.payment_product_id) || '0');

      // Global hint labels on payment/approval checkboxes
      setGlobalHint('pn-tasks-manager-shortcode-config-payment-enabled', globalCheckboxHint(gd.payment_enabled));
      setGlobalHint('pn-tasks-manager-shortcode-config-require-approval', globalCheckboxHint(gd.require_approval));
      setGlobalHint('pn-tasks-manager-shortcode-config-notify-admin-email', globalCheckboxHint(gd.notify_admin_email));

      // Show/hide payment fields
      if (isEnabled(config.payment_enabled)) {
        $('.pn-tasks-manager-shortcode-config-payment-fields').show();
      } else {
        $('.pn-tasks-manager-shortcode-config-payment-fields').hide();
      }
    } else {
      $('.pn-tasks-manager-shortcode-config-booking-field').hide();
    }

    // Update image preview
    if (config.image_url) {
      updateImagePreview(config.image_url);
    } else {
      removeImage();
    }

    // Show popup using the global popup system classes
    $popup.addClass('pn-tasks-manager-popup-active');
    $popup.find('.pn-tasks-manager-popup-overlay').addClass('pn-tasks-manager-popup-overlay-active');
    $('body').css('overflow', 'hidden');

    // Hide message
    $('#pn-tasks-manager-shortcode-config-message').hide();
  }

  /**
   * Close configuration popup
   */
  function closeConfigPopup() {
    const $popup = $('#pn-tasks-manager-shortcode-config-popup');

    // Hide popup using the global popup system classes
    $popup.removeClass('pn-tasks-manager-popup-active');
    $popup.find('.pn-tasks-manager-popup-overlay').removeClass('pn-tasks-manager-popup-overlay-active');
    $('body').css('overflow', '');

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
    $('#pn-tasks-manager-shortcode-config-payment-enabled').prop('checked', false);
    $('#pn-tasks-manager-shortcode-config-payment-price').val('');
    $('#pn-tasks-manager-shortcode-config-payment-product-id').val(0);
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
      $fileInput = $('<input type="file" id="pn-tasks-manager-shortcode-config-file-input" accept="image/*" style="display:none;">');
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
      custom_slots_enabled: $('#pn-tasks-manager-shortcode-config-custom-slots').is(':checked') ? '1' : '',
      custom_duration: $('#pn-tasks-manager-shortcode-config-custom-duration').val(),
      custom_breaks_enabled: $('#pn-tasks-manager-shortcode-config-custom-breaks').is(':checked') ? '1' : '',
      custom_break_duration: $('#pn-tasks-manager-shortcode-config-custom-break-duration').val(),
      custom_timeslots: collectCustomSchedule(),
      custom_buffer_before: $('#pn-tasks-manager-shortcode-config-buffer-before').val(),
      custom_buffer_after: $('#pn-tasks-manager-shortcode-config-buffer-after').val(),
      custom_min_notice_hours: $('#pn-tasks-manager-shortcode-config-min-notice').val(),
      custom_max_advance_days: $('#pn-tasks-manager-shortcode-config-max-advance').val()
    };

    $btn.prop('disabled', true);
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
              custom_slots_enabled: formData.custom_slots_enabled,
              custom_duration: formData.custom_duration,
              custom_breaks_enabled: formData.custom_breaks_enabled,
              custom_break_duration: formData.custom_break_duration,
              custom_timeslots: formData.custom_timeslots,
              custom_buffer_before: formData.custom_buffer_before,
              custom_buffer_after: formData.custom_buffer_after,
              custom_min_notice_hours: formData.custom_min_notice_hours,
              custom_max_advance_days: formData.custom_max_advance_days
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

  // Toggle payment fields visibility
  $(document).on('change', '#pn-tasks-manager-shortcode-config-payment-enabled', function() {
    if ($(this).is(':checked')) {
      $('.pn-tasks-manager-shortcode-config-payment-fields').show();
    } else {
      $('.pn-tasks-manager-shortcode-config-payment-fields').hide();
    }
  });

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

  // Toggle day slots visibility
  $(document).on('change', '.pn-tasks-manager-custom-schedule-day-enabled', function() {
    var $day = $(this).closest('.pn-tasks-manager-custom-schedule-day');
    var $slots = $day.find('.pn-tasks-manager-custom-schedule-day-slots');
    if ($(this).is(':checked')) {
      $slots.show();
      // Add a default slot if empty
      if ($day.find('.pn-tasks-manager-custom-schedule-slot').length === 0) {
        addScheduleSlot($day.data('day'), '09:00', '17:00');
      }
    } else {
      $slots.hide();
    }
    updateCustomTimeslotsField();
  });

  // Add time slot
  $(document).on('click', '.pn-tasks-manager-custom-schedule-add-slot', function() {
    var day = $(this).data('day');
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
    var html = '<div class="pn-tasks-manager-custom-schedule-slot" style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">';
    html += '<input type="time" class="pn-tasks-manager-custom-schedule-start pn-tasks-manager-input" value="' + startTime + '" style="width: auto;">';
    html += '<span>-</span>';
    html += '<input type="time" class="pn-tasks-manager-custom-schedule-end pn-tasks-manager-input" value="' + endTime + '" style="width: auto;">';
    html += '<button type="button" class="pn-tasks-manager-custom-schedule-remove-slot" style="border: none; background: none; cursor: pointer; color: #999; padding: 4px;"><i class="material-icons-outlined" style="font-size: 18px;">close</i></button>';
    html += '</div>';
    $slotList.append(html);
  }

  function loadCustomSchedule(timeslotsJson) {
    // Reset all days
    $('.pn-tasks-manager-custom-schedule-day-enabled').prop('checked', false);
    $('.pn-tasks-manager-custom-schedule-day-slots').hide();
    $('.pn-tasks-manager-custom-schedule-slot-list').empty();

    if (!timeslotsJson) return;

    var timeslots;
    try {
      timeslots = typeof timeslotsJson === 'string' ? JSON.parse(timeslotsJson) : timeslotsJson;
    } catch (e) {
      return;
    }

    for (var day in timeslots) {
      if (!timeslots.hasOwnProperty(day)) continue;
      var dayConfig = timeslots[day];

      if (dayConfig.enabled) {
        var $day = $('.pn-tasks-manager-custom-schedule-day[data-day="' + day + '"]');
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
      var day = $(this).data('day');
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
