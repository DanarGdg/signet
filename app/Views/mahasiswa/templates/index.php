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

$totalTemplatesCount = count($templates);
?>

<style>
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
    .btn-load-more:hover {
        background-color: #F8FAFC !important;
        border-color: #0C7D9E !important;
        color: #0C7D9E !important;
        box-shadow: 0 2px 8px rgba(12, 125, 158, 0.12);
    }
</style>

<!-- Header Halaman Sesuai Figma #1:3518 -->
<div class="page-header" style="margin-bottom: 24px;">
    <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">Template Dokumen</h1>
    <p style="font-size: 16px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5; max-width: 680px;">
        Unduh format surat resmi, sesuaikan isinya di Word, lalu unggah saat mengajukan dokumen.
    </p>
    <!-- Accent Line Horizontal Emas #FFCC00 -->
    <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
</div>

<!-- Info Alert Strip (Figma #1:3610) -->
<div class="info-banner-strip" style="background: #F0F9FF; border: 1px solid #BAE6FD; border-radius: 8px; padding: 12px 18px; display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
    <img src="<?= asset('assets/icons/icon_info.svg') ?>" style="width: 18px; height: 18px;" alt="Info">
    <span style="font-size: 14px; color: #0369A1; font-weight: 500;">
        Template diperbarui oleh Admin Jurusan atau Admin Prodi sesuai cakupan jenis dokumennya. Unduh ulang jika Anda menyimpan versi lama.
    </span>
</div>

<!-- Search & Filter Bar -->
<div class="filter-wrapper" style="display: flex; flex-direction: column; gap: 16px; margin-bottom: 28px;">
    <div style="display: flex; gap: 12px; width: 100%;">
        <div class="search-input-box" style="position: relative; width: 100%;">
            <img src="<?= asset('assets/icons/icon_search.svg') ?>" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; opacity: 0.5;" alt="">
            <input type="text" id="searchInput" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari template, misalnya magang" style="width: 100%; padding: 14px 16px 14px 44px; border-radius: 4px; border: 1px solid #DDE3EC; font-size: 15px; font-family: inherit;">
        </div>
    </div>

    <!-- Category Pills -->
    <div class="category-pills" style="display: flex; gap: 8px; font-size: 15px; flex-wrap: wrap;">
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

<!-- Template Cards Grid (3 Kolom Presisi, Figma #1:3518) -->
<?php if (empty($templates)): ?>
    <div style="padding: 32px; text-align: center; background: #FFFFFF; border-radius: 4px; border: 1px solid #E2E8F0;">
        <img src="<?= asset('assets/icons/icon_doc_card.svg') ?>" style="width: 48px; height: 48px; opacity: 0.3; margin-bottom: 12px;" alt="">
        <p style="color: #64748B; font-size: 15px; margin: 0;">Tidak ada template dokumen yang sesuai dengan pencarian Anda.</p>
    </div>
<?php else: ?>
    <div class="template-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
        <?php foreach ($templates as $index => $tmpl): ?>
        <?php
            $updatedTs    = strtotime($tmpl['updated_at'] ?? 'now');
            $updatedLabel = date('j', $updatedTs) . ' ' . ($bulanSingkat[date('m', $updatedTs)] ?? date('M', $updatedTs)) . ' ' . date('Y', $updatedTs);
            $isRecent     = (time() - $updatedTs) <= (30 * 86400);
            $reviewScope  = $tmpl['review_scope'] ?? 'prodi';
        ?>
        <div class="template-card" data-card-index="<?= (int)$index ?>" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 20px; display: flex; flex-direction: column; justify-content: space-between; position: relative;">
            <div>
                <!-- Baris Atas: Ikon kotak toska 40x40 (kiri) + Tags (kanan) -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div style="width: 40px; height: 40px; background: #0B7A96; border-radius: 4px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <img src="<?= asset('assets/icons/icon-template-dokumen.svg') ?>" style="width: 20px; height: 25px; display: block;" alt="">
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="font-size: 12px; font-weight: 600; color: #064559; background: #E6F4F8; padding: 5px 8px; border-radius: 4px;">
                            <?= e($tmpl['type_category'] ?? 'Akademik') ?>
                        </span>
                        <?php if ($isRecent): ?>
                        <span style="font-size: 12px; font-weight: 600; color: #15803D; background: #DCFCE7; padding: 5px 8px; border-radius: 4px;">
                            Baru diperbarui
                        </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Judul & Deskripsi 2 Baris -->
                <h3 style="font-size: 19px; font-weight: 700; color: #0B1F3A; margin: 0 0 6px 0; line-height: 1.4;">
                    <?= e($tmpl['name']) ?>
                </h3>
                <p style="font-size: 14px; color: #5B6B82; line-height: 1.5; margin: 0 0 16px 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                    <?= e($tmpl['description'] ?? 'Format resmi untuk keperluan administrasi akademik.') ?>
                </p>

                <!-- Alur Pengesahan -->
                <div style="margin-bottom: 16px;">
                    <div style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 8px;">ALUR PENGESAHAN</div>
                    <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                        <?php if ($reviewScope === 'dosen'): ?>
                        <span style="font-size: 13px; font-weight: 600; background: #E8ECF2; padding: 5px 10px; border-radius: 4px; color: #34445C;">Dosen Tujuan</span>
                        <?php else: ?>
                        <span style="font-size: 13px; font-weight: 600; background: #E8ECF2; padding: 5px 10px; border-radius: 4px; color: #34445C;">Kaprodi</span>
                        <span style="font-size: 13px; color: #94A3B8;">&rarr;</span>
                        <span style="font-size: 13px; font-weight: 600; background: #E8ECF2; padding: 5px 10px; border-radius: 4px; color: #34445C;">Kajur</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div>
                <!-- Pembatas Garis Horizontal & Metadata Pemeriksa Awal serta Versi / Tanggal -->
                <div style="border-top: 1px solid #DDE3EC; padding-top: 12px; margin-bottom: 16px; display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #64748B;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>Diperiksa: <?= $reviewScope === 'jurusan' ? 'Admin Jurusan' : ($reviewScope === 'dosen' ? 'Dosen tujuan' : 'Admin Prodi') ?></span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #64748B;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span>Versi <?= e((string)($tmpl['version'] ?? '1.0')) ?> &nbsp;&bull;&nbsp; Diperbarui <?= $updatedLabel ?></span>
                    </div>
                </div>

                <!-- Tombol Aksi Ganda: Unduh Garis Luar & Lihat Detail Toska Muda -->
                <div style="display: flex; gap: 10px;">
                    <a href="<?= base_url('/templates/' . $tmpl['id'] . '/download') ?>" class="btn btn-outline" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 12px; font-size: 15px; font-weight: 700; color: #064559; background: #FFFFFF; border: 1px solid #0B7A96; border-radius: 4px; text-decoration: none;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Unduh</span>
                    </a>
                    <a href="<?= base_url('/templates/' . $tmpl['id']) ?>" class="btn btn-primary" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 12px; font-size: 15px; font-weight: 700; color: #064559; background: #E6F4F8; border: 1px solid transparent; border-radius: 4px; text-decoration: none;">
                        <span>Lihat Detail</span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Bagian Bawah: Counter & Tombol Muat Lebih Banyak (Figma #1:3518) -->
    <div class="template-pagination-footer" style="display: flex; flex-direction: column; align-items: center; justify-content: center; margin-top: 36px; gap: 14px;">
        <p class="template-counter" style="font-size: 14px; color: #64748B; margin: 0;">
            Menampilkan <span id="visibleCountText"><?= min(6, $totalTemplatesCount) ?></span> dari <span id="totalCountText"><?= $totalTemplatesCount ?></span> template
        </p>
        <button type="button" id="btnLoadMore" class="btn-load-more" style="display: <?= $totalTemplatesCount > 6 ? 'inline-flex' : 'none' ?>; align-items: center; gap: 8px; padding: 10px 24px; font-size: 14px; font-weight: 600; color: #0C7D9E; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; cursor: pointer; transition: all 0.2s ease;">
            <span>Muat lebih banyak</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
    </div>
<?php endif; ?>

<script>
(function() {
    const searchInput = document.getElementById('searchInput');
    const templateCards = document.querySelectorAll('.template-card');
    const templateGrid = document.querySelector('.template-grid');
    const btnLoadMore = document.getElementById('btnLoadMore');
    const visibleCountText = document.getElementById('visibleCountText');
    const totalCountText = document.getElementById('totalCountText');
    const paginationFooter = document.querySelector('.template-pagination-footer');

    const PAGE_SIZE = 6;
    let currentLimit = PAGE_SIZE;
    let debounceTimer;

    function updateCardVisibility() {
        const searchTerm = (searchInput ? searchInput.value.toLowerCase().trim() : '');
        let matchedCards = [];

        templateCards.forEach(card => {
            const title = card.querySelector('h3')?.textContent.toLowerCase() || '';
            const description = card.querySelector('p')?.textContent.toLowerCase() || '';
            const category = card.querySelector('span')?.textContent.toLowerCase() || '';

            const isMatch = searchTerm === '' || 
                            title.includes(searchTerm) || 
                            description.includes(searchTerm) || 
                            category.includes(searchTerm);

            if (isMatch) {
                matchedCards.push(card);
            } else {
                card.style.display = 'none';
            }
        });

        // Terapkan batasan limit jumlah yang ditampilkan (pagination / load more)
        const totalMatched = matchedCards.length;
        let visibleCount = 0;

        matchedCards.forEach((card, idx) => {
            if (idx < currentLimit) {
                card.style.display = 'flex';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        // Perbarui text counter
        if (visibleCountText) {
            visibleCountText.textContent = visibleCount;
        }
        if (totalCountText) {
            totalCountText.textContent = totalMatched;
        }

        // Tampilkan atau sembunyikan tombol "Muat lebih banyak"
        if (btnLoadMore) {
            if (visibleCount < totalMatched) {
                btnLoadMore.style.display = 'inline-flex';
            } else {
                btnLoadMore.style.display = 'none';
            }
        }

        // Tangani pesan jika tidak ada hasil
        if (templateGrid) {
            let noResultsMsg = document.getElementById('noResultsMessage');
            if (totalMatched === 0) {
                if (!noResultsMsg) {
                    noResultsMsg = document.createElement('div');
                    noResultsMsg.id = 'noResultsMessage';
                    noResultsMsg.style.cssText = 'padding: 48px; text-align: center; background: #FFFFFF; border-radius: 4px; border: 1px solid #E2E8F0; grid-column: 1 / -1;';
                    noResultsMsg.innerHTML = '<p style="color: #64748B; font-size: 15px; margin: 0;">Tidak ada template dokumen yang sesuai dengan pencarian Anda.</p>';
                    templateGrid.appendChild(noResultsMsg);
                }
                if (paginationFooter) {
                    paginationFooter.style.display = 'none';
                }
            } else {
                if (noResultsMsg) {
                    noResultsMsg.remove();
                }
                if (paginationFooter) {
                    paginationFooter.style.display = 'flex';
                }
            }
        }
    }

    if (btnLoadMore) {
        btnLoadMore.addEventListener('click', function() {
            currentLimit += PAGE_SIZE;
            updateCardVisibility();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function() {
                currentLimit = PAGE_SIZE; // reset limit saat kata kunci diubah
                updateCardVisibility();
            }, 300);
        });
    }

    // Inisialisasi awal saat halaman dimuat
    updateCardVisibility();
})();
</script>
