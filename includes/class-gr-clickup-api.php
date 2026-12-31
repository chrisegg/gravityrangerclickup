<?php
/**
 * ClickUp API Class
 *
 * Handles all API interactions with the ClickUp API
 *
 * @package gr-clickup
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

/**
 * GR_ClickUp_API class.
 *
 * @since 1.0.0
 */
class GR_ClickUp_API {

	/**
	 * Add-on instance (for logging and settings key).
	 *
	 * @var GFFeedAddOn|null
	 */
	private $addon;

	/**
	 * Base URL for the ClickUp API.
	 *
	 * @var string
	 */
	private $api_base_url = 'https://api.clickup.com/api/';

	/**
	 * Cached credential string for this request cycle (personal override or resolved token).
	 *
	 * @var string|null
	 */
	private $api_token = null;

	/**
	 * Clear resolved credential cache (call after connect/disconnect or auth change).
	 *
	 * @return void
	 */
	public function clear_credential_cache() {
		$this->api_token = null;
	}

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 * @param GFFeedAddOn $addon Add-on instance.
	 */
	public function __construct( $addon ) {
		$this->addon = $addon;
	}

	/**
	 * Gravity Forms add-on settings option name.
	 *
	 * @return string
	 */
	private function get_addon_settings_option_name() {
		$slug = defined( 'GR_CLICKUP_SLUG' ) ? GR_CLICKUP_SLUG : 'gr-clickup';
		return 'gravityformsaddon_' . $slug . '_settings';
	}

	/**
	 * Set the API token.
	 *
	 * @since 1.0.0
	 * @param string $token API token.
	 * @return void
	 */
	public function set_api_token( $token ) {
		$this->api_token = $token;
	}

	/**
	 * OAuth access token option name.
	 *
	 * @return string
	 */
	public static function get_oauth_access_token_option_name() {
		return 'gr_clickup_oauth_access_token';
	}

	/**
	 * Get stored personal API token only (not OAuth).
	 *
	 * @return string
	 */
	private function get_stored_personal_token() {
		$token = get_option( 'gr_clickup_api_token' );

		if ( empty( $token ) ) {
			$plugin_settings = get_option( $this->get_addon_settings_option_name() );
			$token           = isset( $plugin_settings['api_token'] ) ? $plugin_settings['api_token'] : '';

			if ( ! empty( $token ) ) {
				update_option( 'gr_clickup_api_token', $token, false );
			}
		}

		return is_string( $token ) ? $token : '';
	}

	/**
	 * Resolve credential: OAuth access token takes precedence over personal token.
	 *
	 * @return array{secret:string,authorization:string,mode:string} mode is oauth|personal|instance_personal.
	 */
	private function resolve_auth_for_request() {
		if ( $this->api_token !== null ) {
			$secret = $this->api_token;
			return array(
				'secret'         => $secret,
				'authorization' => $secret,
				'mode'           => 'instance_personal',
			);
		}

		$oauth = get_option( self::get_oauth_access_token_option_name(), '' );
		if ( is_string( $oauth ) && $oauth !== '' ) {
			return array(
				'secret'         => $oauth,
				'authorization' => 'Bearer ' . $oauth,
				'mode'           => 'oauth',
			);
		}

		$personal = $this->get_stored_personal_token();
		return array(
			'secret'         => $personal,
			'authorization' => $personal,
			'mode'           => 'personal',
		);
	}

	/**
	 * Active credential string for caches and compatibility (OAuth access token or personal token).
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public function get_api_token() {
		if ( $this->api_token !== null ) {
			return $this->api_token;
		}

		$auth = $this->resolve_auth_for_request();
		$this->log_debug( __METHOD__ . '(): Credential ' . ( $auth['secret'] === '' ? 'not found' : 'found' ) );
		$this->api_token = $auth['secret'];

		return $this->api_token;
	}

	/**
	 * Make an authenticated request to the ClickUp API.
	 *
	 * @since 1.0.0
	 * @param string $endpoint    The API endpoint to call.
	 * @param array  $args        Additional wp_remote_request arguments.
	 * @param string $api_version API version to use.
	 * @return array|WP_Error The response or WP_Error on failure.
	 */
	public function request( $endpoint, $args = array(), $api_version = 'v2' ) {
		$auth = $this->resolve_auth_for_request();

		if ( $auth['secret'] === '' ) {
			$this->log_error( __METHOD__ . '(): No ClickUp credentials configured' );
			return new WP_Error( 'no_token', 'No ClickUp credentials configured' );
		}

		$endpoint = preg_replace( '/[^a-zA-Z0-9\/_\-\?=&]/', '', $endpoint );

		$base_headers = array(
			'Authorization' => $auth['authorization'],
			'Content-Type'  => 'application/json',
		);

		$default_args = array(
			'headers' => $base_headers,
			'method'  => 'GET',
			'timeout' => 30,
		);

		$args = wp_parse_args( $args, $default_args );

		$custom_headers = isset( $args['headers'] ) && is_array( $args['headers'] ) ? $args['headers'] : array();
		$args['headers'] = array_merge( $base_headers, $custom_headers );
		$args['headers']['Authorization'] = $auth['authorization'];

		$url = $this->api_base_url . $api_version . '/' . ltrim( $endpoint, '/' );

		$this->log_debug( __METHOD__ . "(): Making request to {$url}" );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			if ( ! empty( $args['body'] ) ) {
				$body_data = json_decode( $args['body'], true );
				if ( isset( $body_data['password'] ) ) {
					$body_data['password'] = '***';
				}
				$this->log_debug( __METHOD__ . '(): Request body: ' . wp_json_encode( $body_data ) );
			}
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			$this->log_error( __METHOD__ . '(): Request failed - ' . $response->get_error_message() );
			return $response;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );
		$data          = json_decode( $response_body, true );

		$this->log_debug( __METHOD__ . "(): Response code: {$response_code}" );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$this->log_debug( __METHOD__ . '(): Response body: ' . $this->sanitize_log_data( $response_body ) );
		}

		if ( 401 === $response_code ) {
			if ( 'oauth' === $auth['mode'] ) {
				delete_option( self::get_oauth_access_token_option_name() );
			} elseif ( 'personal' === $auth['mode'] || 'instance_personal' === $auth['mode'] ) {
				delete_option( 'gr_clickup_api_token' );
			}
			$this->clear_credential_cache();
			$this->log_error( __METHOD__ . '(): ClickUp credentials are invalid or expired' );
			return new WP_Error( 'invalid_token', 'ClickUp credentials are invalid or expired' );
		}

		if ( $response_code < 200 || $response_code >= 300 ) {
			$error = isset( $data['err'] ) ? $data['err'] : 'Unknown error';
			$this->log_error( __METHOD__ . "(): Request failed with code {$response_code} - {$error}" );
			return new WP_Error( 'api_error', $error );
		}

		return $data;
	}

	/**
	 * Get workspaces from cache or API.
	 *
	 * @since 1.0.0
	 * @return array Array of workspace choices.
	 */
	public function get_workspaces() {
		$token = $this->get_api_token();

		if ( empty( $token ) ) {
			$this->log_debug( __METHOD__ . '(): No API token configured' );
			return array();
		}

		$cached = get_transient( 'gr_clickup_workspaces_' . md5( $token ) );
		if ( false !== $cached ) {
			$this->log_debug( __METHOD__ . '(): Using cached workspaces' );
			$teams = $cached;
		} else {
			$this->log_debug( __METHOD__ . '(): Fetching workspaces from API' );
			$response = $this->request( 'team' );

			if ( is_wp_error( $response ) ) {
				$this->log_error( __METHOD__ . '(): API request failed - ' . $response->get_error_message() );
				return array();
			}

			if ( ! isset( $response['teams'] ) || ! is_array( $response['teams'] ) ) {
				$this->log_error( __METHOD__ . '(): Invalid response format - teams array not found' );
				return array();
			}

			$teams = $response['teams'];
			set_transient( 'gr_clickup_workspaces_' . md5( $token ), $teams, DAY_IN_SECONDS );
		}

		$choices = array(
			array(
				'label' => esc_html__( 'Select a Workspace', 'gr-clickup' ),
				'value' => '',
			),
		);

		foreach ( $teams as $team ) {
			if ( ! isset( $team['name'] ) || ! isset( $team['id'] ) ) {
				continue;
			}

			$choices[] = array(
				'label' => esc_html( $team['name'] ),
				'value' => esc_attr( (string) $team['id'] ),
			);
		}

		return $choices;
	}

	/**
	 * Get spaces for a workspace.
	 *
	 * @since 1.0.0
	 * @param string $workspace_id Workspace ID.
	 * @return array Array of space choices.
	 */
	public function get_spaces( $workspace_id ) {
		if ( empty( $workspace_id ) ) {
			return array();
		}

		$workspace_id = sanitize_text_field( $workspace_id );

		$response = $this->request( "team/{$workspace_id}/space" );

		if ( is_wp_error( $response ) ) {
			$this->log_error( __METHOD__ . '(): Failed to fetch spaces - ' . $response->get_error_message() );
			return array();
		}

		if ( ! isset( $response['spaces'] ) || ! is_array( $response['spaces'] ) ) {
			$this->log_error( __METHOD__ . '(): Invalid response format - spaces array not found' );
			return array();
		}

		$spaces = array();
		foreach ( $response['spaces'] as $space ) {
			if ( isset( $space['id'] ) && isset( $space['name'] ) ) {
				$spaces[] = array(
					'label' => esc_html( $space['name'] ),
					'value' => esc_attr( $space['id'] ),
				);
			}
		}

		return $spaces;
	}

	/**
	 * Get lists from a space (root lists + folder lists).
	 *
	 * @since 1.0.0
	 * @param string $space_id Space ID.
	 * @return array Array of list rows with value, label, statuses.
	 */
	public function get_lists_from_space( $space_id ) {
		if ( empty( $space_id ) ) {
			return array();
		}

		$space_id = sanitize_text_field( $space_id );

		$response = $this->request( "space/{$space_id}/list?archived=false" );

		if ( is_wp_error( $response ) ) {
			$this->log_error( __METHOD__ . '(): Failed to fetch lists - ' . $response->get_error_message() );
			return array();
		}

		$lists = array();

		if ( isset( $response['lists'] ) && is_array( $response['lists'] ) ) {
			foreach ( $response['lists'] as $list ) {
				$lists[] = array(
					'value'    => esc_attr( $list['id'] ),
					'label'    => esc_html( $list['name'] ),
					'statuses' => isset( $list['statuses'] ) ? $list['statuses'] : array(),
				);
			}
		}

		$folders_response = $this->request( "space/{$space_id}/folder" );
		if ( ! is_wp_error( $folders_response ) && isset( $folders_response['folders'] ) ) {
			foreach ( $folders_response['folders'] as $folder ) {
				if ( isset( $folder['lists'] ) && is_array( $folder['lists'] ) ) {
					foreach ( $folder['lists'] as $list ) {
						$lists[] = array(
							'value'    => esc_attr( $list['id'] ),
							'label'    => esc_html( $folder['name'] . ' → ' . $list['name'] ),
							'statuses' => isset( $list['statuses'] ) ? $list['statuses'] : array(),
						);
					}
				}
			}
		}

		return $lists;
	}

	/**
	 * Folder choices for a workspace (all spaces), for AJAX folder endpoint.
	 *
	 * @param string $workspace_id Workspace ID.
	 * @param bool   $use_cache    Whether to use transient cache.
	 * @return array List of choice arrays with label/value.
	 */
	public function get_folder_choices_for_workspace( $workspace_id, $use_cache = true ) {
		$this->log_debug( __METHOD__ . "(): Starting folder fetch for workspace: {$workspace_id}" );

		if ( empty( $workspace_id ) ) {
			$this->log_error( __METHOD__ . '(): No workspace ID provided' );
			return array();
		}

		$token = $this->get_api_token();
		if ( empty( $token ) ) {
			$this->log_error( __METHOD__ . '(): No API token configured' );
			return array();
		}

		$cache_key = 'gr_clickup_folders_' . md5( $token ) . '_' . $workspace_id;

		if ( $use_cache ) {
			$cached = get_transient( $cache_key );
			if ( false !== $cached && is_array( $cached ) ) {
				return $cached;
			}
		}

		$spaces_response = $this->request( "team/{$workspace_id}/space" );

		if ( is_wp_error( $spaces_response ) ) {
			$this->log_error( __METHOD__ . '(): Spaces API request failed - ' . $spaces_response->get_error_message() );
			return array();
		}

		if ( ! isset( $spaces_response['spaces'] ) || ! is_array( $spaces_response['spaces'] ) ) {
			$this->log_error( __METHOD__ . '(): Invalid spaces response format' );
			return array();
		}

		$folders = array();

		foreach ( $spaces_response['spaces'] as $space ) {
			$folders_response = $this->request( "space/{$space['id']}/folder" );

			if ( is_wp_error( $folders_response ) ) {
				$this->log_error( __METHOD__ . "(): Folders API request failed for space {$space['id']}" );
				continue;
			}

			if ( isset( $folders_response['folders'] ) && is_array( $folders_response['folders'] ) ) {
				foreach ( $folders_response['folders'] as $folder ) {
					$folders[] = array(
						'id'   => $folder['id'],
						'name' => sprintf( '%s - %s', $space['name'], $folder['name'] ),
					);
				}
			}
		}

		$choices = array(
			array(
				'label' => esc_html__( 'Select a Folder', 'gr-clickup' ),
				'value' => '',
			),
		);

		foreach ( $folders as $folder ) {
			$choices[] = array(
				'label' => $folder['name'],
				'value' => $folder['id'],
			);
		}

		set_transient( $cache_key, $choices, HOUR_IN_SECONDS );

		return $choices;
	}

	/**
	 * Get statuses for a list.
	 *
	 * @since 1.0.0
	 * @param string $list_id List ID.
	 * @return array Array of status choices.
	 */
	public function get_list_statuses( $list_id ) {
		if ( empty( $list_id ) ) {
			return array(
				array(
					'label' => esc_html__( 'Select a Status', 'gr-clickup' ),
					'value' => '',
				),
			);
		}

		$list_id = sanitize_text_field( $list_id );

		$response = $this->request( "list/{$list_id}" );
		if ( is_wp_error( $response ) ) {
			$this->log_error( __METHOD__ . '(): Failed to fetch list statuses - ' . $response->get_error_message() );
			return array(
				array(
					'label' => esc_html__( 'Error loading statuses', 'gr-clickup' ),
					'value' => '',
				),
			);
		}

		$choices = array(
			array(
				'label' => esc_html__( 'Select a Status', 'gr-clickup' ),
				'value' => '',
			),
		);

		if ( isset( $response['statuses'] ) && is_array( $response['statuses'] ) ) {
			foreach ( $response['statuses'] as $status ) {
				$choices[] = array(
					'label' => esc_html( ucfirst( $status['status'] ) ),
					'value' => esc_attr( $status['status'] ),
				);
			}
		}

		return $choices;
	}

	/**
	 * Validate API token by making a test request.
	 *
	 * @since 1.0.0
	 * @param string $token API token to validate.
	 * @return bool True if valid, false otherwise.
	 */
	public function validate_token( $token ) {
		if ( empty( $token ) ) {
			return false;
		}

		$original_token  = $this->api_token;
		$this->api_token = $token;

		try {
			$response = $this->request( 'team' );

			$this->api_token = $original_token;

			if ( is_wp_error( $response ) ) {
				$this->log_error( __METHOD__ . '(): Failed to validate token - ' . $response->get_error_message() );
				return false;
			}

			if ( ! isset( $response['teams'] ) ) {
				$this->log_error( __METHOD__ . '(): Invalid token response - teams not found' );
				return false;
			}

			set_transient( 'gr_clickup_workspaces_' . md5( $token ), $response['teams'], DAY_IN_SECONDS );
			update_option( 'gr_clickup_api_token', $token, false );
			delete_option( self::get_oauth_access_token_option_name() );
			$this->clear_credential_cache();

			return true;
		} catch ( Exception $e ) {
			$this->log_error( __METHOD__ . '(): Exception during token validation - ' . $e->getMessage() );
			$this->api_token = $original_token;
			return false;
		}
	}

	/**
	 * Exchange an OAuth authorization code for an access token (no auth header).
	 *
	 * @param string $client_id     OAuth client ID.
	 * @param string $client_secret OAuth client secret.
	 * @param string $code          Authorization code from redirect.
	 * @return array|WP_Error Response with access_token or error.
	 */
	public static function exchange_oauth_code( $client_id, $client_secret, $code ) {
		$response = wp_remote_post(
			'https://api.clickup.com/api/v2/oauth/token',
			array(
				'timeout' => 30,
				'headers' => array(
					'Content-Type' => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'client_id'     => $client_id,
						'client_secret' => $client_secret,
						'code'          => $code,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$http_code = wp_remote_retrieve_response_code( $response );
		$raw       = wp_remote_retrieve_body( $response );
		$data      = json_decode( $raw, true );

		if ( $http_code < 200 || $http_code >= 300 ) {
			$err = is_array( $data ) && isset( $data['err'] ) ? $data['err'] : __( 'Token exchange failed', 'gr-clickup' );
			return new WP_Error( 'oauth_token', $err );
		}

		if ( ! is_array( $data ) || empty( $data['access_token'] ) || ! is_string( $data['access_token'] ) ) {
			return new WP_Error( 'oauth_token', __( 'Invalid token response from ClickUp.', 'gr-clickup' ) );
		}

		return $data;
	}

	/**
	 * Create a task in ClickUp.
	 *
	 * @since 1.0.0
	 * @param array  $task_data Task data.
	 * @param string $list_id   List ID.
	 * @return array|WP_Error Response or error.
	 */
	public function create_task( $task_data, $list_id ) {
		if ( empty( $list_id ) ) {
			return new WP_Error( 'missing_list_id', 'List ID is required' );
		}

		$list_id = sanitize_text_field( $list_id );

		$sanitized_data = array(
			// Plain text for the API, already cleaned by the add-on; HTML sanitizing would strip text such as <name@example.com>.
			'name'        => isset( $task_data['name'] ) ? (string) $task_data['name'] : '',
			'description' => isset( $task_data['description'] ) ? (string) $task_data['description'] : '',
			'status'      => isset( $task_data['status'] ) ? sanitize_text_field( $task_data['status'] ) : '',
			'assignees'   => isset( $task_data['assignees'] ) && is_array( $task_data['assignees'] )
				? array_map( 'sanitize_text_field', $task_data['assignees'] )
				: array(),
		);

		if ( isset( $task_data['due_date'] ) && $task_data['due_date'] ) {
			$sanitized_data['due_date']      = absint( $task_data['due_date'] );
			$sanitized_data['due_date_time'] = ! empty( $task_data['due_date_time'] );
		}

		// Custom field values are prepared (typed) by GR_ClickUp_Field_Values before they get here.
		if ( ! empty( $task_data['custom_fields'] ) && is_array( $task_data['custom_fields'] ) ) {
			$sanitized_data['custom_fields'] = array_values( $task_data['custom_fields'] );
		}

		$this->log_debug( __METHOD__ . "(): Creating task in list {$list_id}" );

		return $this->request(
			"list/{$list_id}/task",
			array(
				'method' => 'POST',
				'body'   => wp_json_encode( $sanitized_data ),
			)
		);
	}

	/**
	 * Get the custom fields available on a list.
	 *
	 * @since 1.0.0-beta-5
	 * @param string $list_id   List ID.
	 * @param bool   $use_cache Whether a short-lived cached copy may be used.
	 * @return array|WP_Error Array of ClickUp custom field definitions or error.
	 */
	public function get_list_custom_fields( $list_id, $use_cache = true ) {
		if ( empty( $list_id ) ) {
			return new WP_Error( 'missing_list_id', 'List ID is required' );
		}

		$list_id   = sanitize_text_field( $list_id );
		$cache_key = 'gr_clickup_fields_' . md5( $this->get_api_token() . '_' . $list_id );

		if ( $use_cache ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$response = $this->request( "list/{$list_id}/field" );
		if ( is_wp_error( $response ) ) {
			$this->log_error( __METHOD__ . '(): Failed to fetch custom fields - ' . $response->get_error_message() );
			return $response;
		}

		$fields = isset( $response['fields'] ) && is_array( $response['fields'] ) ? $response['fields'] : array();
		set_transient( $cache_key, $fields, 10 * MINUTE_IN_SECONDS );

		return $fields;
	}

	/**
	 * Get a task.
	 *
	 * @since 1.0.0-beta-5
	 * @param string $task_id Task ID.
	 * @return array|WP_Error Task or error.
	 */
	public function get_task( $task_id ) {
		$task_id = $this->sanitize_id( $task_id );
		if ( '' === $task_id ) {
			return new WP_Error( 'missing_task_id', 'Task ID is required' );
		}

		return $this->request( "task/{$task_id}" );
	}

	/**
	 * Update a task's core properties (status, name, description, due date).
	 *
	 * @since 1.0.0-beta-5
	 * @param string $task_id   Task ID.
	 * @param array  $task_data Properties to change. Only the keys present are sent.
	 * @return array|WP_Error Updated task or error.
	 */
	public function update_task( $task_id, $task_data ) {
		$task_id = $this->sanitize_id( $task_id );
		if ( '' === $task_id ) {
			return new WP_Error( 'missing_task_id', 'Task ID is required' );
		}

		$body = array();
		foreach ( array( 'name', 'status' ) as $key ) {
			if ( isset( $task_data[ $key ] ) && '' !== $task_data[ $key ] ) {
				$body[ $key ] = sanitize_text_field( $task_data[ $key ] );
			}
		}
		if ( isset( $task_data['description'] ) && '' !== $task_data['description'] ) {
			$body['description'] = sanitize_textarea_field( $task_data['description'] );
		}
		if ( ! empty( $task_data['due_date'] ) ) {
			$body['due_date'] = absint( $task_data['due_date'] );
		}

		if ( empty( $body ) ) {
			return new WP_Error( 'nothing_to_update', 'No task properties to update' );
		}

		$this->log_debug( __METHOD__ . "(): Updating task {$task_id}" );

		return $this->request(
			"task/{$task_id}",
			array(
				'method' => 'PUT',
				'body'   => wp_json_encode( $body ),
			)
		);
	}

	/**
	 * Set one custom field value on a task.
	 *
	 * @since 1.0.0-beta-5
	 * @param string $task_id       Task ID.
	 * @param string $field_id      Custom field ID (UUID).
	 * @param mixed  $value         Prepared value (see GR_ClickUp_Field_Values).
	 * @param array  $value_options Optional value options, e.g. array( 'time' => true ) for dates.
	 * @return array|WP_Error Response or error.
	 */
	public function set_custom_field_value( $task_id, $field_id, $value, $value_options = array() ) {
		$task_id  = $this->sanitize_id( $task_id );
		$field_id = $this->sanitize_id( $field_id );
		if ( '' === $task_id || '' === $field_id ) {
			return new WP_Error( 'missing_parameters', 'Task ID and custom field ID are required' );
		}

		$body = array( 'value' => $value );
		if ( ! empty( $value_options ) ) {
			$body['value_options'] = $value_options;
		}

		return $this->request(
			"task/{$task_id}/field/{$field_id}",
			array(
				'method' => 'POST',
				'body'   => wp_json_encode( $body ),
			)
		);
	}

	/**
	 * Attach a local file to a task.
	 *
	 * @since 1.0.0-beta-6
	 * @param string $task_id   Task ID.
	 * @param string $file_path Absolute path of a readable file.
	 * @param string $file_name Name to give the attachment in ClickUp. Defaults to the file's own name.
	 * @return array|WP_Error Attachment details or error.
	 */
	public function attach_file( $task_id, $file_path, $file_name = '' ) {
		$task_id = $this->sanitize_id( $task_id );
		if ( '' === $task_id ) {
			return new WP_Error( 'missing_task_id', 'Task ID is required' );
		}
		if ( ! is_string( $file_path ) || ! is_file( $file_path ) || ! is_readable( $file_path ) ) {
			return new WP_Error( 'file_not_readable', 'File not found or not readable' );
		}

		$auth = $this->resolve_auth_for_request();
		if ( '' === $auth['secret'] ) {
			return new WP_Error( 'no_token', 'No ClickUp credentials configured' );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file read.
		$contents = file_get_contents( $file_path );
		if ( false === $contents ) {
			return new WP_Error( 'file_not_readable', 'File could not be read' );
		}

		$file_name = '' !== $file_name ? $file_name : basename( $file_path );
		$file_name = str_replace( array( '"', "\r", "\n" ), '', $file_name );
		$type      = wp_check_filetype( $file_path );
		$mime      = ! empty( $type['type'] ) ? $type['type'] : 'application/octet-stream';
		$boundary  = 'grclickup' . wp_generate_password( 24, false );

		$body  = '--' . $boundary . "\r\n";
		$body .= 'Content-Disposition: form-data; name="attachment"; filename="' . $file_name . '"' . "\r\n";
		$body .= 'Content-Type: ' . $mime . "\r\n\r\n";
		$body .= $contents . "\r\n";
		$body .= '--' . $boundary . "--\r\n";

		$this->log_debug( __METHOD__ . "(): Attaching {$file_name} to task {$task_id}" );

		$response = wp_remote_post(
			"https://api.clickup.com/api/v2/task/{$task_id}/attachment",
			array(
				'timeout' => 60,
				'headers' => array(
					'Authorization' => $auth['authorization'],
					'Content-Type'  => 'multipart/form-data; boundary=' . $boundary,
				),
				'body'    => $body,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			$message = is_array( $data ) && isset( $data['err'] ) ? $data['err'] : 'Attachment upload failed (HTTP ' . $code . ')';
			return new WP_Error( 'clickup_api_error', $message );
		}

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Find tasks in a list whose custom field holds a value.
	 *
	 * ClickUp's filter is used to narrow the search; the caller should still compare
	 * the returned values, because the filter matches loosely on some field types.
	 *
	 * @since 1.0.0-beta-6
	 * @param string $list_id  List ID.
	 * @param string $field_id Custom field ID.
	 * @param string $value    Value to look for.
	 * @return array|WP_Error Tasks (each with its custom_fields) or error.
	 */
	public function find_tasks_by_custom_field( $list_id, $field_id, $value ) {
		$list_id  = $this->sanitize_id( $list_id );
		$field_id = $this->sanitize_id( $field_id );
		if ( '' === $list_id || '' === $field_id || '' === (string) $value ) {
			return new WP_Error( 'missing_parameters', 'List ID, custom field ID and value are required' );
		}

		$auth = $this->resolve_auth_for_request();
		if ( '' === $auth['secret'] ) {
			return new WP_Error( 'no_token', 'No ClickUp credentials configured' );
		}

		$filter = wp_json_encode(
			array(
				array(
					'field_id' => $field_id,
					'operator' => '=',
					'value'    => (string) $value,
				),
			)
		);

		// Built here rather than through request(), which strips the characters a JSON filter needs.
		$url = 'https://api.clickup.com/api/v2/list/' . $list_id . '/task?include_closed=true&subtasks=false&custom_fields=' . rawurlencode( $filter );

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 30,
				'headers' => array( 'Authorization' => $auth['authorization'] ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			$message = is_array( $data ) && isset( $data['err'] ) ? $data['err'] : 'Task search failed (HTTP ' . $code . ')';
			return new WP_Error( 'clickup_api_error', $message );
		}

		return isset( $data['tasks'] ) && is_array( $data['tasks'] ) ? $data['tasks'] : array();
	}

	/**
	 * Add a comment to a task.
	 *
	 * @since 1.0.0-beta-6
	 * @param string $task_id    Task ID.
	 * @param string $text       Comment text.
	 * @param bool   $notify_all Whether ClickUp should notify everyone on the task.
	 * @return array|WP_Error Response or error.
	 */
	public function add_task_comment( $task_id, $text, $notify_all = true ) {
		$task_id = $this->sanitize_id( $task_id );
		$text    = trim( (string) $text );
		if ( '' === $task_id || '' === $text ) {
			return new WP_Error( 'missing_parameters', 'Task ID and comment text are required' );
		}

		return $this->request(
			"task/{$task_id}/comment",
			array(
				'method' => 'POST',
				'body'   => wp_json_encode(
					array(
						'comment_text' => $text,
						'notify_all'   => (bool) $notify_all,
					)
				),
			)
		);
	}

	/**
	 * Reduce an ID to the characters ClickUp uses in task and field IDs.
	 *
	 * @since 1.0.0-beta-5
	 * @param mixed $id Raw ID.
	 * @return string
	 */
	private function sanitize_id( $id ) {
		return is_scalar( $id ) ? preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $id ) : '';
	}

	/**
	 * Create a document in ClickUp.
	 *
	 * @since 1.0.0
	 * @param array  $doc_data     Document data.
	 * @param string $workspace_id Workspace ID.
	 * @param string $space_id     Space ID.
	 * @return array|WP_Error Response or error.
	 */
	public function create_document( $doc_data, $workspace_id, $space_id ) {
		if ( empty( $workspace_id ) || empty( $space_id ) ) {
			return new WP_Error( 'missing_parameters', 'Workspace ID and Space ID are required' );
		}

		$workspace_id = sanitize_text_field( $workspace_id );
		$space_id     = sanitize_text_field( $space_id );

		$sanitized_data = array(
			'name'        => isset( $doc_data['name'] ) ? (string) $doc_data['name'] : '',
			'create_page' => false,
			'parent'      => array(
				'type' => 4,
				'id'   => (string) $space_id,
			),
		);

		$this->log_debug( __METHOD__ . "(): Creating document in workspace {$workspace_id}, space {$space_id}" );

		return $this->request(
			"workspaces/{$workspace_id}/docs",
			array(
				'method'  => 'POST',
				'body'    => wp_json_encode( $sanitized_data ),
				'headers' => array(
					'Accept' => 'application/json',
				),
			),
			'v3'
		);
	}

	/**
	 * Create a page with content in a document.
	 *
	 * @since 1.0.0
	 * @param array  $page_data    Page data.
	 * @param string $workspace_id Workspace ID.
	 * @param string $doc_id       Document ID.
	 * @return array|WP_Error Response or error.
	 */
	public function create_document_page( $page_data, $workspace_id, $doc_id ) {
		if ( empty( $workspace_id ) || empty( $doc_id ) ) {
			return new WP_Error( 'missing_parameters', 'Workspace ID and Document ID are required' );
		}

		$workspace_id = sanitize_text_field( $workspace_id );
		$doc_id       = sanitize_text_field( $doc_id );

		$sanitized_data = array(
			'name'    => isset( $page_data['name'] ) ? (string) $page_data['name'] : '',
			'content' => isset( $page_data['content'] ) ? (string) $page_data['content'] : '',
		);

		$this->log_debug( __METHOD__ . "(): Creating page in document {$doc_id}" );

		return $this->request(
			"workspaces/{$workspace_id}/docs/{$doc_id}/pages",
			array(
				'method'  => 'POST',
				'body'    => wp_json_encode( $sanitized_data ),
				'headers' => array(
					'Accept' => 'application/json',
				),
			),
			'v3'
		);
	}

	/**
	 * Log a debug message.
	 *
	 * @param string $message Message to log.
	 * @return void
	 */
	private function log_debug( $message ) {
		if ( $this->addon && method_exists( $this->addon, 'log_debug' ) ) {
			$this->addon->log_debug( $message );
		}
	}

	/**
	 * Log an error message.
	 *
	 * @param string $message Message to log.
	 * @return void
	 */
	private function log_error( $message ) {
		if ( $this->addon && method_exists( $this->addon, 'log_error' ) ) {
			$this->addon->log_error( $message );
		}
	}

	/**
	 * Sanitize data for logging.
	 *
	 * @param string $data Raw data.
	 * @return string
	 */
	private function sanitize_log_data( $data ) {
		$sanitized = $data;
		$json_data = json_decode( $data, true );
		if ( $json_data ) {
			if ( isset( $json_data['token'] ) ) {
				$json_data['token'] = '***';
			}
			if ( isset( $json_data['api_key'] ) ) {
				$json_data['api_key'] = '***';
			}
			if ( isset( $json_data['Authorization'] ) ) {
				$json_data['Authorization'] = '***';
			}
			$sanitized = wp_json_encode( $json_data );
		}
		return $sanitized;
	}
}
