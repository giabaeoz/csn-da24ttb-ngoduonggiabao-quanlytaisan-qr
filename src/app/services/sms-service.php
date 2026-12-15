<?php

/**
 * Dịch vụ nhắc trả thiết bị QUÁ HẠN qua SMS (Overdue SMS Reminder Service).
 *
 * Phạm vi DUY NHẤT: nhắc người mượn có phiếu đang mượn đã quá hạn
 * (phieu_muon.trang_thai = 'DANG_MUON' AND han_tra < NOW()).
 * Không gửi SMS ở bất kỳ sự kiện nào khác (lập phiếu, trả, điều chuyển, kiểm kê...).
 *
 * Nguyên tắc an toàn:
 *  - Chỉ ĐỌC cơ sở dữ liệu (SELECT), không thêm / sửa / xóa bất kỳ bảng nào.
 *  - Nhật ký gửi lưu ra tệp JSONL (src/app/storage/sms-nhat-ky.jsonl), mỗi dòng một bản ghi,
 *    chỉ lưu số điện thoại đã che và độ dài nội dung, không lưu số đầy đủ, nội dung hay khóa API.
 *  - Không ghi được nhật ký thì KHÔNG gửi (tránh gửi trùng vì không còn dấu vết để chặn).
 *  - Mặc định nhà cung cấp 'mo_phong' (không gửi thật). Thiếu mục 'sms' trong cấu hình => TẮT.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

// Trạng thái một lần nhắc ghi trong nhật ký
const SMS_DA_GUI = 'DA_GUI';
const SMS_LOI    = 'LOI';
const SMS_BO_QUA = 'BO_QUA';

// Số tin tối đa trong một lượt "Nhắc tất cả" (chống gửi dồn dập)
const SMS_TOI_DA_MOI_LUOT = 20;

// Độ dài tối đa một tin SMS không dấu (GSM 7-bit, 1 tin)
const SMS_DO_DAI_TOI_DA = 160;

// Kênh nhắc quá hạn ghi trong nhật ký
const KENH_SMS   = 'sms';
const KENH_EMAIL = 'email';

// Khoảng gom (giây) để coi nhiều kênh gửi trong cùng 1 lượt là 1 lần nhắc chung
const NHAC_KHOANG_GOM_LUOT_GIAY = 300;

/**
 * Thiết lập cấu hình / tệp nhật ký thay thế CHỈ DÙNG CHO KIỂM THỬ TỰ ĐỘNG.
 * Giúp bộ test chạy với nhà cung cấp mô phỏng, hàm gửi email/HTTP giả và tệp nhật ký tạm, không đụng tệp thật.
 * Truyền (null, null) để trả về hành vi bình thường.
 *
 * @param array<string, mixed>|null $cauHinh Mảng cấu hình 'sms' thay thế
 * @param string|null $tepNhatKy Đường dẫn tệp nhật ký tạm
 * @param array<string, mixed>|null $cauHinhEmail Mảng cấu hình 'email' thay thế
 * @param callable|null $hamGuiEmailGia Hàm mock gửi email (nhận $den, $tieuDe, $html, $text, $ch)
 * @param callable|null $hamGuiHttpGia Hàm mock HTTP cho Android SMS Gateway/Cloud (nhận $url, $duLieuJson, $ch, $tuyChon)
 */
function sms_thiet_lap_thu_nghiem(?array $cauHinh, ?string $tepNhatKy, ?array $cauHinhEmail = null, ?callable $hamGuiEmailGia = null, ?callable $hamGuiHttpGia = null): void
{
    if ($cauHinh === null && $tepNhatKy === null && $cauHinhEmail === null && $hamGuiEmailGia === null && $hamGuiHttpGia === null) {
        unset($GLOBALS['__sms_thu_nghiem']);
        return;
    }
    $GLOBALS['__sms_thu_nghiem'] = [
        'cau_hinh'       => $cauHinh,
        'tep_nhat_ky'    => $tepNhatKy,
        'cau_hinh_email' => $cauHinhEmail,
        'ham_gui_email'  => $hamGuiEmailGia,
        'ham_gui_http'   => $hamGuiHttpGia,
    ];
}

/**
 * Đọc cấu hình SMS (qua core/cau-hinh.php) và bổ sung giá trị mặc định an toàn.
 * Nếu config.local.php không có mục 'sms' thì tính năng mặc định TẮT (bat = false), không báo lỗi.
 *
 * @return array<string, mixed>
 */
function sms_cau_hinh(): array
{
    $macDinh = [
        'nha_cung_cap'    => 'mo_phong',
        'bat'             => false,
        'khoang_cach_gio' => 24,
        'toi_da_so_lan'   => 3,
        'gio_gui_tu'      => 7,
        'gio_gui_den'     => 21,
        'android_gateway' => ['url' => '', 'tai_khoan' => '', 'mat_khau' => ''],
        'android_cloud'   => ['url' => 'https://api.sms-gate.app/3rdparty/v1/message', 'tai_khoan' => '', 'mat_khau' => ''],
        'esms'            => ['api_key' => '', 'secret_key' => '', 'brandname' => ''],
    ];

    $thuNghiem = $GLOBALS['__sms_thu_nghiem']['cau_hinh'] ?? null;
    $tuTep = is_array($thuNghiem) ? $thuNghiem : cau_hinh('sms', null);
    if (!is_array($tuTep)) {
        return $macDinh;
    }

    $ch = array_replace($macDinh, $tuTep);
    $ch['bat'] = filter_var($tuTep['bat'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $ch['nha_cung_cap'] = strtolower(trim((string)$ch['nha_cung_cap'])) ?: 'mo_phong';
    $ch['khoang_cach_gio'] = max(1, (int)$ch['khoang_cach_gio']);
    $ch['toi_da_so_lan'] = max(1, (int)$ch['toi_da_so_lan']);
    $ch['gio_gui_tu'] = max(0, min(24, (int)$ch['gio_gui_tu']));
    $ch['gio_gui_den'] = max(0, min(24, (int)$ch['gio_gui_den']));
    $ch['android_gateway'] = array_replace($macDinh['android_gateway'], is_array($ch['android_gateway']) ? $ch['android_gateway'] : []);
    $ch['android_cloud'] = array_replace($macDinh['android_cloud'], is_array($ch['android_cloud']) ? $ch['android_cloud'] : []);
    $ch['esms'] = array_replace($macDinh['esms'], is_array($ch['esms']) ? $ch['esms'] : []);

    return $ch;
}

/**
 * Kiểm tra nhanh kênh SMS có đang bật hay không.
 */
function sms_dang_bat(): bool
{
    return sms_cau_hinh()['bat'] === true;
}

/**
 * Đọc cấu hình kênh Email (qua core/cau-hinh.php) với giá trị mặc định an toàn.
 * Nếu config.local.php không có mục 'email' thì kênh Email mặc định TẮT (bat = false).
 *
 * @return array<string, mixed>
 */
function email_cau_hinh(): array
{
    $macDinh = [
        'bat'           => false,
        'smtp_host'     => 'smtp.gmail.com',
        'smtp_port'     => 587,
        'ma_hoa'        => 'tls',
        'tai_khoan'     => '',
        'mat_khau'      => '',
        'ten_nguoi_gui' => 'He thong muon tra tai san',
        'ten_mien_mssv' => 'st.tvu.edu.vn',
        'mssv_regex'    => '/^\d{9}$/',
    ];

    $thuNghiem = $GLOBALS['__sms_thu_nghiem']['cau_hinh_email'] ?? null;
    $tuTep = is_array($thuNghiem) ? $thuNghiem : cau_hinh('email', null);
    if (!is_array($tuTep)) {
        return $macDinh;
    }

    $ch = array_replace($macDinh, $tuTep);
    $ch['bat'] = filter_var($tuTep['bat'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $ch['smtp_host'] = trim((string)$ch['smtp_host']);
    $ch['smtp_port'] = max(1, min(65535, (int)$ch['smtp_port']));
    $maHoa = strtolower(trim((string)$ch['ma_hoa']));
    $ch['ma_hoa'] = in_array($maHoa, ['tls', 'ssl', ''], true) ? $maHoa : 'tls';
    $ch['tai_khoan'] = trim((string)$ch['tai_khoan']);
    $ch['mat_khau'] = (string)$ch['mat_khau'];
    $ch['ten_nguoi_gui'] = trim((string)$ch['ten_nguoi_gui']) ?: $macDinh['ten_nguoi_gui'];
    $ch['ten_mien_mssv'] = trim((string)$ch['ten_mien_mssv']) ?: $macDinh['ten_mien_mssv'];
    $regex = trim((string)$ch['mssv_regex']);
    $ch['mssv_regex'] = ($regex !== '' && @preg_match($regex, '') !== false) ? $regex : $macDinh['mssv_regex'];

    return $ch;
}

/**
 * Kiểm tra nhanh kênh Email nhắc quá hạn có đang bật hay không.
 */
function email_dang_bat(): bool
{
    return email_cau_hinh()['bat'] === true;
}

/**
 * Kiểm tra có ít nhất một kênh nhắc quá hạn (SMS hoặc Email) đang bật hay không.
 */
function nhac_qua_han_dang_bat(): bool
{
    return sms_dang_bat() || email_dang_bat();
}

// =====================================================================
// 1. CHUẨN HÓA SỐ ĐIỆN THOẠI & SOẠN NỘI DUNG
// =====================================================================

/**
 * Chuẩn hóa số di động Việt Nam về dạng quốc tế +84xxxxxxxxx.
 * Chấp nhận: 0912345678, 0912 345 678, 0912.345.678, 84912345678, +84912345678, 0084912345678.
 * Chỉ nhận đầu số di động (3x, 5x, 7x, 8x, 9x); số bàn hoặc sai độ dài trả về null.
 *
 * @param string $sdt Số điện thoại thô
 * @return string|null Số chuẩn hóa hoặc null nếu không hợp lệ
 */
function sms_chuan_hoa_so_dien_thoai(string $sdt): ?string
{
    $s = preg_replace('/[\s.\-()]/', '', trim($sdt)) ?? '';
    if ($s === '') {
        return null;
    }

    if (str_starts_with($s, '+84')) {
        $s = substr($s, 3);
    } elseif (str_starts_with($s, '0084')) {
        $s = substr($s, 4);
    } elseif (str_starts_with($s, '84') && strlen($s) === 11) {
        $s = substr($s, 2);
    } elseif (str_starts_with($s, '0')) {
        $s = substr($s, 1);
    } else {
        return null;
    }

    if (!preg_match('/^[35789][0-9]{8}$/', $s)) {
        return null;
    }

    return '+84' . $s;
}

/**
 * Che số điện thoại để ghi nhật ký: giữ +84, 3 số đầu và 2 số cuối (vd +84912***78).
 *
 * @param string|null $sdtChuan Số đã chuẩn hóa +84...
 * @return string|null
 */
function sms_che_so_dien_thoai(?string $sdtChuan): ?string
{
    if ($sdtChuan === null || !str_starts_with($sdtChuan, '+84') || strlen($sdtChuan) < 8) {
        return null;
    }
    $phanSo = substr($sdtChuan, 3);
    return '+84' . substr($phanSo, 0, 3) . '***' . substr($phanSo, -2);
}

/**
 * Che địa chỉ email để ghi nhật ký (vd 110124008@st.tvu.edu.vn -> 110***@st.tvu.edu.vn).
 */
function sms_che_email(?string $email): ?string
{
    if ($email === null || !str_contains($email, '@')) {
        return null;
    }
    [$local, $domain] = explode('@', $email, 2);
    if ($local === '' || $domain === '') {
        return null;
    }
    $dau = strlen($local) >= 3 ? substr($local, 0, 3) : substr($local, 0, 1);
    return $dau . '***@' . $domain;
}

/**
 * Xác định địa chỉ email người nhận cho một phiếu mượn:
 *  - Ưu tiên nguoi_muon.email nếu có và hợp lệ.
 *  - Nếu NULL/rỗng và ma_so_truong khớp mssv_regex -> suy ra [ma_so_truong]@[ten_mien_mssv].
 *  - Ngược lại trả về null.
 *
 * @param array<string, mixed> $phieu
 * @param array<string, mixed>|null $cauHinhEmail
 * @return string|null
 */
function sms_email_nguoi_nhan(array $phieu, ?array $cauHinhEmail = null): ?string
{
    $emailDb = trim((string)($phieu['email'] ?? ''));
    if ($emailDb !== '' && mb_strlen($emailDb, 'UTF-8') <= 100 && filter_var($emailDb, FILTER_VALIDATE_EMAIL) !== false) {
        return $emailDb;
    }

    $ch = $cauHinhEmail ?? email_cau_hinh();
    $maSo = trim((string)($phieu['ma_so_truong'] ?? ''));
    $regex = (string)($ch['mssv_regex'] ?? '/^\d{9}$/');
    $tenMien = trim((string)($ch['ten_mien_mssv'] ?? 'st.tvu.edu.vn'));

    if ($maSo !== '' && $tenMien !== '' && @preg_match($regex, $maSo) === 1) {
        $suyRa = $maSo . '@' . $tenMien;
        if (mb_strlen($suyRa, 'UTF-8') <= 100 && filter_var($suyRa, FILTER_VALIDATE_EMAIL) !== false) {
            return $suyRa;
        }
    }

    return null;
}

/**
 * Bỏ dấu tiếng Việt và chỉ giữ ký tự an toàn cho SMS GSM 7-bit (chữ, số, khoảng trắng, . , - / ( )).
 *
 * @param string $chuoi Chuỗi tiếng Việt có dấu
 * @return string Chuỗi không dấu, đã làm sạch
 */
function sms_bo_dau(string $chuoi): string
{
    $bangChuyen = [
        'a' => 'à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ',
        'e' => 'è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ',
        'i' => 'ì|í|ị|ỉ|ĩ',
        'o' => 'ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ',
        'u' => 'ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ',
        'y' => 'ỳ|ý|ỵ|ỷ|ỹ',
        'd' => 'đ',
        'A' => 'À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ',
        'E' => 'È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ',
        'I' => 'Ì|Í|Ị|Ỉ|Ĩ',
        'O' => 'Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ',
        'U' => 'Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ',
        'Y' => 'Ỳ|Ý|Ỵ|Ỷ|Ỹ',
        'D' => 'Đ',
    ];
    foreach ($bangChuyen as $khongDau => $coDau) {
        $chuoi = preg_replace('/' . $coDau . '/u', $khongDau, $chuoi) ?? $chuoi;
    }
    // Loại bỏ dấu dạng tổ hợp (combining marks) nếu dữ liệu nhập ở dạng Unicode tổ hợp
    $chuoi = preg_replace('/\p{Mn}/u', '', $chuoi) ?? $chuoi;
    // Chỉ giữ ký tự an toàn, gom khoảng trắng thừa
    $chuoi = preg_replace('/[^A-Za-z0-9 .,\-\/()]/', '', $chuoi) ?? '';
    $chuoi = preg_replace('/\s+/', ' ', $chuoi) ?? $chuoi;

    return trim($chuoi);
}

/**
 * Tính độ dài tin theo bảng mã GSM 7-bit (ký tự mở rộng như [ ] { } ~ ^ | \ chiếm 2 vị trí).
 */
function sms_do_dai_gsm7(string $noiDung): int
{
    $soKyTuMoRong = preg_match_all('/[\[\]{}~^|\\\\]/', $noiDung);
    return strlen($noiDung) + (int)$soKyTuMoRong;
}

/**
 * Soạn nội dung SMS nhắc trả thiết bị quá hạn: tiếng Việt KHÔNG DẤU, không quá 160 ký tự GSM-7,
 * chỉ nhắc việc mượn - trả, không chứa nội dung quảng cáo.
 * Mẫu: "[QLTS] Ban {ho_ten} dang muon {thiet_bi}, han tra {dd/mm/YYYY HH:ii}. Vui long tra tai {ten_phong_truc}."
 *
 * @param array<string, mixed> $phieu Có: ho_ten (hoặc ten_nguoi_muon), han_tra, ten_phong_truc, thiet_bi_chua_tra (tùy chọn)
 * @return string Nội dung tin nhắn
 */
function sms_tao_noi_dung_qua_han(array $phieu): string
{
    $hoTen = sms_bo_dau((string)($phieu['ho_ten'] ?? $phieu['ten_nguoi_muon'] ?? ''));

    $hanTraTho = trim((string)($phieu['han_tra'] ?? ''));
    $tsHanTra = $hanTraTho !== '' ? strtotime($hanTraTho) : false;
    $hanTra = $tsHanTra !== false ? date('d/m/Y H:i', $tsHanTra) : '--/--/---- --:--';

    $phongTruc = sms_bo_dau((string)($phieu['ten_phong_truc'] ?? ''));
    if ($phongTruc === '') {
        $phongTruc = 'phong truc';
    }

    // Xác định tên thiết bị chưa trả đầu tiên (tối đa 30 ký tự) + hậu tố nếu còn thiết bị khác
    $dsThietBi = is_array($phieu['thiet_bi_chua_tra'] ?? null) ? $phieu['thiet_bi_chua_tra'] : [];
    $tenThietBi = '';
    $tongSoLuong = 0;
    foreach ($dsThietBi as $tb) {
        if (!is_array($tb)) {
            continue;
        }
        $sl = max(1, (int)($tb['so_luong'] ?? 1));
        $tongSoLuong += $sl;
        if ($tenThietBi === '') {
            $tenSach = sms_bo_dau((string)($tb['ten_tai_san'] ?? ''));
            if ($tenSach !== '') {
                $tenThietBi = $tenSach;
            }
        }
    }

    $hauToThietBi = '';
    if ($tenThietBi === '') {
        $tenThietBi = 'thiet bi';
    } else {
        if (strlen($tenThietBi) > 30) {
            $tenThietBi = rtrim(substr($tenThietBi, 0, 30), " .,-/(");
            if ($tenThietBi === '') {
                $tenThietBi = 'thiet bi';
            }
        }
        $soConLai = max(0, $tongSoLuong - 1);
        if ($soConLai > 0) {
            $hauToThietBi = " +{$soConLai} thiet bi khac";
        }
    }

    $ghep = static function (string $ten, string $tenTb, string $hauTo, string $phong) use ($hanTra): string {
        $thietBiStr = trim($tenTb . $hauTo);
        if ($thietBiStr === '') {
            $thietBiStr = 'thiet bi';
        }
        $noiDung = "[QLTS] Ban {$ten} dang muon {$thietBiStr}, han tra {$hanTra}. Vui long tra tai {$phong}.";
        return preg_replace('/ {2,}/', ' ', $noiDung) ?? $noiDung;
    };

    $noiDung = $ghep($hoTen, $tenThietBi, $hauToThietBi, $phongTruc);

    // Nếu vượt 160 ký tự GSM-7: rút gọn tên thiết bị trước, rồi phòng trực, rồi họ tên (KHÔNG cắt hạn trả)
    $du = sms_do_dai_gsm7($noiDung) - SMS_DO_DAI_TOI_DA;
    if ($du > 0 && strlen($tenThietBi) > 8) {
        $tenThietBi = rtrim(substr($tenThietBi, 0, max(8, strlen($tenThietBi) - $du)), " .,-/(");
        if ($tenThietBi === '') {
            $tenThietBi = 'thiet bi';
        }
        $noiDung = $ghep($hoTen, $tenThietBi, $hauToThietBi, $phongTruc);
    }

    $du = sms_do_dai_gsm7($noiDung) - SMS_DO_DAI_TOI_DA;
    if ($du > 0 && strlen($phongTruc) > 8) {
        $phongTruc = rtrim(substr($phongTruc, 0, max(8, strlen($phongTruc) - $du)), " .,-/(");
        if ($phongTruc === '') {
            $phongTruc = 'phong';
        }
        $noiDung = $ghep($hoTen, $tenThietBi, $hauToThietBi, $phongTruc);
    }

    $du = sms_do_dai_gsm7($noiDung) - SMS_DO_DAI_TOI_DA;
    if ($du > 0 && strlen($hoTen) > 8) {
        $hoTen = rtrim(substr($hoTen, 0, max(8, strlen($hoTen) - $du)), " .,-/(");
        $noiDung = $ghep($hoTen, $tenThietBi, $hauToThietBi, $phongTruc);
    }

    // Bảo vệ cuối: đảm bảo luôn <= 160 GSM-7 mà tuyệt đối không cắt bớt năm/giờ hạn trả
    while (sms_do_dai_gsm7($noiDung) > SMS_DO_DAI_TOI_DA) {
        if (strlen($tenThietBi) > 1) {
            $tenThietBi = rtrim(substr($tenThietBi, 0, -1), " .,-/(");
        } elseif (strlen($phongTruc) > 1) {
            $phongTruc = rtrim(substr($phongTruc, 0, -1), " .,-/(");
        } elseif (strlen($hoTen) > 0) {
            $hoTen = rtrim(substr($hoTen, 0, -1), " .,-/(");
        } elseif ($hauToThietBi !== '') {
            $hauToThietBi = rtrim(substr($hauToThietBi, 0, -1));
        } else {
            break;
        }
        $noiDung = $ghep($hoTen, $tenThietBi, $hauToThietBi, $phongTruc);
    }

    return $noiDung;
}

/**
 * Soạn nội dung Email nhắc trả thiết bị quá hạn (tiếng Việt có dấu, rõ ràng, không viết toàn chữ hoa, không link lạ).
 *
 * @param array<string, mixed> $phieu
 * @param int|null $bayGio
 * @return array{tieu_de: string, html: string, text: string}
 */
function email_tao_noi_dung_qua_han(array $phieu, ?int $bayGio = null): array
{
    $bayGio = $bayGio ?? time();
    $hoTen = trim((string)($phieu['ho_ten'] ?? $phieu['ten_nguoi_muon'] ?? 'Anh/Chị'));
    $maPhieu = trim((string)($phieu['ma_phieu_muon'] ?? $phieu['ma_phieu'] ?? ''));
    $tsHanTra = strtotime((string)($phieu['han_tra'] ?? ''));
    $hanTraHienThi = $tsHanTra !== false ? date('d/m/Y H:i', $tsHanTra) : 'Không xác định';
    $phongTruc = trim((string)($phieu['ten_phong_truc'] ?? ''));
    if ($phongTruc === '') {
        $phongTruc = 'Phòng trực thiết bị';
    }

    // Tính số ngày / giờ quá hạn
    $quaHanChuoi = 'đã quá hạn';
    if ($tsHanTra !== false && $bayGio > $tsHanTra) {
        $soGio = max(1, (int)floor(($bayGio - $tsHanTra) / 3600));
        $soNgay = intdiv($soGio, 24);
        $gioDu = $soGio % 24;
        if ($soNgay > 0 && $gioDu > 0) {
            $quaHanChuoi = "{$soNgay} ngày {$gioDu} giờ";
        } elseif ($soNgay > 0) {
            $quaHanChuoi = "{$soNgay} ngày";
        } else {
            $quaHanChuoi = "{$soGio} giờ";
        }
    }

    // Danh sách thiết bị chưa trả
    $dsThietBi = is_array($phieu['thiet_bi_chua_tra'] ?? null) ? $phieu['thiet_bi_chua_tra'] : [];
    $dongTextTb = [];
    $dongHtmlTb = [];
    foreach ($dsThietBi as $tb) {
        $maTs = trim((string)($tb['ma_tai_san'] ?? ''));
        $tenTs = trim((string)($tb['ten_tai_san'] ?? ''));
        $nhan = $maTs !== '' ? "{$tenTs} ({$maTs})" : $tenTs;
        if ($nhan !== '') {
            $dongTextTb[] = '- ' . $nhan;
            $dongHtmlTb[] = '<li>' . htmlspecialchars($nhan, ENT_QUOTES, 'UTF-8') . '</li>';
        }
    }
    if (empty($dongTextTb)) {
        $dongTextTb[] = '- Thiết bị thuộc phiếu ' . $maPhieu;
        $dongHtmlTb[] = '<li>Thiết bị thuộc phiếu ' . htmlspecialchars($maPhieu, ENT_QUOTES, 'UTF-8') . '</li>';
    }

    $tieuDe = "Nhắc trả thiết bị quá hạn - phiếu {$maPhieu}";

    $text = "Chào {$hoTen},\n\n"
        . "Phiếu mượn thiết bị {$maPhieu} của bạn đã quá hạn trả.\n"
        . "- Hạn trả: {$hanTraHienThi}\n"
        . "- Thời gian quá hạn: {$quaHanChuoi}\n"
        . "- Phòng trực nhận lại: {$phongTruc}\n\n"
        . "Danh sách thiết bị chưa trả:\n"
        . implode("\n", $dongTextTb) . "\n\n"
        . "Vui lòng mang thiết bị đến trả tại {$phongTruc} trong thời gian sớm nhất.\n"
        . "Nếu bạn đã trả thiết bị, vui lòng bỏ qua thông báo này hoặc liên hệ phòng trực để đối chiếu.\n\n"
        . "Trân trọng,\nHệ thống quản lý mượn trả tài sản.";

    $hoTenEsc = htmlspecialchars($hoTen, ENT_QUOTES, 'UTF-8');
    $maPhieuEsc = htmlspecialchars($maPhieu, ENT_QUOTES, 'UTF-8');
    $hanTraEsc = htmlspecialchars($hanTraHienThi, ENT_QUOTES, 'UTF-8');
    $quaHanEsc = htmlspecialchars($quaHanChuoi, ENT_QUOTES, 'UTF-8');
    $phongTrucEsc = htmlspecialchars($phongTruc, ENT_QUOTES, 'UTF-8');
    $html = '<div style="font-family: Arial, sans-serif; font-size: 14px; color: #222; line-height: 1.6;">'
        . "<p>Chào <strong>{$hoTenEsc}</strong>,</p>"
        . "<p>Phiếu mượn thiết bị <strong>{$maPhieuEsc}</strong> của bạn đã quá hạn trả.</p>"
        . '<ul>'
        . "<li><strong>Hạn trả:</strong> {$hanTraEsc}</li>"
        . "<li><strong>Thời gian quá hạn:</strong> {$quaHanEsc}</li>"
        . "<li><strong>Phòng trực nhận lại:</strong> {$phongTrucEsc}</li>"
        . '</ul>'
        . '<p><strong>Danh sách thiết bị chưa trả:</strong></p>'
        . '<ul>' . implode('', $dongHtmlTb) . '</ul>'
        . "<p>Vui lòng mang thiết bị đến trả tại <strong>{$phongTrucEsc}</strong> trong thời gian sớm nhất.</p>"
        . '<p style="color: #555; font-size: 13px;">Nếu bạn đã trả thiết bị, vui lòng bỏ qua thông báo này hoặc liên hệ phòng trực để đối chiếu.</p>'
        . '<p>Trân trọng,<br>Hệ thống quản lý mượn trả tài sản.</p>'
        . '</div>';

    return [
        'tieu_de' => $tieuDe,
        'html'    => $html,
        'text'    => $text,
    ];
}

// =====================================================================
// 2. NHẬT KÝ GỬI (TỆP JSONL - KHÔNG DÙNG CSDL)
// =====================================================================

/**
 * Đường dẫn tệp nhật ký SMS (src/app/storage/sms-nhat-ky.jsonl hoặc tệp tạm khi kiểm thử).
 */
function sms_duong_dan_nhat_ky(): string
{
    $tepThu = $GLOBALS['__sms_thu_nghiem']['tep_nhat_ky'] ?? null;
    if (is_string($tepThu) && $tepThu !== '') {
        return $tepThu;
    }
    return dirname(__DIR__) . '/storage/sms-nhat-ky.jsonl';
}

/**
 * Kiểm tra tệp nhật ký có ghi được hay không TRƯỚC khi gửi tin.
 * Mở tệp ở chế độ nối thêm (tạo tệp rỗng nếu chưa có) rồi đóng ngay, không ghi dữ liệu.
 */
function sms_kiem_tra_ghi_duoc_nhat_ky(): bool
{
    $tep = sms_duong_dan_nhat_ky();
    $thuMuc = dirname($tep);
    if (!is_dir($thuMuc) && !@mkdir($thuMuc, 0775, true) && !is_dir($thuMuc)) {
        return false;
    }
    $f = @fopen($tep, 'ab');
    if ($f === false) {
        return false;
    }
    fclose($f);
    return true;
}

/**
 * Ghi một bản ghi nhật ký (một dòng JSON) bằng FILE_APPEND | LOCK_EX.
 * Chỉ ghi các trường cho phép; tuyệt đối không ghi số điện thoại đầy đủ, nội dung, mật khẩu hay khóa API.
 *
 * @param array<string, mixed> $banGhi
 * @return bool True nếu ghi thành công
 */
function sms_ghi_nhat_ky(array $banGhi): bool
{
    $kenh = strtolower(trim((string)($banGhi['kenh'] ?? KENH_SMS)));
    if (!in_array($kenh, [KENH_SMS, KENH_EMAIL], true)) {
        $kenh = KENH_SMS;
    }
    $dong = [
        'phieu_muon_id'     => (int)($banGhi['phieu_muon_id'] ?? 0),
        'nhan_vien_gui_id'  => isset($banGhi['nhan_vien_gui_id']) && (int)$banGhi['nhan_vien_gui_id'] > 0 ? (int)$banGhi['nhan_vien_gui_id'] : null,
        'so_dien_thoai_che' => $banGhi['so_dien_thoai_che'] ?? null,
        'do_dai_noi_dung'   => (int)($banGhi['do_dai_noi_dung'] ?? 0),
        'nha_cung_cap'      => (string)($banGhi['nha_cung_cap'] ?? ''),
        'trang_thai'        => (string)($banGhi['trang_thai'] ?? SMS_LOI),
        'ma_loi'            => (string)($banGhi['ma_loi'] ?? ''),
        'gui_luc'           => (string)($banGhi['gui_luc'] ?? date('Y-m-d H:i:s')),
        'kenh'              => $kenh,
    ];

    $json = json_encode($dong, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    $tep = sms_duong_dan_nhat_ky();
    $thuMuc = dirname($tep);
    if (!is_dir($thuMuc) && !@mkdir($thuMuc, 0775, true) && !is_dir($thuMuc)) {
        return false;
    }

    return @file_put_contents($tep, $json . PHP_EOL, FILE_APPEND | LOCK_EX) !== false;
}

/**
 * Đọc nhật ký SMS, lọc theo phiếu mượn nếu có. Dòng hỏng (JSON lỗi) được bỏ qua.
 * Dùng để kiểm tra khoảng cách giờ, số lần tối đa và hiển thị lịch sử trên trang chi tiết.
 *
 * @param int|null $phieuId ID phiếu mượn (null = toàn bộ)
 * @return list<array<string, mixed>> Danh sách bản ghi theo thứ tự thời gian ghi
 */
function sms_doc_nhat_ky(?int $phieuId): array
{
    $tep = sms_duong_dan_nhat_ky();
    if (!is_file($tep)) {
        return [];
    }
    $cacDong = @file($tep, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($cacDong === false) {
        return [];
    }

    $ketQua = [];
    foreach ($cacDong as $dong) {
        $banGhi = json_decode($dong, true);
        if (!is_array($banGhi) || !isset($banGhi['phieu_muon_id'])) {
            continue;
        }
        if ($phieuId !== null && (int)$banGhi['phieu_muon_id'] !== $phieuId) {
            continue;
        }
        // Tương thích với dòng nhật ký cũ không có trường 'kenh' -> coi là 'sms'
        if (!isset($banGhi['kenh']) || !in_array($banGhi['kenh'], [KENH_SMS, KENH_EMAIL], true)) {
            $banGhi['kenh'] = KENH_SMS;
        }
        $ketQua[] = $banGhi;
    }

    return $ketQua;
}

// =====================================================================
// 3. ĐIỀU KIỆN NHẮC
// =====================================================================

/**
 * Đếm số lượt nhắc thành công (DA_GUI) và mốc thời gian gửi cuối của một phiếu.
 * Các bản ghi DA_GUI từ nhiều kênh trong cùng 1 lượt (cách nhau <= NHAC_KHOANG_GOM_LUOT_GIAY)
 * chỉ tính là 1 lượt chung.
 *
 * @param list<array<string, mixed>> $nhatKyPhieu
 * @return array{so_luot: int, lan_gui_cuoi: int}
 */
function sms_dem_luot_da_gui(array $nhatKyPhieu): array
{
    $cacMoc = [];
    foreach ($nhatKyPhieu as $banGhi) {
        if (($banGhi['trang_thai'] ?? '') !== SMS_DA_GUI) {
            continue;
        }
        $ts = strtotime((string)($banGhi['gui_luc'] ?? ''));
        if ($ts !== false) {
            $cacMoc[] = $ts;
        }
    }
    if (empty($cacMoc)) {
        return ['so_luot' => 0, 'lan_gui_cuoi' => 0];
    }
    sort($cacMoc, SORT_NUMERIC);
    $soLuot = 1;
    $mocLuot = $cacMoc[0];
    foreach ($cacMoc as $ts) {
        if (($ts - $mocLuot) >= NHAC_KHOANG_GOM_LUOT_GIAY) {
            $soLuot++;
            $mocLuot = $ts;
        }
    }
    return ['so_luot' => $soLuot, 'lan_gui_cuoi' => end($cacMoc)];
}

/**
 * Đánh giá điều kiện CHUNG của phiếu (quá hạn, số lượt tối đa, khoảng cách giờ, khung giờ).
 * Không kiểm tra SĐT/Email để dùng chung cho cả SMS và Email.
 *
 * @param array<string, mixed> $phieu
 * @param list<array<string, mixed>> $nhatKyPhieu
 * @param array<string, mixed> $cauHinh Cấu hình giới hạn (từ sms_cau_hinh())
 * @param int|null $bayGio
 * @return array{hop_le: bool, ma_loi: string}
 */
function sms_danh_gia_dieu_kien_chung(array $phieu, array $nhatKyPhieu, array $cauHinh, ?int $bayGio = null): array
{
    $bayGio = $bayGio ?? time();

    if (($phieu['trang_thai'] ?? '') !== PHIEU_MUON_DANG_MUON) {
        return ['hop_le' => false, 'ma_loi' => 'phieu_da_tra'];
    }

    // Ưu tiên cờ la_qua_han do MySQL tính (han_tra < NOW()) để tránh lệch giờ PHP - MySQL
    if (array_key_exists('la_qua_han', $phieu) && $phieu['la_qua_han'] !== null) {
        $quaHan = (int)$phieu['la_qua_han'] === 1;
    } else {
        $tsHan = strtotime((string)($phieu['han_tra'] ?? ''));
        $quaHan = $tsHan !== false && $tsHan < $bayGio;
    }
    if (!$quaHan) {
        return ['hop_le' => false, 'ma_loi' => 'chua_qua_han'];
    }

    $thongKeLuot = sms_dem_luot_da_gui($nhatKyPhieu);
    if ($thongKeLuot['so_luot'] >= (int)$cauHinh['toi_da_so_lan']) {
        return ['hop_le' => false, 'ma_loi' => 'da_du_so_lan'];
    }

    if ($thongKeLuot['lan_gui_cuoi'] > 0 && ($bayGio - $thongKeLuot['lan_gui_cuoi']) < (int)$cauHinh['khoang_cach_gio'] * 3600) {
        return ['hop_le' => false, 'ma_loi' => 'chua_du_khoang_cach'];
    }

    if (!sms_trong_khung_gio($cauHinh, $bayGio)) {
        return ['hop_le' => false, 'ma_loi' => 'ngoai_khung_gio'];
    }

    return ['hop_le' => true, 'ma_loi' => ''];
}

/**
 * Đánh giá một phiếu có đủ điều kiện nhắc SMS tại thời điểm $bayGio hay không.
 * Hàm thuần (không đọc CSDL / tệp), dễ kiểm thử. Chỉ các lượt DA_GUI mới được tính vào
 * khoảng cách giờ và số lần tối đa (LOI / BO_QUA không tính).
 *
 * @param array<string, mixed> $phieu Phiếu đọc từ CSDL (trang_thai, han_tra, la_qua_han, so_dien_thoai)
 * @param list<array<string, mixed>> $nhatKyPhieu Nhật ký nhắc của riêng phiếu này
 * @param array<string, mixed> $cauHinh Cấu hình từ sms_cau_hinh()
 * @param int|null $bayGio Mốc thời gian đánh giá (mặc định time())
 * @return array{hop_le: bool, ma_loi: string, so_dien_thoai: string|null}
 */
function sms_danh_gia_dieu_kien(array $phieu, array $nhatKyPhieu, array $cauHinh, ?int $bayGio = null): array
{
    $bayGio = $bayGio ?? time();
    $sdt = sms_chuan_hoa_so_dien_thoai((string)($phieu['so_dien_thoai'] ?? ''));
    $tuChoi = static fn(string $maLoi): array => ['hop_le' => false, 'ma_loi' => $maLoi, 'so_dien_thoai' => $sdt];

    if (($phieu['trang_thai'] ?? '') !== PHIEU_MUON_DANG_MUON) {
        return $tuChoi('phieu_da_tra');
    }

    if (array_key_exists('la_qua_han', $phieu) && $phieu['la_qua_han'] !== null) {
        $quaHan = (int)$phieu['la_qua_han'] === 1;
    } else {
        $tsHan = strtotime((string)($phieu['han_tra'] ?? ''));
        $quaHan = $tsHan !== false && $tsHan < $bayGio;
    }
    if (!$quaHan) {
        return $tuChoi('chua_qua_han');
    }

    if ($sdt === null) {
        return $tuChoi('khong_co_so_dien_thoai');
    }

    $chung = sms_danh_gia_dieu_kien_chung($phieu, $nhatKyPhieu, $cauHinh, $bayGio);
    if (!$chung['hop_le']) {
        return $tuChoi($chung['ma_loi']);
    }

    return ['hop_le' => true, 'ma_loi' => '', 'so_dien_thoai' => $sdt];
}

/**
 * Kiểm tra thời điểm có nằm trong khung giờ được phép gửi [gio_gui_tu, gio_gui_den).
 */
function sms_trong_khung_gio(array $cauHinh, ?int $bayGio = null): bool
{
    $gio = (int)date('G', $bayGio ?? time());
    return $gio >= (int)$cauHinh['gio_gui_tu'] && $gio < (int)$cauHinh['gio_gui_den'];
}

/**
 * Diễn giải mã lỗi / mã bỏ qua sang câu tiếng Việt hiển thị cho cán bộ.
 */
function sms_mo_ta_ma_loi(string $maLoi): string
{
    if (str_starts_with($maLoi, 'local_') && str_contains($maLoi, '|cloud_')) {
        [$phanLocal, $phanCloud] = explode('|cloud_', $maLoi, 2);
        $maLocal = substr($phanLocal, 6);
        return 'Không gửi được qua cả cổng Local (' . rtrim(sms_mo_ta_ma_loi($maLocal), '.') . ') và Cloud (' . rtrim(sms_mo_ta_ma_loi($phanCloud), '.') . ').';
    }
    if (str_starts_with($maLoi, 'http_')) {
        return 'Cổng SMS trả về mã lỗi HTTP ' . substr($maLoi, 5) . '.';
    }
    if (str_starts_with($maLoi, 'curl_')) {
        return 'Không kết nối được tới cổng SMS (mã cURL ' . substr($maLoi, 5) . ').';
    }
    return match ($maLoi) {
        ''                          => 'Đã gửi nhắc trả.',
        'sms_dang_tat'              => 'Cả hai kênh nhắc SMS và Email đều đang tắt trong cấu hình.',
        'khong_tim_thay_phieu'      => 'Không tìm thấy phiếu mượn.',
        'khac_phong_truc'           => 'Phiếu mượn không thuộc phòng trực của bạn.',
        'phieu_da_tra'              => 'Phiếu đã trả đủ thiết bị, không cần nhắc.',
        'chua_qua_han'              => 'Phiếu chưa quá hạn trả, chưa được nhắc.',
        'khong_co_so_dien_thoai'    => 'Người mượn không có số điện thoại di động hợp lệ.',
        'khong_co_email'            => 'Người mượn không có địa chỉ email hợp lệ.',
        'khong_co_thong_tin_lien_he' => 'Người mượn thiếu cả số điện thoại và email hợp lệ cho các kênh đang bật.',
        'da_du_so_lan'              => 'Phiếu đã được nhắc đủ số lần tối đa.',
        'chua_du_khoang_cach'       => 'Phiếu vừa được nhắc gần đây, chưa đủ khoảng cách giữa hai lần nhắc.',
        'ngoai_khung_gio'           => 'Ngoài khung giờ được phép gửi nhắc.',
        'dang_xu_ly'                => 'Phiếu đang được một yêu cầu khác nhắc, vui lòng thử lại sau.',
        'khong_ghi_duoc_nhat_ky'    => 'Không ghi được tệp nhật ký nhắc (src/app/storage). Đã hủy gửi để tránh gửi trùng.',
        'chua_trien_khai'           => 'Nhà cung cấp eSMS chưa được triển khai.',
        'nha_cung_cap_khong_hop_le' => 'Nhà cung cấp SMS trong cấu hình không hợp lệ.',
        'cau_hinh_url_khong_hop_le' => 'URL cổng Android SMS Gateway trong cấu hình không hợp lệ.',
        'thieu_curl'                => 'Máy chủ PHP chưa bật tiện ích cURL.',
        'thieu_cau_hinh_smtp'       => 'Chưa cấu hình đầy đủ thông tin SMTP trong config.local.php.',
        'thieu_phpmailer'           => 'Thiếu thư viện PHPMailer trong src/app/vendor/phpmailer/.',
        'email_khong_hop_le'        => 'Địa chỉ email người nhận không hợp lệ.',
        'loi_smtp'                  => 'Không gửi được email qua máy chủ SMTP.',
        default                     => 'Lỗi hệ thống khi gửi nhắc.',
    };
}

// =====================================================================
// 4. NHÀ CUNG CẤP GỬI TIN
// =====================================================================

/**
 * Điều phối gửi tin tới nhà cung cấp theo cấu hình.
 * Trả thêm 'nha_cung_cap_thuc_te' để nhật ký ghi đúng cổng đã dùng (đặc biệt với 'android_tu_dong').
 *
 * @return array{thanh_cong: bool, ma_loi: string, nha_cung_cap_thuc_te?: string}
 */
function sms_gui_qua_nha_cung_cap(string $sdtChuan, string $noiDung, array $cauHinh): array
{
    return match ($cauHinh['nha_cung_cap']) {
        'mo_phong'        => sms_gui_mo_phong($sdtChuan, $noiDung) + ['nha_cung_cap_thuc_te' => 'mo_phong'],
        'android_gateway' => sms_gui_android_gateway($sdtChuan, $noiDung, (array)$cauHinh['android_gateway']) + ['nha_cung_cap_thuc_te' => 'android_gateway'],
        'android_cloud'   => sms_gui_android_cloud($sdtChuan, $noiDung, (array)($cauHinh['android_cloud'] ?? [])) + ['nha_cung_cap_thuc_te' => 'android_cloud'],
        'android_tu_dong' => sms_gui_android_tu_dong($sdtChuan, $noiDung, $cauHinh),
        'esms'            => sms_gui_esms($sdtChuan, $noiDung, (array)$cauHinh['esms']) + ['nha_cung_cap_thuc_te' => 'esms'],
        default           => ['thanh_cong' => false, 'ma_loi' => 'nha_cung_cap_khong_hop_le'],
    };
}

/**
 * Nhà cung cấp MÔ PHỎNG: không gửi tin thật, chỉ báo thành công để ghi nhật ký DA_GUI (phục vụ demo).
 *
 * @return array{thanh_cong: bool, ma_loi: string}
 */
function sms_gui_mo_phong(string $sdtChuan, string $noiDung): array
{
    return ['thanh_cong' => true, 'ma_loi' => ''];
}

/**
 * Hàm nội bộ gửi POST JSON tới cổng Android SMS Gateway (dùng chung cho Local và Cloud).
 * Phân biệt rõ lỗi pha kết nối (trước khi gửi được yêu cầu) với lỗi sau khi đã kết nối / đã có phản hồi HTTP.
 *
 * @param array{url?: string, tai_khoan?: string, mat_khau?: string} $ch
 * @param bool $chiHttps Bắt buộc giao thức https:// (dùng cho Cloud)
 * @param int $connectTimeout Thời gian chờ kết nối tối đa (giây)
 * @param int $timeout Tổng thời gian chờ yêu cầu tối đa (giây)
 * @return array{thanh_cong: bool, ma_loi: string, loi_ket_noi: bool}
 */
function sms_gui_http_android_gateway(string $sdtChuan, string $noiDung, array $ch, bool $chiHttps = false, int $connectTimeout = 5, int $timeout = 10): array
{
    $url = trim((string)($ch['url'] ?? ''));
    $mauGiaoThuc = $chiHttps ? '~^https://~i' : '~^https?://~i';
    if ($url === '' || !preg_match($mauGiaoThuc, $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return ['thanh_cong' => false, 'ma_loi' => 'cau_hinh_url_khong_hop_le', 'loi_ket_noi' => false];
    }

    $duLieu = json_encode([
        'textMessage'  => ['text' => $noiDung],
        'phoneNumbers' => [$sdtChuan],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $tuyChon = [
        'chi_https'       => $chiHttps,
        'connect_timeout' => max(1, $connectTimeout),
        'timeout'         => max(1, $timeout),
    ];

    // Điểm bơm giả lập HTTP chỉ dùng cho kiểm thử tự động (không gọi mạng thật)
    $hamHttpGia = $GLOBALS['__sms_thu_nghiem']['ham_gui_http'] ?? null;
    if (is_callable($hamHttpGia)) {
        $kqGia = $hamHttpGia($url, (string)$duLieu, $ch, $tuyChon);
        $maLoiCurl = (int)($kqGia['ma_loi_curl'] ?? 0);
        $maHttp = (int)($kqGia['ma_http'] ?? 0);
        $daKetNoi = (bool)($kqGia['da_ket_noi'] ?? ($maLoiCurl === 0 && $maHttp > 0));
    } else {
        if (!function_exists('curl_init')) {
            return ['thanh_cong' => false, 'ma_loi' => 'thieu_curl', 'loi_ket_noi' => false];
        }

        $ketNoi = curl_init($url);
        curl_setopt_array($ketNoi, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $duLieu,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_CONNECTTIMEOUT => $tuyChon['connect_timeout'],
            CURLOPT_TIMEOUT        => $tuyChon['timeout'],
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS      => $chiHttps ? CURLPROTO_HTTPS : (CURLPROTO_HTTP | CURLPROTO_HTTPS),
        ]);

        $taiKhoan = (string)($ch['tai_khoan'] ?? '');
        if ($taiKhoan !== '') {
            curl_setopt($ketNoi, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
            curl_setopt($ketNoi, CURLOPT_USERPWD, $taiKhoan . ':' . (string)($ch['mat_khau'] ?? ''));
        }

        curl_exec($ketNoi);
        $maLoiCurl = curl_errno($ketNoi);
        $maHttp = (int)curl_getinfo($ketNoi, CURLINFO_RESPONSE_CODE);
        $thoiGianKetNoi = (float)curl_getinfo($ketNoi, CURLINFO_CONNECT_TIME);
        $thoiGianTruocTruyen = (float)curl_getinfo($ketNoi, CURLINFO_PRETRANSFER_TIME);
        $soByteGui = (float)curl_getinfo($ketNoi, CURLINFO_SIZE_UPLOAD);
        $daKetNoi = ($thoiGianKetNoi > 0.0) || ($thoiGianTruocTruyen > 0.0) || ($soByteGui > 0.0);
        unset($ketNoi);
    }

    if ($maLoiCurl !== 0) {
        // Chỉ coi là lỗi kết nối khi chưa kết nối được tới máy chủ (phân giải DNS / từ chối kết nối / SSL handshake / timeout kết nối)
        $cacMaLoiKetNoi = [
            defined('CURLE_COULDNT_RESOLVE_PROXY') ? CURLE_COULDNT_RESOLVE_PROXY : 5,
            defined('CURLE_COULDNT_RESOLVE_HOST') ? CURLE_COULDNT_RESOLVE_HOST : 6,
            defined('CURLE_COULDNT_CONNECT') ? CURLE_COULDNT_CONNECT : 7,
            defined('CURLE_SSL_CONNECT_ERROR') ? CURLE_SSL_CONNECT_ERROR : 35,
        ];
        $maTimeout = defined('CURLE_OPERATION_TIMEDOUT') ? CURLE_OPERATION_TIMEDOUT : 28;
        $laLoiKetNoi = in_array($maLoiCurl, $cacMaLoiKetNoi, true)
            || ($maLoiCurl === $maTimeout && !$daKetNoi);

        return ['thanh_cong' => false, 'ma_loi' => 'curl_' . $maLoiCurl, 'loi_ket_noi' => $laLoiKetNoi];
    }

    if ($maHttp < 200 || $maHttp >= 300) {
        return ['thanh_cong' => false, 'ma_loi' => 'http_' . $maHttp, 'loi_ket_noi' => false];
    }

    return ['thanh_cong' => true, 'ma_loi' => '', 'loi_ket_noi' => false];
}

/**
 * Gửi qua ứng dụng Android SMS Gateway (github.com/capcom6/android-sms-gateway) chạy trên điện thoại trong mạng LAN.
 * POST JSON {"textMessage":{"text":...},"phoneNumbers":["+84..."]}, Basic Auth nếu có tài khoản, timeout 10 giây.
 * Mã HTTP 2xx (thường là 202 Accepted) được coi là đã giao cho điện thoại gửi.
 *
 * @param array{url?: string, tai_khoan?: string, mat_khau?: string} $ch
 * @return array{thanh_cong: bool, ma_loi: string}
 */
function sms_gui_android_gateway(string $sdtChuan, string $noiDung, array $ch): array
{
    $kq = sms_gui_http_android_gateway($sdtChuan, $noiDung, $ch, false, 5, 10);
    return ['thanh_cong' => $kq['thanh_cong'], 'ma_loi' => $kq['ma_loi']];
}

/**
 * Gửi qua ứng dụng Android SMS Gateway chế độ Cloud Server (bắt buộc HTTPS).
 * POST JSON {"textMessage":{"text":...},"phoneNumbers":["+84..."]}, Basic Auth, timeout 10 giây.
 *
 * @param array{url?: string, tai_khoan?: string, mat_khau?: string} $ch
 * @return array{thanh_cong: bool, ma_loi: string}
 */
function sms_gui_android_cloud(string $sdtChuan, string $noiDung, array $ch): array
{
    $kq = sms_gui_http_android_gateway($sdtChuan, $noiDung, $ch, true, 5, 10);
    return ['thanh_cong' => $kq['thanh_cong'], 'ma_loi' => $kq['ma_loi']];
}

/**
 * Chế độ tự động: thử cổng Local trước (CONNECTTIMEOUT ngắn 3 giây).
 * CHỈ chuyển sang Cloud khi lỗi kết nối tới điện thoại trước khi gửi được yêu cầu.
 * Không chuyển sang Cloud nếu Local đã phản hồi HTTP (kể cả 401/5xx) hoặc timeout sau khi đã kết nối (tránh gửi trùng).
 *
 * @param array<string, mixed> $cauHinh
 * @return array{thanh_cong: bool, ma_loi: string, nha_cung_cap_thuc_te: string}
 */
function sms_gui_android_tu_dong(string $sdtChuan, string $noiDung, array $cauHinh): array
{
    $kqLocal = sms_gui_http_android_gateway($sdtChuan, $noiDung, (array)($cauHinh['android_gateway'] ?? []), false, 3, 10);
    if ($kqLocal['thanh_cong']) {
        return [
            'thanh_cong'           => true,
            'ma_loi'               => '',
            'nha_cung_cap_thuc_te' => 'android_gateway',
        ];
    }

    if (!$kqLocal['loi_ket_noi']) {
        return [
            'thanh_cong'           => false,
            'ma_loi'               => $kqLocal['ma_loi'],
            'nha_cung_cap_thuc_te' => 'android_gateway',
        ];
    }

    $kqCloud = sms_gui_http_android_gateway($sdtChuan, $noiDung, (array)($cauHinh['android_cloud'] ?? []), true, 5, 10);
    if ($kqCloud['thanh_cong']) {
        return [
            'thanh_cong'           => true,
            'ma_loi'               => '',
            'nha_cung_cap_thuc_te' => 'android_cloud',
        ];
    }

    return [
        'thanh_cong'           => false,
        'ma_loi'               => 'local_' . $kqLocal['ma_loi'] . '|cloud_' . $kqCloud['ma_loi'],
        'nha_cung_cap_thuc_te' => 'android_cloud',
    ];
}

/**
 * Khung tích hợp eSMS.vn - CHƯA TRIỂN KHAI, không gọi mạng.
 * Khi triển khai: gọi API SendMultipleMessage_V4 với ApiKey, SecretKey, Brandname đã đăng ký,
 * SmsType = 2 (tin chăm sóc khách hàng - CSKH, bắt buộc dùng brandname và mẫu nội dung đã duyệt).
 *
 * @param array{api_key?: string, secret_key?: string, brandname?: string} $ch
 * @return array{thanh_cong: bool, ma_loi: string}
 */
function sms_gui_esms(string $sdtChuan, string $noiDung, array $ch): array
{
    return ['thanh_cong' => false, 'ma_loi' => 'chua_trien_khai'];
}

/**
 * Gửi email nhắc quá hạn bằng PHPMailer qua SMTP (UTF-8, timeout 10s, bắt mọi ngoại lệ).
 * Tuyệt đối không ghi mật khẩu SMTP vào log hay thông báo lỗi.
 *
 * @return array{thanh_cong: bool, ma_loi: string}
 */
function email_gui_phpmailer(string $den, string $tieuDe, string $noiDungHtml, string $noiDungText, array $anhNhung = []): array
{
    $den = trim($den);
    if ($den === '' || filter_var($den, FILTER_VALIDATE_EMAIL) === false) {
        return ['thanh_cong' => false, 'ma_loi' => 'email_khong_hop_le'];
    }

    $ch = email_cau_hinh();

    // Cho phép kiểm thử tự động mock hàm gửi email để không gửi thư thật
    $hamGia = $GLOBALS['__sms_thu_nghiem']['ham_gui_email'] ?? null;
    if (is_callable($hamGia)) {
        try {
            $kq = $hamGia($den, $tieuDe, $noiDungHtml, $noiDungText, $ch);
            if (is_array($kq) && array_key_exists('thanh_cong', $kq)) {
                return [
                    'thanh_cong' => (bool)$kq['thanh_cong'],
                    'ma_loi'     => (string)($kq['ma_loi'] ?? ($kq['thanh_cong'] ? '' : 'loi_smtp')),
                ];
            }
            return ['thanh_cong' => false, 'ma_loi' => 'loi_smtp'];
        } catch (Throwable $e) {
            return ['thanh_cong' => false, 'ma_loi' => 'loi_smtp'];
        }
    }

    if ($ch['smtp_host'] === '' || $ch['tai_khoan'] === '' || $ch['mat_khau'] === '') {
        return ['thanh_cong' => false, 'ma_loi' => 'thieu_cau_hinh_smtp'];
    }

    $thuMucVendor = dirname(__DIR__) . '/vendor/phpmailer';
    $cacTep = ['Exception.php', 'PHPMailer.php', 'SMTP.php'];
    foreach ($cacTep as $tep) {
        if (!is_file($thuMucVendor . '/' . $tep)) {
            return ['thanh_cong' => false, 'ma_loi' => 'thieu_phpmailer'];
        }
    }
    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class, false)) {
        require_once $thuMucVendor . '/Exception.php';
        require_once $thuMucVendor . '/PHPMailer.php';
        require_once $thuMucVendor . '/SMTP.php';
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $ch['smtp_host'];
        $mail->Port = (int)$ch['smtp_port'];
        $mail->SMTPAuth = true;
        $mail->Username = $ch['tai_khoan'];
        $mail->Password = $ch['mat_khau'];
        if ($ch['ma_hoa'] === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($ch['ma_hoa'] === 'tls') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 10;
        $mail->SMTPDebug = 0;

        $mail->setFrom($ch['tai_khoan'], $ch['ten_nguoi_gui']);
        $mail->addAddress($den);
        $mail->isHTML(true);
        $mail->Subject = $tieuDe;
        $mail->Body = $noiDungHtml;
        $mail->AltBody = $noiDungText;

        foreach ($anhNhung as $anh) {
            if (!empty($anh['noi_dung']) && !empty($anh['cid'])) {
                $mail->addStringEmbeddedImage(
                    (string)$anh['noi_dung'],
                    (string)$anh['cid'],
                    (string)($anh['ten'] ?? 'qr.png'),
                    'base64',
                    (string)($anh['mime'] ?? 'image/png')
                );
            }
        }

        $mail->send();
        return ['thanh_cong' => true, 'ma_loi' => ''];
    } catch (Throwable $e) {
        // Lọc bỏ mật khẩu nếu có lỡ xuất hiện trong thông điệp ngoại lệ
        $thongDiep = $e->getMessage();
        if ($ch['mat_khau'] !== '') {
            $thongDiep = str_replace($ch['mat_khau'], '***', $thongDiep);
        }
        error_log('[EMAIL] Lỗi SMTP tới ' . (sms_che_email($den) ?? '***') . ': ' . $thongDiep);
        return ['thanh_cong' => false, 'ma_loi' => 'loi_smtp'];
    }
}

// =====================================================================
// 5. TRUY VẤN PHIẾU (CHỈ SELECT)
// =====================================================================

/**
 * Kiểm tra bảng nguoi_muon có cột email hay chưa (chỉ đọc, để không lỗi nếu CSDL chưa chạy ALTER).
 */
function sms_bang_nguoi_muon_co_email(): bool
{
    static $coCot = null;
    if ($coCot !== null) {
        return $coCot;
    }
    try {
        $res = db()->query("SHOW COLUMNS FROM nguoi_muon LIKE 'email'");
        $coCot = ($res instanceof mysqli_result && $res->num_rows > 0);
    } catch (Throwable $e) {
        $coCot = false;
    }
    return $coCot;
}

/**
 * Tải danh sách thiết bị chưa trả của một phiếu mượn (chỉ SELECT, phục vụ nội dung email).
 *
 * @return list<array{ma_tai_san: string, ten_tai_san: string}>
 */
function sms_tai_thiet_bi_chua_tra(int $phieuId): array
{
    if ($phieuId <= 0) {
        return [];
    }
    try {
        $sql = "SELECT ts.ma_tai_san, ts.ten_tai_san
                FROM chi_tiet_muon ctm
                JOIN tai_san ts ON ctm.tai_san_id = ts.id
                WHERE ctm.phieu_muon_id = ? AND ctm.thoi_gian_tra IS NULL
                ORDER BY ctm.id ASC";
        $stmt = db()->prepare($sql);
        $stmt->bind_param('i', $phieuId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    } catch (Throwable $e) {
        error_log('[SMS] Không tải được danh sách thiết bị chưa trả cho phiếu #' . $phieuId . ': ' . $e->getMessage());
        return [];
    }
}

/**
 * Đọc thông tin tối thiểu của một phiếu mượn phục vụ nhắc SMS/Email (chỉ SELECT).
 * Cờ la_qua_han do MySQL tính theo NOW() để tránh tin dữ liệu từ client.
 *
 * @return array<string, mixed>|null
 */
function sms_tai_phieu(int $phieuId): ?array
{
    if ($phieuId <= 0) {
        return null;
    }
    $cotEmail = sms_bang_nguoi_muon_co_email() ? ', nm.email' : '';
    $sql = "SELECT pm.id, pm.ma_phieu_muon, pm.trang_thai, pm.han_tra, pm.phong_truc_id,
                   (pm.han_tra < NOW()) AS la_qua_han,
                   nm.ma_so_truong, nm.ho_ten, nm.so_dien_thoai{$cotEmail},
                   pt.ten_phong_truc
            FROM phieu_muon pm
            JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id
            JOIN phong_truc pt ON pm.phong_truc_id = pt.id
            WHERE pm.id = ?
            LIMIT 1";
    $stmt = db()->prepare($sql);
    $stmt->bind_param('i', $phieuId);
    $stmt->execute();
    $phieu = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$phieu) {
        return null;
    }
    $phieu['thiet_bi_chua_tra'] = sms_tai_thiet_bi_chua_tra($phieuId);
    return $phieu;
}

/**
 * Danh sách phiếu CẦN NHẮC: đang mượn + quá hạn, có ít nhất một kênh liên hệ hợp lệ (SĐT nếu SMS bật,
 * hoặc Email nếu Email bật), chưa nhắc trong khoảng cách giờ, chưa đủ số lần tối đa và đang trong khung giờ gửi.
 *
 * @param int|null $phongTrucId Giới hạn theo phòng trực (null = toàn trường, dùng cho tác vụ định kỳ)
 * @return list<array<string, mixed>>
 */
function sms_danh_sach_phieu_can_nhac(?int $phongTrucId): array
{
    $chSms = sms_cau_hinh();
    $chEmail = email_cau_hinh();
    if ((!$chSms['bat'] && !$chEmail['bat']) || !sms_trong_khung_gio($chSms)) {
        return [];
    }

    $cotEmail = sms_bang_nguoi_muon_co_email() ? ', nm.email' : '';
    $sql = "SELECT pm.id, pm.ma_phieu_muon, pm.trang_thai, pm.han_tra, pm.phong_truc_id,
                   (pm.han_tra < NOW()) AS la_qua_han,
                   nm.ma_so_truong, nm.ho_ten, nm.so_dien_thoai{$cotEmail},
                   pt.ten_phong_truc
            FROM phieu_muon pm
            JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id
            JOIN phong_truc pt ON pm.phong_truc_id = pt.id
            WHERE pm.trang_thai = ? AND pm.han_tra < NOW()";
    $params = [PHIEU_MUON_DANG_MUON];
    $types = 's';
    if ($phongTrucId !== null && $phongTrucId > 0) {
        $sql .= " AND pm.phong_truc_id = ?";
        $params[] = $phongTrucId;
        $types .= 'i';
    }
    $sql .= " ORDER BY pm.han_tra ASC, pm.id ASC";

    $stmt = db()->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $cacPhieu = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Đọc nhật ký một lần rồi gom theo phiếu
    $nhatKyTheoPhieu = [];
    foreach (sms_doc_nhat_ky(null) as $banGhi) {
        $nhatKyTheoPhieu[(int)$banGhi['phieu_muon_id']][] = $banGhi;
    }

    $ketQua = [];
    $bayGio = time();
    foreach ($cacPhieu as $phieu) {
        $danhGiaChung = sms_danh_gia_dieu_kien_chung($phieu, $nhatKyTheoPhieu[(int)$phieu['id']] ?? [], $chSms, $bayGio);
        if (!$danhGiaChung['hop_le']) {
            continue;
        }
        $sdt = $chSms['bat'] ? sms_chuan_hoa_so_dien_thoai((string)($phieu['so_dien_thoai'] ?? '')) : null;
        $email = $chEmail['bat'] ? sms_email_nguoi_nhan($phieu, $chEmail) : null;
        if ($sdt === null && $email === null) {
            continue;
        }
        $phieu['so_dien_thoai_chuan'] = $sdt;
        $phieu['email_nhan'] = $email;
        $ketQua[] = $phieu;
    }

    return $ketQua;
}

/**
 * Khóa tư vấn (advisory lock) của MySQL theo phiếu để 2 yêu cầu đồng thời không nhắc trùng.
 * GET_LOCK / RELEASE_LOCK chỉ là câu lệnh SELECT, không ghi dữ liệu vào bảng nào.
 */
function sms_khoa_phieu(int $phieuId): bool
{
    $tenKhoa = 'qlts_sms_phieu_' . $phieuId;
    $stmt = db()->prepare("SELECT GET_LOCK(?, 5)");
    $stmt->bind_param('s', $tenKhoa);
    $stmt->execute();
    $kq = $stmt->get_result()->fetch_row();
    $stmt->close();
    return (int)($kq[0] ?? 0) === 1;
}

function sms_mo_khoa_phieu(int $phieuId): void
{
    $tenKhoa = 'qlts_sms_phieu_' . $phieuId;
    $stmt = db()->prepare("SELECT RELEASE_LOCK(?)");
    $stmt->bind_param('s', $tenKhoa);
    $stmt->execute();
    $stmt->get_result();
    $stmt->close();
}

// =====================================================================
// 6. NHẮC TRẢ
// =====================================================================

/**
 * Định dạng chuỗi tóm tắt kết quả theo từng kênh (vd: "SMS: ok, Email: ok").
 *
 * @param array<string, array{trang_thai: string, ma_loi: string}> $chiTietKenh
 */
function sms_tom_tat_ket_qua_kenh(array $chiTietKenh): string
{
    $cacPhan = [];
    foreach ($chiTietKenh as $kenh => $tt) {
        $nhanKenh = $kenh === KENH_EMAIL ? 'Email' : 'SMS';
        $trangThai = (string)($tt['trang_thai'] ?? SMS_BO_QUA);
        $maLoi = (string)($tt['ma_loi'] ?? '');
        if ($trangThai === SMS_DA_GUI) {
            $cacPhan[] = "{$nhanKenh}: ok";
        } elseif ($trangThai === SMS_LOI) {
            $cacPhan[] = "{$nhanKenh}: lỗi (" . rtrim(sms_mo_ta_ma_loi($maLoi), '.') . ')';
        } else {
            $lyDo = match ($maLoi) {
                'khong_co_so_dien_thoai' => 'thiếu SĐT hợp lệ',
                'khong_co_email'         => 'thiếu email hợp lệ',
                default                  => rtrim(sms_mo_ta_ma_loi($maLoi), '.'),
            };
            $cacPhan[] = "{$nhanKenh}: bỏ qua ({$lyDo})";
        }
    }
    return implode(', ', $cacPhan);
}

/**
 * Xử lý nhắc cho MỘT phiếu đã đọc từ CSDL: đánh giá điều kiện chung, gửi từng kênh đang bật (SMS / Email),
 * ghi 1 dòng nhật ký cho mỗi kênh. Lỗi của kênh này không làm hỏng kênh kia.
 * Một lượt nhắc tính là thành công (DA_GUI) nếu ít nhất một kênh gửi thành công.
 *
 * @param array<string, mixed> $phieu Dòng phiếu từ sms_tai_phieu()
 * @param int|null $nhanVienId Nhân viên bấm nhắc (null = tác vụ tự động)
 * @param int|null $phongTrucGioiHan Chỉ cho phép phiếu thuộc phòng trực này (null = không giới hạn)
 * @return array{trang_thai: string, ma_loi: string, thong_bao: string, chi_tiet_kenh: array<string, array{trang_thai: string, ma_loi: string}>}
 */
function sms_xu_ly_phieu(array $phieu, ?int $nhanVienId, ?int $phongTrucGioiHan = null): array
{
    $chSms = sms_cau_hinh();
    $chEmail = email_cau_hinh();
    $ketThuc = static fn(string $trangThai, string $maLoi, array $chiTietKenh = [], ?string $thongBaoRieng = null): array => [
        'trang_thai'    => $trangThai,
        'ma_loi'        => $maLoi,
        'thong_bao'     => $thongBaoRieng ?? sms_mo_ta_ma_loi($maLoi),
        'chi_tiet_kenh' => $chiTietKenh,
    ];

    if (!$chSms['bat'] && !$chEmail['bat']) {
        return $ketThuc(SMS_BO_QUA, 'sms_dang_tat');
    }
    if (!sms_kiem_tra_ghi_duoc_nhat_ky()) {
        error_log('[NHAC] Không ghi được tệp nhật ký: ' . sms_duong_dan_nhat_ky());
        return $ketThuc(SMS_LOI, 'khong_ghi_duoc_nhat_ky');
    }

    $phieuId = (int)($phieu['id'] ?? 0);
    $kenhMacDinh = $chSms['bat'] ? KENH_SMS : KENH_EMAIL;
    $nccMacDinh = $chSms['bat'] ? $chSms['nha_cung_cap'] : 'phpmailer';
    $banGhiChung = [
        'phieu_muon_id'     => $phieuId,
        'nhan_vien_gui_id'  => $nhanVienId,
        'so_dien_thoai_che' => null,
        'do_dai_noi_dung'   => 0,
        'nha_cung_cap'      => $nccMacDinh,
        'kenh'              => $kenhMacDinh,
    ];

    try {
        if ($phongTrucGioiHan !== null && (int)($phieu['phong_truc_id'] ?? 0) !== $phongTrucGioiHan) {
            sms_ghi_nhat_ky($banGhiChung + ['trang_thai' => SMS_BO_QUA, 'ma_loi' => 'khac_phong_truc']);
            return $ketThuc(SMS_BO_QUA, 'khac_phong_truc');
        }

        $danhGiaChung = sms_danh_gia_dieu_kien_chung($phieu, sms_doc_nhat_ky($phieuId), $chSms);
        if (!$danhGiaChung['hop_le']) {
            sms_ghi_nhat_ky($banGhiChung + ['trang_thai' => SMS_BO_QUA, 'ma_loi' => $danhGiaChung['ma_loi']]);
            return $ketThuc(SMS_BO_QUA, $danhGiaChung['ma_loi']);
        }

        $chiTietKenh = [];

        // 1. Kênh SMS (nếu đang bật)
        if ($chSms['bat']) {
            $sdt = sms_chuan_hoa_so_dien_thoai((string)($phieu['so_dien_thoai'] ?? ''));
            $banGhiSms = [
                'phieu_muon_id'     => $phieuId,
                'nhan_vien_gui_id'  => $nhanVienId,
                'so_dien_thoai_che' => sms_che_so_dien_thoai($sdt),
                'do_dai_noi_dung'   => 0,
                'nha_cung_cap'      => $chSms['nha_cung_cap'],
                'kenh'              => KENH_SMS,
            ];
            if ($sdt === null) {
                sms_ghi_nhat_ky($banGhiSms + ['trang_thai' => SMS_BO_QUA, 'ma_loi' => 'khong_co_so_dien_thoai']);
                $chiTietKenh[KENH_SMS] = ['trang_thai' => SMS_BO_QUA, 'ma_loi' => 'khong_co_so_dien_thoai'];
            } else {
                try {
                    $noiDung = sms_tao_noi_dung_qua_han($phieu);
                    $banGhiSms['do_dai_noi_dung'] = strlen($noiDung);
                    $kqSms = sms_gui_qua_nha_cung_cap($sdt, $noiDung, $chSms);
                    if (!empty($kqSms['nha_cung_cap_thuc_te'])) {
                        $banGhiSms['nha_cung_cap'] = (string)$kqSms['nha_cung_cap_thuc_te'];
                    }
                    $ttSms = $kqSms['thanh_cong'] ? SMS_DA_GUI : SMS_LOI;
                    if (!sms_ghi_nhat_ky($banGhiSms + ['trang_thai' => $ttSms, 'ma_loi' => $kqSms['ma_loi']])) {
                        error_log('[SMS] Đã xử lý phiếu #' . $phieuId . ' (' . $ttSms . ') nhưng không ghi được nhật ký.');
                    }
                    $chiTietKenh[KENH_SMS] = ['trang_thai' => $ttSms, 'ma_loi' => $kqSms['ma_loi']];
                } catch (Throwable $e) {
                    error_log('[SMS] Lỗi gửi phiếu #' . $phieuId . ': ' . $e->getMessage());
                    sms_ghi_nhat_ky($banGhiSms + ['trang_thai' => SMS_LOI, 'ma_loi' => 'loi_he_thong']);
                    $chiTietKenh[KENH_SMS] = ['trang_thai' => SMS_LOI, 'ma_loi' => 'loi_he_thong'];
                }
            }
        }

        // 2. Kênh Email (nếu đang bật) - chạy độc lập, lỗi SMTP không làm hỏng kênh SMS
        if ($chEmail['bat']) {
            $email = sms_email_nguoi_nhan($phieu, $chEmail);
            $banGhiEmail = [
                'phieu_muon_id'     => $phieuId,
                'nhan_vien_gui_id'  => $nhanVienId,
                'so_dien_thoai_che' => sms_che_email($email),
                'do_dai_noi_dung'   => 0,
                'nha_cung_cap'      => 'phpmailer',
                'kenh'              => KENH_EMAIL,
            ];
            if ($email === null) {
                sms_ghi_nhat_ky($banGhiEmail + ['trang_thai' => SMS_BO_QUA, 'ma_loi' => 'khong_co_email']);
                $chiTietKenh[KENH_EMAIL] = ['trang_thai' => SMS_BO_QUA, 'ma_loi' => 'khong_co_email'];
            } else {
                try {
                    $noiDungEmail = email_tao_noi_dung_qua_han($phieu);
                    $banGhiEmail['do_dai_noi_dung'] = mb_strlen($noiDungEmail['text'], 'UTF-8');
                    $kqEmail = email_gui_phpmailer($email, $noiDungEmail['tieu_de'], $noiDungEmail['html'], $noiDungEmail['text']);
                    $ttEmail = $kqEmail['thanh_cong'] ? SMS_DA_GUI : SMS_LOI;
                    if (!sms_ghi_nhat_ky($banGhiEmail + ['trang_thai' => $ttEmail, 'ma_loi' => $kqEmail['ma_loi']])) {
                        error_log('[EMAIL] Đã xử lý phiếu #' . $phieuId . ' (' . $ttEmail . ') nhưng không ghi được nhật ký.');
                    }
                    $chiTietKenh[KENH_EMAIL] = ['trang_thai' => $ttEmail, 'ma_loi' => $kqEmail['ma_loi']];
                } catch (Throwable $e) {
                    error_log('[EMAIL] Lỗi gửi phiếu #' . $phieuId . ': ' . $e->getMessage());
                    sms_ghi_nhat_ky($banGhiEmail + ['trang_thai' => SMS_LOI, 'ma_loi' => 'loi_smtp']);
                    $chiTietKenh[KENH_EMAIL] = ['trang_thai' => SMS_LOI, 'ma_loi' => 'loi_smtp'];
                }
            }
        }

        // Tổng hợp kết quả lượt nhắc: thành công nếu ít nhất 1 kênh DA_GUI
        $coThanhCong = false;
        $maLoiDauTien = '';
        $maBoQuaDauTien = '';
        foreach ($chiTietKenh as $tt) {
            if ($tt['trang_thai'] === SMS_DA_GUI) {
                $coThanhCong = true;
            } elseif ($tt['trang_thai'] === SMS_LOI && $maLoiDauTien === '') {
                $maLoiDauTien = $tt['ma_loi'];
            } elseif ($tt['trang_thai'] === SMS_BO_QUA && $maBoQuaDauTien === '') {
                $maBoQuaDauTien = $tt['ma_loi'];
            }
        }

        $tomTat = sms_tom_tat_ket_qua_kenh($chiTietKenh);
        if ($coThanhCong) {
            return $ketThuc(SMS_DA_GUI, '', $chiTietKenh, $tomTat);
        }
        if ($maLoiDauTien !== '') {
            return $ketThuc(SMS_LOI, $maLoiDauTien, $chiTietKenh, $tomTat);
        }
        $maBoQua = count($chiTietKenh) > 1 ? 'khong_co_thong_tin_lien_he' : $maBoQuaDauTien;
        return $ketThuc(SMS_BO_QUA, $maBoQua, $chiTietKenh, $tomTat);
    } catch (Throwable $e) {
        error_log('[NHAC] Lỗi nhắc phiếu #' . $phieuId . ': ' . $e->getMessage());
        sms_ghi_nhat_ky($banGhiChung + ['trang_thai' => SMS_LOI, 'ma_loi' => 'loi_he_thong']);
        return $ketThuc(SMS_LOI, 'loi_he_thong');
    }
}

/**
 * Nhắc trả (SMS và/hoặc Email đang bật) cho một phiếu theo ID.
 * Điều kiện quá hạn được kiểm tra lại từ CSDL, không tin dữ liệu từ client.
 *
 * @param int $phieuId ID phiếu mượn
 * @param int|null $nhanVienId Nhân viên gửi (null = tự động)
 * @param int|null $phongTrucGioiHan Phòng trực của nhân viên gửi (null = không giới hạn)
 * @return array{trang_thai: string, ma_loi: string, thong_bao: string, chi_tiet_kenh: array<string, array{trang_thai: string, ma_loi: string}>}
 */
function sms_nhac_mot_phieu(int $phieuId, ?int $nhanVienId, ?int $phongTrucGioiHan = null): array
{
    if (!nhac_qua_han_dang_bat()) {
        return ['trang_thai' => SMS_BO_QUA, 'ma_loi' => 'sms_dang_tat', 'thong_bao' => sms_mo_ta_ma_loi('sms_dang_tat'), 'chi_tiet_kenh' => []];
    }

    $kenhMacDinh = sms_dang_bat() ? KENH_SMS : KENH_EMAIL;
    $nccMacDinh = sms_dang_bat() ? sms_cau_hinh()['nha_cung_cap'] : 'phpmailer';

    $daKhoa = false;
    try {
        $daKhoa = sms_khoa_phieu($phieuId);
        if (!$daKhoa) {
            sms_ghi_nhat_ky([
                'phieu_muon_id'    => $phieuId,
                'nhan_vien_gui_id' => $nhanVienId,
                'nha_cung_cap'     => $nccMacDinh,
                'kenh'             => $kenhMacDinh,
                'trang_thai'       => SMS_BO_QUA,
                'ma_loi'           => 'dang_xu_ly',
            ]);
            return ['trang_thai' => SMS_BO_QUA, 'ma_loi' => 'dang_xu_ly', 'thong_bao' => sms_mo_ta_ma_loi('dang_xu_ly'), 'chi_tiet_kenh' => []];
        }

        $phieu = sms_tai_phieu($phieuId);
        if ($phieu === null) {
            sms_ghi_nhat_ky([
                'phieu_muon_id'    => $phieuId,
                'nhan_vien_gui_id' => $nhanVienId,
                'nha_cung_cap'     => $nccMacDinh,
                'kenh'             => $kenhMacDinh,
                'trang_thai'       => SMS_BO_QUA,
                'ma_loi'           => 'khong_tim_thay_phieu',
            ]);
            return ['trang_thai' => SMS_BO_QUA, 'ma_loi' => 'khong_tim_thay_phieu', 'thong_bao' => sms_mo_ta_ma_loi('khong_tim_thay_phieu'), 'chi_tiet_kenh' => []];
        }

        return sms_xu_ly_phieu($phieu, $nhanVienId, $phongTrucGioiHan);
    } catch (Throwable $e) {
        error_log('[NHAC] Lỗi nhắc phiếu #' . $phieuId . ': ' . $e->getMessage());
        return ['trang_thai' => SMS_LOI, 'ma_loi' => 'loi_he_thong', 'thong_bao' => sms_mo_ta_ma_loi('loi_he_thong'), 'chi_tiet_kenh' => []];
    } finally {
        if ($daKhoa) {
            try {
                sms_mo_khoa_phieu($phieuId);
            } catch (Throwable $e) {
                error_log('[NHAC] Không nhả được khóa phiếu #' . $phieuId . ': ' . $e->getMessage());
            }
        }
    }
}

/**
 * Nhắc trả cho toàn bộ phiếu quá hạn đủ điều kiện (tối đa 20 phiếu / lô, nghỉ 1 giây giữa các phiếu khi gửi thật).
 *
 * @param int|null $phongTrucId Phòng trực (null = toàn trường, dùng cho tác vụ định kỳ CLI)
 * @param int|null $nhanVienId Nhân viên gửi (null = tự động)
 * @return array{da_gui: int, loi: int, bo_qua: int, ma_loi: string, theo_kenh: array<string, array{da_gui: int, loi: int, bo_qua: int}>}
 */
function sms_nhac_tat_ca(?int $phongTrucId, ?int $nhanVienId): array
{
    $ketQua = [
        'da_gui'    => 0,
        'loi'       => 0,
        'bo_qua'    => 0,
        'ma_loi'    => '',
        'theo_kenh' => [
            KENH_SMS   => ['da_gui' => 0, 'loi' => 0, 'bo_qua' => 0],
            KENH_EMAIL => ['da_gui' => 0, 'loi' => 0, 'bo_qua' => 0],
        ],
    ];

    try {
        $chSms = sms_cau_hinh();
        $chEmail = email_cau_hinh();
        if (!$chSms['bat'] && !$chEmail['bat']) {
            $ketQua['ma_loi'] = 'sms_dang_tat';
            return $ketQua;
        }
        if (!sms_kiem_tra_ghi_duoc_nhat_ky()) {
            $ketQua['ma_loi'] = 'khong_ghi_duoc_nhat_ky';
            return $ketQua;
        }
        if (!sms_trong_khung_gio($chSms)) {
            $ketQua['ma_loi'] = 'ngoai_khung_gio';
            return $ketQua;
        }

        $dsPhieu = array_slice(sms_danh_sach_phieu_can_nhac($phongTrucId), 0, SMS_TOI_DA_MOI_LUOT);
        if (count($dsPhieu) > 1) {
            @set_time_limit(30 + count($dsPhieu) * 20);
        }

        $coGuiThat = ($chSms['bat'] && $chSms['nha_cung_cap'] !== 'mo_phong')
            || ($chEmail['bat'] && !is_callable($GLOBALS['__sms_thu_nghiem']['ham_gui_email'] ?? null));

        foreach ($dsPhieu as $i => $phieu) {
            if ($i > 0 && $coGuiThat) {
                sleep(1);
            }
            $kq = sms_nhac_mot_phieu((int)$phieu['id'], $nhanVienId, $phongTrucId);
            match ($kq['trang_thai']) {
                SMS_DA_GUI => $ketQua['da_gui']++,
                SMS_LOI    => $ketQua['loi']++,
                default    => $ketQua['bo_qua']++,
            };
            foreach ($kq['chi_tiet_kenh'] ?? [] as $kenh => $ttKenh) {
                if (!isset($ketQua['theo_kenh'][$kenh])) {
                    continue;
                }
                match ($ttKenh['trang_thai']) {
                    SMS_DA_GUI => $ketQua['theo_kenh'][$kenh]['da_gui']++,
                    SMS_LOI    => $ketQua['theo_kenh'][$kenh]['loi']++,
                    default    => $ketQua['theo_kenh'][$kenh]['bo_qua']++,
                };
            }
        }
    } catch (Throwable $e) {
        error_log('[NHAC] Lỗi nhắc hàng loạt: ' . $e->getMessage());
        $ketQua['ma_loi'] = 'loi_he_thong';
    }

    return $ketQua;
}

/**
 * Tạo nội dung email xác nhận mượn thiết bị (kèm mã phiếu mượn và danh sách thiết bị).
 *
 * @param array<string, mixed> $phieu
 * @param bool $laGopPhieu
 * @return array{tieu_de: string, html: string, text: string}
 */
function email_tao_noi_dung_xac_nhan_muon(array $phieu, bool $laGopPhieu = false, bool $coAnhQr = false): array
{
    $hoTen = trim((string)($phieu['ho_ten'] ?? $phieu['ten_nguoi_muon'] ?? 'Anh/Chị'));
    $maPhieu = trim((string)($phieu['ma_phieu_muon'] ?? $phieu['ma_phieu'] ?? ''));
    $tsMuon = strtotime((string)($phieu['thoi_gian_muon'] ?? ''));
    $thoiGianMuonStr = $tsMuon !== false ? date('d/m/Y H:i', $tsMuon) : date('d/m/Y H:i');
    $tsHanTra = strtotime((string)($phieu['han_tra'] ?? ''));
    $hanTraStr = $tsHanTra !== false ? date('d/m/Y H:i', $tsHanTra) : 'Không xác định';

    $maPhongHoc = trim((string)($phieu['ma_phong'] ?? ''));
    $tenPhongHoc = trim((string)($phieu['ten_phong'] ?? ''));
    $phongHocStr = $maPhongHoc !== ''
        ? ($tenPhongHoc !== '' && $tenPhongHoc !== $maPhongHoc ? "{$maPhongHoc} ({$tenPhongHoc})" : $maPhongHoc)
        : '';

    $phongTruc = trim((string)($phieu['ten_phong_truc'] ?? ''));
    if ($phongTruc === '') {
        $phongTruc = 'Phòng trực thiết bị';
    }

    $dsThietBi = is_array($phieu['thiet_bi_chua_tra'] ?? null) ? $phieu['thiet_bi_chua_tra'] : [];
    $dongTextTb = [];
    $dongHtmlTb = [];
    foreach ($dsThietBi as $tb) {
        $maTs = trim((string)($tb['ma_tai_san'] ?? ''));
        $tenTs = trim((string)($tb['ten_tai_san'] ?? ''));
        $nhan = $maTs !== '' ? "{$tenTs} ({$maTs})" : $tenTs;
        if ($nhan !== '') {
            $dongTextTb[] = '- ' . $nhan;
            $dongHtmlTb[] = '<li>' . htmlspecialchars($nhan, ENT_QUOTES, 'UTF-8') . '</li>';
        }
    }
    if (empty($dongTextTb)) {
        $dongTextTb[] = '- Thiết bị thuộc phiếu ' . $maPhieu;
        $dongHtmlTb[] = '<li>Thiết bị thuộc phiếu ' . htmlspecialchars($maPhieu, ENT_QUOTES, 'UTF-8') . '</li>';
    }

    $tieuDe = $laGopPhieu
        ? "Cập nhật phiếu mượn thiết bị - Mã phiếu {$maPhieu}"
        : "Xác nhận mượn thiết bị - Mã phiếu {$maPhieu}";

    $moDauText = $laGopPhieu
        ? "Phiếu mượn thiết bị {$maPhieu} của bạn vừa được bổ sung thêm thiết bị."
        : "Bạn đã mượn thiết bị thành công trên Hệ thống quản lý tài sản.";

    $text = "Chào {$hoTen},\n\n"
        . "{$moDauText}\n"
        . "- Mã phiếu mượn: {$maPhieu}\n"
        . "- Thời gian mượn: {$thoiGianMuonStr}\n"
        . "- Hạn trả: {$hanTraStr}\n"
        . ($phongHocStr !== '' ? "- Phòng sử dụng: {$phongHocStr}\n" : '')
        . "- Phòng trực: {$phongTruc}\n\n"
        . "Danh sách thiết bị đang mượn:\n"
        . implode("\n", $dongTextTb) . "\n\n"
        . "Vui lòng lưu lại mã phiếu {$maPhieu} để đối chiếu khi cần và mang thiết bị trả đúng hạn tại {$phongTruc}.\n\n"
        . "Trân trọng,\nHệ thống quản lý tài sản.";

    $hoTenEsc = htmlspecialchars($hoTen, ENT_QUOTES, 'UTF-8');
    $maPhieuEsc = htmlspecialchars($maPhieu, ENT_QUOTES, 'UTF-8');
    $thoiGianMuonEsc = htmlspecialchars($thoiGianMuonStr, ENT_QUOTES, 'UTF-8');
    $hanTraEsc = htmlspecialchars($hanTraStr, ENT_QUOTES, 'UTF-8');
    $phongHocEsc = htmlspecialchars($phongHocStr, ENT_QUOTES, 'UTF-8');
    $phongTrucEsc = htmlspecialchars($phongTruc, ENT_QUOTES, 'UTF-8');
    $moDauHtml = htmlspecialchars($moDauText, ENT_QUOTES, 'UTF-8');

    $khoiQrHtml = $coAnhQr
        ? '<div style="margin-top: 12px; text-align: center;">'
        . '<div style="display: inline-block; background: #FFFFFF; padding: 10px; border-radius: 8px; border: 1px solid #DCE6F5;">'
        . "<img src=\"cid:qr_phieu_muon\" alt=\"Mã QR phiếu mượn {$maPhieuEsc}\" width=\"168\" height=\"168\" style=\"display: block; width: 168px; height: 168px;\">"
        . '</div>'
        . '<div style="font-size: 12px; color: #5B6676; margin-top: 6px;">Đưa mã QR này cho cán bộ phòng trực khi được yêu cầu</div>'
        . '</div>'
        : '';

    $html = '<div style="font-family: Arial, sans-serif; font-size: 14px; color: #222; line-height: 1.6;">'
        . "<p>Chào <strong>{$hoTenEsc}</strong>,</p>"
        . "<p>{$moDauHtml}</p>"
        . '<div style="background: #EEF4FD; border: 1px solid #CFE2FE; border-radius: 8px; padding: 14px 16px; margin: 12px 0; text-align: center;">'
        . '<div style="font-size: 12px; color: #5B6676; text-transform: uppercase;">Mã phiếu mượn của bạn</div>'
        . "<div style=\"font-size: 20px; font-weight: bold; color: #1768D8; letter-spacing: 0.5px; margin-top: 2px;\">{$maPhieuEsc}</div>"
        . $khoiQrHtml
        . '</div>'
        . '<ul>'
        . "<li><strong>Thời gian mượn:</strong> {$thoiGianMuonEsc}</li>"
        . "<li><strong>Hạn trả:</strong> {$hanTraEsc}</li>"
        . ($phongHocEsc !== '' ? "<li><strong>Phòng sử dụng:</strong> {$phongHocEsc}</li>" : '')
        . "<li><strong>Phòng trực:</strong> {$phongTrucEsc}</li>"
        . '</ul>'
        . '<p><strong>Danh sách thiết bị đang mượn:</strong></p>'
        . '<ul>' . implode('', $dongHtmlTb) . '</ul>'
        . "<p>Vui lòng lưu lại mã phiếu <strong>{$maPhieuEsc}</strong> để đối chiếu (khi được yêu cầu) và trả đủ thiết bị đúng hạn tại <strong>{$phongTrucEsc}</strong>.</p>"
        . '<p>Trân trọng,<br>Hệ thống quản lý tài sản.</p>'
        . '</div>';

    return [
        'tieu_de' => $tieuDe,
        'html'    => $html,
        'text'    => $text,
    ];
}

/**
 * Gửi email xác nhận mượn thiết bị (kèm mã phiếu) cho người mượn ngay sau khi lập/gộp phiếu.
 * Không làm gián đoạn nghiệp vụ mượn nếu SMTP lỗi hoặc người mượn chưa có email.
 *
 * @param int $phieuId
 * @param bool $laGopPhieu
 * @return array{thanh_cong: bool, bo_qua: bool, email: ?string, thong_bao: string}
 */
function email_gui_xac_nhan_muon(int $phieuId, bool $laGopPhieu = false, ?string $qrPngBinary = null): array
{
    if ($phieuId <= 0 || !email_dang_bat()) {
        return ['thanh_cong' => false, 'bo_qua' => true, 'email' => null, 'thong_bao' => ''];
    }

    try {
        $cotEmail = sms_bang_nguoi_muon_co_email() ? ', nm.email' : '';
        $sql = "SELECT pm.id, pm.ma_phieu_muon, pm.thoi_gian_muon, pm.han_tra, pm.phong_truc_id,
                       nm.ma_so_truong, nm.ho_ten, nm.so_dien_thoai{$cotEmail},
                       pt.ten_phong_truc,
                       ph.ma_phong, ph.ten_phong
                FROM phieu_muon pm
                JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id
                JOIN phong_truc pt ON pm.phong_truc_id = pt.id
                LEFT JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id
                WHERE pm.id = ?
                LIMIT 1";
        $stmt = db()->prepare($sql);
        $stmt->bind_param('i', $phieuId);
        $stmt->execute();
        $phieu = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$phieu) {
            return ['thanh_cong' => false, 'bo_qua' => true, 'email' => null, 'thong_bao' => ''];
        }

        $emailDen = sms_email_nguoi_nhan($phieu);
        if ($emailDen === null || $emailDen === '') {
            return ['thanh_cong' => false, 'bo_qua' => true, 'email' => null, 'thong_bao' => 'Người mượn chưa có email hợp lệ'];
        }

        $phieu['thiet_bi_chua_tra'] = sms_tai_thiet_bi_chua_tra($phieuId);
        $coAnhQr = ($qrPngBinary !== null && strlen($qrPngBinary) > 32 && str_starts_with($qrPngBinary, "\x89PNG\r\n\x1a\n"));
        $noiDung = email_tao_noi_dung_xac_nhan_muon($phieu, $laGopPhieu, $coAnhQr);
        $anhNhung = [];
        if ($coAnhQr) {
            $maSafe = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($phieu['ma_phieu_muon'] ?? 'phieu'));
            $anhNhung[] = [
                'noi_dung' => $qrPngBinary,
                'cid'      => 'qr_phieu_muon',
                'ten'      => 'qr-' . ($maSafe ?: 'phieu') . '.png',
                'mime'     => 'image/png',
            ];
        }
        $kq = email_gui_phpmailer($emailDen, $noiDung['tieu_de'], $noiDung['html'], $noiDung['text'], $anhNhung);

        if (!empty($kq['thanh_cong'])) {
            return [
                'thanh_cong' => true,
                'bo_qua'     => false,
                'email'      => $emailDen,
                'thong_bao'  => 'Đã gửi email xác nhận kèm mã phiếu tới ' . $emailDen,
            ];
        }

        error_log('[EMAIL XAC NHAN MUON] Lỗi gửi tới ' . $emailDen . ': ' . (string)($kq['ma_loi'] ?? 'khong_ro'));
        return [
            'thanh_cong' => false,
            'bo_qua'     => false,
            'email'      => $emailDen,
            'thong_bao'  => 'Không gửi được email xác nhận (' . sms_mo_ta_ma_loi((string)($kq['ma_loi'] ?? 'loi_gui_email')) . ')',
        ];
    } catch (Throwable $e) {
        error_log('[EMAIL XAC NHAN MUON] Ngoại lệ: ' . $e->getMessage());
        return ['thanh_cong' => false, 'bo_qua' => false, 'email' => null, 'thong_bao' => 'Không gửi được email xác nhận'];
    }
}
