# Báo cáo: tài liệu còn thiếu và điểm cần xác nhận

Lập ngày 23/11/2026 trước khi hoàn thiện Skill. Đây là những gì Skill chưa thể tự quyết hoặc chưa có bằng chứng.

## A. Đã kiểm tra: file báo cáo

Thư mục `Thuc tap do an co so nganh\Báo cáo` có:
- `110124008-bccsn-xdhtqlmtvkktsbmqr.docx` (bản chính, đang mở trong Word, có tệp khóa `~$`)
- `110124008-bccsn-xdhtqlmtvkktsbmqr.pdf` (mới hơn bản DOCX)
- `baocao-dacsn-da24ttb-ngoduonggiabao-quanlytaisanqr.docx` (13 KB, không đọc ra văn bản, có vẻ rỗng)

Tình trạng bản chính: Chương 3 đã viết; Chương 4 viết dở; Chương 1, 2, 5, Mở đầu, tóm tắt, các danh mục, tài liệu tham khảo, phụ lục chưa có nội dung (chi tiết ở `references/01-ho-so-du-an.md`).

## B. Tài liệu chưa đọc (cần đọc hoặc bạn cung cấp trước khi viết phần liên quan)

1. Toàn bộ mã nguồn `src/` (cần cho mô tả chức năng ở 3.3.4 và đối chiếu).
2. `setup/du_lieu_mau.sql`, `setup/tests/`, `setup/HUONG-DAN.md`, phần sau của `NGHIEP-VU.md`.
3. Các sơ đồ gốc: ERD, FHD, Use Case, sơ đồ lớp, `so so.pdf`.
4. Thư mục `Khảo sát/` (phiếu, kết quả khảo sát, bảng dữ liệu mẫu thiết bị, sơ đồ phòng học) và bản ghi âm.
5. Ảnh trong `Design/`, `Ảnh giao diện/`, `Phát thảo giao diện/`.
6. `progress-report/`, `thesis/` trong repository; lịch sử commit Git.
7. Log chạy kiểm thử thật (bộ test tự động và kiểm thử thủ công qua giao diện).
8. Ảnh chụp màn hình hệ thống đã chạy cho Chương 4.
9. Tài liệu tham khảo cho Chương 1 và 2 (sách, tài liệu chính thức của PHP, MySQL, Bootstrap, Chart.js, jsQR, qrcode.js, giáo trình phân tích thiết kế hệ thống).
10. Sơ đồ DFD: chưa thấy trong thư mục; cho biết có hay không.

## C. Điểm cần bạn xác nhận

| Mã | Câu hỏi |
|---|---|
| D1 | Báo cáo ghi 12 bảng, tệp SQL có 13 bảng (thêm `su_co_tai_san`). Sửa báo cáo cho khớp SQL (đưa bảng sự cố vào ERD, mô tả), hay SQL/ERD là bản bạn muốn giữ? |
| D2 | Tài liệu phân tích nghiệp vụ (docx) nói chưa cần quản lý tương thích riêng; báo cáo và `NGHIEP-VU.md` mô tả kiểm tra tương thích hãng/model. Bản nào là chính thức? |
| D3 | Tài liệu tham khảo đánh số theo thứ tự xuất hiện (IEEE chuẩn) hay thứ tự từ điển (quy định chung ghi vậy)? Mẫu PDF phụ lục dùng kiểu khác và là bản tải từ Studocu. Nên hỏi GVHD. |
| D4 | Số trang nội dung hiện tại và có tính phụ lục vào 30 trang không? |
| D5 | Con số "11 bộ test 100% PASS" và "27 trang HTTP 200" trong README: bạn đã chạy và còn log không? Nếu chưa, hãy chạy lại trước khi đưa vào báo cáo. |
| D6 | Dữ liệu mẫu trong 4.2 (17 tài sản, 6 phòng học...) có khớp `du_lieu_mau.sql` không? |
| D7 | Phần nào của dữ liệu thử nghiệm lấy từ khảo sát thật, phần nào do AI tạo? Nơi khảo sát: phòng trực khu E hay các phòng D6, B2, Victory? |
| D8 | Các quy tắc chờ đơn vị thống nhất (ký nhận, giờ hạn trả, xử lý mất hoặc hỏng, thẩm quyền xác nhận kiểm kê): đã được thống nhất chưa, hay nêu là hạn chế? |
| D9 | Tên GitHub repository hiện tại, và GVHD đã là Collaborator chưa? |
| D10 | Quy định ghi `scr`, dự án dùng `src`: coi là lỗi gõ của quy định? |
| E1 | Báo cáo có đưa chức năng "báo cáo sự cố và bảo trì" thành mục riêng không (README có)? |
| E2 | Có đưa mục "Sơ đồ DFD" và "Sơ đồ lớp" vào báo cáo không? |
| E3 | Cỡ chữ tiêu đề chương, mục theo mẫu Khoa; Skill hiện dùng in đậm và Heading của Word, cỡ 13 pt. |
| E4 | Danh sách tài liệu nào (khảo sát, ghi âm) được phép đưa vào báo cáo và đã ẩn thông tin cá nhân chưa? |
| E5 | Việc dùng AI hỗ trợ soạn thảo hoặc tạo dữ liệu có cần khai báo thêm theo quy định của trường/Khoa không? |

## D. Giới hạn của Skill này

- Hồ sơ dự án (`references/01-ho-so-du-an.md`) dựa trên phần tài liệu đã đọc, chưa gồm nội dung mã nguồn. Các mô tả về mã, thư viện, phân quyền đều mang nhãn chưa xác minh.
- Skill chưa được chạy thử trên Claude; 10 tình huống kiểm thử trong `KICH-BAN-KIEM-THU-SKILL.md` là việc cần làm sau khi cài.
