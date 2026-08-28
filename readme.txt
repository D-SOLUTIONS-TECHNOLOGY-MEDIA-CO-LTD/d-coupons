=== D-Coupons ===
Contributors: buithucdong
Link: https://d-solutions.vn
Tags: woocommerce, coupons, voucher, bulk, discount, export
Requires at least: 5.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.2.1
WC requires at least: 5.0
WC tested up to: 9.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Hệ thống tạo và quản lý voucher WooCommerce tự động với khả năng tùy biến cao.

== Description ==

D-Coupons là plugin giúp tạo hàng loạt mã voucher (coupon) cho WooCommerce nhanh chóng với khả năng lọc, export và quản lý toàn diện.

= Tính năng chính =

* **Tạo bulk coupons** — Tạo hàng trăm, hàng nghìn voucher chỉ trong vài click
* **Nhiều cấu hình cùng lúc** — Tạo nhiều nhóm voucher với prefix, giá trị, loại giảm giá khác nhau trong 1 lần
* **Gán sản phẩm tự động** — Gán voucher cho sản phẩm cụ thể ngay khi tạo
* **Cập nhật coupon hàng loạt** — Gán sản phẩm cho các coupon đã tồn tại theo prefix
* **Export CSV nâng cao** — Lọc theo ngày, batch, prefix, trạng thái rồi xuất CSV
* **Lịch sử tạo coupon** — Xem lại toàn bộ lịch sử tạo voucher với phân trang
* **Dashboard widget** — Thống kê nhanh ngay trên trang chính WordPress
* **Coupon độc quyền theo sản phẩm** — Voucher CHỈ áp dụng khi giỏ hàng chỉ chứa đúng 1 sản phẩm (không kèm sản phẩm/combo khác); hữu ích cho campaign trợ giá ship theo từng sản phẩm
* **Real-time preview** — Xem trước format mã voucher trước khi tạo
* **AJAX validation** — Kiểm tra sản phẩm tồn tại ngay khi nhập ID
* **Rate limiting** — Bảo vệ chống tạo liên tục không kiểm soát
* **HPOS compatible** — Tương thích WooCommerce High-Performance Order Storage
* **Export an toàn** — Tải CSV qua stream có nonce, không ghi file công khai; chống CSV injection

= Yêu cầu =

* WordPress 5.0+
* WooCommerce 5.0+
* PHP 7.4+

== Installation ==

1. Tải về file plugin (ZIP)
2. Vào WordPress Admin > Plugins > Add New > Upload Plugin
3. Chọn file ZIP và nhấn "Install Now"
4. Kích hoạt plugin
5. Vào WooCommerce > D-Coupons để bắt đầu

== Frequently Asked Questions ==

= Tương thích với WooCommerce HPOS không? =

Có. D-Coupons khai báo tương thích HPOS.

= Tạo được bao nhiêu voucher 1 lần? =

Mặc định tối đa 1000 voucher/batch. Tùy chỉnh qua filter:
`add_filter('dcoupons_max_coupons_per_batch', function() { return 2000; });`

= Mã voucher có bị trùng không? =

Không. Plugin kiểm tra trùng lặp tối đa 10 lần trước khi tạo mỗi mã.

= Export CSV bị lỗi font tiếng Việt trên Excel? =

Không. File CSV có UTF-8 BOM nên Excel hiển thị đúng tiếng Việt.

= Rate limit bao lâu? =

Mặc định 30 giây giữa các lần tạo batch. Tùy chỉnh:
`add_filter('dcoupons_rate_limit_interval', function() { return 60; });`

== Changelog ==

= 1.2.1 =
* Làm rõ nhãn loại giảm giá khi tạo coupon: phân biệt "/ đơn" (giảm cố định 1 lần, KHÔNG nhân số lượng) và "/ mỗi SP" (nhân mức giảm theo số lượng sản phẩm) — tránh chọn nhầm fixed_product cho voucher đáng lẽ giảm 1 lần/đơn
* Thêm ghi chú hướng dẫn dưới ô chọn loại giảm giá (vd voucher SIM 20k/đơn nên chọn loại "/ đơn")

= 1.2.0 =
* Thêm coupon độc quyền theo sản phẩm: voucher chỉ áp dụng khi giỏ hàng chỉ chứa đúng sản phẩm được chỉ định (không kèm sản phẩm/combo khác) — enforce qua hook woocommerce_coupon_is_valid, hoạt động cả ở giỏ hàng, đơn hàng wp-admin và REST; biến thể được quy về sản phẩm cha
* Bảo mật: export CSV chuyển sang stream có nonce + token dùng-một-lần thay vì ghi file vào thư mục công khai; chống CSV/formula injection cho toàn bộ file xuất
* Logic: validate toàn bộ cấu hình trước khi tạo coupon; thay get_page_by_title (deprecated) bằng wc_get_coupon_id_by_code và bỏ qua mã trùng thay vì tạo trùng; so khớp prefix không phân biệt hoa/thường khi cập nhật
* Độ bền: guard get_current_screen null; thêm quyền manage_woocommerce cho AJAX kiểm tra sản phẩm và preview

= 1.1.0 =
* Thêm trang Export mã coupon với bộ lọc (ngày, batch, prefix, trạng thái)
* Thêm trang Cập Nhật Coupon (gán sản phẩm theo prefix)
* Thêm trang Lịch Sử tạo coupon với phân trang
* Thêm Dashboard widget thống kê
* Sửa lỗi cấu trúc file core
* Loại bỏ emoji, sử dụng tiếng Việt có dấu
* Bảo mật: XSS fix, date validation, query limit

= 1.0.0 =
* Phiên bản đầu tiên
* Tạo bulk coupons với cấu hình tùy biến
* Export CSV sau khi tạo
* Bulk actions trên danh sách WooCommerce coupons

== Privacy Policy ==

Plugin này:
* Không thu thập dữ liệu cá nhân
* Không gửi dữ liệu ra bên ngoài website
* Chỉ lưu trữ lịch sử tạo coupon trong database WordPress
* Tương thích GDPR
