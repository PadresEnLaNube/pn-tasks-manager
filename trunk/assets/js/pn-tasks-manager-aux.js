(function($) {
	'use strict';

  $(document).ready(function() {
    if (window.PN_TASKS_MANAGER_Tooltips) {
      PN_TASKS_MANAGER_Tooltips.init();
    }

    if ($('.pn-tasks-manager-select').length && $.fn.PN_TASKS_MANAGER_Selector) {
      $('.pn-tasks-manager-select').each(function(index) {
        if ($(this).attr('multiple') == 'true') {
          // For a multiple select
          $(this).PN_TASKS_MANAGER_Selector({
            multiple: true,
            searchable: true,
            placeholder: typeof pn_tasks_manager_i18n !== 'undefined' ? pn_tasks_manager_i18n.select_options : '',
          });
        } else {
          // For a single select
          $(this).PN_TASKS_MANAGER_Selector();
        }
      });
    }

    if ($.trumbowyg && typeof pn_tasks_manager_trumbowyg !== 'undefined' && $('.pn-tasks-manager-wysiwyg').length) {
      $.trumbowyg.svgPath = pn_tasks_manager_trumbowyg.path;
      $('.pn-tasks-manager-wysiwyg').each(function(index, element) {
        $(this).trumbowyg();
      });
    }
  });
})(jQuery);
