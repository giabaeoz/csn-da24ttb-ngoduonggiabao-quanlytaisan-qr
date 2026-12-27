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

        <!-- Cột 2: Thông tin đồ án -->
        <div class="col-6 col-md-6 col-lg-3 ps-lg-4">
            <div class="tieu-de-cot-chan">THÔNG TIN ĐỒ ÁN</div>
            <ul class="ds-cot-chan ds-cot-chan-chu">
                <li><strong>Đồ án Cơ sở ngành</strong></li>
                <li><strong>GVHD: </strong>ThS. Nguyễn Ngọc Đan Thanh</li>
                <li><strong>SVTH: </strong>Ngô Dương Gia Bảo</li>
                <li><strong>MSSV: </strong>110124008</li>
                <li><strong>Lớp: </strong>DA24TTB</li>
            </ul>
        </div>

        <!-- Cột 3: Hỗ trợ -->
        <div class="col-6 col-md-6 col-lg-3 ps-lg-4">
            <div class="tieu-de-cot-chan">HỖ TRỢ</div>
            <ul class="ds-cot-chan">
                <li><a href="<?= url('huong-dan.php#muon-tra') ?>">Hướng dẫn mượn - trả</a></li>
                <li><a href="<?= url('huong-dan.php#dieu-chuyen') ?>">Hướng dẫn điều chuyển</a></li>
                <li><a href="<?= url('huong-dan.php#kiem-ke') ?>">Hướng dẫn kiểm kê</a></li>
                <li><a href="<?= url('huong-dan.php#faq') ?>">Câu hỏi thường gặp</a></li>
                <li><a href="<?= url('huong-dan.php#lien-he') ?>">Liên hệ hỗ trợ</a></li>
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

<?php
$tepHienTaiChan = basename($_SERVER['PHP_SELF'] ?? '');
$duongDanChan = $_SERVER['PHP_SELF'] ?? '';
$coQuyenMuonTraMob = co_quyen('nghiep_vu_muon_tra');
$coQuyenDieuChuyenMob = co_quyen('tao_dieu_chuyen');
$coQuyenKiemKeMob = co_quyen('thuc_hien_kiem_ke');
?>

<!-- Thanh điều hướng cố định đáy màn hình cho điện thoại (< 768px) -->
<nav class="thanh-dieu-huong-day d-md-none no-print" aria-label="Điều hướng điện thoại">
    <a href="<?= url('tong-quan.php') ?>" class="muc-day <?= ($tepHienTaiChan === 'tong-quan.php') ? 'active' : '' ?>">
        <?= icon('home', 'bieu-tuong') ?>
        <span>Tổng quan</span>
    </a>

    <?php if ($coQuyenMuonTraMob): ?>
        <a href="<?= url('muon-tra/muon.php') ?>" class="muc-day <?= (str_contains($duongDanChan, '/muon-tra/')) ? 'active' : '' ?>">
            <?= icon('repeat', 'bieu-tuong') ?>
            <span>Mượn - trả</span>
        </a>
    <?php else: ?>
        <a href="<?= url('tai-san/index.php') ?>" class="muc-day <?= (str_contains($duongDanChan, '/tai-san/')) ? 'active' : '' ?>">
            <?= icon('package', 'bieu-tuong') ?>
            <span>Tài sản</span>
        </a>
    <?php endif; ?>

    <div class="muc-day-giua">
        <button type="button" class="nut-quet-qr-noi" id="btnMoQuetQrMobile" aria-label="Quét mã QR tra cứu tài sản">
            <?= icon('qr-code', 'bieu-tuong') ?>
        </button>
        <span class="nhan-quet-qr-day">Quét QR</span>
    </div>

    <?php if ($coQuyenKiemKeMob): ?>
        <a href="<?= url('kiem-ke/index.php') ?>" class="muc-day <?= (str_contains($duongDanChan, '/kiem-ke/')) ? 'active' : '' ?>">
            <?= icon('clipboard-check', 'bieu-tuong') ?>
            <span>Kiểm kê</span>
        </a>
    <?php else: ?>
        <a href="<?= url('su-co/index.php') ?>" class="muc-day <?= (str_contains($duongDanChan, '/su-co/')) ? 'active' : '' ?>">
            <?= icon('wrench', 'bieu-tuong') ?>
            <span>Sự cố</span>
        </a>
    <?php endif; ?>

    <button type="button" class="muc-day" id="btnMoMenuMobileDay" aria-label="Mở thêm chức năng">
        <?= icon('menu', 'bieu-tuong') ?>
        <span>Thêm</span>
    </button>
</nav>

<!-- Trình quét mã QR toàn màn hình + Bottom sheet kết quả (dùng api/tra-cuu-qr.php) -->
<div class="lop-phu-quet-qr d-none no-print"
    id="lopPhuQuetQrMobile"
    role="dialog"
    aria-modal="true"
    aria-label="Quét mã QR tra cứu tài sản"
    data-api-tra-cuu="<?= e(url('api/tra-cuu-qr.php')) ?>"
    data-jsqr-src="<?= e(url('assets/vendor/jsqr/jsQR.js')) ?>"
    data-quyen-muon="<?= $coQuyenMuonTraMob ? '1' : '0' ?>"
    data-quyen-dieu-chuyen="<?= $coQuyenDieuChuyenMob ? '1' : '0' ?>"
    data-quyen-kiem-ke="<?= $coQuyenKiemKeMob ? '1' : '0' ?>"
    data-url-muon="<?= e(url('muon-tra/muon.php')) ?>"
    data-url-tra="<?= e(url('muon-tra/tra.php')) ?>"
    data-url-dieu-chuyen="<?= e(url('dieu-chuyen/them.php')) ?>"
    data-url-tai-san="<?= e(url('tai-san/index.php')) ?>"
    data-url-chi-tiet-ts="<?= e(url('tai-san/chi-tiet.php')) ?>"
    data-url-chi-tiet-pm="<?= e(url('muon-tra/chi-tiet.php')) ?>"
    data-url-chi-tiet-dc="<?= e(url('dieu-chuyen/chi-tiet.php')) ?>"
    data-url-chi-tiet-kk="<?= e(url('kiem-ke/chi-tiet.php')) ?>"
    data-url-thuc-hien-kk="<?= e(url('kiem-ke/thuc-hien.php')) ?>"
    data-url-chi-tiet-sc="<?= e(url('su-co/chi-tiet.php')) ?>"
    data-url-chi-tiet-nm="<?= e(url('nguoi-muon/chi-tiet.php')) ?>">
    <div class="qr-mob-dau">
        <button type="button" class="qr-mob-nut-tron" id="btnDongQuetQrMobile" aria-label="Đóng trình quét QR">
            <?= icon('x', 'bieu-tuong') ?>
        </button>
        <div class="qr-mob-tieu-de">Quét mã QR</div>
        <button type="button" class="qr-mob-nut-tron d-none" id="btnDenFlashQr" aria-label="Bật hoặc tắt đèn flash" aria-pressed="false" title="Đèn flash">
            <?= icon('info', 'bieu-tuong') ?>
        </button>
    </div>

    <div class="qr-mob-camera">
        <video id="videoQrMobile" playsinline muted autoplay></video>
        <canvas id="canvasQrMobile" class="d-none"></canvas>
        <div class="qr-mob-khung-ngam" aria-hidden="true">
            <span class="goc-tl"></span>
            <span class="goc-tr"></span>
            <span class="goc-bl"></span>
            <span class="goc-br"></span>
            <span class="tia-quet"></span>
        </div>
        <div class="qr-mob-loi d-none" id="hopLoiCameraQrMobile"></div>
    </div>

    <div class="qr-mob-nhap-tay">
        <form id="formTraCuuQrThuCong" class="d-flex gap-2" autocomplete="off">
            <input type="text"
                id="inputMaQrThuCong"
                class="form-control"
                placeholder="Nhập mã TS, phiếu (PM/DC/KK/SC), phòng hoặc MSSV..."
                aria-label="Nhập mã QR thủ công">
            <button type="submit" class="btn btn-chinh flex-shrink-0">Tra cứu</button>
        </form>
    </div>

    <!-- Bottom sheet hiển thị thông tin tài sản sau khi quét -->
    <div class="qr-mob-sheet d-none" id="sheetKetQuaQr" role="region" aria-label="Kết quả tra cứu QR">
        <div class="qr-mob-sheet-tay-nam" aria-hidden="true"></div>
        <div id="noiDungKetQuaQr"></div>
    </div>
</div>

<script src="<?= url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js?v=' . @filemtime(dirname(__DIR__, 3) . '/assets/js/app.js')) ?>"></script>
</body>

</html>