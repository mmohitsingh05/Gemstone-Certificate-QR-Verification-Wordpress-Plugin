/**
 * Gemstone Certificate Admin JavaScript
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        
        // Dynamic field management for certificate types
        initFieldManagement();
        
        // Certificate type selector on product page
        initProductCertificateTypeSelector();
        
    });

    /**
     * Initialize field management for certificate type creation
     */
    function initFieldManagement() {
        var fieldContainer = $('#gc-fields-container');
        
        if (fieldContainer.length === 0) {
            return;
        }

        var fieldTemplate = $('.gc-field-row:first').clone();

        // Add new field
        $('#gc-add-field').on('click', function(e) {
            e.preventDefault();
            var newField = fieldTemplate.clone();
            newField.find('input, select').val('');
            newField.find('input[type="checkbox"]').prop('checked', false);
            fieldContainer.append(newField);
        });

        // Remove field
        $(document).on('click', '.gc-remove-field', function(e) {
            e.preventDefault();
            if ($('.gc-field-row').length > 1) {
                $(this).closest('.gc-field-row').remove();
            } else {
                alert('At least one field is required.');
            }
        });

        // Sortable fields (if jQuery UI is available)
        if ($.fn.sortable) {
            fieldContainer.sortable({
                handle: '.gc-field-row',
                placeholder: 'gc-field-placeholder',
                cursor: 'move'
            });
        }
    }

    /**
     * Initialize certificate type selector on product edit page
     */
    function initProductCertificateTypeSelector() {
        var certificateTypeSelect = $('#_gc_certificate_type');
        
        if (certificateTypeSelect.length === 0) {
            return;
        }

        // Show/hide certificate fields based on selection
        certificateTypeSelect.on('change', function() {
            var typeId = $(this).val();
            var fieldsContainer = $('#gc_certificate_fields');
            
            if (typeId) {
                // Show loading message
                if (fieldsContainer.length) {
                    fieldsContainer.html('<p>Loading certificate fields...</p>');
                }
                
                // Reload page to show fields for selected type
                // In a production environment, you might want to use AJAX here
                var url = new URL(window.location.href);
                url.searchParams.set('gc_type', typeId);
                
                if (confirm('Reload page to load certificate fields for the selected type?')) {
                    window.location.href = url.toString();
                }
            } else {
                if (fieldsContainer.length) {
                    fieldsContainer.empty();
                }
            }
        });
    }

    /**
     * Confirmation dialogs for delete actions
     */
    $(document).on('click', '.button-link-delete', function(e) {
        if (!confirm('Are you sure you want to delete this item?')) {
            e.preventDefault();
            return false;
        }
    });

    /**
     * Copy reference number to clipboard
     */
    $(document).on('click', '.gc-copy-reference', function(e) {
        e.preventDefault();
        var refNumber = $(this).data('ref');
        
        // Create temporary input
        var temp = $('<input>');
        $('body').append(temp);
        temp.val(refNumber).select();
        document.execCommand('copy');
        temp.remove();
        
        // Show feedback
        var originalText = $(this).text();
        $(this).text('Copied!');
        
        setTimeout(function() {
            $(this).text(originalText);
        }.bind(this), 2000);
    });

})(jQuery);