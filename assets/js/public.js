/**
 * Gemstone Certificate Public JavaScript
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        
        // Format reference number input
        initReferenceNumberFormatter();
        
        // Print certificate functionality
        initPrintButton();
        
        // Share certificate functionality
        initShareButton();
        
    });

    /**
     * Format reference number input as user types
     */
    function initReferenceNumberFormatter() {
        $('.gc-ref-input').on('input', function() {
            var value = $(this).val().toUpperCase();
            $(this).val(value);
        });

        // Focus effect
        $('.gc-ref-input').on('focus', function() {
            $(this).parent().addClass('focused');
        }).on('blur', function() {
            $(this).parent().removeClass('focused');
        });
    }

    /**
     * Initialize print button
     */
    function initPrintButton() {
        // Add print button if not exists
        if ($('.gemstone-certificate-container').length > 0 && $('.gc-print-button').length === 0) {
            var printButton = $('<button class="gc-print-button button" style="margin-left: 10px;">Print Certificate</button>');
            $('.certificate-footer .button').parent().append(printButton);
            
            printButton.on('click', function(e) {
                e.preventDefault();
                window.print();
            });
        }
    }

    /**
     * Initialize share button
     */
    function initShareButton() {
        if ($('.gemstone-certificate-container').length > 0) {
            // Check if Web Share API is supported
            if (navigator.share) {
                var shareButton = $('<button class="gc-share-button button" style="margin-left: 10px;">Share Certificate</button>');
                $('.certificate-footer .button').parent().append(shareButton);
                
                shareButton.on('click', function(e) {
                    e.preventDefault();
                    
                    var url = window.location.href;
                    var title = 'Gemstone Certificate';
                    
                    navigator.share({
                        title: title,
                        url: url
                    }).then(function() {
                        console.log('Certificate shared successfully');
                    }).catch(function(error) {
                        console.log('Error sharing certificate:', error);
                    });
                });
            }
        }
    }

    /**
     * Form validation
     */
    $('.gc-verification-form').on('submit', function(e) {
        var refInput = $(this).find('.gc-ref-input');
        var refValue = refInput.val().trim();
        
        if (refValue.length < 10) {
            e.preventDefault();
            alert('Please enter a valid reference number.');
            refInput.focus();
            return false;
        }
    });

    /**
     * Smooth scroll to certificate
     */
    if ($('.gemstone-certificate-container').length > 0) {
        $('html, body').animate({
            scrollTop: $('.gemstone-certificate-container').offset().top - 50
        }, 500);
    }

    /**
     * Add loading state to verification form
     */
    $('.gc-verification-form').on('submit', function() {
        var button = $(this).find('.gc-submit-button');
        button.prop('disabled', true);
        button.text('Verifying...');
    });

})(jQuery);