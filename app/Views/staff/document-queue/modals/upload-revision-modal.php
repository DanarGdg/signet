<?php
$modalMaxVer = 1;
foreach ($versions ?? [] as $vItem) {
    $vItemNum = (int) ($vItem['version_number'] ?? $vItem['version_no'] ?? 1);
    if ($vItemNum > $modalMaxVer) {
        $modalMaxVer = $vItemNum;
    }
}
$nextRevisionVersion = $modalMaxVer + 1;
?>
<!-- Modal Unggah Perbaikan Dokumen (Slicing Figma Node #230:940) -->
<div id="modal-upload-revision" class="staff-modal-backdrop">
    <div class="staff-modal-dialog">
        <!-- Header -->
        <div class="staff-modal-header">
            <div class="staff-modal-header-text">
                <h3 class="staff-modal-title">Unggah Perbaikan Dokumen</h3>
                <p class="staff-modal-subtitle">Perbaikan disimpan sebagai versi baru (v<?= $nextRevisionVersion ?>). Berkas sebelumnya tetap tersimpan.</p>
            </div>
            <button type="button" class="btn-staff-modal-close" onclick="closeModal('modal-upload-revision')">&times;</button>
        </div>

        <form id="formUploadRevision" action="<?= base_url('/staff/documents/' . (int) ($document['id'] ?? 0) . '/upload-revision') ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" id="revisionDocId" name="document_id" value="<?= (int) ($document['id'] ?? 0) ?>">

            <div class="staff-modal-body">
                <!-- Info Dokumen -->
                <div class="modal-doc-summary-box">
                    <div style="font-weight: 600; font-size: 14px; color: var(--text-primary);"><?= e($document['title'] ?? 'Dokumen') ?></div>
                    <div style="font-size: 12px; color: #5B6B82; font-family: monospace; margin-top: 2px;"><?= e($document['tracking_number'] ?? ($document['submission_code'] ?? '-')) ?></div>
                </div>

                <!-- Dropzone / File Input -->
                <div class="form-group" style="margin-top: 14px;">
                    <label class="staff-field-label">File Dokumen Perbaikan (.pdf) <span class="required">*</span></label>
                    <div id="staffRevisionDropzone"
                         class="upload-dropzone-box"
                         onclick="document.getElementById('revisionFileInput').click()"
                         ondragover="handleStaffRevisionDragOver(event)"
                         ondragleave="handleStaffRevisionDragLeave(event)"
                         ondrop="handleStaffRevisionDrop(event)">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 8px; pointer-events: none;">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                        <div style="font-weight: 600; font-size: 13px; color: var(--text-primary);" id="revisionFileName">Pilih berkas atau seret ke sini</div>
                        <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;" id="revisionFileMeta">Format didukung: PDF (Maksimal 10MB)</div>
                    </div>
                    <input type="file" id="revisionFileInput" name="revision_file" style="display: none;" accept=".pdf" onchange="handleRevisionFileSelected(this)">
                </div>

                <!-- Catatan Perbaikan -->
                <div class="form-group" style="margin-top: 14px;">
                    <label for="revision_note" class="staff-field-label">Catatan Perbaikan (Opsional)</label>
                    <textarea
                        id="revision_note"
                        name="revision_note"
                        rows="3"
                        class="staff-textarea"
                        placeholder="Contoh: Format kop surat dan penataan margin diperbaiki."></textarea>
                </div>
            </div>

            <div class="staff-modal-footer">
                <button type="button" class="btn-staff-cancel" onclick="closeModal('modal-upload-revision')">Batal</button>
                <button type="submit" id="btnSubmitStaffRevision" class="btn-staff-submit-primary" disabled>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    <span>Simpan Perbaikan</span>
                </button>
            </div>
        </form>
    </div>
</div>
