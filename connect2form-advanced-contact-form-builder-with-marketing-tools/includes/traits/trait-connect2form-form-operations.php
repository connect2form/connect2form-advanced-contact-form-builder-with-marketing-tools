<?php
/**
 * Connect2Form Form Operations Trait
 *
 * Contains form CRUD operations and helper methods
 *
 * @package Connect2Form
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Trait for handling form operations
 *
 * @since 1.0.0
 */
trait Connect2Form_Form_Operations {

    /**
     * Convert file path to URL for CSV export
     *
     * @param string $file_path File path to convert.
     * @return string File URL.
     */
    protected function convert_file_path_to_url( $file_path ) {
        if ( empty( $file_path ) ) {
            return '';
        }
        
        // If already a URL, return as is
        if ( stripos( $file_path, 'http://' ) === 0 || stripos( $file_path, 'https://' ) === 0 ) {
            return $file_path;
        }
        
        $upload_dir = wp_upload_dir();
        
        // If it's an absolute path, convert it
        if ( strpos( $file_path, $upload_dir['basedir'] ) === 0 ) {
            return str_replace( $upload_dir['basedir'], $upload_dir['baseurl'], $file_path );
        }
        
        // If it's a relative path from uploads directory
        return trailingslashit( $upload_dir['baseurl'] ) . ltrim( $file_path, '/' );
    }

    /**
     * Get form setting with fallback
     *
     * @param object $form    Form object.
     * @param string $key     Setting key.
     * @param mixed  $default Default value.
     * @return mixed Setting value or default.
     */
    private function get_form_setting( $form, $key, $default = '' ) {
        if ( ! $form || ! isset( $form->settings ) ) {
            return $default;
        }
        
        // Handle both JSON string and array formats
        if ( is_string( $form->settings ) ) {
            $settings = json_decode( $form->settings, true );
            if ( json_last_error() !== JSON_ERROR_NONE ) {
                $settings = array();
            }
        } else {
            $settings = is_array( $form->settings ) ? $form->settings : array();
        }
        
        return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
    }

    /**
     * Get form by ID
     *
     * @param int $form_id Form ID.
     * @return object|null Form object or null.
     */
    private function get_form($form_id) {
        // Use service class instead of direct database call
        if (class_exists('\Connect2Form\Integrations\Core\Services\ServiceManager')) {
            $service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
            $form = $service_manager->forms()->get_form($form_id);
            
            if ($form) {
                // FormService already decodes these, so ensure they are arrays
                $form->fields = is_array($form->fields) ? $form->fields : array();
                $form->settings = is_array($form->settings) ? $form->settings : array();
            }
            
            return $form;
        } else {
            // Fallback to direct database call if service not available
            global $wpdb;
            $table_name = $wpdb->prefix . 'connect2form_forms';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fallback form query with validated table identifier; service layer preferred but this is a fallback
            $form = $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$table_name}` WHERE id = %d", $form_id));
            
            if ($form) {
                // Decode JSON for direct database calls - only if they are strings
                $form->fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
                $form->settings = is_string($form->settings) ? json_decode($form->settings, true) : (is_array($form->settings) ? $form->settings : array());
            }
            
            return $form;
        }
    }

    /**
     * Delete form
     *
     * @param int $form_id Form ID.
     * @return bool Success status.
     */
    public function delete_form( $form_id ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return false;
        }

        // Filter form ID before deletion.
        $form_id = apply_filters( 'connect2form_form_id_before_delete', $form_id );

        // Action hook before deleting form.
        do_action( 'connect2form_before_delete_form', $form_id );

        $form_data = null;
        $result = false;

        if ( class_exists( '\Connect2Form\Integrations\Core\Services\ServiceManager' ) ) {
            $service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
            $form_data = $service_manager->forms()->get_form( $form_id );
            $result = $service_manager->forms()->delete_form( $form_id );
        } else {
            // Fallback to direct database call if service not available.
            global $wpdb;
            $table_name = $wpdb->prefix . 'connect2form_forms';

            // Get form data before deletion for hooks.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fallback form query for deletion hook with validated table identifier; service layer preferred but this is a fallback
            $form_data = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_name}` WHERE id = %d", $form_id ) );

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- form deletion operation; no caching needed for form deletion
            $result = $wpdb->delete( $table_name, array( 'id' => $form_id ) );
        }

        if ( $result === false ) {
            return false;
        }

        // Action hook after deleting form.
        do_action( 'connect2form_after_delete_form', $form_id, $form_data );

        return true;
    }

    /**
     * Create auto-draft form
     *
     * @return int|false Form ID or false on failure.
     */
    private function create_auto_draft_form() {
        global $wpdb;
        
        // Generate random form title
        $form_title = $this->generate_random_form_title();
        
        // Create default fields (Name, Email, Phone, Message)
        $default_fields = array(
            array(
                'id' => 'field_' . time() . '001',
                'type' => 'text',
                'label' => 'Name',
                'name' => 'field_' . time() . '001',
                'required' => true,
                'placeholder' => 'Your Name',
                'order' => 0,
                'size' => 'medium',
                'layout' => 'single'
            ),
            array(
                'id' => 'field_' . time() . '002',
                'type' => 'email',
                'label' => 'Email',
                'name' => 'field_' . time() . '002',
                'required' => true,
                'placeholder' => 'your@email.com',
                'order' => 1,
                'size' => 'medium',
                'layout' => 'single'
            ),
            array(
                'id' => 'field_' . time() . '003',
                'type' => 'phone',
                'label' => 'Phone',
                'name' => 'field_' . time() . '003',
                'required' => false,
                'placeholder' => 'Your Phone Number',
                'order' => 2,
                'size' => 'medium',
                'layout' => 'single'
            ),
            array(
                'id' => 'field_' . time() . '004',
                'type' => 'textarea',
                'label' => 'Message',
                'name' => 'field_' . time() . '004',
                'required' => true,
                'placeholder' => 'Your Message',
                'order' => 3,
                'size' => 'medium',
                'layout' => 'single',
                'rows' => 5
            )
        );
        
        // Default settings
        $default_settings = array(
            'submit_text' => 'Submit',
            'success_message' => 'Thank you! Your form has been submitted successfully.',
            'error_message' => 'Please fix the errors below and try again.',
            'required_message' => 'This field is required.',
            'redirect_type' => 'message',
            'thank_you_message' => 'Thank you for your submission! We will get back to you soon.',
            'redirect_url' => '',
            'redirect_new_tab' => false,
            'enable_ajax' => true,
            'scroll_to_error' => true,
            'enable_honeypot' => true,
            'email_notifications' => array()
        );
        
        // Insert into database
        $table_name = $wpdb->prefix . 'connect2form_forms';
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- auto-draft form creation; direct insert needed for new form; no caching applicable
        $result = $wpdb->insert(
            $table_name,
            array(
                'form_title' => $form_title,
                'fields' => wp_json_encode( $default_fields ),
                'settings' => wp_json_encode( $default_settings ),
                'status' => 'draft',
                'created_at' => current_time( 'mysql' ),
                'updated_at' => current_time( 'mysql' )
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s' )
        );
        
        if ( $result ) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Generate random form title
     *
     * @return string Generated form title.
     */
    private function generate_random_form_title() {
        global $wpdb;
        
        // Get count of existing forms
        $table_name = $wpdb->prefix . 'connect2form_forms';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- auto-draft form count query; table name is built from trusted prefix; no caching needed for form count
        $count = $wpdb->get_var( "SELECT COUNT(*) FROM `{$table_name}`" );
        
        // Generate title like "Form 1", "Form 2", etc.
        $form_number = intval( $count ) + 1;
        
        // Check if this title already exists
        $title = 'Form ' . $form_number;
        
        // Build query with safe interpolation for table name
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- auto-draft title check query; no caching needed for unique title check
        $existing = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM `{$wpdb->prefix}connect2form_forms` WHERE form_title = %s",
            $title
        ) );
        
        // If exists, add timestamp to make it unique
        if ( $existing > 0 ) {
            $title = 'Form ' . $form_number . ' - ' . gmdate( 'Y-m-d H:i:s' );
        }
        
        return $title;
    }
}