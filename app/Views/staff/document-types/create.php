<div class="staff-queue-container">
    <form method="POST" action="<?= base_url('/staff/document-types/store') ?>" enctype="multipart/form-data" id="form-create-doctype">
        <?= csrf_field() ?>

        <!-- Page Header (Figma #255:1427) -->
        <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 24px;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
                <div>
                    <h1 class="staff-page-title">Tambah Jenis Dokumen</h1>
                    <p class="staff-page-subtitle" style="margin-bottom: 0;">Atur informasi dasar, alur penandatanganan, dan template berkas.</p>
                </div>
                <div class="staff-header-actions" style="gap: 8px;">
                    <a href="<?= base_url('/staff/document-types') ?>" style="background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 8px; padding: 11px 21px; color: #334155; font-size: 16px; font-weight: 500; line-height: 20px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0px 1px 1px rgba(0,0,0,0.05);">
                        Batal
                    </a>
                    <button type="submit" id="btn-submit-top" style="background: #94A3B8; color: #FFFFFF; border: none; border-radius: 8px; padding: 10px 20px; font-size: 16px; font-weight: 600; line-height: 20px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0px 1px 1px rgba(0,0,0,0.05); transition: background 0.15s;">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M3.5 8L6.5 11L12.5 5" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </div>
            <div class="staff-accent-line"></div>
        </div>

        <!-- 2-Column Layout (Figma #255:1344) -->
        <div class="doc-type-grid">
            <!-- LEFT COLUMN -->
            <div>
                <!-- Card 1: Informasi dasar -->
                <div class="form-section-card">
                    <h2 class="form-section-title">Informasi dasar</h2>

                    <div class="form-field-group">
                        <label class="form-field-label">NAMA JENIS DOKUMEN</label>
                        <input type="text" name="name" id="input-doc-name" required placeholder="Contoh: Surat Izin Penelitian, Surat Keterangan..." class="form-control-signet" oninput="syncSubmitButtonState()">
                    </div>

                    <div class="form-field-group">
                        <label class="form-field-label">KATEGORI</label>
                        <select name="category" class="form-control-signet">
                            <option value="" disabled selected>Pilih kategori dokumen</option>
                            <option value="Magang">Magang</option>
                            <option value="Keterangan">Keterangan</option>
                            <option value="Kegiatan">Kegiatan</option>
                            <option value="Akademik">Akademik</option>
                            <option value="Undangan">Undangan</option>
                        </select>
                    </div>

                    <div class="form-field-group" style="margin-bottom: 0;">
                        <label class="form-field-label">DESKRIPSI DOKUMEN</label>
                        <textarea name="description" rows="3" placeholder="Jelaskan kegunaan dokumen ini untuk siapa dan tujuan penggunaannya..." class="form-control-signet" style="resize: vertical;"></textarea>
                        <div class="form-field-subtext">Ditampilkan kepada mahasiswa di halaman detail template.</div>
                    </div>
                </div>

                <!-- Card 2: Tujuan dan Pemeriksa (Figma #255:1050) -->
                <div class="form-section-card">
                    <h2 class="form-section-title">Tujuan dan Pemeriksa</h2>

                    <div class="form-field-group">
                        <label class="form-field-label">PILIHAN ALUR PENUGASAN</label>
                        <div class="radio-cards-row">
                            <label class="radio-card-option active" id="card-option-tu">
                                <input type="radio" name="flow_choice" id="flow-choice-tu" value="tu" checked onchange="handleFlowChoiceChange('tu')">
                                <div class="radio-card-dot">
                                    <div class="radio-card-dot-inner"></div>
                                </div>
                                <div class="radio-card-content">
                                    <div class="radio-card-title">Antrean TU</div>
                                    <div class="radio-card-desc">Melewati pemeriksaan awal oleh Staff Tata Usaha.</div>
                                </div>
                            </label>

                            <label class="radio-card-option" id="card-option-dosen">
                                <input type="radio" name="flow_choice" id="flow-choice-dosen" value="dosen" onchange="handleFlowChoiceChange('dosen')">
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

                    <div class="form-field-group" id="tu-scope-wrapper">
                        <label class="form-field-label">TINGKAT PEMERIKSAAN TU</label>
                        <select name="review_scope" id="input-review-scope" class="form-control-signet" onchange="syncReviewScope()">
                            <option value="prodi" selected>Diperiksa Staff TU Program Studi</option>
                            <option value="jurusan">Diperiksa Staff TU Jurusan</option>
                            <option value="dosen" style="display: none;">Langsung ke Dosen (tanpa Staff TU)</option>
                        </select>
                        <div class="form-field-subtext">Pemeriksaan Prodi otomatis diarahkan ke Admin Prodi mahasiswa. Pemeriksaan Jurusan diarahkan ke Admin Jurusan pemilik.</div>
                    </div>

                    <div class="form-field-group">
                        <label class="form-field-label">UNIT PEMILIK JENIS DOKUMEN</label>
                        <select name="academic_unit_id" id="input-academic-unit" class="form-control-signet">
                            <?php foreach (($units ?? []) as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>" data-type="<?= e($unit['type']) ?>" <?= (int) $unit['id'] === (int) ($defaultUnitId ?? 0) ? 'selected' : '' ?>>
                                    <?= e($unit['name']) ?> (<?= e($unit['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-field-subtext">Pemilik Jurusan membuat jenis dokumen yang terlihat oleh mahasiswa di seluruh Prodi Jurusan itu. Pemilik Prodi membatasi jenis dokumen hanya untuk mahasiswa Prodi tersebut.</div>
                    </div>

                    <div class="form-field-group" id="examiner-field-wrapper" style="margin-bottom: 0;">
                        <label class="form-field-label">PEMERIKSA</label>
                        <input type="text" id="examiner-display" class="form-control-signet" value="Admin Prodi" readonly>
                        <div class="form-field-subtext">Ditentukan otomatis dari tujuan pemeriksaan dan unit pemilik.</div>
                    </div>
                </div>

                <!-- Card 3: Template Dropzone -->
                <div class="form-section-card">
                    <h2 class="form-section-title">Template</h2>

                    <div class="template-upload-dropzone" onclick="document.getElementById('input-doc-template').click()">
                        <div class="dropzone-icon-circle">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M14 2H6C4.89543 2 4 2.89543 4 4V20C4 21.1046 4.89543 22 6 22H18C19.1046 22 20 21.1046 20 20V8L14 2Z" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M14 2V8H20" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M12 17V11M12 11L9.5 13.5M12 11L14.5 13.5" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div class="dropzone-main-text" id="dropzone-filename-display">
                            Tarik berkas Word ke sini atau <span style="color: #0C7D9E; text-decoration: underline; font-weight: 400;">pilih dari komputer</span>
                        </div>
                        <div class="dropzone-sub-text">
                            Format DOCX. Gunakan penanda sistem seperti {{nomor_surat}}<br>dan {{ttd_kajur}}.
                        </div>
                        <input type="file" id="input-doc-template" name="template_file" accept=".docx" style="display: none;" onchange="handleDocxDropzone(this)">
                    </div>
                </div>

                <!-- Card 4: Aturan Template Tags -->
                <div class="form-section-card" style="margin-bottom: 0;">
                    <h2 class="form-section-title">Template</h2>

                    <!-- BOLEH DIUBAH -->
                    <div class="rules-row">
                        <div class="rules-label-col">BOLEH DIUBAH</div>
                        <div class="rules-chips-col">
                            <span class="rule-chip">Nama, NIM, dan program studi</span>
                            <span class="rule-chip">Nama perusahaan dan kota tujuan</span>
                            <span class="rule-chip">Periode magang</span>
                            <span class="rule-chip">Tanggal surat</span>
                            <button type="button" class="btn-rule-add">
                                <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M6 2V10M2 6H10" stroke="#0C7D9E" stroke-width="1.5" stroke-linecap="round"/>
                                </svg>
                                <span>Tambah</span>
                            </button>
                        </div>
                    </div>

                    <!-- JANGAN DIUBAH -->
                    <div class="rules-row">
                        <div class="rules-label-col">JANGAN DIUBAH</div>
                        <div class="rules-chips-col" style="flex-direction: column; align-items: flex-start;">
                            <span class="rule-chip">Kop Surat dan logo</span>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <span class="rule-chip">Susunan parafraf dan kalimat penutup</span>
                                <button type="button" class="btn-rule-add">
                                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M6 2V10M2 6H10" stroke="#0C7D9E" stroke-width="1.5" stroke-linecap="round"/>
                                    </svg>
                                    <span>Tambah</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- FORMAT -->
                    <div class="rules-row" style="margin-bottom: 16px;">
                        <div class="rules-label-col">FORMAT</div>
                        <div class="rules-chips-col">
                            <span class="rule-chip" style="line-height: 1.45; padding: 6px 12px;">
                                Times New Roman 12 • Kertas A4 • Simpan sebagai PDF<br>sebelum diunggah
                            </span>
                        </div>
                    </div>

                    <div style="border-top: 1px solid #DDE3EC; padding-top: 12px;">
                        <div class="form-field-subtext" style="margin-top: 0;">Ditampilkan di halaman detail template mahasiswa.</div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN -->
            <div>
                <!-- Card 1: Alur default -->
                <div class="form-section-card">
                    <h2 class="form-section-title" style="font-size: 22px; color: #1E293B;">Alur default</h2>

                    <div id="route-steps-list" style="margin-bottom: 16px;">
                        <!-- Step 1: Periksa Admin Prodi -->
                        <div class="route-step-card" style="padding: 13px 25px;">
                            <div class="route-step-left">
                                <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="2" cy="2.5" r="1.2" fill="#64748B"/>
                                    <circle cx="6" cy="2.5" r="1.2" fill="#64748B"/>
                                    <circle cx="2" cy="7" r="1.2" fill="#64748B"/>
                                    <circle cx="6" cy="7" r="1.2" fill="#64748B"/>
                                    <circle cx="2" cy="11.5" r="1.2" fill="#64748B"/>
                                    <circle cx="6" cy="11.5" r="1.2" fill="#64748B"/>
                                </svg>
                                <span class="route-step-badge-num">1</span>
                                <span class="route-pill-item">Periksa</span>
                                <span class="route-pill-item">Admin Prodi</span>
                                <svg width="12" height="16" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="1.5" y="6.5" width="9" height="7.5" rx="1.2" stroke="#64748B" stroke-width="1.3"/>
                                    <path d="M3.5 6.5V4.5C3.5 3.12 4.62 2 6 2C7.38 2 8.5 3.12 8.5 4.5V6.5" stroke="#64748B" stroke-width="1.3"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn-route-add-signer" onclick="addDefaultSignerStep()">
                        <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5.5 1V10M1 5.5H10" stroke="#475569" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                        <span>Tambah Penandatangan</span>
                    </button>

                    <button type="button" class="btn-route-add-step" onclick="addDefaultSignerStep()">
                        <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5.5 1V10M1 5.5H10" stroke="#0C7D9E" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                        <span>Tambah Langkah</span>
                    </button>

                    <div class="route-warning-banner" id="route-warning-box">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M8 2L14.5 13.5H1.5L8 2Z" fill="#D97706"/>
                            <path d="M8 6.5V9.2M8 11.2H8.007" stroke="white" stroke-width="1.4" stroke-linecap="round"/>
                        </svg>
                        <span id="route-warning-text">Alur belum memiliki penandatangan.</span>
                    </div>
                </div>

                <!-- Card 2: Pratinjau untuk mahasiswa -->
                <div class="form-section-card" style="margin-bottom: 0;">
                    <h2 class="form-section-title" style="color: #064559; padding-bottom: 8px; border-bottom: 1px solid #DDE3EC;">Pratinjau untuk mahasiswa</h2>

                    <div class="preview-timeline-container">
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
                            <div class="preview-timeline-indicator dashed"></div>
                            <div class="preview-timeline-content">
                                <div class="preview-timeline-title" style="color: #5B6B82;">Kaprodi</div>
                                <span class="badge-timeline-acc">ACC</span>
                            </div>
                        </div>

                        <!-- Node 4: Penandatangan (Belum diatur) -->
                        <div class="preview-timeline-node">
                            <div class="preview-timeline-indicator"></div>
                            <div class="preview-timeline-content">
                                <div class="preview-timeline-title" id="preview-signer-label" style="font-style: italic; font-weight: 500; color: #5B6B82;">Penandatangan (Belum diatur)</div>
                                <span class="badge-timeline-wait" id="preview-signer-badge">Menunggu</span>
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
                                <div class="preview-timeline-title" style="color: #94A3B8;">Selesai</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Bottom Bar (Figma #255:1626) -->
        <div class="sticky-bottom-bar">
            <div class="sticky-bar-text" id="sticky-bar-helper">
                Lengkapi nama dokumen dan tambahkan minimal satu penandatangan.
            </div>
            <div class="sticky-bar-actions">
                <a href="<?= base_url('/staff/document-types') ?>" style="background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 8px; padding: 13px 21px; color: #334155; font-size: 16px; font-weight: 500; line-height: 20px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0px 1px 1px rgba(0,0,0,0.05);">
                    Batal
                </a>
                <button type="submit" id="btn-submit-bottom" style="background: #94A3B8; color: #FFFFFF; border: none; border-radius: 8px; padding: 12px 20px; font-size: 16px; font-weight: 600; line-height: 20px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0px 1px 1px rgba(0,0,0,0.05); transition: background 0.15s;">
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
let hasSignerAdded = false;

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
        examinerDisplay.value = scope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi sesuai Prodi mahasiswa';
    }
}

document.addEventListener('DOMContentLoaded', syncReviewScope);

function handleDocxDropzone(input) {
    if (input.files && input.files[0]) {
        const display = document.getElementById('dropzone-filename-display');
        if (display) {
            display.innerHTML = '<span style="color: #0C7D9E;">' + input.files[0].name + '</span>';
        }
    }
}

function addDefaultSignerStep() {
    if (hasSignerAdded) return;
    hasSignerAdded = true;

    const list = document.getElementById('route-steps-list');
    if (list) {
        const connDiv = document.createElement('div');
        connDiv.className = 'route-step-connector';
        connDiv.innerHTML = '<div class="route-step-connector-line"></div>';
        list.appendChild(connDiv);

        const stepDiv = document.createElement('div');
        stepDiv.className = 'route-step-card';
        stepDiv.style.background = '#FFFFFF';
        stepDiv.style.border = '1px solid #FFCC00';
        stepDiv.style.borderLeft = '4px solid #FFCC00';
        stepDiv.style.borderRadius = '12px';
        stepDiv.innerHTML = `
            <div class="route-step-left">
                <span class="route-step-badge-num">2</span>
                <span class="route-pill-item">Kajur</span>
                <span class="route-pill-item" style="display: inline-flex; align-items: center; gap: 6px;">
                    <span style="color: #1E293B; font-weight: 500;">Tanda Tangan</span>
                </span>
            </div>
        `;
        list.appendChild(stepDiv);
    }

    const warnBox = document.getElementById('route-warning-box');
    if (warnBox) {
        warnBox.style.background = '#DCFCE7';
        warnBox.style.borderColor = '#86EFAC';
        warnBox.style.color = '#1E293B';
        warnBox.innerHTML = '<span>✓ Alur valid: ada 1 penandatangan.</span>';
    }

    const previewLabel = document.getElementById('preview-signer-label');
    if (previewLabel) {
        previewLabel.textContent = 'Kajur';
        previewLabel.style.fontStyle = 'normal';
        previewLabel.style.fontWeight = '700';
        previewLabel.style.color = '#5B6B82';
    }

    syncSubmitButtonState();
}

function syncSubmitButtonState() {
    const nameInput = document.getElementById('input-doc-name');
    const btnTop = document.getElementById('btn-submit-top');
    const btnBottom = document.getElementById('btn-submit-bottom');
    const isReady = nameInput && nameInput.value.trim().length > 0;

    if (btnTop) btnTop.style.background = isReady ? '#0C7D9E' : '#94A3B8';
    if (btnBottom) btnBottom.style.background = isReady ? '#0C7D9E' : '#94A3B8';
}
</script>
