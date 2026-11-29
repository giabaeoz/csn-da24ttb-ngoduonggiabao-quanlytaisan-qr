<?php

/**
 * Giao diện Hồ sơ chi tiết Người mượn & Toàn bộ Lịch sử Mượn trả - Chuẩn Design System hài hòa
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, mixed> $nguoiMuon
 * @var list<array<string, mixed>> $lichSuMuon
 */

$tieuDeTrang = 'Hồ sơ người mượn: ' . ($nguoiMuon['ho_ten'] ?? '');
require dirname(__DIR__) . '/layout/dau-trang.php';

$soDangMuon = (int)($nguoiMuon['so_thiet_bi_dang_muon'] ?? 0);
$chuVietTat = function_exists('chu_cai_dau_ho_ten') ? chu_cai_dau_ho_ten((string)($nguoiMuon['ho_ten'] ?? 'NM')) : 'NM';
$laGiangVien = ($nguoiMuon['loai_nguoi_muon'] ?? '') === 'GIANG_VIEN';
?>

<div class="thanh-cong-cu-trang mb-3">
    <div>
        <nav aria-label="breadcrumb" class="d-none d-md-block mb-1">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?= url('nguoi-muon/index.php') ?>" class="text-decoration-none text-muted">Người mượn</a></li>
                <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Hồ sơ chi tiết</li>
            </ol>
        </nav>
        <h1 class="tieu-de-trang mb-0">Hồ sơ người mượn: <?= e($nguoiMuon['ho_ten']) ?></h1>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="<?= e(url_quay_lai('nguoi-muon/index.php')) ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại</span>
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 mb-4 bg-white overflow-hidden">
    <div class="card-body p-4">
        <!-- Hàng đầu: Thông tin định danh & Trạng thái -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 pb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar-nguoi-muon rounded-3 text-white d-flex align-items-center justify-content-center shadow-sm"
                    style="width: 56px; height: 56px; background-color: var(--mau-chinh); flex-shrink: 0;">
                    <?= icon('user', 'bieu-tuong-lg') ?>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h2 class="h4 fw-bold text-dark mb-0"><?= e($nguoiMuon['ho_ten']) ?></h2>
                        <?php if ($laGiangVien): ?>
                            <span class="huy-hieu huy-hieu-chinh">
                                <?= icon('user-check', 'bieu-tuong-sm') ?>
                                <span>Giảng viên</span>
                            </span>
                        <?php else: ?>
                            <span class="huy-hieu huy-hieu-chinh">
                                <?= icon('user', 'bieu-tuong-sm') ?>
                                <span>Sinh viên</span>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex align-items-center gap-2 text-muted small flex-wrap">
                        <span>Mã số: <strong class="text-dark font-monospace"><?= e($nguoiMuon['ma_so_truong']) ?></strong></span>
                        <span class="text-secondary-subtle">-</span>
                        <span>Mã hệ thống: <span class="font-monospace"><?= e($nguoiMuon['ma_nguoi_muon']) ?></span></span>
                    </div>
                </div>
            </div>

            <!-- Cụm trạng thái mượn và nút thao tác -->
            <div class="d-flex flex-wrap align-items-center gap-2 ms-md-auto">
                <?php if ($soDangMuon > 0): ?>
                    <span class="huy-hieu-tt huy-hieu-tt-canh-bao px-3 py-2 fw-semibold">
                        <?= icon('clock', 'bieu-tuong-sm') ?>
                        <span>Đang giữ <?= $soDangMuon ?> thiết bị</span>
                    </span>
                <?php else: ?>
                    <span class="huy-hieu-tt huy-hieu-tt-thanh-cong px-3 py-2 fw-semibold">
                        <?= icon('check-circle-2', 'bieu-tuong-sm') ?>
                        <span>Không giữ thiết bị nào</span>
                    </span>
                <?php endif; ?>

                <?php if (co_quyen('nghiep_vu_muon_tra')): ?>
                    <a href="<?= url('muon-tra/muon.php?ma_so=' . urlencode((string)$nguoiMuon['ma_so_truong'])) ?>" class="btn btn-chinh">
                        <?= icon('plus', 'bieu-tuong-sm') ?>
                        <span>Lập phiếu mượn</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Hàng 3 khối thông tin chi tiết -->
        <div class="row g-3 pt-3">
            <div class="col-12 col-sm-4">
                <div class="p-3 rounded-3 bg-light border border-light-subtle d-flex align-items-center gap-3 h-100">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                        style="width: 42px; height: 42px; background-color: var(--the-xanh); color: var(--mau-chinh); flex-shrink: 0;">
                        <?= icon('building', 'bieu-tuong-md') ?>
                    </div>
                    <div>
                        <div class="text-muted small">Lớp / Đơn vị</div>
                        <div class="fw-semibold text-dark fs-6"><?= e($nguoiMuon['lop_don_vi'] ?: '---') ?></div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-4">
                <div class="p-3 rounded-3 bg-light border border-light-subtle d-flex align-items-center gap-3 h-100">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                        style="width: 42px; height: 42px; background-color: var(--the-xanh); color: var(--mau-chinh); flex-shrink: 0;">
                        <?= icon('phone', 'bieu-tuong-md') ?>
                    </div>
                    <div>
                        <div class="text-muted small">Số điện thoại</div>
                        <div class="fw-semibold text-dark fs-6">
                            <?php if (!empty($nguoiMuon['so_dien_thoai'])): ?>
                                <a href="tel:<?= e($nguoiMuon['so_dien_thoai']) ?>" class="text-dark text-decoration-none hover-primary">
                                    <?= e($nguoiMuon['so_dien_thoai']) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">---</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-4">
                <div class="p-3 rounded-3 bg-light border border-light-subtle d-flex align-items-center gap-3 h-100">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                        style="width: 42px; height: 42px; background-color: var(--the-xanh); color: var(--mau-chinh); flex-shrink: 0;">
                        <?= icon('repeat', 'bieu-tuong-md') ?>
                    </div>
                    <div>
                        <div class="text-muted small">Lịch sử mượn trả</div>
                        <div class="fw-semibold text-dark fs-6">
                            <span class="text-primary fw-bold"><?= count($lichSuMuon) ?></span> lượt mượn thiết bị
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (co_quyen('quan_ly_nguoi_muon')): ?>
            <div class="border-top pt-3 mt-3 d-flex justify-content-end">
                <a href="<?= url('nguoi-muon/sua.php?id=' . (int)$nguoiMuon['id']) ?>" class="btn btn-phu">
                    <?= icon('pencil', 'bieu-tuong-sm') ?>
                    <span>Chỉnh sửa hồ sơ</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 mb-4 bg-white overflow-hidden">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h3 class="tieu-de-khoi mb-0 d-flex align-items-center gap-2">
            <span class="text-primary"><?= icon('clock', 'bieu-tuong-md') ?></span>
            <span>Lịch sử mượn trả tài sản</span>
        </h3>
        <span class="mo-ta-phu">
            Tổng cộng <?= count($lichSuMuon) ?> lượt mượn
        </span>
    </div>

    <div class="card-body p-0">
        <?php if (empty($lichSuMuon)): ?>
            <div class="text-center py-5">
                <?= minh_hoa_hop_trong('Người mượn này chưa từng phát sinh giao dịch mượn thiết bị nào trên hệ thống.') ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Mã phiếu</th>
                            <th>Phòng học / Phòng trực</th>
                            <th class="text-center">Thiết bị</th>
                            <th>Thời gian mượn</th>
                            <th>Trạng thái</th>
                            <th class="text-end pe-4">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lichSuMuon as $pm):
                            $soThietBiPhieu = is_array($pm['chi_tiet'] ?? null) ? count($pm['chi_tiet']) : 0;
                            $urlChiTietPhieu = url('muon-tra/chi-tiet.php?id=' . (int)$pm['id'] . '&tu_nguoi_muon=1');
                        ?>
                            <tr>
                                <td class="ps-4 text-nowrap">
                                    <a href="<?= $urlChiTietPhieu ?>" class="font-monospace fw-semibold text-primary text-decoration-none hover-primary">
                                        <?= e($pm['ma_phieu_muon'] ?? $pm['ma_phieu'] ?? '') ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark">
                                        <?= e($pm['ten_phong'] ?? '') ?>
                                        <?php if (!empty($pm['ma_phong'])): ?>
                                            <span class="text-muted small font-monospace">(<?= e($pm['ma_phong']) ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($pm['ten_phong_truc'])): ?>
                                        <div class="mo-ta-phu"><?= e($pm['ten_phong_truc']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-nowrap text-secondary small">
                                    <?= $soThietBiPhieu ?> thiết bị
                                </td>
                                <td class="text-nowrap small text-dark">
                                    <?= dinh_dang_ngay_gio($pm['thoi_gian_muon']) ?>
                                </td>
                                <td class="text-nowrap">
                                    <?php if ($pm['trang_thai'] === 'DA_TRA'): ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-thanh-cong"><?= icon('check-circle-2') ?> <span>Đã trả đủ</span></span>
                                    <?php else: ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-canh-bao"><?= icon('repeat') ?> <span>Đang mượn</span></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a href="<?= $urlChiTietPhieu ?>" class="btn-vien-thuoc btn-vien-thuoc-phu">
                                        Chi tiết
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>