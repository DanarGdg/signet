<?php
$id = (int) ($type['id'] ?? 0);
$name = $type['name'] ?? 'Surat Pengantar Magang';
$category = !empty($type['functional_category'])
    ? (string) $type['functional_category']
    : (string) ($type['category_badge'] ?? 'Magang');
$description = $type['description'] ?? 'Dipakai untuk mengajukan permohonan magang ke perusahaan atau instansi tujuan. Ajukan setelah Anda memperoleh calon tempat magang dan sebelum kegiatan dimulai.';
$reviewScope = (string) ($type['review_scope'] ?? 'prodi');
$ownershipUnitId = (int) ($type['academic_unit_id'] ?? 0);
$ownershipUnitName = (string) ($type['academic_unit_name'] ?? 'unit akademik Anda');
$examinerDisplay = $reviewScope === 'none'
    ? '-'
    : ($reviewScope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi sesuai Prodi mahasiswa');
$editableRulesText = implode("\n", is_array($type['editable_rules'] ?? null) ? $type['editable_rules'] : []);
$restrictedRulesText = implode("\n", is_array($type['restricted_rules'] ?? null) ? $type['restricted_rules'] : []);
$formatRulesText = implode("\n", is_array($type['format_rules'] ?? null) ? $type['format_rules'] : []);
$storedMarkers = is_array($type['system_placeholders'] ?? null) ? $type['system_placeholders'] : [];
$templateMarkersText = implode(', ', $storedMarkers);
$detectedMarkersPreview = $storedMarkers;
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
                                    <div class="radio-card-desc">Melewati pemeriksaan awal oleh Staff Tata Usaha.</div>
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
                            <option value="none" <?= $reviewScope === 'none' ? 'selected' : '' ?>>Tanpa Pemeriksaan TU</option>
                            <option value="dosen" <?= $reviewScope === 'dosen' ? 'selected' : '' ?> style="display: none;">Langsung ke Dosen (tanpa Staff TU)</option>
                        </select>
                        <div class="form-field-subtext">Pemeriksaan Prodi otomatis diarahkan ke Admin Prodi mahasiswa. Pemeriksaan Jurusan diarahkan ke Admin Jurusan pemilik.</div>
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
                    <div style="border: 1px solid #DDE3EC; border-radius: 4px; padding: 12px; display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 16px; background: #FFFFFF;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 40px; height: 40px; background: #0C7D9E; border-radius: 8px; display: flex; flex-direction: column; align-items: center; justify-content: center; flex-shrink: 0; color: #FFFFFF;">
                                <span style="font-size: 9px; font-weight: 900; letter-spacing: -0.45px; line-height: 1; text-transform: uppercase;">DOCX</span>
                                <svg width="12" height="13" viewBox="0 0 12 13" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-top: 2px;">
                                    <path d="M7 1H2.5C1.95 1 1.5 1.45 1.5 2V11C1.5 11.55 1.95 12 2.5 12H9.5C10.05 12 10.5 11.55 10.5 11V4.5L7 1Z" stroke="white" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <?php
                            $activeTemplate = $type['active_template'] ?? null;
                            $tplFileName = is_array($activeTemplate) && !empty($activeTemplate['file_name'])
                                ? (string) $activeTemplate['file_name']
                                : 'Belum ada template aktif';
                            $tplFileSize = is_array($activeTemplate) && !empty($activeTemplate['file_size_kb'])
                                ? ((int) $activeTemplate['file_size_kb']) . ' KB'
                                : '-';
                            ?>
                            <div>
                                <div id="edit-template-filename" style="font-size: 14px; font-weight: 700; color: #1E293B; letter-spacing: -0.3px;"><?= e($tplFileName) ?></div>
                                <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($tplFileSize) ?></div>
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
                            <?php foreach ($detectedMarkersPreview as $tag): ?>
                                <span style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 11px; background: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 8px; font-family: 'IBM Plex Mono', monospace; font-size: 12px; color: #334155;">
                                    <svg width="10" height="12" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect x="1" y="5" width="8" height="6" rx="1" stroke="#475569" stroke-width="1.2"/>
                                        <path d="M2.8 5V3.4C2.8 2.18 3.78 1.2 5 1.2C6.22 1.2 7.2 2.18 7.2 3.4V5" stroke="#475569" stroke-width="1.2"/>
                                    </svg>
                                    <span><?= e((string) $tag) ?></span>
                                    <svg width="13" height="13" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <circle cx="6.5" cy="6.5" r="5.5" stroke="#10B981" stroke-width="1.2"/>
                                        <path d="M4.2 6.5L5.8 8.1L8.8 5.1" stroke="#10B981" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>

                <?php
                $markersSubtext = 'Ditampilkan di halaman detail template dan pengajuan mahasiswa.';
                require __DIR__ . '/_rules-card.php';
                ?>
            </div>

            <!-- RIGHT COLUMN -->
            <div>
                <?php
                $initialRouteSteps = $type['approval_routes'] ?? [];
                $initialReviewScope = (string) ($type['review_scope'] ?? 'prodi');
                $formId = 'form-edit-doctype';
                require __DIR__ . '/_route-builder.php';
                ?>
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
    const cardTu = document.getElementById('card-option-tu');
    const cardDosen = document.getElementById('card-option-dosen');
    const radioTu = document.getElementById('flow-choice-tu');
    const radioDosen = document.getElementById('flow-choice-dosen');
    const tuScopeWrapper = document.getElementById('tu-scope-wrapper');
    const examinerWrapper = document.getElementById('examiner-field-wrapper');
    const scopeInput = document.getElementById('input-review-scope');

    if (choice === 'dosen') {
        if (cardTu) cardTu.classList.remove('active');
        if (cardDosen) cardDosen.classList.add('active');
        if (radioDosen) radioDosen.checked = true;
        if (tuScopeWrapper) tuScopeWrapper.style.display = 'none';
        if (examinerWrapper) examinerWrapper.style.display = 'none';
        if (scopeInput) {
            scopeInput.value = 'dosen';
        }
    } else {
        if (cardDosen) cardDosen.classList.remove('active');
        if (cardTu) cardTu.classList.add('active');
        if (radioTu) radioTu.checked = true;
        if (tuScopeWrapper) tuScopeWrapper.style.display = '';
        if (examinerWrapper) examinerWrapper.style.display = 'flex';
        if (scopeInput && scopeInput.value === 'dosen') {
            scopeInput.value = 'prodi';
        }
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

    if (cardTu && cardDosen && radioTu && radioDosen) {
        if (isDirectDosen) {
            cardTu.classList.remove('active');
            cardDosen.classList.add('active');
            radioDosen.checked = true;
            if (tuScopeWrapper) tuScopeWrapper.style.display = 'none';
        } else {
            cardDosen.classList.remove('active');
            cardTu.classList.add('active');
            radioTu.checked = true;
            if (tuScopeWrapper) tuScopeWrapper.style.display = '';
        }
    }
    const requiredUnitType = scope === 'jurusan' ? 'jurusan' : null;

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

    if (examinerWrapper) {
        examinerWrapper.style.display = isDirectDosen ? 'none' : 'flex';
    }
    if (examinerDisplay) {
        examinerDisplay.value = scope === 'none'
            ? '-'
            : (scope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi sesuai Prodi mahasiswa');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    syncReviewScope();
    validateWorkflow();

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
                    const markersLabel = (window.__mismatchedTtdMarkers && window.__mismatchedTtdMarkers.length > 0) ? window.__mismatchedTtdMarkers.join(', ') : 'penanda tanda tangan';
                    alert('Tidak dapat menyimpan: Penanda template ' + markersLabel + ' tidak cocok dengan alur penandatangan.');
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
        if (typeof scanDocxTemplateMarkers === 'function') {
            scanDocxTemplateMarkers(input.files[0]);
        }
    }
}

function addNewStepInEdit() {
    const list = document.getElementById('route-steps-list');
    if (!list) return;

    const currentCount = list.querySelectorAll('.route-step-card').length;
    const nextNum = currentCount + 1;
    // Default next step role is Kaprodi or Kajur to allow simulating duplicates
    const role = nextNum === 4 ? 'Kajur' : 'Kaprodi';

    const connDiv = document.createElement('div');
    connDiv.className = 'route-step-connector';
    connDiv.id = 'edit-conn-step-' + nextNum;
    connDiv.innerHTML = '<div class="route-step-connector-line"></div>';
    list.appendChild(connDiv);

    const stepDiv = document.createElement('div');
    stepDiv.className = 'route-step-card';
    stepDiv.id = 'edit-step-card-' + nextNum;
    stepDiv.style.background = '#FFFFFF';
    stepDiv.style.border = '1px solid #DDE3EC';
    stepDiv.style.borderRadius = '12px';
    stepDiv.style.padding = '13px 17px';
    stepDiv.innerHTML = `
        <input type="hidden" name="workflow_steps[]" value="${role}" class="step-role-input">
        <div class="route-step-left">
            <span class="route-step-badge-num">${nextNum}</span>
            <span class="route-pill-item">${role}</span>
            <span class="route-pill-item" style="display: inline-flex; align-items: center; gap: 6px;">
                <span style="color: #1E293B; font-weight: 500;">Tanda Tangan</span>
            </span>
        </div>
        <div style="display: flex; align-items: center; gap: 6px; padding-left: 4px;">
            <button type="button" onclick="removeStepInEdit(${nextNum})" style="width: 28px; height: 28px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                <svg width="11" height="12" viewBox="0 0 11 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M1.5 3H9.5M3.8 3V2C3.8 1.45 4.25 1 4.8 1H6.2C6.75 1 7.2 1.45 7.2 2V3M2.6 3V9.5C2.6 10.05 3.05 10.5 3.6 10.5H7.4C7.95 10.5 8.4 10.05 8.4 9.5V3" stroke="#EF4444" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </div>
        <div class="route-step-error-msg" id="edit-step-${nextNum}-error" style="display: none;">Jabatan sudah ada di alur ini.</div>
    `;
    list.appendChild(stepDiv);

    validateWorkflow();
}

function removeStepInEdit(stepNum) {
    const card = document.getElementById('edit-step-card-' + stepNum);
    const conn = document.getElementById('edit-conn-step-' + stepNum);
    if (card) card.remove();
    if (conn) conn.remove();

    validateWorkflow();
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
    const stepInputs = document.querySelectorAll('#route-steps-list .step-role-input');
    const roles = Array.from(stepInputs).map(i => i.value.trim().toLowerCase());
    const hasKajur = roles.some(r => r.includes('kajur'));

    const mismatchBox = document.getElementById('route-mismatch-box');
    const hasMismatch = !hasKajur;

    if (mismatchBox) {
        mismatchBox.style.display = hasMismatch ? 'flex' : 'none';
    }

    return hasMismatch;
}

function validateWorkflow() {
    const hasDuplicate = checkDuplicateRoles();
    const hasMismatch = checkTemplateMismatch();
    const validBanner = document.getElementById('edit-route-valid-banner');

    if (validBanner) {
        validBanner.style.display = (!hasDuplicate && !hasMismatch) ? 'flex' : 'none';
    }

    return !hasDuplicate && !hasMismatch;
}
</script>
