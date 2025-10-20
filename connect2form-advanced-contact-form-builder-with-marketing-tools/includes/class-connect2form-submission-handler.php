<?php
/**
 * Connect2Form Submission Handler Class
 *
 * Handles form submission processing, validation, and email notifications
 *
 * @package Connect2Form
 * @since 1.0.0
 */

if (!defined('WPINC')) {
    die;
}

class Connect2Form_Submission_Handler {
    /**
     * Flag to track if submission is marked as spam
     */
    private $is_spam_submission = false;
    
    public function __construct() {
        add_action('wp_ajax_connect2form_submit', array($this, 'handle_submission'));
        add_action('wp_ajax_nopriv_connect2form_submit', array($this, 'handle_submission'));
        add_action('wp_ajax_connect2form_clear_rate_limit', array($this, 'clear_rate_limit'));
        
        // Handle traditional form submissions (non-AJAX)
        add_action('init', array($this, 'handle_traditional_submission'));
    }

    public function handle_submission() {
        try {
            // Use proper AJAX referer check for better CSRF protection
            if (!check_ajax_referer('connect2form_submit', 'nonce', false)) {
                wp_send_json_error('Security check failed. Please refresh the page and try again.');
            }

        // Rate limiting check
        if (!$this->check_rate_limit()) {
            wp_send_json_error($this->get_translated_message('Too many submissions. Please wait a moment before trying again.'));
        }

        // Honeypot validation based on global settings
        $global_honeypot_settings = get_option('connect2form_antispam_settings', array());
        $enable_honeypot = isset($global_honeypot_settings['enable_honeypot']) ? (bool)$global_honeypot_settings['enable_honeypot'] : false;
        $honeypot_action = isset($global_honeypot_settings['honeypot_action']) ? $global_honeypot_settings['honeypot_action'] : 'mark_spam';
        
        if ($enable_honeypot && isset($_POST['website']) && !empty($_POST['website'])) {
            // Honeypot was filled - this is likely spam
            if ($honeypot_action === 'discard') {
                // Do not create an entry - just die silently
                wp_send_json_error($this->get_translated_message('Invalid submission detected.'));
            } else {
                // Mark as spam - continue processing but mark submission as spam
                $this->is_spam_submission = true;
            }
        }

        // Timestamp validation (prevent old submissions) - increased to 24 hours for better user experience
        if (isset($_POST['timestamp']) && !empty($_POST['timestamp'])) {
            $submission_time = absint($_POST['timestamp']);
            $current_time = time();
            $time_diff = $current_time - $submission_time;
            
            if ($time_diff > 86400) {
                wp_send_json_error($this->get_translated_message('Submission expired. Please refresh the page and try again.'));
            }
        }

            $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
            
            if (!$form_id) {
                wp_send_json_error($this->get_translated_message('Invalid form ID'));
            }

        // Get form data with caching for better performance
        $form = $this->get_form_cached($form_id);
        
        if (!$form) {
            wp_send_json_error($this->get_translated_message('Form not found'));
        }

        // Ensure form object has required properties
        if (!isset($form->settings)) {
            $form->settings = array();
        }
        if (!isset($form->fields)) {
            $form->fields = array();
        }
        
        // Ensure settings and fields are arrays
        if (is_string($form->settings)) {
            $decoded_settings = json_decode($form->settings, true);
            $form->settings = (json_last_error() === JSON_ERROR_NONE && is_array($decoded_settings)) ? $decoded_settings : array();
        }
        if (is_string($form->fields)) {
            $decoded_fields = json_decode($form->fields, true);
            $form->fields = (json_last_error() === JSON_ERROR_NONE && is_array($decoded_fields)) ? $decoded_fields : array();
        }

        // Extract only form-specific data instead of whole $_POST array
        $form_data = $this->extract_form_data($form, $_POST);
        $form_files = $this->extract_form_files($form, $_FILES);
        
        
        
        // Action hook before validation
        do_action('connect2form_before_validation', $form, $form_data, $form_files);

        // Validate submission
        $validation = $this->validate_submission($form, $form_data);
        if (is_wp_error($validation)) {
            // Filter validation error message
            $error_message = apply_filters('connect2form_validation_error_message', $validation->get_error_message(), $validation, $form);
            wp_send_json_error($error_message);
        }

        // Action hook after validation
        do_action('connect2form_after_validation', $form, $form_data, $form_files);

        // Process file uploads
        $files = $this->handle_file_uploads($form, $form_files);
        if (is_wp_error($files)) {
            wp_send_json_error($files->get_error_message());
        }

        // Filter submission data before saving
        $submission_data = array_merge($form_data, $files);
        $submission_data = apply_filters('connect2form_submission_data', $submission_data, $form);

        // Prepare submission data for database
        $db_submission_data = array(
            'form_id' => $form_id,
            'data' => $submission_data, // Pass raw data for SubmissionService to encode
            'created_at' => current_time('mysql')
        );

        // Filter database submission data
        $db_submission_data = apply_filters('connect2form_db_submission_data', $db_submission_data, $submission_data, $form);

        // Action hook before saving submission
        do_action('connect2form_before_save_submission', $db_submission_data, $submission_data, $form);

        // Optimized database insertion
        $submission_id = $this->insert_submission_optimized($form_id, $submission_data);

        if ($submission_id === false) {
            wp_send_json_error($this->get_translated_message('Failed to save submission'));
        }

        // Action hook after saving submission
        do_action('connect2form_after_save_submission', $submission_id, $db_submission_data, $submission_data, $form);

        // Process legacy integrations (basic Mailchimp/HubSpot)
        if (class_exists('Connect2Form_Integrations')) {
            try {
                $integrations = new Connect2Form_Integrations();
                $form_data = array(
                    'form_id' => $form_id,
                    'fields' => $submission_data
                );
                $integrations->process_integrations($submission_id, $form_data, $form);
            } catch (Exception $e) {
                // Continue with form processing even if legacy integration fails
            }
        }

        // Trigger integrations plugin hook (if Connect2Form Integrations plugin is active)
        try {
            $addon_form_data = array(
                'form_id' => $form_id,
                'fields' => $submission_data
            );
            do_action('connect2form_after_submission', $submission_id, $addon_form_data);
        } catch (Exception $e) {
            // Continue with form processing even if integrations plugin fails
        }

        // Get form settings for notifications and response
        $form_settings = $form->settings;
        
        // Send notifications asynchronously for better performance
        $this->schedule_email_notifications($form, $submission_data, $form_settings);

        // Action hook after all processing is complete
        do_action('connect2form_after_complete_submission', $submission_id, $submission_data, $form);

        // Success response
        $success_message = !empty($form_settings['success_message']) 
            ? $form_settings['success_message'] 
            : $this->get_translated_message('Form submitted successfully!');

        $response_data = array(
            'message' => $success_message,
            'submission_id' => $submission_id
        );
        
        // Add redirect URL if configured and redirect type is 'redirect'
        if (!empty($form_settings['redirect_type']) && $form_settings['redirect_type'] === 'redirect' && !empty($form_settings['redirect_url'])) {
            $response_data['redirect_url'] = esc_url($form_settings['redirect_url']);
            $response_data['redirect_new_tab'] = !empty($form_settings['redirect_new_tab']) ? true : false;
        }

        wp_send_json_success($response_data);
        
    } catch (Exception $e) {
        wp_send_json_error('An error occurred while processing your submission. Please try again.');
    }
}

        /**
         * Handle traditional form submissions (non-AJAX)
         */
        public function handle_traditional_submission() {
            // Check if this is a Connect2Form submission
            if (!isset($_POST['action']) || $_POST['action'] !== 'connect2form_submit') {
                return;
            }
            
            // Skip if this is an AJAX request
            if (defined('DOING_AJAX') && DOING_AJAX) {
                return;
            }
            
            // Skip if this is an AJAX request (alternative check)
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower(sanitize_text_field(wp_unslash($_SERVER['HTTP_X_REQUESTED_WITH']))) === 'xmlhttprequest') {
                return;
            }
        
        // Verify nonce with proper CSRF protection
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'connect2form_submit')) {
            wp_die('Security check failed. Please try again.');
        }
        
        // Rate limiting check
        if (!$this->check_rate_limit()) {
            wp_die(esc_html($this->get_translated_message('Too many submissions. Please wait a moment before trying again.')));
        }
        
        // Honeypot validation based on global settings
        $global_honeypot_settings = get_option('connect2form_antispam_settings', array());
        $enable_honeypot = isset($global_honeypot_settings['enable_honeypot']) ? (bool)$global_honeypot_settings['enable_honeypot'] : false;
        $honeypot_action = isset($global_honeypot_settings['honeypot_action']) ? $global_honeypot_settings['honeypot_action'] : 'mark_spam';
        
        if ($enable_honeypot && isset($_POST['website']) && !empty($_POST['website'])) {
            // Honeypot was filled - this is likely spam
            if ($honeypot_action === 'discard') {
                // Do not create an entry - just die silently
                wp_die(esc_html($this->get_translated_message('Invalid submission detected.')));
            } else {
                // Mark as spam - continue processing but mark submission as spam
                $this->is_spam_submission = true;
            }
        }
        
        // Timestamp validation
        if (isset($_POST['timestamp']) && !empty($_POST['timestamp'])) {
            $submission_time = absint($_POST['timestamp']);
            $current_time = time();
            $time_diff = $current_time - $submission_time;
            
            if ($time_diff > 86400) {
                wp_die(esc_html($this->get_translated_message('Submission expired. Please refresh the page and try again.')));
            }
        }
        
        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
        if (!$form_id) {
            wp_die(esc_html($this->get_translated_message('Invalid form ID')));
        }
        
        // Get form data
        $form = $this->get_form_cached($form_id);
        if (!$form) {
            wp_die(esc_html($this->get_translated_message('Form not found')));
        }
        
        // Ensure form object has required properties
        if (!isset($form->settings)) {
            $form->settings = array();
        }
        if (!isset($form->fields)) {
            $form->fields = array();
        }
        
        // Ensure settings and fields are arrays
        if (is_string($form->settings)) {
            $decoded_settings = json_decode($form->settings, true);
            $form->settings = (json_last_error() === JSON_ERROR_NONE && is_array($decoded_settings)) ? $decoded_settings : array();
        }
        if (is_string($form->fields)) {
            $decoded_fields = json_decode($form->fields, true);
            $form->fields = (json_last_error() === JSON_ERROR_NONE && is_array($decoded_fields)) ? $decoded_fields : array();
        }
        
        // Extract form data
        $form_data = $this->extract_form_data($form, $_POST);
        $form_files = $this->extract_form_files($form, $_FILES);
        
        // Action hook before validation
        do_action('connect2form_before_validation', $form, $form_data, $form_files);
        
        // Validate submission
        $validation = $this->validate_submission($form, $form_data);
        if (is_wp_error($validation)) {
            $error_message = apply_filters('connect2form_validation_error_message', $validation->get_error_message(), $validation, $form);
            wp_die(esc_html($error_message));
        }
        
        // Action hook after validation
        do_action('connect2form_after_validation', $form, $form_data, $form_files);
        
        // Process file uploads
        $files = $this->handle_file_uploads($form, $form_files);
        if (is_wp_error($files)) {
            wp_die(esc_html($files->get_error_message()));
        }
        
        // Filter submission data before saving
        $submission_data = array_merge($form_data, $files);
        $submission_data = apply_filters('connect2form_submission_data', $submission_data, $form);
        
        // Prepare submission data for database
        $db_submission_data = array(
            'form_id' => $form_id,
            'data' => $submission_data,
            'created_at' => current_time('mysql')
        );
        
        // Filter database submission data
        $db_submission_data = apply_filters('connect2form_db_submission_data', $db_submission_data, $submission_data, $form);
        
        // Action hook before saving submission
        do_action('connect2form_before_save_submission', $db_submission_data, $submission_data, $form);
        
        // Save submission
        $submission_id = $this->insert_submission_optimized($form_id, $submission_data);
        
        if ($submission_id === false) {
            wp_die(esc_html($this->get_translated_message('Failed to save submission')));
        }
        
        // Action hook after saving submission
        do_action('connect2form_after_save_submission', $submission_id, $db_submission_data, $submission_data, $form);
        
        // Process integrations
        if (class_exists('Connect2Form_Integrations')) {
            try {
                $integrations = new Connect2Form_Integrations();
                $form_data = array(
                    'form_id' => $form_id,
                    'fields' => $submission_data
                );
                $integrations->process_integrations($submission_id, $form_data, $form);
            } catch (Exception $e) {
                // Continue with form processing even if legacy integration fails
            }
        }
        
        // Trigger integrations plugin hook
        try {
            $addon_form_data = array(
                'form_id' => $form_id,
                'fields' => $submission_data
            );
            do_action('connect2form_after_submission', $submission_id, $addon_form_data);
        } catch (Exception $e) {
            // Continue with form processing even if integrations plugin fails
        }
        
        // Get form settings
        $form_settings = $form->settings;
        
        // Send notifications asynchronously
        $this->schedule_email_notifications($form, $submission_data, $form_settings);
        
        // Action hook after all processing is complete
        do_action('connect2form_after_complete_submission', $submission_id, $submission_data, $form);
        
        // Handle redirect or success message
        $redirect_url = isset($_POST['redirect_url']) ? esc_url_raw(wp_unslash($_POST['redirect_url'])) : '';
        $redirect_new_tab = isset($_POST['redirect_new_tab']) && $_POST['redirect_new_tab'] === '1';
        
        // Get the referer URL to redirect back to the form page
        $referer_url = isset($_POST['wp_http_referer']) ? esc_url_raw(wp_unslash($_POST['wp_http_referer'])) : wp_get_referer();
        if (empty($referer_url)) {
            $referer_url = home_url();
        }
        
        // If redirect URL is provided, redirect
        if (!empty($redirect_url)) {
            if ($redirect_new_tab) {
                // For new tab redirect, we need to use JavaScript
                echo '<script>window.open("' . esc_js($redirect_url) . '", "_blank");</script>';
                echo '<p>' . esc_html($this->get_translated_message('Form submitted successfully!')) . '</p>';
                echo '<p><a href="' . esc_url($redirect_url) . '" target="_blank">Click here if the redirect didn\'t work</a></p>';
            } else {
                // Same tab redirect
                wp_redirect($redirect_url);
                exit;
            }
        } else {
            // Redirect back to the form page with success message
            $success_message = !empty($form_settings['success_message']) 
                ? $form_settings['success_message'] 
                : $this->get_translated_message('Form submitted successfully!');
            
            // Add success parameter to URL
            $success_url = add_query_arg(array(
                'connect2form_success' => '1',
                'connect2form_message' => urlencode($success_message),
                'connect2form_form_id' => $form_id
            ), $referer_url);
            
            wp_redirect($success_url);
            exit;
        }
        
        exit;
    }

    /**
     * Get validation message for a field
     */
    private function get_field_validation_message($field, $field_type, $default_message) {
        // Check if field has custom validation message
        if (!empty($field['validation_message'])) {
            return $field['validation_message'];
        }
        
        // Fallback to default messages based on field type
        $default_messages = array(
            'text' => $this->get_translated_message('This field is required.'),
            'textarea' => $this->get_translated_message('This field is required.'),
            'email' => $this->get_translated_message('Please enter a valid email address.'),
            'number' => $this->get_translated_message('Please enter a valid number.'),
            'date' => $this->get_translated_message('Please enter a valid date.'),
            'phone' => $this->get_translated_message('Please enter a valid phone number.'),
            'select' => $this->get_translated_message('Please select an option.'),
            'radio' => $this->get_translated_message('Please select an option.'),
            'checkbox' => $this->get_translated_message('Please select at least one option.'),
            'file' => $this->get_translated_message('Please select a file.'),
            'consent' => $this->get_translated_message('You must agree to the terms before submitting.')
        );
        
        return $default_messages[$field_type] ?? $default_message ?? $this->get_translated_message('This field is required.');
    }

    /**
     * Validate form submission
     */
    private function validate_submission($form, $data) {
        if (empty($form->fields)) {
            return new WP_Error('no_fields', $this->get_translated_message('No form fields found'));
        }

        $fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
        if (!is_array($fields)) {
            return new WP_Error('invalid_fields', $this->get_translated_message('Invalid form configuration'));
        }

        foreach ($fields as $field) {
            // Use 'id' as the field name since that's what's used in the form rendering and data extraction
            $field_name = !empty($field['id']) ? $field['id'] : (!empty($field['name']) ? $field['name'] : '');
            
            if (empty($field_name)) {
                continue;
            }

            $field_value = isset($data[$field_name]) ? $data[$field_name] : '';

            // Check if field is conditionally hidden - skip validation if hidden
            if (!empty($field['required']) && empty($field_value)) {
                // Check if this field has conditional logic and should be hidden
                if ($this->is_field_conditionally_hidden($field, $data, $fields)) {
                    continue; // Skip validation for hidden conditional fields
                }
                
                $validation_message = $this->get_field_validation_message($field, $field['type'], 'This field is required.');
                return new WP_Error('required_field', $validation_message);
            }

            // Email validation
            if ($field['type'] === 'email' && !empty($field_value) && !is_email($field_value)) {
                $validation_message = $this->get_field_validation_message($field, 'email', 'Please enter a valid email address.');
                return new WP_Error('invalid_email', $validation_message);
            }

            // URL validation
            if ($field['type'] === 'url' && !empty($field_value) && !filter_var($field_value, FILTER_VALIDATE_URL)) {
                $validation_message = $this->get_field_validation_message($field, 'url', 'Please enter a valid URL.');
                return new WP_Error('invalid_url', $validation_message);
            }

            // Number validation
            if ($field['type'] === 'number' && !empty($field_value) && !is_numeric($field_value)) {
                $validation_message = $this->get_field_validation_message($field, 'number', 'Please enter a valid number.');
                return new WP_Error('invalid_number', $validation_message);
            }

            // Date validation
            if ($field['type'] === 'date' && !empty($field_value)) {
                $date = DateTime::createFromFormat('Y-m-d', $field_value);
                if (!$date || $date->format('Y-m-d') !== $field_value) {
                    $validation_message = $this->get_field_validation_message($field, 'date', 'Please enter a valid date.');
                    return new WP_Error('invalid_date', $validation_message);
                }
            }

            // Consent field validation
            if ($field['type'] === 'consent' && !empty($field['required']) && empty($field_value)) {
                $validation_message = $this->get_field_validation_message($field, 'consent', 'You must agree to the terms before submitting.');
                return new WP_Error('consent_required', $validation_message);
            }

            // Apply custom validation filters
            $validation_result = apply_filters('connect2form_validate_field', true, $field, $field_value, $data);
            if (is_wp_error($validation_result)) {
                return $validation_result;
            }
        }

        // reCAPTCHA validation
        if ($this->has_recaptcha_field($fields)) {
            $recaptcha_validation = $this->validate_recaptcha($data);
            if (is_wp_error($recaptcha_validation)) {
                return $recaptcha_validation;
            }
        }
        
        // GDPR consent validation
        if (!Connect2Form_Data_Management::validate_gdpr_consent($data)) {
            return new WP_Error('gdpr_consent_required', $this->get_translated_message('You must agree to the privacy policy to submit this form.'));
        }
        
        // Security checks
        do_action('connect2form_before_submission', $data);

        return true;
    }

    /**
     * Check if form has reCAPTCHA field
     */
    private function has_recaptcha_field($fields) {
        foreach ($fields as $field) {
            if (!empty($field['type']) && ($field['type'] === 'captcha' || $field['type'] === 'recaptcha')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Validate reCAPTCHA
     */
    private function validate_recaptcha($data) {
        if (empty($data['g-recaptcha-response'])) {
            return new WP_Error('recaptcha_required', $this->get_translated_message('Please complete the CAPTCHA verification.'));
        }

        $recaptcha_settings = get_option('connect2form_recaptcha_settings', array());
        if (empty($recaptcha_settings['secret_key'])) {
            return new WP_Error('recaptcha_not_configured', $this->get_translated_message('reCAPTCHA is not properly configured.'));
        }

        $response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', array(
            'body' => array(
                'secret' => $recaptcha_settings['secret_key'],
                'response' => sanitize_text_field($data['g-recaptcha-response']),
                'remoteip' => $this->get_client_ip()
            ),
            'timeout' => 10,
            'user-agent' => 'Connect2Form/' . CONNECT2FORM_VERSION
        ));

        if (is_wp_error($response)) {
            return new WP_Error('recaptcha_request_failed', $this->get_translated_message('CAPTCHA verification failed. Please try again.'));
        }

        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);

        if (!$result || !$result['success']) {
            return new WP_Error('recaptcha_verification_failed', $this->get_translated_message('CAPTCHA verification failed. Please try again.'));
        }

        return true;
    }

    /**
     * Handle file uploads
     */
    private function handle_file_uploads($form, $files) {
        $uploaded_files = array();
        $upload_dir = wp_upload_dir();
        $connect2form_dir = $upload_dir['basedir'] . '/connect2form';

        // Get form fields for field-specific validation
        $form_fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
        $field_settings = array();
        $file_field_ids = array();
        
        foreach ($form_fields as $field) {
            if (!empty($field['id'])) {
                $field_settings[$field['id']] = $field;
                // Track all file field IDs
                if (!empty($field['type']) && $field['type'] === 'file') {
                    $file_field_ids[] = $field['id'];
                }
            }
        }
        
        // Initialize all file fields with empty strings (will be overwritten if file is uploaded)
        foreach ($file_field_ids as $field_id) {
            $uploaded_files[$field_id] = '';
        }
        
        // If no files were submitted, return the empty file fields
        if (empty($files)) {
            return $uploaded_files;
        }

        // Create upload directory if it doesn't exist
        if (!file_exists($connect2form_dir)) {
            wp_mkdir_p($connect2form_dir);
            
            // Add .htaccess for security
            $htaccess_content = "Options -Indexes\nDeny from all\n";
            file_put_contents($connect2form_dir . '/.htaccess', $htaccess_content);
        }

        foreach ($files as $field_name => $file) {
            // Skip if file data is not properly formatted
            if (!isset($file['name']) || !isset($file['tmp_name']) || !isset($file['error'])) {
                continue;
            }
            
            // Get field-specific settings for validation
            $field_config = isset($field_settings[$field_name]) ? $field_settings[$field_name] : array();
            
            // Check if this is a multiple file upload (array of files)
            $is_multiple = is_array($file['name']);
            
            if ($is_multiple) {
                // Handle multiple files (or single file from input with multiple attribute)
                $file_array = array();
                $num_files = is_array($file['name']) ? count($file['name']) : 1;
                
                for ($i = 0; $i < $num_files; $i++) {
                    // Extract file data based on structure
                    $single_file = array(
                        'name'     => is_array($file['name']) ? $file['name'][$i] : $file['name'],
                        'type'     => is_array($file['type']) ? $file['type'][$i] : $file['type'],
                        'tmp_name' => is_array($file['tmp_name']) ? $file['tmp_name'][$i] : $file['tmp_name'],
                        'error'    => is_array($file['error']) ? $file['error'][$i] : $file['error'],
                        'size'     => is_array($file['size']) ? $file['size'][$i] : $file['size'],
                    );
                    
                    // Skip if empty or error
                    if (empty($single_file['tmp_name']) || $single_file['error'] !== UPLOAD_ERR_OK) {
                        continue;
                    }
                    
                    // Validate file
                    $validation = $this->validate_file_upload($single_file, $field_config);
                    if (is_wp_error($validation)) {
                        return $validation;
                    }
                    
                    // Process the file
                    $result = $this->process_single_file_upload($single_file, $connect2form_dir, $upload_dir);
                    if (is_wp_error($result)) {
                        return $result;
                    }
                    
                    $file_array[] = $result;
                }
                
                // Store result - if only one file, store as single object, otherwise as array
                if (!empty($file_array)) {
                    $uploaded_files[$field_name] = (count($file_array) === 1) ? $file_array[0] : $file_array;
                }
            } else {
                // Handle single file
                if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
                    // Keep the empty string for fields with no upload
                    continue;
                }

                // Validate file type and size with field-specific settings
                $validation = $this->validate_file_upload($file, $field_config);
                if (is_wp_error($validation)) {
                    return $validation;
                }

                // Process single file upload
                $result = $this->process_single_file_upload($file, $connect2form_dir, $upload_dir);
                if (is_wp_error($result)) {
                    return $result;
                }
                
                $uploaded_files[$field_name] = $result;
            }
        }

        return $uploaded_files;
    }
    
    /**
     * Process a single file upload
     */
    private function process_single_file_upload($file, $connect2form_dir, $upload_dir) {
        // Validate file structure
        if (!is_array($file) || empty($file['name']) || empty($file['tmp_name'])) {
            return new WP_Error('invalid_file', $this->get_translated_message('Invalid file data.'));
        }
        
        // Generate secure filename via WP API (avoid move_uploaded_file)
        $safe_base = sanitize_file_name(pathinfo($file['name'], PATHINFO_FILENAME));
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);

        $unique_cb = function ($dir, $name, $ext) use ($safe_base, $extension) {
            $ext = $ext ?: ( $extension ? '.' . $extension : '' );
            return $safe_base . '_' . uniqid('', true) . $ext;
        };

        $upload_filter = function ($dirs) use ($connect2form_dir, $upload_dir) {
            $dirs['path']   = $connect2form_dir;
            $dirs['url']    = trailingslashit($upload_dir['baseurl']) . 'connect2form';
            $dirs['subdir'] = '/connect2form';
            return $dirs;
        };

        // Prepare file array (must be a variable for wp_handle_sideload reference parameter)
        $file_array = array(
            'name'     => $file['name'],
            'type'     => $file['type'],
            'tmp_name' => $file['tmp_name'],
            'error'    => $file['error'],
            'size'     => $file['size'],
        );
        
        add_filter('upload_dir', $upload_filter);
        $handled = wp_handle_sideload($file_array, array(
            'test_form'               => false,
            'unique_filename_callback'=> $unique_cb,
        ));
        remove_filter('upload_dir', $upload_filter);

        if (isset($handled['error'])) {
            return new WP_Error('upload_failed', $this->get_translated_message('File upload failed.'));
        }

        return array(
            'name' => sanitize_file_name($file['name']),
            'path' => $handled['file'],
            'url'  => $handled['url'],
            'size' => (int) $file['size'],
            'type' => $handled['type'],
        );
    }

    /**
     * Validate file upload
     */
    private function validate_file_upload($file, $field_config = array()) {
        // Get field-specific max size or use default
        $max_size_value = !empty($field_config['max_size']) ? floatval($field_config['max_size']) : 5;
        $size_unit = !empty($field_config['size_unit']) ? $field_config['size_unit'] : 'MB';
        
        // Convert to bytes based on unit
        $max_size_bytes = $max_size_value * ($size_unit === 'KB' ? 1024 : 1024 * 1024);
        
        // Apply filter for backwards compatibility
        $max_size_bytes = apply_filters('connect2form_max_file_size', $max_size_bytes);
        
        // Check file size
        if ($file['size'] > $max_size_bytes) {
            return new WP_Error(
                'file_too_large',
                sprintf(
                    $this->get_translated_message('File size must be less than %s.'),
                    $max_size_value . ' ' . $size_unit
                )
            );
        }

        // Check file type - use field-specific allowed types if specified
        $default_types = array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'gif' => 'image/gif',
            'png' => 'image/png',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'txt' => 'text/plain'
        );

        // If field has specific allowed types, use them
        if (!empty($field_config['allowed_types'])) {
            $field_types = array_map('trim', explode(',', $field_config['allowed_types']));
            $allowed_types = array();
            
            foreach ($field_types as $ext) {
                $ext = strtolower(str_replace('.', '', $ext));
                // Map extensions to MIME types
                foreach ($default_types as $pattern => $mime) {
                    $exts = explode('|', $pattern);
                    if (in_array($ext, $exts)) {
                        $allowed_types[$pattern] = $mime;
                        break;
                    }
                }
            }
        } else {
            $allowed_types = $default_types;
        }

        $allowed_types = apply_filters('connect2form_allowed_file_types', $allowed_types);

        $file_type = wp_check_filetype($file['name'], $allowed_types);
        if (!$file_type['type']) {
            return new WP_Error(
                'invalid_file_type', 
                $this->get_translated_message('File type not allowed.')
            );
        }

        // Additional security checks
        if (function_exists('mime_content_type')) {
            $real_mime = mime_content_type($file['tmp_name']);
            if ($real_mime && !in_array($real_mime, $allowed_types)) {
                return new WP_Error('invalid_file_content', $this->get_translated_message('File content does not match extension.'));
            }
        }

        // Enhanced security checks
        $this->perform_additional_file_security_checks($file);

        return true;
    }
    
    /**
     * Perform additional file security checks
     */
    private function perform_additional_file_security_checks($file) {
        // Check for executable files
        $executable_extensions = array('php', 'phtml', 'php3', 'php4', 'php5', 'pl', 'py', 'jsp', 'asp', 'sh', 'cgi');
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $executable_extensions)) {
            wp_die('Executable files are not allowed.');
        }
        
        // Check for suspicious file names
        $suspicious_patterns = array(
            '/\.\./',  // Directory traversal
            '/[<>:"|?*]/',  // Invalid characters
            '/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])$/i'  // Windows reserved names
        );
        
        foreach ($suspicious_patterns as $pattern) {
            if (preg_match($pattern, $file['name'])) {
                wp_die('Invalid file name detected.');
            }
        }
        
        // Check file content for malicious patterns
        if (function_exists('file_get_contents')) {
            $file_content = file_get_contents($file['tmp_name'], false, null, 0, 1024); // Read first 1KB
            $malicious_patterns = array(
                '/<\?php/i',
                '/<script/i',
                '/javascript:/i',
                '/vbscript:/i',
                '/onload=/i',
                '/onerror=/i'
            );
            
            foreach ($malicious_patterns as $pattern) {
                if (preg_match($pattern, $file_content)) {
                    wp_die('Malicious content detected in file.');
                }
            }
        }
    }

    /**
     * Optimized submission insertion
     */
    private function insert_submission_optimized($form_id, $submission_data) {
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'connect2form_submissions';
        
        // Use prepared statement for better performance
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, INSERT operation doesn't need caching
        $result = $wpdb->query($wpdb->prepare(
            "INSERT INTO `" . esc_sql($submissions_table) . "` (form_id, data, created_at) VALUES (%d, %s, %s)",
            $form_id,
            wp_json_encode($submission_data),
            current_time('mysql')
        ));
        
        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Schedule email notifications asynchronously for better performance
     */
    private function schedule_email_notifications($form, $submission_data, $form_settings) {
        // Use the passed form_settings parameter instead of overriding it
        $form_settings = is_array($form_settings) ? $form_settings : array();
        
        // Check if we have email notifications to send
        $has_notifications = false;
        $has_auto_responder = false;
        
        if (!empty($form_settings['email_notifications']) && is_array($form_settings['email_notifications'])) {
            foreach ($form_settings['email_notifications'] as $notification) {
                if (!empty($notification['enabled']) && !empty($notification['to'])) {
                    $has_notifications = true;
                    break;
                }
            }
        } elseif (!empty($form_settings['notification_email'])) {
            $has_notifications = true;
        }
        
        // Check for auto-responder - look for any email field in submission data
        if (!empty($form_settings['auto_responder_enabled'])) {
            $email_field_value = $this->find_email_field_value($submission_data, $form);
            if (!empty($email_field_value)) {
                $has_auto_responder = true;
            }
        }
        
        // If no emails to send, return immediately
        if (!$has_notifications && !$has_auto_responder) {
            return;
        }
        
        // Schedule email processing asynchronously using WordPress cron
        wp_schedule_single_event(time() + 1, 'connect2form_process_emails', array(
            'form_id' => $form->id,
            'submission_data' => $submission_data,
            'form_settings' => $form_settings
        ));
    }

    /**
     * Format field value for email display
     */
    private function get_formatted_field_value_for_email($raw_value, $field) {
        if (empty($raw_value)) {
            return '(No value)';
        }
        
        $field_type = isset($field['type']) ? $field['type'] : 'text';
        
        switch ($field_type) {
            case 'file':
                // Handle file uploads properly
                if (is_array($raw_value)) {
                    // Check if it's a single file upload (has url, name keys)
                    if (isset($raw_value['url']) && isset($raw_value['name'])) {
                        $file_name = esc_html($raw_value['name']);
                        $file_url = esc_url($raw_value['url']);
                        $file_size = isset($raw_value['size']) ? ' (' . $this->format_file_size($raw_value['size']) . ')' : '';
                        return '<a href="' . $file_url . '" target="_blank" style="color: #667eea; text-decoration: none; font-weight: bold;">' . $file_name . '</a>' . $file_size;
                    }
                    
                    // Check if it's multiple file uploads (array of file objects)
                    if (isset($raw_value[0]) && is_array($raw_value[0]) && isset($raw_value[0]['url'])) {
                        $files = array();
                        foreach ($raw_value as $index => $file) {
                            if (isset($file['url']) && isset($file['name'])) {
                                $file_name = esc_html($file['name']);
                                $file_url = esc_url($file['url']);
                                $file_size = isset($file['size']) ? ' (' . $this->format_file_size($file['size']) . ')' : '';
                                $files[] = ($index + 1) . '. <a href="' . $file_url . '" target="_blank" style="color: #667eea; text-decoration: none; font-weight: bold;">' . $file_name . '</a>' . $file_size;
                            }
                        }
                        return !empty($files) ? implode('<br>', $files) : '(No files)';
                    }
                    
                    // If it's just an array but not the expected structure, show as text
                    return '(File data unavailable)';
                }
                
                // Handle string values that might be serialized data
                if (is_string($raw_value)) {
                    // Try to decode if it looks like JSON
                    if (strpos($raw_value, '{') === 0 || strpos($raw_value, '[') === 0) {
                        $decoded = json_decode($raw_value, true);
                        if (is_array($decoded)) {
                            return $this->get_formatted_field_value_for_email($decoded, $field);
                        }
                    }
                    
                    // Try to unserialize if it looks like serialized data
                    if (strpos($raw_value, 'a:') === 0 || strpos($raw_value, 'O:') === 0) {
                        $unserialized = @unserialize($raw_value);
                        if (is_array($unserialized)) {
                            return $this->get_formatted_field_value_for_email($unserialized, $field);
                        }
                    }
                    
                    // Legacy string format
                    return esc_html(basename($raw_value));
                }
                
                return '(No file)';
                
            case 'checkbox':
            case 'radio':
                if (is_array($raw_value)) {
                    return esc_html(implode(', ', $raw_value));
                }
                return esc_html($raw_value);
                
            case 'textarea':
                return nl2br(esc_html($raw_value));
                
            default:
                return esc_html($raw_value);
        }
    }
    
    /**
     * Format file size for display
     */
    private function format_file_size($bytes) {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }

    /**
     * Get form data with caching for better performance
     */
    private function get_form_cached($form_id) {
        $cache_key = 'connect2form_form_' . $form_id;
        $form = wp_cache_get($cache_key, 'connect2form');
        
        if (false === $form) {
            global $wpdb;
            $forms_table = $wpdb->prefix . 'connect2form_forms';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table, no WordPress equivalent
            $form = $wpdb->get_row($wpdb->prepare("SELECT * FROM `" . esc_sql($forms_table) . "` WHERE id = %d", $form_id));
            
            if ($form) {
                // Ensure settings and fields are properly decoded
                if (is_string($form->settings)) {
                    $decoded_settings = json_decode($form->settings, true);
                    $form->settings = (json_last_error() === JSON_ERROR_NONE && is_array($decoded_settings)) ? $decoded_settings : array();
                }
                if (is_string($form->fields)) {
                    $decoded_fields = json_decode($form->fields, true);
                    $form->fields = (json_last_error() === JSON_ERROR_NONE && is_array($decoded_fields)) ? $decoded_fields : array();
                }
                
                // Cache for 5 minutes
                wp_cache_set($cache_key, $form, 'connect2form', 300);
            }
        }
        
        return $form;
    }

    /**
     * Process scheduled email notifications
     */
    public function process_scheduled_emails($form_id, $submission_data, $form_settings) {
        // Get form data with caching
        $form = $this->get_form_cached($form_id);
        
        if (!$form) {
            return;
        }
        
        // Ensure submission data is properly decoded if it's a string
        if (is_string($submission_data)) {
            $submission_data = json_decode($submission_data, true);
        }
        
        // Ensure submission data is an array
        if (!is_array($submission_data)) {
            $submission_data = array();
        }
        
        // Decode form fields for email processing
        $form->fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
        
        // Process email notifications
        if (!empty($form_settings['email_notifications']) && is_array($form_settings['email_notifications'])) {
            foreach ($form_settings['email_notifications'] as $notification) {
                if (!empty($notification['enabled']) && !empty($notification['to'])) {
                    $this->send_email_notification($form, $submission_data, $notification);
                }
            }
        }
        // Fallback for old single notification system
        elseif (!empty($form_settings['notification_email'])) {
            $legacy_notification = array(
                'enabled' => true,
                'to' => $form_settings['notification_email'],
                'from' => isset($form_settings['from_email']) ? $form_settings['from_email'] : '',
                'subject' => isset($form_settings['notification_subject']) ? $form_settings['notification_subject'] : '',
                'message' => isset($form_settings['notification_message']) ? $form_settings['notification_message'] : '',
                'cc' => isset($form_settings['cc_email']) ? $form_settings['cc_email'] : '',
                'bcc' => isset($form_settings['bcc_email']) ? $form_settings['bcc_email'] : '',
                'reply_to' => isset($form_settings['reply_to_email']) ? $form_settings['reply_to_email'] : '',
                'attachments' => isset($form_settings['attach_files']) ? $form_settings['attach_files'] : false
            );
            $this->send_email_notification($form, $submission_data, $legacy_notification);
        }
        
        // Process auto-responder
        if (!empty($form_settings['auto_responder_enabled'])) {
            $email_field_value = $this->find_email_field_value($submission_data, $form);
            if (!empty($email_field_value)) {
                // Add the email field value to submission data for auto-responder
                $submission_data['email'] = $email_field_value;
                $this->send_auto_responder($form, $submission_data, $form_settings);
            }
        }
    }
    private function send_email_notification($form, $submission_data, $notification) {
        $to = sanitize_email($notification['to']);
        

        
        // Process subject with merge tags (will be populated after merge_tags array is built)
        $subject_template = !empty($notification['subject']) ? $notification['subject'] : sprintf(
            $this->get_translated_message('New submission from %s'),
            esc_html($form->form_title)
        );

        // Get form fields for proper labeling and merge tag processing
        $form_fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
        $field_labels = array();
        $merge_tags = array();

        // Create a mapping of field IDs to labels and prepare merge tags
        if (is_array($form_fields)) {
            foreach ($form_fields as $field) {
                if (!empty($field['id'])) {
                    // Simple field processing for performance
                    $field_label = !empty($field['label']) ? $field['label'] : ucfirst(str_replace('_', ' ', $field['id']));
                    $field_labels[$field['id']] = $field_label;
                    
                    // Simple field value with proper file handling
                    $raw_field_value = isset($submission_data[$field['id']]) ? $submission_data[$field['id']] : '';
                    
                    // Handle file uploads properly for merge tags
                    if ($field['type'] === 'file' && is_array($raw_field_value)) {
                        if (isset($raw_field_value['url']) && isset($raw_field_value['name'])) {
                            $field_value = '<a href="' . esc_url($raw_field_value['url']) . '" target="_blank">' . esc_html($raw_field_value['name']) . '</a>';
                    } else {
                            $field_value = '(File uploaded)';
                        }
                    } else {
                        $field_value = is_array($raw_field_value) ? esc_html(implode(', ', $raw_field_value)) : esc_html($raw_field_value);
                    }
                    
                    // Use readable field name as primary merge tag
                    $merge_tags['{' . $field_label . '}'] = $field_value;
                    
                    // Keep field ID for backward compatibility
                    $merge_tags['{' . $field['id'] . '}'] = $field_value;
                    
                    // Also try field name if it exists
                    if (!empty($field['name']) && $field['name'] !== $field['id']) {
                        $merge_tags['{' . $field['name'] . '}'] = $field_value;
                    }
                    
                    // Add field ID with 'field_' prefix for backward compatibility
                    if (strpos($field['id'], 'field_') === 0) {
                        $merge_tags['{' . $field['id'] . '}'] = $field_value;
                    } else {
                        $merge_tags['{field_' . $field['id'] . '}'] = $field_value;
                    }
                }
            }
        }
        
        // Add system merge tags
        $merge_tags['{site_name}'] = get_bloginfo('name');
        $merge_tags['{site_url}'] = home_url();
        $merge_tags['{submission_date}'] = current_time('F j, Y \a\t g:i a');
        $merge_tags['{ip_address}'] = $this->get_client_ip();
        $merge_tags['{form_title}'] = esc_html($form->form_title);
        $merge_tags['{admin_email}'] = get_option('admin_email');

        // Process subject with merge tags
        $subject = $subject_template;
        foreach ($merge_tags as $tag => $value) {
            $subject = str_replace($tag, $value, $subject);
        }

        // Build email content based on template preference
        // Priority: Custom message first (acts as admin template), then admin template, then default
        if (!empty($notification['message'])) {
            // Use custom message template and replace merge tags
            $message = $notification['message'];
            
            // Replace merge tags
            foreach ($merge_tags as $tag => $value) {
                $message = str_replace($tag, $value, $message);
            }
            
            // Final fallback: if there are still unreplaced field tags, try direct submission data replacement
            foreach ($submission_data as $key => $value) {
                if (strpos($key, 'field_') === 0) {
                    $field_tag = '{' . $key . '}';
                    if (strpos($message, $field_tag) !== false) {
                        $formatted_value = is_array($value) ? implode(', ', array_map('esc_html', $value)) : esc_html($value);
                        $message = str_replace($field_tag, $formatted_value, $message);
                    }
                }
            }
            
            // Determine if HTML based on email_format setting
            $email_format = isset($notification['email_format']) ? $notification['email_format'] : 'html';
            if ($email_format === 'plain') {
                $is_html = false;
            } else {
                // Default to HTML for 'html' format
                $is_html = true;
            }
        } else {
            // Use professional HTML template as default
            $is_html = true;
            $message = $this->generate_professional_email_template($form, $submission_data, $field_labels, $merge_tags);
        }

        // Send email
        $headers = array();
        
        // Set appropriate Content-Type
        if (isset($is_html) && $is_html) {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
        } else {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        }
        
        // Set From header
        if (!empty($notification['from'])) {
            $from_email = sanitize_email($notification['from']);
            $from_name = get_bloginfo('name'); // Use site name as default
            $headers[] = sprintf('From: %s <%s>', $from_name, $from_email);
        } else {
            // Use admin email as default from address
            $admin_email = get_option('admin_email');
            $headers[] = sprintf('From: %s <%s>', get_bloginfo('name'), $admin_email);
        }
        
        // Set BCC header (handle multiple emails)
        if (!empty($notification['bcc'])) {
            $bcc_emails = array_map('sanitize_email', array_filter(explode(',', $notification['bcc'])));
            if (!empty($bcc_emails)) {
                $headers[] = 'BCC: ' . implode(', ', $bcc_emails);
            }
        }
        
        // Set CC header (handle multiple emails)
        if (!empty($notification['cc'])) {
            $cc_emails = array_map('sanitize_email', array_filter(explode(',', $notification['cc'])));
            if (!empty($cc_emails)) {
                $headers[] = 'CC: ' . implode(', ', $cc_emails);
            }
        }
        
        // Set Reply-To header
        if (!empty($notification['reply_to'])) {
            $headers[] = 'Reply-To: ' . sanitize_email($notification['reply_to']);
        }

        // Add file attachments if enabled and files exist
        $attachments = array();
        if (!empty($notification['attachments']) && $notification['attachments']) {
            foreach ($submission_data as $key => $value) {
                // Handle single file upload
                if (is_array($value) && isset($value['path']) && !isset($value[0])) {
                    if (file_exists($value['path'])) {
                        $attachments[] = $value['path'];
                    }
                }
                // Handle multiple file uploads
                elseif (is_array($value) && isset($value[0]) && is_array($value[0])) {
                    foreach ($value as $file) {
                        if (isset($file['path']) && file_exists($file['path'])) {
                            $attachments[] = $file['path'];
                        }
                    }
                }
            }
        }

        $mail_sent = wp_mail($to, $subject, $message, $headers, $attachments);
    }



    /**
     * Check if field label is generic and should be replaced
     */
    private function is_generic_field_label($label) {
        $generic_patterns = array(
            'Text Field', 'Text Area', 'Email Address', 'Number', 'Date',
            'Phone Number', 'Dropdown', 'Radio Buttons', 'Checkboxes',
            'File Upload', 'Field', 'Input', 'Select', 'Option'
        );
        
        return in_array($label, $generic_patterns) || 
               preg_match('/^(Field|Input|Text)\s*\d*$/i', $label) ||
               strlen($label) < 2;
    }
    
    /**
     * Generate smart field label based on type and position
     */
    private function get_smart_field_label($field_type, $type_count, $position) {
        switch ($field_type) {
            case 'text':
                // Smart naming for text fields based on position
                if ($position === 0) return 'Full Name';
                if ($position === 1 && $type_count === 2) return 'Last Name';
                if ($position === 2 && $type_count === 3) return 'Company';
                if ($type_count === 1) return 'Name';
                return 'Text Field ' . $type_count;
                
            case 'email':
                return $type_count === 1 ? 'Email Address' : 'Email Address ' . $type_count;
                
            case 'textarea':
                return $type_count === 1 ? 'Message' : 'Message ' . $type_count;
                
            case 'phone':
                return $type_count === 1 ? 'Phone Number' : 'Phone Number ' . $type_count;
                
            case 'number':
                return $type_count === 1 ? 'Number' : 'Number ' . $type_count;
                
            case 'date':
                return $type_count === 1 ? 'Date' : 'Date ' . $type_count;
                
            case 'select':
                return $type_count === 1 ? 'Selection' : 'Selection ' . $type_count;
                
            case 'radio':
                return $type_count === 1 ? 'Choice' : 'Choice ' . $type_count;
                
            case 'checkbox':
                return $type_count === 1 ? 'Options' : 'Options ' . $type_count;
                
            case 'file':
                return $type_count === 1 ? 'File Upload' : 'File Upload ' . $type_count;
                
            case 'utm':
                return 'Campaign Tracking';
                
            case 'captcha':
                return 'Security Verification';
                
            default:
                return ucfirst($field_type) . ($type_count > 1 ? ' ' . $type_count : '');
        }
    }
    
    /**
     * Get formatted field value based on field type
     */
    private function get_formatted_field_value($field, $submission_data) {
        $field_id = $field['id'];
        $field_type = isset($field['type']) ? $field['type'] : 'text';
        
        // Try multiple ways to find the field value
        $raw_value = '';
        
        // First try with field ID
        if (isset($submission_data[$field_id])) {
            $raw_value = $submission_data[$field_id];
        }
        // Then try with field name if different
        elseif (!empty($field['name']) && isset($submission_data[$field['name']])) {
            $raw_value = $submission_data[$field['name']];
        }
        // Try with field label as last resort
        elseif (!empty($field['label']) && isset($submission_data[$field['label']])) {
            $raw_value = $submission_data[$field['label']];
        }
        
        // Handle empty values
        if (empty($raw_value) && $raw_value !== '0' && $raw_value !== 0) {
            return '(Not provided)';
        }
        
        // Format based on field type
        switch ($field_type) {
            case 'checkbox':
                if (is_array($raw_value)) {
                    return implode(', ', array_map('esc_html', $raw_value));
                }
                return esc_html($raw_value);
                
            case 'radio':
            case 'select':
                return esc_html($raw_value);
                
            case 'file':
                // Empty file field
                if (empty($raw_value)) {
                    return '(No file uploaded)';
                }
                
                // Single file upload (object with url, name, etc.)
                if (is_array($raw_value) && isset($raw_value['url']) && isset($raw_value['name'])) {
                    return esc_html($raw_value['name']) . "\n" . 'Download: ' . esc_url($raw_value['url']);
                }
                
                // Multiple file uploads (array of objects)
                if (is_array($raw_value) && isset($raw_value[0]) && is_array($raw_value[0])) {
                    $files = array();
                    foreach ($raw_value as $index => $file) {
                        if (isset($file['url']) && isset($file['name'])) {
                            $files[] = ($index + 1) . '. ' . esc_html($file['name']) . "\n   Download: " . esc_url($file['url']);
                        }
                    }
                    return !empty($files) ? implode("\n", $files) : '(No files)';
                }
                
                // Legacy string format (just in case)
                return is_string($raw_value) ? esc_html(basename($raw_value)) : '(No file)';
                
            case 'email':
                return sanitize_email($raw_value);
                
            case 'phone':
                return esc_html($raw_value);
                
            case 'number':
                return is_numeric($raw_value) ? esc_html($raw_value) : esc_html($raw_value);
                
            case 'date':
                if (strtotime($raw_value)) {
                    return gmdate('F j, Y', strtotime($raw_value));
                }
                return esc_html($raw_value);
                
            case 'textarea':
                return esc_html($raw_value); // Keep simple for emails
                
            case 'utm':
                if (is_array($raw_value)) {
                    $utm_parts = array();
                    foreach ($raw_value as $key => $value) {
                        if (!empty($value)) {
                            $utm_parts[] = ucfirst(str_replace('utm_', '', $key)) . ': ' . esc_html($value);
                        }
                    }
                    return !empty($utm_parts) ? implode(', ', $utm_parts) : '(No tracking data)';
                }
                return esc_html($raw_value);
                
            default:
                // Handle arrays for any other field types
                if (is_array($raw_value)) {
                    return implode(', ', array_map('esc_html', $raw_value));
                }
                return esc_html($raw_value);
        }
    }

    /**
     * Check if a field is conditionally hidden based on other field values
     */
    private function is_field_conditionally_hidden($field, $data, $all_fields) {
        // Check if field has conditional logic enabled
        if (empty($field['conditional_enabled']) || empty($field['conditional_dependent_field'])) {
            return false;
        }
        
        $dependent_field_id = $field['conditional_dependent_field'];
        $condition = $field['conditional_condition'] ?? 'is_not_empty';
        $expected_value = $field['conditional_value'] ?? '';
        
        // Find the dependent field
        $dependent_field = null;
        foreach ($all_fields as $f) {
            if ($f['id'] === $dependent_field_id || $f['name'] === $dependent_field_id) {
                $dependent_field = $f;
                break;
            }
        }
        
        if (!$dependent_field) {
            return false; // Dependent field not found, don't hide
        }
        
        // Get the dependent field value
        $dependent_field_name = !empty($dependent_field['id']) ? $dependent_field['id'] : (!empty($dependent_field['name']) ? $dependent_field['name'] : '');
        $dependent_value = isset($data[$dependent_field_name]) ? $data[$dependent_field_name] : '';
        
        // Handle different field types
        $dependent_value = $this->normalize_field_value($dependent_value, $dependent_field);
        
        // Check condition
        $should_hide = !$this->evaluate_conditional_condition($condition, $dependent_value, $expected_value);
        
        return $should_hide;
    }
    
    /**
     * Normalize field value based on field type
     */
    private function normalize_field_value($value, $field) {
        if ($field['type'] === 'checkbox') {
            // Checkbox can have multiple values (array)
            if (is_array($value)) {
                return $value;
            }
            return $value ? array($value) : array();
        } elseif ($field['type'] === 'radio' || $field['type'] === 'select') {
            // Radio and select have single values
            return $value;
        } else {
            // Text, email, textarea, etc.
            return $value;
        }
    }
    
    /**
     * Evaluate conditional condition
     */
    private function evaluate_conditional_condition($condition, $actual_value, $expected_value) {
        switch ($condition) {
            case 'is_not_empty':
                if (is_array($actual_value)) {
                    return !empty($actual_value);
                }
                return !empty($actual_value) && trim($actual_value) !== '';
                
            case 'is_empty':
                if (is_array($actual_value)) {
                    return empty($actual_value);
                }
                return empty($actual_value) || trim($actual_value) === '';
                
            case 'equals':
                if (is_array($actual_value)) {
                    return in_array($expected_value, $actual_value);
                }
                return $actual_value === $expected_value;
                
            case 'not_equals':
                if (is_array($actual_value)) {
                    return !in_array($expected_value, $actual_value);
                }
                return $actual_value !== $expected_value;
                
            case 'contains':
                if (is_array($actual_value)) {
                    foreach ($actual_value as $val) {
                        if (stripos($val, $expected_value) !== false) {
                            return true;
                        }
                    }
                    return false;
                }
                return stripos($actual_value, $expected_value) !== false;
                
            case 'not_contains':
                if (is_array($actual_value)) {
                    foreach ($actual_value as $val) {
                        if (stripos($val, $expected_value) !== false) {
                            return false;
                        }
                    }
                    return true;
                }
                return stripos($actual_value, $expected_value) === false;
                
            default:
                return false;
        }
    }

    /**
     * Find email field value from submission data
     */
    private function find_email_field_value($submission_data, $form) {
        // First, try the common 'email' field name
        if (!empty($submission_data['email']) && is_email($submission_data['email'])) {
            return $submission_data['email'];
        }
        
        // Look through form fields to find email type fields
        $form_fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
        
        if (is_array($form_fields)) {
            foreach ($form_fields as $field) {
                if ($field['type'] === 'email' && !empty($field['id'])) {
                    $field_id = $field['id'];
                    if (!empty($submission_data[$field_id]) && is_email($submission_data[$field_id])) {
                        return $submission_data[$field_id];
                    }
                }
            }
        }
        
        // Look through all submission data for any email-like values
        foreach ($submission_data as $key => $value) {
            if (is_string($value) && is_email($value)) {
                // Skip system fields
                if (!in_array($key, array('form_id', 'action', 'nonce', 'timestamp', 'website'))) {
                    return $value;
                }
            }
        }
        
        return '';
    }

    /**
     * Send auto-responder email
     */
    private function send_auto_responder($form, $submission_data, $form_settings) {
        if (empty($submission_data['email']) || !is_email($submission_data['email'])) {
            return;
        }

        $to = sanitize_email($submission_data['email']);
        $subject = !empty($form_settings['auto_responder_subject']) 
            ? sanitize_text_field($form_settings['auto_responder_subject'])
            : $this->get_translated_message('Thank you for your submission');

        $message = !empty($form_settings['auto_responder_message']) 
            ? $form_settings['auto_responder_message'] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Auto-responder message contains HTML templates that are sanitized on output
            : $this->get_translated_message('Thank you for contacting us. We will get back to you soon.');
        
        // Determine email format
        // Determine if HTML based on auto_responder_format setting
        $email_format = isset($form_settings['auto_responder_format']) ? $form_settings['auto_responder_format'] : 'html';
        if ($email_format === 'plain') {
            $is_html = false;
        } else {
            // Default to HTML for 'html' format
            $is_html = true;
        }

        // Create merge tags for auto-responder (similar to notification system)
        $form_fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
        $merge_tags = array();

        // Add form field merge tags
        if (is_array($form_fields)) {
            foreach ($form_fields as $field) {
                if (!empty($field['id'])) {
                    $field_value = $this->get_formatted_field_value($field, $submission_data);
                    
                    // Use readable field name as primary merge tag
                    $field_label = !empty($field['label']) ? $field['label'] : ucfirst(str_replace('_', ' ', $field['id']));
                    $merge_tags['{' . $field_label . '}'] = $field_value;
                    
                    // Keep field ID for backward compatibility
                    $merge_tags['{' . $field['id'] . '}'] = $field_value;
                    
                    // Also try field name if it exists
                    if (!empty($field['name']) && $field['name'] !== $field['id']) {
                        $merge_tags['{' . $field['name'] . '}'] = $field_value;
                    }
                }
            }
        }

        // Add system merge tags
        $merge_tags['{form_title}'] = esc_html($form->form_title);
        $merge_tags['{site_name}'] = get_bloginfo('name');
        $merge_tags['{site_url}'] = home_url();
        $merge_tags['{date}'] = current_time('F j, Y');
        $merge_tags['{submission_date}'] = current_time('F j, Y \a\t g:i a');

        // Replace merge tags in subject and message
        foreach ($merge_tags as $tag => $value) {
            $subject = str_replace($tag, $value, $subject);
            $message = str_replace($tag, $value, $message);
        }

        // Send email
        $headers = array();
        
        // Set appropriate Content-Type
        if ($is_html) {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
        } else {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        }
        
        // Set From header
        if (!empty($form_settings['from_email'])) {
            $from_email = sanitize_email($form_settings['from_email']);
            $from_name = !empty($form_settings['from_name']) 
                ? sanitize_text_field($form_settings['from_name']) 
                : get_bloginfo('name');
            $headers[] = sprintf('From: %s <%s>', $from_name, $from_email);
        }

        wp_mail($to, $subject, $message, $headers);
    }

    /**
     * Check rate limiting
     */
    private function check_rate_limit() {
        $ip = $this->get_client_ip();
        $transient_key = 'connect2form_rate_limit_' . md5($ip);
        
        $attempts = get_transient($transient_key);
        if ($attempts === false) {
            $attempts = 0;
        }

        // Increase limit for testing/development
        $max_attempts = apply_filters('connect2form_max_attempts_per_hour', 50); // Increased from 10 to 50
        
        // Allow admins to bypass rate limiting for testing
        if (current_user_can('manage_options')) {
            return true;
        }
        
        if ($attempts >= $max_attempts) {
            return false;
        }

        set_transient($transient_key, $attempts + 1, HOUR_IN_SECONDS);
        return true;
    }

    /**
     * Clear rate limit for current IP (admin only)
     */
    public function clear_rate_limit() {
        // Check if user is admin
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        check_ajax_referer('connect2form_clear_rate_limit', 'nonce');

        $ip = $this->get_client_ip();
        $transient_key = 'connect2form_rate_limit_' . md5($ip);
        
        delete_transient($transient_key);
        
        wp_send_json_success('Rate limit cleared for IP: ' . $ip);
    }



    /**
     * Get client IP address
     */
    private function get_client_ip() {
        $ip_keys = array(
            'HTTP_CF_CONNECTING_IP',     // Cloudflare
            'HTTP_CLIENT_IP',            // Proxy
            'HTTP_X_FORWARDED_FOR',      // Load balancer/proxy
            'HTTP_X_FORWARDED',          // Proxy
            'HTTP_X_CLUSTER_CLIENT_IP',  // Cluster
            'HTTP_FORWARDED_FOR',        // Proxy
            'HTTP_FORWARDED',            // Proxy
            'REMOTE_ADDR'                // Standard
        );

        foreach ($ip_keys as $key) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- $_SERVER values are unslashed and sanitized below; validated with filter_var
            if (isset($_SERVER[$key]) && !empty($_SERVER[$key])) {
                // Properly sanitize $_SERVER value
                $raw = sanitize_text_field(wp_unslash((string) $_SERVER[$key]));
                $ips = explode(',', $raw);
                $ip = trim($ips[0]);

                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return sanitize_text_field($ip);
                }
            }
        }

        // Sanitize $_SERVER value with proper validation
        $fallback = '127.0.0.1';
        if (isset($_SERVER['REMOTE_ADDR'])) {
            $remote_addr = sanitize_text_field(wp_unslash((string) $_SERVER['REMOTE_ADDR']));
            // Validate IP address before using
            if (filter_var($remote_addr, FILTER_VALIDATE_IP)) {
                $fallback = $remote_addr;
            }
        }
        return $fallback;
    }

    /**
     * Generate professional email template
     */
    private function generate_professional_email_template($form, $submission_data, $field_labels, $merge_tags) {
        $template = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>New Form Submission</title>
<style>
@media only screen and (max-width: 600px) {
  .email-container { width: 100% !important; margin: 10px !important; }
  .email-header { padding: 40px 25px !important; }
  .email-content { padding: 35px 25px !important; }
  .email-footer { padding: 35px 25px !important; }
  .field-grid { display: block !important; }
  .field-item { margin-bottom: 20px !important; }
  .submission-info { display: block !important; }
  .info-item { margin-bottom: 15px !important; }
}
</style>
</head>
<body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: Arial, sans-serif; line-height: 1.6;">
<div style="max-width: 600px; margin: 30px auto; background-color: #ffffff; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;" class="email-container">
<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 50px 40px; text-align: center; position: relative;" class="email-header">
<div style="position: relative; z-index: 1;">
<div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; margin: 0 auto 25px; display: block; text-align: center; border: 2px solid rgba(255,255,255,0.3);">
<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-top: 18px;">
<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
<polyline points="22,6 12,13 2,6"></polyline>
</svg>
</div>
<h1 style="color: #ffffff; margin: 0; font-size: 36px; font-weight: bold; letter-spacing: -0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.3); line-height: 1.2;">New Form Submission</h1>
<p style="color: rgba(255,255,255,0.9); margin: 20px 0 0 0; font-size: 18px; font-weight: normal;">You have received a new submission from your contact form</p>
</div>
</div>

<div style="padding: 40px 30px;" class="email-content">
<div style="margin-bottom: 30px; text-align: center;">
<h2 style="color: #2d3748; margin: 0; font-size: 24px; font-weight: bold;">Form Details</h2>
<div style="width: 50px; height: 3px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 10px auto 0; border-radius: 2px;"></div>
<p style="color: #718096; margin: 15px 0 0 0; font-size: 16px; font-weight: normal;">Here are the details from the form submission</p>
</div>';

        // Add form fields
        $form_fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
        
        if (is_array($form_fields)) {
            foreach ($form_fields as $field) {
                if (!empty($field['id']) && !in_array($field['type'], array('submit', 'html', 'captcha'))) {
                    $field_id = $field['id'];
                    $field_label = !empty($field['label']) ? $field['label'] : ucfirst(str_replace('_', ' ', $field_id));
                    
                    // Get field value with proper formatting for file uploads
                    $raw_value = isset($submission_data[$field_id]) ? $submission_data[$field_id] : '';
                    $field_value = $this->get_formatted_field_value_for_email($raw_value, $field);
                    
                       $template .= '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 16px; overflow: hidden;" class="field-item">
<div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 16px 20px; border-bottom: 1px solid #e2e8f0;">
<h3 style="color: #2d3748; margin: 0; font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">' . esc_html($field_label) . '</h3>
</div>
<div style="padding: 20px; background: #ffffff;">
<p style="color: #4a5568; margin: 0; font-size: 16px; line-height: 1.6; word-break: break-word;">' . $field_value . '</p>
</div>
</div>';
                }
            }
        }

        $template .= '</div>

<div style="background: #f8fafc; padding: 30px 20px; border-top: 1px solid #e2e8f0;" class="email-footer">
<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 15px;">
<h3 style="color: #2d3748; margin: 0 0 20px 0; font-size: 16px; font-weight: bold; text-align: center;">Submission Information</h3>
<div style="display: table; width: 100%; table-layout: fixed;">
<div style="display: table-cell; width: 33.33%; text-align: center; vertical-align: top; padding: 0 10px;">
<p style="color: #718096; margin: 0 0 5px 0; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">Website</p>
<p style="color: #2d3748; margin: 0; font-size: 14px; font-weight: bold;"><a href="' . esc_url($merge_tags['{site_url}']) . '" style="color: #667eea; text-decoration: none;">' . esc_html($merge_tags['{site_name}']) . '</a></p>
</div>
<div style="display: table-cell; width: 33.33%; text-align: center; vertical-align: top; padding: 0 10px;">
<p style="color: #718096; margin: 0 0 5px 0; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">Submitted</p>
<p style="color: #2d3748; margin: 0; font-size: 14px; font-weight: bold;">' . esc_html($merge_tags['{submission_date}']) . '</p>
</div>
<div style="display: table-cell; width: 33.33%; text-align: center; vertical-align: top; padding: 0 10px;">
<p style="color: #718096; margin: 0 0 5px 0; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">IP Address</p>
<p style="color: #2d3748; margin: 0; font-size: 14px; font-weight: bold; font-family: monospace; background: #f7fafc; padding: 6px 10px; border-radius: 4px; display: inline-block; border: 1px solid #e2e8f0;">' . esc_html($merge_tags['{ip_address}']) . '</p>
</div>
</div>
</div>
<div style="text-align: center; padding-top: 15px; border-top: 1px solid #e2e8f0;">
<p style="color: #a0aec0; margin: 0; font-size: 12px; font-weight: normal;">Powered by <strong style="color: #667eea;">Connect2Form</strong></p>
</div>
</div>
</div>
</body>
</html>';

        return $template;
    }

    /**
     * Get translated message
     */
    private function get_translated_message($message) {
        // Define translatable messages with their translations
        $messages = array(
            'form_not_found' => __('Form not found.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'invalid_nonce' => __('Security check failed.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'submission_failed' => __('Form submission failed.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'required_field_missing' => __('Required field is missing.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'invalid_email' => __('Invalid email address.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'file_upload_error' => __('File upload failed.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'submission_success' => __('Form submitted successfully.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
        );
        
        // Return translated message if it exists, otherwise return the original message
        return isset($messages[$message]) ? $messages[$message] : $message;
    }
    
    /**
     * Extract only form-specific data from $_POST instead of processing entire array
     */
    private function extract_form_data($form, $post_data) {
        $form_data = array();
        
        
        // Always include these required fields
        $required_fields = array('form_id', 'action', 'nonce', 'timestamp', 'website');
        foreach ($required_fields as $field) {
            if (isset($post_data[$field])) {
                $form_data[$field] = $post_data[$field];
            }
        }
        
        // Extract form fields based on form definition
        $form_fields = !empty($form->fields) ? 
            (is_string($form->fields) ? json_decode($form->fields, true) : $form->fields) : 
            array();
            
        // Ensure form_fields is an array
        if (!is_array($form_fields)) {
            $form_fields = array();
        }
            
        if (is_array($form_fields)) {
            foreach ($form_fields as $field) {
                // Skip non-input field types
                if (in_array($field['type'], array('html', 'hidden', 'submit', 'captcha', 'utm'))) {
                    continue;
                }
                
                // Use 'id' as the field name since that's what's used in the form rendering
                $field_name = !empty($field['id']) ? $field['id'] : (!empty($field['name']) ? $field['name'] : '');
                
                if ($field_name) {
                    // Check if data exists in POST
                    if (isset($post_data[$field_name])) {
                        $form_data[$field_name] = $post_data[$field_name];
                    } else {
                        // Field doesn't exist in POST - handle based on field type
                        switch ($field['type']) {
                            case 'checkbox':
                                // Checkboxes not checked return empty array
                                $form_data[$field_name] = array();
                                break;
                            
                            case 'file':
                                // File fields with no upload are handled separately in extract_form_files
                                // Don't add empty string here as it will be merged with file data later
                                break;
                            
                            default:
                                // All other fields (text, email, phone, textarea, radio, select, etc.) get empty string
                                $form_data[$field_name] = '';
                                break;
                        }
                    }
                }
            }
        }
        
        return $form_data;
    }
    
    /**
     * Extract only form-specific files from $_FILES instead of processing entire array
     */
    private function extract_form_files($form, $files_data) {
        $form_files = array();
        
        if (empty($files_data)) {
            return $form_files;
        }
        
        // Extract file fields based on form definition
        $form_fields = !empty($form->fields) ? 
            (is_string($form->fields) ? json_decode($form->fields, true) : $form->fields) : 
            array();
            
        if (is_array($form_fields)) {
            foreach ($form_fields as $field) {
                if (!empty($field['type']) && $field['type'] === 'file') {
                    $field_id = !empty($field['id']) ? $field['id'] : '';
                    
                    if (!$field_id) {
                        continue;
                    }
                    
                    // Check for the field ID - files might come as field_id or field_id[] (for multiple)
                    // But PHP $_FILES always uses just the base name without []
                    if (isset($files_data[$field_id])) {
                        // File field found in $_FILES
                        // Check if it's actually uploaded (not just an empty placeholder)
                        if (!empty($files_data[$field_id]['name'])) {
                            $form_files[$field_id] = $files_data[$field_id];
                        }
                    }
                }
            }
        }
        
        return $form_files;
    }
}