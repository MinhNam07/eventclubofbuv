# Kế hoạch xây dựng website đăng ký sự kiện và ca trực cho Event Club of BUV

**Mục tiêu:** Thành viên EC đăng nhập bằng Student ID, chọn sự kiện hoặc ca trực và được xác nhận ngay khi còn chỗ. Core team dùng danh sách này để phân công nhiệm vụ sau. Giao diện dùng tiếng Anh và ưu tiên điện thoại.

## 1. Phạm vi assignment CSCU9B3

- Xây dựng bằng HTML, PHP và MySQL. Chuẩn bị đúng **5 sự kiện mẫu**, gồm cả sự kiện cả ngày và sự kiện chia ca. Tên, poster và phong cách hình ảnh sẽ chốt sau.
- Chức năng theo đề gồm đăng nhập, hiển thị sự kiện còn chỗ và số chỗ còn lại, đăng ký, xem booking cá nhân và hủy booking. Có thể tạo sẵn tài khoản.
- Phần mở rộng phục vụ EC gồm chọn nhiều ca, báo bận, cảnh báo trùng lịch, hồ sơ member, quyền core team, CSV và Google Sheets. Đề chưa công bố rubric hoặc điểm thưởng cho các tính năng này.
- Phát triển và kiểm thử trên local trước. Đề có yêu cầu triển khai website. Hosting sẽ chọn sau với ngân sách 0 đồng. Vercel là một lựa chọn cần kiểm tra khả năng chạy PHP và kết nối MySQL.

## 2. Workflow của member

```mermaid
flowchart TD
    A["Log in with Student ID"] --> B["Available events"]
    B --> C["Event details"]
    C --> D{"Can you attend?"}
    D -->|No| E["I can't attend"]
    D -->|Yes| F{"Event format"}
    F -->|All day| G["Confirm attendance"]
    F -->|Shifts| H["Select shifts"]
    H --> I{"Schedule overlap?"}
    I -->|No| J["Confirm selected shifts"]
    I -->|Yes| K["Review conflicting times"]
    K -->|Change selection| H
    K -->|Confirm anyway| J
    J --> L["My registrations"]
    G --> L
    L --> M["Select shifts to cancel"]
    M --> N["Enter reason and confirm"]
```

| Màn hình | Nội dung và hành động |
|---|---|
| Available events | Card có poster, tên, ngày, loại sự kiện và số chỗ. Hiện sự kiện theo thời điểm đăng từ mới đến cũ. Việc sửa poster hoặc mô tả giữ nguyên thứ tự. |
| Event details | Sau tên, thời gian và địa điểm, đặt khối đăng ký trước phần mô tả dài để member xem được giờ trực ngay. |
| Sự kiện cả ngày | Một nút **Confirm attendance** và lựa chọn **I can’t attend**. |
| Sự kiện chia ca | Checkbox cho từng ca, kèm giờ và số chỗ. Nút xác nhận phản ánh số ca đã chọn, ví dụ **Confirm 2 shifts**. Ca đã đầy ghi **Full**. |
| My registrations | Hiện các ca đã nhận, kể cả khi sự kiện đã đầy. Cho chọn hủy một ca hoặc toàn bộ ca của sự kiện. |
| My profile | Member tự sửa họ tên, ban, cohort, số điện thoại, email BUV và email cá nhân. Student ID dùng để đăng nhập và được giữ cố định. Tên và ban là thông tin cần cho danh sách nhân sự. Các trường liên hệ là tùy chọn trong bản demo. |

## 3. Quy tắc booking

1. **Mọi ban đều được đăng ký.** Department dùng để theo dõi và phân công. Core team có thể đặt mức nhân sự tối thiểu và sức chứa tối đa cho mỗi ca. Ví dụ, ca cần ít nhất 6 người, tối đa 12 và đã có 8 người thì vẫn còn 4 chỗ.
2. **Đơn vị giữ chỗ là ca.** Sự kiện cả ngày có một ca. Với sự kiện nhiều ca, card ghi tổng số suất ca còn trống, ví dụ **8 shift places left**. Khi toàn bộ ca đầy, sự kiện được ẩn khỏi Available events. Hủy booking sẽ trả chỗ ngay.
3. **Xác nhận ngay khi còn chỗ.** Một member có thể nhận nhiều ca, mỗi ca chỉ giữ một chỗ. Hai người cùng chọn suất cuối thì chỉ một người nhận được xác nhận. Nếu một ca vừa đầy trong lúc member chọn nhiều ca, báo ca đã đầy, giữ các lựa chọn hợp lệ trên form và yêu cầu xác nhận lại.
4. **Trùng lịch chỉ tạo cảnh báo.** Hiện tên và giờ của các ca trùng nhau, kể cả giữa hai sự kiện. Member được đổi lựa chọn hoặc bấm **Confirm anyway**.
5. **Báo bận áp dụng cho cả sự kiện.** Phân biệt người báo bận với người chưa phản hồi. Member có thể đổi ý và đăng ký khi còn chỗ. Nếu đang giữ ca, thao tác báo bận phải hiển thị các ca sắp hủy và yêu cầu lý do trước khi xác nhận.
6. **Hủy cần lý do tự điền.** Khi lý do trống, booking vẫn có hiệu lực. Hạn báo đúng giờ là **trước 21:00 ngày liền trước ngày bắt đầu sự kiện**, theo giờ Việt Nam. Ví dụ, sự kiện ngày 15/12 có hạn báo trước 21:00 ngày 14/12.
7. **Quyết định còn mở:** phương án đề xuất cho assignment là cho phép hủy từ 21:00 và ghi **Late cancellation** để core team xử lý. EC chưa chốt việc khóa hủy sau hạn. Mốc giờ và chính sách sau hạn cần dễ thay đổi khi đưa vào dùng thật.

## 4. Core team và Google Sheets

Core team đăng nhập bằng tài khoản riêng để tạo sự kiện cả ngày hoặc chia ca, sửa thông tin, theo dõi nhân sự, lọc theo ban và xem lý do hủy. Cho phép xóa bản nháp chưa có booking. Sự kiện đã có người đăng ký dùng **Archive** để giữ lịch sử.

**MySQL lưu booking chính thức.** Core team có hai cách lấy danh sách: tải CSV từng sự kiện hoặc xem một Google Sheet đồng bộ một chiều, mỗi tab tương ứng một sự kiện. Hiển thị lần đồng bộ gần nhất và nút **Sync again**. Nếu Sheets tạm mất kết nối, vẫn giữ booking đã xác nhận trong MySQL. Lần đồng bộ lại cập nhật đúng dòng hiện có.

| Full name | Student ID | Department | Event response | 08:00–10:00 | 13:00–15:00 |
|---|---|---|---|---|---|
| Demo Member A | DEMO001 | Operations | Attending | Confirmed | Cancelled |
| Demo Member B | DEMO002 | Media | Unavailable | — | — |
| Demo Member C | DEMO003 | Operations | No response | — | — |

- Khởi tạo danh sách member được mời cho mỗi sự kiện để core team theo dõi cả **No response**.
- Hủy riêng một ca thì tô đỏ ô ca đó và hiện chữ **Cancelled**. Khi hủy toàn bộ, tô đỏ tên và hiển thị trạng thái hủy. Sự kiện cả ngày dùng một cột **Attendance**.
- Sheet mặc định chỉ chứa tên, Student ID, ban và trạng thái tham gia. Core team xem lý do hủy riêng trên website.
- Để giảng viên xem, dùng Sheet demo với dữ liệu giả, cấp quyền **Viewer** cho toàn bộ file và đưa link vào report. Có thể xuất thêm XLSX để giữ đủ 5 tab và màu khi mở offline. Gói nộp vẫn cần bản export MySQL dạng SQL.

## 5. Database và kiến trúc

Trình duyệt gửi form HTML đến PHP. PHP kiểm tra phiên đăng nhập, quyền và quy tắc booking, sau đó đọc hoặc ghi MySQL và trả kết quả cho member. Danh sách CSV và Google Sheets được tạo từ trạng thái đã lưu thành công trong MySQL.

| Bảng | Dữ liệu và quan hệ chính |
|---|---|
| users | Một tài khoản cho mỗi member hoặc core team. Student ID duy nhất, mật khẩu đã băm, vai trò và thông tin hồ sơ. |
| events | Tên, poster, mô tả, địa điểm, loại sự kiện, ngày bắt đầu, thời điểm đăng và trạng thái. |
| shifts | Mỗi ca thuộc một event, có giờ bắt đầu/kết thúc, minimum crew và maximum places. |
| bookings | Liên kết user với shift. Lưu trạng thái, thời điểm xác nhận/hủy, lý do hủy và dấu hiệu hủy muộn. Chỉ booking đang hiệu lực chiếm chỗ. |
| event_responses | Lưu phản hồi báo bận cấp sự kiện của member. Booking còn hiệu lực cho biết member đang tham gia. Lịch sử hủy và phản hồi báo bận giúp phân biệt với người chưa phản hồi. |

Quan hệ chính để vẽ ER diagram là **một event có nhiều shift**, **một member có thể nhận nhiều shift** và **một shift có nhiều member**. Bảng bookings biểu diễn quan hệ nhiều–nhiều giữa users và shifts.

## 6. Thứ tự triển khai và kiểm thử

| Giai đoạn | Công việc | Tiêu chí hoàn thành |
|---|---|---|
| 1. Database và login | Tạo schema, 5 event mẫu và tài khoản theo hai vai trò. | Import SQL vào database trống thành công. Login đúng/sai cho kết quả mong đợi. Member không truy cập được trang core team. |
| 2. Luồng đăng ký | Làm danh sách, details, đăng ký, báo bận, cảnh báo trùng giờ, xem và hủy booking. | Hai tài khoản cùng chọn chỗ cuối chỉ tạo một booking thành công. Sự kiện đầy biến mất khỏi danh sách và hiện lại khi có chỗ. |
| 3. Hồ sơ và quản trị | Cho sửa hồ sơ cá nhân, tạo/sửa/archive sự kiện và xem danh sách nhân sự. | Member chỉ sửa hồ sơ và booking của mình. Core team nhìn được số người đã nhận, còn thiếu và danh sách theo ban. |
| 4. CSV và Sheets | Xuất CSV, sau đó đồng bộ Sheet một chiều và định dạng trạng thái. | Hủy riêng ca chiều vẫn giữ ca sáng trên cả web, MySQL và Sheet. Đồng bộ lại không tạo dòng trùng. |
| 5. Nghiệm thu | Test booking trùng, cảnh báo trùng lịch, thiếu lý do hủy, mốc 20:59/21:00, lỗi đồng bộ và khôi phục từ bản SQL. | Lưu kết quả thực tế trên giao diện và đối chiếu database. Kiểm tra lại được từ ZIP với đúng 5 event mẫu. |

## 7. Report và bài nộp

Use case đề xuất là **An EC member registers for a shift**. Ở nhánh thành công, member chọn ca còn một chỗ, xác nhận và thấy ca trong My registrations. Ở nhánh thất bại, người khác vừa nhận chỗ cuối, member được thông báo và có thể chọn ca khác.

Báo cáo gồm **Use Case, Architecture Design, Database Design, Implementation, Testing và Data Management Considerations**. Use Case viết theo góc nhìn người dùng. Phần kiến trúc trình bày sơ đồ browser–server–database. Phần database có ER diagram và giải thích khóa chính, khóa ngoại. Phần implementation dùng một số đoạn HTML/PHP/SQL tiêu biểu. Testing ghi kết quả chạy thực tế. Phần quản lý dữ liệu thảo luận quyền truy cập, phạm vi chia sẻ hồ sơ và lý do hủy, cùng các vấn đề pháp lý và đạo đức.

**Hồ sơ nộp:** report, ZIP mã nguồn chứa file database .sql và AI coversheet ghi rõ cách dùng AI theo AIAS Level 5. Xem deadline trên Canvas.

## Tài liệu tham chiếu

- Đề bài gốc: CSCU9B3 PHP Assignment-2-1.docx, mục Implementation, Testing, Submission và AI Use.
- [GOV.UK Design System — Checkboxes](https://design-system.service.gov.uk/components/checkboxes/)
- [Google Drive Help — Chia sẻ và quản lý quyền truy cập](https://support.google.com/drive/answer/2494822)
