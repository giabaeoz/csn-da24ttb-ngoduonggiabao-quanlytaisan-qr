<?php

/**
 * Giao diện xem chi tiết Phiếu mượn - trả (Loan Detail View) - Chuẩn Design System
 *
 * @var array<string, mixed> $phieu Dữ liệu phiếu mượn và danh sách chi tiết thiết bị
 * @var string $tieuDeTrang Tiêu đề trang
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/layout/dau-trang.php';

$laDangMuon = ($phieu['trang_thai'] ?? '') === 'DANG_MUON';
$quaHan = false;
if ($laDangMuon && !empty($phieu['han_tra'])) {
    $quaHan = strtotime((string)$phieu['han_tra']) < time();
}

$dsChiTiet = $phieu['chi_tiet'] ?? [];
$tenChuaMa = static fn(string $ten, string $ma): bool => $ma !== '' && mb_stripos($ten, $ma) !== false;
$tongThietBi = count($dsChiTiet);
$chuaTraCount = 0;
foreach ($dsChiTiet as $item) {
    if (empty($item['thoi_gian_tra'])) {
        $chuaTraCount++;
    }
}

// Tạo chữ cái viết tắt cho avatar người mượn (2 chữ cuối của họ tên)
$tenNmRaw = trim((string)($phieu['ten_nguoi_muon'] ?? ''));
$cacTuTen = preg_split('/\s+/u', $tenNmRaw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
if (count($cacTuTen) >= 2) {
    $chuVietTat = mb_strtoupper(
        mb_substr($cacTuTen[count($cacTuTen) - 2], 0, 1) . mb_substr($cacTuTen[count($cacTuTen) - 1], 0, 1)
    );
} elseif (count($cacTuTen) === 1) {
    $chuVietTat = mb_strtoupper(mb_substr($cacTuTen[0], 0, 2));
} else {
    $chuVietTat = 'NM';
}

// Lịch sử nhắc SMS quá hạn (đọc từ tệp nhật ký, không truy vấn CSDL)
require_once dirname(__DIR__, 2) . '/services/sms-service.php';
$lichSuSms = [];
try {
    $lichSuSms = array_slice(array_reverse(sms_doc_nhat_ky((int)($phieu['id'] ?? 0))), 0, 20);
} catch (Throwable $e) {
    error_log('[SMS] Không đọc được nhật ký SMS: ' . $e->getMessage());
}
$hienLichSuSms = !empty($lichSuSms) || nhac_qua_han_dang_bat();
$nguoiDungCt = nguoi_dung_hien_tai();
$phongTrucCtId = (int)($nguoiDungCt['phong_truc_id'] ?? 0);
$coTheNhacCt = $quaHan
    && nhac_qua_han_dang_bat()
    && co_quyen('nghiep_vu_muon_tra')
    && $phongTrucCtId > 0
    && (int)($phieu['phong_truc_id'] ?? 0) === $phongTrucCtId;
$emailLuuDb = trim((string)($phieu['email'] ?? ''));
$emailHienThi = sms_email_nguoi_nhan($phieu);
$emailSuyRaTuMssv = ($emailHienThi !== null && $emailLuuDb === '');
?>

<!-- Thanh công cụ đầu trang (hiển thị khi mở trang riêng) -->
<div class="thanh-cong-cu-trang no-print">
    <div>
        <h1 class="tieu-de-trang mb-0">Phiếu mượn: <?= e($phieu['ma_phieu'] ?? '') ?></h1>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?php if (!empty($phieu['nguoi_muon_id']) && !empty($_GET['tu_nguoi_muon'])): ?>
            <a href="<?= url('nguoi-muon/chi-tiet.php?id=' . (int)$phieu['nguoi_muon_id']) ?>" class="btn btn-phu">
                <?= icon('arrow-left', 'bieu-tuong-sm') ?>
                <span>Hồ sơ người mượn</span>
            </a>
        <?php endif; ?>
        <a href="<?= e(url_quay_lai('muon-tra/index.php')) ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại</span>
        </a>
    </div>
</div>

<!-- Cảnh báo nếu phiếu mượn quá hạn -->
<?php if ($quaHan): ?>
    <div class="alert alert-danger d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3 no-print" role="alert">
        <div class="d-flex align-items-center gap-3">
            <?= icon('alert-triangle', 'bieu-tuong-md') ?>
            <div>
                Quá hạn trả từ <strong><?= dinh_dang_ngay_gio($phieu['han_tra']) ?></strong>, còn <strong><?= $chuaTraCount ?></strong> thiết bị chưa trả.
            </div>
        </div>
        <?php if ($coTheNhacCt): ?>
            <button type="button" class="btn btn-sm btn-danger" data-nhac-chi-tiet="1"
                data-api="<?= e(url('api/gui-sms-qua-han.php')) ?>"
                data-csrf="<?= e(csrf_token()) ?>"
                data-phieu-id="<?= (int)$phieu['id'] ?>"
                data-ma-phieu="<?= e((string)$phieu['ma_phieu']) ?>"
                data-nguoi-muon="<?= e(trim((string)($phieu['ten_nguoi_muon'] ?? '') . (!empty($phieu['ma_so_truong']) ? ' (' . $phieu['ma_so_truong'] . ')' : ''))) ?>"
                data-han-tra="<?= !empty($phieu['han_tra']) ? e(dinh_dang_ngay_gio($phieu['han_tra'])) : '' ?>"
                data-kenh-sms="<?= sms_dang_bat() ? '1' : '0' ?>"
                data-kenh-email="<?= email_dang_bat() ? '1' : '0' ?>">
                <?= icon('bell', 'bieu-tuong-sm') ?>
                <span>Nhắc quá hạn</span>
            </button>
        <?php endif; ?>
    </div>
    <div id="ketQuaNhacChiTiet" class="d-none mb-3 no-print"></div>
<?php endif; ?>

<!-- Khối tiêu đề biên bản (chỉ xuất hiện khi in ra giấy) -->
<div class="d-none d-print-block mb-4">
    <div class="row align-items-center border-bottom pb-3 mb-3">
        <div class="col-7 text-center">
            <div class="fw-bold small text-uppercase">TRƯỜNG ĐẠI HỌC CÔNG NGHỆ</div>
            <div class="fw-bold fs-6 text-uppercase">PHÒNG QUẢN TRỊ THIẾT BỊ & CƠ SỞ VẬT CHẤT</div>
            <div class="small fst-italic">Phòng trực: <?= e($phieu['ten_phong_truc'] ?? '') ?></div>
        </div>
        <div class="col-5 text-center">
            <div class="fw-bold small text-uppercase">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
            <div class="fw-bold small">Độc lập - Tự do - Hạnh phúc</div>
            <div class="small fst-italic">Ngày <?= date('d') ?> tháng <?= date('m') ?> năm <?= date('Y') ?></div>
        </div>
    </div>
    <div class="text-center my-3">
        <h4 class="fw-bold text-uppercase mb-1">PHIẾU MƯỢN TRẢ THIẾT BỊ DẠY HỌC</h4>
        <div class="small text-muted">Mã phiếu: <strong><?= e($phieu['ma_phieu']) ?></strong></div>
    </div>
</div>

<div class="ct-thiet-bi-the mb-4">
    <!-- Đầu phiếu: Icon + Mã phiếu + Trạng thái & Cụm nút tác vụ -->
    <div class="ct-dau-phieu">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="ct-hop-icon-lon">
                <?= icon('clipboard-check', 'bieu-tuong') ?>
            </div>
            <div class="min-w-0">
                <div class="text-primary fw-semibold text-uppercase mb-1" style="font-size: 11.5px; letter-spacing: 0.03em;">
                    Phiếu mượn
                </div>
                <h2 class="h4 fw-bold text-dark mb-0 text-truncate"><?= e($phieu['ma_phieu'] ?? '') ?></h2>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 no-print">
            <?php if ($quaHan): ?>
                <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">
                    <?= icon('alert-triangle', 'bieu-tuong-sm') ?>
                    <span>Quá hạn &middot; còn <?= $chuaTraCount ?></span>
                </span>
            <?php elseif ($laDangMuon): ?>
                <span class="huy-hieu-tt huy-hieu-tt-canh-bao">
                    <?= icon('clock', 'bieu-tuong-sm') ?>
                    <span>Đang mượn &middot; còn <?= $chuaTraCount ?></span>
                </span>
            <?php else: ?>
                <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">
                    <?= icon('check-circle-2', 'bieu-tuong-sm') ?>
                    <span>Đã trả đủ</span>
                </span>
            <?php endif; ?>

            <?php if (!empty($dsChiTiet)): ?>
                <a href="<?= url('tai-san/in-qr.php?ids=' . implode(',', array_column($dsChiTiet, 'tai_san_id'))) ?>" class="btn btn-phu" target="_blank">
                    <?= icon('qr-code', 'bieu-tuong-sm') ?>
                    <span>In tem QR</span>
                </a>
            <?php endif; ?>

            <?php if ($chuaTraCount > 0 && co_quyen('nghiep_vu_muon_tra')): ?>
                <button type="button" class="btn btn-phu" onclick="window.print();">
                    <?= icon('printer', 'bieu-tuong-sm') ?>
                    <span>In phiếu</span>
                </button>
                <a href="<?= url('muon-tra/tra.php?ma_phieu=' . urlencode((string)$phieu['ma_phieu'])) ?>" class="btn btn-chinh">
                    <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
                    <span>Nhận trả (<?= $chuaTraCount ?>)</span>
                </a>
            <?php else: ?>
                <button type="button" class="btn btn-chinh" onclick="window.print();">
                    <?= icon('printer', 'bieu-tuong-sm') ?>
                    <span>In phiếu</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Khối 2 cột: Trái (Người mượn + 6 ô thông tin) | Phải (Mã QR phiếu) -->
    <div class="ct-luoi-chinh ct-luoi-chinh-can-bang">
        <div class="ct-cot-trai">
            <!-- Thẻ nổi bật Người mượn & Phòng học -->
            <div class="ct-nguoi-muon-box align-items-start">
                <div class="d-flex align-items-start gap-3 min-w-0 flex-grow-1">
                    <div class="ct-avatar-tron flex-shrink-0"><?= e($chuVietTat) ?></div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-dark" style="font-size: 18px; line-height: 1.3;">
                                <?= e($phieu['ten_nguoi_muon'] ?? '') ?>
                            </span>
                            <?php
                            $loaiNm = $phieu['loai_nguoi_muon'] ?? '';
                            if ($loaiNm === 'SINH_VIEN') {
                                echo '<span class="huy-hieu huy-hieu-chinh">Sinh viên</span>';
                            } elseif ($loaiNm === 'GIANG_VIEN') {
                                echo '<span class="huy-hieu huy-hieu-chinh">Giảng viên</span>';
                            } else {
                                echo '<span class="huy-hieu huy-hieu-xam">Cán bộ / NV</span>';
                            }
                            ?>
                        </div>
                        <div class="fw-bold text-dark small mt-1">
                            Mã số: <?= e($phieu['ma_so_truong'] ?? '-') ?>
                            <?php if (!empty($phieu['lop_don_vi'])): ?>
                                &nbsp;&middot;&nbsp; Lớp/Đơn vị: <?= e($phieu['lop_don_vi']) ?>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex flex-wrap gap-3 mt-2 pt-2 border-top small fw-bold text-dark">
                            <div class="d-inline-flex align-items-center gap-1">
                                <?= icon('phone', 'bieu-tuong-sm text-dark') ?>
                                <span>SĐT:</span>
                                <?php if (!empty($phieu['so_dien_thoai'])): ?>
                                    <a href="tel:<?= e($phieu['so_dien_thoai']) ?>" class="fw-bold text-dark text-decoration-none">
                                        <?= e($phieu['so_dien_thoai']) ?>
                                    </a>
                                <?php else: ?>
                                    <span>Chưa có</span>
                                <?php endif; ?>
                            </div>
                            <div class="d-inline-flex align-items-center gap-1 min-w-0">
                                <svg class="bieu-tuong bieu-tuong-sm text-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="20" height="16" x="2" y="4" rx="2" />
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                </svg>
                                <span>Email:</span>
                                <?php if ($emailHienThi !== null): ?>
                                    <a href="mailto:<?= e($emailHienThi) ?>" class="fw-bold text-dark text-decoration-none text-truncate">
                                        <?= e($emailHienThi) ?>
                                    </a>
                                    <?php if ($emailSuyRaTuMssv): ?>
                                        <span>(theo MSSV)</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span>Chưa có</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ct-phong-hoc-box flex-shrink-0">
                    <div class="text-primary fw-medium d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                        <?= icon('map-pin', 'bieu-tuong-sm') ?>
                        <span>Phòng học</span>
                    </div>
                    <div class="fw-bold text-primary" style="font-size: 20px; line-height: 1.25; margin: 2px 0;">
                        <?= e($phieu['ma_phong'] ?? '') ?>
                    </div>
                    <div class="text-secondary" style="font-size: 12px;">
                        <?php if (!empty($phieu['toa_nha'])): ?>
                            Tòa <?= e($phieu['toa_nha']) ?><?= !empty($phieu['tang']) ? ', tầng ' . e((string)$phieu['tang']) : '' ?>
                        <?php else: ?>
                            Phòng học giảng đường
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Lưới thông tin phiếu (gọn 5 ô, Ghi chú trải 2 cột) -->
            <div class="ct-luoi-thong-so-3">
                <div class="ct-o-thong-tin">
                    <div class="ct-o-thong-tin-nhan">
                        <?= icon('clock', 'bieu-tuong-sm text-primary') ?>
                        <span>Mượn lúc</span>
                    </div>
                    <div class="ct-o-thong-tin-gia-tri">
                        <?= dinh_dang_ngay_gio($phieu['thoi_gian_muon'] ?? '') ?>
                    </div>
                </div>

                <div class="ct-o-thong-tin">
                    <div class="ct-o-thong-tin-nhan">
                        <?= icon('calendar', 'bieu-tuong-sm text-primary') ?>
                        <span>Hạn trả</span>
                    </div>
                    <div class="ct-o-thong-tin-gia-tri <?= $quaHan ? 'text-danger' : '' ?>">
                        <?= dinh_dang_ngay_gio($phieu['han_tra'] ?? '') ?>
                    </div>
                </div>

                <div class="ct-o-thong-tin">
                    <div class="ct-o-thong-tin-nhan">
                        <?= icon('home', 'bieu-tuong-sm text-primary') ?>
                        <span>Phòng trực</span>
                    </div>
                    <div class="ct-o-thong-tin-gia-tri">
                        <?= e($phieu['ten_phong_truc'] ?? '') ?><?= $tenChuaMa((string)($phieu['ten_phong_truc'] ?? ''), (string)($phieu['ma_phong_truc'] ?? '')) ? '' : ' (' . e($phieu['ma_phong_truc'] ?? '') . ')' ?>
                    </div>
                </div>

                <div class="ct-o-thong-tin">
                    <div class="ct-o-thong-tin-nhan">
                        <?= icon('user-check', 'bieu-tuong-sm text-primary') ?>
                        <span>Người lập phiếu</span>
                    </div>
                    <div class="ct-o-thong-tin-gia-tri">
                        <?= e($phieu['ten_nhan_vien_lap'] ?? '---') ?>
                    </div>
                </div>

                <div class="ct-o-thong-tin" style="grid-column: span 2;">
                    <div class="ct-o-thong-tin-nhan">
                        <?= icon('info', 'bieu-tuong-sm text-primary') ?>
                        <span>Ghi chú</span>
                    </div>
                    <div class="ct-o-thong-tin-gia-tri">
                        <?php if (!empty($phieu['ghi_chu'])): ?>
                            <?= e($phieu['ghi_chu']) ?>
                        <?php else: ?>
                            <span class="text-muted fw-normal">Không có</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cột phải: Mã QR phiếu -->
        <div class="no-print min-w-0">
            <div class="ct-khung-qr ct-khung-qr-cao">
                <div class="text-muted small fw-medium mb-3">Mã QR phiếu</div>
                <div class="ct-qr-hop-trang mb-3">
                    <div id="ticket_qr" data-qr="<?= e($phieu['ma_phieu']) ?>" data-qr-size="140" class="d-inline-block"></div>
                </div>
                <div class="fw-bold text-primary mb-1" style="font-size: 14.5px;">
                    <?= e($phieu['ma_phieu']) ?>
                </div>
                <div class="text-muted" style="font-size: 12px;">
                    Quét để đối chiếu hoặc nhận trả
                </div>
            </div>
        </div>
    </div>

    <!-- Bảng Danh sách thiết bị mượn -->
    <div class="mt-4 pt-2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <?= icon('package', 'bieu-tuong text-primary') ?>
                <h3 class="h6 fw-bold text-dark mb-0">Thiết bị mượn (<?= $tongThietBi ?>)</h3>
            </div>
            <?php if ($chuaTraCount === 0): ?>
                <span class="huy-hieu huy-hieu-thanh-cong">
                    <?= icon('check-circle-2', 'bieu-tuong-sm') ?>
                    <span>Đã trả <?= $tongThietBi ?>/<?= $tongThietBi ?></span>
                </span>
            <?php else: ?>
                <span class="huy-hieu huy-hieu-canh-bao">
                    <?= icon('clock', 'bieu-tuong-sm') ?>
                    <span>Đã trả <?= $tongThietBi - $chuaTraCount ?>/<?= $tongThietBi ?></span>
                </span>
            <?php endif; ?>
        </div>

        <div class="ct-bang-khung">
            <div class="table-responsive">
                <table class="ct-bang-gan-day mb-0">
                    <thead>
                        <tr>
                            <th style="width: 56px;">STT</th>
                            <th style="width: 110px;">Mã TS</th>
                            <th>Tên thiết bị</th>
                            <th style="width: 100px;">Lúc mượn</th>
                            <th style="width: 165px;">Trả lúc</th>
                            <th style="width: 150px;">Tình trạng khi trả</th>
                            <th style="width: 165px;">Cán bộ nhận trả</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dsChiTiet)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    Chưa có thiết bị nào trong phiếu mượn này.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dsChiTiet as $idx => $item): ?>
                                <?php
                                $daTra = !empty($item['thoi_gian_tra']);
                                $urlAnh = !empty($item['hinh_anh']) ? tai_san_lay_url_anh($item['hinh_anh']) : null;

                                $ttMuon = (string)($item['tinh_trang_muon'] ?? 'TOT');
                                $labelTtMuon = ($ttMuon === 'HU_HONG') ? 'Hư hỏng' : 'Tốt';
                                $classTtMuon = ($ttMuon === 'HU_HONG') ? 'huy-hieu-nguy-hiem' : 'huy-hieu-thanh-cong';

                                $ttTra = (string)($item['tinh_trang_tra'] ?? '');
                                $laTraLoi = in_array($ttTra, ['HU_HONG', 'MAT'], true);
                                $labelTtTra = ($ttTra === 'TOT' || $ttTra === 'BINH_THUONG') ? 'Tốt' : (($ttTra === 'HU_HONG') ? 'Hư hỏng' : (($ttTra === 'MAT') ? 'Mất' : $ttTra));
                                ?>
                                <tr>
                                    <td class="text-muted text-nowrap"><?= $idx + 1 ?></td>
                                    <td class="text-nowrap">
                                        <a href="<?= url('tai-san/chi-tiet.php?id=' . (int)$item['tai_san_id'] . '&tu_phieu_muon=' . (int)($phieu['id'] ?? 0)) ?>" class="fw-bold text-primary text-decoration-none">
                                            <?= e($item['ma_tai_san'] ?? '') ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <?php if ($urlAnh): ?>
                                                <img src="<?= e($urlAnh) ?>" alt="<?= e($item['ten_tai_san'] ?? '') ?>" class="rounded border flex-shrink-0" style="width: 38px; height: 38px; object-fit: contain; padding: 2px; background-color: #f8fafc;">
                                            <?php else: ?>
                                                <div class="rounded border d-flex align-items-center justify-content-center text-secondary flex-shrink-0" style="width: 38px; height: 38px; background-color: #f8fafc;">
                                                    <?= icon('package', 'bieu-tuong-sm') ?>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <a href="<?= url('tai-san/chi-tiet.php?id=' . (int)$item['tai_san_id'] . '&tu_phieu_muon=' . (int)($phieu['id'] ?? 0)) ?>" class="fw-semibold text-dark text-decoration-none">
                                                    <?= e($item['ten_tai_san'] ?? '') ?>
                                                </a>
                                                <div class="mo-ta-phu">
                                                    <?= e($item['ten_loai'] ?? 'Thiết bị') ?>
                                                    <?php if ((!empty($item['hang_san_xuat']) || !empty($item['model'])) && (empty($item['model']) || mb_stripos((string)($item['ten_tai_san'] ?? ''), (string)$item['model']) === false)): ?>
                                                        &middot; <?= e(trim(($item['hang_san_xuat'] ?? '') . (!empty($item['model']) ? ' ' . $item['model'] : ''))) ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        <span class="huy-hieu <?= $classTtMuon ?>"><?= e($labelTtMuon) ?></span>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ($daTra): ?>
                                            <span class="d-inline-flex align-items-center gap-1 text-success fw-medium">
                                                <?= icon('check-circle-2', 'bieu-tuong-sm') ?>
                                                <span><?= dinh_dang_ngay_gio($item['thoi_gian_tra']) ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span class="huy-hieu huy-hieu-canh-bao">
                                                <?= icon('clock', 'bieu-tuong-sm') ?>
                                                <span>Đang mượn</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ($daTra && $labelTtTra !== ''): ?>
                                            <?php if ($laTraLoi): ?>
                                                <span class="huy-hieu huy-hieu-nguy-hiem">
                                                    <?= icon('alert-triangle', 'bieu-tuong-sm') ?>
                                                    <span><?= e($labelTtTra) ?></span>
                                                </span>
                                            <?php else: ?>
                                                <span class="huy-hieu huy-hieu-thanh-cong"><?= e($labelTtTra) ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ($daTra): ?>
                                            <span class="fw-medium text-dark"><?= e($item['ten_nhan_vien_nhan'] ?? '-') ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($hienLichSuSms): ?>
        <!-- Lịch sử nhắc quá hạn SMS / Email (đọc từ src/app/storage/sms-nhat-ky.jsonl) -->
        <div class="mt-4 pt-2 no-print">
            <div class="d-flex align-items-center gap-2 mb-3">
                <?= icon('bell', 'bieu-tuong text-primary') ?>
                <h3 class="h6 fw-bold text-dark mb-0">Lịch sử nhắc quá hạn (<?= count($lichSuSms) ?>)</h3>
            </div>
            <div class="ct-bang-khung">
                <div class="table-responsive">
                    <table class="ct-bang-gan-day mb-0">
                        <thead>
                            <tr>
                                <th style="width: 170px;">Thời gian</th>
                                <th style="width: 90px;">Kênh</th>
                                <th style="width: 130px;">Trạng thái</th>
                                <th style="width: 170px;">Nhà cung cấp</th>
                                <th>Ghi chú</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lichSuSms)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-3 text-muted">Chưa có lần nhắc quá hạn nào cho phiếu này.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($lichSuSms as $banGhiSms): ?>
                                    <?php
                                    $kenhNhac = (string)($banGhiSms['kenh'] ?? KENH_SMS);
                                    $nhanKenh = $kenhNhac === KENH_EMAIL ? 'Email' : 'SMS';
                                    $ttSms = (string)($banGhiSms['trang_thai'] ?? '');
                                    [$lopTtSms, $nhanTtSms] = match ($ttSms) {
                                        SMS_DA_GUI => ['huy-hieu-thanh-cong', 'Đã gửi'],
                                        SMS_LOI    => ['huy-hieu-nguy-hiem', 'Lỗi'],
                                        default    => ['huy-hieu-canh-bao', 'Bỏ qua'],
                                    };
                                    $nccSms = (string)($banGhiSms['nha_cung_cap'] ?? '');
                                    $nhanNccSms = match ($nccSms) {
                                        'mo_phong'        => 'Mô phỏng (không gửi thật)',
                                        'android_gateway' => 'Android SMS Gateway',
                                        'esms'            => 'eSMS',
                                        'phpmailer'       => 'PHPMailer (SMTP)',
                                        default           => $nccSms !== '' ? $nccSms : '-',
                                    };
                                    $maLoiSms = (string)($banGhiSms['ma_loi'] ?? '');
                                    ?>
                                    <tr>
                                        <td class="text-nowrap"><?= dinh_dang_ngay_gio((string)($banGhiSms['gui_luc'] ?? '')) ?></td>
                                        <td class="text-nowrap"><span class="badge bg-light text-dark border"><?= e($nhanKenh) ?></span></td>
                                        <td class="text-nowrap"><span class="huy-hieu <?= $lopTtSms ?>"><?= e($nhanTtSms) ?></span></td>
                                        <td class="text-nowrap"><?= e($nhanNccSms) ?></td>
                                        <td class="text-muted small">
                                            <?= $ttSms === SMS_DA_GUI ? '&mdash;' : e(sms_mo_ta_ma_loi($maLoiSms)) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Chữ ký biên bản (chỉ xuất hiện khi in ra giấy) -->
<div class="d-none d-print-block mt-5 pt-3">
    <div class="row text-center">
        <div class="col-6">
            <div class="fw-bold">NGƯỜI MƯỢN THIẾT BỊ</div>
            <div class="small text-muted fst-italic mb-5">(Ký và ghi rõ họ tên)</div>
            <div class="fw-bold mt-5"><?= e($phieu['ten_nguoi_muon'] ?? '') ?></div>
        </div>
        <div class="col-6">
            <div class="fw-bold">CÁN BỘ PHÒNG TRỰC GIAO NHẬN</div>
            <div class="small text-muted fst-italic mb-5">(Ký và ghi rõ họ tên)</div>
            <div class="fw-bold mt-5"><?= e($phieu['ten_nhan_vien_lap'] ?? '') ?></div>
        </div>
    </div>
</div>

<!-- Thư viện sinh QR code và khởi tạo -->
<script src="<?= url('assets/vendor/qrcode/qrcode.js') ?>"></script>
<script src="<?= url('assets/vendor/qrcode/qrcode_UTF8.js') ?>"></script>
<script src="<?= url('assets/js/qr-tao.js') ?>"></script>
<script>
    (function() {
        function veQrPhieuMuon() {
            const el = document.getElementById('ticket_qr');
            if (el && typeof taoMaQr === 'function' && !el.hasChildNodes()) {
                taoMaQr(el, el.getAttribute('data-qr') || '', {
                    size: 140,
                    margin: 1
                });
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', veQrPhieuMuon);
        } else {
            veQrPhieuMuon();
        }

        if (!window.__daGanNhacChiTiet) {
            window.__daGanNhacChiTiet = true;

            async function thucHienNhacChiTiet(nut) {
                const nhan = nut.querySelector('span');
                const nhanCu = nhan ? nhan.textContent : '';
                nut.disabled = true;
                if (nhan) nhan.textContent = 'Đang gửi...';

                const duLieu = new FormData();
                duLieu.append('csrf_token', nut.dataset.csrf || '');
                duLieu.append('phieu_id', nut.dataset.phieuId || '');

                const hopKq = document.getElementById('ketQuaNhacChiTiet');
                const hienKq = function(noiDung, thanhCong) {
                    if (typeof window.hienThongBaoHeThong === 'function') {
                        if (hopKq) hopKq.className = 'd-none mb-3 no-print';
                        window.hienThongBaoHeThong(noiDung, thanhCong);
                        return;
                    }
                    if (!hopKq) {
                        window.alert(noiDung);
                        return;
                    }
                    hopKq.className = 'alert ' + (thanhCong ? 'alert-success' : 'alert-danger') + ' mb-3 no-print';
                    hopKq.textContent = noiDung;
                };

                try {
                    const res = await fetch(nut.dataset.api, {
                        method: 'POST',
                        body: duLieu,
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });
                    let kq = null;
                    try {
                        kq = await res.json();
                    } catch (err) {
                        kq = null;
                    }
                    hienKq(
                        kq && kq.thong_bao ? kq.thong_bao : 'Không gửi được yêu cầu nhắc (mã ' + res.status + ').',
                        !!(kq && kq.thanh_cong)
                    );
                } catch (err) {
                    hienKq('Không kết nối được máy chủ. Vui lòng thử lại.', false);
                } finally {
                    nut.disabled = false;
                    if (nhan) nhan.textContent = nhanCu;
                }
            }

            document.addEventListener('click', function(e) {
                const nut = e.target.closest('[data-nhac-chi-tiet]');
                if (!nut || nut.disabled) return;
                e.preventDefault();

                const tuyChon = {
                    laTatCa: false,
                    maPhieu: nut.dataset.maPhieu || '',
                    nguoiMuon: nut.dataset.nguoiMuon || '',
                    hanTra: nut.dataset.hanTra || '',
                    kenhSms: nut.dataset.kenhSms === '1',
                    kenhEmail: nut.dataset.kenhEmail === '1'
                };

                if (typeof window.moModalXacNhanNhacQuaHan === 'function') {
                    window.moModalXacNhanNhacQuaHan(tuyChon, function() {
                        thucHienNhacChiTiet(nut);
                    });
                } else {
                    thucHienNhacChiTiet(nut);
                }
            });
        }
    })();
</script>

<?php
require dirname(__DIR__) . '/layout/chan-trang.php';
