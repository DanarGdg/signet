<?php
/**
 * Shared partial halaman pengaturan spesimen tanda tangan (Mahasiswa & Dosen).
 *
 * Expected variables:
 * - array $user
 * - bool $hasSignature
 * - bool $hasPin
 * - string $lastChangedDate
 * - string $signatureSubtitle
 * - string $saveSignatureUrl
 * - string $cancelUrl
 * - string $defaultUploadFilename
 * - string $defaultSignerName
 * - ?string $previewCaption
 */
$user = $user ?? auth_user();

$signatureImage        = $user['signature_image_path'] ?? $user['signature_image'] ?? null;
$hasSignature          = $hasSignature ?? !empty($signatureImage);
$hasPin                = $hasPin ?? !empty($user['pin_hash']);
$lastChangedDate       = $lastChangedDate ?? '-';
$identityNumber        = $identityNumber ?? ($user['identity_number'] ?? $user['nim_nip'] ?? $user['identifier'] ?? $user['nip'] ?? '-');
$signatureSubtitle     = $signatureSubtitle ?? 'Atur tanda tangan yang dipakai saat Anda menandatangani dokumen.';
$saveSignatureUrl      = $saveSignatureUrl ?? '/settings/signature/save';
$cancelUrl             = $cancelUrl ?? '/dashboard';
$defaultUploadFilename = $defaultUploadFilename ?? 'tanda-tangan.png';
$defaultSignerName     = $defaultSignerName ?? 'Pengguna';
$previewCaption        = $previewCaption ?? null;
?>

<div class="signature-settings-container sig-container">

    <!-- Page Header -->
    <div class="page-header pengaturan-header">
        <h1 class="pengaturan-title">Tanda Tangan Saya</h1>
        <p class="pengaturan-subtitle">
            <?= e($signatureSubtitle) ?>
        </p>
        <!-- Accent Line Horizontal -->
        <div class="pengaturan-accent-line"></div>
    </div>

    <div class="sig-layout">

        <!-- KOLOM KIRI: FORMULIR -->
        <div class="sig-card sig-form-card">
            <h2 class="sig-form-title">Ubah tanda tangan</h2>

            <!-- Segmented Control Tabs -->
            <div class="sig-tabs-group">
                <button type="button" id="tab-canvas-btn" class="sig-tab is-active">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    <span>Gambar langsung</span>
                </button>
                <button type="button" id="tab-upload-btn" class="sig-tab">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    <span>Unggah gambar</span>
                </button>
            </div>

            <form action="<?= base_url($saveSignatureUrl) ?>" method="POST" enctype="multipart/form-data" id="form-signature">
                <?= csrf_field() ?>
                <input type="hidden" name="signature_method" id="signature_method" value="canvas">
                <input type="hidden" name="signature_data" id="signature_data" value="">

                <!-- 1. KANVAS GAMBAR LANGSUNG -->
                <div id="section-canvas" class="sig-section">
                    <!-- Tinggi kotak = tinggi kanvas (250px) agar garis panduan berada di dalam area gambar -->
                    <div class="sig-canvas-box">
                        <canvas id="signature-canvas" width="600" height="250" class="sig-canvas"></canvas>
                        <div class="sig-canvas-guide-line"></div>
                        <div class="sig-canvas-guide-label">
                            <span>Tanda tangani di atas garis</span>
                        </div>
                    </div>

                    <div class="sig-canvas-footer">
                        <span class="sig-canvas-hint">
                            Gunakan mouse, layar sentuh, atau pena digital. Hasil disimpan dengan latar transparan.
                        </span>
                        <button type="button" id="btn-clear-canvas" class="sig-btn sig-btn-neutral">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 6h18"/>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </div>
                </div>

                <!-- 2. UNGGAH GAMBAR -->
                <div id="section-upload" class="sig-section is-hidden">
                    <div class="file-upload-dropzone sig-dropzone" id="dropzone-box">
                        <div class="sig-dropzone-icon-wrap">
                            <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                        </div>
                        <div class="sig-dropzone-title">
                            Tarik gambar tanda tangan kesini atau <span class="sig-dropzone-link">Pilih Berkas</span>
                        </div>
                        <div class="sig-dropzone-hint">PNG atau JPG/JPEG, maksimal 2 MB. Latar putih atau transparan</div>
                        <input type="file" name="signature_file" id="signature_file" class="sig-file-input" accept="image/png, image/jpeg, image/jpg">
                    </div>

                    <div id="upload-error-message" class="sig-upload-error" role="alert" hidden></div>

                    <!-- Pratinjau berkas yang dipilih -->
                    <div id="upload-preview-container" class="sig-upload-preview">
                        <div class="sig-upload-preview-left">
                            <img id="upload-preview-img" src="" alt="Pratinjau" class="sig-upload-preview-img">
                            <div class="sig-upload-meta">
                                <div id="upload-filename" class="sig-upload-filename"><?= e($defaultUploadFilename) ?></div>
                                <div id="upload-filesize" class="sig-upload-filesize">86 KB</div>
                            </div>
                        </div>
                        <div class="sig-upload-actions">
                            <span class="sig-upload-valid">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                                    <circle cx="8" cy="8" r="7.5" fill="#16A34A"/>
                                    <path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Gambar sesuai
                            </span>
                            <button type="button" id="btn-change-sig-file" class="sig-btn sig-btn-neutral">Ganti gambar</button>
                        </div>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="pengaturan-form-footer">
                    <div class="pengaturan-form-actions">
                        <a href="<?= base_url($cancelUrl) ?>" class="sig-btn sig-btn-outline">Batal</a>
                        <button type="submit" id="btn-submit-sig" class="sig-btn sig-btn-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            <span>Simpan Tanda Tangan</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- KOLOM KANAN: PRATINJAU -->
        <div class="pengaturan-side-col">

            <?php if ($hasSignature): ?>
            <!-- STATE: SUDAH PUNYA TANDA TANGAN -->

            <div class="sig-card sig-side-card">
                <h3 class="sig-card-title sig-card-title--current">Tanda tangan saat ini</h3>
                <div class="sig-current-box">
                    <img src="<?= asset($signatureImage) ?>" alt="Tanda tangan saat ini" class="sig-current-img">
                    <div class="sig-current-baseline"></div>
                </div>
                <div class="sig-encrypted-row">
                    <svg width="18" height="18" viewBox="0 0 16 16" fill="none">
                        <circle cx="8" cy="8" r="7.5" fill="#16A34A"/>
                        <path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Tersimpan dan terenkripsi</span>
                </div>
                <div class="sig-updated-date">Diperbarui <?= e($lastChangedDate) ?></div>
            </div>

            <div class="sig-card sig-side-card sig-side-card--preview">
                <h3 class="sig-card-title sig-card-title--preview">Pratinjau pada dokumen</h3>
                <div class="sig-doc-mockup">
                    <div class="sig-doc-line sig-doc-line--date"></div>
                    <div class="sig-doc-line sig-doc-line--85"></div>
                    <div class="sig-doc-line sig-doc-line--68"></div>
                    <div class="sig-doc-line sig-doc-line--45"></div>

                    <div class="sig-doc-signer">
                        <img src="<?= asset($signatureImage) ?>" class="sig-doc-signer-img" alt="">
                        <div class="sig-doc-signer-name"><?= e($user['name'] ?? $defaultSignerName) ?></div>
                        <div class="sig-doc-signer-id"><?= e($identityNumber) ?></div>
                    </div>
                </div>
                <?php if ($previewCaption !== null && $previewCaption !== ''): ?>
                <p class="sig-doc-caption">
                    <?= e($previewCaption) ?>
                </p>
                <?php endif; ?>
            </div>

            <?php else: ?>
            <!-- STATE: BELUM PUNYA TANDA TANGAN -->

            <div class="sig-card sig-side-card">
                <h3 class="sig-card-title sig-card-title--empty">Tanda tangan saat ini</h3>

                <div class="sig-empty-box">
                    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        <line x1="2" y1="2" x2="22" y2="22" stroke="#EF4444" stroke-width="1.8"/>
                    </svg>
                    <span class="sig-empty-text">Belum ada tanda tangan</span>
                </div>

                <div class="sig-status-row sig-status-row--sig">
                    <div class="sig-status-label">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" class="sig-status-icon--pending" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span>Tanda tangan</span>
                    </div>
                    <span class="sig-pill sig-pill--pending">Belum diatur</span>
                </div>

                <div class="sig-status-row sig-status-row--pin">
                    <div class="sig-status-label">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" class="<?= $hasPin ? 'sig-status-icon--active' : 'sig-status-icon--pending' ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span>PIN</span>
                    </div>
                    <span class="sig-pill <?= $hasPin ? 'sig-pill--active' : 'sig-pill--pending' ?>">
                        <?= $hasPin ? 'Aktif' : 'Belum diatur' ?>
                    </span>
                </div>

                <div class="sig-info-box">
                    Setelah menyimpan tanda tangan, Anda akan membuat PIN.
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>
