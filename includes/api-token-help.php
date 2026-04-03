<?php
/**
 * Personal API token instructions (shown only when personal token auth is enabled).
 *
 * @package gr-clickup
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );
?>

<div class="clickup-api-instructions clickup-api-instructions--personal">
	<h3><?php esc_html_e( 'Instructions for Creating an API Token', 'gr-clickup' ); ?></h3>

	<ol>
		<li><?php esc_html_e( 'Log in to your ClickUp account', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'In the upper-right corner, click your avatar (profile picture)', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Select "Settings" from the dropdown menu', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'In the sidebar, click "ClickUp API"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Under "API Token", click "Generate" (or "Regenerate")', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click "Copy" to copy the personal token to your clipboard', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Paste your token into the API Token field at the bottom of this section, then click "Save Settings".', 'gr-clickup' ); ?></li>
	</ol>

	<p>
		<a href="https://developer.clickup.com/docs/authentication" target="_blank" rel="noopener noreferrer">
			<?php esc_html_e( 'View ClickUp API Documentation', 'gr-clickup' ); ?> ↗
		</a>
	</p>
</div>
