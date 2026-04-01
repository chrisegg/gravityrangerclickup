<?php
/**
 * API Token Help Template
 *
 * @package gr-clickup
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );
?>

<div class="clickup-api-instructions">
	<h3><?php esc_html_e( 'How to Generate Your ClickUp API Token', 'gr-clickup' ); ?></h3>

	<p><?php esc_html_e( 'Follow these steps to obtain your personal API token from ClickUp:', 'gr-clickup' ); ?></p>

	<ol>
		<li><?php esc_html_e( 'Log in to your ClickUp account', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'In the upper-right corner, click your avatar (profile picture)', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Select "Settings" from the dropdown menu', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'In the sidebar, click "Apps"', 'gr-clickup' ); ?>
			<small><?php esc_html_e( '(Direct link: https://app.clickup.com/settings/apps)', 'gr-clickup' ); ?></small>
		</li>
		<li><?php esc_html_e( 'Under "API Token", click "Generate" (or "Regenerate" if you\'ve generated one before)', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click "Copy" to copy the personal token to your clipboard', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Paste the token in the field above and click "Save Settings"', 'gr-clickup' ); ?></li>
	</ol>

	<p><strong><?php esc_html_e( 'Important Notes:', 'gr-clickup' ); ?></strong></p>
	<ul>
		<li><?php esc_html_e( 'Your personal API token starts with "pk_"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Keep your token secure - it provides access to your ClickUp account', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Personal tokens never expire, but can be regenerated if needed', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'If you need to build apps for others, consider using the OAuth flow instead', 'gr-clickup' ); ?></li>
	</ul>

	<p>
		<a href="https://developer.clickup.com/docs/authentication#generate-or-regenerate-a-personal-api-token" target="_blank">
			<?php esc_html_e( 'View ClickUp API Documentation', 'gr-clickup' ); ?> ↗
		</a>
	</p>
</div>
