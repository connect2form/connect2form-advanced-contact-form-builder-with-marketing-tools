jQuery(document).ready(function($) {
    // Check if datepicker is available (optional)
    if (typeof $.fn.datepicker === 'undefined') {
        // Don't return - continue with form functionality
    }
    
    // Initialize date pickers for DD-MM-YYYY format
    $('.connect2form-datepicker').each(function() {
        var $input = $(this);
        var format = $input.data('format') || 'dd-mm-yyyy'; // Default to DD-MM-YYYY format
        
        // Initialize datepicker
        try {
            $input.datepicker({
                format: format,
                autoHide: true,
                autoShow: false, // Don't show calendar automatically on load
                weekStart: 1, // Monday start
                pick: function(e) {
                    // Let autoHide handle the closing
                    // Also try manual hide as fallback
                    setTimeout(function() {
                        $('.datepicker-dropdown').hide();
                        $('.datepicker-container').hide();
                        $('.datepicker-panel').addClass('datepicker-hidden');
                    }, 50);
                },
                hide: function(e) {
                }
            });
            
            // Ensure datepicker shows when input is clicked/focused
            $input.on('focus click', function(e) {
                // Remove any hidden classes first
                $('.datepicker-panel').removeClass('datepicker-hidden');
                $('.datepicker-dropdown').show();
                $('.datepicker-container').show();
                $input.datepicker('show');
            });
            
        } catch (error) {
            console.error('Error initializing datepicker:', error);
        }
        
        // Close datepicker when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.datepicker-dropdown, .connect2form-datepicker').length) {
                $input.datepicker('hide');
            }
        });
        
        // Add manual input formatting for typing (fallback)
        $input.on('input', function() {
            var value = $input.val().replace(/\D/g, ''); // Remove non-digits
            
            if (value.length > 0) {
                // Format as DD-MM-YYYY
                if (value.length <= 2) {
                    value = value;
                } else if (value.length <= 4) {
                    value = value.substring(0, 2) + '-' + value.substring(2);
                } else if (value.length <= 8) {
                    value = value.substring(0, 2) + '-' + value.substring(2, 4) + '-' + value.substring(4);
                } else {
                    value = value.substring(0, 2) + '-' + value.substring(2, 4) + '-' + value.substring(4, 8);
                }
            }
            
            $input.val(value);
        });
    });



    //Custom selectBox
    $('.connect2form-field-select select').each(function() {
        var $select = $(this);
        var optionsLength = $select.children('option').length;
        
        $select.addClass('hidden');
        $select.wrap('<div class="custom-select"> </div');
        $select.after('<div class="selected-option"></div>')
        
        var selectedOption = $select.next('div.selected-option');
        selectedOption.text($select.children('option').eq(0).text());
        
        // Add change event listener to clear validation errors
        $select.on('change', function() {
            if ($(this).val()) {
                clearFieldError($(this));
            }
        });
        
        var optionsContainer = $('<ul></ul>', {'class': 'options-list'}).insertAfter(selectedOption);
        
        for(var i = 0; i < optionsLength; i++) {
            var optionTemp = $select.children('option').eq(i);
            
            $('<li />', {
                        'class': 'option-item', 
                        text: optionTemp.text(), 
                        rel: optionTemp.val() 
            }).appendTo(optionsContainer);
        }
        
        var optionsList = optionsContainer.children('li');
        
        selectedOption.click(function(e) {
            e.stopPropagation();
            
            $('div.selected-option.active').not(this).each(function(){
            $(this).removeClass('active').next('ul.options-list').hide();
            });
            
            $(this).toggleClass('active').next('ul.options-list').toggle();
        });
        
        optionsList.click(function(e) {
            e.stopPropagation();
            
            var selectedValue = $(this).attr('rel');
            selectedOption.text($(this).text()).removeClass('active');
            
            // Update the actual select element's value
            selectedOption.closest('.custom-select').find('select').val(selectedValue).trigger('change');
            
            optionsContainer.hide();
        })
        
        $(document).click(function(){
            selectedOption.removeClass('active');
            optionsContainer.hide();
        })
    })

    // Handle form submission
    $('.connect2form-form').on('submit', function(e) {
        // Form submission handler
        var $form = $(this);
        var $submit = $form.find('.connect2form-submit');
        var $message = $form.find('.connect2form-message');
        
        // Check AJAX setting
        var enableAjax = true; // Default to true
        if (typeof connect2formCF !== 'undefined' && connect2formCF.formSettings && connect2formCF.formSettings.enable_ajax !== undefined) {
            enableAjax = connect2formCF.formSettings.enable_ajax;
        }
        
        // If AJAX is disabled, handle traditional form submission
        if (!enableAjax) {
            // Ensure conditional fields are properly handled before validation
            $('.connect2form-field[data-conditional="true"]').each(function() {
                var $conditionalField = $(this);
                var dependentFieldId = $conditionalField.data('conditional-field');
                
                // Find the dependent field
                var $dependentField = $('#' + dependentFieldId);
                if (!$dependentField.length) {
                    $dependentField = $('input[name="' + dependentFieldId + '"], select[name="' + dependentFieldId + '"], textarea[name="' + dependentFieldId + '"]');
                }
                if (!$dependentField.length) {
                    $dependentField = $('input[name="' + dependentFieldId + '[]"], select[name="' + dependentFieldId + '[]"], textarea[name="' + dependentFieldId + '[]"]');
                }
                
                if ($dependentField.length) {
                    checkConditionalField($conditionalField, $dependentField);
                }
            });
            
            // Still validate the form before submission
            if (!validateForm($form)) {
                e.preventDefault();
                return false;
            }
            
            // Check if there's a redirect URL set
            var redirectUrl = null;
            var redirectNewTab = false;
            
            // Get redirect settings from form data or localized script
            if (typeof connect2formCF !== 'undefined' && connect2formCF.formSettings) {
                redirectUrl = connect2formCF.formSettings.redirect_url;
                redirectNewTab = connect2formCF.formSettings.redirect_new_tab;
                var redirectType = connect2formCF.formSettings.redirect_type;
            }
            
            // Add referer URL for redirect back to form page
            var refererInput = $('<input>').attr({
                type: 'hidden',
                name: 'wp_http_referer',
                value: window.location.href
            });
            $form.append(refererInput);
            
            // If redirect is set and redirect type is 'redirect', handle it after form submission
            if (redirectUrl && redirectType === 'redirect') {
                // Add redirect parameters to form
                var redirectInput = $('<input>').attr({
                    type: 'hidden',
                    name: 'redirect_url',
                    value: redirectUrl
                });
                var redirectTabInput = $('<input>').attr({
                    type: 'hidden',
                    name: 'redirect_new_tab',
                    value: redirectNewTab ? '1' : '0'
                });
                $form.append(redirectInput).append(redirectTabInput);
            }
            
            // Form will submit normally (page reload)
            return true;
        }
        
        // AJAX submission (existing code)
        e.preventDefault();
        
        // Start AJAX submission

        // Check if connect2formCF is available
        if (typeof connect2formCF === 'undefined') {
            console.error('Connect2Form: connect2formCF is undefined');
            showMessage($message, 'Form configuration error. Please refresh the page.', 'error');
            return;
        }

        // Show loading state
        showLoadingState($submit, true);

        // Clear previous messages and errors
        $message.removeClass('success error').hide();
        $form.find('.field-error').remove();
        $form.find('.error').removeClass('error');

        // Validate form
        if (!validateForm($form)) {
            showLoadingState($submit, false);
            return;
        }
        
        // Form validation passed

      // Prepare form data
      
      var formData = new FormData($form[0]);

      formData.append('action', 'connect2form_submit');

      formData.append('nonce', connect2formCF.nonce);
      
      // Add current page URL as referer
      formData.append('wp_http_referer', window.location.href);



      // Check if form has captcha field before processing reCAPTCHA

      var $captchaField = $form.find('.g-recaptcha, [data-type="captcha"]');

      var hasCaptcha = $captchaField.length > 0;

      

      // Handle reCAPTCHA only if form has captcha field

      var recaptchaType = connect2formCF.recaptchaType;

      

      if (hasCaptcha && recaptchaType === 'v3') {

          // reCAPTCHA v3 - execute before form submission

          if (typeof grecaptcha !== 'undefined') {

              grecaptcha.ready(function() {

                  grecaptcha.execute(connect2formCF.recaptchaSiteKey, {action: 'submit'}).then(function(token) {



                      

                      // Add token to form data

                      formData.append('g-recaptcha-response', token);

                      

                      // Continue with form submission

                      submitForm(formData, $form, $message, $submit);

                  }).catch(function(error) {

                      console.error('Connect2Form: reCAPTCHA v3 execution failed:', error);

                      showMessage($message, 'reCAPTCHA verification failed. Please try again.', 'error');

                      showLoadingState($submit, false);

                  });

              });

          } else {

              console.error('Connect2Form: reCAPTCHA v3 not loaded');

              showMessage($message, 'reCAPTCHA not loaded. Please refresh the page and try again.', 'error');

              showLoadingState($submit, false);

          }

      } else if (hasCaptcha && (recaptchaType === 'v2_checkbox' || recaptchaType === 'v2_invisible')) {

          // reCAPTCHA v2 - check if completed

          if (typeof grecaptcha !== 'undefined') {

              var recaptchaResponse = grecaptcha.getResponse();

              if (!recaptchaResponse) {

                  showMessage($message, 'Please complete the reCAPTCHA verification.', 'error');

                  showLoadingState($submit, false);

                  return;

              }

              



              formData.append('g-recaptcha-response', recaptchaResponse);

              submitForm(formData, $form, $message, $submit);

          } else {

              console.error('Connect2Form: reCAPTCHA v2 not loaded');

              showMessage($message, 'reCAPTCHA not loaded. Please refresh the page and try again.', 'error');

              showLoadingState($submit, false);

          }

      } else {

          // No captcha field or unsupported type - proceed with normal submission

          submitForm(formData, $form, $message, $submit);

      }

  });

    /**
     * Get validation message for a field
     */
    function getFieldValidationMessage(fieldId, fieldType, defaultMessage) {
        // Check if we have field-specific validation messages
        if (typeof connect2formCF !== 'undefined' && connect2formCF.fieldValidationMessages && connect2formCF.fieldValidationMessages[fieldId]) {
            return connect2formCF.fieldValidationMessages[fieldId];
        }
        
        // Fallback to default messages based on field type
        var defaultMessages = {
            'text': 'This field is required.',
            'textarea': 'This field is required.',
            'email': 'Please enter a valid email address.',
            'number': 'Please enter a valid number.',
            'date': 'Please enter a valid date.',
            'phone': 'Please enter a valid phone number.',
            'select': 'Please select an option.',
            'radio': 'Please select an option.',
            'checkbox': 'Please select at least one option.',
            'file': 'Please select a file.'
        };
        
        return defaultMessages[fieldType] || defaultMessage || 'This field is required.';
    }

    // Form validation
    function validateForm($form) {
        var isValid = true;
        var $message = $form.find('.connect2form-message');

        // Clear previous messages and errors
        $message.removeClass('success error').hide();
        clearFieldError($form.find('input, textarea, select'));

        // Validate required fields
        $form.find('[required]').each(function() {
            var $field = $(this);
            var value = $field.val();
            var type = $field.attr('type');
            var fieldName = $field.attr('name');
            
            // Skip validation for disabled fields (conditional fields that are hidden)
            if ($field.prop('disabled')) {
                return; // Skip this field
            }
            
            // Skip validation for fields in hidden conditional containers
            var $fieldContainer = $field.closest('.connect2form-field');
            if ($fieldContainer.length && $fieldContainer.css('display') === 'none') {
                return; // Skip this field
            }

            // Special handling for consent fields (single checkbox)
            if (type === 'checkbox' && !fieldName.includes('[]')) {
                var isChecked = $field.is(':checked');
                
                if (!isChecked) {
                    isValid = false;
                    var fieldId = $field.attr('id') || fieldName;
                    var validationMessage = getFieldValidationMessage(fieldId, 'consent', 'You must agree to the terms before submitting.');
                    showFieldError($field, validationMessage);
                    return; // Skip rest of validation for this field
                } else {
                    clearFieldError($field);
                    return; // Skip rest of validation for this field
                }
            }
            
            // Special handling for checkbox groups
            if (type === 'checkbox' && fieldName.includes('[]')) {
                // For checkbox groups, check if at least one is checked
                var checkboxName = fieldName.replace('[]', ''); // Remove [] suffix
                var $checkboxGroup = $form.find('input[type="checkbox"][name="' + fieldName + '"]');
                var isChecked = $checkboxGroup.filter(':checked').length > 0;
                
                if (!isChecked) {
                    isValid = false;
                    // Get field ID for validation message - for checkboxes, use the name without []
                    var fieldId = $field.attr('id') || fieldName.replace('[]', '');
                    var validationMessage = getFieldValidationMessage(fieldId, 'checkbox', 'Please select at least one option.');
                    
                    // Show error on the fieldset or first checkbox
                    var $fieldset = $field.closest('fieldset');
                    if ($fieldset.length) {
                        showFieldError($fieldset, validationMessage);
                    } else {
                        showFieldError($field, validationMessage);
                    }
                    return; // Skip rest of validation for this field
                } else {
                    // Clear error from fieldset or checkbox
                    var $fieldset = $field.closest('fieldset');
                    if ($fieldset.length) {
                        clearFieldError($fieldset);
                    } else {
                        clearFieldError($field);
                    }
                    return; // Skip rest of validation for this field
                }
            }
            
            // Special handling for radio buttons
            if (type === 'radio') {
                var $radioGroup = $form.find('input[type="radio"][name="' + fieldName + '"]');
                var isChecked = $radioGroup.filter(':checked').length > 0;
                
                if (!isChecked) {
                    isValid = false;
                    // Get field ID for validation message - for radio buttons, use the name
                    var fieldId = $field.attr('id') || fieldName;
                    var validationMessage = getFieldValidationMessage(fieldId, 'radio', 'Please select an option.');
                    
                    // Show error on the fieldset or first radio
                    var $fieldset = $field.closest('fieldset');
                    if ($fieldset.length) {
                        showFieldError($fieldset, validationMessage);
                    } else {
                        showFieldError($field, validationMessage);
                    }
                    return; // Skip rest of validation for this field
                } else {
                    // Clear error from fieldset or radio
                    var $fieldset = $field.closest('fieldset');
                    if ($fieldset.length) {
                        clearFieldError($fieldset);
                    } else {
                        clearFieldError($field);
                    }
                    return; // Skip rest of validation for this field
                }
            }

            if (!value) {
                isValid = false;
                // Get field ID for validation message - use ID if available, otherwise use name
                var fieldId = $field.attr('id') || fieldName;
                var validationMessage = getFieldValidationMessage(fieldId, type, 'This field is required.');
                showFieldError($field, validationMessage);
            } else {
                clearFieldError($field);

                // Validate field type
                switch (type) {
                    case 'email':
                        if (!isValidEmail(value)) {
                            isValid = false;
                            var fieldId = $field.attr('id') || fieldName;
                            var validationMessage = getFieldValidationMessage(fieldId, 'email', 'Please enter a valid email address.');
                            showFieldError($field, validationMessage);
                        }
                        break;

                    case 'number':
                        var min = $field.attr('min');
                        var max = $field.attr('max');
                        var num = parseFloat(value);

                        if (isNaN(num)) {
                            isValid = false;
                            var fieldId = $field.attr('id') || fieldName;
                            var validationMessage = getFieldValidationMessage(fieldId, 'number', 'Please enter a valid number.');
                            showFieldError($field, validationMessage);
                        } else if (min && num < parseFloat(min)) {
                            isValid = false;
                            showFieldError($field, 'Value must be at least ' + min + '.');
                        } else if (max && num > parseFloat(max)) {
                            isValid = false;
                            showFieldError($field, 'Value must be at most ' + max + '.');
                        }
                        break;

                    case 'date':
                    case 'text':
                        // Check if this is a date field (has date pattern or datepicker class)
                        if ($field.hasClass('connect2form-datepicker') || $field.attr('pattern') === '\\d{2}-\\d{2}-\\d{4}') {
                            // Validate date format DD-MM-YYYY
                            if (value) {
                                var dateRegex = /^\d{2}-\d{2}-\d{4}$/;
                                if (!dateRegex.test(value)) {
                                    isValid = false;
                                    var fieldId = $field.attr('id') || fieldName;
                                    var validationMessage = getFieldValidationMessage(fieldId, 'date', 'Please enter a valid date in DD-MM-YYYY format.');
                                    showFieldError($field, validationMessage);
                                } else {
                                    // Parse DD-MM-YYYY format
                                    var parts = value.split('-');
                                    var day = parseInt(parts[0], 10);
                                    var month = parseInt(parts[1], 10) - 1; // Month is 0-indexed in JavaScript
                                    var year = parseInt(parts[2], 10);
                                    
                                    var selectedDate = new Date(year, month, day);
                                    
                                    // Check if the parsed date is valid (handles leap years, etc.)
                                    if (selectedDate.getDate() !== day || selectedDate.getMonth() !== month || selectedDate.getFullYear() !== year) {
                                        isValid = false;
                                        var fieldId = $field.attr('id') || fieldName;
                                        var validationMessage = getFieldValidationMessage(fieldId, 'date', 'Please enter a valid date.');
                                        showFieldError($field, validationMessage);
                                    } else {
                                        var today = new Date();
                                        today.setHours(0, 0, 0, 0);
                                        
                                        // Check if date is in the past (optional - you can remove this if you want to allow past dates)
                                        if (selectedDate < today) {
                                            isValid = false;
                                            var fieldId = $field.attr('id') || fieldName;
                                            var validationMessage = getFieldValidationMessage(fieldId, 'date', 'Please select a future date.');
                                            showFieldError($field, validationMessage);
                                        }
                                    }
                                }
                            }
                        }
                        break;

                    case 'file':
                        var files = $field[0].files;
                        var maxSize = parseFloat($field.data('max-size')) || 5;
                        var sizeUnit = $field.data('size-unit') || 'MB';
                        var maxFiles = parseInt($field.data('max-files')) || 1;
                        var allowedTypes = $field.data('allowed-types') ? 
                            String($field.data('allowed-types')).split(',').map(function(type) {
                                return type.trim().toLowerCase().replace('.', '');
                            }) : [];

                        // Check if field is required and has no files
                        if ($field.attr('required') && files.length === 0) {
                            isValid = false;
                            var fieldId = $field.attr('id') || fieldName;
                            var validationMessage = getFieldValidationMessage(fieldId, 'file', 'This field is required.');
                            showFieldError($field, validationMessage);
                            break;
                        }

                        // Check number of files
                        if (files.length > maxFiles) {
                            isValid = false;
                            showFieldError($field, 'Maximum ' + maxFiles + ' file(s) allowed. You selected ' + files.length + ' file(s).');
                            break;
                        }

                        // Validate each file
                        var fileError = false;
                        if (files.length > 0) {
                            for (var i = 0; i < files.length; i++) {
                                var file = files[i];
                                var ext = file.name.split('.').pop().toLowerCase();

                                // Check file type if allowed types are specified
                                if (allowedTypes.length > 0) {
                                    var isValidType = false;
                                    for (var j = 0; j < allowedTypes.length; j++) {
                                        var allowedExt = allowedTypes[j].toLowerCase().replace('.', '');
                                        if (ext === allowedExt) {
                                            isValidType = true;
                                            break;
                                        }
                                    }
                                    if (!isValidType) {
                                        isValid = false;
                                        fileError = true;
                                        showFieldError($field, 'Invalid file type "' + ext + '" in "' + file.name + '". Allowed types: ' + allowedTypes.join(', '));
                                        break;
                                    }
                                }

                                // Check file size
                                var maxSizeBytes;
                                switch (sizeUnit) {
                                    case 'KB':
                                        maxSizeBytes = maxSize * 1024;
                                        break;
                                    case 'MB':
                                        maxSizeBytes = maxSize * 1024 * 1024;
                                        break;
                                    default:
                                        maxSizeBytes = maxSize * 1024 * 1024; // Default to MB
                                        break;
                                }
                                
                                if (file.size > maxSizeBytes) {
                                    isValid = false;
                                    fileError = true;
                                    var fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                                    showFieldError($field, 'File "' + file.name + '" is too large (' + fileSizeMB + ' MB). Maximum allowed: ' + maxSize + ' ' + sizeUnit + '.');
                                    break;
                                }
                            }
                        }
                        break;
                }
            }
        });

        // Validate ALL file fields (not just required ones)
        $form.find('input[type="file"]').each(function() {
            var $field = $(this);
            var files = $field[0].files;
            var maxSize = parseFloat($field.data('max-size')) || 5;
            var sizeUnit = $field.data('size-unit') || 'MB';
            var maxFiles = parseInt($field.data('max-files')) || 1;
            var allowedTypes = $field.data('allowed-types') ? 
                String($field.data('allowed-types')).split(',').map(function(type) {
                    return type.trim().toLowerCase().replace('.', '');
                }) : [];

            // Only validate if files are selected
            if (files.length > 0) {
                // Check number of files
                if (files.length > maxFiles) {
                    isValid = false;
                    showFieldError($field, 'Maximum ' + maxFiles + ' file(s) allowed. You selected ' + files.length + ' file(s).');
                    return; // Skip to next field
                }

                // Validate each file
                for (var i = 0; i < files.length; i++) {
                    var file = files[i];
                    var ext = file.name.split('.').pop().toLowerCase();

                    // Check file type if allowed types are specified
                    if (allowedTypes.length > 0) {
                        var isValidType = false;
                        for (var j = 0; j < allowedTypes.length; j++) {
                            var allowedExt = allowedTypes[j].toLowerCase().replace('.', '');
                            if (ext === allowedExt) {
                                isValidType = true;
                                break;
                            }
                        }
                        if (!isValidType) {
                            isValid = false;
                            showFieldError($field, 'Invalid file type "' + ext + '" in "' + file.name + '". Allowed types: ' + allowedTypes.join(', '));
                            return; // Skip to next field
                        }
                    }

                    // Check file size
                    var maxSizeBytes;
                    switch (sizeUnit) {
                        case 'KB':
                            maxSizeBytes = maxSize * 1024;
                            break;
                        case 'MB':
                            maxSizeBytes = maxSize * 1024 * 1024;
                            break;
                        default:
                            maxSizeBytes = maxSize * 1024 * 1024; // Default to MB
                            break;
                    }
                    
                    if (file.size > maxSizeBytes) {
                        isValid = false;
                        var fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                        showFieldError($field, 'File "' + file.name + '" is too large (' + fileSizeMB + ' MB). Maximum allowed: ' + maxSize + ' ' + sizeUnit + '.');
                        return; // Skip to next field
                    }
                }
            }
        });

        // Validate CAPTCHA (only if required)
        var $captcha = $form.find('.g-recaptcha');
        if ($captcha.length) {
            // Check if the CAPTCHA field is required by looking at the field container
            var $captchaContainer = $captcha.closest('.connect2form-field');
            var isCaptchaRequired = $captchaContainer.hasClass('required') || 
                                   $captchaContainer.find('.required').length > 0 ||
                                   $captchaContainer.data('required') === true;
            
            if (isCaptchaRequired) {
                if (typeof grecaptcha === 'undefined') {
                    isValid = false;
                    showMessage($message, 'reCAPTCHA is not loaded. Please refresh the page and try again.', 'error');
                } else {
                    var captchaResponse = grecaptcha.getResponse();
                    if (!captchaResponse) {
                        isValid = false;
                        showMessage($message, 'Please complete the CAPTCHA.', 'error');
                    }
                }
            }
        }

        return isValid;
    }

    // Helper functions
    function isValidEmail(email) {
        var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    function showFieldError($field, message) {
        $field.addClass('error');
        
        // For fieldsets (checkbox/radio groups), append error after the fieldset
        if ($field.is('fieldset')) {
            if (!$field.find('.field-error').length) {
                $field.append('<div class="field-error">' + message + '</div>');
            }
        } else {
            // For regular fields, append error after the field
            if (!$field.next('.field-error').length) {
                $field.after('<div class="field-error">' + message + '</div>');
            }
        }
        
        // Scroll to first error if enabled
        scrollToFirstError($field);
    }
    
    function scrollToFirstError($currentField) {
        // Check if scroll to error is enabled
        var scrollToError = true; // Default to true
        if (typeof connect2formCF !== 'undefined' && connect2formCF.formSettings && connect2formCF.formSettings.scroll_to_error !== undefined) {
            scrollToError = connect2formCF.formSettings.scroll_to_error;
        }
        
        if (!scrollToError) {
            return;
        }
        
        // Find the first error field in the form
        var $form = $currentField.closest('.connect2form-form');
        var $firstError = $form.find('.error').first();
        
        if ($firstError.length) {
            // Scroll to the first error field
            $('html, body').animate({
                scrollTop: $firstError.offset().top - 100 // 100px offset from top
            }, 500);
            
            // Focus on the first error field
            setTimeout(function() {
                $firstError.focus();
            }, 600);
        }
    }

    function clearFieldError($field) {
        if ($field.length) {
            $field.each(function() {
                var $current = $(this);
                $current.removeClass('error');
                
                // For fieldsets, remove error from inside
                if ($current.is('fieldset')) {
                    $current.find('.field-error').remove();
                } else {
                    // For regular fields, remove error from after
                    $current.next('.field-error').remove();
                }
            });
        }
    }

    function showMessage($message, text, type) {
        $message
            .removeClass('success error')
            .addClass(type)
            .html(text)
            .show();
    }

    // Handle file upload preview
    $('input[type="file"]').on('change', function() {
        var $input = $(this);
        var $preview = $input.siblings('.file-preview');
        
        if (!$preview.length) {
            $preview = $('<div class="file-preview"></div>').insertAfter($input);
        }

        $preview.empty();

        if (this.files && this.files.length > 0) {
            for (var i = 0; i < this.files.length; i++) {
                var file = this.files[i];
                var reader = new FileReader();

                reader.onload = function(e) {
                    if (file.type.startsWith('image/')) {
                        $preview.append('<img src="' + e.target.result + '" alt="Preview">');
                    } else {
                        $preview.append('<div class="file-name">' + file.name + '</div>');
                    }
                };

                reader.readAsDataURL(file);
            }
        }
    });

    // Handle image choice selection
    $('.connect2form-image-choice input[type="radio"]').on('change', function() {
        var $choice = $(this).closest('.connect2form-image-choice');
        $choice.siblings().removeClass('selected');
        $choice.addClass('selected');
    });

    // Phone number formatting and validation
    $('.connect2form-field input[type="tel"]').on('input', function() {
        var $input = $(this);
        var value = $input.val();
        
        // Remove all non-digit characters except +, -, (, ), and spaces
        var cleaned = value.replace(/[^0-9\+\-\(\)\s]/g, '');
        
        // Update the input value with cleaned version
        if (cleaned !== value) {
            $input.val(cleaned);
        }
        
        // Auto-format phone numbers (optional enhancement)
        var digitsOnly = cleaned.replace(/[^0-9]/g, '');
        if (digitsOnly.length >= 10 && digitsOnly.length <= 15) {
            // Format US phone numbers
            if (digitsOnly.length === 10) {
                var formatted = '(' + digitsOnly.substring(0, 3) + ') ' + 
                               digitsOnly.substring(3, 6) + '-' + 
                               digitsOnly.substring(6);
                $input.val(formatted);
            }
        }
    });
    
    // Phone number validation on blur
    $('.connect2form-field input[type="tel"]').on('blur', function() {
        var $field = $(this);
        var value = $field.val();
        var digitsOnly = value.replace(/[^0-9]/g, '');
        
        if (value && digitsOnly.length < 7) {
            $field.addClass('invalid-phone');
            if (!$field.siblings('.phone-error').length) {
                $field.after('<div class="phone-error" style="color: #dc3232; font-size: 12px; margin-top: 5px;">Please enter a valid phone number with at least 7 digits.</div>');
            }
        } else {
            $field.removeClass('invalid-phone');
            $field.siblings('.phone-error').remove();
        }
    });

    // Conditional field logic
    function initConditionalFields() {
        
        // Check all conditional fields on page load
        $('.connect2form-field[data-conditional="true"]').each(function() {
            var $conditionalField = $(this);
            var dependentFieldId = $conditionalField.data('conditional-field');
            
            
            // Find the dependent field by ID, name, or multiple selectors
            var $dependentField = $('#' + dependentFieldId);
            if (!$dependentField.length) {
                // Try to find by name attribute (for radio/checkbox groups)
                $dependentField = $('input[name="' + dependentFieldId + '"], select[name="' + dependentFieldId + '"], textarea[name="' + dependentFieldId + '"]');
            }
            if (!$dependentField.length) {
                // Try to find by name with array notation (for checkboxes)
                $dependentField = $('input[name="' + dependentFieldId + '[]"], select[name="' + dependentFieldId + '[]"], textarea[name="' + dependentFieldId + '[]"]');
            }
            if (!$dependentField.length) {
                // Try to find by ID
                $dependentField = $('input[id="' + dependentFieldId + '"], select[id="' + dependentFieldId + '"], textarea[id="' + dependentFieldId + '"]');
            }
            if (!$dependentField.length) {
                // Try to find within field container
                $dependentField = $('[data-field-id="' + dependentFieldId + '"]').find('input, select, textarea');
            }
            
            
            if ($dependentField.length) {
                checkConditionalField($conditionalField, $dependentField);
            } else {
            }
        });
        
        // Handle field changes that might affect conditional fields
        $('.connect2form-field input, .connect2form-field select, .connect2form-field textarea').on('change input', function() {
            var $changedField = $(this);
            var fieldId = $changedField.attr('id') || $changedField.attr('name');
            
            // Find all conditional fields that depend on this field
            $('.connect2form-field[data-conditional="true"]').each(function() {
                var $conditionalField = $(this);
                var dependentFieldId = $conditionalField.data('conditional-field');
                
                if (dependentFieldId === fieldId) {
                    checkConditionalField($conditionalField, $changedField);
                }
            });
        });
    }

    function checkConditionalField($conditionalField, $dependentField) {
        var condition = $conditionalField.data('conditional-condition');
        var expectedValue = $conditionalField.data('conditional-value');
        var dependentValue = getFieldValue($dependentField);
        
        // Debug logging
        
        var shouldShow = evaluateConditionalCondition(condition, dependentValue, expectedValue);
        
        
        if (shouldShow) {
            $conditionalField.removeAttr('style').addClass('connect2form-field-visible');
            // Re-enable required fields when shown
            $conditionalField.find('input[required], select[required], textarea[required]').prop('disabled', false);
        } else {
            $conditionalField.removeClass('connect2form-field-visible').attr('style', 'display: none;');
            // Disable required fields when hidden to prevent validation errors
            $conditionalField.find('input[required], select[required], textarea[required]').prop('disabled', true);
        }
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
                    values.push($(this).val());
                });
                
                
                // If no checked boxes in the group, try finding by name attribute
                if (values.length === 0) {
                }
                
                return values;
            } else {
                // Single checkbox
                var singleValue = $firstField.is(':checked') ? [$firstField.val()] : [];
                return singleValue;
            }
        } else if (fieldType === 'radio') {
            // Radio buttons - get the checked one from the group
            var name = $firstField.attr('name');
            if (name) {
                var checked = $('input[name="' + name + '"]:checked');
                var radioValue = checked.length > 0 ? checked.val() : '';
                return radioValue;
            }
            var singleRadioValue = $firstField.is(':checked') ? $firstField.val() : '';
            return singleRadioValue;
        } else if (fieldType === 'select') {
            // Select dropdown
            var selectValue = $firstField.val() || '';
            return selectValue;
        } else {
            // Text, email, textarea, etc.
            var textValue = $firstField.val() || '';
            return textValue;
        }
    }
    
    /**
     * Evaluate conditional condition
     */
    function evaluateConditionalCondition(condition, actualValue, expectedValue) {
        
        var result = false;
        
        switch (condition) {
            case 'is_not_empty':
                if (Array.isArray(actualValue)) {
                    result = actualValue.length > 0;
                } else {
                    result = actualValue && actualValue.toString().trim() !== '';
                }
                break;
                
            case 'is_empty':
                if (Array.isArray(actualValue)) {
                    result = actualValue.length === 0;
                } else {
                    result = !actualValue || actualValue.toString().trim() === '';
                }
                break;
                
            case 'equals':
                if (Array.isArray(actualValue)) {
                    result = actualValue.indexOf(expectedValue) !== -1;
                } else {
                    result = actualValue === expectedValue;
                }
                break;
                
            case 'not_equals':
                if (Array.isArray(actualValue)) {
                    result = actualValue.indexOf(expectedValue) === -1;
                } else {
                    result = actualValue !== expectedValue;
                }
                break;
                
            case 'contains':
                if (Array.isArray(actualValue)) {
                    result = actualValue.some(function(val) {
                        return val.toLowerCase().indexOf(expectedValue.toLowerCase()) !== -1;
                    });
                } else {
                    result = actualValue && actualValue.toLowerCase().indexOf(expectedValue.toLowerCase()) !== -1;
                }
                break;
                
            case 'not_contains':
                if (Array.isArray(actualValue)) {
                    result = !actualValue.some(function(val) {
                        return val.toLowerCase().indexOf(expectedValue.toLowerCase()) !== -1;
                    });
                } else {
                    result = !actualValue || actualValue.toLowerCase().indexOf(expectedValue.toLowerCase()) === -1;
                }
                break;
                
            default:
                result = false;
        }
        
        return result;
    }

    // Initialize conditional fields on page load
    initConditionalFields();
    
    // Enhanced event handling for conditional fields
    $('.connect2form-form').on('change click', 'input[type="radio"], input[type="checkbox"]', function() {
        
        var $changedField = $(this);
        var fieldName = $changedField.attr('name');
        var fieldId = $changedField.attr('id') || fieldName;
        
        
        // Update all conditional fields that depend on this field
        $('.connect2form-field[data-conditional="true"]').each(function() {
            var $conditionalField = $(this);
            var dependentFieldId = $conditionalField.data('conditional-field');
            
            
            if (dependentFieldId === fieldId || dependentFieldId === fieldName || 
                dependentFieldId === fieldName.replace('[]', '') || 
                fieldName === dependentFieldId + '[]') {
                
                // Find the dependent field again
                var $dependentField = $('#' + dependentFieldId);
                if (!$dependentField.length) {
                    $dependentField = $('input[name="' + dependentFieldId + '"], select[name="' + dependentFieldId + '"], textarea[name="' + dependentFieldId + '"]');
                }
                if (!$dependentField.length) {
                    $dependentField = $('input[name="' + dependentFieldId + '[]"], select[name="' + dependentFieldId + '[]"], textarea[name="' + dependentFieldId + '[]"]');
                }
                if (!$dependentField.length) {
                    $dependentField = $('[data-field-id="' + dependentFieldId + '"]').find('input, select, textarea');
                }
                
                
                if ($dependentField.length) {
                    checkConditionalField($conditionalField, $dependentField);
                }
            }
        });
    });
    
    // General event handling for other field types
    $('.connect2form-form').on('change keyup input', 'input:not([type="radio"]):not([type="checkbox"]), select, textarea', function() {
        var $changedField = $(this);
        var fieldId = $changedField.attr('id') || $changedField.attr('name');
        
        // Update all conditional fields that depend on this field
        $('.connect2form-field[data-conditional="true"]').each(function() {
            var $conditionalField = $(this);
            var dependentFieldId = $conditionalField.data('conditional-field');
            
            if (dependentFieldId === fieldId) {
                checkConditionalField($conditionalField, $changedField);
            }
        });
    });
    
    // Initialize UTM tracking
    initUTMTracking();
    
    // Check for success message from traditional form submission
    checkForSuccessMessage();
    
    // Function to check for success message from traditional form submission
    function checkForSuccessMessage() {
        var urlParams = new URLSearchParams(window.location.search);
        var success = urlParams.get('connect2form_success');
        var message = urlParams.get('connect2form_message');
        var formId = urlParams.get('connect2form_form_id');
        
        if (success === '1' && message) {
            // Check if this message is for the current form
            var currentFormId = connect2formCF ? connect2formCF.formId : null;
            if (!currentFormId || formId === currentFormId.toString()) {
                // Find the form and show success message
                var $form = $('.connect2form-form').first();
                if ($form.length) {
                    var $message = $form.find('.connect2form-message');
                    if ($message.length) {
                        showMessage($message, decodeURIComponent(message), 'success');
                        
                        // Clear the URL parameters to prevent showing the message again on refresh
                        var newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                        window.history.replaceState({}, document.title, newUrl);
                    }
                }
            }
        }
    }
    
    // Function to capture UTM parameters from URL
    function initUTMTracking() {
        // Get UTM parameters from URL
        var urlParams = new URLSearchParams(window.location.search);
        var utmParams = {
            'utm_source': urlParams.get('utm_source') || '',
            'utm_medium': urlParams.get('utm_medium') || '',
            'utm_campaign': urlParams.get('utm_campaign') || '',
            'utm_term': urlParams.get('utm_term') || '',
            'utm_content': urlParams.get('utm_content') || ''
        };
        
        // Populate UTM hidden fields
        $('input[data-utm-param]').each(function() {
            var $input = $(this);
            var param = $input.data('utm-param');
            if (utmParams[param]) {
                $input.val(utmParams[param]);
            }
        });
        
        // Store UTM parameters in session storage for future use
        if (Object.values(utmParams).some(function(val) { return val !== ''; })) {
            sessionStorage.setItem('connect2form_utm_params', JSON.stringify(utmParams));
        }
    }

    // Function to submit form data
    function submitForm(formData, $form, $message, $submit) {
        // Submit form data via AJAX
        
        $.ajax({
            url: connect2formCF.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response && response.success) {
                    showMessage($message, response.data.message, 'success');
                    $form[0].reset();
                    
                    // Handle redirect if specified
                    if (response.data.redirect_url) {
                        setTimeout(function() {
                            if (response.data.redirect_new_tab) {
                                // Open in new tab
                                window.open(response.data.redirect_url, '_blank');
                            } else {
                                // Open in same tab
                                window.location.href = response.data.redirect_url;
                            }
                        }, 1000); // 1 second delay to show the message
                    }
                } else {
                    var errorMessage = response && response.data ? response.data : 'An error occurred. Please try again.';
                    showMessage($message, errorMessage, 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error('Connect2Form: AJAX error:', xhr, status, error);
                var errorMessage = 'An error occurred. Please try again.';
                if (xhr.responseText) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response && response.data) {
                            errorMessage = response.data;
                        }
                    } catch (e) {
                        // Use default error message
                    }
                }
                
                showMessage($message, errorMessage, 'error');
            },
            complete: function() {
                showLoadingState($submit, false);
            }
        });
    }

    /**
     * Show/hide loading state on submit button
     */
    function showLoadingState($submit, isLoading) {
        if (isLoading) {
            // Store original text
            if (!$submit.data('original-text')) {
                $submit.data('original-text', $submit.text());
            }
            
            // Add loading class and update text
            $submit.addClass('connect2form-loading')
                   .prop('disabled', true)
                   .html('<span class="connect2form-spinner"></span><span class="connect2form-loading-text">Submitting...</span>');
        } else {
            // Restore original state
            var originalText = $submit.data('original-text') || 'Submit';
            $submit.removeClass('connect2form-loading')
                   .prop('disabled', false)
                   .text(originalText);
        }
    }
}); 
