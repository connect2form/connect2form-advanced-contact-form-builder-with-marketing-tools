/**
 * Connect2Form Settings JavaScript
 *
 * @package Connect2Form
 * @since 1.0.0
 */

(function($) {
    'use strict';

    /**
     * Initialize settings page functionality
     */
    function initSettingsPage() {
        // Initialize maintenance tools
        initMaintenanceTools();
        
        // Initialize form validation
        initFormValidation();
        
        // Initialize tab functionality
        initTabFunctionality();
    }

    /**
     * Initialize maintenance tools functionality
     */
    function initMaintenanceTools() {
        // Database Cleanup
        $('#database-cleanup-btn').on('click', function() {
            performMaintenanceAction('database_cleanup', 'Database Cleanup');
        });

        // Clear Cache
        $('#clear-cache-btn').on('click', function() {
            performMaintenanceAction('clear_cache', 'Clear Cache');
        });

        // Reset Settings
        $('#reset-settings-btn').on('click', function() {
            if (confirm('Are you sure you want to reset all plugin settings? This action cannot be undone.')) {
                performMaintenanceAction('reset_settings', 'Reset Settings');
            }
        });

        // System Health Check
        $('#system-health-btn').on('click', function() {
            performMaintenanceAction('system_health', 'System Health Check');
        });

        // Backup Data
        $('#backup-data-btn').on('click', function() {
            performMaintenanceAction('backup_data', 'Backup Data');
        });
    }

    /**
     * Perform maintenance action via AJAX
     */
    function performMaintenanceAction(action, actionName) {
        var $button = $('#' + action.replace('_', '-') + '-btn');
        var $output = $('#maintenance-output');
        
        // Disable button and show loading
        $button.prop('disabled', true);
        $button.find('.dashicons').removeClass().addClass('dashicons dashicons-update');
        
        // Clear previous output
        $output.html('');
        
        // Show loading message
        showMaintenanceMessage('Performing ' + actionName + '...', 'info');
        
        // Make AJAX request
        $.ajax({
            url: connect2formCF.ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_' + action,
                nonce: connect2formCF.adminNonce
            },
            success: function(response) {
                if (response.success) {
                    showMaintenanceMessage(actionName + ' completed successfully!\n' + response.data, 'success');
                } else {
                    showMaintenanceMessage(actionName + ' failed: ' + response.data, 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error(actionName + ' AJAX Error:', xhr.responseText);
                showMaintenanceMessage(actionName + ' failed: ' + error, 'error');
            },
            complete: function() {
                // Re-enable button
                $button.prop('disabled', false);
                restoreButtonIcon($button, action);
            }
        });
    }

    /**
     * Show maintenance message
     */
    function showMaintenanceMessage(message, type) {
        var $output = $('#maintenance-output');
        var timestamp = new Date().toLocaleTimeString();
        var className = 'maintenance-' + type;
        
        $output.append('[' + timestamp + '] ' + message + '\n');
        $output.addClass(className);
        
        // Remove class after 3 seconds
        setTimeout(function() {
            $output.removeClass(className);
        }, 3000);
    }

    /**
     * Restore button icon
     */
    function restoreButtonIcon($button, action) {
        var iconMap = {
            'database_cleanup': 'dashicons-database',
            'clear_cache': 'dashicons-trash',
            'reset_settings': 'dashicons-update',
            'system_health': 'dashicons-heart',
            'backup_data': 'dashicons-download'
        };
        
        $button.find('.dashicons').removeClass().addClass('dashicons ' + iconMap[action]);
    }

    /**
     * Initialize form validation
     */
    function initFormValidation() {
        // Validate numeric inputs
        $('input[type="number"]').on('blur', function() {
            var $input = $(this);
            var min = parseInt($input.attr('min'));
            var max = parseInt($input.attr('max'));
            var value = parseInt($input.val());
            
            if (isNaN(value) || (min && value < min) || (max && value > max)) {
                $input.addClass('error');
                showFieldError($input, 'Please enter a valid number within the specified range.');
            } else {
                $input.removeClass('error');
                hideFieldError($input);
            }
        });

        // Validate email inputs
        $('input[type="email"]').on('blur', function() {
            var $input = $(this);
            var email = $input.val();
            
            if (email && !isValidEmail(email)) {
                $input.addClass('error');
                showFieldError($input, 'Please enter a valid email address.');
            } else {
                $input.removeClass('error');
                hideFieldError($input);
            }
        });
    }

    /**
     * Initialize tab functionality
     */
    function initTabFunctionality() {
        // Handle tab clicks
        $('.nav-tab').on('click', function(e) {
            e.preventDefault();
            
            var $tab = $(this);
            var tabName = $tab.text().trim();
            
            // Update active tab
            $('.nav-tab').removeClass('nav-tab-active');
            $tab.addClass('nav-tab-active');
            
            // Show loading state
            showTabLoading();
            
            // Navigate to tab
            window.location.href = $tab.attr('href');
        });
    }

    /**
     * Show field error
     */
    function showFieldError($field, message) {
        var $error = $field.siblings('.field-error');
        if ($error.length === 0) {
            $error = $('<div class="field-error" style="color: #dc3232; font-size: 12px; margin-top: 5px;"></div>');
            $field.after($error);
        }
        $error.text(message);
    }

    /**
     * Hide field error
     */
    function hideFieldError($field) {
        $field.siblings('.field-error').remove();
    }

    /**
     * Show tab loading state
     */
    function showTabLoading() {
        $('.tab-content').html('<div class="loading-message" style="text-align: center; padding: 40px;"><span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Loading...</div>');
    }

    /**
     * Validate email format
     */
    function isValidEmail(email) {
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    /**
     * Initialize when document is ready
     */
    $(document).ready(function() {
        initSettingsPage();
    });

    // Add CSS animation for loading spinner
    $('<style>')
        .prop('type', 'text/css')
        .html('@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }')
        .appendTo('head');

})(jQuery);

