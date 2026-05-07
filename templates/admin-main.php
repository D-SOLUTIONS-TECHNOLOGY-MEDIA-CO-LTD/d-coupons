<div class="wrap">
    <h1>🎯 <?php _e('D-Coupons - Hệ Thống Tạo Voucher Tự Động', 'd-coupons'); ?></h1>

    <form method="post" id="bulk-coupon-form">
        <?php wp_nonce_field('create_custom_coupons'); ?>

        <div class="dcoupons-card">
            <h2>⚙️ <?php _e('Cài đặt chung', 'd-coupons'); ?></h2>
            <table class="form-table">
                <tr>
                    <th><label for="filename_prefix">📄 <?php _e('Tên file xuất:', 'd-coupons'); ?></label></th>
                    <td><input type="text" id="filename_prefix" name="filename_prefix" value="dcoupons" class="regular-text" /></td>
                </tr>
                <tr>
                    <th><label for="assign_product_id">🎯 <?php _e('Gán voucher đầu tiên cho sản phẩm:', 'd-coupons'); ?></label></th>
                    <td>
                        <input type="number" id="assign_product_id" name="assign_product_id" value="3777" class="regular-text" />
                        <p class="description"><?php _e('Nhập Product ID để gán tất cả voucher từ cấu hình đầu tiên. Để trống nếu không muốn gán.', 'd-coupons'); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <div id="coupon-configs">
            <div class="coupon-config dcoupons-card" data-index="0">
                <h3>🎫 <?php _e('Cấu hình Voucher #1', 'd-coupons'); ?>
                    <button type="button" class="button remove-config" style="float: right;">❌ <?php _e('Xóa', 'd-coupons'); ?></button>
                </h3>

                <table class="form-table">
                    <tr>
                        <th><label>🏷️ <?php _e('Prefix (tiền tố):', 'd-coupons'); ?></label></th>
                        <td><input type="text" name="configs[0][prefix]" value="Momo_100" class="regular-text" required /></td>
                    </tr>
                    <tr>
                        <th><label>🔢 <?php _e('Số lượng:', 'd-coupons'); ?></label></th>
                        <td><input type="number" name="configs[0][quantity]" value="300" min="1" required /></td>
                    </tr>
                    <tr>
                        <th><label>💰 <?php _e('Giá trị:', 'd-coupons'); ?></label></th>
                        <td><input type="number" name="configs[0][amount]" value="100000" min="0" step="1000" required /></td>
                    </tr>
                    <tr>
                        <th><label>📊 <?php _e('Loại giảm giá:', 'd-coupons'); ?></label></th>
                        <td>
                            <select name="configs[0][discount_type]">
                                <?php foreach (dcoupons_get_discount_type_options() as $key => $label): ?>
                                    <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <!-- Thêm các trường khác tương tự -->
                </table>

                <div class="preview-format">
                    <strong>🔍 <?php _e('Format mã sẽ tạo:', 'd-coupons'); ?></strong>
                    <span class="format-preview">Momo_100_XXXXXX</span>
                </div>
            </div>
        </div>

        <p>
            <button type="button" id="add-config" class="button">➕ <?php _e('Thêm Cấu Hình Voucher', 'd-coupons'); ?></button>
            <button type="submit" name="create_custom_coupons" class="button button-primary button-large">
                🚀 <?php _e('Tạo Tất Cả Vouchers', 'd-coupons'); ?>
            </button>
        </p>
    </form>
</div>
