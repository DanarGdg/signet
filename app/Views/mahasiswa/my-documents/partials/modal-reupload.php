<!-- Modal Unggah Ulang Dokumen (Presisi Figma Node #24:2700) -->
<div id="revisionModal" style="display: none; position: fixed; inset: 0; background: rgba(4, 48, 62, 0.55); backdrop-filter: blur(1px); -webkit-backdrop-filter: blur(1px); z-index: 9999; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 4px; max-width: 640px; width: 100%; box-shadow: 0px 25px 50px 0px rgba(0, 0, 0, 0.25); display: flex; flex-direction: column; gap: 20px; padding: 24px; box-sizing: border-box; animation: modalFadeIn 0.2s ease-out;">
        
        <!-- Header Modal (Figma #24:2936) -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px;">
            <div>
                <h2 style="font-family: var(--font-family); font-size: 20px; font-weight: 600; color: #064559; margin: 0 0 4px 0; line-height: 1.3;">
                    Unggah ulang dokumen
                </h2>
                <div style="display: flex; align-items: center; gap: 6px; font-size: 13px; color: #5B6B82; flex-wrap: wrap;">
                    <span id="modalDocTitle" style="color: #5B6B82; font-weight: 400;">Surat Rekomendasi Lomba</span>
                    <span>·</span>
                    <span id="modalDocCode" style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; color: #5B6B82; font-weight: 400;">PGJ-2026-0131</span>
                </div>
            </div>
            <button type="button" onclick="closeRevisionModal()" style="background: none; border: none; padding: 4px; cursor: pointer; display: flex; align-items: center; justify-content: center; border-radius: 4px; transition: background 0.15s;" title="Tutup">
                <img src="<?= asset('assets/icons/icon_close_modal.svg') ?>" alt="Close" style="width: 14px; height: 14px; opacity: 0.7;">
            </button>
        </div>

        <!-- Form Modal -->
        <form id="revisionForm" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 24px; margin: 0;">
            <?= csrf_field() ?>
            
            <div style="display: flex; flex-direction: column; gap: 16px;">
                
                <!-- Box Alasan Penolakan (Figma #24:2947) -->
                <div id="modalReasonBox" style="background: #FEF2F2; border-left: 4px solid #EF4444; border-radius: 4px; padding: 16px; display: flex; flex-direction: column; gap: 8px;">
                    <div id="modalReasonHeader" style="font-family: var(--font-family); font-size: 12px; font-weight: 700; color: #991B1B; line-height: 16.5px; letter-spacing: 0.0458em; text-transform: uppercase;">
                        ALASAN PENOLAKAN (<span id="modalRejectedByText">KAPRODI TEKNIK INFORMATIKA</span>)
                    </div>
                    <div id="modalReasonText" style="font-family: var(--font-family); font-size: 14px; font-weight: 400; color: #946969; line-height: 21.13px;">
                        Nama kompetisi dan tanggal pelaksanaan belum sesuai dengan surat undangan penyelenggara. Mohon sesuaikan lalu unggah ulang.
                    </div>
                </div>

                <!-- Input Berkas Perbaikan Drag & Drop (Figma #24:2950) -->
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="font-family: var(--font-family); font-size: 14px; font-weight: 500; color: #0B1F3A; margin: 0;">
                        Berkas perbaikan
                    </label>
                    
                    <input type="file" id="revisedFileInput" name="revised_file" accept=".pdf" style="display: none;" onchange="handleFileSelect(this.files)">
                    
                    <div id="dropZoneContainer" 
                         onclick="document.getElementById('revisedFileInput').click()"
                         ondragover="handleDragOver(event)" 
                         ondragleave="handleDragLeave(event)" 
                         ondrop="handleFileDrop(event)"
                         style="background: #F5FAFC; border: 2px dashed #9DD3E3; border-radius: 4px; padding: 24px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; cursor: pointer; transition: all 0.2s ease;">
                        
                        <img src="<?= asset('assets/icons/icon_upload_cloud.svg') ?>" alt="" style="width: 48px; height: 35px; pointer-events: none;">
                        
                        <div style="display: flex; flex-direction: column; align-items: center; gap: 6px; text-align: center;">
                            <div id="dropZonePrompt" style="font-size: 14px; color: #0B1F3A;">
                                Tarik & lepas berkas PDF di sini, atau 
                                <span style="font-weight: 700; color: #0C7D9E; text-decoration: underline;">Pilih Berkas</span>
                            </div>
                            <div id="fileSelectedInfo" style="display: none; align-items: center; gap: 8px; font-size: 13px; color: #0C7D9E; font-weight: 600;">
                                <span id="fileNameLabel">dokumen.pdf</span>
                                <span id="fileSizeLabel" style="color: #5B6B82; font-weight: 400;">(2.4 MB)</span>
                                <span style="font-size: 12px; color: #EF4444; text-decoration: underline; margin-left: 4px;">Ganti file</span>
                            </div>
                            <div style="font-size: 12px; color: #5B6B82; line-height: 18px;">
                                Format PDF, maksimal 10 MB.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Input Catatan Perbaikan & Info Hint (Figma #24:2961) -->
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label for="revisionNotesInput" style="font-family: var(--font-family); font-size: 14px; font-weight: 500; color: #0B1F3A; margin: 0;">
                            Catatan perbaikan (opsional)
                        </label>
                        <textarea id="revisionNotesInput" name="notes" placeholder="Contoh: nama kompetisi dan tanggal sudah disesuaikan." 
                                  style="width: 100%; height: 96px; padding: 12px; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 8px; font-family: var(--font-family); font-size: 14px; color: #0B1F3A; resize: vertical; outline: none; box-sizing: border-box; transition: border-color 0.2s;"
                                  onfocus="this.style.borderColor='#0C7D9E'" onblur="this.style.borderColor='#DDE3EC'"></textarea>
                    </div>

                    <!-- Info Note (Figma #24:2967) -->
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <img src="<?= asset('assets/icons/icon_info.svg') ?>" alt="" style="width: 15px; height: 15px; opacity: 0.6; flex-shrink: 0;">
                        <span style="font-family: var(--font-family); font-size: 12px; color: #5B6B82;">
                            Pastikan penanda sistem pada template tidak terhapus.
                        </span>
                    </div>
                </div>
            </div>

            <!-- Footer Buttons (Figma #24:2972) -->
            <div style="border-top: 1px solid #E6EBF2; padding-top: 16px; display: flex; justify-content: flex-end; align-items: center; gap: 12px;">
                <button type="button" onclick="closeRevisionModal()" 
                        style="background: transparent; border: none; padding: 10px 16px; border-radius: 8px; font-family: var(--font-family); font-size: 14px; font-weight: 500; color: #5B6B82; cursor: pointer; transition: background 0.15s;">
                    Batal
                </button>
                <button type="submit" id="btnSubmitRevision" disabled
                        style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 8px; border: none; background: #C7D2E0; color: #8A97AB; font-family: var(--font-family); font-size: 14px; font-weight: 700; cursor: not-allowed; transition: all 0.2s ease;">
                    <svg width="15" height="12" viewBox="0 0 15 12" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                        <path d="M0 12V0L14.25 6L0 12V12M1.5 9.75L10.3875 6L1.5 2.25V4.875L6 6L1.5 7.125V9.75V9.75M1.5 9.75V6V2.25V4.875V4.875V7.125V7.125V9.75V9.75" fill="currentColor"/>
                    </svg>
                    <span>Kirim Perbaikan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
@keyframes modalFadeIn {
    from { opacity: 0; transform: translateY(-8px); }
    to { opacity: 1; transform: translateY(0); }
}
#dropZoneContainer.dragover {
    background: #EBF7FA !important;
    border-color: #0C7D9E !important;
}
</style>

<script>
function openRevisionModal(docId, docTitle, docCode, reason, rejectedBy) {
    const modal = document.getElementById('revisionModal');
    const form = document.getElementById('revisionForm');
    const titleEl = document.getElementById('modalDocTitle');
    const codeEl = document.getElementById('modalDocCode');
    const reasonTextEl = document.getElementById('modalReasonText');
    const rejectedByEl = document.getElementById('modalRejectedByText');
    
    form.action = '<?= base_url('/my-documents/') ?>' + docId + '/reupload';
    titleEl.textContent = docTitle || 'Dokumen Pengajuan';
    codeEl.textContent = docCode || ('PGJ-' + docId);
    reasonTextEl.textContent = reason || 'Terdapat bagian yang belum lengkap, mohon sesuaikan lalu unggah ulang.';
    rejectedByEl.textContent = (rejectedBy || 'KAPRODI TEKNIK INFORMATIKA').toUpperCase();

    // Reset input file & catatan
    resetDropzone();
    document.getElementById('revisionNotesInput').value = '';

    modal.style.display = 'flex';
}

function closeRevisionModal() {
    const modal = document.getElementById('revisionModal');
    modal.style.display = 'none';
    resetDropzone();
}

function resetDropzone() {
    const fileInput = document.getElementById('revisedFileInput');
    const promptEl = document.getElementById('dropZonePrompt');
    const infoEl = document.getElementById('fileSelectedInfo');
    const submitBtn = document.getElementById('btnSubmitRevision');
    
    fileInput.value = '';
    promptEl.style.display = 'block';
    infoEl.style.display = 'none';
    
    submitBtn.disabled = true;
    submitBtn.style.background = '#C7D2E0';
    submitBtn.style.color = '#8A97AB';
    submitBtn.style.cursor = 'not-allowed';
}

function handleFileSelect(files) {
    if (!files || files.length === 0) return;
    const file = files[0];
    
    if (!file.name.toLowerCase().endsWith('.pdf')) {
        alert('Format berkas harus PDF.');
        resetDropzone();
        return;
    }
    
    if (file.size > 10 * 1024 * 1024) {
        alert('Ukuran berkas maksimal 10 MB.');
        resetDropzone();
        return;
    }

    const promptEl = document.getElementById('dropZonePrompt');
    const infoEl = document.getElementById('fileSelectedInfo');
    const nameLabel = document.getElementById('fileNameLabel');
    const sizeLabel = document.getElementById('fileSizeLabel');
    const submitBtn = document.getElementById('btnSubmitRevision');

    nameLabel.textContent = file.name;
    const sizeMb = (file.size / (1024 * 1024)).toFixed(1);
    sizeLabel.textContent = '(' + (sizeMb < 0.1 ? (file.size / 1024).toFixed(0) + ' KB' : sizeMb + ' MB') + ')';

    promptEl.style.display = 'none';
    infoEl.style.display = 'inline-flex';

    submitBtn.disabled = false;
    submitBtn.style.background = '#0C7D9E';
    submitBtn.style.color = '#FFFFFF';
    submitBtn.style.cursor = 'pointer';
}

function handleDragOver(e) {
    e.preventDefault();
    e.stopPropagation();
    document.getElementById('dropZoneContainer').classList.add('dragover');
}

function handleDragLeave(e) {
    e.preventDefault();
    e.stopPropagation();
    document.getElementById('dropZoneContainer').classList.remove('dragover');
}

function handleFileDrop(e) {
    e.preventDefault();
    e.stopPropagation();
    document.getElementById('dropZoneContainer').classList.remove('dragover');
    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        const fileInput = document.getElementById('revisedFileInput');
        fileInput.files = e.dataTransfer.files;
        handleFileSelect(e.dataTransfer.files);
    }
}

// Close on backdrop click
window.addEventListener('click', function(e) {
    const modal = document.getElementById('revisionModal');
    if (e.target === modal) {
        closeRevisionModal();
    }
});
</script>
