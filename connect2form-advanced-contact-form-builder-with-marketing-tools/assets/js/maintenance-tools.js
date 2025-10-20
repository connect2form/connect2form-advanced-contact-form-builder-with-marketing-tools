jQuery(document).ready(function($) {
    'use strict';

    // Debug: Check if required variables are available
    if (typeof connect2formCF === 'undefined') {
        console.error('connect2formCF object is not defined. Maintenance tools will not work.');
        return;
    }
    
    if (typeof connect2formCF.adminNonce === 'undefined') {
        console.error('connect2formCF.adminNonce is not defined. Maintenance tools will not work.');
        return;
    }

    // ==========================================
    // MAINTENANCE TOOLS FUNCTIONALITY
    // ==========================================

    // Database Cleanup
    $('#database-cleanup-btn').on('click', function() {
        var $button = $(this);
        var originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Cleaning...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_database_cleanup',
                nonce: connect2formCF.adminNonce
            },
            success: function(response) {
                if (response.success) {
                    var results = response.data.results || [];
                    showMaintenanceResults('Database Cleanup', response.data.message, results);
                } else {
                    showMaintenanceError('Database Cleanup', response.data || 'Unknown error occurred');
                }
            },
            error: function(xhr, status, error) {
                console.error('Database Cleanup AJAX Error:', xhr.responseText);
                showMaintenanceError('Database Cleanup', 'AJAX request failed: ' + error);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    });

    // Clear Cache
    $('#clear-cache-btn').on('click', function() {
        var $button = $(this);
        var originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Clearing...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_clear_cache',
                nonce: connect2formCF.adminNonce
            },
            success: function(response) {
                if (response.success) {
                    var results = response.data.results || [];
                    showMaintenanceResults('Cache Clear', response.data.message, results);
                } else {
                    showMaintenanceError('Cache Clear', response.data || 'Unknown error occurred');
                }
            },
            error: function(xhr, status, error) {
                console.error('Cache Clear AJAX Error:', xhr.responseText);
                showMaintenanceError('Cache Clear', 'AJAX request failed: ' + error);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    });

    // Reset Settings
    $('#reset-settings-btn').on('click', function() {
        if (!confirm('Are you sure you want to reset ALL plugin settings to defaults? This action cannot be undone.')) {
            return;
        }
        
        var $button = $(this);
        var originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Resetting...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_reset_settings',
                nonce: connect2formCF.adminNonce
            },
            success: function(response) {
                if (response.success) {
                    showMaintenanceResults('Settings Reset', response.data.message);
                    // Reload page after 2 seconds to show reset settings
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                } else {
                    showMaintenanceError('Settings Reset', response.data || 'Unknown error occurred');
                }
            },
            error: function() {
                showMaintenanceError('Settings Reset', 'AJAX request failed');
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    });

    // System Health Check
    $('#system-health-btn').on('click', function() {
        var $button = $(this);
        var originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Checking...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_system_health',
                nonce: connect2formCF.adminNonce
            },
            success: function(response) {
                if (response.success) {
                    var results = response.data.report || [];
                    showMaintenanceResults('System Health Check', response.data.message, results);
                } else {
                    showMaintenanceError('System Health Check', response.data || 'Unknown error occurred');
                }
            },
            error: function(xhr, status, error) {
                console.error('System Health Check AJAX Error:', xhr.responseText);
                showMaintenanceError('System Health Check', 'AJAX request failed: ' + error);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    });

    // Backup Data
    $('#backup-data-btn').on('click', function() {
        var $button = $(this);
        var originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Creating Backup...');
        
        // Create a form to trigger download
        var form = $('<form>', {
            method: 'POST',
            action: ajaxurl,
            target: '_blank'
        });
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'action',
            value: 'connect2form_backup_data'
        }));
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'nonce',
            value: connect2formCF.adminNonce
        }));
        
        $('body').append(form);
        form.submit();
        form.remove();
        
        // Show success message
        setTimeout(function() {
            showMaintenanceResults('Data Backup', 'Backup file has been downloaded successfully');
            $button.prop('disabled', false).html(originalText);
        }, 1000);
    });

    // Create Upload Directory
    $('#create-upload-dir-btn').on('click', function() {
        var $button = $(this);
        var originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Creating...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_create_upload_directory',
                nonce: connect2formCF.adminNonce
            },
            success: function(response) {
                if (response.success) {
                    showMaintenanceResults('Upload Directory', response.data.message);
                } else {
                    showMaintenanceError('Upload Directory', response.data || 'Unknown error occurred');
                }
            },
            error: function(xhr, status, error) {
                console.error('Create Upload Directory AJAX Error:', xhr.responseText);
                showMaintenanceError('Upload Directory', 'AJAX request failed: ' + error);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    });

    // Helper function to show maintenance results
    function showMaintenanceResults(title, message, results) {
        var $results = $('#maintenance-results');
        var $output = $('#maintenance-output');
        
        var html = '<div class="notice notice-success inline">';
        html += '<p><strong>' + title + ':</strong> ' + (message || 'Operation completed') + '</p>';
        
        if (results && Array.isArray(results) && results.length > 0) {
            html += '<ul>';
            for (var i = 0; i < results.length; i++) {
                html += '<li>' + results[i] + '</li>';
            }
            html += '</ul>';
        } else if (results && typeof results === 'string') {
            html += '<p>' + results + '</p>';
        } else if (results && typeof results === 'object') {
            // Handle case where results is an object - convert to readable format
            html += '<ul>';
            for (var key in results) {
                if (results.hasOwnProperty(key)) {
                    html += '<li>' + key + ': ' + results[key] + '</li>';
                }
            }
            html += '</ul>';
        }
        
        html += '</div>';
        
        $output.html(html);
        $results.show();
        
        // Scroll to results
        $('html, body').animate({
            scrollTop: $results.offset().top - 100
        }, 500);
    }

    // Helper function to show maintenance errors
    function showMaintenanceError(title, error) {
        var $results = $('#maintenance-results');
        var $output = $('#maintenance-output');
        
        var html = '<div class="notice notice-error inline">';
        html += '<p><strong>' + title + ' Error:</strong> ' + error + '</p>';
        html += '</div>';
        
        $output.html(html);
        $results.show();
        
        // Scroll to results
        $('html, body').animate({
            scrollTop: $results.offset().top - 100
        }, 500);
    }
    
    // Update Form Settings button handler
    $('#update-form-settings-btn').on('click', function() {
        var $button = $(this);
        var originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Updating...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_update_form_settings',
                nonce: connect2formCF.adminNonce
            },
            success: function(response) {
                if (response.success) {
                    var message = response.data.message;
                    if (response.data.details) {
                        message += '<br><small>Updated: ' + response.data.details.updated_count + ' of ' + response.data.details.total_forms + ' forms</small>';
                    }
                    showMaintenanceResults('Form Settings Update', message);
                } else {
                    showMaintenanceError('Form Settings Update', response.data || 'Unknown error occurred');
                }
            },
            error: function(xhr, status, error) {
                showMaintenanceError('Form Settings Update', 'AJAX request failed: ' + error);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    });

});

