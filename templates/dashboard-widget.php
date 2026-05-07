<?php
if (!defined('ABSPATH')) exit;
?>
<div class="dcoupons-widget">
    <table class="widefat">
        <tbody>
            <tr>
                <td><?php _e('Tổng số coupon', 'd-coupons'); ?></td>
                <td><strong><?php echo intval($total_dcoupons); ?></strong></td>
            </tr>
            <tr>
                <td><?php _e('Đã sử dụng', 'd-coupons'); ?></td>
                <td><strong><?php echo intval($used_coupons); ?></strong></td>
            </tr>
            <tr>
                <td><?php _e('Tỷ lệ sử dụng', 'd-coupons'); ?></td>
                <td><strong><?php echo esc_html($usage_rate); ?>%</strong></td>
            </tr>
        </tbody>
    </table>

    <?php if (!empty($batches)): ?>
        <h4><?php _e('Batch gần đây', 'd-coupons'); ?></h4>
        <ul>
            <?php foreach (array_slice($batches, 0, 5, true) as $batch_id => $count): ?>
                <li><code><?php echo esc_html($batch_id); ?></code> &mdash; <?php echo intval($count); ?> coupon</li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p>
        <a href="<?php echo admin_url('admin.php?page=d-coupons-main'); ?>" class="button button-small">
            <?php _e('Tạo Voucher', 'd-coupons'); ?>
        </a>
        <a href="<?php echo admin_url('admin.php?page=d-coupons-export'); ?>" class="button button-small">
            <?php _e('Export', 'd-coupons'); ?>
        </a>
    </p>
</div>
