<?php
/**
 * API JSON chạy ngầm: Gửi email xác nhận mượn thiết bị (kèm mã QR PNG của phiếu mượn).
 * Giải phóng khóa phiên ngay trước khi kết nối SMTP để không làm chậm thao tác lập phiếu kế tiếp.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/core/khoi-dong.php';
require_once dirname(__DIR__) . '/app/services/sms-service.php';

if (!la_post()) {
    phan_hoi_json(['thanh_cong' => false, 'thong_bao' => 'Phương thức không hợp lệ.'], 405);
}

$nguoiDung = nguoi_dung_hien_tai();
if ($nguoiDung === null) {
    phan_hoi_json(['thanh_cong' => false, 'thong_bao' => 'Phiên đăng nhập đã hết hạn.'], 401);
}

if (!csrf_kiem_tra()) {
    phan_hoi_json(['thanh_cong' => false, 'thong_bao' => 'Phiên bảo mật không hợp lệ.'], 419);
}

if (!co_quyen('nghiep_vu_muon_tra', $nguoiDung)) {
    phan_hoi_json(['thanh_cong' => false, 'thong_bao' => 'Không có quyền thực hiện.'], 403);
}

$phieuId = doc_so_nguyen('phieu_id', 0, $_POST);
$laGop = doc_so_nguyen('la_gop', 0, $_POST) === 1;
if ($phieuId <= 0) {
    phan_hoi_json(['thanh_cong' => false, 'thong_bao' => 'Thiếu mã phiếu mượn.'], 422);
}

// Kiểm tra phạm vi phòng trực (nếu không phải Quản trị viên)
$phongTrucNv = (int)($nguoiDung['phong_truc_id'] ?? 0);
if (($nguoiDung['vai_tro'] ?? '') !== VAI_TRO_QUAN_TRI && $phongTrucNv > 0) {
    $phieuKiemTra = sms_tai_phieu($phieuId);
    if ($phieuKiemTra === null || (int)$phieuKiemTra['phong_truc_id'] !== $phongTrucNv) {
        phan_hoi_json(['thanh_cong' => false, 'thong_bao' => 'Phiếu không thuộc phạm vi phòng trực.'], 403);
    }
}

// Giải mã ảnh QR PNG gửi từ trình duyệt (tùy chọn, giới hạn < 200KB)
$qrPngBinary = null;
$qrBase64Raw = trim((string)($_POST['qr_png'] ?? ''));
if ($qrBase64Raw !== '' && strlen($qrBase64Raw) <= 280000) {
    if (str_starts_with($qrBase64Raw, 'data:image/png;base64,')) {
        $qrBase64Raw = substr($qrBase64Raw, strlen('data:image/png;base64,'));
    }
    $decoded = base64_decode($qrBase64Raw, true);
    if (is_string($decoded) && strlen($decoded) > 32 && strlen($decoded) <= 200000 && str_starts_with($decoded, "\x89PNG\r\n\x1a\n")) {
        $qrPngBinary = $decoded;
    }
}

// Giải phóng khóa phiên ngay lập tức để cán bộ lập phiếu khác không bị nghẽn
session_write_close();
ignore_user_abort(true);

$kq = email_gui_xac_nhan_muon($phieuId, $laGop, $qrPngBinary);

// Lưu kết quả vào lịch sử chuông thông báo nếu đã gửi hoặc lỗi (không ghi khi bỏ qua)
if (!$kq['bo_qua'] && $kq['thong_bao'] !== '') {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (!isset($_SESSION['__lich_su_thong_bao']) || !is_array($_SESSION['__lich_su_thong_bao'])) {
            $_SESSION['__lich_su_thong_bao'] = [];
        }
        array_unshift($_SESSION['__lich_su_thong_bao'], [
            'loai'      => $kq['thanh_cong'] ? 'thanh_cong' : 'loi',
            'noi_dung'  => $kq['thong_bao'],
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
    }
}

phan_hoi_json([
    'thanh_cong' => $kq['thanh_cong'],
    'bo_qua'     => $kq['bo_qua'],
    'email'      => $kq['email'],
    'thong_bao'  => $kq['thong_bao'],
]);
