<?php

/**
 * Cấu hình hệ thống mẫu (môi trường phát triển và máy chủ)
 * Sao chép tập tin này thành config.local.php để sử dụng.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

return [
    'csdl' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'user'     => 'root',
        'password' => '',
        'database' => 'dacsn_qlts_qr',
        'charset'  => 'utf8mb4',
    ],
    'ung_dung' => [
        'ten'            => 'Quản lý tài sản - QR',
        'moi_truong'     => 'phat_trien', // 'phat_trien' hoặc 'san_xuat'
        'thoi_gian_song' => 28800,        // 8 giờ
    ],
    // Nhắc trả thiết bị QUÁ HẠN qua SMS (chỉ phiếu DANG_MUON có han_tra < NOW()).
    // Nếu config.local.php KHÔNG có mục 'sms' thì tính năng mặc định TẮT.
    // Nhật ký gửi ghi tại src/app/storage/sms-nhat-ky.jsonl (không ghi vào CSDL).
    'sms' => [
        'nha_cung_cap'    => 'mo_phong', // 'mo_phong' (không gửi thật, chỉ ghi nhật ký) | 'android_gateway' | 'android_cloud' | 'android_tu_dong' | 'esms' (chưa triển khai)
        'bat'             => true,       // false = ẩn nút nhắc SMS và không gửi gì
        'khoang_cach_gio' => 24,         // Hai lần nhắc cùng một phiếu cách nhau tối thiểu bao nhiêu giờ
        'toi_da_so_lan'   => 3,          // Mỗi phiếu nhắc tối đa bao nhiêu lần (chỉ tính lần DA_GUI)
        'gio_gui_tu'      => 7,          // Chỉ gửi từ 07:00 ...
        'gio_gui_den'     => 21,         // ... đến trước 21:00
        // Ứng dụng Android SMS Gateway (github.com/capcom6/android-sms-gateway), chế độ Local Server:
        // url = địa chỉ hiện trên ứng dụng + '/message'; tai_khoan / mat_khau lấy trong mục Local Server của ứng dụng.
        'android_gateway' => ['url' => 'http://192.168.1.50:8080/message', 'tai_khoan' => '', 'mat_khau' => ''],
        // Ứng dụng Android SMS Gateway, chế độ Cloud Server (bắt buộc HTTPS):
        // Tài khoản/mật khẩu cloud lấy trong mục "Cloud Server" của app (bật công tắc rồi Start Service).
        'android_cloud'   => ['url' => 'https://api.sms-gate.app/3rdparty/v1/message', 'tai_khoan' => '', 'mat_khau' => ''],
        // eSMS.vn (khung chờ triển khai, SmsType = 2 - CSKH, cần brandname đã đăng ký)
        'esms'            => ['api_key' => '', 'secret_key' => '', 'brandname' => ''],
    ],
    // Nhắc trả thiết bị QUÁ HẠN qua Email (dùng chung giới hạn 3 lần / 24 giờ / khung giờ với mục 'sms').
    // Nếu config.local.php KHÔNG có mục 'email' thì kênh Email mặc định TẮT.
    // Tuyệt đối không commit mật khẩu ứng dụng SMTP; chỉ điền trong config.local.php.
    'email' => [
        'bat'           => false,
        'smtp_host'     => 'smtp.gmail.com',
        'smtp_port'     => 587,
        'ma_hoa'        => 'tls', // 'tls' (STARTTLS, cổng 587) hoặc 'ssl' (SMTPS, cổng 465)
        'tai_khoan'     => '',    // địa chỉ Gmail/SMTP dùng để gửi
        'mat_khau'      => '',    // mật khẩu ứng dụng Gmail (App Password), để rỗng ở file mẫu
        'ten_nguoi_gui' => 'He thong muon tra tai san',
        'ten_mien_mssv' => 'st.tvu.edu.vn',
        'mssv_regex'    => '/^\d{9}$/', // MSSV 9 chữ số theo dữ liệu mẫu (vd: 110124008)
    ],
];
