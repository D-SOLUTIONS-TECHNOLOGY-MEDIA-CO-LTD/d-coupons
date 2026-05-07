<?php
if (!defined('ABSPATH')) exit;

$admin = DCoupons_Admin::instance();
$page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;
$total = $admin->get_history_count();
$records = $admin->get_history_data($per_page, $offset);
$total_pages = ceil($total / $per_page);
?>
<div class="wrap">
    <h1><?php _e('Lịch Sử Tạo Coupon', 'd-coupons'); ?></h1>

    <?php if (empty($records)): ?>
        <div class="dcoupons-card">
            <p><?php _e('Chưa có lịch sử tạo coupon nào.', 'd-coupons'); ?></p>
        </div>
    <?php else: ?>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th><?php _e('Batch ID', 'd-coupons'); ?></th>
                    <th><?php _e('Số lượng', 'd-coupons'); ?></th>
                    <th><?php _e('Người tạo', 'd-coupons'); ?></th>
                    <th><?php _e('Ngày tạo', 'd-coupons'); ?></th>
                    <th><?php _e('Cấu hình', 'd-coupons'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <?php
                    $user = get_userdata($record->created_by);
                    $configs = json_decode($record->configs, true);
                    $config_summary = '';
                    if (is_array($configs)) {
                        $parts = array();
                        foreach ($configs as $c) {
                            $parts[] = ($c['prefix'] ?? '?') . ' x' . ($c['quantity'] ?? '?');
                        }
                        $config_summary = implode(', ', $parts);
                    }
                    ?>
                    <tr>
                        <td><code><?php echo esc_html($record->batch_id); ?></code></td>
                        <td><?php echo intval($record->coupon_count); ?></td>
                        <td><?php echo $user ? esc_html($user->display_name) : __('Không rõ', 'd-coupons'); ?></td>
                        <td><?php echo esc_html(wp_date('d/m/Y H:i', strtotime($record->created_at))); ?></td>
                        <td><small><?php echo esc_html($config_summary); ?></small></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
            <div class="tablenav bottom">
                <div class="tablenav-pages">
                    <?php
                    echo paginate_links(array(
                        'base'    => add_query_arg('paged', '%#%'),
                        'format'  => '',
                        'current' => $page,
                        'total'   => $total_pages,
                    ));
                    ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
