<?php
/**
 * API Token Help Template
 *
 * @package gr-clickup
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

$gr_clickup_oauth_redirect_url = isset( $gr_clickup_oauth_redirect_url ) ? (string) $gr_clickup_oauth_redirect_url : '';
?>

<div class="clickup-api-instructions">
	<h3><?php esc_html_e( 'Instructions for Creating an API Token', 'gr-clickup' ); ?></h3>

	<ol>
		<li><?php esc_html_e( 'Log in to your ClickUp account', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'In the upper-right corner, click your avatar (profile picture)', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Select "Settings" from the dropdown menu', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'In the sidebar, click "ClickUp API"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Under "API Token", click "Generate" (or "Regenerate")', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click "Copy" to copy the personal token to your clipboard', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Paste the token in the field below and click "Save Settings"', 'gr-clickup' ); ?></li>
	</ol>

	<h3><?php esc_html_e( 'Instructions for Creating an APP', 'gr-clickup' ); ?></h3>

	<p class="clickup-api-instructions__oauth-note"><?php esc_html_e( 'Use this OAuth flow when the add-on shows the standard ClickUp connection fields (personal API token mode disabled). Client ID, Client Secret, and Connect appear there.', 'gr-clickup' ); ?></p>

	<ol>
		<li><?php esc_html_e( 'Log in to your ClickUp account', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'In the upper-right corner, click your avatar (profile picture)', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Select "Settings" from the dropdown menu', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'In the sidebar, click "ClickUp API"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click on the "ClickUp API Settings" tab', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Click "+Create an App"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Give your app a name', 'gr-clickup' ); ?></li>
		<li>
			<?php esc_html_e( 'Enter your redirect URL (copy the value below)', 'gr-clickup' ); ?>
			<?php if ( $gr_clickup_oauth_redirect_url !== '' ) : ?>
				<br><code class="clickup-api-instructions__redirect"><?php echo esc_html( $gr_clickup_oauth_redirect_url ); ?></code>
			<?php endif; ?>
		</li>
		<li><?php esc_html_e( 'Click "Create App"', 'gr-clickup' ); ?></li>
		<li><?php esc_html_e( 'Copy and paste the Client ID and Client Secret into the settings (ClickUp connection section when OAuth is enabled).', 'gr-clickup' ); ?></li>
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
