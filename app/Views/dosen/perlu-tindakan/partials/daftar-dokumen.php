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
$actionIcon    = $actionIcon ?? 'pen';
$reviewPath    = $reviewPath ?? null;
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
                <input type="checkbox" class="dpt-check dpt-group-check" aria-label="Pilih semua dokumen <?= e($group['name']) ?>">
                <h2 class="dpt-group-title">
                    <?= e($group['name']) ?> · <span class="dpt-group-count"><?= $docCount ?></span>
                </h2>
                <!-- TODO: Aksi massal per grup. Belum ada proses persetujuan atau popup konfirmasi di halaman ini. -->
                <button type="button" class="btn btn-outline dpt-btn dpt-btn-mass-group" disabled>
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
                            <th>Menunggu</th>
                            <th class="dpt-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="dpt-tbody">
                        <?php foreach ($group['documents'] as $doc): ?>
                            <?php
                                $days     = (int) $doc['waiting_days'];
                                $isAlert  = $waitAlertDays === 0 || $days >= $waitAlertDays;
                                $isUrgent = $days >= $urgentDays;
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
                                data-group-key="<?= e($group['key']) ?>">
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
                                <td>
                                    <span class="dpt-wait<?= $isAlert ? ' is-alert' : '' ?>">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        <span><?= $days ?> hari</span>
                                    </span>
                                    <?php if ($isUrgent): ?>
                                        <span class="dpt-urgent">Mendesak</span>
                                    <?php endif; ?>
                                </td>
                                <td class="dpt-col-action">
                                    <a href="<?= e(base_url($detailPath . (int) $doc['id'])) ?>" class="dpt-btn dpt-btn-review dpt-icon-square dpt-icon-square--outline" aria-label="Tinjau" title="Tinjau" data-tooltip="Tinjau">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    <a href="<?= e(base_url($detailPath . (int) $doc['id'])) ?>" class="btn btn-primary dpt-btn dpt-detail-action dpt-icon-square dpt-icon-square--primary" data-id="<?= (int) $doc['id'] ?>" aria-label="<?= e($actionLabel) ?>" title="<?= e($actionLabel) ?>" data-tooltip="<?= e($actionLabel) ?>">
                                        <?= $actionIconSvg ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>
</div>

<p class="dpt-no-result" id="dptNoResult" hidden>Tidak ada dokumen yang cocok dengan pencarian atau filter Anda.</p>
