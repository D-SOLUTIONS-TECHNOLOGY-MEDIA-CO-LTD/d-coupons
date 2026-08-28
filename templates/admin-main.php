<div class="wrap">
    <h1><?php _e('D-Coupons - Hệ Thống Tạo Voucher Tự Động', 'd-coupons'); ?></h1>

    <form method="post" id="bulk-coupon-form">
        <?php wp_nonce_field('create_custom_coupons'); ?>

        <div class="dcoupons-card">
            <h2><?php _e('Cài đặt chung', 'd-coupons'); ?></h2>
            <table class="form-table">
                <tr>
                    <th><label for="filename_prefix"><?php _e('Tên file xuất:', 'd-coupons'); ?></label></th>
                    <td><input type="text" id="filename_prefix" name="filename_prefix" value="dcoupons" class="regular-text" /></td>
                </tr>
                <tr>
                    <th><label for="assign_product_id"><?php _e('Gán voucher đầu tiên cho sản phẩm:', 'd-coupons'); ?></label></th>
                    <td>
                        <input type="number" id="assign_product_id" name="assign_product_id" value="" class="regular-text" />
                        <p class="description"><?php _e('Nhập Product ID để gán tất cả voucher từ cấu hình đầu tiên. Để trống nếu không muốn gán.', 'd-coupons'); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <div id="coupon-configs">
            <div class="coupon-config dcoupons-card" data-index="0">
                <h3><?php _e('Cấu hình Voucher #1', 'd-coupons'); ?>
                    <button type="button" class="button remove-config" style="float: right;"><?php _e('Xóa', 'd-coupons'); ?></button>
                </h3>

                <table class="form-table">
                    <tr>
                        <th><label><?php _e('Prefix (tiền tố):', 'd-coupons'); ?></label></th>
                        <td><input type="text" name="configs[0][prefix]" value="Momo_100" class="regular-text" required /></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Số lượng:', 'd-coupons'); ?></label></th>
                        <td><input type="number" name="configs[0][quantity]" value="300" min="1" required /></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Giá trị:', 'd-coupons'); ?></label></th>
                        <td><input type="number" name="configs[0][amount]" value="100000" min="0" step="1000" required /></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Loại giảm giá:', 'd-coupons'); ?></label></th>
                        <td>
                            <select name="configs[0][discount_type]">
                                <?php foreach (dcoupons_get_discount_type_options() as $key => $label): ?>
                                    <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                <?php _e('Ví dụ voucher SIM giảm 20k/đơn → chọn loại "/ đơn". Loại "/ mỗi SP" sẽ nhân mức giảm theo số lượng sản phẩm trong giỏ (2 SIM = giảm gấp đôi).', 'd-coupons'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Mô tả:', 'd-coupons'); ?></label></th>
                        <td><input type="text" name="configs[0][description]" value="" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Ngày hết hạn:', 'd-coupons'); ?></label></th>
                        <td><input type="date" name="configs[0][expiry_date]" value="" /></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Số lần sử dụng/mã:', 'd-coupons'); ?></label></th>
                        <td><input type="number" name="configs[0][usage_limit]" value="1" min="0" /> <small>(0 = không giới hạn)</small></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Số lần sử dụng/user:', 'd-coupons'); ?></label></th>
                        <td><input type="number" name="configs[0][usage_limit_per_user]" value="1" min="0" /> <small>(0 = không giới hạn)</small></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Giá trị đơn hàng tối thiểu:', 'd-coupons'); ?></label></th>
                        <td><input type="number" name="configs[0][minimum_amount]" value="0" min="0" step="1000" /></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Chỉ áp dụng cho sản phẩm (độc quyền):', 'd-coupons'); ?></label></th>
                        <td>
                            <input type="number" name="configs[0][exclusive_product_id]" value="" min="0" class="regular-text" />
                            <p class="description"><?php _e('Nhập Product ID để voucher CHỈ áp dụng khi giỏ hàng chỉ có sản phẩm này (không kèm sản phẩm/combo khác). Ví dụ SIM ID 3333. Để trống = không giới hạn.', 'd-coupons'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Độ dài mã ngẫu nhiên:', 'd-coupons'); ?></label></th>
                        <td><input type="number" name="configs[0][code_length]" value="6" min="4" max="12" /></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Ký tự phân cách:', 'd-coupons'); ?></label></th>
                        <td>
                            <select name="configs[0][separator]">
                                <?php foreach (dcoupons_get_separator_options() as $key => $label): ?>
                                    <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Cài đặt khác:', 'd-coupons'); ?></label></th>
                        <td>
                            <label><input type="checkbox" name="configs[0][individual_use]" checked /> <?php _e('Không kết hợp với voucher khác', 'd-coupons'); ?></label>
                        </td>
                    </tr>
                </table>

                <div class="preview-format">
                    <strong><?php _e('Format mã sẽ tạo:', 'd-coupons'); ?></strong>
                    <span class="format-preview">Momo_100_XXXXXX</span>
                </div>
            </div>
        </div>

        <p>
            <button type="button" id="add-config" class="button"><?php _e('+ Thêm Cấu Hình Voucher', 'd-coupons'); ?></button>
            <button type="submit" name="create_custom_coupons" class="button button-primary button-large">
                <?php _e('Tạo Tất Cả Vouchers', 'd-coupons'); ?>
            </button>
        </p>
    </form>
</div>
