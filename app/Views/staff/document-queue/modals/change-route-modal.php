<!-- Modal Ubah Alur Dokumen (Slicing Presisi Figma Frame 517 / Node #233:2577 - #233:2723) -->
<style>
#modal-change-route * {
    box-sizing: border-box;
}
#modal-change-route .staff-flow-select {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    text-overflow: ellipsis;
}
#modal-change-route .flow-step-1-card,
#modal-change-route .flow-step-card-517 {
    width: 100%;
    max-width: 100%;
    flex-wrap: wrap;
}
@media (max-width: 640px) {
    #modal-change-route {
        padding: 8px !important;
        align-items: flex-end !important;
    }
    #modal-change-route .staff-modal-dialog {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        margin: 0 !important;
        max-height: 92dvh !important;
        overflow: hidden !important;
    }
    #modal-change-route .staff-modal-header {
        padding: 14px 14px 10px !important;
        flex-shrink: 0;
    }
    #modal-change-route .staff-modal-title {
        font-size: 18px !important;
    }
    #modal-change-route .staff-modal-body {
        padding: 10px 14px 14px !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        min-width: 0 !important;
    }
    #modal-change-route .flow-step-1-card,
    #modal-change-route .flow-step-card-517 {
        padding: 12px !important;
        gap: 10px !important;
        align-items: flex-start !important;
    }
    #modal-change-route .flow-step-1-left,
    #modal-change-route .flow-step-left-517 {
        width: 100% !important;
        flex: 1 1 100% !important;
        min-width: 0 !important;
        align-items: flex-start !important;
        gap: 10px !important;
    }
    #modal-change-route .flow-step-1-inputs,
    #modal-change-route .flow-step-inputs-517 {
        width: 100% !important;
        flex: 1 1 calc(100% - 56px) !important;
        min-width: 0 !important;
        flex-wrap: wrap !important;
        gap: 8px !important;
    }
    #modal-change-route .flow-step-1-inputs > div,
    #modal-change-route .flow-step-inputs-517 > div {
        flex: 1 1 100% !important;
        min-width: 0 !important;
        width: 100% !important;
    }
    #modal-change-route .flow-step-1-lock {
        width: 100% !important;
        flex-direction: row !important;
        justify-content: flex-start !important;
        padding-left: 0 !important;
        padding-top: 6px;
        border-top: 1px solid #E2E8F0;
    }
    #modal-change-route .flow-step-badge-517 {
        flex: 0 0 auto !important;
        width: auto !important;
        margin-top: 2px !important;
        align-self: flex-start !important;
    }
    #modal-change-route .flow-step-actions-517 {
        width: 100% !important;
        justify-content: flex-end !important;
        margin-top: 0 !important;
        padding-top: 8px;
        border-top: 1px solid #EEF2F6;
    }
    #modal-change-route #connectorLineStep1,
    #modal-change-route .flow-step-connector-517 {
        padding-left: 28px !important;
    }
    #modal-change-route .staff-modal-footer {
        padding: 12px 16px !important;
        flex-direction: column-reverse !important;
        align-items: stretch !important;
        gap: 10px !important;
    }
    #modal-change-route .staff-modal-footer > div {
        width: 100% !important;
        display: flex !important;
        gap: 8px !important;
    }
    #modal-change-route .staff-modal-footer > div > button {
        flex: 1 1 0 !important;
    }
    #modal-change-route .btn-staff-link-reset {
        justify-content: center !important;
        padding: 6px 0 !important;
    }
}
</style>
<div id="modal-change-route" class="staff-modal-backdrop">
    <div class="staff-modal-dialog modal-lg" style="max-width: 660px;">
        <!-- Header -->
        <div class="staff-modal-header" style="border-bottom: none; padding: 24px 24px 12px;">
            <div class="staff-modal-header-text">
                <h3 class="staff-modal-title" style="font-size: 22px; font-weight: 700; color: #1E293B; margin: 0 0 4px 0;">Ubah alur dokumen</h3>
                <p class="staff-modal-subtitle" style="font-size: 14px; color: #64748B; margin: 0;">Perubahan hanya berlaku untuk dokumen ini (<span id="changeRouteModalDocCode"><?= e($trackingCode ?? '-') ?></span>).</p>
            </div>
            <button type="button" class="btn-staff-modal-close" onclick="closeModal('modal-change-route')" style="font-size: 20px; color: #64748B;">&times;</button>
        </div>

        <form id="formChangeRoute" action="<?= base_url('/staff/documents/' . $docId . '/change-route') ?>" method="POST" onsubmit="event.preventDefault(); proceedFromChangeRouteToForward();">
            <?= csrf_field() ?>
            <input type="hidden" id="changeRouteDocId" name="document_id" value="<?= $docId ?>">
            <input type="hidden" id="serializedStepsInput" name="steps" value="">
            <!-- Hidden helper for JS title sync -->
            <span id="changeRouteModalDocTitle" style="display: none;"><?= e($docTitle ?? '-') ?></span>

            <div class="staff-modal-body" style="padding: 12px 24px 24px;">
                <!-- Workflow Sequence Cards (Figma Frame 517 #233:2586 - #233:2690) -->
                <div class="staff-flow-builder-517" style="display: flex; flex-direction: column; gap: 0; margin-bottom: 16px;">
                    <!-- Step 1: Staff TU (Fixed - Langkah Berjalan) -->
                    <div class="flow-step-1-card" style="background: #F1F5F9; border: 1px solid #CBD5E1; border-radius: 4px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                        <div class="flow-step-1-left" style="display: flex; align-items: center; gap: 14px; flex: 1; min-width: 0;">
                            <!-- Drag Handle (6 dots) -->
                            <div style="color: #94A3B8; cursor: default; line-height: 1; display: flex; align-items: center;">
                                <svg width="10" height="15" viewBox="0 0 10 16" fill="currentColor">
                                    <circle cx="3" cy="3" r="1.5"></circle>
                                    <circle cx="7" cy="3" r="1.5"></circle>
                                    <circle cx="3" cy="8" r="1.5"></circle>
                                    <circle cx="7" cy="8" r="1.5"></circle>
                                    <circle cx="3" cy="13" r="1.5"></circle>
                                    <circle cx="7" cy="13" r="1.5"></circle>
                                </svg>
                            </div>

                            <!-- Number Badge Circle -->
                            <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; color: #FFFFFF; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                1
                            </div>

                            <!-- Inputs: Posisi & Aksi -->
                            <div class="flow-step-1-inputs" style="display: flex; align-items: center; gap: 12px; flex: 1; min-width: 0; flex-wrap: wrap;">
                                <!-- Posisi -->
                                <div style="display: flex; flex-direction: column; gap: 4px; flex: 1; min-width: 140px;">
                                    <label style="font-size: 12px; color: #64748B; margin: 0;">Posisi</label>
                                    <div style="position: relative;">
                                        <select class="staff-flow-select" disabled style="width: 100%; padding: 6px 30px 6px 12px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; font-size: 14px; color: #1E293B; outline: none; appearance: none; cursor: default;">
                                            <?php
                                                $tuUnitLabel = format_staff_tu_unit_label(
                                                    (string) ($submitter['academic_unit_name'] ?? ($academicUnit['name'] ?? '-')),
                                                    (string) ($documentType['review_scope'] ?? 'prodi')
                                                );
                                            ?>
                                            <option selected><?= e($tuUnitLabel) ?></option>
                                        </select>
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); pointer-events: none;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </div>
                                </div>

                                <!-- Aksi -->
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <label style="font-size: 12px; color: #64748B; margin: 0;">Aksi</label>
                                    <div style="position: relative; width: 100%; min-width: 0;">
                                        <select class="staff-flow-select" disabled style="width: 100%; padding: 6px 30px 6px 12px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; font-size: 14px; color: #1E293B; outline: none; appearance: none; cursor: default;">
                                            <option selected>Periksa</option>
                                        </select>
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); pointer-events: none;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Lock Icon & Langkah berjalan -->
                        <div class="flow-step-1-lock" style="display: flex; flex-direction: column; align-items: center; gap: 4px; flex-shrink: 0; padding-left: 8px;">
                            <svg width="12" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <span style="font-size: 12px; color: #64748B; white-space: nowrap;">Langkah berjalan</span>
                        </div>
                    </div>

                    <!-- Connector Line 1 ke Dynamic Steps Container -->
                    <div id="connectorLineStep1" style="padding-left: 60px; height: 16px; display: flex; align-items: center;">
                        <div style="width: 1px; height: 100%; background: #CBD5E1;"></div>
                    </div>

                    <!-- Dynamic Steps Container (Rendered by JS) -->
                    <div id="dynamicStepsContainer" style="display: flex; flex-direction: column; gap: 0;">
                        <!-- Step items will be inserted dynamically here -->
                    </div>
                </div>

                <!-- Tombol + Tambah Langkah (Frame 517 #233:2686) -->
                <button type="button" id="btnAddRouteStep" onclick="window.signetFlowBuilder.addStep()" style="width: 100%; background: #FFFFFF; border: 1px solid #0C7D9E; border-radius: 8px; padding: 10px 16px; display: flex; align-items: center; justify-content: center; gap: 6px; font-size: 14px; font-weight: 600; color: #0C7D9E; cursor: pointer; margin-bottom: 16px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05); transition: background-color 0.15s ease;">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Tambah Langkah</span>
                </button>

                <!-- Banner Status Alur Valid / Error (Frame 517 #233:2693) -->
                <div id="flowStatusBanner" style="border-radius: 8px; padding: 10px 14px; display: flex; align-items: center; gap: 10px; margin-bottom: 12px; background: #DCFCE7; border: 1px solid #86EFAC;">
                    <svg id="flowStatusIcon" width="16" height="16" viewBox="0 0 24 24" fill="#15803D" stroke="none" style="flex-shrink: 0;">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="8 12 11 15 16 9" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></polyline>
                    </svg>
                    <span id="flowStatusText" style="font-size: 13px; color: #1E293B; line-height: 1.4;">Alur valid: ada 1 penandatangan.</span>
                </div>

                <!-- Template Placeholder Warning Banner (Frame 517 #233:2698) -->
                <div id="flowAlertWarning" style="background: #FFF7ED; border: 1px solid #FED7AA; border-radius: 8px; padding: 10px 14px; display: none; align-items: flex-start; gap: 10px; margin-bottom: 16px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#C2410C" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; margin-top: 1px;">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                    <div style="font-size: 13px; color: #1E293B; line-height: 1.5;">
                        Penanda <span id="flowAlertWarningMarkers" style="background: rgba(254, 243, 199, 0.8); padding: 1px 4px; border-radius: 4px; font-family: 'IBM Plex Mono', monospace; font-size: 12px; font-weight: 700; color: #1E293B;">{{ttd_1}}</span> di dokumen tidak akan terisi. Hapus penanda atau unggah perbaikan sebelum meneruskan.
                    </div>
                </div>

                <!-- Textarea Alasan Perubahan Alur (Frame 517 #233:2707) -->
                <div class="form-group" style="margin-top: 0;">
                    <label for="route_change_reason" style="display: block; font-size: 12px; font-weight: 600; color: #1E293B; margin-bottom: 6px;">
                        Alasan perubahan alur
                    </label>
                    <textarea 
                        id="route_change_reason" 
                        name="route_change_reason" 
                        rows="2" 
                        style="width: 100%; box-sizing: border-box; padding: 10px 12px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 14px; font-family: inherit; color: #1E293B; outline: none; resize: vertical;" 
                        placeholder="Contoh: Kaprodi hanya perlu menyetujui untuk dokumen ini." 
                        required></textarea>
                </div>
            </div>

            <!-- Footer Actions (Frame 517 #233:2713) -->
            <div class="staff-modal-footer space-between" style="background: transparent; border-top: 1px solid #E6EBF2; padding: 16px 24px; <?= !empty($isSysLainnya) ? 'justify-content: flex-end;' : '' ?>">
                <?php if (empty($isSysLainnya)): ?>
                <button type="button" class="btn-staff-link-reset" onclick="window.signetFlowBuilder.resetToDefault()" style="background: none; border: none; font-size: 14px; font-weight: 400; color: #0C7D9E; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; padding: 0;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="1 4 1 10 7 10"></polyline>
                        <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                    </svg>
                    <span>Kembalikan ke alur default</span>
                </button>
                <?php endif; ?>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <button type="button" onclick="closeModal('modal-change-route')" style="background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 8px; padding: 8px 18px; font-size: 15px; color: #1E293B; cursor: pointer; font-weight: 400;">Batal</button>
                    <button type="submit" id="btnSubmitChangeRoute" class="btn-change-route-submit" disabled>Simpan Alur</button>
                </div>
            </div>
        </form>
    </div>
</div>
