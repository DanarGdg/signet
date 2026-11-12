<?php

$documents       = $documents ?? [];
$currentCategory = $currentCategory ?? 'semua';
$currentSearch   = $currentSearch ?? '';

if (!function_exists('formatTanggalIndoHari')) {
    function formatTanggalIndoHari(string $date): string {
        $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $ts = strtotime($date);
        return $hari[(int) date('w', $ts)] . ', ' . date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }
}

$thStyle = 'padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap;';
?>

<style>
    /* Sorot baris saat kursor di atasnya, supaya mudah dibaca di tabel yang lebar */
    .table-docs tbody tr { transition: background 0.15s; }
    .table-docs tbody tr:hover { background: #F8FAFC; }
    .table-docs td { vertical-align: middle; }

    /* Kontrol filter: tinggi dan gaya seragam */
    .filter-control {
        height: 44px;
        box-sizing: border-box;
        border: 1px solid var(--stroke);
        border-radius: 4px;
        font-size: 15px;
        font-family: inherit;
        line-height: 1;
        background: var(--white);
        color: #0B1F3A;
        outline: none;
    }
    select.filter-control {
        padding: 0 40px 0 14px;
        cursor: pointer;
        -webkit-appearance: none;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2364748B' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
    }
    .filter-label { font-size: 15px; color: #5B6B82; white-space: nowrap; }

    /* Pill kategori: ukuran sama untuk aktif maupun tidak */
    .cat-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 40px;
        box-sizing: border-box;
        padding: 0 18px;
        border: 1px solid var(--stroke);
        border-radius: 4px;
        background: var(--white);
        color: #5B6B82;
        font-size: 15px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s;
    }
    .cat-pill.is-active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .cat-pill__count {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 22px; height: 22px; padding: 0 6px; box-sizing: border-box;
        border-radius: 9999px; font-size: 13px; font-weight: 600;
        background: #F1F5F9; color: #5B6B82;
    }
    .cat-pill.is-active .cat-pill__count { background: #fff; color: var(--primary); }
</style>

<div class="my-documents-container" style="display: flex; flex-direction: column; gap: 24px; width: 100%; box-sizing: border-box;">

    <!-- Header Section (Figma Node #30:2064 / #30:2151) -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1 style="font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0 0 6px 0; letter-spacing: -0.01em;">
                Selesai
            </h1>
            <p style="font-size: 14px; color: #5B6B82; margin: 0;">
                Unduh dokumen sah yang sudah ditandatangani, lengkap dengan QR verifikasi.
            </p>
        </div>
        <div>
            <a href="<?= base_url('/submissions/create') ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; height: 44px; box-sizing: border-box; padding: 0 22px; font-weight: 600; font-size: 15px; border-radius: 4px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                <span>Ajukan Dokumen</span>
            </a>
        </div>
    </div>

    <!-- Filter & Search Section (Figma #30:2064 / #30:2160) -->
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <!-- Search & Dropdowns -->
            <form action="<?= base_url('/my-documents/completed') ?>" method="GET" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; flex: 1;">
                <?php if (!empty($currentCategory) && $currentCategory !== 'semua'): ?>
                    <input type="hidden" name="category" value="<?= e($currentCategory) ?>">
                <?php endif; ?>

                <!-- Search Input -->
                <div style="position: relative; min-width: 280px; flex: 1 1 280px;">
                    <img src="<?= asset('assets/icons/icon_search.svg') ?>" alt="" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; opacity: 0.5;">
                    <input type="text" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama dokumen atau kode pengajuan"
                           class="filter-control" style="width: 100%; padding: 0 14px 0 44px;">
                </div>

                <!-- Dropdown Jenis Dokumen -->
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span class="filter-label">Jenis dokumen</span>
                    <select name="type" onchange="this.form.submit()" class="filter-control" style="width: 220px;">
                        <option value="">Semua</option>
                        <?php if (!empty($documentTypes)): ?>
                            <?php foreach ($documentTypes as $dt): ?>
                                <option value="<?= $dt['id'] ?>" <?= (isset($currentType) && $currentType == $dt['id']) ? 'selected' : '' ?>>
                                    <?= e($dt['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Dropdown Periode (Figma #30:2173) -->
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span class="filter-label">Periode</span>
                    <select name="period" onchange="this.form.submit()" class="filter-control" style="width: 180px;">
                        <option value="all" <?= (!isset($currentPeriod) || $currentPeriod === 'all') ? 'selected' : '' ?>>Semua waktu</option>
                        <option value="30_days" <?= (isset($currentPeriod) && $currentPeriod === '30_days') ? 'selected' : '' ?>>30 hari terakhir</option>
                        <option value="older" <?= (isset($currentPeriod) && $currentPeriod === 'older') ? 'selected' : '' ?>>Lebih lama</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Category Pills (Figma #30:2176) -->
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <?php
                $catPills = [
                    'semua'      => 'Semua',
                    'magang'     => 'Magang',
                    'keterangan' => 'Keterangan',
                    'kegiatan'   => 'Kegiatan',
                    'akademik'   => 'Akademik',
                ];
            ?>
            <?php foreach ($catPills as $cKey => $cLabel): ?>
                <?php
                    $isCatActive = ($currentCategory === $cKey);
                    $queryParams = [];
                    if ($cKey !== 'semua') $queryParams['category'] = $cKey;
                    if (!empty($currentSearch)) $queryParams['search'] = $currentSearch;
                    if (!empty($currentPeriod) && $currentPeriod !== 'all') $queryParams['period'] = $currentPeriod;
                    if (!empty($currentType)) $queryParams['type'] = $currentType;
                    $catUrl = base_url('/my-documents/completed' . (!empty($queryParams) ? '?' . http_build_query($queryParams) : ''));
                ?>
                <a href="<?= $catUrl ?>" class="cat-pill<?= $isCatActive ? ' is-active' : '' ?>">
                    <span><?= e($cLabel) ?></span>
                    <?php if ($cKey === 'semua'): ?>
                        <span class="cat-pill__count"><?= count($documents) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Table or Empty State (Figma #30:2064) -->
    <?php if (empty($documents)): ?>
        <?php
            $title = 'Belum ada dokumen yang selesai.';
            $message = 'Dokumen yang telah lengkap disetujui dan ditandatangani akan muncul di sini untuk dapat Anda unduh.';
            $actionUrl = base_url('/my-documents/in-progress');
            $actionText = 'Cek Progres Dokumen';
            include BASE_PATH . '/app/Views/components/empty-state.php';
        ?>
    <?php else: ?>
        <div class="card" style="padding: 24px; border-radius: 4px; background: #FFFFFF; border: 1px solid #E2E8F0; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <!-- Scroll horizontal, sama seperti Beranda -->
            <div style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                <table class="table-signet table-docs" style="width: max-content; min-width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 2px solid #EDF2F7; background: #FAFAFA;">
                            <th style="<?= $thStyle ?> min-width: 240px;">Perihal</th>
                            <th style="<?= $thStyle ?> min-width: 170px;">No. Pengajuan</th>
                            <th style="<?= $thStyle ?> min-width: 230px;">No. Dokumen Sah</th>
                            <th style="<?= $thStyle ?> min-width: 230px;">Tanggal Pengajuan</th>
                            <th style="<?= $thStyle ?> min-width: 200px;">Di ACC Oleh</th>
                            <th style="<?= $thStyle ?> min-width: 220px;">Ditandatangani Oleh</th>
                            <th style="<?= $thStyle ?> min-width: 230px;">Tanggal Selesai</th>
                            <th style="<?= $thStyle ?> min-width: 190px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <tr style="border-bottom: 1px solid #F1F5F9;">
                                <!-- Perihal -->
                                <td style="padding: 18px 24px; min-width: 240px; font-weight: 600; color: #1E293B; font-size: 16px;">
                                    <div style="max-width: 300px; line-height: 1.4;"><?= e($doc['title']) ?></div>
                                </td>

                                <!-- No. Pengajuan -->
                                <td style="padding: 18px 24px; min-width: 170px; color: #64748B; font-family: 'IBM Plex Mono', monospace; font-size: 16px; white-space: nowrap;">
                                    <?= e($doc['tracking_number'] ?? $doc['submission_code'] ?? '-') ?>
                                </td>

                                <!-- No. Dokumen Sah -->
                                <td style="padding: 18px 24px; min-width: 230px; color: #0B1F3A; font-family: 'IBM Plex Mono', monospace; font-size: 16px; font-weight: 600; white-space: nowrap;">
                                    <?= e($doc['letter_number'] ?? 'PNJ/TI/' . date('Y') . '/' . str_pad($doc['id'], 4, '0', STR_PAD_LEFT)) ?>
                                </td>

                                <!-- Tanggal Pengajuan -->
                                <td style="padding: 18px 24px; min-width: 230px; color: #475569; font-size: 16px; white-space: nowrap;">
                                    <?= formatTanggalIndoHari($doc['created_at']) ?>
                                </td>

                                <!-- Di ACC Oleh -->
                                <td style="padding: 18px 24px; min-width: 200px; white-space: nowrap;">
                                    <span style="display: inline-block; padding: 6px 12px; border-radius: 4px; font-size: 14px; font-weight: 500; background: #F1F5F9; color: #334155; border: 1px solid #E2E8F0;">
                                        <?= e($doc['assigned_staff_name'] ?? 'Admin Jurusan') ?>
                                    </span>
                                </td>

                                <!-- Ditandatangani Oleh -->
                                <td style="padding: 18px 24px; min-width: 220px; white-space: nowrap;">
                                    <span style="display: inline-block; padding: 6px 12px; border-radius: 4px; font-size: 14px; font-weight: 600; background: #DCFCE7; color: #15803D; border: 1px solid #BBF7D0;">
                                        <?= e($doc['target_signer_name'] ?? 'Ketua Jurusan') ?>
                                    </span>
                                </td>

                                <!-- Tanggal Selesai -->
                                <td style="padding: 18px 24px; min-width: 230px; color: #475569; font-size: 16px; white-space: nowrap;">
                                    <?= formatTanggalIndoHari($doc['updated_at'] ?? $doc['created_at']) ?>
                                </td>

                                <!-- Aksi: tombol ikon, menyamping (Unduh, Verifikasi, Detail) -->
                                <td style="padding: 18px 24px; min-width: 190px; white-space: nowrap; text-align: center;">
                                    <div style="display: inline-flex; align-items: center; flex-direction: row; gap: 8px;">
                                        <a href="<?= base_url('/documents/download/' . $doc['id']) ?>" title="Unduh" aria-label="Unduh"
                                           class="btn btn-primary" style="display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; padding: 0; border-radius: 4px;">
                                            <img src="<?= asset('assets/icons/icon_unduh_btn.svg') ?>" alt="" style="width: 18px; height: 18px;">
                                        </a>
                                        <a href="<?= base_url('/verify/' . ($doc['tracking_number'] ?? $doc['submission_code'])) ?>" title="Verifikasi Dokumen" aria-label="Verifikasi Dokumen"
                                           style="display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; background: var(--white); border: 1px solid var(--stroke); border-radius: 4px;">
                                            <img src="<?= asset('assets/icons/icon_btn_action2.svg') ?>" alt="" style="width: 20px; height: 20px;">
                                        </a>
                                        <a href="<?= base_url('/my-documents/' . $doc['id']) ?>" title="Lihat Detail" aria-label="Lihat Detail"
                                           style="display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; background: var(--white); border: 1px solid var(--stroke); color: var(--primary); text-decoration: none; border-radius: 4px;">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar (Figma #30:2064) -->
            <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; font-size: 16px; color: var(--text-secondary); flex-wrap: wrap; gap: 12px;">
                <div>Menampilkan <?= count($documents) ?> dari <?= count($documents) ?> dokumen</div>
                <div style="display: flex; gap: 4px;">
                    <button type="button" class="btn" style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke);" disabled>&larr;</button>
                    <button type="button" class="btn btn-primary" style="padding: 6px 12px; font-size: 14px;">1</button>
                    <button type="button" class="btn" style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke);" disabled>&rarr;</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
