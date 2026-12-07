# Account Activation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Member EC có trong danh sách nhưng chưa có mật khẩu tự đặt mật khẩu lần đầu qua `activate.php`, rồi đăng nhập như bình thường.

**Architecture:** `users.password_hash` được phép NULL (NULL = chưa kích hoạt). Trang mới `activate.php` đặt mật khẩu bằng một câu `UPDATE ... WHERE password_hash IS NULL` có điều kiện. `login.php` chỉ thêm link và coi NULL là sai mật khẩu.

**Tech Stack:** PHP 8 + PDO, MySQL InnoDB, HTML thuần (không CSS/JS). Test bằng bash + curl trong `tests/run_tests.sh`.

**Spec:** `docs/superpowers/specs/2026-12-07-account-activation-design.md`

## Global Constraints

- Không CSS, không JavaScript.
- Mọi form POST có `csrf_field()` và gọi `check_csrf()`. Mọi text in ra đi qua `e()`.
- Dùng các helper sẵn có trong `ec-events/helpers.php`: `page_header`, `page_footer`, `show_flash`, `show_error`, `flash`, `redirect`.
- 6 tài khoản DEMO001–006 và 22 test hiện có (T01–T22) không đổi, phải vẫn PASS.
- Câu lỗi login giữ nguyên: `Incorrect Student ID or password.`
- Câu lỗi kích hoạt chung (giống hệt nhau cho ID lạ và ID đã kích hoạt): `This Student ID cannot be activated. Check the ID, or log in if you have already set a password.`
- Mật khẩu mới: tối thiểu 8 ký tự, hai ô phải khớp.
- Flash khi thành công: `Welcome, {full_name} ({department}). Your password has been set.`

## Cách chạy test

Cần MySQL root không mật khẩu và server PHP:

```bash
cd ec-events && php -S localhost:8000
```

Ở terminal khác: `bash tests/run_tests.sh`. Script tự import lại `database.sql` lúc đầu và lúc cuối. Test mới thêm ngay trước dòng `echo` in `Passed:` ở cuối file, theo đúng kiểu `result TNN "mô tả" <0|1>`.

## Review Focus

- Student ID có khoảng trắng hai đầu (`" DEMO008 "`): phải được `trim()` như ở `login.php` và kích hoạt bình thường. Test: T28 (Task 2).
- Đã đăng nhập mà mở `activate.php`: chuyển về `events.php`, không cho đặt mật khẩu cho tài khoản khác khi đang trong session. Test: T29 (Task 2).
- Gửi lại form (bấm Back rồi submit lần nữa) sau khi đã kích hoạt: nhận câu lỗi chung, mật khẩu đầu tiên vẫn dùng được. Test: T25 (Task 2).
- Họ tên hoặc ban chứa ký tự HTML: lời chào phải được escape. `show_flash()` đã escape, task 2 chỉ cần đi qua `flash()`, không echo trực tiếp.
- Đăng nhập vào tài khoản chưa kích hoạt không được gây warning hay deprecation của PHP lộ ra trang. Test: T23 kiểm tra trang không chứa `Deprecated` hay `Warning` (Task 1).

---

### Task 1: Schema cho phép NULL, member chưa kích hoạt, login từ chối NULL

**Files:**
- Modify: `ec-events/database.sql` (dòng `password_hash` trong `CREATE TABLE users`; khối `INSERT INTO users`)
- Modify: `ec-events/login.php` (điều kiện `if ($user && password_verify(...))`)
- Test: `tests/run_tests.sh`

**Interfaces:**
- Produces: hai dòng `users` chưa kích hoạt mà task 2 dùng:
  - `(7, 'DEMO007', NULL, 'Demo Member Seven', 'Media')`
  - `(8, 'DEMO008', NULL, 'Demo Member Eight', 'Logistics')`

- [ ] **Step 1: Viết test T23 (đang fail)**

```bash
# T23 not-yet-activated member cannot log in
login u8 DEMO008 'Anything1' "$EV/T23_not_activated_login.html"
n=$($SQL "SELECT COUNT(*) FROM users WHERE student_id='DEMO008' AND password_hash IS NULL")
[ "$n" = "1" ] && grep -q 'Incorrect Student ID or password' "$EV/T23_not_activated_login.html" \
 && ! grep -qE 'Deprecated|Warning' "$EV/T23_not_activated_login.html"
result T23 "Member without a password gets the normal login error" $?
```

- [ ] **Step 2: Chạy, xác nhận T23 FAIL**

Run: `bash tests/run_tests.sh`
Expected: `FAIL  T23` (chưa có DEMO008), T01–T22 PASS.

- [ ] **Step 3: Sửa schema, seed và login**

- `password_hash VARCHAR(255) NULL` (bỏ `NOT NULL`).
- Thêm hai dòng DEMO007, DEMO008 ở trên vào khối INSERT, kèm comment `-- not yet activated: password set via activate.php`.
- `login.php`: điều kiện thành `$user && $user['password_hash'] !== null && password_verify($password, $user['password_hash'])`.

- [ ] **Step 4: Chạy lại, xác nhận PASS**

Run: `bash tests/run_tests.sh`
Expected: `Failed: 0`, có `PASS  T23`.

- [ ] **Step 5: Commit**

```bash
git add ec-events/database.sql ec-events/login.php tests/run_tests.sh
git commit -m "feat: allow members without a password (not yet activated)"
```

---

### Task 2: Trang `activate.php`, link trên login, tài liệu

**Files:**
- Create: `ec-events/activate.php`
- Modify: `ec-events/login.php` (thêm link sau form)
- Modify: `ec-events/README.txt` (bảng Demo accounts, danh sách Files)
- Modify: `Tinh_nang_mo_rong_EC.md` (thêm một mục)
- Test: `tests/run_tests.sh`

**Interfaces:**
- Consumes: DEMO007, DEMO008 từ task 1; các helper trong Global Constraints.
- Produces: `activate.php` nhận POST với các field `csrf`, `student_id`, `password`, `password_confirm`.

- [ ] **Step 1: Viết test T24–T30 (đang fail)**

Thêm helper cạnh `login()`:

```bash
activate() { # activate JAR STUDENT_ID PASSWORD CONFIRM OUTFILE
  get "$1" activate.php "$TMP/a.html"
  post "$1" activate.php "$5" "csrf=$(token "$TMP/a.html")" "student_id=$2" "password=$3" "password_confirm=$4"
}
GENERIC='This Student ID cannot be activated'
```

Các test:

```bash
# T24 login page links to activation; activation succeeds and greets with name + department
get z login.php "$EV/T24_login_link.html"
activate a7 DEMO007 'NewPass#7' 'NewPass#7' "$EV/T24_activate_ok.html"
grep -q 'href="activate.php"' "$EV/T24_login_link.html" \
 && grep -q '<h1>Available events</h1>' "$EV/T24_activate_ok.html" \
 && grep -q 'Welcome, Demo Member Seven (Media). Your password has been set.' "$EV/T24_activate_ok.html" \
 && grep -q 'Log out (Demo Member Seven)' "$EV/T24_activate_ok.html"
result T24 "DEMO007 sets a password and lands on events with a welcome" $?

# T25 the new password works; activating again is refused and the password is unchanged
get a7 logout.php "$TMP/o.html"
login n7 DEMO007 'NewPass#7' "$EV/T25_login_new_password.html"
activate r7 DEMO007 'Other#Pass1' 'Other#Pass1' "$EV/T25_activate_again.html"
login m7 DEMO007 'NewPass#7' "$TMP/again.html"
grep -q '<h1>Available events</h1>' "$EV/T25_login_new_password.html" \
 && grep -q "$GENERIC" "$EV/T25_activate_again.html" \
 && grep -q '<h1>Available events</h1>' "$TMP/again.html"
result T25 "New password logs in; second activation refused, password kept" $?

# T26 an already-active demo account and an unknown ID get the identical message
activate d1 DEMO001 'Hijack#123' 'Hijack#123' "$EV/T26_activate_existing.html"
activate dx XYZ999 'Hijack#123' 'Hijack#123' "$EV/T26_activate_unknown.html"
login c1 DEMO001 'Demo@2026' "$TMP/d1.html"
grep -q "$GENERIC" "$EV/T26_activate_existing.html" && grep -q "$GENERIC" "$EV/T26_activate_unknown.html" \
 && grep -q '<h1>Available events</h1>' "$TMP/d1.html"
result T26 "Existing and unknown IDs get the same refusal; DEMO001 password unchanged" $?

# T27 mismatched or short passwords are rejected and nothing is saved
activate p8 DEMO008 'LongEnough1' 'LongEnough2' "$EV/T27_mismatch.html"
activate q8 DEMO008 'short1' 'short1' "$EV/T27_too_short.html"
n=$($SQL "SELECT COUNT(*) FROM users WHERE student_id='DEMO008' AND password_hash IS NULL")
[ "$n" = "1" ] && grep -q 'Passwords do not match' "$EV/T27_mismatch.html" \
 && grep -q 'at least 8 characters' "$EV/T27_too_short.html"
result T27 "Mismatch and short password rejected; DEMO008 still not activated" $?

# T28 surrounding spaces in the Student ID are ignored
activate s8 ' DEMO008 ' 'Spaces#888' 'Spaces#888' "$EV/T28_trimmed_id.html"
grep -q 'Welcome, Demo Member Eight (Logistics)' "$EV/T28_trimmed_id.html"
result T28 "Student ID with spaces around it activates" $?

# T29 a logged-in member opening activate.php is sent to events
get u4 activate.php "$EV/T29_logged_in.html"
grep -q '<h1>Available events</h1>' "$EV/T29_logged_in.html"
result T29 "activate.php redirects a logged-in member to events" $?

# T30 missing CSRF token is refused
post z activate.php "$EV/T30_no_csrf.html" "student_id=DEMO008" "password=NoToken#1" "password_confirm=NoToken#1"
grep -q 'This form has expired' "$EV/T30_no_csrf.html" && ! grep -q 'Welcome,' "$EV/T30_no_csrf.html"
result T30 "Activation without CSRF token does nothing" $?
```

(T29 dùng jar `u4` đã đăng nhập từ T01; T30 chạy sau T28 nên DEMO008 đã kích hoạt, chỉ kiểm tra không có lời chào.  `check_csrf()` trả trang "This form has expired" với mã 400.)

- [ ] **Step 2: Chạy, xác nhận T24–T30 FAIL**

Run: `bash tests/run_tests.sh`
Expected: T24–T30 FAIL (chưa có trang), T01–T23 PASS.

- [ ] **Step 3: Viết `ec-events/activate.php`**

Theo cấu trúc của `login.php`:
- Đầu file: `require_once __DIR__ . '/helpers.php';` và nếu `$_SESSION['user_id']` có giá trị thì `redirect('events.php')`.
- POST: `check_csrf()`; `$student_id = trim(...)`; mật khẩu không trim.
- Thứ tự kiểm tra: khớp → `Passwords do not match.`; độ dài `strlen < 8` → `Password must be at least 8 characters.`; rồi `UPDATE users SET password_hash = ? WHERE student_id = ? AND password_hash IS NULL` với `password_hash($password, PASSWORD_DEFAULT)`.
- `rowCount() === 0` → câu lỗi chung trong Global Constraints.
- Thành công: `SELECT user_id, full_name, department FROM users WHERE student_id = ?`; `session_regenerate_id(true)`; set `$_SESSION['user_id']` (int) và `$_SESSION['full_name']`; `flash(...)` câu chào; `redirect('events.php')`.
- Giao diện: `page_header('Set your password')`, `show_flash()`, `show_error()` khi có lỗi; form gồm `student_id` (giữ lại giá trị đã nhập, `autocomplete="username"`), `password` và `password_confirm` (`type="password"`, `autocomplete="new-password"`, `minlength="8"`, `required`), nút `Set password`; dòng cuối `<p>Already have a password? <a href="login.php">Log in</a></p>`; `page_footer()`. Label và `aria-invalid` theo cách `login.php` làm.

- [ ] **Step 4: Thêm link vào `login.php`**

Sau `</form>`: `<p>First time? <a href="activate.php">Set your password</a></p>`.

- [ ] **Step 5: Chạy lại, xác nhận PASS**

Run: `bash tests/run_tests.sh`
Expected: `Failed: 0`, có đủ PASS cho T24–T30.

- [ ] **Step 6: Cập nhật tài liệu**

- `README.txt`: thêm dòng `activate.php     first-time password for listed members who have none yet` vào Files; thêm DEMO007 và DEMO008 vào bảng với ghi chú `not activated – use "Set your password" first`; sửa câu "4 tables" nếu cần (không đổi); dòng đầu `run_tests.sh` sửa thành `T01–T30`.
- `Tinh_nang_mo_rong_EC.md`: thêm mục "Member tự đặt mật khẩu lần đầu", ghi rõ là ngoài đề (đề cho phép pre-populate), lợi ích, và rủi ro "biết ID của người khác thì kích hoạt trước được", khắc phục khi dùng thật bằng mã xác nhận qua email trường.

- [ ] **Step 7: Commit**

```bash
git add ec-events/activate.php ec-events/login.php ec-events/README.txt Tinh_nang_mo_rong_EC.md tests/run_tests.sh tests/evidence
git commit -m "feat: first-time password activation for listed EC members"
```

`ec-events.zip` (file nộp) không tạo lại trong kế hoạch này; người dùng tự quyết định có nộp kèm tính năng ngoài đề hay không.
