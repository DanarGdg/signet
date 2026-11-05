<div class="my-documents-container">
    <!-- Header Row (Figma Node #24:2291) -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 28px; font-weight: 600; color: var(--text-primary); margin: 0 0 6px 0; letter-spacing: -0.01em;">
                Perlu Revisi
            </h1>
            <p style="font-size: 14px; color: var(--text-secondary); margin: 0 0 10px 0;">
                Perbaiki dokumen sesuai alasan penolakan, lalu unggah ulang agar proses dilanjutkan.
            </p>
            <div style="width: 60px; height: 2px; background: #FFCC00;"></div>
        </div>
        <a href="<?= base_url('/submissions/create') ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; font-size: 14px; font-weight: 600; border-radius: 4px;">
            <img src="<?= asset('assets/icons/icon_plus_doc.svg') ?>" alt="" style="width: 14px; height: 14px;">
            <span>Ajukan Dokumen</span>
        </a>
    </div>

    <!-- Filter Bar (Search + Tabs Filter) -->
    <div style="display: flex; gap: 16px; align-items: center; margin-bottom: 20px;">
        <form action="<?= base_url('/my-documents/revision') ?>" method="GET" style="flex: 1; margin: 0; position: relative;">
            <?php if (!empty($currentFilter) && $currentFilter !== 'all'): ?>
                <input type="hidden" name="filter" value="<?= e($currentFilter) ?>">
            <?php endif; ?>
            <input type="text" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama dokumen atau kode pengajuan" 
                   style="width: 100%; padding: 10px 16px 10px 40px; border: 1px solid var(--stroke); border-radius: 4px; font-size: 14px; background: var(--white); font-family: var(--font-family); color: var(--text-primary);">
            <img src="<?= asset('assets/icons/icon_search.svg') ?>" alt="" style="position: absolute; left: 14px; top: 13px; width: 15px; height: 15px; opacity: 0.6;">
        </form>

        <!-- Tabs Filter (Figma #24:2393) -->
        <div style="display: flex; gap: 8px;">
            <?php
                $revTabs = [
                    'all'       => ['label' => 'Semua', 'count' => $counts['all'] ?? count($documents)],
                    'pemeriksa' => ['label' => 'Oleh Pemeriksa', 'count' => $counts['pemeriksa'] ?? 0],
                    'pejabat'   => ['label' => 'Oleh Pejabat', 'count' => $counts['pejabat'] ?? 0],
                ];
            ?>
            <?php foreach ($revTabs as $rKey => $rTab): ?>
                <?php 
                    $isRActive = ($currentFilter === $rKey); 
                    $rUrl = base_url('/my-documents/revision' . ($rKey !== 'all' ? '?filter=' . $rKey : ''));
                ?>
                <a href="<?= $rUrl ?>" 
                   style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 4px; font-size: 14px; font-weight: 500; text-decoration: none; transition: all 0.2s;
                   <?= $isRActive ? 'background: var(--primary); color: #fff;' : 'background: var(--white); border: 1px solid var(--stroke); color: var(--text-secondary);' ?>">
                    <span><?= e($rTab['label']) ?></span>
                    <?php if ($rKey === 'all'): ?>
                        <span style="font-size: 12px; font-weight: 600; width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9999px;
                            <?= $isRActive ? 'background: #fff; color: var(--primary);' : 'background: #F1F5F9; color: var(--text-secondary);' ?>">
                            <?= $rTab['count'] ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Table or Empty State (Figma Node #24:2408) -->
    <?php if (empty($documents)): ?>
        <?php 
            $title = 'Tidak ada dokumen yang perlu revisi.';
            $message = 'Seluruh dokumen Anda yang diajukan berjalan lancar tanpa kendala koreksi.';
            $actionUrl = base_url('/my-documents/in-progress');
            $actionText = 'Lihat Dokumen Dalam Proses';
            include BASE_PATH . '/app/Views/components/empty-state.php'; 
        ?>
    <?php else: ?>
        <div class="table-responsive" style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25);">
            <table class="table" style="width: 100%; min-width: 1150px; border-collapse: collapse; text-align: left; font-size: 13px;">
                <thead>
                    <tr style="background: #F1F5FA; border-bottom: 1px solid var(--stroke); color: #5B6B82; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">
                        <th style="padding: 14px 16px;">PERIHAL</th>
                        <th style="padding: 14px 16px; text-align: center;">NO. PENGAJUAN</th>
                        <th style="padding: 14px 16px; text-align: center;">TANGGAL AJUAN</th>
                        <th style="padding: 14px 16px; min-width: 200px;">DITOLAK OLEH</th>
                        <th style="padding: 14px 16px; min-width: 360px; width: 400px;">CATATAN REVISI / ALASAN</th>
                        <th style="padding: 14px 16px; text-align: center;">PROGRES</th>
                        <th style="padding: 14px 16px; text-align: center;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <?php 
                            $curr = (int) ($doc['current_step'] ?? 2);
                            $tot = (int) ($doc['total_steps'] ?? 5);
                        ?>
                        <tr style="border-bottom: 1px solid var(--stroke); vertical-align: middle;">
                            <!-- Perihal -->
                            <td style="padding: 16px; font-weight: 600; color: #0B1F3A; font-size: 14px; min-width: 180px;">
                                <?= e($doc['title']) ?>
                            </td>

                            <!-- No Pengajuan -->
                            <td style="padding: 16px; text-align: center; white-space: nowrap;">
                                <span style="font-family: 'IBM Plex Mono', monospace; font-size: 13px; color: #3F484D; background: #F8FAFC; padding: 4px 8px; border-radius: 4px; border: 1px solid #E2E8F0;">
                                    <?= e($doc['tracking_number'] ?? $doc['submission_code'] ?? '-') ?>
                                </span>
                            </td>

                            <!-- Tanggal Ajuan -->
                            <td style="padding: 16px; text-align: center; color: #5B6B82; font-size: 13px; white-space: nowrap;">
                                <?= date('l, d F Y', strtotime($doc['created_at'])) ?>
                            </td>

                            <!-- Ditolak Oleh (Nama + Tanggal) -->
                            <td style="padding: 16px; min-width: 150px;">
                                <div style="font-weight: 600; color: #0B1F3A; font-size: 13px;">
                                    <?= e($doc['rejected_by_name'] ?? $doc['assigned_staff_name'] ?? 'Admin Prodi') ?>
                                </div>
                                <div style="color: #8A95A5; font-size: 12px; margin-top: 2px;">
                                    <?= date('d M Y', strtotime($doc['rejected_at'] ?? $doc['updated_at'])) ?>
                                </div>
                            </td>

                            <!-- Catatan Revisi / Alasan (Figma: Box merah muda lebar dengan left border tebal 3px) -->
                            <td style="padding: 16px; min-width: 360px; width: 400px;">
                                <div style="background: #FFF1F2; border: 1px solid #FECDD3; border-left: 3px solid #EF4444; border-radius: 0 4px 4px 0; padding: 12px 16px; color: #9F1239; font-size: 13px; line-height: 1.6; font-weight: 500; width: 100%; box-sizing: border-box;">
                                    <?= nl2br(e($doc['rejection_reason'] ?? 'Terdapat bagian yang belum lengkap, mohon sesuaikan lalu unggah ulang.')) ?>
                                    <div style="margin-top: 8px;">
                                        <a href="<?= base_url('/templates') ?>" style="color: var(--primary); font-weight: 600; text-decoration: none; font-size: 12px; display: inline-flex; align-items: center; gap: 4px;">
                                            <span>&rarr;</span>
                                            <span>Unduh template terbaru</span>
                                        </a>
                                    </div>
                                </div>
                            </td>

                            <!-- Progres -->
                            <td style="padding: 16px; text-align: center; white-space: nowrap; font-size: 13px; font-weight: 500;">
                                Berhenti di langkah <?= $curr ?> dari <?= $tot ?>
                            </td>

                            <!-- Aksi (2 Tombol Sesuai Figma #24:2442: Unggah Ulang & Lihat Detail) -->
                            <td style="padding: 16px; text-align: center; white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; flex-direction: column; gap: 8px;">
                                    <button type="button" onclick="openRevisionModal(<?= $doc['id'] ?>, '<?= e(addslashes($doc['title'])) ?>', '<?= e(addslashes($doc['tracking_number'] ?? $doc['submission_code'] ?? '')) ?>', '<?= e(addslashes($doc['rejection_reason'] ?? '')) ?>', '<?= e(addslashes($doc['rejected_by_name'] ?? 'Kaprodi Teknik Informatika')) ?>')" 
                                            class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; font-size: 13px; font-weight: 600; border-radius: 4px;">
                                        <img src="<?= asset('assets/icons/icon_upload_cloud.svg') ?>" alt="" style="width: 14px; height: 14px; filter: brightness(0) invert(1);">
                                        <span>Unggah Ulang</span>
                                    </button>
                                    <a href="<?= base_url('/my-documents/' . $doc['id']) ?>" 
                                       style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; background: var(--white); border: 1px solid var(--stroke); color: var(--primary); text-decoration: none; border-radius: 4px; font-size: 13px; font-weight: 600;">
                                        <span>Lihat Detail</span>
                                        <span style="font-size: 12px;">&rarr;</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top: 16px; display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: var(--text-secondary);">
            <div>Menampilkan <?= count($documents) ?> dari <?= $counts['all'] ?? count($documents) ?> dokumen</div>
            <div style="display: flex; gap: 4px;">
                <button type="button" class="btn" style="padding: 4px 8px; font-size: 12px; background: var(--white); border: 1px solid var(--stroke);" disabled>&larr;</button>
                <button type="button" class="btn btn-primary" style="padding: 4px 10px; font-size: 12px;">1</button>
                <button type="button" class="btn" style="padding: 4px 8px; font-size: 12px; background: var(--white); border: 1px solid var(--stroke);" disabled>&rarr;</button>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Unggah Ulang Berkas Presisi Figma Node #24:2700 -->
<?php include BASE_PATH . '/app/Views/mahasiswa/my-documents/partials/modal-reupload.php'; ?>
