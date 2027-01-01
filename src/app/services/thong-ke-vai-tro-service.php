<?php

/**
 * Dữ liệu thẻ số liệu và biểu đồ trang Tra cứu, thống kê theo vai trò.
 * - Quản lý (QUAN_LY): nghiệp vụ mượn - trả, điều chuyển, kiểm kê toàn trường, chia theo phòng trực.
 * - Quản trị (QUAN_TRI): số liệu hệ thống (tài khoản, danh mục, hồ sơ), không gồm nghiệp vụ.
 * Nhân viên trực dùng bộ biểu đồ gốc trong thong-ke/index.php.
 *
 * Mỗi biểu đồ là một mảng: id, tieu_de, mo_ta, icon, cot (lớp cột Bootstrap),
 * kieu ('cot' | 'ngang' | 'tron' | 'bang'), chong (cột chồng), nhan (nhãn trục),
 * chuoi (danh sách [ten, mau, du_lieu]), trong (câu hiện khi không có dữ liệu).
 * Kiểu 'bang' dùng dau_cot và dong thay cho nhan và chuoi.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

const MAU_BD_XANH = '#1768D8';
const MAU_BD_NAVY = '#0F2747';
const MAU_BD_XAM  = '#94A3B8';
const MAU_BD_DO   = '#DC2626';
// Màu phân biệt các phòng trực, gán theo thứ tự phòng (đã kiểm tra với người mù màu)
const MAU_BD_PHONG_TRUC = ['#1768D8', '#D97706', '#0D9488', '#9333EA', '#DB2777'];

// Phiếu trả trễ hoặc đang quá hạn (cần nối bảng con `sub` có cột tra_cuoi)
const SQL_PHIEU_TRE_HAN = "((pm.trang_thai = 'DA_TRA' AND sub.tra_cuoi > pm.han_tra) OR (pm.trang_thai = 'DANG_MUON' AND pm.han_tra < NOW()))";
const SQL_NOI_LAN_TRA_CUOI = "LEFT JOIN (SELECT phieu_muon_id, MAX(thoi_gian_tra) AS tra_cuoi FROM chi_tiet_muon GROUP BY phieu_muon_id) sub ON sub.phieu_muon_id = pm.id";
// Bộ lọc của tab Mượn - trả có dùng cột của người mượn và phòng học
const SQL_NOI_PHIEU_MUON = 'JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id';

/**
 * Chạy câu SELECT có tham số và trả về toàn bộ dòng.
 *
 * @param list<mixed> $thamSo
 * @return list<array<string, mixed>>
 */
function tk_vai_tro_truy_van(string $sql, string $kieu = '', array $thamSo = []): array
{
    $stmt = db()->prepare($sql);
    if ($kieu !== '') {
        $stmt->bind_param($kieu, ...$thamSo);
    }
    $stmt->execute();
    $dong = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $dong;
}

/**
 * Lấy dòng đầu tiên, mọi cột đổi sang số nguyên (NULL thành 0).
 *
 * @param list<mixed> $thamSo
 * @return array<string, int>
 */
function tk_vai_tro_mot_dong(string $sql, string $kieu = '', array $thamSo = []): array
{
    return array_map('intval', tk_vai_tro_truy_van($sql, $kieu, $thamSo)[0] ?? []);
}

/**
 * Lấy một cột số nguyên từ kết quả truy vấn.
 *
 * @param list<array<string, mixed>> $dong
 * @return list<int>
 */
function tk_vai_tro_cot(array $dong, string $cot): array
{
    return array_map(static fn(array $d): int => (int)($d[$cot] ?? 0), $dong);
}

/** Tỷ lệ phần trăm để hiển thị, trả về dấu gạch khi chưa có số liệu. */
function tk_vai_tro_ty_le(int $phan, int $tong): string
{
    return $tong > 0 ? dinh_dang_phan_tram(round($phan / $tong * 100, 1)) : '-';
}

/**
 * Một thẻ số liệu đầu trang.
 *
 * @return array{so: string, nhan: string, mau: string, icon: string}
 */
function tk_vai_tro_the(int|string $so, string $nhan, string $mau, string $icon): array
{
    return ['so' => is_int($so) ? sprintf('%02d', $so) : $so, 'nhan' => $nhan, 'mau' => $mau, 'icon' => $icon];
}

/**
 * Các phòng trực kèm màu cố định. Luôn đủ phòng để thấy cả phòng chưa phát sinh số liệu.
 *
 * @return list<array{id: int, ma: string, mau: string}>
 */
function tk_vai_tro_phong_truc(?int $phongTrucId): array
{
    $ds = [];
    foreach (tk_vai_tro_truy_van('SELECT id, ma_phong_truc FROM phong_truc ORDER BY id ASC') as $i => $pt) {
        if ($phongTrucId === null || (int)$pt['id'] === $phongTrucId) {
            $ds[] = ['id' => (int)$pt['id'], 'ma' => (string)$pt['ma_phong_truc'], 'mau' => MAU_BD_PHONG_TRUC[$i] ?? MAU_BD_XAM];
        }
    }
    return $ds;
}

/**
 * Dựng các chuỗi số liệu chia theo phòng trực; phòng thứ 6 trở đi gộp thành "Khác".
 *
 * @param list<array{id: int, ma: string, mau: string}> $phongTruc
 * @param list<string> $moc Giá trị các mốc trên trục
 * @param list<array<string, mixed>> $dong Các dòng có cột moc, phong_truc_id, so
 * @return list<array{ten: string, mau: string, du_lieu: list<int>}>
 */
function tk_vai_tro_chuoi_phong_truc(array $phongTruc, array $moc, array $dong): array
{
    $so = [];
    foreach ($dong as $d) {
        $so[(int)$d['phong_truc_id']][(string)$d['moc']] = (int)$d['so'];
    }
    $chuoi = [];
    foreach ($phongTruc as $pt) {
        $chuoi[$pt['mau']] ??= [
            'ten' => $pt['mau'] === MAU_BD_XAM ? 'Khác' : $pt['ma'],
            'mau' => $pt['mau'],
            'du_lieu' => array_fill(0, count($moc), 0),
        ];
        foreach ($moc as $i => $m) {
            $chuoi[$pt['mau']]['du_lieu'][$i] += $so[$pt['id']][$m] ?? 0;
        }
    }
    return array_values($chuoi);
}

/**
 * Các mốc có tổng lớn nhất, dùng cho biểu đồ xếp hạng.
 *
 * @param list<array<string, mixed>> $dong Các dòng có cột moc, so
 * @return list<string>
 */
function tk_vai_tro_moc_lon_nhat(array $dong, int $toiDa = 8): array
{
    $tong = [];
    foreach ($dong as $d) {
        $tong[(string)$d['moc']] = ($tong[(string)$d['moc']] ?? 0) + (int)$d['so'];
    }
    arsort($tong);
    return array_map('strval', array_slice(array_keys($tong), 0, $toiDa));
}

// =========================================================================
// QUẢN LÝ: NGHIỆP VỤ TOÀN TRƯỜNG, CHIA THEO PHÒNG TRỰC
// =========================================================================

/**
 * Bốn thẻ số liệu của Quản lý theo tab.
 *
 * @param array{sql: string, kieu: string, tham_so: list<mixed>} $loc Điều kiện lọc của tab đang mở
 * @param array{sql: string, kieu: string, tham_so: list<mixed>} $locSuCo Điều kiện lọc sự cố (tab Kiểm kê)
 * @return list<array{so: string, nhan: string, mau: string, icon: string}>
 */
function tk_the_quan_ly(string $tab, array $loc, array $locSuCo, ?int $phongTrucId): array
{
    $soPhongTruc = count(tk_vai_tro_phong_truc($phongTrucId));

    if ($tab === 'muon-tra') {
        $s = tk_vai_tro_mot_dong(
            "SELECT COUNT(pm.id) AS phieu,
                    COUNT(DISTINCT pm.phong_truc_id) AS phong_truc,
                    SUM(pm.trang_thai = 'DA_TRA') AS da_tra,
                    SUM(pm.trang_thai = 'DA_TRA' AND sub.tra_cuoi > pm.han_tra) AS tra_tre,
                    SUM(pm.trang_thai = 'DANG_MUON' AND pm.han_tra < NOW()) AS qua_han
             FROM phieu_muon pm " . SQL_NOI_PHIEU_MUON . ' ' . SQL_NOI_LAN_TRA_CUOI . " {$loc['sql']}",
            $loc['kieu'],
            $loc['tham_so']
        );
        return [
            tk_vai_tro_the($s['phieu'], 'Tổng phiếu mượn', 'xanh', 'repeat'),
            tk_vai_tro_the($s['phong_truc'] . '/' . $soPhongTruc, 'Phòng trực có phiếu', 'tim', 'home'),
            tk_vai_tro_the(tk_vai_tro_ty_le($s['da_tra'] - $s['tra_tre'], $s['da_tra']), 'Phiếu trả đúng hạn', 'la', 'check-circle-2'),
            tk_vai_tro_the($s['qua_han'], 'Phiếu quá hạn', 'do', 'alert-triangle'),
        ];
    }

    if ($tab === 'dieu-chuyen') {
        $s = tk_vai_tro_mot_dong(
            "SELECT COUNT(DISTINCT dc.id) AS phieu, COUNT(ct.id) AS luot,
                    COUNT(DISTINCT ts.phong_truc_id) AS phong_truc, COUNT(DISTINCT dc.phong_hoc_den_id) AS phong_den
             FROM phieu_dieu_chuyen dc
             JOIN chi_tiet_dieu_chuyen ct ON ct.dieu_chuyen_id = dc.id
             JOIN tai_san ts ON ct.tai_san_id = ts.id
             WHERE {$loc['sql']}",
            $loc['kieu'],
            $loc['tham_so']
        );
        return [
            tk_vai_tro_the($s['phieu'], 'Tổng phiếu', 'xanh', 'arrow-left-right'),
            tk_vai_tro_the($s['phong_truc'] . '/' . $soPhongTruc, 'Phòng trực có phiếu', 'tim', 'home'),
            tk_vai_tro_the($s['phong_den'], 'Phòng học tiếp nhận', 'la', 'building'),
            tk_vai_tro_the($s['luot'], 'Lượt thiết bị chuyển', 'cam', 'package'),
        ];
    }

    $s = tk_vai_tro_mot_dong(
        "SELECT COUNT(DISTINCT dk.id) AS dot, COUNT(DISTINCT dk.phong_truc_id) AS phong_truc,
                COUNT(ct.id) AS luot, SUM(ct.ket_qua = 'TIM_THAY') AS tim_thay
         FROM dot_kiem_ke dk LEFT JOIN chi_tiet_kiem_ke ct ON ct.dot_kiem_ke_id = dk.id
         WHERE {$loc['sql']}",
        $loc['kieu'],
        $loc['tham_so']
    );
    $suCo = tk_vai_tro_mot_dong(
        "SELECT SUM(sc.trang_thai <> 'DA_XU_LY') AS con_ton
         FROM su_co_tai_san sc JOIN tai_san ts ON sc.tai_san_id = ts.id WHERE {$locSuCo['sql']}",
        $locSuCo['kieu'],
        $locSuCo['tham_so']
    );
    return [
        tk_vai_tro_the($s['dot'], 'Tổng đợt kiểm kê', 'xanh', 'clipboard-check'),
        tk_vai_tro_the($s['phong_truc'] . '/' . $soPhongTruc, 'Phòng trực đã kiểm kê', 'tim', 'home'),
        tk_vai_tro_the(tk_vai_tro_ty_le($s['tim_thay'], $s['luot']), 'Lượt thiết bị tìm thấy', 'la', 'check-circle-2'),
        tk_vai_tro_the($suCo['con_ton'], 'Sự cố chưa xử lý', 'do', 'alert-triangle'),
    ];
}

/**
 * Hàng đầu của Quản lý: số liệu 8 tuần gần nhất và bảng so sánh các phòng trực.
 *
 * @param list<string> $thuHai Ngày thứ Hai (Y-m-d) của từng tuần, cũ đến mới
 * @param array{sql: string, kieu: string, tham_so: list<mixed>} $loc
 * @return list<array<string, mixed>>
 */
function tk_xu_huong_quan_ly(string $tab, array $thuHai, array $loc, ?int $phongTrucId): array
{
    $pt = (int)$phongTrucId;
    [$tieuDe, $bang, $cotNgay, $cotPhong] = match ($tab) {
        'muon-tra'    => ['Phiếu mượn theo tuần', 'phieu_muon x', 'x.thoi_gian_muon', 'x.phong_truc_id'],
        'dieu-chuyen' => ['Lượt điều chuyển theo tuần', 'phieu_dieu_chuyen x JOIN chi_tiet_dieu_chuyen ct ON ct.dieu_chuyen_id = x.id JOIN tai_san ts ON ct.tai_san_id = ts.id', 'x.thoi_gian_dieu_chuyen', 'ts.phong_truc_id'],
        default       => ['Đợt kiểm kê theo tuần', 'dot_kiem_ke x', 'x.thoi_gian_bat_dau', 'x.phong_truc_id'],
    };
    $theoTuan = tk_vai_tro_truy_van(
        "SELECT DATE_FORMAT(DATE_SUB($cotNgay, INTERVAL WEEKDAY($cotNgay) DAY), '%Y-%m-%d') AS moc, $cotPhong AS phong_truc_id, COUNT(*) AS so
         FROM $bang WHERE $cotNgay >= ? AND (? = 0 OR $cotPhong = ?)
         GROUP BY moc, $cotPhong",
        'sii',
        [$thuHai[0], $pt, $pt]
    );
    $phongTruc = tk_vai_tro_truy_van(
        "SELECT pt.id, pt.ma_phong_truc,
                (SELECT COUNT(*) FROM nhan_vien nv WHERE nv.phong_truc_id = pt.id AND nv.dang_hoat_dong = 1) AS can_bo,
                (SELECT COUNT(*) FROM tai_san ts WHERE ts.phong_truc_id = pt.id) AS thiet_bi,
                (SELECT COUNT(*) FROM tai_san ts WHERE ts.phong_truc_id = pt.id AND ts.trang_thai <> 'DANG_MUON' AND ts.phong_hoc_hien_tai_id IS NOT NULL) AS o_phong_hoc,
                (SELECT COUNT(*) FROM su_co_tai_san sc JOIN tai_san ts ON sc.tai_san_id = ts.id WHERE ts.phong_truc_id = pt.id AND sc.trang_thai <> 'DA_XU_LY') AS su_co_ton,
                (SELECT MAX(dk.thoi_gian_bat_dau) FROM dot_kiem_ke dk WHERE dk.phong_truc_id = pt.id AND dk.trang_thai = 'HOAN_TAT') AS kiem_ke_cuoi
         FROM phong_truc pt WHERE (? = 0 OR pt.id = ?) ORDER BY pt.id ASC",
        'ii',
        [$pt, $pt]
    );

    // Số liệu trong kỳ lọc của từng phòng trực
    $sqlTrongKy = match ($tab) {
        'muon-tra' => "SELECT pm.phong_truc_id, COUNT(pm.id) AS phieu, SUM(pm.trang_thai = 'DANG_MUON') AS chua_tra, SUM(" . SQL_PHIEU_TRE_HAN . ") AS tre_han
             FROM phieu_muon pm " . SQL_NOI_PHIEU_MUON . ' ' . SQL_NOI_LAN_TRA_CUOI . " {$loc['sql']} GROUP BY pm.phong_truc_id",
        'dieu-chuyen' => "SELECT ts.phong_truc_id, COUNT(DISTINCT dc.id) AS phieu, COUNT(ct.id) AS luot
             FROM phieu_dieu_chuyen dc
             JOIN chi_tiet_dieu_chuyen ct ON ct.dieu_chuyen_id = dc.id
             JOIN tai_san ts ON ct.tai_san_id = ts.id
             WHERE {$loc['sql']} GROUP BY ts.phong_truc_id",
        default => "SELECT dk.phong_truc_id, COUNT(DISTINCT dk.id) AS dot, COUNT(ct.id) AS luot, SUM(ct.ket_qua = 'TIM_THAY') AS tim_thay
             FROM dot_kiem_ke dk LEFT JOIN chi_tiet_kiem_ke ct ON ct.dot_kiem_ke_id = dk.id
             WHERE {$loc['sql']} GROUP BY dk.phong_truc_id",
    };
    $trongKy = array_column(tk_vai_tro_truy_van($sqlTrongKy, $loc['kieu'], $loc['tham_so']), null, 'phong_truc_id');

    $dongBang = [];
    foreach ($phongTruc as $p) {
        $k = $trongKy[$p['id']] ?? [];
        $so = static fn(string $c): int => (int)($k[$c] ?? 0);
        $dongBang[] = [(string)$p['ma_phong_truc'], (int)$p['can_bo'], (int)$p['thiet_bi'], ...match ($tab) {
            'muon-tra'    => [$so('phieu'), $so('chua_tra'), $so('tre_han')],
            'dieu-chuyen' => [$so('phieu'), $so('luot'), (int)$p['o_phong_hoc']],
            default       => [$so('dot'), tk_vai_tro_ty_le($so('tim_thay'), $so('luot')), (int)$p['su_co_ton'], $p['kiem_ke_cuoi'] ? date('d/m/Y', strtotime((string)$p['kiem_ke_cuoi'])) : '-'],
        }];
    }

    return [
        [
            'id' => 'bdQlTuan', 'icon' => 'bar-chart-3', 'cot' => 'col-12 col-xl-5', 'kieu' => 'cot', 'chong' => true,
            'tieu_de' => $tieuDe,
            'mo_ta' => 'Chia theo phòng trực, 8 tuần gần nhất (ngày thứ Hai đầu tuần)',
            'nhan' => array_map(static fn(string $n): string => date('d/m', strtotime($n)), $thuHai),
            'chuoi' => tk_vai_tro_chuoi_phong_truc(tk_vai_tro_phong_truc($phongTrucId), $thuHai, $theoTuan),
            'trong' => 'Chưa có số liệu trong 8 tuần gần nhất',
        ],
        [
            'id' => 'bangQlPhongTruc', 'icon' => 'list', 'cot' => 'col-12 col-xl-7', 'kieu' => 'bang',
            'tieu_de' => 'So sánh các phòng trực',
            'mo_ta' => match ($tab) {
                'muon-tra'    => 'Phiếu tính trong kỳ lọc; cán bộ và thiết bị tính đến lúc này',
                'dieu-chuyen' => 'Phiếu và lượt chuyển tính trong kỳ lọc; các cột khác tính đến lúc này',
                default       => 'Đợt và tỷ lệ tìm thấy tính trong kỳ lọc; các cột khác tính đến lúc này',
            },
            'dau_cot' => ['Phòng trực', 'Cán bộ', 'Thiết bị', ...match ($tab) {
                'muon-tra'    => ['Phiếu mượn', 'Chưa trả', 'Trễ hạn'],
                'dieu-chuyen' => ['Phiếu', 'Lượt chuyển', 'Ở phòng học'],
                default       => ['Đợt', 'Tìm thấy', 'Sự cố còn', 'Kiểm kê cuối'],
            }],
            'dong' => $dongBang,
        ],
    ];
}

/**
 * Các biểu đồ theo kỳ lọc của Quản lý.
 *
 * @param array{sql: string, kieu: string, tham_so: list<mixed>} $loc Điều kiện lọc của tab đang mở
 * @param array{sql: string, kieu: string, tham_so: list<mixed>} $locSuCo Điều kiện lọc sự cố (tab Kiểm kê)
 * @param list<array{ymd: string, label: string}> $dayMocNgay Các ngày trên trục của biểu đồ phiếu mượn mỗi ngày
 * @return list<array<string, mixed>>
 */
function tk_bieu_do_quan_ly(string $tab, array $loc, array $locSuCo, array $dayMocNgay, ?int $phongTrucId): array
{
    $phongTruc = tk_vai_tro_phong_truc($phongTrucId);
    $nhanPhongTruc = array_column($phongTruc, 'ma');
    $cot = 'col-12 col-lg-6 col-xl-4';

    // Xếp số liệu đã gom nhóm theo đúng thứ tự phòng trực
    $xepTheoPhong = static function (array $dong) use ($phongTruc): array {
        $theoId = array_column($dong, null, 'phong_truc_id');
        return array_map(static fn(array $pt): array => $theoId[$pt['id']] ?? [], $phongTruc);
    };

    if ($tab === 'muon-tra') {
        $tuPhieu = 'FROM phieu_muon pm ' . SQL_NOI_PHIEU_MUON;
        $theoNgay = tk_vai_tro_truy_van(
            "SELECT DATE(pm.thoi_gian_muon) AS moc, pm.phong_truc_id, COUNT(pm.id) AS so
             $tuPhieu {$loc['sql']}
             GROUP BY DATE(pm.thoi_gian_muon), pm.phong_truc_id",
            $loc['kieu'],
            $loc['tham_so']
        );
        $trangThai = $xepTheoPhong(tk_vai_tro_truy_van(
            "SELECT pm.phong_truc_id,
                    SUM(pm.trang_thai = 'DA_TRA' AND (sub.tra_cuoi IS NULL OR sub.tra_cuoi <= pm.han_tra)) AS dung_han,
                    SUM(pm.trang_thai = 'DA_TRA' AND sub.tra_cuoi > pm.han_tra) AS tra_tre,
                    SUM(pm.trang_thai = 'DANG_MUON' AND pm.han_tra >= NOW()) AS dang_muon,
                    SUM(pm.trang_thai = 'DANG_MUON' AND pm.han_tra < NOW()) AS qua_han
             $tuPhieu " . SQL_NOI_LAN_TRA_CUOI . " {$loc['sql']}
             GROUP BY pm.phong_truc_id",
            $loc['kieu'],
            $loc['tham_so']
        ));
        $loai = tk_vai_tro_truy_van(
            "SELECT lts.ten_loai AS moc, pm.phong_truc_id, COUNT(ctm.id) AS so
             $tuPhieu
             JOIN chi_tiet_muon ctm ON ctm.phieu_muon_id = pm.id
             JOIN tai_san ts ON ctm.tai_san_id = ts.id
             JOIN loai_tai_san lts ON ts.loai_tai_san_id = lts.id
             {$loc['sql']}
             GROUP BY lts.id, lts.ten_loai, pm.phong_truc_id
             ORDER BY lts.ten_loai ASC",
            $loc['kieu'],
            $loc['tham_so']
        );
        $tenLoai = tk_vai_tro_moc_lon_nhat($loai);
        $khoangNgay = count($dayMocNgay) > 1
            ? 'từ ' . $dayMocNgay[0]['label'] . ' đến ' . $dayMocNgay[count($dayMocNgay) - 1]['label']
            : ($dayMocNgay[0]['label'] ?? '');

        return [
            [
                'id' => 'bdQlNgay', 'icon' => 'bar-chart-3', 'cot' => $cot, 'kieu' => 'cot', 'chong' => true,
                'tieu_de' => 'Phiếu mượn mỗi ngày',
                'mo_ta' => 'Chia theo phòng trực, ' . $khoangNgay,
                'nhan' => array_column($dayMocNgay, 'label'),
                'chuoi' => tk_vai_tro_chuoi_phong_truc($phongTruc, array_column($dayMocNgay, 'ymd'), $theoNgay),
                'trong' => 'Chưa có phiếu mượn trong khoảng ngày này',
            ],
            [
                'id' => 'bdQlHanTra', 'icon' => 'home', 'cot' => $cot, 'kieu' => 'cot', 'chong' => true,
                'tieu_de' => 'Hạn trả theo phòng trực',
                'mo_ta' => 'Đơn vị: phiếu mượn',
                'nhan' => $nhanPhongTruc,
                'chuoi' => [
                    ['ten' => 'Đúng hạn', 'mau' => MAU_BD_XANH, 'du_lieu' => tk_vai_tro_cot($trangThai, 'dung_han')],
                    ['ten' => 'Trả trễ', 'mau' => MAU_BD_NAVY, 'du_lieu' => tk_vai_tro_cot($trangThai, 'tra_tre')],
                    ['ten' => 'Đang mượn', 'mau' => MAU_BD_XAM, 'du_lieu' => tk_vai_tro_cot($trangThai, 'dang_muon')],
                    ['ten' => 'Quá hạn', 'mau' => MAU_BD_DO, 'du_lieu' => tk_vai_tro_cot($trangThai, 'qua_han')],
                ],
                'trong' => 'Chưa có phiếu mượn trong kỳ này',
            ],
            [
                'id' => 'bdQlLoaiMuon', 'icon' => 'package', 'cot' => 'col-12 col-xl-4', 'kieu' => 'ngang', 'chong' => true,
                'tieu_de' => 'Loại thiết bị được mượn',
                'mo_ta' => 'Đơn vị: lượt thiết bị, chia theo phòng trực',
                'nhan' => $tenLoai,
                'chuoi' => tk_vai_tro_chuoi_phong_truc($phongTruc, $tenLoai, $loai),
                'trong' => 'Chưa có phiếu mượn trong kỳ này',
            ],
        ];
    }

    if ($tab === 'dieu-chuyen') {
        $gom = static fn(string $cotMoc, string $noi): array => tk_vai_tro_truy_van(
            "SELECT $cotMoc AS moc, ts.phong_truc_id, COUNT(ct.id) AS so
             FROM phieu_dieu_chuyen dc
             JOIN chi_tiet_dieu_chuyen ct ON ct.dieu_chuyen_id = dc.id
             JOIN tai_san ts ON ct.tai_san_id = ts.id
             $noi
             WHERE {$loc['sql']}
             GROUP BY $cotMoc, ts.phong_truc_id
             ORDER BY $cotMoc ASC",
            $loc['kieu'],
            $loc['tham_so']
        );
        $loai = $gom('lts.ten_loai', 'JOIN loai_tai_san lts ON ts.loai_tai_san_id = lts.id');
        $phongDen = $gom('ph.ma_phong', 'JOIN phong_hoc ph ON dc.phong_hoc_den_id = ph.id');
        $luot = array_fill_keys(array_column($phongTruc, 'id'), 0);
        foreach ($loai as $d) {
            $luot[(int)$d['phong_truc_id']] = ($luot[(int)$d['phong_truc_id']] ?? 0) + (int)$d['so'];
        }
        $tenLoai = tk_vai_tro_moc_lon_nhat($loai);
        $tenPhong = tk_vai_tro_moc_lon_nhat($phongDen);
        $trong = 'Chưa có phiếu điều chuyển trong kỳ này';

        return [
            [
                'id' => 'bdQlChuyenPhongTruc', 'icon' => 'home', 'cot' => $cot, 'kieu' => 'cot', 'chong' => false,
                'tieu_de' => 'Lượt chuyển theo phòng trực',
                'mo_ta' => 'Đơn vị: lượt thiết bị, theo phòng trực quản lý',
                'nhan' => $nhanPhongTruc,
                'chuoi' => [['ten' => 'Lượt thiết bị', 'mau' => MAU_BD_XANH, 'du_lieu' => array_map(static fn(array $p): int => $luot[$p['id']], $phongTruc)]],
                'trong' => $trong,
            ],
            [
                'id' => 'bdQlPhongDen', 'icon' => 'building', 'cot' => $cot, 'kieu' => 'cot', 'chong' => true,
                'tieu_de' => 'Phòng học tiếp nhận',
                'mo_ta' => 'Đơn vị: lượt thiết bị, chia theo phòng trực',
                'nhan' => $tenPhong,
                'chuoi' => tk_vai_tro_chuoi_phong_truc($phongTruc, $tenPhong, $phongDen),
                'trong' => $trong,
            ],
            [
                'id' => 'bdQlLoaiChuyen', 'icon' => 'package', 'cot' => 'col-12 col-xl-4', 'kieu' => 'ngang', 'chong' => true,
                'tieu_de' => 'Loại thiết bị được chuyển',
                'mo_ta' => 'Đơn vị: lượt thiết bị, chia theo phòng trực',
                'nhan' => $tenLoai,
                'chuoi' => tk_vai_tro_chuoi_phong_truc($phongTruc, $tenLoai, $loai),
                'trong' => $trong,
            ],
        ];
    }

    // Tab Kiểm kê
    $dot = $xepTheoPhong(tk_vai_tro_truy_van(
        "SELECT dk.phong_truc_id,
                SUM(dk.trang_thai = 'HOAN_TAT') AS hoan_tat,
                SUM(dk.trang_thai = 'DANG_KIEM_KE') AS dang_kiem_ke,
                SUM(dk.trang_thai = 'DA_HUY') AS da_huy
         FROM dot_kiem_ke dk
         WHERE {$loc['sql']}
         GROUP BY dk.phong_truc_id",
        $loc['kieu'],
        $loc['tham_so']
    ));
    $ketQua = $xepTheoPhong(tk_vai_tro_truy_van(
        "SELECT dk.phong_truc_id,
                SUM(ct.ket_qua = 'TIM_THAY') AS tim_thay,
                SUM(ct.ket_qua = 'CHUA_TIM_THAY') AS chua_tim_thay,
                SUM(ct.ket_qua = 'CHUA_KIEM_TRA') AS chua_kiem_tra
         FROM chi_tiet_kiem_ke ct
         JOIN dot_kiem_ke dk ON ct.dot_kiem_ke_id = dk.id
         WHERE {$loc['sql']}
         GROUP BY dk.phong_truc_id",
        $loc['kieu'],
        $loc['tham_so']
    ));
    $suCo = tk_vai_tro_truy_van(
        "SELECT sc.loai_su_co AS moc, ts.phong_truc_id, COUNT(sc.id) AS so
         FROM su_co_tai_san sc
         JOIN tai_san ts ON sc.tai_san_id = ts.id
         WHERE {$locSuCo['sql']}
         GROUP BY sc.loai_su_co, ts.phong_truc_id",
        $locSuCo['kieu'],
        $locSuCo['tham_so']
    );

    return [
        [
            'id' => 'bdQlDotKiemKe', 'icon' => 'home', 'cot' => $cot, 'kieu' => 'cot', 'chong' => true,
            'tieu_de' => 'Đợt kiểm kê theo phòng trực',
            'mo_ta' => 'Đơn vị: đợt kiểm kê',
            'nhan' => $nhanPhongTruc,
            'chuoi' => [
                ['ten' => 'Hoàn tất', 'mau' => MAU_BD_XANH, 'du_lieu' => tk_vai_tro_cot($dot, 'hoan_tat')],
                ['ten' => 'Đang làm', 'mau' => MAU_BD_XAM, 'du_lieu' => tk_vai_tro_cot($dot, 'dang_kiem_ke')],
                ['ten' => 'Đã hủy', 'mau' => MAU_BD_NAVY, 'du_lieu' => tk_vai_tro_cot($dot, 'da_huy')],
            ],
            'trong' => 'Chưa có đợt kiểm kê trong kỳ này',
        ],
        [
            'id' => 'bdQlKetQua', 'icon' => 'clipboard-check', 'cot' => $cot, 'kieu' => 'ngang', 'chong' => true,
            'tieu_de' => 'Đối chiếu theo phòng trực',
            'mo_ta' => 'Đơn vị: lượt thiết bị được kiểm kê',
            'nhan' => $nhanPhongTruc,
            'chuoi' => [
                ['ten' => 'Tìm thấy', 'mau' => MAU_BD_XANH, 'du_lieu' => tk_vai_tro_cot($ketQua, 'tim_thay')],
                ['ten' => 'Chưa tìm thấy', 'mau' => MAU_BD_DO, 'du_lieu' => tk_vai_tro_cot($ketQua, 'chua_tim_thay')],
                ['ten' => 'Chưa kiểm tra', 'mau' => MAU_BD_XAM, 'du_lieu' => tk_vai_tro_cot($ketQua, 'chua_kiem_tra')],
            ],
            'trong' => 'Chưa có đợt kiểm kê trong kỳ này',
        ],
        [
            'id' => 'bdQlSuCo', 'icon' => 'wrench', 'cot' => 'col-12 col-xl-4', 'kieu' => 'cot', 'chong' => true,
            'tieu_de' => 'Sự cố phát hiện trong kỳ',
            'mo_ta' => 'Chia theo phòng trực, gồm cả sự cố ngoài đợt kiểm kê',
            'nhan' => ['Hư hỏng', 'Mất', 'Sai vị trí'],
            'chuoi' => tk_vai_tro_chuoi_phong_truc($phongTruc, ['HU_HONG', 'MAT', 'SAI_VI_TRI'], $suCo),
            'trong' => 'Không có sự cố trong kỳ này',
        ],
    ];
}

// =========================================================================
// QUẢN TRỊ: SỐ LIỆU HỆ THỐNG (không gồm mượn - trả, điều chuyển, kiểm kê)
// =========================================================================

/**
 * Bốn thẻ số liệu của tab Hệ thống.
 *
 * @return list<array{so: string, nhan: string, mau: string, icon: string}>
 */
function tk_the_he_thong(): array
{
    $s = tk_vai_tro_mot_dong(
        "SELECT (SELECT COUNT(*) FROM nhan_vien WHERE dang_hoat_dong = 1) AS tai_khoan,
                (SELECT COUNT(*) FROM tai_san) AS thiet_bi,
                (SELECT COUNT(*) FROM nguoi_muon) AS nguoi_muon,
                (SELECT COUNT(*) FROM phong_hoc WHERE dang_hoat_dong = 1) AS phong_hoc"
    );
    return [
        tk_vai_tro_the($s['tai_khoan'], 'Tài khoản hoạt động', 'xanh', 'user-check'),
        tk_vai_tro_the($s['thiet_bi'], 'Thiết bị đã khai báo', 'la', 'package'),
        tk_vai_tro_the($s['nguoi_muon'], 'Hồ sơ người mượn', 'tim', 'users'),
        tk_vai_tro_the($s['phong_hoc'], 'Phòng học đang dùng', 'cam', 'building'),
    ];
}

/**
 * Các biểu đồ và bảng của tab Hệ thống, tính đến lúc này.
 *
 * @return list<array<string, mixed>>
 */
function tk_bieu_do_he_thong(): array
{
    // Thiết bị đưa vào sử dụng trong 8 quý gần nhất; mỗi quý mã hóa thành năm * 4 + quý
    $quyNay = (int)date('Y') * 4 + intdiv((int)date('n') - 1, 3);
    $cacQuy = range($quyNay - 7, $quyNay);
    $theoQuy = array_column(tk_vai_tro_truy_van(
        "SELECT YEAR(ngay_dua_vao_su_dung) * 4 + QUARTER(ngay_dua_vao_su_dung) - 1 AS quy, COUNT(*) AS so
         FROM tai_san WHERE ngay_dua_vao_su_dung IS NOT NULL GROUP BY quy"
    ), 'so', 'quy');

    $vaiTro = array_column(tk_vai_tro_truy_van('SELECT vai_tro, COUNT(*) AS so FROM nhan_vien GROUP BY vai_tro'), 'so', 'vai_tro');

    $loai = tk_vai_tro_truy_van(
        "SELECT lts.ten_loai, COUNT(ts.id) AS so
         FROM loai_tai_san lts LEFT JOIN tai_san ts ON ts.loai_tai_san_id = lts.id
         GROUP BY lts.id, lts.ten_loai ORDER BY so DESC, lts.ten_loai ASC LIMIT 8"
    );
    $hang = tk_vai_tro_truy_van(
        "SELECT COALESCE(NULLIF(TRIM(hang_san_xuat), ''), 'Chưa ghi hãng') AS ten_hang, COUNT(*) AS so
         FROM tai_san GROUP BY ten_hang ORDER BY so DESC, ten_hang ASC LIMIT 8"
    );
    $toaNha = tk_vai_tro_truy_van(
        "SELECT COALESCE(NULLIF(TRIM(toa_nha), ''), 'Chưa ghi tòa') AS ten_toa,
                SUM(COALESCE(JSON_LENGTH(thiet_bi_phong), 0) > 0) AS da_khai_bao,
                SUM(COALESCE(JSON_LENGTH(thiet_bi_phong), 0) = 0) AS chua_khai_bao
         FROM phong_hoc GROUP BY ten_toa ORDER BY COUNT(*) DESC, ten_toa ASC LIMIT 10"
    );

    // Hồ sơ còn thiếu thông tin
    $thieu = tk_vai_tro_mot_dong(
        "SELECT (SELECT COUNT(*) FROM phong_truc pt WHERE pt.dang_hoat_dong = 1 AND NOT EXISTS (
                    SELECT 1 FROM nhan_vien nv WHERE nv.phong_truc_id = pt.id AND nv.dang_hoat_dong = 1)) AS phong_truc,
                (SELECT COUNT(*) FROM phong_hoc WHERE dang_hoat_dong = 1 AND COALESCE(JSON_LENGTH(thiet_bi_phong), 0) = 0) AS phong_hoc,
                (SELECT COUNT(*) FROM loai_tai_san lts WHERE lts.dang_hoat_dong = 1 AND NOT EXISTS (
                    SELECT 1 FROM tai_san ts WHERE ts.loai_tai_san_id = lts.id)) AS loai,
                (SELECT COUNT(*) FROM nguoi_muon WHERE COALESCE(TRIM(email), '') = '' OR COALESCE(TRIM(so_dien_thoai), '') = '') AS nguoi_muon,
                (SELECT COUNT(*) FROM tai_san WHERE COALESCE(TRIM(hinh_anh), '') = '' OR ngay_dua_vao_su_dung IS NULL) AS thiet_bi"
    );

    // Tổng hợp từng nhóm dữ liệu; hồ sơ người mượn không có trạng thái ngừng dùng
    $nhomDuLieu = [
        ['Tài khoản', 'nhan_vien', 'dang_hoat_dong = 1'],
        ['Phòng trực', 'phong_truc', 'dang_hoat_dong = 1'],
        ['Phòng học', 'phong_hoc', 'dang_hoat_dong = 1'],
        ['Loại thiết bị', 'loai_tai_san', 'dang_hoat_dong = 1'],
        ['Thiết bị', 'tai_san', "trang_thai <> 'NGUNG_SU_DUNG'"],
        ['Người mượn', 'nguoi_muon', null],
    ];
    $dongBang = [];
    foreach ($nhomDuLieu as [$ten, $bang, $dangDung]) {
        $d = tk_vai_tro_truy_van(
            "SELECT COUNT(*) AS tong, SUM(" . ($dangDung ?? '1') . ") AS dang_dung,
                    SUM(tao_luc >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS moi, MAX(tao_luc) AS moi_nhat
             FROM $bang"
        )[0];
        $dongBang[] = [
            $ten,
            (int)$d['tong'],
            $dangDung === null ? '-' : (int)$d['tong'] - (int)$d['dang_dung'],
            (int)$d['moi'],
            $d['moi_nhat'] ? date('d/m/Y', strtotime((string)$d['moi_nhat'])) : '-',
        ];
    }

    return [
        [
            'id' => 'bdHtQuy', 'icon' => 'bar-chart-3', 'cot' => 'col-12 col-xl-8', 'kieu' => 'cot', 'chong' => false,
            'tieu_de' => 'Thiết bị đưa vào sử dụng theo quý',
            'mo_ta' => '8 quý gần nhất, theo ngày đưa vào sử dụng trên hồ sơ',
            'nhan' => array_map(static fn(int $q): string => 'Q' . ($q % 4 + 1) . '/' . intdiv($q, 4), $cacQuy),
            'chuoi' => [['ten' => 'Thiết bị', 'mau' => MAU_BD_XANH, 'du_lieu' => array_map(static fn(int $q): int => (int)($theoQuy[$q] ?? 0), $cacQuy)]],
            'trong' => 'Không có thiết bị mới trong 8 quý gần nhất',
        ],
        [
            'id' => 'bdHtVaiTro', 'icon' => 'pie-chart', 'cot' => 'col-12 col-xl-4', 'kieu' => 'tron', 'chong' => false,
            'tieu_de' => 'Tài khoản theo vai trò',
            'mo_ta' => 'Gồm cả tài khoản đã khóa',
            'nhan' => ['Nhân viên trực', 'Quản lý', 'Quản trị'],
            'chuoi' => [[
                'ten' => 'Tài khoản',
                'mau' => [MAU_BD_PHONG_TRUC[0], MAU_BD_PHONG_TRUC[1], MAU_BD_PHONG_TRUC[2]],
                'du_lieu' => [(int)($vaiTro[VAI_TRO_NHAN_VIEN] ?? 0), (int)($vaiTro[VAI_TRO_QUAN_LY] ?? 0), (int)($vaiTro[VAI_TRO_QUAN_TRI] ?? 0)],
            ]],
            'giua' => 'nhân viên trực',
            'trong' => 'Chưa có tài khoản nào',
        ],
        [
            'id' => 'bangHtDuLieu', 'icon' => 'layers', 'cot' => 'col-12 col-xl-7', 'kieu' => 'bang',
            'tieu_de' => 'Dữ liệu trong hệ thống',
            'mo_ta' => 'Số hồ sơ của từng nhóm, tính đến lúc này',
            'dau_cot' => ['Nhóm dữ liệu', 'Tổng', 'Ngừng dùng', 'Mới 30 ngày', 'Thêm gần nhất'],
            'dong' => $dongBang,
        ],
        [
            'id' => 'bdHtThieu', 'icon' => 'alert-circle', 'cot' => 'col-12 col-xl-5', 'kieu' => 'ngang', 'chong' => false,
            'tieu_de' => 'Hồ sơ cần bổ sung',
            'mo_ta' => 'Số hồ sơ còn thiếu thông tin',
            'nhan' => ['Phòng trực chưa có cán bộ', 'Phòng học chưa khai báo thiết bị', 'Loại chưa có thiết bị', 'Người mượn thiếu email hoặc số điện thoại', 'Thiết bị thiếu ảnh hoặc ngày sử dụng'],
            'chuoi' => [['ten' => 'Hồ sơ', 'mau' => MAU_BD_PHONG_TRUC[1], 'du_lieu' => [$thieu['phong_truc'], $thieu['phong_hoc'], $thieu['loai'], $thieu['nguoi_muon'], $thieu['thiet_bi']]]],
            'trong' => 'Các hồ sơ đã đủ thông tin',
        ],
        [
            'id' => 'bdHtLoai', 'icon' => 'package', 'cot' => 'col-12 col-lg-6 col-xl-4', 'kieu' => 'ngang', 'chong' => false,
            'tieu_de' => 'Thiết bị theo loại',
            'mo_ta' => 'Đơn vị: thiết bị',
            'nhan' => array_column($loai, 'ten_loai'),
            'chuoi' => [['ten' => 'Thiết bị', 'mau' => MAU_BD_XANH, 'du_lieu' => tk_vai_tro_cot($loai, 'so')]],
            'trong' => 'Chưa có thiết bị nào',
        ],
        [
            'id' => 'bdHtHang', 'icon' => 'layers', 'cot' => 'col-12 col-lg-6 col-xl-4', 'kieu' => 'ngang', 'chong' => false,
            'tieu_de' => 'Thiết bị theo hãng',
            'mo_ta' => '8 hãng có nhiều thiết bị nhất',
            'nhan' => array_column($hang, 'ten_hang'),
            'chuoi' => [['ten' => 'Thiết bị', 'mau' => MAU_BD_XANH, 'du_lieu' => tk_vai_tro_cot($hang, 'so')]],
            'trong' => 'Chưa có thiết bị nào',
        ],
        [
            'id' => 'bdHtToaNha', 'icon' => 'building', 'cot' => 'col-12 col-xl-4', 'kieu' => 'cot', 'chong' => true,
            'tieu_de' => 'Phòng học theo tòa nhà',
            'mo_ta' => 'Đã khai báo thiết bị của phòng hay chưa',
            'nhan' => array_column($toaNha, 'ten_toa'),
            'chuoi' => [
                ['ten' => 'Đã khai báo', 'mau' => MAU_BD_XANH, 'du_lieu' => tk_vai_tro_cot($toaNha, 'da_khai_bao')],
                ['ten' => 'Chưa khai báo', 'mau' => MAU_BD_XAM, 'du_lieu' => tk_vai_tro_cot($toaNha, 'chua_khai_bao')],
            ],
            'trong' => 'Chưa có phòng học nào',
        ],
    ];
}
