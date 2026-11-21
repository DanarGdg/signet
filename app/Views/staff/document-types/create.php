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
                                    <div class="radio-card-desc">Melalui pemeriksaan awal Staff Tata Usaha.</div>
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
                            <option value="keuangan">Diperiksa Admin Keuangan Jurusan</option>
                            <option value="none">Tidak memerlukan pemeriksaan TU</option>
                            <option value="dosen" style="display: none;">Langsung ke Dosen (tanpa Staff TU)</option>
                        </select>
                        <div class="form-field-subtext">Pilih pemeriksa TU atau lewati pemeriksaan TU. Tanpa pemeriksaan TU, alur dimulai dari pejabat pertama di sebelah kanan.</div>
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
                        <div class="form-field-subtext">Ditentukan otomatis dari tingkat pemeriksaan TU.</div>
                    </div>
                </div>

                <!-- Card 3: Template Dropzone -->
                <div class="form-section-card">
                    <h2 class="form-section-title">Template</h2>

                    <div class="template-upload-dropzone"
                         data-docx-dropzone
                         data-input-id="input-doc-template"
                         data-filename-target="dropzone-filename-display"
                         data-status-target="template-upload-status"
                         data-markers-target="template-upload-markers"
                         data-validation-url="<?= e(base_url('/staff/document-types/validate-template')) ?>"
                         role="button"
                         tabindex="0"
                         aria-controls="input-doc-template"
                         aria-label="Pilih atau jatuhkan template DOCX">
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
                            Format DOCX. Template wajib memuat {{nomor_surat}} dan {{qr_verifikasi}}, serta penanda TTD untuk setiap penandatangan.
                        </div>
                        <input type="file" id="input-doc-template" name="template_file" accept=".docx" style="display: none;" onchange="handleDocxDropzone(this)">
                    </div>
                    <p id="template-upload-status" class="form-field-subtext template-upload-status" role="status" aria-live="polite">
                        Template DOCX wajib diunggah. Penanda di dalamnya akan diperiksa saat disimpan.
                    </p>
                    <div id="template-upload-markers" style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px;" aria-live="polite"></div>
                </div>

                <!-- Card 4: Aturan Template Tags -->
                <div class="form-section-card" style="margin-bottom: 0;">
                    <h2 class="form-section-title">Template</h2>

                    <div class="form-field-group">
                        <label class="form-field-label">BOLEH DIUBAH</label>
                        <textarea name="editable_rules" rows="4" class="form-control-signet" placeholder="Satu aturan per baris">Nama, NIM, dan program studi
Nama perusahaan dan kota tujuan
Periode magang
Tanggal surat</textarea>
                    </div>
                    <div class="form-field-group">
                        <label class="form-field-label">JANGAN DIUBAH</label>
                        <textarea name="restricted_rules" rows="3" class="form-control-signet" placeholder="Satu aturan per baris">Kop Surat dan logo
Susunan paragraf dan kalimat penutup</textarea>
                    </div>
                    <div class="form-field-group" style="margin-bottom: 16px;">
                        <label class="form-field-label">FORMAT</label>
                        <textarea name="format_rules" rows="2" class="form-control-signet" placeholder="Satu aturan per baris">Times New Roman 12
Kertas A4
Simpan sebagai PDF sebelum diunggah</textarea>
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
                        <div class="route-step-card route-auto-review-step" id="default-review-step" style="padding: 13px 25px;">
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
                                <span class="route-pill-item" id="step-1-examiner-label">Admin Prodi</span>
                                <span class="route-pill-item">Wajib</span>
                                <svg width="12" height="16" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="1.5" y="6.5" width="9" height="7.5" rx="1.2" stroke="#64748B" stroke-width="1.3"/>
                                    <path d="M3.5 6.5V4.5C3.5 3.12 4.62 2 6 2C7.38 2 8.5 3.12 8.5 4.5V6.5" stroke="#64748B" stroke-width="1.3"/>
                                </svg>
                            </div>
                        </div>
                        <div class="route-step-connector" id="conn-step-2"><div class="route-step-connector-line"></div></div>
                        <?php foreach ([
                            ['role' => 'Kajur', 'action' => 'sign'],
                            ['role' => 'Kaprodi', 'action' => 'verify'],
                        ] as $index => $step): $stepNumber = $index + 2; ?>
                            <?php if ($index > 0): ?>
                                <div class="route-step-connector"><div class="route-step-connector-line"></div></div>
                            <?php endif; ?>
                            <div class="route-step-card approval-step-card" id="step-card-<?= $stepNumber ?>">
                                <div class="route-step-left">
                                    <span class="route-step-badge-num"><?= $stepNumber ?></span>
                                    <select name="workflow_steps[]" class="form-control-signet step-role-input step-role-select" style="width: auto;" aria-label="Jabatan langkah <?= $stepNumber ?>" onchange="syncWorkflowConfiguration()">
                                        <option value="Kajur" <?= $step['role'] === 'Kajur' ? 'selected' : '' ?>>Kajur</option>
                                        <option value="Kaprodi" <?= $step['role'] === 'Kaprodi' ? 'selected' : '' ?>>Kaprodi</option>
                                    </select>
                                    <select name="workflow_actions[]" class="form-control-signet step-action-input step-action-select" style="width: auto;" aria-label="Tindakan langkah <?= $stepNumber ?>" onchange="syncWorkflowConfiguration()">
                                        <option value="verify" <?= $step['action'] === 'verify' ? 'selected' : '' ?>>ACC</option>
                                        <option value="sign" <?= $step['action'] === 'sign' ? 'selected' : '' ?>>Tanda Tangan</option>
                                    </select>
                                </div>
                                <button type="button" class="step-remove-button" onclick="removeStep(<?= $stepNumber ?>)" aria-label="Hapus langkah <?= $stepNumber ?>">&times;</button>
                                <div class="route-step-error-msg" style="display: none;">Jabatan sudah ada di alur ini.</div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="btn-route-add-signer" onclick="addNewStepPrompt()">
                        <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5.5 1V10M1 5.5H10" stroke="#475569" stroke-width="1.5" stroke-linecap="round"/>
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

                    <!-- Figma Frame #257:1820 — Banner Peringatan Penanda Tidak Cocok -->
                    <div class="route-mismatch-banner" id="route-mismatch-box">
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
                    <textarea name="template_markers" id="input-template-markers" rows="2" class="form-control-signet" placeholder="{{nomor_surat}}, {{qr_verifikasi}}, {{ttd_kajur}}">{{nomor_surat}}, {{qr_verifikasi}}, {{ttd_kajur}}</textarea>
                    <div class="form-field-subtext">Wajib: {{nomor_surat}} dan {{qr_verifikasi}}. Penanda TTD wajib sesuai dengan langkah yang memilih Tanda Tangan.</div>
                </div>

                <!-- Card 2: Pratinjau untuk mahasiswa -->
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
    const firstConnector = document.getElementById('conn-step-2');
    if (firstConnector) firstConnector.style.display = hasTuReview ? '' : 'none';
    document.querySelectorAll('#route-steps-list .approval-step-card').forEach((card, index) => {
        const number = card.querySelector('.route-step-badge-num');
        if (number) number.textContent = String(index + (hasTuReview ? 2 : 1));
    });
    syncRequiredMarkers();
    renderWorkflowPreview();
    validateWorkflow();
}

document.addEventListener('DOMContentLoaded', syncReviewScope);

function handleDocxDropzone(input) {
    if (input.files && input.files[0]) {
        const display = document.getElementById('dropzone-filename-display');
        if (display) {
            display.textContent = input.files[0].name;
        }
    }
}

function addNewStepPrompt() {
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
    stepDiv.id = 'step-card-' + stepId;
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
        <button type="button" class="step-remove-button" onclick="removeStep(${stepId})" aria-label="Hapus langkah">&times;</button>
        <div class="route-step-error-msg" style="display: none;">Jabatan sudah ada di alur ini.</div>
    `;
    list.appendChild(stepDiv);

    syncWorkflowConfiguration();
}

function removeStep(stepNum) {
    const card = document.getElementById('step-card-' + stepNum);
    if (card) card.remove();
    syncWorkflowConfiguration();
}

/**
 * Validasi Alur: Deteksi duplikasi jabatan dan konflik penanda template (Figma #257:1637)
 */
function checkDuplicateRoles() {
    const stepInputs = document.querySelectorAll('#route-steps-list .step-role-input');
    const roleCounts = {};
    const rolesList = [];

    stepInputs.forEach(input => {
        const role = input.value.trim();
        rolesList.push(role);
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
    const hasSteps = document.querySelectorAll('#route-steps-list .approval-step-card').length > 0;
    const directFlow = document.getElementById('input-review-scope')?.value === 'dosen';

    const warnBox = document.getElementById('route-warning-box');
    const warnText = document.getElementById('route-warning-text');

    if (hasDuplicate || hasMismatch) {
        if (warnBox) warnBox.style.display = 'none';
    } else if (!hasSteps && !directFlow) {
        if (warnBox) {
            warnBox.style.display = 'flex';
            warnBox.style.background = '#FEF3C7';
            warnBox.style.borderColor = '#FCD34D';
            warnBox.style.color = '#92400E';
        }
        if (warnText) warnText.textContent = 'Alur harus memiliki setidaknya satu langkah persetujuan.';
    } else {
        if (warnBox) {
            warnBox.style.display = 'flex';
            warnBox.style.background = '#DCFCE7';
            warnBox.style.borderColor = '#86EFAC';
            warnBox.style.color = '#1E293B';
        }
        if (warnText) warnText.innerHTML = '<span>✓ Alur valid.</span>';
    }

    syncSubmitButtonState();
    return !hasDuplicate && !hasMismatch && (hasSteps || directFlow);
}

function syncSubmitButtonState() {
    const nameInput = document.getElementById('input-doc-name');
    const btnTop = document.getElementById('btn-submit-top');
    const btnBottom = document.getElementById('btn-submit-bottom');

    const hasDuplicate = checkDuplicateRoles();
    const hasMismatch = checkTemplateMismatch();
    const isNameFilled = nameInput && nameInput.value.trim().length > 0;
    const hasSteps = document.querySelectorAll('#route-steps-list .approval-step-card').length > 0;
    const isReady = isNameFilled && !hasDuplicate && !hasMismatch && hasSteps;

    const activeColor = '#0C7D9E';
    const disabledColor = '#94A3B8';

    if (btnTop) {
        btnTop.style.background = isReady ? activeColor : disabledColor;
    }
    if (btnBottom) {
        btnBottom.style.background = isReady ? activeColor : disabledColor;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    syncReviewScope();
    syncWorkflowConfiguration();
    const form = document.getElementById('form-create-doctype');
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
</script>
<script src="<?= asset('js/template-upload.js') ?>"></script>
