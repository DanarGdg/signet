<?php
/**
 * View Permintaan Dosen - Staff TU
 * Sesuai Desain Figma:
 * - FULL: PERMINTAAN DOSEN
 * - POV: PERMINTAAN DOSEN - KOSONG
 * 
 * @var array $requests
 * @var array $counts
 * @var string $tab
 * @var string $search
 * @var string $docType
 * @var array<int, array{id:int, name:string}> $documentTypes
 * @var string $targetUnitLabel
 * @var array{page?:int, per_page?:int, total?:int, total_pages?:int} $pagination
 */
use App\Models\PermintaanDosen;

$documentTypes = is_array($documentTypes ?? null) ? $documentTypes : [];
$scope = ($scope ?? 'mine') === 'jurusan' ? 'jurusan' : 'mine';
$scopeCounts = is_array($scopeCounts ?? null) ? $scopeCounts : [
    'mine'    => (int) ($counts['semua_aktif'] ?? 0),
    'jurusan' => (int) ($counts['semua_aktif'] ?? 0),
];
$targetUnitLabel = trim((string) ($targetUnitLabel ?? 'Unit Belum Terpetakan'));
if ($targetUnitLabel === '') {
    $targetUnitLabel = 'Unit Belum Terpetakan';
}
$tzJakarta = new DateTimeZone('Asia/Jakarta');
?>

<div class="staff-queue-container" style="max-width: 1200px; margin: 0 auto; padding: 24px 20px;">
    <!-- Header Section (Figma Frame #296:15534) -->
    <div class="staff-page-header" style="margin-bottom: 24px;">
        <div>
            <h1 class="staff-page-title" style="font-size: 22px; font-weight: 700; color: #1E293B; margin: 0 0 6px 0;">Permintaan Dosen</h1>
            <p class="staff-page-subtitle" style="font-size: 13px; color: #64748B; margin: 0;">Permintaan pembuatan surat dari dosen</p>
        </div>
    </div>

    <!-- 3 Stat Metric Cards -->
    <div class="staff-stats-grid" style="margin-bottom: 24px;">
        <!-- Card 1: BARU -->
        <div class="staff-stat-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
            <div class="staff-stat-info">
                <span class="staff-stat-label" style="display: block; font-size: 11px; font-weight: 700; color: #64748B; letter-spacing: 0.5px; margin-bottom: 6px;">BARU</span>
                <span class="staff-stat-value" style="font-size: 24px; font-weight: 700; color: #0C7D9E;"><?= (int) ($counts['baru'] ?? 0) ?></span>
            </div>
            <div class="staff-stat-icon-wrapper" style="width: 44px; height: 44px; border-radius: 8px; background: #E6F4F8; display: flex; align-items: center; justify-content: center; color: #0C7D9E;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                </svg>
            </div>
        </div>

        <!-- Card 2: DIPROSES -->
        <div class="staff-stat-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
            <div class="staff-stat-info">
                <span class="staff-stat-label" style="display: block; font-size: 11px; font-weight: 700; color: #64748B; letter-spacing: 0.5px; margin-bottom: 6px;">DIPROSES</span>
                <span class="staff-stat-value" style="font-size: 24px; font-weight: 700; color: #0C7D9E;"><?= (int) ($counts['diproses'] ?? 0) ?></span>
            </div>
            <div class="staff-stat-icon-wrapper" style="width: 44px; height: 44px; border-radius: 8px; background: #E6F4F8; display: flex; align-items: center; justify-content: center; color: #0C7D9E;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="2" x2="12" y2="6"></line>
                    <line x1="12" y1="18" x2="12" y2="22"></line>
                    <line x1="4.93" y1="4.93" x2="7.76" y2="7.76"></line>
                    <line x1="16.24" y1="16.24" x2="19.07" y2="19.07"></line>
                    <line x1="2" y1="12" x2="6" y2="12"></line>
                    <line x1="18" y1="12" x2="22" y2="12"></line>
                    <line x1="4.93" y1="19.07" x2="7.76" y2="16.24"></line>
                    <line x1="16.24" y1="7.76" x2="19.07" y2="4.93"></line>
                </svg>
            </div>
        </div>

        <!-- Card 3: SELESAI BULAN INI -->
        <div class="staff-stat-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
            <div class="staff-stat-info">
                <span class="staff-stat-label" style="display: block; font-size: 11px; font-weight: 700; color: #64748B; letter-spacing: 0.5px; margin-bottom: 6px;">SELESAI BULAN INI</span>
                <span class="staff-stat-value" style="font-size: 24px; font-weight: 700; color: #0C7D9E;"><?= (int) ($counts['selesai_bulan_ini'] ?? 0) ?></span>
            </div>
            <div class="staff-stat-icon-wrapper" style="width: 44px; height: 44px; border-radius: 8px; background: #E6F4F8; display: flex; align-items: center; justify-content: center; color: #0C7D9E;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
        </div>
    </div>

    <!-- Tabs Bar -->
    <div class="staff-tabs-container" style="display: flex; gap: 8px; margin-bottom: 20px; border-bottom: 1px solid #E2E8F0; padding-bottom: 4px; overflow-x: auto;">
        <?php
            $tabBaseQuery = [];
            if ($scope === 'jurusan') {
                $tabBaseQuery['scope'] = 'jurusan';
            }
            if (!empty($search)) {
                $tabBaseQuery['search'] = $search;
            }
            if (!empty($docType) && $docType !== 'semua') {
                $tabBaseQuery['doc_type'] = $docType;
            }
            $tabs = [
                'semua_aktif' => ['label' => 'Semua Aktif', 'count' => $counts['semua_aktif'] ?? 0],
                'baru'        => ['label' => 'Baru',        'count' => $counts['baru'] ?? 0],
                'diproses'    => ['label' => 'Diproses',    'count' => $counts['diproses'] ?? 0],
                'selesai'     => ['label' => 'Selesai',     'count' => $counts['selesai'] ?? 0],
                'ditolak'     => ['label' => 'Ditolak',     'count' => $counts['ditolak'] ?? 0],
                'dibatalkan'  => ['label' => 'Dibatalkan',  'count' => $counts['dibatalkan'] ?? 0],
            ];
        ?>
        <?php foreach ($tabs as $key => $t): ?>
            <?php
                $isActive = ($tab === $key);
                $tabHref = base_url('/staff/permintaan-dosen?' . http_build_query(array_merge($tabBaseQuery, ['tab' => $key])));
            ?>
            <a href="<?= e($tabHref) ?>"
               style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 4px; font-size: 13px; font-weight: 500; text-decoration: none; white-space: nowrap; transition: all 0.15s; <?= $isActive ? 'background: #0C7D9E; color: #FFFFFF;' : 'color: #64748B; background: transparent;' ?>">
                <span><?= e($t['label']) ?></span>
                <?php if ($t['count'] !== null): ?>
                    <span style="font-size: 11px; font-weight: 600; padding: 1px 7px; border-radius: 10px; <?= $isActive ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #E2E8F0; color: #475569;' ?>">
                        <?= (int) $t['count'] ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Filter Bar (Search + Dropdown Jenis Dokumen + Filter Unit Tujuan) -->
    <div class="staff-filter-bar" style="display: flex; gap: 12px; align-items: center; margin-bottom: 20px; flex-wrap: wrap;">
        <form class="permintaan-filter-form" action="<?= base_url('/staff/permintaan-dosen') ?>" method="GET" style="display: flex; gap: 12px; width: 100%; margin: 0; flex-wrap: wrap; align-items: center;">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input type="hidden" name="scope" value="<?= e($scope) ?>">

            <!-- Search input -->
            <div class="permintaan-filter-search" style="flex: 1 1 260px; min-width: 0; position: relative;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%);">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari perihal atau nama dosen"
                       style="width: 100%; padding: 10px 16px 10px 40px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #1E293B; outline: none; font-family: inherit;">
            </div>

            <!-- Dropdown Jenis Surat (Dinamis) -->
            <div class="permintaan-filter-select" style="min-width: 170px;">
                <select name="doc_type" onchange="this.form.submit()" style="width: 100%; padding: 10px 14px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #475569; font-family: inherit; cursor: pointer;">
                    <option value="semua" <?= (string) $docType === 'semua' ? 'selected' : '' ?>>Jenis surat: Semua</option>
                    <?php foreach ($documentTypes as $dtOpt): ?>
                        <?php $dtId = (string) ($dtOpt['id'] ?? ''); ?>
                        <option value="<?= e($dtId) ?>" <?= (string) $docType === $dtId ? 'selected' : '' ?>><?= e((string) ($dtOpt['name'] ?? '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Filter Interaktif Unit Tujuan (Unit Saya / Semua di Jurusan) -->
            <?php
                $scopeLinkQuery = ['tab' => $tab];
                if (!empty($search)) {
                    $scopeLinkQuery['search'] = $search;
                }
                if (!empty($docType) && $docType !== 'semua') {
                    $scopeLinkQuery['doc_type'] = $docType;
                }
                $mineHref = base_url('/staff/permintaan-dosen?' . http_build_query(array_merge($scopeLinkQuery, ['scope' => 'mine'])));
                $jurusanHref = base_url('/staff/permintaan-dosen?' . http_build_query(array_merge($scopeLinkQuery, ['scope' => 'jurusan'])));
            ?>
            <div class="permintaan-filter-target" role="group" aria-label="Filter unit tujuan" title="<?= e($targetUnitLabel) ?>" style="display: inline-flex; align-items: center; padding: 3px; border: 1px solid #DDE3EC; border-radius: 6px; background: #F8FAFC; gap: 4px;">
                <a href="<?= e($mineHref) ?>"
                   style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 4px; font-size: 13px; font-weight: 600; text-decoration: none; white-space: nowrap; <?= $scope === 'mine' ? 'background: #0C7D9E; color: #FFFFFF;' : 'color: #475569; background: transparent;' ?>">
                    <span>Unit Saya</span>
                    <span style="font-size: 11px; font-weight: 600; padding: 1px 6px; border-radius: 10px; <?= $scope === 'mine' ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #E2E8F0; color: #475569;' ?>">
                        <?= (int) ($scopeCounts['mine'] ?? 0) ?>
                    </span>
                </a>
                <a href="<?= e($jurusanHref) ?>"
                   style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 4px; font-size: 13px; font-weight: 600; text-decoration: none; white-space: nowrap; <?= $scope === 'jurusan' ? 'background: #0C7D9E; color: #FFFFFF;' : 'color: #475569; background: transparent;' ?>">
                    <span>Semua di Jurusan</span>
                    <span style="font-size: 11px; font-weight: 600; padding: 1px 6px; border-radius: 10px; <?= $scope === 'jurusan' ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #E2E8F0; color: #475569;' ?>">
                        <?= (int) ($scopeCounts['jurusan'] ?? 0) ?>
                    </span>
                </a>
            </div>
        </form>
    </div>

    <!-- Content Table OR Empty State -->
    <?php if (empty($requests)): ?>
        <?php
            $hasActiveFilter = ($search !== '' || ($docType !== '' && $docType !== 'semua'));
            $emptyMessages = [
                'semua_aktif' => ['Belum ada permintaan aktif.', 'Permintaan pembuatan surat dari dosen yang perlu ditindaklanjuti akan muncul di sini.'],
                'baru'        => ['Belum ada permintaan baru.', 'Permintaan surat baru dari dosen akan muncul di sini.'],
                'diproses'    => ['Belum ada permintaan yang sedang diproses.', 'Permintaan yang sedang Anda kerjakan akan muncul di sini.'],
                'selesai'     => ['Belum ada permintaan yang selesai.', 'Permintaan yang telah selesai diproses atau dikirim akan muncul di sini.'],
                'ditolak'     => ['Belum ada permintaan yang ditolak.', 'Permintaan yang ditolak oleh Staff TU akan muncul di sini.'],
                'dibatalkan'  => ['Belum ada permintaan yang dibatalkan.', 'Permintaan yang dibatalkan oleh dosen akan muncul di sini.'],
            ];
            [$emptyTitle, $emptyDesc] = $hasActiveFilter
                ? ['Tidak ada permintaan yang cocok dengan filter.', 'Coba ubah kata kunci pencarian, jenis surat, atau cakupan unit.']
                : ($emptyMessages[$tab] ?? ['Belum ada permintaan dari dosen.', 'Permintaan pembuatan surat dari dosen akan muncul di sini.']);
        ?>
        <!-- Empty State Container -->
        <div class="staff-table-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 80px 20px; text-align: center;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: #E6F4F8; color: #0C7D9E; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline>
                    <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path>
                </svg>
            </div>
            <h3 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 6px 0;"><?= e($emptyTitle) ?></h3>
            <p style="font-size: 13px; color: #64748B; margin: 0;"><?= e($emptyDesc) ?></p>
        </div>
    <?php else: ?>
        <!-- Table Card (Foto 1) -->
        <div class="staff-table-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
            <div class="table-responsive">
                <table class="staff-table" style="width: 100%; min-width: 960px; border-collapse: collapse; text-align: left; font-size: 13px;">
                <thead>
                    <tr style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0; color: #64748B; font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">
                        <th style="padding: 14px 18px;">PERMINTAAN</th>
                        <th style="padding: 14px 18px;">DOSEN</th>
                        <th style="padding: 14px 18px;">LAMPIRAN</th>
                        <th style="padding: 14px 18px;">DIBUTUHKAN</th>
                        <th style="padding: 14px 18px;">STATUS</th>
                        <th style="padding: 14px 18px; text-align: right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req): ?>
                        <?php
                            $code = $req['request_code'] ?? '-';
                            $createdAtStr = !empty($req['created_at']) ? format_indo_date((string) $req['created_at'], false, true) : '-';
                            $neededByStr = !empty($req['needed_by']) ? format_indo_date((string) $req['needed_by'], false, false) : '-';
                            $attCount = (int) ($req['attachments_count'] ?? 0);
                            $firstAtt = (string) ($req['first_attachment_name'] ?? '');
                            $st = strtolower((string) ($req['status'] ?? 'baru'));
                            $isFinalRow = PermintaanDosen::isFinalStatus($st);

                            $rawTargetUnitName = trim((string) ($req['target_unit_name'] ?? ''));
                            $rawTargetUnitType = strtolower(trim((string) ($req['target_unit_type'] ?? 'prodi')));
                            $targetUnitBadge = $rawTargetUnitName !== ''
                                ? format_unit_label($rawTargetUnitName, $rawTargetUnitType === 'jurusan' ? 'Jurusan' : 'Prodi')
                                : '';

                            $recipientVal = trim((string) ($req['target_recipient'] ?? ''));
                            $purposeVal = trim((string) ($req['purpose'] ?? ''));
                            $snippetParts = [];
                            if ($recipientVal !== '') {
                                $snippetParts[] = 'Kepada: ' . $recipientVal;
                            }
                            if ($purposeVal !== '') {
                                $snippetParts[] = $purposeVal;
                            }
                            $perihalSnippet = '';
                            if ($snippetParts !== []) {
                                $joinedSnippet = implode(' — ', $snippetParts);
                                $perihalSnippet = function_exists('mb_strimwidth')
                                    ? mb_strimwidth($joinedSnippet, 0, 110, '...', 'UTF-8')
                                    : (strlen($joinedSnippet) > 110 ? substr($joinedSnippet, 0, 107) . '...' : $joinedSnippet);
                            }

                            $isUrgent = false;
                            $daysLeftText = '';
                            if (!$isFinalRow && !empty($req['needed_by'])) {
                                $targetDt = (new DateTimeImmutable((string) $req['needed_by'], $tzJakarta))->setTime(0, 0);
                                $todayDt = new DateTimeImmutable('today', $tzJakarta);
                                $daysLeft = (int) $todayDt->diff($targetDt)->format('%r%a');
                                $isUrgent = $daysLeft <= 3;
                                if ($daysLeft < 0) {
                                    $daysLeftText = 'Terlambat ' . abs($daysLeft) . ' hari';
                                } elseif ($daysLeft === 0) {
                                    $daysLeftText = 'Hari ini';
                                } else {
                                    $daysLeftText = $daysLeft . ' hari lagi';
                                }
                            }
                        ?>
                        <tr style="border-bottom: 1px solid #F1F5F9; transition: background 0.15s;">
                            <!-- PERMINTAAN -->
                            <td style="padding: 16px 18px; vertical-align: middle;">
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                                    <span style="font-weight: 600; color: #1E293B; font-size: 14px;">
                                        <?= e($req['title'] ?? '-') ?>
                                    </span>
                                    <?php if ($targetUnitBadge !== ''): ?>
                                        <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; white-space: nowrap;">
                                            <?= e($targetUnitBadge) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($perihalSnippet !== ''): ?>
                                    <div style="font-size: 12px; color: #475569; margin-bottom: 4px; line-height: 1.4;">
                                        <?= e($perihalSnippet) ?>
                                    </div>
                                <?php endif; ?>
                                <div style="font-size: 12px; color: #64748B;">
                                    <?= e($code) ?> · Diminta <?= e($createdAtStr) ?>
                                </div>
                            </td>

                            <!-- DOSEN -->
                            <td style="padding: 16px 18px; vertical-align: middle;">
                                <div style="font-weight: 600; color: #1E293B; font-size: 13px; margin-bottom: 2px;">
                                    <?= e($req['requester_name'] ?? '-') ?>
                                </div>
                                <div style="font-size: 12px; color: #64748B;">
                                    <?= e($req['requester_unit'] ?? '-') ?>
                                </div>
                            </td>

                            <!-- LAMPIRAN -->
                            <td style="padding: 16px 18px; vertical-align: middle;">
                                <div style="display: flex; align-items: center; gap: 6px; color: #475569; font-weight: 500; font-size: 13px; margin-bottom: 2px;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                    </svg>
                                    <span><?= $attCount ?> lampiran</span>
                                </div>
                                <?php if ($firstAtt !== ''): ?>
                                    <div style="font-size: 11px; color: #64748B;">
                                        <?= e($firstAtt) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- DIBUTUHKAN -->
                            <td style="padding: 16px 18px; vertical-align: middle;">
                                <div style="font-weight: 500; color: #1E293B; font-size: 13px; margin-bottom: 2px;">
                                    <?= e($neededByStr) ?>
                                </div>
                                <?php if (!$isFinalRow && $daysLeftText !== ''): ?>
                                    <?php if ($isUrgent): ?>
                                        <div style="font-size: 12px; color: #E11D48; display: flex; align-items: center; gap: 4px; font-weight: 500;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <polyline points="12 6 12 12 16 14"></polyline>
                                            </svg>
                                            <span><?= e($daysLeftText) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div style="font-size: 12px; color: #64748B;">
                                            <?= e($daysLeftText) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>

                            <!-- STATUS -->
                            <td style="padding: 16px 18px; vertical-align: middle;">
                                <?php if ($st === 'baru'): ?>
                                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                        </svg>
                                        <span>Baru</span>
                                    </span>
                                <?php elseif ($st === 'diproses'): ?>
                                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; background: #E6F4F8; color: #0C7D9E; border: 1px solid #BAE6FD;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="12" y1="8" x2="12" y2="12"></line>
                                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                        </svg>
                                        <span>Diproses</span>
                                    </span>
                                <?php elseif ($st === 'selesai'): ?>
                                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; background: #DCFCE7; color: #16A34A; border: 1px solid #BBF7D0;">
                                        <span>Selesai</span>
                                    </span>
                                <?php elseif (PermintaanDosen::isRejectedByStaff($req)): ?>
                                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA;">
                                        <span>Ditolak</span>
                                    </span>
                                <?php elseif (PermintaanDosen::isCancelledByDosen($req)): ?>
                                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;">
                                        <span>Dibatalkan</span>
                                    </span>
                                <?php else: ?>
                                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; background: #F1F5F9; color: #475569;">
                                        <span><?= e(ucfirst($st)) ?></span>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- AKSI -->
                            <td style="padding: 16px 18px; vertical-align: middle; text-align: right;">
                                <a href="<?= base_url('/staff/permintaan-dosen/' . ($req['id'] ?? 1)) ?>"
                                   style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #0C7D9E; color: #FFFFFF; font-size: 13px; font-weight: 600; border-radius: 4px; text-decoration: none; transition: background 0.15s;">
                                    <span>Buka</span>
                                    <span>&rarr;</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                </table>
            </div>

            <!-- Pagination / Footer Bar -->
            <?php
                $pg = $pagination ?? [];
                $itemCount = count($requests);
                $filteredCount = (int) ($pg['total'] ?? $itemCount);
                $currentPage = max(1, (int) ($pg['page'] ?? 1));
                $totalPages = max(1, (int) ($pg['total_pages'] ?? 1));
                $paginationPath = '/staff/permintaan-dosen';
                $itemLabel = 'permintaan';
                $queryParams = array_merge($tabBaseQuery, ['tab' => $tab]);
                $wrapperStyle = 'display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding: 14px 18px; border-top: 1px solid #E2E8F0; font-size: 13px; color: #64748B;';
                include BASE_PATH . '/app/Views/staff/pengajuan-saya/partials/pagination.php';
            ?>
        </div>
    <?php endif; ?>
</div>

