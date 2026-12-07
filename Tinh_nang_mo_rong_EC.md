# Tính năng mở rộng cho EC (chờ thầy duyệt)

> **Trạng thái:** KHÔNG nằm trong bản nộp CSCU9B3. Chỉ triển khai nếu thầy đồng ý, hoặc sau khi nộp xong để EC dùng thật.
> Bản nộp xem ở [Ke_hoach_ban_nop_CSCU9B3.md](Ke_hoach_ban_nop_CSCU9B3.md).

Mỗi mục ghi: tính năng làm gì, cần thay đổi gì trong database, công sức ước lượng, và rủi ro.

---

## 1. Chia ca (shifts)

- **Làm gì:** Một sự kiện có nhiều ca. Member chọn nhiều ca bằng checkbox, nút ghi theo số ca đã chọn (ví dụ **Confirm 2 shifts**). Ca đầy ghi **Full**. Card sự kiện ghi tổng số suất còn trống (ví dụ **8 shift places left**). Sự kiện bị ẩn khi tất cả các ca đều đầy.
- **Database:** Thêm bảng `shifts(shift_id PK, event_id FK, start_at, end_at, capacity, min_crew)`. `bookings` đổi từ `event_id` sang `shift_id`. Sự kiện cả ngày là sự kiện có một ca.
- **Công sức:** Trung bình. Phải sửa mọi truy vấn đếm chỗ (`SUM` theo ca) và form đăng ký nhiều ca. Nếu một ca vừa đầy giữa chừng, phải báo lỗi và giữ lại các lựa chọn còn hợp lệ.
- **Rủi ro:** Lệch câu chữ của đề ("sign up for an event", "events with zero places"), nên phải giải thích thêm trong report.

## 2. Minimum crew

- **Làm gì:** Core team đặt số người tối thiểu cho mỗi ca và xem ca nào còn thiếu người.
- **Database:** Cột `min_crew` trong `shifts` (cần mục 1).
- **Công sức:** Thấp nếu đã có mục 1 và mục 5.

## 3. Báo bận ("I can't attend")

- **Làm gì:** Member báo không tham gia được cả sự kiện. Phân biệt người **báo bận** với người **chưa phản hồi**. Nếu member đang giữ chỗ thì báo bận sẽ hủy booking, sau khi hiện danh sách sẽ bị hủy và yêu cầu nhập lý do.
- **Database:** Bảng `event_responses(user_id FK, event_id FK, response, responded_at, PK(user_id, event_id))`.
- **Công sức:** Trung bình.

## 4. Danh sách được mời / No response

- **Làm gì:** Khởi tạo danh sách member được mời cho mỗi sự kiện để core team theo dõi ai **chưa phản hồi**.
- **Database:** Dùng chung `event_responses` (mục 3), hoặc thêm bảng `invitations`.
- **Công sức:** Thấp nếu đã có mục 3.

## 5. Vai trò core team và trang quản trị

- **Làm gì:** Tài khoản core team tạo sự kiện (cả ngày hoặc chia ca), sửa thông tin, xem nhân sự theo ban và xem lý do hủy. Xóa được bản nháp chưa có booking. Sự kiện đã có booking chỉ được **Archive** để giữ lịch sử.
- **Database:** Cột `role ENUM('member','core')` trong `users`. Cột `status ENUM('draft','published','archived')` trong `events`.
- **Công sức:** Cao. Cần thêm nhiều trang, form và kiểm tra quyền trên từng trang.
- **Rủi ro:** Đề nói rõ không cần chức năng thêm sự kiện.

## 6. Hồ sơ member (My profile)

- **Làm gì:** Member tự sửa họ tên, ban, cohort, số điện thoại, email BUV và email cá nhân. Student ID cố định.
- **Database:** Thêm các cột vào `users`.
- **Công sức:** Thấp.
- **Lưu ý:** Thu thập càng nhiều trường thì càng khó lập luận về tối thiểu hóa dữ liệu (GDPR). Khi dùng thật, chỉ giữ những trường core team thực sự cần.

## 7. Xuất CSV

- **Làm gì:** Core team tải danh sách booking của từng sự kiện dưới dạng CSV.
- **Database:** Không đổi. Chỉ đọc từ MySQL.
- **Công sức:** Thấp, khoảng một file PHP dùng `fputcsv`. Cần có mục 5 để giới hạn quyền tải.

## 8. Đồng bộ Google Sheets một chiều

- **Làm gì:** Mỗi sự kiện tương ứng một tab. Hiện thời điểm đồng bộ gần nhất và nút **Sync again**. Hủy riêng một ca thì tô đỏ ô ca đó và ghi **Cancelled**. Hủy toàn bộ thì tô đỏ tên. Đồng bộ lại cập nhật dòng có sẵn chứ không tạo dòng trùng. MySQL vẫn là nơi lưu dữ liệu chính thức. Sheet chỉ là bản sao để xem.

  | Full name | Student ID | Department | Event response | 08:00–10:00 | 13:00–15:00 |
  |---|---|---|---|---|---|
  | Demo Member A | DEMO001 | Operations | Attending | Confirmed | Cancelled |
  | Demo Member B | DEMO002 | Media | Unavailable | — | — |
  | Demo Member C | DEMO003 | Operations | No response | — | — |

- **Database:** Bảng `sync_log` lưu thời điểm và kết quả mỗi lần đồng bộ.
- **Công sức:** Cao. Cần Google Cloud project, service account, thư viện `google/apiclient` (Composer) và cách xử lý khi mất kết nối.
- **Rủi ro:** Vượt ra ngoài "HTML + PHP + SQL". File credentials **tuyệt đối không được** cho vào ZIP nộp bài. Nếu đưa link Sheet vào report thì Sheet phải chỉ chứa dữ liệu giả và chỉ cấp quyền Viewer.

## 9. Lịch sử hủy nhiều lần

- **Làm gì:** Bản nộp chỉ lưu lý do của lần hủy gần nhất, vì mỗi member chỉ có một dòng booking cho mỗi sự kiện. Nếu cần xem đầy đủ lịch sử (đăng ký, hủy, đăng ký lại), thêm bảng log.
- **Database:** `booking_log(log_id PK, user_id FK, event_id FK, action, reason, created_at)`.
- **Công sức:** Thấp.

## 10. Chính sách sau hạn hủy

- **Làm gì:** Bản nộp cho phép hủy sau 21:00 và chỉ gắn cờ **Late cancellation**. EC chưa chốt có khóa hủy sau hạn hay không. Mốc giờ và chính sách nên để trong file config cho dễ đổi.
- **Công sức:** Thấp.

---

## 11. Member tự đặt mật khẩu lần đầu (đã làm, nhánh `feature/account-activation`)

- **Làm gì:** EC có sẵn danh sách member kèm Student ID nhưng chưa có mật khẩu. Lần đầu, member mở **Set your password** (`activate.php`, link trên trang login), nhập Student ID và mật khẩu mới (tối thiểu 8 ký tự, nhập 2 lần). Thành công thì vào thẳng site và thấy lời chào kèm họ tên, ban. Từ lần sau đăng nhập bằng Student ID + mật khẩu như cũ.
- **Database:** `users.password_hash` cho phép NULL (NULL = chưa kích hoạt). Dữ liệu mẫu thêm DEMO007, DEMO008 chưa kích hoạt. Kích hoạt bằng một câu `UPDATE ... WHERE password_hash IS NULL`, nên không đặt lại được mật khẩu của tài khoản đã có.
- **Ngoài đề:** Đề cho phép tạo sẵn tài khoản ("pre-populate the users ... so that you don't need to implement the sign-up form"). Login vẫn là username + password đúng yêu cầu.
- **Rủi ro (đưa vào Data Management):** Ai biết Student ID của người khác thì kích hoạt trước được. Khi dùng thật cần gửi mã xác nhận qua email trường trước khi cho đặt mật khẩu. ID lạ và ID đã kích hoạt nhận cùng một câu báo lỗi để không lộ ai thuộc EC.
- **Test:** T23–T30 trong `tests/run_tests.sh`.

## Nếu thầy đồng ý: thứ tự đề xuất

1. Mục 5 (vai trò core team), vì các mục 2, 4, 7 cần có quyền core team.
2. Mục 7 (CSV): rẻ và hữu ích ngay.
3. Mục 1 (chia ca), vì mục 2 cần có nó.
4. Mục 3 và 4 (báo bận, no response).
5. Mục 8 (Google Sheets), làm sau cùng vì phụ thuộc nhiều thứ nhất.
