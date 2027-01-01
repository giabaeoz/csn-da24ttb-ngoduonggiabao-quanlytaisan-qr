/**
 * Vẽ biểu đồ theo vai trò (Quản lý, Quản trị) trên trang Tra cứu, thống kê.
 * Cấu hình từng biểu đồ nằm trong thẻ JSON #duLieuBieuDoVaiTro.
 */
'use strict';

document.addEventListener('DOMContentLoaded', function () {
    const elDuLieu = document.getElementById('duLieuBieuDoVaiTro');
    if (typeof Chart === 'undefined' || !elDuLieu) return;

    const PHONG_CHU = '"Be Vietnam Pro", system-ui, sans-serif';
    const MAU_CHU = '#0F2747';
    const MAU_TRUC = '#5B6676';
    const MAU_LUOI = '#E4EEFC';
    const giamChuyenDong = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Ghi tổng ở đầu mỗi cột (cột chồng) hoặc giá trị của từng cột (cột đơn, cột nhóm)
    const soDauCot = {
        id: 'soDauCotVaiTro',
        afterDatasetsDraw(chart, suKien, tuyChon) {
            const ngang = tuyChon.ngang;
            const ctx = chart.ctx;
            const ghi = function (so, x, y) {
                if (so > 0) ctx.fillText(so, ngang ? x + 6 : x, ngang ? y : y - 4);
            };
            ctx.save();
            ctx.font = '600 12px ' + PHONG_CHU;
            ctx.fillStyle = MAU_CHU;
            ctx.textAlign = ngang ? 'left' : 'center';
            ctx.textBaseline = ngang ? 'middle' : 'bottom';
            const chuoi = chart.data.datasets;
            if (tuyChon.chong) {
                chart.data.labels.forEach(function (nhan, i) {
                    const tong = chuoi.reduce((t, c) => t + c.data[i], 0);
                    const cot = chart.getDatasetMeta(0).data[i];
                    if (ngang) ghi(tong, chart.scales.x.getPixelForValue(tong), cot.y);
                    else ghi(tong, cot.x, chart.scales.y.getPixelForValue(tong));
                });
            } else {
                chuoi.forEach((c, k) => chart.getDatasetMeta(k).data.forEach((cot, i) => ghi(c.data[i], cot.x, cot.y)));
            }
            ctx.restore();
        }
    };

    // Tên dài trên trục dọc được ngắt thành nhiều dòng, khung càng hẹp dòng càng ngắn
    function ngatDong(nhan, toiDa) {
        const dong = [''];
        nhan.split(' ').forEach(function (tu) {
            const cuoi = dong.length - 1;
            if (dong[cuoi] && (dong[cuoi] + ' ' + tu).length > toiDa) dong.push(tu);
            else dong[cuoi] = (dong[cuoi] + ' ' + tu).trim();
        });
        return dong;
    }

    function taoCauHinh(bd, beRong) {
        const tron = bd.kieu === 'tron';
        const ngang = bd.kieu === 'ngang';

        const datasets = bd.chuoi.map(function (c) {
            const chung = { label: c.ten, data: c.du_lieu, backgroundColor: c.mau };
            if (tron) return Object.assign(chung, { borderWidth: 2, borderColor: '#FFFFFF' });
            return Object.assign(chung, {
                borderRadius: 4, maxBarThickness: 26,
                // Khe trắng giữa các đoạn chồng để dễ phân biệt
                borderColor: '#FFFFFF', borderSkipped: false,
                borderWidth: bd.chong ? (ngang ? { right: 1 } : { top: 1 }) : 0
            });
        });

        const plugins = {
            legend: { display: false },
            tooltip: { backgroundColor: MAU_CHU, padding: 8, cornerRadius: 6 }
        };
        const options = {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: giamChuyenDong ? 0 : 350 },
            plugins: plugins
        };

        if (tron) {
            options.cutout = '70%';
            return { type: 'doughnut', data: { labels: bd.nhan, datasets: datasets }, options: options };
        }

        const trucSo = {
            beginAtZero: true, stacked: bd.chong, grid: { color: MAU_LUOI },
            ticks: { precision: 0, maxTicksLimit: 6, color: MAU_TRUC, font: { family: PHONG_CHU } }
        };
        const trucNhan = {
            stacked: bd.chong, grid: { display: false },
            ticks: { autoSkip: !ngang, color: MAU_TRUC, font: { family: PHONG_CHU } }
        };
        options.indexAxis = ngang ? 'y' : 'x';
        options.interaction = { mode: 'index', intersect: false, axis: ngang ? 'y' : 'x' };
        options.layout = { padding: ngang ? { right: 32 } : { top: 20 } };
        options.scales = ngang ? { x: trucSo, y: trucNhan } : { x: trucNhan, y: trucSo };
        plugins.soDauCotVaiTro = { ngang: ngang, chong: bd.chong };

        return {
            type: 'bar',
            data: { labels: ngang ? bd.nhan.map(n => ngatDong(n, Math.max(10, Math.min(20, Math.floor(beRong / 18))))) : bd.nhan, datasets: datasets },
            options: options,
            plugins: [soDauCot]
        };
    }

    function veTatCa() {
        JSON.parse(elDuLieu.textContent).forEach(function (bd) {
            const canvas = document.getElementById(bd.id);
            if (canvas) new Chart(canvas, taoCauHinh(bd, canvas.parentElement.clientWidth));
        });
    }

    // Chờ phông chữ để đo đúng bề rộng nhãn; phông lỗi thì vẫn vẽ bằng phông dự phòng
    Promise.allSettled([400, 600].map(d => document.fonts.load(d + ' 12px "Be Vietnam Pro"', 'Phòng trực D6'))).then(veTatCa);
});
