<?php
/**
 * Giao diện: Xem chi tiết báo cáo đợt kiểm kê tài sản và in biên bản kiểm kê (G8).
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, mixed> $dot
 * @var list<array<string, mixed>> $danhSachChiTiet
 */

require dirname(__DIR__) . '/layout/dau-trang.php';
$thongKe = $dot['thong_ke'];
$laHoanTat = ($dot['trang_thai'] === KIEM_KE_HOAN_TAT);
$laDaHuy = ($dot['trang_thai'] === KIEM_KE_DA_HUY);

// Lọc riêng danh sách thiết bị có chênh lệch / sự cố
$dsChenhLech = array_filter($danhSachChiTiet, function($item) {
    if ($item['ket_qua'] === 'CHUA_TIM_THAY') return true;
    if ($item['ket_qua'] === 'TIM_THAY' && $item['tinh_trang_thuc_te'] === 'HU_HONG') return true;
    if ($item['ket_qua'] === 'TIM_THAY' && $item['phong_hoc_thuc_te_id'] !== null && (int)$item['phong_hoc_thuc_te_id'] !== (int)$item['phong_hoc_so_sach_id']) return true;
    return false;
});
?>

<div class="thanh-cong-cu-trang no-print">
    <div>
        <h1 class="tieu-de-trang mb-1">Biên bản kiểm kê: <?= e($dot['ma_dot_kiem_ke']) ?></h1>
        <div class="mo-ta-phu">
            <?php if ($laHoanTat): ?>
                <span class="huy-hieu huy-hieu-thanh-cong"><?= icon('check-circle-2', 'bieu-tuong-sm') ?> Đã hoàn tất</span>
            <?php elseif ($laDaHuy): ?>
                <span class="huy-hieu huy-hieu-nguy-hiem"><?= icon('alert-circle', 'bieu-tuong-sm') ?> Đã hủy</span>
            <?php else: ?>
                <span class="huy-hieu huy-hieu-canh-bao"><?= icon('clock', 'bieu-tuong-sm') ?> Đang kiểm kê</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= e(url_quay_lai('kiem-ke/index.php')) ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại</span>
        </a>
        <?php if (!$laHoanTat && !$laDaHuy && co_quyen('thuc_hien_kiem_ke')): ?>
            <a href="<?= url('kiem-ke/thuc-hien.php?id=' . $dot['id']) ?>" class="btn btn-chinh">
                <?= icon('clipboard-check', 'bieu-tuong-sm') ?>
                <span>Bàn làm việc kiểm kê</span>
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-chinh" onclick="inBienBanKiemKe()">
            <?= icon('printer', 'bieu-tuong-sm') ?>
            <span>In biên bản</span>
        </button>
    </div>
</div>

<?php
$mocNgayBienBan = $dot['thoi_gian_ket_thuc'] ?: $dot['thoi_gian_bat_dau'];
$tsNgayBienBan = $mocNgayBienBan ? strtotime((string)$mocNgayBienBan) : time();
$ngayLapStr = sprintf(
    'ngày %s tháng %s năm %s',
    date('d', $tsNgayBienBan),
    date('m', $tsNgayBienBan),
    date('Y', $tsNgayBienBan)
);
$tongKiem = (int)$thongKe['tong_so_sach'];
$daXong = (int)$thongKe['so_tim_thay'] + (int)$thongKe['so_chua_tim_thay'] + (int)$thongKe['so_dang_muon'];
$tyLeDoiChieu = $tongKiem > 0 ? round(($daXong / $tongKiem) * 100, 1) : 100;
?>

    <div class="bien-ban-hanh-chinh" id="khungBienBanIn">
        <div class="bb-quoc-hieu">
            <div class="bb-cot-trai">
                <div class="bb-co-quan">BAN QUẢN LÝ THIẾT BỊ VÀ TÀI SẢN</div>
                <div class="bb-don-vi">PHÒNG TRỰC: <?= e($dot['ten_phong_truc']) ?></div>
                <div class="bb-gach-ngan"></div>
                <div class="bb-so-hieu">Số: <?= e($dot['ma_dot_kiem_ke']) ?>/BB-KK</div>
            </div>
            <div class="bb-cot-phai">
                <div class="bb-quoc-hieu-chinh">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                <div class="bb-tieu-ngu">Độc lập - Tự do - Hạnh phúc</div>
                <div class="bb-gach-tieu-ngu"></div>
                <div class="bb-ngay-thang">Vĩnh Long, <?= e($ngayLapStr) ?></div>
            </div>
        </div>

        <div class="bb-tieu-de-van-ban">
            <h2>BIÊN BẢN KIỂM KÊ TÀI SẢN, THIẾT BỊ</h2>
            <div class="bb-phu-de">Đợt kiểm kê: <?= e($dot['ten_dot_kiem_ke']) ?> (<?= e(nhan_loai_kiem_ke($dot['loai_kiem_ke'])) ?>)</div>
        </div>

        <div class="bb-thong-tin-chung">
            <div class="bb-dong-thong-tin">
                <span class="bb-nhan">1. Phòng trực phụ trách:</span>
                <span><?= e($dot['ten_phong_truc']) ?> (<?= e($dot['ma_phong_truc']) ?>)</span>
            </div>
            <div class="bb-dong-thong-tin">
                <span class="bb-nhan">2. Thời gian kiểm kê:</span>
                <span>Từ <?= dinh_dang_ngay_gio($dot['thoi_gian_bat_dau']) ?> đến <?= $dot['thoi_gian_ket_thuc'] ? dinh_dang_ngay_gio($dot['thoi_gian_ket_thuc']) : 'Chưa kết thúc' ?></span>
            </div>
            <div class="bb-dong-thong-tin">
                <span class="bb-nhan">3. Cán bộ lập biên bản:</span>
                <span><?= e($dot['ho_ten_nguoi_lap']) ?> (Mã NV: <?= e($dot['ma_nhan_vien_lap']) ?>)</span>
            </div>
            <div class="bb-dong-thong-tin">
                <span class="bb-nhan">4. Trạng thái biên bản:</span>
                <span>
                    <?php if ($laHoanTat): ?>
                        <strong>Đã hoàn tất chốt sổ</strong>
                    <?php elseif ($laDaHuy): ?>
                        <strong>Đã hủy</strong> (Lý do: <?= e($dot['ly_do_huy'] ?? '') ?>)
                    <?php else: ?>
                        <strong>Đang tiến hành</strong>
                    <?php endif; ?>
                </span>
            </div>
            <?php if (!empty($dot['ghi_chu'])): ?>
                <div class="bb-dong-thong-tin">
                    <span class="bb-nhan">5. Nội dung / Ghi chú:</span>
                    <span><?= e($dot['ghi_chu']) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <h3 class="bb-muc">I. TỔNG HỢP KẾT QUẢ KIỂM KÊ</h3>
        <div class="bb-khung-bang">
            <table class="bb-bang bb-bang-tong-hop">
                <thead>
                    <tr>
                        <th>Tổng sổ sách</th>
                        <th>Có mặt (Tốt)</th>
                        <th>Có mặt (Hư hỏng)</th>
                        <th>Chưa tìm thấy</th>
                        <th>Đang cho mượn</th>
                        <th>Sai vị trí</th>
                        <th>Tỷ lệ đối chiếu</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong><?= $tongKiem ?></strong></td>
                        <td><strong><?= (int)$thongKe['so_tim_thay_tot'] ?></strong></td>
                        <td><strong><?= (int)$thongKe['so_tim_thay_hong'] ?></strong></td>
                        <td><strong><?= (int)$thongKe['so_chua_tim_thay'] ?></strong></td>
                        <td><strong><?= (int)$thongKe['so_dang_muon'] ?></strong></td>
                        <td><strong><?= (int)$thongKe['so_sai_vi_tri'] ?></strong></td>
                        <td><strong><?= $tyLeDoiChieu ?>%</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h3 class="bb-muc">II. DANH MỤC THIẾT BỊ CHÊNH LỆCH, SỰ CỐ (<?= count($dsChenhLech) ?>)</h3>
        <?php if (empty($dsChenhLech)): ?>
            <p class="bb-ghi-chu-rong">Không phát hiện thiết bị chênh lệch, hư hỏng mới hoặc sai vị trí trong đợt kiểm kê.</p>
        <?php else: ?>
            <div class="bb-khung-bang">
                <table class="bb-bang">
                    <thead>
                        <tr>
                            <th class="bb-c-stt">STT</th>
                            <th class="bb-c-ma">Mã tài sản</th>
                            <th>Tên thiết bị</th>
                            <th class="bb-c-vitri">Vị trí sổ sách</th>
                            <th class="bb-c-vitri">Vị trí thực tế</th>
                            <th class="bb-c-kq">Nội dung chênh lệch</th>
                            <th>Ghi chú</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $cIdx = 1; foreach ($dsChenhLech as $item): ?>
                            <?php
                            $loaiChenhLech = '';
                            if ($item['ket_qua'] === 'CHUA_TIM_THAY') {
                                $loaiChenhLech = 'Chưa tìm thấy';
                            } elseif ($item['ket_qua'] === 'TIM_THAY' && $item['tinh_trang_thuc_te'] === 'HU_HONG') {
                                $loaiChenhLech = 'Hư hỏng mới';
                            } elseif ($item['ket_qua'] === 'TIM_THAY' && $item['phong_hoc_thuc_te_id'] !== null && (int)$item['phong_hoc_thuc_te_id'] !== (int)$item['phong_hoc_so_sach_id']) {
                                $loaiChenhLech = 'Sai vị trí phòng';
                            }
                            ?>
                            <tr>
                                <td class="bb-can-giua"><?= $cIdx++ ?></td>
                                <td class="bb-ma"><?= e($item['ma_tai_san']) ?></td>
                                <td><?= e($item['ten_tai_san']) ?></td>
                                <td class="bb-can-giua"><?= e($item['ma_phong_so_sach'] ?? 'Kho trực') ?></td>
                                <td class="bb-can-giua">
                                    <?= $item['ket_qua'] === 'CHUA_TIM_THAY' ? 'Không thấy' : e($item['ma_phong_thuc_te'] ?? 'Kho trực') ?>
                                </td>
                                <td><strong><?= $loaiChenhLech ?></strong></td>
                                <td><?= e($item['ghi_chu'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h3 class="bb-muc">III. CHI TIẾT DANH MỤC THIẾT BỊ KIỂM KÊ (<?= count($danhSachChiTiet) ?>)</h3>
        <div class="bb-khung-bang">
            <table class="bb-bang">
                <thead>
                    <tr>
                        <th class="bb-c-stt">STT</th>
                        <th class="bb-c-ma">Mã tài sản</th>
                        <th>Tên thiết bị</th>
                        <th class="bb-c-vitri">Vị trí sổ sách</th>
                        <th class="bb-c-vitri">Vị trí thực tế</th>
                        <th class="bb-c-kq">Kết quả kiểm kê</th>
                        <th>Ghi chú</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($danhSachChiTiet as $idx => $ct): ?>
                        <?php
                        if ($ct['trang_thai_so_sach'] === 'DANG_MUON') {
                            $viTriThucTe = 'Đang cho mượn';
                            $ketQuaText = 'Đang cho mượn';
                        } elseif ($ct['ket_qua'] === 'TIM_THAY') {
                            $viTriThucTe = $ct['ma_phong_thuc_te'] ?? 'Kho trực';
                            $ketQuaText = $ct['tinh_trang_thuc_te'] === 'TOT' ? 'Có mặt (Tốt)' : 'Có mặt (Hư hỏng)';
                        } elseif ($ct['ket_qua'] === 'CHUA_TIM_THAY') {
                            $viTriThucTe = 'Không thấy';
                            $ketQuaText = 'Chưa tìm thấy';
                        } else {
                            $viTriThucTe = '-';
                            $ketQuaText = 'Chưa kiểm';
                        }
                        ?>
                        <tr>
                            <td class="bb-can-giua"><?= $idx + 1 ?></td>
                            <td class="bb-ma"><?= e($ct['ma_tai_san']) ?></td>
                            <td><?= e($ct['ten_tai_san']) ?></td>
                            <td class="bb-can-giua"><?= e($ct['ma_phong_so_sach'] ?? 'Kho trực') ?></td>
                            <td class="bb-can-giua"><?= e($viTriThucTe) ?></td>
                            <td><?= e($ketQuaText) ?></td>
                            <td><?= e($ct['ghi_chu'] ?: '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="bb-ket-luan">
            Biên bản kiểm kê được lập thành 02 bản có giá trị như nhau, mỗi bên giữ 01 bản để theo dõi và đối chiếu.
        </p>

        <div class="bb-chu-ky">
            <div class="bb-cot-ky">
                <div class="bb-chuc-danh">CÁN BỘ LẬP BIÊN BẢN</div>
                <div class="bb-huong-dan-ky">(Ký, ghi rõ họ tên)</div>
                <div class="bb-khoang-ky"></div>
                <div class="bb-ten-nguoi-ky"><?= e($dot['ho_ten_nguoi_lap']) ?></div>
            </div>
            <div class="bb-cot-ky">
                <div class="bb-chuc-danh">ĐẠI DIỆN PHÒNG TRỰC</div>
                <div class="bb-huong-dan-ky">(Ký, ghi rõ họ tên)</div>
                <div class="bb-khoang-ky"></div>
                <div class="bb-ten-nguoi-ky"><?= e($dot['ten_phong_truc']) ?></div>
            </div>
            <div class="bb-cot-ky">
                <div class="bb-chuc-danh">XÁC NHẬN CỦA ĐƠN VỊ QUẢN LÝ</div>
                <div class="bb-huong-dan-ky">(Ký, ghi rõ họ tên và đóng dấu)</div>
                <div class="bb-khoang-ky"></div>
                <div class="bb-ten-nguoi-ky">&nbsp;</div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-3 mb-4 no-print" style="max-width: 920px; margin-left: auto; margin-right: auto;">
        <button type="button" class="btn btn-chinh" onclick="inBienBanKiemKe()">
            <?= icon('printer', 'bieu-tuong-sm') ?>
            <span>In biên bản</span>
        </button>
    </div>

<?php if (!empty($_GET['in'])): ?>
<script>
window.addEventListener('load', function () {
    if (typeof window.inBienBanKiemKe === 'function') {
        window.inBienBanKiemKe();
    } else {
        window.print();
    }
});
</script>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>
