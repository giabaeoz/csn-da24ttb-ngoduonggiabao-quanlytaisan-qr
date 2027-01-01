<?php
/**
 * Dịch vụ xử lý nghiệp vụ Danh mục (Phòng trực, Phòng học, Loại tài sản).
 * Cung cấp các thao tác truy vấn, thêm, sửa, đổi trạng thái và kiểm tra ràng buộc trước khi xóa.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

// =====================================================================
// 1. NGHIỆP VỤ PHÒNG TRỰC (phong_truc)
// =====================================================================

/**
 * Lấy danh sách tất cả các phòng trực thiết bị.
 *
 * @param bool $chiHoatDong Nếu true chỉ lấy các phòng đang hoạt động (dang_hoat_dong = 1)
 * @return array Danh sách phòng trực kèm số lượng nhân viên và tài sản trực thuộc
 */
function phong_truc_danh_sach(bool $chiHoatDong = false): array {
    $db = db();
    $sql = "SELECT pt.*,
                   (SELECT COUNT(*) FROM nhan_vien nv WHERE nv.phong_truc_id = pt.id) AS so_nhan_vien,
                   (SELECT COUNT(*) FROM tai_san ts WHERE ts.phong_truc_id = pt.id) AS so_tai_san
            FROM phong_truc pt";
    if ($chiHoatDong) {
        $sql .= " WHERE pt.dang_hoat_dong = 1";
    }
    $sql .= " ORDER BY pt.ma_phong_truc ASC";

    $res = $db->query($sql);
    return $res->fetch_all(MYSQLI_ASSOC);
}

/**
 * Tìm phòng trực theo ID.
 */
function phong_truc_tim_theo_id(int $id): ?array {
    $db = db();
    $stmt = $db->prepare("SELECT * FROM phong_truc WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Thêm mới hoặc cập nhật thông tin phòng trực.
 *
 * @param array $duLieu Mảng dữ liệu: ma_phong_truc, ten_phong_truc, vi_tri, dang_hoat_dong
 * @param int|null $id ID nếu là cập nhật, null nếu là thêm mới
 * @return array Kết quả ['thanh_cong' => bool, 'loi' => string, 'id' => int]
 */
function phong_truc_luu(array $duLieu, ?int $id = null): array {
    $db = db();

    $ma = strtoupper(trim((string)($duLieu['ma_phong_truc'] ?? '')));
    $ten = trim((string)($duLieu['ten_phong_truc'] ?? ''));
    $viTri = trim((string)($duLieu['vi_tri'] ?? ''));
    $dangHoatDong = isset($duLieu['dang_hoat_dong']) ? (int)$duLieu['dang_hoat_dong'] : 1;
    $dangHoatDong = in_array($dangHoatDong, [0, 1], true) ? $dangHoatDong : 1;

    if ($ma === '') {
        return ['thanh_cong' => false, 'loi' => 'Mã phòng trực không được để trống.', 'id' => 0];
    }
    if ($ten === '') {
        return ['thanh_cong' => false, 'loi' => 'Tên phòng trực không được để trống.', 'id' => 0];
    }

    // Kiểm tra trùng mã phòng trực
    if ($id === null) {
        $checkStmt = $db->prepare("SELECT id FROM phong_truc WHERE ma_phong_truc = ? LIMIT 1");
        $checkStmt->bind_param('s', $ma);
    } else {
        $checkStmt = $db->prepare("SELECT id FROM phong_truc WHERE ma_phong_truc = ? AND id <> ? LIMIT 1");
        $checkStmt->bind_param('si', $ma, $id);
    }
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $checkStmt->close();
        return ['thanh_cong' => false, 'loi' => "Mã phòng trực '$ma' đã tồn tại trong hệ thống.", 'id' => 0];
    }
    $checkStmt->close();

    if ($id === null) {
        $stmt = $db->prepare("INSERT INTO phong_truc (ma_phong_truc, ten_phong_truc, vi_tri, dang_hoat_dong) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('sssi', $ma, $ten, $viTri, $dangHoatDong);
        $stmt->execute();
        $moiId = (int)$db->insert_id;
        $stmt->close();
        return ['thanh_cong' => true, 'loi' => '', 'id' => $moiId];
    } else {
        $stmt = $db->prepare("UPDATE phong_truc SET ma_phong_truc = ?, ten_phong_truc = ?, vi_tri = ?, dang_hoat_dong = ? WHERE id = ?");
        $stmt->bind_param('sssii', $ma, $ten, $viTri, $dangHoatDong, $id);
        $stmt->execute();
        $stmt->close();
        return ['thanh_cong' => true, 'loi' => '', 'id' => $id];
    }
}

/**
 * Xóa phòng trực nếu chưa có dữ liệu phụ thuộc (nhân viên hoặc tài sản).
 */
function phong_truc_xoa(int $id): array {
    $db = db();

    // 1. Kiểm tra ràng buộc nhân viên
    $checkNv = $db->prepare("SELECT COUNT(*) FROM nhan_vien WHERE phong_truc_id = ?");
    $checkNv->bind_param('i', $id);
    $checkNv->execute();
    $soNv = (int)$checkNv->get_result()->fetch_row()[0];
    $checkNv->close();
    if ($soNv > 0) {
        return ['thanh_cong' => false, 'loi' => "Không thể xóa phòng trực này vì đang có $soNv tài khoản cán bộ trực thuộc. Vui lòng chuyển cán bộ sang phòng khác trước."];
    }

    // 2. Kiểm tra ràng buộc tài sản
    $checkTs = $db->prepare("SELECT COUNT(*) FROM tai_san WHERE phong_truc_id = ?");
    $checkTs->bind_param('i', $id);
    $checkTs->execute();
    $soTs = (int)$checkTs->get_result()->fetch_row()[0];
    $checkTs->close();
    if ($soTs > 0) {
        return ['thanh_cong' => false, 'loi' => "Không thể xóa phòng trực này vì đang quản lý $soTs tài sản. Bạn có thể chọn tắt hoạt động thay vì xóa."];
    }

    // 3. Kiểm tra lịch sử phiếu mượn và đợt kiểm kê
    $checkLs = $db->prepare("SELECT (SELECT COUNT(*) FROM phieu_muon WHERE phong_truc_id = ?) + (SELECT COUNT(*) FROM dot_kiem_ke WHERE phong_truc_id = ?)");
    $checkLs->bind_param('ii', $id, $id);
    $checkLs->execute();
    $soLs = (int)$checkLs->get_result()->fetch_row()[0];
    $checkLs->close();
    if ($soLs > 0) {
        return ['thanh_cong' => false, 'loi' => "Không thể xóa phòng trực này vì đã có $soLs phiếu mượn hoặc đợt kiểm kê trong lịch sử. Bạn có thể chọn tắt hoạt động thay vì xóa."];
    }

    $stmt = $db->prepare("DELETE FROM phong_truc WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    return ['thanh_cong' => true, 'loi' => ''];
}

/**
 * Bật/tắt trạng thái hoạt động của phòng trực.
 */
function phong_truc_doi_trang_thai(int $id): bool {
    $db = db();
    $stmt = $db->prepare("UPDATE phong_truc SET dang_hoat_dong = 1 - dang_hoat_dong WHERE id = ?");
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}


// =====================================================================
// 2. NGHIỆP VỤ PHÒNG HỌC (phong_hoc)
// =====================================================================

/**
 * Quy ước ngầm phạm vi tòa nhà do từng phòng trực quản lý.
 *
 * @return array<string, list<string>>
 */
function phong_truc_quy_uoc_toa_nha(): array {
    return [
        'D6' => ['D3', 'D6', 'D7', 'B7', 'B8', 'B9'],
        'B2' => ['B1', 'B2', 'B3', 'A1', 'A2'],
        'E'  => ['E1', 'E2'],
    ];
}

/**
 * Lấy danh sách tiền tố tòa nhà thuộc phạm vi quản lý của một phòng trực.
 * Trả về mảng rỗng nếu không giới hạn phạm vi.
 *
 * @return list<string>
 */
function phong_truc_danh_sach_toa_nha(?int $phongTrucId = null, ?string $maPhongTruc = null): array {
    $ma = strtoupper(trim((string)($maPhongTruc ?? '')));

    if ($ma === '' && $phongTrucId !== null && $phongTrucId > 0) {
        static $cacheMaPhongTruc = null;
        if ($cacheMaPhongTruc === null) {
            $cacheMaPhongTruc = [];
            $res = db()->query("SELECT id, ma_phong_truc FROM phong_truc");
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $cacheMaPhongTruc[(int)$row['id']] = strtoupper(trim((string)$row['ma_phong_truc']));
                }
            }
        }
        $ma = $cacheMaPhongTruc[$phongTrucId] ?? '';
    }

    if ($ma === '') {
        return [];
    }

    $quyUoc = phong_truc_quy_uoc_toa_nha();
    return $quyUoc[$ma] ?? [];
}

/**
 * Kiểm tra một phòng học có nằm trong phạm vi quản lý của phòng trực hay không.
 *
 * @param array<string, mixed> $phongHoc
 */
function phong_hoc_thuoc_phong_truc(array $phongHoc, ?int $phongTrucId): bool {
    if ($phongTrucId === null || $phongTrucId <= 0) {
        return true;
    }

    $dsToaNha = phong_truc_danh_sach_toa_nha($phongTrucId);
    if (empty($dsToaNha)) {
        return true;
    }

    $maPhong = strtoupper(trim((string)($phongHoc['ma_phong'] ?? '')));
    $toaNha = strtoupper(trim((string)($phongHoc['toa_nha'] ?? '')));

    foreach ($dsToaNha as $tienTo) {
        if ($maPhong !== '' && str_starts_with($maPhong, $tienTo)) {
            return true;
        }
        if ($toaNha !== '' && str_starts_with($toaNha, $tienTo)) {
            return true;
        }
    }

    return false;
}

/**
 * Kiểm tra nhanh theo ID phòng học có thuộc phạm vi quản lý của phòng trực hay không.
 */
function phong_hoc_kiem_tra_pham_vi_phong_truc(int $phongHocId, ?int $phongTrucId): bool {
    if ($phongTrucId === null || $phongTrucId <= 0 || $phongHocId <= 0) {
        return true;
    }
    $ph = phong_hoc_tim_theo_id($phongHocId);
    if ($ph === null) {
        return false;
    }
    return phong_hoc_thuoc_phong_truc($ph, $phongTrucId);
}

/**
 * Lấy danh sách phòng học, hỗ trợ tìm kiếm, lọc hoạt động và lọc theo phạm vi phòng trực.
 *
 * @param bool $chiHoatDong
 * @param string|null $tuKhoa Từ khóa tìm kiếm theo mã hoặc tên phòng
 * @param int|null $phongTrucId Phạm vi phòng trực quản lý (null = tất cả)
 * @return array
 */
function phong_hoc_danh_sach(bool $chiHoatDong = false, ?string $tuKhoa = null, ?int $phongTrucId = null): array {
    $db = db();
    $sql = "SELECT ph.*,
                   (SELECT COUNT(*) FROM tai_san ts WHERE ts.phong_hoc_hien_tai_id = ph.id) AS so_tai_san_hien_tai,
                   (SELECT COUNT(*) FROM tai_san ts WHERE ts.phong_hoc_phu_hop_id = ph.id) AS so_tai_san_gan_nhan
            FROM phong_hoc ph WHERE 1=1";

    $params = [];
    $types = '';

    if ($chiHoatDong) {
        $sql .= " AND ph.dang_hoat_dong = 1";
    }

    if ($tuKhoa !== null && trim($tuKhoa) !== '') {
        $sql .= " AND (ph.ma_phong LIKE ? OR ph.ten_phong LIKE ? OR ph.toa_nha LIKE ?)";
        $like = '%' . trim($tuKhoa) . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= 'sss';
    }

    $sql .= " ORDER BY ph.toa_nha ASC, ph.tang ASC, ph.ma_phong ASC";

    if (!empty($params)) {
        $stmt = $db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $rows = $db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    if ($phongTrucId !== null && $phongTrucId > 0) {
        $rows = array_values(array_filter(
            $rows,
            static fn(array $row): bool => phong_hoc_thuoc_phong_truc($row, $phongTrucId)
        ));
    }

    return $rows;
}

/**
 * Lấy danh sách tất cả các phòng học đang hoạt động (có thể giới hạn theo phòng trực).
 *
 * @param int|null $phongTrucId
 * @return array
 */
function phong_hoc_danh_sach_tat_ca(?int $phongTrucId = null): array {
    return phong_hoc_danh_sach(true, null, $phongTrucId);
}

/**
 * Tìm phòng học theo ID.
 */
function phong_hoc_tim_theo_id(int $id): ?array {
    $db = db();
    $stmt = $db->prepare("SELECT * FROM phong_hoc WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Thêm mới hoặc cập nhật thông tin phòng học kèm cấu hình thiết bị cố định (hãng/model).
 *
 * @param array $duLieu
 * @param int|null $id
 * @return array
 */
function phong_hoc_luu(array $duLieu, ?int $id = null): array {
    $db = db();

    $ma = strtoupper(trim((string)($duLieu['ma_phong'] ?? '')));
    $ten = trim((string)($duLieu['ten_phong'] ?? ''));
    $toaNha = trim((string)($duLieu['toa_nha'] ?? ''));
    $tang = trim((string)($duLieu['tang'] ?? ''));
    $dangHoatDong = isset($duLieu['dang_hoat_dong']) ? (int)$duLieu['dang_hoat_dong'] : 1;
    $dangHoatDong = in_array($dangHoatDong, [0, 1], true) ? $dangHoatDong : 1;

    // Xử lý danh sách thiết bị cố định dạng JSON
    // Thiết bị cố định được gửi lên dưới dạng mảng các object: [{'ten':..., 'hang':..., 'model':...}]
    $thietBiPhong = null;
    if (isset($duLieu['thiet_bi_phong'])) {
        if (is_array($duLieu['thiet_bi_phong'])) {
            $danhSachTb = [];
            foreach ($duLieu['thiet_bi_phong'] as $tb) {
                if (is_array($tb)) {
                    $tenTb = trim((string)($tb['ten'] ?? ''));
                    $hangTb = trim((string)($tb['hang'] ?? ''));
                    $modelTb = trim((string)($tb['model'] ?? ''));
                    if ($tenTb !== '' || $hangTb !== '') {
                        $danhSachTb[] = [
                            'ten'   => $tenTb,
                            'hang'  => $hangTb,
                            'model' => $modelTb,
                        ];
                    }
                }
            }
            $thietBiPhong = !empty($danhSachTb) ? json_encode($danhSachTb, JSON_UNESCAPED_UNICODE) : null;
        } elseif (is_string($duLieu['thiet_bi_phong']) && trim($duLieu['thiet_bi_phong']) !== '') {
            $jsonParsed = json_decode($duLieu['thiet_bi_phong'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($jsonParsed)) {
                $thietBiPhong = json_encode($jsonParsed, JSON_UNESCAPED_UNICODE);
            }
        }
    }

    if ($ma === '') {
        return ['thanh_cong' => false, 'loi' => 'Mã phòng học không được để trống.', 'id' => 0];
    }
    if ($ten === '') {
        return ['thanh_cong' => false, 'loi' => 'Tên phòng học không được để trống.', 'id' => 0];
    }

    // Kiểm tra trùng mã phòng
    if ($id === null) {
        $checkStmt = $db->prepare("SELECT id FROM phong_hoc WHERE ma_phong = ? LIMIT 1");
        $checkStmt->bind_param('s', $ma);
    } else {
        $checkStmt = $db->prepare("SELECT id FROM phong_hoc WHERE ma_phong = ? AND id <> ? LIMIT 1");
        $checkStmt->bind_param('si', $ma, $id);
    }
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $checkStmt->close();
        return ['thanh_cong' => false, 'loi' => "Mã phòng học '$ma' đã tồn tại trong hệ thống.", 'id' => 0];
    }
    $checkStmt->close();

    if ($id === null) {
        $stmt = $db->prepare("INSERT INTO phong_hoc (ma_phong, ten_phong, toa_nha, tang, thiet_bi_phong, dang_hoat_dong) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssssi', $ma, $ten, $toaNha, $tang, $thietBiPhong, $dangHoatDong);
        $stmt->execute();
        $moiId = (int)$db->insert_id;
        $stmt->close();
        return ['thanh_cong' => true, 'loi' => '', 'id' => $moiId];
    } else {
        $stmt = $db->prepare("UPDATE phong_hoc SET ma_phong = ?, ten_phong = ?, toa_nha = ?, tang = ?, thiet_bi_phong = ?, dang_hoat_dong = ? WHERE id = ?");
        $stmt->bind_param('sssssii', $ma, $ten, $toaNha, $tang, $thietBiPhong, $dangHoatDong, $id);
        $stmt->execute();
        $stmt->close();
        return ['thanh_cong' => true, 'loi' => '', 'id' => $id];
    }
}

/**
 * Xóa phòng học nếu chưa có tài sản hoặc lịch sử phiếu mượn liên kết.
 */
function phong_hoc_xoa(int $id): array {
    $db = db();

    // 1. Kiểm tra tài sản đang ở tại phòng
    $checkTs = $db->prepare("SELECT COUNT(*) FROM tai_san WHERE phong_hoc_hien_tai_id = ? OR phong_hoc_phu_hop_id = ?");
    $checkTs->bind_param('ii', $id, $id);
    $checkTs->execute();
    $soTs = (int)$checkTs->get_result()->fetch_row()[0];
    $checkTs->close();
    if ($soTs > 0) {
        return ['thanh_cong' => false, 'loi' => "Không thể xóa phòng học này vì đang liên kết với $soTs tài sản. Bạn có thể chọn tắt hoạt động để tạm ẩn."];
    }

    // 2. Kiểm tra lịch sử mượn trả
    $checkPm = $db->prepare("SELECT COUNT(*) FROM phieu_muon WHERE phong_hoc_id = ?");
    $checkPm->bind_param('i', $id);
    $checkPm->execute();
    $soPm = (int)$checkPm->get_result()->fetch_row()[0];
    $checkPm->close();
    if ($soPm > 0) {
        return ['thanh_cong' => false, 'loi' => "Không thể xóa phòng học này vì đã có $soPm giao dịch mượn tài sản trong lịch sử truy vết."];
    }

    // 3. Kiểm tra lịch sử điều chuyển và kiểm kê
    $checkLs = $db->prepare("SELECT (SELECT COUNT(*) FROM phieu_dieu_chuyen WHERE phong_hoc_di_id = ? OR phong_hoc_den_id = ?)
                                  + (SELECT COUNT(*) FROM chi_tiet_kiem_ke WHERE phong_hoc_so_sach_id = ? OR phong_hoc_thuc_te_id = ?)");
    $checkLs->bind_param('iiii', $id, $id, $id, $id);
    $checkLs->execute();
    $soLs = (int)$checkLs->get_result()->fetch_row()[0];
    $checkLs->close();
    if ($soLs > 0) {
        return ['thanh_cong' => false, 'loi' => "Không thể xóa phòng học này vì đã có $soLs bản ghi điều chuyển hoặc kiểm kê trong lịch sử. Bạn có thể chọn tắt hoạt động để tạm ẩn."];
    }

    $stmt = $db->prepare("DELETE FROM phong_hoc WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    return ['thanh_cong' => true, 'loi' => ''];
}

/**
 * Bật/tắt trạng thái hoạt động của phòng học.
 */
function phong_hoc_doi_trang_thai(int $id): bool {
    $db = db();
    $stmt = $db->prepare("UPDATE phong_hoc SET dang_hoat_dong = 1 - dang_hoat_dong WHERE id = ?");
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/**
 * Tìm phòng học theo ID/mã/tên hoặc tự động tạo mới lưu vào hệ thống nếu chưa tồn tại.
 *
 * @param string $nhap Chuỗi người dùng nhập hoặc chọn (ví dụ: "B31.101", "C71.102 (Phòng học)", "D6.302")
 * @return int ID phòng học trong CSDL (0 nếu chuỗi rỗng)
 */
function phong_hoc_tim_hoac_tao_nhanh(string $nhap): int {
    $db = db();
    $nhap = trim($nhap);
    if ($nhap === '') {
        return 0;
    }

    // 1. Nếu là số nguyên ID có sẵn
    if (ctype_digit($nhap)) {
        $idSo = (int)$nhap;
        $ph = phong_hoc_tim_theo_id($idSo);
        if ($ph !== null) {
            if ((int)$ph['dang_hoat_dong'] !== 1) {
                $db->query("UPDATE phong_hoc SET dang_hoat_dong = 1 WHERE id = " . $idSo);
            }
            return $idSo;
        }
    }

    // Tách mã phòng nếu chuỗi có dạng "B31.101 (Phòng học...)" hoặc "B31.101 - Phòng học..."
    $maThuan = trim(preg_split('/[\(\-]/', $nhap)[0] ?? $nhap);
    $maChuan = strtoupper($maThuan !== '' ? $maThuan : $nhap);

    // 2. Tìm theo mã phòng hoặc tên phòng
    $stmt = $db->prepare("SELECT id, dang_hoat_dong FROM phong_hoc WHERE UPPER(ma_phong) = ? OR UPPER(ten_phong) = ? LIMIT 1");
    $nhapUpper = strtoupper($nhap);
    $stmt->bind_param('ss', $maChuan, $nhapUpper);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $idTim = (int)$row['id'];
        if ((int)$row['dang_hoat_dong'] !== 1) {
            $db->query("UPDATE phong_hoc SET dang_hoat_dong = 1 WHERE id = " . $idTim);
        }
        return $idTim;
    }

    // 3. Chưa có trong hệ thống -> Tự động tạo mới và lưu vào bảng phong_hoc
    $toaNha = 'Khu học tập';
    $tang = '1';
    if (preg_match('/^([A-Z0-9]+)[\.\-](\d)(\d{2})$/i', $maChuan, $m)) {
        $toaNha = strtoupper($m[1]);
        $tang = $m[2];
    } elseif (preg_match('/^([A-Z]+\d*)/i', $maChuan, $m)) {
        $toaNha = strtoupper($m[1]);
    }

    $tenPhongMoi = (stripos($nhap, 'phòng') !== false) ? $nhap : ('Phòng học ' . $maChuan);
    $stmtIns = $db->prepare("INSERT INTO phong_hoc (ma_phong, ten_phong, toa_nha, tang, dang_hoat_dong) VALUES (?, ?, ?, ?, 1)");
    $stmtIns->bind_param('ssss', $maChuan, $tenPhongMoi, $toaNha, $tang);
    $stmtIns->execute();
    $moiId = (int)$db->insert_id;
    $stmtIns->close();

    return $moiId;
}


// =====================================================================
// 3. NGHIỆP VỤ LOẠI TÀI SẢN (loai_tai_san)
// =====================================================================

/**
 * Lấy danh sách loại tài sản.
 */
function loai_tai_san_danh_sach(bool $chiHoatDong = false): array {
    $db = db();
    $sql = "SELECT lts.*,
                   (SELECT COUNT(*) FROM tai_san ts WHERE ts.loai_tai_san_id = lts.id) AS so_tai_san
            FROM loai_tai_san lts";
    if ($chiHoatDong) {
        $sql .= " WHERE lts.dang_hoat_dong = 1";
    }
    $sql .= " ORDER BY lts.ma_loai ASC";

    return $db->query($sql)->fetch_all(MYSQLI_ASSOC);
}

/**
 * Tìm loại tài sản theo ID.
 */
function loai_tai_san_tim_theo_id(int $id): ?array {
    $db = db();
    $stmt = $db->prepare("SELECT * FROM loai_tai_san WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Thêm mới hoặc cập nhật loại tài sản.
 */
function loai_tai_san_luu(array $duLieu, ?int $id = null): array {
    $db = db();

    $ma = strtoupper(trim((string)($duLieu['ma_loai'] ?? '')));
    $ten = trim((string)($duLieu['ten_loai'] ?? ''));
    $moTa = trim((string)($duLieu['mo_ta'] ?? ''));
    $dangHoatDong = isset($duLieu['dang_hoat_dong']) ? (int)$duLieu['dang_hoat_dong'] : 1;
    $dangHoatDong = in_array($dangHoatDong, [0, 1], true) ? $dangHoatDong : 1;

    if ($ma === '') {
        return ['thanh_cong' => false, 'loi' => 'Mã loại tài sản không được để trống.', 'id' => 0];
    }
    if ($ten === '') {
        return ['thanh_cong' => false, 'loi' => 'Tên loại tài sản không được để trống.', 'id' => 0];
    }

    // Kiểm tra trùng mã
    if ($id === null) {
        $checkStmt = $db->prepare("SELECT id FROM loai_tai_san WHERE ma_loai = ? LIMIT 1");
        $checkStmt->bind_param('s', $ma);
    } else {
        $checkStmt = $db->prepare("SELECT id FROM loai_tai_san WHERE ma_loai = ? AND id <> ? LIMIT 1");
        $checkStmt->bind_param('si', $ma, $id);
    }
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $checkStmt->close();
        return ['thanh_cong' => false, 'loi' => "Mã loại tài sản '$ma' đã tồn tại trong hệ thống.", 'id' => 0];
    }
    $checkStmt->close();

    if ($id === null) {
        $stmt = $db->prepare("INSERT INTO loai_tai_san (ma_loai, ten_loai, mo_ta, dang_hoat_dong) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('sssi', $ma, $ten, $moTa, $dangHoatDong);
        $stmt->execute();
        $moiId = (int)$db->insert_id;
        $stmt->close();
        return ['thanh_cong' => true, 'loi' => '', 'id' => $moiId];
    } else {
        $stmt = $db->prepare("UPDATE loai_tai_san SET ma_loai = ?, ten_loai = ?, mo_ta = ?, dang_hoat_dong = ? WHERE id = ?");
        $stmt->bind_param('sssii', $ma, $ten, $moTa, $dangHoatDong, $id);
        $stmt->execute();
        $stmt->close();
        return ['thanh_cong' => true, 'loi' => '', 'id' => $id];
    }
}

/**
 * Xóa loại tài sản nếu chưa có tài sản liên kết.
 */
function loai_tai_san_xoa(int $id): array {
    $db = db();

    $check = $db->prepare("SELECT COUNT(*) FROM tai_san WHERE loai_tai_san_id = ?");
    $check->bind_param('i', $id);
    $check->execute();
    $soTs = (int)$check->get_result()->fetch_row()[0];
    $check->close();

    if ($soTs > 0) {
        return ['thanh_cong' => false, 'loi' => "Không thể xóa loại tài sản này vì đang có $soTs thiết bị thuộc nhóm này. Hãy đổi sang Tắt hoạt động."];
    }

    $stmt = $db->prepare("DELETE FROM loai_tai_san WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    return ['thanh_cong' => true, 'loi' => ''];
}

/**
 * Bật/tắt trạng thái hoạt động của loại tài sản.
 */
function loai_tai_san_doi_trang_thai(int $id): bool {
    $db = db();
    $stmt = $db->prepare("UPDATE loai_tai_san SET dang_hoat_dong = 1 - dang_hoat_dong WHERE id = ?");
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/**
 * Tìm nhóm/loại tài sản theo ID/mã/tên hoặc tự động tạo mới lưu vào hệ thống nếu chưa tồn tại.
 *
 * @param string $nhap Chuỗi người dùng nhập hoặc chọn
 * @return int ID loại tài sản trong CSDL (0 nếu chuỗi rỗng)
 */
function loai_tai_san_tim_hoac_tao_nhanh(string $nhap): int {
    $db = db();
    $nhap = trim($nhap);
    if ($nhap === '') {
        return 0;
    }

    if (ctype_digit($nhap)) {
        $idSo = (int)$nhap;
        $loai = loai_tai_san_tim_theo_id($idSo);
        if ($loai !== null) {
            return $idSo;
        }
    }

    // Nếu chuỗi có dạng "Máy chiếu di động (MC)" -> tách tên và mã
    $tenThuan = trim(preg_replace('/\s*\([^)]*\)\s*$/', '', $nhap) ?? $nhap);
    $maTrongNgoac = '';
    if (preg_match('/\(([^)]+)\)\s*$/', $nhap, $m)) {
        $maTrongNgoac = strtoupper(trim($m[1]));
    }

    $stmt = $db->prepare("SELECT id FROM loai_tai_san WHERE UPPER(ma_loai) = ? OR UPPER(ten_loai) = ? OR UPPER(ma_loai) = ? LIMIT 1");
    $nhapUpper = strtoupper($nhap);
    $tenUpper = strtoupper($tenThuan);
    $maTim = $maTrongNgoac !== '' ? $maTrongNgoac : $nhapUpper;
    $stmt->bind_param('sss', $maTim, $tenUpper, $nhapUpper);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        return (int)$row['id'];
    }

    // Chưa có -> Tự sinh mã loại viết tắt và thêm mới vào bảng loai_tai_san
    $maMoi = $maTrongNgoac !== '' ? $maTrongNgoac : (function_exists('tai_san_viet_tat_ten') ? tai_san_viet_tat_ten($tenThuan) : 'LTS');
    $checkMa = $db->prepare("SELECT id FROM loai_tai_san WHERE ma_loai = ? LIMIT 1");
    $checkMa->bind_param('s', $maMoi);
    $checkMa->execute();
    if ($checkMa->get_result()->num_rows > 0) {
        $maMoi .= rand(10, 99);
    }
    $checkMa->close();

    $tenLuu = $tenThuan !== '' ? $tenThuan : $nhap;
    $moTaLuu = 'Nhóm thiết bị ' . $tenLuu;
    $stmtIns = $db->prepare("INSERT INTO loai_tai_san (ma_loai, ten_loai, mo_ta, dang_hoat_dong) VALUES (?, ?, ?, 1)");
    $stmtIns->bind_param('sss', $maMoi, $tenLuu, $moTaLuu);
    $stmtIns->execute();
    $moiId = (int)$db->insert_id;
    $stmtIns->close();

    return $moiId;
}
