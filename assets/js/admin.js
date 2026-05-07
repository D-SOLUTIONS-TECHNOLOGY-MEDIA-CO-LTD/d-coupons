jQuery(document).ready(function($) {
    let configIndex = 1;
    
    // Add new config
    $('#add-config').click(function() {
        const newConfig = $('.coupon-config').first().clone();
        newConfig.attr('data-index', configIndex);
        newConfig.find('h3').html('🎫 Cấu hình Voucher #' + (configIndex + 1) + ' <button type="button" class="button remove-config" style="float: right;">❌ Xóa</button>');
        
        // Update input names
        newConfig.find('input, select').each(function() {
            const name = $(this).attr('name');
            if (name) {
                $(this).attr('name', name.replace(/\[0\]/, '[' + configIndex + ']'));
                if ($(this).attr('type') !== 'checkbox') {
                    $(this).val('');
                }
            }
        });
        
        // Set default values
        newConfig.find('input[name$="[prefix]"]').val('New_Voucher');
        newConfig.find('input[name$="[quantity]"]').val('100');
        newConfig.find('input[name$="[amount]"]').val('50000');
        
        $('#coupon-configs').append(newConfig);
        configIndex++;
        updatePreview();
    });
    
    // Remove config
    $(document).on('click', '.remove-config', function() {
        if ($('.coupon-config').length > 1) {
            if (confirm(dcoupons_ajax.messages.confirm_delete)) {
                $(this).closest('.coupon-config').remove();
            }
        } else {
            alert(dcoupons_ajax.messages.min_config_required);
        }
    });
    
    // Update preview
    $(document).on('input change', 'input[name$="[prefix]"], input[name$="[code_length]"], select[name$="[separator]"]', updatePreview);
    
    function updatePreview() {
        $('.coupon-config').each(function() {
            const prefix = $(this).find('input[name$="[prefix]"]').val() || 'PREFIX';
            const length = $(this).find('input[name$="[code_length]"]').val() || 6;
            const separator = $(this).find('select[name$="[separator]"]').val();
            const preview = prefix + separator + 'X'.repeat(parseInt(length));
            $(this).find('.format-preview').text(preview);
        });
    }
    
    // Check product existence
    $(document).on('blur', 'input[name="assign_product_id"], input[name="product_id"]', function() {
        const productId = $(this).val();
        const $input = $(this);
        
        if (productId) {
            $.post(dcoupons_ajax.ajax_url, {
                action: 'dcoupons_check_product',
                product_id: productId,
                nonce: dcoupons_ajax.nonce
            }, function(response) {
                $input.next('.product-info').remove();
                if (response.exists) {
                    $input.css('border-color', '#46b450');
                    $input.after('<span class="product-info" style="color: #46b450; font-size: 12px; display: block;">✅ ' + response.name + '</span>');
                } else {
                    $input.css('border-color', '#dc3232');
                    $input.after('<span class="product-info" style="color: #dc3232; font-size: 12px; display: block;">❌ ' + dcoupons_ajax.messages.product_not_exists + '</span>');
                }
            });
        }
    });
    
    updatePreview();
});