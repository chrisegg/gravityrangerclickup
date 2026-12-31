<?php
/**
 * ClickUp Add-On for Gravity Forms
 *
 * @package   WPMantis\ClickUp
 * @copyright Copyright (c) 2025-2026, WP Mantis
 * @license   GPL-3.0-or-later
 * @since     1.0.0
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

/**
 * GRClickUp class.
 *
 * @since 1.0.0
 */
class GRClickUp extends GFFeedAddOn {

	/**
	 * @var string
	 */
	protected $_version = GR_CLICKUP_VERSION;

	/**
	 * @var string
	 */
	protected $_min_gravityforms_version = GR_CLICKUP_MIN_GF_VERSION;

	/**
	 * @var string
	 */
	protected $_slug = 'gr-clickup';

	/**
	 * @var string
	 */
	protected $_path = '';

	/**
	 * @var string
	 */
	protected $_full_path = __FILE__;

	/**
	 * @var string
	 */
	protected $_url = 'https://wpmantis.com/plugins/clickup-for-gravity-forms/';

	/**
	 * @var string
	 */
	protected $_title = 'ClickUp for Gravity Forms';

	/**
	 * @var string
	 */
	protected $_short_title = 'ClickUp';

	/**
	 * @var array
	 */
	protected $_capabilities = array( 'gravityforms_gr_clickup', 'gravityforms_gr_clickup_uninstall' );

	/**
	 * @var string
	 */
	protected $_capabilities_settings_page = 'gravityforms_gr_clickup';

	/**
	 * @var string
	 */
	protected $_capabilities_form_settings = 'gravityforms_gr_clickup';

	/**
	 * @var string
	 */
	protected $_capabilities_uninstall = 'gravityforms_gr_clickup_uninstall';

	/**
	 * @var bool
	 */
	protected $_async_feed_processing = true;

	/**
	 * Not served by the Gravity Forms update server.
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	protected $_enable_rg_autoupgrade = false;

	/**
	 * @var GR_ClickUp_API|null
	 */
	private $api;

	/**
	 * @var GRClickUp|null
	 */
	private static $_instance = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->_path = plugin_basename( GR_CLICKUP_MAIN_FILE );
		parent::__construct();
		$this->includes();
		$this->api = new GR_ClickUp_API( $this );
	}

	/**
	 * Include required files.
	 *
	 * @return void
	 */
	private function includes() {
		if ( ! class_exists( 'GR_ClickUp_API' ) ) {
			require_once GR_CLICKUP_PATH . 'includes/class-gr-clickup-api.php';
		}
		if ( ! class_exists( 'GR_ClickUp_Field_Values' ) ) {
			require_once GR_CLICKUP_PATH . 'includes/class-gr-clickup-field-values.php';
		}
	}

	/**
	 * @return GRClickUp
	 */
	public static function get_instance() {
		if ( null === self::$_instance ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	/**
	 * One-time migration from legacy gf-clickup slug and options.
	 *
	 * @return void
	 */
	private function maybe_migrate_legacy_data() {
		if ( get_option( 'gr_clickup_slug_migration_done' ) ) {
			return;
		}

		global $wpdb;

		$old_slug = 'gf-clickup';
		$new_slug = 'gr-clickup';

		$old_settings = get_option( 'gravityformsaddon_' . $old_slug . '_settings' );
		if ( ! empty( $old_settings ) && is_array( $old_settings ) ) {
			$new_settings = get_option( 'gravityformsaddon_' . $new_slug . '_settings' );
			if ( empty( $new_settings ) ) {
				update_option( 'gravityformsaddon_' . $new_slug . '_settings', $old_settings );
			}
		}

		$old_token = get_option( 'gf_clickup_api_token' );
		$new_token = get_option( 'gr_clickup_api_token' );
		if ( ! empty( $old_token ) && empty( $new_token ) ) {
			update_option( 'gr_clickup_api_token', $old_token, false );
		}

		$table = $wpdb->prefix . 'gf_addon_feed';
		if ( class_exists( 'GFFormsModel' ) && method_exists( 'GFFormsModel', 'get_addon_feed_table_name' ) ) {
			$table = GFFormsModel::get_addon_feed_table_name();
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update( $table, array( 'addon_slug' => $new_slug ), array( 'addon_slug' => $old_slug ), array( '%s' ), array( '%s' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_gf_clickup%' OR option_name LIKE '_transient_timeout_gf_clickup%'"
		);

		update_option( 'gr_clickup_slug_migration_done', time(), false );
		$this->log_debug( __METHOD__ . '(): Migrated legacy gf-clickup data to gr-clickup.' );
	}

	/**
	 * One-time move of data saved by the Gravity Ranger Labs build (1.0.0-beta.5), which used its own slug.
	 *
	 * Feeds, settings and role capabilities move to gr-clickup. The stored ClickUp
	 * connection uses the same option in both builds, so it carries over by itself.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function maybe_migrate_labs_data() {
		if ( get_option( 'gr_clickup_labs_migration_done' ) ) {
			return;
		}

		global $wpdb;

		$old_slug = 'gravityrangerclickup';

		$old_settings = get_option( 'gravityformsaddon_' . $old_slug . '_settings' );
		if ( ! empty( $old_settings ) && is_array( $old_settings ) && empty( get_option( 'gravityformsaddon_gr-clickup_settings' ) ) ) {
			update_option( 'gravityformsaddon_gr-clickup_settings', $old_settings );
		}

		$table = $wpdb->prefix . 'gf_addon_feed';
		if ( class_exists( 'GFFormsModel' ) && method_exists( 'GFFormsModel', 'get_addon_feed_table_name' ) ) {
			$table = GFFormsModel::get_addon_feed_table_name();
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$moved = $wpdb->update( $table, array( 'addon_slug' => 'gr-clickup' ), array( 'addon_slug' => $old_slug ), array( '%s' ), array( '%s' ) );
		if ( false === $moved ) {
			// Leave the marker unset so the move is tried again on the next load.
			$this->log_error( __METHOD__ . '(): Could not move feeds from the Labs build.' );
			return;
		}

		$roles = wp_roles();
		foreach ( $roles->role_objects as $role ) {
			foreach ( array( '', '_uninstall' ) as $suffix ) {
				if ( $role->has_cap( 'gravityforms_gravityrangerclickup' . $suffix ) ) {
					$role->add_cap( 'gravityforms_gr_clickup' . $suffix );
				}
			}
		}

		update_option( 'gr_clickup_labs_migration_done', time(), false );
		$this->log_debug( __METHOD__ . "(): Moved {$moved} feed(s) from the Labs build." );
	}

	/**
	 * Whether the current user may use ClickUp AJAX endpoints.
	 *
	 * @return bool
	 */
	private function current_user_can_clickup_admin() {
		return current_user_can( 'gravityforms_gr_clickup' )
			|| current_user_can( 'gform_full_access' )
			|| current_user_can( 'manage_options' );
	}

	/**
	 * Whether personal API token fields may appear in plugin settings.
	 *
	 * @since 1.0.0-beta-3
	 * @return bool
	 */
	private function is_api_token_auth_allowed() {
		/**
		 * Allow personal (pk_) API token fields in Forms → Settings → ClickUp.
		 *
		 * Default false (OAuth only in the UI).
		 *
		 * @since 1.0.0-beta-3
		 * @param bool $allow Whether to show the personal token setting and help text.
		 */
		return (bool) apply_filters( 'gr_clickup_allow_api_token_auth', false );
	}

	/**
	 * Register scripts (Gravity Forms add-on framework).
	 *
	 * @return array
	 */
	public function scripts() {
		$scripts = array(
			array(
				'handle'    => 'gr-clickup-admin',
				'src'       => $this->get_base_url() . '/assets/js/admin.js',
				'version'   => $this->_version,
				'deps'      => array( 'jquery' ),
				'in_footer' => true,
				'enqueue'   => array(
					'form_settings',
					'settings',
				),
			),
		);
		return array_merge( parent::scripts(), $scripts );
	}

	/**
	 * Register styles (Gravity Forms add-on framework).
	 *
	 * @return array
	 */
	public function styles() {
		$styles = array(
			array(
				'handle'  => 'gr-clickup-admin',
				'src'     => $this->get_base_url() . '/assets/css/admin.css',
				'version' => $this->_version,
				'enqueue' => array(
					'form_settings',
					'settings',
				),
			),
		);
		return array_merge( parent::styles(), $styles );
	}

	/**
	 * Load admin script strings after parent enqueues scripts.
	 *
	 * @return void
	 */
	public function enqueue_scripts( $form = '', $is_ajax = false ) {
		$parent = get_parent_class( $this );
		if ( $parent && is_callable( array( $parent, 'enqueue_scripts' ) ) ) {
			parent::enqueue_scripts( $form, $is_ajax );
		}
		if ( wp_script_is( 'gr-clickup-admin', 'enqueued' ) ) {
			wp_localize_script(
				'gr-clickup-admin',
				'GRClickUpAjax',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'gr_clickup_nonce' ),
				)
			);
		}
	}

	/**
	 * Plugin initialization.
	 *
	 * @return void
	 */
	public function init() {
		$this->maybe_migrate_legacy_data();
		$this->maybe_migrate_labs_data();
		parent::init();

		add_filter( 'gform_addon_navigation', array( $this, 'maybe_create_menu' ) );
		add_filter( 'gform_settings_header_buttons', array( $this, 'settings_header_buttons' ), 10, 2 );

		add_action( 'admin_init', array( $this, 'maybe_dismiss_legacy_notice' ), 1 );
		add_action( 'admin_init', array( $this, 'maybe_handle_clickup_oauth' ), 5 );
		add_action( 'admin_notices', array( $this, 'clickup_admin_notices' ) );
		add_filter( 'pre_update_option_gravityformsaddon_gr-clickup_settings', array( $this, 'pre_update_plugin_settings' ), 10, 3 );

		add_filter( 'gform_custom_merge_tags', array( $this, 'add_custom_merge_tags' ), 10, 4 );
		add_filter( 'gform_replace_merge_tags', array( $this, 'replace_task_merge_tags' ), 10, 7 );

		add_action( 'wp_ajax_gr_clickup_get_spaces', array( $this, 'ajax_get_spaces' ) );
		add_action( 'wp_ajax_gr_clickup_get_folders', array( $this, 'ajax_get_folders' ) );
		add_action( 'wp_ajax_gr_clickup_get_lists', array( $this, 'ajax_get_lists' ) );
		add_action( 'wp_ajax_gr_clickup_get_statuses', array( $this, 'ajax_get_statuses' ) );
		add_action( 'wp_ajax_gr_clickup_validate_username', array( $this, 'ajax_validate_username' ) );
	}

	/**
	 * Clear ClickUp transients (workspace + folder caches).
	 *
	 * @return void
	 */
	public function clear_clickup_caches() {
		global $wpdb;

		$this->api->clear_credential_cache();
		$token = $this->api->get_api_token();
		if ( $token ) {
			delete_transient( 'gr_clickup_workspaces_' . md5( $token ) );
			$folder_cache_prefix = 'gr_clickup_folders_' . md5( $token );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
					$wpdb->esc_like( '_transient_' . $folder_cache_prefix ) . '%',
					$wpdb->esc_like( '_transient_timeout_' . $folder_cache_prefix ) . '%'
				)
			);
		}
		$this->log_debug( __METHOD__ . '(): Cleared ClickUp caches.' );
	}

	/**
	 * @return string
	 */
	public function get_menu_icon() {
		$icon_path = $this->get_base_path() . '/assets/images/clickup-icon.svg';
		if ( is_readable( $icon_path ) ) {
			$svg = file_get_contents( $icon_path );
			return false !== $svg ? $svg : $this->get_base_url() . '/assets/images/clickup-icon.svg';
		}
		return $this->get_base_url() . '/assets/images/clickup-icon.svg';
	}

	/**
	 * @param array $menus Menus.
	 * @return array
	 */
	public function maybe_create_menu( $menus ) {
		return $menus;
	}

	/**
	 * Admin URL for this add-on’s plugin settings tab (OAuth redirect URI).
	 *
	 * @return string
	 */
	private function get_clickup_settings_admin_url() {
		return admin_url( 'admin.php?page=gf_settings&subview=' . rawurlencode( $this->_slug ) );
	}

	/**
	 * Whether the current request is this add-on’s plugin settings tab (Forms → Settings → ClickUp).
	 *
	 * @return bool
	 */
	private function is_clickup_plugin_settings_tab() {
		if ( ! is_admin() ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only.
		if ( ! isset( $_GET['page'] ) || 'gf_settings' !== $_GET['page'] ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$sub = isset( $_GET['subview'] ) ? sanitize_text_field( wp_unslash( $_GET['subview'] ) ) : '';
		return $sub === $this->_slug;
	}

	/**
	 * Raw add-on settings option (includes oauth_client_secret when GF omits it from get_plugin_settings()).
	 *
	 * @return array<string,mixed>
	 */
	private function get_raw_plugin_settings_option() {
		$raw = get_option( 'gravityformsaddon_' . $this->_slug . '_settings', array() );
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * Stored OAuth client secret (get_plugin_settings() may omit or redact it after save).
	 *
	 * @return string
	 */
	private function get_stored_oauth_client_secret_value() {
		$settings = $this->get_plugin_settings();
		$visible  = isset( $settings['oauth_client_secret'] ) ? trim( (string) $settings['oauth_client_secret'] ) : '';
		if ( $visible !== '' ) {
			return $visible;
		}
		$raw = $this->get_raw_plugin_settings_option();
		return isset( $raw['oauth_client_secret'] ) ? trim( (string) $raw['oauth_client_secret'] ) : '';
	}

	/**
	 * Whether a non-empty OAuth client secret is stored.
	 *
	 * @return bool
	 */
	private function oauth_client_secret_is_stored() {
		return $this->get_stored_oauth_client_secret_value() !== '';
	}

	/**
	 * Connection status with the Connect / Disconnect button.
	 *
	 * Used as a callable so it renders after settings are saved and always
	 * reflects the credentials that were just stored.
	 *
	 * @since 1.0.0-beta-6
	 * @return string
	 */
	public function render_oauth_actions() {
		$connected = (string) get_option( GR_ClickUp_API::get_oauth_access_token_option_name(), '' ) !== '';
		$settings  = $this->get_plugin_settings();
		$client_id = is_array( $settings ) && isset( $settings['oauth_client_id'] ) ? trim( (string) $settings['oauth_client_id'] ) : '';

		if ( $connected ) {
			$disconnect_url = wp_nonce_url(
				add_query_arg( 'gr_clickup_disconnect', '1', $this->get_clickup_settings_admin_url() ),
				'gr_clickup_disconnect',
				'_gr_clickup_nonce'
			);

			return sprintf(
				'<div class="gr-clickup-oauth-actions"><p class="gr-clickup-oauth-status gr-clickup-oauth-status--connected">%s</p><a class="button large" href="%s">%s</a></div>',
				esc_html__( 'Connected to ClickUp.', 'gr-clickup' ),
				esc_url( $disconnect_url ),
				esc_html__( 'Disconnect from ClickUp', 'gr-clickup' )
			);
		}

		if ( '' === $client_id || ! $this->oauth_client_secret_is_stored() ) {
			return sprintf(
				'<div class="gr-clickup-oauth-actions"><p class="gr-clickup-oauth-status">%s</p></div>',
				esc_html__( 'Not connected. Enter your Client ID and Client Secret, then save to continue.', 'gr-clickup' )
			);
		}

		return sprintf(
			'<div class="gr-clickup-oauth-actions"><p class="gr-clickup-oauth-status">%s</p><a class="primary button large" href="%s">%s</a></div>',
			esc_html__( 'Not connected.', 'gr-clickup' ),
			esc_url( $this->get_oauth_authorize_url( $client_id ) ),
			esc_html__( 'Connect to ClickUp', 'gr-clickup' )
		);
	}

	/**
	 * Build ClickUp OAuth authorization URL.
	 *
	 * @param string $client_id OAuth client ID.
	 * @return string
	 */
	private function get_oauth_authorize_url( $client_id ) {
		// add_query_arg() does not encode values; the redirect URL carries its own query string.
		return add_query_arg(
			array(
				'client_id'    => rawurlencode( $client_id ),
				'redirect_uri' => rawurlencode( $this->get_clickup_settings_admin_url() ),
				'state'        => rawurlencode( wp_create_nonce( 'gr_clickup_oauth' ) ),
			),
			'https://app.clickup.com/api'
		);
	}

	/**
	 * Preserve gated fields when saving plugin settings (legacy token + unchanged client secret).
	 *
	 * @param array  $value     New settings.
	 * @param array  $old_value Previous settings.
	 * @param string $option    Option name.
	 * @return array
	 */
	public function pre_update_plugin_settings( $value, $old_value, $option = '' ) {
		unset( $option );
		if ( ! is_array( $value ) ) {
			return $value;
		}

		$old_value = is_array( $old_value ) ? $old_value : array();

		if ( ! $this->is_api_token_auth_allowed() ) {
			if ( ( ! isset( $value['api_token'] ) || $value['api_token'] === '' ) && ! empty( $old_value['api_token'] ) ) {
				$value['api_token'] = $old_value['api_token'];
			}
		}

		if ( ( ! isset( $value['oauth_client_secret'] ) || $value['oauth_client_secret'] === '' ) && ! empty( $old_value['oauth_client_secret'] ) ) {
			$value['oauth_client_secret'] = $old_value['oauth_client_secret'];
		}

		return $value;
	}

	/**
	 * Handle OAuth callback, disconnect, and legacy notice dismiss.
	 *
	 * @return void
	 */
	public function maybe_dismiss_legacy_notice() {
		if ( ! is_admin() || ! isset( $_GET['gr_clickup_dismiss_legacy'], $_GET['_wpnonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'gr_clickup_dismiss_legacy' ) ) {
			return;
		}

		if ( ! $this->current_user_can_clickup_admin() ) {
			return;
		}

		update_user_meta( get_current_user_id(), 'gr_clickup_dismiss_legacy_token_notice', '1' );
		wp_safe_redirect( $this->get_clickup_settings_admin_url() );
		exit;
	}

	/**
	 * OAuth redirect callback and disconnect.
	 *
	 * @return void
	 */
	public function maybe_handle_clickup_oauth() {
		if ( ! is_admin() || ! is_user_logged_in() ) {
			return;
		}

		if ( ! $this->current_user_can_clickup_admin() ) {
			return;
		}

		$page    = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		$subview = isset( $_GET['subview'] ) ? sanitize_text_field( wp_unslash( $_GET['subview'] ) ) : '';

		if ( 'gf_settings' !== $page ) {
			return;
		}

		// A provider that appends "?code=…" to a redirect URL that already has a query string
		// leaves the code glued to the last parameter (subview=gr-clickup?code=…). Recover it.
		if ( ! isset( $_GET['code'] ) && false !== strpos( $subview, '?code=' ) ) {
			list( $subview, $glued ) = explode( '?code=', $subview, 2 );
			$_GET['code']            = $glued;
		}

		// Disconnect must stay on this add-on tab (link includes subview).
		if ( isset( $_GET['gr_clickup_disconnect'] ) && $subview === $this->_slug ) {
			if ( ! isset( $_GET['_gr_clickup_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_gr_clickup_nonce'] ) ), 'gr_clickup_disconnect' ) ) {
				return;
			}
			$this->clear_clickup_caches();
			delete_option( GR_ClickUp_API::get_oauth_access_token_option_name() );
			$this->api->clear_credential_cache();
			wp_safe_redirect(
				add_query_arg(
					array( 'gr_clickup_oauth' => 'disconnected' ),
					$this->get_clickup_settings_admin_url()
				)
			);
			exit;
		}

		// ClickUp often redirects with only page=gf_settings&code=&state=, dropping subview=gr-clickup.
		// Accept the callback when the state nonce is ours (avoids handling unrelated OAuth codes).
		if ( ! isset( $_GET['code'] ) ) {
			return;
		}

		$code = sanitize_text_field( wp_unslash( $_GET['code'] ) );
		if ( $code === '' ) {
			return;
		}

		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		if ( ! wp_verify_nonce( $state, 'gr_clickup_oauth' ) ) {
			if ( $subview === $this->_slug ) {
				wp_safe_redirect(
					add_query_arg(
						array( 'gr_clickup_oauth' => 'invalid_state' ),
						$this->get_clickup_settings_admin_url()
					)
				);
				exit;
			}
			return;
		}

		$settings = $this->get_plugin_settings();
		$cid      = isset( $settings['oauth_client_id'] ) ? trim( (string) $settings['oauth_client_id'] ) : '';
		$csecret  = $this->get_stored_oauth_client_secret_value();

		if ( $cid === '' || $csecret === '' ) {
			wp_safe_redirect(
				add_query_arg(
					array( 'gr_clickup_oauth' => 'missing_credentials' ),
					$this->get_clickup_settings_admin_url()
				)
			);
			exit;
		}

		$token_response = GR_ClickUp_API::exchange_oauth_code( $cid, $csecret, $code );

		if ( is_wp_error( $token_response ) ) {
			$this->log_error( __METHOD__ . '(): ' . $token_response->get_error_message() );
			wp_safe_redirect(
				add_query_arg(
					array( 'gr_clickup_oauth' => 'exchange_failed' ),
					$this->get_clickup_settings_admin_url()
				)
			);
			exit;
		}

		$this->clear_clickup_caches();
		delete_option( 'gr_clickup_api_token' );
		update_option( GR_ClickUp_API::get_oauth_access_token_option_name(), $token_response['access_token'], false );

		$opt_name = 'gravityformsaddon_' . $this->_slug . '_settings';
		$merged   = $this->get_plugin_settings();
		if ( is_array( $merged ) ) {
			unset( $merged['api_token'] );
			update_option( $opt_name, $merged );
		}

		$this->api->clear_credential_cache();
		$this->clear_clickup_caches();

		wp_safe_redirect(
			add_query_arg(
				array( 'gr_clickup_oauth' => 'connected' ),
				$this->get_clickup_settings_admin_url()
			)
		);
		exit;
	}

	/**
	 * Admin notices for OAuth flow and legacy personal token.
	 *
	 * @return void
	 */
	public function clickup_admin_notices() {
		if ( ! $this->current_user_can_clickup_admin() ) {
			return;
		}

		$page    = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		$subview = isset( $_GET['subview'] ) ? sanitize_text_field( wp_unslash( $_GET['subview'] ) ) : '';

		if ( 'gf_settings' !== $page || $subview !== $this->_slug ) {
			return;
		}

		if ( isset( $_GET['gr_clickup_oauth'] ) ) {
			$flag = sanitize_text_field( wp_unslash( $_GET['gr_clickup_oauth'] ) );
			if ( 'connected' === $flag ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'ClickUp account connected successfully.', 'gr-clickup' ) . '</p></div>';
			} elseif ( 'disconnected' === $flag ) {
				echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'ClickUp OAuth connection removed.', 'gr-clickup' ) . '</p></div>';
			} elseif ( 'exchange_failed' === $flag ) {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Could not complete ClickUp authorization. Try again or check your Client ID and Secret.', 'gr-clickup' ) . '</p></div>';
			} elseif ( 'invalid_state' === $flag ) {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'OAuth security check failed. Please try connecting again.', 'gr-clickup' ) . '</p></div>';
			} elseif ( 'missing_credentials' === $flag ) {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Save your OAuth Client ID and Client Secret before authorizing.', 'gr-clickup' ) . '</p></div>';
			}
		}

		if ( $this->is_api_token_auth_allowed() ) {
			return;
		}

		$oauth    = get_option( GR_ClickUp_API::get_oauth_access_token_option_name(), '' );
		$personal = get_option( 'gr_clickup_api_token', '' );
		$oauth    = is_string( $oauth ) ? $oauth : '';
		$personal = is_string( $personal ) ? $personal : '';
		if ( $oauth !== '' || $personal === '' ) {
			return;
		}

		if ( get_user_meta( get_current_user_id(), 'gr_clickup_dismiss_legacy_token_notice', true ) ) {
			return;
		}

		$dismiss_url = wp_nonce_url(
			add_query_arg( 'gr_clickup_dismiss_legacy', '1', $this->get_clickup_settings_admin_url() ),
			'gr_clickup_dismiss_legacy',
			'_wpnonce'
		);

		echo '<div class="notice notice-warning is-dismissible"><p>';
		echo esc_html__( 'This site is using a stored ClickUp personal API token from an earlier setup. Consider connecting with OAuth for easier, more secure access.', 'gr-clickup' );
		echo ' ';
		echo '<a href="' . esc_url( $dismiss_url ) . '">' . esc_html__( 'Dismiss', 'gr-clickup' ) . '</a>';
		echo '</p></div>';
	}

	/**
	 * @return array
	 */
	public function plugin_settings_fields() {
		$oauth_connected = (string) get_option( GR_ClickUp_API::get_oauth_access_token_option_name(), '' ) !== '';

		$clickup_fields = array();

		if ( ! $this->is_api_token_auth_allowed() ) {
			$clickup_fields[] = array(
				'title'       => esc_html__( 'ClickUp Connection', 'gr-clickup' ),
				'description' => '<p>' . esc_html__( 'Create an OAuth app in ClickUp and add the redirect URL below to it. Then enter the app\'s Client ID and Client Secret, save, and connect.', 'gr-clickup' ) . '</p>',
				'fields'      => array(
					array(
						'type' => 'html',
						'name' => 'oauth_redirect_uri',
						'html' => $this->get_oauth_redirect_field_html(),
					),
					array(
						'name'  => 'oauth_client_id',
						'label' => esc_html__( 'Client ID', 'gr-clickup' ),
						'type'  => 'text',
						'class' => 'large',
					),
					array(
						'name'       => 'oauth_client_secret',
						'label'      => esc_html__( 'Client Secret', 'gr-clickup' ),
						'type'       => 'text',
						'input_type' => 'password',
						'class'      => 'large',
					),
					array(
						'type' => 'html',
						'name' => 'oauth_actions',
						'html' => array( $this, 'render_oauth_actions' ),
					),
					array(
						'type'  => 'save',
						'value' => esc_html__( 'Save Settings', 'gr-clickup' ),
					),
				),
			);
		}

		if ( $this->is_api_token_auth_allowed() ) {
			$clickup_fields[] = array(
				'title'       => esc_html__( 'Personal API token (advanced)', 'gr-clickup' ),
				'description' => '<p>' . esc_html__( 'Use your ClickUp personal API token (pk_…). Saving a valid token removes any stored OAuth access token.', 'gr-clickup' ) . '</p>',
				'fields'      => array(
					array(
						'name'              => 'api_token',
						'label'             => esc_html__( 'API Token', 'gr-clickup' ),
						'type'              => 'text',
						'input_type'        => 'password',
						'class'             => 'large gr-clickup-api-token-field',
						'required'          => false,
						'feedback_callback' => array( $this, 'validate_api_token' ),
						'tooltip'           => esc_html__( 'Enter your ClickUp personal API token (pk_…).', 'gr-clickup' ),
					),
					array(
						'type'  => 'save',
						'value' => esc_html__( 'Save Settings', 'gr-clickup' ),
					),
				),
			);
		}

		return $clickup_fields;
	}

	/**
	 * OAuth redirect URL as a read-only input with a Copy button.
	 *
	 * Uses the same component markup as Gravity Forms core (REST API keys, MCP endpoint).
	 *
	 * @since 1.0.0-beta-6
	 * @return string
	 */
	private function get_oauth_redirect_field_html() {
		return sprintf(
			'<div class="gr-clickup-redirect-field">'
			. '<div class="gform-input-wrapper gform-input-wrapper--theme-cosmos gform-input-wrapper--input gform-input-wrapper--with-action gform-input-wrapper--border-default">'
			. '<label for="gr-clickup-oauth-redirect" class="gform-settings-label">%1$s</label>'
			. '<div class="gform-input__action-wrapper">'
			. '<div class="gform-input__wrapper">'
			. '<input class="gform-input gform-typography--size-text-sm gform-input--size-r gform-input--text" id="gr-clickup-oauth-redirect" type="text" value="%2$s" readonly aria-describedby="gr-clickup-oauth-redirect-description" />'
			. '</div>'
			. '<button type="button" class="gform-button gform-button--size-r gform-button--white gform-button--width-auto gform-button--icon-leading gform-input__action-button gr-clickup-copy" data-copy-target="#gr-clickup-oauth-redirect" data-copy-label="%3$s" data-copied-label="%4$s">'
			. '<span class="gform-icon gform-icon--copy gform-button__icon"></span>'
			. '<span class="gform-button__text gform-button__text--inactive">%5$s</span>'
			. '</button>'
			. '</div>'
			. '</div>'
			. '<p id="gr-clickup-oauth-redirect-description" class="gform-settings-description">%6$s</p>'
			. '</div>',
			esc_html__( 'OAuth Redirect URL', 'gr-clickup' ),
			esc_attr( $this->get_oauth_redirect_origin() ),
			esc_attr__( 'Copy', 'gr-clickup' ),
			esc_attr__( 'Copied!', 'gr-clickup' ),
			esc_html__( 'Copy', 'gr-clickup' ),
			esc_html__( 'Add this as the redirect URL in your ClickUp OAuth app. ClickUp only keeps the domain, so the site address is all it needs.', 'gr-clickup' )
		);
	}

	/**
	 * Scheme and host of this site's admin, which is what ClickUp stores as an app's redirect URL.
	 *
	 * ClickUp trims any path and query string from the redirect URL saved on an OAuth app and
	 * matches on the domain; the full return URL is sent with the authorization request.
	 *
	 * @since 1.0.0-beta-6
	 * @return string
	 */
	private function get_oauth_redirect_origin() {
		$parts = wp_parse_url( admin_url() );
		if ( empty( $parts['host'] ) ) {
			return admin_url();
		}

		$origin = ( isset( $parts['scheme'] ) ? $parts['scheme'] : 'https' ) . '://' . $parts['host'];
		if ( ! empty( $parts['port'] ) ) {
			$origin .= ':' . $parts['port'];
		}

		return $origin;
	}

	/**
	 * @param string $value Token.
	 * @return bool
	 */
	public function validate_api_token( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';

		if ( $value === '' ) {
			$oauth = get_option( GR_ClickUp_API::get_oauth_access_token_option_name(), '' );
			if ( is_string( $oauth ) && $oauth !== '' ) {
				return true;
			}
			$existing = get_option( 'gr_clickup_api_token', '' );
			return is_string( $existing ) && $existing !== '';
		}

		$is_valid = $this->api->validate_token( $value );
		if ( $is_valid ) {
			$this->log_debug( __METHOD__ . '(): API token validated successfully' );
			$this->api->clear_credential_cache();
			$this->clear_clickup_caches();
		} else {
			$this->log_error( __METHOD__ . '(): API token validation failed' );
		}
		return $is_valid;
	}

	/**
	 * @return bool
	 */
	public function can_create_feed() {
		$token = $this->api->get_api_token();
		return ! empty( $token );
	}

	/**
	 * @param int|array $id Feed id or feed array.
	 * @return bool
	 */
	public function can_duplicate_feed( $id ) {
		return true;
	}

	/**
	 * Remove plugin-specific data on uninstall.
	 *
	 * @return void
	 */
	public function uninstall( $force = false ) {
		parent::uninstall( $force );
		delete_option( 'gr_clickup_api_token' );
		delete_option( GR_ClickUp_API::get_oauth_access_token_option_name() );
		delete_option( 'gr_clickup_slug_migration_done' );
		delete_option( 'gr_clickup_labs_migration_done' );
		delete_site_transient( 'gr_clickup_update_check' );
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_gr_clickup%' OR option_name LIKE '_transient_timeout_gr_clickup%'"
		);
	}

	/**
	 * @return array
	 */
	public function feed_settings_fields() {
		$this->log_debug( __METHOD__ . '(): Building feed settings fields' );

		$workspace_id = $this->get_setting( 'workspace_id' );
		$space_id     = $this->get_setting( 'space_id' );

		$workspace_choices = array();
		$space_choices     = array(
			array(
				'label' => esc_html__( 'Select a Space', 'gr-clickup' ),
				'value' => '',
			),
		);
		$list_choices      = array(
			array(
				'label' => esc_html__( 'Select a List', 'gr-clickup' ),
				'value' => '',
			),
		);

		$workspaces = $this->api->get_workspaces();
		if ( ! empty( $workspaces ) ) {
			foreach ( $workspaces as $workspace ) {
				if ( isset( $workspace['label'] ) && isset( $workspace['value'] ) ) {
					$workspace_choices[] = array(
						'label' => esc_html( $workspace['label'] ),
						'value' => esc_attr( $workspace['value'] ),
					);
				}
			}
		}

		if ( ! empty( $workspace_id ) ) {
			$spaces = $this->api->get_spaces( $workspace_id );
			if ( ! empty( $spaces ) ) {
				foreach ( $spaces as $space ) {
					$space_choices[] = array(
						'label' => esc_html( $space['label'] ),
						'value' => esc_attr( $space['value'] ),
					);
				}
			}
		}

		if ( ! empty( $space_id ) ) {
			$lists = $this->api->get_lists_from_space( $space_id );
			if ( ! empty( $lists ) ) {
				foreach ( $lists as $list ) {
					$list_choices[] = array(
						'label' => esc_html( $list['label'] ),
						'value' => esc_attr( $list['value'] ),
					);
				}
			}
		}

		$list_id         = $this->get_setting( 'list_id' );
		$status_choices  = array(
			array(
				'label' => esc_html__( 'Select a Status', 'gr-clickup' ),
				'value' => '',
			),
		);
		if ( ! empty( $list_id ) ) {
			$response = $this->api->request( "list/{$list_id}" );
			if ( ! is_wp_error( $response ) && isset( $response['statuses'] ) && is_array( $response['statuses'] ) ) {
				foreach ( $response['statuses'] as $status ) {
					$status_choices[] = array(
						'label' => esc_html( ucfirst( $status['status'] ) ),
						'value' => esc_attr( $status['status'] ),
					);
				}
			}
		}

		$fields = array(
			array(
				'title'       => esc_html__( 'ClickUp Feed Settings', 'gr-clickup' ),
				'description' => esc_html__( 'Configure how form submissions will be sent to ClickUp.', 'gr-clickup' ),
				'fields'      => array(
					array(
						'name'          => 'feed_name',
						'label'         => esc_html__( 'Feed Name', 'gr-clickup' ),
						'type'          => 'text',
						'required'      => true,
						'class'         => 'medium',
						'tooltip'       => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Feed Name', 'gr-clickup' ),
							esc_html__( 'Enter a descriptive name to identify this feed. This will help you identify the feed in the feed list.', 'gr-clickup' )
						),
						'default_value' => $this->get_default_feed_name(),
					),
					array(
						'name'     => 'content_type',
						'label'    => esc_html__( 'Content Type', 'gr-clickup' ),
						'type'     => 'select',
						'required' => true,
						'choices'  => array(
							array(
								'label' => esc_html__( 'Create Task', 'gr-clickup' ),
								'value' => 'task',
							),
							array(
								'label' => esc_html__( 'Update Task', 'gr-clickup' ),
								'value' => 'task_update',
							),
							array(
								'label' => esc_html__( 'Create Document', 'gr-clickup' ),
								'value' => 'doc',
							),
						),
						'class'    => 'medium',
						'onchange' => "jQuery(this).closest('form').submit();",
						'tooltip'  => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Content Type', 'gr-clickup' ),
							esc_html__( 'Select whether to create a task, update a task that already exists, or create a document in ClickUp.', 'gr-clickup' )
						),
					),
					array(
						'name'     => 'workspace_id',
						'label'    => esc_html__( 'Workspace', 'gr-clickup' ),
						'type'     => 'select',
						'required' => true,
						'choices'  => $workspace_choices,
						'class'    => 'medium',
						'onchange' => "jQuery(this).closest('form').submit();",
						'tooltip'  => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Workspace', 'gr-clickup' ),
							esc_html__( 'Select the ClickUp workspace where content will be created.', 'gr-clickup' )
						),
					),
					array(
						'name'       => 'space_id',
						'label'      => esc_html__( 'Space', 'gr-clickup' ),
						'type'       => 'select',
						'required'   => true,
						'choices'    => $space_choices,
						'class'      => 'medium',
						'dependency' => array(
							'field'  => 'workspace_id',
							'values' => array( '_notempty_' ),
						),
						'onchange'   => "jQuery(this).closest('form').submit();",
						'tooltip'    => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Space', 'gr-clickup' ),
							esc_html__( 'Select the ClickUp space where content will be created.', 'gr-clickup' )
						),
					),
					array(
						'name'       => 'list_id',
						'label'      => esc_html__( 'List', 'gr-clickup' ),
						'type'       => 'select',
						'required'   => true,
						'choices'    => $list_choices,
						'class'      => 'medium',
						'onchange'   => "jQuery(this).closest('form').submit();",
						'tooltip'    => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'List', 'gr-clickup' ),
							esc_html__( 'Select the ClickUp list where content will be created. For Update Task feeds, select the list the task lives in so its statuses and custom fields can be loaded.', 'gr-clickup' )
						),
						'dependency' => array(
							'field'  => 'content_type',
							'values' => array( 'task', 'task_update' ),
						),
					),
				),
			),
			array(
				'title'       => esc_html__( 'Content Details', 'gr-clickup' ),
				'description' => esc_html__( 'Configure the content details for your ClickUp item.', 'gr-clickup' ),
				'fields'      => array(
					array(
						'name'       => 'task_name',
						'type'       => 'text',
						'class'      => 'medium merge-tag-support mt-position-right',
						'label'      => esc_html__( 'Task Name', 'gr-clickup' ),
						'tooltip'    => sprintf(
							'<h6>%s</h6>%s',
							esc_html__( 'Task Name', 'gr-clickup' ),
							esc_html__( 'Enter a custom task name or use merge tags like {form_title} or {entry_date}.', 'gr-clickup' )
						),
						'dependency' => array(
							'field'  => 'content_type',
							'values' => array( 'task' ),
						),
					),
					array(
						'name'       => 'due_date',
						'type'       => 'text',
						'class'      => 'medium merge-tag-support mt-position-right',
						'label'      => esc_html__( 'Due Date', 'gr-clickup' ),
						'tooltip'    => sprintf(
							'<h6>%s</h6>%s',
							esc_html__( 'Due Date', 'gr-clickup' ),
							esc_html__( 'Enter a custom due date or use merge tags like {entry_date} or {date:Y-m-d}.', 'gr-clickup' )
						),
						'dependency' => array(
							'field'  => 'content_type',
							'values' => array( 'task' ),
						),
					),
					array(
						'name'       => 'doc_name',
						'type'       => 'text',
						'class'      => 'medium merge-tag-support mt-position-right',
						'label'      => esc_html__( 'Document Name', 'gr-clickup' ),
						'tooltip'    => sprintf(
							'<h6>%s</h6>%s',
							esc_html__( 'Document Name', 'gr-clickup' ),
							esc_html__( 'Enter a name for the document or use merge tags like {form_title} or {entry_date}.', 'gr-clickup' )
						),
						'dependency' => array(
							'field'  => 'content_type',
							'values' => array( 'doc' ),
						),
					),
					array(
						'name'    => 'content',
						'type'    => 'textarea',
						'class'   => 'medium merge-tag-support mt-position-right',
						'label'   => esc_html__( 'Content', 'gr-clickup' ),
						'tooltip' => sprintf(
							'<h6>%s</h6>%s',
							esc_html__( 'Content', 'gr-clickup' ),
							esc_html__( 'Enter the content for your task or document. You can use merge tags to include form field values. Example: {Name:1} submitted this form on {Date:2}. Use {all_fields} to include all form fields.', 'gr-clickup' )
						),
						'dependency' => array(
							'field'  => 'content_type',
							'values' => array( 'task', 'doc' ),
						),
					),
					array(
						'name'       => 'task_status',
						'label'      => esc_html__( 'Task Status', 'gr-clickup' ),
						'type'       => 'select',
						'class'      => 'medium',
						'choices'    => $status_choices,
						'tooltip'    => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Task Status', 'gr-clickup' ),
							esc_html__( 'For Create Task feeds, the status new tasks start in. For Update Task feeds, the status to move the task to; leave it unselected to keep the current status.', 'gr-clickup' )
						),
						'dependency' => array(
							'field'  => 'content_type',
							'values' => array( 'task', 'task_update' ),
						),
					),
					array(
						'name'       => 'assigned_user',
						'label'      => esc_html__( 'Assigned User', 'gr-clickup' ),
						'type'       => 'text',
						'class'      => 'medium',
						'tooltip'    => sprintf(
							'<h6>%s</h6>%s',
							esc_html__( 'Assigned User', 'gr-clickup' ),
							esc_html__( 'Enter the ClickUp username to assign the task to. Leave blank to create unassigned tasks.', 'gr-clickup' )
						),
						'dependency' => array(
							'field'  => 'content_type',
							'values' => array( 'task' ),
						),
					),
				),
			),
		);

		$fields[1]['fields'] = array_merge( $this->get_task_update_target_fields(), $fields[1]['fields'] );

		$custom_fields_section = $this->get_custom_fields_section( $list_id );
		if ( $custom_fields_section ) {
			$fields[] = $custom_fields_section;
		}

		$attachments_section = $this->get_attachments_section();
		if ( $attachments_section ) {
			$fields[] = $attachments_section;
		}

		$matching_section = $this->get_matching_section( $list_id, $status_choices );
		if ( $matching_section ) {
			$fields[] = $matching_section;
		}

		$fields[] = array(
			'title'       => esc_html__( 'Feed Conditions', 'gr-clickup' ),
			'description' => esc_html__( 'Configure when this feed should be processed.', 'gr-clickup' ),
			'fields'      => array(
				array(
					'name'           => 'condition',
					'label'          => esc_html__( 'Conditional Logic', 'gr-clickup' ),
					'type'           => 'feed_condition',
					'checkbox_label' => esc_html__( 'Enable Conditional Logic', 'gr-clickup' ),
					'instructions'   => esc_html__( 'Process this feed if', 'gr-clickup' ),
					'tooltip'        => sprintf(
						'<strong>%s</strong>%s',
						esc_html__( 'Conditional Logic', 'gr-clickup' ),
						esc_html__( 'When conditional logic is enabled, form submissions will only be sent to ClickUp when the specified conditions are met. When disabled, all form submissions will be sent.', 'gr-clickup' )
					),
				),
			),
		);

		return $fields;
	}

	/**
	 * @param array $feed  Feed.
	 * @param array $entry Entry.
	 * @param array $form  Form.
	 * @return array|WP_Error
	 */
	public function process_feed( $feed, $entry, $form ) {
		$this->log_debug( __METHOD__ . '(): Processing feed for entry #' . $entry['id'] );

		$content_type = isset( $feed['meta']['content_type'] ) ? $feed['meta']['content_type'] : '';
		if ( empty( $content_type ) ) {
			$msg = esc_html__( 'Content type is not configured.', 'gr-clickup' );
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_config', $msg );
		}

		if ( 'task_update' === $content_type ) {
			return $this->process_task_update_feed( $feed, $entry, $form );
		}

		$content = isset( $feed['meta']['content'] ) ? $feed['meta']['content'] : '';
		if ( empty( $content ) ) {
			$msg = esc_html__( 'Content is required but not provided.', 'gr-clickup' );
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_config', $msg );
		}

		$content = GFCommon::replace_variables( $content, $form, $entry, false, false, false, 'text' );
		$content = $this->to_plain_text( $content );

		if ( 'task' === $content_type ) {
			return $this->process_task_feed( $feed, $entry, $form, $content );
		}

		return $this->process_document_feed( $feed, $entry, $form, $content );
	}

	/**
	 * @param array  $feed    Feed.
	 * @param array  $entry   Entry.
	 * @param array  $form    Form.
	 * @param string $content Body.
	 * @return array|WP_Error
	 */
	private function process_task_feed( $feed, $entry, $form, $content ) {
		$list_id = isset( $feed['meta']['list_id'] ) ? $feed['meta']['list_id'] : '';
		if ( empty( $list_id ) ) {
			$msg = esc_html__( 'List ID is required but not provided.', 'gr-clickup' );
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_config', $msg );
		}

		$task_name = isset( $feed['meta']['task_name'] ) ? $feed['meta']['task_name'] : '';
		if ( empty( $task_name ) ) {
			$msg = esc_html__( 'Task name is required but not provided.', 'gr-clickup' );
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_config', $msg );
		}

		if ( strpos( $task_name, '{' ) !== false ) {
			$task_name = GFCommon::replace_variables( $task_name, $form, $entry, false, false, false, 'text' );
		}
		$task_name = $this->to_plain_text( $task_name, true );

		$due_date = isset( $feed['meta']['due_date'] ) ? $feed['meta']['due_date'] : '';
		if ( ! empty( $due_date ) ) {
			if ( strpos( $due_date, '{' ) !== false ) {
				$due_date = GFCommon::replace_variables( $due_date, $form, $entry, false, false, false, 'text' );
			}
			$due_date = sanitize_text_field( $due_date );
		}

		$task_status = isset( $feed['meta']['task_status'] ) ? sanitize_text_field( $feed['meta']['task_status'] ) : '';

		$assigned_user = isset( $feed['meta']['assigned_user'] ) ? $feed['meta']['assigned_user'] : '';
		$assignees     = array();

		if ( ! empty( $assigned_user ) ) {
			$workspace_id = isset( $feed['meta']['workspace_id'] ) ? $feed['meta']['workspace_id'] : '';
			if ( ! empty( $workspace_id ) ) {
				$response = $this->api->request( "team/{$workspace_id}" );
				if ( ! is_wp_error( $response ) && isset( $response['team']['members'] ) ) {
					foreach ( $response['team']['members'] as $member ) {
						$u = isset( $member['user'] ) ? $member['user'] : array();
						if ( ( isset( $u['username'] ) && $u['username'] === $assigned_user )
							|| ( isset( $u['email'] ) && $u['email'] === $assigned_user ) ) {
							$assignees[] = $member['user']['id'];
							break;
						}
					}
				}
			}
		}

		$task_data = array(
			'name'        => $task_name,
			'description' => $content,
			'status'      => $task_status,
			'assignees'   => $assignees,
		);

		// Don't create a second task when this feed runs again for the same entry (e.g. a restarted workflow step).
		$existing_task_id = gform_get_meta( $entry['id'], 'gr_clickup_task_id_' . $feed['id'] );
		/**
		 * Allow a Create Task feed to create another task for an entry it already created one for.
		 *
		 * @since 1.0.0-beta-5
		 * @param bool  $allow Whether to create a duplicate. Default false.
		 * @param array $feed  Feed.
		 * @param array $entry Entry.
		 * @param array $form  Form.
		 */
		if ( ! empty( $existing_task_id ) && ! apply_filters( 'gr_clickup_allow_duplicate_task', false, $feed, $entry, $form ) ) {
			$this->log_debug( __METHOD__ . "(): Entry #{$entry['id']} already has task {$existing_task_id} from feed #{$feed['id']}; not creating another." );
			$this->add_note(
				$entry['id'],
				sprintf(
					/* translators: %s: ClickUp task ID */
					esc_html__( 'ClickUp task %s was already created from this entry by this feed, so a new one was not created.', 'gr-clickup' ),
					$existing_task_id
				)
			);
			$entry['gr_clickup_task_id'] = gform_get_meta( $entry['id'], 'gr_clickup_task_id' );
			return $entry;
		}

		$custom = $this->prepare_feed_custom_fields( $feed, $entry, $form, $list_id );

		$existing = $this->find_matching_task( $feed, $list_id, $custom );
		if ( $existing ) {
			return $this->merge_into_existing_task( $existing, $feed, $entry, $form, $custom, $content );
		}

		if ( ! empty( $due_date ) ) {
			$timestamp = $this->due_date_to_timestamp( $due_date );
			if ( false === $timestamp ) {
				// A merge tag can produce text that isn't a date; create the task without one and say so on the entry.
				$this->log_error( __METHOD__ . "(): Due date '{$due_date}' could not be read; creating the task without one." );
				$this->add_note(
					$entry['id'],
					sprintf(
						/* translators: %s: the due date value after merge tags were replaced */
						esc_html__( 'ClickUp: the due date "%s" could not be read as a date, so the task was created without one.', 'gr-clickup' ),
						esc_html( $due_date )
					),
					'warning'
				);
			} else {
				$task_data['due_date']      = $timestamp * 1000;
				$task_data['due_date_time'] = $this->due_date_has_time( $due_date );
			}
		}

		if ( ! empty( $custom['values'] ) ) {
			$task_data['custom_fields'] = array();
			foreach ( $custom['values'] as $field_id => $prepared ) {
				unset( $prepared['name'], $prepared['type'] );
				$task_data['custom_fields'][] = array_merge( array( 'id' => $field_id ), $prepared );
			}
		}

		$this->log_debug( __METHOD__ . '(): Creating task with payload: ' . print_r( $task_data, true ) );

		$response       = $this->api->create_task( $task_data, $list_id );
		$set_one_by_one = false;

		// One bad custom field value rejects the whole request. Create the task anyway, then set the fields one at a time.
		if ( is_wp_error( $response ) && ! empty( $task_data['custom_fields'] ) && 'invalid_token' !== $response->get_error_code() ) {
			$this->log_debug( __METHOD__ . '(): Create with custom fields failed (' . $response->get_error_message() . '); retrying without them.' );
			unset( $task_data['custom_fields'] );
			$response       = $this->api->create_task( $task_data, $list_id );
			$set_one_by_one = true;
		}

		if ( is_wp_error( $response ) ) {
			$reason = $response->get_error_message();
			$msg    = sprintf(
				/* translators: %s: API error message */
				esc_html__( 'Failed to create ClickUp task: %s', 'gr-clickup' ),
				$reason
			);
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_api', $msg );
		}

		$list_url = sprintf(
			'https://app.clickup.com/t/%s',
			isset( $response['id'] ) ? $response['id'] : 'unknown'
		);

		if ( ! empty( $response['id'] ) ) {
			$task_id  = sanitize_text_field( $response['id'] );
			$task_url = ! empty( $response['url'] ) ? esc_url_raw( $response['url'] ) : $list_url;

			gform_update_meta( $entry['id'], 'gr_clickup_task_id', $task_id, $form['id'] );
			gform_update_meta( $entry['id'], 'gr_clickup_task_url', $task_url, $form['id'] );
			gform_update_meta( $entry['id'], 'gr_clickup_task_id_' . $feed['id'], $task_id, $form['id'] );

			$entry['gr_clickup_task_id']  = $task_id;
			$entry['gr_clickup_task_url'] = $task_url;

			if ( $set_one_by_one ) {
				$custom['errors'] = array_merge( $custom['errors'], $this->set_task_custom_fields( $task_id, $custom['values'] ) );
			}

			$this->attach_feed_files( $task_id, $feed, $entry, $form );
		}

		if ( ! empty( $custom['errors'] ) ) {
			$this->add_custom_field_errors_note( $custom['errors'], $feed, $entry, $form );
		}

		GFAPI::add_note(
			$entry['id'],
			0,
			sprintf( 'ClickUp (%s ID: %d)', $feed['meta']['feed_name'], $feed['id'] ),
			sprintf(
				/* translators: %s: task URL */
				esc_html__( 'Task created successfully in ClickUp. Task URL: %s', 'gr-clickup' ),
				esc_html( $list_url )
			),
			'success'
		);

		return $entry;
	}

	/**
	 * @param array  $feed    Feed.
	 * @param array  $entry   Entry.
	 * @param array  $form    Form.
	 * @param string $content Body.
	 * @return array|WP_Error
	 */
	private function process_document_feed( $feed, $entry, $form, $content ) {
		$doc_name = isset( $feed['meta']['doc_name'] ) ? $feed['meta']['doc_name'] : '';
		if ( empty( $doc_name ) ) {
			$msg = esc_html__( 'Document name is required but not provided.', 'gr-clickup' );
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_config', $msg );
		}

		if ( strpos( $doc_name, '{' ) !== false ) {
			$doc_name = GFCommon::replace_variables( $doc_name, $form, $entry, false, false, false, 'text' );
		}
		$doc_name = $this->to_plain_text( $doc_name, true );

		$space_id = isset( $feed['meta']['space_id'] ) ? $feed['meta']['space_id'] : '';
		if ( empty( $space_id ) ) {
			$msg = esc_html__( 'Space ID is required but not provided.', 'gr-clickup' );
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_config', $msg );
		}

		$workspace_id = isset( $feed['meta']['workspace_id'] ) ? $feed['meta']['workspace_id'] : '';
		if ( empty( $workspace_id ) ) {
			$msg = esc_html__( 'Workspace ID is required but not provided.', 'gr-clickup' );
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_config', $msg );
		}

		$document_data = array(
			'name'        => $doc_name,
			'create_page' => false,
			'parent'      => array(
				'type' => 4,
				'id'   => (string) $space_id,
			),
		);

		$this->log_debug( __METHOD__ . '(): Creating document with payload: ' . print_r( $document_data, true ) );

		$response = $this->api->create_document( $document_data, $workspace_id, $space_id );

		if ( is_wp_error( $response ) ) {
			$reason = $response->get_error_message();
			$msg    = sprintf(
				esc_html__( 'Failed to create ClickUp document: %s', 'gr-clickup' ),
				$reason
			);
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_api', $msg );
		}

		$doc_id = isset( $response['id'] ) ? $response['id'] : null;
		if ( empty( $doc_id ) ) {
			$msg = esc_html__( 'Document ID not found in API response.', 'gr-clickup' );
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_api', $msg );
		}

		$page_data = array(
			'name'    => $doc_name,
			'content' => $content,
		);

		$page_response = $this->api->create_document_page( $page_data, $workspace_id, $doc_id );
		if ( is_wp_error( $page_response ) ) {
			$msg = sprintf(
				/* translators: %s: API error message */
				esc_html__( 'The ClickUp document was created, but its content could not be added: %s', 'gr-clickup' ),
				$page_response->get_error_message()
			);
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
		} else {
			$this->log_debug( __METHOD__ . '(): Page created successfully with content' );
		}

		// Docs open at /{workspace}/v/dc/{doc}; the /docs/{doc} form shows "This Doc is unavailable".
		$doc_url = sprintf( 'https://app.clickup.com/%s/v/dc/%s', rawurlencode( (string) $workspace_id ), rawurlencode( (string) $doc_id ) );

		GFAPI::add_note(
			$entry['id'],
			0,
			sprintf( 'ClickUp (%s ID: %d)', $feed['meta']['feed_name'], $feed['id'] ),
			sprintf(
				esc_html__( 'Document created successfully in ClickUp. Document URL: %s', 'gr-clickup' ),
				esc_html( $doc_url )
			),
			'success'
		);

		return $entry;
	}

	/**
	 * Settings that choose which task an Update Task feed changes.
	 *
	 * @since 1.0.0-beta-5
	 * @return array
	 */
	private function get_task_update_target_fields() {
		return array(
			array(
				'name'          => 'task_source',
				'label'         => esc_html__( 'Task to Update', 'gr-clickup' ),
				'type'          => 'select',
				'class'         => 'medium',
				'default_value' => 'entry',
				'choices'       => array(
					array(
						'label' => esc_html__( 'The task created from this entry', 'gr-clickup' ),
						'value' => 'entry',
					),
					array(
						'label' => esc_html__( 'The task created from a related entry', 'gr-clickup' ),
						'value' => 'related',
					),
					array(
						'label' => esc_html__( 'A task ID from a field or merge tag', 'gr-clickup' ),
						'value' => 'custom',
					),
				),
				'tooltip'       => sprintf(
					'<h6>%s</h6>%s',
					esc_html__( 'Task to Update', 'gr-clickup' ),
					esc_html__( 'By default the feed updates the task a Create Task feed made for this same entry. Choose a related entry when the task was created from another form\'s entry whose ID is stored on this one (for example a parent application). Or update any task by its ID.', 'gr-clickup' )
				),
				'dependency'    => array(
					'field'  => 'content_type',
					'values' => array( 'task_update' ),
				),
			),
			array(
				'name'       => 'task_id_value',
				'label'      => esc_html__( 'Task ID', 'gr-clickup' ),
				'type'       => 'text',
				'class'      => 'medium merge-tag-support mt-position-right',
				'tooltip'    => sprintf(
					'<h6>%s</h6>%s',
					esc_html__( 'Task ID', 'gr-clickup' ),
					esc_html__( 'Enter a ClickUp task ID or task URL, or a merge tag for a field that holds one.', 'gr-clickup' )
				),
				'dependency' => array(
					'live'   => true,
					'fields' => array(
						array(
							'field'  => 'content_type',
							'values' => array( 'task_update' ),
						),
						array(
							'field'  => 'task_source',
							'values' => array( 'custom' ),
						),
					),
				),
			),
			array(
				'name'       => 'related_entry_id',
				'label'      => esc_html__( 'Related Entry ID', 'gr-clickup' ),
				'type'       => 'text',
				'class'      => 'medium merge-tag-support mt-position-right',
				'tooltip'    => sprintf(
					'<h6>%s</h6>%s',
					esc_html__( 'Related Entry ID', 'gr-clickup' ),
					esc_html__( 'A merge tag for the field that holds the other entry\'s ID. The feed updates the ClickUp task that was created from that entry.', 'gr-clickup' )
				),
				'dependency' => array(
					'live'   => true,
					'fields' => array(
						array(
							'field'  => 'content_type',
							'values' => array( 'task_update' ),
						),
						array(
							'field'  => 'task_source',
							'values' => array( 'related' ),
						),
					),
				),
			),
		);
	}

	/**
	 * Feed settings section: add to an existing task instead of creating a duplicate.
	 *
	 * @since 1.0.0-beta-6
	 * @param string $list_id        Selected list ID.
	 * @param array  $status_choices Status choices for the list.
	 * @return array|null
	 */
	private function get_matching_section( $list_id, $status_choices ) {
		if ( empty( $list_id ) ) {
			return null;
		}

		$definitions = $this->api->get_list_custom_fields( $list_id );
		$choices     = array(
			array(
				'label' => esc_html__( 'Always create a new task', 'gr-clickup' ),
				'value' => '',
			),
		);

		if ( is_array( $definitions ) ) {
			foreach ( $definitions as $definition ) {
				if ( empty( $definition['id'] ) || ! in_array( rgar( $definition, 'type' ), array( 'email', 'short_text', 'phone', 'url', 'number' ), true ) ) {
					continue;
				}
				$choices[] = array(
					'label' => sprintf(
						/* translators: %s: custom field name */
						esc_html__( 'Match on %s', 'gr-clickup' ),
						$definition['name']
					),
					'value' => $definition['id'],
				);
			}
		}

		if ( count( $choices ) < 2 ) {
			return null;
		}

		$status = is_array( $status_choices ) ? $status_choices : array();
		if ( ! empty( $status ) && '' === (string) rgar( $status[0], 'value' ) ) {
			$status[0]['label'] = esc_html__( 'Leave the status as it is', 'gr-clickup' );
		}

		return array(
			'title'       => esc_html__( 'Existing Tasks', 'gr-clickup' ),
			'description' => esc_html__( 'Keep one task per person or record. When a task in this list already has the same value, the submission is added to it as a comment, empty custom fields are filled in, and label fields gain the new options. Values already on the task are not overwritten.', 'gr-clickup' ),
			'dependency'  => array(
				'field'  => 'content_type',
				'values' => array( 'task' ),
			),
			'fields'      => array(
				array(
					'name'    => 'match_field',
					'label'   => esc_html__( 'If a Task Already Exists', 'gr-clickup' ),
					'type'    => 'select',
					'class'   => 'medium',
					'choices' => $choices,
					'tooltip' => sprintf(
						'<h6>%s</h6>%s',
						esc_html__( 'If a Task Already Exists', 'gr-clickup' ),
						esc_html__( 'Choose the custom field that identifies a record, such as Email. That field must also be mapped in Custom Fields above.', 'gr-clickup' )
					),
				),
				array(
					'name'       => 'match_status',
					'label'      => esc_html__( 'Status When Matched', 'gr-clickup' ),
					'type'       => 'select',
					'class'      => 'medium',
					'choices'    => $status,
					'tooltip'    => sprintf(
						'<h6>%s</h6>%s',
						esc_html__( 'Status When Matched', 'gr-clickup' ),
						esc_html__( 'Optionally move the existing task to a status when a new submission is added to it.', 'gr-clickup' )
					),
					'dependency' => array(
						'live'   => true,
						'fields' => array(
							array(
								'field'  => 'content_type',
								'values' => array( 'task' ),
							),
							array(
								'field'  => 'match_field',
								'values' => array( '_notempty_' ),
							),
						),
					),
				),
			),
		);
	}

	/**
	 * Look for a task in the list that already holds this submission's match value.
	 *
	 * @since 1.0.0-beta-6
	 * @param array  $feed    Feed.
	 * @param string $list_id List ID.
	 * @param array  $custom  Prepared custom fields from prepare_feed_custom_fields().
	 * @return array|null The matching task, or null.
	 */
	private function find_matching_task( $feed, $list_id, $custom ) {
		$match_field = isset( $feed['meta']['match_field'] ) ? (string) $feed['meta']['match_field'] : '';
		if ( '' === $match_field || empty( $custom['values'][ $match_field ] ) ) {
			return null;
		}

		$prepared = $custom['values'][ $match_field ];
		$needle   = $this->normalize_match_value( $prepared['value'], rgar( $prepared, 'type' ) );
		if ( '' === $needle ) {
			return null;
		}

		$tasks = $this->api->find_tasks_by_custom_field( $list_id, $match_field, $prepared['value'] );
		if ( is_wp_error( $tasks ) ) {
			$this->log_error( __METHOD__ . '(): Could not search for an existing task - ' . $tasks->get_error_message() );
			return null;
		}

		$matches = array();
		foreach ( $tasks as $task ) {
			foreach ( (array) rgar( $task, 'custom_fields' ) as $field ) {
				if ( rgar( $field, 'id' ) === $match_field && isset( $field['value'] ) && $this->normalize_match_value( $field['value'], rgar( $prepared, 'type' ) ) === $needle ) {
					$matches[] = $task;
				}
			}
		}

		if ( empty( $matches ) ) {
			return null;
		}

		// Oldest task wins, so repeat submissions always land on the original record.
		usort(
			$matches,
			function ( $a, $b ) {
				return (float) rgar( $a, 'date_created' ) <=> (float) rgar( $b, 'date_created' );
			}
		);

		return $matches[0];
	}

	/**
	 * Normalize a value for matching: case and spacing for text, digits for phone numbers.
	 *
	 * @since 1.0.0-beta-6
	 * @param mixed  $value Value.
	 * @param string $type  ClickUp custom field type.
	 * @return string
	 */
	private function normalize_match_value( $value, $type ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( (string) $value );

		return 'phone' === $type ? preg_replace( '/\D+/', '', $value ) : strtolower( $value );
	}

	/**
	 * Add a submission to a task that already exists instead of creating another.
	 *
	 * @since 1.0.0-beta-6
	 * @param array  $task    Existing task from ClickUp.
	 * @param array  $feed    Feed.
	 * @param array  $entry   Entry.
	 * @param array  $form    Form.
	 * @param array  $custom  Prepared custom fields.
	 * @param string $content Processed feed content.
	 * @return array Entry.
	 */
	private function merge_into_existing_task( $task, $feed, $entry, $form, $custom, $content ) {
		$task_id  = sanitize_text_field( $task['id'] );
		$task_url = ! empty( $task['url'] ) ? esc_url_raw( $task['url'] ) : 'https://app.clickup.com/t/' . $task_id;

		$current = array();
		foreach ( (array) rgar( $task, 'custom_fields' ) as $field ) {
			if ( isset( $field['id'] ) && array_key_exists( 'value', $field ) ) {
				$current[ $field['id'] ] = $field['value'];
			}
		}

		// Fill empty fields, grow label fields, leave everything else alone.
		$to_set = array();
		foreach ( $custom['values'] as $field_id => $prepared ) {
			$existing = isset( $current[ $field_id ] ) ? $current[ $field_id ] : null;
			$is_empty = null === $existing || '' === $existing || array() === $existing;

			if ( 'labels' === rgar( $prepared, 'type' ) ) {
				$have   = is_array( $existing ) ? array_map( 'strval', $existing ) : array();
				$merged = array_values( array_unique( array_merge( $have, array_map( 'strval', (array) $prepared['value'] ) ) ) );
				if ( count( $merged ) > count( $have ) ) {
					$prepared['value']   = $merged;
					$to_set[ $field_id ] = $prepared;
				}
			} elseif ( $is_empty ) {
				$to_set[ $field_id ] = $prepared;
			}
		}

		$errors = array_merge( $custom['errors'], $this->set_task_custom_fields( $task_id, $to_set ) );

		$comment = sprintf(
			/* translators: %s: form title */
			__( 'New submission: %s', 'gr-clickup' ),
			wp_strip_all_tags( (string) rgar( $form, 'title' ) )
		) . "\n\n" . $content;

		$commented = $this->api->add_task_comment( $task_id, $comment );
		if ( is_wp_error( $commented ) ) {
			$errors[] = sprintf( 'comment: %s', $commented->get_error_message() );
		}

		$status = isset( $feed['meta']['match_status'] ) ? sanitize_text_field( $feed['meta']['match_status'] ) : '';
		if ( '' !== $status ) {
			$updated = $this->api->update_task( $task_id, array( 'status' => $status ) );
			if ( is_wp_error( $updated ) ) {
				$errors[] = sprintf( 'status: %s', $updated->get_error_message() );
			}
		}

		gform_update_meta( $entry['id'], 'gr_clickup_task_id', $task_id, $form['id'] );
		gform_update_meta( $entry['id'], 'gr_clickup_task_url', $task_url, $form['id'] );
		gform_update_meta( $entry['id'], 'gr_clickup_task_id_' . $feed['id'], $task_id, $form['id'] );
		$entry['gr_clickup_task_id']  = $task_id;
		$entry['gr_clickup_task_url'] = $task_url;

		$this->attach_feed_files( $task_id, $feed, $entry, $form );

		if ( ! empty( $errors ) ) {
			$this->add_custom_field_errors_note( $errors, $feed, $entry, $form );
		}

		GFAPI::add_note(
			$entry['id'],
			0,
			sprintf( 'ClickUp (%s ID: %d)', $feed['meta']['feed_name'], $feed['id'] ),
			sprintf(
				/* translators: %s: task URL */
				esc_html__( 'Added to the existing ClickUp task instead of creating a new one. Task URL: %s', 'gr-clickup' ),
				$task_url
			),
			'success'
		);

		return $entry;
	}

	/**
	 * Feed settings section for sending files to the task.
	 *
	 * @since 1.0.0-beta-6
	 * @return array|null Section, or null when the form has nothing that can be attached.
	 */
	private function get_attachments_section() {
		$form    = $this->get_current_form();
		$choices = array();

		if ( is_array( $form ) && ! empty( $form['fields'] ) ) {
			foreach ( $form['fields'] as $field ) {
				if ( 'fileupload' !== $field->get_input_type() ) {
					continue;
				}
				$choices[] = array(
					'name'  => 'attach_field_' . $field->id,
					'label' => sprintf(
						/* translators: %s: field label */
						esc_html__( 'Files uploaded to "%s"', 'gr-clickup' ),
						GFCommon::get_label( $field )
					),
				);
			}
		}

		if ( function_exists( 'gravity_flow_pdf' ) ) {
			$choices[] = array(
				'name'  => 'attach_flow_pdf',
				'label' => esc_html__( 'The PDF Gravity Flow generated for this entry', 'gr-clickup' ),
			);
		}

		if ( empty( $choices ) ) {
			return null;
		}

		return array(
			'title'       => esc_html__( 'Attachments', 'gr-clickup' ),
			'description' => esc_html__( 'Files to add to the ClickUp task. A file is only sent once per task, even if the feed runs again.', 'gr-clickup' ),
			'dependency'  => array(
				'field'  => 'content_type',
				'values' => array( 'task', 'task_update' ),
			),
			'fields'      => array(
				array(
					'name'    => 'attachments',
					'label'   => esc_html__( 'Attach', 'gr-clickup' ),
					'type'    => 'checkbox',
					'choices' => $choices,
				),
				array(
					'name'    => 'attachment_name',
					'label'   => esc_html__( 'File Name', 'gr-clickup' ),
					'type'    => 'text',
					'class'   => 'medium merge-tag-support mt-position-right',
					'tooltip' => sprintf(
						'<h6>%s</h6>%s',
						esc_html__( 'File Name', 'gr-clickup' ),
						esc_html__( 'Optional. Name the files in ClickUp, without the extension. Merge tags are supported, e.g. APP-{entry_id}. When the feed sends more than one file, a number is added to each one after the first. Leave empty to keep the original names.', 'gr-clickup' )
					),
				),
			),
		);
	}

	/**
	 * Local files a feed should attach to the task.
	 *
	 * @since 1.0.0-beta-6
	 * @param array $feed  Feed.
	 * @param array $entry Entry.
	 * @param array $form  Form.
	 * @return array[] Each item has 'path' and 'name'.
	 */
	private function get_feed_attachments( $feed, $entry, $form ) {
		$files = array();
		$meta  = isset( $feed['meta'] ) && is_array( $feed['meta'] ) ? $feed['meta'] : array();

		foreach ( $meta as $key => $enabled ) {
			if ( empty( $enabled ) || 0 !== strpos( (string) $key, 'attach_field_' ) ) {
				continue;
			}
			$field_id = substr( $key, strlen( 'attach_field_' ) );
			$value    = isset( $entry[ $field_id ] ) ? $entry[ $field_id ] : '';
			if ( '' === (string) $value ) {
				continue;
			}
			// Multi-file fields store a JSON array of URLs; single-file fields store one URL.
			$urls = json_decode( $value, true );
			$urls = is_array( $urls ) ? $urls : array( $value );
			foreach ( $urls as $url ) {
				$path = $this->upload_url_to_path( (string) $url, $entry );
				if ( '' !== $path ) {
					$files[] = array(
						'path' => $path,
						'name' => basename( $path ),
					);
				}
			}
		}

		if ( ! empty( $meta['attach_flow_pdf'] ) && function_exists( 'gravity_flow_pdf' ) ) {
			$path = (string) gravity_flow_pdf()->get_file_path( $entry['id'], $form['id'] );
			if ( '' !== $path && is_file( $path ) ) {
				$files[] = array(
					'path' => $path,
					'name' => sanitize_file_name( remove_accents( wp_strip_all_tags( $form['title'] ) ) ) . '.pdf',
				);
			} else {
				$this->log_debug( __METHOD__ . "(): No Gravity Flow PDF found for entry #{$entry['id']}." );
			}
		}

		/**
		 * Filter the files a feed attaches to its ClickUp task.
		 *
		 * @since 1.0.0-beta-6
		 * @param array[] $files Each item: array( 'path' => absolute path, 'name' => attachment name ).
		 * @param array   $feed  Feed.
		 * @param array   $entry Entry.
		 * @param array   $form  Form.
		 */
		// Optional custom name: "<name>.<ext>", then "<name>-2.<ext>" and so on.
		$custom_name = isset( $meta['attachment_name'] ) ? trim( (string) $meta['attachment_name'] ) : '';
		if ( '' !== $custom_name ) {
			$custom_name = GFCommon::replace_variables( $custom_name, $form, $entry, false, false, false, 'text' );
			$custom_name = sanitize_file_name( remove_accents( wp_strip_all_tags( html_entity_decode( $custom_name, ENT_QUOTES, 'UTF-8' ) ) ) );
		}
		if ( '' !== $custom_name ) {
			foreach ( $files as $index => $file ) {
				$extension               = strtolower( (string) pathinfo( $file['path'], PATHINFO_EXTENSION ) );
				$files[ $index ]['name'] = $custom_name . ( $index > 0 ? '-' . ( $index + 1 ) : '' ) . ( '' !== $extension ? '.' . $extension : '' );
			}
		}

		$files = apply_filters( 'gr_clickup_task_attachments', $files, $feed, $entry, $form );

		return is_array( $files ) ? $files : array();
	}

	/**
	 * Convert a Gravity Forms upload URL to its path on disk.
	 *
	 * @since 1.0.0-beta-6
	 * @param string $url   File URL stored on the entry.
	 * @param array  $entry Entry.
	 * @return string Path, or an empty string when the file is not on this server.
	 */
	private function upload_url_to_path( $url, $entry ) {
		$path = '';
		if ( method_exists( 'GFFormsModel', 'get_physical_file_path' ) ) {
			$path = (string) GFFormsModel::get_physical_file_path( $url, rgar( $entry, 'id' ) );
		}
		if ( '' === $path || ! is_file( $path ) ) {
			$uploads = wp_upload_dir();
			$path    = str_replace( $uploads['baseurl'], $uploads['basedir'], $url );
		}

		return is_file( $path ) ? $path : '';
	}

	/**
	 * Send a feed's files to a task, skipping any already sent to it.
	 *
	 * @since 1.0.0-beta-6
	 * @param string $task_id Task ID.
	 * @param array  $feed    Feed.
	 * @param array  $entry   Entry.
	 * @param array  $form    Form.
	 * @return array {
	 *     @type int      $attached Number of files sent.
	 *     @type string[] $errors   Problems.
	 * }
	 */
	private function attach_feed_files( $task_id, $feed, $entry, $form ) {
		$result = array(
			'attached' => 0,
			'errors'   => array(),
		);

		foreach ( $this->get_feed_attachments( $feed, $entry, $form ) as $file ) {
			$path = isset( $file['path'] ) ? (string) $file['path'] : '';
			$name = isset( $file['name'] ) && '' !== $file['name'] ? (string) $file['name'] : basename( $path );
			if ( '' === $path ) {
				continue;
			}

			// The file's modified time is part of the key so a regenerated PDF is sent again.
			$sent_key = 'gr_clickup_attached_' . md5( $task_id . '|' . $path . '|' . (string) @filemtime( $path ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( gform_get_meta( $entry['id'], $sent_key ) ) {
				continue;
			}

			$response = $this->api->attach_file( $task_id, $path, $name );
			if ( is_wp_error( $response ) ) {
				$result['errors'][] = sprintf( '%s: %s', $name, $response->get_error_message() );
				continue;
			}

			gform_update_meta( $entry['id'], $sent_key, time(), $form['id'] );
			++$result['attached'];
		}

		if ( ! empty( $result['errors'] ) ) {
			$msg = sprintf(
				/* translators: %s: list of file problems */
				esc_html__( 'Some files were not attached to the ClickUp task: %s', 'gr-clickup' ),
				implode( '; ', $result['errors'] )
			);
			$this->log_error( __METHOD__ . "(): Feed #{$feed['id']}, entry #{$entry['id']}: " . $msg );
			$this->add_note( $entry['id'], $msg, 'error' );
		}

		return $result;
	}

	/**
	 * Feed settings section that maps values to the list's ClickUp custom fields.
	 *
	 * @since 1.0.0-beta-5
	 * @param string $list_id Selected list ID.
	 * @return array|null Section, or null when no list is selected yet.
	 */
	private function get_custom_fields_section( $list_id ) {
		if ( empty( $list_id ) ) {
			return null;
		}

		$dependency = array(
			'field'  => 'content_type',
			'values' => array( 'task', 'task_update' ),
		);

		// Always read fresh here so a field just added in ClickUp shows up on reload.
		$custom_fields = $this->api->get_list_custom_fields( $list_id, false );
		$choices       = array();

		if ( is_array( $custom_fields ) ) {
			foreach ( $custom_fields as $custom_field ) {
				if ( ! GR_ClickUp_Field_Values::is_supported( $custom_field ) ) {
					continue;
				}
				$choices[] = array(
					'label' => sprintf( '%s (%s)', $custom_field['name'], str_replace( '_', ' ', $custom_field['type'] ) ),
					'value' => $custom_field['id'],
				);
			}
		}

		$section = array(
			'title'       => esc_html__( 'Custom Fields', 'gr-clickup' ),
			'description' => esc_html__( 'Send values to the custom fields on this list. Pick a form field, or choose a custom value to type fixed text or merge tags. Dropdown and label fields are matched by option name. Rows with an empty value are skipped.', 'gr-clickup' ),
			'dependency'  => $dependency,
			'fields'      => array(),
		);

		if ( empty( $choices ) ) {
			$section['fields'][] = array(
				'name' => 'custom_fields_none',
				'type' => 'html',
				'html' => is_wp_error( $custom_fields )
					? esc_html__( 'The custom fields for this list could not be loaded from ClickUp. Reload the page to try again.', 'gr-clickup' )
					: esc_html__( 'This list has no custom fields that can be mapped yet. Add them in ClickUp, then reload this page.', 'gr-clickup' ),
			);
			return $section;
		}

		$section['fields'][] = array(
			'name'        => 'custom_fields',
			'label'       => esc_html__( 'Custom Field Mapping', 'gr-clickup' ),
			'type'        => 'generic_map',
			'merge_tags'  => true,
			'key_field'   => array(
				'title'        => esc_html__( 'ClickUp Custom Field', 'gr-clickup' ),
				'choices'      => $choices,
				'allow_custom' => false,
			),
			'value_field' => array(
				'title'        => esc_html__( 'Value', 'gr-clickup' ),
				'allow_custom' => true,
			),
			'tooltip'     => sprintf(
				'<h6>%s</h6>%s',
				esc_html__( 'Custom Field Mapping', 'gr-clickup' ),
				esc_html__( 'Each row sets one ClickUp custom field. On Update Task feeds only the fields listed here are changed; everything else on the task is left alone.', 'gr-clickup' )
			),
		);

		return $section;
	}

	/**
	 * Resolve a feed's custom field mapping into values ready for the ClickUp API.
	 *
	 * @since 1.0.0-beta-5
	 * @param array  $feed    Feed.
	 * @param array  $entry   Entry.
	 * @param array  $form    Form.
	 * @param string $list_id List ID the custom fields belong to.
	 * @return array {
	 *     @type array    $values Prepared values keyed by ClickUp custom field ID.
	 *     @type string[] $errors Human-readable problems for values that could not be used.
	 * }
	 */
	private function prepare_feed_custom_fields( $feed, $entry, $form, $list_id ) {
		$result = array(
			'values' => array(),
			'errors' => array(),
		);

		$rows = isset( $feed['meta']['custom_fields'] ) ? $feed['meta']['custom_fields'] : array();
		if ( empty( $rows ) || ! is_array( $rows ) ) {
			return $result;
		}

		$definitions = $this->api->get_list_custom_fields( $list_id );
		if ( is_wp_error( $definitions ) ) {
			$result['errors'][] = sprintf(
				/* translators: %s: API error message */
				esc_html__( 'Could not load the list\'s custom fields: %s', 'gr-clickup' ),
				$definitions->get_error_message()
			);
			return $result;
		}

		$by_id = array();
		foreach ( $definitions as $definition ) {
			if ( isset( $definition['id'] ) ) {
				$by_id[ $definition['id'] ] = $definition;
			}
		}

		foreach ( $rows as $row ) {
			$field_id = isset( $row['key'] ) ? $row['key'] : '';
			if ( 'gf_custom' === $field_id ) {
				$field_id = isset( $row['custom_key'] ) ? $row['custom_key'] : '';
			}
			$source = isset( $row['value'] ) ? $row['value'] : '';

			if ( '' === (string) $field_id || '' === (string) $source ) {
				continue;
			}

			if ( ! isset( $by_id[ $field_id ] ) ) {
				$result['errors'][] = sprintf(
					/* translators: %s: ClickUp custom field ID */
					esc_html__( 'Custom field %s no longer exists on this list.', 'gr-clickup' ),
					$field_id
				);
				continue;
			}

			$alternates = array();
			if ( 'gf_custom' === $source ) {
				$custom_value = isset( $row['custom_value'] ) ? $row['custom_value'] : '';
				$raw          = GFCommon::replace_variables( $custom_value, $form, $entry, false, false, false, 'text' );
			} else {
				$raw      = $this->get_field_value( $form, $entry, $source );
				$gf_field = GFAPI::get_field( $form, $source );
				// Choice fields can store a value that differs from the label people see; try both.
				if ( $gf_field && ! empty( $gf_field->choices ) && is_scalar( $raw ) && '' !== (string) $raw ) {
					$alternates[] = GFFormsModel::get_choice_text( $gf_field, $raw );
				}
			}

			/**
			 * Filter the raw value before it is converted for a ClickUp custom field.
			 *
			 * @since 1.0.0-beta-5
			 * @param mixed $raw          Raw value.
			 * @param array $custom_field ClickUp custom field definition.
			 * @param array $feed         Feed.
			 * @param array $entry        Entry.
			 * @param array $form         Form.
			 */
			$raw = apply_filters( 'gr_clickup_custom_field_value', $raw, $by_id[ $field_id ], $feed, $entry, $form );

			$prepared = GR_ClickUp_Field_Values::prepare( $by_id[ $field_id ], $raw, $alternates );
			if ( null === $prepared ) {
				continue;
			}
			if ( is_wp_error( $prepared ) ) {
				$result['errors'][] = $prepared->get_error_message();
				continue;
			}

			// Kept for error messages; stripped before the value is sent.
			$prepared['name']              = isset( $by_id[ $field_id ]['name'] ) ? (string) $by_id[ $field_id ]['name'] : '';
			$prepared['type']              = isset( $by_id[ $field_id ]['type'] ) ? (string) $by_id[ $field_id ]['type'] : '';
			$result['values'][ $field_id ] = $prepared;
		}

		return $result;
	}

	/**
	 * Set prepared custom field values on a task, one request per field.
	 *
	 * @since 1.0.0-beta-5
	 * @param string $task_id Task ID.
	 * @param array  $values  Prepared values keyed by custom field ID.
	 * @return string[] Problems, empty when every field was set.
	 */
	private function set_task_custom_fields( $task_id, $values ) {
		$errors = array();

		foreach ( $values as $field_id => $prepared ) {
			$response = $this->api->set_custom_field_value(
				$task_id,
				$field_id,
				$prepared['value'],
				isset( $prepared['value_options'] ) ? $prepared['value_options'] : array()
			);

			if ( is_wp_error( $response ) ) {
				$label    = isset( $prepared['name'] ) && '' !== $prepared['name'] ? $prepared['name'] : $field_id;
				$errors[] = sprintf( '%s: %s', $label, $response->get_error_message() );
			}
		}

		return $errors;
	}

	/**
	 * Record custom field problems on the entry without failing the whole feed.
	 *
	 * @since 1.0.0-beta-5
	 * @param string[] $errors Problems.
	 * @param array    $feed   Feed.
	 * @param array    $entry  Entry.
	 * @param array    $form   Form.
	 * @return void
	 */
	private function add_custom_field_errors_note( $errors, $feed, $entry, $form ) {
		unset( $form );
		$msg = sprintf(
			/* translators: %s: list of custom field problems */
			esc_html__( 'Some ClickUp custom fields were not set: %s', 'gr-clickup' ),
			implode( '; ', $errors )
		);
		$this->log_error( __METHOD__ . "(): Feed #{$feed['id']}, entry #{$entry['id']}: " . $msg );
		$this->add_note( $entry['id'], $msg, 'error' );
	}

	/**
	 * Work out which task an Update Task feed should change.
	 *
	 * @since 1.0.0-beta-5
	 * @param array $feed  Feed.
	 * @param array $entry Entry.
	 * @param array $form  Form.
	 * @return string Task ID, or an empty string when none is known.
	 */
	private function get_update_task_id( $feed, $entry, $form ) {
		$source = isset( $feed['meta']['task_source'] ) ? $feed['meta']['task_source'] : 'entry';

		if ( 'custom' === $source ) {
			$task_id = isset( $feed['meta']['task_id_value'] ) ? $feed['meta']['task_id_value'] : '';
			$task_id = trim( GFCommon::replace_variables( $task_id, $form, $entry, false, false, false, 'text' ) );
			// Accept a pasted task URL such as https://app.clickup.com/t/86abc123.
			if ( false !== strpos( $task_id, '/' ) ) {
				$path    = (string) wp_parse_url( $task_id, PHP_URL_PATH );
				$task_id = basename( untrailingslashit( $path ) );
			}
		} elseif ( 'related' === $source ) {
			$related = isset( $feed['meta']['related_entry_id'] ) ? $feed['meta']['related_entry_id'] : '';
			$related = absint( trim( GFCommon::replace_variables( $related, $form, $entry, false, false, false, 'text' ) ) );
			$task_id = $related ? (string) gform_get_meta( $related, 'gr_clickup_task_id' ) : '';
		} else {
			// Read meta directly: the entry array may predate the Create Task feed.
			$task_id = (string) gform_get_meta( $entry['id'], 'gr_clickup_task_id' );
		}

		/**
		 * Filter the ClickUp task an Update Task feed changes.
		 *
		 * Useful when the task was created from a different entry, e.g. a parent
		 * application whose ID is stored on this entry.
		 *
		 * @since 1.0.0-beta-5
		 * @param string $task_id Task ID (may be empty).
		 * @param array  $feed    Feed.
		 * @param array  $entry   Entry.
		 * @param array  $form    Form.
		 */
		$task_id = (string) apply_filters( 'gr_clickup_update_task_id', $task_id, $feed, $entry, $form );

		return preg_replace( '/[^a-zA-Z0-9_\-]/', '', $task_id );
	}

	/**
	 * Update an existing ClickUp task: status and/or custom fields.
	 *
	 * @since 1.0.0-beta-5
	 * @param array $feed  Feed.
	 * @param array $entry Entry.
	 * @param array $form  Form.
	 * @return array|WP_Error
	 */
	private function process_task_update_feed( $feed, $entry, $form ) {
		$task_id = $this->get_update_task_id( $feed, $entry, $form );
		if ( '' === $task_id ) {
			$msg = esc_html__( 'No ClickUp task was found to update. A Create Task feed has to run first for this entry (or the related entry), or the feed needs a task ID.', 'gr-clickup' );
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_config', $msg );
		}

		$status  = isset( $feed['meta']['task_status'] ) ? sanitize_text_field( $feed['meta']['task_status'] ) : '';
		$list_id = isset( $feed['meta']['list_id'] ) ? $feed['meta']['list_id'] : '';
		$custom  = $this->prepare_feed_custom_fields( $feed, $entry, $form, $list_id );
		$changes = array();

		$files = $this->get_feed_attachments( $feed, $entry, $form );

		if ( '' === $status && empty( $custom['values'] ) && empty( $custom['errors'] ) && empty( $files ) ) {
			$msg = esc_html__( 'This Update Task feed has no status, custom field values or files to send.', 'gr-clickup' );
			$this->log_debug( __METHOD__ . '(): ' . $msg );
			$this->add_note( $entry['id'], $msg );
			return $entry;
		}

		if ( '' !== $status ) {
			$response = $this->api->update_task( $task_id, array( 'status' => $status ) );
			if ( is_wp_error( $response ) ) {
				$msg = sprintf(
					/* translators: 1: task ID, 2: API error message */
					esc_html__( 'Failed to update ClickUp task %1$s: %2$s', 'gr-clickup' ),
					$task_id,
					$response->get_error_message()
				);
				$this->log_error( __METHOD__ . '(): ' . $msg );
				$this->add_feed_error( $msg, $feed, $entry, $form );
				return new WP_Error( 'gr_clickup_api', $msg );
			}
			$changes[] = sprintf(
				/* translators: %s: status name */
				esc_html__( 'status set to "%s"', 'gr-clickup' ),
				$status
			);
		}

		$field_errors = array_merge( $custom['errors'], $this->set_task_custom_fields( $task_id, $custom['values'] ) );
		$fields_set   = count( $custom['values'] ) - ( count( $field_errors ) - count( $custom['errors'] ) );
		if ( $fields_set > 0 ) {
			$changes[] = sprintf(
				/* translators: %d: number of custom fields */
				esc_html( _n( '%d custom field set', '%d custom fields set', $fields_set, 'gr-clickup' ) ),
				$fields_set
			);
		}

		if ( ! empty( $field_errors ) ) {
			$this->add_custom_field_errors_note( $field_errors, $feed, $entry, $form );
		}

		$attached = $this->attach_feed_files( $task_id, $feed, $entry, $form );
		if ( $attached['attached'] > 0 ) {
			$changes[] = sprintf(
				/* translators: %d: number of files */
				esc_html( _n( '%d file attached', '%d files attached', $attached['attached'], 'gr-clickup' ) ),
				$attached['attached']
			);
		}

		if ( empty( $changes ) && empty( $field_errors ) && empty( $attached['errors'] ) ) {
			// Nothing new to send, e.g. the files were already attached by an earlier run.
			return $entry;
		}

		if ( empty( $changes ) ) {
			$msg = sprintf(
				/* translators: %s: task ID */
				esc_html__( 'ClickUp task %s was not changed.', 'gr-clickup' ),
				$task_id
			);
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_api', $msg );
		}

		GFAPI::add_note(
			$entry['id'],
			0,
			sprintf( 'ClickUp (%s ID: %d)', $feed['meta']['feed_name'], $feed['id'] ),
			sprintf(
				/* translators: 1: task ID, 2: list of changes */
				esc_html__( 'ClickUp task %1$s updated: %2$s.', 'gr-clickup' ),
				$task_id,
				implode( ', ', $changes )
			),
			'success'
		);

		return $entry;
	}

	/**
	 * Register the task ID and URL as entry meta (entry list columns, conditional logic, exports).
	 *
	 * @since 1.0.0-beta-5
	 * @param array $entry_meta Entry meta.
	 * @param int   $form_id    Form ID.
	 * @return array
	 */
	public function get_entry_meta( $entry_meta, $form_id ) {
		if ( ! $this->has_feed( $form_id ) ) {
			return $entry_meta;
		}

		$entry_meta['gr_clickup_task_id'] = array(
			'label'             => esc_html__( 'ClickUp Task ID', 'gr-clickup' ),
			'is_numeric'        => false,
			'is_default_column' => false,
			'filter'            => array(
				'operators' => array( 'is', 'isnot', 'contains' ),
			),
		);

		$entry_meta['gr_clickup_task_url'] = array(
			'label'             => esc_html__( 'ClickUp Task URL', 'gr-clickup' ),
			'is_numeric'        => false,
			'is_default_column' => false,
		);

		return $entry_meta;
	}

	/**
	 * Add the ClickUp task merge tags to the merge tag picker.
	 *
	 * @since 1.0.0-beta-5
	 * @param array      $merge_tags Custom merge tags.
	 * @param int        $form_id    Form ID.
	 * @param array      $fields     Form fields.
	 * @param string|int $element_id Element the picker belongs to.
	 * @return array
	 */
	public function add_custom_merge_tags( $merge_tags, $form_id, $fields = array(), $element_id = '' ) {
		unset( $fields, $element_id );
		if ( ! $this->has_feed( $form_id ) ) {
			return $merge_tags;
		}

		$merge_tags[] = array(
			'label' => esc_html__( 'ClickUp Task ID', 'gr-clickup' ),
			'tag'   => '{clickup_task_id}',
		);
		$merge_tags[] = array(
			'label' => esc_html__( 'ClickUp Task URL', 'gr-clickup' ),
			'tag'   => '{clickup_task_url}',
		);

		return $merge_tags;
	}

	/**
	 * Replace {clickup_task_id} and {clickup_task_url}.
	 *
	 * @since 1.0.0-beta-5
	 * @param string      $text       Text.
	 * @param array|false $form       Form.
	 * @param array|false $entry      Entry.
	 * @param bool        $url_encode Whether to URL-encode the replacement.
	 * @param bool        $esc_html   Whether to escape the replacement.
	 * @return string
	 */
	public function replace_task_merge_tags( $text, $form = false, $entry = false, $url_encode = false, $esc_html = false ) {
		unset( $form );
		if ( ! is_string( $text ) || false === strpos( $text, '{clickup_task_' ) ) {
			return $text;
		}

		$entry_id = is_array( $entry ) && ! empty( $entry['id'] ) ? $entry['id'] : 0;

		foreach ( array( 'id', 'url' ) as $key ) {
			$tag = '{clickup_task_' . $key . '}';
			if ( false === strpos( $text, $tag ) ) {
				continue;
			}
			$value = $entry_id ? (string) gform_get_meta( $entry_id, 'gr_clickup_task_' . $key ) : '';
			if ( $url_encode ) {
				$value = rawurlencode( $value );
			}
			if ( $esc_html ) {
				$value = esc_html( $value );
			}
			$text = str_replace( $tag, $value, $text );
		}

		return $text;
	}

	/**
	 * Turns merge-tag output into the plain text ClickUp receives.
	 *
	 * Merge tags come back HTML-escaped (an entry URL has &#038;), and
	 * sanitize_text_field() would strip anything in angle brackets, such as
	 * an email written as <name@example.com>. The text is sent to an API as
	 * data, not printed as HTML, so entities are decoded and only control
	 * characters and invalid UTF-8 are removed.
	 *
	 * @since 1.0.0
	 *
	 * @param string $text        Text after merge tags were replaced.
	 * @param bool   $single_line Collapse line breaks (for names).
	 *
	 * @return string
	 */
	private function to_plain_text( $text, $single_line = false ) {
		$text = wp_check_invalid_utf8( (string) $text );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$text = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text );
		if ( $single_line ) {
			$text = preg_replace( '/\s+/u', ' ', $text );
		}
		return trim( (string) $text );
	}

	/**
	 * Parses the feed's due date in the site's timezone.
	 *
	 * A date with no time is set to noon, so ClickUp shows the same calendar
	 * day whatever timezone the workspace uses (midnight UTC lands on the
	 * previous day in the Americas).
	 *
	 * @since 1.0.0
	 *
	 * @param string $value Due date text after merge tags were replaced.
	 *
	 * @return int|false Unix timestamp, or false when the text isn't a date.
	 */
	private function due_date_to_timestamp( $value ) {
		try {
			$date = new DateTime( $value, wp_timezone() );
		} catch ( Exception $e ) {
			return false;
		}
		if ( ! $this->due_date_has_time( $value ) ) {
			$date->setTime( 12, 0, 0 );
		}
		return $date->getTimestamp();
	}

	/**
	 * Whether a due date string includes a time of day.
	 *
	 * @since 1.0.0
	 *
	 * @param string $value Due date text.
	 *
	 * @return bool
	 */
	private function due_date_has_time( $value ) {
		return (bool) preg_match( '/\d{1,2}:\d{2}/', $value ) || (bool) preg_match( '/\b(noon|midnight)\b/i', $value );
	}

	/**
	 * @return array
	 */
	public function feed_list_columns() {
		return array(
			'feed_name'    => esc_html__( 'Feed Name', 'gr-clickup' ),
			'content_type' => esc_html__( 'Type', 'gr-clickup' ),
			'list_id'      => esc_html__( 'List', 'gr-clickup' ),
		);
	}

	/**
	 * @param array $feed Feed.
	 * @return string
	 */
	public function get_column_value_content_type( $feed ) {
		$type = isset( $feed['meta']['content_type'] ) ? $feed['meta']['content_type'] : '';
		if ( 'doc' === $type ) {
			return esc_html__( 'Document', 'gr-clickup' );
		}
		if ( 'task' === $type ) {
			return esc_html__( 'Task', 'gr-clickup' );
		}
		if ( 'task_update' === $type ) {
			return esc_html__( 'Update Task', 'gr-clickup' );
		}
		return '';
	}

	/**
	 * @param array $feed Feed.
	 * @return string
	 */
	public function get_column_value_list_id( $feed ) {
		$list_id = isset( $feed['meta']['list_id'] ) ? $feed['meta']['list_id'] : '';
		if ( empty( $list_id ) ) {
			return '—';
		}

		// One request per feed row on every list load adds up; keep the name for a day.
		$cache_key = 'gr_clickup_list_name_' . md5( (string) $list_id );
		$name      = get_transient( $cache_key );
		if ( false === $name ) {
			$response = $this->api->request( "list/{$list_id}" );
			if ( is_wp_error( $response ) || ! isset( $response['name'] ) ) {
				return esc_html( $list_id );
			}
			$name = (string) $response['name'];
			set_transient( $cache_key, $name, DAY_IN_SECONDS );
		}

		return esc_html( $name );
	}

	/**
	 * @param string $button  Existing header markup.
	 * @param array  $settings Current settings (GF passes when applicable).
	 * @return string
	 */
	public function settings_header_buttons( $button = '', $settings = null ) {
		unset( $settings );
		return $button;
	}

	/**
	 * @return void
	 */
	public function ajax_get_spaces() {
		check_ajax_referer( 'gr_clickup_nonce', 'nonce' );
		if ( ! $this->current_user_can_clickup_admin() ) {
			wp_send_json_error( 'Insufficient permissions' );
		}

		$workspace_id = isset( $_POST['workspace_id'] ) ? sanitize_text_field( wp_unslash( $_POST['workspace_id'] ) ) : '';
		if ( empty( $workspace_id ) ) {
			wp_send_json_error( 'Workspace ID is required' );
		}

		$spaces = $this->api->get_spaces( $workspace_id );
		if ( empty( $spaces ) ) {
			wp_send_json_error( 'No spaces found' );
		}

		wp_send_json_success( $spaces );
	}

	/**
	 * @return void
	 */
	public function ajax_get_folders() {
		check_ajax_referer( 'gr_clickup_nonce', 'nonce' );
		if ( ! $this->current_user_can_clickup_admin() ) {
			wp_send_json_error( 'Insufficient permissions' );
		}

		$workspace_id = isset( $_POST['workspace_id'] ) ? sanitize_text_field( wp_unslash( $_POST['workspace_id'] ) ) : '';
		if ( empty( $workspace_id ) ) {
			wp_send_json_error( 'Workspace ID is required' );
		}

		$folders = $this->api->get_folder_choices_for_workspace( $workspace_id, false );
		if ( empty( $folders ) || ( count( $folders ) === 1 && empty( $folders[0]['value'] ) ) ) {
			wp_send_json_error( 'No folders found' );
		}

		wp_send_json_success( $folders );
	}

	/**
	 * @return void
	 */
	public function ajax_get_lists() {
		check_ajax_referer( 'gr_clickup_nonce', 'nonce' );
		if ( ! $this->current_user_can_clickup_admin() ) {
			wp_send_json_error( 'Insufficient permissions' );
		}

		$space_id = isset( $_POST['space_id'] ) ? sanitize_text_field( wp_unslash( $_POST['space_id'] ) ) : '';
		if ( empty( $space_id ) ) {
			wp_send_json_error( 'Space ID is required' );
		}

		$lists = $this->api->get_lists_from_space( $space_id );
		if ( empty( $lists ) ) {
			wp_send_json_error( 'No lists found' );
		}

		wp_send_json_success( $lists );
	}

	/**
	 * @return void
	 */
	public function ajax_get_statuses() {
		check_ajax_referer( 'gr_clickup_nonce', 'nonce' );
		if ( ! $this->current_user_can_clickup_admin() ) {
			wp_send_json_error( 'Insufficient permissions' );
		}

		$list_id = isset( $_POST['list_id'] ) ? sanitize_text_field( wp_unslash( $_POST['list_id'] ) ) : '';
		$feed_id = isset( $_POST['feed_id'] ) ? intval( $_POST['feed_id'] ) : 0;

		if ( empty( $list_id ) ) {
			wp_send_json_error( 'List ID is required' );
		}

		$current_status = '';
		if ( $feed_id > 0 ) {
			$feed = $this->get_feed( $feed_id );
			if ( $feed && isset( $feed['meta']['task_status'] ) ) {
				$current_status = $feed['meta']['task_status'];
			}
		}

		$response = $this->api->request( "list/{$list_id}" );
		if ( is_wp_error( $response ) ) {
			$this->log_error( __METHOD__ . '(): Failed to fetch list statuses - ' . $response->get_error_message() );
			wp_send_json_error( 'Failed to fetch list statuses' );
		}

		$statuses = array();
		if ( isset( $response['statuses'] ) && is_array( $response['statuses'] ) ) {
			foreach ( $response['statuses'] as $status ) {
				$statuses[] = array(
					'label'    => ucfirst( $status['status'] ),
					'value'    => $status['status'],
					'selected' => ( $current_status === $status['status'] ),
				);
			}
		}

		if ( empty( $statuses ) ) {
			wp_send_json_error( 'No statuses found' );
		}

		wp_send_json_success(
			array(
				'statuses'       => $statuses,
				'current_status' => $current_status,
			)
		);
	}

	/**
	 * @return void
	 */
	public function ajax_validate_username() {
		check_ajax_referer( 'gr_clickup_nonce', 'nonce' );
		if ( ! $this->current_user_can_clickup_admin() ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
		}

		$username     = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '';
		$workspace_id = isset( $_POST['workspace_id'] ) ? sanitize_text_field( wp_unslash( $_POST['workspace_id'] ) ) : '';

		if ( empty( $username ) ) {
			wp_send_json_error( array( 'message' => 'Username is required' ) );
		}
		if ( empty( $workspace_id ) ) {
			wp_send_json_error( array( 'message' => 'Workspace ID is required' ) );
		}

		$response = $this->api->request( "team/{$workspace_id}" );
		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => 'Failed to validate username' ) );
		}

		$valid = false;
		if ( isset( $response['team']['members'] ) && is_array( $response['team']['members'] ) ) {
			foreach ( $response['team']['members'] as $member ) {
				if ( isset( $member['user']['username'] ) && $member['user']['username'] === $username ) {
					$valid = true;
					break;
				}
				if ( isset( $member['user']['email'] ) && $member['user']['email'] === $username ) {
					$valid = true;
					break;
				}
			}
		}

		if ( $valid ) {
			wp_send_json_success( array( 'message' => 'Valid username' ) );
		}
		wp_send_json_error( array( 'message' => 'Invalid username' ) );
	}

	/**
	 * @return string
	 */
	public function get_default_feed_name() {
		$feed_id = $this->get_current_feed_id();
		if ( empty( $feed_id ) ) {
			$feed_id = $this->get_next_feed_id();
		}
		return sprintf( '%s Feed %d', $this->_short_title, $feed_id );
	}

	/**
	 * @return int
	 */
	private function get_next_feed_id() {
		$feeds  = $this->get_feeds();
		$max_id = 0;
		foreach ( $feeds as $feed ) {
			if ( isset( $feed['id'] ) && $feed['id'] > $max_id ) {
				$max_id = $feed['id'];
			}
		}
		return $max_id + 1;
	}
}
