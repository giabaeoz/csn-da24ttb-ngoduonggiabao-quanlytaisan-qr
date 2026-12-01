-- =====================================================================
-- HỆ THỐNG QUẢN LÝ MƯỢN - TRẢ VÀ KIỂM KÊ TÀI SẢN BẰNG MÃ QR (QLTS-QR)
-- DỮ LIỆU MẪU MÔI TRƯỜNG THỰC TẾ TRƯỜNG ĐẠI HỌC
-- MÃ HÓA: UTF-8 / utf8mb4
-- =====================================================================

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

USE `dacsn_qlts_qr`;

SET FOREIGN_KEY_CHECKS = 0;

-- Làm sạch dữ liệu giao dịch và danh mục để nạp mới
TRUNCATE TABLE `su_co_tai_san`;
TRUNCATE TABLE `chi_tiet_kiem_ke`;
TRUNCATE TABLE `dot_kiem_ke`;
TRUNCATE TABLE `chi_tiet_dieu_chuyen`;
TRUNCATE TABLE `dieu_chuyen`;
TRUNCATE TABLE `chi_tiet_muon`;
TRUNCATE TABLE `phieu_muon`;
TRUNCATE TABLE `tai_san`;
TRUNCATE TABLE `nguoi_muon`;
TRUNCATE TABLE `loai_tai_san`;
TRUNCATE TABLE `phong_hoc`;
TRUNCATE TABLE `phong_truc`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. DỮ LIỆU PHÒNG TRỰC (3 phòng trực đại diện các khu giảng đường)
-- ---------------------------------------------------------------------
INSERT INTO `phong_truc` (`id`, `ma_phong_truc`, `ten_phong_truc`, `vi_tri`, `dang_hoat_dong`) VALUES
(1, 'D6',      'Phòng trực thiết bị D6',      'Tầng trệt tòa D6',      1),
(2, 'B2',      'Phòng trực thiết bị B2',      'Tầng trệt tòa B2',      1),
(3, 'E',       'Phòng trực khu E',            'Khu E',                 1);

-- ---------------------------------------------------------------------
-- 2. DỮ LIỆU PHÒNG HỌC (Kèm thông tin hãng, model các thiết bị gắn cố định)
-- ---------------------------------------------------------------------
INSERT INTO `phong_hoc` (`id`, `ma_phong`, `ten_phong`, `toa_nha`, `tang`, `thiet_bi_phong`, `dang_hoat_dong`) VALUES
(1, 'B31.101', 'Phòng học lý thuyết B31.101',     'B31', '1', 
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTKB25W"}, {"ten": "Máy chiếu treo trần", "hang": "Panasonic", "model": "PT-LB386"}]', 1),

(2, 'B31.102', 'Phòng học lý thuyết B31.102',     'B31', '1', 
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTKB25W"}, {"ten": "Máy chiếu treo trần", "hang": "Panasonic", "model": "PT-LB386"}]', 1),

(3, 'B31.103', 'Phòng máy tính chuyên đề B31.103', 'B31', '1', 
    '[{"ten": "Máy lạnh", "hang": "Panasonic", "model": "CS-PU9"}, {"ten": "Máy chiếu", "hang": "Epson", "model": "EB-X06"}, {"ten": "Dàn âm thanh", "hang": "Soundking", "model": "SK-12"}]', 1),

(4, 'B71.101', 'Phòng hội thảo B71.101',          'B71', '1', 
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTV35B"}, {"ten": "Máy chiếu hội trường", "hang": "Epson", "model": "EB-2250U"}, {"ten": "Dàn âm thanh", "hang": "Soundking", "model": "SK-12"}]', 1),

(5, 'B71.201', 'Phòng đa phương tiện B71.201',    'B71', '2', 
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTV35B"}, {"ten": "Máy chiếu", "hang": "Epson", "model": "EB-2250U"}, {"ten": "Dàn âm thanh", "hang": "Shure", "model": "SVX24"}]', 1),

(6, 'D61.201',  'Phòng thực hành D61.201',          'D6',  '2', 
    '[{"ten": "Máy lạnh", "hang": "Panasonic", "model": "CU-N9"}, {"ten": "Máy chiếu", "hang": "Sony", "model": "VPL-EX435"}]', 1);

-- ---------------------------------------------------------------------
-- 3. DỮ LIỆU LOẠI TÀI SẢN (6 loại thiết bị thông dụng)
-- ---------------------------------------------------------------------
INSERT INTO `loai_tai_san` (`id`, `ma_loai`, `ten_loai`, `mo_ta`, `dang_hoat_dong`) VALUES
(1, 'MC',  'Máy chiếu di động',         'Máy chiếu EPSON, Panasonic kết nối HDMI/VGA', 1),
(2, 'RM',  'Remote điều khiển',          'Remote máy chiếu, remote máy lạnh phòng học', 1),
(3, 'MIC', 'Micro trợ giảng không dây',  'Bộ micro không dây cầm tay Shure, Soundking', 1),
(4, 'LOA', 'Loa kéo di động',           'Loa trợ giảng công suất 40W - 100W',          1),
(5, 'CAP', 'Cáp chuyển đổi / Cáp nối',   'Cáp HDMI 5m, Type-C sang HDMI, VGA',          1),
(6, 'OCD', 'Ổ cắm điện di động',         'Ổ cắm cuộn dài 5m - 10m kèm chống giật',      1);

-- ---------------------------------------------------------------------
-- 4. DỮ LIỆU HỒ SƠ NGƯỜI MƯỢN (Sinh viên & Giảng viên)
-- ---------------------------------------------------------------------
INSERT INTO `nguoi_muon` (`id`, `ma_nguoi_muon`, `ma_so_truong`, `ho_ten`, `loai_nguoi_muon`, `lop_don_vi`, `so_dien_thoai`, `email`) VALUES
(1, 'NM-110124001', '110124008', 'Ngô Dương Gia Bảo',          'SINH_VIEN',  'DA24TTB',       '0788919073', '110124008@st.tvu.edu.vn'),
(2, 'NM-110124002', '117624033', 'Võ Minh Nhựt',               'SINH_VIEN',  'DA24TTB',       '0763872409', '117624033@st.tvu.edu.vn'),
(3, 'NM-110124003', '110124239', 'Nguyễn Thanh Liêm',          'SINH_VIEN',  'DA24TTB',       '0369082407', '110124239@st.tvu.edu.vn'),
(4, 'NM-110124004', '110124039', 'Sơn Thị Ngọc Dung',          'SINH_VIEN',  'DA24TTA',       '0912345678', '110124039@st.tvu.edu.vn'),
(5, 'NM-GV001',     'GV001',     'ThS. Nguyễn Ngọc Đan Thanh', 'GIANG_VIEN', 'Khoa CNTT',     '0988112233', NULL),
(6, 'NM-GV002',     'GV002',     'ThS. Lê Hoàng Nam',          'GIANG_VIEN', 'Khoa Kỹ thuật', '0988445566', NULL);

-- ---------------------------------------------------------------------
-- 5. DỮ LIỆU TÀI SẢN MẪU (Mã viết tắt ngắn gọn dễ nhớ, Mã QR = Mã tài sản)
-- ---------------------------------------------------------------------
INSERT INTO `tai_san` (
    `id`, `ma_tai_san`, `ma_qr`, `ten_tai_san`, `loai_tai_san_id`, `phong_truc_id`,
    `hang_san_xuat`, `model`, `phong_hoc_phu_hop_id`, `phong_hoc_hien_tai_id`,
    `tinh_trang`, `trang_thai`, `ngay_dua_vao_su_dung`, `mo_ta`,
    `pham_vi_tuong_thich`, `phong_tuong_thich`
) VALUES
-- Tài sản thuộc phòng trực D6 (id: 1)
(1,  'MC-01',  'MC-01',  'Máy chiếu Epson EB-X06',            1, 1, 
     'Epson', 'EB-X06', NULL, NULL, 'TOT', 'SAN_SANG', '2025-01-15', 'Máy chiếu sáng 3600 Ansi Lumens', 'LINH_HOAT', NULL),

(2,  'MC-02',  'MC-02',  'Máy chiếu Panasonic PT-LB386',      1, 1, 
     'Panasonic', 'PT-LB386', NULL, NULL, 'TOT', 'SAN_SANG', '2025-01-20', 'Độ phân giải XGA, cổng HDMI', 'LINH_HOAT', NULL),

(3,  'RMC-01', 'RMC-01', 'Remote máy chiếu Panasonic',        2, 1, 
     'Panasonic', 'PT-LB386', 1, NULL, 'TOT', 'SAN_SANG', '2025-02-01', 'Tem dán B31.101, dùng chung phòng có máy chiếu Panasonic', 'THEO_THIET_BI', NULL),

(4,  'RML-01', 'RML-01', 'Remote máy lạnh Daikin Inverter',   2, 1, 
     'Daikin', 'FTKB25W', 1, NULL, 'TOT', 'SAN_SANG', '2025-02-05', 'Dùng cho các phòng học lắp máy lạnh Daikin', 'THEO_THIET_BI', NULL),

(5,  'MIC-01', 'MIC-01', 'Micro không dây Shure SVX',         3, 1, 
     'Shure', 'SVX24', 5, NULL, 'TOT', 'SAN_SANG', '2025-02-10', 'Bộ thu phát sóng tương thích dàn âm thanh Shure', 'THEO_THIET_BI', NULL),

(6,  'LOA-01', 'LOA-01', 'Loa trợ giảng di động Aker MR2500', 4, 1, 
     'Aker', 'MR2500', NULL, NULL, 'TOT', 'SAN_SANG', '2025-02-15', 'Loa công suất 40W kèm micro cài tai', 'LINH_HOAT', NULL),

(7,  'OCD-01', 'OCD-01', 'Ổ cắm điện Lioa cuộn 5m',           6, 1, 
     'Lioa', '6OF5M', NULL, NULL, 'TOT', 'SAN_SANG', '2025-02-20', 'Ổ cắm 6 lỗ, có aptomat ngắt', 'LINH_HOAT', NULL),

-- Tài sản thuộc phòng trực B2 (id: 2)
(8,  'MC-03',  'MC-03',  'Máy chiếu Sony VPL-EX435',          1, 2, 
     'Sony', 'VPL-EX435', NULL, NULL, 'TOT', 'SAN_SANG', '2025-03-01', 'Máy chiếu độ sáng 3200 Lumens', 'LINH_HOAT', NULL),

(9,  'RMC-02', 'RMC-02', 'Remote máy chiếu Sony',             2, 2, 
     'Sony', 'VPL-EX435', 6, NULL, 'TOT', 'SAN_SANG', '2025-03-05', 'Tem dán D61.201, dùng cho phòng có máy chiếu Sony', 'THEO_THIET_BI', NULL),

(10, 'MIC-02', 'MIC-02', 'Micro không dây Soundking SK-12',   3, 2, 
     'Soundking', 'SK-12', 3, NULL, 'TOT', 'SAN_SANG', '2025-03-10', 'Bộ thu 2 kênh, tương thích âm thanh Soundking (B31.103/B71.101)', 'THEO_THIET_BI', NULL),

(11, 'CAP-01', 'CAP-01', 'Cáp HDMI Ugreen 5m dẹt',            5, 2, 
     'Ugreen', 'HDMI-5M', NULL, NULL, 'TOT', 'SAN_SANG', '2025-03-12', 'Chuẩn HDMI 2.0 4K@60Hz', 'LINH_HOAT', NULL),

(12, 'OCD-02', 'OCD-02', 'Ổ cắm điện đa năng Comet 5m',       6, 2, 
     'Comet', '4L5M', NULL, NULL, 'TOT', 'SAN_SANG', '2025-03-15', 'Ổ cắm 4 lỗ 3 chấu', 'LINH_HOAT', NULL),

-- Tài sản thuộc phòng trực khu E (id: 3)
(13, 'MC-04',  'MC-04',  'Máy chiếu hội thảo Epson EB-2250U', 1, 3, 
     'Epson', 'EB-2250U', NULL, NULL, 'TOT', 'SAN_SANG', '2025-04-01', 'Máy chiếu độ phân giải cao hội thảo', 'LINH_HOAT', NULL),

(14, 'RMC-03', 'RMC-03', 'Remote máy chiếu Epson',            2, 3, 
     'Epson', 'EB-2250U', 4, NULL, 'TOT', 'SAN_SANG', '2025-04-05', 'Tem dán B71.101, dùng cho phòng có máy chiếu Epson', 'THEO_THIET_BI', NULL),

(15, 'RML-02', 'RML-02', 'Remote máy lạnh Panasonic',         2, 3, 
     'Panasonic', 'CS-PU9', 3, NULL, 'TOT', 'SAN_SANG', '2025-04-08', 'Dùng cho các phòng học lắp máy lạnh Panasonic', 'THEO_THIET_BI', NULL),

(16, 'LOA-02', 'LOA-02', 'Loa kéo Soundmax M-22 300W',        4, 3, 
     'Soundmax', 'M-22', NULL, NULL, 'TOT', 'SAN_SANG', '2025-04-10', 'Loa công suất lớn có bánh xe kéo', 'LINH_HOAT', NULL),

(17, 'CAP-02', 'CAP-02', 'Cáp chuyển Type-C sang HDMI Ugreen', 5, 3, 
     'Ugreen', 'TYPEC-HDMI', NULL, NULL, 'TOT', 'SAN_SANG', '2025-04-15', 'Hỗ trợ laptop đời mới, Macbook', 'LINH_HOAT', NULL);
