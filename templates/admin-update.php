<?php
if (!defined('ABSPATH')) exit;
?>
<div class="wrap">
    <h1><?php _e('Cập Nhật Mã Coupon', 'd-coupons'); ?></h1>

    <div class="dcoupons-card">
        <h2><?php _e('Gán sản phẩm cho coupon đã tồn tại', 'd-coupons'); ?></h2>
        <p class="description"><?php _e('Nhập prefix coupon và Product ID để gán sản phẩm cho tất cả coupon có prefix tương ứng.', 'd-coupons'); ?></p>

        <form method="post">
            <?php wp_nonce_field('update_existing_coupons'); ?>

            <table class="form-table">
                <tr>
                    <th><label for="coupon_prefix"><?php _e('Prefix coupon:', 'd-coupons'); ?></label></th>
                    <td>
                        <input type="text" id="coupon_prefix" name="coupon_prefix"
                               value="<?php echo isset($_GET['coupon_prefix']) ? esc_attr($_GET['coupon_prefix']) : ''; ?>"
                               class="regular-text" required placeholder="VD: Momo_100" />
                        <p class="description"><?php _e('Nhập prefix để tìm các coupon cần cập nhật.', 'd-coupons'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="product_id"><?php _e('Product ID:', 'd-coupons'); ?></label></th>
                    <td>
                        <input type="number" id="product_id" name="product_id"
                               value="<?php echo isset($_GET['product_id']) ? intval($_GET['product_id']) : ''; ?>"
                               class="regular-text" required min="1" />
                        <p class="description"><?php _e('Nhập ID sản phẩm WooCommerce để gán cho các coupon.', 'd-coupons'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" name="update_coupons" class="button button-primary button-large">
                    <?php _e('Cập Nhật Coupons', 'd-coupons'); ?>
                </button>
            </p>
        </form>
    </div>
</div>
