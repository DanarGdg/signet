<?php
$formErrors = isset($formErrors) && is_array($formErrors) ? $formErrors : [];
$oldInput = isset($oldInput) && is_array($oldInput) ? $oldInput : [];
$formMode = isset($formMode) ? (string) $formMode : '';
$returnTo = isset($returnTo) ? (string) $returnTo : '/admin/pengguna/mahasiswa';
$currentJurusanId = isset($currentJurusanId) ? (int) $currentJurusanId : 0;
$currentProdiId = isset($currentProdiId) ? (int) $currentProdiId : 0;
$pagination = isset($pagination) && is_array($pagination) ? $pagination : [];
$currentStatus = isset($currentStatus) ? (string) $currentStatus : 'semua';
$currentSemester = isset($currentSemester) ? $currentSemester : null;
$currentClassName = isset($currentClassName) ? (string) $currentClassName : '';
$currentSearch = isset($currentSearch) ? (string) $currentSearch : '';
$allProdis = isset($allProdis) && is_array($allProdis) ? $allProdis : [];
$selectedJurusan = isset($selectedJurusan) && is_array($selectedJurusan) ? $selectedJurusan : null;
$selectedProdi = isset($selectedProdi) && is_array($selectedProdi) ? $selectedProdi : null;
$jurusans = isset($jurusans) && is_array($jurusans) ? $jurusans : [];
$prodis = isset($prodis) && is_array($prodis) ? $prodis : [];
$students = isset($students) && is_array($students) ? $students : [];
$basePath = '/admin/pengguna/mahasiswa' . ((int) $currentJurusanId > 0 ? '/' . (int) $currentJurusanId : '') . ((int) $currentProdiId > 0 ? '/' . (int) $currentProdiId : '');
$page = (int) ($pagination['page'] ?? 1);
$pages = (int) ($pagination['pages'] ?? 1);
$addInput = $formMode === 'add' ? $oldInput : [];
$editInput = $formMode === 'edit' ? $oldInput : [];
$addSemesterValue = filter_var($addInput['semester'] ?? 1, FILTER_VALIDATE_INT);
$addSemester = $addSemesterValue !== false && $addSemesterValue >= 1 && $addSemesterValue <= 8 ? $addSemesterValue : 1;
$editSemesterValue = filter_var($editInput['semester'] ?? 1, FILTER_VALIDATE_INT);
$editSemester = $editSemesterValue !== false && $editSemesterValue >= 1 && $editSemesterValue <= 8 ? $editSemesterValue : 1;
$formJurusanId = (int) ($addInput['jurusan_id'] ?? $currentJurusanId);
$addUnitId = (int) ($addInput['academic_unit_id'] ?? $currentProdiId);
$addProdiCode = '';
$editProdiCode = '';
foreach ($allProdis as $prodi) {
    if ((int) $prodi['id'] === $addUnitId) {
        $formJurusanId = (int) $prodi['parent_id'];
        $addProdiCode = (string) $prodi['code'];
    }
    if ((int) $prodi['id'] === (int) ($editInput['academic_unit_id'] ?? 0)) {
        $editProdiCode = (string) $prodi['code'];
    }
}
$addCollaborationPath = in_array($addInput['collaboration_path'] ?? '', ['CCIT', 'MSU', 'JGU'], true)
    ? (string) $addInput['collaboration_path']
    : '';
$editCollaborationPath = in_array($editInput['collaboration_path'] ?? '', ['CCIT', 'MSU', 'JGU'], true)
    ? (string) $editInput['collaboration_path']
    : '';
$fieldError = static function (string $field) use ($formErrors): string {
    if (!isset($formErrors[$field])) {
        return '';
    }
    return '<span class="admin-user-field-error">' . e((string) $formErrors[$field]) . '</span>';
};
$pageUrl = static function (int $number) use ($basePath, $currentStatus, $currentSemester, $currentClassName, $currentSearch): string {
    $query = array_filter([
        'status' => $currentStatus !== 'semua' ? $currentStatus : null,
        'semester' => $currentSemester ?: null,
        'class_name' => $currentClassName !== '' ? $currentClassName : null,
        'search' => $currentSearch !== '' ? $currentSearch : null,
        'page' => $number > 1 ? $number : null,
    ], static fn ($value) => $value !== null);
    return base_url($basePath . ($query !== [] ? '?' . http_build_query($query) : ''));
};
$editAction = isset($editInput['id']) ? base_url('/admin/pengguna/' . (int) $editInput['id'] . '/update') : '';
$resetAction = isset($oldInput['id']) ? base_url('/admin/pengguna/' . (int) $oldInput['id'] . '/reset-password') : '';
?>

<div class="admin-page-container admin-users-page" data-form-mode="<?= e($formMode) ?>" data-user-type="mahasiswa">
    <header class="admin-page-header">
        <h1 class="admin-page-title">Mahasiswa</h1>
        <p class="admin-page-desc">Telusuri akun mahasiswa berdasarkan Jurusan dan Program Studi.</p>
        <div class="admin-page-accent"></div>
    </header>

    <nav class="admin-user-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= base_url('/admin/pengguna/mahasiswa') ?>">Pengguna</a>
        <span aria-hidden="true">/</span>
        <span>Mahasiswa</span>
        <?php if ($selectedJurusan): ?>
            <span aria-hidden="true">/</span>
            <a href="<?= base_url('/admin/pengguna/mahasiswa/' . (int) $selectedJurusan['id']) ?>"><?= e($selectedJurusan['name']) ?></a>
        <?php endif; ?>
        <?php if ($selectedProdi): ?>
            <span aria-hidden="true">/</span>
            <span><?= e($selectedProdi['name']) ?></span>
        <?php endif; ?>
    </nav>

    <?php if ((int) $currentJurusanId === 0): ?>
        <section class="admin-user-unit-grid" aria-label="Daftar Jurusan">
            <?php foreach ($jurusans as $jurusan): ?>
                <a class="admin-user-unit-card" href="<?= base_url('/admin/pengguna/mahasiswa/' . (int) $jurusan['id']) ?>">
                    <span class="admin-user-unit-card__eyebrow">JURUSAN</span>
                    <strong><?= e($jurusan['name']) ?></strong>
                    <span class="admin-user-unit-card__meta"><?= e($jurusan['code']) ?></span>
                    <span class="admin-user-unit-card__counts">
                        <?= (int) ($jurusan['prodi_count'] ?? 0) ?> Prodi
                        <span aria-hidden="true">·</span>
                        <?= (int) ($jurusan['student_count'] ?? 0) ?> mahasiswa
                    </span>
                </a>
            <?php endforeach; ?>
            <?php if ($jurusans === []): ?>
                <div class="admin-user-empty">Belum ada Jurusan aktif.</div>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <?php if ((int) $currentProdiId === 0): ?>
            <section class="admin-user-unit-grid" aria-label="Daftar Program Studi">
                <?php foreach ($prodis as $prodi): ?>
                    <a class="admin-user-unit-card" href="<?= base_url('/admin/pengguna/mahasiswa/' . (int) $currentJurusanId . '/' . (int) $prodi['id']) ?>">
                        <span class="admin-user-unit-card__eyebrow">PROGRAM STUDI</span>
                        <strong><?= e($prodi['name']) ?></strong>
                        <span class="admin-user-unit-card__meta"><?= e($prodi['code']) ?> · <?= e($prodi['degree_level'] ?? '-') ?></span>
                        <span class="admin-user-unit-card__counts"><?= (int) ($prodi['student_count'] ?? 0) ?> mahasiswa</span>
                    </a>
                <?php endforeach; ?>
                <?php if ($prodis === []): ?>
                    <div class="admin-user-empty">Belum ada Program Studi aktif pada Jurusan ini.</div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title"><?= e($selectedProdi['name'] ?? ($selectedJurusan['name'] ?? '')) ?></h2>
                    <p class="admin-muted"><?= (int) ($pagination['total'] ?? 0) ?> mahasiswa sesuai filter</p>
                </div>
                <button type="button" class="admin-btn-primary" data-open-modal="modalAddUser">+ Tambah mahasiswa</button>
            </div>

            <form method="GET" action="<?= base_url($basePath) ?>" class="admin-user-filter" id="filterPenggunaForm">
                <label class="admin-user-search">
                    <span class="admin-user-sr-only">Cari mahasiswa</span>
                    <input type="search" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama, NIM, email, atau kelas">
                </label>
                <label>
                    <span class="admin-user-sr-only">Semester</span>
                    <select class="admin-filter-select" name="semester" aria-label="Filter semester">
                        <option value="">Semua semester</option>
                        <?php for ($semesterOption = 1; $semesterOption <= 8; $semesterOption++): ?>
                            <option value="<?= $semesterOption ?>" <?= $currentSemester === $semesterOption ? 'selected' : '' ?>>Semester <?= $semesterOption ?></option>
                        <?php endfor; ?>
                    </select>
                </label>
                <label>
                    <span class="admin-user-sr-only">Kelas</span>
                    <input class="admin-form-input" type="text" name="class_name" value="<?= e($currentClassName) ?>" placeholder="Semua kelas" maxlength="20">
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
                        <tr>
                            <th>NIM</th>
                            <th>Nama mahasiswa</th>
                            <th>Email</th>
                            <th>Semester</th>
                            <th>Kelas</th>
                            <th>Angkatan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?= e($student['nim_nip'] ?? '-') ?></td>
                                <td><strong><?= e($student['name'] ?? '-') ?></strong></td>
                                <td><?= e($student['email'] ?? '-') ?></td>
                                <td><?= (int) ($student['semester'] ?? 0) ?></td>
                                <?php
                                $displayClass = (string) ($student['class_name'] ?? '-');
                                if (preg_match('/^[1-8][A-D]$/', $displayClass) === 1 && !empty($student['prodi_code'])) {
                                    $displayClass = $student['prodi_code'] . ' ' . $displayClass;
                                }
                                ?>
                                <td><?= e($displayClass) ?></td>
                                <td><?= e($student['entry_year'] ?? '-') ?></td>
                                <td><span class="admin-badge <?= (int) $student['is_active'] === 1 ? 'admin-badge--active' : 'admin-badge--inactive' ?>"><?= (int) $student['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                                <td>
                                    <div class="admin-user-actions">
                                        <button type="button" class="staff-icon-action admin-user-action" data-edit-user data-user="<?= e(json_encode($student, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>" aria-label="Ubah mahasiswa <?= e($student['name']) ?>" title="Ubah">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>
                                        </button>
                                        <form method="POST" action="<?= base_url('/admin/pengguna/' . (int) $student['id'] . '/toggle-status') ?>" data-confirm-title="Ubah status akun" data-confirm-message="Yakin ingin mengubah status akun <?= e($student['name']) ?>?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                                            <button type="submit" class="staff-icon-action admin-user-action" aria-label="<?= (int) $student['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?> mahasiswa <?= e($student['name']) ?>" title="<?= (int) $student['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path><line x1="12" y1="2" x2="12" y2="12"></line></svg>
                                            </button>
                                        </form>
                                        <form method="POST" action="<?= base_url('/admin/pengguna/' . (int) $student['id'] . '/delete') ?>" data-confirm-title="Hapus akun mahasiswa" data-confirm-message="Akun dengan riwayat dokumen atau aktivitas tidak dapat dihapus. Lanjutkan?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                                            <button type="submit" class="staff-icon-action admin-user-action admin-user-action--danger" aria-label="Hapus mahasiswa <?= e($student['name']) ?>" title="Hapus">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6M14 11v6"></path></svg>
                                            </button>
                                        </form>
                                        <button type="button" class="staff-icon-action admin-user-action" data-reset-user data-user-id="<?= (int) $student['id'] ?>" data-user-name="<?= e($student['name']) ?>" aria-label="Reset kata sandi mahasiswa <?= e($student['name']) ?>" title="Reset kata sandi">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 11a8.1 8.1 0 0 0-14.9-4L3 10"></path><path d="M3 4v6h6"></path><path d="M4 13a8.1 8.1 0 0 0 14.9 4L21 14"></path><path d="M21 20v-6h-6"></path></svg>
                                        </button>
                                        <?php $hasPin = filter_var($student['has_pin'] ?? false, FILTER_VALIDATE_BOOLEAN); ?>
                                        <?php if ($hasPin): ?>
                                            <button type="button" class="staff-icon-action admin-user-action" data-reset-pin data-user-id="<?= (int) $student['id'] ?>" data-user-name="<?= e($student['name']) ?>" data-user-identifier="<?= e($student['nim_nip'] ?? '-') ?>" data-user-role="Mahasiswa" aria-label="Reset PIN mahasiswa <?= e($student['name']) ?>" title="Reset PIN">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="staff-icon-action admin-user-action" disabled aria-disabled="true" aria-label="PIN belum diatur untuk <?= e($student['name']) ?>" title="PIN belum diatur">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($students === []): ?>
                            <tr><td colspan="8"><div class="admin-user-empty">Tidak ada mahasiswa sesuai filter.</div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="admin-pagination-bar" aria-label="Halaman daftar mahasiswa">
                    <span>Menampilkan <?= count($students) ?> dari <?= (int) $pagination['total'] ?> mahasiswa</span>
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

<?php if ((int) $currentJurusanId > 0): ?>
<div id="modalAddUser" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog" role="dialog" aria-modal="true" aria-labelledby="modalAddUserTitle">
        <header class="modal-signet-header">
            <h2 class="modal-signet-title" id="modalAddUserTitle">Tambah mahasiswa</h2>
            <button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="<?= base_url('/admin/pengguna/store') ?>" id="formAddUser">
            <?= csrf_field() ?>
            <input type="hidden" name="role" value="mahasiswa">
            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
            <input type="hidden" name="form_mode" value="add">
            <div class="admin-modal-body modal-signet-body">
                <div class="admin-form-grid">
                    <label class="admin-form-group"><span class="admin-form-label">Nama lengkap *</span><input class="admin-form-input" name="name" required value="<?= e($addInput['name'] ?? '') ?>" autocomplete="name"><?= $fieldError('name') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Email *</span><input class="admin-form-input" type="email" name="email" required value="<?= e($addInput['email'] ?? '') ?>" autocomplete="email"><?= $fieldError('email') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIM *</span><input class="admin-form-input" name="nim_nip" required value="<?= e($addInput['nim_nip'] ?? '') ?>"><?= $fieldError('nim_nip') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Nomor telepon</span><input class="admin-form-input" name="phone" value="<?= e($addInput['phone'] ?? '') ?>" autocomplete="tel"><?= $fieldError('phone') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Jurusan *</span>
                        <select class="admin-form-select" id="studentAddJurusan" required>
                            <option value="">Pilih Jurusan</option>
                            <?php foreach ($jurusans as $jurusan): ?>
                                <option value="<?= (int) $jurusan['id'] ?>" <?= $formJurusanId === (int) $jurusan['id'] ? 'selected' : '' ?>><?= e($jurusan['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Program Studi *</span>
                        <select class="admin-form-select" name="academic_unit_id" id="studentAddProdi" required>
                            <option value="">Pilih Program Studi</option>
                            <?php foreach ($allProdis as $prodi): if ((int) $prodi['is_active'] !== 1) continue; ?>
                                <option value="<?= (int) $prodi['id'] ?>" data-jurusan-id="<?= (int) $prodi['parent_id'] ?>" data-prodi-code="<?= e($prodi['code']) ?>" <?= $addUnitId === (int) $prodi['id'] ? 'selected' : '' ?>><?= e($prodi['name']) ?> (<?= e($prodi['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <?= $fieldError('academic_unit_id') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Jalur kerja sama *</span>
                        <select class="admin-form-select" name="collaboration_path" id="studentAddCollaboration">
                            <option value="" <?= $addCollaborationPath === '' ? 'selected' : '' ?>>Bukan jalur kerja sama</option>
                            <?php foreach (['CCIT', 'MSU', 'JGU'] as $path): ?>
                                <option value="<?= e($path) ?>" <?= $addCollaborationPath === $path ? 'selected' : '' ?>><?= e($path) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $fieldError('collaboration_path') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Semester *</span>
                        <select class="admin-form-select" name="semester" id="studentAddSemester" required>
                            <?php for ($semesterOption = 1; $semesterOption <= 8; $semesterOption++): ?>
                                <option value="<?= $semesterOption ?>" <?= $addSemester === $semesterOption ? 'selected' : '' ?>>Semester <?= $semesterOption ?></option>
                            <?php endfor; ?>
                        </select>
                        <?= $fieldError('semester') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Kelas *</span>
                        <select class="admin-form-select" name="class_name" id="studentAddClass" data-prodi-code="<?= e($addProdiCode) ?>" data-initial-class="<?= e($addInput['class_name'] ?? '') ?>" <?= $addProdiCode === '' ? 'disabled' : '' ?> required>
                            <option value="">Pilih kelas</option>
                            <?php foreach (['A', 'B', 'C'] as $classLetter): ?>
                                <?php $classOption = trim($addProdiCode . ' ' . ($addCollaborationPath !== '' ? $addCollaborationPath . ' ' : '') . $addSemester . $classLetter); ?>
                                <?php if ($addProdiCode !== ''): ?>
                                    <option value="<?= e($classOption) ?>" <?= ($addInput['class_name'] ?? '') === $classOption ? 'selected' : '' ?>><?= e($classOption) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <?= $fieldError('class_name') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Angkatan</span><input class="admin-form-input" type="number" name="entry_year" min="1900" max="<?= (int) date('Y') + 1 ?>" value="<?= e($addInput['entry_year'] ?? date('Y')) ?>"><?= $fieldError('entry_year') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Kata sandi</span><input class="admin-form-input" type="password" name="password" autocomplete="new-password"><span class="admin-form-help">Kosongkan untuk menggunakan kata sandi default.</span><?= $fieldError('password') ?></label>
                </div>
            </div>
            <footer class="modal-signet-footer">
                <button type="button" class="admin-btn-outline" data-close-modal>Batal</button>
                <button type="submit" class="admin-btn-primary">Simpan mahasiswa</button>
            </footer>
        </form>
    </section>
</div>

<div id="modalEditUser" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog" role="dialog" aria-modal="true" aria-labelledby="modalEditUserTitle">
        <header class="modal-signet-header">
            <h2 class="modal-signet-title" id="modalEditUserTitle">Ubah mahasiswa</h2>
            <button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="<?= e($editAction) ?>" id="formEditUser">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($editInput['id'] ?? '') ?>">
            <input type="hidden" name="return_to" value="<?= e($editInput['return_to'] ?? $returnTo) ?>">
            <input type="hidden" name="form_mode" value="edit">
            <div class="admin-modal-body modal-signet-body">
                <div class="admin-form-grid">
                    <label class="admin-form-group"><span class="admin-form-label">Nama lengkap *</span><input class="admin-form-input" id="editUserName" name="name" required value="<?= e($editInput['name'] ?? '') ?>"><?= $fieldError('name') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Email *</span><input class="admin-form-input" id="editUserEmail" type="email" name="email" required value="<?= e($editInput['email'] ?? '') ?>"><?= $fieldError('email') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">NIM *</span><input class="admin-form-input" id="editUserIdentifier" name="nim_nip" required value="<?= e($editInput['nim_nip'] ?? '') ?>"><?= $fieldError('nim_nip') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Nomor telepon</span><input class="admin-form-input" id="editUserPhone" name="phone" value="<?= e($editInput['phone'] ?? '') ?>"><?= $fieldError('phone') ?></label>
                    <label class="admin-form-group"><span class="admin-form-label">Jurusan *</span>
                        <select class="admin-form-select" id="studentEditJurusan" required>
                            <option value="">Pilih Jurusan</option>
                            <?php foreach ($jurusans as $jurusan): ?>
                                <option value="<?= (int) $jurusan['id'] ?>"><?= e($jurusan['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Program Studi *</span>
                        <select class="admin-form-select" id="studentEditProdi" name="academic_unit_id" required>
                            <option value="">Pilih Program Studi</option>
                            <?php foreach ($allProdis as $prodi): if ((int) $prodi['is_active'] !== 1) continue; ?>
                                <option value="<?= (int) $prodi['id'] ?>" data-jurusan-id="<?= (int) $prodi['parent_id'] ?>" data-prodi-code="<?= e($prodi['code']) ?>" <?= (int) ($editInput['academic_unit_id'] ?? 0) === (int) $prodi['id'] ? 'selected' : '' ?>><?= e($prodi['name']) ?> (<?= e($prodi['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <?= $fieldError('academic_unit_id') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Jalur kerja sama *</span>
                        <select class="admin-form-select" id="editStudentCollaboration" name="collaboration_path">
                            <option value="" <?= $editCollaborationPath === '' ? 'selected' : '' ?>>Bukan jalur kerja sama</option>
                            <?php foreach (['CCIT', 'MSU', 'JGU'] as $path): ?>
                                <option value="<?= e($path) ?>" <?= $editCollaborationPath === $path ? 'selected' : '' ?>><?= e($path) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $fieldError('collaboration_path') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Semester *</span>
                        <select class="admin-form-select" id="editUserSemester" name="semester" required>
                            <?php for ($semesterOption = 1; $semesterOption <= 8; $semesterOption++): ?>
                                <option value="<?= $semesterOption ?>" <?= $editSemester === $semesterOption ? 'selected' : '' ?>>Semester <?= $semesterOption ?></option>
                            <?php endfor; ?>
                        </select>
                        <?= $fieldError('semester') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Kelas *</span>
                        <select class="admin-form-select" id="editUserClass" name="class_name" data-prodi-code="<?= e($editProdiCode) ?>" data-initial-class="<?= e($editInput['class_name'] ?? '') ?>" <?= $editProdiCode === '' ? 'disabled' : '' ?> required>
                            <option value="">Pilih kelas</option>
                            <?php foreach (['A', 'B', 'C'] as $classLetter): ?>
                                <?php $classOption = trim($editProdiCode . ' ' . ($editCollaborationPath !== '' ? $editCollaborationPath . ' ' : '') . $editSemester . $classLetter); ?>
                                <?php if ($editProdiCode !== ''): ?>
                                    <option value="<?= e($classOption) ?>" <?= ($editInput['class_name'] ?? '') === $classOption ? 'selected' : '' ?>><?= e($classOption) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <?= $fieldError('class_name') ?>
                    </label>
                    <label class="admin-form-group"><span class="admin-form-label">Angkatan</span><input class="admin-form-input" id="editUserEntryYear" type="number" name="entry_year" value="<?= e($editInput['entry_year'] ?? '') ?>"><?= $fieldError('entry_year') ?></label>
                </div>
            </div>
            <footer class="modal-signet-footer">
                <button type="button" class="admin-btn-outline" data-close-modal>Batal</button>
                <button type="submit" class="admin-btn-primary">Simpan perubahan</button>
            </footer>
        </form>
    </section>
</div>

<div id="modalResetPassword" class="admin-modal-backdrop modal-signet-overlay">
    <section class="admin-modal-content modal-signet-dialog" role="dialog" aria-modal="true" aria-labelledby="modalResetPasswordTitle">
        <header class="modal-signet-header">
            <h2 class="modal-signet-title" id="modalResetPasswordTitle">Reset kata sandi mahasiswa</h2>
            <button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="<?= e($resetAction) ?>" id="formResetPassword">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="resetUserId" value="<?= e($oldInput['id'] ?? '') ?>">
            <input type="hidden" name="return_to" value="<?= e($oldInput['return_to'] ?? $returnTo) ?>">
            <div class="admin-modal-body modal-signet-body">
                <p id="resetUserDescription">Atur kata sandi baru untuk akun ini.</p>
                <label class="admin-form-group"><span class="admin-form-label">Kata sandi baru *</span><input class="admin-form-input" type="password" name="password" minlength="8" required autocomplete="new-password"><?= $fieldError('password') ?></label>
                <label class="admin-form-group"><span class="admin-form-label">Konfirmasi kata sandi *</span><input class="admin-form-input" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"><?= $fieldError('password_confirmation') ?></label>
            </div>
            <footer class="modal-signet-footer">
                <button type="button" class="admin-btn-outline" data-close-modal>Batal</button>
                <button type="submit" class="admin-btn-primary">Lanjutkan reset</button>
            </footer>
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
        <footer class="modal-signet-footer">
            <button type="button" class="admin-btn-outline" data-close-modal>Batal</button>
            <button type="button" class="admin-btn-danger" id="confirmUserAction">Konfirmasi</button>
        </footer>
    </section>
</div>
<?php endif; ?>
