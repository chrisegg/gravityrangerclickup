=== ClickUp Add-On - Gravity Forms ===
Contributors: Chris Eggleston
Donate link: https://gravityranger.com/donate
Tags: gravity forms, clickup, integration, tasks, documents
Requires at least: 5.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0-beta-2
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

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
* Support for all ClickUp workspaces, spaces, folders, and lists
* Conditional logic support
* Automatic feed naming
* Real-time dropdown population for spaces, folders, and lists
* Secure API token storage
* Comprehensive error logging

== Installation ==

1. Upload the plugin folder to the `/wp-content/plugins/` directory (any folder name is fine; the add-on registers as `gr-clickup`)
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Forms > Settings > ClickUp
4. Enter your ClickUp API Token
5. Click "Save Settings"

= Getting Your ClickUp API Token =

1. Log in to your ClickUp account
2. Click on your profile picture in the bottom left
3. Go to Settings
4. Click on "Apps" in the left sidebar
5. Find "API Token" and click "Generate"
6. Copy the generated token

== Frequently Asked Questions ==

= Where do I find my ClickUp API token? =

You can find your API token in your ClickUp account settings under the "Apps" section.

= Can I map multiple form fields to the task description? =

Yes, you can include multiple form fields in the task description by using the merge tag selector.

= Does this work with Gravity Forms conditional logic? =

Yes, you can set up conditional logic to determine when a task or document should be created based on form values.

== Screenshots ==

1. ClickUp Settings Page
2. Feed Configuration
3. Field Mapping Options

== Changelog ==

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

= 1.0.0-beta-2 =
If you used beta-1, upgrade runs a one-time migration from `gf-clickup` to `gr-clickup`. Re-save ClickUp settings if anything looks missing.

= 1.0.0-beta-1 =
All New...ClickUp Add-On Beta. Integrate Gravity Forms with ClickUp

== Privacy ==

This plugin:
* Stores your ClickUp API token securely in WordPress options
* Does not store any personal data beyond what is necessary for the integration
* Uses WordPress's built-in security measures for data protection
* Only communicates with the ClickUp API when processing forms or loading admin options 