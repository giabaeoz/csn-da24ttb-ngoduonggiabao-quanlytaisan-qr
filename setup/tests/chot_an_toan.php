<?php
/**
 * Chốt an toàn: bộ kiểm thử ghi và xóa dữ liệu, nên chỉ được chạy trên CSDL thử.
 * Tên CSDL đang kết nối phải có chữ "thu" hoặc "test" (cách tạo: setup/HUONG-DAN.md, mục 5.9).
 */

declare(strict_types=1);

$tenCsdlThu = (string)db()->query('SELECT DATABASE()')->fetch_row()[0];
if (!preg_match('/thu|test/i', $tenCsdlThu)) {
    fwrite(STDERR, "DỪNG: đang kết nối CSDL '$tenCsdlThu', không phải CSDL thử.\n"
        . "Bộ kiểm thử sẽ thêm và xóa dữ liệu. Xem cách tạo CSDL thử ở setup/HUONG-DAN.md, mục 5.9.\n");
    exit(2);
}
