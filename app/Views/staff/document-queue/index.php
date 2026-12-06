<?php
/**
 * View Antrean Dokumen Staff TU (Prodi & Jurusan)
 * Sesuai Desain Figma Frame #151:3 & #158:5389 & #230:812
 */

/**
 * @var array<string, mixed>|null       $academicUnit   data Unit Akademik Staff TU yang sedang login
 * @var string                          $unitType       'prodi' atau 'jurusan'
 * @var string                          $tab            needs_review|in_progress|completed|rejected
 * @var string                          $search         kata kunci pencarian
 * @var int|string|null                 $typeId         id jenis dokumen terpilih
 * @var array<int, array{id:int,name:string}> $documentTypes
 * @var array<int, array<string, mixed>> $documents
 * @var array<string, int>              $counts
 */
$academicUnit  = $academicUnit ?? null;
$unitType      = $unitType ?? 'prodi';
$tab           = $tab ?? 'needs_review';
$search        = $search ?? '';
$typeId        = $typeId ?? null;
$documentTypes = $documentTypes ?? [];
$documents     = $documents ?? [];
$counts        = $counts ?? [];

$unitName = trim((string) ($academicUnit['name'] ?? ''));
$descText = ($unitType === 'jurusan')
    ? 'Periksa dan teruskan dokumen yang diajukan mahasiswa seluruh program studi di bawah ' . ($unitName !== '' ? $unitName : 'Jurusan') . '.'
    : 'Periksa dan teruskan dokumen yang diajukan mahasiswa ' . ($unitName !== '' ? $unitName : 'Program Studi') . '.';
?>

<div class="staff-queue-container">
    <!-- Header Row (Figma Node #151:89 - #151:99) -->
    <div class="staff-page-header">
        <div>
            <h1 class="staff-page-title">Antrean Dokumen</h1>
            <div class="staff-accent-line"></div>
            <p class="staff-page-subtitle"><?= e($descText) ?></p>
        </div>
        <div class="staff-header-actions">
            <a href="<?= base_url('/staff/batch') ?>" class="btn-staff-secondary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                <span>Pengajuan Massal</span>
            </a>
            <a href="<?= base_url('/staff/submissions/create') ?>" class="btn-staff-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Ajukan Dokumen</span>
            </a>
        </div>
    </div>

    <!-- Stat Metric Cards (Figma #151:4692 - #151:4714) -->
    <?php include BASE_PATH . '/app/Views/components/stat-metric-card.php'; ?>

    <!-- Status Tabs (Perlu Diperiksa, Sedang Berjalan, Selesai, Ditolak) -->
    <?php
        $currentTab = $tab;
        include BASE_PATH . '/app/Views/components/status-tabs.php';
    ?>

    <!-- Filter Bar (Search Debounce + Dropdown Jenis Dokumen) - Positioned BELOW Status Tabs -->
    <div class="staff-filter-bar">
        <?php
            $tabUrls = [
                'needs_review' => base_url('/staff/queue/needs-review'),
                'in_progress'  => base_url('/staff/queue/in-progress'),
                'completed'    => base_url('/staff/queue/completed'),
                'rejected'     => base_url('/staff/queue/rejected'),
            ];
            $formAction = $tabUrls[$tab] ?? base_url('/staff/queue/needs-review');
        ?>
        <form id="staffFilterForm" action="<?= $formAction ?>" method="GET" class="staff-filter-form">
            <?php if (($sort ?? 'newest') === 'oldest'): ?>
                <input type="hidden" name="sort" value="oldest">
            <?php endif; ?>
            <!-- Search input with Instant Debounce -->
            <div class="staff-search-input-wrapper">
                <input type="text"
                       id="queueSearchInput"
                       name="search"
                       value="<?= e($search) ?>"
                       placeholder="Cari nama dokumen, nomor pengajuan, atau nama mahasiswa..."
                       class="staff-search-input"
                       autocomplete="off">
                <svg class="staff-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#5B6B82" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <button type="button" id="btnClearSearch" class="btn-clear-search" style="display: <?= !empty($search) ? 'block' : 'none' ?>;" title="Hapus Pencarian">&times;</button>
            </div>

            <!-- Dropdown Jenis Dokumen -->
            <div class="staff-filter-dropdown-wrapper">
                <span class="staff-filter-label">Jenis Dokumen:</span>
                <select id="queueTypeSelect" name="type" class="staff-filter-select">
                    <option value="">Semua Jenis</option>
                    <?php if (!empty($documentTypes)): ?>
                        <?php foreach ($documentTypes as $t): ?>
                            <option value="<?= (int) $t['id'] ?>" <?= ($typeId == $t['id']) ? 'selected' : '' ?>>
                                <?= e($t['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Loading Shimmer State (Hidden by default, shown during AJAX live filter) -->
    <div id="queueTableSkeleton" class="staff-table-card skeleton-card" style="display: none;">
        <div class="skeleton-shimmer-box" style="height: 48px; margin-bottom: 8px;"></div>
        <div class="skeleton-shimmer-box" style="height: 60px; margin-bottom: 8px;"></div>
        <div class="skeleton-shimmer-box" style="height: 60px; margin-bottom: 8px;"></div>
        <div class="skeleton-shimmer-box" style="height: 60px; margin-bottom: 8px;"></div>
    </div>

    <!-- Main Content Container: Table or Empty State (Figma #158:5389) -->
    <div id="queueTableContainer">
        <?php if (empty($documents)): ?>
            <?php
                $title = 'Tidak ada dokumen dalam kategori ini.';
                $message = 'Saat ini belum ada pengajuan dokumen mahasiswa yang sesuai dengan filter pencarian ini.';
                $actionUrl = base_url('/staff/submissions/create');
                $actionText = 'Ajukan Dokumen';
                include BASE_PATH . '/app/Views/components/empty-state.php';
            ?>
        <?php else: ?>
            <?php
                $currentTab = $tab;
                include BASE_PATH . '/app/Views/components/data-table.php';
            ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modals Components (Digunakan jika ada aksi modal) -->
<?php
    include __DIR__ . '/modals/forward-modal.php';
    include __DIR__ . '/modals/reject-modal.php';
    include __DIR__ . '/modals/change-route-modal.php';
?>

<!-- Client-side Interactive Logic -->
<script src="<?= asset('js/staff-queue.js') ?>"></script>
