<?php
/**
 * View Arsip Surat - Staff TU
 * Sesuai Desain Figma:
 * - FULL: ARSIP SURAT
 * - POV: ARSIP SURAT
 * - FULL: ARSIP SURAT - PANEL DETAIL SURAT
 * - FULL: ARSIP SURAT - SURAT DIBATALKAN
 * - POV: ARSIP SURAT - EMPTY
 * 
 * @var array $archives
 * @var array $counts
 * @var string $tab
 * @var string $search
 * @var string $year
 * @var string $docType
 * @var string $prodi
 */
?>

<div class="staff-queue-container" style="max-width: 1200px; margin: 0 auto; padding: 24px 20px;">
    <!-- Header Section -->
    <div class="staff-page-header" style="margin-bottom: 24px;">
        <div>
            <h1 class="staff-page-title" style="font-size: 22px; font-weight: 700; color: #1E293B; margin: 0 0 6px 0;">Arsip Surat</h1>
            <p class="staff-page-subtitle" style="font-size: 13px; color: #64748B; margin: 0;">Periksa dan teruskan dokumen yang diajukan mahasiswa Teknik Informatika.</p>
        </div>
    </div>

    <!-- 4 Stat Metric Cards (Foto 1) -->
    <div class="staff-stats-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px;">
        <!-- Card 1: TOTAL SURAT -->
        <div class="staff-stat-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
            <div class="staff-stat-info">
                <span class="staff-stat-label" style="display: block; font-size: 11px; font-weight: 700; color: #64748B; letter-spacing: 0.5px; margin-bottom: 6px;">TOTAL SURAT</span>
                <span class="staff-stat-value" style="font-size: 24px; font-weight: 700; color: #0C7D9E;"><?= (int) ($counts['total_surat'] ?? 0) ?></span>
            </div>
            <div class="staff-stat-icon-wrapper" style="width: 44px; height: 44px; border-radius: 8px; background: #E6F4F8; display: flex; align-items: center; justify-content: center; color: #0C7D9E;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
            </div>
        </div>

        <!-- Card 2: BULAN INI -->
        <div class="staff-stat-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
            <div class="staff-stat-info">
                <span class="staff-stat-label" style="display: block; font-size: 11px; font-weight: 700; color: #64748B; letter-spacing: 0.5px; margin-bottom: 6px;">BULAN INI</span>
                <span class="staff-stat-value" style="font-size: 24px; font-weight: 700; color: #0C7D9E;"><?= (int) ($counts['bulan_ini'] ?? 0) ?></span>
            </div>
            <div class="staff-stat-icon-wrapper" style="width: 44px; height: 44px; border-radius: 8px; background: #E6F4F8; display: flex; align-items: center; justify-content: center; color: #0C7D9E;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
            </div>
        </div>

        <!-- Card 3: MENUNGGU TTD -->
        <div class="staff-stat-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
            <div class="staff-stat-info">
                <span class="staff-stat-label" style="display: block; font-size: 11px; font-weight: 700; color: #64748B; letter-spacing: 0.5px; margin-bottom: 6px;">MENUNGGU TTD</span>
                <span class="staff-stat-value" style="font-size: 24px; font-weight: 700; color: #0C7D9E;"><?= (int) ($counts['menunggu_ttd'] ?? 0) ?></span>
            </div>
            <div class="staff-stat-icon-wrapper" style="width: 44px; height: 44px; border-radius: 8px; background: #E6F4F8; display: flex; align-items: center; justify-content: center; color: #0C7D9E;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"></path>
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                </svg>
            </div>
        </div>

        <!-- Card 4: DIBATALKAN -->
        <div class="staff-stat-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
            <div class="staff-stat-info">
                <span class="staff-stat-label" style="display: block; font-size: 11px; font-weight: 700; color: #64748B; letter-spacing: 0.5px; margin-bottom: 6px;">DIBATALKAN</span>
                <span class="staff-stat-value" style="font-size: 24px; font-weight: 700; color: #0C7D9E;"><?= (int) ($counts['dibatalkan'] ?? 0) ?></span>
            </div>
            <div class="staff-stat-icon-wrapper" style="width: 44px; height: 44px; border-radius: 8px; background: #E6F4F8; display: flex; align-items: center; justify-content: center; color: #0C7D9E;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                </svg>
            </div>
        </div>
    </div>

    <!-- Filter Bar & Dropdowns (Foto 1) -->
    <div style="background: transparent; margin-bottom: 20px;">
        <form id="archiveFilterForm" action="<?= base_url('/staff/archive') ?>" method="GET" style="margin: 0; display: flex; flex-direction: column; gap: 12px;">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">

            <!-- Search input bar -->
            <div style="position: relative; width: 100%;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%);">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari nama dokumen atau kode pengajuan"
                       style="width: 100%; padding: 10px 16px 10px 40px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #1E293B; outline: none; font-family: inherit; box-sizing: border-box;">
            </div>

            <!-- Secondary filter row (Tahun, Jenis Dokumen, Prodi, Tanggal) -->
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                <!-- Tahun: 2026 -->
                <div style="min-width: 130px;">
                    <select name="year" onchange="this.form.submit()" style="width: 100%; padding: 9px 12px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #475569; font-family: inherit; cursor: pointer;">
                        <option value="2026" <?= $year === '2026' ? 'selected' : '' ?>>Tahun: 2026</option>
                        <option value="2025" <?= $year === '2025' ? 'selected' : '' ?>>Tahun: 2025</option>
                        <option value="semua" <?= $year === 'semua' ? 'selected' : '' ?>>Tahun: Semua</option>
                    </select>
                </div>

                <!-- Jenis dokumen: Semua -->
                <div style="min-width: 170px;">
                    <select name="doc_type" onchange="this.form.submit()" style="width: 100%; padding: 9px 12px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #475569; font-family: inherit; cursor: pointer;">
                        <option value="semua" <?= $docType === 'semua' ? 'selected' : '' ?>>Jenis dokumen: Semua</option>
                        <option value="keterangan" <?= $docType === 'keterangan' ? 'selected' : '' ?>>Surat Keterangan</option>
                        <option value="pengantar" <?= $docType === 'pengantar' ? 'selected' : '' ?>>Surat Pengantar</option>
                        <option value="rekomendasi" <?= $docType === 'rekomendasi' ? 'selected' : '' ?>>Surat Rekomendasi</option>
                        <option value="mbkm" <?= $docType === 'mbkm' ? 'selected' : '' ?>>Surat MBKM</option>
                        <option value="internal" <?= $docType === 'internal' ? 'selected' : '' ?>>Surat Peminjaman Ruang</option>
                        <option value="akademik" <?= $docType === 'akademik' ? 'selected' : '' ?>>Surat Keterangan Lulus</option>
                    </select>
                </div>

                <!-- Prodi: Semua prodi -->
                <div style="min-width: 160px;">
                    <select name="prodi" onchange="this.form.submit()" style="width: 100%; padding: 9px 12px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #475569; font-family: inherit; cursor: pointer;">
                        <option value="semua" <?= $prodi === 'semua' ? 'selected' : '' ?>>Prodi: Semua prodi</option>
                        <option value="ti" <?= $prodi === 'ti' ? 'selected' : '' ?>>Teknik Informatika</option>
                        <option value="tmd" <?= $prodi === 'tmd' ? 'selected' : '' ?>>Teknik Multimedia Digital</option>
                        <option value="rks" <?= $prodi === 'rks' ? 'selected' : '' ?>>Rekayasa Keamanan Siber</option>
                    </select>
                </div>

                <!-- Tanggal: Semua -->
                <div style="min-width: 160px;">
                    <div style="display: flex; align-items: center; gap: 6px; padding: 8px 12px; border: 1px solid #DDE3EC; border-radius: 4px; background: #FFFFFF; font-size: 13px; color: #475569;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>Tanggal: Semua</span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: auto;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Tabs Bar (Foto 1) -->
    <div class="staff-tabs-container" style="display: flex; gap: 8px; margin-bottom: 20px; border-bottom: 1px solid #E2E8F0; padding-bottom: 4px; overflow-x: auto;">
        <?php
            $tabQuery = [];
            if (!empty($search)) $tabQuery['search'] = $search;
            if (!empty($year) && $year !== '2026') $tabQuery['year'] = $year;
            if (!empty($docType) && $docType !== 'semua') $tabQuery['doc_type'] = $docType;
            if (!empty($prodi) && $prodi !== 'semua') $tabQuery['prodi'] = $prodi;

            $tabs = [
                'semua'        => ['label' => 'Semua',        'count' => $counts['tab_semua'] ?? 0],
                'menunggu_ttd' => ['label' => 'Menunggu TTD', 'count' => $counts['tab_menunggu_ttd'] ?? 0],
                'selesai'      => ['label' => 'Selesai',      'count' => $counts['tab_selesai'] ?? 0],
                'dibatalkan'   => ['label' => 'Dibatalkan',   'count' => $counts['tab_dibatalkan'] ?? 0],
            ];
        ?>
        <?php foreach ($tabs as $key => $t): ?>
            <?php
                $isActive = ($tab === $key);
                $tabUrl = base_url('/staff/archive?' . http_build_query(array_merge($tabQuery, ['tab' => $key])));
            ?>
            <a href="<?= $tabUrl ?>"
               style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 4px; font-size: 13px; font-weight: 500; text-decoration: none; white-space: nowrap; transition: all 0.15s; <?= $isActive ? 'background: #0C7D9E; color: #FFFFFF;' : 'color: #64748B; background: transparent;' ?>">
                <span><?= e($t['label']) ?></span>
                <span style="font-size: 11px; font-weight: 600; padding: 1px 7px; border-radius: 10px; <?= $isActive ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #E2E8F0; color: #475569;' ?>">
                    <?= (int) $t['count'] ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Table Card OR Empty State -->
    <?php if (empty($archives)): ?>
        <!-- Empty / Not Found State (Foto 5) -->
        <div class="staff-table-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 80px 20px; text-align: center;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: #E6F4F8; color: #0C7D9E; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
            </div>
            <h3 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 6px 0;">Nomor tidak ditemukan.</h3>
            <p style="font-size: 13px; color: #64748B; margin: 0 0 16px 0;">Periksa penulisan nomor atau ubah filter tahun dan prodi.</p>
            <a href="<?= base_url('/staff/archive') ?>" style="font-size: 13px; font-weight: 600; color: #0C7D9E; text-decoration: underline;">
                Hapus semua filter
            </a>
        </div>
    <?php else: ?>
        <!-- Table Card (Foto 1) -->
        <div class="staff-table-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05); overflow-x: auto;">
            <table class="staff-table" style="width: 100%; min-width: 1000px; border-collapse: collapse; text-align: left; font-size: 13px;">
                <thead>
                    <tr style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0; color: #64748B; font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">
                        <th style="padding: 14px 18px;">NO. SURAT</th>
                        <th style="padding: 14px 18px;">PERIHAL</th>
                        <th style="padding: 14px 18px;">PEMBUAT</th>
                        <th style="padding: 14px 18px;">PENANDATANGAN</th>
                        <th style="padding: 14px 18px;">TANGGAL TERBIT</th>
                        <th style="padding: 14px 18px;">STATUS</th>
                        <th style="padding: 14px 18px; text-align: right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($archives as $row): ?>
                        <?php
                            $st = $row['status'] ?? 'selesai';
                            $rowId = $row['id'] ?? 1;
                        ?>
                        <tr style="border-bottom: 1px solid #F1F5F9; transition: background 0.15s; cursor: pointer;" onclick="openArchiveDrawer(<?= (int)$rowId ?>)">
                            <!-- NO. SURAT -->
                            <td style="padding: 16px 18px; vertical-align: middle;">
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span style="font-family: monospace; font-weight: 600; color: #1E293B; font-size: 13px;">
                                        <?= e($row['letter_number']) ?>
                                    </span>
                                    <button type="button" onclick="event.stopPropagation(); copyToClipboard('<?= e($row['letter_number']) ?>')" title="Salin nomor surat"
                                            style="background: none; border: none; padding: 2px; cursor: pointer; color: #94A3B8; display: inline-flex; align-items: center;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                        </svg>
                                    </button>
                                </div>
                            </td>

                            <!-- PERIHAL -->
                            <td style="padding: 16px 18px; vertical-align: middle;">
                                <div style="font-weight: 600; color: #1E293B; margin-bottom: 4px; font-size: 13px;">
                                    <?= e($row['title']) ?>
                                </div>
                                <div>
                                    <span style="display: inline-block; padding: 1px 7px; border-radius: 4px; font-size: 11px; font-weight: 500; background: #E6F4F8; color: #0C7D9E;">
                                        <?= e($row['category']) ?>
                                    </span>
                                </div>
                            </td>

                            <!-- PEMBUAT -->
                            <td style="padding: 16px 18px; vertical-align: middle;">
                                <div style="font-weight: 600; color: #1E293B; font-size: 13px; margin-bottom: 2px;">
                                    <?= e($row['creator_name']) ?>
                                </div>
                                <div style="font-size: 11px; color: #64748B;">
                                    <?= e($row['creator_role']) ?>
                                </div>
                                <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;">
                                    Diperiksa: <?= e($row['checked_by']) ?>
                                </div>
                            </td>

                            <!-- PENANDATANGAN -->
                            <td style="padding: 16px 18px; vertical-align: middle;">
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <?php foreach ($row['signers'] as $signer): ?>
                                        <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 500; background: #F0FDF4; color: #166534; border: 1px solid #DCFCE7;">
                                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                            </svg>
                                            <span><?= e($signer) ?></span>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>

                            <!-- TANGGAL TERBIT -->
                            <td style="padding: 16px 18px; vertical-align: middle; color: #475569; font-size: 13px;">
                                <?= e($row['published_at'] ?? '-') ?>
                            </td>

                            <!-- STATUS -->
                            <td style="padding: 16px 18px; vertical-align: middle;">
                                <?php if ($st === 'menunggu_ttd'): ?>
                                    <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A;">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                        </svg>
                                        <span>Menunggu TTD</span>
                                    </span>
                                <?php elseif ($st === 'dibatalkan'): ?>
                                    <div>
                                        <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;">
                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                                            </svg>
                                            <span>Dibatalkan</span>
                                        </span>
                                        <?php if (!empty($row['cancel_reason'])): ?>
                                            <div style="font-size: 11px; color: #94A3B8; margin-top: 3px;">
                                                <?= e($row['cancel_reason']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; background: #DCFCE7; color: #16A34A; border: 1px solid #BBF7D0;">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                        <span>Selesai</span>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- AKSI -->
                            <td style="padding: 16px 18px; vertical-align: middle; text-align: right;" onclick="event.stopPropagation()">
                                <?php if (!empty($row['has_action_btn'])): ?>
                                    <button type="button" onclick="openArchiveDrawer(<?= (int)$rowId ?>)"
                                            style="padding: 7px 16px; background: #0C7D9E; color: #FFFFFF; font-size: 13px; font-weight: 600; border-radius: 4px; border: none; cursor: pointer; font-family: inherit;">
                                        Periksa
                                    </button>
                                <?php else: ?>
                                    <div style="display: inline-flex; align-items: center; gap: 8px;">
                                        <!-- Unduh Doc Icon -->
                                        <a href="<?= base_url('/documents/download/' . (int)$rowId) ?>" download title="Unduh Dokumen"
                                           style="width: 32px; height: 32px; border: 1px solid #DDE3EC; border-radius: 4px; background: #FFFFFF; color: #0C7D9E; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; cursor: pointer;">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14 2 14 8 20 8"></polyline>
                                            </svg>
                                        </a>

                                        <!-- Verification Icon -->
                                        <a href="<?= base_url('/verification?code=' . urlencode($row['letter_number'])) ?>" title="Verifikasi Keabsahan"
                                           style="width: 32px; height: 32px; border: 1px solid #DDE3EC; border-radius: 4px; background: #FFFFFF; color: #0C7D9E; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                            </svg>
                                        </a>

                                        <!-- Detail Drawer Eye Icon -->
                                        <button type="button" onclick="openArchiveDrawer(<?= (int)$rowId ?>)" title="Buka Detail"
                                                style="width: 32px; height: 32px; border: 1px solid #DDE3EC; border-radius: 4px; background: #FFFFFF; color: #0C7D9E; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Pagination / Footer Bar -->
            <?php
                $pg = $pagination ?? [];
                $currentPage = max(1, (int) ($pg['page'] ?? 1));
                $totalItems = (int) ($pg['total'] ?? count($archives));
                $totalPages = max(1, (int) ($pg['total_pages'] ?? 1));
                $pageQuery = array_merge($tabQuery, ['tab' => $tab]);
                $buildPageUrl = static fn(int $p): string => base_url('/staff/archive?' . http_build_query(array_merge($pageQuery, ['page' => $p])));
            ?>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 18px; border-top: 1px solid #E2E8F0; font-size: 13px; color: #64748B;">
                <div>
                    Menampilkan <?= count($archives) ?> dari <?= $totalItems ?> dokumen
                </div>
                <div style="display: flex; gap: 6px; align-items: center;">
                    <?php if ($currentPage > 1): ?>
                        <a href="<?= $buildPageUrl($currentPage - 1) ?>" style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border: 1px solid #DDE3EC; border-radius: 4px; color: #475569; text-decoration: none;">&lt;</a>
                    <?php else: ?>
                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border: 1px solid #DDE3EC; border-radius: 4px; color: #CBD5E1;">&lt;</span>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === $currentPage): ?>
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; background: #0C7D9E; color: #FFFFFF; border-radius: 4px; font-weight: 600;"><?= $p ?></span>
                        <?php elseif ($p <= 2 || $p >= $totalPages - 1 || abs($p - $currentPage) <= 1): ?>
                            <a href="<?= $buildPageUrl($p) ?>" style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border: 1px solid #DDE3EC; border-radius: 4px; color: #475569; text-decoration: none;"><?= $p ?></a>
                        <?php elseif ($p === 3 && $currentPage > 4): ?>
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; color: #94A3B8;">..</span>
                        <?php elseif ($p === $totalPages - 2 && $currentPage < $totalPages - 3): ?>
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; color: #94A3B8;">..</span>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a href="<?= $buildPageUrl($currentPage + 1) ?>" style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border: 1px solid #DDE3EC; border-radius: 4px; color: #475569; text-decoration: none;">&gt;</a>
                    <?php else: ?>
                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border: 1px solid #DDE3EC; border-radius: 4px; color: #CBD5E1;">&gt;</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- ======================================================== -->
<!-- Slide-over Drawer Panel Detail Surat (Foto 3 & Foto 4)  -->
<!-- ======================================================== -->
<div id="drawerOverlay" onclick="closeArchiveDrawer()"
     style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 1040; backdrop-filter: blur(1px); transition: opacity 0.2s;">
</div>

<div id="archiveDrawer"
     style="position: fixed; top: 0; right: -460px; width: 440px; max-width: 90vw; height: 100vh; background: #FFFFFF; z-index: 1050; box-shadow: -4px 0 25px rgba(0,0,0,0.15); display: flex; flex-direction: column; transition: right 0.25s cubic-bezier(0.4, 0, 0.2, 1); box-sizing: border-box;">
    
    <!-- Drawer Header -->
    <div style="padding: 20px 24px; border-bottom: 1px solid #E2E8F0; display: flex; justify-content: space-between; align-items: flex-start;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                <span id="dLetterNumber" style="font-family: monospace; font-size: 15px; font-weight: 700; color: #1E293B;">
                    -
                </span>
                <button type="button" onclick="copyDrawerNumber()" title="Salin nomor" style="background: none; border: none; padding: 2px; cursor: pointer; color: #94A3B8;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                    </svg>
                </button>
                <span id="dStatusBadge" style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #DCFCE7; color: #16A34A;">
                    &#10003; Selesai
                </span>
            </div>
            <div id="dHeaderSub" style="font-size: 12px; color: #64748B;">
                -
            </div>
        </div>
        <button type="button" onclick="closeArchiveDrawer()"
                style="background: none; border: none; font-size: 22px; color: #94A3B8; cursor: pointer; padding: 0; line-height: 1;">
            &times;
        </button>
    </div>

    <!-- Drawer Body (Scrollable) -->
    <div style="flex: 1; overflow-y: auto; padding: 24px; display: flex; flex-direction: column; gap: 20px;">
        <!-- Key-Value Metadata List -->
        <div style="display: flex; flex-direction: column; gap: 14px; font-size: 13px;">
            <div style="display: grid; grid-template-columns: 130px 1fr; gap: 12px;">
                <div style="color: #64748B;">Perihal</div>
                <div id="dSubject" style="color: #1E293B; font-weight: 500;">-</div>
            </div>

            <div style="display: grid; grid-template-columns: 130px 1fr; gap: 12px;">
                <div style="color: #64748B;">Pemohon</div>
                <div id="dCreator" style="color: #1E293B; font-weight: 500;">-</div>
            </div>

            <div style="display: grid; grid-template-columns: 130px 1fr; gap: 12px;">
                <div style="color: #64748B;">Prodi</div>
                <div id="dProdi" style="color: #1E293B;">-</div>
            </div>

            <div style="display: grid; grid-template-columns: 130px 1fr; gap: 12px;">
                <div style="color: #64748B;">Kelas & SMT</div>
                <div id="dClass" style="color: #1E293B;">-</div>
            </div>

            <div style="display: grid; grid-template-columns: 130px 1fr; gap: 12px;">
                <div style="color: #64748B;">Diperiksa oleh</div>
                <div id="dCheckedBy" style="color: #1E293B;">-</div>
            </div>

            <div style="display: grid; grid-template-columns: 130px 1fr; gap: 12px;">
                <div style="color: #64748B;">Nomor diambil</div>
                <div id="dNumberTaken" style="color: #1E293B; line-height: 1.4;">-</div>
            </div>

            <div style="display: grid; grid-template-columns: 130px 1fr; gap: 12px;">
                <div style="color: #64748B;">Berkas</div>
                <div id="dFile" style="color: #0C7D9E; font-weight: 500;">-</div>
            </div>
        </div>

        <!-- Alasan Pembatalan Box (Figma Frame #286:9496 - Tampil jika dibatalkan) -->
        <div id="dCancelBox" style="display: none; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 14px 16px;">
            <div style="display: flex; align-items: center; gap: 6px; color: #475569; font-size: 12px; font-weight: 700; margin-bottom: 6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span>Alasan pembatalan</span>
            </div>
            <div id="dCancelReason" style="font-size: 13px; color: #1E293B; margin-bottom: 4px;">-</div>
            <div id="dCancelBy" style="font-size: 11px; color: #64748B;">-</div>
        </div>

        <!-- Rantai Pengesahan Section -->
        <div>
            <h4 style="font-size: 13px; font-weight: 700; color: #1E293B; margin: 0 0 16px 0;">Rantai pengesahan</h4>

            <div id="dTimeline" style="position: relative; padding-left: 28px;">
                <!-- Timeline items injected dynamically via JS -->
            </div>
        </div>
    </div>

    <!-- Drawer Footer -->
    <div style="padding: 16px 24px; border-top: 1px solid #E2E8F0; background: #FFFFFF; display: flex; flex-direction: column; gap: 12px;">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            <!-- Unduh Dokumen Sah / Pratinjau Draf -->
            <a id="dDownloadBtn" href="#" target="_blank"
               style="display: flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 12px; background: #0C7D9E; color: #FFFFFF; font-size: 13px; font-weight: 600; border-radius: 4px; text-decoration: none; font-family: inherit;">
                <svg id="dDownloadIcon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span id="dDownloadLabel">Unduh Dokumen Sah</span>
            </a>

            <!-- Verifikasi Dokumen -->
            <a id="dVerifyBtn" href="<?= base_url('/verification') ?>"
               style="display: flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 12px; background: #FFFFFF; color: #0C7D9E; border: 1px solid #0C7D9E; font-size: 13px; font-weight: 600; border-radius: 4px; text-decoration: none;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
                <span>Verifikasi Dokumen</span>
            </a>
        </div>

        <!-- Salin Nomor -->
        <div style="text-align: center;">
            <a href="javascript:void(0)" onclick="copyDrawerNumber()"
               style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: #0C7D9E; text-decoration: none; cursor: pointer;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
                <span>Salin Nomor</span>
            </a>
        </div>
    </div>
</div>

<!-- Toast notification for copy -->
<div id="copyToast" style="display: none; position: fixed; bottom: 24px; right: 24px; background: #1E293B; color: #FFFFFF; font-size: 13px; padding: 10px 18px; border-radius: 4px; z-index: 2000; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
    Nomor surat disalin ke clipboard!
</div>

<script>
let currentDrawerNumber = '';

function openArchiveDrawer(id) {
    if (!id) return;

    // Reset drawer state with loading indication
    currentDrawerNumber = '';
    document.getElementById('dLetterNumber').textContent = 'Memuat...';
    document.getElementById('dHeaderSub').textContent = 'Memuat data arsip surat...';
    const badgeEl = document.getElementById('dStatusBadge');
    badgeEl.innerHTML = 'Memuat...';
    badgeEl.style.background = '#F1F5F9';
    badgeEl.style.color = '#64748B';
    document.getElementById('dCancelBox').style.display = 'none';

    document.getElementById('dSubject').textContent = '...';
    document.getElementById('dCreator').textContent = '...';
    document.getElementById('dProdi').textContent = '...';
    document.getElementById('dClass').textContent = '...';
    document.getElementById('dCheckedBy').textContent = '...';
    document.getElementById('dNumberTaken').textContent = '...';
    document.getElementById('dFile').textContent = '...';
    document.getElementById('dTimeline').innerHTML = '<div style="font-size: 13px; color: #64748B; padding: 12px 0;">Memuat rantai pengesahan...</div>';

    // Show overlay & drawer
    document.getElementById('drawerOverlay').style.display = 'block';
    document.getElementById('archiveDrawer').style.right = '0';

    fetch('<?= base_url('/staff/archive') ?>/' + id + '/drawer', {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    })
    .then(json => {
        if (!json || !json.success || !json.data) {
            throw new Error('Data dokumen tidak ditemukan');
        }
        populateDrawer(json.data);
    })
    .catch(err => {
        console.error('Gagal mengambil data drawer:', err);
        document.getElementById('dLetterNumber').textContent = '-';
        document.getElementById('dHeaderSub').textContent = 'Gagal memuat rincian arsip.';
        document.getElementById('dTimeline').innerHTML = '<div style="color: #EF4444; font-size: 13px; padding: 8px 0;">Gagal memuat rantai pengesahan dari server.</div>';
    });
}

function populateDrawer(item) {
    currentDrawerNumber = item.letter_number && item.letter_number !== '-' ? item.letter_number : '';
    document.getElementById('dLetterNumber').textContent = item.letter_number || '-';

    const badgeEl = document.getElementById('dStatusBadge');
    const cancelBox = document.getElementById('dCancelBox');
    const downloadBtn = document.getElementById('dDownloadBtn');
    const downloadLabel = document.getElementById('dDownloadLabel');

    const downloadUrl = item.download_url || ('<?= base_url('/documents/download') ?>/' + item.id);
    downloadBtn.href = downloadUrl;

    if (item.status === 'dibatalkan') {
        badgeEl.innerHTML = '&oslash; Dibatalkan';
        badgeEl.style.background = '#F1F5F9';
        badgeEl.style.color = '#475569';
        cancelBox.style.display = 'block';
        document.getElementById('dCancelReason').textContent = item.cancel_reason || 'Pengajuan ditolak atau dibatalkan.';
        document.getElementById('dCancelBy').textContent = (item.cancelled_by ? 'Dibatalkan oleh ' + item.cancelled_by : 'Dibatalkan') + (item.cancelled_at ? ' · ' + item.cancelled_at : '');
        document.getElementById('dHeaderSub').textContent = item.title + (item.cancelled_at ? ' · ' + item.cancelled_at : '');
        downloadLabel.textContent = 'Unduh Berkas';
    } else if (item.status === 'menunggu_ttd') {
        badgeEl.innerHTML = '&#9998; Menunggu TTD';
        badgeEl.style.background = '#FFFBEB';
        badgeEl.style.color = '#B45309';
        cancelBox.style.display = 'none';
        document.getElementById('dHeaderSub').textContent = item.title + ' · ' + (item.number_taken_info || 'Menunggu TTD Pejabat');
        downloadLabel.textContent = 'Pratinjau Draf';
    } else {
        badgeEl.innerHTML = '&#10003; Selesai';
        badgeEl.style.background = '#DCFCE7';
        badgeEl.style.color = '#16A34A';
        cancelBox.style.display = 'none';
        document.getElementById('dHeaderSub').textContent = item.title + (item.published_at ? ' · Terbit ' + item.published_at : '');
        downloadLabel.textContent = 'Unduh Dokumen Sah';
    }

    // Detail fields
    document.getElementById('dSubject').textContent = item.subject || item.title || '-';
    document.getElementById('dCreator').textContent = item.creator_name + (item.creator_nim && item.creator_nim !== '-' ? ' (' + item.creator_nim + ')' : '');
    document.getElementById('dProdi').textContent = item.prodi || '-';
    document.getElementById('dClass').textContent = item.class_smt || '-';
    document.getElementById('dCheckedBy').textContent = item.checked_by || 'Staff TU';
    document.getElementById('dNumberTaken').textContent = item.number_taken_info || '-';
    document.getElementById('dFile').textContent = (item.file_name || 'dokumen.pdf') + ' · ' + (item.file_size || '0 KB');
    document.getElementById('dVerifyBtn').href = '<?= base_url('/verification') ?>?code=' + encodeURIComponent(currentDrawerNumber);

    // Render timeline
    const timelineEl = document.getElementById('dTimeline');
    timelineEl.innerHTML = '<div style="position: absolute; left: 10px; top: 10px; bottom: 10px; width: 2px; background: #E2E8F0;"></div>';

    const steps = (Array.isArray(item.timeline) && item.timeline.length > 0) ? item.timeline : [
        {title: 'Diajukan', desc: (item.creator_name || 'Pemohon') + ' · Terdaftar di sistem', status: 'done'}
    ];

    steps.forEach((step, idx) => {
        const isLast = (idx === steps.length - 1);
        const itemDiv = document.createElement('div');
        itemDiv.style.position = 'relative';
        itemDiv.style.marginBottom = isLast ? '0' : '20px';

        let iconHtml = '';
        if (step.status === 'done') {
            iconHtml = '<div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">&#10003;</div>';
        } else if (step.status === 'rejected') {
            iconHtml = '<div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #EF4444; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold;">&times;</div>';
        } else if (step.status === 'current') {
            iconHtml = '<div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FFFFFF; border: 3px solid #0C7D9E; display: flex; align-items: center; justify-content: center;"><div style="width: 6px; height: 6px; border-radius: 50%; background: #F59E0B;"></div></div>';
        } else {
            iconHtml = '<div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FFFFFF; border: 2px solid #CBD5E1;"></div>';
        }

        const safeTitle = escapeHtml(step.title || '');
        const safeDesc = escapeHtml(step.desc || '');

        itemDiv.innerHTML = iconHtml + 
            '<div style="font-size: 13px; font-weight: 700; color: #1E293B;">' + safeTitle + '</div>' +
            '<div style="font-size: 12px; color: #64748B; margin-top: 2px;">' + safeDesc + '</div>';

        timelineEl.appendChild(itemDiv);
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function closeArchiveDrawer() {
    document.getElementById('archiveDrawer').style.right = '-460px';
    document.getElementById('drawerOverlay').style.display = 'none';
}

function copyToClipboard(text) {
    if (!text || text === '-') {
        showToast('Nomor surat belum tersedia');
        return;
    }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
            showToast('Nomor surat disalin ke clipboard!');
        }).catch(() => {
            fallbackCopy(text);
        });
    } else {
        fallbackCopy(text);
    }
}

function fallbackCopy(text) {
    const dummy = document.createElement('textarea');
    dummy.value = text;
    document.body.appendChild(dummy);
    dummy.select();
    try {
        document.execCommand('copy');
        showToast('Nomor surat disalin ke clipboard!');
    } catch (e) {
        showToast('Gagal menyalin nomor surat');
    }
    document.body.removeChild(dummy);
}

function copyDrawerNumber() {
    if (currentDrawerNumber) {
        copyToClipboard(currentDrawerNumber);
    } else {
        showToast('Nomor surat belum tersedia');
    }
}

function showToast(message) {
    const toast = document.getElementById('copyToast');
    if (toast) {
        if (message) toast.textContent = message;
        toast.style.display = 'block';
        setTimeout(() => {
            toast.style.display = 'none';
        }, 2200);
    }
}
</script>
