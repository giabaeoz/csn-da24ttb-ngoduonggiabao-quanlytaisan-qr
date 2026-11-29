<?php
/**
 * API JSON: Đánh dấu đã đọc / xóa lịch sử thông báo trên thanh Topbar.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/core/khoi-dong.php';

header('Content-Type: application/json; charset=utf-8');

if (nguoi_dung_hien_tai() === null) {
    http_response_code(401);
    echo json_encode(['thanh_cong' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!la_post()) {
    http_response_code(405);
    echo json_encode(['thanh_cong' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$hanhDong = trim((string)($_POST['hanh_dong'] ?? 'da_doc'));
$soQuaHan = max(0, (int)($_POST['so_qua_han'] ?? 0));

if ($hanhDong === 'xoa_tat_ca') {
    xoa_lich_su_thong_bao();
    if ($soQuaHan > 0) {
        danh_dau_da_doc_thong_bao($soQuaHan);
    }
} else {
    danh_dau_da_doc_thong_bao($soQuaHan);
}

echo json_encode(['thanh_cong' => true, 'so_chua_doc' => 0], JSON_UNESCAPED_UNICODE);
