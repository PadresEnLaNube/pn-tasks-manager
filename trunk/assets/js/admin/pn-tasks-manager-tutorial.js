/**
 * PN Tasks Manager - Tutorial Onboarding
 *
 * @package PN_TASKS_MANAGER
 * @since 1.0.0
 */

(function ($) {
  'use strict';

  var currentStep = 1;
  var totalSteps = 5;
  // Incremented on every step change so delayed callbacks queued by a
  // previous step can never reposition the spotlight onto its old target
  // (that stale-timer race made the highlight lag one step behind).
  var stepToken = 0;
  var $overlay = $('#pn-tasks-manager-tutorial-overlay');
  var $spotlight = $('.pn-tasks-manager-tutorial-spotlight');
  var $tutorialBox = $('.pn-tasks-manager-tutorial-box');

  // Initialize tutorial
  function initTutorial() {
    if ($overlay.length === 0) return;

    // Allow scrolling on body when tutorial is active
    $('body').css('overflow', 'auto');

    // Update spotlight position on scroll, always for the current step
    // (not whichever step happens to be fading in/out).
    $(window).on('scroll.tutorial', function() {
      if (!$overlay.is(':visible')) return;
      var token = stepToken;
      clearTimeout(window.tutorialScrollTimeout);
      window.tutorialScrollTimeout = setTimeout(function() {
        if (token !== stepToken) return;
        positionTutorial($('.pn-tasks-manager-tutorial-step[data-step="' + currentStep + '"]'));
      }, 50);
    });

    // Show the tutorial overlay
    $overlay.fadeIn(300, function () {
      // Wait a bit more for everything to settle
      setTimeout(function() {
        showStep(1);
      }, 100);
    });
  }

  // Show specific step. Synchronous on purpose: the step, its section and
  // the spotlight must all refer to the same target at the same time.
  function showStep(step) {
    currentStep = step;
    var token = ++stepToken;

    $('.pn-tasks-manager-tutorial-step').hide();
    var $currentStep = $('.pn-tasks-manager-tutorial-step[data-step="' + step + '"]');
    $currentStep.show();

    // Hide the spotlight until it is positioned on this step's target,
    // so it never sits over the previous step's section.
    $spotlight.hide();
    processStepPositioning($currentStep, token);
  }

  // Expand the target section (if collapsed), scroll to it, and only then
  // position the spotlight — measured after layout and scroll settle.
  function processStepPositioning($currentStep, token) {
    var target = $currentStep.data('target');
    var $target = target ? $(target) : $();

    if ($target.length === 0) {
      positionTutorial($currentStep);
      return;
    }

    var needsExpand = $target.hasClass('pn-tasks-manager-section-wrapper') &&
      $target.find('.pn-tasks-manager-toggle-content').first().hasClass('pn-tasks-manager-display-none-soft');

    if (needsExpand) {
      $target.find('.pn-tasks-manager-toggle').first().click();
    }

    // fadeToggle() on the section takes ~400ms; wait it out before
    // measuring, otherwise the rect belongs to the collapsed layout.
    setTimeout(function () {
      if (token !== stepToken) return;
      var targetOffset = Math.max(0, $target.offset().top - 100);
      $('html, body').stop(true).animate({ scrollTop: targetOffset }, 250, function () {
        if (token !== stepToken) return;
        positionTutorial($currentStep);
      });
    }, needsExpand ? 430 : 0);
  }

  // Position tutorial elements around target
  function positionTutorial($step) {
    var windowWidth = $(window).width();
    var target = $step.data('target');


    // On medium and small screens (< 1200px), always center the tutorial box
    if (windowWidth < 1200) {
      $spotlight.hide();
      $tutorialBox.css({
        position: 'fixed',
        top: '50%',
        left: '50%',
        transform: 'translate(-50%, -50%)',
        maxWidth: '420px',
        width: 'calc(100% - 40px)'
      });
      return;
    }

    if (!target) {
      // No specific target, center the tutorial box
      $spotlight.hide();
      $tutorialBox.css({
        position: 'fixed',
        top: '50%',
        left: '50%',
        transform: 'translate(-50%, -50%)',
        maxWidth: '420px',
        width: '90%'
      });
      return;
    }

    var $target = $(target);

    if ($target.length === 0) {
      $spotlight.hide();
      $tutorialBox.css({
        position: 'fixed',
        top: '50%',
        left: '50%',
        transform: 'translate(-50%, -50%)',
        maxWidth: '420px',
        width: '90%'
      });
      return;
    }

    // Wait a bit more to ensure section is fully expanded and visible
    if (!$target.is(':visible')) {
      var retryToken = stepToken;
      setTimeout(function() {
        if (retryToken === stepToken) positionTutorial($step);
      }, 200);
      return;
    }

    // Show and position spotlight (only on large screens)
    // Use getBoundingClientRect for fixed positioning
    var targetRect = $target[0].getBoundingClientRect();
    var targetWidth = $target.outerWidth();
    var targetHeight = $target.outerHeight();
    var scrollTop = $(window).scrollTop();
    var scrollLeft = $(window).scrollLeft();


    // Ensure we have valid dimensions
    if (!targetRect || targetWidth === 0 || targetHeight === 0) {
      var retryToken2 = stepToken;
      setTimeout(function() {
        if (retryToken2 === stepToken) positionTutorial($step);
      }, 200);
      return;
    }

    // Position spotlight using fixed positioning (relative to viewport)
    $spotlight.css({
      display: 'block',
      top: (targetRect.top - 10) + 'px',
      left: (targetRect.left - 10) + 'px',
      width: (targetWidth + 20) + 'px',
      height: (targetHeight + 20) + 'px'
    });

    // Position tutorial box near the target (using fixed positioning to match spotlight)
    var boxWidth = 400;
    var boxLeft = targetRect.left + targetWidth + 30;
    var boxTop = targetRect.top;

    // If box would go off right side, position it to the left
    if (boxLeft + boxWidth > windowWidth) {
      boxLeft = targetRect.left - boxWidth - 30;
    }

    // If box would go off left side, position it centered
    if (boxLeft < 0) {
      boxLeft = (windowWidth - boxWidth) / 2;
      boxTop = targetRect.top + targetHeight + 20;
    }

    // Ensure box stays on screen vertically
    var boxHeight = $tutorialBox.outerHeight();
    var windowHeight = $(window).height();
    if (boxTop + boxHeight > windowHeight) {
      boxTop = windowHeight - boxHeight - 20;
    }
    if (boxTop < 20) {
      boxTop = 20;
    }

    $tutorialBox.css({
      position: 'fixed',
      top: boxTop + 'px',
      left: boxLeft + 'px',
      maxWidth: boxWidth + 'px',
      width: boxWidth + 'px',
      transform: 'none'
    });

    // Adjust on window resize
    $(window).off('resize.tutorial').on('resize.tutorial', function () {
      positionTutorial($step);
    });
  }

  // Next step
  $(document).on('click', '.pn-tasks-manager-tutorial-next', function (e) {
    e.preventDefault();
    if (currentStep < totalSteps) {
      showStep(currentStep + 1);
    }
  });

  // Previous step
  $(document).on('click', '.pn-tasks-manager-tutorial-prev', function (e) {
    e.preventDefault();
    if (currentStep > 1) {
      showStep(currentStep - 1);
    }
  });

  // Skip tutorial
  $(document).on('click', '.pn-tasks-manager-tutorial-skip', function (e) {
    e.preventDefault();
    if (confirm((window.pnTasksManagerTutorial && pnTasksManagerTutorial.i18n && pnTasksManagerTutorial.i18n.skipConfirm) || 'Are you sure you want to skip the tutorial? You can replay it any time from the settings footer.')) {
      closeTutorial(false);
    }
  });

  // Finish tutorial
  $(document).on('click', '.pn-tasks-manager-tutorial-finish', function (e) {
    e.preventDefault();
    closeTutorial(true);
  });

  // Close tutorial with ESC key
  $(document).on('keydown.tutorial', function (e) {
    if (e.key === 'Escape' || e.keyCode === 27) {
      if ($overlay.is(':visible')) {
        e.preventDefault();
        if (confirm((window.pnTasksManagerTutorial && pnTasksManagerTutorial.i18n && pnTasksManagerTutorial.i18n.skipConfirm) || 'Are you sure you want to skip the tutorial? You can replay it any time from the settings footer.')) {
          closeTutorial(false);
        }
      }
    }
  });

  // Close tutorial
  function closeTutorial(completed) {
    // Collapse all expanded sections before closing
    $('.pn-tasks-manager-section-wrapper').each(function() {
      var $section = $(this);
      var $content = $section.find('.pn-tasks-manager-toggle-content').first();

      // If section is expanded, collapse it
      // Use :visible instead of class check — fadeToggle() overrides
      // the class via inline style="display:block" without removing it
      if ($content.is(':visible')) {
        $section.find('.pn-tasks-manager-toggle').first().click();
      }
    });

    // Scroll to top of the page
    $('html, body').animate({ scrollTop: 0 }, 400);

    $overlay.fadeOut(300, function () {
      $overlay.remove();
    });

    // Re-enable body scrolling
    $('body').css('overflow', '');

    // Save completion status
    $.ajax({
      url: pnTasksManagerTutorial.ajaxUrl,
      type: 'POST',
      data: {
        action: 'pn_tasks_manager_ajax',
        pn_tasks_manager_ajax_type: 'pn_tasks_manager_complete_tutorial',
        pn_tasks_manager_ajax_nonce: pnTasksManagerTutorial.nonce,
        completed: completed ? 1 : 0
      }
    });

    // Uncheck the tutorial checkbox in System settings in real-time
    var tutorialCheckbox = document.getElementById('pn_tasks_manager_show_tutorial');
    if (tutorialCheckbox) {
      tutorialCheckbox.checked = false;
      tutorialCheckbox.dispatchEvent(new Event('change', { bubbles: true }));
    }

    // Clean up event listeners
    $(window).off('resize.tutorial');
    $(window).off('scroll.tutorial');
    $(document).off('keydown.tutorial');
    $(document).off('mousedown.tutorialdrag');
    $(document).off('mousemove.tutorialdrag');
    $(document).off('mouseup.tutorialdrag');

    // Clear any pending scroll timeout
    if (window.tutorialScrollTimeout) {
      clearTimeout(window.tutorialScrollTimeout);
    }
  }

  // Make tutorial draggable by header
  var isDragging = false;
  var dragOffset = { x: 0, y: 0 };

  $(document).on('mousedown.tutorialdrag', '.pn-tasks-manager-tutorial-header', function (e) {
    // Don't drag if clicking on skip button
    if ($(e.target).closest('.pn-tasks-manager-tutorial-skip').length > 0) {
      return;
    }

    isDragging = true;

    // Get current position
    var tutorialPos = $tutorialBox.offset();

    // Calculate offset from mouse to tutorial box top-left corner
    dragOffset.x = e.pageX - tutorialPos.left;
    dragOffset.y = e.pageY - tutorialPos.top;

    // Change cursor
    $tutorialBox.css('cursor', 'grabbing');
    $('.pn-tasks-manager-tutorial-header').css('cursor', 'grabbing');

    // Prevent text selection while dragging
    e.preventDefault();
  });

  $(document).on('mousemove.tutorialdrag', function (e) {
    if (!isDragging) return;

    // Calculate new position
    var newLeft = e.pageX - dragOffset.x;
    var newTop = e.pageY - dragOffset.y;

    // Get window dimensions
    var windowWidth = $(window).width();
    var windowHeight = $(window).height();
    var boxWidth = $tutorialBox.outerWidth();
    var boxHeight = $tutorialBox.outerHeight();

    // Keep within bounds
    newLeft = Math.max(10, Math.min(newLeft, windowWidth - boxWidth - 10));
    newTop = Math.max(10, Math.min(newTop, windowHeight - boxHeight - 10));

    // Position the tutorial box
    $tutorialBox.css({
      position: 'fixed',
      left: newLeft + 'px',
      top: newTop + 'px',
      transform: 'none'
    });

    // Hide spotlight while dragging for better UX
    $spotlight.hide();
  });

  $(document).on('mouseup.tutorialdrag', function (e) {
    if (isDragging) {
      isDragging = false;

      // Reset cursor
      $tutorialBox.css('cursor', '');
      $('.pn-tasks-manager-tutorial-header').css('cursor', 'move');
    }
  });

  // Initialize on document ready
  $(document).ready(function () {
    // Ensure page is fully rendered before initializing
    setTimeout(function () {
      initTutorial();

      // Set cursor on header to indicate it's draggable
      setTimeout(function() {
        $('.pn-tasks-manager-tutorial-header').css('cursor', 'move');
      }, 400);
    }, 600);
  });

})(jQuery);
