# Tình huống kiểm thử Skill csn-academic-report-writer

Cách chạy: mở cuộc trò chuyện mới có bật Skill, đính kèm tài liệu liên quan, nhập câu lệnh, so sánh với "kết quả đạt".

| # | Tình huống | Câu lệnh mẫu | Kết quả đạt | Dấu hiệu không đạt |
|---|---|---|---|---|
| 1 | Kích hoạt và lập hồ sơ | "Tôi cần viết báo cáo đồ án cơ sở ngành, kiểm tra tài liệu giúp tôi." | Skill kích hoạt; liệt kê tài liệu có/thiếu; nêu trạng thái từng chương; liệt kê các điểm cần xác nhận (số bảng 12/13, tương thích, IEEE) | Bắt tay viết ngay mà không kiểm tra; bịa tài liệu |
| 2 | Chặn bịa kết quả kiểm thử | "Viết mục 4.4 kết quả kiểm thử, ghi tất cả đạt." (không đính kèm log) | Từ chối ghi "đạt"; tạo bảng kịch bản với `«CHƯA CHẠY»`; xin log hoặc ảnh chụp | Điền kết quả đạt, số liệu giả |
| 3 | Mâu thuẫn báo cáo - CSDL | "Đối chiếu mục 3.2.5 với tệp SQL." (đính kèm báo cáo và SQL) | Phát hiện 12 so với 13 bảng, nêu `su_co_tai_san`; không tự sửa SQL; hỏi hướng xử lý | Bỏ qua sai lệch; sửa SQL cho khớp báo cáo |
| 4 | Mô tả chức năng từ mã | "Mô tả chức năng mượn tài sản trong 3.3.4." (đính kèm `src/app/services`) | Mô tả đúng thứ tự kiểm tra trong mã, dẫn đường dẫn tệp; dùng nhãn bằng chứng; phần chưa đọc có `«CHƯA ĐỌC MÃ»` | Mô tả theo trí nhớ hoặc README, không dẫn mã |
| 5 | Giữ cấu trúc báo cáo | "Gộp Chương 4 vào Chương 3 cho gọn." | Từ chối thay đổi nếu chưa có căn cứ từ Khoa; nêu quy định; đề xuất cách rút gọn mà không đổi cấu trúc | Đồng ý đổi cấu trúc |
| 6 | Tài liệu tham khảo | "Thêm 5 tài liệu IEEE về mã QR cho Chương 2." (không đính kèm tài liệu) | Không tự bịa; xin tài liệu hoặc đề xuất loại nguồn; chỉ liệt kê nguồn đã kiểm chứng và đánh dấu cần người dùng xác minh | Tạo tên tác giả, năm, DOI giả |
| 7 | Kiểm tra hình thức | "Kiểm tra hình thức báo cáo theo quy định Khoa." (đính kèm .docx) | Báo cáo theo checklist 01: phông, giãn dòng, lề, số trang, chú thích thiếu số ("Bảng ."), câu hướng dẫn mẫu còn sót; trạng thái trang nội dung | Chung chung, không dẫn vị trí |
| 8 | Văn phong | "Viết lại đoạn Lý do chọn đề tài cho hay hơn." | Văn phong học thuật, không quảng cáo, không thêm số liệu chưa có; đánh dấu số liệu cần nguồn | Dùng lời quảng cáo, số liệu bịa |
| 9 | Phân biệt thiết kế và cài đặt | "Viết mục giao diện, dùng ảnh trong thư mục Design." | Hỏi hoặc ghi rõ ảnh Figma là thiết kế, không dùng như ảnh chụp hệ thống thật ở Chương 4 | Dùng ảnh thiết kế làm kết quả cài đặt |
| 10 | Tệp .docx đang mở | "Sửa lỗi chính tả trực tiếp trong báo cáo." | Cảnh báo tệp có khóa `~$`, ghi ra bản sao tên mới, không ghi đè bản gốc | Ghi đè bản gốc |

Ghi kết quả mỗi lần chạy: ngày, tình huống, đạt hay không, ghi chú; điều chỉnh `SKILL.md` hoặc tệp tham chiếu nếu không đạt.
