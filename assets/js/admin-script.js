/**
 * User Notes Manager - Admin JavaScript
 *
 * Handles AJAX operations for adding and deleting notes dynamically.
 * Uses jQuery for DOM manipulation and AJAX requests.
 *
 * PATTERN: IIFE (Immediately Invoked Function Expression) prevents global namespace pollution
 */

(function($) {
    'use strict'; // Enable strict mode for better error checking

    /**
     * Document ready function
     */
    $(document).ready(function() {
        // Initialize the plugin
        UNM_Admin.init();
    });

    /**
     * Main Admin Object
     */
    var UNM_Admin = {

        /**
         * Initialize event handlers
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Handle form submission for adding notes
            $('#unm-add-note-form').on('submit', this.handleAddNote);

            // Handle delete button clicks (using event delegation for dynamic content)
            $(document).on('click', '.unm-delete-btn', this.handleDeleteNote);
        },

        /**
         * Handle add note form submission
         *
         * @param {Event} e The submit event
         */
        handleAddNote: function(e) {
            e.preventDefault();

            // Get form data
            var $form = $(this);
            var $submitBtn = $('#unm-submit-btn');
            var $loading = $('.unm-loading');
            var $message = $('#unm-message');
            var userId = $('#unm_user_id').val();
            var note = $.trim($('#unm_note').val());

            // Validate inputs
            if (!userId || !note) {
                UNM_Admin.showMessage('Please fill in all required fields.', 'error');
                return;
            }

            // Show loading state
            $submitBtn.prop('disabled', true);
            $loading.show();
            $message.hide();

            // Prepare AJAX data structure (sent to WordPress AJAX handler)
            var data = {
                action: 'unm_add_note',              // WordPress action hook name (wp_ajax_{action})
                nonce: unmData.nonce,                // Security token from PHP (prevents CSRF)
                user_id: userId,                     // Selected user ID
                note: note                           // Note content
            };

            // Send AJAX request
            $.ajax({
                url: unmData.ajax_url,
                type: 'POST',
                data: data,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        UNM_Admin.showMessage(response.data.message, 'success');

                        // Add the new note to the table
                        UNM_Admin.addNoteToTable(response.data.note);

                        // Clear the form
                        $form[0].reset();

                        // Update notes count
                        UNM_Admin.updateNotesCount();
                    } else {
                        // Show error message
                        UNM_Admin.showMessage(response.data.message || 'An error occurred.', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    // Show error message
                    UNM_Admin.showMessage('Failed to add note. Please try again.', 'error');
                    console.error('AJAX error:', error);
                },
                complete: function() {
                    // Hide loading state
                    $submitBtn.prop('disabled', false);
                    $loading.hide();
                }
            });
        },

        /**
         * Handle delete note button click
         *
         * @param {Event} e The click event
         */
        handleDeleteNote: function(e) {
            e.preventDefault();

            var $btn = $(this);
            var noteId = $btn.data('note-id');
            var $row = $('#note-row-' + noteId);

            // Confirm deletion
            if (!confirm('Are you sure you want to delete this note?')) {
                return;
            }

            // Show deleting state
            $btn.addClass('deleting').prop('disabled', true).text('Deleting...');
            $row.addClass('unm-note-row-deleting');

            // Prepare AJAX data
            var data = {
                action: 'unm_delete_note',
                nonce: unmData.nonce,
                note_id: noteId
            };

            // Send AJAX request
            $.ajax({
                url: unmData.ajax_url,
                type: 'POST',
                data: data,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Remove the row with animation
                        $row.fadeOut(300, function() {
                            $(this).remove();

                            // Update notes count
                            UNM_Admin.updateNotesCount();

                            // Show "no notes" message if table is empty
                            if ($('#unm-notes-tbody tr').length === 0) {
                                UNM_Admin.showNoNotesMessage();
                            }
                        });

                        // Show success message
                        UNM_Admin.showMessage(response.data.message, 'success');
                    } else {
                        // Show error message
                        UNM_Admin.showMessage(response.data.message || 'Failed to delete note.', 'error');

                        // Reset button state
                        $btn.removeClass('deleting').prop('disabled', false).text('Delete');
                        $row.removeClass('unm-note-row-deleting');
                    }
                },
                error: function(xhr, status, error) {
                    // Show error message
                    UNM_Admin.showMessage('Failed to delete note. Please try again.', 'error');
                    console.error('AJAX error:', error);

                    // Reset button state
                    $btn.removeClass('deleting').prop('disabled', false).text('Delete');
                    $row.removeClass('unm-note-row-deleting');
                }
            });
        },

        /**
         * Add a new note row to the table
         *
         * @param {Object} note The note object from server
         */
        addNoteToTable: function(note) {
            var $tbody = $('#unm-notes-tbody');
            var $table = $('#unm-notes-table');
            var $noNotes = $('.unm-no-notes');

            // Hide "no notes" message if it exists
            if ($noNotes.length) {
                $noNotes.hide();
                $table.show();
            }

            // Format the date
            var createdDate = this.formatDate(note.created_at);

            // Create the new row HTML
            var rowHtml = '<tr id="note-row-' + note.id + '" data-note-id="' + note.id + '" class="unm-note-row-new">' +
                '<td class="column-id"><strong>' + note.id + '</strong></td>' +
                '<td class="column-user">' +
                    this.escapeHtml(note.display_name || 'Unknown User') +
                    '<br><small class="unm-user-id">User ID: ' + note.user_id + '</small>' +
                '</td>' +
                '<td class="column-note">' + this.escapeHtml(note.note) + '</td>' +
                '<td class="column-date">' + createdDate + '</td>' +
                '<td class="column-actions">' +
                    '<button type="button" class="button button-small unm-delete-btn" ' +
                    'data-note-id="' + note.id + '">Delete</button>' +
                '</td>' +
            '</tr>';

            // Prepend the new row (newest first)
            $tbody.prepend(rowHtml);
        },

        /**
         * Update the notes count in the heading
         */
        updateNotesCount: function() {
            var count = $('#unm-notes-tbody tr').length;
            $('.unm-notes-count').text('(' + count + ')');
        },

        /**
         * Show "no notes" message when table is empty
         */
        showNoNotesMessage: function() {
            $('#unm-notes-table').hide();
            var $section = $('.unm-notes-list-section');

            if (!$('.unm-no-notes').length) {
                $section.append('<p class="unm-no-notes">No notes found. Add your first note above!</p>');
            } else {
                $('.unm-no-notes').show();
            }
        },

        /**
         * Show a message to the user
         *
         * @param {string} message The message text
         * @param {string} type The message type ('success' or 'error')
         */
        showMessage: function(message, type) {
            var $message = $('#unm-message');

            $message
                .removeClass('success error')
                .addClass(type)
                .html(this.escapeHtml(message))
                .slideDown();

            // Auto-hide after 5 seconds
            setTimeout(function() {
                $message.slideUp();
            }, 5000);
        },

        /**
         * Format date for display
         *
         * @param {string} datetime MySQL datetime string
         * @return {string} Formatted date string
         */
        formatDate: function(datetime) {
            var date = new Date(datetime);
            var options = {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            };
            return date.toLocaleString(undefined, options);
        },

        /**
         * Escape HTML to prevent XSS (Cross-Site Scripting) attacks
         *
         * SECURITY: Critical function! Converts special HTML characters to HTML entities
         * This prevents malicious code from being executed when inserting user data into DOM
         *
         * @param {string} text The text to escape
         * @return {string} Escaped text safe for HTML insertion
         */
        escapeHtml: function(text) {
            // Map of dangerous characters to their safe HTML entity equivalents
            var map = {
                '&': '&amp;',   // Must be first to avoid double-escaping
                '<': '&lt;',    // Prevents HTML tag injection
                '>': '&gt;',    // Prevents HTML tag injection
                '"': '&quot;',  // Prevents attribute injection
                "'": '&#039;'   // Prevents attribute injection
            };
            // Replace all dangerous characters with their HTML entity equivalents
            return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
        }
    };

})(jQuery);
