/**
 * Connect2Form - Form Preview Script
 * Handles live preview rendering and conditional logic
 */

jQuery(document).ready(function($) {
    try {
        // Retrieve form data from sessionStorage
        var previewDataStr = sessionStorage.getItem('connect2form_preview_data');
        
        if (!previewDataStr) {
            throw new Error(connect2formPreview.noDataError);
        }
        
        var formData = JSON.parse(previewDataStr);
        
        // Build form HTML
        var formHTML = buildFormHTML(formData);
        
        // Hide loading, show preview
        $('#live-preview-loading').hide();
        $('#live-preview-container').html(formHTML).fadeIn();
        
        // Initialize conditional logic
        initConditionalLogic();
        
        // Clear sessionStorage after successful load to ensure fresh data on next preview
        sessionStorage.removeItem('connect2form_preview_data');
        
    } catch (error) {
        $('#live-preview-loading').html(
            '<div class="error-message">' +
            '<h3>' + connect2formPreview.previewError + '</h3>' +
            '<p>' + error.message + '</p>' +
            '<button class="button" onclick="window.close()">' + connect2formPreview.closeBtn + '</button>' +
            '</div>'
        );
    }
});

/**
 * Build form HTML from form data
 */
function buildFormHTML(formData) {
    var html = '';
    
    // Header
    html += '<div class="preview-header">';
    html += '<h1>' + escapeHtml(formData.title) + '</h1>';
    html += '<p>' + connect2formPreview.livePreviewText + '</p>';
    html += '</div>';
    
    // Form container
    html += '<div class="form-preview-container">';
    html += '<div class="connect2form-form-wrapper">';
    html += '<form class="connect2form-form" method="post">';
    
    // Sort fields by order property - create a copy to avoid mutating original
    var fields = formData.fields.slice().sort(function(a, b) {
        var orderA = typeof a.order !== 'undefined' ? parseInt(a.order) : 999999;
        var orderB = typeof b.order !== 'undefined' ? parseInt(b.order) : 999999;
        return orderA - orderB;
    });
    
    // Render each field
    fields.forEach(function(field) {
        html += renderField(field);
    });
    
    // Submit button
    var submitText = (formData.settings && formData.settings.submit_text) || 'Submit';
    html += '<div class="connect2form-submit-wrapper">';
    html += '<button type="button" class="connect2form-submit" disabled style="opacity: 0.6; cursor: not-allowed;">';
    html += escapeHtml(submitText);
    html += ' <small style="display:block; font-size:12px; margin-top:5px;">(' + connect2formPreview.previewMode + ')</small>';
    html += '</button>';
    html += '</div>';
    
    html += '</form>';
    html += '</div>';
    html += '</div>';
    
    // Actions
    html += '<div class="preview-actions">';
    html += '<button type="button" class="button button-primary" onclick="window.close()">' + connect2formPreview.closePreview + '</button>';
    html += '<p style="margin-top: 20px; color: #666; font-size: 14px;">';
    html += '<em>' + connect2formPreview.saveReminder + '</em>';
    html += '</p>';
    html += '</div>';
    
    return html;
}

/**
 * Render individual field HTML
 */
function renderField(field) {
    // Use fieldset for radio and checkbox, div for others
    var wrapperTag = (field.type === 'radio' || field.type === 'checkbox') ? 'fieldset' : 'div';
    
    // Build field classes
    var fieldClasses = 'connect2form-field';
    fieldClasses += ' connect2form-field-' + field.type;
    
    // Handle layout - convert form builder format to CSS format
    var layout = field.layout || 'single';
    layout = layout.replace(/_/g, '-'); // Convert two_columns to two-columns
    // Add 's' suffix for columns: two-column â†’ two-columns, three-column â†’ three-columns
    if (layout === 'two-column' || layout === 'three-column') {
        layout = layout + 's';
    }
    fieldClasses += ' layout-' + layout;
    
    fieldClasses += ' field-size-' + (field.size || 'medium');
    if (field.required) fieldClasses += ' required';
    if (field.css_class) fieldClasses += ' ' + field.css_class;
    if (field.hide_label) fieldClasses += ' hide-label';
    
    // Build data attributes for conditional logic
    var dataAttrs = '';
    dataAttrs += ' data-layout="' + (field.layout || 'single') + '"';
    
    // Add inline style for conditional fields to initially hide them
    var inlineStyle = '';
    if (field.conditional_enabled && field.conditional_dependent_field) {
        dataAttrs += ' data-conditional="true"';
        dataAttrs += ' data-conditional-field="' + escapeHtml(field.conditional_dependent_field) + '"';
        dataAttrs += ' data-conditional-condition="' + escapeHtml(field.conditional_condition || 'is_not_empty') + '"';
        if (field.conditional_value) {
            dataAttrs += ' data-conditional-value="' + escapeHtml(field.conditional_value) + '"';
        }
        inlineStyle = ' style="display: none;"';
    }
    
    var html = '<' + wrapperTag + ' class="' + fieldClasses + '"' + dataAttrs + inlineStyle + '>';
    
    // Label (except for hidden fields and radio/checkbox which use fieldset/legend)
    if (field.type !== 'hidden' && field.type !== 'html' && field.type !== 'radio' && field.type !== 'checkbox' && !field.hide_label) {
        html += '<label>';
        html += '<div class="connect2form-label-content">';
        html += escapeHtml(field.label || 'Field');
        if (field.required) {
            html += '<span class="required">*</span>';
        }
        html += '</div>';
        html += '</label>';
    }
    
    // Build input classes with size
    var inputClass = 'connect2form-field-input field-size-' + (field.size || 'medium');
    
    // Field input based on type
    switch (field.type) {
        case 'text':
        case 'email':
        case 'number':
        case 'phone':
            html += '<input type="' + field.type + '" ';
            html += 'id="' + escapeHtml(field.id) + '" ';
            html += 'name="' + escapeHtml(field.id) + '" ';
            html += 'class="' + inputClass + '" ';
            html += 'placeholder="' + escapeHtml(field.placeholder || '') + '" ';
            if (field.required) html += 'required ';
            html += '/>';
            break;
        
        case 'textarea':
            html += '<textarea ';
            html += 'id="' + escapeHtml(field.id) + '" ';
            html += 'name="' + escapeHtml(field.id) + '" ';
            html += 'class="' + inputClass + '" ';
            html += 'placeholder="' + escapeHtml(field.placeholder || '') + '" ';
            if (field.required) html += 'required ';
            html += 'rows="4"></textarea>';
            break;
        
        case 'select':
            html += '<select ';
            html += 'id="' + escapeHtml(field.id) + '" ';
            html += 'name="' + escapeHtml(field.id) + '" ';
            html += 'class="' + inputClass + '" ';
            if (field.required) html += 'required ';
            html += '>';
            html += '<option value="">' + escapeHtml(field.placeholder || 'Select an option') + '</option>';
            if (field.options && Array.isArray(field.options)) {
                field.options.forEach(function(opt) {
                    var value = typeof opt === 'object' ? (opt.value || '') : opt;
                    var label = typeof opt === 'object' ? (opt.label || value) : opt;
                    html += '<option value="' + escapeHtml(value) + '">' + escapeHtml(label) + '</option>';
                });
            }
            html += '</select>';
            break;
        
        case 'radio':
            if (field.options && Array.isArray(field.options)) {
                if (!field.hide_label) {
                    html += '<legend class="connect2form-fieldset-legend">';
                    html += '<div class="connect2form-label-content">';
                    html += escapeHtml(field.label || 'Radio Group');
                    if (field.required) html += '<span class="required">*</span>';
                    html += '</div>';
                    html += '</legend>';
                }
                field.options.forEach(function(opt) {
                    var value = typeof opt === 'object' ? (opt.value || '') : opt;
                    var label = typeof opt === 'object' ? (opt.label || value) : opt;
                    html += '<label class="connect2form-radio-label">';
                    html += '<input type="radio" id="' + escapeHtml(field.id) + '" name="' + escapeHtml(field.id) + '" value="' + escapeHtml(value) + '" ' + (field.required ? 'required' : '') + '>';
                    html += '<span>' + escapeHtml(label) + '</span>';
                    html += '</label>';
                });
            }
            break;
        
        case 'checkbox':
            if (field.options && Array.isArray(field.options)) {
                if (!field.hide_label) {
                    html += '<legend class="connect2form-fieldset-legend">';
                    html += '<div class="connect2form-label-content">';
                    html += escapeHtml(field.label || 'Checkbox Group');
                    if (field.required) html += '<span class="required">*</span>';
                    html += '</div>';
                    html += '</legend>';
                }
                field.options.forEach(function(opt) {
                    var value = typeof opt === 'object' ? (opt.value || '') : opt;
                    var label = typeof opt === 'object' ? (opt.label || value) : opt;
                    html += '<label class="connect2form-checkbox-label">';
                    html += '<input type="checkbox" name="' + escapeHtml(field.id) + '[]" value="' + escapeHtml(value) + '">';
                    html += '<span>' + escapeHtml(label) + '</span>';
                    html += '</label>';
                });
            }
            break;
        
        case 'file':
            var maxFiles = field.max_files ? parseInt(field.max_files) : 1;
            var maxSize = field.max_size ? parseFloat(field.max_size) : 5;
            var sizeUnit = field.size_unit || 'MB';
            
            html += '<input type="file" ';
            html += 'id="' + escapeHtml(field.id) + '" ';
            html += 'name="' + escapeHtml(field.id) + (maxFiles > 1 ? '[]' : '') + '" ';
            html += 'class="' + inputClass + '" ';
            if (field.required) html += 'required ';
            if (field.allowed_types) html += 'accept="' + escapeHtml(field.allowed_types) + '" ';
            if (maxFiles > 1) html += 'multiple ';
            html += 'data-max-size="' + maxSize + '" ';
            html += 'data-size-unit="' + sizeUnit + '" ';
            html += 'data-max-files="' + maxFiles + '" ';
            if (field.allowed_types) html += 'data-allowed-types="' + escapeHtml(field.allowed_types) + '" ';
            html += '/>';
            
            // Show file upload info
            if (maxSize || field.allowed_types || maxFiles > 1) {
                html += '<small style="color: #666; font-size: 11px; margin-top: 5px; display: block;">';
                var infoParts = [];
                if (maxFiles > 1) infoParts.push('Max files: ' + maxFiles);
                if (maxSize) infoParts.push('Max size: ' + maxSize + ' ' + sizeUnit);
                if (field.allowed_types) infoParts.push('Allowed: ' + escapeHtml(field.allowed_types));
                html += infoParts.join(' - ');
                html += '</small>';
            }
            break;
        
        case 'date':
            html += '<input type="text" ';
            html += 'id="' + escapeHtml(field.id) + '" ';
            html += 'name="' + escapeHtml(field.id) + '" ';
            html += 'placeholder="DD-MM-YYYY" />';
            break;
        
        case 'hidden':
            html += '<input type="hidden" value="' + escapeHtml(field.default_value || '') + '" />';
            break;
        
        case 'html':
            html += field.default_value || '';
            break;
        
        case 'consent':
            var consentText = field.consent_text || 'I agree to the terms and conditions';
            
            // Process consent links
            if (field.consent_links && Array.isArray(field.consent_links)) {
                field.consent_links.forEach(function(link) {
                    if (link.text && link.url) {
                        var target = link.target || '_self';
                        var linkHtml = '<a href="' + escapeHtml(link.url) + '" target="' + escapeHtml(target) + '">' + escapeHtml(link.text) + '</a>';
                        consentText = consentText.replace(link.text, linkHtml);
                    }
                });
            }
            
            html += '<div class="connect2form-consent-field' + (field.hide_label ? ' hide-label' : '') + '">';
            html += '<label class="connect2form-consent-label">';
            html += '<input type="checkbox" ';
            html += 'id="' + escapeHtml(field.id) + '" ';
            html += 'name="' + escapeHtml(field.id) + '" ';
            html += 'value="1" ';
            if (field.required) html += 'required ';
            html += '/>';
            html += '<span class="consent-text">' + consentText + '</span>';
            html += '</label>';
            html += '</div>';
            break;
    }
    
    // Description
    if (field.description) {
        html += '<p class="description">' + escapeHtml(field.description) + '</p>';
    }
    
    html += '</' + wrapperTag + '>';
    return html;
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    if (!text) return '';
    var map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}

/**
 * Initialize conditional logic for fields
 */
function initConditionalLogic() {
    // Get all fields with conditional logic
    var $conditionalFields = jQuery('.connect2form-field[data-conditional="true"]');
    
    if ($conditionalFields.length === 0) {
        return; // No conditional fields
    }
    
    // Function to check and update field visibility
    function updateConditionalFields() {
        $conditionalFields.each(function() {
            var $field = jQuery(this);
            var dependentFieldId = $field.data('conditional-field');
            var condition = $field.data('conditional-condition');
            var conditionValue = $field.data('conditional-value');
            
            // Find the dependent field - try multiple selectors
            var $dependentField = jQuery('#' + dependentFieldId);
            if ($dependentField.length === 0) {
                // Try to find by name attribute (for radio/checkbox groups)
                $dependentField = jQuery('input[name="' + dependentFieldId + '"], select[name="' + dependentFieldId + '"], textarea[name="' + dependentFieldId + '"]');
            }
            if ($dependentField.length === 0) {
                // Try to find by name with array notation (for checkboxes)
                $dependentField = jQuery('input[name="' + dependentFieldId + '[]"], select[name="' + dependentFieldId + '[]"], textarea[name="' + dependentFieldId + '[]"]');
            }
            if ($dependentField.length === 0) {
                // Try to find by ID
                $dependentField = jQuery('input[id="' + dependentFieldId + '"], select[id="' + dependentFieldId + '"], textarea[id="' + dependentFieldId + '"]');
            }
            if ($dependentField.length === 0) {
                // Try to find within field container
                $dependentField = jQuery('[data-field-id="' + dependentFieldId + '"]').find('input, select, textarea');
            }
            
            if ($dependentField.length === 0) {
                return; // Dependent field not found
            }
            
            var dependentValue = getFieldValue($dependentField);
            var shouldShow = evaluateConditionalCondition(condition, dependentValue, conditionValue);
            
            // Show/hide field with proper display handling
            if (shouldShow) {
                // Remove inline style and add visible class (CSS !important will show it)
                $field.removeAttr('style').addClass('connect2form-field-visible');
            } else {
                // Remove visible class (CSS !important will hide it)
                $field.removeClass('connect2form-field-visible').attr('style', 'display: none;');
            }
        });
    }
    
    // Initial update
    updateConditionalFields();
    
    // Enhanced event handling for radio buttons and checkboxes
    jQuery('.connect2form-form').on('change click', 'input[type="radio"], input[type="checkbox"]', function() {
        updateConditionalFields();
    });
    
    // General event handling for other field types
    jQuery('.connect2form-form').on('change keyup input', 'input:not([type="radio"]):not([type="checkbox"]), select, textarea', function() {
        updateConditionalFields();
    });
}

/**
 * Get field value based on field type
 */
function getFieldValue($field) {
    // If we have multiple elements (like radio group), get the first one to determine type
    var $firstField = $field.first();
    var fieldType = $firstField.attr('type') || $firstField.prop('tagName').toLowerCase();
    
    if (fieldType === 'checkbox') {
        // Handle multiple checkboxes with same name
        var name = $firstField.attr('name');
        if (name) {
            var values = [];
            // Use the original $field jQuery object to get all checkboxes in the group
            $field.filter(':checked').each(function() {
                values.push(jQuery(this).val());
            });
            
            // If no checked boxes in the group, try finding by name attribute
            if (values.length === 0) {
                jQuery('input[name="' + name + '"]:checked').each(function() {
                    values.push(jQuery(this).val());
                });
            }
            
            return values;
        } else {
            // Single checkbox
            return $firstField.is(':checked') ? [$firstField.val()] : [];
        }
    } else if (fieldType === 'radio') {
        // Radio buttons - get the checked one from the group
        var name = $firstField.attr('name');
        if (name) {
            var checked = jQuery('input[name="' + name + '"]:checked');
            return checked.length > 0 ? checked.val() : '';
        }
        return $firstField.is(':checked') ? $firstField.val() : '';
    } else if (fieldType === 'select') {
        // Select dropdown
        return $firstField.val() || '';
    } else {
        // Text, email, textarea, etc.
        return $firstField.val() || '';
    }
}

/**
 * Evaluate conditional condition
 */
function evaluateConditionalCondition(condition, actualValue, expectedValue) {
    switch (condition) {
        case 'is_not_empty':
            if (Array.isArray(actualValue)) {
                return actualValue.length > 0;
            }
            return actualValue && actualValue.toString().trim() !== '';
            
        case 'is_empty':
            if (Array.isArray(actualValue)) {
                return actualValue.length === 0;
            }
            return !actualValue || actualValue.toString().trim() === '';
            
        case 'equals':
            if (Array.isArray(actualValue)) {
                return actualValue.indexOf(expectedValue) !== -1;
            }
            return actualValue === expectedValue;
            
        case 'not_equals':
            if (Array.isArray(actualValue)) {
                return actualValue.indexOf(expectedValue) === -1;
            }
            return actualValue !== expectedValue;
            
        case 'contains':
            if (Array.isArray(actualValue)) {
                return actualValue.some(function(val) {
                    return val.toLowerCase().indexOf(expectedValue.toLowerCase()) !== -1;
                });
            }
            return actualValue && actualValue.toLowerCase().indexOf(expectedValue.toLowerCase()) !== -1;
            
        case 'not_contains':
            if (Array.isArray(actualValue)) {
                return !actualValue.some(function(val) {
                    return val.toLowerCase().indexOf(expectedValue.toLowerCase()) !== -1;
                });
            }
            return !actualValue || actualValue.toLowerCase().indexOf(expectedValue.toLowerCase()) === -1;
            
        default:
            return false;
    }
}


