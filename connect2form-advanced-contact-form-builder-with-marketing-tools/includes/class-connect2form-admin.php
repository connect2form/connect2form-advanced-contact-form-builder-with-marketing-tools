<?php
/**
 * Connect2Form Admin Class
 *
 * Handles all administrative functionality for the Connect2Form plugin
 *
 * @package Connect2Form
 * @since 1.0.0
 */

// phpcs:disable WordPress.WP.I18n.MissingTranslatorsComment
// phpcs:disable WordPress.Security.NonceVerification.Missing
// phpcs:disable WordPress.Security.NonceVerification.Recommended

if ( ! defined( 'WPINC' ) ) {
	die;
}

// Load trait files for code organization
require_once plugin_dir_path( __FILE__ ) . 'traits/trait-connect2form-form-operations.php';
require_once plugin_dir_path( __FILE__ ) . 'traits/trait-connect2form-ajax-handlers.php';
require_once plugin_dir_path( __FILE__ ) . 'traits/trait-connect2form-admin-views.php';

// Load forms list table class
require_once plugin_dir_path( __FILE__ ) . 'class-connect2form-forms-list-table.php';

/**
 * Connect2Form Admin Class
 *
 * @since 1.0.0
 */
class Connect2Form_Admin {
	
	// Load traits for better code organization
	use Connect2Form_Admin_Ajax_Handlers;
	use Connect2Form_Form_Operations;
	use Connect2Form_Admin_Views;
	
	/**
	 * Plugin name
	 *
	 * @var string
	 */
	private $plugin_name;

	/**
	 * Plugin version
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Settings instance
	 *
	 * @var Connect2Form_Settings
	 */
	private $settings;

	/**
	 * Constructor
	 *
	 * @param string $plugin_name Plugin name.
	 * @param string $version     Plugin version.
	 */
	public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;

        // Debug: Log admin class construction


        // Initialize settings
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-connect2form-settings.php';
        $this->settings = new Connect2Form_Settings();

        // Add admin menu
        add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );
        
        // Add admin scripts and styles
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        
        // Add AJAX handlers
        add_action( 'wp_ajax_connect2form_save_form', array( $this, 'ajax_save_form' ) );
        add_action( 'wp_ajax_connect2form_delete_form', array( $this, 'ajax_delete_form' ) );
        add_action( 'wp_ajax_connect2form_bulk_delete_forms', array( $this, 'ajax_bulk_delete_forms' ) );
        add_action( 'wp_ajax_connect2form_delete_submission', array( $this, 'ajax_delete_submission' ) );
        add_action( 'wp_ajax_connect2form_bulk_delete_submissions', array( $this, 'ajax_bulk_delete_submissions' ) );
        add_action( 'wp_ajax_connect2form_duplicate_form', array( $this, 'ajax_duplicate_form' ) );
        add_action( 'wp_ajax_connect2form_toggle_status', array( $this, 'ajax_toggle_status' ) );
        add_action( 'wp_ajax_connect2form_get_form', array( $this, 'ajax_get_form' ) );
        add_action( 'wp_ajax_connect2form_preview_form', array( $this, 'ajax_preview_form' ) );
        add_action( 'wp_ajax_connect2form_test_email', array( $this, 'ajax_test_email' ) );
        add_action( 'wp_ajax_connect2form_test_recaptcha', array( $this, 'ajax_test_recaptcha' ) );
        add_action( 'wp_ajax_connect2form_bulk_export_submissions', array( $this, 'ajax_bulk_export_submissions' ) );
        add_action( 'wp_ajax_connect2form_export_by_date', array( $this, 'ajax_export_by_date' ) );
        add_action( 'wp_ajax_connect2form_export_form', array( $this, 'ajax_export_form' ) );
        add_action( 'wp_ajax_connect2form_import_form', array( $this, 'ajax_import_form' ) );
        add_action( 'wp_ajax_connect2form_get_pages_posts', array( $this, 'ajax_get_pages_posts' ) );
        add_action( 'wp_ajax_connect2form_save_email_notifications', array( $this, 'ajax_save_email_notifications' ) );
        
        // Maintenance tools AJAX handlers
        add_action( 'wp_ajax_connect2form_database_cleanup', array( $this, 'ajax_database_cleanup' ) );
        add_action( 'wp_ajax_connect2form_clear_cache', array( $this, 'ajax_clear_cache' ) );
        add_action( 'wp_ajax_connect2form_reset_settings', array( $this, 'ajax_reset_settings' ) );
        add_action( 'wp_ajax_connect2form_system_health', array( $this, 'ajax_system_health' ) );
        add_action( 'wp_ajax_connect2form_backup_data', array( $this, 'ajax_backup_data' ) );
        add_action( 'wp_ajax_connect2form_create_upload_directory', array( $this, 'ajax_create_upload_directory' ) );
        add_action( 'wp_ajax_connect2form_update_form_settings', array( $this, 'ajax_update_form_settings' ) );
        
        // Add test AJAX handler to verify AJAX is working
        add_action( 'wp_ajax_connect2form_test_ajax', array( $this, 'ajax_test_ajax' ) );
        add_action( 'wp_ajax_nopriv_connect2form_test_ajax', array( $this, 'ajax_test_ajax' ) );
        
        // Add a very basic AJAX handler that should always work
        add_action( 'wp_ajax_connect2form_basic_test', array( $this, 'ajax_basic_test' ) );
        add_action( 'wp_ajax_nopriv_connect2form_basic_test', array( $this, 'ajax_basic_test' ) );
        
        // Debug: Log AJAX handler registration

        
        // Force initialize integrations plugin on admin_init
        add_action( 'admin_init', array( $this, 'ensure_integrations_plugin_loaded' ), 1 );
    }
    
    /**
     * Test AJAX handler to verify AJAX is working
     */
    public function ajax_test_ajax() {

        
        wp_send_json_success(array(
            'message' => 'AJAX is working from form builder',
            'timestamp' => current_time('mysql')
        ));
    }
    
    /**
     * Export submissions by date range with field labels and file URLs
     */
    public function ajax_export_by_date() {
        // Check nonce
        check_ajax_referer( 'connect2form_bulk_export_submissions', 'nonce' );
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permission denied' );
        }
        
        // Get parameters
        $form_id = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : 0;
        $export_type = isset( $_POST['export_type'] ) ? sanitize_text_field( wp_unslash( $_POST['export_type'] ) ) : 'all';
        $start_date = isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['start_date'] ) ) : '';
        $end_date = isset( $_POST['end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['end_date'] ) ) : '';
        
        if ( ! $form_id ) {
            wp_send_json_error( 'Invalid form ID' );
        }
        
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'connect2form_submissions';
        
        // Build query based on export type
        if ( $export_type === 'date_range' ) {
            if ( empty( $start_date ) || empty( $end_date ) ) {
                wp_send_json_error( 'Date range is required' );
            }
            
            // Add time to dates for full day coverage
            $start_datetime = $start_date . ' 00:00:00';
            $end_datetime = $end_date . ' 23:59:59';
            
            $query = sprintf( "SELECT * FROM `%s` WHERE form_id = %%d AND created_at BETWEEN %%s AND %%s ORDER BY created_at DESC", $submissions_table );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- table name is safe (wpdb->prefix)
            $submissions = $wpdb->get_results( 
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                $wpdb->prepare( $query, $form_id, $start_datetime, $end_datetime ) 
            );
        } else {
            // Export all submissions for this form
            $query = sprintf( "SELECT * FROM `%s` WHERE form_id = %%d ORDER BY created_at DESC", $submissions_table );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- table name is safe (wpdb->prefix)
            $submissions = $wpdb->get_results( 
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                $wpdb->prepare( $query, $form_id ) 
            );
        }
        
        if ( empty( $submissions ) ) {
            wp_send_json_error( 'No submissions found for the selected criteria' );
        }
        
        // Get form fields configuration
        $form_fields_map = array();
        $forms_table = $wpdb->prefix . 'connect2form_forms';
        
        $query = sprintf( "SELECT form_title, fields FROM `%s` WHERE id = %%d", $forms_table );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- table name is safe (wpdb->prefix)
        $form = $wpdb->get_row( 
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $wpdb->prepare( $query, $form_id ) 
        );
        
        $form_title = $form ? $form->form_title : 'Unknown Form';
        
        if ( $form ) {
            $fields = json_decode( $form->fields, true );
            if ( is_array( $fields ) ) {
                foreach ( $fields as $field ) {
                    if ( isset( $field['id'] ) && isset( $field['label'] ) ) {
                        $form_fields_map[ $field['id'] ] = array(
                            'label' => $field['label'],
                            'type' => isset( $field['type'] ) ? $field['type'] : 'text'
                        );
                    }
                }
            }
        }
        
        // Prepare CSV data
        $csv_data = array();
        $headers = array( 'Submission ID', 'Form Name', 'Submission Date', 'Submission Time' );
        
        // Get all unique field IDs
        $all_field_ids = array();
        foreach ( $submissions as $submission ) {
            $data = json_decode( $submission->data, true );
            if ( is_array( $data ) ) {
                foreach ( array_keys( $data ) as $field_id ) {
                    // Skip system fields
                    if ( stripos( $field_id, 'connect2form_' ) === false && 
                         stripos( $field_id, 'submit' ) === false &&
                         stripos( $field_id, 'action' ) === false &&
                         stripos( $field_id, 'nonce' ) === false &&
                         stripos( $field_id, 'timestamp' ) === false &&
                         stripos( $field_id, 'website_id' ) === false ) {
                        if ( ! in_array( $field_id, $all_field_ids, true ) ) {
                            $all_field_ids[] = $field_id;
                        }
                    }
                }
            }
        }
        
        // Add field labels to headers
        foreach ( $all_field_ids as $field_id ) {
            if ( isset( $form_fields_map[ $field_id ] ) ) {
                $headers[] = $form_fields_map[ $field_id ]['label'];
            } else {
                $headers[] = $field_id;
            }
        }
        
        $csv_data[] = $headers;
        
        // Add data rows
        foreach ( $submissions as $submission ) {
            $data = json_decode( $submission->data, true );
            if ( ! is_array( $data ) ) {
                $data = array();
            }
            
            // Split date and time
            $datetime = explode( ' ', $submission->created_at );
            $date = isset( $datetime[0] ) ? $datetime[0] : '';
            $time = isset( $datetime[1] ) ? $datetime[1] : '';
            
            $row = array(
                $submission->id,
                $form_title,
                $date,
                $time,
            );
            
            // Add field values
            foreach ( $all_field_ids as $field_id ) {
                if ( isset( $data[ $field_id ] ) ) {
                    $value = $data[ $field_id ];
                    $field_type = isset( $form_fields_map[ $field_id ] ) ? $form_fields_map[ $field_id ]['type'] : 'text';
                    
                    // Handle file fields - convert to full URLs
                    if ( $field_type === 'file' ) {
                        if ( is_array( $value ) ) {
                            // Multiple files
                            $file_urls = array();
                            foreach ( $value as $file_path ) {
                                if ( ! empty( $file_path ) ) {
                                    $file_urls[] = $this->convert_file_path_to_url( $file_path );
                                }
                            }
                            $row[] = implode( ' | ', $file_urls );
                        } elseif ( ! empty( $value ) ) {
                            // Single file
                            $row[] = $this->convert_file_path_to_url( $value );
                        } else {
                            $row[] = '';
                        }
                    } elseif ( is_array( $value ) ) {
                        // Checkbox or multi-select
                        $row[] = implode( ', ', $value );
                    } else {
                        $row[] = $value;
                    }
                } else {
                    $row[] = '';
                }
            }
            
            $csv_data[] = $row;
        }
        
        // Generate filename
        if ( $export_type === 'date_range' ) {
            $filename = sanitize_title( $form_title ) . '_' . $start_date . '_to_' . $end_date . '.csv';
        } else {
            $filename = sanitize_title( $form_title ) . '_all_' . gmdate( 'Y-m-d' ) . '.csv';
        }
        
        // Send response
        wp_send_json_success( array(
            'filename' => $filename,
            'csv_data' => $csv_data,
            'count' => count( $submissions ),
        ) );
    }
    
    /**
     * Export form with all data (for migration)
     */
    public function ajax_export_form() {
        check_ajax_referer( 'connect2form_bulk_export_submissions', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permission denied' );
        }
        
        $form_id = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : 0;
        $include_submissions = isset( $_POST['include_submissions'] ) ? sanitize_text_field( wp_unslash( $_POST['include_submissions'] ) ) : 'yes';
        
        if ( ! $form_id ) {
            wp_send_json_error( 'Invalid form ID' );
        }
        
        global $wpdb;
        $forms_table = $wpdb->prefix . 'connect2form_forms';
        
        // Get form data
        $query = sprintf( "SELECT * FROM `%s` WHERE id = %%d", $forms_table );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- table name is safe (wpdb->prefix)
        $form = $wpdb->get_row( 
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $wpdb->prepare( $query, $form_id ), 
            ARRAY_A 
        );
        
        if ( ! $form ) {
            wp_send_json_error( 'Form not found' );
        }
        
        // Prepare export data
        $export_data = array(
            'version' => '1.0',
            'export_date' => gmdate( 'Y-m-d H:i:s' ),
            'plugin_version' => defined( 'CONNECT2FORM_VERSION' ) ? CONNECT2FORM_VERSION : '1.0.0',
            'form' => array(
                'form_title' => $form['form_title'],
                'fields' => $form['fields'],
                'settings' => $form['settings'],
                'status' => $form['status'],
                'created_at' => $form['created_at'],
            ),
            'submissions' => array(),
        );
        
        // Include submissions if requested
        if ( $include_submissions === 'yes' ) {
            $submissions_table = $wpdb->prefix . 'connect2form_submissions';
            
            $query = sprintf( "SELECT data, created_at FROM `%s` WHERE form_id = %%d ORDER BY created_at ASC", $submissions_table );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- table name is safe (wpdb->prefix)
            $submissions = $wpdb->get_results( 
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                $wpdb->prepare( $query, $form_id ), 
                ARRAY_A 
            );
            
            $export_data['submissions'] = $submissions;
            $export_data['submissions_count'] = count( $submissions );
        }
        
        // Generate filename
        $filename = sanitize_title( $form['form_title'] ) . '_export_' . gmdate( 'Y-m-d' ) . '.json';
        
        wp_send_json_success( array(
            'filename' => $filename,
            'data' => wp_json_encode( $export_data, JSON_PRETTY_PRINT ),
        ) );
    }
    
    /**
     * Import form from JSON file
     */
    public function ajax_import_form() {
        check_ajax_referer( 'connect2form_bulk_export_submissions', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permission denied' );
        }
        
        // Check if file was uploaded
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File upload validation; $_FILES is a superglobal for file uploads and cannot be sanitized in the traditional sense
        if ( ! isset( $_FILES['import_file'] ) || ! isset( $_FILES['import_file']['error'] ) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK ) {
            wp_send_json_error( 'No file uploaded or upload error' );
        }
        
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- $_FILES array for file upload; validated via wp_handle_upload checks
        $file = $_FILES['import_file'];
        
        // Validate file type
        if ( $file['type'] !== 'application/json' && pathinfo( $file['name'], PATHINFO_EXTENSION ) !== 'json' ) {
            wp_send_json_error( 'Invalid file type. Please upload a JSON file.' );
        }
        
        // Read file content
        $json_content = file_get_contents( $file['tmp_name'] );
        if ( ! $json_content ) {
            wp_send_json_error( 'Failed to read file content' );
        }
        
        // Parse JSON
        $import_data = json_decode( $json_content, true );
        if ( json_last_error() !== JSON_ERROR_NONE ) {
            wp_send_json_error( 'Invalid JSON format: ' . json_last_error_msg() );
        }
        
        // Validate structure
        if ( ! isset( $import_data['form'] ) || ! is_array( $import_data['form'] ) ) {
            wp_send_json_error( 'Invalid form data structure' );
        }
        
        $form_data = $import_data['form'];
        $submissions_data = isset( $import_data['submissions'] ) ? $import_data['submissions'] : array();
        
        // Validate required fields
        if ( empty( $form_data['form_title'] ) || empty( $form_data['fields'] ) ) {
            wp_send_json_error( 'Missing required form data (title or fields)' );
        }
        
        global $wpdb;
        $forms_table = $wpdb->prefix . 'connect2form_forms';
        
        // Insert form
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->insert(
            $forms_table,
            array(
                'form_title' => sanitize_text_field( $form_data['form_title'] ),
                'fields' => $form_data['fields'],
                'settings' => isset( $form_data['settings'] ) ? $form_data['settings'] : '',
                'status' => isset( $form_data['status'] ) ? sanitize_text_field( $form_data['status'] ) : 'active',
                'created_at' => current_time( 'mysql' ),
                'updated_at' => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s' )
        );
        
        if ( ! $result ) {
            wp_send_json_error( 'Failed to import form' );
        }
        
        $new_form_id = $wpdb->insert_id;
        $imported_submissions = 0;
        
        // Import submissions if available
        if ( ! empty( $submissions_data ) && is_array( $submissions_data ) ) {
            $submissions_table = $wpdb->prefix . 'connect2form_submissions';
            
            foreach ( $submissions_data as $submission ) {
                if ( isset( $submission['data'] ) ) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $inserted = $wpdb->insert(
                        $submissions_table,
                        array(
                            'form_id' => $new_form_id,
                            'data' => $submission['data'],
                            'created_at' => isset( $submission['created_at'] ) ? $submission['created_at'] : current_time( 'mysql' ),
                        ),
                        array( '%d', '%s', '%s' )
                    );
                    
                    if ( $inserted ) {
                        $imported_submissions++;
                    }
                }
            }
        }
        
        wp_send_json_success( array(
            'message' => sprintf(
                /* translators: 1: form title, 2: number of submissions */
                __('Form "%1$s" imported successfully with %2$d submissions.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                $form_data['form_title'],
                $imported_submissions
            ),
            'form_id' => $new_form_id,
            'submissions_imported' => $imported_submissions,
        ) );
    }
    
    /**
     * Basic AJAX handler that should always work
     */
    public function ajax_basic_test() {

        
        // Very simple response
        wp_die('{"success":true,"data":{"message":"Basic AJAX working"}}');
    }
    
    /**
     * Ensure integrations plugin is loaded
     */
    public function ensure_integrations_plugin_loaded() {
        // Only run on form builder pages
        if (!isset($_GET['page']) || $_GET['page'] !== 'connect2form') {
            return;
        }
        

        
        // Check if integrations plugin is available
        if (defined('CONNECT2FORM_INTEGRATIONS_DIR') && class_exists('Connect2Form\\Integrations\\Core\\Plugin')) {

            Connect2Form\Integrations\Core\Plugin::getInstance();
        } else {

        }
    }

    /**
     * Log internal admin errors using Logger with safe fallback
     *
     * @param string $message Error message.
     * @param array  $context Error context.
     */
    private function log_error( $message, $context = array() ) {
        try {
            if ( class_exists( 'Connect2Form\\Integrations\\Core\\Services\\Logger' ) ) {
                $logger = new Connect2Form\Integrations\Core\Services\Logger();
                $logger->error( $message, $context );
                return;
            }
        } catch ( \Throwable $e ) {
            // fall through to error_log
        }
    }

    /**
     * Helper method to safely get form setting value
     *
     * @param object $form   Form object.
     * @param string $key    Setting key.
     * @param mixed  $default Default value.
     * @return mixed
     */
    // get_form_setting() moved to trait-connect2form-form-operations.php

    /**
     * Add admin menu pages
     */
    public function add_menu_pages() {
        add_menu_page(
            __( 'Contact Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            __( 'Contact Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'manage_options',
            'connect2form',
            array( $this, 'render_forms_list_page' ),
            'dashicons-email',
            30
        );

        add_submenu_page(
            'connect2form',
            __( 'All Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            __( 'All Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'manage_options',
            'connect2form',
            array( $this, 'render_forms_list_page' )
        );

        add_submenu_page(
            'connect2form',
            __( 'Add New', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            __( 'Add New', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'manage_options',
            'connect2form-new-form',
            array( $this, 'render_form_builder' )
        );

        add_submenu_page(
            'connect2form',
            __('Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            __('Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'manage_options',
            'connect2form-submissions',
            array($this, 'render_submissions_page')
        );

        add_submenu_page(
            'connect2form',
            __('Settings', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            __('Settings', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'manage_options',
            'connect2form-settings',
            array($this->settings, 'render_settings_page')
        );

       
    }

 

    /**
     * Enqueue admin scripts and styles
     *
     * @param string $hook The current admin page hook.
     */
    public function enqueue_scripts( $hook ) {
        // Check if we're on a Connect2Form page.
        $is_connect2form_page = false;

        // Check various possible hook patterns.
        if ( strpos( $hook, 'connect2form' ) !== false ) {
            $is_connect2form_page = true;
        } elseif ( strpos( $hook, 'toplevel_page_connect2form' ) !== false ) {
            $is_connect2form_page = true;
        } elseif ( strpos( $hook, 'connect2form_page_' ) !== false ) {
            $is_connect2form_page = true;
        } elseif ( isset( $_GET['page'] ) && $_GET['page'] === 'connect2form' ) {
            $is_connect2form_page = true;
        }

        // Additional check for edit form page.
        if ( isset( $_GET['page'] ) && $_GET['page'] === 'connect2form' && isset( $_GET['action'] ) && $_GET['action'] === 'edit' ) {
            $is_connect2form_page = true;
        }

        if ( ! $is_connect2form_page ) {
            return;
        }

        // Enqueue WordPress media scripts.
        wp_enqueue_media();

        // Enqueue dashicons.
        wp_enqueue_style( 'dashicons' );

        // Enqueue jQuery UI.
        wp_enqueue_script( 'jquery-ui-core' );
        wp_enqueue_script( 'jquery-ui-sortable' );
        wp_enqueue_script( 'jquery-ui-draggable' );
        wp_enqueue_script( 'jquery-ui-droppable' );
        wp_enqueue_script( 'jquery-ui-dialog' );
        wp_enqueue_script( 'jquery-ui-tabs' );
        wp_enqueue_script( 'jquery-ui-accordion' );

        // Enqueue admin styles.
        wp_enqueue_style(
            'connect2form-admin',
            plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/admin.css',
            array( 'dashicons' ),
            CONNECT2FORM_VERSION
        );

        // Enqueue form builder styles.
        wp_enqueue_style(
            'connect2form-form-builder',
            plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/form-builder.css',
            array( 'dashicons' ),
            CONNECT2FORM_VERSION
        );
        
        // Enqueue submissions table styles.
        wp_enqueue_style(
            'connect2form-submissions',
            plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/submissions.css',
            array( 'dashicons' ),
            CONNECT2FORM_VERSION
        );

        // Register and enqueue admin scripts.
        wp_register_script(
            'connect2form-admin',
            plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/admin.js',
            array( 'jquery', 'jquery-ui-core', 'jquery-ui-sortable' ),
            CONNECT2FORM_VERSION,
            true
        );
        wp_enqueue_script( 'connect2form-admin' );
        
        // Enqueue import/export script for forms list page
        if ( isset( $_GET['page'] ) && $_GET['page'] === 'connect2form' && ! isset( $_GET['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            wp_register_script(
                'connect2form-import-export',
                plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/import-export.js',
                array( 'jquery', 'connect2form-admin' ),
                CONNECT2FORM_VERSION,
                true
            );
            wp_enqueue_script( 'connect2form-import-export' );
        }

        // Enqueue settings page assets
        if ( isset( $_GET['page'] ) && $_GET['page'] === 'connect2form-settings' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            // Enqueue settings CSS
            wp_enqueue_style(
                'connect2form-settings',
                plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/settings.css',
                array( 'connect2form-admin' ),
                CONNECT2FORM_VERSION
            );
            
            // Enqueue settings JS
            wp_register_script(
                'connect2form-settings',
                plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/settings.js',
                array( 'jquery', 'connect2form-admin' ),
                CONNECT2FORM_VERSION,
                true
            );
            wp_enqueue_script( 'connect2form-settings' );
            
            // Enqueue maintenance tools script
            wp_register_script(
                'connect2form-maintenance-tools',
                plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/maintenance-tools.js',
                array( 'jquery', 'connect2form-admin' ),
                CONNECT2FORM_VERSION,
                true
            );
            wp_enqueue_script( 'connect2form-maintenance-tools' );
        }

        // Register and enqueue form builder scripts.
        $form_builder_script_url = plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/form-builder.js';

        // Check if script file exists.
        $form_builder_script_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/js/form-builder.js';

        wp_register_script(
            'connect2form-form-builder',
            $form_builder_script_url,
            array( 'jquery', 'jquery-ui-core', 'jquery-ui-sortable', 'jquery-ui-draggable', 'jquery-ui-droppable' ),
            CONNECT2FORM_VERSION,
            true
        );
        wp_enqueue_script( 'connect2form-form-builder' );

        // Localize form builder script with nonce verification
        $form_id = 0;
        if ( isset( $_GET['id'] ) && is_admin() && current_user_can( 'manage_options' ) ) {
            // Verify nonce if present, or use admin context validation
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'connect2form_admin')) {
                $form_id = intval( $_GET['id'] );
            } elseif (is_admin() && wp_get_referer()) {
                // Allow from trusted admin referer
                $form_id = intval( $_GET['id'] );
            }
        }
        
       
        $form = null;
        if ( $form_id ) {
            // Use service class instead of direct database call.
            if ( class_exists( '\Connect2Form\Integrations\Core\Services\ServiceManager' ) ) {
                $service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
                $form = $service_manager->forms()->get_form( $form_id );
            } else {
                // Fallback to direct database call if service not available.
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- fallback form query; service layer preferred but this is a fallback
                $form = $wpdb->get_row( $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}connect2form_forms WHERE id = %d",
                    $form_id
                ) );
                
                if ( $form ) {
                    // Debug: Log what we retrieved from database
                    
                    // Decode JSON for direct database calls - only if they are strings
                    $form->fields = is_string( $form->fields ) ? json_decode( $form->fields, true ) : ( is_array( $form->fields ) ? $form->fields : array() );
                    $form->settings = is_string( $form->settings ) ? json_decode( $form->settings, true ) : ( is_array( $form->settings ) ? $form->settings : array() );
                    
                }
            }
        }

        wp_localize_script( 'connect2form-form-builder', 'connect2formCF', array(
            'ajaxurl' => esc_url( admin_url( 'admin-ajax.php' ) ),
            'nonce' => wp_create_nonce( 'connect2form_nonce' ),
            'adminNonce' => wp_create_nonce( 'connect2form_admin_nonce' ),
            'formDeleteNonce' => wp_create_nonce( 'connect2form_delete_form' ),
            'formBulkDeleteNonce' => wp_create_nonce( 'connect2form_bulk_delete_forms' ),
            'submissionDeleteNonce' => wp_create_nonce( 'connect2form_delete_submission' ),
            'submissionBulkDeleteNonce' => wp_create_nonce( 'connect2form_bulk_delete_submissions' ),
            'submissionBulkExportNonce' => wp_create_nonce( 'connect2form_bulk_export_submissions' ),
            'formsListUrl' => esc_url( admin_url( 'admin.php?page=connect2form' ) ),
            'currentFormId' => $form_id,
            'adminEmail' => get_option( 'admin_email' ),
            'formData' => $form ? array(
                'id' => $form->id,
                'title' => $form->form_title,
                'fields' => is_string( $form->fields ) ? json_decode( $form->fields, true ) : ( is_array( $form->fields ) ? $form->fields : array() ),
                'settings' => is_string( $form->settings ) ? json_decode( $form->settings, true ) : ( is_array( $form->settings ) ? $form->settings : array() ),
            ) : array(),
            'i18n' => array(
                'confirmDelete' => __('Are you sure you want to delete this field?', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'fieldRequired' => __('This field is required', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'saveSuccess' => __('Form saved successfully', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'saveError' => __('Error saving form', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            ),
        ) );

        // Add inline script to test if JavaScript is working.

        // Load integration scripts if addon is active.
        if ( file_exists( plugin_dir_path( dirname( __FILE__ ) ) . 'addons/integrations-manager/integrations-manager.php' ) ) {
            // Enqueue integration styles.
            wp_enqueue_style(
                'connect2form-integrations-admin',
                plugin_dir_url( dirname( __FILE__ ) ) . 'addons/integrations-manager/assets/css/admin/integrations-admin.css',
                array( 'dashicons' ),
                CONNECT2FORM_VERSION
            );

            // Register and enqueue integration scripts.
            wp_register_script(
                'connect2form-integrations-admin',
                plugin_dir_url( dirname( __FILE__ ) ) . 'addons/integrations-manager/assets/js/admin/integrations-admin.js',
                array( 'jquery', 'wp-util' ),
                CONNECT2FORM_VERSION,
                true
            );
            wp_enqueue_script( 'connect2form-integrations-admin' );

            // Register and enqueue Mailchimp scripts for form edit pages.
            // Note: HubSpot handles its own script loading to avoid conflicts.
            wp_register_script(
                'connect2form-mailchimp',
                plugin_dir_url( dirname( __FILE__ ) ) . 'addons/integrations-manager/assets/js/admin/mailchimp.js',
                array( 'jquery', 'wp-util' ),
                CONNECT2FORM_VERSION,
                true
            );
            wp_enqueue_script( 'connect2form-mailchimp' );

            wp_register_script(
                'connect2form-mailchimp-form',
                plugin_dir_url( dirname( __FILE__ ) ) . 'addons/integrations-manager/assets/js/admin/mailchimp-form.js',
                array( 'jquery', 'wp-util', 'connect2form-mailchimp' ),
                CONNECT2FORM_VERSION,
                true
            );
            wp_enqueue_script( 'connect2form-mailchimp-form' );

            // Note: Each integration handles its own localization to avoid conflicts.
        }

        // Fallback: Ensure form-builder.js is loaded on edit form pages.
        if ( isset( $_GET['page'] ) && $_GET['page'] === 'connect2form' && isset( $_GET['action'] ) && $_GET['action'] === 'edit' ) {
            // Double-check if form-builder script is already enqueued.
            if ( ! wp_script_is( 'connect2form-form-builder', 'enqueued' ) ) {
                wp_enqueue_script( 'connect2form-form-builder' );
            }
        }
    }
    
    
    /**
     * Check if current user can manage forms
     */
    private function can_manage_forms() {
        return Connect2Form_Capabilities::can_manage_forms();
    }
    
    /**
     * Check if current user can view submissions
     */
    private function can_view_submissions() {
        return Connect2Form_Capabilities::can_view_submissions();
    }
    
    /**
     * Check if current user can manage settings
     */
    private function can_manage_settings() {
        return Connect2Form_Capabilities::can_manage_settings();
    }
    
    /**
     * Check if current user can perform maintenance
     */
    private function can_perform_maintenance() {
        return current_user_can('connect2form_maintenance');
    }
    
    /**
     * Check if current user can backup data
     */
    private function can_backup_data() {
        return current_user_can('connect2form_backup_data');
    }
}