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
		// Load required files
		$this->load_dependencies();

		// Initialize components
		$this->init_components();

		// Register hooks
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
		$this->database     = new UNM_Database();
		$this->admin        = new UNM_Admin( $this->database );
		$this->ajax_handler = new UNM_AJAX_Handler( $this->database );
		$this->rest_api     = new UNM_REST_API( $this->database );
	}

	/**
	 * Register WordPress hooks
	 */
	private function register_hooks() {
		// Activation hook - create database table
		register_activation_hook( __FILE__, array( $this->database, 'create_table' ) );

		// Admin hooks
		add_action( 'admin_menu', array( $this->admin, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// AJAX hooks
		add_action( 'wp_ajax_unm_add_note', array( $this->ajax_handler, 'add_note' ) );
		add_action( 'wp_ajax_unm_delete_note', array( $this->ajax_handler, 'delete_note' ) );
		add_action( 'wp_ajax_unm_get_notes', array( $this->ajax_handler, 'get_notes' ) );

		// REST API hooks
		add_action( 'rest_api_init', array( $this->rest_api, 'register_routes' ) );
	}

	/**
	 * Enqueue admin CSS and JavaScript files
	 *
	 * @param string $hook Current admin page hook
	 */
	public function enqueue_admin_assets( $hook ) {
		// Only load on our plugin's admin page
		if ( 'tools_page_user-notes-manager' !== $hook ) {
			return;
		}

		// Enqueue CSS
		wp_enqueue_style(
			'unm-admin-style',
			UNM_PLUGIN_URL . 'assets/css/admin-style.css',
			array(),
			UNM_VERSION
		);

		// Enqueue JavaScript
		wp_enqueue_script(
			'unm-admin-script',
			UNM_PLUGIN_URL . 'assets/js/admin-script.js',
			array( 'jquery' ),
			UNM_VERSION,
			true
		);

		// Pass data to JavaScript (AJAX URL and nonce for security)
		wp_localize_script(
			'unm-admin-script',
			'unmData',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'unm_nonce' ),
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
