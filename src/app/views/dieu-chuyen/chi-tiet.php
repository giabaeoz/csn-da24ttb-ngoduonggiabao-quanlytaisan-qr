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
    <div class="d-flex align-items-center gap-2">
        <a href="<?= e(url_quay_lai('dieu-chuyen/index.php')) ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại</span>
        </a>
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
        <div class="small text-muted">Mã phiếu: <strong><?= e($phieu['ma_dieu_chuyen']) ?></strong></div>
    </div>
</div>

<div class="ct-thiet-bi-the mb-4">
    <!-- Đầu phiếu: Icon + Mã phiếu + Trạng thái & Nút tác vụ -->
    <div class="ct-dau-phieu">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="ct-hop-icon-lon">
                <?= icon('arrow-left-right', 'bieu-tuong') ?>
            </div>
            <div class="min-w-0">
                <div class="text-primary fw-semibold text-uppercase mb-1" style="font-size: 11.5px; letter-spacing: 0.03em;">
                    Phiếu điều chuyển
                </div>
                <h2 class="h4 fw-bold text-dark mb-0 text-truncate"><?= e($phieu['ma_dieu_chuyen']) ?></h2>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 no-print">
            <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">
                <?= icon('check-circle-2', 'bieu-tuong-sm') ?>
                <span>Đã hoàn tất</span>
            </span>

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

    <!-- Khối thông tin 2 cột: Trái (Lộ trình + Thông số) | Phải (Mã QR phiếu) -->
    <div class="ct-luoi-chinh ct-luoi-chinh-can-bang">
        <div class="ct-cot-trai">
            <!-- Lộ trình phòng nguồn -> phòng đích -->
            <div class="ct-lo-trinh">
                <div class="ct-lo-trinh-nguon">
                    <div class="ct-lo-trinh-nhan">
                        <?= icon('home', 'bieu-tuong-sm') ?>
                        <span>Phòng nguồn (đi)</span>
                    </div>
                    <div class="ct-lo-trinh-ma"><?= e($phieu['ma_phong_di']) ?></div>
                    <div class="ct-lo-trinh-ten"><?= e($phieu['ten_phong_di']) ?></div>
                </div>

                <div class="ct-lo-trinh-mui-ten" aria-hidden="true">
                    <span class="ct-lo-trinh-vong">
                        <?= icon('arrow-right', 'bieu-tuong-sm') ?>
                    </span>
                </div>

                <div class="ct-lo-trinh-dich">
                    <div class="ct-lo-trinh-nhan">
                        <?= icon('map-pin', 'bieu-tuong-sm') ?>
                        <span>Phòng đích (đến)</span>
                    </div>
                    <div class="ct-lo-trinh-ma"><?= e($phieu['ma_phong_den']) ?></div>
                    <div class="ct-lo-trinh-ten"><?= e($phieu['ten_phong_den']) ?></div>
                </div>
            </div>

            <!-- Lưới thông tin chi tiết -->
            <div class="ct-luoi-thong-so">
                <div class="ct-o-thong-tin">
                    <div class="ct-o-thong-tin-nhan">
                        <?= icon('clock', 'bieu-tuong-sm text-primary') ?>
                        <span>Thời gian điều chuyển</span>
                    </div>
                    <div class="ct-o-thong-tin-gia-tri">
                        <?= e(f_ngay_gio($phieu['thoi_gian_dieu_chuyen'])) ?>
                    </div>
                </div>

                <div class="ct-o-thong-tin">
                    <div class="ct-o-thong-tin-nhan">
                        <?= icon('user-check', 'bieu-tuong-sm text-primary') ?>
                        <span>Cán bộ lập phiếu</span>
                    </div>
                    <div class="ct-o-thong-tin-gia-tri">
                        <?= e($phieu['ho_ten_nguoi_lap']) ?>
                        <span class="text-muted fw-normal small">(<?= e($phieu['ma_nhan_vien_lap']) ?>)</span>
                    </div>
                </div>

                <div class="ct-o-thong-tin ct-o-rong">
                    <div class="ct-o-thong-tin-nhan">
                        <?= icon('info', 'bieu-tuong-sm text-primary') ?>
                        <span>Lý do điều chuyển</span>
                    </div>
                    <div class="ct-o-thong-tin-gia-tri fw-medium">
                        <?= e($phieu['ly_do']) ?>
                    </div>
                    <?php if (!empty($phieu['ghi_chu'])): ?>
                        <div class="mo-ta-phu mt-2 pt-2 border-top">
                            <strong>Ghi chú:</strong> <?= e($phieu['ghi_chu']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Cột phải: Mã QR phiếu -->
        <div class="no-print min-w-0">
            <div class="ct-khung-qr ct-khung-qr-cao">
                <div class="text-muted small fw-medium mb-3">Mã QR phiếu</div>
                <div class="ct-qr-hop-trang mb-3">
                    <div id="transfer_qr" data-qr="<?= e($phieu['ma_dieu_chuyen']) ?>" data-qr-size="140" class="d-inline-block"></div>
                </div>
                <div class="fw-bold text-primary mb-1" style="font-size: 14.5px;">
                    <?= e($phieu['ma_dieu_chuyen']) ?>
                </div>
                <div class="text-muted" style="font-size: 12px;">
                    Quét để tra cứu phiếu điều chuyển
                </div>
            </div>
        </div>
    </div>

    <!-- Danh sách thiết bị chuyển giao -->
    <div class="mt-4 pt-2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <?= icon('package', 'bieu-tuong text-primary') ?>
                <h3 class="h6 fw-bold text-dark mb-0">Thiết bị chuyển giao (<?= $tongThietBi ?>)</h3>
            </div>
            <span class="huy-hieu huy-hieu-thanh-cong">
                <?= icon('map-pin', 'bieu-tuong-sm') ?>
                <span>Đã chuyển sang <?= e($phieu['ma_phong_den']) ?></span>
            </span>
        </div>

        <div class="ct-bang-khung">
            <div class="table-responsive">
                <table class="ct-bang-gan-day mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">STT</th>
                            <th style="width: 130px;">Mã TS</th>
                            <th>Tên thiết bị</th>
                            <th style="width: 210px;">Hãng / Model</th>
                            <th class="text-center" style="width: 120px;">Tình trạng</th>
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
                                <?php
                                $tinhTrangItem = (string)($item['tinh_trang'] ?? 'TOT');
                                $tenTinhTrang = 'Tốt';
                                $lopTinhTrang = 'huy-hieu-thanh-cong';
                                if ($tinhTrangItem === 'MAT') {
                                    $tenTinhTrang = 'Mất';
                                    $lopTinhTrang = 'huy-hieu-nguy-hiem';
                                } elseif ($tinhTrangItem !== 'TOT') {
                                    $tenTinhTrang = 'Hư hỏng';
                                    $lopTinhTrang = 'huy-hieu-nguy-hiem';
                                }
                                ?>
                                <tr>
                                    <td class="text-muted text-nowrap"><?= $stt++ ?></td>
                                    <td class="text-nowrap">
                                        <a href="<?= url('tai-san/chi-tiet.php?id=' . (int)$item['tai_san_id'] . '&quay_lai=' . urlencode(url('dieu-chuyen/chi-tiet.php?id=' . (int)$phieu['id']))) ?>"
                                            class="fw-bold text-primary text-decoration-none">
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
                                    <td class="text-secondary text-nowrap">
                                        <?= e((string)($item['hang_san_xuat'] ?? '') . (!empty($item['model']) ? ' · ' . $item['model'] : '')) ?: '-' ?>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="huy-hieu <?= $lopTinhTrang ?>"><?= e($tenTinhTrang) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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
    (function() {
        function veQrDieuChuyen() {
            const el = document.getElementById('transfer_qr');
            if (el && typeof taoMaQr === 'function' && !el.hasChildNodes()) {
                taoMaQr(el, el.getAttribute('data-qr') || '', {
                    size: 140,
                    margin: 1
                });
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', veQrDieuChuyen);
        } else {
            veQrDieuChuyen();
        }
    })();
</script>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>
