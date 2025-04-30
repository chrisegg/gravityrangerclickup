<?php
/**
 * Plugin Name: ClickUp For Gravity Forms
 * Plugin URI: https://www.gravityranger.com/plugins
 * Description: Integrates Gravity Forms with ClickUp, allowing you to create tasks, documents, and manage projects directly from your form submissions.
 * Version: 1.0.0-beta-1
 * Author: Gravity Ranger
 * Author URI: https://gravityranger.com
 * License: GPL-2.0+
 * Text Domain: gf-clickup
 * Domain Path: /languages
 *
 * ------------------------------------------------------------------------
 * Copyright 2025 Chris Eggleston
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

// Prevent direct access to this file
defined( 'ABSPATH' ) || die( 'Access denied.' );

// Define plugin constants
define( 'GF_CLICKUP_VERSION', '1.0.0-beta-1' );
define( 'GF_CLICKUP_MIN_GF_VERSION', '2.5' );
define( 'GF_CLICKUP_PATH', plugin_dir_path( __FILE__ ) );
define( 'GF_CLICKUP_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin initialization function.
 * Loads the required dependencies and registers the add-on with Gravity Forms.
 *
 * @since 1.0.0
 * @return void
 */
function gf_clickup_load() {
	if ( ! method_exists( 'GFForms', 'include_feed_addon_framework' ) ) {
		return;
	}

	// Include the feed add-on framework
	GFForms::include_feed_addon_framework();

	// Load our add-on class
	require_once( 'class-gf-clickup.php' );
	GFAddOn::register( 'GFClickUp' );
}

add_action( 'gform_loaded', 'gf_clickup_load', 5 );

/**
 * Get instance of the GFClickUp class.
 *
 * @since 1.0.0
 * @return GFClickUp
 */
function gf_clickup() {
	return GFClickUp::get_instance();
}
