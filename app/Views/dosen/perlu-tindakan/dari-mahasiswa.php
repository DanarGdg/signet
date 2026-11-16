<?php
/**
 * Perlu Tindakan > Dari Mahasiswa (Dosen).
 * Berkas: app/Views/dosen/perlu-tindakan/dari-mahasiswa.php
 * Data : ActionController::fromStudent() (dummy, lihat TODO di controller)
 * Toolbar: partials/toolbar.php (bersama dengan Tanda Tangan dan ACC)
 * Gaya kartu: public/css/dosen-dari-mahasiswa.css
 */
$cards       = $cards ?? [];
$roleOptions = $roleOptions ?? [];
$defaultRole = $defaultRole ?? '';
?>

<div class="dpt-page-head">
    <div class="dosen-page-header">
        <div class="dosen-page-header-text">
            <h1 class="dosen-page-title">Perlu Tindakan Dari Mahasiswa</h1>
            <p class="dosen-page-subtitle">Daftar dokumen atau pengajuan langsung dari mahasiswa bimbingan atau akademik.</p>
            <div class="dosen-accent-line"></div>
        </div>
    </div>
</div>

<?php if (empty($cards)): ?>
    <div class="dosen-empty-container dpt-empty">
        <div class="dosen-empty-icon-wrapper">
            <img src="<?= asset('assets/icons/icon_ttd_dokumen.svg') ?>" class="dosen-empty-icon" alt="">
        </div>
        <div class="dosen-empty-title">Tidak ada dokumen dari mahasiswa yang menunggu Anda.</div>
    </div>
<?php else: ?>
    <?php include __DIR__ . '/partials/toolbar.php'; ?>

    <div class="dpt-groups dpm-groups" id="dptGroups">
        <section class="dpt-group dpm-list" data-group="dari-mahasiswa">
            <div class="dpt-tbody dpm-cards">
                <?php foreach ($cards as $card): ?>
                    <?php
                        $hours = (int) $card['waiting_hours'];
                        $waitLabel = $hours < 24 ? $hours . ' jam' : intdiv($hours, 24) . ' hari';
                        $searchText = mb_strtolower($card['title'] . ' ' . $card['code'] . ' ' . $card['applicant'] . ' ' . $card['nim'] . ' ' . $card['class']);
                    ?>
                    <article class="dpt-row dpm-card"
                             data-search="<?= e($searchText) ?>"
                             data-role="<?= e($card['role']) ?>"
                             data-wait="<?= $hours ?>"
                             data-code="<?= e($card['code']) ?>">
                        <div class="dpm-card-head">
                            <div class="dpm-title-row">
                                <h2 class="dpm-title"><?= e($card['title']) ?></h2>
                                <span class="dpm-code"><?= e($card['code']) ?></span>
                            </div>
                            <span class="dpt-wait dpm-wait">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                <span><?= e($waitLabel) ?></span>
                            </span>
                        </div>

                        <div class="dpm-applicant">
                            <span class="dpm-applicant-name"><?= e($card['applicant']) ?></span>
                            <span class="dpm-sep" aria-hidden="true">•</span>
                            <span><?= e($card['nim']) ?></span>
                            <span class="dpm-sep" aria-hidden="true">•</span>
                            <span><?= e($card['class']) ?></span>
                            <span class="dpm-route"><?= e($card['route_label']) ?></span>
                        </div>

                        <p class="dpm-date">Diajukan <?= e($card['submitted_label']) ?></p>

                        <div class="dpm-foot">
                            <div class="dpm-flow">
                                <?php foreach ($card['steps'] as $i => $step): ?>
                                    <?php if ($i > 0): ?>
                                        <span class="flow-arrow" aria-hidden="true">&rsaquo;</span>
                                    <?php endif; ?>
                                    <?php if ($step['state'] === 'done'): ?>
                                        <span class="flow-chip done">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                            <span><?= e($step['label']) ?></span>
                                        </span>
                                    <?php elseif ($step['state'] === 'active'): ?>
                                        <!-- TODO: Fungsi chip langkah dosen di Figma belum jelas (hanya penanda, tanpa dropdown). Saat ada kebutuhan, isi dengan detail langkah. -->
                                        <span class="dpm-chip-active">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                            <span><?= e($step['label']) ?></span>
                                            <span class="dpm-chip-dot" aria-hidden="true">•</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="flow-chip pending"><span><?= e($step['label']) ?></span></span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>

                            <div class="dpm-actions">
                                <a href="<?= e(base_url('/dosen/perlu-tindakan/dari-mahasiswa/' . (int) $card['id'])) ?>" class="dpm-link">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 10 20 15 15 20"/><path d="M4 4v7a4 4 0 0 0 4 4h12"/></svg>
                                    <span>Alihkan ke TU</span>
                                </a>
                                <a href="<?= e(base_url('/dosen/perlu-tindakan/dari-mahasiswa/' . (int) $card['id'])) ?>" class="dpt-btn dpt-btn-review">Tinjau</a>
                                <a href="<?= e(base_url('/dosen/perlu-tindakan/dari-mahasiswa/' . (int) $card['id'])) ?>" class="btn btn-primary dpt-btn dpm-detail-action">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                    <span>Tanda Tangani</span>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <p class="dpt-no-result" id="dptNoResult" hidden>Tidak ada hasil yang cocok dengan pencarian atau filter Anda.</p>

    <script src="<?= asset('js/dosen-perlu-tindakan.js') ?>"></script>
<?php endif; ?>
