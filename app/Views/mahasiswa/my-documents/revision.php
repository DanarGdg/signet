<?php

$documents      = $documents ?? [];
$counts         = $counts ?? [];
$currentSearch  = $currentSearch ?? '';
$currentFilter  = $currentFilter ?? 'all';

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
if (!function_exists('formatTanggalIndoPanjang')) {
    function formatTanggalIndoPanjang(string $date): string {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $ts = strtotime($date);
        return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }
}

$thStyle = 'padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap;';
?>

<style>
    /* Kontrol filter: sama persis dengan halaman Dalam Proses */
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
    .cat-pill.is-active:hover { background: #096580; border-color: #096580; color: #fff; }
    .cat-pill.is-active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .cat-pill__count {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 22px; height: 22px; padding: 0 6px; box-sizing: border-box;
        border-radius: 9999px; font-size: 13px; font-weight: 600;
        background: #F1F5F9; color: #5B6B82;
    }
    .cat-pill.is-active .cat-pill__count { background: #fff; color: var(--primary); }
</style>

<div class="my-documents-container">
    <!-- Header Row (Figma Node #24:2291) -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 20px; margin-bottom: 24px;">
        <div style="min-width: 0; flex: 1 1 420px;">
            <h1 style="font-size: 32px; font-weight: 700; color: var(--text-primary); margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">
                Perlu Revisi
            </h1>
            <p style="font-size: 17px; color: var(--text-secondary); margin: 0 0 14px 0; line-height: 1.5; max-width: 640px;">
                Perbaiki dokumen sesuai alasan penolakan, lalu unggah ulang agar proses dilanjutkan.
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

    <!-- Filter & Search Section (sama seperti Dalam Proses) -->
    <div style="display: flex; flex-direction: column; gap: 16px; margin-bottom: 24px;">
        <!-- Search -->
        <form action="<?= base_url('/my-documents/revision') ?>" method="GET" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 0;">
            <?php if (!empty($currentFilter) && $currentFilter !== 'all'): ?>
                <input type="hidden" name="filter" value="<?= e($currentFilter) ?>">
            <?php endif; ?>

            <div style="position: relative; min-width: min(280px, 100%); flex: 1 1 280px;">
                <img src="<?= asset('assets/icons/icon_search.svg') ?>" alt="" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; opacity: 0.5;">
                <input type="text" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama dokumen atau kode pengajuan"
                       class="filter-control" style="width: 100%; padding: 0 14px 0 44px;">
            </div>
        </form>

        <!-- Tabs Filter (Figma #24:2393) -->
        <div class="status-tabs" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <?php
                $revTabs = [
                    'all'       => ['label' => 'Semua',          'count' => $counts['all'] ?? count($documents)],
                    'pemeriksa' => ['label' => 'Oleh Pemeriksa', 'count' => $counts['pemeriksa'] ?? 0],
                    'pejabat'   => ['label' => 'Oleh Pejabat',   'count' => $counts['pejabat'] ?? 0],
                ];
            ?>
            <?php foreach ($revTabs as $rKey => $rTab): ?>
                <?php
                    $isRActive = ($currentFilter === $rKey);
                    $queryArr = [];
                    if ($rKey !== 'all') $queryArr['filter'] = $rKey;
                    if (!empty($currentSearch)) $queryArr['search'] = $currentSearch;
                    $rUrl = base_url('/my-documents/revision' . (!empty($queryArr) ? '?' . http_build_query($queryArr) : ''));
                ?>
                <a href="<?= $rUrl ?>" class="cat-pill<?= $isRActive ? ' is-active' : '' ?>">
                    <span><?= e($rTab['label']) ?></span>
                    <span class="cat-pill__count"><?= (int) $rTab['count'] ?></span>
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
        <div class="card" style="padding: 24px; border-radius: 4px; background: #FFFFFF; border: 1px solid #E2E8F0; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <!-- Scroll horizontal, sama seperti Beranda -->
            <div class="table-responsive" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                <table class="table-signet" style="width: max-content; min-width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 2px solid #EDF2F7; background: #FAFAFA;">
                            <th style="<?= $thStyle ?> min-width: 240px;">Perihal</th>
                            <th style="<?= $thStyle ?> min-width: 170px;">No. Pengajuan</th>
                            <th style="<?= $thStyle ?> min-width: 230px;">Tanggal Ajuan</th>
                            <th style="<?= $thStyle ?> min-width: 220px;">Ditolak Oleh</th>
                            <th style="<?= $thStyle ?> min-width: 360px;">Catatan Revisi / Alasan</th>
                            <th style="<?= $thStyle ?> min-width: 240px;">Progres</th>
                            <th style="<?= $thStyle ?> min-width: 136px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <?php
                                $curr = (int) ($doc['current_step_display'] ?? $doc['current_step'] ?? 1);
                                $tot = max(1, (int) ($doc['total_steps'] ?? 1));
                            ?>
                            <tr style="border-bottom: 1px solid #F1F5F9; vertical-align: middle;">
                                <!-- Perihal -->
                                <td style="padding: 18px 24px; min-width: 240px; font-weight: 600; color: #1E293B; font-size: 16px;">
                                    <?= e($doc['title']) ?>
                                </td>

                                <!-- No Pengajuan -->
                                <td style="padding: 18px 24px; min-width: 170px; color: #64748B; font-family: 'IBM Plex Mono', monospace; font-size: 16px; white-space: nowrap;">
                                    <?= e($doc['tracking_number'] ?? $doc['submission_code'] ?? '-') ?>
                                </td>

                                <!-- Tanggal Ajuan -->
                                <td style="padding: 18px 24px; min-width: 230px; color: #475569; font-size: 16px; white-space: nowrap;">
                                    <?= formatTanggalIndoHari($doc['created_at']) ?>
                                </td>

                                <!-- Ditolak Oleh (Nama + Tanggal) -->
                                <td style="padding: 18px 24px; min-width: 220px;">
                                    <div style="font-weight: 600; color: #1E293B; font-size: 16px;">
                                        <?= e($doc['rejected_by_name'] ?? $doc['assigned_staff_name'] ?? 'Admin Prodi') ?>
                                    </div>
                                    <div style="color: #8A95A5; font-size: 14px; margin-top: 2px; white-space: nowrap;">
                                        <?= formatTanggalIndoPanjang($doc['rejected_at'] ?? $doc['updated_at']) ?>
                                    </div>
                                </td>

                                <!-- Catatan Revisi / Alasan -->
                                <?php $reason = $doc['rejection_reason'] ?? 'Terdapat bagian yang belum lengkap, mohon sesuaikan lalu unggah ulang.'; ?>
                                <td style="padding: 18px 24px; width: 360px; min-width: 360px; max-width: 360px;">
                                    <div style="background: #FFF1F2; border: 1px solid #FECDD3; border-left: 3px solid #EF4444; border-radius: 0 4px 4px 0; padding: 12px 16px; color: #9F1239; font-size: 16px; line-height: 1.6; font-weight: 500; width: 100%; box-sizing: border-box;">
                                        <!-- Satu baris saja; kelebihan jadi "..." (lengkapnya di halaman Lihat Detail) -->
                                        <div title="<?= e($reason) ?>" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <?= e($reason) ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- Progres -->
                                <td style="padding: 18px 24px; min-width: 240px; color: #475569; font-size: 16px; white-space: nowrap;">
                                    Berhenti di langkah <?= $curr ?> dari <?= $tot ?>
                                </td>

                                <!-- Aksi (Unggah Ulang & Lihat Detail) -->
                                <?php
                                    $isPermanentRejected = ($doc['status'] ?? '') === 'rejected'
                                        || ($doc['revision_origin'] ?? '') === 'rejected';
                                    $isApproverRevision = !$isPermanentRejected && (
                                        ($doc['revision_origin'] ?? '') === 'revision_from_approver'
                                        || !empty($doc['has_rejected_step'])
                                    );
                                ?>
                                <td style="padding: 18px 24px; min-width: 136px; white-space: nowrap; text-align: center;">
                                    <!-- Tombol ikon saja, tersusun menyamping -->
                                    <div style="display: inline-flex; align-items: center; flex-direction: row; gap: 8px;">
                                        <?php if ($isPermanentRejected): ?>
                                            <span title="Ditolak Permanen" style="display: inline-flex; align-items: center; padding: 6px 10px; border-radius: 4px; background: #FEE2E2; color: #991B1B; font-size: 12px; font-weight: 600;">
                                                Ditolak Permanen
                                            </span>
                                        <?php elseif ($isApproverRevision): ?>
                                            <span title="Revisi sedang ditinjau atau diperbaiki oleh Staff TU" style="display: inline-flex; align-items: center; padding: 6px 10px; border-radius: 4px; background: #FEF3C7; color: #92400E; font-size: 12px; font-weight: 600;">
                                                Ditinjau Staff TU
                                            </span>
                                        <?php else: ?>
                                            <button type="button" title="Unggah Ulang" aria-label="Unggah Ulang" onclick="openRevisionModal(<?= $doc['id'] ?>, '<?= e(addslashes($doc['title'])) ?>', '<?= e(addslashes($doc['tracking_number'] ?? $doc['submission_code'] ?? '')) ?>', '<?= e(addslashes($doc['rejection_reason'] ?? '')) ?>', '<?= e(addslashes($doc['rejected_by_name'] ?? 'Kaprodi Teknik Informatika')) ?>')"
                                                    class="btn btn-primary" style="display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; padding: 0; border-radius: 4px; cursor: pointer; background: #F59E0B; border: 1px solid #F59E0B; transition: background 0.2s, border-color 0.2s;" onmouseover="this.style.background='#D97706'; this.style.borderColor='#D97706'" onmouseout="this.style.background='#F59E0B'; this.style.borderColor='#F59E0B'">
                                                <img src="<?= asset('assets/icons/icon_upload_cloud.svg') ?>" alt="" style="width: 20px; height: 20px; filter: brightness(0) invert(1);">
                                            </button>
                                        <?php endif; ?>
                                        <a href="<?= base_url('/my-documents/' . $doc['id']) ?>" title="Lihat Detail" aria-label="Lihat Detail"
                                           style="display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; background: #0C7D9E; border: 1px solid #0C7D9E; color: #FFFFFF; text-decoration: none; border-radius: 4px; transition: all 0.2s;" onmouseover="this.style.background='#096580'; this.style.borderColor='#096580'" onmouseout="this.style.background='#0C7D9E'; this.style.borderColor='#0C7D9E'">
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

<!-- Modal Unggah Ulang Berkas Presisi Figma Node #24:2700 -->
<?php include BASE_PATH . '/app/Views/mahasiswa/my-documents/partials/modal-reupload.php'; ?>
