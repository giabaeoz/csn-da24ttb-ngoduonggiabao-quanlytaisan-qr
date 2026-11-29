<?php

/**
 * Giao diện: Danh sách lịch sử điều chuyển thiết bị - Khớp Hệ thống thiết kế
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var list<array<string, mixed>> $danhSachDieuChuyen
 * @var list<array<string, mixed>> $danhSachPhongHoc
 * @var array<string, string> $boLoc
 * @var int $tongSo
 * @var int $tongTrang
 * @var int $trangHienTai
 * @var int $soMoiTrang
 */

$tieuDeTrang = 'Điều chuyển';
require dirname(__DIR__) . '/layout/dau-trang.php';

$viTriBatDau = ($trangHienTai - 1) * $soMoiTrang + (count($danhSachDieuChuyen) > 0 ? 1 : 0);
$viTriKetThuc = ($trangHienTai - 1) * $soMoiTrang + count($danhSachDieuChuyen);
?>

<div class="thanh-cong-cu-trang">
    <div>
        <h1 class="tieu-de-trang">Điều chuyển tài sản</h1>
        
    </div>
    <div>
        <?php if (co_quyen('tao_dieu_chuyen')): ?>
            <a href="<?= url('dieu-chuyen/them.php') ?>" class="btn btn-chinh">
                <?= icon('plus', 'bieu-tuong-sm') ?>
                <span>Lập phiếu điều chuyển</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="the-noi-dung p-3 mb-4">
    <form action="<?= url('dieu-chuyen/index.php') ?>" method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-lg-3">
            <label class="nhan-truong">Từ khóa điều chuyển</label>
            <div class="o-tim-kiem">
                <?= icon('search', 'bieu-tuong-sm') ?>
                <input type="text" name="tu_khoa" class="o-nhap" placeholder="Mã phiếu / phòng chuyển / người lập..."
                    value="<?= e($boLoc['tu_khoa']) ?>">
            </div>
        </div>

        <div class="col-6 col-lg-2">
            <label class="nhan-truong">Phòng đi</label>
            <select name="phong_hoc_di_id" class="o-nhap">
                <option value="">Tất cả phòng đi</option>
                <?php foreach ($danhSachPhongHoc as $ph): ?>
                    <option value="<?= (int)$ph['id'] ?>" <?= ((int)$boLoc['phong_hoc_di_id'] === (int)$ph['id']) ? 'selected' : '' ?>>
                        <?= e($ph['ma_phong']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-6 col-lg-2">
            <label class="nhan-truong">Phòng đến</label>
            <select name="phong_hoc_den_id" class="o-nhap">
                <option value="">Tất cả phòng đến</option>
                <?php foreach ($danhSachPhongHoc as $ph): ?>
                    <option value="<?= (int)$ph['id'] ?>" <?= ((int)$boLoc['phong_hoc_den_id'] === (int)$ph['id']) ? 'selected' : '' ?>>
                        <?= e($ph['ma_phong']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-6 col-lg-3">
            <div class="row g-2">
                <div class="col-6">
                    <label class="nhan-truong">Từ ngày</label>
                    <input type="date" name="tu_ngay" class="o-nhap" value="<?= e($boLoc['tu_ngay']) ?>">
                </div>
                <div class="col-6">
                    <label class="nhan-truong">Đến ngày</label>
                    <input type="date" name="den_ngay" class="o-nhap" value="<?= e($boLoc['den_ngay']) ?>">
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-2 d-flex gap-2">
            <button type="submit" class="btn btn-chinh flex-grow-1 px-2">
                <?= icon('search', 'bieu-tuong-sm') ?>
                <span>Tra cứu</span>
            </button>
            <a href="<?= url('dieu-chuyen/index.php') ?>" class="btn btn-phu flex-shrink-0 px-2" title="Xóa bộ lọc" aria-label="Xóa bộ lọc">
                <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
            </a>
        </div>
    </form>
</div>

<div class="the-noi-dung mb-4">
    <div class="the-noi-dung-dau d-flex justify-content-between align-items-center">
        <h3 class="tieu-de-khoi mb-0">Danh sách kết quả điều chuyển</h3>
        <span class="badge bg-light text-secondary border"><?= (int)$tongSo ?> phiếu</span>
    </div>
    <div class="the-noi-dung-than p-0">
        <div class="table-responsive">
            <table class="bang-du-lieu mb-0">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Ngày chuyển</th>
                        <th>Phòng đi</th>
                        <th>Phòng đến</th>
                        <th class="text-center">Số thiết bị</th>
                        <th>Người tạo</th>
                        <th class="text-end">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($danhSachDieuChuyen)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Không có dữ liệu điều chuyển.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachDieuChuyen as $dc): ?>
                            <tr>
                                <td class="fw-semibold text-primary text-nowrap">
                                    <?= e($dc['ma_dieu_chuyen'] ?? $dc['ma_phieu_dieu_chuyen'] ?? $dc['ma_phieu'] ?? '') ?>
                                </td>
                                <td class="text-nowrap"><?= dinh_dang_ngay_gio($dc['thoi_gian_dieu_chuyen'] ?? $dc['thoi_gian_tao'] ?? '') ?></td>
                                <td class="text-nowrap"><?= e($dc['ma_phong_di'] ?? '-') ?></td>
                                <td class="text-nowrap"><?= e($dc['ma_phong_den'] ?? '-') ?></td>
                                <td class="text-center fw-bold text-nowrap"><?= (int)($dc['so_luong_tai_san'] ?? $dc['tong_so_thiet_bi'] ?? 0) ?></td>
                                <td class="text-nowrap"><?= e($dc['ho_ten_nguoi_lap'] ?? $dc['ho_ten_can_bo'] ?? '-') ?></td>
                                <td class="text-end cot-thao-tac text-nowrap">
                                    <a href="<?= url('dieu-chuyen/chi-tiet.php?id=' . (int)$dc['id']) ?>" class="btn-vien-thuoc">
                                        <span>Chi tiết</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($tongTrang > 1): ?>
        <div class="the-noi-dung-chan d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="mo-ta-phu mb-0">
                Hiển thị <?= $viTriBatDau ?>-<?= $viTriKetThuc ?> / <?= (int)$tongSo ?> phiếu
            </div>
            <div class="d-flex align-items-center gap-1">
                <?php if ($trangHienTai > 1): ?>
                    <a class="btn btn-sm btn-phu" href="<?= url('dieu-chuyen/index.php?' . http_build_query(array_merge($_GET, ['trang' => $trangHienTai - 1]))) ?>">Trước</a>
                <?php else: ?>
                    <button type="button" class="btn btn-sm btn-phu" disabled>Trước</button>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $tongTrang; $i++): ?>
                    <?php if ($i === $trangHienTai): ?>
                        <span class="btn btn-sm btn-chinh"><?= $i ?></span>
                    <?php else: ?>
                        <a class="btn btn-sm btn-phu" href="<?= url('dieu-chuyen/index.php?' . http_build_query(array_merge($_GET, ['trang' => $i]))) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($trangHienTai < $tongTrang): ?>
                    <a class="btn btn-sm btn-phu" href="<?= url('dieu-chuyen/index.php?' . http_build_query(array_merge($_GET, ['trang' => $trangHienTai + 1]))) ?>">Sau</a>
                <?php else: ?>
                    <button type="button" class="btn btn-sm btn-phu" disabled>Sau</button>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>