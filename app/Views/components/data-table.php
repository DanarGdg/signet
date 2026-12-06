<?php
/**
 * Komponen Reusable: Data Table Antrean Dokumen Staff TU
 * Sesuai Desain Figma:
 * - Frame #151:3  (Perlu Diperiksa: Kolom ALUR saja tanpa badge status)
 * - Frame #151:2368 (Sedang Berjalan: Kolom ALUR dengan pill hijau & Kolom STATUS)
 * - Frame #158:5728 (Selesai: Kolom NO. DOKUMEN SAH, TANGGAL SELESAI, STATUS tanpa ALUR)
 * - Frame #160:12756 (Ditolak: Kolom ALASAN PENOLAKAN & STATUS tanpa ALUR)
 *
 * @var array  $documents
 * @var string $currentTab
 */

$tab = $currentTab ?? 'needs_review';
?>
<div class="staff-table-card">
    <!-- Table Responsive Container -->
    <div class="table-responsive">
        <table class="staff-table" id="staffQueueTable">
            <thead>
                <tr>
                    <th style="min-width: 280px;">DOKUMEN</th>
                    <th style="width: 180px; text-align: center;">KODE PENGAJUAN</th>

                    <?php if ($tab === 'completed'): ?>
                        <th style="width: 200px; text-align: center;">NO. DOKUMEN SAH</th>
                    <?php endif; ?>

                    <th style="width: 210px;">TANGGAL AJUAN</th>
                    <th style="width: 220px;">PEMOHON</th>
                    <th style="width: 160px; text-align: center;">SEMESTER &amp; KELAS</th>

                    <?php if ($tab === 'needs_review'): ?>
                        <th style="min-width: 220px; text-align: center;">ALUR</th>
                    <?php elseif ($tab === 'in_progress'): ?>
                        <th style="min-width: 260px; text-align: center;">ALUR</th>
                        <th style="width: 180px; text-align: center;">STATUS</th>
                    <?php elseif ($tab === 'completed'): ?>
                        <th style="width: 180px;">TANGGAL SELESAI</th>
                        <th style="width: 160px; text-align: center;">STATUS</th>
                    <?php elseif ($tab === 'rejected'): ?>
                        <th style="min-width: 280px;">ALASAN PENOLAKAN</th>
                        <th style="width: 160px; text-align: center;">STATUS</th>
                    <?php endif; ?>

                    <th style="width: <?= $tab === 'completed' ? 170 : 100 ?>px; text-align: center;">AKSI</th>
                </tr>
            </thead>
            <tbody id="queueTableBody">
                <?php foreach ($documents as $doc): ?>
                    <?php
                        $createdDate = !empty($doc['created_at']) ? date('d M Y, H:i', strtotime($doc['created_at'])) : '-';
                        $updatedDate = !empty($doc['updated_at']) ? date('d M Y, H:i', strtotime($doc['updated_at'])) : $createdDate;
                        $docTitle = $doc['title'] ?? ($doc['document_type_name'] ?? 'Dokumen Tanpa Judul');
                        $trackingNumber = $doc['tracking_number'] ?? ($doc['submission_code'] ?? '-');
                        $studentName = $doc['student_name'] ?? 'Mahasiswa';
                        $studentNim = $doc['student_nim'] ?? '-';
                        $studentProdi = $doc['student_prodi'] ?? 'Teknik Informatika';
                        $studentSemester = $doc['student_semester'] ?? 5;
                        $studentClass = $doc['student_class'] ?? '5C';
                        $status = $doc['status'] ?? 'checking_staff';
                        $docId = (int) $doc['id'];
                        $letterNumber = $doc['letter_number'] ?? '-';
                        $rejectionReason = $doc['rejection_reason'] ?? 'Dokumen perlu diperbaiki.';
                        $detailUrl = base_url('/staff/queue/detail/' . $docId);
                    ?>
                    <tr id="doc-row-<?= $docId ?>" data-doc-id="<?= $docId ?>">
                        <!-- 1. Dokumen -->
                        <td>
                            <div class="staff-doc-title">
                                <a href="<?= $detailUrl ?>" class="doc-title-link">
                                    <?= e($docTitle) ?>
                                </a>
                            </div>
                            <div class="staff-doc-category"><?= e($doc['document_type_name'] ?? '') ?></div>
                        </td>

                        <!-- 2. No. Pengajuan -->
                        <td style="text-align: center;">
                            <span class="staff-doc-code font-mono"><?= e($trackingNumber) ?></span>
                        </td>

                        <!-- 2b. Khusus Selesai: No. Dokumen Sah -->
                        <?php if ($tab === 'completed'): ?>
                            <td style="text-align: center;">
                                <span class="staff-doc-code-sah font-mono"><?= e($letterNumber ?: $trackingNumber) ?></span>
                            </td>
                        <?php endif; ?>

                        <!-- 3. Tanggal Ajuan -->
                        <td>
                            <div class="staff-date-text"><?= e($createdDate) ?></div>
                        </td>

                        <!-- 4. Pemohon -->
                        <td>
                            <div class="staff-user-name"><?= e($studentName) ?></div>
                            <div class="staff-user-nim font-mono"><?= e($studentNim) ?></div>
                            <div class="staff-user-unit"><?= e($studentProdi) ?></div>
                        </td>

                        <!-- 5. Semester & Kelas (Figma Frame 151:3) -->
                        <td style="text-align: center;">
                            <div><?= e($studentClass) ?></div>
                        </td>

                        <!-- 6. TAB-SPECIFIC COLUMNS -->
                        <?php $hasStaffTuStep = !isset($doc['has_staff_tu_step']) || !empty($doc['has_staff_tu_step']); ?>
                        <?php if ($tab === 'needs_review'): ?>
                            <!-- Tab Perlu Diperiksa: Hanya ALUR tanpa badge status (Frame #151:3) -->
                            <td style="text-align: center;">
                                <div class="staff-flow-chain-figma">
                                    <?php $needArrow = false; ?>
                                    <?php if ($hasStaffTuStep): ?>
                                        <span class="staff-flow-pill-active">Periksa</span>
                                        <?php $needArrow = true; ?>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['steps'])): ?>
                                        <?php foreach ($doc['steps'] as $step): ?>
                                            <?php if ($needArrow): ?><span class="flow-arrow-figma">→</span><?php endif; ?>
                                            <span class="staff-flow-pill-pending"><?= e($step['role_label'] ?? 'Verifikator') ?></span>
                                            <?php $needArrow = true; ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </td>

                        <?php elseif ($tab === 'in_progress'): ?>
                            <!-- Tab Sedang Berjalan: ALUR dengan pill hijau & STATUS (Frame #151:2368) -->
                            <td style="text-align: center;">
                                <div class="staff-flow-chain-figma">
                                    <?php $needArrow = false; ?>
                                    <?php if ($hasStaffTuStep): ?>
                                        <?php if ($status === 'checking_staff'): ?>
                                            <span class="staff-flow-pill-active">Periksa</span>
                                        <?php else: ?>
                                            <span class="staff-flow-pill-done">
                                                <svg width="10" height="8" viewBox="0 0 10 8" fill="none">
                                                    <path d="M1 4L3.8 7L9 1" stroke="#15803D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                </svg>
                                                <span>Periksa</span>
                                            </span>
                                        <?php endif; ?>
                                        <?php $needArrow = true; ?>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['steps'])): ?>
                                        <?php foreach ($doc['steps'] as $step): ?>
                                            <?php if ($needArrow): ?><span class="flow-arrow-figma">→</span><?php endif; ?>
                                            <?php $stepStatus = ($status === 'checking_staff') ? 'pending' : ($step['status'] ?? 'pending'); ?>
                                            <?php if ($stepStatus === 'approved'): ?>
                                                <span class="staff-flow-pill-done">
                                                    <svg width="10" height="8" viewBox="0 0 10 8" fill="none">
                                                        <path d="M1 4L3.8 7L9 1" stroke="#15803D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    <span><?= e($step['role_label'] ?? 'Verifikator') ?></span>
                                                </span>
                                            <?php elseif ($stepStatus === 'active'): ?>
                                                <span class="staff-flow-pill-active"><?= e($step['role_label'] ?? 'Verifikator') ?></span>
                                            <?php else: ?>
                                                <span class="staff-flow-pill-pending"><?= e($step['role_label'] ?? 'Verifikator') ?></span>
                                            <?php endif; ?>
                                            <?php $needArrow = true; ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($status === 'waiting_signature'): ?>
                                    <div class="badge-status-pill badge-waiting-ttd">Menunggu TTD</div>
                                <?php else: ?>
                                    <div class="badge-status-pill badge-waiting-verif">Menunggu Verifikasi</div>
                                <?php endif; ?>
                            </td>

                        <?php elseif ($tab === 'completed'): ?>
                            <!-- Tab Selesai: TANGGAL SELESAI & STATUS tanpa ALUR (Frame #158:5728) -->
                            <td>
                                <div class="staff-date-text"><?= e($updatedDate) ?></div>
                            </td>
                            <td style="text-align: center;">
                                <div class="badge-status-pill badge-done-pill">
                                    <svg width="11" height="9" viewBox="0 0 10 8" fill="none">
                                        <path d="M1 4L3.8 7L9 1" stroke="#15803D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span>Selesai</span>
                                </div>
                            </td>

                        <?php elseif ($tab === 'rejected'): ?>
                            <!-- Tab Ditolak: ALASAN PENOLAKAN & STATUS tanpa ALUR (Frame #160:12756) -->
                            <td>
                                <div class="staff-rejection-box" title="<?= e($rejectionReason) ?>">
                                    <?= e($rejectionReason) ?>
                                </div>
                            </td>
                            <td style="text-align: center;">
                                <?php
                                    $rowStatus = (string) ($doc['status'] ?? '');
                                    $rowHasRejectedStep = !empty($doc['has_rejected_step']);
                                ?>
                                <?php if ($rowStatus === 'revision_needed' && $rowHasRejectedStep): ?>
                                    <div class="badge-status-pill" style="background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A;">
                                        <span style="width: 6px; height: 6px; border-radius: 9999px; background: #D97706; display: inline-block;"></span>
                                        <span>Revisi dari Pejabat</span>
                                    </div>
                                <?php elseif ($rowStatus === 'revision_needed'): ?>
                                    <div class="badge-status-pill" style="background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;">
                                        <span style="width: 6px; height: 6px; border-radius: 9999px; background: #64748B; display: inline-block;"></span>
                                        <span>Menunggu Revisi Mahasiswa</span>
                                    </div>
                                <?php else: ?>
                                    <div class="badge-status-pill badge-rejected-pill">
                                        <span class="badge-dot-red"></span>
                                        <span>Ditolak Permanen</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>

                        <!-- 7. Aksi: ikon kotak 40x40 + tooltip hover -->
                        <td style="text-align: center;">
                            <?php if ($tab === 'completed'): ?>
                                <div class="staff-icon-action-group">
                                    <a href="<?= base_url('/documents/download/' . $docId) ?>"
                                       class="staff-icon-action staff-icon-action--tip-top"
                                       data-tooltip="Unduh Dokumen Sah" aria-label="Unduh Dokumen Sah">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="7 10 12 15 17 10"></polyline>
                                            <line x1="12" y1="15" x2="12" y2="3"></line>
                                        </svg>
                                    </a>
                                    <a href="<?= base_url('/verification?code=' . urlencode($trackingNumber)) ?>"
                                       class="staff-icon-action staff-icon-action--outline staff-icon-action--tip-top"
                                       data-tooltip="Verifikasi Keaslian" aria-label="Verifikasi Keaslian Dokumen">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                            <path d="m9 12 2 2 4-4"></path>
                                        </svg>
                                    </a>
                                    <a href="<?= $detailUrl ?>"
                                       class="staff-icon-action staff-icon-action--outline staff-icon-action--tip-top"
                                       data-tooltip="Lihat Detail" aria-label="Lihat Detail">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </a>
                                </div>
                            <?php elseif ($tab === 'needs_review'): ?>
                                <a href="<?= $detailUrl ?>"
                                   class="staff-icon-action"
                                   data-tooltip="Periksa Dokumen" aria-label="Periksa Dokumen">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                                        <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                                        <path d="m9 14 2 2 4-4"></path>
                                    </svg>
                                </a>
                            <?php else: // in_progress & rejected ?>
                                <a href="<?= $detailUrl ?>"
                                   class="staff-icon-action"
                                   data-tooltip="Lihat Detail" aria-label="Lihat Detail Dokumen">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Table Footer / Pagination (Figma Node #151:381 - #151:387) -->
    <?php
        $currentPage = max(1, (int) ($page ?? 1));
        $totalDocs = max(count($documents), (int) ($total ?? count($documents)));
        $totalPageCount = max(1, (int) ($totalPages ?? 1));
        $pageBaseQuery = array_filter([
            'search' => ($search ?? '') !== '' ? (string) $search : null,
            'type'   => !empty($typeId) ? (int) $typeId : null,
            'sort'   => (($sort ?? 'newest') === 'oldest') ? 'oldest' : null,
        ], static fn($v) => $v !== null && $v !== '');
        $tabUrlMap = [
            'needs_review' => base_url('/staff/queue/needs-review'),
            'in_progress'  => base_url('/staff/queue/in-progress'),
            'completed'    => base_url('/staff/queue/completed'),
            'rejected'     => base_url('/staff/queue/rejected'),
        ];
        $currentBaseUrl = $tabUrlMap[$tab] ?? base_url('/staff/queue/needs-review');
        $buildPageUrl = static function (int $targetPage) use ($currentBaseUrl, $pageBaseQuery): string {
            $q = $pageBaseQuery;
            if ($targetPage > 1) {
                $q['page'] = $targetPage;
            }
            $qs = http_build_query($q);
            return $currentBaseUrl . ($qs !== '' ? '?' . $qs : '');
        };
    ?>
    <div class="staff-table-footer" data-current-page="<?= $currentPage ?>" data-total-pages="<?= $totalPageCount ?>">
        <div class="staff-table-info" id="tablePaginationInfo">
            Menampilkan <?= count($documents) ?> dari <?= $totalDocs ?> dokumen
        </div>
        <div class="staff-pagination-controls" id="staffPaginationControls">
            <?php if ($currentPage > 1): ?>
                <a href="<?= e($buildPageUrl($currentPage - 1)) ?>" class="btn-pagination-nav" id="btnPrevPage" data-page="<?= $currentPage - 1 ?>" title="Halaman Sebelumnya" aria-label="Halaman Sebelumnya">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </a>
            <?php else: ?>
                <button type="button" class="btn-pagination-nav" disabled id="btnPrevPage" title="Halaman Sebelumnya" aria-label="Halaman Sebelumnya">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </button>
            <?php endif; ?>

            <span class="pagination-page-number active" id="currentPageLabel"><?= $currentPage ?> / <?= $totalPageCount ?></span>

            <?php if ($currentPage < $totalPageCount): ?>
                <a href="<?= e($buildPageUrl($currentPage + 1)) ?>" class="btn-pagination-nav" id="btnNextPage" data-page="<?= $currentPage + 1 ?>" title="Halaman Berikutnya" aria-label="Halaman Berikutnya">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>
            <?php else: ?>
                <button type="button" class="btn-pagination-nav" disabled id="btnNextPage" title="Halaman Berikutnya" aria-label="Halaman Berikutnya">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
