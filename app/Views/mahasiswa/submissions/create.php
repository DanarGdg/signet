<?php
/**
 * VIEW: Ajukan Dokumen — Formulir pengajuan dokumen mahasiswa
 * Figma: "AJUKAN DOKUMEN [STATE KOSONG]", "[ROUTING]", "[DOKUMEN LOMBA]", "[LANGSUNG KE DOSEN]", "[PENANDA TIDAK LENGKAP]"
 *
 * Variables:
 *   $documentTypes  array   — Daftar jenis dokumen aktif
 *   $selectedTypeId int|null — ID jenis dokumen yang dipilih
 *   $selectedType   array|null — Detail jenis dokumen terpilih
 *   $routeSteps     array   — Langkah-langkah alur dokumen
 *   $allSigners     array   — Semua dosen/penandatangan
 *   $assignedStaff  array|null — Staff TU yang bertugas
 *   $user           array   — Data user yang login
 *   $errors         array   — Error validasi dari session
 *   $oldInput       array   — Input lama dari session
 */

$isDocTypeSelected = !empty($selectedType);
$isDirectDosen     = $isDocTypeSelected && ($selectedType['category'] ?? '') === 'langsung_dosen';
$isPejabat         = $isDocTypeSelected && ($selectedType['category'] ?? '') === 'pejabat';
$oldTypeId         = $oldInput['document_type_id'] ?? $selectedTypeId;

// State kosong vs state berisi
$formState = $isDocTypeSelected ? 'with-type' : 'empty';
?>
<div class="submission-page" style="padding: 32px; display: flex; flex-direction: column; gap: 24px;">

    <!-- Page Header -->
    <div style="display: flex; flex-direction: column; gap: 8px;">
        <h1 style="font-size: 28px; font-weight: 600; color: var(--text-primary); margin: 0;">Ajukan Dokumen</h1>
        <p style="font-size: 14px; color: var(--text-secondary); margin: 0;">Pilih jenis dokumen, unggah berkas, lalu pantau alurnya setelah diajukan.</p>
        <div style="width: 60px; height: 2px; background: var(--warning);"></div>
    </div>

    <!-- Flash Error Global -->
    <?php if (!empty($errors['general'] ?? '')): ?>
        <div style="padding: 14px 16px; background: #FEE2E2; border: 1px solid #FECACA; border-radius: 4px; color: #991B1B; font-size: 14px;">
            <?= e($errors['general']) ?>
        </div>
    <?php endif; ?>

    <!-- Main Content: 2 Column (Form + Sidebar) -->
    <div style="display: flex; gap: 24px; align-items: flex-start;">

        <!-- ================================================================
             KOLOM KIRI: Formulir Pengajuan
             ================================================================ -->
        <form id="submissionForm"
              method="POST"
              action="<?= base_url('/submissions/store') ?>"
              enctype="multipart/form-data"
              style="flex: 1; min-width: 0; background: var(--white); border: 1px solid var(--stroke);
                     border-radius: 4px; box-shadow: var(--shadow-card); padding: 32px;
                     display: flex; flex-direction: column; gap: 28px;">
            <?= csrf_field() ?>

            <!-- ---- BAGIAN 1: Jenis Dokumen ---- -->
            <section>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                    <div style="width: 24px; height: 24px; background: var(--primary); border-radius: 4px;
                                display: flex; align-items: center; justify-content: center;
                                font-size: 14px; font-weight: 700; color: #fff; flex-shrink: 0;">1</div>
                    <span style="font-size: 18px; font-weight: 600; color: var(--primary-dark);">Jenis dokumen</span>
                </div>

                <!-- Dropdown Jenis Dokumen -->
                <div class="form-field <?= !empty($errors['document_type_id']) ? 'has-error' : '' ?>">
                    <div style="position: relative; border: 1px solid <?= !empty($errors['document_type_id']) ? '#EF4444' : 'var(--stroke)' ?>;
                                border-radius: 4px; background: var(--white);">
                        <select id="documentTypeSelect"
                                name="document_type_id"
                                onchange="handleDocTypeChange(this)"
                                style="width: 100%; padding: 12px 40px 12px 16px; border: none; outline: none; background: transparent;
                                       font-size: 14px; font-weight: <?= $isDocTypeSelected ? '500' : '400' ?>;
                                       color: <?= $isDocTypeSelected ? 'var(--text-primary)' : '#8A97AB' ?>;
                                       font-family: var(--font-family); cursor: pointer; appearance: none;">
                            <option value="" <?= !$isDocTypeSelected ? 'selected' : '' ?> style="color: #8A97AB;">
                                Pilih jenis dokumen...
                            </option>
                            <?php foreach ($documentTypes as $dt): ?>
                                <option value="<?= $dt['id'] ?>"
                                        data-category="<?= e($dt['category']) ?>"
                                        data-name="<?= e($dt['name']) ?>"
                                        <?= ((string)$selectedTypeId === (string)$dt['id']) ? 'selected' : '' ?>>
                                    <?= e($dt['name']) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="lainnya" <?= (($oldInput['document_type_id'] ?? '') === 'lainnya' || (string)$selectedTypeId === 'lainnya') ? 'selected' : '' ?>>
                                Lainnya
                            </option>
                        </select>

                        <!-- Badge kategori (muncul saat ada tipe terpilih) -->
                        <?php if ($isDocTypeSelected): ?>
                            <?php
                            $catLabel = match($selectedType['code'] ?? '') {
                                'REC-LOMBA' => 'Kegiatan',
                                'SP-MAGANG' => 'Magang',
                                'ACC-MBKM'  => 'MBKM',
                                'SK-AKTIF'  => 'Akademik',
                                default     => match($selectedType['category'] ?? '') {
                                    'pejabat'              => 'Pejabat',
                                    'langsung_dosen'       => 'Langsung ke Dosen',
                                    'tanda_tangan_mandiri' => 'Mandiri',
                                    default                => 'Lainnya',
                                },
                            };
                            ?>
                            <span style="position: absolute; right: 36px; top: 50%; transform: translateY(-50%);
                                         padding: 2px 10px; background: #E6F4F8; border-radius: 4px;
                                         font-size: 12px; font-weight: 600; color: #0C7D9E; letter-spacing: 0.06em;
                                         pointer-events: none;">
                                <?= e($catLabel) ?>
                            </span>
                        <?php endif; ?>

                        <!-- Chevron icon -->
                        <span style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); pointer-events: none;">
                            <svg width="10" height="6" viewBox="0 0 10 6" fill="none">
                                <path d="M1 1L5 5L9 1" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                        </span>
                    </div>
                    <?php if (!empty($errors['document_type_id'])): ?>
                        <p style="font-size: 12px; color: var(--danger); margin-top: 6px;"><?= e($errors['document_type_id']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Link download template + hint -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <?php if ($isDocTypeSelected): ?>
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                                <path d="M6 2V8M6 8L4 6M6 8L8 6M2 10H10" stroke="#0C7D9E" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                            <a href="<?= base_url('/templates') ?>" style="font-size: 12px; color: var(--primary); font-weight: 400;">
                                Unduh template untuk jenis ini
                            </a>
                        <?php else: ?>
                            <a href="<?= base_url('/submissions/create?type=lainnya') ?>" style="font-size: 14px; color: var(--primary); font-weight: 500; text-decoration: none;">
                                Tidak menemukan jenis dokumen? <span style="font-weight: 600; text-decoration: underline;">Pilih Lainnya.</span>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php if ($isDocTypeSelected): ?>
                        <span style="font-size: 12px; color: var(--text-secondary);">
                            Tidak menemukan jenis dokumen?
                            <a href="<?= base_url('/submissions/create?type=lainnya') ?>"
                               style="color: var(--primary); font-weight: 600; text-decoration: underline; cursor: pointer;">
                                Pilih Lainnya.
                            </a>
                        </span>
                    <?php else: ?>
                        <span style="font-size: 12px; color: var(--text-muted);">Wajib dipilih</span>
                    <?php endif; ?>
                </div>

                <!-- Dosen Tujuan — tampil hanya untuk kategori langsung_dosen / "Lainnya" -->
                <div id="dosenTujuanSection"
                     style="margin-top: 16px; display: <?= $isDirectDosen ? 'block' : 'none' ?>;">
                    <input type="hidden" name="is_direct_to_signer" id="isDirectSignerInput" value="<?= $isDirectDosen ? '1' : '0' ?>">
                    <label style="font-size: 14px; font-weight: 700; color: var(--text-primary); display: block; margin-bottom: 8px;">Dosen Tujuan</label>
                    <div style="position: relative; border: 1px solid var(--stroke); border-radius: 4px; background: var(--white);">
                        <select name="target_signer_id"
                                style="width: 100%; padding: 12px 40px 12px 16px; border: none; outline: none; background: transparent;
                                       font-size: 14px; font-weight: 600; color: var(--text-primary);
                                       font-family: var(--font-family); cursor: pointer; appearance: none;">
                            <option value="" style="color: #8A97AB;">Pilih dosen tujuan...</option>
                            <?php foreach ($allSigners as $signer): ?>
                                <option value="<?= $signer['id'] ?>"
                                        <?= (isset($oldInput['target_signer_id']) && $oldInput['target_signer_id'] == $signer['id']) ? 'selected' : '' ?>>
                                    <?= e($signer['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); pointer-events: none;">
                            <svg width="10" height="6" viewBox="0 0 10 6" fill="none">
                                <path d="M1 1L5 5L9 1" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                        </span>
                    </div>
                </div>
            </section>

            <div style="height: 1px; background: var(--stroke);"></div>

            <!-- ---- BAGIAN 2: Unggah Dokumen ---- -->
            <section>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                    <div style="width: 24px; height: 24px; background: var(--primary); border-radius: 4px;
                                display: flex; align-items: center; justify-content: center;
                                font-size: 14px; font-weight: 700; color: #fff; flex-shrink: 0;">2</div>
                    <span style="font-size: 18px; font-weight: 600; color: var(--primary-dark);">Unggah Dokumen</span>
                </div>

                <!-- Drop Zone (State Kosong) — hidden saat ada file -->
                <div id="dropZone"
                     onclick="document.getElementById('fileInput').click()"
                     ondragover="onDragOver(event)"
                     ondragleave="onDragLeave(event)"
                     ondrop="onDrop(event)"
                     style="padding: 32px; background: #F5FAFC; border-radius: 12px; border: 2px solid #9DD3E3;
                            display: flex; flex-direction: column; align-items: center; justify-content: center;
                            gap: 20px; cursor: pointer; transition: all 0.2s;">
                    <svg width="77" height="56" viewBox="0 0 77 56" fill="none">
                        <path d="M38.5 2L52 18H42V40H35V18H25L38.5 2Z" fill="#0C7D9E"/>
                        <rect x="10" y="42" width="57" height="6" rx="2" fill="#9DD3E3"/>
                        <rect x="10" y="51" width="30" height="4" rx="2" fill="#C8E9F2"/>
                    </svg>
                    <div style="text-align: center;">
                        <p style="font-size: 16px; font-weight: 500; color: var(--text-primary); margin: 0 0 6px;">
                            Tarik &amp; lepas berkas PDF di sini, atau
                            <span style="color: var(--primary); font-weight: 700; text-decoration: underline;">Pilih Berkas</span>
                        </p>
                        <p style="font-size: 12px; color: var(--text-secondary); margin: 0; line-height: 18px;">
                            Format PDF saja, ukuran maksimal 10 MB.
                        </p>
                    </div>
                </div>

                <!-- Input file tersembunyi -->
                <input type="file"
                       id="fileInput"
                       name="document"
                       accept="application/pdf,.pdf"
                       style="display: none;"
                       onchange="onFileSelected(this)">

                <!-- Preview File (State Terisi — hidden default) -->
                <div id="filePreviewCard"
                     style="display: none; border: 1px solid var(--stroke); border-radius: 4px;
                            padding: 12px 16px; background: var(--white); align-items: center; gap: 12px; flex-wrap: wrap;">
                    <!-- Icon PDF -->
                    <div style="width: 40px; height: 40px; background: var(--danger-light); border-radius: 8px;
                                display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path d="M4 2H13L17 6V18H4V2Z" fill="#DC2626"/>
                            <path d="M12 2V7H17" fill="#FCA5A5"/>
                            <text x="6" y="14" font-size="5" fill="white" font-weight="600">PDF</text>
                        </svg>
                    </div>
                    <!-- Nama & ukuran -->
                    <div style="flex: 1; min-width: 0;">
                        <p id="filePreviewName" style="font-size: 14px; font-weight: 700; color: var(--text-primary); margin: 0 0 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></p>
                        <p id="filePreviewSize" style="font-size: 12px; color: var(--text-secondary); margin: 0;"></p>
                    </div>
                    <!-- Badge & Ganti -->
                    <div style="display: flex; align-items: center; gap: 24px; flex-shrink: 0;">
                        <span id="fileBadgeOk"
                              style="display: none; padding: 4px 8px; background: var(--success-light); border-radius: 4px;
                                     font-size: 12px; font-weight: 600; color: #15803D; align-items: center; gap: 4px;">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" style="vertical-align: middle;">
                                <path d="M2 6L5 9L10 3" stroke="#15803D" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                            Berkas sesuai
                        </span>
                        <div style="display: flex; align-items: center; gap: 16px;">
                            <button type="button" onclick="document.getElementById('fileInput').click()"
                                    style="font-size: 12px; color: var(--primary); font-weight: 500; background: none;
                                           border: none; cursor: pointer; padding: 0; font-family: var(--font-family);">
                                Ganti berkas
                            </button>
                            <button type="button" onclick="clearFile()"
                                    style="background: none; border: none; cursor: pointer; padding: 0; display: flex; align-items: center;">
                                <svg width="11" height="11" viewBox="0 0 11 11" fill="none">
                                    <path d="M1 1L10 10M1 10L10 1" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Badge penanda ditemukan (Figma: "[ROUTING]") — tampil hanya jika ada file & kategori pejabat -->
                <div id="markerBadge"
                     style="display: none; margin-top: 8px; padding: 10px 16px;
                            border-radius: 4px; align-items: center; justify-content: space-between; gap: 12px;">
                </div>

                <?php if (!empty($errors['document'])): ?>
                    <p style="font-size: 12px; color: var(--danger); margin-top: 8px;"><?= e($errors['document']) ?></p>
                <?php endif; ?>

                <p style="font-size: 12px; color: var(--text-secondary); margin-top: 8px;">Format PDF, maksimal 10 MB.</p>
            </section>

            <div style="height: 1px; background: var(--stroke);"></div>

            <!-- ---- BAGIAN 3: Keterangan ---- -->
            <section>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <div style="width: 24px; height: 24px; background: var(--primary); border-radius: 4px;
                                display: flex; align-items: center; justify-content: center;
                                font-size: 14px; font-weight: 700; color: #fff; flex-shrink: 0;">3</div>
                    <span style="font-size: 18px; font-weight: 600; color: var(--primary-dark);">Keterangan</span>
                </div>

                <!-- Input Perihal -->
                <div style="margin-bottom: 20px;">
                    <label for="titleInput" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px;">
                        Perihal
                    </label>
                    <?php
                    $defaultPlaceholder = ($selectedType && ($selectedType['code'] ?? '') === 'REC-LOMBA')
                        ? 'Contoh: Rekomendasi mengikuti Lomba Keamanan Siber Nasional 2026'
                        : 'Masukkan perihal pengajuan dokumen...';
                    ?>
                    <input type="text"
                           id="titleInput"
                           name="title"
                           value="<?= e($oldInput['title'] ?? '') ?>"
                           placeholder="<?= e($defaultPlaceholder) ?>"
                           style="width: 100%; padding: 12px 16px; border: 1px solid <?= !empty($errors['title']) ? 'var(--danger)' : 'var(--stroke)' ?>;
                                  border-radius: 4px; font-size: 14px; font-family: var(--font-family);
                                  color: var(--text-primary); background: var(--white); outline: none;">
                    <?php if (!empty($errors['title'])): ?>
                        <p style="font-size: 12px; color: var(--danger); margin-top: 6px;"><?= e($errors['title']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Textarea Catatan -->
                <div style="margin-bottom: 20px;">
                    <label for="notesInput" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px;">
                        Catatan untuk pemeriksa
                        <span style="font-weight: 400; color: var(--text-secondary); font-size: 12px;">(opsional)</span>
                    </label>
                    <textarea id="notesInput"
                              name="notes"
                              rows="5"
                              placeholder="Contoh: surat dibutuhkan sebelum 5 November."
                              style="width: 100%; padding: 12px 16px; border: 1px solid var(--stroke);
                                     border-radius: 4px; font-size: 14px; font-family: var(--font-family);
                                     color: var(--text-primary); background: var(--white); outline: none;
                                     resize: vertical; min-height: 127px;"><?= e($oldInput['notes'] ?? '') ?></textarea>
                    <div style="display: flex; align-items: center; gap: 6px; margin-top: 6px;">
                        <svg width="13" height="13" viewBox="0 0 13 13" fill="none">
                            <circle cx="6.5" cy="6.5" r="5.5" stroke="#0C7D9E" stroke-width="1.2"/>
                            <path d="M6.5 5.5V9.5M6.5 4V4.5" stroke="#0C7D9E" stroke-width="1.2" stroke-linecap="round"/>
                        </svg>
                        <span style="font-size: 12px; color: var(--text-secondary); line-height: 18px;">
                            Pemeriksa dapat memperbaiki format kecil sebelum dokumen diteruskan.
                        </span>
                    </div>
                </div>

                <!-- Checkbox Disclaimer jalur langsung_dosen -->
                <?php if ($isDirectDosen): ?>
                    <div style="display: flex; align-items: flex-start; gap: 8px; margin-bottom: 12px;">
                        <input type="checkbox" name="declaration_no_stamp" id="decNoStamp" checked
                               style="margin-top: 2px; accent-color: var(--primary); width: 18px; height: 18px; cursor: pointer;">
                        <label for="decNoStamp" style="font-size: 12px; color: var(--text-primary); line-height: 1.5; cursor: pointer;">
                            Dokumen ini tidak memerlukan tanda tangan pejabat atau cap institusi.
                        </label>
                    </div>
                <?php endif; ?>

                <!-- Checkbox Deklarasi Utama -->
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 24px;">
                    <input type="checkbox" name="declaration" id="declarationCheck"
                           <?= !empty($oldInput['declaration']) ? 'checked' : '' ?>
                           style="accent-color: var(--primary); width: 18px; height: 18px; cursor: pointer;">
                    <label for="declarationCheck" style="font-size: 14px; color: var(--text-primary); cursor: pointer;">
                        Saya menyatakan isi dokumen sudah benar dan sesuai template.
                    </label>
                </div>
                <?php if (!empty($errors['declaration'])): ?>
                    <p style="font-size: 12px; color: var(--danger); margin-top: -16px; margin-bottom: 16px;"><?= e($errors['declaration']) ?></p>
                <?php endif; ?>

                <!-- Footer Buttons -->
                <div style="padding-top: 24px; border-top: 1px solid var(--stroke);
                            display: flex; justify-content: flex-end; gap: 12px;">
                    <a href="<?= base_url('/dashboard') ?>"
                       style="padding: 10px 24px; background: var(--white); border: 1px solid var(--stroke);
                              border-radius: 8px; font-size: 16px; font-weight: 700; color: var(--text-secondary);
                              text-decoration: none; display: inline-flex; align-items: center;">
                        Batal
                    </a>
                    <button type="submit" id="submitBtn"
                            style="padding: 10px 24px; background: var(--primary); border-radius: 4px; border: none;
                                   font-size: 16px; font-weight: 700; color: #fff; cursor: pointer;
                                   display: inline-flex; align-items: center; gap: 8px; font-family: var(--font-family);">
                        <svg width="15" height="12" viewBox="0 0 15 12" fill="none">
                            <path d="M1 6H14M14 6L9 1M14 6L9 11" stroke="white" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                        Ajukan Dokumen
                    </button>
                </div>
            </section>
        </form>

        <!-- ================================================================
             KOLOM KANAN: Panel Alur Dokumen
             ================================================================ -->
        <div style="width: 338px; flex-shrink: 0; display: flex; flex-direction: column; gap: 16px;">

            <!-- Card: Alur Dokumen -->
            <div style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px;
                        box-shadow: var(--shadow-card); padding: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                    <div>
                        <h3 style="font-size: 16px; font-weight: 700; color: var(--primary-dark); margin: 0 0 2px;">Alur dokumen</h3>
                        <p style="font-size: 12px; color: var(--text-secondary); margin: 0;">
                            <?= $isDocTypeSelected
                                ? 'Sesuai pengaturan Prodi ' . e($selectedType['academic_unit_name'] ?? '')
                                : 'Pilih jenis dokumen untuk melihat alur verifikasi'
                            ?>
                        </p>
                    </div>
                    <?php if (!$isDocTypeSelected): ?>
                        <span style="padding: 2px 8px; background: #F1F5FA; border-radius: 4px;
                                     font-size: 11px; font-weight: 600; color: #8A97AB; letter-spacing: 0.05em; text-transform: uppercase;">
                            DRAFT
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Steps -->
                <div style="display: flex; flex-direction: column;">
                    <?php if (!$isDocTypeSelected): ?>
                        <!-- State Kosong: placeholder steps -->
                        <?php
                        $placeholderSteps = [
                            ['label' => 'Diperiksa TU', 'sub' => 'Admin Prodi',                      'done' => true],
                            ['label' => 'Verifikator',  'sub' => 'Menunggu pemilihan jenis dokumen', 'done' => false],
                            ['label' => 'Penandatangan','sub' => 'Menunggu pemilihan jenis dokumen', 'done' => false],
                            ['label' => 'Selesai',      'sub' => 'Dokumen dapat diunduh resmi',      'done' => false],
                        ];
                        foreach ($placeholderSteps as $i => $step):
                            $isLast = $i === count($placeholderSteps) - 1;
                        ?>
                            <div style="display: flex; gap: 15px; align-items: flex-start;">
                                <div style="display: flex; flex-direction: column; align-items: center; width: 28px; flex-shrink: 0;">
                                    <?php if ($step['done']): ?>
                                        <div style="width: 28px; height: 28px; background: var(--primary); border-radius: 9999px;
                                                    display: flex; align-items: center; justify-content: center;">
                                            <svg width="11" height="8" viewBox="0 0 11 8" fill="none">
                                                <path d="M1 4L4 7L10 1" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                                            </svg>
                                        </div>
                                    <?php else: ?>
                                        <div style="width: 28px; height: 28px; background: var(--white); border-radius: 9999px;
                                                    border: 2px solid var(--stroke); display: flex; align-items: center; justify-content: center;">
                                            <span style="font-size: 12px; font-weight: 600; color: #8A97AB; font-family: 'IBM Plex Mono', monospace;"><?= $i + 1 ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!$isLast): ?>
                                        <div style="width: 2px; height: 34px; background: var(--stroke);"></div>
                                    <?php endif; ?>
                                </div>
                                <div style="padding-top: 4px; flex: 1;">
                                    <p style="font-size: 14px; font-weight: <?= $step['done'] ? '700' : '500' ?>;
                                              color: <?= $step['done'] ? 'var(--text-primary)' : '#8A97AB' ?>; margin: 0 0 2px;"><?= e($step['label']) ?></p>
                                    <p style="font-size: 12px; color: #8A97AB; margin: 0; line-height: 1.4;"><?= e($step['sub']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <!-- State Terisi: langkah-langkah sebenarnya -->
                        <?php foreach ($routeSteps as $i => $step):
                            $isLast    = $i === count($routeSteps) - 1;
                            $stepType  = $step['type'] ?? 'pending';
                            $isDone    = $stepType === 'done';
                            $isCurrent = $stepType === 'current';
                        ?>
                            <div style="display: flex; gap: 15px; align-items: flex-start;">
                                <!-- Bubble step -->
                                <div style="display: flex; flex-direction: column; align-items: center; width: 28px; flex-shrink: 0;">
                                    <?php if ($isDone): ?>
                                        <div style="width: 28px; height: 28px; background: var(--primary); border-radius: 9999px;
                                                    display: flex; align-items: center; justify-content: center;">
                                            <svg width="11" height="8" viewBox="0 0 11 8" fill="none">
                                                <path d="M1 4L4 7L10 1" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                                            </svg>
                                        </div>
                                    <?php elseif ($isCurrent): ?>
                                        <div style="width: 28px; height: 28px; background: var(--primary); border-radius: 9999px;
                                                    outline: 3px solid var(--warning); outline-offset: -3px;
                                                    display: flex; align-items: center; justify-content: center;">
                                            <div style="width: 8px; height: 8px; background: white; border-radius: 9999px;"></div>
                                        </div>
                                    <?php else: ?>
                                        <div style="width: 28px; height: 28px; background: var(--white); border-radius: 9999px;
                                                    border: 1px solid var(--stroke);"></div>
                                    <?php endif; ?>
                                    <?php if (!$isLast): ?>
                                        <div style="width: 2px; height: 34px; background: <?= $isDone ? 'var(--primary)' : 'var(--stroke)' ?>;"></div>
                                    <?php endif; ?>
                                </div>

                                <!-- Label + Sub + Badge -->
                                <div style="flex: 1; display: flex; justify-content: space-between; align-items: flex-start; padding-top: 4px; min-width: 0;">
                                    <div>
                                        <p style="font-size: 14px; font-weight: <?= ($isDone || $isCurrent) ? '700' : '700' ?>;
                                                  color: <?= ($isDone || $isCurrent) ? 'var(--text-primary)' : 'var(--text-secondary)' ?>;
                                                  margin: 0 0 2px;"><?= e($step['label']) ?></p>
                                        <p style="font-size: 12px; color: <?= ($isDone || $isCurrent) ? 'var(--text-secondary)' : 'rgba(91,107,130,0.6)' ?>;
                                                  margin: 0;"><?= e($step['sub']) ?></p>
                                    </div>
                                    <?php if (!empty($step['badge'])): ?>
                                        <?php $isSignBadge = $step['badge'] === 'Tanda Tangan'; ?>
                                        <span style="flex-shrink: 0; margin-left: 8px; padding: 2px 8px;
                                                     background: <?= $isSignBadge ? '#FFEDD5' : 'var(--primary-light)' ?>;
                                                     border-radius: 4px; font-size: 12px; font-weight: 600;
                                                     color: <?= $isSignBadge ? '#9A3412' : 'var(--primary-dark)' ?>;
                                                     opacity: <?= ($stepType === 'pending') ? '0.5' : '1' ?>;
                                                     display: flex; align-items: center; gap: 4px;">
                                            <?= e($step['badge']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card: Info Pemeriksa Pertama (hanya tampil kalau ada type terpilih & jalur pejabat) -->
            <?php if ($isDocTypeSelected && $isPejabat && $assignedStaff): ?>
                <div style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px;
                            box-shadow: var(--shadow-card); padding: 20px;
                            display: flex; align-items: flex-start; gap: 14px;">
                    <div style="width: 40px; height: 40px; background: var(--primary-light); border-radius: 8px;
                                display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="20" height="10" viewBox="0 0 20 10" fill="none">
                            <path d="M10 1L18 5L10 9L2 5L10 1Z" fill="#0C7D9E"/>
                        </svg>
                    </div>
                    <div>
                        <p style="font-size: 14px; font-weight: 600; color: var(--text-primary); margin: 0 0 4px;"><?= e($assignedStaff['name']) ?></p>
                        <p style="font-size: 12px; color: var(--text-secondary); margin: 0; line-height: 1.5;">
                            Pemeriksa pertama. Dokumen Anda otomatis diarahkan sesuai prodi.
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Card: Info diteruskan ke dosen (jalur langsung) -->
            <?php if ($isDocTypeSelected && $isDirectDosen): ?>
                <div style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px;
                            box-shadow: var(--shadow-card); padding: 20px;">
                    <p style="font-size: 16px; font-weight: 700; color: var(--primary-dark); margin: 0 0 16px;">Diteruskan ke</p>
                    <div style="display: flex; align-items: flex-start; gap: 12px;">
                        <div style="width: 40px; height: 40px; background: var(--primary-light); border-radius: 8px;
                                    display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                                <circle cx="8" cy="6" r="3" fill="#0C7D9E"/>
                                <path d="M2 14c0-3 2.7-5 6-5s6 2 6 5" stroke="#0C7D9E" stroke-width="1.5"/>
                            </svg>
                        </div>
                        <div>
                            <p style="font-size: 14px; font-weight: 600; color: var(--text-primary); margin: 0 0 4px;">Dosen tujuan anda</p>
                            <p style="font-size: 12px; color: var(--text-secondary); margin: 0; line-height: 1.5;">
                                Dokumen tidak melalui pemeriksaan TU. Dosen dapat mengalihkannya ke TU bila diperlukan.
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Callout Info: Panduan penanda template -->
            <?php if ($isDocTypeSelected): ?>
                <div style="background: var(--white); border-left: 4px solid var(--primary); padding: 20px;
                            display: flex; align-items: flex-start; gap: 12px;">
                    <div style="flex-shrink: 0; margin-top: 2px;">
                        <svg width="17" height="17" viewBox="0 0 17 17" fill="none">
                            <circle cx="8.5" cy="8.5" r="7.5" stroke="#0C7D9E" stroke-width="1.3"/>
                            <path d="M8.5 7V11.5M8.5 5.5V6" stroke="#0C7D9E" stroke-width="1.3" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <p style="font-size: 13px; color: var(--primary-dark); margin: 0; line-height: 1.6;">
                        Nomor dokumen dan tanda tangan diisi otomatis oleh sistem lewat penanda di template.
                        Jangan menghapus atau mengubah penanda
                        <code style="background: rgba(255,255,255,0.7); border-radius: 4px; padding: 1px 4px;
                                     font-size: 12px; font-weight: 700; color: var(--primary-dark);">{{ ... }}</code>
                    </p>
                </div>
            <?php else: ?>
                <!-- Callout State Kosong -->
                <div style="background: var(--white); border-left: 4px solid var(--primary); padding: 20px;
                            display: flex; align-items: flex-start; gap: 12px;">
                    <div style="flex-shrink: 0; margin-top: 2px;">
                        <svg width="17" height="17" viewBox="0 0 17 17" fill="none">
                            <circle cx="8.5" cy="8.5" r="7.5" stroke="#0C7D9E" stroke-width="1.3"/>
                            <path d="M8.5 7V11.5M8.5 5.5V6" stroke="#0C7D9E" stroke-width="1.3" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <p style="font-size: 12px; color: var(--text-primary); margin: 0; line-height: 1.6;">
                        Pilih jenis dokumen terlebih dahulu untuk mengetahui instansi/pejabat pemeriksa
                        dan estimasi waktu proses verifikasi.
                    </p>
                </div>
            <?php endif; ?>
        </div>

    </div><!-- end main content -->
</div>

<!-- File upload JS -->
<script src="<?= asset('js/file-upload.js') ?>"></script>
<script>
// Redirect ke halaman yang sama dengan query ?type=xxx saat dropdown berubah
function handleDocTypeChange(select) {
    const val = select.value;
    if (!val) {
        window.location.href = '<?= base_url('/submissions/create') ?>';
        return;
    }
    window.location.href = '<?= base_url('/submissions/create') ?>?type=' + val;
}
</script>

