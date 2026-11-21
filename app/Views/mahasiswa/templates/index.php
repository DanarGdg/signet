<?php
$templates = $templates ?? [];
$documentTypes = $documentTypes ?? [];
$currentSearch = $currentSearch ?? '';
$currentCategory = $currentCategory ?? 'semua';

$bulanSingkat = [
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
    '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
    '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
];
?>

<style>
    .template-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    }
    .template-card {
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }
    .template-card[hidden] {
        display: none !important;
    }
    .template-card:hover {
        border-color: #9DD3E3 !important;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(11, 31, 58, 0.08);
    }
    .template-card .btn {
        transition: all 0.3s ease !important;
    }
    .template-card .btn-outline:hover {
        background-color: #F8FAFC !important;
        border-color: #0C7D9E !important;
        color: #0C7D9E !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }
    .template-card .btn-primary:hover {
        background-color: #0A6B88 !important;
        color: #FFFFFF !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    .template-card .btn-primary:hover span,
    .template-card .btn-primary:hover img {
        color: #FFFFFF !important;
        filter: brightness(0) invert(1) !important;
    }
    .template-pagination {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
        padding: 48px 0 16px;
    }
    .template-pagination-count {
        color: #64748B;
        font-size: 12px;
    }
    .template-load-more {
        min-height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 0 20px;
        border: 1px solid #0B7A96;
        border-radius: 4px;
        background: #FFFFFF;
        color: #064559;
        font: inherit;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
    }
    .template-load-more:hover {
        background: #F0F9FC;
    }
    @media (max-width: 1080px) {
        .template-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
    }
    @media (max-width: 680px) {
        .template-grid { grid-template-columns: 1fr !important; }
    }
</style>

<div class="page-header" style="margin-bottom: 24px;">
    <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">Template Dokumen</h1>
    <p style="font-size: 17px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5; max-width: 640px;">
        Unduh format surat resmi, sesuaikan isinya di Word, lalu unggah saat mengajukan dokumen.
    </p>
    <!-- Accent Line Horizontal -->
    <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
</div>

<div role="note" style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px; padding: 12px 16px; background: #E6F4F8; border: 1px solid #B9E3EE; border-radius: 4px; color: #064559; font-size: 14px;">
    <span aria-hidden="true" style="width: 18px; height: 18px; display: inline-flex; align-items: center; justify-content: center; border: 1.5px solid #0C7D9E; border-radius: 50%; color: #0C7D9E; font-weight: 700;">i</span>
    <span>Template diperbarui oleh admin prodi. Unduh ulang jika Anda menyimpan versi lama.</span>
</div>

<!-- Search & Filter Bar -->
<div class="filter-wrapper" style="display: flex; flex-direction: column; gap: 16px; margin-bottom: 28px;">
    <div style="display: flex; gap: 12px; width: 100%;">
        <div class="search-input-box" style="position: relative; width: 100%;">
            <img src="<?= asset('assets/icons/icon_search.svg') ?>" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; opacity: 0.5;" alt="">
            <input type="text" id="searchInput" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari template, misalnya magang" style="width: 100%; padding: 16px 16px 16px 44px; border-radius: 4px; border: 1px solid #DDE3EC; font-size: 16px; font-family: inherit;">
        </div>
    </div>

    <!-- Category Pills -->
    <div class="category-pills" style="display: flex; gap: 8px; font-size: 16px; flex-wrap: wrap;">
        <?php
        $categories = [
            'semua'      => 'Semua',
            'magang'     => 'Magang',
            'keterangan' => 'Keterangan',
            'kegiatan'   => 'Kegiatan',
            'akademik'   => 'Akademik',
        ];
        foreach ($categories as $key => $label):
            $isActive = ($currentCategory === $key);
        ?>
            <a href="<?= base_url('/templates?category=' . $key . (!empty($currentSearch) ? '&search=' . urlencode($currentSearch) : '')) ?>"
               class="pill-item <?= $isActive ? 'active' : '' ?>">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Template Cards Grid (3 Columns, Figma #1:3518) -->
<?php if (empty($templates)): ?>
    <div style="padding: 32px; text-align: center; background: #FFFFFF; border-radius: 4px; border: 1px solid #E2E8F0;">
        <img src="<?= asset('assets/icons/icon_doc_card.svg') ?>" style="width: 48px; height: 48px; opacity: 0.3; margin-bottom: 12px;" alt="">
        <p style="color: #64748B; font-size: 15px; margin: 0;">Tidak ada template dokumen yang sesuai dengan pencarian Anda.</p>
    </div>
<?php else: ?>
    <div class="template-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
        <?php foreach ($templates as $tmpl): ?>
        <?php
            $updatedTs    = strtotime($tmpl['updated_at'] ?? 'now');
            $updatedLabel = date('j', $updatedTs) . ' ' . $bulanSingkat[date('m', $updatedTs)] . ' ' . date('Y', $updatedTs);
            $isRecent     = (time() - $updatedTs) <= (30 * 86400);
            $reviewScope  = $tmpl['review_scope'] ?? 'prodi';
        ?>
        <div class="template-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 20px; display: flex; flex-direction: column; justify-content: space-between; position: relative;">
            <div>
                <!-- Top Row: Icon (kiri) + Tags (kanan) -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div style="width: 40px; height: 40px; background: #0B7A96; border-radius: 4px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <img src="<?= asset('assets/icons/icon-template-dokumen.svg') ?>" style="width: 20px; height: 25px; display: block;" alt="">
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="font-size: 12px; font-weight: 600; color: #064559; background: #E6F4F8; padding: 6px 8px; border-radius: 4px;">
                            <?= e($tmpl['type_category'] ?? 'Akademik') ?>
                        </span>
                        <?php if ($isRecent): ?>
                        <span style="font-size: 12px; font-weight: 600; color: #15803D; background: #DCFCE7; padding: 6px 8px; border-radius: 4px;">
                            Baru diperbarui
                        </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Title & Description -->
                <h3 style="font-size: 20px; font-weight: 700; color: #0B1F3A; margin: 0 0 6px 0; line-height: 1.4;">
                    <?= e($tmpl['name']) ?>
                </h3>
                <p style="font-size: 14px; color: #5B6B82; line-height: 1.5; margin: 0 0 16px 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                    <?= e(!empty($tmpl['type_description']) ? $tmpl['type_description'] : ($tmpl['description'] ?? 'Format resmi untuk keperluan administrasi akademik.')) ?>
                </p>

                <!-- Approval Flow -->
                <div style="margin-bottom: 14px;">
                    <div style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 8px;">Alur Pengesahan</div>
                    <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                        <?php
                            $flowSteps = $tmpl['approval_flow_steps'] ?? [];
                            if ($reviewScope === 'dosen' && $flowSteps === []) {
                                $flowSteps = [['label' => 'Dosen Tujuan', 'badge' => 'Tanda Tangan']];
                            }
                        ?>
                        <?php foreach ($flowSteps as $stepIndex => $flowStep): ?>
                            <?php if ($stepIndex > 0): ?><span style="font-size: 14px; color: #94A3B8;">&rarr;</span><?php endif; ?>
                            <span style="font-size: 14px; font-weight: 600; background: #E8ECF2; padding: 6px 12px; border-radius: 4px; color: #34445C;">
                                <?= e($flowStep['label'] ?? 'Pejabat') ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div>
                <!-- Meta: Diperiksa + Versi (dipisah garis) -->
                <div style="border-top: 1px solid #DDE3EC; padding-top: 12px; margin-bottom: 16px; display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 14px; color: #64748B;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>Diperiksa: <?= match ($reviewScope) {
                            'jurusan' => 'Admin Jurusan',
                            'keuangan' => 'Admin Keuangan',
                            'none' => 'Tanpa pemeriksaan TU',
                            'dosen' => 'Dosen tujuan',
                            default => 'Admin Prodi',
                        } ?></span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 14px; color: #64748B;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span>Versi <?= e((string)($tmpl['version'] ?? '1.0')) ?> &nbsp;&bull;&nbsp; Diperbarui <?= $updatedLabel ?></span>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div style="display: flex; gap: 10px;">
                    <a href="<?= base_url('/templates/' . $tmpl['id'] . '/download') ?>" class="btn btn-outline" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 12px; font-size: 16px; font-weight: 700; color: #064559; background: #FFFFFF; border: 1px solid #0B7A96; border-radius: 4px; text-decoration: none;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Unduh</span>
                    </a>
                    <a href="<?= base_url('/templates/' . $tmpl['id']) ?>" class="btn btn-primary" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 12px; font-size: 16px; font-weight: 700; color: #064559; background: #E6F4F8; border: 1px solid transparent; border-radius: 4px; text-decoration: none;">
                        <span>Lihat Detail</span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="template-pagination" id="templatePagination" aria-live="polite">
        <span class="template-pagination-count" id="templateResultCount"></span>
        <button type="button" class="template-load-more" id="loadMoreTemplates">
            <span aria-hidden="true">&#8635;</span>
            Muat lebih banyak
        </button>
    </div>
<?php endif; ?>

<script>
(function() {
    const searchInput = document.getElementById('searchInput');
    const templateCards = Array.from(document.querySelectorAll('.template-card'));
    const templateGrid = document.querySelector('.template-grid');
    const resultCount = document.getElementById('templateResultCount');
    const loadMoreButton = document.getElementById('loadMoreTemplates');
    const pageSize = 6;
    let visibleLimit = pageSize;
    let debounceTimer;

    function filterTemplates() {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const matchingCards = templateCards.filter(card => {
            const title = card.querySelector('h3').textContent.toLowerCase();
            const description = card.querySelector('p').textContent.toLowerCase();
            const category = card.querySelector('span').textContent.toLowerCase();

            return title.includes(searchTerm)
                || description.includes(searchTerm)
                || category.includes(searchTerm);
        });

        const shownCount = Math.min(visibleLimit, matchingCards.length);
        const visibleCards = new Set(matchingCards.slice(0, visibleLimit));
        templateCards.forEach(card => {
            card.hidden = !visibleCards.has(card);
        });

        if (resultCount) {
            resultCount.textContent = 'Menampilkan ' + shownCount + ' dari ' + matchingCards.length + ' template';
        }
        if (loadMoreButton) {
            loadMoreButton.hidden = shownCount >= matchingCards.length;
        }

        if (templateGrid && matchingCards.length === 0 && searchTerm !== '') {
            if (!document.getElementById('noResultsMessage')) {
                const noResults = document.createElement('div');
                noResults.id = 'noResultsMessage';
                noResults.style.cssText = 'padding: 48px; text-align: center; background: #FFFFFF; border-radius: 12px; border: 1px solid #E2E8F0; grid-column: 1 / -1;';
                noResults.innerHTML = '<p style="color: #64748B; font-size: 15px; margin: 0;">Tidak ada template dokumen yang sesuai dengan pencarian Anda.</p>';
                templateGrid.appendChild(noResults);
            }
        } else {
            const noResultsMsg = document.getElementById('noResultsMessage');
            if (noResultsMsg) {
                noResultsMsg.remove();
            }
        }
    }

    function resetFilter() {
        visibleLimit = pageSize;
        filterTemplates();
    }

    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(resetFilter, 250);
    });

    if (loadMoreButton) {
        loadMoreButton.addEventListener('click', function() {
            visibleLimit += pageSize;
            filterTemplates();
        });
    }

    filterTemplates();
})();
</script>
