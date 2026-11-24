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
    <?php include __DIR__ . '/partials/toolbar.php'; ?>
    <div class="dpt-empty-card" id="dptEmptyState">
        <div class="dpt-empty-icon-wrap" aria-hidden="true">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
        </div>
        <div class="dpt-empty-copy">
            <h2 class="dpt-empty-title">Tidak ada dokumen yang menunggu.</h2>
            <p class="dpt-empty-desc">Dokumen yang dikirim langsung oleh mahasiswa kepada Anda akan muncul di sini.</p>
        </div>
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
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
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
                                            <span><?= e($step['label']) ?></span>
                                        </span>
                                    <?php elseif ($step['state'] === 'active'): ?>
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
                                <a href="<?= e(base_url('/dosen/perlu-tindakan/dari-mahasiswa/' . (int) $card['id'] . '?modal=forward')) ?>" class="dpm-link">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 10 20 15 15 20"/><path d="M4 4v7a4 4 0 0 0 4 4h12"/></svg>
                                    <span>Alihkan ke TU</span>
                                </a>
                                <a href="<?= e(base_url('/dosen/perlu-tindakan/dari-mahasiswa/' . (int) $card['id'])) ?>" class="dpt-btn dpt-btn-review">Tinjau</a>
                                <a href="<?= e(base_url('/dosen/perlu-tindakan/dari-mahasiswa/' . (int) $card['id'] . '?modal=signature-preview')) ?>" class="btn btn-primary dpt-btn dpt-btn-sign dpm-detail-action">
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

    <div class="dpt-empty-card" id="dptNoResult" hidden>
        <div class="dpt-empty-icon-wrap" aria-hidden="true">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </div>
        <div class="dpt-empty-copy">
            <h2 class="dpt-empty-title">Tidak ada dokumen yang cocok.</h2>
            <p class="dpt-empty-desc">Coba ubah kata kunci pencarian atau filter jabatan yang dipilih.</p>
        </div>
    </div>
<?php endif; ?>

<script src="<?= asset('js/dosen-perlu-tindakan.js') ?>?v=<?= time() ?>"></script>
