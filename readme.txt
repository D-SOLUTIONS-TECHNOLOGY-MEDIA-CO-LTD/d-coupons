=== D-Coupons ===
Contributors: buithucdong
Link: https://d-solutions.vn
Tags: woocommerce, coupons, voucher, bulk, discount
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
WC requires at least: 5.0
WC tested up to: 8.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Hệ thống tạo và quản lý voucher WooCommerce tự động với khả năng tùy biến cao.

== Description ==

D-Coupons là một plugin mạnh mẽ giúp bạn tạo hàng loạt voucher (coupon) cho WooCommerce một cách nhanh chóng và hiệu quả.

= Tính năng chính =

* **Tạo bulk coupons:** Tạo hàng trăm, hàng nghìn voucher chỉ trong vài click
* **Tùy biến hoàn toàn:** Điều chỉnh mọi thông số của voucher
* **Gán sản phẩm tự động:** Tự động gán voucher cho sản phẩm cụ thể
* **Export CSV:** Xuất danh sách voucher ra file CSV
* **Quản lý dễ dàng:** Giao diện thân thiện, dễ sử dụng
* **Thống kê chi tiết:** Dashboard widget hiển thị thống kê sử dụng

= Tính năng nâng cao =

* Multiple configurations trong 1 lần tạo
* Real-time preview format mã voucher
* AJAX validation sản phẩm
* Bulk actions cho coupons hiện có
* Rate limiting bảo mật
* Debug mode hỗ trợ troubleshooting

= Yêu cầu =

* WordPress 5.0+
* WooCommerce 5.0+
* PHP 7.4+

== Installation ==

= Cài đặt tự động =

1. Đăng nhập vào WordPress admin
2. Vào Plugins > Add New
3. Tìm kiếm "D-Coupons"
4. Click "Install Now" và "Activate"

= Cài đặt thủ công =

1. Tải về file plugin
2. Giải nén và upload thư mục `d-coupons` vào `/wp-content/plugins/`
3. Kích hoạt plugin trong WordPress admin
4. Vào WooCommerce > D-Coupons để bắt đầu sử dụng

== Frequently Asked Questions ==

= Plugin có tương thích với WooCommerce HPOS không? =

Có, D-Coupons hoàn toàn tương thích với WooCommerce High-Performance Order Storage (HPOS).

= Có thể tạo bao nhiêu voucher trong 1 lần? =

Mặc định giới hạn 1000 voucher/lần để đảm bảo performance. Có thể điều chỉnh qua filter `dcoupons_max_coupons_per_batch`.

= Plugin có hỗ trợ đa ngôn ngữ không? =

Có, plugin hỗ trợ đa ngôn ngữ và đã bao gồm bản dịch tiếng Việt.

= Voucher được tạo có unique không? =

Có, plugin đảm bảo tất cả mã voucher được tạo là duy nhất (unique).

== Screenshots ==

1. Giao diện tạo bulk coupons
2. Cấu hình chi tiết voucher
3. Dashboard widget thống kê
4. Danh sách coupons với thông tin D-Coupons
5. Trang cập nhật coupons hiện có

== Changelog ==

= 1.0.0 =
* Phiên bản đầu tiên
* Tạo bulk coupons với cấu hình tùy biến
* Gán sản phẩm tự động
* Export CSV
* Dashboard widget thống kê
* AJAX validation
* Bulk actions
* Hỗ trợ HPOS

== Upgrade Notice ==

= 1.0.0 =
Phiên bản đầu tiên của D-Coupons. Khuyến nghị cài đặt để trải nghiệm tính năng tạo voucher hàng loạt mạnh mẽ.

== Support ==

Để được hỗ trợ, vui lòng:

* Tạo ticket tại: https://d-solutions.vn
* Email: support@d-solutions.vn
* Hoặc tạo issue trên GitHub repository

== Contributing ==

Plugin này được phát triển mở. Bạn có thể đóng góp tại:
https://github.com/buithucdong/d-coupons

== Privacy Policy ==

Plugin này:
* Không thu thập dữ liệu cá nhân
* Không gửi dữ liệu ra ngoài website
* Chỉ lưu trữ thông tin cần thiết trong database WordPress
* Tương thích với GDPR
