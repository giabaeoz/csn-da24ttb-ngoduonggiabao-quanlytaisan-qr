<?php

/**
 * Giao diện trang Tra cứu, thống kê.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var int $kpiThietBi
 * @var int $kpiPhieuMuon
 * @var int $kpiChuaTraDu
 * @var int $kpiDaTraDu
 * @var list<string> $chartLabels
 * @var list<int> $chartMuon
 * @var list<int> $chartTra
 * @var list<string> $loaiLabels
 * @var list<int> $loaiData
 * @var int $tongThietBiLoai
 * @var list<array<string, mixed>> $danhSach
 * @var list<array<string, mixed>> $danhSachDc
 * @var list<array<string, mixed>> $danhSachKk
 * @var list<array<string, mixed>> $danhSachPhongHoc
 * @var list<array<string, mixed>> $danhSachPhongTruc
 * @var string $tuNgay
 * @var string $denNgay
 * @var string $tuKhoa
 * @var string $trangThai
 * @var string $tab
 * @var int $phongHocId
 * @var int $phongTrucFilter
 * @var int $tongSo
 * @var int $tongSoTrang
 * @var int $trang
 * @var int $offset
 * @var array<string, mixed> $nguoiDung
 * @var array<string, mixed> $soLieu
 * @var array<string, mixed> $xuHuong
 * @var array<string, mixed> $theoNhom
 * @var array<string, mixed>|null $bieuDoAdmin
 * @var list<array{gia_tri: int, nhan: string, dang_chon: bool}> $danhSachTuan
 * @var float $tyLeCoTheMuon
 * @var float $tyLeDangMuon
 * @var float $tyLeKhac
 */

$tieuDeTrang = 'Tra cứu, thống kê';
require dirname(__DIR__) . '/layout/dau-trang.php';
?>

<div class="thanh-cong-cu-trang mb-3">
    <div>
        <h1 class="tieu-de-trang mb-0">Tra cứu, thống kê</h1>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?php if ($tab !== 'bieu-do'): ?>
            <a href="<?= url('thong-ke/index.php?' . http_build_query(array_merge($_GET, ['xuat' => 'excel']))) ?>" class="btn btn-phu">
                <?= icon('save', 'bieu-tuong-sm') ?>
                <span>Xuất Excel</span>
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-phu" onclick="window.print()">
            <?= icon('printer', 'bieu-tuong-sm') ?>
            <span>In báo cáo</span>
        </button>
    </div>
</div>

<div class="d-flex align-items-center flex-wrap gap-2 mb-3">
    <a class="btn-tab-xanh <?= $tab === 'bieu-do' ? 'active' : '' ?>" href="<?= url('thong-ke/index.php?tab=bieu-do') ?>">
        <?= icon('bar-chart-3', 'bieu-tuong-sm') ?>
        <span>Biểu đồ</span>
    </a>
    <a class="btn-tab-xanh <?= $tab === 'muon-tra' ? 'active' : '' ?>" href="<?= url('thong-ke/index.php?tab=muon-tra') ?>">
        <?= icon('repeat', 'bieu-tuong-sm') ?>
        <span>Mượn - trả</span>
    </a>
    <a class="btn-tab-xanh <?= $tab === 'dieu-chuyen' ? 'active' : '' ?>" href="<?= url('thong-ke/index.php?tab=dieu-chuyen') ?>">
        <?= icon('arrow-left-right', 'bieu-tuong-sm') ?>
        <span>Điều chuyển</span>
    </a>
    <a class="btn-tab-xanh <?= $tab === 'kiem-ke' ? 'active' : '' ?>" href="<?= url('thong-ke/index.php?tab=kiem-ke') ?>">
        <?= icon('clipboard-check', 'bieu-tuong-sm') ?>
        <span>Kiểm kê</span>
    </a>
</div>

<?php if ($tab === 'muon-tra'): ?>

    <div class="the-noi-dung p-3 mb-4">
        <form method="GET" action="<?= url('thong-ke/index.php') ?>">
            <input type="hidden" name="tab" value="muon-tra">
            <?php if ($phongTrucFilter !== null && $nguoiDung['vai_tro'] === VAI_TRO_QUAN_TRI): ?>
                <input type="hidden" name="phong_truc_id" value="<?= (int)$phongTrucFilter ?>">
            <?php endif; ?>

            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-6 col-xl-2">
                    <label class="nhan-truong">Từ khóa</label>
                    <div class="o-tim-kiem">
                        <?= icon('search', 'bieu-tuong-sm') ?>
                        <input type="text" name="tu_khoa" class="o-nhap"
                            placeholder="Mã phiếu / họ tên..."
                            value="<?= e($tuKhoa) ?>">
                    </div>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="nhan-truong">Phòng học</label>
                    <select name="phong_hoc_id" class="o-nhap">
                        <option value="">Tất cả phòng</option>
                        <?php foreach ($danhSachPhongHoc as $ph): ?>
                            <option value="<?= (int)$ph['id'] ?>" <?= $phongHocId === (int)$ph['id'] ? 'selected' : '' ?>>
                                <?= e($ph['ma_phong']) ?> (<?= e($ph['ten_phong']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="nhan-truong">Trạng thái phiếu</label>
                    <select name="trang_thai" class="o-nhap">
                        <option value="TAT_CA" <?= ($trangThai === 'TAT_CA' || $trangThai === '') ? 'selected' : '' ?>>Tất cả</option>
                        <option value="DANG_MUON" <?= $trangThai === 'DANG_MUON' ? 'selected' : '' ?>>Đang mượn</option>
                        <option value="TRA_MOT_PHAN" <?= $trangThai === 'TRA_MOT_PHAN' ? 'selected' : '' ?>>Trả một phần</option>
                        <option value="DA_TRA" <?= $trangThai === 'DA_TRA' ? 'selected' : '' ?>>Đã trả đủ</option>
                        <option value="QUA_HAN" <?= $trangThai === 'QUA_HAN' ? 'selected' : '' ?>>Quá hạn</option>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="nhan-truong">Từ ngày</label>
                    <input type="date" name="tu_ngay" class="o-nhap" value="<?= e($tuNgay) ?>">
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="nhan-truong">Đến ngày</label>
                    <input type="date" name="den_ngay" class="o-nhap" value="<?= e($denNgay) ?>">
                </div>
                <div class="col-12 col-md-4 col-xl-2 d-flex gap-2">
                    <button type="submit" class="btn btn-chinh flex-grow-1 px-2" title="Tra cứu">
                        <?= icon('search', 'bieu-tuong-sm') ?>
                        <span>Tra cứu</span>
                    </button>
                    <a href="<?= url('thong-ke/index.php?tab=muon-tra') ?>" class="btn btn-phu flex-shrink-0 px-2" title="Xóa bộ lọc" aria-label="Xóa bộ lọc">
                        <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="the-noi-dung mb-4">
        <div class="the-noi-dung-dau d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h3 class="tieu-de-khoi mb-0">Danh sách kết quả mượn - trả</h3>
            </div>
            <div>
                <span class="badge bg-light text-secondary border px-2 py-1 fw-semibold">
                    <?= (int)$tongSo ?> phiếu
                </span>
            </div>
        </div>

        <div class="the-noi-dung-than p-0">
            <div class="table-responsive">
                <table class="bang-du-lieu mb-0">
                    <thead>
                        <tr>
                            <th>Mã phiếu</th>
                            <th>Người mượn</th>
                            <th>Phòng</th>
                            <th class="text-center">Thiết bị</th>
                            <th>Mượn / hạn trả</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($danhSach)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    Không tìm thấy phiếu mượn nào phù hợp với điều kiện tra cứu.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($danhSach as $row): ?>
                                <?php
                                $soTb = (int)($row['so_thiet_bi'] ?? 0);
                                $soChuaTra = (int)($row['so_chua_tra'] ?? 0);
                                $isOverdue = ($row['trang_thai'] === 'DANG_MUON' && !empty($row['han_tra']) && strtotime((string)$row['han_tra']) < time());
                                $isPartial = ($row['trang_thai'] === 'DANG_MUON' && $soChuaTra < $soTb && $soChuaTra > 0);
                                ?>
                                <tr>
                                    <td class="fw-semibold text-primary text-nowrap">
                                        <?= e($row['ma_phieu_muon']) ?>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-secondary small text-nowrap"><?= e($row['ma_so_truong']) ?></div>
                                        <div class="fw-medium text-dark text-nowrap"><?= e($row['ho_ten_nguoi_muon']) ?></div>
                                    </td>
                                    <td class="text-nowrap">
                                        <span class="badge bg-light text-dark border"><?= e($row['ma_phong']) ?></span>
                                    </td>
                                    <td class="text-center fw-bold text-nowrap">
                                        <?= $soTb ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="small fw-semibold text-nowrap"><?= !empty($row['thoi_gian_muon']) ? date('d/m - H:i', strtotime((string)$row['thoi_gian_muon'])) : '-' ?></div>
                                        <div class="small text-muted text-nowrap"><?= !empty($row['han_tra']) ? date('d/m - H:i', strtotime((string)$row['han_tra'])) : '-' ?></div>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ($row['trang_thai'] === 'DA_TRA'): ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">Đã trả đủ</span>
                                        <?php elseif ($isOverdue): ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Quá hạn</span>
                                        <?php elseif ($isPartial): ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Trả một phần</span>
                                            <div class="text-muted small mt-1 text-nowrap">Còn <?= $soChuaTra ?> thiết bị</div>
                                        <?php else: ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-chinh">Đang mượn</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= url('muon-tra/chi-tiet.php?id=' . (int)$row['id']) ?>" class="btn-vien-thuoc">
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

        <?php if ($tongSo > 0): ?>
            <?php
            $tuBanGhi = $offset + 1;
            $denBanGhi = min($offset + count($danhSach), $tongSo);
            $queryBase = $_GET;
            unset($queryBase['trang']);
            ?>
            <div class="the-noi-dung-chan d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="mo-ta-phu mb-0">
                    Hiển thị <?= $tuBanGhi ?>-<?= $denBanGhi ?> / <?= (int)$tongSo ?> phiếu
                </div>
                <?php if ($tongSoTrang > 1): ?>
                    <div class="d-flex align-items-center gap-1">
                        <?php if ($trang > 1): ?>
                            <a href="<?= url('thong-ke/index.php?' . http_build_query(array_merge($queryBase, ['trang' => $trang - 1]))) ?>" class="btn btn-sm btn-phu">
                                Trước
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn btn-sm btn-phu" disabled>Trước</button>
                        <?php endif; ?>

                        <?php for ($p = 1; $p <= $tongSoTrang; $p++): ?>
                            <?php if ($p === $trang): ?>
                                <span class="btn btn-sm btn-chinh"><?= $p ?></span>
                            <?php elseif ($p <= 3 || $p >= $tongSoTrang - 2 || abs($p - $trang) <= 1): ?>
                                <a href="<?= url('thong-ke/index.php?' . http_build_query(array_merge($queryBase, ['trang' => $p]))) ?>" class="btn btn-sm btn-phu">
                                    <?= $p ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($trang < $tongSoTrang): ?>
                            <a href="<?= url('thong-ke/index.php?' . http_build_query(array_merge($queryBase, ['trang' => $trang + 1]))) ?>" class="btn btn-sm btn-phu">
                                Sau
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn btn-sm btn-phu" disabled>Sau</button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($tab === 'dieu-chuyen'): ?>

    <div class="the-noi-dung p-3 mb-4">
        <form method="GET" action="<?= url('thong-ke/index.php') ?>" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="dieu-chuyen">
            <div class="col-12 col-lg-4">
                <label class="nhan-truong">Từ khóa điều chuyển</label>
                <div class="o-tim-kiem">
                    <?= icon('search', 'bieu-tuong-sm') ?>
                    <input type="text" name="tu_khoa" class="o-nhap" placeholder="Mã phiếu / phòng chuyển / người lập..." value="<?= e($tuKhoa) ?>">
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <label class="nhan-truong">Từ ngày</label>
                <input type="date" name="tu_ngay" class="o-nhap" value="<?= e($tuNgay) ?>">
            </div>
            <div class="col-6 col-lg-3">
                <label class="nhan-truong">Đến ngày</label>
                <input type="date" name="den_ngay" class="o-nhap" value="<?= e($denNgay) ?>">
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-chinh flex-grow-1 px-2">
                    <?= icon('search', 'bieu-tuong-sm') ?>
                    <span>Tra cứu</span>
                </button>
                <a href="<?= url('thong-ke/index.php?tab=dieu-chuyen') ?>" class="btn btn-phu flex-shrink-0 px-2" title="Xóa bộ lọc" aria-label="Xóa bộ lọc">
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
                        <?php if (empty($danhSachDc)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Không có dữ liệu điều chuyển.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($danhSachDc as $dc): ?>
                                <tr>
                                    <td class="fw-semibold text-primary text-nowrap"><?= e($dc['ma_dieu_chuyen'] ?? $dc['ma_phieu_dieu_chuyen'] ?? $dc['ma_phieu'] ?? '') ?></td>
                                    <td class="text-nowrap"><?= !empty($dc['thoi_gian_tao'] ?? $dc['ngay_tao'] ?? '') ? date('d/m/Y H:i', strtotime((string)($dc['thoi_gian_tao'] ?? $dc['ngay_tao']))) : '-' ?></td>
                                    <td class="text-nowrap"><?= e($dc['ma_phong_di'] ?? $dc['ten_phong_chuyen'] ?? $dc['phong_chuyen_ten'] ?? '-') ?></td>
                                    <td class="text-nowrap"><?= e($dc['ma_phong_den'] ?? $dc['ten_phong_nhan'] ?? $dc['phong_nhan_ten'] ?? '-') ?></td>
                                    <td class="text-center fw-bold text-nowrap"><?= (int)($dc['tong_so_thiet_bi'] ?? $dc['so_luong_thiet_bi'] ?? $dc['so_thiet_bi'] ?? 0) ?></td>
                                    <td class="text-nowrap"><?= e($dc['ho_ten_can_bo'] ?? $dc['ho_ten_nguoi_tao'] ?? $dc['nguoi_tao_ten'] ?? '-') ?></td>
                                    <td class="text-end cot-thao-tac text-nowrap">
                                        <a href="<?= url('dieu-chuyen/chi-tiet.php?id=' . (int)$dc['id']) ?>" class="btn-vien-thuoc">Chi tiết</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($tab === 'kiem-ke'): ?>

    <div class="the-noi-dung p-3 mb-4">
        <form method="GET" action="<?= url('thong-ke/index.php') ?>" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="kiem-ke">
            <div class="col-12 col-lg-4">
                <label class="nhan-truong">Từ khóa kiểm kê</label>
                <div class="o-tim-kiem">
                    <?= icon('search', 'bieu-tuong-sm') ?>
                    <input type="text" name="tu_khoa" class="o-nhap" placeholder="Mã đợt / tên đợt / phòng trực..." value="<?= e($tuKhoa) ?>">
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="nhan-truong">Trạng thái</label>
                <select name="trang_thai" class="o-nhap">
                    <option value="">Tất cả</option>
                    <option value="DANG_KIEM_KE" <?= $trangThai === 'DANG_KIEM_KE' ? 'selected' : '' ?>>Đang thực hiện</option>
                    <option value="HOAN_TAT" <?= $trangThai === 'HOAN_TAT' ? 'selected' : '' ?>>Hoàn tất</option>
                </select>
            </div>
            <div class="col-6 col-sm-3 col-lg-2">
                <label class="nhan-truong">Từ ngày</label>
                <input type="date" name="tu_ngay" class="o-nhap" value="<?= e($tuNgay) ?>">
            </div>
            <div class="col-6 col-sm-3 col-lg-2">
                <label class="nhan-truong">Đến ngày</label>
                <input type="date" name="den_ngay" class="o-nhap" value="<?= e($denNgay) ?>">
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-chinh flex-grow-1 px-2">
                    <?= icon('search', 'bieu-tuong-sm') ?>
                    <span>Tra cứu</span>
                </button>
                <a href="<?= url('thong-ke/index.php?tab=kiem-ke') ?>" class="btn btn-phu flex-shrink-0 px-2" title="Xóa bộ lọc" aria-label="Xóa bộ lọc">
                    <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
                </a>
            </div>
        </form>
    </div>

    <div class="the-noi-dung mb-4">
        <div class="the-noi-dung-dau d-flex justify-content-between align-items-center">
            <h3 class="tieu-de-khoi mb-0">Danh sách kết quả kiểm kê</h3>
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
                        <?php if (empty($danhSachKk)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu đợt kiểm kê.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($danhSachKk as $kk): ?>
                                <tr>
                                    <td class="fw-semibold text-primary text-nowrap"><?= e($kk['ma_dot_kiem_ke'] ?? '') ?></td>
                                    <td class="fw-medium"><?= e($kk['ten_dot_kiem_ke'] ?? '') ?></td>
                                    <td class="text-nowrap"><?= e($kk['ten_phong_truc'] ?? '-') ?></td>
                                    <td class="text-nowrap"><?= !empty($kk['thoi_gian_bat_dau'] ?? $kk['ngay_bat_dau'] ?? '') ? date('d/m/Y H:i', strtotime((string)($kk['thoi_gian_bat_dau'] ?? $kk['ngay_bat_dau']))) : '-' ?></td>
                                    <td class="text-nowrap">
                                        <?php if (($kk['trang_thai'] ?? '') === 'HOAN_TAT'): ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">Hoàn tất</span>
                                        <?php else: ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Đang thực hiện</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end cot-thao-tac text-nowrap">
                                        <a href="<?= url('kiem-ke/chi-tiet.php?id=' . (int)$kk['id']) ?>" class="btn-vien-thuoc">Chi tiết</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($tab === 'bieu-do'): ?>

    <?php
    $laAdmin = (($nguoiDung['vai_tro'] ?? '') === VAI_TRO_QUAN_TRI);
    ?>
    <div class="d-flex justify-content-end mb-3">
        <form method="GET" action="<?= url('thong-ke/index.php') ?>" class="m-0">
            <input type="hidden" name="tab" value="bieu-do">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-primary">
                    <?= icon('calendar', 'bieu-tuong-sm') ?>
                </span>
                <select name="tuan" class="form-select border-start-0 ps-1 fw-semibold text-dark" onchange="this.form.submit()" aria-label="Chọn tuần thống kê">
                    <?php foreach ($danhSachTuan as $opt): ?>
                        <option value="<?= $opt['gia_tri'] ?>" <?= $opt['dang_chon'] ? 'selected' : '' ?>>
                            <?= e($opt['nhan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <?php if ($laAdmin && !empty($bieuDoAdmin)): ?>
        <?php
        $bdPt = $bieuDoAdmin['phong_truc'];
        $bdTk = $bieuDoAdmin['tai_khoan'];
        $bdNm = $bieuDoAdmin['nguoi_muon'];
        $bdVh = $bieuDoAdmin['van_hanh'];
        $bd14 = $bieuDoAdmin['chuoi_14_ngay'];
        ?>
        <!-- HÀNG BIỂU ĐỒ 1: MƯỢN TRẢ CÁC PHÒNG TRỰC, XU HƯỚNG TUẦN & CƠ CẤU TÀI KHOẢN -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-xl-5">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <?= icon('home', 'bieu-tuong-sm text-primary') ?>
                                    <h2 class="tieu-de-khoi">Tình trạng mượn - trả các phòng trực</h2>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 small flex-wrap">
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #1768D8;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span> Đã trả (<?= (int)$bdPt['tong_da_tra'] ?>)
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #2CD3CF;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#2CD3CF;"></span> Đang mượn (<?= (int)$bdPt['tong_dang_muon'] ?>)
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #F04438;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#F04438;"></span> Quá hạn (<?= (int)$bdPt['tong_qua_han'] ?>)
                                </span>
                            </div>
                        </div>
                        <div class="khung-bieu-do-220 flex-grow-1">
                            <canvas id="chartAdminMuonTraPhongTruc"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <?= icon('bar-chart-3', 'bieu-tuong-sm text-primary') ?>
                                    <h2 class="tieu-de-khoi">Xu hướng mượn - trả toàn trường</h2>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 small">
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #1768D8;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span> Mượn
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #2CD3CF;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#2CD3CF;"></span> Trả
                                </span>
                            </div>
                        </div>
                        <div class="khung-bieu-do-200 flex-grow-1">
                            <canvas id="chartDashboardXuHuong"></canvas>
                        </div>
                        <div class="mo-ta-phu text-end fw-semibold chu-nho-11 mt-2">
                            Tuần chọn: <?= (int)$xuHuong['tong_muon'] ?> lượt mượn - <?= (int)$xuHuong['tong_tra'] ?> lượt trả
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center gap-2">
                            <?= icon('user-cog', 'bieu-tuong-sm text-primary') ?>
                            <h2 class="tieu-de-khoi">Tài khoản cán bộ</h2>
                        </div>
                        <div class="mo-ta-phu chu-nho-11 mb-3">
                            Hoạt động: <?= (int)$bdTk['dang_hoat_dong'] ?>/<?= (int)$bdTk['tong'] ?> tài khoản
                        </div>

                        <div class="khung-bieu-do-tron my-auto">
                            <canvas id="chartAdminTaiKhoan"></canvas>
                            <div class="tam-bieu-do-tron">
                                <div class="fw-bold fs-4 text-dark"><?= (int)$bdTk['tong'] ?></div>
                                <div class="mo-ta-phu">tài khoản</div>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2 small mt-3 pt-3 border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span>
                                    <span>Quản trị viên</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= (int)$bdTk['quan_tri'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#3FDAD3;"></span>
                                    <span>Cán bộ quản lý</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= (int)$bdTk['quan_ly'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#F79009;"></span>
                                    <span>Nhân viên trực phòng</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= (int)$bdTk['nhan_vien'] ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- HÀNG BIỂU ĐỒ 2: PHÂN BỔ NGUỒN LỰC PHÒNG TRỰC, CHỈ SỐ VẬN HÀNH & NGƯỜI MƯỢN -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-xl-5">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <?= icon('package', 'bieu-tuong-sm text-primary') ?>
                                    <h2 class="tieu-de-khoi">Tổng hợp tài sản và nhân sự theo phòng trực</h2>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 small flex-wrap">
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #12B76A;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#12B76A;"></span> Sẵn sàng
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #1768D8;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span> Đang mượn
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #F79009;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#F79009;"></span> Bảo trì/Khác
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #7A5AF8;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#7A5AF8;"></span> Nhân sự
                                </span>
                            </div>
                        </div>
                        <div class="khung-bieu-do-220 flex-grow-1">
                            <canvas id="chartAdminNguonLucPhongTruc"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center gap-2">
                            <?= icon('clipboard-check', 'bieu-tuong-sm text-primary') ?>
                            <h2 class="tieu-de-khoi">Vận hành: Sự cố, Kiểm kê & Điều chuyển</h2>
                        </div>

                        <div class="khung-bieu-do-200 flex-grow-1">
                            <canvas id="chartAdminVanHanh"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center gap-2">
                            <?= icon('users', 'bieu-tuong-sm text-primary') ?>
                            <h2 class="tieu-de-khoi">Đối tượng người mượn</h2>
                        </div>
                        <div class="khung-bieu-do-tron my-auto">
                            <canvas id="chartAdminNguoiMuon"></canvas>
                            <div class="tam-bieu-do-tron">
                                <div class="fw-bold fs-4 text-dark"><?= (int)$bdNm['tong_ho_so'] ?></div>
                                <div class="mo-ta-phu">người mượn</div>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2 small mt-3 pt-3 border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span>
                                    <span>Giảng viên</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= (int)$bdNm['hs_giang_vien'] ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#2CD3CF;"></span>
                                    <span>Sinh viên</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= (int)$bdNm['hs_sinh_vien'] ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#B4BBC6;"></span>
                                    <span>Lượt mượn quá hạn</span>
                                </span>
                                <span class="fw-semibold text-danger"><?= (int)$soLieu['qua_han'] ?> </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- HÀNG BIỂU ĐỒ 3: BIỂU ĐỒ ĐƯỜNG TRẢI DÀI SO SÁNH BIẾN ĐỘNG CÁC PHÒNG TRỰC & TOÀN TRƯỜNG (14 NGÀY GẦN NHẤT) -->
        <div class="row g-3 mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <?= icon('bar-chart-3', 'bieu-tuong-sm text-primary') ?>
                                    <h2 class="tieu-de-khoi">Biến động lưu lượng mượn - trả giữa các phòng trực & toàn hệ thống (14 ngày gần nhất)</h2>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 small flex-wrap">
                                <span class="d-flex align-items-center gap-1 fw-semibold" style="color: #1768D8;">
                                    <span style="display:inline-block; width:18px; height:3px; border-radius:2px; background-color:#1768D8;"></span> Tổng mượn (<?= array_sum($bd14['tong_muon']) ?>)
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-semibold" style="color: #2CD3CF;">
                                    <span style="display:inline-block; width:18px; height:3px; border-radius:2px; background-color:#2CD3CF;"></span> Tổng trả (<?= array_sum($bd14['tong_tra']) ?>)
                                </span>
                                <?php foreach ($bd14['theo_phong_truc'] as $ptLine): ?>
                                    <span class="d-flex align-items-center gap-1 fw-medium" style="color: <?= e($ptLine['mau']) ?>;" title="<?= e($ptLine['ten_phong_truc']) ?>">
                                        <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:<?= e($ptLine['mau']) ?>;"></span> <?= e($ptLine['ma_phong_truc']) ?> (<?= (int)$ptLine['tong'] ?>)
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div style="height: 250px; position: relative;">
                            <canvas id="chartAdminChuoi14Ngay"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <div class="col-12 col-xl-5">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <?= icon('bar-chart-3', 'bieu-tuong-sm text-primary') ?>
                                    <h2 class="tieu-de-khoi">Xu hướng mượn - trả trong tuần</h2>
                                </div>
                                <div class="mo-ta-phu chu-nho-11">Đơn vị: lượt giao dịch</div>
                            </div>
                            <div class="d-flex align-items-center gap-3 small">
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #1768D8;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span> Mượn
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #2CD3CF;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#2CD3CF;"></span> Trả
                                </span>
                            </div>
                        </div>
                        <div class="khung-bieu-do-220 flex-grow-1">
                            <canvas id="chartDashboardXuHuong"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center gap-2">
                            <?= icon('bar-chart-3', 'bieu-tuong-sm text-primary') ?>
                            <h2 class="tieu-de-khoi">Lượt mượn theo nhóm tài sản</h2>
                        </div>
                        <div class="mo-ta-phu chu-nho-11 mb-2">Đơn vị: lượt</div>

                        <div class="khung-bieu-do-200 flex-grow-1">
                            <canvas id="chartDashboardNhomTaiSan"></canvas>
                        </div>
                        <div class="mo-ta-phu text-end fw-semibold chu-nho-11 mt-2">
                            Tổng: <?= (int)$theoNhom['tong'] ?> lượt mượn
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center gap-2">
                            <?= icon('pie-chart', 'bieu-tuong-sm text-primary') ?>
                            <h2 class="tieu-de-khoi">Tình trạng tài sản</h2>
                        </div>
                        <div class="mo-ta-phu chu-nho-11 mb-3">Cơ cấu <?= (int)$soLieu['tong_tai_san'] ?> tài sản</div>

                        <div class="khung-bieu-do-tron my-auto">
                            <canvas id="chartDashboardTinhTrang"></canvas>
                            <div class="tam-bieu-do-tron">
                                <div class="fw-bold fs-4 text-dark"><?= (int)$soLieu['tong_tai_san'] ?></div>
                                <div class="mo-ta-phu">tài sản</div>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2 small mt-3 pt-3 border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span>
                                    <span>Có thể mượn</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= $soLieu['co_the_muon'] ?> - <?= dinh_dang_phan_tram($tyLeCoTheMuon) ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#3FDAD3;"></span>
                                    <span>Đang mượn</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= $soLieu['dang_muon'] ?> - <?= dinh_dang_phan_tram($tyLeDangMuon) ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#B4BBC6;"></span>
                                    <span>Trạng thái khác</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= $soLieu['khac'] ?> - <?= dinh_dang_phan_tram($tyLeKhac) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- HÀNG BIỂU ĐỒ 2 (NHÂN VIÊN / QUẢN LÝ): BIỂU ĐỒ ĐƯỜNG TRẢI DÀI 14 NGÀY GẦN NHẤT -->
        <?php $nv14 = $chuoi14NgayNv ?? ['labels' => [], 'muon' => [], 'tra' => [], 'su_co' => []]; ?>
        <div class="row g-3 mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <?= icon('bar-chart-3', 'bieu-tuong-sm text-primary') ?>
                                <h2 class="tieu-de-khoi mb-0">Biến động lưu lượng mượn - trả &amp; sự cố tại phòng trực (14 ngày gần nhất)</h2>
                            </div>
                            <div class="d-flex align-items-center gap-3 small flex-wrap">
                                <span class="d-flex align-items-center gap-1 fw-semibold" style="color: #1768D8;">
                                    <span style="display:inline-block; width:18px; height:3px; border-radius:2px; background-color:#1768D8;"></span> Lượt mượn (<?= array_sum($nv14['muon']) ?>)
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-semibold" style="color: #2CD3CF;">
                                    <span style="display:inline-block; width:18px; height:3px; border-radius:2px; background-color:#2CD3CF;"></span> Lượt trả (<?= array_sum($nv14['tra']) ?>)
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-semibold" style="color: #F04438;">
                                    <span style="display:inline-block; width:18px; height:3px; border-radius:2px; background-color:#F04438;"></span> Sự cố (<?= array_sum($nv14['su_co']) ?>)
                                </span>
                            </div>
                        </div>
                        <div style="height: 250px; position: relative;">
                            <canvas id="chartNvChuoi14Ngay"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="<?= url('assets/vendor/chartjs/chart.umd.min.js') ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const giamChuyenDong = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const thoiGianHoatAnh = giamChuyenDong ? 0 : 350;

            // Plugin hiển thị số liệu trên đầu cột cho biểu đồ Bar đơn
            const pluginSoDauCot = {
                id: 'soDauCot',
                afterDatasetsDraw(chart) {
                    const {
                        ctx,
                        data
                    } = chart;
                    ctx.save();
                    ctx.font = '600 12px system-ui, sans-serif';
                    ctx.fillStyle = '#0F2747';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';

                    chart.getDatasetMeta(0).data.forEach((bar, index) => {
                        const val = data.datasets[0].data[index];
                        if (val !== undefined && val !== null && val > 0) {
                            ctx.fillText(val, bar.x, bar.y - 4);
                        }
                    });
                    ctx.restore();
                }
            };

            // 1. Biểu đồ Line: Xu hướng mượn - trả trong tuần (dùng chung cho cả Admin và Nhân viên/Quản lý)
            const elXh = document.getElementById('chartDashboardXuHuong');
            if (elXh) {
                const ctxXh = elXh.getContext('2d');
                const gradientMuon = ctxXh.createLinearGradient(0, 0, 0, 220);
                gradientMuon.addColorStop(0, 'rgba(23, 104, 216, 0.25)');
                gradientMuon.addColorStop(1, 'rgba(23, 104, 216, 0.0)');

                new Chart(ctxXh, {
                    type: 'line',
                    data: {
                        labels: <?= json_encode($xuHuong['labels'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                        datasets: [{
                                label: 'Mượn',
                                data: <?= json_encode($xuHuong['muon'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                borderColor: '#1768D8',
                                backgroundColor: gradientMuon,
                                borderWidth: 2.5,
                                pointBackgroundColor: '#1768D8',
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                fill: true,
                                tension: 0.35
                            },
                            {
                                label: 'Trả',
                                data: <?= json_encode($xuHuong['tra'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                borderColor: '#2CD3CF',
                                backgroundColor: 'transparent',
                                borderWidth: 2.5,
                                pointBackgroundColor: '#2CD3CF',
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                fill: false,
                                tension: 0.35
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: {
                            duration: thoiGianHoatAnh
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: '#0F2747',
                                padding: 8,
                                cornerRadius: 6
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: '#EEF2F8'
                                },
                                ticks: {
                                    precision: 0,
                                    color: '#5B6676'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    color: '#5B6676'
                                }
                            }
                        }
                    }
                });
            }

            <?php if ($laAdmin && !empty($bieuDoAdmin)): ?>
                const tenDayDuPt = <?= json_encode($bdPt['ten_day_du'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

                // A1. Biểu đồ cột nhóm: Tình trạng mượn - trả tại tất cả các phòng trực
                const elMtPt = document.getElementById('chartAdminMuonTraPhongTruc');
                if (elMtPt) {
                    new Chart(elMtPt.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: <?= json_encode($bdPt['labels'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            datasets: [{
                                    label: 'Đã trả',
                                    data: <?= json_encode($bdPt['da_tra'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#1768D8',
                                    borderRadius: 4,
                                    maxBarThickness: 24
                                },
                                {
                                    label: 'Đang mượn',
                                    data: <?= json_encode($bdPt['dang_muon'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#2CD3CF',
                                    borderRadius: 4,
                                    maxBarThickness: 24
                                },
                                {
                                    label: 'Quá hạn',
                                    data: <?= json_encode($bdPt['qua_han'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#F04438',
                                    borderRadius: 4,
                                    maxBarThickness: 24
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                duration: thoiGianHoatAnh
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F2747',
                                    padding: 8,
                                    cornerRadius: 6,
                                    callbacks: {
                                        title(items) {
                                            const idx = items[0]?.dataIndex ?? 0;
                                            return tenDayDuPt[idx] ? (items[0].label + ' - ' + tenDayDuPt[idx]) : items[0].label;
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: {
                                        color: '#EEF2F8'
                                    },
                                    ticks: {
                                        precision: 0,
                                        color: '#5B6676'
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        color: '#5B6676'
                                    }
                                }
                            }
                        }
                    });
                }

                // A2. Biểu đồ Doughnut: Cơ cấu tài khoản cán bộ
                const elTk = document.getElementById('chartAdminTaiKhoan');
                if (elTk) {
                    new Chart(elTk.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: ['Quản trị viên', 'Cán bộ quản lý', 'Nhân viên trực phòng'],
                            datasets: [{
                                data: [
                                    <?= (int)$bdTk['quan_tri'] ?>,
                                    <?= (int)$bdTk['quan_ly'] ?>,
                                    <?= (int)$bdTk['nhan_vien'] ?>
                                ],
                                backgroundColor: ['#1768D8', '#3FDAD3', '#F79009'],
                                borderWidth: 2,
                                borderColor: '#FFFFFF'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                duration: thoiGianHoatAnh
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F2747',
                                    padding: 8,
                                    cornerRadius: 6
                                }
                            },
                            cutout: '70%'
                        }
                    });
                }

                // A3. Biểu đồ cột nhóm: Phân bổ tài sản & nhân sự theo phòng trực
                const elNlPt = document.getElementById('chartAdminNguonLucPhongTruc');
                if (elNlPt) {
                    new Chart(elNlPt.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: <?= json_encode($bdPt['labels'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            datasets: [{
                                    label: 'Tài sản sẵn sàng',
                                    data: <?= json_encode($bdPt['ts_san_sang'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#12B76A',
                                    borderRadius: 4,
                                    maxBarThickness: 20
                                },
                                {
                                    label: 'Tài sản đang mượn',
                                    data: <?= json_encode($bdPt['ts_dang_muon'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#1768D8',
                                    borderRadius: 4,
                                    maxBarThickness: 20
                                },
                                {
                                    label: 'Bảo trì / Khác',
                                    data: <?= json_encode($bdPt['ts_khac'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#F79009',
                                    borderRadius: 4,
                                    maxBarThickness: 20
                                },
                                {
                                    label: 'Nhân sự trực',
                                    data: <?= json_encode($bdPt['nhan_vien'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#7A5AF8',
                                    borderRadius: 4,
                                    maxBarThickness: 20
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                duration: thoiGianHoatAnh
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F2747',
                                    padding: 8,
                                    cornerRadius: 6,
                                    callbacks: {
                                        title(items) {
                                            const idx = items[0]?.dataIndex ?? 0;
                                            return tenDayDuPt[idx] ? (items[0].label + ' - ' + tenDayDuPt[idx]) : items[0].label;
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: {
                                        color: '#EEF2F8'
                                    },
                                    ticks: {
                                        precision: 0,
                                        color: '#5B6676'
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        color: '#5B6676'
                                    }
                                }
                            }
                        }
                    });
                }

                // A4. Biểu đồ Bar: Vận hành Sự cố, Kiểm kê & Điều chuyển
                const elVh = document.getElementById('chartAdminVanHanh');
                if (elVh) {
                    const duLieuVh = <?= json_encode($bdVh['data'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    const maxVh = Math.max(...duLieuVh, 5);
                    new Chart(elVh.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: <?= json_encode($bdVh['labels'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            datasets: [{
                                data: duLieuVh,
                                backgroundColor: ['#F04438', '#12B76A', '#F79009', '#1768D8', '#7A5AF8'],
                                borderRadius: 4,
                                maxBarThickness: 38
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                duration: thoiGianHoatAnh
                            },
                            layout: {
                                padding: {
                                    top: 16
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F2747',
                                    padding: 8,
                                    cornerRadius: 6
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    suggestedMax: maxVh + 3,
                                    grid: {
                                        color: '#EEF2F8'
                                    },
                                    ticks: {
                                        precision: 0,
                                        color: '#5B6676'
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        color: '#5B6676',
                                        font: {
                                            size: 11
                                        }
                                    }
                                }
                            }
                        },
                        plugins: [pluginSoDauCot]
                    });
                }

                // A5. Biểu đồ Doughnut: Cơ cấu Người mượn (Giảng viên & Sinh viên)
                const elNm = document.getElementById('chartAdminNguoiMuon');
                if (elNm) {
                    new Chart(elNm.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: ['Giảng viên', 'Sinh viên'],
                            datasets: [{
                                data: [
                                    <?= (int)$bdNm['hs_giang_vien'] ?>,
                                    <?= (int)$bdNm['hs_sinh_vien'] ?>
                                ],
                                backgroundColor: ['#1768D8', '#2CD3CF'],
                                borderWidth: 2,
                                borderColor: '#FFFFFF'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                duration: thoiGianHoatAnh
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F2747',
                                    padding: 8,
                                    cornerRadius: 6
                                }
                            },
                            cutout: '70%'
                        }
                    });
                }

                // A6. Biểu đồ đường trải dài (Full-width Line Chart): Biến động 14 ngày gần nhất giữa các phòng trực & toàn trường
                const el14 = document.getElementById('chartAdminChuoi14Ngay');
                if (el14) {
                    const ctx14 = el14.getContext('2d');
                    const gradTongMuon14 = ctx14.createLinearGradient(0, 0, 0, 250);
                    gradTongMuon14.addColorStop(0, 'rgba(23, 104, 216, 0.20)');
                    gradTongMuon14.addColorStop(1, 'rgba(23, 104, 216, 0.0)');

                    const dsChuoiPt = <?= json_encode($bd14['theo_phong_truc'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    const datasets14 = [{
                            label: 'Tổng lượt mượn toàn trường',
                            data: <?= json_encode($bd14['tong_muon'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            borderColor: '#1768D8',
                            backgroundColor: gradTongMuon14,
                            borderWidth: 3,
                            pointBackgroundColor: '#1768D8',
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            fill: true,
                            tension: 0.35
                        },
                        {
                            label: 'Tổng lượt trả toàn trường',
                            data: <?= json_encode($bd14['tong_tra'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            borderColor: '#2CD3CF',
                            backgroundColor: 'transparent',
                            borderWidth: 2.5,
                            pointBackgroundColor: '#2CD3CF',
                            pointRadius: 3.5,
                            pointHoverRadius: 5.5,
                            fill: false,
                            tension: 0.35
                        }
                    ];

                    dsChuoiPt.forEach(function(ptItem) {
                        datasets14.push({
                            label: 'Mượn tại ' + ptItem.ma_phong_truc + ' (' + ptItem.ten_phong_truc + ')',
                            data: ptItem.data,
                            borderColor: ptItem.mau,
                            backgroundColor: 'transparent',
                            borderWidth: 2,
                            borderDash: [5, 4],
                            pointBackgroundColor: ptItem.mau,
                            pointRadius: 3,
                            pointHoverRadius: 5,
                            fill: false,
                            tension: 0.35
                        });
                    });

                    new Chart(ctx14, {
                        type: 'line',
                        data: {
                            labels: <?= json_encode($bd14['labels'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            datasets: datasets14
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                mode: 'index',
                                intersect: false
                            },
                            animation: {
                                duration: thoiGianHoatAnh
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F2747',
                                    padding: 10,
                                    cornerRadius: 6
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: {
                                        color: '#EEF2F8'
                                    },
                                    ticks: {
                                        precision: 0,
                                        color: '#5B6676'
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        color: '#5B6676'
                                    }
                                }
                            }
                        }
                    });
                }
            <?php else: ?>
                // 2. Biểu đồ Bar: Lượt mượn theo nhóm tài sản (cho Nhân viên & Quản lý)
                const elNhom = document.getElementById('chartDashboardNhomTaiSan');
                if (elNhom) {
                    const ctxNhom = elNhom.getContext('2d');
                    const gradientCot = ctxNhom.createLinearGradient(0, 200, 0, 0);
                    gradientCot.addColorStop(0, '#1768D8');
                    gradientCot.addColorStop(1, '#5DB2FF');

                    const duLieuNhomData = <?= json_encode($theoNhom['data'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    const maxVal = Math.max(...duLieuNhomData, 10);

                    new Chart(ctxNhom, {
                        type: 'bar',
                        data: {
                            labels: <?= json_encode($theoNhom['labels'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            datasets: [{
                                data: duLieuNhomData,
                                backgroundColor: gradientCot,
                                borderRadius: 4,
                                maxBarThickness: 42
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                duration: thoiGianHoatAnh
                            },
                            layout: {
                                padding: {
                                    top: 16
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F2747',
                                    padding: 8,
                                    cornerRadius: 6
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    suggestedMax: maxVal + 5,
                                    grid: {
                                        color: '#EEF2F8'
                                    },
                                    ticks: {
                                        precision: 0,
                                        color: '#5B6676'
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        color: '#5B6676'
                                    }
                                }
                            }
                        },
                        plugins: [pluginSoDauCot]
                    });
                }

                // 3. Biểu đồ Doughnut: Tình trạng tài sản (cho Nhân viên & Quản lý)
                const elTt = document.getElementById('chartDashboardTinhTrang');
                if (elTt) {
                    new Chart(elTt.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: ['Có thể mượn', 'Đang mượn', 'Trạng thái khác'],
                            datasets: [{
                                data: [
                                    <?= (int)$soLieu['co_the_muon'] ?>,
                                    <?= (int)$soLieu['dang_muon'] ?>,
                                    <?= (int)$soLieu['khac'] ?>
                                ],
                                backgroundColor: ['#1768D8', '#3FDAD3', '#B4BBC6'],
                                borderWidth: 2,
                                borderColor: '#FFFFFF'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                duration: thoiGianHoatAnh
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F2747',
                                    padding: 8,
                                    cornerRadius: 6
                                }
                            },
                            cutout: '70%'
                        }
                    });
                }

                // 4. Biểu đồ đường trải dài 14 ngày gần nhất cho Nhân viên & Quản lý
                const elNv14 = document.getElementById('chartNvChuoi14Ngay');
                if (elNv14) {
                    const ctxNv14 = elNv14.getContext('2d');
                    const gradNvMuon = ctxNv14.createLinearGradient(0, 0, 0, 250);
                    gradNvMuon.addColorStop(0, 'rgba(23, 104, 216, 0.20)');
                    gradNvMuon.addColorStop(1, 'rgba(23, 104, 216, 0.0)');

                    new Chart(ctxNv14, {
                        type: 'line',
                        data: {
                            labels: <?= json_encode($nv14['labels'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            datasets: [{
                                    label: 'Lượt mượn',
                                    data: <?= json_encode($nv14['muon'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    borderColor: '#1768D8',
                                    backgroundColor: gradNvMuon,
                                    borderWidth: 2.5,
                                    pointBackgroundColor: '#1768D8',
                                    pointRadius: 4,
                                    pointHoverRadius: 6,
                                    fill: true,
                                    tension: 0.35
                                },
                                {
                                    label: 'Lượt trả',
                                    data: <?= json_encode($nv14['tra'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    borderColor: '#2CD3CF',
                                    backgroundColor: 'transparent',
                                    borderWidth: 2.5,
                                    pointBackgroundColor: '#2CD3CF',
                                    pointRadius: 3.5,
                                    pointHoverRadius: 5.5,
                                    fill: false,
                                    tension: 0.35
                                },
                                {
                                    label: 'Sự cố phát sinh',
                                    data: <?= json_encode($nv14['su_co'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    borderColor: '#F04438',
                                    backgroundColor: 'transparent',
                                    borderWidth: 2,
                                    borderDash: [5, 4],
                                    pointBackgroundColor: '#F04438',
                                    pointRadius: 3,
                                    pointHoverRadius: 5,
                                    fill: false,
                                    tension: 0.35
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                mode: 'index',
                                intersect: false
                            },
                            animation: {
                                duration: thoiGianHoatAnh
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F2747',
                                    padding: 10,
                                    cornerRadius: 6
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: {
                                        color: '#EEF2F8'
                                    },
                                    ticks: {
                                        precision: 0,
                                        color: '#5B6676'
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        color: '#5B6676'
                                    }
                                }
                            }
                        }
                    });
                }
            <?php endif; ?>
        });
    </script>

<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>