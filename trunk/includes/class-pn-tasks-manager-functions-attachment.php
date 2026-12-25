<?php
/**
 * Define the attachments management functionality.
 *
 * Loads and defines the attachments management files for this plugin so that it is ready for attachment creation, edition or removal.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Functions_Attachment {
	// The former pn_tasks_manager_insert_attachment_from_url() method
	// was removed in 1.0.155: it fetched an arbitrary URL into the
	// media library with no URL validation and had no callers anywhere
	// in the plugin (dead code with an SSRF-shaped surface).
}
