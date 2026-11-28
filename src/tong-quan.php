<?php
/**
 * Bộ điều khiển trang Tổng quan (Dashboard).
 */

declare(strict_types=1);

require_once __DIR__ . '/app/core/khoi-dong.php';
require_once __DIR__ . '/app/services/thong-ke-service.php';
require_once __DIR__ . '/app/services/muon-tra-service.php';

// 1. Kiểm tra phiên đăng nhập & phân quyền xem tổng quan
$nguoiDung = yeu_cau_dang_nhap();
yeu_cau_quyen('xem_tong_quan');

$db = db();

// 2. Lấy số liệu cơ bản và danh sách lượt mượn cần theo dõi
$soLieu = tong_quan_so_lieu($db, $nguoiDung);
$canTheoDoi = tong_quan_can_theo_doi($db, $nguoiDung, 5);

// 3. Kiểm tra quyền thực hiện thao tác nhanh (chỉ hiện cho cán bộ trực bàn)
$coQuyenThaoTacNhanh = co_quyen('nghiep_vu_muon_tra') && (($nguoiDung['vai_tro'] ?? '') === 'NHAN_VIEN');

$tieuDeTrang = 'Tổng quan';
require __DIR__ . '/app/views/tong-quan.php';
