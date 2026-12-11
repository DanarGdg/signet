<!-- Modal Teruskan Dokumen (Slicing Presisi Figma Frame 521 / Node #236:405 - #236:452) -->
<?php
    $forwardPreviewSteps = array_values(array_filter($steps ?? [], static function ($s) {
        return ($s['role_type'] ?? '') !== 'staff_tu' && (int) ($s['step_order'] ?? 0) !== 0;
    }));
    $firstTargetLabel = !empty($forwardPreviewSteps) ? trim((string) ($forwardPreviewSteps[0]['role_label'] ?? 'verifikator')) : 'verifikator';
    if ($firstTargetLabel === '') {
        $firstTargetLabel = 'verifikator';
    }
?>
<div id="modal-forward-doc" class="staff-modal-backdrop">
    <div class="staff-modal-dialog" style="max-width: 505px;">
        <!-- Header -->
        <div class="staff-modal-header" style="border-bottom: none; padding: 24px 24px 8px;">
            <div class="staff-modal-header-text">
                <h3 class="staff-modal-title" style="font-size: 20px; font-weight: 700; color: #064559; margin: 0 0 4px 0;">Teruskan dokumen</h3>
                <p class="staff-modal-subtitle" style="font-size: 14px; color: #5B6B82; margin: 0;">Dokumen akan diteruskan ke <?= e($firstTargetLabel) ?>.</p>
            </div>
            <button type="button" class="btn-staff-modal-close" onclick="closeModal('modal-forward-doc')" style="font-size: 20px; color: #64748B;">&times;</button>
        </div>

        <form id="formForwardDoc" action="<?= base_url('/staff/documents/' . $docId . '/forward') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" id="forwardDocId" name="document_id" value="<?= $docId ?>">
            <input type="hidden" id="forwardNoteInput" name="forward_note" value="">
            <input type="hidden" id="forwardDecisionNoteInput" name="decision_note" value="">
            <!-- Hidden helpers for JS compatibility -->
            <span id="forwardModalDocCode" style="display: none;"><?= e($trackingCode ?? '-') ?></span>
            <span id="forwardModalDocTitle" style="display: none;"><?= e($docTitle ?? '-') ?></span>

            <div class="staff-modal-body" style="padding: 12px 24px 24px;">
                <!-- Step Card Visual sesuai Frame 521 (#236:414) -->
                <div class="modal-route-preview-figma-521" style="background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <div id="forwardModalRouteBadges" style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px;">
                            <!-- Rendered dynamically from $steps or renderForwardModalPreview -->
                            <?php if (!empty($forwardPreviewSteps)): ?>
                                <?php foreach ($forwardPreviewSteps as $fIdx => $fStep): ?>
                                    <?php if ($fIdx > 0): ?>
                                        <span style="color: #8A97AB; font-size: 14px; font-weight: 500;">&rarr;</span>
                                    <?php endif; ?>
                                    <?php $fIsSign = (($fStep['action_type'] ?? 'verify') === 'sign'); ?>
                                    <div style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                                        <?php if ($fIsSign): ?>
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#8A97AB" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 19l7-7 3 3-7 7-3-3z"></path>
                                                <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path>
                                            </svg>
                                        <?php else: ?>
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <polyline points="9 12 11 14 15 10"></polyline>
                                            </svg>
                                        <?php endif; ?>
                                        <span style="font-size: 14px; font-weight: 400; color: #064559;"><?= e((string) ($fStep['role_label'] ?? 'Verifikator')) ?><?= $fIsSign ? '' : ' (ACC)' ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="font-size: 13px; color: #64748B;">Belum ada langkah verifikasi ditetapkan.</span>
                            <?php endif; ?>
                        </div>

                        <!-- Pill Alur Disesuaikan -->
                        <div id="forwardModalCustomBadge" style="display: <?= !empty($document['is_route_customized']) ? 'inline-flex' : 'none' ?>; align-items: center; gap: 5px; padding: 3px 10px; background: #E8ECF2; border-radius: 9999px;">
                            <svg width="10" height="11" viewBox="0 0 24 24" fill="none" stroke="#5B6B82" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="18" cy="18" r="3"></circle>
                                <circle cx="6" cy="6" r="3"></circle>
                                <path d="M13 6h3a2 2 0 0 1 2 2v7"></path>
                                <line x1="6" y1="9" x2="6" y2="21"></line>
                            </svg>
                            <span style="font-size: 10px; color: #5B6B82; font-weight: 500;">Alur disesuaikan</span>
                        </div>
                    </div>

                    <!-- Link Ubah Alur (Baris bawah dalam card Frame 521) -->
                    <div style="margin-top: 12px;">
                        <a href="javascript:void(0)" onclick="switchFromForwardToChangeRoute()" style="display: inline-flex; align-items: center; gap: 5px; font-size: 13px; font-weight: 500; color: #0C7D9E; text-decoration: none;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="18" cy="18" r="3"></circle>
                                <circle cx="6" cy="6" r="3"></circle>
                                <path d="M13 6h3a2 2 0 0 1 2 2v7"></path>
                                <line x1="6" y1="9" x2="6" y2="21"></line>
                            </svg>
                            <span>Ubah alur</span>
                        </a>
                    </div>
                </div>

                <!-- Kriteria Kelayakan Berkas Awal (Dipindahkan dari halaman detail ke Modal Teruskan) -->
                <div id="forwardModalChecklistSection" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px;">
                    <div class="card-header-flex" style="margin-bottom: 12px;">
                        <h4 style="font-size: 14px; font-weight: 600; color: #064559; margin: 0;">Kriteria Kelayakan Berkas Awal <span style="color: #DC2626;">*</span></h4>
                        <span class="checklist-badge-figma" id="checklistBadge" style="background: #FEF3C7; color: #D97706;">0/3 Terpenuhi</span>
                    </div>

                    <div class="checklist-clean-list">
                        <label class="checklist-clean-item" for="chk1">
                            <input type="checkbox" class="checklist-clean-checkbox" id="chk1" name="eligibility_criteria[]" value="template_format" onchange="updateChecklistCount()">
                            <div class="checklist-clean-box">
                                <svg width="12" height="10" viewBox="0 0 12 10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="1.5 5 4.5 8 10.5 2"></polyline>
                                </svg>
                            </div>
                            <div class="checklist-clean-content">
                                <div class="checklist-clean-title">Format &amp; isi surat sesuai template institusi</div>
                                <div class="checklist-clean-desc">Menggunakan kop resmi PNJ dan format baku program studi.</div>
                            </div>
                        </label>

                        <label class="checklist-clean-item" for="chk2">
                            <input type="checkbox" class="checklist-clean-checkbox" id="chk2" name="eligibility_criteria[]" value="applicant_data" onchange="updateChecklistCount()">
                            <div class="checklist-clean-box">
                                <svg width="12" height="10" viewBox="0 0 12 10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="1.5 5 4.5 8 10.5 2"></polyline>
                                </svg>
                            </div>
                            <div class="checklist-clean-content">
                                <div class="checklist-clean-title">Data pemohon &amp; perihal surat valid</div>
                                <div class="checklist-clean-desc">NIM Mahasiswa terdaftar aktif di PDDikti semester ini.</div>
                            </div>
                        </label>

                        <label class="checklist-clean-item" for="chk3">
                            <input type="checkbox" class="checklist-clean-checkbox" id="chk3" name="eligibility_criteria[]" value="system_markers" onchange="updateChecklistCount()">
                            <div class="checklist-clean-box">
                                <svg width="12" height="10" viewBox="0 0 12 10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="1.5 5 4.5 8 10.5 2"></polyline>
                                </svg>
                            </div>
                            <div class="checklist-clean-content">
                                <div class="checklist-clean-title">Penanda sistem terdeteksi lengkap</div>
                                <div class="checklist-clean-desc">Penanda sistem nomor, tanda tangan, dan QR terpetakan.</div>
                            </div>
                        </label>
                    </div>

                    <div class="inspector-notes-group" style="margin-top: 12px;">
                        <label for="inspectorNotes" class="inspector-notes-label">Catatan pemeriksa (opsional)</label>
                        <textarea
                            id="inspectorNotes"
                            class="inspector-notes-textarea"
                            rows="2"
                            oninput="syncInspectorNoteToForwardModal()"
                            placeholder="Contoh: format tanggal sudah dirapikan."></textarea>
                    </div>
                </div>

                <!-- Alert Validasi Penanda / Personil (Issue 06) -->
                <div id="forwardModalValidationAlert" style="display: none; background: #FEF2F2; border: 1px solid #FCA5A5; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px; align-items: flex-start; gap: 10px; color: #991B1B; font-size: 13px; line-height: 1.45;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; margin-top: 1px;">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span id="forwardModalValidationText"></span>
                </div>

                <!-- Info Alert Banner dengan Icon Lonceng (Frame 521 #236:440) -->
                <div style="background: #E6F4F8; border: 1px solid rgba(12, 125, 158, 0.3); border-radius: 8px; padding: 12px 14px; display: flex; align-items: center; gap: 10px; color: #064559; font-size: 13px; line-height: 1.4;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                    <span>Pemohon akan diberi tahu bahwa dokumen sedang diteruskan.</span>
                </div>
            </div>

            <!-- Footer Actions (Frame 521 #236:445) -->
            <div class="staff-modal-footer" style="background: transparent; border-top: 1px solid #E6EBF2; padding: 16px 24px; gap: 14px;">
                <button type="button" class="btn-staff-text-cancel" onclick="closeModal('modal-forward-doc')" style="background: none; border: none; font-size: 15px; color: #5B6B82; cursor: pointer; padding: 8px 12px; font-weight: 500;">Batal</button>
                <button type="submit" class="btn-staff-submit-primary" id="btnSubmitForward" disabled style="background: #0C7D9E; border: none; border-radius: 8px; padding: 10px 22px; font-size: 15px; font-weight: 600; color: #FFFFFF; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                    <span>Teruskan</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>
            </div>
        </form>
    </div>
</div>
