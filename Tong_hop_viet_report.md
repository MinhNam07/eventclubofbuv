# Tổng hợp để viết report CSCU9B3

Bản nộp: `Nop_bai/ec-events.zip`, tạo từ `master` (4 bảng, chia ca, tự đặt mật khẩu, 32/32 test đạt ngày 07/12/2026).
Mọi số liệu, tên bảng, câu SQL và kết quả test bên dưới đều lấy từ code và một lần chạy `tests/run_tests.sh` thật, không lấy từ kế hoạch cũ.

---

## 0. Đọc trước khi viết (tiếng Việt)

### Đề yêu cầu (checklist)

- [ ] Website HTML + PHP + MySQL; không cần CSS/JS.
- [ ] Đăng nhập bằng username + password, có kiểm tra (không cần quên mật khẩu).
- [ ] Liệt kê sự kiện còn chỗ + số chỗ còn lại; ẩn sự kiện hết chỗ.
- [ ] Đăng ký bằng link hoặc nút.
- [ ] Xem sự kiện đã đăng ký và hủy booking bất kỳ.
- [ ] Đúng 5 sự kiện; được tạo sẵn users và events.
- [ ] Report 6 phần: Use Case, Architecture Design, Database Design, Implementation, Testing, Data Management Considerations.
- [ ] Nộp: report + ZIP code (có file `.sql`) + AI coversheet (bạn tự làm).

### Các quyết định đã chốt (phải nhất quán trong cả report)

| Vấn đề | Quyết định |
|---|---|
| Username | **Student ID**. Ghi một câu lý do trong report (mục 1 và 3 đã có sẵn). |
| Số sự kiện | 5 sự kiện, mỗi sự kiện có 1 hoặc 2 **ca (shift)**; tổng 8 ca. |
| Đơn vị giữ chỗ | **Ca**, không phải cả sự kiện. Mỗi ca có sức chứa riêng. "Places left" của sự kiện = tổng chỗ trống các ca chưa bắt đầu. |
| "Exclude events with zero places" | Sự kiện hết chỗ bị ẩn, **trừ** với member đang giữ một ca của nó (để họ còn thấy và hủy được). Phải giải thích một câu trong report (đã có ở mục 4). |
| Tài khoản | 6 tài khoản tạo sẵn (DEMO001–006, mật khẩu `Demo@2026`) + 2 member có tên trong danh sách nhưng chưa có mật khẩu (DEMO007–008) tự đặt qua **Set your password**. |
| Trùng giờ | Chỉ cảnh báo, member vẫn được bấm **Confirm anyway**. |
| Hủy | Bắt buộc lý do; hủy từ 21:00 ngày liền trước ca bị đánh dấu **late**; ca đã bắt đầu thì không hủy được. |
| Deploy | **Không deploy.** Chạy local (XAMPP/MAMP hoặc `php -S`). Phần Data Management viết theo giả định "nếu deploy". |
| Ngôn ngữ | UK English. |

### Ảnh cho report (đã chụp lại ngày 07/12/2026)

Mọi ảnh đều chụp từ bản hiện tại (chia ca), bằng Chrome headless, khổ rộng 1000px ở độ phân giải 2x. Các ảnh dùng cho report nằm trong thư mục `Anh_report/`:

| File | Nội dung | Caption gợi ý |
|---|---|---|
| `Fig4_events_list_T01.png` | Danh sách sự kiện sau khi đăng nhập | Figure 4: Available events with places left (T01). |
| `Fig5_wrong_password_T02.png` | Lỗi đăng nhập chung | Figure 5: Generic error for a wrong password (T02). |
| `Fig6_event_details_T21.png` | Trang chi tiết, chọn ca bằng checkbox | Figure 6: Choosing shifts on the event details page (T21). |
| `Fig7_last_place_taken_T09.png` | Người đến sau bị báo hết chỗ | Figure 7: The second member is told the last place has gone (T09). |
| `Fig8_clash_warning_T10.png` | Cảnh báo trùng giờ + Confirm anyway | Figure 8: Time clash warning (T10). |
| `Fig9_withdrawn_T12.png` | Hủy xong, Spring Concert hiện lại với 1 chỗ | Figure 9: After withdrawing, the event reappears with one place (T12). |
| `Fig10_my_bookings_T22.png` | My bookings; một ca đã bắt đầu không hủy được | Figure 10: My bookings; a started shift can no longer be withdrawn (T22). |
| `Fig11_activation_T24.png` | Kích hoạt tài khoản, lời chào | Figure 11: Setting a first password (T24). (Tùy chọn) |

Đề nói chỉ dùng "a small number of screenshots", nên chọn khoảng 5–6 ảnh. Nếu cần cắt bớt thì bỏ Fig5 và Fig11 trước.
Lưu ý Fig10: ca đầu có ngày 07/12/2026 vì test T22 tạm dời ca đó về quá khứ để kiểm tra luật "ca đã bắt đầu thì không hủy được". Caption nên nói rõ điều này.
Ảnh của tất cả các test (T01–T31) nằm trong `tests/evidence/png/`. Muốn chụp lại thì chạy lại lệnh ghi ở cuối file này.

Sơ đồ: các khối ` ```mermaid ` dưới đây dán vào https://mermaid.live để xuất PNG, hoặc vẽ lại bằng draw.io / dbdiagram.io.

### Hình thức report

Đề **không quy định** font, cỡ chữ, số trang, số chữ hay cách trích dẫn. Đề chỉ yêu cầu:
- Đủ 6 phần theo đúng tên trong đề (Use Case, Architecture Design, Database Design, Implementation, Testing, Data Management Considerations).
- Use Case không có chi tiết kỹ thuật, có cả kết quả thành công và thất bại.
- Architecture Design có sơ đồ; Database Design có ER diagram.
- Implementation chỉ mô tả mức tổng quát, kèm một vài đoạn code ngắn (ví dụ một câu SQL và một hai dòng PHP).
- Testing chỉ dùng một số ít ảnh chụp màn hình.

Gợi ý cho gọn và dễ chấm (đây là đề xuất, không phải yêu cầu):
- Trang đầu: tên module, tên bài, student ID của bạn, ngày nộp.
- Đánh số đề mục 1–6 theo thứ tự của đề, đánh số và ghi caption cho hình (Figure 1, 2, …).
- Code đặt trong khung chữ đơn cách (monospace), mỗi đoạn không quá khoảng 10 dòng.
- Font 11–12pt, xuất ra PDF để không bị lệch định dạng.
- Nếu trích dẫn luật (UK GDPR, Data Protection Act 2018) thì thêm mục References ngắn ở cuối.

### Bạn phải tự làm / kiểm tra

- `[TODO]` ở đầu report: tên, student ID thật của bạn, tên module.
- Đọc lại toàn bộ bản nháp, sửa thành giọng văn của bạn, cắt cho vừa (bản nháp khoảng 2.400 chữ tiếng Anh, chưa tính bảng test và code).
- Kiểm tra lại tên luật nếu muốn đổi bối cảnh (bản nháp dùng UK GDPR + Data Protection Act 2018 vì module ở trường UK; nếu EC hoạt động ở Việt Nam thì thêm Nghị định 13/2023/NĐ-CP — đã có một câu tùy chọn).
- AI coversheet: tự làm. Gợi ý ghi: AI hỗ trợ lập kế hoạch, viết code, viết test và viết nháp report; bạn tự kiểm tra kết quả test, chọn quyết định thiết kế, chỉnh sửa report.

---

# DRAFT REPORT (English)

**[TODO: Title, e.g. "EC Shift Sign-up Website" — CSCU9B3 PHP Assessment 2026]**
**[TODO: Student ID / name]**

## 1. Use Case (~380 words)

**Use case:** An EC member registers for shifts at an event.

**Actor:** An EC (event crew) member who has an account. Their Student ID is their username.

**Goal:** To secure a place on one or more shifts of an upcoming event.

**Preconditions:**
- The member's Student ID is on the EC member list and they have a password.
- At least one upcoming event has a shift with a free place.

**Main flow (successful):**
1. The member opens the website and enters their Student ID and password.
2. The website shows the list of upcoming events. Each one shows its date, location, a short description and how many places are left.
3. The member chooses an event and opens its details page. This lists the event's shifts, each with its time and number of free places.
4. The member ticks one or more shifts and presses **Register**.
5. The website confirms the registration. The chosen shifts are now marked as registered, and the event's number of places left goes down.
6. The member opens **My bookings** and sees the new shifts listed with a **Withdraw** link and the deadline for withdrawing without a late mark.

**Alternative flows (unsuccessful or interrupted):**
- **A1 Wrong credentials (step 1):** The Student ID or password is wrong. The member sees "Incorrect Student ID or password" and stays on the login page. The message does not say which of the two was wrong.
- **A2 First visit (step 1):** The member is on the EC list but has never set a password. They follow **Set your password**, enter their Student ID and a new password twice, and are then logged in and greeted by name.
- **A3 No shift chosen (step 4):** The member presses Register without ticking a shift and is asked to choose at least one.
- **A4 Time clash (step 4):** One chosen shift overlaps a shift the member already holds. The website lists the overlap and asks whether to continue. The member can press **Confirm anyway** or go back and change the selection.
- **A5 Place taken meanwhile (step 4):** Another member takes the last place on a chosen shift just before this member presses Register. Nothing is booked, the member is told which shift became full, and the shifts that are still available stay ticked so they can try again.
- **A6 Already registered (step 4):** The member submits a shift they already hold (for example by resubmitting the form). Nothing is booked twice and they are told so.

**Outcomes:**
- **Success:** The member holds a place on every chosen shift, and each of those shifts has one place fewer for others.
- **Failure:** No place is taken on any shift (all or nothing), the member is told why, and they can choose again.

## 2. Architecture Design (~330 words)

The website follows a classic three-tier client–server architecture (Figure 1). The **web browser** shows plain HTML pages and sends user input as HTTP requests: GET requests for links (for example `event.php?id=1`) and POST requests for forms (login, register, withdraw). The **web server** (Apache with PHP, or PHP's built-in server during development) runs one PHP script per page. Each script reads the request, checks that the user is logged in, and talks to the **MySQL database** through PDO using prepared SQL statements. MySQL returns result sets, PHP turns them into an HTML page, and the server sends that page back to the browser.

The PHP session links requests from the same browser. After a successful login the server stores the member's `user_id` in the session (kept on the server, identified by a cookie). Every protected page starts by checking it and sends anyone without it back to the login page.

After a form is submitted successfully, the script answers with a redirect (the Post/Redirect/Get pattern), and a one-off "flash" message carries the result to the next page. This stops a browser refresh from submitting the same form twice.

```mermaid
flowchart LR
    B["Web browser<br/>(HTML forms and links)"]
    S["Web server<br/>Apache + PHP scripts<br/>login.php, events.php, event.php,<br/>book.php, my_bookings.php, cancel.php"]
    D[("MySQL database<br/>ec_events")]
    B -- "HTTP GET / POST<br/>(form fields, session cookie)" --> S
    S -- "SQL via PDO<br/>(prepared statements)" --> D
    D -- "Result set" --> S
    S -- "HTML page or redirect" --> B
```
*Figure 1: Architecture and flow of data.*

Figure 2 shows the messages exchanged when a member registers for shifts (main flow steps 4–5).

```mermaid
sequenceDiagram
    participant B as Browser
    participant P as book.php
    participant M as MySQL
    B->>P: POST event_id, shift_ids[], CSRF token
    P->>M: SELECT chosen shifts of this event (not started)
    P->>M: SELECT member's overlapping shifts (clash check)
    P->>M: BEGIN; SELECT ... FOR UPDATE on chosen shifts
    P->>M: COUNT confirmed bookings per shift
    alt every shift has a free place
        P->>M: INSERT bookings ...; COMMIT
        P-->>B: Redirect to event page, "Registration complete."
    else a shift is full
        P->>M: ROLLBACK
        P-->>B: Redirect to event page, "... just became full. Nothing was booked."
    end
```
*Figure 2: Registering for shifts.*

## 3. Database Design (~560 words)

The database `ec_events` has four tables (Figure 3). Splitting events into shifts reflects how EC actually staffs events: members volunteer for a time slot, not the whole day, and each slot needs a different number of people.

```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : makes
    SHIFTS ||--o{ BOOKINGS : "is booked in"
    EVENTS ||--|{ SHIFTS : "is split into"
    USERS {
        int user_id PK
        varchar student_id UK
        varchar password_hash "NULL until activated"
        varchar full_name
        varchar department
    }
    EVENTS {
        int event_id PK
        varchar title
        text description
        varchar location
        datetime posted_at
    }
    SHIFTS {
        int shift_id PK
        int event_id FK
        datetime start_at
        datetime end_at
        int capacity
    }
    BOOKINGS {
        int user_id PK,FK
        int shift_id PK,FK
        enum status "confirmed or cancelled"
        datetime booked_at
        datetime cancelled_at
        varchar cancel_reason
        tinyint is_late
    }
```
*Figure 3: Entity–relationship diagram.*

**users** holds one row per EC member. `user_id` is a surrogate primary key. `student_id` is the username: it is already unique to each student, so it has a `UNIQUE` constraint and members have nothing new to remember. `password_hash` stores a bcrypt hash, never the password itself. It may be `NULL` for a member who is on the EC list but has not yet chosen a password. `full_name` and `department` let the site greet the member and let EC see which team someone belongs to.

**events** holds the five events: `title`, `description`, `location`, and `posted_at`, which is used to order the list. An event has no time or capacity of its own; these belong to its shifts.

**shifts** holds the time slots: `start_at`, `end_at` and `capacity`. `event_id` is a foreign key to `events` with `ON DELETE CASCADE`, so deleting an event deletes its shifts. `CHECK` constraints require `capacity > 0` and `end_at > start_at`, and an index on `(event_id, start_at)` supports the most common query (an event's upcoming shifts).

**bookings** links a member to a shift, which resolves the many-to-many relationship between users and shifts. Its primary key is the **composite** `(user_id, shift_id)`. This means the database itself guarantees that a member can hold at most one row per shift, so a double submission can never create a duplicate booking. Cancelling does not delete the row. Instead it sets `status = 'cancelled'` and records `cancelled_at`, `cancel_reason` and `is_late`, so EC keeps a record of withdrawals and late cancellations. If the member registers again, the same row is switched back to `confirmed`. Both columns are also foreign keys (`users`, `shifts`) with `ON DELETE CASCADE`, and an index on `(shift_id, status)` makes counting confirmed places fast.

The number of places left is **not stored**. It is always calculated as `capacity` minus the number of `confirmed` bookings for that shift, so it can never drift out of step with the bookings themselves.

**How the design supports the use case:**

| Use case step | Tables | Query |
|---|---|---|
| 1. Log in | users | `SELECT user_id, password_hash, full_name FROM users WHERE student_id = ?` |
| A2. Set first password | users | `UPDATE users SET password_hash = ? WHERE student_id = ? AND password_hash IS NULL` |
| 2. List events with places left | events, shifts, bookings | Sum of `capacity − COUNT(confirmed)` over each event's upcoming shifts; events with 0 left are left out |
| 3. Show an event's shifts | shifts, bookings | Per shift: `capacity − COUNT(confirmed)` and whether this member holds it |
| A4. Clash check | bookings, shifts, events | Member's confirmed shifts where `start_at < new end AND end_at > new start` |
| 4–5. Register | shifts, bookings | Lock chosen shifts `FOR UPDATE`, count, then `INSERT … ON DUPLICATE KEY UPDATE` |
| 6. My bookings | bookings, shifts, events | Member's `confirmed` bookings joined to shift and event, ordered by start time |
| Withdraw | bookings | `UPDATE bookings SET status = 'cancelled', cancel_reason = ?, is_late = ? …` |

**Demo data:** five events dated March–April 2027 (so they are still upcoming when marked), with eight shifts between them. Each shift was chosen for a test: a shift of capacity 1 (two members competing for the last place), a shift that is already full, and two events whose shifts overlap (clash warning). Eight demo members are included: six with the password `Demo@2026`, and two who have not yet set a password.

## 4. Implementation (~560 words)

Every page is a PHP script that mixes HTML with PHP. Shared code lives in a few small files: `config.php` (settings), `db.php` (one PDO connection per request), `helpers.php` (escaping, CSRF tokens, flash messages, page header and footer) and `auth.php` (included at the top of every protected page; it redirects to the login page if there is no session). A typical page follows the same steps: read and validate the input, run prepared SQL statements, then print HTML in which every value from the database or the user is escaped with `htmlspecialchars` (the helper `e()`).

**Logging in.** `login.php` looks the member up by Student ID and checks the password against the stored hash:

```php
$stmt = db()->prepare('SELECT user_id, password_hash, full_name FROM users WHERE student_id = ?');
$stmt->execute([$student_id]);
$user = $stmt->fetch();
if ($user && $user['password_hash'] !== null && password_verify($password, $user['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['user_id'];
```

The same message is shown whether the ID or the password is wrong, and a new session ID is issued after login to prevent session fixation.

**Listing events with places left.** `events.php` calculates the free places of each event's upcoming shifts in a single query. The `HAVING` clause removes events with no places left, except where the member already holds one of the event's shifts. Those stay visible, marked **Registered**, so the member can still find and withdraw from them:

```sql
SELECT e.event_id, e.title,
       SUM(s.capacity - (SELECT COUNT(*) FROM bookings b
                         WHERE b.shift_id = s.shift_id AND b.status = 'confirmed')) AS places_left,
       SUM(EXISTS (SELECT 1 FROM bookings b
                   WHERE b.shift_id = s.shift_id AND b.user_id = ? AND b.status = 'confirmed')) AS my_shifts
FROM events e
JOIN shifts s ON s.event_id = e.event_id AND s.start_at > NOW()
GROUP BY e.event_id, e.title
HAVING my_shifts > 0 OR places_left > 0
```

**Registering.** The details page (`event.php`) lists the shifts as checkboxes and posts the chosen ones to `book.php`. After checking that every ID belongs to an upcoming shift of that event and showing any clash warning, `book.php` runs a transaction. `SELECT … FOR UPDATE` locks the chosen shift rows, so two members competing for the last place are handled one after the other. The second one then sees the shift is full. If any chosen shift is full, the transaction is rolled back and nothing is booked:

```php
$pdo->beginTransaction();
$stmt = $pdo->prepare("SELECT shift_id, capacity FROM shifts
                       WHERE shift_id IN ($marks) ORDER BY shift_id FOR UPDATE");
// ... count confirmed bookings per shift; roll back if any is full ...
$ins = $pdo->prepare("INSERT INTO bookings (user_id, shift_id, status, booked_at)
                      VALUES (?, ?, 'confirmed', NOW())
                      ON DUPLICATE KEY UPDATE status = 'confirmed', booked_at = NOW(),
                                              cancelled_at = NULL, cancel_reason = NULL, is_late = 0");
$pdo->commit();
```

The shift rows are locked in ID order so that two transactions cannot deadlock. `ON DUPLICATE KEY UPDATE` reuses the existing row when a member registers again after withdrawing.

**My bookings and withdrawing.** `my_bookings.php` joins `bookings`, `shifts` and `events` to list the member's confirmed shifts. `cancel.php` only accepts shifts the member holds that have not started, and requires a reason of up to 255 characters. It marks the rows as cancelled and sets `is_late` if the request arrives at or after 21:00 on the day before the shift.

**Setting a first password.** `activate.php` updates the hash only where it is still empty, in a single statement, so an existing password can never be overwritten and two simultaneous attempts cannot both succeed:

```php
$stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE student_id = ? AND password_hash IS NULL');
$stmt->execute([password_hash($password, PASSWORD_DEFAULT), $student_id]);
```

**Security measures used throughout:** prepared statements (SQL injection), output escaping (cross-site scripting), a per-session CSRF token checked on every POST form, password hashing with bcrypt, and session ID regeneration at login.

## 5. Testing (~250 words + table)

Testing was carried out against a fresh copy of the database. A shell script (`tests/run_tests.sh`) re-imports `database.sql`, then uses `curl` with a separate cookie jar per simulated member to drive the real pages over HTTP. It checks each HTML response and, where relevant, queries the database directly to confirm what was stored. Every response is saved as evidence. Some tests temporarily change data to reach a situation that cannot be produced on demand. For example, T09 adds a five-second pause inside the booking transaction so that two members can be made to compete for the last place, and T14 moves a shift's start time to either side of the 21:00 deadline. All 32 checks passed (07/12/2026).

Tests T01–T13 and T17–T21 follow the use case (main and alternative flows). T04–T06, T11–T16 and T22 cover the required functionality and the rules around it. T23–T31 cover first-time password setting.

| ID | What was tested | Expected result | Result |
|---|---|---|---|
| T01 | Log in with a correct Student ID and password | Available events page | Pass |
| T02 | Correct ID, wrong password | "Incorrect Student ID or password" | Pass |
| T03 | Unknown Student ID | The same message as T02 | Pass |
| T04 | Open the events page without logging in | Redirect to login page | Pass |
| T05 | Full event (Spring Concert Ushers) for a member not on it | Not listed | Pass |
| T05b | Same full event for a member who holds a place | Listed as Registered, with Withdraw | Pass |
| T06 | Places left shown for each event | Equal to the count calculated in SQL (9, 1, 8, 6) | Pass |
| T21 | Details page: two shifts, one shift, full shift, invalid id | Checkboxes listed; single shift pre-ticked; "Full" shown; invalid id rejected | Pass |
| T07 | Register for both shifts of an event at once | Both booked; places 9 → 7 | Pass |
| T08 | Resubmit the same registration | No extra rows; "already booked" | Pass |
| T09 | Two members register for the last place at the same time | Exactly one succeeds; the other is told it became full | Pass |
| T10 | Register for an overlapping shift | Clash warning; Confirm anyway books it | Pass |
| T11 | Withdraw with an empty reason | Error; booking kept | Pass |
| T12 | Withdraw with a reason | Status cancelled, reason stored; event shows 1 place again | Pass |
| T13 | Register again after withdrawing | Same row reused (still one row) | Pass |
| T14 | Withdraw before / after 21:00 the day before | `is_late` = 0 / 1 | Pass |
| T15 | `<script>` typed into the reason | Shown as text, not run | Pass |
| T16 | Withdraw another member's booking (GET and POST) | Refused; their booking unchanged | Pass |
| T22 | A shift that has already started | Not offered, cannot be withdrawn | Pass |
| T17 | Withdraw from one of two shifts | The other shift is kept | Pass |
| T18 | Choose two shifts, one of them full | Nothing booked; valid choice stays ticked | Pass |
| T19 | Submit a shift ID from another event, or a non-numeric ID | Rejected; nothing booked | Pass |
| T20 | Register with no shift ticked | "Please choose at least one shift" | Pass |
| T23 | Log in to a member who has no password yet | Normal login error, no PHP warning | Pass |
| T24 | Set a first password | Logged in, greeted with name and department | Pass |
| T25 | Log in with the new password; try to set it again | Login works; second attempt refused | Pass |
| T26 | Set a password for an active account / unknown ID | Same refusal message; old password still works | Pass |
| T27 | Passwords do not match / shorter than 8 characters | Error; nothing saved | Pass |
| T31 | NUL byte, over 72 bytes, 7 accented letters, only spaces | All refused; nothing saved | Pass |
| T28 | Student ID with spaces around it | Activates normally | Pass |
| T29 | Open Set your password while logged in | Redirect to events | Pass |
| T30 | Submit Set your password without the CSRF token | Refused ("form has expired") | Pass |

**[TODO: insert 5–6 screenshots from `Anh_report/` here, with the captions suggested in section 0.]**

## 6. Data Management Considerations (~600 words)

If the website were deployed for EC, it would hold personal data: names, Student IDs, department, the events and times each member attends, and free-text reasons for withdrawing. These need protecting both technically and legally.

**Technical considerations**
- **Passwords:** Passwords are stored only as bcrypt hashes (`password_hash`) and checked with `password_verify`, so a stolen copy of the database does not reveal them. Bcrypt only uses the first 72 bytes of a password, so longer passwords are refused rather than silently cut.
- **Injection and scripting:** All SQL uses prepared statements, so user input cannot change a query. All output is escaped, so text such as a cancellation reason containing `<script>` is displayed rather than run (test T15).
- **Sessions and forms:** The session ID is renewed at login. Every form carries a CSRF token, so another website cannot submit forms on a member's behalf. A deployed site would also need **HTTPS**, so that passwords and session cookies are not sent in clear text, and the session cookie should be marked `Secure`, `HttpOnly` and `SameSite`.
- **Access control:** Members can only see and change their own bookings. The SQL always filters by the logged-in `user_id` (test T16). Login errors do not reveal whether a Student ID exists.
- **Account activation:** Members on the EC list set their own first password. Anyone who knows an unactivated Student ID could claim it first. A real deployment should send a one-time code to the member's university email before the password can be set, and should limit repeated login attempts.
- **Database account and backups:** The demo uses MySQL `root`. In production the site should connect with an account that only has the permissions it needs. Backups should be encrypted, access to them restricted, and restoring from them tested.

**Legal and ethical considerations**
- **Law:** In the UK, the UK GDPR and the Data Protection Act 2018 apply. EC (or the university) would be the data controller and would need a lawful basis for processing. Legitimate interests in organising volunteers, or consent, would be the likely choices. **[Optional, if EC is based in Vietnam: Decree 13/2023/NĐ-CP on personal data protection sets similar duties, including consent and notifying data subjects.]**
- **Transparency:** Members should get a short privacy notice. It should say what is collected, why, who can see it and how long it is kept.
- **Data minimisation:** Only what is needed to organise shifts is collected. No email, phone number or date of birth is stored. The department field should be kept only if EC actually uses it.
- **Retention:** Booking history and cancellation reasons should be deleted or anonymised after a set period, for example at the end of the academic year, and a member's data removed when they leave EC.
- **Sensitive free text:** A withdrawal reason may reveal health or personal circumstances, which can be special category data. The reason field should say "do not include medical details". Only the core team members who need reasons should see them, and they should not be shared beyond that.
- **Fairness of the late flag:** Late cancellations are recorded. EC should tell members how this record is used and not use it to penalise someone who withdrew because of illness or an emergency.
- **Rights of members:** Members have the right to access, correct and delete their data. EC needs a simple way to handle these requests, for example exporting or deleting one member's rows.
- **Demo data:** All data in the submitted database is fictional (DEMO001–DEMO008), so no real personal data was processed during development or testing.

---

### Lệnh chụp lại ảnh (khi sửa code)

```bash
bash tests/run_tests.sh
C="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
for f in tests/evidence/T*.html; do "$C" --headless --hide-scrollbars --force-device-scale-factor=2 --window-size=1000,900 --screenshot="$PWD/tests/evidence/png/$(basename "$f" .html).png" "file://$PWD/$f"; done
```
(Lệnh trên dùng chiều cao cố định 900px. Lần chụp ngày 07/12 đo chiều cao từng trang trước khi chụp để không thừa khoảng trắng.)
