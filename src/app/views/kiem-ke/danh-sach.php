<?php

/**
 * Giao diện: Danh sách các đợt kiểm kê tài sản (G8).
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var list<array<string, mixed>> $danhSachDotKiemKe
 * @var array<string, mixed>|null $dotDangMo
 * @var list<array<string, mixed>> $danhSachPhongTruc
 * @var array<string, string|int> $boLoc
 * @var int $tongSo
 * @var int $tongTrang
 * @var int $trangHienTai
 * @var array<string, mixed> $nguoiDung
 * @var int $phongTrucId
 */

$tieuDeTrang = 'Kiểm kê tài sản';
require dirname(__DIR__) . '/layout/dau-trang.php';
?>

<div class="thanh-cong-cu-trang">
    <div>
        <h1 class="tieu-de-trang">Kiểm kê tài sản theo phòng trực</h1>
        
    </div>
    <div>
        <?php if (co_quyen('mo_dot_kiem_ke') && $dotDangMo === null): ?>
            <a href="<?= url('kiem-ke/tao.php') ?>" class="btn btn-chinh">
                <?= icon('plus', 'bieu-tuong-sm') ?>
                <span>Mở đợt kiểm kê mới</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($dotDangMo !== null): ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center p-3 mb-4 rounded-2">
        <div class="d-flex align-items-center gap-2">
            <?= icon('alert-triangle') ?>
            <div>
                <div class="fw-semibold">
                    Đợt kiểm kê <span class="font-monospace">[<?= e($dotDangMo['ma_dot_kiem_ke']) ?>]</span> đang diễn ra
                </div>
                <div class="small text-muted">
                    <?= e($dotDangMo['ten_dot_kiem_ke']) ?> - Còn lại <strong><?= (int)($dotDangMo['thong_ke']['so_con_lai_can_kiem'] ?? 0) ?></strong> thiết bị cần đối chiếu thực tế.
                </div>
            </div>
        </div>
        <div>
            <?php if (co_quyen('thuc_hien_kiem_ke')): ?>
                <a href="<?= url('kiem-ke/thuc-hien.php?id=' . (int)$dotDangMo['id']) ?>" class="btn btn-chinh">
                    <?= icon('scan-line', 'bieu-tuong-sm') ?>
                    <span>Tiếp tục kiểm kê</span>
                </a>
            <?php else: ?>
                <a href="<?= url('kiem-ke/chi-tiet.php?id=' . (int)$dotDangMo['id']) ?>" class="btn btn-phu">
                    <span>Xem chi tiết</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php $laToanTruongKk = in_array($nguoiDung['vai_tro'], [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true); ?>
<div class="the-noi-dung p-3 mb-4">
    <form action="<?= url('kiem-ke/index.php') ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-12 <?= $laToanTruongKk ? 'col-lg-3' : 'col-lg-4' ?>">
            <label class="nhan-truong">Từ khóa kiểm kê</label>
            <div class="o-tim-kiem">
                <?= icon('search', 'bieu-tuong-sm') ?>
                <input type="text" name="tu_khoa" class="o-nhap" placeholder="Mã đợt / tên đợt / cán bộ..."
                    value="<?= e($boLoc['tu_khoa']) ?>">
            </div>
        </div>

        <?php if ($laToanTruongKk): ?>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="nhan-truong">Phòng trực</label>
                <select name="phong_truc_id" class="o-nhap">
                    <option value="">Tất cả phòng trực</option>
                    <?php foreach ($danhSachPhongTruc as $pt): ?>
                        <option value="<?= (int)$pt['id'] ?>" <?= ((int)$boLoc['phong_truc_id'] === (int)$pt['id']) ? 'selected' : '' ?>>
                            <?= e($pt['ten_phong_truc']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php elseif ($phongTrucId > 0): ?>
            <input type="hidden" name="phong_truc_id" value="<?= $phongTrucId ?>">
        <?php endif; ?>

        <div class="col-6 col-md-3 col-lg-2">
            <label class="nhan-truong">Trạng thái</label>
            <select name="trang_thai" class="o-nhap">
                <option value="">Tất cả</option>
                <option value="<?= KIEM_KE_DANG_KIEM_KE ?>" <?= ($boLoc['trang_thai'] === KIEM_KE_DANG_KIEM_KE) ? 'selected' : '' ?>>Đang thực hiện</option>
                <option value="<?= KIEM_KE_HOAN_TAT ?>" <?= ($boLoc['trang_thai'] === KIEM_KE_HOAN_TAT) ? 'selected' : '' ?>>Hoàn tất</option>
                <option value="<?= KIEM_KE_DA_HUY ?>" <?= ($boLoc['trang_thai'] === KIEM_KE_DA_HUY) ? 'selected' : '' ?>>Đã hủy</option>
            </select>
        </div>

        <div class="col-6 col-md-3 col-lg-2">
            <label class="nhan-truong">Loại kiểm kê</label>
            <select name="loai_kiem_ke" class="o-nhap">
                <option value="">Tất cả loại</option>
                <option value="<?= LOAI_KIEM_KE_CUOI_BUOI ?>" <?= ($boLoc['loai_kiem_ke'] === LOAI_KIEM_KE_CUOI_BUOI) ? 'selected' : '' ?>>Cuối buổi</option>
                <option value="<?= LOAI_KIEM_KE_DINH_KY ?>" <?= ($boLoc['loai_kiem_ke'] === LOAI_KIEM_KE_DINH_KY) ? 'selected' : '' ?>>Định kỳ</option>
                <option value="<?= LOAI_KIEM_KE_DOT_XUAT ?>" <?= ($boLoc['loai_kiem_ke'] === LOAI_KIEM_KE_DOT_XUAT) ? 'selected' : '' ?>>Đột xuất</option>
            </select>
        </div>

        <div class="col-6 col-md-3 <?= $laToanTruongKk ? 'col-lg-3' : 'col-lg-4' ?> d-flex gap-2 align-items-end">
            <div class="flex-grow-1">
                <label class="nhan-truong">Từ ngày</label>
                <input type="date" name="tu_ngay" class="o-nhap" value="<?= e($boLoc['tu_ngay']) ?>">
            </div>
            <button type="submit" class="btn btn-chinh px-3">
                <?= icon('search', 'bieu-tuong-sm') ?>
                <span>Tra cứu</span>
            </button>
            <a href="<?= url('kiem-ke/index.php') ?>" class="btn btn-phu px-2" aria-label="Đặt lại" title="Xóa bộ lọc">
                <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
            </a>
        </div>
    </form>
</div>

<div class="the-noi-dung mb-4">
    <div class="the-noi-dung-dau d-flex justify-content-between align-items-center">
        <h3 class="tieu-de-khoi mb-0">Danh sách đợt kiểm kê</h3>
        <span class="badge bg-light text-secondary border"><?= (int)$tongSo ?> đợt</span>
    </div>
    <div class="the-noi-dung-than p-0">
        <div class="table-responsive">
            <table class="bang-du-lieu mb-0">
                <thead>
                    <tr>
                        <th>Mã đợt</th>
                        <th>Tên đợt kiểm kê</th>
                        <th>Phòng trực</th>
                        <th>Ngày tạo</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($danhSachDotKiemKe)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Không có dữ liệu đợt kiểm kê.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachDotKiemKe as $item): ?>
                            <tr>
                                <td class="fw-semibold text-primary font-monospace text-nowrap">
                                    <?= e($item['ma_dot_kiem_ke']) ?>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark"><?= e($item['ten_dot_kiem_ke']) ?></div>
                                    <div class="mo-ta-phu">
                                        <?= e(nhan_loai_kiem_ke($item['loai_kiem_ke'] ?? '')) ?>
                                        <?php if (!empty($item['ho_ten_nguoi_lap'])): ?>
                                            &middot; <?= e($item['ho_ten_nguoi_lap']) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <?= e($item['ten_phong_truc'] ?? '-') ?>
                                </td>
                                <td class="text-nowrap">
                                    <?= !empty($item['thoi_gian_bat_dau']) ? date('d/m/Y H:i', strtotime((string)$item['thoi_gian_bat_dau'])) : '-' ?>
                                </td>
                                <td class="text-nowrap">
                                    <?php if ($item['trang_thai'] === KIEM_KE_HOAN_TAT): ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">Hoàn tất</span>
                                    <?php elseif ($item['trang_thai'] === KIEM_KE_DANG_KIEM_KE): ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Đang thực hiện</span>
                                    <?php else: ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Đã hủy</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end cot-thao-tac text-nowrap">
                                    <?php if ($item['trang_thai'] === KIEM_KE_DANG_KIEM_KE && co_quyen('thuc_hien_kiem_ke')): ?>
                                        <a href="<?= url('kiem-ke/thuc-hien.php?id=' . (int)$item['id']) ?>" class="btn-vien-thuoc">
                                            <span>Kiểm tra</span>
                                        </a>
                                    <?php else: ?>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <a href="<?= url('kiem-ke/chi-tiet.php?id=' . (int)$item['id']) ?>" class="btn-vien-thuoc">
                                                <span>Chi tiết</span>
                                            </a>
                                            <a href="<?= url('kiem-ke/chi-tiet.php?id=' . (int)$item['id'] . '&in=1') ?>" target="_blank" class="btn-vien-thuoc" title="In biên bản kiểm kê">
                                                <?= icon('printer', 'bieu-tuong-sm') ?>
                                                <span>In biên bản</span>
                                            </a>
                                        </div>
                                    <?php endif; ?>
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
            <span class="mo-ta-phu mb-0">Trang <?= (int)$trangHienTai ?> / <?= (int)$tongTrang ?></span>
            <div class="d-flex align-items-center gap-1">
                <?php if ($trangHienTai > 1): ?>
                    <a class="btn btn-sm btn-phu" href="<?= url('kiem-ke/index.php?' . http_build_query(array_merge($boLoc, ['trang' => $trangHienTai - 1]))) ?>">Trước</a>
                <?php else: ?>
                    <button type="button" class="btn btn-sm btn-phu" disabled>Trước</button>
                <?php endif; ?>

                <?php for ($i = max(1, $trangHienTai - 2); $i <= min($tongTrang, $trangHienTai + 2); $i++): ?>
                    <?php if ($i === $trangHienTai): ?>
                        <span class="btn btn-sm btn-chinh"><?= $i ?></span>
                    <?php else: ?>
                        <a class="btn btn-sm btn-phu" href="<?= url('kiem-ke/index.php?' . http_build_query(array_merge($boLoc, ['trang' => $i]))) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($trangHienTai < $tongTrang): ?>
                    <a class="btn btn-sm btn-phu" href="<?= url('kiem-ke/index.php?' . http_build_query(array_merge($boLoc, ['trang' => $trangHienTai + 1]))) ?>">Sau</a>
                <?php else: ?>
                    <button type="button" class="btn btn-sm btn-phu" disabled>Sau</button>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>