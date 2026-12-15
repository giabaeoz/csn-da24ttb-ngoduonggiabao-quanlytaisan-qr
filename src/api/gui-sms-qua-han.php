<?php

/**
 * API JSON: Nhắc trả thiết bị QUÁ HẠN qua SMS.
 * - POST phieu_id=<id>  : nhắc một phiếu.
 * - POST tat_ca=1       : nhắc toàn bộ phiếu quá hạn đủ điều kiện của phòng trực (tối đa 20 tin / lượt).
 * Chỉ Nhân viên phòng trực (quyền nghiep_vu_muon_tra + có phòng trực) được gửi, và chỉ cho phiếu thuộc phòng trực của mình.
 * Trả về: {thanh_cong, da_gui, loi, bo_qua, thong_bao}
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/core/khoi-dong.php';
require_once dirname(__DIR__) . '/app/services/sms-service.php';

$phanHoiLoi = static function (string $thongBao, int $maHttp): void {
    phan_hoi_json([
        'thanh_cong' => false,
        'da_gui'     => 0,
        'loi'        => 0,
        'bo_qua'     => 0,
        'thong_bao'  => $thongBao,
    ], $maHttp);
};

if (!la_post()) {
    $phanHoiLoi('Phương thức không hợp lệ.', 405);
}

$nguoiDung = nguoi_dung_hien_tai();
if ($nguoiDung === null) {
    $phanHoiLoi('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', 401);
}

if (!csrf_kiem_tra()) {
    $phanHoiLoi('Phiên bảo mật đã hết hạn. Vui lòng tải lại trang.', 419);
}

// Quản lý không thực hiện nghiệp vụ mượn - trả nên không được gửi nhắc
$phongTrucId = (int)($nguoiDung['phong_truc_id'] ?? 0);
if (!co_quyen('nghiep_vu_muon_tra', $nguoiDung) || $phongTrucId <= 0) {
    $phanHoiLoi('Chỉ nhân viên phòng trực mới được gửi nhắc quá hạn cho phiếu thuộc phòng trực của mình.', 403);
}

if (!nhac_qua_han_dang_bat()) {
    $phanHoiLoi(sms_mo_ta_ma_loi('sms_dang_tat'), 400);
}

$nhanVienId = (int)($nguoiDung['id'] ?? 0);
$tatCa = doc_so_nguyen('tat_ca', 0, $_POST) === 1;
$phieuId = doc_so_nguyen('phieu_id', 0, $_POST);

if (!$tatCa && $phieuId <= 0) {
    $phanHoiLoi('Thiếu mã phiếu mượn cần nhắc.', 422);
}

// Kiểm tra phạm vi phòng trực trước khi gửi (chỉ SELECT)
if (!$tatCa) {
    $phieu = sms_tai_phieu($phieuId);
    if ($phieu === null) {
        $phanHoiLoi(sms_mo_ta_ma_loi('khong_tim_thay_phieu'), 404);
    }
    if ((int)$phieu['phong_truc_id'] !== $phongTrucId) {
        $phanHoiLoi(sms_mo_ta_ma_loi('khac_phong_truc'), 403);
    }
}

// Giải phóng khóa phiên để thao tác gửi (có thể vài giây) không chặn các trang khác của người dùng
session_write_close();

$luuLichSuChuong = static function (bool $laThanhCong, string $noiDung): void {
    if ($noiDung === '') {
        return;
    }
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    if (!isset($_SESSION['__lich_su_thong_bao']) || !is_array($_SESSION['__lich_su_thong_bao'])) {
        $_SESSION['__lich_su_thong_bao'] = [];
    }
    array_unshift($_SESSION['__lich_su_thong_bao'], [
        'loai'      => $laThanhCong ? 'thanh_cong' : 'loi',
        'noi_dung'  => $noiDung,
        'thoi_gian' => date('H:i - d/m/Y'),
    ]);
    if (count($_SESSION['__lich_su_thong_bao']) > 15) {
        $_SESSION['__lich_su_thong_bao'] = array_slice($_SESSION['__lich_su_thong_bao'], 0, 15);
    }
    $_SESSION['__so_thong_bao_chua_doc'] = min(
        count($_SESSION['__lich_su_thong_bao']),
        (int)($_SESSION['__so_thong_bao_chua_doc'] ?? 0) + 1
    );
    session_write_close();
};

if ($tatCa) {
    $kq = sms_nhac_tat_ca($phongTrucId, $nhanVienId);
    $tong = $kq['da_gui'] + $kq['loi'] + $kq['bo_qua'];

    if ($kq['ma_loi'] !== '') {
        $thongBao = sms_mo_ta_ma_loi($kq['ma_loi']);
    } elseif ($tong === 0) {
        $thongBao = 'Không có phiếu quá hạn nào cần nhắc lúc này (đã nhắc gần đây, đã đủ số lần hoặc thiếu SĐT/email hợp lệ).';
    } else {
        $phanKenh = [];
        if (sms_dang_bat()) {
            $tkSms = $kq['theo_kenh'][KENH_SMS] ?? ['da_gui' => 0, 'loi' => 0, 'bo_qua' => 0];
            $phanKenh[] = sprintf('SMS: %d ok, %d lỗi, %d bỏ qua', $tkSms['da_gui'], $tkSms['loi'], $tkSms['bo_qua']);
        }
        if (email_dang_bat()) {
            $tkEm = $kq['theo_kenh'][KENH_EMAIL] ?? ['da_gui' => 0, 'loi' => 0, 'bo_qua' => 0];
            $phanKenh[] = sprintf('Email: %d ok, %d lỗi, %d bỏ qua', $tkEm['da_gui'], $tkEm['loi'], $tkEm['bo_qua']);
        }
        $thongBao = sprintf(
            'Nhắc quá hạn (%d phiếu gửi, %d lỗi, %d bỏ qua)%s.',
            $kq['da_gui'],
            $kq['loi'],
            $kq['bo_qua'],
            !empty($phanKenh) ? ' - ' . implode(' | ', $phanKenh) : ''
        );
    }

    $thanhCongTatCa = $kq['ma_loi'] === '' && $kq['loi'] === 0;
    $luuLichSuChuong($thanhCongTatCa, $thongBao);

    phan_hoi_json([
        'thanh_cong' => $thanhCongTatCa,
        'da_gui'     => $kq['da_gui'],
        'loi'        => $kq['loi'],
        'bo_qua'     => $kq['bo_qua'],
        'theo_kenh'  => $kq['theo_kenh'] ?? [],
        'thong_bao'  => $thongBao,
    ]);
}

$kq = sms_nhac_mot_phieu($phieuId, $nhanVienId, $phongTrucId);
$daGui = $kq['trang_thai'] === SMS_DA_GUI;
$maPhieuHienThi = (string)($phieu['ma_phieu_muon'] ?? '');
$coChiTietKenh = !empty($kq['chi_tiet_kenh']);
$thongBaoMotPhieu = $coChiTietKenh
    ? 'Phiếu ' . $maPhieuHienThi . ' - ' . $kq['thong_bao']
    : $kq['thong_bao'];

$luuLichSuChuong($daGui, $thongBaoMotPhieu);

phan_hoi_json([
    'thanh_cong'    => $daGui,
    'da_gui'        => $daGui ? 1 : 0,
    'loi'           => $kq['trang_thai'] === SMS_LOI ? 1 : 0,
    'bo_qua'        => $kq['trang_thai'] === SMS_BO_QUA ? 1 : 0,
    'chi_tiet_kenh' => $kq['chi_tiet_kenh'] ?? [],
    'thong_bao'     => $thongBaoMotPhieu,
]);
