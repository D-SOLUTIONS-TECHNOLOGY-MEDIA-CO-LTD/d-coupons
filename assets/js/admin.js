jQuery(document).ready(function($) {
    let configIndex = 1;

    $('#add-config').click(function() {
        const newConfig = $('.coupon-config').first().clone();
        newConfig.attr('data-index', configIndex);
        newConfig.find('h3').html('Cấu hình Voucher #' + (configIndex + 1) + ' <button type="button" class="button remove-config" style="float: right;">Xóa</button>');

        newConfig.find('input, select').each(function() {
            const name = $(this).attr('name');
            if (name) {
                $(this).attr('name', name.replace(/\[0\]/, '[' + configIndex + ']'));
                if ($(this).attr('type') !== 'checkbox') {
                    $(this).val('');
                }
            }
        });

        newConfig.find('input[name$="[prefix]"]').val('New_Voucher');
        newConfig.find('input[name$="[quantity]"]').val('100');
        newConfig.find('input[name$="[amount]"]').val('50000');

        $('#coupon-configs').append(newConfig);
        configIndex++;
        updatePreview();
    });

    $(document).on('click', '.remove-config', function() {
        if ($('.coupon-config').length > 1) {
            if (confirm(dcoupons_ajax.messages.confirm_delete)) {
                $(this).closest('.coupon-config').remove();
            }
        } else {
            alert(dcoupons_ajax.messages.min_config_required);
        }
    });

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
                    $input.after('<span class="product-info" style="color: #46b450; font-size: 12px; display: block;">' + response.name + '</span>');
                } else {
                    $input.css('border-color', '#dc3232');
                    $input.after('<span class="product-info" style="color: #dc3232; font-size: 12px; display: block;">' + dcoupons_ajax.messages.product_not_exists + '</span>');
                }
            });
        }
    });

    updatePreview();

    // === Export Page — only runs when export elements exist ===
    if ($('#dcoupons-export-filters').length) {
        if ($.fn.datepicker) {
            $('.dcoupons-datepicker').datepicker({
                dateFormat: 'yy-mm-dd',
                changeMonth: true,
                changeYear: true,
                maxDate: 0
            });
        }

        function getExportFilters() {
            return {
                date_from: $('#export-date-from').val(),
                date_to: $('#export-date-to').val(),
                batch_id: $('#export-batch').val(),
                prefix: $('#export-prefix').val(),
                status: $('#export-status').val()
            };
        }

        $('#dcoupons-preview-btn').click(function() {
            var $btn = $(this);
            $btn.prop('disabled', true).text('Đang tải...');

            $.post(dcoupons_ajax.ajax_url, $.extend({
                action: 'dcoupons_export_preview',
                nonce: dcoupons_ajax.nonce
            }, getExportFilters()), function(response) {
                $btn.prop('disabled', false).text('Xem trước');

                if (!response.success) {
                    alert(response.data || 'Lỗi');
                    return;
                }

                var data = response.data;
                $('#dcoupons-preview-total').text('(' + data.count + ' coupon)');
                $('#dcoupons-export-count').text(data.count + ' coupon tìm thấy');

                var $tbody = $('#dcoupons-preview-table tbody').empty();
                if (data.sample.length === 0) {
                    $tbody.append('<tr><td colspan="4">Không tìm thấy coupon nào.</td></tr>');
                    $('#dcoupons-export-btn').prop('disabled', true);
                } else {
                    $.each(data.sample, function(i, row) {
                        var $row = $('<tr>');
                        $row.append($('<td>').append($('<code>').text(row.code)));
                        $row.append($('<td>').text(row.amount));
                        $row.append($('<td>').text(row.type));
                        $row.append($('<td>').text(row.status));
                        $tbody.append($row);
                    });
                    if (data.count > 5) {
                        $tbody.append('<tr><td colspan="4"><em>... và ' + (data.count - 5) + ' coupon khác</em></td></tr>');
                    }
                    $('#dcoupons-export-btn').prop('disabled', false);
                }
                $('#dcoupons-preview-result').show();
            }).fail(function() {
                $btn.prop('disabled', false).text('Xem trước');
                alert('Lỗi kết nối. Vui lòng thử lại.');
            });
        });

        $('#dcoupons-export-btn').click(function() {
            var filters = getExportFilters();
            var baseUrl = $('#dcoupons-export-base-url').val();
            var nonce = $('#dcoupons-export-nonce').val();
            var params = $.param($.extend(filters, { _wpnonce: nonce }));
            window.location.href = baseUrl + '&' + params;
        });
    }
});
