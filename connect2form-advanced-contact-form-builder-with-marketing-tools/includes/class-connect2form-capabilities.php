<?php
/**
 * Connect2Form Capabilities Manager
 *
 * Handles granular permission system for the Connect2Form plugin
 *
 * @package Connect2Form
 * @since 2.0.0
 */

if (!defined('WPINC')) {
    die;
}

class Connect2Form_Capabilities {
    
    /**
     * Initialize capabilities system
     */
    public function __construct() {
        add_action('init', array($this, 'add_custom_capabilities'));
        add_action('admin_init', array($this, 'ensure_capabilities_exist'));
    }
    
    /**
     * Define custom capabilities
     */
    public function get_custom_capabilities() {
        return array(
            // Form management capabilities
            'connect2form_create_forms' => __('Create Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'connect2form_edit_forms' => __('Edit Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'connect2form_delete_forms' => __('Delete Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'connect2form_view_forms' => __('View Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            
            // Submission management capabilities
            'connect2form_view_submissions' => __('View Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'connect2form_delete_submissions' => __('Delete Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'connect2form_export_submissions' => __('Export Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            
            // Settings management capabilities
            'connect2form_manage_settings' => __('Manage Settings', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'connect2form_manage_integrations' => __('Manage Integrations', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            
            // Maintenance capabilities
            'connect2form_maintenance' => __('Perform Maintenance', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'connect2form_backup_data' => __('Backup Data', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
        );
    }
    
    /**
     * Add custom capabilities to roles
     */
    public function add_custom_capabilities() {
        $capabilities = $this->get_custom_capabilities();
        
        // Add capabilities to administrator role
        $admin_role = get_role('administrator');
        if ($admin_role) {
            foreach ($capabilities as $capability => $description) {
                $admin_role->add_cap($capability);
            }
        }
        
        // Add limited capabilities to editor role
        $editor_role = get_role('editor');
        if ($editor_role) {
            $editor_role->add_cap('connect2form_create_forms');
            $editor_role->add_cap('connect2form_edit_forms');
            $editor_role->add_cap('connect2form_view_forms');
            $editor_role->add_cap('connect2form_view_submissions');
        }
        
        // Add view-only capabilities to author role
        $author_role = get_role('author');
        if ($author_role) {
            $author_role->add_cap('connect2form_view_forms');
            $author_role->add_cap('connect2form_view_submissions');
        }
    }
    
    /**
     * Ensure capabilities exist (for existing installations)
     */
    public function ensure_capabilities_exist() {
        $capabilities = $this->get_custom_capabilities();
        $admin_role = get_role('administrator');
        
        if ($admin_role) {
            foreach ($capabilities as $capability => $description) {
                if (!$admin_role->has_cap($capability)) {
                    $admin_role->add_cap($capability);
                }
            }
        }
    }
    
    /**
     * Check if current user has specific capability
     */
    public static function current_user_can($capability) {
        if (!current_user_can($capability)) {
            $message = sprintf(
                // translators: %s is the required capability name
                __('You do not have permission to perform this action. Required capability: %s', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                $capability
            );
            
            if (wp_doing_ajax()) {
                wp_send_json_error(array(
                    'message' => esc_html($message),
                    'code' => 'insufficient_permissions'
                ));
            } else {
                wp_die(esc_html($message), esc_html__('Permission Denied', 'connect2form-advanced-contact-form-builder-with-marketing-tools'), array('response' => 403));
            }
        }
        return true;
    }
    
    /**
     * Get user's Connect2Form capabilities
     */
    public static function get_user_capabilities($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $user = get_user_by('id', $user_id);
        if (!$user) {
            return array();
        }
        
        $capabilities = array();
        $custom_capabilities = (new self())->get_custom_capabilities();
        
        foreach ($custom_capabilities as $capability => $description) {
            if ($user->has_cap($capability)) {
                $capabilities[$capability] = $description;
            }
        }
        
        return $capabilities;
    }
    
    /**
     * Check if user can manage forms
     */
    public static function can_manage_forms($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        return user_can($user_id, 'connect2form_create_forms') || 
               user_can($user_id, 'connect2form_edit_forms') || 
               user_can($user_id, 'connect2form_delete_forms');
    }
    
    /**
     * Check if user can view submissions
     */
    public static function can_view_submissions($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        return user_can($user_id, 'connect2form_view_submissions');
    }
    
    /**
     * Check if user can manage settings
     */
    public static function can_manage_settings($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        return user_can($user_id, 'connect2form_manage_settings');
    }
    
    /**
     * Remove capabilities on plugin deactivation
     */
    public static function remove_capabilities() {
        $capabilities = (new self())->get_custom_capabilities();
        
        // Remove from all roles
        $roles = array('administrator', 'editor', 'author');
        foreach ($roles as $role_name) {
            $role = get_role($role_name);
            if ($role) {
                foreach ($capabilities as $capability => $description) {
                    $role->remove_cap($capability);
                }
            }
        }
    }
}

// Initialize capabilities system
new Connect2Form_Capabilities();