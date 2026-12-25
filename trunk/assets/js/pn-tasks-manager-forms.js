(function($) {
  'use strict';

  $(document).ready(function() {
    if ($('.pn-tasks-manager-password-checker').length) {
      var pass_view_state = false;

      function pn_tasks_manager_pass_check_strength(pass) {
        var strength = 0;
        var password = $('.pn-tasks-manager-password-strength');
        var low_upper_case = password.closest('.pn-tasks-manager-password-checker').find('.low-upper-case i');
        var number = password.closest('.pn-tasks-manager-password-checker').find('.one-number i');
        var special_char = password.closest('.pn-tasks-manager-password-checker').find('.one-special-char i');
        var eight_chars = password.closest('.pn-tasks-manager-password-checker').find('.eight-character i');

        //If pass contains both lower and uppercase characters
        if (pass.match(/([a-z].*[A-Z])|([A-Z].*[a-z])/)) {
          strength += 1;
          low_upper_case.text('task_alt');
        } else {
          low_upper_case.text('radio_button_unchecked');
        }

        //If it has numbers and characters
        if (pass.match(/([0-9])/)) {
          strength += 1;
          number.text('task_alt');
        } else {
          number.text('radio_button_unchecked');
        }

        //If it has one special character
        if (pass.match(/([!,%,&,@,#,$,^,*,?,_,~,|,¬,+,ç,-,€])/)) {
          strength += 1;
          special_char.text('task_alt');
        } else {
          special_char.text('radio_button_unchecked');
        }

        //If pass is greater than 7
        if (pass.length > 7) {
          strength += 1;
          eight_chars.text('task_alt');
        } else {
          eight_chars.text('radio_button_unchecked');
        }

        // If value is less than 2
        if (strength < 2) {
          $('.pn-tasks-manager-password-strength-bar').removeClass('pn-tasks-manager-progress-bar-warning pn-tasks-manager-progress-bar-success').addClass('pn-tasks-manager-progress-bar-danger').css('width', '10%');
        } else if (strength == 3) {
          $('.pn-tasks-manager-password-strength-bar').removeClass('pn-tasks-manager-progress-bar-success pn-tasks-manager-progress-bar-danger').addClass('pn-tasks-manager-progress-bar-warning').css('width', '60%');
        } else if (strength == 4) {
          $('.pn-tasks-manager-password-strength-bar').removeClass('pn-tasks-manager-progress-bar-warning pn-tasks-manager-progress-bar-danger').addClass('pn-tasks-manager-progress-bar-success').css('width', '100%');
        }
      }

      $(document).on('click', '.pn-tasks-manager-show-pass', function(e){
        e.preventDefault();
        var pn_tasks_manager_btn = $(this);
        var password_input = pn_tasks_manager_btn.siblings('.pn-tasks-manager-password-strength');

        if (pass_view_state) {
          password_input.attr('type', 'password');
          pn_tasks_manager_btn.find('i').text('visibility');
          pass_view_state = false;
        } else {
          password_input.attr('type', 'text');
          pn_tasks_manager_btn.find('i').text('visibility_off');
          pass_view_state = true;
        }
      });

      $(document).on('keyup', ('.pn-tasks-manager-password-strength'), function(e){
        pn_tasks_manager_pass_check_strength($('.pn-tasks-manager-password-strength').val());

        if (!$('#pn-tasks-manager-popover-pass').is(':visible')) {
          $('#pn-tasks-manager-popover-pass').fadeIn('slow');
        }

        if (!$('.pn-tasks-manager-show-pass').is(':visible')) {
          $('.pn-tasks-manager-show-pass').fadeIn('slow');
        }
      });
    }
    
    $(document).on('mouseover', '.pn-tasks-manager-input-star', function(e){
      if (!$(this).closest('.pn-tasks-manager-input-stars').hasClass('clicked')) {
        $(this).text('star');
        $(this).prevAll('.pn-tasks-manager-input-star').text('star');
      }
    });

    $(document).on('mouseout', '.pn-tasks-manager-input-stars', function(e){
      if (!$(this).hasClass('clicked')) {
        $(this).find('.pn-tasks-manager-input-star').text('star_border');
      }
    });

    $(document).on('click', '.pn-tasks-manager-input-star', function(e){
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();

      $(this).closest('.pn-tasks-manager-input-stars').addClass('clicked');
      $(this).closest('.pn-tasks-manager-input-stars').find('.pn-tasks-manager-input-star').text('star_border');
      $(this).text('star');
      $(this).prevAll('.pn-tasks-manager-input-star').text('star');
      $(this).closest('.pn-tasks-manager-input-stars').siblings('.pn-tasks-manager-input-hidden-stars').val($(this).prevAll('.pn-tasks-manager-input-star').length + 1);
    });

    $(document).on('change', '.pn-tasks-manager-input-hidden-stars', function(e){
      $(this).siblings('.pn-tasks-manager-input-stars').find('.pn-tasks-manager-input-star').text('star_border');
      $(this).siblings('.pn-tasks-manager-input-stars').find('.pn-tasks-manager-input-star').slice(0, $(this).val()).text('star');
    });

    if ($('.pn-tasks-manager-field[data-pn-tasks-manager-parent]').length) {
      pn_tasks_manager_form_update();

      $(document).on('change', '.pn-tasks-manager-field[data-pn-tasks-manager-parent~="this"]', function(e) {
        pn_tasks_manager_form_update();
      });
    }

    if ($('.pn-tasks-manager-html-multi-group').length) {
      $(document).on('click', '.pn-tasks-manager-html-multi-remove-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        var pn_tasks_manager_users_btn = $(this);

        if (pn_tasks_manager_users_btn.closest('.pn-tasks-manager-html-multi-wrapper').find('.pn-tasks-manager-html-multi-group').length > 1) {
          $(this).closest('.pn-tasks-manager-html-multi-group').remove();
        } else {
          $(this).closest('.pn-tasks-manager-html-multi-group').find('input, select, textarea').val('');
        }
      });

      $(document).on('click', '.pn-tasks-manager-html-multi-add-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        $(this).closest('.pn-tasks-manager-html-multi-wrapper').find('.pn-tasks-manager-html-multi-group:first').clone().insertAfter($(this).closest('.pn-tasks-manager-html-multi-wrapper').find('.pn-tasks-manager-html-multi-group:last'));
        $(this).closest('.pn-tasks-manager-html-multi-wrapper').find('.pn-tasks-manager-html-multi-group:last').find('input, select, textarea').val('');

        $(this).closest('.pn-tasks-manager-html-multi-wrapper').find('.pn-tasks-manager-input-range').each(function(index, element) {
          $(this).siblings('.pn-tasks-manager-input-range-output').html($(this).val());
        });
      });

      $('.pn-tasks-manager-html-multi-wrapper').sortable({handle: '.pn-tasks-manager-multi-sorting'});

      $(document).on('sortstop', '.pn-tasks-manager-html-multi-wrapper', function(event, ui){
        pn_tasks_manager_get_main_message(pn_tasks_manager_i18n.ordered_element);
      });
    }

    if ($('.pn-tasks-manager-input-range').length) {
      $('.pn-tasks-manager-input-range').each(function(index, element) {
        $(this).siblings('.pn-tasks-manager-input-range-output').html($(this).val());
      });

      $(document).on('input', '.pn-tasks-manager-input-range', function(e) {
        $(this).siblings('.pn-tasks-manager-input-range-output').html($(this).val());
      });
    }

    // Upload fields (Forms media fields and raw file inputs): intuitive drop
    // zone, drag and drop, and per-file rows with minimalist icon actions.
    {
      var pn_tasks_manager_upload_types = {
        image: {btn: 'pn-tasks-manager-image-btn', library: 'image', select: 'select_image', select_multiple: 'select_images'},
        video: {btn: 'pn-tasks-manager-video-btn', library: 'video', select: 'select_video', select_multiple: 'select_videos'},
        audio: {btn: 'pn-tasks-manager-audio-btn', library: 'audio', select: 'select_audio', select_multiple: 'select_audios'},
        file: {btn: 'pn-tasks-manager-file-btn', library: null, select: 'select_file', select_multiple: 'select_files'}
      };

      function pn_tasks_manager_upload_escape_html(text) {
        return $('<div>').text(text == null ? '' : String(text)).html();
      }

      function pn_tasks_manager_upload_escape_attr(text) {
        return pn_tasks_manager_upload_escape_html(text).replace(/"/g, '&quot;');
      }

      function pn_tasks_manager_upload_format_size(bytes) {
        if (bytes === null || bytes === undefined || bytes === '' || isNaN(bytes)) {
          return '';
        }
        var units = ['B', 'KB', 'MB', 'GB', 'TB'];
        var i = 0;
        bytes = parseFloat(bytes);
        while (bytes >= 1024 && i < units.length - 1) {
          bytes = bytes / 1024;
          i++;
        }
        return (i === 0 ? bytes : bytes.toFixed(1)) + ' ' + units[i];
      }

      function pn_tasks_manager_upload_icon(mime, type) {
        if (mime) {
          if (mime.indexOf('video/') === 0) { return 'movie'; }
          if (mime.indexOf('audio/') === 0) { return 'audiotrack'; }
          if (mime.indexOf('image/') === 0) { return 'image'; }
          if (mime === 'application/pdf') { return 'picture_as_pdf'; }
        }
        if (type === 'video') { return 'movie'; }
        if (type === 'audio') { return 'audiotrack'; }
        if (type === 'image') { return 'image'; }
        return 'insert_drive_file';
      }

      function pn_tasks_manager_upload_row(block, attachment) {
        var type = block.attr('data-pn-tasks-manager-upload-type');
        var icon_html;
        if (type === 'image' && attachment.thumb) {
          icon_html = '<img class="pn-tasks-manager-upload-item-thumb" src="' + pn_tasks_manager_upload_escape_attr(attachment.thumb) + '" alt="">';
        } else {
          icon_html = '<i class="material-icons-outlined" aria-hidden="true">' + pn_tasks_manager_upload_icon(attachment.mime, type) + '</i>';
        }
        var remove_label = (pn_tasks_manager_i18n.upload_remove || 'Remove') + (attachment.name ? ': ' + attachment.name : '');
        return '<div class="pn-tasks-manager-upload-item" data-pn-tasks-manager-upload-id="' + pn_tasks_manager_upload_escape_attr(attachment.id) + '">' +
          '<span class="pn-tasks-manager-upload-item-icon">' + icon_html + '</span>' +
          '<span class="pn-tasks-manager-upload-item-meta">' +
            '<span class="pn-tasks-manager-upload-item-name">' + pn_tasks_manager_upload_escape_html(attachment.name) + '</span>' +
            (attachment.size ? '<span class="pn-tasks-manager-upload-item-size">' + pn_tasks_manager_upload_escape_html(attachment.size) + '</span>' : '') +
          '</span>' +
          '<button type="button" class="pn-tasks-manager-upload-remove pn-tasks-manager-tooltip" data-pn-tasks-manager-upload-remove title="' + pn_tasks_manager_upload_escape_attr(remove_label) + '" aria-label="' + pn_tasks_manager_upload_escape_attr(remove_label) + '"><i class="material-icons-outlined" aria-hidden="true">close</i></button>' +
        '</div>';
      }

      function pn_tasks_manager_upload_tooltips(block) {
        if ($.fn.tooltipster) {
          block.find('.pn-tasks-manager-tooltip').tooltipster({maxWidth: 300, delayTouch: [0, 4000], customClass: 'pn-tasks-manager-tooltip'});
        }
      }

      function pn_tasks_manager_upload_zone_label(block, has_files) {
        var zone = block.find('.pn-tasks-manager-upload-zone');
        var label = has_files ? zone.attr('data-pn-tasks-manager-upload-edit') : zone.attr('data-pn-tasks-manager-upload-add');
        zone.find('.pn-tasks-manager-upload-zone-label').text(label);
        zone.attr('aria-label', label);
      }

      function pn_tasks_manager_upload_sync(block) {
        var ids = [];
        block.find('.pn-tasks-manager-upload-item').each(function() {
          var id = $(this).attr('data-pn-tasks-manager-upload-id');
          if (id) {
            ids.push(id);
          }
        });
        block.find('.pn-tasks-manager-upload-value').val(ids.join(',')).trigger('change');
        pn_tasks_manager_upload_zone_label(block, ids.length > 0);
      }

      function pn_tasks_manager_upload_open_frame(block) {
        var type = block.attr('data-pn-tasks-manager-upload-type');
        var config = pn_tasks_manager_upload_types[type];
        if (!config || typeof wp === 'undefined' || !wp.media) {
          return;
        }
        var multiple = block.attr('data-pn-tasks-manager-upload-multiple') === 'true';
        var frame_config = {
          title: multiple ? pn_tasks_manager_i18n[config.select_multiple] : pn_tasks_manager_i18n[config.select],
          multiple: multiple
        };
        if (config.library) {
          frame_config.library = {type: config.library};
        }
        var upload_frame = wp.media(frame_config);
        upload_frame.states.add([
          new wp.media.controller.Library({
            id: 'post-gallery',
            title: multiple ? pn_tasks_manager_i18n[config.select_multiple] : pn_tasks_manager_i18n[config.select],
            priority: 20,
            toolbar: 'main-gallery',
            filterable: 'uploaded',
            library: wp.media.query(frame_config.library),
            multiple: multiple ? 'reset' : 'false',
            editable: true,
            allowLocalEdits: true,
            displaySettings: true,
            displayUserSettings: true
          })
        ]);
        upload_frame.on('select', function() {
          var attachments = upload_frame.state().get('selection').toJSON();
          var list = block.find('.pn-tasks-manager-upload-list');
          list.html('');
          $.each(attachments, function(index, attachment) {
            var thumb = '';
            if (attachment.sizes && attachment.sizes.thumbnail) {
              thumb = attachment.sizes.thumbnail.url;
            } else if (attachment.sizes && attachment.sizes.medium) {
              thumb = attachment.sizes.medium.url;
            }
            list.append(pn_tasks_manager_upload_row(block, {
              id: attachment.id,
              name: attachment.title || attachment.filename || '',
              mime: attachment.mime || '',
              size: attachment.filesizeHumanReadable || pn_tasks_manager_upload_format_size(attachment.filesize),
              thumb: thumb
            }));
          });
          pn_tasks_manager_upload_sync(block);
          pn_tasks_manager_upload_tooltips(block);
        });
        upload_frame.open();
      }

      function pn_tasks_manager_upload_set_waiting(block, waiting) {
        var loader = block.find('.pn-tasks-manager-waiting');
        if (waiting) {
          loader.removeClass('pn-tasks-manager-display-none').addClass('pn-tasks-manager-display-block');
          block.addClass('pn-tasks-manager-upload-uploading');
        } else {
          loader.addClass('pn-tasks-manager-display-none').removeClass('pn-tasks-manager-display-block');
          block.removeClass('pn-tasks-manager-upload-uploading');
        }
      }

      function pn_tasks_manager_upload_send(block, files) {
        if (typeof wpApiSettings === 'undefined' || !wpApiSettings.nonce || !wpApiSettings.root) {
          // No REST credentials on this screen: fall back to the media frame,
          // which has its own drag and drop uploader.
          pn_tasks_manager_upload_open_frame(block);
          return;
        }
        var multiple = block.attr('data-pn-tasks-manager-upload-multiple') === 'true';
        var list = block.find('.pn-tasks-manager-upload-list');
        var queue = Array.prototype.slice.call(files);
        if (!multiple) {
          queue = queue.slice(0, 1);
          list.html('');
        }
        pn_tasks_manager_upload_set_waiting(block, true);
        var upload_next = function() {
          if (!queue.length) {
            pn_tasks_manager_upload_set_waiting(block, false);
            pn_tasks_manager_upload_sync(block);
            pn_tasks_manager_upload_tooltips(block);
            return;
          }
          var file = queue.shift();
          var form_data = new FormData();
          form_data.append('file', file, file.name);
          $.ajax({
            url: wpApiSettings.root + 'wp/v2/media',
            method: 'POST',
            data: form_data,
            processData: false,
            contentType: false,
            beforeSend: function(xhr) {
              xhr.setRequestHeader('X-WP-Nonce', wpApiSettings.nonce);
            }
          }).done(function(response) {
            var thumb = '';
            if (response.media_details && response.media_details.sizes && response.media_details.sizes.thumbnail) {
              thumb = response.media_details.sizes.thumbnail.source_url;
            }
            list.append(pn_tasks_manager_upload_row(block, {
              id: response.id,
              name: (response.title && response.title.rendered) || response.slug || file.name,
              mime: response.mime_type || file.type || '',
              size: pn_tasks_manager_upload_format_size(response.media_details ? response.media_details.filesize : file.size),
              thumb: thumb
            }));
            upload_next();
          }).fail(function() {
            pn_tasks_manager_upload_set_waiting(block, false);
            pn_tasks_manager_upload_sync(block);
            if (typeof pn_tasks_manager_get_main_message === 'function') {
              pn_tasks_manager_get_main_message(pn_tasks_manager_i18n.an_error_has_occurred);
            }
          });
        };
        upload_next();
      }

      function pn_tasks_manager_upload_raw_render(block) {
        var input = block.find('.pn-tasks-manager-upload-native').get(0);
        var list = block.find('.pn-tasks-manager-upload-list');
        list.html('');
        if (input && input.files && input.files.length) {
          var file = input.files[0];
          list.append(pn_tasks_manager_upload_row(block, {
            id: '',
            name: file.name,
            mime: file.type || '',
            size: pn_tasks_manager_upload_format_size(file.size),
            thumb: ''
          }));
          pn_tasks_manager_upload_tooltips(block);
        }
        pn_tasks_manager_upload_zone_label(block, list.find('.pn-tasks-manager-upload-item').length > 0);
      }

      $(document).on('click', '.pn-tasks-manager-image-btn, .pn-tasks-manager-video-btn, .pn-tasks-manager-audio-btn, .pn-tasks-manager-file-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        var block = $(this).closest('.pn-tasks-manager-upload');
        if (!block.length || block.hasClass('pn-tasks-manager-upload-disabled')) {
          return;
        }
        pn_tasks_manager_upload_open_frame(block);
      });

      $(document).on('click', '.pn-tasks-manager-upload-raw-zone', function() {
        var block = $(this).closest('.pn-tasks-manager-upload');
        if (block.hasClass('pn-tasks-manager-upload-disabled')) {
          return;
        }
        block.find('.pn-tasks-manager-upload-native').trigger('click');
      });

      $(document).on('change', '.pn-tasks-manager-upload-native', function() {
        pn_tasks_manager_upload_raw_render($(this).closest('.pn-tasks-manager-upload'));
      });

      $(document).on('click', '[data-pn-tasks-manager-upload-remove]', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var block = $(this).closest('.pn-tasks-manager-upload');
        var item = $(this).closest('.pn-tasks-manager-upload-item');
        if (block.hasClass('pn-tasks-manager-upload-raw')) {
          block.find('.pn-tasks-manager-upload-native').val('');
          item.remove();
          pn_tasks_manager_upload_zone_label(block, false);
        } else {
          item.remove();
          pn_tasks_manager_upload_sync(block);
        }
      });

      $(document).on('keydown', '.pn-tasks-manager-upload-zone', function(e) {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
          e.preventDefault();
          $(this).trigger('click');
        }
      });

      $(document).on('dragenter dragover', '.pn-tasks-manager-upload-zone', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('pn-tasks-manager-upload-dragover');
      });

      $(document).on('dragleave', '.pn-tasks-manager-upload-zone', function(e) {
        if (e.relatedTarget && $.contains(this, e.relatedTarget)) {
          return;
        }
        $(this).removeClass('pn-tasks-manager-upload-dragover');
      });

      $(document).on('drop', '.pn-tasks-manager-upload-zone', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var zone = $(this);
        zone.removeClass('pn-tasks-manager-upload-dragover');
        var block = zone.closest('.pn-tasks-manager-upload');
        if (block.hasClass('pn-tasks-manager-upload-disabled')) {
          return;
        }
        var transfer = e.originalEvent ? e.originalEvent.dataTransfer : null;
        if (!transfer || !transfer.files || !transfer.files.length) {
          return;
        }
        if (block.hasClass('pn-tasks-manager-upload-raw')) {
          var input = block.find('.pn-tasks-manager-upload-native').get(0);
          try {
            input.files = transfer.files;
          } catch (err) {}
          pn_tasks_manager_upload_raw_render(block);
        } else {
          pn_tasks_manager_upload_send(block, transfer.files);
        }
      });
    }




    // CPT SEARCH FUNCTIONALITY
    if (typeof pn_tasks_manager_cpts !== 'undefined') {
      // Initialize search functionality for each CPT
      Object.keys(pn_tasks_manager_cpts).forEach(function(cptKey) {
        var cptName = pn_tasks_manager_cpts[cptKey];
        var searchToggleSelector = '.pn-tasks-manager-' + cptKey + '-search-toggle';
        var searchInputSelector = '.pn-tasks-manager-' + cptKey + '-search-input';
        var searchWrapperSelector = '.pn-tasks-manager-' + cptKey + '-search-wrapper';
        var listSelector = '.pn-tasks-manager-' + cptKey + '-list';
        var listWrapperSelector = '.pn-tasks-manager-' + cptKey + '-list-wrapper';
        var addNewSelector = '.pn-tasks-manager-add-new-cpt';

        // Only initialize if elements exist
        if ($(searchToggleSelector).length) {
          
          // Toggle search input visibility
          $(document).on('click', searchToggleSelector, function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();

            var searchToggle = $(this);
            var searchInput = searchToggle.siblings(searchInputSelector);
            var searchWrapper = searchToggle.closest(searchWrapperSelector);
            var list = searchToggle.closest(listSelector);
            var listWrapper = list.find(listWrapperSelector);
            var itemsList = listWrapper.find('ul');

            if (searchInput.hasClass('pn-tasks-manager-display-none')) {
              // Show search input
              searchInput.removeClass('pn-tasks-manager-display-none').focus();
              searchToggle.text('close');
              searchWrapper.addClass('pn-tasks-manager-search-active');
            } else {
              // Hide search input and clear filter
              searchInput.addClass('pn-tasks-manager-display-none').val('');
              searchToggle.text('search');
              searchWrapper.removeClass('pn-tasks-manager-search-active');
              
              // Show all items
              itemsList.find('li').show();
            }
          });

          // Filter items on keyup
          $(document).on('keyup', searchInputSelector, function(e) {
            var searchInput = $(this);
            var searchTerm = searchInput.val().toLowerCase().trim();
            var list = searchInput.closest(listSelector);
            var listWrapper = list.find(listWrapperSelector);
            var itemsList = listWrapper.find('ul');
            var items = itemsList.find('li:not(' + addNewSelector + ')');

            if (searchTerm === '') {
              // Show all items when search is empty
              items.show();
            } else {
              // Filter items based on title
              items.each(function() {
                var itemTitle = $(this).find('.pn-tasks-manager-display-inline-table a span').first().text().toLowerCase();
                if (itemTitle.includes(searchTerm)) {
                  $(this).show();
                } else {
                  $(this).hide();
                }
              });
            }

            // Always show the "Add new" item
            itemsList.find(addNewSelector).show();
          });

          // Close search on escape key
          $(document).on('keydown', searchInputSelector, function(e) {
            if (e.keyCode === 27) { // Escape key
              var searchInput = $(this);
              var searchToggle = searchInput.siblings(searchToggleSelector);
              var searchWrapper = searchInput.closest(searchWrapperSelector);
              var list = searchInput.closest(listSelector);
              var listWrapper = list.find(listWrapperSelector);
              var itemsList = listWrapper.find('ul');

              searchInput.addClass('pn-tasks-manager-display-none').val('');
              searchToggle.text('search');
              searchWrapper.removeClass('pn-tasks-manager-search-active');
              
              // Show all items
              itemsList.find('li').show();
            }
          });
        }

        // Task sort functionality
        if (cptKey === 'pn_tasks_task') {
          var sortToggleSelector = '.pn-tasks-manager-task-sort-toggle';
          
          $(document).on('click', sortToggleSelector, function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            var sortToggle = $(this);
            var currentOrder = sortToggle.attr('data-sort-order') || 'date';
            var newOrder = currentOrder === 'date' ? 'title' : 'date';
            var list = sortToggle.closest(listSelector);
            var listWrapper = list.find(listWrapperSelector);
            
            // Update icon and tooltip
            sortToggle.attr('data-sort-order', newOrder);
            if (newOrder === 'title') {
              sortToggle.attr('title', (typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.sort_by_date) ? pn_tasks_manager_i18n.sort_by_date : 'Sort by date');
              sortToggle.text('sort_by_alpha');
            } else {
              sortToggle.attr('title', (typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.sort_by_title) ? pn_tasks_manager_i18n.sort_by_title : 'Sort by title');
              sortToggle.text('sort');
            }
            
            // Show loading
            listWrapper.html('<div class="pn-tasks-manager-text-align-center pn-tasks-manager-p-30"><div class="pn-tasks-manager-loader-circle"><div></div><div></div><div></div><div></div></div></div>');
            
            // Make AJAX request to get sorted list
            $.ajax({
              url: pn_tasks_manager_ajax.ajax_url,
              type: 'POST',
              data: {
                action: 'pn_tasks_manager_ajax',
                pn_tasks_manager_ajax_type: 'pn_tasks_manager_task_list_sort',
                pn_tasks_manager_ajax_nonce: pn_tasks_manager_ajax.pn_tasks_manager_ajax_nonce,
                orderby: newOrder
              },
              dataType: 'json',
              success: function(response) {
                if (response && response.html) {
                  listWrapper.html(response.html);
                  
                } else {
                  listWrapper.html('<div class="pn-tasks-manager-text-align-center pn-tasks-manager-p-30">' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.an_error_has_occurred) ? pn_tasks_manager_i18n.an_error_has_occurred : 'Error loading tasks') + '</div>');
                }
              },
              error: function() {
                listWrapper.html('<div class="pn-tasks-manager-text-align-center pn-tasks-manager-p-30">' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.an_error_has_occurred) ? pn_tasks_manager_i18n.an_error_has_occurred : 'Error loading tasks') + '</div>');
              }
            });
          });
        }
      });

      // Single unified click outside handler for all search wrappers
      $(document).on('click', function(e) {
        var clickedInsideSearch = false;
        var activeSearchInput = null;
        var activeSearchToggle = null;
        var activeSearchWrapper = null;
        var activeList = null;
        var activeListWrapper = null;
        var activeItemsList = null;

        // Check if clicked inside any search wrapper
        Object.keys(pn_tasks_manager_cpts).forEach(function(cptKey) {
          var searchWrapperSelector = '.pn-tasks-manager-' + cptKey + '-search-wrapper';
          var searchInputSelector = '.pn-tasks-manager-' + cptKey + '-search-input';
          var searchToggleSelector = '.pn-tasks-manager-' + cptKey + '-search-toggle';
          var listSelector = '.pn-tasks-manager-pn_tasks_manager_' + cptKey + '-list';
          var listWrapperSelector = '.pn-tasks-manager-pn_tasks_manager_' + cptKey + '-list-wrapper';

          if ($(e.target).closest(searchWrapperSelector).length) {
            clickedInsideSearch = true;
          }

          // Find active search input
          var searchInput = $(searchInputSelector + ':not(.pn-tasks-manager-display-none)');
          if (searchInput.length && !activeSearchInput) {
            activeSearchInput = searchInput;
            activeSearchToggle = searchInput.siblings(searchToggleSelector);
            activeSearchWrapper = searchInput.closest(searchWrapperSelector);
            activeList = searchInput.closest(listSelector);
            activeListWrapper = activeList.find(listWrapperSelector);
            activeItemsList = activeListWrapper.find('ul');
          }
        });

        // Close search if clicked outside
        if (!clickedInsideSearch && activeSearchInput) {
          activeSearchInput.addClass('pn-tasks-manager-display-none').val('');
          activeSearchToggle.text('search');
          activeSearchWrapper.removeClass('pn-tasks-manager-search-active');
          
          // Show all items
          activeItemsList.find('li').show();
        }
      });
    }

    // Taxonomy field: Add new category functionality
    $(document).on('click', '.pn-tasks-manager-taxonomy-add-btn', function(e) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();

      var $btn = $(this);
      var $wrapper = $btn.closest('.pn-tasks-manager-taxonomy-wrapper');
      var $input = $wrapper.find('.pn-tasks-manager-taxonomy-new-name');
      var $select = $wrapper.find('.pn-tasks-manager-taxonomy-select');
      var $termsList = $wrapper.find('.pn-tasks-manager-taxonomy-terms-list');
      var categoryName = $input.val().trim();
      var taxonomy = $select.data('taxonomy');

      if (!categoryName) {
        if (typeof pn_tasks_manager_get_main_message === 'function') {
          pn_tasks_manager_get_main_message(pn_tasks_manager_i18n.please_enter_category_name);
        } else {
          alert(pn_tasks_manager_i18n.please_enter_category_name);
        }
        return;
      }

      // Disable button while processing
      $btn.prop('disabled', true).text('Adding...');

      // Create new term via AJAX
      $.ajax({
        url: pn_tasks_manager_ajax.ajax_url,
        type: 'POST',
        data: {
          action: 'pn_tasks_manager_create_taxonomy_term',
          taxonomy: taxonomy,
          term_name: categoryName,
          nonce: pn_tasks_manager_ajax.pn_tasks_manager_ajax_nonce
        },
        success: function(response) {
          if (response.success && response.data.term_id) {
            // Add option to select
            var $option = $('<option>', {
              value: response.data.term_id,
              text: categoryName,
              selected: true
            });
            $select.append($option);

            // Add badge to terms list
            var $badge = $('<span>', {
              class: 'pn-tasks-manager-taxonomy-term-badge',
              'data-term-id': response.data.term_id,
              text: categoryName
            });
            $termsList.append($badge);

            // Clear input
            $input.val('');

            // Show success message
            if (typeof pn_tasks_manager_get_main_message === 'function') {
              var successMessage = response.data && response.data.message ? response.data.message : pn_tasks_manager_i18n.category_created_successfully;
              pn_tasks_manager_get_main_message(successMessage);
            }
          } else {
            var errorMessage = response.data && response.data.message ? response.data.message : pn_tasks_manager_i18n.error_creating_category;
            if (typeof pn_tasks_manager_get_main_message === 'function') {
              pn_tasks_manager_get_main_message(errorMessage);
            } else {
              alert(errorMessage);
            }
          }
        },
        error: function() {
          if (typeof pn_tasks_manager_get_main_message === 'function') {
            pn_tasks_manager_get_main_message(pn_tasks_manager_i18n.error_creating_category_try_again);
          } else {
            alert(pn_tasks_manager_i18n.error_creating_category_try_again);
          }
        },
        complete: function() {
          $btn.prop('disabled', false).text('Add');
        }
      });
    });

    // Allow Enter key to add category
    $(document).on('keypress', '.pn-tasks-manager-taxonomy-new-name', function(e) {
      if (e.which === 13) { // Enter key
        e.preventDefault();
        $(this).siblings('.pn-tasks-manager-taxonomy-add-btn').click();
      }
    });
  });

  $(document).on('click', '.pn-tasks-manager-toggle', function(e) {
    e.preventDefault();
    e.stopPropagation();
    e.stopImmediatePropagation();

    var pn_tasks_manager_toggle = $(this);

    var $arrowIcon = pn_tasks_manager_toggle.find('i.pntm-config-block-arrow');
    if (!$arrowIcon.length) {
      $arrowIcon = pn_tasks_manager_toggle.children('i').last();
    }
    if ($arrowIcon.length && ($arrowIcon.text() === 'add' || $arrowIcon.text() === 'clear')) {
      if (pn_tasks_manager_toggle.siblings('.pn-tasks-manager-toggle-content').is(':visible')) {
        $arrowIcon.text('add');
      } else {
        $arrowIcon.text('clear');
      }
    }

    pn_tasks_manager_toggle.siblings('.pn-tasks-manager-toggle-content').fadeToggle();
  });

  // ── Auto-expand settings section from URL ?section= parameter ──
  // Format: ?section=parent_id.child_id (dot-separated for nested sections)
  (function () {
    var params = new URLSearchParams(window.location.search);
    var sectionParam = params.get('section');
    if (!sectionParam) return;

    var sectionIds = sectionParam.split('.');

    setTimeout(function () {
      var $lastSection = null;

      for (var i = 0; i < sectionIds.length; i++) {
        var $section = $('#' + sectionIds[i]);
        if (!$section.length) continue;

        var $content = $section.children('.pn-tasks-manager-toggle-content');
        var $toggle = $section.children('.pn-tasks-manager-toggle');

        if ($content.length && $content.is(':hidden')) {
          $content.removeClass('pn-tasks-manager-display-none-soft').show();
          var $autoArrow = $toggle.find('i.pntm-config-block-arrow');
          if ($autoArrow.length) {
            $autoArrow.text('clear');
          }
        }

        $lastSection = $section;
      }

      if ($lastSection && $lastSection.length) {
        $('html, body').animate({
          scrollTop: $lastSection.offset().top - 40
        }, 400);
      }
    }, 300);
  })();

  $(document).on('click', '.pn-tasks-manager-assign-role-btn, .pn-tasks-manager-remove-role-btn', function (e) {
    e.preventDefault(); e.stopPropagation();
    var $button = $(this), isAssign = $button.hasClass('pn-tasks-manager-assign-role-btn');
    var inputId = $button.data('input-id'), $select = $('#pn_tasks_manager_user_select_' + inputId);
    var $nonce = $button.closest('.pn-tasks-manager-role-actions').find('.pn-tasks-manager-role-nonce');
    var selectedUsers = $select.val();
    if (!selectedUsers || selectedUsers.length === 0) { showPnTasksManagerRoleMessage('Please select at least one user', 'error'); return; }
    $button.prop('disabled', true);
    $.ajax({
      url: pn_tasks_manager_ajax.ajax_url, type: 'POST',
      data: { action: 'pn_tasks_manager_ajax', pn_tasks_manager_ajax_type: 'pn_tasks_manager_assign_role', pn_tasks_manager_ajax_nonce: $('#pn_tasks_manager_nonce').val(), pn_tasks_manager_role_nonce: $nonce.val(), user_ids: selectedUsers, role: $select.data('role'), action_type: isAssign ? 'assign' : 'remove' },
      success: function (response) {
        try { var data = typeof response === 'string' ? JSON.parse(response) : response;
          if (data.success) { showPnTasksManagerRoleMessage(data.message, 'success'); $select.find('option:selected').each(function () { var $option = $(this); if (isAssign) { if (!$option.text().includes('✓')) { $option.text($option.text() + ' ✓'); $option.attr('data-has-role', 'true'); } } else { $option.text($option.text().replace(' ✓', '')); $option.removeAttr('data-has-role'); } }); $select.val(null).trigger('change'); setTimeout(function () { location.reload(); }, 1500); }
          else { showPnTasksManagerRoleMessage(data.message || data.error_content || 'An error occurred', 'error'); }
        } catch (e) { showPnTasksManagerRoleMessage('Error parsing server response', 'error'); }
      },
      error: function () { showPnTasksManagerRoleMessage('Connection error. Please try again.', 'error'); },
      complete: function () { $button.prop('disabled', false); }
    });
  });
  // PAGE MANAGER: Search pages on input
  var pnTmPageSearchTimer = null;
  $(document).on('input', '.pn-tasks-manager-page-manager-title-input', function () {
    var $input = $(this);
    var $wrapper = $input.closest('.pn-tasks-manager-page-manager-wrapper');
    var $suggestions = $wrapper.find('.pn-tasks-manager-page-manager-suggestions');
    var query = $input.val().trim();

    clearTimeout(pnTmPageSearchTimer);

    if (query.length < 2) {
      $suggestions.hide().empty();
      return;
    }

    pnTmPageSearchTimer = setTimeout(function () {
      $.ajax({
        url: pn_tasks_manager_ajax.ajax_url,
        type: 'POST',
        data: {
          action: 'pn_tasks_manager_ajax',
          pn_tasks_manager_ajax_type: 'pn_tasks_manager_search_pages',
          pn_tasks_manager_ajax_nonce: $('#pn_tasks_manager_nonce').val(),
          search_term: query
        },
        dataType: 'json',
        success: function (data) {
          if (data.results && data.results.length > 0) {
            var html = '';
            for (var i = 0; i < data.results.length; i++) {
              var r = data.results[i];
              html += '<div class="pn-tasks-manager-page-manager-suggestion-item" data-page-id="' + r.id + '">' +
                '<i class="material-icons-outlined">description</i> ' +
                '<span>' + r.title + '</span>' +
                '<small>' + r.status + '</small>' +
              '</div>';
            }
            $suggestions.html(html).show();
          } else {
            $suggestions.hide().empty();
          }
        }
      });
    }, 300);
  });

  // PAGE MANAGER: Select existing page from suggestions
  $(document).on('click', '.pn-tasks-manager-page-manager-suggestion-item', function (e) {
    e.preventDefault();
    e.stopPropagation();
    var $item = $(this);
    var $wrapper = $item.closest('.pn-tasks-manager-page-manager-wrapper');
    var $message = $wrapper.find('.pn-tasks-manager-page-manager-message');
    var $suggestions = $wrapper.find('.pn-tasks-manager-page-manager-suggestions');
    var pageId = $item.data('page-id');
    var pageOption = $wrapper.data('page-option');

    $suggestions.hide();
    $message.removeClass('pn-tasks-manager-display-none-soft').html('<p>Linking page…</p>');

    $.ajax({
      url: pn_tasks_manager_ajax.ajax_url,
      type: 'POST',
      data: {
        action: 'pn_tasks_manager_ajax',
        pn_tasks_manager_ajax_type: 'pn_tasks_manager_link_plugin_page',
        pn_tasks_manager_ajax_nonce: $('#pn_tasks_manager_nonce').val(),
        page_id: pageId,
        page_option: pageOption
      },
      dataType: 'json',
      success: function (response) {
        try {
          var data = typeof response === 'string' ? JSON.parse(response) : response;
          if (data.success) {
            $wrapper.find('.pn-tasks-manager-page-manager-create').replaceWith(
              '<div class="pn-tasks-manager-page-manager-info pn-tasks-manager-display-flex pn-tasks-manager-align-items-center">' +
                '<div class="pn-tasks-manager-page-manager-status pn-tasks-manager-display-flex pn-tasks-manager-align-items-center pn-tasks-manager-flex-1">' +
                  '<i class="material-icons-outlined pn-tasks-manager-vertical-align-middle pn-tasks-manager-color-green pn-tasks-manager-mr-10">check_circle</i> ' +
                  '<strong class="pn-tasks-manager-mr-10">' + data.page_title + '</strong>' +
                  '<span class="pn-tasks-manager-page-manager-badge">' + data.page_status + '</span>' +
                '</div>' +
                '<div class="pn-tasks-manager-page-manager-actions pn-tasks-manager-display-flex pn-tasks-manager-gap-10">' +
                  '<a href="' + data.page_url + '" target="_blank" class="pn-tasks-manager-tooltip" title="' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.view_page) ? pn_tasks_manager_i18n.view_page : 'View page') + '"><i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">visibility</i></a>' +
                  '<a href="' + data.edit_url + '" target="_blank" class="pn-tasks-manager-tooltip" title="' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.edit_page) ? pn_tasks_manager_i18n.edit_page : 'Edit page') + '"><i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">edit</i></a>' +
                  '<a href="#" class="pn-tasks-manager-page-manager-unlink-btn pn-tasks-manager-tooltip" title="' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.unlink_page) ? pn_tasks_manager_i18n.unlink_page : 'Unlink page') + '"><i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">link_off</i></a>' +
                '</div>' +
              '</div>'
            );
            $message.html('<p class="pn-tasks-manager-color-green">' + data.message + '</p>');
            setTimeout(function () { $message.addClass('pn-tasks-manager-display-none-soft'); }, 3000);
          } else {
            $message.html('<p class="pn-tasks-manager-color-red">' + (data.message || 'Error linking page.') + '</p>');
          }
        } catch (err) {
          $message.html('<p class="pn-tasks-manager-color-red">Error parsing server response.</p>');
        }
      },
      error: function () {
        $message.html('<p class="pn-tasks-manager-color-red">Connection error.</p>');
      }
    });
  });

  // PAGE MANAGER: Hide suggestions on click outside
  $(document).on('click', function (e) {
    if (!$(e.target).closest('.pn-tasks-manager-page-manager-create-form').length) {
      $('.pn-tasks-manager-page-manager-suggestions').hide();
    }
  });

  // PAGE MANAGER: Create page
  $(document).on('click', '.pn-tasks-manager-page-manager-create-btn', function (e) {
    e.preventDefault(); e.stopPropagation();
    var $btn = $(this), $wrapper = $btn.closest('.pn-tasks-manager-page-manager-wrapper');
    var $input = $wrapper.find('.pn-tasks-manager-page-manager-title-input');
    var $message = $wrapper.find('.pn-tasks-manager-page-manager-message');
    var pageTitle = $input.val().trim();
    var blockName = $wrapper.data('block-name');
    var pageOption = $wrapper.data('page-option');

    if (!pageTitle) {
      $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-red">' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.please_enter_page_title) ? pn_tasks_manager_i18n.please_enter_page_title : 'Please enter a page title.') + '</p>');
      setTimeout(function () { $message.addClass('pn-tasks-manager-display-none-soft'); }, 4000);
      return;
    }

    $btn.prop('disabled', true);
    $.ajax({
      url: pn_tasks_manager_ajax.ajax_url, type: 'POST',
      data: {
        action: 'pn_tasks_manager_ajax',
        pn_tasks_manager_ajax_type: 'pn_tasks_manager_create_plugin_page',
        pn_tasks_manager_ajax_nonce: $('#pn_tasks_manager_nonce').val(),
        page_title: pageTitle,
        block_name: blockName,
        page_option: pageOption
      },
      dataType: 'json',
      success: function (response) {
        try {
          var data = typeof response === 'string' ? JSON.parse(response) : response;
          if (data.success) {
            $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-green">' + data.message + '</p>');
            // Replace form with page info
            $wrapper.find('.pn-tasks-manager-page-manager-create').replaceWith(
              '<div class="pn-tasks-manager-page-manager-info pn-tasks-manager-display-flex pn-tasks-manager-align-items-center">' +
                '<div class="pn-tasks-manager-page-manager-status pn-tasks-manager-display-flex pn-tasks-manager-align-items-center pn-tasks-manager-flex-1">' +
                  '<i class="material-icons-outlined pn-tasks-manager-vertical-align-middle pn-tasks-manager-color-green pn-tasks-manager-mr-10">check_circle</i> ' +
                  '<strong class="pn-tasks-manager-mr-10">' + data.page_title + '</strong>' +
                  '<span class="pn-tasks-manager-page-manager-badge">Publish</span>' +
                '</div>' +
                '<div class="pn-tasks-manager-page-manager-actions pn-tasks-manager-display-flex pn-tasks-manager-gap-10">' +
                  '<a href="' + data.page_url + '" target="_blank" class="pn-tasks-manager-tooltip" title="' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.view_page) ? pn_tasks_manager_i18n.view_page : 'View page') + '"><i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">visibility</i></a>' +
                  '<a href="' + data.edit_url + '" target="_blank" class="pn-tasks-manager-tooltip" title="' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.edit_page) ? pn_tasks_manager_i18n.edit_page : 'Edit page') + '"><i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">edit</i></a>' +
                  '<a href="#" class="pn-tasks-manager-page-manager-unlink-btn pn-tasks-manager-tooltip" title="' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.unlink_page) ? pn_tasks_manager_i18n.unlink_page : 'Unlink page') + '"><i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">link_off</i></a>' +
                '</div>' +
              '</div>'
            );
          } else {
            $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-red">' + (data.message || 'An error occurred.') + '</p>');
          }
        } catch (err) {
          $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-red">Error parsing server response.</p>');
        }
      },
      error: function () {
        $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-red">Connection error. Please try again.</p>');
      },
      complete: function () { $btn.prop('disabled', false); }
    });
  });

  // PAGE MANAGER: Unlink page
  $(document).on('click', '.pn-tasks-manager-page-manager-unlink-btn', function (e) {
    e.preventDefault(); e.stopPropagation();
    var $btn = $(this), $wrapper = $btn.closest('.pn-tasks-manager-page-manager-wrapper');
    var $message = $wrapper.find('.pn-tasks-manager-page-manager-message');
    var pageOption = $wrapper.data('page-option');
    var label = $wrapper.closest('.pn-tasks-manager-input-wrapper').find('label').first().text().trim();

    if (!confirm((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.confirm_unlink_page) ? pn_tasks_manager_i18n.confirm_unlink_page : 'Are you sure you want to unlink this page? The page will not be deleted.')) return;

    $btn.prop('disabled', true);
    $.ajax({
      url: pn_tasks_manager_ajax.ajax_url, type: 'POST',
      data: {
        action: 'pn_tasks_manager_ajax',
        pn_tasks_manager_ajax_type: 'pn_tasks_manager_unlink_plugin_page',
        pn_tasks_manager_ajax_nonce: $('#pn_tasks_manager_nonce').val(),
        page_option: pageOption
      },
      dataType: 'json',
      success: function (response) {
        try {
          var data = typeof response === 'string' ? JSON.parse(response) : response;
          if (data.success) {
            $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-green">' + data.message + '</p>');
            // Replace info with create form
            $wrapper.find('.pn-tasks-manager-page-manager-info').replaceWith(
              '<div class="pn-tasks-manager-page-manager-create">' +
                '<div class="pn-tasks-manager-page-manager-create-form pn-tasks-manager-display-flex pn-tasks-manager-gap-10" style="position:relative;">' +
                  '<input type="text" aria-label="Page title" class="pn-tasks-manager-input pn-tasks-manager-page-manager-title-input pn-tasks-manager-flex-1" placeholder="' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.page_title) ? pn_tasks_manager_i18n.page_title : 'Page title') + '" value="' + label + '" autocomplete="off">' +
                  '<div class="pn-tasks-manager-page-manager-suggestions" style="display:none;"></div>' +
                  '<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-transparent pn-tasks-manager-page-manager-create-btn">' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.create_page) ? pn_tasks_manager_i18n.create_page : 'Create page') + '</button>' +
                '</div>' +
              '</div>'
            );
          } else {
            $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-red">' + (data.message || 'An error occurred.') + '</p>');
          }
        } catch (err) {
          $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-red">Error parsing server response.</p>');
        }
      },
      error: function () {
        $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-red">Connection error. Please try again.</p>');
      },
      complete: function () { $btn.prop('disabled', false); }
    });
  });

  // PAGE MANAGER: Link existing page
  $(document).on('click', '.pn-tasks-manager-page-manager-link-btn', function (e) {
    e.preventDefault(); e.stopPropagation();
    var $btn = $(this), $wrapper = $btn.closest('.pn-tasks-manager-page-manager-wrapper');
    var $message = $wrapper.find('.pn-tasks-manager-page-manager-message');
    var pageOption = $wrapper.data('page-option');
    var pageId = $btn.data('page-id');

    $btn.prop('disabled', true);
    $.ajax({
      url: pn_tasks_manager_ajax.ajax_url, type: 'POST',
      data: {
        action: 'pn_tasks_manager_ajax',
        pn_tasks_manager_ajax_type: 'pn_tasks_manager_link_plugin_page',
        pn_tasks_manager_ajax_nonce: $('#pn_tasks_manager_nonce').val(),
        page_option: pageOption,
        page_id: pageId
      },
      dataType: 'json',
      success: function (response) {
        try {
          var data = typeof response === 'string' ? JSON.parse(response) : response;
          if (data.success) {
            $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-green">' + data.message + '</p>');
            // Replace available pages with page info
            $wrapper.find('.pn-tasks-manager-page-manager-available').replaceWith(
              '<div class="pn-tasks-manager-page-manager-info pn-tasks-manager-display-flex pn-tasks-manager-align-items-center">' +
                '<div class="pn-tasks-manager-page-manager-status pn-tasks-manager-display-flex pn-tasks-manager-align-items-center pn-tasks-manager-flex-1">' +
                  '<i class="material-icons-outlined pn-tasks-manager-vertical-align-middle pn-tasks-manager-color-green pn-tasks-manager-mr-10">check_circle</i> ' +
                  '<strong class="pn-tasks-manager-mr-10">' + data.page_title + '</strong>' +
                  '<span class="pn-tasks-manager-page-manager-badge">' + data.page_status + '</span>' +
                '</div>' +
                '<div class="pn-tasks-manager-page-manager-actions pn-tasks-manager-display-flex pn-tasks-manager-gap-10">' +
                  '<a href="' + data.page_url + '" target="_blank" class="pn-tasks-manager-tooltip" title="' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.view_page) ? pn_tasks_manager_i18n.view_page : 'View page') + '"><i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">visibility</i></a>' +
                  '<a href="' + data.edit_url + '" target="_blank" class="pn-tasks-manager-tooltip" title="' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.edit_page) ? pn_tasks_manager_i18n.edit_page : 'Edit page') + '"><i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">edit</i></a>' +
                  '<a href="#" class="pn-tasks-manager-page-manager-unlink-btn pn-tasks-manager-tooltip" title="' + ((typeof pn_tasks_manager_i18n !== 'undefined' && pn_tasks_manager_i18n.unlink_page) ? pn_tasks_manager_i18n.unlink_page : 'Unlink page') + '"><i class="material-icons-outlined pn-tasks-manager-vertical-align-middle">link_off</i></a>' +
                '</div>' +
              '</div>'
            );
          } else {
            $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-red">' + (data.message || 'An error occurred.') + '</p>');
          }
        } catch (err) {
          $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-red">Error parsing server response.</p>');
        }
      },
      error: function () {
        $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="pn-tasks-manager-color-red">Connection error. Please try again.</p>');
      },
      complete: function () { $btn.prop('disabled', false); }
    });
  });

  // PAGE MANAGER: Enter key on title input triggers create
  $(document).on('keypress', '.pn-tasks-manager-page-manager-title-input', function (e) {
    if (e.which === 13) {
      e.preventDefault();
      $(this).siblings('.pn-tasks-manager-page-manager-create-btn').click();
    }
  });

  $(document).on('mousedown', '.pn-tasks-manager-user-role-select', function (e) { e.stopPropagation(); });
  function showPnTasksManagerRoleMessage(message, type) {
    var $message = $('.pn-tasks-manager-role-message');
    var className = type === 'error' ? 'pn-tasks-manager-color-red' : 'pn-tasks-manager-color-green';
    $message.removeClass('pn-tasks-manager-display-none-soft').html('<p class="' + className + '">' + message + '</p>');
    setTimeout(function () { $message.addClass('pn-tasks-manager-display-none-soft'); }, 5000);
  }
})(jQuery);
