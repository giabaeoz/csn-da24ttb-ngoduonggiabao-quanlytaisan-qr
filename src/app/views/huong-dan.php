<?php

/**
 * Giao diện trang Hướng dẫn sử dụng hệ thống quản lý tài sản bằng mã QR.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

require __DIR__ . '/layout/dau-trang.php';

$coQuyenMuonTra = co_quyen('nghiep_vu_muon_tra');
$coQuyenDieuChuyen = co_quyen('tao_dieu_chuyen');
$coQuyenMoKiemKe = co_quyen('mo_dot_kiem_ke');
$emailHoTro = 'ngoduonggiabao19@gmail.com';
$tieuDeEmail = rawurlencode('[QLTS-QR] Hỗ trợ sử dụng hệ thống');
?>

<div class="thanh-cong-cu-trang">
    <div>
        <h1 class="tieu-de-trang mb-0">Hướng dẫn sử dụng</h1>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="<?= url('tong-quan.php') ?>" class="btn btn-phu">
            <?= icon('arrow-left', 'bieu-tuong-sm') ?>
            <span>Tổng quan</span>
        </a>
    </div>
</div>

<div class="hd-khung-chinh">
    <!-- Mục lục dính bên trái (tự chuyển lên đầu trên màn hình nhỏ) -->
    <aside class="hd-muc-luc-cot" aria-label="Mục lục hướng dẫn">
        <div class="the-noi-dung hd-muc-luc-the mb-0">
            <div class="the-noi-dung-dau">
                <h2 class="tieu-de-khoi mb-0">Mục lục</h2>
            </div>
            <nav class="hd-muc-luc-ds" id="mucLucHuongDan">
                <a class="hd-muc-luc-link active" href="#muon-tra" data-hd-muc="muon-tra">
                    <?= icon('repeat', 'bieu-tuong-sm') ?>
                    <span>Mượn - trả</span>
                </a>
                <a class="hd-muc-luc-link" href="#dieu-chuyen" data-hd-muc="dieu-chuyen">
                    <?= icon('arrow-left-right', 'bieu-tuong-sm') ?>
                    <span>Điều chuyển</span>
                </a>
                <a class="hd-muc-luc-link" href="#kiem-ke" data-hd-muc="kiem-ke">
                    <?= icon('clipboard-check', 'bieu-tuong-sm') ?>
                    <span>Kiểm kê</span>
                </a>
                <a class="hd-muc-luc-link" href="#faq" data-hd-muc="faq">
                    <?= icon('info', 'bieu-tuong-sm') ?>
                    <span>Câu hỏi thường gặp</span>
                </a>
                <a class="hd-muc-luc-link" href="#lien-he" data-hd-muc="lien-he">
                    <?= icon('phone', 'bieu-tuong-sm') ?>
                    <span>Liên hệ hỗ trợ</span>
                </a>
            </nav>
        </div>
    </aside>

    <!-- Nội dung chính -->
    <div class="hd-noi-dung-cot">
        <!-- 1. MƯỢN - TRẢ -->
        <section id="muon-tra" class="the-noi-dung hd-muc-noi-dung mb-4">
            <div class="the-noi-dung-dau d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="hop-icon-dau"><?= icon('repeat', 'bieu-tuong-sm') ?></div>
                    <h2 class="tieu-de-khoi mb-0">Hướng dẫn mượn - trả</h2>
                </div>
                <span class="huy-hieu huy-hieu-chinh">Nhân viên phòng trực thực hiện &middot; Quản lý xem lịch sử</span>
            </div>
            <div class="the-noi-dung-than p-4">
                <div class="fw-bold text-dark mb-2">Cho mượn</div>
                <ol class="hd-danh-sach-buoc mb-4">
                    <li><strong>Quét mã QR thiết bị</strong> bằng webcam hoặc điện thoại (trên điện thoại cần mở qua <strong>HTTPS</strong> mới bật được camera). Có thể gõ mã nếu không quét được.</li>
                    <li><strong>Chọn phòng học và người mượn</strong> (tìm hồ sơ có sẵn hoặc nhập nhanh thông tin mới).</li>
                    <li><strong>Chọn hạn trả</strong> rồi bấm lưu phiếu (tối đa <strong><?= (int)GIOI_HAN_THIET_BI_MUON_TOI_DA ?> thiết bị/phiếu</strong>; người đang có phiếu mượn có thể gộp thêm).</li>
                </ol>

                <div class="fw-bold text-dark mb-2">Nhận trả</div>
                <ol class="hd-danh-sach-buoc mb-3">
                    <li><strong>Quét mã QR phiếu mượn hoặc thiết bị</strong> bằng webcam / điện thoại (HTTPS), hoặc chọn phiếu đang chờ trả.</li>
                    <li><strong>Chọn thiết bị trả</strong> và tình trạng <strong>Tốt</strong> hoặc <strong>Hư hỏng</strong> (bắt buộc ghi chú nếu hư hỏng).</li>
                    <li><strong>Xác nhận trả:</strong> thiết bị tốt về <em>Sẵn sàng</em>; thiết bị hư hỏng chuyển <em>Bảo trì</em> và tự tạo phiếu sự cố.</li>
                </ol>

                <p class="text-muted small mb-3">
                    * Khi phòng trực đang mở đợt kiểm kê, thao tác mượn - trả tạm khóa cho đến khi chốt đợt.
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <?php if ($coQuyenMuonTra): ?>
                        <a href="<?= url('muon-tra/muon.php') ?>" class="btn btn-chinh">
                            <?= icon('qr-code', 'bieu-tuong-sm') ?>
                            <span>Cho mượn</span>
                        </a>
                        <a href="<?= url('muon-tra/tra.php') ?>" class="btn btn-phu">
                            <?= icon('rotate-ccw', 'bieu-tuong-sm') ?>
                            <span>Nhận trả</span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= url('muon-tra/index.php') ?>" class="btn btn-phu">
                        <?= icon('repeat', 'bieu-tuong-sm') ?>
                        <span>Lịch sử mượn - trả</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- 2. ĐIỀU CHUYỂN -->
        <section id="dieu-chuyen" class="the-noi-dung hd-muc-noi-dung mb-4">
            <div class="the-noi-dung-dau d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="hop-icon-dau"><?= icon('arrow-left-right', 'bieu-tuong-sm') ?></div>
                    <h2 class="tieu-de-khoi mb-0">Hướng dẫn điều chuyển</h2>
                </div>
                <span class="huy-hieu huy-hieu-chinh">Nhân viên phòng trực thực hiện &middot; Quản lý xem danh sách</span>
            </div>
            <div class="the-noi-dung-than p-4">
                <ol class="hd-danh-sach-buoc mb-3">
                    <li><strong>Quét mã QR thiết bị</strong> bằng webcam hoặc điện thoại (yêu cầu <strong>HTTPS</strong> trên điện thoại), hoặc chọn từ danh sách.</li>
                    <li><strong>Chọn phòng nguồn và phòng đích</strong> thuộc phạm vi phòng trực quản lý.</li>
                    <li><strong>Nhập lý do</strong> rồi lưu phiếu. Thiết bị phải ở tình trạng <strong>Tốt</strong>, không đang bảo trì và tương thích phòng đích.</li>
                </ol>

                <p class="text-muted small mb-3">
                    * Tạm khóa điều chuyển khi phòng trực đang có đợt kiểm kê diễn ra.
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <?php if ($coQuyenDieuChuyen): ?>
                        <a href="<?= url('dieu-chuyen/them.php') ?>" class="btn btn-chinh">
                            <?= icon('plus', 'bieu-tuong-sm') ?>
                            <span>Lập phiếu điều chuyển</span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= url('dieu-chuyen/index.php') ?>" class="btn btn-phu">
                        <?= icon('arrow-left-right', 'bieu-tuong-sm') ?>
                        <span>Danh sách điều chuyển</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- 3. KIỂM KÊ -->
        <section id="kiem-ke" class="the-noi-dung hd-muc-noi-dung mb-4">
            <div class="the-noi-dung-dau d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="hop-icon-dau"><?= icon('clipboard-check', 'bieu-tuong-sm') ?></div>
                    <h2 class="tieu-de-khoi mb-0">Hướng dẫn kiểm kê</h2>
                </div>
                <span class="huy-hieu huy-hieu-chinh">Nhân viên phòng trực thực hiện &middot; Quản lý xem kết quả</span>
            </div>
            <div class="the-noi-dung-than p-4">
                <ol class="hd-danh-sach-buoc mb-3">
                    <li><strong>Mở đợt kiểm kê và quét mã QR</strong> từng thiết bị bằng webcam hoặc điện thoại (trên điện thoại cần chạy qua <strong>HTTPS</strong>).</li>
                    <li><strong>Ghi nhận kết quả:</strong> <em>Tìm thấy</em> (Tốt hoặc Hư hỏng - kèm ghi chú nếu hư) hoặc <em>Không thấy</em>. Thiết bị đang cho mượn chưa trả không kiểm thực tế được.</li>
                    <li><strong>Chốt đợt và in biên bản:</strong> thiết bị hư hỏng tự chuyển <em>Bảo trì</em>; thiếu hoặc sai vị trí tự chuyển <em>Ngừng sử dụng</em> và sinh phiếu sự cố.</li>
                </ol>

                <p class="text-muted small mb-3">
                    * Mỗi phòng trực chỉ mở 1 đợt kiểm kê tại một thời điểm; mượn - trả và điều chuyển tạm khóa cho tới khi chốt hoặc hủy đợt.
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <?php if ($coQuyenMoKiemKe): ?>
                        <a href="<?= url('kiem-ke/tao.php') ?>" class="btn btn-chinh">
                            <?= icon('plus', 'bieu-tuong-sm') ?>
                            <span>Mở đợt kiểm kê</span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= url('kiem-ke/index.php') ?>" class="btn btn-phu">
                        <?= icon('clipboard-check', 'bieu-tuong-sm') ?>
                        <span>Danh sách kiểm kê</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- 4. CÂU HỎI THƯỜNG GẶP -->
        <section id="faq" class="the-noi-dung hd-muc-noi-dung mb-4">
            <div class="the-noi-dung-dau">
                <div class="d-flex align-items-center gap-2">
                    <div class="hop-icon-dau"><?= icon('info', 'bieu-tuong-sm') ?></div>
                    <h2 class="tieu-de-khoi mb-0">Câu hỏi thường gặp</h2>
                </div>
            </div>
            <div class="the-noi-dung-than p-4">
                <div class="accordion hd-accordion" id="accordionFaq">
                    <div class="accordion-item">
                        <h3 class="accordion-header" id="faqHead1">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faqBody1" aria-expanded="true" aria-controls="faqBody1">
                                Vì sao thiết bị báo "không tương thích"?
                            </button>
                        </h3>
                        <div id="faqBody1" class="accordion-collapse collapse show" aria-labelledby="faqHead1" data-bs-parent="#accordionFaq">
                            <div class="accordion-body">
                                Thiết bị được cấu hình 1 trong 3 chế độ: <strong>Dùng chung</strong> (mọi phòng), <strong>Theo phòng chỉ định</strong> (chỉ dùng cho các phòng đã chọn) hoặc <strong>Theo thiết bị phòng</strong> (phải khớp Hãng / Model với máy gắn cố định tại phòng). Nếu phòng đã chọn không khớp cấu hình này, hệ thống sẽ báo không tương thích.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header" id="faqHead2">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqBody2" aria-expanded="false" aria-controls="faqBody2">
                                Vì sao không điều chuyển được thiết bị?
                            </button>
                        </h3>
                        <div id="faqBody2" class="accordion-collapse collapse" aria-labelledby="faqHead2" data-bs-parent="#accordionFaq">
                            <div class="accordion-body">
                                Thường do 1 trong các lý do: phòng trực đang kiểm kê; thiết bị đang bảo trì / hư hỏng / ngừng sử dụng; thiết bị không thuộc phòng trực hoặc không nằm ở phòng nguồn đã chọn; phòng đích tạm khóa hoặc thiết bị không tương thích với phòng đích.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header" id="faqHead3">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqBody3" aria-expanded="false" aria-controls="faqBody3">
                                Vì sao thiết bị không cho mượn?
                            </button>
                        </h3>
                        <div id="faqBody3" class="accordion-collapse collapse" aria-labelledby="faqHead3" data-bs-parent="#accordionFaq">
                            <div class="accordion-body">
                                Hệ thống chặn khi: phòng trực đang kiểm kê; thiết bị không ở trạng thái <strong>Sẵn sàng</strong> &amp; tình trạng <strong>Tốt</strong>; thiết bị đang nằm trong phiếu chưa trả; khác phòng trực; không tương thích phòng học; hạn trả không ở tương lai; hoặc vượt quá <strong><?= (int)GIOI_HAN_THIET_BI_MUON_TOI_DA ?> thiết bị/phiếu</strong>.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header" id="faqHead4">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqBody4" aria-expanded="false" aria-controls="faqBody4">
                                Quét QR không được thì làm sao?
                            </button>
                        </h3>
                        <div id="faqBody4" class="accordion-collapse collapse" aria-labelledby="faqHead4" data-bs-parent="#accordionFaq">
                            <div class="accordion-body">
                                Kiểm tra quyền camera trên trình duyệt; nếu dùng điện thoại phải truy cập qua <strong>HTTPS</strong>. Trường hợp tem bị mờ hoặc máy không có camera, hãy <strong>nhập tay mã thiết bị / mã phiếu</strong> ngay tại ô tìm kiếm.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header" id="faqHead5">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqBody5" aria-expanded="false" aria-controls="faqBody5">
                                Làm sao in lại tem QR khi tem bị hỏng?
                            </button>
                        </h3>
                        <div id="faqBody5" class="accordion-collapse collapse" aria-labelledby="faqHead5" data-bs-parent="#accordionFaq">
                            <div class="accordion-body">
                                Vào <a href="<?= url('tai-san/index.php') ?>" class="fw-semibold text-primary">Tài sản</a>, mở chi tiết thiết bị rồi bấm <strong>In tem QR</strong> (hoặc tích chọn nhiều thiết bị trong danh sách để in hàng loạt trên khổ A4).
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header" id="faqHead6">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqBody6" aria-expanded="false" aria-controls="faqBody6">
                                Thiết bị bị hỏng thì báo sự cố ở đâu?
                            </button>
                        </h3>
                        <div id="faqBody6" class="accordion-collapse collapse" aria-labelledby="faqHead6" data-bs-parent="#accordionFaq">
                            <div class="accordion-body">
                                Vào <a href="<?= url('su-co/bao-cao.php') ?>" class="fw-semibold text-primary">Báo cáo sự cố</a> (trong mục <a href="<?= url('su-co/index.php') ?>" class="fw-semibold text-primary">Sự cố &amp; Bảo trì</a>). Ngoài ra, khi nhận trả hoặc chốt kiểm kê đánh dấu <strong>Hư hỏng</strong> kèm ghi chú, hệ thống sẽ tự tạo phiếu sự cố.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header" id="faqHead7">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqBody7" aria-expanded="false" aria-controls="faqBody7">
                                Quên mật khẩu thì liên hệ ai?
                            </button>
                        </h3>
                        <div id="faqBody7" class="accordion-collapse collapse" aria-labelledby="faqHead7" data-bs-parent="#accordionFaq">
                            <div class="accordion-body">
                                Chỉ <strong>Quản trị viên</strong> mới có quyền đặt lại mật khẩu tài khoản. Vui lòng liên hệ theo thông tin ở mục <a href="#lien-he" class="fw-semibold text-primary">Liên hệ hỗ trợ</a> bên dưới.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header" id="faqHead8">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqBody8" aria-expanded="false" aria-controls="faqBody8">
                                Quản lý và nhân viên phòng trực được làm những gì?
                            </button>
                        </h3>
                        <div id="faqBody8" class="accordion-collapse collapse" aria-labelledby="faqHead8" data-bs-parent="#accordionFaq">
                            <div class="accordion-body">
                                <ul class="mb-0">
                                    <li><strong>Quản lý:</strong> quản lý danh mục, thêm/sửa tài sản, quản lý người mượn, báo cáo &amp; xử lý sự cố, xem lịch sử mượn - trả, điều chuyển, kiểm kê và thống kê toàn trường.</li>
                                    <li><strong>Nhân viên phòng trực:</strong> thực hiện mượn - trả, lập phiếu điều chuyển, mở/thực hiện/chốt kiểm kê, quản lý người mượn, in tem QR, báo cáo &amp; xử lý sự cố và xem thống kê trong phòng trực phụ trách.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. LIÊN HỆ HỖ TRỢ -->
        <section id="lien-he" class="the-noi-dung hd-muc-noi-dung mb-0">
            <div class="the-noi-dung-dau">
                <div class="d-flex align-items-center gap-2">
                    <div class="hop-icon-dau"><?= icon('phone', 'bieu-tuong-sm') ?></div>
                    <h2 class="tieu-de-khoi mb-0">Liên hệ hỗ trợ</h2>
                </div>
            </div>
            <div class="the-noi-dung-than p-4">
                <div class="ct-luoi-thong-so mb-3">
                    <div class="ct-o-thong-tin ct-o-rong">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('map-pin', 'bieu-tuong-sm text-primary') ?>
                            <span>Địa chỉ</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri">
                            Số 126, Nguyễn Thiện Thành, Phường Hoà Thuận, Tỉnh Vĩnh Long
                        </div>
                    </div>

                    <div class="ct-o-thong-tin">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('phone', 'bieu-tuong-sm text-primary') ?>
                            <span>Số điện thoại</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri">
                            <a href="tel:0788919073" class="text-primary text-decoration-none">0788919073</a>
                        </div>
                    </div>

                    <div class="ct-o-thong-tin">
                        <div class="ct-o-thong-tin-nhan">
                            <?= icon('info', 'bieu-tuong-sm text-primary') ?>
                            <span>Email</span>
                        </div>
                        <div class="ct-o-thong-tin-gia-tri">
                            <a href="mailto:<?= e($emailHoTro) ?>" class="text-primary text-decoration-none"><?= e($emailHoTro) ?></a>
                        </div>
                    </div>
                </div>

                <a href="mailto:<?= e($emailHoTro) ?>?subject=<?= e($tieuDeEmail) ?>" class="btn btn-chinh">
                    <?= icon('info', 'bieu-tuong-sm') ?>
                    <span>Gửi email hỗ trợ</span>
                </a>
            </div>
        </section>
    </div>
</div>

<script>
    (function() {
        const dsLink = Array.from(document.querySelectorAll('#mucLucHuongDan .hd-muc-luc-link'));
        const dsMuc = dsLink
            .map(function(a) {
                const id = a.getAttribute('data-hd-muc');
                return id ? document.getElementById(id) : null;
            })
            .filter(Boolean);

        if (dsLink.length === 0 || dsMuc.length === 0) return;

        function datMucDangXem(id) {
            dsLink.forEach(function(a) {
                const khop = a.getAttribute('data-hd-muc') === id;
                a.classList.toggle('active', khop);
                a.setAttribute('aria-current', khop ? 'true' : 'false');
            });
        }

        function capNhatTheoCuon() {
            const viTriMoc = window.scrollY + 130;
            let mucHienTai = dsMuc[0].id;
            for (let i = 0; i < dsMuc.length; i++) {
                if (dsMuc[i].offsetTop <= viTriMoc) {
                    mucHienTai = dsMuc[i].id;
                }
            }
            if ((window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 24)) {
                mucHienTai = dsMuc[dsMuc.length - 1].id;
            }
            datMucDangXem(mucHienTai);
        }

        let dangChoRaf = false;
        window.addEventListener('scroll', function() {
            if (dangChoRaf) return;
            dangChoRaf = true;
            requestAnimationFrame(function() {
                capNhatTheoCuon();
                dangChoRaf = false;
            });
        }, {
            passive: true
        });

        dsLink.forEach(function(a) {
            a.addEventListener('click', function() {
                const id = a.getAttribute('data-hd-muc');
                if (id) datMucDangXem(id);
            });
        });

        if (window.location.hash) {
            const idHash = window.location.hash.replace('#', '');
            if (document.getElementById(idHash)) {
                datMucDangXem(idHash);
                return;
            }
        }
        capNhatTheoCuon();
    })();
</script>

<?php require __DIR__ . '/layout/chan-trang.php'; ?>