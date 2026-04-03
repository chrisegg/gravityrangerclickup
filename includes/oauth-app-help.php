<?php
/**
 * OAuth app setup instructions (shown only in the OAuth connection section).
 *
 * @package gr-clickup
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );
?>

<div class="clickup-api-instructions clickup-api-instructions--oauth">
	<h3><?php esc_html_e( 'Instructions for Creating an APP', 'gr-clickup' ); ?></h3>

	<ol>
		<li><?php esc_html_e( 'Log in to your ClickUp account', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'In the upper-right corner, click your avatar (profile picture)', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Select "Settings" from the dropdown menu', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'In the sidebar, click "ClickUp API"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click on the "ClickUp API Settings" tab', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click "+Create an App"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Give your app a name', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Enter the OAuth redirect URL from the box at the top of this section (use Copy, then paste in ClickUp)', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click "Create App"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Copy and paste the Client ID and Client Secret into the fields below', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click "Save Settings"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click "Connect to ClickUp"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Select your Workspace', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click "Connect Workspace"', 'gr-clickup' ); ?></li>
	</ol>

	<p>
		<a href="https://developer.clickup.com/docs/authentication" target="_blank" rel="noopener noreferrer">
			<?php esc_html_e( 'View ClickUp API Documentation', 'gr-clickup' ); ?> ↗
		</a>
	</p>
</div>
