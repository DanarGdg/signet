<!-- Modal Tolak Dokumen (Slicing Presisi Figma Node #237:454 & Frame #237:857 - #237:878) -->
<div id="modal-reject-doc" class="staff-modal-backdrop">
    <div class="staff-modal-dialog">
        <!-- Header -->
        <div class="staff-modal-header danger">
            <div class="staff-modal-header-text">
                <h3 class="staff-modal-title" style="color: #0F172A;"><?= !empty($isRevisionFromApprover) ? 'Kembalikan ke Mahasiswa' : 'Tolak Dokumen' ?></h3>
                <p class="staff-modal-subtitle"><?= !empty($isRevisionFromApprover) ? 'Pemohon akan menerima alasan perbaikan dan dapat mengunggah ulang versi baru.' : 'Pemohon akan menerima alasan penolakan dan dapat mengunggah ulang.' ?></p>
            </div>
            <button type="button" class="btn-staff-modal-close" onclick="closeModal('modal-reject-doc')">&times;</button>
        </div>

        <form id="formRejectDoc" action="<?= base_url('/staff/documents/' . $docId . '/reject') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" id="rejectDocId" name="document_id" value="<?= $docId ?>">
            <input type="hidden" name="reject_type" value="revision_needed">

            <div class="staff-modal-body">
                <!-- Info Dokumen Singkat -->
                <div class="modal-doc-summary-box" style="margin-bottom: 16px;">
                    <div style="font-weight: 600; font-size: 14px; color: var(--text-primary);" id="rejectModalDocTitle"><?= e($docTitle ?? '-') ?></div>
                    <div style="font-size: 12px; color: #5B6B82; font-family: monospace; margin-top: 2px;" id="rejectModalDocCode"><?= e($trackingCode ?? '-') ?></div>
                </div>

                <!-- Textarea Alasan Penolakan (Figma Frame #237:867 - #237:870) -->
                <div class="form-group">
                    <label for="rejection_reason" class="staff-field-label">
                        <?= !empty($isRevisionFromApprover) ? 'Alasan perbaikan untuk pemohon' : 'Alasan penolakan' ?> <span class="required">*</span>
                    </label>
                    <textarea 
                        id="rejection_reason" 
                        name="rejection_reason" 
                        rows="4" 
                        class="staff-textarea" 
                        placeholder="Format tanggal dan nomor halaman belum sesuai template terbaru." 
                        required></textarea>
                </div>
            </div>

            <!-- Footer Actions (Figma Frame #237:872 - #237:878) -->
            <div class="staff-modal-footer">
                <button type="button" class="btn-staff-cancel" onclick="closeModal('modal-reject-doc')">Batal</button>
                <button type="submit" class="btn-staff-submit-danger" id="btnSubmitReject" style="background: #DC2626; border-radius: 6px; padding: 10px 18px; display: inline-flex; align-items: center; gap: 6px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                    <span><?= !empty($isRevisionFromApprover) ? 'Kembalikan ke Mahasiswa' : 'Tolak Dokumen' ?></span>
                </button>
            </div>
        </form>
    </div>
</div>
