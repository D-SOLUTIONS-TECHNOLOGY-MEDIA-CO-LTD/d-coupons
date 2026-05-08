# Cấu Trúc Mã Nguồn D-Coupons

## Cây thư mục

```
d-coupons/
├── d-coupons.php                  # Entry point, đăng ký plugin, load classes
├── readme.txt                     # WordPress plugin readme
├── assets/
│   ├── css/admin.css              # CSS cho tất cả trang admin
│   └── js/admin.js                # JS cho trang tạo voucher + export
├── includes/
│   ├── functions.php              # Helper functions dùng chung
│   ├── class-dcoupons-core.php    # Logic nghiệp vụ chính
│   ├── class-dcoupons-admin.php   # Đăng ký menu, xử lý form, enqueue assets
│   ├── class-dcoupons-ajax.php    # AJAX handlers (check product, preview format)
│   ├── class-dcoupons-export.php  # Logic export: lọc, preview, stream CSV
│   └── class-dcoupons-reconciliation.php # Logic đối chiếu: lọc, preview, stream CSV
├── templates/
│   ├── admin-main.php             # Template trang tạo voucher
│   ├── admin-update.php           # Template trang cập nhật coupon
│   ├── admin-export.php           # Template trang export
│   ├── admin-history.php          # Template trang lịch sử
│   ├── admin-reconciliation.php   # Template trang đối chiếu đơn
│   └── dashboard-widget.php       # Template widget thống kê
└── docs/
    ├── huong-dan-su-dung.md       # Hướng dẫn sử dụng
    └── cau-truc-ma-nguon.md       # File này
```

## Các class chính

### DCoupons_Plugin (`d-coupons.php`)
- Singleton, entry point
- Kiểm tra WooCommerce, load dependencies, khởi tạo classes
- Tạo database table `wp_dcoupons_history` khi activate

### DCoupons_Core (`class-dcoupons-core.php`)
- `create_bulk_coupons()` — Tạo voucher hàng loạt theo configs
- `update_existing_coupons()` — Gán sản phẩm cho coupon theo prefix
- `export_to_csv()` — Xuất CSV sau khi tạo (lưu file vào uploads)
- `dashboard_widget_content()` — Thống kê cho widget
- Đăng ký custom columns, bulk actions trên WooCommerce Coupons list

### DCoupons_Admin (`class-dcoupons-admin.php`)
- Đăng ký 4 submenu pages dưới WooCommerce
- Enqueue CSS/JS, localize script
- Xử lý form submission (tạo + cập nhật)
- Query lịch sử từ database

### DCoupons_Ajax (`class-dcoupons-ajax.php`)
- `check_product` — Kiểm tra Product ID có tồn tại
- `preview_format` — Preview format mã voucher

### DCoupons_Export (`class-dcoupons-export.php`)
- `get_filtered_coupons()` — Query coupon theo bộ lọc (ngày, batch, prefix, trạng thái)
- `get_available_batches()` — Lấy danh sách batch đã tạo
- `ajax_preview()` — AJAX trả về count + 5 mẫu
- `handle_csv_download()` — Stream CSV trực tiếp qua `php://output`

### DCoupons_Reconciliation (`class-dcoupons-reconciliation.php`)
- `query_usage()` — Query lần sử dụng coupon trong đơn hàng (hỗ trợ HPOS + legacy)
- `build_row()` — Xây dựng dòng dữ liệu CSV từ WC_Order và WC_Coupon
- `ajax_preview()` — AJAX trả về count + 5 mẫu đối chiếu
- `handle_csv_download()` — Stream CSV chi tiết 1 coupon = 1 dòng trực tiếp

## Database

### Table: `wp_dcoupons_history`

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| id | mediumint | Primary key |
| batch_id | varchar(50) | Mã batch (YYYY-MM-DD_HH-MM-SS) |
| coupon_count | int | Số voucher trong batch |
| configs | longtext | JSON cấu hình đã dùng |
| created_by | bigint | User ID người tạo |
| created_at | datetime | Thời gian tạo |

### Post meta (trên shop_coupon)

| Key | Mô tả |
|-----|-------|
| `_dcoupons_created` | Thời gian tạo bởi D-Coupons |
| `_dcoupons_batch` | Batch ID |
| `_dcoupons_config_index` | Index cấu hình trong batch |

## Hooks & Filters

| Hook | Loại | Mô tả |
|------|------|-------|
| `dcoupons_max_coupons_per_batch` | filter | Giới hạn voucher/batch (mặc định: 1000) |
| `dcoupons_rate_limit_interval` | filter | Thời gian rate limit giây (mặc định: 30) |
