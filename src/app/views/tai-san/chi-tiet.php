<?php

/**
 * Giao diện Chi tiết Thiết bị, Xem Mã QR và Truy vết Lịch sử - Chuẩn Design System
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, mixed> $taiSan
 * @var list<array<string, mixed>> $lichSuMuon
 */

$tieuDeTrang = 'Chi tiết thiết bị: ' . ($taiSan['ma_tai_san'] ?? '');
require dirname(__DIR__) . '/layout/dau-trang.php';
?>

<div class="thanh-cong-cu-trang">
    <div>
        <h1 class="tieu-de-trang mb-0">Chi tiết thiết bị: <?= e($taiSan['ma_tai_san']) ?></h1>

    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="<?= url('tai-san/in-qr.php?id=' . (int)$taiSan['id']) ?>" class="btn btn-phu" target="_blank">
            <?= icon('printer', 'bieu-tuong-sm') ?>
            <span>In tem QR</span>
        </a>
        <?php if (co_quyen('quan_ly_tai_san')): ?>
            <a href="<?= url('tai-san/sua.php?id=' . (int)$taiSan['id']) ?>" class="btn btn-phu">
                <?= icon('pencil', 'bieu-tuong-sm') ?>
                <span>Sửa thông tin</span>
            </a>
        <?php endif; ?>
        <a href="<?= url('tai-san/index.php') ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại</span>
        </a>
    </div>
</div>

<?php $urlAnh = !empty($taiSan['hinh_anh']) ? tai_san_lay_url_anh($taiSan['hinh_anh']) : null; ?>

<div class="row g-4 mb-4 align-items-stretch">
    <!-- Cột Trái: Thẻ Nhận diện & Tem QR -->
    <div class="col-12 col-lg-4">
        <div class="the-noi-dung p-0 overflow-hidden h-100 mb-0 d-flex flex-column justify-content-between">
            <div>
                <!-- 1. Ảnh nhận diện thiết bị -->
                <div class="position-relative border-bottom p-3 d-flex align-items-center justify-content-center" style="min-height: 210px; max-height: 230px; background-color: var(--nen-tieu-de-bang);">
                    <?php if ($urlAnh): ?>
                        <a href="<?= e($urlAnh) ?>" target="_blank" title="Bấm để xem ảnh phóng to" class="d-flex align-items-center justify-content-center w-100 h-100">
                            <img src="<?= e($urlAnh) ?>" alt="<?= e($taiSan['ten_tai_san']) ?>" class="img-fluid rounded shadow-sm bg-white p-1" style="max-height: 190px; max-width: 100%; object-fit: contain;">
                        </a>
                        <a href="<?= e($urlAnh) ?>" target="_blank" class="position-absolute bottom-0 end-0 m-2 badge bg-dark bg-opacity-75 text-white text-decoration-none small d-flex align-items-center gap-1">
                            <?= icon('maximize-2', 'bieu-tuong-sm') ?>
                            <span>Phóng to</span>
                        </a>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <div class="text-secondary mb-2"><?= icon('camera', 'bieu-tuong-lg') ?></div>
                            <div class="small fw-medium text-secondary">Chưa có ảnh nhận diện</div>
                            <?php if (co_quyen('quan_ly_tai_san')): ?>
                                <a href="<?= url('tai-san/sua.php?id=' . (int)$taiSan['id']) ?>" class="btn btn-sm btn-link p-0 mt-1 small text-decoration-none">
                                    + Tải ảnh lên
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 2. Khối Mã QR & Tem dán tài sản -->
                <div class="p-4 text-center">
                    <div class="text-secondary small fw-semibold text-uppercase chu-nho-11 d-inline-flex align-items-center gap-1 mb-2">
                        <?= icon('qr-code', 'bieu-tuong-sm text-primary') ?>
                        <span>Tem QR quản lý tài sản</span>
                    </div>
                    <div class="d-flex justify-content-center mb-2">
                        <div class="p-2 rounded-3 border" style="background-color: var(--nen-tieu-de-bang);">
                            <div id="qrcode" data-qr="<?= e($taiSan['ma_tai_san']) ?>" data-qr-size="130" class="p-2 bg-white border rounded d-inline-block shadow-sm"></div>
                        </div>
                    </div>
                    <div class="font-monospace fs-5 fw-bold text-primary mb-1">
                        <?= e($taiSan['ma_tai_san']) ?>
                    </div>
                    <div class="small text-secondary mb-0">
                        Phòng trực: <strong class="text-dark"><?= e($taiSan['ten_phong_truc']) ?></strong>
                        <?php if (!empty($taiSan['ma_phong_phu_hop'])): ?>
                            <br><span class="text-primary fw-semibold">Xếp kệ tủ: Phòng <?= e($taiSan['ma_phong_phu_hop']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Nút in tem QR -->
            <div class="p-3 border-top bg-white">
                <a href="<?= url('tai-san/in-qr.php?id=' . (int)$taiSan['id']) ?>" class="btn btn-phu w-100" target="_blank">
                    <?= icon('printer', 'bieu-tuong-sm') ?>
                    <span>In tem QR thiết bị</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Cột Phải: Bảng thông tin chi tiết thiết bị -->
    <div class="col-12 col-lg-8">
        <div class="the-noi-dung h-100 mb-0 d-flex flex-column">
            <div class="the-noi-dung-dau d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="hop-icon-dau">
                        <?= icon('package', 'bieu-tuong-sm') ?>
                    </div>
                    <div>
                        <h2 class="tieu-de-khoi mb-0 text-dark fw-bold">
                            <?= e($taiSan['ten_tai_san']) ?>
                        </h2>
                        <div class="mo-ta-phu font-monospace"><?= e($taiSan['ma_tai_san']) ?></div>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?php if ($taiSan['trang_thai'] === 'SAN_SANG'): ?>
                        <span class="huy-hieu-tt huy-hieu-tt-thanh-cong"><?= icon('check-circle-2', 'bieu-tuong-sm') ?> <span>Sẵn sàng</span></span>
                    <?php elseif ($taiSan['trang_thai'] === 'DANG_MUON'): ?>
                        <span class="huy-hieu-tt huy-hieu-tt-chinh"><?= icon('clock', 'bieu-tuong-sm') ?> <span>Đang mượn</span></span>
                    <?php elseif ($taiSan['trang_thai'] === 'BAO_TRI'): ?>
                        <span class="huy-hieu-tt huy-hieu-tt-canh-bao"><?= icon('wrench', 'bieu-tuong-sm') ?> <span>Bảo trì</span></span>
                    <?php else: ?>
                        <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem"><?= icon('alert-circle', 'bieu-tuong-sm') ?> <span>Ngừng sử dụng</span></span>
                    <?php endif; ?>

                    <?php if ($taiSan['tinh_trang'] === 'TOT'): ?>
                        <span class="huy-hieu huy-hieu-thanh-cong">Tình trạng: Tốt</span>
                    <?php else: ?>
                        <span class="huy-hieu huy-hieu-nguy-hiem">Tình trạng: Hư hỏng</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="the-noi-dung-than p-4 flex-grow-1 d-flex flex-column justify-content-between">
                <div>
                    <!-- Khung Vị trí & Phạm vi nổi bật -->
                    <div class="p-3 rounded-3 mb-3 border" style="background-color: var(--nen-tieu-de-bang);">
                        <div class="row g-3 align-items-center">
                            <div class="col-12 col-md-6 border-end-md pe-md-3">
                                <div class="text-secondary chu-nho-11 fw-semibold text-uppercase mb-1">Vị trí hiện tại</div>
                                <div class="fw-semibold text-dark d-inline-flex align-items-center gap-1.5">
                                    <?php $vtChiTiet = tai_san_thong_tin_vi_tri($taiSan); ?>
                                    <?php if ($vtChiTiet['la_dang_muon']): ?>
                                        <?= icon('map-pin', 'bieu-tuong-sm text-warning') ?>
                                        <span class="text-warning-emphasis">Đang mượn tại <strong><?= e($vtChiTiet['ten_hien_thi']) ?></strong></span>
                                    <?php elseif ($vtChiTiet['la_co_dinh']): ?>
                                        <?= icon('building', 'bieu-tuong-sm text-primary') ?>
                                        <span>Cố định tại <strong><?= e($vtChiTiet['ten_hien_thi']) ?></strong></span>
                                    <?php else: ?>
                                        <?= icon('home', 'bieu-tuong-sm text-primary') ?>
                                        <span>Đang lưu tại <strong><?= e($vtChiTiet['ten_hien_thi']) ?></strong></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-12 col-md-6 ps-md-3">
                                <div class="text-secondary chu-nho-11 fw-semibold text-uppercase mb-1">Phạm vi tương thích</div>
                                <div class="fw-semibold text-dark d-inline-flex align-items-center gap-1.5">
                                    <?= icon('layers', 'bieu-tuong-sm text-primary') ?>
                                    <span><?= e(TEN_PHAM_VI_TUONG_THICH[$taiSan['pham_vi_tuong_thich']] ?? $taiSan['pham_vi_tuong_thich']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Lưới ô thông số kỹ thuật có icon SVG -->
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <div class="p-3 rounded border bg-white h-100">
                                <div class="text-muted small d-flex align-items-center gap-1">
                                    <?= icon('layers', 'bieu-tuong-sm text-primary') ?>
                                    <span>Nhóm / Chủng loại</span>
                                </div>
                                <div class="fw-semibold text-dark mt-1">
                                    <?= e($taiSan['ten_loai']) ?> <span class="text-muted fw-normal font-monospace small">(<?= e($taiSan['ma_loai']) ?>)</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <div class="p-3 rounded border bg-white h-100">
                                <div class="text-muted small d-flex align-items-center gap-1">
                                    <?= icon('home', 'bieu-tuong-sm text-primary') ?>
                                    <span>Phòng trực quản lý</span>
                                </div>
                                <div class="fw-semibold text-dark mt-1">
                                    <?= e($taiSan['ten_phong_truc']) ?> <span class="text-muted fw-normal font-monospace small">(<?= e($taiSan['ma_phong_truc']) ?>)</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <div class="p-3 rounded border bg-white h-100">
                                <div class="text-muted small d-flex align-items-center gap-1">
                                    <?= icon('building', 'bieu-tuong-sm text-primary') ?>
                                    <span>Hãng sản xuất</span>
                                </div>
                                <div class="fw-semibold text-dark mt-1"><?= e($taiSan['hang_san_xuat'] ?: 'Chưa cập nhật') ?></div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <div class="p-3 rounded border bg-white h-100">
                                <div class="text-muted small d-flex align-items-center gap-1">
                                    <?= icon('wrench', 'bieu-tuong-sm text-primary') ?>
                                    <span>Model kỹ thuật</span>
                                </div>
                                <div class="fw-semibold font-monospace text-primary mt-1"><?= e($taiSan['model'] ?: 'Chưa cập nhật') ?></div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <div class="p-3 rounded border bg-white h-100">
                                <div class="text-muted small d-flex align-items-center gap-1">
                                    <?= icon('calendar', 'bieu-tuong-sm text-primary') ?>
                                    <span>Ngày đưa vào sử dụng</span>
                                </div>
                                <div class="fw-semibold text-dark mt-1"><?= dinh_dang_ngay($taiSan['ngay_dua_vao_su_dung']) ?></div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <div class="p-3 rounded border bg-white h-100">
                                <div class="text-muted small d-flex align-items-center gap-1">
                                    <?= icon('map-pin', 'bieu-tuong-sm text-primary') ?>
                                    <span>Nhãn kệ tủ xếp đặt</span>
                                </div>
                                <div class="fw-semibold text-dark mt-1">
                                    <?php if (!empty($taiSan['ma_phong_phu_hop'])): ?>
                                        <span class="font-monospace text-primary">Phòng <?= e($taiSan['ma_phong_phu_hop']) ?></span>
                                    <?php else: ?>
                                        <span class="text-secondary fw-normal">Linh hoạt theo phân loại</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="p-3 rounded border bg-white">
                                <div class="text-muted small d-flex align-items-center gap-1">
                                    <?= icon('info', 'bieu-tuong-sm text-primary') ?>
                                    <span>Mô tả đặc điểm / phụ kiện đi kèm</span>
                                </div>
                                <div class="text-dark mt-1"><?= nl2br(e($taiSan['mo_ta'] ?: 'Không có ghi chú thêm.')) ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (co_quyen('quan_ly_tai_san')): ?>
                    <div class="border-top pt-3 mt-3 d-flex justify-content-end gap-2">
                        <a href="<?= url('tai-san/sua.php?id=' . (int)$taiSan['id']) ?>" class="btn btn-chinh">
                            <?= icon('pencil', 'bieu-tuong-sm') ?>
                            <span>Chỉnh sửa thông tin thiết bị</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="the-noi-dung mb-4">
    <div class="the-noi-dung-dau d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <div class="hop-icon-dau">
                <?= icon('clock', 'bieu-tuong-sm') ?>
            </div>
            <h3 class="tieu-de-khoi mb-0">Lịch sử mượn trả gần nhất</h3>
        </div>
        <span class="mo-ta-phu"><?= count($lichSuMuon) ?> lượt</span>
    </div>
    <div class="the-noi-dung-than p-0">
        <div class="table-responsive">
            <table class="bang-du-lieu mb-0">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Người mượn</th>
                        <th>Phòng học</th>
                        <th>Thời gian mượn</th>
                        <th>Hạn trả</th>
                        <th>Thời gian trả</th>
                        <th class="text-center">Tình trạng trả</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lichSuMuon)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Chưa có lượt mượn nào được ghi nhận cho thiết bị này.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lichSuMuon as $muon): ?>
                            <tr>
                                <td class="font-monospace fw-semibold text-primary text-nowrap">
                                    <?= e($muon['ma_phieu']) ?>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark"><?= e($muon['ten_nguoi_muon']) ?></div>
                                    <div class="text-muted small font-monospace"><?= e($muon['ma_so_truong']) ?></div>
                                </td>
                                <td class="font-monospace fw-medium text-dark text-nowrap">
                                    <?= e($muon['ma_phong_hoc']) ?>
                                </td>
                                <td class="text-nowrap"><?= dinh_dang_ngay_gio($muon['thoi_gian_muon']) ?></td>
                                <td class="text-nowrap"><?= dinh_dang_ngay_gio($muon['han_tra']) ?></td>
                                <td class="text-nowrap">
                                    <?php if ($muon['thoi_gian_tra'] !== null): ?>
                                        <span class="text-success fw-semibold"><?= dinh_dang_ngay_gio($muon['thoi_gian_tra']) ?></span>
                                    <?php else: ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Đang mượn</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <?php if ($muon['tinh_trang_khi_tra'] === 'HU_HONG'): ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Hư hỏng</span>
                                    <?php elseif ($muon['tinh_trang_khi_tra'] === 'TOT'): ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">Tốt</span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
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

<script src="<?= url('assets/vendor/qrcode/qrcode.js') ?>"></script>
<script src="<?= url('assets/vendor/qrcode/qrcode_UTF8.js') ?>"></script>
<script src="<?= url('assets/js/qr-tao.js') ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const maQr = <?= json_encode($taiSan['ma_tai_san']) ?>;
        taoMaQr('qrcode', maQr, {
            size: 130,
            level: 'M'
        });
    });
</script>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>