# Website đặt sân bóng đá mini

Đồ án thực tập chuyên ngành – Khoa Kỹ thuật và Công nghệ, Trường Đại học Trà Vinh.

| | |
|---|---|
| Sinh viên | Phùng Văn Đức – MSSV 170123795 – Lớp DX23TT13 (khóa 2023–2027) |
| Giảng viên hướng dẫn | TS. Nguyễn Nhứt Lam |
| Thời gian thực hiện | 15/11/2026 – 03/01/2027 |

## Giới thiệu

Khách có thể xem lịch sân 5 người và 7 người theo ô 30 phút, chọn giờ, nhận báo giá và đặt thêm nước uống hoặc áo thi đấu. Thành viên có thể quản lý đơn cá nhân và tìm đối giao hữu. Nhân viên quản lý lịch, tiền cọc, hóa đơn, tồn kho, doanh thu và tỉ lệ lấp đầy.

**Mã nguồn Laravel 12 và Vue 3 nằm trong [src/](src/).** Chạy các lệnh Composer, npm, Artisan và kiểm thử tại thư mục này, nơi chứa `artisan`, `composer.json` và `package.json`.

## Cài đặt trên Windows với Laragon

Cần Git, PHP 8.4.1 trở lên thuộc dòng 8.x với `pdo_mysql`, Composer 2, MySQL 8 và Node.js kèm npm. Có thể dùng Node.js 22 hoặc 24. Giao diện được đóng gói bằng Vite. Xem [composer.json](src/composer.json) và [package.json](src/package.json) để kiểm tra các thư viện.

### 1. Tải mã nguồn

Khởi động MySQL trong Laragon. Mở PowerShell tại thư mục muốn lưu dự án và chạy các lệnh sau.

```powershell
git clone https://github.com/ducpv170198-rgb/cn-dx23tt13-phungvanduc-website-sanbongmini.git sanbong-mini
Set-Location .\sanbong-mini\src
php -v
composer --version
node -v
```

Nếu đã có mã nguồn, mở PowerShell tại thư mục chứa `artisan` và tiếp tục từ bước 2.

### 2. Tạo cơ sở dữ liệu và cấu hình

Trong HeidiSQL hoặc MySQL, dùng hai cơ sở dữ liệu riêng cho ứng dụng và PHPUnit.

```sql
CREATE DATABASE IF NOT EXISTS sanbong_mini CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS sanbong_mini_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Quay lại PowerShell. Tạo các thư mục Laravel cần khi cài mới và sao chép cấu hình mẫu nếu chưa có tệp cấu hình.

```powershell
New-Item -ItemType Directory -Force -Path bootstrap/cache, storage/framework/cache/data, storage/framework/sessions, storage/framework/views, storage/logs | Out-Null
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (!(Test-Path .env.testing)) { Copy-Item .env.testing.example .env.testing }
```

Điền thông tin MySQL cục bộ trong cả hai tệp. Giữ mật khẩu và khóa ứng dụng trên máy cá nhân.

| Biến | `.env` | `.env.testing` |
|---|---|---|
| `APP_ENV` | `local` | `testing` |
| `APP_URL` | `http://127.0.0.1:8000` | `http://localhost` |
| `DB_CONNECTION` | `mysql` | `mysql` |
| `DB_HOST` | `127.0.0.1` | `127.0.0.1` |
| `DB_PORT` | `3306` hoặc cổng đang dùng | Cùng cổng MySQL |
| `DB_DATABASE` | `sanbong_mini` | `sanbong_mini_test` |
| `DB_USERNAME`, `DB_PASSWORD` | Tài khoản MySQL cục bộ | Tài khoản có quyền trên CSDL kiểm thử |
| `MAIL_MAILER` | `log` để chạy thử không gửi thư | `array` |
| `QUEUE_CONNECTION` | `sync` | `sync` |

### 3. Cài thư viện và nạp dữ liệu mẫu

```powershell
composer install
npm ci
npm run build
php artisan config:clear
```

Chỉ tạo khóa cho tệp còn trống `APP_KEY`. Nếu đã có khóa, giữ nguyên khóa đó.

```powershell
if (Select-String -Path .env -Pattern '^APP_KEY=\s*$' -Quiet) { php artisan key:generate }
if (Select-String -Path .env.testing -Pattern '^APP_KEY=\s*$' -Quiet) { php artisan key:generate --env=testing }
php artisan migrate
php artisan db:seed --class=SanBongMiniSeeder
php artisan sanbong:create-admin admin@example.com
```

[SanBongMiniSeeder](src/database/seeders/SanBongMiniSeeder.php) tạo Sân 5A, Sân 5B, Sân 7A, bảng giá và ba dịch vụ. Chỉ chạy trên dữ liệu mẫu vì chạy lại có thể đặt lại giá và tồn kho. Lệnh `php artisan migrate --seed` mặc định gọi [DatabaseSeeder](src/database/seeders/DatabaseSeeder.php), chỉ tạo người dùng thử.

Thay `admin@example.com` bằng email quản trị của bạn và nhập mật khẩu tối thiểu 12 ký tự. Nếu email đã tồn tại, [lệnh tạo quản trị viên](src/app/Console/Commands/CreateAdminUser.php) sẽ đổi mật khẩu và cấp quyền quản trị cho tài khoản đó.

### 4. Chạy và kiểm tra nhanh

```powershell
php artisan serve
```

Mở [trang đặt sân](http://127.0.0.1:8000/app/dat-san), [tài khoản](http://127.0.0.1:8000/app/tai-khoan) hoặc [trang quản trị](http://127.0.0.1:8000/app/quan-tri). Để kiểm tra báo giá, chọn Sân 5A vào ngày sắp tới còn trống từ 16:30 đến 18:00, không chọn dịch vụ.

| Loại ngày | 16:30–17:00 | 17:00–18:00 | Tổng tiền sân |
|---|---:|---:|---:|
| Thứ Hai đến thứ Sáu | 90.000 đ | 240.000 đ | **330.000 đ** |
| Thứ Bảy, Chủ nhật | 110.000 đ | 280.000 đ | **390.000 đ** |

Mở cửa sổ PowerShell thứ hai tại `src/` và chạy `php artisan schedule:work` để xử lý giữ chỗ hết hạn, hoàn tất đơn đủ điều kiện và nhắc lịch mỗi phút. Nếu chuyển sang hàng đợi bất đồng bộ, chạy thêm `php artisan queue:work` ở cửa sổ riêng.

Khi dùng Apache của Laragon, chỉnh cả `DocumentRoot` và `<Directory>` trong [mẫu VirtualHost](src/LARAGON_VHOST.conf.example) thành đường dẫn tới `src/public`, ví dụ `C:/laragon/www/sanbong-mini/src/public`. Đặt `APP_URL=http://sanbong-mini.test` nếu dùng tên miền trong mẫu.

## Cấu hình VietQR và email

Các giá trị mặc định trong [cấu hình thanh toán](src/config/fieldly_payment.php) yêu cầu cọc 100.000 đồng từ mức hóa đơn 500.000 đồng. Để tạo mã chuyển khoản, điền thông tin người nhận vào `.env`.

```dotenv
FIELDLY_BANK_BIN=
FIELDLY_BANK_ACCOUNT=
FIELDLY_BANK_ACCOUNT_NAME=
FIELDLY_DEPOSIT_THRESHOLD_VND=500000
FIELDLY_DEPOSIT_AMOUNT_VND=100000
```

Khi thiếu cấu hình hợp lệ, thao tác tạo đơn có thể trả về thông báo thay cho mã QR. Nhân viên xác nhận tiền thực nhận thủ công. Hệ thống chưa tự đối soát ngân hàng.

Để gửi thư thật, đổi `MAIL_MAILER` sang `smtp` và cấu hình các biến `MAIL_*` theo máy chủ thư. Sau khi thay đổi cấu hình, chạy `php artisan config:clear`.

## Kiểm thử

Kiểm tra lại `DB_DATABASE=sanbong_mini_test` trong `.env.testing` trước khi chạy PHPUnit. Dùng cơ sở dữ liệu thử riêng, không chứa dữ liệu vận hành.

```powershell
php artisan config:clear
php artisan migrate --env=testing
php artisan test
php artisan test --filter=BookingPricingServiceTest
npm run test:frontend
```

Lệnh có `--filter` chạy lại riêng [ca kiểm tra giá qua mốc 17:00](src/tests/Feature/BookingPricingServiceTest.php). Hai phép so sánh ngày thường và cuối tuần thuộc cùng một phương thức kiểm thử.

### Tích hợp MySQL

[kiemthu.php](src/kiemthu.php) đọc `.env`, yêu cầu MySQL cục bộ, `DB_CONNECTION=mysql`, không đặt `DB_URL` và tài khoản có quyền tạo cơ sở dữ liệu. Chạy trong `src/`.

```powershell
php kiemthu.php
```

Mỗi lượt tạo cơ sở dữ liệu `fieldly_qa_<mã_lần_chạy>` và ghi kết quả tại `kiemthu_ketqua/<mã_lần_chạy>/ketqua.json`. Cơ sở dữ liệu thử được giữ lại để đối chiếu. Phép đo sử dụng Laravel HTTP Kernel, chưa bao gồm Apache và thời gian truyền qua mạng.

### Kết quả đã ghi nhận

| Bộ kiểm thử | Kết quả | Phạm vi |
|---|---|---|
| PHPUnit | **29/29 ca đạt, 140 assertions** | Lượt chạy trên Laragon trong 17,59 giây, gồm ca tính giá |
| JavaScript | **33/33 ca đạt** | Bốn tệp kiểm thử hàm giao diện bằng Node.js |
| Tích hợp MySQL | **17/17 kịch bản đạt** | [Nhật ký ngày 10/12/2026](src/kiemthu_ketqua/2026-12-10/kiemthu.log) |

[Nhật ký PHPUnit ngày 10/12/2026](src/kiemthu_ketqua/2026-12-10/phpunit.log) ghi 28 ca và 138 assertions. Lượt chạy này diễn ra trước khi bổ sung `BookingPricingServiceTest`. Kết quả 29 ca được ghi nhận ở Hình D.1 trong báo cáo đồ án.

## Tra cứu mã nguồn

| Đường dẫn | Nội dung |
|---|---|
| [src/routes/api.php](src/routes/api.php) | 53 API, xác thực Laravel Sanctum và phân quyền |
| [src/app/Http/Controllers/Api](src/app/Http/Controllers/Api) | Đặt sân, khóa dòng sân để kiểm tra trùng lịch, thu và hoàn tiền |
| [src/app/Services](src/app/Services) | Tính giá, xử lý vòng đời đơn và thông báo |
| [src/routes/console.php](src/routes/console.php) | Các tác vụ chạy mỗi phút |
| [src/database](src/database) | Migration và dữ liệu khởi tạo |
| [src/resources/js/vue](src/resources/js/vue) | Giao diện Vue 3, Vue Router và Axios |
| [src/tests](src/tests) | Kiểm thử Laravel và JavaScript |
| [progress-report](progress-report/) | Báo cáo tiến độ hằng tuần |

## Quy ước làm việc

- Commit nhỏ theo Conventional Commits với các tiền tố `feat:`, `fix:`, `test:`, `docs:`, `refactor:`, `chore:`.
- Lưu báo cáo tiến độ theo mẫu `progress-report/tuan-XX.md`.
