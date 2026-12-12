<?php
$doc = $document;
$isStudent = $mode === 'dari_mahasiswa';
$isAcc = $mode === 'acc';
$mainAction = $isStudent ? 'sign' : ($isAcc ? 'approve' : 'sign');
$mainLabel = $isStudent || !$isAcc ? 'Tanda Tangani' : 'Setujui (ACC)';
$reviewerLabel = match ((string) ($doc['review_scope'] ?? 'prodi')) {
    'jurusan' => 'Admin Jurusan',
    'none' => 'Tanpa pemeriksaan TU',
    'dosen' => 'Dosen',
    default => 'Admin Prodi',
};
$mainIntro = $isAcc
    ? 'Persetujuan Anda tercatat pada halaman verifikasi.'
    : ($isStudent
        ? 'Tanda tangani dokumen yang diajukan langsung oleh mahasiswa.'
        : ((string) ($doc['review_scope'] ?? 'prodi') === 'none'
            ? 'Dokumen ini tidak memerlukan pemeriksaan TU.'
            : 'Dokumen ini sudah diperiksa ' . $reviewerLabel . '.'));
$flowIntro = $isStudent
    ? 'Alur tanda tangan langsung oleh dosen.'
    : ((string) ($doc['review_scope'] ?? 'prodi') === 'none'
        ? 'Pemeriksaan TU tidak diperlukan.'
        : 'Sesuai pengaturan ' . $reviewerLabel);

$meta = (string) ($doc['applicant_meta'] ?? '');
$pieces = preg_split('/\s*[·|]\s*/u', $meta);
$nim = $isStudent ? ($doc['nim'] ?? '') : ($pieces[0] ?? '');
$class = $isStudent ? ($doc['class'] ?? '') : ($pieces[1] ?? '');
$flashSuccess = \App\Helpers\Flash::get('success');
$flashError = \App\Helpers\Flash::get('error');

$statusTone = $isAcc ? 'acc' : ($isStudent ? 'mhs' : 'ttd');
$roleLabel = !empty($doc['role']) ? (string) $doc['role'] : (!empty($doc['reviewer']) ? (string) $doc['reviewer'] : 'Dosen');
$signerName = is_array($user ?? null)
    ? ($user['name'] ?? 'Dosen')
    : (is_object($user ?? null) ? ($user->name ?? 'Dosen') : 'Dosen');
$signerPosition = is_array($user ?? null)
    ? ($user['lecturer_position'] ?? $user['position'] ?? ($doc['role'] ?? ''))
    : (is_object($user ?? null) ? ($user->lecturer_position ?? $user->position ?? ($doc['role'] ?? '')) : ($doc['role'] ?? ''));
$hasPin = is_array($user ?? null) ? !empty($user['pin_hash']) : !empty($user->pin_hash ?? null);
$userForSigCheck = is_array($user ?? null) ? $user : (is_object($user ?? null) ? (array) $user : null);
$hasSignature = isset($hasSignature)
    ? (bool) $hasSignature
    : \App\Controllers\Dosen\ActionController::hasActiveSignatureSpecimen($userForSigCheck);
$canTakeAction = array_key_exists('can_take_action', $doc)
    ? !empty($doc['can_take_action'])
    : (($doc['step_status'] ?? 'pending') === 'pending'
        && !in_array((string) ($doc['raw_status'] ?? $doc['document_status'] ?? ''), ['signed', 'rejected', 'withdrawn'], true));
?>
<div class="dptd-page" data-dptd-mode="<?= e($mode) ?>">

    <?php if ($flashSuccess): ?>
        <div class="dptd-flash is-success" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span><?= e($flashSuccess) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="dptd-flash is-error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><?= e($flashError) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($canTakeAction && !$hasPin): ?>
        <div class="dptd-flash is-error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span>PIN keamanan Anda belum diatur atau telah direset. Silakan buat PIN baru di <a href="<?= e(base_url('/dosen/pengaturan/keamanan-pin')) ?>">Pengaturan &gt; Keamanan PIN</a> sebelum menyetujui atau menandatangani dokumen.</span>
        </div>
    <?php endif; ?>

    <?php if ($canTakeAction && !$isAcc && !$hasSignature): ?>
        <div class="dptd-flash is-error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span>Spesimen tanda tangan Anda belum diatur. Silakan unggah atau gambar spesimen di <a href="<?= e(base_url('/dosen/pengaturan/tanda-tangan')) ?>">Pengaturan &gt; Tanda Tangan Saya</a> sebelum menandatangani dokumen.</span>
        </div>
    <?php endif; ?>

    <!-- Header Halaman Sesuai Frame Figma (Frame 242) -->
    <header class="dptd-heading">
        <div class="dptd-heading-main">
            <h1 class="dptd-title"><?= e($doc['title']) ?></h1>
            <div class="dptd-meta">
                <span class="dptd-code"><?= e($doc['code']) ?></span>
                <span class="dptd-meta-dot">•</span>
                <span class="dptd-meta-date">Diajukan <?= e($doc['submitted_date']) ?></span>
                <span class="dptd-meta-dot">•</span>
                <span class="dptd-status dptd-status--<?= e($statusTone) ?>">
                    <span class="dptd-status-dot" aria-hidden="true"></span>
                    <span><?= e($doc['status']) ?></span>
                </span>
                <span class="dptd-meta-dot">•</span>
                <span class="dptd-role">Sebagai <?= e($roleLabel) ?></span>
            </div>
        </div>
        <div class="dptd-heading-actions">
            <a href="<?= e(base_url($listUrl)) ?>" class="dptd-back">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                <span>Kembali</span>
            </a>
        </div>
    </header>

    <!-- Kartu Berkas & Preview (Frame 168 / Frame 443 di Figma) -->
    <?php
        $versions = $versions ?? [];
        $isPartiallySigned = !empty($isPartiallySigned);
        $dosenVersionOptions = \App\Models\DocumentVersion::buildVersionSelectorOptions($versions, $isPartiallySigned, $doc);
        $dosenActiveVer = (!$isPartiallySigned && !empty($versions)) ? $versions[0] : null;
        $dosenActiveVerNum = (int) ($dosenActiveVer['version_number'] ?? $dosenActiveVer['version_no'] ?? 1);
        $dosenSelectedVal = $isPartiallySigned ? 'current' : (string) $dosenActiveVerNum;
        $dosenActiveRawPath = !empty($dosenActiveVer['file_path']) ? (string) $dosenActiveVer['file_path'] : (string) ($doc['file_path'] ?? '');
        $dosenFileName = $dosenActiveRawPath !== '' ? basename($dosenActiveRawPath) : (($doc['title'] ?? 'dokumen') . '.pdf');
        $resolvedDosenSize = (int) resolve_document_file_size($doc, $dosenActiveVer);
        $dosenFileSizeText = $resolvedDosenSize > 0 ? format_file_size($resolvedDosenSize) : '48 KB';
        $dosenBaseFileUrl = base_url($fileUrl ?? '');
        $dosenDefaultPdfSrc = $dosenBaseFileUrl . '#toolbar=1&navpanes=0';
        $dosenVersionMap = \App\Models\DocumentVersion::buildVersionPreviewMap(
            $dosenVersionOptions,
            $doc,
            static fn(bool $isPartial, int $vNo): string => ($isPartial ? $dosenBaseFileUrl : $dosenBaseFileUrl . '?v=' . $vNo) . '#toolbar=1&navpanes=0',
            static fn(bool $isPartial, int $vNo): string => ($isPartial ? $dosenBaseFileUrl : $dosenBaseFileUrl . '?v=' . $vNo) . '#toolbar=1&navpanes=0',
            $dosenFileName,
            $dosenFileSizeText
        );
    ?>
    <section class="dptd-file-card" aria-label="Pratinjau dokumen">
        <div class="dptd-file-header">
            <div class="dptd-file-info">
                <h2 class="dptd-file-heading">Berkas yang diajukan</h2>
                <div class="dptd-file-name">
                    <svg class="dptd-file-icon" width="14" height="16" viewBox="0 0 14 16" fill="none" aria-hidden="true"><path d="M1.5 1H8.5L12.5 5V14.5C12.5 14.7652 12.3946 15.0196 12.2071 15.2071C12.0196 15.3946 11.7652 15.5 11.5 15.5H1.5C1.23478 15.5 0.98043 15.3946 0.792893 15.2071C0.605357 15.0196 0.5 14.7652 0.5 14.5V2C0.5 1.73478 0.605357 1.48043 0.792893 1.29289C0.98043 1.10536 1.23478 1 1.5 1Z" stroke="currentColor" stroke-width="1.2"/><path d="M8 1V5.5H12.5" stroke="currentColor" stroke-width="1.2"/></svg>
                    <span id="dosenPreviewFileName"><?= e($dosenFileName) ?></span>
                    <small id="dosenPreviewFileSize"><?= e(str_starts_with($dosenFileSizeText, '·') ? $dosenFileSizeText : '· ' . $dosenFileSizeText) ?></small>
                </div>
            </div>
            <?php if (count($dosenVersionOptions) > 1): ?>
                <div class="dptd-version-select-wrap">
                    <select id="dosenDocVersionSelect" class="dptd-version-select" onchange="switchDosenDocVersion(this.value)" aria-label="Pilih versi dokumen">
                        <?php foreach ($dosenVersionOptions as $opt): ?>
                            <?php $optVal = (string) ($opt['value'] ?? $opt['version_number']); ?>
                            <option value="<?= e($optVal) ?>" <?= $optVal === $dosenSelectedVal ? 'selected' : '' ?>>
                                <?= e($opt['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        </div>

        <div class="dptd-preview">
            <iframe id="dosenDocPreviewIframe" class="dptd-pdf-frame" src="<?= e($dosenDefaultPdfSrc) ?>" type="application/pdf" title="Pratinjau PDF <?= e($doc['title']) ?>"></iframe>
        </div>
        <div class="dptd-pdf-mobile-actions">
            <a id="dosenPdfOpenBtn" href="<?= e($dosenDefaultPdfSrc) ?>" target="_blank" rel="noopener noreferrer" class="dptd-btn dptd-btn-outline">Buka PDF</a>
            <a id="dosenPdfDownloadBtn" href="<?= e($dosenDefaultPdfSrc) ?>" download class="dptd-btn dptd-btn-primary">Unduh PDF</a>
        </div>
    </section>

    <?php if (count($dosenVersionOptions) > 1): ?>
        <script>
        const dosenDocVersionMap = <?= json_encode($dosenVersionMap, JSON_UNESCAPED_SLASHES) ?>;
        function switchDosenDocVersion(ver) {
            const meta = dosenDocVersionMap[String(ver)];
            if (!meta) return;
            const iframe = document.getElementById('dosenDocPreviewIframe');
            if (iframe && meta.url) {
                iframe.src = meta.url;
            }
            const openBtn = document.getElementById('dosenPdfOpenBtn');
            if (openBtn && meta.url) {
                openBtn.href = meta.url;
            }
            const downloadBtn = document.getElementById('dosenPdfDownloadBtn');
            if (downloadBtn && meta.url) {
                downloadBtn.href = meta.url;
            }
            const nameEl = document.getElementById('dosenPreviewFileName');
            const sizeEl = document.getElementById('dosenPreviewFileSize');
            if (nameEl && meta.name) nameEl.textContent = meta.name;
            if (sizeEl && meta.size) sizeEl.textContent = meta.size;
        }
        </script>
    <?php endif; ?>

    <!-- Grid 2 Kolom (Frame 443 / 2 Cards di Figma) -->
    <div class="dptd-columns">
        <!-- Kolom Kiri: Informasi Pengajuan (w=600px di Figma) -->
        <section class="dptd-card dptd-info-card">
            <header class="dptd-card-header">
                <h2>Informasi pengajuan</h2>
                <svg class="dptd-card-header-icon" width="18" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </header>
            <dl class="dptd-info-list">
                <div>
                    <dt>Pemohon</dt>
                    <dd><strong><?= e($doc['applicant']) ?></strong></dd>
                </div>
                <div>
                    <dt>NIM</dt>
                    <dd><?= e($nim ?: '—') ?></dd>
                </div>
                <div>
                    <dt>Prodi</dt>
                    <dd><?= e(($doc['prodi_name'] ?? '') ?: '—') ?></dd>
                </div>
                <div>
                    <dt>Kelas &amp; Semester</dt>
                    <dd><?= e($class ?: '—') ?></dd>
                </div>
                <div>
                    <dt>Jenis dokumen</dt>
                    <dd><?= e($doc['document_type'] ?? '') ?></dd>
                </div>
                <div>
                    <dt>Perihal</dt>
                    <dd><?= e(($doc['subject'] ?? '') ?: '—') ?></dd>
                </div>
                <div>
                    <dt>Diajukan</dt>
                    <dd><?= e($doc['submitted_date']) ?></dd>
                </div>
                <?php if (!$isStudent): ?>
                    <div>
                        <dt>Diperiksa Oleh</dt>
                        <dd><?= e($doc['checked_by']) ?><?= !empty($doc['checked_date']) ? ', ' . e($doc['checked_date']) : '' ?></dd>
                    </div>
                    <div>
                        <dt>Catatan Pemeriksaan</dt>
                        <dd class="dptd-check-note"><?= !empty($doc['check_note']) ? '“' . e($doc['check_note']) . '”' : '—' ?></dd>
                    </div>
                <?php endif; ?>
                <div>
                    <dt>Nomor dokumen sah</dt>
                    <dd>
                        <?php if (!empty($doc['letter_number'])): ?>
                            <strong><?= e($doc['letter_number']) ?></strong>
                        <?php else: ?>
                            <span class="dptd-doc-num-badge">Belum diterbitkan (Dibuat otomatis oleh sistem)</span>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>

        <!-- Kolom Kanan: Alur Dokumen (w=486px di Figma) -->
        <section class="dptd-card dptd-flow-card">
            <header class="dptd-card-header dptd-card-header--flow">
                <div>
                    <div class="dptd-flow-title-row">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#064559" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="6" height="6" rx="1"/><rect x="15" y="15" width="6" height="6" rx="1"/><path d="M6 9v6a3 3 0 0 0 3 3h6"/></svg>
                        <h2>Alur dokumen</h2>
                    </div>
                    <p><?= e($flowIntro) ?></p>
                </div>
            </header>
            <ol class="dptd-timeline">
                <?php foreach ($doc['timeline'] as $i => $step): ?>
                    <?php
                        $stepAction = $step['action_type'] ?? '';
                        $isDoneState = $step['state'] === 'done';
                        $isActiveState = $step['state'] === 'active';
                        $isFinishNode = $stepAction === 'done';
                    ?>
                    <li class="is-<?= e($step['state']) ?>">
                        <div class="dptd-timeline-rail">
                            <span class="dptd-step-dot">
                                <?php if ($isDoneState || $isFinishNode): ?>
                                    <svg width="12" height="10" viewBox="0 0 10 8" fill="none" aria-hidden="true"><path d="M1 4.5L3.5 7L9 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <?php elseif ($isActiveState): ?>
                                    <span class="dptd-step-inner-dot"></span>
                                <?php else: ?>
                                    <?= (int) $i ?>
                                <?php endif; ?>
                            </span>
                            <?php if ($i < count($doc['timeline']) - 1): ?>
                                <span class="dptd-timeline-line"></span>
                            <?php endif; ?>
                        </div>
                        <div class="dptd-timeline-body">
                            <div class="dptd-timeline-header">
                                <strong><?= e($step['label']) ?></strong>
                                <?php $isOwnStep = array_key_exists('is_current_user', $step) ? !empty($step['is_current_user']) : $isActiveState; ?>
                                <?php if ($isOwnStep): ?>
                                    <span class="dptd-badge-you">Anda</span>
                                <?php endif; ?>
                            </div>
                            <small><?= e($step['name']) ?></small>
                        </div>
                        <?php if ($stepAction === 'verify_tu'): ?>
                            <span class="dptd-step-chip dptd-step-chip--done">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                <span>Periksa</span>
                            </span>
                        <?php elseif ($stepAction === 'verify' || $stepAction === 'sign'): ?>
                            <?php
                                $chipClass = $isActiveState ? 'dptd-step-chip--active' : ($isDoneState ? 'dptd-step-chip--done' : 'dptd-step-chip--pending');
                                $chipText  = $stepAction === 'verify' ? 'ACC' : 'Tanda Tangan';
                            ?>
                            <span class="dptd-step-chip <?= $chipClass ?>">
                                <?php if ($stepAction === 'verify'): ?>
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                <?php else: ?>
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                <?php endif; ?>
                                <span><?= $chipText ?></span>
                            </span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    </div>

    <!-- Fixed Sticky Bottom Action Bar (Frame Aside di Figma) -->
    <?php if ($canTakeAction): ?>
        <footer class="dptd-actionbar">
            <div class="dptd-actionbar-left">
                <?php if ($isStudent): ?>
                    <button type="button" class="dptd-btn dptd-btn--outline-forward dptd-secondary" data-open-modal="forward">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 10 20 15 15 20"/><path d="M4 4v7a4 4 0 0 0 4 4h12"/></svg>
                        <span>Alihkan ke TU</span>
                    </button>
                <?php endif; ?>
            </div>
            <div class="dptd-actionbar-right">
                <button type="button" class="dptd-btn dptd-btn--danger dptd-danger" data-open-modal="reject">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    <span>Tolak</span>
                </button>
                <button type="button" class="dptd-btn dptd-btn--primary dptd-primary" data-open-modal="<?= $isAcc ? 'confirm' : 'signature-preview' ?>" data-action="<?= e($mainAction) ?>">
                    <?php if ($isAcc): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    <?php else: ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <?php endif; ?>
                    <span><?= e($mainLabel) ?></span>
                </button>
            </div>
        </footer>
    <?php endif; ?>
</div>

<!-- Konfirmasi untuk persetujuan ACC -->
<div class="dptd-modal" id="dptd-confirm" aria-hidden="true">
    <section class="dptd-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-confirm-title">
        <div class="dptd-dialog-header">
            <h2 id="dptd-confirm-title">Konfirmasi <?= $isAcc ? 'Persetujuan' : 'Tanda Tangan' ?></h2>
            <button type="button" class="dptd-x" data-close-modal aria-label="Tutup">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <p>Pastikan pratinjau dokumen di halaman ini sudah benar. Setelah konfirmasi, Anda akan diminta memasukkan PIN keamanan.</p>
        <div class="dptd-modal-actions">
            <a class="dptd-btn dptd-btn--outline" href="<?= e(base_url($fileUrl ?? '')) ?>" target="_blank" rel="noopener">Buka pratinjau PDF</a>
            <button type="button" class="dptd-btn dptd-btn--primary" id="dptd-confirm-action">
                Lanjut ke PIN
            </button>
        </div>
    </section>
</div>

<?php if (!$isAcc): ?>
<div class="dptd-modal" id="dptd-signature-preview" aria-hidden="true">
    <section class="dptd-dialog dptd-signature-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-signature-preview-title">
        <div class="dptd-dialog-header">
            <h2 id="dptd-signature-preview-title">Pratinjau Hasil Tanda Tangan</h2>
            <button type="button" class="dptd-x" data-close-modal aria-label="Tutup">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <p>Periksa posisi tanda tangan pada dokumen. Jika sudah sesuai, konfirmasi untuk melanjutkan ke PIN.</p>
        <div class="dptd-signature-preview-frame">
            <iframe id="dptd-signature-preview-frame" title="Pratinjau dokumen setelah tanda tangan dibubuhkan" data-src="<?= e(base_url(($fileUrl ?? '') . '?signature_preview=1')) ?>"></iframe>
        </div>
        <p class="dptd-signature-preview-status" id="dptd-signature-preview-status" role="status">Pratinjau belum dimuat.</p>
        <div class="dptd-modal-actions">
            <button type="button" class="dptd-btn dptd-btn--pin-cancel" data-close-modal>Batal</button>
            <button type="button" class="dptd-btn dptd-btn--primary" id="dptd-signature-preview-confirm" disabled>
                Konfirmasi, lanjut ke PIN
            </button>
        </div>
    </section>
</div>
<?php endif; ?>

<!-- Modal 1: PIN Tanda Tangan / Persetujuan (MODAL PIN & MODAL ACC di Figma) -->
<div class="dptd-modal" id="dptd-pin" aria-hidden="true">
    <section class="dptd-dialog dptd-pin-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-pin-title">
        <div class="dptd-dialog-header">
            <h2 id="dptd-pin-title">Konfirmasi <?= $isAcc ? 'Persetujuan' : 'PIN Tanda Tangan' ?></h2>
            <button type="button" class="dptd-x" data-close-modal aria-label="Tutup">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="dptd-modal-doc-summary">
            <div class="dptd-modal-pdf-thumb" aria-hidden="true">
                <span class="dptd-modal-pdf-bar"></span>
                <svg width="14" height="16" viewBox="0 0 14 16" fill="none"><path d="M2 1H8.5L12 4.5V14C12 14.5523 11.5523 15 11 15H2C1.44772 15 1 14.5523 1 14V2C1 1.44772 1.44772 1 2 1Z" stroke="#EF4444" stroke-width="1.3"/></svg>
                <span class="dptd-modal-pdf-line dptd-modal-pdf-line--lg"></span>
                <span class="dptd-modal-pdf-line dptd-modal-pdf-line--sm"></span>
            </div>
            <div class="dptd-modal-doc-text">
                <strong><?= e($doc['title']) ?></strong>
                <div class="dptd-modal-doc-meta-row">
                    <span class="dptd-modal-doc-code"><?= e($doc['code']) ?></span>
                    <span class="dptd-modal-doc-role">Sebagai <?= e($roleLabel) ?></span>
                </div>
            </div>
        </div>

        <p class="dptd-signer-note">
            Anda <?= $isAcc ? 'menyetujui' : 'menandatangani' ?> sebagai <strong><?= e($signerName) ?></strong><?= $signerPosition ? ', ' . e($signerPosition) : '' ?>.
        </p>

        <?php if (!$hasPin): ?>
            <div class="dptd-flash is-error" role="alert">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>PIN Anda belum diatur atau telah direset. Silakan buat PIN 6 digit baru terlebih dahulu di halaman Keamanan PIN.</span>
            </div>
            <div class="dptd-modal-actions">
                <button type="button" class="dptd-btn dptd-btn--pin-cancel" data-close-modal>Batal</button>
                <a href="<?= e(base_url('/dosen/pengaturan/keamanan-pin')) ?>" class="dptd-btn dptd-btn--primary">Atur PIN Baru</a>
            </div>
        <?php else: ?>
        <form class="dptd-pin-form" method="post" action="<?= e(base_url('/dosen/perlu-tindakan/' . str_replace('_', '-', $mode) . '/' . (int) $doc['id'] . '/tindakan')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= e($mainAction) ?>">

            <label class="dptd-pin-label">Masukkan 6-Digit PIN Anda</label>
            <div class="dptd-pin-row" role="group" aria-label="PIN enam angka">
                <?php for ($i = 0; $i < 6; $i++): ?>
                    <input class="dptd-pin" type="password" inputmode="numeric" maxlength="1" aria-label="Angka PIN <?= $i + 1 ?>" autocomplete="one-time-code">
                <?php endfor; ?>
            </div>
            <input type="hidden" name="pin" id="dptd-pin-value">
            <div class="dptd-form-error" hidden>PIN salah. Coba lagi.</div>

            <div class="dptd-forgot-wrap">
                <a href="<?= e(base_url('/dosen/pengaturan/keamanan-pin')) ?>" class="dptd-forgot">Lupa PIN?</a>
            </div>

            <div class="dptd-modal-actions">
                <button type="button" class="dptd-btn dptd-btn--pin-cancel" data-close-modal>Batal</button>
                <button type="button" class="dptd-btn dptd-btn--primary dptd-btn--pin-submit" id="dptd-pin-submit">
                    <?php if ($isAcc): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>
                    <?php else: ?>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <?php endif; ?>
                    <span><?= e($mainLabel) ?></span>
                </button>
            </div>
        </form>
        <?php endif; ?>
    </section>
</div>

<!-- Modal 2: Sukses (MODAL PIN State Sukses di Figma) -->
<div class="dptd-modal" id="dptd-success" aria-hidden="true">
    <section class="dptd-dialog dptd-success-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-success-title">
        <div class="dptd-success-mark" aria-hidden="true">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <h2 id="dptd-success-title">Dokumen berhasil <?= $isAcc ? 'disetujui' : 'ditandatangani' ?></h2>
        <p id="dptd-success-desc"><?= e($doc['title']) ?> diteruskan ke langkah berikutnya.</p>
        <div class="dptd-success-meta">
            <span><?= e($doc['code']) ?> · <?= e($doc['submitted_date']) ?></span>
        </div>
        <div class="dptd-modal-actions">
            <button type="button" class="dptd-btn dptd-btn--outline dptd-secondary" id="dptd-view-detail">Lihat detail</button>
            <a href="<?= e(base_url($listUrl)) ?>" class="dptd-btn dptd-btn--primary dptd-primary" id="dptd-finish">Kembali ke Daftar</a>
        </div>
    </section>
</div>

<!-- Modal 3: Tolak Dokumen (MODAL TOLAK di Figma) -->
<div class="dptd-modal" id="dptd-reject" aria-hidden="true">
    <section class="dptd-dialog dptd-reject-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-reject-title">
        <div class="dptd-dialog-header">
            <h2 id="dptd-reject-title">Tolak dokumen</h2>
            <button type="button" class="dptd-x" data-close-modal aria-label="Tutup">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form method="post" action="<?= e(base_url('/dosen/perlu-tindakan/' . str_replace('_', '-', $mode) . '/' . (int) $doc['id'] . '/tindakan')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reject">

            <div class="dptd-decision-options" style="display:flex;gap:10px;margin-bottom:14px;">
                <div class="dptd-decision-option" style="flex:1;display:flex;align-items:flex-start;gap:8px;padding:10px 12px;border:1px solid #fecaca;border-radius:8px;background:#fef2f2;">
                    <span>
                        <strong style="display:block;font-size:13px;color:#991b1b;">Tolak Permanen</strong>
                        <small style="color:#b91c1c;font-size:12px;">Pengajuan akan dihentikan secara permanen dan final tanpa opsi unggah ulang.</small>
                    </span>
                </div>
            </div>

            <div class="dptd-quick-header">PILIH CEPAT</div>
            <div class="dptd-quick-options">
                <?php foreach (['Data tidak sesuai', 'Perlu perbaikan format', 'Salah penandatangan', 'Lainnya'] as $reason): ?>
                    <button type="button" class="dptd-quick-option"><?= e($reason) ?></button>
                <?php endforeach; ?>
            </div>

            <label for="dptd-reason" class="dptd-form-label">Alasan <b>*</b></label>
            <textarea id="dptd-reason" name="reason" rows="3" required placeholder="Tuliskan alasan penolakan..."></textarea>

            <div class="dptd-modal-actions dptd-modal-actions--bordered">
                <button type="button" class="dptd-btn dptd-btn--ghost" data-close-modal>Batal</button>
                <button type="submit" class="dptd-btn dptd-btn--danger-solid">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <span>Tolak Dokumen</span>
                </button>
            </div>
        </form>
    </section>
</div>

<!-- Modal 4: Alihkan ke TU (MODAL ALIHKAN KE TU di Figma) -->
<div class="dptd-modal" id="dptd-forward" aria-hidden="true">
    <section class="dptd-dialog dptd-forward-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-forward-title">
        <div class="dptd-dialog-header">
            <h2 id="dptd-forward-title">Alihkan ke TU</h2>
            <button type="button" class="dptd-x" data-close-modal aria-label="Tutup">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form method="post" action="<?= e(base_url('/dosen/perlu-tindakan/' . str_replace('_', '-', $mode) . '/' . (int) $doc['id'] . '/tindakan')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="forward">

            <div class="dptd-quick-header">PILIH CEPAT</div>
            <div class="dptd-quick-options">
                <?php foreach (['Memerlukan tanda tangan pejabat', 'Memerlukan cap institusi', 'Bukan wewenang dosen', 'Lainnya'] as $reason): ?>
                    <button type="button" class="dptd-quick-option"><?= e($reason) ?></button>
                <?php endforeach; ?>
            </div>

            <label for="dptd-note" class="dptd-form-label">Catatan <b>*</b></label>
            <textarea id="dptd-note" name="note" rows="3" required placeholder="Contoh: Logbook ini perlu disahkan Kaprodi."></textarea>

            <div class="dptd-modal-info dptd-modal-info--info">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <span>Dokumen dikirim ke <?= e(!empty($doc['prodi_name']) ? 'Staff TU Program Studi ' . $doc['prodi_name'] : 'Staff TU') ?> dan diproses sesuai alur surat resmi. Mahasiswa diberi tahu.</span>
            </div>

            <div class="dptd-modal-actions dptd-modal-actions--bordered">
                <button type="button" class="dptd-btn dptd-btn--ghost" data-close-modal>Batal</button>
                <button type="submit" class="dptd-btn dptd-btn--primary dptd-btn--modal-submit">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 10 20 15 15 20"/><path d="M4 4v7a4 4 0 0 0 4 4h12"/></svg>
                    <span>Alihkan</span>
                </button>
            </div>
        </form>
    </section>
</div>

<!-- Modal 5: Periksa Alur Dokumen -->
<div class="dptd-modal" id="dptd-flow" aria-hidden="true">
    <section class="dptd-dialog dptd-flow-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-flow-title">
        <div class="dptd-dialog-header">
            <h2 id="dptd-flow-title">Periksa alur dokumen</h2>
            <button type="button" class="dptd-x" data-close-modal aria-label="Tutup">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <p class="dptd-modal-subtitle"><?= e($doc['title']) ?> · <?= e($doc['code']) ?></p>

        <ol class="dptd-timeline dptd-modal-timeline">
            <?php foreach ($doc['timeline'] as $i => $step): ?>
                <li class="is-<?= e($step['state']) ?>">
                    <div class="dptd-timeline-rail">
                        <span class="dptd-step-dot">
                            <?php if ($step['state'] === 'done' || ($step['action_type'] ?? '') === 'done'): ?>
                                <svg width="12" height="10" viewBox="0 0 10 8" fill="none" aria-hidden="true"><path d="M1 4.5L3.5 7L9 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <?php elseif ($step['state'] === 'active'): ?>
                                <span class="dptd-step-inner-dot"></span>
                            <?php else: ?>
                                <?= (int) $i ?>
                            <?php endif; ?>
                        </span>
                        <?php if ($i < count($doc['timeline']) - 1): ?>
                            <span class="dptd-timeline-line"></span>
                        <?php endif; ?>
                    </div>
                    <div class="dptd-timeline-body">
                        <div class="dptd-timeline-header">
                            <strong><?= e($step['label']) ?></strong>
                            <?php $isOwnModalStep = array_key_exists('is_current_user', $step) ? !empty($step['is_current_user']) : ($step['state'] === 'active'); ?>
                            <?php if ($isOwnModalStep): ?>
                                <span class="dptd-badge-you">Anda</span>
                            <?php endif; ?>
                        </div>
                        <small><?= e($step['name']) ?></small>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>

        <div class="dptd-modal-actions">
            <button type="button" class="dptd-btn dptd-btn--primary dptd-primary" data-close-modal>Tutup</button>
        </div>
    </section>
</div>

<script src="<?= asset('js/dosen-perlu-tindakan-detail.js') ?>?v=<?= time() ?>"></script>
