# Hướng dẫn cài đặt và sử dụng Skill csn-academic-report-writer

## 1. Cài đặt

Tệp cài đặt: `csn-academic-report-writer.zip` (bên trong có thư mục `csn-academic-report-writer/` với `SKILL.md` ở gốc).

**Trên Claude (web hoặc ứng dụng):**
1. Vào Settings → Capabilities (hoặc mục Skills, tùy phiên bản giao diện), bảo đảm đã bật Skills / Code execution.
2. Chọn tải lên Skill, chọn tệp ZIP, xác nhận.
3. Bật Skill `csn-academic-report-writer` trong danh sách.

Giao diện thay đổi theo phiên bản; nếu không thấy các mục trên, tìm "Skills" trong Settings hoặc xem trang hỗ trợ của Claude.

**Trên Claude Code:** giải nén và chép thư mục `csn-academic-report-writer` vào `~/.claude/skills/` (dùng cho mọi dự án) hoặc `.claude/skills/` trong dự án.

## 2. Chuẩn bị tài liệu trước khi dùng

Mỗi cuộc trò chuyện làm việc nên đính kèm hoặc kết nối thư mục có các tài liệu sau (Skill không tự có dữ liệu của bạn):
- Đề cương chi tiết, quy định hình thức, mẫu báo cáo của Khoa.
- Báo cáo hiện có (.docx; đóng Word nếu cần sửa tệp).
- Tài liệu mô tả đề tài và phân tích nghiệp vụ.
- Sơ đồ: FHD, Use Case, ERD, lớp, DFD (nếu có).
- Tệp SQL, mã nguồn `src/`, `setup/`, README, kết quả chạy kiểm thử.
- Kết quả khảo sát, ảnh chụp màn hình hệ thống chạy thật.

## 3. Cách dùng

Câu lệnh mẫu:
- "Dùng skill csn-academic-report-writer, lập hồ sơ dự án và liệt kê tài liệu còn thiếu."
- "Viết Mở đầu theo đề cương và kết quả khảo sát."
- "Viết mục 3.2.7 quy trình mượn tài sản, dựa trên mã nguồn thật."
- "Đối chiếu Chương 3 với tệp SQL và liệt kê các chỗ lệch."
- "Viết Bảng kịch bản kiểm thử cho chức năng trả tài sản; chỗ chưa chạy để trống."
- "Kiểm tra hình thức toàn bộ báo cáo theo quy định của Khoa."

Mỗi lần Skill trả lời kèm: nội dung đã làm, bằng chứng đã dùng, mục cần xác nhận, mục còn thiếu.

## 4. Quy trình làm việc đề xuất

1. Lập hồ sơ dự án và giải quyết các mã D trong `references/01-ho-so-du-an.md` (đặc biệt D1, D2, D3).
2. Viết theo thứ tự: Chương 3 (đối chiếu, bổ sung) → Chương 4 (khi có ảnh chụp và kết quả chạy thật) → Chương 1, Chương 2 → Chương 5 → Mở đầu → Tóm tắt.
3. Mỗi chương xong, chạy checklist 02 và 03.
4. Cuối cùng chạy checklist 01 và 04.

## 5. Lưu ý

- Skill không tự điền ngày, chữ ký, nhận xét, kết quả kiểm thử, tài liệu tham khảo.
- Sửa tệp .docx: yêu cầu Skill ghi ra bản mới trước, so sánh rồi mới thay bản chính.
- Hồ sơ dự án phản ánh tài liệu đã đọc đến 23/11/2026; khi dự án đổi, yêu cầu cập nhật.
- Trích dẫn: Skill chỉ dùng tài liệu bạn cung cấp hoặc đã kiểm chứng; hãy kiểm tra lại từng mục tham khảo.
