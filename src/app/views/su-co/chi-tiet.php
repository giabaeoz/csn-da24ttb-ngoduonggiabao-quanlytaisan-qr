<?php
/**
 * Giao diện: Chi tiết sự cố tài sản & Tiếp nhận / Hoàn tất xử lý sự cố - Chuẩn Design System
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, mixed> $suCo
 * @var list<array<string, mixed>> $danhSachPhongHoc
 */

$tieuDeTrang = 'Chi tiết sự cố: ' . ($suCo['ma_su_co'] ?? '');
require dirname(__DIR__) . '/layout/dau-trang.php';

$chuaXuLy = ($suCo['trang_thai'] === 'CHUA_XU_LY');
$dangXuLy = ($suCo['trang_thai'] === 'DANG_XU_LY');
$daXuLy = ($suCo['trang_thai'] === 'DA_XU_LY');
$coQuyenXuLy = co_quyen('xu_ly_su_co');
?>

<div class="thanh-cong-cu-trang">
    <div>
        <h1 class="tieu-de-trang mb-0">Sự cố: <?= e($suCo['ma_su_co']) ?></h1>
        
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= e(url_quay_lai('su-co/index.php')) ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Quay lại</span>
        </a>
        <?php if ($coQuyenXuLy && $suCo['trang_thai_tai_san'] !== 'DANG_MUON'): ?>
            <button type="button" class="btn btn-phu" data-bs-toggle="modal" data-bs-target="#modalDoiTrangThai">
                <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
                <span>Đổi trạng thái thiết bị</span>
            </button>
        <?php endif; ?>
        <?php if (!$daXuLy && $coQuyenXuLy): ?>
            <?php if ($chuaXuLy): ?>
                <form action="<?= url('su-co/chi-tiet.php?id=' . $suCo['id']) ?>" method="POST" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= e(tao_csrf_token()) ?>">
                    <input type="hidden" name="hanh_dong" value="tiep_nhan">
                    <button type="submit" class="btn btn-chinh">
                        <?= icon('wrench', 'bieu-tuong-sm') ?>
                        <span>Tiếp nhận xử lý</span>
                    </button>
                </form>
            <?php endif; ?>
            <button type="button" class="btn btn-chinh" data-bs-toggle="modal" data-bs-target="#modalHoanTatXuLy">
                <?= icon('check-circle-2', 'bieu-tuong-sm') ?>
                <span>Hoàn tất khắc phục</span>
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <div class="the-noi-dung mb-3">
            <div class="the-noi-dung-dau d-flex justify-content-between align-items-center">
                <h3 class="tieu-de-khoi mb-0">Hiện trạng sự cố</h3>
                <div>
                    <?php if ($daXuLy): ?>
                        <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">Đã xử lý xong</span>
                    <?php elseif ($dangXuLy): ?>
                        <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Đang xử lý</span>
                    <?php else: ?>
                        <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Chưa xử lý</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="the-noi-dung-than p-4">
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <div class="text-muted small">Phân loại sự cố</div>
                        <div class="mt-1">
                            <?php if ($suCo['loai_su_co'] === 'HU_HONG'): ?>
                                <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Hư hỏng kỹ thuật</span>
                            <?php elseif ($suCo['loai_su_co'] === 'MAT'): ?>
                                <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Mất / Thất lạc</span>
                            <?php elseif ($suCo['loai_su_co'] === 'SAI_VI_TRI'): ?>
                                <span class="huy-hieu-tt huy-hieu-tt-canh-bao">Sai vị trí phòng</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="text-muted small">Nguồn phát sinh sự cố</div>
                        <div class="mt-1">
                            <?php if ($suCo['ma_phieu_muon']): ?>
                                <a href="<?= url('muon-tra/chi-tiet.php?id=' . (int)$suCo['phieu_muon_id']) ?>" class="badge bg-light text-primary border text-decoration-none">
                                    Phiếu trả: <?= e($suCo['ma_phieu_muon']) ?>
                                </a>
                            <?php elseif ($suCo['ma_dot_kiem_ke']): ?>
                                <a href="<?= url('kiem-ke/chi-tiet.php?id=' . (int)$suCo['dot_kiem_ke_id']) ?>" class="badge bg-light text-warning-emphasis border text-decoration-none">
                                    Đợt kiểm kê: <?= e($suCo['ma_dot_kiem_ke']) ?>
                                </a>
                            <?php else: ?>
                                <span class="badge bg-light text-secondary border">
                                    Báo cáo trực tiếp
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="text-muted small">Thời gian phát hiện</div>
                        <div class="fw-semibold text-dark mt-1">
                            <?= dinh_dang_ngay_gio($suCo['thoi_gian_phat_hien']) ?>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="text-muted small">Cán bộ phát hiện</div>
                        <div class="fw-semibold text-dark mt-1">
                            <?= e($suCo['ho_ten_nguoi_lap']) ?> (<?= e($suCo['ma_nhan_vien_lap']) ?>)
                        </div>
                    </div>
                </div>

                <div class="border-top pt-3">
                    <label class="nhan-truong">Mô tả hiện trạng sự cố:</label>
                    <div class="p-3 bg-light rounded border text-dark van-ban-giu-dong"><?= e($suCo['mo_ta']) ?></div>
                </div>
            </div>
        </div>

        <?php if ($daXuLy): ?>
            <div class="the-noi-dung mb-3 border-start border-success border-4">
                <div class="the-noi-dung-dau">
                    <h3 class="tieu-de-khoi mb-0 text-success">Biên bản kết quả giải quyết & khắc phục</h3>
                </div>
                <div class="the-noi-dung-than p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <div class="text-muted small">Thời gian hoàn tất xử lý</div>
                            <div class="fw-bold text-dark mt-1">
                                <?= dinh_dang_ngay_gio($suCo['thoi_gian_xu_ly']) ?>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small">Trạng thái hiện tại của thiết bị</div>
                            <div class="mt-1">
                                <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">
                                    <?= e(nhan_trang_thai_tai_san($suCo['trang_thai_tai_san'])) ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="border-top pt-3">
                        <label class="nhan-truong">Biện pháp khắc phục / Kết quả giải quyết:</label>
                        <div class="p-3 bg-light rounded border text-dark van-ban-giu-dong"><?= e($suCo['ket_qua_xu_ly']) ?></div>
                    </div>
                </div>
            </div>
        <?php elseif ($dangXuLy): ?>
            <div class="the-noi-dung p-3 mb-3 bg-light border-start border-warning border-4">
                <div class="fw-semibold text-warning-emphasis mb-1">Sự cố đang trong quá trình xử lý & khắc phục</div>
                <div class="small text-muted">
                    Thiết bị đang được gửi đi bảo hành, sửa chữa linh kiện hoặc điều chỉnh vị trí. Sau khi hoàn thành, hãy nhấn <strong>Hoàn tất khắc phục</strong> để cập nhật kết quả và phục hồi thiết bị.
                </div>
            </div>
        <?php endif; ?>

        <div class="the-noi-dung mb-3">
            <div class="the-noi-dung-dau d-flex justify-content-between align-items-center">
                <h3 class="tieu-de-khoi mb-0">Lịch sử thay đổi trạng thái thiết bị</h3>
                <span class="badge bg-light text-secondary border"><?= count($lichSuTrangThai ?? []) ?></span>
            </div>
            <div class="the-noi-dung-than p-0">
                <?php if (empty($lichSuTrangThai)): ?>
                    <div class="p-4 text-center text-muted small">Chưa có thay đổi trạng thái nào.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="bang-du-lieu mb-0">
                            <thead>
                                <tr>
                                    <th>Thời gian</th>
                                    <th>Trạng thái</th>
                                    <th>Tình trạng</th>
                                    <th>Lý do</th>
                                    <th>Người thực hiện</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lichSuTrangThai as $ls): ?>
                                    <tr>
                                        <td class="text-nowrap small"><?= dinh_dang_ngay_gio($ls['tao_luc']) ?></td>
                                        <td class="small text-nowrap">
                                            <?= e(nhan_trang_thai_tai_san($ls['trang_thai_cu'])) ?> → <strong><?= e(nhan_trang_thai_tai_san($ls['trang_thai_moi'])) ?></strong>
                                        </td>
                                        <td class="small text-nowrap">
                                            <?php $nhanTt = ['TOT' => 'Tốt', 'HU_HONG' => 'Hư hỏng', 'MAT' => 'Mất']; ?>
                                            <?= e($nhanTt[$ls['tinh_trang_cu']] ?? $ls['tinh_trang_cu']) ?> → <strong><?= e($nhanTt[$ls['tinh_trang_moi']] ?? $ls['tinh_trang_moi']) ?></strong>
                                        </td>
                                        <td class="small"><?= e($ls['ghi_chu']) ?></td>
                                        <td class="small text-nowrap"><?= e($ls['ho_ten']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="the-noi-dung mb-3">
            <div class="the-noi-dung-dau d-flex justify-content-between align-items-center">
                <h3 class="tieu-de-khoi mb-0">Thông tin thiết bị</h3>
                <a href="<?= url('tai-san/chi-tiet.php?id=' . (int)$suCo['tai_san_id']) ?>" class="btn btn-sm btn-phu" target="_blank">
                    Hồ sơ thiết bị
                </a>
            </div>
            <div class="the-noi-dung-than p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <?= tai_san_anh_nho($suCo['hinh_anh'] ?? null, (string)$suCo['ten_tai_san'], 64) ?>
                    <div>
                        <div class="fw-bold font-monospace text-primary fs-5"><?= e($suCo['ma_tai_san']) ?></div>
                        <div class="fw-semibold text-dark fs-6 mt-1"><?= e($suCo['ten_tai_san']) ?></div>
                    </div>
                </div>

                <div class="row g-2 border-top pt-2 small">
                    <div class="col-6 text-muted">Loại thiết bị:</div>
                    <div class="col-6 fw-semibold text-end"><?= e($suCo['ten_loai_tai_san'] ?? 'Thiết bị') ?></div>

                    <div class="col-6 text-muted">Hãng / Model:</div>
                    <div class="col-6 fw-semibold text-end"><?= e(trim(($suCo['hang_san_xuat'] ?? '') . ' ' . ($suCo['model'] ?? ''))) ?: '-' ?></div>

                    <div class="col-6 text-muted">Phòng trực quản lý:</div>
                    <div class="col-6 fw-semibold text-end"><?= e($suCo['ten_phong_truc'] ?? 'Kho trực') ?></div>

                    <div class="col-6 text-muted">Vị trí phòng hiện tại:</div>
                    <div class="col-6 fw-semibold text-end"><?= e($suCo['ma_phong_hien_tai'] ?? 'Kho trực phòng trực') ?></div>

                    <div class="col-6 text-muted">Tình trạng máy:</div>
                    <div class="col-6 text-end">
                        <?php if ($suCo['tinh_trang_tai_san'] === 'TOT'): ?>
                            <span class="huy-hieu-tt huy-hieu-tt-thanh-cong">Tốt</span>
                        <?php else: ?>
                            <span class="huy-hieu-tt huy-hieu-tt-nguy-hiem">Hư hỏng</span>
                        <?php endif; ?>
                    </div>

                    <div class="col-6 text-muted">Trạng thái máy:</div>
                    <div class="col-6 text-end">
                        <span class="badge bg-light text-dark border">
                            <?= e(nhan_trang_thai_tai_san($suCo['trang_thai_tai_san'])) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($coQuyenXuLy && $suCo['trang_thai_tai_san'] !== 'DANG_MUON'): ?>
<div class="modal fade" id="modalDoiTrangThai" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Đổi trạng thái thiết bị</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('su-co/chi-tiet.php?id=' . $suCo['id']) ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(tao_csrf_token()) ?>">
                <input type="hidden" name="hanh_dong" value="doi_trang_thai">
                <div class="modal-body p-4">
                    <div class="mo-ta-phu mb-3">
                        Hiện tại: <strong><?= e(nhan_trang_thai_tai_san($suCo['trang_thai_tai_san'])) ?></strong>
                        / <?= $suCo['tinh_trang_tai_san'] === 'TOT' ? 'Tốt' : ($suCo['tinh_trang_tai_san'] === 'MAT' ? 'Mất' : 'Hư hỏng') ?>.
                        Mọi thay đổi sẽ được lưu vào lịch sử.
                    </div>
                    <div class="mb-3">
                        <label class="nhan-truong">Trạng thái mới</label>
                        <select name="trang_thai_tai_san" class="o-nhap" required>
                            <?php foreach (['SAN_SANG', 'BAO_TRI', 'NGUNG_SU_DUNG'] as $tt): ?>
                                <option value="<?= $tt ?>" <?= $suCo['trang_thai_tai_san'] === $tt ? 'selected' : '' ?>><?= e(nhan_trang_thai_tai_san($tt)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="nhan-truong">Tình trạng mới</label>
                        <select name="tinh_trang_tai_san" class="o-nhap" required>
                            <option value="TOT" <?= $suCo['tinh_trang_tai_san'] === 'TOT' ? 'selected' : '' ?>>Tốt</option>
                            <option value="HU_HONG" <?= $suCo['tinh_trang_tai_san'] === 'HU_HONG' ? 'selected' : '' ?>>Hư hỏng</option>
                            <option value="MAT" <?= $suCo['tinh_trang_tai_san'] === 'MAT' ? 'selected' : '' ?>>Mất</option>
                        </select>
                    </div>
                    <div>
                        <label class="nhan-truong">Lý do thay đổi</label>
                        <textarea name="ghi_chu" class="o-nhap" rows="3" required maxlength="500" placeholder="Vd: Gửi bảo hành ngày..., chờ linh kiện..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-phu" data-bs-dismiss="modal"><span>Đóng</span></button>
                    <button type="submit" class="btn btn-chinh">
                        <?= icon('save', 'bieu-tuong-sm') ?>
                        <span>Lưu thay đổi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!$daXuLy && $coQuyenXuLy): ?>
<div class="modal fade" id="modalHoanTatXuLy" tabindex="-1" aria-labelledby="modalHoanTatXuLyLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="modalHoanTatXuLyLabel">
                    Hoàn tất xử lý sự cố [<?= e($suCo['ma_su_co']) ?>]
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('su-co/chi-tiet.php?id=' . $suCo['id']) ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(tao_csrf_token()) ?>">
                <input type="hidden" name="hanh_dong" value="hoan_tat">

                <div class="modal-body p-4">
                    <div class="mo-ta-phu mb-3">
                        Ghi nhận chi tiết kết quả sửa chữa, giải trình hoặc thay thế linh kiện cho thiết bị <strong><?= e($suCo['ten_tai_san']) ?></strong>.
                    </div>

                    <?php
                    $hinhThucTheoLoai = [
                        'HU_HONG' => [
                            'SUA_TAI_CHO'    => ['Sửa chữa tại chỗ', 'SAN_SANG', 'TOT'],
                            'THAY_LINH_KIEN' => ['Thay thế linh kiện', 'SAN_SANG', 'TOT'],
                            'BAO_HANH'       => ['Gửi bảo hành / sửa chữa bên ngoài (chờ nhận lại)', 'BAO_TRI', 'HU_HONG'],
                            'DE_NGHI_THANH_LY' => ['Hỏng hoàn toàn - đề nghị thanh lý', 'NGUNG_SU_DUNG', 'HU_HONG'],
                        ],
                        'MAT' => [
                            'TIM_THAY'       => ['Đã tìm thấy thiết bị', 'SAN_SANG', 'TOT'],
                            'XAC_NHAN_MAT'   => ['Xác nhận mất vĩnh viễn (lập biên bản / đề nghị bồi thường)', 'NGUNG_SU_DUNG', 'HU_HONG'],
                        ],
                        'SAI_VI_TRI' => [
                            'DIEU_CHUYEN_LAI' => ['Đã điều chuyển về đúng vị trí', 'SAN_SANG', 'TOT'],
                            'CAP_NHAT_VI_TRI' => ['Xác nhận vị trí mới hợp lệ, cập nhật hồ sơ', 'SAN_SANG', 'TOT'],
                        ],
                    ];
                    $dsHinhThuc = $hinhThucTheoLoai[$suCo['loai_su_co']] ?? $hinhThucTheoLoai['HU_HONG'];
                    $laHuHong = ($suCo['loai_su_co'] === 'HU_HONG');
                    ?>
                    <div class="p-3 bg-light rounded border mb-3 small">
                        <strong>Sự cố ban đầu:</strong> <?= e($suCo['mo_ta']) ?>
                    </div>

                    <div class="mb-3">
                        <label class="nhan-truong">Hình thức xử lý</label>
                        <select name="hinh_thuc_xu_ly" id="hinhThucXuLy" class="o-nhap" required>
                            <?php foreach ($dsHinhThuc as $ma => $h): ?>
                                <option value="<?= e($ma) ?>" data-trang-thai="<?= e($h[1]) ?>" data-tinh-trang="<?= e($h[2]) ?>"><?= e($h[0]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="nhan-truong">Đơn vị / Người thực hiện</label>
                            <input type="text" name="don_vi_xu_ly" class="o-nhap" maxlength="150" placeholder="Vd: Tổ kỹ thuật, Công ty ABC...">
                        </div>
                        <?php if ($laHuHong): ?>
                        <div class="col-md-6">
                            <label class="nhan-truong">Chi phí (VNĐ)</label>
                            <input type="number" name="chi_phi" class="o-nhap" min="0" step="1000" placeholder="0">
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="nhan-truong">Nguyên nhân <?= $laHuHong ? '(nếu xác định được)' : '' ?></label>
                        <input type="text" name="nguyen_nhan" class="o-nhap" maxlength="300" placeholder="Vd: Hao mòn, va đập, quên trả lại, để nhầm phòng...">
                    </div>

                    <div class="mb-3">
                        <label class="nhan-truong">Chi tiết kết quả xử lý / Khắc phục</label>
                        <textarea name="ket_qua_xu_ly" class="o-nhap" rows="4" required maxlength="1200"
                                  placeholder="Mô tả cụ thể các bước đã thực hiện và kết quả..."></textarea>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="nhan-truong">Tình trạng hoạt động sau xử lý</label>
                            <select name="tinh_trang_tai_san" id="tinhTrangSau" class="o-nhap">
                                <option value="TOT" selected>Hoạt động tốt (Bình thường)</option>
                                <option value="HU_HONG">Vẫn hư hỏng (Cần thanh lý/bãi bỏ)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="nhan-truong">Trạng thái đưa vào sử dụng</label>
                            <select name="trang_thai_tai_san" id="trangThaiSau" class="o-nhap">
                                <option value="SAN_SANG" selected>Sẵn sàng cho mượn (Hoạt động lại)</option>
                                <option value="NGUNG_SU_DUNG">Ngừng sử dụng (Thanh lý / Bãi bỏ / Mất vĩnh viễn)</option>
                                <option value="BAO_TRI">Tiếp tục bảo trì (Chờ linh kiện)</option>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label class="nhan-truong">Cập nhật vị trí phòng học mới (tùy chọn)</label>
                            <select name="phong_hoc_moi_id" class="o-nhap">
                                <option value="">-- Giữ nguyên vị trí hiện tại (<?= e($suCo['ma_phong_hien_tai'] ?? 'Kho trực') ?>) --</option>
                                <?php foreach ($danhSachPhongHoc as $ph): ?>
                                    <option value="<?= (int)$ph['id'] ?>">
                                        <?= e($ph['ma_phong']) ?> - <?= e($ph['ten_phong']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-phu" data-bs-dismiss="modal">
                        <?= icon('x', 'bieu-tuong-sm') ?>
                        <span>Đóng</span>
                    </button>
                    <button type="submit" class="btn btn-chinh">
                        <?= icon('save', 'bieu-tuong-sm') ?>
                        <span>Lưu kết quả xử lý</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    var ht = document.getElementById('hinhThucXuLy');
    if (!ht) return;
    function dongBo() {
        var o = ht.options[ht.selectedIndex];
        document.getElementById('trangThaiSau').value = o.dataset.trangThai;
        document.getElementById('tinhTrangSau').value = o.dataset.tinhTrang;
    }
    ht.addEventListener('change', dongBo);
    dongBo();
})();
</script>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/chan-trang.php'; ?>
