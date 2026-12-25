=== PN Tasks Manager – Booking & Appointments ===
Contributors: felixmartinez, hamlet237
Donate link: https://padresenlanube.com/
Tags: booking, appointments, calendar, to-do list, project management
Requires at least: 5.9
Tested up to: 7.2
Stable tag: 1.0.165
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Online booking, appointments and team tasks for WordPress with calendars, reminders, payments and calendar sync.

== Description ==

PN Tasks Manager adds online booking and appointments to WordPress, together with team task management: visitors book a time slot from your site, you approve or reschedule, and everyone gets email reminders. It also helps you manage tasks, track time, and organize your team's workflow efficiently. Whether you're managing personal tasks, team projects, or community events, this plugin provides all the tools you need to stay organized and productive.

= Core Features =

* **Task Management**: Create, edit, and manage tasks with detailed information including titles, descriptions, dates, times, and estimated hours. Tasks support rich content editing with WordPress's built-in editor.

* **User Assignment**: Assign tasks to one or multiple users, making it easy to distribute workload and track responsibilities across your team.

* **Time Tracking**: Track estimated hours for each task and monitor completion status. The plugin calculates total hours per user for performance analysis.

* **Interactive Calendar**: View your tasks in multiple calendar formats:
  * Day view: Detailed view of tasks for a specific day
  * Week view: Overview of tasks across a week
  * Month view: Complete monthly calendar with task indicators
  * Year view: Annual overview with task distribution

* **Paid Bookings (WooCommerce)**: Charge for sessions individually or sell session packs with credits; the slot is held while the client pays and confirmed when the order is paid.
* **Recurring Tasks**: Set up tasks that repeat automatically with customizable periodicity:
  * Repeat every X days, weeks, or months (daily, weekly or monthly)
  * Completing a repeating task creates the next occurrence with the same settings, owners and category
  * Optional repeat-until date and maximum number of occurrences

* **Subtasks**: Make any task a subtask of another task you can edit. The parent task shows a checklist with completion progress and quick-add, and the task list shows subtask progress at a glance.

* **Task Categories**: Organize tasks using hierarchical categories with custom icons and colors for easy visual identification.

* **Public Tasks**: Create public tasks that any user can join, perfect for community events, volunteer opportunities, or collaborative projects.

* **ICS Calendar Export**: Export your tasks to ICS format for seamless integration with Google Calendar, Outlook, Apple Calendar, and other calendar applications.

* **User Ranking**: Track and display user rankings based on completed task hours, motivating team members and recognizing top contributors (admin-only feature).

* **Email Notifications**: Automatically notify users when tasks are assigned to them. Supports automatic email notifications for appointments (requires MailPN plugin for enhanced functionality, falls back to wp_mail).

* **Gutenberg Blocks**: Full integration with WordPress block editor. Use blocks to display:
  * Calendar views
  * Task lists
  * Joinable tasks
  * User rankings
  * Individual tasks

* **Shortcodes**: Flexible shortcode system for displaying plugin features anywhere on your site:
  * `[pn-tasks-manager-calendar]` - Display interactive calendar
  * `[pn-tasks-manager-task-list]` - Show task listings
  * `[pn-tasks-manager-joinable-tasks]` - List tasks users can join
  * `[pn-tasks-manager-users-ranking]` - Display user rankings
  * `[pn-tasks-manager-task]` - Display individual tasks
  * `[pn-tasks-manager-booking]` - Display appointment booking interface (NEW in 1.0.14)
  * `[pn-tasks-manager-call-to-action]` - Create custom call-to-action elements

* **Role-Based Permissions**: Flexible permission system that integrates with WordPress user roles. Control who can create, edit, delete, and manage tasks.

* **Multilingual Support**: Fully translation-ready with support for multiple languages including Spanish, Catalan, Basque, Galician, Italian, and Portuguese. Compatible with Polylang for multilingual sites.

* **AJAX-Powered Interface**: Fast, responsive interface with AJAX functionality for seamless user experience without page reloads.

* **Customizable Styling**: Modern, clean interface with Material Design icons. Styles can be customized to match your theme.

* **Task Status Tracking**: Mark tasks as completed and track progress through your workflow.

* **Task Attachments**: Attach files and media to tasks for better collaboration and documentation.

* **Task Locations**: Add location information to tasks for events and meetings.

* **Task Icons and Colors**: Customize task appearance with icons and colors for quick visual identification.

* **Interactive Onboarding Tutorial (NEW in 1.0.61)**: First-time user experience enhancement:
  * 5-step guided tour through plugin features
  * Spotlight effect highlighting relevant sections
  * Visual progress indicators and contextual tips
  * Mobile-responsive and keyboard-navigable
  * One-time display that respects user preferences
  * Skip/Resume functionality for flexibility

* **Smart Page Detection (NEW in 1.0.61)**: Intelligent page management system:
  * Automatically detects existing pages with plugin shortcodes
  * Recognizes both Gutenberg blocks and classic shortcodes
  * One-click linking of detected pages to plugin functions
  * Visual indicators for linked/unlinked status
  * Create new pages or link existing ones seamlessly
  * Support for Task List, Calendar, and Booking pages

* **Appointment Booking System (NEW in 1.0.14)**: Complete Calendly-style appointment scheduling system:
  * Public booking interface with 6-step flow
  * Customizable availability hours per day of the week
  * Automatic holiday management with API integration (Nager.Date)
  * Time slot management with visual availability indicators
  * Automatic email notifications (appointment confirmation, 24h reminders, cancellations)
  * WP Cron integration for automated reminder emails
  * Admin management of appointments in WordPress dashboard
  * Responsive design for mobile and desktop
  * Support for break periods during work hours
  * Custom appointment duration settings
  * Email fallback system (MailPN → wp_mail)
  * Timezone selector with auto-detection and business-to-user timezone conversion (NEW in 1.0.80)
  * Appointment approval workflow with pending/approved/rejected statuses (NEW in 1.0.80)
  * Per-instance custom slot configuration (duration, breaks, weekly schedule) (NEW in 1.0.80)
  * Custom notification email per booking instance (NEW in 1.0.80)
  * Frontend admin appointment management panel with approve/reject/set-pending actions (NEW in 1.0.80)
  * Custom booking fields per instance (text, email, phone, number, date, textarea, select, checkbox) (NEW in 1.0.80)
  * WYSIWYG welcome and success messages per booking instance (NEW in 1.0.80)
  * WhatsApp appointment reminders via the official WhatsApp Cloud API with an approved template (off by default; needs your Meta credentials), plus a pre-filled wa.me fallback link in the reminder email and management page when no API is configured (NEW in 1.0.84)
  * Automatic video-call link per confirmed appointment: unique Jitsi room with a random token by default (no keys needed), or a manual Zoom / Google Meet / custom link; included in confirmation and reminder emails, the .ics calendar file and the management page (NEW in 1.0.84)
  * Booking rules: buffer before/after each appointment, minimum booking notice (hours) and maximum booking advance (days), globally and per booking instance, enforced in availability and again on the server when booking or rescheduling (NEW in 1.0.84)
  * External calendar sync, read-only (NEW in 1.0.88): paste your private iCal URL (Google Calendar secret address / Outlook published ICS link) and/or a CalDAV calendar URL with an app password, and your busy times block booking slots. Syncs hourly by WP Cron with SSRF guards; only busy start/end times are stored, never event titles or attendees. The URL/password are stored encrypted, masked and excluded from settings export/import, and the last sync result or error is shown in Settings. CalDAV is limited to a direct calendar collection URL with basic auth (Nextcloud, ownCloud, Fastmail, ...): no discovery and no OAuth, so Google/Outlook/iCloud must use the private iCal URL. Nothing is ever written back to your calendar
  * Booking waitlist (NEW in 1.0.88): visitors can join the waitlist for a full slot with their email and explicit consent (honeypot + rate limit). When a cancellation frees the slot, the first person is emailed an offer link and the slot is held for them until the offer expires (configurable, default 12 hours), then the next person is offered. Entries are admin-only and deleted 30 days after the slot
  * PN automation trigger (NEW in 1.0.88): every created booking fires do_action('pn_automation_trigger', 'booking.created', $context) with the appointment and customer details, so PN Customers Manager / MailPN automations can react

= Use Cases =

* **Project Management**: Organize team projects with assigned tasks and deadlines
* **Event Planning**: Schedule and manage events with recurring dates
* **Community Management**: Create public tasks for community participation
* **Time Tracking**: Monitor time spent on various activities and projects
* **Team Collaboration**: Assign and track tasks across team members
* **Personal Organization**: Manage personal tasks and schedules
* **Appointment Scheduling**: Accept online bookings from clients and customers
* **Service Businesses**: Schedule appointments for consultations, services, or meetings

= Technical Features =

* Custom Post Type implementation for tasks
* Hierarchical taxonomy system for categories
* REST API integration (with security controls)
* WordPress coding standards compliant
* Optimized database queries
* Security-focused with nonce verification and capability checks
* Compatible with WordPress 5.9 and higher
* PHP 7.2+ required

This plugin is perfect for WordPress sites that need a robust task management system without the complexity of external services. It integrates seamlessly with WordPress's native features and works with any WordPress theme.

= Key Developer Files =

* `includes/class-pn-tasks-manager-ai.php` - AI layer (abilities, REST, OpenAPI, webhooks, llms.txt, schema.org JSON-LD)
* `includes/class-pn-tasks-manager-notifications.php` - Suite notification integration
* `includes/class-pn-tasks-manager-features.php` - WhatsApp reminders, video calls, booking rules
* `includes/class-pn-tasks-manager-phase2.php` - External calendar sync, waitlist, subtasks, recurring tasks
* `includes/class-pn-tasks-manager-woocommerce.php` - WooCommerce paid bookings with session credits

= Public Helper Methods =

* `PN_TASKS_MANAGER_AI::register()` - Register AI layer hooks
* `PN_TASKS_MANAGER_AI::is_enabled()` - Check AI integrations setting
* `PN_TASKS_MANAGER_Features::resolve_booking_rules()` - Get combined global/per-instance booking rules
* `PN_TASKS_MANAGER_Phase2::external_busy_intervals()` - Get external calendar busy times
* `PN_TASKS_MANAGER_Phase2::subtask_progress()` - Get subtask completion progress
* `PN_TASKS_MANAGER_WooCommerce::enabled()` - Check if paid bookings are enabled


= AI & automation =

PN Tasks Manager exposes a safe, documented surface for AI agents and automation tools (Settings > AI integrations; on by default, public read can be restricted to authenticated users, and the whole layer can be switched off):

* **WordPress Abilities API** (WordPress 6.9+, category `pn-suite`): `pn/task-create` (create a task and notify assignees), `pn/booking-availability` (free slots only, never personal data, rate-limited) and `pn/booking-create` (book an appointment; approval and notification settings are resolved server-side, confirmation emails follow your email settings).
* **REST API** under the shared PN namespace, reusing the same operations: `POST /wp-json/pn/v1/tasks`, `GET /wp-json/pn/v1/booking/availability?date=YYYY-MM-DD` and `POST /wp-json/pn/v1/booking`. Discovery index at `GET /wp-json/pn/v1/abilities` and an OpenAPI 3.0 document at `GET /wp-json/pn/v1/openapi.json`. Authenticate with a WordPress Application Password for a user with the matching capability (create tasks / create appointments); availability is public-safe unless you turn public read off.
* **Signed webhook**: set a webhook URL and secret in Settings > AI integrations to receive a `booking.created` POST signed with HMAC SHA-256 (`X-PN-Signature: sha256=<hex>` over the raw JSON body, versioned payload). The payload contains no personal data. The secret is stored encrypted, shown masked and never included in settings export/import.
* **AI search**: a virtual `/llms.txt` describing the site and its PN capabilities (shared across PN plugins), and schema.org `Service` structured data with opening hours and a ReserveAction on the public booking page. AI crawlers are not blocked by default; to opt out, disallow them in your robots.txt and switch public read off.

= PN Suite Pro (optional add-on) =

PN Suite Pro is a separate, optional add-on for the PN suite, available from https://padresenlanube.com/ (pricing placeholder). Across the suite it adds conditional CRM automations (conditions and trigger-wide gates), branded agency reports (printable HTML, Print to PDF), white-label branding, generic OIDC single sign-on and priority support. There is no Tasks-specific module in 1.0.1. This free plugin is complete on its own: no feature is locked, time-limited or quota-limited, and Pro is installed by you, never by this plugin.

== Credits ==
This plugin stands on the shoulders of giants

Owl Carousel v2.3.4
Licensed under: SEE LICENSE IN https://github.com/OwlCarousel2/OwlCarousel2/blob/master/LICENSE
Copyright 2013-2018 David Deutsch
https://owlcarousel2.github.io/OwlCarousel2/
https://github.com/OwlCarousel2/OwlCarousel2/blob/develop/dist/owl.carousel.js

Trumbowyg v2.27.3 - A lightweight WYSIWYG editor
alex-d.github.io/Trumbowyg/
License MIT - Author : Alexandre Demode (Alex-D)
https://github.com/Alex-D/Trumbowyg/blob/develop/src/ui/sass/trumbowyg.scss
https://github.com/Alex-D/Trumbowyg/blob/develop/src/ui/sass/trumbowyg.scss
https://github.com/Alex-D/Trumbowyg/blob/develop/src/trumbowyg.js


== Installation ==

1. Upload `pn-tasks-manager.php` to the `/wp-content/plugins/` directory
1. Activate the plugin through the 'Plugins' menu in WordPress

== Frequently Asked Questions ==

= How do I add online booking to my WordPress site? =

Activate the plugin, open PN Tasks Manager > Settings, enable appointment booking, set your availability hours and holidays, then add the booking block or the `[pn-tasks-manager-booking]` shortcode to a page. Visitors pick a day and time, and you receive the appointment in your dashboard.

= Can I approve appointments before they are confirmed? =

Yes. Enable the approval workflow and new bookings arrive as pending. You can approve, reject or set them back to pending from the appointment list or the frontend admin panel, and the visitor is notified by email.

= Does it send appointment reminders? =

Yes. Confirmation, modification, cancellation and 24-hour reminder emails are sent automatically. If MailPN is active it is used for delivery; otherwise the plugin falls back to wp_mail().

= Can it send WhatsApp reminders? =

Yes, with the official WhatsApp Cloud API. In Settings > WhatsApp Reminders & Video Calls, enable WhatsApp reminders and save your phone number ID, a permanent access token (stored encrypted) and the name/language of an approved template whose body has four variables: {{1}} client name, {{2}} date, {{3}} time, {{4}} video-call or management link. Reminders are scheduled by WP Cron the configured number of hours before the appointment, only for clients who opted in on the booking form and gave their number in international format (+country code). Without Cloud API credentials nothing can be sent automatically: set your business WhatsApp number instead and clients get a pre-filled wa.me link in the reminder email and on their management page, which they tap to message you.

= Does it add a video-call link to appointments? =

Yes. When an appointment is confirmed, a video-call link is generated and included in the confirmation and reminder emails, the .ics calendar file and the appointment management page. Jitsi is the default provider and creates a unique room per appointment with a random token, with no account or keys needed (you can point it at your own Jitsi domain). Zoom and Google Meet use a single manual link you configure (for example your Zoom personal meeting room) for every appointment: creating unique Zoom/Meet meetings would need OAuth access to your account, which this plugin does not collect. Video calls can be disabled in settings.

= Can I add buffers or limit how far ahead people can book? =

Yes. Settings include buffer before/after each appointment (minutes), minimum booking notice (hours) and maximum booking advance (days). Each booking instance can override any of them in its own configuration (empty inherits the global value, 0 disables the rule for that instance). The rules shape the availability calendar and are validated again on the server when a booking is created or rescheduled.

= How are time zones handled? =

Visitors can see and change their time zone in the booking form. Slots are converted from your business time zone to theirs, and both times are stored with the appointment.

= Can I manage team tasks as well as bookings? =

Yes. Create tasks, assign them to one or more users, organize them in categories, make them recurring, let users join public tasks, and follow everything in day, week, month and year calendar views.

= Can I sync tasks with Google Calendar or Outlook? =

Yes. Tasks can be exported in ICS format, which Google Calendar, Outlook and Apple Calendar can import.

= Which shortcodes and blocks are available? =

Blocks and shortcodes are available for the calendar, task list, joinable tasks, user rankings, individual tasks and the booking interface (`[pn-tasks-manager-booking]`). Each instance can have its own title, description and booking settings.

= I closed the setup tutorial. Can I see it again? =

Yes. Use the "Replay tutorial" link in the settings footer at any time.

= Is the plugin translation-ready? =

Yes. The base language is English and translations are included (Spanish, Catalan, Basque, Galician, Italian and Portuguese). It is also compatible with Polylang.

= How do I get support? =

Use the support forum on WordPress.org or contact us at info@padresenlanube.com. Documentation is at https://padresenlanube.com/plugins/pn-tasks-manager/

= How do I uninstall the plugin? =

Deactivate and delete it from the Plugins screen. Your tasks and appointments are kept unless you enable the option to remove plugin options on deactivation; back up your data first either way.

== Screenshots ==

1. See every booking and task at a glance in the calendar.
2. Let visitors book an appointment from your site in a few clicks.
3. Assign tasks to your team and track who is doing what.
4. Automatic confirmations and reminders, so nobody misses an appointment.
5. Set your availability, breaks and holidays once, and forget about double bookings.

== External services ==

This plugin can optionally import public holidays from the Nager.Date API (https://date.nager.at/) when an administrator clicks the holiday import button in the settings. Only the selected country code and year are sent; no personal data is transmitted. See the Nager.Date terms at https://date.nager.at/Api and privacy information at https://date.nager.at/.

If the administrator enables WhatsApp reminders and saves WhatsApp Cloud API credentials, appointment reminders are sent through Meta's WhatsApp Cloud API (https://graph.facebook.com/). For each reminder the plugin sends the client's phone number, first name as entered, appointment date and time, and the video-call or management link, using the administrator's approved template. This only happens for confirmed appointments where the client opted in on the booking form. See Meta's terms at https://www.whatsapp.com/legal/business-terms and privacy policy at https://www.whatsapp.com/legal/privacy-policy.

Video-call links point to the configured provider (meet.jit.si by default, a self-hosted Jitsi domain, or the administrator's manual Zoom/Google Meet/custom link). The plugin itself sends no data to those services; data is only shared when someone opens the link and joins the call, under that provider's terms.

== Changelog ==

= 1.0.165 =
* Seasonal decorations: at Christmas the plugin's popups now hang a Santa stocking on their left edge, half outside the frame so it never covers content, and smaller on small screens; the Halloween ornament is unchanged.

= 1.0.164 =
* Seasonal decorations: the top edge of the plugin's popups now wears the same thin, irregular strip of snow as the buttons and section headers (one of six silhouettes of plain white snow, dealt at random by the shared script, the bare third included) instead of the old scalloped band, and buttons hosted inside popups are dealt their snow like any other button.

= 1.0.163 =
* Plugin Check fixes: added the missing translators comment for the file field remove label and a justified phpcs:ignore annotation for the upload item markup echoed by the Forms class (built internally from escaped values).


= 1.0.162 =
* Accessibility fix: the uploaded-file icon in Forms file fields now renders in a darkened variant of the main colour (55% main colour mixed with black), so it meets the WCAG 1.4.11 non-text contrast minimum of 3:1 against its light chip background in every colour scheme (the default cyan of PN Learning Manager goes from 1.27:1 to 4.02:1, and site-customised main colours are darkened the same way).


= 1.0.161 =
* Minimalist close buttons: the close control in popups and side panels is now just the close icon on a transparent background (no coloured disc behind it), with a subtle neutral hover/focus shade, hardened so theme and page-builder button styles cannot paint it.
* Seasonal decorations: the Christmas snow on buttons, floating tabs and section headers is now a thin strip of snow running the whole width of the top edge - six different irregular silhouettes of plain white snow with only a whisper of neutral grey shading at the bottom and a soft neutral shadow underneath, the blue tint gone - dealt at random by the seasonal script with a random mirror, while about a third of the elements stay bare, so neighbouring buttons no longer wear the same snow.

= 1.0.160 =
* Seasonal decorations: the Christmas snow piles on buttons, floating tabs and section headers are now natural drifts of accumulated snow - an irregular, stroke-free silhouette, white with a very soft cool shading at the base and a soft shadow underneath - resting on the top edge from behind, with the bulk above the edge and only a thin tongue over the face. Each pile also lands at a random spot now: the seasonal script gives every decorated element its own side, mirror and offset along the edge, so no two buttons wear their snow in the same place.

= 1.0.159 =
* Seasonal decorations: the snow piles on buttons, floating tabs and section headers are now bigger comic-style mounds with a darker outline and a soft shadow, clearly visible on light backgrounds too, and the Christmas gifts picture now has a transparent background instead of the white box.


= 1.0.158 =
* Forms: the file, image, video and audio upload fields now use an intuitive drop zone (click to choose or drag and drop) with a per-file row showing a type icon, name and size, and minimalist Material icon actions to replace or remove each file. Dropped files upload right away with the shared Data loader while they are sent. Field names, stored values and field configuration are unchanged.
* Add AI & automation layer (PN_TASKS_MANAGER_AI class) with WordPress Abilities API (WordPress 6.9+): abilities pn/task-create, pn/booking-availability and pn/booking-create with JSON schemas and agent-oriented descriptions
* Add REST API endpoints under /wp-json/pn/v1/ namespace (POST /tasks, GET /booking/availability, POST /booking, GET /abilities, GET /openapi.json) with Application Password authentication
* Add signed booking.created outgoing webhook (HMAC SHA-256, X-PN-Signature header, versioned payload); URL and secret stored encrypted, masked and excluded from settings export/import
* Add virtual /llms.txt for AI search discovery, and schema.org Service JSON-LD with opening hours and ReserveAction on the public booking page
* Add MCP metadata on Tasks abilities for the official WordPress MCP Adapter
* Add suite notification system (PN_TASKS_MANAGER_Notifications class) registering booking_created and booking_confirmed events in the shared pn_notification_catalog
* Add WhatsApp reminders via official WhatsApp Cloud API with template messages, opt-in checkbox on the booking form, international number validation, rate limiting per template, cron-based scheduling, and fallback pre-filled wa.me link
* Add automatic video-call link per confirmed appointment: Jitsi (default, unique room per appointment), or manual single Zoom/Google Meet/custom link configured by admin; included in confirmation/reminder emails, .ics file and management page
* Add booking rules system: buffer before/after (minutes), minimum notice (hours) and maximum advance (days) globally and per booking instance
* Add external calendar sync (read-only, busy-only): private iCal URL and/or CalDAV calendar collection URL with app password; hourly WP Cron fetch with SSRF guards; parses DTSTART/DTEND/DURATION, simple RRULE, EXDATE and RECURRENCE-ID; caches busy times only; URL and password stored encrypted
* Add personal calendar sync per booking instance: each booking calendar can inherit the global external sync, sync its own personal calendar, or opt out
* Add booking waitlist: full slots offer a waitlist form with email and explicit consent; on cancellation the first person is emailed a tokenised offer link
* Add recurring tasks: completing a repeating task generates the next occurrence (every X days/weeks/months), carrying over owners, category, parent and settings
* Add subtasks: parent-task field (cycle-safe), checklist with progress and quick-add in the task view
* Add paid bookings with WooCommerce: single-session product, session packs with credits (grant on paid order, spend on booking, restore on cancellation, optional expiry, guest purchases claimed on login), payment hold with automatic release, [pn-tasks-manager-session-credits] shortcode
* Add WooCommerce product selector in settings and booking popup replacing manual product ID entry
* Add per-instance payment override: inherit global setting, always require payment, or never require payment
* Add calendar forecast range per booking instance with days/months mode
* Add owner_user_id per booking calendar: assign a WordPress user as the calendar owner; only that owner's appointments block availability on this calendar
* Add pre-session intake form per booking calendar: age range, occupation, reason and goal fields with explicit consent, visible only to administrators and the calendar owner
* Add delete appointment action with permanent deletion, session credit restoration and confirmation dialog
* Add lazy settings sections: the settings screen renders each section as a header and loader, loading fields via AJAX on first open
* Add dedicated settings save endpoint: reads posted fields directly, allowlists them and saves field by field with per-field sanitization
* Add unified popup system for the whole plugin with header fixed, body scrolling, footer fixed
* Add interactive onboarding tutorial with 5-step guided tour, spotlight highlighting, progress indicators and keyboard navigation
* Add smart page detection: automatically detects existing pages with plugin shortcodes with one-click linking
* Add per-instance shortcode configuration system: custom title, description and featured image for each shortcode instance
* Add calendar attribute to the booking shortcode: [pn-tasks-manager-booking calendar="slug"] for stable persistent IDs
* Add "Replay tutorial" link in the settings footer
* Add recommended plugins modal listing the full PN suite
* Add Suite Pro section at the bottom of the Settings screen
* Add empty states with "create your first" call to action for Tasks and Appointments lists
* Add appointment approval workflow with pending/approved/rejected statuses
* Add custom notification email per booking instance
* Add WYSIWYG welcome and success messages per booking instance
* Add timezone selector with auto-detection and business-to-user timezone conversion
* Add frontend admin appointment management panel with approve/reject/set-pending/delete actions
* Add custom booking fields per instance (text, email, phone, number, date, textarea, select, checkbox)
* Add status badges (Pending, Confirmed, Cancelled, Payment pending) with translated labels
* Add Due date and Status columns to task list in wp-admin, due date sortable
* Add conditional front-end and admin asset loading
* Add visible keyboard focus and aria-labels on icon-only buttons for accessibility
* Add translators comments and ordered placeholders in i18n sprintf() strings
* Add ABSPATH direct access protection to admin and public display templates
* Add PN automation trigger: every created booking fires do_action('pn_automation_trigger', 'booking.created', $context)
* Change settings checkboxes to store the plugin-wide 'on' value
* Change appointment permission checks to allow calendar owner in addition to manage_options
* Change appointment listing to filter by owner_user_id for non-admin users
* Configuration popup fields now render through the Forms class
* Configuration popup shows inherited global values directly in each field
* Remove Visual Flow and decorative icons from buttons
* Remove PHP session started for unlogged form saves
* Remove all PHP variable variables across AJAX handlers
* Remove Gmail-specific SSL verification disable block
* Replace date() with wp_date()/gmdate() throughout
* Replace unlink() with wp_delete_file()
* Replace extract(shortcode_atts()) with direct $atts array access
* Replace unserialize() with maybe_unserialize()
* Replace string concatenation inside __() with sprintf() and positional placeholders
* Replace hardcoded padresenlanube.com URL with constant for menu icon SVG
* Fix WooCommerce price display showing raw HTML entities
* Fix rescheduling an appointment no longer calling a non-existent reminder method
* Fix approving/cancelling an appointment now detecting the status transition
* Fix appointments with custom duration now storing that duration/end time
* Fix booking configuration popup day switches: data-day passes through wp_kses
* Fix fatal sprintf() error on the booking page in translated locales
* Fix popup close button: the normaliser no longer re-inserts the button endlessly
* Fix custom fields modal closing: only remove the topmost modal overlay
* Fix broken error handler in "mark all read" AJAX call
* Fix switch slider knobs vertically centred; switches no longer shrink in flex rows
* Fix welcome tutorial popup scrolls internally
* Fix memory pattern: Forms user role selector and task options no longer load every user as a full object
* Fix open redirect vulnerability in click tracking
* Fix IP spoofing in click tracking
* Fix restored spaces around placeholders in all seven translations
* Fix AI layer registered at plugin load so the wp_abilities_api_init hook is never missed
* Security: task view enforces calendar visibility rules
* Security: public booking check by email returns only whether a future confirmed appointment exists and is rate-limited
* Security: updating an appointment requires the management token, the owner, or an admin
* Security: booking configuration resolved server-side; client-supplied values are ignored
* Security: rate limiting (5 bookings per hour per IP and email) and honeypot on public bookings
* Security: ICS download requires login and only includes tasks visible to the user
* Security: custom fields validated against the fields configured for the booking instance
* Security: appointment management links expire 7 days after the appointment date
* Security: add capability checks to previously unprotected admin AJAX handlers
* Suite button classes pin essential properties with !important so themes cannot restyle them
* Suite popups render above the Cookies Manager floating button and banner
* Mobile/tablet usability improvements (360/768/1024px)
* Admin menu moved into the shared PN suite menu block (position 80.4)
* Complete Italian, Portuguese, Catalan, Galician, Asturian and Basque translations added
* Spanish translation revised to informal address throughout
* Bundle Material Icons Outlined icon font locally replacing Google Fonts CDN
* Rewrite uninstall.php with complete cleanup
