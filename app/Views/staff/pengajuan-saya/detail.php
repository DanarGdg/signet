<?php
/**
 * Detail Pengajuan (staff). Satu view untuk semua status.
 *
 * Data dari controller:
 * @var array $submission  status, title, code, submitted_label, file, template, jenis, atas_nama,
 *                         diajukan_oleh, nomor_sah, active (name, action), rejected (by, date, reason),
 *                         withdrawn (by, date, reason), steps, final (label, sub, state, date), list_url
 */
$submission     = $submission ?? [];
$isCreator      = (bool) ($submission['is_creator'] ?? true);
$status         = $submission['status'] ?? 'dalam_proses';
$isDalamProses  = $status === 'dalam_proses';
$isPerluRevisi  = $status === 'perlu_revisi';
$isDitolak      = $status === 'ditolak';
$isSelesai      = $status === 'selesai';
$isDitarik      = $status === 'ditarik';
$hasBody        = $isDalamProses || $isPerluRevisi || $isDitolak || $isSelesai || $isDitarik;
$isVerify       = ($submission['active']['action'] ?? 'sign') === 'verify';
$backUrl        = base_url($submission['list_url'] ?? '/staff/pengajuan-saya/dalam-proses');
$ajukanUlangUrl = base_url('/staff/submissions/create?from=' . (int) ($submission['id'] ?? 0));

// Badge status
$badge = match ($status) {
    'dalam_proses' => $isVerify
        ? ['label' => 'Menunggu Verifikasi', 'tone' => 'verify']
        : ['label' => 'Menunggu TTD', 'tone' => 'warn'],
    'perlu_revisi' => ['label' => 'Perlu Revisi', 'tone' => 'warn'],
    'ditolak'      => ['label' => 'Ditolak Permanen', 'tone' => 'danger'],
    'selesai'      => ['label' => 'Selesai', 'tone' => 'success'],
    'ditarik'      => ['label' => 'Ditarik', 'tone' => 'muted'],
    default        => ['label' => 'Tidak diketahui', 'tone' => 'muted'],
};

// Baris alur: semua langkah + satu langkah penutup "Selesai & Terbit"
$timelineRows = $submission['steps'] ?? [];
if (!empty($submission['final'])) {
    $timelineRows[] = [
        'label'    => $submission['final']['label'],
        'sub'      => $submission['final']['sub'],
        'state'    => $submission['final']['state'] ?? 'pending',
        'chip'     => null,
        'date'     => $submission['final']['date'] ?? null,
        'is_final' => true,
    ];
}
?>

<div class="spd-page">

    <!-- Header -->
    <div class="spd-header">
        <div class="spd-header-main">
            <h1 class="spd-title"><?= e($submission['title'] ?? '') ?></h1>
            <div class="spd-meta">
                <span class="spd-code"><?= e($submission['code'] ?? '') ?></span>
                <span class="spd-meta-dot">•</span>
                <span class="spd-meta-text">Diajukan <?= e($submission['submitted_label'] ?? '-') ?></span>
                <span class="spd-meta-dot">•</span>
                <span class="spd-badge spd-badge--<?= e($badge['tone']) ?>">
                    <?php if ($badge['tone'] === 'success'): ?>
                        <svg width="12" height="10" viewBox="0 0 10 8" fill="none" aria-hidden="true"><path d="M1 4.5L3.5 7L9 1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <?php else: ?>
                        <span class="spd-dot spd-dot--<?= e($badge['tone']) ?>"></span>
                    <?php endif; ?>
                    <span><?= e($badge['label']) ?></span>
                </span>
            </div>
        </div>

        <div class="spd-actions">
            <a href="<?= $backUrl ?>" class="spd-btn spd-btn--outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                <span>Kembali</span>
            </a>

            <?php if ($isDalamProses): ?>
                <?php if ($isCreator): ?>
                    <!-- Membuka modal "Tarik pengajuan" (lihat di bawah). Form-nya ada di dalam modal. -->
                    <button type="button" class="spd-btn spd-btn--danger" onclick="openModal('modal-tarik-pengajuan')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/></svg>
                        <span>Tarik Pengajuan</span>
                    </button>
                <?php endif; ?>

                <!-- Hubungkan ke unduhan berkas -->
                <a href="<?= base_url('/documents/download/' . (int) ($submission['id'] ?? 0)) ?>" class="spd-btn spd-btn--primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span><?= $isCreator ? 'Unduh Berkas Saya' : 'Unduh Berkas' ?></span>
                </a>
            <?php elseif ($isPerluRevisi && $isCreator): ?>
                <button type="button" class="spd-btn spd-btn--primary" onclick="openModal('modal-revisi-pengajuan')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 17.929H6c-1.105 0-2-.895-2-2V7c0-1.105.895-2 2-2h12c1.105 0 2 .895 2 2v8.929c0 1.105-.895 2-2 2h-2"/><path d="M12 15V3M8 7l4-4 4 4"/></svg>
                    <span>Unggah Perbaikan &amp; Teruskan Ulang</span>
                </button>
            <?php elseif ($isSelesai): ?>
                <!-- Verifikasi: menuju halaman Verifikasi Dokumen yang sudah ada -->
                <a href="<?= base_url('/verification?code=' . urlencode((string) ($submission['code'] ?? ''))) ?>" class="spd-btn spd-btn--outline-teal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                    <span>Verifikasi</span>
                </a>

                <!-- Hubungkan ke unduhan dokumen final -->
                <a href="<?= base_url('/documents/download/' . (int) ($submission['id'] ?? 0)) ?>" class="spd-btn spd-btn--primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Unduh Dokumen Sah</span>
                </a>
            <?php elseif ($isDitarik && $isCreator): ?>
                <a href="<?= $ajukanUlangUrl ?>" class="spd-btn spd-btn--primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 17.929H6c-1.105 0-2-.895-2-2V7c0-1.105.895-2 2-2h12c1.105 0 2 .895 2 2v8.929c0 1.105-.895 2-2 2h-2"/><path d="M12 15V3M8 7l4-4 4 4"/></svg>
                    <span>Ajukan Ulang</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($hasBody): ?>

        <!-- Berkas yang diajukan -->
        <?php
            $spdDocId = (int) ($submission['id'] ?? 0);
            $spdVersions = $versions ?? [];
            $spdIsPartiallySigned = !empty($isPartiallySigned);
            $spdDocData = [
                'id'         => $spdDocId,
                'raw_status' => $submission['raw_status'] ?? '',
                'status'     => $submission['status'] ?? '',
                'file_path'  => $submission['file']['path'] ?? '',
            ];
            $spdVersionOptions = \App\Models\DocumentVersion::buildVersionSelectorOptions($spdVersions, $spdIsPartiallySigned, $spdDocData);
            $spdSelectedVal = $spdIsPartiallySigned
                ? 'current'
                : (string) ((int) ($spdVersions[0]['version_number'] ?? $spdVersions[0]['version_no'] ?? 1));
            $spdVersionMap = [];
            foreach ($spdVersionOptions as $opt) {
                $valKey = (string) ($opt['value'] ?? $opt['version_number']);
                $isCurrentPartial = !empty($opt['is_partial_current']);
                $vNo = (int) ($opt['version_number'] ?? 0);
                $vPath = (string) ($opt['file_path'] ?? '');
                $vFileName = $vPath !== '' ? basename($vPath) : (string) ($submission['file']['name'] ?? 'dokumen.pdf');
                $vSize = (int) ($opt['file_size'] ?? 0);
                $vSizeText = $vSize > 0 ? format_file_size($vSize) : (string) ($submission['file']['size'] ?? '0 KB');
                $spdVersionMap[$valKey] = [
                    'url'          => $isCurrentPartial
                        ? base_url('/documents/preview/' . $spdDocId) . '#toolbar=1&navpanes=0'
                        : base_url('/documents/preview/' . $spdDocId . '?v=' . $vNo) . '#toolbar=1&navpanes=0',
                    'open_url'     => $isCurrentPartial
                        ? base_url('/documents/preview/' . $spdDocId)
                        : base_url('/documents/preview/' . $spdDocId . '?v=' . $vNo),
                    'download_url' => $isCurrentPartial
                        ? base_url('/documents/download/' . $spdDocId)
                        : base_url('/documents/download/' . $spdDocId . '?v=' . $vNo),
                    'info'         => $vFileName . ' · ' . $vSizeText,
                ];
            }
        ?>
        <div class="spd-card">
            <div class="spd-card-header" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                <h2 class="spd-card-title">Berkas yang diajukan</h2>
                <?php if (count($spdVersionOptions) > 1): ?>
                    <div class="spd-version-select-wrap" style="display: inline-flex; align-items: center; gap: 8px;">
                        <select id="spdDocVersionSelect" class="staff-version-select" onchange="switchSpdDocVersion(this.value)" aria-label="Pilih versi dokumen" style="padding: 6px 10px; font-size: 13px; font-weight: 600; color: #1E293B; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 6px; cursor: pointer;">
                            <?php foreach ($spdVersionOptions as $opt): ?>
                                <?php $optVal = (string) ($opt['value'] ?? $opt['version_number']); ?>
                                <option value="<?= e($optVal) ?>" <?= $optVal === $spdSelectedVal ? 'selected' : '' ?>>
                                    <?= e($opt['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </div>

            <div class="spd-file-meta">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <span id="spdPreviewFileInfo"><?= e($submission['file']['name']) ?> · <?= e($submission['file']['size']) ?></span>
            </div>

            <div class="spd-preview" id="spdPreviewWrap">
                <iframe id="spdPreviewFrame" class="spd-preview-frame" src="<?= base_url('/documents/preview/' . $spdDocId) ?>#toolbar=1&navpanes=0" title="Pratinjau berkas"></iframe>
            </div>
            <div class="spd-preview-actions">
                <a id="spdOpenPdfBtn" href="<?= base_url('/documents/preview/' . $spdDocId) ?>" target="_blank" rel="noopener noreferrer" class="spd-btn spd-btn--outline spd-btn-sm">
                    Buka PDF
                </a>
                <a id="spdDownloadPdfBtn" href="<?= base_url('/documents/download/' . $spdDocId) ?>" class="spd-btn spd-btn--outline spd-btn-sm">
                    Unduh
                </a>
            </div>
            <?php if (count($spdVersionOptions) > 1): ?>
            <script>
            const spdDocVersionMap = <?= json_encode($spdVersionMap, JSON_UNESCAPED_SLASHES) ?>;
            function switchSpdDocVersion(ver) {
                const meta = spdDocVersionMap[String(ver)];
                if (!meta) return;
                const iframe = document.getElementById('spdPreviewFrame');
                if (iframe && meta.url) iframe.src = meta.url;
                const openBtn = document.getElementById('spdOpenPdfBtn');
                if (openBtn && meta.open_url) openBtn.href = meta.open_url;
                const downloadBtn = document.getElementById('spdDownloadPdfBtn');
                if (downloadBtn && meta.download_url) downloadBtn.href = meta.download_url;
                const infoEl = document.getElementById('spdPreviewFileInfo');
                if (infoEl && meta.info) infoEl.textContent = meta.info;
            }
            </script>
            <?php endif; ?>

            <div class="spd-toolbar">
                <div class="spd-legend">
                    <span class="spd-legend-box"></span>
                    <span>Bagian yang akan ditandatangani</span>
                </div>
                <div class="spd-legend">
                    <span class="spd-legend-sys">{}</span>
                    <span>Diisi Sistem</span>
                </div>
                <div class="spd-pager">
                    <span>Halaman 1 dari 1</span>
                    <div class="spd-zoom" aria-label="Kontrol zoom pratinjau PDF">
                        <button type="button" id="spdZoomOut" class="spd-zoom-btn" aria-label="Perkecil zoom">−</button>
                        <span id="spdZoomLabel">100%</span>
                        <button type="button" id="spdZoomIn" class="spd-zoom-btn" aria-label="Perbesar zoom">+</button>
                    </div>
                </div>
            </div>
            <script src="<?= e(asset('js/staff-pengajuan-detail.js')) ?>"></script>
        </div>

        <!-- Catatan revisi (perlu_revisi) atau Alasan penolakan permanen (ditolak) -->
        <?php if ($isPerluRevisi || $isDitolak): ?>
            <div class="spd-reason<?= $isPerluRevisi ? ' spd-reason--warn' : '' ?>">
                <img src="<?= asset('assets/icons/icon_bell_alert_red.svg') ?>" alt="" class="spd-reason-icon">
                <div class="spd-reason-body">
                    <div class="spd-reason-title"><?= $isPerluRevisi ? 'Catatan Revisi Dokumen' : 'Alasan Penolakan Permanen' ?></div>
                    <div class="spd-reason-text"><?= e($submission['rejected']['reason']) ?></div>
                    <div class="spd-reason-meta">
                        <img src="<?= asset('assets/icons/icon_user_red.svg') ?>" alt="" class="spd-reason-meta-icon">
                        <span><?= ($isPerluRevisi ? 'Diminta revisi oleh ' : 'Ditolak oleh ') . e($submission['rejected']['by']) ?> · <?= e($submission['rejected']['date']) ?></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Pengajuan ditarik (ditarik) -->
        <?php if ($isDitarik): ?>
            <div class="spd-withdrawn">
                <div class="spd-withdrawn-main">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#475569" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="spd-withdrawn-icon"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>
                    <div>
                        <div class="spd-withdrawn-title">Pengajuan ditarik</div>
                        <div class="spd-withdrawn-text">“<?= e($submission['withdrawn']['reason']) ?>”</div>
                        <div class="spd-withdrawn-meta">Ditarik oleh <strong><?= e($submission['withdrawn']['by']) ?></strong></div>
                    </div>
                </div>
                <div class="spd-withdrawn-date"><?= e($submission['withdrawn']['date']) ?></div>
            </div>
        <?php endif; ?>

        <div class="spd-grid">

            <!-- KOLOM KIRI: Informasi pengajuan -->
            <div class="spd-stack">
                <div class="spd-card">
                    <div class="spd-card-header">
                        <h2 class="spd-card-title">Informasi pengajuan</h2>
                        <img src="<?= asset('assets/icons/icon_clipboard_info.svg') ?>" alt="" class="spd-card-icon">
                    </div>

                    <div class="spd-info-list">
                        <div class="spd-info-row">
                            <span class="spd-info-label">Jenis</span>
                            <span class="spd-info-value"><?= e($submission['jenis']) ?></span>
                        </div>
                        <div class="spd-info-row">
                            <span class="spd-info-label">Template</span>
                            <span class="spd-info-value"><?= e($submission['template']) ?></span>
                        </div>
                        <div class="spd-info-row">
                            <span class="spd-info-label">Atas nama</span>
                            <span class="spd-info-value"><?= e($submission['atas_nama']) ?></span>
                        </div>
                        <div class="spd-info-row">
                            <span class="spd-info-label">Diajukan oleh</span>
                            <span class="spd-info-value"><?= e($submission['diajukan_oleh']) ?></span>
                        </div>
                        <div class="spd-info-row">
                            <span class="spd-info-label">Posisi saat ini</span>
                            <?php if ($isPerluRevisi): ?>
                                <span class="spd-badge spd-badge--warn">
                                    <span class="spd-dot spd-dot--warn"></span>
                                    <span><?= e('Perlu revisi dari ' . $submission['rejected']['by']) ?></span>
                                </span>
                            <?php elseif ($isDitolak): ?>
                                <span class="spd-badge spd-badge--danger">
                                    <span class="spd-dot spd-dot--danger"></span>
                                    <span><?= e('Ditolak permanen oleh ' . $submission['rejected']['by']) ?></span>
                                </span>
                            <?php elseif ($isSelesai): ?>
                                <span class="spd-badge spd-badge--success">
                                    <svg width="12" height="10" viewBox="0 0 10 8" fill="none" aria-hidden="true"><path d="M1 4.5L3.5 7L9 1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <span>Selesai &amp; Diterbitkan</span>
                                </span>
                            <?php elseif ($isDitarik): ?>
                                <span class="spd-badge spd-badge--muted">
                                    <span class="spd-dot spd-dot--muted"></span>
                                    <span>Ditarik oleh pengaju</span>
                                </span>
                            <?php else: ?>
                                <span class="spd-badge spd-badge--<?= e($badge['tone']) ?>">
                                    <span class="spd-dot spd-dot--<?= e($badge['tone']) ?>"></span>
                                    <span><?= e($submission['active']['name'] . ' (menunggu ' . ($isVerify ? 'verifikasi' : 'tanda tangan') . ')') ?></span>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="spd-info-row">
                            <span class="spd-info-label">Nomor dokumen sah</span>
                            <?php if (!empty($submission['nomor_sah'])): ?>
                                <span class="spd-info-chip"><?= e($submission['nomor_sah']) ?></span>
                            <?php else: ?>
                                <span class="spd-info-placeholder">Belum diterbitkan (Dibuat otomatis oleh sistem)</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($isPerluRevisi && $isCreator): ?>
                        <div class="spd-card-footer">
                            <button type="button" class="spd-btn spd-btn--primary" onclick="openModal('modal-revisi-pengajuan')">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 17.929H6c-1.105 0-2-.895-2-2V7c0-1.105.895-2 2-2h12c1.105 0 2 .895 2 2v8.929c0 1.105-.895 2-2 2h-2"/><path d="M12 15V3M8 7l4-4 4 4"/></svg>
                                <span>Unggah Perbaikan &amp; Teruskan Ulang</span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- KOLOM KANAN: Alur dokumen -->
            <div class="spd-stack">
                <div class="spd-card">
                    <div class="spd-card-header spd-card-header--block">
                        <h2 class="spd-card-title spd-card-title--sm">Alur dokumen</h2>
                        <p class="spd-card-subtitle"><?= $isSelesai ? 'Semua langkah sudah selesai' : ($isDitarik ? 'Pengajuan berhenti di langkah ini' : 'Sesuai alur pengajuan ini') ?></p>
                    </div>

                    <div class="spd-timeline">
                        <?php foreach ($timelineRows as $i => $step): ?>
                            <?php
                                $n = $i;
                                $state = $step['state'];
                                $isFinal = !empty($step['is_final']);
                                $isPending = $state === 'pending';
                                $isRejected = $state === 'rejected';
                                $isStopped = $state === 'stopped' && !$isFinal;
                            ?>
                            <div class="spd-step<?= ($isDitarik && $isFinal) ? ' spd-step--dimmed' : '' ?>">
                                <div class="spd-step-main">
                                    <?php if ($isFinal): ?>
                                        <?php if ($state === 'done'): ?>
                                            <div class="spd-circle spd-circle--done">✓</div>
                                        <?php else: ?>
                                            <div class="spd-circle spd-circle--final-stopped">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                            </div>
                                        <?php endif; ?>
                                    <?php elseif ($state === 'done'): ?>
                                        <div class="spd-circle spd-circle--done">✓</div>
                                    <?php elseif ($state === 'active'): ?>
                                        <div class="spd-circle spd-circle--active"><?= $n ?></div>
                                    <?php elseif ($isRejected): ?>
                                        <div class="spd-circle spd-circle--rejected">
                                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><path d="M1.2 12L0 10.8L4.8 6L0 1.2L1.2 0L6 4.8L10.8 0L12 1.2L7.2 6L12 10.8L10.8 12L6 7.2L1.2 12Z" fill="white"/></svg>
                                        </div>
                                    <?php elseif ($isStopped): ?>
                                        <div class="spd-circle spd-circle--stopped">
                                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><path d="M1.2 12L0 10.8L4.8 6L0 1.2L1.2 0L6 4.8L10.8 0L12 1.2L7.2 6L12 10.8L10.8 12L6 7.2L1.2 12Z" fill="#94A3B8"/></svg>
                                        </div>
                                    <?php else: ?>
                                        <div class="spd-circle spd-circle--pending"><?= $n ?></div>
                                    <?php endif; ?>

                                    <div class="spd-step-body">
                                        <div class="spd-step-title-row">
                                            <span class="spd-step-title<?= ($isPending || $isStopped || ($isFinal && $isDitarik)) ? ' spd-step-title--pending' : '' ?><?= ($isRejected && !$isDitarik) ? ' spd-step-title--rejected' : '' ?>"><?= e($step['label']) ?></span>
                                            <?php if ($state === 'active' && !empty($step['chip'])): ?>
                                                <span class="spd-chip spd-chip--active"><?= e($step['chip']) ?></span>
                                            <?php elseif ($isRejected && !$isDitarik): ?>
                                                <span class="spd-chip <?= $isPerluRevisi ? 'spd-chip--active' : 'spd-chip--danger' ?>"><?= $isPerluRevisi ? 'Perlu Revisi' : 'Ditolak' ?></span>
                                            <?php elseif ($isStopped): ?>
                                                <span class="spd-chip spd-chip--stopped">Dihentikan</span>
                                            <?php elseif ($state === 'done' && !empty($step['signed'])): ?>
                                                <span class="spd-chip spd-chip--success">Ditandatangani</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="spd-step-sub<?= ($isPending || $isStopped || ($isFinal && $isDitarik)) ? ' spd-step-sub--pending' : '' ?>"><?= e($step['sub']) ?></div>
                                        <?php if ($state === 'active'): ?>
                                            <div class="spd-step-status"><?= ($step['chip'] ?? '') === 'Verifikasi' ? 'Sedang menunggu verifikasi' : 'Sedang menunggu tanda tangan digital' ?></div>
                                        <?php elseif ($isRejected && !$isDitarik): ?>
                                            <div class="spd-step-status <?= $isPerluRevisi ? '' : 'spd-step-status--danger' ?>"><?= $isPerluRevisi ? 'Dikembalikan untuk revisi dokumen' : 'Ditolak secara permanen' ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if ($state === 'done' && !empty($step['date'])): ?>
                                    <span class="spd-step-date"><?= e($step['date']) ?></span>
                                <?php elseif ($isRejected && !empty($step['date'])): ?>
                                    <span class="spd-step-date spd-step-date--danger"><?= e($step['date']) ?></span>
                                <?php elseif ($isPending && !$isFinal): ?>
                                    <span class="spd-step-wait">Menunggu</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        </div>

    <?php else: ?>
        <div class="spd-card">
            <p class="spd-empty">Tampilan detail untuk status ini belum tersedia.</p>
        </div>
    <?php endif; ?>

</div>

<?php if ($isPerluRevisi && $isCreator): ?>
    <?php $nextVersion = (int) ($submission['next_version'] ?? 2); ?>
    <!-- Modal "Unggah Perbaikan & Teruskan Ulang" (Revisi In-Place) -->
    <div id="modal-revisi-pengajuan" class="modal-overlay">
        <div class="modal-dialog">
            <form method="POST" action="<?= base_url('/staff/pengajuan/' . (int) $submission['id'] . '/revisi') ?>" enctype="multipart/form-data" id="formRevisiPengajuan" novalidate>
                <?= csrf_field() ?>

                <div class="modal-header">
                    <h3 class="modal-title">Unggah Perbaikan &amp; Teruskan Ulang</h3>
                    <button type="button" class="modal-close" onclick="closeModal('modal-revisi-pengajuan')" aria-label="Tutup">&times;</button>
                </div>

                <div class="modal-body">
                    <p class="spd-modal-text">Unggah berkas PDF perbaikan sebagai Versi Berkas baru (v<?= $nextVersion ?>). Kode Pengajuan dan tautan tiket terkait tetap dipertahankan, lalu dokumen diteruskan ulang ke pejabat pemeriksa.</p>

                    <div class="spd-modal-summary">
                        <div class="spd-modal-summary-name"><?= e($submission['title']) ?></div>
                        <div class="spd-modal-summary-code"><?= e($submission['code']) ?></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="berkasRevisi">Berkas PDF Perbaikan <span class="spd-required">*</span></label>
                        <input type="file" id="berkasRevisi" name="revision_file" accept=".pdf,application/pdf" class="form-control" required aria-describedby="berkasRevisiError">
                        <div id="berkasRevisiError" class="form-error" hidden>Wajib memilih berkas PDF perbaikan.</div>
                        <div class="spd-modal-hint">Format PDF, ukuran maksimal 10 MB.</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="catatanRevisi">Catatan Revisi (Opsional)</label>
                        <textarea id="catatanRevisi" name="revision_note" rows="3" class="form-control spd-modal-textarea" placeholder="Tuliskan ringkasan revisi dokumen..."></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="spd-btn-text" onclick="closeModal('modal-revisi-pengajuan')">Batal</button>
                    <button type="submit" class="spd-btn spd-btn--primary">
                        <span>Unggah Perbaikan &amp; Teruskan Ulang</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            var modal = document.getElementById('modal-revisi-pengajuan');
            var form = document.getElementById('formRevisiPengajuan');
            var fileInput = document.getElementById('berkasRevisi');
            var errorEl = document.getElementById('berkasRevisiError');
            if (!modal || !form || !fileInput) return;

            function clearError() {
                fileInput.classList.remove('is-invalid');
                errorEl.hidden = true;
            }

            modal.addEventListener('modal:closed', function () {
                form.reset();
                clearError();
            });

            fileInput.addEventListener('change', function () {
                if (fileInput.files && fileInput.files.length > 0) clearError();
            });

            form.addEventListener('submit', function (event) {
                if (!fileInput.files || fileInput.files.length === 0) {
                    event.preventDefault();
                    fileInput.classList.add('is-invalid');
                    errorEl.hidden = false;
                    fileInput.focus();
                }
            });
        })();
    </script>
<?php endif; ?>

<?php if ($isDalamProses && $isCreator): ?>
    <!-- Modal "Tarik pengajuan". Markup mengikuti components/modal.php; buka/tutup lewat modal.js. -->
    <div id="modal-tarik-pengajuan" class="modal-overlay">
        <div class="modal-dialog">
            <form method="POST" action="<?= base_url('/staff/pengajuan/' . (int) $submission['id'] . '/tarik') ?>" id="formTarikPengajuan" novalidate>
                <?= csrf_field() ?>

                <div class="modal-header">
                    <h3 class="modal-title">Tarik pengajuan</h3>
                    <button type="button" class="modal-close" onclick="closeModal('modal-tarik-pengajuan')" aria-label="Tutup">&times;</button>
                </div>

                <div class="modal-body">
                    <?php if (empty($submission['signed_by'])): ?>
                    <p class="spd-modal-text">Dokumen akan dihentikan dan tidak dapat lagi ditandatangani. Anda dapat mengajukan ulang sebagai pengajuan baru.</p>
                    <?php endif; ?>

                    <div class="spd-modal-summary">
                        <div class="spd-modal-summary-name"><?= e($submission['title']) ?></div>
                        <div class="spd-modal-summary-code"><?= e($submission['code']) ?></div>
                        <div class="spd-modal-summary-row">
                            <span>Posisi saat ini</span>
                            <span class="spd-modal-summary-value"><?= e($submission['active']['name'] . ' (menunggu ' . ($isVerify ? 'verifikasi' : 'tanda tangan') . ')') ?></span>
                        </div>
                    </div>

                    <?php if (empty($submission['signed_by'])): ?>
                    <div class="form-group">
                        <label class="form-label" for="alasanTarik">Alasan penarikan <span class="spd-required">*</span></label>
                        <textarea id="alasanTarik" name="reason" rows="4" class="form-control spd-modal-textarea" placeholder="Tuliskan alasan penarikan..." aria-describedby="alasanTarikError"></textarea>
                        <div id="alasanTarikError" class="form-error" hidden>Alasan penarikan wajib diisi.</div>
                        <div class="spd-modal-hint">Dicatat dalam log.</div>
                    </div>
                    <?php endif; ?>

                    <?php if (empty($submission['signed_by'])): ?>
                    <div class="spd-modal-info">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="spd-modal-info-icon"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                        <span><?= e($submission['active']['name']) ?> yang sedang menerima dokumen akan diberi tahu.</span>
                    </div>
                    <?php else: ?>
                    <div class="spd-modal-warning">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#D97706" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="spd-modal-warning-icon"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        <div>
                            <div class="spd-modal-warning-title">Dokumen sudah ditandatangani oleh <?= e($submission['signed_by']) ?> dan tidak dapat ditarik.</div>
                            <div class="spd-modal-warning-text">Hubungi pejabat terkait atau ajukan dokumen baru bila perlu.</div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="modal-footer">
                    <?php if (!empty($submission['signed_by'])): ?>
                    <button type="button" class="spd-btn btn-primary" onclick="closeModal('modal-tarik-pengajuan')">Tutup</button>
                    <?php else: ?>
                    <button type="button" class="spd-btn-text" onclick="closeModal('modal-tarik-pengajuan')">Batal</button>
                    <button type="submit" class="spd-btn btn-danger">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>
                        <span>Tarik Pengajuan</span>
                    </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            var modal = document.getElementById('modal-tarik-pengajuan');
            if (!modal || !document.getElementById('alasanTarik')) return;

            var form = document.getElementById('formTarikPengajuan');
            var textarea = document.getElementById('alasanTarik');
            var errorEl = document.getElementById('alasanTarikError');

            function showError() {
                textarea.classList.add('is-invalid');
                textarea.setAttribute('aria-invalid', 'true');
                errorEl.hidden = false;
            }

            function clearError() {
                textarea.classList.remove('is-invalid');
                textarea.removeAttribute('aria-invalid');
                errorEl.hidden = true;
            }

            modal.addEventListener('modal:opened', function () {
                textarea.focus();
            });

            modal.addEventListener('modal:closed', function () {
                form.reset();
                clearError();
            });

            textarea.addEventListener('input', function () {
                if (textarea.value.trim() !== '') clearError();
            });

            form.addEventListener('submit', function (event) {
                if (textarea.value.trim() === '') {
                    event.preventDefault();
                    showError();
                    textarea.focus();
                }
            });
        })();
    </script>
<?php endif; ?>
