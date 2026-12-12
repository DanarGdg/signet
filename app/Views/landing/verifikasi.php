<?php
$searched = $searched ?? false;
$searchCode = (string) ($searchCode ?? '');
$activeTab = (string) ($activeTab ?? 'code');
$pdfFilename = (string) ($pdfFilename ?? '');
$isFileVerified = !empty($isFileVerified);
$document = $document ?? null;
$verificationSteps = $verificationSteps ?? [];
$signatures = $signatures ?? [];
$statusType = $statusType ?? null;
$emptyError = !empty($emptyError);
$isPrototypeValid = !empty($isPrototypeValid);

$displayDocNumber = $searchCode;
if ($document !== null) {
    $letterNum = trim((string) ($document['letter_number'] ?? ''));
    $displayDocNumber = ($letterNum !== '' && $letterNum !== '-')
        ? $letterNum
        : (string) ($document['submission_code'] ?? $searchCode);
}

$displayDocType = $document['document_type_name'] ?? $document['title'] ?? 'Surat akademik';
$isValidStatus = in_array($statusType, ['valid_official', 'valid_lecturer', 'valid_self_sign'], true);
$resolveStepActorName = static function (array $step): string {
    $name = trim((string) ($step['verifier_name'] ?? $step['approver_name'] ?? ''));
    return $name === '-' ? '' : $name;
};
?>

<section class="landing-page-header verif-page-header">
    <div class="public-container landing-page-header-inner">
        <div class="landing-breadcrumb">
            <a href="<?= base_url('/') ?>">Beranda</a>
            <span aria-hidden="true">/</span>
            <span>Verifikasi</span>
        </div>
        <h1 class="landing-page-title">Verifikasi Dokumen</h1>
        <p class="landing-page-subtitle">Periksa status dokumen akademik PNJ menggunakan nomor dokumen, tanpa masuk ke akun.</p>
    </div>
</section>

<section class="verif-page-section">
    <div class="public-container">
        <?php include BASE_PATH . '/app/Views/components/alert.php'; ?>

        <div class="verif-page-grid">
            <!-- Kolom Kiri: Form & Hasil Verifikasi -->
            <div class="verif-left-col">
                <form action="<?= base_url('/verifikasi/check') ?>" method="POST" enctype="multipart/form-data" class="verif-card" id="verifPublicForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="tab" id="verifTabInput" value="<?= e($activeTab) ?>">

                    <h2 class="verif-card-title">Periksa nomor dokumen</h2>

                    <div class="verif-field-group">
                        <label for="verifCodeInput" class="verif-field-label">Nomor Dokumen</label>
                        <div class="verif-input-wrap <?= $emptyError ? 'is-error' : ($searchCode !== '' ? 'is-filled' : '') ?>" id="verifInputWrap">
                            <span class="verif-input-icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                            </span>
                            <input
                                type="text"
                                id="verifCodeInput"
                                name="code"
                                class="verif-input"
                                placeholder="Contoh: 012/PNJ/AKD/2026"
                                value="<?= e($searchCode) ?>"
                                autocomplete="off"
                            >
                        </div>

                        <div class="verif-field-error" id="verifEmptyError" style="<?= $emptyError ? '' : 'display: none;' ?>">
                            Masukkan nomor dokumen atau pilih salah satu contoh uji.
                        </div>

                        <div class="verif-field-hint">Gunakan nomor yang tercantum pada dokumen, bukan nomor pengajuan.</div>
                    </div>

                    <!-- Panel Opsional Unggah Berkas PDF -->
                    <div class="verif-upload-panel" id="verifUploadPanel" style="<?= $activeTab === 'upload' ? '' : 'display: none;' ?>">
                        <label for="verifFileInput" class="verif-field-label" style="font-size: 13.5px;">Unggah Berkas PDF (Opsional — cek keutuhan SHA-256)</label>
                        <input type="file" id="verifFileInput" name="document_file" accept=".pdf,application/pdf">
                    </div>

                    <div class="verif-actions-row">
                        <?php if ($searched): ?>
                            <a href="<?= base_url('/verifikasi') ?>" class="btn-signet btn-signet-terang">Periksa Dokumen Lain</a>
                        <?php else: ?>
                            <button type="submit" class="btn-signet btn-signet-navy">Verifikasi Dokumen</button>
                            <button type="button" class="btn-signet btn-signet-terang" id="verifClearBtn" style="<?= $searchCode !== '' ? '' : 'display: none;' ?>">Bersihkan</button>
                        <?php endif; ?>

                        <button type="button" class="verif-upload-toggle" id="verifUploadToggle">
                            <?= $activeTab === 'upload' ? 'Sembunyikan unggah PDF' : 'Atau unggah berkas PDF' ?>
                        </button>
                    </div>
                </form>

                <?php if ($searched): ?>
                    <?php if ($isPrototypeValid): ?>
                        <!-- Hasil Simulasi Valid -->
                        <div class="verif-result-card is-valid">
                            <div class="verif-result-head">
                                <span class="verif-result-icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="verif-result-title">Dokumen terverifikasi</h3>
                                    <p class="verif-result-subtitle">Nomor dokumen ini cocok dengan catatan SIGNET pada simulasi.</p>
                                </div>
                            </div>
                            <div class="verif-result-meta">
                                <div class="verif-meta-item">
                                    <span class="verif-meta-label">Nomor dokumen</span>
                                    <span class="verif-meta-value"><?= e($searchCode) ?></span>
                                </div>
                                <div class="verif-meta-item">
                                    <span class="verif-meta-label">Jenis dokumen</span>
                                    <span class="verif-meta-value">Surat akademik (contoh)</span>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($isValidStatus && $document !== null): ?>
                        <!-- Hasil Dokumen Asli dari Database -->
                        <div class="verif-result-card is-valid">
                            <div class="verif-result-head">
                                <span class="verif-result-icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="verif-result-title">Dokumen asli</h3>
                                    <p class="verif-result-subtitle">Dokumen tercatat dan telah ditandatangani secara resmi di sistem SIGNET.</p>
                                </div>
                            </div>

                            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                <?php if ($isFileVerified): ?>
                                    <span class="verif-badge-pill">Berkas selesai diperiksa</span>
                                <?php endif; ?>
                                <?php if ($statusType === 'valid_self_sign'): ?>
                                    <span class="verif-badge-pill">Tanda Tangan Mandiri</span>
                                <?php elseif ($statusType === 'valid_lecturer'): ?>
                                    <span class="verif-badge-pill">Tanda tangan dosen</span>
                                <?php endif; ?>
                            </div>

                            <div class="verif-result-meta">
                                <div class="verif-meta-item">
                                    <span class="verif-meta-label">Nomor dokumen</span>
                                    <span class="verif-meta-value"><?= e($displayDocNumber) ?></span>
                                </div>
                                <div class="verif-meta-item">
                                    <span class="verif-meta-label">Jenis dokumen</span>
                                    <span class="verif-meta-value"><?= e($displayDocType) ?></span>
                                </div>
                                <?php foreach ($verificationSteps as $step): ?>
                                    <?php $stepActorName = $resolveStepActorName($step); ?>
                                    <?php if ($stepActorName !== ''): ?>
                                        <div class="verif-meta-item">
                                            <span class="verif-meta-label"><?= e($step['role_label'] ?? 'Pemeriksa / Penanda Tangan') ?></span>
                                            <span class="verif-meta-value"><?= e($stepActorName) ?></span>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <?php if (empty($verificationSteps) && !empty($signatures)): ?>
                                    <?php foreach ($signatures as $sig): ?>
                                        <?php if (!empty($sig['signer_name'])): ?>
                                            <div class="verif-meta-item">
                                                <span class="verif-meta-label">Penanda Tangan</span>
                                                <span class="verif-meta-value"><?= e($sig['signer_name']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php elseif ($statusType === 'tampered'): ?>
                        <!-- Berkas PDF Dimodifikasi -->
                        <div class="verif-result-card is-invalid">
                            <div class="verif-result-head">
                                <span class="verif-result-icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                                        <line x1="12" y1="8" x2="12" y2="12"></line>
                                        <circle cx="12" cy="16" r="1"></circle>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="verif-result-title">Isi berkas berbeda</h3>
                                    <p class="verif-result-subtitle">Berkas PDF yang diunggah tidak cocok dengan hash dokumen asli di SIGNET.</p>
                                </div>
                            </div>
                            <?php if (!empty($verificationSteps) || !empty($signatures)): ?>
                                <div class="verif-result-meta" style="border-color: #991B1B;">
                                    <?php foreach ($verificationSteps as $step): ?>
                                        <?php $stepActorName = $resolveStepActorName($step); ?>
                                        <?php if ($stepActorName !== ''): ?>
                                            <div class="verif-meta-item">
                                                <span class="verif-meta-label"><?= e($step['role_label'] ?? 'Penanda Tangan Asli') ?></span>
                                                <span class="verif-meta-value"><?= e($stepActorName) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($statusType === 'unverifiable_integrity'): ?>
                        <div class="verif-result-card is-warning">
                            <div class="verif-result-head">
                                <span class="verif-result-icon" aria-hidden="true">!</span>
                                <div>
                                    <h3 class="verif-result-title">Integritas berkas belum dapat diverifikasi</h3>
                                    <p class="verif-result-subtitle">Dokumen tercatat di sistem, namun berkas referensi fisik/hash SHA-256 tidak tersedia.</p>
                                </div>
                            </div>
                        </div>
                    <?php elseif (in_array($statusType, ['in_progress', 'rejected', 'withdrawn'], true)): ?>
                        <div class="verif-result-card is-warning">
                            <div class="verif-result-head">
                                <span class="verif-result-icon" aria-hidden="true">!</span>
                                <div>
                                    <h3 class="verif-result-title">
                                        <?= $statusType === 'in_progress' ? 'Dokumen masih dalam proses' : ($statusType === 'rejected' ? 'Pengajuan ditolak' : 'Pengajuan ditarik') ?>
                                    </h3>
                                    <p class="verif-result-subtitle">Dokumen dengan nomor <?= e($displayDocNumber) ?> belum berstatus selesai ditandatangani.</p>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Dokumen Tidak Ditemukan -->
                        <div class="verif-result-card is-invalid">
                            <div class="verif-result-head">
                                <span class="verif-result-icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                                        <line x1="12" y1="7" x2="12" y2="14"></line>
                                        <circle cx="12" cy="17.5" r="0.8" fill="currentColor"></circle>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="verif-result-title">Dokumen tidak valid atau tidak ditemukan</h3>
                                    <p class="verif-result-subtitle">Nomor tidak cocok dengan catatan SIGNET.</p>
                                </div>
                            </div>
                            <p class="verif-result-subtitle" style="font-weight: 500;">Periksa kembali ejaan, tanda baca, dan spasi pada nomor dokumen, lalu coba lagi.</p>
                            <a href="<?= base_url('/verifikasi') ?>" class="btn-signet btn-signet-terang" style="align-self: flex-start;">Coba Lagi</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Kolom Kanan: Simulasi Prototipe -->
            <aside class="verif-sim-card">
                <div class="landing-eyebrow">SIMULASI PROTOTIPE</div>
                <h2 class="verif-sim-title">Pilih nomor contoh</h2>
                <p class="verif-sim-desc">Pilih salah satu contoh, lalu klik Verifikasi Dokumen untuk melihat hasilnya.</p>

                <button type="button" class="verif-example-btn <?= $searchCode === '012/PNJ/AKD/2026' ? 'is-selected' : '' ?>" data-example-code="012/PNJ/AKD/2026">
                    <span>
                        <span class="verif-example-title" style="display: block;">Contoh dokumen valid</span>
                        <span class="verif-example-code" style="display: block;">012/PNJ/AKD/2026</span>
                    </span>
                    <span class="verif-example-arrow" aria-hidden="true"><?= $searchCode === '012/PNJ/AKD/2026' ? '✓' : '→' ?></span>
                </button>

                <button type="button" class="verif-example-btn <?= $searchCode === '999/PNJ/AKD/2026' ? 'is-selected' : '' ?>" data-example-code="999/PNJ/AKD/2026">
                    <span>
                        <span class="verif-example-title" style="display: block;">Contoh nomor tidak ditemukan</span>
                        <span class="verif-example-code" style="display: block;">999/PNJ/AKD/2026</span>
                    </span>
                    <span class="verif-example-arrow" aria-hidden="true"><?= $searchCode === '999/PNJ/AKD/2026' ? '✓' : '→' ?></span>
                </button>

                <p class="verif-sim-note">Nomor ini hanya untuk pengujian, bukan dokumen asli.</p>
            </aside>
        </div>
    </div>
</section>

<script>
    (function () {
        var form = document.getElementById('verifPublicForm');
        var codeInput = document.getElementById('verifCodeInput');
        var inputWrap = document.getElementById('verifInputWrap');
        var emptyError = document.getElementById('verifEmptyError');
        var clearBtn = document.getElementById('verifClearBtn');
        var uploadToggle = document.getElementById('verifUploadToggle');
        var uploadPanel = document.getElementById('verifUploadPanel');
        var fileInput = document.getElementById('verifFileInput');
        var tabInput = document.getElementById('verifTabInput');
        var exampleBtns = document.querySelectorAll('[data-example-code]');

        if (!form || !codeInput) return;

        function syncInputState() {
            var val = codeInput.value.trim();
            inputWrap.classList.toggle('is-filled', val !== '');
            if (val !== '') {
                inputWrap.classList.remove('is-error');
                if (emptyError) emptyError.style.display = 'none';
            }
            if (clearBtn) {
                clearBtn.style.display = val !== '' ? 'inline-flex' : 'none';
            }
            exampleBtns.forEach(function (btn) {
                var selected = btn.getAttribute('data-example-code') === val;
                btn.classList.toggle('is-selected', selected);
                var arrow = btn.querySelector('.verif-example-arrow');
                if (arrow) arrow.textContent = selected ? '✓' : '→';
            });
        }

        exampleBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                codeInput.value = btn.getAttribute('data-example-code') || '';
                syncInputState();
                codeInput.focus();
            });
        });

        codeInput.addEventListener('input', syncInputState);

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                codeInput.value = '';
                syncInputState();
                codeInput.focus();
            });
        }

        if (uploadToggle && uploadPanel && tabInput) {
            uploadToggle.addEventListener('click', function () {
                var willShow = uploadPanel.style.display === 'none';
                uploadPanel.style.display = willShow ? 'flex' : 'none';
                tabInput.value = willShow ? 'upload' : 'code';
                uploadToggle.textContent = willShow ? 'Sembunyikan unggah PDF' : 'Atau unggah berkas PDF';
            });
        }

        form.addEventListener('submit', function (e) {
            var hasCode = codeInput.value.trim() !== '';
            var hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
            if (!hasCode && !hasFile) {
                e.preventDefault();
                inputWrap.classList.add('is-error');
                if (emptyError) emptyError.style.display = 'block';
                codeInput.focus();
            }
        });
    })();
</script>
