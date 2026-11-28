<?php

/**
 * Giao diện: Chi tiết phiếu điều chuyển và in biên bản bàn giao - Chuẩn Design System
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, mixed> $phieu
 */

$tieuDeTrang = 'Phiếu điều chuyển: ' . ($phieu['ma_dieu_chuyen'] ?? '');
require dirname(__DIR__) . '/layout/dau-trang.php';
$dsChiTiet = $phieu['chi_tiet'] ?? [];
$tongThietBi = count($dsChiTiet);
$idsTaiSan = array_column($dsChiTiet, 'tai_san_id');
?>

<div class="thanh-cong-cu-trang no-print">
    <div>
        <h1 class="tieu-de-trang mb-0">Phiếu điều chuyển: <?= e($phieu['ma_dieu_chuyen']) ?></h1>
        
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= url('dieu-chuyen/index.php') ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại</span>
        </a>
        <?php if (!empty($idsTaiSan)): ?>
            <a href="<?= url('tai-san/in-qr.php?ids=' . implode(',', $idsTaiSan)) ?>" class="btn btn-phu" target="_blank">
                <?= icon('qr-code', 'bieu-tuong-sm') ?>
                <span>In tem QR</span>
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-phu" onclick="window.print();">
            <?= icon('printer', 'bieu-tuong-sm') ?>
            <span>In biên bản</span>
        </button>
        <?php if (co_quyen('tao_dieu_chuyen')): ?>
            <a href="<?= url('dieu-chuyen/them.php') ?>" class="btn btn-chinh">
                <?= icon('plus', 'bieu-tuong-sm') ?>
                <span>Lập phiếu mới</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="print-only mb-4">
    <div class="row align-items-center border-bottom pb-3 mb-3">
        <div class="col-7 text-center">
            <div class="fw-bold small text-uppercase">TRƯỜNG ĐẠI HỌC CÔNG NGHỆ</div>
            <div class="fw-bold fs-6 text-uppercase">PHÒNG QUẢN TRỊ THIẾT BỊ & CƠ SỞ VẬT CHẤT</div>
            <div class="small fst-italic">Số: ......./BB-ĐCTB</div>
        </div>
        <div class="col-5 text-center">
            <div class="fw-bold small text-uppercase">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
            <div class="fw-bold small">Độc lập - Tự do - Hạnh phúc</div>
            <div class="small fst-italic">Ngày <?= date('d') ?> tháng <?= date('m') ?> năm <?= date('Y') ?></div>
        </div>
    </div>
    <div class="text-center my-3">
        <h4 class="fw-bold text-uppercase mb-1">BIÊN BẢN BÀN GIAO & ĐIỀU CHUYỂN THIẾT BỊ</h4>
        <div class="small text-muted font-monospace">Mã phiếu: <strong><?= e($phieu['ma_dieu_chuyen']) ?></strong></div>
    </div>
</div>

<div class="row g-4 mb-4 align-items-stretch">
    <div class="col-12 col-lg-8">
        <div class="the-noi-dung h-100 mb-0 d-flex flex-column">
            <div class="the-noi-dung-dau d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="hop-icon-dau">
                        <?= icon('arrow-left-right', 'bieu-tuong-sm') ?>
                    </div>
                    <h3 class="tieu-de-khoi mb-0">Thông tin phiếu điều chuyển</h3>
                </div>
                <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">
                    <?= icon('check-circle-2', 'bieu-tuong-sm') ?>
                    <span>Đã hoàn tất</span>
                </span>
            </div>

            <div class="the-noi-dung-than p-4 flex-grow-1 d-flex flex-column justify-content-between">
                <div class="p-3 rounded-3 border mb-3" style="background-color: var(--nen-tieu-de-bang);">
                    <div class="row g-2 align-items-center text-center text-sm-start">
                        <div class="col-12 col-sm-5">
                            <div class="text-secondary chu-nho-11 fw-semibold text-uppercase d-inline-flex align-items-center gap-1 mb-1">
                                <?= icon('home', 'bieu-tuong-sm text-secondary') ?>
                                <span>Phòng nguồn (Đi)</span>
                            </div>
                            <div class="fs-5 fw-bold text-dark font-monospace"><?= e($phieu['ma_phong_di']) ?></div>
                            <div class="small text-muted"><?= e($phieu['ten_phong_di']) ?></div>
                        </div>
                        <div class="col-12 col-sm-2 text-center">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                                style="width: 36px; height: 36px; background-color: var(--the-xanh); color: var(--mau-chinh);">
                                <?= icon('arrow-right', 'bieu-tuong-sm') ?>
                            </span>
                        </div>
                        <div class="col-12 col-sm-5 text-sm-end">
                            <div class="text-primary chu-nho-11 fw-semibold text-uppercase d-inline-flex align-items-center gap-1 mb-1">
                                <?= icon('map-pin', 'bieu-tuong-sm text-primary') ?>
                                <span>Phòng đích (Đến)</span>
                            </div>
                            <div class="fs-5 fw-bold text-primary font-monospace"><?= e($phieu['ma_phong_den']) ?></div>
                            <div class="small text-muted"><?= e($phieu['ten_phong_den']) ?></div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <div class="p-3 rounded border bg-white h-100">
                            <div class="text-muted small d-flex align-items-center gap-1">
                                <?= icon('clock', 'bieu-tuong-sm text-primary') ?>
                                <span>Thời gian điều chuyển</span>
                            </div>
                            <div class="fw-semibold text-dark mt-1">
                                <?= e(f_ngay_gio($phieu['thoi_gian_dieu_chuyen'])) ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6">
                        <div class="p-3 rounded border bg-white h-100">
                            <div class="text-muted small d-flex align-items-center gap-1">
                                <?= icon('user-check', 'bieu-tuong-sm text-primary') ?>
                                <span>Cán bộ lập phiếu</span>
                            </div>
                            <div class="fw-semibold text-dark mt-1">
                                <?= e($phieu['ho_ten_nguoi_lap']) ?>
                                <span class="text-muted fw-normal small font-monospace">(<?= e($phieu['ma_nhan_vien_lap']) ?>)</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="p-3 rounded border bg-white">
                            <div class="text-muted small d-flex align-items-center gap-1">
                                <?= icon('info', 'bieu-tuong-sm text-primary') ?>
                                <span>Lý do điều chuyển</span>
                            </div>
                            <div class="text-dark mt-1"><?= e($phieu['ly_do']) ?></div>
                            <?php if (!empty($phieu['ghi_chu'])): ?>
                                <div class="mo-ta-phu mt-2 pt-2 border-top">
                                    <strong>Ghi chú:</strong> <?= e($phieu['ghi_chu']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4 no-print">
        <div class="the-noi-dung h-100 mb-0 d-flex flex-column text-center">
            <div class="the-noi-dung-dau d-flex align-items-center justify-content-center gap-2">
                <div class="hop-icon-dau">
                    <?= icon('qr-code', 'bieu-tuong-sm') ?>
                </div>
                <h3 class="tieu-de-khoi mb-0">Mã QR</h3>
            </div>
            <div class="the-noi-dung-than p-4 flex-grow-1 d-flex flex-column align-items-center justify-content-center">
                <div class="p-3 rounded-3 border mb-3" style="background-color: var(--nen-tieu-de-bang);">
                    <div id="transfer_qr" data-qr="<?= e($phieu['ma_dieu_chuyen']) ?>" data-qr-size="140"
                        class="p-2 bg-white border rounded shadow-sm d-inline-flex align-items-center justify-content-center"></div>
                </div>
                <div class="font-monospace fw-bold text-primary fs-5 mb-1"><?= e($phieu['ma_dieu_chuyen']) ?></div>
                <div class="mo-ta-phu">Quét để tra cứu phiếu điều chuyển</div>
            </div>
        </div>
    </div>
</div>

<div class="the-noi-dung mb-4">
    <div class="the-noi-dung-dau d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <div class="hop-icon-dau">
                <?= icon('package', 'bieu-tuong-sm') ?>
            </div>
            <h3 class="tieu-de-khoi mb-0">Thiết bị chuyển giao (<?= $tongThietBi ?>)</h3>
        </div>
        <span class="huy-hieu huy-hieu-thanh-cong">
            <?= icon('map-pin', 'bieu-tuong-sm') ?>
            <span>Đã chuyển sang <?= e($phieu['ma_phong_den']) ?></span>
        </span>
    </div>
    <div class="the-noi-dung-than p-0">
        <div class="table-responsive">
            <table class="bang-du-lieu mb-0">
                <thead>
                    <tr>
                        <th class="text-center cot-50">STT</th>
                        <th class="cot-130">Mã TS</th>
                        <th>Tên thiết bị</th>
                        <th class="cot-180">Hãng / Model</th>
                        <th class="text-center cot-120">Tình trạng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dsChiTiet)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Không có thiết bị trong phiếu.</td>
                        </tr>
                    <?php else: ?>
                        <?php $stt = 1;
                        foreach ($dsChiTiet as $item): ?>
                            <tr>
                                <td class="text-center text-muted font-monospace text-nowrap"><?= $stt++ ?></td>
                                <td class="text-nowrap">
                                    <a href="<?= url('tai-san/chi-tiet.php?id=' . (int)$item['tai_san_id']) ?>"
                                        class="font-monospace fw-bold text-primary text-decoration-none">
                                        <?= e($item['ma_tai_san']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?= tai_san_anh_nho($item['hinh_anh'] ?? null, (string)$item['ten_tai_san'], 40) ?>
                                        <div>
                                            <div class="fw-semibold text-dark"><?= e($item['ten_tai_san']) ?></div>
                                            <div class="mo-ta-phu"><?= e($item['ten_loai_tai_san']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small text-secondary text-nowrap">
                                    <?= e((string)($item['hang_san_xuat'] ?? '') . (!empty($item['model']) ? ' · ' . $item['model'] : '')) ?: '-' ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="huy-hieu huy-hieu-thanh-cong">Tốt</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="print-only mt-4 pt-3">
    <div class="row text-center">
        <div class="col-4">
            <div class="fw-bold small text-uppercase">NGƯỜI LẬP PHIẾU</div>
            <div class="small text-muted fst-italic">(Ký và ghi rõ họ tên)</div>
            <div class="khoang-ky-ten-in"></div>
            <div class="fw-bold"><?= e($phieu['ho_ten_nguoi_lap']) ?></div>
        </div>
        <div class="col-4">
            <div class="fw-bold small text-uppercase">ĐẠI DIỆN TIẾP NHẬN</div>
            <div class="small text-muted fst-italic">(Ký và ghi rõ họ tên)</div>
            <div class="khoang-ky-ten-in"></div>
            <div class="fw-bold">........................................</div>
        </div>
        <div class="col-4">
            <div class="fw-bold small text-uppercase">PHÒNG QUẢN TRỊ THIẾT BỊ</div>
            <div class="small text-muted fst-italic">(Ký, đóng dấu xác nhận)</div>
            <div class="khoang-ky-ten-in"></div>
            <div class="fw-bold">........................................</div>
        </div>
    </div>
</div>

<script src="<?= url('assets/vendor/qrcode/qrcode.js') ?>"></script>
<script src="<?= url('assets/vendor/qrcode/qrcode_UTF8.js') ?>"></script>
<script src="<?= url('assets/js/qr-tao.js') ?>"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const el = document.getElementById('transfer_qr');
        if (el && typeof taoMaQr === 'function') {
            taoMaQr(el, el.getAttribute('data-qr') || '', {
                size: 140,
                margin: 1
            });
        }
    });
</script>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>