# Thiết kế: đăng ký nhiều ca trực cho mỗi sự kiện (ec-events)

**Ngày:** 07/12/2026
**Trạng thái:** bản nháp chờ duyệt. Thầy **chưa duyệt** phần chia ca, nên toàn bộ việc này làm trên một nhánh riêng. Bản nộp theo sự kiện (16/16 test đạt) phải giữ nguyên.

## 1. Mục đích và lý do

Thành viên EC thường trực theo ca, không trực cả sự kiện. Bản hiện tại chỉ có nút **Sign up** cho cả sự kiện. Bản mới đổi thành:

1. Ở danh sách, mỗi sự kiện có nút **View details**, không còn đăng ký thẳng từ danh sách.
2. Trang details liệt kê các ca. Member tick một hoặc nhiều ca rồi bấm nút đăng ký.
3. Đăng ký xong, member ở lại trang details, thấy ngay các ca vừa nhận, kèm nút **Back to events**.
4. Ở danh sách, sự kiện đã đăng ký hiện nhãn **Registered** và nút **Withdraw** ngay bên cạnh.

Hiện tại người dùng muốn làm theo luồng này trước khi thầy duyệt, để có sẵn bản dùng được cho EC và để hỏi thầy.

## 2. Mục tiêu, ngoài phạm vi và điều phải tránh

**Mục tiêu**
- Một member nhận được nhiều ca trong cùng một sự kiện. Mỗi ca giữ một chỗ.
- Hủy được từng ca: hủy ca chiều thì ca sáng vẫn còn.
- Các quy tắc của bản hiện tại vẫn đúng, chỉ chuyển từ cấp sự kiện xuống cấp ca: chống tranh chỗ cuối, trùng giờ chỉ cảnh báo, hủy phải có lý do, cờ hủy muộn, không hủy sau khi đã bắt đầu, CSRF, escape output.

**Ngoài phạm vi** (vẫn nằm trong `Tinh_nang_mo_rong_EC.md`): minimum crew, báo bận, danh sách được mời, core team, CSV, Google Sheets, hồ sơ member.

**Điều phải tránh**
- Sửa lên bản nộp hiện tại rồi không quay lại được nữa.
- Đăng ký nửa vời: một ca đầy giữa chừng mà các ca khác lại đã được ghi.
- Trạng thái nằm ở hai nơi rồi lệch nhau (lý do loại cách B, xem mục 4).
- Thêm CSS hoặc JavaScript. Bài vẫn là HTML thuần + PHP + MySQL.

## 3. Ràng buộc

- PHP 8 + MySQL InnoDB. Chạy được bằng `php -S localhost:8000` và XAMPP/MAMP.
- Không có JavaScript. Vì vậy nút đăng ký không tự đổi chữ theo số ca đã tick (không làm được "Register 2 shifts" như kế hoạch gốc). Chữ cố định là **Register for selected shifts**.
- Giờ Việt Nam (`Asia/Ho_Chi_Minh`). `LATE_CANCEL_HOUR = 21`.
- Đúng 5 sự kiện mẫu, ngày nằm trong tháng 3–4/2027.
- Git: repo hiện tại có gốc là thư mục home (`/Users/henrynguyen`) và chưa có commit nào. **Không commit vào repo đó.** Tạo một repo riêng trong thư mục `Database Report 2026` (`git init`), commit bản hiện tại làm mốc, rồi làm việc trên nhánh `shifts`.

## 4. Các cách đã cân nhắc

| Cách | Mô tả | Được | Mất |
|---|---|---|---|
| **A. Đặt chỗ theo ca (đã chọn)** | Bảng `shifts`, `bookings` có khóa `(user_id, shift_id)` | Hủy từng ca tự nhiên, cờ hủy muộn theo ca, ER rõ ràng (event 1–N shift, users N–M shifts), khớp kế hoạch gốc | Viết lại hầu hết truy vấn, dữ liệu mẫu và test |
| B. Giữ đăng ký theo event + bảng con `booking_shifts` | Ít sửa `cancel.php` và `my_bookings.php` hơn | — | Trạng thái nằm ở hai nơi, lý do hủy và cờ hủy muộn khi hủy một ca không biết lưu ở đâu |
| C. Lưu danh sách ca dạng text/JSON trong một cột | — | — | Phá chuẩn hóa, không khóa chỗ được theo ca. Loại ngay |

Người dùng chọn **A**.

## 5. Đã chốt với người dùng

- Luồng: danh sách → **View details** → tick ca → đăng ký → ở lại trang details với nút **Back to events**.
- Một member được nhận **nhiều ca** trong một sự kiện.
- Ở danh sách: nhãn **Registered** + nút **Withdraw**.
- Withdraw mở trang hủy, liệt kê các ca member đang giữ dưới dạng checkbox **tick sẵn hết**, kèm ô lý do bắt buộc. Bỏ tick ca nào thì giữ lại ca đó.
- Làm trên nhánh riêng, bản nộp theo sự kiện giữ nguyên.

## 6. Database

```sql
CREATE TABLE events (
  event_id    INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(120) NOT NULL,
  description TEXT,
  location    VARCHAR(100) NOT NULL,
  posted_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE shifts (
  shift_id  INT AUTO_INCREMENT PRIMARY KEY,
  event_id  INT NOT NULL,
  start_at  DATETIME NOT NULL,
  end_at    DATETIME NOT NULL,
  capacity  INT NOT NULL CHECK (capacity > 0),
  CHECK (end_at > start_at),
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
  INDEX idx_event_start (event_id, start_at)
) ENGINE=InnoDB;

CREATE TABLE bookings (
  user_id       INT NOT NULL,
  shift_id      INT NOT NULL,
  status        ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  booked_at     DATETIME NOT NULL,
  cancelled_at  DATETIME NULL,
  cancel_reason VARCHAR(255) NULL,
  is_late       TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, shift_id),
  FOREIGN KEY (user_id)  REFERENCES users(user_id)   ON DELETE CASCADE,
  FOREIGN KEY (shift_id) REFERENCES shifts(shift_id) ON DELETE CASCADE,
  INDEX idx_shift_status (shift_id, status)
) ENGINE=InnoDB;
```

- `users` giữ nguyên.
- `events` bỏ `start_at`, `end_at`, `capacity`. Thời gian của sự kiện tính bằng `MIN(start_at)`/`MAX(end_at)` của các ca, nên không phải lưu hai chỗ. Mỗi sự kiện có ít nhất 1 ca. Sự kiện cả ngày là sự kiện có đúng 1 ca.
- Hủy vẫn là đổi `status`. Đăng ký lại một ca đã hủy dùng `INSERT … ON DUPLICATE KEY UPDATE` như bản hiện tại.
- Các ca trong cùng một sự kiện không chồng giờ nhau (do dữ liệu mẫu đảm bảo, không có ràng buộc DB).

### Dữ liệu mẫu (giữ đúng mục đích test của từng sự kiện)

| # | Sự kiện | Ca | Sức chứa | Booking sẵn | Dùng để test |
|---|---|---|---|---|---|
| 1 | Welcome Fair Crew, 06/03/2027 | 08:00–12:00 · 12:00–17:00 | 5 · 5 | DEMO003 ca sáng | Đăng ký nhiều ca, hủy một ca |
| 2 | Charity Run Marshals, 13/03/2027 | 06:30–11:30 | 1 | — | Tranh chỗ cuối, sự kiện 1 ca |
| 3 | Spring Concert Ushers, 20/03/2027 | 18:00–22:00 | 2 | DEMO001, DEMO002 (đầy). DEMO005 đã hủy | Hết chỗ thì ẩn, hủy xong hiện lại |
| 4 | Photography Workshop Helpers, 20/03/2027 | 19:00–20:00 · 20:00–21:00 | 4 · 4 | — | Trùng giờ với sự kiện 3 |
| 5 | Year-End Gala Setup, 03/04/2027 | 14:00–17:00 · 17:00–20:00 | 3 · 3 | — | Mốc hủy 21:00 |

## 7. Các trang

### `events.php`: Available events
- Một sự kiện được hiện nếu có ít nhất một ca **chưa bắt đầu**, và thỏa một trong hai điều kiện: còn chỗ ở một ca chưa bắt đầu, **hoặc** member đang giữ một ca chưa bắt đầu của sự kiện đó. Người đã đăng ký vẫn thấy sự kiện đầy để còn Withdraw.
- Sắp xếp theo `posted_at DESC` như hiện tại.
- Mỗi card hiện: tên; **When** (từ ca đầu đến ca cuối); **Where**; số chỗ còn lại là tổng của các ca chưa bắt đầu, viết là "8 shift places left" (sự kiện 1 ca viết "1 place left"); mô tả.
- Nút và nhãn:
  - Chưa đăng ký: link **View details**.
  - Đã đăng ký: chữ **Registered · 2 shifts** (hoặc "1 shift"), link **View details** và link **Withdraw** (→ `cancel.php?event_id=…`).
- Bỏ form POST đăng ký khỏi trang này.

```
Year-End Gala Setup
When: Sat 3 Apr 2027, 14:00–20:00
Where: Rooftop
5 shift places left
Decorate the venue, ...
Registered · 1 shift   [View details]  [Withdraw]
```

### `event.php?id=N`: Event details (trang mới)
- Đầu trang: tên, When, Where, rồi đến **khối chọn ca trước mô tả dài** (theo kế hoạch gốc).
- Nếu có flash (vừa đăng ký xong, hoặc có lỗi) thì hiện ở đầu trang.
- Một form POST tới `book.php`, mỗi ca một dòng:
  - Còn chỗ, chưa giữ: checkbox `shift_ids[]`, giờ, "3 places left".
  - Member đang giữ ca này: không có checkbox, ghi **Registered**.
  - Đầy: checkbox `disabled`, ghi **Full**.
  - Ca đã bắt đầu: không hiện.
- Sự kiện chỉ có 1 ca còn mở thì checkbox được tick sẵn.
- Dùng `<fieldset>` + `<legend>Choose your shifts</legend>`, mỗi checkbox có `<label>`.
- Nút **Register for selected shifts**. Không còn ca nào để chọn thì ẩn nút.
- Dưới form: link **Back to events**. Nếu member đang giữ ca ở sự kiện này thì có thêm link **Withdraw**.
- Không tồn tại id, hoặc mọi ca đã bắt đầu: flash "That event is not available." rồi về `events.php`.

```
Year-End Gala Setup
When: Sat 3 Apr 2027, 14:00–20:00 · Where: Rooftop

You're registered for: 14:00–17:00          (chỉ hiện sau khi đăng ký)

Choose your shifts
  [x] 14:00–17:00   Registered
  [ ] 17:00–20:00   2 places left
[Register for selected shifts]

Decorate the venue, ...
Back to events · Withdraw
```

### `book.php`: xử lý đăng ký (POST)
1. Kiểm tra CSRF. Lấy `event_id` và `shift_ids[]` (lọc thành số nguyên, bỏ trùng).
2. Không tick ca nào: flash "Please choose at least one shift." rồi quay về trang details.
3. Mọi ca phải thuộc `event_id` này và chưa bắt đầu. Sai thì báo "That event is not available."
4. **Trùng giờ** (khi chưa có `confirm_anyway`): tìm các booking `confirmed` của member, ở bất kỳ sự kiện nào, có giờ chồng lên một ca đang chọn. Có thì hiện trang **Time clash** liệt kê từng cặp ca, kèm nút **Confirm anyway** (gửi lại `shift_ids[]` bằng hidden input) và link **Change my shifts** (về trang details).
5. **Transaction**, theo kiểu **được hết hoặc không được gì**:
   - `SELECT … FROM shifts WHERE shift_id IN (…) ORDER BY shift_id FOR UPDATE`. Khóa theo thứ tự `shift_id` để hai người chọn cùng các ca không bị deadlock.
   - Với từng ca: đã bắt đầu, member đã giữ, hoặc đầy thì ghi vào danh sách lỗi.
   - Có lỗi thì rollback, không ghi gì cả. Quay về trang details với thông báo nêu tên ca bị đầy, ví dụ "Sorry, 17:00–20:00 has just become full. Nothing was booked. Please check your choice and try again." **Các ca còn hợp lệ vẫn được tick lại** (lưu trong session một lần, giống flash).
   - Không lỗi thì `INSERT … ON DUPLICATE KEY UPDATE` cho từng ca, rồi commit.
6. Thành công: flash "You're registered for: 14:00–17:00, 17:00–20:00" rồi về `event.php?id=N`.
- `RACE_TEST_DELAY` vẫn nằm ngay sau câu lệnh khóa, để chạy T09.

### `cancel.php?event_id=N[&shift_id=M]`: Withdraw
- Liệt kê các ca `confirmed`, chưa bắt đầu, mà member đang giữ ở sự kiện N. Mỗi ca một checkbox `shift_ids[]`, mặc định tick hết. Có `shift_id` (đi từ My bookings) thì chỉ tick sẵn ca đó.
- Mỗi ca ghi hạn hủy đúng giờ của nó, kèm cảnh báo nếu đã quá hạn.
- Ô **Reason for withdrawing (required)**, tối đa 255 ký tự.
- POST: kiểm tra CSRF, phải chọn ít nhất 1 ca, phải có lý do. Lỗi thì hiện lại form với các lựa chọn và lý do đã nhập. Hợp lệ thì `UPDATE` từng ca (`status = 'cancelled'`, cùng lý do, `is_late` tính theo giờ bắt đầu của **từng ca**), chỉ với ca thuộc về member đó và đang `confirmed`. Mọi thứ trong một transaction.
- Xong thì flash "Withdrawn from 2 shifts." (thêm "(1 recorded as late)" nếu có) rồi về `events.php`.
- Không còn ca nào để hủy: flash "No booking found to cancel." rồi về `my_bookings.php`.
- Nút **Confirm withdrawal**, link **Keep my shifts**.

### `my_bookings.php`
- Mỗi ca đã giữ là một dòng: Event, Shift (giờ), Where, Cancellation.
- Cột Cancellation: link **Withdraw** → `cancel.php?event_id=N&shift_id=M`, kèm hạn hủy của ca đó. Ca đã bắt đầu thì ghi "Shift has started; it can no longer be cancelled."
- Sắp xếp theo `shifts.start_at`.

### `helpers.php`
- `late_deadline()` và `has_started()` nhận giờ bắt đầu của ca. Code giữ nguyên, chỉ đổi giá trị truyền vào.
- Thêm hàm nhỏ `format_shift($start, $end)` → "14:00–17:00" (thêm ngày nếu ca qua đêm).
- Thanh điều hướng giữ nguyên.

## 8. Kiểm thử

Cập nhật `tests/run_tests.sh` theo luồng mới, chụp lại bằng chứng vào `tests/evidence/`. Giữ nguyên số hiệu T01–T16, sửa nội dung cho đúng ca:

- T05 sự kiện đầy bị ẩn với người chưa đăng ký, nhưng **vẫn hiện** với DEMO001 kèm Registered + Withdraw.
- T06 số chỗ còn lại = tổng theo ca trong DB.
- T07 đăng ký 2 ca của sự kiện 1 cùng lúc → có 2 dòng booking, trang details hiện cả hai là Registered.
- T09 tranh ca duy nhất của sự kiện 2 → chỉ một người có booking.
- T10 DEMO001 chọn ca 19:00–20:00 của sự kiện 4 → cảnh báo trùng với sự kiện 3, Confirm anyway thì ghi được.
- T12 hủy xong, sự kiện 3 hiện lại với 1 chỗ.
- T14 mốc 20:59 / 21:00 theo giờ ca.
- T16 hủy ca của người khác bằng cách sửa `shift_ids[]` → không đổi gì trong DB.

Thêm test mới:
- T17 hủy một ca trong hai ca → ca kia vẫn `confirmed`.
- T18 được hết hoặc không được gì: chọn một ca còn chỗ và một ca đầy (gửi POST thẳng) → không ghi dòng nào, thông báo nêu ca bị đầy.
- T19 gửi một `shift_id` thuộc sự kiện khác → bị từ chối.
- T20 bấm đăng ký mà không tick ca nào → báo lỗi, không ghi gì.

## 9. Để lại cho người làm

- Câu chữ cụ thể của thông báo lỗi nhỏ (miễn rõ nghĩa, tiếng Anh).
- Viết truy vấn danh sách bằng subquery hay JOIN + GROUP BY.
- Cách lưu tạm các lựa chọn khi lỗi (session hay query string). Mặc định dùng session.
- Cập nhật README (bảng demo account, mô tả file, thêm `event.php`).
- Report và ER diagram cập nhật sau, khi thầy đã duyệt.
