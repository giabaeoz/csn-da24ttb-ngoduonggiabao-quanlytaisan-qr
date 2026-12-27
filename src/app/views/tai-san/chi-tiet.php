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
 * @var list<array<string, mixed>> $lichSuDieuChuyen
 * @var list<array<string, mixed>> $danhSachSuCo
 */

$tieuDeTrang = 'Chi tiết thiết bị: ' . ($taiSan['ma_tai_san'] ?? '');
require dirname(__DIR__) . '/layout/dau-trang.php';

$urlAnh = !empty($taiSan['hinh_anh']) ? tai_san_lay_url_anh($taiSan['hinh_anh']) : null;
$vtChiTiet = tai_san_thong_tin_vi_tri($taiSan);
$lichSuMuon = $lichSuMuon ?? [];
$lichSuDieuChuyen = $lichSuDieuChuyen ?? [];
$danhSachSuCo = $danhSachSuCo ?? [];
?>

<div class="thanh-cong-cu-trang">
    <div>
        <h1 class="tieu-de-trang mb-0">Chi tiết thiết bị: <?= e($taiSan['ma_tai_san']) ?></h1>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?php $tuPhieuMuonId = doc_so_nguyen('tu_phieu_muon', 0, $_GET); ?>
        <?php if ($tuPhieuMuonId > 0): ?>
            <a href="<?= url('muon-tra/chi-tiet.php?id=' . $tuPhieuMuonId) ?>" class="btn btn-phu">
                <?= icon('arrow-left', 'bieu-tuong-sm') ?>
                <span>Trở về phiếu mượn</span>
            </a>
        <?php endif; ?>
        <a href="<?= e(url_quay_lai('tai-san/index.php')) ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại</span>
        </a>
    </div>
</div>

<div class="ct-thiet-bi-the mb-4" id="khungChiTietThietBi">
    <!-- Đầu thẻ: Mã + Tên thiết bị, Nhãn trạng thái & tình trạng -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="ct-hop-icon-lon">
                <?= icon('package', 'bieu-tuong') ?>
            </div>
            <div class="min-w-0">
                <div class="text-primary fw-semibold text-uppercase mb-1" style="font-size: 12px; letter-spacing: 0.03em;">
                    <?= e($taiSan['ma_tai_san']) ?> &middot; <?= e($taiSan['ten_loai']) ?>
                </div>
                <h2 class="h4 fw-bold text-dark mb-0 text-truncate"><?= e($taiSan['ten_tai_san']) ?></h2>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($taiSan['trang_thai'] === 'SAN_SANG'): ?>
                <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">
                    <span style="display:inline-block; width:7px; height:7px; border-radius:50%; background:currentColor;"></span>
                    <span>Sẵn sàng</span>
                </span>
            <?php elseif ($taiSan['trang_thai'] === 'DANG_MUON'): ?>
                <span class="huy-hieu-tt huy-hieu-tt-chinh">
                    <span style="display:inline-block; width:7px; height:7px; border-radius:50%; background:currentColor;"></span>
                    <span>Đang mượn</span>
                </span>
            <?php elseif ($taiSan['trang_thai'] === 'BAO_TRI'): ?>
                <span class="huy-hieu-tt huy-hieu-tt-canh-bao">
                    <span style="display:inline-block; width:7px; height:7px; border-radius:50%; background:currentColor;"></span>
                    <span>Bảo trì</span>
                </span>
            <?php else: ?>
                <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">
                    <span style="display:inline-block; width:7px; height:7px; border-radius:50%; background:currentColor;"></span>
                    <span>Ngừng sử dụng</span>
                </span>
            <?php endif; ?>

            <?php if ($taiSan['tinh_trang'] === 'TOT'): ?>
                <span class="huy-hieu huy-hieu-chinh">Tình trạng: Tốt</span>
            <?php elseif ($taiSan['tinh_trang'] === 'MAT'): ?>
                <span class="huy-hieu huy-hieu-nguy-hiem">Tình trạng: Mất</span>
            <?php else: ?>
                <span class="huy-hieu huy-hieu-nguy-hiem">Tình trạng: Hư hỏng</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Thanh Tab gạch chân -->
    <div class="ct-tab-nav" role="tablist">
        <button type="button" class="ct-tab-btn active" data-ct-tab="tong-quan" role="tab" aria-selected="true">
            <span>Tổng quan</span>
        </button>
        <button type="button" class="ct-tab-btn" data-ct-tab="muon-tra" role="tab" aria-selected="false">
            <span>Lịch sử mượn trả</span>
            <span class="ct-tab-dem"><?= count($lichSuMuon) ?></span>
        </button>
        <button type="button" class="ct-tab-btn" data-ct-tab="dieu-chuyen" role="tab" aria-selected="false">
            <span>Lịch sử điều chuyển</span>
            <?php if (count($lichSuDieuChuyen) > 0): ?>
                <span class="ct-tab-dem"><?= count($lichSuDieuChuyen) ?></span>
            <?php endif; ?>
        </button>
        <button type="button" class="ct-tab-btn" data-ct-tab="bao-tri" role="tab" aria-selected="false">
            <span>Lịch sử bảo trì</span>
            <?php if (count($danhSachSuCo) > 0): ?>
                <span class="ct-tab-dem"><?= count($danhSachSuCo) ?></span>
            <?php endif; ?>
        </button>
    </div>

    <!-- TAB 1: TỔNG QUAN -->
    <div class="ct-tab-pane" data-ct-pane="tong-quan">
        <div class="ct-luoi-thiet-bi">
            <!-- Cột trái: Ảnh thiết bị lớn + Tem QR + Tác vụ -->
            <div class="ct-cot-media">
                <?php if ($urlAnh): ?>
                    <a href="<?= e($urlAnh) ?>" target="_blank" class="ct-anh-lon" title="Bấm xem ảnh kích thước gốc">
                        <img src="<?= e($urlAnh) ?>" alt="<?= e($taiSan['ten_tai_san']) ?>">
                        <span class="ct-anh-lon-nhan">Xem ảnh gốc</span>
                    </a>
                <?php else: ?>
                    <div class="ct-anh-lon flex-column gap-2 text-muted">
                        <?= icon('package', 'bieu-tuong-lg') ?>
                        <span class="small">Chưa có hình ảnh thiết bị</span>
                    </div>
                <?php endif; ?>

                <div class="ct-qr-ngang">
                    <div class="ct-qr-ngang-ma">
                        <div id="qrcode" data-qr="<?= e($taiSan['ma_tai_san']) ?>" data-qr-size="96" class="d-inline-block"></div>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small mb-1">Tem QR tài sản</div>
                        <div class="fw-bold text-primary fs-6 mb-1"><?= e($taiSan['ma_tai_san']) ?></div>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <?php if (co_quyen('quan_ly_tai_san')): ?>
                        <a href="<?= url('tai-san/sua.php?id=' . (int)$taiSan['id']) ?>" class="btn btn-chinh w-100 justify-content-center">
                            <?= icon('pencil', 'bieu-tuong-sm') ?>
                            <span>Chỉnh sửa thông tin</span>
                        </a>
                    <?php endif; ?>

                    <div class="d-flex gap-2">
                        <a href="<?= url('tai-san/in-qr.php?id=' . (int)$taiSan['id']) ?>" class="btn btn-phu flex-fill justify-content-center" target="_blank">
                            <?= icon('printer', 'bieu-tuong-sm') ?>
                            <span>In tem QR</span>
                        </a>

                        <?php if (co_quyen('tao_dieu_chuyen')): ?>
                            <a href="<?= url('dieu-chuyen/them.php') ?>" class="btn btn-phu flex-fill justify-content-center">
                                <?= icon('arrow-left-right', 'bieu-tuong-sm') ?>
                                <span>Điều chuyển</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Cột phải: Vị trí + Thông số kỹ thuật gọn 3 cột -->
            <div class="ct-cot-trai">
                <div class="ct-vi-tri-box">
                    <div class="ct-vi-tri-icon">
                        <?= icon('map-pin', 'bieu-tuong') ?>
                    </div>
                    <div>
                        <div class="text-muted small" style="font-size: 12px;">Vị trí hiện tại</div>
                        <div class="fw-bold text-dark">
                            <?php if ($vtChiTiet['la_dang_muon']): ?>
                                Đang mượn tại <?= e($vtChiTiet['ten_hien_thi']) ?>
                            <?php elseif ($vtChiTiet['la_co_dinh']): ?>
                                Cố định tại <?= e($vtChiTiet['ten_hien_thi']) ?>
                            <?php else: ?>
                                Đang lưu tại <?= e($vtChiTiet['ten_hien_thi']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="ct-luoi-thong-so-3">
                    <div class="ct-o-thong-tin">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('layers', 'bieu-tuong-sm text-primary') ?>
                            <span>Nhóm / Chủng loại</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri">
                            <?= e($taiSan['ten_loai']) ?> (<?= e($taiSan['ma_loai']) ?>)
                        </div>
                    </div>

                    <div class="ct-o-thong-tin">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('building', 'bieu-tuong-sm text-primary') ?>
                            <span>Hãng sản xuất</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri">
                            <?= e($taiSan['hang_san_xuat'] ?: 'Chưa cập nhật') ?>
                        </div>
                    </div>

                    <div class="ct-o-thong-tin">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('wrench', 'bieu-tuong-sm text-primary') ?>
                            <span>Model kỹ thuật</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri">
                            <?= e($taiSan['model'] ?: 'Chưa cập nhật') ?>
                        </div>
                    </div>

                    <div class="ct-o-thong-tin">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('calendar', 'bieu-tuong-sm text-primary') ?>
                            <span>Ngày đưa vào sử dụng</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri">
                            <?= dinh_dang_ngay($taiSan['ngay_dua_vao_su_dung']) ?>
                        </div>
                    </div>

                    <div class="ct-o-thong-tin">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('home', 'bieu-tuong-sm text-primary') ?>
                            <span>Phòng trực quản lý</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri">
                            <?= e($taiSan['ten_phong_truc']) ?>
                        </div>
                    </div>

                    <div class="ct-o-thong-tin">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('layers', 'bieu-tuong-sm text-primary') ?>
                            <span>Phạm vi tương thích</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri">
                            <?= e(TEN_PHAM_VI_TUONG_THICH[$taiSan['pham_vi_tuong_thich']] ?? $taiSan['pham_vi_tuong_thich']) ?>
                        </div>
                    </div>
                </div>

                <div class="ct-luoi-phu-2">
                    <div class="ct-o-thong-tin">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('map-pin', 'bieu-tuong-sm text-primary') ?>
                            <span>Nhãn kệ tủ xếp đặt</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri">
                            <?php if (!empty($taiSan['ma_phong_phu_hop'])): ?>
                                Phòng <?= e($taiSan['ma_phong_phu_hop']) ?>
                            <?php else: ?>
                                Linh hoạt theo phân loại
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="ct-o-thong-tin">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('info', 'bieu-tuong-sm text-primary') ?>
                            <span>Mô tả / phụ kiện</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri fw-medium">
                            <?= nl2br(e($taiSan['mo_ta'] ?: 'Không có ghi chú thêm.')) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: LỊCH SỬ MƯỢN TRẢ ĐẦY ĐỦ -->
    <div class="ct-tab-pane d-none" data-ct-pane="muon-tra">
        <div class="border rounded-3 overflow-hidden">
            <div class="table-responsive">
                <table class="ct-bang-gan-day">
                    <thead>
                        <tr>
                            <th>Mã phiếu</th>
                            <th>Người mượn</th>
                            <th>Phòng</th>
                            <th>Mượn / Hạn</th>
                            <th>Đã trả</th>
                            <th class="text-end">Tình trạng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lichSuMuon)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Chưa có lượt mượn nào được ghi nhận cho thiết bị này.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($lichSuMuon as $muon): ?>
                                <tr>
                                    <td class="fw-semibold text-primary text-nowrap">
                                        <a href="<?= url('muon-tra/chi-tiet.php?id=' . (int)($muon['phieu_muon_id'] ?? 0) . '&quay_lai=' . urlencode(url('tai-san/chi-tiet.php?id=' . (int)($taiSan['id'] ?? 0)))) ?>" class="text-primary text-decoration-none">
                                            <?= e($muon['ma_phieu']) ?>
                                        </a>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold text-dark"><?= e($muon['ten_nguoi_muon']) ?></div>
                                        <div class="text-muted small"><?= e($muon['ma_so_truong']) ?></div>
                                    </td>
                                    <td class="fw-medium text-dark text-nowrap"><?= e($muon['ma_phong_hoc']) ?></td>
                                    <td class="text-nowrap">
                                        <div class="text-dark"><?= dinh_dang_ngay_gio($muon['thoi_gian_muon']) ?></div>
                                        <div class="text-muted small">Hạn <?= dinh_dang_ngay_gio($muon['han_tra']) ?></div>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ($muon['thoi_gian_tra'] !== null): ?>
                                            <span class="text-success fw-semibold"><?= dinh_dang_ngay_gio($muon['thoi_gian_tra']) ?></span>
                                        <?php else: ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Đang mượn</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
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

    <!-- TAB 3: LỊCH SỬ ĐIỀU CHUYỂN -->
    <div class="ct-tab-pane d-none" data-ct-pane="dieu-chuyen">
        <div class="border rounded-3 overflow-hidden">
            <div class="table-responsive">
                <table class="ct-bang-gan-day">
                    <thead>
                        <tr>
                            <th>Mã phiếu</th>
                            <th>Thời gian</th>
                            <th>Phòng đi &rarr; Phòng đến</th>
                            <th>Lý do</th>
                            <th>Người thực hiện</th>
                            <th class="text-end">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lichSuDieuChuyen)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Thiết bị này chưa có lượt điều chuyển nào.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($lichSuDieuChuyen as $dc): ?>
                                <tr>
                                    <td class="fw-semibold text-primary text-nowrap"><?= e($dc['ma_dieu_chuyen']) ?></td>
                                    <td class="text-nowrap"><?= dinh_dang_ngay_gio($dc['thoi_gian_dieu_chuyen']) ?></td>
                                    <td class="text-nowrap">
                                        <?= e($dc['ma_phong_di'] ?: 'Kho') ?> &rarr; <strong><?= e($dc['ma_phong_den'] ?: '-') ?></strong>
                                    </td>
                                    <td><?= e($dc['ly_do'] ?: '-') ?></td>
                                    <td class="text-nowrap"><?= e($dc['ten_nhan_vien_lap'] ?: '-') ?></td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= url('dieu-chuyen/chi-tiet.php?id=' . (int)$dc['id'] . '&quay_lai=' . urlencode(url('tai-san/chi-tiet.php?id=' . (int)($taiSan['id'] ?? 0)))) ?>" class="btn-vien-thuoc">Chi tiết</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 4: LỊCH SỬ BẢO TRÌ / SỰ CỐ -->
    <div class="ct-tab-pane d-none" data-ct-pane="bao-tri">
        <div class="border rounded-3 overflow-hidden">
            <div class="table-responsive">
                <table class="ct-bang-gan-day">
                    <thead>
                        <tr>
                            <th>Mã sự cố</th>
                            <th>Phân loại</th>
                            <th>Thời gian phát hiện</th>
                            <th>Mô tả</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($danhSachSuCo)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Thiết bị này chưa phát sinh sự cố hoặc bảo trì nào.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($danhSachSuCo as $sc): ?>
                                <tr>
                                    <td class="fw-semibold text-primary text-nowrap"><?= e($sc['ma_su_co']) ?></td>
                                    <td class="text-nowrap">
                                        <?php if ($sc['loai_su_co'] === 'HU_HONG'): ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Hư hỏng</span>
                                        <?php elseif ($sc['loai_su_co'] === 'MAT'): ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Mất mát</span>
                                        <?php else: ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Sai vị trí</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap"><?= dinh_dang_ngay_gio($sc['thoi_gian_phat_hien']) ?></td>
                                    <td><?= e($sc['mo_ta']) ?></td>
                                    <td class="text-nowrap">
                                        <?php if ($sc['trang_thai'] === 'DA_XU_LY'): ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">Đã xử lý</span>
                                        <?php elseif ($sc['trang_thai'] === 'DANG_XU_LY'): ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Đang xử lý</span>
                                        <?php else: ?>
                                            <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Chưa xử lý</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= url('su-co/chi-tiet.php?id=' . (int)$sc['id'] . '&quay_lai=' . urlencode(url('tai-san/chi-tiet.php?id=' . (int)($taiSan['id'] ?? 0)))) ?>" class="btn-vien-thuoc">Chi tiết</a>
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

<script src="<?= url('assets/vendor/qrcode/qrcode.js') ?>"></script>
<script src="<?= url('assets/vendor/qrcode/qrcode_UTF8.js') ?>"></script>
<script src="<?= url('assets/js/qr-tao.js') ?>"></script>
<script>
    (function() {
        function khoiTaoChiTietThietBi() {
            var khung = document.getElementById('khungChiTietThietBi');
            if (!khung) return;

            // Vẽ mã QR
            var elQr = khung.querySelector('#qrcode');
            if (elQr && typeof taoMaQr === 'function' && !elQr.hasChildNodes()) {
                var qrSize = parseInt(elQr.getAttribute('data-qr-size') || '96', 10);
                taoMaQr('qrcode', <?= json_encode($taiSan['ma_tai_san']) ?>, {
                    size: qrSize,
                    level: 'M'
                });
            }

            // Chuyển đổi 4 tab
            function kichHoatTab(tenTab) {
                khung.querySelectorAll('.ct-tab-btn').forEach(function(btn) {
                    var laTab = btn.getAttribute('data-ct-tab') === tenTab;
                    btn.classList.toggle('active', laTab);
                    btn.setAttribute('aria-selected', laTab ? 'true' : 'false');
                });
                khung.querySelectorAll('.ct-tab-pane').forEach(function(pane) {
                    pane.classList.toggle('d-none', pane.getAttribute('data-ct-pane') !== tenTab);
                });
            }

            khung.querySelectorAll('.ct-tab-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    kichHoatTab(btn.getAttribute('data-ct-tab'));
                });
            });

            khung.querySelectorAll('[data-ct-mo-tab]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    kichHoatTab(btn.getAttribute('data-ct-mo-tab'));
                });
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', khoiTaoChiTietThietBi);
        } else {
            khoiTaoChiTietThietBi();
        }
    })();
</script>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>