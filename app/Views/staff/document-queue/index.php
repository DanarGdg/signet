<?php
/**
 * View Antrean Dokumen Staff TU (Prodi & Jurusan)
 * Sesuai Desain Figma Frame #151:3 & #158:5389
 */

$unitTitle = ($unitType === 'jurusan') ? 'Jurusan' : 'Teknik Informatika';
$descText = ($unitType === 'jurusan')
    ? 'Periksa dan teruskan dokumen yang diajukan mahasiswa seluruh program studi di bawah Jurusan.'
    : 'Periksa dan teruskan dokumen yang diajukan mahasiswa Teknik Informatika.';
?>

<div class="staff-queue-container">
    <!-- Header Row (Figma Node #151:89 - #151:99) -->
    <div class="staff-page-header">
        <div>
            <h1 class="staff-page-title">Antrean Dokumen</h1>
            <p class="staff-page-subtitle"><?= e($descText) ?></p>
            <div class="staff-accent-line"></div>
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

    <!-- Filter Bar (Search + Dropdown Jenis Dokumen) -->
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
        <form id="staffFilterForm" action="<?= $formAction ?>" method="GET" style="display: flex; gap: 16px; width: 100%; margin: 0; flex-wrap: wrap;">
            <!-- Search input -->
            <div class="staff-search-input-wrapper">
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari nama dokumen atau kode pengajuan" class="staff-search-input">
                <img src="<?= asset('assets/icons/icon_search.svg') ?>" class="staff-search-icon" alt="">
            </div>

            <!-- Dropdown Jenis Dokumen -->
            <div class="staff-filter-dropdown-wrapper">
                <span class="staff-filter-label">Jenis dokumen:</span>
                <select name="type" onchange="this.form.submit()" class="staff-filter-select">
                    <option value="">Semua</option>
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

    <!-- Status Tabs (Perlu Diperiksa, Sedang Berjalan, Selesai, Ditolak) -->
    <?php 
        $currentTab = $tab;
        include BASE_PATH . '/app/Views/components/status-tabs.php'; 
    ?>

    <!-- Table or Empty State (Figma #158:5389) -->
    <?php if (empty($documents)): ?>
        <?php 
            $title = 'Tidak ada dokumen yang perlu diperiksa.';
            $message = 'Saat ini belum ada pengajuan dokumen baru dari mahasiswa yang membutuhkan tindakan verifikasi.';
            $actionUrl = base_url('/submissions/create');
            $actionText = 'Buat Pengajuan Baru';
            include BASE_PATH . '/app/Views/components/empty-state.php'; 
        ?>
    <?php else: ?>
        <?php 
            $currentTab = $tab;
            include BASE_PATH . '/app/Views/components/data-table.php'; 
        ?>
    <?php endif; ?>
</div>
