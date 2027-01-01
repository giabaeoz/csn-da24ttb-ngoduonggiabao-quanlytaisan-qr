<?php

/**
 * Thẻ số liệu, biểu đồ và bảng so sánh dành cho Quản lý và Quản trị trên trang Tra cứu, thống kê.
 * Dữ liệu dựng ở thong-ke-vai-tro-service.php, vẽ bằng assets/js/bieu-do-vai-tro.js.
 */

declare(strict_types=1);

if (!defined('APP_KHOI_DONG')) {
    http_response_code(403);
    exit;
}

/**
 * @var list<array{so: string, nhan: string, mau: string, icon: string}> $theVaiTro
 * @var list<array<string, mixed>> $bieuDoVaiTro
 */
?>
<div class="row g-3 mb-4">
    <?php foreach ($theVaiTro as $the): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="the-kpi-pha-mau h-100 the-kpi-<?= e($the['mau']) ?>">
                <div class="bieu-tuong-chinh"><?= icon($the['icon']) ?></div>
                <div>
                    <div class="so-lieu"><?= e($the['so']) ?></div>
                    <div class="nhan-so-lieu"><?= e($the['nhan']) ?></div>
                </div>
                <div class="bieu-tuong-mo-bg" aria-hidden="true"><?= icon($the['icon']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<div class="row g-3 mb-4">
    <?php foreach ($bieuDoVaiTro as $bd): ?>
        <?php if ($bd['kieu'] === 'bang'): ?>
            <?php $demO = count($bd['dau_cot']) > 6 ? 'px-1' : 'px-2'; ?>
            <div class="<?= e($bd['cot']) ?>">
                <div class="card h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-2">
                            <?= icon($bd['icon'], 'bieu-tuong-sm text-primary flex-shrink-0') ?>
                            <h2 class="tieu-de-khoi mb-0"><?= e($bd['tieu_de']) ?></h2>
                        </div>
                        <div class="mo-ta-phu chu-nho-11 mb-3"><?= e($bd['mo_ta']) ?></div>
                        <div class="table-responsive">
                            <table class="bang-du-lieu mb-0" style="min-width: 0;">
                                <thead>
                                    <tr>
                                        <?php foreach ($bd['dau_cot'] as $i => $ten): ?>
                                            <th class="<?= $demO ?> <?= $i > 0 ? 'text-end' : '' ?>"><?= e($ten) ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bd['dong'] as $dong): ?>
                                        <tr>
                                            <?php foreach ($dong as $i => $o): ?>
                                                <td class="<?= $demO ?> <?= $i > 0 ? 'text-end text-nowrap' : 'fw-semibold text-nowrap' ?>" style="min-width: 0;"><?= e((string)$o) ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php continue; ?>
        <?php endif; ?>
        <?php
        $tongBd = array_sum(array_map(static fn(array $c): int => (int)array_sum($c['du_lieu']), $bd['chuoi']));
        $laTron = $bd['kieu'] === 'tron';
        // Biểu đồ tròn chú thích theo lát, các loại khác chú thích theo chuỗi
        $chuThich = [];
        if ($laTron) {
            foreach ($bd['nhan'] as $i => $nhan) {
                $chuThich[] = [$nhan, $bd['chuoi'][0]['mau'][$i], $bd['chuoi'][0]['du_lieu'][$i]];
            }
        } elseif (count($bd['chuoi']) > 1) {
            foreach ($bd['chuoi'] as $c) {
                $chuThich[] = [$c['ten'], $c['mau'], array_sum($c['du_lieu'])];
            }
        }
        ?>
        <div class="<?= e($bd['cot']) ?>">
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-center gap-2">
                        <?= icon($bd['icon'], 'bieu-tuong-sm text-primary flex-shrink-0') ?>
                        <h2 class="tieu-de-khoi mb-0"><?= e($bd['tieu_de']) ?></h2>
                    </div>
                    <div class="mo-ta-phu chu-nho-11 mb-2"><?= e($bd['mo_ta']) ?></div>
                    <?php if ($tongBd > 0): ?>
                        <?php if ($laTron): ?>
                            <div class="khung-bieu-do-tron my-auto">
                                <canvas id="<?= e($bd['id']) ?>" role="img" aria-label="<?= e($bd['tieu_de']) ?>"></canvas>
                                <div class="tam-bieu-do-tron">
                                    <div class="tk-bd-ty-le-giua"><?= dinh_dang_phan_tram(round($bd['chuoi'][0]['du_lieu'][0] / $tongBd * 100, 1)) ?></div>
                                    <div class="mo-ta-phu"><?= e($bd['giua']) ?></div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="khung-bieu-do-220 flex-grow-1" <?= $bd['kieu'] === 'ngang' ? 'style="min-height: ' . (count($bd['nhan']) * 42 + 40) . 'px;"' : '' ?>>
                                <canvas id="<?= e($bd['id']) ?>" role="img" aria-label="<?= e($bd['tieu_de']) ?>"></canvas>
                            </div>
                        <?php endif; ?>
                        <?php if ($chuThich): ?>
                            <div class="d-flex flex-wrap gap-3 small mt-3 text-dark">
                                <?php foreach ($chuThich as [$ten, $mau, $so]): ?>
                                    <span class="d-flex align-items-center gap-1">
                                        <span style="display:inline-block; width:10px; height:10px; border-radius:2px; background-color:<?= e($mau) ?>;"></span>
                                        <?= e($ten) ?> <strong><?= (int)$so ?></strong>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="tk-bd-trong flex-grow-1"><?= e($bd['trong']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<script id="duLieuBieuDoVaiTro" type="application/json"><?= json_encode(array_values(array_filter($bieuDoVaiTro, static fn(array $bd): bool => $bd['kieu'] !== 'bang')), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
