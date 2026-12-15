<?php

/**
 * Bộ điều khiển Xuất Báo cáo Thống kê dạng Văn bản hành chính (Theo tuần, quý, năm).
 * Hỗ trợ xem trực tiếp chuẩn A4, In / Lưu PDF và tải xuống định dạng Word (.doc).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/core/khoi-dong.php';
require_once dirname(__DIR__) . '/app/services/danh-muc-service.php';

yeu_cau_dang_nhap();
yeu_cau_quyen('xem_thong_ke');

$db = db();
$nguoiDung = nguoi_dung_hien_tai();
$laQuanTriHoacQuanLy = in_array((string)($nguoiDung['vai_tro'] ?? ''), [VAI_TRO_QUAN_TRI, VAI_TRO_QUAN_LY], true);
$phongTrucNvId = (int)($nguoiDung['phong_truc_id'] ?? 0);

// Phạm vi phòng trực theo phân quyền
$phongTrucId = null;
if (!$laQuanTriHoacQuanLy && $phongTrucNvId > 0) {
    $phongTrucId = $phongTrucNvId;
} else {
    $reqPt = doc_so_nguyen('phong_truc_id', 0, $_GET);
    $phongTrucId = $reqPt > 0 ? $reqPt : null;
}

$danhSachPhongTruc = phong_truc_danh_sach(true);
$tenDonViBaoCao = 'TOÀN HỆ THỐNG';
$maDonViBaoCao = 'QLTS';
if ($phongTrucId !== null) {
    foreach ($danhSachPhongTruc as $pt) {
        if ((int)$pt['id'] === $phongTrucId) {
            $tenDonViBaoCao = (string)$pt['ten_phong_truc'];
            $maDonViBaoCao = (string)($pt['ma_phong_truc'] ?? 'PT');
            break;
        }
    }
}

// Xác định kỳ báo cáo: tuan | thang | quy | nam
$now = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
$namHienTai = (int)$now->format('Y');
$thangHienTai = (int)$now->format('n');
$quyHienTai = (int)ceil($thangHienTai / 3);
$tuanMacDinh = $now->format('o-\WW');

$kyBaoCao = trim((string)($_GET['ky'] ?? 'tuan'));
if (!in_array($kyBaoCao, ['tuan', 'thang', 'quy', 'nam'], true)) {
    $kyBaoCao = 'tuan';
}

$giaTriTuan = trim((string)($_GET['tuan'] ?? $tuanMacDinh));
if (!preg_match('/^(\d{4})-W(\d{2})$/', $giaTriTuan, $mTuan)) {
    $giaTriTuan = $tuanMacDinh;
    preg_match('/^(\d{4})-W(\d{2})$/', $giaTriTuan, $mTuan);
}
$namChon = doc_so_nguyen('nam', $namHienTai, $_GET);
if ($namChon < 2020 || $namChon > $namHienTai + 2) {
    $namChon = $namHienTai;
}
$thangChon = doc_so_nguyen('thang', $thangHienTai, $_GET);
if ($thangChon < 1 || $thangChon > 12) {
    $thangChon = $thangHienTai;
}
$quyChon = doc_so_nguyen('quy', $quyHienTai, $_GET);
if ($quyChon < 1 || $quyChon > 4) {
    $quyChon = $quyHienTai;
}

if ($kyBaoCao === 'tuan') {
    $isoNam = (int)$mTuan[1];
    $isoTuan = (int)$mTuan[2];
    $dtBatDau = (new DateTime())->setISODate($isoNam, $isoTuan, 1)->setTime(0, 0, 0);
    $dtKetThuc = (clone $dtBatDau)->modify('+6 days')->setTime(23, 59, 59);
    $tenKyBaoCao = sprintf('TUẦN %02d NĂM %d', $isoTuan, $isoNam);
    $maSoKy = sprintf('T%02d-%d', $isoTuan, $isoNam);
} elseif ($kyBaoCao === 'thang') {
    $dtBatDau = new DateTime(sprintf('%04d-%02d-01 00:00:00', $namChon, $thangChon));
    $dtKetThuc = (new DateTime(sprintf('%04d-%02d-01 23:59:59', $namChon, $thangChon)))->modify('last day of this month');
    $tenKyBaoCao = sprintf('THÁNG %02d NĂM %d', $thangChon, $namChon);
    $maSoKy = sprintf('TH%02d-%d', $thangChon, $namChon);
} elseif ($kyBaoCao === 'quy') {
    $thangDau = ($quyChon - 1) * 3 + 1;
    $thangCuoi = $thangDau + 2;
    $dtBatDau = new DateTime(sprintf('%04d-%02d-01 00:00:00', $namChon, $thangDau));
    $dtKetThuc = (new DateTime(sprintf('%04d-%02d-01 23:59:59', $namChon, $thangCuoi)))->modify('last day of this month');
    $tenKyBaoCao = sprintf('QUÝ %d NĂM %d', $quyChon, $namChon);
    $maSoKy = sprintf('Q%d-%d', $quyChon, $namChon);
} else {
    $dtBatDau = new DateTime(sprintf('%04d-01-01 00:00:00', $namChon));
    $dtKetThuc = new DateTime(sprintf('%04d-12-31 23:59:59', $namChon));
    $tenKyBaoCao = sprintf('NĂM %d', $namChon);
    $maSoKy = sprintf('NAM-%d', $namChon);
}

$tuLuc = $dtBatDau->format('Y-m-d H:i:s');
$denLuc = $dtKetThuc->format('Y-m-d H:i:s');
$tuNgayHienThi = $dtBatDau->format('d/m/Y');
$denNgayHienThi = $dtKetThuc->format('d/m/Y');

// Helper truy vấn 1 dòng
$truyVanMotDong = static function (mysqli $conn, string $sql, string $types = '', array $params = []): array {
    $stmt = $conn->prepare($sql);
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    return $row;
};

// Helper truy vấn nhiều dòng
$truyVanNhieuDong = static function (mysqli $conn, string $sql, string $types = '', array $params = []): array {
    $stmt = $conn->prepare($sql);
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
};

// =========================================================================
// I. TỔNG QUAN HIỆN TRẠNG TÀI SẢN
// =========================================================================
$wTs = $phongTrucId !== null ? ' WHERE ts.phong_truc_id = ?' : '';
$tTs = $phongTrucId !== null ? 'i' : '';
$pTs = $phongTrucId !== null ? [$phongTrucId] : [];

$hienTrangTs = $truyVanMotDong($db, "SELECT
        COUNT(*) AS tong,
        SUM(CASE WHEN ts.trang_thai = 'SAN_SANG' AND ts.tinh_trang = 'TOT' THEN 1 ELSE 0 END) AS san_sang,
        SUM(CASE WHEN ts.trang_thai = 'DANG_MUON' THEN 1 ELSE 0 END) AS dang_muon,
        SUM(CASE WHEN ts.trang_thai = 'BAO_TRI' THEN 1 ELSE 0 END) AS bao_tri,
        SUM(CASE WHEN ts.trang_thai = 'NGUNG_SU_DUNG' THEN 1 ELSE 0 END) AS ngung_su_dung
    FROM tai_san ts $wTs", $tTs, $pTs);

$coCauLoaiTs = $truyVanNhieuDong($db, "SELECT
        COALESCE(lts.ten_loai, 'Chưa phân loại') AS ten_loai,
        COUNT(*) AS tong,
        SUM(CASE WHEN ts.trang_thai = 'SAN_SANG' AND ts.tinh_trang = 'TOT' THEN 1 ELSE 0 END) AS san_sang,
        SUM(CASE WHEN ts.trang_thai = 'DANG_MUON' THEN 1 ELSE 0 END) AS dang_muon,
        SUM(CASE WHEN ts.trang_thai IN ('BAO_TRI', 'NGUNG_SU_DUNG') THEN 1 ELSE 0 END) AS khac
    FROM tai_san ts
    LEFT JOIN loai_tai_san lts ON ts.loai_tai_san_id = lts.id
    $wTs
    GROUP BY lts.id, lts.ten_loai
    ORDER BY tong DESC, ten_loai ASC", $tTs, $pTs);

// =========================================================================
// II. TÌNH HÌNH MƯỢN - TRẢ TRONG KỲ
// =========================================================================
$wPm = ' WHERE pm.thoi_gian_muon BETWEEN ? AND ?';
$tPm = 'ss';
$pPm = [$tuLuc, $denLuc];
if ($phongTrucId !== null) {
    $wPm .= ' AND pm.phong_truc_id = ?';
    $tPm .= 'i';
    $pPm[] = $phongTrucId;
}

$thongKeMuon = $truyVanMotDong($db, "SELECT
        COUNT(*) AS tong_phieu,
        SUM(CASE WHEN pm.trang_thai = 'DA_TRA' THEN 1 ELSE 0 END) AS da_tra,
        SUM(CASE WHEN pm.trang_thai = 'DANG_MUON' THEN 1 ELSE 0 END) AS dang_muon,
        SUM(CASE WHEN pm.trang_thai = 'DANG_MUON' AND pm.han_tra < NOW() THEN 1 ELSE 0 END) AS qua_han_chua_tra,
        SUM(CASE WHEN pm.trang_thai = 'DA_TRA' AND (
            SELECT MAX(ctm.thoi_gian_tra) FROM chi_tiet_muon ctm WHERE ctm.phieu_muon_id = pm.id
        ) <= pm.han_tra THEN 1 ELSE 0 END) AS tra_dung_han,
        SUM(CASE WHEN pm.trang_thai = 'DA_TRA' AND (
            SELECT MAX(ctm.thoi_gian_tra) FROM chi_tiet_muon ctm WHERE ctm.phieu_muon_id = pm.id
        ) > pm.han_tra THEN 1 ELSE 0 END) AS tra_tre_han
    FROM phieu_muon pm $wPm", $tPm, $pPm);

$luotThietBiRow = $truyVanMotDong($db, "SELECT COUNT(*) AS tong_luot_tb
    FROM chi_tiet_muon ctm
    JOIN phieu_muon pm ON ctm.phieu_muon_id = pm.id
    $wPm", $tPm, $pPm);
$tongLuotThietBi = (int)($luotThietBiRow['tong_luot_tb'] ?? 0);

$topPhongMuon = $truyVanNhieuDong($db, "SELECT
        ph.ma_phong, ph.ten_phong,
        COUNT(DISTINCT pm.id) AS so_phieu,
        COUNT(ctm.id) AS so_luot_tb
    FROM phieu_muon pm
    JOIN phong_hoc ph ON pm.phong_hoc_id = ph.id
    LEFT JOIN chi_tiet_muon ctm ON ctm.phieu_muon_id = pm.id
    $wPm
    GROUP BY ph.id, ph.ma_phong, ph.ten_phong
    ORDER BY so_phieu DESC, so_luot_tb DESC
    LIMIT 5", $tPm, $pPm);

// =========================================================================
// III. ĐIỀU CHUYỂN, KIỂM KÊ VÀ SỰ CỐ TRONG KỲ
// =========================================================================
$wDc = ' WHERE dc.thoi_gian_dieu_chuyen BETWEEN ? AND ?';
$tDc = 'ss';
$pDc = [$tuLuc, $denLuc];
if ($phongTrucId !== null) {
    $wDc .= ' AND EXISTS (SELECT 1 FROM chi_tiet_dieu_chuyen ctdc JOIN tai_san ts ON ctdc.tai_san_id = ts.id WHERE ctdc.dieu_chuyen_id = dc.id AND ts.phong_truc_id = ?)';
    $tDc .= 'i';
    $pDc[] = $phongTrucId;
}
$thongKeDc = $truyVanMotDong($db, "SELECT
        COUNT(DISTINCT dc.id) AS so_phieu,
        (SELECT COUNT(*) FROM chi_tiet_dieu_chuyen ctdc2 WHERE ctdc2.dieu_chuyen_id IN (SELECT dc2.id FROM phieu_dieu_chuyen dc2 WHERE dc2.thoi_gian_dieu_chuyen BETWEEN ? AND ?)) AS so_tb_all
    FROM phieu_dieu_chuyen dc $wDc", 'ss' . $tDc, array_merge([$tuLuc, $denLuc], $pDc));

$wDcTb = ' WHERE dc.thoi_gian_dieu_chuyen BETWEEN ? AND ?';
$tDcTb = 'ss';
$pDcTb = [$tuLuc, $denLuc];
if ($phongTrucId !== null) {
    $wDcTb .= ' AND ts.phong_truc_id = ?';
    $tDcTb .= 'i';
    $pDcTb[] = $phongTrucId;
}
$soTbDcRow = $truyVanMotDong($db, "SELECT COUNT(*) AS so_tb
    FROM chi_tiet_dieu_chuyen ctdc
    JOIN phieu_dieu_chuyen dc ON ctdc.dieu_chuyen_id = dc.id
    JOIN tai_san ts ON ctdc.tai_san_id = ts.id
    $wDcTb", $tDcTb, $pDcTb);

$wKk = ' WHERE dk.thoi_gian_bat_dau BETWEEN ? AND ?';
$tKk = 'ss';
$pKk = [$tuLuc, $denLuc];
if ($phongTrucId !== null) {
    $wKk .= ' AND dk.phong_truc_id = ?';
    $tKk .= 'i';
    $pKk[] = $phongTrucId;
}
$thongKeKk = $truyVanMotDong($db, "SELECT
        COUNT(*) AS tong_dot,
        SUM(CASE WHEN dk.trang_thai = 'HOAN_TAT' THEN 1 ELSE 0 END) AS hoan_tat,
        SUM(CASE WHEN dk.trang_thai = 'DANG_KIEM_KE' THEN 1 ELSE 0 END) AS dang_mo,
        SUM(CASE WHEN dk.trang_thai = 'DA_HUY' THEN 1 ELSE 0 END) AS da_huy
    FROM dot_kiem_ke dk $wKk", $tKk, $pKk);

$wSc = ' WHERE sc.thoi_gian_phat_hien BETWEEN ? AND ?';
$tSc = 'ss';
$pSc = [$tuLuc, $denLuc];
if ($phongTrucId !== null) {
    $wSc .= ' AND ts.phong_truc_id = ?';
    $tSc .= 'i';
    $pSc[] = $phongTrucId;
}
$thongKeSc = $truyVanMotDong($db, "SELECT
        COUNT(*) AS tong_sc,
        SUM(CASE WHEN sc.loai_su_co = 'HU_HONG' THEN 1 ELSE 0 END) AS hu_hong,
        SUM(CASE WHEN sc.loai_su_co = 'MAT' THEN 1 ELSE 0 END) AS mat,
        SUM(CASE WHEN sc.loai_su_co = 'SAI_VI_TRI' THEN 1 ELSE 0 END) AS sai_vi_tri,
        SUM(CASE WHEN sc.trang_thai = 'CHUA_XU_LY' THEN 1 ELSE 0 END) AS chua_xu_ly,
        SUM(CASE WHEN sc.trang_thai = 'DANG_XU_LY' THEN 1 ELSE 0 END) AS dang_xu_ly,
        SUM(CASE WHEN sc.trang_thai = 'DA_XU_LY' THEN 1 ELSE 0 END) AS da_xu_ly
    FROM su_co_tai_san sc
    JOIN tai_san ts ON sc.tai_san_id = ts.id
    $wSc", $tSc, $pSc);

$danhSachScTrongKy = $truyVanNhieuDong($db, "SELECT
        sc.ma_su_co, sc.loai_su_co, sc.trang_thai, sc.mo_ta, sc.thoi_gian_phat_hien,
        ts.ma_tai_san, ts.ten_tai_san
    FROM su_co_tai_san sc
    JOIN tai_san ts ON sc.tai_san_id = ts.id
    $wSc
    ORDER BY sc.thoi_gian_phat_hien DESC
    LIMIT 20", $tSc, $pSc);

// Tổng hợp dữ liệu báo cáo
$baoCao = [
    'ky'               => $kyBaoCao,
    'ten_ky'           => $tenKyBaoCao,
    'ma_so_ky'         => $maSoKy,
    'tu_ngay'          => $tuNgayHienThi,
    'den_ngay'         => $denNgayHienThi,
    'ngay_lap_str'     => sprintf('ngày %02d tháng %02d năm %04d', (int)$now->format('d'), (int)$now->format('m'), (int)$now->format('Y')),
    'don_vi'           => $tenDonViBaoCao,
    'ma_don_vi'        => $maDonViBaoCao,
    'nguoi_lap'        => (string)($nguoiDung['ho_ten'] ?? 'Cán bộ lập báo cáo'),
    'hien_trang_ts'    => $hienTrangTs,
    'co_cau_loai'      => $coCauLoaiTs,
    'muon_tra'         => $thongKeMuon,
    'tong_luot_tb'     => $tongLuotThietBi,
    'top_phong'        => $topPhongMuon,
    'dieu_chuyen'      => [
        'so_phieu' => (int)($thongKeDc['so_phieu'] ?? 0),
        'so_tb'    => (int)($soTbDcRow['so_tb'] ?? 0),
    ],
    'kiem_ke'          => $thongKeKk,
    'su_co'            => $thongKeSc,
    'ds_su_co'         => $danhSachScTrongKy,
];

// Xuất trực tiếp sang Microsoft Word (.doc) nếu có tham số ?xuat=word
if (trim((string)($_GET['xuat'] ?? '')) === 'word') {
    $tenTep = 'Bao-cao-thong-ke-' . $maSoKy . '.doc';
    header('Content-Type: application/msword; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $tenTep . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $cheDoXuatWord = true;
    require dirname(__DIR__) . '/app/views/thong-ke/bao-cao.php';
    exit;
}

$cheDoXuatWord = false;
$tieuDeTrang = 'Báo cáo thống kê ' . mb_strtolower($tenKyBaoCao, 'UTF-8');
require dirname(__DIR__) . '/app/views/thong-ke/bao-cao.php';
