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

        $('#dcoupons-preview-btn').click(function() {
            var $btn = $(this);
            $btn.prop('disabled', true).text('Đang tải...');

            var postData = {
                action: 'dcoupons_export_preview',
                nonce: dcoupons_ajax.nonce,
                date_type: $('#export-date-type').val(),
                date_from: $('#export-date-from').val(),
                date_to: $('#export-date-to').val(),
                prefix: $('#export-prefix').val(),
                status: $('#export-status').val()
            };

            $.post(dcoupons_ajax.ajax_url, postData, function(response) {
                $btn.prop('disabled', false).text('Xem trước');

                if (!response || !response.success) {
                    alert((response && response.data) ? response.data : 'Lỗi không xác định');
                    return;
                }

                var data = response.data;
                $('#dcoupons-preview-total').text('(' + data.count + ' coupon)');
                $('#dcoupons-export-count').text(data.count + ' coupon tìm thấy');

                var $tbody = $('#dcoupons-preview-table tbody').empty();
                if (data.sample.length === 0) {
                    $tbody.append('<tr><td colspan="6">Không tìm thấy coupon nào.</td></tr>');
                    $('#dcoupons-export-btn').prop('disabled', true);
                } else {
                    $.each(data.sample, function(i, row) {
                        var $row = $('<tr>');
                        $row.append($('<td>').append($('<code>').text(row.code)));
                        $row.append($('<td>').text(row.amount));
                        $row.append($('<td>').text(row.type));
                        $row.append($('<td>').text(row.status));
                        $row.append($('<td>').text(row.order_ids));
                        $row.append($('<td>').text(row.order_statuses));
                        $tbody.append($row);
                    });
                    if (data.count > 5) {
                        $tbody.append('<tr><td colspan="6"><em>... và ' + (data.count - 5) + ' coupon khác</em></td></tr>');
                    }
                    $('#dcoupons-export-btn').prop('disabled', false);
                }
                $('#dcoupons-preview-result').show();
            }).fail(function(xhr) {
                $btn.prop('disabled', false).text('Xem trước');
                var msg = 'Lỗi kết nối (HTTP ' + xhr.status + '). ';
                try {
                    var json = JSON.parse(xhr.responseText);
                    if (json && json.data) msg += json.data;
                } catch(e) {
                    if (xhr.responseText) msg += xhr.responseText.substring(0, 200);
                }
                alert(msg);
            });
        });

        $('#dcoupons-export-btn').click(function() {
            var baseUrl = $('#dcoupons-export-base-url').val();
            var nonce = $('#dcoupons-export-nonce').val();
            var params = $.param({
                date_type: $('#export-date-type').val(),
                date_from: $('#export-date-from').val(),
                date_to: $('#export-date-to').val(),
                prefix: $('#export-prefix').val(),
                status: $('#export-status').val(),
                _wpnonce: nonce
            });
            window.location.href = baseUrl + '&' + params;
        });
    }

    // === Reconciliation Page ===
    if ($('#dcoupons-recon-filters').length) {
        if ($.fn.datepicker) {
            $('#dcoupons-recon-filters .dcoupons-datepicker').datepicker({
                dateFormat: 'yy-mm-dd',
                changeMonth: true,
                changeYear: true,
                maxDate: 0
            });
        }

        $('#dcoupons-recon-preview-btn').click(function() {
            var $btn = $(this).prop('disabled', true).text('Đang tải...');

            $.post(dcoupons_ajax.ajax_url, {
                action: 'dcoupons_reconciliation_preview',
                nonce: dcoupons_ajax.nonce,
                date_type: $('#recon-date-type').val(),
                date_from: $('#recon-date-from').val(),
                date_to: $('#recon-date-to').val(),
                prefix: $('#recon-prefix').val(),
                status: $('#recon-status').val()
            }, function(response) {
                $btn.prop('disabled', false).text('Xem trước');
                if (!response || !response.success) {
                    alert((response && response.data) ? response.data : 'Lỗi không xác định');
                    return;
                }

                var data = response.data;
                $('#dcoupons-recon-preview-total').text('(' + data.count + ' bản ghi)');
                $('#dcoupons-recon-count').text(data.count + ' bản ghi tìm thấy');

                var $tbody = $('#dcoupons-recon-preview-table tbody').empty();
                if (data.sample.length === 0) {
                    $tbody.append('<tr><td colspan="7">Không tìm thấy bản ghi nào.</td></tr>');
                    $('#dcoupons-recon-export-btn').prop('disabled', true);
                } else {
                    $.each(data.sample, function(i, row) {
                        var $row = $('<tr>');
                        $row.append($('<td>').append($('<code>').text(row.coupon_code)));
                        $row.append($('<td>').text('#' + row.order_id));
                        $row.append($('<td>').text(row.order_date));
                        $row.append($('<td>').text(row.order_total));
                        $row.append($('<td>').text(row.discount_amount));
                        $row.append($('<td>').text(row.customer_name));
                        $row.append($('<td>').text(row.order_status));
                        $tbody.append($row);
                    });
                    if (data.count > 5) {
                        $tbody.append('<tr><td colspan="7"><em>... và ' + (data.count - 5) + ' bản ghi khác</em></td></tr>');
                    }
                    $('#dcoupons-recon-export-btn').prop('disabled', false);
                }
                $('#dcoupons-recon-preview-result').show();
            }).fail(function(xhr) {
                $btn.prop('disabled', false).text('Xem trước');
                alert('Lỗi kết nối (HTTP ' + xhr.status + ')');
            });
        });

        $('#dcoupons-recon-export-btn').click(function() {
            var params = $.param({
                date_type: $('#recon-date-type').val(),
                date_from: $('#recon-date-from').val(),
                date_to: $('#recon-date-to').val(),
                prefix: $('#recon-prefix').val(),
                status: $('#recon-status').val(),
                _wpnonce: $('#dcoupons-recon-nonce').val()
            });
            window.location.href = $('#dcoupons-recon-base-url').val() + '&' + params;
        });
    }
});
