<?php
$documents     = $documents ?? [];
$totalCount    = $totalCount ?? count($documents);
$currentSearch = $currentSearch ?? '';
$currentOwner  = $currentOwner ?? 'all';
?>

<div class="staff-queue-container" style="display: flex; flex-direction: column; gap: 24px; width: 100%; box-sizing: border-box;">

    <!-- Header -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div style="min-width: 0; flex: 1 1 420px;">
            <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">
                Pengajuan Saya Perlu Revisi
            </h1>
            <p style="font-size: 17px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5; max-width: 680px;">
                Dokumen berstatus <strong>Perlu Revisi</strong> dapat diperbaiki langsung pada detail pengajuan; dokumen <strong>Ditolak Permanen</strong> bersifat final tanpa opsi unggah ulang.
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

    <!-- Pencarian & filter -->
    <form id="filterForm" action="<?= base_url('/staff/pengajuan-saya/perlu-revisi') ?>" method="GET"
          style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 0;">
        <div style="position: relative; min-width: min(280px, 100%); flex: 1 1 280px;">
            <img src="<?= asset('assets/icons/icon_search.svg') ?>" alt="" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; opacity: 0.5;">
            <input type="text" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama dokumen atau kode pengajuan"
                   class="filter-control" style="width: 100%; padding: 0 14px 0 44px;">
        </div>

        <?php include BASE_PATH . '/app/Views/staff/pengajuan-saya/partials/owner-filter.php'; ?>
    </form>

    <!-- Daftar kartu, atau kartu kosong bila tidak ada data -->
    <?php if (empty($documents)): ?>
        <div class="card" style="padding: 40px 24px; border-radius: 4px; background: #FFFFFF; border: 1px solid #E2E8F0; text-align: center; color: #5B6B82; font-size: 16px;">
            <?php if ($totalCount === 0): ?>
                Tidak ada dokumen yang perlu direvisi.
            <?php else: ?>
                Tidak ada pengajuan yang cocok dengan pencarian atau filter Anda.
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="revision-card-list">
            <?php foreach ($documents as $doc): ?>
                <?php $isRejectedTerminal = (($doc['status'] ?? '') === 'rejected'); ?>
                <div class="revision-card">
                    <!-- Judul, badge, dan meta -->
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;">
                        <div style="min-width: 0;">
                            <?php if (!empty($doc['mass'])): ?>
                                <span style="display: inline-block; margin-bottom: 6px; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; background: #0C7D9E; color: #fff; white-space: nowrap;">Pengajuan Massal</span><br>
                            <?php endif; ?>
                            <div style="font-size: 18px; font-weight: 700; color: #1E293B; line-height: 1.4;"><?= e($doc['title']) ?></div>
                            <div style="margin-top: 4px; font-size: 14px; color: #64748B; line-height: 1.5;">
                                <span style="font-family: 'IBM Plex Mono', monospace;"><?= e($doc['code']) ?></span>
                                · Diajukan <?= e($doc['date_label']) ?>
                                · <?php if ($doc['owner'] === 'internal'): ?>Surat internal jurusan<?php elseif ($doc['owner'] === 'lecturer'): ?>Dosen: <?= e($doc['owner_name']) ?><?php else: ?>Mahasiswa: <?= e($doc['owner_name']) ?><?= !empty($doc['owner_nim']) ? ' (' . e($doc['owner_nim']) . ')' : '' ?><?php endif; ?>
                            </div>
                        </div>
                        <?php if ($isRejectedTerminal): ?>
                            <span style="display: inline-flex; align-items: center; gap: 6px; flex-shrink: 0; padding: 4px 10px; border-radius: 4px; font-size: 13px; font-weight: 600; white-space: nowrap; background: #FEE2E2; color: #B91C1C; border: 1px solid #FECACA;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/></svg>
                                <span>Ditolak Permanen</span>
                            </span>
                        <?php else: ?>
                            <span style="display: inline-flex; align-items: center; gap: 6px; flex-shrink: 0; padding: 4px 10px; border-radius: 4px; font-size: 13px; font-weight: 600; white-space: nowrap; background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                                <span>Perlu Revisi</span>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Alasan penolakan / catatan revisi -->
                    <div class="revision-reason" style="margin-top: 16px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="<?= $isRejectedTerminal ? '#EF4444' : '#D97706' ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0; margin-top: 2px;">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 8v4M12 16h.01"/>
                        </svg>
                        <div style="min-width: 0;">
                            <div class="revision-reason__label"><?= $isRejectedTerminal ? 'Alasan penolakan permanen' : 'Catatan revisi' ?></div>
                            <div class="revision-reason__text"><?= e($doc['reason']) ?></div>
                            <div class="revision-reason__meta"><?= $isRejectedTerminal ? 'Ditolak oleh ' : 'Diminta revisi oleh ' ?><?= e($doc['rejected_by']) ?> · <?= e($doc['rejected_at_label']) ?></div>
                        </div>
                    </div>

                    <!-- Alur -->
                    <div class="flow-chain" style="margin-top: 14px;">
                        <?php foreach ($doc['steps'] as $index => $step): ?>
                            <?php if ($index > 0): ?>
                                <span class="flow-arrow" aria-hidden="true">&rarr;</span>
                            <?php endif; ?>
                            <span class="flow-chip <?= e($step['state']) ?>">
                                <?php if ($step['state'] === 'done'): ?>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                <?php elseif ($step['state'] === 'rejected'): ?>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                <?php endif; ?>
                                <span><?= e($step['label']) ?></span>
                            </span>
                        <?php endforeach; ?>
                    </div>

                    <!-- Aksi -->
                    <div style="display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 20px; margin-top: 16px;">
                        <!-- Lihat Detail: satu halaman detail untuk semua status -->
                        <a href="<?= base_url('/staff/pengajuan/' . (int) $doc['id']) ?>" style="display: inline-flex; align-items: center; gap: 6px; font-size: 16px; font-weight: 700; color: #0C7D9E; text-decoration: none; white-space: nowrap;">
                            <span>Lihat Detail</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="9 18 15 12 9 6"></polyline>
                            </svg>
                        </a>
                        <?php if (!$isRejectedTerminal): ?>
                            <a href="<?= base_url('/staff/pengajuan/' . (int) $doc['id']) ?>"
                               style="display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 44px; box-sizing: border-box; padding: 0 20px; font-weight: 600; font-size: 16px; border-radius: 8px; white-space: nowrap; background: #0C7D9E; color: #FFFFFF; text-decoration: none; transition: background 0.2s;"
                               onmouseover="this.style.background='#096A86'" onmouseout="this.style.background='#0C7D9E'">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M8 17.929H6c-1.105 0-2-.895-2-2V7c0-1.105.895-2 2-2h12c1.105 0 2 .895 2 2v8.929c0 1.105-.895 2-2 2h-2"/>
                                    <path d="M12 15V3M8 7l4-4 4 4"/>
                                </svg>
                                <span>Unggah Perbaikan</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Footer paginasi -->
        <div class="card" style="padding: 0 24px 20px; border-radius: 4px; background: #FFFFFF; border: 1px solid #E2E8F0;">
            <?php include BASE_PATH . '/app/Views/staff/pengajuan-saya/partials/pagination.php'; ?>
        </div>
    <?php endif; ?>
</div>
