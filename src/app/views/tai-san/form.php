<?php

/**
 * Giao diện Biểu mẫu Thêm mới / Chỉnh sửa Tài sản - Mã QR sinh trực tiếp từ Mã tài sản
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var bool $laThemMoi
 * @var array<string, mixed> $taiSan
 * @var list<array<string, mixed>> $danhSachLoai
 * @var list<array<string, mixed>> $danhSachPhongTruc
 * @var list<array<string, mixed>> $danhSachPhongHoc
 * @var string $thongBaoLoi
 */

$tieuDeTrang = $laThemMoi ? 'Thêm thiết bị mới' : 'Chỉnh sửa thông tin thiết bị';
require dirname(__DIR__) . '/layout/dau-trang.php';

// Lấy danh sách mã tài sản hiện có để gợi ý số thứ tự tiếp theo chính xác
$dsMaHienCo = [];
try {
    $resMa = db()->query("SELECT ma_tai_san FROM tai_san");
    if ($resMa) {
        while ($r = $resMa->fetch_assoc()) {
            $dsMaHienCo[] = strtoupper((string)$r['ma_tai_san']);
        }
    }
} catch (Throwable $e) {
    $dsMaHienCo = [];
}
?>

<div class="thanh-cong-cu-trang">
    <div>
        <h1 class="tieu-de-trang mb-1">
            <?= $laThemMoi ? 'Thêm thiết bị mới' : 'Chỉnh sửa thông tin thiết bị' ?>
        </h1>
        <div class="mo-ta-phu">Khai báo thông tin thiết bị và tạo mã QR quản lý tài sản.</div>
    </div>
    <div>
        <a href="<?= url('tai-san/index.php') ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại danh sách</span>
        </a>
    </div>
</div>

<div class="khung-bieu-mau">

    <?php if (!empty($thongBaoLoi)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm" role="alert">
            <?= icon('alert-circle', 'bieu-tuong-md') ?>
            <div class="flex-grow-1"><strong>Lỗi thao tác:</strong> <?= e($thongBaoLoi) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form action="<?= $laThemMoi ? url('tai-san/them.php') : url('tai-san/sua.php?id=' . (int)$taiSan['id']) ?>" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="the-noi-dung p-0 mb-4">
            <div class="the-noi-dung-dau">
                <h3 class="tieu-de-khoi mb-0">Thông tin cơ bản & mã QR thiết bị</h3>
            </div>

            <div class="the-noi-dung-than p-4">
                <div class="row g-3 mb-3 align-items-start">
                    <div class="col-12 col-md-8">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="ten_tai_san" class="nhan-truong">
                                    Tên thiết bị <span class="text-danger"></span>
                                </label>
                                <input type="text" class="o-nhap" id="ten_tai_san" name="ten_tai_san"
                                    value="<?= e($taiSan['ten_tai_san'] ?? '') ?>"
                                    placeholder="Nhập tên thiết bị" required <?= $laThemMoi ? 'autofocus' : '' ?>>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="ma_tai_san" class="nhan-truong">
                                    Mã tài sản (Dùng tạo QR) <span class="text-danger"></span>
                                </label>
                                <div class="input-group">
                                    <input type="text" class="form-control text-uppercase font-monospace fw-bold" id="ma_tai_san" name="ma_tai_san"
                                        value="<?= e($taiSan['ma_tai_san'] ?? '') ?>"
                                        placeholder="VD: MC-01" required>
                                    <button type="button" class="btn btn-phu" onclick="goiYMaTuTen(true)" title="Tự động đặt mã viết tắt từ tên thiết bị">
                                        <span>Gợi ý mã</span>
                                    </button>
                                </div>
                            </div>

                            <div class="col-12 col-sm-6">
                                <?php
                                $tenLoaiHienTai = '';
                                foreach ($danhSachLoai as $loaiItem) {
                                    if ((int)($taiSan['loai_tai_san_id'] ?? 0) === (int)$loaiItem['id']) {
                                        $tenLoaiHienTai = (string)$loaiItem['ten_loai'];
                                        break;
                                    }
                                }
                                ?>
                                <label for="loai_tai_san_nhap" class="nhan-truong">
                                    Nhóm / Loại tài sản <span class="text-danger"></span>
                                </label>
                                <input type="text" class="o-nhap" id="loai_tai_san_nhap" name="loai_tai_san_nhap"
                                    list="dsGoiYLoaiTaiSan"
                                    value="<?= e($tenLoaiHienTai) ?>"
                                    placeholder="Nhập hoặc chọn loại tài sản..."
                                    autocomplete="off" required>
                                <datalist id="dsGoiYLoaiTaiSan">
                                    <?php foreach ($danhSachLoai as $loai): ?>
                                        <option value="<?= e($loai['ten_loai']) ?>"><?= e($loai['ma_loai']) ?></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="nhan-truong">Mã QR sinh từ Mã tài sản</label>
                        <div class="p-3 border rounded bg-light d-flex align-items-center gap-3">
                            <div id="preview_qr_box" class="bg-white p-1 border flex-shrink-0 khung-qr-84 d-flex align-items-center justify-content-center">
                                <span class="text-muted small chu-nho-10">Chưa có mã</span>
                            </div>
                            <div class="small overflow-hidden">
                                <div id="preview_qr_val" class="font-monospace text-primary fw-bold fs-6 mt-1">---</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="phong_truc_id" class="nhan-truong">
                            Phòng trực quản lý <span class="text-danger"></span>
                        </label>
                        <?php
                        $nguoiDungForm = nguoi_dung_hien_tai();
                        $khoaPhongTruc = ($nguoiDungForm && !in_array($nguoiDungForm['vai_tro'], [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true) && !empty($nguoiDungForm['phong_truc_id']));
                        ?>
                        <select class="o-nhap" id="phong_truc_id" name="phong_truc_id" required <?= $khoaPhongTruc ? 'disabled' : '' ?>>
                            <?php if (!$khoaPhongTruc): ?>
                                <option value="">-- Chọn phòng trực --</option>
                            <?php endif; ?>
                            <?php foreach ($danhSachPhongTruc as $pt): ?>
                                <?php if (!$khoaPhongTruc || (int)$pt['id'] === (int)$nguoiDungForm['phong_truc_id']): ?>
                                    <option value="<?= (int)$pt['id'] ?>" <?= ((int)($taiSan['phong_truc_id'] ?? 0) === (int)$pt['id']) ? 'selected' : '' ?>>
                                        <?= e($pt['ten_phong_truc']) ?> (<?= e($pt['ma_phong_truc']) ?>)
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($khoaPhongTruc): ?>
                            <input type="hidden" name="phong_truc_id" value="<?= (int)$nguoiDungForm['phong_truc_id'] ?>">
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="ngay_dua_vao_su_dung" class="nhan-truong">
                            Ngày đưa vào sử dụng
                        </label>
                        <input type="date" class="o-nhap" id="ngay_dua_vao_su_dung" name="ngay_dua_vao_su_dung"
                            value="<?= e($taiSan['ngay_dua_vao_su_dung'] ?? date('Y-m-d')) ?>">
                    </div>
                </div>
            </div>
        </div>

        <?php $urlAnhHienTai = !empty($taiSan['hinh_anh']) ? tai_san_lay_url_anh($taiSan['hinh_anh']) : null; ?>
        <div class="the-noi-dung p-0 mb-4">
            <div class="the-noi-dung-dau">
                <h3 class="tieu-de-khoi mb-0">Hình ảnh nhận diện thiết bị</h3>
            </div>
            <div class="the-noi-dung-than p-4">
                <div class="row g-3 align-items-center">
                    <div class="col-12 col-sm-auto">
                        <div id="khung_preview_anh" class="border rounded bg-light d-flex align-items-center justify-content-center overflow-hidden position-relative" style="width: 140px; height: 140px; background-color: #f8fafc;">
                            <?php if ($urlAnhHienTai): ?>
                                <img id="img_preview" src="<?= e($urlAnhHienTai) ?>" alt="Ảnh thiết bị" class="w-100 h-100 object-fit-cover">
                                <div id="placeholder_anh" class="text-center text-muted p-2 d-none">
                                    <div class="fs-2 text-secondary mb-1"><?= icon('camera', 'bieu-tuong-lg') ?></div>
                                    <div class="small">Chưa có ảnh</div>
                                </div>
                            <?php else: ?>
                                <div id="placeholder_anh" class="text-center text-muted p-2">
                                    <div class="fs-2 text-secondary mb-1"><?= icon('camera', 'bieu-tuong-lg') ?></div>
                                    <div class="small">Chưa có ảnh</div>
                                </div>
                                <img id="img_preview" src="" alt="Xem trước ảnh" class="w-100 h-100 object-fit-cover d-none">
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12 col-sm">
                        <label for="hinh_anh" class="nhan-truong mb-1">Tải ảnh chụp / hình minh họa</label>
                        <input type="file" class="form-control mb-2" id="hinh_anh" name="hinh_anh" accept="image/png, image/jpeg, image/webp, image/gif" onchange="xemTruocAnh(this)">
                        <div class="text-muted chu-nho-11">
                            Hỗ trợ định dạng JPG, PNG, WEBP. Dung lượng tối đa 5MB.
                        </div>
                        <?php if (!$laThemMoi && $urlAnhHienTai): ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="xoa_hinh_anh" id="xoa_hinh_anh" value="1" onchange="doiTrangThaiXoaAnh(this)">
                                <label class="form-check-label text-danger small fw-semibold" for="xoa_hinh_anh">
                                    Xóa ảnh hiện tại (chuyển về không có ảnh)
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php
        $phamViHienTai = (string)($taiSan['pham_vi_tuong_thich'] ?? 'LINH_HOAT');
        $moTuongThichMacDinh = !$laThemMoi && (($phamViHienTai !== '' && $phamViHienTai !== 'LINH_HOAT') || !empty($taiSan['phong_hoc_phu_hop_id']));
        ?>
        <div class="the-noi-dung p-0 mb-4">
            <div class="the-noi-dung-dau">
                <h3 class="tieu-de-khoi mb-0">Thông số kỹ thuật & phạm vi sử dụng</h3>
            </div>

            <div class="the-noi-dung-than p-4">
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="hang_san_xuat" class="nhan-truong">
                            Hãng sản xuất
                        </label>
                        <input type="text" class="o-nhap bg-white" id="hang_san_xuat" name="hang_san_xuat"
                            value="<?= e($taiSan['hang_san_xuat'] ?? '') ?>"
                            placeholder="Ví dụ: Epson">
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="model" class="nhan-truong">
                            Model kỹ thuật
                        </label>
                        <input type="text" class="o-nhap bg-white" id="model" name="model"
                            value="<?= e($taiSan['model'] ?? '') ?>"
                            placeholder="Ví dụ: EB-X06">
                    </div>
                </div>

                <div class="border rounded p-3 mb-3 bg-light">
                    <button type="button" class="nut-thu-gon w-100 justify-content-between <?= $moTuongThichMacDinh ? '' : 'collapsed' ?>"
                        data-bs-toggle="collapse" data-bs-target="#collapseTuongThichPhong"
                        aria-expanded="<?= $moTuongThichMacDinh ? 'true' : 'false' ?>" aria-controls="collapseTuongThichPhong">
                        <span class="fw-semibold text-dark small">Cấu hình tương thích phòng học (nâng cao)</span>
                        <?= icon('chevron-down', 'bieu-tuong-sm mui-ten-thu-gon') ?>
                    </button>

                    <div class="collapse <?= $moTuongThichMacDinh ? 'show' : '' ?>" id="collapseTuongThichPhong">
                        <div class="pt-3">
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-6">
                                    <label for="pham_vi_tuong_thich" class="nhan-truong">
                                        Phạm vi tương thích phòng học
                                    </label>
                                    <select class="o-nhap bg-white" id="pham_vi_tuong_thich" name="pham_vi_tuong_thich" onchange="doiPhamViTuongThich(this.value)">
                                        <option value="LINH_HOAT" <?= ($taiSan['pham_vi_tuong_thich'] ?? '') === 'LINH_HOAT' ? 'selected' : '' ?>>
                                            Linh hoạt (Dùng chung cho mọi phòng học)
                                        </option>
                                        <option value="THEO_THIET_BI" <?= ($taiSan['pham_vi_tuong_thich'] ?? '') === 'THEO_THIET_BI' ? 'selected' : '' ?>>
                                            Theo Hãng/Model thiết bị phòng (Khớp Daikin, Sony...)
                                        </option>
                                        <option value="THEO_PHONG" <?= ($taiSan['pham_vi_tuong_thich'] ?? '') === 'THEO_PHONG' ? 'selected' : '' ?>>
                                            Theo danh sách phòng chỉ định
                                        </option>
                                    </select>
                                </div>

                                <div class="col-12 col-md-6">
                                    <?php
                                    $maPhongPhuHopHienTai = '';
                                    foreach ($danhSachPhongHoc as $phItem) {
                                        if ((int)($taiSan['phong_hoc_phu_hop_id'] ?? 0) === (int)$phItem['id']) {
                                            $maPhongPhuHopHienTai = (string)$phItem['ma_phong'];
                                            break;
                                        }
                                    }
                                    ?>
                                    <label for="phong_hoc_phu_hop_nhap" class="nhan-truong">
                                        Nhãn phòng học gợi ý trên kệ
                                    </label>
                                    <input type="text" class="o-nhap bg-white" id="phong_hoc_phu_hop_nhap" name="phong_hoc_phu_hop_nhap"
                                        list="dsGoiYPhongHocKe"
                                        value="<?= e($maPhongPhuHopHienTai) ?>"
                                        placeholder="Nhập hoặc chọn phòng (để trống nếu linh hoạt)..."
                                        autocomplete="off">
                                    <datalist id="dsGoiYPhongHocKe">
                                        <?php foreach ($danhSachPhongHoc as $ph): ?>
                                            <option value="<?= e($ph['ma_phong']) ?>"><?= e($ph['ten_phong']) ?></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                            </div>

                            <div id="khuVucTheoPhong" class="mb-0 <?= ($taiSan['pham_vi_tuong_thich'] ?? '') === 'THEO_PHONG' ? '' : 'd-none' ?>">
                                <label class="nhan-truong">
                                    Danh sách mã phòng học được phép mượn (phân cách bằng dấu phẩy)
                                </label>
                                <?php
                                $cacPhongStr = '';
                                if (!empty($taiSan['phong_tuong_thich'])) {
                                    $arr = is_string($taiSan['phong_tuong_thich']) ? json_decode($taiSan['phong_tuong_thich'], true) : $taiSan['phong_tuong_thich'];
                                    if (is_array($arr)) {
                                        $cacPhongStr = implode(', ', $arr);
                                    }
                                }
                                ?>
                                <input type="text" class="o-nhap bg-white" name="phong_tuong_thich" value="<?= e($cacPhongStr) ?>" placeholder="Ví dụ: B31.101">
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!$laThemMoi): ?>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="tinh_trang" class="nhan-truong">Tình trạng vật lý</label>
                            <select class="o-nhap" id="tinh_trang" name="tinh_trang">
                                <option value="TOT" <?= ($taiSan['tinh_trang'] ?? '') === 'TOT' ? 'selected' : '' ?>>Tốt</option>
                                <option value="HU_HONG" <?= ($taiSan['tinh_trang'] ?? '') === 'HU_HONG' ? 'selected' : '' ?>>Hư hỏng</option>
                                <option value="MAT" <?= ($taiSan['tinh_trang'] ?? '') === 'MAT' ? 'selected' : '' ?>>Mất</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="trang_thai" class="nhan-truong">Trạng thái vận hành</label>
                            <select class="o-nhap" id="trang_thai" name="trang_thai">
                                <option value="SAN_SANG" <?= ($taiSan['trang_thai'] ?? '') === 'SAN_SANG' ? 'selected' : '' ?>>Sẵn sàng</option>
                                <option value="DANG_MUON" <?= ($taiSan['trang_thai'] ?? '') === 'DANG_MUON' ? 'selected' : '' ?> disabled>Đang mượn (Hệ thống khóa)</option>
                                <option value="BAO_TRI" <?= ($taiSan['trang_thai'] ?? '') === 'BAO_TRI' ? 'selected' : '' ?>>Bảo trì</option>
                                <option value="NGUNG_SU_DUNG" <?= ($taiSan['trang_thai'] ?? '') === 'NGUNG_SU_DUNG' ? 'selected' : '' ?>>Ngừng sử dụng</option>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>

                <div>
                    <label for="mo_ta" class="nhan-truong">Mô tả đặc điểm / ghi chú</label>
                    <textarea class="o-nhap" id="mo_ta" name="mo_ta" rows="2" placeholder="Ví dụ: Đi kèm cáp nguồn 1.5m"><?= e($taiSan['mo_ta'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="thanh-luu-dinh-day d-flex justify-content-end align-items-center gap-2">
            <a href="<?= url('tai-san/index.php') ?>" class="btn btn-phu bg-white">
                <?= icon('x', 'bieu-tuong-sm') ?>
                <span>Hủy bỏ</span>
            </a>
            <button type="submit" class="btn btn-chinh">
                <?= icon('save', 'bieu-tuong-sm') ?>
                <span><?= $laThemMoi ? 'Lưu thiết bị' : 'Cập nhật thay đổi' ?></span>
            </button>
        </div>
    </form>

</div>

<script src="<?= url('assets/vendor/qrcode/qrcode.js') ?>"></script>
<script src="<?= url('assets/vendor/qrcode/qrcode_UTF8.js') ?>"></script>
<script src="<?= url('assets/js/qr-tao.js') ?>"></script>

<script>
    const DS_MA_HIEN_CO = <?= json_encode($dsMaHienCo) ?>;
    const LA_THEM_MOI = <?= $laThemMoi ? 'true' : 'false' ?>;
    let daSuaMaThuCong = !LA_THEM_MOI;

    function doiPhamViTuongThich(val) {
        const box = document.getElementById('khuVucTheoPhong');
        if (val === 'THEO_PHONG') {
            box.classList.remove('d-none');
        } else {
            box.classList.add('d-none');
        }
    }

    function boDauTiengViet(str) {
        return str.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase().trim();
    }

    function vietTatTuTen(ten) {
        const kd = boDauTiengViet(ten);
        if (!kd) return '';
        if (kd.startsWith('remote may chieu')) return 'RMC';
        if (kd.startsWith('remote may lanh') || kd.startsWith('remote dieu hoa')) return 'RML';
        if (kd.startsWith('remote')) return 'RM';
        if (kd.startsWith('may chieu')) return 'MC';
        if (kd.startsWith('micro')) return 'MIC';
        if (kd.startsWith('loa')) return 'LOA';
        if (kd.startsWith('cap ') || kd.startsWith('day cap')) return 'CAP';
        if (kd.startsWith('o cam') || kd.startsWith('o dien')) return 'OCD';
        if (kd.startsWith('but trinh chieu') || kd.startsWith('but chi')) return 'BTC';

        const words = kd.split(/[^a-z0-9]+/).filter(Boolean).slice(0, 3);
        return words.map(w => w[0].toUpperCase()).join('') || 'TS';
    }

    function goiYMaTuTen(batBuoc = false) {
        const inputTen = document.getElementById('ten_tai_san');
        const inputMa = document.getElementById('ma_tai_san');
        if (!inputTen || !inputMa) return;
        if (!batBuoc && daSuaMaThuCong) return;

        const tienTo = vietTatTuTen(inputTen.value);
        if (!tienTo) {
            if (!batBuoc) inputMa.value = '';
            capNhatXemTruocQr();
            return;
        }

        let maxSo = 0;
        const regex = new RegExp('^' + tienTo + '-(\\d+)$', 'i');
        DS_MA_HIEN_CO.forEach(ma => {
            const m = ma.match(regex);
            if (m) {
                const so = parseInt(m[1], 10);
                if (so > maxSo) maxSo = so;
            }
        });

        const soTiep = String(maxSo + 1).padStart(2, '0');
        inputMa.value = tienTo + '-' + soTiep;
        if (batBuoc) daSuaMaThuCong = false;
        capNhatXemTruocQr();
    }

    // Xem trước mã QR trực tiếp từ Mã tài sản
    function capNhatXemTruocQr() {
        const inputMaTs = document.getElementById('ma_tai_san');
        const boxQr = document.getElementById('preview_qr_box');
        const textQr = document.getElementById('preview_qr_val');

        const maTs = inputMaTs ? inputMaTs.value.trim().toUpperCase() : '';

        if (maTs) {
            textQr.textContent = maTs;
            taoMaQr(boxQr, maTs, {
                size: 76,
                margin: 1
            });
        } else {
            textQr.textContent = '---';
            boxQr.innerHTML = '<span class="text-muted small chu-nho-10">Chưa có mã</span>';
        }
    }

    // Xem trước ảnh khi người dùng chọn file
    function xemTruocAnh(input) {
        const img = document.getElementById('img_preview');
        const placeholder = document.getElementById('placeholder_anh');
        if (input.files && input.files[0]) {
            const file = input.files[0];
            if (file.size > 5 * 1024 * 1024) {
                alert('Dung lượng ảnh vượt quá 5MB. Vui lòng chọn ảnh khác.');
                input.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                if (img) {
                    img.src = e.target.result;
                    img.classList.remove('d-none');
                    img.classList.remove('opacity-50');
                }
                if (placeholder) {
                    placeholder.classList.add('d-none');
                }
                const cbXoa = document.getElementById('xoa_hinh_anh');
                if (cbXoa) {
                    cbXoa.checked = false;
                }
            };
            reader.readAsDataURL(file);
        }
    }

    function doiTrangThaiXoaAnh(cb) {
        const img = document.getElementById('img_preview');
        const placeholder = document.getElementById('placeholder_anh');
        const fileInput = document.getElementById('hinh_anh');
        if (cb.checked) {
            if (img) img.classList.add('opacity-50');
            if (fileInput) fileInput.disabled = true;
        } else {
            if (img) img.classList.remove('opacity-50');
            if (fileInput) fileInput.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const inputTen = document.getElementById('ten_tai_san');
        const inputMaTs = document.getElementById('ma_tai_san');

        if (inputTen) {
            inputTen.addEventListener('input', function() {
                goiYMaTuTen(false);
            });
        }
        if (inputMaTs) {
            inputMaTs.addEventListener('input', function() {
                daSuaMaThuCong = this.value.trim() !== '';
                capNhatXemTruocQr();
            });
        }

        capNhatXemTruocQr();
    });
</script>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>