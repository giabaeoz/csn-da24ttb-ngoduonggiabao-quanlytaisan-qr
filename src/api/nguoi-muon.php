<?php
/**
 * API JSON Tìm kiếm và tra cứu thông tin Người mượn.
 * Hỗ trợ giao diện mượn thiết bị bằng mã QR tự động điền hoặc gợi ý nhanh.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/core/khoi-dong.php';
require_once dirname(__DIR__) . '/app/services/nguoi-muon-service.php';
require_once dirname(__DIR__) . '/app/services/muon-tra-service.php';

// Yêu cầu quyền xem/quản lý người mượn hoặc thực hiện nghiệp vụ mượn trả
yeu_cau_mot_trong_cac_quyen(['quan_ly_nguoi_muon', 'nghiep_vu_muon_tra']);

// 0. Kiểm tra phiếu mượn đang mở trùng toàn bộ thông tin cá nhân để hỏi gộp phiếu
if (!empty($_GET['kiem_tra_gop_phieu'])) {
    $nguoiDungApi = nguoi_dung_hien_tai();
    $phongTrucIdApi = (int)($nguoiDungApi['phong_truc_id'] ?? 0);
    if ($phongTrucIdApi <= 0 && ($nguoiDungApi['vai_tro'] ?? '') === VAI_TRO_QUAN_TRI) {
        $phongTrucIdApi = doc_so_nguyen('phong_truc_id', 1, $_GET);
    }

    $phieuTrung = muon_tim_phieu_dang_muon_trung_nguoi([
        'ma_so_truong'    => (string)($_GET['ma_so_truong'] ?? ''),
        'ho_ten'          => (string)($_GET['ho_ten'] ?? ''),
        'loai_nguoi_muon' => (string)($_GET['loai_nguoi_muon'] ?? 'SINH_VIEN'),
        'lop_don_vi'      => (string)($_GET['lop_don_vi'] ?? ''),
        'so_dien_thoai'   => (string)($_GET['so_dien_thoai'] ?? ''),
    ], $phongTrucIdApi);

    if ($phieuTrung !== null) {
        phan_hoi_json([
            'thanh_cong'   => true,
            'co_phieu_gop' => true,
            'phieu'        => [
                'id'                   => (int)$phieuTrung['id'],
                'ma_phieu'             => (string)$phieuTrung['ma_phieu'],
                'ma_phong'             => (string)($phieuTrung['ma_phong'] ?? ''),
                'ten_phong'            => (string)($phieuTrung['ten_phong'] ?? ''),
                'so_thiet_bi_chua_tra' => (int)($phieuTrung['so_thiet_bi_chua_tra'] ?? 0),
                'thoi_gian_muon'       => dinh_dang_ngay_gio($phieuTrung['thoi_gian_muon'] ?? ''),
                'han_tra'              => dinh_dang_ngay_gio($phieuTrung['han_tra'] ?? ''),
            ],
        ]);
    }

    phan_hoi_json([
        'thanh_cong'   => true,
        'co_phieu_gop' => false,
        'phieu'        => null,
    ]);
}

$maSoTruong = trim((string)($_GET['ma_so_truong'] ?? ''));
$tuKhoa = trim((string)($_GET['tu_khoa'] ?? ''));

// 1. Tìm chính xác theo mã số trường (MSSV / MSGV)
if ($maSoTruong !== '') {
    $nguoiMuon = nguoi_muon_tim_theo_ma_so_truong($maSoTruong);
    if ($nguoiMuon !== null) {
        phan_hoi_json([
            'thanh_cong' => true,
            'du_lieu'    => $nguoiMuon,
        ]);
    } else {
        phan_hoi_json([
            'thanh_cong' => false,
            'loi'        => 'Không tìm thấy hồ sơ người mượn với mã số này.',
        ], 404);
    }
}

// 2. Tìm kiếm nhanh theo từ khóa (gợi ý tự động)
$gioiHan = max(1, min(30, doc_so_nguyen('limit', 10, $_GET)));
$danhSach = nguoi_muon_tim_kiem_nhanh($tuKhoa, $gioiHan);

phan_hoi_json([
    'thanh_cong' => true,
    'so_luong'   => count($danhSach),
    'du_lieu'    => $danhSach,
]);

