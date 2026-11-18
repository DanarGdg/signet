<?php
$id = (int) ($type['id'] ?? 0);
$name = $type['name'] ?? 'Surat Pengantar Magang';
$category = $type['category'] ?? ($type['category_badge'] ?? 'Magang');
$description = $type['description'] ?? 'Dipakai untuk mengajukan permohonan magang ke perusahaan atau instansi tujuan. Ajukan setelah Anda memperoleh calon tempat magang dan sebelum kegiatan dimulai.';
$reviewScope = (string) ($type['review_scope'] ?? 'prodi');
$ownershipUnitId = (int) ($type['academic_unit_id'] ?? 0);
$ownershipUnitName = (string) ($type['academic_unit_name'] ?? 'unit akademik Anda');
$examinerDisplay = $reviewScope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi sesuai Prodi mahasiswa';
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
                            <?php foreach (['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}', '{{qr_verifikasi}}'] as $tag): ?>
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
                <!-- Card 1: Alur default (Figma #253:859) -->
                <div class="form-section-card">
                    <h2 class="form-section-title" style="font-size: 22px; color: #1E293B;">Alur default</h2>

                    <div id="route-steps-list" style="margin-bottom: 16px;">
                        <!-- Step 1: Periksa Admin Prodi (Locked) -->
                        <div class="route-step-card" id="edit-step-card-1" style="background: #F1F5F9; border: 1px solid #CBD5E1; padding: 13px 25px;">
                            <input type="hidden" name="workflow_steps[]" value="Admin Prodi" class="step-role-input">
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
                            <div class="route-step-error-msg" id="edit-step-1-error" style="display: none;">Jabatan sudah ada di alur ini.</div>
                        </div>

                        <!-- Vertical Connector Line 1 -> 2 (Figma #253:882) -->
                        <div class="route-step-connector" id="edit-conn-step-2">
                            <div class="route-step-connector-line"></div>
                        </div>

                        <!-- Step 2: Kaprodi ACC (Figma #253:884) -->
                        <div class="route-step-card" id="edit-step-card-2" style="background: #FFFFFF; border: 1px solid #DDE3EC; padding: 13px 17px;">
                            <input type="hidden" name="workflow_steps[]" value="Kaprodi" class="step-role-input">
                            <div class="route-step-left">
                                <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="2" cy="2.5" r="1.2" fill="#64748B"/>
                                    <circle cx="6" cy="2.5" r="1.2" fill="#64748B"/>
                                    <circle cx="2" cy="7" r="1.2" fill="#64748B"/>
                                    <circle cx="6" cy="7" r="1.2" fill="#64748B"/>
                                    <circle cx="2" cy="11.5" r="1.2" fill="#64748B"/>
                                    <circle cx="6" cy="11.5" r="1.2" fill="#64748B"/>
                                </svg>
                                <span class="route-step-badge-num">2</span>
                                <span class="route-pill-item">Kaprodi</span>
                                <span class="route-pill-item" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 500;">
                                    <svg width="15" height="14" viewBox="0 0 15 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M7.5 1L9.2 2.4L11.4 2.1L12.1 4.2L14 5.4L13.3 7.5L14 9.6L12.1 10.8L11.4 12.9L9.2 12.6L7.5 14L5.8 12.6L3.6 12.9L2.9 10.8L1 9.6L1.7 7.5L1 5.4L2.9 4.2L3.6 2.1L5.8 2.4L7.5 1Z" stroke="#0C7D9E" stroke-width="1.2"/>
                                        <path d="M5.2 7.5L6.8 9.1L10 5.9" stroke="#0C7D9E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span>ACC</span>
                                </span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 6px; padding-left: 4px;">
                                <button type="button" onclick="removeStepInEdit(2)" style="width: 28px; height: 28px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                                    <svg width="11" height="12" viewBox="0 0 11 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M1.5 3H9.5M3.8 3V2C3.8 1.45 4.25 1 4.8 1H6.2C6.75 1 7.2 1.45 7.2 2V3M2.6 3V9.5C2.6 10.05 3.05 10.5 3.6 10.5H7.4C7.95 10.5 8.4 10.05 8.4 9.5V3" stroke="#EF4444" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </div>
                            <div class="route-step-error-msg" id="edit-step-2-error" style="display: none;">Jabatan sudah ada di alur ini.</div>
                        </div>

                        <!-- Vertical Connector Line 2 -> 3 (Figma #253:911) -->
                        <div class="route-step-connector" id="edit-conn-step-3">
                            <div class="route-step-connector-line"></div>
                        </div>

                        <!-- Step 3: Kajur Tanda Tangan (Figma #253:913 — Gold Border + 4px Left Accent + 12px Radius) -->
                        <div class="route-step-card" id="edit-step-card-3" style="background: #FFFFFF; border: 1px solid #FFCC00; border-left: 4px solid #FFCC00; border-radius: 12px; padding: 13px 17px 13px 20px;">
                            <input type="hidden" name="workflow_steps[]" value="Kajur" class="step-role-input">
                            <div class="route-step-left">
                                <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="2" cy="2.5" r="1.2" fill="#64748B"/>
                                    <circle cx="6" cy="2.5" r="1.2" fill="#64748B"/>
                                    <circle cx="2" cy="7" r="1.2" fill="#64748B"/>
                                    <circle cx="6" cy="7" r="1.2" fill="#64748B"/>
                                    <circle cx="2" cy="11.5" r="1.2" fill="#64748B"/>
                                    <circle cx="6" cy="11.5" r="1.2" fill="#64748B"/>
                                </svg>
                                <span class="route-step-badge-num">3</span>
                                <span class="route-pill-item">Kajur</span>
                                <span class="route-pill-item" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 500;">
                                    <svg width="13" height="12" viewBox="0 0 13 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M8.8 1.2L11.2 3.6L4.2 10.6H1.8V8.2L8.8 1.2Z" stroke="#0C7D9E" stroke-width="1.2" stroke-linejoin="round"/>
                                    </svg>
                                    <span>Tanda Tangan</span>
                                </span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 6px; padding-left: 4px;">
                                <button type="button" onclick="removeStepInEdit(3)" style="width: 28px; height: 28px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                                    <svg width="11" height="12" viewBox="0 0 11 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M1.5 3H9.5M3.8 3V2C3.8 1.45 4.25 1 4.8 1H6.2C6.75 1 7.2 1.45 7.2 2V3M2.6 3V9.5C2.6 10.05 3.05 10.5 3.6 10.5H7.4C7.95 10.5 8.4 10.05 8.4 9.5V3" stroke="#EF4444" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </div>
                            <div class="route-step-error-msg" id="edit-step-3-error" style="display: none;">Jabatan sudah ada di alur ini.</div>
                        </div>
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
                        <span>Alur valid: ada 1 penandatangan.</span>
                    </div>

                    <!-- Figma Frame #257:1820 — Banner Peringatan Penanda Tidak Cocok -->
                    <div class="route-mismatch-banner" id="route-mismatch-box" style="display: none;">
                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                            <path d="M9 2L16.5 15H1.5L9 2Z" fill="#F59E0B"/>
                            <path d="M9 7V10M9 12.5H9.008" stroke="white" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                        <div>
                            <strong>Penanda tidak cocok:</strong> <code>{{ttd_kajur}}</code> ada di template tetapi tidak ada langkah Tanda Tangan untuk Kajur.
                        </div>
                    </div>

                    <!-- Figma Frame #257:1924 — Banner Status Alur Tidak Valid -->
                    <div class="route-invalid-banner" id="route-invalid-banner" style="display: none;">
                        <span class="badge-route-error">Error</span>
                        <span>Alur tidak valid: jabatan ganda.</span>
                    </div>
                    <input type="hidden" name="template_markers" id="input-template-markers" value="{{nomor_surat}},{{ttd_kajur}}">
                </div>

                <!-- Card 2: Pratinjau untuk mahasiswa (Figma #253:952) -->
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
