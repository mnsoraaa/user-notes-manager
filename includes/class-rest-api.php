<?php
/**
 * REST API Class
 *
 * Provides REST API endpoints for accessing user notes.
 * Endpoint: GET /wp-json/user-notes/v1/notes/{user_id}
 */

// Prevent direct access to this file
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UNM_REST_API {

	/**
	 * Database handler instance
	 *
	 * @var UNM_Database
	 */
	private $database;

	/**
	 * API namespace
	 *
	 * @var string
	 */
	private $namespace = 'user-notes/v1';

	/**
	 * Constructor
	 *
	 * @param UNM_Database $database The database handler instance
	 */
	public function __construct( $database ) {
		$this->database = $database;
	}

	/**
	 * Register REST API routes
	 *
	 * PATTERN: WordPress REST API uses register_rest_route() to define endpoints
	 * Each route needs: namespace, route pattern, and configuration array
	 */
	public function register_routes() {
		// Route: GET /wp-json/user-notes/v1/notes/{user_id}
		// Get notes for a specific user
		register_rest_route(
			$this->namespace,                    // Namespace: 'user-notes/v1'
			'/notes/(?P<user_id>\d+)',          // REGEX: (?P<name>pattern) creates named parameter
			array(
				'methods'             => WP_REST_Server::READABLE,  // GET request
				'callback'            => array( $this, 'get_user_notes' ),
				'permission_callback' => array( $this, 'check_permission' ),  // REQUIRED in WP 5.5+
				'args'                => array(
					'user_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',                        // Converts to positive integer
						'validate_callback' => array( $this, 'validate_user_id' ),  // Custom validation
						'description'       => __( 'The user ID to fetch notes for.', 'user-notes-manager' ),
					),
				),
			)
		);

		// Route: GET /wp-json/user-notes/v1/notes
		// Get all notes
		register_rest_route(
			$this->namespace,
			'/notes',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_all_notes' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);
	}

	/**
	 * Get notes for a specific user
	 *
	 * @param WP_REST_Request $request The REST request object
	 * @return WP_REST_Response|WP_Error Response object or error
	 */
	public function get_user_notes( $request ) {
		// Get user_id from request parameter
		$user_id = $request->get_param( 'user_id' );

		// Get notes from database
		$notes = $this->database->get_notes( $user_id );

		// Get total count
		$count = $this->database->get_notes_count( $user_id );

		// Prepare response data
		$response_data = array(
			'success' => true,
			'user_id' => $user_id,
			'count'   => $count,
			'notes'   => $this->prepare_notes_for_response( $notes ),
		);

		// Return REST response
		return new WP_REST_Response( $response_data, 200 );
	}

	/**
	 * Get all notes
	 *
	 * @param WP_REST_Request $request The REST request object
	 * @return WP_REST_Response|WP_Error Response object or error
	 */
	public function get_all_notes( $request ) {
		// Get all notes from database
		$notes = $this->database->get_notes();

		// Get total count
		$count = $this->database->get_notes_count();

		// Prepare response data
		$response_data = array(
			'success' => true,
			'count'   => $count,
			'notes'   => $this->prepare_notes_for_response( $notes ),
		);

		// Return REST response
		return new WP_REST_Response( $response_data, 200 );
	}

	/**
	 * Prepare notes data for REST response
	 *
	 * DATA TRANSFORMATION: Converts raw database objects into structured JSON-friendly arrays
	 * This layer ensures consistent API output format and adds computed fields
	 *
	 * @param array $notes Array of note objects from database
	 * @return array Formatted notes array
	 */
	private function prepare_notes_for_response( $notes ) {
		$prepared_notes = array();

		foreach ( $notes as $note ) {
			$prepared_notes[] = array(
				'id'           => (int) $note->id,            // Type casting ensures JSON numbers
				'user_id'      => (int) $note->user_id,
				'display_name' => $note->display_name ? $note->display_name : __( 'Unknown User', 'user-notes-manager' ),
				'note'         => $note->note,                // Already sanitized in database
				'created_at'   => $note->created_at,          // Raw MySQL datetime (2025-01-15 14:30:00)
				'created_date' => date_i18n( get_option( 'date_format' ), strtotime( $note->created_at ) ),  // Formatted date
				'created_time' => date_i18n( get_option( 'time_format' ), strtotime( $note->created_at ) ),  // Formatted time
			);
		}

		return $prepared_notes;
	}

	/**
	 * Check if user has permission to access the endpoint
	 *
	 * SECURITY: Permission callback is REQUIRED in WordPress 5.5+
	 * Returns false = 401 Unauthorized, Returns true = allows access
	 *
	 * AUTHENTICATION METHODS (in order of execution):
	 * 1. Cookie-based (logged in to WordPress admin)
	 * 2. Application Passwords (production recommended)
	 * 3. Basic Auth via mu-plugin (local development only)
	 *
	 * @return bool True if user is authenticated, false otherwise
	 */
	public function check_permission() {
		// Allow only authenticated users to access the endpoint
		// You can customize this to be more restrictive (e.g., only admins)
		// Example: return current_user_can( 'manage_options' );
		return is_user_logged_in();
	}

	/**
	 * Validate user ID parameter
	 *
	 * @param int             $user_id The user ID to validate
	 * @param WP_REST_Request $request The REST request object
	 * @param string          $param   The parameter name
	 * @return bool True if valid, WP_Error otherwise
	 */
	public function validate_user_id( $user_id, $request, $param ) {
		// Check if user exists
		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return new WP_Error(
				'invalid_user_id',
				__( 'The specified user does not exist.', 'user-notes-manager' ),
				array( 'status' => 404 )
			);
		}

		return true;
	}
}
