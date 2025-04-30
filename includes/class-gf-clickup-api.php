<?php
/**
 * ClickUp API Class
 *
 * Handles all API interactions with the ClickUp API
 *
 * @package gf-clickup
 * @since 1.0.0
 */

// Prevent direct access
defined( 'ABSPATH' ) || die( 'Access denied.' );

/**
 * GF_ClickUp_API class.
 *
 * @since 1.0.0
 */
class GF_ClickUp_API {

    /**
     * Logging instance.
     *
     * @since 1.0.0
     * @var GFAddOn $logging
     */
    private $logging;

    /**
     * Base URL for the ClickUp API.
     *
     * @since 1.0.0
     * @var string
     */
    private $api_base_url = 'https://api.clickup.com/api/';

    /**
     * API token instance variable.
     *
     * @since 1.0.0
     * @var string
     */
    private $api_token = null;

    /**
     * Constructor.
     *
     * @since 1.0.0
     * @param GFAddOn $logging GFAddOn instance for logging.
     */
    public function __construct( $logging ) {
        $this->logging = $logging;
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
     * Get the stored API token.
     *
     * @since 1.0.0
     * @return string|null
     */
    public function get_api_token() {
        if ( $this->api_token !== null ) {
            return $this->api_token;
        }

        $token = get_option( 'gf_clickup_api_token' );
        
        if ( empty( $token ) ) {
            // Fallback to the plugin settings
            $plugin_settings = get_option( 'gravityformsaddon_gf-clickup_settings' );
            $token = isset( $plugin_settings['api_token'] ) ? $plugin_settings['api_token'] : '';
            
            if ( ! empty( $token ) ) {
                // Save the token in the dedicated option for future use
                update_option( 'gf_clickup_api_token', $token, false );
            }
        }
        
        $this->log_debug( __METHOD__ . '(): API token ' . ( empty( $token ) ? 'not found' : 'found' ) );
        $this->api_token = $token;
        
        return $token;
    }

    /**
     * Make an authenticated request to the ClickUp API.
     *
     * @since 1.0.0
     * @param string $endpoint The API endpoint to call.
     * @param array  $args     Additional wp_remote_request arguments.
     * @param string $api_version API version to use.
     * @return array|WP_Error The response or WP_Error on failure.
     */
    public function request( $endpoint, $args = array(), $api_version = 'v2' ) {
        $token = $this->get_api_token();
        
        if ( empty( $token ) ) {
            $this->log_error( __METHOD__ . '(): No API token configured' );
            return new WP_Error( 'no_token', 'No API token configured' );
        }

        // Validate endpoint (basic security check)
        $endpoint = preg_replace( '/[^a-zA-Z0-9\/_-]/', '', $endpoint );
        
        $default_args = array(
            'headers' => array(
                'Authorization' => $token,
                'Content-Type'  => 'application/json'
            ),
            'method'  => 'GET',
            'timeout' => 30
        );

        $args = wp_parse_args( $args, $default_args );
        
        $url = $this->api_base_url . $api_version . '/' . ltrim( $endpoint, '/' );

        $this->log_debug( __METHOD__ . "(): Making request to {$url}" );
        
        // Don't log sensitive information in production
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            if ( ! empty( $args['body'] ) ) {
                $body_data = json_decode( $args['body'], true );
                // Remove or mask sensitive fields
                if ( isset( $body_data['password'] ) ) {
                    $body_data['password'] = '***';
                }
                $this->log_debug( __METHOD__ . "(): Request body: " . wp_json_encode( $body_data ) );
            }
        }

        $response = wp_remote_request( $url, $args );

        if ( is_wp_error( $response ) ) {
            $this->log_error( __METHOD__ . '(): Request failed - ' . $response->get_error_message() );
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );
        $data = json_decode( $response_body, true );

        // Log limited response info
        $this->log_debug( __METHOD__ . "(): Response code: {$response_code}" );
        
        // Only log detailed responses in debug mode
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            $this->log_debug( __METHOD__ . "(): Response body: " . $this->sanitize_log_data( $response_body ) );
        }

        if ( $response_code === 401 ) {
            // Token might be invalid - clear it
            delete_option( 'gf_clickup_api_token' );
            $this->log_error( __METHOD__ . '(): API token is invalid' );
            return new WP_Error( 'invalid_token', 'API token is invalid' );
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

        // Try to get cached workspaces first
        $cached = get_transient( 'gf_clickup_workspaces_' . md5( $token ) );
        if ( $cached !== false ) {
            $this->log_debug( __METHOD__ . '(): Using cached workspaces' );
            $teams = $cached;
        } else {
            // Get fresh data from API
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
            // Cache the response for 24 hours
            set_transient( 'gf_clickup_workspaces_' . md5( $token ), $teams, DAY_IN_SECONDS );
        }

        $choices = array(
            array(
                'label' => esc_html__( 'Select a Workspace', 'gf-clickup' ),
                'value' => ''
            )
        );

        foreach ( $teams as $team ) {
            if ( ! isset( $team['name'] ) || ! isset( $team['id'] ) ) {
                continue;
            }
            
            $choices[] = array(
                'label' => esc_html( $team['name'] ),
                'value' => esc_attr( (string) $team['id'] )  // Ensure ID is a string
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

        // Sanitize workspace ID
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
                    'value' => esc_attr( $space['id'] )
                );
            }
        }
        
        return $spaces;
    }

    /**
     * Get lists from a space.
     *
     * @since 1.0.0
     * @param string $space_id Space ID.
     * @return array Array of list choices.
     */
    public function get_lists_from_space( $space_id ) {
        if ( empty( $space_id ) ) {
            return array();
        }

        // Sanitize space ID
        $space_id = sanitize_text_field( $space_id );
        
        // Get lists directly from the space
        $response = $this->request( "space/{$space_id}/list" );
        
        if ( is_wp_error( $response ) ) {
            $this->log_error( __METHOD__ . '(): Failed to fetch lists - ' . $response->get_error_message() );
            return array();
        }
        
        $lists = array();
        
        // Add lists from the space
        if ( isset( $response['lists'] ) && is_array( $response['lists'] ) ) {
            foreach ( $response['lists'] as $list ) {
                $lists[] = array(
                    'value'    => esc_attr( $list['id'] ),
                    'label'    => esc_html( $list['name'] ),
                    'statuses' => isset( $list['statuses'] ) ? $list['statuses'] : array()
                );
            }
        }
        
        // Get folders and their lists
        $folders_response = $this->request( "space/{$space_id}/folder" );
        if ( ! is_wp_error( $folders_response ) && isset( $folders_response['folders'] ) ) {
            foreach ( $folders_response['folders'] as $folder ) {
                if ( isset( $folder['lists'] ) && is_array( $folder['lists'] ) ) {
                    foreach ( $folder['lists'] as $list ) {
                        $lists[] = array(
                            'value'    => esc_attr( $list['id'] ),
                            'label'    => esc_html( $folder['name'] . ' → ' . $list['name'] ),
                            'statuses' => isset( $list['statuses'] ) ? $list['statuses'] : array()
                        );
                    }
                }
            }
        }
        
        return $lists;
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
                    'label' => esc_html__( 'Select a Status', 'gf-clickup' ),
                    'value' => ''
                )
            );
        }

        // Sanitize list ID
        $list_id = sanitize_text_field( $list_id );
        
        $response = $this->request( "list/{$list_id}" );
        if ( is_wp_error( $response ) ) {
            $this->log_error( __METHOD__ . '(): Failed to fetch list statuses - ' . $response->get_error_message() );
            return array(
                array(
                    'label' => esc_html__( 'Error loading statuses', 'gf-clickup' ),
                    'value' => ''
                )
            );
        }

        $choices = array(
            array(
                'label' => esc_html__( 'Select a Status', 'gf-clickup' ),
                'value' => ''
            )
        );

        if ( isset( $response['statuses'] ) && is_array( $response['statuses'] ) ) {
            foreach ( $response['statuses'] as $status ) {
                $choices[] = array(
                    'label' => esc_html( ucfirst( $status['status'] ) ),
                    'value' => esc_attr( $status['status'] )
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

        // Temporarily set the token for this request
        $original_token = $this->api_token;
        $this->api_token = $token;

        try {
            $response = $this->request( 'team' );

            // Restore original token
            $this->api_token = $original_token;

            if ( is_wp_error( $response ) ) {
                $this->log_error( __METHOD__ . '(): Failed to validate token - ' . $response->get_error_message() );
                return false;
            }

            if ( ! isset( $response['teams'] ) ) {
                $this->log_error( __METHOD__ . '(): Invalid token response - teams not found' );
                return false;
            }

            // Store workspaces data in a transient for 24 hours
            set_transient( 'gf_clickup_workspaces_' . md5( $token ), $response['teams'], DAY_IN_SECONDS );
            
            // Store the token in WordPress options
            update_option( 'gf_clickup_api_token', $token, false );
            
            return true;

        } catch ( Exception $e ) {
            $this->log_error( __METHOD__ . '(): Exception during token validation - ' . $e->getMessage() );
            // Restore original token
            $this->api_token = $original_token;
            return false;
        }
    }

    /**
     * Create a task in ClickUp.
     *
     * @since 1.0.0
     * @param array $task_data Task data.
     * @param string $list_id List ID.
     * @return array|WP_Error Response or error.
     */
    public function create_task( $task_data, $list_id ) {
        if ( empty( $list_id ) ) {
            return new WP_Error( 'missing_list_id', 'List ID is required' );
        }

        // Sanitize list ID
        $list_id = sanitize_text_field( $list_id );
        
        // Sanitize task data
        $sanitized_data = array(
            'name'        => isset( $task_data['name'] ) ? sanitize_text_field( $task_data['name'] ) : '',
            'description' => isset( $task_data['description'] ) ? sanitize_textarea_field( $task_data['description'] ) : '',
            'status'      => isset( $task_data['status'] ) ? sanitize_text_field( $task_data['status'] ) : '',
            'assignees'   => isset( $task_data['assignees'] ) && is_array( $task_data['assignees'] ) 
                ? array_map( 'sanitize_text_field', $task_data['assignees'] ) 
                : array(),
        );
        
        // Add due date if set
        if ( isset( $task_data['due_date'] ) && $task_data['due_date'] ) {
            $sanitized_data['due_date'] = absint( $task_data['due_date'] );
        }
        
        $this->log_debug( __METHOD__ . "(): Creating task in list {$list_id}" );
        
        return $this->request( "list/{$list_id}/task", array(
            'method' => 'POST',
            'body'   => wp_json_encode( $sanitized_data )
        ) );
    }

    /**
     * Create a document in ClickUp.
     *
     * @since 1.0.0
     * @param array $doc_data Document data.
     * @param string $workspace_id Workspace ID.
     * @param string $space_id Space ID.
     * @return array|WP_Error Response or error.
     */
    public function create_document( $doc_data, $workspace_id, $space_id ) {
        if ( empty( $workspace_id ) || empty( $space_id ) ) {
            return new WP_Error( 'missing_parameters', 'Workspace ID and Space ID are required' );
        }

        // Sanitize inputs
        $workspace_id = sanitize_text_field( $workspace_id );
        $space_id = sanitize_text_field( $space_id );
        
        // Sanitize document data
        $sanitized_data = array(
            'name'        => isset( $doc_data['name'] ) ? sanitize_text_field( $doc_data['name'] ) : '',
            'create_page' => false,
            'parent'      => array(
                'type' => 4,  // Space type
                'id'   => (string) $space_id
            )
        );
        
        $this->log_debug( __METHOD__ . "(): Creating document in workspace {$workspace_id}, space {$space_id}" );
        
        return $this->request( "workspaces/{$workspace_id}/docs", array(
            'method'  => 'POST',
            'body'    => wp_json_encode( $sanitized_data ),
            'headers' => array(
                'Authorization' => $this->get_api_token(),
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json'
            )
        ), 'v3' );
    }

    /**
     * Create a page with content in a document.
     *
     * @since 1.0.0
     * @param array $page_data Page data.
     * @param string $workspace_id Workspace ID.
     * @param string $doc_id Document ID.
     * @return array|WP_Error Response or error.
     */
    public function create_document_page( $page_data, $workspace_id, $doc_id ) {
        if ( empty( $workspace_id ) || empty( $doc_id ) ) {
            return new WP_Error( 'missing_parameters', 'Workspace ID and Document ID are required' );
        }

        // Sanitize inputs
        $workspace_id = sanitize_text_field( $workspace_id );
        $doc_id = sanitize_text_field( $doc_id );
        
        // Sanitize page data
        $sanitized_data = array(
            'name'    => isset( $page_data['name'] ) ? sanitize_text_field( $page_data['name'] ) : '',
            'content' => isset( $page_data['content'] ) ? sanitize_textarea_field( $page_data['content'] ) : ''
        );
        
        $this->log_debug( __METHOD__ . "(): Creating page in document {$doc_id}" );
        
        return $this->request( "workspaces/{$workspace_id}/docs/{$doc_id}/pages", array(
            'method'  => 'POST',
            'body'    => wp_json_encode( $sanitized_data ),
            'headers' => array(
                'Authorization' => $this->get_api_token(),
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json'
            )
        ), 'v3' );
    }

    /**
     * Log a debug message.
     *
     * @since 1.0.0
     * @param string $message Message to log.
     * @return void
     */
    private function log_debug( $message ) {
        if ( $this->logging && method_exists( $this->logging, 'log_debug' ) ) {
            $this->logging->log_debug( $message );
        }
    }

    /**
     * Log an error message.
     *
     * @since 1.0.0
     * @param string $message Message to log.
     * @return void
     */
    private function log_error( $message ) {
        if ( $this->logging && method_exists( $this->logging, 'log_error' ) ) {
            $this->logging->log_error( $message );
        }
    }

    /**
     * Sanitize data for logging to avoid exposing sensitive information.
     *
     * @since 1.0.0
     * @param string $data Data to sanitize.
     * @return string Sanitized data.
     */
    private function sanitize_log_data( $data ) {
        // Implement sanitization logic to mask sensitive fields
        $sanitized = $data;
        
        // If json, decode, sanitize, then re-encode
        $json_data = json_decode( $data, true );
        if ( $json_data ) {
            // Remove sensitive fields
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