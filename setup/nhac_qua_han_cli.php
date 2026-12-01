<?php
/**
 * Tác vụ định kỳ: nhắc SMS cho toàn bộ phiếu mượn QUÁ HẠN đủ điều kiện (toàn trường).
 * Chạy: C:\xampp\php\php.exe setup/nhac_qua_han_cli.php
 * Có thể lên lịch bằng Windows Task Scheduler (xem setup/HUONG-DAN.md).
 * Chỉ đọc CSDL; nhật ký ghi vào src/app/storage/sms-nhat-ky.jsonl.
 */

declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Chỉ được chạy từ dòng lệnh (CLI).');
}

require_once dirname(__DIR__) . '/src/app/core/khoi-dong.php';
require_once dirname(__DIR__) . '/src/app/services/sms-service.php';

$cauHinhSms = sms_cau_hinh();
$cauHinhEmail = email_cau_hinh();
$kenhBat = [];
if ($cauHinhSms['bat']) {
    $kenhBat[] = 'SMS (' . $cauHinhSms['nha_cung_cap'] . ')';
}
if ($cauHinhEmail['bat']) {
    $kenhBat[] = 'Email (PHPMailer)';
}
echo '[' . date('Y-m-d H:i:s') . '] NHẮC QUÁ HẠN - kênh bật: ' . (!empty($kenhBat) ? implode(', ', $kenhBat) : 'không có') . "\n";

if (!nhac_qua_han_dang_bat()) {
    echo "  Cả hai kênh SMS và Email đều đang TẮT trong config.local.php. Không gửi gì.\n";
    exit(0);
}

$ketQua = sms_nhac_tat_ca(null, null);

if ($ketQua['ma_loi'] !== '') {
    echo '  ' . sms_mo_ta_ma_loi($ketQua['ma_loi']) . "\n";
}
echo "  Tổng phiếu — Đã gửi: {$ketQua['da_gui']} | Lỗi: {$ketQua['loi']} | Bỏ qua: {$ketQua['bo_qua']}\n";
if ($cauHinhSms['bat']) {
    $tk = $ketQua['theo_kenh'][KENH_SMS];
    echo "  Kênh SMS   — Đã gửi: {$tk['da_gui']} | Lỗi: {$tk['loi']} | Bỏ qua: {$tk['bo_qua']}\n";
}
if ($cauHinhEmail['bat']) {
    $tk = $ketQua['theo_kenh'][KENH_EMAIL];
    echo "  Kênh Email — Đã gửi: {$tk['da_gui']} | Lỗi: {$tk['loi']} | Bỏ qua: {$tk['bo_qua']}\n";
}

exit(in_array($ketQua['ma_loi'], ['khong_ghi_duoc_nhat_ky', 'loi_he_thong'], true) || $ketQua['loi'] > 0 ? 1 : 0);
