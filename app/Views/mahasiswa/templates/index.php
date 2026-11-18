<?php
$templates = $templates ?? [];
$currentSearch = $currentSearch ?? '';
$currentCategory = $currentCategory ?? 'semua';
$totalTemplates = $totalTemplates ?? 14;

$bulanSingkat = [
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
    '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
    '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
];

// Helper to determine inspector
function resolveInspector(array $tmpl): string {
    if (!empty($tmpl['inspector'])) {
        return $tmpl['inspector'];
    }
    $name = strtolower($tmpl['name'] ?? '');
    if (str_contains($name, 'mbkm')) return 'Koordinator MBKM';
    if (str_contains($name, 'lomba')) return 'Admin Keuangan';
    if (str_contains($name, 'aktif')) return 'Bagian Akademik';
    if (str_contains($name, 'lulus') || str_contains($name, 'skl')) return 'Kasubag Akademik';
    
    $reviewScope = $tmpl['review_scope'] ?? 'prodi';
    if ($reviewScope === 'jurusan') return 'Admin Jurusan';
    if ($reviewScope === 'dosen') return 'Dosen Tujuan';
    return 'Admin Prodi';
}

// Helper to determine approval flow
function resolveApprovalFlow(array $tmpl): array {
    if (!empty($tmpl['approval_flow']) && is_array($tmpl['approval_flow'])) {
        return $tmpl['approval_flow'];
    }
    $name = strtolower($tmpl['name'] ?? '');
    if ($name === 'surat rekomendasi magang') {
        return ['Kaprodi'];
    }
    if ($name === 'surat keterangan mahasiswa aktif') {
        return ['Kajur'];
    }
    $reviewScope = $tmpl['review_scope'] ?? 'prodi';
    if ($reviewScope === 'dosen') {
        return ['Dosen Tujuan'];
    }
    return ['Kaprodi', 'Kajur'];
}

// Helper to determine category
function resolveCategory(array $tmpl): string {
    if (!empty($tmpl['type_category']) && !in_array(strtolower($tmpl['type_category']), ['pejabat', 'umum', 'tanda_tangan_mandiri', 'langsung_dosen'])) {
        return $tmpl['type_category'];
    }
    if (!empty($tmpl['category'])) {
        return $tmpl['category'];
    }
    $name = strtolower($tmpl['name'] ?? '');
    if (str_contains($name, 'magang')) return 'Magang';
    if (str_contains($name, 'keterangan') || str_contains($name, 'aktif')) return 'Keterangan';
    if (str_contains($name, 'lulus') || str_contains($name, 'skl') || str_contains($name, 'akademik')) return 'Akademik';
    if (str_contains($name, 'mbkm') || str_contains($name, 'lomba') || str_contains($name, 'kegiatan')) return 'Kegiatan';
    return 'Akademik';
}
?>

<style>
/* Page Header */
.tmpl-header {
    margin-bottom: 24px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.tmpl-header-text {
    max-width: 480px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.tmpl-title {
    color: #0B1F3A;
    font-size: 28px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    line-height: 1.25;
    margin: 0;
}
.tmpl-subtitle {
    color: #5B6B82;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 400;
    line-height: 1.5;
    margin: 0;
}
.tmpl-accent-bar {
    width: 60px;
    height: 2px;
    background: #FFCC00;
    border-radius: 1px;
}

/* Info Notice Banner */
.tmpl-info-banner {
    width: 100%;
    padding: 12px 16px;
    background: #E6F4F8;
    border-radius: 4px;
    outline: 1px #CDE9F1 solid;
    outline-offset: -1px;
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 24px;
    box-sizing: border-box;
}
.tmpl-info-icon {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    color: #0C7D9E;
}
.tmpl-info-text {
    color: #064559;
    font-size: 15px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 500;
    line-height: 1.4;
}

/* Filter Controls */
.tmpl-filter-section {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-bottom: 24px;
}
.tmpl-search-wrapper {
    position: relative;
    width: 100%;
}
.tmpl-search-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    color: #5B6B82;
    pointer-events: none;
}
.tmpl-search-input {
    width: 100%;
    padding: 16px 16px 16px 44px;
    background: #FFFFFF;
    border-radius: 4px;
    outline: 1px #DDE3EC solid;
    outline-offset: -1px;
    border: none;
    color: #0B1F3A;
    font-size: 16px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 400;
    box-sizing: border-box;
    transition: outline-color 0.2s ease, box-shadow 0.2s ease;
}
.tmpl-search-input:focus {
    outline: 1px #0C7D9E solid;
    box-shadow: 0 0 0 3px rgba(12, 125, 158, 0.15);
}
.tmpl-search-input::placeholder {
    color: #5B6B82;
}

/* Category Pills */
.tmpl-category-pills {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.tmpl-pill {
    padding: 10px 18px;
    border-radius: 4px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    box-sizing: border-box;
}
.tmpl-pill.active {
    background: #0C7D9E;
    box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);
    border: none;
    color: #FFFFFF;
    font-weight: 700;
}
.tmpl-pill:not(.active) {
    background: #FFFFFF;
    outline: 1px #DDE3EC solid;
    outline-offset: -1px;
    border: none;
    color: #5B6B82;
    font-weight: 500;
}
.tmpl-pill:not(.active):hover {
    outline-color: #0C7D9E;
    color: #0C7D9E;
    background: #F8FAFC;
}

/* Card Grid */
.tmpl-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    width: 100%;
}
@media (max-width: 1024px) {
    .tmpl-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 680px) {
    .tmpl-grid {
        grid-template-columns: 1fr;
    }
}

/* Template Card */
.tmpl-card {
    background: #FFFFFF;
    box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25);
    border-radius: 4px;
    outline: 1px #DDE3EC solid;
    outline-offset: -1px;
    border: none;
    padding: 20px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 16px;
    box-sizing: border-box;
    transition: transform 0.2s ease, box-shadow 0.2s ease, outline-color 0.2s ease;
}
.tmpl-card:hover {
    outline-color: #0C7D9E;
    box-shadow: 0px 4px 14px rgba(12, 125, 158, 0.15);
    transform: translateY(-2px);
}

/* Card Header */
.tmpl-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.tmpl-doc-icon-box {
    width: 40px;
    height: 40px;
    background: #0C7D9E;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.tmpl-tags-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
}
.tmpl-badge-category {
    padding: 4px 8px;
    background: #E6F4F8;
    border-radius: 4px;
    color: #064559;
    font-size: 12px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    line-height: 1;
}
.tmpl-badge-recent {
    padding: 4px 8px;
    background: #DCFCE7;
    border-radius: 4px;
    color: #15803D;
    font-size: 12px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    line-height: 1;
}

/* Card Body */
.tmpl-card-body {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.tmpl-card-title {
    color: #0B1F3A;
    font-size: 16px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    line-height: 1.4;
    margin: 0;
}
.tmpl-card-desc {
    color: #5B6B82;
    font-size: 12px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 400;
    line-height: 1.5;
    margin: 0;
    min-height: 36px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Alur Pengesahan */
.tmpl-flow-wrapper {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.tmpl-flow-title {
    color: #5B6B82;
    font-size: 12px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 500;
    text-transform: uppercase;
    line-height: 16px;
    letter-spacing: 0.48px;
}
.tmpl-flow-steps {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.tmpl-flow-pill {
    padding: 4px 10px;
    background: #E8ECF2;
    border-radius: 4px;
    color: #34445C;
    font-size: 12px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 500;
    line-height: 1.2;
}

/* Card Footer */
.tmpl-card-footer {
    border-top: 1px solid #DDE3EC;
    padding-top: 12px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.tmpl-meta-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.tmpl-meta-item {
    display: flex;
    align-items: center;
    gap: 6px;
    color: #5B6B82;
    font-size: 12px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 500;
    line-height: 1.4;
}

/* Action Buttons */
.tmpl-btn-group {
    display: flex;
    align-items: center;
    gap: 10px;
}
.tmpl-btn-unduh {
    padding: 10px 16px;
    background: #FFFFFF;
    border-radius: 4px;
    outline: 1px #0C7D9E solid;
    outline-offset: -1px;
    border: none;
    color: #0C7D9E;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    flex: 1;
    transition: all 0.2s ease;
    box-sizing: border-box;
}
.tmpl-btn-unduh:hover {
    background: #F0F9FF;
    outline-color: #09617B;
    color: #09617B;
    box-shadow: 0 2px 6px rgba(12, 125, 158, 0.15);
}
.tmpl-btn-unduh svg path {
    fill: currentColor;
    transition: fill 0.2s ease;
}

.tmpl-btn-detail {
    padding: 10px 16px;
    background: #E6F4F8;
    border-radius: 4px;
    border: none;
    color: #064559;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    flex: 1;
    transition: all 0.2s ease;
    box-sizing: border-box;
}
.tmpl-btn-detail:hover {
    background: #D7EEF4;
    color: #043545;
    box-shadow: 0 2px 6px rgba(6, 69, 89, 0.12);
}

/* Pagination & Load More */
.tmpl-pagination {
    width: 100%;
    padding-top: 32px;
    padding-bottom: 32px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 10px;
}
.tmpl-count-text {
    text-align: center;
    color: #5B6B82;
    font-size: 12px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 400;
}
.tmpl-btn-load-more {
    padding: 10px 24px;
    background: #FFFFFF;
    box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);
    border-radius: 8px;
    outline: 1px #0C7D9E solid;
    outline-offset: -1px;
    border: none;
    color: #0C7D9E;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 700;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
}
.tmpl-btn-load-more:hover {
    background: #F0F9FF;
    outline-color: #09617B;
    color: #09617B;
    box-shadow: 0 3px 8px rgba(12, 125, 158, 0.12);
}
</style>

<!-- Page Header (Figma) -->
<div class="tmpl-header">
    <div class="tmpl-header-text">
        <h1 class="tmpl-title">Template Dokumen</h1>
        <p class="tmpl-subtitle">Unduh format surat resmi, sesuaikan isinya di Word, lalu unggah saat mengajukan dokumen.</p>
    </div>
    <div class="tmpl-accent-bar"></div>
</div>

<!-- Info Banner Notice (Figma) -->
<div class="tmpl-info-banner">
    <div class="tmpl-info-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="16" x2="12" y2="12"></line>
            <line x1="12" y1="8" x2="12.01" y2="8"></line>
        </svg>
    </div>
    <div class="tmpl-info-text">
        Template diperbarui oleh admin prodi. Unduh ulang jika Anda menyimpan versi lama.
    </div>
</div>

<!-- Search & Category Filters (Figma) -->
<div class="tmpl-filter-section">
    <div class="tmpl-search-wrapper">
        <svg class="tmpl-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <input type="text"
               id="searchInput"
               class="tmpl-search-input"
               placeholder="Cari template, misalnya magang"
               value="<?= e($currentSearch) ?>"
               autocomplete="off">
    </div>

    <!-- Category Pills -->
    <div class="tmpl-category-pills">
        <?php
        $categories = [
            'semua'      => 'Semua',
            'magang'     => 'Magang',
            'keterangan' => 'Keterangan',
            'kegiatan'   => 'Kegiatan',
            'akademik'   => 'Akademik',
        ];
        foreach ($categories as $catKey => $catLabel):
            $isActive = (strtolower($currentCategory) === $catKey);
        ?>
            <a href="<?= base_url('/templates?category=' . $catKey . (!empty($currentSearch) ? '&search=' . urlencode($currentSearch) : '')) ?>"
               class="tmpl-pill <?= $isActive ? 'active' : '' ?>"
               data-category="<?= $catKey ?>">
                <?= $catLabel ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Template Cards Grid -->
<?php if (empty($templates)): ?>
    <div id="noResultsState" style="padding: 48px; text-align: center; background: #FFFFFF; border-radius: 4px; outline: 1px #DDE3EC solid; outline-offset: -1px;">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.4; margin-bottom: 12px;">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
            <polyline points="10 9 9 9 8 9"></polyline>
        </svg>
        <p style="color: #5B6B82; font-size: 15px; margin: 0; font-family: 'DM Sans', sans-serif;">Tidak ada template dokumen yang sesuai dengan pencarian Anda.</p>
    </div>
<?php else: ?>
    <div class="tmpl-grid" id="templateGrid">
        <?php foreach ($templates as $tmpl): ?>
        <?php
            $updatedTs    = strtotime($tmpl['updated_at'] ?? 'now');
            $updatedLabel = date('j', $updatedTs) . ' ' . $bulanSingkat[date('m', $updatedTs)] . ' ' . date('Y', $updatedTs);
            $isRecent     = !empty($tmpl['is_recent']) || ((time() - $updatedTs) <= (30 * 86400));
            $catName      = resolveCategory($tmpl);
            $inspector    = resolveInspector($tmpl);
            $flowSteps    = resolveApprovalFlow($tmpl);
            $version      = $tmpl['version_string'] ?? (isset($tmpl['version']) ? (str_contains((string)$tmpl['version'], '.') ? (string)$tmpl['version'] : $tmpl['version'] . '.0') : '1.0');
            $versionClean = ltrim((string) $version, 'vV');
        ?>
        <article class="tmpl-card" data-category="<?= strtolower($catName) ?>">
            <!-- Top Section -->
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <!-- Card Header: Icon (Left) + Badges (Right) -->
                <div class="tmpl-card-header">
                    <div class="tmpl-doc-icon-box">
                        <img src="<?= asset('assets/icons/icon-template-dokumen.svg') ?>" style="width: 20px; height: 25px; display: block;" alt="Icon Dokumen">
                    </div>
                    <div class="tmpl-tags-wrap">
                        <div class="tmpl-badge-category"><?= e($catName) ?></div>
                        <?php if ($isRecent): ?>
                            <div class="tmpl-badge-recent">Baru diperbarui</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Body: Title & Description -->
                <div class="tmpl-card-body">
                    <h3 class="tmpl-card-title"><?= e($tmpl['name']) ?></h3>
                    <p class="tmpl-card-desc"><?= e($tmpl['description'] ?? 'Format resmi untuk keperluan administrasi akademik.') ?></p>
                </div>

                <!-- Alur Pengesahan -->
                <div class="tmpl-flow-wrapper">
                    <div class="tmpl-flow-title">ALUR PENGESAHAN</div>
                    <div class="tmpl-flow-steps">
                        <?php foreach ($flowSteps as $stepIndex => $step): ?>
                            <?php if ($stepIndex > 0): ?>
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#5B6B82" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                    <polyline points="12 5 19 12 12 19"></polyline>
                                </svg>
                            <?php endif; ?>
                            <div class="tmpl-flow-pill"><?= e($step) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Bottom Section: Divider, Meta Info & Action Buttons -->
            <div class="tmpl-card-footer">
                <div class="tmpl-meta-list">
                    <div class="tmpl-meta-item">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#5B6B82" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span>Diperiksa: <?= e($inspector) ?></span>
                    </div>
                    <div class="tmpl-meta-item">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#5B6B82" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <span>Versi <?= e($versionClean) ?>  •  Diperbarui <?= e($updatedLabel) ?></span>
                    </div>
                </div>

                <div class="tmpl-btn-group">
                    <a href="<?= base_url('/templates/' . $tmpl['id'] . '/download') ?>" class="tmpl-btn-unduh" title="Unduh Template">
                        <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M7.5 11.25L2.8125 6.5625L4.125 5.20312L6.5625 7.64062V0H8.4375V7.64062L10.875 5.20312L12.1875 6.5625L7.5 11.25ZM1.875 15C1.35938 15 0.917969 14.8164 0.550781 14.4492C0.183594 14.082 0 13.6406 0 13.125V10.3125H1.875V13.125H13.125V10.3125H15V13.125C15 13.6406 14.8164 14.082 14.4492 14.4492C14.082 14.8164 13.6406 15 13.125 15H1.875Z" fill="#0C7D9E"/>
                        </svg>
                        <span>Unduh</span>
                    </a>
                    <a href="<?= base_url('/templates/' . $tmpl['id']) ?>" class="tmpl-btn-detail" title="Lihat Detail Template">
                        <span>Lihat Detail</span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#064559" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </a>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Footer / Pagination Section (Figma) -->
<div class="tmpl-pagination">
    <div class="tmpl-count-text">
        Menampilkan <span id="countVisible"><?= min(6, count($templates)) ?></span> dari <span id="countTotal"><?= max(14, count($templates)) ?></span> template
    </div>
    <button type="button" class="tmpl-btn-load-more" id="btnLoadMore" onclick="handleLoadMore()">
        <svg width="13" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
        </svg>
        <span>Muat lebih banyak</span>
    </button>
</div>

<script>
(function() {
    const searchInput = document.getElementById('searchInput');
    const templateGrid = document.getElementById('templateGrid');
    const countVisibleEl = document.getElementById('countVisible');
    const countTotalEl = document.getElementById('countTotal');
    const btnLoadMore = document.getElementById('btnLoadMore');
    let debounceTimer;

    function getCards() {
        return document.querySelectorAll('.tmpl-card');
    }

    function filterTemplates() {
        const searchTerm = (searchInput.value || '').toLowerCase().trim();
        const cards = getCards();
        let visibleCount = 0;

        cards.forEach(card => {
            const title = (card.querySelector('.tmpl-card-title')?.textContent || '').toLowerCase();
            const desc = (card.querySelector('.tmpl-card-desc')?.textContent || '').toLowerCase();
            const cat = (card.querySelector('.tmpl-badge-category')?.textContent || '').toLowerCase();

            const isMatch = (title.includes(searchTerm) || desc.includes(searchTerm) || cat.includes(searchTerm));

            if (isMatch) {
                card.style.display = 'flex';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (countVisibleEl) {
            countVisibleEl.textContent = visibleCount;
        }

        // Handle empty state message
        let noResMsg = document.getElementById('noResultsClientMessage');
        if (visibleCount === 0 && searchTerm !== '') {
            if (!noResMsg && templateGrid) {
                noResMsg = document.createElement('div');
                noResMsg.id = 'noResultsClientMessage';
                noResMsg.style.cssText = 'padding: 48px; text-align: center; background: #FFFFFF; border-radius: 4px; outline: 1px #DDE3EC solid; outline-offset: -1px; grid-column: 1 / -1; width: 100%; box-sizing: border-box;';
                noResMsg.innerHTML = '<p style="color: #5B6B82; font-size: 15px; margin: 0; font-family: \'DM Sans\', sans-serif;">Tidak ada template dokumen yang sesuai dengan pencarian Anda.</p>';
                templateGrid.appendChild(noResMsg);
            }
        } else if (noResMsg) {
            noResMsg.remove();
        }

        // Adjust load more button visibility
        if (btnLoadMore) {
            if (visibleCount <= 6 && searchTerm === '') {
                btnLoadMore.style.display = 'inline-flex';
            } else if (visibleCount === 0 || searchTerm !== '') {
                btnLoadMore.style.display = 'none';
            }
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(filterTemplates, 300);
        });

        if (searchInput.value.trim() !== '') {
            filterTemplates();
        }
    }

    window.handleLoadMore = function() {
        if (btnLoadMore) {
            btnLoadMore.innerHTML = '<span style="display: inline-block; animation: spin 1s linear infinite;">⟳</span> Memuat...';
            setTimeout(() => {
                const cards = getCards();
                cards.forEach(c => c.style.display = 'flex');
                if (countVisibleEl) countVisibleEl.textContent = cards.length;
                btnLoadMore.style.display = 'none';
            }, 400);
        }
    };
})();
</script>
