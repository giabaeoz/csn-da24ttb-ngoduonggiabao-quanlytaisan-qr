<?php
/**
 * Bộ điều khiển Lập phiếu Mượn tài sản bằng mã QR (Borrow Asset Controller).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/core/khoi-dong.php';
require_once dirname(__DIR__) . '/app/services/muon-tra-service.php';
require_once dirname(__DIR__) . '/app/services/danh-muc-service.php';
require_once dirname(__DIR__) . '/app/services/nguoi-muon-service.php';
require_once dirname(__DIR__) . '/app/services/sms-service.php';

// Yêu cầu quyền trực tiếp thực hiện nghiệp vụ mượn - trả (QUAN_TRI hoặc NHAN_VIEN)
yeu_cau_quyen('nghiep_vu_muon_tra');

$nguoiDung = nguoi_dung_hien_tai();

// Xác định phòng trực đang thao tác
$phongTrucId = (int)($nguoiDung['phong_truc_id'] ?? 0);
if ($phongTrucId <= 0 && $nguoiDung['vai_tro'] === VAI_TRO_QUAN_TRI) {
    // Nếu là Quản trị viên chưa gán phòng trực thì cho phép chọn hoặc mặc định bàn 1 (D6)
    $phongTrucId = doc_so_nguyen('phong_truc_id', 1, $_REQUEST);
}

if ($phongTrucId <= 0) {
    dat_thong_bao('loi', 'Tài khoản của bạn chưa được phân công phụ trách phòng trực nào.');
    chuyen_huong('tong-quan.php');
}

$thongBaoLoi = '';

// Kiểm tra xem phòng trực có đang bị khóa bởi đợt kiểm kê không
$dangBiKhoaKiemKe = muon_kiem_tra_khoa_kiem_ke($phongTrucId);

// Xử lý gửi biểu mẫu tạo phiếu mượn
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_kiem_tra()) {
        $thongBaoLoi = 'Phiên làm việc bảo mật đã hết hạn. Vui lòng thử lại.';
    } elseif ($dangBiKhoaKiemKe) {
        $thongBaoLoi = 'Phòng trực hiện đang có đợt kiểm kê tài sản. Không thể lập phiếu mượn lúc này.';
    } else {
        $nguoiMuonId = doc_so_nguyen('nguoi_muon_id', 0, $_POST);
        $phongHocId = doc_so_nguyen('phong_hoc_id', 0, $_POST);
        $phongHocNhap = trim((string)($_POST['phong_hoc_nhap'] ?? ''));
        if ($phongHocNhap !== '') {
            $phongHocId = phong_hoc_tim_hoac_tao_nhanh($phongHocNhap);
        }
        $hanTra = (string)($_POST['han_tra'] ?? '');
        $mucDich = (string)($_POST['muc_dich_su_dung'] ?? '');
        $dsTsRaw = $_POST['tai_san_ids'] ?? [];

        // Tự động nhận diện hoặc tạo mới người mượn trực tiếp từ thông tin khai báo trên trang mượn
        $tuKhoaNmNhap = trim((string)($_POST['tu_khoa_nguoi_muon'] ?? ''));
        $maSoNhap = trim((string)($_POST['moi_ma_so_truong'] ?? ''));
        $hoTenNhap = trim((string)($_POST['moi_ho_ten'] ?? ''));
        $loaiNhap = trim((string)($_POST['moi_loai_nguoi_muon'] ?? 'SINH_VIEN'));
        $lopNhap = trim((string)($_POST['moi_lop_don_vi'] ?? ''));
        $sdtNhap = trim((string)($_POST['moi_so_dien_thoai'] ?? ''));
        $emailNhap = trim((string)($_POST['moi_email'] ?? ''));

        if ($maSoNhap === '' && $hoTenNhap === '' && $tuKhoaNmNhap !== '') {
            if (preg_match('/^[A-Za-z0-9_-]+$/', $tuKhoaNmNhap)) {
                $maSoNhap = $tuKhoaNmNhap;
            } else {
                $hoTenNhap = $tuKhoaNmNhap;
            }
        }

        $dangKyNhanh = null;
        if ($maSoNhap !== '' || $hoTenNhap !== '') {
            $resLuuNm = nguoi_muon_luu_khi_muon([
                'ma_so_truong'    => $maSoNhap,
                'ho_ten'          => $hoTenNhap,
                'loai_nguoi_muon' => $loaiNhap,
                'lop_don_vi'      => $lopNhap,
                'so_dien_thoai'   => $sdtNhap,
                'email'           => $emailNhap,
            ]);
            if ($resLuuNm['thanh_cong'] && $resLuuNm['id'] > 0) {
                $nguoiMuonId = (int)$resLuuNm['id'];
            } else {
                $thongBaoLoi = (string)($resLuuNm['loi'] ?? 'Không thể lưu thông tin người mượn.');
            }
        }

        if ($thongBaoLoi === '') {
            $dsTsIds = is_array($dsTsRaw) ? $dsTsRaw : explode(',', (string)$dsTsRaw);
            $gopVaoPhieuId = doc_so_nguyen('gop_vao_phieu_id', 0, $_POST);

            if ($gopVaoPhieuId > 0) {
                // Xác thực lại ở tầng server: chỉ cho phép gộp khi trùng toàn bộ thông tin cá nhân với phiếu đang mở
                $phieuTrungKhop = muon_tim_phieu_dang_muon_trung_nguoi([
                    'ma_so_truong'    => $maSoNhap,
                    'ho_ten'          => $hoTenNhap,
                    'loai_nguoi_muon' => $loaiNhap,
                    'lop_don_vi'      => $lopNhap,
                    'so_dien_thoai'   => $sdtNhap,
                ], $phongTrucId);

                if ($phieuTrungKhop !== null && (int)$phieuTrungKhop['id'] === $gopVaoPhieuId) {
                    $ketQua = muon_gop_vao_phieu($gopVaoPhieuId, $dsTsIds, $phongTrucId, $phongHocId, $hanTra);
                    if ($ketQua['thanh_cong']) {
                        if (email_dang_bat()) {
                            $_SESSION['__mail_xac_nhan_muon_ngam'][] = [
                                'id'       => (int)$ketQua['id'],
                                'ma_phieu' => (string)$ketQua['ma_phieu'],
                                'la_gop'   => 1,
                            ];
                        }
                        dat_thong_bao('thanh_cong', "Đã gộp thêm thiết bị vào phiếu mượn {$ketQua['ma_phieu']} thành công!");
                        chuyen_huong('muon-tra/muon.php');
                    } else {
                        $thongBaoLoi = $ketQua['loi'];
                    }
                } else {
                    $thongBaoLoi = 'Thông tin cá nhân không còn trùng khớp với phiếu mượn cần gộp hoặc phiếu đã hoàn tất trả. Vui lòng kiểm tra lại.';
                }
            } else {
                $ketQua = muon_tao_phieu([
                    'nguoi_muon_id'       => $nguoiMuonId,
                    'dang_ky_nhanh'       => $dangKyNhanh,
                    'phong_hoc_id'        => $phongHocId,
                    'danh_sach_tai_san_id'=> $dsTsIds,
                    'han_tra'             => $hanTra,
                    'muc_dich_su_dung'    => $mucDich,
                ], (int)$nguoiDung['id'], $phongTrucId);

                if ($ketQua['thanh_cong']) {
                    if (email_dang_bat()) {
                        $_SESSION['__mail_xac_nhan_muon_ngam'][] = [
                            'id'       => (int)$ketQua['id'],
                            'ma_phieu' => (string)$ketQua['ma_phieu'],
                            'la_gop'   => 0,
                        ];
                    }
                    dat_thong_bao('thanh_cong', "Lập phiếu mượn {$ketQua['ma_phieu']} thành công!");
                    chuyen_huong('muon-tra/muon.php');
                } else {
                    $thongBaoLoi = $ketQua['loi'];
                }
            }
        }
    }
}

// Lấy danh sách phòng học đang hoạt động thuộc phạm vi phòng trực hiện tại
$danhSachPhongHoc = phong_hoc_danh_sach(true, null, $phongTrucId > 0 ? $phongTrucId : null);

// Lấy danh sách phòng trực (cho quản trị viên chọn)
$danhSachPhongTruc = phong_truc_danh_sach(true);
$phongTrucHienTai = phong_truc_tim_theo_id($phongTrucId);

// Người mượn định sẵn (nếu truyền qua URL ?ma_so=...)
$nguoiMuonMacDinh = null;
$maSoSan = trim((string)($_GET['ma_so'] ?? ''));
if ($maSoSan !== '') {
    $nguoiMuonMacDinh = nguoi_muon_tim_theo_ma_so_truong($maSoSan);
}

$dsMailXacNhanNgam = [];
if (!empty($_SESSION['__mail_xac_nhan_muon_ngam']) && is_array($_SESSION['__mail_xac_nhan_muon_ngam'])) {
    $dsMailXacNhanNgam = $_SESSION['__mail_xac_nhan_muon_ngam'];
    unset($_SESSION['__mail_xac_nhan_muon_ngam']);
}

$tieuDeTrang = 'Lập phiếu Mượn thiết bị bằng mã QR';
require dirname(__DIR__) . '/app/views/muon-tra/muon.php';
