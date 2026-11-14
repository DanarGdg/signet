<?php
/**
 * Perlu Tindakan > Tanda Tangan (Dosen).
 * Berkas: app/Views/dosen/perlu-tindakan/tanda-tangan.php
 * Data : ActionController::signature() (dummy, lihat TODO di controller)
 * Daftar dokumen: partials/daftar-dokumen.php (dipakai juga oleh halaman ACC)
 */
$groups      = $groups ?? [];
$roleOptions = $roleOptions ?? [];

$totalCount = 0;
foreach ($groups as $group) {
    $totalCount += count($group['documents']);
}
?>

<div class="dpt-page-head">
    <div class="dosen-page-header">
        <div class="dosen-page-header-text">
            <h1 class="dosen-page-title">Perlu Tindakan Tanda Tangan</h1>
            <p class="dosen-page-subtitle">Dokumen yang menunggu tanda tangan, persetujuan, atau tinjauan Anda.</p>
            <div class="dosen-accent-line"></div>
        </div>
    </div>
</div>

<div class="dosen-empty-container dpt-empty" id="dptEmptyState" <?= $totalCount === 0 ? '' : 'hidden' ?>>
    <div class="dosen-empty-icon-wrapper">
        <img src="<?= asset('assets/icons/icon_ttd_dokumen.svg') ?>" class="dosen-empty-icon" alt="">
    </div>
    <div class="dosen-empty-title">Tidak ada dokumen yang menunggu tanda tangan Anda.</div>
</div>

<?php if ($totalCount > 0): ?>
    <?php
        $actionLabel   = 'Tanda Tangani';
        $massLabel     = 'Tanda Tangani Massal';
        $actionIcon    = 'pen';
        $reviewPath    = null;
        $detailPath    = '/dosen/perlu-tindakan/tanda-tangan/';
        $waitAlertDays = 0;
        $urgentDays    = 5;
        $defaultRole   = '';
        include BASE_PATH . '/app/Views/dosen/perlu-tindakan/partials/daftar-dokumen.php';
    ?>

    <!-- Bar aksi massal (sticky bottom) -->
    <div class="dpt-selection-bar" id="dptSelectionBar" hidden aria-live="polite">
        <div class="dpt-selection-bar-content">
            <div class="dpt-selection-info">
                <span class="dpt-selection-badge" id="dptSelectionBadgeCount">0</span>
                <span class="dpt-selection-text">
                    <span id="dptSelectionCount">0</span> dokumen dipilih
                </span>
                <button type="button" class="dpt-selection-cancel" id="dptSelectionCancel">Batalkan pilihan</button>
            </div>
            <button type="button" class="btn dpt-btn-mass-submit" id="dptMassSubmit">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                <span>Tanda Tangani <span id="dptMassSubmitCount">0</span> Dokumen</span>
            </button>
        </div>
    </div>

    <!-- Modal Alur Tanda Tangan Massal (Frame 3, 4, 5, 6) -->
    <?php
        $modalContext = 'signature';
        $userRoleName = is_array($user ?? null)
            ? ($user['role_title'] ?? $user['role_name'] ?? 'Ketua Program Studi Teknik Informatika')
            : (is_object($user ?? null) ? ($user->role_title ?? $user->role_name ?? 'Ketua Program Studi Teknik Informatika') : 'Ketua Program Studi Teknik Informatika');
        include BASE_PATH . '/app/Views/components/modal-tanda-tangan-massal.php';
    ?>

    <script src="<?= asset('js/dosen-perlu-tindakan.js') ?>?v=<?= time() ?>"></script>
<?php endif; ?>
