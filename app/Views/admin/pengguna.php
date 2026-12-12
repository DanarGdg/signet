<?php
/**
 * View: Master Admin — Daftar Akun Lintas Peran (tindak lanjut Akun Nonaktif / Filter)
 *
 * @var string $title
 * @var array  $users
 * @var array  $pagination
 * @var int    $totalUsers
 * @var string $currentStatus
 * @var string $currentRole
 * @var string $currentSearch
 * @var string $returnTo
 */
$users = isset($users) && is_array($users) ? $users : [];
$pagination = isset($pagination) && is_array($pagination) ? $pagination : [];
$totalUsers = isset($totalUsers) ? (int) $totalUsers : count($users);
$currentStatus = isset($currentStatus) ? (string) $currentStatus : 'nonaktif';
$currentRole = isset($currentRole) ? (string) $currentRole : 'semua';
$currentSearch = isset($currentSearch) ? (string) $currentSearch : '';
$returnTo = isset($returnTo) ? (string) $returnTo : '/admin/pengguna?status=nonaktif';
$page = (int) ($pagination['page'] ?? 1);
$pages = (int) ($pagination['pages'] ?? 1);

$roleLabels = [
    'mahasiswa'    => 'Mahasiswa',
    'dosen'        => 'Dosen',
    'staff_tu'     => 'Staff TU',
    'master_admin' => 'Master Admin',
];

$pageUrl = static function (int $number) use ($currentStatus, $currentRole, $currentSearch): string {
    $query = array_filter([
        'status' => $currentStatus,
        'role'   => $currentRole !== 'semua' ? $currentRole : null,
        'search' => $currentSearch !== '' ? $currentSearch : null,
        'page'   => $number > 1 ? $number : null,
    ], static fn ($value) => $value !== null);
    return base_url('/admin/pengguna' . ($query !== [] ? '?' . http_build_query($query) : ''));
};
?>

<div class="admin-page-container admin-users-page" data-user-type="all">
    <header class="admin-page-header">
        <h1 class="admin-page-title"><?= e($currentStatus === 'nonaktif' ? 'Akun nonaktif' : 'Daftar pengguna') ?></h1>
        <p class="admin-page-desc">Tinjau dan kelola status akses akun lintas peran di seluruh jurusan.</p>
        <div class="admin-page-accent"></div>
    </header>

    <nav class="admin-user-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= base_url('/admin/beranda') ?>">Beranda</a>
        <span aria-hidden="true">/</span>
        <span><?= e($currentStatus === 'nonaktif' ? 'Akun Nonaktif' : 'Pengguna') ?></span>
    </nav>

    <section class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">
                    <?= e($currentStatus === 'nonaktif' ? 'Daftar akun nonaktif lintas peran' : 'Daftar akun lintas peran') ?>
                </h2>
                <p class="admin-muted"><?= $totalUsers ?> akun ditemukan</p>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="<?= base_url('/admin/pengguna/mahasiswa') ?>" class="admin-btn-outline">Mahasiswa</a>
                <a href="<?= base_url('/admin/pengguna/dosen') ?>" class="admin-btn-outline">Dosen</a>
                <a href="<?= base_url('/admin/pengguna/staff') ?>" class="admin-btn-outline">Staff TU</a>
            </div>
        </div>

        <form method="GET" action="<?= base_url('/admin/pengguna') ?>" class="admin-user-filter" id="filterPenggunaForm">
            <label class="admin-user-search">
                <span class="admin-user-sr-only">Cari pengguna</span>
                <input type="search" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama, NIM/NIP, atau email">
            </label>
            <label>
                <span class="admin-user-sr-only">Peran</span>
                <select class="admin-filter-select" name="role" aria-label="Filter peran">
                    <option value="semua" <?= $currentRole === 'semua' ? 'selected' : '' ?>>Semua peran</option>
                    <?php foreach ($roleLabels as $roleKey => $roleLabel): ?>
                        <option value="<?= e($roleKey) ?>" <?= $currentRole === $roleKey ? 'selected' : '' ?>><?= e($roleLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span class="admin-user-sr-only">Status akun</span>
                <select class="admin-filter-select" name="status" aria-label="Filter status">
                    <option value="nonaktif" <?= $currentStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    <option value="aktif" <?= $currentStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="semua" <?= $currentStatus === 'semua' ? 'selected' : '' ?>>Semua status</option>
                </select>
            </label>
            <button class="admin-btn-outline" type="submit">Terapkan</button>
        </form>

        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>NIM / NIP</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Unit Akademik</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <?php
                        $roleKey = (string) ($user['role'] ?? '');
                        $roleLabel = $roleLabels[$roleKey] ?? ucwords(str_replace('_', ' ', $roleKey));
                        if ($roleKey === 'staff_tu' && !empty($user['service_category'])) {
                            $roleLabel .= ' · ' . (string) $user['service_category'];
                        }
                        $isActive = (int) ($user['is_active'] ?? 0) === 1;
                        ?>
                        <tr>
                            <td><?= e($user['nim_nip'] ?? '-') ?></td>
                            <td><strong><?= e($user['name'] ?? '-') ?></strong></td>
                            <td><?= e($user['email'] ?? '-') ?></td>
                            <td><span class="admin-role-badge admin-role-badge--primary"><?= e($roleLabel) ?></span></td>
                            <td><?= e($user['unit_name'] ?? '-') ?></td>
                            <td>
                                <span class="admin-badge <?= $isActive ? 'admin-badge--active' : 'admin-badge--inactive' ?>">
                                    <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td>
                                <div class="admin-user-actions">
                                    <form method="POST" action="<?= base_url('/admin/pengguna/' . (int) $user['id'] . '/toggle-status') ?>"
                                          data-confirm-title="<?= $isActive ? 'Nonaktifkan akun' : 'Aktifkan akun' ?>"
                                          data-confirm-message="Yakin ingin <?= $isActive ? 'menonaktifkan' : 'mengaktifkan kembali' ?> akun <?= e($user['name'] ?? '') ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                                        <button type="submit" class="staff-icon-action admin-user-action"
                                                aria-label="<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($user['name'] ?? '') ?>"
                                                title="<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path>
                                                <line x1="12" y1="2" x2="12" y2="12"></line>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($users === []): ?>
                        <tr>
                            <td colspan="7">
                                <div class="admin-user-empty">
                                    <?= $currentStatus === 'nonaktif' ? 'Tidak ada akun nonaktif saat ini.' : 'Tidak ada akun sesuai filter.' ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="admin-pagination-bar" aria-label="Halaman daftar akun">
                <span>Menampilkan <?= count($users) ?> dari <?= $totalUsers ?> akun</span>
                <div class="admin-pagination-controls">
                    <?php for ($number = 1; $number <= $pages; $number++): ?>
                        <a class="admin-page-number <?= $number === $page ? 'active' : '' ?>" href="<?= $pageUrl($number) ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
                    <?php endfor; ?>
                </div>
            </nav>
        <?php endif; ?>
    </section>
</div>

<div id="modalConfirmPengguna" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog modal-signet-dialog--confirm" role="dialog" aria-modal="true" aria-labelledby="confirmUserTitle">
        <header class="modal-signet-header"><h2 class="modal-signet-title" id="confirmUserTitle">Konfirmasi tindakan</h2></header>
        <div class="admin-modal-body modal-signet-body"><p id="confirmUserMessage"></p></div>
        <footer class="modal-signet-footer"><button type="button" class="admin-btn-outline" data-close-modal>Batal</button><button type="button" class="admin-btn-danger" id="confirmUserAction">Konfirmasi</button></footer>
    </section>
</div>
