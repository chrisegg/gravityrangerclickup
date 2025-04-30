<?php
/**
 * ClickUp Add-On for Gravity Forms
 *
 * @package   GravityForms-ClickUp
 * @author    Your Name
 * @copyright Copyright (c) 2025, Chris Eggleston
 * @license   GPL-2.0+
 * @since     1.0.0
 */

// Prevent direct access
defined( 'ABSPATH' ) || die( 'Access denied.' );

/**
 * GFClickUp class.
 *
 * Main class for the ClickUp Gravity Forms Add-On.
 *
 * @since 1.0.0
 */
class GFClickUp extends GFFeedAddOn {
	/**
	 * Version number of the Add-On.
	 *
	 * @since  1.0.0
	 * @var    string
	 */
	protected $_version = GF_CLICKUP_VERSION;
	
	/**
	 * Minimum required version of Gravity Forms.
	 *
	 * @since  1.0.0
	 * @var    string
	 */
	protected $_min_gravityforms_version = GF_CLICKUP_MIN_GF_VERSION;
	
	/**
	 * Slug used for the add-on.
	 *
	 * @since  1.0.0
	 * @var    string
	 */
	protected $_slug = 'gf-clickup';
	
	/**
	 * Path to the main plugin file.
	 *
	 * @since  1.0.0
	 * @var    string
	 */
	protected $_path = 'gf-clickup/gravityforms-clickup.php';
	
	/**
	 * Full path to this file.
	 *
	 * @since  1.0.0
	 * @var    string
	 */
	protected $_full_path = __FILE__;
	
	/**
	 * URL to the Gravity Forms website.
	 *
	 * @since  1.0.0
	 * @var    string
	 */
	protected $_url = 'https://www.gravityforms.com';
	
	/**
	 * Title of the plugin.
	 *
	 * @since  1.0.0
	 * @var    string
	 */
	protected $_title = 'Gravity Forms ClickUp Add-On';
	
	/**
	 * Short title of the plugin.
	 *
	 * @since  1.0.0
	 * @var    string
	 */
	protected $_short_title = 'ClickUp';

	/**
	 * Instance of the ClickUp API helper.
	 *
	 * @since  1.0.0
	 * @var    GF_ClickUp_API
	 */
	private $api;
	
	/**
	 * Instance of this class.
	 *
	 * @since  1.0.0
	 * @var    GFClickUp
	 */
	private static $_instance = null;

	/**
	 * Constructor
	 */
	public function __construct() {
		parent::__construct();
		
		// Include required files
		$this->includes();
		
		// Initialize API helper
		$this->api = new GF_ClickUp_API($this);
	}
	
	/**
	 * Include required files
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function includes() {
		// Include the API helper class
		if (!class_exists('GF_ClickUp_API')) {
			require_once(GF_CLICKUP_PATH . '/includes/class-gf-clickup-api.php');
		}
	}

	/**
	 * Get an instance of this class.
	 *
	 * @since  1.0.0
	 * @return GFClickUp
	 */
	public static function get_instance() {
		if ( self::$_instance == null ) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	/**
	 * Plugin initialization. Registers hooks and runs initial setup.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function init() {
		parent::init();
		
		// Clear all caches on plugin initialization
		$this->clear_all_caches();
		
		// Add menu and settings filters
		add_filter( 'gform_addon_navigation', array( $this, 'maybe_create_menu' ) );
		add_filter( 'gform_settings_header_buttons', array( $this, 'settings_header_buttons' ), 10, 2 );
		
		// Register AJAX handlers with proper capability checks
		add_action( 'wp_ajax_gf_clickup_get_spaces', array( $this, 'ajax_get_spaces' ) );
		add_action( 'wp_ajax_gf_clickup_get_folders', array( $this, 'ajax_get_folders' ) );
		add_action( 'wp_ajax_gf_clickup_get_lists', array( $this, 'ajax_get_lists' ) );
		add_action( 'wp_ajax_gf_clickup_get_statuses', array( $this, 'ajax_get_statuses' ) );
		add_action( 'wp_ajax_gf_clickup_validate_username', array( $this, 'ajax_validate_username' ) );
		
		// Enqueue admin scripts and styles
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
	}

	/**
	 * Get menu icon for the ClickUp Add-On.
	 *
	 * @since 1.0.0
	 * @return string SVG icon data
	 */
	public function get_menu_icon() {
		$svg_path = GF_CLICKUP_URL . 'assets/images/clickup-icon.svg';
		return $svg_path;
	}

	public function maybe_create_menu( $menus ) {
		// We don't want to add a menu item here since we already have one in Forms > Settings
		return $menus;
	}

	/**
	 * Configures the settings which should be rendered on the add-on settings tab.
	 *
	 * @since  1.0.0
	 * @return array
	 */
	public function plugin_settings_fields() {
		return array(
			array(
				'title'  => esc_html__( 'ClickUp API Settings', 'gf-clickup' ),
				'description' => sprintf(
					'<p>%s</p>',
					esc_html__( 'Connect your Gravity Forms to ClickUp by entering your API token below.', 'gf-clickup' )
				),
				'fields' => array(
					array(
						'name'              => 'api_token',
						'label'             => esc_html__( 'API Token', 'gf-clickup' ),
						'type'              => 'text',
						'class'             => 'medium',
						'required'          => true,
						'feedback_callback' => array( $this, 'validate_api_token' ),
						'tooltip'           => esc_html__( 'Enter your ClickUp API token to connect to your account.', 'gf-clickup' ),
						'description'       => esc_html__( 'The API token allows this plugin to connect to your ClickUp account.', 'gf-clickup' ),
					),
					array(
						'type'  => 'save',
						'value' => esc_html__( 'Save Settings', 'gf-clickup' ),
					),
					array(
						'type'  => 'html',
						'name'  => 'api_token_help',
						'html'  => $this->get_api_token_help_html(),
					),
				),
			),
		);
	}
	
	/**
	 * Get HTML for API token help section.
	 *
	 * @since  1.0.0
	 * @return string
	 */
	private function get_api_token_help_html() {
		ob_start();
		include GF_CLICKUP_PATH . 'includes/api-token-help.php';
		return ob_get_clean();
	}

	/**
	 * Validate API token and store workspace data if valid.
	 *
	 * @since  1.0.0
	 * @param string $value The token value to validate.
	 * @return bool
	 */
	public function validate_api_token( $value ) {
		if ( empty( $value ) ) {
			$this->log_error( __METHOD__ . '(): No API token provided for validation' );
			return false;
		}
		
		// Validate using API helper
		$is_valid = $this->api->validate_token( $value );
		
		if ( $is_valid ) {
			$this->log_debug( __METHOD__ . '(): API token validated successfully' );
		} else {
			$this->log_error( __METHOD__ . '(): API token validation failed' );
		}
		
		return $is_valid;
	}

	/**
	 * Get the stored API token.
	 *
	 * @return string|null
	 */
	private function get_api_token() {
		$token = get_option('gf_clickup_api_token');
		if (empty($token)) {
			$token = $this->get_plugin_setting('api_token');
			if (!empty($token)) {
				update_option('gf_clickup_api_token', $token, false);
			}
		}
		
		$this->log_debug(__METHOD__ . '(): API token ' . (empty($token) ? 'not found' : 'found'));
		return $token;
	}

	/**
	 * Make an authenticated request to the ClickUp API.
	 *
	 * @param string $endpoint The API endpoint to call.
	 * @param array $args Additional wp_remote_request arguments.
	 * @return array|WP_Error The response or WP_Error on failure.
	 */
	private function api_request($endpoint, $args = array(), $api_version = 'v2') {
		$token = $this->get_api_token();
		
		if (empty($token)) {
			$this->log_error(__METHOD__ . '(): No API token configured');
			return new WP_Error('no_token', 'No API token configured');
		}

		$default_args = array(
			'headers' => array(
				'Authorization' => $token,
				'Content-Type' => 'application/json'
			),
			'method' => 'GET',
			'timeout' => 30
		);

		$args = wp_parse_args($args, $default_args);
		
		$url = "https://api.clickup.com/api/{$api_version}/" . ltrim($endpoint, '/');

		$this->log_debug(__METHOD__ . "(): Making request to {$url}");
		if (!empty($args['body'])) {
			$this->log_debug(__METHOD__ . "(): Request body: " . print_r(json_decode($args['body'], true), true));
		}

		$response = wp_remote_request($url, $args);

		if (is_wp_error($response)) {
			$this->log_error(__METHOD__ . '(): Request failed - ' . $response->get_error_message());
			return $response;
		}

		$response_code = wp_remote_retrieve_response_code($response);
		$response_body = wp_remote_retrieve_body($response);
		$data = json_decode($response_body, true);

		// Log the full response for debugging
		$this->log_debug(__METHOD__ . "(): Response code: {$response_code}");
		$this->log_debug(__METHOD__ . "(): Response body: " . $response_body);

		if ($response_code === 401) {
			// Token might be invalid - clear it
			delete_option('gf_clickup_api_token');
			$this->log_error(__METHOD__ . '(): API token is invalid');
			return new WP_Error('invalid_token', 'API token is invalid');
		}

		if ($response_code < 200 || $response_code >= 300) {
			$error = isset($data['err']) ? $data['err'] : 'Unknown error';
			$this->log_error(__METHOD__ . "(): Request failed with code {$response_code} - {$error}");
			return new WP_Error('api_error', $error);
		}

		return $data;
	}

	/**
	 * Get workspaces from cache or API.
	 *
	 * @return array Array of workspace choices.
	 */
	private function get_workspaces() {
		$token = $this->get_api_token();
		
		if (empty($token)) {
			$this->log_debug(__METHOD__ . '(): No API token configured');
			return array();
		}

		// Try to get cached workspaces first
		$cached = get_transient('gf_clickup_workspaces_' . md5($token));
		if ($cached !== false) {
			$this->log_debug(__METHOD__ . '(): Using cached workspaces');
			$teams = $cached;
		} else {
			// Get fresh data from API
			$this->log_debug(__METHOD__ . '(): Fetching workspaces from API');
			$response = $this->api_request('team');
			
			if (is_wp_error($response)) {
				$this->log_error(__METHOD__ . '(): API request failed - ' . $response->get_error_message());
				return array();
			}
			
			$this->log_debug(__METHOD__ . '(): API Response: ' . print_r($response, true));
			
			if (!isset($response['teams']) || !is_array($response['teams'])) {
				$this->log_error(__METHOD__ . '(): Invalid response format - teams array not found');
				return array();
			}
			
			$teams = $response['teams'];
			// Cache the response
			set_transient('gf_clickup_workspaces_' . md5($token), $teams, HOUR_IN_SECONDS);
		}

		$choices = array(
			array(
				'label' => esc_html__('Select a Workspace', 'gf-clickup'),
				'value' => ''
			)
		);

		foreach ($teams as $team) {
			if (!isset($team['name']) || !isset($team['id'])) {
				$this->log_error(__METHOD__ . '(): Invalid team data - ' . print_r($team, true));
				continue;
			}
			
			$choices[] = array(
				'label' => esc_html($team['name']),
				'value' => (string)$team['id']  // Ensure ID is a string
			);
		}

		$this->log_debug(__METHOD__ . '(): Final workspace choices: ' . print_r($choices, true));
		return $choices;
	}

	private function get_spaces($workspace_id) {
		if (empty($workspace_id)) {
			$this->log_debug(__METHOD__ . '(): No workspace ID provided');
			return array();
		}

		$this->log_debug(__METHOD__ . "(): Getting spaces for workspace ID: {$workspace_id}");
		
		$response = $this->api_request("team/{$workspace_id}/space");
		
		if (is_wp_error($response)) {
			$this->log_error(__METHOD__ . '(): Failed to fetch spaces - ' . $response->get_error_message());
			return array();
		}
		
		if (!isset($response['spaces']) || !is_array($response['spaces'])) {
			$this->log_error(__METHOD__ . '(): Invalid response format - spaces array not found');
			return array();
		}
		
		$spaces = array();
		foreach ($response['spaces'] as $space) {
			if (isset($space['id']) && isset($space['name'])) {
				$spaces[] = array(
					'label' => $space['name'],
					'value' => $space['id']
				);
			}
		}
		
		$this->log_debug(__METHOD__ . "(): Found " . count($spaces) . " spaces");
		$this->log_debug(__METHOD__ . "(): Choices: " . print_r($spaces, true));
		
		return $spaces;
	}

	private function get_lists_from_space($space_id) {
		if (empty($space_id)) {
			$this->log_debug(__METHOD__ . '(): No space ID provided');
			return array();
		}

		$this->log_debug(__METHOD__ . "(): Fetching lists for space: {$space_id}");
		
		// First get lists directly from the space
		$response = $this->api_request("space/{$space_id}/list?archived=false");
		
		if (is_wp_error($response)) {
			$this->log_error(__METHOD__ . '(): Failed to fetch lists - ' . $response->get_error_message());
			return array();
		}
		
		$lists = array();
		
		// Add lists from the space
		if (isset($response['lists']) && is_array($response['lists'])) {
			foreach ($response['lists'] as $list) {
				$lists[] = array(
					'value' => $list['id'],
					'label' => $list['name'],
					'statuses' => isset($list['statuses']) ? $list['statuses'] : array()
				);
			}
		}
		
		// Get folders and their lists
		$folders_response = $this->api_request("space/{$space_id}/folder");
		if (!is_wp_error($folders_response) && isset($folders_response['folders'])) {
			foreach ($folders_response['folders'] as $folder) {
				if (isset($folder['lists']) && is_array($folder['lists'])) {
					foreach ($folder['lists'] as $list) {
						$lists[] = array(
							'value' => $list['id'],
							'label' => $folder['name'] . ' → ' . $list['name'],
							'statuses' => isset($list['statuses']) ? $list['statuses'] : array()
						);
					}
				}
			}
		}
		
		$this->log_debug(__METHOD__ . "(): Found " . count($lists) . " total lists");
		return $lists;
	}

	// Define feed settings (support both tasks and projects)
	public function feed_settings_fields() {
		$this->log_debug( __METHOD__ . '(): Building feed settings fields' );
		
		$feed_id = $this->get_current_feed_id();
		$workspace_id = $this->get_setting( 'workspace_id' );
		$space_id = $this->get_setting( 'space_id' );
		
		// Initialize choices arrays
		$workspace_choices = array();
		$space_choices = array( array( 'label' => esc_html__( 'Select a Space', 'gf-clickup' ), 'value' => '' ) );
		$list_choices = array( array( 'label' => esc_html__( 'Select a List', 'gf-clickup' ), 'value' => '' ) );
		
		// Get workspaces
		$workspaces = $this->api->get_workspaces();
		if ( ! empty( $workspaces ) ) {
			foreach ( $workspaces as $workspace ) {
				if ( isset( $workspace['label'] ) && isset( $workspace['value'] ) ) {
					$workspace_choices[] = array(
						'label' => esc_html( $workspace['label'] ),
						'value' => esc_attr( $workspace['value'] )
					);
				}
			}
		}
		
		// If we have a workspace ID, get the spaces
		if ( ! empty( $workspace_id ) ) {
			$spaces = $this->api->get_spaces( $workspace_id );
			if ( ! empty( $spaces ) ) {
				foreach ( $spaces as $space ) {
					$space_choices[] = array(
						'label' => esc_html( $space['label'] ),
						'value' => esc_attr( $space['value'] )
					);
				}
			}
		}
		
		// If we have a space ID, get the lists
		if ( ! empty( $space_id ) ) {
			$lists = $this->api->get_lists_from_space( $space_id );
			if ( ! empty( $lists ) ) {
				foreach ( $lists as $list ) {
					$list_choices[] = array(
						'label' => esc_html( $list['label'] ),
						'value' => esc_attr( $list['value'] )
					);
				}
			}
		}
		
		// Get status choices
		$list_id = $this->get_setting( 'list_id' );
		$status_choices = array( 
			array( 'label' => esc_html__( 'Select a Status', 'gf-clickup' ), 'value' => '' ) 
		);
		
		if ( !empty( $list_id ) ) {
			$response = $this->api->request( "list/{$list_id}" );
			if ( !is_wp_error( $response ) && isset( $response['statuses'] ) && is_array( $response['statuses'] ) ) {
				foreach ( $response['statuses'] as $status ) {
					$status_choices[] = array(
						'label' => esc_html( ucfirst( $status['status'] ) ),
						'value' => esc_attr( $status['status'] )
					);
				}
			}
		}
		
		$fields = array(
			array(
				'title'  => esc_html__( 'ClickUp Feed Settings', 'gf-clickup' ),
				'description' => esc_html__( 'Configure how form submissions will be sent to ClickUp.', 'gf-clickup' ),
				'fields' => array(
					array(
						'name'     => 'feed_name',
						'label'    => esc_html__( 'Feed Name', 'gf-clickup' ),
						'type'     => 'text',
						'required' => true,
						'class'    => 'medium',
						'tooltip'  => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Feed Name', 'gf-clickup' ),
							esc_html__( 'Enter a descriptive name to identify this feed. This will help you identify the feed in the feed list.', 'gf-clickup' )
						),
						'default_value' => $this->get_default_feed_name(),
					),
					array(
						'name'          => 'content_type',
						'label'         => esc_html__( 'Content Type', 'gf-clickup' ),
						'type'          => 'select',
						'required'      => true,
						'choices'       => array(
							array( 'label' => esc_html__( 'Create Task', 'gf-clickup' ), 'value' => 'task' ),
							array( 'label' => esc_html__( 'Create Document', 'gf-clickup' ), 'value' => 'doc' ),
						),
						'class'         => 'medium',
						'onchange'      => "jQuery(this).closest('form').submit();",
						'tooltip'       => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Content Type', 'gf-clickup' ),
							esc_html__( 'Select whether to create a task or a document in ClickUp.', 'gf-clickup' )
						),
					),
					array(
						'name'          => 'workspace_id',
						'label'         => esc_html__( 'Workspace', 'gf-clickup' ),
						'type'          => 'select',
						'required'      => true,
						'choices'       => $workspace_choices,
						'class'         => 'medium',
						'onchange'      => "jQuery(this).closest('form').submit();",
						'tooltip'       => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Workspace', 'gf-clickup' ),
							esc_html__( 'Select the ClickUp workspace where content will be created.', 'gf-clickup' )
						),
					),
					array(
						'name'          => 'space_id',
						'label'         => esc_html__( 'Space', 'gf-clickup' ),
						'type'          => 'select',
						'required'      => true,
						'choices'       => $space_choices,
						'class'         => 'medium',
						'dependency'    => array( 'field' => 'workspace_id', 'values' => array( '_notempty_' ) ),
						'onchange'      => "jQuery(this).closest('form').submit();",
						'tooltip'       => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Space', 'gf-clickup' ),
							esc_html__( 'Select the ClickUp space where content will be created.', 'gf-clickup' )
						),
					),
					array(
						'name'          => 'list_id',
						'label'         => esc_html__( 'List', 'gf-clickup' ),
						'type'          => 'select',
						'required'      => true,
						'choices'       => $list_choices,
						'class'         => 'medium',
						'dependency'    => array( 'field' => 'space_id', 'values' => array( '_notempty_' ) ),
						'onchange'      => "jQuery(this).closest('form').submit();",
						'tooltip'       => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'List', 'gf-clickup' ),
							esc_html__( 'Select the ClickUp list where content will be created.', 'gf-clickup' )
						),
						'dependency' => array( 'field' => 'content_type', 'values' => array( 'task' ) ),
					),
				),
			),
			array(
				'title'  => esc_html__( 'Content Details', 'gf-clickup' ),
				'description' => esc_html__( 'Configure the content details for your ClickUp item.', 'gf-clickup' ),
				'fields' => array(
					array(
						'name'  => 'task_name',
						'type'  => 'text',
						'class' => 'medium merge-tag-support mt-position-right',
						'label' => esc_html__( 'Task Name', 'gf-clickup' ),
						'tooltip' => sprintf(
							'<h6>%s</h6>%s',
							esc_html__( 'Task Name', 'gf-clickup' ),
							esc_html__( 'Enter a custom task name or use merge tags like {form_title} or {entry_date}.', 'gf-clickup' )
						),
						'dependency' => array( 'field' => 'content_type', 'values' => array( 'task' ) ),
					),
					array(
						'name'  => 'due_date',
						'type'  => 'text',
						'class' => 'medium merge-tag-support mt-position-right',
						'label' => esc_html__( 'Due Date', 'gf-clickup' ),
						'tooltip' => sprintf(
							'<h6>%s</h6>%s',
							esc_html__( 'Due Date', 'gf-clickup' ),
							esc_html__( 'Enter a custom due date or use merge tags like {entry_date} or {date:Y-m-d}.', 'gf-clickup' )
						),
						'dependency' => array( 'field' => 'content_type', 'values' => array( 'task' ) ),
					),
					array(
						'name'  => 'doc_name',
						'type'  => 'text',
						'class' => 'medium merge-tag-support mt-position-right',
						'label' => esc_html__( 'Document Name', 'gf-clickup' ),
						'tooltip' => sprintf(
							'<h6>%s</h6>%s',
							esc_html__( 'Document Name', 'gf-clickup' ),
							esc_html__( 'Enter a name for the document or use merge tags like {form_title} or {entry_date}.', 'gf-clickup' )
						),
						'dependency' => array( 'field' => 'content_type', 'values' => array( 'doc' ) ),
					),
					array(
						'name'  => 'content',
						'type'  => 'textarea',
						'class' => 'medium merge-tag-support mt-position-right',
						'label' => esc_html__( 'Content', 'gf-clickup' ),
						'tooltip' => sprintf(
							'<h6>%s</h6>%s',
							esc_html__( 'Content', 'gf-clickup' ),
							esc_html__( 'Enter the content for your task or document. You can use merge tags to include form field values. Example: {Name:1} submitted this form on {Date:2}. Use {all_fields} to include all form fields.', 'gf-clickup' )
						),
					),
					array(
						'name'          => 'task_status',
						'label'         => esc_html__( 'Task Status', 'gf-clickup' ),
						'type'          => 'select',
						'class'         => 'medium',
						'choices'       => $status_choices,
						'dependency'    => array( 'field' => 'list_id', 'values' => array( '_notempty_' ) ),
						'tooltip'       => sprintf(
							'<strong>%s</strong>%s',
							esc_html__( 'Task Status', 'gf-clickup' ),
							esc_html__( 'Select the default status for newly created tasks.', 'gf-clickup' )
						),
						'dependency' => array( 'field' => 'content_type', 'values' => array( 'task' ) ),
					),
					array(
						'name'          => 'assigned_user',
						'label'         => esc_html__( 'Assigned User', 'gf-clickup' ),
						'type'          => 'text',
						'class'         => 'medium',
						'tooltip'       => sprintf(
							'<h6>%s</h6>%s',
							esc_html__( 'Assigned User', 'gf-clickup' ),
							esc_html__( 'Enter the ClickUp username to assign the task to. Leave blank to create unassigned tasks.', 'gf-clickup' )
						),
						'dependency' => array( 'field' => 'content_type', 'values' => array( 'task' ) ),
					),
				),
			),
		);

		// Add conditional logic settings
		$fields[] = array(
			'title'  => esc_html__( 'Feed Conditions', 'gf-clickup' ),
			'description' => esc_html__( 'Configure when this feed should be processed.', 'gf-clickup' ),
			'fields' => array(
				array(
					'name'           => 'condition',
					'label'          => esc_html__( 'Conditional Logic', 'gf-clickup' ),
					'type'           => 'feed_condition',
					'checkbox_label' => esc_html__( 'Enable Conditional Logic', 'gf-clickup' ),
					'instructions'   => esc_html__( 'Process this feed if', 'gf-clickup' ),
					'tooltip'        => sprintf(
						'<strong>%s</strong>%s',
						esc_html__( 'Conditional Logic', 'gf-clickup' ),
						esc_html__( 'When conditional logic is enabled, form submissions will only be sent to ClickUp when the specified conditions are met. When disabled, all form submissions will be sent.', 'gf-clickup' )
					),
				),
			),
		);

		return $fields;
	}

	/**
	 * Process the feed and send data to ClickUp.
	 *
	 * @since  1.0.0
	 * @param array $feed  The feed object to be processed.
	 * @param array $entry The entry object currently being processed.
	 * @param array $form  The form object currently being processed.
	 * @return void
	 */
	public function process_feed( $feed, $entry, $form ) {
		$this->log_debug( __METHOD__ . '(): Processing feed for entry #' . $entry['id'] );

		// Get content type
		$content_type = $feed['meta']['content_type'];
		if ( empty( $content_type ) ) {
			$this->log_error( __METHOD__ . '(): Content type is not configured' );
			return;
		}
		
		// Get content
		$content = $feed['meta']['content'];
		if ( empty( $content ) ) {
			$this->log_error( __METHOD__ . '(): Content is required but not provided' );
			return;
		}
		
		// Process merge tags in content
		$content = GFCommon::replace_variables( $content, $form, $entry, false, false, false, 'text' );
		$content = sanitize_textarea_field( $content );
		
		// Process based on content type
		if ( $content_type === 'task' ) {
			$this->process_task_feed( $feed, $entry, $form, $content );
		} else {
			$this->process_document_feed( $feed, $entry, $form, $content );
		}
	}
	
	/**
	 * Process task creation feed.
	 *
	 * @since  1.0.0
	 * @param array  $feed    The feed object to be processed.
	 * @param array  $entry   The entry object currently being processed.
	 * @param array  $form    The form object currently being processed.
	 * @param string $content The processed content.
	 * @return void
	 */
	private function process_task_feed( $feed, $entry, $form, $content ) {
		// Get list ID
		$list_id = $feed['meta']['list_id']; 
		if ( empty( $list_id ) ) {
			$this->log_error( __METHOD__ . '(): List ID is required but not provided' );
			return;
		}
		
		// Get task name
		$task_name = $feed['meta']['task_name'];
		if ( empty( $task_name ) ) {
			$this->log_error( __METHOD__ . '(): Task name is required but not provided' );
			return;
		}
		
		// Process merge tags in task name
		if ( strpos( $task_name, '{' ) !== false ) {
			$task_name = GFCommon::replace_variables( $task_name, $form, $entry, false, false, false, 'text' );
		}
		$task_name = sanitize_text_field( $task_name );
		
		// Get due date
		$due_date = $feed['meta']['due_date'];
		if ( !empty( $due_date ) ) {
			if ( strpos( $due_date, '{' ) !== false ) {
				$due_date = GFCommon::replace_variables( $due_date, $form, $entry, false, false, false, 'text' );
			}
			$due_date = sanitize_text_field( $due_date );
		}
		
		// Get task status
		$task_status = $feed['meta']['task_status'];
		$task_status = $task_status ? sanitize_text_field( $task_status ) : '';
		
		// Get assigned user
		$assigned_user = $feed['meta']['assigned_user'];
		$assignees = array();
		
		if ( !empty( $assigned_user ) ) {
			// Get the workspace ID to find users
			$workspace_id = $feed['meta']['workspace_id'];
			if ( !empty( $workspace_id ) ) {
				$response = $this->api->request( "team/{$workspace_id}" );
				
				if ( !is_wp_error( $response ) ) {
					if ( isset( $response['team'] ) && isset( $response['team']['members'] ) ) {
						foreach ( $response['team']['members'] as $member ) {
							if ( isset( $member['user'] ) && isset( $member['user']['username'] ) && $member['user']['username'] === $assigned_user ) {
								$assignees[] = $member['user']['id'];
								break;
							}
						}
					}
				}
			}
		}
		
		// Prepare task data
		$task_data = array(
			'name'        => $task_name,
			'description' => $content,
			'status'      => $task_status,
			'assignees'   => $assignees,
		);
		
		if ( !empty( $due_date ) ) {
			$task_data['due_date'] = strtotime( $due_date ) * 1000; // Convert to milliseconds
		}
		
		$this->log_debug( __METHOD__ . "(): Creating task with payload: " . print_r( $task_data, true ) );
		
		// Create task using API helper
		$response = $this->api->create_task( $task_data, $list_id );
		
		if ( is_wp_error( $response ) ) {
			$this->log_error( __METHOD__ . '(): Failed to create task - ' . $response->get_error_message() );
			return;
		}
		
		$this->log_debug( __METHOD__ . "(): Task created successfully with ID: " . ( isset( $response['id'] ) ? $response['id'] : 'unknown' ) );
		
		// Add success note to entry
		$list_url = sprintf(
			'https://app.clickup.com/t/%s',
			isset( $response['id'] ) ? $response['id'] : 'unknown'
		);
		
		GFAPI::add_note(
			$entry['id'],
			0,
			sprintf( 'ClickUp (%s ID: %d)', $feed['meta']['feed_name'], $feed['id'] ),
			sprintf(
				'Task created successfully in ClickUp. Task URL: %s',
				esc_html( $list_url )
			),
			'success'
		);
	}

	/**
	 * Process document creation feed.
	 *
	 * @since  1.0.0
	 * @param array  $feed    The feed object to be processed.
	 * @param array  $entry   The entry object currently being processed.
	 * @param array  $form    The form object currently being processed.
	 * @param string $content The processed content.
	 * @return void
	 */
	private function process_document_feed( $feed, $entry, $form, $content ) {
		// Get document name
		$doc_name = $feed['meta']['doc_name'];
		if ( empty( $doc_name ) ) {
			$this->log_error( __METHOD__ . '(): Document name is required but not provided' );
			return;
		}
		
		// Process merge tags in document name
		if ( strpos( $doc_name, '{' ) !== false ) {
			$doc_name = GFCommon::replace_variables( $doc_name, $form, $entry, false, false, false, 'text' );
		}
		$doc_name = sanitize_text_field( $doc_name );
		
		// Get space ID
		$space_id = $feed['meta']['space_id'];
		if ( empty( $space_id ) ) {
			$this->log_error( __METHOD__ . '(): Space ID is required but not provided' );
			return;
		}
		
		// Get workspace ID
		$workspace_id = $feed['meta']['workspace_id'];
		if ( empty( $workspace_id ) ) {
			$this->log_error( __METHOD__ . '(): Workspace ID is required but not provided' );
			return;
		}
		
		// Prepare document data
		$document_data = array(
			'name'        => $doc_name,
			'create_page' => false,
			'parent'      => array(
				'type' => 4,  // Space type
				'id'   => (string) $space_id
			)
		);
		
		$this->log_debug( __METHOD__ . "(): Creating document with payload: " . print_r( $document_data, true ) );
		
		// Create document using API helper
		$response = $this->api->create_document( $document_data, $workspace_id, $space_id );
		
		if ( is_wp_error( $response ) ) {
			$this->log_error( __METHOD__ . '(): Failed to create document - ' . $response->get_error_message() );
			return;
		}
		
		$this->log_debug( __METHOD__ . "(): Document created successfully with ID: " . ( isset( $response['id'] ) ? $response['id'] : 'unknown' ) );
		
		// Get the document ID from the response
		$doc_id = isset( $response['id'] ) ? $response['id'] : null;
		if ( empty( $doc_id ) ) {
			$this->log_error( __METHOD__ . '(): Document ID not found in response' );
			return;
		}
		
		// Prepare page data
		$page_data = array(
			'name'    => $doc_name,
			'content' => $content
		);
		
		$this->log_debug( __METHOD__ . "(): Creating page with content for document ID: {$doc_id}" );
		
		// Create page with content using API helper
		$page_response = $this->api->create_document_page( $page_data, $workspace_id, $doc_id );
		
		if ( is_wp_error( $page_response ) ) {
			$this->log_error( __METHOD__ . '(): Failed to create page with content - ' . $page_response->get_error_message() );
		} else {
			$this->log_debug( __METHOD__ . "(): Page created successfully with content" );
		}
		
		// Add success note to entry
		$doc_url = sprintf(
			'https://app.clickup.com/docs/%s',
			$doc_id
		);
		
		GFAPI::add_note(
			$entry['id'],
			0,
			sprintf( 'ClickUp (%s ID: %d)', $feed['meta']['feed_name'], $feed['id'] ),
			sprintf(
				'Document created successfully in ClickUp. Document URL: %s',
				esc_html( $doc_url )
			),
			'success'
		);
	}

	// Optional: Add feed list columns
	public function feed_list_columns() {
		return array(
			'feed_name'       => 'Feed Name',
			'action_type'     => 'Action Type',
			'clickup_list_id' => 'List ID',
			'clickup_folder_id' => 'Folder ID',
		);
	}

	public function get_column_value_action_type( $feed ) {
		if (isset($feed['meta']['action_type'])) {
			return ucfirst( $feed['meta']['action_type'] );
		}
		return '';
	}

	public function settings_header_buttons() {
		// This method is required by the framework but we don't need any custom buttons
		return '';
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function enqueue_admin_scripts() {
		$screen = get_current_screen();
		
		// Check if we're on a relevant Gravity Forms admin page
		if ( ! $screen || strpos( $screen->id, 'toplevel_page_gf_edit_forms' ) === false ) {
			return;
		}
		
		// Get the plugin URL
		$plugin_url = GF_CLICKUP_URL;
		
		// Enqueue JavaScript
		wp_enqueue_script(
			'gf-clickup-admin',
			$plugin_url . 'assets/js/admin.js',
			array( 'jquery' ),
			$this->_version,
			true
		);
		
		// Enqueue CSS
		wp_enqueue_style(
			'gf-clickup-admin',
			$plugin_url . 'assets/css/admin.css',
			array(),
			$this->_version
		);
		
		// Localize the script with AJAX information
		wp_localize_script( 'gf-clickup-admin', 'GFClickUpAjax', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'gf_clickup_nonce' )
		));
	}

	/**
	 * AJAX handler for retrieving spaces from a workspace.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function ajax_get_spaces() {
		// Check nonce for security
		check_ajax_referer( 'gf_clickup_nonce', 'nonce' );
		
		// Verify user capability
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'gform_full_access' ) ) {
			wp_send_json_error( 'Insufficient permissions' );
			return;
		}

		// Validate and sanitize input
		$workspace_id = isset( $_POST['workspace_id'] ) ? sanitize_text_field( wp_unslash( $_POST['workspace_id'] ) ) : '';
		
		if ( empty( $workspace_id ) ) {
			wp_send_json_error( 'Workspace ID is required' );
			return;
		}

		// Get spaces using API helper
		$spaces = $this->api->get_spaces( $workspace_id );
		
		if ( empty( $spaces ) ) {
			wp_send_json_error( 'No spaces found' );
			return;
		}

		wp_send_json_success( $spaces );
	}

	/**
	 * AJAX handler for retrieving folders from a workspace.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function ajax_get_folders() {
		// Check nonce for security
		check_ajax_referer( 'gf_clickup_nonce', 'nonce' );
		
		// Verify user capability
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'gform_full_access' ) ) {
			wp_send_json_error( 'Insufficient permissions' );
			return;
		}

		// Validate and sanitize input
		$workspace_id = isset( $_POST['workspace_id'] ) ? sanitize_text_field( wp_unslash( $_POST['workspace_id'] ) ) : '';
		
		if ( empty( $workspace_id ) ) {
			wp_send_json_error( 'Workspace ID is required' );
			return;
		}

		// Get folders using API helper
		$folders = $this->get_folders_from_workspace( $workspace_id );
		
		if ( empty( $folders ) ) {
			wp_send_json_error( 'No folders found' );
			return;
		}

		wp_send_json_success( $folders );
	}

	private function get_folders_from_workspace($workspace_id) {
		$this->log_debug(__METHOD__ . "(): Starting folder fetch for workspace: {$workspace_id}");

		if (empty($workspace_id)) {
			$this->log_error(__METHOD__ . '(): No workspace ID provided');
			return array();
		}

		$token = $this->get_api_token();
		if (empty($token)) {
			$this->log_error(__METHOD__ . '(): No API token configured');
			return array();
		}

		// Clear any existing cache
		$cache_key = 'gf_clickup_folders_' . md5($token) . '_' . $workspace_id;
		delete_transient($cache_key);
		$this->log_debug(__METHOD__ . "(): Cleared folder cache for workspace: {$workspace_id}");

		// First, get all spaces in the workspace
		$this->log_debug(__METHOD__ . "(): Fetching spaces from API for workspace: {$workspace_id}");
		
		$spaces_endpoint = "team/{$workspace_id}/space";
		$spaces_response = $this->api_request($spaces_endpoint);
		
		if (is_wp_error($spaces_response)) {
			$this->log_error(__METHOD__ . '(): Spaces API request failed - ' . $spaces_response->get_error_message());
			return array();
		}
		
		$this->log_debug(__METHOD__ . "(): Spaces API Response: " . print_r($spaces_response, true));
		
		if (!isset($spaces_response['spaces']) || !is_array($spaces_response['spaces'])) {
			$this->log_error(__METHOD__ . '(): Invalid spaces response format - ' . print_r($spaces_response, true));
			return array();
		}
		
		$this->log_debug(__METHOD__ . "(): Found " . count($spaces_response['spaces']) . " spaces");
		
		// Initialize folders array
		$folders = array();
		
		// Get folders for each space
		foreach ($spaces_response['spaces'] as $space) {
			$this->log_debug(__METHOD__ . "(): Fetching folders for space: {$space['id']} ({$space['name']})");
			
			$folders_endpoint = "space/{$space['id']}/folder";
			$folders_response = $this->api_request($folders_endpoint);
			
			if (is_wp_error($folders_response)) {
				$this->log_error(__METHOD__ . "(): Folders API request failed for space {$space['id']} - " . $folders_response->get_error_message());
				continue;
			}
			
			$this->log_debug(__METHOD__ . "(): Folders API Response for space {$space['id']}: " . print_r($folders_response, true));
			
			if (isset($folders_response['folders']) && is_array($folders_response['folders'])) {
				foreach ($folders_response['folders'] as $folder) {
					$folders[] = array(
						'id' => $folder['id'],
						'name' => sprintf('%s - %s', $space['name'], $folder['name'])
					);
				}
			}
		}
		
		$this->log_debug(__METHOD__ . "(): Total folders found across all spaces: " . count($folders));

		$choices = array(
			array(
				'label' => esc_html__('Select a Folder', 'gf-clickup'),
				'value' => ''
			)
		);

		foreach ($folders as $folder) {
			$choices[] = array(
				'label' => $folder['name'],
				'value' => $folder['id']
			);
		}

		$this->log_debug(__METHOD__ . "(): Returning " . count($choices) . " folder choices");
		$this->log_debug(__METHOD__ . "(): Choices: " . print_r($choices, true));

		// Cache the new results
		set_transient($cache_key, $folders, HOUR_IN_SECONDS);
		$this->log_debug(__METHOD__ . "(): Cached new folders with key: {$cache_key}");

		return $choices;
	}

	/**
	 * AJAX handler for retrieving lists from a space.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function ajax_get_lists() {
		// Check nonce for security
		check_ajax_referer( 'gf_clickup_nonce', 'nonce' );
		
		// Verify user capability
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'gform_full_access' ) ) {
			wp_send_json_error( 'Insufficient permissions' );
			return;
		}

		// Validate and sanitize input
		$space_id = isset( $_POST['space_id'] ) ? sanitize_text_field( wp_unslash( $_POST['space_id'] ) ) : '';
		
		if ( empty( $space_id ) ) {
			wp_send_json_error( 'Space ID is required' );
			return;
		}

		// Get lists using API helper
		$lists = $this->api->get_lists_from_space( $space_id );
		
		if ( empty( $lists ) ) {
			wp_send_json_error( 'No lists found' );
			return;
		}

		wp_send_json_success( $lists );
	}

	/**
	 * AJAX handler for retrieving statuses from a list.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function ajax_get_statuses() {
		// Check nonce for security
		check_ajax_referer( 'gf_clickup_nonce', 'nonce' );
		
		// Verify user capability
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'gform_full_access' ) ) {
			wp_send_json_error( 'Insufficient permissions' );
			return;
		}

		// Validate and sanitize input
		$list_id = isset( $_POST['list_id'] ) ? sanitize_text_field( wp_unslash( $_POST['list_id'] ) ) : '';
		$feed_id = isset( $_POST['feed_id'] ) ? intval( $_POST['feed_id'] ) : 0;
		
		if ( empty( $list_id ) ) {
			wp_send_json_error( 'List ID is required' );
			return;
		}

		// Get current saved task status if feed ID is provided
		$current_status = '';
		if ( $feed_id > 0 ) {
			$feed = $this->get_feed( $feed_id );
			if ( $feed && isset( $feed['meta']['task_status'] ) ) {
				$current_status = $feed['meta']['task_status'];
			}
		}

		// Get list details including statuses
		$response = $this->api->request( "list/{$list_id}" );
		
		if ( is_wp_error( $response ) ) {
			$this->log_error( __METHOD__ . '(): Failed to fetch list statuses - ' . $response->get_error_message() );
			wp_send_json_error( 'Failed to fetch list statuses' );
			return;
		}
		
		// Process status data
		$statuses = array();
		if ( isset( $response['statuses'] ) && is_array( $response['statuses'] ) ) {
			foreach ( $response['statuses'] as $status ) {
				$statuses[] = array(
					'label' => ucfirst( $status['status'] ),
					'value' => $status['status'],
					'selected' => ($current_status === $status['status'])
				);
			}
		}
		
		if ( empty( $statuses ) ) {
			wp_send_json_error( 'No statuses found' );
			return;
		}

		wp_send_json_success( array(
			'statuses' => $statuses,
			'current_status' => $current_status
		) );
	}

	/**
	 * AJAX handler for validating a ClickUp username.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function ajax_validate_username() {
		// Check nonce for security
		check_ajax_referer( 'gf_clickup_nonce', 'nonce' );
		
		// Verify user capability
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'gform_full_access' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
			return;
		}

		// Validate and sanitize input
		$username = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '';
		$workspace_id = isset( $_POST['workspace_id'] ) ? sanitize_text_field( wp_unslash( $_POST['workspace_id'] ) ) : '';
		
		if ( empty( $username ) ) {
			wp_send_json_error( array( 'message' => 'Username is required' ) );
			return;
		}

		// Get the workspace ID to find users
		if ( empty( $workspace_id ) ) {
			wp_send_json_error( array( 'message' => 'Workspace ID is required' ) );
			return;
		}

		// Get team members to validate username
		$response = $this->api->request( "team/{$workspace_id}" );
	
		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => 'Failed to validate username' ) );
			return;
		}

		$valid = false;
		if ( isset( $response['team']['members'] ) && is_array( $response['team']['members'] ) && !empty( $response['team']['members'] ) ) {
			foreach ( $response['team']['members'] as $member ) {
				if ( isset( $member['user']['username'] ) && $member['user']['username'] == $username ) {
					$valid = true;
					break;
				} else if ( isset( $member['user']['email'] ) && $member['user']['email'] == $username ) {
					$valid = true;
					break;
				}
			}
		}

		if ( $valid ) {
			wp_send_json_success( array( 'message' => 'Valid username' ) );
		} else {
			wp_send_json_error( array( 'message' => 'Invalid username' ) );
		}
	}

	/**
	 * Clear all ClickUp related caches
	 *
	 * @since  1.0.0
	 * @return void
	 */
	private function clear_all_caches() {
		global $wpdb;
		
		$this->log_debug( __METHOD__ . '(): Starting cache clear' );
		
		// Clear workspace cache
		$token = $this->api->get_api_token();
		if ( $token ) {
			delete_transient( 'gf_clickup_workspaces_' . md5( $token ) );
			$this->log_debug( __METHOD__ . '(): Cleared workspace cache' );
			
			// Find and clear all folder caches
			$folder_cache_prefix = 'gf_clickup_folders_' . md5( $token );
			$wpdb->query( $wpdb->prepare(
				"DELETE FROM $wpdb->options WHERE option_name LIKE %s",
				'_transient_' . $folder_cache_prefix . '%'
			) );
			$this->log_debug( __METHOD__ . '(): Cleared all folder caches' );
		}
		
		$this->log_debug( __METHOD__ . '(): Cache clear completed' );
	}

	/**
	 * Get the default feed name for new feeds.
	 *
	 * @since  1.0.0
	 * @return string
	 */
	public function get_default_feed_name() {
		$feed_id = $this->get_current_feed_id();
		$this->log_debug( __METHOD__ . "(): Getting default feed name for feed ID: {$feed_id}" );
		
		// Only set default name for new feeds (no ID or empty ID)
		if ( empty( $feed_id ) ) {
			$feed_id = $this->get_next_feed_id();
			$this->log_debug( __METHOD__ . "(): Generated new feed ID: {$feed_id}" );
		}
		
		$feed_name = sprintf( '%s Feed %d', $this->_short_title, $feed_id );
		$this->log_debug( __METHOD__ . "(): Generated feed name: {$feed_name}" );
		
		return $feed_name;
	}

	/**
	 * Get the next available feed ID.
	 *
	 * @since  1.0.0
	 * @return int
	 */
	private function get_next_feed_id() {
		$feeds = $this->get_feeds();
		$max_id = 0;
		
		foreach ( $feeds as $feed ) {
			if ( isset( $feed['id'] ) && $feed['id'] > $max_id ) {
				$max_id = $feed['id'];
			}
		}
		
		return $max_id + 1;
	}
}
