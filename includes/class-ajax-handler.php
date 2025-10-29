<?php
/**
 * AJAX Handler Class
 *
 * Handles all AJAX requests for dynamic note operations.
 * Implements security checks and returns JSON responses.
 */

// Prevent direct access to this file
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UNM_AJAX_Handler {

	/**
	 * Database handler instance
	 *
	 * @var UNM_Database
	 */
	private $database;

	/**
	 * Constructor
	 *
	 * @param UNM_Database $database The database handler instance
	 */
	public function __construct( $database ) {
		$this->database = $database;
	}

	/**
	 * Handle AJAX request to add a new note
	 *
	 * Security: Verifies nonce and user capabilities
	 */
	public function add_note() {
		// SECURITY CHECK #1: Verify nonce to prevent CSRF (Cross-Site Request Forgery)
		// The nonce is generated in PHP and verified here to ensure request came from our form
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'unm_nonce' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Security check failed.', 'user-notes-manager' ),
				),
				403 // HTTP 403 Forbidden status code
			);
		}

		// SECURITY CHECK #2: Verify user has admin capabilities
		// Only administrators should be able to add notes
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'user-notes-manager' ),
				),
				403
			);
		}

		// Sanitize input data from AJAX request (always sanitize user input!)
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$note    = isset( $_POST['note'] ) ? sanitize_textarea_field( $_POST['note'] ) : '';

		// Validate inputs
		if ( empty( $user_id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Please select a user.', 'user-notes-manager' ),
				),
				400
			);
		}

		if ( empty( $note ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Please enter a note.', 'user-notes-manager' ),
				),
				400
			);
		}

		// Create the note in database
		$note_id = $this->database->create_note( $user_id, $note );

		// Check if creation was successful
		if ( ! $note_id ) {
			wp_send_json_error(
				array(
					'message' => __( 'Failed to create note. The user may not exist.', 'user-notes-manager' ),
				),
				500
			);
		}

		// Get the newly created note to return complete data
		$new_note = $this->database->get_note( $note_id );

		// Send success response with the new note data
		wp_send_json_success(
			array(
				'message' => __( 'Note added successfully!', 'user-notes-manager' ),
				'note'    => $new_note,
			)
		);
	}

	/**
	 * Handle AJAX request to delete a note
	 *
	 * Security: Verifies nonce and user capabilities
	 */
	public function delete_note() {
		// Verify nonce for security
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'unm_nonce' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Security check failed.', 'user-notes-manager' ),
				),
				403
			);
		}

		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'user-notes-manager' ),
				),
				403
			);
		}

		// Get and sanitize note ID
		$note_id = isset( $_POST['note_id'] ) ? absint( $_POST['note_id'] ) : 0;

		// Validate note ID
		if ( empty( $note_id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid note ID.', 'user-notes-manager' ),
				),
				400
			);
		}

		// Delete the note from database
		$result = $this->database->delete_note( $note_id );

		// Check if deletion was successful
		if ( ! $result ) {
			wp_send_json_error(
				array(
					'message' => __( 'Failed to delete note. The note may not exist.', 'user-notes-manager' ),
				),
				500
			);
		}

		// Send success response
		wp_send_json_success(
			array(
				'message' => __( 'Note deleted successfully!', 'user-notes-manager' ),
				'note_id' => $note_id,
			)
		);
	}

	/**
	 * Handle AJAX request to get notes
	 *
	 * Optional: Get notes for a specific user or all notes
	 * Security: Verifies nonce and user capabilities
	 */
	public function get_notes() {
		// Verify nonce for security
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'unm_nonce' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Security check failed.', 'user-notes-manager' ),
				),
				403
			);
		}

		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'user-notes-manager' ),
				),
				403
			);
		}

		// Get optional user_id filter
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : null;

		// Get notes from database
		$notes = $this->database->get_notes( $user_id );

		// Get total count
		$total_count = $this->database->get_notes_count( $user_id );

		// Send success response with notes data
		wp_send_json_success(
			array(
				'notes' => $notes,
				'count' => $total_count,
			)
		);
	}
}
