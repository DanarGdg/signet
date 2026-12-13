/**
 * PDF upload validation for student submissions.
 * The server inspects PDF text; the browser never assumes markers from a filename.
 */
(function () {
    'use strict';

    let uploadValidationRequest = 0;

    function formatBytes(bytes) {
        if (bytes === 0) return '0 Bytes';
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const index = Math.floor(Math.log(bytes) / Math.log(1024));
        return parseFloat((bytes / Math.pow(1024, index)).toFixed(index >= 2 ? 1 : 0)) + ' ' + sizes[index];
    }

    function setDragState(event, active) {
        event.preventDefault();
        event.stopPropagation();
        const zone = document.getElementById('dropZone');
        if (zone) zone.classList.toggle('is-drag-over', active);
    }

    function onDragEnter(event) {
        setDragState(event, true);
    }

    function onDragOver(event) {
        setDragState(event, true);
        if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
    }

    function onDragLeave(event) {
        event.preventDefault();
        event.stopPropagation();
        const zone = document.getElementById('dropZone');
        if (zone && (!event.relatedTarget || !zone.contains(event.relatedTarget))) {
            zone.classList.remove('is-drag-over');
        }
    }

    function onDrop(event) {
        setDragState(event, false);
        const file = event.dataTransfer && event.dataTransfer.files
            ? event.dataTransfer.files[0]
            : null;
        if (!file) return;

        const fileInput = document.getElementById('fileInput');
        if (fileInput) {
            const transfer = new DataTransfer();
            transfer.items.add(file);
            fileInput.files = transfer.files;
        }
        handleFile(file);
    }

    function onFileSelected(input) {
        if (input.files && input.files.length > 0) {
            handleFile(input.files[0]);
        }
    }

    function setFileStatus(message, state) {
        const badge = document.getElementById('fileBadgeOk');
        const text = document.getElementById('fileStatusText');
        const icon = document.getElementById('fileStatusIcon');
        if (!badge || !text) return;

        badge.className = 'sf-file-ok' + (state ? ' is-' + state : '');
        badge.style.display = 'inline-flex';
        text.textContent = message;
        if (icon) {
            icon.style.display = state === 'error' || state === 'unverified' ? 'none' : '';
            const path = icon.querySelector('path');
            if (path) path.setAttribute('stroke', state === 'success' ? '#15803D' : '#0C7D9E');
        }
    }

    function renderMarkerResult(payload, state) {
        const markerBadge = document.getElementById('markerBadge');
        if (!markerBadge) return;

        markerBadge.replaceChildren();
        markerBadge.dataset.state = state;
        markerBadge.style.display = 'block';

        const message = document.createElement('p');
        message.style.margin = '0';
        message.textContent = payload.message || payload.error || 'Pemeriksaan penanda selesai.';
        markerBadge.appendChild(message);

        const missing = Array.isArray(payload.missing) ? payload.missing : [];
        const orphans = Array.isArray(payload.orphan_markers)
            ? payload.orphan_markers
            : (Array.isArray(payload.orphans) ? payload.orphans : []);
        const markers = state === 'error'
            ? Array.from(new Set([...missing, ...orphans]))
            : (Array.isArray(payload.markers) ? payload.markers : []);

        if (markers.length > 0) {
            const markerList = document.createElement('div');
            markerList.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;';
            markers.forEach(marker => {
                const tag = document.createElement('code');
                tag.textContent = marker;
                tag.style.cssText = 'padding:2px 6px;border:1px solid currentColor;border-radius:4px;font-family:monospace;font-size:12px;';
                markerList.appendChild(tag);
            });
            markerBadge.appendChild(markerList);
        }

        const typeSelect = document.getElementById('documentTypeSelect');
        const isLainnya = Boolean(typeSelect && typeSelect.value === 'lainnya');
        if (isLainnya && state === 'success' && payload.has_nomor_surat) {
            const nomorNotice = document.createElement('p');
            nomorNotice.style.cssText = 'margin:8px 0 0;font-size:13px;font-weight:600;color:#0C7D9E;';
            nomorNotice.textContent = 'Penanda {{nomor_surat}} terdeteksi — dokumen akan otomatis menerima Nomor Surat Resmi Program Studi setelah disahkan.';
            markerBadge.appendChild(nomorNotice);
        }
    }

    async function validatePdfMarkers(file, requestId) {
        const form = document.getElementById('submissionForm');
        const fileInput = document.getElementById('fileInput');
        const typeSelect = document.getElementById('documentTypeSelect');
        const submitBtn = document.getElementById('submitBtn');
        if (!form || !fileInput || !typeSelect) return;

        const data = new FormData();
        data.append('document', file);
        data.append('document_type_id', typeSelect.value);
        if (typeSelect.value === 'lainnya') {
            const proposedFlowInput = document.getElementById('proposedFlowInput');
            data.append('proposed_flow', proposedFlowInput ? proposedFlowInput.value : '[]');
        }
        const csrfInput = form.querySelector('input[name="_csrf_token"]');
        if (csrfInput) data.append('_csrf_token', csrfInput.value);

        setFileStatus('Memeriksa penanda...', 'pending');
        renderMarkerResult({ message: 'PDF sedang diperiksa terhadap variabel wajib template.' }, 'pending');
        if (submitBtn) submitBtn.disabled = true;

        try {
            const response = await fetch(form.dataset.validateUploadUrl, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            if (requestId !== uploadValidationRequest) return;

            if (payload.success) {
                const state = payload.verified ? 'success' : 'unverified';
                setFileStatus(payload.verified ? 'Berkas sesuai' : 'Format PDF sesuai', state);
                renderMarkerResult(payload, payload.verified ? 'success' : 'pending');
                if (submitBtn) submitBtn.disabled = false;
                return;
            }

            setFileStatus(payload.verified ? 'Penanda belum lengkap' : 'Pemeriksaan gagal', 'error');
            renderMarkerResult(payload, 'error');
            if (submitBtn) submitBtn.disabled = true;
        } catch (error) {
            if (requestId !== uploadValidationRequest) return;
            setFileStatus('Pemeriksaan gagal', 'error');
            renderMarkerResult({
                error: 'Server tidak dapat memeriksa PDF. Periksa koneksi lalu pilih kembali berkas.',
            }, 'error');
            if (submitBtn) submitBtn.disabled = true;
        }
    }

    function handleFile(file) {
        const dropZone = document.getElementById('dropZone');
        const previewCard = document.getElementById('filePreviewCard');
        const nameEl = document.getElementById('filePreviewName');
        const sizeEl = document.getElementById('filePreviewSize');
        const markerBadge = document.getElementById('markerBadge');

        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
        if (!isPdf) {
            clearFile();
            if (markerBadge) {
                markerBadge.textContent = 'Format berkas harus PDF (.pdf).';
                markerBadge.dataset.state = 'error';
                markerBadge.style.display = 'block';
            }
            return;
        }

        if (file.size <= 0 || file.size > 10 * 1024 * 1024) {
            clearFile();
            if (markerBadge) {
                markerBadge.textContent = file.size > 10 * 1024 * 1024
                    ? 'Ukuran berkas melebihi batas maksimal 10 MB.'
                    : 'Berkas PDF kosong.';
                markerBadge.dataset.state = 'error';
                markerBadge.style.display = 'block';
            }
            return;
        }

        const requestId = ++uploadValidationRequest;
        if (dropZone) dropZone.style.display = 'none';
        if (previewCard) previewCard.style.display = 'flex';
        if (nameEl) nameEl.textContent = file.name;
        if (sizeEl) sizeEl.textContent = formatBytes(file.size);
        validatePdfMarkers(file, requestId);
    }

    function clearFile() {
        uploadValidationRequest++;
        const fileInput = document.getElementById('fileInput');
        const dropZone = document.getElementById('dropZone');
        const previewCard = document.getElementById('filePreviewCard');
        const badge = document.getElementById('fileBadgeOk');
        const markerBadge = document.getElementById('markerBadge');
        const submitBtn = document.getElementById('submitBtn');

        if (fileInput) fileInput.value = '';
        if (previewCard) previewCard.style.display = 'none';
        if (badge) badge.style.display = 'none';
        if (markerBadge) {
            markerBadge.replaceChildren();
            markerBadge.style.display = 'none';
        }
        if (dropZone) dropZone.style.display = 'flex';
        if (submitBtn) submitBtn.disabled = false;
    }

    function revalidateSelectedPdfIfAny() {
        const fileInput = document.getElementById('fileInput');
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) return;
        const file = fileInput.files[0];
        const requestId = ++uploadValidationRequest;
        validatePdfMarkers(file, requestId);
    }

    window.revalidateSelectedPdfIfAny = revalidateSelectedPdfIfAny;

    window.onDragEnter = onDragEnter;
    window.onDragOver = onDragOver;
    window.onDragLeave = onDragLeave;
    window.onDrop = onDrop;
    window.onFileSelected = onFileSelected;
    window.clearFile = clearFile;
})();
