<?php

/**
 * Giao diện Xuất Báo cáo Thống kê kiểu Văn bản hành chính (Times New Roman chuẩn A4).
 * Hỗ trợ hiển thị trên web, In / Lưu PDF và xuất file Word (.doc).
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, mixed> $baoCao
 * @var bool $cheDoXuatWord
 * @var bool $laQuanTriHoacQuanLy
 * @var list<array<string, mixed>> $danhSachPhongTruc
 * @var int|null $phongTrucId
 * @var string $kyBaoCao
 * @var string $giaTriTuan
 * @var int $thangChon
 * @var int $quyChon
 * @var int $namChon
 * @var int $namHienTai
 */

$ht = $baoCao['hien_trang_ts'];
$mt = $baoCao['muon_tra'];
$dc = $baoCao['dieu_chuyen'];
$kk = $baoCao['kiem_ke'];
$sc = $baoCao['su_co'];

$tongDaTra = (int)($mt['da_tra'] ?? 0);
$traDungHan = (int)($mt['tra_dung_han'] ?? 0);
$tyLeDungHan = $tongDaTra > 0 ? round(($traDungHan / $tongDaTra) * 100, 1) : 100.0;
$soSuCoTon = (int)($sc['chua_xu_ly'] ?? 0) + (int)($sc['dang_xu_ly'] ?? 0);

$tenLoaiSuCo = [
    'HU_HONG'    => 'Hư hỏng',
    'MAT'        => 'Mất thiết bị',
    'SAI_VI_TRI' => 'Sai vị trí',
];
$tenTtSuCo = [
    'CHUA_XU_LY' => 'Chưa xử lý',
    'DANG_XU_LY' => 'Đang xử lý',
    'DA_XU_LY'   => 'Đã xử lý',
];

$taoNoiDungVanBan = static function () use ($baoCao, $ht, $mt, $dc, $kk, $sc, $tongDaTra, $tyLeDungHan, $soSuCoTon, $tenLoaiSuCo, $tenTtSuCo): string {
    ob_start();
?>
    <div class="bien-ban-hanh-chinh" id="khungBienBanIn">
        <div class="bb-quoc-hieu">
            <div class="bb-cot-trai">
                <div class="bb-co-quan">BAN QUẢN LÝ THIẾT BỊ VÀ TÀI SẢN</div>
                <div class="bb-don-vi"><?= e(mb_strtoupper((string)$baoCao['don_vi'], 'UTF-8')) ?></div>
                <div class="bb-gach-ngan"></div>
                <div class="bb-so-hieu">Số: <?= e($baoCao['ma_so_ky']) ?>/BC-<?= e($baoCao['ma_don_vi']) ?></div>
            </div>
            <div class="bb-cot-phai">
                <div class="bb-quoc-hieu-chinh">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                <div class="bb-tieu-ngu">Độc lập - Tự do - Hạnh phúc</div>
                <div class="bb-gach-tieu-ngu"></div>
                <div class="bb-ngay-thang">Vĩnh Long, <?= e($baoCao['ngay_lap_str']) ?></div>
            </div>
        </div>

        <div class="bb-tieu-de-van-ban">
            <h2>BÁO CÁO THỐNG KÊ TÌNH HÌNH QUẢN LÝ, MƯỢN - TRẢ VÀ KIỂM KÊ TÀI SẢN</h2>
            <div class="bb-phu-de">Kỳ báo cáo: <?= e($baoCao['ten_ky']) ?> (Từ ngày <?= e($baoCao['tu_ngay']) ?> đến ngày <?= e($baoCao['den_ngay']) ?>)</div>
        </div>

        <div class="bb-thong-tin-chung">
            <div class="bb-dong-thong-tin">
                <span class="bb-nhan">Đơn vị báo cáo:</span>
                <span><?= e($baoCao['don_vi']) ?></span>
            </div>
            <div class="bb-dong-thong-tin">
                <span class="bb-nhan">Thời gian thống kê:</span>
                <span>Từ ngày <?= e($baoCao['tu_ngay']) ?> đến hết ngày <?= e($baoCao['den_ngay']) ?></span>
            </div>
            <div class="bb-dong-thong-tin">
                <span class="bb-nhan">Người lập báo cáo:</span>
                <span><?= e($baoCao['nguoi_lap']) ?></span>
            </div>
        </div>

        <div class="bb-muc">I. TỔNG QUAN HIỆN TRẠNG TÀI SẢN, THIẾT BỊ</div>
        <div class="bb-khung-bang">
            <table class="bb-bang bb-bang-tong-hop">
                <thead>
                    <tr>
                        <th>Tổng số tài sản</th>
                        <th>Sẵn sàng (Tốt)</th>
                        <th>Đang cho mượn</th>
                        <th>Đang bảo trì</th>
                        <th>Ngừng sử dụng</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong><?= (int)($ht['tong'] ?? 0) ?></strong></td>
                        <td><strong><?= (int)($ht['san_sang'] ?? 0) ?></strong></td>
                        <td><strong><?= (int)($ht['dang_muon'] ?? 0) ?></strong></td>
                        <td><strong><?= (int)($ht['bao_tri'] ?? 0) ?></strong></td>
                        <td><strong><?= (int)($ht['ngung_su_dung'] ?? 0) ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <?php if (!empty($baoCao['co_cau_loai'])): ?>
            <div class="bb-khung-bang">
                <table class="bb-bang">
                    <thead>
                        <tr>
                            <th class="bb-c-stt">STT</th>
                            <th>Chủng loại / Nhóm thiết bị</th>
                            <th class="bb-can-giua" style="width: 90px;">Tổng số</th>
                            <th class="bb-can-giua" style="width: 95px;">Sẵn sàng</th>
                            <th class="bb-can-giua" style="width: 95px;">Đang mượn</th>
                            <th class="bb-can-giua" style="width: 115px;">Bảo trì / Ngừng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($baoCao['co_cau_loai'] as $i => $loai): ?>
                            <tr>
                                <td class="bb-can-giua"><?= $i + 1 ?></td>
                                <td><?= e($loai['ten_loai']) ?></td>
                                <td class="bb-can-giua"><strong><?= (int)$loai['tong'] ?></strong></td>
                                <td class="bb-can-giua"><?= (int)$loai['san_sang'] ?></td>
                                <td class="bb-can-giua"><?= (int)$loai['dang_muon'] ?></td>
                                <td class="bb-can-giua"><?= (int)$loai['khac'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="bb-muc">II. TÌNH HÌNH MƯỢN - TRẢ THIẾT BỊ TRONG KỲ</div>
        <div class="bb-khung-bang">
            <table class="bb-bang bb-bang-tong-hop">
                <thead>
                    <tr>
                        <th>Tổng phiếu mượn</th>
                        <th>Tổng lượt thiết bị</th>
                        <th>Đã trả đủ</th>
                        <th>Trả đúng hạn</th>
                        <th>Trả trễ hạn</th>
                        <th>Đang mượn / Quá hạn</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong><?= (int)($mt['tong_phieu'] ?? 0) ?></strong></td>
                        <td><strong><?= (int)($baoCao['tong_luot_tb'] ?? 0) ?></strong></td>
                        <td><strong><?= $tongDaTra ?></strong></td>
                        <td><strong><?= (int)($mt['tra_dung_han'] ?? 0) ?></strong></td>
                        <td><strong><?= (int)($mt['tra_tre_han'] ?? 0) ?></strong></td>
                        <td><strong><?= (int)($mt['dang_muon'] ?? 0) ?></strong> (<?= (int)($mt['qua_han_chua_tra'] ?? 0) ?> quá hạn)</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <?php if (!empty($baoCao['top_phong'])): ?>
            <div class="bb-dong-thong-tin" style="margin-bottom: 6px;">
                <span class="bb-nhan">Thống kê phòng học sử dụng thiết bị nhiều nhất trong kỳ:</span>
            </div>
            <div class="bb-khung-bang">
                <table class="bb-bang">
                    <thead>
                        <tr>
                            <th class="bb-c-stt">STT</th>
                            <th style="width: 120px;">Mã phòng</th>
                            <th>Tên phòng học</th>
                            <th class="bb-can-giua" style="width: 110px;">Số phiếu mượn</th>
                            <th class="bb-can-giua" style="width: 120px;">Số lượt thiết bị</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($baoCao['top_phong'] as $i => $ph): ?>
                            <tr>
                                <td class="bb-can-giua"><?= $i + 1 ?></td>
                                <td class="bb-ma"><?= e($ph['ma_phong']) ?></td>
                                <td><?= e($ph['ten_phong']) ?></td>
                                <td class="bb-can-giua"><strong><?= (int)$ph['so_phieu'] ?></strong></td>
                                <td class="bb-can-giua"><?= (int)$ph['so_luot_tb'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="bb-muc">III. CÔNG TÁC ĐIỀU CHUYỂN, KIỂM KÊ VÀ XỬ LÝ SỰ CỐ TRONG KỲ</div>
        <div class="bb-khung-bang">
            <table class="bb-bang">
                <thead>
                    <tr>
                        <th class="bb-c-stt">STT</th>
                        <th>Nội dung công tác</th>
                        <th class="bb-can-giua" style="width: 120px;">Số lượng</th>
                        <th>Chi tiết thực hiện</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="bb-can-giua">1</td>
                        <td><strong>Điều chuyển thiết bị</strong></td>
                        <td class="bb-can-giua"><strong><?= (int)$dc['so_phieu'] ?> phiếu</strong></td>
                        <td>Tổng cộng <?= (int)$dc['so_tb'] ?> lượt thiết bị được điều chuyển giữa các phòng học.</td>
                    </tr>
                    <tr>
                        <td class="bb-can-giua">2</td>
                        <td><strong>Kiểm kê tài sản</strong></td>
                        <td class="bb-can-giua"><strong><?= (int)($kk['tong_dot'] ?? 0) ?> đợt</strong></td>
                        <td>Đã hoàn tất: <?= (int)($kk['hoan_tat'] ?? 0) ?> đợt; Đang thực hiện: <?= (int)($kk['dang_mo'] ?? 0) ?> đợt; Đã hủy: <?= (int)($kk['da_huy'] ?? 0) ?> đợt.</td>
                    </tr>
                    <tr>
                        <td class="bb-can-giua">3</td>
                        <td><strong>Sự cố &amp; Bảo trì</strong></td>
                        <td class="bb-can-giua"><strong><?= (int)($sc['tong_sc'] ?? 0) ?> sự cố</strong></td>
                        <td>Hư hỏng: <?= (int)($sc['hu_hong'] ?? 0) ?>, Mất: <?= (int)($sc['mat'] ?? 0) ?>, Sai vị trí: <?= (int)($sc['sai_vi_tri'] ?? 0) ?> (Đã xử lý: <?= (int)($sc['da_xu_ly'] ?? 0) ?>, Đang/Chưa xử lý: <?= $soSuCoTon ?>).</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <?php if (!empty($baoCao['ds_su_co'])): ?>
            <div class="bb-dong-thong-tin" style="margin-bottom: 6px;">
                <span class="bb-nhan">Danh sách sự cố phát sinh trong kỳ:</span>
            </div>
            <div class="bb-khung-bang">
                <table class="bb-bang">
                    <thead>
                        <tr>
                            <th class="bb-c-stt">STT</th>
                            <th style="width: 130px;">Mã sự cố</th>
                            <th style="width: 90px;">Mã TS</th>
                            <th>Thiết bị &amp; Mô tả</th>
                            <th class="bb-can-giua" style="width: 95px;">Phân loại</th>
                            <th class="bb-can-giua" style="width: 95px;">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($baoCao['ds_su_co'] as $i => $item): ?>
                            <tr>
                                <td class="bb-can-giua"><?= $i + 1 ?></td>
                                <td class="bb-ma"><?= e($item['ma_su_co']) ?></td>
                                <td class="bb-ma"><?= e($item['ma_tai_san']) ?></td>
                                <td>
                                    <strong><?= e($item['ten_tai_san']) ?></strong>
                                    <?php if (!empty($item['mo_ta'])): ?>
                                        - <?= e($item['mo_ta']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="bb-can-giua"><?= e($tenLoaiSuCo[$item['loai_su_co']] ?? $item['loai_su_co']) ?></td>
                                <td class="bb-can-giua"><?= e($tenTtSuCo[$item['trang_thai']] ?? $item['trang_thai']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="bb-muc">IV. NHẬN XÉT VÀ KIẾN NGHỊ</div>
        <p class="bb-ket-luan">
            Trong <?= e(mb_strtolower($baoCao['ten_ky'], 'UTF-8')) ?> (từ <?= e($baoCao['tu_ngay']) ?> đến <?= e($baoCao['den_ngay']) ?>),
            đơn vị đã tiếp nhận và giải quyết <strong><?= (int)($mt['tong_phieu'] ?? 0) ?> phiếu mượn</strong> (<?= (int)($baoCao['tong_luot_tb'] ?? 0) ?> lượt thiết bị),
            tỷ lệ trả đúng hạn đạt <strong><?= $tyLeDungHan ?>%</strong>.
            <?php if ($soSuCoTon > 0): ?>
                Hiện còn <strong><?= $soSuCoTon ?> sự cố</strong> chưa hoàn tất xử lý và <strong><?= (int)($ht['bao_tri'] ?? 0) ?> thiết bị</strong> đang bảo trì, kiến nghị tiếp tục theo dõi, khắc phục kịp thời để đảm bảo phục vụ giảng dạy.
            <?php else: ?>
                Công tác bảo quản, kiểm kê và thu hồi thiết bị được duy trì ổn định, không phát sinh sự cố tồn đọng chưa xử lý.
            <?php endif; ?>
        </p>

        <div class="bb-chu-ky">
            <div>
                <div class="bb-chuc-danh">NGƯỜI LẬP BÁO CÁO</div>
                <div class="bb-huong-dan-ky">(Ký, ghi rõ họ tên)</div>
                <div class="bb-khoang-ky"></div>
                <div class="bb-ten-nguoi-ky"><?= e($baoCao['nguoi_lap']) ?></div>
            </div>
            <div>
                <div class="bb-chuc-danh">PHỤ TRÁCH PHÒNG TRỰC</div>
                <div class="bb-huong-dan-ky">(Ký, ghi rõ họ tên)</div>
                <div class="bb-khoang-ky"></div>
                <div class="bb-ten-nguoi-ky">........................................</div>
            </div>
            <div>
                <div class="bb-chuc-danh">BAN QUẢN LÝ THIẾT BỊ</div>
                <div class="bb-huong-dan-ky">(Ký, đóng dấu xác nhận)</div>
                <div class="bb-khoang-ky"></div>
                <div class="bb-ten-nguoi-ky">........................................</div>
            </div>
        </div>
    </div>
<?php
    return (string)ob_get_clean();
};

// Chế độ xuất tệp Microsoft Word (.doc)
if ($cheDoXuatWord):
?>
    <!DOCTYPE html>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" lang="vi">

    <head>
        <meta charset="UTF-8">
        <title>Báo cáo thống kê <?= e($baoCao['ten_ky']) ?></title>
        <style>
            @page {
                size: A4 portrait;
                margin: 18mm 18mm 18mm 22mm;
            }

            body {
                font-family: "Times New Roman", Times, serif;
                font-size: 13pt;
                line-height: 1.45;
                color: #000;
            }

            .bb-quoc-hieu {
                width: 100%;
                display: table;
                margin-bottom: 16px;
            }

            .bb-cot-trai,
            .bb-cot-phai {
                display: table-cell;
                width: 50%;
                text-align: center;
                vertical-align: top;
            }

            .bb-co-quan {
                font-size: 12pt;
                text-transform: uppercase;
            }

            .bb-don-vi {
                font-size: 12.5pt;
                font-weight: bold;
                text-transform: uppercase;
            }

            .bb-gach-ngan {
                width: 90px;
                border-bottom: 1px solid #000;
                margin: 4px auto 6px;
            }

            .bb-so-hieu {
                font-size: 12pt;
            }

            .bb-quoc-hieu-chinh {
                font-size: 12pt;
                font-weight: bold;
                text-transform: uppercase;
            }

            .bb-tieu-ngu {
                font-size: 12.5pt;
                font-weight: bold;
            }

            .bb-gach-tieu-ngu {
                width: 165px;
                border-bottom: 1px solid #000;
                margin: 4px auto 6px;
            }

            .bb-ngay-thang {
                font-size: 12pt;
                font-style: italic;
            }

            .bb-tieu-de-van-ban {
                text-align: center;
                margin: 14px 0 16px;
            }

            .bb-tieu-de-van-ban h2 {
                font-size: 15pt;
                font-weight: bold;
                margin: 0 0 4px;
            }

            .bb-phu-de {
                font-size: 12.5pt;
                font-weight: bold;
            }

            .bb-thong-tin-chung {
                margin-bottom: 12px;
            }

            .bb-dong-thong-tin {
                margin-bottom: 3px;
            }

            .bb-nhan {
                font-weight: bold;
            }

            .bb-muc {
                font-size: 13pt;
                font-weight: bold;
                text-transform: uppercase;
                margin: 14px 0 6px;
            }

            .bb-khung-bang {
                margin-bottom: 12px;
            }

            .bb-bang {
                width: 100%;
                border-collapse: collapse;
                font-size: 12pt;
            }

            .bb-bang th,
            .bb-bang td {
                border: 1px solid #000;
                padding: 5px 6px;
                vertical-align: middle;
            }

            .bb-bang th {
                font-weight: bold;
                text-align: center;
            }

            .bb-bang-tong-hop td {
                text-align: center;
            }

            .bb-can-giua {
                text-align: center;
            }

            .bb-ma {
                font-weight: bold;
                white-space: nowrap;
            }

            .bb-ket-luan {
                text-indent: 24px;
                text-align: justify;
                margin: 8px 0 18px;
            }

            .bb-chu-ky {
                width: 100%;
                display: table;
                margin-top: 20px;
            }

            .bb-chu-ky>div {
                display: table-cell;
                width: 33.33%;
                text-align: center;
                vertical-align: top;
            }

            .bb-chuc-danh {
                font-size: 12pt;
                font-weight: bold;
                text-transform: uppercase;
            }

            .bb-huong-dan-ky {
                font-size: 11.5pt;
                font-style: italic;
            }

            .bb-khoang-ky {
                height: 65px;
            }

            .bb-ten-nguoi-ky {
                font-size: 12.5pt;
                font-weight: bold;
            }
        </style>
    </head>

    <body>
        <?= $taoNoiDungVanBan() ?>
    </body>

    </html>
<?php
    return;
endif;

// Chế độ xem trực tiếp trên hệ thống
require dirname(__DIR__) . '/layout/dau-trang.php';
$urlWord = url('thong-ke/bao-cao.php?' . http_build_query(array_merge($_GET, ['xuat' => 'word'])));
?>

<div class="thanh-cong-cu-trang no-print mb-3">
    <div>
        <h1 class="tieu-de-trang mb-0">Xuất báo cáo thống kê</h1>
        <div class="mo-ta-phu">Định dạng văn bản hành chính chuẩn A4 theo tuần, tháng, quý hoặc năm</div>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= url('thong-ke/index.php') ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại thống kê</span>
        </a>
        <a href="<?= e($urlWord) ?>" class="btn btn-phu">
            <?= icon('save', 'bieu-tuong-sm') ?>
            <span>Tải Word (.doc)</span>
        </a>
        <button type="button" class="btn btn-chinh" onclick="inBienBanKiemKe('khungBienBanIn')">
            <?= icon('printer', 'bieu-tuong-sm') ?>
            <span>In / Lưu PDF</span>
        </button>
    </div>
</div>

<!-- Bộ chọn kỳ báo cáo (Tuần / Tháng / Quý / Năm) -->
<div class="the-noi-dung no-print mb-4">
    <div class="the-noi-dung-than p-3">
        <form method="GET" action="<?= url('thong-ke/bao-cao.php') ?>" class="row g-2 align-items-end" id="formChonKyBaoCao">
            <div class="col-12 col-md-3">
                <label class="form-label mb-1 small fw-semibold" for="chonKyBaoCao">Kỳ báo cáo</label>
                <select name="ky" id="chonKyBaoCao" class="form-select">
                    <option value="tuan" <?= $kyBaoCao === 'tuan' ? 'selected' : '' ?>>Theo tuần</option>
                    <option value="thang" <?= $kyBaoCao === 'thang' ? 'selected' : '' ?>>Theo tháng</option>
                    <option value="quy" <?= $kyBaoCao === 'quy' ? 'selected' : '' ?>>Theo quý</option>
                    <option value="nam" <?= $kyBaoCao === 'nam' ? 'selected' : '' ?>>Theo năm</option>
                </select>
            </div>

            <div class="col-12 col-md-3 <?= $kyBaoCao === 'tuan' ? '' : 'd-none' ?>" id="nhomChonTuan">
                <label class="form-label mb-1 small fw-semibold" for="inputChonTuan">Chọn tuần</label>
                <input type="week" name="tuan" id="inputChonTuan" class="form-control" value="<?= e($giaTriTuan) ?>">
            </div>

            <div class="col-6 col-md-2 <?= $kyBaoCao === 'thang' ? '' : 'd-none' ?>" id="nhomChonThang">
                <label class="form-label mb-1 small fw-semibold" for="chonThang">Chọn tháng</label>
                <select name="thang" id="chonThang" class="form-select">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $thangChon === $m ? 'selected' : '' ?>>Tháng <?= $m ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="col-6 col-md-2 <?= $kyBaoCao === 'quy' ? '' : 'd-none' ?>" id="nhomChonQuy">
                <label class="form-label mb-1 small fw-semibold" for="chonQuy">Chọn quý</label>
                <select name="quy" id="chonQuy" class="form-select">
                    <?php for ($q = 1; $q <= 4; $q++): ?>
                        <option value="<?= $q ?>" <?= $quyChon === $q ? 'selected' : '' ?>>Quý <?= $q ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="col-6 col-md-2 <?= $kyBaoCao !== 'tuan' ? '' : 'd-none' ?>" id="nhomChonNam">
                <label class="form-label mb-1 small fw-semibold" for="chonNam">Chọn năm</label>
                <select name="nam" id="chonNam" class="form-select">
                    <?php for ($y = $namHienTai + 1; $y >= 2022; $y--): ?>
                        <option value="<?= $y ?>" <?= $namChon === $y ? 'selected' : '' ?>>Năm <?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <?php if ($laQuanTriHoacQuanLy): ?>
                <div class="col-12 col-md-3">
                    <label class="form-label mb-1 small fw-semibold" for="chonPhongTrucBc">Phạm vi phòng trực</label>
                    <select name="phong_truc_id" id="chonPhongTrucBc" class="form-select">
                        <option value="0">Toàn hệ thống</option>
                        <?php foreach ($danhSachPhongTruc as $pt): ?>
                            <option value="<?= (int)$pt['id'] ?>" <?= $phongTrucId === (int)$pt['id'] ? 'selected' : '' ?>>
                                <?= e($pt['ten_phong_truc']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-chinh w-100">
                    <?= icon('bar-chart-3', 'bieu-tuong-sm') ?>
                    <span>Tạo báo cáo</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Bản xem trước văn bản hành chính chuẩn A4 -->
<div class="the-noi-dung mb-4">
    <div class="the-noi-dung-than p-3 p-md-4 bg-light">
        <?= $taoNoiDungVanBan() ?>
    </div>
</div>

<script>
    (function() {
        const selKy = document.getElementById('chonKyBaoCao');
        const nhomTuan = document.getElementById('nhomChonTuan');
        const nhomThang = document.getElementById('nhomChonThang');
        const nhomQuy = document.getElementById('nhomChonQuy');
        const nhomNam = document.getElementById('nhomChonNam');
        if (!selKy) return;

        function capNhatOChon() {
            const ky = selKy.value;
            if (nhomTuan) nhomTuan.classList.toggle('d-none', ky !== 'tuan');
            if (nhomThang) nhomThang.classList.toggle('d-none', ky !== 'thang');
            if (nhomQuy) nhomQuy.classList.toggle('d-none', ky !== 'quy');
            if (nhomNam) nhomNam.classList.toggle('d-none', ky === 'tuan');
        }
        selKy.addEventListener('change', capNhatOChon);
        capNhatOChon();
    })();
</script>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>