# Deploy ec-events lên InfinityFree (PHP + MySQL miễn phí)

Không sửa code. Chỉ cần upload thư mục `ec-events`, import database và điền `config.php` trên host.

## 1. Tạo hosting
1. Đăng ký tài khoản tại https://www.infinityfree.com.
2. **Create Account** → chọn subdomain miễn phí, ví dụ `eventclubofbuv.infinityfreeapp.com`.
3. Vào **Control Panel** của account vừa tạo.

## 2. Tạo database
1. Control Panel → **MySQL Databases** → tạo database tên `ec_events`.
2. Ghi lại 4 thông tin hiện ra:
   - MySQL Host Name (dạng `sqlXXX.infinityfree.com`)
   - MySQL DB Name (dạng `if0_XXXXXXXX_ec_events`)
   - MySQL User Name (dạng `if0_XXXXXXXX`)
   - MySQL Password (= mật khẩu hosting, xem ở **Account → Show password**)
3. Bấm **phpMyAdmin** cạnh database đó → tab **Import** → chọn file
   `deploy/database_hosting.sql` → **Go**.
   (Không dùng `ec-events/database.sql`: file đó tự tạo database `ec_events`, host miễn phí không cho phép.)
   Import xong phải thấy 4 bảng: users, events, shifts, bookings.

## 3. Upload code
1. Control Panel → **File Manager** → mở thư mục `htdocs`.
2. Xoá file mặc định trong `htdocs` (ví dụ `index2.html`).
3. Upload **các file bên trong** `ec-events/` vào thẳng `htdocs`
   (`index.php`, `login.php`, `config.php`, ...). Không cần upload `database.sql`.

## 4. Sửa config.php trên host
Mở `htdocs/config.php` trong File Manager, sửa 4 dòng theo thông tin ở bước 2:

```php
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_NAME', 'if0_XXXXXXXX_ec_events');
define('DB_USER', 'if0_XXXXXXXX');
define('DB_PASS', 'mật khẩu hosting');
```

Giữ nguyên `DB_PORT` 3306. **Chỉ sửa trên host, không sửa file trong repo và không commit mật khẩu.**

## 5. Kiểm tra
Mở `http://<subdomain>/` (subdomain mới có thể mất vài phút đến vài giờ mới truy cập được; HTTPS miễn phí bật thêm ở mục **SSL Certificates**).

- Đăng nhập `DEMO001` / `Demo@2026` → thấy Available events, có Spring Concert Ushers (Registered).
- Đăng nhập `DEMO004` → Spring Concert Ushers bị ẩn; đăng ký Welcome Fair Crew → số chỗ giảm.
- `Set your password` với `DEMO007` → đăng nhập được và được chào bằng tên.

Lưu ý: InfinityFree chặn truy cập không qua trình duyệt, nên `tests/run_tests.sh` chỉ chạy được trên máy (localhost), không chạy được với site đã deploy.
