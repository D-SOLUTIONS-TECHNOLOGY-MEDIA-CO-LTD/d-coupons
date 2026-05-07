<?php
if (!defined('ABSPATH')) exit;

$export_instance = DCoupons_Export::instance();
$batches = $export_instance->get_available_batches();
$download_url = admin_url('admin.php?page=d-coupons-export&dcoupons_export_csv=1');
?>
<div class="wrap">
    <h1><?php _e('Export Ma Coupon', 'd-coupons'); ?></h1>

    <div class="dcoupons-card">
        <h2><?php _e('Bo loc', 'd-coupons'); ?></h2>
        <table class="form-table" id="dcoupons-export-filters">
            <tr>
                <th><label><?php _e('Khoang ngay tao:', 'd-coupons'); ?></label></th>
                <td>
                    <input type="text" id="export-date-from" class="dcoupons-datepicker" placeholder="<?php esc_attr_e('Tu ngay', 'd-coupons'); ?>" autocomplete="off" />
                    <span>&mdash;</span>
                    <input type="text" id="export-date-to" class="dcoupons-datepicker" placeholder="<?php esc_attr_e('Den ngay', 'd-coupons'); ?>" autocomplete="off" />
                </td>
            </tr>
            <tr>
                <th><label for="export-batch"><?php _e('Batch:', 'd-coupons'); ?></label></th>
                <td>
                    <select id="export-batch">
                        <option value=""><?php _e('-- Tat ca batch --', 'd-coupons'); ?></option>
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
                <th><label for="export-status"><?php _e('Trang thai:', 'd-coupons'); ?></label></th>
                <td>
                    <select id="export-status">
                        <option value="all"><?php _e('Tat ca', 'd-coupons'); ?></option>
                        <option value="active"><?php _e('Co the su dung', 'd-coupons'); ?></option>
                        <option value="used"><?php _e('Da su dung', 'd-coupons'); ?></option>
                        <option value="expired"><?php _e('Da het han', 'd-coupons'); ?></option>
                        <option value="exhausted"><?php _e('Da het luot', 'd-coupons'); ?></option>
                    </select>
                </td>
            </tr>
        </table>

        <p class="dcoupons-export-actions">
            <button type="button" id="dcoupons-preview-btn" class="button button-secondary">
                <?php _e('Xem truoc', 'd-coupons'); ?>
            </button>
            <button type="button" id="dcoupons-export-btn" class="button button-primary button-large" disabled>
                <?php _e('Export CSV', 'd-coupons'); ?>
            </button>
            <span id="dcoupons-export-count" class="dcoupons-export-count"></span>
        </p>
    </div>

    <div id="dcoupons-preview-result" class="dcoupons-card" style="display:none;">
        <h2><?php _e('Xem truoc', 'd-coupons'); ?> <small id="dcoupons-preview-total"></small></h2>
        <table class="widefat striped" id="dcoupons-preview-table">
            <thead>
                <tr>
                    <th><?php _e('Ma Coupon', 'd-coupons'); ?></th>
                    <th><?php _e('Gia tri', 'd-coupons'); ?></th>
                    <th><?php _e('Loai', 'd-coupons'); ?></th>
                    <th><?php _e('Trang thai', 'd-coupons'); ?></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <input type="hidden" id="dcoupons-export-nonce" value="<?php echo wp_create_nonce('dcoupons_export_csv'); ?>" />
    <input type="hidden" id="dcoupons-export-base-url" value="<?php echo esc_url($download_url); ?>" />
</div>
