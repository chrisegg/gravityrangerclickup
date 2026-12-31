<?php
/**
 * Plugin Name: ClickUp for Gravity Forms
 * Plugin URI: https://wpmantis.com/plugins/clickup-for-gravity-forms/
 * Description: Create and update ClickUp tasks and docs from Gravity Forms submissions, with custom fields, attachments and a Gravity Flow step.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: gravityforms
 * Author: WP Mantis
 * Author URI: https://wpmantis.com
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: gr-clickup
 * Update URI: https://github.com/chrisegg/clickup-for-gravity-forms
 *
 * ------------------------------------------------------------------------
 * Copyright 2025-2026 WP Mantis
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

define( 'GR_CLICKUP_MAIN_FILE', __FILE__ );
define( 'GR_CLICKUP_VERSION', '1.0.0' );
define( 'GR_CLICKUP_MIN_GF_VERSION', '2.9.24' );
define( 'GR_CLICKUP_PATH', plugin_dir_path( __FILE__ ) );
define( 'GR_CLICKUP_URL', plugin_dir_url( __FILE__ ) );
define( 'GR_CLICKUP_SLUG', 'gr-clickup' );
define( 'GR_CLICKUP_GITHUB_REPO', 'chrisegg/clickup-for-gravity-forms' );
define( 'GR_CLICKUP_RELEASE_SLUG', 'gravityforms-clickup' );

// Loaded on its own so updates are still offered when Gravity Forms is inactive.
require_once GR_CLICKUP_PATH . 'includes/class-gr-clickup-updater.php';
GR_ClickUp_Updater::init();


/**
 * On activation, drop cached ClickUp data so the next load is fresh.
 *
 * @return void
 */
function gr_clickup_activate() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_gr_clickup%' OR option_name LIKE '_transient_timeout_gr_clickup%' OR option_name LIKE '_transient_gf_clickup%' OR option_name LIKE '_transient_timeout_gf_clickup%'"
	);
}

register_activation_hook( GR_CLICKUP_MAIN_FILE, 'gr_clickup_activate' );

/**
 * Loads the feed add-on and registers it with Gravity Forms.
 *
 * @return void
 */
function gr_clickup_load() {
	if ( ! method_exists( 'GFForms', 'include_feed_addon_framework' ) ) {
		return;
	}

	GFForms::include_feed_addon_framework();

	require_once GR_CLICKUP_PATH . 'class-gr-clickup.php';
	GFAddOn::register( 'GRClickUp' );
}

add_action( 'gform_loaded', 'gr_clickup_load', 5 );

/**
 * Registers the ClickUp workflow step when Gravity Flow is active.
 *
 * @since 1.0.0-beta-6
 * @return void
 */
function gr_clickup_load_flow_step() {
	if ( class_exists( 'Gravity_Flow_Step_Feed_Add_On' ) && class_exists( 'Gravity_Flow_Steps' ) ) {
		require_once GR_CLICKUP_PATH . 'includes/class-gr-clickup-flow-step.php';
	}
}

add_action( 'gravityflow_loaded', 'gr_clickup_load_flow_step' );

/**
 * Accessor for the add-on singleton.
 *
 * @return GRClickUp
 */
function gr_clickup() {
	return GRClickUp::get_instance();
}
