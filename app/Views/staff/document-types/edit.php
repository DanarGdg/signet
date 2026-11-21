<?php
/** @var array<string, mixed> $type */
$type = isset($type) && is_array($type) ? $type : [];
$id = (int) ($type['id'] ?? 0);
$name = $type['name'] ?? 'Surat Pengantar Magang';
$category = $type['category'] ?? ($type['category_badge'] ?? 'Magang');
$description = $type['description'] ?? 'Dipakai untuk mengajukan permohonan magang ke perusahaan atau instansi tujuan. Ajukan setelah Anda memperoleh calon tempat magang dan sebelum kegiatan dimulai.';
$reviewScope = (string) ($type['review_scope'] ?? 'prodi');
$ownershipUnitId = (int) ($type['academic_unit_id'] ?? 0);
$ownershipUnitName = (string) ($type['academic_unit_name'] ?? 'unit akademik Anda');
$examinerDisplay = match ($reviewScope) {
    'jurusan' => 'Admin Jurusan',
    'keuangan' => 'Admin Keuangan',
    'none', 'dosen' => '-',
    default => 'Admin Prodi sesuai Prodi mahasiswa',
};
$editableRules = is_array($type['editable_rules'] ?? null) ? $type['editable_rules'] : [];
$restrictedRules = is_array($type['restricted_rules'] ?? null) ? $type['restricted_rules'] : [];
$formatRules = is_array($type['format_rules'] ?? null) ? $type['format_rules'] : [];
$systemPlaceholders = is_array($type['system_placeholders'] ?? null) ? $type['system_placeholders'] : [];
$approvalRoutes = array_values(array_filter(
    is_array($type['approval_routes'] ?? null) ? $type['approval_routes'] : [],
    static fn (array $route): bool => ($route['role_type'] ?? '') !== 'staff_tu'
));
if ($reviewScope !== 'dosen' && $approvalRoutes === []) {
    $approvalRoutes = [
        ['role_type' => 'penandatangan', 'role_label' => 'Kajur', 'action_type' => 'sign'],
        ['role_type' => 'verifikator', 'role_label' => 'Kaprodi', 'action_type' => 'verify'],
    ];
}
?>

<div class="staff-queue-container">
    <form method="POST" action="<?= base_url('/staff/document-types/' . $id . '/update') ?>" enctype="multipart/form-data" id="form-edit-doctype">
        <?= csrf_field() ?>

        <!-- Page Header (Figma #253:706) -->
        <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 24px;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
                <div>
                    <h1 class="staff-page-title">
                        <?= e($name) ?>
                    </h1>
                    <p class="staff-page-subtitle" style="margin-bottom: 0;">Jenis dokumen milik <?= e($ownershipUnitName) ?></p>
                </div>
                <div class="staff-header-actions" style="gap: 8px;">
                    <a href="<?= base_url('/staff/document-types') ?>" style="background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 8px; padding: 11px 21px; color: #334155; font-size: 16px; font-weight: 500; line-height: 20px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0px 1px 1px rgba(0,0,0,0.05);">
                        Batal
                    </a>
                    <button type="submit" style="background: #0C7D9E; color: #FFFFFF; border: none; border-radius: 8px; padding: 10px 20px; font-size: 16px; font-weight: 600; line-height: 20px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0px 1px 1px rgba(0,0,0,0.05);">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M3.5 8L6.5 11L12.5 5" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </div>
            <div class="staff-accent-line"></div>
        </div>

        <!-- 2-Column Layout (Figma #253:625) -->
        <div class="doc-type-grid">
            <!-- LEFT COLUMN -->
            <div>
                <!-- Card 1: Informasi dasar -->
                <div class="form-section-card">
                    <h2 class="form-section-title">Informasi dasar</h2>

                    <div class="form-field-group">
                        <label class="form-field-label">NAMA JENIS DOKUMEN</label>
                        <input type="text" name="name" required value="<?= e($name) ?>" class="form-control-signet">
                    </div>

                    <div class="form-field-group">
                        <label class="form-field-label">KATEGORI</label>
                        <select name="category" class="form-control-signet">
                            <option value="Magang" <?= $category === 'Magang' ? 'selected' : '' ?>>Magang</option>
                            <option value="Keterangan" <?= $category === 'Keterangan' ? 'selected' : '' ?>>Keterangan</option>
                            <option value="Kegiatan" <?= $category === 'Kegiatan' ? 'selected' : '' ?>>Kegiatan</option>
                            <option value="Akademik" <?= $category === 'Akademik' ? 'selected' : '' ?>>Akademik</option>
                            <option value="Undangan" <?= $category === 'Undangan' ? 'selected' : '' ?>>Undangan</option>
                        </select>
                    </div>

                    <div class="form-field-group" style="margin-bottom: 0;">
                        <label class="form-field-label">DESKRIPSI DOKUMEN</label>
                        <textarea name="description" rows="3" class="form-control-signet" style="resize: vertical;"><?= e($description) ?></textarea>
                        <div class="form-field-subtext">Ditampilkan kepada mahasiswa di halaman detail template.</div>
                    </div>
                </div>

                <!-- Card 2: Tujuan dan Pemeriksa (Figma #252:237) -->
                <div class="form-section-card">
                    <h2 class="form-section-title">Tujuan dan Pemeriksa</h2>

                    <div class="form-field-group">
                        <label class="form-field-label">PILIHAN ALUR PENUGASAN</label>
                        <div class="radio-cards-row">
                            <label class="radio-card-option <?= $reviewScope !== 'dosen' ? 'active' : '' ?>" id="card-option-tu">
                                <input type="radio" name="flow_choice" id="flow-choice-tu" value="tu" <?= $reviewScope !== 'dosen' ? 'checked' : '' ?> onchange="handleFlowChoiceChange('tu')">
                                <div class="radio-card-dot">
                                    <div class="radio-card-dot-inner"></div>
                                </div>
                                <div class="radio-card-content">
                                    <div class="radio-card-title">Antrean TU</div>
                                    <div class="radio-card-desc">Melalui pemeriksaan awal Staff Tata Usaha.</div>
                                </div>
                            </label>

                            <label class="radio-card-option <?= $reviewScope === 'dosen' ? 'active' : '' ?>" id="card-option-dosen">
                                <input type="radio" name="flow_choice" id="flow-choice-dosen" value="dosen" <?= $reviewScope === 'dosen' ? 'checked' : '' ?> onchange="handleFlowChoiceChange('dosen')">
                                <div class="radio-card-dot">
                                    <div class="radio-card-dot-inner"></div>
                                </div>
                                <div class="radio-card-content">
                                    <div class="radio-card-title">Langsung ke dosen</div>
                                    <div class="radio-card-desc">Langsung diajukan ke Dosen Penandatangan tanpa verifikasi TU.</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="form-field-group" id="tu-scope-wrapper" style="<?= $reviewScope === 'dosen' ? 'display: none;' : '' ?>">
                        <label class="form-field-label">TINGKAT PEMERIKSAAN TU</label>
                        <select name="review_scope" id="input-review-scope" class="form-control-signet" onchange="syncReviewScope()">
                            <option value="prodi" <?= $reviewScope === 'prodi' ? 'selected' : '' ?>>Diperiksa Staff TU Program Studi</option>
                            <option value="jurusan" <?= $reviewScope === 'jurusan' ? 'selected' : '' ?>>Diperiksa Staff TU Jurusan</option>
                            <option value="keuangan" <?= $reviewScope === 'keuangan' ? 'selected' : '' ?>>Diperiksa Admin Keuangan Jurusan</option>
                            <option value="none" <?= $reviewScope === 'none' ? 'selected' : '' ?>>Tidak memerlukan pemeriksaan TU</option>
                            <option value="dosen" <?= $reviewScope === 'dosen' ? 'selected' : '' ?> style="display: none;">Langsung ke Dosen (tanpa Staff TU)</option>
                        </select>
                        <div class="form-field-subtext">Pilih pemeriksa TU atau lewati pemeriksaan TU. Tanpa pemeriksaan TU, alur dimulai dari pejabat pertama di sebelah kanan.</div>
                    </div>

                    <div class="form-field-group">
                        <label class="form-field-label">UNIT PEMILIK JENIS DOKUMEN</label>
                        <select name="academic_unit_id" id="input-academic-unit" class="form-control-signet">
                            <?php foreach (($units ?? []) as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>" data-type="<?= e($unit['type']) ?>" <?= (int) $unit['id'] === $ownershipUnitId ? 'selected' : '' ?>>
                                    <?= e($unit['name']) ?> (<?= e($unit['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-field-subtext">Pemilik Jurusan membuat jenis dokumen yang terlihat oleh mahasiswa di seluruh Prodi Jurusan itu. Pemilik Prodi membatasi jenis dokumen hanya untuk mahasiswa Prodi tersebut.</div>
                    </div>

                    <div class="form-field-group" id="examiner-field-wrapper" style="margin-bottom: 0; <?= $reviewScope === 'dosen' ? 'display: none;' : '' ?>">
                        <label class="form-field-label">PEMERIKSA</label>
                        <input type="text" id="examiner-display" class="form-control-signet" value="<?= e($examinerDisplay) ?>" readonly>
                        <div class="form-field-subtext">Ditentukan otomatis dari tujuan pemeriksaan dan unit pemilik.</div>
                    </div>
                </div>

                <!-- Card 3: Template Berkas & Penanda Sistem Terdeteksi (Figma #253:767) -->
                <div class="form-section-card">
                    <h2 class="form-section-title">Template</h2>

                    <!-- Connected DOCX File Box -->
                    <div class="file-dropzone" data-docx-dropzone data-input-id="input-edit-docx" data-filename-target="edit-template-filename" data-status-target="edit-template-upload-status" data-markers-target="edit-template-upload-markers" data-validation-url="<?= e(base_url('/staff/document-types/validate-template')) ?>" tabindex="0" role="group" style="border: 1px solid #DDE3EC; border-radius: 4px; padding: 12px; display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 8px; background: #FFFFFF; transition: all 0.2s ease;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 40px; height: 40px; background: #0C7D9E; border-radius: 8px; display: flex; flex-direction: column; align-items: center; justify-content: center; flex-shrink: 0; color: #FFFFFF;">
                                <span style="font-size: 9px; font-weight: 900; letter-spacing: -0.45px; line-height: 1; text-transform: uppercase;">DOCX</span>
                                <svg width="12" height="13" viewBox="0 0 12 13" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-top: 2px;">
                                    <path d="M7 1H2.5C1.95 1 1.5 1.45 1.5 2V11C1.5 11.55 1.95 12 2.5 12H9.5C10.05 12 10.5 11.55 10.5 11V4.5L7 1Z" stroke="white" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <p id="edit-template-upload-status" class="template-upload-status" role="status" aria-live="polite" style="margin: 0 0 16px; font-size: 12px; color: #64748B;">
                                Jatuhkan DOCX di area berkas untuk memilih versi baru. Penanda diperiksa saat disimpan.
                            </p>
                            <div id="edit-template-upload-markers" style="display: flex; flex-wrap: wrap; gap: 6px; margin: -8px 0 14px;" aria-live="polite"></div>
                            <div>
                                <div id="edit-template-filename" style="font-size: 14px; font-weight: 700; color: #1E293B; letter-spacing: -0.3px;">template-surat-pengantar magangv2.1.docx</div>
                                <div style="font-size: 12px; color: #64748B; margin-top: 2px;">48 KB</div>
                            </div>
                        </div>

                        <div>
                            <button type="button" onclick="document.getElementById('input-edit-docx').click()" style="background: #FFFFFF; border: 1px solid #0C7D9E; border-radius: 4px; padding: 8px 14px; font-size: 14px; font-weight: 500; color: #0C7D9E; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                                <svg width="11" height="11" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M6 8.25V1.5M6 1.5L3.375 4.125M6 1.5L8.625 4.125M1.5 10.5H10.5" stroke="#0C7D9E" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Unggah Versi Baru</span>
                            </button>
                            <input type="file" id="input-edit-docx" name="template_file" accept=".docx" style="display: none;" onchange="handleEditDocxChange(this)">
                        </div>
                    </div>

                    <!-- PENANDA SISTEM TERDETEKSI -->
                    <div style="margin-bottom: 14px;">
                        <div style="font-size: 12px; font-weight: 600; color: #334155; text-transform: uppercase; margin-bottom: 8px;">
                            PENANDA SISTEM TERDETEKSI
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                            <?php foreach ($systemPlaceholders as $tag): ?>
                                <span style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 11px; background: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 8px; font-family: 'IBM Plex Mono', monospace; font-size: 12px; color: #334155;">
                                    <svg width="10" height="12" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect x="1" y="5" width="8" height="6" rx="1" stroke="#475569" stroke-width="1.2"/>
                                        <path d="M2.8 5V3.4C2.8 2.18 3.78 1.2 5 1.2C6.22 1.2 7.2 2.18 7.2 3.4V5" stroke="#475569" stroke-width="1.2"/>
                                    </svg>
                                    <span><?= $tag ?></span>
                                    <svg width="13" height="13" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <circle cx="6.5" cy="6.5" r="5.5" stroke="#10B981" stroke-width="1.2"/>
                                        <path d="M4.2 6.5L5.8 8.1L8.8 5.1" stroke="#10B981" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Validation Match Status Message -->
                    <div style="background: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 8px; padding: 9px 13px; display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 500; color: #065F46;">
                        <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="7.5" cy="7.5" r="6.5" fill="#10B981"/>
                            <path d="M4.8 7.5L6.6 9.3L10.2 5.7" stroke="white" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Cocok dengan alur: 2 penanda tanda tangan untuk 2 langkah Tanda Tangan.</span>
                    </div>
                </div>

                <!-- Card 4: Aturan Template Tags (Figma #253:818) -->
                <div class="form-section-card" style="margin-bottom: 0;">
                    <h2 class="form-section-title">Template</h2>

                    <div class="form-field-group">
                        <label class="form-field-label">BOLEH DIUBAH</label>
                        <textarea name="editable_rules" rows="4" class="form-control-signet" placeholder="Satu aturan per baris"><?= e(implode("\n", $editableRules)) ?></textarea>
                    </div>
                    <div class="form-field-group">
                        <label class="form-field-label">JANGAN DIUBAH</label>
                        <textarea name="restricted_rules" rows="3" class="form-control-signet" placeholder="Satu aturan per baris"><?= e(implode("\n", $restrictedRules)) ?></textarea>
                    </div>
                    <div class="form-field-group" style="margin-bottom: 16px;">
                        <label class="form-field-label">FORMAT</label>
                        <textarea name="format_rules" rows="2" class="form-control-signet" placeholder="Satu aturan per baris"><?= e(implode("\n", $formatRules)) ?></textarea>
                    </div>

                    <div style="border-top: 1px solid #DDE3EC; padding-top: 12px;">
                        <div class="form-field-subtext" style="margin-top: 0;">Ditampilkan di halaman detail template mahasiswa.</div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN -->
            <div>
                <!-- Card 1: Alur default (Figma #253:859) -->
                <div class="form-section-card">
                    <h2 class="form-section-title" style="font-size: 22px; color: #1E293B;">Alur default</h2>

                    <div id="route-steps-list" style="margin-bottom: 16px;">
                        <?php $hasTuReview = in_array($reviewScope, ['prodi', 'jurusan', 'keuangan'], true); ?>
                        <?php if ($hasTuReview):
                            $staffLabel = match ($reviewScope) {
                                'jurusan' => 'Admin Jurusan',
                                'keuangan' => 'Admin Keuangan',
                                default => 'Admin Prodi',
                            };
                        ?>
                            <div class="route-step-card route-auto-review-step" id="default-review-step" style="background: #F1F5F9; border: 1px solid #CBD5E1; padding: 13px 17px;">
                                <div class="route-step-left">
                                    <span class="route-step-badge-num">1</span>
                                    <span class="route-pill-item">Periksa</span>
                                    <span class="route-pill-item" id="step-1-examiner-label"><?= e($staffLabel) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php foreach ($approvalRoutes as $index => $route):
                            $stepNumber = $index + ($hasTuReview ? 2 : 1);
                            $roleLabel = (string) ($route['role_label'] ?? 'Pejabat');
                            $actionType = ($route['action_type'] ?? 'verify') === 'sign' ? 'sign' : 'verify';
                            $roleOptions = array_values(array_unique([$roleLabel, 'Kajur', 'Kaprodi']));
                        ?>
                            <div class="route-step-connector" id="edit-conn-step-<?= $stepNumber ?>"><div class="route-step-connector-line"></div></div>
                            <div class="route-step-card approval-step-card" id="edit-step-card-<?= $stepNumber ?>" style="padding: 13px 17px;">
                                <div class="route-step-left">
                                    <span class="route-step-badge-num"><?= $stepNumber ?></span>
                                    <select name="workflow_steps[]" class="form-control-signet step-role-input step-role-select" style="width: auto;" aria-label="Jabatan langkah <?= $stepNumber ?>" onchange="syncWorkflowConfiguration()">
                                        <?php foreach ($roleOptions as $option): ?>
                                            <option value="<?= e($option) ?>" <?= $option === $roleLabel ? 'selected' : '' ?>><?= e($option) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="workflow_actions[]" class="form-control-signet step-action-input step-action-select" style="width: auto;" aria-label="Tindakan langkah <?= $stepNumber ?>" onchange="syncWorkflowConfiguration()">
                                        <option value="verify" <?= $actionType === 'verify' ? 'selected' : '' ?>>ACC</option>
                                        <option value="sign" <?= $actionType === 'sign' ? 'selected' : '' ?>>Tanda Tangan</option>
                                    </select>
                                </div>
                                <button type="button" class="step-remove-button" onclick="removeStepInEdit(<?= $stepNumber ?>)" aria-label="Hapus langkah <?= e($roleLabel) ?>">&times;</button>
                                <div class="route-step-error-msg" style="display: none;">Jabatan sudah ada di alur ini.</div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="btn-route-add-step" onclick="addNewStepInEdit()">
                        <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5.5 1V10M1 5.5H10" stroke="#0C7D9E" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                        <span>Tambah Langkah</span>
                    </button>

                    <!-- Green Valid Route Banner (Figma #253:947) -->
                    <div id="edit-route-valid-banner" style="background: #DCFCE7; border: 1px solid #86EFAC; border-radius: 8px; padding: 11px 15px; display: flex; align-items: center; gap: 10px; font-size: 13px; font-weight: 400; color: #1E293B; margin-top: 20px;">
                        <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="7.5" cy="7.5" r="6.5" fill="#16A34A"/>
                            <path d="M4.8 7.5L6.6 9.3L10.2 5.7" stroke="white" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Alur valid: setiap langkah memiliki tindakan.</span>
                    </div>

                    <!-- Figma Frame #257:1820 — Banner Peringatan Penanda Tidak Cocok -->
                    <div class="route-mismatch-banner" id="route-mismatch-box" style="display: none;">
                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                            <path d="M9 2L16.5 15H1.5L9 2Z" fill="#F59E0B"/>
                            <path d="M9 7V10M9 12.5H9.008" stroke="white" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                        <div id="route-mismatch-message">
                            <strong>Penanda tidak cocok:</strong> <code>{{ttd_kajur}}</code> tidak ada langkah Tanda Tangan untuk Kajur.
                        </div>
                    </div>

                    <!-- Figma Frame #257:1924 — Banner Status Alur Tidak Valid -->
                    <div class="route-invalid-banner" id="route-invalid-banner" style="display: none;">
                        <span class="badge-route-error">Error</span>
                        <span>Alur tidak valid: jabatan ganda.</span>
                    </div>
                    <label class="form-field-label" for="input-template-markers">PENANDA SISTEM</label>
                    <textarea name="template_markers" id="input-template-markers" rows="2" class="form-control-signet" placeholder="{{nomor_surat}}, {{qr_verifikasi}}, {{ttd_kajur}}"><?= e(implode(', ', $systemPlaceholders)) ?></textarea>
                    <div class="form-field-subtext">Wajib: {{nomor_surat}} dan {{qr_verifikasi}}. Penanda TTD wajib sesuai dengan langkah yang memilih Tanda Tangan.</div>
                </div>

                <!-- Card 2: Pratinjau untuk mahasiswa (Figma #253:952) -->
                <div class="form-section-card" style="margin-bottom: 0;">
                    <h2 class="form-section-title" style="color: #064559; padding-bottom: 8px; border-bottom: 1px solid #DDE3EC;">Pratinjau untuk mahasiswa</h2>

                    <div class="preview-timeline-container" id="workflow-preview-timeline">
                        <!-- Node 1: Diajukan -->
                        <div class="preview-timeline-node">
                            <div class="preview-timeline-indicator"></div>
                            <div class="preview-timeline-content">
                                <div>
                                    <div class="preview-timeline-title">Diajukan</div>
                                    <div class="preview-timeline-sub">Dimas Prakoso (Pemohon)</div>
                                </div>
                            </div>
                        </div>

                        <!-- Node 2: Diperiksa TU -->
                        <div class="preview-timeline-node">
                            <div class="preview-timeline-indicator"></div>
                            <div class="preview-timeline-content">
                                <div>
                                    <div class="preview-timeline-title">Diperiksa TU</div>
                                    <div class="preview-timeline-sub">Admin Prodi</div>
                                </div>
                            </div>
                        </div>

                        <!-- Node 3: Kaprodi ACC -->
                        <div class="preview-timeline-node">
                            <div class="preview-timeline-indicator"></div>
                            <div class="preview-timeline-content">
                                <div class="preview-timeline-title" style="color: #5B6B82;">Kaprodi</div>
                                <span class="badge-timeline-acc">ACC</span>
                            </div>
                        </div>

                        <!-- Node 4: Kajur Tanda Tangan -->
                        <div class="preview-timeline-node">
                            <div class="preview-timeline-indicator"></div>
                            <div class="preview-timeline-content">
                                <div class="preview-timeline-title" style="color: #5B6B82;">Kajur</div>
                                <span style="background: #FFEDD5; color: #9A3412; font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 4px; line-height: 16px;">Tanda Tangan</span>
                            </div>
                        </div>

                        <!-- Node 5: Selesai -->
                        <div class="preview-timeline-node">
                            <div class="preview-timeline-indicator finish">
                                <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 7L5.8 9.8L11 4.5" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <div class="preview-timeline-content">
                                <div class="preview-timeline-title" style="color: #5B6B82;">Selesai</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Bottom Bar (Figma #253:1039) -->
        <div class="sticky-bottom-bar">
            <div class="sticky-bar-text">
                Perubahan belum disimpan
            </div>
            <div class="sticky-bar-actions">
                <a href="<?= base_url('/staff/document-types') ?>" style="background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 8px; padding: 13px 21px; color: #334155; font-size: 16px; font-weight: 500; line-height: 20px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0px 1px 1px rgba(0,0,0,0.05);">
                    Batal
                </a>
                <button type="submit" style="background: #0C7D9E; color: #FFFFFF; border: none; border-radius: 8px; padding: 12px 20px; font-size: 16px; font-weight: 600; line-height: 20px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0px 1px 1px rgba(0,0,0,0.05);">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3.5 8L6.5 11L12.5 5" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function handleFlowChoiceChange(choice) {
    const scopeInput = document.getElementById('input-review-scope');
    if (choice === 'dosen') {
        if (scopeInput) scopeInput.value = 'dosen';
    } else if (scopeInput && scopeInput.value === 'dosen') {
        scopeInput.value = 'prodi';
    }
    syncReviewScope();
}

function syncReviewScope() {
    const scopeInput = document.getElementById('input-review-scope');
    const unitSelect = document.getElementById('input-academic-unit');
    const examinerWrapper = document.getElementById('examiner-field-wrapper');
    const examinerDisplay = document.getElementById('examiner-display');
    const tuScopeWrapper = document.getElementById('tu-scope-wrapper');
    const cardTu = document.getElementById('card-option-tu');
    const cardDosen = document.getElementById('card-option-dosen');
    const radioTu = document.getElementById('flow-choice-tu');
    const radioDosen = document.getElementById('flow-choice-dosen');
    if (!scopeInput || !unitSelect) return;

    const scope = scopeInput.value;
    const isDirectDosen = scope === 'dosen';
    const hasTuReview = ['prodi', 'jurusan', 'keuangan'].includes(scope);

    if (cardTu && cardDosen && radioTu && radioDosen) {
        cardTu.classList.toggle('active', !isDirectDosen);
        cardDosen.classList.toggle('active', isDirectDosen);
        radioTu.checked = !isDirectDosen;
        radioDosen.checked = isDirectDosen;
    }
    if (tuScopeWrapper) tuScopeWrapper.style.display = isDirectDosen ? 'none' : '';
    const requiredUnitType = ['jurusan', 'keuangan'].includes(scope) ? 'jurusan' : null;

    let selectedOption = unitSelect.options[unitSelect.selectedIndex];
    for (const option of unitSelect.options) {
        option.disabled = requiredUnitType !== null && option.dataset.type !== requiredUnitType;
    }

    if (requiredUnitType !== null && (!selectedOption || selectedOption.disabled)) {
        const firstAllowed = Array.from(unitSelect.options).find(option => !option.disabled);
        if (firstAllowed) {
            unitSelect.value = firstAllowed.value;
            selectedOption = firstAllowed;
        }
    }

    if (examinerWrapper) examinerWrapper.style.display = hasTuReview ? 'flex' : 'none';
    if (examinerDisplay) {
        examinerDisplay.value = ({
            prodi: 'Admin Prodi sesuai Prodi mahasiswa',
            jurusan: 'Admin Jurusan',
            keuangan: 'Admin Keuangan',
        })[scope] || '-';
    }
    const reviewStep = document.getElementById('default-review-step');
    if (reviewStep) reviewStep.style.display = hasTuReview ? '' : 'none';
    const reviewLabel = document.getElementById('step-1-examiner-label');
    if (reviewLabel) reviewLabel.textContent = examinerDisplay ? examinerDisplay.value : '';
    const firstConnector = document.getElementById('edit-conn-step-2');
    if (firstConnector) firstConnector.style.display = hasTuReview ? '' : 'none';
    syncStepNumbers();
    syncRequiredMarkers();
    renderWorkflowPreview();
    validateWorkflow();
}

document.addEventListener('DOMContentLoaded', function() {
    syncReviewScope();
    syncWorkflowConfiguration();

    const form = document.getElementById('form-edit-doctype');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateWorkflow()) {
                e.preventDefault();
                const hasDuplicate = checkDuplicateRoles();
                const hasMismatch = checkTemplateMismatch();
                if (hasDuplicate) {
                    alert('Tidak dapat menyimpan: Alur tidak valid (jabatan ganda).');
                } else if (hasMismatch) {
                    alert('Tidak dapat menyimpan: Penanda template {{ttd_kajur}} tidak cocok dengan alur penandatangan.');
                }
                return false;
            }
        });
    }
});

function handleEditDocxChange(input) {
    if (input.files && input.files[0]) {
        const nameEl = document.getElementById('edit-template-filename');
        if (nameEl) nameEl.textContent = input.files[0].name;
    }
}

function addNewStepInEdit() {
    const list = document.getElementById('route-steps-list');
    if (!list) return;

    const roleInputs = Array.from(list.querySelectorAll('.step-role-input'));
    const role = roleInputs.some(input => input.value === 'Kajur') ? 'Kaprodi' : 'Kajur';
    const stepId = Date.now();
    const connDiv = document.createElement('div');
    connDiv.className = 'route-step-connector';
    connDiv.innerHTML = '<div class="route-step-connector-line"></div>';
    list.appendChild(connDiv);

    const stepDiv = document.createElement('div');
    stepDiv.className = 'route-step-card approval-step-card';
    stepDiv.id = 'edit-step-card-' + stepId;
    stepDiv.style.padding = '13px 17px';
    stepDiv.innerHTML = `
        <div class="route-step-left">
            <span class="route-step-badge-num"></span>
            <select name="workflow_steps[]" class="form-control-signet step-role-input step-role-select" style="width: auto;" aria-label="Jabatan langkah baru" onchange="syncWorkflowConfiguration()">
                <option value="Kajur" ${role === 'Kajur' ? 'selected' : ''}>Kajur</option>
                <option value="Kaprodi" ${role === 'Kaprodi' ? 'selected' : ''}>Kaprodi</option>
            </select>
            <select name="workflow_actions[]" class="form-control-signet step-action-input step-action-select" style="width: auto;" aria-label="Tindakan langkah baru" onchange="syncWorkflowConfiguration()">
                <option value="verify" selected>ACC</option>
                <option value="sign">Tanda Tangan</option>
            </select>
        </div>
        <button type="button" class="step-remove-button" onclick="removeStepInEdit(${stepId})" aria-label="Hapus langkah">&times;</button>
        <div class="route-step-error-msg" style="display: none;">Jabatan sudah ada di alur ini.</div>
    `;
    list.appendChild(stepDiv);

    syncWorkflowConfiguration();
}

function removeStepInEdit(stepNum) {
    const card = document.getElementById('edit-step-card-' + stepNum);
    if (card) card.remove();
    syncWorkflowConfiguration();
}

/**
 * Validasi Alur di Edit: Deteksi duplikasi jabatan dan penanda template
 */
function checkDuplicateRoles() {
    const stepInputs = document.querySelectorAll('#route-steps-list .step-role-input');
    const roleCounts = {};

    stepInputs.forEach(input => {
        const role = input.value.trim();
        roleCounts[role] = (roleCounts[role] || 0) + 1;
    });

    let hasDuplicate = false;
    stepInputs.forEach(input => {
        const card = input.closest('.route-step-card');
        const errorMsg = card ? card.querySelector('.route-step-error-msg') : null;
        const role = input.value.trim();

        if (roleCounts[role] > 1) {
            hasDuplicate = true;
            if (card) card.classList.add('error');
            if (errorMsg) errorMsg.style.display = 'flex';
        } else {
            if (card) card.classList.remove('error');
            if (errorMsg) errorMsg.style.display = 'none';
        }
    });

    const invalidBanner = document.getElementById('route-invalid-banner');
    if (invalidBanner) {
        invalidBanner.style.display = hasDuplicate ? 'flex' : 'none';
    }

    return hasDuplicate;
}

function checkTemplateMismatch() {
    const scope = document.getElementById('input-review-scope')?.value;
    const markerField = document.getElementById('input-template-markers');
    const markers = markerField ? (markerField.value.match(/\{\{[a-zA-Z0-9_]+\}\}/g) || []) : [];
    const expected = ['{{nomor_surat}}', '{{qr_verifikasi}}'];
    document.querySelectorAll('#route-steps-list .approval-step-card').forEach(card => {
        const role = card.querySelector('.step-role-input')?.value || '';
        const action = card.querySelector('.step-action-input')?.value || 'verify';
        if (action === 'sign') expected.push(signatureMarkerForRole(role));
    });
    const required = Array.from(new Set(expected));
    const missing = required.filter(marker => !markers.includes(marker));
    const unexpected = markers.filter(marker => /^{{ttd_[a-z0-9_]+}}$/i.test(marker) && !required.includes(marker));
    const mismatchBox = document.getElementById('route-mismatch-box');
    const hasMismatch = scope !== 'dosen' && (missing.length > 0 || unexpected.length > 0);

    if (mismatchBox) {
        mismatchBox.style.display = hasMismatch ? 'flex' : 'none';
    }
    const mismatchMessage = document.getElementById('route-mismatch-message');
    if (mismatchMessage && hasMismatch) {
        mismatchMessage.textContent = missing.length
            ? 'Template wajib memuat ' + missing[0] + ' sesuai alur Tanda Tangan.'
            : unexpected[0] + ' tidak memiliki langkah Tanda Tangan yang sesuai.';
    }

    return hasMismatch;
}

function signatureMarkerForRole(role) {
    const value = role.toLowerCase();
    if (value.includes('kajur')) return '{{ttd_kajur}}';
    if (value.includes('kaprodi')) return '{{ttd_kaprodi}}';
    return '{{ttd_' + value.replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '') + '}}';
}

function syncRequiredMarkers() {
    const markerField = document.getElementById('input-template-markers');
    if (!markerField) return;
    const current = markerField.value.match(/\{\{[a-zA-Z0-9_]+\}\}/g) || [];
    const markers = ['{{nomor_surat}}', '{{qr_verifikasi}}'].concat(
        current.filter(marker => !/^{{ttd_[a-z0-9_]+}}$/i.test(marker))
    );
    document.querySelectorAll('#route-steps-list .approval-step-card').forEach(card => {
        const role = card.querySelector('.step-role-input')?.value || '';
        const action = card.querySelector('.step-action-input')?.value || 'verify';
        if (action === 'sign') markers.push(signatureMarkerForRole(role));
    });
    markerField.value = Array.from(new Set(markers)).join(', ');
}

function syncStepNumbers() {
    const hasTuReview = ['prodi', 'jurusan', 'keuangan'].includes(document.getElementById('input-review-scope')?.value);
    document.querySelectorAll('#route-steps-list .approval-step-card').forEach((card, index) => {
        const number = card.querySelector('.route-step-badge-num');
        if (number) number.textContent = String(index + (hasTuReview ? 2 : 1));
    });
}

function syncWorkflowConfiguration() {
    syncStepNumbers();
    syncRequiredMarkers();
    renderWorkflowPreview();
    validateWorkflow();
}

function renderWorkflowPreview() {
    const timeline = document.getElementById('workflow-preview-timeline');
    const scope = document.getElementById('input-review-scope')?.value || 'prodi';
    if (!timeline) return;

    const steps = [{ label: 'Diajukan', sub: 'Dimas Prakoso (Pemohon)' }];
    if (['prodi', 'jurusan', 'keuangan'].includes(scope)) {
        const examinerLabels = {
            prodi: 'Admin Prodi',
            jurusan: 'Admin Jurusan',
            keuangan: 'Admin Keuangan',
        };
        steps.push({ label: 'Diperiksa TU', sub: examinerLabels[scope], badge: 'Periksa' });
    }

    if (scope === 'dosen') {
        steps.push({ label: 'Dosen Tujuan', sub: 'Penandatangan', badge: 'Tanda Tangan' });
    } else {
        document.querySelectorAll('#route-steps-list .approval-step-card').forEach(card => {
            const role = card.querySelector('.step-role-input')?.value || 'Pejabat';
            const action = card.querySelector('.step-action-input')?.value || 'verify';
            steps.push({ label: role, badge: action === 'sign' ? 'Tanda Tangan' : 'ACC' });
        });
    }
    steps.push({ label: 'Selesai', end: true });

    timeline.replaceChildren(...steps.map(step => {
        const node = document.createElement('div');
        node.className = 'preview-timeline-node';
        const indicator = document.createElement('div');
        indicator.className = 'preview-timeline-indicator' + (step.end ? ' finish' : (step.badge ? ' dashed' : ''));
        if (step.end) {
            indicator.innerHTML = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 7L5.8 9.8L11 4.5" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        }

        const content = document.createElement('div');
        content.className = 'preview-timeline-content';
        const title = document.createElement('div');
        title.className = 'preview-timeline-title';
        title.textContent = step.label;
        if (step.end || step.badge) title.style.color = step.end ? '#94A3B8' : '#5B6B82';
        content.appendChild(title);
        if (step.sub) {
            const subtitle = document.createElement('div');
            subtitle.className = 'preview-timeline-sub';
            subtitle.textContent = step.sub;
            content.appendChild(subtitle);
        }
        if (step.badge) {
            const badge = document.createElement('span');
            badge.className = step.badge === 'ACC' ? 'badge-timeline-acc' : 'badge-timeline-wait';
            badge.textContent = step.badge;
            content.appendChild(badge);
        }
        node.append(indicator, content);
        return node;
    }));
}

function validateWorkflow() {
    const hasDuplicate = checkDuplicateRoles();
    const hasMismatch = checkTemplateMismatch();
    const validBanner = document.getElementById('edit-route-valid-banner');
    const hasSteps = document.querySelectorAll('#route-steps-list .approval-step-card').length > 0;
    const directFlow = document.getElementById('input-review-scope')?.value === 'dosen';

    if (validBanner) {
        validBanner.style.display = (!hasDuplicate && !hasMismatch && (hasSteps || directFlow)) ? 'flex' : 'none';
    }

    return !hasDuplicate && !hasMismatch && (hasSteps || directFlow);
}
</script>
<script src="<?= asset('js/template-upload.js') ?>"></script>
