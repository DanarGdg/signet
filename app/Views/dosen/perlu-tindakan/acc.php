<?php
/**
 * Perlu Tindakan > ACC (Dosen).
 * Berkas: app/Views/dosen/perlu-tindakan/acc.php
 * Data : ActionController::acc() (dummy, lihat TODO di controller)
 * Daftar dokumen: partials/daftar-dokumen.php (sama dengan halaman Tanda Tangan)
 */
$groups      = $groups ?? [];
$roleOptions = $roleOptions ?? [];
$defaultRole = $defaultRole ?? '';

$totalCount = 0;
foreach ($groups as $group) {
    $totalCount += count($group['documents']);
}
?>

<div class="dpt-page-head">
    <div class="dosen-page-header">
        <div class="dosen-page-header-text">
            <h1 class="dosen-page-title">Perlu Tindakan ACC</h1>
            <p class="dosen-page-subtitle">Dokumen yang menunggu persetujuan (ACC) Anda.</p>
            <div class="dosen-accent-line"></div>
        </div>
    </div>
</div>

<?php if ($totalCount === 0): ?>
    <?php include BASE_PATH . '/app/Views/dosen/perlu-tindakan/partials/toolbar.php'; ?>
    <div class="dpt-empty-card" id="dptEmptyState">
        <div class="dpt-empty-icon-wrap" aria-hidden="true">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
        </div>
        <div class="dpt-empty-copy">
            <h2 class="dpt-empty-title">Tidak ada dokumen yang menunggu.</h2>
            <p class="dpt-empty-desc">Dokumen yang memerlukan persetujuan (ACC) Anda akan muncul di sini.</p>
        </div>
    </div>
<?php else: ?>
    <?php
        $actionLabel   = 'Setujui';
        $massLabel     = 'Setujui Massal';
        $actionIcon    = 'check';
        $reviewPath    = '/dosen/perlu-tindakan/acc/';
        $detailPath    = '/dosen/perlu-tindakan/acc/';
        $waitAlertDays = 3;
        $urgentDays    = 5;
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
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>
                <span>Setujui <span id="dptMassSubmitCount">0</span> Dokumen</span>
            </button>
        </div>
    </div>

    <?php
        $modalContext = 'acc';
        $userRoleName = is_array($user ?? null)
            ? ($user['lecturer_position'] ?? $user['role_title'] ?? $user['role_name'] ?? 'Ketua Program Studi Teknik Informatika')
            : (is_object($user ?? null) ? ($user->lecturer_position ?? $user->role_title ?? $user->role_name ?? 'Ketua Program Studi Teknik Informatika') : 'Ketua Program Studi Teknik Informatika');
        include BASE_PATH . '/app/Views/components/modal-tanda-tangan-massal.php';
    ?>

<?php endif; ?>

<script src="<?= asset('js/dosen-perlu-tindakan.js') ?>?v=<?= time() ?>"></script>
