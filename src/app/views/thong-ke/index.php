<?php

/**
 * Giao diện trang Tra cứu, thống kê.
 * Đã bỏ tab Biểu đồ riêng; mỗi tab nghiệp vụ (Mượn - trả, Điều chuyển, Kiểm kê)
 * đều có bộ lọc theo tuần (mặc định Tuần này) và hiển thị biểu đồ tương ứng.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var string $tab
 * @var string $tuNgay
 * @var string $denNgay
 * @var string $tuKhoa
 * @var string $trangThai
 * @var int $phongHocId
 * @var int|null $phongTrucFilter
 * @var int $tongSo
 * @var int $tongSoTrang
 * @var int $trang
 * @var int $offset
 * @var array<string, mixed> $nguoiDung
 * @var list<array<string, mixed>> $danhSachPhongHoc
 * @var list<array<string, mixed>> $danhSachPhongTruc
 * @var array<int, array{gia_tri: int, nhan: string, tu_ngay: string, den_ngay: string, dang_chon: bool}> $danhSachTuan
 * @var bool $laLocTuanTuyChon
 * @var int $tuanDangChon
 * @var int $kpiPhieuMuon
 * @var int $kpiDaTraDu
 * @var int $kpiDangMuon
 * @var int $kpiQuaHan
 * @var list<string> $chartLabels
 * @var list<int> $chartMuon
 * @var list<int> $chartTra
 * @var list<string> $loaiLabels
 * @var list<int> $loaiData
 * @var int $tongThietBiLoai
 * @var array<string, mixed> $tuanThuHanTra
 * @var list<array<string, mixed>> $danhSach
 * @var array<string, int> $kpiDc
 * @var list<string> $dcChartLabels
 * @var list<int> $dcChartPhieu
 * @var list<int> $dcChartThietBi
 * @var list<string> $dcTopPhongLabels
 * @var list<int> $dcTopPhongData
 * @var list<array<string, mixed>> $danhSachDc
 * @var array<string, int> $kpiKk
 * @var list<string> $kkChartLabels
 * @var list<int> $kkChartSoDot
 * @var array<string, mixed> $kkKetQuaDoiChieu
 * @var list<array<string, mixed>> $danhSachKk
 * @var list<array{so: string, nhan: string, mau: string, icon: string}> $theVaiTro Thẻ số liệu riêng của Quản lý / Quản trị
 * @var bool $laQuanTri
 * @var list<array<string, mixed>> $bieuDoVaiTro Biểu đồ riêng của Quản lý và tab Hệ thống, rỗng ở các trường hợp còn lại
 */

$tieuDeTrang = 'Tra cứu, thống kê';
require dirname(__DIR__) . '/layout/dau-trang.php';

$thamSoChuyenTab = [];
if (!$laLocTuanTuyChon) {
    $thamSoChuyenTab['tuan'] = $tuanDangChon;
} else {
    if ($tuNgay !== '') {
        $thamSoChuyenTab['tu_ngay'] = $tuNgay;
    }
    if ($denNgay !== '') {
        $thamSoChuyenTab['den_ngay'] = $denNgay;
    }
}
if ($phongTrucFilter !== null && in_array($nguoiDung['vai_tro'], [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true)) {
    $thamSoChuyenTab['phong_truc_id'] = (int)$phongTrucFilter;
}
$taoUrlTab = static function (string $tenTab) use ($thamSoChuyenTab): string {
    return url('thong-ke/index.php?' . http_build_query(array_merge(['tab' => $tenTab], $thamSoChuyenTab)));
};
?>

<div class="thanh-cong-cu-trang mb-3">
    <div>
        <h1 class="tieu-de-trang mb-0">Tra cứu, thống kê</h1>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <?php if ($tab !== 'he-thong'): ?>
        <a href="<?= url('thong-ke/bao-cao.php' . ($phongTrucFilter !== null ? '?phong_truc_id=' . (int)$phongTrucFilter : '')) ?>" class="btn btn-chinh">
            <?= icon('clipboard-check', 'bieu-tuong-sm') ?>
            <span>Xuất báo cáo</span>
        </a>
        <a href="<?= url('thong-ke/index.php?' . http_build_query(array_merge($_GET, ['tab' => $tab, 'xuat' => 'excel']))) ?>" class="btn btn-phu">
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

<!-- Thanh chuyển tab nghiệp vụ + Bộ lọc xem theo tuần -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="d-flex align-items-center flex-wrap gap-2">
        <?php if ($laQuanTri): ?>
            <a class="btn-tab-xanh <?= $tab === 'he-thong' ? 'active' : '' ?>" href="<?= $taoUrlTab('he-thong') ?>">
                <?= icon('layout-dashboard', 'bieu-tuong-sm') ?>
                <span>Hệ thống</span>
            </a>
        <?php endif; ?>
        <a class="btn-tab-xanh <?= $tab === 'muon-tra' ? 'active' : '' ?>" href="<?= $taoUrlTab('muon-tra') ?>">
            <?= icon('repeat', 'bieu-tuong-sm') ?>
            <span>Mượn - trả</span>
        </a>
        <a class="btn-tab-xanh <?= $tab === 'dieu-chuyen' ? 'active' : '' ?>" href="<?= $taoUrlTab('dieu-chuyen') ?>">
            <?= icon('arrow-left-right', 'bieu-tuong-sm') ?>
            <span>Điều chuyển</span>
        </a>
        <a class="btn-tab-xanh <?= $tab === 'kiem-ke' ? 'active' : '' ?>" href="<?= $taoUrlTab('kiem-ke') ?>">
            <?= icon('clipboard-check', 'bieu-tuong-sm') ?>
            <span>Kiểm kê</span>
        </a>
    </div>

    <?php if ($tab !== 'he-thong'): ?>
    <form method="GET" action="<?= url('thong-ke/index.php') ?>" class="m-0">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <?php if ($phongTrucFilter !== null && in_array($nguoiDung['vai_tro'], [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true)): ?>
            <input type="hidden" name="phong_truc_id" value="<?= (int)$phongTrucFilter ?>">
        <?php endif; ?>
        <div class="input-group">
            <span class="input-group-text bg-white border-end-0 text-primary">
                <?= icon('calendar', 'bieu-tuong-sm') ?>
            </span>
            <select name="tuan" class="form-select border-start-0 ps-1 fw-semibold text-dark" onchange="this.form.submit()" aria-label="Chọn tuần thống kê">
                <?php if (!empty($laLocTatCa)): ?>
                    <option value="tat_ca" selected>Tất cả thời gian</option>
                <?php endif; ?>
                <?php if ($laLocTuanTuyChon): ?>
                    <option value="tuy_chon" selected>
                        Tùy chọn (<?= $tuNgay !== '' ? date('d/m/Y', strtotime($tuNgay)) : '...' ?> - <?= $denNgay !== '' ? date('d/m/Y', strtotime($denNgay)) : '...' ?>)
                    </option>
                <?php endif; ?>
                <?php foreach ($danhSachTuan as $opt): ?>
                    <option value="<?= (int)$opt['gia_tri'] ?>" <?= (!$laLocTuanTuyChon && empty($laLocTatCa) && $opt['dang_chon']) ? 'selected' : '' ?>>
                        <?= e($opt['nhan']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
    <?php endif; ?>
</div>

<?php if ($tab === 'he-thong'): ?>

    <?php require __DIR__ . '/bieu-do-vai-tro.php'; ?>

<?php elseif ($tab === 'muon-tra'): ?>

    <?php if ($bieuDoVaiTro): ?>
        <?php require __DIR__ . '/bieu-do-vai-tro.php'; ?>
    <?php elseif (!$laQuanTri): ?>
    <!-- 4 THẺ KPI MƯỢN - TRẢ TRONG TUẦN -->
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

    <!-- BIỂU ĐỒ NGHIỆP VỤ MƯỢN - TRẢ -->
    <?php
    $coDuLieuMtNgay = (array_sum($chartMuon ?? []) + array_sum($chartTra ?? [])) > 0;
    $coDuLieuMtLoai = (int)($tongThietBiLoai ?? 0) > 0;
    $ht = $tuanThuHanTra ?? ['dung_han' => 0, 'tra_tre' => 0, 'qua_han' => 0, 'dang_muon' => 0, 'tong' => 0, 'ty_le_dung_han' => 100.0];
    $htChuaTra = (int)($ht['dang_muon'] ?? 0) + (int)($ht['qua_han'] ?? 0);
    $coDuLieuMtHanTra = ((int)($ht['dung_han'] ?? 0) + (int)($ht['tra_tre'] ?? 0) + $htChuaTra) > 0;
    ?>
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-5">
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <?= icon('bar-chart-3', 'bieu-tuong-sm text-primary') ?>
                                <h2 class="tieu-de-khoi mb-0">Xu hướng mượn - trả theo ngày</h2>
                            </div>
                            <div class="mo-ta-phu chu-nho-11">Đơn vị: phiếu mượn</div>
                        </div>
                        <div class="d-flex align-items-center gap-3 small">
                            <span class="d-flex align-items-center gap-1 fw-medium" style="color: var(--bd-xanh-chinh);">
                                <span style="display:inline-block; width:10px; height:10px; border-radius:2px; background-color:var(--bd-xanh-chinh);"></span> Mượn
                            </span>
                            <span class="d-flex align-items-center gap-1 fw-medium" style="color: var(--bd-xanh-sang);">
                                <span style="display:inline-block; width:10px; height:10px; border-radius:2px; background-color:var(--bd-xanh-sang);"></span> Trả
                            </span>
                        </div>
                    </div>
                    <?php if ($coDuLieuMtNgay): ?>
                        <div class="khung-bieu-do-220 flex-grow-1">
                            <canvas id="chartMtXuHuong"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="tk-bd-trong flex-grow-1">Chưa có phiếu mượn trong kỳ này</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-center gap-2">
                        <?= icon('package', 'bieu-tuong-sm text-primary') ?>
                        <h2 class="tieu-de-khoi mb-0">Lượt mượn theo loại tài sản</h2>
                    </div>
                    <div class="mo-ta-phu chu-nho-11 mb-2"><?= (int)($kpiPhieuMuon ?? 0) ?> phiếu · <?= (int)($tongThietBiLoai ?? 0) ?> thiết bị</div>
                    <?php if ($coDuLieuMtLoai): ?>
                        <div class="khung-bieu-do-220 flex-grow-1">
                            <canvas id="chartMtLoaiTaiSan"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="tk-bd-trong flex-grow-1">Chưa có phiếu mượn trong kỳ này</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-center gap-2">
                        <?= icon('check-circle-2', 'bieu-tuong-sm text-primary') ?>
                        <h2 class="tieu-de-khoi mb-0">Tuân thủ hạn trả</h2>
                    </div>
                    <div class="mo-ta-phu chu-nho-11 mb-3">Tổng <?= (int)$ht['tong'] ?> phiếu trong tuần</div>
                    <?php if ($coDuLieuMtHanTra): ?>
                        <div class="khung-bieu-do-tron my-auto">
                            <canvas id="chartMtTuanThu"></canvas>
                            <div class="tam-bieu-do-tron">
                                <div class="tk-bd-ty-le-giua"><?= dinh_dang_phan_tram((float)$ht['ty_le_dung_han']) ?></div>
                                <div class="mo-ta-phu">đúng hạn</div>
                            </div>
                        </div>
                        <div class="d-flex flex-column gap-2 small mt-3 pt-3 border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:var(--bd-xanh-chinh);"></span>
                                    <span>Trả đúng hạn</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= (int)$ht['dung_han'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:var(--bd-navy);"></span>
                                    <span>Trả trễ hạn</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= (int)$ht['tra_tre'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-flex align-items-center gap-2">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:var(--bd-slate);"></span>
                                    <span>Chưa trả</span>
                                </span>
                                <span class="fw-semibold text-dark"><?= $htChuaTra ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="tk-bd-trong flex-grow-1">Chưa có phiếu mượn trong kỳ này</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- BỘ LỌC CHI TIẾT MƯỢN - TRẢ -->
    <div class="the-noi-dung p-3 mb-4">
        <form method="GET" action="<?= url('thong-ke/index.php') ?>">
            <input type="hidden" name="tab" value="muon-tra">
            <?php if (!empty($laLocTatCa)): ?>
                <input type="hidden" name="tuan" value="tat_ca">
            <?php endif; ?>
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
                    <a href="<?= url('thong-ke/index.php?tab=muon-tra') ?>" class="btn btn-phu flex-shrink-0 px-2" title="Về tuần hiện tại" aria-label="Về tuần hiện tại">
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
    <div id="danh-sach-muon-tra" class="the-noi-dung mb-4">
        <div class="the-noi-dung-dau d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h3 class="tieu-de-khoi mb-0">Danh sách kết quả mượn - trả</h3>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if ($hienNutNhacTk): ?>
                    <div id="cauHinhNhacTk" class="d-none"
                        data-api="<?= e(url('api/gui-sms-qua-han.php')) ?>"
                        data-csrf="<?= e(csrf_token()) ?>"
                        data-kenh-sms="<?= sms_dang_bat() ? '1' : '0' ?>"
                        data-kenh-email="<?= email_dang_bat() ? '1' : '0' ?>"></div>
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
                                    Không có phiếu mượn nào trong khoảng thời gian đã chọn.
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
                                        <div class="small fw-semibold text-nowrap"><?= !empty($row['thoi_gian_muon']) ? date('d/m/Y - H:i', strtotime((string)$row['thoi_gian_muon'])) : '-' ?></div>
                                        <div class="small text-muted text-nowrap"><?= !empty($row['han_tra']) ? date('d/m/Y - H:i', strtotime((string)$row['han_tra'])) : '-' ?></div>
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
                                                    data-nguoi-muon="<?= e(trim(($row['ho_ten_nguoi_muon'] ?? '') . (!empty($row['ma_so_truong']) ? ' (' . $row['ma_so_truong'] . ')' : ''))) ?>"
                                                    data-han-tra="<?= !empty($row['han_tra']) ? e(date('d/m/Y H:i', strtotime((string)$row['han_tra']))) : '' ?>"
                                                    title="Gửi nhắc trả thiết bị quá hạn (SMS / Email)">
                                                    <?= icon('bell', 'bieu-tuong-sm') ?>
                                                    <span>Nhắc trả</span>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($row['trang_thai'] === 'DANG_MUON' && co_quyen('nghiep_vu_muon_tra')): ?>
                                                <a href="<?= url('muon-tra/tra.php?ma_phieu=' . urlencode((string)$row['ma_phieu_muon'])) ?>" class="btn-vien-thuoc">
                                                    <span>Nhận trả</span>
                                                </a>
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
                            <a href="<?= url('thong-ke/index.php?' . http_build_query(array_merge($queryBase, ['trang' => $trang - 1]))) ?>" class="btn btn-sm btn-phu">Trước</a>
                        <?php else: ?>
                            <button type="button" class="btn btn-sm btn-phu" disabled>Trước</button>
                        <?php endif; ?>

                        <?php for ($p = 1; $p <= $tongSoTrang; $p++): ?>
                            <?php if ($p === $trang): ?>
                                <span class="btn btn-sm btn-chinh"><?= $p ?></span>
                            <?php elseif ($p <= 3 || $p >= $tongSoTrang - 2 || abs($p - $trang) <= 1): ?>
                                <a href="<?= url('thong-ke/index.php?' . http_build_query(array_merge($queryBase, ['trang' => $p]))) ?>" class="btn btn-sm btn-phu"><?= $p ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($trang < $tongSoTrang): ?>
                            <a href="<?= url('thong-ke/index.php?' . http_build_query(array_merge($queryBase, ['trang' => $trang + 1]))) ?>" class="btn btn-sm btn-phu">Sau</a>
                        <?php else: ?>
                            <button type="button" class="btn btn-sm btn-phu" disabled>Sau</button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($tab === 'dieu-chuyen'): ?>

    <?php if ($bieuDoVaiTro): ?>
        <?php require __DIR__ . '/bieu-do-vai-tro.php'; ?>
    <?php elseif (!$laQuanTri): ?>
    <!-- 4 THẺ KPI ĐIỀU CHUYỂN TRONG TUẦN -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-xanh">
                <div class="bieu-tuong-chinh"><?= icon('arrow-left-right') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiDc['tong_phieu'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Phiếu điều chuyển</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('arrow-left-right') ?></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau the-kpi-tim">
                <div class="bieu-tuong-chinh"><?= icon('package') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiDc['tong_thiet_bi'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Thiết bị điều chuyển</div>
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
                <div class="bieu-tuong-chinh"><?= icon('home') ?></div>
                <div>
                    <div class="so-lieu"><?= sprintf('%02d', (int)($kpiDc['so_phong_di'] ?? 0)) ?></div>
                    <div class="nhan-so-lieu">Phòng học xuất thiết bị</div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon('home') ?></div>
            </div>
        </div>
    </div>

    <!-- BIỂU ĐỒ NGHIỆP VỤ ĐIỀU CHUYỂN -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-7">
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <?= icon('bar-chart-3', 'bieu-tuong-sm text-primary') ?>
                                <h2 class="tieu-de-khoi mb-0">Biến động điều chuyển theo ngày</h2>
                            </div>
                            <div class="mo-ta-phu chu-nho-11">Số phiếu và số thiết bị đã điều chuyển trong tuần</div>
                        </div>
                        <div class="d-flex align-items-center gap-3 small">
                            <span class="d-flex align-items-center gap-1 fw-medium" style="color: #1768D8;">
                                <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span> Phiếu (<?= array_sum($dcChartPhieu ?? []) ?>)
                            </span>
                            <span class="d-flex align-items-center gap-1 fw-medium" style="color: #6366F1;">
                                <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#6366F1;"></span> Thiết bị (<?= array_sum($dcChartThietBi ?? []) ?>)
                            </span>
                        </div>
                    </div>
                    <div class="khung-bieu-do-220 flex-grow-1">
                        <canvas id="chartDcTheoNgay"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-center gap-2">
                        <?= icon('building', 'bieu-tuong-sm text-primary') ?>
                        <h2 class="tieu-de-khoi mb-0">Top phòng học tiếp nhận thiết bị</h2>
                    </div>
                    <div class="mo-ta-phu chu-nho-11 mb-2">Đơn vị: số thiết bị tiếp nhận trong tuần</div>
                    <div class="khung-bieu-do-220 flex-grow-1">
                        <canvas id="chartDcTopPhong"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- BỘ LỌC CHI TIẾT ĐIỀU CHUYỂN -->
    <div class="the-noi-dung p-3 mb-4">
        <form method="GET" action="<?= url('thong-ke/index.php') ?>" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="dieu-chuyen">
            <?php if ($phongTrucFilter !== null && in_array($nguoiDung['vai_tro'], [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true)): ?>
                <input type="hidden" name="phong_truc_id" value="<?= (int)$phongTrucFilter ?>">
            <?php endif; ?>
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
                <a href="<?= url('thong-ke/index.php?tab=dieu-chuyen') ?>" class="btn btn-phu flex-shrink-0 px-2" title="Về tuần hiện tại" aria-label="Về tuần hiện tại">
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
                                <td colspan="7" class="text-center py-4 text-muted">Không có phiếu điều chuyển nào trong khoảng thời gian đã chọn.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($danhSachDc as $dc): ?>
                                <tr>
                                    <td class="fw-semibold text-primary text-nowrap"><?= e($dc['ma_dieu_chuyen'] ?? $dc['ma_phieu_dieu_chuyen'] ?? $dc['ma_phieu'] ?? '') ?></td>
                                    <td class="text-nowrap"><?= !empty($dc['thoi_gian_dieu_chuyen'] ?? $dc['thoi_gian_tao'] ?? $dc['ngay_tao'] ?? '') ? date('d/m/Y H:i', strtotime((string)($dc['thoi_gian_dieu_chuyen'] ?? $dc['thoi_gian_tao'] ?? $dc['ngay_tao']))) : '-' ?></td>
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

    <?php if ($bieuDoVaiTro): ?>
        <?php require __DIR__ . '/bieu-do-vai-tro.php'; ?>
    <?php elseif (!$laQuanTri): ?>
    <!-- 4 THẺ KPI KIỂM KÊ TRONG TUẦN -->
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

    <!-- BIỂU ĐỒ NGHIỆP VỤ KIỂM KÊ -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-5">
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-center gap-2">
                        <?= icon('bar-chart-3', 'bieu-tuong-sm text-primary') ?>
                        <h2 class="tieu-de-khoi mb-0">Đợt kiểm kê theo ngày</h2>
                    </div>
                    <div class="mo-ta-phu chu-nho-11 mb-2">Đơn vị: số đợt kiểm kê mở trong tuần</div>
                    <div class="khung-bieu-do-220 flex-grow-1">
                        <canvas id="chartKkTheoNgay"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-center gap-2">
                        <?= icon('clipboard-check', 'bieu-tuong-sm text-primary') ?>
                        <h2 class="tieu-de-khoi mb-0">Phân loại đợt kiểm kê</h2>
                    </div>
                    <div class="mo-ta-phu chu-nho-11 mb-2">Tổng: <?= (int)($kpiKk['tong_dot'] ?? 0) ?> đợt trong tuần</div>
                    <div class="khung-bieu-do-220 flex-grow-1">
                        <canvas id="chartKkLoaiDot"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6 col-xl-3">
            <?php $kkKq = $kkKetQuaDoiChieu ?? ['tim_thay' => 0, 'chua_tim_thay' => 0, 'chua_kiem_tra' => 0, 'tong' => 0, 'ty_le_tim_thay' => 100.0]; ?>
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-center gap-2">
                        <?= icon('pie-chart', 'bieu-tuong-sm text-primary') ?>
                        <h2 class="tieu-de-khoi mb-0">Kết quả đối chiếu</h2>
                    </div>
                    <div class="mo-ta-phu chu-nho-11 mb-3">Tổng <?= (int)$kkKq['tong'] ?> lượt tài sản kiểm kê</div>
                    <div class="khung-bieu-do-tron my-auto">
                        <canvas id="chartKkKetQua"></canvas>
                        <div class="tam-bieu-do-tron">
                            <div class="fw-bold fs-4 text-dark"><?= dinh_dang_phan_tram((float)$kkKq['ty_le_tim_thay']) ?></div>
                            <div class="mo-ta-phu">tìm thấy</div>
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-2 small mt-3 pt-3 border-top">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="d-flex align-items-center gap-2">
                                <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#1768D8;"></span>
                                <span>Tìm thấy</span>
                            </span>
                            <span class="fw-semibold text-dark"><?= (int)$kkKq['tim_thay'] ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="d-flex align-items-center gap-2">
                                <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#EF4444;"></span>
                                <span>Chưa tìm thấy</span>
                            </span>
                            <span class="fw-semibold text-danger"><?= (int)$kkKq['chua_tim_thay'] ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="d-flex align-items-center gap-2">
                                <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#B4BBC6;"></span>
                                <span>Chưa kiểm tra</span>
                            </span>
                            <span class="fw-semibold text-dark"><?= (int)$kkKq['chua_kiem_tra'] ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- BỘ LỌC CHI TIẾT KIỂM KÊ -->
    <div class="the-noi-dung p-3 mb-4">
        <form method="GET" action="<?= url('thong-ke/index.php') ?>" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="kiem-ke">
            <?php if ($phongTrucFilter !== null && in_array($nguoiDung['vai_tro'], [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true)): ?>
                <input type="hidden" name="phong_truc_id" value="<?= (int)$phongTrucFilter ?>">
            <?php endif; ?>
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
                <a href="<?= url('thong-ke/index.php?tab=kiem-ke') ?>" class="btn btn-phu flex-shrink-0 px-2" title="Về tuần hiện tại" aria-label="Về tuần hiện tại">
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
                                <td colspan="6" class="text-center py-4 text-muted">Không có đợt kiểm kê nào trong khoảng thời gian đã chọn.</td>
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

<?php endif; ?>

<?php
$duLieuBieuDoJs = [
    'tab' => $tab,
    'muonTra' => [
        'labels'     => $chartLabels ?? [],
        'muon'       => $chartMuon ?? [],
        'tra'        => $chartTra ?? [],
        'loaiLabels' => $loaiLabels ?? ['Chưa có dữ liệu'],
        'loaiData'   => $loaiData ?? [0],
        'hanTra'     => [
            (int)($tuanThuHanTra['dung_han'] ?? 0),
            (int)($tuanThuHanTra['tra_tre'] ?? 0),
            (int)($tuanThuHanTra['dang_muon'] ?? 0) + (int)($tuanThuHanTra['qua_han'] ?? 0),
        ],
    ],
    'dieuChuyen' => [
        'labels'         => $dcChartLabels ?? [],
        'phieu'          => $dcChartPhieu ?? [],
        'thietBi'        => $dcChartThietBi ?? [],
        'topPhongLabels' => $dcTopPhongLabels ?? ['Chưa có dữ liệu'],
        'topPhongData'   => $dcTopPhongData ?? [0],
    ],
    'kiemKe' => [
        'labels' => $kkChartLabels ?? [],
        'soDot'  => $kkChartSoDot ?? [],
        'loai'   => [
            (int)($kpiKk['cuoi_buoi'] ?? 0),
            (int)($kpiKk['dinh_ky'] ?? 0),
            (int)($kpiKk['dot_xuat'] ?? 0),
        ],
        'ketQua' => [
            (int)($kkKetQuaDoiChieu['tim_thay'] ?? 0),
            (int)($kkKetQuaDoiChieu['chua_tim_thay'] ?? 0),
            (int)($kkKetQuaDoiChieu['chua_kiem_tra'] ?? 0),
        ],
    ],
];
?>
<script id="duLieuBieuDoThongKe" type="application/json">
    <?= json_encode($duLieuBieuDoJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
</script>
<script src="<?= url('assets/vendor/chartjs/chart.umd.min.js') ?>"></script>
<?php if ($bieuDoVaiTro): ?>
<script src="<?= url('assets/js/bieu-do-vai-tro.js?v=' . @filemtime(dirname(__DIR__, 3) . '/assets/js/bieu-do-vai-tro.js')) ?>"></script>
<?php endif; ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Chart === 'undefined') return;
        const elDuLieu = document.getElementById('duLieuBieuDoThongKe');
        if (!elDuLieu) return;

        let cfg = null;
        try {
            cfg = JSON.parse(elDuLieu.textContent || '{}');
        } catch (err) {
            return;
        }
        if (!cfg || !cfg.tab) return;

        if (Chart.defaults && Chart.defaults.font) {
            Chart.defaults.font.family = '"Be Vietnam Pro", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';
        }
        const giamChuyenDong = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const thoiGianHoatAnh = giamChuyenDong ? 0 : 350;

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

        if (cfg.tab === 'muon-tra') {
            const mt = cfg.muonTra || {};
            const docStyle = getComputedStyle(document.documentElement);
            const layMauCss = function(tenBien, duPhong) {
                const gt = (docStyle.getPropertyValue(tenBien) || '').trim();
                return gt || duPhong;
            };
            const mauXanhChinh = layMauCss('--bd-xanh-chinh', '#1768D8');
            const mauXanhSang = layMauCss('--bd-xanh-sang', '#3E92EC');
            const mauNavy = layMauCss('--bd-navy', '#0F2747');
            const mauSlate = layMauCss('--bd-slate', '#94A3B8');
            const mauLuoi = layMauCss('--bd-luoi', '#E4EEFC');
            const mauChuTruc = layMauCss('--bd-chu-truc', '#5B6676');
            const phongChuBd = '"Be Vietnam Pro", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';

            const huyBieuDoCu = function(canvasEl) {
                if (typeof Chart.getChart === 'function') {
                    const bieuDoCu = Chart.getChart(canvasEl);
                    if (bieuDoCu) bieuDoCu.destroy();
                }
            };

            const pluginSoDauCotNgang = {
                id: 'soDauCotNgangMt',
                afterDatasetsDraw(chart) {
                    const {
                        ctx,
                        data
                    } = chart;
                    ctx.save();
                    ctx.font = '600 12px ' + phongChuBd;
                    ctx.fillStyle = mauNavy;
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'middle';
                    chart.getDatasetMeta(0).data.forEach((bar, index) => {
                        const val = data.datasets[0].data[index];
                        if (val !== undefined && val !== null && val > 0) {
                            ctx.fillText(val, bar.x + 6, bar.y);
                        }
                    });
                    ctx.restore();
                }
            };

            const elMtXh = document.getElementById('chartMtXuHuong');
            if (elMtXh) {
                huyBieuDoCu(elMtXh);
                new Chart(elMtXh.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: mt.labels || [],
                        datasets: [{
                            label: 'Mượn',
                            data: mt.muon || [],
                            backgroundColor: mauXanhChinh,
                            borderRadius: 4,
                            maxBarThickness: 22,
                            tension: 0
                        }, {
                            label: 'Trả',
                            data: mt.tra || [],
                            backgroundColor: mauXanhSang,
                            borderRadius: 4,
                            maxBarThickness: 22,
                            tension: 0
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
                                backgroundColor: mauNavy,
                                titleColor: '#FFFFFF',
                                bodyColor: '#FFFFFF',
                                padding: 8,
                                cornerRadius: 6
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: mauLuoi
                                },
                                ticks: {
                                    stepSize: 1,
                                    precision: 0,
                                    color: mauChuTruc,
                                    font: {
                                        family: phongChuBd
                                    }
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    color: mauChuTruc,
                                    font: {
                                        family: phongChuBd
                                    }
                                }
                            }
                        }
                    }
                });
            }

            const elMtLoai = document.getElementById('chartMtLoaiTaiSan');
            if (elMtLoai) {
                huyBieuDoCu(elMtLoai);
                const loaiLabelsGoc = Array.isArray(mt.loaiLabels) ? mt.loaiLabels : [];
                const loaiDataGoc = Array.isArray(mt.loaiData) ? mt.loaiData : [];
                const capLoai = loaiLabelsGoc.map(function(nhan, i) {
                    return {
                        nhan: nhan,
                        so: Number(loaiDataGoc[i] || 0)
                    };
                }).sort(function(a, b) {
                    return b.so - a.so;
                }).slice(0, 8);
                const loaiLabelsArr = capLoai.map(function(it) {
                    return it.nhan;
                });
                const loaiDataArr = capLoai.map(function(it) {
                    return it.so;
                });
                const maxLoai = Math.max(...loaiDataArr, 4);

                new Chart(elMtLoai.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: loaiLabelsArr,
                        datasets: [{
                            label: 'Lượt mượn',
                            data: loaiDataArr,
                            backgroundColor: mauXanhChinh,
                            hoverBackgroundColor: '#0F4FB5',
                            borderRadius: 4,
                            maxBarThickness: 22
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: {
                            duration: thoiGianHoatAnh
                        },
                        layout: {
                            padding: {
                                right: 28
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: mauNavy,
                                titleColor: '#FFFFFF',
                                bodyColor: '#FFFFFF',
                                padding: 8,
                                cornerRadius: 6
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                suggestedMax: maxLoai + 1,
                                grid: {
                                    color: mauLuoi
                                },
                                ticks: {
                                    stepSize: 1,
                                    precision: 0,
                                    color: mauChuTruc,
                                    font: {
                                        family: phongChuBd
                                    }
                                }
                            },
                            y: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    color: mauChuTruc,
                                    font: {
                                        size: 12,
                                        family: phongChuBd
                                    }
                                }
                            }
                        }
                    },
                    plugins: [pluginSoDauCotNgang]
                });
            }

            const elMtTt = document.getElementById('chartMtTuanThu');
            if (elMtTt) {
                huyBieuDoCu(elMtTt);
                const htData = Array.isArray(mt.hanTra) ? mt.hanTra : [0, 0, 0];
                const htCo = htData.some(function(v) {
                    return v > 0;
                });
                new Chart(elMtTt.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Trả đúng hạn', 'Trả trễ hạn', 'Chưa trả'],
                        datasets: [{
                            data: htCo ? htData : [1, 0, 0],
                            backgroundColor: htCo ? [mauXanhChinh, mauNavy, mauSlate] : [mauLuoi, mauLuoi, mauLuoi],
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
                                enabled: htCo,
                                backgroundColor: mauNavy,
                                titleColor: '#FFFFFF',
                                bodyColor: '#FFFFFF',
                                padding: 8,
                                cornerRadius: 6
                            }
                        },
                        cutout: '70%'
                    }
                });
            }
        } else if (cfg.tab === 'dieu-chuyen') {
            const dc = cfg.dieuChuyen || {};
            const elDcNgay = document.getElementById('chartDcTheoNgay');
            if (elDcNgay) {
                new Chart(elDcNgay.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: dc.labels || [],
                        datasets: [{
                            label: 'Số phiếu',
                            data: dc.phieu || [],
                            backgroundColor: '#1768D8',
                            borderRadius: 4,
                            maxBarThickness: 26
                        }, {
                            label: 'Số thiết bị',
                            data: dc.thietBi || [],
                            backgroundColor: '#6366F1',
                            borderRadius: 4,
                            maxBarThickness: 26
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
                                    color: '#5B6676'
                                }
                            }
                        }
                    }
                });
            }

            const elDcTop = document.getElementById('chartDcTopPhong');
            if (elDcTop) {
                new Chart(elDcTop.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: dc.topPhongLabels || ['Chưa có dữ liệu'],
                        datasets: [{
                            label: 'Thiết bị tiếp nhận',
                            data: dc.topPhongData || [0],
                            backgroundColor: ['#1768D8', '#0EA5E9', '#6366F1', '#14B8A6', '#64748B'],
                            borderRadius: 6,
                            maxBarThickness: 24
                        }]
                    },
                    options: {
                        indexAxis: 'y',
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
                            x: {
                                beginAtZero: true,
                                grid: {
                                    color: '#EEF2F8'
                                },
                                ticks: {
                                    precision: 0,
                                    color: '#5B6676'
                                }
                            },
                            y: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    color: '#0F2747',
                                    font: {
                                        weight: '600'
                                    }
                                }
                            }
                        }
                    }
                });
            }
        } else if (cfg.tab === 'kiem-ke') {
            const kk = cfg.kiemKe || {};
            const elKkNgay = document.getElementById('chartKkTheoNgay');
            if (elKkNgay) {
                const kkNgayData = kk.soDot || [];
                const maxKk = Math.max(...kkNgayData, 4);
                new Chart(elKkNgay.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: kk.labels || [],
                        datasets: [{
                            label: 'Số đợt kiểm kê',
                            data: kkNgayData,
                            backgroundColor: '#1768D8',
                            borderRadius: 5,
                            maxBarThickness: 32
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
                                suggestedMax: maxKk + 1,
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

            const elKkLoai = document.getElementById('chartKkLoaiDot');
            if (elKkLoai) {
                const loaiKkData = kk.loai || [0, 0, 0];
                const maxLoaiKk = Math.max(...loaiKkData, 4);
                new Chart(elKkLoai.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: ['Cuối buổi', 'Định kỳ', 'Đột xuất'],
                        datasets: [{
                            label: 'Số đợt',
                            data: loaiKkData,
                            backgroundColor: ['#1768D8', '#14B8A6', '#F59E0B'],
                            borderRadius: 6,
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
                                suggestedMax: maxLoaiKk + 1,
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

            const elKkKq = document.getElementById('chartKkKetQua');
            if (elKkKq) {
                const kqData = kk.ketQua || [0, 0, 0];
                const kqCo = kqData.some(function(v) {
                    return v > 0;
                });
                new Chart(elKkKq.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Tìm thấy', 'Chưa tìm thấy', 'Chưa kiểm tra'],
                        datasets: [{
                            data: kqCo ? kqData : [1, 0, 0],
                            backgroundColor: kqCo ? ['#1768D8', '#EF4444', '#B4BBC6'] : ['#E2E8F0', '#E2E8F0', '#E2E8F0'],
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
                                enabled: kqCo,
                                backgroundColor: '#0F2747',
                                padding: 8,
                                cornerRadius: 6
                            }
                        },
                        cutout: '70%'
                    }
                });
            }
        }
    });
</script>

<script>
    (function() {
        if (window.__daGanNhacTk) return;
        window.__daGanNhacTk = true;

        async function thucHienNhacTk(nut, cauHinh, laTatCa) {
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
            const hienKq = function(noiDung, thanhCong) {
                if (typeof window.hienThongBaoHeThong === 'function') {
                    if (hopKq) hopKq.className = 'd-none mb-3';
                    window.hienThongBaoHeThong(noiDung, thanhCong);
                    return;
                }
                if (!hopKq) {
                    window.alert(noiDung);
                    return;
                }
                hopKq.className = 'alert ' + (thanhCong ? 'alert-success' : 'alert-danger') + ' mb-3';
                hopKq.textContent = noiDung;
                hopKq.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });
            };

            try {
                const res = await fetch(cauHinh.dataset.api, {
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
            const nut = e.target.closest('[data-nhac-tk]');
            if (!nut || nut.disabled) return;
            e.preventDefault();

            const cauHinh = document.getElementById('cauHinhNhacTk');
            if (!cauHinh) return;

            const laTatCa = nut.dataset.nhacTk === 'tat-ca';
            const tuyChon = {
                laTatCa: laTatCa,
                maPhieu: nut.dataset.maPhieu || '',
                nguoiMuon: nut.dataset.nguoiMuon || '',
                hanTra: nut.dataset.hanTra || '',
                kenhSms: cauHinh.dataset.kenhSms === '1',
                kenhEmail: cauHinh.dataset.kenhEmail === '1'
            };

            if (typeof window.moModalXacNhanNhacQuaHan === 'function') {
                window.moModalXacNhanNhacQuaHan(tuyChon, function() {
                    thucHienNhacTk(nut, cauHinh, laTatCa);
                });
            } else {
                thucHienNhacTk(nut, cauHinh, laTatCa);
            }
        });
    })();
</script>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>