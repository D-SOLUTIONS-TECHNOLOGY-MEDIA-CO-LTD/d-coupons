<?php
/**
 * Plugin Name: D-Coupons
 * Plugin URI: https://d-solutions.vn
 * Description: Hệ thống tạo và quản lý voucher WooCommerce tự động với khả năng tùy biến cao. Hỗ trợ coupon độc quyền theo sản phẩm (chỉ áp dụng khi giỏ chỉ chứa 1 sản phẩm).
 * Version: 1.2.1
 * Author: Bui Thuc Dong
 * Author URI: https://d-solutions.vn
 * Text Domain: d-coupons
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Bảo mật - Ngăn truy cập trực tiếp
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('DCOUPONS_VERSION', '1.2.1');
define('DCOUPONS_PLUGIN_FILE', __FILE__);
define('DCOUPONS_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('DCOUPONS_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('DCOUPONS_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Main D-Coupons Plugin Class
 */
class DCoupons_Plugin {

    /**
     * Instance of this class
     */
    private static $instance = null;

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Get instance
     */
    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        // Initialize plugin
        add_action('plugins_loaded', array($this, 'init'));

        // Add settings link
        add_filter('plugin_action_links_' . DCOUPONS_PLUGIN_BASENAME, array($this, 'add_action_links'));
    }

    /**
     * Initialize plugin
     */
    public function init() {
        // Check if WooCommerce is active
        if (!$this->is_woocommerce_active()) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }

        // Load text domain
        $this->load_textdomain();

        // Include required files
        $this->includes();

        // Initialize classes
        $this->init_classes();
    }

    /**
     * Check if WooCommerce is active
     */
    private function is_woocommerce_active() {
        return class_exists('WooCommerce');
    }

    /**
     * WooCommerce missing notice
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php _e('D-Coupons yêu cầu WooCommerce phải được kích hoạt!', 'd-coupons'); ?></p>
        </div>
        <?php
    }

    /**
     * Load text domain
     */
    private function load_textdomain() {
        load_plugin_textdomain('d-coupons', false, dirname(DCOUPONS_PLUGIN_BASENAME) . '/languages/');
    }

    /**
     * Include required files
     */
    private function includes() {
        require_once DCOUPONS_PLUGIN_PATH . 'includes/functions.php';
        require_once DCOUPONS_PLUGIN_PATH . 'includes/class-dcoupons-core.php';

        if (is_admin()) {
            require_once DCOUPONS_PLUGIN_PATH . 'includes/class-dcoupons-admin.php';
            require_once DCOUPONS_PLUGIN_PATH . 'includes/class-dcoupons-ajax.php';
            require_once DCOUPONS_PLUGIN_PATH . 'includes/class-dcoupons-export.php';
            require_once DCOUPONS_PLUGIN_PATH . 'includes/class-dcoupons-reconciliation.php';
        }
    }

    /**
     * Initialize classes
     */
    private function init_classes() {
        // Initialize core
        DCoupons_Core::instance();

        // Initialize admin if in admin area
        if (is_admin()) {
            DCoupons_Admin::instance();
            DCoupons_Ajax::instance();
            DCoupons_Export::instance();
            DCoupons_Reconciliation::instance();
        }
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables if needed
        $this->create_tables();

        // Set default options
        add_option('dcoupons_version', DCOUPONS_VERSION);
        add_option('dcoupons_activation_date', current_time('mysql'));

        // Flush rewrite rules
        flush_rewrite_rules();

        // Log activation
        if (function_exists('dcoupons_log')) {
            dcoupons_log('D-Coupons plugin activated');
        }
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up if needed
        delete_transient('dcoupons_last_creation_' . get_current_user_id());

        // Flush rewrite rules
        flush_rewrite_rules();

        // Log deactivation
        if (function_exists('dcoupons_log')) {
            dcoupons_log('D-Coupons plugin deactivated');
        }
    }

    /**
     * Create database tables
     */
    private function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Table để lưu lịch sử tạo coupon
        $table_name = $wpdb->prefix . 'dcoupons_history';

        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            batch_id varchar(50) NOT NULL,
            coupon_count int(11) NOT NULL,
            configs longtext NOT NULL,
            created_by bigint(20) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY batch_id (batch_id),
            KEY created_by (created_by)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Add action links
     */
    public function add_action_links($links) {
        $action_links = array(
            'settings' => '<a href="' . admin_url('admin.php?page=d-coupons-main') . '">' . __('Cài đặt', 'd-coupons') . '</a>',
            'docs' => '<a href="#" target="_blank">' . __('Tài liệu', 'd-coupons') . '</a>',
        );

        return array_merge($action_links, $links);
    }
}

/**
 * Initialize the plugin
 */
function dcoupons() {
    return DCoupons_Plugin::instance();
}

// Start the plugin
dcoupons();

/**
 * Declare HPOS compatibility
 */
add_action('before_woocommerce_init', function() {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

/**
 * Check for plugin updates (optional)
 */
add_action('admin_init', 'dcoupons_check_version');
function dcoupons_check_version() {
    $current_version = get_option('dcoupons_version', '0.0.0');

    if (version_compare($current_version, DCOUPONS_VERSION, '<')) {
        // Perform upgrade tasks
        dcoupons_upgrade_database($current_version);
        update_option('dcoupons_version', DCOUPONS_VERSION);
    }
}

/**
 * Upgrade database
 */
function dcoupons_upgrade_database($from_version) {
    // Perform upgrade tasks based on version
    if (version_compare($from_version, '1.0.0', '<')) {
        // Upgrade to 1.0.0
        // Add any necessary database changes here
    }
}
