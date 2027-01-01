<?php
/**
 * Bộ kiểm thử tự động Phân quyền dựa trên vai trò (RBAC Tests).
 * Chạy: C:\xampp\php\php.exe setup/tests/thu_phan_quyen.php
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/app/core/khoi-dong.php';
require_once __DIR__ . '/chot_an_toan.php';
require_once dirname(__DIR__, 2) . '/src/app/services/thong-ke-service.php';
require_once __DIR__ . '/ho_tro.php';

echo "============================================================\n";
echo "  BÀI THỬ 2: PHÂN QUYỀN TRUY CẬP THEO VAI TRÒ (RBAC)\n";
echo "============================================================\n\n";

// 1. Kiểm thử vai trò QUẢN TRỊ VIÊN (Toàn quyền, phạm vi toàn trường)
$adminUser = [
    'id'       => 1,
    'vai_tro'  => VAI_TRO_QUAN_TRI,
    'ho_ten'   => 'Quản Trị Viên',
];

foreach (array_keys(BANG_QUYEN) as $maQuyen) {
    kiem_thu("Quản trị viên có quyền {$maQuyen}", co_quyen($maQuyen, $adminUser) === true);
}

// 2. Kiểm thử vai trò CÁN BỘ QUẢN LÝ (QUAN_LY - phạm vi toàn trường)
$quanLyUser = [
    'id'       => 2,
    'vai_tro'  => VAI_TRO_QUAN_LY,
    'ho_ten'   => 'Cán Bộ Quản Lý',
];

kiem_thu('Quản lý KHÔNG có quyền quản lý tài khoản', co_quyen('quan_ly_tai_khoan', $quanLyUser) === false);
kiem_thu('Quản lý KHÔNG có quyền cấu hình hệ thống', co_quyen('cau_hinh_he_thong', $quanLyUser) === false);
kiem_thu('Quản lý CÓ quyền quản lý danh mục', co_quyen('quan_ly_danh_muc', $quanLyUser) === true);
kiem_thu('Quản lý CÓ quyền quản lý tài sản', co_quyen('quan_ly_tai_san', $quanLyUser) === true);
kiem_thu('Quản lý CÓ quyền xem danh sách tài sản & in QR', co_quyen('xem_danh_sach_tai_san', $quanLyUser) === true);
kiem_thu('Quản lý CÓ quyền quản lý người mượn', co_quyen('quan_ly_nguoi_muon', $quanLyUser) === true);
kiem_thu('Quản lý KHÔNG có quyền mượn - trả', co_quyen('nghiep_vu_muon_tra', $quanLyUser) === false);
kiem_thu('Quản lý CÓ quyền xem lịch sử mượn - trả', co_quyen('xem_lich_su_muon_tra', $quanLyUser) === true);
kiem_thu('Quản lý KHÔNG có quyền tạo điều chuyển', co_quyen('tao_dieu_chuyen', $quanLyUser) === false);
kiem_thu('Quản lý CÓ quyền xem lịch sử điều chuyển', co_quyen('xem_dieu_chuyen', $quanLyUser) === true);
kiem_thu('Quản lý KHÔNG có quyền mở đợt kiểm kê', co_quyen('mo_dot_kiem_ke', $quanLyUser) === false);
kiem_thu('Quản lý KHÔNG có quyền thực hiện kiểm kê', co_quyen('thuc_hien_kiem_ke', $quanLyUser) === false);
kiem_thu('Quản lý KHÔNG có quyền chốt kiểm kê', co_quyen('chot_kiem_ke', $quanLyUser) === false);
kiem_thu('Quản lý CÓ quyền xem lịch sử kiểm kê', co_quyen('xem_kiem_ke', $quanLyUser) === true);
kiem_thu('Quản lý CÓ quyền xem sự cố', co_quyen('xem_su_co', $quanLyUser) === true);
kiem_thu('Quản lý CÓ quyền ghi nhận sự cố', co_quyen('ghi_nhan_su_co', $quanLyUser) === true);
kiem_thu('Quản lý CÓ quyền xử lý sự cố', co_quyen('xu_ly_su_co', $quanLyUser) === true);
kiem_thu('Quản lý CÓ quyền xem thống kê', co_quyen('xem_thong_ke', $quanLyUser) === true);
kiem_thu('Quản lý CÓ quyền xem tổng quan', co_quyen('xem_tong_quan', $quanLyUser) === true);

// 3. Kiểm thử vai trò NHÂN VIÊN PHÒNG TRỰC (NHAN_VIEN - phạm vi 1 phòng trực)
$nhanVienUser = [
    'id'       => 3,
    'vai_tro'  => VAI_TRO_NHAN_VIEN,
    'ho_ten'   => 'Nhân Viên Trực Phòng',
];

kiem_thu('Nhân viên KHÔNG có quyền quản lý tài khoản', co_quyen('quan_ly_tai_khoan', $nhanVienUser) === false);
kiem_thu('Nhân viên KHÔNG có quyền cấu hình hệ thống', co_quyen('cau_hinh_he_thong', $nhanVienUser) === false);
kiem_thu('Nhân viên KHÔNG có quyền quản lý danh mục', co_quyen('quan_ly_danh_muc', $nhanVienUser) === false);
kiem_thu('Nhân viên KHÔNG có quyền thêm/sửa tài sản', co_quyen('quan_ly_tai_san', $nhanVienUser) === false);
kiem_thu('Nhân viên CÓ quyền tra cứu tài sản & in QR', co_quyen('xem_danh_sach_tai_san', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền quản lý người mượn', co_quyen('quan_ly_nguoi_muon', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền mượn - trả QR', co_quyen('nghiep_vu_muon_tra', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền xem lịch sử mượn - trả', co_quyen('xem_lich_su_muon_tra', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền tạo phiếu điều chuyển', co_quyen('tao_dieu_chuyen', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền xem điều chuyển', co_quyen('xem_dieu_chuyen', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền mở đợt kiểm kê', co_quyen('mo_dot_kiem_ke', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền thực hiện kiểm kê', co_quyen('thuc_hien_kiem_ke', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền chốt/hủy kiểm kê', co_quyen('chot_kiem_ke', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền xem lịch sử kiểm kê', co_quyen('xem_kiem_ke', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền xem sự cố', co_quyen('xem_su_co', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền ghi nhận sự cố', co_quyen('ghi_nhan_su_co', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền xử lý sự cố', co_quyen('xu_ly_su_co', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền xem thống kê', co_quyen('xem_thong_ke', $nhanVienUser) === true);
kiem_thu('Nhân viên CÓ quyền xem tổng quan', co_quyen('xem_tong_quan', $nhanVienUser) === true);

// 4. Kiểm thử phạm vi phòng trực (Tổng quan & Thống kê)
$db = db();
kiem_thu('Quản trị viên xem phạm vi toàn trường (phong_truc_id = null)', tong_quan_lay_phong_truc_id($db, $adminUser) === null);
kiem_thu('Quản lý xem phạm vi toàn trường (phong_truc_id = null)', tong_quan_lay_phong_truc_id($db, $quanLyUser) === null);

// 5. Kiểm thử khách vãng lai (Chưa đăng nhập)
kiem_thu('Chưa đăng nhập KHÔNG có bất kỳ quyền nào', co_quyen('xem_tong_quan', null) === false);

// Tổng kết
tong_ket_kiem_thu('Phân quyền RBAC');

