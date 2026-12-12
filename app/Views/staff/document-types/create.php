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
                            <?php foreach (\App\Models\DocumentTemplate::getStaffCategoryOptions() as $catOption): ?>
                                <option value="<?= e($catOption) ?>"><?= e($catOption) ?></option>
                            <?php endforeach; ?>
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
                            <option value="none">Tanpa Pemeriksaan TU</option>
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
                            Format DOCX. Gunakan penanda sistem seperti {{nomor_surat}}, {{ttd_1}}, {{ttd_2}}<br>(atau {{ttd}} untuk alur langsung ke dosen).
                        </div>
                        <input type="file" id="input-doc-template" name="template_file" accept=".docx" style="display: none;" onchange="handleDocxDropzone(this)">
                    </div>
                </div>

                <?php
                $editableRulesText = '';
                $restrictedRulesText = '';
                $formatRulesText = '';
                $templateMarkersText = '';
                $markersSubtext = 'Pisahkan penanda dengan koma atau baris baru. Ditampilkan di halaman pengajuan mahasiswa.';
                require __DIR__ . '/_rules-card.php';
                ?>
            </div>

            <!-- RIGHT COLUMN -->
            <div>
                <?php
                $initialRouteSteps = [];
                $initialReviewScope = 'prodi';
                $formId = 'form-create-doctype';
                require __DIR__ . '/_route-builder.php';
                ?>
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
function handleDocxDropzone(input) {
    if (input.files && input.files[0]) {
        const display = document.getElementById('dropzone-filename-display');
        if (display) {
            const span = document.createElement('span');
            span.style.color = '#0C7D9E';
            span.textContent = input.files[0].name;
            display.replaceChildren(span);
        }
        if (typeof scanDocxTemplateMarkers === 'function') {
            scanDocxTemplateMarkers(input.files[0]);
        }
    }
}

function syncSubmitButtonState() {
    const nameInput = document.getElementById('input-doc-name');
    const btnTop = document.getElementById('btn-submit-top');
    const btnBottom = document.getElementById('btn-submit-bottom');

    const hasDuplicate = typeof checkDuplicateRoles === 'function' ? checkDuplicateRoles() : false;
    const hasMismatch = typeof checkTemplateMismatch === 'function' ? checkTemplateMismatch() : false;
    const scope = typeof getSelectedReviewScope === 'function' ? getSelectedReviewScope() : 'prodi';
    const signerCount = Array.from(document.querySelectorAll('#route-steps-list .step-action-input')).filter(a => a.value === 'sign').length;
    const hasRequiredSigner = scope === 'dosen' || signerCount > 0;
    const isNameFilled = nameInput && nameInput.value.trim().length > 0;
    const isReady = isNameFilled && !hasDuplicate && !hasMismatch && hasRequiredSigner;

    const activeColor = '#0C7D9E';
    const disabledColor = '#94A3B8';

    if (btnTop) {
        btnTop.style.background = isReady ? activeColor : disabledColor;
    }
    if (btnBottom) {
        btnBottom.style.background = isReady ? activeColor : disabledColor;
    }
}
</script>
