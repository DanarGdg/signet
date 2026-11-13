<?php
$documents     = $documents ?? [];
$totalCount    = $totalCount ?? count($documents);
$currentSearch = $currentSearch ?? '';
$currentOwner  = $currentOwner ?? 'all';

$thStyle = 'padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap;';
?>

<div class="staff-queue-container" style="display: flex; flex-direction: column; gap: 24px; width: 100%; box-sizing: border-box;">

    <!-- Header -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div style="min-width: 0; flex: 1 1 420px;">
            <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">
                Pengajuan Saya Ditarik
            </h1>
            <p style="font-size: 17px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5; max-width: 640px;">
                Dokumen yang Anda tarik dari proses penandatanganan. Anda bisa mengajukannya ulang.
            </p>
            <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
        </div>

        <a href="<?= base_url('/staff/submissions/create') ?>" class="btn btn-primary"
           style="display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 50px; box-sizing: border-box; padding: 0 28px; font-weight: 600; font-size: 16px; border-radius: 8px; white-space: nowrap; background: #0C7D9E; color: #FFFFFF; border: none; text-decoration: none; box-shadow: 0 2px 4px -2px rgba(0, 99, 126, 0.25), 0 4px 8px -2px rgba(0, 99, 126, 0.2); transition: background 0.2s;"
           onmouseover="this.style.background='#096A86'" onmouseout="this.style.background='#0C7D9E'">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>Ajukan Dokumen</span>
        </a>
    </div>

    <!-- Kartu info -->
    <?php include BASE_PATH . '/app/Views/staff/pengajuan-saya/partials/info-antrean.php'; ?>

    <!-- Pencarian & filter -->
    <form id="filterForm" action="<?= base_url('/staff/pengajuan-saya/ditarik') ?>" method="GET"
          style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 0;">
        <div style="position: relative; min-width: 280px; flex: 1 1 280px;">
            <img src="<?= asset('assets/icons/icon_search.svg') ?>" alt="" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; opacity: 0.5;">
            <input type="text" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama dokumen atau kode pengajuan"
                   class="filter-control" style="width: 100%; padding: 0 14px 0 44px;">
        </div>

        <?php include BASE_PATH . '/app/Views/staff/pengajuan-saya/partials/owner-filter.php'; ?>
    </form>

    <!-- Tabel -->
    <?php if (empty($documents)): ?>
        <div class="card" style="padding: 40px 24px; border-radius: 4px; background: #FFFFFF; border: 1px solid #E2E8F0; text-align: center; color: #5B6B82; font-size: 16px;">
            <?php if ($totalCount === 0): ?>
                Belum ada pengajuan yang ditarik.
            <?php else: ?>
                Tidak ada pengajuan yang cocok dengan pencarian atau filter Anda.
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 24px; border-radius: 4px; background: #FFFFFF; border: 1px solid #E2E8F0; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <div style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                <table class="table-signet table-docs" style="width: 100%; min-width: 1280px; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 2px solid #EDF2F7; background: #FAFAFA;">
                            <th style="<?= $thStyle ?> min-width: 280px;">Dokumen</th>
                            <th style="<?= $thStyle ?>">No. Pengajuan</th>
                            <th style="<?= $thStyle ?>">Tanggal Ajuan</th>
                            <th style="<?= $thStyle ?>">Atas Nama</th>
                            <th style="<?= $thStyle ?>">Alur</th>
                            <th style="<?= $thStyle ?>">Tanggal Ditarik</th>
                            <th style="<?= $thStyle ?> text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <tr style="border-bottom: 1px solid #F1F5F9;">
                                <!-- Dokumen -->
                                <td style="padding: 18px 24px; font-weight: 600; color: #1E293B; font-size: 16px;">
                                    <?php if (!empty($doc['mass'])): ?>
                                        <span style="display: inline-block; margin-bottom: 6px; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; background: #0C7D9E; color: #fff; white-space: nowrap;">Pengajuan Masal</span><br>
                                    <?php endif; ?>
                                    <div class="cell-2line" title="<?= e($doc['title']) ?>"><?= e($doc['title']) ?></div>
                                </td>

                                <!-- No. Pengajuan -->
                                <td style="padding: 18px 24px; color: #64748B; font-family: 'IBM Plex Mono', monospace; font-size: 16px; white-space: nowrap;">
                                    <?= e($doc['code']) ?>
                                </td>

                                <!-- Tanggal Ajuan -->
                                <td style="padding: 18px 24px; color: #475569; font-size: 16px; white-space: nowrap;">
                                    <?= e($doc['date_label']) ?>
                                </td>

                                <!-- Atas Nama -->
                                <td style="padding: 18px 24px; color: #475569; font-size: 16px;">
                                    <?php include BASE_PATH . '/app/Views/staff/pengajuan-saya/partials/owner-label.php'; ?>
                                </td>

                                <!-- Alur -->
                                <td style="padding: 18px 24px;">
                                    <div class="flow-chain">
                                        <?php foreach ($doc['steps'] as $index => $step): ?>
                                            <?php if ($index > 0): ?>
                                                <span class="flow-arrow" aria-hidden="true">&rarr;</span>
                                            <?php endif; ?>
                                            <span class="flow-chip <?= e($step['state']) ?>">
                                                <?php if ($step['state'] === 'done'): ?>
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                                <?php endif; ?>
                                                <span><?= e($step['label']) ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>

                                <!-- Tanggal Ditarik -->
                                <td style="padding: 18px 24px; color: #475569; font-size: 16px; white-space: nowrap;">
                                    <?= e($doc['withdrawn_label']) ?>
                                </td>

                                <!-- Aksi -->
                                <td style="padding: 18px 24px; white-space: nowrap; text-align: center;">
                                    <div style="display: inline-flex; align-items: center; gap: 16px;">
                                        <!-- Lihat Detail: satu halaman detail untuk semua status -->
                                        <a href="<?= base_url('/staff/pengajuan/' . (int) $doc['id']) ?>" style="display: inline-flex; align-items: center; gap: 6px; font-size: 15px; font-weight: 600; color: #0C7D9E; text-decoration: none;">
                                            <span>Lihat Detail</span>
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <polyline points="9 18 15 12 9 6"></polyline>
                                            </svg>
                                        </a>
                                        <!-- TODO: Halaman Ajukan Dokumen belum membaca parameter "from"; isi ulang form dari pengajuan ini nanti. -->
                                        <a href="<?= base_url('/staff/submissions/create?from=' . (int) $doc['id']) ?>"
                                           style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 36px; box-sizing: border-box; padding: 0 14px; font-size: 15px; font-weight: 600; border-radius: 4px; background: #0C7D9E; color: #FFFFFF; text-decoration: none; transition: background 0.2s;"
                                           onmouseover="this.style.background='#096A86'" onmouseout="this.style.background='#0C7D9E'">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M8 17.929H6c-1.105 0-2-.895-2-2V7c0-1.105.895-2 2-2h12c1.105 0 2 .895 2 2v8.929c0 1.105-.895 2-2 2h-2"/>
                                                <path d="M12 15V3M8 7l4-4 4 4"/>
                                            </svg>
                                            <span>Ajukan Ulang</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Footer -->
            <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; font-size: 16px; color: var(--text-secondary); flex-wrap: wrap; gap: 12px;">
                <div>Menampilkan <?= count($documents) ?> dari <?= (int) $totalCount ?> dokumen</div>
                <!-- TODO: Ganti dengan pagination asli saat data sudah dari database. -->
                <div style="display: flex; gap: 4px;">
                    <button type="button" class="btn" style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke);" disabled>&larr;</button>
                    <button type="button" class="btn btn-primary" style="padding: 6px 12px; font-size: 14px;">1</button>
                    <button type="button" class="btn" style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke);" disabled>&rarr;</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
