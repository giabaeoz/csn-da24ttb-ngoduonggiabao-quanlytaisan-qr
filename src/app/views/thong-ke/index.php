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
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= url('thong-ke/bao-cao.php' . ($phongTrucFilter !== null ? '?phong_truc_id=' . (int)$phongTrucFilter : '')) ?>" class="btn btn-chinh">
            <?= icon('clipboard-check', 'bieu-tuong-sm') ?>
            <span>Xuất báo cáo</span>
        </a>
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

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-xanh">
                <div class="bieu-tuong-chinh"><?= icon('repeat') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiPhieuMuon ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Tổng phiếu mượn</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('repeat') ?></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-la">
                <div class="bieu-tuong-chinh"><?= icon('check-circle-2') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiDaTraDu ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Đã trả đủ</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('check-circle-2') ?></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-cam">
                <div class="bieu-tuong-chinh"><?= icon('clock') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiDangMuon ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Đang mượn</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('clock') ?></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-do">
                <div class="bieu-tuong-chinh"><?= icon('alert-triangle') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiQuaHan ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Quá hạn</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('alert-triangle') ?></div>
            </div>
        </div>
    </div>

    <div class="the-noi-dung p-3 mb-4">
        <form method="GET" action="<?= url('thong-ke/index.php') ?>">
            <input type="hidden" name="tab" value="muon-tra">
            <?php if ($phongTrucFilter !== null && in_array($nguoiDung['vai_tro'], [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true)): ?>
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

    <?php
    require_once dirname(__DIR__, 2) . '/services/sms-service.php';
    $ndTkNhac = nguoi_dung_hien_tai();
    $phongTrucNhacTk = (int)($ndTkNhac['phong_truc_id'] ?? 0);
    $hienNutNhacTk = nhac_qua_han_dang_bat() && co_quyen('nghiep_vu_muon_tra') && $phongTrucNhacTk > 0;
    ?>
    <div id="ketQuaNhacTk" class="d-none mb-3"></div>
    <div class="the-noi-dung mb-4">
        <div class="the-noi-dung-dau d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h3 class="tieu-de-khoi mb-0">Danh sách kết quả mượn - trả</h3>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if ($hienNutNhacTk): ?>
                    <div id="cauHinhNhacTk" class="d-none"
                         data-api="<?= e(url('api/gui-sms-qua-han.php')) ?>"
                         data-csrf="<?= e(csrf_token()) ?>"></div>
                    <button type="button" class="btn btn-sm btn-phu" data-nhac-tk="tat-ca">
                        <?= icon('bell', 'bieu-tuong-sm') ?>
                        <span>Nhắc tất cả quá hạn</span>
                    </button>
                <?php endif; ?>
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
                                        <div class="d-inline-flex gap-2 align-items-center text-nowrap">
                                            <?php if ($isOverdue && $hienNutNhacTk && (!isset($row['phong_truc_id']) || (int)$row['phong_truc_id'] === $phongTrucNhacTk)): ?>
                                                <button type="button" class="btn-vien-thuoc" data-nhac-tk="phieu"
                                                        data-phieu-id="<?= (int)$row['id'] ?>"
                                                        data-ma-phieu="<?= e($row['ma_phieu_muon']) ?>"
                                                        title="Gửi nhắc trả thiết bị quá hạn (SMS / Email)">
                                                    <?= icon('bell', 'bieu-tuong-sm') ?>
                                                    <span>Nhắc trả</span>
                                                </button>
                                            <?php endif; ?>
                                            <a href="<?= url('muon-tra/chi-tiet.php?id=' . (int)$row['id'] . '&quay_lai=' . urlencode((string)($_SERVER['REQUEST_URI'] ?? url('thong-ke/index.php?tab=muon-tra')))) ?>" class="btn-vien-thuoc">
                                                <span>Chi tiết</span>
                                            </a>
                                        </div>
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

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-xanh">
                <div class="bieu-tuong-chinh"><?= icon('arrow-left-right') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiDc['tong_phieu'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Tổng phiếu điều chuyển</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('arrow-left-right') ?></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-tim">
                <div class="bieu-tuong-chinh"><?= icon('package') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiDc['tong_thiet_bi'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Thiết bị đã điều chuyển</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('package') ?></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-la">
                <div class="bieu-tuong-chinh"><?= icon('building') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiDc['so_phong_den'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Phòng học tiếp nhận</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('building') ?></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-cam">
                <div class="bieu-tuong-chinh"><?= icon('calendar') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiDc['phieu_thang_nay'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Phiếu trong tháng này</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('calendar') ?></div>
            </div>
        </div>
    </div>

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
                                        <a href="<?= url('dieu-chuyen/chi-tiet.php?id=' . (int)$dc['id'] . '&quay_lai=' . urlencode((string)($_SERVER['REQUEST_URI'] ?? url('thong-ke/index.php?tab=dieu-chuyen')))) ?>" class="btn-vien-thuoc">Chi tiết</a>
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

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-xanh">
                <div class="bieu-tuong-chinh"><?= icon('clipboard-check') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiKk['tong_dot'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Tổng đợt kiểm kê</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('clipboard-check') ?></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-la">
                <div class="bieu-tuong-chinh"><?= icon('check-circle-2') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiKk['hoan_tat'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Đã hoàn tất</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('check-circle-2') ?></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-cam">
                <div class="bieu-tuong-chinh"><?= icon('clock') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiKk['dang_thuc_hien'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Đang thực hiện</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('clock') ?></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-do">
                <div class="bieu-tuong-chinh"><?= icon('alert-circle') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiKk['da_huy'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Đã hủy</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('alert-circle') ?></div>
            </div>
        </div>
    </div>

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
                                        <?php elseif (($kk['trang_thai'] ?? '') === 'DA_HUY'): ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Đã hủy</span>
                                        <?php else: ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Đang thực hiện</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end cot-thao-tac text-nowrap">
                                        <a href="<?= url('kiem-ke/chi-tiet.php?id=' . (int)$kk['id'] . '&quay_lai=' . urlencode((string)($_SERVER['REQUEST_URI'] ?? url('thong-ke/index.php?tab=kiem-ke')))) ?>" class="btn-vien-thuoc">Chi tiết</a>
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
    $laAdmin = in_array(($nguoiDung['vai_tro'] ?? ''), [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true);
    $laQuanLy = (($nguoiDung['vai_tro'] ?? '') === VAI_TRO_QUAN_LY);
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
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #0EA5E9;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#0EA5E9;"></span> Đang mượn (<?= (int)$bdPt['tong_dang_muon'] ?>)
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #EF4444;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#EF4444;"></span> Quá hạn (<?= (int)$bdPt['tong_qua_han'] ?>)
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
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #0EA5E9;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#0EA5E9;"></span> Trả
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
                <?php
                $mauPhongTrucNv = ['#1768D8', '#0EA5E9', '#6366F1', '#14B8A6', '#64748B', '#1E3A8A'];
                ?>
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center gap-2">
                            <?= icon($laQuanLy ? 'users' : 'user-cog', 'bieu-tuong-sm text-primary') ?>
                            <h2 class="tieu-de-khoi"><?= $laQuanLy ? 'Tổng nhân viên' : 'Tài khoản cán bộ' ?></h2>
                        </div>
                        <div class="mo-ta-phu chu-nho-11 mb-3">
                            <?php if ($laQuanLy): ?>
                                Hoạt động: <?= (int)($bdTk['nv_hoat_dong'] ?? 0) ?>/<?= (int)$bdTk['nhan_vien'] ?> nhân viên
                            <?php else: ?>
                                Hoạt động: <?= (int)$bdTk['dang_hoat_dong'] ?>/<?= (int)$bdTk['tong'] ?> tài khoản
                            <?php endif; ?>
                        </div>

                        <div class="khung-bieu-do-tron my-auto">
                            <canvas id="chartAdminTaiKhoan"></canvas>
                            <div class="tam-bieu-do-tron">
                                <div class="fw-bold fs-4 text-dark"><?= (int)($laQuanLy ? $bdTk['nhan_vien'] : $bdTk['tong']) ?></div>
                                <div class="mo-ta-phu"><?= $laQuanLy ? 'nhân viên' : 'tài khoản' ?></div>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2 small mt-3 pt-3 border-top">
                            <?php if ($laQuanLy): ?>
                                <?php foreach ($bdPt['labels'] as $idxPt => $maPt): ?>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="d-flex align-items-center gap-2">
                                            <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:<?= $mauPhongTrucNv[$idxPt % count($mauPhongTrucNv)] ?>;"></span>
                                            <span><?= e($bdPt['ten_day_du'][$idxPt] ?? $maPt) ?></span>
                                        </span>
                                        <span class="fw-semibold text-dark"><?= (int)($bdPt['nhan_vien'][$idxPt] ?? 0) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="d-flex align-items-center gap-2">
                                        <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span>
                                        <span>Quản trị viên</span>
                                    </span>
                                    <span class="fw-semibold text-dark"><?= (int)$bdTk['quan_tri'] ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="d-flex align-items-center gap-2">
                                        <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#0EA5E9;"></span>
                                        <span>Cán bộ quản lý</span>
                                    </span>
                                    <span class="fw-semibold text-dark"><?= (int)$bdTk['quan_ly'] ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="d-flex align-items-center gap-2">
                                        <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#6366F1;"></span>
                                        <span>Nhân viên trực phòng</span>
                                    </span>
                                    <span class="fw-semibold text-dark"><?= (int)$bdTk['nhan_vien'] ?></span>
                                </div>
                            <?php endif; ?>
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
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #1768D8;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span> Sẵn sàng
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #0EA5E9;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#0EA5E9;"></span> Đang mượn
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #0D9488;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#14B8A6;"></span> Bảo trì/Khác
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #6366F1;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#6366F1;"></span> Nhân sự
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
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#0EA5E9;"></span>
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
                                <span class="d-flex align-items-center gap-1 fw-semibold" style="color: #0EA5E9;">
                                    <span style="display:inline-block; width:18px; height:3px; border-radius:2px; background-color:#0EA5E9;"></span> Tổng trả (<?= array_sum($bd14['tong_tra']) ?>)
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
        <?php
        $nvVh = $bieuDoVanHanhNv ?? ['sc_cho_xl' => 0, 'sc_da_xl' => 0, 'kk_dang_mo' => 0, 'kk_hoan_tat' => 0, 'phieu_dc' => 0, 'tb_dc' => 0, 'kk_cuoi_buoi' => 0, 'kk_dinh_ky' => 0, 'kk_dot_xuat' => 0, 'tong_kk' => 0];
        $nvTopPh = $topPhongHocNv ?? ['labels' => [], 'data' => []];
        $nvHanTra = $tuanThuHanTraNv ?? ['dung_han' => 0, 'tra_tre' => 0, 'qua_han' => 0, 'tong' => 0, 'ty_le_dung_han' => 100.0];
        $nv14 = $chuoi14NgayNv ?? ['labels' => [], 'muon' => [], 'tra' => [], 'su_co' => []];
        ?>

        <!-- HÀNG BIỂU ĐỒ 1 (NHÂN VIÊN): TÌNH HÌNH MƯỢN - TRẢ -->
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
                                <div class="mo-ta-phu chu-nho-11">Đơn vị: phiếu mượn</div>
                            </div>
                            <div class="d-flex align-items-center gap-3 small">
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #1768D8;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span> Mượn (<?= (int)$xuHuong['tong_muon'] ?>)
                                </span>
                                <span class="d-flex align-items-center gap-1 fw-medium" style="color: #0EA5E9;">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#0EA5E9;"></span> Trả (<?= (int)$xuHuong['tong_tra'] ?>)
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
                            <?= icon('building', 'bieu-tuong-sm text-primary') ?>
                            <h2 class="tieu-de-khoi">Top 5 phòng học mượn nhiều nhất</h2>
                        </div>
                        <div class="mo-ta-phu chu-nho-11 mb-2">Đơn vị: phiếu mượn</div>
                        <div class="khung-bieu-do-220 flex-grow-1">
                            <canvas id="chartNvTopPhongHoc"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center gap-2">
                            <?= icon('check-circle-2', 'bieu-tuong-sm text-primary') ?>
                            <h2 class="tieu-de-khoi">Tuân thủ hạn trả</h2>
                        </div>
                        <div class="mo-ta-phu chu-nho-11 mb-3">Tổng <?= (int)$nvHanTra['tong'] ?> phiếu đã thống kê</div>

                        <div class="khung-bieu-do-tron my-auto">
                            <canvas id="chartNvTuanThuHanTra"></canvas>
                            <div class="tam-bieu-do-tron">
                                <div class="fw-bold fs-4 text-dark"><?= dinh_dang_phan_tram((float)$nvHanTra['ty_le_dung_han']) ?></div>
                                <div class="mo-ta-phu">đúng hạn</div>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2 small mt-3 pt-3 border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span>
                                    <span>Trả đúng hạn</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= (int)$nvHanTra['dung_han'] ?> phiếu</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#14B8A6;"></span>
                                    <span>Trả trễ hạn</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= (int)$nvHanTra['tra_tre'] ?> phiếu</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#EF4444;"></span>
                                    <span>Đang quá hạn</span>
                                </span>
                                <span class="fw-semibold text-danger"><?= (int)$nvHanTra['qua_han'] ?> phiếu</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- HÀNG BIỂU ĐỒ 2 (NHÂN VIÊN): TÀI SẢN & VẬN HÀNH PHÒNG TRỰC -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-lg-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center gap-2">
                            <?= icon('package', 'bieu-tuong-sm text-primary') ?>
                            <h2 class="tieu-de-khoi">Lượt mượn theo nhóm tài sản</h2>
                        </div>
                        <div class="mo-ta-phu chu-nho-11 mb-2">Đơn vị: lượt thiết bị</div>

                        <div class="khung-bieu-do-200 flex-grow-1">
                            <canvas id="chartDashboardNhomTaiSan"></canvas>
                        </div>
                        <div class="mo-ta-phu text-end fw-semibold chu-nho-11 mt-2">
                            Tổng: <?= (int)$theoNhom['tong'] ?> lượt mượn
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6 col-xl-5">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2 flex-wrap">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <?= icon('clipboard-check', 'bieu-tuong-sm text-primary') ?>
                                    <h2 class="tieu-de-khoi mb-0">Vận hành: Sự cố, Kiểm kê &amp; Điều chuyển</h2>
                                </div>
                                <div class="mo-ta-phu chu-nho-11">Đã điều chuyển: <?= (int)$nvVh['tb_dc'] ?> thiết bị (<?= (int)$nvVh['phieu_dc'] ?> phiếu)</div>
                            </div>
                        </div>
                        <div class="khung-bieu-do-220 flex-grow-1">
                            <canvas id="chartNvVanHanh"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-3">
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
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#0EA5E9;"></span>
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

        <!-- HÀNG BIỂU ĐỒ 3 (NHÂN VIÊN): BIỂU ĐỒ ĐƯỜNG TRẢI DÀI 14 NGÀY GẦN NHẤT -->
        <div class="row g-3 mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <?= icon('bar-chart-3', 'bieu-tuong-sm text-primary') ?>
                                    <h2 class="tieu-de-khoi mb-0">Biến động lưu lượng mượn - trả &amp; sự cố tại phòng trực (14 ngày gần nhất)</h2>
                                </div>
                                <div class="mo-ta-phu chu-nho-11">Bấm vào từng mục chú thích bên phải để ẩn hoặc hiện đường tương ứng</div>
                            </div>
                            <div class="d-flex align-items-center gap-3 small flex-wrap" id="chuThichNv14Ngay">
                                <button type="button" class="btn btn-link p-0 text-decoration-none d-flex align-items-center gap-1 fw-semibold" data-nv14-ds="0" style="color: #1768D8;">
                                    <span style="display:inline-block; width:18px; height:3px; border-radius:2px; background-color:#1768D8;"></span> Phiếu mượn (<?= array_sum($nv14['muon']) ?>)
                                </button>
                                <button type="button" class="btn btn-link p-0 text-decoration-none d-flex align-items-center gap-1 fw-semibold" data-nv14-ds="1" style="color: #0EA5E9;">
                                    <span style="display:inline-block; width:18px; height:3px; border-radius:2px; background-color:#0EA5E9;"></span> Phiếu trả (<?= array_sum($nv14['tra']) ?>)
                                </button>
                                <button type="button" class="btn btn-link p-0 text-decoration-none d-flex align-items-center gap-1 fw-semibold" data-nv14-ds="2" style="color: #EF4444;">
                                    <span style="display:inline-block; width:18px; height:3px; border-radius:2px; background-color:#EF4444;"></span> Sự cố (<?= array_sum($nv14['su_co']) ?>)
                                </button>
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
            if (typeof Chart !== 'undefined' && Chart.defaults && Chart.defaults.font) {
                Chart.defaults.font.family = '"Be Vietnam Pro", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';
            }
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
                    ctx.font = '600 12px "Be Vietnam Pro", system-ui, sans-serif';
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
                                borderColor: '#0EA5E9',
                                backgroundColor: 'transparent',
                                borderWidth: 2.5,
                                pointBackgroundColor: '#0EA5E9',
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
                                    backgroundColor: '#0EA5E9',
                                    borderRadius: 4,
                                    maxBarThickness: 24
                                },
                                {
                                    label: 'Quá hạn',
                                    data: <?= json_encode($bdPt['qua_han'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#EF4444',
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

                // A2. Biểu đồ Doughnut: Cơ cấu tài khoản cán bộ (Admin) / Nhân viên theo phòng trực (Quản lý)
                const elTk = document.getElementById('chartAdminTaiKhoan');
                if (elTk) {
                    new Chart(elTk.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            <?php if ($laQuanLy): ?>
                            labels: <?= json_encode($bdPt['ten_day_du'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            datasets: [{
                                data: <?= json_encode($bdPt['nhan_vien'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                backgroundColor: <?= json_encode($mauPhongTrucNv) ?>,
                                borderWidth: 2,
                                borderColor: '#FFFFFF'
                            }]
                            <?php else: ?>
                            labels: ['Quản trị viên', 'Cán bộ quản lý', 'Nhân viên trực phòng'],
                            datasets: [{
                                data: [
                                    <?= (int)$bdTk['quan_tri'] ?>,
                                    <?= (int)$bdTk['quan_ly'] ?>,
                                    <?= (int)$bdTk['nhan_vien'] ?>
                                ],
                                backgroundColor: ['#1768D8', '#0EA5E9', '#6366F1'],
                                borderWidth: 2,
                                borderColor: '#FFFFFF'
                            }]
                            <?php endif; ?>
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
                                    backgroundColor: '#1768D8',
                                    borderRadius: 4,
                                    maxBarThickness: 20
                                },
                                {
                                    label: 'Tài sản đang mượn',
                                    data: <?= json_encode($bdPt['ts_dang_muon'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#0EA5E9',
                                    borderRadius: 4,
                                    maxBarThickness: 20
                                },
                                {
                                    label: 'Bảo trì / Khác',
                                    data: <?= json_encode($bdPt['ts_khac'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#14B8A6',
                                    borderRadius: 4,
                                    maxBarThickness: 20
                                },
                                {
                                    label: 'Nhân sự trực',
                                    data: <?= json_encode($bdPt['nhan_vien'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    backgroundColor: '#6366F1',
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
                                backgroundColor: ['#EF4444', '#1768D8', '#14B8A6', '#0EA5E9', '#6366F1'],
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
                                backgroundColor: ['#1768D8', '#0EA5E9'],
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
                            borderColor: '#0EA5E9',
                            backgroundColor: 'transparent',
                            borderWidth: 2.5,
                            pointBackgroundColor: '#0EA5E9',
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
                                backgroundColor: ['#1768D8', '#0EA5E9', '#B4BBC6'],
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

                    const chartNv14Instance = new Chart(ctxNv14, {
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
                                    borderColor: '#0EA5E9',
                                    backgroundColor: 'transparent',
                                    borderWidth: 2.5,
                                    pointBackgroundColor: '#0EA5E9',
                                    pointRadius: 3.5,
                                    pointHoverRadius: 5.5,
                                    fill: false,
                                    tension: 0.35
                                },
                                {
                                    label: 'Sự cố phát sinh',
                                    data: <?= json_encode($nv14['su_co'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                    borderColor: '#EF4444',
                                    backgroundColor: 'transparent',
                                    borderWidth: 2,
                                    borderDash: [5, 4],
                                    pointBackgroundColor: '#EF4444',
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

                    document.querySelectorAll('#chuThichNv14Ngay [data-nv14-ds]').forEach(function(btn) {
                        btn.addEventListener('click', function() {
                            const idx = parseInt(btn.getAttribute('data-nv14-ds') || '0', 10);
                            const visible = chartNv14Instance.isDatasetVisible(idx);
                            chartNv14Instance.setDatasetVisibility(idx, !visible);
                            chartNv14Instance.update();
                            btn.style.opacity = visible ? '0.4' : '1';
                            btn.style.textDecoration = visible ? 'line-through' : 'none';
                        });
                    });
                }

                // B1. Biểu đồ cột ngang: Top 5 phòng học mượn nhiều nhất tại phòng trực
                const elNvTopPh = document.getElementById('chartNvTopPhongHoc');
                if (elNvTopPh) {
                    new Chart(elNvTopPh.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: <?= json_encode(!empty($nvTopPh['labels']) ? $nvTopPh['labels'] : ['Chưa có dữ liệu'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            datasets: [{
                                label: 'Phiếu mượn',
                                data: <?= json_encode(!empty($nvTopPh['data']) ? $nvTopPh['data'] : [0], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                                backgroundColor: ['#1768D8', '#0EA5E9', '#6366F1', '#14B8A6', '#64748B'],
                                borderRadius: 6,
                                maxBarThickness: 24
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: { duration: thoiGianHoatAnh },
                            plugins: {
                                legend: { display: false },
                                tooltip: { backgroundColor: '#0F2747', padding: 8, cornerRadius: 6 }
                            },
                            scales: {
                                x: { beginAtZero: true, grid: { color: '#EEF2F8' }, ticks: { precision: 0, color: '#5B6676' } },
                                y: { grid: { display: false }, ticks: { color: '#0F2747', font: { weight: '600' } } }
                            }
                        }
                    });
                }

                // B2. Biểu đồ tròn: Tình hình tuân thủ hạn trả tại phòng trực
                const elNvHt = document.getElementById('chartNvTuanThuHanTra');
                if (elNvHt) {
                    const htData = [<?= (int)$nvHanTra['dung_han'] ?>, <?= (int)$nvHanTra['tra_tre'] ?>, <?= (int)$nvHanTra['qua_han'] ?>];
                    const htCoDuLieu = htData.some(function(v) { return v > 0; });
                    new Chart(elNvHt.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: ['Trả đúng hạn', 'Trả trễ hạn', 'Đang quá hạn'],
                            datasets: [{
                                data: htCoDuLieu ? htData : [1, 0, 0],
                                backgroundColor: htCoDuLieu ? ['#1768D8', '#14B8A6', '#EF4444'] : ['#E2E8F0', '#E2E8F0', '#E2E8F0'],
                                borderWidth: 2,
                                borderColor: '#FFFFFF'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: { duration: thoiGianHoatAnh },
                            plugins: {
                                legend: { display: false },
                                tooltip: { enabled: htCoDuLieu, backgroundColor: '#0F2747', padding: 8, cornerRadius: 6 }
                            },
                            cutout: '70%'
                        }
                    });
                }

                // B3. Biểu đồ cột: Vận hành tại phòng trực (Sự cố, Kiểm kê & Điều chuyển)
                const elNvVh = document.getElementById('chartNvVanHanh');
                if (elNvVh) {
                    new Chart(elNvVh.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: ['Sự cố chờ XL', 'Sự cố đã XL', 'Kiểm kê mở', 'Kiểm kê xong', 'Điều chuyển'],
                            datasets: [{
                                label: 'Số lượng',
                                data: [
                                    <?= (int)$nvVh['sc_cho_xl'] ?>,
                                    <?= (int)$nvVh['sc_da_xl'] ?>,
                                    <?= (int)$nvVh['kk_dang_mo'] ?>,
                                    <?= (int)$nvVh['kk_hoan_tat'] ?>,
                                    <?= (int)$nvVh['phieu_dc'] ?>
                                ],
                                backgroundColor: ['#EF4444', '#1768D8', '#14B8A6', '#0EA5E9', '#6366F1'],
                                borderRadius: 6,
                                maxBarThickness: 38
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
            <?php endif; ?>
        });
    </script>

<?php endif; ?>

<script>
    (function () {
        if (window.__daGanNhacTk) return;
        window.__daGanNhacTk = true;
        document.addEventListener('click', async function (e) {
            const nut = e.target.closest('[data-nhac-tk]');
            if (!nut || nut.disabled) return;
            e.preventDefault();

            const cauHinh = document.getElementById('cauHinhNhacTk');
            if (!cauHinh) return;

            const laTatCa = nut.dataset.nhacTk === 'tat-ca';
            const thongDiep = laTatCa
                ? 'Gửi nhắc trả (SMS / Email đang bật) cho tất cả phiếu quá hạn của phòng trực? Mỗi lượt tối đa 20 phiếu.'
                : 'Gửi nhắc trả (SMS / Email đang bật) cho phiếu quá hạn ' + (nut.dataset.maPhieu || '') + '?';
            if (!window.confirm(thongDiep)) return;

            const nhan = nut.querySelector('span');
            const nhanCu = nhan ? nhan.textContent : '';
            nut.disabled = true;
            if (nhan) nhan.textContent = 'Đang gửi...';

            const duLieu = new FormData();
            duLieu.append('csrf_token', cauHinh.dataset.csrf || '');
            if (laTatCa) {
                duLieu.append('tat_ca', '1');
            } else {
                duLieu.append('phieu_id', nut.dataset.phieuId || '');
            }

            const hopKq = document.getElementById('ketQuaNhacTk');
            const hienKq = function (noiDung, thanhCong) {
                if (!hopKq) {
                    window.alert(noiDung);
                    return;
                }
                hopKq.className = 'alert ' + (thanhCong ? 'alert-success' : 'alert-danger') + ' mb-3';
                hopKq.textContent = noiDung;
                hopKq.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            };

            try {
                const res = await fetch(cauHinh.dataset.api, {
                    method: 'POST',
                    body: duLieu,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                let kq = null;
                try { kq = await res.json(); } catch (err) { kq = null; }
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
        });
    })();
</script>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>