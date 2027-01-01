<?php

/**
 * Bộ điều khiển trang Tra cứu, thống kê.
 * Gồm 3 tab nghiệp vụ: Mượn - trả, Điều chuyển, Kiểm kê.
 * Mỗi tab mặc định lọc theo Tuần này (có bộ chọn tuần) và hiển thị biểu đồ tương ứng.
 * Quản lý có bộ biểu đồ nghiệp vụ chia theo phòng trực; Quản trị có thêm tab Hệ thống
 * và chỉ xem biểu đồ ở tab đó (thong-ke-vai-tro-service.php).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/core/khoi-dong.php';
require_once dirname(__DIR__) . '/app/services/thong-ke-service.php';
require_once dirname(__DIR__) . '/app/services/thong-ke-vai-tro-service.php';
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

// Mặc định mở tab Mượn - trả khi vào trang; Quản trị mở tab Hệ thống
$laQuanTri = $nguoiDung['vai_tro'] === VAI_TRO_QUAN_TRI;
$cacTab = $laQuanTri ? ['he-thong', 'muon-tra', 'dieu-chuyen', 'kiem-ke'] : ['muon-tra', 'dieu-chuyen', 'kiem-ke'];
$tab = trim((string)($_GET['tab'] ?? $cacTab[0]));
if (!in_array($tab, $cacTab, true)) {
    $tab = $cacTab[0];
}

// =========================================================================
// BỘ LỌC TUẦN CHUNG CHO CẢ 3 TAB (mặc định: Tuần này - không đổ toàn bộ lịch sử)
// =========================================================================
$tz = new DateTimeZone('Asia/Ho_Chi_Minh');
$now = new DateTime('now', $tz);
$thuHienTai = (int)$now->format('N'); // 1 (Thứ 2) -> 7 (Chủ nhật)

$danhSachTuan = [];
for ($i = 0; $i <= 7; $i++) {
    $thuHaiTuan = clone $now;
    $thuHaiTuan->modify('-' . ($thuHienTai - 1) . ' days')->setTime(0, 0, 0);
    if ($i > 0) {
        $thuHaiTuan->modify('-' . ($i * 7) . ' days');
    }
    $chuNhatTuan = clone $thuHaiTuan;
    $chuNhatTuan->modify('+6 days');

    $khoangHienThi = $thuHaiTuan->format('d/m/Y') . ' - ' . $chuNhatTuan->format('d/m/Y');
    $nhanTuan = match ($i) {
        0 => 'Tuần này (' . $khoangHienThi . ')',
        1 => 'Tuần trước (' . $khoangHienThi . ')',
        default => 'Tuần ' . $khoangHienThi,
    };

    $danhSachTuan[$i] = [
        'gia_tri'   => $i,
        'nhan'      => $nhanTuan,
        'tu_ngay'   => $thuHaiTuan->format('Y-m-d'),
        'den_ngay'  => $chuNhatTuan->format('Y-m-d'),
        'dang_chon' => false,
    ];
}

$tuanParam = isset($_GET['tuan']) ? trim((string)$_GET['tuan']) : '';
$tuNgay = trim((string)($_GET['tu_ngay'] ?? ''));
$denNgay = trim((string)($_GET['den_ngay'] ?? ''));

$laLocTuanTuyChon = false;
$laLocTatCa = false;
$tuanDangChon = 0;

if ($tuanParam === 'tat_ca' && $tuNgay === '' && $denNgay === '') {
    $laLocTatCa = true;
} elseif ($tuanParam !== '' && $tuanParam !== 'tuy_chon' && $tuanParam !== 'tat_ca' && ctype_digit($tuanParam)) {
    $idxTuan = max(0, min(7, (int)$tuanParam));
    $tuanDangChon = $idxTuan;
    // Nếu người dùng không truyền tu_ngay/den_ngay hoặc đổi tuần trực tiếp -> lấy đúng 7 ngày của tuần đó
    if ($tuNgay === '' && $denNgay === '') {
        $tuNgay = $danhSachTuan[$idxTuan]['tu_ngay'];
        $denNgay = $danhSachTuan[$idxTuan]['den_ngay'];
    } elseif ($tuNgay !== $danhSachTuan[$idxTuan]['tu_ngay'] || $denNgay !== $danhSachTuan[$idxTuan]['den_ngay']) {
        $laLocTuanTuyChon = true;
    }
} elseif ($tuNgay !== '' || $denNgay !== '') {
    // Khớp xem khoảng ngày nhập thủ công có trùng tuần nào trong danh sách không
    $khopIdx = null;
    foreach ($danhSachTuan as $idx => $tItem) {
        if ($tuNgay === $tItem['tu_ngay'] && $denNgay === $tItem['den_ngay']) {
            $khopIdx = $idx;
            break;
        }
    }
    if ($khopIdx !== null) {
        $tuanDangChon = $khopIdx;
    } else {
        $laLocTuanTuyChon = true;
    }
} else {
    // Mặc định luôn là Tuần này
    $tuanDangChon = 0;
    $tuNgay = $danhSachTuan[0]['tu_ngay'];
    $denNgay = $danhSachTuan[0]['den_ngay'];
}

if (!$laLocTuanTuyChon && !$laLocTatCa && isset($danhSachTuan[$tuanDangChon])) {
    $danhSachTuan[$tuanDangChon]['dang_chon'] = true;
}

// Tạo dãy ngày (tối đa 14 ngày gần nhất trong khoảng lọc, mặc định 7 ngày T2->CN của tuần) cho biểu đồ theo ngày
$ngayBdTs = $tuNgay !== '' ? strtotime($tuNgay) : strtotime($danhSachTuan[0]['tu_ngay']);
$ngayKtTs = $denNgay !== '' ? strtotime($denNgay) : strtotime($danhSachTuan[0]['den_ngay']);
if ($ngayKtTs < $ngayBdTs) {
    $ngayKtTs = $ngayBdTs;
}
if ((int)floor(($ngayKtTs - $ngayBdTs) / 86400) > 13) {
    $ngayBdTs = strtotime('-13 days', $ngayKtTs);
}
$tenThuNgan = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];
$dayMocNgay = [];
for ($ts = $ngayBdTs; $ts <= $ngayKtTs; $ts += 86400) {
    $thuSo = (int)date('N', $ts);
    $dayMocNgay[] = [
        'ymd'   => date('Y-m-d', $ts),
        'label' => ($tenThuNgan[$thuSo] ?? '') . ' ' . date('d/m', $ts),
    ];
}

$tuKhoa = trim((string)($_GET['tu_khoa'] ?? ''));
$phongHocId = doc_so_nguyen('phong_hoc_id', 0, $_GET);
$trangThai = trim((string)($_GET['trang_thai'] ?? ''));
$trang = max(1, doc_so_nguyen('trang', 1, $_GET));
$soMoiTrang = 100;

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
        header('Content-Disposition: attachment; filename=tra-cuu-muon-tra-' . date('Ymd-His') . '.csv');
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
                dinh_dang_ngay_gio($r['thoi_gian_muon'] ?? null),
                dinh_dang_ngay_gio($r['han_tra'] ?? null),
                $tt
            ]);
        }
        fclose($out);
        exit;
    }

    // 4 Thẻ chỉ số KPI Mượn - trả (theo tuần / bộ lọc)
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

    // Biểu đồ 1 (Mượn - trả): Xu hướng mượn - trả theo từng ngày trong tuần đang chọn
    $chartLabels = [];
    $chartMuon = [];
    $chartTra = [];
    $condPtPm = $phongTrucFilter ? " AND pm.phong_truc_id = " . (int)$phongTrucFilter : "";
    $condPtTs = $phongTrucFilter ? " AND ts.phong_truc_id = " . (int)$phongTrucFilter : "";
    foreach ($dayMocNgay as $moc) {
        $ymd = $moc['ymd'];
        $chartLabels[] = $moc['label'];

        $resM = $db->query("SELECT COUNT(*) FROM phieu_muon pm WHERE DATE(pm.thoi_gian_muon) = '$ymd'$condPtPm");
        $chartMuon[] = $resM ? (int)($resM->fetch_row()[0] ?? 0) : 0;

        $resT = $db->query("SELECT COUNT(DISTINCT ctm.phieu_muon_id) FROM chi_tiet_muon ctm
            JOIN tai_san ts ON ctm.tai_san_id = ts.id
            WHERE DATE(ctm.thoi_gian_tra) = '$ymd'$condPtTs");
        $chartTra[] = $resT ? (int)($resT->fetch_row()[0] ?? 0) : 0;
    }

    // Biểu đồ 2 (Mượn - trả): Lượt mượn thiết bị theo loại tài sản trong tuần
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
        $loaiLabels[] = (string)$r['ten_loai'];
        $loaiData[] = (int)$r['so_luong'];
    }
    if (empty($loaiLabels)) {
        $loaiLabels = ['Chưa có dữ liệu'];
        $loaiData = [0];
    }
    $tongThietBiLoai = array_sum($loaiData);

    // Biểu đồ 3 (Mượn - trả): Tuân thủ hạn trả trong tuần
    $sqlHanTra = "SELECT
        SUM(CASE WHEN pm.trang_thai = 'DA_TRA' AND (pm.han_tra IS NULL OR sub.tra_cuoi IS NULL OR sub.tra_cuoi <= pm.han_tra) THEN 1 ELSE 0 END) AS dung_han,
        SUM(CASE WHEN pm.trang_thai = 'DA_TRA' AND pm.han_tra IS NOT NULL AND sub.tra_cuoi > pm.han_tra THEN 1 ELSE 0 END) AS tra_tre,
        SUM(CASE WHEN pm.trang_thai = 'DANG_MUON' AND pm.han_tra IS NOT NULL AND pm.han_tra < NOW() THEN 1 ELSE 0 END) AS qua_han,
        SUM(CASE WHEN pm.trang_thai = 'DANG_MUON' AND (pm.han_tra IS NULL OR pm.han_tra >= NOW()) THEN 1 ELSE 0 END) AS dang_muon
    FROM phieu_muon pm
    JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id
    JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id
    LEFT JOIN (SELECT phieu_muon_id, MAX(thoi_gian_tra) AS tra_cuoi FROM chi_tiet_muon GROUP BY phieu_muon_id) sub ON sub.phieu_muon_id = pm.id
    $where";

    if (!empty($params)) {
        $stmtHt = $db->prepare($sqlHanTra);
        $stmtHt->bind_param($types, ...$params);
        $stmtHt->execute();
        $rowHt = $stmtHt->get_result()->fetch_assoc();
        $stmtHt->close();
    } else {
        $rowHt = $db->query($sqlHanTra)->fetch_assoc();
    }

    $htDungHan = (int)($rowHt['dung_han'] ?? 0);
    $htTraTre = (int)($rowHt['tra_tre'] ?? 0);
    $htQuaHan = (int)($rowHt['qua_han'] ?? 0);
    $htDangMuon = (int)($rowHt['dang_muon'] ?? 0);
    $htTong = $htDungHan + $htTraTre + $htQuaHan + $htDangMuon;
    $tuanThuHanTra = [
        'dung_han'       => $htDungHan,
        'tra_tre'        => $htTraTre,
        'qua_han'        => $htQuaHan,
        'dang_muon'      => $htDangMuon,
        'tong'           => $htTong,
        'ty_le_dung_han' => $htTong > 0 ? round((($htDungHan + $htDangMuon) / $htTong) * 100, 1) : 100.0,
    ];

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

    $sqlList = "SELECT pm.id, pm.ma_phieu_muon, pm.thoi_gian_muon, pm.han_tra, pm.trang_thai, pm.phong_truc_id,
        nm.ma_so_truong, nm.ho_ten AS ho_ten_nguoi_muon,
        ph.ma_phong,
        COUNT(ctm.id) AS so_thiet_bi,
        SUM(CASE WHEN ctm.thoi_gian_tra IS NULL THEN 1 ELSE 0 END) AS so_chua_tra
    FROM phieu_muon pm
    JOIN nguoi_muon nm ON pm.nguoi_muon_id = nm.id
    JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id
    LEFT JOIN chi_tiet_muon ctm ON ctm.phieu_muon_id = pm.id
    $where
    GROUP BY pm.id, pm.ma_phieu_muon, pm.thoi_gian_muon, pm.han_tra, pm.trang_thai, pm.phong_truc_id, nm.ma_so_truong, nm.ho_ten, ph.ma_phong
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
    $boLocDc = [
        'tu_khoa'       => $tuKhoa,
        'tu_ngay'       => $tuNgay,
        'den_ngay'      => $denNgay,
        'phong_truc_id' => $phongTrucFilter ?? 0,
    ];
    $ketQuaDc = dieu_chuyen_danh_sach($boLocDc, $trang, $soMoiTrang);
    $danhSachDc = $ketQuaDc['danh_sach'] ?? [];
    $tongSo = $ketQuaDc['tong_so'] ?? 0;
    $tongSoTrang = $ketQuaDc['tong_trang'] ?? $ketQuaDc['tong_so_trang'] ?? 1;
    $offset = ($trang - 1) * $soMoiTrang;

    // Điều kiện lọc chung theo phòng trực & khoảng ngày tuần cho KPI + Biểu đồ Điều chuyển
    $whereDcParts = ["1=1"];
    $dcTypes = '';
    $dcParams = [];
    if ($phongTrucFilter !== null) {
        $whereDcParts[] = "EXISTS (SELECT 1 FROM chi_tiet_dieu_chuyen ctdc_sub JOIN tai_san ts_sub ON ctdc_sub.tai_san_id = ts_sub.id WHERE ctdc_sub.dieu_chuyen_id = dc.id AND ts_sub.phong_truc_id = ?)";
        $dcTypes .= 'i';
        $dcParams[] = (int)$phongTrucFilter;
    }
    if ($tuNgay !== '') {
        $whereDcParts[] = "dc.thoi_gian_dieu_chuyen >= ?";
        $dcTypes .= 's';
        $dcParams[] = $tuNgay . ' 00:00:00';
    }
    if ($denNgay !== '') {
        $whereDcParts[] = "dc.thoi_gian_dieu_chuyen <= ?";
        $dcTypes .= 's';
        $dcParams[] = $denNgay . ' 23:59:59';
    }
    $whereDcSql = implode(' AND ', $whereDcParts);

    // 4 Thẻ chỉ số KPI Điều chuyển (theo tuần đang chọn)
    $sqlDcKpi = "SELECT
        COUNT(DISTINCT dc.id) AS tong_phieu,
        COALESCE(SUM(sub.so_tb), 0) AS tong_thiet_bi,
        COUNT(DISTINCT dc.phong_hoc_den_id) AS so_phong_den,
        COUNT(DISTINCT dc.phong_hoc_di_id) AS so_phong_di
    FROM phieu_dieu_chuyen dc
    LEFT JOIN (
        SELECT dieu_chuyen_id, COUNT(*) AS so_tb FROM chi_tiet_dieu_chuyen GROUP BY dieu_chuyen_id
    ) sub ON sub.dieu_chuyen_id = dc.id
    WHERE $whereDcSql";
    $stmtDcKpi = $db->prepare($sqlDcKpi);
    if ($dcTypes !== '') {
        $stmtDcKpi->bind_param($dcTypes, ...$dcParams);
    }
    $stmtDcKpi->execute();
    $rowDcKpi = $stmtDcKpi->get_result()->fetch_assoc();
    $stmtDcKpi->close();

    $kpiDc = [
        'tong_phieu'    => (int)($rowDcKpi['tong_phieu'] ?? 0),
        'tong_thiet_bi' => (int)($rowDcKpi['tong_thiet_bi'] ?? 0),
        'so_phong_den'  => (int)($rowDcKpi['so_phong_den'] ?? 0),
        'so_phong_di'   => (int)($rowDcKpi['so_phong_di'] ?? 0),
    ];

    // Biểu đồ 1 (Điều chuyển): Số phiếu & số thiết bị điều chuyển theo ngày trong tuần
    $dcChartLabels = [];
    $dcChartPhieu = [];
    $dcChartThietBi = [];
    $condPtDcDay = $phongTrucFilter
        ? " AND EXISTS (SELECT 1 FROM chi_tiet_dieu_chuyen ctdc_s JOIN tai_san ts_s ON ctdc_s.tai_san_id = ts_s.id WHERE ctdc_s.dieu_chuyen_id = dc.id AND ts_s.phong_truc_id = " . (int)$phongTrucFilter . ")"
        : "";
    foreach ($dayMocNgay as $moc) {
        $ymd = $moc['ymd'];
        $dcChartLabels[] = $moc['label'];

        $rDcDay = $db->query("SELECT
            COUNT(DISTINCT dc.id) AS so_phieu,
            COALESCE(SUM(sub.so_tb), 0) AS so_tb
            FROM phieu_dieu_chuyen dc
            LEFT JOIN (SELECT dieu_chuyen_id, COUNT(*) AS so_tb FROM chi_tiet_dieu_chuyen GROUP BY dieu_chuyen_id) sub ON sub.dieu_chuyen_id = dc.id
            WHERE DATE(dc.thoi_gian_dieu_chuyen) = '$ymd'$condPtDcDay")->fetch_assoc();
        $dcChartPhieu[] = (int)($rDcDay['so_phieu'] ?? 0);
        $dcChartThietBi[] = (int)($rDcDay['so_tb'] ?? 0);
    }

    // Biểu đồ 2 (Điều chuyển): Top 5 phòng học tiếp nhận nhiều thiết bị nhất trong tuần
    $sqlDcTopPhong = "SELECT ph.ma_phong, COUNT(ctdc.id) AS so_thiet_bi
        FROM phieu_dieu_chuyen dc
        JOIN phong_hoc ph ON dc.phong_hoc_den_id = ph.id
        JOIN chi_tiet_dieu_chuyen ctdc ON ctdc.dieu_chuyen_id = dc.id
        WHERE $whereDcSql
        GROUP BY ph.id, ph.ma_phong
        ORDER BY so_thiet_bi DESC, ph.ma_phong ASC
        LIMIT 5";
    $stmtDcTop = $db->prepare($sqlDcTopPhong);
    if ($dcTypes !== '') {
        $stmtDcTop->bind_param($dcTypes, ...$dcParams);
    }
    $stmtDcTop->execute();
    $resDcTop = $stmtDcTop->get_result();
    $dcTopPhongLabels = [];
    $dcTopPhongData = [];
    while ($rTop = $resDcTop->fetch_assoc()) {
        $dcTopPhongLabels[] = (string)$rTop['ma_phong'];
        $dcTopPhongData[] = (int)$rTop['so_thiet_bi'];
    }
    $stmtDcTop->close();
    if (empty($dcTopPhongLabels)) {
        $dcTopPhongLabels = ['Chưa có dữ liệu'];
        $dcTopPhongData = [0];
    }

    // Xuất Excel Điều chuyển
    if (isset($_GET['xuat']) && $_GET['xuat'] === 'excel') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename=tra-cuu-dieu-chuyen-' . date('Ymd-His') . '.csv');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Mã phiếu', 'Ngày chuyển', 'Phòng đi', 'Phòng đến', 'Số thiết bị', 'Người tạo']);
        // Xuất đủ mọi trang của kết quả lọc, không chỉ trang đang xem
        $dsXuat = [];
        for ($p = 1; $p <= (int)$tongSoTrang; $p++) {
            $dsXuat = array_merge($dsXuat, dieu_chuyen_danh_sach($boLocDc, $p, $soMoiTrang)['danh_sach']);
        }
        foreach ($dsXuat as $dc) {
            fputcsv($out, [
                $dc['ma_dieu_chuyen'] ?? '',
                dinh_dang_ngay_gio($dc['thoi_gian_dieu_chuyen'] ?? $dc['thoi_gian_tao'] ?? null),
                $dc['ma_phong_di'] ?? '-',
                $dc['ma_phong_den'] ?? '-',
                (int)($dc['tong_so_thiet_bi'] ?? $dc['so_luong_thiet_bi'] ?? $dc['so_thiet_bi'] ?? 0),
                $dc['ho_ten_can_bo'] ?? $dc['ho_ten_nguoi_tao'] ?? '-',
            ]);
        }
        fclose($out);
        exit;
    }
}

// =========================================================================
// TAB 3: KIỂM KÊ
// =========================================================================
elseif ($tab === 'kiem-ke') {
    $boLocKk = [
        'tu_khoa'       => $tuKhoa,
        'trang_thai'    => $trangThai,
        'tu_ngay'       => $tuNgay,
        'den_ngay'      => $denNgay,
        'phong_truc_id' => $phongTrucFilter ?? 0,
    ];
    $ketQuaKk = kiem_ke_danh_sach($boLocKk, $trang, $soMoiTrang);
    $danhSachKk = $ketQuaKk['danh_sach'] ?? [];
    $tongSo = $ketQuaKk['tong_so'] ?? 0;
    $tongSoTrang = $ketQuaKk['tong_trang'] ?? $ketQuaKk['tong_so_trang'] ?? 1;
    $offset = ($trang - 1) * $soMoiTrang;

    // Điều kiện lọc chung theo phòng trực & khoảng ngày tuần cho KPI + Biểu đồ Kiểm kê
    $whereKkParts = ["1=1"];
    $kkTypes = '';
    $kkParams = [];
    if ($phongTrucFilter !== null) {
        $whereKkParts[] = "dk.phong_truc_id = ?";
        $kkTypes .= 'i';
        $kkParams[] = (int)$phongTrucFilter;
    }
    if ($tuNgay !== '') {
        $whereKkParts[] = "dk.thoi_gian_bat_dau >= ?";
        $kkTypes .= 's';
        $kkParams[] = $tuNgay . ' 00:00:00';
    }
    if ($denNgay !== '') {
        $whereKkParts[] = "dk.thoi_gian_bat_dau <= ?";
        $kkTypes .= 's';
        $kkParams[] = $denNgay . ' 23:59:59';
    }
    $whereKkSql = implode(' AND ', $whereKkParts);

    // 4 Thẻ chỉ số KPI Kiểm kê (theo tuần đang chọn)
    $sqlKkKpi = "SELECT
        COUNT(*) AS tong_dot,
        SUM(CASE WHEN dk.trang_thai = 'HOAN_TAT' THEN 1 ELSE 0 END) AS hoan_tat,
        SUM(CASE WHEN dk.trang_thai = 'DANG_KIEM_KE' THEN 1 ELSE 0 END) AS dang_thuc_hien,
        SUM(CASE WHEN dk.trang_thai = 'DA_HUY' THEN 1 ELSE 0 END) AS da_huy,
        SUM(CASE WHEN dk.loai_kiem_ke = 'CUOI_BUOI' THEN 1 ELSE 0 END) AS cuoi_buoi,
        SUM(CASE WHEN dk.loai_kiem_ke = 'DINH_KY' THEN 1 ELSE 0 END) AS dinh_ky,
        SUM(CASE WHEN dk.loai_kiem_ke = 'DOT_XUAT' THEN 1 ELSE 0 END) AS dot_xuat
    FROM dot_kiem_ke dk
    WHERE $whereKkSql";
    $stmtKkKpi = $db->prepare($sqlKkKpi);
    if ($kkTypes !== '') {
        $stmtKkKpi->bind_param($kkTypes, ...$kkParams);
    }
    $stmtKkKpi->execute();
    $rowKkKpi = $stmtKkKpi->get_result()->fetch_assoc();
    $stmtKkKpi->close();

    $kpiKk = [
        'tong_dot'       => (int)($rowKkKpi['tong_dot'] ?? 0),
        'hoan_tat'       => (int)($rowKkKpi['hoan_tat'] ?? 0),
        'dang_thuc_hien' => (int)($rowKkKpi['dang_thuc_hien'] ?? 0),
        'da_huy'         => (int)($rowKkKpi['da_huy'] ?? 0),
        'cuoi_buoi'      => (int)($rowKkKpi['cuoi_buoi'] ?? 0),
        'dinh_ky'        => (int)($rowKkKpi['dinh_ky'] ?? 0),
        'dot_xuat'       => (int)($rowKkKpi['dot_xuat'] ?? 0),
    ];

    // Biểu đồ 1 (Kiểm kê): Số đợt kiểm kê theo ngày trong tuần
    $kkChartLabels = [];
    $kkChartSoDot = [];
    $condPtKkDay = $phongTrucFilter ? " AND dk.phong_truc_id = " . (int)$phongTrucFilter : "";
    foreach ($dayMocNgay as $moc) {
        $ymd = $moc['ymd'];
        $kkChartLabels[] = $moc['label'];
        $rKkDay = $db->query("SELECT COUNT(*) FROM dot_kiem_ke dk WHERE DATE(dk.thoi_gian_bat_dau) = '$ymd'$condPtKkDay");
        $kkChartSoDot[] = $rKkDay ? (int)($rKkDay->fetch_row()[0] ?? 0) : 0;
    }

    // Biểu đồ 3 (Kiểm kê): Kết quả đối chiếu tài sản trong các đợt kiểm kê tuần đang chọn
    $sqlKkKq = "SELECT
        SUM(CASE WHEN ctkk.ket_qua = 'TIM_THAY' THEN 1 ELSE 0 END) AS tim_thay,
        SUM(CASE WHEN ctkk.ket_qua = 'CHUA_TIM_THAY' THEN 1 ELSE 0 END) AS chua_tim_thay,
        SUM(CASE WHEN ctkk.ket_qua = 'CHUA_KIEM_TRA' THEN 1 ELSE 0 END) AS chua_kiem_tra
    FROM chi_tiet_kiem_ke ctkk
    JOIN dot_kiem_ke dk ON ctkk.dot_kiem_ke_id = dk.id
    WHERE $whereKkSql";
    $stmtKkKq = $db->prepare($sqlKkKq);
    if ($kkTypes !== '') {
        $stmtKkKq->bind_param($kkTypes, ...$kkParams);
    }
    $stmtKkKq->execute();
    $rowKkKq = $stmtKkKq->get_result()->fetch_assoc();
    $stmtKkKq->close();

    $kkTimThay = (int)($rowKkKq['tim_thay'] ?? 0);
    $kkChuaTimThay = (int)($rowKkKq['chua_tim_thay'] ?? 0);
    $kkChuaKiemTra = (int)($rowKkKq['chua_kiem_tra'] ?? 0);
    $kkTongTs = $kkTimThay + $kkChuaTimThay + $kkChuaKiemTra;
    $kkKetQuaDoiChieu = [
        'tim_thay'       => $kkTimThay,
        'chua_tim_thay'  => $kkChuaTimThay,
        'chua_kiem_tra'  => $kkChuaKiemTra,
        'tong'           => $kkTongTs,
        'ty_le_tim_thay' => $kkTongTs > 0 ? round(($kkTimThay / $kkTongTs) * 100, 1) : 100.0,
    ];

    // Xuất Excel Kiểm kê
    if (isset($_GET['xuat']) && $_GET['xuat'] === 'excel') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename=tra-cuu-kiem-ke-' . date('Ymd-His') . '.csv');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Mã đợt', 'Tên đợt kiểm kê', 'Phòng trực', 'Ngày tạo', 'Trạng thái']);
        // Xuất đủ mọi trang của kết quả lọc, không chỉ trang đang xem
        $dsXuat = [];
        for ($p = 1; $p <= (int)$tongSoTrang; $p++) {
            $dsXuat = array_merge($dsXuat, kiem_ke_danh_sach($boLocKk, $p, $soMoiTrang)['danh_sach']);
        }
        foreach ($dsXuat as $kk) {
            fputcsv($out, [
                $kk['ma_dot_kiem_ke'] ?? '',
                $kk['ten_dot_kiem_ke'] ?? '',
                $kk['ten_phong_truc'] ?? '-',
                dinh_dang_ngay_gio($kk['thoi_gian_bat_dau'] ?? null),
                nhan_trang_thai_kiem_ke($kk['trang_thai'] ?? null),
            ]);
        }
        fclose($out);
        exit;
    }
}

// =========================================================================
// THẺ SỐ LIỆU VÀ BIỂU ĐỒ RIÊNG CHO QUẢN LÝ, QUẢN TRỊ (nhân viên trực dùng bộ gốc)
// =========================================================================
$theVaiTro = [];
$bieuDoVaiTro = [];
if ($tab === 'he-thong') {
    $theVaiTro = tk_the_he_thong();
    $bieuDoVaiTro = tk_bieu_do_he_thong();
} elseif ($nguoiDung['vai_tro'] === VAI_TRO_QUAN_LY) {
    $locBieuDo = match ($tab) {
        'muon-tra'    => ['sql' => $where, 'kieu' => $types, 'tham_so' => $params],
        'dieu-chuyen' => ['sql' => $whereDcSql, 'kieu' => $dcTypes, 'tham_so' => $dcParams],
        'kiem-ke'     => ['sql' => $whereKkSql, 'kieu' => $kkTypes, 'tham_so' => $kkParams],
    };

    // Sự cố lọc theo cùng phòng trực và khoảng ngày với các đợt kiểm kê
    $locSuCo = $locBieuDo;
    $locSuCo['sql'] = str_replace(
        ['dk.phong_truc_id', 'dk.thoi_gian_bat_dau'],
        ['ts.phong_truc_id', 'sc.thoi_gian_phat_hien'],
        $locBieuDo['sql']
    );
    $thuHaiTamTuan = array_reverse(array_column($danhSachTuan, 'tu_ngay'));

    $theVaiTro = tk_the_quan_ly($tab, $locBieuDo, $locSuCo, $phongTrucFilter);
    $bieuDoVaiTro = [
        ...tk_xu_huong_quan_ly($tab, $thuHaiTamTuan, $locBieuDo, $phongTrucFilter),
        ...tk_bieu_do_quan_ly($tab, $locBieuDo, $locSuCo, $dayMocNgay, $phongTrucFilter),
    ];
}

$tieuDeTrang = 'Tra cứu, thống kê';
require dirname(__DIR__) . '/app/views/thong-ke/index.php';
