# PhoneStore

## 1. Giới thiệu

Website bán điện thoại cho thị trường Việt Nam: tìm, lọc, so sánh, chọn phiên bản (màu và dung lượng),
đặt hàng thanh toán khi nhận (COD), theo dõi đơn; cửa hàng quản lý sản phẩm, tồn kho, đơn hàng và báo cáo.

- Vai trò: khách vãng lai, khách hàng, nhân viên, admin.
- Ngôn ngữ giao diện: Tiếng Việt (mặc định), English, 日本語, 简体中文, Русский.
- Công nghệ: PHP 8.2 theo mô hình MVC tự viết, PDO, MySQL/MariaDB, HTML, CSS và JavaScript thuần.

Tài liệu kèm theo:

- [docs/01-phan-tich-va-thiet-ke.md](docs/01-phan-tich-va-thiet-ke.md): phân tích, giả định, đặc tả chức năng, ERD, ma trận quyền.
- [docs/02-kiem-thu-va-tien-do.md](docs/02-kiem-thu-va-tien-do.md): kết quả kiểm thử và trạng thái từng chức năng.

## 2. Yêu cầu hệ thống

| Thành phần | Phiên bản | Ghi chú |
|---|---|---|
| XAMPP cho Windows | Bản có PHP 8.2 | Đã chạy với PHP 8.2.12, Apache 2.4.58 |
| MariaDB hoặc MySQL | MariaDB 10.4 của XAMPP | |
| Extension PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` | XAMPP bật sẵn. Không cần `gd`, `intl`, `zip` |
| Module Apache | `mod_rewrite`, `mod_headers` | XAMPP bật sẵn |
| Node.js | 22 trở lên | Chỉ cần khi chạy test HTTP |

## 3. Cài đặt XAMPP

1. Tải XAMPP có PHP 8.2 tại <https://www.apachefriends.org> và cài vào `C:\xampp`.
2. Đặt thư mục dự án tại `C:\xampp\htdocs\phonestore`.
3. Mở XAMPP Control Panel, bấm **Start** ở **Apache** và **MySQL**.
4. Xem cổng MySQL ở cột **Port(s)**. Nếu khác 3306 (ví dụ 3307), dùng cổng đó ở mục 5 và 6.

## 4. Apache và document root

**Chạy trên máy cá nhân:** không cần cấu hình gì. File `.htaccess` ở thư mục gốc chuyển mọi request vào `public/`,
nên `.env`, `app/`, `storage/`, `database/` không mở được từ trình duyệt.

**Máy chủ thật:** trỏ document root thẳng vào `public/`:

```apache
<VirtualHost *:443>
    ServerName shop.example.com
    DocumentRoot "/var/www/phonestore/public"
    <Directory "/var/www/phonestore/public">
        AllowOverride All
        Require all granted
    </Directory>
    # Thêm cấu hình chứng chỉ HTTPS tại đây
</VirtualHost>
```

Nếu mọi trang con trả 404 hoặc trang chủ trả 403, kiểm tra `mod_rewrite` đã bật và `AllowOverride All`.

## 5. Tạo database và import SQL

Import hai file theo đúng thứ tự:

1. `database/schema.sql`: bảng, khóa ngoại, index.
2. `database/seeds/catalog.sql`: hãng, màu, 17 sản phẩm mẫu với 110 phiên bản. Bỏ qua nếu muốn cửa hàng trống.

Cả hai file import lại được mà không tạo dữ liệu trùng.

**Cách 1: phpMyAdmin**

1. Mở <http://localhost/phpmyadmin>, chọn **New**, đặt tên `phonestore`, bảng mã `utf8mb4_unicode_ci`, bấm **Create**.
2. Chọn database `phonestore`, mở **Import**, chọn `schema.sql`, bấm **Import**. Làm lại với `catalog.sql`.

**Cách 2: PowerShell** (sửa `3306` nếu cổng khác; thêm `-p` nếu tài khoản có mật khẩu)

```powershell
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
& $mysql -h 127.0.0.1 -P 3306 -u root -e "CREATE DATABASE IF NOT EXISTS phonestore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
& $mysql -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 phonestore -e "source C:/xampp/htdocs/phonestore/database/schema.sql"
& $mysql -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 phonestore -e "source C:/xampp/htdocs/phonestore/database/seeds/catalog.sql"
```

**Dữ liệu demo (không bắt buộc, chỉ dùng để xem thử).** Lệnh sau thêm 5 tài khoản giả, các đơn hàng và đánh giá giả
trong 11 tháng, rồi in mật khẩu ngẫu nhiên ra màn hình. Lệnh từ chối chạy khi `APP_ENV=production`.
Đọc mục 14 trước nếu máy dùng Avast.

```powershell
C:\xampp\php\php.exe bin/seed.php --demo
```

## 6. Cấu hình `.env`

Chép `.env.example` thành `.env` ở thư mục gốc rồi sửa:

| Biến | Ý nghĩa |
|---|---|
| `APP_ENV` | `local` hiện chi tiết lỗi; `production` chỉ hiện trang lỗi kèm mã |
| `APP_URL` | Địa chỉ thật của website, không có `/` ở cuối. Dùng cho link trong email, canonical, sitemap |
| `APP_TIMEZONE` | Múi giờ, mặc định `Asia/Ho_Chi_Minh` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Kết nối MySQL. **`DB_PORT` phải trùng cổng ở mục 3** |
| `SESSION_IDLE_MINUTES` | Tự đăng xuất sau số phút không hoạt động |
| `LOW_STOCK_THRESHOLD` | Tồn từ mức này trở xuống được coi là sắp hết |
| `MAIL_*` | Xem mục 9 |

Biến môi trường của Apache (`SetEnv`) được ưu tiên hơn `.env`. Không đưa `.env` lên Git hoặc vào gói ZIP.

## 7. Dependency

Không có. Dự án không dùng Composer, npm hay CDN.

## 8. Tạo tài khoản Admin

Dự án không có tài khoản hay mật khẩu mặc định. Tạo Admin đầu tiên như sau:

1. Mở website, **đăng ký** một tài khoản bình thường với mật khẩu mạnh.
2. Trong phpMyAdmin, chọn database `phonestore`, mở tab **SQL** và chạy (thay email):

   ```sql
   UPDATE users SET role = 'admin', session_version = session_version + 1 WHERE email = 'ban@example.com';
   ```

3. Đăng nhập lại rồi mở `/admin`.

`session_version` tăng lên làm phiên cũ mất hiệu lực, nên quyền mới chỉ có sau khi đăng nhập lại.
Các tài khoản nhân viên và admin tiếp theo được tạo trong **Quản trị → Tài khoản**.

## 9. Gửi email (SMTP)

Email chỉ dùng cho chức năng quên mật khẩu.

- `MAIL_DRIVER=file`: ghi email vào `storage/mail/*.eml`, chỉ hoạt động khi `APP_ENV=local`. Mở file bằng một ứng dụng email để lấy link.
- `MAIL_DRIVER=smtp`: gửi thật. Điền `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` và:
  - `MAIL_PORT=587`, `MAIL_ENCRYPTION=tls` (STARTTLS), hoặc
  - `MAIL_PORT=465`, `MAIL_ENCRYPTION=ssl`.

Chứng chỉ của máy chủ mail luôn được kiểm tra. Nếu không gửi được, trang vẫn báo như bình thường để không lộ email nào đã đăng ký;
nguyên nhân nằm trong `storage/logs`. Phần mềm diệt virus có chức năng quét email có thể thay chứng chỉ và làm việc gửi thất bại.

## 10. Chạy website

Mở <http://localhost/phonestore>. Trang quản trị: <http://localhost/phonestore/admin>.

## 11. Các trang chính

| Nhóm | Địa chỉ | Ai dùng được |
|---|---|---|
| Cửa hàng | `/`, `/products`, `/products/{slug}`, `/compare`, `/cart` | Mọi người |
| Tài khoản | `/register`, `/login`, `/forgot-password`, `/reset-password` | Chưa đăng nhập |
| Mua hàng | `/checkout`, `/account`, `/account/orders`, `/account/orders/{mã đơn}` | Đã đăng nhập |
| Xử lý đơn, kho | `/admin`, `/admin/orders`, `/admin/stock` | Nhân viên, Admin |
| Quản lý | `/admin/products`, `/admin/brands`, `/admin/colors`, `/admin/reviews`, `/admin/users`, `/admin/reports`, `/admin/audit` | Admin |
| API | `GET /api/suggest?q=...` | Mọi người, có giới hạn số lần |
| SEO | `/sitemap.xml`, `/robots.txt` | Mọi người |

Danh sách đủ 69 route: [routes/web.php](routes/web.php) và [routes/api.php](routes/api.php).
Form giỏ hàng và so sánh trả JSON khi request có `Accept: application/json`.

Cấu trúc thư mục:

```text
app/            Core (router, session, database...), Middleware, Controllers, Services, Repositories
bin/            Lệnh nạp dữ liệu mẫu
bootstrap/      Khởi động ứng dụng
config/         Cấu hình; quyền theo vai trò nằm ở permissions.php
database/       schema.sql, migrations/, seeds/
docs/           Tài liệu thiết kế và kiểm thử
lang/           Bản dịch 5 ngôn ngữ
public/         Thư mục web: index.php, assets/, uploads/
resources/      View
routes/         web.php, api.php
storage/        logs/, sessions/, mail/ (Apache cần quyền ghi)
tests/          Unit/, Integration/ (PHP), Http/ (Node)
```

## 12. Chạy test

Test tự tạo database tên `phonestore_test_*` và xóa khi xong, không đụng tới database của cửa hàng.
Tài khoản MySQL trong `.env` cần quyền tạo và xóa database.

**Test PHP** (đọc mục 14 trước nếu máy dùng Avast):

```powershell
C:\xampp\php\php.exe tests/run.php              # tất cả
C:\xampp\php\php.exe tests/run.php Unit         # chỉ nhóm Unit
```

**Test HTTP**: chạy trên một Apache riêng ở cổng 8111 đến 8114, không đổi cấu hình XAMPP.

```powershell
# Cửa sổ 1 (Ctrl+C để dừng)
C:\xampp\apache\bin\httpd.exe -f C:/xampp/htdocs/phonestore/tests/apache.conf
# Cửa sổ 2, đứng tại thư mục dự án
node --test "tests/Http/*.test.mjs"
```

## 13. Backup và restore

```powershell
# Backup database. Lưu ngoài thư mục htdocs.
C:\xampp\mysql\bin\mysqldump.exe -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 --single-transaction --result-file="D:/backup/phonestore.sql" phonestore

# Restore vào một database trống
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
& $mysql -h 127.0.0.1 -P 3306 -u root -e "CREATE DATABASE phonestore_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
& $mysql -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 phonestore_restore -e "source D:/backup/phonestore.sql"
```

Kiểm tra dữ liệu trong `phonestore_restore`, sau đó đổi `DB_DATABASE` trong `.env` sang database này.
Backup thêm `public/uploads/products/` (ảnh sản phẩm) và `.env` (giữ ở nơi riêng tư). File backup chứa thông tin khách hàng.

## 14. Giới hạn đã biết

- **Avast có thể cách ly script PHP chạy bằng dòng lệnh.** Trên máy phát triển, Avast gắn nhãn `IDP.Generic` cho các file từng chạy
  bằng `php.exe`, trong đó có `public/index.php`. Khi thiếu file này, mọi trang trả 404. Nếu gặp, mở **Quarantine** trong Avast, kiểm tra
  đúng file thuộc dự án rồi tự quyết định có khôi phục và thêm ngoại lệ hay không. Website chạy qua Apache không cần `php.exe`.
- Ảnh sản phẩm là hình minh họa tự vẽ; giá và tồn kho là dữ liệu mẫu. Thông số kỹ thuật cần đối chiếu với hãng trước khi bán thật.
- Ảnh tải lên được kiểm tra loại, kích thước và đổi tên, nhưng không nén hay tạo ảnh thu nhỏ vì XAMPP này không bật `gd`.
- Trang đăng ký báo khi email đã được dùng (có giới hạn số lần thử). Trang quên mật khẩu thì không tiết lộ.
- Ngôn ngữ được nhớ theo phiên và tài khoản, không nằm trong URL, nên công cụ tìm kiếm chủ yếu thấy bản tiếng Việt.
- RAM là thông số của sản phẩm, không phải của phiên bản. Máy cùng tên khác RAM được tạo thành sản phẩm riêng.
- Chưa có phí vận chuyển, thanh toán online, hóa đơn hay thông báo đơn hàng qua email.
- Mới kiểm tra giao diện trên Microsoft Edge (Chromium).

## 15. Deploy production và checklist bảo mật

- [ ] Document root trỏ vào `public/` (mục 4).
- [ ] Có HTTPS và `APP_URL` bắt đầu bằng `https://`. Khi đó cookie phiên có cờ `Secure` và trang gửi HSTS.
- [ ] `APP_ENV=production`.
- [ ] MySQL dùng tài khoản riêng, có mật khẩu mạnh, chỉ có quyền trên database của cửa hàng:

  ```sql
  CREATE USER 'phonestore'@'localhost' IDENTIFIED BY '<mật khẩu mạnh>';
  GRANT SELECT, INSERT, UPDATE, DELETE ON phonestore.* TO 'phonestore'@'localhost';
  ```

- [ ] `MAIL_DRIVER=smtp` và đã thử gửi một email quên mật khẩu.
- [ ] `storage/` và `public/uploads/products/` ghi được bởi Apache; các thư mục khác chỉ đọc.
- [ ] Mở thử `/.env`, `/app/Core/App.php`, `/storage/logs/`, `/database/schema.sql`: tất cả phải trả 403 hoặc 404.
- [ ] Không nạp dữ liệu demo. Đã đổi giá, tồn kho và ảnh mẫu bằng dữ liệu thật.
- [ ] Không chép `tests/` và `docs/` lên máy chủ nếu không cần.
- [ ] phpMyAdmin không mở ra Internet.
- [ ] Có lịch backup database và ảnh, đã thử restore ít nhất một lần.
- [ ] Theo dõi `storage/logs/app-*.log`.
