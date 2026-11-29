<?php
/**
 * Bộ điều khiển trang Hướng dẫn sử dụng hệ thống.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/core/khoi-dong.php';

// Mọi người dùng đã đăng nhập (Quản trị, Quản lý, Nhân viên phòng trực) đều xem được trang
$nguoiDung = yeu_cau_dang_nhap();

$tieuDeTrang = 'Hướng dẫn sử dụng';
require __DIR__ . '/app/views/huong-dan.php';
