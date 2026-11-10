<?php
/**
 * View Hasil Pengajuan Massal (Batch Submission Result)
 * Sesuai Desain Figma Frame #293:13600
 */

$batch = $batchResult ?? [
    'batch_id'         => 'BATCH-' . date('Ymd-His'),
    'doc_type_name'    => 'Surat Keterangan Mahasiswa Aktif',
    'total_submitted'  => 10,
    'submitted_at'     => date('d M Y, H:i') . ' WIB',
    'documents'        => []
];

$totalDocs = (int) ($batch['total_submitted'] ?? count($batch['documents'] ?? []));
$docTypeName = $batch['doc_type_name'] ?? 'Surat Keterangan Mahasiswa Aktif';
$submittedAt = $batch['submitted_at'] ?? (date('d M Y, H:i') . ' WIB');
$documents = $batch['documents'] ?? [];
?>

<div class="batch-submission-container">
    <!-- Header -->
    <div class="staff-page-header">
        <div>
            <h1 class="staff-page-title">Hasil Pengajuan Massal</h1>
            <p class="staff-page-subtitle">Ringkasan berkas yang telah berhasil diterbitkan dan masuk ke alur penandatanganan.</p>
            <div class="staff-accent-line"></div>
        </div>
        <div class="staff-header-actions">
            <a href="<?= base_url('/staff/batch') ?>" class="btn-staff-secondary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Pengajuan Massal Baru</span>
            </a>
            <a href="<?= base_url('/staff/queue/in-progress') ?>" class="btn-staff-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                <span>Lihat di Antrean Dokumen</span>
            </a>
        </div>
    </div>

    <!-- Success Highlight Banner (Figma Style) -->
    <div style="background: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 6px; padding: 20px 24px; display: flex; align-items: center; gap: 16px; margin-bottom: 24px;">
        <div style="width: 48px; height: 48px; background: #10B981; border-radius: 24px; display: flex; align-items: center; justify-content: center; color: white; flex-shrink: 0;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>
        <div style="flex: 1;">
            <h3 style="margin: 0 0 4px 0; font-size: 18px; font-weight: 700; color: #065F46;">
                <?= $totalDocs ?> Dokumen Berhasil Diterbitkan!
            </h3>
            <p style="margin: 0; font-size: 14px; color: #047857;">
                Pemeriksaan TU telah dilewati secara otomatis karena diajukan langsung oleh Staff TU. Dokumen telah diteruskan ke meja tanda tangan pejabat.
            </p>
        </div>
        <div style="text-align: right; font-size: 12px; color: #065F46;">
            <div>ID Batch: <strong style="font-family: monospace;"><?= e($batch['batch_id'] ?? 'BATCH-01') ?></strong></div>
            <div>Waktu: <?= e($submittedAt) ?></div>
        </div>
    </div>

    <!-- Stat Metric Grid -->
    <div class="staff-stats-grid">
        <div class="staff-stat-card">
            <div class="staff-stat-info">
                <span class="staff-stat-label">TOTAL DITERBITKAN</span>
                <span class="staff-stat-value"><?= $totalDocs ?></span>
            </div>
            <div class="staff-stat-icon-wrapper success">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
            </div>
        </div>
        <div class="staff-stat-card">
            <div class="staff-stat-info">
                <span class="staff-stat-label">JENIS DOKUMEN</span>
                <span class="staff-stat-value" style="font-size: 18px; line-height: 24px; font-weight: 600; color: #0C7D9E;">
                    <?= e($docTypeName) ?>
                </span>
            </div>
            <div class="staff-stat-icon-wrapper info">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            </div>
        </div>
        <div class="staff-stat-card">
            <div class="staff-stat-info">
                <span class="staff-stat-label">STATUS ALUR</span>
                <span class="staff-stat-value" style="font-size: 16px; line-height: 24px; color: #0284C7;">
                    Menunggu Tanda Tangan
                </span>
            </div>
            <div class="staff-stat-icon-wrapper purple">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
            </div>
        </div>
    </div>

    <!-- Table of Issued Documents -->
    <div class="staff-table-card" style="margin-bottom: 32px;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--stroke); display: flex; align-items: center; justify-content: space-between;">
            <div style="font-weight: 600; font-size: 16px; color: var(--text-primary);">
                Rincian Dokumen yang Diterbitkan
            </div>
            <span style="font-size: 13px; color: var(--text-secondary);">
                <?= count($documents) ?> berkas terdaftar
            </span>
        </div>

        <table class="staff-table">
            <thead>
                <tr>
                    <th style="width: 160px;">KODE PENGAJUAN</th>
                    <th>NAMA BERKAS / JUDUL</th>
                    <th>PEMOHON (MAHASISWA)</th>
                    <th>TARGET PENANDATANGAN</th>
                    <th>STATUS ALUR</th>
                    <th style="text-align: right;">WAKTU</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($documents)): ?>
                    <?php foreach ($documents as $doc): ?>
                        <tr>
                            <td>
                                <span class="staff-doc-code" style="color: #0C7D9E; background: #E6F4F8; padding: 4px 8px; border-radius: 4px;">
                                    <?= e($doc['submission_code'] ?? 'PGJ-2026-0000') ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                    </svg>
                                    <div>
                                        <div class="staff-doc-title" style="font-size: 13px;"><?= e($doc['fileName'] ?? 'dokumen.pdf') ?></div>
                                        <div style="font-size: 11px; color: #5B6B82;"><?= e($docTypeName) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="staff-user-name" style="font-size: 13px;"><?= e($doc['studentName'] ?? '-') ?></div>
                                <div class="staff-user-nim" style="font-family: monospace;"><?= e($doc['nim'] ?? '-') ?></div>
                            </td>
                            <td>
                                <div style="font-size: 13px; font-weight: 500; color: #1E293B;">
                                    <?= e($doc['targetSigner'] ?? 'Kajur JTIK') ?>
                                </div>
                                <div style="font-size: 11px; color: #64748B;">Jurusan Teknik Informatika & Komputer</div>
                            </td>
                            <td>
                                <span class="badge-status in-progress">
                                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #0284C7;"></span>
                                    <span>Menunggu Tanda Tangan</span>
                                </span>
                            </td>
                            <td style="text-align: right; color: #5B6B82; font-size: 12px;">
                                <?= e($doc['createdAt'] ?? $submittedAt) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 32px; color: #5B6B82;">
                            Tidak ada data rincian dokumen.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Quick Navigation Bottom -->
    <div style="display: flex; justify-content: space-between; align-items: center; padding: 20px 0;">
        <a href="<?= base_url('/staff/batch') ?>" style="display: inline-flex; align-items: center; gap: 8px; color: #0C7D9E; text-decoration: none; font-weight: 600; font-size: 14px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali ke Halaman Pengajuan Massal</span>
        </a>
        <a href="<?= base_url('/staff/queue/in-progress') ?>" class="btn-staff-primary">
            <span>Buka Antrean Sedang Berjalan</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
        </a>
    </div>
</div>
