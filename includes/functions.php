<?php
/**
 * D-Coupons Helper Functions
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Generate random string
 */
function dcoupons_generate_random_string($length = 6) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $charactersLength = strlen($characters);
    $randomString = '';
    
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    
    return $randomString;
}

/**
 * Check if product exists
 */
function dcoupons_product_exists($product_id) {
    $product = wc_get_product($product_id);
    return $product && $product->exists();
}

/**
 * Get product name
 */
function dcoupons_get_product_name($product_id) {
    $product = wc_get_product($product_id);
    return $product ? $product->get_name() : __('Sản phẩm không tồn tại', 'd-coupons');
}

/**
 * Log function
 */
function dcoupons_log($message, $type = 'info') {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('[D-Coupons] ' . $type . ': ' . $message);
    }
}

/**
 * Format file size
 */
function dcoupons_format_file_size($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

/**
 * Get current user display name
 */
function dcoupons_get_current_user_display_name() {
    $current_user = wp_get_current_user();
    return $current_user->display_name ?: $current_user->user_login;
}

/**
 * Sanitize config array
 */
function dcoupons_sanitize_config($config) {
    return array(
        'prefix' => sanitize_text_field($config['prefix'] ?? ''),
        'quantity' => absint($config['quantity'] ?? 1),
        'amount' => floatval($config['amount'] ?? 0),
        'discount_type' => sanitize_text_field($config['discount_type'] ?? 'fixed_cart'),
        'description' => sanitize_text_field($config['description'] ?? ''),
        'expiry_date' => sanitize_text_field($config['expiry_date'] ?? ''),
        'usage_limit' => absint($config['usage_limit'] ?? 1),
        'usage_limit_per_user' => absint($config['usage_limit_per_user'] ?? 1),
        'individual_use' => !empty($config['individual_use']),
        'minimum_amount' => floatval($config['minimum_amount'] ?? 0),
        'code_length' => max(4, min(12, absint($config['code_length'] ?? 6))),
        'separator' => sanitize_text_field($config['separator'] ?? '_'),
        'exclusive_product_id' => absint($config['exclusive_product_id'] ?? 0)
    );
}

/**
 * Get discount type options
 */
function dcoupons_get_discount_type_options() {
    return array(
        'fixed_cart' => __('Giảm cố định (VNĐ)', 'd-coupons'),
        'percent' => __('Giảm phần trăm (%)', 'd-coupons'),
        'fixed_product' => __('Giảm cố định cho sản phẩm', 'd-coupons'),
        'percent_product' => __('Giảm % cho sản phẩm', 'd-coupons')
    );
}

/**
 * Get separator options
 */
function dcoupons_get_separator_options() {
    return array(
        '_' => __('_ (gạch dưới)', 'd-coupons'),
        '-' => __('- (gạch ngang)', 'd-coupons'),
        '' => __('Không có', 'd-coupons')
    );
}

/**
 * Format Vietnamese currency
 */
function dcoupons_format_currency($amount) {
    return number_format($amount, 0, ',', '.') . ' ₫';
}

/**
 * Get coupon status key (machine-readable)
 */
function dcoupons_get_coupon_status_key($coupon) {
    if (!$coupon || !$coupon->get_id()) return 'unknown';
    if ($coupon->get_date_expires() && $coupon->get_date_expires()->getTimestamp() < time()) return 'expired';
    $limit = $coupon->get_usage_limit();
    if ($limit > 0 && $coupon->get_usage_count() >= $limit) return 'exhausted';
    if ($coupon->get_usage_count() > 0) return 'used';
    return 'active';
}

/**
 * Get coupon status text
 */
function dcoupons_get_coupon_status_text($coupon) {
    if (!$coupon || !$coupon->get_id()) {
        return __('Không tồn tại', 'd-coupons');
    }
    
    if ($coupon->get_date_expires() && $coupon->get_date_expires()->getTimestamp() < time()) {
        return __('Đã hết hạn', 'd-coupons');
    }
    
    $usage_limit = $coupon->get_usage_limit();
    $usage_count = $coupon->get_usage_count();
    
    if ($usage_limit > 0 && $usage_count >= $usage_limit) {
        return __('Đã hết lượt', 'd-coupons');
    }
    
    if ($usage_count > 0) {
        return __('Đã sử dụng', 'd-coupons');
    }
    
    return __('Có thể sử dụng', 'd-coupons');
}

/**
 * Get batch statistics
 */
function dcoupons_get_batch_stats($batch_id) {
    if (empty($batch_id)) {
        return false;
    }
    
    $coupons = get_posts(array(
        'post_type' => 'shop_coupon',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'meta_query' => array(
            array(
                'key' => '_dcoupons_batch',
                'value' => $batch_id,
                'compare' => '='
            )
        ),
        'fields' => 'ids'
    ));
    
    $total = count($coupons);
    $used = 0;
    $expired = 0;
    $total_amount = 0;
    
    foreach ($coupons as $coupon_id) {
        $coupon = new WC_Coupon($coupon_id);
        
        if ($coupon->get_usage_count() > 0) {
            $used++;
        }
        
        if ($coupon->get_date_expires() && $coupon->get_date_expires()->getTimestamp() < time()) {
            $expired++;
        }
        
        $total_amount += $coupon->get_amount();
    }
    
    return array(
        'total' => $total,
        'used' => $used,
        'expired' => $expired,
        'available' => $total - $used - $expired,
        'total_amount' => $total_amount,
        'usage_rate' => $total > 0 ? round(($used / $total) * 100, 1) : 0
    );
}

/**
 * Export selected coupons to CSV
 */
function dcoupons_export_selected_coupons($coupon_ids, $filename = 'selected_coupons') {
    if (empty($coupon_ids)) {
        return false;
    }
    
    $upload_dir = wp_upload_dir();
    $file_name = $filename . '_' . date('Y-m-d_H-i-s') . '.csv';
    $file_path = $upload_dir['path'] . '/' . $file_name;
    
    $file = fopen($file_path, 'w');
    
    // UTF-8 BOM for Excel
    fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers
    fputcsv($file, array(
        __('Mã Coupon', 'd-coupons'),
        __('Loại giảm giá', 'd-coupons'),
        __('Giá trị', 'd-coupons'),
        __('Hết hạn', 'd-coupons'),
        __('Đã sử dụng', 'd-coupons'),
        __('Giới hạn', 'd-coupons'),
        __('Trạng thái', 'd-coupons')
    ));
    
    // Data
    foreach ($coupon_ids as $coupon_id) {
        $coupon = new WC_Coupon($coupon_id);
        
        if (!$coupon->get_id()) {
            continue;
        }
        
        $expiry = $coupon->get_date_expires();
        $expiry_text = $expiry ? $expiry->date('d/m/Y') : __('Không giới hạn', 'd-coupons');
        
        fputcsv($file, array(
            $coupon->get_code(),
            dcoupons_get_discount_type_options()[$coupon->get_discount_type()] ?? $coupon->get_discount_type(),
            $coupon->get_discount_type() === 'percent' ? $coupon->get_amount() . '%' : dcoupons_format_currency($coupon->get_amount()),
            $expiry_text,
            $coupon->get_usage_count(),
            $coupon->get_usage_limit() ?: __('Không giới hạn', 'd-coupons'),
            dcoupons_get_coupon_status_text($coupon)
        ));
    }
    
    fclose($file);
    
    return $upload_dir['url'] . '/' . $file_name;
}

/**
 * Clean expired coupons
 */
function dcoupons_clean_expired_coupons($batch_id = '') {
    $args = array(
        'post_type' => 'shop_coupon',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'meta_query' => array(
            array(
                'key' => '_dcoupons_created',
                'compare' => 'EXISTS'
            ),
            array(
                'key' => 'date_expires',
                'value' => current_time('timestamp'),
                'compare' => '<',
                'type' => 'NUMERIC'
            )
        ),
        'fields' => 'ids'
    );
    
    if (!empty($batch_id)) {
        $args['meta_query'][] = array(
            'key' => '_dcoupons_batch',
            'value' => $batch_id,
            'compare' => '='
        );
    }
    
    $expired_coupons = get_posts($args);
    
    $count = 0;
    foreach ($expired_coupons as $coupon_id) {
        if (wp_delete_post($coupon_id, true)) {
            $count++;
        }
    }
    
    return $count;
}