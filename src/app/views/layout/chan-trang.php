<?php

/**
 * Layout phần chân trang dùng chung (footer và script).
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}
?>
</main>

<footer class="chan-trang-app no-print">
    <div class="row g-4 align-items-start">
        <!-- Cột 1: Logo & giới thiệu hệ thống -->
        <div class="col-12 col-md-6 col-lg-3">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="logo-chan-trang flex-shrink-0">
                    <img src="<?= url('assets/images/logo-he-thong.png?v=' . @filemtime(dirname(__DIR__, 3) . '/assets/images/logo-he-thong.png')) ?>" alt="Logo TÀI SẢN QR" width="44" height="38">
                </div>
                <div class="tieu-de-gioi-thieu-chan mb-0">HỆ THỐNG QUẢN LÝ MƯỢN - TRẢ VÀ KIỂM KÊ TÀI SẢN BẰNG MÃ QR</div>
            </div>
            <p class="mo-ta-gioi-thieu-chan mb-0">
                Hệ thống quản lý mượn - trả, điều chuyển, theo dõi sự cố và kiểm kê tài sản bằng mã QR.
            </p>
        </div>

        <!-- Cột 2: Điều hướng gọn -->
        <div class="col-6 col-md-6 col-lg-3 ps-lg-5">
            <div class="tieu-de-cot-chan">CHỨC NĂNG</div>
            <ul class="ds-cot-chan">
                <li><a href="<?= url('tong-quan.php') ?>">Tổng quan</a></li>
                <li><a href="<?= url('tai-san/index.php') ?>">Tài sản</a></li>
                <li><a href="<?= url('muon-tra/muon.php') ?>">Mượn - trả</a></li>
                <li><a href="<?= url('kiem-ke/index.php') ?>">Kiểm kê</a></li>
            </ul>
        </div>

        <!-- Cột 3: Thông tin đồ án -->
        <div class="col-6 col-md-6 col-lg-3">
            <div class="tieu-de-cot-chan">THÔNG TIN ĐỒ ÁN</div>
            <ul class="ds-cot-chan ds-cot-chan-chu">
                <li><strong>Đồ án Cơ sở ngành</strong></li>
                <li><strong>SVTH: </strong>Ngô Dương Gia Bảo</li>
                <li><strong>MSSV: </strong>110124008</li>
                <li><strong>Lớp: </strong>DA24TTB</li>
                <li><strong>GVHD: </strong>ThS. Nguyễn Ngọc Đan Thanh</li>
            </ul>
        </div>

        <!-- Cột 4: Liên hệ -->
        <div class="col-12 col-md-6 col-lg-3">
            <div class="tieu-de-cot-chan">LIÊN HỆ</div>
            <ul class="ds-cot-chan ds-cot-chan-icon">
                <li>
                    <?= icon('map-pin', 'bieu-tuong-sm') ?>
                    <span>Số 126, Nguyễn Thiện Thành, Phường Hoà Thuận, Tỉnh Vĩnh Long</span>
                </li>
                <li>
                    <?= icon('phone', 'bieu-tuong-sm') ?>
                    <a href="tel:0788919073" class="font-monospace">0788919073</a>
                </li>
                <li>
                    <svg class="bieu-tuong bieu-tuong-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="20" height="16" x="2" y="4" rx="2" />
                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                    </svg>
                    <a href="mailto:ngoduonggiabao19@gmail.com">ngoduonggiabao19@gmail.com</a>
                </li>
            </ul>
        </div>
    </div>
</footer>
</div>
</div>

<div class="modal fade" id="modalTuongTac" tabindex="-1" aria-labelledby="modalTuongTacLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" id="modalTuongTacDialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="modalTuongTacLabel">Thông tin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-4" id="modalTuongTacBody"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalXacNhan" tabindex="-1" aria-labelledby="modalXacNhanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="modalXacNhanLabel">Xác nhận thao tác</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-4">
                <div id="modalXacNhanNoiDung" class="text-dark"></div>
            </div>
            <div class="modal-footer border-top bg-light">
                <button type="button" class="btn btn-phu" data-bs-dismiss="modal">
                    <?= icon('x', 'bieu-tuong-sm') ?>
                    <span>Hủy</span>
                </button>
                <button type="button" class="btn btn-nguy-hiem" id="btnDongYXacNhan">
                    <?= icon('check-circle-2', 'bieu-tuong-sm') ?>
                    <span>Xác nhận</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script src="<?= url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js?v=' . @filemtime(dirname(__DIR__, 3) . '/assets/js/app.js')) ?>"></script>
</body>

</html>