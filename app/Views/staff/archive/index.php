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
 * @var string $datePreset
 * @var string $dateFrom
 * @var string $dateTo
 * @var array<int, array{id:int, name:string, code?:string}> $documentTypes
 * @var array<int, array{id:int, code:string, name:string}> $prodiOptions
 * @var bool $showProdiFilter
 * @var string $unitType
 * @var string $academicUnitName
 * @var string $jurusanName
 */
$documentTypes = is_array($documentTypes ?? null) ? $documentTypes : [];
$prodiOptions = is_array($prodiOptions ?? null) ? $prodiOptions : [];
$showProdiFilter = (bool) ($showProdiFilter ?? false);
$unitType = strtolower(trim((string) ($unitType ?? 'prodi')));
$academicUnitName = trim((string) ($academicUnitName ?? ''));
$jurusanName = trim((string) ($jurusanName ?? ''));
$archiveBasePath = (string) ($archiveBasePath ?? '/staff/archive');
$defaultYear = (string) ($defaultYear ?? (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y'));
$yearOptions = is_array($yearOptions ?? null) && $yearOptions !== [] ? $yearOptions : [$defaultYear];
$isUnitUnmapped = (bool) ($isUnitUnmapped ?? false);
$datePreset = strtolower(trim((string) ($datePreset ?? 'semua')));
if (!in_array($datePreset, ['semua', 'today', '7d', '30d', 'this_month', 'custom'], true)) {
    $datePreset = 'semua';
}
$dateFrom = trim((string) ($dateFrom ?? ''));
$dateTo = trim((string) ($dateTo ?? ''));
$dateResolvedFrom = trim((string) ($dateResolvedFrom ?? $dateFrom));
$dateResolvedTo = trim((string) ($dateResolvedTo ?? $dateTo));
if ($datePreset === 'custom' && $dateFrom === '' && $dateTo === '') {
    $datePreset = 'semua';
}

$formatShortDateId = static function (string $ymd, bool $includeYear = true): string {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) {
        return $ymd;
    }
    $months = [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
    ];
    $mon = $months[$m[2]] ?? $m[2];
    return $includeYear ? "{$m[3]} {$mon} {$m[1]}" : "{$m[3]} {$mon}";
};

$datePresetLabels = [
    'semua'      => 'Semua',
    'today'      => 'Hari ini',
    '7d'         => '7 hari terakhir',
    '30d'        => '30 hari terakhir',
    'this_month' => 'Bulan ini',
];

if ($datePreset === 'custom') {
    if ($dateFrom !== '' && $dateTo !== '') {
        if ($dateFrom === $dateTo) {
            $dateTriggerText = $formatShortDateId($dateFrom, true);
        } elseif (substr($dateFrom, 0, 4) === substr($dateTo, 0, 4)) {
            $dateTriggerText = $formatShortDateId($dateFrom, false) . ' – ' . $formatShortDateId($dateTo, true);
        } else {
            $dateTriggerText = $formatShortDateId($dateFrom, true) . ' – ' . $formatShortDateId($dateTo, true);
        }
    } elseif ($dateFrom !== '') {
        $dateTriggerText = 'Mulai ' . $formatShortDateId($dateFrom, true);
    } else {
        $dateTriggerText = 'Sampai ' . $formatShortDateId($dateTo, true);
    }
} else {
    $dateTriggerText = $datePresetLabels[$datePreset] ?? 'Semua';
}
$dateTriggerLabel = 'Tanggal: ' . $dateTriggerText;
$isDateFilterActive = ($datePreset !== 'semua');

$formatJurusanLabel = static function (string $name): string {
    return preg_match('/^jurusan\b/i', $name) ? $name : 'Jurusan ' . $name;
};

if ($unitType === 'jurusan' && $academicUnitName !== '') {
    $archiveSubtitle = 'Kelola dan telusuri arsip surat resmi di lingkungan ' . $formatJurusanLabel($academicUnitName) . '.';
} elseif ($academicUnitName !== '') {
    $prodiDisplay = preg_match('/^(program\s+studi|prodi)\b/i', $academicUnitName)
        ? $academicUnitName
        : 'Program Studi ' . $academicUnitName;
    $jurusanDisplay = $jurusanName !== '' ? $formatJurusanLabel($jurusanName) : '';
    $archiveSubtitle = 'Kelola dan telusuri arsip surat resmi mahasiswa ' . $prodiDisplay
        . ($jurusanDisplay !== '' && strcasecmp($jurusanDisplay, $prodiDisplay) !== 0 ? ' serta dosen ' . $jurusanDisplay : '')
        . '.';
} else {
    $archiveSubtitle = 'Kelola dan telusuri arsip surat resmi di lingkungan Unit Akademik Anda.';
}
?>

<div class="staff-queue-container" style="max-width: 1200px; margin: 0 auto; padding: 24px 20px;">
    <!-- Header Section -->
    <div class="staff-page-header" style="margin-bottom: 24px;">
        <div>
            <h1 class="staff-page-title" style="font-size: 22px; font-weight: 700; color: #1E293B; margin: 0 0 6px 0;">Arsip Surat</h1>
            <p class="staff-page-subtitle" style="font-size: 13px; color: #64748B; margin: 0;"><?= e($archiveSubtitle) ?></p>
        </div>
    </div>

    <?php if ($isUnitUnmapped): ?>
        <div role="alert" style="margin-bottom: 20px; padding: 14px 16px; border-radius: 6px; background: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; font-size: 13px; line-height: 1.5;">
            <strong>Unit Akademik Belum Terpetakan:</strong> Akun Staff TU Anda belum terhubung ke Unit Akademik. Hubungi Master Admin untuk pemetaan unit agar data arsip dapat ditampilkan.
        </div>
    <?php endif; ?>

    <!-- 4 Stat Metric Cards (Foto 1) -->
    <div class="staff-stats-grid archive-stats-grid">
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
        <form id="archiveFilterForm" action="<?= base_url($archiveBasePath) ?>" method="GET" style="margin: 0; display: flex; flex-direction: column; gap: 12px;">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input type="hidden" name="date_preset" id="archiveDatePresetInput" value="<?= e($datePreset) ?>" data-resolved-from="<?= e($dateResolvedFrom) ?>" data-resolved-to="<?= e($dateResolvedTo) ?>">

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
            <div class="archive-filter-row">
                <!-- Tahun (Dinamis) -->
                <div style="min-width: 130px;">
                    <select id="archiveYearSelect" name="year" style="width: 100%; padding: 9px 12px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #475569; font-family: inherit; cursor: pointer;">
                        <?php foreach ($yearOptions as $yOpt): ?>
                            <?php $yStr = (string) $yOpt; ?>
                            <option value="<?= e($yStr) ?>" <?= (string) $year === $yStr ? 'selected' : '' ?>>Tahun: <?= e($yStr) ?></option>
                        <?php endforeach; ?>
                        <option value="semua" <?= (string) $year === 'semua' ? 'selected' : '' ?>>Tahun: Semua</option>
                    </select>
                </div>

                <!-- Jenis dokumen: Semua -->
                <div style="min-width: 170px;">
                    <select name="doc_type" onchange="this.form.submit()" style="width: 100%; padding: 9px 12px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #475569; font-family: inherit; cursor: pointer;">
                        <option value="semua" <?= (string) $docType === 'semua' ? 'selected' : '' ?>>Jenis dokumen: Semua</option>
                        <?php foreach ($documentTypes as $dtOption): ?>
                            <?php $dtId = (string) ($dtOption['id'] ?? ''); ?>
                            <option value="<?= e($dtId) ?>" <?= (string) $docType === $dtId ? 'selected' : '' ?>><?= e((string) ($dtOption['name'] ?? '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($showProdiFilter): ?>
                <!-- Prodi: Semua prodi (khusus Staff TU Jurusan) -->
                <div style="min-width: 160px;">
                    <select name="prodi" onchange="this.form.submit()" style="width: 100%; padding: 9px 12px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #475569; font-family: inherit; cursor: pointer;">
                        <option value="semua" <?= (string) $prodi === 'semua' ? 'selected' : '' ?>>Prodi: Semua prodi</option>
                        <?php foreach ($prodiOptions as $po): ?>
                            <?php
                                $poId = (string) ($po['id'] ?? '');
                                $poCode = (string) ($po['code'] ?? '');
                                $isProdiSelected = ((string) $prodi === $poId) || ($poCode !== '' && strcasecmp((string) $prodi, $poCode) === 0);
                            ?>
                            <option value="<?= e($poId) ?>" <?= $isProdiSelected ? 'selected' : '' ?>><?= e((string) ($po['name'] ?? '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <!-- Tanggal: Popover Preset Cepat & Rentang Kustom -->
                <div class="archive-date-filter" id="archiveDateFilterWrapper">
                    <button type="button"
                            id="archiveDateTrigger"
                            class="archive-date-trigger<?= $isDateFilterActive ? ' is-active' : '' ?>"
                            aria-haspopup="dialog"
                            aria-expanded="false"
                            aria-controls="archiveDatePopover">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span class="archive-date-trigger-label"><?= e($dateTriggerLabel) ?></span>
                        <svg class="archive-date-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: auto; flex-shrink: 0;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>

                    <div id="archiveDatePopover" class="archive-date-popover" role="dialog" aria-label="Filter Tanggal Arsip" hidden>
                        <div class="archive-date-section-title">Preset Cepat</div>
                        <div class="archive-date-presets">
                            <?php foreach ($datePresetLabels as $presetKey => $presetLabel): ?>
                                <?php $isPresetSelected = ($datePreset === $presetKey); ?>
                                <button type="button"
                                        class="archive-date-preset-btn<?= $isPresetSelected ? ' is-selected' : '' ?>"
                                        data-date-preset="<?= e($presetKey) ?>"
                                        aria-pressed="<?= $isPresetSelected ? 'true' : 'false' ?>">
                                    <span><?= e($presetLabel) ?></span>
                                    <?php if ($isPresetSelected): ?>
                                        <span class="archive-date-preset-check" aria-hidden="true">&#10003;</span>
                                    <?php endif; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <div class="archive-date-divider"></div>

                        <div class="archive-date-section-title">Rentang Kustom</div>
                        <div class="archive-date-custom-grid">
                            <div class="archive-date-field">
                                <label for="archiveDateFrom">Dari</label>
                                <input type="date"
                                       id="archiveDateFrom"
                                       name="date_from"
                                       value="<?= e($dateFrom) ?>"
                                       data-initial-value="<?= e($dateFrom) ?>">
                            </div>
                            <div class="archive-date-field">
                                <label for="archiveDateTo">Sampai</label>
                                <input type="date"
                                       id="archiveDateTo"
                                       name="date_to"
                                       value="<?= e($dateTo) ?>"
                                       data-initial-value="<?= e($dateTo) ?>">
                            </div>
                        </div>
                        <div class="archive-date-actions">
                            <button type="button" id="archiveDateResetBtn" class="archive-date-btn-reset">Reset</button>
                            <button type="button" id="archiveDateApplyBtn" class="archive-date-btn-apply">Terapkan</button>
                        </div>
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
            if (!empty($year) && $year !== $defaultYear) $tabQuery['year'] = $year;
            if (!empty($docType) && $docType !== 'semua') $tabQuery['doc_type'] = $docType;
            if ($showProdiFilter && !empty($prodi) && $prodi !== 'semua') $tabQuery['prodi'] = $prodi;
            if ($datePreset !== 'semua') {
                $tabQuery['date_preset'] = $datePreset;
                if ($datePreset === 'custom') {
                    if ($dateFrom !== '') $tabQuery['date_from'] = $dateFrom;
                    if ($dateTo !== '') $tabQuery['date_to'] = $dateTo;
                }
            }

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
                $tabUrl = base_url($archiveBasePath . '?' . http_build_query(array_merge($tabQuery, ['tab' => $key])));
            ?>
            <a href="<?= e($tabUrl) ?>"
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
        <?php
            $hasActiveFilter = ($tab !== 'semua')
                || ($search !== '')
                || ((string) $year !== $defaultYear)
                || ((string) $docType !== 'semua')
                || ($showProdiFilter && (string) $prodi !== 'semua')
                || $isDateFilterActive;
        ?>
        <!-- Empty / Not Found State (Foto 5) -->
        <div class="staff-table-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 80px 20px; text-align: center;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: #E6F4F8; color: #0C7D9E; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
            </div>
            <?php if ($hasActiveFilter): ?>
                <h3 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 6px 0;">Arsip tidak ditemukan.</h3>
                <p style="font-size: 13px; color: #64748B; margin: 0 0 16px 0;"><?= $showProdiFilter ? 'Periksa kata kunci atau ubah filter tahun, jenis dokumen, prodi, dan tanggal.' : 'Periksa kata kunci atau ubah filter tahun, jenis dokumen, dan tanggal.' ?></p>
                <a href="<?= base_url($archiveBasePath) ?>" style="font-size: 13px; font-weight: 600; color: #0C7D9E; text-decoration: underline;">
                    Hapus semua filter
                </a>
            <?php else: ?>
                <h3 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 6px 0;">Belum ada arsip surat.</h3>
                <p style="font-size: 13px; color: #64748B; margin: 0;">Arsip surat resmi yang diterbitkan, menunggu tanda tangan, atau dibatalkan akan muncul di sini.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Table Card (Foto 1) -->
        <div class="staff-table-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
            <div class="table-responsive">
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
                                    <button type="button" class="js-copy-letter-btn" data-letter-number="<?= e($row['letter_number']) ?>" title="Salin nomor surat"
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
                                <?php if (empty($row['signers'])): ?>
                                    <span style="color: #94A3B8; font-size: 12px;">-</span>
                                <?php else: ?>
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
                                <?php endif; ?>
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
                                            <span><?= e($row['status_label'] ?? 'Dibatalkan') ?></span>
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
                                        <?php
                                            $rowVerifyCode = trim((string) ($row['verification_code'] ?? ''));
                                            if ($rowVerifyCode === '' || $rowVerifyCode === '-') {
                                                $rowLetterNum = trim((string) ($row['letter_number'] ?? ''));
                                                $rowSubCode = trim((string) ($row['submission_code'] ?? ''));
                                                $rowVerifyCode = ($rowLetterNum !== '' && $rowLetterNum !== '-') ? $rowLetterNum : $rowSubCode;
                                            }
                                            $rowVerifyUrl = $rowVerifyCode !== ''
                                                ? base_url('/verification?code=' . urlencode($rowVerifyCode))
                                                : base_url('/verification');
                                        ?>
                                        <a href="<?= e($rowVerifyUrl) ?>" title="Verifikasi Keabsahan"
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
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <!-- Pagination / Footer Bar -->
            <?php
                $pg = $pagination ?? [];
                $itemCount = count($archives);
                $filteredCount = (int) ($pg['total'] ?? $itemCount);
                $currentPage = max(1, (int) ($pg['page'] ?? 1));
                $totalPages = max(1, (int) ($pg['total_pages'] ?? 1));
                $paginationPath = $archiveBasePath;
                $queryParams = array_merge($tabQuery, ['tab' => $tab]);
                $wrapperStyle = 'display: flex; justify-content: space-between; align-items: center; padding: 14px 18px; border-top: 1px solid #E2E8F0; font-size: 13px; color: #64748B; flex-wrap: wrap; gap: 12px;';
                include BASE_PATH . '/app/Views/staff/pengajuan-saya/partials/pagination.php';
            ?>
        </div>
    <?php endif; ?>
</div>

<!-- ======================================================== -->
<!-- Slide-over Drawer Panel Detail Surat (Foto 3 & Foto 4)  -->
<!-- ======================================================== -->
<div id="drawerOverlay" onclick="closeArchiveDrawer()"
     style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 1040; backdrop-filter: blur(1px); transition: opacity 0.2s;">
</div>

<div id="archiveDrawer" class="archive-drawer"
     style="right: -460px;">
    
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
            <div class="archive-kv-row">
                <div style="color: #64748B;">Perihal</div>
                <div id="dSubject" style="color: #1E293B; font-weight: 500;">-</div>
            </div>

            <div class="archive-kv-row">
                <div style="color: #64748B;">Pemohon</div>
                <div id="dCreator" style="color: #1E293B; font-weight: 500;">-</div>
            </div>

            <div class="archive-kv-row">
                <div style="color: #64748B;">Prodi</div>
                <div id="dProdi" style="color: #1E293B;">-</div>
            </div>

            <div class="archive-kv-row">
                <div style="color: #64748B;">Kelas & SMT</div>
                <div id="dClass" style="color: #1E293B;">-</div>
            </div>

            <div class="archive-kv-row">
                <div style="color: #64748B;">Diperiksa oleh</div>
                <div id="dCheckedBy" style="color: #1E293B;">-</div>
            </div>

            <div class="archive-kv-row">
                <div style="color: #64748B;">Nomor diambil</div>
                <div id="dNumberTaken" style="color: #1E293B; line-height: 1.4;">-</div>
            </div>

            <div class="archive-kv-row">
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
        <div class="archive-drawer-footer-actions">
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
let activeDrawerRequestSeq = 0;
let toastTimer = null;

document.addEventListener('click', function (e) {
    const copyBtn = e.target.closest('.js-copy-letter-btn');
    if (copyBtn) {
        e.stopPropagation();
        copyToClipboard(copyBtn.getAttribute('data-letter-number') || '');
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    const popover = document.getElementById('archiveDatePopover');
    if (popover && !popover.hidden) return;
    const overlay = document.getElementById('drawerOverlay');
    if (overlay && overlay.style.display === 'block') {
        closeArchiveDrawer();
    }
});

function openArchiveDrawer(id) {
    if (!id) return;
    const requestSeq = ++activeDrawerRequestSeq;

    // Reset drawer state with loading indication
    currentDrawerNumber = '';
    document.getElementById('dLetterNumber').textContent = 'Memuat...';
    document.getElementById('dHeaderSub').textContent = 'Memuat data arsip surat...';
    const badgeEl = document.getElementById('dStatusBadge');
    badgeEl.innerHTML = 'Memuat...';
    badgeEl.style.background = '#F1F5F9';
    badgeEl.style.color = '#64748B';
    document.getElementById('dCancelBox').style.display = 'none';
    document.getElementById('dCancelReason').textContent = '-';
    document.getElementById('dCancelBy').textContent = '-';
    document.getElementById('dDownloadBtn').href = '#';
    document.getElementById('dDownloadLabel').textContent = 'Unduh Dokumen Sah';
    document.getElementById('dVerifyBtn').href = '<?= base_url('/verification') ?>';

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

    fetch('<?= base_url($archiveBasePath) ?>/' + encodeURIComponent(String(id)) + '/drawer', {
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
        if (requestSeq !== activeDrawerRequestSeq) return;
        if (!json || !json.success || !json.data) {
            throw new Error('Data dokumen tidak ditemukan');
        }
        populateDrawer(json.data);
    })
    .catch(err => {
        if (requestSeq !== activeDrawerRequestSeq) return;
        console.error('Gagal mengambil data drawer:', err);
        document.getElementById('dLetterNumber').textContent = '-';
        document.getElementById('dHeaderSub').textContent = 'Gagal memuat rincian arsip.';
        document.getElementById('dTimeline').innerHTML = '<div style="color: #EF4444; font-size: 13px; padding: 8px 0;">Gagal memuat rantai pengesahan dari server.</div>';
    });
}

function populateDrawer(item) {
    const hasOfficialNumber = Boolean(item.letter_number && String(item.letter_number).trim() !== '' && String(item.letter_number).trim() !== '-');
    const submissionCode = (item.submission_code && String(item.submission_code).trim() !== '' && String(item.submission_code).trim() !== '-')
        ? String(item.submission_code).trim()
        : '';
    const verificationCode = (item.verification_code && String(item.verification_code).trim() !== '' && String(item.verification_code).trim() !== '-')
        ? String(item.verification_code).trim()
        : (hasOfficialNumber ? String(item.letter_number).trim() : submissionCode);

    currentDrawerNumber = hasOfficialNumber ? String(item.letter_number).trim() : '';
    document.getElementById('dLetterNumber').textContent = item.letter_number || '-';

    const badgeEl = document.getElementById('dStatusBadge');
    const cancelBox = document.getElementById('dCancelBox');
    const downloadBtn = document.getElementById('dDownloadBtn');
    const downloadLabel = document.getElementById('dDownloadLabel');

    const downloadUrl = item.download_url || ('<?= base_url('/documents/download') ?>/' + item.id);
    const previewUrl = item.preview_url || ('<?= base_url('/documents/preview') ?>/' + item.id);

    if (item.status === 'dibatalkan') {
        const statusText = item.status_label || 'Dibatalkan';
        badgeEl.textContent = '\u2298 ' + statusText;
        badgeEl.style.background = '#F1F5F9';
        badgeEl.style.color = '#475569';
        cancelBox.style.display = 'block';
        document.getElementById('dCancelReason').textContent = item.cancel_reason || 'Pengajuan ditolak atau dibatalkan.';
        document.getElementById('dCancelBy').textContent = (item.cancelled_by ? statusText + ' oleh ' + item.cancelled_by : statusText) + (item.cancelled_at ? ' · ' + item.cancelled_at : '');
        document.getElementById('dHeaderSub').textContent = item.title + (item.cancelled_at ? ' · ' + item.cancelled_at : '');
        downloadBtn.href = downloadUrl;
        downloadLabel.textContent = 'Unduh Berkas';
    } else if (item.status === 'menunggu_ttd') {
        badgeEl.innerHTML = '&#9998; Menunggu TTD';
        badgeEl.style.background = '#FFFBEB';
        badgeEl.style.color = '#B45309';
        cancelBox.style.display = 'none';
        document.getElementById('dHeaderSub').textContent = item.title + ' · ' + (item.number_taken_info || 'Menunggu TTD Pejabat');
        downloadBtn.href = previewUrl;
        downloadBtn.removeAttribute('download');
        downloadBtn.setAttribute('target', '_blank');
        downloadBtn.setAttribute('rel', 'noopener');
        downloadLabel.textContent = 'Pratinjau Draf';
    } else {
        badgeEl.innerHTML = '&#10003; Selesai';
        badgeEl.style.background = '#DCFCE7';
        badgeEl.style.color = '#16A34A';
        cancelBox.style.display = 'none';
        document.getElementById('dHeaderSub').textContent = item.title + (item.published_at ? ' · Terbit ' + item.published_at : '');
        downloadBtn.href = downloadUrl;
        downloadLabel.textContent = 'Unduh Dokumen Sah';
    }

    // Detail fields
    document.getElementById('dSubject').textContent = item.subject || item.title || '-';
    document.getElementById('dCreator').textContent = item.creator_name + (item.creator_nim && item.creator_nim !== '-' ? ' (' + item.creator_nim + ')' : '');
    document.getElementById('dProdi').textContent = item.prodi || '-';
    document.getElementById('dClass').textContent = item.class_smt || '-';
    document.getElementById('dCheckedBy').textContent = item.checked_by || '-';
    document.getElementById('dNumberTaken').textContent = item.number_taken_info || '-';
    document.getElementById('dFile').textContent = (item.file_name || 'dokumen.pdf') + ' · ' + (item.file_size || '0 KB');
    document.getElementById('dVerifyBtn').href = verificationCode
        ? ('<?= base_url('/verification') ?>?code=' + encodeURIComponent(verificationCode))
        : '<?= base_url('/verification') ?>';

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
        if (toastTimer) {
            clearTimeout(toastTimer);
            toastTimer = null;
        }
        if (message) toast.textContent = message;
        toast.style.display = 'block';
        toastTimer = setTimeout(() => {
            toast.style.display = 'none';
            toastTimer = null;
        }, 2200);
    }
}

(function initArchiveDatePopover() {
    const wrapper = document.getElementById('archiveDateFilterWrapper');
    const trigger = document.getElementById('archiveDateTrigger');
    const popover = document.getElementById('archiveDatePopover');
    const form = document.getElementById('archiveFilterForm');
    const presetInput = document.getElementById('archiveDatePresetInput');
    const fromInput = document.getElementById('archiveDateFrom');
    const toInput = document.getElementById('archiveDateTo');
    const applyBtn = document.getElementById('archiveDateApplyBtn');
    const resetBtn = document.getElementById('archiveDateResetBtn');
    const yearSelect = document.getElementById('archiveYearSelect');

    if (!wrapper || !trigger || !popover || !form || !presetInput || !fromInput || !toInput) {
        return;
    }

    if (yearSelect) {
        yearSelect.addEventListener('change', function () {
            const chosenYear = (yearSelect.value || '').trim();
            const activePreset = (presetInput.value || 'semua').trim();
            if (chosenYear !== 'semua' && activePreset !== 'semua') {
                const resolvedFrom = (presetInput.getAttribute('data-resolved-from') || '').trim();
                const resolvedTo = (presetInput.getAttribute('data-resolved-to') || '').trim();
                const fitsChosenYear = resolvedFrom !== ''
                    && resolvedTo !== ''
                    && resolvedFrom.slice(0, 4) === chosenYear
                    && resolvedTo.slice(0, 4) === chosenYear;
                if (!fitsChosenYear) {
                    presetInput.value = 'semua';
                    fromInput.value = '';
                    toInput.value = '';
                }
            }
            form.submit();
        });
    }

    function restoreUnappliedInputs() {
        fromInput.value = fromInput.getAttribute('data-initial-value') || '';
        toInput.value = toInput.getAttribute('data-initial-value') || '';
    }

    function positionPopover() {
        popover.classList.remove('align-right');
        const rect = popover.getBoundingClientRect();
        if (rect.right > window.innerWidth - 16) {
            popover.classList.add('align-right');
        }
    }

    function openPopover() {
        popover.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        trigger.classList.add('is-open');
        positionPopover();
    }

    function closePopover(restoreInputs) {
        if (popover.hidden) return;
        popover.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.classList.remove('is-open');
        if (restoreInputs) {
            restoreUnappliedInputs();
        }
    }

    function submitWithDate(preset, fromVal, toVal) {
        presetInput.value = preset;
        fromInput.value = fromVal;
        toInput.value = toVal;
        fromInput.setAttribute('data-initial-value', fromVal);
        toInput.setAttribute('data-initial-value', toVal);
        closePopover(false);
        form.submit();
    }

    function applyCustomRange() {
        let fromVal = (fromInput.value || '').trim();
        let toVal = (toInput.value || '').trim();
        if (!fromVal && !toVal) {
            submitWithDate('semua', '', '');
            return;
        }
        if (fromVal && toVal && fromVal > toVal) {
            const tmp = fromVal;
            fromVal = toVal;
            toVal = tmp;
        }
        submitWithDate('custom', fromVal, toVal);
    }

    trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        if (popover.hidden) {
            openPopover();
        } else {
            closePopover(true);
        }
    });

    popover.querySelectorAll('[data-date-preset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const preset = btn.getAttribute('data-date-preset') || 'semua';
            submitWithDate(preset, '', '');
        });
    });

    if (applyBtn) {
        applyBtn.addEventListener('click', applyCustomRange);
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            submitWithDate('semua', '', '');
        });
    }

    [fromInput, toInput].forEach(function (input) {
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyCustomRange();
            }
        });
    });

    document.addEventListener('click', function (e) {
        if (!popover.hidden && !wrapper.contains(e.target)) {
            closePopover(true);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !popover.hidden) {
            closePopover(true);
            trigger.focus();
        }
    });
})();
</script>
