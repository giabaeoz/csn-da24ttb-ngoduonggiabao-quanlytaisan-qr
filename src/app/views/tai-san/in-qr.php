<?php
/**
 * Giao diện In tem Mã QR Thiết bị (Print Template).
 * Bố cục tem:
 * - Trái: mã QR, mã thiết bị canh giữa ngay bên dưới.
 * - Phải: mã phòng (lớn nhất) -> tên thiết bị -> phòng trực quản lý ở đáy.
 * Hai cột cao bằng nhau nên các dòng nằm cùng vị trí trên mọi tem.
 * Tờ A4 xem trước có đúng kích thước và lề của trang in.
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

$tongSoTem = count($danhSachIn);

// Các cỡ tem: số tem mỗi trang phải khớp với lưới khai báo trong CSS bên dưới
$cacCoTem = [
    'lon'      => ['ten' => 'Lớn', 'kich_thuoc' => '95 × 50 mm', 'so_tem' => 10, 'goi_y' => 'Máy chiếu, loa kéo'],
    'vua'      => ['ten' => 'Vừa', 'kich_thuoc' => '63 × 33 mm', 'so_tem' => 24, 'goi_y' => 'Thân máy, ổ cắm, loa'],
    'nho-gon'  => ['ten' => 'Nhỏ gọn', 'kich_thuoc' => '47 × 26 mm', 'so_tem' => 36, 'goi_y' => 'Remote, micro'],
    'sieu-nho' => ['ten' => 'Siêu nhỏ', 'kich_thuoc' => '47 × 22 mm', 'so_tem' => 44, 'goi_y' => 'Nắp pin, dây cáp'],
];
$coTemMacDinh = 'vua';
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
           1. TRANG XEM TRƯỚC
           ========================================================================== */
        body {
            margin: 0;
            background: var(--nen-trang);
            color: var(--chu-chinh);
        }

        .bo-cuc-in {
            display: grid;
            grid-template-columns: 300px minmax(0, 1fr);
            min-height: 100vh;
        }

        .bang-tuy-chon {
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 20px;
            padding: 20px;
            background: var(--nen-the);
            border-right: 1px solid var(--vien);
        }

        .bang-tuy-chon h1 {
            margin: 14px 0 2px;
            font-size: 20px;
            font-weight: 700;
            color: var(--mau-navy);
        }

        .bang-tuy-chon h2,
        .bang-tuy-chon legend {
            margin: 0 0 8px;
            font-size: 14px;
            font-weight: 600;
            color: var(--mau-navy);
        }

        .lien-ket-quay-lai {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            color: var(--chu-phu);
            text-decoration: none;
        }

        .lien-ket-quay-lai:hover {
            color: var(--mau-chinh);
        }

        .tom-tat-in {
            font-size: 14px;
            color: var(--chu-phu);
        }

        .ds-co-tem {
            display: grid;
            gap: 8px;
        }

        .the-co-tem {
            display: block;
            cursor: pointer;
        }

        .the-co-tem input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .the-co-tem > span {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 1px 8px;
            padding: 9px 12px;
            border: 1px solid var(--vien-dam);
            border-radius: var(--bo-nut);
        }

        .the-co-tem:hover > span {
            border-color: var(--mau-chinh);
        }

        .the-co-tem input:checked + span {
            border-color: var(--mau-chinh);
            background: var(--mau-chinh-nhat);
            box-shadow: inset 0 0 0 1px var(--mau-chinh);
        }

        .the-co-tem input:focus-visible + span {
            outline: 3px solid rgba(23, 104, 216, .35);
            outline-offset: 2px;
        }

        .the-co-tem strong {
            font-size: 14px;
            color: var(--mau-navy);
        }

        .the-co-tem small {
            font-size: 12.5px;
            color: var(--chu-phu);
        }

        .the-co-tem small:nth-of-type(odd) {
            text-align: right;
        }

        .huong-dan-in {
            margin: 0;
            padding-left: 18px;
            font-size: 13px;
            line-height: 1.6;
            color: var(--chu-phu);
        }

        .khu-vuc-in {
            display: flex;
            flex-direction: column;
            align-items: safe center;
            gap: 24px;
            padding: 24px;
            overflow-x: auto;
        }

        .khung-trang {
            flex-shrink: 0;
        }

        .nhan-so-trang {
            margin-bottom: 6px;
            font-size: 13px;
            color: var(--chu-phu);
        }

        /* Cao 296mm thay vì 297mm để trình duyệt không đẩy thêm một trang trắng khi in */
        .to-giay-a4 {
            box-sizing: border-box;
            width: 210mm;
            height: 296mm;
            padding: 8mm 6mm;
            overflow: hidden;
            background: #FFFFFF;
            box-shadow: 0 2px 12px rgba(16, 62, 140, .14);
        }

        @media (max-width: 991.98px) {
            .bo-cuc-in {
                grid-template-columns: minmax(0, 1fr);
            }

            .bang-tuy-chon {
                position: static;
                height: auto;
                border-right: 0;
                border-bottom: 1px solid var(--vien);
            }

            .khu-vuc-in {
                padding: 16px;
            }
        }

        /* ==========================================================================
           2. MẪU TEM (kích thước lấy từ biến của từng cỡ ở mục 3)
           ========================================================================== */
        .luoi-tem-a4 {
            display: grid;
            grid-template-columns: repeat(var(--so-cot), var(--rong));
            grid-auto-rows: var(--cao);
            gap: var(--khe-doc) var(--khe-ngang);
            justify-content: center;
        }

        .khung-tem {
            box-sizing: border-box;
            display: grid;
            grid-template-columns: var(--canh-qr) minmax(0, 1fr);
            column-gap: var(--khe-cot);
            padding: var(--dem);
            overflow: hidden;
            border: 1px dashed #94A3B8;
            background: #FFFFFF;
            color: #000000;
            break-inside: avoid;
        }

        .khung-tem.khong-vien-cat {
            border-color: transparent;
        }

        .tem-cot-qr,
        .tem-thong-tin {
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 0;
        }

        .tem-qr {
            flex: 0 0 var(--canh-qr);
        }

        .tem-qr svg {
            display: block;
            width: 100% !important;
            height: 100% !important;
            shape-rendering: crispEdges;
        }

        .tem-ma {
            margin-top: auto;
            overflow: hidden;
            font-size: var(--chu-ma);
            font-weight: 700;
            line-height: 1.2;
            text-align: center;
            white-space: nowrap;
        }

        .tem-nhan-phong {
            display: var(--hien-nhan, block);
            font-size: var(--chu-phu-tem);
            font-weight: 500;
            line-height: 1.1;
        }

        /* Chiều cao cố định để "DÙNG CHUNG" và mã phòng chiếm chỗ như nhau */
        .tem-phong {
            flex: 0 0 var(--cao-phong);
            overflow: hidden;
            font-size: var(--chu-phong);
            font-weight: 800;
            line-height: var(--cao-phong);
            letter-spacing: -.02em;
            white-space: nowrap;
        }

        .tem-phong.dung-chung {
            font-size: calc(var(--chu-phong) * .62);
        }

        .tem-ten {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            flex-shrink: 0;
            margin-top: var(--cach-ten);
            overflow: hidden;
            font-size: var(--chu-ten);
            font-weight: 600;
            line-height: 1.3;
            overflow-wrap: break-word;
            text-wrap: pretty;
        }

        .tem-phong-truc {
            margin-top: auto;
            overflow: hidden;
            font-size: var(--chu-phu-tem);
            font-weight: 500;
            line-height: 1.3;
            white-space: nowrap;
        }

        /* ==========================================================================
           3. CÁC CỠ TEM
           ========================================================================== */
        .co-lon {
            --so-cot: 2; --rong: 95mm; --cao: 50mm; --khe-doc: 6mm; --khe-ngang: 5mm;
            --dem: 4.5mm; --khe-cot: 5mm; --canh-qr: 31.5mm; --cao-phong: 13mm; --cach-ten: 1.8mm;
            --chu-phong: 32pt; --chu-ma: 18pt; --chu-ten: 12.5pt; --chu-phu-tem: 10.5pt;
        }

        .co-vua {
            --so-cot: 3; --rong: 63mm; --cao: 33mm; --khe-doc: 2mm; --khe-ngang: 3mm;
            --dem: 3mm; --khe-cot: 3.4mm; --canh-qr: 20.5mm; --cao-phong: 8.6mm; --cach-ten: 1.2mm;
            --chu-phong: 21pt; --chu-ma: 12.5pt; --chu-ten: 8.5pt; --chu-phu-tem: 7.5pt;
        }

        .co-nho-gon {
            --so-cot: 4; --rong: 47mm; --cao: 26mm; --khe-doc: 3mm; --khe-ngang: 2.8mm;
            --dem: 2.2mm; --khe-cot: 2.6mm; --canh-qr: 15.8mm; --cao-phong: 6.6mm; --cach-ten: .8mm;
            --chu-phong: 15.5pt; --chu-ma: 9.5pt; --chu-ten: 6.5pt; --chu-phu-tem: 6pt;
        }

        .co-sieu-nho {
            --so-cot: 4; --rong: 47mm; --cao: 22mm; --khe-doc: 2.5mm; --khe-ngang: 2.8mm;
            --dem: 1.9mm; --khe-cot: 2.4mm; --canh-qr: 13.4mm; --cao-phong: 6.8mm; --cach-ten: .6mm;
            --chu-phong: 16.5pt; --chu-ma: 8pt; --chu-ten: 6.3pt; --chu-phu-tem: 6pt; --hien-nhan: none;
        }

        /* ==========================================================================
           4. KHI IN RA GIẤY
           ========================================================================== */
        @media print {
            /* Lề đã nằm trong tờ A4 nên bản in khớp với bản xem trước */
            @page {
                size: A4 portrait;
                margin: 0;
            }

            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
                background: #FFFFFF !important;
            }

            .no-print,
            .nhan-so-trang {
                display: none !important;
            }

            .bo-cuc-in,
            .khu-vuc-in {
                display: block !important;
                min-height: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }

            .to-giay-a4 {
                box-shadow: none !important;
            }

            .khung-trang:not(:last-child) {
                break-after: page;
            }
        }
    </style>
</head>
<body>

<div class="bo-cuc-in">
    <aside class="bang-tuy-chon no-print" aria-label="Tùy chọn in tem">
        <div>
            <a href="<?= url('tai-san/index.php') ?>" class="lien-ket-quay-lai" id="lien_ket_quay_lai">
                <?= icon('arrow-left', 'bieu-tuong-sm') ?>
                <span>Quay lại</span>
            </a>
            <h1>In tem mã QR</h1>
            <div class="tom-tat-in" aria-live="polite">
                <?= $tongSoTem ?> tem trên <span id="txt_so_trang">1</span> trang A4
            </div>
        </div>

        <button type="button" class="btn btn-chinh w-100 d-flex align-items-center justify-content-center gap-2" onclick="window.print()">
            <?= icon('printer', 'bieu-tuong-sm') ?>
            <span>In tem</span>
        </button>

        <fieldset>
            <legend>Cỡ tem</legend>
            <div class="ds-co-tem">
                <?php foreach ($cacCoTem as $maCo => $co): ?>
                    <label class="the-co-tem">
                        <input type="radio" name="co_tem" value="<?= e($maCo) ?>">
                        <span>
                            <strong><?= e($co['ten']) ?></strong>
                            <small><?= e($co['kich_thuoc']) ?></small>
                            <small><?= e($co['goi_y']) ?></small>
                            <small><?= (int)$co['so_tem'] ?> tem/trang</small>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="chk_vien_cat" checked>
            <label class="form-check-label" for="chk_vien_cat">In đường viền để cắt</label>
        </div>

        <div>
            <h2>Thiết lập máy in</h2>
            <ul class="huong-dan-in">
                <li>Khổ giấy A4, hướng dọc</li>
                <li>Tỷ lệ 100%, lề mặc định</li>
            </ul>
        </div>
    </aside>

    <!-- Các trang A4 được dựng theo cỡ tem đang chọn -->
    <main class="khu-vuc-in" id="khu_vuc_in"></main>
</div>

<script src="<?= url('assets/vendor/qrcode/qrcode.js') ?>"></script>
<script src="<?= url('assets/vendor/qrcode/qrcode_UTF8.js') ?>"></script>
<script src="<?= url('assets/js/qr-tao.js') ?>"></script>
<script>
const danhSachTaiSan = <?= json_encode($danhSachIn, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const SO_TEM_MOI_TRANG = <?= json_encode(array_map(fn($co) => $co['so_tem'], $cacCoTem)) ?>;
const CO_TEM_MAC_DINH = <?= json_encode($coTemMacDinh) ?>;
const KHOA_LUU_CO_TEM = 'qlts_co_tem_qr_v2';

function taoPhanTu(the, lop, noiDung) {
    const el = document.createElement(the);
    el.className = lop;
    if (noiDung !== undefined) el.textContent = noiDung;
    return el;
}

function dinhDangPhongTruc(ts) {
    const maPt = String(ts.ma_phong_truc || '').trim();
    if (maPt) {
        return 'Phòng trực ' + (maPt.replace(/^PT[-_\s]*/i, '').trim() || maPt);
    }
    const tenPt = String(ts.ten_phong_truc || '').trim();
    return tenPt ? tenPt.replace(/Phòng trực thiết bị\s*/i, 'Phòng trực ') : 'Quản lý tài sản';
}

function taoTem(ts) {
    const ma = String(ts.ma_tai_san || ('TS-' + ts.id));
    const phong = String(ts.ma_phong_phu_hop || '').trim();
    const ten = String(ts.ten_tai_san || '');

    const tem = taoPhanTu('article', 'khung-tem');
    const cotQr = taoPhanTu('div', 'tem-cot-qr');
    const qr = taoPhanTu('div', 'tem-qr');
    qr.dataset.maQuet = String(ts.ma_qr || ma);
    cotQr.append(qr, taoPhanTu('div', 'tem-ma', ma));

    const thongTin = taoPhanTu('div', 'tem-thong-tin');
    thongTin.appendChild(taoPhanTu('div', 'tem-nhan-phong', 'Phòng'));
    thongTin.appendChild(taoPhanTu('div', phong ? 'tem-phong' : 'tem-phong dung-chung', phong || 'DÙNG CHUNG'));
    thongTin.appendChild(taoPhanTu('div', 'tem-ten', ten.replace(/-/g, '-\u2060'))); // không ngắt dòng giữa model như EB-X06
    thongTin.appendChild(taoPhanTu('div', 'tem-phong-truc', dinhDangPhongTruc(ts)));

    tem.append(cotQr, thongTin);
    return tem;
}

// Thu nhỏ dần chữ quá dài, không nhỏ hơn 70% cỡ gốc. Chỉ tên thiết bị (nhiều dòng) mới xét chiều cao
function coChuVuaO(el) {
    const coGoc = parseFloat(getComputedStyle(el).fontSize);
    const nhieuDong = el.classList.contains('tem-ten');
    let co = coGoc;
    while ((el.scrollWidth > el.clientWidth + 0.5 || (nhieuDong && el.scrollHeight > el.clientHeight + 1)) && co > coGoc * 0.7) {
        co -= 0.3;
        el.style.fontSize = co.toFixed(2) + 'px';
    }
}

function capNhatVienCat() {
    const batVien = document.getElementById('chk_vien_cat').checked;
    document.querySelectorAll('.khung-tem').forEach(function (tem) {
        tem.classList.toggle('khong-vien-cat', !batVien);
    });
}

function dungTrangIn(coTem) {
    const khuVuc = document.getElementById('khu_vuc_in');
    const soTem = SO_TEM_MOI_TRANG[coTem];
    const tongSoTrang = Math.ceil(danhSachTaiSan.length / soTem);

    khuVuc.className = 'khu-vuc-in co-' + coTem;
    khuVuc.replaceChildren();
    document.getElementById('txt_so_trang').textContent = tongSoTrang;

    for (let trang = 0; trang < tongSoTrang; trang++) {
        const khungTrang = taoPhanTu('section', 'khung-trang');
        khungTrang.appendChild(taoPhanTu('div', 'nhan-so-trang', 'Trang ' + (trang + 1) + ' / ' + tongSoTrang));
        const toGiay = taoPhanTu('div', 'to-giay-a4');
        const luoi = taoPhanTu('div', 'luoi-tem-a4');
        danhSachTaiSan.slice(trang * soTem, (trang + 1) * soTem).forEach(function (ts) {
            luoi.appendChild(taoTem(ts));
        });
        toGiay.appendChild(luoi);
        khungTrang.appendChild(toGiay);
        khuVuc.appendChild(khungTrang);
    }

    khuVuc.querySelectorAll('.tem-qr').forEach(function (el) {
        // Lề trắng quanh mã do khoảng đệm của tem tạo ra
        taoMaQr(el, el.dataset.maQuet, { size: 84, level: 'M', margin: 0 });
    });
    khuVuc.querySelectorAll('.tem-phong, .tem-ma, .tem-ten, .tem-phong-truc').forEach(coChuVuaO);
    capNhatVienCat();
}

document.addEventListener('DOMContentLoaded', function () {
    let coTem = CO_TEM_MAC_DINH;
    try {
        const daLuu = localStorage.getItem(KHOA_LUU_CO_TEM);
        if (daLuu && SO_TEM_MOI_TRANG[daLuu]) coTem = daLuu;
    } catch (e) {}

    document.querySelectorAll('input[name="co_tem"]').forEach(function (nut) {
        nut.checked = nut.value === coTem;
        nut.addEventListener('change', function () {
            try {
                localStorage.setItem(KHOA_LUU_CO_TEM, nut.value);
            } catch (e) {}
            dungTrangIn(nut.value);
        });
    });
    document.getElementById('chk_vien_cat').addEventListener('change', capNhatVienCat);

    // Trang thường mở ở thẻ mới: đóng thẻ, nếu trình duyệt không cho thì về danh sách tài sản
    document.getElementById('lien_ket_quay_lai').addEventListener('click', function (e) {
        e.preventDefault();
        const dich = this.href;
        window.close();
        setTimeout(function () { window.location.href = dich; }, 150);
    });

    // Tải trước mọi độ đậm dùng trên tem để đo và co chữ chính xác
    Promise.allSettled([500, 600, 700, 800].map(function (doDam) {
        return document.fonts.load(doDam + ' 16px "Be Vietnam Pro"', 'Phòng trực D6');
    })).then(function () { dungTrangIn(coTem); });
});
</script>

</body>
</html>
