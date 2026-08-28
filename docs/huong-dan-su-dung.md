# Hướng Dẫn Sử Dụng D-Coupons v1.2.0

## Mục lục

1. [Cài đặt](#cài-đặt)
2. [Tạo Voucher](#1-tạo-voucher)
3. [Cập nhật Coupon](#2-cập-nhật-coupon)
4. [Export mã Coupon](#3-export-mã-coupon)
5. [Đối Chiếu Đơn Hàng](#4-đối-chiếu-đơn-hàng)
6. [Lịch sử tạo Coupon](#5-lịch-sử-tạo-coupon)
7. [Dashboard Widget](#6-dashboard-widget)
8. [Tùy chỉnh nâng cao](#tùy-chỉnh-nâng-cao)

---

## Cài đặt

**Yêu cầu:** WordPress 5.0+, WooCommerce 5.0+, PHP 7.4+

1. Upload thư mục `d-coupons` vào `/wp-content/plugins/`
2. Kích hoạt plugin trong WordPress Admin > Plugins
3. Menu xuất hiện tại **WooCommerce > D-Coupons**

---

## 1. Tạo Voucher

**Đường dẫn:** WooCommerce > D-Coupons

### Cài đặt chung

| Trường | Mô tả |
|--------|-------|
| Tên file xuất | Tên prefix cho file CSV được tạo tự động |
| Gán sản phẩm | Nhập Product ID để gán voucher cấu hình đầu tiên cho sản phẩm đó |

### Cấu hình Voucher

Mỗi cấu hình tạo ra một nhóm voucher riêng biệt. Nhấn **"+ Thêm Cấu Hình Voucher"** để thêm nhóm mới.

| Trường | Mô tả | Ví dụ |
|--------|-------|-------|
| Prefix | Tiền tố cho mã voucher | `Momo_100` |
| Số lượng | Số voucher cần tạo | `300` |
| Giá trị | Số tiền hoặc phần trăm giảm | `100000` |
| Loại giảm giá | Giảm cố định / phần trăm / theo sản phẩm | Giảm cố định (VNĐ) |
| Mô tả | Ghi chú nội bộ | `Voucher MoMo 100k` |
| Ngày hết hạn | Ngày voucher hết hiệu lực | `2025-12-31` |
| Số lần sử dụng/mã | Giới hạn mỗi mã dùng bao nhiêu lần (0 = không giới hạn) | `1` |
| Số lần sử dụng/user | Giới hạn mỗi người dùng bao nhiêu lần | `1` |
| Giá trị đơn hàng tối thiểu | Đơn hàng phải đạt giá trị này mới áp dụng | `0` |
| Độ dài mã ngẫu nhiên | Số ký tự ngẫu nhiên sau prefix (4-12) | `6` |
| Ký tự phân cách | Ký tự giữa prefix và mã ngẫu nhiên | `_` hoặc `-` |
| Không kết hợp | Voucher không dùng chung với voucher khác | Bật/Tắt |

### Format mã voucher

```
{Prefix}{Phân cách}{Mã ngẫu nhiên}
Momo_100_A3K9X2
```

### Quy trình

1. Điền thông tin cấu hình
2. Xem trước format mã ở cuối mỗi cấu hình
3. Nhấn **"Tạo Tất Cả Vouchers"**
4. Hệ thống tạo voucher + tự động xuất file CSV
5. Nhấn **"Download File CSV"** để tải về

---

## 2. Cập Nhật Coupon

**Đường dẫn:** WooCommerce > Cập Nhật Coupon

Dùng để gán sản phẩm cho các coupon đã tạo trước đó.

| Trường | Mô tả |
|--------|-------|
| Prefix coupon | Prefix của nhóm coupon cần cập nhật (VD: `Momo_100`) |
| Product ID | ID sản phẩm WooCommerce cần gán |

### Quy trình

1. Nhập prefix coupon
2. Nhập Product ID (hệ thống tự kiểm tra sản phẩm tồn tại)
3. Nhấn **"Cập Nhật Coupons"**
4. Hệ thống tìm tất cả coupon có prefix tương ứng và gán sản phẩm

---

## 3. Export Mã Coupon

**Đường dẫn:** WooCommerce > Export Mã

Xuất danh sách coupon đã tạo bởi D-Coupons ra file CSV với bộ lọc linh hoạt.

### Bộ lọc

| Bộ lọc | Mô tả |
|--------|-------|
| Khoảng ngày tạo | Lọc theo ngày tạo coupon (từ ngày — đến ngày) |
| Batch | Chọn batch cụ thể từ dropdown |
| Prefix | Tìm coupon theo prefix (VD: `Momo_100`) |
| Trạng thái | Tất cả / Có thể sử dụng / Đã sử dụng / Đã hết hạn / Đã hết lượt |

### Quy trình

1. Chọn bộ lọc mong muốn (có thể kết hợp nhiều bộ lọc)
2. Nhấn **"Xem trước"** để xem số lượng và mẫu 5 coupon đầu tiên
3. Nhấn **"Export CSV"** để tải file CSV

### Cột trong file CSV

Mã Coupon | Loại giảm giá | Giá trị | Hết hạn | Đã sử dụng | Giới hạn | Trạng thái | Batch | Ngày tạo

---

## 4. Đối Chiếu Đơn Hàng

**Đường dẫn:** WooCommerce > Đối Chiếu Đơn

Xuất chi tiết lần sử dụng coupon trong từng đơn hàng, với thông tin đầy đủ: số tiền giảm giá thực tế, thông tin khách hàng, trạng thái đơn hàng.

### Bộ lọc

| Bộ lọc | Mô tả |
|--------|-------|
| Loại ngày | Ngày đặt hàng (mặc định) hoặc ngày tạo coupon |
| Khoảng ngày | Lọc theo ngày tạo hoặc ngày sử dụng (từ ngày — đến ngày) |
| Prefix | Tìm coupon theo prefix (VD: `Momo_100`) |
| Trạng thái | Tất cả / Có thể sử dụng / Đã sử dụng / Đã hết hạn / Đã hết lượt |

### Quy trình

1. Chọn bộ lọc mong muốn
2. Nhấn **"Xem trước"** để xem số lượng và mẫu 5 dòng đầu tiên
3. Nhấn **"Export CSV"** để tải file CSV

### Cột trong file CSV (12 cột)

Mã Coupon | Loại giảm giá | Giá trị coupon | Mã đơn hàng | Ngày đặt hàng | Tổng đơn hàng | Số tiền giảm | Tên khách hàng | Email khách hàng | Trạng thái đơn | Batch | Trạng thái coupon

**Lưu ý:** Mỗi dòng = 1 lần sử dụng 1 coupon trong 1 đơn hàng. Nếu 1 đơn hàng dùng 2 coupon, sẽ có 2 dòng cho đơn hàng đó.

---

## 5. Lịch Sử Tạo Coupon

**Đường dẫn:** WooCommerce > Lịch Sử

Hiển thị bảng lịch sử tất cả các lần tạo voucher.

| Cột | Mô tả |
|-----|-------|
| Batch ID | Mã định danh batch (format: `YYYY-MM-DD_HH-MM-SS`) |
| Số lượng | Tổng số voucher đã tạo trong batch |
| Người tạo | Tài khoản WordPress đã tạo |
| Ngày tạo | Thời gian tạo batch |
| Cấu hình | Tóm tắt các prefix và số lượng |

Có phân trang khi số lượng bản ghi lớn (20 bản ghi/trang).

---

## 6. Dashboard Widget

Widget "D-Coupons Thống Kê" hiển thị trên trang chính WordPress Admin (Dashboard):

- **Tổng số coupon** — Tổng coupon đã tạo bởi D-Coupons
- **Đã sử dụng** — Số coupon đã có người dùng
- **Tỷ lệ sử dụng** — Phần trăm coupon đã dùng
- **Batch gần đây** — 5 batch tạo gần nhất
- Nút truy cập nhanh đến Tạo Voucher và Export

---

## Tùy chỉnh nâng cao

### Filters có sẵn

```php
// Thay đổi giới hạn voucher/batch (mặc định: 1000)
add_filter('dcoupons_max_coupons_per_batch', function() {
    return 2000;
});

// Thay đổi thời gian rate limit (mặc định: 30 giây)
add_filter('dcoupons_rate_limit_interval', function() {
    return 60;
});
```

### Bulk Actions trên WooCommerce Coupons

Tại WooCommerce > Coupons, D-Coupons thêm 2 bulk actions:

- **Gán cho sản phẩm (D-Coupons)** — Chuyển sang trang cập nhật với các coupon đã chọn
- **Xuất CSV đã chọn (D-Coupons)** — Xuất file CSV cho các coupon đã tick chọn

### Cột tùy chỉnh

D-Coupons thêm cột **"D-Coupons Info"** vào bảng danh sách WooCommerce Coupons, hiển thị:

- Nhãn D-Coupons (phân biệt coupon tạo bởi plugin)
- Ngày tạo
- Batch ID

---

## Hỗ trợ

- Website: https://d-solutions.vn
- Tác giả: Bui Thuc Dong
