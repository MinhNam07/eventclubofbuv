# Kế hoạch cải thiện thiết kế report CSCU9B3

Soát ngày 18/12/2026 trên `Report_final.docx` (xuất PDF, 16 trang) và `Report_final.md`, theo tiêu chí của impeccable (chế độ **Read**: cấu trúc phục vụ việc hiểu) và các luật về chữ, khoảng trắng và hình ảnh của taste-skill.

**Phạm vi đã chốt từ đề bài:** đề ghi *"no need to use CSS or JavaScript to enhance the appearance of your website"*. Vì vậy giao diện web trơn là đúng ý đồ, và kế hoạch này **không** thêm CSS. Phần cần làm đẹp là bản report và cách nó trình bày ảnh chụp màn hình.

---

## A. Hiện trạng: điểm tốt

- Nội dung chắc: đủ 6 mục đúng thứ tự, use case không lẫn chi tiết kỹ thuật, có đối chiếu test với từng bước use case.
- Giọng văn đúng yêu cầu: UK English, câu ngắn, không có từ sáo rỗng ("seamless", "robust"…), xưng "I" có chừng mực.
- Sơ đồ 1–3 vẽ lại sạch, đánh số và có chú thích; khối code có nền xám, dễ tách khỏi văn bản.

## B. Vấn đề, xếp theo mức độ

### P1: ảnh hưởng rõ đến người chấm

1. **Khoảng trắng chết giữa bài.** Trang 6 trống khoảng 50%, trang 11 trống 60%, trang 13 trống 50%, trang 12 trống 25%. Nguyên nhân là ảnh lớn bị đẩy sang trang sau, kèm thiết lập "keep with next" và ngắt trang trước tiêu đề. Bài 16 trang có thể gọn còn khoảng 13 trang.
2. **Ảnh chụp màn hình không đồng bộ.** Hình 4 và 8 là ảnh dọc bị thu nhỏ (chữ trong ảnh chỉ khoảng 6–7pt, khó đọc khi in). Hình 5, 6 và 9 lại kéo hết bề ngang. Mỗi ảnh một tỉ lệ, viền xám 1px, chữ Times của trình duyệt to nhỏ khác nhau.
3. **Căn đều hai bên (justify) gây "sông chữ".** 58 đoạn đang căn `both`. Khi có code inline hoặc dòng ngắn, khoảng cách giữa các từ bị giãn rõ, ví dụ "SELECT … FOR UPDATE" ở trang 8, "ON DUPLICATE KEY UPDATE" ở trang 9, bước 5 của use case và gạch đầu dòng "Sensitive free text".
4. **Bảng test khó dò.** Thứ tự ID không liên tục (T06 → T21 → T07…, T22 đứng trước T17, T31 trước T28). Đoạn văn đối chiếu ở trang 10 là một khối dày đặc mã test (T01–T04 và T23–T31…), người chấm phải tự lắp lại.

### P2: làm giảm độ chuyên nghiệp

5. **Thang chữ lệch.** H1 khoảng 28pt so với chữ thân 12pt (tỉ lệ khoảng 2,3), nên dòng "6. Data Management Considerations" chiếm cả bề ngang. H2 và H3 gần như cùng cỡ. Đề xuất: H1 20pt, H2 14pt, H3 12pt đậm, chữ thân 11pt, dãn dòng 1,3, mỗi dòng khoảng 70–80 ký tự.
6. **Chữ trong sơ đồ quá nhỏ.** Nhãn quan hệ ở Hình 3 ("makes", "is booked in", "is split into") chỉ khoảng 4pt, không đọc được. Ký hiệu cardinality bị mờ. Nhãn mũi tên ở Hình 1 khoảng 8pt và đặt lệch khỏi mũi tên.
7. **Tiêu đề chạy (running header) sai ngữ cảnh.** Trang 4 ghi "1. Use Case" dù mục 2 bắt đầu ở đó. Header đang lấy tiêu đề đầu tiên của trang; nên lấy tiêu đề cuối cùng, hoặc chỉ giữ số trang.
8. **Mục lục quá chi tiết.** Mục lục đang hiện cả "Preconditions" và "Outcomes" (đây là nhãn trong use case, không phải mục), và tràn sang trang riêng. Nên chỉ giữ cấp 1 và các mục cấp 2 có nội dung thật.
9. **Trang bìa nặng phía trên.** Khối tên dự án đặt ở 1/3 trang, không có số từ và không có dòng AI coversheet. Ba ô `[TODO]` vẫn tô vàng.
10. **Dấu câu kiểu máy.** Ngoặc kép và nháy thẳng (`"…"`, `member's`) thay vì dấu cong (‘…’ / ’) theo UK. Tham khảo không có link bấm được, và kiểu trích dẫn không đồng nhất: mục "UK GDPR:" có tiền tố, các luật Việt Nam theo kiểu author-date nhưng trong bài không trích bằng năm.

### P3: chau chuốt câu chữ

11. Chú thích Hình 9 phải gánh lời giải thích ("hence 7 Dec 2026"). Nên chuyển câu đó vào văn bản và giữ chú thích một dòng.
12. Đoạn **bookings** ở mục 3 dài khoảng 150 từ, nên tách thành: khoá → ràng buộc → cách huỷ.
13. Đoạn đầu mục 2 dài khoảng 110 từ, gồm cả ba tầng. Hình 1 đã thể hiện việc này, nên rút gọn thành ba câu, mỗi tầng một câu.
14. Câu "The site currently runs on Vietnam time" nghe như lý do kỹ thuật cho một luận điểm pháp lý. Nên viết lại: *"Because I developed it in Vietnam (server time +07:00), I also note…"*.
15. "core team members" mơ hồ. Nên ghi rõ, ví dụ "the shift coordinators".
16. Số từ phần văn xuôi khoảng 2.660 (không tính code, bảng, chú thích), hơi vượt mục tiêu 2.200–2.600. Các mục 12–13 ở trên tự cắt được khoảng 80–100 từ.
17. **Rủi ro nội dung, không phải thiết kế:** đề viết "build and **deploy**", còn report nói rõ là không deploy. Đây là quyết định bạn đã chốt; chỉ nhắc để bạn chắc rằng câu giải thích ở mục 2 và mục 6 đủ thuyết phục.

### Giao diện web (chỉ thể hiện qua ảnh chụp)

Không thêm CSS. Dưới đây là vài lỗi HTML/câu chữ có thể sửa mà không đổi phong cách. Tất cả đều **tuỳ chọn**, vì sửa thì phải chạy lại test và chụp lại ảnh:
- Trang chi tiết sự kiện: phần mô tả nằm *sau* nút đăng ký; nên đưa lên trước form.
- Cách gọi số chỗ không đồng nhất: "6 shift places left" và "1 place left".
- Thông báo flash ("Withdrawn from 1 shift.") chỉ là chữ đậm nhỏ, dễ lẫn với nội dung; có thể dùng `<p role="status"><strong>`.
- Cột "Cancellation" trong My bookings nên đổi tên thành "Withdraw".

---

## C. Kế hoạch thực hiện

**Đã chốt (18/12/2026):** làm cả 8 bước; sửa các lỗi HTML/câu chữ nhỏ trên site (không thêm CSS); dựng `.docx` từ Markdown nhưng **giữ các thiết lập trong file Word hiện tại**:
- Khổ A4; lề trên 2,6 cm, dưới 2,4 cm, trái/phải 3,0 cm; header 1,3 cm.
- Chữ thân Cambria 11,5pt, **căn đều hai bên**, cách sau đoạn 6pt, dãn dòng 1,15.
- Code dùng chữ đơn cách trên nền xám, chú thích hình in nghiêng và căn giữa.

Vì giữ căn đều, cách chữa giãn chữ là: bật tự động ngắt từ (auto-hyphenation), căn trái riêng cho khối code, ô bảng, chú thích và tham khảo, và cho phép ngắt dòng trong code inline dài.

Thứ tự theo hiệu quả trên rủi ro. Mỗi bước kiểm tra lại bằng cách xuất PDF và xem từng trang.

| # | Việc | Chi tiết | Kết quả mong đợi |
|---|---|---|---|
| 0 | **Sửa nhỏ trên site** | Đưa mô tả lên trước form ở `event.php`; thống nhất cách gọi "places left"; thông báo flash dùng `<p role="status"><strong>`; đổi tên cột "Cancellation" thành "Withdraw"; chạy lại `tests/run_tests.sh` (phải 32/32 pass); cập nhật `Nop_bai/ec-events.zip` | Site nhất quán, test vẫn xanh |
| 1 | **Thang chữ** | Giữ chữ thân như trên; H1 khoảng 20pt, H2 14pt, H3 12pt đậm; khoảng cách trên tiêu đề lớn hơn dưới; code inline cùng x-height với chữ thân | Phân cấp rõ, giãn chữ giảm hẳn |
| 2 | **Chuẩn hoá ảnh chụp màn hình** | Chụp lại cùng cửa sổ 1000px, cắt sát nội dung, cùng tỉ lệ in (chữ trong ảnh ≥ 9pt); bỏ viền 1px, thay bằng nền xám rất nhạt hoặc không viền | Sáu ảnh trông như một bộ |
| 3 | **Dàn trang lại mục 5** | Ghép Hình 4 và 8 (hai trang danh sách, trước và sau khi rút) thành cặp đặt cạnh nhau; Hình 6 và 7 cũng đặt cạnh nhau; cho ảnh nằm ngay sau đoạn văn nhắc đến nó; bỏ "keep with next" thừa | Trang 11–14 không còn khoảng trống |
| 4 | **Bảng test** | Sắp ID tăng dần (T05b → T05a/T05b hoặc đổi thành T32); thêm cột "Use case step / Function"; thay đoạn văn dày đặc mã test bằng một ma trận nhỏ 4 chức năng × ID | Người chấm thấy độ phủ test trong một lượt nhìn |
| 5 | **Sơ đồ** | Vẽ lại Hình 3 với nhãn quan hệ ≥ 8pt và ký hiệu crow's foot rõ; Hình 1 đặt nhãn sát mũi tên; xuất SVG/PNG 2× | Đọc được khi in A4 |
| 6 | **Khung tài liệu** | Header chỉ giữ số trang (hoặc lấy tiêu đề cuối trang); mục lục chỉ cấp 1–2; trang bìa thêm "Word count" và "AI use: see coversheet" | Bìa và mục lục gọn, đúng |
| 7 | **Câu chữ** | Các mục 11–16 ở trên; đổi dấu thẳng sang dấu cong; tham khảo theo Harvard thống nhất, có link và "Accessed: …" | Khoảng 2.550 từ, giọng văn giữ nguyên |
| 8 | **Kiểm tra cuối** | Xuất PDF, xem cả 16 (hoặc ~13) trang; đối chiếu code snippet với code thật; điền 3 ô TODO | Bản sẵn sàng nộp |

**Cách làm:** sửa `Report_final.md` làm bản gốc, rồi dùng một script dựng `.docx` với style định nghĩa một lần (Normal, Heading 1–3, Caption, Code, Table), lấy thông số từ file Word hiện tại như đã chốt ở trên. Sau đó xuất PDF qua Word để kiểm tra. Như vậy lần sau sửa chữ thì định dạng không vỡ. Bản `Report_final.docx` cũ được giữ lại thành `Report_final_v1.docx`.

**Không làm:** thêm CSS hoặc JavaScript vào site, đổi cấu trúc 6 mục, đổi bất kỳ quyết định nào đã chốt trong `Tong_hop_viet_report.md` mục 0.
