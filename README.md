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
- Secure API token storage
- Comprehensive error logging

## Requirements

- WordPress 5.0 or higher
- Gravity Forms 2.5 or higher
- PHP 7.4 or higher
- ClickUp API Token

## Installation

1. Download the plugin zip file
2. Go to WordPress admin > Plugins > Add New
3. Click "Upload Plugin" and select the downloaded zip file
4. Click "Install Now" and then "Activate"

## Configuration

1. Go to Forms > Settings > ClickUp
2. Enter your ClickUp API Token
3. Click "Save Settings"

### Getting Your ClickUp API Token

1. Log in to your ClickUp account
2. Click on your profile picture in the bottom left
3. Go to Settings
4. Click on "Apps" in the left sidebar
5. Find "API Token" and click "Generate"
6. Copy the generated token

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
- Protected API token storage

## Support

For support, please create an issue in the GitHub repository or contact us through our support channels.

## Changelog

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
- Stores your ClickUp API token securely in WordPress options
- Does not store any personal data beyond what is necessary for the integration
- Uses WordPress's built-in security measures for data protection
- Only communicates with the ClickUp API when processing forms or loading admin options

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.