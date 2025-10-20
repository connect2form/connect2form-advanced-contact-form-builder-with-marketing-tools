<?php
/**
 * Connect2Form Submissions List Table Class
 *
 * Handles the admin submissions list table display and management
 *
 * @package Connect2Form
 * @since 1.0.0
 */

if (!defined('WPINC')) {
    die;
}

if (!class_exists('WP_List_Table')) {
    require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

class Connect2Form_Submissions_List_Table extends WP_List_Table {
    public $form_id;
    public $form_fields;

    public function __construct($form_id = 0) {
        parent::__construct(array(
            'singular' => 'submission',
            'plural'   => 'submissions',
            'ajax'     => false
        ));

        // PRIORITY 1: Get form_id from URL if provided (from filter)
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading filter parameter from URL; no data modification
        if ( isset( $_GET['form_id'] ) && ! empty( $_GET['form_id'] ) ) {
            if ( is_admin() && current_user_can( 'manage_options' ) ) {
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading filter parameter; nonce not needed for display filtering
                    $form_id = absint( wp_unslash( $_GET['form_id'] ) );
                }
        }
        
        // PRIORITY 2: If still no form_id, get the first form as default
        if ( ! $form_id ) {
            global $wpdb;
            $forms_table = $wpdb->prefix . 'connect2form_forms';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is safe (wpdb->prefix); simple query with no user input
            $first_form = $wpdb->get_row( "SELECT id FROM `{$forms_table}` WHERE status = 'active' ORDER BY id DESC LIMIT 1" );
            if ( $first_form ) {
                $form_id = (int) $first_form->id;
            }
        }
        
        $this->form_id = $form_id;
        
        if ($form_id) {
            // Use service class instead of direct database call
            if (class_exists('\Connect2Form\Integrations\Core\Services\ServiceManager')) {
                $service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
                $form = $service_manager->forms()->get_form($form_id);
                if ($form) {
                    $this->form_fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
                }
            } else {
                // Fallback to direct database call if service not available
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- fallback form fields query for submissions list; service layer preferred but this is a fallback
                $form = $wpdb->get_row($wpdb->prepare(
                    "SELECT fields FROM {$wpdb->prefix}connect2form_forms WHERE id = %d",
                    $form_id
                ));
                if ($form) {
                    $this->form_fields = is_string($form->fields) ? json_decode($form->fields, true) : (is_array($form->fields) ? $form->fields : array());
                }
            }
        }
    }

    public function get_columns() {
        $columns = array(
            'cb'        => '<input type="checkbox" />',
            'id'        => '<span class="dashicons dashicons-admin-network"></span> ' . esc_html__('ID', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
        );

        // If no form_id is provided, show standard columns plus form info
        if (!$this->form_id) {
            $columns['form_id'] = '<span class="dashicons dashicons-forms"></span> ' . esc_html__('Form', 'connect2form-advanced-contact-form-builder-with-marketing-tools');
            $columns['summary'] = '<span class="dashicons dashicons-text-page"></span> ' . esc_html__('Submission Summary', 'connect2form-advanced-contact-form-builder-with-marketing-tools');
            $columns['date'] = '<span class="dashicons dashicons-calendar-alt"></span> ' . esc_html__('Date', 'connect2form-advanced-contact-form-builder-with-marketing-tools');
            $columns['actions'] = '<span class="dashicons dashicons-admin-tools"></span> ' . esc_html__('Actions', 'connect2form-advanced-contact-form-builder-with-marketing-tools');
            return $columns;
        }

        // For form-specific view, show smart columns
        if ($this->form_fields && is_array($this->form_fields)) {
            // Priority fields to show (in order of preference)
            $priority_fields = array('name', 'email', 'phone', 'message', 'subject', 'company');
            $displayed_fields = array();
            
            // First, add priority fields if they exist
            foreach ($this->form_fields as $field) {
                if (isset($field['type']) && in_array($field['type'], array('html', 'hidden', 'submit', 'captcha', 'file'))) {
                    continue;
                }
                
                $field_type = isset($field['type']) ? strtolower($field['type']) : '';
                $field_label_lower = isset($field['label']) ? strtolower($field['label']) : '';
                
                // Check if this is a priority field
                foreach ($priority_fields as $priority) {
                    if ($field_type === $priority || strpos($field_label_lower, $priority) !== false) {
                        if (!in_array($field['id'], $displayed_fields)) {
                            $field_label = isset($field['label']) && !empty($field['label']) ? $field['label'] : ucfirst(str_replace('_', ' ', $field['id']));
                            $icon = $this->get_field_icon($field_type);
                            $columns[$field['id']] = $icon . ' ' . $field_label;
                            $displayed_fields[] = $field['id'];
                            break;
                        }
                    }
                }
                
                // Limit to 5 fields
                if (count($displayed_fields) >= 5) {
                    break;
                }
            }
            
            // If we have less than 5 fields, add more fields
            if (count($displayed_fields) < 5) {
                foreach ($this->form_fields as $field) {
                    if (count($displayed_fields) >= 5) {
                        break;
                    }
                    
                    if (isset($field['type']) && in_array($field['type'], array('html', 'hidden', 'submit', 'captcha', 'file'))) {
                        continue;
                    }
                    
                    if (!in_array($field['id'], $displayed_fields)) {
                $field_label = isset($field['label']) && !empty($field['label']) ? $field['label'] : ucfirst(str_replace('_', ' ', $field['id']));
                        $icon = $this->get_field_icon(isset($field['type']) ? $field['type'] : 'text');
                        $columns[$field['id']] = $icon . ' ' . $field_label;
                        $displayed_fields[] = $field['id'];
                    }
                }
            }
        }

        $columns['date'] = '<span class="dashicons dashicons-calendar-alt"></span> ' . esc_html__('Date', 'connect2form-advanced-contact-form-builder-with-marketing-tools');
        $columns['actions'] = '<span class="dashicons dashicons-admin-tools"></span> ' . esc_html__('Actions', 'connect2form-advanced-contact-form-builder-with-marketing-tools');
        return $columns;
    }
    
    /**
     * Get icon for field type
     */
    private function get_field_icon($field_type) {
        $icons = array(
            'name'     => '<span class="dashicons dashicons-admin-users"></span>',
            'email'    => '<span class="dashicons dashicons-email"></span>',
            'phone'    => '<span class="dashicons dashicons-phone"></span>',
            'tel'      => '<span class="dashicons dashicons-phone"></span>',
            'message'  => '<span class="dashicons dashicons-testimonial"></span>',
            'textarea' => '<span class="dashicons dashicons-testimonial"></span>',
            'text'     => '<span class="dashicons dashicons-edit"></span>',
            'number'   => '<span class="dashicons dashicons-calculator"></span>',
            'date'     => '<span class="dashicons dashicons-calendar"></span>',
            'checkbox' => '<span class="dashicons dashicons-yes"></span>',
            'radio'    => '<span class="dashicons dashicons-marker"></span>',
            'select'   => '<span class="dashicons dashicons-menu"></span>',
            'dropdown' => '<span class="dashicons dashicons-menu"></span>',
        );
        
        return isset($icons[$field_type]) ? $icons[$field_type] : '<span class="dashicons dashicons-admin-page"></span>';
    }

    /**
     * Override the display method to ensure all columns are shown
     */
    public function display() {
        // Force all columns to be visible
        $this->_column_headers = array(
            $this->get_columns(),
            array(), // hidden columns - keep empty
            $this->get_sortable_columns()
        );
        
        parent::display();
    }

    /**
     * Override to ensure all columns are shown by default
     */
    public function get_hidden_columns() {
        return array();
    }

    /**
     * Override to prevent column hiding
     */
    public function get_columns_to_hide() {
        return array();
    }

    /**
     * Override to ensure all columns are always visible
     */
    public function get_columns_to_show() {
        return array_keys($this->get_columns());
    }

    /**
     * Override to ensure all columns are shown
     */
    public function get_sortable_columns() {
        return array(
            'id'   => array('id', true),
            'date' => array('created_at', false)
        );
    }

    public function prepare_items() {
        // Process bulk actions
        $this->process_bulk_action();
        
        $per_page = 20;
        $current_page = $this->get_pagenum();
        
        // Use direct database call due to schema mismatch with ServiceManager
        // ServiceManager expects extended schema with utm_data column
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'connect2form_submissions';
        // Validate table identifier before interpolation
        if ( function_exists( 'c2f_is_valid_prefixed_table' ) && ! \c2f_is_valid_prefixed_table( $submissions_table ) ) {
            $this->items = array();
            $this->set_pagination_args( array( 'total_items' => 0, 'per_page' => $per_page ) );
            return;
        }
        
        // If no form_id is provided, show all submissions
        if (!$this->form_id) {
            // Use proper prepared statement for count query
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- admin list table query; caching not applicable for dynamic admin data, table name is safe
            $total_items = $wpdb->get_var( "SELECT COUNT(*) FROM `{$submissions_table}`" );
            
            // Use proper prepared statement for list query
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- admin list table query; table name is safe, parameters are properly prepared
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin list table query; caching not applicable for dynamic admin data
            $this->items = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM `{$submissions_table}` ORDER BY id DESC LIMIT %d OFFSET %d",
                $per_page,
                ($current_page - 1) * $per_page
            ), ARRAY_A );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        } else {
            // Filter by specific form - use proper prepared statements
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- admin list table query; table name is safe, parameters are properly prepared
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin list table query; caching not applicable for dynamic admin data
            $total_items = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM `{$submissions_table}` WHERE form_id = %d",
                $this->form_id
            ) );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            
            // Use proper prepared statement for list query
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- admin list table query; table name is safe, parameters are properly prepared
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin list table query; caching not applicable for dynamic admin data
            $this->items = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM `{$submissions_table}` WHERE form_id = %d ORDER BY id DESC LIMIT %d OFFSET %d",
                $this->form_id,
                $per_page,
                ($current_page - 1) * $per_page
            ), ARRAY_A );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }
            
        $this->set_pagination_args(array(
            'total_items' => $total_items,
            'per_page'    => $per_page
        ));

        // Set column headers for WP_List_Table
        $this->_column_headers = array(
            $this->get_columns(),
            array(),
            $this->get_sortable_columns()
        );
    }

    public function column_default($item, $column_name) {
        if ($column_name === 'actions') {
            return $this->get_inline_actions($item);
        }

        if ($column_name === 'form_id') {
            // Use service class instead of direct database call
            $form = null;
            if (class_exists('\Connect2Form\Integrations\Core\Services\ServiceManager')) {
                $service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
                $form = $service_manager->forms()->get_form($item['form_id']);
            } else {
                // Fallback to direct database call if service not available
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- fallback form title query for submissions list display; service layer preferred but this is a fallback
                $form = $wpdb->get_row($wpdb->prepare(
                    "SELECT form_title FROM {$wpdb->prefix}connect2form_forms WHERE id = %d",
                    $item['form_id']
                ));
            }
            
            if ($form) {
                // Generate a color based on form ID
                $colors = array('#2271b1', '#d63638', '#00a32a', '#f0c33c', '#8a2be2', '#ff6900', '#00a0d2');
                $color = $colors[$item['form_id'] % count($colors)];
                return sprintf(
                    '<span class="connect2form-badge c2f-badge" style="background-color: %s;">%s</span>',
                    esc_attr($color),
                    esc_html($form->form_title)
                );
            }
            return '<span class="connect2form-badge c2f-badge">' . esc_html__('Unknown Form', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</span>';
        }
        
        if ($column_name === 'summary') {
            return $this->get_submission_summary($item);
        }

        $data = json_decode($item['data'], true);
        if (!$data) {
            $data = array();
        }

        if (isset($data[$column_name])) {
            return $this->format_field_value($column_name, $data[$column_name]);
        }

        return '<span class="c2f-empty-value">' . esc_html__('â€”', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</span>';
    }
    
    /**
     * Get submission summary for all submissions view
     */
    private function get_submission_summary($item) {
        $data = json_decode($item['data'], true);
        if (!$data || !is_array($data)) {
            return '<span class="c2f-empty-value">' . esc_html__('No data', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</span>';
        }
        
        $summary_parts = array();
        $priority_keywords = array('name', 'email', 'phone', 'message', 'subject', 'company');
        
        // First pass: look for priority fields by checking field IDs
        foreach ($priority_keywords as $keyword) {
            foreach ($data as $field_id => $value) {
                // Skip arrays, non-string values, and empty values
                if (is_array($value) || !is_string($value) || empty(trim($value))) {
                    continue;
                }
                
                // Skip system fields - more comprehensive check
                if (stripos($field_id, 'connect2form') !== false || 
                    stripos($field_id, 'submit') !== false ||
                    stripos($field_id, 'nonce') !== false ||
                    stripos($field_id, 'action') !== false ||
                    is_numeric($field_id) || // Skip pure numeric field IDs
                    strlen($value) > 100) { // Skip very long values (likely serialized data)
                    continue;
                }
                
                // Skip hash-like values (like 12af29680b)
                if (preg_match('/^[a-f0-9]{8,}$/i', $value)) {
                    continue;
                }
                
                // Check if field ID contains the priority keyword
                if (stripos($field_id, $keyword) !== false) {
                    $summary_parts[] = $this->truncate_text($value, 50);
                    if (count($summary_parts) >= 3) {
                        break 2;
                    }
                    break; // Found this keyword, move to next
                }
            }
        }
        
        // Second pass: if we still don't have enough, add any non-empty string values
        if (count($summary_parts) < 3) {
            foreach ($data as $field_id => $value) {
                // Skip arrays, non-string values, and empty values
                if (is_array($value) || !is_string($value) || empty(trim($value))) {
                    continue;
                }
                
                // Skip system fields - comprehensive check
                if (stripos($field_id, 'connect2form') !== false || 
                    stripos($field_id, 'submit') !== false ||
                    stripos($field_id, 'nonce') !== false ||
                    stripos($field_id, 'action') !== false ||
                    is_numeric($field_id) || // Skip pure numeric field IDs
                    strlen($value) > 100) { // Skip very long values
                    continue;
                }
                
                // Skip hash-like values
                if (preg_match('/^[a-f0-9]{8,}$/i', $value)) {
                    continue;
                }
                
                // Skip if already added
                $truncated = $this->truncate_text($value, 50);
                if (in_array($truncated, $summary_parts, true)) {
                    continue;
                }
                
                $summary_parts[] = $truncated;
                if (count($summary_parts) >= 3) {
                    break;
                }
            }
        }
        
        if (empty($summary_parts)) {
            return '<span class="c2f-empty-value">' . esc_html__('No submission data', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</span>';
        }
        
        return '<div class="c2f-submission-summary">' . implode(' <span class="c2f-summary-separator">â€¢</span> ', array_map('esc_html', $summary_parts)) . '</div>';
    }
    
    /**
     * Truncate text with ellipsis
     */
    private function truncate_text($text, $length = 50) {
        if (mb_strlen($text) > $length) {
            return mb_substr($text, 0, $length) . '...';
        }
        return $text;
    }
    
    /**
     * Get inline action buttons
     */
    private function get_inline_actions($item) {
        $view_url = admin_url(sprintf('admin.php?page=connect2form-submissions&action=view&id=%d', $item['id']));
        
        $html = '<div class="connect2form-inline-actions">';
        $html .= sprintf(
            '<a href="%s" class="button button-small" title="%s"><span class="dashicons dashicons-visibility"></span> %s</a>',
            esc_url($view_url),
            esc_attr__('View full submission', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            esc_html__('View', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
        );
        $html .= sprintf(
            '<a href="#" class="button button-small delete-submission-ajax c2f-delete-btn" data-submission-id="%s" data-nonce="%s" title="%s"><span class="dashicons dashicons-trash"></span></a>',
            esc_attr($item['id']),
            esc_attr(wp_create_nonce('connect2form_delete_submission')),
            esc_attr__('Delete submission', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
        );
        $html .= '</div>';
        
        return $html;
    }

    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="submission[]" value="%s" />',
            esc_attr($item['id'])
        );
    }

    public function column_id($item) {
        $url = admin_url(sprintf('admin.php?page=connect2form-submissions&action=view&id=%d', $item['id']));
        return sprintf(
            '<a href="%s" class="submission-id-link"><strong>#%d</strong></a>',
            esc_url($url),
            esc_html($item['id'])
        );
    }

    public function column_date($item) {
        $date = date_i18n(get_option('date_format'), strtotime($item['created_at']));
        $time = date_i18n(get_option('time_format'), strtotime($item['created_at']));
        $timestamp = strtotime($item['created_at']);
        $now = current_time('timestamp');
        $diff = human_time_diff($timestamp, $now);
        
        return sprintf(
            '<div class="c2f-submission-date"><strong>%s</strong><br><small>%s<br>(%s ago)</small></div>',
            esc_html($date),
            esc_html($time),
            esc_html($diff)
        );
    }

    private function get_row_actions($item) {
        $actions = array(
            'view' => sprintf(
                '<a href="?page=connect2form-submissions&action=view&id=%s">%s</a>',
                esc_attr($item['id']),
                esc_html__('View', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
            ),
            'delete' => sprintf(
                '<a href="#" class="delete-submission-ajax" data-submission-id="%s" data-nonce="%s">%s</a>',
                esc_attr($item['id']),
                esc_attr(wp_create_nonce('connect2form_delete_submission')),
                esc_html__('Delete', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
            )
        );

        return $this->row_actions($actions);
    }

    private function format_field_value($field_id, $value) {
        // Handle empty values
        if (empty($value) && $value !== '0' && $value !== 0) {
            return '<span class="c2f-empty-value">â€”</span>';
        }
        
        if (empty($this->form_fields)) {
            return wp_kses_post($this->truncate_text($value, 100));
        }

        $field = null;
        foreach ($this->form_fields as $f) {
            if ($f['id'] === $field_id) {
                $field = $f;
                break;
            }
        }

        if (!$field) {
            return wp_kses_post($this->truncate_text($value, 100));
        }

        switch ($field['type']) {
            case 'email':
                return sprintf(
                    '<a href="mailto:%s" class="c2f-submission-email"><span class="dashicons dashicons-email"></span> %s</a>',
                    esc_attr($value),
                    esc_html($value)
                );
            
            case 'phone':
            case 'tel':
                return sprintf(
                    '<a href="tel:%s" class="c2f-submission-phone"><span class="dashicons dashicons-phone"></span> %s</a>',
                    esc_attr($value),
                    esc_html($value)
                );
            
            case 'url':
                return sprintf(
                    '<a href="%s" target="_blank" class="c2f-submission-url"><span class="dashicons dashicons-admin-links"></span> %s</a>',
                    esc_url($value),
                    esc_html($this->truncate_text($value, 40))
                );
            
            case 'textarea':
            case 'message':
                return sprintf(
                    '<div class="submission-textarea" title="%s">%s</div>',
                    esc_attr($value),
                    esc_html($this->truncate_text($value, 80))
                );
                
            case 'checkbox':
                if (is_array($value)) {
                    return implode(', ', array_map('esc_html', $value));
                }
                return $value === '1' || $value === 'on' ? 
                    '<span class="dashicons dashicons-yes-alt c2f-checkbox-checked"></span>' : 
                    '<span class="dashicons dashicons-dismiss c2f-checkbox-unchecked"></span>';
                    
            case 'radio':
            case 'select':
            case 'dropdown':
                return '<span class="submission-option">' . esc_html($value) . '</span>';
                
            case 'file':
            case 'file_upload':
                if (is_array($value)) {
                    $links = array();
                    foreach ($value as $url) {
                        $links[] = sprintf(
                            '<a href="%s" target="_blank">%s</a>',
                            esc_url($url),
                            __('View File', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
                        );
                    }
                    return implode(', ', $links);
                }
                if (!empty($value)) {
                    return sprintf(
                        '<a href="%s" target="_blank">%s</a>',
                        esc_url($value),
                        __('View File', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
                    );
                }
                return '<em>' . esc_html__('No file uploaded', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';

            case 'checkbox':
            case 'radio':
            case 'select':
                if (is_array($value)) {
                    return implode(', ', array_map('esc_html', $value));
                }
                return esc_html($value);

            case 'date':
                if (!empty($value)) {
                    return date_i18n(get_option('date_format'), strtotime($value));
                }
                return '<em>' . esc_html('No date', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';

            case 'utm':
                if (is_array($value)) {
                    $utm_parts = array();
                    foreach ($value as $param => $param_value) {
                        if (!empty($param_value)) {
                            $utm_parts[] = '<strong>' . esc_html($param) . ':</strong> ' . esc_html($param_value);
                        }
                    }
                                         return !empty($utm_parts) ? implode('<br>', $utm_parts) : '<em>' . esc_html__('No UTM data', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return esc_html($value);

            case 'textarea':
                if (!empty($value)) {
                    return '<div class="c2f-textarea-container">' . esc_html($value) . '</div>';
                }
                                 return '<em>' . esc_html__('No content', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';

            default:
                if (!empty($value)) {
                    return esc_html($value);
                }
                                 return '<em>' . esc_html__('No data', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
        }
    }

    public function get_bulk_actions() {
        return array(
            'delete' => esc_html__('Delete', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'export' => esc_html__('Export', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
        );
    }

    /**
     * Process bulk actions
     */
    public function process_bulk_action() {
        $action = $this->current_action();
        
        if ($action === 'delete') {
            // Return early - bulk delete will be handled by AJAX
            return;
        }
    }

    public function extra_tablenav( $which ) {
        if ( 'top' !== $which ) {
            return;
        }
    
        global $wpdb;
    
        // Build table name (no user input). phpcs ignore added because no placeholders are needed.
        $table = $wpdb->prefix . 'connect2form_forms';
        if ( function_exists( 'c2f_is_valid_prefixed_table' ) && ! \c2f_is_valid_prefixed_table( $table ) ) {
            return;
        }
    
        // Safe: no user input in the query; table name is built from a trusted prefix.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- static forms list query for filter dropdown with trusted table identifier; no caching needed for admin filter dropdown; table name is built from trusted prefix
        $forms = $wpdb->get_results( "SELECT id, form_title FROM `{$table}` ORDER BY form_title" );
    
        $action_url     = ( admin_url( 'admin.php' ) );
        $list_page_url  = ( admin_url( 'admin.php?page=connect2form-submissions' ) );
        $current_formid = isset( $this->form_id ) ? (int) $this->form_id : 0;
        
        // If no form is selected, select the first form by default
        if ( ! $current_formid && ! empty( $forms ) ) {
            $current_formid = (int) $forms[0]->id;
        }
        ?>
        <div class="alignleft actions c2f-export-filters">
                <label for="form-filter" class="screen-reader-text"><?php esc_html_e( 'Filter by form', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></label>
            <select name="form_id" id="form-filter" class="postform" onchange="window.location.href='<?php echo esc_js( esc_url( $list_page_url ) ); ?>&form_id=' + this.value;">
                    <?php if ( ! empty( $forms ) ) : ?>
                        <?php foreach ( $forms as $form ) : ?>
                            <?php
                            $fid         = isset( $form->id ) ? (int) $form->id : 0;
                            $is_selected = ( $current_formid === $fid ) ? 'selected' : '';
                            ?>
                            <option value="<?php echo esc_attr( $fid ); ?>" <?php echo esc_attr( $is_selected ? 'selected="selected"' : '' ); ?>>
                                <?php echo esc_html( (string) $form->form_title ); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
    
            <!-- Date Range Export Button -->
            <button type="button" id="date-range-export-btn" class="button">
                <span class="dashicons dashicons-calendar-alt"></span>
                <?php esc_html_e( 'Export by Date', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
            </button>
        </div>
        
        <!-- Date Range Export Modal -->
        <div id="date-range-export-modal">
            <div class="c2f-export-modal-content">
                <div class="c2f-export-modal-header">
                    <h2>
                        <span class="dashicons dashicons-download"></span>
                        <?php esc_html_e( 'Export Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                    </h2>
                    <button type="button" class="close-modal-btn c2f-modal-close">&times;</button>
                </div>
                
                <div class="c2f-export-modal-body">
                    <label>
                        <?php esc_html_e( 'Export Type:', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                    </label>
                    <div class="c2f-export-type-options">
                        <label class="export-type-option">
                            <input type="radio" name="export_type" value="all" checked>
                            <div>
                                <strong><?php esc_html_e( 'All Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></strong>
                                <span><?php esc_html_e( 'Export all submissions from this form', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></span>
                            </div>
                        </label>
                        <label class="export-type-option">
                            <input type="radio" name="export_type" value="date_range">
                            <div>
                                <strong><?php esc_html_e( 'Date Range', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></strong>
                                <span><?php esc_html_e( 'Export submissions within a specific date range', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></span>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div id="date-range-inputs">
                    <div class="c2f-date-grid">
                        <div>
                            <label>
                                <?php esc_html_e( 'From Date:', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                            </label>
                            <input type="date" id="export-start-date" class="regular-text">
                        </div>
                        <div>
                            <label>
                                <?php esc_html_e( 'To Date:', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                            </label>
                            <input type="date" id="export-end-date" class="regular-text">
                        </div>
                    </div>
                    <div class="c2f-quick-dates">
                        <button type="button" class="button quick-date-btn" data-range="today"><?php esc_html_e( 'Today', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></button>
                        <button type="button" class="button quick-date-btn" data-range="yesterday"><?php esc_html_e( 'Yesterday', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></button>
                        <button type="button" class="button quick-date-btn" data-range="last7days"><?php esc_html_e( 'Last 7 Days', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></button>
                        <button type="button" class="button quick-date-btn" data-range="last30days"><?php esc_html_e( 'Last 30 Days', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></button>
                        <button type="button" class="button quick-date-btn" data-range="thismonth"><?php esc_html_e( 'This Month', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></button>
                        <button type="button" class="button quick-date-btn" data-range="lastmonth"><?php esc_html_e( 'Last Month', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></button>
                    </div>
                </div>
                
                <div class="c2f-export-modal-footer">
                    <button type="button" class="button close-modal-btn">
                        <?php esc_html_e( 'Cancel', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                    </button>
                    <button type="button" id="execute-export-btn" class="button button-primary">
                        <span class="dashicons dashicons-download"></span>
                        <?php esc_html_e( 'Export CSV', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                    </button>
                </div>
            </div>
        </div>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var currentFormId = <?php echo (int) $current_formid; ?>;
            
            // Open modal
            $('#date-range-export-btn').on('click', function() {
                $('#date-range-export-modal').fadeIn(200);
            });
            
            // Close modal
            $('.close-modal-btn').on('click', function() {
                $('#date-range-export-modal').fadeOut(200);
            });
            
            // Close on outside click
            $('#date-range-export-modal').on('click', function(e) {
                if (e.target.id === 'date-range-export-modal') {
                    $(this).fadeOut(200);
                }
            });
            
            // Show/hide date range inputs
            $('input[name="export_type"]').on('change', function() {
                if ($(this).val() === 'date_range') {
                    $('#date-range-inputs').slideDown(200);
                } else {
                    $('#date-range-inputs').slideUp(200);
                }
            });
            
            // Quick date buttons
            $('.quick-date-btn').on('click', function() {
                var range = $(this).data('range');
                var today = new Date();
                var startDate, endDate;
                
                switch(range) {
                    case 'today':
                        startDate = endDate = today;
                        break;
                    case 'yesterday':
                        startDate = endDate = new Date(today.setDate(today.getDate() - 1));
                        break;
                    case 'last7days':
                        endDate = new Date();
                        startDate = new Date(endDate);
                        startDate.setDate(startDate.getDate() - 6);
                        break;
                    case 'last30days':
                        endDate = new Date();
                        startDate = new Date(endDate);
                        startDate.setDate(startDate.getDate() - 29);
                        break;
                    case 'thismonth':
                        startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                        endDate = new Date();
                        break;
                    case 'lastmonth':
                        startDate = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                        endDate = new Date(today.getFullYear(), today.getMonth(), 0);
                        break;
                }
                
                $('#export-start-date').val(formatDate(startDate));
                $('#export-end-date').val(formatDate(endDate));
            });
            
            function formatDate(date) {
                var year = date.getFullYear();
                var month = String(date.getMonth() + 1).padStart(2, '0');
                var day = String(date.getDate()).padStart(2, '0');
                return year + '-' + month + '-' + day;
            }
            
            // Execute export
            $('#execute-export-btn').on('click', function() {
                var exportType = $('input[name="export_type"]:checked').val();
                var formId = currentFormId;
                var startDate = $('#export-start-date').val();
                var endDate = $('#export-end-date').val();
                
                // Validation
                if (exportType === 'date_range' && (!startDate || !endDate)) {
                    alert('<?php echo esc_js( __( 'Please select both start and end dates.', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ) ); ?>');
                    return;
                }
                
                if (exportType === 'date_range' && startDate > endDate) {
                    alert('<?php echo esc_js( __( 'Start date must be before end date.', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ) ); ?>');
                    return;
                }
                
                $('#execute-export-btn').prop('disabled', true).html('<span class="dashicons dashicons-update-alt c2f-exporting-spinner"></span> <?php echo esc_js( __( 'Exporting...', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ) ); ?>');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'connect2form_export_by_date',
                        form_id: formId,
                        export_type: exportType,
                        start_date: startDate,
                        end_date: endDate,
                        nonce: connect2formCF.submissionBulkExportNonce
                    },
                    success: function(response) {
                        if (response.success) {
                            var csvData = response.data.csv_data;
                            var filename = response.data.filename;
                            
                            // Convert array to CSV
                            var csvContent = '';
                            csvData.forEach(function(row) {
                                var escapedRow = row.map(function(cell) {
                                    var cellStr = String(cell || '');
                                    cellStr = cellStr.replace(/"/g, '""');
                                    if (cellStr.includes(',') || cellStr.includes('"') || cellStr.includes('\n')) {
                                        return '"' + cellStr + '"';
                                    }
                                    return cellStr;
                                });
                                csvContent += escapedRow.join(',') + '\r\n';
                            });
                            
                            // Download
                            var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                            var link = document.createElement('a');
                            var url = URL.createObjectURL(blob);
                            link.setAttribute('href', url);
                            link.setAttribute('download', filename);
                            link.style.visibility = 'hidden';
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                            
                            $('#date-range-export-modal').fadeOut(200);
                            
                            $('<div class="notice notice-success is-dismissible"><p><?php echo esc_js( __( 'Export completed successfully!', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ) ); ?></p></div>')
                                .insertAfter('.wp-header-end')
                                .delay(3000)
                                .fadeOut();
                        } else {
                            alert('<?php echo esc_js( __( 'Export failed:', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ) ); ?> ' + response.data);
                        }
                        
                        $('#execute-export-btn').prop('disabled', false).html('<span class="dashicons dashicons-download"></span> <?php echo esc_js( __( 'Export CSV', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ) ); ?>');
                    },
                    error: function(xhr, status, error) {
                        alert('<?php echo esc_js( __( 'Export error:', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ) ); ?> ' + error);
                        $('#execute-export-btn').prop('disabled', false).html('<span class="dashicons dashicons-download"></span> <?php echo esc_js( __( 'Export CSV', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ) ); ?>');
                    }
                });
            });
        });
        </script>
    

        <?php
    }
    

    /**
     * Override to show message when no submissions are found
     */
    public function no_items() {
        if (!$this->form_id) {
            esc_html_e('No submissions found.', 'connect2form-advanced-contact-form-builder-with-marketing-tools');
        } else {
            esc_html_e('No submissions found for the selected form.', 'connect2form-advanced-contact-form-builder-with-marketing-tools');
        }
    }
}