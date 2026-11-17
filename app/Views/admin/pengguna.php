<?php
/**
 * View: Master Admin — Pengguna
 * Sesuai Desain Figma Node #395:220
 *
 * @var string $title
 * @var array  $users
 * @var array  $jurusans
 * @var array  $allUnits
 * @var array  $lecturers
 * @var array  $staffOptions
 * @var array  $categoryCounts
 * @var array  $pagination
 * @var string $currentKategori
 * @var int    $currentUnitId
 * @var string $currentStatus
 * @var string $currentSearch
 * @var int    $totalAll
 * @var int    $totalAktif
 * @var int    $totalNonaktif
 */
$tabDefs = [
    'semua'          => 'Semua',
    'mahasiswa'      => 'Mahasiswa',
    'dosen'          => 'Dosen',
    'admin_prodi'    => 'Admin Prodi',
    'admin_jurusan'  => 'Admin Jurusan',
    'admin_keuangan' => 'Admin Keuangan',
    'master_admin'   => 'Master Admin',
];

$roleLabels = [
    'mahasiswa'      => 'Mahasiswa',
    'staff_tu'       => 'Staff TU',
    'dosen'          => 'Dosen',
    'verifikator'    => 'Verifikator',
    'penandatangan'  => 'Penandatangan',
    'master_admin'   => 'Master Admin',
];

$pageNow = (int) ($pagination['page'] ?? 1);
$pageTotal = (int) ($pagination['pages'] ?? 1);
$queryBase = [
    'kategori'   => $currentKategori,
    'jurusan_id' => $currentUnitId,
    'status'     => $currentStatus,
    'search'     => $currentSearch,
];

$subRoleLabel = static function (array $u) use ($roleLabels): string {
    if (($u['role'] ?? '') === 'staff_tu') {
        $category = (string) ($u['service_category'] ?? '');
        if (stripos($category, 'Keuangan') !== false) {
            return 'Admin Keuangan';
        }
        if (stripos($category, 'Jurusan') !== false) {
            return 'Admin Jurusan';
        }
        if (stripos($category, 'Prodi') !== false) {
            return 'Admin Prodi';
        }
    }
    return $roleLabels[$u['role'] ?? ''] ?? ucwords(str_replace('_', ' ', (string) ($u['role'] ?? '-')));
};
?>

<div class="admin-page-container">
    <header class="admin-page-header">
        <h1 class="admin-page-title">Pengguna</h1>
        <p class="admin-page-desc">Kelola akun mahasiswa, dosen, admin prodi, admin jurusan, dan admin keuangan.</p>
        <div class="admin-page-accent"></div>
    </header>

    <!-- Ringkasan -->
    <div class="admin-summary-strip">
        <div class="admin-summary-item">
            <span class="admin-summary-label">Total akun</span>
            <span class="admin-summary-value"><?= number_format((int) $totalAll, 0, ',', '.') ?></span>
        </div>
        <div class="admin-summary-item">
            <span class="admin-summary-label">Aktif</span>
            <span class="admin-summary-value"><?= number_format((int) $totalAktif, 0, ',', '.') ?></span>
        </div>
        <div class="admin-summary-item">
            <span class="admin-summary-label">Nonaktif</span>
            <span class="admin-summary-value"><?= number_format((int) $totalNonaktif, 0, ',', '.') ?></span>
        </div>
    </div>

    <!-- Tab Kategori -->
    <div class="admin-tab-group">
        <?php foreach ($tabDefs as $key => $label): ?>
            <a href="<?= base_url('/admin/pengguna?' . http_build_query(array_merge($queryBase, ['kategori' => $key, 'page' => 1]))) ?>"
               class="admin-tab-btn <?= $currentKategori === $key ? 'active' : '' ?>">
                <span><?= e($label) ?></span>
                <span class="admin-tab-count"><?= (int) ($categoryCounts[$key] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2 class="admin-card-title">Daftar pengguna</h2>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="button" class="admin-btn-outline" onclick="openAdminModal('modalImporPengguna')">
                    Validasi impor CSV
                </button>
                <button type="button" class="admin-btn-outline" onclick="openAdminModal('modalPemetaan')">
                    Kelola pemetaan
                </button>
                <button type="button" class="admin-btn-primary" onclick="openAdminModal('modalTambahPengguna')">
                    + Tambah Pengguna
                </button>
            </div>
        </div>

        <form method="GET" action="<?= base_url('/admin/pengguna') ?>" class="admin-filter-bar" id="filterPenggunaForm">
            <input type="hidden" name="kategori" value="<?= e($currentKategori) ?>">
            <div class="admin-search-input-wrap">
                <svg class="admin-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama, NIM/NIP, atau email..." class="admin-search-input" oninput="debounceFilterPengguna()">
            </div>

            <select name="jurusan_id" class="admin-filter-select" onchange="this.form.submit()">
                <option value="0">Semua unit</option>
                <?php foreach ($jurusans as $unit): ?>
                    <option value="<?= (int) $unit['id'] ?>" <?= (int) $unit['id'] === (int) $currentUnitId ? 'selected' : '' ?>>
                        <?= e($unit['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="status" class="admin-filter-select" onchange="this.form.submit()">
                <option value="semua" <?= $currentStatus === 'semua' ? 'selected' : '' ?>>Status: Semua</option>
                <option value="aktif" <?= $currentStatus === 'aktif' ? 'selected' : '' ?>>Status: Aktif</option>
                <option value="nonaktif" <?= $currentStatus === 'nonaktif' ? 'selected' : '' ?>>Status: Nonaktif</option>
            </select>
        </form>

        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="min-width: 260px;">PENGGUNA</th>
                        <th style="width: 170px;">NIM / NIP</th>
                        <th style="width: 160px;">PERAN</th>
                        <th style="min-width: 220px;">UNIT / AFILIASI</th>
                        <th style="width: 110px;">STATUS</th>
                        <th style="width: 170px; text-align: right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <strong style="color: #0B1F3A;"><?= e($u['name'] ?? 'Tanpa Nama') ?></strong>
                                    <span class="admin-table-sub"><?= e($u['email'] ?? '-') ?></span>
                                </td>
                                <td style="font-weight: 600; color: #475569;"><?= e($u['nim_nip'] ?? '-') ?></td>
                                <td>
                                    <span class="admin-role-badge <?= ($u['role'] ?? '') === 'master_admin' ? 'admin-role-badge--gold' : '' ?>">
                                        <?= e($subRoleLabel($u)) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($u['unit_name'])): ?>
                                        <span style="color: #0B1F3A; font-weight: 600;"><?= e($u['unit_name']) ?></span>
                                    <?php else: ?>
                                        <span class="admin-muted">-</span>
                                    <?php endif; ?>
                                    <?php if (!empty($u['lecturer_affiliations_text'])): ?>
                                        <span class="admin-table-sub">Afiliasi: <?= e(str_replace("\n", ', ', (string) $u['lecturer_affiliations_text'])) ?></span>
                                    <?php elseif (!empty($u['position'])): ?>
                                        <span class="admin-table-sub"><?= e($u['position']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ((int) ($u['is_active'] ?? 0) === 1): ?>
                                        <span class="admin-badge admin-badge--active">Aktif</span>
                                    <?php else: ?>
                                        <span class="admin-badge admin-badge--inactive">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right;">
                                    <div class="staff-icon-action-group" style="justify-content: flex-end;">
                                        <button type="button" class="staff-icon-action staff-icon-action--outline" data-tooltip="Ubah pengguna" aria-label="Ubah pengguna"
                                                onclick="editPengguna(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, 'UTF-8') ?>)">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                            </svg>
                                        </button>
                                        <form action="<?= base_url('/admin/pengguna/' . (int) $u['id'] . '/toggle-status') ?>" method="POST" style="display: inline;"
                                              onsubmit="return confirm('Ubah status aktif akun ini?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="staff-icon-action" data-tooltip="<?= (int) ($u['is_active'] ?? 0) === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>" aria-label="Ubah status">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path>
                                                    <line x1="12" y1="2" x2="12" y2="12"></line>
                                                </svg>
                                            </button>
                                        </form>
                                        <form action="<?= base_url('/admin/pengguna/' . (int) $u['id'] . '/delete') ?>" method="POST" style="display: inline;"
                                              onsubmit="return confirm('Hapus akun ini? Akun dengan riwayat dokumen tidak akan dihapus.');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="staff-icon-action staff-icon-action--outline" data-tooltip="Hapus akun" aria-label="Hapus akun">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6l-1 14H6L5 6"></path>
                                                    <path d="M10 11v6M14 11v6"></path>
                                                    <path d="M9 6V4h6v2"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="admin-empty-state">
                                    <strong>Tidak ada pengguna</strong>
                                    Sesuaikan filter atau tambahkan akun baru.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="admin-pagination-bar">
            <span>Menampilkan <?= count($users) ?> dari <?= (int) ($pagination['total'] ?? count($users)) ?> pengguna</span>
            <div class="admin-pagination-controls">
                <?php if ($pageNow > 1): ?>
                    <a class="admin-page-number" href="<?= base_url('/admin/pengguna?' . http_build_query(array_merge($queryBase, ['page' => $pageNow - 1]))) ?>">&lsaquo;</a>
                <?php else: ?>
                    <span class="admin-page-number">&lsaquo;</span>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pageTotal; $p++): ?>
                    <a class="admin-page-number <?= $p === $pageNow ? 'active' : '' ?>" href="<?= base_url('/admin/pengguna?' . http_build_query(array_merge($queryBase, ['page' => $p]))) ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pageNow < $pageTotal): ?>
                    <a class="admin-page-number" href="<?= base_url('/admin/pengguna?' . http_build_query(array_merge($queryBase, ['page' => $pageNow + 1]))) ?>">&rsaquo;</a>
                <?php else: ?>
                    <span class="admin-page-number">&rsaquo;</span>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<!-- Modal: Tambah Pengguna -->
<div id="modalTambahPengguna" class="admin-modal-backdrop">
    <div class="admin-modal-content">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">+ Tambah Pengguna</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalTambahPengguna')">&times;</button>
        </div>
        <form action="<?= base_url('/admin/pengguna/store') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="admin-modal-body">
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label class="admin-form-label">Nama lengkap *</label>
                        <input type="text" name="name" class="admin-form-input" required>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Email *</label>
                        <input type="email" name="email" class="admin-form-input" required>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">NIM / NIP *</label>
                        <input type="text" name="nim_nip" class="admin-form-input" required>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Peran *</label>
                        <select name="role" class="admin-form-select" required>
                            <option value="mahasiswa">Mahasiswa</option>
                            <option value="staff_tu">Staff TU (Admin Prodi/Jurusan/Keuangan)</option>
                            <option value="dosen">Dosen</option>
                            <option value="verifikator">Verifikator</option>
                            <option value="penandatangan">Penandatangan</option>
                            <option value="master_admin">Master Admin</option>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Unit akademik</label>
                        <select name="academic_unit_id" class="admin-form-select">
                            <?php foreach ($allUnits as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>"><?= e($unit['name']) ?> (<?= e($unit['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Kategori staff / jabatan</label>
                        <input type="text" name="service_category" class="admin-form-input" placeholder="mis. Admin Prodi">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Nomor telepon</label>
                        <input type="text" name="phone" class="admin-form-input" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Kata sandi</label>
                        <input type="text" name="password" class="admin-form-input" placeholder="Default: password123">
                    </div>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalTambahPengguna')">Batal</button>
                <button type="submit" class="admin-btn-primary">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Ubah Pengguna -->
<div id="modalEditPengguna" class="admin-modal-backdrop">
    <div class="admin-modal-content">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Ubah Pengguna</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalEditPengguna')">&times;</button>
        </div>
        <form id="formEditPengguna" action="" method="POST">
            <?= csrf_field() ?>
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-form-label">Nama lengkap *</label>
                    <input type="text" id="editUserName" name="name" class="admin-form-input" required>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Email *</label>
                    <input type="email" id="editUserEmail" name="email" class="admin-form-input" required>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Nomor telepon</label>
                    <input type="text" id="editUserPhone" name="phone" class="admin-form-input">
                </div>
                <p class="admin-muted">Peran dan unit hanya dapat diubah melalui pengaturan khusus untuk menjaga konsistensi riwayat.</p>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalEditPengguna')">Batal</button>
                <button type="submit" class="admin-btn-primary">Perbarui Pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Validasi Impor CSV -->
<div id="modalImporPengguna" class="admin-modal-backdrop">
    <div class="admin-modal-content">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Validasi impor akun</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalImporPengguna')">&times;</button>
        </div>
        <form action="<?= base_url('/admin/pengguna/import') ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="admin-modal-body">
                <div class="admin-form-note">
                    Format CSV: <strong>email,nama,peran</strong> (satu baris satu akun). Peran yang diterima: mahasiswa, staff_tu, dosen, verifikator, penandatangan, master_admin.
                    Proses ini hanya memvalidasi dan mencatat batch; akun tidak dibuat otomatis.
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Berkas CSV *</label>
                    <input type="file" name="import_file" accept=".csv" class="admin-form-input" required>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalImporPengguna')">Batal</button>
                <button type="submit" class="admin-btn-primary">Validasi Berkas</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Kelola Pemetaan (admin prodi + afiliasi dosen) -->
<div id="modalPemetaan" class="admin-modal-backdrop">
    <div class="admin-modal-content admin-modal-content--wide">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Kelola pemetaan</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalPemetaan')">&times;</button>
        </div>
        <div class="admin-modal-body">
            <h4 class="admin-modal-section-title">Pemetaan admin prodi</h4>
            <form action="<?= base_url('/admin/pengguna/pemetaan') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label class="admin-form-label">Program studi</label>
                        <select name="prodi_id" class="admin-form-select" required>
                            <option value="">-- Pilih prodi --</option>
                            <?php foreach ($allUnits as $unit): ?>
                                <?php if (($unit['type'] ?? '') === 'prodi'): ?>
                                    <option value="<?= (int) $unit['id'] ?>"><?= e($unit['name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Admin prodi</label>
                        <select name="admin_user_id" class="admin-form-select">
                            <option value="">-- Belum dipetakan --</option>
                            <?php foreach ($staffOptions as $staffItem): ?>
                                <option value="<?= (int) $staffItem['id'] ?>"><?= e($staffItem['name']) ?> (<?= e($staffItem['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="admin-modal-footer" style="padding: 12px 0 0; background: transparent; border-top: none;">
                    <button type="submit" class="admin-btn-primary">Simpan Pemetaan Admin</button>
                </div>
            </form>

            <hr style="border: none; border-top: 1px solid #E2E8F0; margin: 20px 0;">

            <h4 class="admin-modal-section-title">Afiliasi dosen ke unit</h4>
            <form action="<?= base_url('/admin/pengguna/pemetaan') ?>" method="POST" id="formAfiliasiDosen">
                <?= csrf_field() ?>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label class="admin-form-label">Dosen</label>
                        <select name="lecturer_id" id="afiliasiLecturer" class="admin-form-select" required>
                            <option value="">-- Pilih dosen --</option>
                            <?php foreach ($lecturers as $dosen): ?>
                                <?php if (!empty($dosen['lecturer_id'])): ?>
                                    <option value="<?= (int) $dosen['lecturer_id'] ?>" data-unit="<?= (int) ($dosen['academic_unit_id'] ?? 0) ?>">
                                        <?= e($dosen['name']) ?> (<?= e($dosen['unit_code'] ?? '-') ?>)
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Unit utama (primary)</label>
                        <select name="primary_unit_id" id="afiliasiPrimary" class="admin-form-select">
                            <?php foreach ($allUnits as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>"><?= e($unit['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="admin-form-group">
                    <label class="admin-form-label">Unit afiliasi</label>
                    <div class="admin-checkbox-list">
                        <?php foreach ($allUnits as $unit): ?>
                            <label class="admin-checkbox-item">
                                <input type="checkbox" name="affiliation_unit_ids[]" value="<?= (int) $unit['id'] ?>">
                                <span><?= e($unit['name']) ?> (<?= e($unit['code']) ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <span class="admin-form-help">Menyimpan akan mengganti daftar afiliasi dosen terpilih.</span>
                </div>

                <div class="admin-modal-footer" style="padding: 12px 0 0; background: transparent; border-top: none;">
                    <button type="submit" class="admin-btn-primary">Simpan Afiliasi</button>
                </div>
            </form>
        </div>
        <div class="admin-modal-footer">
            <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalPemetaan')">Tutup</button>
        </div>
    </div>
</div>
