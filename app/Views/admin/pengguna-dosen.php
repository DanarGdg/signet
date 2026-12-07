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
$jurusans = isset($jurusans) && is_array($jurusans) ? $jurusans : [];
$selectedJurusan = isset($selectedJurusan) && is_array($selectedJurusan) ? $selectedJurusan : null;
$currentJurusanId = isset($currentJurusanId) ? (int) $currentJurusanId : 0;
$users = isset($users) && is_array($users) ? $users : [];
$jurusanUnits = array_values(array_filter(
    $units,
    static fn (array $unit): bool => ($unit['type'] ?? '') === 'jurusan'
));
$prodiUnits = array_values(array_filter(
    $units,
    static fn (array $unit): bool => ($unit['type'] ?? '') === 'prodi'
));
$normalizePosition = static function (string $raw): string {
    $lower = strtolower(trim($raw));
    foreach (['kajur', 'ketua jurusan', 'kepala jurusan'] as $prefix) {
        if ($lower === $prefix || str_starts_with($lower, $prefix . ' ')) {
            return 'Ketua Jurusan';
        }
    }
    foreach (['sekjur', 'sekretaris jurusan'] as $prefix) {
        if ($lower === $prefix || str_starts_with($lower, $prefix . ' ')) {
            return 'Sekretaris Jurusan';
        }
    }
    foreach (['kaprodi', 'ketua prodi', 'ketua program studi', 'kepala prodi', 'kepala program studi'] as $prefix) {
        if ($lower === $prefix || str_starts_with($lower, $prefix . ' ')) {
            return 'Kaprodi';
        }
    }
    return 'Dosen Pengajar';
};
$basePath = $currentJurusanId > 0 ? '/admin/pengguna/dosen/' . $currentJurusanId : '/admin/pengguna/dosen';
$isDetail = $selectedJurusan !== null;
$page = (int) ($pagination['page'] ?? 1);
$pages = (int) ($pagination['pages'] ?? 1);
$addInput = $formMode === 'add' ? $oldInput : [];
$editInput = $formMode === 'edit' ? $oldInput : [];
$editLecturerId = 0;
if ($editInput !== [] && isset($editInput['id'])) {
    $editUserId = (int) $editInput['id'];
    foreach ($users as $candidateUser) {
        if ((int) ($candidateUser['id'] ?? 0) === $editUserId) {
            $editLecturerId = (int) ($candidateUser['lecturer_id'] ?? 0);
            break;
        }
    }
}
$addPosition = $normalizePosition((string) ($addInput['position'] ?? 'Dosen Pengajar'));
$editPosition = $normalizePosition((string) ($editInput['position'] ?? 'Dosen Pengajar'));
$addAffiliationIds = array_map('strval', (array) ($addInput['affiliation_unit_ids'] ?? []));
$editAffiliationIds = array_map('strval', (array) ($editInput['affiliation_unit_ids'] ?? []));
$fieldError = static function (string $field) use ($formErrors): string {
    return isset($formErrors[$field]) ? '<span class="admin-user-field-error">' . e((string) $formErrors[$field]) . '</span>' : '';
};
$pageUrl = static function (int $number) use ($basePath, $currentStatus, $currentSearch): string {
    $query = array_filter([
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
        <?php if ($isDetail): ?><a href="<?= base_url('/admin/pengguna/dosen') ?>">Dosen</a><span aria-hidden="true">/</span><?php endif; ?>
        <span><?= $isDetail ? e((string) ($selectedJurusan['name'] ?? '')) : 'Dosen' ?></span>
    </nav>

    <?php if (!$isDetail): ?>
        <section class="admin-card">
            <div class="admin-card-header">
                <div><h2 class="admin-card-title">Pilih Jurusan</h2><p class="admin-muted">Setiap Jurusan menampilkan Kajur dan Kaprodi terlebih dahulu, lalu dosen pengajar.</p></div>
                <button type="button" class="admin-btn-primary" data-open-modal="modalAddUser">+ Tambah dosen</button>
            </div>
            <div class="admin-user-unit-grid">
                <?php foreach ($jurusans as $jurusan): ?>
                    <a class="admin-user-unit-card" href="<?= base_url('/admin/pengguna/dosen/' . (int) $jurusan['id']) ?>">
                        <span class="admin-user-unit-card__eyebrow">JURUSAN</span>
                        <strong><?= e($jurusan['name'] ?? '') ?></strong>
                        <span class="admin-user-unit-card__meta"><?= e($jurusan['code'] ?? '') ?></span>
                        <span class="admin-user-unit-card__counts"><?= (int) ($jurusan['lecturer_count'] ?? 0) ?> dosen</span>
                    </a>
                <?php endforeach; ?>
                <?php if ($jurusans === []): ?><div class="admin-user-empty">Belum ada Jurusan aktif.</div><?php endif; ?>
            </div>
        </section>
    <?php else: ?>
    <section class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">Dosen — <?= e((string) ($selectedJurusan['name'] ?? '')) ?></h2>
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
                    <tr><th>NIP / NIDN</th><th>Nama dosen</th><th>Email</th><th>Homebase / Afiliasi</th><th>Jabatan Struktural</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= e($user['nim_nip'] ?? '-') ?><span class="admin-table-sub">NIDN: <?= e($user['nidn'] ?? '-') ?></span></td>
                            <td><strong><?= e($user['name'] ?? '-') ?></strong></td>
                            <td><?= e($user['email'] ?? '-') ?></td>
                            <td>
                                <?= e($user['unit_name'] ?? '-') ?>
                                <?php if (!empty($user['lecturer_affiliations_text'])): ?>
                                    <span class="admin-table-sub">Mengajar: <?= e(str_replace("\n", ', ', (string) $user['lecturer_affiliations_text'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <?php
                            $rawPosition = trim((string) ($user['structural_position_name'] ?? ''));
                            if ($rawPosition === '') {
                                $rawPosition = trim((string) ($user['position'] ?? ''));
                            }
                            $displayPosition = $rawPosition !== '' ? $normalizePosition($rawPosition) : '-';
                            $structuralUnitName = trim((string) ($user['structural_position_unit_name'] ?? ''));
                            ?>
                            <td>
                                <?= e($displayPosition) ?>
                                <?php if ($displayPosition === 'Kaprodi' && $structuralUnitName !== ''): ?>
                                    <span class="admin-table-sub">Prodi: <?= e($structuralUnitName) ?></span>
                                <?php endif; ?>
                            </td>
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
                                    <?php $hasPin = filter_var($user['has_pin'] ?? false, FILTER_VALIDATE_BOOLEAN); ?>
                                    <?php if ($hasPin): ?>
                                        <button type="button" class="staff-icon-action admin-user-action" data-reset-pin data-user-id="<?= (int) $user['id'] ?>" data-user-name="<?= e($user['name']) ?>" data-user-identifier="<?= e($user['nim_nip'] ?? '-') ?>" data-user-role="Dosen" aria-label="Reset PIN dosen <?= e($user['name']) ?>" title="Reset PIN"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg></button>
                                    <?php else: ?>
                                        <button type="button" class="staff-icon-action admin-user-action" disabled aria-disabled="true" aria-label="PIN belum diatur untuk <?= e($user['name']) ?>" title="PIN belum diatur"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg></button>
                                    <?php endif; ?>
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
    <?php endif; ?>
</div>

<div id="modalAddUser" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog" role="dialog" aria-modal="true" aria-labelledby="modalAddUserTitle">
        <header class="modal-signet-header"><h2 class="modal-signet-title" id="modalAddUserTitle">Tambah dosen</h2><button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button></header>
        <form method="POST" action="<?= base_url('/admin/pengguna/store') ?>" id="formAddUser">
            <?= csrf_field() ?><input type="hidden" name="role" value="dosen"><input type="hidden" name="return_to" value="<?= e($returnTo) ?>"><input type="hidden" name="form_mode" value="add">
            <div class="admin-modal-body modal-signet-body">
                <div class="admin-form-grid">
                    <label class="admin-form-group"><span class="admin-form-label">Jabatan *</span>
                        <select class="admin-form-select" id="addDosenPosition" name="position" required>
                            <option value="Dosen Pengajar" <?= $addPosition === 'Dosen Pengajar' ? 'selected' : '' ?>>Dosen Pengajar</option>
                            <option value="Ketua Jurusan" <?= $addPosition === 'Ketua Jurusan' ? 'selected' : '' ?>>Ketua Jurusan</option>
                            <option value="Sekretaris Jurusan" <?= $addPosition === 'Sekretaris Jurusan' ? 'selected' : '' ?>>Sekretaris Jurusan</option>
                            <option value="Kaprodi" <?= $addPosition === 'Kaprodi' ? 'selected' : '' ?>>Kaprodi</option>
                        </select><?= $fieldError('position') ?>
                        <span class="admin-form-help">Setiap Jurusan hanya memiliki satu Ketua Jurusan &amp; Sekretaris Jurusan, dan setiap Prodi satu Kaprodi.</span>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label" id="addDosenUnitLabel">Unit homebase *</span>
                        <select class="admin-form-select" id="addDosenUnit" name="academic_unit_id" required>
                            <option value="">Pilih Jurusan</option>
                            <?php foreach ($jurusanUnits as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>"
                                        data-unit-type="jurusan"
                                        data-has-kajur="<?= (int) ($unit['has_kajur'] ?? 0) ?>"
                                        data-kajur-lecturer-id="<?= (int) ($unit['kajur_lecturer_id'] ?? 0) ?>"
                                        data-has-sekjur="<?= (int) ($unit['has_sekjur'] ?? 0) ?>"
                                        data-sekjur-lecturer-id="<?= (int) ($unit['sekjur_lecturer_id'] ?? 0) ?>"
                                        <?= (int) ($addInput['academic_unit_id'] ?? $currentJurusanId) === (int) $unit['id'] ? 'selected' : '' ?>><?= e($unit['name']) ?></option>
                            <?php endforeach; ?>
                        </select><?= $fieldError('academic_unit_id') ?>
                    </label>
                    <label class="admin-form-group admin-form-group--full" id="addDosenPositionProdiGroup" <?= $addPosition === 'Kaprodi' ? '' : 'hidden' ?>>
                        <span class="admin-form-label">Program Studi yang Dipimpin *</span>
                        <select class="admin-form-select" id="addDosenPositionProdi" name="position_prodi_id" <?= $addPosition === 'Kaprodi' ? 'required' : 'disabled' ?>>
                            <option value="">Pilih Program Studi</option>
                            <?php foreach ($prodiUnits as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>"
                                        data-parent-id="<?= (int) ($unit['parent_id'] ?? 0) ?>"
                                        data-has-kaprodi="<?= (int) ($unit['has_kaprodi'] ?? 0) ?>"
                                        data-kaprodi-lecturer-id="<?= (int) ($unit['kaprodi_lecturer_id'] ?? 0) ?>"
                                        <?= (int) ($addInput['position_prodi_id'] ?? 0) === (int) $unit['id'] ? 'selected' : '' ?>><?= e($unit['name']) ?></option>
                            <?php endforeach; ?>
                        </select><?= $fieldError('position_prodi_id') ?>
                        <span class="admin-form-help">Hanya menampilkan Program Studi aktif di bawah Jurusan homebase yang slot Kaprodi-nya masih tersedia.</span>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Nama lengkap *</span><input class="admin-form-input" name="name" required value="<?= e($addInput['name'] ?? '') ?>"><?= $fieldError('name') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Email *</span><input class="admin-form-input" type="email" name="email" required value="<?= e($addInput['email'] ?? '') ?>"><?= $fieldError('email') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIP *</span><input class="admin-form-input" name="nim_nip" required value="<?= e($addInput['nim_nip'] ?? '') ?>"><?= $fieldError('nim_nip') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIDN</span><input class="admin-form-input" name="nidn" value="<?= e($addInput['nidn'] ?? '') ?>"><?= $fieldError('nidn') ?></label>
                    <div class="admin-form-group admin-form-group--full">
                        <span class="admin-form-label">Afiliasi mengajar tambahan</span>
                        <div class="admin-checkbox-list admin-affiliation-checkbox-list" id="addDosenAffiliations" role="group" aria-label="Afiliasi mengajar tambahan">
                            <?php foreach ($jurusanUnits as $unit): ?>
                                <?php $unitId = (int) $unit['id']; ?>
                                <label class="admin-checkbox-item" data-affiliation-item="<?= $unitId ?>">
                                    <input type="checkbox"
                                           name="affiliation_unit_ids[]"
                                           value="<?= $unitId ?>"
                                           <?= $unitId !== (int) ($addInput['academic_unit_id'] ?? $currentJurusanId) && in_array((string) $unitId, $addAffiliationIds, true) ? 'checked' : '' ?>>
                                    <span><?= e($unit['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?= $fieldError('affiliation_unit_ids') ?>
                        <span class="admin-form-help">Pilih satu atau beberapa Jurusan tempat dosen juga mengajar. Homebase otomatis menjadi afiliasi utama.</span>
                    </div>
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
        <form method="POST" action="<?= e($editAction) ?>" id="formEditUser" data-lecturer-id="<?= $editLecturerId > 0 ? $editLecturerId : '' ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($editInput['id'] ?? '') ?>"><input type="hidden" name="return_to" value="<?= e($editInput['return_to'] ?? $returnTo) ?>"><input type="hidden" name="form_mode" value="edit">
            <div class="admin-modal-body modal-signet-body">
                <div class="admin-form-grid">
                    <label class="admin-form-group"><span class="admin-form-label">Jabatan *</span>
                        <select class="admin-form-select" id="editUserPosition" name="position" required>
                            <option value="Dosen Pengajar" <?= $editPosition === 'Dosen Pengajar' ? 'selected' : '' ?>>Dosen Pengajar</option>
                            <option value="Ketua Jurusan" <?= $editPosition === 'Ketua Jurusan' ? 'selected' : '' ?>>Ketua Jurusan</option>
                            <option value="Sekretaris Jurusan" <?= $editPosition === 'Sekretaris Jurusan' ? 'selected' : '' ?>>Sekretaris Jurusan</option>
                            <option value="Kaprodi" <?= $editPosition === 'Kaprodi' ? 'selected' : '' ?>>Kaprodi</option>
                        </select><?= $fieldError('position') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Unit homebase *</span>
                        <select class="admin-form-select" id="editUserUnit" name="academic_unit_id" required><option value="">Pilih Jurusan</option>
                            <?php foreach ($jurusanUnits as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>"
                                        data-unit-type="jurusan"
                                        data-has-kajur="<?= (int) ($unit['has_kajur'] ?? 0) ?>"
                                        data-kajur-lecturer-id="<?= (int) ($unit['kajur_lecturer_id'] ?? 0) ?>"
                                        data-has-sekjur="<?= (int) ($unit['has_sekjur'] ?? 0) ?>"
                                        data-sekjur-lecturer-id="<?= (int) ($unit['sekjur_lecturer_id'] ?? 0) ?>"
                                        <?= (int) ($editInput['academic_unit_id'] ?? 0) === (int) $unit['id'] ? 'selected' : '' ?>><?= e($unit['name']) ?></option>
                            <?php endforeach; ?>
                        </select><?= $fieldError('academic_unit_id') ?>
                    </label>
                    <label class="admin-form-group admin-form-group--full" id="editDosenPositionProdiGroup" <?= $editPosition === 'Kaprodi' ? '' : 'hidden' ?>>
                        <span class="admin-form-label">Program Studi yang Dipimpin *</span>
                        <select class="admin-form-select" id="editDosenPositionProdi" name="position_prodi_id" <?= $editPosition === 'Kaprodi' ? 'required' : 'disabled' ?>>
                            <option value="">Pilih Program Studi</option>
                            <?php foreach ($prodiUnits as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>"
                                        data-parent-id="<?= (int) ($unit['parent_id'] ?? 0) ?>"
                                        data-has-kaprodi="<?= (int) ($unit['has_kaprodi'] ?? 0) ?>"
                                        data-kaprodi-lecturer-id="<?= (int) ($unit['kaprodi_lecturer_id'] ?? 0) ?>"
                                        <?= (int) ($editInput['position_prodi_id'] ?? 0) === (int) $unit['id'] ? 'selected' : '' ?>><?= e($unit['name']) ?></option>
                            <?php endforeach; ?>
                        </select><?= $fieldError('position_prodi_id') ?>
                        <span class="admin-form-help">Hanya menampilkan Program Studi aktif di bawah Jurusan homebase yang slot Kaprodi-nya masih tersedia.</span>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Nama lengkap *</span><input class="admin-form-input" id="editUserName" name="name" required value="<?= e($editInput['name'] ?? '') ?>"><?= $fieldError('name') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Email *</span><input class="admin-form-input" id="editUserEmail" type="email" name="email" required value="<?= e($editInput['email'] ?? '') ?>"><?= $fieldError('email') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIP *</span><input class="admin-form-input" id="editUserIdentifier" name="nim_nip" required value="<?= e($editInput['nim_nip'] ?? '') ?>"><?= $fieldError('nim_nip') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIDN</span><input class="admin-form-input" id="editUserNidn" name="nidn" value="<?= e($editInput['nidn'] ?? '') ?>"><?= $fieldError('nidn') ?></label>
                    <div class="admin-form-group admin-form-group--full">
                        <span class="admin-form-label">Afiliasi mengajar tambahan</span>
                        <input type="hidden" name="affiliation_unit_ids_present" value="1">
                        <div class="admin-checkbox-list admin-affiliation-checkbox-list" id="editDosenAffiliations" role="group" aria-label="Afiliasi mengajar tambahan">
                            <?php foreach ($jurusanUnits as $unit): ?>
                                <?php $unitId = (int) $unit['id']; ?>
                                <label class="admin-checkbox-item" data-affiliation-item="<?= $unitId ?>">
                                    <input type="checkbox"
                                           name="affiliation_unit_ids[]"
                                           value="<?= $unitId ?>"
                                           <?= $unitId !== (int) ($editInput['academic_unit_id'] ?? 0) && in_array((string) $unitId, $editAffiliationIds, true) ? 'checked' : '' ?>>
                                    <span><?= e($unit['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?= $fieldError('affiliation_unit_ids') ?>
                        <span class="admin-form-help">Pilih satu atau beberapa Jurusan tambahan. Homebase otomatis menjadi afiliasi utama.</span>
                    </div>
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

<div id="modalResetPin" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog modal-signet-dialog--confirm" role="dialog" aria-modal="true" aria-labelledby="modalResetPinTitle">
        <header class="modal-signet-header">
            <h2 class="modal-signet-title" id="modalResetPinTitle">Reset PIN Kredensial Penandatanganan</h2>
            <button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="" id="formResetPin">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="resetPinUserId" value="">
            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
            <div class="admin-modal-body modal-signet-body">
                <p>Anda akan mereset PIN kredensial penandatanganan untuk <strong id="resetPinUserName"></strong> <span id="resetPinUserMeta" class="admin-muted"></span>.</p>
                <p class="admin-muted">PIN akun ini akan dikosongkan sehingga pengguna harus membuat PIN 6 digit baru saat mengakses pengaturan PIN. Gambar spesimen tanda tangan tetap aman dan tidak terhapus.</p>
            </div>
            <footer class="modal-signet-footer">
                <button type="button" class="admin-btn-outline" data-close-modal>Batal</button>
                <button type="submit" class="admin-btn-danger">Ya, Reset PIN</button>
            </footer>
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
