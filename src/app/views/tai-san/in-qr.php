<?php
/**
 * Giao diện In tem Mã QR Thiết bị (Print Template).
 * Bố cục tem chuẩn mới:
 * - Trái: Mã QR vuông lớn dễ quét.
 * - Phải: PHÒNG + Mã phòng (hoặc khung viền [DÙNG CHUNG]) -> Gạch ngang đen -> Mã TS -> Tên thiết bị -> Phòng trực · Hãng Model.
 * - Toàn bộ chữ trong tem màu đen tuyệt đối (#000000) và in đậm rõ nét cả khi xem trước lẫn in giấy.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var list<array<string, mixed>> $danhSachIn
 * @var string $tieuDeTrang
 */

require_once dirname(__DIR__) . '/partials/icon.php';

// Mặc định khởi tạo: Cỡ Vừa (24 tem/trang A4) hoặc Nhỏ gọn (36 tem/trang A4)
$soTemMoiTrangMacDinh = 36;
$cacTrangA4MacDinh = array_chunk($danhSachIn, $soTemMoiTrangMacDinh);
$tongSoTem = count($danhSachIn);
$tongSoTrangMacDinh = count($cacTrangA4MacDinh);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tieuDeTrang) ?> - QLTS QR</title>
    <link rel="stylesheet" href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/app.css?v=' . @filemtime(dirname(__DIR__, 3) . '/assets/css/app.css')) ?>">
    <style>
        /* ==========================================================================
           1. CẤU HÌNH GIAO DIỆN CHUNG & XEM TRƯỚC (PREVIEW)
           ========================================================================== */
        body {
            background-color: #E5E7EB;
            color: #000000;
            font-family: var(--bs-body-font-family);
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }

        .thanh-cong-cu-in {
            position: sticky;
            top: 0;
            z-index: 1050;
            background: #FFFFFF;
            border-bottom: 2px solid #111827;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .khu-vuc-in {
            padding: 20px 0 40px 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
        }

        /* Mô phỏng tờ giấy A4 trên màn hình (210mm x 297mm) */
        .to-giay-a4 {
            background: #FFFFFF;
            width: 210mm;
            min-height: 297mm;
            padding: 8mm 6mm;
            box-sizing: border-box;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
            border-radius: 3px;
            position: relative;
        }

        .nhan-so-trang {
            position: absolute;
            top: 2.5mm;
            right: 6mm;
            font-size: 0.72rem;
            font-weight: 700;
            color: #6B7280;
            letter-spacing: 0.05em;
        }

        /* Khung tem chung: mọi chữ trong tem đều đen tuyệt đối và in đậm */
        .khung-tem {
            box-sizing: border-box;
            background: #FFFFFF;
            border: 1px dashed #6B7280;
            border-radius: 4px;
            display: flex;
            align-items: center;
            page-break-inside: avoid;
            break-inside: avoid;
            position: relative;
            overflow: hidden;
            color: #000000 !important;
        }

        .khung-tem * {
            color: #000000 !important;
        }

        .khung-tem.khong-vien-cat {
            border: 1px solid #E5E7EB;
        }

        .tem-cot-qr {
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .khung-qr-hien-thi {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #FFFFFF;
        }

        .tem-cot-thong-tin {
            flex-grow: 1;
            min-width: 0;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow: hidden;
        }

        .tem-khoi-phong {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            border-bottom: 1.5px solid #000000;
        }

        .tem-nhan-phong {
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            line-height: 1;
        }

        .tem-so-phong {
            font-family: var(--bs-body-font-family);
            font-variant-numeric: tabular-nums;
            font-weight: 900;
            line-height: 1.08;
            letter-spacing: -0.01em;
            white-space: nowrap;
        }

        .tem-huy-hieu-dung-chung {
            display: inline-block;
            border: 1.3px solid #000000;
            border-radius: 3px;
            background: #F3F4F6;
            font-weight: 900;
            line-height: 1.1;
            letter-spacing: 0.01em;
            white-space: nowrap;
        }

        .tem-khoi-chi-tiet {
            display: flex;
            flex-direction: column;
        }

        .tem-ma-thiet-bi {
            font-family: var(--bs-body-font-family);
            font-variant-numeric: tabular-nums;
            font-weight: 900;
            line-height: 1.12;
            white-space: nowrap;
        }

        .tem-ten-thiet-bi {
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -0.015em;
            text-wrap: balance;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: normal;
            overflow-wrap: break-word;
        }

        .tem-dong-phu {
            font-weight: 700;
            line-height: 1.1;
            letter-spacing: -0.015em;
            white-space: nowrap;
            overflow: hidden;
        }

        /* ==========================================================================
           2. CẤU HÌNH CỠ NHỎ GỌN (MẶC ĐỊNH: 47mm x 26mm - 36 TEM / A4)
           ========================================================================== */
        .co-nho-gon .luoi-tem-a4 {
            display: grid;
            grid-template-columns: repeat(4, 47mm);
            grid-auto-rows: 26mm;
            gap: 3mm 2.8mm;
            justify-content: center;
        }

        .co-nho-gon .khung-tem {
            width: 47mm;
            height: 26mm;
            max-height: 26mm;
            padding: 1.4mm 1.6mm;
            gap: 1.8mm;
        }

        .co-nho-gon .tem-cot-qr,
        .co-nho-gon .khung-qr-hien-thi {
            width: 17.5mm;
            height: 17.5mm;
        }

        .co-nho-gon .tem-khoi-phong {
            padding-bottom: 0.8mm;
            margin-bottom: 0.8mm;
            gap: 0.35mm;
        }

        .co-nho-gon .tem-nhan-phong {
            font-size: 4.5pt;
        }

        .co-nho-gon .tem-so-phong {
            font-size: 9.6pt;
        }

        .co-nho-gon .tem-huy-hieu-dung-chung {
            font-size: 7pt;
            padding: 0.4mm 1.2mm;
        }

        .co-nho-gon .tem-khoi-chi-tiet {
            gap: 0.35mm;
        }

        .co-nho-gon .tem-ma-thiet-bi {
            font-size: 7pt;
        }

        .co-nho-gon .tem-ten-thiet-bi {
            font-size: 5.5pt;
        }

        .co-nho-gon .tem-dong-phu {
            font-size: 4.6pt;
        }

        /* ==========================================================================
           3. CẤU HÌNH CỠ SIÊU NHỎ (47mm x 22mm - 44 TEM / A4)
           ========================================================================== */
        .co-sieu-nho .luoi-tem-a4 {
            display: grid;
            grid-template-columns: repeat(4, 47mm);
            grid-auto-rows: 22mm;
            gap: 2.5mm 2.8mm;
            justify-content: center;
        }

        .co-sieu-nho .khung-tem {
            width: 47mm;
            height: 22mm;
            max-height: 22mm;
            padding: 1.1mm 1.4mm;
            gap: 1.5mm;
        }

        .co-sieu-nho .tem-cot-qr,
        .co-sieu-nho .khung-qr-hien-thi {
            width: 15.5mm;
            height: 15.5mm;
        }

        .co-sieu-nho .tem-khoi-phong {
            padding-bottom: 0.55mm;
            margin-bottom: 0.55mm;
            gap: 0.25mm;
            border-bottom-width: 1.2px;
        }

        .co-sieu-nho .tem-nhan-phong {
            font-size: 4.2pt;
        }

        .co-sieu-nho .tem-so-phong {
            font-size: 8.6pt;
        }

        .co-sieu-nho .tem-huy-hieu-dung-chung {
            font-size: 6.4pt;
            padding: 0.3mm 1mm;
            border-width: 1.1px;
        }

        .co-sieu-nho .tem-khoi-chi-tiet {
            gap: 0.25mm;
        }

        .co-sieu-nho .tem-ma-thiet-bi {
            font-size: 6.4pt;
        }

        .co-sieu-nho .tem-ten-thiet-bi {
            font-size: 5pt;
            -webkit-line-clamp: 1;
            white-space: nowrap;
            display: block;
        }

        .co-sieu-nho .tem-dong-phu {
            font-size: 4.3pt;
        }

        /* ==========================================================================
           4. CẤU HÌNH CỠ VỪA (60mm x 31mm - 24 TEM / A4)
           ========================================================================== */
        .co-vua .luoi-tem-a4 {
            display: grid;
            grid-template-columns: repeat(3, 60mm);
            grid-auto-rows: 31mm;
            gap: 3.5mm 4mm;
            justify-content: center;
        }

        .co-vua .khung-tem {
            width: 60mm;
            height: 31mm;
            max-height: 31mm;
            padding: 2mm 2.2mm;
            gap: 2.4mm;
        }

        .co-vua .tem-cot-qr,
        .co-vua .khung-qr-hien-thi {
            width: 22mm;
            height: 22mm;
        }

        .co-vua .tem-khoi-phong {
            padding-bottom: 1mm;
            margin-bottom: 1mm;
            gap: 0.45mm;
        }

        .co-vua .tem-nhan-phong {
            font-size: 5.2pt;
        }

        .co-vua .tem-so-phong {
            font-size: 11.6pt;
        }

        .co-vua .tem-huy-hieu-dung-chung {
            font-size: 8.4pt;
            padding: 0.5mm 1.6mm;
        }

        .co-vua .tem-khoi-chi-tiet {
            gap: 0.45mm;
        }

        .co-vua .tem-ma-thiet-bi {
            font-size: 8.2pt;
        }

        .co-vua .tem-ten-thiet-bi {
            font-size: 6.3pt;
        }

        .co-vua .tem-dong-phu {
            font-size: 5.3pt;
        }

        /* SVG QR chung */
        .khung-qr-hien-thi svg {
            width: 100% !important;
            height: 100% !important;
            max-width: 100% !important;
            max-height: 100% !important;
            display: block;
            shape-rendering: crispEdges;
        }

        /* ==========================================================================
           5. TỐI ƯU HÓA KHI IN RA MÁY IN (PRINT STYLESHEET)
           ========================================================================== */
        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm 6mm;
            }

            *, *::before, *::after {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                box-shadow: none !important;
                text-shadow: none !important;
                color: #000000 !important;
            }

            html, body {
                background: #FFFFFF !important;
                color: #000000 !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                height: auto !important;
            }

            .no-print {
                display: none !important;
            }

            .khu-vuc-in {
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
                gap: 0 !important;
            }

            .to-giay-a4 {
                width: 100% !important;
                min-height: auto !important;
                padding: 0 !important;
                margin: 0 !important;
                background: #FFFFFF !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                page-break-after: always !important;
                break-after: page !important;
            }

            .to-giay-a4:last-child {
                page-break-after: avoid !important;
                break-after: avoid !important;
            }

            .nhan-so-trang {
                display: none !important;
            }

            .khung-tem {
                border: 1px dashed #000000 !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }

            .khung-tem.khong-vien-cat {
                border: 1px solid transparent !important;
            }

            .tem-khoi-phong {
                border-bottom-color: #000000 !important;
            }

            .tem-huy-hieu-dung-chung {
                border-color: #000000 !important;
                background: #FFFFFF !important;
            }
        }
    </style>
</head>
<body>

<!-- Thanh công cụ điều khiển in (ẩn khi in) -->
<header class="thanh-cong-cu-in no-print py-2 px-3">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-3">
            <a href="javascript:window.close()" class="btn btn-sm btn-outline-dark d-flex align-items-center gap-1" title="Đóng cửa sổ">
                <?= icon('arrow-left', 'bieu-tuong-sm') ?>
                <span>Quay lại</span>
            </a>
            <div>
                <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <?= icon('printer', 'bieu-tuong-sm text-dark') ?>
                    <span>In tem mã QR tài sản</span>
                </h6>
                <div class="small text-muted" id="thong_ke_in">
                    Tổng cộng: <strong class="text-dark"><?= $tongSoTem ?></strong> tem - 
                    Khổ A4: <strong class="text-dark" id="txt_so_trang"><?= $tongSoTrangMacDinh ?></strong> trang
                </div>
            </div>
        </div>

        <!-- Các tùy chọn kích cỡ, hiển thị và nút in -->
        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Chọn kích cỡ tem -->
            <div class="d-flex align-items-center gap-1 bg-white border border-dark rounded px-2 py-1">
                <span class="small fw-bold text-dark me-1">Cỡ tem:</span>
                <div class="btn-group btn-group-sm" role="group" aria-label="Kích thước tem">
                    <button type="button" class="btn btn-sm btn-dark active" id="btn_co_nho_gon" onclick="chonCoTem('nho-gon')" title="Kích thước 4.7cm x 2.6cm (36 tem/A4) - Nhỏ gọn, vừa vặn remote, micro, phụ kiện">
                        <span>Nhỏ gọn (36/A4)</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" id="btn_co_sieu_nho" onclick="chonCoTem('sieu-nho')" title="Kích thước 4.7cm x 2.2cm (44 tem/A4) - Siêu nhỏ dán nắp pin, sạc cáp">
                        <span>Siêu nhỏ (44/A4)</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" id="btn_co_vua" onclick="chonCoTem('vua')" title="Kích thước 6.0cm x 3.1cm (24 tem/A4) - Vừa vặn dán thân máy">
                        <span>Cỡ vừa (24/A4)</span>
                    </button>
                </div>
            </div>

            <div class="form-check form-switch m-0 d-flex align-items-center gap-1 small text-dark ps-0 pe-1">
                <input class="form-check-input ms-0 me-1" type="checkbox" role="switch" id="chk_vien_cat" checked onchange="toggleVienCat(this.checked)">
                <label class="form-check-label user-select-none fw-semibold" for="chk_vien_cat">Viền cắt</label>
            </div>

            <button type="button" class="btn btn-sm btn-dark px-3 fw-bold d-flex align-items-center gap-1 shadow-sm" onclick="window.print()">
                <?= icon('printer', 'bieu-tuong-sm') ?>
                <span>In ngay (Ctrl+P)</span>
            </button>
        </div>
    </div>

    <!-- Hướng dẫn in tối ưu -->
    <div class="container-fluid mt-2 pt-2 border-top">
        <div class="d-flex align-items-center justify-content-between small">
            <div class="d-flex align-items-center gap-1 text-dark">
                <?= icon('info', 'bieu-tuong-sm text-dark flex-shrink-0') ?>
                <span><strong>Lưu ý in:</strong> Chọn Khổ <strong>A4</strong> - Hướng <strong>Dọc (Portrait)</strong> - Tỷ lệ <strong>100% (Mặc định)</strong> - Lề <strong>Mặc định / Tối thiểu</strong>.</span>
            </div>
            <span class="d-none d-lg-inline fw-bold text-dark" id="txt_mo_ta_co_tem">
                Cỡ Nhỏ gọn: 47mm × 26mm - Chữ đen đậm - Quét cực nhanh
            </span>
        </div>
    </div>
</header>

<!-- Khu vực chứa các trang in A4 -->
<main class="khu-vuc-in co-nho-gon" id="khu_vuc_in">
    <!-- Nội dung các trang A4 sẽ được render động theo kích cỡ được chọn -->
</main>

<script src="<?= url('assets/vendor/qrcode/qrcode.js') ?>"></script>
<script src="<?= url('assets/vendor/qrcode/qrcode_UTF8.js') ?>"></script>
<script src="<?= url('assets/js/qr-tao.js') ?>"></script>
<script>
// Dữ liệu danh sách tài sản
const danhSachTaiSan = <?= json_encode($danhSachIn, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

// Cấu hình các kích cỡ tem
const CAU_HINH_CO_TEM = {
    'nho-gon': {
        soTemMoiTrang: 36,
        qrSize: 84,
        moTa: 'Cỡ Nhỏ gọn: 47mm × 26mm - Lưới 4x9 (36 tem/A4) - Dán vừa vặn remote, micro, chuột, phụ kiện'
    },
    'sieu-nho': {
        soTemMoiTrang: 44,
        qrSize: 72,
        moTa: 'Cỡ Siêu nhỏ: 47mm × 22mm - Lưới 4x11 (44 tem/A4) - Dán nắp pin, cáp sạc, phụ kiện mini'
    },
    'vua': {
        soTemMoiTrang: 24,
        qrSize: 100,
        moTa: 'Cỡ Vừa: 60mm × 31mm - Lưới 3x8 (24 tem/A4) - Dán màn hình, máy chiếu, thân máy tính'
    }
};

let coTemHienTai = 'nho-gon';

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function dinhDangPhongTruc(ts) {
    const maPt = ts.ma_phong_truc ? String(ts.ma_phong_truc).trim() : '';
    if (maPt) {
        const rutGon = maPt.replace(/^PT[-_\s]*/i, '').trim();
        return 'Phòng trực ' + (rutGon || maPt);
    }
    const tenPt = ts.ten_phong_truc ? String(ts.ten_phong_truc).trim() : '';
    if (tenPt) {
        return tenPt.replace(/Phòng trực thiết bị\s*/i, 'Phòng trực ');
    }
    return 'QLTS';
}

function renderTrangIn(coTem) {
    const khuVuc = document.getElementById('khu_vuc_in');
    const cfg = CAU_HINH_CO_TEM[coTem] || CAU_HINH_CO_TEM['nho-gon'];

    khuVuc.className = 'khu-vuc-in co-' + coTem;

    const soTemMoiTrang = cfg.soTemMoiTrang;
    const cacTrang = [];
    for (let i = 0; i < danhSachTaiSan.length; i += soTemMoiTrang) {
        cacTrang.push(danhSachTaiSan.slice(i, i + soTemMoiTrang));
    }
    const tongSoTrang = cacTrang.length;

    const txtSoTrang = document.getElementById('txt_so_trang');
    if (txtSoTrang) {
        txtSoTrang.textContent = tongSoTrang;
    }
    const txtMoTa = document.getElementById('txt_mo_ta_co_tem');
    if (txtMoTa) {
        txtMoTa.innerHTML = cfg.moTa;
    }

    const chkVien = document.getElementById('chk_vien_cat');
    const classVien = (chkVien && !chkVien.checked) ? ' khong-vien-cat' : '';

    let html = '';
    let chiSo = 0;

    cacTrang.forEach((danhSachTemTrang, soTrang) => {
        html += '<section class="to-giay-a4">';
        html += '  <span class="nhan-so-trang">Trang ' + (soTrang + 1) + ' / ' + tongSoTrang + '</span>';
        html += '  <div class="luoi-tem-a4">';

        danhSachTemTrang.forEach(ts => {
            chiSo++;
            const maHienThi = ts.ma_tai_san ? String(ts.ma_tai_san) : ('TS-' + ts.id);
            const maQuetQr = ts.ma_qr ? String(ts.ma_qr) : maHienThi;
            const viTriPhong = ts.ma_phong_phu_hop ? String(ts.ma_phong_phu_hop).trim() : '';

            let hangModel = ((ts.hang_san_xuat || '') + ' ' + (ts.model || '')).trim();
            if (!hangModel && ts.ten_loai) {
                hangModel = String(ts.ten_loai).trim();
            }

            const phongTruc = dinhDangPhongTruc(ts);
            const dongPhuText = hangModel ? (phongTruc + ' · ' + hangModel) : phongTruc;

            html += '    <article class="khung-tem' + classVien + '">';

            // Cột trái: Mã QR lớn, không kèm chữ dưới đáy
            html += '      <div class="tem-cot-qr">';
            html += '        <div id="qr_box_' + chiSo + '" class="khung-qr-hien-thi" data-qr="' + escapeHtml(maQuetQr) + '" data-qr-size="' + cfg.qrSize + '" title="Mã quét: ' + escapeHtml(maQuetQr) + '"></div>';
            html += '      </div>';

            // Cột phải: PHÒNG + Mã phòng / [DÙNG CHUNG] -> Gạch ngang -> Mã TS -> Tên thiết bị -> Phòng trực · Hãng Model
            html += '      <div class="tem-cot-thong-tin">';

            html += '        <div class="tem-khoi-phong">';
            html += '          <div class="tem-nhan-phong">PHÒNG</div>';
            if (viTriPhong) {
                html += '          <div class="tem-so-phong">' + escapeHtml(viTriPhong) + '</div>';
            } else {
                html += '          <div class="tem-huy-hieu-dung-chung">DÙNG CHUNG</div>';
            }
            html += '        </div>';

            html += '        <div class="tem-khoi-chi-tiet">';
            html += '          <div class="tem-ma-thiet-bi">' + escapeHtml(maHienThi) + '</div>';
            html += '          <div class="tem-ten-thiet-bi" title="' + escapeHtml(ts.ten_tai_san || '') + '">' + escapeHtml(ts.ten_tai_san || '') + '</div>';
            html += '          <div class="tem-dong-phu">' + escapeHtml(dongPhuText) + '</div>';
            html += '        </div>';

            html += '      </div>';
            html += '    </article>';
        });

        html += '  </div>';
        html += '</section>';
    });

    khuVuc.innerHTML = html;

    document.querySelectorAll('.khung-qr-hien-thi[data-qr]').forEach(function (el) {
        const text = el.getAttribute('data-qr') || '';
        const size = parseInt(el.getAttribute('data-qr-size') || String(cfg.qrSize), 10);
        if (typeof taoMaQr === 'function' && text.trim() !== '') {
            taoMaQr(el, text.trim(), { size: size, level: 'M', margin: 1 });
        }
    });

    // Tự động co nhẹ cỡ chữ cho các dòng dài để không bị tràn hoặc rớt chữ xấu
    coGianChuTrongTem();
}

function coGianMotDong(el, minPx) {
    let size = parseFloat(window.getComputedStyle(el).fontSize);
    while (el.scrollWidth > el.clientWidth + 0.5 && size > minPx) {
        size -= 0.4;
        el.style.fontSize = size.toFixed(2) + 'px';
    }
}

function coGianChuTrongTem() {
    document.querySelectorAll('.khung-tem').forEach(function (tem) {
        const soPhong = tem.querySelector('.tem-so-phong');
        if (soPhong) coGianMotDong(soPhong, 8);

        const dungChung = tem.querySelector('.tem-huy-hieu-dung-chung');
        if (dungChung) coGianMotDong(dungChung, 7);

        const maTs = tem.querySelector('.tem-ma-thiet-bi');
        if (maTs) coGianMotDong(maTs, 7);

        const dongPhu = tem.querySelector('.tem-dong-phu');
        if (dongPhu) coGianMotDong(dongPhu, 5.2);

        const tenTs = tem.querySelector('.tem-ten-thiet-bi');
        if (tenTs) {
            let size = parseFloat(window.getComputedStyle(tenTs).fontSize);
            while ((tenTs.scrollWidth > tenTs.clientWidth + 0.5 || tenTs.scrollHeight > tenTs.clientHeight + 0.5) && size > 5.8) {
                size -= 0.35;
                tenTs.style.fontSize = size.toFixed(2) + 'px';
            }
        }
    });
}

function chonCoTem(coTem) {
    if (!CAU_HINH_CO_TEM[coTem]) return;
    coTemHienTai = coTem;

    ['nho_gon', 'sieu_nho', 'vua'].forEach(k => {
        const btn = document.getElementById('btn_co_' + k);
        if (btn) {
            btn.classList.remove('btn-dark', 'active');
            btn.classList.add('btn-outline-dark');
        }
    });
    const btnActive = document.getElementById('btn_co_' + coTem.replace('-', '_'));
    if (btnActive) {
        btnActive.classList.remove('btn-outline-dark');
        btnActive.classList.add('btn-dark', 'active');
    }

    try {
        localStorage.setItem('qlts_co_tem_qr_mini', coTem);
    } catch (e) {}

    renderTrangIn(coTem);
}

function toggleVienCat(batVien) {
    const cacTem = document.querySelectorAll('.khung-tem');
    cacTem.forEach(function (tem) {
        if (batVien) {
            tem.classList.remove('khong-vien-cat');
        } else {
            tem.classList.add('khong-vien-cat');
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    let coTemDaLuu = 'nho-gon';
    try {
        const saved = localStorage.getItem('qlts_co_tem_qr_mini');
        if (saved && CAU_HINH_CO_TEM[saved]) {
            coTemDaLuu = saved;
        }
    } catch (e) {}

    chonCoTem(coTemDaLuu);

    window.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
            e.preventDefault();
            window.print();
        }
    });
});
</script>

</body>
</html>
