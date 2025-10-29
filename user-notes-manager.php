<?php
/**
 * Plugin Name: User Notes Manager
 * Plugin URI: https://example.com/user-notes-manager
 * Description: A simple plugin to manage user notes with custom database table, admin interface, AJAX operations, and REST API endpoint.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: user-notes-manager
 * Requires at least: 5.0
 * Requires PHP: 7.2
 */

// Prevent direct access to this file
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'UNM_VERSION', '1.0.0' );
define( 'UNM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'UNM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'UNM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main User Notes Manager Class
 *
 * This class handles the core plugin initialization and loads all required components.
 *
 * ARCHITECTURE: This is the main orchestrator that coordinates all plugin components.
 * It follows a dependency injection pattern where the database instance is passed
 * to other components that need it.
 */
class User_Notes_Manager {

	/**
	 * Database handler instance
	 *
	 * @var UNM_Database
	 */
	private $database;

	/**
	 * Admin interface instance
	 *
	 * @var UNM_Admin
	 */
	private $admin;

	/**
	 * AJAX handler instance
	 *
	 * @var UNM_AJAX_Handler
	 */
	private $ajax_handler;

	/**
	 * REST API instance
	 *
	 * @var UNM_REST_API
	 */
	private $rest_api;

	/**
	 * Constructor - Initialize the plugin
	 */
	public function __construct() {
		// STEP 1: Load all class files (must happen before instantiation)
		$this->load_dependencies();

		// STEP 2: Initialize component instances (database first, others depend on it)
		$this->init_components();

		// STEP 3: Register WordPress hooks (after components are ready)
		$this->register_hooks();
	}

	/**
	 * Load all required class files
	 */
	private function load_dependencies() {
		require_once UNM_PLUGIN_DIR . 'includes/class-database.php';
		require_once UNM_PLUGIN_DIR . 'includes/class-admin.php';
		require_once UNM_PLUGIN_DIR . 'includes/class-ajax-handler.php';
		require_once UNM_PLUGIN_DIR . 'includes/class-rest-api.php';
	}

	/**
	 * Initialize all plugin components
	 */
	private function init_components() {
		// Database first - other components depend on it
		$this->database     = new UNM_Database();

		// Pass database instance to components that need data access (dependency injection pattern)
		$this->admin        = new UNM_Admin( $this->database );
		$this->ajax_handler = new UNM_AJAX_Handler( $this->database );
		$this->rest_api     = new UNM_REST_API( $this->database );
	}

	/**
	 * Register WordPress hooks
	 */
	private function register_hooks() {
		// ACTIVATION: Create database table when plugin is activated
		register_activation_hook( __FILE__, array( $this->database, 'create_table' ) );

		// ADMIN: Register menu page and enqueue admin assets
		add_action( 'admin_menu', array( $this->admin, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// AJAX: Handle dynamic operations (add, delete, get notes)
		// Note: wp_ajax_{action} hooks only fire for logged-in users
		add_action( 'wp_ajax_unm_add_note', array( $this->ajax_handler, 'add_note' ) );
		add_action( 'wp_ajax_unm_delete_note', array( $this->ajax_handler, 'delete_note' ) );
		add_action( 'wp_ajax_unm_get_notes', array( $this->ajax_handler, 'get_notes' ) );

		// REST API: Register custom endpoints for external access
		add_action( 'rest_api_init', array( $this->rest_api, 'register_routes' ) );
	}

	/**
	 * Enqueue admin CSS and JavaScript files
	 *
	 * @param string $hook Current admin page hook
	 */
	public function enqueue_admin_assets( $hook ) {
		// Only load assets on our plugin's admin page (performance optimization)
		if ( 'tools_page_user-notes-manager' !== $hook ) {
			return;
		}

		// Enqueue CSS for admin interface styling
		wp_enqueue_style(
			'unm-admin-style',
			UNM_PLUGIN_URL . 'assets/css/admin-style.css',
			array(),
			UNM_VERSION
		);

		// Enqueue JavaScript with jQuery dependency for AJAX operations
		wp_enqueue_script(
			'unm-admin-script',
			UNM_PLUGIN_URL . 'assets/js/admin-script.js',
			array( 'jquery' ), // jQuery required for AJAX and DOM manipulation
			UNM_VERSION,
			true // Load in footer for better page load performance
		);

		// Pass server-side data to JavaScript (makes PHP data available in JS)
		wp_localize_script(
			'unm-admin-script',
			'unmData', // JavaScript object name accessible via window.unmData
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ), // WordPress AJAX endpoint
				'nonce'    => wp_create_nonce( 'unm_nonce' ),  // Security token to verify requests
			)
		);
	}
}

/**
 * Initialize the plugin
 *
 * This function creates an instance of the main plugin class and stores it globally.
 */
function unm_init() {
	global $user_notes_manager;
	$user_notes_manager = new User_Notes_Manager();
}

// Start the plugin
add_action( 'plugins_loaded', 'unm_init' );
