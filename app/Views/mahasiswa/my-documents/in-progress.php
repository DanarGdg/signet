<?php

$documents     = $documents ?? [];
$counts        = $counts ?? [];
$currentStatus = $currentStatus ?? 'all';
$currentSearch = $currentSearch ?? '';

if (!function_exists('formatTanggalIndoHari')) {
    function formatTanggalIndoHari($date) {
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

    /* Lebar kolom dikunci (diatur lewat <colgroup>), tidak ikut panjang isi.
       min-width harus kira-kira sama dengan total lebar semua kolom (1580px). */
    .table-docs {
        table-layout: fixed !important;
        width: 100% !important;
        min-width: 1580px;
    }

    /* Sel teks maksimal 2 baris, sisanya dipotong dengan "..." */
    .cell-2line {
        line-height: 1.4;
        word-break: break-word;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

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
    select.filter-control:hover { border-color: #0C7D9E; }
    .filter-label { font-size: 15px; color: #5B6B82; white-space: nowrap; }

    /* Pill status: ukuran sama untuk aktif maupun tidak */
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
        white-space: nowrap;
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
</style>

<div class="my-documents-container" style="display: flex; flex-direction: column; gap: 24px; width: 100%; box-sizing: border-box;">

    <!-- Header -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div style="min-width: 0; flex: 1 1 420px;">
            <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">
                Dokumen Dalam Proses
            </h1>
            <p style="font-size: 17px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5; max-width: 640px;">
                Pantau posisi setiap dokumen yang sedang diperiksa dan ditandatangani.
            </p>
            <!-- Accent Line Horizontal -->
            <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
        </div>

        <a href="<?= base_url('/submissions/create') ?>" class="btn btn-primary"
           style="display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 50px; box-sizing: border-box; padding: 0 28px; font-weight: 600; font-size: 16px; border-radius: 8px; white-space: nowrap; background: #0C7D9E; color: #FFFFFF; border: none; text-decoration: none; box-shadow: 0 2px 4px -2px rgba(0, 99, 126, 0.25), 0 4px 8px -2px rgba(0, 99, 126, 0.2); transition: background 0.2s;"
           onmouseover="this.style.background='#096A86'" onmouseout="this.style.background='#0C7D9E'">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>Ajukan Dokumen</span>
        </a>
    </div>

    <!-- Filter & Search Section -->
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <!-- Search & Dropdown -->
            <form id="filterForm" action="<?= base_url('/my-documents/in-progress') ?>" method="GET" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; flex: 1; margin: 0;">
                <?php if (!empty($currentStatus) && $currentStatus !== 'all'): ?>
                    <input type="hidden" name="status" value="<?= e($currentStatus) ?>">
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
                                <option value="<?= $dt['id'] ?>" <?= (($currentType ?? '') == $dt['id']) ? 'selected' : '' ?>>
                                    <?= e($dt['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
            </form>
        </div>

        <!-- Status Tabs -->
        <div class="status-tabs" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <?php
                $tabs = [
                    'all'               => ['label' => 'Semua',               'count' => $counts['all'] ?? 0],
                    'submitted'         => ['label' => 'Diajukan',            'count' => $counts['submitted'] ?? 0],
                    'checking_staff'    => ['label' => 'Diperiksa TU',        'count' => $counts['checking_staff'] ?? 0],
                    'in_verification'   => ['label' => 'Menunggu Verifikasi', 'count' => $counts['in_verification'] ?? 0],
                    'waiting_signature' => ['label' => 'Menunggu TTD',        'count' => $counts['waiting_signature'] ?? 0],
                ];
            ?>
            <?php foreach ($tabs as $key => $tab): ?>
                <?php
                    $isActive = ($currentStatus === $key);
                    $queryArr = [];
                    if ($key !== 'all') $queryArr['status'] = $key;
                    if (!empty($currentSearch)) $queryArr['search'] = $currentSearch;
                    if (!empty($currentType)) $queryArr['type'] = $currentType;
                    $tabUrl = base_url('/my-documents/in-progress' . (!empty($queryArr) ? '?' . http_build_query($queryArr) : ''));
                ?>
                <a href="<?= $tabUrl ?>" class="cat-pill<?= $isActive ? ' is-active' : '' ?>">
                    <span><?= e($tab['label']) ?></span>
                    <span class="cat-pill__count"><?= (int) $tab['count'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Tabel / Empty State -->
    <?php if (empty($documents)): ?>
        <?php
            $title = 'Belum ada dokumen yang diproses.';
            $message = 'Dokumen yang Anda ajukan akan muncul di sini beserta posisinya.';
            $actionUrl = base_url('/submissions/create');
            $actionText = 'Ajukan Dokumen';
            include BASE_PATH . '/app/Views/components/empty-state.php';
        ?>
    <?php else: ?>
        <div class="card" style="padding: 24px; border-radius: 4px; background: #FFFFFF; border: 1px solid #E2E8F0; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <!-- Scroll horizontal, sama seperti Beranda -->
            <div style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                <table class="table-signet table-docs" style="border-collapse: collapse; text-align: left;">
                    <!-- Lebar kolom dikunci di sini. Total = 1580px (samakan dengan min-width di CSS) -->
                    <colgroup>
                        <col style="width: 260px;"> <!-- Perihal -->
                        <col style="width: 170px;"> <!-- No. Pengajuan -->
                        <col style="width: 290px;"> <!-- Tanggal Ajuan -->
                        <col style="width: 220px;"> <!-- Posisi Saat Ini -->
                        <col style="width: 200px;"> <!-- Penandatangan -->
                        <col style="width: 150px;"> <!-- Progres -->
                        <col style="width: 190px;"> <!-- Status -->
                        <col style="width: 100px;"> <!-- Aksi -->
                    </colgroup>
                    <thead>
                        <tr style="border-bottom: 2px solid #EDF2F7; background: #FAFAFA;">
                            <th style="<?= $thStyle ?>">Perihal</th>
                            <th style="<?= $thStyle ?>">No. Pengajuan</th>
                            <th style="<?= $thStyle ?>">Tanggal Ajuan</th>
                            <th style="<?= $thStyle ?>">Posisi Saat Ini</th>
                            <th style="<?= $thStyle ?>">Penandatangan</th>
                            <th style="<?= $thStyle ?>">Progres</th>
                            <th style="<?= $thStyle ?>">Status</th>
                            <th style="<?= $thStyle ?> text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <?php
                                $curr = (int) ($doc['current_step'] ?? 1);
                                $tot  = (int) ($doc['total_steps'] ?? 5);
                                $status = $doc['status'] ?? 'checking_staff';
                                $badge = match($status) {
                                    'submitted'         => ['label' => 'Diajukan',            'style' => 'background: #E8ECF4; color: #334155;'],
                                    'checking_staff'    => ['label' => 'Diperiksa TU',        'style' => 'background: #DCEFF5; color: #064559;'],
                                    'in_verification'   => ['label' => 'Menunggu Verifikasi', 'style' => 'background: #FEF3C7; color: #B45309;'],
                                    'waiting_signature' => ['label' => 'Menunggu TTD',        'style' => 'background: #FEF3C7; color: #B45309;'],
                                    default             => ['label' => $status,               'style' => 'background: #F1F5F9; color: #475569;'],
                                };
                                $isDirect  = !empty($doc['is_direct_to_lecturer']);
                                $positionRole = (string) ($doc['current_position_role'] ?? 'Belum ditentukan');
                                $signerRoles = array_values(array_filter(array_map(
                                    'trim',
                                    explode('|', (string) ($doc['target_signer_roles'] ?? ''))
                                )));
                            ?>
                            <tr style="border-bottom: 1px solid #F1F5F9;">
                                <!-- Perihal -->
                                <td style="padding: 18px 24px; font-weight: 600; color: #1E293B; font-size: 16px;">
                                    <?php if ($isDirect): ?>
                                        <span style="display: inline-block; margin-bottom: 6px; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; background: #0C7D9E; color: #fff; white-space: nowrap;">Langsung ke dosen</span><br>
                                    <?php endif; ?>
                                    <div class="cell-2line" title="<?= e($doc['title']) ?>"><?= e($doc['title']) ?></div>
                                </td>

                                <!-- No. Pengajuan -->
                                <td style="padding: 18px 24px; color: #64748B; font-family: 'IBM Plex Mono', monospace; font-size: 16px; white-space: nowrap;">
                                    <?= e($doc['tracking_number'] ?? $doc['submission_code'] ?? '-') ?>
                                </td>

                                <!-- Tanggal Ajuan (1 baris, seperti semula) -->
                                <td style="padding: 18px 24px; color: #475569; font-size: 16px; white-space: nowrap;">
                                    <?= formatTanggalIndoHari($doc['created_at']) ?>
                                </td>

                                <!-- Posisi Saat Ini (maks 2 baris) -->
                                <td style="padding: 18px 24px;">
                                    <span style="display: inline-flex; align-items: center; padding: 5px 10px; border-radius: 999px; background: #E0F2FE; color: #0369A1; font-size: 13px; font-weight: 600;">
                                        <?= e($positionRole) ?>
                                    </span>
                                </td>

                                <!-- Penandatangan (maks 2 baris) -->
                                <td style="padding: 18px 24px;">
                                    <?php if ($signerRoles !== []): ?>
                                        <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                            <?php foreach ($signerRoles as $role): ?>
                                                <span style="display: inline-flex; align-items: center; padding: 5px 10px; border-radius: 999px; background: #F1F5F9; color: #475569; font-size: 13px; font-weight: 600;">
                                                    <?= e($role) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #94A3B8;">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Progres -->
                                <td style="padding: 18px 24px; color: #475569; font-size: 16px; white-space: nowrap;">
                                    Langkah <?= $curr ?> dari <?= $tot ?>
                                </td>

                                <!-- Status -->
                                <td style="padding: 18px 24px;">
                                    <span style="display: inline-block; padding: 6px 12px; border-radius: 4px; font-size: 14px; font-weight: 600; white-space: nowrap; <?= $badge['style'] ?>">
                                        <?= e($badge['label']) ?>
                                    </span>
                                </td>

                                <!-- Aksi -->
                                <td style="padding: 18px 24px; white-space: nowrap; text-align: center;">
                                    <a href="<?= base_url('/my-documents/' . $doc['id']) ?>" title="Lihat Detail" aria-label="Lihat Detail"
                                       style="display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; background: #0C7D9E; border: 1px solid #0C7D9E; color: #FFFFFF; text-decoration: none; border-radius: 4px; transition: all 0.2s;" onmouseover="this.style.background='#096580'; this.style.borderColor='#096580'" onmouseout="this.style.background='#0C7D9E'; this.style.borderColor='#0C7D9E'">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Footer -->
            <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; font-size: 16px; color: var(--text-secondary); flex-wrap: wrap; gap: 12px;">
                <div>Menampilkan <?= count($documents) ?> dari <?= $counts['all'] ?? count($documents) ?> dokumen</div>
                <div style="display: flex; gap: 4px;">
                    <button type="button" class="btn" style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke);" disabled>&larr;</button>
                    <button type="button" class="btn btn-primary" style="padding: 6px 12px; font-size: 14px;">1</button>
                    <button type="button" class="btn" style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke);" disabled>&rarr;</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
