# Báo cáo Tiến độ Đồ án - Tuần 04

## 1. Thông tin sinh viên
* **Họ và tên:** Phùng Văn Đức
* **Mã lớp:** DX23TT13
* **Tên đồ án:** Website Đặt Sân Bóng Mini
* **Giảng viên hướng dẫn:** Nguyễn Nhứt Lam
* **Giai đoạn:** 07/12/2026 – 13/12/2026 (cập nhật đến 11/12/2026)

## 2. Công việc đã thực hiện trong tuần
* [x] Sửa luồng hoàn tồn kho khi giữ chỗ web hết hạn và trả áo thuê sau trận; ghi nhận biến động và chống hoàn kho lặp.
* [x] Bổ sung kiểm tra số điện thoại, mốc đặt trước tối thiểu 30 phút, giới hạn đặt trước ba tháng và chặn chuyển sân sang bảo trì khi còn lịch tương lai.
* [x] Cấu hình thời hạn token Sanctum mặc định 7 ngày.
* [x] Bổ sung kiểm thử PHPUnit hồi quy cho các luồng tồn kho và quy tắc đặt sân.
* [x] Trao đổi, rà soát kết quả và cập nhật log kiểm thử trong `kiemthu_ketqua/2026-12-10/`.

## 3. Kết quả kiểm thử
* PHPUnit 11.5.58 trên PHP 8.4.27: 28/28 test, 138 assertions, 0 lỗi, 0 thất bại và 0 bỏ qua; log tại `kiemthu_ketqua/2026-12-10/phpunit.log`.
* JavaScript ngày 09/12/2026: 33/33 ca đạt; log trong `kiemthu_ketqua/2026-12-09/`.
* Kiểm thử tích hợp MySQL ngày 10/12/2026: 17/17 ca đạt theo `kiemthu_ketqua/2026-12-10/kiemthu.log`.

## 4. Kế hoạch công việc cho tuần tiếp theo
* [ ] Bắt đầu viết báo cáo đồ án theo đề cương và tiến độ thực tế.
* [ ] Rà soát các chương, hình, bảng và trích dẫn để thống nhất với mã nguồn.
* [ ] Chạy lại kiểm thử nếu có thay đổi mã nguồn.

## 5. Khó khăn / Vướng mắc
* Một số controller còn nhiều trách nhiệm và một số component Vue khó đọc; cần cải thiện mà không làm thay đổi hành vi đã kiểm thử.
