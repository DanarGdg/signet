(function () {
    'use strict';
    var overlays = Array.prototype.slice.call(document.querySelectorAll('.dptd-modal'));
    var activeModal = null;
    var previousFocus = null;
    var pinForm = document.querySelector('.dptd-pin-form');
    var pinFields = Array.prototype.slice.call(document.querySelectorAll('.dptd-pin'));
    var pinValue = document.getElementById('dptd-pin-value');
    var pinError = document.querySelector('.dptd-form-error');
    var pinSubmit = document.getElementById('dptd-pin-submit');
    var successOverlay = document.getElementById('dptd-success');
    var signaturePreviewFrame = document.getElementById('dptd-signature-preview-frame');
    var signaturePreviewStatus = document.getElementById('dptd-signature-preview-status');
    var signaturePreviewConfirm = document.getElementById('dptd-signature-preview-confirm');
    var signaturePreviewRequest = 0;
    var signaturePreviewUrl = null;

    function resetSignaturePreview() {
        signaturePreviewRequest++;
        if (signaturePreviewUrl) {
            window.URL.revokeObjectURL(signaturePreviewUrl);
            signaturePreviewUrl = null;
        }
        if (signaturePreviewFrame) {
            signaturePreviewFrame.onload = null;
            signaturePreviewFrame.src = 'about:blank';
        }
        if (signaturePreviewConfirm) signaturePreviewConfirm.disabled = true;
        if (signaturePreviewStatus) signaturePreviewStatus.textContent = 'Pratinjau belum dimuat.';
    }

    function loadSignaturePreview() {
        if (!signaturePreviewFrame || !signaturePreviewConfirm || !signaturePreviewStatus) return;

        var requestId = ++signaturePreviewRequest;
        var sourceUrl = signaturePreviewFrame.dataset.src;
        var separator = sourceUrl.indexOf('?') === -1 ? '?' : '&';
        signaturePreviewConfirm.disabled = true;
        signaturePreviewStatus.textContent = 'Menyiapkan pratinjau tanda tangan...';

        fetch(sourceUrl + separator + '_=' + Date.now(), {
            credentials: 'same-origin',
            headers: { Accept: 'application/pdf' }
        })
            .then(function (response) {
                var contentType = response.headers.get('Content-Type') || '';
                if (!response.ok || contentType.toLowerCase().indexOf('application/pdf') === -1) {
                    return response.text().then(function (message) {
                        throw new Error(message || 'Pratinjau tanda tangan tidak dapat dibuat.');
                    });
                }
                return response.blob();
            })
            .then(function (blob) {
                if (requestId !== signaturePreviewRequest) return;
                signaturePreviewUrl = window.URL.createObjectURL(blob);
                signaturePreviewFrame.onload = function () {
                    if (requestId !== signaturePreviewRequest) return;
                    signaturePreviewConfirm.disabled = false;
                    signaturePreviewStatus.textContent = 'Periksa posisi tanda tangan pada dokumen sebelum melanjutkan.';
                };
                signaturePreviewFrame.src = signaturePreviewUrl;
            })
            .catch(function (error) {
                if (requestId !== signaturePreviewRequest) return;
                signaturePreviewStatus.textContent = error.message || 'Pratinjau tanda tangan tidak dapat dibuat.';
            });
    }

    function closeModal(restore) {
        if (!activeModal) return;
        if (activeModal.id === 'dptd-signature-preview') resetSignaturePreview();
        activeModal.classList.remove('is-open');
        activeModal.setAttribute('aria-hidden', 'true');
        activeModal = null;
        document.body.classList.remove('modal-open');
        if (restore !== false && previousFocus && previousFocus.focus) previousFocus.focus();
    }

    function openModal(name, trigger) {
        var modal = document.getElementById('dptd-' + name);
        if (!modal) return;
        closeModal(false);
        previousFocus = trigger || document.activeElement;
        activeModal = modal;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        if (name === 'signature-preview') loadSignaturePreview();
        var focusable = modal.querySelector('input:not([type=hidden]), textarea, button:not([disabled])');
        if (focusable) window.setTimeout(function () { focusable.focus(); }, 20);
    }

    document.querySelectorAll('[data-open-modal]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (button.dataset.action && pinForm) pinForm.querySelector('[name="action"]').value = button.dataset.action;
            openModal(button.dataset.openModal, button);
        });
    });
    document.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () { closeModal(); });
    });
    var confirmAction = document.getElementById('dptd-confirm-action');
    if (confirmAction) confirmAction.addEventListener('click', function () {
        openModal('pin', confirmAction);
    });
    if (signaturePreviewConfirm) signaturePreviewConfirm.addEventListener('click', function () {
        openModal('pin', signaturePreviewConfirm);
    });
    overlays.forEach(function (overlay) {
        overlay.addEventListener('click', function (event) { if (event.target === overlay) closeModal(); });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && activeModal) closeModal();
        if (event.key === 'Tab' && activeModal) {
            var focusable = Array.prototype.slice.call(activeModal.querySelectorAll('button:not([disabled]), input:not([type=hidden]), textarea, a[href]'));
            if (!focusable.length) return;
            var first = focusable[0], last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });

    pinFields.forEach(function (field, index) {
        field.addEventListener('input', function () {
            field.value = field.value.replace(/\D/g, '').slice(-1);
            if (field.value && pinFields[index + 1]) pinFields[index + 1].focus();
            if (pinError) pinError.hidden = true;
            if (pinValue) pinValue.value = pinFields.map(function (item) { return item.value; }).join('');
        });
        field.addEventListener('keydown', function (event) {
            if (event.key === 'Backspace' && !field.value && pinFields[index - 1]) pinFields[index - 1].focus();
            if (event.key === 'ArrowLeft' && pinFields[index - 1]) pinFields[index - 1].focus();
            if (event.key === 'ArrowRight' && pinFields[index + 1]) pinFields[index + 1].focus();
        });
        field.addEventListener('paste', function (event) {
            var pasted = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (!pasted) return;
            event.preventDefault();
            pasted.split('').forEach(function (digit, i) { if (pinFields[i]) pinFields[i].value = digit; });
            pinValue.value = pasted;
            if (pinFields[Math.min(pasted.length, 5)]) pinFields[Math.min(pasted.length, 5)].focus();
        });
    });

    if (pinSubmit && pinForm) pinSubmit.addEventListener('click', function () {
        var value = pinFields.map(function (field) { return field.value; }).join('');
        pinValue.value = value;
        if (!/^\d{6}$/.test(value)) {
            if (pinError) { pinError.hidden = false; pinError.textContent = 'Masukkan PIN enam angka.'; }
            pinFields.forEach(function (field) { field.classList.add('is-invalid'); });
            if (pinFields[0]) pinFields[0].focus();
            return;
        }

        if (pinSubmit.disabled) return;
        var labelSpan = pinSubmit.querySelector('span');
        var originalText = labelSpan ? labelSpan.textContent : pinSubmit.textContent;
        pinSubmit.disabled = true;
        if (labelSpan) labelSpan.textContent = 'Memproses...';

        var formActionUrl = pinForm.getAttribute('action') || (window.location.pathname.replace(/\/+$/, '') + '/tindakan');
        fetch(formActionUrl, {
            method: 'POST',
            body: new FormData(pinForm),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        })
        .then(function (res) {
            return res.text().then(function (rawText) {
                var data = null;
                try {
                    data = JSON.parse(rawText);
                } catch (parseErr) {
                    if (window.console && console.error) {
                        console.error('Non-JSON server response (' + res.status + '):', rawText.slice(0, 500));
                    }
                    var fallbackMsg = (res.status === 401)
                        ? 'Sesi Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.'
                        : 'Server mengembalikan respons tidak valid (HTTP ' + res.status + '). Muat ulang halaman atau cek log server.';
                    return { ok: false, data: { error: fallbackMsg } };
                }
                return { ok: res.ok && data && data.ok, data: data || {} };
            });
        })
        .then(function (result) {
            if (result.ok) {
                var desc = document.getElementById('dptd-success-desc');
                if (desc && result.data.message) desc.textContent = result.data.message;
                var actionbar = document.querySelector('.dptd-actionbar');
                if (actionbar) actionbar.hidden = true;
                closeModal(false);
                openModal('success', pinSubmit);
                return;
            }
            var errMsg = result.data.error || result.data.message || 'PIN salah. Coba lagi.';
            if (pinError) { pinError.hidden = false; pinError.textContent = errMsg; }
            pinFields.forEach(function (field) {
                field.classList.add('is-invalid');
                field.value = '';
            });
            if (pinValue) pinValue.value = '';
            if (pinFields[0]) pinFields[0].focus();
        })
        .catch(function () {
            if (pinError) { pinError.hidden = false; pinError.textContent = 'Gagal terhubung ke server. Silakan coba lagi.'; }
        })
        .finally(function () {
            pinSubmit.disabled = false;
            if (labelSpan) labelSpan.textContent = originalText;
        });
    });
    pinFields.forEach(function (field) { field.addEventListener('input', function () { pinFields.forEach(function (item) { item.classList.remove('is-invalid'); }); }); });
    var viewDetail = document.getElementById('dptd-view-detail');
    if (viewDetail) viewDetail.addEventListener('click', function () { window.location.reload(); });

    document.querySelectorAll('.dptd-quick-option').forEach(function (button) {
        button.addEventListener('click', function () {
            var group = button.closest('.dptd-quick-options');
            group.querySelectorAll('.dptd-quick-option').forEach(function (item) { item.classList.remove('is-selected'); });
            button.classList.add('is-selected');
            var textarea = button.closest('form').querySelector('textarea');
            if (textarea) {
                if (button.textContent.trim() !== 'Lainnya') textarea.value = button.textContent.trim();
                textarea.setCustomValidity('');
                textarea.focus();
            }
        });
    });
    document.querySelectorAll('.dptd-dialog form textarea').forEach(function (textarea) {
        textarea.addEventListener('input', function () {
            textarea.setCustomValidity('');
        });
    });
    document.addEventListener('submit', function (event) {
        if (!event.target.matches('.dptd-dialog form')) return;
        var textarea = event.target.querySelector('textarea');
        if (!textarea) return;
        textarea.setCustomValidity('');
        if (!textarea.value.trim()) {
            event.preventDefault();
            textarea.focus();
            textarea.setCustomValidity('Bagian ini wajib diisi.');
            textarea.reportValidity();
        }
    });

    var zoomOutBtn = document.getElementById('dptdZoomOut');
    var zoomInBtn = document.getElementById('dptdZoomIn');
    var zoomValEl = document.getElementById('dptdZoomVal');
    var pdfFrame = document.querySelector('.dptd-pdf-frame');
    var pdfPreviewWrap = document.querySelector('.dptd-preview');
    var zoomLevels = [75, 100, 125, 150];
    var zoomIndex = 1;

    function applyPdfZoom() {
        var pct = zoomLevels[zoomIndex] || 100;
        if (zoomValEl) zoomValEl.textContent = pct + '%';
        if (zoomOutBtn) zoomOutBtn.disabled = zoomIndex <= 0;
        if (zoomInBtn) zoomInBtn.disabled = zoomIndex >= zoomLevels.length - 1;
        if (pdfPreviewWrap) {
            pdfPreviewWrap.style.overflow = pct === 100 ? 'hidden' : 'auto';
            if (pct > 100) {
                pdfPreviewWrap.style.alignItems = 'flex-start';
                pdfPreviewWrap.style.justifyContent = 'flex-start';
            } else {
                pdfPreviewWrap.style.alignItems = 'center';
                pdfPreviewWrap.style.justifyContent = 'center';
            }
        }
        if (pdfFrame) {
            pdfFrame.style.width = pct + '%';
            pdfFrame.style.height = pct + '%';
            pdfFrame.style.minWidth = pct > 100 ? pct + '%' : '0';
            pdfFrame.style.minHeight = pct > 100 ? pct + '%' : '0';
        }
    }

    if (zoomOutBtn && zoomInBtn && pdfFrame) {
        applyPdfZoom();
        zoomOutBtn.addEventListener('click', function () {
            if (zoomIndex > 0) {
                zoomIndex--;
                applyPdfZoom();
            }
        });
        zoomInBtn.addEventListener('click', function () {
            if (zoomIndex < zoomLevels.length - 1) {
                zoomIndex++;
                applyPdfZoom();
            }
        });
    }

    try {
        var params = new URLSearchParams(window.location.search);
        var modalParam = params.get('modal');
        if (modalParam === 'pin' && pinForm) {
            var pendingAction = pinForm.querySelector('[name="action"]');
            if (pendingAction && pendingAction.value === 'sign') modalParam = 'signature-preview';
        }
        if (modalParam && document.getElementById('dptd-' + modalParam)) {
            openModal(modalParam);
            if (window.history && window.history.replaceState) {
                params.delete('modal');
                var nextUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
                window.history.replaceState({}, document.title, nextUrl);
            }
        }
    } catch (e) { /* Abaikan jika URLSearchParams tidak tersedia */ }
})();
