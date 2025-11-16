/**
 * Dynamic Translate Admin JavaScript
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        
        /**
         * API Bağlantı Testi
         */
        $('#test-api-connection').on('click', function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var $result = $('#api-test-result');
            var apiKey = $('#api_key').val();
            
            if (!apiKey) {
                $result.removeClass('success').addClass('error')
                       .text('Lütfen API anahtarınızı girin.');
                return;
            }
            
            $button.prop('disabled', true).text('Test ediliyor...');
            $result.removeClass('success error').text('');
            
            $.ajax({
                url: dynamicTranslate.ajax_url,
                type: 'POST',
                data: {
                    action: 'test_api_connection',
                    nonce: dynamicTranslate.nonce,
                    api_key: apiKey
                },
                success: function(response) {
                    if (response.success) {
                        $result.addClass('success').text('✓ ' + response.data);
                    } else {
                        $result.addClass('error').text('✗ ' + response.data);
                    }
                },
                error: function() {
                    $result.addClass('error').text('✗ Bağlantı hatası oluştu.');
                },
                complete: function() {
                    $button.prop('disabled', false).text('API Bağlantısını Test Et');
                }
            });
        });
        
        /**
         * API Key göster/gizle
         */
        $('#api_key').after('<button type="button" class="button" id="toggle-api-key" style="margin-left: 5px;">Göster</button>');
        
        $('#toggle-api-key').on('click', function(e) {
            e.preventDefault();
            var $input = $('#api_key');
            var $button = $(this);
            
            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $button.text('Gizle');
            } else {
                $input.attr('type', 'password');
                $button.text('Göster');
            }
        });
        
    });
    
})(jQuery);

