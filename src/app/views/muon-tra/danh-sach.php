<?php
/**
 * Giao diện Lịch sử Danh sách Phiếu Mượn - Trả.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var list<array<string, mixed>> $danhSachPhieu
 * @var list<array<string, mixed>> $danhSachPhongTruc
 * @var string $tuKhoa
 * @var string $trangThai
 * @var int $phongTrucId
 * @var string $ngayMuon
 * @var int $trang
 * @var int $tongSoTrang
 * @var int $tongSo
 */

$tieuDeTrang = 'Lịch sử mượn - trả';
require dirname(__DIR__) . '/layout/dau-trang.php';

// Nhắc quá hạn (SMS / Email): chỉ hiện khi ít nhất một kênh bật và người dùng là nhân viên có phòng trực
require_once dirname(__DIR__, 2) . '/services/sms-service.php';
$phongTrucSmsId = (int)($nguoiDung['phong_truc_id'] ?? 0);
$hienNutNhacSms = nhac_qua_han_dang_bat() && co_quyen('nghiep_vu_muon_tra') && $phongTrucSmsId > 0;
?>

<div class="thanh-cong-cu-trang">
    <div>
        <h1 class="tieu-de-trang">Lịch sử mượn - trả</h1>
        <div class="mo-ta-phu">Theo dõi toàn bộ nhật ký giao dịch mượn, trả và hiện trạng thiết bị theo thời gian thực.</div>
    </div>
    <div class="d-flex gap-2">
        <?php if (co_quyen('nghiep_vu_muon_tra')): ?>
        <a href="<?= url('muon-tra/tra.php') ?>" class="btn btn-phu">
            <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
            <span>Nhận trả thiết bị</span>
        </a>
        <a href="<?= url('muon-tra/muon.php') ?>" class="btn btn-chinh">
            <?= icon('plus', 'bieu-tuong-sm') ?>
            <span>Lập phiếu mượn mới</span>
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="the-noi-dung p-3 mb-4">
    <form action="<?= url('muon-tra/index.php') ?>" method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-md-6 col-xl-3">
            <label class="nhan-truong">Từ khóa</label>
            <div class="o-tim-kiem">
                <?= icon('search', 'bieu-tuong-sm') ?>
                <input type="text" name="q" class="o-nhap"
                       placeholder="Mã phiếu / họ tên..."
                       value="<?= e($tuKhoa ?? '') ?>">
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <label class="nhan-truong">Trạng thái phiếu</label>
            <select name="trang_thai" class="o-nhap">
                <option value="">Tất cả</option>
                <option value="DANG_MUON" <?= ($trangThai === 'DANG_MUON') ? 'selected' : '' ?>>Đang mượn</option>
                <option value="DA_TRA" <?= ($trangThai === 'DA_TRA') ? 'selected' : '' ?>>Đã trả đủ</option>
                <option value="QUA_HAN" <?= ($trangThai === 'QUA_HAN') ? 'selected' : '' ?>>Quá hạn</option>
            </select>
        </div>

        <div class="col-6 col-md-3 col-xl-3">
            <label class="nhan-truong">Phòng trực</label>
            <?php $laToanTruongMt = in_array(($nguoiDung['vai_tro'] ?? ''), [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true); ?>
            <select name="phong_truc_id" class="o-nhap" <?= (!$laToanTruongMt && !empty($nguoiDung['phong_truc_id'])) ? 'disabled' : '' ?>>
                <?php if ($laToanTruongMt): ?>
                    <option value="">Tất cả phòng trực</option>
                <?php endif; ?>
                <?php foreach ($danhSachPhongTruc as $pt): ?>
                    <option value="<?= (int)$pt['id'] ?>" <?= ((int)$phongTrucId === (int)$pt['id']) ? 'selected' : '' ?>>
                        <?= e($pt['ten_phong_truc']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <label class="nhan-truong">Ngày mượn</label>
            <input type="date" name="ngay_muon" class="o-nhap" value="<?= e($ngayMuon ?? '') ?>">
        </div>

        <div class="col-6 col-md-4 col-xl-2 d-flex gap-2">
            <button type="submit" class="btn btn-chinh flex-grow-1 px-2">
                <?= icon('search', 'bieu-tuong-sm') ?>
                <span>Tra cứu</span>
            </button>
            <a href="<?= url('muon-tra/index.php') ?>" class="btn btn-phu flex-shrink-0 px-2" title="Xóa bộ lọc" aria-label="Xóa bộ lọc">
                <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
            </a>
        </div>
    </form>
</div>

<div class="the-noi-dung mb-4">
    <div class="the-noi-dung-dau d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="tieu-de-khoi mb-0">Danh sách kết quả mượn - trả</h3>
        <div class="d-flex align-items-center gap-2">
            <?php if ($hienNutNhacSms): ?>
                <div id="cauHinhNhacSms" class="d-none"
                     data-api="<?= e(url('api/gui-sms-qua-han.php')) ?>"
                     data-csrf="<?= e(csrf_token()) ?>"></div>
                <button type="button" class="btn btn-sm btn-phu" data-nhac-sms="tat-ca">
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
                    <?php if (empty($danhSachPhieu)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Không tìm thấy phiếu mượn nào phù hợp với điều kiện tra cứu.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachPhieu as $pm): ?>
                            <?php
                            $soTb = (int)($pm['tong_so_thiet_bi'] ?? 0);
                            $soChuaTra = (int)($pm['so_chua_tra'] ?? 0);
                            $quaHan = ($pm['trang_thai'] === 'DANG_MUON' && !empty($pm['han_tra']) && strtotime((string)$pm['han_tra']) < time());
                            $traMotPhan = ($pm['trang_thai'] === 'DANG_MUON' && $soChuaTra < $soTb && $soChuaTra > 0);
                            ?>
                            <tr>
                                <td class="fw-semibold text-primary text-nowrap">
                                    <?= e($pm['ma_phieu']) ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-secondary small text-nowrap"><?= e($pm['ma_so_truong']) ?></div>
                                    <div class="fw-medium text-dark text-nowrap"><?= e($pm['ten_nguoi_muon']) ?></div>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge bg-light text-dark border"><?= e($pm['ma_phong']) ?></span>
                                    <?php if (!empty($pm['ma_phong_truc'])): ?>
                                        <div class="text-muted small text-nowrap mt-1"><?= e($pm['ma_phong_truc']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-bold text-nowrap">
                                    <?= $soTb ?>
                                </td>
                                <td class="text-nowrap">
                                    <div class="small fw-semibold text-nowrap"><?= !empty($pm['thoi_gian_muon']) ? date('d/m - H:i', strtotime((string)$pm['thoi_gian_muon'])) : '-' ?></div>
                                    <div class="small text-muted text-nowrap"><?= !empty($pm['han_tra']) ? date('d/m - H:i', strtotime((string)$pm['han_tra'])) : '-' ?></div>
                                </td>
                                <td class="text-nowrap">
                                    <?php if ($pm['trang_thai'] === 'DA_TRA'): ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">Đã trả đủ</span>
                                    <?php elseif ($quaHan): ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Quá hạn</span>
                                    <?php elseif ($traMotPhan): ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Trả một phần</span>
                                        <div class="text-muted small mt-1 text-nowrap">Còn <?= $soChuaTra ?> thiết bị</div>
                                    <?php else: ?>
                                        <span class="huy-hieu-tt huy-hieu-tt-chinh">Đang mượn</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-2 align-items-center text-nowrap">
                                        <?php if ($quaHan && $hienNutNhacSms && (int)$pm['phong_truc_id'] === $phongTrucSmsId): ?>
                                            <button type="button" class="btn-vien-thuoc" data-nhac-sms="phieu"
                                                    data-phieu-id="<?= (int)$pm['id'] ?>"
                                                    data-ma-phieu="<?= e($pm['ma_phieu']) ?>"
                                                    title="Gửi nhắc trả thiết bị quá hạn (SMS / Email)">
                                                <?= icon('bell', 'bieu-tuong-sm') ?>
                                                <span>Nhắc trả</span>
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($pm['trang_thai'] === 'DANG_MUON' && co_quyen('nghiep_vu_muon_tra')): ?>
                                            <a href="<?= url('muon-tra/tra.php?ma_phieu=' . urlencode($pm['ma_phieu_muon'])) ?>" class="btn-vien-thuoc">
                                                <span>Nhận trả</span>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= url('muon-tra/chi-tiet.php?id=' . (int)$pm['id']) ?>" class="btn-vien-thuoc">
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

    <?php if ($tongSoTrang > 1): ?>
        <div class="the-noi-dung-chan d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="mo-ta-phu mb-0">
                Trang <?= (int)$trang ?> / <?= (int)$tongSoTrang ?> (<?= (int)$tongSo ?> phiếu)
            </div>
            <div class="d-flex align-items-center gap-1">
                <?php if ($trang > 1): ?>
                    <a href="<?= url('muon-tra/index.php?' . http_build_query(array_merge($_GET, ['trang' => $trang - 1]))) ?>" class="btn btn-sm btn-phu">Trước</a>
                <?php else: ?>
                    <button type="button" class="btn btn-sm btn-phu" disabled>Trước</button>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $tongSoTrang; $i++): ?>
                    <?php if ($i === $trang): ?>
                        <span class="btn btn-sm btn-chinh"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= url('muon-tra/index.php?' . http_build_query(array_merge($_GET, ['trang' => $i]))) ?>" class="btn btn-sm btn-phu"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($trang < $tongSoTrang): ?>
                    <a href="<?= url('muon-tra/index.php?' . http_build_query(array_merge($_GET, ['trang' => $trang + 1]))) ?>" class="btn btn-sm btn-phu">Sau</a>
                <?php else: ?>
                    <button type="button" class="btn btn-sm btn-phu" disabled>Sau</button>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($hienNutNhacSms): ?>
<script>
    // Nhắc SMS phiếu quá hạn: xác nhận qua #modalXacNhan, gọi api/gui-sms-qua-han.php, hiện kết quả bằng thông báo nổi của hệ thống
    (function () {
        if (window.__daGanNhacSms) return;
        window.__daGanNhacSms = true;

        let hanhDongChoXacNhan = null;

        function hienThongBaoNhacSms(noiDung, laThanhCong) {
            const spriteHref = (document.querySelector('svg.bieu-tuong use')?.getAttribute('href') || '').split('#')[0];
            const el = document.createElement('div');
            el.className = 'alert ' + (laThanhCong ? 'alert-success thong-bao-xanh' : 'alert-danger thong-bao-do') + ' thong-bao-tha-xuong alert-dismissible fade show mb-3';
            el.setAttribute('role', 'alert');
            el.innerHTML = `
                <div class="tb-icon-vong" aria-hidden="true">
                    <svg class="bieu-tuong" aria-hidden="true" focusable="false"><use href="${spriteHref}#${laThanhCong ? 'check-circle-2' : 'alert-circle'}"/></svg>
                </div>
                <div class="tb-than flex-grow-1 min-w-0">
                    <div class="tb-tieu-de"></div>
                    <div class="tb-noi-dung"></div>
                </div>
                <button type="button" class="btn-close tb-nut-dong" data-bs-dismiss="alert" aria-label="Đóng"></button>
                <span class="tb-tien-trinh" aria-hidden="true"></span>`;
            el.querySelector('.tb-tieu-de').textContent = laThanhCong ? 'Thành công' : 'Thông báo';
            el.querySelector('.tb-noi-dung').textContent = noiDung;
            document.querySelectorAll('.thong-bao-tha-xuong[data-nhac-sms-tb]').forEach(function (cu) { cu.remove(); });
            el.setAttribute('data-nhac-sms-tb', '1');
            (document.querySelector('main.noi-dung-chinh') || document.body).prepend(el);
            setTimeout(function () {
                if (!document.body.contains(el)) return;
                if (typeof bootstrap !== 'undefined') {
                    bootstrap.Alert.getOrCreateInstance(el).close();
                } else {
                    el.remove();
                }
            }, 6000);
        }

        function xacNhanNhacSms(thongDiep, hanhDong) {
            const modalEl = document.getElementById('modalXacNhan');
            const noiDungEl = document.getElementById('modalXacNhanNoiDung');
            const btnDongY = document.getElementById('btnDongYXacNhan');
            if (!modalEl || !noiDungEl || !btnDongY || typeof bootstrap === 'undefined') {
                if (window.confirm(thongDiep)) hanhDong();
                return;
            }
            noiDungEl.textContent = thongDiep;
            btnDongY.className = 'btn btn-chinh';
            hanhDongChoXacNhan = hanhDong;
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }

        async function guiNhacSms(nut, phieuId) {
            const cauHinh = document.getElementById('cauHinhNhacSms');
            if (!cauHinh) return;
            const nhan = nut.querySelector('span');
            const nhanCu = nhan ? nhan.textContent : '';
            nut.disabled = true;
            if (nhan) nhan.textContent = 'Đang gửi...';

            const duLieu = new FormData();
            duLieu.append('csrf_token', cauHinh.dataset.csrf || '');
            if (phieuId) {
                duLieu.append('phieu_id', phieuId);
            } else {
                duLieu.append('tat_ca', '1');
            }

            try {
                const res = await fetch(cauHinh.dataset.api, {
                    method: 'POST',
                    body: duLieu,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                let kq = null;
                try { kq = await res.json(); } catch (e) { kq = null; }
                hienThongBaoNhacSms(
                    kq && kq.thong_bao ? kq.thong_bao : 'Không gửi được yêu cầu nhắc SMS (mã ' + res.status + ').',
                    !!(kq && kq.thanh_cong)
                );
            } catch (e) {
                hienThongBaoNhacSms('Không kết nối được máy chủ. Vui lòng thử lại.', false);
            } finally {
                nut.disabled = false;
                if (nhan) nhan.textContent = nhanCu;
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const btnDongY = document.getElementById('btnDongYXacNhan');
            const modalEl = document.getElementById('modalXacNhan');
            if (btnDongY) {
                btnDongY.addEventListener('click', function () {
                    if (!hanhDongChoXacNhan) return;
                    const hanhDong = hanhDongChoXacNhan;
                    hanhDongChoXacNhan = null;
                    hanhDong();
                });
            }
            if (modalEl) {
                modalEl.addEventListener('hidden.bs.modal', function () { hanhDongChoXacNhan = null; });
            }
        });

        // Ủy quyền sự kiện để nút vẫn hoạt động sau khi bảng được làm mới bằng bộ lọc tự động
        document.addEventListener('click', function (e) {
            const nut = e.target.closest('[data-nhac-sms]');
            if (!nut || nut.disabled) return;
            e.preventDefault();

            if (nut.dataset.nhacSms === 'tat-ca') {
                xacNhanNhacSms('Gửi nhắc trả (SMS / Email đang bật) cho tất cả phiếu quá hạn của phòng trực? Mỗi lượt tối đa 20 phiếu; phiếu vừa nhắc gần đây hoặc đã nhắc đủ số lần sẽ được bỏ qua.', function () {
                    guiNhacSms(nut, '');
                });
            } else {
                xacNhanNhacSms('Gửi nhắc người mượn trả thiết bị quá hạn cho phiếu ' + (nut.dataset.maPhieu || '') + '?', function () {
                    guiNhacSms(nut, nut.dataset.phieuId || '');
                });
            }
        });
    })();
</script>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>
