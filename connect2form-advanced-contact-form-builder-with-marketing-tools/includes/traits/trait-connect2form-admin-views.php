<?php
/**
 * Connect2Form Admin Views Trait
 *
 * Contains all rendering and display methods for the admin interface
 *
 * @package Connect2Form
 * @since 1.0.0
 */

if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Trait for handling admin view rendering
 *
 * @since 1.0.0
 */
trait Connect2Form_Admin_Views {

    /**
     * Render the forms list page
     */
    public function render_forms_list_page() {
        // Check user permissions first.
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__('Sorry, you are not allowed to access this page.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') );
        }

        // Check if we're editing a form.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing for admin navigation
        if ( isset( $_GET['action'] ) && $_GET['action'] === 'edit' ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing for admin navigation
            $form_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
            $this->render_form_builder( $form_id );
            return;
        }

        // Check if we're previewing a form.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing for admin navigation
        if ( isset( $_GET['action'] ) && $_GET['action'] === 'preview' ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing for admin navigation
            $form_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
            $this->render_form_preview( $form_id );
            return;
        }

        // Ensure WordPress admin is loaded
        if ( ! function_exists( 'wp_list_table' ) ) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
        }
        
        // Include the list table class.
        require_once plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'includes/class-connect2form-forms-list-table.php';

        // Create an instance of our list table class.
        $forms_table = new Connect2Form_Forms_List_Table();
        $forms_table->prepare_items();

        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php esc_html_e('Contact Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></h1>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=connect2form-new-form' ) ); ?>" class="page-title-action"><?php esc_html_e('Add New', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></a>
            <button type="button" id="import-form-btn" class="page-title-action c2f-import-btn">
                <span class="dashicons dashicons-upload"></span> <?php esc_html_e('Import Form', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
            </button>

            <hr class="wp-header-end">

            <form method="post">
                <?php
                $forms_table->search_box( __('Search Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'), 'search_id' );
                $forms_table->display();
                ?>
            </form>
            
            <!-- Import Form Modal -->
            <div id="import-form-modal" class="c2f-modal">
                <div class="c2f-modal-content">
                    <div class="c2f-modal-header">
                        <h2>
                            <span class="dashicons dashicons-upload"></span>
                            <?php esc_html_e( 'Import Form', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                        </h2>
                        <button type="button" class="close-import-modal c2f-modal-close">&times;</button>
                    </div>
                    
                    <div class="c2f-modal-body">
                        <label>
                            <?php esc_html_e( 'Select JSON File:', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                        </label>
                        <input type="file" id="import-file-input" accept=".json">
                        <p class="description">
                            <?php esc_html_e( 'Upload a .json file exported from Connect2Form. The file will include form fields, settings, and optionally submissions.', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                        </p>
                    </div>
                    
                    <div class="c2f-modal-footer">
                        <button type="button" class="button close-import-modal">
                            <?php esc_html_e( 'Cancel', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                        </button>
                        <button type="button" id="execute-import-btn" class="button button-primary import">
                            <span class="dashicons dashicons-upload"></span>
                            <?php esc_html_e( 'Import Form', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Export Form Modal -->
            <div id="export-form-modal" class="c2f-modal">
                <div class="c2f-modal-content">
                    <div class="c2f-modal-header export">
                        <h2>
                            <span class="dashicons dashicons-download"></span>
                            <?php esc_html_e( 'Export Form', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                        </h2>
                        <button type="button" class="close-export-modal c2f-modal-close">&times;</button>
                    </div>
                    
                    <div class="c2f-modal-body">
                        <p>
                            <?php esc_html_e( 'Export', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>: <strong id="export-modal-form-title"></strong>
                        </p>
                        
                        <label>
                            <?php esc_html_e( 'Export Options:', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                        </label>
                        <div class="c2f-export-options">
                            <label class="c2f-export-option">
                                <input type="radio" name="include_submissions" value="no" checked>
                                <div>
                                    <strong><?php esc_html_e( 'Form Only', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></strong>
                                    <span><?php esc_html_e( 'Export form fields and settings only', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></span>
                                </div>
                            </label>
                            <label class="c2f-export-option">
                                <input type="radio" name="include_submissions" value="yes">
                                <div>
                                    <strong><?php esc_html_e( 'Form + Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></strong>
                                    <span><?php esc_html_e( 'Export form with all submission data', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?></span>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <div class="c2f-modal-footer">
                        <button type="button" class="button close-export-modal">
                            <?php esc_html_e( 'Cancel', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                        </button>
                        <button type="button" id="execute-export-form-btn" class="button button-primary">
                            <span class="dashicons dashicons-download"></span>
                            <?php esc_html_e( 'Export', 'connect2form-advanced-contact-form-builder-with-marketing-tools' ); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php

        // Localize admin script for forms list page.
        wp_localize_script( 'connect2form-admin', 'connect2formCF', array(
            'ajaxurl' => esc_url( admin_url( 'admin-ajax.php' ) ),
            'nonce' => wp_create_nonce( 'connect2form_nonce' ),
            'formDeleteNonce' => wp_create_nonce( 'connect2form_delete_form' ),
            'formBulkDeleteNonce' => wp_create_nonce( 'connect2form_bulk_delete_forms' ),
            'submissionDeleteNonce' => wp_create_nonce( 'connect2form_delete_submission' ),
            'submissionBulkDeleteNonce' => wp_create_nonce( 'connect2form_bulk_delete_submissions' ),
            'submissionBulkExportNonce' => wp_create_nonce( 'connect2form_bulk_export_submissions' ),
            'confirmDelete' => __('Are you sure you want to delete this form?', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'confirmDeleteSubmission' => __('Are you sure you want to delete this submission?', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'copiedText' => __('Copied!', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'previewUrl' => esc_url( admin_url( 'admin.php?page=connect2form&action=preview' ) ),
        ) );
    }

    /**
     * Render the form builder page
     */
    public function render_form_builder($form_id = null) {
        // If no form_id passed, check URL parameters with proper verification
        if (!$form_id && isset($_GET['id']) && is_admin() && current_user_can( 'manage_options' )) {
            // Verify nonce if present, or use admin referer check for navigation
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'connect2form_admin')) {
                $form_id = absint( wp_unslash( $_GET['id'] ) );
            } elseif (check_admin_referer('', '', false) || wp_get_referer()) {
                // Allow admin navigation from trusted admin pages
                $form_id = absint( wp_unslash( $_GET['id'] ) );
            }
        }
        
        // Auto-create draft form if this is a new form (no ID in URL)
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only parameter for internal routing
        if (!$form_id && !isset($_GET['draft_created'])) {
            $draft_id = $this->create_auto_draft_form();
            if ($draft_id) {
                // Use JavaScript redirect to avoid "headers already sent" error
                ?>
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Creating Draft Form...</title>
                    <style>
                        body {
                            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            height: 100vh;
                            margin: 0;
                            background: #f0f0f1;
                        }
                        .loading-container {
                            text-align: center;
                            padding: 40px;
                            background: #fff;
                            border-radius: 8px;
                            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                        }
                        .spinner {
                            border: 4px solid #f3f3f3;
                            border-top: 4px solid #2271b1;
                            border-radius: 50%;
                            width: 40px;
                            height: 40px;
                            animation: spin 1s linear infinite;
                            margin: 0 auto 20px;
                        }
                        @keyframes spin {
                            0% { transform: rotate(0deg); }
                            100% { transform: rotate(360deg); }
                        }
                        h2 {
                            margin: 0 0 10px;
                            color: #1d2327;
                        }
                        p {
                            margin: 0;
                            color: #646970;
                        }
                    </style>
                </head>
                <body>
                    <div class="loading-container">
                        <div class="spinner"></div>
                        <h2>Creating Draft Form...</h2>
                        <p>Please wait while we set up your new form.</p>
                    </div>
                    <script type="text/javascript">
                        setTimeout(function() {
                            window.location.href = <?php echo wp_json_encode( admin_url('admin.php?page=connect2form&action=edit&id=' . $draft_id . '&draft_created=1') ); ?>;
                        }, 500);
                    </script>
                </body>
                </html>
                <?php
                exit;
            }
        }
        
        $form = null;
        if ($form_id) {
            // Use service class instead of direct database call
            if (class_exists('\Connect2Form\Integrations\Core\Services\ServiceManager')) {
                $service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
                $form = $service_manager->forms()->get_form($form_id);
                

            } else {
                // Fallback to direct database call if service not available
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- fallback form query; service layer preferred but this is a fallback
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
        }
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php echo esc_html($form_id ? 'Edit Form' : 'Add New Form'); ?></h1>
            <hr class="wp-header-end">

            <div class="form-builder-header">
                <div class="form-title-section">
                    <input type="text" id="form-title" name="form_title" value="<?php echo esc_attr($form ? $form->form_title : ''); ?>" placeholder="Enter form title" class="regular-text">
                    <?php
                    $current_status = $form && isset($form->status) ? $form->status : 'draft';
                    $status_class = 'form-status-badge status-' . esc_attr($current_status);
                    $status_labels = array(
                        'draft' => __('Draft', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                        'active' => __('Published', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                        'inactive' => __('Inactive', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                    );
                    $status_label = isset($status_labels[$current_status]) ? $status_labels[$current_status] : ucfirst($current_status);
                    ?>
                    <span class="<?php echo esc_attr($status_class); ?>" id="form-status-badge" data-status="<?php echo esc_attr($current_status); ?>">
                        <?php echo esc_html($status_label); ?>
                    </span>
                </div>
                <div class="form-actions">
                    <?php if ($current_status === 'draft'): ?>
                        <button type="button" class="button button-primary" id="save-form" data-action="publish">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <?php esc_html_e('Publish Form', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                        </button>
                        <button type="button" class="button button-secondary" id="save-draft-form" data-action="draft">
                            <span class="dashicons dashicons-edit"></span>
                            <?php esc_html_e('Save as Draft', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                        </button>
                    <?php else: ?>
                        <button type="button" class="button button-primary" id="save-form" data-action="update">
                            <span class="dashicons dashicons-update"></span>
                            <?php esc_html_e('Update Form', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                        </button>
                        <button type="button" class="button button-secondary" id="save-draft-form" data-action="draft">
                            <span class="dashicons dashicons-edit"></span>
                            <?php esc_html_e('Save as Draft', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="button button-secondary" id="preview-form">
                        <span class="dashicons dashicons-visibility"></span>
                        <?php esc_html_e('Preview', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                    </button>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=connect2form')); ?>" class="button">
                        <?php esc_html_e('Cancel', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                    </a>
                </div>
            </div>
            <div id="form-notification" class="connect2form-notice"></div>
            <div class="form-builder-vertical-layout" id="form-builder" data-form-id="<?php echo esc_attr($form_id ? $form_id : 0); ?>">
                <div class="form-builder-tabs">
                    <button type="button" class="tab-link active" data-tab="fields-tab">
                        <span class="dashicons dashicons-editor-table"></span> Fields
                    </button>
                    <button type="button" class="tab-link" data-tab="email-tab">
                        <span class="dashicons dashicons-email-alt"></span> Email Notifications
                    </button>
                    <button type="button" class="tab-link" data-tab="messages-tab">
                        <span class="dashicons dashicons-format-chat"></span> Messages
                    </button>
                    <button type="button" class="tab-link" data-tab="integration-tab">
                        <span class="dashicons dashicons-admin-plugins"></span> Integration
                    </button>
                </div>
                <div class="form-builder-tab-contents">
                    <div class="form-builder-tab-content fields-tab active">
                        <div class="form-builder-fields-layout">
                            <div class="form-fields-container">
                                <div class="form-fields" id="form-fields">
                                    <?php
                                    if ($form && !empty($form->fields)) {
                                        $fields = is_array($form->fields) ? $form->fields : array();
                                        // Sort fields by order property to ensure correct display order
                                        if (!empty($fields)) {
                                            usort($fields, function($a, $b) {
                                                $order_a = isset($a['order']) ? intval($a['order']) : 999999;
                                                $order_b = isset($b['order']) ? intval($b['order']) : 999999;
                                                return $order_a - $order_b;
                                            });
                                        }
                                        foreach ($fields as $field) {
                                            $this->render_field_preview($field);
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="form-fields-sidebar">
                                <div class="field-types">
                                    <h3><?php echo esc_html__('Field Types', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></h3>
                                    <p class="c2f-field-requirement-notice">
                                        <strong><?php echo esc_html__('Note:', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></strong> <?php echo esc_html__('Every form must have at least one Email field.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                                    </p>
                                    <div class="field-type-list">
                                        <?php
                                        $field_types = array(
                                            'text' => array(
                                                'label' => __('Textbox', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-editor-textcolor',
                                                'settings' => array('label', 'placeholder', 'required', 'validation')
                                            ),
                                            'textarea' => array(
                                                'label' => __('Textarea', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-editor-paragraph'
                                            ),
                                            'email' => array(
                                                'label' => __('Email', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-email'
                                            ),
                                            /* 'number' => array(
                                                'label' => __('Number', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-calculator'
                                            ), */
                                            'date' => array(
                                                'label' => __('Date', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-calendar-alt'
                                            ),
                                            'phone' => array(
                                                'label' => __('Phone Number', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-phone'
                                            ),
                                            'select' => array(
                                                'label' => __('Drop Down', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-arrow-down-alt2'
                                            ),
                                            'radio' => array(
                                                'label' => __('Radio Buttons', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-marker'
                                            ),
                                            'checkbox' => array(
                                                'label' => __('Checkboxes', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-yes'
                                            ),
                                            'file' => array(
                                                'label' => __('File Upload', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-upload'
                                            ),
                                            'utm' => array(
                                                'label' => __('UTM Tracking', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-chart-line'
                                            ),
                                            'captcha' => array(
                                                'label' => __('reCAPTCHA', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-shield'
                                            ),
                                            'consent' => array(
                                                'label' => __('Consent', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                                                'icon' => 'dashicons-yes-alt',
                                                'settings' => array('label', 'consent_text', 'required', 'validation')
                                            )
                                        );

                                        foreach ($field_types as $type => $field) {
                                            ?>
                                            <div class="field-type" data-type="<?php echo esc_attr($type); ?>">
                                                <span class="dashicons <?php echo esc_attr($field['icon']); ?>"></span>
                                                <span class="field-type-label"><?php echo esc_html($field['label']); ?></span>
                                                <?php if ($type === 'email'): ?>
                                                    <span class="field-required-badge">REQUIRED</span>
                                                <?php endif; ?>
                                            </div>
                                            <?php
                                        }
                                        ?>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                    <div class="form-builder-tab-content email-tab">
                        <h3>Email Notifications</h3>
                        <div id="email-notifications-list"></div>
                        <button type="button" class="button" id="add-email-notification">Add Notification</button>
                        <div id="email-notification-editor"></div>
                        
                        <!-- Auto-Responder Section -->
                        <div class="auto-responder-section" style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd;">
                            <h3>Auto-Responder</h3>
                            <div class="auto-responder-settings">
                                <label>
                                    <input type="checkbox" id="enable-auto-responder" <?php checked($this->get_form_setting($form, 'auto_responder_enabled', false), true); ?>>
                                    Enable Auto-Responder
                                </label>
                                <p class="description">Send an automatic reply to users who submit the form.</p>
                                
                                <div id="auto-responder-config" style="margin-top: 20px; <?php echo $this->get_form_setting($form, 'auto_responder_enabled', false) ? '' : 'display: none;'; ?>">
                                    <div class="auto-responder-field">
                                        <label for="auto-responder-subject">Subject:</label>
                                        <input type="text" id="auto-responder-subject" class="widefat" value="<?php echo esc_attr($this->get_form_setting($form, 'auto_responder_subject', 'Thank you for your submission')); ?>" placeholder="Thank you for your submission">
                                        <p class="description">Subject line for the auto-responder email.</p>
                                    </div>
                                    
                        <div class="auto-responder-field">
                            <label for="auto-responder-format">Email Format:</label>
                            <div class="email-format-options">
                                <label><input type="radio" name="auto-responder-format" value="html" <?php checked($this->get_form_setting($form, 'auto_responder_format', 'html'), 'html'); ?>> Professional HTML Template</label>
                                <label><input type="radio" name="auto-responder-format" value="plain" <?php checked($this->get_form_setting($form, 'auto_responder_format', 'html'), 'plain'); ?>> Plain Text</label>
                            </div>
                            <p class="description">Choose how you want the auto-responder email to be formatted.</p>
                        </div>
                                    
                                    <div class="auto-responder-field">
                                        <label for="auto-responder-message">Message:</label>
                                        <div id="auto-responder-merge-tags" class="merge-tags-container"></div>
                                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Auto-responder message contains HTML templates that need to be preserved ?>
                                        <textarea id="auto-responder-message" class="widefat" rows="8" placeholder="Enter your auto-responder message here..."><?php echo esc_textarea($this->get_form_setting($form, 'auto_responder_message', '')); ?></textarea>
                                        <p class="description">Enter your auto-responder message. Use merge tags like {Name}, {Email}, etc.</p>
                                        
                                        <div class="message-actions" style="margin-top: 10px;">
                                            <button type="button" class="button" id="insert-auto-responder-template">Insert Professional Template</button>
                                            <button type="button" class="button" id="insert-auto-responder-plain-template">Insert Plain Text Template</button>
                                            <button type="button" class="button" id="insert-auto-responder-subject">Insert Default Subject</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-builder-tab-content messages-tab">
                        <h3>Form Messages</h3>
                        <div class="messages-settings">
                            <div class="message-setting">
                                <label for="error-message">Error Message</label>
                                <textarea id="error-message" class="widefat" rows="3" placeholder="Please fix the errors below and try again."><?php echo esc_textarea($this->get_form_setting($form, 'error_message', '')); ?></textarea>
                                <p class="description">Message displayed when there are validation errors.</p>
                            </div>
                            
                            <div class="message-setting">
                                <label for="submit-button-text">Submit Button Text</label>
                                <input type="text" id="submit-button-text" class="widefat" value="<?php echo esc_attr($this->get_form_setting($form, 'submit_text', 'Submit')); ?>" placeholder="Submit">
                                <p class="description">Text displayed on the submit button.</p>
                            </div>
                            
                            <div class="message-setting">
                                <label for="required-field-message">Required Field Message</label>
                                <input type="text" id="required-field-message" class="widefat" value="<?php echo esc_attr($this->get_form_setting($form, 'required_message', 'This field is required.')); ?>" placeholder="This field is required.">
                                <p class="description">Message displayed for required fields that are not filled.</p>
                            </div>
                            
                            <div class="message-setting">
                                <label for="redirect-type">After Submission Action</label>
                                <select id="redirect-type" class="widefat">
                                    <option value="message" <?php selected($this->get_form_setting($form, 'redirect_type', 'message'), 'message'); ?>><?php echo esc_html__('Show Thank You Message', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
                                    <option value="redirect" <?php selected($this->get_form_setting($form, 'redirect_type', 'message'), 'redirect'); ?>><?php echo esc_html__('Redirect to URL', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></option>
                                </select>
                                <p class="description">Choose what happens after successful form submission.</p>
                            </div>
                            
                            <div class="message-setting" id="thank-you-message-container">
                                <label for="thank-you-message">Thank You Message</label>
                                <textarea id="thank-you-message" class="widefat" rows="5" placeholder="Thank you for your submission! We'll get back to you soon."><?php echo esc_textarea($this->get_form_setting($form, 'thank_you_message', '')); ?></textarea>
                                <p class="description">Message displayed after successful form submission (when "Show Thank You Message" is selected).</p>
                            </div>
                            
                            <div class="message-setting" id="redirect-url-container">
                                <label for="redirect-url">Redirect URL</label>
                                <div class="c2f-redirect-url-row">
                                    <input type="url" id="redirect-url" class="widefat" value="<?php echo esc_attr($this->get_form_setting($form, 'redirect_url', '')); ?>" placeholder="https://example.com/thank-you">
                                    <button type="button" class="button" id="select-page-btn">
                                        <span class="dashicons dashicons-admin-page"></span> Select Page
                                    </button>
                                </div>
                                <p class="description">Enter URL or select an internal page/post to redirect after successful form submission.</p>
                                
                                <div class="c2f-redirect-open-tab">
                                    <label>
                                        <input type="checkbox" id="redirect-new-tab" <?php checked($this->get_form_setting($form, 'redirect_new_tab', false), true); ?>>
                                        Open redirect in new tab
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-builder-tab-content integration-tab">
                        <h3>Form Integration</h3>
                        <div class="integration-settings">

                        <!-- Integration System -->

                        <?php 
                        // Check if integrations plugin is active and has the template
                        $integrations_plugin_path = WP_PLUGIN_DIR . '/connect2form-integrations/';
                        $integration_template_path = $integrations_plugin_path . 'templates/integration-section.php';
                        
                        // Debug: Log template path checks

                        
                        if (defined('CONNECT2FORM_INTEGRATIONS_DIR') && file_exists(CONNECT2FORM_INTEGRATIONS_DIR . 'templates/integration-section.php')): 
                            // Use the constant if available
                            $integration_template_path = CONNECT2FORM_INTEGRATIONS_DIR . 'templates/integration-section.php';

                        endif;
                        
                        if (file_exists($integration_template_path)): 

                            
                            // Force initialize the integrations plugin if it's not already loaded
                            if (defined('CONNECT2FORM_INTEGRATIONS_DIR') && class_exists('Connect2Form\\Integrations\\Core\\Plugin')) {

                                Connect2Form\Integrations\Core\Plugin::getInstance();
                            } else {

                            }
                            
                            // Set form ID for the integration templates
                            $GLOBALS['connect2form_current_form_id'] = $form_id;
                            
                            // Include the integration section template
                            include $integration_template_path;
                        else: 

                        ?>

<!-- Fallback if integrations addon not available -->

<div class="integration-setting">

    <h4>Third-party Integrations</h4>

    <p class="description">Install the Integrations Manager addon to connect with Mailchimp, HubSpot, and other services.</p>

</div>

<?php endif; ?>



<?php

// Hook for addon integrations to inject their UI

do_action('connect2form_render_additional_integrations', $form_id, $form);

?>
                            <div class="integration-setting">
                                <h4>Shortcode</h4>
                                <div class="shortcode-display">
                                    <code id="form-shortcode">[connect2form id="<?php echo esc_attr($form_id ? $form_id : 'FORM_ID'); ?>"]</code>
                                    <button type="button" class="button copy-shortcode" data-clipboard-target="#form-shortcode">
                                        <span class="dashicons dashicons-clipboard"></span> Copy
                                    </button>
                                </div>
                                <p class="description">Use this shortcode to display the form on any page or post.</p>
                            </div>
                            
                            <div class="integration-setting">
                                <h4>PHP Code</h4>
                                <div class="php-code-display">
                                    <code id="form-php-code">&lt;?php echo do_shortcode('[connect2form id="<?php echo esc_attr($form_id ? $form_id : 'FORM_ID'); ?>"]'); ?&gt;</code>
                                    <button type="button" class="button copy-php-code" data-clipboard-target="#form-php-code">
                                        <span class="dashicons dashicons-clipboard"></span> Copy
                                    </button>
                                </div>
                                <p class="description">Use this PHP code to display the form in your theme files.</p>
                            </div>
                            
                            <div class="integration-setting">
                                <h4>Form Settings</h4>
                                <div class="form-options">
                                    <label>
                                        <input type="checkbox" id="enable-ajax" <?php checked($this->get_form_setting($form, 'enable_ajax', true)); ?>>
                                        Enable AJAX submission
                                    </label>
                                    <p class="description">Submit form without page reload.</p>
                                    
                                    <label>
                                        <input type="checkbox" id="enable-scroll-to-error" <?php checked($this->get_form_setting($form, 'scroll_to_error', true)); ?>>
                                        Scroll to error on validation failure
                                    </label>
                                    <p class="description">Automatically scroll to the first error field.</p>
                                    
                                    <label>
                                        <input type="checkbox" id="enable-honeypot" <?php checked($this->get_form_setting($form, 'enable_honeypot', true)); ?>>
                                        Enable honeypot protection
                                    </label>
                                    <p class="description">Add hidden field to prevent spam bots.</p>
                                </div>
                            </div>


                        </div>
                    </div>
                </div>
            </div>
        </div>
        

        
        <!-- Tab functionality is now handled cleanly by form-builder.js -->
        <?php
        
        // Localize admin script
        wp_localize_script('connect2form-admin', 'connect2formCF', array(
            'ajaxurl' => esc_url(admin_url('admin-ajax.php')),
            'nonce' => wp_create_nonce('connect2form_nonce'),
            'formDeleteNonce' => wp_create_nonce('connect2form_delete_form'),
            'formBulkDeleteNonce' => wp_create_nonce('connect2form_bulk_delete_forms'),
            'submissionDeleteNonce' => wp_create_nonce('connect2form_delete_submission'),
            'submissionBulkDeleteNonce' => wp_create_nonce('connect2form_bulk_delete_submissions'),
            'submissionBulkExportNonce' => wp_create_nonce('connect2form_bulk_export_submissions'),
            'confirmDelete' => __('Are you sure you want to delete this form?', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'confirmDeleteSubmission' => __('Are you sure you want to delete this submission?', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'copiedText' => __('Copied!', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'previewUrl' => esc_url(admin_url('admin.php?page=connect2form&action=preview'))
        ));
        
        // Initialize form builder JavaScript
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Ensure form builder is initialized
            if (typeof window.connect2formFormBuilderLoaded !== 'undefined' && window.connect2formFormBuilderLoaded) {
                // Form builder script is loaded, trigger initialization
                console.log('Form builder script loaded, checking for initialization...');
                
                // The functions are defined inside the form-builder.js document ready function
                // So we need to trigger them manually
                setTimeout(function() {
                    // Try to initialize tabs
                    var $tabLinks = $('.tab-link');
                    var $tabContents = $('.form-builder-tab-content');
                    
                    if ($tabLinks.length > 0 && $tabContents.length > 0) {
                        console.log('Found tab elements, initializing...');
                        
                        // Initialize tab functionality manually
                        $tabLinks.off('click.tabswitch').on('click.tabswitch', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            
                            var $this = $(this);
                            var tab = $this.data('tab');
                            
                            if (!tab) {
                                console.error('No tab data attribute found');
                                return false;
                            }
                            
                            // Remove active state from all tabs
                            $('.tab-link').removeClass('active');
                            $this.addClass('active');
                            
                            // Hide all tab content panels
                            $('.form-builder-tab-content').removeClass('active').hide();
                            
                            // Show the target tab
                            var $targetTab = $('.form-builder-tab-content.' + tab);
                            if ($targetTab.length > 0) {
                                $targetTab.addClass('active').show();
                            }
                            
                            return false;
                        });
                        
                        // Initialize default tab state
                        var $activeTab = $('.tab-link.active');
                        if ($activeTab.length > 0) {
                            var activeTabName = $activeTab.data('tab');
                            if (activeTabName) {
                                $('.form-builder-tab-content').hide().removeClass('active');
                                $('.form-builder-tab-content.' + activeTabName).show().addClass('active');
                            }
                        } else {
                            // Default to first tab if none is active
                            var $firstTab = $('.tab-link').first();
                            if ($firstTab.length > 0) {
                                $firstTab.addClass('active');
                                var firstTabName = $firstTab.data('tab');
                                if (firstTabName) {
                                    $('.form-builder-tab-content').hide().removeClass('active');
                                    $('.form-builder-tab-content.' + firstTabName).show().addClass('active');
                                }
                            }
                        }
                        
                        console.log('Tab functionality initialized');
                    } else {
                        console.log('No tab elements found');
                    }
                }, 500);
            } else {
                console.log('Form builder script not loaded yet');
            }
        });
        </script>
        <?php
    }

    /**
     * Render a field preview
     */
    private function render_field_preview($field) {
        $field_id = $field['id'] ?? uniqid('field_');
        $field_type = $field['type'] ?? 'text';
        $field_label = $field['label'] ?? '';
        $field_required = isset($field['required']) ? (bool)$field['required'] : false;
        $field_placeholder = $field['placeholder'] ?? '';
        $field_description = $field['description'] ?? '';
        $field_options = $field['options'] ?? [];
        $field_validation = $field['validation'] ?? [];
        $field_conditional = $field['conditional'] ?? null;
        $field_advanced = $field['advanced'] ?? [];
        ?>
        <div class="form-field" data-field-id="<?php echo esc_attr($field_id); ?>" data-field-type="<?php echo esc_attr($field_type); ?>" data-field-data='<?php echo esc_attr(wp_json_encode($field)); ?>'>
            <div class="field-header">
                <span class="field-label"><?php echo esc_html($field_label); ?></span>
                <div class="field-actions">
                    <button type="button" class="edit-field" title="Edit Field">
                        <span class="dashicons dashicons-edit"></span>
                    </button>
                    <button type="button" class="delete-field" title="Delete Field">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            </div>
            <div class="field-preview">
                <?php
                switch ($field_type) {
                    case 'text':
                    case 'email':
                    case 'number':
                    case 'date':
                    case 'phone':
                        ?>
                        <label>
                            <?php echo esc_html($field_label); ?>
                            <?php if ($field_required): ?>
                                <span class="required">*</span>
                            <?php endif; ?>
                        </label>
                        <input type="<?php echo esc_attr($field_type); ?>" 
                               placeholder="<?php echo esc_attr($field_placeholder); ?>"
                               <?php if ($field_required): ?>required<?php endif; ?>
                               <?php if ($field_type === 'phone'): ?>pattern="[0-9\+\-\(\)\s]+" title="Please enter a valid phone number"<?php endif; ?>>
                        <?php if ($field_description): ?>
                            <p class="description"><?php echo esc_html($field_description); ?></p>
                        <?php endif;
                        break;

                    case 'textarea':
                        ?>
                        <label>
                            <?php echo esc_html($field_label); ?>
                            <?php if ($field_required): ?>
                                <span class="required">*</span>
                            <?php endif; ?>
                        </label>
                        <textarea placeholder="<?php echo esc_attr($field_placeholder); ?>"
                                  <?php if ($field_required): ?>required<?php endif; ?>></textarea>
                        <?php if ($field_description): ?>
                            <p class="description"><?php echo esc_html($field_description); ?></p>
                        <?php endif;
                        break;

                    case 'select':
                        ?>
                        <label>
                            <?php echo esc_html($field_label); ?>
                            <?php if ($field_required): ?>
                                <span class="required">*</span>
                            <?php endif; ?>
                        </label>
                        <select <?php if ($field_required): ?>required<?php endif; ?>>
                            <option value=""><?php echo esc_html($field_placeholder); ?></option>
                            <?php foreach ($field_options as $option): ?>
                                <?php
                                // Handle both string options and object options
                                if (is_string($option)) {
                                    $option_value = $option;
                                    $option_label = $option;
                                } else {
                                    $option_value = $option['value'] ?? $option;
                                    $option_label = $option['label'] ?? $option_value;
                                }
                                ?>
                                <option value="<?php echo esc_attr($option_value); ?>">
                                    <?php echo esc_html($option_label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($field_description): ?>
                            <p class="description"><?php echo esc_html($field_description); ?></p>
                        <?php endif;
                        break;

                    case 'radio':
                        ?>
                        <label>
                            <?php echo esc_html($field_label); ?>
                            <?php if ($field_required): ?>
                                <span class="required">*</span>
                            <?php endif; ?>
                        </label>
                        <?php foreach ($field_options as $option): ?>
                            <?php
                            // Handle both string options and object options
                            if (is_string($option)) {
                                $option_value = $option;
                                $option_label = $option;
                            } else {
                                $option_value = $option['value'] ?? $option;
                                $option_label = $option['label'] ?? $option_value;
                            }
                            ?>
                            <label class="radio-option">
                                <input type="radio" 
                                       name="<?php echo esc_attr($field_id); ?>"
                                       value="<?php echo esc_attr($option_value); ?>"
                                       <?php if ($field_required): ?>required<?php endif; ?>>
                                <?php echo esc_html($option_label); ?>
                            </label>
                        <?php endforeach; ?>
                        <?php if ($field_description): ?>
                            <p class="description"><?php echo esc_html($field_description); ?></p>
                        <?php endif;
                        break;

                    case 'checkbox':
                        ?>
                        <label>
                            <?php echo esc_html($field_label); ?>
                            <?php if ($field_required): ?>
                                <span class="required">*</span>
                            <?php endif; ?>
                        </label>
                        <?php foreach ($field_options as $option): ?>
                            <?php
                            // Handle both string options and object options
                            if (is_string($option)) {
                                $option_value = $option;
                                $option_label = $option;
                            } else {
                                $option_value = $option['value'] ?? $option;
                                $option_label = $option['label'] ?? $option_value;
                            }
                            ?>
                            <label class="checkbox-option">
                                <input type="checkbox" 
                                       name="<?php echo esc_attr($field_id); ?>[]"
                                       value="<?php echo esc_attr($option_value); ?>"
                                       <?php if ($field_required): ?>required<?php endif; ?>>
                                <?php echo esc_html($option_label); ?>
                            </label>
                        <?php endforeach; ?>
                        <?php if ($field_description): ?>
                            <p class="description"><?php echo esc_html($field_description); ?></p>
                        <?php endif;
                        break;

                    case 'file':
                        ?>
                        <label>
                            <?php echo esc_html($field_label); ?>
                            <?php if ($field_required): ?>
                                <span class="required">*</span>
                            <?php endif; ?>
                        </label>
                        <input type="file" <?php if ($field_required): ?>required<?php endif; ?>>
                        <?php if ($field_description): ?>
                            <p class="description"><?php echo esc_html($field_description); ?></p>
                        <?php endif;
                        break;

                    case 'consent':
                        $consent_text = $field['consent_text'] ?? 'I agree to the terms and conditions';
                        ?>
                        <div class="consent-field">
                            <label class="consent-label">
                                <input type="checkbox" 
                                       name="<?php echo esc_attr($field_id); ?>" 
                                       value="1"
                                       <?php if ($field_required): ?>required<?php endif; ?>>
                                <span class="consent-text"><?php echo wp_kses_post($consent_text); ?></span>
                            </label>
                            <?php if ($field_description): ?>
                                <p class="description"><?php echo esc_html($field_description); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php
                        break;
                }
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render submissions page
     */
    public function render_submissions_page() {
        // Check if we're viewing a specific submission with nonce verification
        if (isset($_GET['action']) && $_GET['action'] === 'view') {
            $submission_id = 0;
            if (isset($_GET['id']) && is_admin() && current_user_can( 'manage_options' )) {
                // Verify nonce if present, or use admin referer check
                if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'connect2form_admin')) {
                    $submission_id = intval($_GET['id']);
                } elseif (wp_get_referer()) {
                    // Allow from trusted admin referer
                    $submission_id = intval($_GET['id']);
                }
            }
            $this->render_submission_view($submission_id);
            return;
        }

        // Include the list table class
        require_once plugin_dir_path(dirname(dirname(__FILE__))) . 'includes/class-connect2form-submissions-list-table.php';

        // Don't set form_id here - let the list table handle it
        // This allows the table to properly read from $_GET['form_id']
        $submissions_table = new Connect2Form_Submissions_List_Table();
        
        $submissions_table->prepare_items();

        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php esc_html_e('Form Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></h1>
            <hr class="wp-header-end">

            <div class="notice notice-warning">
                <p><?php echo wp_kses_post(__('&lt;strong&gt;Note:&lt;/strong&gt; The submissions table displays only the first 4 form fields for better readability. To view all field data, click on the "View" action for individual submissions.', 'connect2form-advanced-contact-form-builder-with-marketing-tools')); ?></p>
            </div>

            <form method="post">
                <?php wp_nonce_field('bulk-submissions'); ?>
                <?php
                $submissions_table->search_box(__('Search Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'), 'search_id');
                $submissions_table->display();
                ?>
            </form>
        </div>
        <?php

        // Localize admin script for submissions page
        wp_localize_script('connect2form-admin', 'connect2formCF', array(
            'ajaxurl' => esc_url(admin_url('admin-ajax.php')),
            'nonce' => wp_create_nonce('connect2form_nonce'),
            'formDeleteNonce' => wp_create_nonce('connect2form_delete_form'),
            'formBulkDeleteNonce' => wp_create_nonce('connect2form_bulk_delete_forms'),
            'submissionDeleteNonce' => wp_create_nonce('connect2form_delete_submission'),
            'submissionBulkDeleteNonce' => wp_create_nonce('connect2form_bulk_delete_submissions'),
            'submissionBulkExportNonce' => wp_create_nonce('connect2form_bulk_export_submissions'),
            'confirmDelete' => __('Are you sure you want to delete this form?', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'confirmDeleteSubmission' => __('Are you sure you want to delete this submission?', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'copiedText' => __('Copied!', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            'previewUrl' => esc_url(admin_url('admin.php?page=connect2form&action=preview'))
        ));
    }

    /**
     * Render individual submission view
     */
    private function render_submission_view($submission_id) {
        // Use direct database call due to schema mismatch with ServiceManager
        // ServiceManager expects extended schema with utm_data column
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- submission query for admin display; direct access needed due to schema mismatch
        $submission = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}connect2form_submissions WHERE id = %d",
            $submission_id
        ));

        if (!$submission) {
            wp_die(esc_html__('Submission not found.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }

        // Get form data
        $form = $this->get_form($submission->form_id);
        if (!$form) {
            wp_die(esc_html__('Form not found.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }

        // Parse submission data
        if (is_string($submission->data)) {
            $submission_data = json_decode($submission->data, true);
        } else {
            $submission_data = is_array($submission->data) ? $submission->data : array();
        }
        if (!$submission_data) {
            $submission_data = array();
        }

        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">
                <?php echo esc_html(sprintf(
                    /* translators: %d: Submission ID number */
                    __('Submission #%d', 'connect2form-advanced-contact-form-builder-with-marketing-tools'), 
                    $submission_id
                )); ?>
            </h1>
                <a href="<?php echo esc_url(admin_url('admin.php?page=connect2form-submissions')); ?>" class="page-title-action">
                <?php esc_html_e('â† Back to Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
            </a>
            <hr class="wp-header-end">

            <div class="submission-details">
                <div class="submission-meta">
                    <h2><?php echo esc_html__('Submission Details', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></h2>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php echo esc_html__('Form', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></th>
                            <td><?php echo esc_html($form->form_title); ?></td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('Submitted', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></th>
                            <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($submission->created_at))); ?></td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('IP Address', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></th>
                            <td><?php echo esc_html($submission->ip_address ?? __('N/A', 'connect2form-advanced-contact-form-builder-with-marketing-tools')); ?></td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('User Agent', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></th>
                            <td><?php echo esc_html($submission->user_agent ?? __('N/A', 'connect2form-advanced-contact-form-builder-with-marketing-tools')); ?></td>
                        </tr>
                    </table>
                </div>

                <div class="submission-fields">
                    <h2><?php echo esc_html__('Form Data', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></h2>
                    <table class="form-table">
                        <?php
                        if (!empty($form->fields) && is_array($form->fields)) {
                            foreach ($form->fields as $field) {
                                $field_id = $field['id'];
                                $field_label = $field['label'] ?? $field_id;
                                $field_value = $submission_data[$field_id] ?? '';
                                
                                // Skip certain field types
                                if ($field['type'] === 'html' || $field['type'] === 'hidden' || $field['type'] === 'submit') {
                                    continue;
                                }

                                echo '<tr>';
                                echo '<th scope="row">' . esc_html($field_label) . '</th>';
                                echo '<td>' . wp_kses_post($this->format_submission_field_value($field, $field_value)) . '</td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="2">' . esc_html__('No form fields found or form fields not properly configured.', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</td></tr>';
                        }
                        ?>
                    </table>
                </div>

                <div class="submission-actions">
                    <h2><?php echo esc_html__('Actions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></h2>
                    <p>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=connect2form-submissions')); ?>" class="button">
                            <?php esc_html_e('â† Back to Submissions', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                        </a>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=connect2form-submissions&action=delete&id=' . $submission_id)); ?>" 
                           class="button button-link-delete delete-submission-btn" 
                           data-confirm-message="<?php echo esc_attr(__('Are you sure you want to delete this submission?', 'connect2form-advanced-contact-form-builder-with-marketing-tools')); ?>">
                            <?php esc_html_e('Delete Submission', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                        </a>
                    </p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render form preview page
     */
    public function render_form_preview($form_id) {
        // Check if this is a live preview (unsaved changes)
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview mode flag is read-only parameter
        $preview_mode = isset($_GET['preview_mode']) ? sanitize_text_field(wp_unslash($_GET['preview_mode'])) : '';
        $is_live_preview = ($preview_mode === 'live');
        
        // For live preview, we'll render a special page that uses JavaScript to display the form
        if ($is_live_preview) {
            $this->render_live_preview($form_id);
            return;
        }
        
        // Normal preview - load from database
        $form = null;
        if (class_exists('\Connect2Form\Integrations\Core\Services\ServiceManager')) {
            $service_manager = \Connect2Form\Integrations\Core\Services\ServiceManager::getInstance();
            $form = $service_manager->forms()->get_form($form_id);
        } else {
            // Fallback to direct database call if service not available
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- fallback form preview query; service layer preferred but this is a fallback
            $form = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}connect2form_forms WHERE id = %d",
                $form_id
            ));
        }

        if (!$form) {
            wp_die(esc_html__('Form not found', 'connect2form-advanced-contact-form-builder-with-marketing-tools'));
        }

        // Initialize form renderer
        $form_renderer = Connect2Form_Form_Renderer::get_instance();
        $form_html = $form_renderer->render_form(array('id' => $form_id));

        ?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo('charset'); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo esc_html($form->form_title); ?> - <?php bloginfo('name'); ?></title>
            <?php 
            // Properly enqueue WordPress core assets for preview
            wp_enqueue_style('dashicons');
            wp_enqueue_style('buttons');
            wp_enqueue_script('jquery');
            
            // Enqueue frontend styles and scripts for form display
            wp_enqueue_style(
                'connect2form-frontend',
                plugin_dir_url(dirname(dirname(__FILE__))) . 'assets/css/frontend.css',
                array(),
                CONNECT2FORM_VERSION
            );
            
            // Enqueue preview styles
            wp_enqueue_style(
                'connect2form-preview',
                plugin_dir_url(dirname(dirname(__FILE__))) . 'assets/css/preview.css',
                array('connect2form-frontend'),
                CONNECT2FORM_VERSION
            );
            
            // Enqueue frontend scripts for form functionality
            wp_enqueue_script(
                'connect2form-frontend',
                plugin_dir_url(dirname(dirname(__FILE__))) . 'assets/js/frontend.js',
                array('jquery'),
                CONNECT2FORM_VERSION,
                true
            );
            
            // Enqueue admin scripts for preview functionality
            wp_enqueue_script(
                'connect2form-admin',
                plugin_dir_url(dirname(dirname(__FILE__))) . 'assets/js/admin.js',
                array('jquery'),
                CONNECT2FORM_VERSION,
                true
            );
            
            // Remove deprecated emoji functions to prevent warnings
            remove_action('wp_head', 'print_emoji_detection_script', 7);
            remove_action('wp_print_styles', 'print_emoji_styles');
            
            // Manual head output to avoid deprecated function warnings
            do_action('wp_enqueue_scripts');
            wp_print_styles();
            wp_print_scripts();
            
            // Add required meta tags for form functionality
            echo '<meta name="robots" content="noindex,nofollow">' . "\n";
            ?>
        </head>
        <body>
            <div class="preview-header">
                <h1><?php echo esc_html($form->form_title); ?></h1>
                <p><?php echo esc_html__('Form Preview', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?></p>
            </div>

            <div class="form-preview-container">
                <?php 
                // Output form HTML directly - it's already escaped in render_form method
                // wp_kses_post strips form input elements, so we echo directly for preview
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Form HTML is already escaped in Connect2Form_Form_Renderer
                echo $form_html; 
                ?>
            </div>

            <div class="preview-actions">
                <a href="<?php echo esc_url(admin_url('admin.php?page=connect2form&action=edit&id=' . $form_id)); ?>" class="button button-primary">
                    <?php esc_html_e('Edit Form', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=connect2form')); ?>" class="button">
                    <?php esc_html_e('Back to Forms', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                </a>
                <button type="button" class="button close-preview-btn">
                    <?php esc_html_e('Close Preview', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?>
                </button>
            </div>
        </body>
        </html>
        <?php
        exit;
    }

    /**
     * Render live preview page (for unsaved form changes)
     */
    private function render_live_preview($form_id) {
        ?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo('charset'); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo esc_html__('Form Preview', 'connect2form-advanced-contact-form-builder-with-marketing-tools'); ?> - <?php bloginfo('name'); ?></title>
            <?php 
            // Remove deprecated emoji functions to prevent warnings
            remove_action('wp_head', 'print_emoji_detection_script', 7);
            remove_action('wp_print_styles', 'print_emoji_styles');
            
            // Enqueue WordPress core assets
            wp_enqueue_style('dashicons');
            wp_enqueue_style('buttons');
            wp_enqueue_script('jquery');
            
            // Enqueue frontend styles and scripts for form display
            wp_enqueue_style(
                'connect2form-frontend',
                plugin_dir_url(dirname(dirname(__FILE__))) . 'assets/css/frontend.css',
                array(),
                CONNECT2FORM_VERSION
            );
            
            // Enqueue preview styles
            wp_enqueue_style(
                'connect2form-preview',
                plugin_dir_url(dirname(dirname(__FILE__))) . 'assets/css/preview.css',
                array('connect2form-frontend'),
                CONNECT2FORM_VERSION
            );
            
            // Enqueue frontend scripts for form functionality
            wp_enqueue_script(
                'connect2form-frontend',
                plugin_dir_url(dirname(dirname(__FILE__))) . 'assets/js/frontend.js',
                array('jquery'),
                CONNECT2FORM_VERSION,
                true
            );
            
            // Enqueue preview JavaScript
            wp_enqueue_script(
                'connect2form-preview-js',
                plugin_dir_url(dirname(dirname(__FILE__))) . 'assets/js/preview.js',
                array('jquery'),
                CONNECT2FORM_VERSION,
                true
            );
            
            // Localize script for translations
            wp_localize_script('connect2form-preview-js', 'connect2formPreview', array(
                'noDataError' => __('No preview data found. Please try again.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'previewError' => __('Preview Error', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'closeBtn' => __('Close', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'livePreviewText' => __('Live Preview - Unsaved Changes', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'previewMode' => __('Preview Mode', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'closePreview' => __('Close Preview', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
                'saveReminder' => __('This is a live preview of your unsaved changes. Click "Save Form" in the builder to save these changes.', 'connect2form-advanced-contact-form-builder-with-marketing-tools'),
            ));
            
            // Manual head output
            do_action('wp_enqueue_scripts');
            wp_print_styles();
            wp_print_scripts();
            
            // Add required meta tags
            echo '<meta name="robots" content="noindex,nofollow">' . "\n";
            ?>
        </head>
        <body>
            <div id="live-preview-container"></div>
        </body>
        </html>
        <?php
        exit;
    }

    /**
     * Format submission field value for display
     */
    private function format_submission_field_value($field, $value) {
        // Handle different field types with appropriate empty state messages
        switch ($field['type']) {
            case 'checkbox':
            case 'multiselect':
                if (is_array($value)) {
                    if (empty($value)) {
                        return '<em>' . __('Not checked', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                    }
                    return implode(', ', array_map('esc_html', $value));
                }
                if (empty($value)) {
                    return '<em>' . __('Not checked', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return esc_html($value);

            case 'radio':
            case 'select':
            case 'dropdown':
                if (empty($value)) {
                    return '<em>' . __('Not selected', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return esc_html($value);

            case 'file':
            case 'file_upload':
                if (empty($value)) {
                    return '<em>' . __('No file uploaded', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                if (is_array($value)) {
                    // Handle multiple files or file info array
                    if (isset($value['url'])) {
                        // Single file with metadata
                        return sprintf(
                            '<a href="%s" target="_blank">%s</a>',
                            esc_url($value['url']),
                            esc_html($value['name'] ?? __('View File', 'connect2form-advanced-contact-form-builder-with-marketing-tools'))
                        );
                    }
                    // Multiple files
                    $links = array();
                    foreach ($value as $file) {
                        if (is_array($file) && isset($file['url'])) {
                            $links[] = sprintf(
                                '<a href="%s" target="_blank">%s</a>',
                                esc_url($file['url']),
                                esc_html($file['name'] ?? __('View File', 'connect2form-advanced-contact-form-builder-with-marketing-tools'))
                            );
                        } elseif (is_string($file)) {
                            $links[] = sprintf(
                                '<a href="%s" target="_blank">%s</a>',
                                esc_url($file),
                                __('View File', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
                            );
                        }
                    }
                    return !empty($links) ? implode('<br>', $links) : '<em>' . __('No file uploaded', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return sprintf(
                    '<a href="%s" target="_blank">%s</a>',
                    esc_url($value),
                    __('View File', 'connect2form-advanced-contact-form-builder-with-marketing-tools')
                );

            case 'utm':
                if (is_array($value)) {
                    $utm_parts = array();
                    foreach ($value as $param => $param_value) {
                        if (!empty($param_value)) {
                            $utm_parts[] = '<strong>' . esc_html($param) . ':</strong> ' . esc_html($param_value);
                        }
                    }
                    return !empty($utm_parts) ? implode('<br>', $utm_parts) : '<em>' . __('No UTM data captured', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                if (empty($value)) {
                    return '<em>' . __('No UTM data captured', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return esc_html($value);

            case 'textarea':
                if (empty($value)) {
                    return '<em>' . __('No value', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return '<pre>' . esc_html($value) . '</pre>';

            case 'date':
                if (empty($value)) {
                    return '<em>' . __('No date selected', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return esc_html(date_i18n(get_option('date_format'), strtotime($value)));

            case 'email':
                if (empty($value)) {
                    return '<em>' . __('No value', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return sprintf('<a href="mailto:%s">%s</a>', esc_attr($value), esc_html($value));

            case 'phone':
                if (empty($value)) {
                    return '<em>' . __('No value', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return sprintf('<a href="tel:%s">%s</a>', esc_attr($value), esc_html($value));

            default:
                // Text, number, and other input types
                if (empty($value)) {
                    return '<em>' . __('No value', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return esc_html($value);
        }
    }

    /**
     * Helper method to format field values for display
     */
    private function format_field_value($field_type, $value) {
        switch ($field_type) {
            case 'checkbox':
            case 'radio':
                return is_array($value) ? implode(', ', array_map('esc_html', $value)) : esc_html($value);
            case 'file':
                if (is_array($value)) {
                    $file_links = array();
                    foreach ($value as $file_url) {
                        $file_name = basename($file_url);
                        $file_links[] = '<a href="' . esc_url($file_url) . '" target="_blank">' . esc_html($file_name) . '</a>';
                    }
                    return implode('<br>', $file_links);
                }
                return '<a href="' . esc_url($value) . '" target="_blank">' . esc_html(basename($value)) . '</a>';
            default:
                if (empty($value)) {
                    return '<em>' . __('No value', 'connect2form-advanced-contact-form-builder-with-marketing-tools') . '</em>';
                }
                return esc_html($value);
        }
    }
}