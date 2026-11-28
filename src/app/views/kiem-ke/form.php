<?php
/**
 * Giao diện: Mở đợt kiểm kê tài sản mới cho phòng trực (G8).
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var list<array<string, mixed>> $danhSachPhongTruc
 * @var array<string, string> $duLieu
 * @var string $loi
 * @var array<string, mixed> $nguoiDung
 * @var int $phongTrucId
 */

$tieuDeTrang = 'Mở đợt kiểm kê';
require dirname(__DIR__) . '/layout/dau-trang.php';
?>

<div class="thanh-cong-cu-trang">
    <div class="d-flex align-items-center gap-3">
        <div class="hop-icon-trang">
            <?= icon('clipboard-check') ?>
        </div>
        <div>
            <h1 class="tieu-de-trang mb-1">Mở đợt kiểm kê tài sản</h1>
            <div class="mo-ta-phu">Chụp dữ liệu sổ sách tài sản của phòng trực và thiết lập bàn làm việc đối chiếu thực tế.</div>
        </div>
    </div>
    <div>
        <a href="<?= url('kiem-ke/index.php') ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại danh sách</span>
        </a>
    </div>
</div>

<?php if ($loi !== ''): ?>
    <div class="alert alert-danger mb-4" role="alert">
        <?= icon('alert-circle', 'bieu-tuong-md') ?>
        <div class="flex-grow-1"><?= e($loi) ?></div>
    </div>
<?php endif; ?>

<div class="khung-bieu-mau">
    <div class="card the-noi-dung">
        <div class="card-body p-4">
            <form action="<?= url('kiem-ke/tao.php') ?>" method="POST" id="formTaoKiemKe">
                <input type="hidden" name="csrf_token" value="<?= e(tao_csrf_token()) ?>">

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-5">
                        <label class="form-label">Phòng trực áp dụng <span class="text-danger">*</span></label>
                        <?php if ($nguoiDung['vai_tro'] === VAI_TRO_QUAN_TRI): ?>
                            <select name="phong_truc_id" class="form-select" required>
                                <?php foreach ($danhSachPhongTruc as $pt): ?>
                                    <option value="<?= (int)$pt['id'] ?>" <?= ($phongTrucId === (int)$pt['id']) ? 'selected' : '' ?>>
                                        <?= e($pt['ten_phong_truc']) ?> (<?= e($pt['ma_phong_truc']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="hidden" name="phong_truc_id" value="<?= $phongTrucId ?>">
                            <input type="text" class="form-control bg-light" readonly
                                   value="<?= e($nguoiDung['ten_phong_truc'] ?? ('Phòng trực #' . $phongTrucId)) ?>">
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-md-7">
                        <label class="form-label">Tên đợt kiểm kê <span class="text-danger">*</span></label>
                        <input type="text" name="ten_dot_kiem_ke" class="form-control" required maxlength="150"
                               placeholder="Ví dụ: Kiểm kê thiết bị cuối buổi trực sáng"
                               value="<?= e($duLieu['ten_dot_kiem_ke']) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Hình thức kiểm kê <span class="text-danger">*</span></label>
                    <div class="row g-2">
                        <div class="col-12 col-md-4">
                            <label class="the-loai-kk h-100 <?= ($duLieu['loai_kiem_ke'] === LOAI_KIEM_KE_CUOI_BUOI) ? 'dang-chon' : '' ?>">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold text-dark d-inline-flex align-items-center gap-2">
                                        <?= icon('calendar', 'bieu-tuong-sm text-primary') ?>
                                        <span>Cuối buổi trực</span>
                                    </span>
                                    <input class="form-check-input m-0 radio-loai-kk" type="radio" name="loai_kiem_ke" id="loaiCuoiBuoi"
                                           value="<?= LOAI_KIEM_KE_CUOI_BUOI ?>" <?= ($duLieu['loai_kiem_ke'] === LOAI_KIEM_KE_CUOI_BUOI) ? 'checked' : '' ?>>
                                </div>
                                <small class="mo-ta-phu d-block">Đối chiếu nhanh cuối ca sau khi thu hồi thiết bị.</small>
                            </label>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="the-loai-kk h-100 <?= ($duLieu['loai_kiem_ke'] === LOAI_KIEM_KE_DINH_KY) ? 'dang-chon' : '' ?>">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold text-dark d-inline-flex align-items-center gap-2">
                                        <?= icon('clock', 'bieu-tuong-sm text-primary') ?>
                                        <span>Định kỳ</span>
                                    </span>
                                    <input class="form-check-input m-0 radio-loai-kk" type="radio" name="loai_kiem_ke" id="loaiDinhKy"
                                           value="<?= LOAI_KIEM_KE_DINH_KY ?>" <?= ($duLieu['loai_kiem_ke'] === LOAI_KIEM_KE_DINH_KY) ? 'checked' : '' ?>>
                                </div>
                                <small class="mo-ta-phu d-block">Kiểm kê theo tháng, quý hoặc cuối học kỳ.</small>
                            </label>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="the-loai-kk h-100 <?= ($duLieu['loai_kiem_ke'] === LOAI_KIEM_KE_DOT_XUAT) ? 'dang-chon' : '' ?>">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold text-dark d-inline-flex align-items-center gap-2">
                                        <?= icon('alert-triangle', 'bieu-tuong-sm text-primary') ?>
                                        <span>Đột xuất</span>
                                    </span>
                                    <input class="form-check-input m-0 radio-loai-kk" type="radio" name="loai_kiem_ke" id="loaiDotXuat"
                                           value="<?= LOAI_KIEM_KE_DOT_XUAT ?>" <?= ($duLieu['loai_kiem_ke'] === LOAI_KIEM_KE_DOT_XUAT) ? 'checked' : '' ?>>
                                </div>
                                <small class="mo-ta-phu d-block">Kiểm tra đột xuất theo yêu cầu quản lý.</small>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Ghi chú / Mục đích kiểm kê</label>
                    <textarea name="ghi_chu" class="form-control" rows="2" maxlength="2000"
                              placeholder="Ghi chú mục đích hoặc lưu ý (nếu có)..."><?= e($duLieu['ghi_chu']) ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label mb-2">Quy trình kiểm kê</label>
                    <div class="row g-2">
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge rounded-pill text-bg-primary">1</span>
                                    <span class="fw-semibold text-dark small">Chụp sổ sách</span>
                                </div>
                                <div class="mo-ta-phu">Ghi nhận trạng thái toàn bộ tài sản phòng trực tại thời điểm mở đợt.</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge rounded-pill text-bg-primary">2</span>
                                    <span class="fw-semibold text-dark small">Tạm khóa mượn</span>
                                </div>
                                <div class="mo-ta-phu">Tạm dừng mượn mới và điều chuyển; nhận trả vẫn hoạt động bình thường.</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge rounded-pill text-bg-primary">3</span>
                                    <span class="fw-semibold text-dark small">Quét đối chiếu</span>
                                </div>
                                <div class="mo-ta-phu">Quét QR kiểm tra thực tế; thiết bị đang mượn được tự động ghi nhận.</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge rounded-pill text-bg-primary">4</span>
                                    <span class="fw-semibold text-dark small">Chốt & ghi sự cố</span>
                                </div>
                                <div class="mo-ta-phu">Xuất biên bản kiểm kê và tự động tạo sự cố nếu có mất, hỏng, sai phòng.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-end gap-2 pt-3 border-top">
                    <a href="<?= url('kiem-ke/index.php') ?>" class="btn btn-phu">
                        <?= icon('x', 'bieu-tuong-sm') ?>
                        <span>Hủy bỏ</span>
                    </a>
                    <button type="submit" class="btn btn-chinh">
                        <?= icon('save', 'bieu-tuong-sm') ?>
                        <span>Bắt đầu mở đợt kiểm kê</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.radio-loai-kk').forEach(function(rb) {
    rb.addEventListener('change', function() {
        document.querySelectorAll('.the-loai-kk').forEach(function(card) {
            card.classList.remove('dang-chon');
        });
        if (rb.checked) {
            const parentCard = rb.closest('.the-loai-kk');
            if (parentCard) parentCard.classList.add('dang-chon');
        }
    });
});
</script>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>
