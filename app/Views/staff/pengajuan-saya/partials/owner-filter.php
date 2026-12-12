<?php
/* Dropdown filter "Atas nama". Butuh variabel $currentOwner. */
$ownerOptions = [
    'all'      => 'Semua',
    'internal' => 'Surat internal jurusan',
    'student'  => 'Mahasiswa',
    'lecturer' => 'Dosen',
];
$currentOwner = $currentOwner ?? 'all';
?>
<div class="pengajuan-owner-filter">
    <span class="filter-label">Atas nama</span>
    <select name="atas_nama" onchange="this.form.submit()" class="filter-control pengajuan-owner-select">
        <?php foreach ($ownerOptions as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= $currentOwner === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
</div>
