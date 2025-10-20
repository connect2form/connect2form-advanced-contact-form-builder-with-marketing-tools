jQuery(document).ready(function($) {
    
    // ==========================================
    // IMPORT FORM FUNCTIONALITY
    // ==========================================
    
    // Open Import Modal
    $('#import-form-btn').on('click', function() {
        $('#import-form-modal').fadeIn(200);
    });
    
    // Close Import Modal
    $('.close-import-modal, #import-form-modal').on('click', function(e) {
        if (e.target.id === 'import-form-modal' || $(e.target).hasClass('close-import-modal')) {
            $('#import-form-modal').fadeOut(200);
            $('#import-file-input').val('');
        }
    });
    
    // Execute Import
    $('#execute-import-btn').on('click', function() {
        var fileInput = document.getElementById('import-file-input');
        
        if (!fileInput.files.length) {
            alert('Please select a JSON file to import.');
            return;
        }
        
        var file = fileInput.files[0];
        
        // Validate file type
        if (!file.name.endsWith('.json')) {
            alert('Invalid file type. Please select a .json file.');
            return;
        }
        
        var formData = new FormData();
        formData.append('action', 'connect2form_import_form');
        formData.append('import_file', file);
        formData.append('nonce', connect2formCF.submissionBulkExportNonce);
        
        var $button = $(this);
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Importing...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $('#import-form-modal').fadeOut(200);
                    $('#import-file-input').val('');
                    
                    // Show success message
                    $('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>')
                        .insertAfter('.wp-header-end')
                        .delay(2000)
                        .fadeOut(function() {
                            // Reload page to show new form
                            window.location.reload();
                        });
                } else {
                    alert('Import failed: ' + (response.data || 'Unknown error'));
                }
                
                $button.prop('disabled', false).html('<span class="dashicons dashicons-upload"></span> Import Form');
            },
            error: function(xhr, status, error) {
                alert('Import error: ' + error);
                $button.prop('disabled', false).html('<span class="dashicons dashicons-upload"></span> Import Form');
            }
        });
    });
    
    
    // ==========================================
    // EXPORT FORM FUNCTIONALITY
    // ==========================================
    
    // Open Export Modal
    $(document).on('click', '.export-form-btn', function(e) {
        e.preventDefault();
        
        var formId = $(this).data('form-id');
        var formTitle = $(this).data('form-title') || 'Form';
        
        $('#export-form-modal').fadeIn(200);
        $('#export-form-modal').data('form-id', formId);
        $('#export-form-modal').data('form-title', formTitle);
        $('#export-modal-form-title').text(formTitle);
    });
    
    // Close Export Modal
    $('.close-export-modal, #export-form-modal').on('click', function(e) {
        if (e.target.id === 'export-form-modal' || $(e.target).hasClass('close-export-modal')) {
            $('#export-form-modal').fadeOut(200);
        }
    });
    
    // Execute Export
    $('#execute-export-form-btn').on('click', function() {
        var formId = $('#export-form-modal').data('form-id');
        var formTitle = $('#export-form-modal').data('form-title');
        var includeSubmissions = $('input[name="include_submissions"]:checked').val();
        
        var $button = $(this);
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Exporting...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'connect2form_export_form',
                form_id: formId,
                include_submissions: includeSubmissions,
                nonce: connect2formCF.submissionBulkExportNonce
            },
            success: function(response) {
                if (response.success) {
                    // Create and download JSON file
                    var jsonData = response.data.data;
                    var filename = response.data.filename;
                    
                    var blob = new Blob([jsonData], { type: 'application/json' });
                    var link = document.createElement('a');
                    var url = URL.createObjectURL(blob);
                    link.setAttribute('href', url);
                    link.setAttribute('download', filename);
                    link.style.visibility = 'hidden';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    
                    $('#export-form-modal').fadeOut(200);
                    
                    $('<div class="notice notice-success is-dismissible"><p>Form exported successfully!</p></div>')
                        .insertAfter('.wp-header-end')
                        .delay(3000)
                        .fadeOut();
                } else {
                    alert('Export failed: ' + (response.data || 'Unknown error'));
                }
                
                $button.prop('disabled', false).html('<span class="dashicons dashicons-download"></span> Export');
            },
            error: function(xhr, status, error) {
                alert('Export error: ' + error);
                $button.prop('disabled', false).html('<span class="dashicons dashicons-download"></span> Export');
            }
        });
    });
    
    // Add rotation animation
    $('<style>@keyframes rotation { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }</style>').appendTo('head');
});


