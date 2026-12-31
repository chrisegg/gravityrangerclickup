# ClickUp for Gravity Forms

A WordPress plugin that integrates Gravity Forms with ClickUp, allowing you to create ClickUp tasks and documents directly from your form submissions.

## Description

This plugin adds a new feed type to Gravity Forms that allows you to create ClickUp tasks or documents when a form is submitted. Tasks can be created in any workspace, space, folder, or list in your ClickUp account.

### Features

- Create ClickUp tasks from form submissions
- Create ClickUp documents from form submissions
- Map form fields to task/document properties:
  - Task/Document Name
  - Description
  - Due Date (for tasks)
  - Task Status
  - Assignee
- Map form fields to ClickUp custom fields
- Update existing tasks (status and custom fields)
- Gravity Flow workflow step
- Support for all ClickUp workspaces, spaces, folders, and lists
- Conditional logic support
- Automatic feed naming
- Real-time dropdown population for spaces, folders, and lists
- ClickUp OAuth 2.0 (default connection path)
- Optional personal API token for developers (via WordPress filter)
- Secure credential storage
- Comprehensive error logging

## Requirements

- WordPress 6.5 or higher
- Gravity Forms 2.9.24 or higher
- PHP 7.4 or higher
- A ClickUp OAuth app (workspace owner/admin) or, if you enable the developer filter, a personal API token

## Installation

1. Download the plugin zip file
2. Go to WordPress admin > Plugins > Add New
3. Click "Upload Plugin" and select the downloaded zip file
4. Click "Install Now" and then "Activate"

## Configuration

### Connecting to ClickUp

1. In WordPress, go to **Forms → Settings → ClickUp** and copy the **OAuth Redirect URL**
2. Log in to ClickUp and click your avatar in the upper-right corner
3. Select **Settings**, then **ClickUp API** in the sidebar (shown as **Apps** in some workspaces)
4. Click **Create an App** and give the app a name
5. Paste the redirect URL and click **Create App**. ClickUp only keeps the domain, so the site address is all it needs
6. Copy the **Client ID** and **Client Secret** into the add-on settings and click **Save Settings**
7. Click **Connect to ClickUp**, select your Workspace, and click **Connect Workspace**

The settings screen then shows "Connected to ClickUp". Use **Disconnect from ClickUp** to remove the connection.

More detail: [ClickUp API authentication](https://developer.clickup.com/docs/authentication)

### Personal API token (developers)

The settings screen uses OAuth by default. To use a personal token (`pk_…`) instead, add:

```php
add_filter( 'gr_clickup_allow_api_token_auth', '__return_true' );
```

to a small must-use plugin or a site-specific code snippet. Saving a valid personal token removes the stored OAuth access token; completing the OAuth flow removes the stored personal token.

To get a token:

1. Log in to ClickUp and click your avatar in the upper-right corner
2. Select **Settings**, then **ClickUp API** in the sidebar
3. Under **API Token**, click **Generate** (or **Regenerate**), then **Copy**
4. Paste it into the **API Token** field in the add-on settings and click **Save Settings**

## Usage

1. Edit any Gravity Form
2. Go to Settings > ClickUp
3. Click "Add New"
4. Configure the feed settings:
   - Enter a feed name (or use the default)
   - Select content type (create task, update task or create document)
   - Select a workspace
   - Choose a space
   - Pick a list (for tasks)
   - Map form fields to content properties
   - Set up conditional logic (optional)
5. Save the feed

### Field Mapping

The following fields can be mapped from your form to ClickUp content properties:

- **Task/Document Name** (Required): The name of the task or document
- **Description**: The task/document description
- **Due Date**: When the task is due (for tasks only)
- **Status**: The task status (for tasks only)
- **Assigned User**: The ClickUp username to assign the task to (for tasks only)

### Custom Fields

Once a list is selected on a task feed, a **Custom Fields** section lists that list's ClickUp custom fields. Add a row per field and pick a form field, or choose a custom value to type fixed text or merge tags.

- Dropdown and label fields are matched by option name (not case sensitive), so a form choice of "Online" selects the ClickUp option "Online"
- Phone numbers are converted to international format; ten-digit numbers are treated as +1 (change with the `gr_clickup_default_phone_country_code` filter)
- Rows with an empty value are skipped
- If ClickUp rejects one value, the task is still created and the problem is added as an entry note

Supported types: text, text area, email, phone, URL, number, currency, checkbox, dropdown, labels, date, rating and manual progress.

### Updating a Task

Choose **Update Task** as the content type to change a task that already exists instead of creating one. An update feed can set the status, any custom fields, or both. Anything not listed in the feed is left alone.

By default it updates the task a Create Task feed made for the same entry. To update a different task, choose "A task ID from a field or merge tag" and supply the ID or task URL.

When a task is created, its ID and URL are saved to the entry and are available as `{clickup_task_id}` and `{clickup_task_url}`. Feeds run in the background shortly after submission, so these are empty in notifications sent at the moment of submission.

Use feed conditional logic to control when an update feed runs, or run it from a workflow step (below).

### One task per person

By default every submission creates a new task. To keep one task per person (or per record), open the feed's **Existing Tasks** section and choose the custom field that identifies them, such as Email. That field must also be mapped under Custom Fields.

When a task in the list already has the same value:

- the submission is added to that task as a comment ("New submission: form name" followed by the feed's content)
- custom fields that are empty on the task are filled in; values already there are not overwritten
- label fields gain the new options, so a labels field can record every form a person has submitted
- the task can optionally be moved to a status you choose

Matching ignores letter case, and compares phone numbers by their digits. If more than one task matches, the oldest is used.

### Attachments

Task feeds (create and update) can send files to the task. In the feed's **Attachments** section, tick any file upload field on the form. With the Gravity Flow PDF extension active you can also tick the PDF generated for the entry; run the feed from a workflow step placed after the PDF step so the file exists.

Use **File Name** to name the files in ClickUp (merge tags supported, no extension needed); leave it empty to keep the original names.

A file is only sent once per task, even if the feed runs again. Use the `gr_clickup_task_attachments` filter to add other files.

### Updating a task from a different form

When the task was created from another form's entry (for example a parent application, with a reference or upload form that stores the parent's entry ID), set **Task to Update** to "The task created from a related entry" and enter the merge tag for the field holding that entry ID.

### Gravity Flow

With Gravity Flow active, a **ClickUp** step type is available in the workflow editor. Select one or more ClickUp feeds on the step; those feeds are held at submission and run when the workflow reaches the step. A typical setup creates the task at the start of the workflow, then uses Update Task feeds on later steps to move it through statuses as approvals happen.

### Filters

- `gr_clickup_update_task_id` (task ID, feed, entry, form): choose the task an Update Task feed changes, e.g. a task created from a related entry
- `gr_clickup_custom_field_value` (value, ClickUp field, feed, entry, form): change a value before it is converted for ClickUp
- `gr_clickup_phone_value` (phone, raw value) and `gr_clickup_default_phone_country_code` (code)
- `gr_clickup_allow_duplicate_task` (allow, feed, entry, form): let a Create Task feed create another task for an entry it already created one for

## Security Features

- Input sanitization for all form fields
- Capability checks to prevent unauthorized access
- Data validation before sending to ClickUp
- AJAX nonce verification for all requests
- Protected credential storage (OAuth + optional personal token)

## Support

For support, email [help@wpmantis.com](mailto:help@wpmantis.com).

## Updating

From 1.0.0 on, new versions show up on the **Plugins** and **Dashboard > Updates** screens like any other plugin.

To update from a beta, upload the new zip under **Plugins > Add New > Upload Plugin** and choose **Replace current with uploaded**. Do not delete the old version first: deleting the plugin removes its feeds and ClickUp connection.

If the Gravity Ranger Labs build is installed, deactivate it before activating this one. Its feeds and settings move over the first time this version loads. Remove the Labs build by deleting its `gravityrangerclickup` folder over SFTP, **not** with **Plugins > Delete**: its uninstaller also deletes this plugin's feeds and ClickUp connection.

## Changelog

### 1.0.0

- Released as a WP Mantis plugin, ClickUp for Gravity Forms.
- Fixed due dates arriving a day early: dates are read in the site's timezone.
- Fixed the entry note linking to a doc URL that ClickUp reports as unavailable.
- Fixed text in angle brackets, such as an email address, being removed on the way to ClickUp.
- Fixed a doc whose content could not be added being recorded only in the log; it is now a feed error on the entry.
- Added an entry note when a due date cannot be read; the task is still created.
- Added update notices and one-click updates in WordPress, delivered from GitHub releases.
- Added a one-time move of feeds and settings from the Gravity Ranger Labs build (1.0.0-beta.5).
- Added full cleanup when the plugin is deleted, including its feeds and the stored ClickUp connection.
- Updated the feed list to cache ClickUp list names for a day.
- Updated the minimum versions to Gravity Forms 2.9.24, WordPress 6.5 and PHP 7.4.

### 1.0.0-beta-6

- Fixed the Connect to ClickUp and Disconnect buttons, which did nothing when clicked
- Fixed the Connect button not appearing after saving the Client ID and Secret until the page was reloaded
- Fixed the return URL sent to ClickUp so the add-on's settings tab is kept after authorizing
- Fixed the one-time migration of feeds from the old `gf-clickup` slug
- Fixed links from merge tags such as `{entry_url}` arriving in ClickUp with `&#038;` in them
- Updated custom field error notes to name the field
- Added an Attachments section to task feeds: send file uploads and the entry's Gravity Flow PDF to the ClickUp task
- Added "The task created from a related entry" as an Update Task target, for child forms that store a parent entry ID
- Added an Existing Tasks option to Create Task feeds: match on a custom field (e.g. Email) and add repeat submissions to the same task as a comment, filling empty fields and merging labels
- Updated the Client Secret and API Token fields to be masked
- Updated the OAuth Redirect URL to the standard Gravity Forms read-only field with a Copy button; it now shows the site address, which is what ClickUp stores
- Removed the setup instructions from the settings screen (now in this README)
- Removed the License & updates section and the license/update client

### 1.0.0-beta-5

- Custom field mapping on task feeds: send form values, fixed text or merge tags to the selected list's ClickUp custom fields (text, email, phone, URL, number, currency, checkbox, dropdown, labels, date, rating, manual progress). Dropdown and label options are matched by name
- New "Update Task" feed type: change the status and/or custom fields of the task created from the same entry, or of any task by ID
- The task ID and URL are saved to the entry (`gr_clickup_task_id`, `gr_clickup_task_url`) and available as `{clickup_task_id}` and `{clickup_task_url}` merge tags and entry list columns
- Gravity Flow: a ClickUp workflow step runs the selected ClickUp feeds when the workflow reaches it
- A Create Task feed no longer creates a second task when it runs again for the same entry (override with the `gr_clickup_allow_duplicate_task` filter)
- New filters: `gr_clickup_update_task_id`, `gr_clickup_custom_field_value`, `gr_clickup_phone_value`, `gr_clickup_default_phone_country_code`

### 1.0.0-beta-4

- OAuth callback accepted when ClickUp redirects to Gravity Forms settings without `subview=gr-clickup`, as long as `state` matches our nonce

### 1.0.0-beta-3

- Default connection uses ClickUp OAuth 2.0 (redirect URL, Client ID/Secret, Connect / Disconnect)
- Personal API token UI is available only when the `gr_clickup_allow_api_token_auth` filter returns true
- API layer sends `Authorization: Bearer` for OAuth and raw `pk_` token for personal keys; 401 clears the matching credential
- Sites with an existing stored personal token keep working; optional notice suggests switching to OAuth
- Uninstall deletes the OAuth access token option

### 1.0.0-beta-2

- Rebranded to Gravity Ranger `gr-clickup` (PHP/API prefix `GR` / `gr_clickup`, text domain `gr-clickup`)
- Automatic one-time migration from legacy `gf-clickup` installs (feeds, addon settings, API token option)
- Feed processing aligned with Gravity Forms: returns `$entry` or `WP_Error`, uses `add_feed_error()` on failures
- Assets enqueued via add-on `scripts()` / `styles()`; background/async feed processing enabled
- Capabilities `gravityforms_gr_clickup` and `gravityforms_gr_clickup_uninstall`; uninstall removes plugin-specific data
- Feed list columns match saved meta; ClickUp HTTP/caching consolidated in `GR_ClickUp_API`

### 1.0.0-Beta-1

- Initial release
- Basic task creation functionality
- Basic doc/page creation functionality
- Merge tags for task/document content
- Conditional logic support

## License

This plugin is licensed under the GPL v3 or later.

## Credits

Built by [WP Mantis](https://wpmantis.com). Not an official ClickUp or Gravity Forms product.

## Privacy

This plugin:
- Stores OAuth access tokens and optional personal API tokens in WordPress options (OAuth Client Secret lives in add-on settings)
- Does not store any personal data beyond what is necessary for the integration
- Uses WordPress's built-in security measures for data protection
- Communicates with the ClickUp API when processing forms or loading admin options
- Checks GitHub for new versions; no form or site data is sent

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.