<?php
/**
 * Partial bersama: baris pencarian, dropdown "Semua Jabatan", chip filter aktif, dan dropdown "Urutkan".
 * Dipakai oleh Tanda Tangan, ACC, dan Dari Mahasiswa.
 * Berkas: app/Views/dosen/perlu-tindakan/partials/toolbar.php
 * Perilaku: public/js/dosen-perlu-tindakan.js
 *
 * @var array  $roleOptions  Daftar jabatan untuk dropdown
 * @var string $defaultRole  Jabatan yang aktif saat dibuka ('' = semua)
 */
$roleOptions = $roleOptions ?? [];
$defaultRole = $defaultRole ?? '';
?>
<!-- Pencarian dan filter -->
<!-- TODO: Pencarian, filter jabatan, dan urutan dijalankan di sisi klien (pada data dummy). Saat data dari database, kirim parameter search, role, dan sort ke server. -->
<div class="dpt-toolbar">
    <div class="dpt-search">
        <img src="<?= asset('assets/icons/icon_search.svg') ?>" alt="" class="dpt-search-icon">
        <input type="search" id="dptSearch" class="filter-control dpt-search-input" placeholder="Cari nama dokumen atau Pemohon" autocomplete="off" aria-label="Cari nama dokumen, NIM, atau nomor pengajuan">
    </div>

    <div class="dpt-filter-group">
        <select id="dptRole" class="filter-control dpt-select" aria-label="Jabatan">
            <option value="">Semua Jabatan</option>
            <?php foreach ($roleOptions as $role): ?>
                <option value="<?= e($role) ?>"<?= $role === $defaultRole ? ' selected' : '' ?>><?= e($role) ?></option>
            <?php endforeach; ?>
        </select>

        <span class="dpt-role-chip" id="dptRoleChip"<?= $defaultRole === '' ? ' hidden' : '' ?>>
            <span>Sebagai <span id="dptRoleChipText"><?= e($defaultRole) ?></span></span>
            <button type="button" class="dpt-role-chip-clear" id="dptRoleChipClear" aria-label="Hapus filter jabatan">&times;</button>
        </span>
    </div>

    <div class="dpt-filter-group dpt-filter-group--sort">
        <span class="filter-label">Urutkan:</span>
        <select id="dptSort" class="filter-control dpt-select" aria-label="Urutkan">
            <option value="oldest">Terlama Menunggu</option>
            <option value="newest">Terbaru Menunggu</option>
            <option value="code">No. Pengajuan</option>
        </select>
    </div>
</div>
