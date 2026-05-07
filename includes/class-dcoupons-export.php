<?php
if (!defined('ABSPATH')) {
    exit;
}

class DCoupons_Export {

    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_ajax_dcoupons_export_preview', array($this, 'ajax_preview'));
        add_action('admin_init', array($this, 'handle_csv_download'));
    }

    public function get_available_batches() {
        global $wpdb;
        return $wpdb->get_col(
            "SELECT DISTINCT meta_value FROM {$wpdb->postmeta}
             WHERE meta_key = '_dcoupons_batch'
             ORDER BY meta_value DESC"
        );
    }

    public function get_filtered_coupons($filters = array(), $limit = -1) {
        $args = array(
            'post_type'      => 'shop_coupon',
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'fields'         => 'ids',
        );

        $has_date   = !empty($filters['date_from']) || !empty($filters['date_to']);
        $date_type  = isset($filters['date_type']) ? $filters['date_type'] : 'usage';
        $date_from  = (!empty($filters['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from']))
            ? $filters['date_from'] : '';
        $date_to    = (!empty($filters['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to']))
            ? $filters['date_to'] : '';

        if ($has_date && $date_type === 'usage' && ($date_from || $date_to)) {
            $used_ids = $this->get_coupon_ids_used_in_period(
                $date_from ? $date_from . ' 00:00:00' : '1970-01-01 00:00:00',
                $date_to ? $date_to . ' 23:59:59' : current_time('mysql')
            );
            if (empty($used_ids)) {
                return array();
            }
            $args['post__in'] = $used_ids;
        }

        if ($has_date && $date_type === 'created') {
            if ($date_from) {
                $args['date_query']['after'] = $date_from . ' 00:00:00';
                $args['date_query']['inclusive'] = true;
            }
            if ($date_to) {
                $args['date_query']['before'] = $date_to . ' 23:59:59';
                $args['date_query']['inclusive'] = true;
            }
        }

        if (!empty($filters['batch_id'])) {
            $args['meta_query'] = array(
                array(
                    'key'     => '_dcoupons_batch',
                    'value'   => sanitize_text_field($filters['batch_id']),
                    'compare' => '=',
                ),
            );
        }

        if (!empty($filters['prefix'])) {
            $args['s'] = sanitize_text_field($filters['prefix']);
        }

        $coupon_ids = get_posts($args);

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $coupon_ids = array_filter($coupon_ids, function ($id) use ($filters) {
                $coupon = new WC_Coupon($id);
                return $this->get_coupon_status_key($coupon) === $filters['status'];
            });
            $coupon_ids = array_values($coupon_ids);
        }

        return $coupon_ids;
    }

    private function get_coupon_ids_used_in_period($date_from, $date_to) {
        global $wpdb;
        $items_table = $wpdb->prefix . 'woocommerce_order_items';
        $hpos_table  = $wpdb->prefix . 'wc_orders';

        $hpos_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $hpos_table));

        if ($hpos_exists) {
            $codes = $wpdb->get_col($wpdb->prepare(
                "SELECT DISTINCT oi.order_item_name
                 FROM {$items_table} oi
                 INNER JOIN {$hpos_table} o ON o.id = oi.order_id
                 WHERE oi.order_item_type = 'coupon'
                 AND o.date_created_gmt >= %s
                 AND o.date_created_gmt <= %s",
                $date_from, $date_to
            ));
        } else {
            $codes = $wpdb->get_col($wpdb->prepare(
                "SELECT DISTINCT oi.order_item_name
                 FROM {$items_table} oi
                 INNER JOIN {$wpdb->posts} p ON p.ID = oi.order_id
                 WHERE oi.order_item_type = 'coupon'
                 AND p.post_type = 'shop_order'
                 AND p.post_date >= %s
                 AND p.post_date <= %s",
                $date_from, $date_to
            ));
        }

        if (empty($codes)) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($codes), '%s'));
        return $wpdb->get_col($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts}
             WHERE post_type = 'shop_coupon'
             AND post_title IN ({$placeholders})",
            ...$codes
        ));
    }

    private function get_coupon_order_info($coupon) {
        $result = array('order_ids' => '-', 'order_statuses' => '-');
        if ($coupon->get_usage_count() < 1) {
            return $result;
        }
        $orders = wc_get_orders(array(
            'coupon'  => $coupon->get_code(),
            'limit'   => 10,
            'return'  => 'ids',
            'orderby' => 'date',
            'order'   => 'DESC',
        ));
        if (!empty($orders)) {
            $ids = array();
            $statuses = array();
            foreach ($orders as $order_id) {
                $order = wc_get_order($order_id);
                if ($order) {
                    $ids[] = '#' . $order_id;
                    $statuses[] = wc_get_order_status_name($order->get_status());
                }
            }
            $result['order_ids'] = implode(', ', $ids);
            $result['order_statuses'] = implode(', ', $statuses);
        }
        return $result;
    }

    private function get_coupon_status_key($coupon) {
        $expiry = $coupon->get_date_expires();
        if ($expiry && $expiry->getTimestamp() < time()) {
            return 'expired';
        }
        $limit = $coupon->get_usage_limit();
        $used  = $coupon->get_usage_count();
        if ($limit > 0 && $used >= $limit) {
            return 'exhausted';
        }
        if ($used > 0) {
            return 'used';
        }
        return 'active';
    }

    public function ajax_preview() {
        try {
            $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
            if (!wp_verify_nonce($nonce, 'dcoupons_ajax')) {
                wp_send_json_error('Phiên làm việc hết hạn. Vui lòng tải lại trang.');
                return;
            }

            if (!current_user_can('manage_woocommerce')) {
                wp_send_json_error('Bạn không có quyền thực hiện thao tác này.');
                return;
            }

            $filters    = $this->sanitize_filters($_POST);
            $coupon_ids = $this->get_filtered_coupons($filters, 5000);
            $total      = count($coupon_ids);

            $sample = array();
            foreach (array_slice($coupon_ids, 0, 5) as $id) {
                $c = new WC_Coupon($id);
                $order_info = $this->get_coupon_order_info($c);
                $sample[] = array(
                    'code'           => $c->get_code(),
                    'amount'         => $c->get_amount(),
                    'type'           => $c->get_discount_type(),
                    'status'         => function_exists('dcoupons_get_coupon_status_text')
                        ? dcoupons_get_coupon_status_text($c) : '-',
                    'order_ids'      => $order_info['order_ids'],
                    'order_statuses' => $order_info['order_statuses'],
                );
            }

            wp_send_json_success(array('count' => $total, 'sample' => $sample));
        } catch (\Throwable $e) {
            wp_send_json_error('PHP Error: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
        }
    }

    public function handle_csv_download() {
        if (!isset($_GET['dcoupons_export_csv'])) {
            return;
        }
        if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'dcoupons_export_csv')) {
            wp_die(__('Phiên làm việc hết hạn. Vui lòng tải lại trang.', 'd-coupons'));
        }
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Bạn không có quyền thực hiện thao tác này.', 'd-coupons'));
        }

        $filters    = $this->sanitize_filters($_GET);
        $coupon_ids = $this->get_filtered_coupons($filters);

        $filename = 'dcoupons_export_' . wp_date('Y-m-d_H-i-s') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($output, array(
            __('Mã Coupon', 'd-coupons'),
            __('Loại giảm giá', 'd-coupons'),
            __('Giá trị', 'd-coupons'),
            __('Hết hạn', 'd-coupons'),
            __('Đã sử dụng', 'd-coupons'),
            __('Giới hạn', 'd-coupons'),
            __('Trạng thái', 'd-coupons'),
            __('Mã đơn hàng', 'd-coupons'),
            __('Trạng thái đơn', 'd-coupons'),
            __('Batch', 'd-coupons'),
            __('Ngày tạo', 'd-coupons'),
        ));

        $discount_types = dcoupons_get_discount_type_options();

        foreach ($coupon_ids as $id) {
            $coupon      = new WC_Coupon($id);
            $expiry      = $coupon->get_date_expires();
            $expiry_text = $expiry ? $expiry->date('d/m/Y') : __('Không giới hạn', 'd-coupons');
            $created     = $coupon->get_meta('_dcoupons_created') ?: get_the_date('Y-m-d H:i:s', $id);
            $batch       = $coupon->get_meta('_dcoupons_batch');
            $order_info  = $this->get_coupon_order_info($coupon);

            fputcsv($output, array(
                $coupon->get_code(),
                $discount_types[$coupon->get_discount_type()] ?? $coupon->get_discount_type(),
                $coupon->get_discount_type() === 'percent'
                    ? $coupon->get_amount() . '%'
                    : dcoupons_format_currency($coupon->get_amount()),
                $expiry_text,
                $coupon->get_usage_count(),
                $coupon->get_usage_limit() ?: __('Không giới hạn', 'd-coupons'),
                dcoupons_get_coupon_status_text($coupon),
                $order_info['order_ids'],
                $order_info['order_statuses'],
                $batch ?: '-',
                $created ? wp_date('d/m/Y H:i', strtotime($created)) : '-',
            ));
        }

        fclose($output);
        exit;
    }

    private function sanitize_filters($data) {
        $date_type = !empty($data['date_type']) ? sanitize_text_field($data['date_type']) : 'usage';
        return array(
            'date_type' => in_array($date_type, array('usage', 'created')) ? $date_type : 'usage',
            'date_from' => !empty($data['date_from']) ? sanitize_text_field($data['date_from']) : '',
            'date_to'   => !empty($data['date_to']) ? sanitize_text_field($data['date_to']) : '',
            'batch_id'  => !empty($data['batch_id']) ? sanitize_text_field($data['batch_id']) : '',
            'prefix'    => !empty($data['prefix']) ? sanitize_text_field($data['prefix']) : '',
            'status'    => !empty($data['status']) ? sanitize_text_field($data['status']) : 'all',
        );
    }
}
