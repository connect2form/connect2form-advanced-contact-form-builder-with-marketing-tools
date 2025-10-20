<?php
/**
 * Connect2Form Form Renderer Class
 *
 * Handles frontend form rendering and shortcode functionality
 *
 * @package Connect2Form
 * @since 1.0.0
 */

if (!defined('WPINC')) {
    die;
}

class Connect2Form_Form_Renderer {
    
    private static $instance = null;
    
    public function __construct() {
        // Always schedule hook registration - WordPress will handle duplicates
        add_action('init', array('Connect2Form_Form_Renderer', 'register_hooks'), 10);
        
    }
    
    public static function register_hooks() {
        // Get instance for method calls
        $instance = self::get_instance();
        
        // Register both shortcode variations for compatibility
        // WordPress automatically prevents duplicate shortcode registrations
        add_shortcode('connect2form', array($instance, 'render_form'));
        add_shortcode('connect2form-advanced-contact-form-builder-with-marketing-tools', array($instance, 'render_form'));
        
        // Register scripts early on wp_enqueue_scripts
        add_action('wp_enqueue_scripts', array($instance, 'register_scripts'), 5);
        
    }
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function register_scripts() {
        $appearance_settings = get_option( 'connect2form_appearance_settings', array() );
        $disable_assets_non_form_pages = isset( $appearance_settings['disable_assets_non_form_pages'] ) && $appearance_settings['disable_assets_non_form_pages'];
        
        // Register scripts early (but don't enqueue them yet)
        $script_url = plugin_dir_url(dirname(__FILE__)) . 'assets/js/frontend.js';
        
        wp_register_script(
            'connect2form-frontend',
            $script_url,
            array('jquery'),
            CONNECT2FORM_VERSION,
            true
        );
        
        // Register datepicker
        wp_register_script(
            'connect2form-datepicker',
            plugin_dir_url(dirname(__FILE__)) . 'assets/js/datepicker.min.js',
            array('jquery'),
            CONNECT2FORM_VERSION,
            true
        );
        
        // Register styles
        wp_register_style(
            'connect2form-frontend',
            plugin_dir_url(dirname(__FILE__)) . 'assets/css/frontend.css',
            array(),
            CONNECT2FORM_VERSION,
            'all'
        );
        
        wp_register_style(
            'connect2form-frontend-ui',
            plugin_dir_url(dirname(__FILE__)) . 'assets/css/frontend-ui-improvements.css',
            array('connect2form-frontend'),
            CONNECT2FORM_VERSION,
            'all'
        );
        
        wp_register_style(
            'connect2form-datepicker',
            plugin_dir_url(dirname(__FILE__)) . 'assets/css/jquery-ui.min.css',
            array(),
            CONNECT2FORM_VERSION,
            'all'
        );
        
        // If "Disable Assets on Non-Form Pages" is OFF, enqueue scripts on all pages
        if ( ! $disable_assets_non_form_pages ) {
            wp_enqueue_style('connect2form-frontend');
            wp_enqueue_style('connect2form-frontend-ui');
            wp_enqueue_style('connect2form-datepicker');
            wp_enqueue_script('connect2form-datepicker');
            wp_enqueue_script('connect2form-frontend');
        }
    }

    public function enqueue_scripts($form_id = null) {
        $appearance_settings = get_option( 'connect2form_appearance_settings', array() );
        $disable_assets_non_form_pages = isset( $appearance_settings['disable_assets_non_form_pages'] ) && $appearance_settings['disable_assets_non_form_pages'];
        
        // If "Disable Assets on Non-Form Pages" is ENABLED, only enqueue when forms are rendered
        // If it's DISABLED, scripts are already enqueued in register_scripts()
        if ( $disable_assets_non_form_pages ) {
            // Enqueue styles
            wp_enqueue_style('connect2form-frontend');
            wp_enqueue_style('connect2form-frontend-ui');
            wp_enqueue_style('connect2form-datepicker');
            
            // Enqueue scripts
            wp_enqueue_script('connect2form-datepicker');
            wp_enqueue_script('connect2form-frontend');
        }
        
        // Debug: Add a comment to verify script is being processed
        add_action('wp_footer', function() use ($disable_assets_non_form_pages) {
            echo '<!-- Connect2Form: frontend.js should be loaded -->' . "\n";
            echo '<!-- Connect2Form: Script registered: ' . (wp_script_is('connect2form-frontend', 'registered') ? 'YES' : 'NO') . ' -->' . "\n";
            echo '<!-- Connect2Form: Script enqueued: ' . (wp_script_is('connect2form-frontend', 'enqueued') ? 'YES' : 'NO') . ' -->' . "\n";
            echo '<!-- Connect2Form: Disable Assets Setting: ' . ($disable_assets_non_form_pages ? 'ENABLED' : 'DISABLED') . ' -->' . "\n";
            
            // Debug performance settings
            $performance_settings = get_option( 'connect2form_performance_settings', array() );
            echo '<!-- Connect2Form: Performance Settings -->' . "\n";
            echo '<!-- Connect2Form: Caching: ' . (isset($performance_settings['enable_caching']) && $performance_settings['enable_caching'] ? 'ENABLED' : 'DISABLED') . ' -->' . "\n";
            echo '<!-- Connect2Form: Lazy Load: ' . (isset($performance_settings['lazy_load_assets']) && $performance_settings['lazy_load_assets'] ? 'ENABLED' : 'DISABLED') . ' -->' . "\n";
            echo '<!-- Connect2Form: Minify CSS/JS: ' . (isset($performance_settings['minify_css_js']) && $performance_settings['minify_css_js'] ? 'ENABLED' : 'DISABLED') . ' -->' . "\n";
            echo '<!-- Connect2Form: Database Optimization: ' . (isset($performance_settings['database_optimization']) && $performance_settings['database_optimization'] ? 'ENABLED' : 'DISABLED') . ' -->' . "\n";
            echo '<!-- Connect2Form: Debug Mode: ' . (isset($performance_settings['enable_debug_mode']) && $performance_settings['enable_debug_mode'] ? 'ENABLED' : 'DISABLED') . ' -->' . "\n";
            
            // Debug appearance settings
            $appearance_settings = get_option( 'connect2form_appearance_settings', array() );
            echo '<!-- Connect2Form: Appearance Settings -->' . "\n";
            echo '<!-- Connect2Form: Form Styling: ' . (isset($appearance_settings['form_styling']) ? esc_html($appearance_settings['form_styling']) : 'default') . ' -->' . "\n";
            echo '<!-- Connect2Form: Button Styling: ' . (isset($appearance_settings['button_styling']) ? esc_html($appearance_settings['button_styling']) : 'default') . ' -->' . "\n";
            echo '<!-- Connect2Form: Error Styling: ' . (isset($appearance_settings['error_styling']) ? esc_html($appearance_settings['error_styling']) : 'default') . ' -->' . "\n";
            echo '<!-- Connect2Form: Success Styling: ' . (isset($appearance_settings['success_styling']) ? esc_html($appearance_settings['success_styling']) : 'default') . ' -->' . "\n";
            echo '<!-- Connect2Form: Custom CSS: ' . (isset($appearance_settings['custom_css']) && !empty($appearance_settings['custom_css']) ? 'PRESENT' : 'EMPTY') . ' -->' . "\n";
        }, 1);

        // Only localize script if we have a form ID (to avoid duplicate localization)
        if ($form_id) {
            $this->add_custom_script_localization($form_id);
        }
    }

    public function render_form($atts, $content = null, $tag = 'connect2form') {
        // Extract form ID from shortcode attributes
        $form_id = isset($atts['id']) ? absint($atts['id']) : 0;
        
        // Debug: Add comment to verify render_form is called
        add_action('wp_footer', function() use ($form_id) {
            echo '<!-- Connect2Form: render_form called with ID: ' . esc_html($form_id) . ' -->' . "\n";
        }, 1);
        
        if (!$form_id) {
            return '<p>' . __('Form ID is required.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</p>';
        }

        // Filter form ID before processing
        $form_id = apply_filters('connect2form_form_id', $form_id);

        // Enqueue scripts with form ID
        $this->enqueue_scripts($form_id);

        // Use service class instead of direct database call
        $form = null;
        if (class_exists('\Connect2Form\Integrations\Core\Services\ServiceManager')) {
            $service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
            $form = $service_manager->forms()->get_active_form($form_id);
            
            if (!$form) {
                // Try to get form without status check for preview
                $form = $service_manager->forms()->get_form($form_id);
            }
        } else {
            // Fallback to direct database call if service not available
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- fallback active form query for rendering; service layer preferred but this is a fallback
            $form = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}connect2form_forms WHERE id = %d AND status = 'active'",
                $form_id
            ));

            if (!$form) {
                // Try to get form without status check for preview
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- fallback form query for preview; service layer preferred but this is a fallback
                $form = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}connect2form_forms WHERE id = %d",
                    $form_id
                ));
            }
            
            if ($form) {
                // Decode JSON for direct database calls - only if they are strings
                $form->fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
                $form->settings = is_string($form->settings) ? json_decode($form->settings, true) : (is_array($form->settings) ? $form->settings : array());
            }
        }

        if (!$form) {
            // Add debug information for administrators
            $debug_info = '';
            if (current_user_can('manage_options')) {
                $debug_info = sprintf(
                    ' (Form ID: %d, Service Manager: %s)', 
                    $form_id,
                    class_exists('\Connect2Form\Integrations\Core\Services\ServiceManager') ? 'Available' : 'Not Available'
                );
            }
            return '<div class="connect2form-error"><p>' . __('Form not found.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . $debug_info . '</p></div>';
        }

        // Filter form object
        $form = apply_filters('connect2form_form_object', $form, $form_id);

        $form_fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
        $form_settings = is_string($form->settings) ? json_decode($form->settings, true) : (is_array($form->settings) ? $form->settings : array());
        
        // Ensure form settings have proper defaults
        $form_settings = array_merge(array(
            'enable_ajax' => true,
            'scroll_to_error' => true,
            'enable_honeypot' => true,
            'redirect_type' => 'message',
            'redirect_url' => '',
            'redirect_new_tab' => false,
            'success_message' => 'Thank you! Your form has been submitted successfully.',
            'error_message' => 'Please fix the errors below and try again.',
            'submit_text' => 'Submit',
            'required_field_message' => 'This field is required.'
        ), $form_settings);

        // Sort fields by order property to ensure correct display order
        if (!empty($form_fields) && is_array($form_fields)) {
            usort($form_fields, function($a, $b) {
                $order_a = isset($a['order']) ? intval($a['order']) : 999999;
                $order_b = isset($b['order']) ? intval($b['order']) : 999999;
                return $order_a - $order_b;
            });
        }

        // Filter form fields and settings
        $form_fields = apply_filters('connect2form_form_fields', $form_fields, $form);
        $form_settings = apply_filters('connect2form_form_settings', $form_settings, $form);
        

        // Action hook before form rendering
        do_action('connect2form_before_form_render', $form, $form_fields, $form_settings);

        // Start building form HTML
        $form_html = '<div class="connect2form-form-wrapper">';
        
        // Check if any fields have multi-column layout
        $has_multi_column = false;
        if (!empty($form_fields) && is_array($form_fields)) {
            foreach ($form_fields as $field) {
                if (!empty($field['layout']) && ($field['layout'] === 'two-column' || $field['layout'] === 'three-column')) {
                    $has_multi_column = true;
                    break;
                }
            }
        }
        
        // Filter form wrapper classes
        $wrapper_classes = apply_filters('connect2form_form_wrapper_classes', 'connect2form-form-wrapper', $form);
        if ($has_multi_column) {
            $wrapper_classes .= ' multi-column';
        }
        $form_html = '<div class="' . esc_attr($wrapper_classes) . '">';

        // Add form title if enabled
        if (!empty($form_settings['show_form_title'])) {
            $form_title = apply_filters('connect2form_form_title', $form->form_title, $form);
            $form_html .= '<h3 class="connect2form-form-title">' . esc_html($form_title) . '</h3>';
        }

        // Add form description if exists
        if (!empty($form_settings['form_description'])) {
            $form_description = apply_filters('connect2form_form_description', $form_settings['form_description'], $form);
            $form_html .= '<div class="connect2form-form-description">' . wp_kses_post($form_description) . '</div>';
        }

        // Determine form action based on AJAX setting
        $enable_ajax = isset($form_settings['enable_ajax']) ? $form_settings['enable_ajax'] : true;
        $form_action = $enable_ajax ? admin_url('admin-ajax.php') : '';
        
        // Filter form attributes
        $form_attributes = apply_filters('connect2form_form_attributes', array(
            'method' => 'post',
            'action' => $form_action ? esc_url($form_action) : '',
            'class' => 'connect2form-form',
            'enctype' => 'multipart/form-data',
            'novalidate' => 'novalidate'
        ), $form);

        $form_html .= '<form';
        foreach ($form_attributes as $attr => $value) {
            $form_html .= ' ' . esc_attr($attr) . '="' . esc_attr($value) . '"';
        }
        $form_html .= '>';

        $form_html .= '<input type="hidden" name="form_id" value="' . esc_attr($form->id) . '">';
        $form_html .= '<input type="hidden" name="action" value="connect2form_submit">';
        $form_html .= '<input type="hidden" name="nonce" value="' . esc_attr(wp_create_nonce('connect2form_submit')) . '">';
        
        // Add honeypot protection based on global settings
        $global_honeypot_settings = get_option('connect2form_antispam_settings', array());
        $enable_honeypot = isset($global_honeypot_settings['enable_honeypot']) ? (bool)$global_honeypot_settings['enable_honeypot'] : false;
        if ($enable_honeypot) {
            $form_html .= '<div class="connect2form-honeypot">';
            $form_html .= '<input type="text" name="website" value="" tabindex="-1" autocomplete="off">';
            $form_html .= '</div>';
        }
        
        // Add GDPR consent field if enabled
        $form_html = Connect2Form_Data_Management::add_gdpr_consent_field($form_html, $form);
        
        // Add timestamp for additional protection
        $form_html .= '<input type="hidden" name="timestamp" value="' . esc_attr(time()) . '">';

        // Add hidden field for reCAPTCHA response if captcha field exists
        $has_captcha = false;
        if (!empty($form_fields) && is_array($form_fields)) {
            foreach ($form_fields as $field) {
                if ($field['type'] === 'captcha') {
                    $has_captcha = true;
                    break;
                }
            }
        }
        
        if ($has_captcha) {
            $form_html .= '<input type="hidden" name="g-recaptcha-response" value="">';
        }

        // Action hook before form fields
        do_action('connect2form_before_form_fields', $form, $form_fields);

        if (!empty($form_fields) && is_array($form_fields)) {
            foreach ($form_fields as $field) {
                // Filter individual field before rendering
                $field = apply_filters('connect2form_field_before_render', $field, $form);
                
                // Skip certain field types in preview mode
                if (isset($_GET['preview']) && current_user_can('manage_options') && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['preview'])), 'connect2form_preview')) {
                    
                }

                $field_html = $this->render_field($field, $form);
                
                // Filter field HTML after rendering
                $field_html = apply_filters('connect2form_field_after_render', $field_html, $field, $form);
                
                $form_html .= $field_html;
            }
        } else {
            // Add debug information for administrators
            $debug_fields = '';
            if (current_user_can('manage_options')) {
                $debug_fields = sprintf(
                    ' (Fields: %s, Count: %d)', 
                    is_array($form_fields) ? 'Array' : gettype($form_fields),
                    is_array($form_fields) ? count($form_fields) : 0
                );
            }
            $form_html .= '<p>' . __('No form fields found.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . $debug_fields . '</p>';
        }

        // Action hook after form fields
        do_action('connect2form_after_form_fields', $form, $form_fields);

        // Add submit button
        $submit_text = !empty($form_settings['submit_text']) ? $form_settings['submit_text'] : __('Submit', 'connect2form-advanced-contact-form-builder-with-marketing-tools');
        $submit_text = apply_filters('connect2form_submit_button_text', $submit_text, $form);
        
        $submit_classes = apply_filters('connect2form_submit_button_classes', 'connect2form-submit', $form);
        
        $form_html .= '<div class="connect2form-submit-wrapper">';
        $form_html .= '<button type="submit" class="' . esc_attr($submit_classes) . '">' . esc_html($submit_text) . '</button>';
        $form_html .= '</div>';

        // Add message container
        $form_html .= '<div class="connect2form-message"></div>';

        $form_html .= '</form>';
        $form_html .= '</div>';

        // Filter final form HTML
        $form_html = apply_filters('connect2form_form_html', $form_html, $form, $form_fields, $form_settings);

        // Action hook after form rendering
        do_action('connect2form_after_form_render', $form_html, $form, $form_fields, $form_settings);

        return $form_html;
    }

    private function render_field($field, $form = null) {
        // Handle both old and new field property names
        $field_id = $field['id'] ?? '';
        $field_type = $field['type'] ?? '';
        $field_label = $field['label'] ?? '';
        $field_required = !empty($field['required']); // Store original required status
        $required = $field_required ? 'required' : '';
        $placeholder = !empty($field['placeholder']) ? $field['placeholder'] : '';

        // Remove required attribute for captcha fields (but keep the original status for container class)
        if ($field_type === 'captcha') {
            $required = '';
        }

        // Filter field data before rendering
        $field = apply_filters('connect2form_field_data', $field, $field_type);
        
        // Filter field attributes
        $field_attributes = apply_filters('connect2form_field_attributes', array(
            'id' => $field_id,
            'name' => $field_id,
            'class' => 'connect2form-field-input',
            'required' => $required
        ), $field, $form);
        

        // Get global reCAPTCHA settings
        if ($field_type === 'captcha') {
            $recaptcha_settings = get_option('connect2form_recaptcha_settings', array());
            $site_key = isset($recaptcha_settings['site_key']) ? $recaptcha_settings['site_key'] : '';
            
            // Filter reCAPTCHA settings
            $recaptcha_settings = apply_filters('connect2form_recaptcha_settings', $recaptcha_settings, $field);
            $site_key = apply_filters('connect2form_recaptcha_site_key', $site_key, $field);
        }

        // Action hook before field rendering
        do_action('connect2form_before_field_render', $field, $field_type);

        // Get field size
        $field_size = !empty($field['size']) ? $field['size'] : 'medium';
        
        // Handle layout - convert form builder format to CSS format
        $field_layout = !empty($field['layout']) ? $field['layout'] : 'single';
        $field_layout = str_replace('_', '-', $field_layout); // Convert underscores to hyphens
        // Add 's' suffix for columns: two-column â†’ two-columns, three-column â†’ three-columns
        if ($field_layout === 'two-column' || $field_layout === 'three-column') {
            $field_layout = $field_layout . 's';
        }
        
        ob_start();
        
        // Use fieldset for radio and checkbox, div for others
        $wrapper_tag = (in_array($field_type, array('radio', 'checkbox'))) ? 'fieldset' : 'div';
        ?>
        <<?php echo esc_attr($wrapper_tag); ?> class="connect2form-field connect2form-field-<?php echo esc_attr($field_type); ?> field-size-<?php echo esc_attr($field_size); ?> layout-<?php echo esc_attr($field_layout); ?> <?php if (!empty($field['css_class'])): echo esc_attr($field['css_class']); endif; ?><?php if ($field_required): ?> required<?php endif; ?>" 
             data-layout="<?php echo esc_attr($field_layout); ?>"
             <?php if (!empty($field['conditional_enabled']) && !empty($field['conditional_dependent_field'])): ?>
                 data-conditional="true"
                 data-conditional-field="<?php echo esc_attr($field['conditional_dependent_field']); ?>"
                 data-conditional-condition="<?php echo esc_attr($field['conditional_condition']); ?>"
                 <?php if (!empty($field['conditional_value'])): ?>data-conditional-value="<?php echo esc_attr($field['conditional_value']); ?>"<?php endif; ?>
             <?php endif; ?>>
            <?php if ($field_type !== 'hidden' && $field_type !== 'html' && $field_type !== 'submit' && $field_type !== 'captcha' && $field_type !== 'utm' && $field_type !== 'radio' && $field_type !== 'checkbox' && empty($field['hide_label'])): ?>
                <label for="<?php echo esc_attr($field_id); ?>">
                    <div class="connect2form-label-content">
                        <?php echo esc_html($field_label); ?>
                        <?php if ($field_required): ?>
                            <span class="required">*</span>
                        <?php endif; ?>
                    </div>
                </label>
            <?php endif; ?>

            <?php
            // Filter field content before rendering
            $field_content = apply_filters('connect2form_field_content_before', '', $field, $field_type);
            if (!empty($field_content)) {
                echo wp_kses_post($field_content);
            }

            switch ($field_type) {
                case 'text':
                case 'email':
                case 'number':
                case 'phone':
                    $input_type = $field_type;
                    $input_type = apply_filters('connect2form_input_type', $input_type, $field);
                    ?>
                    <input type="<?php echo esc_attr($input_type); ?>" 
                           id="<?php echo esc_attr($field_id); ?>"
                           name="<?php echo esc_attr($field_id); ?>"
                           class="connect2form-field-input field-size-<?php echo esc_attr($field_size); ?>"
                           value="<?php echo esc_attr($field['default_value'] ?? ''); ?>"
                           placeholder="<?php echo esc_attr($placeholder); ?>"
                           <?php if ($required): ?>required<?php endif; ?>
                           <?php if (!empty($field['maxlength'])): ?>maxlength="<?php echo esc_attr($field['maxlength']); ?>"<?php endif; ?>
                           <?php if ($field_type === 'phone'): ?>pattern="[0-9\+\-\(\)\s]+" title="Please enter a valid phone number (e.g., +1-555-123-4567)"<?php endif; ?>
                           >
                    <?php
                    break;

                case 'date':
                    $input_type = 'text'; // Use text input for DD-MM-YYYY format
                    $input_type = apply_filters('connect2form_input_type', $input_type, $field);
                    $date_placeholder = !empty($placeholder) ? $placeholder : 'DD-MM-YYYY';
                    ?>
                    <input type="<?php echo esc_attr($input_type); ?>" 
                           id="<?php echo esc_attr($field_id); ?>"
                           name="<?php echo esc_attr($field_id); ?>"
                           value="<?php echo esc_attr($field['default_value'] ?? ''); ?>"
                           placeholder="<?php echo esc_attr($date_placeholder); ?>"
                           class="connect2form-datepicker"
                           data-format="dd-mm-yyyy"
                           <?php if ($required): ?>required<?php endif; ?>
                           <?php if (!empty($field['maxlength'])): ?>maxlength="<?php echo esc_attr($field['maxlength']); ?>"<?php endif; ?>
                           pattern="\d{2}-\d{2}-\d{4}" 
                           title="Please enter date in DD-MM-YYYY format"
                           >
                    <?php
                    break;

                case 'textarea':
                    ?>
                    <textarea id="<?php echo esc_attr($field_id); ?>"
                              name="<?php echo esc_attr($field_id); ?>"
                              class="connect2form-field-input field-size-<?php echo esc_attr($field_size); ?> <?php if (!empty($field['css_class'])): echo esc_attr($field['css_class']); endif; ?>"
                              placeholder="<?php echo esc_attr($placeholder); ?>"
                              <?php if ($required): ?>required<?php endif; ?>
                              <?php if (!empty($field['maxlength'])): ?>maxlength="<?php echo esc_attr($field['maxlength']); ?>"<?php endif; ?>
                              rows="4"><?php echo esc_textarea($field['default_value'] ?? ''); ?></textarea>
                    <?php
                    break;

                case 'select':
                    ?>
                    <select id="<?php echo esc_attr($field_id); ?>"
                            name="<?php echo esc_attr($field_id); ?>"
                            class="connect2form-field-input field-size-<?php echo esc_attr($field_size); ?> <?php if (!empty($field['css_class'])): echo esc_attr($field['css_class']); endif; ?>"
                            <?php if ($required): ?>required<?php endif; ?>>
                        <option value=""><?php echo esc_html($placeholder ?: __('Select an option', 'connect2form-advanced-contact-form-builder-with-marketing-tools')); ?></option>
                        <?php
                        if (!empty($field['options'])) {
                            foreach ($field['options'] as $option) {
                                $option_value = is_array($option) ? ($option['value'] ?? '') : $option;
                                $option_label = is_array($option) ? ($option['label'] ?? $option_value) : $option;
                                $selected = ($field['default_value'] ?? '') === $option_value ? 'selected' : '';
                                ?>
                                <option value="<?php echo esc_attr($option_value); ?>" <?php if ($selected): ?>selected<?php endif; ?>>
                                    <?php echo esc_html($option_label); ?>
                                </option>
                                <?php
                            }
                        }
                        ?>
                    </select>
                    <?php
                    break;

                case 'radio':
                    if (!empty($field['options'])) {
                        ?>
                        <?php if (empty($field['hide_label'])): ?>
                        <legend class="connect2form-fieldset-legend">
                            <div class="connect2form-label-content">
                                <?php echo esc_html($field_label); ?>
                                <?php if ($field_required): ?><span class="required">*</span><?php endif; ?>
                            </div>
                        </legend>
                        <?php endif; ?>
                        <div class="connect2form-radio-options">
                        <?php
                        foreach ($field['options'] as $option) {
                            $option_value = is_array($option) ? ($option['value'] ?? '') : $option;
                            $option_label = is_array($option) ? ($option['label'] ?? $option_value) : $option;
                            $checked = ($field['default_value'] ?? '') === $option_value ? 'checked' : '';
                            ?>
                            <label class="connect2form-radio-label">
                                <input type="radio" 
                                       name="<?php echo esc_attr($field_id); ?>"
                                       value="<?php echo esc_attr($option_value); ?>"
                                       <?php if ($checked): ?>checked<?php endif; ?>
                                       <?php if ($required): ?>required<?php endif; ?>>
                                <span><?php echo esc_html($option_label); ?></span>
                            </label>
                            <?php
                        }
                        ?>
                        </div>
                        <?php
                    } else {
                        // Show label even if no options are set
                        ?>
                        <?php if (empty($field['hide_label'])): ?>
                        <legend class="connect2form-fieldset-legend">
                            <div class="connect2form-label-content">
                                <?php echo esc_html($field_label); ?>
                                <?php if ($field_required): ?><span class="required">*</span><?php endif; ?>
                            </div>
                        </legend>
                        <?php endif; ?>
                        <div class="connect2form-radio-options">
                            <p class="no-options-message"><?php esc_html_e('No options available', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></p>
                        </div>
                        <?php
                    }
                    break;

                case 'checkbox':
                    if (!empty($field['options'])) {
                        ?>
                        <?php if (empty($field['hide_label'])): ?>
                        <legend class="connect2form-fieldset-legend">
                            <div class="connect2form-label-content">
                                <?php echo esc_html($field_label); ?>
                                <?php if ($field_required): ?><span class="required">*</span><?php endif; ?>
                            </div>
                        </legend>
                        <?php endif; ?>
                        <div class="connect2form-checkbox-options">
                        <?php
                        foreach ($field['options'] as $option) {
                            $option_value = is_array($option) ? ($option['value'] ?? '') : $option;
                            $option_label = is_array($option) ? ($option['label'] ?? $option_value) : $option;
                            $checked = in_array($option_value, (array)($field['default_value'] ?? array())) ? 'checked' : '';
                            ?>
                            <label class="connect2form-checkbox-label">
                                <input type="checkbox" 
                                       name="<?php echo esc_attr($field_id); ?>[]"
                                       value="<?php echo esc_attr($option_value); ?>"
                                       <?php if ($checked): ?>checked<?php endif; ?>
                                       <?php if ($required): ?>required<?php endif; ?>>
                                <span><?php echo esc_html($option_label); ?></span>
                            </label>
                            <?php
                        }
                        ?>
                        </div>
                        <?php
                    } else {
                        // Show label even if no options are set
                        ?>
                        <?php if (empty($field['hide_label'])): ?>
                        <legend class="connect2form-fieldset-legend">
                            <div class="connect2form-label-content">
                                <?php echo esc_html($field_label); ?>
                                <?php if ($field_required): ?><span class="required">*</span><?php endif; ?>
                            </div>
                        </legend>
                        <?php endif; ?>
                        <div class="connect2form-checkbox-options">
                            <p class="no-options-message"><?php esc_html_e('No options available', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></p>
                        </div>
                        <?php
                    }
                    break;

                case 'file':
                    $max_files = !empty($field['max_files']) ? intval($field['max_files']) : 1;
                    $max_size = !empty($field['max_size']) ? floatval($field['max_size']) : 5;
                    $size_unit = !empty($field['size_unit']) ? $field['size_unit'] : 'MB';
                    ?>
                    <input type="file" 
                           id="<?php echo esc_attr($field_id); ?>"
                           name="<?php echo esc_attr($field_id); ?><?php echo ($max_files > 1) ? '[]' : ''; ?>"
                           <?php if ($required): ?>required<?php endif; ?>
                           <?php if (!empty($field['allowed_types'])): ?>accept="<?php echo esc_attr($field['allowed_types']); ?>"<?php endif; ?>
                           <?php if ($max_files > 1): ?>multiple<?php endif; ?>
                           <?php if (!empty($field['css_class'])): ?>class="<?php echo esc_attr($field['css_class']); ?>"<?php endif; ?>
                           data-max-size="<?php echo esc_attr($max_size); ?>"
                           data-size-unit="<?php echo esc_attr($size_unit); ?>"
                           data-max-files="<?php echo esc_attr($max_files); ?>"
                           <?php if (!empty($field['allowed_types'])): ?>data-allowed-types="<?php echo esc_attr($field['allowed_types']); ?>"<?php endif; ?>>
                    
                    <?php if (!empty($field['max_size']) || !empty($field['allowed_types']) || $max_files > 1): ?>
                        <small class="c2f-file-info">
                            <?php 
                            $info_parts = array();
                            if ($max_files > 1) {
                                $info_parts[] = 'Max files: ' . esc_html($max_files);
                            }
                            if (!empty($field['max_size'])) {
                                $unit = !empty($field['size_unit']) ? $field['size_unit'] : 'MB';
                                $info_parts[] = 'Max size: ' . esc_html($field['max_size']) . ' ' . esc_html($unit);
                            }
                            if (!empty($field['allowed_types'])) {
                                $info_parts[] = 'Allowed: ' . esc_html($field['allowed_types']);
                            }
                            echo esc_html(implode(' - ', $info_parts));
                            ?>
                        </small>
                    <?php endif; ?>
                    <?php
                    break;

                case 'utm':
                    // UTM fields are hidden by default and capture URL parameters
                    $utm_params = array();
                    if (!empty($field['utm_source'])) $utm_params[] = 'utm_source';
                    if (!empty($field['utm_medium'])) $utm_params[] = 'utm_medium';
                    if (!empty($field['utm_campaign'])) $utm_params[] = 'utm_campaign';
                    if (!empty($field['utm_term'])) $utm_params[] = 'utm_term';
                    if (!empty($field['utm_content'])) $utm_params[] = 'utm_content';
                    
                    foreach ($utm_params as $param) {
                        // UTM parameters are read-only tracking parameters that don't require nonce verification
                        // These are standard marketing analytics parameters (utm_source, utm_medium, etc.)
                        // passed in URLs for campaign tracking - they pose no security risk
                        $param_value = '';
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- UTM parameters are read-only tracking data
                        if (isset($_GET[$param])) {
                            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- UTM parameters are read-only tracking data
                            $raw_value = sanitize_text_field(wp_unslash($_GET[$param]));
                            // Additional validation for UTM parameters
                            if (is_string($raw_value) && strlen($raw_value) <= 255) {
                                $param_value = $raw_value;
                            }
                        }
                        ?>
                        <input type="hidden" 
                               id="<?php echo esc_attr($field_id . '_' . $param); ?>"
                               name="<?php echo esc_attr($field_id . '[' . $param . ']'); ?>"
                               value="<?php echo esc_attr($param_value); ?>"
                               data-utm-param="<?php echo esc_attr($param); ?>">
                        <?php
                    }
                    break;

                case 'captcha':
                    if (!empty($site_key)) {
                        // Get reCAPTCHA type from global settings
                        $recaptcha_settings = get_option('connect2form_recaptcha_settings', array());
                        $recaptcha_type = isset($recaptcha_settings['recaptcha_type']) ? $recaptcha_settings['recaptcha_type'] : 'v2_checkbox';
                        
                        if ($recaptcha_type === 'v3') {
                            // reCAPTCHA v3 - invisible
                            ?>
                            <div class="g-recaptcha" 
                                 data-sitekey="<?php echo esc_attr($site_key); ?>"
                                 data-size="invisible">
                            </div>
                            <?php
                            // Enqueue reCAPTCHA v3 script properly
                            // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- reCAPTCHA API version is managed by Google
                            wp_enqueue_script('google-recaptcha-v3', 'https://www.google.com/recaptcha/api.js?render=' . esc_attr($site_key), array(), null, true);
                        } elseif ($recaptcha_type === 'v2_invisible') {
                            // reCAPTCHA v2 - invisible
                            ?>
                            <div class="g-recaptcha" 
                                 data-sitekey="<?php echo esc_attr($site_key); ?>"
                                 data-size="invisible">
                            </div>
                            <?php
                            // Enqueue reCAPTCHA v2 script properly
                            // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- reCAPTCHA API version is managed by Google
                            wp_enqueue_script('google-recaptcha-v2', 'https://www.google.com/recaptcha/api.js', array(), null, true);
                        } else {
                            // reCAPTCHA v2 - checkbox (default)
                            ?>
                            <div class="g-recaptcha" 
                                 data-sitekey="<?php echo esc_attr($site_key); ?>"
                                 data-theme="<?php echo esc_attr($field['captcha_theme'] ?? 'light'); ?>"
                                 data-size="<?php echo esc_attr($field['captcha_size'] ?? 'normal'); ?>">
                            </div>
                            <?php
                            // Enqueue reCAPTCHA v2 script properly
                            // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- reCAPTCHA API version is managed by Google
                            wp_enqueue_script('google-recaptcha-v2', 'https://www.google.com/recaptcha/api.js', array(), null, true);
                        }
                    } else {
                        echo '<p>' . esc_html__('reCAPTCHA not configured. Please configure reCAPTCHA settings.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</p>';
                    }
                    break;

                case 'hidden':
                    ?>
                    <input type="hidden" 
                           id="<?php echo esc_attr($field_id); ?>"
                           name="<?php echo esc_attr($field_id); ?>"
                           value="<?php echo esc_attr($field['default_value'] ?? ''); ?>">
                    <?php
                    break;

                case 'html':
                    echo wp_kses_post($field['default_value'] ?? '');
                    break;

                case 'image_choice':
                    if (!empty($field['options'])) {
                        $image_size = !empty($field['image_size']) ? $field['image_size'] : 'medium';
                        $layout = !empty($field['layout']) ? $field['layout'] : 'vertical';
                        $layout_class = $layout === 'horizontal' ? 'connect2form-image-choice-horizontal' : 'connect2form-image-choice-vertical';
                        ?>
                        <div class="connect2form-image-choice <?php echo esc_attr($layout_class); ?>">
                            <?php
                            foreach ($field['options'] as $option) {
                                $option_value = is_array($option) ? ($option['value'] ?? '') : $option;
                                $option_label = is_array($option) ? ($option['label'] ?? $option_value) : $option;
                                $option_image = is_array($option) ? ($option['image'] ?? '') : '';
                                $checked = ($field['default_value'] ?? '') === $option_value ? 'checked' : '';
                                
                                // Get image URL with size
                                $image_url = '';
                                if (!empty($option_image)) {
                                    if (is_numeric($option_image)) {
                                        // WordPress attachment ID
                                        $image_url = wp_get_attachment_image_url($option_image, $image_size);
                                    } else {
                                        // Direct URL
                                        $image_url = $option_image;
                                    }
                                }
                                ?>
                                <label class="connect2form-image-choice-item">
                                    <input type="radio" 
                                           name="<?php echo esc_attr($field_id); ?>"
                                           value="<?php echo esc_attr($option_value); ?>"
                                           <?php if ($checked): ?>checked<?php endif; ?>
                                           <?php if ($required): ?>required<?php endif; ?>>
                                    <div class="image-choice-content">
                                        <?php if (!empty($image_url)): ?>
                                            <img src="<?php echo esc_url($image_url); ?>" 
                                                 alt="<?php echo esc_attr($option_label); ?>"
                                                 class="image-choice-image">
                                        <?php endif; ?>
                                        <span class="image-choice-label"><?php echo esc_html($option_label); ?></span>
                                    </div>
                                </label>
                                <?php
                            }
                            ?>
                        </div>
                        <?php
                    }
                    break;

                case 'consent':
                    $consent_text = $field['consent_text'] ?? 'I agree to the terms and conditions';
                    
                    // Process consent links
                    if (!empty($field['consent_links']) && is_array($field['consent_links'])) {
                        foreach ($field['consent_links'] as $link) {
                            if (!empty($link['text']) && !empty($link['url'])) {
                                $target = !empty($link['target']) ? $link['target'] : '_self';
                                $link_html = '<a href="' . esc_url($link['url']) . '" target="' . esc_attr($target) . '">' . esc_html($link['text']) . '</a>';
                                $consent_text = str_replace($link['text'], $link_html, $consent_text);
                            }
                        }
                    }
                    ?>
                    <div class="connect2form-consent-field<?php if (!empty($field['hide_label'])): ?> hide-label<?php endif; ?>">
                        <label class="connect2form-consent-label">
                            <input type="checkbox" 
                                   id="<?php echo esc_attr($field_id); ?>"
                                   name="<?php echo esc_attr($field_id); ?>" 
                                   value="1"
                                   <?php if ($required): ?>required<?php endif; ?>
                                   <?php if (!empty($field['css_class'])): ?>class="<?php echo esc_attr($field['css_class']); ?>"<?php endif; ?>>
                            <span class="consent-text"><?php echo wp_kses_post($consent_text); ?></span>
                        </label>
                    </div>
                    <?php
                    break;

                default:
                    // Allow custom field types through filter
                    $custom_field_html = apply_filters('connect2form_custom_field_type', '', $field, $field_type);
                    if (!empty($custom_field_html)) {
                        echo wp_kses_post($custom_field_html);
                    } else {
                        /* translators: %s: Field type name */
                        echo '<p>' . esc_html(sprintf(__('Unknown field type: %s', 'connect2form-advanced-contact-form-builder-with-marketing-tools'), $field_type)) . '</p>';
                    }
                    break;
            }

            // Filter field content after rendering
            $field_content = apply_filters('connect2form_field_content_after', '', $field, $field_type);
            if (!empty($field_content)) {
                echo wp_kses_post($field_content);
            }
            ?>

            <?php if (!empty($field['description'])): ?>
                <p class="description"><?php echo esc_html($field['description']); ?></p>
            <?php endif; ?>
        </<?php echo esc_attr($wrapper_tag); ?>>
        <?php
        $field_html = ob_get_clean();

        // Filter final field HTML
        $field_html = apply_filters('connect2form_field_html', $field_html, $field, $field_type);

        // Action hook after field rendering
        do_action('connect2form_after_field_render', $field_html, $field, $field_type);

        return $field_html;
    }

    /**
     * Get form data for a specific form ID
     */
    private function get_form_data($form_id) {
        // Use service class if available
        if (class_exists('\Connect2Form\Integrations\Core\Services\ServiceManager')) {
            $service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
            $form = $service_manager->forms()->get_active_form($form_id);
            
            if (!$form) {
                // Try to get form without status check for preview
                $form = $service_manager->forms()->get_form($form_id);
            }
        } else {
            // Fallback to direct database call if service not available
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- fallback form query for validation messages; service layer preferred but this is a fallback
            $form = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}connect2form_forms WHERE id = %d",
                $form_id
            ));
            
            if ($form) {
                // Decode JSON for direct database calls - only if they are strings
                $form->fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
                $form->settings = is_string($form->settings) ? json_decode($form->settings, true) : (is_array($form->settings) ? $form->settings : array());
            }
        }

        return $form;
    }

    /**
     * Localize script with form-specific data including validation messages
     */
    private function localize_script_with_form_data($form_id) {
        // Get form data for validation messages
        $field_validation_messages = array();
        $form_settings = array();
        $form = $this->get_form_data($form_id);
        
        if ($form && !empty($form->fields)) {
            $fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
            if (is_array($fields)) {
                foreach ($fields as $field) {
                    if (!empty($field['id']) && !empty($field['validation_message'])) {
                        $field_validation_messages[$field['id']] = $field['validation_message'];
                    }
                }
            }
        }
        
        // Get form settings
        if ($form && !empty($form->settings)) {
            $form_settings = is_string($form->settings) ? json_decode($form->settings, true) : (is_array($form->settings) ? $form->settings : array());
        }
        
        // Ensure form settings have proper defaults
        $form_settings = array_merge(array(
            'enable_ajax' => true,
            'scroll_to_error' => true,
            'enable_honeypot' => true,
            'redirect_type' => 'message',
            'redirect_url' => '',
            'redirect_new_tab' => false,
            'success_message' => 'Thank you! Your form has been submitted successfully.',
            'error_message' => 'Please fix the errors below and try again.',
            'submit_text' => 'Submit',
            'required_field_message' => 'This field is required.'
        ), $form_settings);
        
        // Localize script with form data
        $recaptcha_settings = get_option('connect2form_recaptcha_settings', array());
        
        // Debug: Log the data being passed to wp_localize_script
        $localize_data = array(
            'ajaxurl' => esc_url(admin_url('admin-ajax.php')),
            'nonce' => wp_create_nonce('connect2form_submit'),
            'formId' => $form_id,
            'recaptchaType' => isset($recaptcha_settings['recaptcha_type']) ? $recaptcha_settings['recaptcha_type'] : 'v2_checkbox',
            'recaptchaSiteKey' => isset($recaptcha_settings['site_key']) ? $recaptcha_settings['site_key'] : '',
            'fieldValidationMessages' => $field_validation_messages,
            'formSettings' => array(
                'enable_ajax' => isset($form_settings['enable_ajax']) ? (bool)$form_settings['enable_ajax'] : true,
                'scroll_to_error' => isset($form_settings['scroll_to_error']) ? (bool)$form_settings['scroll_to_error'] : true,
                'enable_honeypot' => isset($form_settings['enable_honeypot']) ? (bool)$form_settings['enable_honeypot'] : true,
                'redirect_url' => isset($form_settings['redirect_url']) ? $form_settings['redirect_url'] : '',
                'redirect_new_tab' => isset($form_settings['redirect_new_tab']) ? (bool)$form_settings['redirect_new_tab'] : false,
                'redirect_type' => isset($form_settings['redirect_type']) ? $form_settings['redirect_type'] : 'message',
            ),
            'messages' => array(
                'required' => __('This field is required.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'email' => __('Please enter a valid email address.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'success' => __('Form submitted successfully!', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'error' => __('An error occurred. Please try again.', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
            )
        );
        
        // Localize script with form data
        wp_localize_script('connect2form-frontend', 'connect2formCF', $localize_data);
    }

    /**
     * Add custom script localization using inline script (safer than wp_localize_script)
     */
    private function add_custom_script_localization($form_id) {
        // Prevent duplicate localization for the same form
        static $localized_forms = array();
        if (in_array($form_id, $localized_forms)) {
            return;
        }
        $localized_forms[] = $form_id;
        
        // Get form data for validation messages
        $field_validation_messages = array();
        $form_settings = array();
        $form = $this->get_form_data($form_id);
        
        if ($form && !empty($form->fields)) {
            $fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
            if (is_array($fields)) {
                foreach ($fields as $field) {
                    if (!empty($field['id']) && !empty($field['validation_message'])) {
                        $field_validation_messages[$field['id']] = $field['validation_message'];
                    }
                }
            }
        }
        
        // Get form settings
        if ($form && !empty($form->settings)) {
            $form_settings = is_string($form->settings) ? json_decode($form->settings, true) : (is_array($form->settings) ? $form->settings : array());
        }
        
        // Ensure form settings have proper defaults
        $form_settings = array_merge(array(
            'enable_ajax' => true,
            'scroll_to_error' => true,
            'enable_honeypot' => true,
            'redirect_type' => 'message',
            'redirect_url' => '',
            'redirect_new_tab' => false,
            'success_message' => 'Thank you! Your form has been submitted successfully.',
            'error_message' => 'Please fix the errors below and try again.',
            'submit_text' => 'Submit',
            'required_field_message' => 'This field is required.'
        ), $form_settings);
        
        // Get reCAPTCHA settings
        $recaptcha_settings = get_option('connect2form_recaptcha_settings', array());
        
        // Create the JavaScript object data
        $js_data = array(
            'ajaxurl' => esc_url(admin_url('admin-ajax.php')),
            'nonce' => wp_create_nonce('connect2form_submit'),
            'formId' => $form_id,
            'recaptchaType' => isset($recaptcha_settings['recaptcha_type']) ? $recaptcha_settings['recaptcha_type'] : 'v2_checkbox',
            'recaptchaSiteKey' => isset($recaptcha_settings['site_key']) ? $recaptcha_settings['site_key'] : '',
            'fieldValidationMessages' => $field_validation_messages,
            'formSettings' => array(
                'enable_ajax' => isset($form_settings['enable_ajax']) ? (bool)$form_settings['enable_ajax'] : true,
                'scroll_to_error' => isset($form_settings['scroll_to_error']) ? (bool)$form_settings['scroll_to_error'] : true,
                'enable_honeypot' => isset($form_settings['enable_honeypot']) ? (bool)$form_settings['enable_honeypot'] : true,
                'redirect_url' => isset($form_settings['redirect_url']) ? $form_settings['redirect_url'] : '',
                'redirect_new_tab' => isset($form_settings['redirect_new_tab']) ? (bool)$form_settings['redirect_new_tab'] : false,
                'redirect_type' => isset($form_settings['redirect_type']) ? $form_settings['redirect_type'] : 'message',
            ),
            'messages' => array(
                'required' => __('This field is required.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'email' => __('Please enter a valid email address.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'success' => __('Form submitted successfully!', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'error' => __('An error occurred. Please try again.', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
            )
        );
        
        // Add inline script with proper escaping
        $script_content = 'var connect2formCF = ' . wp_json_encode($js_data) . ';';
        
        // Add the script to the footer
        add_action('wp_footer', function() use ($script_content) {
            // Prevent duplicate script output
            static $script_outputted = false;
            if ($script_outputted) {
                return;
            }
            $script_outputted = true;
            
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $script_content is already escaped via wp_json_encode()
            echo '<script type="text/javascript">' . $script_content . '</script>';
        });
    }
}