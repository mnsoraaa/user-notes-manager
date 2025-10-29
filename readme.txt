=== User Notes Manager ===
Contributors: Your Name
Tags: notes, user management, admin tools, ajax, rest api
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A simple plugin to manage user notes with custom database table, admin interface, AJAX operations, and REST API endpoint.

== Description ==

User Notes Manager is a WordPress plugin that allows administrators to add, view, and delete notes associated with WordPress users. It demonstrates modern WordPress development practices including:

* **Custom Database Table**: Creates and manages a custom `wp_user_notes` table using `$wpdb`
* **Secure Database Operations**: All database queries use prepared statements to prevent SQL injection
* **Admin Interface**: Clean admin interface under Tools → User Notes
* **AJAX Operations**: Dynamic add/delete functionality without page reloads
* **REST API**: RESTful endpoints for accessing user notes programmatically
* **Security**: Implements nonces, capability checks, and input sanitization
* **User-Friendly**: Responsive design and smooth animations

= Features =

* Add notes for any WordPress user
* View all notes with user information and timestamps
* Delete notes with confirmation
* AJAX-powered interface for seamless experience
* REST API endpoint: `GET /wp-json/user-notes/v1/notes/{user_id}`
* Clean, well-commented code for learning and customization
* Follows WordPress coding standards
* Internationalization ready

= Use Cases =

* Admin notes about user interactions
* User support ticket tracking
* Internal communication about users
* User activity logging
* Customer relationship management

== Installation ==

1. Upload the `user-notes-manager` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to Tools → User Notes to start managing notes
4. The database table will be created automatically upon activation

== Frequently Asked Questions ==

= Where can I access the User Notes Manager? =

After activation, go to Tools → User Notes in your WordPress admin dashboard.

= Who can add and delete notes? =

Only users with the `manage_options` capability (typically administrators) can manage notes.

= How do I access notes via REST API? =

You can access notes for a specific user by making a GET request to:
`/wp-json/user-notes/v1/notes/{user_id}`

Or get all notes:
`/wp-json/user-notes/v1/notes`

You must be logged in to access these endpoints.

= What happens to the data when I uninstall the plugin? =

When you uninstall (delete) the plugin, all notes will be permanently deleted from the database. The custom table will be dropped.

= Is this plugin secure? =

Yes! The plugin implements WordPress security best practices:
- Nonce verification for all form submissions
- Capability checks for user permissions
- Prepared statements for all database queries
- Input sanitization and output escaping
- CSRF protection

= Can I customize the plugin? =

Absolutely! The code is well-commented and follows WordPress standards, making it easy to customize and extend.

== Screenshots ==

1. Admin interface showing the add note form
2. Notes list with user information and delete buttons
3. AJAX operations in action

== Changelog ==

= 1.0.0 =
* Initial release
* Custom database table creation
* Admin interface for managing notes
* AJAX add/delete functionality
* REST API endpoints
* Security implementations (nonces, prepared statements)
* Responsive design
* Internationalization support

== Upgrade Notice ==

= 1.0.0 =
Initial release of User Notes Manager.

== Technical Details ==

= Database Schema =

The plugin creates a table `wp_user_notes` with the following structure:

* `id` (bigint): Auto-incrementing primary key
* `user_id` (bigint): WordPress user ID (foreign key concept)
* `note` (text): The note content
* `created_at` (datetime): Timestamp of note creation

= REST API Endpoints =

**GET /wp-json/user-notes/v1/notes/{user_id}**
Get all notes for a specific user.

Response:
```json
{
  "success": true,
  "user_id": 1,
  "count": 5,
  "notes": [...]
}
```

**GET /wp-json/user-notes/v1/notes**
Get all notes.

Response:
```json
{
  "success": true,
  "count": 10,
  "notes": [...]
}
```

= AJAX Actions =

* `wp_ajax_unm_add_note`: Add a new note
* `wp_ajax_unm_delete_note`: Delete a note
* `wp_ajax_unm_get_notes`: Get notes (optional filtering by user_id)

= Code Structure =

* `user-notes-manager.php`: Main plugin file
* `includes/class-database.php`: Database operations handler
* `includes/class-admin.php`: Admin interface handler
* `includes/class-ajax-handler.php`: AJAX request handler
* `includes/class-rest-api.php`: REST API endpoints
* `assets/css/admin-style.css`: Admin styles
* `assets/js/admin-script.js`: Admin JavaScript
* `uninstall.php`: Cleanup script

== Support ==

For support, feature requests, or bug reports, please contact the plugin author.

== Credits ==

Developed as a demonstration of WordPress plugin development best practices, including:
- Custom database tables with $wpdb
- Security implementations
- AJAX operations
- REST API development
- Modern WordPress coding standards
