<?php
/**
 * D-Coupons Core Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class DCoupons_Core {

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
        add_filter('manage_edit-shop_coupon_columns', array($this, 'add_custom_columns'));
        add_action('manage_shop_coupon_posts_custom_column', array($this, 'custom_column_content'), 10, 2);
        add_filter('bulk_actions-edit-shop_coupon', array($this, 'add_bulk_actions'));
        add_filter('handle_bulk_actions-edit-shop_coupon', array($this, 'handle_bulk_actions'), 10, 3);
        add_action('wp_dashboard_setup', array($this, 'add_dashboard_widget'));
        add_action('admin_notices', array($this, 'bulk_action_notices'));
        add_filter('admin_footer_text', array($this, 'admin_footer_text'));
        add_action('admin_init', array($this, 'handle_core_csv_download'));
        add_filter('woocommerce_coupon_is_valid', array($this, 'validate_exclusive_product'), 10, 3);
    }

    /**
     * Tạo bulk coupons với cấu hình tùy biến
     */
    public function create_bulk_coupons($configs, $assign_product_id = null) {
        if (!current_user_can('manage_woocommerce')) {
            return false;
        }

        $this->check_rate_limit();

        // Validate toàn bộ config TRƯỚC khi tạo bất kỳ coupon nào,
        // tránh tạo dở dang rồi wp_die giữa chừng.
        foreach ($configs as $config) {
            $errors = $this->validate_config($config);
            if (!empty($errors)) {
                wp_die('Config validation failed: ' . implode(', ', $errors));
            }
        }

        $created_coupons = [];
        $batch_id = date('Y-m-d_H-i-s');
        // Các mã đã sinh trong batch hiện tại — chống trùng nội bộ request,
        // không phụ thuộc thời điểm invalidate cache của WooCommerce.
        $batch_codes = [];

        foreach ($configs as $index => $config) {
            for ($i = 1; $i <= $config['quantity']; $i++) {
                $random_code = dcoupons_generate_random_string($config['code_length']);
                $coupon_code = $config['prefix'] . $config['separator'] . $random_code;

                // Bảo đảm mã không trùng (wc_get_coupon_id_by_code thay cho
                // get_page_by_title() đã deprecated từ WP 6.2), đồng thời tránh
                // trùng với mã vừa tạo trong batch này.
                $attempts = 0;
                while ((isset($batch_codes[$coupon_code]) || wc_get_coupon_id_by_code($coupon_code)) && $attempts < 10) {
                    $random_code = dcoupons_generate_random_string($config['code_length']);
                    $coupon_code = $config['prefix'] . $config['separator'] . $random_code;
                    $attempts++;
                }

                // Vẫn trùng sau 10 lần thử → bỏ qua, không tạo mã trùng.
                if (isset($batch_codes[$coupon_code]) || wc_get_coupon_id_by_code($coupon_code)) {
                    dcoupons_log("Bỏ qua mã trùng sau {$attempts} lần thử: {$coupon_code}", 'warning');
                    continue;
                }

                $coupon = new WC_Coupon();
                $coupon->set_code($coupon_code);
                $coupon->set_discount_type($config['discount_type']);
                $coupon->set_amount($config['amount']);
                $coupon->set_description($config['description']);

                if (!empty($config['expiry_date'])) {
                    $coupon->set_date_expires($config['expiry_date']);
                }

                if ($config['usage_limit'] > 0) {
                    $coupon->set_usage_limit($config['usage_limit']);
                }
                if ($config['usage_limit_per_user'] > 0) {
                    $coupon->set_usage_limit_per_user($config['usage_limit_per_user']);
                }

                $coupon->set_individual_use($config['individual_use']);

                if ($config['minimum_amount'] > 0) {
                    $coupon->set_minimum_amount($config['minimum_amount']);
                }

                if ($index === 0 && !empty($assign_product_id)) {
                    $coupon->set_product_ids(array($assign_product_id));
                }

                // Coupon độc quyền: chỉ hợp lệ khi giỏ CHỈ có sản phẩm này.
                // set_product_ids là lớp gia cố native (bắt buộc có SP trong giỏ);
                // ràng buộc "chỉ có SP này" do validate_exclusive_product() thực thi.
                if (!empty($config['exclusive_product_id'])) {
                    $exclusive_id = (int) $config['exclusive_product_id'];
                    $coupon->set_product_ids(array($exclusive_id));
                    $coupon->add_meta_data('_dcoupons_exclusive_product_id', $exclusive_id);
                }

                $coupon->add_meta_data('_dcoupons_created', current_time('mysql'));
                $coupon->add_meta_data('_dcoupons_config_index', $index);
                $coupon->add_meta_data('_dcoupons_batch', $batch_id);

                $coupon_id = $coupon->save();

                if ($coupon_id) {
                    $batch_codes[$coupon_code] = true;
                    $created_coupons[] = [
                        'code' => $coupon_code,
                        'amount' => $config['amount'],
                        'type' => $config['prefix'],
                        'id' => $coupon_id,
                        'discount_type' => $config['discount_type'],
                        'assigned_product' => ($index === 0 && !empty($assign_product_id)) ? $assign_product_id : null
                    ];
                }
            }
        }

        $this->save_to_history($batch_id, $created_coupons, $configs);

        return $created_coupons;
    }

    /**
     * Cập nhật sản phẩm cho coupon đã tồn tại
     */
    public function update_existing_coupons($coupon_prefix, $product_id) {
        if (!current_user_can('manage_woocommerce')) {
            return false;
        }

        $coupons = get_posts(array(
            'post_type' => 'shop_coupon',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            's' => $coupon_prefix
        ));

        $updated_count = 0;
        $updated_coupons = [];

        foreach ($coupons as $coupon_post) {
            $coupon_code = $coupon_post->post_title;

            // stripos: WooCommerce lưu mã dạng chữ thường; so khớp không phân biệt hoa/thường.
            if (stripos($coupon_code, $coupon_prefix) === 0) {
                $coupon = new WC_Coupon($coupon_post->ID);

                $current_products = $coupon->get_product_ids();
                if (!in_array($product_id, $current_products)) {
                    $current_products[] = $product_id;
                    $coupon->set_product_ids($current_products);
                    $coupon->save();

                    $updated_count++;
                    $updated_coupons[] = [
                        'code' => $coupon_code,
                        'id' => $coupon_post->ID
                    ];
                }
            }
        }

        return [
            'count' => $updated_count,
            'coupons' => $updated_coupons
        ];
    }

    /**
     * Chuẩn bị export coupons ra CSV.
     * Không ghi file vào thư mục public (tránh rò rỉ mã coupon qua URL đoán được).
     * Lưu tập coupon vào transient và trả về URL tải xuống có nonce; luồng tải
     * thực tế do handle_core_csv_download() stream qua php://output.
     */
    public function export_to_csv($coupons, $filename_prefix = 'dcoupons') {
        $token = wp_generate_password(20, false);

        set_transient('dcoupons_dl_' . $token, array(
            'coupons' => $coupons,
            'prefix'  => sanitize_file_name($filename_prefix ?: 'dcoupons'),
        ), HOUR_IN_SECONDS);

        return add_query_arg(array(
            'dcoupons_core_csv' => 1,
            'token'             => $token,
            '_wpnonce'          => wp_create_nonce('dcoupons_core_csv'),
        ), admin_url('admin.php'));
    }

    /**
     * Stream file CSV tải xuống (nonce + capability + token transient).
     */
    public function handle_core_csv_download() {
        if (!isset($_GET['dcoupons_core_csv'])) {
            return;
        }
        if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'dcoupons_core_csv')) {
            wp_die(__('Phiên làm việc hết hạn. Vui lòng tải lại trang.', 'd-coupons'));
        }
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Bạn không có quyền thực hiện thao tác này.', 'd-coupons'));
        }

        $token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';
        $data  = $token ? get_transient('dcoupons_dl_' . $token) : false;
        if (!$data || empty($data['coupons'])) {
            wp_die(__('Liên kết tải xuống đã hết hạn hoặc không hợp lệ.', 'd-coupons'));
        }
        delete_transient('dcoupons_dl_' . $token);

        $filename = ($data['prefix'] ?: 'dcoupons') . '_' . wp_date('Y-m-d_H-i-s') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($output, ['Coupon Code', 'Amount', 'Type', 'Discount Type', 'Expiry Date', 'Assigned Product ID', 'Status']);

        foreach ($data['coupons'] as $coupon) {
            $coupon_obj = new WC_Coupon($coupon['id']);
            $expiry = $coupon_obj->get_date_expires();
            $expiry_formatted = $expiry ? $expiry->date('d/m/Y') : 'Không giới hạn';

            fputcsv($output, array_map('dcoupons_csv_escape', [
                $coupon['code'],
                number_format($coupon['amount']),
                $coupon['type'],
                $coupon['discount_type'] === 'fixed_cart' ? 'Giảm cố định' : 'Giảm %',
                $expiry_formatted,
                $coupon['assigned_product'] ?: 'Tất cả sản phẩm',
                'Active'
            ]));
        }

        fclose($output);
        exit;
    }

    public function add_custom_columns($columns) {
        $columns['dcoupons_info'] = __('D-Coupons Info', 'd-coupons');
        return $columns;
    }

    public function custom_column_content($column, $post_id) {
        if ($column === 'dcoupons_info') {
            $coupon = new WC_Coupon($post_id);
            $created_date = $coupon->get_meta('_dcoupons_created');
            $batch = $coupon->get_meta('_dcoupons_batch');

            if ($created_date) {
                echo '<small>D-Coupons<br>';
                echo date('d/m/Y H:i', strtotime($created_date));
                if ($batch) {
                    echo '<br>Batch: ' . $batch;
                }
                echo '</small>';
            } else {
                echo '<small style="color: #999;">' . __('Không phải D-Coupons', 'd-coupons') . '</small>';
            }
        }
    }

    public function add_bulk_actions($actions) {
        $actions['dcoupons_assign_product'] = __('Gán cho sản phẩm (D-Coupons)', 'd-coupons');
        $actions['dcoupons_export_selected'] = __('Xuất CSV đã chọn (D-Coupons)', 'd-coupons');
        return $actions;
    }

    public function handle_bulk_actions($redirect_to, $doaction, $post_ids) {
        if ($doaction === 'dcoupons_assign_product') {
            $redirect_to = add_query_arg([
                'page' => 'd-coupons-update',
                'bulk_assign' => '1',
                'coupon_ids' => implode(',', $post_ids)
            ], admin_url('admin.php'));
        }

        if ($doaction === 'dcoupons_export_selected') {
            $coupons = $this->prepare_selected_coupons($post_ids);
            // Trả về URL tải xuống có nonce; redirect thẳng để trình duyệt tải file.
            $redirect_to = $this->export_to_csv($coupons, 'selected_coupons');
        }

        return $redirect_to;
    }

    private function prepare_selected_coupons($post_ids) {
        $coupons = [];

        foreach ($post_ids as $post_id) {
            $coupon = new WC_Coupon($post_id);
            $coupons[] = [
                'code' => $coupon->get_code(),
                'amount' => $coupon->get_amount(),
                'type' => 'Selected',
                'id' => $post_id,
                'discount_type' => $coupon->get_discount_type(),
                'assigned_product' => null
            ];
        }

        return $coupons;
    }

    public function add_dashboard_widget() {
        wp_add_dashboard_widget(
            'dcoupons_stats',
            __('D-Coupons Thống Kê', 'd-coupons'),
            array($this, 'dashboard_widget_content')
        );
    }

    public function dashboard_widget_content() {
        $dcoupons_count = get_posts(array(
            'post_type' => 'shop_coupon',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_dcoupons_created',
                    'compare' => 'EXISTS'
                )
            ),
            'fields' => 'ids'
        ));

        $total_dcoupons = count($dcoupons_count);
        $used_coupons = 0;

        foreach ($dcoupons_count as $coupon_id) {
            $coupon = new WC_Coupon($coupon_id);
            if ($coupon->get_usage_count() > 0) {
                $used_coupons++;
            }
        }

        $usage_rate = $total_dcoupons > 0 ? round(($used_coupons / $total_dcoupons) * 100, 1) : 0;

        $recent_batches = get_posts(array(
            'post_type' => 'shop_coupon',
            'post_status' => 'publish',
            'posts_per_page' => 50,
            'meta_query' => array(
                array(
                    'key' => '_dcoupons_batch',
                    'compare' => 'EXISTS'
                )
            ),
            'meta_key' => '_dcoupons_created',
            'orderby' => 'meta_value',
            'order' => 'DESC'
        ));

        $batches = array();
        foreach ($recent_batches as $coupon) {
            $batch = get_post_meta($coupon->ID, '_dcoupons_batch', true);
            if (!isset($batches[$batch])) {
                $batches[$batch] = 0;
            }
            $batches[$batch]++;
        }

        include DCOUPONS_PLUGIN_PATH . 'templates/dashboard-widget.php';
    }

    public function bulk_action_notices() {
        if (isset($_GET['dcoupons_exported'])) {
            $count = intval($_GET['dcoupons_exported']);
            echo '<div class="notice notice-success is-dismissible">
                    <p>' . sprintf(__('Đã xuất %d coupons thành file CSV!', 'd-coupons'), $count) . '</p>
                  </div>';
        }
    }

    public function admin_footer_text($text) {
        $current_screen = get_current_screen();
        if ($current_screen && strpos($current_screen->id, 'd-coupons') !== false) {
            return $text . ' | <em>D-Coupons v' . DCOUPONS_VERSION . ' - Powered by AI Assistant</em>';
        }
        return $text;
    }

    /**
     * Ràng buộc coupon độc quyền: chỉ hợp lệ khi MỌI item được tính giảm giá
     * đều là sản phẩm mục tiêu (_dcoupons_exclusive_product_id). Có sản phẩm/combo
     * khác → từ chối. Ném Exception để WooCommerce hiển thị thông báo (WC bọc
     * try/catch quanh filter này ở cả WC_Coupon::is_valid và WC_Discounts).
     *
     * Ưu tiên đọc từ WC_Discounts (tham số thứ 3) vì nó bao trùm cả bối cảnh giỏ
     * hàng LẪN đơn hàng (wp-admin "Sửa đơn → Thêm mã", REST). Chỉ khi được gọi
     * từ WC_Coupon::is_valid() không kèm context mới fallback về giỏ hàng.
     *
     * Biến thể (variation) được quy về ID sản phẩm cha nên mọi biến thể của sản
     * phẩm mục tiêu đều hợp lệ; combo là ID khác nên bị loại.
     *
     * @param bool             $valid
     * @param WC_Coupon        $coupon
     * @param WC_Discounts|null $discounts
     * @return bool
     */
    public function validate_exclusive_product($valid, $coupon, $discounts = null) {
        $exclusive_id = $coupon->get_meta('_dcoupons_exclusive_product_id');
        if (empty($exclusive_id)) {
            return $valid;
        }
        $exclusive_id = (int) $exclusive_id;

        $product_ids = array();

        if ($discounts instanceof WC_Discounts) {
            foreach ($discounts->get_items() as $item) {
                if (empty($item->product)) {
                    continue;
                }
                // get_parent_id() > 0 với variation; = 0 với sản phẩm đơn.
                $product_ids[] = $item->product->get_parent_id() ?: $item->product->get_id();
            }
        } else {
            $cart = function_exists('WC') ? WC()->cart : null;
            if (!$cart || $cart->is_empty()) {
                return $valid;
            }
            foreach ($cart->get_cart() as $item) {
                $product_ids[] = (int) $item['product_id'];
            }
        }

        if (empty($product_ids)) {
            return $valid;
        }

        foreach ($product_ids as $pid) {
            if ((int) $pid !== $exclusive_id) {
                throw new Exception(sprintf(
                    __('Mã này chỉ áp dụng khi giỏ hàng chỉ có sản phẩm (ID %d) và không kèm bất kỳ sản phẩm hay combo nào khác.', 'd-coupons'),
                    $exclusive_id
                ));
            }
        }

        return $valid;
    }

    private function validate_config($config) {
        $errors = [];

        if (empty($config['prefix'])) {
            $errors[] = __('Prefix không được để trống', 'd-coupons');
        }

        if ($config['quantity'] <= 0) {
            $errors[] = __('Số lượng phải lớn hơn 0', 'd-coupons');
        }

        if ($config['quantity'] > apply_filters('dcoupons_max_coupons_per_batch', 1000)) {
            $errors[] = sprintf(__('Số lượng không được vượt quá %d', 'd-coupons'), apply_filters('dcoupons_max_coupons_per_batch', 1000));
        }

        if ($config['amount'] < 0) {
            $errors[] = __('Giá trị giảm giá không được âm', 'd-coupons');
        }

        if ($config['discount_type'] === 'percent' && $config['amount'] > 100) {
            $errors[] = __('Giảm giá phần trăm không được vượt quá 100%', 'd-coupons');
        }

        return $errors;
    }

    private function check_rate_limit() {
        $last_creation = get_transient('dcoupons_last_creation_' . get_current_user_id());
        $min_interval = apply_filters('dcoupons_rate_limit_interval', 30);

        if ($last_creation && (time() - $last_creation) < $min_interval) {
            wp_die(sprintf(__('Vui lòng đợi %d giây trước khi tạo batch mới.', 'd-coupons'), $min_interval));
        }

        set_transient('dcoupons_last_creation_' . get_current_user_id(), time(), $min_interval);
    }

    private function save_to_history($batch_id, $created_coupons, $configs) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'dcoupons_history';

        $wpdb->insert(
            $table_name,
            array(
                'batch_id' => $batch_id,
                'coupon_count' => count($created_coupons),
                'configs' => wp_json_encode($configs),
                'created_by' => get_current_user_id(),
                'created_at' => current_time('mysql')
            ),
            array('%s', '%d', '%s', '%d', '%s')
        );
    }
}
