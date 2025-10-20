<?php
/**
 * Plugin Name: Connect2Form – Advanced Contact Form Builder
 * Plugin URI: https://connect2form.com
 * Description: A comprehensive contact form builder for WordPress with advanced features including email notifications, file uploads, reCAPTCHA integration, and third-party service integrations.
 * Version: 1.0.2
 * Requires at least: 5.0
 * Tested up to: 6.8
 * Requires PHP: 7.4
 * Author: Connect2Form
 * Author URI: https://profiles.wordpress.org/prawinsonawane/
 * Text Domain: connect2form-advanced-contact-form-builder-with-marketing-tools
 * License: GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * @package connect2form
 * @version 1.0.2
 * @author pravinsonawane71
 * @license GPL-2.0+
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Prevent direct file access
if (!defined('WPINC')) {
    die;
}

// Define plugin constants first
define('CONNECT2FORM_VERSION', '1.0.2');
define('CONNECT2FORM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CONNECT2FORM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CONNECT2FORM_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('CONNECT2FORM_PLUGIN_FILE', __FILE__);
define('CONNECT2FORM_MIN_WP_VERSION', '5.0');
define('CONNECT2FORM_MIN_PHP_VERSION', '7.4');
define('CONNECT2FORM_START_TIME', microtime(true));



// Check WordPress version
if ( version_compare( get_bloginfo( 'version' ), CONNECT2FORM_MIN_WP_VERSION, '<' ) ) {
    add_action( 'admin_notices', function() {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Admin notice with proper escaping
                echo '<div class="notice notice-error"><p>' .
             esc_html( sprintf( /* translators: %s: Minimum WordPress version */ __( 'Connect2Form requires WordPress %s or higher. Please upgrade WordPress.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'), CONNECT2FORM_MIN_WP_VERSION ) ) .
             '</p></div>';
    } );
    return;
}
            
// Check PHP version
if ( version_compare( PHP_VERSION, CONNECT2FORM_MIN_PHP_VERSION, '<' ) ) {
    add_action( 'admin_notices', function() {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Admin notice with proper escaping
        echo '<div class="notice notice-error"><p>' .
            esc_html( sprintf( /* translators: %s: Minimum PHP version */ __( 'Connect2Form requires PHP %s or higher. Please contact your hosting provider.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'), CONNECT2FORM_MIN_PHP_VERSION ) ) .
            '</p></div>';
    } );
    return;
}

// Define additional constants
if ( ! defined( 'CONNECT2FORM_UPLOADS_DIR' ) ) {
    // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Plugin constant definition
    define( 'CONNECT2FORM_UPLOADS_DIR', wp_upload_dir()['basedir'] . '/connect2form-uploads/' );
}
if ( ! defined( 'CONNECT2FORM_UPLOADS_URL' ) ) {
    // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Plugin constant definition
    define( 'CONNECT2FORM_UPLOADS_URL', wp_upload_dir()['baseurl'] . '/connect2form-uploads/' );
}

// Integration Manager addon constants - now handled by separate plugin
// These constants are defined by the Connect2Form Integrations plugin if it's active

/**
 * Activation hook
 */
function activate_connect2form() {
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-activator.php';
    Connect2Form_Activator::activate();
}

/**
 * Deactivation hook
 */
function deactivate_connect2form() {
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-deactivator.php';
    Connect2Form_Deactivator::deactivate();
}

/**
 * Uninstall hook
 */
function uninstall_connect2form() {
    // Check if user wants to delete data on uninstall
    $data_settings = get_option( 'connect2form_data_settings', array() );
    $delete_data = isset( $data_settings['delete_data_on_uninstall'] ) ? (bool) $data_settings['delete_data_on_uninstall'] : false;
    
    if ( ! $delete_data ) {
        return; // Don't delete data if user hasn't opted in
    }
    
    // Only proceed if current user can manage options
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    
    global $wpdb;
    
    // Delete database tables
    $forms_table = $wpdb->prefix . 'connect2form_forms';
    $submissions_table = $wpdb->prefix . 'connect2form_submissions';
    
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Uninstall cleanup; table names are safe, schema changes necessary for cleanup
    $wpdb->query( "DROP TABLE IF EXISTS `{$forms_table}`" );
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Uninstall cleanup; table names are safe, schema changes necessary for cleanup
    $wpdb->query( "DROP TABLE IF EXISTS `{$submissions_table}`" );
    
    // Delete all plugin options
    $plugin_options = array(
        'connect2form_antispam_settings',
        'connect2form_recaptcha_settings',
        'connect2form_data_settings',
        'connect2form_security_settings',
        'connect2form_performance_settings',
        'connect2form_appearance_settings',
        'connect2form_activated',
        'connect2form_version',
    );
    
    foreach ( $plugin_options as $option ) {
        delete_option( $option );
    }
    
    // Delete all transients
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup; transients cleanup necessary
    $wpdb->query( 
        $wpdb->prepare( 
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            '_transient_connect2form_%',
            '_transient_timeout_connect2form_%'
        )
    );
    
    // Delete uploaded files
    $upload_dir = wp_upload_dir();
    $connect2form_dir = $upload_dir['basedir'] . '/connect2form';
    
    if ( is_dir( $connect2form_dir ) ) {
        // Recursively delete the directory
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator( $connect2form_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        
        foreach ( $files as $fileinfo ) {
            $todo = ( $fileinfo->isDir() ? 'rmdir' : 'unlink' );
            $todo( $fileinfo->getRealPath() );
        }
        
    // Use WordPress filesystem API for directory removal
    if ( ! function_exists( 'WP_Filesystem' ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    
    WP_Filesystem();
    global $wp_filesystem;
    
    if ( $wp_filesystem && $wp_filesystem->is_dir( $connect2form_dir ) ) {
        $wp_filesystem->rmdir( $connect2form_dir, true );
    }
    }
    
    // Clear any scheduled events
    wp_clear_scheduled_hook( 'connect2form_process_emails' );
    
    // Log the uninstall action
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
    }
}

// Register activation, deactivation, and uninstall hooks
register_activation_hook( __FILE__, 'activate_connect2form' );
register_deactivation_hook( __FILE__, 'deactivate_connect2form' );
register_uninstall_hook( __FILE__, 'uninstall_connect2form' );

/**
 * Initialize the plugin
 */
function run_connect2form() {

    
    // Check if WordPress and PHP requirements are met
    if ( version_compare( get_bloginfo( 'version' ), CONNECT2FORM_MIN_WP_VERSION, '<' ) ||
        version_compare( PHP_VERSION, CONNECT2FORM_MIN_PHP_VERSION, '<' ) ) {

        return;
    }


    // Load helpers and plugin classes
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/c2f-wpdb-helpers.php';
    // Include security and compliance classes first
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-capabilities.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-input-validator.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-security.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-performance.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-accessibility.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-data-management.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-security-features.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-performance-features.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-appearance-features.php';
    
    // Include core classes
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-admin.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-form-builder.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-form-renderer.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-submission-handler.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-settings.php';
    require_once CONNECT2FORM_PLUGIN_DIR . 'includes/class-connect2form-integrations.php';

    // Initialize admin functionality
    if ( is_admin() ) {

        
        $admin = new Connect2Form_Admin( 'connect2form-advanced-contact-form-builder-with-marketing-tools', CONNECT2FORM_VERSION );
        
        // Initialize capabilities system
        new Connect2Form_Capabilities();
        
        // Note: Tab functionality is now handled by form-builder.js
        $form_builder = new Connect2Form_Form_Builder();
        $settings = new Connect2Form_Settings();
    }

    // Initialize frontend functionality
    $form_renderer = Connect2Form_Form_Renderer::get_instance();
    $submission_handler = new Connect2Form_Submission_Handler();
    $integrations = new Connect2Form_Integrations();

    // Load integrations manager addon if available (now handled by separate plugin)
    // The Connect2Form Integrations plugin will hook into WordPress automatically
}

// Initialize the plugin
add_action( 'plugins_loaded', 'run_connect2form', 10 );

// Add a global test AJAX handler to verify WordPress AJAX is working
add_action( 'wp_ajax_connect2form_global_test', 'connect2form_global_ajax_test' );
add_action( 'wp_ajax_nopriv_connect2form_global_test', 'connect2form_global_ajax_test' );

// Add a super simple test handler
add_action( 'wp_ajax_connect2form_simple_test', 'connect2form_simple_ajax_test' );
add_action( 'wp_ajax_nopriv_connect2form_simple_test', 'connect2form_simple_ajax_test' );

// Register cron hook for async email processing
add_action( 'connect2form_process_emails', function($form_id, $submission_data, $form_settings) {
    $submission_handler = new Connect2Form_Submission_Handler();
    $submission_handler->process_scheduled_emails($form_id, $submission_data, $form_settings);
}, 10, 3 );
function connect2form_simple_ajax_test() {
    // Super simple response
    die('SIMPLE_AJAX_WORKING');
}

function connect2form_global_ajax_test() {

    
    // Force JSON response
    header('Content-Type: application/json');
    wp_die('{"success":true,"data":{"message":"Global AJAX working"}}');
}