<?php
$formErrors = isset($formErrors) && is_array($formErrors) ? $formErrors : [];
$oldInput = isset($oldInput) && is_array($oldInput) ? $oldInput : [];
$formMode = isset($formMode) ? (string) $formMode : '';
$returnTo = isset($returnTo) ? (string) $returnTo : '/admin/pengguna/dosen';
$pagination = isset($pagination) && is_array($pagination) ? $pagination : [];
$currentStatus = isset($currentStatus) ? (string) $currentStatus : 'semua';
$currentUnitId = isset($currentUnitId) ? (int) $currentUnitId : 0;
$currentSearch = isset($currentSearch) ? (string) $currentSearch : '';
$totalDosen = isset($totalDosen) ? (int) $totalDosen : 0;
$units = isset($units) && is_array($units) ? $units : [];
$users = isset($users) && is_array($users) ? $users : [];
$basePath = '/admin/pengguna/dosen';
$page = (int) ($pagination['page'] ?? 1);
$pages = (int) ($pagination['pages'] ?? 1);
$addInput = $formMode === 'add' ? $oldInput : [];
$editInput = $formMode === 'edit' ? $oldInput : [];
$fieldError = static function (string $field) use ($formErrors): string {
    return isset($formErrors[$field]) ? '<span class="admin-user-field-error">' . e((string) $formErrors[$field]) . '</span>' : '';
};
$pageUrl = static function (int $number) use ($basePath, $currentStatus, $currentUnitId, $currentSearch): string {
    $query = array_filter([
        'unit_id' => $currentUnitId > 0 ? $currentUnitId : null,
        'status' => $currentStatus !== 'semua' ? $currentStatus : null,
        'search' => $currentSearch !== '' ? $currentSearch : null,
        'page' => $number > 1 ? $number : null,
    ], static fn ($value) => $value !== null);
    return base_url($basePath . ($query !== [] ? '?' . http_build_query($query) : ''));
};
$editAction = isset($editInput['id']) ? base_url('/admin/pengguna/' . (int) $editInput['id'] . '/update') : '';
$resetAction = isset($oldInput['id']) ? base_url('/admin/pengguna/' . (int) $oldInput['id'] . '/reset-password') : '';
?>

<div class="admin-page-container admin-users-page" data-form-mode="<?= e($formMode) ?>" data-user-type="dosen">
    <header class="admin-page-header">
        <h1 class="admin-page-title">Dosen</h1>
        <p class="admin-page-desc">Kelola profil, unit homebase, dan status akun dosen.</p>
        <div class="admin-page-accent"></div>
    </header>

    <nav class="admin-user-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= base_url('/admin/pengguna/mahasiswa') ?>">Pengguna</a>
        <span aria-hidden="true">/</span>
        <span>Dosen</span>
    </nav>

    <section class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">Daftar dosen</h2>
                <p class="admin-muted"><?= (int) $totalDosen ?> akun</p>
            </div>
            <button type="button" class="admin-btn-primary" data-open-modal="modalAddUser">+ Tambah dosen</button>
        </div>

        <form method="GET" action="<?= base_url($basePath) ?>" class="admin-user-filter" id="filterPenggunaForm">
            <label class="admin-user-search">
                <span class="admin-user-sr-only">Cari dosen</span>
                <input type="search" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama, NIP, NIDN, atau email">
            </label>
            <label>
                <span class="admin-user-sr-only">Unit kerja</span>
                <select class="admin-filter-select" name="unit_id" aria-label="Filter unit">
                    <option value="0">Semua unit</option>
                    <?php foreach ($units as $unit): ?>
                        <option value="<?= (int) $unit['id'] ?>" <?= (int) $currentUnitId === (int) $unit['id'] ? 'selected' : '' ?>><?= e($unit['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span class="admin-user-sr-only">Status akun</span>
                <select class="admin-filter-select" name="status" aria-label="Filter status">
                    <option value="semua" <?= $currentStatus === 'semua' ? 'selected' : '' ?>>Semua status</option>
                    <option value="aktif" <?= $currentStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $currentStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </label>
            <button class="admin-btn-outline" type="submit">Terapkan</button>
        </form>

        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr><th>NIP / NIDN</th><th>Nama dosen</th><th>Email</th><th>Unit homebase</th><th>Jabatan</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= e($user['nim_nip'] ?? '-') ?><span class="admin-table-sub">NIDN: <?= e($user['nidn'] ?? '-') ?></span></td>
                            <td><strong><?= e($user['name'] ?? '-') ?></strong></td>
                            <td><?= e($user['email'] ?? '-') ?></td>
                            <td><?= e($user['unit_name'] ?? '-') ?></td>
                            <td><?= e($user['position'] ?? '-') ?></td>
                            <td><span class="admin-badge <?= (int) $user['is_active'] === 1 ? 'admin-badge--active' : 'admin-badge--inactive' ?>"><?= (int) $user['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td>
                                <div class="admin-user-actions">
                                    <button type="button" class="staff-icon-action admin-user-action" data-edit-user data-user="<?= e(json_encode($user, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>" aria-label="Ubah dosen <?= e($user['name']) ?>" title="Ubah"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg></button>
                                    <form method="POST" action="<?= base_url('/admin/pengguna/' . (int) $user['id'] . '/toggle-status') ?>" data-confirm-title="Ubah status akun" data-confirm-message="Yakin ingin mengubah status akun <?= e($user['name']) ?>?">
                                        <?= csrf_field() ?><input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                                        <button type="submit" class="staff-icon-action admin-user-action" aria-label="<?= (int) $user['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?> dosen <?= e($user['name']) ?>" title="<?= (int) $user['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path><line x1="12" y1="2" x2="12" y2="12"></line></svg></button>
                                    </form>
                                    <form method="POST" action="<?= base_url('/admin/pengguna/' . (int) $user['id'] . '/delete') ?>" data-confirm-title="Hapus akun dosen" data-confirm-message="Akun dengan riwayat dokumen atau aktivitas tidak dapat dihapus. Lanjutkan?">
                                        <?= csrf_field() ?><input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                                        <button type="submit" class="staff-icon-action admin-user-action admin-user-action--danger" aria-label="Hapus dosen <?= e($user['name']) ?>" title="Hapus"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6M14 11v6"></path></svg></button>
                                    </form>
                                    <button type="button" class="staff-icon-action admin-user-action" data-reset-user data-user-id="<?= (int) $user['id'] ?>" data-user-name="<?= e($user['name']) ?>" aria-label="Reset kata sandi dosen <?= e($user['name']) ?>" title="Reset kata sandi"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 11a8.1 8.1 0 0 0-14.9-4L3 10"></path><path d="M3 4v6h6"></path><path d="M4 13a8.1 8.1 0 0 0 14.9 4L21 14"></path><path d="M21 20v-6h-6"></path></svg></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($users === []): ?>
                        <tr><td colspan="7"><div class="admin-user-empty">Tidak ada dosen sesuai filter.</div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="admin-pagination-bar" aria-label="Halaman daftar dosen">
                <span>Menampilkan <?= count($users) ?> dari <?= (int) $pagination['total'] ?> dosen</span>
                <div class="admin-pagination-controls">
                    <?php for ($number = 1; $number <= $pages; $number++): ?>
                        <a class="admin-page-number <?= $number === $page ? 'active' : '' ?>" href="<?= $pageUrl($number) ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
                    <?php endfor; ?>
                </div>
            </nav>
        <?php endif; ?>
    </section>
</div>

<div id="modalAddUser" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog" role="dialog" aria-modal="true" aria-labelledby="modalAddUserTitle">
        <header class="modal-signet-header"><h2 class="modal-signet-title" id="modalAddUserTitle">Tambah dosen</h2><button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button></header>
        <form method="POST" action="<?= base_url('/admin/pengguna/store') ?>" id="formAddUser">
            <?= csrf_field() ?><input type="hidden" name="role" value="dosen"><input type="hidden" name="return_to" value="<?= e($returnTo) ?>"><input type="hidden" name="form_mode" value="add">
            <div class="admin-modal-body modal-signet-body">
                <div class="admin-form-grid">
                    <label class="admin-form-group"><span class="admin-form-label">Nama lengkap *</span><input class="admin-form-input" name="name" required value="<?= e($addInput['name'] ?? '') ?>"><?= $fieldError('name') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Email *</span><input class="admin-form-input" type="email" name="email" required value="<?= e($addInput['email'] ?? '') ?>"><?= $fieldError('email') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIP *</span><input class="admin-form-input" name="nim_nip" required value="<?= e($addInput['nim_nip'] ?? '') ?>"><?= $fieldError('nim_nip') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIDN</span><input class="admin-form-input" name="nidn" value="<?= e($addInput['nidn'] ?? '') ?>"><?= $fieldError('nidn') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Unit homebase *</span>
                        <select class="admin-form-select" id="addDosenUnit" name="academic_unit_id" required>
                            <option value="">Pilih unit</option>
                            <?php foreach ($units as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>" data-unit-type="<?= e($unit['type']) ?>" data-has-kajur="<?= (int) $unit['has_kajur'] ?>" data-has-kaprodi="<?= (int) $unit['has_kaprodi'] ?>" <?= (int) ($addInput['academic_unit_id'] ?? 0) === (int) $unit['id'] ? 'selected' : '' ?>><?= e($unit['name']) ?></option>
                            <?php endforeach; ?>
                        </select><?= $fieldError('academic_unit_id') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Jabatan *</span>
                        <select class="admin-form-select" id="addDosenPosition" name="position" required>
                            <option value="Dosen Pengajar" <?= ($addInput['position'] ?? 'Dosen Pengajar') === 'Dosen Pengajar' ? 'selected' : '' ?>>Dosen Pengajar</option>
                            <option value="Ketua Jurusan" data-unit-type="jurusan" data-slot="kajur" <?= ($addInput['position'] ?? '') === 'Ketua Jurusan' || ($addInput['position'] ?? '') === 'Kajur' ? 'selected' : '' ?>>Ketua Jurusan</option>
                            <option value="Kaprodi" data-unit-type="prodi" data-slot="kaprodi" <?= ($addInput['position'] ?? '') === 'Kaprodi' ? 'selected' : '' ?>>Kaprodi</option>
                        </select><?= $fieldError('position') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Nomor telepon</span><input class="admin-form-input" name="phone" value="<?= e($addInput['phone'] ?? '') ?>"><?= $fieldError('phone') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Kata sandi</span><input class="admin-form-input" type="password" name="password" autocomplete="new-password"><span class="admin-form-help">Kosongkan untuk menggunakan kata sandi default.</span><?= $fieldError('password') ?></label>
                </div>
            </div>
            <footer class="modal-signet-footer"><button type="button" class="admin-btn-outline" data-close-modal>Batal</button><button type="submit" class="admin-btn-primary">Simpan dosen</button></footer>
        </form>
    </section>
</div>

<div id="modalEditUser" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog" role="dialog" aria-modal="true" aria-labelledby="modalEditUserTitle">
        <header class="modal-signet-header"><h2 class="modal-signet-title" id="modalEditUserTitle">Ubah dosen</h2><button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button></header>
        <form method="POST" action="<?= e($editAction) ?>" id="formEditUser">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($editInput['id'] ?? '') ?>"><input type="hidden" name="return_to" value="<?= e($editInput['return_to'] ?? $returnTo) ?>"><input type="hidden" name="form_mode" value="edit">
            <div class="admin-modal-body modal-signet-body">
                <div class="admin-form-grid">
                    <label class="admin-form-group"><span class="admin-form-label">Nama lengkap *</span><input class="admin-form-input" id="editUserName" name="name" required value="<?= e($editInput['name'] ?? '') ?>"><?= $fieldError('name') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Email *</span><input class="admin-form-input" id="editUserEmail" type="email" name="email" required value="<?= e($editInput['email'] ?? '') ?>"><?= $fieldError('email') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIP *</span><input class="admin-form-input" id="editUserIdentifier" name="nim_nip" required value="<?= e($editInput['nim_nip'] ?? '') ?>"><?= $fieldError('nim_nip') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIDN</span><input class="admin-form-input" id="editUserNidn" name="nidn" value="<?= e($editInput['nidn'] ?? '') ?>"><?= $fieldError('nidn') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Unit homebase *</span>
                        <select class="admin-form-select" id="editUserUnit" name="academic_unit_id" required><option value="">Pilih unit</option>
                            <?php foreach ($units as $unit): ?><option value="<?= (int) $unit['id'] ?>" <?= (int) ($editInput['academic_unit_id'] ?? 0) === (int) $unit['id'] ? 'selected' : '' ?>><?= e($unit['name']) ?></option><?php endforeach; ?>
                        </select><?= $fieldError('academic_unit_id') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Jabatan *</span><input class="admin-form-input" id="editUserPosition" name="position" required value="<?= e($editInput['position'] ?? '') ?>"><?= $fieldError('position') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Nomor telepon</span><input class="admin-form-input" id="editUserPhone" name="phone" value="<?= e($editInput['phone'] ?? '') ?>"><?= $fieldError('phone') ?></label>
                </div>
            </div>
            <footer class="modal-signet-footer"><button type="button" class="admin-btn-outline" data-close-modal>Batal</button><button type="submit" class="admin-btn-primary">Simpan perubahan</button></footer>
        </form>
    </section>
</div>

<div id="modalResetPassword" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog" role="dialog" aria-modal="true" aria-labelledby="modalResetPasswordTitle">
        <header class="modal-signet-header"><h2 class="modal-signet-title" id="modalResetPasswordTitle">Reset kata sandi dosen</h2><button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button></header>
        <form method="POST" action="<?= e($resetAction) ?>" id="formResetPassword">
            <?= csrf_field() ?><input type="hidden" name="id" id="resetUserId" value="<?= e($oldInput['id'] ?? '') ?>"><input type="hidden" name="return_to" value="<?= e($oldInput['return_to'] ?? $returnTo) ?>">
            <div class="admin-modal-body modal-signet-body">
                <p id="resetUserDescription">Atur kata sandi baru untuk akun ini.</p>
                <label class="admin-form-group"><span class="admin-form-label">Kata sandi baru *</span><input class="admin-form-input" type="password" name="password" minlength="8" required autocomplete="new-password"><?= $fieldError('password') ?></label>
                <label class="admin-form-group"><span class="admin-form-label">Konfirmasi kata sandi *</span><input class="admin-form-input" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"><?= $fieldError('password_confirmation') ?></label>
            </div>
            <footer class="modal-signet-footer"><button type="button" class="admin-btn-outline" data-close-modal>Batal</button><button type="submit" class="admin-btn-primary">Lanjutkan reset</button></footer>
        </form>
    </section>
</div>

<div id="modalConfirmPengguna" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog modal-signet-dialog--confirm" role="dialog" aria-modal="true" aria-labelledby="confirmUserTitle">
        <header class="modal-signet-header"><h2 class="modal-signet-title" id="confirmUserTitle">Konfirmasi tindakan</h2></header>
        <div class="admin-modal-body modal-signet-body"><p id="confirmUserMessage"></p></div>
        <footer class="modal-signet-footer"><button type="button" class="admin-btn-outline" data-close-modal>Batal</button><button type="button" class="admin-btn-danger" id="confirmUserAction">Konfirmasi</button></footer>
    </section>
</div>
