<?php
/**
 * View: Master Admin — Jurusan dan Prodi
 * Sesuai Desain Figma Node #395:111
 *
 * @var string $title
 * @var array  $jurusans
 * @var int    $jurusanCount
 * @var int    $prodiCount
 * @var array  $staffUsers
 * @var string $search
 * @var string $status
 */
?>
<div class="admin-page-container">
    <!-- Judul Halaman -->
    <header class="admin-page-header">
        <h1 class="admin-page-title">Jurusan dan Prodi</h1>
        <p class="admin-page-desc">Kelola struktur jurusan, program studi, kode unit, dan penomoran surat.</p>
        <div class="admin-page-accent"></div>
    </header>

    <!-- Tab Jurusan & Program Studi (Figma #395:609) -->
    <div class="admin-tab-group">
        <a href="<?= base_url('/admin/jurusan-prodi') ?>" class="admin-tab-btn active">
            <span>Jurusan</span>
            <span class="admin-tab-count"><?= (int) $jurusanCount ?></span>
        </a>
        <a href="<?= base_url('/admin/program-studi') ?>" class="admin-tab-btn">
            <span>Program studi</span>
            <span class="admin-tab-count"><?= (int) $prodiCount ?></span>
        </a>
    </div>

    <!-- Main Card: Daftar Jurusan -->
    <section class="admin-card">
        <div class="admin-card-header">
            <h2 class="admin-card-title">Jurusan terdaftar</h2>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="button" class="admin-btn-outline" onclick="openAdminModal('modalTambahProdi')">
                    + Tambah Prodi
                </button>
                <button type="button" class="admin-btn-primary" onclick="openAdminModal('modalTambahJurusan')">
                    + Tambah Jurusan
                </button>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <form method="GET" action="<?= base_url('/admin/jurusan-prodi') ?>" class="admin-filter-bar" id="filterJurusanForm">
            <div class="admin-search-input-wrap">
                <svg class="admin-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="Cari nama jurusan atau kode unit..." class="admin-search-input" oninput="debounceFilterJurusan()">
            </div>

            <select name="status" class="admin-filter-select" onchange="this.form.submit()">
                <option value="semua" <?= ($status ?? '') === 'semua' ? 'selected' : '' ?>>Status: Semua</option>
                <option value="aktif" <?= ($status ?? '') === 'aktif' ? 'selected' : '' ?>>Status: Aktif</option>
                <option value="0" <?= ($status ?? '') === '0' ? 'selected' : '' ?>>Status: Nonaktif</option>
            </select>
        </form>

        <!-- Tabel Jurusan -->
        <div class="admin-table-responsive">
            <table class="admin-table" id="tableJurusan">
                <thead>
                    <tr>
                        <th style="min-width: 260px;">JURUSAN</th>
                        <th style="width: 140px;">KODE UNIT</th>
                        <th style="width: 100px; text-align: center;">PRODI</th>
                        <th style="min-width: 280px;">FORMAT NOMOR SURAT</th>
                        <th style="width: 180px; text-align: right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($jurusans)): ?>
                        <?php foreach ($jurusans as $j): ?>
                            <tr data-name="<?= e(strtolower($j['name'])) ?>" data-code="<?= e(strtolower($j['code'])) ?>">
                                <td>
                                    <strong style="color: #0B1F3A; font-size: 15px;"><?= e($j['name']) ?></strong>
                                    <?php if ((int)$j['is_active'] !== 1): ?>
                                        <span class="admin-badge admin-badge--danger" style="margin-left: 8px;">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: #475569;"><?= e($j['code']) ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <span style="font-weight: 700; color: #0C7D9E;"><?= (int) ($j['prodi_count'] ?? 0) ?></span>
                                </td>
                                <td>
                                    <code style="background: #F1F5F9; color: #334155; padding: 4px 8px; border-radius: 4px; font-size: 13px;">
                                        <?= e($j['letter_format'] ?? ('{urut}/' . $j['code'] . '/{jenis}/{bulan}/{tahun}')) ?>
                                    </code>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 8px;">
                                        <!-- Link Figma: Kelola prodi · Ubah -->
                                        <a href="<?= base_url('/admin/program-studi?jurusan_id=' . $j['id']) ?>" class="admin-table-action-link">
                                            Kelola prodi
                                        </a>
                                        <span style="color: #CBD5E1;">·</span>
                                        <button type="button" class="admin-table-action-link" style="background: none; border: none; padding: 0;" onclick="editJurusan(<?= htmlspecialchars(json_encode($j), ENT_QUOTES, 'UTF-8') ?>)">
                                            Ubah
                                        </button>
                                        <!-- Tombol ikon aksi 40x40 sesuai pola .staff-icon-action -->
                                        <a href="<?= base_url('/admin/program-studi?jurusan_id=' . $j['id']) ?>" class="staff-icon-action staff-icon-action--outline staff-icon-action--tip-top" data-tooltip="Lihat Prodi" aria-label="Lihat Prodi">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="3" y="3" width="7" height="7"></rect>
                                                <rect x="14" y="3" width="7" height="7"></rect>
                                                <rect x="14" y="14" width="7" height="7"></rect>
                                                <rect x="3" y="14" width="7" height="7"></rect>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #94A3B8; padding: 32px;">
                                Tidak ada data jurusan yang ditemukan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginasi Jurusan -->
        <div class="admin-pagination-bar">
            <span>Menampilkan <?= count($jurusans) ?> dari <?= (int) $jurusanCount ?> jurusan</span>
            <div class="admin-pagination-controls">
                <span class="admin-page-number">&lsaquo;</span>
                <span class="admin-page-number active">1</span>
                <?php if ($jurusanCount > 5): ?>
                    <span class="admin-page-number">2</span>
                <?php endif; ?>
                <span class="admin-page-number">&rsaquo;</span>
            </div>
        </div>
    </section>

    <!-- Info Callout Box Bawah (Figma #395:667) -->
    <div class="admin-callout">
        <div>
            <h3 class="admin-callout-title">Penomoran surat mengikuti jurusan</h3>
            <p class="admin-callout-desc">Kode unit harus unik. Setiap prodi mewarisi format nomor surat dari jurusan induknya.</p>
        </div>
    </div>
</div>

<!-- =========================================================================
     MODALS: Tambah Jurusan, Ubah Jurusan, Tambah Prodi
     ========================================================================= -->

<!-- Modal: Tambah Jurusan -->
<div id="modalTambahJurusan" class="admin-modal-backdrop">
    <div class="admin-modal-content">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">+ Tambah Jurusan</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalTambahJurusan')">&times;</button>
        </div>
        <form action="<?= base_url('/admin/jurusan/store') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-form-label">Nama Jurusan *</label>
                    <input type="text" name="name" class="admin-form-input" placeholder="mis. Teknik Informatika & Komputer" required>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Kode Unit *</label>
                    <input type="text" name="code" class="admin-form-input" placeholder="mis. JTIK" required>
                    <span class="admin-form-help">Kode unit harus unik dan singkat (huruf kapital).</span>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Format Nomor Surat</label>
                    <input type="text" name="letter_format" class="admin-form-input" value="{urut}/{code}/{jenis}/{bulan}/{tahun}">
                    <span class="admin-form-help">Placeholder yang tersedia: {urut}, {code}, {jenis}, {bulan}, {tahun}</span>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalTambahJurusan')">Batal</button>
                <button type="submit" class="admin-btn-primary">Simpan Jurusan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Ubah Jurusan -->
<div id="modalEditJurusan" class="admin-modal-backdrop">
    <div class="admin-modal-content">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Ubah Jurusan</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalEditJurusan')">&times;</button>
        </div>
        <form id="formEditJurusan" action="" method="POST">
            <?= csrf_field() ?>
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-form-label">Nama Jurusan *</label>
                    <input type="text" id="editJurusanName" name="name" class="admin-form-input" required>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Kode Unit *</label>
                    <input type="text" id="editJurusanCode" name="code" class="admin-form-input" required>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Format Nomor Surat</label>
                    <input type="text" id="editJurusanFormat" name="letter_format" class="admin-form-input">
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalEditJurusan')">Batal</button>
                <button type="submit" class="admin-btn-primary">Perbarui Jurusan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Tambah Prodi Cepat -->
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
                        <?php foreach ($jurusans as $j): ?>
                            <option value="<?= $j['id'] ?>"><?= e($j['name']) ?> (<?= e($j['code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Nama Program Studi *</label>
                    <input type="text" name="name" class="admin-form-input" placeholder="mis. Teknik Informatika" required>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label">Kode Unit Prodi *</label>
                    <input type="text" name="code" class="admin-form-input" placeholder="mis. JTIK.TI" required>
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
                <div class="admin-form-group">
                    <label class="admin-form-label">Admin Prodi (Opsional)</label>
                    <select name="admin_user_id" class="admin-form-select">
                        <option value="">-- Belum Dipetakan --</option>
                        <?php foreach ($staffUsers as $st): ?>
                            <option value="<?= $st['id'] ?>"><?= e($st['name']) ?> (<?= e($st['email']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalTambahProdi')">Batal</button>
                <button type="submit" class="admin-btn-primary">Simpan Prodi</button>
            </div>
        </form>
    </div>
</div>
