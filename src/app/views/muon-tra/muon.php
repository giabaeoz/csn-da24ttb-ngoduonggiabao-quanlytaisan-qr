<?php

/**
 * Giao diện Lập phiếu mượn tài sản.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var bool $dangBiKhoaKiemKe
 * @var list<array<string, mixed>> $danhSachPhongHoc
 * @var array<string, mixed>|null $nguoiMuonMacDinh
 * @var string $thongBaoLoi
 */

$maSoForm = trim((string)($_POST['moi_ma_so_truong'] ?? ($nguoiMuonMacDinh['ma_so_truong'] ?? '')));
$hoTenForm = trim((string)($_POST['moi_ho_ten'] ?? ($nguoiMuonMacDinh['ho_ten'] ?? '')));
$loaiNmForm = trim((string)($_POST['moi_loai_nguoi_muon'] ?? ($nguoiMuonMacDinh['loai_nguoi_muon'] ?? 'SINH_VIEN')));
$lopForm = trim((string)($_POST['moi_lop_don_vi'] ?? ($nguoiMuonMacDinh['lop_don_vi'] ?? '')));
$sdtForm = trim((string)($_POST['moi_so_dien_thoai'] ?? ($nguoiMuonMacDinh['so_dien_thoai'] ?? '')));
$emailForm = trim((string)($_POST['moi_email'] ?? ($nguoiMuonMacDinh['email'] ?? '')));
$tenMienMssvJs = trim((string)cau_hinh('email.ten_mien_mssv', 'st.tvu.edu.vn')) ?: 'st.tvu.edu.vn';
$mssvRegexRaw = trim((string)cau_hinh('email.mssv_regex', '/^\d{9}$/'));
$mssvRegexJs = preg_replace('/^\/|\/[a-zA-Z]*$/', '', $mssvRegexRaw) ?: '^\d{9}$';
$phongHocForm = (int)($_POST['phong_hoc_id'] ?? 0);
$phongHocNhapForm = trim((string)($_POST['phong_hoc_nhap'] ?? ''));
if ($phongHocNhapForm === '' && $phongHocForm > 0) {
    foreach ($danhSachPhongHoc as $phItem) {
        if ((int)$phItem['id'] === $phongHocForm) {
            $phongHocNhapForm = (string)$phItem['ma_phong'];
            break;
        }
    }
}
$hanTraMacDinh = muon_tinh_han_tra_mac_dinh();
$hanTraForm = trim((string)($_POST['han_tra'] ?? date('Y-m-d\TH:i', strtotime($hanTraMacDinh))));
$nguoiMuonIdForm = (int)($_POST['nguoi_muon_id'] ?? ($nguoiMuonMacDinh['id'] ?? 0));

$tieuDeTrang = 'Mượn - trả';
require dirname(__DIR__) . '/layout/dau-trang.php';
?>

<div class="thanh-cong-cu-trang">
    <div>
        <h1 class="tieu-de-trang">Mượn - trả tài sản</h1>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('muon-tra/muon.php') ?>" class="btn btn-chinh">
            <?= icon('repeat', 'bieu-tuong-sm') ?>
            <span>Mượn</span>
        </a>
        <a href="<?= url('muon-tra/tra.php') ?>" class="btn btn-phu bg-white">
            <?= icon('corner-down-left', 'bieu-tuong-sm') ?>
            <span>Trả</span>
        </a>
    </div>
</div>

<?php if ($dangBiKhoaKiemKe): ?>
    <div class="alert alert-danger mb-4" role="alert">
        <?= icon('alert-circle', 'bieu-tuong-md') ?>
        <div class="flex-grow-1">Phòng trực hiện đang có đợt kiểm kê tài sản. Hoạt động mượn tạm thời bị khóa.</div>
    </div>
<?php endif; ?>

<?php if (!empty($thongBaoLoi)): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <?= icon('alert-circle', 'bieu-tuong-md') ?>
        <div class="flex-grow-1"><?= e($thongBaoLoi) ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
<?php endif; ?>

<form action="<?= url('muon-tra/muon.php') ?>" method="POST" id="formMuonTaiSan" class="luong-quet-qr <?= $dangBiKhoaKiemKe ? 'opacity-50 pe-none' : '' ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="nguoi_muon_id" id="nguoi_muon_id" value="<?= $nguoiMuonIdForm ?>">
    <input type="hidden" name="tao_nguoi_muon_moi" id="tao_nguoi_muon_moi" value="<?= $nguoiMuonIdForm > 0 ? '0' : '1' ?>">
    <input type="hidden" name="gop_vao_phieu_id" id="gop_vao_phieu_id" value="0">
    <div id="vungTaiSanIds"></div>

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="card mb-4">
                <div class="card-body p-4">
                    <h2 class="tieu-de-khoi mb-3 d-flex align-items-center gap-2">
                        <span class="text-primary"><?= icon('qr-code', 'bieu-tuong-md') ?></span>
                        <span>Quét QR thiết bị</span>
                    </h2>
                    <div class="row g-3 align-items-center">
                        <div class="col-12 col-sm-6">
                            <div class="khung-quet-camera" id="khungVideoContainer">
                                <video id="videoQuetCamera" playsinline class="d-none"></video>
                                <canvas id="canvasQuetCamera" class="d-none"></canvas>
                                <div class="overlay-ngam" id="overlayCamera">
                                    <div class="text-primary mb-1"><?= icon('scan-line', 'bieu-tuong-lg') ?></div>
                                    <div class="fw-semibold text-dark mb-1">Khung quét QR</div>
                                    <div class="chu-nho-11">Đưa mã QR thiết bị vào khung</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 d-flex flex-column gap-3">
                            <select id="chonCamera" class="form-select form-select-sm">
                                <option value="">Chọn camera</option>
                            </select>

                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="ma_quet_nhap"
                                    placeholder="Nhập mã TS (VD: MC-01)" autocomplete="off">
                                <button type="button" class="btn btn-phu" onclick="xuLyThemMaThietBi()">
                                    <?= icon('plus', 'bieu-tuong-sm') ?>
                                    <span>Thêm</span>
                                </button>
                            </div>

                            <button type="button" class="btn btn-phu btn-sm w-100" id="btnBatTatCamera" onclick="batTatCamera()">
                                <?= icon('scan-line', 'bieu-tuong-sm') ?>
                                <span id="nhanNutCamera">Bật camera</span>
                            </button>
                        </div>
                    </div>
                    <div id="thongBaoQuetLoi" class="d-none"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-4">
                    <h2 class="tieu-de-khoi mb-3 d-flex align-items-center gap-2">
                        <span class="text-primary"><?= icon('file-plus', 'bieu-tuong-md') ?></span>
                        <span>Phiếu mượn</span>
                    </h2>
                    <div class="mb-3 p-3 rounded-3 d-flex align-items-start gap-2" style="background: #EFF8FF; border: 1px solid #BFDBFE;">
                        <span class="text-primary mt-1"><?= icon('info', 'bieu-tuong-sm') ?></span>
                        <div class="d-flex flex-column gap-1">
                            <div class="fw-semibold text-dark" id="pvThongTinNguoi">Chưa chọn người mượn</div>
                            <div class="mo-ta-phu" id="pvThongTinPhong">SĐT: --- | Phòng cần mượn: ---</div>
                            <div class="mo-ta-phu" id="pvThongTinThoiGian">Thời gian mượn: <?= date('d/m/Y H:i') ?> - Hạn trả: ---</div>
                        </div>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Thiết bị</th>
                                    <th class="text-end cot-80">Số lượng</th>
                                </tr>
                            </thead>
                            <tbody id="pvDanhSachThietBi">
                                <tr>
                                    <td colspan="2" class="text-center text-phu py-3">Chưa có thiết bị nào</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="fw-semibold text-dark text-end" id="pvTongCongThietBi">
                        Tổng cộng: 0 thiết bị
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="tieu-de-khoi mb-0 d-flex align-items-center gap-2">
                                <span class="text-primary"><?= icon('users', 'bieu-tuong-md') ?></span>
                                <span>Khai báo người mượn & phòng học</span>
                            </h2>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span id="nhanTrangThaiNm" class="huy-hieu huy-hieu-chinh"><?= icon('info', 'bieu-tuong-sm') ?> <span>Khai báo trực tiếp</span></span>
                            <button type="button" class="btn btn-phu btn-sm d-none" id="btnXoaChonNm" onclick="xoaThongTinNguoiMuon()">
                                <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
                                <span>Nhập người mới</span>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3 position-relative">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-phu">
                                <?= icon('search', 'bieu-tuong-sm') ?>
                            </span>
                            <input type="text" class="form-control" id="tu_khoa_nguoi_muon" name="tu_khoa_nguoi_muon" placeholder="Tìm nhanh người mượn theo mã số, họ tên hoặc SĐT...">
                            <button type="button" class="btn btn-phu" id="btnTimNm" onclick="timNguoiMuon()">
                                <span>Tìm nhanh</span>
                            </button>
                        </div>
                        <div id="goiYNguoiMuon" class="list-group position-absolute w-100 shadow-sm d-none mt-1 hop-goi-y-tim-kiem"></div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-4">
                            <label class="form-label" for="inputMaSo">Mã số <span class="text-danger"></span></label>
                            <input type="text" class="form-control" id="inputMaSo" name="moi_ma_so_truong"
                                placeholder="Nhập mã sinh viên/giảng viên"
                                value="<?= e($maSoForm) ?>" oninput="xuLyNhapMaSo()" onblur="tuDongKiemTraMaSo()">
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label" for="inputHoTen">Họ và tên người mượn <span class="text-danger"></span></label>
                            <input type="text" class="form-control" id="inputHoTen" name="moi_ho_ten"
                                placeholder="Nhập họ và tên..."
                                value="<?= e($hoTenForm) ?>" oninput="xuLySuaThongTinNm()">
                        </div>
                        <div class="col-12 col-sm-3">
                            <label class="form-label" for="inputLoaiNm">Đối tượng</label>
                            <select class="form-select" id="inputLoaiNm" name="moi_loai_nguoi_muon" onchange="capNhatPreview()">
                                <option value="SINH_VIEN" <?= $loaiNmForm === 'SINH_VIEN' ? 'selected' : '' ?>>Sinh viên</option>
                                <option value="GIANG_VIEN" <?= $loaiNmForm === 'GIANG_VIEN' ? 'selected' : '' ?>>Giảng viên</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-4">
                            <label class="form-label" for="inputLop">Lớp / Đơn vị</label>
                            <input type="text" class="form-control" id="inputLop" name="moi_lop_don_vi"
                                placeholder="Nhập lớp/đơn vị"
                                value="<?= e($lopForm) ?>" oninput="capNhatPreview()">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label" for="inputSdt">Số điện thoại</label>
                            <input type="text" class="form-control" id="inputSdt" name="moi_so_dien_thoai"
                                placeholder="Nhập số điện thoại liên hệ"
                                value="<?= e($sdtForm) ?>" oninput="capNhatPreview()">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label" for="inputEmail">Email</label>
                            <input type="email" class="form-control" id="inputEmail" name="moi_email"
                                maxlength="100"
                                placeholder="Tự điền theo MSSV hoặc nhập tay"
                                value="<?= e($emailForm) ?>" oninput="xuLySuaEmail()">
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label" for="inputPhongHoc">Phòng cần mượn <span class="text-danger"></span></label>
                            <input type="hidden" id="phong_hoc_id" name="phong_hoc_id" value="<?= $phongHocForm ?>">
                            <input type="text" class="form-control" id="inputPhongHoc" name="phong_hoc_nhap"
                                list="dsGoiYPhongHoc"
                                placeholder="Nhập hoặc chọn phòng"
                                value="<?= e($phongHocNhapForm) ?>"
                                autocomplete="off"
                                oninput="xuLyNhapPhongHoc(this.value)">
                            <datalist id="dsGoiYPhongHoc">
                                <?php foreach ($danhSachPhongHoc as $ph): ?>
                                    <option value="<?= e($ph['ma_phong']) ?>"><?= e($ph['ten_phong']) ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label" for="han_tra">Hạn trả dự kiến</label>
                            <input type="datetime-local" class="form-control" id="han_tra" name="han_tra"
                                value="<?= e($hanTraForm) ?>" onchange="capNhatPreview()">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="tieu-de-khoi mb-0 d-flex align-items-center gap-2">
                        <span class="text-primary"><?= icon('list', 'bieu-tuong-md') ?></span>
                        <span>Thiết bị cần mượn - đã quét (<span id="demThietBi">0</span>)</span>
                    </h2>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã thiết bị</th>
                                <th>Loại / tên thiết bị</th>
                                <th>Phòng sử dụng</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="bangThietBiQuet">
                            <tr id="hangChuaCoThietBi">
                                <td colspan="4" class="text-center py-4 text-phu">
                                    <?= minh_hoa_hop_trong('Chưa có thiết bị nào được quét.') ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= url('tong-quan.php') ?>" class="btn btn-phu bg-white">
                    <?= icon('x', 'bieu-tuong-sm') ?>
                    <span>Hủy</span>
                </a>
                <button type="submit" class="btn btn-chinh" id="btnXacNhanMuon" disabled>
                    <?= icon('save', 'bieu-tuong-sm') ?>
                    <span>Xác nhận mượn & lưu phiếu</span>
                </button>
            </div>
        </div>
    </div>
</form>

<div class="modal fade" id="modalGopPhieuMuon" tabindex="-1" aria-labelledby="modalGopPhieuMuonLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="modalGopPhieuMuonLabel">
                    <span class="text-primary"><?= icon('repeat', 'bieu-tuong-sm') ?></span>
                    <span>Phát hiện tồn tại phiếu mượn chưa trả</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-3 text-dark">
                    Người mượn <strong id="gopTenNguoiMuon">---</strong> (Mã số: <span class="font-monospace fw-semibold" id="gopMaSo">---</span>)
                    hiện đang có phiếu mượn chưa trả:
                </p>
                <div class="p-3 rounded-3 border mb-3" style="background-color: var(--nen-tieu-de-bang);">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small">Mã phiếu hiện tại</span>
                        <span class="font-monospace fw-bold text-primary" id="gopMaPhieu">---</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small">Phòng học</span>
                        <span class="fw-semibold text-dark" id="gopPhongHoc">---</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small">Thiết bị chưa trả</span>
                        <span class="fw-semibold text-dark" id="gopSoThietBi">0 thiết bị</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Hạn trả hiện tại</span>
                        <span class="fw-semibold text-dark" id="gopHanTra">---</span>
                    </div>
                </div>
                <p class="mb-0 small text-secondary">
                    Bạn có muốn <strong>gộp thêm <span id="gopSoThietBiMoi">0</span> thiết bị mới</strong> vào chung phiếu mượn này không?
                </p>
            </div>
            <div class="modal-footer border-top bg-light d-flex flex-wrap justify-content-end gap-2">
                <button type="button" class="btn btn-phu" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-phu bg-white" id="btnTaoPhieuRieng">Tạo phiếu mới riêng</button>
                <button type="button" class="btn btn-chinh" id="btnXacNhanGopPhieu">
                    <?= icon('check-circle-2', 'bieu-tuong-sm') ?>
                    <span>Gộp vào phiếu cũ</span>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalKhacPhongDieuChuyen" tabindex="-1" aria-labelledby="modalKhacPhongDieuChuyenLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2 text-danger" id="modalKhacPhongDieuChuyenLabel">
                    <?= icon('alert-triangle', 'bieu-tuong-sm') ?>
                    <span>Không thể mượn thiết bị ở nhiều phòng cùng lúc</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-3 text-dark">
                    Phiếu mượn hiện đang chọn phòng <strong class="text-primary font-monospace" id="kpPhongHienTai">---</strong>,
                    nhưng thiết bị vừa quét <strong class="font-monospace text-dark" id="kpMaThietBi">---</strong>
                    (<span id="kpTenThietBi">---</span>) đang cố định tại phòng <strong class="text-danger font-monospace" id="kpPhongThietBi">---</strong>.
                </p>

                <div id="kpCanhBaoKhongTuongThich" class="alert alert-danger py-2 px-3 small mb-3 d-none"></div>

                <div id="kpHopTuyChonDieuChuyen" class="p-3 rounded-3 border mb-3" style="background-color: var(--nen-tieu-de-bang);">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="chkBatDieuChuyenNhanh">
                        <label class="form-check-label fw-semibold text-dark small" for="chkBatDieuChuyenNhanh">
                            Thiết bị tại phòng <span class="font-monospace" id="kpPhongHuLabel">---</span> bị hư &mdash; Điều chuyển nhanh thiết bị này sang để mượn ngay
                        </label>
                    </div>

                    <div id="vungFormDieuChuyenNhanh" class="d-none mt-3 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-center gap-2 mb-3 small fw-semibold">
                            <span class="font-monospace text-dark" id="kpTuPhong">---</span>
                            <span class="text-primary"><?= icon('arrow-right', 'bieu-tuong-sm') ?></span>
                            <span class="font-monospace text-primary" id="kpDenPhong">---</span>
                        </div>
                        <label for="kpLyDoDieuChuyen" class="form-label small fw-semibold mb-1">
                            Lý do điều chuyển
                        </label>
                        <textarea class="form-control form-control-sm" id="kpLyDoDieuChuyen" rows="2"
                            placeholder="Nhập lý do điều chuyển (VD: Thiết bị tại phòng đang mượn bị hư)..."></textarea>
                        <div id="kpLoiDieuChuyen" class="text-danger small mt-2 d-none"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-light d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-phu" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-chinh d-none" id="btnThucHienDieuChuyenNhanh">
                    <?= icon('arrow-left-right', 'bieu-tuong-sm') ?>
                    <span>Điều chuyển &amp; Thêm vào phiếu</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script src="<?= url('assets/vendor/jsqr/jsQR.js') ?>"></script>
<script>
    const danhSachThietBi = [];
    let phongHocHienTai = null;
    const HTML_HOP_TRONG_MUON = <?= json_encode(minh_hoa_hop_trong('Chưa có thiết bị nào được quét.')) ?>;

    // ==========================================
    // 1. KHAI BÁO TRỰC TIẾP & TÌM KIẾM NGƯỜI MƯỢN
    // ==========================================
    const inputTuKhoa = document.getElementById('tu_khoa_nguoi_muon');
    const goiYBox = document.getElementById('goiYNguoiMuon');
    let maSoDaChon = <?= json_encode($nguoiMuonMacDinh['ma_so_truong'] ?? '') ?>;
    let henGioTimNm = null;

    function capNhatTrangThaiNguoiMuon() {
        const nmId = parseInt(document.getElementById('nguoi_muon_id').value || '0', 10);
        const maSo = document.getElementById('inputMaSo').value.trim();
        const hoTen = document.getElementById('inputHoTen').value.trim();
        const badge = document.getElementById('nhanTrangThaiNm');
        const btnXoa = document.getElementById('btnXoaChonNm');

        if (nmId > 0) {
            badge.className = 'huy-hieu huy-hieu-thanh-cong';
            badge.innerHTML = '<?= icon("check-circle-2", "bieu-tuong-sm") ?> <span>Đã có hồ sơ người mượn</span>';
            btnXoa.classList.remove('d-none');
        } else if (maSo !== '' || hoTen !== '') {
            badge.className = 'huy-hieu huy-hieu-chinh';
            badge.innerHTML = '<?= icon("info", "bieu-tuong-sm") ?> <span>Người mượn mới (tự động lưu)</span>';
            btnXoa.classList.remove('d-none');
        } else {
            badge.className = 'huy-hieu huy-hieu-chinh';
            badge.innerHTML = '<?= icon("info", "bieu-tuong-sm") ?> <span>Khai báo trực tiếp</span>';
            btnXoa.classList.add('d-none');
        }
    }

    let henGioKiemTraMaSo = null;
    const TEN_MIEN_MSSV = <?= json_encode($tenMienMssvJs, JSON_UNESCAPED_UNICODE) ?>;
    const MSSV_REGEX = (function () {
        try {
            return new RegExp(<?= json_encode($mssvRegexJs, JSON_UNESCAPED_UNICODE) ?>);
        } catch (e) {
            return /^\d{9}$/;
        }
    })();
    let emailDaSuaTay = (function () {
        const elEmail = document.getElementById('inputEmail');
        const elMa = document.getElementById('inputMaSo');
        if (!elEmail || !elEmail.value.trim()) return false;
        const ma = (elMa ? elMa.value : '').trim();
        const goiY = MSSV_REGEX.test(ma) ? (ma + '@' + TEN_MIEN_MSSV) : '';
        return elEmail.value.trim() !== goiY;
    })();

    function taoEmailTuMssv(maSo) {
        const ma = (maSo || '').trim();
        return MSSV_REGEX.test(ma) ? (ma + '@' + TEN_MIEN_MSSV) : '';
    }

    function tuDongDienEmailTheoMaSo() {
        const inputEmail = document.getElementById('inputEmail');
        const inputMaSo = document.getElementById('inputMaSo');
        if (!inputEmail || !inputMaSo) return;
        // Nếu người dùng đã tự sửa email (và ô đang có giá trị) thì không ghi đè
        if (emailDaSuaTay && inputEmail.value.trim() !== '') return;
        inputEmail.value = taoEmailTuMssv(inputMaSo.value);
    }

    function xuLySuaEmail() {
        const inputEmail = document.getElementById('inputEmail');
        emailDaSuaTay = !!(inputEmail && inputEmail.value.trim() !== '');
        capNhatPreview();
    }

    function xuLyNhapMaSo() {
        const maSoMoi = document.getElementById('inputMaSo').value.trim();
        if (maSoDaChon !== '' && maSoMoi.toUpperCase() !== maSoDaChon.toUpperCase()) {
            // Người dùng đổi sang mã số khác -> Chuyển sang chế độ người mượn mới
            document.getElementById('nguoi_muon_id').value = '0';
            document.getElementById('tao_nguoi_muon_moi').value = '1';
            maSoDaChon = '';
        } else if (maSoDaChon === '') {
            document.getElementById('tao_nguoi_muon_moi').value = '1';
        }
        tuDongDienEmailTheoMaSo();
        capNhatTrangThaiNguoiMuon();
        capNhatPreview();

        clearTimeout(henGioKiemTraMaSo);
        if (maSoMoi.length >= 3) {
            henGioKiemTraMaSo = setTimeout(tuDongKiemTraMaSo, 250);
        }
    }

    function xuLySuaThongTinNm() {
        if (parseInt(document.getElementById('nguoi_muon_id').value || '0', 10) <= 0) {
            document.getElementById('tao_nguoi_muon_moi').value = '1';
        }
        capNhatTrangThaiNguoiMuon();
        capNhatPreview();
    }

    async function tuDongKiemTraMaSo() {
        const maSo = document.getElementById('inputMaSo').value.trim();
        tuDongDienEmailTheoMaSo();
        if (!maSo) return;
        try {
            const res = await fetch('<?= url("api/nguoi-muon.php") ?>?ma_so_truong=' + encodeURIComponent(maSo));
            const json = await res.json();
            if (json.thanh_cong && json.du_lieu) {
                const nm = json.du_lieu;
                document.getElementById('nguoi_muon_id').value = nm.id;
                document.getElementById('tao_nguoi_muon_moi').value = '0';
                maSoDaChon = nm.ma_so_truong || maSo;
                if (!document.getElementById('inputHoTen').value.trim()) {
                    document.getElementById('inputHoTen').value = nm.ho_ten || '';
                }
                if (nm.loai_nguoi_muon) {
                    document.getElementById('inputLoaiNm').value = nm.loai_nguoi_muon;
                }
                if (!document.getElementById('inputLop').value.trim() && nm.lop_don_vi) {
                    document.getElementById('inputLop').value = nm.lop_don_vi;
                }
                if (!document.getElementById('inputSdt').value.trim() && nm.so_dien_thoai) {
                    document.getElementById('inputSdt').value = nm.so_dien_thoai;
                }
                const elEmail = document.getElementById('inputEmail');
                if (elEmail && nm.email && (!emailDaSuaTay || !elEmail.value.trim())) {
                    elEmail.value = nm.email;
                    emailDaSuaTay = true;
                }
            } else {
                document.getElementById('nguoi_muon_id').value = '0';
                document.getElementById('tao_nguoi_muon_moi').value = '1';
                maSoDaChon = '';
                tuDongDienEmailTheoMaSo();
            }
        } catch (e) {}
        capNhatTrangThaiNguoiMuon();
        capNhatPreview();
    }

    function xoaThongTinNguoiMuon() {
        document.getElementById('nguoi_muon_id').value = '0';
        document.getElementById('tao_nguoi_muon_moi').value = '1';
        maSoDaChon = '';
        document.getElementById('inputMaSo').value = '';
        document.getElementById('inputHoTen').value = '';
        document.getElementById('inputLoaiNm').value = 'SINH_VIEN';
        document.getElementById('inputLop').value = '';
        document.getElementById('inputSdt').value = '';
        const elEmail = document.getElementById('inputEmail');
        if (elEmail) elEmail.value = '';
        emailDaSuaTay = false;
        if (inputTuKhoa) inputTuKhoa.value = '';
        goiYBox.classList.add('d-none');
        capNhatTrangThaiNguoiMuon();
        capNhatPreview();
        document.getElementById('inputMaSo').focus();
    }

    async function timNguoiMuon() {
        const val = inputTuKhoa.value.trim();
        if (!val) {
            goiYBox.classList.add('d-none');
            return;
        }
        try {
            const res = await fetch('<?= url("api/nguoi-muon.php") ?>?tu_khoa=' + encodeURIComponent(val));
            const json = await res.json();
            if (json.thanh_cong && json.du_lieu.length > 0) {
                goiYBox.innerHTML = '';
                json.du_lieu.forEach(nm => {
                    const a = document.createElement('a');
                    a.href = '#';
                    a.className = 'list-group-item list-group-item-action py-2';
                    const loaiNhan = nm.loai_nguoi_muon === 'GIANG_VIEN' ? 'Giảng viên' : 'Sinh viên';
                    a.textContent = `${nm.ho_ten} (${nm.ma_so_truong}) - ${loaiNhan} - ${nm.lop_don_vi || 'N/A'} - SĐT: ${nm.so_dien_thoai || 'N/A'}`;
                    a.onclick = (e) => {
                        e.preventDefault();
                        chonNguoiMuon(nm);
                    };
                    goiYBox.appendChild(a);
                });
                goiYBox.classList.remove('d-none');
            } else {
                goiYBox.innerHTML = '<div class="list-group-item text-muted py-2">Chưa có trong danh sách cũ - Bạn chỉ cần điền Mã số & Họ tên ở ngay bên dưới, hệ thống sẽ tự tạo người mượn mới khi lưu phiếu.</div>';
                goiYBox.classList.remove('d-none');
                document.getElementById('nguoi_muon_id').value = '0';
                document.getElementById('tao_nguoi_muon_moi').value = '1';
                if (!document.getElementById('inputMaSo').value.trim() && /^[A-Za-z0-9_-]+$/.test(val)) {
                    document.getElementById('inputMaSo').value = val;
                } else if (!document.getElementById('inputHoTen').value.trim() && val.includes(' ')) {
                    document.getElementById('inputHoTen').value = val;
                }
                capNhatTrangThaiNguoiMuon();
                capNhatPreview();
            }
        } catch (e) {
            console.error(e);
        }
    }

    if (inputTuKhoa) {
        inputTuKhoa.addEventListener('input', function() {
            clearTimeout(henGioTimNm);
            const v = inputTuKhoa.value.trim();
            if (!v) {
                goiYBox.classList.add('d-none');
                return;
            }
            henGioTimNm = setTimeout(timNguoiMuon, 250);
        });
        inputTuKhoa.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                timNguoiMuon();
            }
        });
    }

    document.addEventListener('click', function(e) {
        if (goiYBox && !goiYBox.contains(e.target) && e.target !== inputTuKhoa && e.target.id !== 'btnTimNm') {
            goiYBox.classList.add('d-none');
        }
    });

    function chonNguoiMuon(nm) {
        document.getElementById('nguoi_muon_id').value = nm.id;
        document.getElementById('tao_nguoi_muon_moi').value = '0';
        maSoDaChon = nm.ma_so_truong || '';
        document.getElementById('inputMaSo').value = nm.ma_so_truong || '';
        document.getElementById('inputHoTen').value = nm.ho_ten || '';
        if (nm.loai_nguoi_muon) {
            document.getElementById('inputLoaiNm').value = nm.loai_nguoi_muon;
        }
        document.getElementById('inputSdt').value = nm.so_dien_thoai || '';
        document.getElementById('inputLop').value = nm.lop_don_vi || '';
        const elEmail = document.getElementById('inputEmail');
        if (elEmail) {
            if (nm.email) {
                elEmail.value = nm.email;
                emailDaSuaTay = true;
            } else {
                elEmail.value = '';
                emailDaSuaTay = false;
                tuDongDienEmailTheoMaSo();
            }
        }
        goiYBox.classList.add('d-none');
        capNhatTrangThaiNguoiMuon();
        capNhatPreview();
    }

    const DS_PHONG_HOC = <?= json_encode(array_map(fn($p) => [
                                'id' => (int)$p['id'],
                                'ma_phong' => (string)$p['ma_phong'],
                                'ten_phong' => (string)$p['ten_phong'],
                                'thiet_bi_phong' => !empty($p['thiet_bi_phong'])
                                    ? (is_string($p['thiet_bi_phong']) ? (json_decode($p['thiet_bi_phong'], true) ?: []) : $p['thiet_bi_phong'])
                                    : [],
                            ], $danhSachPhongHoc), JSON_UNESCAPED_UNICODE) ?>;

    let maPhongDaCanhBao = '';

    function xuLyNhapPhongHoc(valRaw) {
        const val = (valRaw || '').trim();
        const hiddenId = document.getElementById('phong_hoc_id');
        if (!val) {
            phongHocHienTai = null;
            maPhongDaCanhBao = '';
            if (hiddenId) hiddenId.value = '0';
        } else {
            const maTach = val.split(/[\(\-]/)[0].trim().toUpperCase();
            const found = DS_PHONG_HOC.find(p => p.ma_phong.toUpperCase() === maTach || p.ten_phong.toUpperCase() === val.toUpperCase());
            if (found) {
                phongHocHienTai = {
                    id: found.id,
                    ma_phong: found.ma_phong,
                    ten_phong: found.ten_phong,
                    thiet_bi_phong: found.thiet_bi_phong || []
                };
                if (hiddenId) hiddenId.value = String(found.id);

                // Nếu đã quét thiết bị trước khi chọn phòng, kiểm tra ngay khi khớp phòng học
                if (danhSachThietBi.length > 0 && typeof window.kiemTraTuongThichThietBiPhong === 'function') {
                    const dsKhongTt = [];
                    danhSachThietBi.forEach(ts => {
                        const kq = window.kiemTraTuongThichThietBiPhong(ts, phongHocHienTai);
                        if (!kq.tuong_thich) {
                            dsKhongTt.push({
                                ts,
                                ly_do: kq.ly_do
                            });
                        }
                    });
                    const khoaCanhBao = found.ma_phong + ':' + dsKhongTt.map(x => x.ts.id).join(',');
                    if (dsKhongTt.length > 0 && maPhongDaCanhBao !== khoaCanhBao) {
                        maPhongDaCanhBao = khoaCanhBao;
                        const dauTien = dsKhongTt[0];
                        hienLoiQuet(dauTien.ly_do);
                        if (typeof window.hienPopupQuetThietBi === 'function') {
                            window.hienPopupQuetThietBi({
                                loai: 'khong_tuong_thich',
                                tieuDe: `Không tương thích với phòng ${found.ma_phong}`,
                                maTaiSan: dauTien.ts.ma_tai_san,
                                tenTaiSan: dauTien.ts.ten_tai_san
                            });
                        }
                    } else if (dsKhongTt.length === 0) {
                        maPhongDaCanhBao = '';
                        thongBaoLoiQuet.classList.add('d-none');
                    }
                }
            } else {
                phongHocHienTai = {
                    id: 0,
                    ma_phong: maTach || val.toUpperCase(),
                    thiet_bi_phong: []
                };
                if (hiddenId) hiddenId.value = '0';
            }
        }
        capNhatBangThietBi();
        capNhatPreview();
    }

    // ==========================================
    // 2. THÊM THIẾT BỊ BẰNG MÃ QR HOẶC NHẬP TAY
    // ==========================================
    const inputMaQuet = document.getElementById('ma_quet_nhap');
    const thongBaoLoiQuet = document.getElementById('thongBaoQuetLoi');
    let henGioQuetNhap = null;

    if (inputMaQuet) {
        inputMaQuet.addEventListener('input', function() {
            clearTimeout(henGioQuetNhap);
            const ma = inputMaQuet.value.trim();
            if (/^[A-Za-z0-9]+-\d{2,}$/.test(ma)) {
                henGioQuetNhap = setTimeout(() => {
                    xuLyThemMaThietBi();
                }, 350);
            }
        });
        inputMaQuet.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(henGioQuetNhap);
                xuLyThemMaThietBi();
            }
        });
    }

    async function xuLyThemMaThietBi() {
        const ma = inputMaQuet.value.trim();
        if (!ma) return;
        await traCuuVaThem(ma);
    }

    function layMaPhongCoDinhTuThietBi(ts) {
        if (!ts) return '';
        const maPhuHop = String(ts.ma_phong_phu_hop || '').trim();
        if (maPhuHop !== '') {
            return maPhuHop;
        }
        if (String(ts.pham_vi_tuong_thich || '').trim() === 'THEO_PHONG' && ts.phong_tuong_thich) {
            let dsPhong = [];
            if (Array.isArray(ts.phong_tuong_thich)) {
                dsPhong = ts.phong_tuong_thich;
            } else if (typeof ts.phong_tuong_thich === 'string') {
                try {
                    const parsed = JSON.parse(ts.phong_tuong_thich);
                    if (Array.isArray(parsed)) dsPhong = parsed;
                } catch (e) {}
            }
            const dsHopLe = dsPhong.map(p => String(p || '').trim()).filter(Boolean);
            if (dsHopLe.length === 1) {
                return dsHopLe[0];
            }
        }
        return '';
    }

    async function traCuuVaThem(ma) {
        thongBaoLoiQuet.classList.add('d-none');
        try {
            let urlTraCuu = '<?= url("api/tra-cuu-qr.php") ?>?ma=' + encodeURIComponent(ma) + '&hanh_dong=MUON';
            if (phongHocHienTai) {
                if (phongHocHienTai.id > 0) {
                    urlTraCuu += '&phong_hoc_id=' + encodeURIComponent(phongHocHienTai.id);
                }
                if (phongHocHienTai.ma_phong) {
                    urlTraCuu += '&ma_phong=' + encodeURIComponent(phongHocHienTai.ma_phong);
                }
            }

            const res = await fetch(urlTraCuu);
            const json = await res.json();

            if (!json.thanh_cong) {
                const msgLoi = json.thong_diep || 'Không tìm thấy thiết bị.';
                hienLoiQuet(msgLoi);
                if (typeof window.hienPopupQuetThietBi === 'function') {
                    const tsLoi = json.du_lieu || null;
                    window.hienPopupQuetThietBi({
                        loai: 'loi',
                        tieuDe: tsLoi ? 'Thiết bị hiện không sẵn sàng' : 'Không tìm thấy thiết bị',
                        maTaiSan: tsLoi ? tsLoi.ma_tai_san : ma.toUpperCase(),
                        tenTaiSan: tsLoi ? tsLoi.ten_tai_san : ''
                    });
                }
                return;
            }

            // Nếu quét phải mã QR phòng học -> Tự động điền phòng cần mượn
            if (json.loai === 'PHONG_HOC' && json.du_lieu) {
                const inpPh = document.getElementById('inputPhongHoc');
                if (inpPh) {
                    inpPh.value = json.du_lieu.ma_phong || '';
                    xuLyNhapPhongHoc(inpPh.value);
                }
                inputMaQuet.value = '';
                if (typeof window.hienPopupQuetThietBi === 'function') {
                    window.hienPopupQuetThietBi({
                        loai: 'thanh_cong',
                        tieuDe: 'Đã chọn phòng học',
                        maTaiSan: json.du_lieu.ma_phong,
                        tenTaiSan: json.du_lieu.ten_phong || ''
                    });
                }
                return;
            }

            const ts = json.du_lieu;
            if (!ts || !ts.id) {
                hienLoiQuet('Mã QR không phải là thiết bị tài sản hợp lệ.');
                return;
            }

            if (danhSachThietBi.some(item => item.id === ts.id)) {
                const msgTrung = `Thiết bị [${ts.ma_tai_san}] đã có trong phiếu mượn.`;
                hienLoiQuet(msgTrung);
                if (typeof window.hienPopupQuetThietBi === 'function') {
                    window.hienPopupQuetThietBi({
                        loai: 'canh_bao',
                        tieuDe: 'Thiết bị đã có trong phiếu',
                        maTaiSan: ts.ma_tai_san,
                        tenTaiSan: ts.ten_tai_san
                    });
                }
                inputMaQuet.value = '';
                return;
            }

            if (danhSachThietBi.length >= 30) {
                const msgGioiHan = 'Một phiếu mượn chỉ được chứa tối đa 30 thiết bị.';
                hienLoiQuet(msgGioiHan);
                if (typeof window.hienPopupQuetThietBi === 'function') {
                    window.hienPopupQuetThietBi({
                        loai: 'canh_bao',
                        tieuDe: 'Đạt giới hạn tối đa 30 thiết bị',
                        maTaiSan: ts.ma_tai_san,
                        tenTaiSan: ts.ten_tai_san
                    });
                }
                return;
            }

            // Kiểm tra cố định phòng trên tem:
            // - Nếu chưa chọn phòng -> Tự động chọn phòng cố định đó luôn
            // - Nếu đã chọn phòng khác -> Cảnh báo không thể mượn nhiều phòng cùng lúc & cho tùy chọn điều chuyển nhanh
            let maPhongTuDongChon = '';
            const maPhongCoDinh = layMaPhongCoDinhTuThietBi(ts);
            if (!phongHocHienTai) {
                if (maPhongCoDinh !== '') {
                    const inpPh = document.getElementById('inputPhongHoc');
                    if (inpPh) {
                        inpPh.value = maPhongCoDinh;
                    }
                    xuLyNhapPhongHoc(maPhongCoDinh);
                    maPhongTuDongChon = maPhongCoDinh;
                }
            } else if (maPhongCoDinh !== '' && maPhongCoDinh.toUpperCase() !== String(phongHocHienTai.ma_phong || '').trim().toUpperCase()) {
                inputMaQuet.value = '';
                if (typeof window.phatAmThanhQuet === 'function') {
                    window.phatAmThanhQuet(false);
                }
                moModalKhacPhongDieuChuyen(ts, maPhongCoDinh, phongHocHienTai);
                return;
            }

            // Kiểm tra tương thích với phòng học đã chọn ngay lập tức khi quét
            let kqTuongThich = json.kiem_tra_tuong_thich || null;
            if (!kqTuongThich && phongHocHienTai && typeof window.kiemTraTuongThichThietBiPhong === 'function') {
                kqTuongThich = window.kiemTraTuongThichThietBiPhong(ts, phongHocHienTai);
            }

            if (kqTuongThich && kqTuongThich.tuong_thich === false) {
                const maPhong = phongHocHienTai ? phongHocHienTai.ma_phong : '';
                const msgKhongTt = kqTuongThich.ly_do || `Thiết bị [${ts.ma_tai_san}] không tương thích với phòng ${maPhong}.`;
                hienLoiQuet(msgKhongTt);
                if (typeof window.hienPopupQuetThietBi === 'function') {
                    window.hienPopupQuetThietBi({
                        loai: 'khong_tuong_thich',
                        tieuDe: `Không tương thích với phòng ${maPhong}`,
                        maTaiSan: ts.ma_tai_san,
                        tenTaiSan: ts.ten_tai_san
                    });
                }
                inputMaQuet.value = '';
                return;
            }

            danhSachThietBi.push(ts);
            inputMaQuet.value = '';
            capNhatBangThietBi();
            capNhatPreview();

            // Hiển thị popup nhỏ gọn báo đã quét thiết bị thành công
            if (typeof window.hienPopupQuetThietBi === 'function') {
                window.hienPopupQuetThietBi({
                    loai: 'thanh_cong',
                    tieuDe: maPhongTuDongChon ? `Đã quét thiết bị · Tự chọn phòng ${maPhongTuDongChon}` : 'Đã quét thiết bị thành công',
                    maTaiSan: ts.ma_tai_san,
                    tenTaiSan: ts.ten_tai_san
                });
            }
        } catch (e) {
            hienLoiQuet('Lỗi kết nối máy chủ.');
        }
    }

    function hienLoiQuet(msg) {
        if (typeof window.hienPopupQuetThietBi === 'function') {
            thongBaoLoiQuet.classList.add('d-none');
            return;
        }
        thongBaoLoiQuet.textContent = msg;
        thongBaoLoiQuet.classList.remove('d-none');
    }

    function xoaThietBi(idx) {
        danhSachThietBi.splice(idx, 1);
        if (danhSachThietBi.length === 0) {
            thongBaoLoiQuet.classList.add('d-none');
        }
        capNhatBangThietBi();
        capNhatPreview();
    }

    function capNhatBangThietBi() {
        const tbody = document.getElementById('bangThietBiQuet');
        const demEl = document.getElementById('demThietBi');
        const hiddenContainer = document.getElementById('vungTaiSanIds');
        demEl.textContent = danhSachThietBi.length;

        hiddenContainer.innerHTML = '';
        if (danhSachThietBi.length === 0) {
            tbody.innerHTML = '<tr id="hangChuaCoThietBi"><td colspan="4" class="text-center py-4 text-phu">' + HTML_HOP_TRONG_MUON + '</td></tr>';
            return;
        }

        tbody.innerHTML = '';
        const maPhong = phongHocHienTai ? phongHocHienTai.ma_phong : '---';

        danhSachThietBi.forEach((ts, idx) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'tai_san_ids[]';
            inp.value = ts.id;
            hiddenContainer.appendChild(inp);

            const kqTt = (phongHocHienTai && typeof window.kiemTraTuongThichThietBiPhong === 'function') ?
                window.kiemTraTuongThichThietBiPhong(ts, phongHocHienTai) : {
                    tuong_thich: true,
                    da_chon_phong: false
                };

            let htmlPhong = escapeHtml(maPhong);
            if (kqTt.da_chon_phong && !kqTt.tuong_thich) {
                htmlPhong = `<span class="huy-hieu huy-hieu-nguy-hiem">Không tương thích (${escapeHtml(maPhong)})</span>`;
            }

            const tr = document.createElement('tr');
            if (!kqTt.tuong_thich) {
                tr.className = 'hang-khong-tuong-thich';
            }
            const htmlAnh = typeof window.renderAnhThietBi === 'function'
                ? window.renderAnhThietBi(ts.hinh_anh_url, ts.ten_tai_san, 38)
                : '';
            tr.innerHTML = `
            <td class="fw-semibold text-nowrap">${escapeHtml(ts.ma_tai_san)}</td>
            <td>
                <div class="d-flex align-items-center gap-2">
                    ${htmlAnh}
                    <span>${escapeHtml(ts.ten_tai_san)}</span>
                </div>
            </td>
            <td class="text-nowrap">${htmlPhong}</td>
            <td class="text-end cot-thao-tac text-nowrap">
                <button type="button" class="btn-vien-thuoc btn-vien-thuoc-nguy-hiem" onclick="xoaThietBi(${idx})">Bỏ</button>
            </td>
        `;
            tbody.appendChild(tr);
        });
    }

    function capNhatPreview() {
        const maSo = document.getElementById('inputMaSo').value.trim() || '---';
        const hoTen = document.getElementById('inputHoTen').value.trim() || 'Chưa chọn người mượn';
        const sdt = document.getElementById('inputSdt').value.trim() || '---';
        const lop = document.getElementById('inputLop').value.trim() || '---';
        const maPhong = phongHocHienTai ? phongHocHienTai.ma_phong : '---';

        const hanTraVal = document.getElementById('han_tra').value;
        let hanTraStr = '---';
        if (hanTraVal) {
            const d = new Date(hanTraVal);
            hanTraStr = `${String(d.getDate()).padStart(2,'0')}/${String(d.getMonth()+1).padStart(2,'0')}/${d.getFullYear()} ${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}`;
        }

        document.getElementById('pvThongTinNguoi').textContent = `${hoTen} - ${maSo} - ${lop}`;
        document.getElementById('pvThongTinPhong').textContent = `SĐT: ${sdt} - Phòng cần mượn: ${maPhong}`;
        document.getElementById('pvThongTinThoiGian').textContent = `Thời gian mượn: <?= date('d/m/Y H:i') ?> - Hạn trả: ${hanTraStr}`;

        const pvTbody = document.getElementById('pvDanhSachThietBi');
        if (danhSachThietBi.length === 0) {
            pvTbody.innerHTML = '<tr><td colspan="2" class="text-center text-phu py-3">Chưa có thiết bị nào</td></tr>';
        } else {
            pvTbody.innerHTML = '';
            danhSachThietBi.forEach(ts => {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td>${escapeHtml(ts.ma_tai_san)} - ${escapeHtml(ts.ten_tai_san)}</td><td class="text-end">1</td>`;
                pvTbody.appendChild(tr);
            });
        }
        document.getElementById('pvTongCongThietBi').textContent = `Tổng cộng: ${danhSachThietBi.length} thiết bị`;

        // Kiểm tra nút xác nhận (chặn nếu có thiết bị không tương thích với phòng đã chọn)
        const btnSubmit = document.getElementById('btnXacNhanMuon');
        const coNguoi = (document.getElementById('nguoi_muon_id').value !== '0') || (maSo !== '---') || (hoTen !== 'Chưa chọn người mượn') || (inputTuKhoa && inputTuKhoa.value.trim() !== '');
        const coPhong = (phongHocHienTai !== null);
        const coThietBi = (danhSachThietBi.length > 0);
        let tatCaTuongThich = true;
        if (coPhong && coThietBi && typeof window.kiemTraTuongThichThietBiPhong === 'function') {
            tatCaTuongThich = danhSachThietBi.every(ts => window.kiemTraTuongThichThietBiPhong(ts, phongHocHienTai).tuong_thich);
        }
        btnSubmit.disabled = !(coNguoi && coPhong && coThietBi && tatCaTuongThich);
    }

    // ==========================================
    // 3. CAMERA JSQR
    // ==========================================
    let streamCamera = null;
    let dangQuet = false;
    const videoEl = document.getElementById('videoQuetCamera');
    const canvasEl = document.getElementById('canvasQuetCamera');
    const overlayEl = document.getElementById('overlayCamera');
    const btnCamera = document.getElementById('btnBatTatCamera');
    const selCamera = document.getElementById('chonCamera');

    async function napDanhSachCamera(selectedId = '') {
        if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices || !selCamera) return;
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const videoDevices = devices.filter(d => d.kind === 'videoinput');
            const giuId = selectedId || selCamera.value || '';
            selCamera.innerHTML = '<option value="">Chọn camera</option>';
            videoDevices.forEach((d, idx) => {
                const opt = document.createElement('option');
                opt.value = d.deviceId;
                opt.textContent = d.label || `Camera ${idx + 1}`;
                if (giuId && d.deviceId === giuId) {
                    opt.selected = true;
                }
                selCamera.appendChild(opt);
            });
        } catch (e) {}
    }

    async function khoiTaoCamera() {
        if (!navigator.mediaDevices) return;
        await napDanhSachCamera();
        <?php if (!$dangBiKhoaKiemKe): ?>
            await batCamera(true);
        <?php endif; ?>
    }
    khoiTaoCamera();

    if (selCamera) {
        selCamera.addEventListener('change', async function() {
            if (dangQuet) {
                dungCamera();
                await new Promise(r => setTimeout(r, 180));
            }
            await batCamera(false);
        });
    }

    async function batTatCamera() {
        if (dangQuet) {
            dungCamera();
        } else {
            await batCamera(false);
        }
    }

    async function batCamera(tuDong = false) {
        if (streamCamera) {
            dungCamera();
            await new Promise(r => setTimeout(r, 120));
        }
        const devId = selCamera ? selCamera.value : '';
        const constraints = {
            video: devId ? {
                deviceId: {
                    exact: devId
                }
            } : {
                facingMode: 'environment'
            },
            audio: false
        };
        try {
            streamCamera = await navigator.mediaDevices.getUserMedia(constraints);
            const activeTrack = streamCamera.getVideoTracks()[0];
            const activeDevId = activeTrack?.getSettings?.().deviceId || devId;
            await napDanhSachCamera(activeDevId);

            videoEl.srcObject = streamCamera;
            videoEl.classList.remove('d-none');
            overlayEl.classList.add('d-none');
            await videoEl.play();
            dangQuet = true;
            const nhanNut = document.getElementById('nhanNutCamera');
            if (nhanNut) nhanNut.textContent = 'Tắt camera';
            btnCamera.classList.replace('btn-phu', 'btn-danger');
            requestAnimationFrame(quetVongLap);
        } catch (e) {
            if (!tuDong) {
                hienLoiQuet('Không thể mở camera. Vui lòng cấp quyền hoặc chọn camera khác.');
            }
        }
    }

    function dungCamera() {
        if (streamCamera) {
            streamCamera.getTracks().forEach(t => t.stop());
            streamCamera = null;
        }
        dangQuet = false;
        if (videoEl) {
            try { videoEl.pause(); } catch (e) {}
            videoEl.srcObject = null;
            videoEl.classList.add('d-none');
        }
        if (overlayEl) overlayEl.classList.remove('d-none');
        const nhanNut = document.getElementById('nhanNutCamera');
        if (nhanNut) nhanNut.textContent = 'Bật camera';
        if (btnCamera) btnCamera.classList.replace('btn-danger', 'btn-phu');
    }

    function quetVongLap() {
        if (!dangQuet) return;
        if (videoEl.readyState === videoEl.HAVE_ENOUGH_DATA) {
            canvasEl.width = videoEl.videoWidth;
            canvasEl.height = videoEl.videoHeight;
            const ctx = canvasEl.getContext('2d');
            ctx.drawImage(videoEl, 0, 0, canvasEl.width, canvasEl.height);
            const imgData = ctx.getImageData(0, 0, canvasEl.width, canvasEl.height);
            const code = jsQR(imgData.data, imgData.width, imgData.height, {
                inversionAttempts: 'dontInvert'
            });

            if (code && code.data) {
                traCuuVaThem(code.data);
                setTimeout(() => {
                    if (dangQuet) requestAnimationFrame(quetVongLap);
                }, 1200);
                return;
            }
        }
        requestAnimationFrame(quetVongLap);
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function(m) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            } [m];
        });
    }

    // ==========================================
    // 4. KIỂM TRA & HỎI GỘP PHIẾU MƯỢN TRƯỚC KHI LƯU
    // ==========================================
    let daXacNhanGopPhieu = false;
    let phieuGopTimThay = null;
    const formMuonEl = document.getElementById('formMuonTaiSan');
    const inputGopPhieuId = document.getElementById('gop_vao_phieu_id');

    if (formMuonEl) {
        formMuonEl.addEventListener('submit', async function(e) {
            if (daXacNhanGopPhieu) {
                return;
            }
            e.preventDefault();

            const btnSubmit = document.getElementById('btnXacNhanMuon');
            if (btnSubmit) btnSubmit.disabled = true;

            try {
                const params = new URLSearchParams({
                    kiem_tra_gop_phieu: '1',
                    ma_so_truong: document.getElementById('inputMaSo')?.value.trim() || '',
                    ho_ten: document.getElementById('inputHoTen')?.value.trim() || '',
                    loai_nguoi_muon: document.getElementById('inputLoaiNm')?.value || 'SINH_VIEN',
                    lop_don_vi: document.getElementById('inputLop')?.value.trim() || '',
                    so_dien_thoai: document.getElementById('inputSdt')?.value.trim() || ''
                });

                const res = await fetch('<?= url("api/nguoi-muon.php") ?>?' + params.toString(), {
                    credentials: 'same-origin'
                });
                const json = await res.json();

                if (json.thanh_cong && json.co_phieu_gop && json.phieu && typeof bootstrap !== 'undefined') {
                    phieuGopTimThay = json.phieu;
                    document.getElementById('gopTenNguoiMuon').textContent = document.getElementById('inputHoTen')?.value.trim() || '---';
                    document.getElementById('gopMaSo').textContent = document.getElementById('inputMaSo')?.value.trim() || '---';
                    document.getElementById('gopMaPhieu').textContent = phieuGopTimThay.ma_phieu || '---';
                    document.getElementById('gopPhongHoc').textContent = (phieuGopTimThay.ma_phong || '') + (phieuGopTimThay.ten_phong ? ' - ' + phieuGopTimThay.ten_phong : '');
                    document.getElementById('gopSoThietBi').textContent = (phieuGopTimThay.so_thiet_bi_chua_tra || 0) + ' thiết bị';
                    document.getElementById('gopHanTra').textContent = phieuGopTimThay.han_tra || '---';
                    document.getElementById('gopSoThietBiMoi').textContent = String(danhSachThietBi.length);

                    if (btnSubmit) btnSubmit.disabled = false;
                    const modalEl = document.getElementById('modalGopPhieuMuon');
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    return;
                }
            } catch (err) {
                // Nếu lỗi mạng khi kiểm tra, vẫn cho lập phiếu mới bình thường
            }

            if (inputGopPhieuId) inputGopPhieuId.value = '0';
            daXacNhanGopPhieu = true;
            formMuonEl.submit();
        });
    }

    document.getElementById('btnXacNhanGopPhieu')?.addEventListener('click', function() {
        if (!formMuonEl || !phieuGopTimThay) return;
        if (inputGopPhieuId) inputGopPhieuId.value = String(phieuGopTimThay.id);
        daXacNhanGopPhieu = true;
        formMuonEl.submit();
    });

    document.getElementById('btnTaoPhieuRieng')?.addEventListener('click', function() {
        if (!formMuonEl) return;
        if (inputGopPhieuId) inputGopPhieuId.value = '0';
        daXacNhanGopPhieu = true;
        formMuonEl.submit();
    });

    // ==========================================
    // 5. XỬ LÝ KHÁC PHÒNG & ĐIỀU CHUYỂN NHANH TRONG PHIẾU MƯỢN
    // ==========================================
    let duLieuKhacPhong = null;

    function moModalKhacPhongDieuChuyen(ts, maPhongNguon, phongDichObj) {
        duLieuKhacPhong = {
            ts: ts,
            ma_phong_di: maPhongNguon,
            phong_di_id: parseInt(ts.phong_hoc_phu_hop_id || '0', 10) || 0,
            ma_phong_den: phongDichObj.ma_phong || '',
            phong_den_id: parseInt(phongDichObj.id || '0', 10) || 0
        };

        document.getElementById('kpPhongHienTai').textContent = duLieuKhacPhong.ma_phong_den;
        document.getElementById('kpMaThietBi').textContent = ts.ma_tai_san || '';
        document.getElementById('kpTenThietBi').textContent = ts.ten_tai_san || '';
        document.getElementById('kpPhongThietBi').textContent = maPhongNguon;
        document.getElementById('kpPhongHuLabel').textContent = duLieuKhacPhong.ma_phong_den;
        document.getElementById('kpTuPhong').textContent = 'Phòng ' + maPhongNguon;
        document.getElementById('kpDenPhong').textContent = 'Phòng ' + duLieuKhacPhong.ma_phong_den;

        const chkDc = document.getElementById('chkBatDieuChuyenNhanh');
        const hopTuyChon = document.getElementById('kpHopTuyChonDieuChuyen');
        const canhBaoKtt = document.getElementById('kpCanhBaoKhongTuongThich');
        const vungForm = document.getElementById('vungFormDieuChuyenNhanh');
        const btnDc = document.getElementById('btnThucHienDieuChuyenNhanh');
        const txtLyDo = document.getElementById('kpLyDoDieuChuyen');
        const errEl = document.getElementById('kpLoiDieuChuyen');

        // Kiểm tra trước xem thiết bị THEO_THIET_BI có tương thích Hãng/Model với phòng đích không
        let biChanTuongThich = false;
        let lyDoChanKtt = '';
        if (String(ts.pham_vi_tuong_thich || '') === 'THEO_THIET_BI' && typeof window.kiemTraTuongThichThietBiPhong === 'function') {
            const kqTt = window.kiemTraTuongThichThietBiPhong(ts, phongDichObj);
            if (!kqTt.tuong_thich) {
                biChanTuongThich = true;
                lyDoChanKtt = kqTt.ly_do || `Thiết bị này không tương thích Hãng/Model với phòng ${duLieuKhacPhong.ma_phong_den}.`;
            }
        }

        if (canhBaoKtt) {
            if (biChanTuongThich) {
                canhBaoKtt.textContent = 'Không thể điều chuyển sang phòng ' + duLieuKhacPhong.ma_phong_den + ': ' + lyDoChanKtt;
                canhBaoKtt.classList.remove('d-none');
            } else {
                canhBaoKtt.textContent = '';
                canhBaoKtt.classList.add('d-none');
            }
        }
        if (hopTuyChon) {
            hopTuyChon.classList.toggle('d-none', biChanTuongThich);
        }

        if (chkDc) chkDc.checked = false;
        if (vungForm) vungForm.classList.add('d-none');
        if (btnDc) {
            btnDc.classList.add('d-none');
            btnDc.disabled = false;
        }
        if (txtLyDo) {
            txtLyDo.value = `Thiết bị tại phòng ${duLieuKhacPhong.ma_phong_den} bị hư, điều chuyển tạm thiết bị [${ts.ma_tai_san}] từ phòng ${maPhongNguon} sang thay thế.`;
        }
        if (errEl) {
            errEl.textContent = '';
            errEl.classList.add('d-none');
        }

        const modalEl = document.getElementById('modalKhacPhongDieuChuyen');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    document.getElementById('chkBatDieuChuyenNhanh')?.addEventListener('change', function() {
        const vungForm = document.getElementById('vungFormDieuChuyenNhanh');
        const btnDc = document.getElementById('btnThucHienDieuChuyenNhanh');
        if (this.checked) {
            vungForm?.classList.remove('d-none');
            btnDc?.classList.remove('d-none');
            document.getElementById('kpLyDoDieuChuyen')?.focus();
        } else {
            vungForm?.classList.add('d-none');
            btnDc?.classList.add('d-none');
        }
    });

    document.getElementById('btnThucHienDieuChuyenNhanh')?.addEventListener('click', async function() {
        if (!duLieuKhacPhong) return;
        const txtLyDo = document.getElementById('kpLyDoDieuChuyen');
        const errEl = document.getElementById('kpLoiDieuChuyen');
        const lyDo = (txtLyDo ? txtLyDo.value : '').trim();

        if (!lyDo) {
            if (errEl) {
                errEl.textContent = 'Vui lòng nhập lý do điều chuyển.';
                errEl.classList.remove('d-none');
            }
            txtLyDo?.focus();
            return;
        }

        if (errEl) errEl.classList.add('d-none');
        const btn = this;
        btn.disabled = true;

        try {
            const csrfInput = formMuonEl?.querySelector('input[name="csrf_token"]');
            const fd = new FormData();
            if (csrfInput) fd.append('csrf_token', csrfInput.value);
            fd.append('tai_san_id', String(duLieuKhacPhong.ts.id));
            fd.append('phong_hoc_di_id', String(duLieuKhacPhong.phong_di_id));
            fd.append('phong_hoc_den_id', String(duLieuKhacPhong.phong_den_id));
            fd.append('ma_phong_di', duLieuKhacPhong.ma_phong_di);
            fd.append('ma_phong_den', duLieuKhacPhong.ma_phong_den);
            fd.append('ly_do', lyDo);

            const res = await fetch('<?= url("api/dieu-chuyen-nhanh.php") ?>', {
                method: 'POST',
                body: fd,
                credentials: 'same-origin'
            });
            const json = await res.json();

            if (!json.thanh_cong) {
                if (errEl) {
                    errEl.textContent = json.loi || 'Không thể điều chuyển thiết bị.';
                    errEl.classList.remove('d-none');
                }
                btn.disabled = false;
                return;
            }

            const tsMoi = json.du_lieu || duLieuKhacPhong.ts;
            danhSachThietBi.push(tsMoi);
            capNhatBangThietBi();
            capNhatPreview();

            const modalEl = document.getElementById('modalKhacPhongDieuChuyen');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getInstance(modalEl)?.hide();
            }

            if (typeof window.hienPopupQuetThietBi === 'function') {
                window.hienPopupQuetThietBi({
                    loai: 'thanh_cong',
                    tieuDe: `Đã điều chuyển (${json.ma_dieu_chuyen}) sang ${duLieuKhacPhong.ma_phong_den}`,
                    maTaiSan: tsMoi.ma_tai_san,
                    tenTaiSan: tsMoi.ten_tai_san
                });
            }
        } catch (err) {
            if (errEl) {
                errEl.textContent = 'Lỗi kết nối máy chủ khi thực hiện điều chuyển.';
                errEl.classList.remove('d-none');
            }
        } finally {
            btn.disabled = false;
        }
    });

    // Khởi chạy trạng thái ban đầu
    const inpPhongBanDau = document.getElementById('inputPhongHoc');
    if (inpPhongBanDau && inpPhongBanDau.value.trim() !== '') {
        xuLyNhapPhongHoc(inpPhongBanDau.value);
    }
    capNhatTrangThaiNguoiMuon();
    capNhatPreview();
</script>

<?php if (!empty($dsMailXacNhanNgam)): ?>
<script id="dsMailXacNhanNgamData" type="application/json"><?= json_encode([
    'api'   => url('api/gui-mail-xac-nhan-muon.php'),
    'csrf'  => csrf_token(),
    'items' => $dsMailXacNhanNgam,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= url('assets/vendor/qrcode/qrcode.js') ?>"></script>
<script src="<?= url('assets/vendor/qrcode/qrcode_UTF8.js') ?>"></script>
<script>
    (function() {
        const elCfg = document.getElementById('dsMailXacNhanNgamData');
        if (!elCfg) return;
        let cfg = null;
        try {
            cfg = JSON.parse(elCfg.textContent || '{}');
        } catch (e) {
            return;
        }
        if (!cfg || !cfg.api || !Array.isArray(cfg.items) || cfg.items.length === 0) return;

        function taoQrPngDataUrl(text) {
            if (typeof qrcode !== 'function' || !text) return '';
            try {
                const qr = qrcode(0, 'M');
                qr.addData(String(text), 'Byte');
                qr.make();
                const count = qr.getModuleCount();
                const quiet = 2;
                const scale = Math.max(4, Math.floor(200 / (count + quiet * 2)));
                const size = (count + quiet * 2) * scale;
                const canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');
                if (!ctx) return '';
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, size, size);
                ctx.fillStyle = '#0F2747';
                for (let r = 0; r < count; r++) {
                    for (let c = 0; c < count; c++) {
                        if (qr.isDark(r, c)) {
                            ctx.fillRect((c + quiet) * scale, (r + quiet) * scale, scale, scale);
                        }
                    }
                }
                return canvas.toDataURL('image/png');
            } catch (e) {
                return '';
            }
        }

        cfg.items.forEach(function(item) {
            const fd = new FormData();
            fd.append('csrf_token', cfg.csrf || '');
            fd.append('phieu_id', String(item.id || 0));
            fd.append('la_gop', String(item.la_gop || 0));
            const qrDataUrl = taoQrPngDataUrl(item.ma_phieu || '');
            if (qrDataUrl) {
                fd.append('qr_png', qrDataUrl);
            }
            fetch(cfg.api, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(function(res) {
                return res.json().catch(function() { return null; });
            }).then(function(kq) {
                if (kq && !kq.bo_qua && kq.thong_bao && typeof window.hienThongBaoHeThong === 'function') {
                    window.hienThongBaoHeThong(kq.thong_bao, !!kq.thanh_cong);
                }
            }).catch(function() {});
        });
    })();
</script>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>