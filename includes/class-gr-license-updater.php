<?php
/**
 * Thin client for GRR vendor REST (update check, activate, deactivate).
 *
 * @package GravityRanger-ClickUp
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

/**
 * License + updates against a GRR vendor site.
 */
class GR_License_Updater {

	/**
	 * @var string REST API base URL, no trailing slash (e.g. https://vendor.com/wp-json/grr/v1).
	 */
	private $api_base;

	/**
	 * @var string Product slug configured on the vendor server.
	 */
	private $product_slug;

	/**
	 * @var string Plugin basename (e.g. folder/main.php).
	 */
	private $plugin_basename;

	/**
	 * @var string Current plugin version.
	 */
	private $version;

	/**
	 * @var string Option key for license (full GF addon settings array uses nested key; we pass raw option getter).
	 */
	private $settings_callback;

	/**
	 * @param string   $api_base           REST base URL.
	 * @param string   $product_slug       Vendor product slug.
	 * @param string   $plugin_basename    plugin_basename( main file ).
	 * @param string   $version            Plugin version string.
	 * @param callable $settings_callback  function(): array — must return settings array with license_key.
	 */
	public function __construct( $api_base, $product_slug, $plugin_basename, $version, $settings_callback ) {
		$this->api_base          = rtrim( (string) $api_base, '/' );
		$this->product_slug      = sanitize_key( (string) $product_slug );
		$this->plugin_basename   = (string) $plugin_basename;
		$this->version           = (string) $version;
		$this->settings_callback = $settings_callback;
	}

	/**
	 * @return string Normalized site URL (must match vendor signing).
	 */
	public static function site_url_for_api() {
		return untrailingslashit( strtolower( home_url() ) );
	}

	/**
	 * @return bool
	 */
	public function is_configured() {
		return $this->api_base !== '' && $this->product_slug !== '';
	}

	/**
	 * @return string
	 */
	private function get_license_key() {
		if ( ! is_callable( $this->settings_callback ) ) {
			return '';
		}
		$settings = call_user_func( $this->settings_callback );
		if ( ! is_array( $settings ) || empty( $settings['license_key'] ) ) {
			return '';
		}
		return trim( (string) $settings['license_key'] );
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'filter_update_plugins_transient' ), 10, 2 );
		add_filter( 'plugins_api', array( $this, 'filter_plugins_api' ), 10, 3 );
	}

	/**
	 * POST JSON helper.
	 *
	 * @param string $path   Relative to api base, e.g. /activate.
	 * @param array  $body   Body array.
	 * @return array{code:int,body:array|string}
	 */
	private function post_json( $path, array $body ) {
		$url = $this->api_base . $path;
		$res = wp_remote_post(
			$url,
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $res ) ) {
			return array( 'code' => 0, 'body' => array( 'error' => $res->get_error_message() ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$raw  = wp_remote_retrieve_body( $res );
		$data = json_decode( $raw, true );

		return array(
			'code' => $code,
			'body' => is_array( $data ) ? $data : $raw,
		);
	}

	/**
	 * @return array{success:bool,message:string}
	 */
	public function activate_remote() {
		if ( ! $this->is_configured() ) {
			return array( 'success' => false, 'message' => __( 'License API is not configured.', 'gr-clickup' ) );
		}
		$key = $this->get_license_key();
		if ( $key === '' ) {
			return array( 'success' => false, 'message' => __( 'Enter a license key first.', 'gr-clickup' ) );
		}

		$r = $this->post_json(
			'/activate',
			array(
				'product_slug' => $this->product_slug,
				'license_key'  => $key,
				'site_url'     => self::site_url_for_api(),
			)
		);

		$body = $r['body'];
		if ( is_array( $body ) && ! empty( $body['success'] ) ) {
			delete_site_transient( 'gr_clickup_update_check' );
			return array( 'success' => true, 'message' => isset( $body['message'] ) ? (string) $body['message'] : '' );
		}

		$msg = is_array( $body ) && isset( $body['message'] ) ? (string) $body['message'] : __( 'Activation failed.', 'gr-clickup' );
		return array( 'success' => false, 'message' => $msg );
	}

	/**
	 * @return array{success:bool,message:string}
	 */
	public function deactivate_remote() {
		if ( ! $this->is_configured() ) {
			return array( 'success' => false, 'message' => __( 'License API is not configured.', 'gr-clickup' ) );
		}
		$key = $this->get_license_key();
		if ( $key === '' ) {
			return array( 'success' => true, 'message' => __( 'Nothing to deactivate.', 'gr-clickup' ) );
		}

		$r = $this->post_json(
			'/deactivate',
			array(
				'product_slug' => $this->product_slug,
				'license_key'  => $key,
				'site_url'     => self::site_url_for_api(),
			)
		);

		$body = $r['body'];
		delete_site_transient( 'gr_clickup_update_check' );
		if ( is_array( $body ) && ! empty( $body['success'] ) ) {
			return array( 'success' => true, 'message' => isset( $body['message'] ) ? (string) $body['message'] : '' );
		}

		$msg = is_array( $body ) && isset( $body['message'] ) ? (string) $body['message'] : __( 'Deactivation request failed.', 'gr-clickup' );
		return array( 'success' => false, 'message' => $msg );
	}

	/**
	 * @param object $transient Update plugins transient.
	 * @param string $hook      Hook name.
	 * @return object
	 */
	public function filter_update_plugins_transient( $transient, $hook = '' ) {
		if ( ! is_object( $transient ) || ! isset( $transient->checked ) || ! is_array( $transient->checked ) ) {
			return $transient;
		}

		if ( ! $this->is_configured() || $this->get_license_key() === '' ) {
			return $transient;
		}

		if ( empty( $transient->checked[ $this->plugin_basename ] ) ) {
			return $transient;
		}

		$cached = get_site_transient( 'gr_clickup_update_check' );
		if ( is_array( $cached ) && isset( $cached['time'] ) && ( time() - (int) $cached['time'] ) < 12 * HOUR_IN_SECONDS ) {
			if ( ! empty( $cached['update_available'] ) && ! empty( $cached['response'] ) ) {
				$transient->response[ $this->plugin_basename ] = (object) $cached['response'];
			}
			return $transient;
		}

		$r = $this->post_json(
			'/update-check',
			array(
				'product_slug'      => $this->product_slug,
				'license_key'       => $this->get_license_key(),
				'current_version'   => $this->version,
				'plugin_basename'   => $this->plugin_basename,
				'site_url'          => self::site_url_for_api(),
			)
		);

		$body = $r['body'];
		$save = array( 'time' => time(), 'update_available' => false );

		if ( is_array( $body ) && ! empty( $body['update_available'] ) && ! empty( $body['package'] ) && ! empty( $body['new_version'] ) ) {
			$obj = (object) array(
				'id'            => isset( $body['id'] ) ? $body['id'] : $this->plugin_basename,
				'slug'          => isset( $body['slug'] ) ? $body['slug'] : dirname( $this->plugin_basename ),
				'plugin'        => $this->plugin_basename,
				'new_version'   => $body['new_version'],
				'url'           => isset( $body['url'] ) ? $body['url'] : '',
				'package'       => $body['package'],
				'tested'        => isset( $body['tested'] ) ? $body['tested'] : '',
				'requires_php'  => isset( $body['requires_php'] ) ? $body['requires_php'] : '',
				'requires'      => isset( $body['requires'] ) ? $body['requires'] : '',
			);
			$transient->response[ $this->plugin_basename ] = $obj;
			$save['update_available']                       = true;
			$save['response']                               = (array) $obj;
			$save['changelog']                              = isset( $body['changelog'] ) ? (string) $body['changelog'] : '';
		}

		set_site_transient( 'gr_clickup_update_check', $save, 12 * HOUR_IN_SECONDS );

		return $transient;
	}

	/**
	 * Changelog tab in the update thickbox.
	 *
	 * @param mixed  $result Result.
	 * @param string $action Action.
	 * @param object $args   Args.
	 * @return mixed
	 */
	public function filter_plugins_api( $result, $action = '', $args = null ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || empty( $args->slug ) ) {
			return $result;
		}

		$slug = dirname( $this->plugin_basename );
		if ( $args->slug !== $slug ) {
			return $result;
		}

		if ( ! $this->is_configured() || $this->get_license_key() === '' ) {
			return $result;
		}

		$cached = get_site_transient( 'gr_clickup_update_check' );
		if ( ! is_array( $cached ) || empty( $cached['response']['new_version'] ) ) {
			return $result;
		}

		$changelog = isset( $cached['changelog'] ) ? (string) $cached['changelog'] : '';

		return (object) array(
			'name'     => 'ClickUp for Gravity Forms',
			'slug'     => $slug,
			'version'  => $cached['response']['new_version'],
			'sections' => array(
				'description' => '',
				'changelog'   => wp_kses_post( $changelog ),
			),
		);
	}
}
