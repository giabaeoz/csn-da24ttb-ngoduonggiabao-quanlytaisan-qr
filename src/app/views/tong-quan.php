<?php

/**
 * Giao diện Bảng điều khiển Tổng quan (Dashboard) - Khớp 100% Mockup thiết kế
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var array{tong_tai_san: int, co_the_muon: int, dang_muon: int, khac: int, qua_han: int} $soLieu
 * @var list<array<string, mixed>> $canTheoDoi
 * @var array<string, mixed> $nguoiDung
 * @var bool $coQuyenThaoTacNhanh
 */

$tieuDeTrang = 'Tổng quan';
require __DIR__ . '/layout/dau-trang.php';

$tenCanBo = (string)($nguoiDung['ho_ten'] ?? 'Nhân viên phòng trực');
$nowVn = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
$gioHienTai = (int)$nowVn->format('G');
if ($gioHienTai >= 5 && $gioHienTai < 11) {
    $loiChaoBuoi = 'Chào buổi sáng';
} elseif ($gioHienTai >= 11 && $gioHienTai < 14) {
    $loiChaoBuoi = 'Chào buổi trưa';
} elseif ($gioHienTai >= 14 && $gioHienTai < 18) {
    $loiChaoBuoi = 'Chào buổi chiều';
} else {
    $loiChaoBuoi = 'Chào buổi tối';
}
$tenThuVn = [
    1 => 'Thứ Hai',
    2 => 'Thứ Ba',
    3 => 'Thứ Tư',
    4 => 'Thứ Năm',
    5 => 'Thứ Sáu',
    6 => 'Thứ Bảy',
    7 => 'Chủ Nhật',
][(int)$nowVn->format('N')] ?? '';
$ngayHienTaiStr = $tenThuVn . ', ngày ' . $nowVn->format('d/m/Y');
?>

<div class="thanh-cong-cu-trang align-items-center mb-3">
    <div>
        <h1 class="tieu-de-trang">Tổng quan</h1>
    </div>

    <div class="d-flex align-items-center flex-wrap gap-3 mt-2 mt-md-0">
        <div class="text-md-end">
            <div class="fs-5 fw-bold text-dark lh-sm">
                <?= e($loiChaoBuoi) ?>, <?= e($tenCanBo) ?>!
            </div>
            <div class="text-muted small mt-1"><?= e($ngayHienTaiStr) ?></div>
        </div>
    </div>
</div>

<?php if ($coQuyenThaoTacNhanh): ?>
    <div class="card py-2 px-3 mb-3">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <span class="fw-bold text-dark small me-1">Thao tác nhanh</span>
            <div class="d-flex align-items-center gap-2 gap-xl-3 flex-grow-1 flex-wrap">
                <a href="<?= url('muon-tra/muon.php') ?>" class="btn-nhanh btn-nhanh-xanh">
                    <?= icon('file-plus', 'bieu-tuong-sm') ?>
                    <span>Lập phiếu mượn</span>
                </a>
                <a href="<?= url('muon-tra/tra.php') ?>" class="btn-nhanh btn-nhanh-la">
                    <?= icon('repeat', 'bieu-tuong-sm') ?>
                    <span>Nhận trả tài sản</span>
                </a>
                <a href="<?= url('su-co/bao-cao.php') ?>" class="btn-nhanh btn-nhanh-cam">
                    <?= icon('alert-triangle', 'bieu-tuong-sm') ?>
                    <span>Báo cáo sự cố</span>
                </a>
                <a href="<?= url('tai-san/index.php') ?>" class="btn-nhanh btn-nhanh-tim">
                    <?= icon('package', 'bieu-tuong-sm') ?>
                    <span>Xem tài sản</span>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
$duongDanVideoBn = dirname(__DIR__, 2) . '/assets/images/banner-he-thong-loop.mp4';
$duongDanPosterBn = dirname(__DIR__, 2) . '/assets/images/banner-he-thong.png';
?>
<div class="banner-tong-quan mb-3">
    <video class="d-block"
        autoplay
        muted
        loop
        playsinline
        preload="auto"
        poster="<?= url('assets/images/banner-he-thong.png?v=' . @filemtime($duongDanPosterBn)) ?>"
        aria-label="Banner hệ thống quản lý tài sản bằng mã QR">
        <source src="<?= url('assets/images/banner-he-thong-loop.mp4?v=' . @filemtime($duongDanVideoBn)) ?>" type="video/mp4">
        <img src="<?= url('assets/images/banner-he-thong.png?v=' . @filemtime($duongDanPosterBn)) ?>" alt="Hệ thống quản lý tài sản bằng mã QR" class="img-fluid d-block">
    </video>
</div>

<?php
$laAdmin = in_array(($nguoiDung['vai_tro'] ?? ''), ['QUAN_TRI', 'QUAN_LY'], true);
$laQuanLy = (($nguoiDung['vai_tro'] ?? '') === 'QUAN_LY');
$laNhanVien = (($nguoiDung['vai_tro'] ?? '') === 'NHAN_VIEN');
?>
<div class="row g-3 mb-5">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="the-kpi-pha-mau the-kpi-xanh">
            <div class="bieu-tuong-chinh">
                <?= icon('package') ?>
            </div>
            <div>
                <div class="so-lieu"><?= sprintf('%02d', $soLieu['tong_tai_san']) ?></div>
                <div class="nhan-so-lieu">Tổng tài sản</div>
            </div>
            <div class="bieu-tuong-mo-bg" aria-hidden="true">
                <?= icon('package') ?>
            </div>
        </div>
    </div>

    <?php if ($laAdmin): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-xanh">
                <div class="bieu-tuong-chinh">
                    <?= icon('user-cog') ?>
                </div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', $laQuanLy ? ($soLieu['tong_nhan_vien'] ?? 0) : ($soLieu['tong_tai_khoan'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu"><?= $laQuanLy ? 'Tổng nhân viên' : 'Tổng tài khoản' ?></div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true">
                    <?= icon('user-cog') ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-cam">
                <div class="bieu-tuong-chinh">
                    <?= icon('home') ?>
                </div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', $soLieu['tong_phong_truc_hoat_dong'] ?? 0) ?></div>
                    <div class="nhan-so-lieu">Phòng trực đang hoạt động</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true">
                    <?= icon('home') ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-tim">
                <div class="bieu-tuong-chinh">
                    <?= icon('users') ?>
                </div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', $soLieu['tong_nguoi_muon'] ?? 0) ?></div>
                    <div class="nhan-so-lieu">Tổng người mượn</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true">
                    <?= icon('users') ?>
                </div>
            </div>
        </div>
    <?php elseif ($laNhanVien): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-la">
                <div class="bieu-tuong-chinh">
                    <?= icon('users') ?>
                </div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', $soLieu['nguoi_dang_muon'] ?? 0) ?></div>
                    <div class="nhan-so-lieu">Tổng người đang mượn</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true">
                    <?= icon('users') ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-cam">
                <div class="bieu-tuong-chinh">
                    <?= icon('wrench') ?>
                </div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', $soLieu['tai_san_su_co'] ?? 0) ?></div>
                    <div class="nhan-so-lieu">Tài sản có sự cố</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true">
                    <?= icon('wrench') ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-do">
                <div class="bieu-tuong-chinh">
                    <?= icon('alert-triangle') ?>
                </div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', $soLieu['qua_han']) ?></div>
                    <div class="nhan-so-lieu">Lượt mượn quá hạn</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true">
                    <?= icon('alert-triangle') ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-la">
                <div class="bieu-tuong-chinh">
                    <?= icon('check-circle-2') ?>
                </div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', $soLieu['co_the_muon']) ?></div>
                    <div class="nhan-so-lieu">Tài sản có thể mượn</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true">
                    <?= icon('check-circle-2') ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-cam">
                <div class="bieu-tuong-chinh">
                    <?= icon('clock') ?>
                </div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', $soLieu['dang_muon']) ?></div>
                    <div class="nhan-so-lieu">Tài sản đang mượn</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true">
                    <?= icon('clock') ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-do">
                <div class="bieu-tuong-chinh">
                    <?= icon('alert-triangle') ?>
                </div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', $soLieu['qua_han']) ?></div>
                    <div class="nhan-so-lieu">Lượt mượn quá hạn</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true">
                    <?= icon('alert-triangle') ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="card mb-2">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <?= icon('list', 'bieu-tuong text-primary') ?>
            <h2 class="tieu-de-khoi mb-0">Lượt mượn cần theo dõi</h2>
        </div>
        <a href="<?= url('thong-ke/index.php?tab=muon-tra') ?>" class="btn-vien-thuoc">
            <span>Xem tất cả →</span>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã phiếu</th>
                    <?php if ($laAdmin): ?>
                        <th>Phòng trực</th>
                    <?php endif; ?>
                    <th>Người mượn</th>
                    <th>Tài sản</th>
                    <th>Hạn trả</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($canTheoDoi)): ?>
                    <tr>
                        <td colspan="<?= $laAdmin ? 7 : 6 ?>" class="text-center py-4 text-phu">Không có lượt mượn nào cần theo dõi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($canTheoDoi as $p): ?>
                        <tr>
                            <td class="fw-semibold text-primary font-monospace text-nowrap">
                                <?= e($p['ma_phieu_muon']) ?>
                            </td>
                            <?php if ($laAdmin): ?>
                                <td class="text-nowrap">
                                    <span class="huy-hieu-tt huy-hieu-tt-xam"><?= e($p['ma_phong_truc'] ?? '-') ?></span>
                                </td>
                            <?php endif; ?>
                            <td class="fw-medium text-dark text-nowrap"><?= e($p['ho_ten_nguoi_muon']) ?></td>
                            <td><?= e($p['tai_san_hien_thi']) ?></td>
                            <td class="text-nowrap <?= $p['trang_thai_theo_doi'] === 'QUA_HAN' ? 'text-danger fw-semibold' : '' ?>">
                                <?= e($p['han_tra_dinh_dang']) ?>
                            </td>
                            <td class="text-nowrap">
                                <span class="huy-hieu-tt <?= e($p['lop_huy_hieu']) ?>">
                                    <?= e($p['nhan_trang_thai']) ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($coQuyenThaoTacNhanh && ($p['trang_thai_theo_doi'] === 'QUA_HAN' || $p['trang_thai_theo_doi'] === 'DEN_HAN_HOM_NAY')): ?>
                                    <a href="<?= url('muon-tra/tra.php?tu_khoa=' . urlencode($p['ma_thiet_bi_dau'] ?: $p['ma_phieu_muon'])) ?>" class="btn-vien-thuoc">
                                        <span>Nhận trả</span>
                                    </a>
                                <?php else: ?>
                                    <a href="<?= url('muon-tra/chi-tiet.php?id=' . (int)$p['id']) ?>" class="btn-vien-thuoc">
                                        <span>Chi tiết</span>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/layout/chan-trang.php'; ?>