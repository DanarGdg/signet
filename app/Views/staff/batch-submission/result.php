<?php
/**
 * View Hasil Pengajuan Massal (Batch Submission Result)
 * Sesuai Desain Figma Frame #293:13600
 */

$batch = is_array($batchResult ?? null) ? $batchResult : [];

$totalDocs = (int) ($batch['total_submitted'] ?? count($batch['documents'] ?? []));
$docTypeName = $batch['doc_type_name'] ?? '-';
$submittedAt = $batch['submitted_at'] ?? '-';
$documents = $batch['documents'] ?? [];
$excludedDocuments = $batch['excluded_documents'] ?? $batch['excluded_files'] ?? [];
?>

<div class="batch-submission-container">
    <!-- Submission Success Card (Figma Frame #293:13600) -->
    <div class="batch-success-card">
        <div class="batch-success-left">
            <div class="batch-success-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>
            <div class="batch-success-content">
                <h2 class="batch-success-title">
                    <?= $totalDocs ?> dokumen berhasil diajukan
                </h2>
                <p class="batch-success-desc">
                    Pemeriksaan TU dilewati karena pengajuan dilakukan oleh Staff TU. Dokumen diteruskan sesuai alur jenis dokumen.
                </p>
            </div>
        </div>
        <div class="batch-success-actions">
            <a href="<?= base_url('/staff/batch') ?>" class="btn-batch-again">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Ajukan Massal Lagi</span>
            </a>
            <a href="<?= base_url('/staff/pengajuan-saya/dalam-proses') ?>" class="btn-batch-queue">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                <span>Lihat Pengajuan Saya</span>
            </a>
        </div>
    </div>

    <!-- Table of Issued Documents -->
    <div class="staff-table-card" style="margin-bottom: 24px;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--stroke); display: flex; align-items: center; justify-content: space-between;">
            <div style="font-weight: 600; font-size: 16px; color: var(--text-primary);">
                Rincian Dokumen yang Diterbitkan
            </div>
            <span style="font-size: 13px; color: var(--text-secondary);">
                <?= count($documents) ?> berkas terdaftar
            </span>
        </div>

        <div class="batch-table-responsive" style="overflow-x: auto; width: 100%; -webkit-overflow-scrolling: touch;">
            <table class="staff-table" style="min-width: 820px; width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 170px;">KODE PENGAJUAN</th>
                        <th style="width: 220px;">PEMOHON</th>
                        <th>JENIS DOKUMEN</th>
                        <th style="width: 200px;">POSISI SAAT INI</th>
                        <th style="width: 180px;">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($documents)): ?>
                        <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td>
                                    <?php $codeBadgeStyle = 'color: #0C7D9E; background: #E6F4F8; padding: 4px 8px; border-radius: 4px; font-family: monospace; font-weight: 600; font-size: 12px;'; ?>
                                    <?php if (!empty($doc['id'])): ?>
                                        <a href="<?= base_url('/staff/pengajuan/' . (int) $doc['id']) ?>" class="staff-doc-code" style="<?= $codeBadgeStyle ?> text-decoration: none; display: inline-block;">
                                            <?= e($doc['submission_code'] ?? '-') ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="staff-doc-code" style="<?= $codeBadgeStyle ?>">
                                            <?= e($doc['submission_code'] ?? '-') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="staff-user-name" style="font-size: 13px; font-weight: 600; color: #1E293B;">
                                        <?= e($doc['studentName'] ?? '-') ?>
                                    </div>
                                    <div class="staff-user-nim" style="font-family: monospace; font-size: 11.5px; color: #64748B;">
                                        <?= e($doc['nim'] ?? '-') ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                            <polyline points="14 2 14 8 20 8"></polyline>
                                        </svg>
                                        <div>
                                            <div class="staff-doc-title" style="font-size: 13px; font-weight: 500; color: #1E293B;">
                                                <?= e($doc['title'] ?? $docTypeName) ?>
                                            </div>
                                            <?php if (!empty($doc['fileName'])): ?>
                                                <div style="font-size: 11px; color: #64748B; font-family: monospace;"><?= e($doc['fileName']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="batch-signer-chip">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                        </svg>
                                        <span><?= e($doc['targetSigner'] ?? '-') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-status in-progress">
                                        <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #0284C7;"></span>
                                        <span><?= ($doc['status'] ?? '') === 'in_verification' ? 'Menunggu Verifikasi' : 'Menunggu Tanda Tangan' ?></span>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 32px; color: #5B6B82;">
                                Tidak ada data rincian dokumen.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Excluded / Skipped Files Warning (Conditional) -->
    <?php if (!empty($excludedDocuments)): ?>
        <div class="batch-excluded-card">
            <div class="batch-excluded-header">
                <div class="batch-excluded-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                </div>
                <div style="flex: 1;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; flex-wrap: wrap; gap: 8px;">
                        <h4 style="margin: 0; font-size: 15px; font-weight: 700; color: #92400E;">
                            Berkas Dikeluarkan / Gagal Diajukan (<?= count($excludedDocuments) ?> berkas)
                        </h4>
                        <span style="font-size: 12px; color: #B45309; font-weight: 600; background: #FEF3C7; padding: 2px 8px; border-radius: 4px; border: 1px solid #FDE68A;">
                            Perlu Tindakan Lanjutan
                        </span>
                    </div>
                    <p style="margin: 0 0 14px 0; font-size: 13px; color: #B45309; line-height: 1.5;">
                        Berkas di bawah ini dilewati selama proses unggah massal karena data tidak valid, NIM tidak ditemukan, atau format berkas tidak sesuai.
                    </p>
                    <div class="batch-table-responsive">
                        <table style="width: 100%; border-collapse: collapse; font-size: 12px; background: #FFFFFF; border: 1px solid #FDE68A; border-radius: 4px; overflow: hidden;">
                            <thead>
                                <tr style="background: #FEF3C7; color: #92400E; text-align: left; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                                    <th style="padding: 10px 12px;">Nama Berkas</th>
                                    <th style="padding: 10px 12px;">Mahasiswa / NIM</th>
                                    <th style="padding: 10px 12px;">Alasan Pengeluaran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($excludedDocuments as $exDoc): ?>
                                    <tr style="border-top: 1px solid #FEF3C7;">
                                        <td style="padding: 10px 12px; font-family: monospace; color: #78350F; font-weight: 500;">
                                            <?= e($exDoc['fileName'] ?? 'dokumen.pdf') ?>
                                        </td>
                                        <td style="padding: 10px 12px; color: #92400E;">
                                            <strong><?= e($exDoc['studentName'] ?? '-') ?></strong>
                                            <?php if (!empty($exDoc['nim']) && $exDoc['nim'] !== '-'): ?>
                                                <span style="font-family: monospace; color: #B45309;">(<?= e($exDoc['nim']) ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding: 10px 12px; color: #DC2626; font-weight: 500;">
                                            <?= e($exDoc['reason'] ?? 'Format berkas tidak sesuai') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Quick Navigation Bottom -->
    <div style="display: flex; justify-content: space-between; align-items: center; padding: 20px 0;">
        <a href="<?= base_url('/staff/batch') ?>" style="display: inline-flex; align-items: center; gap: 8px; color: #0C7D9E; text-decoration: none; font-weight: 600; font-size: 14px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali ke Halaman Pengajuan Massal</span>
        </a>
        <a href="<?= base_url('/staff/pengajuan-saya/dalam-proses') ?>" class="btn-staff-primary">
            <span>Buka Pengajuan Saya</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
        </a>
    </div>
</div>
