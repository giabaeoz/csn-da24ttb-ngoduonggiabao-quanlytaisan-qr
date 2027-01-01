<?php
/**
 * Thư viện hỗ trợ chạy bộ kiểm thử tự động (Test Runner Helper).
 */

declare(strict_types=1);

$tongSoThu = 0;
$soPass = 0;
$soFail = 0;

function kiem_thu(string $tenKiemThu, bool $dieuKien, string $thongTinThem = ''): void {
    global $tongSoThu, $soPass, $soFail;
    $tongSoThu++;

    if ($dieuKien) {
        $soPass++;
        echo "  [PASS] " . $tenKiemThu;
        if ($thongTinThem !== '') {
            echo " ($thongTinThem)";
        }
        echo "\n";
    } else {
        $soFail++;
        echo "  [FAIL] " . $tenKiemThu . "\n";
        if ($thongTinThem !== '') {
            echo "         Chi tiết: " . $thongTinThem . "\n";
        }
    }
}

function tong_ket_kiem_thu(string $tenBoKiemThu): void {
    global $tongSoThu, $soPass, $soFail;
    echo "\n------------------------------------------------------------\n";
    echo "  KẾT QUẢ [$tenBoKiemThu]: $soPass / $tongSoThu bài đạt.";
    if ($soFail > 0) {
        echo " ($soFail bài THẤT BẠI)";
    }
    echo "\n============================================================\n\n";

    if ($soFail > 0) {
        exit(1);
    }
}

/**
 * Tạo phòng học thử thuộc phạm vi phòng trực D6, có thiết bị cố định giống phòng B31.101.
 * Gọi sau register_shutdown_function() của bộ thử để phòng được xóa sau cùng.
 */
function tao_phong_hoc_thu_d6(): int {
    $db = db();
    $ma = 'D61.TEST' . rand(1000, 9999);
    $db->execute_query("INSERT INTO phong_hoc (ma_phong, ten_phong, toa_nha, tang, thiet_bi_phong, dang_hoat_dong)
        SELECT ?, 'Phòng học thử D6', 'D61', '1', thiet_bi_phong, 1 FROM phong_hoc WHERE ma_phong = 'B31.101'", [$ma]);
    $id = (int)$db->insert_id;
    register_shutdown_function(static function () use ($db, $id): void {
        try {
            $db->execute_query("DELETE FROM phong_hoc WHERE id = ?", [$id]);
        } catch (Throwable $e) {
            echo "  [CHÚ Ý] Chưa xóa được phòng học thử #$id: " . $e->getMessage() . "\n";
        }
    });
    return $id;
}
