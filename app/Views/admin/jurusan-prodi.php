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
                                    <div class="staff-icon-action-group" style="justify-content: flex-end;">
                                        <a href="<?= base_url('/admin/program-studi?jurusan_id=' . $j['id']) ?>" class="staff-icon-action staff-icon-action--outline" data-tooltip="Kelola prodi" aria-label="Kelola prodi">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="3" y="3" width="7" height="7"></rect>
                                                <rect x="14" y="3" width="7" height="7"></rect>
                                                <rect x="14" y="14" width="7" height="7"></rect>
                                                <rect x="3" y="14" width="7" height="7"></rect>
                                            </svg>
                                        </a>
                                        <button type="button" class="staff-icon-action" data-tooltip="Ubah jurusan" aria-label="Ubah jurusan" onclick="editJurusan(<?= htmlspecialchars(json_encode($j), ENT_QUOTES, 'UTF-8') ?>)">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                            </svg>
                                        </button>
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
            <span>Menampilkan <?= count($jurusans) ?> dari <?= (int) ($pagination['total'] ?? count($jurusans)) ?> jurusan</span>
            <div class="admin-pagination-controls">
                <?php
                $pageNow = (int) ($pagination['page'] ?? 1);
                $pageTotal = (int) ($pagination['pages'] ?? 1);
                $queryBase = ['search' => $search ?? '', 'status' => $status ?? ''];
                ?>
                <?php if ($pageNow > 1): ?>
                    <a class="admin-page-number" href="<?= base_url('/admin/jurusan-prodi?' . http_build_query(array_merge($queryBase, ['page' => $pageNow - 1]))) ?>">&lsaquo;</a>
                <?php else: ?>
                    <span class="admin-page-number">&lsaquo;</span>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pageTotal; $p++): ?>
                    <a class="admin-page-number <?= $p === $pageNow ? 'active' : '' ?>" href="<?= base_url('/admin/jurusan-prodi?' . http_build_query(array_merge($queryBase, ['page' => $p]))) ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pageNow < $pageTotal): ?>
                    <a class="admin-page-number" href="<?= base_url('/admin/jurusan-prodi?' . http_build_query(array_merge($queryBase, ['page' => $pageNow + 1]))) ?>">&rsaquo;</a>
                <?php else: ?>
                    <span class="admin-page-number">&rsaquo;</span>
                <?php endif; ?>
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
                        <?php foreach (($allJurusans ?? $jurusans) as $j): ?>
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
                    <label class="admin-form-label">Admin Prodi *</label>
                    <div style="position: relative;">
                        <input type="text" class="admin-form-input" placeholder="Cari nama / email admin prodi..." style="margin-bottom: 6px;" oninput="filterSelectOptions(this, 'tambahProdiAdminUserJurusan')">
                        <select name="admin_user_id" id="tambahProdiAdminUserJurusan" class="admin-form-select" required>
                            <option value="">-- Pilih Admin Prodi (Wajib) --</option>
                            <?php foreach ($staffUsers as $st): ?>
                                <option value="<?= (int) $st['id'] ?>"><?= e($st['name']) ?> (<?= e($st['email']) ?>)<?= !empty($st['service_category']) ? ' - ' . e($st['service_category']) : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <span class="admin-form-help">Wajib menetapkan penanggung jawab admin prodi saat membuat prodi baru.</span>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalTambahProdi')">Batal</button>
                <button type="submit" class="admin-btn-primary">Simpan Prodi</button>
            </div>
        </form>
    </div>
</div>

<script>
function filterSelectOptions(input, targetSelectId) {
    var val = (input.value || '').toLowerCase();
    var select = document.getElementById(targetSelectId);
    if (!select) return;
    for (var i = 0; i < select.options.length; i++) {
        var opt = select.options[i];
        if (!opt.value) {
            opt.hidden = false;
            continue;
        }
        var txt = (opt.text || '').toLowerCase();
        opt.hidden = txt.indexOf(val) === -1;
    }
}
</script>
