<?php
$formErrors = isset($formErrors) && is_array($formErrors) ? $formErrors : [];
$oldInput = isset($oldInput) && is_array($oldInput) ? $oldInput : [];
$formMode = isset($formMode) ? (string) $formMode : '';
$returnTo = isset($returnTo) ? (string) $returnTo : '/admin/pengguna/staff';
$pagination = isset($pagination) && is_array($pagination) ? $pagination : [];
$currentStatus = isset($currentStatus) ? (string) $currentStatus : 'semua';
$currentUnitId = isset($currentUnitId) ? (int) $currentUnitId : 0;
$currentSearch = isset($currentSearch) ? (string) $currentSearch : '';
$currentServiceCategory = isset($currentServiceCategory) ? (string) $currentServiceCategory : 'semua';
$totalStaff = isset($totalStaff) ? (int) $totalStaff : 0;
$units = isset($units) && is_array($units) ? $units : [];
$staffAssignmentUnits = isset($staffAssignmentUnits) && is_array($staffAssignmentUnits) ? $staffAssignmentUnits : [];
$users = isset($users) && is_array($users) ? $users : [];
$jurusans = isset($jurusans) && is_array($jurusans) ? $jurusans : [];
$prodis = isset($prodis) && is_array($prodis) ? $prodis : [];
$staffOverview = isset($staffOverview) && is_array($staffOverview) ? $staffOverview : [];
$selectedJurusan = isset($selectedJurusan) && is_array($selectedJurusan) ? $selectedJurusan : null;
$currentJurusanId = isset($currentJurusanId) ? (int) $currentJurusanId : 0;
$currentProdiId = isset($currentProdiId) ? (int) $currentProdiId : 0;
$basePath = $currentJurusanId > 0 ? '/admin/pengguna/staff/' . $currentJurusanId : '/admin/pengguna/staff';
$isDetail = $selectedJurusan !== null;
$page = (int) ($pagination['page'] ?? 1);
$pages = (int) ($pagination['pages'] ?? 1);
$addInput = $formMode === 'add' ? $oldInput : [];
$editInput = $formMode === 'edit' ? $oldInput : [];
$serviceCategories = \App\Models\User::STAFF_SERVICE_CATEGORIES;
$availableJurusanIds = [];
$availableProdiIds = [];
$availableKeuanganIds = [];
foreach ($staffAssignmentUnits as $assignmentUnit) {
    if (($assignmentUnit['type'] ?? '') === 'jurusan') {
        $unitId = (int) $assignmentUnit['id'];
        if ((int) ($assignmentUnit['available_admin_jurusan'] ?? 0) === 1) {
            $availableJurusanIds[] = $unitId;
        }
        if ((int) ($assignmentUnit['available_admin_keuangan'] ?? 0) === 1) {
            $availableKeuanganIds[] = $unitId;
        }
    } elseif (($assignmentUnit['type'] ?? '') === 'prodi') {
        if ((int) ($assignmentUnit['available_admin_prodi'] ?? 0) === 1) {
            $availableProdiIds[] = (int) $assignmentUnit['id'];
        }
    }
}
$staffByUnit = [];
foreach ($staffOverview as $staffMember) {
    $unitId = (int) ($staffMember['academic_unit_id'] ?? 0);
    $category = (string) (\App\Models\User::resolveStaffCategory($staffMember) ?? '');
    if ($unitId > 0 && $category !== '' && !isset($staffByUnit[$unitId][$category])) {
        $staffByUnit[$unitId][$category] = $staffMember;
    }
}
$addUnitId = (int) ($addInput['academic_unit_id'] ?? 0);
$addJurusanId = (int) ($addInput['jurusan_id'] ?? 0);
foreach ($units as $assignmentUnit) {
    if ((int) $assignmentUnit['id'] === $addUnitId) {
        $addJurusanId = ($assignmentUnit['type'] ?? '') === 'prodi'
            ? (int) $assignmentUnit['parent_id']
            : (($assignmentUnit['type'] ?? '') === 'jurusan' ? (int) $assignmentUnit['id'] : $addJurusanId);
        break;
    }
}
$fieldError = static function (string $field) use ($formErrors): string {
    return isset($formErrors[$field]) ? '<span class="admin-user-field-error">' . e((string) $formErrors[$field]) . '</span>' : '';
};
$pageUrl = static function (int $number) use ($basePath, $currentStatus, $currentProdiId, $currentSearch, $currentServiceCategory): string {
    $query = array_filter([
        'prodi_id' => $currentProdiId > 0 ? $currentProdiId : null,
        'service_category' => $currentServiceCategory !== 'semua' ? $currentServiceCategory : null,
        'status' => $currentStatus !== 'semua' ? $currentStatus : null,
        'search' => $currentSearch !== '' ? $currentSearch : null,
        'page' => $number > 1 ? $number : null,
    ], static fn ($value) => $value !== null);
    return base_url($basePath . ($query !== [] ? '?' . http_build_query($query) : ''));
};
$editAction = isset($editInput['id']) ? base_url('/admin/pengguna/' . (int) $editInput['id'] . '/update') : '';
$editCurrentUnitId = '';
$editCurrentCategory = '';
if ($editInput !== [] && isset($editInput['id'])) {
    $editUserId = (int) $editInput['id'];
    foreach ($users as $candidateUser) {
        if ((int) ($candidateUser['id'] ?? 0) === $editUserId) {
            $editCurrentUnitId = (string) ($candidateUser['academic_unit_id'] ?? '');
            $editCurrentCategory = (string) ($candidateUser['service_category'] ?? '');
            break;
        }
    }
}
$resetAction = isset($oldInput['id']) ? base_url('/admin/pengguna/' . (int) $oldInput['id'] . '/reset-password') : '';
?>

<div class="admin-page-container admin-users-page" data-form-mode="<?= e($formMode) ?>" data-user-type="staff_tu">
    <header class="admin-page-header">
        <h1 class="admin-page-title">Staff TU</h1>
        <p class="admin-page-desc">Kelola slot Admin Jurusan, Admin Prodi, dan Admin Keuangan per Jurusan.</p>
        <div class="admin-page-accent"></div>
    </header>

    <nav class="admin-user-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= base_url('/admin/pengguna/mahasiswa') ?>">Pengguna</a>
        <span aria-hidden="true">/</span>
        <?php if ($isDetail): ?><a href="<?= base_url('/admin/pengguna/staff') ?>">Staff TU</a><span aria-hidden="true">/</span><?php endif; ?>
        <span><?= $isDetail ? e((string) ($selectedJurusan['name'] ?? '')) : 'Staff TU' ?></span>
    </nav>

    <?php if (!$isDetail): ?>
        <section class="admin-card">
            <div class="admin-card-header"><div><h2 class="admin-card-title">Pilih Jurusan</h2><p class="admin-muted">Setiap Jurusan memiliki slot Admin Jurusan dan Admin Keuangan; setiap Prodi memiliki satu Admin Prodi.</p></div></div>
            <div class="admin-user-unit-grid">
                <?php foreach ($jurusans as $jurusan): ?>
                    <?php
                    $jurusanId = (int) $jurusan['id'];
                    $staffCount = 0;
                    foreach ($staffByUnit as $assignedStaff) {
                        foreach ($assignedStaff as $profile) {
                            if ((int) ($profile['academic_unit_id'] ?? 0) === $jurusanId
                                || (int) ($profile['parent_unit_id'] ?? 0) === $jurusanId) {
                                $staffCount++;
                            }
                        }
                    }
                    ?>
                    <a class="admin-user-unit-card" href="<?= base_url('/admin/pengguna/staff/' . $jurusanId) ?>">
                        <span class="admin-user-unit-card__eyebrow">JURUSAN</span>
                        <strong><?= e($jurusan['name']) ?></strong>
                        <span class="admin-user-unit-card__meta"><?= e($jurusan['code'] ?? '') ?> · <?= (int) ($jurusan['prodi_count'] ?? 0) ?> Prodi</span>
                        <span class="admin-user-unit-card__counts"><?= $staffCount ?> penugasan Staff TU</span>
                    </a>
                <?php endforeach; ?>
                <?php if ($jurusans === []): ?><div class="admin-user-empty">Belum ada Jurusan aktif.</div><?php endif; ?>
            </div>
        </section>
    <?php else: ?>
    <section class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">Penugasan Staff TU — <?= e((string) ($selectedJurusan['name'] ?? '')) ?></h2>
                <p class="admin-muted"><?= (int) $totalStaff ?> akun</p>
            </div>
            <button type="button" class="admin-btn-primary" data-open-modal="modalAddUser">+ Tambah Staff TU</button>
        </div>

        <div class="admin-user-unit-grid">
            <?php foreach ([\App\Models\User::STAFF_CATEGORY_JURUSAN, \App\Models\User::STAFF_CATEGORY_KEUANGAN] as $category): ?>
                <?php $assigned = $staffByUnit[$currentJurusanId][$category] ?? null; ?>
                <div class="admin-user-unit-card">
                    <span class="admin-user-unit-card__eyebrow"><?= e(strtoupper($category)) ?></span>
                    <strong><?= isset($assigned['name']) ? e($assigned['name']) : 'Belum ditugaskan' ?></strong>
                    <span class="admin-user-unit-card__meta"><?= isset($assigned['email']) ? e($assigned['email']) : 'Slot tersedia' ?></span>
                </div>
            <?php endforeach; ?>
            <?php foreach ($prodis as $prodi): ?>
                <?php $assigned = $staffByUnit[(int) $prodi['id']][\App\Models\User::STAFF_CATEGORY_PRODI] ?? null; ?>
                <div class="admin-user-unit-card">
                    <span class="admin-user-unit-card__eyebrow">ADMIN PRODI</span>
                    <strong><?= e($prodi['name']) ?></strong>
                    <span class="admin-user-unit-card__meta"><?= isset($assigned['name']) ? e($assigned['name']) : 'Belum ditugaskan' ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <form method="GET" action="<?= base_url($basePath) ?>" class="admin-user-filter" id="filterPenggunaForm">
            <label class="admin-user-search">
                <span class="admin-user-sr-only">Cari Staff TU</span>
                <input type="search" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama, NIP, atau email">
            </label>
            <label>
                <span class="admin-user-sr-only">Program Studi</span>
                <select class="admin-filter-select" name="prodi_id" aria-label="Filter Program Studi">
                    <option value="0">Semua Program Studi</option>
                    <?php foreach ($prodis as $prodi): ?>
                        <option value="<?= (int) $prodi['id'] ?>" <?= $currentProdiId === (int) $prodi['id'] ? 'selected' : '' ?>><?= e($prodi['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span class="admin-user-sr-only">Kategori layanan</span>
                <select class="admin-filter-select" name="service_category" aria-label="Filter kategori layanan">
                    <option value="semua" <?= $currentServiceCategory === 'semua' ? 'selected' : '' ?>>Semua kategori layanan</option>
                    <?php foreach ($serviceCategories as $category): ?>
                        <option value="<?= e($category) ?>" <?= $currentServiceCategory === $category ? 'selected' : '' ?>><?= e($category) ?></option>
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
                    <tr><th>NIP</th><th>Nama Staff TU</th><th>Email</th><th>Unit kerja</th><th>Kategori layanan</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= e($user['nim_nip'] ?? '-') ?></td>
                            <td><strong><?= e($user['name'] ?? '-') ?></strong></td>
                            <td><?= e($user['email'] ?? '-') ?></td>
                            <td><?= e($user['unit_name'] ?? '-') ?></td>
                            <td><span class="admin-role-badge admin-role-badge--primary"><?= e($user['service_category'] ?? 'Belum dikategorikan') ?></span></td>
                            <td><span class="admin-badge <?= (int) $user['is_active'] === 1 ? 'admin-badge--active' : 'admin-badge--inactive' ?>"><?= (int) $user['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td>
                                <div class="admin-user-actions">
                                    <button type="button" class="staff-icon-action admin-user-action" data-edit-user data-user="<?= e(json_encode($user, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>" aria-label="Ubah Staff TU <?= e($user['name']) ?>" title="Ubah"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg></button>
                                    <form method="POST" action="<?= base_url('/admin/pengguna/' . (int) $user['id'] . '/toggle-status') ?>" data-confirm-title="Ubah status akun" data-confirm-message="Yakin ingin mengubah status akun <?= e($user['name']) ?>?">
                                        <?= csrf_field() ?><input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                                        <button type="submit" class="staff-icon-action admin-user-action" aria-label="<?= (int) $user['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?> Staff TU <?= e($user['name']) ?>" title="<?= (int) $user['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path><line x1="12" y1="2" x2="12" y2="12"></line></svg></button>
                                    </form>
                                    <form method="POST" action="<?= base_url('/admin/pengguna/' . (int) $user['id'] . '/delete') ?>" data-confirm-title="Hapus akun Staff TU" data-confirm-message="Akun dengan riwayat dokumen atau aktivitas tidak dapat dihapus. Lanjutkan?">
                                        <?= csrf_field() ?><input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                                        <button type="submit" class="staff-icon-action admin-user-action admin-user-action--danger" aria-label="Hapus Staff TU <?= e($user['name']) ?>" title="Hapus"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6M14 11v6"></path></svg></button>
                                    </form>
                                    <button type="button" class="staff-icon-action admin-user-action" data-reset-user data-user-id="<?= (int) $user['id'] ?>" data-user-name="<?= e($user['name']) ?>" aria-label="Reset kata sandi Staff TU <?= e($user['name']) ?>" title="Reset kata sandi"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 11a8.1 8.1 0 0 0-14.9-4L3 10"></path><path d="M3 4v6h6"></path><path d="M4 13a8.1 8.1 0 0 0 14.9 4L21 14"></path><path d="M21 20v-6h-6"></path></svg></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($users === []): ?>
                        <tr><td colspan="7"><div class="admin-user-empty">Tidak ada Staff TU sesuai filter.</div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="admin-pagination-bar" aria-label="Halaman daftar Staff TU">
                <span>Menampilkan <?= count($users) ?> dari <?= (int) $pagination['total'] ?> akun</span>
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
        <header class="modal-signet-header"><h2 class="modal-signet-title" id="modalAddUserTitle">Tambah Staff TU</h2><button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button></header>
        <form method="POST" action="<?= base_url('/admin/pengguna/store') ?>" id="formAddUser">
            <?= csrf_field() ?><input type="hidden" name="role" value="staff_tu"><input type="hidden" name="return_to" value="<?= e($returnTo) ?>"><input type="hidden" name="form_mode" value="add">
            <div class="admin-modal-body modal-signet-body">
                <div class="admin-form-grid">
                    <label class="admin-form-group"><span class="admin-form-label">Nama lengkap *</span><input class="admin-form-input" name="name" required value="<?= e($addInput['name'] ?? '') ?>"><?= $fieldError('name') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Email *</span><input class="admin-form-input" type="email" name="email" required value="<?= e($addInput['email'] ?? '') ?>"><?= $fieldError('email') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIP *</span><input class="admin-form-input" name="nim_nip" required value="<?= e($addInput['nim_nip'] ?? '') ?>"><?= $fieldError('nim_nip') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Kategori layanan *</span>
                        <select class="admin-form-select" id="staffAddCategory" name="service_category" required><option value="">Pilih kategori layanan</option>
                            <?php foreach ($serviceCategories as $category): ?><option value="<?= e($category) ?>" <?= ($addInput['service_category'] ?? '') === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?>
                        </select><?= $fieldError('service_category') ?>
                    </label>
                    <label class="admin-form-group" id="staffAddJurusanGroup" hidden><span class="admin-form-label">Jurusan *</span>
                        <select class="admin-form-select" id="staffAddJurusan" name="jurusan_id" disabled>
                            <option value="">Pilih Jurusan</option>
                            <?php foreach ($jurusans as $jurusan): ?>
                                <?php $jurusanId = (int) $jurusan['id']; ?>
                                <option value="<?= $jurusanId ?>"
                                    data-available-admin-jurusan="<?= in_array($jurusanId, $availableJurusanIds, true) ? '1' : '0' ?>"
                                    data-available-admin-keuangan="<?= in_array($jurusanId, $availableKeuanganIds, true) ? '1' : '0' ?>"
                                    <?= $addJurusanId === $jurusanId ? 'selected' : '' ?>>
                                    <?= e($jurusan['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="admin-form-group" id="staffAddUnitGroup" hidden><span class="admin-form-label" id="staffAddUnitLabel">Program Studi *</span>
                        <select class="admin-form-select" id="staffAddUnit" name="academic_unit_id" disabled>
                            <option value="">Pilih kategori layanan terlebih dahulu</option>
                            <?php foreach ($units as $unit): ?>
                                <?php
                                $unitId = (int) $unit['id'];
                                $unitType = (string) ($unit['type'] ?? '');
                                $selectedForCategory = ($addInput['service_category'] ?? '') === \App\Models\User::STAFF_CATEGORY_JURUSAN
                                    ? in_array($unitId, $availableJurusanIds, true)
                                    : (($addInput['service_category'] ?? '') === \App\Models\User::STAFF_CATEGORY_PRODI
                                        ? in_array($unitId, $availableProdiIds, true)
                                        : (($addInput['service_category'] ?? '') === \App\Models\User::STAFF_CATEGORY_KEUANGAN
                                            && in_array($unitId, $availableKeuanganIds, true)));
                                ?>
                                <option value="<?= $unitId ?>"
                                    data-unit-type="<?= e($unitType) ?>"
                                    data-parent-id="<?= (int) ($unit['parent_id'] ?? 0) ?>"
                                    data-available-admin-jurusan="<?= in_array($unitId, $availableJurusanIds, true) ? '1' : '0' ?>"
                                    data-available-admin-prodi="<?= in_array($unitId, $availableProdiIds, true) ? '1' : '0' ?>"
                                    data-available-admin-keuangan="<?= in_array($unitId, $availableKeuanganIds, true) ? '1' : '0' ?>"
                                    <?= $selectedForCategory && $addUnitId === $unitId ? 'selected' : '' ?>>
                                    <?= e($unit['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select><?= $fieldError('academic_unit_id') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Nomor telepon</span><input class="admin-form-input" name="phone" value="<?= e($addInput['phone'] ?? '') ?>"><?= $fieldError('phone') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Kata sandi</span><input class="admin-form-input" type="password" name="password" autocomplete="new-password"><span class="admin-form-help">Kosongkan untuk menggunakan kata sandi default.</span><?= $fieldError('password') ?></label>
                </div>
            </div>
            <footer class="modal-signet-footer"><button type="button" class="admin-btn-outline" data-close-modal>Batal</button><button type="submit" class="admin-btn-primary">Simpan Staff TU</button></footer>
        </form>
    </section>
</div>

<div id="modalEditUser" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog" role="dialog" aria-modal="true" aria-labelledby="modalEditUserTitle">
        <header class="modal-signet-header"><h2 class="modal-signet-title" id="modalEditUserTitle">Ubah Staff TU</h2><button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button></header>
        <form method="POST" action="<?= e($editAction) ?>" id="formEditUser" data-current-unit-id="<?= e($editCurrentUnitId) ?>" data-current-category="<?= e($editCurrentCategory) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($editInput['id'] ?? '') ?>"><input type="hidden" name="return_to" value="<?= e($editInput['return_to'] ?? $returnTo) ?>"><input type="hidden" name="form_mode" value="edit">
            <div class="admin-modal-body modal-signet-body">
                <div class="admin-form-grid">
                    <label class="admin-form-group"><span class="admin-form-label">Nama lengkap *</span><input class="admin-form-input" id="editUserName" name="name" required value="<?= e($editInput['name'] ?? '') ?>"><?= $fieldError('name') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Email *</span><input class="admin-form-input" id="editUserEmail" type="email" name="email" required value="<?= e($editInput['email'] ?? '') ?>"><?= $fieldError('email') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIP *</span><input class="admin-form-input" id="editUserIdentifier" name="nim_nip" required value="<?= e($editInput['nim_nip'] ?? '') ?>"><?= $fieldError('nim_nip') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Unit kerja *</span>
                        <select class="admin-form-select" id="editUserUnit" name="academic_unit_id" required><option value="">Pilih unit</option>
                            <?php foreach ($units as $unit): ?>
                                <?php $editOptUnitId = (int) $unit['id']; ?>
                                <option value="<?= $editOptUnitId ?>"
                                    data-unit-type="<?= e((string) ($unit['type'] ?? '')) ?>"
                                    data-parent-id="<?= (int) ($unit['parent_id'] ?? 0) ?>"
                                    data-available-admin-jurusan="<?= in_array($editOptUnitId, $availableJurusanIds, true) ? '1' : '0' ?>"
                                    data-available-admin-prodi="<?= in_array($editOptUnitId, $availableProdiIds, true) ? '1' : '0' ?>"
                                    data-available-admin-keuangan="<?= in_array($editOptUnitId, $availableKeuanganIds, true) ? '1' : '0' ?>"
                                    <?= (int) ($editInput['academic_unit_id'] ?? 0) === $editOptUnitId ? 'selected' : '' ?>>
                                    <?= e($unit['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select><?= $fieldError('academic_unit_id') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Kategori layanan *</span>
                        <select class="admin-form-select" id="editUserCategory" name="service_category" required><option value="">Pilih kategori layanan</option>
                            <?php foreach ($serviceCategories as $category): ?><option value="<?= e($category) ?>" <?= ($editInput['service_category'] ?? '') === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?>
                        </select><?= $fieldError('service_category') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Nomor telepon</span><input class="admin-form-input" id="editUserPhone" name="phone" value="<?= e($editInput['phone'] ?? '') ?>"><?= $fieldError('phone') ?></label>
                </div>
            </div>
            <footer class="modal-signet-footer"><button type="button" class="admin-btn-outline" data-close-modal>Batal</button><button type="submit" class="admin-btn-primary">Simpan perubahan</button></footer>
        </form>
    </section>
</div>

<div id="modalResetPassword" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog" role="dialog" aria-modal="true" aria-labelledby="modalResetPasswordTitle">
        <header class="modal-signet-header"><h2 class="modal-signet-title" id="modalResetPasswordTitle">Reset kata sandi Staff TU</h2><button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button></header>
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
