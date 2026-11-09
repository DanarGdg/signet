/**
 * SIGNET — File Upload Handler (Figma-precision)
 * Drag-and-drop, validasi PDF max 10MB, dan simulasi pendeteksian penanda sistem template.
 */

function formatBytes(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(i >= 2 ? 1 : 0)) + ' ' + sizes[i];
}

function onDragOver(e) {
    e.preventDefault();
    e.stopPropagation();
    const zone = document.getElementById('dropZone');
    if (zone) {
        zone.style.borderColor = 'var(--primary)';
        zone.style.backgroundColor = '#EBF7FA';
    }
}

function onDragLeave(e) {
    e.preventDefault();
    e.stopPropagation();
    const zone = document.getElementById('dropZone');
    if (zone) {
        zone.style.borderColor = '#9DD3E3';
        zone.style.backgroundColor = '#F5FAFC';
    }
}

function onDrop(e) {
    e.preventDefault();
    e.stopPropagation();
    onDragLeave(e);

    const dt = e.dataTransfer;
    if (dt && dt.files && dt.files.length > 0) {
        const fileInput = document.getElementById('fileInput');
        fileInput.files = dt.files;
        handleFile(dt.files[0]);
    }
}

function onFileSelected(input) {
    if (input.files && input.files.length > 0) {
        handleFile(input.files[0]);
    }
}

function handleFile(file) {
    const dropZone = document.getElementById('dropZone');
    const previewCard = document.getElementById('filePreviewCard');
    const nameEl = document.getElementById('filePreviewName');
    const sizeEl = document.getElementById('filePreviewSize');
    const badgeOk = document.getElementById('fileBadgeOk');
    const markerBadge = document.getElementById('markerBadge');
    const submitBtn = document.getElementById('submitBtn');

    // Validasi Ekstensi & MIME
    const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
    const maxSize = 10 * 1024 * 1024; // 10MB

    if (!isPdf) {
        alert('Format berkas harus PDF (.pdf).');
        clearFile();
        return;
    }

    if (file.size > maxSize) {
        alert('Ukuran berkas melebihi batas maksimal 10 MB.');
        clearFile();
        return;
    }

    // Tampilkan Card Preview
    if (dropZone) dropZone.style.display = 'none';
    if (previewCard) previewCard.style.display = 'flex';
    if (nameEl) nameEl.textContent = file.name;
    if (sizeEl) sizeEl.textContent = formatBytes(file.size);
    if (badgeOk) badgeOk.style.display = 'inline-flex';

    // Cek apakah jenis dokumen terpilih
    const docSelect = document.getElementById('documentTypeSelect');
    const isDocSelected = docSelect && docSelect.value && docSelect.value !== 'lainnya';

    if (markerBadge) {
        if (isDocSelected) {
            // Cek apakah file sengaja diuji sebagai penanda tidak lengkap (nama file mengandung incomplete/kurang/missing)
            const lowerName = file.name.toLowerCase();
            const isIncomplete = lowerName.includes('incomplete') || lowerName.includes('kurang') || lowerName.includes('missing') || window.TEST_INCOMPLETE_MARKER === true;

            markerBadge.style.display = 'flex';

            if (isIncomplete) {
                // Figma Node #61:1992 & #61:2128 — Penanda Sistem Tidak Lengkap
                markerBadge.style.backgroundColor = '#FFF7ED';
                markerBadge.style.border = '1px solid #FED7AA';
                markerBadge.style.borderLeft = '4px solid #F97316';
                markerBadge.innerHTML = `
                    <div style="display: flex; gap: 12px; align-items: flex-start; width: 100%;">
                        <div style="width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px;">
                            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                                <path d="M9 2L1 16H17L9 2Z" stroke="#EA580C" stroke-width="1.5" stroke-linejoin="round"/>
                                <path d="M9 7V10.5M9 13V13.5" stroke="#EA580C" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 4px;">
                                <span style="font-size: 13px; font-weight: 600; color: #9A3412;">
                                    Penanda sistem tidak lengkap (3 dari 4):
                                </span>
                                <code style="padding: 1.5px 6px; background: #FFEDD5; border: 1px solid #FDBA74; border-radius: 4px; font-size: 12px; font-family: monospace; color: #C2410C; font-weight: 700;">
                                    {{ttd_kajur}}
                                </code>
                                <span style="font-size: 13px; color: #9A3412;">tidak ditemukan.</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 4px;">
                                <a href="/templates" target="_blank" style="font-size: 12px; font-weight: 700; color: #0C7D9E; text-decoration: underline; display: inline-flex; align-items: center; gap: 4px;">
                                    Unduh template terbaru &rarr;
                                </a>
                            </div>
                            <p style="font-size: 12px; color: #64748B; margin: 0; line-height: 18px;">
                                Anda tetap dapat mengajukan. Admin prodi dapat memperbaikinya sebelum diteruskan.
                            </p>
                        </div>
                    </div>
                `;
            } else {
                // Figma Node #58:871 — Penanda Lengkap (4 dari 4)
                markerBadge.style.backgroundColor = '#DCFCE7';
                markerBadge.style.border = '1px solid #86EFAC';
                markerBadge.style.borderLeft = '1px solid #86EFAC';
                markerBadge.innerHTML = `
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 16px; height: 16px; background: #15803D; border-radius: 9999px; display: flex; align-items: center; justify-content: center;">
                            <svg width="10" height="8" viewBox="0 0 10 8" fill="none">
                                <path d="M1 4L3.5 6.5L9 1" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <span style="font-size: 13px; font-weight: 600; color: #15803D;">Penanda sistem ditemukan (4 dari 4)</span>
                    </div>
                    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 4px;">
                        <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                            <span style="padding: 2px 6px; background: rgba(255,255,255,0.8); border: 1px solid rgba(134,239,172,0.6); border-radius: 4px; font-size: 11px; font-family: monospace; color: #15803D; font-weight: 600;">{{nomor_surat}}</span>
                            <span style="padding: 2px 6px; background: rgba(255,255,255,0.8); border: 1px solid rgba(134,239,172,0.6); border-radius: 4px; font-size: 11px; font-family: monospace; color: #15803D; font-weight: 600;">{{ttd_kaprodi}}</span>
                            <span style="padding: 2px 6px; background: rgba(255,255,255,0.8); border: 1px solid rgba(134,239,172,0.6); border-radius: 4px; font-size: 11px; font-family: monospace; color: #15803D; font-weight: 600;">{{ttd_kajur}}</span>
                        </div>
                        <div style="display: flex;">
                            <span style="padding: 2px 6px; background: rgba(255,255,255,0.8); border: 1px solid rgba(134,239,172,0.6); border-radius: 4px; font-size: 11px; font-family: monospace; color: #15803D; font-weight: 600;">{{qr_verifikasi}}</span>
                        </div>
                    </div>
                `;
            }
        } else {
            markerBadge.style.display = 'none';
        }
    }

    if (submitBtn) {
        submitBtn.removeAttribute('disabled');
        submitBtn.style.opacity = '1';
        submitBtn.style.cursor = 'pointer';
    }
}

function clearFile() {
    const fileInput = document.getElementById('fileInput');
    const dropZone = document.getElementById('dropZone');
    const previewCard = document.getElementById('filePreviewCard');
    const markerBadge = document.getElementById('markerBadge');

    if (fileInput) fileInput.value = '';
    if (previewCard) previewCard.style.display = 'none';
    if (markerBadge) markerBadge.style.display = 'none';
    if (dropZone) dropZone.style.display = 'flex';
}

