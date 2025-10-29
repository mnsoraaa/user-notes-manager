<?php
/**
 * Admin Interface Class
 *
 * Handles the admin interface for managing user notes.
 * Displays the admin page under Tools menu.
 */

// Prevent direct access to this file
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UNM_Admin {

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
	 * Add admin menu page under Tools
	 */
	public function add_admin_menu() {
		// add_management_page() creates a submenu item under Tools in WordPress admin
		// SECURITY: Only users with 'manage_options' capability (admins) can access
		add_management_page(
			__( 'User Notes Manager', 'user-notes-manager' ),  // Page title (browser tab)
			__( 'User Notes', 'user-notes-manager' ),          // Menu title (sidebar)
			'manage_options',                                  // Capability required (admin only)
			'user-notes-manager',                              // Menu slug (unique identifier)
			array( $this, 'render_admin_page' )                // Callback function to render page
		);
	}

	/**
	 * Render the admin page
	 */
	public function render_admin_page() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'You do not have sufficient permissions to access this page.', 'user-notes-manager' ) );
		}

		// Handle form submission (non-AJAX fallback)
		$this->handle_form_submission();

		// Get all notes
		$notes = $this->database->get_notes();

		// Get all WordPress users for the dropdown
		$users = get_users( array( 'orderby' => 'display_name' ) );

		?>
		<div class="wrap unm-admin-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<div class="unm-container">
				<!-- Add Note Form -->
				<div class="unm-add-note-section">
					<h2><?php esc_html_e( 'Add New Note', 'user-notes-manager' ); ?></h2>

					<form id="unm-add-note-form" method="post" action="">
						<?php
						// SECURITY: wp_nonce_field() creates a hidden field to prevent CSRF attacks
						// When form is submitted, WordPress verifies this token wasn't forged
						wp_nonce_field( 'unm_add_note_action', 'unm_add_note_nonce' );
						?>

						<table class="form-table">
							<tr>
								<th scope="row">
									<label for="unm_user_id">
										<?php esc_html_e( 'Select User', 'user-notes-manager' ); ?>
									</label>
								</th>
								<td>
									<select name="user_id" id="unm_user_id" class="regular-text" required>
										<option value=""><?php esc_html_e( '-- Select a User --', 'user-notes-manager' ); ?></option>
										<?php foreach ( $users as $user ) : ?>
											<option value="<?php echo esc_attr( $user->ID ); ?>">
												<?php echo esc_html( $user->display_name . ' (' . $user->user_email . ')' ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="unm_note">
										<?php esc_html_e( 'Note', 'user-notes-manager' ); ?>
									</label>
								</th>
								<td>
									<textarea
										name="note"
										id="unm_note"
										rows="5"
										class="large-text"
										required
										placeholder="<?php esc_attr_e( 'Enter note content...', 'user-notes-manager' ); ?>"
									></textarea>
								</td>
							</tr>
						</table>

						<p class="submit">
							<button type="submit" class="button button-primary" id="unm-submit-btn">
								<?php esc_html_e( 'Add Note', 'user-notes-manager' ); ?>
							</button>
							<span class="unm-loading" style="display: none;">
								<span class="spinner is-active"></span>
								<?php esc_html_e( 'Adding...', 'user-notes-manager' ); ?>
							</span>
						</p>
					</form>

					<!-- Success/Error Messages -->
					<div id="unm-message" class="unm-message" style="display: none;"></div>
				</div>

				<!-- Notes List -->
				<div class="unm-notes-list-section">
					<h2>
						<?php esc_html_e( 'All Notes', 'user-notes-manager' ); ?>
						<span class="unm-notes-count">(<?php echo esc_html( count( $notes ) ); ?>)</span>
					</h2>

					<?php if ( empty( $notes ) ) : ?>
						<p class="unm-no-notes">
							<?php esc_html_e( 'No notes found. Add your first note above!', 'user-notes-manager' ); ?>
						</p>
					<?php else : ?>
						<table class="wp-list-table widefat fixed striped" id="unm-notes-table">
							<thead>
								<tr>
									<th scope="col" class="column-id"><?php esc_html_e( 'ID', 'user-notes-manager' ); ?></th>
									<th scope="col" class="column-user"><?php esc_html_e( 'User', 'user-notes-manager' ); ?></th>
									<th scope="col" class="column-note"><?php esc_html_e( 'Note', 'user-notes-manager' ); ?></th>
									<th scope="col" class="column-date"><?php esc_html_e( 'Created', 'user-notes-manager' ); ?></th>
									<th scope="col" class="column-actions"><?php esc_html_e( 'Actions', 'user-notes-manager' ); ?></th>
								</tr>
							</thead>
							<tbody id="unm-notes-tbody">
								<?php foreach ( $notes as $note ) : ?>
									<?php $this->render_note_row( $note ); ?>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a single note table row
	 *
	 * @param object $note The note object from database
	 */
	private function render_note_row( $note ) {
		?>
		<tr id="note-row-<?php echo esc_attr( $note->id ); ?>" data-note-id="<?php echo esc_attr( $note->id ); ?>">
			<td class="column-id">
				<strong><?php echo esc_html( $note->id ); ?></strong>
			</td>
			<td class="column-user">
				<?php
				echo esc_html( $note->display_name ? $note->display_name : __( 'Unknown User', 'user-notes-manager' ) );
				?>
				<br>
				<small class="unm-user-id">
					<?php
					/* translators: %d: User ID */
					echo esc_html( sprintf( __( 'User ID: %d', 'user-notes-manager' ), $note->user_id ) );
					?>
				</small>
			</td>
			<td class="column-note">
				<?php echo esc_html( $note->note ); ?>
			</td>
			<td class="column-date">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: date, 2: time */
						__( '%1$s at %2$s', 'user-notes-manager' ),
						date_i18n( get_option( 'date_format' ), strtotime( $note->created_at ) ),
						date_i18n( get_option( 'time_format' ), strtotime( $note->created_at ) )
					)
				);
				?>
			</td>
			<td class="column-actions">
				<button
					type="button"
					class="button button-small unm-delete-btn"
					data-note-id="<?php echo esc_attr( $note->id ); ?>"
					data-nonce="<?php echo esc_attr( wp_create_nonce( 'unm_delete_note_' . $note->id ) ); ?>"
				>
					<?php esc_html_e( 'Delete', 'user-notes-manager' ); ?>
				</button>
			</td>
		</tr>
		<?php
	}

	/**
	 * Handle form submission (non-AJAX fallback)
	 *
	 * This provides a fallback for when JavaScript is disabled.
	 */
	private function handle_form_submission() {
		// Check if form was submitted
		if ( ! isset( $_POST['unm_add_note_nonce'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['unm_add_note_nonce'], 'unm_add_note_action' ) ) {
			add_settings_error(
				'unm_messages',
				'unm_message',
				__( 'Security check failed. Please try again.', 'user-notes-manager' ),
				'error'
			);
			return;
		}

		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			add_settings_error(
				'unm_messages',
				'unm_message',
				__( 'You do not have permission to perform this action.', 'user-notes-manager' ),
				'error'
			);
			return;
		}

		// Get and sanitize form data
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$note    = isset( $_POST['note'] ) ? sanitize_textarea_field( $_POST['note'] ) : '';

		// Validate data
		if ( empty( $user_id ) || empty( $note ) ) {
			add_settings_error(
				'unm_messages',
				'unm_message',
				__( 'Please fill in all required fields.', 'user-notes-manager' ),
				'error'
			);
			return;
		}

		// Create the note
		$result = $this->database->create_note( $user_id, $note );

		if ( $result ) {
			add_settings_error(
				'unm_messages',
				'unm_message',
				__( 'Note added successfully!', 'user-notes-manager' ),
				'success'
			);
		} else {
			add_settings_error(
				'unm_messages',
				'unm_message',
				__( 'Failed to add note. Please try again.', 'user-notes-manager' ),
				'error'
			);
		}

		// Display admin notices
		settings_errors( 'unm_messages' );
	}
}
