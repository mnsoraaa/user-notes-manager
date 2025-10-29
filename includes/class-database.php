<?php
/**
 * Database Handler Class
 *
 * Handles all database operations for the User Notes Manager plugin.
 * Uses $wpdb for secure and efficient database interactions.
 *
 * SECURITY: All database queries use prepared statements to prevent SQL injection.
 * This class is the ONLY place where direct database operations should occur.
 */

// Prevent direct access to this file
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UNM_Database {

	/**
	 * The name of the custom database table
	 *
	 * @var string
	 */
	private $table_name;

	/**
	 * WordPress database object
	 *
	 * @var wpdb
	 */
	private $wpdb;

	/**
	 * Constructor - Initialize database properties
	 */
	public function __construct() {
		global $wpdb;
		$this->wpdb       = $wpdb;
		// Use WordPress table prefix (default: wp_) to follow WordPress conventions
		$this->table_name = $wpdb->prefix . 'user_notes';
	}

	/**
	 * Create the custom database table
	 *
	 * This method is called on plugin activation.
	 * Creates a table to store user notes with proper charset and collation.
	 */
	public function create_table() {
		// Get the charset and collation that WordPress is using (utf8mb4 recommended)
		$charset_collate = $this->wpdb->get_charset_collate();

		// SQL statement to create the table
		// IMPORTANT: dbDelta() requires very specific formatting:
		//  - Two spaces (not one) after PRIMARY KEY
		//  - No spaces around DEFAULT values
		//  - Space before opening parenthesis in KEY definitions
		$sql = "CREATE TABLE {$this->table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			note text NOT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id)
		) $charset_collate;";

		// Load the dbDelta function (WordPress database upgrade utility)
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Execute the SQL - dbDelta intelligently creates or updates tables
		dbDelta( $sql );
	}

	/**
	 * Create a new note for a user
	 *
	 * @param int    $user_id The WordPress user ID
	 * @param string $note    The note content
	 * @return int|false The insert ID on success, false on failure
	 */
	public function create_note( $user_id, $note ) {
		// STEP 1: Sanitize inputs (always sanitize first!)
		$user_id = absint( $user_id ); // Converts to positive integer
		$note    = sanitize_textarea_field( trim( $note ) ); // Removes HTML tags and extra whitespace

		// STEP 2: Validate that user exists in WordPress
		if ( ! get_userdata( $user_id ) ) {
			return false;
		}

		// STEP 3: Validate note is not empty after sanitization
		if ( empty( $note ) ) {
			return false;
		}

		// STEP 4: Insert using $wpdb->insert() which automatically prepares the statement
		// SECURITY: The format array (%d, %s) tells WordPress how to sanitize each value
		$result = $this->wpdb->insert(
			$this->table_name,
			array(
				'user_id'    => $user_id,
				'note'       => $note,
				'created_at' => current_time( 'mysql' ), // WordPress time in MySQL format
			),
			array(
				'%d', // user_id is integer (digit)
				'%s', // note is string
				'%s', // created_at is string (datetime)
			)
		);

		// Return the auto-generated ID of the inserted row, or false on failure
		return $result ? $this->wpdb->insert_id : false;
	}

	/**
	 * Get notes from the database
	 *
	 * @param int|null $user_id Optional. Get notes for a specific user. If null, get all notes.
	 * @return array Array of note objects
	 */
	public function get_notes( $user_id = null ) {
		// If user_id is provided, filter notes for that specific user
		if ( null !== $user_id ) {
			$user_id = absint( $user_id );

			// SECURITY: Use $wpdb->prepare() to safely insert user_id into query
			// %d placeholder prevents SQL injection by ensuring it's treated as integer
			$results = $this->wpdb->get_results(
				$this->wpdb->prepare(
					"SELECT n.*, u.display_name
					FROM {$this->table_name} n
					LEFT JOIN {$this->wpdb->users} u ON n.user_id = u.ID
					WHERE n.user_id = %d
					ORDER BY n.created_at DESC",
					$user_id
				)
			);
		} else {
			// Get all notes (no filtering) - no prepare() needed since no user input
			// LEFT JOIN ensures we get notes even if user was deleted
			$results = $this->wpdb->get_results(
				"SELECT n.*, u.display_name
				FROM {$this->table_name} n
				LEFT JOIN {$this->wpdb->users} u ON n.user_id = u.ID
				ORDER BY n.created_at DESC"
			);
		}

		// Always return an array (empty if no results) for consistent return type
		return $results ? $results : array();
	}

	/**
	 * Get a single note by ID
	 *
	 * @param int $note_id The note ID
	 * @return object|null The note object or null if not found
	 */
	public function get_note( $note_id ) {
		$note_id = absint( $note_id );

		// Use prepared statement for security
		$result = $this->wpdb->get_row(
			$this->wpdb->prepare(
				"SELECT n.*, u.display_name
				FROM {$this->table_name} n
				LEFT JOIN {$this->wpdb->users} u ON n.user_id = u.ID
				WHERE n.id = %d",
				$note_id
			)
		);

		return $result;
	}

	/**
	 * Delete a note from the database
	 *
	 * @param int $note_id The note ID to delete
	 * @return bool True on success, false on failure
	 */
	public function delete_note( $note_id ) {
		$note_id = absint( $note_id );

		// Delete using prepared statement (secure)
		$result = $this->wpdb->delete(
			$this->table_name,
			array( 'id' => $note_id ),
			array( '%d' )
		);

		// Returns number of rows affected (1 if deleted, 0 if not found)
		return $result > 0;
	}

	/**
	 * Drop the custom database table
	 *
	 * This method should be called during plugin uninstallation.
	 * WARNING: This will permanently delete all notes!
	 */
	public function drop_table() {
		// Drop the table (used during uninstall)
		$this->wpdb->query( "DROP TABLE IF EXISTS {$this->table_name}" );
	}

	/**
	 * Get the table name
	 *
	 * @return string The full table name with prefix
	 */
	public function get_table_name() {
		return $this->table_name;
	}

	/**
	 * Get count of notes for a user
	 *
	 * @param int $user_id The WordPress user ID
	 * @return int Number of notes
	 */
	public function get_notes_count( $user_id = null ) {
		if ( null !== $user_id ) {
			$user_id = absint( $user_id );

			// Use prepared statement
			$count = $this->wpdb->get_var(
				$this->wpdb->prepare(
					"SELECT COUNT(*) FROM {$this->table_name} WHERE user_id = %d",
					$user_id
				)
			);
		} else {
			// Get total count
			$count = $this->wpdb->get_var(
				"SELECT COUNT(*) FROM {$this->table_name}"
			);
		}

		return absint( $count );
	}
}
