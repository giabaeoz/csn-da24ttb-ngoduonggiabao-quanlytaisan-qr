<?php
/**
 * API JSON Điều chuyển nhanh thiết bị ngay trong giao diện Lập phiếu mượn
 * khi quét thiết bị cố định ở phòng khác để thay thế thiết bị hư tại phòng đang mượn.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/core/khoi-dong.php';
require_once dirname(__DIR__) . '/app/services/dieu-chuyen-service.php';
require_once dirname(__DIR__) . '/app/services/danh-muc-service.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    phan_hoi_json(['thanh_cong' => false, 'loi' => 'Phương thức không hợp lệ.'], 405);
}

yeu_cau_mot_trong_cac_quyen(['tao_dieu_chuyen', 'nghiep_vu_muon_tra']);

if (!csrf_kiem_tra()) {
    phan_hoi_json(['thanh_cong' => false, 'loi' => 'Phiên bảo mật đã hết hạn. Vui lòng tải lại trang.'], 419);
}

$nguoiDung = nguoi_dung_hien_tai();
$nhanVienId = (int)($nguoiDung['id'] ?? 0);
$phongTrucId = (int)($nguoiDung['phong_truc_id'] ?? 0);
if ($phongTrucId <= 0 && ($nguoiDung['vai_tro'] ?? '') === VAI_TRO_QUAN_TRI) {
    $phongTrucId = doc_so_nguyen('phong_truc_id', 1, $_POST);
}

$taiSanId = doc_so_nguyen('tai_san_id', 0, $_POST);
$phongDiId = doc_so_nguyen('phong_hoc_di_id', 0, $_POST);
$phongDenId = doc_so_nguyen('phong_hoc_den_id', 0, $_POST);
$maPhongDi = trim((string)($_POST['ma_phong_di'] ?? ''));
$maPhongDen = trim((string)($_POST['ma_phong_den'] ?? ''));
$lyDo = trim((string)($_POST['ly_do'] ?? ''));

if ($phongDiId <= 0 && $maPhongDi !== '') {
    $phongDiId = phong_hoc_tim_hoac_tao_nhanh($maPhongDi);
}
if ($phongDenId <= 0 && $maPhongDen !== '') {
    $phongDenId = phong_hoc_tim_hoac_tao_nhanh($maPhongDen);
}

$kq = dieu_chuyen_nhanh_thay_the($taiSanId, $phongDiId, $phongDenId, $lyDo, $nhanVienId, $phongTrucId);

if (!$kq['thanh_cong']) {
    phan_hoi_json([
        'thanh_cong' => false,
        'loi'        => $kq['loi'],
    ], 422);
}

phan_hoi_json([
    'thanh_cong'     => true,
    'id'             => $kq['id'],
    'ma_dieu_chuyen' => $kq['ma_dieu_chuyen'],
    'du_lieu'        => $kq['tai_san'],
]);
