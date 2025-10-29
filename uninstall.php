<?php
/**
 * Uninstall Script
 *
 * This file runs when the plugin is uninstalled (deleted) from WordPress.
 * It cleans up all plugin data, including the custom database table.
 *
 * SECURITY: WordPress defines WP_UNINSTALL_PLUGIN constant only during legitimate uninstall
 * This prevents direct access to this file which would trigger data deletion
 *
 * TRIGGER: This file only runs when:
 * 1. User goes to Plugins page
 * 2. Deactivates the plugin first
 * 3. Clicks "Delete" on the plugin
 * 4. Confirms deletion
 *
 * WARNING: This will PERMANENTLY delete all user notes data! IRREVERSIBLE!
 */

// SECURITY CHECK: If uninstall is not called from WordPress, exit immediately
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;  // Prevents direct file access (e.g., https://site.com/wp-content/plugins/.../uninstall.php)
}

/**
 * Delete the custom database table
 *
 * This function removes the wp_user_notes table from the database.
 */
function unm_delete_database_table() {
	global $wpdb;

	// Get the table name with proper prefix
	$table_name = $wpdb->prefix . 'user_notes';

	// Drop the table
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );
}

/**
 * Delete plugin options
 *
 * If you stored any options in wp_options table, delete them here.
 * This plugin doesn't use any options, but this is included for reference.
 */
function unm_delete_plugin_options() {
	// Example: delete_option( 'unm_option_name' );
	// Add any option deletions here if needed in the future
}

/**
 * Run the uninstall cleanup
 */
unm_delete_database_table();
unm_delete_plugin_options();

/**
 * Clear any cached data
 *
 * WordPress caches can hold plugin data, so we flush them to ensure
 * a clean uninstall.
 *
 * CACHE TYPES:
 * - Object cache (transients, cached queries)
 * - Opcode cache (compiled PHP code)
 * - External caches (Redis, Memcached if configured)
 *
 * This ensures no remnants of plugin data remain after uninstall.
 */
wp_cache_flush();
