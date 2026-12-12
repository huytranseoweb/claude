=== HW QR Code ===
Contributors: huytran
Requires at least: 5.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Trang tạo mã QR cho người dùng đã đăng nhập. Xuất PNG + PDF để in, lưu lại trên host kèm thông tin khách hàng.

== Tính năng ==

* Loại QR: Link/Văn bản, Danh thiếp vCard, Gọi điện, SMS, Email, Zalo.
* Sinh QR bằng bộ mã hoá PHP nội bộ – không gọi API ngoài, không cần thư viện GD/Imagick.
* PNG 300 DPI (200–4000px), PDF vector đúng kích thước in (mm) – gửi thẳng cho nhà in.
* Tuỳ chỉnh màu mã, màu nền (có kiểm tra tương phản để đảm bảo quét được), mức sửa lỗi L/M/Q/H.
* Mỗi mã được lưu: tên khách hàng, ghi chú/mã đơn, người tạo, ngày tạo, file PNG + PDF.
* Tìm lại theo tên khách, mã đơn, nội dung – ngoài frontend lẫn trong admin (menu "Mã QR").
* Chỉ người đã đăng nhập dùng được. Người dùng thường chỉ thấy mã của mình; Biên tập viên/Admin thấy tất cả.
* Xoá mã = xoá luôn file trên host.

== Cài đặt ==

1. Tải lên thư mục `hw-qr-code` vào `wp-content/plugins/` (hoặc cài file zip) và kích hoạt.
2. Tạo một trang (VD: "Tạo mã QR") và chèn shortcode: [hw_qr_generator]
   - Ẩn bảng lịch sử: [hw_qr_generator history="no"]
3. Admin cũng có thể tạo tại: Mã QR → Tạo mã QR.

File được lưu tại: wp-content/uploads/hw-qr/NĂM/THÁNG/

== Tuỳ biến cho dev ==

* `hwqr_capability` – quyền dùng trang tạo QR (mặc định `read` = mọi tài khoản đăng nhập).
  VD chỉ cho nhân viên: add_filter( 'hwqr_capability', fn() => 'edit_posts' );
* `hwqr_manager_capability` – quyền xem/xoá QR của người khác (mặc định `edit_others_posts`).
* `hwqr_defaults` – giá trị mặc định (type, px, mm, fg, bg, ecl).
* Action `hwqr_created( $post_id, $content )` – chạy sau khi tạo mã.

== Lưu ý ==

* Tên file có chuỗi ngẫu nhiên nên không đoán được, nhưng ai có link trực tiếp vẫn tải được file (như mọi file trong uploads).
* QR tĩnh: nội dung nằm trong mã, không đổi được sau khi in. Muốn đổi → tạo mã mới.
