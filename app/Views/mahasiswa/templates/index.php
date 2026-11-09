<?php
$templates = $templates ?? [];
$currentSearch = $currentSearch ?? '';
$currentCategory = $currentCategory ?? 'semua';
?>

<div class="page-header" style="margin-bottom: 24px;">
    <h1 style="font-size: 24px; font-weight: 700; color: #191C1F; margin-bottom: 4px;">Template Dokumen</h1>
    <p style="font-size: 14px; color: #6C7278; margin: 0;">
        Unduh format surat resmi, sesuaikan isinya di Word, lalu unggah saat mengajukan dokumen.
    </p>
</div>

<!-- Info Alert Strip (Figma #1:3610) -->
<div class="info-banner-strip" style="background: #F0F9FF; border: 1px solid #BAE6FD; border-radius: 8px; padding: 12px 18px; display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
    <img src="<?= asset('assets/icons/icon_info.svg') ?>" style="width: 18px; height: 18px;" alt="Info">
    <span style="font-size: 13px; color: #0369A1; font-weight: 500;">
        Template diperbarui oleh admin prodi. Unduh ulang jika Anda menyimpan versi lama.
    </span>
</div>

<!-- Search & Filter Bar -->
<div class="filter-wrapper" style="display: flex; flex-direction: column; gap: 16px; margin-bottom: 28px;">
    <form method="GET" action="<?= base_url('/templates') ?>" style="display: flex; gap: 12px; max-width: 450px;">
        <div class="search-input-box" style="position: relative; width: 100%;">
            <img src="<?= asset('assets/icons/icon_search.svg') ?>" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; opacity: 0.5;" alt="">
            <input type="text" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari template, misalnya magang" style="width: 100%; padding: 10px 14px 10px 40px; border-radius: 8px; border: 1px solid #DDE3EC; font-size: 13px; font-family: inherit;">
            <input type="hidden" name="category" value="<?= e($currentCategory) ?>">
        </div>
        <button type="submit" class="btn btn-primary" style="padding: 10px 16px; font-size: 13px;">Cari</button>
    </form>

    <!-- Category Pills -->
    <div class="category-pills" style="display: flex; gap: 8px; flex-wrap: wrap;">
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
    <div style="padding: 48px; text-align: center; background: #FFFFFF; border-radius: 12px; border: 1px solid #E2E8F0;">
        <img src="<?= asset('assets/icons/icon_doc_card.svg') ?>" style="width: 48px; height: 48px; opacity: 0.3; margin-bottom: 12px;" alt="">
        <p style="color: #64748B; font-size: 15px; margin: 0;">Tidak ada template dokumen yang sesuai dengan pencarian Anda.</p>
    </div>
<?php else: ?>
    <div class="template-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px;">
        <?php foreach ($templates as $tmpl): ?>
        <div class="template-card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 12px; padding: 22px; display: flex; flex-direction: column; justify-content: space-between; position: relative;">
            <div>
                <!-- Top Tags -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                    <span style="font-size: 11px; font-weight: 700; color: #0C7D9E; background: #E0F2FE; padding: 4px 8px; border-radius: 4px; text-transform: uppercase;">
                        <?= e($tmpl['type_category'] ?? 'Akademik') ?>
                    </span>
                    <span style="font-size: 11px; font-weight: 600; color: #15803D; background: #DCFCE7; padding: 3px 8px; border-radius: 4px;">
                        Baru diperbarui
                    </span>
                </div>

                <!-- Title & Description -->
                <h3 style="font-size: 16px; font-weight: 700; color: #191C1F; margin-bottom: 8px; line-height: 1.4;">
                    <?= e($tmpl['name']) ?>
                </h3>
                <p style="font-size: 13px; color: #64748B; line-height: 1.5; margin-bottom: 16px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                    <?= e($tmpl['description'] ?? 'Format resmi untuk keperluan administrasi akademik.') ?>
                </p>

                <!-- Approval Flow Preview -->
                <div style="background: #F8FAFC; border-radius: 8px; padding: 10px 12px; margin-bottom: 16px;">
                    <div style="font-size: 10px; font-weight: 700; color: #94A3B8; text-transform: uppercase; margin-bottom: 6px;">Alur Pengesahan</div>
                    <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                        <span style="font-size: 11px; font-weight: 600; background: #FFFFFF; border: 1px solid #CBD5E1; padding: 2px 6px; border-radius: 4px; color: #334155;">Kaprodi</span>
                        <span style="font-size: 10px; color: #94A3B8;">&rarr;</span>
                        <span style="font-size: 11px; font-weight: 600; background: #FFFFFF; border: 1px solid #CBD5E1; padding: 2px 6px; border-radius: 4px; color: #334155;">Kajur</span>
                    </div>
                    <div style="font-size: 11px; color: #64748B; margin-top: 6px;">
                        Diperiksa: Admin Prodi
                    </div>
                </div>
            </div>

            <div>
                <!-- Metadata Version -->
                <div style="font-size: 12px; color: #94A3B8; margin-bottom: 16px;">
                    Versi <?= e((string)($tmpl['version'] ?? '1.0')) ?> &nbsp;&bull;&nbsp; Diperbarui <?= date('d M Y', strtotime($tmpl['updated_at'] ?? 'now')) ?>
                </div>

                <!-- Action Buttons -->
                <div style="display: flex; gap: 10px;">
                    <a href="<?= base_url('/templates/' . $tmpl['id'] . '/download') ?>" class="btn btn-outline" style="flex: 1; padding: 8px 12px; font-size: 12px; justify-content: center; font-weight: 600;">
                        <img src="<?= asset('assets/icons/icon_download.svg') ?>" style="width: 14px; height: 14px;" alt="">
                        <span>Unduh</span>
                    </a>
                    <a href="<?= base_url('/templates/' . $tmpl['id']) ?>" class="btn btn-primary" style="flex: 1; padding: 8px 12px; font-size: 12px; justify-content: center; font-weight: 600;">
                        <span>Lihat Detail</span>
                        <img src="<?= asset('assets/icons/icon_arrow_right.svg') ?>" style="width: 12px; height: 12px; filter: brightness(0) invert(1);" alt="">
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
