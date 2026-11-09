<?php
/**
 * Komponen Reusable: Data Table Antrean Dokumen Staff TU
 * Sesuai Desain Figma Node #151:163 - #151:293
 * 
 * @var array $documents
 * @var string $currentTab
 */
?>
<div class="staff-table-card">
    <div class="table-responsive">
        <table class="staff-table">
            <thead>
                <tr>
                    <th style="width: 280px;">DOKUMEN</th>
                    <th style="width: 140px; text-align: center;">NO. PENGAJUAN</th>
                    <th style="width: 170px;">TANGGAL AJUAN</th>
                    <th style="width: 180px;">PEMOHON</th>
                    <th style="width: 140px;">SEMESTER & KELAS</th>
                    <th style="width: 170px;">ALUR</th>
                    <th style="width: 120px; text-align: center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documents as $doc): ?>
                    <?php
                        $createdDate = !empty($doc['created_at']) ? date('d M Y, H:i', strtotime($doc['created_at'])) : '-';
                        $docTitle = $doc['title'] ?? ($doc['document_type_name'] ?? 'Dokumen Tanpa Judul');
                        $trackingNumber = $doc['tracking_number'] ?? ($doc['submission_code'] ?? '-');
                        $studentName = $doc['student_name'] ?? 'Mahasiswa';
                        $studentNim = $doc['student_nim'] ?? '-';
                        $studentProdi = $doc['student_prodi'] ?? 'Teknik Informatika';
                    ?>
                    <tr>
                        <!-- 1. Dokumen -->
                        <td>
                            <div class="staff-doc-title"><?= e($docTitle) ?></div>
                            <div style="font-size: 12px; color: var(--text-secondary);"><?= e($doc['document_type_name'] ?? '') ?></div>
                        </td>

                        <!-- 2. No. Pengajuan -->
                        <td style="text-align: center;">
                            <span class="staff-doc-code"><?= e($trackingNumber) ?></span>
                        </td>

                        <!-- 3. Tanggal Ajuan -->
                        <td>
                            <div style="font-size: 13px; color: var(--text-primary); font-weight: 500;"><?= e($createdDate) ?></div>
                        </td>

                        <!-- 4. Pemohon -->
                        <td>
                            <div class="staff-user-name"><?= e($studentName) ?></div>
                            <div class="staff-user-nim"><?= e($studentNim) ?></div>
                        </td>

                        <!-- 5. Semester & Kelas / Prodi -->
                        <td>
                            <div style="font-size: 13px; font-weight: 500; color: var(--text-primary);">5C</div>
                            <div style="font-size: 11px; color: var(--text-muted);"><?= e($studentProdi) ?></div>
                        </td>

                        <!-- 6. Alur Step -->
                        <td>
                            <div class="staff-flow-chain">
                                <span class="staff-flow-step current">Periksa</span>
                                <span style="color: var(--stroke); font-size: 10px;">→</span>
                                <span class="staff-flow-step pending">Kaprodi</span>
                            </div>
                        </td>

                        <!-- 7. Aksi -->
                        <td style="text-align: center;">
                            <button type="button" 
                                    class="btn-action-periksa btn-trigger-review" 
                                    data-doc-id="<?= (int) $doc['id'] ?>"
                                    data-doc-code="<?= e($trackingNumber) ?>"
                                    data-doc-title="<?= e($docTitle) ?>"
                                    title="Periksa Dokumen">
                                <span>Periksa</span>
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="9 18 15 12 9 6"></polyline>
                                </svg>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
