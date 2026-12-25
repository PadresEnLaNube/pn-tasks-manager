/**
 * PN Tasks Manager popup system.
 *
 * Every popup uses the same structure:
 *   .pn-tasks-manager-popup > .pn-tasks-manager-popup-content
 *     > .pn-tasks-manager-popup-header (fixed top, title + close)
 *     > .pn-tasks-manager-popup-body   (only scrolling region)
 *     > .pn-tasks-manager-popup-footer (fixed bottom, buttons)
 *
 * Legacy and AJAX-injected markup is normalised into that structure by
 * enhance(), so the header/close and footer buttons can never scroll
 * away or be cut off by the mobile keyboard. Popups stack: closing
 * closes the top one (e.g. add-field over the fields manager).
 */
(function($) {
  'use strict';

  var stack = [];
  var enhancing = false;
  var observer = null;
  var observer = null;
  var closeLabel = (window.pnTasksManagerPopups && pnTasksManagerPopups.close) || 'Close';

  /* Keep the popup box inside the visual viewport (keyboard-safe). */
  function syncVisualViewport() {
    var vv = window.visualViewport;
    var root = document.documentElement;
    if (vv) {
      root.style.setProperty('--pn-tasks-manager-vv-height', vv.height + 'px');
      root.style.setProperty('--pn-tasks-manager-vv-width', vv.width + 'px');
      root.style.setProperty('--pn-tasks-manager-vv-top', vv.offsetTop + 'px');
      root.style.setProperty('--pn-tasks-manager-vv-left', vv.offsetLeft + 'px');
    } else {
      root.style.setProperty('--pn-tasks-manager-vv-height', window.innerHeight + 'px');
      root.style.setProperty('--pn-tasks-manager-vv-width', window.innerWidth + 'px');
      root.style.setProperty('--pn-tasks-manager-vv-top', '0px');
      root.style.setProperty('--pn-tasks-manager-vv-left', '0px');
    }
  }
  if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', syncVisualViewport);
    window.visualViewport.addEventListener('scroll', syncVisualViewport);
  }
  window.addEventListener('resize', syncVisualViewport);
  window.addEventListener('orientationchange', syncVisualViewport);
  syncVisualViewport();

  function resolve(popup) {
    if (!popup) return $();
    if (typeof popup === 'string') return $('#' + popup.replace(/^#/, ''));
    return $(popup).first();
  }

  function closeButton() {
    return $('<button type="button" class="pn-tasks-manager-popup-close-wrapper" aria-label="Close"></button>')
      .attr('aria-label', closeLabel)
      .attr('title', closeLabel)
      .html('<i class="material-icons-outlined" aria-hidden="true">close</i>');
  }

  function isIconClose(el) {
    var $el = $(el);
    if ($el.hasClass('pn-tasks-manager-popup-close-wrapper')) return true;
    return $el.hasClass('pn-tasks-manager-popup-close') &&
      $el.find('.material-icons-outlined').length > 0 &&
      $.trim($el.text()) === 'close';
  }

  /**
   * Normalise a popup into header/body/footer. Safe to call repeatedly;
   * AJAX code that replaces .pn-tasks-manager-popup-content innerHTML is
   * picked up by the MutationObserver below.
   */
  function enhance(popup) {
    var $popup = resolve(popup);
    if (!$popup.length || enhancing) return $popup;
    enhancing = true;
    try {
      var $content = $popup.children('.pn-tasks-manager-popup-content').first();
      if (!$content.length) {
        $content = $('<div class="pn-tasks-manager-popup-content"></div>');
        $popup.append($content);
      }
      $content.removeAttr('style');

      var $header = $content.children('.pn-tasks-manager-popup-header').first();
      var $body = $content.children('.pn-tasks-manager-popup-body').first();
      var $footer = $content.children('.pn-tasks-manager-popup-footer').first();

      if (!$body.length) {
        $body = $('<div class="pn-tasks-manager-popup-body"></div>');
        $content.children().not($header).not($footer).appendTo($body);
        if ($footer.length) { $body.insertBefore($footer); } else { $content.append($body); }
      } else {
        /* Stray direct children (e.g. a message div after the footer)
           belong in the footer if there is one, otherwise in the body. */
        $content.children().not($header).not($body).not($footer).each(function() {
          if ($footer.length && $(this).is('[id$="-message"], .pn-tasks-manager-shortcode-config-message')) {
            $(this).prependTo($footer);
          } else {
            $(this).appendTo($body);
          }
        });
      }

      if (!$header.length) {
        $header = $('<div class="pn-tasks-manager-popup-header"></div>');
        $content.prepend($header);
        /* Lift the first heading (and any small lead-in before it) out of
           the scrolling body into the fixed header. */
        var $heading = $body.find('h2, h3, h4').first();
        if ($heading.length) {
          var $lead = $heading.prevAll('p').filter(function() {
            return $(this).prevAll().length === 0 || $(this).parent().is($body) || $(this).parent().children().first().is(this);
          });
          var $title = $('<div class="pn-tasks-manager-popup-title"></div>');
          $lead.appendTo($title);
          $heading.appendTo($title);
          $header.append($title);
        }
      }

      /* One canonical close button, inside the fixed header. Remove every
         legacy icon-close left in the body/footer. */
      $body.find('.pn-tasks-manager-popup-close-wrapper, .pn-tasks-manager-popup-close')
        .filter(function() { return isIconClose(this); }).remove();
      var $close = $header.children('.pn-tasks-manager-popup-close-wrapper').first();
      if ($popup.attr('data-pn-tasks-manager-close-button') === 'false') {
        $close.remove();
      } else if (!$close.length) {
        $header.append(closeButton());
      } else {
        $close.attr('type', 'button')
          .attr('aria-label', $close.attr('aria-label') || closeLabel)
          .attr('title', $close.attr('title') || closeLabel);
        /* Keep it last, but only move it when it is not already there:
           re-appending it on every pass is a childList mutation that
           retriggers the MutationObserver forever, and the button being
           removed/re-inserted between press and release stops the
           browser from ever delivering the click that closes the popup. */
        if ($header.children().last()[0] !== $close[0]) {
          $header.append($close);
        }
      }

      /* Wrap header text so it can shrink next to the close button. */
      var $headerText = $header.children().not('.pn-tasks-manager-popup-close-wrapper');
      if ($headerText.length && !$header.children('.pn-tasks-manager-popup-title').length) {
        $headerText.wrapAll('<div class="pn-tasks-manager-popup-title"></div>');
      }

      /* Legacy form popups: lift the final action row (submit/cancel)
         into the fixed footer so its buttons stay visible. The submit
         keeps its form association through the form attribute. */
      if (!$footer.length) {
        var $submit = $body.find('form input[type="submit"], form button[type="submit"]').last();
        if ($submit.length) {
          var $form = $submit.closest('form');
          var $actions = $submit.parent();
          var onlyActions = $actions.is('div') &&
            $actions.find('input:not([type="submit"]), select, textarea').length === 0 &&
            $actions.find('input[type="submit"], button, a').length > 0;
          if (onlyActions && $form.length) {
            if (!$form.attr('id')) $form.attr('id', 'pn-tasks-manager-popup-form-' + Math.random().toString(36).slice(2, 9));
            $submit.attr('form', $form.attr('id'));
            $footer = $('<div class="pn-tasks-manager-popup-footer"></div>');
            $actions.children().appendTo($footer);
            $actions.remove();
            $content.append($footer);
          }
        }
      }

      $content.attr('role', 'dialog').attr('aria-modal', 'true');
      var headingText = $.trim($header.find('h2, h3, h4').first().text());
      if (headingText) $content.attr('aria-label', headingText);
    } finally {
      enhancing = false;
      /* The normalisation above mutates the popup DOM; those records
         must not schedule another enhance() pass. Nothing external can
         interleave with this synchronous run, so draining is safe. */
      if (observer) observer.takeRecords();
    }
    return $popup;
  }

  function globalOverlay() {
    return $('.pn-tasks-manager-popup-overlay').filter(function() {
      return $(this).closest('.pn-tasks-manager-popup').length === 0;
    });
  }

  function updateChrome() {
    var anyOpen = stack.length > 0;
    document.body.classList.toggle('pn-tasks-manager-popup-open', anyOpen);
    if (!anyOpen) {
      globalOverlay().removeClass('pn-tasks-manager-popup-overlay-active')
        .addClass('pn-tasks-manager-display-none-soft').css('display', 'none');
    }
  }

  var Popups = {
    enhance: enhance,

    open: function(popup, options) {
      options = options || {};
      var $popup = resolve(popup);
      if (!$popup.length) return $popup;
      enhance($popup);
      if (typeof options.beforeShow === 'function') options.beforeShow(Popups, $popup);
      enhance($popup); /* beforeShow may have injected markup */

      if (options.afterClose) $popup.data('pnAfterClose', options.afterClose);
      if (stack.indexOf($popup[0]) === -1) stack.push($popup[0]);
      $popup.css('z-index', 100000 + stack.indexOf($popup[0]) * 10);

      var $ownOverlay = $popup.children('.pn-tasks-manager-popup-overlay');
      if ($ownOverlay.length) {
        $ownOverlay.removeClass('pn-tasks-manager-display-none-soft')
          .addClass('pn-tasks-manager-popup-overlay-active').css('display', '');
      } else {
        globalOverlay().removeClass('pn-tasks-manager-display-none-soft')
          .addClass('pn-tasks-manager-popup-overlay-active').css('display', '');
      }
      $popup.data('pnOpener', document.activeElement);
      $popup.removeClass('pn-tasks-manager-display-none-soft')
        .addClass('pn-tasks-manager-popup-active').css('display', '');
      syncVisualViewport();
      updateChrome();
      var $pnA11yFirst = $popup.find('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])').filter(':visible').first();
      if ($pnA11yFirst.length) {
        $pnA11yFirst.focus();
      } else {
        $popup.children('.pn-tasks-manager-popup-content').attr('tabindex', '-1').focus();
      }
      if (typeof options.afterShow === 'function') options.afterShow(Popups, $popup);
      return $popup;
    },

    /* Close one popup (element/id), or the top one when omitted. */
    close: function(popup) {
      var $popup = popup ? resolve(popup) : $(stack[stack.length - 1]);
      if (!$popup.length) return;
      stack = stack.filter(function(el) { return el !== $popup[0]; });
      $popup.removeClass('pn-tasks-manager-popup-active')
        .addClass('pn-tasks-manager-display-none-soft').css('display', 'none');
      $popup.children('.pn-tasks-manager-popup-overlay')
        .removeClass('pn-tasks-manager-popup-overlay-active')
        .addClass('pn-tasks-manager-display-none-soft').css('display', 'none');
      var afterClose = $popup.data('pnAfterClose');
      $popup.removeData('pnAfterClose');
      var opener = $popup.data('pnOpener');
      $popup.removeData('pnOpener');
      updateChrome();
      if (typeof afterClose === 'function') afterClose(Popups, $popup);
      if ($popup.attr('data-pn-tasks-manager-remove-on-close') === 'true') {
        $popup.remove();
      } else if (opener && document.contains(opener) && typeof opener.focus === 'function') {
        opener.focus();
      }
    },

    closeAll: function() {
      while (stack.length) Popups.close(stack[stack.length - 1]);
    },

    isOpen: function(popup) {
      var $popup = resolve(popup);
      return $popup.length > 0 && stack.indexOf($popup[0]) !== -1;
    },

    /* Replace popup content (AJAX) and re-normalise header/body/footer. */
    setContent: function(popup, html) {
      var $popup = resolve(popup);
      if (!$popup.length) return $popup;
      var $content = $popup.children('.pn-tasks-manager-popup-content').first();
      if (!$content.length) {
        $content = $('<div class="pn-tasks-manager-popup-content"></div>').appendTo($popup);
      }
      $content.html(html);
      enhance($popup);
      return $popup;
    },

    /* Build a canonical popup from parts and open it. */
    create: function(options) {
      options = options || {};
      var $popup = $('<div class="pn-tasks-manager-popup"></div>')
        .addClass(options.size ? 'pn-tasks-manager-popup-size-' + options.size : 'pn-tasks-manager-popup-size-medium')
        .addClass(options.className || '')
        .attr('data-pn-tasks-manager-remove-on-close', options.removeOnClose === false ? 'false' : 'true');
      if (options.id) $popup.attr('id', options.id);
      var $header = $('<div class="pn-tasks-manager-popup-header"></div>');
      var $title = $('<div class="pn-tasks-manager-popup-title"></div>');
      if (options.title) $title.append($('<h2></h2>').text(options.title));
      if (options.subtitle) $title.append($('<p></p>').text(options.subtitle));
      $header.append($title);
      var $body = $('<div class="pn-tasks-manager-popup-body"></div>');
      if (options.body) $body.append(options.body);
      var $content = $('<div class="pn-tasks-manager-popup-content"></div>').append($header, $body);
      if (options.footer) {
        $content.append($('<div class="pn-tasks-manager-popup-footer"></div>').append(options.footer));
      }
      $popup.append('<div class="pn-tasks-manager-popup-overlay"></div>', $content);
      $('body').append($popup);
      Popups.open($popup, options);
      return $popup;
    }
  };

  window.PN_TASKS_MANAGER_Popups = Popups;

  /* Normalise AJAX-injected markup wherever it lands. */
  if (window.MutationObserver) {
    var queued = false;
    observer = new MutationObserver(function(mutations) {
      if (enhancing || queued) return;
      var targets = [];
      mutations.forEach(function(mutation) {
        var $popup = $(mutation.target).closest('.pn-tasks-manager-popup');
        if ($popup.length && targets.indexOf($popup[0]) === -1) targets.push($popup[0]);
        $(mutation.addedNodes).filter('.pn-tasks-manager-popup').each(function() {
          if (targets.indexOf(this) === -1) targets.push(this);
        });
      });
      if (!targets.length) return;
      queued = true;
      window.requestAnimationFrame(function() {
        queued = false;
        targets.forEach(function(el) { enhance(el); });
      });
    });
    $(function() {
      observer.observe(document.body, { childList: true, subtree: true });
    });
  }

  $(document).ready(function() {
    $('.pn-tasks-manager-popup').each(function() { enhance(this); });

    $(document).on('click', '.pn-tasks-manager-popup-overlay', function(e) {
      if (e.target !== this) return;
      var $popup = $(this).closest('.pn-tasks-manager-popup');
      if ($popup.length) { Popups.close($popup); } else { Popups.close(); }
    });

    $(document).on('click', '.pn-tasks-manager-popup-close-wrapper', function(e) {
      e.preventDefault();
      Popups.close($(this).closest('.pn-tasks-manager-popup'));
    });

    /* Text cancel/close links in the footer. */
    $(document).on('click', '.pn-tasks-manager-popup-footer .pn-tasks-manager-popup-close', function(e) {
      e.preventDefault();
      Popups.close($(this).closest('.pn-tasks-manager-popup'));
    });

    $(document).on('keydown', function(e) {
      if (e.key === 'Tab' && stack.length) {
        var $pnA11yTop = $(stack[stack.length - 1]);
        var $pnA11yItems = $pnA11yTop.find('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])').filter(':visible');
        if (!$pnA11yItems.length) {
          e.preventDefault();
          return;
        }
        var pnA11yFirstEl = $pnA11yItems.first()[0];
        var pnA11yLastEl = $pnA11yItems.last()[0];
        if (e.shiftKey && document.activeElement === pnA11yFirstEl) {
          e.preventDefault();
          pnA11yLastEl.focus();
        } else if (!e.shiftKey && document.activeElement === pnA11yLastEl) {
          e.preventDefault();
          pnA11yFirstEl.focus();
        }
        return;
      }
      if ((e.key === 'Escape' || e.keyCode === 27) && stack.length) {
        e.preventDefault();
        Popups.close();
      }
    });

    /* Keep the focused field visible inside the scrolling body when the
       keyboard opens. */
    $(document).on('focusin', '.pn-tasks-manager-popup-body input, .pn-tasks-manager-popup-body select, .pn-tasks-manager-popup-body textarea', function() {
      var field = this;
      window.setTimeout(function() {
        syncVisualViewport();
        if (field.scrollIntoView) field.scrollIntoView({ block: 'nearest' });
      }, 250);
    });
  });
})(jQuery);
