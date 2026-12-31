<?php
/**
 * Update checks against GitHub Releases, as in Mantis SEO.
 *
 * WordPress calls this for the plugin because its Update URI header is on
 * github.com. An update is offered only once the release has the installable
 * zip attached.
 *
 * @package WPMantis\ClickUp
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

/**
 * GR_ClickUp_Updater class.
 *
 * @since 1.0.0
 */
class GR_ClickUp_Updater {

	const CACHE_KEY = 'gr_clickup_github_release';

	/**
	 * Add hooks. Runs in cron as well as wp-admin, because WordPress checks for updates from both.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'filter_update' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 10, 3 );
		add_action( 'load-update-core.php', array( __CLASS__, 'clear_cache' ), 5 );
	}

	/**
	 * Plugin basename.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private static function basename() {
		return plugin_basename( GR_CLICKUP_MAIN_FILE );
	}

	/**
	 * Supply the latest release to WordPress, which compares versions itself.
	 *
	 * @since 1.0.0
	 * @param array|false $update      Existing update data.
	 * @param array       $plugin_data Plugin headers.
	 * @param string      $plugin_file Plugin basename.
	 * @return array|false
	 */
	public static function filter_update( $update, $plugin_data, $plugin_file ) {
		if ( self::basename() !== $plugin_file ) {
			return $update;
		}

		$release = self::get_release();
		if ( empty( $release ) ) {
			return $update;
		}

		return array(
			'slug'         => GR_CLICKUP_RELEASE_SLUG,
			'version'      => $release['version'],
			'url'          => 'https://github.com/' . GR_CLICKUP_GITHUB_REPO,
			'package'      => $release['package'],
			'requires'     => isset( $plugin_data['RequiresWP'] ) ? $plugin_data['RequiresWP'] : '',
			'requires_php' => isset( $plugin_data['RequiresPHP'] ) ? $plugin_data['RequiresPHP'] : '',
		);
	}

	/**
	 * Fill the "View details" window.
	 *
	 * @since 1.0.0
	 * @param false|object|array $result Default result.
	 * @param string             $action API action.
	 * @param object             $args   Request arguments.
	 * @return false|object|array
	 */
	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || ! isset( $args->slug ) || GR_CLICKUP_RELEASE_SLUG !== $args->slug ) {
			return $result;
		}

		$release = self::get_release();
		$headers = get_file_data(
			GR_CLICKUP_MAIN_FILE,
			array(
				'name'         => 'Plugin Name',
				'uri'          => 'Plugin URI',
				'description'  => 'Description',
				'requires'     => 'Requires at least',
				'requires_php' => 'Requires PHP',
			),
			'plugin'
		);

		return (object) array(
			'name'          => $headers['name'],
			'slug'          => GR_CLICKUP_RELEASE_SLUG,
			'version'       => $release ? $release['version'] : GR_CLICKUP_VERSION,
			'author'        => '<a href="https://wpmantis.com">WP Mantis</a>',
			'homepage'      => $headers['uri'],
			'requires'      => $headers['requires'],
			'requires_php'  => $headers['requires_php'],
			'last_updated'  => $release ? $release['date'] : '',
			'download_link' => $release ? $release['package'] : '',
			'sections'      => array(
				'description' => '<p>' . esc_html( $headers['description'] ) . '</p>',
				'changelog'   => self::format_changelog( $release ? $release['changelog'] : '' ),
			),
		);
	}

	/**
	 * Forget the cached release, so the Updates screen always checks again.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function clear_cache() {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * Latest full release on GitHub (pre-releases are not included).
	 *
	 * @since 1.0.0
	 * @return array Release data, or an empty array when there is none to offer.
	 */
	private static function get_release() {
		$cached = get_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_get(
			'https://api.github.com/repos/' . GR_CLICKUP_GITHUB_REPO . '/releases/latest',
			array(
				'timeout' => 15,
				'headers' => array( 'Accept' => 'application/vnd.github+json' ),
			)
		);

		$release = array();
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$release = self::parse_release( json_decode( wp_remote_retrieve_body( $response ), true ) );
		}

		// Keep a miss for an hour only, so an outage or a zip still being built doesn't hide an update for long.
		set_transient( self::CACHE_KEY, $release, $release ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );

		return $release;
	}

	/**
	 * Read the parts of a GitHub release this class needs.
	 *
	 * @since 1.0.0
	 * @param mixed $data Decoded API response.
	 * @return array Empty when the release has no installable zip.
	 */
	private static function parse_release( $data ) {
		if ( ! is_array( $data ) || empty( $data['tag_name'] ) || empty( $data['assets'] ) || ! is_array( $data['assets'] ) ) {
			return array();
		}

		foreach ( $data['assets'] as $asset ) {
			if ( isset( $asset['name'], $asset['browser_download_url'] ) && GR_CLICKUP_RELEASE_SLUG . '.zip' === $asset['name'] ) {
				return array(
					'version'   => ltrim( (string) $data['tag_name'], 'vV' ),
					'package'   => esc_url_raw( $asset['browser_download_url'] ),
					'date'      => empty( $data['published_at'] ) ? '' : gmdate( 'Y-m-d', strtotime( $data['published_at'] ) ),
					'changelog' => isset( $data['body'] ) ? (string) $data['body'] : '',
				);
			}
		}

		return array();
	}

	/**
	 * Turn release notes into a plain list.
	 *
	 * @since 1.0.0
	 * @param string $notes Release notes.
	 * @return string
	 */
	private static function format_changelog( $notes ) {
		$items = '';
		foreach ( explode( "\n", $notes ) as $line ) {
			$line = trim( preg_replace( '/^\s*(?:[-*]|#{1,6})\s+/', '', $line ) );
			if ( '' !== $line ) {
				$items .= '<li>' . esc_html( $line ) . '</li>';
			}
		}

		if ( '' === $items ) {
			return '<p><a href="' . esc_url( 'https://github.com/' . GR_CLICKUP_GITHUB_REPO . '/releases' ) . '">' . esc_html__( 'See the release notes on GitHub.', 'gr-clickup' ) . '</a></p>';
		}

		return '<ul>' . $items . '</ul>';
	}
}
