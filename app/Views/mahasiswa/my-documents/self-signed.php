<?php

$documents       = $documents ?? [];
$currentPeriod   = $currentPeriod ?? 'all';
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
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .filter-control:hover { border-color: #0C7D9E; }
    .filter-control:focus {
        border-color: #0C7D9E;
        box-shadow: 0 0 0 2px rgba(12, 125, 158, 0.15);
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

    /* Pill periode: ukuran sama untuk aktif maupun tidak */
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
    .cat-pill:hover { background: #F8FAFC; border-color: #0C7D9E; color: #0C7D9E; }
    .cat-pill.is-active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .cat-pill.is-active:hover { background: #096580; border-color: #096580; color: #fff; }
    .cat-pill__count {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 22px; height: 22px; padding: 0 6px; box-sizing: border-box;
        border-radius: 9999px; font-size: 13px; font-weight: 600;
        background: #F1F5F9; color: #5B6B82;
    }
    .cat-pill.is-active .cat-pill__count { background: #fff; color: var(--primary); }

    /* Tombol aksi tabel: warna & hover berbeda per aksi */
    .action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        box-sizing: border-box;
        border-radius: 4px;
        text-decoration: none;
        transition: background 0.2s, border-color 0.2s, color 0.2s;
    }
    .action-btn--primary {
        background: #0C7D9E;
        border: 1px solid #0C7D9E;
    }
    .action-btn--primary:hover {
        background: #096580;
        border-color: #096580;
    }
    .action-btn--ghost {
        background: var(--white);
        border: 1px solid var(--stroke);
        color: var(--primary);
    }
    .action-btn--ghost:hover {
        background: #F8FAFC;
        border-color: #0C7D9E;
        color: #0C7D9E;
    }
</style>

<div class="my-documents-container" style="display: flex; flex-direction: column; gap: 24px; width: 100%; box-sizing: border-box;">

    <!-- Header Section -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div style="min-width: 0; flex: 1 1 420px;">
            <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">
                Ditandatangani Sendiri
            </h1>
            <p style="font-size: 17px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5; max-width: 640px;">
                Dokumen yang Anda tandatangani sendiri tanpa melalui pemeriksaan admin.
            </p>
            <!-- Accent Line Horizontal -->
            <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
        </div>

        <a href="<?= base_url('/self-sign') ?>" class="btn btn-primary"
           style="display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 50px; box-sizing: border-box; padding: 0 28px; font-weight: 600; font-size: 16px; border-radius: 8px; white-space: nowrap; background: #0C7D9E; color: #FFFFFF; border: none; text-decoration: none; box-shadow: 0 2px 4px -2px rgba(0, 99, 126, 0.25), 0 4px 8px -2px rgba(0, 99, 126, 0.2); transition: background 0.2s;"
           onmouseover="this.style.background='#096A86'" onmouseout="this.style.background='#0C7D9E'">
            <img src="<?= asset('assets/icons/icon_ttd_dokumen.svg') ?>" alt="" style="width: 20px; height: 20px;">
            <span>Tandatangani Dokumen</span>
        </a>
    </div>

    <!-- Filter & Search Section (Figma #35:3489) -->
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <!-- Search & Dropdowns -->
            <form action="<?= base_url('/my-documents/self-signed') ?>" method="GET" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; flex: 1;">

                <!-- Search Input -->
                <div style="position: relative; min-width: min(280px, 100%); flex: 1 1 280px;">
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

                <!-- Dropdown Periode (Figma #35:3597) -->
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span class="filter-label">Periode</span>
                    <select name="period" onchange="this.form.submit()" class="filter-control" style="width: 180px;">
                        <option value="all" <?= $currentPeriod === 'all' ? 'selected' : '' ?>>Semua waktu</option>
                        <option value="30_days" <?= $currentPeriod === '30_days' ? 'selected' : '' ?>>30 hari terakhir</option>
                        <option value="older" <?= $currentPeriod === 'older' ? 'selected' : '' ?>>Lebih lama</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Period Tabs (Figma #35:3489) -->
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <?php
                $periodTabs = [
                    'all'     => 'Semua',
                    '30_days' => '30 hari terakhir',
                    'older'   => 'Lebih lama',
                ];
            ?>
            <?php foreach ($periodTabs as $pKey => $pLabel): ?>
                <?php
                    $isPActive   = ($currentPeriod === $pKey);
                    $queryParams = ['period' => $pKey];
                    if (!empty($currentSearch)) $queryParams['search'] = $currentSearch;
                    if (!empty($currentType)) $queryParams['type'] = $currentType;
                    $pUrl = base_url('/my-documents/self-signed?' . http_build_query($queryParams));
                ?>
                <a href="<?= $pUrl ?>" class="cat-pill<?= $isPActive ? ' is-active' : '' ?>">
                    <span><?= e($pLabel) ?></span>
                    <?php if ($pKey === 'all'): ?>
                        <span class="cat-pill__count"><?= count($documents) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Table or Empty State (Figma #35:3489) -->
    <?php if (empty($documents)): ?>
        <?php
            $title = 'Belum ada dokumen yang ditandatangani sendiri.';
            $message = 'Anda dapat menandatangani surat pernyataan atau berkas mandiri secara cepat menggunakan fitur TTD Mandiri.';
            $actionUrl = base_url('/self-sign');
            $actionText = 'Mulai Tanda Tangan Mandiri';
            include BASE_PATH . '/app/Views/components/empty-state.php';
        ?>
    <?php else: ?>
        <div class="card" style="padding: 24px; border-radius: 4px; background: #FFFFFF; border: 1px solid #E2E8F0; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <!-- Scroll horizontal, sama seperti halaman Selesai -->
            <div class="table-responsive" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                <table class="table-signet table-docs" style="width: max-content; min-width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 2px solid #EDF2F7; background: #FAFAFA;">
                            <th style="<?= $thStyle ?> min-width: 360px;">Perihal</th>
                            <th style="<?= $thStyle ?> min-width: 230px;">No. Dokumen</th>
                            <th style="<?= $thStyle ?> min-width: 260px;">Tanggal Ditandatangani</th>
                            <th style="<?= $thStyle ?> min-width: 150px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <?php
                                $rawName = $doc['title'];
                                if (!str_ends_with(strtolower($rawName), '.pdf')) {
                                    $displayFile = str_replace(' ', '_', $rawName) . '.pdf';
                                } else {
                                    $displayFile = $rawName;
                                }
                            ?>
                            <tr style="border-bottom: 1px solid #F1F5F9;">
                                <!-- Perihal (ikon file + nama file + ukuran) -->
                                <td style="padding: 18px 24px; min-width: 360px;">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div style="width: 36px; height: 36px; border-radius: 4px; background: #FEE2E2; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                <path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M14 2V8H20" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </div>
                                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; max-width: 340px;">
                                            <span style="font-weight: 600; color: #1E293B; font-size: 16px; line-height: 1.4; word-break: break-word;"><?= e($displayFile) ?></span>
                                            <span style="font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 4px; background: #F1F5F9; color: #475569; border: 1px solid #E2E8F0; white-space: nowrap;">
                                                340 KB
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- No. Dokumen -->
                                <td style="padding: 18px 24px; min-width: 230px; color: #0B1F3A; font-family: 'IBM Plex Mono', monospace; font-size: 16px; font-weight: 600; white-space: nowrap;">
                                    <?= e($doc['letter_number'] ?? $doc['submission_code'] ?? 'MND-' . date('Y') . '-' . str_pad($doc['id'], 4, '0', STR_PAD_LEFT)) ?>
                                </td>

                                <!-- Tanggal Ditandatangani -->
                                <td style="padding: 18px 24px; min-width: 260px; color: #475569; font-size: 16px; white-space: nowrap;">
                                    <?= formatTanggalIndoHari($doc['updated_at'] ?? $doc['created_at']) ?>
                                </td>

                                <!-- Aksi: tombol ikon, menyamping (Unduh, Detail) -->
                                <td style="padding: 18px 24px; min-width: 150px; white-space: nowrap; text-align: center;">
                                    <div style="display: inline-flex; align-items: center; flex-direction: row; gap: 8px;">
                                        <a href="<?= base_url('/documents/download/' . $doc['id']) ?>" title="Unduh" aria-label="Unduh"
                                           class="action-btn action-btn--primary">
                                            <img src="<?= asset('assets/icons/icon_unduh_btn.svg') ?>" alt="" style="width: 18px; height: 18px;">
                                        </a>
                                        <a href="<?= base_url('/my-documents/' . $doc['id']) ?>" title="Lihat Detail" aria-label="Lihat Detail"
                                           class="action-btn action-btn--ghost">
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

            <!-- Pagination Bar (Figma #35:3489) -->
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
