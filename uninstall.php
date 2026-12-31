<?php
/**
 * Uninstall handler for ClickUp for Gravity Forms.
 *
 * Runs when the plugin is deleted from the WordPress admin (Plugins → Delete).
 * That path does not call GFAddOn::uninstall(), so this file is the only
 * guaranteed cleanup. Removes the add-on's settings, the stored ClickUp
 * credentials, its transients and the feeds it owns. Tasks and docs already
 * created in ClickUp are left untouched.
 *
 * @since   1.0.0
 * @package WPMantis\ClickUp
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	die();
}

global $wpdb;

// Mirrors the options GFAddOn::uninstall_addon() removes, for the current slug and the beta 1 slug.
foreach ( array( 'gr-clickup', 'gf-clickup' ) as $gr_clickup_slug ) {
	delete_option( 'gravityformsaddon_' . $gr_clickup_slug . '_settings' );
	delete_option( 'gravityformsaddon_' . $gr_clickup_slug . '_app_settings' );
	delete_option( 'gravityformsaddon_' . $gr_clickup_slug . '_version' );
}

// Credentials and migration markers.
delete_option( 'gr_clickup_api_token' );
delete_option( 'gf_clickup_api_token' );
delete_option( 'gr_clickup_oauth_access_token' );
delete_option( 'gr_clickup_slug_migration' );
delete_option( 'gr_clickup_slug_migration_done' );
delete_option( 'gr_clickup_labs_migration_done' );
delete_site_transient( 'gr_clickup_update_check' );
delete_metadata( 'user', 0, 'gr_clickup_dismiss_legacy_token_notice', '', true );

// Cached workspaces, folders and list names.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_gr_clickup%' OR option_name LIKE '_transient_timeout_gr_clickup%' OR option_name LIKE '_transient_gf_clickup%' OR option_name LIKE '_transient_timeout_gf_clickup%'"
);

// Feeds. The table name is fixed in Gravity Forms, so it can be built without GFFormsModel.
$gr_clickup_feed_table = $wpdb->prefix . 'gf_addon_feed';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $gr_clickup_feed_table ) ) === $gr_clickup_feed_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$gr_clickup_feed_table} WHERE addon_slug IN ( %s, %s )", 'gr-clickup', 'gf-clickup' ) );
}
