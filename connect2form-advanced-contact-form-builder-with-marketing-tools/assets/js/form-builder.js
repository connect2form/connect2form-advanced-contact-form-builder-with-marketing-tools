// Global function for updating form settings
function updateFormSettings() {
    formSettings = {
        // Messages
        success_message: jQuery('#thank-you-message').val(),
        error_message: jQuery('#error-message').val(),
        submit_button_text: jQuery('#submit-button-text').val(),
        required_field_message: jQuery('#required-field-message').val(),
        redirect_type: jQuery('#redirect-type').val(),
        thank_you_message: jQuery('#thank-you-message').val(),
        redirect_url: jQuery('#redirect-url').val(),
        
        // Email notifications
        email_notifications: window.connect2formEmailNotifications || [],
        
        // Auto-responder settings
        auto_responder_enabled: jQuery('#enable-auto-responder').is(':checked'),
        auto_responder_subject: jQuery('#auto-responder-subject').val(),
        auto_responder_message: jQuery('#auto-responder-message').val(),
        auto_responder_format: jQuery('input[name="auto-responder-format"]:checked').val() || 'html',
        
        // Form behavior
        enable_ajax: jQuery('#enable-ajax').is(':checked'),
        scroll_to_error: jQuery('#enable-scroll-to-error').is(':checked'),
        enable_honeypot: jQuery('#enable-honeypot').is(':checked'),
    };
}

jQuery(document).ready(function($) {
    
    
    // Set flag to indicate script is loaded
    window.connect2formFormBuilderLoaded = true;
    
    // Helper function to validate email addresses
    function isValidEmail(email) {
        if (!email) return false;
        // Split by comma and validate each email
        var emails = email.split(',');
        for (var i = 0; i < emails.length; i++) {
            var trimmedEmail = emails[i].trim();
            if (trimmedEmail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmedEmail)) {
                return false;
            }
        }
        return true;
    }

    // Global function to initialize tab functionality
    function initTabFunctionality($) {
        // Ensure $ is available
        if (typeof $ === 'undefined') {
            $ = jQuery;
        }
        

        
        // Check if tab elements exist
        var $tabLinks = $('.tab-link');
        var $tabContents = $('.form-builder-tab-content');
        
        if ($tabLinks.length === 0 || $tabContents.length === 0) {
            return false;
        }
        
        // Add click handler using event delegation for reliability
        $(document).off('click.tabswitch', '.tab-link').on('click.tabswitch', '.tab-link', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            var $this = $(this);
            var tab = $this.data('tab');
            

            
            if (!tab) {
                console.error('No tab data attribute found on clicked element');
                return false;
            }
            
            try {
                // Remove active state from all tabs
                $('.tab-link').removeClass('active');
                $this.addClass('active');
                
                // Hide all tab content panels
                $('.form-builder-tab-content').removeClass('active').hide();
                
                // Show the target tab
                var $targetTab = $('.form-builder-tab-content.' + tab);
    
                
                if ($targetTab.length > 0) {
                    $targetTab.addClass('active').show();
    
                } else {
                    console.error('Target tab element not found:', '.' + tab);
                    // Try alternative selector
                    var $altTarget = $('.' + tab);
                    if ($altTarget.length > 0) {
                        $altTarget.addClass('active').show();
        
                    }
                }
            } catch (error) {
                console.error('Error in tab switching:', error);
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
        

        return true;
    }

    // Function to initialize form builder
    function initFormBuilder($) {
        // Add field buttons - unbind first to prevent duplicates
        $('.field-type').off('click.addField').on('click.addField', function() {
            var type = $(this).data('type');
            addField(type);
        });

        // Field selection
        $(document).on('click', '.form-field', function(e) {
            // Don't trigger field selection if clicking on form elements within the field
            if ($(e.target).closest('.field-settings-accordion, .field-actions, .option-item').length > 0) {
                return;
            }
            
            $('.form-field').removeClass('selected');
            $(this).addClass('selected');
            showFieldSettings($(this));
        });

        // Initialize field actions
        initFieldActions();

        // Initialize save button handler
        $('#save-form').on('click', function() {
            var action = $(this).data('action') || 'publish';
            saveForm(action);
        });
        
        // Initialize save as draft button handler
        $('#save-draft-form').on('click', function() {
            saveForm('draft');
        });

        // Initialize preview button handler
        $('#preview-form').on('click', function() {
            previewForm();
        });

        // Initialize sortable fields
        initSortableFields();

        // Integration tab functionality
        $('#enable-ajax, #enable-scroll-to-error, #enable-honeypot').on('change', function() {
            updateFormSettings();
        });

        // Redirect type toggle
        $('#redirect-type').on('change', function() {
            var redirectType = $(this).val();
            if (redirectType === 'redirect') {
                $('#thank-you-message-container').hide();
                $('#redirect-url-container').show();
            } else {
                $('#thank-you-message-container').show();
                $('#redirect-url-container').hide();
            }
            updateFormSettings();
        });
        
        // Page selector button - Opens WordPress's page/post selector
        $(document).on('click', '#select-page-btn', function(e) {
            e.preventDefault();
            openPageSelectorModal();
        });

        // Redirect settings change handlers
        $('#thank-you-message, #redirect-url').on('change input', function() {
            updateFormSettings();
        });

        // Message settings change handlers
        $('#error-message, #submit-button-text, #required-field-message, #thank-you-message').on('change input', function() {
            updateFormSettings();
        });
        
        // Auto-responder functionality
        $('#enable-auto-responder').on('change', function() {
            if ($(this).is(':checked')) {
                $('#auto-responder-config').slideDown();
            } else {
                $('#auto-responder-config').slideUp();
            }
            updateFormSettings();
        });
        
        // Auto-save auto-responder settings
        $('#auto-responder-subject, #auto-responder-message, input[name="auto-responder-format"]').on('change input', function() {
            updateFormSettings();
        });
        
        // Auto-responder template buttons
        $('#insert-auto-responder-template').on('click', function() {
            var template = generateAutoResponderTemplate();
            $('#auto-responder-message').val(template);
            updateFormSettings();
        });
        
        $('#insert-auto-responder-plain-template').on('click', function() {
            var template = generatePlainTextAutoResponderTemplate();
            $('#auto-responder-message').val(template);
            updateFormSettings();
        });
        
        $('#insert-auto-responder-subject').on('click', function() {
            var subject = generateAutoResponderSubject();
            $('#auto-responder-subject').val(subject);
            updateFormSettings();
        });
        
        // Auto-responder format change handler
        $('input[name="auto-responder-format"]').on('change', function() {
            var format = $(this).val();
            if (format === 'html') {
                $('#insert-auto-responder-template').show();
                $('#insert-auto-responder-plain-template').hide();
            } else if (format === 'plain') {
                $('#insert-auto-responder-template').hide();
                $('#insert-auto-responder-plain-template').show();
            }
            updateFormSettings();
        });
        
        // Initialize auto-responder button visibility
        var autoResponderFormat = $('input[name="auto-responder-format"]:checked').val();
        if (autoResponderFormat === 'html' || autoResponderFormat === undefined) {
            $('#insert-auto-responder-template').show();
            $('#insert-auto-responder-plain-template').hide();
        } else if (autoResponderFormat === 'plain') {
            $('#insert-auto-responder-template').hide();
            $('#insert-auto-responder-plain-template').show();
        }
        
        // Display merge tags for auto-responder
        displayMergeTags('auto-responder-merge-tags', 'auto-responder-message');

        // Initialize redirect containers based on current value
        var currentRedirectType = $('#redirect-type').val();
        if (currentRedirectType === 'redirect') {
            $('#thank-you-message-container').hide();
            $('#redirect-url-container').show();
        } else {
            $('#thank-you-message-container').show();
            $('#redirect-url-container').hide();
        }

        // Update field mappings when fields change
        function updateFieldMappings() {
            const emailFields = [];
            const textFields = [];
            const phoneFields = [];

            $('.form-field').each(function() {
                const fieldType = $(this).data('field-type');
                const fieldId = $(this).data('field-id');
                const fieldLabel = $(this).find('.field-label').text();

                if (fieldType === 'email') {
                    emailFields.push({ id: fieldId, label: fieldLabel });
                } else if (fieldType === 'text') {
                    textFields.push({ id: fieldId, label: fieldLabel });
                } else if (fieldType === 'text' || fieldType === 'number') {
                    phoneFields.push({ id: fieldId, label: fieldLabel });
                }
            });
        }

        function updateSelectOptions(selector, fields) {
            const $select = $(selector);
            const currentValue = $select.val();
            
            $select.find('option:not(:first)').remove();
            
            fields.forEach(field => {
                $select.append(`<option value="${field.id}">${field.label}</option>`);
            });
            
            if (currentValue && fields.some(f => f.id === currentValue)) {
                $select.val(currentValue);
            }
        }

        // Call updateFieldMappings when fields are added/removed
        $(document).on('fieldAdded fieldRemoved', function() {
            setTimeout(updateFieldMappings, 100);
        });

        // Initial field mapping update
        updateFieldMappings();
        
        // Default fields are now automatically created on the backend when form is auto-saved as draft
        // No need to add them here anymore
    }

    // Render email notifications list
    function renderEmailNotificationsList() {
        var emailNotifications = window.connect2formEmailNotifications || [];
        var $list = $('#email-notifications-list');
        
        // Check if container exists
        if ($list.length === 0) {
            setTimeout(renderEmailNotificationsList, 100);
            return;
        }
        
        $list.empty();
        if (emailNotifications.length === 0) {
            $list.append('<p>No notifications configured.</p>');
        } else {
            emailNotifications.forEach(function(notif, idx) {
                $list.append('<div class="email-notification-item">'
                    + '<strong>' + notif.name + '</strong> '
                    + (notif.enabled ? '<span class="enabled">(Enabled)</span>' : '<span class="disabled">(Disabled)</span>')
                    + ' <button type="button" class="button edit-email-notification" data-idx="' + idx + '">Edit</button>'
                    + ' <button type="button" class="button delete-email-notification" data-idx="' + idx + '">Delete</button>'
                    + '</div>');
            });
        }
    }
    
    // Make function globally available
    window.renderEmailNotificationsList = renderEmailNotificationsList;

    // Generate plain text email template
    function generatePlainTextEmailTemplate() {
        var template = 'Thank You for Your Submission!\n\n';
        template += 'Dear {Name},\n\n';
        template += 'Thank you for contacting us through our contact form. We have received your message and will get back to you as soon as possible.\n\n';
        template += 'Your Submission Details:\n';
        
        // Add form fields dynamically
        if (connect2formCF.formData && connect2formCF.formData.fields) {
            connect2formCF.formData.fields.forEach(function(field) {
                if (field.id && field.type !== 'submit' && field.type !== 'html' && field.type !== 'captcha') {
                    var fieldLabel = field.label || field.id;
                    template += fieldLabel + ': {' + fieldLabel + '}\n';
                }
            });
        }
        
        template += 'Submission Date: {submission_date}\n\n';
        template += 'We appreciate your interest and will respond within 24 hours during business days.\n\n';
        template += 'Best regards,\n';
        template += '{site_name} Team\n\n';
        template += '---\n';
        template += 'This is an automated response. Please do not reply to this email.';
        return template;
    }
    
    // Generate readable merge tags for display
    function generateReadableMergeTags() {
        var mergeTags = [];
        
        // Add system merge tags
        mergeTags.push('{site_name}', '{site_url}', '{submission_date}', '{form_title}', '{admin_email}');
        
        // Add form field merge tags
        var formFields = [];
        if (connect2formCF.formData && connect2formCF.formData.fields) {
            formFields = connect2formCF.formData.fields;
        }
        
        if (Array.isArray(formFields)) {
            formFields.forEach(function(field) {
                if (field.id && field.type !== 'submit' && field.type !== 'html' && field.type !== 'captcha') {
                    var fieldName = field.label || field.id;
                    mergeTags.push('{' + fieldName + '}');
                }
            });
        }
        
        return mergeTags;
    }
    
    // Display merge tags above textarea
    function displayMergeTags(containerId, textareaId) {
        var mergeTags = generateReadableMergeTags();
        var container = jQuery('#' + containerId);
        var textarea = jQuery('#' + textareaId);
        
        if (container.length && textarea.length) {
            var mergeTagsHtml = '<div class="merge-tags-display" style="margin-bottom: 10px; padding: 10px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 4px;">';
            mergeTagsHtml += '<strong>Available Merge Tags:</strong><br>';
            mergeTagsHtml += '<div style="margin-top: 8px; font-family: monospace; font-size: 12px; line-height: 1.4;">';
            
            mergeTags.forEach(function(tag) {
                mergeTagsHtml += '<span class="merge-tag" style="display: inline-block; margin: 2px 4px 2px 0; padding: 2px 6px; background: #e3f2fd; border: 1px solid #2196f3; border-radius: 3px; cursor: pointer; color: #1976d2;" title="Click to insert">' + tag + '</span>';
            });
            
            mergeTagsHtml += '</div>';
            mergeTagsHtml += '<div style="margin-top: 8px; font-size: 11px; color: #666;">Click any tag to insert it into the message</div>';
            mergeTagsHtml += '</div>';
            
            // Insert merge tags above the textarea
            textarea.before(mergeTagsHtml);
            
            // Add click handlers for merge tags
            container.find('.merge-tag').on('click', function() {
                var tag = jQuery(this).text();
                var currentValue = textarea.val();
                var cursorPos = textarea.prop('selectionStart');
                var newValue = currentValue.substring(0, cursorPos) + tag + currentValue.substring(cursorPos);
                textarea.val(newValue).focus();
                textarea.prop('selectionStart', cursorPos + tag.length);
                textarea.prop('selectionEnd', cursorPos + tag.length);
            });
        }
    }
    
    // Generate enhanced professional email template with all form fields
    function generateDefaultEmailTemplate() {
        var template = '<!DOCTYPE html>\n<html>\n<head>\n<meta charset="UTF-8">\n<meta name="viewport" content="width=device-width, initial-scale=1.0">\n<title>New Form Submission</title>\n<style>\n@media only screen and (max-width: 600px) {\n  .email-container { width: 100% !important; margin: 10px !important; }\n  .email-header { padding: 40px 25px !important; }\n  .email-content { padding: 35px 25px !important; }\n  .email-footer { padding: 35px 25px !important; }\n  .field-grid { display: block !important; }\n  .field-item { margin-bottom: 20px !important; }\n  .submission-info { display: block !important; }\n  .info-item { margin-bottom: 15px !important; }\n}\n</style>\n</head>\n<body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: Arial, sans-serif; line-height: 1.6;">\n';
        
        // Main container with enhanced styling
        template += '<div style="max-width: 600px; margin: 30px auto; background-color: #ffffff; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;" class="email-container">\n';
        
        // Enhanced header with better visual hierarchy
        template += '<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 50px 40px; text-align: center; position: relative;" class="email-header">\n';
        template += '<div style="position: relative; z-index: 1;">\n';
        
      
        
        // Enhanced typography
        template += '<h1 style="color: #ffffff; margin: 0; font-size: 36px; font-weight: bold; letter-spacing: -0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.3); line-height: 1.2;">New Form Submission</h1>\n';
        template += '<p style="color: rgba(255,255,255,0.9); margin: 20px 0 0 0; font-size: 18px; font-weight: normal;">You have received a new submission from your contact form</p>\n';
        template += '</div>\n';
        template += '</div>\n\n';
        
        var fields = [];
        
        // Get all form fields from form data
        if (connect2formCF.formData && connect2formCF.formData.fields) {
            connect2formCF.formData.fields.forEach(function(field) {
                if (field.id && field.type !== 'submit' && field.type !== 'html' && field.type !== 'captcha') {
                    fields.push({
                        id: field.id,
                        label: field.label || field.id,
                        type: field.type
                    });
                }
            });
        }
        
        // Enhanced content area
        template += '<div style="padding: 50px 40px;" class="email-content">\n';
        template += '<div style="margin-bottom: 40px; text-align: center;">\n';
        template += '<h2 style="color: #1a202c; margin: 0; font-size: 28px; font-weight: 700; letter-spacing: -0.5px;">Form Details</h2>\n';
        template += '<div style="width: 60px; height: 4px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 15px auto 0; border-radius: 3px;"></div>\n';
        template += '<p style="color: #718096; margin: 20px 0 0 0; font-size: 16px; font-weight: 400;">Here are the details from the form submission</p>\n';
        template += '</div>\n';
        
        fields.forEach(function(field, index) {
            template += '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 16px; overflow: hidden;" class="field-item">\n';
            template += '<div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 16px 20px; border-bottom: 1px solid #e2e8f0;">\n';
            template += '<h3 style="color: #2d3748; margin: 0; font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">' + field.label + '</h3>\n';
            template += '</div>\n';
            template += '<div style="padding: 20px; background: #ffffff;">\n';
            template += '<p style="color: #4a5568; margin: 0; font-size: 16px; line-height: 1.6; word-break: break-word;">{' + field.label + '}</p>\n';
            template += '</div>\n';
            template += '</div>\n';
        });
        
        template += '</div>\n\n';
        
        // Clean footer with 3-column layout
        template += '<div style="background: #f8fafc; padding: 30px 20px; border-top: 1px solid #e2e8f0;" class="email-footer">\n';
        template += '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 15px;">\n';
        template += '<h3 style="color: #2d3748; margin: 0 0 20px 0; font-size: 16px; font-weight: bold; text-align: center;">Submission Information</h3>\n';
        template += '<div style="display: table; width: 100%; table-layout: fixed;">\n';
        template += '<div style="display: table-cell; width: 33.33%; text-align: center; vertical-align: top; padding: 0 10px;">\n';
        template += '<p style="color: #718096; margin: 0 0 5px 0; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">Website</p>\n';
        template += '<p style="color: #2d3748; margin: 0; font-size: 14px; font-weight: bold;"><a href="{site_url}" style="color: #667eea; text-decoration: none;">{site_name}</a></p>\n';
        template += '</div>\n';
        template += '<div style="display: table-cell; width: 33.33%; text-align: center; vertical-align: top; padding: 0 10px;">\n';
        template += '<p style="color: #718096; margin: 0 0 5px 0; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">Submitted</p>\n';
        template += '<p style="color: #2d3748; margin: 0; font-size: 14px; font-weight: bold;">{submission_date}</p>\n';
        template += '</div>\n';
        template += '<div style="display: table-cell; width: 33.33%; text-align: center; vertical-align: top; padding: 0 10px;">\n';
        template += '<p style="color: #718096; margin: 0 0 5px 0; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">IP Address</p>\n';
        template += '<p style="color: #2d3748; margin: 0; font-size: 14px; font-weight: bold; font-family: monospace; background: #f7fafc; padding: 6px 10px; border-radius: 4px; display: inline-block; border: 1px solid #e2e8f0;">{ip_address}</p>\n';
        template += '</div>\n';
        template += '</div>\n';
        template += '</div>\n';
        template += '<div style="text-align: center; padding-top: 15px; border-top: 1px solid #e2e8f0;">\n';
        template += '<p style="color: #a0aec0; margin: 0; font-size: 12px; font-weight: normal;">Powered by <strong style="color: #667eea;">Connect2Form</strong></p>\n';
        template += '</div>\n';
        template += '</div>\n';
        template += '</div>\n';
        template += '</body>\n</html>';
        
        return template;
    }

    // Show email notification editor
    function showEmailNotificationEditor(idx) {
        var emailNotifications = window.connect2formEmailNotifications || [];
        var notif = idx !== undefined ? emailNotifications[idx] : {
            enabled: true,
            name: 'Admin Notification',
            to: connect2formCF.adminEmail || '',
            from: '',
            subject: 'New Form Submission',
            message: '',
            email_format: 'html',
            bcc: '',
            cc: '',
            reply_to: '',
            attachments: false
        };
        
        var html = '<div class="email-notification-editor">'
            + '<h3>' + (idx !== undefined ? 'Edit Email Notification' : 'Add New Email Notification') + '</h3>'
            + '<div class="notification-form">'
            + '<label>Notification Name: <input type="text" id="notif-name" value="' + (notif.name || '') + '" placeholder="e.g., Admin Notification"></label>'
            + '<div class="help">Give this notification a descriptive name for easy identification.</div>'
            + '<label>To Email Address: <input type="email" id="notif-to" value="' + (notif.to || '') + '" placeholder="admin@example.com"></label>'
            + '<div class="help">Enter email addresses separated by commas for multiple recipients.</div>'
            + '<div class="email-actions">'
            + '<button type="button" class="button" id="insert-admin-email">Insert Admin Email</button>'
            + '<div class="help">Quickly add the site admin email address.</div>'
            + '</div>'
            + '<label>From Email Address: <input type="email" id="notif-from" value="' + (notif.from || '') + '" placeholder="noreply@example.com"></label>'
            + '<div class="help">Leave empty to use the site admin email address.</div>'
            + '<label>Subject: <input type="text" id="notif-subject" value="' + (notif.subject || '') + '" placeholder="New Form Submission"></label>'
            + '<div class="help">You can use merge tags like {First Name} or {Email Address}.</div>'
            + '<label>Email Format:</label>'
            + '<div class="email-format-options">'
            + '<label><input type="radio" name="email-format" value="html" ' + (notif.email_format === 'html' || notif.email_format === undefined ? 'checked' : '') + '> Professional HTML Template</label>'
            + '<label><input type="radio" name="email-format" value="plain" ' + (notif.email_format === 'plain' ? 'checked' : '') + '> Plain Text</label>'
            + '</div>'
            + '<div class="help">Choose how you want the email to be formatted.</div>'
            + '<label>Message:<br><textarea id="notif-message" placeholder="Enter your email message here..."></textarea></label>'
            + '<div class="help">Enter your email message. Use merge tags like {Name}, {Email}, etc.</div>'
            + '<div class="message-actions">'
            + '<button type="button" class="button" id="insert-default-template">Insert Professional Template</button>'
            + '<button type="button" class="button" id="insert-plain-template">Insert Plain Text Template</button>'
            + '<button type="button" class="button" id="insert-default-subject">Insert Default Subject</button>'
            + '<div class="help">These buttons will add professional templates with all form fields automatically.</div>'
            + '</div>'
            + '<div class="notification-options">'
            + '<label><input type="checkbox" id="notif-enabled" ' + (notif.enabled ? 'checked' : '') + '> Enable this notification</label>'
            + '<label><input type="checkbox" id="notif-attachments" ' + (notif.attachments ? 'checked' : '') + '> Attach uploaded files to email</label>'
            + '</div>'
            + '<div class="advanced-options">'
            + '<h4>Advanced Options (Optional)</h4>'
            + '<label>CC Email Address: <input type="email" id="notif-cc" value="' + (notif.cc || '') + '" placeholder="cc@example.com"></label>'
            + '<label>BCC Email Address: <input type="email" id="notif-bcc" value="' + (notif.bcc || '') + '" placeholder="bcc@example.com"></label>'
            + '<label>Reply-To Email: <input type="email" id="notif-reply-to" value="' + (notif.reply_to || '') + '" placeholder="reply@example.com"></label>'
            + '</div>'
            + '<div class="notification-buttons">'
            + '<button type="button" class="button button-primary" id="save-email-notification">Save Notification</button>'
            + '<button type="button" class="button" id="cancel-email-notification">Cancel</button>'
            + '</div>'
            + '</div>'
            + '</div>';
        jQuery('#email-notification-editor').html(html).show();
        jQuery('#email-notifications-list').hide();
        jQuery('#add-email-notification').hide();
        
        // Set the message value after HTML is inserted to avoid escaping issues
        jQuery('#notif-message').val(notif.message || '');
        
        // Display merge tags above the message textarea
        displayMergeTags('email-notification-editor', 'notif-message');

        // Add event handler for insert default template button
        jQuery('#insert-default-template').off('click').on('click', function() {
            var template = generateDefaultEmailTemplate();
            jQuery('#notif-message').val(template);
        });
        
        // Add event handler for insert plain text template button
        jQuery('#insert-plain-template').off('click').on('click', function() {
            var template = generatePlainTextEmailTemplate();
            jQuery('#notif-message').val(template);
        });
        
        // Add event handler for insert default subject button
        jQuery('#insert-default-subject').off('click').on('click', function() {
            var subject = generateDefaultSubjectTemplate();
            jQuery('#notif-subject').val(subject);
        });
        
        // Add event handler for email format change
        jQuery('input[name="email-format"]').off('change').on('change', function() {
            var format = jQuery(this).val();
            if (format === 'html') {
                jQuery('#insert-default-template').show();
                jQuery('#insert-plain-template').hide();
            } else if (format === 'plain') {
                jQuery('#insert-default-template').hide();
                jQuery('#insert-plain-template').show();
            }
        });
        
        // Initialize button visibility based on current format
        var currentFormat = jQuery('input[name="email-format"]:checked').val();
        if (currentFormat === 'html' || currentFormat === undefined) {
            jQuery('#insert-default-template').show();
            jQuery('#insert-plain-template').hide();
        } else if (currentFormat === 'plain') {
            jQuery('#insert-default-template').hide();
            jQuery('#insert-plain-template').show();
        }

        // Add event handler for insert admin email button
        jQuery('#insert-admin-email').off('click').on('click', function() {
            var adminEmail = getAdminEmail();
            var currentTo = jQuery('#notif-to').val();
            if (currentTo) {
                jQuery('#notif-to').val(currentTo + ', ' + adminEmail);
            } else {
                jQuery('#notif-to').val(adminEmail);
            }
        });

        jQuery('#save-email-notification').off('click').on('click', function() {
            var newNotif = {
                enabled: jQuery('#notif-enabled').is(':checked'),
                name: jQuery('#notif-name').val(),
                to: jQuery('#notif-to').val(),
                from: jQuery('#notif-from').val(),
                subject: jQuery('#notif-subject').val(),
                message: jQuery('#notif-message').val(),
                email_format: jQuery('input[name="email-format"]:checked').val() || 'html',
                bcc: jQuery('#notif-bcc').val(),
                cc: jQuery('#notif-cc').val(),
                reply_to: jQuery('#notif-reply-to').val(),
                attachments: jQuery('#notif-attachments').is(':checked')
            };
            
            // Validate required fields
            if (!newNotif.name || !newNotif.to || !newNotif.subject) {
                showNotification('Please fill in all required fields (Name, To, Subject)', 'error');
                return;
            }
            
            // Validate email format
            if (newNotif.to && !isValidEmail(newNotif.to)) {
                showNotification('Please enter a valid email address in the "To" field', 'error');
                return;
            }
            
            if (idx !== undefined) {
                emailNotifications[idx] = newNotif;
                window.connect2formEmailNotifications = emailNotifications;
                showNotification('Email notification updated successfully', 'success');
            } else {
                emailNotifications.push(newNotif);
                window.connect2formEmailNotifications = emailNotifications;
                showNotification('Email notification added successfully', 'success');
            }
            
            // Close editor after a brief delay to show the message
            setTimeout(function() {
                jQuery('#email-notification-editor').hide();
                jQuery('#email-notifications-list').show();
                jQuery('#add-email-notification').show();
                renderEmailNotificationsList();
                
                // Auto-save email notification settings
                saveEmailNotificationSettings();
            }, 800);
        });
        jQuery('#cancel-email-notification').off('click').on('click', function() {
            jQuery('#email-notification-editor').hide();
            jQuery('#email-notifications-list').show();
            jQuery('#add-email-notification').show();
        });
    }

    // Generate auto-responder template
    function generateAutoResponderTemplate() {
        var template = '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9f9f9;">';
        template += '<div style="background-color: #ffffff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">';
        template += '<h2 style="color: #333; margin-top: 0; border-bottom: 2px solid #667eea; padding-bottom: 10px;">Thank You for Your Submission!</h2>';
        template += '<p style="color: #555; line-height: 1.6;">Dear {Name},</p>';
        template += '<p style="color: #555; line-height: 1.6;">Thank you for contacting us through our contact form. We have received your message and will get back to you as soon as possible.</p>';
        template += '<div style="background-color: #f8f9fa; padding: 20px; border-radius: 4px; margin: 20px 0; border-left: 4px solid #667eea;">';
        template += '<h3 style="margin-top: 0; color: #333;">Your Submission Details:</h3>';
        
        // Add form fields dynamically
        if (connect2formCF.formData && connect2formCF.formData.fields) {
            connect2formCF.formData.fields.forEach(function(field) {
                if (field.id && field.type !== 'submit' && field.type !== 'html' && field.type !== 'captcha') {
                    var fieldLabel = field.label || field.id;
                    template += '<p style="margin: 5px 0;"><strong>' + fieldLabel + ':</strong> {' + fieldLabel + '}</p>';
                }
            });
        }
        
        template += '<p style="margin: 5px 0;"><strong>Submission Date:</strong> {submission_date}</p>';
        template += '</div>';
        template += '<p style="color: #555; line-height: 1.6;">We appreciate your interest and will respond within 24 hours during business days.</p>';
        template += '<p style="color: #555; line-height: 1.6;">Best regards,<br>{site_name} Team</p>';
        template += '<hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">';
        template += '<p style="font-size: 12px; color: #999; text-align: center;">This is an automated response. Please do not reply to this email.</p>';
        template += '</div>';
        template += '</div>';
        return template;
    }
    
    // Generate plain text auto-responder template
    function generatePlainTextAutoResponderTemplate() {
        var template = 'Thank You for Your Submission!\n\n';
        template += 'Dear {Name},\n\n';
        template += 'Thank you for contacting us through our contact form. We have received your message and will get back to you as soon as possible.\n\n';
        template += 'Your Submission Details:\n';
        
        // Add form fields dynamically
        if (connect2formCF.formData && connect2formCF.formData.fields) {
            connect2formCF.formData.fields.forEach(function(field) {
                if (field.id && field.type !== 'submit' && field.type !== 'html' && field.type !== 'captcha') {
                    var fieldLabel = field.label || field.id;
                    template += fieldLabel + ': {' + fieldLabel + '}\n';
                }
            });
        }
        
        template += 'Submission Date: {submission_date}\n\n';
        template += 'We appreciate your interest and will respond within 24 hours during business days.\n\n';
        template += 'Best regards,\n';
        template += '{site_name} Team\n\n';
        template += '---\n';
        template += 'This is an automated response. Please do not reply to this email.';
        return template;
    }
    
    // Generate auto-responder subject
    function generateAutoResponderSubject() {
        return 'Thank you for your submission - {site_name}';
    }

    // Generate default subject template
    function generateDefaultSubjectTemplate() {
        var subject = 'New Form Submission from {site_name}';
        
        // Try to find an email field to include in the subject
        jQuery('.form-field').each(function() {
            var $field = jQuery(this);
            var fieldData = $field.data('field-data');
            
            if (fieldData && fieldData.type === 'email' && fieldData.label) {
                subject = 'New Form Submission from {' + fieldData.id + '}';
                return false; // Break the loop
            }
        });
        
        return subject;
    }

    // Get admin email address
    function getAdminEmail() {
        return connect2formCF.adminEmail || 'admin@' + window.location.hostname;
    }

    // Load all form settings when editing an existing form
    function loadForm(form) {
        // Load email notifications
        if (form.settings && form.settings.email_notifications && Array.isArray(form.settings.email_notifications)) {
            window.connect2formEmailNotifications = form.settings.email_notifications;
        } else {
            window.connect2formEmailNotifications = [];
        }
        renderEmailNotificationsList();
        
        // If no email notifications exist, create a default one
        if (window.connect2formEmailNotifications.length === 0) {
            initializeDefaultEmailNotification();
        }
        
        // Load other form settings into UI elements
        if (form.settings) {
            // Load message settings
            if (form.settings.success_message) {
                jQuery('#thank-you-message').val(form.settings.success_message);
            }
            if (form.settings.error_message) {
                jQuery('#error-message').val(form.settings.error_message);
            }
            if (form.settings.submit_text) {
                jQuery('#submit-button-text').val(form.settings.submit_text);
            }
            if (form.settings.required_field_message) {
                jQuery('#required-field-message').val(form.settings.required_field_message);
            }
            if (form.settings.redirect_type) {
                jQuery('#redirect-type').val(form.settings.redirect_type);
            }
            if (form.settings.redirect_url) {
                jQuery('#redirect-url').val(form.settings.redirect_url);
            }
            if (form.settings.redirect_new_tab !== undefined) {
                jQuery('#redirect-new-tab').prop('checked', form.settings.redirect_new_tab);
            }
            
            // Load form behavior settings
            if (form.settings.enable_ajax !== undefined) {
                jQuery('#enable-ajax').prop('checked', form.settings.enable_ajax);
            }
            if (form.settings.scroll_to_error !== undefined) {
                jQuery('#enable-scroll-to-error').prop('checked', form.settings.scroll_to_error);
            }
            if (form.settings.enable_honeypot !== undefined) {
                jQuery('#enable-honeypot').prop('checked', form.settings.enable_honeypot);
            }
            
            // Load auto-responder settings
            if (form.settings.auto_responder_enabled !== undefined) {
                jQuery('#enable-auto-responder').prop('checked', form.settings.auto_responder_enabled);
                // Show/hide auto-responder config based on enabled state
                if (form.settings.auto_responder_enabled) {
                    jQuery('#auto-responder-config').show();
                } else {
                    jQuery('#auto-responder-config').hide();
                }
            }
            if (form.settings.auto_responder_subject !== undefined) {
                jQuery('#auto-responder-subject').val(form.settings.auto_responder_subject);
            }
            if (form.settings.auto_responder_message !== undefined) {
                jQuery('#auto-responder-message').val(form.settings.auto_responder_message);
            }
            if (form.settings.auto_responder_format !== undefined) {
                jQuery('input[name="auto-responder-format"][value="' + form.settings.auto_responder_format + '"]').prop('checked', true);
                
                // Update button visibility after setting format
                if (form.settings.auto_responder_format === 'html') {
                    jQuery('#insert-auto-responder-template').show();
                    jQuery('#insert-auto-responder-plain-template').hide();
                } else if (form.settings.auto_responder_format === 'plain') {
                    jQuery('#insert-auto-responder-template').hide();
                    jQuery('#insert-auto-responder-plain-template').show();
                }
            }
            
            // Load Mailchimp integration settings
            if (form.settings.enable_mailchimp !== undefined) {
                jQuery('#enable-mailchimp').prop('checked', form.settings.enable_mailchimp);
            }
            if (form.settings.mailchimp_api_key) {
                jQuery('#mailchimp-api-key').val(form.settings.mailchimp_api_key);
            }
            if (form.settings.mailchimp_list_id) {
                jQuery('#mailchimp-list-id').val(form.settings.mailchimp_list_id);
            }
            if (form.settings.mailchimp_email_field) {
                jQuery('#mailchimp-email-field').val(form.settings.mailchimp_email_field);
            }
            if (form.settings.mailchimp_name_field) {
                jQuery('#mailchimp-name-field').val(form.settings.mailchimp_name_field);
            }
            if (form.settings.mailchimp_double_optin !== undefined) {
                jQuery('#mailchimp-double-optin').prop('checked', form.settings.mailchimp_double_optin);
            }
            
            // Load HubSpot integration settings
            if (form.settings.enable_hubspot !== undefined) {
                jQuery('#enable-hubspot').prop('checked', form.settings.enable_hubspot);
            }
            if (form.settings.hubspot_api_key) {
                jQuery('#hubspot-api-key').val(form.settings.hubspot_api_key);
            }
            if (form.settings.hubspot_portal_id) {
                jQuery('#hubspot-portal-id').val(form.settings.hubspot_portal_id);
            }
            if (form.settings.hubspot_email_field) {
                jQuery('#hubspot-email-field').val(form.settings.hubspot_email_field);
            }
            if (form.settings.hubspot_firstname_field) {
                jQuery('#hubspot-firstname-field').val(form.settings.hubspot_firstname_field);
            }
            if (form.settings.hubspot_lastname_field) {
                jQuery('#hubspot-lastname-field').val(form.settings.hubspot_lastname_field);
            }
        }
    }

    // Initialize with a default email notification if none exist
    function initializeDefaultEmailNotification() {
        var emailNotifications = window.connect2formEmailNotifications || [];
        if (emailNotifications.length === 0) {
            var defaultNotification = {
                enabled: true,
                name: 'Admin Notification',
                to: getAdminEmail(),
                from: getAdminEmail(),
                subject: 'New form submission from {site_name}',
                message: generateDefaultEmailTemplate(),
                bcc: '',
                cc: '',
                reply_to: '',
                attachments: false
            };
            emailNotifications.push(defaultNotification);
            window.connect2formEmailNotifications = emailNotifications;
            renderEmailNotificationsList();
        }
    }

    // Main initialization function
    function initializeConnect2Form() {
        var $ = jQuery;
        
        // Check if we're on a page with tabs before trying to initialize them
        var $tabLinks = $('.tab-link');
        var $tabContents = $('.form-builder-tab-content');
        
        // Only initialize tabs if tab elements are present
        if ($tabLinks.length > 0 && $tabContents.length > 0) {
            // Try to initialize tab functionality
            var tabInitSuccess = false;
            var attempts = 0;
            var maxAttempts = 10;
            
            function tryInitTabs() {
                attempts++;
                
                tabInitSuccess = initTabFunctionality($);
                
                if (!tabInitSuccess && attempts < maxAttempts) {
                    setTimeout(tryInitTabs, 100);
                } else if (attempts >= maxAttempts) {
                    console.error('Failed to initialize tabs after', maxAttempts, 'attempts');
                }
            }
            
            // Start trying to initialize tabs
            tryInitTabs();
        }
        
        // Initialize form builder
        initFormBuilder($);
        
        // Initialize default message values if fields are empty
        initializeDefaultMessages();

        // Add CSS for CAPTCHA preview
        var style = document.createElement('style');
        style.textContent = `
            .recaptcha-preview {
                margin: 10px 0;
            }
            .g-recaptcha-preview {
                border: 1px solid #d3d3d3;
                border-radius: 3px;
                padding: 10px;
                display: inline-block;
            }
            .recaptcha-box {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 5px;
            }
            .recaptcha-checkbox {
                width: 24px;
                height: 24px;
                border: 2px solid #c1c1c1;
                border-radius: 2px;
            }
            .recaptcha-text {
                color: #000;
                font-size: 14px;
            }
            .recaptcha-badge {
                padding: 5px 10px;
                font-size: 12px;
                color: #555;
                text-align: center;
            }
            .g-recaptcha-preview.dark {
                background: #f9f9f9;
                border-color: #555;
            }
            .g-recaptcha-preview.dark .recaptcha-text {
                color: #fff;
            }
        `;
        document.head.appendChild(style);

        // Email Notifications Tab Logic
        // Global email notifications array - shared across all functions
        if (typeof window.connect2formEmailNotifications === 'undefined') {
            window.connect2formEmailNotifications = [];
        }
        var emailNotifications = window.connect2formEmailNotifications;


        // Call initialization after form data is loaded
        // initializeDefaultEmailNotification(); // Moved to after form data loading




        /**
         * Generate default email template with all form fields
         */

        function generateDefaultEmailTemplate() {
            var template = '<!DOCTYPE html>\n<html>\n<head>\n<meta charset="UTF-8">\n<meta name="viewport" content="width=device-width, initial-scale=1.0">\n<title>New Form Submission</title>\n</head>\n<body style="margin: 0; padding: 0; background-color: #f4f6f8; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;">\n';
            
            // Main container
            template += '<div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border-radius: 12px; overflow: hidden;">\n';
            
            // Header with gradient background
            template += '<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px 30px; text-align: center; position: relative;">\n';
            template += '<div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url(\'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>\') repeat; opacity: 0.3;"></div>\n';
            template += '<div style="position: relative; z-index: 1;">\n';
            template += '<div style="width: 60px; height: 60px; background: rgba(255,255,255,0.2); border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center;">\n';
            template += '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">\n';
            template += '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>\n';
            template += '<polyline points="22,6 12,13 2,6"></polyline>\n';
            template += '</svg>\n';
            template += '</div>\n';
            template += '<h1 style="color: #ffffff; margin: 0; font-size: 32px; font-weight: 700; letter-spacing: -0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.1);">New Form Submission</h1>\n';
            template += '<p style="color: rgba(255,255,255,0.9); margin: 15px 0 0 0; font-size: 16px; font-weight: 400;">You have received a new submission from your contact form</p>\n';
            template += '</div>\n';
            template += '</div>\n\n';
            
            var fields = [];
            
            // Get all form fields
            $('.form-field').each(function() {
                var $field = $(this);
                var fieldData = $field.data('field-data');
                
                if (fieldData && fieldData.label) {
                    var fieldId = fieldData.id;
                    var fieldLabel = fieldData.label;
                    var fieldType = fieldData.type;
                    
                    // Skip submit buttons and other non-input fields
                    if (fieldType !== 'submit' && fieldType !== 'html' && fieldType !== 'captcha') {
                        fields.push({
                            id: fieldId,
                            label: fieldLabel,
                            type: fieldType
                        });
                    }
                }
            });
            
            // Content area
            template += '<div style="padding: 40px 30px;">\n';
            
            // Add a subtle section header
            template += '<div style="margin-bottom: 30px; text-align: center;">\n';
            template += '<h2 style="color: #2d3748; margin: 0; font-size: 20px; font-weight: 600; letter-spacing: -0.3px;">Form Details</h2>\n';
            template += '<div style="width: 40px; height: 3px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 10px auto 0; border-radius: 2px;"></div>\n';
            template += '</div>\n';
            
            // Create modern card-style layout for fields
            fields.forEach(function(field, index) {
                template += '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 16px; overflow: hidden; transition: all 0.3s ease;">\n';
                template += '<div style="background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%); padding: 16px 20px; border-bottom: 1px solid #e2e8f0;">\n';
                template += '<h3 style="color: #2d3748; margin: 0; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">' + field.label + '</h3>\n';
                template += '</div>\n';
                template += '<div style="padding: 20px; background: #ffffff;">\n';
                template += '<p style="color: #4a5568; margin: 0; font-size: 16px; line-height: 1.6; word-break: break-word;">{' + fieldLabel + '}</p>\n';
                template += '</div>\n';
                template += '</div>\n';
            });
            
            template += '</div>\n\n';
            
            // Professional footer with enhanced design
            template += '<div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 40px 30px; border-top: 1px solid #e2e8f0;">\n';
            
            // Decorative element
            template += '<div style="text-align: center; margin-bottom: 30px;">\n';
            template += '<div style="width: 60px; height: 4px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 0 auto; border-radius: 2px;"></div>\n';
            template += '</div>\n';
            
            // Site information in a modern card
            template += '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 25px; margin-bottom: 20px;">\n';
            template += '<h3 style="color: #2d3748; margin: 0 0 15px 0; font-size: 16px; font-weight: 600;">Submission Information</h3>\n';
            template += '<div style="display: flex; flex-wrap: wrap; gap: 15px;">\n';
            template += '<div style="flex: 1; min-width: 200px;">\n';
            template += '<p style="color: #718096; margin: 0 0 8px 0; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px;">Website</p>\n';
            template += '<p style="color: #2d3748; margin: 0; font-size: 14px; font-weight: 500;"><a href="{site_url}" style="color: #667eea; text-decoration: none; font-weight: 600;">{site_name}</a></p>\n';
            template += '</div>\n';
            template += '<div style="flex: 1; min-width: 200px;">\n';
            template += '<p style="color: #718096; margin: 0 0 8px 0; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px;">Submitted</p>\n';
            template += '<p style="color: #2d3748; margin: 0; font-size: 14px; font-weight: 500;">{submission_date}</p>\n';
            template += '</div>\n';
            template += '<div style="flex: 1; min-width: 200px;">\n';
            template += '<p style="color: #718096; margin: 0 0 8px 0; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px;">IP Address</p>\n';
            template += '<p style="color: #2d3748; margin: 0; font-size: 14px; font-weight: 500; font-family: \'Monaco\', \'Menlo\', \'Ubuntu Mono\', monospace; background: #f7fafc; padding: 4px 8px; border-radius: 4px; display: inline-block;">{ip_address}</p>\n';
            template += '</div>\n';
            template += '</div>\n';
            template += '</div>\n';
            
            // Branding footer
            template += '<div style="text-align: center; padding-top: 20px; border-top: 1px solid #e2e8f0;">\n';
            template += '<p style="color: #a0aec0; margin: 0; font-size: 12px; font-weight: 400;">Powered by <strong style="color: #667eea;">Connect2Form</strong></p>\n';
            template += '</div>\n';
            
            template += '</div>\n';
            template += '</div>\n';
            template += '</body>\n</html>';
            
            return template;
        }


        /**
         * Initialize default message values if fields are empty
         */
        function initializeDefaultMessages() {
            // Set default error message if empty
            if (!$('#error-message').val()) {
                $('#error-message').val('Please fix the errors below and try again.');
            }
            
            // Set default submit button text if empty
            if (!$('#submit-button-text').val()) {
                $('#submit-button-text').val('Submit');
            }
            
            // Set default required field message if empty
            if (!$('#required-field-message').val()) {
                $('#required-field-message').val('This field is required.');
            }
            
            // Set default thank you message if empty
            if (!$('#thank-you-message').val()) {
                $('#thank-you-message').val('Thank you! Your form has been submitted successfully. We will get back to you soon.');
            }
        }


        $(document).on('click', '#add-email-notification', function() {
            showEmailNotificationEditor();
        });

        $(document).on('click', '.edit-email-notification', function() {
            var idx = $(this).data('idx');
            showEmailNotificationEditor(idx);
        });
        $(document).on('click', '.delete-email-notification', function() {
            var idx = $(this).data('idx');
            if (confirm('Delete this notification?')) {
                var emailNotifications = window.connect2formEmailNotifications || [];
                emailNotifications.splice(idx, 1);
                window.connect2formEmailNotifications = emailNotifications;
                renderEmailNotificationsList();
                
                // Auto-save email notification settings
                saveEmailNotificationSettings();
            }
        });

        // Always render the notifications list on page load
        if (typeof window.connect2formEmailNotifications === 'undefined') {
            window.connect2formEmailNotifications = [];
        }
        emailNotifications = window.connect2formEmailNotifications;
        
        
        // Load form data if editing an existing form
        if (connect2formCF.formData) {
            // Load all form settings including email notifications
            loadForm(connect2formCF.formData);
            
            // Ensure auto-responder message is loaded after all initialization
            setTimeout(function() {
                if (connect2formCF.formData.settings && connect2formCF.formData.settings.auto_responder_message !== undefined) {
                    jQuery('#auto-responder-message').val(connect2formCF.formData.settings.auto_responder_message);
                }
                
                // Also ensure auto-responder format is set correctly
                if (connect2formCF.formData.settings && connect2formCF.formData.settings.auto_responder_format !== undefined) {
                    jQuery('input[name="auto-responder-format"][value="' + connect2formCF.formData.settings.auto_responder_format + '"]').prop('checked', true);
                    
                    // Update button visibility
                    if (connect2formCF.formData.settings.auto_responder_format === 'html') {
                        jQuery('#insert-auto-responder-template').show();
                        jQuery('#insert-auto-responder-plain-template').hide();
                    } else if (connect2formCF.formData.settings.auto_responder_format === 'plain') {
                        jQuery('#insert-auto-responder-template').hide();
                        jQuery('#insert-auto-responder-plain-template').show();
                    }
                }
            }, 500);
        } else {
            // No form data - initialize with default notification
            initializeDefaultEmailNotification();
        }
        
        // Initialize copy buttons
        initCopyButtons();
        
        // Reset email notifications when form changes
        $(document).on('change', '#form-title', function() {
            // Reset email notifications when form title changes (new form)
            if (!connect2formCF.currentFormId || connect2formCF.currentFormId === 0) {
                emailNotifications = [];
                window.connect2formEmailNotifications = emailNotifications;
                renderEmailNotificationsList();
            }
        });



        // Initialize integration settings handlers
        function initIntegrationHandlers() {
            // Handle Mailchimp integration toggle
            $('#enable-mailchimp').on('change', function() {
                var $panel = $('#mailchimp-settings');
                if ($(this).is(':checked')) {
                    $panel.slideDown();
                } else {
                    $panel.slideUp();
                }
            });

            // Handle HubSpot integration toggle  
            $('#enable-hubspot').on('change', function() {
                var $panel = $('#hubspot-settings');
                if ($(this).is(':checked')) {
                    $panel.slideDown();
                } else {
                    $panel.slideUp();
                }
            });

            // Initialize panel visibility on page load
            if ($('#enable-mailchimp').is(':checked')) {
                $('#mailchimp-settings').show();
            }
            if ($('#enable-hubspot').is(':checked')) {
                $('#hubspot-settings').show();
            }
        }

        // Initialize integration handlers
        initIntegrationHandlers();
    }

    // Wait for DOM to be ready and then initialize
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeConnect2Form);
    } else {
        // DOM is already ready
        initializeConnect2Form();
    }

    /**
     * Initialize sortable fields
     */
    function initSortableFields() {
        $('#form-fields').sortable({
            handle: '.field-header',
            placeholder: 'field-placeholder',
            start: function(e, ui) {
                ui.placeholder.height(ui.item.height());
                ui.placeholder.addClass('field-placeholder');
            },
            stop: function(e, ui) {
                // Update field order in the preview
                updateFieldOrder();
            }
        });
    }

    /**
     * Update field order in the preview
     */
    function updateFieldOrder() {
        var $fields = $('#form-fields .form-field');
        $fields.each(function(index) {
            $(this).attr('data-field-order', index);
        });
    }

    /**
     * Add field to form
     */
    function addField(type) {
        var fieldId = 'field_' + Date.now();
        var isCaptcha = type === 'captcha';
        var $field = $('<div class="form-field" data-field-type="' + type + '" data-field-id="' + fieldId + '"></div>');
        
        // Generate default label based on field type
        var defaultLabel = getDefaultFieldLabel(type);
        
        // Add field header with label and actions
        var $header = $('<div class="field-header"></div>');
        var $label = $('<span class="field-label">' + defaultLabel + '<span class="required-asterisk" style="color: #dc3232; display: none;"> *</span></span>');
        var $actions = $('<div class="field-actions"></div>');
        
        // Add drag handle
        $header.prepend('<span class="dashicons dashicons-menu field-drag-handle"></span>');
        
        // Add edit and delete buttons with dashicons
        $actions.append('<button type="button" class="edit-field" title="Edit Field"><span class="dashicons dashicons-edit"></span></button>');
        $actions.append('<button type="button" class="delete-field" title="Delete Field"><span class="dashicons dashicons-trash"></span></button>');
        
        // Add layout indicator
        var $layoutIndicator = $('<span class="layout-indicator" title="Layout: Single Column">1</span>');
        $header.append($layoutIndicator);
        
        $header.append($label);
        $header.append($actions);
        $field.append($header);
        
        // Add field preview
        var $preview = $('<div class="field-preview"></div>');
        $field.append($preview);
        
        // Add to form
        $('#form-fields').append($field);
        
        // Initialize field preview with default data
        var data = {
            type: type,
            id: fieldId,
            label: defaultLabel,
            description: '',
            required: false,
            placeholder: '',
            minlength: '',
            maxlength: '',
            css_class: '',
            size: 'medium',
            default_value: '',
            validation_message: getDefaultValidationMessage(type),
            layout: 'single'
        };
        
        // Set UTM-specific defaults
        if (type === 'utm') {
            data.utm_source = true;
            data.utm_medium = true;
            data.utm_campaign = true;
            data.utm_term = false;
            data.utm_content = false;
            data.utm_label = 'Campaign Tracking';
            data.label = 'Campaign Tracking';
        }
        
        // Set CAPTCHA-specific defaults
        if (type === 'captcha') {
            data.captcha_type = 'v2_checkbox';
            data.captcha_theme = 'light';
            data.captcha_size = 'normal';
            data.label = 'reCAPTCHA';
        }
        
        // Store field data in the field element
        $field.data('field-data', data);
        
        updateFieldPreview($field, data);

        // Update field order
        updateFieldOrder();
        
        // Update all dependent field dropdowns
        updateAllDependentFieldDropdowns();
    }

    /**
     * Add default fields for new forms
     */
    function addDefaultFieldsForNewForm() {
        // Check if this is a new form (no form ID or empty fields)
        // Convert to number to handle both string '0' and number 0
        var formId = parseInt(connect2formCF.currentFormId) || 0;
        var isNewForm = formId === 0;
        var hasNoFields = $('#form-fields .form-field').length === 0;
        
        if (isNewForm && hasNoFields) {
            // Add default fields in order: Name, Email, Phone, Message
            
            // 1. Name field
            addField('text');
            var $nameField = $('#form-fields .form-field').last();
            var nameData = $nameField.data('field-data') || {};
            nameData.label = 'Name';
            nameData.placeholder = 'Your Name';
            nameData.required = true;
            $nameField.data('field-data', nameData);
            updateFieldPreview($nameField, nameData);
            
            // 2. Email field
            addField('email');
            var $emailField = $('#form-fields .form-field').last();
            var emailData = $emailField.data('field-data') || {};
            emailData.label = 'Email';
            emailData.placeholder = 'your@email.com';
            emailData.required = true;
            $emailField.data('field-data', emailData);
            updateFieldPreview($emailField, emailData);
            
            // 3. Phone field
            addField('phone');
            var $phoneField = $('#form-fields .form-field').last();
            var phoneData = $phoneField.data('field-data') || {};
            phoneData.label = 'Phone Number';
            phoneData.placeholder = 'Your Phone Number';
            phoneData.required = false;
            $phoneField.data('field-data', phoneData);
            updateFieldPreview($phoneField, phoneData);
            
            // 4. Message field
            addField('textarea');
            var $messageField = $('#form-fields .form-field').last();
            var messageData = $messageField.data('field-data') || {};
            messageData.label = 'Message';
            messageData.placeholder = 'Your message...';
            messageData.required = true;
            $messageField.data('field-data', messageData);
            updateFieldPreview($messageField, messageData);
            
            // Update field order
            updateFieldOrder();
        }
    }

    /**
     * Get default field label based on field type
     */
    function getDefaultFieldLabel(type) {
        var labels = {
            'text': 'Text Field',
            'textarea': 'Text Area',
            'email': 'Email Address',
            'number': 'Number',
            'date': 'Date',
            'phone': 'Phone Number',
            'select': 'Dropdown',
            'radio': 'Radio Buttons',
            'checkbox': 'Checkboxes',
            'file': 'File Upload',
            'utm': 'UTM Tracking',
            'captcha': 'reCAPTCHA',
            'consent': 'Consent',
            'submit': 'Submit Button'
        };
        return labels[type] || 'Field';
    }

    /**
     * Get default validation message based on field type
     */
    function getDefaultValidationMessage(type) {
        var messages = {
            'text': 'This field is required.',
            'textarea': 'This field is required.',
            'email': 'Please enter a valid email address.',
            'number': 'Please enter a valid number.',
            'date': 'Please enter a valid date.',
            'phone': 'Please enter a valid phone number.',
            'select': 'Please select an option.',
            'radio': 'Please select an option.',
            'checkbox': 'Please select at least one option.',
            'file': 'Please select a file.',
            'utm': 'UTM tracking data will be captured automatically.',
            'captcha': 'Please complete the reCAPTCHA.',
            'consent': 'You must agree to the terms before submitting.',
            'submit': ''
        };
        return messages[type] || 'This field is required.';
    }

    /**
     * Initialize field actions
     */
    function initFieldActions() {
        // Edit field
        $(document).on('click', '.field-actions .edit-field', function(e) {
            e.stopPropagation();
            var $field = $(this).closest('.form-field');
            
            
            // Close all other field accordions
            $('.form-field').not($field).removeClass('selected').find('.field-settings-accordion').slideUp();
            
            // Check if this field is already selected
            var wasSelected = $field.hasClass('selected');
            
            // Remove selected class from all fields
            $('.form-field').removeClass('selected');
            
            if (!wasSelected) {
                // Open this field's accordion
                $field.addClass('selected');
                var $accordion = $field.find('.field-settings-accordion');
                
                // Create accordion if it doesn't exist
                if ($accordion.length === 0) {
                    showFieldSettings($field);
                    $accordion = $field.find('.field-settings-accordion');
                }
                
                // Show the accordion with a small delay to ensure DOM is ready
                setTimeout(function() {
                    $accordion.slideDown();
                }, 10);
            }
        });

        // Delete field
        $(document).on('click', '.field-actions .delete-field', function(e) {
            e.stopPropagation();
            if (confirm('Are you sure you want to delete this field?')) {
                $(this).closest('.form-field').remove();
                updateAllDependentFieldDropdowns();
            }
        });
    }

    /**
     * Show field settings
     */
    function showFieldSettings($field) {
        // Get basic field data from the field element
        var fieldType = $field.data('field-type');
        var fieldId = $field.data('field-id');
        var fieldData = $field.data('field-data') || {};
        
        // If fieldData is a string (JSON), parse it
        if (typeof fieldData === 'string') {
            try {
                fieldData = JSON.parse(fieldData);
            } catch (e) {
                fieldData = {};
            }
        }
        
        // Create the accordion settings container
        var $accordion = createFieldSettingsAccordion($field, fieldType);
        
        // Update settings in the accordion
        updateAccordionSettings($accordion, fieldData, fieldType);
        
        return $accordion;
    }

    /**
     * Create field settings accordion
     */
    function createFieldSettingsAccordion($field, fieldType) {
        var fieldId = $field.data('field-id');
        var accordionHtml = '<div class="field-settings-accordion">' +
            '<div class="field-settings-content">';
        
        // Only show basic settings for non-UTM and non-CAPTCHA fields
        if (fieldType !== 'utm' && fieldType !== 'captcha') {
            accordionHtml +=
                '<div class="field-setting">' +
                    '<label for="field-label-' + fieldId + '">Label</label>' +
                    '<input type="text" id="field-label-' + fieldId + '" class="field-label-input widefat">' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-hide-label-' + fieldId + '"><input type="checkbox" id="field-hide-label-' + fieldId + '" class="field-hide-label-input"> Hide Label</label>' +
                    '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">Hide the field label on the frontend form</small>' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-description-' + fieldId + '">Description</label>' +
                    '<textarea id="field-description-' + fieldId + '" class="field-description-input widefat" rows="3"></textarea>' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-required-' + fieldId + '"><input type="checkbox" id="field-required-' + fieldId + '" class="field-required-input" data-field-id="' + fieldId + '"> Required</label>' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-placeholder-' + fieldId + '">Placeholder</label>' +
                    '<input type="text" id="field-placeholder-' + fieldId + '" class="field-placeholder-input widefat">' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-default-value-' + fieldId + '">Default Value</label>' +
                    '<input type="text" id="field-default-value-' + fieldId + '" class="field-default-value-input widefat">' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-css-class-' + fieldId + '">CSS Class</label>' +
                    '<input type="text" id="field-css-class-' + fieldId + '" class="field-css-class-input widefat">' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-size-' + fieldId + '">Size</label>' +
                    '<select id="field-size-' + fieldId + '" class="field-size-input">' +
                        '<option value="small">Small</option>' +
                        '<option value="medium" selected>Medium</option>' +
                        '<option value="large">Large</option>' +
                    '</select>' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-minlength-' + fieldId + '">Min Length</label>' +
                    '<input type="number" id="field-minlength-' + fieldId + '" class="field-minlength-input widefat" min="0">' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-maxlength-' + fieldId + '">Max Length</label>' +
                    '<input type="number" id="field-maxlength-' + fieldId + '" class="field-maxlength-input widefat" min="0">' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-validation-message-' + fieldId + '">Validation Message</label>' +
                    '<input type="text" id="field-validation-message-' + fieldId + '" class="field-validation-message-input widefat" placeholder="Enter custom validation message">' +
                    '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">Message shown when validation fails</small>' +
                '</div>' +
                '<div class="field-setting">' +
                    '<label for="field-layout-' + fieldId + '">Field Layout</label>' +
                    '<select id="field-layout-' + fieldId + '" class="field-layout-input">' +
                        '<option value="single">Single Column</option>' +
                        '<option value="two-column">Two Columns</option>' +
                        '<option value="three-column">Three Columns</option>' +
                    '</select>' +
                    '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">Choose how this field should be displayed</small>' +
                '</div>' +
                '<div class="field-setting conditional-logic-setting">' +
                    '<label for="field-conditional-enabled-' + fieldId + '"><input type="checkbox" id="field-conditional-enabled-' + fieldId + '" class="field-conditional-enabled-input"> Enable Conditional Logic</label>' +
                    '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">Show this field only when another field meets certain conditions</small>' +
                    '<div id="conditional-settings-' + fieldId + '" class="conditional-settings" style="display: none; margin-top: 15px; padding: 15px; background: #f0f0f0; border-radius: 4px;">' +
                        '<div class="conditional-row">' +
                            '<label for="field-dependent-field-' + fieldId + '">Show when field:</label>' +
                            '<select id="field-dependent-field-' + fieldId + '" class="field-dependent-field-input widefat">' +
                                '<option value="">Select a field...</option>' +
                            '</select>' +
                        '</div>' +
                        '<div class="conditional-row">' +
                            '<label for="field-condition-' + fieldId + '">Condition:</label>' +
                            '<select id="field-condition-' + fieldId + '" class="field-condition-input widefat">' +
                                '<option value="is_not_empty">is not empty</option>' +
                                '<option value="is_empty">is empty</option>' +
                                '<option value="equals">is equal to</option>' +
                                '<option value="not_equals">is not equal to</option>' +
                                '<option value="contains">contains</option>' +
                                '<option value="not_contains">does not contain</option>' +
                            '</select>' +
                        '</div>' +
                        '<div class="conditional-row" id="condition-value-row-' + fieldId + '" style="display: none;">' +
                            '<label for="field-condition-value-' + fieldId + '">Value:</label>' +
                            '<div id="condition-value-container-' + fieldId + '">' +
                                '<input type="text" id="field-condition-value-' + fieldId + '" class="field-condition-value-input widefat" placeholder="Enter the value to compare against">' +
                            '</div>' +
                            '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">For checkbox fields, you can specify multiple values separated by commas (e.g., "Option 1, Option 2")</small>' +
                        '</div>' +
                    '</div>' +
                '</div>';
        }
        
        // Add type-specific settings
        if (fieldType === 'select' || fieldType === 'radio' || fieldType === 'checkbox') {
            accordionHtml += '<div class="field-setting type-specific ' + fieldType + '-settings">' +
                '<label>Options</label>' +
                '<div id="field-options-' + fieldId + '" class="field-options-list"></div>' +
                '<button type="button" class="button add-option-btn" data-field-id="' + fieldId + '">Add Option</button>' +
            '</div>';
        } else if (fieldType === 'number') {
            accordionHtml += '<div class="field-setting type-specific number-settings">' +
                '<label for="field-min-' + fieldId + '">Minimum Value</label>' +
                '<input type="number" id="field-min-' + fieldId + '" class="field-min-input widefat">' +
                '<label for="field-max-' + fieldId + '">Maximum Value</label>' +
                '<input type="number" id="field-max-' + fieldId + '" class="field-max-input widefat">' +
            '</div>';
        } else if (fieldType === 'captcha') {
            accordionHtml += '<div class="field-setting type-specific captcha-settings">' +
                '<label for="field-captcha-type-' + fieldId + '">reCAPTCHA Type</label>' +
                '<select id="field-captcha-type-' + fieldId + '" class="field-captcha-type-input">' +
                    '<option value="v2_checkbox">v2 Checkbox</option>' +
                    '<option value="v2_invisible">v2 Invisible</option>' +
                    '<option value="v3">v3</option>' +
                '</select>' +
                '<label for="field-captcha-theme-' + fieldId + '">Theme</label>' +
                '<select id="field-captcha-theme-' + fieldId + '" class="field-captcha-theme-input">' +
                    '<option value="light">Light</option>' +
                    '<option value="dark">Dark</option>' +
                '</select>' +
                '<label for="field-captcha-size-' + fieldId + '">Size</label>' +
                '<select id="field-captcha-size-' + fieldId + '" class="field-captcha-size-input">' +
                    '<option value="normal">Normal</option>' +
                    '<option value="compact">Compact</option>' +
                '</select>' +
            '</div>';
        } else if (fieldType === 'file') {
            accordionHtml += '<div class="field-setting type-specific file-settings">' +
                '<label for="field-allowed-types-' + fieldId + '">Allowed File Types</label>' +
                '<input type="text" id="field-allowed-types-' + fieldId + '" class="field-allowed-types-input widefat" placeholder="jpg,jpeg,png,pdf,doc,docx,xls,xlsx">' +
                '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">Comma-separated file extensions (e.g., jpg,pdf,doc)</small>' +
                '<label for="field-max-size-' + fieldId + '">Maximum File Size</label>' +
                '<div style="display: flex; gap: 10px; align-items: center;">' +
                    '<input type="number" id="field-max-size-' + fieldId + '" class="field-max-size-input" style="flex: 1;" min="0.1" step="0.1" value="5">' +
                    '<select id="field-size-unit-' + fieldId + '" class="field-size-unit-input">' +
                        '<option value="KB">KB</option>' +
                        '<option value="MB" selected>MB</option>' +
                    '</select>' +
                '</div>' +
                '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">Maximum file size allowed for upload (minimum 0.1)</small>' +
                '<label for="field-max-files-' + fieldId + '">Maximum Number of Files</label>' +
                '<input type="number" id="field-max-files-' + fieldId + '" class="field-max-files-input widefat" min="1" max="10" value="1">' +
                '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">Maximum number of files that can be uploaded (1-10)</small>' +
            '</div>';
        } else if (fieldType === 'utm') {
            accordionHtml += '<div class="field-setting type-specific utm-settings">' +
                '<label>UTM Parameters to Track</label>' +
                '<div class="utm-parameters">' +
                    '<label><input type="checkbox" id="field-utm-source-' + fieldId + '" class="field-utm-source-input" checked> UTM Source (utm_source)</label>' +
                    '<label><input type="checkbox" id="field-utm-medium-' + fieldId + '" class="field-utm-medium-input" checked> UTM Medium (utm_medium)</label>' +
                    '<label><input type="checkbox" id="field-utm-campaign-' + fieldId + '" class="field-utm-campaign-input" checked> UTM Campaign (utm_campaign)</label>' +
                    '<label><input type="checkbox" id="field-utm-term-' + fieldId + '" class="field-utm-term-input"> UTM Term (utm_term)</label>' +
                    '<label><input type="checkbox" id="field-utm-content-' + fieldId + '" class="field-utm-content-input"> UTM Content (utm_content)</label>' +
                '</div>' +
                '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">Select which UTM parameters to automatically capture from the URL</small>' +
                '<label for="field-utm-label-' + fieldId + '">Field Label</label>' +
                '<input type="text" id="field-utm-label-' + fieldId + '" class="field-utm-label-input widefat" value="Campaign Tracking">' +
                '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">Label for the UTM tracking field (hidden by default)</small>' +
            '</div>';
        } else if (fieldType === 'consent') {
            accordionHtml += '<div class="field-setting type-specific consent-settings">' +
                '<label for="field-consent-text-' + fieldId + '">Consent Text</label>' +
                '<textarea id="field-consent-text-' + fieldId + '" class="field-consent-text-input widefat" rows="4" placeholder="I agree to the terms and conditions">I agree to the terms and conditions</textarea>' +
                '<small style="color: #666; font-size: 11px; margin-top: 3px; display: block;">Enter the consent text. You can add links by wrapping text with [link text](url) format.</small>' +
                '<div class="consent-link-manager" style="margin-top: 10px;">' +
                    '<label>Add Links to Consent Text</label>' +
                    '<div id="consent-links-' + fieldId + '" class="consent-links-list"></div>' +
                    '<button type="button" class="button add-consent-link-btn" data-field-id="' + fieldId + '">Add Link</button>' +
                '</div>' +
            '</div>';
        }
        
        accordionHtml += '</div></div>';
        
        // Remove any existing accordion before appending a new one
        $field.find('.field-settings-accordion').remove();
        var $accordion = $(accordionHtml);
        $field.append($accordion);
        
        // Initialize option buttons
        if (fieldType === 'select' || fieldType === 'radio' || fieldType === 'checkbox') {
            initOptionButtons($accordion, fieldId);
        }
        
        // Initialize consent link buttons
        if (fieldType === 'consent') {
            initConsentLinkButtons($accordion, fieldId);
        }
        
        // Populate dependent field dropdown
        populateDependentFieldDropdown(fieldId);
        
        return $accordion;
    }
    
    /**
     * Populate dependent field dropdown with available fields
     */
    function populateDependentFieldDropdown(currentFieldId) {
        var $dropdown = $('#field-dependent-field-' + currentFieldId);
        $dropdown.empty();
        $dropdown.append('<option value="">Select a field...</option>');
        
        $('.form-field').each(function() {
            var fieldId = $(this).data('field-id');
            var fieldType = $(this).data('field-type');
            var fieldLabel = $(this).find('.field-label').text();
            
            // Don't include the current field or submit/hidden/html fields
            if (fieldId !== currentFieldId && 
                fieldType !== 'submit' && 
                fieldType !== 'hidden' && 
                fieldType !== 'html' &&
                fieldType !== 'captcha') {
                $dropdown.append('<option value="' + fieldId + '">' + fieldLabel + '</option>');
            }
        });
    }
    
    /**
     * Update all dependent field dropdowns
     */
    function updateAllDependentFieldDropdowns() {
        $('.form-field').each(function() {
            var fieldId = $(this).data('field-id');
            populateDependentFieldDropdown(fieldId);
        });
    }
    
    /**
     * Update accordion settings with field data
     */
    function updateAccordionSettings($accordion, fieldData, fieldType) {
        var fieldId = $accordion.closest('.form-field').data('field-id');
        
        // Only update basic settings for non-UTM and non-CAPTCHA fields
        if (fieldType !== 'utm' && fieldType !== 'captcha') {
            // Update basic settings
            $('#field-label-' + fieldId).val(fieldData.label || '');
            $('#field-description-' + fieldId).val(fieldData.description || '');
            $('#field-required-' + fieldId).prop('checked', fieldData.required || false);
            $('#field-placeholder-' + fieldId).val(fieldData.placeholder || '');
            $('#field-default-value-' + fieldId).val(fieldData.default_value || '');
            $('#field-css-class-' + fieldId).val(fieldData.css_class || '');
            $('#field-size-' + fieldId).val(fieldData.size || 'medium');
            $('#field-minlength-' + fieldId).val(fieldData.minlength || '');
            $('#field-maxlength-' + fieldId).val(fieldData.maxlength || '');
            $('#field-validation-message-' + fieldId).val(fieldData.validation_message || getDefaultValidationMessage(fieldType));
            $('#field-layout-' + fieldId).val(fieldData.layout || 'single');
            
            // Update conditional logic settings
            $('#field-conditional-enabled-' + fieldId).prop('checked', fieldData.conditional_enabled || false);
            $('#conditional-settings-' + fieldId).toggle(fieldData.conditional_enabled);

            if (fieldData.conditional_enabled) {
                $('#field-dependent-field-' + fieldId).val(fieldData.conditional_dependent_field || '');
                $('#field-condition-' + fieldId).val(fieldData.conditional_condition || 'is_not_empty');
                $('#condition-value-row-' + fieldId).toggle(fieldData.conditional_condition === 'equals' || fieldData.conditional_condition === 'not_equals' || fieldData.conditional_condition === 'contains' || fieldData.conditional_condition === 'not_contains');
                $('#field-condition-value-' + fieldId).val(fieldData.conditional_value || '');
            }
        }
        
        // Update type-specific settings
        if (fieldType === 'select' || fieldType === 'radio' || fieldType === 'checkbox') {
            var options = fieldData.options || [];
            var $optionsList = $('#field-options-' + fieldId);
            $optionsList.empty();
            options.forEach(function(option) {
                $optionsList.append('<div class="option-item"><input type="text" value="' + option + '"><button type="button" class="remove-option">Remove</button></div>');
            });
        } else if (fieldType === 'number') {
            $('#field-min-' + fieldId).val(fieldData.min || '');
            $('#field-max-' + fieldId).val(fieldData.max || '');
        } else if (fieldType === 'captcha') {
            $('#field-captcha-type-' + fieldId).val(fieldData.captcha_type || 'v2_checkbox');
            $('#field-captcha-theme-' + fieldId).val(fieldData.captcha_theme || 'light');
            $('#field-captcha-size-' + fieldId).val(fieldData.captcha_size || 'normal');
        } else if (fieldType === 'file') {
            $('#field-allowed-types-' + fieldId).val(fieldData.allowed_types || '');
            $('#field-max-size-' + fieldId).val(fieldData.max_size || '5');
            $('#field-size-unit-' + fieldId).val(fieldData.size_unit || 'MB');
            $('#field-max-files-' + fieldId).val(fieldData.max_files || '1');
        } else if (fieldType === 'utm') {
            $('#field-utm-source-' + fieldId).prop('checked', fieldData.utm_source !== false);
            $('#field-utm-medium-' + fieldId).prop('checked', fieldData.utm_medium !== false);
            $('#field-utm-campaign-' + fieldId).prop('checked', fieldData.utm_campaign !== false);
            $('#field-utm-term-' + fieldId).prop('checked', fieldData.utm_term || false);
            $('#field-utm-content-' + fieldId).prop('checked', fieldData.utm_content || false);
            $('#field-utm-label-' + fieldId).val(fieldData.utm_label || 'Campaign Tracking');
        }
        
        // Bind change events
        bindAccordionChangeEvents($accordion, fieldId);
    }
    
    /**
     * Initialize option buttons for select/radio/checkbox fields
     */
    function initOptionButtons($accordion, fieldId) {
        // Add option button click handler
        $accordion.find('.add-option-btn').off('click').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var $optionsList = $('#field-options-' + fieldId);
            var newOptionHtml = '<div class="option-item">' +
                '<input type="text" value="" placeholder="Enter option text">' +
                '<button type="button" class="remove-option">Remove</button>' +
                '</div>';
            $optionsList.append(newOptionHtml);
            
            // Focus on the new input for better UX
            $optionsList.find('.option-item:last-child input').focus();
        });
        
        // Remove option button click handler
        $accordion.off('click', '.remove-option').on('click', '.remove-option', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).closest('.option-item').remove();
            
            // Update preview after removing option
            setTimeout(function() {
                var $field = $accordion.closest('.form-field');
                var fieldData = getFieldData($field);
                updateFieldPreview($field, fieldData);
            }, 100);
        });
        
        // Handle option input events to prevent interference
        $accordion.off('click focus blur', '.option-item input').on('click focus blur', '.option-item input', function(e) {
            e.stopPropagation();
        });
    }
    
    /**
     * Initialize consent link buttons
     */
    function initConsentLinkButtons($accordion, fieldId) {
        // Add consent link button click handler
        $accordion.find('.add-consent-link-btn').off('click').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var $linksList = $('#consent-links-' + fieldId);
            var linkIndex = $linksList.find('.consent-link-item').length;
            var newLinkHtml = '<div class="consent-link-item" style="margin-bottom: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">' +
                '<div style="display: flex; gap: 10px; margin-bottom: 5px;">' +
                    '<input type="text" class="consent-link-text" placeholder="Link text (e.g., privacy policy)" style="flex: 1;">' +
                    '<input type="url" class="consent-link-url" placeholder="URL" style="flex: 1;">' +
                '</div>' +
                '<div style="display: flex; gap: 10px; align-items: center;">' +
                    '<select class="consent-link-target" style="flex: 1;">' +
                        '<option value="_self">Same tab</option>' +
                        '<option value="_blank">New tab</option>' +
                    '</select>' +
                    '<button type="button" class="button remove-consent-link">Remove</button>' +
                '</div>' +
                '</div>';
            $linksList.append(newLinkHtml);
            
            // Focus on the first input for better UX
            $linksList.find('.consent-link-item:last-child .consent-link-text').focus();
        });
        
        // Remove consent link button click handler
        $accordion.off('click', '.remove-consent-link').on('click', '.remove-consent-link', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).closest('.consent-link-item').remove();
            
            // Update preview after removing link
            setTimeout(function() {
                var $field = $accordion.closest('.form-field');
                var fieldData = getFieldData($field);
                updateFieldPreview($field, fieldData);
            }, 100);
        });
        
        // Handle consent link input events to prevent interference
        $accordion.off('click focus blur', '.consent-link-item input, .consent-link-item select').on('click focus blur', '.consent-link-item input, .consent-link-item select', function(e) {
            e.stopPropagation();
        });
    }
    
    /**
     * Bind change events for accordion inputs
     */
    function bindAccordionChangeEvents($accordion, fieldId) {
        // Remove existing event handlers to prevent duplicates
        $accordion.off('change input', 'input, select, textarea');
        
        // Bind events using event delegation for better performance
        $accordion.on('change input', 'input, select, textarea', function(e) {
            // Skip if this is a newly added option input (prevent immediate triggering)
            if ($(this).closest('.option-item').length > 0 && !$(this).data('initialized')) {
                $(this).data('initialized', true);
                return;
            }
            
            // Skip option inputs to prevent interference with editing
            if ($(this).closest('.option-item').length > 0) {
                return;
            }
            
            var $field = $accordion.closest('.form-field');
            var fieldData = getFieldData($field);
            
            // Update field preview
            updateFieldPreview($field, fieldData);
            
            // Update field header label if label input changed
            if ($(this).hasClass('field-label-input')) {
                var newLabel = $(this).val() || getDefaultFieldLabel(fieldData.type);
                $field.find('.field-header .field-label').text(newLabel);
            }
            
            // Update validation message if validation message input changed
            if ($(this).hasClass('field-validation-message-input')) {
                var newValidationMessage = $(this).val() || getDefaultValidationMessage(fieldData.type);
                // You can add visual feedback here if needed
            }
            
            // Store updated data back to the field element
            $field.data('field-data', fieldData);
        });
        
        // Special handling for required checkbox - use direct binding instead of delegation
        var $requiredCheckbox = $accordion.find('.field-required-input');
        $requiredCheckbox.off('change click').on('change click', function(e) {
            
            var $field = $accordion.closest('.form-field');
            var fieldData = getFieldData($field);
            
            
            updateFieldPreview($field, fieldData);
            $field.data('field-data', fieldData);
        });
        
        // Special handling for conditional logic enabled checkbox
        var $conditionalEnabledCheckbox = $accordion.find('.field-conditional-enabled-input');
        $conditionalEnabledCheckbox.off('change').on('change', function(e) {
            
            var $field = $accordion.closest('.form-field');
            var fieldData = getFieldData($field);
            
            fieldData.conditional_enabled = $(this).is(':checked');
            $('#conditional-settings-' + fieldId).toggle(fieldData.conditional_enabled);
            
            updateFieldPreview($field, fieldData);
            $field.data('field-data', fieldData);
        });

        // Special handling for conditional dependent field
        var $conditionalDependentFieldSelect = $accordion.find('.field-dependent-field-input');
        $conditionalDependentFieldSelect.off('change').on('change', function(e) {
            
            var $field = $accordion.closest('.form-field');
            var fieldData = getFieldData($field);
            
            fieldData.conditional_dependent_field = $(this).val();
            $('#condition-value-row-' + fieldId).toggle(fieldData.conditional_condition === 'equals' || fieldData.conditional_condition === 'not_equals' || fieldData.conditional_condition === 'contains' || fieldData.conditional_condition === 'not_contains');
            
            updateFieldPreview($field, fieldData);
            $field.data('field-data', fieldData);
        });

        // Special handling for conditional condition
        var $conditionalConditionSelect = $accordion.find('.field-condition-input');
        $conditionalConditionSelect.off('change').on('change', function(e) {
            
            var $field = $accordion.closest('.form-field');
            var fieldData = getFieldData($field);
            
            fieldData.conditional_condition = $(this).val();
            $('#condition-value-row-' + fieldId).toggle(fieldData.conditional_condition === 'equals' || fieldData.conditional_condition === 'not_equals' || fieldData.conditional_condition === 'contains' || fieldData.conditional_condition === 'not_contains');
            
            updateFieldPreview($field, fieldData);
            $field.data('field-data', fieldData);
        });

        // Special handling for conditional value input
        var $conditionalValueInput = $accordion.find('.field-condition-value-input');
        $conditionalValueInput.off('change').on('change', function(e) {
            
            var $field = $accordion.closest('.form-field');
            var fieldData = getFieldData($field);
            
            fieldData.conditional_value = $(this).val();
            updateFieldPreview($field, fieldData);
            $field.data('field-data', fieldData);
        });
        
        // Special handling for option inputs using event delegation
        $accordion.on('input', '.option-item input', function(e) {
            // Prevent event bubbling to avoid conflicts
            e.stopPropagation();
            
            // Add a small delay to prevent excessive updates
            clearTimeout($(this).data('timeout'));
            var timeout = setTimeout(function() {
                var $field = $accordion.closest('.form-field');
                var fieldData = getFieldData($field);
                updateFieldPreview($field, fieldData);
            }, 300);
            $(this).data('timeout', timeout);
        });
        
        // Handle option input focus to prevent accordion closing
        $accordion.on('focus', '.option-item input', function(e) {
            e.stopPropagation();
        });
        
        // Handle option input click to prevent accordion closing
        $accordion.on('click', '.option-item input', function(e) {
            e.stopPropagation();
        });
    }

    /**
     * Get field data
     */
    function getFieldData($field) {
        // Get the stored field data from the field element
        var data = $field.data('field-data') || {};
        
        // Ensure we have the basic field properties
        data.type = data.type || $field.data('field-type');
        data.id = data.id || $field.data('field-id');
        
        // Get current values from the accordion settings if the field has an accordion
        var $accordion = $field.find('.field-settings-accordion');
        if ($accordion.length > 0) {
            var fieldId = $field.data('field-id');
            
            // Only collect basic settings for non-UTM and non-CAPTCHA fields
            if (data.type !== 'utm' && data.type !== 'captcha') {
                data.label = $('#field-label-' + fieldId).val() || data.label || '';
                data.hide_label = $('#field-hide-label-' + fieldId).is(':checked');
                data.description = $('#field-description-' + fieldId).val() || data.description || '';
                data.required = $('#field-required-' + fieldId).is(':checked');
                data.placeholder = $('#field-placeholder-' + fieldId).val() || data.placeholder || '';
                data.minlength = $('#field-minlength-' + fieldId).val() || data.minlength || '';
                data.maxlength = $('#field-maxlength-' + fieldId).val() || data.maxlength || '';
                data.css_class = $('#field-css-class-' + fieldId).val() || data.css_class || '';
                data.size = $('#field-size-' + fieldId).val() || data.size || 'medium';
                data.default_value = $('#field-default-value-' + fieldId).val() || data.default_value || '';
                data.validation_message = $('#field-validation-message-' + fieldId).val() || data.validation_message || getDefaultValidationMessage(data.type);
                data.layout = $('#field-layout-' + fieldId).val() || data.layout || 'single';
                data.conditional_enabled = $('#field-conditional-enabled-' + fieldId).is(':checked');
                data.conditional_dependent_field = $('#field-dependent-field-' + fieldId).val();
                data.conditional_condition = $('#field-condition-' + fieldId).val();
                data.conditional_value = $('#field-condition-value-' + fieldId).val();
            }
            
            // Get type-specific data from accordion settings
            if (data.type === 'select' || data.type === 'radio' || data.type === 'checkbox') {
                data.options = [];
                $('#field-options-' + fieldId + ' .option-item input').each(function() {
                    var value = $(this).val();
                    if (value.trim() !== '') {
                        data.options.push(value);
                    }
                });
            } else if (data.type === 'number') {
                data.min = $('#field-min-' + fieldId).val() || data.min || '';
                data.max = $('#field-max-' + fieldId).val() || data.max || '';
            } else if (data.type === 'captcha') {
                data.captcha_type = $('#field-captcha-type-' + fieldId).val() || data.captcha_type || 'v2_checkbox';
                data.captcha_theme = $('#field-captcha-theme-' + fieldId).val() || data.captcha_theme || 'light';
                data.captcha_size = $('#field-captcha-size-' + fieldId).val() || data.captcha_size || 'normal';
                // Set default label for CAPTCHA fields
                data.label = 'reCAPTCHA';
            } else if (data.type === 'file') {
                data.allowed_types = $('#field-allowed-types-' + fieldId).val() || data.allowed_types || '';
                
                // Validate and enforce minimum max_size (0.1)
                var maxSize = parseFloat($('#field-max-size-' + fieldId).val()) || 5;
                if (maxSize < 0.1) {
                    maxSize = 0.1;
                    $('#field-max-size-' + fieldId).val('0.1');
                }
                data.max_size = maxSize.toString();
                
                data.size_unit = $('#field-size-unit-' + fieldId).val() || data.size_unit || 'MB';
                
                // Validate and enforce minimum max_files (1)
                var maxFiles = parseInt($('#field-max-files-' + fieldId).val()) || 1;
                if (maxFiles < 1) {
                    maxFiles = 1;
                    $('#field-max-files-' + fieldId).val('1');
                } else if (maxFiles > 10) {
                    maxFiles = 10;
                    $('#field-max-files-' + fieldId).val('10');
                }
                data.max_files = maxFiles.toString();
            } else if (data.type === 'utm') {
                data.utm_source = $('#field-utm-source-' + fieldId).is(':checked');
                data.utm_medium = $('#field-utm-medium-' + fieldId).is(':checked');
                data.utm_campaign = $('#field-utm-campaign-' + fieldId).is(':checked');
                data.utm_term = $('#field-utm-term-' + fieldId).is(':checked');
                data.utm_content = $('#field-utm-content-' + fieldId).is(':checked');
                data.utm_label = $('#field-utm-label-' + fieldId).val() || 'Campaign Tracking';
                // Set default label for UTM fields
                data.label = data.utm_label || 'Campaign Tracking';
            } else if (data.type === 'consent') {
                data.consent_text = $('#field-consent-text-' + fieldId).val() || 'I agree to the terms and conditions';
                
                // Collect consent links
                data.consent_links = [];
                $('#consent-links-' + fieldId + ' .consent-link-item').each(function() {
                    var linkText = $(this).find('.consent-link-text').val();
                    var linkUrl = $(this).find('.consent-link-url').val();
                    var linkTarget = $(this).find('.consent-link-target').val();
                    
                    if (linkText && linkUrl) {
                        data.consent_links.push({
                            text: linkText,
                            url: linkUrl,
                            target: linkTarget || '_self'
                        });
                    }
                });
                
                // Set default label for consent fields
                data.label = data.label || 'Consent';
            }
        }
        
        return data;
    }

    /**
     * Update field preview
     */
    function updateFieldPreview($field, data) {
        var $preview = $field.find('.field-preview');
        $preview.empty();
        
        // Store layout setting but don't apply it in the builder
        // Layout will only be applied on the frontend
        $field.attr('data-layout', data.layout || 'single');
        
        // Update layout indicator
        var layoutText = '1';
        var layoutTitle = 'Layout: Single Column';
        if (data.layout === 'two-column') {
            layoutText = '2';
            layoutTitle = 'Layout: Two Columns';
        } else if (data.layout === 'three-column') {
            layoutText = '3';
            layoutTitle = 'Layout: Three Columns';
        }
        // Update field header
        var $header = $field.find('.field-header');
        var $label = $header.find('.field-label');
        var $type = $header.find('.field-type');
        var $layoutIndicator = $header.find('.layout-indicator');
        
        // Update label text while preserving asterisk
        var labelText = data.label || getDefaultFieldLabel(data.type);
        var $asterisk = $label.find('.required-asterisk');
        if ($asterisk.length === 0) {
            // Create asterisk if it doesn't exist
            $asterisk = $('<span class="required-asterisk" style="color: #dc3232; display: none;"> *</span>');
            $label.html(labelText).append($asterisk);
        } else {
            // Update label text while preserving asterisk
            $label.contents().filter(function() {
                return this.nodeType === 3; // Text nodes
            }).remove();
            $label.prepend(labelText);
        }
        
        // Handle hide label setting
        if (data.hide_label) {
            $label.hide();
            $field.addClass('hide-label');
        } else {
            $label.show();
            $field.removeClass('hide-label');
        }
        
        // Update required asterisk visibility
        if (data.required) {
            $asterisk.show();
        } else {
            $asterisk.hide();
        }
        
        $type.text(data.type);
        
        // Update layout indicator
        if ($layoutIndicator.length === 0) {
            $layoutIndicator = $('<span class="layout-indicator" title="Layout: ' + (data.layout || 'single') + '">' + (data.layout === 'two-column' ? '2' : data.layout === 'three-column' ? '3' : '1') + '</span>');
            $label.before($layoutIndicator);
        } else {
            $layoutIndicator.text(data.layout === 'two-column' ? '2' : data.layout === 'three-column' ? '3' : '1');
            $layoutIndicator.attr('title', 'Layout: ' + (data.layout || 'single'));
        }
        
        // Add conditional logic indicator
        var $conditionalIndicator = $header.find('.conditional-indicator');
        if (data.conditional_enabled && data.conditional_dependent_field) {
            if ($conditionalIndicator.length === 0) {
                $conditionalIndicator = $('<span class="conditional-indicator" title="Conditional: Shows when ' + data.conditional_dependent_field + ' ' + data.conditional_condition + '">âš¡</span>');
                $label.after($conditionalIndicator);
            } else {
                $conditionalIndicator.attr('title', 'Conditional: Shows when ' + data.conditional_dependent_field + ' ' + data.conditional_condition);
            }
        } else {
            $conditionalIndicator.remove();
        }
        
        // Don't update form container layout in the builder
        // updateFormContainerLayout();
        
        // Create field preview based on type
        switch (data.type) {
            case 'text':
                var $input = $('<input type="text" class="' + data.css_class + '" placeholder="' + (data.placeholder || '') + '">');
                if (data.minlength) {
                    $input.attr('minlength', data.minlength);
                }
                if (data.maxlength) {
                    $input.attr('maxlength', data.maxlength);
                }
                if (data.required) {
                    $input.attr('required', 'required');
                }
                $preview.append($input);
                break;

            case 'textarea':
                var $textarea = $('<textarea class="' + data.css_class + '" placeholder="' + (data.placeholder || '') + '"></textarea>');
                if (data.minlength) {
                    $textarea.attr('minlength', data.minlength);
                }
                if (data.maxlength) {
                    $textarea.attr('maxlength', data.maxlength);
                }
                if (data.required) {
                    $textarea.attr('required', 'required');
                }
                $preview.append($textarea);
                break;

            case 'email':
                var $input = $('<input type="email" class="' + data.css_class + '" placeholder="' + (data.placeholder || '') + '">');
                if (data.minlength) {
                    $input.attr('minlength', data.minlength);
                }
                if (data.maxlength) {
                    $input.attr('maxlength', data.maxlength);
                }
                if (data.required) {
                    $input.attr('required', 'required');
                }
                $preview.append($input);
                break;

            case 'number':
                var $input = $('<input type="number" class="' + data.css_class + '" placeholder="' + (data.placeholder || '') + '">');
                if (data.min !== undefined) {
                    $input.attr('min', data.min);
                }
                if (data.max !== undefined) {
                    $input.attr('max', data.max);
                }
                if (data.minlength) {
                    $input.attr('minlength', data.minlength);
                }
                if (data.maxlength) {
                    $input.attr('maxlength', data.maxlength);
                }
                if (data.required) {
                    $input.attr('required', 'required');
                }
                $preview.append($input);
                break;

            case 'date':
                var $dateInput = $('<input type="date" class="' + data.css_class + '">');
                if (data.required) {
                    $dateInput.attr('required', 'required');
                }
                // Add max attribute to restrict year to 4 digits
                $dateInput.attr('max', '9999-12-31');
                $preview.append($dateInput);
                break;

            case 'phone':
                var $phoneInput = $('<input type="tel" class="' + data.css_class + '" placeholder="' + (data.placeholder || '') + '">');
                if (data.required) {
                    $phoneInput.attr('required', 'required');
                }
                if (data.maxlength) {
                    $phoneInput.attr('maxlength', data.maxlength);
                }
                if (data.minlength) {
                    $phoneInput.attr('minlength', data.minlength);
                }
                // Add pattern for phone validation - allows digits, spaces, dashes, parentheses, and plus sign
                $phoneInput.attr('pattern', '[0-9\\+\\-\\(\\)\\s]+');
                // Add title for better user experience
                $phoneInput.attr('title', 'Please enter a valid phone number (e.g., +1-555-123-4567)');
                $preview.append($phoneInput);
                break;

            case 'select':
                var $select = $('<select class="' + data.css_class + '"></select>');
                if (data.options && data.options.length > 0) {
                    data.options.forEach(function(option) {
                        $select.append('<option value="' + option + '">' + option + '</option>');
                    });
                } else {
                    $select.append('<option value="">Select an option</option>');
                }
                if (data.required) {
                    $select.attr('required', 'required');
                }
                $preview.append($select);
                break;

            case 'radio':
                if (data.options && data.options.length > 0) {
                    var $container = $('<div class="radio-options"></div>');
                    data.options.forEach(function(option, index) {
                        var $option = $(
                            '<label><input type="radio" name="radio_' + data.id + '" value="' + option + '"' + 
                            (data.required && index === 0 ? ' required' : '') + '> ' +
                            option + '</label>'
                        );
                        $container.append($option);
                    });
                    $preview.append($container);
                } else {
                    $preview.append('<div class="radio-options"><small style="color: #999;">No options added yet</small></div>');
                }
                break;

            case 'checkbox':
                if (data.options && data.options.length > 0) {
                    var $container = $('<div class="checkbox-options"></div>');
                    data.options.forEach(function(option, index) {
                        var $option = $(
                            '<label><input type="checkbox" name="checkbox_' + data.id + '[]" value="' + option + '"' + 
                            (data.required && index === 0 ? ' required' : '') + '> ' +
                            option + '</label>'
                        );
                        $container.append($option);
                    });
                    $preview.append($container);
                } else {
                    $preview.append('<div class="checkbox-options"><small style="color: #999;">No options added yet</small></div>');
                }
                break;

            case 'file':
                var $fileInput = $('<input type="file" class="' + data.css_class + '">');
                if (data.required) {
                    $fileInput.attr('required', 'required');
                }
                
                // Add file type restrictions
                if (data.allowed_types && data.allowed_types.trim() !== '') {
                    var allowedTypes = data.allowed_types.split(',').map(function(type) {
                        return type.trim();
                    }).join(',');
                    $fileInput.attr('accept', allowedTypes);
                }
                
                // Add multiple file support
                if (data.max_files && parseInt(data.max_files) > 1) {
                    $fileInput.attr('multiple', 'multiple');
                }
                
                // Add file size info
                var sizeInfo = '';
                if (data.max_size) {
                    sizeInfo = ' (Max: ' + data.max_size + ' ' + (data.size_unit || 'MB') + ')';
                }
                if (data.allowed_types) {
                    sizeInfo += ' - Allowed: ' + data.allowed_types;
                }
                
                if (sizeInfo) {
                    $fileInput.after('<small style="color: #666; font-size: 11px; margin-top: 5px; display: block;">' + sizeInfo + '</small>');
                }
                
                $preview.append($fileInput);
                break;

            case 'utm':
                var utmParams = [];
                if (data.utm_source) utmParams.push('utm_source');
                if (data.utm_medium) utmParams.push('utm_medium');
                if (data.utm_campaign) utmParams.push('utm_campaign');
                if (data.utm_term) utmParams.push('utm_term');
                if (data.utm_content) utmParams.push('utm_content');
                
                var $utmPreview = $('<div class="utm-preview" style="background: #f0f8ff; padding: 10px; border-radius: 4px; border: 1px solid #d1e7dd;">' +
                    '<strong>UTM Tracking Field</strong><br>' +
                    '<small>Will automatically capture: ' + (utmParams.length > 0 ? utmParams.join(', ') : 'No parameters selected') + '</small><br>' +
                    '<small>Field will be hidden on frontend</small>' +
                '</div>');
                $preview.append($utmPreview);
                break;

            case 'captcha':
                var captchaType = data.captcha_type || 'v2_checkbox';
                var captchaTheme = data.captcha_theme || 'light';
                var captchaSize = data.captcha_size || 'normal';
                
                var $captchaPreview = $('<div class="recaptcha-preview"></div>');
                
                // Show different preview based on CAPTCHA type
                switch (captchaType) {
                    case 'v2_checkbox':
                        $captchaPreview.append(
                            '<div class="g-recaptcha-preview checkbox">' +
                            '<div class="recaptcha-box ' + captchaTheme + '">' +
                            '<div class="recaptcha-checkbox"></div>' +
                            '<div class="recaptcha-text">I\'m not a robot</div>' +
                            '</div>' +
                            '</div>'
                        );
                        break;
                    case 'v2_invisible':
                        $captchaPreview.append(
                            '<div class="g-recaptcha-preview invisible">' +
                            '<div class="recaptcha-badge ' + captchaTheme + '">Protected by reCAPTCHA</div>' +
                            '</div>'
                        );
                        break;
                    case 'v3':
                        $captchaPreview.append(
                            '<div class="g-recaptcha-preview v3">' +
                            '<div class="recaptcha-badge ' + captchaTheme + '">Protected by reCAPTCHA v3</div>' +
                            '</div>'
                        );
                        break;
                }
                
                $preview.append($captchaPreview);
                break;

            case 'consent':
                var consentText = data.consent_text || 'I agree to the terms and conditions';
                
                // Process consent links
                if (data.consent_links && data.consent_links.length > 0) {
                    data.consent_links.forEach(function(link) {
                        var linkHtml = '<a href="' + link.url + '" target="' + link.target + '">' + link.text + '</a>';
                        consentText = consentText.replace(link.text, linkHtml);
                    });
                }
                
                var $consentField = $('<div class="consent-field">' +
                    '<label class="consent-label">' +
                        '<input type="checkbox" name="consent_' + data.id + '" value="1"' + 
                        (data.required ? ' required' : '') + '> ' +
                        '<span class="consent-text">' + consentText + '</span>' +
                    '</label>' +
                '</div>');
                
                $preview.append($consentField);
                break;

            case 'submit':
                var buttonType = data.button_type || 'submit';
                var $button = $('<button type="' + buttonType + '" class="' + data.css_class + '">' + (data.label || 'Submit') + '</button>');
                $preview.append($button);
                break;
        }

        // Add description if it exists
        if (data.description) {
            var $description = $('<p class="field-description">' + data.description + '</p>');
            $preview.append($description);
        }
    }



    /**
     * Ensure email notifications have proper content
     */
    function ensureEmailNotificationContent() {
        var emailNotifications = window.connect2formEmailNotifications || [];
        emailNotifications.forEach(function(notif, index) {
            if (notif.enabled) {
                // Set default subject if empty
                if (!notif.subject || notif.subject.trim() === '') {
                    notif.subject = 'New form submission from {site_name}';
                }
                
                // Don't override message - let the backend handle empty messages
                // The backend will use professional template if message is empty and format is 'html'
                
                // Set default from if empty
                if (!notif.from || notif.from.trim() === '') {
                    notif.from = getAdminEmail();
                }
            }
        });
    }

    /**
     * Save only email notification settings
     */
    function saveEmailNotificationSettings() {
        var formId = connect2formCF.currentFormId || 0;
        
        if (!formId || formId === 0) {
            return;
        }
        
        // Ensure we're using the global email notifications array
        var currentEmailNotifications = window.connect2formEmailNotifications || [];
        
        // Send AJAX request to save only email notification settings
        $.ajax({
            url: connect2formCF.ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_save_email_notifications',
                nonce: connect2formCF.nonce,
                form_id: formId,
                email_notifications: JSON.stringify(currentEmailNotifications)
            },
            success: function(response) {
                // Settings saved successfully
            },
            error: function(xhr, status, error) {
                // Handle error silently
            }
        });
    }

    /**
     * Save form
     * @param {string} targetStatus - The target status: 'publish' (active), 'update' (keep current), or 'draft'
     */
    var isSaving = false; // Prevent double submission
    function saveForm(targetStatus) {
        // Prevent multiple simultaneous submissions
        if (isSaving) {
            return;
        }
        
        // Default to 'publish' for backwards compatibility
        targetStatus = targetStatus || 'publish';
        
        var formId = connect2formCF.currentFormId || 0;
        var title = $('#form-title').val();
        
        if (!title) {
            showNotification('Please enter a form title', 'error');
            return;
        }

        // Get all fields data with explicit order based on DOM position
        var fields = [];
        var hasEmailField = false;
        $('#form-fields .form-field').each(function(index) {
            var $field = $(this);
            var fieldData = getFieldData($field);
            // Force order based on current DOM position (in case fields were reordered)
            fieldData.order = index;
            fields.push(fieldData);
            
            // Check if this is an email field
            if (fieldData.type === 'email') {
                hasEmailField = true;
            }
        });
        
        // Validate that at least one email field exists
        if (!hasEmailField) {
            showNotification('Form must have at least one Email field. Please add an Email field.', 'error');
            return;
        }

        // Get form settings (add email notifications and new settings)
        var settings = {
            email_notifications: window.connect2formEmailNotifications || [],
            // Messages settings
            success_message: $('#thank-you-message').val() || 'Thank you! Your form has been submitted successfully.',
            error_message: $('#error-message').val() || 'Please fix the errors below and try again.',
            submit_text: $('#submit-button-text').val() || 'Submit',
            required_field_message: $('#required-field-message').val() || 'This field is required.',
            redirect_type: $('#redirect-type').val() || 'message',
            thank_you_message: $('#thank-you-message').val() || 'Thank you! Your form has been submitted successfully. We will get back to you soon.',
            redirect_url: $('#redirect-url').val(),
            redirect_new_tab: $('#redirect-new-tab').is(':checked'),
            // Integration settings
            enable_ajax: $('#enable-ajax').is(':checked'),
            scroll_to_error: $('#enable-scroll-to-error').is(':checked'),
            enable_honeypot: $('#enable-honeypot').is(':checked'),
            // Auto-responder settings
            auto_responder_enabled: $('#enable-auto-responder').is(':checked'),
            auto_responder_subject: $('#auto-responder-subject').val(),
            auto_responder_message: $('#auto-responder-message').val(),
            auto_responder_format: $('input[name="auto-responder-format"]:checked').val() || 'html',
             // Mailchimp integration
             enable_mailchimp: $('#enable-mailchimp').is(':checked'),
             mailchimp_api_key: $('#mailchimp-api-key').val(),
             mailchimp_list_id: $('#mailchimp-list-id').val(),
             mailchimp_email_field: $('#mailchimp-email-field').val(),
             mailchimp_name_field: $('#mailchimp-name-field').val(),
             mailchimp_double_optin: $('#mailchimp-double-optin').is(':checked'),
             // HubSpot integration
             enable_hubspot: $('#enable-hubspot').is(':checked'),
             hubspot_api_key: $('#hubspot-api-key').val(),
             hubspot_portal_id: $('#hubspot-portal-id').val(),
             hubspot_email_field: $('#hubspot-email-field').val(),
             hubspot_firstname_field: $('#hubspot-firstname-field').val(),
             hubspot_lastname_field: $('#hubspot-lastname-field').val(),
             hubspot_phone_field: $('#hubspot-phone-field').val(),
             hubspot_company_field: $('#hubspot-company-field').val(),
             // Email notifications
             email_notifications: window.connect2formEmailNotifications || []

        };

        // Ensure email notifications have proper content
        ensureEmailNotificationContent();

        // Determine the actual status to save
        var newStatus = 'active'; // Default
        if (targetStatus === 'draft') {
            newStatus = 'draft';
        } else if (targetStatus === 'update') {
            // Keep current status (will be preserved by PHP)
            newStatus = 'preserve';
        } else if (targetStatus === 'publish') {
            newStatus = 'active';
        }
        
        // Debug: Log what we're sending
        
        // Send AJAX request
        $.ajax({
            url: connect2formCF.ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_save_form',
                nonce: connect2formCF.nonce,
                form_id: formId,
                title: title,
                fields: JSON.stringify(fields),
                settings: JSON.stringify(settings),
                status: newStatus
            },
            beforeSend: function() {
                isSaving = true;
                // Disable both buttons and update text
                $('#save-form, #save-draft-form').prop('disabled', true);
                var $saveBtn = $('#save-form');
                var $saveDraftBtn = $('#save-draft-form');
                
                // Store original text
                $saveBtn.data('original-html', $saveBtn.html());
                $saveDraftBtn.data('original-html', $saveDraftBtn.html());
                
                // Update button text based on action
                if (targetStatus === 'draft') {
                    $saveDraftBtn.html('<span class="dashicons dashicons-update"></span> Saving...');
                } else {
                    $saveBtn.html('<span class="dashicons dashicons-update"></span> Saving...');
                }
            },
            success: function(response) {
                if (response.success) {
                    var successMessage = connect2formCF.i18n.saveSuccess;
                    
                    // Customize success message based on action
                    if (targetStatus === 'publish') {
                        successMessage = 'Form published successfully!';
                    } else if (targetStatus === 'draft') {
                        successMessage = 'Form saved as draft!';
                    } else if (targetStatus === 'update') {
                        successMessage = 'Form updated successfully!';
                    }
                    
                    // Show success message
                    showNotification(successMessage, 'success');
                    
                    // Update shortcode and PHP code with actual form ID
                    if (response.data && response.data.form_id) {
                        updateIntegrationCodes(response.data.form_id);
                    }
                    
                    // Update status badge and buttons if status changed
                    if (response.data && response.data.status) {
                        updateStatusBadgeAndButtons(response.data.status);
                    }
                    
                    // Redirect to forms list if this is a new form (and published)
                    if (!formId && targetStatus !== 'draft') {
                        setTimeout(function() {
                            window.location.href = connect2formCF.formsListUrl;
                        }, 1500);
                    }
                } else {
                    showNotification(response.data || connect2formCF.i18n.saveError, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification(connect2formCF.i18n.saveError, 'error');
            },
            complete: function() {
                isSaving = false;
                // Re-enable buttons and restore original text
                $('#save-form, #save-draft-form').prop('disabled', false);
                var $saveBtn = $('#save-form');
                var $saveDraftBtn = $('#save-draft-form');
                
                if ($saveBtn.data('original-html')) {
                    $saveBtn.html($saveBtn.data('original-html'));
                }
                if ($saveDraftBtn.data('original-html')) {
                    $saveDraftBtn.html($saveDraftBtn.data('original-html'));
                }
            }
        });
    }

    /**
     * Update integration codes with actual form ID
     */
    function updateIntegrationCodes(formId) {
        $('#form-shortcode').text('[connect2form id="' + formId + '"]');
        $('#form-php-code').text('do_shortcode("[connect2form id=\\"' + formId + '\\"]")');
    }
    
    /**
     * Update status badge and buttons based on current status
     * @param {string} status - The current form status ('draft', 'active', 'inactive')
     */
    function updateStatusBadgeAndButtons(status) {
        var $badge = $('#form-status-badge');
        var $saveBtn = $('#save-form');
        var $saveDraftBtn = $('#save-draft-form');
        
        // Update badge
        var statusLabels = {
            'draft': 'Draft',
            'active': 'Published',
            'inactive': 'Inactive'
        };
        
        $badge
            .attr('data-status', status)
            .removeClass('status-draft status-active status-inactive')
            .addClass('status-' + status)
            .text(statusLabels[status] || status);
        
        // Update buttons based on new status
        if (status === 'draft') {
            // Change to "Publish" mode
            $saveBtn
                .attr('data-action', 'publish')
                .html('<span class="dashicons dashicons-yes-alt"></span> Publish Form');
            $saveDraftBtn.hide();
        } else {
            // Change to "Update" mode
            $saveBtn
                .attr('data-action', 'update')
                .html('<span class="dashicons dashicons-update"></span> Update Form');
            $saveDraftBtn
                .attr('data-action', 'draft')
                .html('<span class="dashicons dashicons-edit"></span> Save as Draft')
                .show();
        }
    }

    /**
     * Initialize copy buttons
     */
    function initCopyButtons() {
        $('.copy-shortcode, .copy-php-code').on('click', function() {
            var target = $(this).data('clipboard-target');
            var text = $(target).text();
            
            // Create temporary textarea to copy text
            var textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            
            // Show feedback
            var $button = $(this);
            var originalText = $button.html();
            $button.html('<span class="dashicons dashicons-yes"></span> Copied!');
            setTimeout(function() {
                $button.html(originalText);
            }, 2000);
        });
    }

    /**
     * Show notification message
     */
    function showNotification(message, type) {
        var $notification = $('#form-notification');
        $notification
            .removeClass('success error')
            .addClass(type)
            .html(message)
            .slideDown();

        // Auto hide after 3 seconds
        setTimeout(function() {
            $notification.slideUp();
        }, 3000);
    }



    // Initialize default message values if fields are empty
    initializeDefaultMessages();

    // Add CSS for CAPTCHA preview
    var style = document.createElement('style');
    style.textContent = `
        .recaptcha-preview {
            margin: 10px 0;
        }
        .g-recaptcha-preview {
            border: 1px solid #d3d3d3;
            border-radius: 3px;
            padding: 10px;
            display: inline-block;
        }
        .recaptcha-box {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 5px;
        }
        .recaptcha-checkbox {
            width: 24px;
            height: 24px;
            border: 2px solid #c1c1c1;
            border-radius: 2px;
        }
        .recaptcha-text {
            color: #000;
            font-size: 14px;
        }
        .recaptcha-badge {
            padding: 5px 10px;
            font-size: 12px;
            color: #555;
            text-align: center;
        }
        .g-recaptcha-preview.dark {
            background: #f9f9f9;
            border-color: #555;
        }
        .g-recaptcha-preview.dark .recaptcha-text {
            color: #fff;
        }
    `;





    /**
     * Initialize default message values if fields are empty
     */
    function initializeDefaultMessages() {
        // Set default error message if empty
        if (!$('#error-message').val()) {
            $('#error-message').val('Please fix the errors below and try again.');
        }
        
        // Set default submit button text if empty
        if (!$('#submit-button-text').val()) {
            $('#submit-button-text').val('Submit');
        }
        
        // Set default required field message if empty
        if (!$('#required-field-message').val()) {
            $('#required-field-message').val('This field is required.');
        }
        
        // Set default thank you message if empty
        if (!$('#thank-you-message').val()) {
            $('#thank-you-message').val('Thank you! Your form has been submitted successfully. We will get back to you soon.');
        }
    }


    $(document).on('click', '#add-email-notification', function() {
        showEmailNotificationEditor();
    });
    $(document).on('click', '.edit-email-notification', function() {
        var idx = $(this).data('idx');
        showEmailNotificationEditor(idx);
    });
    $(document).on('click', '.delete-email-notification', function() {
        var idx = $(this).data('idx');
        if (confirm('Delete this notification?')) {
            var emailNotifications = window.connect2formEmailNotifications || [];
            emailNotifications.splice(idx, 1);
            window.connect2formEmailNotifications = emailNotifications;
            renderEmailNotificationsList();
            
            // Auto-save email notification settings
            saveEmailNotificationSettings();
        }
    });




    /**
     * Save form as draft then preview
     */
    function saveFormAsDraftThenPreview(title, fields) {
        // Get form settings
        var settings = {
            email_notifications: window.connect2formEmailNotifications || [],
            success_message: $('#thank-you-message').val() || 'Thank you! Your form has been submitted successfully.',
            error_message: $('#error-message').val() || 'Please fix the errors below and try again.',
            submit_text: $('#submit-button-text').val() || 'Submit',
            required_field_message: $('#required-field-message').val() || 'This field is required.',
            redirect_type: $('#redirect-type').val() || 'message',
            thank_you_message: $('#thank-you-message').val() || 'Thank you! Your form has been submitted successfully. We will get back to you soon.',
            redirect_url: $('#redirect-url').val(),
            redirect_new_tab: $('#redirect-new-tab').is(':checked'),
            enable_ajax: $('#enable-ajax').is(':checked'),
            scroll_to_error: $('#enable-scroll-to-error').is(':checked'),
            enable_honeypot: $('#enable-honeypot').is(':checked')
        };

        // Send AJAX request to save as draft
        $.ajax({
            url: connect2formCF.ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_save_form',
                nonce: connect2formCF.nonce,
                form_id: 0,
                title: title,
                fields: JSON.stringify(fields),
                settings: JSON.stringify(settings)
            },
            success: function(response) {
                if (response.success && response.data && response.data.form_id) {
                    // Update the current form ID
                    connect2formCF.currentFormId = response.data.form_id;
                    $('#form-builder').data('form-id', response.data.form_id);
                    
                    showNotification('Form saved as draft. Opening preview...', 'success');
                    
                    // Wait a moment then open preview
                    setTimeout(function() {
                        previewForm();
                    }, 500);
                } else {
                    showNotification('Failed to save form. ' + (response.data || 'Please try again.'), 'error');
                }
            },
            error: function() {
                showNotification('Failed to save form. Please try again.', 'error');
            }
        });
    }

    /**
     * Preview form
     */
    function previewForm() {
        var formId = connect2formCF.currentFormId || 0;
        var title = $('#form-title').val();
        
        if (!title) {
            showNotification('Please enter a form title before previewing', 'warning');
            return;
        }
        
        // Collect current form data from the builder in their current DOM order
        var fields = [];
        var hasEmailField = false;
        $('#form-fields .form-field').each(function(index) {
            var $field = $(this);
            var fieldData = getFieldData($field);
            // Force order based on current DOM position (in case fields were reordered)
            fieldData.order = index;
            fields.push(fieldData);
            
            // Check if this is an email field
            if (fieldData.type === 'email') {
                hasEmailField = true;
            }
        });
        
        // Validate that at least one email field exists
        if (!hasEmailField) {
            showNotification('Form must have at least one Email field. Please add an Email field before previewing.', 'error');
            return;
        }
        
        // If form is new (no form ID), auto-save as draft first
        if (formId === 0) {
            showNotification('Saving form as draft...', 'info');
            saveFormAsDraftThenPreview(title, fields);
            return;
        }
        
        // Get current form settings
        var settings = {
            email_notifications: window.connect2formEmailNotifications || [],
            success_message: $('#thank-you-message').val() || 'Thank you! Your form has been submitted successfully.',
            error_message: $('#error-message').val() || 'Please fix the errors below and try again.',
            submit_text: $('#submit-button-text').val() || 'Submit',
            required_field_message: $('#required-field-message').val() || 'This field is required.',
            redirect_type: $('#redirect-type').val() || 'message',
            thank_you_message: $('#thank-you-message').val() || 'Thank you! Your form has been submitted successfully. We will get back to you soon.',
            redirect_url: $('#redirect-url').val(),
            redirect_new_tab: $('#redirect-new-tab').is(':checked'),
            enable_ajax: $('#enable-ajax').is(':checked'),
            scroll_to_error: $('#enable-scroll-to-error').is(':checked'),
            enable_honeypot: $('#enable-honeypot').is(':checked')
        };
        
        // Store current form data in sessionStorage for preview
        var previewData = {
            id: formId,
            title: title,
            fields: fields,
            settings: settings
        };
        
        try {
            // Store in sessionStorage
            sessionStorage.setItem('connect2form_preview_data', JSON.stringify(previewData));
            
            // Add timestamp to URL to force fresh load
            var timestamp = new Date().getTime();
            var previewUrl = connect2formCF.ajaxurl + '?action=connect2form_preview_form&form_id=' + formId + '&preview_mode=live&t=' + timestamp + '&nonce=' + connect2formCF.nonce;
            
            // Close existing preview window if open
            if (window.connect2formPreviewWindow && !window.connect2formPreviewWindow.closed) {
                window.connect2formPreviewWindow.close();
            }
            
            // Open new preview window
            window.connect2formPreviewWindow = window.open(previewUrl, 'connect2form_preview_' + timestamp, 'width=900,height=700,scrollbars=yes,resizable=yes');
            
            if (!window.connect2formPreviewWindow) {
                showNotification('Please allow popups for preview to work.', 'warning');
            }
        } catch (e) {
            showNotification('Failed to generate preview. Please try again.', 'error');
        }
    }

    /**
     * Save form and then preview
     */
    function saveFormAndPreview() {
        var title = $('#form-title').val();
        
        // Get all fields data with explicit order based on DOM position
        var fields = [];
        var hasEmailField = false;
        $('#form-fields .form-field').each(function(index) {
            var $field = $(this);
            var fieldData = getFieldData($field);
            // Force order based on current DOM position (in case fields were reordered)
            fieldData.order = index;
            fields.push(fieldData);
            
            // Check if this is an email field
            if (fieldData.type === 'email') {
                hasEmailField = true;
            }
        });
        
        // Validate that at least one email field exists
        if (!hasEmailField) {
            showNotification('Form must have at least one Email field. Please add an Email field.', 'error');
            return;
        }

        // Get form settings
        var settings = {
            email_notifications: window.connect2formEmailNotifications || [],
            success_message: $('#thank-you-message').val() || 'Thank you! Your form has been submitted successfully.',
            error_message: $('#error-message').val() || 'Please fix the errors below and try again.',
            submit_text: $('#submit-button-text').val() || 'Submit',
            required_message: $('#required-field-message').val() || 'This field is required.',
            redirect_type: $('#redirect-type').val() || 'message',
            thank_you_message: $('#thank-you-message').val() || 'Thank you! Your form has been submitted successfully. We will get back to you soon.',
            redirect_url: $('#redirect-url').val(),
            redirect_new_tab: $('#redirect-new-tab').is(':checked'),
            enable_ajax: $('#enable-ajax').is(':checked'),
            scroll_to_error: $('#enable-scroll-to-error').is(':checked'),
            enable_honeypot: $('#enable-honeypot').is(':checked'),
             // Mailchimp integration
             enable_mailchimp: $('#enable-mailchimp').is(':checked'),
             mailchimp_api_key: $('#mailchimp-api-key').val(),
             mailchimp_list_id: $('#mailchimp-list-id').val(),
             mailchimp_email_field: $('#mailchimp-email-field').val(),
             mailchimp_name_field: $('#mailchimp-name-field').val(),
             mailchimp_double_optin: $('#mailchimp-double-optin').is(':checked'),
             // HubSpot integration
             enable_hubspot: $('#enable-hubspot').is(':checked'),
             hubspot_api_key: $('#hubspot-api-key').val(),
             hubspot_portal_id: $('#hubspot-portal-id').val(),
             hubspot_email_field: $('#hubspot-email-field').val(),
             hubspot_firstname_field: $('#hubspot-firstname-field').val(),
             hubspot_lastname_field: $('#hubspot-lastname-field').val(),
             hubspot_phone_field: $('#hubspot-phone-field').val(),
             hubspot_company_field: $('#hubspot-company-field').val(),
             // Email notifications
             email_notifications: window.connect2formEmailNotifications || []

        };

        // Ensure email notifications have proper content
        ensureEmailNotificationContent();

        // Send AJAX request
        $.ajax({
            url: connect2formCF.ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_save_form',
                nonce: connect2formCF.nonce,
                form_id: 0,
                title: title,
                fields: JSON.stringify(fields),
                settings: JSON.stringify(settings)
            },
            beforeSend: function() {
                $('#preview-form').prop('disabled', true).text('Saving...');
            },
            success: function(response) {
                if (response.success) {
                    // Update form ID and open preview
                    connect2formCF.currentFormId = response.data.form_id;
                    $('#form-builder').attr('data-form-id', response.data.form_id);
                    
                    // Open preview
                    var previewUrl = connect2formCF.ajaxurl + '?action=connect2form_preview_form&form_id=' + response.data.form_id + '&nonce=' + connect2formCF.nonce;
                    window.open(previewUrl, '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
                    
                    showNotification('Form saved and preview opened', 'success');
                } else {
                    showNotification(response.data || 'Failed to save form', 'error');
                }
            },
            error: function() {
                showNotification('Failed to save form', 'error');
            },
            complete: function() {
                $('#preview-form').prop('disabled', false).text('Preview Form');
            }
        });
    }

      // Initialize integration settings handlers
      function initIntegrationHandlers() {
        // Handle Mailchimp integration toggle
        $('#enable-mailchimp').on('change', function() {
            var $panel = $('#mailchimp-settings');
            if ($(this).is(':checked')) {
                $panel.slideDown();
            } else {
                $panel.slideUp();
            }
        });

        // Handle HubSpot integration toggle  
        $('#enable-hubspot').on('change', function() {
            var $panel = $('#hubspot-settings');
            if ($(this).is(':checked')) {
                $panel.slideDown();
            } else {
                $panel.slideUp();
            }
        });

        // Initialize panel visibility on page load
        if ($('#enable-mailchimp').is(':checked')) {
            $('#mailchimp-settings').show();
        }
        if ($('#enable-hubspot').is(':checked')) {
            $('#hubspot-settings').show();
        }
    }
    
    /**
     * Open page selector modal
     */
    function openPageSelectorModal() {
        // Create modal HTML
        var modalHTML = '<div id="page-selector-modal" class="connect2form-modal">' +
            '<div class="connect2form-modal-content" style="max-width: 600px;">' +
                '<div class="connect2form-modal-header">' +
                    '<h2>Select a Page or Post</h2>' +
                    '<button type="button" class="connect2form-modal-close">&times;</button>' +
                '</div>' +
                '<div class="connect2form-modal-body">' +
                    '<div style="margin-bottom: 15px;">' +
                        '<input type="text" id="page-search" class="widefat" placeholder="Search pages and posts...">' +
                    '</div>' +
                    '<div id="pages-list" style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; padding: 10px;">' +
                        '<p style="text-align: center;">Loading...</p>' +
                    '</div>' +
                '</div>' +
                '<div class="connect2form-modal-footer">' +
                    '<button type="button" class="button" id="cancel-page-selection">Cancel</button>' +
                '</div>' +
            '</div>' +
        '</div>';
        
        // Append modal to body
        $('body').append(modalHTML);
        
        // Load pages and posts
        loadPagesAndPosts();
        
        // Close modal handlers
        $('#page-selector-modal .connect2form-modal-close, #cancel-page-selection').on('click', function() {
            $('#page-selector-modal').remove();
        });
        
        // Click outside to close
        $('#page-selector-modal').on('click', function(e) {
            if ($(e.target).is('#page-selector-modal')) {
                $(this).remove();
            }
        });
        
        // Search functionality
        $('#page-search').on('input', function() {
            var searchTerm = $(this).val().toLowerCase();
            $('#pages-list .page-item').each(function() {
                var title = $(this).find('.page-title').text().toLowerCase();
                if (title.indexOf(searchTerm) > -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });
    }
    
    /**
     * Load pages and posts via AJAX
     */
    function loadPagesAndPosts() {
        $.ajax({
            url: connect2formCF.ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_get_pages_posts',
                nonce: connect2formCF.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    displayPagesAndPosts(response.data);
                } else {
                    $('#pages-list').html('<p style="color: #dc3232;">Failed to load pages and posts.</p>');
                }
            },
            error: function() {
                $('#pages-list').html('<p style="color: #dc3232;">Error loading pages and posts.</p>');
            }
        });
    }
    
    /**
     * Display pages and posts in the modal
     */
    function displayPagesAndPosts(items) {
        var html = '';
        
        if (items.length === 0) {
            html = '<p>No pages or posts found.</p>';
        } else {
            items.forEach(function(item) {
                html += '<div class="page-item" style="padding: 10px; border-bottom: 1px solid #eee; cursor: pointer;" data-url="' + item.url + '">' +
                    '<strong class="page-title">' + item.title + '</strong>' +
                    '<br><small style="color: #666;">' + item.type + ' - ' + item.url + '</small>' +
                '</div>';
            });
        }
        
        $('#pages-list').html(html);
        
        // Handle page selection
        $('.page-item').on('click', function() {
            var url = $(this).data('url');
            $('#redirect-url').val(url);
            $('#page-selector-modal').remove();
        });
    }

    // Initialize integration handlers when document is ready
    $(document).ready(function() {
        initIntegrationHandlers();
    });
});
