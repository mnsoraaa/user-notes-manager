<?php
/**
 * Uninstall Script
 *
 * This file runs when the plugin is uninstalled (deleted) from WordPress.
 * It cleans up all plugin data, including the custom database table.
 *
 * IMPORTANT: This will permanently delete all user notes data!
 */

// If uninstall is not called from WordPress, exit
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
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
 */
wp_cache_flush();
