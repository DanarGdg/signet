<?php
/**
 * Partial bersama: toolbar dan daftar dokumen per grup dalam bentuk tabel.
 * Dipakai oleh Perlu Tindakan > Tanda Tangan dan Perlu Tindakan > ACC.
 * Berkas: app/Views/dosen/perlu-tindakan/partials/daftar-dokumen.php
 * Perilaku: public/js/dosen-perlu-tindakan.js
 * Gaya    : public/css/dosen-perlu-tindakan.css
 *
 * @var array       $groups        Grup dokumen (lihat ActionController)
 * @var array       $roleOptions   Daftar jabatan untuk dropdown
 * @var string      $defaultRole   Jabatan yang aktif saat dibuka ('' = semua)
 * @var string      $actionLabel   Label tombol per baris ("Tanda Tangani" / "Setujui")
 * @var string      $massLabel     Label tombol massal per grup
 * @var string      $actionIcon    'pen' atau 'check'
 * @var string|null $reviewPath    Awalan URL tombol Tinjau (null = tombol tanpa tautan)
 * @var int         $waitAlertDays Lama menunggu (hari) mulai diberi warna peringatan (0 = selalu)
 * @var int         $urgentDays    Lama menunggu (hari) mulai diberi label "Mendesak"
 */
$groups        = $groups ?? [];
$roleOptions   = $roleOptions ?? [];
$defaultRole   = $defaultRole ?? '';
$actionLabel   = $actionLabel ?? 'Tanda Tangani';
$massLabel     = $massLabel ?? 'Tanda Tangani Massal';
$actionIcon       = $actionIcon ?? 'pen';
$quickActionModal = $quickActionModal ?? ($actionIcon === 'check' ? 'confirm' : 'signature-preview');
$quickActionQuery = $quickActionModal === 'confirm' ? '?modal=confirm' : '?modal=signature-preview';
$reviewPath       = $reviewPath ?? null;
$detailPath    = $detailPath ?? ($reviewPath ?? '/dosen/perlu-tindakan/tanda-tangan/');
$waitAlertDays = $waitAlertDays ?? 0;
$urgentDays    = $urgentDays ?? 5;

$iconPen   = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>';
$iconCheck = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>';
$actionIconSvg = $actionIcon === 'check' ? $iconCheck : $iconPen;
?>

<?php include __DIR__ . '/toolbar.php'; ?>

<div class="dpt-groups" id="dptGroups">
    <?php foreach ($groups as $group): ?>
        <?php $docCount = count($group['documents']); ?>
        <section class="dpt-group" data-group="<?= e($group['key']) ?>">
            <header class="dpt-group-head">
                <h2 class="dpt-group-title">
                    <?= e($group['name']) ?> · <span class="dpt-group-count"><?= $docCount ?></span>
                </h2>
                <button type="button" class="btn btn-outline dpt-btn dpt-btn-mass-group"<?= $docCount === 0 ? ' disabled' : '' ?>>
                    <?= $actionIconSvg ?>
                    <span><?= e($massLabel) ?></span>
                    <span class="dpt-count" hidden></span>
                </button>
            </header>

            <div class="dpt-table-scroll">
                <table class="table-docs dpt-table">
                    <thead>
                        <tr>
                            <th class="dpt-col-check">
                                <input type="checkbox" class="dpt-check dpt-table-check" aria-label="Pilih semua di tabel ini">
                            </th>
                            <th>No. Pengajuan</th>
                            <th>Pemohon</th>
                            <th>Alur</th>
                            <th>Peran</th>
                            <th class="dpt-col-wait">Menunggu</th>
                            <th class="dpt-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="dpt-tbody">
                        <?php foreach ($group['documents'] as $rowIndex => $doc): ?>
                            <?php
                                $days     = (int) $doc['waiting_days'];
                                $isAlert  = $waitAlertDays === 0 || $days >= $waitAlertDays;
                                $isUrgent = $days >= $urgentDays;
                                $isExtra  = $rowIndex >= 4;
                                $searchText = mb_strtolower($group['name'] . ' ' . $doc['code'] . ' ' . $doc['applicant'] . ' ' . $doc['applicant_meta']);
                            ?>
                            <tr class="dpt-row"
                                data-search="<?= e($searchText) ?>"
                                data-role="<?= e($doc['role']) ?>"
                                data-wait="<?= $days ?>"
                                data-code="<?= e($doc['code']) ?>"
                                data-id="<?= (int) $doc['id'] ?>"
                                data-applicant="<?= e($doc['applicant']) ?>"
                                data-applicant-meta="<?= e($doc['applicant_meta']) ?>"
                                data-group-name="<?= e($group['name']) ?>"
                                data-group-key="<?= e($group['key']) ?>"<?= $isExtra ? ' data-extra-row="true" hidden' : '' ?>>
                                <td class="dpt-col-check">
                                    <input type="checkbox" class="dpt-check dpt-row-check" value="<?= (int) $doc['id'] ?>" aria-label="Pilih <?= e($doc['code']) ?>">
                                </td>
                                <td class="dpt-code"><?= e($doc['code']) ?></td>
                                <td>
                                    <div class="dpt-applicant-name"><?= e($doc['applicant']) ?></div>
                                    <div class="dpt-applicant-meta"><?= e($doc['applicant_meta']) ?></div>
                                </td>
                                <td>
                                    <div class="dpt-flow">
                                        <?php foreach ($doc['steps'] as $i => $step): ?>
                                            <?php if ($i > 0): ?>
                                                <span class="dpt-flow-line<?= $doc['steps'][$i - 1]['state'] === 'done' ? ' is-done' : '' ?>" aria-hidden="true"></span>
                                            <?php endif; ?>
                                            <span class="dpt-flow-step is-<?= e($step['state']) ?>">
                                                <span class="dpt-flow-dot" aria-hidden="true">
                                                    <?php if ($step['state'] === 'done'): ?>
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                    <?php elseif ($step['state'] === 'pending'): ?>
                                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="dpt-flow-label"><?= e($step['label']) ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="dpt-role-badge"><?= e($doc['role']) ?></span>
                                </td>
                                <td class="dpt-col-wait">
                                    <span class="dpt-wait<?= $isAlert ? ' is-alert' : '' ?>">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        <span><?= $days ?> hari</span>
                                    </span>
                                    <?php if ($isUrgent): ?>
                                        <span class="dpt-urgent">Mendesak</span>
                                    <?php endif; ?>
                                </td>
                                <td class="dpt-col-action">
                                    <div class="dpt-action-wrap">
                                        <a href="<?= e(base_url($detailPath . (int) $doc['id'])) ?>" class="dpt-btn dpt-btn-review">
                                            Tinjau
                                        </a>
                                        <a href="<?= e(base_url($detailPath . (int) $doc['id'] . $quickActionQuery)) ?>" class="btn btn-primary dpt-btn dpt-btn-sign dpt-detail-action" data-id="<?= (int) $doc['id'] ?>">
                                            <?= $actionIconSvg ?>
                                            <span><?= e($actionLabel) ?></span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($docCount > 4): ?>
                <button type="button" class="dpt-show-more-btn" data-expanded="false" data-remaining="<?= $docCount - 4 ?>">
                    <span class="dpt-show-more-text">Tampilkan <?= $docCount - 4 ?> lainnya</span>
                    <svg class="dpt-show-more-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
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
