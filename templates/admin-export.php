<?php
if (!defined('ABSPATH')) exit;

$export_instance = DCoupons_Export::instance();
$batches = $export_instance->get_available_batches();
$download_url = admin_url('admin.php?page=d-coupons-export&dcoupons_export_csv=1');
?>
<div class="wrap">
    <h1><?php _e('Export Mã Coupon', 'd-coupons'); ?></h1>

    <div class="dcoupons-card">
        <h2><?php _e('Bộ lọc', 'd-coupons'); ?></h2>
        <table class="form-table" id="dcoupons-export-filters">
            <tr>
                <th>
                    <select id="export-date-type" style="width:100%; font-weight:600;">
                        <option value="usage"><?php _e('Ngày sử dụng coupon:', 'd-coupons'); ?></option>
                        <option value="created"><?php _e('Ngày tạo coupon:', 'd-coupons'); ?></option>
                    </select>
                </th>
                <td>
                    <input type="text" id="export-date-from" class="dcoupons-datepicker" placeholder="<?php esc_attr_e('Từ ngày', 'd-coupons'); ?>" autocomplete="off" />
                    <span>&mdash;</span>
                    <input type="text" id="export-date-to" class="dcoupons-datepicker" placeholder="<?php esc_attr_e('Đến ngày', 'd-coupons'); ?>" autocomplete="off" />
                </td>
            </tr>
            <tr>
                <th><label for="export-batch"><?php _e('Batch:', 'd-coupons'); ?></label></th>
                <td>
                    <select id="export-batch">
                        <option value=""><?php _e('-- Tất cả batch --', 'd-coupons'); ?></option>
                        <?php foreach ($batches as $batch): ?>
                            <option value="<?php echo esc_attr($batch); ?>"><?php echo esc_html($batch); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="export-prefix"><?php _e('Prefix:', 'd-coupons'); ?></label></th>
                <td>
                    <input type="text" id="export-prefix" class="regular-text" placeholder="<?php esc_attr_e('VD: Momo_100', 'd-coupons'); ?>" />
                </td>
            </tr>
            <tr>
                <th><label for="export-status"><?php _e('Trạng thái:', 'd-coupons'); ?></label></th>
                <td>
                    <select id="export-status">
                        <option value="all"><?php _e('Tất cả', 'd-coupons'); ?></option>
                        <option value="active"><?php _e('Có thể sử dụng', 'd-coupons'); ?></option>
                        <option value="used"><?php _e('Đã sử dụng', 'd-coupons'); ?></option>
                        <option value="expired"><?php _e('Đã hết hạn', 'd-coupons'); ?></option>
                        <option value="exhausted"><?php _e('Đã hết lượt', 'd-coupons'); ?></option>
                    </select>
                </td>
            </tr>
        </table>

        <p class="dcoupons-export-actions">
            <button type="button" id="dcoupons-preview-btn" class="button button-secondary">
                <?php _e('Xem trước', 'd-coupons'); ?>
            </button>
            <button type="button" id="dcoupons-export-btn" class="button button-primary button-large" disabled>
                <?php _e('Export CSV', 'd-coupons'); ?>
            </button>
            <span id="dcoupons-export-count" class="dcoupons-export-count"></span>
        </p>
    </div>

    <div id="dcoupons-preview-result" class="dcoupons-card" style="display:none;">
        <h2><?php _e('Xem trước', 'd-coupons'); ?> <small id="dcoupons-preview-total"></small></h2>
        <table class="widefat striped" id="dcoupons-preview-table">
            <thead>
                <tr>
                    <th><?php _e('Mã Coupon', 'd-coupons'); ?></th>
                    <th><?php _e('Giá trị', 'd-coupons'); ?></th>
                    <th><?php _e('Loại', 'd-coupons'); ?></th>
                    <th><?php _e('Trạng thái', 'd-coupons'); ?></th>
                    <th><?php _e('Mã đơn hàng', 'd-coupons'); ?></th>
                    <th><?php _e('TT đơn hàng', 'd-coupons'); ?></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <input type="hidden" id="dcoupons-export-nonce" value="<?php echo wp_create_nonce('dcoupons_export_csv'); ?>" />
    <input type="hidden" id="dcoupons-export-base-url" value="<?php echo esc_url($download_url); ?>" />
</div>
