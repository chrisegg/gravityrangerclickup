<?php
/**
 * ClickUp Add-On for Gravity Forms
 *
 * @package   GravityRanger-ClickUp
 * @copyright Copyright (c) 2025, Chris Eggleston
 * @license   GPL-2.0+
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
	protected $_url = 'https://www.gravityranger.com';

	/**
	 * @var string
	 */
	protected $_title = 'Gravity Forms ClickUp Add-On';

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
	 * @var GR_ClickUp_API|null
	 */
	private $api;

	/**
	 * @var GR_License_Updater|null
	 */
	private $license_updater;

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
		$this->init_license_updater();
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
		if ( ! class_exists( 'GR_License_Updater' ) ) {
			require_once GR_CLICKUP_PATH . 'includes/class-gr-license-updater.php';
		}
	}

	/**
	 * Wire commercial update + license activation against GRR vendor REST.
	 *
	 * @return void
	 */
	private function init_license_updater() {
		$this->license_updater = new GR_License_Updater(
			GR_CLICKUP_LICENSE_API_BASE,
			(string) apply_filters( 'gr_clickup_license_product_slug', GR_CLICKUP_PRODUCT_SLUG ),
			plugin_basename( GR_CLICKUP_MAIN_FILE ),
			GR_CLICKUP_VERSION,
			array( $this, 'get_license_settings_snapshot' )
		);
		$this->license_updater->hooks();
		add_action( 'update_option_gravityformsaddon_gr-clickup_settings', array( $this, 'maybe_remote_activate_license' ), 10, 3 );
	}

	/**
	 * Snapshot of add-on settings for the license client (includes license_key).
	 *
	 * @return array<string,mixed>
	 */
	public function get_license_settings_snapshot() {
		return $this->get_plugin_settings();
	}

	/**
	 * After GF saves plugin settings, register this site on the license server.
	 *
	 * @param mixed  $old_value Previous option value.
	 * @param mixed  $value     New value.
	 * @param string $option    Option name.
	 * @return void
	 */
	public function maybe_remote_activate_license( $old_value, $value, $option ) {
		unset( $old_value, $option );
		if ( ! is_array( $value ) || empty( $value['license_key'] ) || ! $this->license_updater ) {
			return;
		}
		$this->license_updater->activate_remote();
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
		$wpdb->update( $table, array( 'addon' => $new_slug ), array( 'addon' => $old_slug ), array( '%s' ), array( '%s' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_gf_clickup%' OR option_name LIKE '_transient_timeout_gf_clickup%'"
		);

		update_option( 'gr_clickup_slug_migration_done', time(), false );
		$this->log_debug( __METHOD__ . '(): Migrated legacy gf-clickup data to gr-clickup.' );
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
			$oauth_markup_refresh = array( 'enabled' => false );
			if ( ! $this->is_api_token_auth_allowed() && $this->is_clickup_plugin_settings_tab() ) {
				$oauth_markup_refresh = array(
					'enabled' => true,
					'action'  => 'gr_clickup_oauth_actions_markup',
					'nonce'   => wp_create_nonce( 'gr_clickup_oauth_actions_markup' ),
				);
			}
			wp_localize_script(
				'gr-clickup-admin',
				'GRClickUpAjax',
				array(
					'ajax_url'             => admin_url( 'admin-ajax.php' ),
					'nonce'                => wp_create_nonce( 'gr_clickup_nonce' ),
					'i18n'                 => array(
						'redirectCopied'     => __( 'Copied!', 'gr-clickup' ),
						'redirectCopyFailed' => __( 'Could not copy. Select the URL and copy manually.', 'gr-clickup' ),
					),
					'oauthMarkupRefresh'   => $oauth_markup_refresh,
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
		parent::init();

		add_filter( 'gform_addon_navigation', array( $this, 'maybe_create_menu' ) );
		add_filter( 'gform_settings_header_buttons', array( $this, 'settings_header_buttons' ), 10, 2 );

		add_action( 'admin_init', array( $this, 'maybe_dismiss_legacy_notice' ), 1 );
		add_action( 'admin_init', array( $this, 'maybe_handle_clickup_oauth' ), 5 );
		add_action( 'admin_notices', array( $this, 'clickup_admin_notices' ) );
		add_filter( 'pre_update_option_gravityformsaddon_gr-clickup_settings', array( $this, 'pre_update_plugin_settings' ), 10, 3 );

		add_action( 'wp_ajax_gr_clickup_get_spaces', array( $this, 'ajax_get_spaces' ) );
		add_action( 'wp_ajax_gr_clickup_get_folders', array( $this, 'ajax_get_folders' ) );
		add_action( 'wp_ajax_gr_clickup_get_lists', array( $this, 'ajax_get_lists' ) );
		add_action( 'wp_ajax_gr_clickup_get_statuses', array( $this, 'ajax_get_statuses' ) );
		add_action( 'wp_ajax_gr_clickup_validate_username', array( $this, 'ajax_validate_username' ) );
		add_action( 'wp_ajax_gr_clickup_oauth_actions_markup', array( $this, 'ajax_oauth_actions_markup' ) );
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
	 * Inner HTML for OAuth connect / disconnect (injected into #gr-clickup-oauth-actions).
	 *
	 * @param bool $oauth_connected Whether an OAuth access token is stored.
	 * @return string
	 */
	private function get_oauth_actions_inner_html( $oauth_connected ) {
		$settings  = $this->get_plugin_settings();
		$client_id = isset( $settings['oauth_client_id'] ) ? trim( (string) $settings['oauth_client_id'] ) : '';

		$html = '';

		if ( $oauth_connected ) {
			$html .= '<p><strong>' . esc_html__( 'Status: Connected via OAuth', 'gr-clickup' ) . '</strong></p>';
			$disconnect_url = wp_nonce_url(
				add_query_arg( 'gr_clickup_disconnect', '1', $this->get_clickup_settings_admin_url() ),
				'gr_clickup_disconnect',
				'_gr_clickup_nonce'
			);
			$html .= '<div class="gr-clickup-oauth-actions__row"><a class="button gr-clickup-oauth-disconnect" href="' . esc_url( $disconnect_url ) . '">' . esc_html__( 'Disconnect ClickUp', 'gr-clickup' ) . '</a></div>';
			return $html;
		}

		$html .= '<p><strong>' . esc_html__( 'Status: Not connected', 'gr-clickup' ) . '</strong></p>';

		if ( $client_id === '' || ! $this->oauth_client_secret_is_stored() ) {
			$html .= '<p>' . esc_html__( 'Enter your OAuth Client ID and Client Secret below, save settings, then click “Connect to ClickUp”.', 'gr-clickup' ) . '</p>';
			return $html;
		}

		$authorize_url = $this->get_oauth_authorize_url( $client_id );
		$html         .= '<div class="gr-clickup-oauth-actions__row"><button type="button" class="gform-button gform-button--size-xs gform-button--width-auto gr-clickup-oauth-btn-connect" onclick=\'window.location.href=' . wp_json_encode( $authorize_url ) . '\'><span class="gform-button__text">' . esc_html__( 'Connect to ClickUp', 'gr-clickup' ) . '</span></button></div>';

		return $html;
	}

	/**
	 * Full HTML field value including wrapper for AJAX replacement.
	 *
	 * @param bool $oauth_connected Whether an OAuth access token is stored.
	 * @return string
	 */
	private function get_oauth_actions_html( $oauth_connected ) {
		return '<div id="gr-clickup-oauth-actions" class="gr-clickup-oauth-actions">' . $this->get_oauth_actions_inner_html( $oauth_connected ) . '</div>';
	}

	/**
	 * Build ClickUp OAuth authorization URL.
	 *
	 * @param string $client_id OAuth client ID.
	 * @return string
	 */
	private function get_oauth_authorize_url( $client_id ) {
		$redirect_uri = $this->get_clickup_settings_admin_url();
		return add_query_arg(
			array(
				'client_id'     => $client_id,
				'redirect_uri'  => $redirect_uri,
				'state'         => wp_create_nonce( 'gr_clickup_oauth' ),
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
				'title'       => esc_html__( 'ClickUp connection', 'gr-clickup' ),
				'description' => '<p>' . esc_html__( 'Create an OAuth app in ClickUp (Settings → ClickUp API), use the redirect URL below in your app, then save your Client ID and Secret here and connect.', 'gr-clickup' ) . '</p>',
				'fields'      => array(
					array(
						'type' => 'html',
						'name' => 'oauth_redirect_uri',
						'html' => $this->get_oauth_redirect_block_html( 'gr-clickup-oauth-redirect-oauth', false ),
					),
					array(
						'type' => 'html',
						'name' => 'oauth_app_help',
						'html' => $this->get_oauth_app_help_html(),
					),
					array(
						'name'        => 'oauth_client_id',
						'label'       => esc_html__( 'OAuth Client ID', 'gr-clickup' ),
						'type'        => 'text',
						'class'       => 'large',
						'description' => esc_html__( 'From your ClickUp OAuth application.', 'gr-clickup' ),
					),
					array(
						'name'        => 'oauth_client_secret',
						'label'       => esc_html__( 'OAuth Client Secret', 'gr-clickup' ),
						'type'        => 'text',
						'class'       => 'large',
						'description' => esc_html__( 'Leave blank when saving to keep the existing secret.', 'gr-clickup' ),
					),
					array(
						'type' => 'html',
						'name' => 'oauth_actions',
						'html' => $this->get_oauth_actions_html( $oauth_connected ),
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
						'type' => 'html',
						'name' => 'api_token_help',
						'html' => $this->get_api_token_help_html(),
					),
					array(
						'type' => 'html',
						'name' => 'api_token_redirect_uri',
						'html' => $this->get_oauth_redirect_block_html( 'gr-clickup-oauth-redirect-personal', true ),
					),
					array(
						'name'              => 'api_token',
						'label'             => esc_html__( 'API Token', 'gr-clickup' ),
						'type'              => 'text',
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

		$license_section = array(
			array(
				'title'       => esc_html__( 'License & updates', 'gr-clickup' ),
				'description' => $this->get_license_section_description(),
				'fields'      => array(
					array(
						'name'        => 'license_key',
						'label'       => esc_html__( 'License key', 'gr-clickup' ),
						'type'        => 'text',
						'class'       => 'large',
						'description' => esc_html__( 'Enter your key after purchase, save settings, and this site will activate automatically.', 'gr-clickup' ),
					),
					array(
						'type'  => 'save',
						'value' => esc_html__( 'Save Settings', 'gr-clickup' ),
					),
				),
			),
		);

		return array_merge( $license_section, $clickup_fields );
	}

	/**
	 * @return string
	 */
	private function get_license_section_description() {
		$base = GR_CLICKUP_LICENSE_API_BASE;
		if ( ! $base ) {
			return '';
		}

		return '<p>' . esc_html__( 'Updates are delivered from your vendor site when your license is active.', 'gr-clickup' ) . '</p>'
			. '<p>' . esc_html__( 'On the vendor server, register this product with slug', 'gr-clickup' ) . ' <code>' . esc_html( (string) apply_filters( 'gr_clickup_license_product_slug', GR_CLICKUP_PRODUCT_SLUG ) ) . '</code> '
			. esc_html__( 'and release asset filename', 'gr-clickup' ) . ' <code>gravityforms-clickup.zip</code> '
			. esc_html__( '(built by GitHub Actions when you publish a release).', 'gr-clickup' ) . '</p>';
	}

	/**
	 * @return string
	 */
	private function get_api_token_help_html() {
		ob_start();
		include GR_CLICKUP_PATH . 'includes/api-token-help.php';
		return ob_get_clean();
	}

	/**
	 * OAuth app setup instructions (OAuth section only).
	 *
	 * @return string
	 */
	private function get_oauth_app_help_html() {
		ob_start();
		include GR_CLICKUP_PATH . 'includes/oauth-app-help.php';
		return ob_get_clean();
	}

	/**
	 * Read-only redirect URL + copy control (not embedded in instruction lists).
	 *
	 * @param string $input_id Unique HTML id for the readonly input.
	 * @param bool   $personal_token_section True when this block sits on the personal-token settings view.
	 * @return string
	 */
	private function get_oauth_redirect_block_html( $input_id, $personal_token_section = false ) {
		$url      = $this->get_clickup_settings_admin_url();
		$id       = preg_replace( '/[^a-zA-Z0-9_-]/', '', $input_id );
		$id       = $id !== '' ? $id : 'gr-clickup-oauth-redirect';
		$target   = '#' . $id;
		$url_attr = esc_attr( $url );

		$description = $personal_token_section
			? __( 'Optional — only if you also create a ClickUp OAuth app. Use this exact URL as the app redirect URL.', 'gr-clickup' )
			: __( 'Use this exact URL as the redirect URL in your ClickUp OAuth app.', 'gr-clickup' );

		ob_start();
		?>
		<div class="gr-clickup-redirect-block">
			<p class="gr-clickup-redirect-block__label"><strong><?php esc_html_e( 'OAuth redirect URL', 'gr-clickup' ); ?></strong></p>
			<p class="description"><?php echo esc_html( $description ); ?></p>
			<div class="gr-clickup-redirect-row">
				<input type="text" readonly="readonly" class="large-text gr-clickup-redirect-input" id="<?php echo esc_attr( $id ); ?>" value="<?php echo $url_attr; ?>" />
				<button type="button" class="gform-button gform-button--size-xs gform-button--white gform-button--width-auto gform-button--icon-trailing gr-clickup-copy-redirect" data-copy-target="<?php echo esc_attr( $target ); ?>">
					<span class="gform-button__text gform-button__text--inactive"><?php esc_html_e( 'Copy URL', 'gr-clickup' ); ?></span>
					<span class="gform-icon gform-icon--copy gform-button__icon" aria-hidden="true"></span>
				</button>
			</div>
		</div>
		<?php
		return ob_get_clean();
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
		if ( $this->license_updater && $this->license_updater->is_configured() ) {
			$this->license_updater->deactivate_remote();
		}
		parent::uninstall( $force );
		delete_option( 'gr_clickup_api_token' );
		delete_option( GR_ClickUp_API::get_oauth_access_token_option_name() );
		delete_option( 'gr_clickup_slug_migration_done' );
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
								'label' => esc_html__( 'Create Document', 'gr-clickup' ),
								'value' => 'doc',
							),
						),
						'class'    => 'medium',
						'onchange' => "jQuery(this).closest('form').submit();",
						'tooltip'  => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Content Type', 'gr-clickup' ),
							esc_html__( 'Select whether to create a task or a document in ClickUp.', 'gr-clickup' )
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
							esc_html__( 'Select the ClickUp list where content will be created.', 'gr-clickup' )
						),
						'dependency' => array(
							'field'  => 'content_type',
							'values' => array( 'task' ),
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
							esc_html__( 'Select the default status for newly created tasks.', 'gr-clickup' )
						),
						'dependency' => array(
							'field'  => 'content_type',
							'values' => array( 'task' ),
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

		$content = isset( $feed['meta']['content'] ) ? $feed['meta']['content'] : '';
		if ( empty( $content ) ) {
			$msg = esc_html__( 'Content is required but not provided.', 'gr-clickup' );
			$this->log_error( __METHOD__ . '(): ' . $msg );
			$this->add_feed_error( $msg, $feed, $entry, $form );
			return new WP_Error( 'gr_clickup_config', $msg );
		}

		$content = GFCommon::replace_variables( $content, $form, $entry, false, false, false, 'text' );
		$content = sanitize_textarea_field( $content );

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
		$task_name = sanitize_text_field( $task_name );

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

		if ( ! empty( $due_date ) ) {
			$task_data['due_date'] = strtotime( $due_date ) * 1000;
		}

		$this->log_debug( __METHOD__ . '(): Creating task with payload: ' . print_r( $task_data, true ) );

		$response = $this->api->create_task( $task_data, $list_id );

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
		$doc_name = sanitize_text_field( $doc_name );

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
			$this->log_error( __METHOD__ . '(): Failed to create page with content - ' . $page_response->get_error_message() );
		} else {
			$this->log_debug( __METHOD__ . '(): Page created successfully with content' );
		}

		$doc_url = sprintf( 'https://app.clickup.com/docs/%s', $doc_id );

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
		$response = $this->api->request( "list/{$list_id}" );
		if ( ! is_wp_error( $response ) && isset( $response['name'] ) ) {
			return esc_html( $response['name'] );
		}
		return esc_html( $list_id );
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
	 * Refresh OAuth status / Connect markup after plugin settings save (AJAX).
	 *
	 * @return void
	 */
	public function ajax_oauth_actions_markup() {
		check_ajax_referer( 'gr_clickup_oauth_actions_markup', 'nonce' );
		if ( ! $this->current_user_can_clickup_admin() ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
		}
		$oauth_connected = (string) get_option( GR_ClickUp_API::get_oauth_access_token_option_name(), '' ) !== '';
		wp_send_json_success(
			array(
				'html' => $this->get_oauth_actions_inner_html( $oauth_connected ),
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
