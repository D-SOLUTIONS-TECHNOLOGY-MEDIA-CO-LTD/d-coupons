<?php
if (!defined('ABSPATH')) exit;

class DCoupons_Ajax {
    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_ajax_dcoupons_check_product', array($this, 'check_product'));
        add_action('wp_ajax_dcoupons_preview_format', array($this, 'preview_format'));
    }

    public function check_product() {
        check_ajax_referer('dcoupons_ajax', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(__('Bạn không có quyền thực hiện thao tác này.', 'd-coupons'));
        }

        $product_id = intval($_POST['product_id']);
        $exists = dcoupons_product_exists($product_id);

        wp_send_json(array(
            'exists' => $exists,
            'name' => $exists ? dcoupons_get_product_name($product_id) : '',
            'product_id' => $product_id
        ));
    }

    public function preview_format() {
        check_ajax_referer('dcoupons_ajax', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(__('Bạn không có quyền thực hiện thao tác này.', 'd-coupons'));
        }

        $prefix = sanitize_text_field($_POST['prefix']);
        $separator = sanitize_text_field($_POST['separator']);
        $length = intval($_POST['length']);

        $preview = $prefix . $separator . str_repeat('X', $length);

        wp_send_json(array('preview' => $preview));
    }
}
