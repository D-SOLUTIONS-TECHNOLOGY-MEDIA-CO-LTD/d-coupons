<?php
if (!defined('ABSPATH')) exit;
?>
<div class="wrap">
    <h1><?php _e('Cap Nhat Ma Coupon', 'd-coupons'); ?></h1>

    <div class="dcoupons-card">
        <h2><?php _e('Gan san pham cho coupon da ton tai', 'd-coupons'); ?></h2>
        <p class="description"><?php _e('Nhap prefix coupon va Product ID de gan san pham cho tat ca coupon co prefix tuong ung.', 'd-coupons'); ?></p>

        <form method="post">
            <?php wp_nonce_field('update_existing_coupons'); ?>

            <table class="form-table">
                <tr>
                    <th><label for="coupon_prefix"><?php _e('Prefix coupon:', 'd-coupons'); ?></label></th>
                    <td>
                        <input type="text" id="coupon_prefix" name="coupon_prefix"
                               value="<?php echo isset($_GET['coupon_prefix']) ? esc_attr($_GET['coupon_prefix']) : ''; ?>"
                               class="regular-text" required placeholder="VD: Momo_100" />
                        <p class="description"><?php _e('Nhap prefix de tim cac coupon can cap nhat.', 'd-coupons'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="product_id"><?php _e('Product ID:', 'd-coupons'); ?></label></th>
                    <td>
                        <input type="number" id="product_id" name="product_id"
                               value="<?php echo isset($_GET['product_id']) ? intval($_GET['product_id']) : ''; ?>"
                               class="regular-text" required min="1" />
                        <p class="description"><?php _e('Nhap ID san pham WooCommerce de gan cho cac coupon.', 'd-coupons'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" name="update_coupons" class="button button-primary button-large">
                    <?php _e('Cap Nhat Coupons', 'd-coupons'); ?>
                </button>
            </p>
        </form>
    </div>
</div>
