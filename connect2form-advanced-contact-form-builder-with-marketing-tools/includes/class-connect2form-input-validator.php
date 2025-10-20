<?php
/**
 * Connect2Form Input Validator
 *
 * Comprehensive input validation and sanitization for security
 *
 * @package Connect2Form
 * @since 2.0.0
 */

if (!defined('WPINC')) {
    die;
}

class Connect2Form_Input_Validator {
    
    /**
     * Validate and sanitize form ID
     */
    public static function validate_form_id($form_id) {
        $form_id = absint($form_id);
        if ($form_id <= 0) {
            return new WP_Error('invalid_form_id', __('Invalid form ID provided.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        return $form_id;
    }
    
    /**
     * Validate and sanitize form title
     */
    public static function validate_form_title($title) {
        $title = sanitize_text_field($title);
        if (empty($title)) {
            return new WP_Error('empty_title', __('Form title cannot be empty.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        if (strlen($title) > 255) {
            return new WP_Error('title_too_long', __('Form title is too long.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        return $title;
    }
    
    /**
     * Validate and sanitize form status
     */
    public static function validate_form_status($status) {
        $allowed_statuses = array('active', 'inactive', 'draft');
        $status = sanitize_text_field($status);
        
        if (!in_array($status, $allowed_statuses)) {
            return new WP_Error('invalid_status', __('Invalid form status.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        return $status;
    }
    
    /**
     * Validate and sanitize form fields JSON
     */
    public static function validate_form_fields($fields_json) {
        if (empty($fields_json)) {
            return array();
        }
        
        // If it's already an array, validate it
        if (is_array($fields_json)) {
            return self::validate_fields_array($fields_json);
        }
        
        // If it's a string, decode and validate
        if (is_string($fields_json)) {
            $decoded = json_decode($fields_json, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return new WP_Error('invalid_json', __('Invalid form fields JSON.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
            }
            return self::validate_fields_array($decoded);
        }
        
        return new WP_Error('invalid_fields', __('Invalid form fields format.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
    }
    
    /**
     * Validate fields array
     */
    private static function validate_fields_array($fields) {
        if (!is_array($fields)) {
            return new WP_Error('invalid_fields_array', __('Form fields must be an array.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        
        $validated_fields = array();
        foreach ($fields as $field) {
            $validated_field = self::validate_single_field($field);
            if (is_wp_error($validated_field)) {
                return $validated_field;
            }
            $validated_fields[] = $validated_field;
        }
        
        return $validated_fields;
    }
    
    /**
     * Validate single field
     */
    private static function validate_single_field($field) {
        if (!is_array($field)) {
            return new WP_Error('invalid_field', __('Each field must be an array.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        
        $validated_field = array();
        
        // Validate field type
        $allowed_types = array('text', 'email', 'url', 'tel', 'number', 'date', 'time', 'textarea', 'select', 'radio', 'checkbox', 'file', 'hidden', 'captcha', 'recaptcha', 'consent', 'utm');
        $field_type = sanitize_text_field($field['type'] ?? '');
        if (!in_array($field_type, $allowed_types)) {
            return new WP_Error('invalid_field_type', __('Invalid field type.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        $validated_field['type'] = $field_type;
        
        // Validate field ID/name
        $field_id = sanitize_key($field['id'] ?? '');
        if (empty($field_id)) {
            return new WP_Error('empty_field_id', __('Field ID cannot be empty.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        $validated_field['id'] = $field_id;
        
        // Validate field label
        $field_label = sanitize_text_field($field['label'] ?? '');
        if (empty($field_label)) {
            return new WP_Error('empty_field_label', __('Field label cannot be empty.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        $validated_field['label'] = $field_label;
        
        // Validate optional fields
        if (isset($field['placeholder'])) {
            $validated_field['placeholder'] = sanitize_text_field($field['placeholder']);
        }
        
        if (isset($field['description'])) {
            $validated_field['description'] = sanitize_textarea_field($field['description']);
        }
        
        if (isset($field['required'])) {
            $validated_field['required'] = (bool) $field['required'];
        }
        
        if (isset($field['default_value'])) {
            $validated_field['default_value'] = sanitize_text_field($field['default_value']);
        }
        
        if (isset($field['css_class'])) {
            $validated_field['css_class'] = sanitize_html_class($field['css_class']);
        }
        
        // Validate field-specific options
        if (isset($field['options']) && is_array($field['options'])) {
            $validated_options = array();
            foreach ($field['options'] as $option) {
                if (is_array($option) && isset($option['value']) && isset($option['label'])) {
                    $validated_options[] = array(
                        'value' => sanitize_text_field($option['value']),
                        'label' => sanitize_text_field($option['label'])
                    );
                }
            }
            $validated_field['options'] = $validated_options;
        }
        
        // Validate conditional logic
        if (isset($field['conditional_dependent_field'])) {
            $validated_field['conditional_dependent_field'] = sanitize_key($field['conditional_dependent_field']);
        }
        
        if (isset($field['conditional_condition'])) {
            $allowed_conditions = array('equals', 'not_equals', 'contains', 'not_contains', 'is_empty', 'is_not_empty');
            $condition = sanitize_text_field($field['conditional_condition']);
            if (in_array($condition, $allowed_conditions)) {
                $validated_field['conditional_condition'] = $condition;
            }
        }
        
        if (isset($field['conditional_value'])) {
            $validated_field['conditional_value'] = sanitize_text_field($field['conditional_value']);
        }
        
        return $validated_field;
    }
    
    /**
     * Validate and sanitize form settings JSON
     */
    public static function validate_form_settings($settings_json) {
        if (empty($settings_json)) {
            return array();
        }
        
        // If it's already an array, validate it
        if (is_array($settings_json)) {
            return self::validate_settings_array($settings_json);
        }
        
        // If it's a string, decode and validate
        if (is_string($settings_json)) {
            $decoded = json_decode($settings_json, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return new WP_Error('invalid_settings_json', __('Invalid form settings JSON.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
            }
            return self::validate_settings_array($decoded);
        }
        
        return new WP_Error('invalid_settings', __('Invalid form settings format.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
    }
    
    /**
     * Validate settings array
     */
    private static function validate_settings_array($settings) {
        if (!is_array($settings)) {
            return new WP_Error('invalid_settings_array', __('Form settings must be an array.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        
        $validated_settings = array();
        
        // Validate common settings
        $allowed_settings = array(
            'auto_responder_enabled',
            'auto_responder_subject',
            'auto_responder_message',
            'error_message',
            'submit_text',
            'required_message',
            'thank_you_message',
            'redirect_url',
            'redirect_new_tab',
            'redirect_type',
            'enable_ajax',
            'scroll_to_error',
            'enable_honeypot',
            'honeypot_action',
            'recaptcha_type',
            'site_key',
            'secret_key'
        );
        
        foreach ($settings as $key => $value) {
            if (in_array($key, $allowed_settings)) {
                switch ($key) {
                    case 'auto_responder_enabled':
                    case 'redirect_new_tab':
                    case 'enable_ajax':
                    case 'scroll_to_error':
                    case 'enable_honeypot':
                        $validated_settings[$key] = (bool) $value;
                        break;
                    case 'auto_responder_subject':
                    case 'submit_text':
                    case 'required_message':
                    case 'site_key':
                    case 'secret_key':
                        $validated_settings[$key] = sanitize_text_field($value);
                        break;
                    case 'auto_responder_message':
                    case 'error_message':
                    case 'thank_you_message':
                        $validated_settings[$key] = sanitize_textarea_field($value);
                        break;
                    case 'redirect_url':
                        $validated_settings[$key] = esc_url_raw($value);
                        break;
                    case 'redirect_type':
                        $allowed_types = array('page', 'url', 'message');
                        if (in_array($value, $allowed_types)) {
                            $validated_settings[$key] = $value;
                        }
                        break;
                    case 'honeypot_action':
                        $allowed_actions = array('mark_spam', 'discard');
                        if (in_array($value, $allowed_actions)) {
                            $validated_settings[$key] = $value;
                        }
                        break;
                    case 'recaptcha_type':
                        $allowed_types = array('v2_checkbox', 'v2_invisible', 'v3');
                        if (in_array($value, $allowed_types)) {
                            $validated_settings[$key] = $value;
                        }
                        break;
                    default:
                        $validated_settings[$key] = sanitize_text_field($value);
                }
            }
        }
        
        return $validated_settings;
    }
    
    /**
     * Validate email address
     */
    public static function validate_email($email) {
        $email = sanitize_email($email);
        if (!is_email($email)) {
            return new WP_Error('invalid_email', __('Please enter a valid email address.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        return $email;
    }
    
    /**
     * Validate URL
     */
    public static function validate_url($url) {
        $url = esc_url_raw($url);
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return new WP_Error('invalid_url', __('Please enter a valid URL.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        return $url;
    }
    
    /**
     * Validate phone number
     */
    public static function validate_phone($phone) {
        $phone = sanitize_text_field($phone);
        // Basic phone validation - can be enhanced
        if (!preg_match('/^[\+]?[0-9\s\-\(\)]{7,20}$/', $phone)) {
            return new WP_Error('invalid_phone', __('Please enter a valid phone number.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        return $phone;
    }
    
    /**
     * Validate file upload
     */
    public static function validate_file_upload($file, $allowed_types = array(), $max_size = 5242880) {
        if (!is_array($file) || !isset($file['name'], $file['tmp_name'], $file['size'])) {
            return new WP_Error('invalid_file', __('Invalid file data.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        
        // Check file size
        if ($file['size'] > $max_size) {
            return new WP_Error('file_too_large', __('File size exceeds maximum allowed size.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        
        // Check file type
        $file_type = wp_check_filetype($file['name'], $allowed_types);
        if (!$file_type['type']) {
            return new WP_Error('invalid_file_type', __('File type not allowed.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }
        
        // Additional MIME type validation
        if (function_exists('mime_content_type')) {
            $real_mime = mime_content_type($file['tmp_name']);
            if ($real_mime && !in_array($real_mime, $allowed_types)) {
                return new WP_Error('invalid_file_content', __('File content does not match extension.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
            }
        }
        
        return true;
    }
    
    /**
     * Sanitize text input
     */
    public static function sanitize_text($text) {
        return sanitize_text_field($text);
    }
    
    /**
     * Sanitize textarea input
     */
    public static function sanitize_textarea($text) {
        return sanitize_textarea_field($text);
    }
    
    /**
     * Sanitize HTML input
     */
    public static function sanitize_html($html) {
        return wp_kses_post($html);
    }
    
    /**
     * Sanitize integer input
     */
    public static function sanitize_int($int) {
        return absint($int);
    }
    
    /**
     * Sanitize float input
     */
    public static function sanitize_float($float) {
        return floatval($float);
    }
    
    /**
     * Sanitize boolean input
     */
    public static function sanitize_bool($bool) {
        return (bool) $bool;
    }
}