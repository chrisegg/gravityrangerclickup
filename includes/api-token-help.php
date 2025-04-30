<?php
/**
 * API Token Help Template
 *
 * Displays instructions for obtaining a ClickUp API token
 *
 * @package gf-clickup
 * @since 1.0.0
 */

// Prevent direct access
defined( 'ABSPATH' ) || die( 'Access denied.' );
?>

<div class="clickup-api-instructions">
    <h3><?php esc_html_e( 'How to Generate Your ClickUp API Token', 'gf-clickup' ); ?></h3>
    
    <p><?php esc_html_e( 'Follow these steps to obtain your personal API token from ClickUp:', 'gf-clickup' ); ?></p>
    
    <ol>
        <li><?php esc_html_e( 'Log in to your ClickUp account', 'gf-clickup' ); ?></li>
        <li><?php esc_html_e( 'In the upper-right corner, click your avatar (profile picture)', 'gf-clickup' ); ?></li>
        <li><?php esc_html_e( 'Select "Settings" from the dropdown menu', 'gf-clickup' ); ?></li>
        <li><?php esc_html_e( 'In the sidebar, click "Apps"', 'gf-clickup' ); ?>
            <small><?php esc_html_e( '(Direct link: https://app.clickup.com/settings/apps)', 'gf-clickup' ); ?></small>
        </li>
        <li><?php esc_html_e( 'Under "API Token", click "Generate" (or "Regenerate" if you\'ve generated one before)', 'gf-clickup' ); ?></li>
        <li><?php esc_html_e( 'Click "Copy" to copy the personal token to your clipboard', 'gf-clickup' ); ?></li>
        <li><?php esc_html_e( 'Paste the token in the field above and click "Save Settings"', 'gf-clickup' ); ?></li>
    </ol>
    
    <p><strong><?php esc_html_e( 'Important Notes:', 'gf-clickup' ); ?></strong></p>
    <ul>
        <li><?php esc_html_e( 'Your personal API token starts with "pk_"', 'gf-clickup' ); ?></li>
        <li><?php esc_html_e( 'Keep your token secure - it provides access to your ClickUp account', 'gf-clickup' ); ?></li>
        <li><?php esc_html_e( 'Personal tokens never expire, but can be regenerated if needed', 'gf-clickup' ); ?></li>
        <li><?php esc_html_e( 'If you need to build apps for others, consider using the OAuth flow instead', 'gf-clickup' ); ?></li>
    </ul>
    
    <p>
        <a href="https://developer.clickup.com/docs/authentication#generate-or-regenerate-a-personal-api-token" target="_blank">
            <?php esc_html_e( 'View ClickUp API Documentation', 'gf-clickup' ); ?> ↗
        </a>
    </p>
</div> 