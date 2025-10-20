<?php
/**
 * Connect2Form Forms List Table Class
 *
 * Handles the admin forms list table display and management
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

class Connect2Form_Forms_List_Table extends WP_List_Table {
    public function __construct() {
        parent::__construct(array(
            'singular' => 'form',
            'plural'   => 'forms',
            'ajax'     => false
        ));
    }

    /**
     * Prepare items for the table
     */
    public function prepare_items() {
        // Set up pagination
        $per_page = 20;
        $current_page = $this->get_pagenum();

        // Use service class instead of direct database call
        if (class_exists('\Connect2Form\Integrations\Core\Services\ServiceManager')) {
            $service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
            
            // Set up sorting (read-only admin params; no nonce required)
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading non-sensitive ordering params
            $orderby_raw = filter_input(INPUT_GET, 'orderby', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading non-sensitive ordering params
            $order_raw   = filter_input(INPUT_GET, 'order', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            
            // Validate orderby/direction using strict whitelist approach
            $allowed_cols = array('id', 'form_title', 'status', 'created_at', 'updated_at');
            $orderby = $orderby_raw && in_array($orderby_raw, $allowed_cols, true) ? $orderby_raw : 'id';
            $order = $order_raw && strtoupper($order_raw) === 'ASC' ? 'ASC' : 'DESC';

            // Set up search
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading search term only
            $search_raw = filter_input(INPUT_GET, 's', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $search     = $search_raw !== null ? sanitize_text_field((string) $search_raw) : '';
            
            // Set up status filter
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading filter params only
            $status_raw = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $status     = $status_raw !== null ? sanitize_text_field((string) $status_raw) : '';
            
            $total_items = $service_manager->forms()->get_forms_count($search, $status);
            $this->items = $service_manager->forms()->get_forms($per_page, ($current_page - 1) * $per_page, $orderby, $order, $search, $status);

            // Set up pagination args
            $this->set_pagination_args(array(
                'total_items' => $total_items,
                'per_page' => $per_page,
                'total_pages' => ceil($total_items / $per_page)
            ));
		} else {
            // Fallback to direct database call if service not available
            global $wpdb;
            $table_name = $wpdb->prefix . 'connect2form_forms';

			// Validate identifier to avoid unsafe interpolation in SQL identifiers
			if ( function_exists( 'c2f_is_valid_prefixed_table' ) && ! c2f_is_valid_prefixed_table( $table_name ) ) {
				$this->items = array();
				$this->set_pagination_args( array(
					'total_items' => 0,
					'per_page'    => $per_page,
					'total_pages' => 0,
				) );
				return;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- validated identifier; admin pagination count
			$total_items = $wpdb->get_var( "SELECT COUNT(*) FROM `{$table_name}`" );

            // Set up sorting (read-only admin params; no nonce required)
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading non-sensitive ordering params
            $orderby_raw = filter_input(INPUT_GET, 'orderby', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading non-sensitive ordering params
            $order_raw   = filter_input(INPUT_GET, 'order', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            
            // Set up search
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading search term only
            $search_raw = filter_input(INPUT_GET, 's', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $search     = $search_raw !== null ? sanitize_text_field((string) $search_raw) : '';

            // Set up status filter
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading filter params only
            $status_raw = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $status     = $status_raw !== null ? sanitize_text_field((string) $status_raw) : '';

            // Update count query with filters
            $count_where_conditions = array();
            $count_where_values = array();
            
            // Search condition
            if (!empty($search)) {
                $count_where_conditions[] = 'form_title LIKE %s';
                $count_where_values[] = '%' . $wpdb->esc_like($search) . '%';
            }
            
            // Status condition
            if (!empty($status)) {
                $count_where_conditions[] = 'status = %s';
                $count_where_values[] = $status;
            }
            
            $count_where_clause = !empty($count_where_conditions) ? 'WHERE ' . implode(' AND ', $count_where_conditions) : '';
            
            if (!empty($count_where_values)) {
                $count_sql = "SELECT COUNT(*) FROM `{$table_name}` {$count_where_clause}";
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WHERE clause is built with proper placeholders, values are prepared; admin list table query, caching not applicable for dynamic admin data
                $total_items = $wpdb->get_var($wpdb->prepare($count_sql, $count_where_values));
            }

            // Extract and validate orderby and order values
            $orderby = $orderby_raw !== null ? sanitize_text_field((string) $orderby_raw) : 'id';
            $order   = $order_raw !== null ? sanitize_text_field((string) $order_raw) : 'desc';

            // Get items
            $limit  = absint($per_page);
            $offset = absint(($current_page - 1) * $per_page);
            // Validate orderby/direction using strict whitelist approach
            $allowed_cols = array(
                'id' => 'id',
                'form_title' => 'form_title',
                'status' => 'status',
                'created_at' => 'created_at',
                'updated_at' => 'updated_at'
            );
            
            $safe_orderby = isset($allowed_cols[$orderby]) ? $allowed_cols[$orderby] : 'id';
            $safe_direction = $order && strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
            $like = '%' . $wpdb->esc_like($search) . '%';
            
            // Build WHERE clause
            $where_conditions = array();
            $where_values = array();
            
            // Search condition
            if (!empty($search)) {
                $where_conditions[] = 'form_title LIKE %s';
                $where_values[] = $like;
            }
            
            // Status condition
            if (!empty($status)) {
                $where_conditions[] = 'status = %s';
                $where_values[] = $status;
            }
            
            $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
            
            // Build SQL with proper prepared statements
            $table_name = $wpdb->prefix . 'connect2form_forms';
            
            // Construct SQL query - ORDER BY columns cannot be prepared, so we validate them
            $sql = "SELECT * FROM `{$table_name}` {$where_clause} ORDER BY `{$safe_orderby}` {$safe_direction} LIMIT %d OFFSET %d";
            
            // Prepare values array (only for WHERE clause and LIMIT/OFFSET)
            $prepare_values = array_merge($where_values, array($limit, $offset));
            
            // Use proper prepared statement for the query parameters
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- admin list table query; table name and ORDER BY are validated, parameters are properly prepared
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery -- admin list table query; caching not applicable for dynamic admin data
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- admin list table query; caching not applicable for dynamic admin data
            $this->items = $wpdb->get_results(
                $wpdb->prepare($sql, $prepare_values), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL is properly constructed with validated table names and column names, parameters are prepared
                ARRAY_A
            );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.NoCaching

            // Set up pagination args
            $this->set_pagination_args(array(
                'total_items' => $total_items,
                'per_page' => $per_page,
                'total_pages' => ceil($total_items / $per_page)
            ));
        }

        // Set up columns
        $this->_column_headers = array(
            $this->get_columns(),
            array(),
            $this->get_sortable_columns()
        );
    }

    /**
     * Get columns
     */
    public function get_columns() {
        return array(
            'cb' => '<input type="checkbox" />',
            'id' => __('ID', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'form_title' => __('Form Title', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'shortcode' => __('Shortcode', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'status' => __('Status', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'created_at' => __('Created', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'updated_at' => __('Last Modified', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
        );
    }

    /**
     * Column form_title
     */
    public function column_form_title($item) {
        $actions = array(
            'edit' => sprintf(
                '<a href="%s">%s</a>',
                esc_url(admin_url('admin.php?page=connect2form&action=edit&id=' . $item['id'])),
                esc_html__('Edit', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
            ),
            'duplicate' => sprintf(
                '<a href="%s" class="duplicate-form" data-form-id="%d">%s</a>',
                '#',
                esc_attr($item['id']),
                esc_html__('Duplicate', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
            ),
            'preview' => sprintf(
                '<a href="%s" target="_blank">%s</a>',
                esc_url(admin_url('admin.php?page=connect2form&action=preview&id=' . $item['id'])),
                esc_html__('Preview', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
            ),
            'export' => sprintf(
                '<a href="#" class="export-form-btn" data-form-id="%d" data-form-title="%s">%s</a>',
                esc_attr($item['id']),
                esc_attr($item['form_title']),
                esc_html__('Export', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
            ),
            'delete' => sprintf(
                '<a href="#" class="submitdelete delete-form-ajax" data-form-id="%d">%s</a>',
                esc_attr($item['id']),
                esc_html__('Delete', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
            )
        );

        return sprintf(
            '<strong><a href="%1$s">%2$s</a></strong> %3$s',
            esc_url(admin_url('admin.php?page=connect2form&action=edit&id=' . $item['id'])),
            esc_html($item['form_title']),
            $this->row_actions($actions)
        );
    }

    /**
     * Column shortcode
     */
    public function column_shortcode($item) {
        return sprintf(
            '<code>[connect2form id="%d"]</code>',
            esc_attr($item['id'])
        );
    }

    /**
     * Column status
     */
    public function column_status($item) {
        // Get the actual status value
        $status = isset($item['status']) ? sanitize_text_field($item['status']) : 'inactive';
        
        // Map status to label
        $status_labels = array(
            'active' => __('Active', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'inactive' => __('Inactive', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'draft' => __('Draft', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
        );
        
        $label = isset($status_labels[$status]) ? $status_labels[$status] : __('Unknown', 'connect2form-advanced-contact-form-builder-with-marketing-tools');
        
        return sprintf(
            '<span class="form-status form-status-%s">%s</span>',
            esc_attr($status),
            esc_html($label)
        );
    }

    /**
     * Column created_at
     */
    public function column_created_at($item) {
        return date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item['created_at']));
    }

    /**
     * Column updated_at
     */
    public function column_updated_at($item) {
        return date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item['updated_at']));
    }

    /**
     * Column default
     */
    public function column_default($item, $column_name) {
        return isset($item[$column_name]) ? esc_html($item[$column_name]) : '';
    }

    /**
     * Extra controls to be displayed between bulk actions and pagination
     */
    public function extra_tablenav($which) {
        if ($which === 'top') {
            // Status filter - reading display-only parameter, no nonce needed
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading display-only filter parameter
            $current_status = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
            ?>
            <div class="alignleft actions">
                <select name="status" id="status-filter">
                    <option value=""><?php esc_html_e('All Statuses', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
                    <option value="active" <?php selected($current_status, 'active'); ?>><?php esc_html_e('Active', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
                    <option value="draft" <?php selected($current_status, 'draft'); ?>><?php esc_html_e('Draft', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
                </select>
                <input type="submit" name="filter_action" id="status-query-submit" class="button" value="<?php esc_attr_e('Filter', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>">
            </div>
            <?php
        }
    }

    /**
     * Get views for the table
     */
    public function get_views() {
        $views = array();
        // Reading display-only parameter for view highlighting, no nonce needed
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading display-only filter parameter
        $current = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
        
        // All forms
        $class = empty($current) ? ' class="current"' : '';
        $views['all'] = '<a href="' . esc_url(admin_url('admin.php?page=connect2form')) . '"' . $class . '>' . __('All', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</a>';
        
        // Active forms
        $class = ($current === 'active') ? ' class="current"' : '';
        $views['active'] = '<a href="' . esc_url(admin_url('admin.php?page=connect2form&status=active')) . '"' . $class . '>' . __('Active', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</a>';
        
        // Draft forms
        $class = ($current === 'draft') ? ' class="current"' : '';
        $views['draft'] = '<a href="' . esc_url(admin_url('admin.php?page=connect2form&status=draft')) . '"' . $class . '>' . __('Draft', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</a>';
        
        return $views;
    }

    /**
     * Column checkbox
     */
    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="form[]" value="%s" />',
            esc_attr($item['id'])
        );
    }

    /**
     * Get sortable columns
     */
    public function get_sortable_columns() {
        return array(
            'id' => array('id', true),
            'form_title' => array('form_title', false),
            'status' => array('status', false),
            'created_at' => array('created_at', false),
            'updated_at' => array('updated_at', false)
        );
    }

    /**
     * Get bulk actions
     */
    public function get_bulk_actions() {
        return array(
            'delete' => __('Delete', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
        );
    }

    public function process_bulk_action() {
        // Bulk actions are now handled via AJAX in admin.js
        // This method is kept for compatibility but doesn't process bulk deletes
        return;
    }
}