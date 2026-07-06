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

  let mediaUploader = null;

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
    openMediaUploader();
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

  /**
   * Open configuration popup
   */
  function openConfigPopup(shortcodeId, shortcodeType, config) {
    const $popup = $('#pn-tasks-manager-shortcode-config-popup');

    // Set form values
    $('#pn-tasks-manager-shortcode-config-id').val(shortcodeId);
    $('#pn-tasks-manager-shortcode-config-type').val(shortcodeType);
    $('#pn-tasks-manager-shortcode-config-title').val(config.title || '');
    $('#pn-tasks-manager-shortcode-config-description').val(config.description || '');
    $('#pn-tasks-manager-shortcode-config-image-id').val(config.image_id || 0);
    $('#pn-tasks-manager-shortcode-config-image-url').val(config.image_url || '');

    // Update image preview
    if (config.image_url) {
      updateImagePreview(config.image_url);
    } else {
      removeImage();
    }

    // Show popup
    $popup.removeClass('pn-tasks-manager-display-none-soft').fadeIn(200);
    $('body').css('overflow', 'hidden');

    // Hide message
    $('#pn-tasks-manager-shortcode-config-message').hide();
  }

  /**
   * Close configuration popup
   */
  function closeConfigPopup() {
    const $popup = $('#pn-tasks-manager-shortcode-config-popup');
    $popup.fadeOut(200, function() {
      $popup.addClass('pn-tasks-manager-display-none-soft');
      $('body').css('overflow', '');

      // Reset form
      $('#pn-tasks-manager-shortcode-config-form')[0].reset();
      removeImage();
    });
  }

  /**
   * Open WordPress media uploader
   */
  function openMediaUploader() {
    // If the uploader object has already been created, reopen the dialog
    if (mediaUploader) {
      mediaUploader.open();
      return;
    }

    // Extend the wp.media object
    mediaUploader = wp.media({
      title: pnTasksManagerShortcodeConfig.i18n.selectImage,
      button: {
        text: pnTasksManagerShortcodeConfig.i18n.useImage
      },
      multiple: false
    });

    // When a file is selected, grab the URL and set it as the text field's value
    mediaUploader.on('select', function() {
      const attachment = mediaUploader.state().get('selection').first().toJSON();
      const imageUrl = attachment.url;
      const imageId = attachment.id;

      $('#pn-tasks-manager-shortcode-config-image-id').val(imageId);
      $('#pn-tasks-manager-shortcode-config-image-url').val(imageUrl);

      updateImagePreview(imageUrl);
    });

    // Open the uploader dialog
    mediaUploader.open();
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
      description: $('#pn-tasks-manager-shortcode-config-description').val(),
      image_id: $('#pn-tasks-manager-shortcode-config-image-id').val(),
      image_url: $('#pn-tasks-manager-shortcode-config-image-url').val()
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
              image_url: formData.image_url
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

})(jQuery);
