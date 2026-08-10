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
  let welcomeMessageEditor = null;
  let successMessageEditor = null;

  // Debug: Log when script loads
  console.log('PN Tasks Manager Shortcode Config JS loaded');

  // Open configuration popup
  $(document).on('click', '.pn-tasks-manager-shortcode-config-edit-btn', function(e) {
    console.log('Configure button clicked', e.target);
    e.preventDefault();
    e.stopPropagation();

    const $btn = $(this);
    const shortcodeId = $btn.data('shortcode-id');
    const shortcodeType = $btn.data('shortcode-type');
    const config = $btn.data('config');

    console.log('Config data:', {shortcodeId, shortcodeType, config});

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
    console.log('Opening config popup:', {shortcodeId, shortcodeType, config});

    const $popup = $('#pn-tasks-manager-shortcode-config-popup');

    if ($popup.length === 0) {
      console.error('Popup element not found!');
      return;
    }

    // Set form values
    $('#pn-tasks-manager-shortcode-config-id').val(shortcodeId);
    $('#pn-tasks-manager-shortcode-config-type').val(shortcodeType);
    $('#pn-tasks-manager-shortcode-config-title').val(config.title || '');
    $('#pn-tasks-manager-shortcode-config-description').val(config.description || '');
    $('#pn-tasks-manager-shortcode-config-image-id').val(config.image_id || 0);
    $('#pn-tasks-manager-shortcode-config-image-url').val(config.image_url || '');

    // Show/hide booking-specific fields
    if (shortcodeType === 'booking') {
      console.log('Showing booking-specific fields');
      $('.pn-tasks-manager-shortcode-config-booking-field').show();

      // Set booking-specific values
      $('#pn-tasks-manager-shortcode-config-welcome-message').val(config.welcome_message || '');
      $('#pn-tasks-manager-shortcode-config-success-message').val(config.success_message || '');
      $('#pn-tasks-manager-shortcode-config-timezone').val(config.timezone || '');

      // Initialize WYSIWYG editors
      setTimeout(function() {
        initWysiwygEditors();
      }, 100);
    } else {
      console.log('Hiding booking-specific fields');
      $('.pn-tasks-manager-shortcode-config-booking-field').hide();
    }

    // Update image preview
    if (config.image_url) {
      updateImagePreview(config.image_url);
    } else {
      removeImage();
    }

    // Show popup using the global popup system classes
    console.log('Showing popup');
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

    // Destroy WYSIWYG editors
    destroyWysiwygEditors();

    // Hide popup using the global popup system classes
    $popup.removeClass('pn-tasks-manager-popup-active');
    $popup.find('.pn-tasks-manager-popup-overlay').removeClass('pn-tasks-manager-popup-overlay-active');
    $('body').css('overflow', '');

    // Reset form
    $('#pn-tasks-manager-shortcode-config-form')[0].reset();
    removeImage();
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
   * Initialize WYSIWYG editors
   */
  function initWysiwygEditors() {
    console.log('Attempting to initialize WYSIWYG editors...');
    console.log('wp available:', typeof wp !== 'undefined');
    console.log('wp.editor available:', typeof wp !== 'undefined' && typeof wp.editor !== 'undefined');

    // Check if wp.editor is available
    if (typeof wp === 'undefined' || typeof wp.editor === 'undefined') {
      console.warn('wp.editor not available. Editors will be plain textareas.');
      console.log('Note: This is normal if viewing from frontend. Textareas will work without WYSIWYG formatting.');
      return;
    }

    try {
      // Initialize welcome message editor
      const welcomeMessageId = 'pn-tasks-manager-shortcode-config-welcome-message';
      if ($('#' + welcomeMessageId).length) {
        console.log('Initializing welcome message editor...');

        // Remove existing editor if any
        if (wp.editor.getEditor && wp.editor.getEditor(welcomeMessageId)) {
          wp.editor.remove(welcomeMessageId);
        }

        wp.editor.initialize(welcomeMessageId, {
          tinymce: {
            wpautop: true,
            plugins: 'lists link textcolor colorpicker',
            toolbar1: 'formatselect | bold italic underline | bullist numlist | link | forecolor backcolor | undo redo',
            height: 200
          },
          quicktags: true,
          mediaButtons: false
        });
        welcomeMessageEditor = welcomeMessageId;
        console.log('Welcome message editor initialized successfully');
      }

      // Initialize success message editor
      const successMessageId = 'pn-tasks-manager-shortcode-config-success-message';
      if ($('#' + successMessageId).length) {
        console.log('Initializing success message editor...');

        // Remove existing editor if any
        if (wp.editor.getEditor && wp.editor.getEditor(successMessageId)) {
          wp.editor.remove(successMessageId);
        }

        wp.editor.initialize(successMessageId, {
          tinymce: {
            wpautop: true,
            plugins: 'lists link textcolor colorpicker',
            toolbar1: 'formatselect | bold italic underline | bullist numlist | link | forecolor backcolor | undo redo',
            height: 200
          },
          quicktags: true,
          mediaButtons: false
        });
        successMessageEditor = successMessageId;
        console.log('Success message editor initialized successfully');
      }

      console.log('WYSIWYG editors initialized successfully');
    } catch (error) {
      console.error('Error initializing WYSIWYG editors:', error);
      console.log('Falling back to plain textareas');
    }
  }

  /**
   * Destroy WYSIWYG editors
   */
  function destroyWysiwygEditors() {
    if (typeof wp === 'undefined' || typeof wp.editor === 'undefined') {
      return;
    }

    try {
      if (welcomeMessageEditor) {
        wp.editor.remove(welcomeMessageEditor);
        welcomeMessageEditor = null;
      }

      if (successMessageEditor) {
        wp.editor.remove(successMessageEditor);
        successMessageEditor = null;
      }
    } catch (error) {
      console.error('Error destroying WYSIWYG editors:', error);
      // Reset editor references even if removal failed
      welcomeMessageEditor = null;
      successMessageEditor = null;
    }
  }

  /**
   * Get editor content
   */
  function getEditorContent(editorId) {
    try {
      if (typeof wp === 'undefined' || typeof wp.editor === 'undefined') {
        return $('#' + editorId).val();
      }

      // Try to get content from TinyMCE if active
      if (typeof tinymce !== 'undefined') {
        const editor = tinymce.get(editorId);
        if (editor && !editor.isHidden()) {
          return editor.getContent();
        }
      }

      // Fallback to textarea value
      return $('#' + editorId).val();
    } catch (error) {
      console.error('Error getting editor content:', error);
      // Fallback to textarea value
      return $('#' + editorId).val();
    }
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
      image_url: $('#pn-tasks-manager-shortcode-config-image-url').val(),
      welcome_message: getEditorContent('pn-tasks-manager-shortcode-config-welcome-message'),
      success_message: getEditorContent('pn-tasks-manager-shortcode-config-success-message'),
      timezone: $('#pn-tasks-manager-shortcode-config-timezone').val()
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
              timezone: formData.timezone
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

  // Debug: Check if popup exists on page load
  $(document).ready(function() {
    console.log('Document ready - checking for popup');
    const $popup = $('#pn-tasks-manager-shortcode-config-popup');
    console.log('Popup found:', $popup.length > 0);

    const $buttons = $('.pn-tasks-manager-shortcode-config-edit-btn');
    console.log('Configure buttons found:', $buttons.length);

    // Log button data
    $buttons.each(function() {
      console.log('Button data:', {
        id: $(this).data('shortcode-id'),
        type: $(this).data('shortcode-type'),
        config: $(this).data('config')
      });
    });
  });

})(jQuery);
