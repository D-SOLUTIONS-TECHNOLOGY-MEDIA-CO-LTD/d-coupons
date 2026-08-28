<?php
if (!defined('ABSPATH')) exit;

class DCoupons_Reconciliation {

    private static $instance = null;
    private $coupon_cache = [];

    public static function instance() {
        if (null === self::$instance) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_ajax_dcoupons_reconciliation_preview', array($this, 'ajax_preview'));
        add_action('admin_init', array($this, 'handle_csv_download'));
    }

    private function is_hpos() {
        global $wpdb;
        static $result = null;
        if ($result === null) {
            $result = (bool) $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->prefix . 'wc_orders'));
        }
        return $result;
    }

    private function query_usage($filters, $limit = 10000) {
        global $wpdb;
        $items = $wpdb->prefix . 'woocommerce_order_items';
        $where = ["oi.order_item_type = 'coupon'"];
        $joins = [];
        $params = [];

        if ($this->is_hpos()) {
            $joins[] = "INNER JOIN {$wpdb->prefix}wc_orders o ON o.id = oi.order_id";
            $date_col = 'o.date_created_gmt';
            $order_by = 'o.date_created_gmt DESC';
        } else {
            $joins[] = "INNER JOIN {$wpdb->posts} p ON p.ID = oi.order_id AND p.post_type = 'shop_order'";
            $date_col = 'p.post_date';
            $order_by = 'p.post_date DESC';
        }

        if (($filters['date_type'] ?? 'order') === 'created') {
            $joins[] = "INNER JOIN {$wpdb->posts} cp ON cp.post_title = oi.order_item_name AND cp.post_type = 'shop_coupon'";
            $date_col = 'cp.post_date';
        }

        if (!empty($filters['date_from'])) {
            $where[] = "$date_col >= %s";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = "$date_col <= %s";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }
        if (!empty($filters['prefix'])) {
            $where[] = 'oi.order_item_name LIKE %s';
            $params[] = $wpdb->esc_like($filters['prefix']) . '%';
        }

        $limit_sql = $limit > 0 ? $wpdb->prepare(' LIMIT %d', $limit) : '';
        $sql = "SELECT oi.order_item_id, oi.order_item_name, oi.order_id
                FROM {$items} oi " . implode(' ', $joins) . "
                WHERE " . implode(' AND ', $where) . "
                ORDER BY {$order_by}{$limit_sql}";

        $rows = !empty($params)
            ? $wpdb->get_results($wpdb->prepare($sql, ...$params))
            : $wpdb->get_results($sql);

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $rows = array_values(array_filter($rows, function ($row) use ($filters) {
                $coupon = $this->get_coupon_by_code($row->order_item_name);
                return $coupon && dcoupons_get_coupon_status_key($coupon) === $filters['status'];
            }));
        }

        return $rows;
    }

    private function get_coupon_by_code($code) {
        if (!isset($this->coupon_cache[$code])) {
            $id = wc_get_coupon_id_by_code($code);
            $this->coupon_cache[$code] = $id ? new WC_Coupon($id) : null;
        }
        return $this->coupon_cache[$code];
    }

    private function build_row($raw) {
        $order = wc_get_order($raw->order_id);
        if (!$order) return null;

        $coupon = $this->get_coupon_by_code($raw->order_item_name);
        $discount = wc_get_order_item_meta($raw->order_item_id, 'discount_amount', true);
        $types = dcoupons_get_discount_type_options();

        return [
            'coupon_code'     => $raw->order_item_name,
            'discount_type'   => $coupon ? ($types[$coupon->get_discount_type()] ?? $coupon->get_discount_type()) : '-',
            'coupon_amount'   => $coupon ? ($coupon->get_discount_type() === 'percent'
                ? $coupon->get_amount() . '%' : dcoupons_format_currency($coupon->get_amount())) : '-',
            'order_id'        => $raw->order_id,
            'order_date'      => $order->get_date_created() ? $order->get_date_created()->date('d/m/Y H:i') : '-',
            'order_total'     => dcoupons_format_currency($order->get_total()),
            'discount_amount' => dcoupons_format_currency($discount ?: 0),
            'customer_name'   => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
            'customer_email'  => $order->get_billing_email(),
            'order_status'    => wc_get_order_status_name($order->get_status()),
            'batch'           => $coupon ? ($coupon->get_meta('_dcoupons_batch') ?: '-') : '-',
            'coupon_status'   => $coupon ? dcoupons_get_coupon_status_text($coupon) : '-',
        ];
    }

    public function ajax_preview() {
        try {
            if (!wp_verify_nonce($_POST['nonce'] ?? '', 'dcoupons_ajax')) {
                wp_send_json_error(__('Phiên làm việc hết hạn. Vui lòng tải lại trang.', 'd-coupons'));
                return;
            }
            if (!current_user_can('manage_woocommerce')) {
                wp_send_json_error(__('Bạn không có quyền thực hiện thao tác này.', 'd-coupons'));
                return;
            }

            $filters = $this->sanitize_filters($_POST);
            $rows = $this->query_usage($filters);
            $total = count($rows);

            $sample = [];
            foreach (array_slice($rows, 0, 5) as $raw) {
                $data = $this->build_row($raw);
                if ($data) $sample[] = $data;
            }

            wp_send_json_success(['count' => $total, 'sample' => $sample]);
        } catch (\Throwable $e) {
            dcoupons_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), 'error');
            wp_send_json_error(__('Đã xảy ra lỗi. Vui lòng thử lại.', 'd-coupons'));
        }
    }

    public function handle_csv_download() {
        if (!isset($_GET['dcoupons_reconciliation_csv'])) return;
        if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'dcoupons_reconciliation_csv')) {
            wp_die(__('Phiên làm việc hết hạn. Vui lòng tải lại trang.', 'd-coupons'));
        }
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Bạn không có quyền thực hiện thao tác này.', 'd-coupons'));
        }

        $filters = $this->sanitize_filters($_GET);
        $rows = $this->query_usage($filters);

        $filename = 'dcoupons_doi_chieu_' . wp_date('Y-m-d_H-i-s') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, [
            __('Mã Coupon', 'd-coupons'),
            __('Loại giảm giá', 'd-coupons'),
            __('Giá trị coupon', 'd-coupons'),
            __('Mã đơn hàng', 'd-coupons'),
            __('Ngày đặt hàng', 'd-coupons'),
            __('Tổng đơn hàng', 'd-coupons'),
            __('Số tiền giảm', 'd-coupons'),
            __('Tên khách hàng', 'd-coupons'),
            __('Email khách hàng', 'd-coupons'),
            __('Trạng thái đơn', 'd-coupons'),
            __('Batch', 'd-coupons'),
            __('Trạng thái coupon', 'd-coupons'),
        ]);

        foreach ($rows as $raw) {
            $data = $this->build_row($raw);
            if ($data) fputcsv($out, array_map('dcoupons_csv_escape', array_values($data)));
        }

        fclose($out);
        exit;
    }

    private function sanitize_filters($data) {
        $date_type = !empty($data['date_type']) ? sanitize_text_field($data['date_type']) : 'order';
        $date_from = !empty($data['date_from']) ? sanitize_text_field($data['date_from']) : '';
        $date_to = !empty($data['date_to']) ? sanitize_text_field($data['date_to']) : '';
        return [
            'date_type' => in_array($date_type, ['order', 'created']) ? $date_type : 'order',
            'date_from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from) ? $date_from : '',
            'date_to'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to) ? $date_to : '',
            'prefix'    => !empty($data['prefix']) ? sanitize_text_field($data['prefix']) : '',
            'status'    => !empty($data['status']) ? sanitize_text_field($data['status']) : 'all',
        ];
    }
}
