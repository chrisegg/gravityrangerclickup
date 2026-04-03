# Gravity Forms ClickUp Integration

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
- Support for all ClickUp workspaces, spaces, folders, and lists
- Conditional logic support
- Automatic feed naming
- Real-time dropdown population for spaces, folders, and lists
- ClickUp OAuth 2.0 (default connection path)
- Optional personal API token for developers (via WordPress filter)
- Secure credential storage
- Comprehensive error logging

## Requirements

- WordPress 5.0 or higher
- Gravity Forms 2.5 or higher
- PHP 7.4 or higher
- A ClickUp OAuth app (workspace owner/admin) or, if you enable the developer filter, a personal API token

## Installation

1. Download the plugin zip file
2. Go to WordPress admin > Plugins > Add New
3. Click "Upload Plugin" and select the downloaded zip file
4. Click "Install Now" and then "Activate"

## Configuration

1. Go to **Forms → Settings → ClickUp**
2. In ClickUp, open **Settings → Apps** and create an OAuth app
3. Set the app’s redirect URL to the **exact** URL shown on the add-on settings screen (HTTPS recommended)
4. Paste the **Client ID** and **Client Secret** into the add-on, **Save Settings**, then click **Connect to ClickUp** and approve access

### Personal API token (developers)

The settings UI is **OAuth-only** by default. To show the legacy personal token field (`pk_…`), add:

```php
add_filter( 'gr_clickup_allow_api_token_auth', '__return_true' );
```

to a small must-use plugin or a site-specific code snippet. Saving a valid personal token removes the stored OAuth access token; completing the OAuth flow removes the stored personal token.

### Getting a personal API token (optional)

1. ClickUp → **Settings → Apps**
2. Under **API Token**, generate or copy your token

## Usage

1. Edit any Gravity Form
2. Go to Settings > ClickUp
3. Click "Add New"
4. Configure the feed settings:
   - Enter a feed name (or use the default)
   - Select content type (task or document)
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

## Security Features

- Input sanitization for all form fields
- Capability checks to prevent unauthorized access
- Data validation before sending to ClickUp
- AJAX nonce verification for all requests
- Protected credential storage (OAuth + optional personal token)

## Support

For support, please create an issue in the GitHub repository or contact us through our support channels.

## Changelog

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

This plugin is licensed under the GPL v2 or later.

## Credits

Developed by Chris Eggleston - Gravity Ranger

## Privacy

This plugin:
- Stores OAuth access tokens and optional personal API tokens in WordPress options (OAuth Client Secret lives in add-on settings)
- Does not store any personal data beyond what is necessary for the integration
- Uses WordPress's built-in security measures for data protection
- Only communicates with the ClickUp API when processing forms or loading admin options

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.