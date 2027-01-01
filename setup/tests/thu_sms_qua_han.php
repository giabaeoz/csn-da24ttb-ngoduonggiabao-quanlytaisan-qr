<?php
/**
 * Bộ kiểm thử tự động Nhắc trả thiết bị QUÁ HẠN qua SMS.
 * Chạy: C:\xampp\php\php.exe setup/tests/thu_sms_qua_han.php
 *
 * An toàn:
 *  - Luôn ép nhà cung cấp 'mo_phong' (không gửi tin thật) và dùng tệp nhật ký TẠM, không đụng tệp nhật ký thật.
 *  - Chỉ dùng số điện thoại giả; phần đọc CSDL chỉ SELECT, không thêm / sửa / xóa dữ liệu.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/app/core/khoi-dong.php';
require_once __DIR__ . '/chot_an_toan.php';
require_once dirname(__DIR__, 2) . '/src/app/services/sms-service.php';
require_once dirname(__DIR__, 2) . '/src/app/services/nguoi-muon-service.php';
require_once __DIR__ . '/ho_tro.php';

echo "============================================================\n";
echo "  BÀI THỬ: NHẮC TRẢ THIẾT BỊ QUÁ HẠN QUA SMS\n";
echo "============================================================\n\n";

$thuMucTam = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qlts_sms_test_' . bin2hex(random_bytes(4));
@mkdir($thuMucTam, 0775, true);
$tepNhatKyTam = $thuMucTam . DIRECTORY_SEPARATOR . 'sms-nhat-ky.jsonl';
$tepNhatKyThat = dirname(__DIR__, 2) . '/src/app/storage/sms-nhat-ky.jsonl';
$kichThuocNhatKyThatTruoc = is_file($tepNhatKyThat) ? filesize($tepNhatKyThat) : -1;

$cauHinhThu = [
    'nha_cung_cap'    => 'mo_phong',
    'bat'             => true,
    'khoang_cach_gio' => 24,
    'toi_da_so_lan'   => 3,
    'gio_gui_tu'      => 0,
    'gio_gui_den'     => 24,
];
$cauHinhEmailTat = ['bat' => false];
sms_thiet_lap_thu_nghiem($cauHinhThu, $tepNhatKyTam, $cauHinhEmailTat);

$sdtGia = '0912345678';
$taoPhieu = static function (int $id, array $ghiDe = []) use ($sdtGia): array {
    return array_replace([
        'id'             => $id,
        'ma_phieu_muon'  => 'PM-20261109-1A2B3C4D',
        'trang_thai'     => PHIEU_MUON_DANG_MUON,
        'han_tra'        => date('Y-m-d H:i:s', strtotime('-2 hours')),
        'la_qua_han'     => 1,
        'phong_truc_id'  => 1,
        'ho_ten'         => 'Nguyễn Thị Ánh Tuyết',
        'so_dien_thoai'  => $sdtGia,
        'ten_phong_truc' => 'Phòng trực D6',
    ], $ghiDe);
};

try {
    // ------------------------------------------------------------
    // 1. Chuẩn hóa và che số điện thoại
    // ------------------------------------------------------------
    echo "[1] Chuẩn hóa số điện thoại\n";
    kiem_thu('0912345678 -> +84912345678', sms_chuan_hoa_so_dien_thoai('0912345678') === '+84912345678');
    kiem_thu('Có khoảng trắng / dấu chấm vẫn chuẩn hóa được', sms_chuan_hoa_so_dien_thoai(' 0912.345 678 ') === '+84912345678');
    kiem_thu('+84912345678 giữ nguyên', sms_chuan_hoa_so_dien_thoai('+84912345678') === '+84912345678');
    kiem_thu('84912345678 -> +84912345678', sms_chuan_hoa_so_dien_thoai('84912345678') === '+84912345678');
    kiem_thu('Đầu số 03x hợp lệ', sms_chuan_hoa_so_dien_thoai('0369000000') === '+84369000000');
    kiem_thu('Số quá ngắn -> null', sms_chuan_hoa_so_dien_thoai('091234567') === null);
    kiem_thu('Số quá dài -> null', sms_chuan_hoa_so_dien_thoai('09123456789') === null);
    kiem_thu('Số máy bàn 02x -> null', sms_chuan_hoa_so_dien_thoai('0212345678') === null);
    kiem_thu('Chuỗi chữ -> null', sms_chuan_hoa_so_dien_thoai('abc') === null);
    kiem_thu('Chuỗi rỗng -> null', sms_chuan_hoa_so_dien_thoai('') === null);
    kiem_thu('Che số: +84912345678 -> +84912***78', sms_che_so_dien_thoai('+84912345678') === '+84912***78');
    kiem_thu('Che số null -> null', sms_che_so_dien_thoai(null) === null);

    // ------------------------------------------------------------
    // 2. Nội dung tin nhắn
    // ------------------------------------------------------------
    echo "\n[2] Nội dung tin nhắn\n";
    // 2.1. 1 thiết bị + hạn trả có năm 4 chữ số + không chứa mã phiếu
    $noiDung = sms_tao_noi_dung_qua_han($taoPhieu(1, [
        'han_tra'           => '2026-12-11 17:00:00',
        'thiet_bi_chua_tra' => [['ma_tai_san' => 'MC-01', 'ten_tai_san' => 'Máy chiếu Epson EB-X06']],
    ]));
    kiem_thu('Nội dung <= 160 ký tự GSM-7', sms_do_dai_gsm7($noiDung) <= 160, sms_do_dai_gsm7($noiDung) . ' ký tự GSM-7');
    kiem_thu('Nội dung chỉ gồm ký tự ASCII (không dấu)', preg_match('/^[\x20-\x7E]+$/', $noiDung) === 1, $noiDung);
    kiem_thu('Đã bỏ dấu họ tên', str_contains($noiDung, 'Nguyen Thi Anh Tuyet'));
    kiem_thu('Hiển thị tên thiết bị bỏ dấu thay cho mã phiếu', str_contains($noiDung, 'dang muon May chieu Epson EB-X06,') && !str_contains($noiDung, 'PM-20261109-1A2B3C4D'));
    kiem_thu('Có hạn trả đủ năm 4 chữ số d/m/Y H:i', str_contains($noiDung, 'han tra 11/12/2026 17:00'));
    kiem_thu('Có nơi trả (phòng trực không dấu)', str_contains($noiDung, 'Vui long tra tai Phong truc D6.'));
    kiem_thu('Mở đầu bằng [QLTS]', str_starts_with($noiDung, '[QLTS] Ban '));

    // 2.2. Nhiều thiết bị (+N thiet bi khac) & gộp theo số lượng nếu có
    $noiDungNhieuTb = sms_tao_noi_dung_qua_han($taoPhieu(1, [
        'han_tra'           => '2026-12-11 17:00:00',
        'thiet_bi_chua_tra' => [
            ['ma_tai_san' => 'MC-01', 'ten_tai_san' => 'Máy chiếu Epson'],
            ['ma_tai_san' => 'MIC-01', 'ten_tai_san' => 'Micro không dây'],
            ['ma_tai_san' => 'HDMI-01', 'ten_tai_san' => 'Cáp HDMI 5m'],
        ],
    ]));
    kiem_thu('Nhiều thiết bị -> thêm "+2 thiet bi khac" và <= 160 GSM-7', str_contains($noiDungNhieuTb, 'dang muon May chieu Epson +2 thiet bi khac,') && sms_do_dai_gsm7($noiDungNhieuTb) <= 160, $noiDungNhieuTb);

    $noiDungSoLuong = sms_tao_noi_dung_qua_han($taoPhieu(1, [
        'han_tra'           => '2026-12-11 17:00:00',
        'thiet_bi_chua_tra' => [
            ['ten_tai_san' => 'Micro không dây', 'so_luong' => 3],
            ['ten_tai_san' => 'Cáp HDMI', 'so_luong' => 2],
        ],
    ]));
    kiem_thu('Nhiều thiết bị có so_luong -> gộp đúng "+4 thiet bi khac"', str_contains($noiDungSoLuong, 'dang muon Micro khong day +4 thiet bi khac,'));

    // 2.3. Tên thiết bị dài (> 30 ký tự) và có dấu -> bỏ dấu, cắt gọn tối đa 30 ký tự
    $noiDungTbDai = sms_tao_noi_dung_qua_han($taoPhieu(1, [
        'han_tra'           => '2026-12-11 17:00:00',
        'thiet_bi_chua_tra' => [
            ['ten_tai_san' => 'Máy chiếu siêu gần độ phân giải cao Sony VPL-SX631 - Phòng hội thảo'],
        ],
    ]));
    $khopTb = [];
    preg_match('/dang muon (.+?), han tra /', $noiDungTbDai, $khopTb);
    kiem_thu('Tên thiết bị dài có dấu -> bỏ dấu và cắt gọn <= 30 ký tự', isset($khopTb[1]) && strlen($khopTb[1]) <= 30 && !str_ends_with($khopTb[1], ' ') && !str_ends_with($khopTb[1], '-'), $khopTb[1] ?? '');

    // 2.4. Tên người mượn, thiết bị và phòng trực rất dài -> rút gọn nhưng KHÔNG cắt hạn trả, luôn <= 160 GSM-7
    $noiDungDai = sms_tao_noi_dung_qua_han($taoPhieu(1, [
        'han_tra'           => '2026-12-11 17:00:00',
        'ho_ten'            => str_repeat('Trương Hoàng Phượng Vỹ ', 8),
        'ten_phong_truc'    => str_repeat('Phòng trực khu nhà học đa năng số ', 5),
        'thiet_bi_chua_tra' => [
            ['ten_tai_san' => 'Máy chiếu độ phân giải cao Epson EB-2250U'],
            ['ten_tai_san' => 'Micro không dây Shure'],
            ['ten_tai_san' => 'Loa kéo di động'],
        ],
    ]));
    kiem_thu('Tên / thiết bị / phòng rất dài vẫn <= 160 ký tự GSM-7', sms_do_dai_gsm7($noiDungDai) <= 160, sms_do_dai_gsm7($noiDungDai) . ' ký tự GSM-7');
    kiem_thu('Nội dung dài vẫn giữ nguyên hạn trả đủ năm 4 chữ số', str_contains($noiDungDai, 'han tra 11/12/2026 17:00'));
    kiem_thu('Nội dung dài vẫn không dấu', preg_match('/^[\x20-\x7E]+$/', $noiDungDai) === 1);

    // 2.5. Không có thiết bị -> fallback "thiet bi"
    $noiDungKhongTb = sms_tao_noi_dung_qua_han($taoPhieu(1, [
        'han_tra'           => '2026-12-11 17:00:00',
        'thiet_bi_chua_tra' => [],
    ]));
    kiem_thu('Không có thiết bị -> dùng "thiet bi"', str_contains($noiDungKhongTb, 'dang muon thiet bi, han tra 11/12/2026 17:00'));

    // 2.6. Hạn trả rỗng -> "--/--/---- --:--"
    $noiDungHanRong = sms_tao_noi_dung_qua_han($taoPhieu(1, [
        'han_tra'           => '',
        'thiet_bi_chua_tra' => [['ten_tai_san' => 'Loa kéo']],
    ]));
    kiem_thu('han_tra rỗng -> dùng "--/--/---- --:--"', str_contains($noiDungHanRong, 'han tra --/--/---- --:--'));

    // 2.7. Ký tự đặc biệt trong tên người mượn & thiết bị bị loại bỏ
    $noiDungDacBiet = sms_tao_noi_dung_qua_han($taoPhieu(1, [
        'han_tra'           => '2026-12-11 17:00:00',
        'ho_ten'            => 'An <script>{x}',
        'thiet_bi_chua_tra' => [['ten_tai_san' => 'Máy chiếu @#$%<img/>^~|']],
    ]));
    kiem_thu('Ký tự đặc biệt trong tên người mượn & thiết bị bị loại bỏ', !str_contains($noiDungDacBiet, '<') && !str_contains($noiDungDacBiet, '@') && !str_contains($noiDungDacBiet, '{') && preg_match('/^[\x20-\x7E]+$/', $noiDungDacBiet) === 1 && sms_do_dai_gsm7($noiDungDacBiet) <= 160);

    // ------------------------------------------------------------
    // 3. Điều kiện nhắc (hàm thuần)
    // ------------------------------------------------------------
    echo "\n[3] Điều kiện nhắc\n";
    $ch = sms_cau_hinh();
    $bayGio = time();
    $banGhiGui = static fn(int $phieuId, int $truocGio, string $trangThai = SMS_DA_GUI): array => [
        'phieu_muon_id' => $phieuId,
        'trang_thai'    => $trangThai,
        'gui_luc'       => date('Y-m-d H:i:s', $bayGio - $truocGio * 3600),
    ];

    $dg = sms_danh_gia_dieu_kien($taoPhieu(1), [], $ch, $bayGio);
    kiem_thu('Phiếu quá hạn, có SĐT, chưa nhắc -> hợp lệ', $dg['hop_le'] === true && $dg['so_dien_thoai'] === '+84912345678');
    kiem_thu('Phiếu đã trả -> không gửi', sms_danh_gia_dieu_kien($taoPhieu(1, ['trang_thai' => PHIEU_MUON_DA_TRA]), [], $ch, $bayGio)['ma_loi'] === 'phieu_da_tra');
    kiem_thu('Phiếu chưa quá hạn -> không gửi', sms_danh_gia_dieu_kien($taoPhieu(1, ['la_qua_han' => 0, 'han_tra' => date('Y-m-d H:i:s', strtotime('+3 hours'))]), [], $ch, $bayGio)['ma_loi'] === 'chua_qua_han');
    kiem_thu('Thiếu cờ la_qua_han thì tự so han_tra (chưa đến hạn -> không gửi)', sms_danh_gia_dieu_kien(array_diff_key($taoPhieu(1, ['han_tra' => date('Y-m-d H:i:s', strtotime('+3 hours'))]), ['la_qua_han' => 1]), [], $ch, $bayGio)['ma_loi'] === 'chua_qua_han');
    kiem_thu('Thiếu SĐT -> không gửi', sms_danh_gia_dieu_kien($taoPhieu(1, ['so_dien_thoai' => null]), [], $ch, $bayGio)['ma_loi'] === 'khong_co_so_dien_thoai');
    kiem_thu('SĐT sai định dạng -> không gửi', sms_danh_gia_dieu_kien($taoPhieu(1, ['so_dien_thoai' => '12345']), [], $ch, $bayGio)['ma_loi'] === 'khong_co_so_dien_thoai');
    kiem_thu('Đã nhắc 2 giờ trước -> chưa đủ khoảng cách 24 giờ', sms_danh_gia_dieu_kien($taoPhieu(1), [$banGhiGui(1, 2)], $ch, $bayGio)['ma_loi'] === 'chua_du_khoang_cach');
    kiem_thu('Đã nhắc 25 giờ trước -> được nhắc tiếp', sms_danh_gia_dieu_kien($taoPhieu(1), [$banGhiGui(1, 25)], $ch, $bayGio)['hop_le'] === true);
    kiem_thu('Đã nhắc đủ 3 lần -> không gửi', sms_danh_gia_dieu_kien($taoPhieu(1), [$banGhiGui(1, 100), $banGhiGui(1, 75), $banGhiGui(1, 50)], $ch, $bayGio)['ma_loi'] === 'da_du_so_lan');
    kiem_thu('Lần LOI / BO_QUA không tính vào khoảng cách và số lần', sms_danh_gia_dieu_kien($taoPhieu(1), [$banGhiGui(1, 1, SMS_LOI), $banGhiGui(1, 1, SMS_BO_QUA), $banGhiGui(1, 1, SMS_LOI), $banGhiGui(1, 1, SMS_LOI)], $ch, $bayGio)['hop_le'] === true);
    $chKhungGio = array_replace($ch, ['gio_gui_tu' => 7, 'gio_gui_den' => 21]);
    kiem_thu('23:00 ngoài khung 7h - 21h -> không gửi', sms_danh_gia_dieu_kien($taoPhieu(1), [], $chKhungGio, (int)strtotime('2026-11-09 23:00:00'))['ma_loi'] === 'ngoai_khung_gio');
    kiem_thu('06:59 ngoài khung 7h - 21h -> không gửi', sms_danh_gia_dieu_kien($taoPhieu(1), [], $chKhungGio, (int)strtotime('2026-11-09 06:59:00'))['ma_loi'] === 'ngoai_khung_gio');
    kiem_thu('10:00 trong khung 7h - 21h -> hợp lệ', sms_danh_gia_dieu_kien($taoPhieu(1), [], $chKhungGio, (int)strtotime('2026-11-09 10:00:00'))['hop_le'] === true);

    // ------------------------------------------------------------
    // 4. Gửi (mô phỏng) + ghi / đọc nhật ký trên tệp tạm
    // ------------------------------------------------------------
    echo "\n[4] Gửi mô phỏng và nhật ký (tệp tạm)\n";
    $kq = sms_xu_ly_phieu($taoPhieu(9001), 7);
    kiem_thu('Phiếu quá hạn hợp lệ -> DA_GUI (mo_phong)', $kq['trang_thai'] === SMS_DA_GUI);
    $nk = sms_doc_nhat_ky(9001);
    kiem_thu('Ghi đúng 1 dòng nhật ký cho phiếu', count($nk) === 1);
    $dong = $nk[0] ?? [];
    kiem_thu('Nhật ký đủ 9 trường theo đặc tả (có trường kenh)', array_keys($dong) === ['phieu_muon_id', 'nhan_vien_gui_id', 'so_dien_thoai_che', 'do_dai_noi_dung', 'nha_cung_cap', 'trang_thai', 'ma_loi', 'gui_luc', 'kenh'] && ($dong['kenh'] ?? '') === KENH_SMS);
    kiem_thu('Nhật ký: SĐT đã che', ($dong['so_dien_thoai_che'] ?? '') === '+84912***78');
    kiem_thu('Nhật ký: nhà cung cấp mo_phong, nhân viên 7', ($dong['nha_cung_cap'] ?? '') === 'mo_phong' && ($dong['nhan_vien_gui_id'] ?? null) === 7);
    kiem_thu('Nhật ký: độ dài nội dung 1..160', ($dong['do_dai_noi_dung'] ?? 0) > 0 && ($dong['do_dai_noi_dung'] ?? 999) <= 160);
    kiem_thu('Nhật ký: gui_luc dạng Y-m-d H:i:s', preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string)($dong['gui_luc'] ?? '')) === 1);

    $kq2 = sms_xu_ly_phieu($taoPhieu(9001), 7);
    kiem_thu('Nhắc lại ngay -> BO_QUA (không nhắc trùng trong 24 giờ)', $kq2['trang_thai'] === SMS_BO_QUA && $kq2['ma_loi'] === 'chua_du_khoang_cach');
    $nk = sms_doc_nhat_ky(9001);
    kiem_thu('Lần bỏ qua vẫn được ghi nhật ký BO_QUA', count($nk) === 2 && ($nk[1]['trang_thai'] ?? '') === SMS_BO_QUA);
    kiem_thu('Vẫn chỉ có 1 lần DA_GUI', count(array_filter($nk, static fn($b) => $b['trang_thai'] === SMS_DA_GUI)) === 1);

    $kq3 = sms_xu_ly_phieu($taoPhieu(9002, ['so_dien_thoai' => '']), null);
    $nk = sms_doc_nhat_ky(9002);
    kiem_thu('Thiếu SĐT -> BO_QUA và ghi nhật ký', $kq3['trang_thai'] === SMS_BO_QUA && count($nk) === 1 && ($nk[0]['ma_loi'] ?? '') === 'khong_co_so_dien_thoai');
    kiem_thu('Gửi tự động -> nhan_vien_gui_id = null', array_key_exists('nhan_vien_gui_id', $nk[0] ?? []) && $nk[0]['nhan_vien_gui_id'] === null);

    $kq4 = sms_xu_ly_phieu($taoPhieu(9003, ['trang_thai' => PHIEU_MUON_DA_TRA]), 7);
    kiem_thu('Phiếu đã trả -> không gửi (BO_QUA)', $kq4['trang_thai'] === SMS_BO_QUA && $kq4['ma_loi'] === 'phieu_da_tra');
    $kq5 = sms_xu_ly_phieu($taoPhieu(9004, ['la_qua_han' => 0, 'han_tra' => date('Y-m-d H:i:s', strtotime('+1 day'))]), 7);
    kiem_thu('Phiếu chưa quá hạn -> không gửi (BO_QUA)', $kq5['trang_thai'] === SMS_BO_QUA && $kq5['ma_loi'] === 'chua_qua_han');
    $kq6 = sms_xu_ly_phieu($taoPhieu(9005, ['phong_truc_id' => 2]), 7, 1);
    kiem_thu('Phiếu khác phòng trực -> không gửi (BO_QUA)', $kq6['trang_thai'] === SMS_BO_QUA && $kq6['ma_loi'] === 'khac_phong_truc');

    // Giới hạn số lần: nạp sẵn 3 lần DA_GUI cũ (> 24 giờ) cho phiếu 9006
    foreach ([100, 75, 50] as $truocGio) {
        sms_ghi_nhat_ky(['phieu_muon_id' => 9006, 'nha_cung_cap' => 'mo_phong', 'trang_thai' => SMS_DA_GUI, 'gui_luc' => date('Y-m-d H:i:s', time() - $truocGio * 3600)]);
    }
    $kq7 = sms_xu_ly_phieu($taoPhieu(9006), 7);
    kiem_thu('Đã nhắc đủ 3 lần -> BO_QUA da_du_so_lan', $kq7['trang_thai'] === SMS_BO_QUA && $kq7['ma_loi'] === 'da_du_so_lan');

    // Nhà cung cấp chưa triển khai / cấu hình sai -> LOI, không gọi mạng
    sms_thiet_lap_thu_nghiem(array_replace($cauHinhThu, ['nha_cung_cap' => 'esms']), $tepNhatKyTam, $cauHinhEmailTat);
    $kq8 = sms_xu_ly_phieu($taoPhieu(9007), 7);
    kiem_thu('eSMS chưa triển khai -> LOI chua_trien_khai', $kq8['trang_thai'] === SMS_LOI && $kq8['ma_loi'] === 'chua_trien_khai');
    sms_thiet_lap_thu_nghiem(array_replace($cauHinhThu, ['nha_cung_cap' => 'android_gateway', 'android_gateway' => ['url' => 'ftp://khong-hop-le']]), $tepNhatKyTam, $cauHinhEmailTat);
    $kq9 = sms_xu_ly_phieu($taoPhieu(9008), 7);
    kiem_thu('Android gateway URL sai -> LOI, không gửi', $kq9['trang_thai'] === SMS_LOI && $kq9['ma_loi'] === 'cau_hinh_url_khong_hop_le');
    sms_thiet_lap_thu_nghiem(array_replace($cauHinhThu, ['nha_cung_cap' => 'khong_ton_tai']), $tepNhatKyTam, $cauHinhEmailTat);
    kiem_thu('Nhà cung cấp lạ -> LOI', sms_xu_ly_phieu($taoPhieu(9009), 7)['ma_loi'] === 'nha_cung_cap_khong_hop_le');
    kiem_thu('Lần LOI được ghi nhật ký', (sms_doc_nhat_ky(9007)[0]['trang_thai'] ?? '') === SMS_LOI);
    sms_thiet_lap_thu_nghiem($cauHinhThu, $tepNhatKyTam, $cauHinhEmailTat);

    // Nội dung tệp nhật ký: không có SĐT đầy đủ, không có nội dung tin
    $noiDungTep = (string)file_get_contents($tepNhatKyTam);
    kiem_thu('Tệp nhật ký KHÔNG chứa SĐT đầy đủ', !str_contains($noiDungTep, '912345678') && !str_contains($noiDungTep, $sdtGia));
    kiem_thu('Tệp nhật ký KHÔNG chứa nội dung tin nhắn', !str_contains($noiDungTep, '[QLTS]') && !str_contains($noiDungTep, 'Vui long'));

    // Đọc nhật ký: lọc theo phiếu, bỏ qua dòng hỏng
    file_put_contents($tepNhatKyTam, "{dong hong khong phai json\n", FILE_APPEND | LOCK_EX);
    $tatCa = sms_doc_nhat_ky(null);
    kiem_thu('Đọc toàn bộ nhật ký, bỏ qua dòng hỏng', count($tatCa) === count(file($tepNhatKyTam, FILE_SKIP_EMPTY_LINES)) - 1);
    kiem_thu('Lọc theo phiếu chỉ trả bản ghi của phiếu đó', count(sms_doc_nhat_ky(9006)) === 4 && sms_doc_nhat_ky(123456789) === []);

    // Tính năng tắt -> không gửi, không ghi
    $soDongTruoc = count(sms_doc_nhat_ky(null));
    sms_thiet_lap_thu_nghiem(array_replace($cauHinhThu, ['bat' => false]), $tepNhatKyTam, $cauHinhEmailTat);
    $kq10 = sms_xu_ly_phieu($taoPhieu(9010), 7);
    kiem_thu('bat = false -> không gửi, không ghi nhật ký', $kq10['ma_loi'] === 'sms_dang_tat' && count(sms_doc_nhat_ky(null)) === $soDongTruoc);
    kiem_thu('bat = false -> danh sách cần nhắc rỗng', sms_danh_sach_phieu_can_nhac(null) === []);

    // Không ghi được nhật ký -> KHÔNG gửi
    $tepChan = $thuMucTam . DIRECTORY_SEPARATOR . 'la-tep-khong-phai-thu-muc';
    file_put_contents($tepChan, 'x');
    sms_thiet_lap_thu_nghiem($cauHinhThu, $tepChan . DIRECTORY_SEPARATOR . 'con' . DIRECTORY_SEPARATOR . 'sms-nhat-ky.jsonl', $cauHinhEmailTat);
    $kq11 = sms_xu_ly_phieu($taoPhieu(9011), 7);
    kiem_thu('Không ghi được nhật ký -> LOI, hủy gửi', $kq11['trang_thai'] === SMS_LOI && $kq11['ma_loi'] === 'khong_ghi_duoc_nhat_ky');
    $kqTatCaLoi = sms_nhac_tat_ca(null, null);
    kiem_thu('Nhắc tất cả khi không ghi được nhật ký -> dừng, không gửi tin nào', $kqTatCaLoi['da_gui'] === 0 && $kqTatCaLoi['loi'] === 0 && $kqTatCaLoi['bo_qua'] === 0 && $kqTatCaLoi['ma_loi'] === 'khong_ghi_duoc_nhat_ky');
    sms_thiet_lap_thu_nghiem($cauHinhThu, $tepNhatKyTam, $cauHinhEmailTat);

    // Thiếu mục 'sms' trong cấu hình thật -> mặc định tắt
    sms_thiet_lap_thu_nghiem(null, null);
    if (cau_hinh('sms', null) === null) {
        kiem_thu('config.local.php thiếu mục sms -> mặc định TẮT, nhà cung cấp mo_phong', sms_dang_bat() === false && sms_cau_hinh()['nha_cung_cap'] === 'mo_phong');
    } else {
        kiem_thu('config.local.php có mục sms -> đọc được cấu hình', is_bool(sms_cau_hinh()['bat']));
    }
    sms_thiet_lap_thu_nghiem($cauHinhThu, $tepNhatKyTam, $cauHinhEmailTat);

    // ------------------------------------------------------------
    // 5. Đọc CSDL thật (CHỈ SELECT, nhà cung cấp mô phỏng, nhật ký tạm)
    // ------------------------------------------------------------
    echo "\n[5] Truy vấn CSDL (chỉ đọc)\n";
    $db = db();
    $dauVetCsdl = static function () use ($db): string {
        $r = $db->query("SELECT (SELECT COUNT(*) FROM phieu_muon), (SELECT MAX(cap_nhat_luc) FROM phieu_muon),
                                (SELECT COUNT(*) FROM nguoi_muon), (SELECT MAX(cap_nhat_luc) FROM nguoi_muon)")->fetch_row();
        return implode('|', array_map('strval', $r));
    };
    $dauVetTruoc = $dauVetCsdl();

    $dsCanNhac = sms_danh_sach_phieu_can_nhac(null);
    $dsHopLe = true;
    foreach ($dsCanNhac as $p) {
        if ($p['trang_thai'] !== PHIEU_MUON_DANG_MUON || (int)$p['la_qua_han'] !== 1 || sms_chuan_hoa_so_dien_thoai((string)$p['so_dien_thoai']) === null) {
            $dsHopLe = false;
        }
    }
    kiem_thu('Danh sách cần nhắc chỉ gồm phiếu DANG_MUON quá hạn có SĐT hợp lệ', $dsHopLe, count($dsCanNhac) . ' phiếu');

    $kqKhongCo = sms_nhac_mot_phieu(2147483000, 7);
    kiem_thu('Phiếu không tồn tại -> BO_QUA', $kqKhongCo['trang_thai'] === SMS_BO_QUA && $kqKhongCo['ma_loi'] === 'khong_tim_thay_phieu');

    $phieuDaTra = $db->query("SELECT id FROM phieu_muon WHERE trang_thai = 'DA_TRA' LIMIT 1")->fetch_row();
    if ($phieuDaTra) {
        $kqDaTra = sms_nhac_mot_phieu((int)$phieuDaTra[0], 7);
        kiem_thu('Phiếu đã trả trong CSDL -> không gửi', $kqDaTra['trang_thai'] === SMS_BO_QUA && $kqDaTra['ma_loi'] === 'phieu_da_tra');
    } else {
        echo "  [BỎ QUA] Không có phiếu DA_TRA trong dữ liệu mẫu.\n";
    }

    $phieuChuaHan = $db->query("SELECT id FROM phieu_muon WHERE trang_thai = 'DANG_MUON' AND han_tra > NOW() + INTERVAL 1 MINUTE LIMIT 1")->fetch_row();
    if ($phieuChuaHan) {
        $kqChuaHan = sms_nhac_mot_phieu((int)$phieuChuaHan[0], 7);
        kiem_thu('Phiếu đang mượn chưa quá hạn trong CSDL -> không gửi', $kqChuaHan['trang_thai'] === SMS_BO_QUA && $kqChuaHan['ma_loi'] === 'chua_qua_han');
    } else {
        echo "  [BỎ QUA] Không có phiếu đang mượn chưa quá hạn trong dữ liệu mẫu.\n";
    }

    kiem_thu('CSDL không thay đổi sau toàn bộ bài thử SMS', $dauVetCsdl() === $dauVetTruoc);
    $kichThuocNhatKyThatSau = is_file($tepNhatKyThat) ? filesize($tepNhatKyThat) : -1;
    kiem_thu('Tệp nhật ký thật không bị đụng tới', $kichThuocNhatKyThatSau === $kichThuocNhatKyThatTruoc);

    // ------------------------------------------------------------
    // 6. Kênh Email + đa kênh (mock, không gửi thư thật)
    // ------------------------------------------------------------
    echo "\n[6] Kênh Email & nhắc đa kênh (mock)\n";
    $chEmailThu = [
        'bat'           => true,
        'smtp_host'     => 'smtp.gmail.com',
        'smtp_port'     => 587,
        'ma_hoa'        => 'tls',
        'tai_khoan'     => 'test@example.com',
        'mat_khau'      => 'MAT_KHAU_BI_MAT_123',
        'ten_nguoi_gui' => 'He thong muon tra tai san',
        'ten_mien_mssv' => 'st.tvu.edu.vn',
        'mssv_regex'    => '/^\d{9}$/',
    ];

    // 6.1. Suy ra email từ mã số & ưu tiên email trong CSDL
    kiem_thu('Suy ra email từ MSSV 9 chữ số hợp lệ', sms_email_nguoi_nhan(['ma_so_truong' => '110124008', 'email' => null], $chEmailThu) === '110124008@st.tvu.edu.vn');
    kiem_thu('Mã giảng viên GV001 không suy ra email -> null', sms_email_nguoi_nhan(['ma_so_truong' => 'GV001', 'email' => null], $chEmailThu) === null);
    kiem_thu('MSSV sai độ dài (8 số) -> null', sms_email_nguoi_nhan(['ma_so_truong' => '11012400', 'email' => ''], $chEmailThu) === null);
    kiem_thu('Ưu tiên email lưu trong CSDL hơn email suy ra', sms_email_nguoi_nhan(['ma_so_truong' => '110124008', 'email' => 'rieng@gmail.com'], $chEmailThu) === 'rieng@gmail.com');
    kiem_thu('Email trong CSDL sai định dạng -> fallback suy ra từ MSSV', sms_email_nguoi_nhan(['ma_so_truong' => '110124008', 'email' => 'khong-hop-le'], $chEmailThu) === '110124008@st.tvu.edu.vn');

    // 6.2. Kiểm tra validate email phía server (form đăng ký mượn)
    kiem_thu('Validate email hợp lệ -> đạt', nguoi_muon_chuan_hoa_email('110124008@st.tvu.edu.vn')['hop_le'] === true);
    kiem_thu('Validate email rỗng -> cho phép (null)', nguoi_muon_chuan_hoa_email('   ')['hop_le'] === true && nguoi_muon_chuan_hoa_email('   ')['email'] === null);
    kiem_thu('Validate email sai định dạng -> bị từ chối', nguoi_muon_chuan_hoa_email('khong_phai_email')['hop_le'] === false);
    kiem_thu('Validate email > 100 ký tự -> bị từ chối', nguoi_muon_chuan_hoa_email(str_repeat('a', 90) . '@st.tvu.edu.vn')['hop_le'] === false);

    // 6.3. Nội dung email có dấu, không link lạ, không toàn chữ hoa
    $ndEmail = email_tao_noi_dung_qua_han($taoPhieu(9100, [
        'ma_so_truong'      => '110124008',
        'thiet_bi_chua_tra' => [['ma_tai_san' => 'MC-01', 'ten_tai_san' => 'Máy chiếu Epson']],
    ]));
    kiem_thu('Tiêu đề email có dấu và có mã phiếu', str_contains($ndEmail['tieu_de'], 'Nhắc trả thiết bị quá hạn') && str_contains($ndEmail['tieu_de'], 'PM-20261109-1A2B3C4D'));
    kiem_thu('Thân email có tên người mượn, thiết bị và phòng trực', str_contains($ndEmail['text'], 'Nguyễn Thị Ánh Tuyết') && str_contains($ndEmail['text'], 'MC-01') && str_contains($ndEmail['text'], 'Phòng trực D6'));
    kiem_thu('Thân email không chứa link lạ (http://)', !str_contains($ndEmail['html'], 'http://') && !str_contains($ndEmail['html'], 'https://'));

    // 6.4. Gửi đa kênh (SMS ok + Email ok) -> 2 dòng log đúng kênh, tính 1 lượt chung
    $thuDaGui = [];
    $mockEmailOk = static function (string $den, string $tieuDe) use (&$thuDaGui): array {
        $thuDaGui[] = [$den, $tieuDe];
        return ['thanh_cong' => true, 'ma_loi' => ''];
    };
    sms_thiet_lap_thu_nghiem($cauHinhThu, $tepNhatKyTam, $chEmailThu, $mockEmailOk);

    $phieuDaKenh = $taoPhieu(9101, ['ma_so_truong' => '110124008', 'email' => null]);
    $kqDaKenh = sms_xu_ly_phieu($phieuDaKenh, 7);
    kiem_thu('Đa kênh thành công: SMS ok, Email ok', $kqDaKenh['trang_thai'] === SMS_DA_GUI && $kqDaKenh['thong_bao'] === 'SMS: ok, Email: ok');
    kiem_thu('Mock email đã nhận đúng địa chỉ suy ra', count($thuDaGui) === 1 && $thuDaGui[0][0] === '110124008@st.tvu.edu.vn');
    $nk9101 = sms_doc_nhat_ky(9101);
    kiem_thu('Nhật ký đa kênh ghi 2 dòng: 1 sms + 1 email', count($nk9101) === 2 && ($nk9101[0]['kenh'] ?? '') === KENH_SMS && ($nk9101[1]['kenh'] ?? '') === KENH_EMAIL);
    kiem_thu('1 lượt gửi 2 kênh chỉ tính là 1 lượt chung', sms_dem_luot_da_gui($nk9101)['so_luot'] === 1);

    // Nhắc lại ngay -> chặn bởi khoảng cách 24 giờ chung
    $kqLap = sms_xu_ly_phieu($phieuDaKenh, 7);
    kiem_thu('Đa kênh nhắc lại ngay -> chặn 24 giờ', $kqLap['trang_thai'] === SMS_BO_QUA && $kqLap['ma_loi'] === 'chua_du_khoang_cach');

    // Giới hạn 3 lượt chung với 6 dòng log (3 lượt x 2 kênh)
    foreach ([100, 75, 50] as $gioTruoc) {
        $moc = date('Y-m-d H:i:s', time() - $gioTruoc * 3600);
        sms_ghi_nhat_ky(['phieu_muon_id' => 9102, 'kenh' => KENH_SMS, 'nha_cung_cap' => 'mo_phong', 'trang_thai' => SMS_DA_GUI, 'gui_luc' => $moc]);
        sms_ghi_nhat_ky(['phieu_muon_id' => 9102, 'kenh' => KENH_EMAIL, 'nha_cung_cap' => 'phpmailer', 'trang_thai' => SMS_DA_GUI, 'gui_luc' => $moc]);
    }
    kiem_thu('3 lượt x 2 kênh = đúng 3 lượt chung', sms_dem_luot_da_gui(sms_doc_nhat_ky(9102))['so_luot'] === 3);
    kiem_thu('Đã đủ 3 lượt chung -> BO_QUA da_du_so_lan', sms_xu_ly_phieu($taoPhieu(9102, ['ma_so_truong' => '110124008']), 7)['ma_loi'] === 'da_du_so_lan');

    // 6.5. Lỗi SMTP KHÔNG làm hỏng kênh SMS
    $mockEmailLoi = static function (): array {
        return ['thanh_cong' => false, 'ma_loi' => 'loi_smtp'];
    };
    sms_thiet_lap_thu_nghiem($cauHinhThu, $tepNhatKyTam, $chEmailThu, $mockEmailLoi);
    $kqSmtpLoi = sms_xu_ly_phieu($taoPhieu(9103, ['ma_so_truong' => '110124008']), 7);
    kiem_thu('Lỗi SMTP không làm hỏng SMS: lượt vẫn DA_GUI, SMS ok, Email lỗi',
        $kqSmtpLoi['trang_thai'] === SMS_DA_GUI
        && ($kqSmtpLoi['chi_tiet_kenh'][KENH_SMS]['trang_thai'] ?? '') === SMS_DA_GUI
        && ($kqSmtpLoi['chi_tiet_kenh'][KENH_EMAIL]['trang_thai'] ?? '') === SMS_LOI
    );

    // 6.6. Tương thích dòng nhật ký cũ không có trường kenh -> đọc ra coi là sms
    file_put_contents($tepNhatKyTam, json_encode([
        'phieu_muon_id' => 9104, 'nhan_vien_gui_id' => 1, 'so_dien_thoai_che' => '+84912***78',
        'do_dai_noi_dung' => 80, 'nha_cung_cap' => 'mo_phong', 'trang_thai' => SMS_DA_GUI,
        'ma_loi' => '', 'gui_luc' => date('Y-m-d H:i:s', time() - 3600),
    ]) . PHP_EOL, FILE_APPEND | LOCK_EX);
    $nkCu = sms_doc_nhat_ky(9104);
    kiem_thu('Dòng nhật ký cũ không có trường kenh -> mặc định kenh=sms', ($nkCu[0]['kenh'] ?? '') === KENH_SMS);

    // 6.7. Không ghi mật khẩu SMTP vào tệp nhật ký
    $noiDungLogCuoi = (string)file_get_contents($tepNhatKyTam);
    kiem_thu('Nhật ký KHÔNG chứa mật khẩu SMTP', !str_contains($noiDungLogCuoi, 'MAT_KHAU_BI_MAT_123'));

    // ------------------------------------------------------------
    // 7. Android Cloud & Android Tự động (mock HTTP, không gọi mạng thật)
    // ------------------------------------------------------------
    echo "\n[7] Android Cloud & chế độ tự động (mock HTTP)\n";
    $urlLocal = 'http://192.168.1.50:8080/message';
    $urlCloud = 'https://api.sms-gate.app/3rdparty/v1/message';
    $mkLocalGia = 'LOCAL_SECRET_999';
    $mkCloudGia = 'CLOUD_SECRET_888';

    $cauHinhAndroidBase = array_replace($cauHinhThu, [
        'android_gateway' => ['url' => $urlLocal, 'tai_khoan' => 'sms', 'mat_khau' => $mkLocalGia],
        'android_cloud'   => ['url' => $urlCloud, 'tai_khoan' => 'cloud_user', 'mat_khau' => $mkCloudGia],
    ]);

    // 7.1. sms_cau_hinh() có mặc định android_cloud hợp lệ
    sms_thiet_lap_thu_nghiem(['bat' => true, 'nha_cung_cap' => 'android_cloud'], $tepNhatKyTam, $cauHinhEmailTat);
    $chDocCloud = sms_cau_hinh();
    kiem_thu('sms_cau_hinh() nhận android_cloud và có URL mặc định HTTPS', $chDocCloud['nha_cung_cap'] === 'android_cloud' && str_starts_with((string)($chDocCloud['android_cloud']['url'] ?? ''), 'https://'));

    // 7.2. Cloud URL không phải HTTPS bị từ chối, không gọi HTTP
    $cacLanGoi = [];
    $mockKhongDuocGoi = static function (string $url, string $duLieu, array $ch, array $tuyChon) use (&$cacLanGoi): array {
        $cacLanGoi[] = [$url, $tuyChon];
        return ['ma_loi_curl' => 0, 'ma_http' => 202, 'da_ket_noi' => true];
    };
    sms_thiet_lap_thu_nghiem(
        array_replace($cauHinhAndroidBase, [
            'nha_cung_cap'  => 'android_cloud',
            'android_cloud' => ['url' => 'http://api.sms-gate.app/3rdparty/v1/message', 'tai_khoan' => 'cloud_user', 'mat_khau' => $mkCloudGia],
        ]),
        $tepNhatKyTam,
        $cauHinhEmailTat,
        null,
        $mockKhongDuocGoi
    );
    $kqCloudHttp = sms_xu_ly_phieu($taoPhieu(9201), 7);
    kiem_thu('android_cloud: URL http:// bị từ chối, không gọi mạng', $kqCloudHttp['trang_thai'] === SMS_LOI && $kqCloudHttp['ma_loi'] === 'cau_hinh_url_khong_hop_le' && count($cacLanGoi) === 0);

    // 7.3. Cloud URL HTTPS hợp lệ -> thành công, nhật ký ghi android_cloud
    $cacLanGoi = [];
    sms_thiet_lap_thu_nghiem(
        array_replace($cauHinhAndroidBase, ['nha_cung_cap' => 'android_cloud']),
        $tepNhatKyTam,
        $cauHinhEmailTat,
        null,
        $mockKhongDuocGoi
    );
    $kqCloudOk = sms_xu_ly_phieu($taoPhieu(9202), 7);
    $nk9202 = sms_doc_nhat_ky(9202);
    kiem_thu('android_cloud: HTTPS hợp lệ -> DA_GUI, ghi log android_cloud', $kqCloudOk['trang_thai'] === SMS_DA_GUI && count($cacLanGoi) === 1 && $cacLanGoi[0][0] === $urlCloud && ($cacLanGoi[0][1]['chi_https'] ?? false) === true && ($nk9202[0]['nha_cung_cap'] ?? '') === 'android_cloud');

    // 7.4. android_tu_dong: Local OK -> KHÔNG gọi Cloud, connect_timeout=3, log android_gateway
    $cacLanGoi = [];
    sms_thiet_lap_thu_nghiem(
        array_replace($cauHinhAndroidBase, ['nha_cung_cap' => 'android_tu_dong']),
        $tepNhatKyTam,
        $cauHinhEmailTat,
        null,
        static function (string $url, string $duLieu, array $ch, array $tuyChon) use (&$cacLanGoi): array {
            $cacLanGoi[] = [$url, $tuyChon];
            return ['ma_loi_curl' => 0, 'ma_http' => 202, 'da_ket_noi' => true];
        }
    );
    $kqAutoLocalOk = sms_xu_ly_phieu($taoPhieu(9203), 7);
    $nk9203 = sms_doc_nhat_ky(9203);
    kiem_thu(
        'android_tu_dong: Local ok -> không gọi Cloud, connect_timeout=3, log android_gateway',
        $kqAutoLocalOk['trang_thai'] === SMS_DA_GUI
        && count($cacLanGoi) === 1
        && $cacLanGoi[0][0] === $urlLocal
        && ($cacLanGoi[0][1]['connect_timeout'] ?? 0) === 3
        && ($nk9203[0]['nha_cung_cap'] ?? '') === 'android_gateway'
    );

    // 7.5. android_tu_dong: Local lỗi kết nối (curl_7) -> gọi Cloud OK, log android_cloud
    $cacLanGoi = [];
    sms_thiet_lap_thu_nghiem(
        array_replace($cauHinhAndroidBase, ['nha_cung_cap' => 'android_tu_dong']),
        $tepNhatKyTam,
        $cauHinhEmailTat,
        null,
        static function (string $url, string $duLieu, array $ch, array $tuyChon) use (&$cacLanGoi, $urlLocal): array {
            $cacLanGoi[] = [$url, $tuyChon];
            if ($url === $urlLocal) {
                return ['ma_loi_curl' => 7, 'ma_http' => 0, 'da_ket_noi' => false];
            }
            return ['ma_loi_curl' => 0, 'ma_http' => 202, 'da_ket_noi' => true];
        }
    );
    $kqAutoFallback = sms_xu_ly_phieu($taoPhieu(9204), 7);
    $nk9204 = sms_doc_nhat_ky(9204);
    kiem_thu(
        'android_tu_dong: Local lỗi kết nối (curl_7) -> gọi Cloud ok, log android_cloud',
        $kqAutoFallback['trang_thai'] === SMS_DA_GUI
        && count($cacLanGoi) === 2
        && $cacLanGoi[0][0] === $urlLocal
        && $cacLanGoi[1][0] === $urlCloud
        && ($nk9204[0]['nha_cung_cap'] ?? '') === 'android_cloud'
    );

    // 7.6. android_tu_dong: Local timeout TRƯỚC kết nối (curl_28, da_ket_noi=false) -> gọi Cloud OK
    $cacLanGoi = [];
    sms_thiet_lap_thu_nghiem(
        array_replace($cauHinhAndroidBase, ['nha_cung_cap' => 'android_tu_dong']),
        $tepNhatKyTam,
        $cauHinhEmailTat,
        null,
        static function (string $url, string $duLieu, array $ch, array $tuyChon) use (&$cacLanGoi, $urlLocal): array {
            $cacLanGoi[] = [$url, $tuyChon];
            if ($url === $urlLocal) {
                return ['ma_loi_curl' => 28, 'ma_http' => 0, 'da_ket_noi' => false];
            }
            return ['ma_loi_curl' => 0, 'ma_http' => 202, 'da_ket_noi' => true];
        }
    );
    $kqAutoConnectTimeout = sms_xu_ly_phieu($taoPhieu(9205), 7);
    kiem_thu(
        'android_tu_dong: Local timeout kết nối (chưa kết nối được) -> gọi Cloud ok',
        $kqAutoConnectTimeout['trang_thai'] === SMS_DA_GUI && count($cacLanGoi) === 2 && $cacLanGoi[1][0] === $urlCloud
    );

    // 7.7. android_tu_dong: Local trả HTTP 401 -> KHÔNG gọi Cloud
    $cacLanGoi = [];
    sms_thiet_lap_thu_nghiem(
        array_replace($cauHinhAndroidBase, ['nha_cung_cap' => 'android_tu_dong']),
        $tepNhatKyTam,
        $cauHinhEmailTat,
        null,
        static function (string $url, string $duLieu, array $ch, array $tuyChon) use (&$cacLanGoi): array {
            $cacLanGoi[] = [$url, $tuyChon];
            return ['ma_loi_curl' => 0, 'ma_http' => 401, 'da_ket_noi' => true];
        }
    );
    $kqAutoLocal401 = sms_xu_ly_phieu($taoPhieu(9206), 7);
    $nk9206 = sms_doc_nhat_ky(9206);
    kiem_thu(
        'android_tu_dong: Local HTTP 401 -> KHÔNG gọi Cloud, trả http_401, log android_gateway',
        $kqAutoLocal401['trang_thai'] === SMS_LOI
        && $kqAutoLocal401['ma_loi'] === 'http_401'
        && count($cacLanGoi) === 1
        && ($nk9206[0]['nha_cung_cap'] ?? '') === 'android_gateway'
    );

    // 7.8. android_tu_dong: Local timeout SAU kết nối (curl_28, da_ket_noi=true) -> KHÔNG gọi Cloud
    $cacLanGoi = [];
    sms_thiet_lap_thu_nghiem(
        array_replace($cauHinhAndroidBase, ['nha_cung_cap' => 'android_tu_dong']),
        $tepNhatKyTam,
        $cauHinhEmailTat,
        null,
        static function (string $url, string $duLieu, array $ch, array $tuyChon) use (&$cacLanGoi): array {
            $cacLanGoi[] = [$url, $tuyChon];
            return ['ma_loi_curl' => 28, 'ma_http' => 0, 'da_ket_noi' => true];
        }
    );
    $kqAutoReadTimeout = sms_xu_ly_phieu($taoPhieu(9207), 7);
    $nk9207 = sms_doc_nhat_ky(9207);
    kiem_thu(
        'android_tu_dong: Local timeout sau khi đã kết nối -> KHÔNG gọi Cloud, trả curl_28',
        $kqAutoReadTimeout['trang_thai'] === SMS_LOI
        && $kqAutoReadTimeout['ma_loi'] === 'curl_28'
        && count($cacLanGoi) === 1
        && ($nk9207[0]['nha_cung_cap'] ?? '') === 'android_gateway'
    );

    // 7.9. android_tu_dong: Cả Local và Cloud đều lỗi -> gộp ma_loi local_...|cloud_...
    $cacLanGoi = [];
    sms_thiet_lap_thu_nghiem(
        array_replace($cauHinhAndroidBase, ['nha_cung_cap' => 'android_tu_dong']),
        $tepNhatKyTam,
        $cauHinhEmailTat,
        null,
        static function (string $url, string $duLieu, array $ch, array $tuyChon) use (&$cacLanGoi, $urlLocal): array {
            $cacLanGoi[] = [$url, $tuyChon];
            if ($url === $urlLocal) {
                return ['ma_loi_curl' => 7, 'ma_http' => 0, 'da_ket_noi' => false];
            }
            return ['ma_loi_curl' => 0, 'ma_http' => 401, 'da_ket_noi' => true];
        }
    );
    $kqAutoCaHaiLoi = sms_xu_ly_phieu($taoPhieu(9208), 7);
    $nk9208 = sms_doc_nhat_ky(9208);
    kiem_thu(
        'android_tu_dong: Cả hai lỗi -> local_curl_7|cloud_http_401, log android_cloud',
        $kqAutoCaHaiLoi['trang_thai'] === SMS_LOI
        && $kqAutoCaHaiLoi['ma_loi'] === 'local_curl_7|cloud_http_401'
        && count($cacLanGoi) === 2
        && ($nk9208[0]['nha_cung_cap'] ?? '') === 'android_cloud'
    );

    // 7.10. Cấu hình nhà cung cấp không hợp lệ -> LOI nha_cung_cap_khong_hop_le
    sms_thiet_lap_thu_nghiem(
        array_replace($cauHinhAndroidBase, ['nha_cung_cap' => 'android_khong_hop_le']),
        $tepNhatKyTam,
        $cauHinhEmailTat,
        null,
        $mockKhongDuocGoi
    );
    $kqCauHinhLa = sms_xu_ly_phieu($taoPhieu(9209), 7);
    kiem_thu('Nhà cung cấp không hợp lệ -> LOI nha_cung_cap_khong_hop_le', $kqCauHinhLa['trang_thai'] === SMS_LOI && $kqCauHinhLa['ma_loi'] === 'nha_cung_cap_khong_hop_le');

    // 7.11. Nhật ký KHÔNG chứa mật khẩu Local / Cloud
    $noiDungLogSauAndroid = (string)file_get_contents($tepNhatKyTam);
    kiem_thu(
        'Nhật ký KHÔNG chứa mật khẩu Local / Cloud',
        !str_contains($noiDungLogSauAndroid, $mkLocalGia) && !str_contains($noiDungLogSauAndroid, $mkCloudGia)
    );
} finally {
    sms_thiet_lap_thu_nghiem(null, null);
    foreach (glob($thuMucTam . DIRECTORY_SEPARATOR . '*') ?: [] as $tep) {
        @unlink($tep);
    }
    @rmdir($thuMucTam);
}

tong_ket_kiem_thu('Nhắc SMS quá hạn');
