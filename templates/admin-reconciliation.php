<?php
if (!defined('ABSPATH')) exit;
$download_url = admin_url('admin.php?page=d-coupons-reconciliation&dcoupons_reconciliation_csv=1');
?>
<div class="wrap">
    <h1><?php _e('Đối Chiếu Đơn Hàng — Coupon', 'd-coupons'); ?></h1>
    <p class="description"><?php _e('Xuất chi tiết từng lần sử dụng coupon trong đơn hàng để đối chiếu.', 'd-coupons'); ?></p>

    <div class="dcoupons-card">
        <h2><?php _e('Bộ lọc', 'd-coupons'); ?></h2>
        <table class="form-table" id="dcoupons-recon-filters">
            <tr>
                <th>
                    <select id="recon-date-type" style="width:100%; font-weight:600;">
                        <option value="order"><?php _e('Ngày đặt hàng:', 'd-coupons'); ?></option>
                        <option value="created"><?php _e('Ngày tạo coupon:', 'd-coupons'); ?></option>
                    </select>
                </th>
                <td>
                    <input type="text" id="recon-date-from" class="dcoupons-datepicker" placeholder="<?php esc_attr_e('Từ ngày', 'd-coupons'); ?>" autocomplete="off" />
                    <span>&mdash;</span>
                    <input type="text" id="recon-date-to" class="dcoupons-datepicker" placeholder="<?php esc_attr_e('Đến ngày', 'd-coupons'); ?>" autocomplete="off" />
                </td>
            </tr>
            <tr>
                <th><label for="recon-prefix"><?php _e('Tìm theo mã:', 'd-coupons'); ?></label></th>
                <td>
                    <input type="text" id="recon-prefix" class="regular-text" placeholder="<?php esc_attr_e('VD: Momo_100, md711...', 'd-coupons'); ?>" />
                </td>
            </tr>
            <tr>
                <th><label for="recon-status"><?php _e('Trạng thái coupon:', 'd-coupons'); ?></label></th>
                <td>
                    <select id="recon-status">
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
            <button type="button" id="dcoupons-recon-preview-btn" class="button button-secondary">
                <?php _e('Xem trước', 'd-coupons'); ?>
            </button>
            <button type="button" id="dcoupons-recon-export-btn" class="button button-primary button-large" disabled>
                <?php _e('Export CSV', 'd-coupons'); ?>
            </button>
            <span id="dcoupons-recon-count" class="dcoupons-export-count"></span>
        </p>
    </div>

    <div id="dcoupons-recon-preview-result" class="dcoupons-card" style="display:none;">
        <h2><?php _e('Xem trước', 'd-coupons'); ?> <small id="dcoupons-recon-preview-total"></small></h2>
        <table class="widefat striped" id="dcoupons-recon-preview-table">
            <thead>
                <tr>
                    <th><?php _e('Mã Coupon', 'd-coupons'); ?></th>
                    <th><?php _e('Mã đơn', 'd-coupons'); ?></th>
                    <th><?php _e('Ngày đặt', 'd-coupons'); ?></th>
                    <th><?php _e('Tổng đơn', 'd-coupons'); ?></th>
                    <th><?php _e('Tiền giảm', 'd-coupons'); ?></th>
                    <th><?php _e('Khách hàng', 'd-coupons'); ?></th>
                    <th><?php _e('TT đơn', 'd-coupons'); ?></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <input type="hidden" id="dcoupons-recon-nonce" value="<?php echo wp_create_nonce('dcoupons_reconciliation_csv'); ?>" />
    <input type="hidden" id="dcoupons-recon-base-url" value="<?php echo esc_url($download_url); ?>" />
</div>
