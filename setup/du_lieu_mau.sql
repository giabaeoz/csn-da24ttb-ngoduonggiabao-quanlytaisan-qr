-- =====================================================================
-- HỆ THỐNG QUẢN LÝ MƯỢN - TRẢ VÀ KIỂM KÊ TÀI SẢN BẰNG MÃ QR (QLTS-QR)
-- DỮ LIỆU MẪU: phòng trực, phòng học, loại tài sản, tài khoản và tài sản.
-- Không có sẵn người mượn (khai báo khi lập phiếu mượn) và không có
-- giao dịch mượn - trả, điều chuyển, kiểm kê, sự cố: các dữ liệu này
-- phát sinh khi chạy kịch bản.
-- Một phần thông tin tài sản của phòng trực D6 được tạo sinh bằng AI.
-- MÃ HÓA: UTF-8 / utf8mb4
-- =====================================================================

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

USE `dacsn_qlts_qr`;

-- Xóa dữ liệu cũ theo thứ tự bảng con trước, bảng cha sau
-- (dùng DELETE thay cho TRUNCATE vì MySQL 8 không cho TRUNCATE bảng có khóa ngoại tham chiếu)
DELETE FROM `su_co_tai_san`;
DELETE FROM `chi_tiet_kiem_ke`;
DELETE FROM `dot_kiem_ke`;
DELETE FROM `chi_tiet_dieu_chuyen`;
DELETE FROM `phieu_dieu_chuyen`;
DELETE FROM `chi_tiet_muon`;
DELETE FROM `phieu_muon`;
DELETE FROM `tai_san`;
DELETE FROM `nhan_vien`;
DELETE FROM `nguoi_muon`;
DELETE FROM `loai_tai_san`;
DELETE FROM `phong_hoc`;
DELETE FROM `phong_truc`;

-- Đặt lại bộ đếm tự tăng để mã phiếu, mã đợt phát sinh khi chạy kịch bản bắt đầu từ 1
ALTER TABLE `su_co_tai_san` AUTO_INCREMENT = 1;
ALTER TABLE `chi_tiet_kiem_ke` AUTO_INCREMENT = 1;
ALTER TABLE `dot_kiem_ke` AUTO_INCREMENT = 1;
ALTER TABLE `chi_tiet_dieu_chuyen` AUTO_INCREMENT = 1;
ALTER TABLE `phieu_dieu_chuyen` AUTO_INCREMENT = 1;
ALTER TABLE `chi_tiet_muon` AUTO_INCREMENT = 1;
ALTER TABLE `phieu_muon` AUTO_INCREMENT = 1;
ALTER TABLE `tai_san` AUTO_INCREMENT = 1;
ALTER TABLE `nhan_vien` AUTO_INCREMENT = 1;
ALTER TABLE `nguoi_muon` AUTO_INCREMENT = 1;
ALTER TABLE `loai_tai_san` AUTO_INCREMENT = 1;
ALTER TABLE `phong_hoc` AUTO_INCREMENT = 1;
ALTER TABLE `phong_truc` AUTO_INCREMENT = 1;


-- ---------------------------------------------------------------------
-- 1. PHÒNG TRỰC (3)
-- ---------------------------------------------------------------------
INSERT INTO `phong_truc` (`id`, `ma_phong_truc`, `ten_phong_truc`, `vi_tri`, `dang_hoat_dong`) VALUES
(1, 'D6', 'Phòng trực thiết bị D6', 'Tầng trệt tòa D6', 1),
(2, 'B2', 'Phòng trực thiết bị B2', 'Tầng trệt tòa B2', 1),
(3, 'E', 'Phòng trực khu E', 'Khu E', 1);

-- ---------------------------------------------------------------------
-- 2. PHÒNG HỌC (14) kèm thiết bị cố định dùng để kiểm tra tương thích
-- ---------------------------------------------------------------------
INSERT INTO `phong_hoc` (`id`, `ma_phong`, `ten_phong`, `toa_nha`, `tang`, `thiet_bi_phong`, `dang_hoat_dong`) VALUES
(1, 'B31.101', 'Phòng học lý thuyết B31.101', 'B31', '1',
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTKB25W"}, {"ten": "Máy chiếu treo trần", "hang": "Panasonic", "model": "PT-LB386"}]', 1),
(2, 'B31.102', 'Phòng học lý thuyết B31.102', 'B31', '1',
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTKB25W"}, {"ten": "Máy chiếu treo trần", "hang": "Panasonic", "model": "PT-LB386"}]', 1),
(3, 'B31.103', 'Phòng máy tính chuyên đề B31.103', 'B31', '1',
    '[{"ten": "Máy lạnh", "hang": "Panasonic", "model": "CS-PU9"}, {"ten": "Máy chiếu", "hang": "Epson", "model": "EB-X06"}, {"ten": "Dàn âm thanh", "hang": "Soundking", "model": "SK-12"}]', 1),
(4, 'B71.101', 'Phòng hội thảo B71.101', 'B71', '1',
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTV35B"}, {"ten": "Máy chiếu hội trường", "hang": "Epson", "model": "EB-2250U"}, {"ten": "Dàn âm thanh", "hang": "Soundking", "model": "SK-12"}]', 1),
(5, 'B71.201', 'Phòng đa phương tiện B71.201', 'B71', '2',
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTKB25W"}, {"ten": "Máy chiếu", "hang": "Epson", "model": "EB-2250U"}, {"ten": "Dàn âm thanh", "hang": "Shure", "model": "SVX24"}]', 1),
(6, 'D61.201', 'Phòng thực hành D61.201', 'D6', '2',
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTKB25W"}, {"ten": "Máy chiếu", "hang": "Sony", "model": "VPL-EX435"}]', 1),
(7, 'E11.101', 'Phòng học E11.101', 'E11', '1',
    NULL, 1),
(8, 'E21.206', 'Phòng học E21.206', 'E21', '2',
    NULL, 1),
(9, 'D61.202', 'Phòng học D61.202', 'D61', '2',
    NULL, 1),
(10, 'D61.401', 'Phòng học D61.401', 'D61', '4',
    NULL, 1),
(11, 'D61.101', 'Phòng học lý thuyết D61.101', 'D61', '1',
    '[{"ten": "Máy lạnh", "hang": "Panasonic", "model": "CU-N9"}, {"ten": "Máy chiếu", "hang": "Sony", "model": "VPL-EX435"}]', 1),
(12, 'D61.102', 'Phòng học lý thuyết D61.102', 'D61', '1',
    '[{"ten": "Máy lạnh", "hang": "Panasonic", "model": "CU-N9"}, {"ten": "Máy chiếu", "hang": "Sony", "model": "VPL-EX435"}]', 1),
(13, 'D61.302', 'Phòng học lý thuyết D61.302', 'D61', '3',
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTKB25W"}, {"ten": "Máy chiếu treo trần", "hang": "Panasonic", "model": "PT-LB386"}]', 1),
(14, 'D61.301', 'Hội trường D61.301', 'D61', '3',
    '[{"ten": "Máy lạnh", "hang": "Daikin", "model": "FTV35B"}, {"ten": "Máy chiếu hội trường", "hang": "Epson", "model": "EB-2250U"}, {"ten": "Dàn âm thanh", "hang": "Shure", "model": "SVX24"}]', 1);

-- ---------------------------------------------------------------------
-- 3. LOẠI TÀI SẢN (8)
-- ---------------------------------------------------------------------
INSERT INTO `loai_tai_san` (`id`, `ma_loai`, `ten_loai`, `mo_ta`, `dang_hoat_dong`) VALUES
(1, 'MC', 'Máy chiếu di động', 'Máy chiếu EPSON, Panasonic kết nối HDMI/VGA', 1),
(2, 'RM', 'Remote điều khiển', 'Remote máy chiếu, remote máy lạnh phòng học', 1),
(3, 'MIC', 'Micro trợ giảng không dây', 'Bộ micro không dây cầm tay Shure, Soundking', 1),
(4, 'LOA', 'Loa kéo di động', 'Loa trợ giảng công suất 40W - 100W', 1),
(5, 'CAP', 'Cáp chuyển đổi / Cáp nối', 'Cáp HDMI 5m, Type-C sang HDMI, VGA', 1),
(6, 'OCD', 'Ổ cắm điện di động', 'Ổ cắm cuộn dài 5m - 10m kèm chống giật', 1),
(7, 'MI', 'Máy in', 'Nhóm thiết bị Máy in', 1),
(8, 'BTC', 'Bút trình chiếu', 'Nhóm thiết bị Bút trình chiếu', 1);

-- ---------------------------------------------------------------------
-- 4. TÀI KHOẢN (4): mật khẩu lưu dạng băm bằng password_hash
-- ---------------------------------------------------------------------
INSERT INTO `nhan_vien` (`id`, `ma_nhan_vien`, `ho_ten`, `so_dien_thoai`, `ten_dang_nhap`, `mat_khau_hash`, `vai_tro`, `phong_truc_id`, `dang_hoat_dong`) VALUES
(1, 'NV-ADMIN01', 'Quản trị hệ thống', '0901234567', 'admin', '$2y$10$a84Fkk8EvsL3Q1wLaDtgheYroQFJXmAvAlnrolNZ.BWpXz2cM6iai', 'QUAN_TRI', NULL, 1),
(2, 'NV-TRUC01', 'Nhân Viên Trực Phòng D6', '0901234569', 'nhanviend601', '$2y$10$vF7cXKvetFTX.VT8TIAVFeGuTvXoB6AVlra9w.qyPPSfsVoCei0oK', 'NHAN_VIEN', 1, 1),
(3, 'NVD601', 'Ngô Dương Gia Bảo', '0788919073', 'giabaonvd6', '$2y$10$OZBizfr7pU0aUunQ1ErPS.r4qz8Xmg0dal7LtAvchZzlZ23C3Lscy', 'NHAN_VIEN', 1, 1),
(4, 'QL_01', 'Ban quản lý tài sản', '0888888888', 'quanly01', '$2y$10$mrgin627nt0M3mourb8o9uoTbdHZ5/L/whiBZNeMrEydzpQ3MbzGK', 'QUAN_LY', NULL, 1);

-- ---------------------------------------------------------------------
-- 5. TÀI SẢN (36), sắp theo phòng trực và loại
-- ---------------------------------------------------------------------
INSERT INTO `tai_san` (
    `id`, `ma_tai_san`, `ma_qr`, `ten_tai_san`, `loai_tai_san_id`, `phong_truc_id`,
    `hang_san_xuat`, `model`, `hinh_anh`, `phong_hoc_phu_hop_id`, `phong_hoc_hien_tai_id`,
    `tinh_trang`, `trang_thai`, `ngay_dua_vao_su_dung`, `mo_ta`,
    `pham_vi_tuong_thich`, `phong_tuong_thich`
) VALUES
(1, 'MC-01', 'MC-01', 'Máy chiếu Epson EB-X06', 1, 1,
    'Epson', 'EB-X06', 'assets/uploads/tai-san/ts_20261117_204854_98040449.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-01-15', 'Máy chiếu sáng 3600 Ansi Lumens', 'LINH_HOAT', NULL),
(2, 'MC-02', 'MC-02', 'Máy chiếu Panasonic PT-LB386', 1, 1,
    'Panasonic', 'PT-LB386', 'assets/uploads/tai-san/ts_20261117_210609_55d3215e.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-01-20', 'Độ phân giải XGA, cổng HDMI', 'LINH_HOAT', NULL),
(3, 'MC-05', 'MC-05', 'Máy chiếu Sony VPL-EX435', 1, 1,
    'Sony', 'VPL-EX435', 'assets/uploads/tai-san/ts_20261213_112652_78a581fe.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-05-06', 'Máy chiếu di động độ sáng 3200 Lumens', 'LINH_HOAT', NULL),
(4, 'MC-07', 'MC-07', 'Máy chiếu Epson EB-X06', 1, 1,
    'Epson', 'EB-X06', 'assets/uploads/tai-san/ts_20261213_112749_29d79ab1.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-05-06', 'Máy chiếu di động 3600 Lumens, cổng HDMI/VGA', 'LINH_HOAT', NULL),
(5, 'RMC-01', 'RMC-01', 'Remote máy chiếu Panasonic', 2, 1,
    'Panasonic', 'PT-LB386', 'assets/uploads/tai-san/ts_20261117_210712_ea2ab854.jpg', 9, NULL,
    'TOT', 'SAN_SANG', '2025-02-01', 'Tem dán B31.101, dùng chung phòng có máy chiếu Panasonic', 'THEO_THIET_BI', NULL),
(6, 'RMC-04', 'RMC-04', 'Remote máy chiếu Sony', 2, 1,
    'Sony', 'VPL-EX435', 'assets/uploads/tai-san/ts_20261213_113047_c5ae68e8.jpg', 11, NULL,
    'TOT', 'SAN_SANG', '2025-05-10', 'Tem dán D61.101, dùng cho phòng có máy chiếu Sony', 'THEO_THIET_BI', NULL),
(7, 'RMC-05', 'RMC-05', 'Remote máy chiếu Sony', 2, 1,
    'Sony', 'VPL-EX435', 'assets/uploads/tai-san/ts_20261213_113132_fe89ae76.jpg', 12, NULL,
    'TOT', 'SAN_SANG', '2025-05-10', 'Tem dán D61.102, dùng cho phòng có máy chiếu Sony', 'THEO_THIET_BI', NULL),
(8, 'RMC-06', 'RMC-06', 'Remote máy chiếu Panasonic', 2, 1,
    'Panasonic', 'PT-LB386', 'assets/uploads/tai-san/ts_20261213_113207_d87c0579.jpg', 13, NULL,
    'TOT', 'SAN_SANG', '2025-05-10', 'Tem dán D61.302, dùng cho phòng có máy chiếu Panasonic', 'THEO_THIET_BI', NULL),
(9, 'RMC-07', 'RMC-07', 'Remote máy chiếu Epson hội trường', 2, 1,
    'Epson', 'EB-2250U', 'assets/uploads/tai-san/ts_20261213_113236_19a967eb.jpg', 14, NULL,
    'TOT', 'SAN_SANG', '2025-05-12', 'Tem dán D61.301, dùng cho phòng có máy chiếu Epson EB-2250U', 'THEO_THIET_BI', NULL),
(10, 'RML-01', 'RML-01', 'Remote máy lạnh Daikin Inverter', 2, 1,
    'Daikin', 'FTKB25W', 'assets/uploads/tai-san/ts_20261117_210744_49887b92.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-02-05', 'Dùng cho các phòng học lắp máy lạnh Daikin', 'THEO_THIET_BI', NULL),
(11, 'RML-03', 'RML-03', 'Remote máy lạnh Daikin Inverter', 2, 1,
    'Daikin', 'FTKB25W', 'assets/uploads/tai-san/ts_20261126_104949_6be6f576.jpg', 10, NULL,
    'TOT', 'SAN_SANG', '2026-11-26', 'Remote máy lạnh phục vụ hội trường D61.401, tương thích với máy lạnh cùng hãng và model', 'THEO_THIET_BI', NULL),
(12, 'RML-04', 'RML-04', 'Remote máy lạnh Panasonic', 2, 1,
    'Panasonic', 'CU-N9', 'assets/uploads/tai-san/ts_20261213_113315_4af2882b.jpg', 11, NULL,
    'TOT', 'SAN_SANG', '2025-05-15', 'Tem dán D61.101, dùng cho phòng lắp máy lạnh Panasonic CU-N9', 'THEO_THIET_BI', NULL),
(13, 'RML-05', 'RML-05', 'Remote máy lạnh Panasonic', 2, 1,
    'Panasonic', 'CU-N9', 'assets/uploads/tai-san/ts_20261213_113331_2870510d.jpg', 12, NULL,
    'TOT', 'SAN_SANG', '2025-05-15', 'Tem dán D61.102, dùng cho phòng lắp máy lạnh Panasonic CU-N9', 'THEO_THIET_BI', NULL),
(14, 'RML-06', 'RML-06', 'Remote máy lạnh Daikin Inverter', 2, 1,
    'Daikin', 'FTKB25W', 'assets/uploads/tai-san/ts_20261213_113350_1a96ea42.jpg', 13, NULL,
    'TOT', 'SAN_SANG', '2025-05-15', 'Tem dán D61.302, dùng cho phòng lắp máy lạnh Daikin FTKB25W', 'THEO_THIET_BI', NULL),
(15, 'RML-07', 'RML-07', 'Remote máy lạnh Daikin hội trường', 2, 1,
    'Daikin', 'FTV35B', 'assets/uploads/tai-san/ts_20261213_113439_a0c2da9f.jpg', 14, NULL,
    'TOT', 'SAN_SANG', '2025-05-15', 'Tem dán D61.301, dùng cho phòng lắp máy lạnh Daikin FTV35B', 'THEO_THIET_BI', NULL),
(16, 'MIC-01', 'MIC-01', 'Micro không dây Shure SVX', 3, 1,
    'Shure', 'SVX24', 'assets/uploads/tai-san/ts_20261117_210852_0f12d862.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-02-10', 'Bộ thu phát sóng tương thích dàn âm thanh Shure', 'THEO_PHONG', '["B71.201"]'),
(17, 'MIC-03', 'MIC-03', 'Micro không dây Shure SVX', 3, 1,
    'Shure', 'SVX24', 'assets/uploads/tai-san/ts_20261213_113542_d357dcfa.jpg', 14, NULL,
    'TOT', 'SAN_SANG', '2025-06-02', 'Micro cầm tay, tương thích dàn âm thanh Shure', 'THEO_THIET_BI', NULL),
(18, 'LOA-01', 'LOA-01', 'Loa trợ giảng di động Aker MR2500', 4, 1,
    'Aker', 'MR2500', 'assets/uploads/tai-san/ts_20261117_211009_55d7926d.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-02-15', 'Loa công suất 40W kèm micro cài tai', 'LINH_HOAT', NULL),
(19, 'LOA-03', 'LOA-03', 'Loa trợ giảng di động Aker MR2500', 4, 1,
    'Aker', 'MR2500', 'assets/uploads/tai-san/ts_20261213_113701_f08b22d9.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-06-10', 'Loa 40W kèm micro cài tai', 'LINH_HOAT', NULL),
(20, 'LOA-04', 'LOA-04', 'Loa kéo Soundmax M-22 300W', 4, 1,
    'Soundmax', 'M-22', 'assets/uploads/tai-san/ts_20261213_113722_08326ab1.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-06-10', 'Loa công suất lớn, chỉ dùng cho hội trường và phòng hội thảo', 'THEO_PHONG', '["D61.301", "B71.101"]'),
(21, 'CAP-03', 'CAP-03', 'Cáp HDMI Ugreen 10m', 5, 1,
    'Ugreen', 'HDMI-10M', 'assets/uploads/tai-san/ts_20261213_113749_b71bff05.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-06-15', 'Cáp HDMI dài cho hội trường', 'LINH_HOAT', NULL),
(22, 'CAP-04', 'CAP-04', 'Cáp VGA 5m', 5, 1,
    'Ugreen', 'VGA-5M', 'assets/uploads/tai-san/ts_20261213_113814_c3425bc2.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-06-15', 'Dùng cho máy tính đời cũ chỉ có cổng VGA', 'LINH_HOAT', NULL),
(23, 'CAP-05', 'CAP-05', 'Cáp chuyển Type-C sang HDMI Ugreen', 5, 1,
    'Ugreen', 'TYPEC-HDMI', 'assets/uploads/tai-san/ts_20261213_113835_018f42f6.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-06-15', 'Hỗ trợ laptop đời mới, Macbook', 'LINH_HOAT', NULL),
(24, 'CAP-06', 'CAP-06', 'Cáp chuyển HDMI sang VGA', 5, 1,
    'Ugreen', 'CAP', 'assets/uploads/tai-san/ts_20261213_114008_dac23796.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2026-12-13', 'Cáp dùng để chuyển đổi cho các thiết bị máy chiếu đời cũ', 'LINH_HOAT', NULL),
(25, 'OCD-01', 'OCD-01', 'Ổ cắm điện Lioa cuộn 5m', 6, 1,
    'Lioa', '6OF5M', 'assets/uploads/tai-san/ts_20261117_211126_aea923a9.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-02-20', 'Ổ cắm 6 lỗ, có aptomat ngắt', 'LINH_HOAT', NULL),
(26, 'OCD-03', 'OCD-03', 'Ổ cắm điện Lioa cuộn 10m', 6, 1,
    'Lioa', '4OF10M', 'assets/uploads/tai-san/ts_20261213_113852_5016c316.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-06-20', 'Ổ cắm 4 lỗ, dây dài 10m, có aptomat', 'LINH_HOAT', NULL),
(27, 'MC-03', 'MC-03', 'Máy chiếu Sony VPL-EX435', 1, 2,
    'Sony', 'VPL-EX435', 'assets/uploads/tai-san/ts_20261117_213407_77fddee9.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-03-01', 'Máy chiếu độ sáng 3200 Lumens', 'LINH_HOAT', NULL),
(28, 'RMC-02', 'RMC-02', 'Remote máy chiếu Sony', 2, 2,
    'Sony', 'VPL-EX435', 'assets/uploads/tai-san/ts_20261117_213442_87759939.jpg', 3, NULL,
    'TOT', 'SAN_SANG', '2025-03-05', 'Tem dán D6.201, dùng cho phòng có máy chiếu Sony', 'THEO_THIET_BI', NULL),
(29, 'MIC-02', 'MIC-02', 'Micro không dây Soundking SK-12', 3, 2,
    'Soundking', 'SK-12', 'assets/uploads/tai-san/ts_20261117_213550_c795dac8.jpg', 3, NULL,
    'TOT', 'SAN_SANG', '2025-03-10', 'Bộ thu 2 kênh, tương thích âm thanh Soundking (B31.103/B71.101)', 'THEO_THIET_BI', NULL),
(30, 'CAP-01', 'CAP-01', 'Cáp HDMI Ugreen 5m dẹt', 5, 2,
    'Ugreen', 'HDMI-5M', 'assets/uploads/tai-san/ts_20261117_213624_f9cddaea.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-03-12', 'Chuẩn HDMI 2.0 4K@60Hz', 'LINH_HOAT', NULL),
(31, 'OCD-02', 'OCD-02', 'Ổ cắm điện đa năng Comet 5m', 6, 2,
    'Comet', '4L5M', 'assets/uploads/tai-san/ts_20261117_213653_544c3015.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-03-15', 'Ổ cắm 4 lỗ 3 chấu', 'LINH_HOAT', NULL),
(32, 'MC-04', 'MC-04', 'Máy chiếu hội thảo Epson EB-2250U', 1, 3,
    'Epson', 'EB-2250U', 'assets/uploads/tai-san/ts_20261117_213802_3004bdda.png', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-04-01', 'Máy chiếu độ phân giải cao hội thảo', 'LINH_HOAT', NULL),
(33, 'RMC-03', 'RMC-03', 'Remote máy chiếu Epson', 2, 3,
    'Epson', 'EB-2250U', 'assets/uploads/tai-san/ts_20261117_213832_47ac8bee.jpg', 7, NULL,
    'TOT', 'SAN_SANG', '2025-04-05', 'Tem dán B71.101, dùng cho phòng có máy chiếu Epson', 'THEO_THIET_BI', NULL),
(34, 'RML-02', 'RML-02', 'Remote máy lạnh Panasonic', 2, 3,
    'Panasonic', 'CS-PU9', 'assets/uploads/tai-san/ts_20261117_213923_8199b0d4.png', 8, NULL,
    'TOT', 'SAN_SANG', '2025-04-08', 'Dùng cho các phòng học lắp máy lạnh Panasonic', 'THEO_THIET_BI', NULL),
(35, 'LOA-02', 'LOA-02', 'Loa kéo Soundmax M-22 300W', 4, 3,
    'Soundmax', 'M-22', 'assets/uploads/tai-san/ts_20261117_213954_a770d907.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-04-10', 'Loa công suất lớn có bánh xe kéo', 'LINH_HOAT', NULL),
(36, 'CAP-02', 'CAP-02', 'Cáp chuyển Type-C sang HDMI Ugreen', 5, 3,
    'Ugreen', 'TYPEC-HDMI', 'assets/uploads/tai-san/ts_20261117_214031_9924d5f6.jpg', NULL, NULL,
    'TOT', 'SAN_SANG', '2025-04-15', 'Hỗ trợ laptop đời mới, Macbook', 'LINH_HOAT', NULL);
