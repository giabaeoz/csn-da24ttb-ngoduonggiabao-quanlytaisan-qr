<?php

/**
 * Giao diện Quản lý Phòng học & Thiết bị phòng - Chuẩn Design System
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var list<array<string, mixed>> $danhSachPhongHoc
 * @var string $tuKhoa
 */

$tieuDeTrang = 'Quản lý phòng học';
require dirname(__DIR__) . '/layout/dau-trang.php';
?>

<div class="thanh-cong-cu-trang mb-3">
    <div>
        <h1 class="tieu-de-trang mb-0">Quản lý danh mục</h1>
        
    </div>
    <button type="button" class="btn btn-chinh" data-bs-toggle="modal" data-bs-target="#modalPhongHoc" onclick="moModalThem()">
        <?= icon('plus', 'bieu-tuong-sm') ?>
        <span>Thêm phòng học mới</span>
    </button>
</div>

<ul class="nav nav-underline tab-danh-muc mb-4">
    <li class="nav-item">
        <a class="nav-link active" aria-current="page" href="<?= url('danh-muc/phong-hoc.php') ?>">Phòng học</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="<?= url('danh-muc/phong-truc.php') ?>">Phòng trực</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="<?= url('danh-muc/loai-tai-san.php') ?>">Loại tài sản</a>
    </li>
</ul>

<div class="the-noi-dung p-3 mb-4">
    <form action="<?= url('danh-muc/phong-hoc.php') ?>" method="GET" class="d-flex flex-wrap align-items-center gap-2">
        <div class="o-tim-kiem flex-grow-1" style="max-width: 420px;">
            <?= icon('search', 'bieu-tuong-sm') ?>
            <input type="text" name="q" class="o-nhap" placeholder="Tìm theo mã phòng (B31.101), tên phòng, tòa nhà..." value="<?= e($tuKhoa ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-phu" aria-label="Tìm kiếm" title="Tìm kiếm">
            <?= icon('search', 'bieu-tuong-sm') ?>
        </button>
        <?php if (!empty($tuKhoa)): ?>
            <a href="<?= url('danh-muc/phong-hoc.php') ?>" class="btn btn-phu">
                <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
                <span>Xóa lọc</span>
            </a>
        <?php endif; ?>
    </form>
</div>

<div class="the-noi-dung mb-4">
    <div class="the-noi-dung-dau d-flex justify-content-between align-items-center gap-2">
        <h3 class="tieu-de-khoi mb-0">Danh sách phòng học</h3>
        <div class="mo-ta-phu mb-0">
            Tổng cộng: <strong><?= count($danhSachPhongHoc) ?></strong> phòng học
        </div>
    </div>
    <div class="the-noi-dung-than p-0">
        <div class="table-responsive">
            <table class="bang-du-lieu mb-0">
                <thead>
                    <tr>
                        <th class="cot-120">Mã phòng</th>
                        <th class="cot-min-180">Tên phòng</th>
                        <th class="cot-140">Tòa / Tầng</th>
                        <th>Thiết bị cố định (Hãng / Model tương thích)</th>
                        <th class="text-center cot-130">Trạng thái</th>
                        <th class="text-end cot-160">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($danhSachPhongHoc)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Không tìm thấy phòng học nào.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachPhongHoc as $ph):
                            $thietBi = [];
                            if (!empty($ph['thiet_bi_phong'])) {
                                $thietBi = is_string($ph['thiet_bi_phong']) ? json_decode($ph['thiet_bi_phong'], true) : $ph['thiet_bi_phong'];
                            }
                            if (!is_array($thietBi)) {
                                $thietBi = [];
                            }
                            $dsThietBiChuoi = [];
                            foreach ($thietBi as $tbItem) {
                                $tenTb = (string)($tbItem['ten'] ?? 'Thiết bị');
                                $hangTb = (string)($tbItem['hang'] ?? '-');
                                $modelTb = trim((string)($tbItem['model'] ?? ''));
                                $dsThietBiChuoi[] = $tenTb . ': ' . $hangTb . ($modelTb !== '' ? ' (' . $modelTb . ')' : '');
                            }
                            $chuoiThietBiDayDu = !empty($dsThietBiChuoi) ? implode(', ', $dsThietBiChuoi) : 'Chưa khai báo thiết bị cố định';
                            $hienThiThietBi = array_slice($thietBi, 0, 2);
                            $soThietBiConLai = max(0, count($thietBi) - 2);
                        ?>
                            <tr>
                                <td class="font-monospace fw-semibold text-primary">
                                    <?= e($ph['ma_phong']) ?>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark"><?= e($ph['ten_phong']) ?></div>
                                    <div class="text-muted small">
                                        <?= (int)$ph['so_tai_san_hien_tai'] ?> thiết bị đang dùng
                                    </div>
                                </td>
                                <td class="text-secondary small text-nowrap">
                                    <?= e(($ph['toa_nha'] ?: 'Tòa -') . ' · Tầng ' . ($ph['tang'] ?: '-')) ?>
                                </td>
                                <td>
                                    <?php if (empty($thietBi)): ?>
                                        <span class="text-muted small">Chưa khai báo thiết bị cố định</span>
                                    <?php else: ?>
                                        <div class="d-flex flex-column gap-1 small">
                                            <?php foreach ($hienThiThietBi as $tb): ?>
                                                <div>
                                                    <span class="text-dark fw-medium"><?= e($tb['ten'] ?? 'Thiết bị') ?>:</span>
                                                    <span class="text-secondary"><?= e($tb['hang'] ?? '-') ?></span>
                                                    <?php if (!empty($tb['model'])): ?>
                                                        <span class="text-muted">(<?= e($tb['model']) ?>)</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                            <?php if ($soThietBiConLai > 0): ?>
                                                <div class="text-muted small">+<?= $soThietBiConLai ?> thiết bị khác</div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ((int)$ph['dang_hoat_dong'] === 1): ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-thanh-cong"><?= icon('check-circle-2') ?> <span>Đang mở</span></span>
                                    <?php else: ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem"><?= icon('alert-circle') ?> <span>Tạm đóng</span></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end align-items-center gap-2">
                                        <?php
                                        $chiTietPh = [
                                            ['nhan' => 'Mã phòng học', 'gia_tri' => $ph['ma_phong'] ?? ''],
                                            ['nhan' => 'Tên phòng học', 'gia_tri' => $ph['ten_phong'] ?? ''],
                                            ['nhan' => 'Tòa nhà / Tầng', 'gia_tri' => (($ph['toa_nha'] ?? '') ?: 'Tòa -') . ' · Tầng ' . (($ph['tang'] ?? '') ?: '-')],
                                            ['nhan' => 'Thiết bị đang dùng', 'gia_tri' => (int)($ph['so_tai_san_hien_tai'] ?? 0) . ' thiết bị'],
                                            ['nhan' => 'Gợi ý tem', 'gia_tri' => (int)($ph['so_tai_san_gan_nhan'] ?? 0) . ' thiết bị'],
                                            ['nhan' => 'Thiết bị cố định', 'gia_tri' => $chuoiThietBiDayDu],
                                            ['nhan' => 'Trạng thái', 'gia_tri' => (int)($ph['dang_hoat_dong'] ?? 0) === 1 ? 'Đang mở' : 'Tạm đóng'],
                                            ['nhan' => 'Ghi chú', 'gia_tri' => ($ph['ghi_chu'] ?? '') ?: '---'],
                                        ];
                                        $nhanKhoaMoPh = (int)$ph['dang_hoat_dong'] === 1 ? 'Khóa' : 'Mở';
                                        $coTheXoaPh = (int)$ph['so_tai_san_hien_tai'] === 0 && (int)$ph['so_tai_san_gan_nhan'] === 0;
                                        ?>
                                        <button type="button" class="btn-bieu-tuong" title="Xem"
                                            onclick='xemChiTietNhanh(<?= json_encode("Phòng học: " . ($ph["ma_phong"] ?? ""), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>, <?= json_encode($chiTietPh, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'>
                                            <?= icon('eye') ?>
                                        </button>
                                        <button type="button" class="btn-bieu-tuong" title="Sửa"
                                            onclick='moModalSua(<?= json_encode($ph, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'>
                                            <?= icon('pencil') ?>
                                        </button>

                                        <div class="dropdown">
                                            <button type="button" class="btn-bieu-tuong" data-bs-toggle="dropdown" aria-expanded="false" title="Thao tác khác" aria-label="Thao tác khác">⋯</button>
                                            <ul class="dropdown-menu dropdown-menu-end menu-thao-tac-nho">
                                                <li>
                                                    <form action="<?= url('danh-muc/phong-hoc.php') ?>" method="POST" data-xac-nhan="Bạn có chắc muốn đổi trạng thái phòng học này?">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="hanh_dong" value="doi_trang_thai">
                                                        <input type="hidden" name="id" value="<?= (int)$ph['id'] ?>">
                                                        <button type="submit" class="dropdown-item d-flex align-items-center gap-2">
                                                            <?= icon('lock', 'bieu-tuong-sm') ?>
                                                            <span><?= $nhanKhoaMoPh ?></span>
                                                        </button>
                                                    </form>
                                                </li>
                                                <?php if ($coTheXoaPh): ?>
                                                    <li>
                                                        <form action="<?= url('danh-muc/phong-hoc.php') ?>" method="POST" data-xac-nhan="Bạn có chắc muốn XÓA phòng học này?">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="hanh_dong" value="xoa">
                                                            <input type="hidden" name="id" value="<?= (int)$ph['id'] ?>">
                                                            <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2">
                                                                <?= icon('trash-2', 'bieu-tuong-sm') ?>
                                                                <span>Xóa phòng học</span>
                                                            </button>
                                                        </form>
                                                    </li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPhongHoc" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="<?= url('danh-muc/phong-hoc.php') ?>" method="POST" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="hanh_dong" value="luu">
            <input type="hidden" name="id" id="modal_ph_id" value="">

            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="modalPhTieuDe">Thêm phòng học mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-4">
                        <label for="modal_ph_ma" class="nhan-truong">
                            Mã phòng
                        </label>
                        <input type="text" class="o-nhap text-uppercase" id="modal_ph_ma" name="ma_phong" placeholder="Ví dụ: B31.101" required>
                    </div>
                    <div class="col-12 col-md-8">
                        <label for="modal_ph_ten" class="nhan-truong">
                            Tên phòng học
                        </label>
                        <input type="text" class="o-nhap" id="modal_ph_ten" name="ten_phong" placeholder="Ví dụ: Phòng học lý thuyết B31.101" required>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-4">
                        <label for="modal_ph_toanha" class="nhan-truong">Tòa nhà</label>
                        <input type="text" class="o-nhap" id="modal_ph_toanha" name="toa_nha" placeholder="Ví dụ: B31">
                    </div>
                    <div class="col-6 col-md-4">
                        <label for="modal_ph_tang" class="nhan-truong">Tầng</label>
                        <input type="text" class="o-nhap" id="modal_ph_tang" name="tang" placeholder="Ví dụ: 1">
                    </div>
                    <div class="col-12 col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="modal_ph_hoatdong" name="dang_hoat_dong" value="1" checked>
                            <label class="form-check-label fw-semibold small" for="modal_ph_hoatdong">Hoạt động</label>
                        </div>
                    </div>
                </div>

                <div class="the-noi-dung p-3 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <h4 class="tieu-de-khoi mb-0">Thiết bị cố định trong phòng (Hãng / Model)</h4>
                            
                        </div>
                        <button type="button" class="btn btn-sm btn-phu" onclick="themDongThietBi()">
                            <?= icon('plus', 'bieu-tuong-sm') ?>
                            <span>Thêm thiết bị</span>
                        </button>
                    </div>

                    <div id="danhSachThietBiContainer" class="d-flex flex-column gap-2 mt-2">
                    </div>
                </div>
            </div>

            <div class="modal-footer border-top bg-light">
                <button type="button" class="btn btn-phu" data-bs-dismiss="modal">
                    <?= icon('x', 'bieu-tuong-sm') ?>
                    <span>Hủy</span>
                </button>
                <button type="submit" class="btn btn-chinh">
                    <?= icon('save', 'bieu-tuong-sm') ?>
                    <span>Lưu phòng học</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let demThietBi = 0;

    function themDongThietBi(ten = '', hang = '', model = '') {
        const container = document.getElementById('danhSachThietBiContainer');
        const idx = demThietBi++;

        const div = document.createElement('div');
        div.className = 'row g-2 align-items-center bg-white p-2 rounded border dong-thiet-bi';
        div.id = 'dong_tb_' + idx;
        div.innerHTML = `
        <div class="col-12 col-md-4">
            <input type="text" class="o-nhap py-1" name="thiet_bi_phong[${idx}][ten]" 
                   placeholder="Loại TB (VD: Máy lạnh)" value="${escapeHtml(ten)}" required>
        </div>
        <div class="col-6 col-md-4">
            <input type="text" class="o-nhap py-1" name="thiet_bi_phong[${idx}][hang]" 
                   placeholder="Hãng (VD: Daikin)" value="${escapeHtml(hang)}" required>
        </div>
        <div class="col-5 col-md-3">
            <input type="text" class="o-nhap py-1" name="thiet_bi_phong[${idx}][model]" 
                   placeholder="Model (VD: FTKB25W)" value="${escapeHtml(model)}">
        </div>
        <div class="col-1 col-md-1 text-end">
            <button type="button" class="btn btn-sm btn-phu text-danger" onclick="xoaDongThietBi('dong_tb_${idx}')" title="Xóa">
                <?= icon('x', 'bieu-tuong-sm') ?>
            </button>
        </div>
    `;
        container.appendChild(div);
    }

    function xoaDongThietBi(id) {
        const el = document.getElementById(id);
        if (el) el.remove();
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.toString()
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function moModalThem() {
        document.getElementById('modalPhTieuDe').innerText = 'Thêm phòng học mới';
        document.getElementById('modal_ph_id').value = '';
        document.getElementById('modal_ph_ma').value = '';
        document.getElementById('modal_ph_ma').readOnly = false;
        document.getElementById('modal_ph_ten').value = '';
        document.getElementById('modal_ph_toanha').value = '';
        document.getElementById('modal_ph_tang').value = '';
        document.getElementById('modal_ph_hoatdong').checked = true;

        const container = document.getElementById('danhSachThietBiContainer');
        container.innerHTML = '';
        demThietBi = 0;
        themDongThietBi('Máy lạnh', '', '');
        themDongThietBi('Máy chiếu', '', '');
    }

    function moModalSua(ph) {
        document.getElementById('modalPhTieuDe').innerText = 'Chỉnh sửa phòng học: ' + ph.ma_phong;
        document.getElementById('modal_ph_id').value = ph.id;
        document.getElementById('modal_ph_ma').value = ph.ma_phong;
        document.getElementById('modal_ph_ten').value = ph.ten_phong;
        document.getElementById('modal_ph_toanha').value = ph.toa_nha || '';
        document.getElementById('modal_ph_tang').value = ph.tang || '';
        document.getElementById('modal_ph_hoatdong').checked = parseInt(ph.dang_hoat_dong, 10) === 1;

        const container = document.getElementById('danhSachThietBiContainer');
        container.innerHTML = '';
        demThietBi = 0;

        let cacTb = [];
        if (ph.thiet_bi_phong) {
            cacTb = typeof ph.thiet_bi_phong === 'string' ? JSON.parse(ph.thiet_bi_phong) : ph.thiet_bi_phong;
        }

        if (Array.isArray(cacTb) && cacTb.length > 0) {
            cacTb.forEach(tb => {
                themDongThietBi(tb.ten || '', tb.hang || '', tb.model || '');
            });
        } else {
            themDongThietBi('Máy lạnh', '', '');
            themDongThietBi('Máy chiếu', '', '');
        }

        const modal = new bootstrap.Modal(document.getElementById('modalPhongHoc'));
        modal.show();
    }
</script>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>