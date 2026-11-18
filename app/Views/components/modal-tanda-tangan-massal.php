<?php
/**
 * Komponen Modal Alur Tanda Tangan Massal (Dosen).
 * Sesuai alur Figma Frame 3, 4, 5, 6 (Node 501:11442, 501:12259, 501:13111, 501:13864).
 * Komponen ini multi-state dalam satu modal:
 *   - State 1: Konfirmasi ringkasan dokumen & verifikasi PIN 6 digit (Frame 3)
 *   - State 2: Memproses / loading progres dokumen per dokumen (Frame 4)
 *   - State 3: Berhasil penuh (Frame 5)
 *   - State 4: Sebagian gagal / ada berkas gagal (Frame 6)
 *
 * Mendukung konfigurasi konteks ('signature' atau 'acc').
 * Berkas: app/Views/components/modal-tanda-tangan-massal.php
 *
 * @var string $modalContext 'signature' (default) atau 'acc'
 * @var string $userRoleName Jabatan user dosen, misal 'Ketua Program Studi Teknik Informatika'
 */
$modalContext = $modalContext ?? 'signature';
$userRoleName = $userRoleName ?? 'Ketua Program Studi Teknik Informatika';

$isAcc = ($modalContext === 'acc');
$defaultTitle = $isAcc ? 'Setujui Massal' : 'Tanda tangan massal';
$defaultVerb  = $isAcc ? 'Setujui' : 'Tanda Tangani';
$defaultNoun  = $isAcc ? 'persetujuan' : 'penandatanganan';
$calloutMsg   = $isAcc
    ? 'Persetujuan tidak tampil di dokumen, tetapi tercatat di halaman verifikasi.'
    : 'Satu kali PIN berlaku untuk seluruh dokumen terpilih. Dokumen yang tidak dipilih tetap menunggu.';
?>

<!-- Modal Tanda Tangan / Aksi Massal -->
<div id="dptMassModal" class="modal-overlay dpt-mass-modal-overlay" data-context="<?= e($modalContext) ?>" role="dialog" aria-modal="true" aria-labelledby="dptModalTitle">
    <div class="dpt-mass-card" id="dptMassCard">

        <!-- ===================================================================
             PANEL 1: STATE CONFIRM & PIN INPUT (Frame 3 - Node 501:11442)
             =================================================================== -->
        <div class="dpt-modal-state dpt-modal-state--confirm" id="dptStateConfirm">
            <!-- Modal Header -->
            <div class="dpt-modal-header">
                <div class="dpt-modal-header-top">
                    <div class="dpt-modal-title-group">
                        <div class="dpt-modal-icon-badge" aria-hidden="true">
                            <!-- Stacked Document Layers Icon (Figma Node 501:12148) -->
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                                <polyline points="2 17 12 22 22 17"></polyline>
                                <polyline points="2 12 12 17 22 12"></polyline>
                            </svg>
                        </div>
                        <h2 class="dpt-modal-title" id="dptModalTitle"><?= e($defaultTitle) ?></h2>
                    </div>
                    <button type="button" class="dpt-modal-close" id="dptModalCloseBtn" aria-label="Tutup modal">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>
                <p class="dpt-modal-desc" id="dptModalDesc">
                    Anda akan <?= $isAcc ? 'menyetujui (ACC)' : 'menandatangani' ?>
                    <strong id="dptModalTargetCountText">3 Surat Pengantar Magang</strong>
                    sebagai <strong id="dptModalRoleText"><?= e($userRoleName) ?></strong>.
                </p>
            </div>

            <!-- Modal Body Content -->
            <div class="dpt-modal-body">
                <!-- Selected Documents Box -->
                <div class="dpt-modal-docs-box" id="dptModalDocsList" role="region" aria-label="Daftar dokumen yang dipilih">
                    <!-- Dinamis diisi oleh JavaScript dari baris tabel yang dicentang -->
                </div>

                <!-- Helper text under list -->
                <p class="dpt-modal-helper-text" id="dptModalHelperText">
                    <span id="dptModalCheckedCount">0</span> dari <span id="dptModalTotalCount">0</span> dokumen. Hapus centang untuk mengeluarkan dokumen dari <?= $defaultNoun ?>.
                </p>

                <!-- Pale Blue Info Callout Box (Figma Node 501:12218) -->
                <div class="dpt-modal-callout">
                    <div class="dpt-modal-callout-icon" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#035368" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                    </div>
                    <div class="dpt-modal-callout-text">
                        <?= e($calloutMsg) ?>
                    </div>
                </div>

                <!-- Confirmation Checkbox (Figma Node 501:12224) -->
                <label class="dpt-modal-review-check" for="dptReviewCheckbox">
                    <input type="checkbox" id="dptReviewCheckbox" class="dpt-check">
                    <span class="dpt-modal-review-text">Saya telah meninjau ringkasan dokumen di atas.</span>
                </label>

                <!-- PIN Input Section (Figma Node 501:12230) -->
                <div class="dpt-modal-pin-section">
                    <div class="dpt-modal-pin-head">
                        <label class="dpt-modal-pin-label" for="dptPinBox0">Masukkan PIN</label>
                        <a href="<?= e(base_url('/dosen/pengaturan/keamanan-pin')) ?>" class="dpt-modal-pin-forgot" target="_blank" rel="noopener">Lupa PIN?</a>
                    </div>

                    <!-- 6 PIN Input Boxes -->
                    <div class="dpt-modal-pin-boxes" id="dptPinBoxesGroup">
                        <?php for ($i = 0; $i < 6; $i++): ?>
                            <input
                                type="password"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="1"
                                class="dpt-pin-box"
                                id="dptPinBox<?= $i ?>"
                                data-index="<?= $i ?>"
                                autocomplete="off"
                                aria-label="Digit PIN ke-<?= $i + 1 ?>"
                            >
                        <?php endfor; ?>
                    </div>
                    <!-- Pesan Error PIN jika salah atau belum lengkap -->
                    <div class="dpt-modal-pin-error" id="dptPinError" hidden aria-live="polite">
                        PIN yang Anda masukkan salah. Silakan coba lagi.
                    </div>
                </div>
            </div>

            <!-- Modal Footer (Figma Node 501:12250) -->
            <div class="dpt-modal-footer">
                <button type="button" class="dpt-modal-btn dpt-modal-btn-batal" id="dptModalCancelBtn">Batal</button>
                <button type="button" class="dpt-modal-btn dpt-modal-btn-submit" id="dptModalSubmitBtn" disabled>
                    <?php if ($isAcc): ?>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    <?php else: ?>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"></path></svg>
                    <?php endif; ?>
                    <span id="dptModalSubmitBtnText"><?= e($defaultVerb) ?> 3 Dokumen</span>
                </button>
            </div>
        </div>


        <!-- ===================================================================
             PANEL 2: STATE PROCESSING / LOADING (Frame 4 - Node 501:12259)
             =================================================================== -->
        <div class="dpt-modal-state dpt-modal-state--processing" id="dptStateProcessing" hidden>
            <!-- Modal Header (Sama dengan Frame 3, tombol close dinonaktifkan) -->
            <div class="dpt-modal-header">
                <div class="dpt-modal-header-top">
                    <div class="dpt-modal-title-group">
                        <div class="dpt-modal-icon-badge" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                                <polyline points="2 17 12 22 22 17"></polyline>
                                <polyline points="2 12 12 17 22 12"></polyline>
                            </svg>
                        </div>
                        <h2 class="dpt-modal-title"><?= e($defaultTitle) ?></h2>
                    </div>
                </div>
                <p class="dpt-modal-desc" id="dptProcDesc">
                    Anda akan <?= $isAcc ? 'menyetujui' : 'menandatangani' ?>
                    <strong id="dptProcTargetCountText">3 Dokumen</strong>
                    sebagai <strong><?= e($userRoleName) ?></strong>.
                </p>
            </div>

            <!-- Modal Body Processing Content -->
            <div class="dpt-modal-body">
                <div class="dpt-proc-header">
                    <h3 class="dpt-proc-title" id="dptProcProgressTitle">Menandatangani 1 dari 3 dokumen...</h3>
                    <p class="dpt-proc-warning">Jangan menutup halaman ini.</p>
                </div>

                <!-- Animated Progress Bar -->
                <div class="dpt-proc-progress-track" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                    <div class="dpt-proc-progress-fill" id="dptProcProgressFill" style="width: 0%;"></div>
                </div>

                <!-- List Item Proses -->
                <div class="dpt-proc-items-box" id="dptProcItemsList">
                    <!-- Dinamis diisi status tiap dokumen (Selesai, Memproses, Menunggu) -->
                </div>
            </div>

            <!-- Modal Footer (Disabled state) -->
            <div class="dpt-modal-footer">
                <button type="button" class="dpt-modal-btn dpt-modal-btn-batal" disabled>Batal</button>
                <button type="button" class="dpt-modal-btn dpt-modal-btn-submit" disabled>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"></path>
                    </svg>
                    <span id="dptProcSubmitBtnText"><?= e($defaultVerb) ?> Dokumen</span>
                </button>
            </div>
        </div>


        <!-- ===================================================================
             PANEL 3: STATE SUCCESS (Frame 5 - Node 501:13111)
             =================================================================== -->
        <div class="dpt-modal-state dpt-modal-state--success" id="dptStateSuccess" hidden>
            <div class="dpt-result-card">
                <!-- Big Green Check Circle -->
                <div class="dpt-result-icon dpt-result-icon--success" aria-hidden="true">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#16A34A" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 6L9 17l-5-5"></path>
                    </svg>
                </div>

                <h3 class="dpt-result-title" id="dptSuccessTitle">3 Dokumen berhasil ditandatangani</h3>
                <p class="dpt-result-subtitle" id="dptSuccessSubtitle">Dokumen diteruskan ke kajur</p>

                <!-- Info Date Pill -->
                <div class="dpt-result-pill">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span id="dptSuccessTimestamp">Ditandatangani <?= date('d M Y') ?></span>
                </div>

                <!-- Action Button & Link (Typo di Figma 'Kemali ke Daftar' diperbaiki jadi 'Kembali ke Daftar') -->
                <div class="dpt-result-actions">
                    <button type="button" class="btn btn-primary dpt-btn-result-main" id="dptSuccessDoneBtn">
                        Kembali ke Daftar
                    </button>
                    <a href="<?= e(base_url('/dosen/riwayat')) ?>" class="dpt-btn-result-link">
                        Lihat Riwayat
                    </a>
                </div>
            </div>
        </div>


        <!-- ===================================================================
             PANEL 4: STATE SEBAGIAN GAGAL (Frame 6 - Node 501:13864)
             =================================================================== -->
        <div class="dpt-modal-state dpt-modal-state--failure" id="dptStateFailure" hidden>
            <div class="dpt-result-card">
                <!-- Big Orange Warning Circle -->
                <div class="dpt-result-icon dpt-result-icon--warning" aria-hidden="true">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#EA580C" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                </div>

                <h3 class="dpt-result-title" id="dptFailureTitle">2 dari 3 dokumen berhasil ditandatangani</h3>
                <p class="dpt-result-subtitle" id="dptFailureSubtitle">1 dokumen gagal diproses dan tetap menunggu tanda tangan Anda.</p>

                <!-- Box Daftar Berkas Gagal -->
                <div class="dpt-failed-items-box" id="dptFailedItemsList">
                    <!-- Dinamis diisi berkas yang gagal, misal Fikri Alamsyah (PGJ-2026-0159) -->
                </div>

                <!-- Action Button & Link -->
                <div class="dpt-result-actions">
                    <button type="button" class="btn btn-primary dpt-btn-result-main" id="dptFailureDoneBtn">
                        Kembali ke Daftar
                    </button>
                    <a href="<?= e(base_url('/dosen/riwayat')) ?>" class="dpt-btn-result-link">
                        Lihat Riwayat
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>
