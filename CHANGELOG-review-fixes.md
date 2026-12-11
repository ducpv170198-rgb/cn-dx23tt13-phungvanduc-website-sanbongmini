# Sửa theo phiếu chấm ngày 09/12/2026

- Chuẩn hóa mã chuyển khoản VietQR theo mã đơn.
- Kiểm tra số điện thoại, mốc 30 phút và khoảng ngày đặt lẻ trên API.
- Từ chối xác nhận đơn đã đến giờ bắt đầu và đóng sân khi còn lịch tương lai.
- Thêm hạn giữ chỗ mặc định 30 phút cho đơn web cùng lệnh Scheduler hủy đơn quá hạn chưa có giao dịch.
- Hoàn lại tồn kho các dịch vụ có quản lý khi giữ chỗ web hết hạn; ghi movement `hold_expire` và đánh dấu `stock_restored_at` trong cùng giao dịch.
- Hoàn lại riêng áo thuê sau trận; không hoàn đồ tiêu hao; ghi movement `match_return` và dùng `jersey_returned_at` để chống hoàn lặp.
- Bổ sung ba kiểm thử PHPUnit hồi quy cho hết hạn giữ chỗ, trận đã thanh toán và trận chưa thanh toán.
- Bổ sung hai kiểm thử PHPUnit cho định dạng điện thoại/mốc 30 phút/giới hạn ba tháng và chặn chuyển sân sang bảo trì khi còn lịch tương lai.
- Đặt hạn token Sanctum mặc định 7 ngày (`SANCTUM_EXPIRATION=10080`).
- Chạy lại bộ frontend ngày 09/12/2026: 33/33 ca đạt; lưu log trong `kiemthu_ketqua/2026-12-09/`.
- Báo cáo ghi nhận rõ ảnh khôi phục từ hồ sơ cũ và ảnh trình duyệt mới, đồng thời sửa diễn giải TC22 và các chỗ mô tả không khớp.

Ngày 10/12/2026, PHPUnit 11.5.58 trên PHP 8.4.27 chạy đủ 28/28 test, 138 assertions, 0 errors, 0 failures, 0 skipped. Log: `kiemthu_ketqua/2026-12-10/phpunit.log`; kết quả JUnit: `kiemthu_ketqua/2026-12-10/phpunit-junit.xml`. TC31–TC35 đều thuộc bộ chạy này và đạt. Ngày 10/12/2026, `kiemthu.php` đạt 17/17 kịch bản trên Windows/Laragon, PHP 8.4.27 và MySQL 8.0.30, qua Laravel HTTP kernel bằng các PHP process độc lập. Log và JSON kết quả: `kiemthu_ketqua/2026-12-10/kiemthu.log` và `ketqua.json`. SHA-256 của script trong JSON khớp với `kiemthu.php` trong gói. Lần thử trước đó dừng vì thiếu `.env`, được lưu riêng tại `kiemthu_ketqua/2026-12-10/kiemthu-setup-attempt.log`. Log ở thư mục gốc ngày 30/11 là hồ sơ lịch sử của bản mã cũ.

## 11/12/2026

- Chuẩn hóa xuống dòng trong template của `AdminPage.vue`, `ServiceManagement.vue`, `BookingPage.vue`, `MyBookingsPage.vue`, `AccountPage.vue` và `FriendlyPage.vue`; không thay đổi logic giao diện.
