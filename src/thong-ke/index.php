<?php

/**
 * Bộ điều khiển trang Tra cứu, thống kê.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/core/khoi-dong.php';
require_once dirname(__DIR__) . '/app/services/thong-ke-service.php';
require_once dirname(__DIR__) . '/app/services/danh-muc-service.php';
require_once dirname(__DIR__) . '/app/services/muon-tra-service.php';
require_once dirname(__DIR__) . '/app/services/dieu-chuyen-service.php';
require_once dirname(__DIR__) . '/app/services/kiem-ke-service.php';

yeu_cau_dang_nhap();
yeu_cau_quyen('xem_thong_ke');

$db = db();
$nguoiDung = nguoi_dung_hien_tai();
$phongTrucId = (int)($nguoiDung['phong_truc_id'] ?? 0);

$phongTrucFilter = null;
if (!in_array($nguoiDung['vai_tro'], [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true) && $phongTrucId > 0) {
    $phongTrucFilter = $phongTrucId;
} else {
    $reqPt = doc_so_nguyen('phong_truc_id', 0, $_GET);
    $phongTrucFilter = $reqPt > 0 ? $reqPt : null;
}

// Mặc định mở tab Biểu đồ khi vào trang
$tab = trim((string)($_GET['tab'] ?? 'bieu-do'));
if (!in_array($tab, ['bieu-do', 'muon-tra', 'dieu-chuyen', 'kiem-ke'], true)) {
    $tab = 'bieu-do';
}

$tuKhoa = trim((string)($_GET['tu_khoa'] ?? ''));
$phongHocId = doc_so_nguyen('phong_hoc_id', 0, $_GET);
$trangThai = trim((string)($_GET['trang_thai'] ?? ''));
$tuNgay = trim((string)($_GET['tu_ngay'] ?? ''));
$denNgay = trim((string)($_GET['den_ngay'] ?? ''));
$trang = max(1, doc_so_nguyen('trang', 1, $_GET));
$soMoiTrang = 100; // Hiển thị danh sách toàn bộ kết quả tra cứu

$danhSachPhongHoc = phong_hoc_danh_sach(true, null, $phongTrucFilter);
$danhSachPhongTruc = phong_truc_danh_sach(true);

// =========================================================================
// TAB 1: MƯỢN - TRẢ
// =========================================================================
if ($tab === 'muon-tra') {
    $where = " WHERE 1=1";
    $params = [];
    $types = '';

    if ($phongTrucFilter !== null) {
        $where .= " AND pm.phong_truc_id = ?";
        $params[] = $phongTrucFilter;
        $types .= 'i';
    }

    if ($tuKhoa !== '') {
        $kw = '%' . $tuKhoa . '%';
        $where .= " AND (pm.ma_phieu_muon LIKE ? OR nm.ma_so_truong LIKE ? OR nm.ho_ten LIKE ? OR ph.ma_phong LIKE ? OR EXISTS (
            SELECT 1 FROM chi_tiet_muon ctm_kw 
            JOIN tai_san ts_kw ON ctm_kw.tai_san_id = ts_kw.id 
            WHERE ctm_kw.phieu_muon_id = pm.id AND (ts_kw.ma_tai_san LIKE ? OR ts_kw.ten_tai_san LIKE ?)
        ))";
        $params = array_merge($params, [$kw, $kw, $kw, $kw, $kw, $kw]);
        $types .= 'ssssss';
    }

    if ($phongHocId > 0) {
        $where .= " AND pm.phong_hoc_id = ?";
        $params[] = $phongHocId;
        $types .= 'i';
    }

    if ($tuNgay !== '') {
        $where .= " AND DATE(pm.thoi_gian_muon) >= ?";
        $params[] = $tuNgay;
        $types .= 's';
    }

    if ($denNgay !== '') {
        $where .= " AND DATE(pm.thoi_gian_muon) <= ?";
        $params[] = $denNgay;
        $types .= 's';
    }

    if ($trangThai !== '' && $trangThai !== 'TAT_CA') {
        if ($trangThai === 'DA_TRA') {
            $where .= " AND pm.trang_thai = 'DA_TRA'";
        } elseif ($trangThai === 'QUA_HAN') {
            $where .= " AND pm.trang_thai = 'DANG_MUON' AND pm.han_tra < NOW()";
        } elseif ($trangThai === 'TRA_MOT_PHAN') {
            $where .= " AND pm.trang_thai = 'DANG_MUON' AND EXISTS (
                SELECT 1 FROM chi_tiet_muon ctm_p WHERE ctm_p.phieu_muon_id = pm.id AND ctm_p.thoi_gian_tra IS NOT NULL
            ) AND EXISTS (
                SELECT 1 FROM chi_tiet_muon ctm_u WHERE ctm_u.phieu_muon_id = pm.id AND ctm_u.thoi_gian_tra IS NULL
            )";
        } elseif ($trangThai === 'DANG_MUON') {
            $where .= " AND pm.trang_thai = 'DANG_MUON' AND (pm.han_tra >= NOW() OR pm.han_tra IS NULL) AND NOT EXISTS (
                SELECT 1 FROM chi_tiet_muon ctm_p WHERE ctm_p.phieu_muon_id = pm.id AND ctm_p.thoi_gian_tra IS NOT NULL
            )";
        }
    }

    // Xử lý xuất Excel
    if (isset($_GET['xuat']) && $_GET['xuat'] === 'excel') {
        $sqlExport = "SELECT pm.ma_phieu_muon, nm.ma_so_truong, nm.ho_ten, ph.ma_phong,
            COUNT(ctm.id) AS so_thiet_bi,
            pm.thoi_gian_muon, pm.han_tra, pm.trang_thai,
            SUM(CASE WHEN ctm.thoi_gian_tra IS NULL THEN 1 ELSE 0 END) AS so_chua_tra
        FROM phieu_muon pm
        JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id
        JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id
        LEFT JOIN chi_tiet_muon ctm ON ctm.phieu_muon_id = pm.id
        $where
        GROUP BY pm.id, pm.ma_phieu_muon, nm.ma_so_truong, nm.ho_ten, ph.ma_phong, pm.thoi_gian_muon, pm.han_tra, pm.trang_thai
        ORDER BY pm.id DESC";

        if (!empty($params)) {
            $stmtExp = $db->prepare($sqlExport);
            $stmtExp->bind_param($types, ...$params);
            $stmtExp->execute();
            $resExp = $stmtExp->get_result();
        } else {
            $resExp = $db->query($sqlExport);
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename=tra-cuu-thong-ke-' . date('Ymd-His') . '.csv');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Mã phiếu', 'Mã số', 'Họ tên người mượn', 'Phòng', 'Số lượng thiết bị', 'Mượn lúc', 'Hạn trả', 'Trạng thái']);
        while ($r = $resExp->fetch_assoc()) {
            $tt = 'Đang mượn';
            if ($r['trang_thai'] === 'DA_TRA') {
                $tt = 'Đã trả đủ';
            } elseif (strtotime((string)$r['han_tra']) < time()) {
                $tt = 'Quá hạn';
            } elseif ((int)$r['so_chua_tra'] < (int)$r['so_thiet_bi'] && (int)$r['so_chua_tra'] > 0) {
                $tt = 'Trả một phần (Còn ' . (int)$r['so_chua_tra'] . ' thiết bị)';
            }
            fputcsv($out, [
                $r['ma_phieu_muon'],
                $r['ma_so_truong'],
                $r['ho_ten'],
                $r['ma_phong'],
                $r['so_thiet_bi'],
                $r['thoi_gian_muon'],
                $r['han_tra'],
                $tt
            ]);
        }
        fclose($out);
        exit;
    }

    // 4 Thẻ chỉ số KPI
    $sqlKpi = "SELECT 
        COUNT(DISTINCT pm.id) AS tong_phieu,
        COALESCE(SUM(sub.so_thiet_bi), 0) AS tong_thiet_bi,
        SUM(CASE WHEN pm.trang_thai = 'DA_TRA' THEN 1 ELSE 0 END) AS phieu_da_tra_du,
        SUM(CASE WHEN pm.trang_thai = 'DANG_MUON' AND (pm.han_tra >= NOW() OR pm.han_tra IS NULL) THEN 1 ELSE 0 END) AS phieu_dang_muon,
        SUM(CASE WHEN pm.trang_thai = 'DANG_MUON' AND pm.han_tra < NOW() THEN 1 ELSE 0 END) AS phieu_qua_han
    FROM phieu_muon pm
    JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id
    JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id
    LEFT JOIN (
        SELECT phieu_muon_id, COUNT(*) AS so_thiet_bi 
        FROM chi_tiet_muon 
        GROUP BY phieu_muon_id
    ) sub ON sub.phieu_muon_id = pm.id
    $where";

    if (!empty($params)) {
        $stmtKpi = $db->prepare($sqlKpi);
        $stmtKpi->bind_param($types, ...$params);
        $stmtKpi->execute();
        $rowKpi = $stmtKpi->get_result()->fetch_assoc();
        $stmtKpi->close();
    } else {
        $rowKpi = $db->query($sqlKpi)->fetch_assoc();
    }

    $kpiPhieuMuon = (int)($rowKpi['tong_phieu'] ?? 0);
    $kpiThietBi = (int)($rowKpi['tong_thiet_bi'] ?? 0);
    $kpiDaTraDu = (int)($rowKpi['phieu_da_tra_du'] ?? 0);
    $kpiDangMuon = (int)($rowKpi['phieu_dang_muon'] ?? 0);
    $kpiQuaHan = (int)($rowKpi['phieu_qua_han'] ?? 0);
    $kpiChuaTraDu = $kpiDangMuon + $kpiQuaHan;

    // Biểu đồ 1: Mượn - trả theo ngày (3 ngày gần nhất hoặc theo khoảng lọc)
    $chartLabels = [];
    $chartMuon = [];
    $chartTra = [];

    $ngayBatDau = !empty($tuNgay) ? strtotime($tuNgay) : strtotime("-2 days");
    $ngayKetThuc = !empty($denNgay) ? strtotime($denNgay) : time();
    if ($ngayKetThuc < $ngayBatDau) {
        $ngayKetThuc = $ngayBatDau;
    }
    // Giới hạn hiển thị tối đa 7 mốc ngày cho biểu đồ line
    $diffDays = (int)floor(($ngayKetThuc - $ngayBatDau) / 86400);
    if ($diffDays > 6) {
        $ngayBatDau = strtotime("-6 days", $ngayKetThuc);
    }

    for ($t = $ngayBatDau; $t <= $ngayKetThuc; $t += 86400) {
        $ymd = date('Y-m-d', $t);
        $lbl = date('d/m', $t);
        $chartLabels[] = $lbl;

        // Số phiếu mượn mới
        $sqlM = "SELECT COUNT(*) FROM phieu_muon pm WHERE DATE(pm.thoi_gian_muon) = '$ymd'" . ($phongTrucFilter ? " AND pm.phong_truc_id = $phongTrucFilter" : "");
        $chartMuon[] = (int)($db->query($sqlM)->fetch_row()[0] ?? 0);

        // Số phiếu có nhận trả
        $sqlT = "SELECT COUNT(DISTINCT ctm.phieu_muon_id) FROM chi_tiet_muon ctm 
                 JOIN tai_san ts ON ctm.tai_san_id = ts.id 
                 WHERE DATE(ctm.thoi_gian_tra) = '$ymd'" . ($phongTrucFilter ? " AND ts.phong_truc_id = $phongTrucFilter" : "");
        $chartTra[] = (int)($db->query($sqlT)->fetch_row()[0] ?? 0);
    }

    // Biểu đồ 2: Thiết bị cho mượn theo loại
    $sqlLoai = "SELECT COALESCE(lts.ten_loai, 'Khác') AS ten_loai, COUNT(ctm.id) AS so_luong
    FROM chi_tiet_muon ctm
    JOIN phieu_muon pm ON ctm.phieu_muon_id = pm.id
    JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id
    JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id
    JOIN tai_san ts ON ctm.tai_san_id = ts.id
    LEFT JOIN loai_tai_san lts ON ts.loai_tai_san_id = lts.id
    $where
    GROUP BY lts.id, lts.ten_loai
    ORDER BY so_luong DESC
    LIMIT 6";

    if (!empty($params)) {
        $stmtL = $db->prepare($sqlLoai);
        $stmtL->bind_param($types, ...$params);
        $stmtL->execute();
        $resL = $stmtL->get_result();
    } else {
        $resL = $db->query($sqlLoai);
    }

    $loaiLabels = [];
    $loaiData = [];
    while ($r = $resL->fetch_assoc()) {
        $loaiLabels[] = $r['ten_loai'];
        $loaiData[] = (int)$r['so_luong'];
    }
    if (empty($loaiLabels)) {
        $loaiLabels = ['Remote', 'Loa / micro', 'Cáp', 'Ổ cắm'];
        $loaiData = [0, 0, 0, 0];
    }
    $tongThietBiLoai = array_sum($loaiData);

    // Bảng danh sách kết quả tra cứu
    $sqlCount = "SELECT COUNT(DISTINCT pm.id)
    FROM phieu_muon pm
    JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id
    JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id
    $where";

    if (!empty($params)) {
        $stmtC = $db->prepare($sqlCount);
        $stmtC->bind_param($types, ...$params);
        $stmtC->execute();
        $tongSo = (int)($stmtC->get_result()->fetch_row()[0] ?? 0);
        $stmtC->close();
    } else {
        $tongSo = (int)($db->query($sqlCount)->fetch_row()[0] ?? 0);
    }

    $tongSoTrang = max(1, (int)ceil($tongSo / $soMoiTrang));
    $offset = ($trang - 1) * $soMoiTrang;

    $sqlList = "SELECT pm.id, pm.ma_phieu_muon, pm.thoi_gian_muon, pm.han_tra, pm.trang_thai,
        nm.ma_so_truong, nm.ho_ten AS ho_ten_nguoi_muon,
        ph.ma_phong,
        COUNT(ctm.id) AS so_thiet_bi,
        SUM(CASE WHEN ctm.thoi_gian_tra IS NULL THEN 1 ELSE 0 END) AS so_chua_tra
    FROM phieu_muon pm
    JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id
    JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id
    LEFT JOIN chi_tiet_muon ctm ON ctm.phieu_muon_id = pm.id
    $where
    GROUP BY pm.id, pm.ma_phieu_muon, pm.thoi_gian_muon, pm.han_tra, pm.trang_thai, nm.ma_so_truong, nm.ho_ten, ph.ma_phong
    ORDER BY pm.id DESC
    LIMIT ?, ?";

    $paramsList = $params;
    $typesList = $types . 'ii';
    $paramsList[] = $offset;
    $paramsList[] = $soMoiTrang;

    $stmtList = $db->prepare($sqlList);
    $stmtList->bind_param($typesList, ...$paramsList);
    $stmtList->execute();
    $danhSach = $stmtList->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtList->close();
}

// =========================================================================
// TAB 2: ĐIỀU CHUYỂN
// =========================================================================
elseif ($tab === 'dieu-chuyen') {
    $ketQuaDc = dieu_chuyen_danh_sach([
        'tu_khoa'       => $tuKhoa,
        'tu_ngay'       => $tuNgay,
        'den_ngay'      => $denNgay,
        'phong_truc_id' => $phongTrucFilter ?? 0,
    ], $trang, $soMoiTrang);
    $danhSachDc = $ketQuaDc['danh_sach'] ?? [];
    $tongSo = $ketQuaDc['tong_so'] ?? 0;
    $tongSoTrang = $ketQuaDc['tong_trang'] ?? $ketQuaDc['tong_so_trang'] ?? 1;

    // 4 Thẻ chỉ số KPI Điều chuyển (theo phạm vi phòng trực)
    $whereDcKpi = $phongTrucFilter
        ? " WHERE EXISTS (SELECT 1 FROM chi_tiet_dieu_chuyen ctdc_sub JOIN tai_san ts_sub ON ctdc_sub.tai_san_id = ts_sub.id WHERE ctdc_sub.dieu_chuyen_id = dc.id AND ts_sub.phong_truc_id = " . (int)$phongTrucFilter . ")"
        : "";
    $rowDcKpi = $db->query("SELECT
        COUNT(DISTINCT dc.id) AS tong_phieu,
        COALESCE(SUM(sub.so_tb), 0) AS tong_thiet_bi,
        COUNT(DISTINCT dc.phong_hoc_den_id) AS so_phong_den,
        SUM(CASE WHEN YEAR(dc.thoi_gian_dieu_chuyen) = YEAR(NOW()) AND MONTH(dc.thoi_gian_dieu_chuyen) = MONTH(NOW()) THEN 1 ELSE 0 END) AS phieu_thang_nay
    FROM dieu_chuyen dc
    LEFT JOIN (
        SELECT dieu_chuyen_id, COUNT(*) AS so_tb FROM chi_tiet_dieu_chuyen GROUP BY dieu_chuyen_id
    ) sub ON sub.dieu_chuyen_id = dc.id
    $whereDcKpi")->fetch_assoc();
    $kpiDc = [
        'tong_phieu'      => (int)($rowDcKpi['tong_phieu'] ?? 0),
        'tong_thiet_bi'   => (int)($rowDcKpi['tong_thiet_bi'] ?? 0),
        'so_phong_den'    => (int)($rowDcKpi['so_phong_den'] ?? 0),
        'phieu_thang_nay' => (int)($rowDcKpi['phieu_thang_nay'] ?? 0),
    ];
}

// =========================================================================
// TAB 3: KIỂM KÊ
// =========================================================================
elseif ($tab === 'kiem-ke') {
    $ketQuaKk = kiem_ke_danh_sach([
        'tu_khoa'       => $tuKhoa,
        'trang_thai'    => $trangThai,
        'tu_ngay'       => $tuNgay,
        'den_ngay'      => $denNgay,
        'phong_truc_id' => $phongTrucFilter ?? 0,
    ], $trang, $soMoiTrang);
    $danhSachKk = $ketQuaKk['danh_sach'] ?? [];
    $tongSo = $ketQuaKk['tong_so'] ?? 0;
    $tongSoTrang = $ketQuaKk['tong_trang'] ?? $ketQuaKk['tong_so_trang'] ?? 1;

    // 4 Thẻ chỉ số KPI Kiểm kê (theo phạm vi phòng trực)
    $whereKkKpi = $phongTrucFilter ? " WHERE dk.phong_truc_id = " . (int)$phongTrucFilter : "";
    $rowKkKpi = $db->query("SELECT
        COUNT(*) AS tong_dot,
        SUM(CASE WHEN dk.trang_thai = 'HOAN_TAT' THEN 1 ELSE 0 END) AS hoan_tat,
        SUM(CASE WHEN dk.trang_thai = 'DANG_KIEM_KE' THEN 1 ELSE 0 END) AS dang_thuc_hien,
        SUM(CASE WHEN dk.trang_thai = 'DA_HUY' THEN 1 ELSE 0 END) AS da_huy
    FROM dot_kiem_ke dk
    $whereKkKpi")->fetch_assoc();
    $kpiKk = [
        'tong_dot'       => (int)($rowKkKpi['tong_dot'] ?? 0),
        'hoan_tat'       => (int)($rowKkKpi['hoan_tat'] ?? 0),
        'dang_thuc_hien' => (int)($rowKkKpi['dang_thuc_hien'] ?? 0),
        'da_huy'         => (int)($rowKkKpi['da_huy'] ?? 0),
    ];
}

// =========================================================================
// TAB 4: BIỂU ĐỒ
// =========================================================================
elseif ($tab === 'bieu-do') {
    // 1. Đọc tham số tuần (0 = tuần này, 1 = tuần trước, ..., tối đa 5)
    $tuanRaw = (int)($_GET['tuan'] ?? 0);
    $tuan = max(0, min(5, $tuanRaw));

    // 2. Chuẩn bị danh sách các tuần cho hộp chọn tuần (Dropdown)
    $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
    $now = new DateTime('now', $tz);
    $thuHienTai = (int)$now->format('N');

    $danhSachTuan = [];
    for ($i = 0; $i <= 5; $i++) {
        $thuHaiTuan = clone $now;
        $thuHaiTuan->modify('-' . ($thuHienTai - 1) . ' days')->setTime(0, 0, 0);
        if ($i > 0) {
            $thuHaiTuan->modify('-' . ($i * 7) . ' days');
        }
        $chuNhatTuan = clone $thuHaiTuan;
        $chuNhatTuan->modify('+6 days');

        $nhanTuan = match ($i) {
            0 => 'Tuần này',
            1 => 'Tuần trước',
            default => $thuHaiTuan->format('d/m') . ' - ' . $chuNhatTuan->format('d/m'),
        };

        $danhSachTuan[] = [
            'gia_tri' => $i,
            'nhan'    => $nhanTuan,
            'dang_chon' => ($i === $tuan),
        ];
    }

    // 3. Dữ liệu các biểu đồ (chuyển từ trang Tổng quan sang)
    $soLieu = tong_quan_so_lieu($db, $nguoiDung);
    $xuHuong = tong_quan_xu_huong_tuan($db, $nguoiDung, $tuan);
    $theoNhom = tong_quan_theo_nhom($db, $nguoiDung, $tuan);
    $laToanTruong = in_array(($nguoiDung['vai_tro'] ?? ''), [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true);
    $bieuDoAdmin = $laToanTruong ? tong_quan_bieu_do_admin($db, $tuan) : null;

    // Biểu đồ đường 14 ngày gần nhất & vận hành (Điều chuyển, Kiểm kê, Sự cố) cho Nhân viên phòng trực
    $chuoi14NgayNv = [
        'labels' => [],
        'muon'   => [],
        'tra'    => [],
        'su_co'  => [],
    ];
    $bieuDoVanHanhNv = [
        'sc_cho_xl'      => 0,
        'sc_da_xl'       => 0,
        'kk_dang_mo'     => 0,
        'kk_hoan_tat'    => 0,
        'phieu_dc'       => 0,
        'tb_dc'          => 0,
        'kk_cuoi_buoi'   => 0,
        'kk_dinh_ky'     => 0,
        'kk_dot_xuat'    => 0,
        'tong_kk'        => 0,
    ];
    $topPhongHocNv = ['labels' => [], 'data' => []];
    $tuanThuHanTraNv = ['dung_han' => 0, 'tra_tre' => 0, 'qua_han' => 0, 'tong' => 0, 'ty_le_dung_han' => 100.0];
    if (!$laToanTruong) {
        $condPtPm = $phongTrucFilter ? " AND pm.phong_truc_id = " . (int)$phongTrucFilter : "";
        $condPtTs = $phongTrucFilter ? " AND ts.phong_truc_id = " . (int)$phongTrucFilter : "";
        $condPtDk = $phongTrucFilter ? " WHERE dk.phong_truc_id = " . (int)$phongTrucFilter : "";
        $condPtDc = $phongTrucFilter
            ? " WHERE EXISTS (SELECT 1 FROM chi_tiet_dieu_chuyen ctdc JOIN tai_san ts ON ctdc.tai_san_id = ts.id WHERE ctdc.dieu_chuyen_id = dc.id AND ts.phong_truc_id = " . (int)$phongTrucFilter . ")"
            : "";

        // Top 5 phòng học mượn nhiều nhất tại phòng trực
        $resTopPh = $db->query("SELECT ph.ma_phong, COUNT(pm.id) AS so_phieu
            FROM phieu_muon pm
            JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id
            WHERE 1=1 $condPtPm
            GROUP BY ph.id, ph.ma_phong
            ORDER BY so_phieu DESC, ph.ma_phong ASC
            LIMIT 5");
        if ($resTopPh) {
            while ($rPh = $resTopPh->fetch_assoc()) {
                $topPhongHocNv['labels'][] = (string)$rPh['ma_phong'];
                $topPhongHocNv['data'][] = (int)$rPh['so_phieu'];
            }
        }

        // Tình hình tuân thủ hạn trả tại phòng trực (Trả đúng hạn / Trả trễ / Đang quá hạn)
        $rowHanTra = $db->query("SELECT
            SUM(CASE WHEN pm.trang_thai = 'DA_TRA' AND (pm.han_tra IS NULL OR sub.tra_cuoi IS NULL OR sub.tra_cuoi <= pm.han_tra) THEN 1 ELSE 0 END) AS dung_han,
            SUM(CASE WHEN pm.trang_thai = 'DA_TRA' AND pm.han_tra IS NOT NULL AND sub.tra_cuoi > pm.han_tra THEN 1 ELSE 0 END) AS tra_tre,
            SUM(CASE WHEN pm.trang_thai = 'DANG_MUON' AND pm.han_tra IS NOT NULL AND pm.han_tra < NOW() THEN 1 ELSE 0 END) AS qua_han
            FROM phieu_muon pm
            LEFT JOIN (SELECT phieu_muon_id, MAX(thoi_gian_tra) AS tra_cuoi FROM chi_tiet_muon GROUP BY phieu_muon_id) sub ON sub.phieu_muon_id = pm.id
            WHERE 1=1 $condPtPm")->fetch_assoc();
        $dh = (int)($rowHanTra['dung_han'] ?? 0);
        $tt = (int)($rowHanTra['tra_tre'] ?? 0);
        $qh = (int)($rowHanTra['qua_han'] ?? 0);
        $tongHt = $dh + $tt + $qh;
        $tuanThuHanTraNv = [
            'dung_han'       => $dh,
            'tra_tre'        => $tt,
            'qua_han'        => $qh,
            'tong'           => $tongHt,
            'ty_le_dung_han' => $tongHt > 0 ? round(($dh / $tongHt) * 100, 1) : 100.0,
        ];

        $rowScNv = $db->query("SELECT
            SUM(CASE WHEN sc.trang_thai IN ('CHUA_XU_LY', 'DANG_XU_LY') THEN 1 ELSE 0 END) AS cho_xl,
            SUM(CASE WHEN sc.trang_thai = 'DA_XU_LY' THEN 1 ELSE 0 END) AS da_xl
            FROM su_co_tai_san sc JOIN tai_san ts ON sc.tai_san_id = ts.id WHERE 1=1 $condPtTs")->fetch_assoc();

        $rowKkNv = $db->query("SELECT
            COUNT(*) AS tong_kk,
            SUM(CASE WHEN dk.trang_thai = 'DANG_KIEM_KE' THEN 1 ELSE 0 END) AS dang_mo,
            SUM(CASE WHEN dk.trang_thai = 'HOAN_TAT' THEN 1 ELSE 0 END) AS hoan_tat,
            SUM(CASE WHEN dk.loai_kiem_ke = 'CUOI_BUOI' THEN 1 ELSE 0 END) AS cuoi_buoi,
            SUM(CASE WHEN dk.loai_kiem_ke = 'DINH_KY' THEN 1 ELSE 0 END) AS dinh_ky,
            SUM(CASE WHEN dk.loai_kiem_ke = 'DOT_XUAT' THEN 1 ELSE 0 END) AS dot_xuat
            FROM dot_kiem_ke dk $condPtDk")->fetch_assoc();

        $rowDcNv = $db->query("SELECT
            COUNT(DISTINCT dc.id) AS phieu_dc,
            COALESCE(SUM(sub.so_tb), 0) AS tb_dc
            FROM dieu_chuyen dc
            LEFT JOIN (SELECT dieu_chuyen_id, COUNT(*) AS so_tb FROM chi_tiet_dieu_chuyen GROUP BY dieu_chuyen_id) sub ON sub.dieu_chuyen_id = dc.id
            $condPtDc")->fetch_assoc();

        $bieuDoVanHanhNv = [
            'sc_cho_xl'    => (int)($rowScNv['cho_xl'] ?? 0),
            'sc_da_xl'     => (int)($rowScNv['da_xl'] ?? 0),
            'kk_dang_mo'   => (int)($rowKkNv['dang_mo'] ?? 0),
            'kk_hoan_tat'  => (int)($rowKkNv['hoan_tat'] ?? 0),
            'phieu_dc'     => (int)($rowDcNv['phieu_dc'] ?? 0),
            'tb_dc'        => (int)($rowDcNv['tb_dc'] ?? 0),
            'kk_cuoi_buoi' => (int)($rowKkNv['cuoi_buoi'] ?? 0),
            'kk_dinh_ky'   => (int)($rowKkNv['dinh_ky'] ?? 0),
            'kk_dot_xuat'  => (int)($rowKkNv['dot_xuat'] ?? 0),
            'tong_kk'      => (int)($rowKkNv['tong_kk'] ?? 0),
        ];

        for ($d = 13; $d >= 0; $d--) {
            $ngayObj = (clone $now)->modify("-{$d} days");
            $ymd = $ngayObj->format('Y-m-d');
            $chuoi14NgayNv['labels'][] = $ngayObj->format('d/m');

            $rM = $db->query("SELECT COUNT(*) FROM phieu_muon pm WHERE DATE(pm.thoi_gian_muon) = '$ymd'$condPtPm");
            $chuoi14NgayNv['muon'][] = $rM ? (int)($rM->fetch_row()[0] ?? 0) : 0;

            $rT = $db->query("SELECT COUNT(DISTINCT ctm.phieu_muon_id) FROM chi_tiet_muon ctm JOIN tai_san ts ON ctm.tai_san_id = ts.id WHERE DATE(ctm.thoi_gian_tra) = '$ymd'$condPtTs");
            $chuoi14NgayNv['tra'][] = $rT ? (int)($rT->fetch_row()[0] ?? 0) : 0;

            $rSc = $db->query("SELECT COUNT(*) FROM su_co_tai_san sc JOIN tai_san ts ON sc.tai_san_id = ts.id WHERE DATE(sc.thoi_gian_phat_hien) = '$ymd'$condPtTs");
            $chuoi14NgayNv['su_co'][] = $rSc ? (int)($rSc->fetch_row()[0] ?? 0) : 0;
        }
    }

    // 4. Tính toán tỷ lệ phần trăm cho biểu đồ tình trạng tài sản
    $tongTs = max(1, $soLieu['tong_tai_san']);
    $tyLeCoTheMuon = round(($soLieu['co_the_muon'] / $tongTs) * 100, 1);
    $tyLeDangMuon = round(($soLieu['dang_muon'] / $tongTs) * 100, 1);
    $tyLeKhac = round(max(0, 100 - $tyLeCoTheMuon - $tyLeDangMuon), 1);
}

$tieuDeTrang = 'Tra cứu, thống kê';
require dirname(__DIR__) . '/app/views/thong-ke/index.php';
