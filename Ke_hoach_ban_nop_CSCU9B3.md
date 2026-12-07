# Kế hoạch hoàn chỉnh: website đăng ký sự kiện EC (CSCU9B3)

**Mục tiêu:** Member đăng nhập bằng Student ID và mật khẩu, xem các sự kiện còn chỗ, đăng ký, xem các sự kiện đã đăng ký và hủy khi cần. HTML thuần + PHP + MySQL, không cần CSS hay JavaScript. Toàn bộ dữ liệu là dữ liệu giả.

- Tính năng thêm cho EC (chờ thầy duyệt): [Tinh_nang_mo_rong_EC.md](Tinh_nang_mo_rong_EC.md)
- Bản gốc do ChatGPT lập: [Ke_hoach_website_EC_CSCU9B3.md](Ke_hoach_website_EC_CSCU9B3.md)

> **Tiến độ (07/12/2026):** Bước 2–9 và 11 đã xong. Code nằm trong `ec-events/`, file nộp là `ec-events.zip`. 16/16 test đạt khi chạy `tests/run_tests.sh`. HTML của từng trang trả về lưu trong `tests/evidence/`, ảnh PNG trong `tests/evidence/png/`. Máy dùng PHP 8.6 + MySQL 8.4 cài qua Homebrew (`php -S localhost:8000`) thay cho XAMPP. Còn lại: Bước 0 (Canvas, hỏi thầy), Bước 10 (deploy, không bắt buộc), Bước 12 (report), Bước 13 (nộp).

Làm lần lượt từng bước, tick `[x]` khi xong. Mỗi bước có **Xong khi**, là điều kiện phải đạt trước khi sang bước tiếp theo.

---

## Các quyết định đã chốt

| Vấn đề | Quyết định |
|---|---|
| Đơn vị giữ chỗ | **Sự kiện**, không chia ca. |
| Database | MySQL InnoDB, 3 bảng `users`, `events`, `bookings`. Không dùng Supabase vì Supabase là PostgreSQL. |
| Đăng ký trùng | Khóa chính ghép `(user_id, event_id)`. Hủy = đổi `status`. Đăng ký lại = `INSERT … ON DUPLICATE KEY UPDATE`. |
| Tranh chỗ cuối | Transaction + `SELECT … FOR UPDATE`, chỉ khóa dòng của sự kiện đó. |
| Trùng giờ | Chỉ cảnh báo, member được bấm **Confirm anyway**. |
| Hủy | Bắt buộc nhập lý do. Hủy từ 21:00 ngày liền trước sự kiện (giờ VN) thì gắn cờ `is_late`. **Không cho hủy sau khi sự kiện đã bắt đầu.** |
| Danh sách sự kiện | Chỉ hiện sự kiện **chưa diễn ra** và **còn chỗ**. Sự kiện member đã đăng ký vẫn hiện nhưng ghi **You are booked** và không có nút Sign up, để người chấm không thắc mắc vì sao sự kiện "biến mất". |
| Ngày của sự kiện mẫu | Đặt vào **tháng 3–4/2027**, để lúc thầy chấm các sự kiện vẫn chưa diễn ra (nếu không, danh sách sẽ trống). Muốn test mốc 21:00 thì tạm sửa ngày bằng SQL rồi đổi lại. |
| Username | Dùng Student ID làm username. Ghi một câu giải thích trong report. |
| Hosting | Code và test trên local (XAMPP/MAMP). Chạy thử online bằng hosting PHP + MySQL miễn phí. Bản nộp làm theo ý thầy. |

---

## Bước 0: Chuẩn bị

- [ ] Xem Canvas: deadline, giới hạn số chữ của report, rubric (nếu có), mẫu AI coversheet.
- [ ] Hỏi thầy 3 câu:
  1. Nộp ZIP + file SQL để chạy local là đủ, hay cần thêm link đã deploy?
  2. Có được làm thêm tính năng ngoài đề không (gửi kèm file mở rộng), và có được tính điểm không?
  3. Dùng Student ID làm username có được không?
- [x] Cài **XAMPP** (Windows/Mac) hoặc **MAMP** (Mac). Bật Apache và MySQL, mở `http://localhost/phpmyadmin` để kiểm tra.
- [x] Tạo thư mục `ec-events/` trong `htdocs` của XAMPP/MAMP.

**Xong khi:** mở `http://localhost/ec-events/` không báo lỗi, và phpMyAdmin chạy được.

---

## Bước 1: Chốt dữ liệu giả

**5 sự kiện.** Mỗi sự kiện được chọn để phục vụ một test case cụ thể:

| # | Tên | Thời gian | Địa điểm | Sức chứa | Dùng để test |
|---|---|---|---|---|---|
| 1 | Welcome Fair Crew | 06/03/2027 08:00–17:00 | Main Hall | 10 | Đăng ký bình thường |
| 2 | Charity Run Marshals | 13/03/2027 06:30–11:30 | Sports Field | **1** | Hai người tranh chỗ cuối |
| 3 | Spring Concert Ushers | 20/03/2027 18:00–22:00 | Auditorium | **2** (đã đủ 2 người sẵn) | Sự kiện đầy bị ẩn, hủy xong hiện lại |
| 4 | Photography Workshop Helpers | 20/03/2027 19:00–21:00 | Room B201 | 8 | Trùng giờ với sự kiện 3 |
| 5 | Year-End Gala Setup | 03/04/2027 14:00–20:00 | Rooftop | 5 | Mốc hủy 21:00 (tạm sửa ngày khi test) |

**6 tài khoản**, cùng mật khẩu demo `Demo@2026` (ghi trong README và report):

| Student ID | Họ tên | Ban | Booking sẵn |
|---|---|---|---|
| DEMO001 | Demo Member One | Operations | Sự kiện 3 |
| DEMO002 | Demo Member Two | Media | Sự kiện 3 |
| DEMO003 | Demo Member Three | Logistics | Sự kiện 1 |
| DEMO004 | Demo Member Four | PR | — |
| DEMO005 | Demo Member Five | HR | Sự kiện 3 (đã hủy, có lý do) |
| DEMO006 | Demo Member Six | Operations | — |

**Xong khi:** đã chốt bảng trên. Muốn đổi tên sự kiện cho giống EC thì đổi luôn ở bước này.

---

## Bước 2: `database.sql`

- [x] Tạo mã băm cho mật khẩu demo (chạy một lần, copy kết quả vào phần dữ liệu mẫu):

```bash
php -r "echo password_hash('Demo@2026', PASSWORD_DEFAULT), PHP_EOL;"
```

- [x] Viết schema:

```sql
CREATE DATABASE IF NOT EXISTS ec_events CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ec_events;

CREATE TABLE users (
  user_id       INT AUTO_INCREMENT PRIMARY KEY,
  student_id    VARCHAR(20)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  department    VARCHAR(50)  NOT NULL
) ENGINE=InnoDB;

CREATE TABLE events (
  event_id    INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(120) NOT NULL,
  description TEXT,
  location    VARCHAR(100) NOT NULL,
  start_at    DATETIME NOT NULL,
  end_at      DATETIME NOT NULL,
  capacity    INT NOT NULL CHECK (capacity > 0),
  posted_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE bookings (
  user_id       INT NOT NULL,
  event_id      INT NOT NULL,
  status        ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  booked_at     DATETIME NOT NULL,
  cancelled_at  DATETIME NULL,
  cancel_reason VARCHAR(255) NULL,
  is_late       TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, event_id),
  FOREIGN KEY (user_id)  REFERENCES users(user_id)   ON DELETE CASCADE,
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
  INDEX idx_event_status (event_id, status)
) ENGINE=InnoDB;
```

- [x] Thêm các lệnh `INSERT` cho 5 sự kiện, 6 user và các booking sẵn theo Bước 1.

**Xong khi:** tạo database trống, import file và thấy đủ 3 bảng, 5 sự kiện, 6 user. Sự kiện 3 có 2 booking `confirmed`.

---

## Bước 3: Cấu hình và kết nối

- [x] `config.php`: các hằng số `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `LATE_CANCEL_HOUR = 21`, và `date_default_timezone_set('Asia/Ho_Chi_Minh')`.
- [x] `db.php`: tạo kết nối PDO với `ERRMODE_EXCEPTION`, `charset=utf8mb4`, rồi chạy `SET time_zone = '+07:00'`.
- [x] `helpers.php`:
  - `e($s)`: viết tắt cho `htmlspecialchars`.
  - `csrf_token()` và `check_csrf()`: tạo token lưu trong session, kiểm tra bằng `hash_equals`.
  - `flash($msg)`: lưu thông báo vào session để hiện ở trang kế tiếp.

**Xong khi:** một trang thử `include 'db.php'` và in ra số sự kiện là 5.

---

## Bước 4: Đăng nhập (`login.php`, `logout.php`, `auth.php`)

- [x] `login.php`: form POST gồm Student ID và mật khẩu.
  - Truy vấn: `SELECT user_id, password_hash, full_name FROM users WHERE student_id = ?`
  - Đúng: `password_verify` → `session_regenerate_id(true)` → lưu `user_id` và `full_name` vào session → chuyển sang `events.php`.
  - Sai: báo "Incorrect Student ID or password", không nói rõ sai ô nào.
- [x] `auth.php`: include ở đầu mọi trang cần đăng nhập. Nếu chưa có session thì chuyển về `login.php`.
- [x] `logout.php`: xóa session rồi chuyển về `login.php`.
- [x] Mọi trang đều có thanh điều hướng: *Available events | My bookings | Log out (tên người dùng)*.

**Xong khi:** đăng nhập đúng thì vào được, sai thì báo lỗi. Mở thẳng `events.php` khi chưa đăng nhập thì bị đưa về trang login.

---

## Bước 5: Danh sách sự kiện (`events.php`)

```sql
SELECT e.event_id, e.title, e.description, e.location, e.start_at, e.end_at,
       e.capacity - (SELECT COUNT(*) FROM bookings b
                     WHERE b.event_id = e.event_id AND b.status = 'confirmed') AS places_left,
       EXISTS (SELECT 1 FROM bookings b
               WHERE b.event_id = e.event_id AND b.user_id = ? AND b.status = 'confirmed') AS is_booked
FROM events e
WHERE e.start_at > NOW()
HAVING places_left > 0
ORDER BY e.posted_at DESC;
```

- [x] Mỗi sự kiện hiện: tên, ngày giờ, địa điểm, mô tả, **X places left**.
- [x] Nếu `is_booked` thì ghi **You are booked**. Nếu không thì hiện một form POST nhỏ đến `book.php`, gồm `event_id`, CSRF token và nút **Sign up**.
- [x] Hiện thông báo flash nếu có (ví dụ "Booking confirmed").
- [x] Không còn sự kiện nào thì ghi "No events with places left."

**Xong khi:** thấy sự kiện 1, 2, 4, 5. Sự kiện 3 không hiện vì đã đầy. Số chỗ khớp với database.

---

## Bước 6: Đăng ký (`book.php`)

Thứ tự xử lý:

1. Kiểm tra đăng nhập, CSRF token, và `event_id` hợp lệ (sự kiện tồn tại và chưa diễn ra).
2. **Kiểm tra trùng giờ**, trừ khi form gửi kèm `confirm_anyway=1`:

```sql
SELECT e.title, e.start_at, e.end_at
FROM bookings b JOIN events e ON e.event_id = b.event_id
WHERE b.user_id = ? AND b.status = 'confirmed' AND e.event_id <> ?
  AND e.start_at < ? AND e.end_at > ?;      -- tham số: end_at mới, start_at mới
```

   Nếu có kết quả thì hiện trang cảnh báo, gồm tên và giờ sự kiện bị trùng, nút **Go back** và một form gửi lại kèm `confirm_anyway=1` với nút **Confirm anyway**.

3. **Transaction:**

```sql
START TRANSACTION;
SELECT capacity FROM events WHERE event_id = ? FOR UPDATE;
SELECT COUNT(*) FROM bookings WHERE event_id = ? AND status = 'confirmed';
-- nếu số booking < capacity:
INSERT INTO bookings (user_id, event_id, status, booked_at)
VALUES (?, ?, 'confirmed', NOW())
ON DUPLICATE KEY UPDATE status = 'confirmed', booked_at = NOW(),
                        cancelled_at = NULL, cancel_reason = NULL, is_late = 0;
COMMIT;            -- nếu đã hết chỗ: ROLLBACK
```

4. Thành công: flash "Booking confirmed" rồi chuyển sang `my_bookings.php`. Hết chỗ: flash "Sorry, this event has just become full" rồi chuyển về `events.php`.

**Xong khi:** đăng ký thành công thì số chỗ giảm đi 1. DEMO001 đăng ký sự kiện 4 thì thấy cảnh báo trùng với sự kiện 3, bấm **Confirm anyway** vẫn đăng ký được.

---

## Bước 7: Sự kiện đã đăng ký (`my_bookings.php`)

```sql
SELECT e.event_id, e.title, e.location, e.start_at, e.end_at
FROM bookings b JOIN events e ON e.event_id = b.event_id
WHERE b.user_id = ? AND b.status = 'confirmed'
ORDER BY e.start_at;
```

- [x] Mỗi dòng có nút **Cancel**, dẫn đến `cancel.php?event_id=…`. Sự kiện đã bắt đầu thì ẩn nút này.
- [x] Ghi chú hạn hủy đúng giờ, ví dụ "Cancel before 21:00 on 19 Mar 2027 to avoid a late cancellation".
- [x] Không có booking nào thì ghi "You have no bookings yet."

**Xong khi:** DEMO001 thấy sự kiện 3, dù sự kiện này đã đầy và không hiện trong danh sách chung.

---

## Bước 8: Hủy (`cancel.php`)

- [x] **GET:** hiện tên sự kiện, ô lý do (bắt buộc), nút **Confirm cancellation**. Nếu đã quá hạn thì cảnh báo: "This will be recorded as a late cancellation."
- [x] **POST:** kiểm tra CSRF, kiểm tra lý do không trống (dùng `trim`, tối đa 255 ký tự), kiểm tra sự kiện chưa bắt đầu, rồi chạy:

```sql
UPDATE bookings
SET status = 'cancelled', cancelled_at = NOW(), cancel_reason = ?, is_late = ?
WHERE user_id = ? AND event_id = ? AND status = 'confirmed';
```

- [x] Tính `is_late` trong PHP: hạn chót = ngày bắt đầu sự kiện trừ 1 ngày, lúc 21:00. Nếu thời điểm hiện tại ≥ hạn chót thì `is_late = 1`.
- [x] Xong thì flash "Booking cancelled" rồi chuyển về `my_bookings.php`.

**Xong khi:** lý do trống thì báo lỗi và booking vẫn giữ nguyên. DEMO001 hủy sự kiện 3 xong thì sự kiện 3 hiện lại trong danh sách với 1 chỗ trống.

---

## Bước 9: Kiểm thử

Chạy lần lượt các test dưới đây. Ghi kết quả thực tế và **chụp màn hình ngay lúc test** (kèm kết quả truy vấn database khi cần).

| ID | Kiểm tra | Cách làm | Kết quả mong đợi |
|---|---|---|---|
| T01 | Đăng nhập đúng | DEMO004 / Demo@2026 | Vào được trang Available events |
| T02 | Sai mật khẩu | DEMO004 / sai | Báo "Incorrect Student ID or password" |
| T03 | Student ID không tồn tại | XYZ999 | Báo cùng thông báo lỗi như T02 |
| T04 | Truy cập khi chưa đăng nhập | Mở thẳng `events.php` | Bị chuyển về `login.php` |
| T05 | Ẩn sự kiện đầy | Đăng nhập bất kỳ | Sự kiện 3 không hiện |
| T06 | Số chỗ đúng | So sánh với `SELECT COUNT(*)` | Khớp nhau |
| T07 | Đăng ký thành công | DEMO004 đăng ký sự kiện 1 | Số chỗ giảm từ 9 xuống 8, sự kiện có trong My bookings |
| T08 | Đăng ký trùng sự kiện | Gửi lại form đăng ký sự kiện 1 | Không tạo dòng thứ hai trong `bookings` |
| T09 | Tranh chỗ cuối | Tạm thêm `sleep(5)` sau `FOR UPDATE`. DEMO004 và DEMO006 (hai trình duyệt khác nhau) cùng đăng ký sự kiện 2 | Một người được xác nhận, người kia thấy "just become full". DB chỉ có 1 booking |
| T10 | Cảnh báo trùng giờ | DEMO001 đăng ký sự kiện 4 | Thấy cảnh báo. **Confirm anyway** vẫn đăng ký được |
| T11 | Hủy không có lý do | Để trống ô lý do | Báo lỗi, booking vẫn còn |
| T12 | Hủy thành công | DEMO001 hủy sự kiện 3 | Sự kiện 3 hiện lại với 1 chỗ. DB có `status='cancelled'` và đúng lý do |
| T13 | Đăng ký lại sau khi hủy | DEMO001 đăng ký lại sự kiện 3 | Thành công, vẫn chỉ có 1 dòng |
| T14 | Hủy đúng hạn và hủy muộn | Tạm đặt sự kiện 5 bắt đầu vào ngày mai, hủy lúc trước và sau 21:00 hôm nay (hoặc chỉnh giờ máy) | `is_late` lần lượt là 0 và 1 |
| T15 | XSS | Nhập lý do `<script>alert(1)</script>` | Hiện ra dưới dạng chữ, không chạy |
| T16 | Hủy booking của người khác | Sửa `event_id` trên URL thành sự kiện mình không đăng ký | Không hủy được gì |

- [x] Xong thì xóa `sleep()`, khôi phục ngày của sự kiện 5, và import lại `database.sql` để có dữ liệu sạch.

**Xong khi:** cả 16 test đều đạt và đã có ảnh minh chứng.

---

## Bước 10: Chạy thử online (không bắt buộc)

- [ ] Tạo tài khoản hosting miễn phí có PHP và MySQL (ví dụ InfinityFree; đọc điều khoản trước khi dùng).
- [ ] Tạo database trên hosting, import `database.sql` (bỏ dòng `CREATE DATABASE` và `USE` nếu hosting không cho phép), sửa `config.php` theo thông tin của hosting.
- [ ] Upload code, chạy lại nhanh các test T01, T05, T07, T12.
- [ ] **Không** đưa mật khẩu hosting vào ZIP hay report.

**Xong khi:** link online chạy được giống như trên local.

---

## Bước 11: Đóng gói

- [x] Export database từ phpMyAdmin (Export → SQL) thành `database.sql`, sau khi đã reset về dữ liệu sạch.
- [x] `README.txt`: cách cài (import SQL, sửa `config.php`, mở `login.php`), 6 tài khoản demo và mật khẩu, link online (nếu có).
- [x] Đặt `config.php` về thông tin local mặc định (`root` / mật khẩu rỗng hoặc `root`).
- [x] Nén thành `ec-events.zip`, giải nén thử vào một thư mục khác, import và chạy lại.

**Xong khi:** từ ZIP sạch, cài và chạy được trong khoảng 5 phút.

---

## Bước 12: Viết report

Nên viết theo thứ tự này, vì phần sau dùng lại kết quả của phần trước:

1. **Use Case:** "An EC member signs up for an event". Gồm actor, tiền điều kiện, luồng chính, các luồng thay thế (sai mật khẩu, sự kiện vừa đầy, trùng giờ) và kết quả thành công hoặc thất bại. **Không** đưa chi tiết kỹ thuật vào phần này.
2. **Architecture Design:** sơ đồ Browser ↔ Apache/PHP ↔ MySQL, có mũi tên HTTP request (form POST), SQL query, result set và HTML response. Có thể kèm một sơ đồ tuần tự cho luồng đăng ký.
3. **Database Design:** ER diagram 3 bảng (vẽ bằng draw.io hoặc dbdiagram.io). Giải thích từng thuộc tính, lý do chọn khóa chính và khóa ngoại, và một bảng nối từng bước của use case với bảng/truy vấn tương ứng.
4. **Implementation:** một đoạn mô tả cách HTML form → PHP → SQL → HTML phối hợp, kèm 3 đoạn code: truy vấn `places_left`, đoạn `password_verify`, transaction đăng ký.
5. **Testing:** bảng T01–T16 (đầu vào, mong đợi, thực tế, đạt/không đạt) và khoảng 4–6 screenshot tiêu biểu (T02, T05, T09, T10, T12).
6. **Data Management Considerations:**
   - Kỹ thuật: băm mật khẩu, HTTPS, prepared statements, chống XSS và CSRF, phân quyền, sao lưu, mã hóa bản sao lưu.
   - Pháp lý/đạo đức: UK GDPR và Nghị định 13/2023/NĐ-CP, cơ sở pháp lý để xử lý dữ liệu, tối thiểu hóa dữ liệu, thời hạn lưu, quyền truy cập và xóa dữ liệu, thông báo quyền riêng tư cho member, lý do hủy có thể chứa thông tin sức khỏe hoặc đời tư, ai trong core team được xem.

**Xong khi:** đủ 6 phần, đúng giới hạn số chữ trên Canvas, hình rõ nét, code snippet ngắn gọn.

---

## Bước 13: Nộp bài

- [ ] Điền AI coversheet (AIAS Level 5): dùng ChatGPT để lập kế hoạch ban đầu, dùng Claude để rà soát kế hoạch, viết code và hỗ trợ report. Ghi rõ phần nào bạn tự kiểm tra hoặc sửa.
- [ ] Rà lại lần cuối:
  - Đúng 5 sự kiện, đủ 4 chức năng của đề.
  - Không có dữ liệu thật hay credentials trong ZIP.
  - Report đủ 6 phần.
- [ ] Nộp report, `ec-events.zip` và AI coversheet trên Canvas trước deadline.
