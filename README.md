# Hệ thống Quản lý Mượn - Trả và Kiểm kê Tài sản bằng Mã QR

**Đề tài Đồ án Cơ sở ngành Công nghệ Thông tin**

---

## 1. Thông tin sinh viên & Giảng viên hướng dẫn

- **Sinh viên thực hiện:** Ngô Dương Gia Bảo  
- **Mã số sinh viên:** 110124008  
- **Lớp:** DA24TTB  
- **Email:** ngoduonggiabao19@gmail.com  
- **Số điện thoại:** 0788919073  
- **Giảng viên hướng dẫn:** Th.S Nguyễn Ngọc Đan Thanh  

---

## 2. Giới thiệu đề tài

Hệ thống cung cấp giải pháp chuyển đổi số toàn diện cho công tác quản lý tài sản, trang thiết bị tại các phòng trực thiết bị của trường đại học (ví dụ: phòng D6, B2, Victory). Thay vì ghi chép thủ công trên sổ sách giấy tờ dễ thất lạc và nhầm lẫn, mỗi thiết bị được cấp một mã QR định danh duy nhất. Nhân viên sử dụng camera điện thoại/laptop hoặc đầu đọc để quét mã QR khi lập phiếu mượn, nhận trả, điều chuyển giữa các phòng học và kiểm kê định kỳ.

### Các phân hệ cốt lõi:
1. **Quản lý danh mục & tài sản:** Quản lý phòng trực, phòng học, loại thiết bị và hồ sơ từng thiết bị; tự động tạo mã tài sản và sinh tem QR.
2. **Quy trình Mượn thiết bị:** Quét QR nhiều thiết bị (1 đến 30 món/phiếu), kiểm tra tương thích phòng học, kiểm tra khóa kiểm kê và kiểm soát hạn trả.
3. **Quy trình Trả thiết bị:** Cho phép trả từng phần hoặc trả đủ, ghi nhận chất lượng thiết bị khi trả (`TOT` hoặc `HU_HONG`), tự động kích hoạt tạo phiếu sự cố khi thiết bị hư hỏng.
4. **Quy trình Điều chuyển thiết bị:** Chuyển thiết bị giữa các phòng học có cam kết tương thích hãng/model thiết bị cố định và lưu lịch sử truy vết.
5. **Kiểm kê đối soát tài sản:** Chụp ảnh sổ sách khi mở đợt, quét QR đối chiếu thực tế và tự động phân loại 4 nhóm: Đã kiểm kê, Chưa tìm thấy (thất thoát), Sai vị trí/hư hỏng, Đang mượn.
6. **Báo cáo sự cố & Bảo trì:** Ghi nhận và theo dõi xử lý hư hỏng, chuyển đổi trạng thái phục hồi thiết bị về `SAN_SANG`.
7. **Thống kê & Biểu đồ Chart.js:** Dashboard trực quan hóa xu hướng mượn trả, phân bổ trạng thái tài sản, cơ cấu chủng loại, đối tượng mượn và danh sách thiết bị quá hạn.

---

## 3. Công nghệ sử dụng

- **Ngôn ngữ lập trình:** PHP 8.2+ thuần (`declare(strict_types=1);`, MySQLi Prepared Statements, `$db->execute_query()`). Không dùng Composer, không dùng Framework cồng kềnh.
- **Cơ sở dữ liệu:** MySQL 8.0+ (hỗ trợ ràng buộc CHECK, Generated Column `STORED`, Transaction `FOR UPDATE`).
- **Giao diện & Trực quan hóa:** HTML5, CSS3, Bootstrap 5.3, bộ biểu tượng SVG lưu cục bộ.
- **Thư viện JavaScript cục bộ (100% Offline, không phụ thuộc CDN):**
  - `qrcode.js`: Sinh mã QR phía trình duyệt trên tem in tài sản.
  - `jsQR`: Giải mã camera luồng video trực tiếp để nhận diện mã QR.
  - `chart.umd.min.js` (Chart.js): Vẽ biểu đồ thống kê dạng đường, cột, tròn.

---