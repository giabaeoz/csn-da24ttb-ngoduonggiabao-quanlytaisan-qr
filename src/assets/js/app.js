/**
 * JavaScript dùng chung toàn hệ thống (tương tác giao diện thuần & hộp thoại bật lên)
 */

(function () {
    let urlModalHienTai = '';
    let formChoXacNhan = null;
    let nutGuiChoXacNhan = null;
    let hamChoXacNhan = null;

    /**
     * Cập nhật số thông báo chưa đọc trên chấm đỏ của nút chuông.
     */
    function capNhatSoChuongThongBao(soMoi) {
        const chamDo = document.getElementById('chamDoThongBao');
        if (!chamDo) return;
        const so = Math.max(0, parseInt(soMoi, 10) || 0);
        chamDo.dataset.soChuaDoc = String(so);
        if (so > 0) {
            chamDo.textContent = so > 99 ? '99+' : String(so);
            chamDo.classList.remove('d-none');
        } else {
            chamDo.textContent = '';
            chamDo.classList.add('d-none');
        }
    }

    /**
     * Đồng bộ trạng thái đã đọc / xóa thông báo lên phiên làm việc phía máy chủ.
     */
    function dongBoTrangThaiThongBao(hanhDong) {
        const nutChuong = document.getElementById('nutChuongThongBao');
        if (!nutChuong) return;
        const apiUrl = nutChuong.getAttribute('data-api-thong-bao');
        if (!apiUrl) return;

        const formData = new FormData();
        formData.append('hanh_dong', hanhDong || 'da_doc');
        formData.append('so_qua_han', nutChuong.getAttribute('data-so-qua-han') || '0');

        fetch(apiUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).catch(function () { });
    }

    /**
     * Thêm một bản ghi thông báo vào hộp danh sách thông báo gần đây trên thanh Topbar.
     */
    function themVaoHopChuongThongBao(noiDung, laThanhCong, thoiGian) {
        const dsEl = document.getElementById('danhSachThongBaoGanDay');
        const chamDo = document.getElementById('chamDoThongBao');
        if (!dsEl || !noiDung) return;

        const tbTrong = document.getElementById('tbTrong');
        if (tbTrong) tbTrong.remove();

        // Không thêm trùng lặp nếu mục đầu tiên đã có cùng nội dung (đã được server render sẵn)
        const mucDau = dsEl.querySelector('.muc-tb-gan-day:not([href])');
        if (mucDau && (mucDau.textContent || '').includes(noiDung)) {
            return;
        }

        const item = document.createElement('div');
        item.className = 'muc-tb-gan-day ' + (laThanhCong ? 'muc-tb-xanh' : 'muc-tb-do');
        const bgIcon = laThanhCong ? 'bg-success' : 'bg-danger';
        const iconSym = laThanhCong ? 'check-circle-2' : 'alert-circle';
        const spriteHref = (document.querySelector('svg.bieu-tuong use')?.getAttribute('href') || '').split('#')[0] + '#' + iconSym;

        item.innerHTML = `
            <div class="icon-tb-tron ${bgIcon} text-white">
                <svg class="bieu-tuong bieu-tuong-sm" aria-hidden="true" focusable="false"><use href="${spriteHref}"/></svg>
            </div>
            <div class="flex-grow-1">
                <div class="text-dark small fw-medium"></div>
                <div class="text-muted chu-nho-11 mt-1"></div>
            </div>
        `;
        item.querySelector('.text-dark').textContent = noiDung;
        item.querySelector('.text-muted').textContent = thoiGian || new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }) + ' - Hôm nay';

        dsEl.insertBefore(item, dsEl.firstChild);
        const soHienTai = chamDo ? (parseInt(chamDo.dataset.soChuaDoc || '0', 10) || 0) : 0;
        capNhatSoChuongThongBao(soHienTai + 1);
    }

    /**
     * Hiệu ứng thu nhỏ thông báo bay về nút chuông thông báo nhỏ trên Topbar sau 5 giây.
     */
    function thuVeNutChuong(el) {
        if (!el || !document.body.contains(el) || el.dataset.daThuVe === '1') return;
        el.dataset.daThuVe = '1';

        const nutChuong = document.getElementById('nutChuongThongBao');
        if (nutChuong) {
            const rectEl = el.getBoundingClientRect();
            const rectBell = nutChuong.getBoundingClientRect();
            const dx = (rectBell.left + rectBell.width / 2) - (rectEl.left + rectEl.width / 2);
            const dy = (rectBell.top + rectBell.height / 2) - (rectEl.top + rectEl.height / 2);

            el.style.transition = 'transform 460ms cubic-bezier(0.4, 0, 0.2, 1), opacity 460ms ease';
            el.style.transformOrigin = 'center center';
            el.style.transform = `translate(${dx}px, ${dy}px) scale(0.12)`;
            el.style.opacity = '0';
            el.style.pointerEvents = 'none';

            setTimeout(function () {
                nutChuong.classList.add('chuong-rung');
                setTimeout(function () {
                    nutChuong.classList.remove('chuong-rung');
                }, 500);
                if (el.parentNode) el.remove();
            }, 460);
        } else {
            el.remove();
        }
    }

    /**
     * Khởi tạo thông báo dạng thả xuống và tự động thu về nút thông báo nhỏ sau 5 giây.
     */
    function khoiTaoThongBaoFlash(root = document) {
        const cacAlert = (root.querySelectorAll ? root.querySelectorAll('.alert') : document.querySelectorAll('.alert'));
        cacAlert.forEach(function (al) {
            if (al.dataset.daKhoiTaoTb === '1') return;
            al.dataset.daKhoiTaoTb = '1';

            // Làm sạch thẻ HTML bị escape (như <strong>...</strong>) nếu có
            al.querySelectorAll('div, span').forEach(function (node) {
                if (node.children.length === 0 && node.textContent && /<\/?[a-z][\s\S]*>/i.test(node.textContent)) {
                    node.textContent = node.textContent.replace(/<\/?[a-z][^>]*>/gi, '');
                }
            });

            const laThanhCong = al.classList.contains('alert-success') || al.classList.contains('thong-bao-xanh');
            const elNoiDung = al.querySelector('.tb-noi-dung');
            const noiDungTxt = ((elNoiDung ? elNoiDung.textContent : al.textContent) || '').trim();
            if (noiDungTxt && al.classList.contains('thong-bao-tha-xuong')) {
                themVaoHopChuongThongBao(noiDungTxt, laThanhCong, al.getAttribute('data-thoi-gian') || '');
            }

            if (al.classList.contains('thong-bao-tha-xuong')) {
                setTimeout(function () {
                    thuVeNutChuong(al);
                }, 5000);
            }
        });
    }

    /**
     * Hiển thị hộp thoại thông báo nổi chuẩn của hệ thống (tự thêm vào chuông thông báo và thu về sau 5 giây).
     */
    window.hienThongBaoHeThong = function (noiDung, laThanhCong = true) {
        if (!noiDung) return;
        const spriteHref = (document.querySelector('svg.bieu-tuong use')?.getAttribute('href') || '').split('#')[0];
        const iconSym = laThanhCong ? 'check-circle-2' : 'alert-circle';
        const nowStr = new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }) + ' - ' + new Date().toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric' });

        document.querySelectorAll('.thong-bao-tha-xuong[data-tb-dong="1"]').forEach(function (cu) {
            cu.remove();
        });

        const el = document.createElement('div');
        el.className = 'alert ' + (laThanhCong ? 'alert-success thong-bao-xanh' : 'alert-danger thong-bao-do') + ' thong-bao-tha-xuong alert-dismissible fade show mb-3';
        el.setAttribute('role', 'alert');
        el.setAttribute('data-tb-dong', '1');
        el.setAttribute('data-loai', laThanhCong ? 'thanh_cong' : 'loi');
        el.setAttribute('data-thoi-gian', nowStr);
        el.innerHTML = `
            <div class="tb-icon-vong" aria-hidden="true">
                <svg class="bieu-tuong" aria-hidden="true" focusable="false"><use href="${spriteHref}#${iconSym}"/></svg>
            </div>
            <div class="tb-than flex-grow-1 min-w-0">
                <div class="tb-tieu-de"></div>
                <div class="tb-noi-dung"></div>
            </div>
            <button type="button" class="btn-close tb-nut-dong" data-bs-dismiss="alert" aria-label="Đóng"></button>
            <span class="tb-tien-trinh" aria-hidden="true"></span>`;
        el.querySelector('.tb-tieu-de').textContent = laThanhCong ? 'Thành công' : 'Thông báo lỗi';
        el.querySelector('.tb-noi-dung').textContent = noiDung;

        (document.querySelector('main.noi-dung-chinh') || document.body).prepend(el);
        khoiTaoThongBaoFlash(el.parentElement || document);
    };

    window.xoaLichSuThongBao = function () {
        const dsEl = document.getElementById('danhSachThongBaoGanDay');
        if (!dsEl) return;
        const canhBaoQuaHan = dsEl.querySelector('a.muc-tb-gan-day');
        dsEl.innerHTML = '';
        if (canhBaoQuaHan) {
            dsEl.appendChild(canhBaoQuaHan);
        } else {
            dsEl.innerHTML = '<div class="text-center py-4 text-muted small" id="tbTrong">Đã xóa lịch sử thông báo gần đây.</div>';
        }
        capNhatSoChuongThongBao(0);
        dongBoTrangThaiThongBao('xoa_tat_ca');
    };

    /**
     * Chuyển đổi các biểu mẫu có onsubmit="return confirm('...')" sang thuộc tính data-xac-nhan
     * để hiển thị hộp thoại xác nhận bật lên thay vì hộp thoại mặc định của trình duyệt.
     */
    function chuanHoaFormXacNhan(root = document) {
        const forms = root.querySelectorAll('form[onsubmit]');
        forms.forEach(function (f) {
            const attr = f.getAttribute('onsubmit') || '';
            const match = attr.match(/confirm\(\s*(['"])([\s\S]*?)\1\s*\)/);
            if (match && match[2]) {
                f.setAttribute('data-xac-nhan', match[2]);
                f.removeAttribute('onsubmit');
            }
        });
    }

    /**
     * Tắt cơ chế chặn liên kết mở popup: mọi trang thêm/sửa/tạo/báo cáo và xem chi tiết đều mở thành trang bình thường.
     */
    function laLienKetMoModal() {
        return false;
    }

    /**
     * Nạp các thẻ <script src="..."> chưa có trên trang trước khi chạy script nội tuyến.
     */
    async function napScriptNgoai(doc) {
        const scripts = Array.from(doc.querySelectorAll('script[src]'));
        for (const s of scripts) {
            const src = s.getAttribute('src');
            if (!src) continue;
            if (/bootstrap\.bundle|assets\/js\/app\.js/i.test(src)) continue;

            const daCo = Array.from(document.scripts).some(function (existing) {
                return existing.getAttribute('src') === src || existing.src === s.src;
            });
            if (daCo) continue;

            await new Promise(function (resolve) {
                const tag = document.createElement('script');
                tag.src = src;
                tag.onload = resolve;
                tag.onerror = resolve;
                document.body.appendChild(tag);
            });
        }
    }

    /**
     * Thực thi các đoạn script nội tuyến bên trong vùng nội dung vừa nạp vào modal.
     */
    function chayScriptNoiTuyen(container) {
        const inlineScripts = Array.from(container.querySelectorAll('script:not([src])'));
        inlineScripts.forEach(function (oldScript) {
            const code = oldScript.textContent || '';
            oldScript.remove();
            if (!code.trim()) return;

            // Chuyển các khai báo hàm cấp cao nhất sang thuộc tính của window để các sự kiện onclick="..." gọi được,
            // đồng thời bọc trong IIFE để tránh lỗi khai báo trùng biến const/let khi mở modal nhiều lần.
            const transformed = code.replace(
                /(^|\n)\s*(async\s+)?function\s+([a-zA-Z0-9_]+)\s*\(/g,
                '$1window.$3 = $2function $3('
            );

            const origAddEventListener = document.addEventListener.bind(document);
            document.addEventListener = function (type, listener, options) {
                if (type === 'DOMContentLoaded' && typeof listener === 'function') {
                    try {
                        listener();
                    } catch (err) {
                        console.error(err);
                    }
                    return;
                }
                return origAddEventListener(type, listener, options);
            };

            try {
                const fn = new Function(transformed);
                fn();
            } catch (err) {
                console.error('Lỗi thực thi script trong modal:', err);
            } finally {
                document.addEventListener = origAddEventListener;
            }
        });
    }

    /**
     * Chuẩn hóa bố cục và nút bấm bên trong thân modal để tối ưu tương tác bật lên.
     */
    function chuanHoaNoiDungModal(modalBody, modalLabel, url) {
        chuanHoaFormXacNhan(modalBody);

        // Lấy tiêu đề trang đưa lên thanh tiêu đề của modal
        const tieuDeEl = modalBody.querySelector('.tieu-de-trang, h1.h3, h1');
        if (tieuDeEl && modalLabel) {
            modalLabel.textContent = tieuDeEl.textContent.trim();
        }

        // Bỏ thông báo flash trùng lặp bên trong modal nếu có
        const flashTrongModal = modalBody.querySelector('#thong-bao-he-thong');
        if (flashTrongModal && !flashTrongModal.classList.contains('alert-danger')) {
            flashTrongModal.remove();
        }

        // Nếu mở từ nguoi-muon/index.php?chon_id=..., chỉ hiển thị khối chi tiết 2 cột của người mượn
        if (/\/nguoi-muon\/index\.php/i.test(url) && url.indexOf('chon_id=') !== -1) {
            const cacHang = modalBody.querySelectorAll('.row.g-4.mb-4');
            if (cacHang.length > 0) {
                const khoiChiTiet = cacHang[cacHang.length - 1];
                modalBody.innerHTML = '';
                modalBody.appendChild(khoiChiTiet);
                if (modalLabel) {
                    modalLabel.textContent = 'Thông tin người mượn';
                }
            }
        }

        // Ẩn thanh breadcrumb và khối tiêu đề trang dư thừa nếu không chứa nút tác vụ đặc biệt
        const breadcrumbs = modalBody.querySelectorAll('nav[aria-label="breadcrumb"], .breadcrumb-app');
        breadcrumbs.forEach(function (b) { b.remove(); });

        // Chuyển các nút "Quay lại", "Quay lại danh sách", "Hủy", "Hủy bỏ" thành nút đóng modal
        const links = modalBody.querySelectorAll('a.btn, a');
        links.forEach(function (a) {
            const txt = (a.textContent || '').trim();
            if (/^(Quay lại( danh sách)?|Hủy( bỏ)?)$/i.test(txt)) {
                a.setAttribute('href', '#');
                a.setAttribute('data-dong-modal', '1');
            }
        });

        // Nếu khối tiêu đề đầu trang trong modal chỉ chứa tiêu đề (đã đưa lên thanh modal-header)
        // và nút Quay lại, ẩn nút Quay lại trên đầu hoặc ẩn cả hàng tiêu đề trùng lặp
        if (tieuDeEl) {
            const hangDau = tieuDeEl.closest('.thanh-cong-cu-trang, .d-flex.justify-content-between');
            if (hangDau) {
                const nutQuayLaiDau = hangDau.querySelectorAll('a[data-dong-modal="1"]');
                nutQuayLaiDau.forEach(function (btn) { btn.remove(); });
                const nutConLai = hangDau.querySelectorAll('a.btn, button.btn, form');
                if (nutConLai.length === 0) {
                    hangDau.remove();
                }
            }
        }

        // Nếu trong modal có modal con (ví dụ #modalHoanTatXuLy trong su-co/chi-tiet.php),
        // khi bấm nút mở modal con sẽ hiển thị thẳng biểu mẫu đó ngay trong modal hiện tại.
        const nutMoModalCon = modalBody.querySelectorAll('[data-bs-toggle="modal"][data-bs-target]');
        nutMoModalCon.forEach(function (btn) {
            const targetSel = btn.getAttribute('data-bs-target');
            const targetModal = targetSel ? modalBody.querySelector(targetSel) : null;
            if (targetModal) {
                btn.removeAttribute('data-bs-toggle');
                targetModal.querySelectorAll('[data-bs-dismiss="modal"]').forEach(function (nutDongCon) {
                    nutDongCon.removeAttribute('data-bs-dismiss');
                    nutDongCon.addEventListener('click', function (ev) {
                        ev.preventDefault();
                        targetModal.style.display = 'none';
                    });
                });
                btn.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    modalBody.querySelectorAll('.modal-con-noi-tuyen').forEach(function (mKhac) {
                        if (mKhac !== targetModal) mKhac.style.display = 'none';
                    });
                    const dialog = targetModal.querySelector('.modal-content');
                    if (dialog) {
                        targetModal.classList.remove('modal', 'fade');
                        targetModal.classList.add('modal-con-noi-tuyen');
                        targetModal.style.display = 'block';
                        targetModal.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            }
        });
    }

    /**
     * Mở hộp thoại tương tác (#modalTuongTac) và nạp nội dung từ đường dẫn đích.
     */
    async function moModalTuongTac(url) {
        const modalEl = document.getElementById('modalTuongTac');
        const modalDialog = document.getElementById('modalTuongTacDialog');
        const modalLabel = document.getElementById('modalTuongTacLabel');
        const modalBody = document.getElementById('modalTuongTacBody');
        if (!modalEl || !modalBody || typeof bootstrap === 'undefined') {
            window.location.href = url;
            return;
        }

        urlModalHienTai = url;
        const laFormDon = /\/(them|sua|tao|bao-cao)\.php/i.test(url) && !/dieu-chuyen\/them\.php/i.test(url);
        if (modalDialog) {
            modalDialog.className = 'modal-dialog modal-dialog-centered modal-dialog-scrollable ' + (laFormDon ? 'modal-lg' : 'modal-xl');
        }
        if (modalLabel) {
            modalLabel.textContent = 'Đang tải...';
        }
        modalBody.innerHTML = '<div class="text-center py-5 text-phu"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Đang tải dữ liệu...</div>';

        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();

        try {
            const res = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const mainEl = doc.querySelector('main.noi-dung-chinh');
            if (!mainEl) {
                window.location.href = url;
                return;
            }

            await napScriptNgoai(doc);
            modalBody.innerHTML = mainEl.innerHTML;
            chuanHoaNoiDungModal(modalBody, modalLabel, res.url || url);
            chayScriptNoiTuyen(modalBody);
        } catch (err) {
            window.location.href = url;
        }
    }

    /**
     * Hiển thị nhanh thông tin chi tiết của một bản ghi dưới dạng hộp thoại bật lên.
     */
    window.xemChiTietNhanh = function (tieuDe, cacTruong, urlSua) {
        const modalEl = document.getElementById('modalTuongTac');
        const modalDialog = document.getElementById('modalTuongTacDialog');
        const modalLabel = document.getElementById('modalTuongTacLabel');
        const modalBody = document.getElementById('modalTuongTacBody');
        if (!modalEl || !modalBody || typeof bootstrap === 'undefined') return;

        if (modalDialog) {
            modalDialog.className = 'modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable';
        }
        if (modalLabel) {
            modalLabel.textContent = tieuDe || 'Chi tiết thông tin';
        }

        let rowsHtml = '';
        (cacTruong || []).forEach(function (muc) {
            const nhan = String(muc.nhan || '').replace(/</g, '&lt;');
            const giaTri = String(muc.gia_tri ?? '---').replace(/</g, '&lt;');
            rowsHtml += `
                <div class="col-12 col-sm-6">
                    <div class="mo-ta-phu mb-1">${nhan}</div>
                    <div class="fw-semibold text-dark">${giaTri || '---'}</div>
                </div>
            `;
        });

        let footerHtml = `
            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <button type="button" class="btn btn-phu" data-bs-dismiss="modal">Đóng</button>
                ${urlSua ? `<a href="${urlSua}" class="btn btn-chinh">Sửa thông tin</a>` : ''}
            </div>
        `;

        modalBody.innerHTML = `<div class="row g-3">${rowsHtml}</div>${footerHtml}`;
        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();
    };

    /**
     * Làm mới nội dung vùng <main class="noi-dung-chinh"> của trang hiện tại từ tài liệu HTML hoặc tải lại qua AJAX.
     */
    async function capNhatNoiDungTrangChinh(docTuPhanHoi, urlPhanHoi) {
        const mainHienTai = document.querySelector('main.noi-dung-chinh');
        if (!mainHienTai) {
            window.location.reload();
            return;
        }

        let doc = docTuPhanHoi;
        const cungTrang = urlPhanHoi && (new URL(urlPhanHoi, window.location.origin).pathname === window.location.pathname);

        if (!doc || !cungTrang) {
            try {
                const res = await fetch(window.location.href, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                const html = await res.text();
                doc = new DOMParser().parseFromString(html, 'text/html');
            } catch (e) {
                window.location.reload();
                return;
            }
        }

        const mainMoi = doc.querySelector('main.noi-dung-chinh');
        if (!mainMoi) {
            window.location.reload();
            return;
        }

        await napScriptNgoai(doc);
        mainHienTai.innerHTML = mainMoi.innerHTML;
        chuanHoaFormXacNhan(mainHienTai);
        chayScriptNoiTuyen(mainHienTai);
        khoiTaoThongBaoFlash(document);
    }

    /**
     * Gửi biểu mẫu bằng AJAX (dùng cho biểu mẫu trong modal và biểu mẫu xác nhận xóa/khóa).
     */
    async function guiFormAjax(form, submitter) {
        const actionUrl = form.getAttribute('action') || urlModalHienTai || window.location.href;
        const method = (form.getAttribute('method') || 'POST').toUpperCase();
        const formData = new FormData(form);
        if (submitter && submitter.name) {
            formData.append(submitter.name, submitter.value || '');
        }

        const nutGui = submitter || form.querySelector('button[type="submit"]');
        if (nutGui) {
            nutGui.disabled = true;
        }

        try {
            const res = await fetch(actionUrl, {
                method: method,
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const mainMoi = doc.querySelector('main.noi-dung-chinh');

            const modalEl = document.getElementById('modalTuongTac');
            const modalBody = document.getElementById('modalTuongTacBody');
            const modalLabel = document.getElementById('modalTuongTacLabel');
            const dangTrongModalTuongTac = modalEl && modalEl.classList.contains('show') && modalBody && modalBody.contains(form);

            // Kiểm tra xem phản hồi có phải là lỗi kiểm tra dữ liệu ngay trên form vừa gửi không
            const coLoiTrenForm = mainMoi && mainMoi.querySelector('.alert-danger') && !mainMoi.querySelector('#thong-bao-he-thong.alert-success');
            const vanOTrangForm = /\/(them|sua|tao|bao-cao)\.php/i.test(res.url || actionUrl);

            if (dangTrongModalTuongTac && coLoiTrenForm && vanOTrangForm) {
                modalBody.innerHTML = mainMoi.innerHTML;
                chuanHoaNoiDungModal(modalBody, modalLabel, res.url || actionUrl);
                chayScriptNoiTuyen(modalBody);
                return;
            }

            // Nếu gửi từ su-co/chi-tiet.php hoặc trang chi tiết đang mở trong modal và vẫn ở trang chi tiết đó
            if (dangTrongModalTuongTac && /\/chi-tiet\.php/i.test(res.url || '') && mainMoi) {
                modalBody.innerHTML = mainMoi.innerHTML;
                chuanHoaNoiDungModal(modalBody, modalLabel, res.url);
                chayScriptNoiTuyen(modalBody);
                await capNhatNoiDungTrangChinh(null, '');
                return;
            }

            // Đóng tất cả các modal đang mở
            document.querySelectorAll('.modal.show').forEach(function (m) {
                const inst = bootstrap.Modal.getInstance(m);
                if (inst) inst.hide();
            });

            await capNhatNoiDungTrangChinh(doc, res.url || actionUrl);
        } catch (err) {
            form.submit();
        } finally {
            if (nutGui) {
                nutGui.disabled = false;
                delete nutGui.dataset.dangXuLy;
            }
        }
    }

    /**
     * Mở hộp thoại xác nhận bật lên (#modalXacNhan) khi người dùng bấm Xóa / Khóa / Mở khóa.
     */
    function moModalXacNhan(thongDiep, form, submitter) {
        const modalEl = document.getElementById('modalXacNhan');
        const noiDungEl = document.getElementById('modalXacNhanNoiDung');
        const btnDongY = document.getElementById('btnDongYXacNhan');
        if (!modalEl || !noiDungEl || !btnDongY || typeof bootstrap === 'undefined') {
            if (window.confirm(thongDiep)) {
                guiFormAjax(form, submitter);
            }
            return;
        }

        formChoXacNhan = form;
        nutGuiChoXacNhan = submitter;
        hamChoXacNhan = null;
        const tieuDeEl = document.getElementById('modalXacNhanLabel');
        if (tieuDeEl) tieuDeEl.textContent = 'Xác nhận thao tác';
        const nhanBtn = btnDongY.querySelector('span');
        if (nhanBtn) nhanBtn.textContent = 'Xác nhận';
        noiDungEl.textContent = thongDiep;

        const hanhDongInput = form.querySelector('input[name="hanh_dong"]');
        const laXoa = (hanhDongInput && hanhDongInput.value === 'xoa') ||
            (submitter && (submitter.classList.contains('btn-bieu-tuong-xoa') || submitter.classList.contains('btn-nguy-hiem')));

        btnDongY.className = laXoa ? 'btn btn-nguy-hiem' : 'btn btn-chinh';

        const inst = bootstrap.Modal.getOrCreateInstance(modalEl);
        inst.show();
    }

    /**
     * Mở hộp thoại xác nhận gửi nhắc quá hạn đồng bộ (#modalXacNhan) thay cho window.confirm().
     * @param {{
     *   laTatCa?: boolean,
     *   maPhieu?: string,
     *   nguoiMuon?: string,
     *   hanTra?: string,
     *   kenhSms?: boolean,
     *   kenhEmail?: boolean,
     *   tieuDe?: string,
     *   nhanNut?: string
     * }} tuyChon
     * @param {Function} onConfirm
     */
    window.moModalXacNhanNhacQuaHan = function (tuyChon, onConfirm) {
        const cfg = tuyChon || {};
        const laTatCa = !!cfg.laTatCa;
        const modalEl = document.getElementById('modalXacNhan');
        const noiDungEl = document.getElementById('modalXacNhanNoiDung');
        const btnDongY = document.getElementById('btnDongYXacNhan');
        const tieuDeEl = document.getElementById('modalXacNhanLabel');

        const thongDiepDuPhong = laTatCa
            ? 'Gửi nhắc trả (SMS / Email đang bật) cho tất cả phiếu quá hạn của phòng trực?'
            : 'Gửi nhắc trả (SMS / Email đang bật) cho phiếu quá hạn ' + (cfg.maPhieu || '') + '?';

        if (!modalEl || !noiDungEl || !btnDongY || typeof bootstrap === 'undefined') {
            if (window.confirm(thongDiepDuPhong) && typeof onConfirm === 'function') {
                onConfirm();
            }
            return;
        }

        formChoXacNhan = null;
        nutGuiChoXacNhan = null;
        hamChoXacNhan = typeof onConfirm === 'function' ? onConfirm : null;

        if (tieuDeEl) {
            tieuDeEl.textContent = cfg.tieuDe || (laTatCa ? 'Xác nhận nhắc tất cả quá hạn' : 'Xác nhận gửi nhắc trả');
        }
        btnDongY.className = 'btn btn-chinh';
        const nhanBtn = btnDongY.querySelector('span');
        if (nhanBtn) {
            nhanBtn.textContent = cfg.nhanNut || 'Gửi nhắc ngay';
        }

        // Xây dựng nội dung hộp thoại an toàn bằng DOM (không innerHTML dữ liệu động)
        noiDungEl.innerHTML = '';

        const moDau = document.createElement('p');
        moDau.className = 'mb-3 text-dark';
        moDau.textContent = laTatCa
            ? 'Hệ thống sẽ gửi thông báo nhắc trả thiết bị đến tất cả phiếu đang quá hạn thuộc phòng trực của bạn.'
            : 'Bạn có chắc chắn muốn gửi thông báo nhắc trả thiết bị quá hạn cho phiếu mượn dưới đây?';
        noiDungEl.appendChild(moDau);

        const theThongTin = document.createElement('div');
        theThongTin.className = 'bg-light border rounded-3 p-3 mb-3 small';

        const themDong = function (nhan, giaTriNode) {
            const dong = document.createElement('div');
            dong.className = 'd-flex justify-content-between align-items-center gap-3 py-1';
            const trai = document.createElement('span');
            trai.className = 'text-muted flex-shrink-0';
            trai.textContent = nhan;
            dong.appendChild(trai);
            dong.appendChild(giaTriNode);
            theThongTin.appendChild(dong);
        };

        if (laTatCa) {
            const phamVi = document.createElement('span');
            phamVi.className = 'fw-semibold text-dark text-end';
            phamVi.textContent = 'Toàn bộ phiếu quá hạn của phòng trực';
            themDong('Phạm vi:', phamVi);

            const gioiHan = document.createElement('span');
            gioiHan.className = 'fw-semibold text-dark text-end';
            gioiHan.textContent = 'Tối đa 20 phiếu / lượt';
            themDong('Giới hạn:', gioiHan);
        } else {
            if (cfg.maPhieu) {
                const ma = document.createElement('span');
                ma.className = 'fw-bold text-primary text-end';
                ma.textContent = cfg.maPhieu;
                themDong('Mã phiếu:', ma);
            }
            if (cfg.nguoiMuon) {
                const nm = document.createElement('span');
                nm.className = 'fw-semibold text-dark text-end';
                nm.textContent = cfg.nguoiMuon;
                themDong('Người mượn:', nm);
            }
            if (cfg.hanTra) {
                const ht = document.createElement('span');
                ht.className = 'fw-semibold text-danger text-end';
                ht.textContent = cfg.hanTra;
                themDong('Hạn trả:', ht);
            }
        }

        const kenhWrap = document.createElement('div');
        kenhWrap.className = 'd-flex flex-wrap justify-content-end gap-1';
        const themHuyHieuKenh = function (ten, lop) {
            const b = document.createElement('span');
            b.className = 'badge rounded-pill ' + lop;
            b.textContent = ten;
            kenhWrap.appendChild(b);
        };
        if (cfg.kenhSms) {
            themHuyHieuKenh('SMS', 'bg-primary-subtle text-primary border border-primary-subtle');
        }
        if (cfg.kenhEmail) {
            themHuyHieuKenh('Email', 'bg-success-subtle text-success border border-success-subtle');
        }
        if (!cfg.kenhSms && !cfg.kenhEmail) {
            themHuyHieuKenh('Kênh đang bật', 'bg-secondary-subtle text-secondary border');
        }
        themDong('Kênh gửi:', kenhWrap);

        noiDungEl.appendChild(theThongTin);

        const ghiChu = document.createElement('div');
        ghiChu.className = 'small text-muted';
        ghiChu.textContent = laTatCa
            ? 'Lưu ý: Phiếu vừa nhắc gần đây, đã đủ số lần tối đa hoặc thiếu SĐT/Email hợp lệ sẽ tự động bỏ qua.'
            : 'Lưu ý: Hệ thống sẽ kiểm tra lại điều kiện quá hạn, giới hạn số lần và khoảng cách nhắc trước khi gửi.';
        noiDungEl.appendChild(ghiChu);

        const inst = bootstrap.Modal.getOrCreateInstance(modalEl);
        inst.show();
    };

    /**
     * Tự động lọc và tìm kiếm tức thì cho các biểu mẫu GET trong vùng nội dung chính
     * mà không cần người dùng nhấn nút Tìm / Lọc hay tải lại trang.
     */
    let boDemTuDongLoc = null;
    let boDieuKhienLoc = null;

    async function thucHienTuDongLoc(form) {
        if (!form || !(form instanceof HTMLFormElement)) return;
        const action = form.getAttribute('action') || window.location.pathname;
        const params = new URLSearchParams(new FormData(form));
        const sep = action.includes('?') ? '&' : '?';
        const targetUrl = action + (params.toString() ? (sep + params.toString()) : '');

        if (boDieuKhienLoc) {
            try { boDieuKhienLoc.abort(); } catch (e) { }
        }
        boDieuKhienLoc = new AbortController();

        try {
            const res = await fetch(targetUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: boDieuKhienLoc.signal
            });
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const mainMoi = doc.querySelector('main.noi-dung-chinh');
            const mainHienTai = document.querySelector('main.noi-dung-chinh');
            if (!mainMoi || !mainHienTai) return;

            // Xác định khung cha trực tiếp chứa form (ví dụ main hoặc .khung-trang-tai-san-co-dinh)
            const vungForm = form.closest('.card, .the-noi-dung') || form;
            const chaHienTai = vungForm.parentElement;
            let chaMoi = mainMoi;
            if (chaHienTai !== mainHienTai && chaHienTai.className) {
                const selectorCha = '.' + chaHienTai.className.trim().split(/\s+/).join('.');
                chaMoi = mainMoi.querySelector(selectorCha) || mainMoi;
            }

            if (chaHienTai && chaMoi && chaHienTai.children.length === chaMoi.children.length) {
                const idxForm = Array.from(chaHienTai.children).indexOf(vungForm);
                Array.from(chaHienTai.children).forEach(function (child, idx) {
                    if (idx !== idxForm && chaMoi.children[idx]) {
                        child.replaceWith(chaMoi.children[idx].cloneNode(true));
                    }
                });
            } else {
                const activeEl = document.activeElement;
                const activeName = activeEl && activeEl.name ? activeEl.name : '';
                const selStart = activeEl && typeof activeEl.selectionStart === 'number' ? activeEl.selectionStart : null;
                const selEnd = activeEl && typeof activeEl.selectionEnd === 'number' ? activeEl.selectionEnd : null;

                mainHienTai.innerHTML = mainMoi.innerHTML;

                if (activeName) {
                    const elMoi = mainHienTai.querySelector(`[name="${CSS.escape(activeName)}"]`);
                    if (elMoi) {
                        elMoi.focus();
                        if (selStart !== null && typeof elMoi.setSelectionRange === 'function') {
                            try { elMoi.setSelectionRange(selStart, selEnd); } catch (e) { }
                        }
                    }
                }
            }

            chuanHoaFormXacNhan(mainHienTai);
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', targetUrl);
            }
        } catch (err) {
            if (err && err.name !== 'AbortError') {
                console.error('Lỗi tự động lọc:', err);
            }
        }
    }

    function laFormLocTuDong(el) {
        if (!el) return null;
        const form = el.closest('form');
        if (!form) return null;
        if ((form.getAttribute('method') || 'GET').toUpperCase() !== 'GET') return null;
        if (form.hasAttribute('data-khong-tu-dong-loc')) return null;
        if (!form.closest('main.noi-dung-chinh')) return null;
        if (form.closest('.modal')) return null;
        if (el.hasAttribute('onchange') && /submit/i.test(el.getAttribute('onchange') || '')) return null;
        return form;
    }

    document.addEventListener('DOMContentLoaded', function () {
        khoiTaoThongBaoFlash(document);
        chuanHoaFormXacNhan(document);

        // Tự động tìm kiếm khi người dùng gõ từ khóa trong form lọc GET
        document.addEventListener('input', function (e) {
            const target = e.target;
            if (!(target instanceof HTMLInputElement)) return;
            if (!['text', 'search'].includes((target.type || 'text').toLowerCase())) return;
            const form = laFormLocTuDong(target);
            if (!form) return;

            clearTimeout(boDemTuDongLoc);
            boDemTuDongLoc = setTimeout(function () {
                thucHienTuDongLoc(form);
            }, 300);
        });

        // Tự động lọc ngay khi người dùng chọn dropdown hoặc ngày tháng trong form lọc GET
        document.addEventListener('change', function (e) {
            const target = e.target;
            if (!(target instanceof HTMLSelectElement) && !(target instanceof HTMLInputElement && (target.type === 'date' || target.dataset.boChonNgay === '1'))) {
                return;
            }
            const form = laFormLocTuDong(target);
            if (!form) return;

            clearTimeout(boDemTuDongLoc);
            thucHienTuDongLoc(form);
        });

        // Khi người dùng bấm vào chuông thông báo, ẩn ngay số thông báo chưa đọc và lưu trạng thái đã đọc
        const nutChuongThongBao = document.getElementById('nutChuongThongBao');
        if (nutChuongThongBao) {
            const xuLyDaDocChuong = function () {
                const chamDo = document.getElementById('chamDoThongBao');
                const soChuaDoc = chamDo ? (parseInt(chamDo.dataset.soChuaDoc || '0', 10) || 0) : 0;
                if (soChuaDoc > 0) {
                    capNhatSoChuongThongBao(0);
                    dongBoTrangThaiThongBao('da_doc');
                }
            };
            nutChuongThongBao.addEventListener('show.bs.dropdown', xuLyDaDocChuong);
            nutChuongThongBao.addEventListener('click', xuLyDaDocChuong);
        }

        // Dừng camera nếu người dùng đóng modal tương tác
        const modalTuongTacEl = document.getElementById('modalTuongTac');
        if (modalTuongTacEl) {
            modalTuongTacEl.addEventListener('hidden.bs.modal', function () {
                if (typeof window.dungCamera === 'function') {
                    try { window.dungCamera(); } catch (e) { }
                }
            });
        }

        // Xử lý nút Đồng ý và khôi phục trạng thái trên Modal Xác nhận (#modalXacNhan)
        const modalXacNhanChungEl = document.getElementById('modalXacNhan');
        if (modalXacNhanChungEl) {
            modalXacNhanChungEl.addEventListener('hidden.bs.modal', function () {
                hamChoXacNhan = null;
                const tieuDeEl = document.getElementById('modalXacNhanLabel');
                if (tieuDeEl) tieuDeEl.textContent = 'Xác nhận thao tác';
                const btnEl = document.getElementById('btnDongYXacNhan');
                if (btnEl) {
                    const nhanBtn = btnEl.querySelector('span');
                    if (nhanBtn) nhanBtn.textContent = 'Xác nhận';
                }
            });
        }

        const btnDongYXacNhan = document.getElementById('btnDongYXacNhan');
        if (btnDongYXacNhan) {
            btnDongYXacNhan.addEventListener('click', function () {
                const hanhDongTuyChinh = hamChoXacNhan;
                hamChoXacNhan = null;
                const modalXacNhanEl = document.getElementById('modalXacNhan');
                if (modalXacNhanEl && typeof bootstrap !== 'undefined') {
                    const inst = bootstrap.Modal.getInstance(modalXacNhanEl);
                    if (inst) inst.hide();
                }
                if (hanhDongTuyChinh) {
                    hanhDongTuyChinh();
                    return;
                }
                if (formChoXacNhan) {
                    const f = formChoXacNhan;
                    const s = nutGuiChoXacNhan;
                    formChoXacNhan = null;
                    nutGuiChoXacNhan = null;
                    guiFormAjax(f, s);
                }
            });
        }

        // Lắng nghe sự kiện click toàn cục cho các liên kết mở modal hoặc đóng modal
        document.addEventListener('click', function (e) {
            const nutDong = e.target.closest('[data-dong-modal="1"]');
            if (nutDong) {
                e.preventDefault();
                const m = nutDong.closest('.modal');
                if (m && typeof bootstrap !== 'undefined') {
                    const inst = bootstrap.Modal.getInstance(m);
                    if (inst) inst.hide();
                }
                return;
            }

            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                return;
            }

            const anchor = e.target.closest('a');
            if (anchor && laLienKetMoModal(anchor)) {
                e.preventDefault();
                moModalTuongTac(anchor.href);
            }
        });

        // Lắng nghe sự kiện submit biểu mẫu toàn cục (xác nhận xóa/khóa, gửi form trong modal, chống bấm đúp)
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || e.defaultPrevented) {
                return;
            }

            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            const submitter = e.submitter || form.querySelector('button[type="submit"]');

            // 1. Nếu biểu mẫu có yêu cầu xác nhận bật lên (data-xac-nhan)
            const thongDiepXacNhan = form.getAttribute('data-xac-nhan');
            if (thongDiepXacNhan) {
                e.preventDefault();
                moModalXacNhan(thongDiepXacNhan, form, submitter);
                return;
            }

            // 2. Nếu là biểu mẫu POST nằm trong các hộp thoại modal
            const trongModal = form.closest('#modalTuongTac, #modalForm, #modalDatLaiMatKhau, #modalPhongTruc, #modalPhongHoc, #modalLoai, #modalGhiNhan');
            if (trongModal && method === 'POST') {
                if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                    return;
                }
                e.preventDefault();
                guiFormAjax(form, submitter);
                return;
            }

            // 3. Chống bấm đúp cho các biểu mẫu thông thường
            if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                return;
            }
            if (!submitter || submitter.dataset.dangXuLy === '1') {
                return;
            }
            submitter.dataset.dangXuLy = '1';

            const laNutBieuTuongDon = submitter.classList.contains('btn-bieu-tuong');
            if (!laNutBieuTuongDon && !submitter.querySelector('.spinner-border')) {
                const spinner = document.createElement('span');
                spinner.className = 'spinner-border spinner-border-sm';
                spinner.setAttribute('role', 'status');
                spinner.setAttribute('aria-hidden', 'true');
                submitter.insertBefore(spinner, submitter.firstChild);
            }

            setTimeout(function () {
                submitter.disabled = true;
            }, 0);
        });

        // 4. Khởi tạo thanh tìm kiếm nhanh chức năng hệ thống trên Topbar
        const inpTimChucNang = document.getElementById('inputTimChucNang');
        const bangGoiYChucNang = document.getElementById('bangGoiYChucNang');
        const hopTimChucNang = document.getElementById('hopTimKiemChucNang');
        const khongTimThayEl = document.getElementById('khongTimThayChucNang');

        if (inpTimChucNang && bangGoiYChucNang && hopTimChucNang) {
            const cacMuc = Array.from(bangGoiYChucNang.querySelectorAll('.muc-goi-y-chuc-nang'));
            let viTriDangChon = -1;

            function boDauTiengViet(str) {
                return (str || '')
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/đ/g, 'd')
                    .trim();
            }

            function capNhatHighlight(cacMucHienThi) {
                cacMuc.forEach(function (el) {
                    el.classList.remove('dang-chon');
                });
                if (viTriDangChon >= 0 && viTriDangChon < cacMucHienThi.length) {
                    const mucChon = cacMucHienThi[viTriDangChon];
                    mucChon.classList.add('dang-chon');
                    mucChon.scrollIntoView({ block: 'nearest' });
                }
            }

            function locChucNang() {
                const tuKhoa = boDauTiengViet(inpTimChucNang.value);
                let demHienThi = 0;
                cacMuc.forEach(function (el) {
                    const duLieu = boDauTiengViet(el.getAttribute('data-search') || '');
                    const khop = (tuKhoa === '' || duLieu.indexOf(tuKhoa) !== -1);
                    el.classList.toggle('d-none', !khop);
                    if (khop) demHienThi++;
                });

                if (khongTimThayEl) {
                    khongTimThayEl.classList.toggle('d-none', demHienThi > 0);
                }
                viTriDangChon = demHienThi > 0 ? 0 : -1;
                const cacMucHienThi = cacMuc.filter(function (el) { return !el.classList.contains('d-none'); });
                capNhatHighlight(cacMucHienThi);
                bangGoiYChucNang.classList.remove('d-none');
            }

            inpTimChucNang.addEventListener('focus', locChucNang);
            inpTimChucNang.addEventListener('input', locChucNang);

            inpTimChucNang.addEventListener('keydown', function (ev) {
                const cacMucHienThi = cacMuc.filter(function (el) { return !el.classList.contains('d-none'); });
                if (ev.key === 'ArrowDown') {
                    ev.preventDefault();
                    if (cacMucHienThi.length > 0) {
                        viTriDangChon = (viTriDangChon + 1) % cacMucHienThi.length;
                        capNhatHighlight(cacMucHienThi);
                    }
                } else if (ev.key === 'ArrowUp') {
                    ev.preventDefault();
                    if (cacMucHienThi.length > 0) {
                        viTriDangChon = (viTriDangChon - 1 + cacMucHienThi.length) % cacMucHienThi.length;
                        capNhatHighlight(cacMucHienThi);
                    }
                } else if (ev.key === 'Enter') {
                    if (viTriDangChon >= 0 && viTriDangChon < cacMucHienThi.length) {
                        ev.preventDefault();
                        window.location.href = cacMucHienThi[viTriDangChon].href;
                    }
                } else if (ev.key === 'Escape') {
                    bangGoiYChucNang.classList.add('d-none');
                    inpTimChucNang.blur();
                }
            });

            document.addEventListener('click', function (ev) {
                if (!hopTimChucNang.contains(ev.target)) {
                    bangGoiYChucNang.classList.add('d-none');
                }
            });
        }
        // 5. Thu gọn / mở rộng thanh menu bên trái (chỉ giữ logo và biểu tượng)
        const btnThuGonSb = document.getElementById('btnThuGonSidebar');
        document.querySelectorAll('.sidebar-menu .menu-item').forEach(function (item) {
            if (!item.getAttribute('title')) {
                const lbl = item.querySelector('span');
                if (lbl && lbl.textContent.trim()) {
                    item.setAttribute('title', lbl.textContent.trim());
                }
            }
        });
        if (btnThuGonSb) {
            btnThuGonSb.addEventListener('click', function () {
                const dangThuGon = document.body.classList.toggle('sidebar-thu-gon');
                try {
                    localStorage.setItem('sidebar_thu_gon', dangThuGon ? '1' : '0');
                } catch (e) { }
            });
        }
    });
})();

/**
 * Hàm hỗ trợ gửi request AJAX/fetch kèm CSRF token tự động.
 *
 * @param {string} url Đường dẫn API
 * @param {object} options Tùy chọn fetch
 * @returns {Promise<Response>}
 */
async function fetchWithCsrf(url, options = {}) {
    const metaCsrf = document.querySelector('input[name="csrf_token"]');
    const csrfToken = metaCsrf ? metaCsrf.value : '';

    options.headers = options.headers || {};
    if (csrfToken && !options.headers['X-CSRF-TOKEN']) {
        options.headers['X-CSRF-TOKEN'] = csrfToken;
    }

    return fetch(url, options);
}

/**
 * Kiểm tra tính tương thích giữa thiết bị và phòng học ngay tại trình duyệt (khớp 100% logic tầng Service).
 *
 * @param {object} taiSan Thông tin thiết bị (pham_vi_tuong_thich, hang_san_xuat, model, phong_tuong_thich...)
 * @param {object|null} phongHoc Thông tin phòng học (id, ma_phong, ten_phong, thiet_bi_phong...)
 * @returns {{tuong_thich: boolean, da_chon_phong: boolean, ly_do: string}}
 */
window.kiemTraTuongThichThietBiPhong = function (taiSan, phongHoc) {
    if (!taiSan || !phongHoc || (!phongHoc.id && !phongHoc.ma_phong)) {
        return {
            tuong_thich: true,
            da_chon_phong: false,
            ly_do: 'Chưa chọn phòng học.'
        };
    }

    const maPhongDich = String(phongHoc.ma_phong || '').trim();
    const phamVi = String(taiSan.pham_vi_tuong_thich || 'LINH_HOAT').trim();

    // 1. Phạm vi linh hoạt
    if (phamVi === 'LINH_HOAT') {
        return {
            tuong_thich: true,
            da_chon_phong: true,
            ly_do: `Tương thích phòng ${maPhongDich} (Thiết bị dùng linh hoạt cho mọi phòng học).`
        };
    }

    // 2. Phạm vi theo phòng chỉ định
    if (phamVi === 'THEO_PHONG') {
        let dsPhong = [];
        if (taiSan.phong_tuong_thich) {
            if (Array.isArray(taiSan.phong_tuong_thich)) {
                dsPhong = taiSan.phong_tuong_thich;
            } else if (typeof taiSan.phong_tuong_thich === 'string') {
                try {
                    const parsed = JSON.parse(taiSan.phong_tuong_thich);
                    if (Array.isArray(parsed)) dsPhong = parsed;
                } catch (e) { }
            }
        }
        const khopPhong = dsPhong.some(function (p) {
            return String(p || '').trim().toUpperCase() === maPhongDich.toUpperCase();
        });
        if (khopPhong) {
            return {
                tuong_thich: true,
                da_chon_phong: true,
                ly_do: `Tương thích: Phòng ${maPhongDich} nằm trong danh sách phòng chỉ định của thiết bị.`
            };
        }
        return {
            tuong_thich: false,
            da_chon_phong: true,
            ly_do: `Không tương thích với phòng ${maPhongDich}. Thiết bị này chỉ dùng cố định cho phòng: ${dsPhong.join(', ') || 'chỉ định'}.`
        };
    }

    // 3. Phạm vi theo Hãng & Model thiết bị cố định của phòng học
    if (phamVi === 'THEO_THIET_BI') {
        const hangTs = String(taiSan.hang_san_xuat || '').trim();
        const modelTs = String(taiSan.model || '').trim();

        if (!hangTs) {
            return {
                tuong_thich: true,
                da_chon_phong: true,
                ly_do: `Tương thích phòng ${maPhongDich} (Không giới hạn hãng sản xuất cụ thể).`
            };
        }

        let dsTbPhong = [];
        if (phongHoc.thiet_bi_phong) {
            if (Array.isArray(phongHoc.thiet_bi_phong)) {
                dsTbPhong = phongHoc.thiet_bi_phong;
            } else if (typeof phongHoc.thiet_bi_phong === 'string') {
                try {
                    const parsed = JSON.parse(phongHoc.thiet_bi_phong);
                    if (Array.isArray(parsed)) dsTbPhong = parsed;
                } catch (e) { }
            }
        }

        if (!Array.isArray(dsTbPhong) || dsTbPhong.length === 0) {
            return {
                tuong_thich: true,
                da_chon_phong: true,
                ly_do: `Phòng học ${maPhongDich} cho phép mượn thiết bị linh hoạt.`
            };
        }

        for (let i = 0; i < dsTbPhong.length; i++) {
            const tb = dsTbPhong[i] || {};
            const hangTb = String(tb.hang || '').trim();
            const modelTb = String(tb.model || '').trim();

            if (hangTb.toLowerCase() === hangTs.toLowerCase()) {
                if (modelTs !== '' && modelTb !== '') {
                    if (modelTb.toLowerCase() === modelTs.toLowerCase()) {
                        return {
                            tuong_thich: true,
                            da_chon_phong: true,
                            ly_do: `Tương thích phòng ${maPhongDich}: Khớp hoàn hảo với ${tb.ten || 'thiết bị'} (${hangTb} ${modelTb}).`
                        };
                    }
                } else {
                    return {
                        tuong_thich: true,
                        da_chon_phong: true,
                        ly_do: `Tương thích phòng ${maPhongDich}: Cùng hãng ${hangTb} với ${tb.ten || 'thiết bị'} của phòng.`
                    };
                }
            }
        }

        return {
            tuong_thich: false,
            da_chon_phong: true,
            ly_do: `Thiết bị này (Hãng: ${hangTs}${modelTs ? ', Model: ' + modelTs : ''}) không tương thích với bất kỳ thiết bị cố định nào tại phòng ${maPhongDich}.`
        };
    }

    return {
        tuong_thich: true,
        da_chon_phong: true,
        ly_do: 'Tương thích với phòng học.'
    };
};

/**
 * Phát âm thanh "tít" nhẹ bằng Web Audio API khi quét mã QR.
 *
 * @param {boolean} thanhCong true = tiếng tít nhẹ thành công, false = âm trầm cảnh báo/lỗi
 */
let boAmThanhQuetCtx = null;
window.phatAmThanhQuet = function (thanhCong = true) {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        if (!boAmThanhQuetCtx || boAmThanhQuetCtx.state === 'closed') {
            boAmThanhQuetCtx = new AudioCtx();
        }
        if (boAmThanhQuetCtx.state === 'suspended') {
            boAmThanhQuetCtx.resume().catch(function () { });
        }
        const now = boAmThanhQuetCtx.currentTime;
        const osc = boAmThanhQuetCtx.createOscillator();
        const gain = boAmThanhQuetCtx.createGain();
        osc.connect(gain);
        gain.connect(boAmThanhQuetCtx.destination);
        osc.type = 'triangle';

        if (thanhCong) {
            osc.frequency.setValueAtTime(1400, now);
            gain.gain.setValueAtTime(0.001, now);
            gain.gain.linearRampToValueAtTime(0.55, now + 0.01);
            gain.gain.setValueAtTime(0.55, now + 0.09);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.15);
            osc.start(now);
            osc.stop(now + 0.16);
        } else {
            osc.frequency.setValueAtTime(380, now);
            gain.gain.setValueAtTime(0.001, now);
            gain.gain.linearRampToValueAtTime(0.45, now + 0.01);
            gain.gain.setValueAtTime(0.45, now + 0.11);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.18);
            osc.start(now);
            osc.stop(now + 0.19);
        }
    } catch (e) { }
};

/**
 * Hiển thị Popup cân đối 2 dòng ở giữa trên màn hình báo kết quả quét QR thiết bị.
 */
window.hienPopupQuetThietBi = function (tuyChon) {
    const opts = tuyChon || {};
    const loai = opts.loai || 'thanh_cong';
    if (opts.khongAmThanh !== true && typeof window.phatAmThanhBip !== 'function' && typeof window.phatAmThanhQuet === 'function') {
        window.phatAmThanhQuet(loai === 'thanh_cong');
    }
    const tieuDe = opts.tieuDe || (loai === 'thanh_cong' ? 'Đã quét thiết bị thành công' : 'Thiết bị không hợp lệ');
    const maTaiSan = String(opts.maTaiSan || '').trim();
    const tenTaiSan = String(opts.tenTaiSan || '').trim();
    const thoiGian = opts.thoiGian || (loai === 'thanh_cong' ? 2500 : 3800);

    let container = document.getElementById('khungPopupQuetMini');
    if (!container) {
        container = document.createElement('div');
        container.id = 'khungPopupQuetMini';
        container.className = 'khung-popup-quet-mini';
        container.setAttribute('aria-live', 'polite');
        document.body.appendChild(container);
    }

    container.innerHTML = '';

    const classLoai = {
        thanh_cong: 'popup-quet-thanh-cong',
        khong_tuong_thich: 'popup-quet-khong-tuong-thich',
        canh_bao: 'popup-quet-canh-bao',
        loi: 'popup-quet-loi'
    }[loai] || 'popup-quet-thanh-cong';

    const iconName = {
        thanh_cong: 'check-circle-2',
        khong_tuong_thich: 'alert-circle',
        canh_bao: 'alert-triangle',
        loi: 'alert-circle'
    }[loai] || 'check-circle-2';

    const spriteHref = (document.querySelector('svg.bieu-tuong use')?.getAttribute('href') || 'assets/icons/sprite.svg').split('#')[0];

    const popup = document.createElement('div');
    popup.className = 'popup-quet-mini ' + classLoai;
    popup.innerHTML = `
        <div class="popup-quet-icon">
            <svg class="bieu-tuong" aria-hidden="true" focusable="false"><use href="${spriteHref}#${iconName}"/></svg>
        </div>
        <div class="popup-quet-noi-dung">
            <div class="popup-quet-tieu-de"></div>
            <div class="popup-quet-thiet-bi d-none">
                <span class="popup-quet-ma d-none"></span>
                <span class="popup-quet-ten d-none"></span>
            </div>
        </div>
        <button type="button" class="popup-quet-dong" aria-label="Đóng">
            <svg class="bieu-tuong bieu-tuong-sm" aria-hidden="true" focusable="false"><use href="${spriteHref}#x"/></svg>
        </button>
    `;

    popup.querySelector('.popup-quet-tieu-de').textContent = tieuDe;

    if (maTaiSan || tenTaiSan) {
        const tbRow = popup.querySelector('.popup-quet-thiet-bi');
        tbRow.classList.remove('d-none');
        if (maTaiSan) {
            const maEl = popup.querySelector('.popup-quet-ma');
            maEl.textContent = maTaiSan;
            maEl.classList.remove('d-none');
        }
        if (tenTaiSan) {
            const tenEl = popup.querySelector('.popup-quet-ten');
            tenEl.textContent = tenTaiSan;
            tenEl.classList.remove('d-none');
        }
    }

    function dongPopup() {
        if (!popup || popup.dataset.daDong === '1') return;
        popup.dataset.daDong = '1';
        popup.classList.add('dang-an');
        setTimeout(function () {
            if (popup.parentNode) popup.remove();
        }, 180);
    }

    popup.querySelector('.popup-quet-dong').addEventListener('click', dongPopup);
    setTimeout(dongPopup, thoiGian);
    container.appendChild(popup);
};

/**
 * In riêng nội dung biên bản kiểm kê (#khungBienBanIn) chuẩn khổ A4,
 * hoạt động sạch sẽ cả khi mở trực tiếp lẫn khi xem trong modal popup.
 */
window.inBienBanKiemKe = function () {
    const khung = document.getElementById('khungBienBanIn');
    if (!khung) {
        window.print();
        return;
    }

    const iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);

    const tieuDeIn = khung.getAttribute('data-tieu-de-in') || 'Biên bản kiểm kê tài sản';
    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write(`<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<title>${tieuDeIn}</title>
<style>
  @page { size: A4; margin: 14mm 15mm; }
  * { box-sizing: border-box; color: #000000 !important; }
  body {
    margin: 0;
    padding: 0;
    background: #FFFFFF;
    font-family: "Times New Roman", Times, serif;
    font-size: 13.5px;
    line-height: 1.5;
  }
  .bien-ban-hanh-chinh { width: 100%; padding: 0; margin: 0; border: none; }
  .bb-quoc-hieu { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; margin-bottom: 24px; }
  .bb-cot-trai { flex: 0 0 44%; text-align: center; }
  .bb-cot-phai { flex: 0 0 52%; text-align: center; }
  .bb-co-quan { font-size: 12.5px; text-transform: uppercase; }
  .bb-don-vi { font-size: 13px; font-weight: 700; text-transform: uppercase; margin-top: 2px; }
  .bb-gach-ngan { width: 90px; border-bottom: 1px solid #000; margin: 4px auto 7px; }
  .bb-so-hieu { font-size: 13px; }
  .bb-quoc-hieu-chinh { font-size: 13px; font-weight: 700; text-transform: uppercase; }
  .bb-tieu-ngu { font-size: 13.5px; font-weight: 700; margin-top: 2px; }
  .bb-gach-tieu-ngu { width: 165px; border-bottom: 1px solid #000; margin: 4px auto 7px; }
  .bb-ngay-thang { font-size: 13px; font-style: italic; }
  .bb-tieu-de-van-ban { text-align: center; margin-bottom: 18px; }
  .bb-tieu-de-van-ban h2 { font-size: 17px; font-weight: 700; text-transform: uppercase; margin: 0 0 4px; }
  .bb-phu-de { font-size: 13.5px; font-weight: 700; }
  .bb-thong-tin-chung { margin-bottom: 16px; }
  .bb-dong-thong-tin { margin-bottom: 3px; }
  .bb-dong-thong-tin .bb-nhan { font-weight: 700; margin-right: 4px; }
  .bb-muc { font-size: 13.5px; font-weight: 700; text-transform: uppercase; margin: 16px 0 8px; }
  .bb-ghi-chu-rong { font-style: italic; margin: 0 0 12px; }
  .bb-khung-bang { margin-bottom: 14px; }
  .bb-bang { width: 100%; border-collapse: collapse; font-size: 12.5px; line-height: 1.35; }
  .bb-bang th, .bb-bang td { border: 1px solid #000; padding: 5px 7px; vertical-align: middle; background: #FFF; }
  .bb-bang thead th { font-weight: 700; text-align: center; }
  .bb-bang-tong-hop td { text-align: center; font-size: 13.5px; padding: 7px; }
  .bb-bang tr { page-break-inside: avoid; }
  .bb-c-stt { width: 40px; }
  .bb-c-ma { width: 112px; }
  .bb-c-vitri { width: 100px; }
  .bb-c-kq { width: 125px; }
  .bb-can-giua { text-align: center; }
  .bb-ma { white-space: nowrap; font-weight: 700; }
  .bb-ket-luan { margin: 14px 0 22px; text-indent: 24px; }
  .bb-chu-ky { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; text-align: center; page-break-inside: avoid; }
  .bb-chuc-danh { font-size: 12.5px; font-weight: 700; text-transform: uppercase; }
  .bb-huong-dan-ky { font-size: 12px; font-style: italic; margin-top: 2px; }
  .bb-khoang-ky { height: 70px; }
  .bb-ten-nguoi-ky { font-size: 13px; font-weight: 700; }
</style>
</head>
<body>${khung.outerHTML}</body>
</html>`);
    doc.close();

    setTimeout(function () {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
        setTimeout(function () {
            if (iframe.parentNode) iframe.remove();
        }, 1000);
    }, 150);
};

/**
 * Điều khiển ngăn kéo menu điều hướng (Sidebar Drawer) trên thiết bị di động.
 */
(function () {
    function dongMenuMobile() {
        document.body.classList.remove('menu-mobile-mo');
        const btnMo = document.getElementById('btnMoMenuMobile');
        if (btnMo) btnMo.setAttribute('aria-expanded', 'false');
    }

    function moMenuMobile() {
        document.body.classList.add('menu-mobile-mo');
        const btnMo = document.getElementById('btnMoMenuMobile');
        if (btnMo) btnMo.setAttribute('aria-expanded', 'true');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const btnMo = document.getElementById('btnMoMenuMobile');
        const btnDong = document.getElementById('btnDongMenuMobile');
        const lopPhu = document.getElementById('lopPhuSidebarMobile');

        if (btnMo) {
            btnMo.addEventListener('click', function () {
                if (document.body.classList.contains('menu-mobile-mo')) {
                    dongMenuMobile();
                } else {
                    moMenuMobile();
                }
            });
        }
        if (btnDong) btnDong.addEventListener('click', dongMenuMobile);
        if (lopPhu) lopPhu.addEventListener('click', dongMenuMobile);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && document.body.classList.contains('menu-mobile-mo')) {
                dongMenuMobile();
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992 && document.body.classList.contains('menu-mobile-mo')) {
                dongMenuMobile();
            }
        });
    });
})();

/**
 * Render ảnh thu nhỏ thiết bị đồng nhất cho các danh sách render bằng JS.
 */
window.renderAnhThietBi = function (urlAnh, tenTaiSan, kichThuoc) {
    const sz = parseInt(kichThuoc, 10) || 40;
    const alt = String(tenTaiSan || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    if (urlAnh) {
        const src = String(urlAnh).replace(/"/g, '&quot;');
        return `<a href="${src}" target="_blank" title="Bấm xem ảnh phóng to" class="flex-shrink-0 d-block border rounded overflow-hidden shadow-sm" style="width:${sz}px;height:${sz}px;background-color:#f8fafc;"><img src="${src}" alt="${alt}" class="w-100 h-100 object-fit-cover"></a>`;
    }
    const spriteHref = (document.querySelector('svg.bieu-tuong use')?.getAttribute('href') || 'assets/icons/sprite.svg').split('#')[0];
    return `<div class="flex-shrink-0 d-flex align-items-center justify-content-center border rounded bg-light text-muted" style="width:${sz}px;height:${sz}px;background-color:#f8fafc;" title="Chưa có ảnh nhận diện"><svg class="bieu-tuong bieu-tuong-sm text-secondary" aria-hidden="true" focusable="false"><use href="${spriteHref}#package"/></svg></div>`;
};

/**
 * Hệ thống hiệu ứng tương tác nhẹ (60fps): đếm số KPI, sóng chạm nút & thanh tiến trình chuyển trang.
 */
(function () {
    const giamChuyenDong = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function khoiTaoDemSoKpi() {
        if (giamChuyenDong) return;
        const cacSo = document.querySelectorAll('.the-kpi-pha-mau .so-lieu, .the-kpi-pha-mau .kpi-gia-tri, .the-so-lieu .so-lieu, .the-so-lieu .so-lieu-gia-tri');
        cacSo.forEach(function (el, chiSo) {
            if (el.dataset.daDemSo === '1') return;
            const chuoiGoc = (el.textContent || '').trim();
            // Chỉ đếm các số nguyên thuần (có thể có số 0 đệm đầu hoặc dấu chấm/phẩy ngăn nghìn)
            if (!/^\d{1,3}([.,]\d{3})*$/.test(chuoiGoc) && !/^\d+$/.test(chuoiGoc)) return;
            const giaTriDich = parseInt(chuoiGoc.replace(/[.,]/g, ''), 10);
            if (!Number.isFinite(giaTriDich) || giaTriDich <= 0) return;

            el.dataset.daDemSo = '1';
            const coDinhDangNghin = /[.,]/.test(chuoiGoc);
            const demSoKhongDau = !coDinhDangNghin && chuoiGoc.length === 2 && chuoiGoc.startsWith('0');
            const thoiLuong = Math.min(1350, Math.max(920, 840 + giaTriDich * 12));
            const doTre = (chiSo % 4) * 65;
            const batDau = performance.now() + doTre;
            el.textContent = demSoKhongDau ? '00' : '0';

            function buoc(thoiDiem) {
                if (thoiDiem < batDau) {
                    requestAnimationFrame(buoc);
                    return;
                }
                const tienDo = Math.min(1, (thoiDiem - batDau) / thoiLuong);
                const heSo = 1 - Math.pow(1 - tienDo, 3.2);
                const hienTai = Math.round(giaTriDich * heSo);
                if (coDinhDangNghin) {
                    el.textContent = hienTai.toLocaleString('vi-VN');
                } else if (demSoKhongDau) {
                    el.textContent = String(hienTai).padStart(2, '0');
                } else {
                    el.textContent = String(hienTai);
                }
                if (tienDo < 1) {
                    requestAnimationFrame(buoc);
                } else {
                    el.textContent = chuoiGoc;
                }
            }
            requestAnimationFrame(buoc);
        });
    }

    function khoiTaoSongNut() {
        if (giamChuyenDong) return;
        document.addEventListener('pointerdown', function (e) {
            const nut = e.target.closest('.btn-chinh, .btn-nhanh');
            if (!nut || nut.disabled || nut.classList.contains('disabled')) return;
            const rect = nut.getBoundingClientRect();
            const kichThuoc = Math.max(rect.width, rect.height);
            const song = document.createElement('span');
            song.className = 'song-nut-cham';
            song.style.width = kichThuoc + 'px';
            song.style.height = kichThuoc + 'px';
            song.style.left = (e.clientX - rect.left - kichThuoc / 2) + 'px';
            song.style.top = (e.clientY - rect.top - kichThuoc / 2) + 'px';
            nut.appendChild(song);
            song.addEventListener('animationend', function () {
                song.remove();
            }, { once: true });
        });
    }

    function khoiTaoThanhTaiTrang() {
        if (giamChuyenDong) return;
        let thanh = document.querySelector('.thanh-tai-trang');
        if (!thanh) {
            thanh = document.createElement('div');
            thanh.className = 'thanh-tai-trang';
            document.body.appendChild(thanh);
        }

        function batDauTai() {
            thanh.classList.remove('hoan-tat');
            void thanh.offsetWidth;
            thanh.classList.add('dang-tai');
        }

        function ketThucTai() {
            thanh.classList.remove('dang-tai');
            thanh.classList.add('hoan-tat');
        }

        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
            const link = e.target.closest('a[href]');
            if (!link) return;
            const href = link.getAttribute('href') || '';
            if (
                !href ||
                href.startsWith('#') ||
                href.startsWith('javascript:') ||
                href.startsWith('tel:') ||
                href.startsWith('mailto:') ||
                link.target === '_blank' ||
                link.hasAttribute('download') ||
                link.hasAttribute('data-bs-toggle') ||
                link.hasAttribute('data-modal-url')
            ) {
                return;
            }
            batDauTai();
        });

        window.addEventListener('pageshow', ketThucTai);
    }

    document.addEventListener('DOMContentLoaded', function () {
        khoiTaoDemSoKpi();
        khoiTaoSongNut();
        khoiTaoThanhTaiTrang();
    });
})();

/**
 * Hệ thống tương tác Mobile (< 768px): Bottom Nav, Quét QR toàn màn hình + Bottom Sheet,
 * Bảng dạng thẻ, Bộ lọc Bottom Sheet, Form tối ưu 1 tay và Bộ đếm kiểm kê nổi.
 */
(function () {
    function thoatHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // 1. Nút "Thêm" trên bottom nav mở offcanvas sidebar
    function khoiTaoNutThemBottomNav() {
        const nutThem = document.getElementById('btnMoMenuMobileDay');
        if (!nutThem) return;
        nutThem.addEventListener('click', function () {
            document.body.classList.add('menu-mobile-mo');
            const btnMo = document.getElementById('btnMoMenuMobile');
            if (btnMo) btnMo.setAttribute('aria-expanded', 'true');
        });
    }

    // 2. Trình quét QR toàn màn hình + Đèn flash + Bottom sheet kết quả (api/tra-cuu-qr.php)
    function khoiTaoQuetQrMobile() {
        const lopPhu = document.getElementById('lopPhuQuetQrMobile');
        const btnMo = document.getElementById('btnMoQuetQrMobile');
        const btnDong = document.getElementById('btnDongQuetQrMobile');
        const btnFlash = document.getElementById('btnDenFlashQr');
        const video = document.getElementById('videoQrMobile');
        const canvas = document.getElementById('canvasQrMobile');
        const hopLoi = document.getElementById('hopLoiCameraQrMobile');
        const formThuCong = document.getElementById('formTraCuuQrThuCong');
        const inputThuCong = document.getElementById('inputMaQrThuCong');
        const sheet = document.getElementById('sheetKetQuaQr');
        const noiDungSheet = document.getElementById('noiDungKetQuaQr');

        if (!lopPhu || !btnMo) return;

        let stream = null;
        let rafId = null;
        let dangQuet = false;
        let denFlashBat = false;
        let dangTraCuu = false;

        function hienLoiCamera(thongDiep) {
            if (!hopLoi) return;
            hopLoi.innerHTML = thongDiep;
            hopLoi.classList.remove('d-none');
        }

        function anLoiCamera() {
            if (!hopLoi) return;
            hopLoi.classList.add('d-none');
            hopLoi.textContent = '';
        }

        function napThuVienJsQr() {
            if (typeof window.jsQR === 'function') return Promise.resolve();
            const src = lopPhu.getAttribute('data-jsqr-src') || '';
            if (!src) return Promise.resolve();
            return new Promise(function (resolve) {
                const s = document.createElement('script');
                s.src = src;
                s.onload = resolve;
                s.onerror = resolve;
                document.head.appendChild(s);
            });
        }

        function tatCamera() {
            dangQuet = false;
            if (rafId) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
            if (stream) {
                stream.getTracks().forEach(function (t) { t.stop(); });
                stream = null;
            }
            if (video) video.srcObject = null;
            denFlashBat = false;
            if (btnFlash) {
                btnFlash.classList.add('d-none');
                btnFlash.setAttribute('aria-pressed', 'false');
            }
        }

        function dongTrinhQuet() {
            tatCamera();
            anLoiCamera();
            if (sheet) sheet.classList.add('d-none');
            lopPhu.classList.add('d-none');
            document.body.classList.remove('menu-mobile-mo');
        }

        function quetKhungHinh() {
            if (!dangQuet || !video || !canvas) return;
            if (video.readyState === video.HAVE_ENOUGH_DATA && typeof window.jsQR === 'function') {
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                if (ctx && canvas.width > 0 && canvas.height > 0) {
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const code = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
                    if (code && code.data && code.data.trim() !== '') {
                        dangQuet = false;
                        if (navigator.vibrate) {
                            try { navigator.vibrate(80); } catch (e) { }
                        }
                        traCuuMaQr(code.data.trim());
                        return;
                    }
                }
            }
            rafId = requestAnimationFrame(quetKhungHinh);
        }

        async function batCamera() {
            anLoiCamera();
            await napThuVienJsQr();

            if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                hienLoiCamera('<strong>Không thể mở camera:</strong> Trình duyệt điện thoại yêu cầu chạy hệ thống qua <strong>HTTPS</strong>. Bạn có thể nhập mã tài sản thủ công bên dưới.');
                return;
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                hienLoiCamera('<strong>Trình duyệt không hỗ trợ camera.</strong> Vui lòng nhập mã tài sản thủ công bên dưới.');
                return;
            }

            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
                    audio: false
                });
                video.srcObject = stream;
                video.setAttribute('playsinline', 'true');
                await video.play();
                dangQuet = true;

                // Kiểm tra hỗ trợ đèn flash (torch)
                const track = stream.getVideoTracks()[0];
                if (track && typeof track.getCapabilities === 'function' && btnFlash) {
                    const caps = track.getCapabilities();
                    if (caps && caps.torch) {
                        btnFlash.classList.remove('d-none');
                    }
                }

                rafId = requestAnimationFrame(quetKhungHinh);
            } catch (err) {
                hienLoiCamera('<strong>Không mở được camera.</strong> Hãy cấp quyền truy cập Camera cho trình duyệt (và đảm bảo chạy qua <strong>HTTPS</strong> trên điện thoại), hoặc nhập mã thủ công bên dưới.');
            }
        }

        async function traCuuMaQr(ma) {
            if (!ma || dangTraCuu || !sheet || !noiDungSheet) return;
            dangTraCuu = true;
            const apiUrl = lopPhu.getAttribute('data-api-tra-cuu') || '';
            noiDungSheet.innerHTML = '<div class="text-center py-4 text-muted small">Đang tra cứu mã <strong>' + thoatHtml(ma) + '</strong>...</div>';
            sheet.classList.remove('d-none');

            try {
                const res = await fetch(apiUrl + '?ma_qr=' + encodeURIComponent(ma), {
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const json = await res.json();
                hienThiKetQuaSheet(ma, json);
            } catch (e) {
                noiDungSheet.innerHTML = '<div class="alert alert-danger mb-3">Không thể kết nối máy chủ để tra cứu mã QR.</div>'
                    + '<button type="button" class="btn btn-chinh w-100" id="btnQuetTiepSheet">Quét tiếp</button>';
                ganNutQuetTiep();
            } finally {
                dangTraCuu = false;
            }
        }

        function ganNutQuetTiep() {
            const btnTiep = document.getElementById('btnQuetTiepSheet');
            if (!btnTiep) return;
            btnTiep.addEventListener('click', function () {
                sheet.classList.add('d-none');
                if (stream) {
                    dangQuet = true;
                    rafId = requestAnimationFrame(quetKhungHinh);
                }
            });
        }

        function hienThiKetQuaSheet(ma, json) {
            const coQuyenMuon = lopPhu.getAttribute('data-quyen-muon') === '1';
            const coQuyenDc = lopPhu.getAttribute('data-quyen-dieu-chuyen') === '1';
            const coQuyenKk = lopPhu.getAttribute('data-quyen-kiem-ke') === '1';

            if (!json || !json.thanh_cong) {
                const loi = (json && (json.loi || json.thong_diep)) || ('Không tìm thấy thông tin cho mã ' + ma);
                noiDungSheet.innerHTML =
                    '<div class="alert alert-danger mb-3">' + thoatHtml(loi) + '</div>' +
                    '<button type="button" class="btn btn-chinh w-100" id="btnQuetTiepSheet">Quét mã khác</button>';
                ganNutQuetTiep();
                return;
            }

            if (json.loai === 'TAI_SAN' && json.du_lieu) {
                const ts = json.du_lieu;
                const ttMap = {
                    SAN_SANG: ['Sẵn sàng', 'huy-hieu-thanh-cong'],
                    DANG_MUON: ['Đang mượn', 'huy-hieu-chinh'],
                    BAO_TRI: ['Bảo trì', 'huy-hieu-canh-bao'],
                    NGUNG_SU_DUNG: ['Ngừng sử dụng', 'huy-hieu-nguy-hiem']
                };
                const tt = ttMap[ts.trang_thai] || [ts.trang_thai || '---', 'huy-hieu-xam'];
                const urlChiTiet = lopPhu.getAttribute('data-url-chi-tiet-ts') + '?id=' + encodeURIComponent(ts.id);
                const urlMuon = lopPhu.getAttribute('data-url-muon') + '?ma_qr=' + encodeURIComponent(ts.ma_tai_san || ma);
                const urlTra = lopPhu.getAttribute('data-url-tra') + '?ma_qr=' + encodeURIComponent(ts.ma_tai_san || ma);
                const urlDc = lopPhu.getAttribute('data-url-dieu-chuyen') + '?tai_san_id=' + encodeURIComponent(ts.id);

                let cacNut = '';
                if (coQuyenMuon && json.co_the_muon) {
                    cacNut += '<a href="' + urlMuon + '" class="btn btn-chinh">Mượn</a>';
                }
                if (coQuyenMuon && ts.trang_thai === 'DANG_MUON') {
                    cacNut += '<a href="' + urlTra + '" class="btn btn-chinh">Nhận trả</a>';
                }
                if (coQuyenDc && (ts.trang_thai === 'SAN_SANG' || ts.trang_thai === 'DANG_MUON') && ts.tinh_trang === 'TOT') {
                    cacNut += '<a href="' + urlDc + '" class="btn btn-phu">Điều chuyển</a>';
                }
                cacNut += '<a href="' + urlChiTiet + '" class="btn btn-phu">Xem chi tiết</a>';

                noiDungSheet.innerHTML =
                    '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
                    '<div>' +
                    '<div class="text-primary fw-bold small">' + thoatHtml(ts.ma_tai_san) + '</div>' +
                    '<div class="fw-bold text-dark fs-6">' + thoatHtml(ts.ten_tai_san) + '</div>' +
                    '<div class="text-muted small">' + thoatHtml(ts.ten_loai || '') + (ts.ten_phong_truc ? ' · ' + thoatHtml(ts.ten_phong_truc) : '') + '</div>' +
                    '</div>' +
                    '<span class="huy-hieu ' + tt[1] + '">' + thoatHtml(tt[0]) + '</span>' +
                    '</div>' +
                    '<div class="d-grid gap-2 mt-3" style="grid-template-columns: repeat(2, minmax(0, 1fr));">' + cacNut + '</div>' +
                    '<button type="button" class="btn btn-link text-muted w-100 mt-2" id="btnQuetTiepSheet">Quét tiếp mã khác</button>';
                ganNutQuetTiep();
                return;
            }

            if (json.loai === 'PHIEU_MUON' && json.du_lieu) {
                const pm = json.du_lieu;
                const urlCt = lopPhu.getAttribute('data-url-chi-tiet-pm') + '?id=' + encodeURIComponent(pm.id);
                const urlTra = lopPhu.getAttribute('data-url-tra') + '?ma_phieu=' + encodeURIComponent(pm.ma_phieu_muon || pm.ma_phieu || ma);
                const daTra = pm.trang_thai === 'DA_TRA';
                const nutTra = (!daTra && coQuyenMuon) ? '<a href="' + urlTra + '" class="btn btn-chinh">Nhận trả</a>' : '';
                const huyHieuPm = daTra
                    ? '<span class="huy-hieu huy-hieu-thanh-cong">Đã trả đủ</span>'
                    : '<span class="huy-hieu huy-hieu-chinh">Đang mượn</span>';
                noiDungSheet.innerHTML =
                    '<div class="d-flex justify-content-between align-items-start gap-2 mb-3">' +
                    '<div>' +
                    '<div class="text-primary fw-bold small">PHIẾU MƯỢN</div>' +
                    '<div class="fw-bold text-dark fs-6">' + thoatHtml(pm.ma_phieu_muon || pm.ma_phieu || ma) + '</div>' +
                    '<div class="text-muted small">Người mượn: ' + thoatHtml(pm.ten_nguoi_muon || '---') + (pm.ma_phong ? ' · P. ' + thoatHtml(pm.ma_phong) : '') + '</div>' +
                    '</div>' +
                    huyHieuPm +
                    '</div>' +
                    '<div class="d-grid gap-2" style="grid-template-columns: repeat(' + (nutTra ? 2 : 1) + ', minmax(0, 1fr));">' +
                    nutTra +
                    '<a href="' + urlCt + '" class="btn ' + (nutTra ? 'btn-phu' : 'btn-chinh') + '">Xem chi tiết</a>' +
                    '</div>' +
                    '<button type="button" class="btn btn-link text-muted w-100 mt-2" id="btnQuetTiepSheet">Quét tiếp</button>';
                ganNutQuetTiep();
                return;
            }

            if (json.loai === 'DIEU_CHUYEN' && json.du_lieu) {
                const dc = json.du_lieu;
                const urlCt = lopPhu.getAttribute('data-url-chi-tiet-dc') + '?id=' + encodeURIComponent(dc.id);
                const loTrinh = (dc.ma_phong_di && dc.ma_phong_den)
                    ? '<div class="text-muted small">Từ ' + thoatHtml(dc.ma_phong_di) + ' → ' + thoatHtml(dc.ma_phong_den) + '</div>'
                    : '';
                noiDungSheet.innerHTML =
                    '<div class="mb-3">' +
                    '<div class="text-primary fw-bold small">PHIẾU ĐIỀU CHUYỂN</div>' +
                    '<div class="fw-bold text-dark fs-6">' + thoatHtml(dc.ma_dieu_chuyen || ma) + '</div>' +
                    loTrinh +
                    '</div>' +
                    '<a href="' + urlCt + '" class="btn btn-chinh w-100">Xem chi tiết phiếu</a>' +
                    '<button type="button" class="btn btn-link text-muted w-100 mt-2" id="btnQuetTiepSheet">Quét tiếp</button>';
                ganNutQuetTiep();
                return;
            }

            if (json.loai === 'KIEM_KE' && json.du_lieu) {
                const kk = json.du_lieu;
                const urlCt = lopPhu.getAttribute('data-url-chi-tiet-kk') + '?id=' + encodeURIComponent(kk.id);
                const urlTh = lopPhu.getAttribute('data-url-thuc-hien-kk') + '?id=' + encodeURIComponent(kk.id);
                const dangKk = kk.trang_thai === 'DANG_KIEM_KE';
                const nutTh = (dangKk && coQuyenKk) ? '<a href="' + urlTh + '" class="btn btn-chinh">Thực hiện kiểm kê</a>' : '';
                noiDungSheet.innerHTML =
                    '<div class="mb-3">' +
                    '<div class="text-primary fw-bold small">ĐỢT KIỂM KÊ</div>' +
                    '<div class="fw-bold text-dark fs-6">' + thoatHtml(kk.ma_dot_kiem_ke || ma) + '</div>' +
                    '<div class="text-muted small">' + thoatHtml(kk.ten_dot_kiem_ke || '') + (kk.ten_phong_truc ? ' · ' + thoatHtml(kk.ten_phong_truc) : '') + '</div>' +
                    '</div>' +
                    '<div class="d-grid gap-2" style="grid-template-columns: repeat(' + (nutTh ? 2 : 1) + ', minmax(0, 1fr));">' +
                    nutTh +
                    '<a href="' + urlCt + '" class="btn ' + (nutTh ? 'btn-phu' : 'btn-chinh') + '">Xem biên bản</a>' +
                    '</div>' +
                    '<button type="button" class="btn btn-link text-muted w-100 mt-2" id="btnQuetTiepSheet">Quét tiếp</button>';
                ganNutQuetTiep();
                return;
            }

            if (json.loai === 'SU_CO' && json.du_lieu) {
                const sc = json.du_lieu;
                const urlCt = lopPhu.getAttribute('data-url-chi-tiet-sc') + '?id=' + encodeURIComponent(sc.id);
                noiDungSheet.innerHTML =
                    '<div class="mb-3">' +
                    '<div class="text-danger fw-bold small">SỰ CỐ THIẾT BỊ</div>' +
                    '<div class="fw-bold text-dark fs-6">' + thoatHtml(sc.ma_su_co || ma) + '</div>' +
                    '<div class="text-muted small">' + thoatHtml(sc.ma_tai_san || '') + (sc.ten_tai_san ? ' · ' + thoatHtml(sc.ten_tai_san) : '') + '</div>' +
                    '</div>' +
                    '<a href="' + urlCt + '" class="btn btn-chinh w-100">Xem chi tiết sự cố</a>' +
                    '<button type="button" class="btn btn-link text-muted w-100 mt-2" id="btnQuetTiepSheet">Quét tiếp</button>';
                ganNutQuetTiep();
                return;
            }

            if (json.loai === 'PHONG_HOC' && json.du_lieu) {
                const ph = json.du_lieu;
                const urlTs = lopPhu.getAttribute('data-url-tai-san') + '?tu_khoa=' + encodeURIComponent(ph.ma_phong || ma);
                const urlMuon = lopPhu.getAttribute('data-url-muon');
                noiDungSheet.innerHTML =
                    '<div class="mb-3">' +
                    '<div class="text-primary fw-bold small">PHÒNG HỌC</div>' +
                    '<div class="fw-bold text-dark fs-6">' + thoatHtml(ph.ma_phong || ma) + (ph.ten_phong ? ' · ' + thoatHtml(ph.ten_phong) : '') + '</div>' +
                    (ph.toa_nha ? '<div class="text-muted small">Tòa nhà: ' + thoatHtml(ph.toa_nha) + '</div>' : '') +
                    '</div>' +
                    '<div class="d-grid gap-2" style="grid-template-columns: repeat(' + (coQuyenMuon ? 2 : 1) + ', minmax(0, 1fr));">' +
                    (coQuyenMuon ? '<a href="' + urlMuon + '" class="btn btn-chinh">Lập phiếu mượn</a>' : '') +
                    '<a href="' + urlTs + '" class="btn ' + (coQuyenMuon ? 'btn-phu' : 'btn-chinh') + '">Thiết bị của phòng</a>' +
                    '</div>' +
                    '<button type="button" class="btn btn-link text-muted w-100 mt-2" id="btnQuetTiepSheet">Quét tiếp</button>';
                ganNutQuetTiep();
                return;
            }

            if (json.loai === 'NGUOI_MUON' && json.du_lieu) {
                const nm = json.du_lieu;
                const urlCt = lopPhu.getAttribute('data-url-chi-tiet-nm') + '?id=' + encodeURIComponent(nm.id);
                const urlMuon = lopPhu.getAttribute('data-url-muon') + '?ma_so=' + encodeURIComponent(nm.ma_so_truong || ma);
                noiDungSheet.innerHTML =
                    '<div class="mb-3">' +
                    '<div class="text-primary fw-bold small">NGƯỜI MƯỢN</div>' +
                    '<div class="fw-bold text-dark fs-6">' + thoatHtml(nm.ho_ten || '---') + '</div>' +
                    '<div class="text-muted small">' + thoatHtml(nm.ma_so_truong || ma) + (nm.lop_don_vi ? ' · ' + thoatHtml(nm.lop_don_vi) : '') + '</div>' +
                    '</div>' +
                    '<div class="d-grid gap-2" style="grid-template-columns: repeat(' + (coQuyenMuon ? 2 : 1) + ', minmax(0, 1fr));">' +
                    (coQuyenMuon ? '<a href="' + urlMuon + '" class="btn btn-chinh">Lập phiếu mượn</a>' : '') +
                    '<a href="' + urlCt + '" class="btn ' + (coQuyenMuon ? 'btn-phu' : 'btn-chinh') + '">Xem hồ sơ</a>' +
                    '</div>' +
                    '<button type="button" class="btn btn-link text-muted w-100 mt-2" id="btnQuetTiepSheet">Quét tiếp</button>';
                ganNutQuetTiep();
                return;
            }

            noiDungSheet.innerHTML =
                '<div class="alert alert-info mb-3">Đã quét mã: <strong>' + thoatHtml(ma) + '</strong></div>' +
                '<button type="button" class="btn btn-chinh w-100" id="btnQuetTiepSheet">Quét tiếp</button>';
            ganNutQuetTiep();
        }

        btnMo.addEventListener('click', function () {
            lopPhu.classList.remove('d-none');
            if (sheet) sheet.classList.add('d-none');
            batCamera();
        });

        if (btnDong) {
            btnDong.addEventListener('click', dongTrinhQuet);
        }

        if (btnFlash) {
            btnFlash.addEventListener('click', async function () {
                if (!stream) return;
                const track = stream.getVideoTracks()[0];
                if (!track || typeof track.applyConstraints !== 'function') return;
                try {
                    denFlashBat = !denFlashBat;
                    await track.applyConstraints({ advanced: [{ torch: denFlashBat }] });
                    btnFlash.setAttribute('aria-pressed', denFlashBat ? 'true' : 'false');
                } catch (e) {
                    denFlashBat = false;
                }
            });
        }

        if (formThuCong && inputThuCong) {
            formThuCong.addEventListener('submit', function (e) {
                e.preventDefault();
                const ma = inputThuCong.value.trim();
                if (!ma) return;
                dangQuet = false;
                traCuuMaQr(ma);
            });
        }
    }

    // 3. Chuyển bảng danh sách sang danh sách thẻ trên mobile bằng data-label tự động
    function chuanHoaBangMobile() {
        const cacBang = document.querySelectorAll('main.noi-dung-chinh table.bang-du-lieu, main.noi-dung-chinh .the-danh-sach-tai-san-cuon table, main.noi-dung-chinh table.ct-bang-gan-day');
        cacBang.forEach(function (tbl) {
            if (tbl.classList.contains('bb-bang') || tbl.closest('.bien-ban-hanh-chinh')) return;
            const headers = Array.from(tbl.querySelectorAll('thead th')).map(function (th) {
                return (th.textContent || '').replace(/\s+/g, ' ').trim();
            });
            if (headers.length < 3) return;
            tbl.classList.add('bang-the-mobile');

            tbl.querySelectorAll('tbody tr').forEach(function (tr) {
                const cells = Array.from(tr.children);
                if (cells.length === 1 && cells[0].hasAttribute('colspan')) return;
                let daGanChinh = false;
                cells.forEach(function (td, idx) {
                    const nhan = headers[idx] || '';
                    const nhanLower = nhan.toLowerCase();
                    if (td.querySelector('input[type="checkbox"]') && nhan === '') {
                        td.classList.add('td-an-mobile');
                        return;
                    }
                    if (nhanLower === 'stt') {
                        td.classList.add('td-an-mobile');
                        return;
                    }
                    if (nhanLower.includes('tên tài sản') || nhanLower.includes('tên thiết bị') || td.querySelector('img')) {
                        td.classList.add('td-ten-thiet-bi-mobile');
                        return;
                    }
                    if (!daGanChinh && (nhanLower.includes('mã') || nhanLower.includes('đợt') || nhanLower.includes('người mượn') || nhanLower.includes('tên'))) {
                        td.classList.add('td-chinh-mobile');
                        daGanChinh = true;
                        return;
                    }
                    if (nhanLower.includes('thao tác') || nhanLower.includes('hành động') || idx === cells.length - 1 && td.querySelector('a.btn, button.btn, a.btn-vien-thuoc')) {
                        td.classList.add('td-hanh-dong-mobile');
                        return;
                    }
                    if (nhan) {
                        td.setAttribute('data-label', nhan);
                    }
                });
            });
        });
    }

    // 4. Gom bộ lọc danh sách vào nút "Lọc" mở bottom sheet trên mobile (< 768px)
    function khoiTaoBoLocMobile() {
        const mq = window.matchMedia('(max-width: 767.98px)');
        const cacFormLoc = Array.from(document.querySelectorAll('main.noi-dung-chinh form[method="GET"], main.noi-dung-chinh form:not([method])')).filter(function (f) {
            const coTim = f.querySelector('input[name="tu_khoa"], input[name="q"], input[type="search"]');
            const coLocThem = f.querySelectorAll('select, input[type="date"], input[data-bo-chon-ngay="1"]').length > 0;
            return Boolean(coTim && coLocThem);
        });
        if (cacFormLoc.length === 0) return;

        cacFormLoc.forEach(function (form) {
            if (form.dataset.daGanLocMob === '1') return;
            form.dataset.daGanLocMob = '1';

            const inputTim = form.querySelector('input[name="tu_khoa"], input[name="q"], input[type="search"]');
            const cotTim = inputTim ? (inputTim.closest('[class*="col-"]') || inputTim.parentElement) : null;
            if (!cotTim) return;

            const cacTruongPhu = Array.from(form.querySelectorAll('select, input[type="date"], input[data-bo-chon-ngay="1"]'));
            let soDangLoc = 0;
            cacTruongPhu.forEach(function (el) {
                if (el.value && el.value.trim() !== '') soDangLoc++;
            });

            const thanhMob = document.createElement('div');
            thanhMob.className = 'thanh-loc-mob-gom d-md-none';

            const inputSao = document.createElement('input');
            inputSao.type = 'search';
            inputSao.className = 'form-control o-tim-mob-chinh';
            inputSao.placeholder = inputTim.placeholder || 'Tìm kiếm...';
            inputSao.value = inputTim.value || '';
            inputSao.setAttribute('aria-label', 'Tìm kiếm nhanh');

            let timerTim = null;
            inputSao.addEventListener('input', function () {
                inputTim.value = inputSao.value;
            });
            inputSao.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    clearTimeout(timerTim);
                    form.submit();
                }
            });

            const btnLoc = document.createElement('button');
            btnLoc.type = 'button';
            btnLoc.className = 'btn btn-phu nut-mo-loc-mob';
            btnLoc.innerHTML = '<span>Lọc' + (soDangLoc > 0 ? ' (' + soDangLoc + ')' : '') + '</span>';

            thanhMob.appendChild(inputSao);
            thanhMob.appendChild(btnLoc);
            form.parentNode.insertBefore(thanhMob, form);

            // Tạo bottom sheet lọc
            const overlay = document.createElement('div');
            overlay.className = 'bo-loc-sheet-overlay d-none';
            const sheet = document.createElement('div');
            sheet.className = 'bo-loc-sheet';
            sheet.innerHTML =
                '<div class="qr-mob-sheet-tay-nam"></div>' +
                '<div class="d-flex justify-content-between align-items-center mb-3">' +
                '<h3 class="h6 fw-bold mb-0">Bộ lọc danh sách</h3>' +
                '<button type="button" class="btn-close" aria-label="Đóng bộ lọc"></button>' +
                '</div>' +
                '<div class="bo-loc-sheet-than"></div>';
            overlay.appendChild(sheet);
            document.body.appendChild(overlay);

            const thanSheet = sheet.querySelector('.bo-loc-sheet-than');
            const nutDongSheet = sheet.querySelector('.btn-close');
            const neoGoc = document.createComment('vi-tri-form-loc-goc');
            form.parentNode.insertBefore(neoGoc, form);

            function capNhatHienThiForm() {
                if (mq.matches) {
                    if (!overlay.classList.contains('d-none')) return;
                    form.classList.add('d-none');
                } else {
                    if (form.parentNode !== neoGoc.parentNode) {
                        neoGoc.parentNode.insertBefore(form, neoGoc.nextSibling);
                    }
                    form.classList.remove('d-none');
                    overlay.classList.add('d-none');
                }
            }

            btnLoc.addEventListener('click', function () {
                form.classList.remove('d-none');
                thanSheet.appendChild(form);
                overlay.classList.remove('d-none');
            });

            function dongSheetLoc() {
                overlay.classList.add('d-none');
                if (mq.matches) {
                    neoGoc.parentNode.insertBefore(form, neoGoc.nextSibling);
                    form.classList.add('d-none');
                }
            }

            nutDongSheet.addEventListener('click', dongSheetLoc);
            overlay.addEventListener('click', function (e) {
                if (e.target === overlay) dongSheetLoc();
            });

            capNhatHienThiForm();
            mq.addEventListener('change', capNhatHienThiForm);
        });
    }

    // 5. Tối ưu inputmode & nút Lưu dính đáy cho form trên mobile
    function toiUuFormMobile() {
        document.querySelectorAll('input[name*="dien_thoai"], input[name*="sdt"], input[type="tel"]').forEach(function (inp) {
            if (!inp.getAttribute('inputmode')) inp.setAttribute('inputmode', 'tel');
        });
        document.querySelectorAll('input[type="number"]').forEach(function (inp) {
            if (!inp.getAttribute('inputmode')) inp.setAttribute('inputmode', 'numeric');
        });

        document.querySelectorAll('main.noi-dung-chinh form[method="POST"]').forEach(function (form) {
            if (form.closest('table') || form.closest('.modal')) return;
            const nutGui = form.querySelector('button[type="submit"]');
            if (!nutGui) return;
            const khoiNut = nutGui.closest('.d-flex, .card-footer, .hanh-dong-form');
            if (khoiNut && !khoiNut.classList.contains('nut-luu-dinh-mobile')) {
                khoiNut.classList.add('nut-luu-dinh-mobile');
            }
        });
    }

    // 6. Đồng bộ bộ đếm kiểm kê nổi trên mobile khi quét liên tục
    function dongBoBoDemKiemKeMobile() {
        const kpiDa = document.getElementById('kpiDaKiem');
        const kpiTong = document.getElementById('kpiPhaiKiem');
        const mobDa = document.getElementById('kkMobDaKiem');
        const mobTong = document.getElementById('kkMobTongKiem');
        const thanh = document.getElementById('kkMobTienDoThanh');
        if (!kpiDa || !kpiTong || !mobDa || !mobTong) return;

        function capNhat() {
            const da = parseInt((kpiDa.textContent || '0').replace(/[^\d]/g, ''), 10) || 0;
            const tong = parseInt((kpiTong.textContent || '0').replace(/[^\d]/g, ''), 10) || 0;
            mobDa.textContent = String(da);
            mobTong.textContent = String(tong);
            if (thanh) {
                const pt = tong > 0 ? Math.min(100, Math.round((da / tong) * 100)) : 0;
                thanh.style.width = pt + '%';
            }
        }

        const obs = new MutationObserver(capNhat);
        obs.observe(kpiDa, { childList: true, characterData: true, subtree: true });
        obs.observe(kpiTong, { childList: true, characterData: true, subtree: true });
        capNhat();
    }

    document.addEventListener('DOMContentLoaded', function () {
        khoiTaoNutThemBottomNav();
        khoiTaoQuetQrMobile();
        chuanHoaBangMobile();
        khoiTaoBoLocMobile();
        toiUuFormMobile();
        dongBoBoDemKiemKeMobile();
    });
})();

// =========================================================================
// BỘ CHỌN NGÀY / NGÀY GIỜ CHUẨN VIỆT NAM (dd/mm/yyyy & dd/mm/yyyy HH:mm)
// Tự động chuyển mọi input[type="date"] và input[type="datetime-local"]
// sang hiển thị & nhập liệu theo định dạng ngày/tháng/năm, vẫn giữ nguyên
// giá trị ISO (YYYY-MM-DD / YYYY-MM-DDTHH:mm) gửi lên máy chủ.
// =========================================================================
(function () {
    'use strict';

    const TEN_THANG = [
        'Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6',
        'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'
    ];
    const TEN_THU = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function laNgayHopLe(nam, thang, ngay) {
        if (!Number.isInteger(nam) || !Number.isInteger(thang) || !Number.isInteger(ngay)) return false;
        if (nam < 1900 || nam > 2100 || thang < 1 || thang > 12 || ngay < 1 || ngay > 31) return false;
        const d = new Date(nam, thang - 1, ngay);
        return d.getFullYear() === nam && d.getMonth() === thang - 1 && d.getDate() === ngay;
    }

    function isoSangPhanTu(iso, laNgayGio) {
        if (!iso || typeof iso !== 'string') return null;
        const s = iso.trim();
        if (laNgayGio) {
            const m = s.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/);
            if (!m) return null;
            const y = parseInt(m[1], 10), mo = parseInt(m[2], 10), d = parseInt(m[3], 10);
            const h = m[4] !== undefined ? parseInt(m[4], 10) : 0;
            const mi = m[5] !== undefined ? parseInt(m[5], 10) : 0;
            if (!laNgayHopLe(y, mo, d) || h < 0 || h > 23 || mi < 0 || mi > 59) return null;
            return { y, mo, d, h, mi };
        }
        const m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!m) return null;
        const y = parseInt(m[1], 10), mo = parseInt(m[2], 10), d = parseInt(m[3], 10);
        if (!laNgayHopLe(y, mo, d)) return null;
        return { y, mo, d, h: 0, mi: 0 };
    }

    function phanTuSangHienThi(p, laNgayGio) {
        if (!p) return '';
        const ngayStr = `${pad2(p.d)}/${pad2(p.mo)}/${p.y}`;
        return laNgayGio ? `${ngayStr} ${pad2(p.h)}:${pad2(p.mi)}` : ngayStr;
    }

    function phanTuSangIso(p, laNgayGio) {
        if (!p) return '';
        const ngayIso = `${p.y}-${pad2(p.mo)}-${pad2(p.d)}`;
        return laNgayGio ? `${ngayIso}T${pad2(p.h)}:${pad2(p.mi)}` : ngayIso;
    }

    function docChuoiHienThi(str, laNgayGio) {
        const s = (str || '').trim();
        if (!s) return { rong: true, p: null };

        if (laNgayGio) {
            const m = s.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})(?:\s+(\d{1,2}):(\d{1,2}))?$/);
            if (!m) return { rong: false, p: null };
            const d = parseInt(m[1], 10), mo = parseInt(m[2], 10), y = parseInt(m[3], 10);
            const h = m[4] !== undefined ? parseInt(m[4], 10) : 0;
            const mi = m[5] !== undefined ? parseInt(m[5], 10) : 0;
            if (!laNgayHopLe(y, mo, d) || h < 0 || h > 23 || mi < 0 || mi > 59) {
                return { rong: false, p: null };
            }
            return { rong: false, p: { y, mo, d, h, mi } };
        }

        const m = s.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
        if (!m) return { rong: false, p: null };
        const d = parseInt(m[1], 10), mo = parseInt(m[2], 10), y = parseInt(m[3], 10);
        if (!laNgayHopLe(y, mo, d)) return { rong: false, p: null };
        return { rong: false, p: { y, mo, d, h: 0, mi: 0 } };
    }

    // Popup dùng chung duy nhất cho toàn trang
    let popupEl = null;
    let trangThaiDangMo = null; // { orig, hienThi, laNgayGio, namXem, thangXem, gioChon, phutChon }

    function taoPopupNeuChuaCo() {
        if (popupEl) return popupEl;
        popupEl = document.createElement('div');
        popupEl.className = 'bo-chon-ngay-popup d-none';
        popupEl.setAttribute('role', 'dialog');
        popupEl.setAttribute('aria-label', 'Chọn ngày tháng');
        document.body.appendChild(popupEl);

        popupEl.addEventListener('mousedown', function (e) {
            // Không làm mất focus ô nhập khi bấm trong popup trừ select
            if (!(e.target instanceof HTMLSelectElement)) {
                e.preventDefault();
            }
        });

        document.addEventListener('mousedown', function (e) {
            if (!trangThaiDangMo || popupEl.classList.contains('d-none')) return;
            const target = e.target;
            if (popupEl.contains(target)) return;
            if (trangThaiDangMo.wrap && trangThaiDangMo.wrap.contains(target)) return;
            dongPopup();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && trangThaiDangMo && !popupEl.classList.contains('d-none')) {
                dongPopup();
            }
        });

        window.addEventListener('resize', function () {
            if (trangThaiDangMo && !popupEl.classList.contains('d-none')) {
                datViTriPopup();
            }
        });

        window.addEventListener('scroll', function () {
            if (trangThaiDangMo && !popupEl.classList.contains('d-none')) {
                datViTriPopup();
            }
        }, true);

        return popupEl;
    }

    function dongPopup() {
        if (popupEl) {
            popupEl.classList.add('d-none');
        }
        trangThaiDangMo = null;
    }

    function datViTriPopup() {
        if (!popupEl || !trangThaiDangMo) return;
        const rect = trangThaiDangMo.hienThi.getBoundingClientRect();
        const pw = popupEl.offsetWidth || 286;
        const ph = popupEl.offsetHeight || 310;
        const vw = window.innerWidth;
        const vh = window.innerHeight;

        let top = rect.bottom + 6;
        if (top + ph > vh - 8 && rect.top - ph - 6 > 8) {
            top = rect.top - ph - 6;
        }
        if (top + ph > vh - 8) {
            top = Math.max(8, vh - ph - 8);
        }

        let left = rect.left;
        if (left + pw > vw - 8) {
            left = Math.max(8, rect.right - pw);
        }
        if (left < 8) left = 8;

        popupEl.style.top = top + 'px';
        popupEl.style.left = left + 'px';
    }

    function capNhatGiaTriTuPhanTu(state, p, phatSuKien) {
        const isoMoi = p ? phanTuSangIso(p, state.laNgayGio) : '';
        const hienThiMoi = p ? phanTuSangHienThi(p, state.laNgayGio) : '';
        const daThayDoi = state.orig.value !== isoMoi;
        state.orig.value = isoMoi;
        state.hienThi.value = hienThiMoi;
        if (phatSuKien && daThayDoi) {
            state.orig.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function vePopup() {
        if (!popupEl || !trangThaiDangMo) return;
        const st = trangThaiDangMo;
        const dangChon = isoSangPhanTu(st.orig.value, st.laNgayGio);
        const homNay = new Date();
        const hnY = homNay.getFullYear(), hnM = homNay.getMonth() + 1, hnD = homNay.getDate();

        const namMin = Math.min(2000, st.namXem - 10);
        const namMax = Math.max(hnY + 5, st.namXem + 10);

        let optThang = '';
        for (let m = 1; m <= 12; m++) {
            optThang += `<option value="${m}" ${m === st.thangXem ? 'selected' : ''}>${TEN_THANG[m - 1]}</option>`;
        }
        let optNam = '';
        for (let y = namMax; y >= namMin; y--) {
            optNam += `<option value="${y}" ${y === st.namXem ? 'selected' : ''}>${y}</option>`;
        }

        // Tính ngày đầu tuần (T2 = 0 .. CN = 6)
        const ngayDauThang = new Date(st.namXem, st.thangXem - 1, 1);
        const thuDau = (ngayDauThang.getDay() + 6) % 7;
        const soNgayThang = new Date(st.namXem, st.thangXem, 0).getDate();
        const soNgayThangTruoc = new Date(st.namXem, st.thangXem - 1, 0).getDate();

        let oNgayHtml = '';
        for (let i = thuDau - 1; i >= 0; i--) {
            const d = soNgayThangTruoc - i;
            let mPrev = st.thangXem - 1, yPrev = st.namXem;
            if (mPrev < 1) { mPrev = 12; yPrev--; }
            oNgayHtml += `<button type="button" class="bo-chon-ngay-o khac-thang" data-y="${yPrev}" data-m="${mPrev}" data-d="${d}">${d}</button>`;
        }

        for (let d = 1; d <= soNgayThang; d++) {
            const cls = ['bo-chon-ngay-o'];
            if (st.namXem === hnY && st.thangXem === hnM && d === hnD) cls.push('hom-nay');
            if (dangChon && dangChon.y === st.namXem && dangChon.mo === st.thangXem && dangChon.d === d) cls.push('dang-chon');
            oNgayHtml += `<button type="button" class="${cls.join(' ')}" data-y="${st.namXem}" data-m="${st.thangXem}" data-d="${d}">${d}</button>`;
        }

        const tongO = thuDau + soNgayThang;
        const oConLai = (7 - (tongO % 7)) % 7;
        for (let d = 1; d <= oConLai; d++) {
            let mNext = st.thangXem + 1, yNext = st.namXem;
            if (mNext > 12) { mNext = 1; yNext++; }
            oNgayHtml += `<button type="button" class="bo-chon-ngay-o khac-thang" data-y="${yNext}" data-m="${mNext}" data-d="${d}">${d}</button>`;
        }

        let gioHtml = '';
        if (st.laNgayGio) {
            let optGio = '';
            for (let h = 0; h < 24; h++) {
                optGio += `<option value="${h}" ${h === st.gioChon ? 'selected' : ''}>${pad2(h)}</option>`;
            }
            let optPhut = '';
            for (let mi = 0; mi < 60; mi++) {
                optPhut += `<option value="${mi}" ${mi === st.phutChon ? 'selected' : ''}>${pad2(mi)}</option>`;
            }
            gioHtml = `
                <div class="bo-chon-ngay-gio-hang">
                    <span>Giờ : Phút</span>
                    <div class="bo-chon-ngay-gio-nhom">
                        <select class="chon-gio-popup" aria-label="Chọn giờ">${optGio}</select>
                        <span>:</span>
                        <select class="chon-phut-popup" aria-label="Chọn phút">${optPhut}</select>
                    </div>
                </div>
            `;
        }

        popupEl.innerHTML = `
            <div class="bo-chon-ngay-dau">
                <button type="button" class="bo-chon-ngay-dieu-huong nut-thang-truoc" aria-label="Tháng trước">&#8249;</button>
                <div class="bo-chon-ngay-thang-nam">
                    <select class="chon-thang-popup" aria-label="Chọn tháng">${optThang}</select>
                    <select class="chon-nam-popup" aria-label="Chọn năm">${optNam}</select>
                </div>
                <button type="button" class="bo-chon-ngay-dieu-huong nut-thang-sau" aria-label="Tháng sau">&#8250;</button>
            </div>
            <div class="bo-chon-ngay-thu">${TEN_THU.map(t => `<span>${t}</span>`).join('')}</div>
            <div class="bo-chon-ngay-luoi">${oNgayHtml}</div>
            ${gioHtml}
            <div class="bo-chon-ngay-chan">
                <button type="button" class="nut-xoa-ngay">Xóa</button>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="nut-hom-nay">Hôm nay</button>
                    ${st.laNgayGio ? '<button type="button" class="nut-xong-ngay">Xong</button>' : ''}
                </div>
            </div>
        `;

        popupEl.querySelector('.nut-thang-truoc').addEventListener('click', function () {
            st.thangXem--;
            if (st.thangXem < 1) { st.thangXem = 12; st.namXem--; }
            vePopup();
        });
        popupEl.querySelector('.nut-thang-sau').addEventListener('click', function () {
            st.thangXem++;
            if (st.thangXem > 12) { st.thangXem = 1; st.namXem++; }
            vePopup();
        });
        popupEl.querySelector('.chon-thang-popup').addEventListener('change', function (e) {
            st.thangXem = parseInt(e.target.value, 10) || st.thangXem;
            vePopup();
        });
        popupEl.querySelector('.chon-nam-popup').addEventListener('change', function (e) {
            st.namXem = parseInt(e.target.value, 10) || st.namXem;
            vePopup();
        });

        popupEl.querySelectorAll('.bo-chon-ngay-o').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const y = parseInt(btn.dataset.y, 10);
                const mo = parseInt(btn.dataset.m, 10);
                const d = parseInt(btn.dataset.d, 10);
                st.namXem = y;
                st.thangXem = mo;
                capNhatGiaTriTuPhanTu(st, { y, mo, d, h: st.gioChon, mi: st.phutChon }, true);
                if (st.laNgayGio) {
                    vePopup();
                } else {
                    dongPopup();
                }
            });
        });

        if (st.laNgayGio) {
            const selGio = popupEl.querySelector('.chon-gio-popup');
            const selPhut = popupEl.querySelector('.chon-phut-popup');
            const capNhatGio = function () {
                st.gioChon = parseInt(selGio.value, 10) || 0;
                st.phutChon = parseInt(selPhut.value, 10) || 0;
                const cur = isoSangPhanTu(st.orig.value, true) || {
                    y: st.namXem, mo: st.thangXem, d: homNay.getDate(), h: st.gioChon, mi: st.phutChon
                };
                cur.h = st.gioChon;
                cur.mi = st.phutChon;
                capNhatGiaTriTuPhanTu(st, cur, true);
            };
            selGio.addEventListener('change', capNhatGio);
            selPhut.addEventListener('change', capNhatGio);
            const btnXong = popupEl.querySelector('.nut-xong-ngay');
            if (btnXong) btnXong.addEventListener('click', dongPopup);
        }

        popupEl.querySelector('.nut-xoa-ngay').addEventListener('click', function () {
            capNhatGiaTriTuPhanTu(st, null, true);
            dongPopup();
        });

        popupEl.querySelector('.nut-hom-nay').addEventListener('click', function () {
            const now = new Date();
            const p = {
                y: now.getFullYear(),
                mo: now.getMonth() + 1,
                d: now.getDate(),
                h: st.laNgayGio ? st.gioChon : 0,
                mi: st.laNgayGio ? st.phutChon : 0
            };
            st.namXem = p.y;
            st.thangXem = p.mo;
            capNhatGiaTriTuPhanTu(st, p, true);
            if (st.laNgayGio) {
                vePopup();
            } else {
                dongPopup();
            }
        });

        datViTriPopup();
    }

    function moPopupCho(orig, hienThi, wrap, laNgayGio) {
        if (orig.disabled || orig.readOnly) return;
        taoPopupNeuChuaCo();
        const cur = isoSangPhanTu(orig.value, laNgayGio);
        const now = new Date();
        trangThaiDangMo = {
            orig,
            hienThi,
            wrap,
            laNgayGio,
            namXem: cur ? cur.y : now.getFullYear(),
            thangXem: cur ? cur.mo : (now.getMonth() + 1),
            gioChon: cur ? cur.h : now.getHours(),
            phutChon: cur ? cur.mi : now.getMinutes()
        };
        popupEl.classList.remove('d-none');
        vePopup();
    }

    function nangCapMotO(orig) {
        if (!(orig instanceof HTMLInputElement)) return;
        if (orig.dataset.daGanBoChonNgay === '1') return;
        const kieu = (orig.getAttribute('type') || '').toLowerCase();
        if (kieu !== 'date' && kieu !== 'datetime-local') return;

        const laNgayGio = (kieu === 'datetime-local');
        orig.dataset.daGanBoChonNgay = '1';
        orig.dataset.boChonNgay = '1';
        orig.dataset.kieuNgayGoc = kieu;

        const giaTriBanDau = orig.value || orig.getAttribute('value') || '';
        const wrap = document.createElement('div');
        wrap.className = 'bo-chon-ngay-wrap';

        const hienThi = document.createElement('input');
        hienThi.type = 'text';
        hienThi.className = (orig.className ? orig.className + ' ' : '') + 'bo-chon-ngay-input';
        hienThi.placeholder = laNgayGio ? 'dd/mm/yyyy hh:mm' : 'dd/mm/yyyy';
        hienThi.autocomplete = 'off';
        hienThi.inputMode = 'numeric';
        hienThi.maxLength = laNgayGio ? 16 : 10;
        if (orig.required) hienThi.required = true;
        if (orig.disabled) hienThi.disabled = true;
        if (orig.readOnly) hienThi.readOnly = true;
        if (orig.title) hienThi.title = orig.title;
        const ariaLabel = orig.getAttribute('aria-label');
        if (ariaLabel) hienThi.setAttribute('aria-label', ariaLabel);

        const pBanDau = isoSangPhanTu(giaTriBanDau, laNgayGio);
        hienThi.value = pBanDau ? phanTuSangHienThi(pBanDau, laNgayGio) : '';

        const nutLich = document.createElement('button');
        nutLich.type = 'button';
        nutLich.className = 'bo-chon-ngay-nut';
        nutLich.tabIndex = -1;
        nutLich.disabled = orig.disabled || orig.readOnly;
        nutLich.setAttribute('aria-label', laNgayGio ? 'Chọn ngày và giờ' : 'Chọn ngày');
        nutLich.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';

        // Đổi input gốc sang hidden để giữ nguyên name/id/value ISO cho backend & JS hiện có
        orig.type = 'hidden';
        orig.value = pBanDau ? phanTuSangIso(pBanDau, laNgayGio) : '';

        orig.parentNode.insertBefore(wrap, orig);
        wrap.appendChild(orig);
        wrap.appendChild(hienThi);
        wrap.appendChild(nutLich);

        // Chuyển label[for="id"] sang focus vào ô hiển thị khi click
        if (orig.id) {
            const label = document.querySelector(`label[for="${CSS.escape(orig.id)}"]`);
            if (label) {
                label.addEventListener('click', function (e) {
                    e.preventDefault();
                    hienThi.focus();
                });
            }
        }

        // Tự động chèn dấu / khi gõ số liên tiếp
        hienThi.addEventListener('input', function (e) {
            if (e.inputType && e.inputType.startsWith('delete')) return;
            const raw = hienThi.value;
            if (/^\d+$/.test(raw)) {
                if (raw.length === 2 || raw.length === 4) {
                    hienThi.value = raw.slice(0, 2) + '/' + (raw.length > 2 ? raw.slice(2, 4) + '/' : '');
                }
            } else if (/^\d{2}\/\d{2}$/.test(raw)) {
                hienThi.value = raw + '/';
            } else if (laNgayGio && /^\d{2}\/\d{2}\/\d{4}$/.test(raw)) {
                hienThi.value = raw + ' ';
            } else if (laNgayGio && /^\d{2}\/\d{2}\/\d{4} \d{2}$/.test(raw)) {
                hienThi.value = raw + ':';
            }
        });

        function xacNhanNhapTay(phatSuKien) {
            const kq = docChuoiHienThi(hienThi.value, laNgayGio);
            if (kq.rong) {
                const daThayDoi = orig.value !== '';
                orig.value = '';
                hienThi.value = '';
                if (phatSuKien && daThayDoi) {
                    orig.dispatchEvent(new Event('change', { bubbles: true }));
                }
                return;
            }
            if (kq.p) {
                const isoMoi = phanTuSangIso(kq.p, laNgayGio);
                const daThayDoi = orig.value !== isoMoi;
                orig.value = isoMoi;
                hienThi.value = phanTuSangHienThi(kq.p, laNgayGio);
                if (phatSuKien && daThayDoi) {
                    orig.dispatchEvent(new Event('change', { bubbles: true }));
                }
                return;
            }
            // Nếu nhập sai định dạng -> khôi phục giá trị hợp lệ trước đó
            const cu = isoSangPhanTu(orig.value, laNgayGio);
            hienThi.value = cu ? phanTuSangHienThi(cu, laNgayGio) : '';
        }

        hienThi.addEventListener('blur', function () {
            xacNhanNhapTay(true);
        });

        hienThi.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                xacNhanNhapTay(true);
                dongPopup();
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                moPopupCho(orig, hienThi, wrap, laNgayGio);
            }
        });

        nutLich.addEventListener('click', function () {
            if (trangThaiDangMo && trangThaiDangMo.orig === orig && popupEl && !popupEl.classList.contains('d-none')) {
                dongPopup();
            } else {
                moPopupCho(orig, hienThi, wrap, laNgayGio);
            }
        });

        hienThi.addEventListener('click', function () {
            if (!trangThaiDangMo || trangThaiDangMo.orig !== orig || !popupEl || popupEl.classList.contains('d-none')) {
                moPopupCho(orig, hienThi, wrap, laNgayGio);
            }
        });

        // Hỗ trợ form.reset()
        if (orig.form) {
            orig.form.addEventListener('reset', function () {
                setTimeout(function () {
                    const pReset = isoSangPhanTu(orig.defaultValue || '', laNgayGio);
                    orig.value = pReset ? phanTuSangIso(pReset, laNgayGio) : '';
                    hienThi.value = pReset ? phanTuSangHienThi(pReset, laNgayGio) : '';
                }, 0);
            });
        }
    }

    window.khoiTaoBoChonNgay = function (phamVi) {
        const goc = phamVi || document;
        goc.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(nangCapMotO);
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.khoiTaoBoChonNgay(document);

        // Tự động áp dụng cho nội dung tải động (AJAX / Modal)
        const obs = new MutationObserver(function (mutations) {
            for (const m of mutations) {
                for (const node of m.addedNodes) {
                    if (node.nodeType !== 1) continue;
                    if (node.matches && node.matches('input[type="date"], input[type="datetime-local"]')) {
                        nangCapMotO(node);
                    } else if (node.querySelectorAll) {
                        node.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(nangCapMotO);
                    }
                }
            }
        });
        obs.observe(document.body, { childList: true, subtree: true });
    });
})();
