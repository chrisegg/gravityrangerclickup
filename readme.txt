=== ClickUp for Gravity Forms ===
Contributors: WP Mantis
Tags: gravity forms, clickup, integration, tasks, documents
Requires at least: 6.5
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Integrates Gravity Forms with ClickUp, allowing you to create tasks, documents, and manage projects directly from your form submissions.

== Description ==

This plugin adds a new feed type to Gravity Forms that allows you to create ClickUp tasks or documents when a form is submitted. Tasks can be created in any workspace, space, folder, or list in your ClickUp account.

= Features =

* Create ClickUp tasks from form submissions
* Create ClickUp documents from form submissions
* Map form fields to task/document properties:
  * Task/Document Name
  * Description
  * Due Date (for tasks)
  * Task Status
  * Assignee
* Map form fields to ClickUp custom fields
* Update existing tasks (status and custom fields)
* Gravity Flow workflow step
* Support for all ClickUp workspaces, spaces, folders, and lists
* Conditional logic support
* Automatic feed naming
* Real-time dropdown population for spaces, folders, and lists
* ClickUp OAuth 2.0 connection (default)
* Optional personal API token for developers (via filter)
* Secure credential storage
* Comprehensive error logging

== Installation ==

1. Upload the plugin folder to the `/wp-content/plugins/` directory (any folder name is fine; the add-on registers as `gr-clickup`)
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Forms > Settings > ClickUp
4. In ClickUp (Settings → Apps), create an OAuth app and set the redirect URL to the one shown on the settings screen (ClickUp only keeps the domain)
5. Enter the OAuth Client ID and Client Secret, save settings, then click "Connect to ClickUp" and approve access

= Personal API token (developers only) =

To show the legacy personal API token field in settings, add this to a small custom plugin or your theme’s `functions.php`:

`add_filter( 'gr_clickup_allow_api_token_auth', '__return_true' );`

When both OAuth and a personal token exist, saving a valid personal token replaces OAuth. Connecting with OAuth removes the stored personal token.

= Getting a personal API token (optional) =

1. Log in to your ClickUp account
2. Open Settings → Apps
3. Under API Token, generate or copy your token (starts with `pk_`)

== Frequently Asked Questions ==

= How do I connect to ClickUp? =

Use OAuth from Forms → Settings → ClickUp: create a ClickUp OAuth app, register the redirect URL shown there, save your Client ID and Secret, then connect.

= After authorizing, ClickUp sends me to gf_settings without “subview=gr-clickup” — is that OK? =

Yes. Some ClickUp redirects drop the `subview` query arg. This add-on recognizes the OAuth callback on `page=gf_settings` when the `state` parameter matches (as of 1.0.0-beta-4). Stay logged into WordPress in the same browser before you click Connect; if you see the login screen first, log in and run Connect again (authorization codes are single-use).

= Can I use a personal API token instead? =

Only if you enable it with the `gr_clickup_allow_api_token_auth` filter (see Installation). The default UI is OAuth-only.

= Can I map multiple form fields to the task description? =

Yes, you can include multiple form fields in the task description by using the merge tag selector.

= Does this work with Gravity Forms conditional logic? =

Yes, you can set up conditional logic to determine when a task or document should be created based on form values.

== Screenshots ==

1. ClickUp Settings Page
2. Feed Configuration
3. Field Mapping Options

== Changelog ==

= 1.0.0 =
* Released as a WP Mantis plugin, ClickUp for Gravity Forms.
* Fixed due dates arriving a day early: dates are read in the site's timezone.
* Fixed the entry note linking to a doc URL that ClickUp reports as unavailable.
* Fixed text in angle brackets, such as an email address, being removed on the way to ClickUp.
* Fixed a doc whose content could not be added being recorded only in the log; it is now a feed error on the entry.
* Added an entry note when a due date cannot be read; the task is still created.
* Added update notices and one-click updates in WordPress, delivered from GitHub releases.
* Added a one-time move of feeds and settings from the Gravity Ranger Labs build (1.0.0-beta.5).
* Added full cleanup when the plugin is deleted, including its feeds and the stored ClickUp connection.
* Updated the feed list to cache ClickUp list names for a day.
* Updated the minimum versions to Gravity Forms 2.9.24, WordPress 6.5 and PHP 7.4.

= 1.0.0-beta-6 =
* Fixed the Connect to ClickUp and Disconnect buttons, which did nothing when clicked.
* Fixed the Connect button not appearing after saving the Client ID and Secret until the page was reloaded.
* Fixed the return URL sent to ClickUp so the add-on's settings tab is kept after authorizing.
* Fixed the one-time migration of feeds from the old gf-clickup slug.
* Fixed links from merge tags such as {entry_url} arriving in ClickUp with &#038; in them.
* Updated custom field error notes to name the field.
* Added an Attachments section to task feeds: send file uploads and the entry's Gravity Flow PDF to the ClickUp task.
* Added "The task created from a related entry" as an Update Task target, for child forms that store a parent entry ID.
* Added an Existing Tasks option to Create Task feeds: match on a custom field (e.g. Email) and add repeat submissions to the same task as a comment.
* Updated the Client Secret and API Token fields to be masked.
* Updated the OAuth Redirect URL field to the standard read-only field with a Copy button.
* Removed the setup instructions from the settings screen (see the readme).
* Removed the License & updates section and the license/update client.

= 1.0.0-beta-5 =
* Added custom field mapping on task feeds (text, email, phone, URL, number, currency, checkbox, dropdown, labels, date, rating, manual progress). Dropdown and label options are matched by name.
* Added an "Update Task" feed type to change the status and/or custom fields of the task created from the same entry, or of any task by ID.
* Added `{clickup_task_id}` and `{clickup_task_url}` merge tags; the task ID and URL are saved to the entry.
* Added a ClickUp workflow step for Gravity Flow.
* Updated Create Task feeds so they don't create a second task when run again for the same entry.

= 1.0.0-beta-4 =
* OAuth callback handled when ClickUp redirects to `page=gf_settings` without `subview=gr-clickup` (still requires valid `state` nonce)

= 1.0.0-beta-3 =
* Default ClickUp connection is OAuth 2.0 (authorization code); settings show redirect URL, Client ID/Secret, Connect / Disconnect
* Personal API token UI is hidden unless `gr_clickup_allow_api_token_auth` filter returns true
* API requests send `Authorization: Bearer` for OAuth tokens and raw token for personal `pk_` keys; 401 clears the matching credential
* Legacy installs with only a stored personal token keep working; optional admin notice suggests migrating to OAuth
* Uninstall removes OAuth access token option

= 1.0.0-beta-2 =
* Rebranded add-on identifiers to Gravity Ranger `gr-clickup` (classes/constants use GR prefix)
* One-time migration from legacy `gf-clickup` slug: feeds, settings, and API token option are moved automatically
* Feed processing returns entry/WP_Error and records feed errors on ClickUp API failures
* Scripts/styles registered via Gravity Forms add-on `scripts()` / `styles()`; async feed processing enabled
* Dedicated capabilities `gravityforms_gr_clickup` / `gravityforms_gr_clickup_uninstall`; uninstall cleans plugin options/transients
* Feed list columns aligned with saved feed meta; workspace API/cache logic consolidated in `GR_ClickUp_API`

= 1.0.0-beta-1 =
* Initial release
* Basic task creation functionality
* Basic doc/page creation functionality
* Field mapping support
* Conditional logic support

== Upgrade Notice ==

= 1.0.0 =
Replace the old version, do not delete it first: deleting the plugin removes its feeds and ClickUp connection.

= 1.0.0-beta-3 =
Connect via OAuth from Forms → Settings → ClickUp. Existing personal tokens continue to work until you connect with OAuth (which replaces them) or you clear the token.

= 1.0.0-beta-2 =
If you used beta-1, upgrade runs a one-time migration from `gf-clickup` to `gr-clickup`. Re-save ClickUp settings if anything looks missing.

= 1.0.0-beta-1 =
All New...ClickUp Add-On Beta. Integrate Gravity Forms with ClickUp

== Privacy ==

This plugin:
* Stores OAuth access tokens and optional personal API tokens in WordPress options (OAuth Client Secret is stored in add-on settings)
* Does not store any personal data beyond what is necessary for the integration
* Uses WordPress's built-in security measures for data protection
* Communicates with the ClickUp API when processing forms or loading admin options
* Checks GitHub for new versions; no form or site data is sent