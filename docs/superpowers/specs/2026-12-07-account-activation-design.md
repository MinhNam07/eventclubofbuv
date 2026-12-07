# Thiết kế: member EC tự đặt mật khẩu lần đầu (ec-events)

**Ngày:** 07/12/2026
**Trạng thái:** bản nháp chờ duyệt. Đây là tính năng ngoài đề.
**Cỡ việc:** nhỏ. Thêm 1 trang, sửa 1 dòng schema, sửa vài dòng ở `login.php`, thêm dữ liệu mẫu và test.

## 1. Mục đích và lý do

Đề cho phép tạo sẵn tài khoản ("pre-populate the users ... so that you don't need to implement the sign-up form"). Bản hiện tại làm đúng như vậy với 6 tài khoản DEMO. Người dùng muốn thêm một cách để member tự vào hệ thống mà vẫn đúng đề:

- EC có sẵn **danh sách member kèm Student ID** trong database.
- Lần đầu, member nhập Student ID và **tự đặt mật khẩu**. Chỉ ID có trong danh sách mới đặt được.
- Từ lần sau, member đăng nhập bằng Student ID và mật khẩu, như hiện tại.
- Kích hoạt xong, member thấy họ tên và ban của mình, lấy từ danh sách ("lưu data rồi truy xuất ra cho người dùng").

Cách đăng nhập chỉ bằng Student ID đã bị loại vì đề yêu cầu "login with a username and password" và "validate their credentials".

## 2. Mục tiêu, ngoài phạm vi và điều phải tránh

**Mục tiêu**
- Member có trong danh sách và chưa có mật khẩu thì tự đặt mật khẩu được, rồi vào thẳng site.
- Người ngoài danh sách không tạo được tài khoản.
- Tài khoản đã có mật khẩu thì không đặt lại qua trang này được.

**Ngoài phạm vi:** quên mật khẩu (đề nói không cần), đổi mật khẩu, xác nhận qua email, trang hồ sơ riêng, giao diện core team để thêm member.

**Điều phải tránh**
- Làm hỏng `login.php` hoặc 6 tài khoản DEMO, hay làm 16 test hiện có bị fail.
- Báo lỗi khác nhau tùy trường hợp, làm lộ việc một ID có trong EC hay đã kích hoạt chưa.
- Thêm CSS hoặc JavaScript.

## 3. Các cách đã cân nhắc

| Cách | Mô tả | Đánh đổi |
|---|---|---|
| **A. Trang riêng `activate.php` (đã chọn)** | Trang login có link "First time? Set your password". Một form gồm Student ID, mật khẩu mới, nhập lại mật khẩu. | Không động vào luồng login đã test. Ít lộ thông tin. |
| B. Gộp vào login, làm hai bước | Nhập ID trước, hệ thống quyết định hiện ô "mật khẩu" hay "đặt mật khẩu". | Phải sửa login và test của nó. Gõ thử một ID là biết ID đó có trong EC không và đã kích hoạt chưa. |
| C. Chỉ cần Student ID | Không có mật khẩu. | Sai đề. Ai biết ID của người khác là đăng nhập thay được. |

Người dùng chọn A.

## 4. Thiết kế

**Database (`database.sql`)**
- `users.password_hash` đổi thành `VARCHAR(255) NULL`. NULL nghĩa là member có trong danh sách nhưng chưa kích hoạt.
- Thêm 2 member chưa kích hoạt: `DEMO007` (Demo Member Seven, Media) và `DEMO008` (Demo Member Eight, Logistics), `password_hash = NULL`. *(Quyết định của Claude: 2 người để test được cả "kích hoạt thành công" lẫn "kích hoạt rồi thì không làm lại được" mà vẫn còn một tài khoản sạch cho người chấm tự thử.)*

**`activate.php` (trang mới)**
- Đã đăng nhập thì chuyển về `events.php`, giống `login.php`.
- Form POST có CSRF, gồm: Student ID, New password, Confirm password. Dùng `autocomplete="username"` và `"new-password"`.
- Kiểm tra theo thứ tự:
  1. Hai ô mật khẩu khớp nhau, dài ít nhất 8 ký tự. *(Quyết định của Claude: một quy tắc độ dài đơn giản, đủ để nêu trong report.)* Sai thì báo lỗi cụ thể về mật khẩu.
  2. `UPDATE users SET password_hash = ? WHERE student_id = ? AND password_hash IS NULL`. Mật khẩu được băm bằng `password_hash()`. Dùng một câu UPDATE có điều kiện nên nếu hai người kích hoạt cùng một ID cùng lúc thì chỉ một người thắng, không cần transaction riêng.
  3. Nếu `rowCount() === 0` (ID không có trong danh sách hoặc đã kích hoạt rồi) thì báo một câu chung: *"This Student ID cannot be activated. Check the ID, or log in if you have already set a password."*
- Thành công: `session_regenerate_id(true)`, lưu `user_id` và `full_name` vào session, flash *"Welcome, {full_name} ({department}). Your password has been set."*, rồi chuyển về `events.php`. Họ tên và ban được đọc lại từ database sau khi UPDATE và được escape khi in ra.

**`login.php`**
- Thêm link `First time? Set your password` trỏ tới `activate.php`, đặt dưới nút Log in.
- Tài khoản có `password_hash` NULL thì đi theo nhánh sai mật khẩu, với cùng câu báo lỗi hiện tại. Phải kiểm tra NULL trước khi gọi `password_verify` để PHP 8 không báo deprecation.

**Test (`tests/run_tests.sh`)**, tiếp số từ test cuối hiện có:
- Kích hoạt DEMO007 thành công: chuyển về events và thấy lời chào có họ tên và ban.
- Log out, rồi đăng nhập lại DEMO007 bằng mật khẩu vừa đặt: thành công.
- Kích hoạt lại DEMO007: báo lỗi chung.
- Kích hoạt DEMO001 (đã có mật khẩu): báo lỗi chung, mật khẩu cũ vẫn dùng được.
- ID không có trong danh sách: báo lỗi chung, giống hệt câu ở trên.
- Hai ô mật khẩu không khớp, hoặc mật khẩu ngắn hơn 8 ký tự: báo lỗi, DB không đổi.
- Đăng nhập DEMO008 (chưa kích hoạt) với mật khẩu bất kỳ: báo "Incorrect Student ID or password."
- 16 test cũ vẫn đạt.

**Tài liệu**
- `README.txt`: thêm `activate.php` vào danh sách file, thêm DEMO007 và DEMO008 vào bảng tài khoản kèm ghi chú "chưa kích hoạt".
- `Tinh_nang_mo_rong_EC.md`: thêm mục này là tính năng ngoài đề.
- Gợi ý cho report, không nằm trong code: phần Data Management nêu rủi ro "ai biết ID của người khác thì kích hoạt trước được" và cách khắc phục khi dùng thật (mã xác nhận gửi qua email trường).

## 5. Để người làm tự quyết

Câu chữ hiển thị, vị trí link, tên các hàm phụ nếu cần tách.
