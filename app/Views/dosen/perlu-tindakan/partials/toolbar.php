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
    <form class="dpt-search" role="search" autocomplete="off" onsubmit="return false;">
        <img src="<?= asset('assets/icons/icon_search.svg') ?>" alt="" class="dpt-search-icon">
        <input type="search" id="dptSearch" name="dpt_search" class="filter-control dpt-search-input" placeholder="Cari nama dokumen atau Pemohon" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" aria-label="Cari nama dokumen, NIM, atau nomor pengajuan">
    </form>

    <div class="dpt-filter-group">
        <select id="dptRole" class="filter-control dpt-select" aria-label="Jabatan">
            <option value="">Semua Jabatan</option>
            <?php foreach ($roleOptions as $roleOpt): ?>
                <?php
                    $optVal = is_array($roleOpt) ? (string) ($roleOpt['value'] ?? '') : (string) $roleOpt;
                    $optLabel = is_array($roleOpt) ? (string) ($roleOpt['label'] ?? $optVal) : (string) $roleOpt;
                    $isSelected = ($defaultRole !== '' && mb_strtolower($optVal) === mb_strtolower($defaultRole));
                ?>
                <option value="<?= e($optVal) ?>"<?= $isSelected ? ' selected' : '' ?>><?= e($optLabel) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="dpt-filter-group dpt-filter-group--sort">
        <div class="dpt-sort-box">
            <span class="dpt-sort-prefix">Urutkan:</span>
            <select id="dptSort" class="filter-control dpt-select dpt-sort-select" aria-label="Urutkan">
                <option value="oldest">Terlama Menunggu</option>
                <option value="newest">Terbaru Menunggu</option>
                <option value="code">No. Pengajuan</option>
            </select>
        </div>
    </div>
</div>
