<?php
/**
 * D-Coupons Admin Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class DCoupons_Admin {
    
    private static $instance = null;
    
    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init_hooks();
    }
    
    private function init_hooks() {
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Enqueue admin assets
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        
        // Admin notices
        add_action('admin_notices', array($this, 'admin_notices'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Main menu
        add_submenu_page(
            'woocommerce',
            __('D-Coupons - Tạo Voucher', 'd-coupons'),
            __('D-Coupons', 'd-coupons'),
            'manage_woocommerce',
            'd-coupons-main',
            array($this, 'main_page')
        );
        
        // Sub menu - Update
        add_submenu_page(
            'woocommerce',
            __('Cập Nhật Coupon', 'd-coupons'),
            __('└ Cập Nhật Coupon', 'd-coupons'),
            'manage_woocommerce',
            'd-coupons-update',
            array($this, 'update_page')
        );
        
        // Sub menu - Export
        add_submenu_page(
            'woocommerce',
            __('Export Mã Coupon', 'd-coupons'),
            __('└ Export Mã', 'd-coupons'),
            'manage_woocommerce',
            'd-coupons-export',
            array($this, 'export_page')
        );

        // Sub menu - History
        add_submenu_page(
            'woocommerce',
            __('Lịch Sử Tạo Coupon', 'd-coupons'),
            __('└ Lịch Sử', 'd-coupons'),
            'manage_woocommerce',
            'd-coupons-history',
            array($this, 'history_page')
        );

        // Sub menu - Reconciliation
        add_submenu_page(
            'woocommerce',
            __('Đối Chiếu Đơn Hàng', 'd-coupons'),
            __('└ Đối Chiếu Đơn', 'd-coupons'),
            'manage_woocommerce',
            'd-coupons-reconciliation',
            array($this, 'reconciliation_page')
        );
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on D-Coupons pages
        if (strpos($hook, 'd-coupons') === false) {
            return;
        }
        
        // CSS
        wp_enqueue_style(
            'dcoupons-admin',
            DCOUPONS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            DCOUPONS_VERSION
        );

        // jQuery UI Datepicker for export + reconciliation pages
        if (strpos($hook, 'd-coupons-export') !== false || strpos($hook, 'd-coupons-reconciliation') !== false) {
            wp_enqueue_script('jquery-ui-datepicker');
        }

        // JavaScript
        wp_enqueue_script(
            'dcoupons-admin',
            DCOUPONS_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            DCOUPONS_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('dcoupons-admin', 'dcoupons_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dcoupons_ajax'),
            'messages' => array(
                'product_exists' => __('Sản phẩm tồn tại', 'd-coupons'),
                'product_not_exists' => __('Sản phẩm không tồn tại', 'd-coupons'),
                'min_config_required' => __('Phải có ít nhất 1 cấu hình voucher!', 'd-coupons'),
                'confirm_delete' => __('Bạn có chắc muốn xóa cấu hình này?', 'd-coupons')
            )
        ));
    }
    
    /**
     * Main page - Tạo bulk coupons
     */
    public function main_page() {
        // Handle form submission
        if (isset($_POST['create_custom_coupons']) && wp_verify_nonce($_POST['_wpnonce'], 'create_custom_coupons')) {
            $this->handle_create_coupons();
        }
        
        // Include template
        include DCOUPONS_PLUGIN_PATH . 'templates/admin-main.php';
    }
    
    /**
     * Update page - Cập nhật coupon hiện có
     */
    public function update_page() {
        // Handle form submission
        if (isset($_POST['update_coupons']) && wp_verify_nonce($_POST['_wpnonce'], 'update_existing_coupons')) {
            $this->handle_update_coupons();
        }
        
        // Include template
        include DCOUPONS_PLUGIN_PATH . 'templates/admin-update.php';
    }
    
    /**
     * Export page - Xuất mã coupon
     */
    public function export_page() {
        include DCOUPONS_PLUGIN_PATH . 'templates/admin-export.php';
    }

    /**
     * History page - Lịch sử tạo coupon
     */
    public function history_page() {
        include DCOUPONS_PLUGIN_PATH . 'templates/admin-history.php';
    }

    /**
     * Reconciliation page - Đối chiếu đơn hàng
     */
    public function reconciliation_page() {
        include DCOUPONS_PLUGIN_PATH . 'templates/admin-reconciliation.php';
    }
    
    /**
     * Handle create coupons
     */
    private function handle_create_coupons() {
        $configs = [];
        $assign_product_id = !empty($_POST['assign_product_id']) ? intval($_POST['assign_product_id']) : null;
        
        // Process multiple configs
        if (isset($_POST['configs']) && is_array($_POST['configs'])) {
            foreach ($_POST['configs'] as $config) {
                if (!empty($config['prefix']) && !empty($config['quantity'])) {
                    $configs[] = [
                        'prefix' => sanitize_text_field($config['prefix']),
                        'quantity' => intval($config['quantity']),
                        'amount' => floatval($config['amount']),
                        'discount_type' => sanitize_text_field($config['discount_type']),
                        'description' => sanitize_text_field($config['description']),
                        'expiry_date' => !empty($config['expiry_date']) ? $config['expiry_date'] : '',
                        'usage_limit' => intval($config['usage_limit']),
                        'usage_limit_per_user' => intval($config['usage_limit_per_user']),
                        'individual_use' => isset($config['individual_use']),
                        'minimum_amount' => floatval($config['minimum_amount']),
                        'code_length' => intval($config['code_length']) ?: 6,
                        'separator' => sanitize_text_field($config['separator']) ?: '_',
                        'exclusive_product_id' => intval($config['exclusive_product_id'] ?? 0)
                    ];
                }
            }
        }
        
        if (!empty($configs)) {
            try {
                $core = DCoupons_Core::instance();
                $created = $core->create_bulk_coupons($configs, $assign_product_id);
                
                if ($created) {
                    $file_url = $core->export_to_csv($created, sanitize_text_field($_POST['filename_prefix'] ?? 'dcoupons') ?: 'dcoupons');
                    
                    $first_config_count = 0;
                    foreach ($created as $coupon) {
                        if ($coupon['assigned_product']) {
                            $first_config_count++;
                        }
                    }
                    
                    $message = sprintf(__('Đã tạo thành công %d mã voucher!', 'd-coupons'), count($created));
                    if ($first_config_count > 0) {
                        $message .= sprintf(__(' Đã gán %d voucher đầu tiên cho sản phẩm ID: %d', 'd-coupons'), $first_config_count, $assign_product_id);
                    }
                    $message .= sprintf(__(' <a href="%s" target="_blank" class="button button-primary">Download File CSV</a>', 'd-coupons'), esc_url($file_url));
                    
                    $this->add_admin_notice($message, 'success');
                }
            } catch (Exception $e) {
                $this->add_admin_notice(__('Có lỗi xảy ra: ', 'd-coupons') . $e->getMessage(), 'error');
            }
        }
    }
    
    /**
     * Handle update coupons
     */
    private function handle_update_coupons() {
        $prefix = sanitize_text_field($_POST['coupon_prefix']);
        $product_id = intval($_POST['product_id']);
        
        if (!empty($prefix) && !empty($product_id)) {
            try {
                $core = DCoupons_Core::instance();
                $result = $core->update_existing_coupons($prefix, $product_id);
                
                if ($result && $result['count'] > 0) {
                    $message = sprintf(__('Đã cập nhật thành công %d coupon với prefix "%s"', 'd-coupons'), $result['count'], $prefix);
                    $message .= sprintf(__(' Tất cả đã được gán cho sản phẩm ID: %d', 'd-coupons'), $product_id);
                    
                    $this->add_admin_notice($message, 'success');
                    
                    // Show list of updated coupons if less than 20
                    if (count($result['coupons']) <= 20) {
                        $coupon_list = '<strong>' . __('Danh sách coupons đã cập nhật:', 'd-coupons') . '</strong><br>';
                        $coupon_list .= '<ul style="columns: 2; margin-top: 10px;">';
                        foreach ($result['coupons'] as $coupon) {
                            $coupon_list .= '<li style="font-family: monospace;">' . $coupon['code'] . '</li>';
                        }
                        $coupon_list .= '</ul>';
                        
                        $this->add_admin_notice($coupon_list, 'info');
                    }
                } else {
                    $message = sprintf(__('Không tìm thấy coupon nào với prefix "%s" hoặc đã được gán sẵn.', 'd-coupons'), $prefix);
                    $this->add_admin_notice($message, 'warning');
                }
            } catch (Exception $e) {
                $this->add_admin_notice(__('Có lỗi xảy ra: ', 'd-coupons') . $e->getMessage(), 'error');
            }
        }
    }
    
    /**
     * Add admin notice
     */
    private function add_admin_notice($message, $type = 'info') {
        set_transient('dcoupons_admin_notice', array(
            'message' => $message,
            'type' => $type
        ), 30);
    }
    
    /**
     * Display admin notices
     */
    public function admin_notices() {
        $notice = get_transient('dcoupons_admin_notice');
        if ($notice) {
            printf(
                '<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
                esc_attr($notice['type']),
                wp_kses_post($notice['message'])
            );
            delete_transient('dcoupons_admin_notice');
        }
        
        // Debug notice
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $current_screen = get_current_screen();
            if ($current_screen && strpos($current_screen->id, 'd-coupons') !== false) {
                echo '<div class="notice notice-info"><p><strong>' . __('Debug mode:', 'd-coupons') . '</strong> ' . __('D-Coupons đang chạy ở chế độ debug', 'd-coupons') . '</p></div>';
            }
        }
    }
    
    /**
     * Get history data
     */
    public function get_history_data($limit = 20, $offset = 0) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'dcoupons_history';
        
        $sql = $wpdb->prepare(
            "SELECT * FROM {$table_name} ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        );
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * Get total history count
     */
    public function get_history_count() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'dcoupons_history';
        
        return $wpdb->get_var("SELECT COUNT(*) FROM {$table_name}");
    }
}