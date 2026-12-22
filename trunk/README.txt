=== PN Tasks Manager – Booking & Appointments ===
Contributors: felixmartinez, hamlet237
Donate link: https://padresenlanube.com/
Tags: booking, appointments, calendar, to-do list, project management
Requires at least: 5.9
Tested up to: 7.2
Stable tag: 1.0.141
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Bookings, appointments and tasks for WordPress: multi-calendar scheduling, external calendar sync, WhatsApp and email reminders, video-call links, WooCommerce paid bookings, pre-session intake forms, AI integrations and team task management with subtasks, recurring tasks and session credits.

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
  * Multi-calendar support: assign a different owner (therapist, consultant) to each booking calendar. Each calendar has its own availability, rules, intake form, payment product and personal calendar sync (NEW in 1.0.141)
  * Personal calendar sync per instance: each booking calendar can inherit the global external sync, sync its own personal Google/Outlook/iCloud calendar, or opt out entirely (NEW in 1.0.118)
  * Pre-session intake form: enable a per-calendar intake questionnaire (age range, occupation, reason, session goal) with explicit consent, visible only to administrators and the calendar owner (NEW in 1.0.141)
  * WooCommerce product selector: the settings and booking popup now use a product selector instead of a manual product ID input (NEW in 1.0.103)
  * Appointment deletion: administrators and calendar owners can permanently delete appointments with session credit restoration (NEW in 1.0.105)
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
* Lazy settings sections: the settings screen loads each section's fields via AJAX on first open, reducing initial page weight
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

= 1.0.141 =
* Improvement: settings screens now breathe like MailPN's. Its Forms builder prints a 10px bottom margin utility on every field wrapper; this plugin's builder does not, so its settings rows sat 10px tighter. The same 10px row margin now applies to the settings fields in wp-admin. No other screen changes.

= 1.0.140 =
* Enhancement: the Tasks abilities now declare MCP metadata (meta.mcp.public, type tool), so the official WordPress MCP Adapter exposes them on its default server when AI integrations are enabled. Execution still requires the same capabilities as before.

= 1.0.136 =
* Fix: memory pattern in user listings. The Forms user role selector no longer loads every user as a full object (with all their usermeta) when rendering Settings: it now requests only ID, display name and email, and resolves role membership with a separate ids-only query. The task "Assigned to" user options use light fields too. On sites with tens of thousands of users the old query could exhaust the PHP memory limit (same pattern fixed in PN Learning Manager 1.0.76 and MailPN 1.0.157). No behaviour changes.

= 1.0.135 =
* Fix: Plugin Check fixes: the select field options placeholder is now a single string literal instead of a concatenation (the resulting text is identical), and the block editor style registration now passes the plugin version, as the checker requires. No behaviour changes.

= 1.0.134 =
* Improvement: the suite button classes (.pn-tasks-manager-btn, .pn-tasks-manager-btn-mini, .pn-tasks-manager-btn-transparent) now pin their essential properties (background, color, font, padding, border, radius, height) with !important in the plugin stylesheet, so themes can no longer restyle them, and they never render a text shadow (text-shadow: none !important).

= 1.0.133 =
* Fix: the plugin text domain is now actually loaded, so the plugin interface is translated again.


= 1.0.132 =
* Fix: Settings checkboxes now store the plugin-wide 'on' value when ticked. The settings save (and import) handlers stored the Forms checkbox value '1', while every reader (booking shortcode, appointment availability, WooCommerce booking and the AI abilities) compares the option against 'on' — so "Enable appointment booking" looked saved as on in Settings but the booking shortcode kept reporting booking as disabled. After updating, save the Settings screen once so any checkbox stored as '1' is rewritten as 'on'.

= 1.0.131 =
* Improvement: Tutorial navigation buttons (Get Started, Next, Finish Tutorial) are now text-only, with no icons. Icon-only buttons with tooltips are unchanged.
= 1.0.130 =
* Improvement: all loading states now use the official PN_TASKS_MANAGER_Data::pn_tasks_manager_loader() loader. The "Loading..." rows in the booking admin table (PHP template and booking.js), the calendar popup loading texts and the custom pn-tasks-manager-spinner in the appointment management view were replaced with the official loader markup, and the orphaned spinner CSS was removed. The booking showLoading() popup loader was already canonical and is unchanged.

= 1.0.129 =
* Unified all popups on the plugin popup system (PN_TASKS_MANAGER_Popups): removed the legacy modal-* alias classes and CSS from the custom fields manager/editor, removed the legacy region-alias normalisation from the popup JS, dropped the alias classes from the shortcode configuration popup (now hidden-soft until opened) and removed the inline z-index/colour styles from the Recommended Plugins popup in Settings.

= 1.0.127 =
* Fix: the AI abilities existence check no longer calls wp_get_ability()/wp_get_ability_category() (they trigger a WP_Abilities_Registry::get_registered "Ability not found" _doing_it_wrong notice for abilities that are not registered yet). Only the notice-free wp_has_ability()/wp_has_ability_category() checks are used now.


= 1.0.126 =
* Fix: restored spaces around placeholders in all seven translations. Machine translation had glued words to %s/%d placeholders (e.g. the booking confirmation email read "para2026-12-23 09:00está confirmada" and "nombre de[TEST] Cliente"), in the email/notification strings and across the catalog. Spacing now matches the English source strings; .po, .mo and .l10n.php regenerated.


= 1.0.125 =
* Fix: saving the plugin settings (for example the color options) could fail with the generic "An error has occurred" message and persist nothing. Settings now save through a dedicated endpoint that reads the posted fields directly, allowlists them against the registered options and saves them one by one with each field's own sanitization: a field that cannot be saved (such as an invalid JSON schedule) is reported by name and skipped instead of aborting the whole save.
* Fix: switch slider knobs are now vertically centred on the track in every variant and switches no longer shrink in flex rows; settings footer icons no longer show a link underline.

= 1.0.124 =
* Fix: switch slider knobs are now vertically centred on the track in every variant and switches no longer shrink in flex rows; settings footer icons no longer show a link underline.

= 1.0.123 =
* Fix: the welcome tutorial popup now scrolls internally: the step body scrolls inside the box while the header and footer stay fixed (sticky), so the last options and the Finish button are always reachable, also on mobile.

= 1.0.122 =
* Fix: booking payment options showed raw HTML entities ("95,00&nbsp;&euro;") in prices. WooCommerce prices are now decoded to plain text ("95,00 €") everywhere they appear as text: payment step, session packs, product selector and the calendar configuration popup.

= 1.0.121 =
* Hotfix: regenerated the .l10n.php translation files for all seven languages. The personal calendar sync strings added in 1.0.118 had been appended after the messages array, which caused a PHP parse error when WordPress loaded the translations.


= 1.0.119 =
* Fix: day switches in the booking configuration popup work again and show the saved schedule. The available-slots block is rendered through the Forms html field, which passes through wp_kses; data-day was not in the KSES allowlist and was stripped, so the saved schedule never loaded. data-day is now allowed and the popup JS also derives the day from the checkbox id as a fallback.

= 1.0.118 =
* Personal calendar sync per booking calendar: in the configuration popup each calendar can inherit the global external sync, sync its own personal calendar (private iCal URL for Google/Outlook/iCloud and/or a CalDAV collection; busy times block only that calendar, so collisions cannot be booked), or not block from any external calendar. Secrets are encrypted and masked, never embedded in the page; sync runs hourly and shortly after saving, and the popup shows the last sync result. Also fixed the payment inherit/never choice being lost on save.

  
= 1.0.117 =
* Buttons carry text only (no decorative icons); the booking configuration popup is titled Configuration with a plain Save button.


= 1.0.116 =
* Fix: fatal sprintf() error on the booking page in translated locales. Plural entries in the .l10n.php files used a literal \0 separator inside single quotes, so WordPress returned both plural forms together (two %d placeholders) and sprintf() failed with too few arguments. Plural separators are now real NUL bytes in all seven locales.

= 1.0.115 =
* Fix: buttons can no longer stretch to giant heights in flex column layouts (landscape phones).
* Suite popups now render above the Cookies Manager floating button and banner (standard suite z-index scale).

= 1.0.112 =
* Calendar forecast range per booking instance: the configuration popup now has the calendar display mode (days ahead / complete months) and the number of days/months to show, with the inherited global mode and value shown directly. Empty inherits the global setting; values are clamped to 1-365 days or 1-12 months. The global settings note that each instance can override them.


= 1.0.111 =
* Booking step numbers are centred on every screen size and a little bigger (40px desktop, 38px tablet, 36px mobile, 34px small phones), with separators that shrink so the row still fits.

= 1.0.110 =
* Fixed the popup close (X) button not closing the popup: the popup normaliser kept re-inserting the button, which retriggered itself endlessly and swallowed the click. Affects the configuration popup and every other plugin popup.

= 1.0.109 =
* Configuration popup: the custom-schedule day checkboxes are now the same small switch as the rest of the popup checks, instead of a native checkbox.

= 1.0.108 =
* Configuration popup: fields that inherit a global value now show that value directly in the field (booking rules, duration, break, notification email, timezone), and the payment inherit option names the global state. Empty still inherits; 0 still disables a rule for that instance.
* Booking admin actions are one minimalist icon row: configuration and custom-fields icons side by side, icon only, with tooltips.
* Configuration popup fills the visible height with fixed header/footer and a scrolling body, so the last fields and the save button are always reachable.


= 1.0.107 =
* One popup system for the whole plugin: header fixed at the top with the close button always visible, body as the only scrolling region, and footer fixed at the bottom with its buttons always visible, including with the mobile keyboard open.
* Custom-fields and shortcode-configuration popups now use the plugin popup system instead of their own modal markup; popups can stack (add/edit field over the fields manager).
* Booking step numbers are larger, with reduced spacing around them at every responsive size.


= 1.0.106 =
* Custom-field popup now fits the visual viewport: footer stays visible above the mobile keyboard and safe area, body scrolls internally.
* Cancel in the add/edit custom-field popup is a plain text link.

= 1.0.105 =
* Appointment table: permanent delete icon with confirmation, tooltips on every action icon, translated statuses.
* Custom-fields popup: Close is a text link and Save Changes shortens to Save on mobile.

= 1.0.104 =
* Translation fixes in all 7 bundled languages: "Close" no longer reads as "near" (es/ca/ast), and the session-credit balance ("You have %d session credit(s).") now translates in singular and plural. The PHP translation files (.l10n.php) also key plural and context entries the way WordPress looks them up, so plural strings no longer fall back to English.

= 1.0.103 =
* Booking configuration popup fields now render through the Forms class, so they keep the suite field styles on every theme.
* WooCommerce link in the booking popup and settings is now a product selector: price and ID are taken from WooCommerce, no manual ID or price.
* Per-calendar payment can inherit the global setting, always require payment, or never require it; the chosen product now really applies to that calendar.

= 1.0.99 =
* Mobile/tablet usability (360/768/1024px): booking calendar days keep a 44px touch target even at 360px (was 36px) with readable 11px weekday headers, time slots and booking/admin buttons are at least 44-48px, booking form fields use 16px text (no iOS zoom) at 48px height, booking actions stack full-width on phones, the admin appointments table and booking steps scroll sideways with touch momentum, and the task calendar gets 44px nav/view/filter controls, a sideways-scrolling week view instead of crushed columns, a single-column year view on phones and visible keyboard focus. Desktop layout is unchanged.

= 1.0.98 =
* Suite notifications: this plugin now registers its events in the shared PN notification catalog (pn_notification_catalog filter) and fires pn_notification_event when a booking is created (booking_created) and when it is confirmed - immediately, on approval, or on paid-order confirmation (booking_confirmed) - addressed to the booking user. Nothing is sent by this plugin (the existing booking emails are unchanged); MailPN applies the recipient's preferences and decides the channel (email/in-app). Without MailPN nothing changes.

= 1.0.97 =
* Security: task view (reachable without login) now enforces the calendar visibility rules - administrators and assigned owners, or explicitly public published tasks only; private tasks can no longer be read by enumerating IDs. The public booking check by email returns only whether a future confirmed appointment exists (no name, notes or times) and is rate-limited.

= 1.0.96 =
* Fix: the AI layer is now registered when the plugin loads instead of from the init constructor, so the wp_abilities_api_init hook is never missed.

= 1.0.95 =
* Fix: WordPress Abilities API registration now happens only on the dedicated wp_abilities_api_categories_init / wp_abilities_api_init hooks. The previous 'init' fallback ran before wp_abilities_api_init and triggered "registered too early" notices that could dirty REST JSON responses and, in some setups, prevent the abilities from registering at all. The shared pn-suite category is registered only on wp_abilities_api_categories_init (deduplicated across PN plugins), and registration flags are only set after successful registration. The pn/v1 REST discovery, OpenAPI and llms.txt endpoints are unchanged and keep working without the Abilities API.

= 1.0.94 =
* Paid bookings with WooCommerce: require payment to book, single-session product (generic or per booking instance), session packs with credits (grant on paid order, spend on booking, restore on cancellation, optional expiry, guest purchases claimed on login/registration), payment hold with automatic release, cart/checkout as the last booking step, price and credit balance shown in the calendar, [pn-tasks-manager-session-credits] shortcode. Without WooCommerce bookings work exactly as before.


= 1.0.94 =
* Performance: admin CSS/JS (common bundle, admin bundle incl. media, shortcode-config popup and its assets) now loads only on this plugin's own admin screens (settings page and task/appointment/waitlist post types) instead of every wp-admin page.
* UX/accessibility: icon buttons and icon links now carry an aria-label matching their tooltip; settings import/export/install/activate errors and the generic error message now explain the next step (check the file / try again).

= 1.0.92 =
* Translations: complete Italian (it_IT), Portuguese (pt_PT), Catalan (ca), Galician (gl_ES), Asturian (ast) and Basque (eu) translations added, in friendly informal address throughout. Machine-assisted from the Spanish translation; human review recommended, especially for Asturian and Basque.

= 1.0.91 =
* Performance: common and public frontend CSS/JS only load on booking/shortcode/block pages (including the configured booking page and task/appointment singular/archive views); plain pages no longer download the Tasks scripts. Admin loading is unchanged, and the shortcode-config popup now also stays off plain frontend pages for administrators. Sites rendering Tasks markup outside the queried post content (widgets, page builders) can force loading with the pn_tasks_manager_force_enqueue_assets filter.

= 1.0.90 =
* Admin menu title harmonised with the PN suite (no PN prefix in the sidebar).
* Spanish (es_ES) translation revised to informal "tú" address throughout.


= 1.0.89 =
- New: "Suite Pro" section at the bottom of the Settings screen (administrators only) describing the optional PN Suite Pro add-on and linking to padresenlanube.com (pricing placeholder); it shows "Pro active" instead when PN Suite Pro is detected. No locked features, no tracking, and this plugin never installs or updates Pro

= 1.0.88 =
- External calendar sync (read-only, Settings > External Calendar Sync & Waitlist, off by default): private iCal URL (Google secret address / Outlook published ICS) and/or CalDAV calendar collection URL with username + app password (basic auth only; no discovery, no OAuth, so Google/Outlook/iCloud use the iCal URL). Hourly WP Cron fetch with SSRF guards (HTTPS and port 443 only, every resolved IP must be public, redirects re-validated, 2 MB response cap), basic ICS parsing (DTSTART/DTEND/DURATION, TRANSP/STATUS handling, simple RRULE daily/weekly/monthly/yearly with INTERVAL/COUNT/UNTIL, weekly BYDAY, monthly BYMONTHDAY, EXDATE and RECURRENCE-ID overrides) and a busy-times-only cache: event titles and attendees are never stored or shown. Cached busy intervals block slot/date availability and are enforced again on booking/rescheduling. URL and password are stored encrypted (enc:v1:, masked, excluded from settings export/import); the last sync time, busy-period count and last error are shown on the settings screen with a Sync now button, and the previous busy times keep blocking while a sync fails
- Booking waitlist (on by default when booking is enabled): full slots (and fully booked days) offer a waitlist form with email + explicit consent, honeypot and the same rate limit as booking. Entries are a private admin-only post type, deduplicated per email/slot and capped per slot. On cancellation, rejection or deletion the first person is emailed a tokenised offer link and the slot is held for them (shown unavailable to everyone else) until the offer expires (setting, default 12 hours, never past the slot start); expiry offers the next person. A valid offer token waives the minimum-notice rule for that slot. Entries are deleted 30 days after the slot
- Recurring tasks now generate the next occurrence when a repeating task is completed (every X days/weeks/months, owners/category/parent/settings carried over), honouring the repeat-until date and a new optional maximum-occurrences field; the completed occurrence stops repeating instead of being resurrected by the hourly reset cron, which now generates the next occurrence for tasks completed before this version
- Subtasks: parent-task field (only tasks you can edit, cycle-safe, mirrored to post_parent), checklist with progress and quick-add in the task view (editors only, nonce + edit-rights checked AJAX), and subtask progress in the task list
- Every created booking fires do_action('pn_automation_trigger', 'booking.created', $context) with appointment and customer details for PN suite automations

= 1.0.87 =
- Plugin Check (PCP) EscapeOutput regressions fixed: calendar task type is now escaped with esc_attr() at output in the month, week, day and year views (instead of only when the variable was assigned), the access-denied call-to-action shortcode output is wrapped in wp_kses_post(), and the plain-text llms.txt output is documented with a justified phpcs:ignore (site name and tagline are stripped of tags first), matching the rest of the PN suite

= 1.0.86 =
- No external font request: the Material Symbols Outlined icon font is bundled locally (assets/fonts/, Apache License 2.0) instead of loaded from Google Fonts; the menu already sat at position 80.4 in the PN suite menu block

= 1.0.85 =

- Plugin Check (PCP) compliance pass: realistic "Requires at least: 5.9" (newest unguarded core APIs are wp_is_block_theme()/block_template_part()/sanitize_url() from 5.9; block_categories_all from 5.8 and wp_date()/wp_timezone() from 5.3; the WordPress 6.9 Abilities API stays optional and function_exists()-guarded), removed "Tested up to" from the plugin header (readme only)
- Removed the PHP session started for unlogged form saves (the stored values were never read back), which also clears the Site Health session warning; the error response is unchanged
- Replaced date() with wp_date()/gmdate() (gmdate() where the value is a naive local time or an English weekday key, so slot times and schedule keys do not shift with the site timezone or locale)
- Added missing translators comments and ordered placeholders (%1$s/%2$d) in i18n sprintf() strings, escaped remaining unescaped output, added ABSPATH guards to the admin/public display templates, and unslashed/sanitized appointment nonce, meta and list-filter inputs
- Task list in wp-admin now shows Due date and Status (Completed/Pending/Overdue) columns, due date sortable, and the unused native Comments column is removed (task comments are stored in post meta, not WP comments)

= 1.0.84 =

- WhatsApp appointment reminders (Settings > WhatsApp Reminders & Video Calls, off by default): official WhatsApp Cloud API template messages scheduled by WP Cron X hours before the appointment, with phone number ID, access token stored encrypted (enc:v1:, masked, excluded from settings export/import) and configurable approved template name/language. Only clients who opted in on the booking form and gave an international-format number (+country code) are messaged; results are recorded without personal data, with one automatic retry on transient failures and a manual "send now" button in the appointment editor
- WhatsApp fallback without API credentials: a pre-filled wa.me link to the business number in the reminder email and on the appointment management page (the client taps it; nothing can be sent automatically without the Cloud API)
- Booking form now collects an optional phone number (international format) and a WhatsApp reminder opt-in checkbox
- Automatic video-call link per confirmed appointment, included in confirmation/reminder/modification and admin notification emails, the single-appointment .ics download (LOCATION/URL, token-protected), the calendar ICS export and the management page. Jitsi by default: unique room with a random token per appointment, no keys needed, optional self-hosted domain. Zoom/Google Meet/custom use one manual HTTPS link copied onto each appointment at confirmation (unique Zoom/Meet meetings would need OAuth, which is not collected); video can be disabled
- Booking rules: buffer before/after (minutes), minimum booking notice (hours) and maximum booking advance (days) as global settings with per-booking-instance overrides (empty inherits, 0 disables). Applied to slot/date availability (buffer overlap against neighbouring appointments, including across midnight) and validated again on the server when creating or rescheduling a booking; configuration is always resolved server-side
- Fix: rescheduling an appointment no longer calls a non-existent reminder method (fatal error), keeps the end time in sync with the new start, and validates the new slot
- Fix: approving/cancelling an appointment in the wp-admin meta box now detects the status transition (previous status was read after saving), so approval/cancellation emails and reminders fire
- Fix: appointments booked through an instance with custom duration now store that duration/end time instead of the global one

= 1.0.83 =

- AI & automation layer (Settings > AI integrations, on by default): WordPress Abilities API abilities pn/task-create, pn/booking-availability (public-safe, free slots only, rate-limited) and pn/booking-create in the pn-suite category, with JSON schemas and agent-oriented descriptions
- REST endpoints under /wp-json/pn/v1 (tasks, booking/availability, booking) reusing the ability callbacks, plus discovery index /wp-json/pn/v1/abilities and OpenAPI 3.0 at /wp-json/pn/v1/openapi.json; authentication via WordPress Application Passwords
- Signed booking.created outgoing webhook (HMAC SHA-256, X-PN-Signature, versioned payload without personal data); URL and secret in settings, secret stored encrypted, masked in the UI and excluded from settings export/import
- Virtual /llms.txt shared idempotently across PN plugins, and schema.org Service JSON-LD with opening hours on the public booking page
- Public read (availability, discovery, llms.txt) can be restricted to authenticated users; write abilities always require the matching capability

= 1.0.82 =

- Renamed to "PN Tasks Manager – Booking & Appointments" with updated description, tags and tested-up-to (WordPress 7.2)
- Settings footer buttons are now labelled (Recommended plugins, Import, Export) and link to the tutorial replay, documentation and support
- The setup tutorial can be replayed at any time, and its spotlight now stays in sync with the current step
- Recommended plugins modal now lists the full PN suite, including PN Learning Manager
- Empty Tasks/Appointments lists show a "create your first" call to action
- The sample task created on activation is now a draft instead of being published
- Admin menu moved into the shared PN suite menu block (80.4)
- Fixed Spanish translations for the Appointments menu and the task slug help text

= 1.0.81 =

- Security: updating an appointment now requires the management token, the owner, or an admin
- Security: a management token alone can no longer change the appointment contact email
- Security: booking configuration (approval, admin notification email) is resolved server-side from the saved shortcode config; client-supplied values are ignored
- Security: rate limiting (5 bookings per hour per IP and email) and honeypot on public bookings
- Security: ICS download requires login and only includes tasks visible to the user
- Security: removed debug fields from public appointment responses
- Security: custom fields are validated against the fields configured for the booking instance, by type and length
- Security: public holidays fetch validates country and year, caches results for 30 days, and no longer writes the holidays option
- Security: appointment management links expire 7 days after the appointment date

= 1.0.80 =

- Add timezone selector to the booking interface with auto-detection from the browser and a list of common timezones
- Add timezone initialization, offset calculation, and time conversion functions in the booking JS
- Convert displayed time slots from business timezone to user's selected timezone
- Show timezone info message above time slots when a timezone offset exists
- Store original business time and converted user time as separate data attributes on time slot elements
- Display converted time with timezone label in the booking summary step
- Send user_timezone and business_timezone fields in the booking AJAX submission
- Re-fetch availability and time slots when the user changes their timezone
- Add hidden field for business timezone in the booking template, populated from shortcode config
- Add welcome_message, success_message, and timezone fields to the shortcode config data model (get, save, defaults)
- Add WYSIWYG editor fields (Welcome Message, Success Message) and a timezone select to the shortcode config popup
- Show/hide booking-specific fields in the config popup based on shortcode type
- Replace the booking welcome screen and success message with custom WYSIWYG content from shortcode config when available, falling back to legacy values
- Change the shortcode config popup size from medium to large
- Switch popup open/close logic to the global popup system classes (pn-tasks-manager-popup-active and pn-tasks-manager-popup-overlay-active)
- Remove console.log debug statements from shortcode config JS, tutorial JS, booking settings JS, forms JS, and AJAX JS
- Change Gutenberg block registration from dual PHP+JS to JS-only registration with a render_block filter callback
- Add useBlockProps support from wp-block-editor for WordPress 5.9+ compatibility in block editor previews
- Add wrapper div with dashed border styling around block previews in the editor, with hover and selected states
- Change block editor script dependency from wp-editor to wp-block-editor
- Add description, keywords, attributes, and supports properties to block registration
- Add a new section type label in the forms system for colored section labels
- Add section_color support for colored collapsible sections with a custom CSS variable and a redesigned compact header
- Add pn-tasks-manager-mb-10 class to input wrappers and section wrappers for consistent bottom margins
- Exclude button input type (alongside submit) from the 40%/60% label-field width split in half format
- Add file upload input rendering mode when upload key is set on file-type inputs, with accept attribute support
- Add accept attribute output in the generic input builder for all input types
- Skip outputting value attribute for file-type inputs in the generic input builder
- Change tutorial completion status from boolean true/false to string 'completed'/'skipped'
- Add show_timezone_selector config field to control timezone selector visibility on the frontend
- Add require_approval config field to enable appointment approval workflow
- Add notify_admin_email and admin_email config fields for custom admin notification email per booking instance
- Add custom_slots_enabled, custom_duration, custom_breaks_enabled, custom_break_duration, and custom_timeslots config fields for per-instance appointment slot configuration
- Add all new config fields to get_config(), save_config(), and default values in the shortcode config PHP class
- Add toggle switch styled checkboxes for all booking config options in the shortcode config popup
- Add custom weekly schedule builder UI in the config popup with per-day enable/disable, dynamic time slot rows, and add/remove controls
- Add hidden field for custom_timeslots that stores the JSON schedule data
- Add JS logic to load, collect, and save custom schedule data in the shortcode config JS
- Add show/hide logic for admin_email field and custom slots fields based on their toggle state
- Add CSS styles for the custom schedule UI and toggle switch checkbox layout in the shortcode config stylesheet
- Remove wp-editor, wp-tinymce, and editor script dependencies from shortcode config asset enqueuing
- Enqueue main plugin CSS as dependency for shortcode config styles
- Add pending status to the appointment post type alongside confirmed and cancelled
- Add pending status option to the appointment meta box in the admin editor
- Add pending status display in custom columns (clock dashicon, amber color)
- Add Pending option to the admin appointment filter dropdown
- Handle status change from pending to confirmed in save_post (triggers approval email and reminder scheduling)
- Pass shortcode_id, require_approval, notify_admin_email, admin_email_override, and page_url in the booking AJAX submission
- Add hidden fields in the booking form template for shortcode_id, require_approval, notify_admin_email, admin_email, and show_timezone_selector
- Extract and store config fields from the AJAX POST in the nopriv booking create handler
- Store shortcode_id, admin_email_override, and page_url as appointment post meta
- Create appointment with pending status when require_approval is enabled, confirmed otherwise
- Send only admin pending notification for pending appointments; send both admin and user emails for confirmed appointments
- Add pn_tasks_manager_send_pending_notification() method to the email service for admin-only pending appointment emails
- Add pn_tasks_manager_send_approval_email() method to the email service for user confirmation on approval
- Add pn_tasks_manager_send_rejection_email() method to the email service for user notification on rejection
- Use custom admin_email from appointment meta when available in the pending notification
- Add appointment-pending, appointment-approved, and appointment-rejected fallback email templates
- Link the "Review & Approve" button in the pending email to the frontend booking page URL instead of the WordPress admin dashboard
- Add approve_appointment AJAX handler that changes status to confirmed, sends approval email, and schedules reminder
- Add reject_appointment AJAX handler that changes status to cancelled, unschedules reminder, and sends rejection email
- Add set_appointment_pending AJAX handler that reverts confirmed or cancelled appointments back to pending status
- Add get_appointments_list AJAX handler for admin frontend listing with shortcode_id and status filtering
- Accept shortcode_id parameter in the booking get_slots and get_date_availability nopriv AJAX handlers
- Load custom slot configuration (duration, breaks, schedule) from shortcode config when shortcode_id is provided in the availability system
- Treat both confirmed and pending appointments as booked when calculating available slots
- Add collapsible admin appointment management panel at the top of the booking interface (visible only to manage_options users)
- Add filter tabs (All, Pending, Confirmed, Cancelled) in the admin appointment listing panel
- Add appointment table with columns: Date, Time, Client, Email, Status, Actions
- Render action icon buttons per status: approve (check_circle), reject/cancel (cancel), set pending (hourglass_top) with tooltip on hover
- Add AJAX-powered approve, reject, and set-pending actions in the admin listing without page reload
- Add CSS styles for the admin appointment listing panel, filters, table, status badges, and icon action buttons
- Hide the timezone selector dropdown and timezone info banner when show_timezone_selector is disabled
- Remove the phone field from the booking form, summary, and AJAX submission data
- Move the additional notes textarea after the custom fields container in the booking form
- Enqueue custom fields JS for all users so custom fields render on the frontend for non-logged-in visitors
- Change custom fields loadCustomFields() AJAX to use the nopriv action route instead of admin-only route
- Add pn_tasks_manager_booking_get_custom_fields to the nopriv handler public_types list for public read-only access to field definitions
- Fix custom fields modal closing behavior: only remove the topmost modal overlay instead of all overlays
- Add i18n strings for appointment management actions (approve, reject, cancel, setPending, noAppointments, appointmentApproved, appointmentRejected)
- Set appointment custom post type show_in_rest to false to prevent REST API exposure

= 1.0.65 =

**Shortcode Configuration System**

This update introduces a powerful configuration system that allows each shortcode instance to have custom title, description, and featured image.

**New Features:**

* **Per-Instance Shortcode Configuration**: Each shortcode placed on your site can now have unique customization
  - Custom title for each shortcode instance
  - Custom description with rich text support
  - Featured image selection using WordPress media library
  - Visual edit button for administrators (displayed only to admins on frontend)
  - Popup configuration interface similar to custom fields editor
  - Automatic configuration persistence per shortcode instance

* **Supported Shortcodes**:
  - `[pn-tasks-manager-calendar]` - Customizable calendar display
  - `[pn-tasks-manager-joinable-tasks]` - Customizable joinable tasks list
  - `[pn-tasks-manager-booking]` - Customizable appointment booking interface

* **Admin Configuration UI**:
  - Settings button appears only for administrators on frontend
  - Clean popup interface with image preview
  - WordPress media library integration for image selection
  - Real-time preview of selected images
  - AJAX-powered save without page reload
  - Responsive design for mobile devices

* **Technical Implementation**:
  - Dedicated configuration class (`PN_TASKS_MANAGER_Shortcode_Config`)
  - Unique ID generation per shortcode instance
  - Configuration stored in WordPress options
  - Automatic asset enqueuing on frontend and admin
  - Secure AJAX endpoints with nonce verification
  - Fully sanitized and escaped output

**User Experience:**

* Administrators see a configure button on each shortcode instance
* Click to open popup with configuration options
* Select image from media library with visual preview
* Add custom title and description
* Save changes with instant feedback
* Page reloads to display updated shortcode configuration
* Non-admin users see only the customized content without edit buttons

= 1.0.61 =

**Enhanced Page Management & Onboarding Experience**

This update significantly improves the plugin configuration experience with smart page detection, an interactive tutorial system, and enhanced settings management.

**New Features:**

* **Interactive Tutorial Onboarding**: First-time users now get a guided tour through plugin features
  - 5-step interactive tutorial with spotlight highlighting
  - Visual progress indicators
  - Contextual tips and feature explanations
  - Keyboard navigation support
  - Mobile-responsive design
  - Skip/Resume functionality
  - One-time display that doesn't interrupt returning users

* **Smart Page Detection**: Automatic recognition of existing pages with plugin shortcodes
  - Detects pages containing `[pn-tasks-manager-calendar]`, `[pn-tasks-manager-joinable-tasks]`, and `[pn-tasks-manager-booking]` shortcodes
  - Recognizes both Gutenberg blocks and classic shortcodes
  - Shows available pages for quick linking in settings
  - No need to manually create pages if they already exist

* **Enhanced Page Manager**:
  - Link existing pages to plugin functionality
  - Create new pages directly from settings
  - Visual indicators for linked/unlinked pages
  - One-click page linking from available pages list
  - Separate management for Task List, Calendar, and Booking pages
  - Automatic detection when pages contain required content

* **Improved Settings Interface**:
  - Better visual organization with alert boxes
  - Dividers between options for clarity
  - Improved information architecture
  - Enhanced tooltips and descriptions
  - More intuitive navigation

**Technical Improvements:**

* **New PHP Classes**:
  - `PN_TASKS_MANAGER_Tutorial`: Dedicated class for tutorial management
  - Separated concerns for better code organization
  - Reusable methods for tutorial steps and progress indicators

* **New Assets**:
  - `assets/js/admin/pn-tasks-manager-tutorial.js` - Tutorial navigation and positioning logic
  - `assets/css/admin/pn-tasks-manager-tutorial.css` - Modern tutorial styling with animations
  - Enhanced `pn-tasks-manager-forms.js` with page linking functionality

* **Database & Options**:
  - New option: `pn_tasks_manager_tutorial_completed` - Tracks tutorial completion status
  - Smart page option linking for all three page types
  - Improved option validation and sanitization

* **AJAX Endpoints**:
  - `pn_tasks_manager_link_plugin_page` - Link existing pages to plugin functions
  - `pn_tasks_manager_complete_tutorial` - Save tutorial completion status
  - Enhanced page search with shortcode/block detection

**Enhanced Features:**

* **Settings Page Management**:
  - Support for booking page configuration (previously missing from allowed options)
  - Automatic search for pages containing plugin shortcodes
  - Display up to 5 available pages per function
  - Quick link button for each available page

* **User Experience Improvements**:
  - Welcoming tutorial for new users reduces learning curve
  - Faster setup with automatic page detection
  - Clear visual feedback for all actions
  - Reduced configuration time with smart defaults
  - Better error messages and status indicators

**Developer Features:**

* **Tutorial System**:
  - Easy to extend with new tutorial steps
  - Spotlight positioning system with automatic fallbacks
  - Responsive design considerations built-in
  - Action hooks for custom tutorial steps
  - Methods for resetting tutorial state (useful for testing)

* **Page Detection System**:
  - Searches both shortcode syntax and Gutenberg block comments
  - Configurable shortcode-to-block mapping
  - Extensible for future page types
  - Query optimization for large sites

**CSS Additions:**

* New alert styles: `.pn-tasks-manager-alert-info`, `.pn-tasks-manager-alert-warning`
* Divider component: `.pn-tasks-manager-divider`
* Tutorial-specific styles with smooth animations
* Responsive breakpoints for mobile devices
* Material Design-inspired visual language

**Files Added:**

* `includes/class-pn-tasks-manager-tutorial.php` - Tutorial management class
* `assets/js/admin/pn-tasks-manager-tutorial.js` - Tutorial JavaScript logic
* `assets/css/admin/pn-tasks-manager-tutorial.css` - Tutorial styles

**Files Modified:**

* `includes/class-pn-tasks-manager-settings.php` - Integrated tutorial system
* `includes/class-pn-tasks-manager-forms.php` - Enhanced page_manager with page detection
* `includes/class-pn-tasks-manager-ajax.php` - Added link and tutorial completion handlers
* `assets/js/pn-tasks-manager-forms.js` - Added page linking functionality
* `assets/css/admin/pn-tasks-manager-admin.css` - Added new utility styles

**Upgrade Notes:**

* Tutorial will automatically display for users who haven't seen it
* Existing page configurations remain unchanged
* New page detection runs automatically on settings page load
* No database migrations required
* Fully backward compatible with previous versions

= 1.0.14 =

**Major Update: Appointment Booking System**

This release introduces a complete appointment scheduling system inspired by Calendly, transforming PN Tasks Manager into a comprehensive task and appointment management solution.

**New Features:**

* **Appointment Booking Interface**: Calendly-style public booking interface with 6-step user flow
  - Service information display
  - Interactive calendar with availability indicators
  - Visual time slot selection
  - User information form
  - Booking confirmation and review
  - Success confirmation page

* **Appointment Management**:
  - New "Appointments" custom post type
  - Complete CRUD operations for appointments
  - Admin dashboard integration
  - Appointment status tracking (confirmed/cancelled)
  - User information storage (name, email, phone, notes)

* **Availability System**:
  - Configure available hours per day of the week
  - Set break periods during work hours
  - Holiday management with automatic API integration
  - Real-time availability calculation
  - Prevent double-booking with automatic validation

* **Email Notifications**:
  - Automatic appointment confirmation emails to admin
  - 24-hour reminder emails to users
  - Cancellation notifications to users and admin
  - Smart fallback system: MailPN → wp_mail()
  - Email tracking to prevent duplicates
  - Customizable HTML email templates

* **Holiday Integration**:
  - Integration with Nager.Date API (free, no API key required)
  - Auto-import holidays for 100+ countries
  - Support for Spain, Mexico, Argentina, Colombia, Peru, USA, UK, France, Germany, Italy
  - Manual holiday management
  - Visual holiday indicators in calendar

* **WP Cron Integration**:
  - Automated reminder email scheduling
  - Configurable reminder timing (default 24h before appointment)
  - Daily cleanup of orphaned cron jobs
  - Automatic cron management on plugin activation/deactivation

* **Responsive Design**:
  - Mobile-friendly booking interface
  - Touch-optimized calendar and time slot selection
  - Responsive grid layouts
  - Modern CSS with smooth transitions

* **Developer Features**:
  - Well-documented code structure
  - Action hooks for extensibility
  - Filter hooks for customization
  - Separate classes for availability, management, emails, and reminders
  - RESTful AJAX handlers

**New Shortcode:**
* `[pn-tasks-manager-booking]` - Display the complete appointment booking interface

**New Settings:**
* Appointment Scheduling section with availability configuration
* Email Notifications section with individual email type controls
* Holiday country selection for API integration
* Default appointment duration setting
* Admin notification email configuration

**Technical Improvements:**
* New custom post type: pn_tasks_appointment
* 6 new PHP classes for appointment system
* 3 email templates (appointment-request, reminder-24h, cancellation)
* New JavaScript file for booking interface (2.5KB minified)
* New CSS file for booking styles (3KB minified)
* Enhanced AJAX handler with 5 new endpoints
* Improved security with data validation and sanitization

**Files Added:**
* includes/class-pn-tasks-manager-post-type-appointment.php
* includes/class-pn-tasks-manager-appointment-availability.php
* includes/class-pn-tasks-manager-appointment-manager.php
* includes/class-pn-tasks-manager-email-service.php
* includes/class-pn-tasks-manager-email-templates.php
* includes/class-pn-tasks-manager-appointment-reminders.php
* assets/js/pn-tasks-manager-booking.js
* assets/css/pn-tasks-manager-booking.css
* templates/booking-interface.php
* templates/emails/appointment-request.php
* templates/emails/reminder-24h.php
* templates/emails/cancellation.php

**Upgrade Notes:**
* New appointments CPT will be registered automatically
* Flush rewrite rules on activation
* Daily cron job scheduled for cleanup
* Default settings applied for new options
* No breaking changes to existing task functionality

= 1.0.12 =

Previous release notes...

= 1.0.0 =

Hello world!