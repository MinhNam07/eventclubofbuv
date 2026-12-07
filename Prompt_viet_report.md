# Prompt để nhờ Claude viết report

**Cách dùng:** mở một cuộc trò chuyện mới trên claude.ai, đính kèm các file dưới đây, rồi dán toàn bộ phần prompt (nằm giữa hai đường kẻ) vào.

File cần đính kèm:
1. `CSCU9B3 PHP Assignment-2-1.docx` — đề bài.
2. `Tong_hop_viet_report.md` — ghi chú, quyết định đã chốt, bản nháp 6 phần.
3. `Nop_bai/ec-events.zip` — code bản nộp (để Claude kiểm tra code snippet).
4. Các ảnh bạn chọn trong `Anh_report/` (5–6 ảnh).

---

You are helping me write the final report for my university assignment, CSCU9B3 PHP Assessment 2026. I am attaching:

- the assignment brief (`CSCU9B3 PHP Assignment-2-1.docx`);
- my notes and a first draft (`Tong_hop_viet_report.md`). Section 0 is in Vietnamese and lists the decisions I have already made; the rest is an English draft of all six sections;
- the submitted code (`ec-events.zip`), including `database.sql`;
- the screenshots I will use (files named `Fig…_T…png`).

**Task:** turn the draft into a finished report that I can paste into Word and submit as a PDF.

**Requirements from the brief (do not miss any):**
- Exactly these six sections, in this order, with these headings: 1 Use Case, 2 Architecture Design, 3 Database Design, 4 Implementation, 5 Testing, 6 Data Management Considerations.
- Use Case: a single use case from the user's point of view, with successful and unsuccessful outcomes, and **no** technical details (no tables, SQL, PHP or architecture).
- Architecture Design: describe the browser, server and database and the flow of data and commands between them, with a diagram.
- Database Design: entities and attributes, an ER diagram, justification of primary and foreign keys, and how the design satisfies the use case.
- Implementation: a high-level description of how HTML, PHP and SQL interact, with a small number of short code snippets.
- Testing: show testing against the use case and the required functionality, with a small number of screenshots.
- Data Management Considerations: personal data issues if the site were deployed, covering both technical and legal/ethical points.

**Rules:**
1. **Facts come only from my notes and the code.** Do not invent features, numbers, test results or table columns. If the notes and the code disagree, trust the code and tell me where they differ. Code snippets must be copied from the code (you may shorten them with `// ...`, but do not change what they do).
2. **Keep my decisions** listed in section 0: Student ID is the username; events are split into shifts and places are counted per shift; a full event stays visible only to members who hold one of its shifts; clashes only warn; withdrawing needs a reason and can be marked late; the site was not deployed; two demo members set their own first password.
3. **UK English**, plain and direct, written by one student, in the impersonal voice or first person singular ("The site…", "I chose…"). Avoid filler, hype and phrases such as "seamless", "robust", "leverage", "delve", "in today's digital world". Short paragraphs; bullet lists only where they genuinely help.
4. **Length:** aim for about 2,200–2,600 words, excluding the test table, code and captions. Show the word count of each section at the end.
5. **Figures:** number every figure and give it a one-line caption. Figures 1–3 are the two architecture diagrams and the ER diagram. Keep them as Mermaid code blocks, and also give me a one-line instruction for each saying what to draw if I redraw it in draw.io. Figures 4 onwards are my screenshots; use the captions suggested in section 0 and place each where it supports the text.
6. **Testing:** keep the test table (ID, what was tested, expected, result) and add one or two sentences linking the tests to the use case steps and to each of the four required functions.
7. **References:** add a short References list at the end for any law or standard you mention (for example UK GDPR, Data Protection Act 2018), in a simple consistent style.
8. Put `[TODO: …]` wherever you need information from me (title page: my name, student ID, date). Do not guess personal details.

**Output, in this order:**
1. The complete report, ready to paste, starting with a title page block.
2. A short list of the places where you changed facts or wording from my draft and why.
3. A list of anything I still need to do before submitting (screenshots to insert, TODOs, diagrams to export).

Before writing, if anything in my notes contradicts the brief or the code, list it first and ask me, then wait for my answer.

---

## Sau khi Claude trả lời

- Đọc phần (2) và (3) trước để biết Claude đã đổi gì.
- Kiểm tra lại từng đoạn code trong report so với code thật.
- Sửa giọng văn cho giống bạn.
- AI coversheet: ghi rằng bạn đã dùng Claude để viết nháp và hoàn thiện report từ ghi chú và code của bạn, và bạn đã kiểm tra, sửa lại kết quả.
