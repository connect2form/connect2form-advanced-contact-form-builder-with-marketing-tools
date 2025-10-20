<?php
/**
 * Connect2Form Security Manager
 *
 * Handles security validation, sanitization, and WordPress standards compliance
 *
 * @package Connect2Form
 * @since 2.0.0
 */

if (!defined('WPINC')) {
    die;
}

class Connect2Form_Security {
    
    /**
     * Initialize security hooks and filters
     */
    public function __construct() {
        // Add security headers
        add_action('wp_headers', array($this, 'add_security_headers'));
        
        // Sanitize all admin inputs
        add_filter('connect2form_sanitize_input', array($this, 'sanitize_input'), 10, 2);
        
        // Validate nonces for all AJAX requests
        add_action('wp_ajax_connect2form_validate_nonce', array($this, 'validate_nonce'));
        
        // Rate limiting for form submissions
        add_filter('connect2form_rate_limit_check', array($this, 'enhanced_rate_limiting'), 10, 2);
        
        // File upload security
        add_filter('connect2form_allowed_file_types', array($this, 'restrict_file_types'));
        add_filter('connect2form_max_file_size', array($this, 'enforce_file_size_limits'));
    }
    
    /**
     * Add comprehensive security headers
     */
    public function add_security_headers($headers) {
        // Add headers on all plugin pages (admin and frontend)
        if ($this->is_plugin_page() || $this->is_form_page()) {
            $headers['X-Content-Type-Options'] = 'nosniff';
            $headers['X-Frame-Options'] = 'SAMEORIGIN';
            $headers['X-XSS-Protection'] = '1; mode=block';
            $headers['Referrer-Policy'] = 'strict-origin-when-cross-origin';
            $headers['Content-Security-Policy'] = $this->get_csp_header();
            $headers['Permissions-Policy'] = 'geolocation=(), microphone=(), camera=()';
        }
        
        return $headers;
    }
    
    /**
     * Check if current page is a form page
     */
    private function is_form_page() {
        if (is_admin()) {
            return false;
        }
        
        global $post;
        if (!$post) {
            return false;
        }
        
        // Check if page contains Connect2Form shortcode
        return has_shortcode($post->post_content, 'connect2form');
    }
    
    /**
     * Get Content Security Policy header
     */
    private function get_csp_header() {
        $csp_directives = array(
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.google.com https://www.gstatic.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data: https:",
            "connect-src 'self'",
            "frame-src 'self' https://www.google.com",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'"
        );
        
        return implode('; ', $csp_directives);
    }
    
    /**
     * Check if current page is plugin related
     */
    private function is_plugin_page() {
        if (!is_admin()) {
            return false;
        }
        
        $screen = get_current_screen();
        if (!$screen) {
            return false;
        }
        
        return strpos($screen->id, 'connect2form-advanced-contact-form-builder-with-marketing-tools') !== false;
    }
    
    /**
     * Enhanced input sanitization with validation
     */
    public function sanitize_input($value, $type = 'text') {
        if (is_array($value)) {
            return array_map(function($item) use ($type) {
                return $this->sanitize_input($item, $type);
            }, $value);
        }
        
        // Additional security checks
        $value = $this->remove_malicious_content($value);
        
        switch ($type) {
            case 'email':
                return sanitize_email($value);
            case 'url':
                return esc_url_raw($value);
            case 'html':
                return wp_kses_post($value);
            case 'textarea':
                return sanitize_textarea_field($value);
            case 'key':
                return sanitize_key($value);
            case 'filename':
                return sanitize_file_name($value);
            case 'int':
                return intval($value);
            case 'float':
                return floatval($value);
            case 'bool':
                return (bool) $value;
            case 'json':
                // Validate JSON structure
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return wp_json_encode($decoded);
                }
                return '';
            default:
                return sanitize_text_field($value);
        }
    }
    
    /**
     * Remove malicious content from input
     */
    private function remove_malicious_content($value) {
        // Remove potential XSS vectors
        $malicious_patterns = array(
            '/<script[^>]*>.*?<\/script>/is',
            '/<iframe[^>]*>.*?<\/iframe>/is',
            '/<object[^>]*>.*?<\/object>/is',
            '/<embed[^>]*>.*?<\/embed>/is',
            '/javascript:/i',
            '/vbscript:/i',
            '/onload=/i',
            '/onerror=/i',
            '/onclick=/i',
            '/onmouseover=/i'
        );
        
        foreach ($malicious_patterns as $pattern) {
            $value = preg_replace($pattern, '', $value);
        }
        
        return $value;
    }
    
    /**
     * Validate and sanitize AJAX request with enhanced security
     */
    public static function validate_ajax_request( string $nonce_action, string $capability = 'manage_options' ): void {
        // Must be an AJAX context
        if ( ! wp_doing_ajax() ) {
            wp_send_json_error(
                array( 'message' => esc_html__('This endpoint can only be called via AJAX.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') ),
                400
            );
        }
    
        // Enhanced nonce check
        if ( false === check_ajax_referer( $nonce_action, 'nonce', false ) ) {
            wp_send_json_error(
                array( 'message' => esc_html__('Security verification failed. Please refresh and try again.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') ),
                403
            );
        }
    
        // Capability check with granular permissions
        if ( ! current_user_can( $capability ) ) {
            wp_send_json_error(
                array( 'message' => esc_html__('You are not allowed to perform this action.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') ),
                403
            );
        }
        
        // Additional security checks
        self::perform_additional_security_checks();
    }
    
    /**
     * Perform additional security checks
     */
	private static function perform_additional_security_checks() {
		// Check for suspicious user agents
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
        $suspicious_agents = array(
            'bot', 'crawler', 'spider', 'scraper', 'wget', 'curl'
        );
        
        foreach ($suspicious_agents as $agent) {
            if (stripos($user_agent, $agent) !== false) {
                wp_send_json_error(
                    array( 'message' => esc_html__('Automated requests are not allowed.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') ),
                    403
                );
            }
        }
        
        // Check for rate limiting
        $ip = self::get_client_ip();
        $rate_key = 'connect2form_ajax_rate_' . md5($ip);
        $attempts = get_transient($rate_key) ?: 0;
        
        if ($attempts > 100) { // Max 100 AJAX requests per hour
            wp_send_json_error(
                array( 'message' => esc_html__('Too many requests. Please try again later.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') ),
                429
            );
        }
        
        set_transient($rate_key, $attempts + 1, HOUR_IN_SECONDS);
    }
    
    /**
     * Get client IP with enhanced security
     */
    private static function get_client_ip() {
        $ip_keys = array('HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR');
        
		foreach ($ip_keys as $key) {
			if (array_key_exists($key, $_SERVER) === true) {
				$ip = sanitize_text_field( wp_unslash( $_SERVER[$key] ) );
                if (strpos($ip, ',') !== false) {
                    $ip = explode(',', $ip)[0];
                }
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
    }
    
    /**
     * Validate nonce with enhanced security
     */
    public function validate_nonce() {
        $nonce = sanitize_text_field(wp_unslash($_POST['nonce'] ?? ''));
        $action = sanitize_text_field(wp_unslash($_POST['action'] ?? ''));
        
        if (!wp_verify_nonce($nonce, $action)) {
            wp_send_json_error(array(
                'message' => __('Security verification failed. Please refresh the page and try again.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'code' => 'invalid_nonce'
            ));
        }
        
        wp_send_json_success();
    }
    
    /**
     * Enhanced rate limiting
     */
    public function enhanced_rate_limiting($is_limited, $form_id) {
        $ip = $this->get_client_ip();
        $transient_key = 'connect2form_rate_limit_' . md5($ip . $form_id);
        
        $attempts = get_transient($transient_key) ?: 0;
        $max_attempts = apply_filters('connect2form_max_attempts_per_hour', 10, $form_id);
        
        if ($attempts >= $max_attempts) {
            return true;
        }
        
        set_transient($transient_key, $attempts + 1, HOUR_IN_SECONDS);
        return false;
    }
    
    /**
     * Restrict allowed file types
     */
    public function restrict_file_types($allowed_types) {
        // Only allow safe file types
        return array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'gif' => 'image/gif',
            'png' => 'image/png',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'txt' => 'text/plain'
        );
    }
    
    /**
     * Enforce file size limits
     */
    public function enforce_file_size_limits($max_size) {
        // Default to 5MB, but allow filtering
        $default_max = 5 * 1024 * 1024; // 5MB
        return apply_filters('connect2form_absolute_max_file_size', min($max_size, $default_max));
    }
    
    /**
     * Validate capability with context
     */
    public static function check_capability($capability = 'manage_options', $context = '') {
        if (!current_user_can($capability)) {
            $message = sprintf(
                /* translators: 1: Action context (e.g., "edit forms"), 2: Required capability name */
                __('You do not have permission to %1$s. Required capability: %2$s', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                $context,
                $capability
            );
            
            if (wp_doing_ajax()) {
                wp_send_json_error(esc_html($message));
            } else {
                wp_die(esc_html($message));
            }
        }
    }
    
}

// Initialize security manager
new Connect2Form_Security();