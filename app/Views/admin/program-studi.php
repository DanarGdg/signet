<?php
/**
 * View: Master Admin — Program studi
 * Sesuai Desain Figma Node #395:880
 *
 * @var string $title
 * @var array  $activeJurusan
 * @var array  $prodis
 * @var array  $allJurusans
 * @var array  $pagination
 * @var int    $jurusanCount
 * @var int    $prodiCount
 */
$pageNow = (int) ($pagination['page'] ?? 1);
$pageTotal = (int) ($pagination['pages'] ?? 1);
$queryBase = ['jurusan_id' => (int) ($activeJurusan['id'] ?? 0)];
$listUrl = '/admin/program-studi';
?>

<div class="admin-page-container">
    <header class="admin-page-header">
        <h1 class="admin-page-title">Program studi</h1>
        <p class="admin-page-desc">Kelola program studi dan jenjang pada setiap jurusan.</p>
        <div class="admin-page-accent"></div>
    </header>

    <!-- Tab Jurusan & Program Studi (Figma #395:609) -->
    <div class="admin-tab-group">
        <a href="<?= base_url('/admin/jurusan-prodi') ?>" class="admin-tab-btn">
            <span>Jurusan</span>
            <span class="admin-tab-count"><?= (int) $jurusanCount ?></span>
        </a>
        <a href="<?= base_url('/admin/program-studi') ?>" class="admin-tab-btn active">
            <span>Program studi</span>
            <span class="admin-tab-count"><?= (int) $prodiCount ?></span>
        </a>
    </div>
    <!-- Pemilih Jurusan -->
    <div class="admin-chip-row">
        <?php foreach ($allJurusans as $unit): ?>
            <a href="<?= base_url('/admin/program-studi?jurusan_id=' . $unit['id']) ?>"
               class="admin-chip <?= (int) $unit['id'] === (int) ($activeJurusan['id'] ?? 0) ? 'active' : '' ?>">
                <?= e($unit['code']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <section class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title"><?= e($activeJurusan['name'] ?? 'Program studi') ?></h2>
                <p class="admin-muted" style="margin: 4px 0 0 0;">
                    Kode unit: <span class="admin-code"><?= e($activeJurusan['code'] ?? '-') ?></span>
                    &middot; Format nomor surat:
                    <span class="admin-code"><?= e($activeJurusan['letter_format'] ?? '{urut}/{code}/{jenis}/{bulan}/{tahun}') ?></span>
                </p>
            </div>
            <?php if ((int) ($activeJurusan['is_active'] ?? 0) === 1): ?>
                <button type="button" class="admin-btn-primary" onclick="openAdminModal('modalTambahProdi')">
                    + Tambah Prodi
                </button>
            <?php endif; ?>
        </div>

        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="min-width: 280px;">PROGRAM STUDI</th>
                        <th style="width: 110px; text-align: center;">JENJANG</th>
                        <th style="width: 120px;">STATUS</th>
                        <th style="width: 170px; text-align: right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($prodis)): ?>
                        <?php foreach ($prodis as $prodi): ?>
                            <tr>
                                <td>
                                    <strong style="color: #0B1F3A;"><?= e($prodi['name']) ?></strong>
                                    <span class="admin-table-sub">Kode: <?= e($prodi['code']) ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="admin-role-badge admin-role-badge--primary"><?= e($prodi['degree_level'] ?? 'D4') ?></span>
                                </td>
                                <td>
                                    <?php if ((int) $prodi['is_active'] === 1): ?>
                                        <span class="admin-badge admin-badge--active">Aktif</span>
                                    <?php else: ?>
                                        <span class="admin-badge admin-badge--inactive">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right;">
                                    <div class="staff-icon-action-group" style="justify-content: flex-end;">
                                        <button type="button" class="staff-icon-action" data-tooltip="Ubah prodi" aria-label="Ubah prodi"
                                                onclick="editProdi(<?= htmlspecialchars(json_encode($prodi), ENT_QUOTES, 'UTF-8') ?>)">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                            </svg>
                                        </button>
                                        <form action="<?= base_url('/admin/prodi/' . (int) $prodi['id'] . '/delete') ?>" method="POST" style="display: inline;"
                                              onsubmit="return confirm('HAPUS PERMANEN Program Studi beserta akun, dokumen, template, dan data terkait? Jurusan induk tidak akan dihapus. Tindakan ini tidak dapat dibatalkan.');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="staff-icon-action staff-icon-action--outline" data-tooltip="Hapus Prodi permanen" aria-label="Hapus Prodi <?= e($prodi['name']) ?>">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6l-1 14H6L5 6"></path>
                                                    <path d="M10 11v6M14 11v6"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">
                                <div class="admin-empty-state">
                                    <strong>Belum ada program studi</strong>
                                    Tambahkan program studi pertama pada jurusan ini.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="admin-pagination-bar">
            <span>Menampilkan <?= count($prodis) ?> dari <?= (int) ($pagination['total'] ?? count($prodis)) ?> program studi</span>
            <div class="admin-pagination-controls">
                <?php if ($pageNow > 1): ?>
                    <a class="admin-page-number" href="<?= base_url($listUrl . '?' . http_build_query(array_merge($queryBase, ['page' => $pageNow - 1]))) ?>">&lsaquo;</a>
                <?php else: ?>
                    <span class="admin-page-number">&lsaquo;</span>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pageTotal; $p++): ?>
                    <a class="admin-page-number <?= $p === $pageNow ? 'active' : '' ?>" href="<?= base_url($listUrl . '?' . http_build_query(array_merge($queryBase, ['page' => $p]))) ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pageNow < $pageTotal): ?>
                    <a class="admin-page-number" href="<?= base_url($listUrl . '?' . http_build_query(array_merge($queryBase, ['page' => $pageNow + 1]))) ?>">&rsaquo;</a>
                <?php else: ?>
                    <span class="admin-page-number">&rsaquo;</span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="admin-callout">
        <div>
            <h3 class="admin-callout-title">Penomoran surat mengikuti jurusan</h3>
            <p class="admin-callout-desc">Program studi mewarisi format nomor surat dari jurusan induk. Pengelolaan Admin Prodi dilakukan di modul Pengguna.</p>
        </div>
    </div>
</div>

<!-- Modal: Tambah Prodi -->
<div id="modalTambahProdi" class="admin-modal-backdrop">
    <div class="admin-modal-content">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">+ Tambah Program Studi</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalTambahProdi')">&times;</button>
        </div>
        <form action="<?= base_url('/admin/prodi/store') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-form-label">Jurusan Induk *</label>
                    <select name="parent_id" class="admin-form-select" required>
                        <?php foreach ($allJurusans as $unit): ?>
                            <?php if ((int) ($unit['is_active'] ?? 0) !== 1) continue; ?>
                            <option value="<?= (int) $unit['id'] ?>" <?= (int) $unit['id'] === (int) ($activeJurusan['id'] ?? 0) ? 'selected' : '' ?>>
                                <?= e($unit['name']) ?> (<?= e($unit['code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Nama Program Studi *</label>
                    <input type="text" name="name" class="admin-form-input" placeholder="mis. Teknik Informatika" required>
                </div>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label class="admin-form-label">Kode Unit *</label>
                        <input type="text" name="code" class="admin-form-input" placeholder="mis. TI" required>
                        <span class="admin-form-help">Kode unit harus unik untuk seluruh jurusan dan program studi.</span>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Jenjang *</label>
                        <select name="degree_level" class="admin-form-select" required>
                            <option value="D4">D4 (Sarjana Terapan)</option>
                            <option value="D3">D3 (Diploma Tiga)</option>
                            <option value="S1">S1 (Sarjana)</option>
                            <option value="S2">S2 (Magister Terapan)</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalTambahProdi')">Batal</button>
                <button type="submit" class="admin-btn-primary">Simpan Prodi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Ubah Prodi -->
<div id="modalEditProdi" class="admin-modal-backdrop">
    <div class="admin-modal-content">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Ubah Program Studi</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalEditProdi')">&times;</button>
        </div>
        <form id="formEditProdi" action="" method="POST">
            <?= csrf_field() ?>
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-form-label">Jurusan Induk *</label>
                    <select id="editProdiParent" name="parent_id" class="admin-form-select" required>
                        <?php foreach ($allJurusans as $unit): ?>
                            <?php if ((int) ($unit['is_active'] ?? 0) !== 1) continue; ?>
                            <option value="<?= (int) $unit['id'] ?>"><?= e($unit['name']) ?> (<?= e($unit['code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Nama Program Studi *</label>
                    <input type="text" id="editProdiName" name="name" class="admin-form-input" required>
                </div>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label class="admin-form-label">Kode Unit *</label>
                        <input type="text" id="editProdiCode" name="code" class="admin-form-input" required>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Jenjang *</label>
                        <select id="editProdiDegree" name="degree_level" class="admin-form-select" required>
                            <option value="D4">D4 (Sarjana Terapan)</option>
                            <option value="D3">D3 (Diploma Tiga)</option>
                            <option value="S1">S1 (Sarjana)</option>
                            <option value="S2">S2 (Magister Terapan)</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalEditProdi')">Batal</button>
                <button type="submit" class="admin-btn-primary">Perbarui Prodi</button>
            </div>
        </form>
    </div>
</div>
