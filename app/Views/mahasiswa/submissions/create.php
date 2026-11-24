<?php

$documentTypes  = $documentTypes  ?? [];
$selectedTypeId = $selectedTypeId ?? null;
$selectedType   = $selectedType   ?? null;
$routeSteps     = $routeSteps     ?? [];
$systemPlaceholders = $systemPlaceholders ?? [];
$allSigners     = $allSigners     ?? [];
$assignedStaff  = $assignedStaff  ?? null;
$errors         = $errors         ?? [];
$oldInput       = $oldInput       ?? [];

$isDocTypeSelected = !empty($selectedType);
$isDirectDosen     = $isDocTypeSelected && ($selectedType['category'] ?? '') === 'langsung_dosen';
$isPejabat         = $isDocTypeSelected && ($selectedType['category'] ?? '') === 'pejabat';
$reviewScope       = (string) ($selectedType['review_scope'] ?? ($isDirectDosen ? 'dosen' : 'prodi'));
$ownerUnitName     = (string) ($selectedType['academic_unit_name'] ?? '');
$routeDescription  = match ($reviewScope) {
    'jurusan' => 'Diperiksa Admin Jurusan ' . ($ownerUnitName !== '' ? $ownerUnitName : 'Anda'),
    'keuangan' => 'Diperiksa Admin Keuangan Jurusan ' . ($ownerUnitName !== '' ? $ownerUnitName : 'Anda'),
    'none' => 'Tanpa pemeriksaan TU; pengajuan langsung ke pejabat pertama pada alur.',
    'prodi' => ($selectedType['academic_unit_type'] ?? '') === 'jurusan'
        ? 'Diperiksa Admin Prodi sesuai Prodi Anda (jenis milik ' . $ownerUnitName . ')'
        : ($ownerUnitName !== '' ? 'Diperiksa Admin Prodi ' . $ownerUnitName : 'Diperiksa Admin Prodi di Prodi Anda'),
    'dosen' => 'Dosen tujuan dipilih oleh mahasiswa',
    default => 'Pemeriksaan dan persetujuan mengikuti alur jenis dokumen.',
};

$catLabel = '';
if ($isDocTypeSelected) {
    $catLabel = match ($selectedType['code'] ?? '') {
        'REC-LOMBA' => 'Kegiatan',
        'SP-MAGANG' => 'Magang',
        'ACC-MBKM'  => 'MBKM',
        'SK-AKTIF'  => 'Akademik',
        default     => match ($selectedType['category'] ?? '') {
            'pejabat'              => 'Pejabat',
            'langsung_dosen'       => 'Langsung ke Dosen',
            'tanda_tangan_mandiri' => 'Mandiri',
            default                => 'Lainnya',
        },
    };
}

$titlePlaceholder = ($selectedType && ($selectedType['code'] ?? '') === 'REC-LOMBA')
    ? 'Contoh: Rekomendasi mengikuti Lomba Keamanan Siber Nasional 2026'
    : 'Masukkan perihal pengajuan dokumen...';

$placeholderSteps = [
    ['label' => 'Diperiksa TU',  'sub' => 'Admin Prodi',                      'done' => true],
    ['label' => 'Verifikator',   'sub' => 'Menunggu pemilihan jenis dokumen', 'done' => false],
    ['label' => 'Penandatangan', 'sub' => 'Menunggu pemilihan jenis dokumen', 'done' => false],
    ['label' => 'Selesai',       'sub' => 'Dokumen dapat diunduh resmi',      'done' => false],
];
?>
<style>
    /* ===== Layout halaman ===== */
    .sf-page { display: flex; flex-direction: column; gap: 24px; }
    .sf-header { display: flex; flex-direction: column; }
    .sf-header-title { font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2; }
    .sf-header-sub { font-size: 17px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5; max-width: 640px; }
    .sf-alert-error {
        padding: 14px 16px; background: #FEE2E2; border: 1px solid #FECACA;
        border-radius: 4px; color: #991B1B; font-size: 14px;
    }
    .sf-layout { display: flex; gap: 24px; align-items: flex-start; }
    .sf-side { width: 400px; flex-shrink: 0; display: flex; flex-direction: column; gap: 16px; }

    /* ===== Form ===== */
    .sf-form {
        flex: 1; min-width: 0; padding: 32px;
        display: flex; flex-direction: column; gap: 28px;
        background: var(--white); border: 1px solid var(--stroke);
        border-radius: 4px; box-shadow: var(--shadow-card);
    }
    .sf-section { position: relative; }
    .sf-divider { height: 1px; background: var(--stroke); }
    .sf-field { margin-bottom: 24px; }
    .sf-error { font-size: 12px; color: var(--danger); margin: 6px 0 0; }

    /* Judul langkah 1, 2, 3 */
    .sf-step-heading { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
    .sf-step-badge {
        width: 28px; height: 28px; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        background: var(--primary); border-radius: 4px;
        font-size: 16px; font-weight: 800; color: #fff; font-family: var(--font-family);
    }
    .sf-step-title { font-size: 20px; font-weight: 600; color: var(--primary-dark); }

    /* Label dan input */
    .sf-label { display: block; font-size: 14px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px; }
    .sf-label-note { font-size: 14px; font-weight: 400; color: var(--text-secondary); }
    .sf-input {
        width: 100%; padding: 12px 16px;
        border: 1px solid var(--stroke); border-radius: 4px;
        font-size: 16px; font-family: var(--font-family);
        color: var(--text-primary); background: var(--white); outline: none;
    }
    .sf-input--error { border-color: var(--danger); }
    .sf-input--area { resize: vertical; min-height: 127px; }
    .sf-info-row { display: flex; align-items: center; gap: 6px; margin-top: 6px; }
    .sf-info-row span { font-size: 14px; color: var(--text-secondary); line-height: 18px; }

    /* ===== Combobox ===== */
    .sf-combo { position: relative; border: 1px solid var(--stroke); border-radius: 4px; background: var(--white); }
    .sf-combo--error { border-color: #EF4444; }
    .sf-combo:focus-within { border-color: var(--primary); }
    .sf-combo [hidden] { display: none !important; }
    .sf-combo-native { display: none; }
    .sf-combo-search-icon {
        position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
        color: #8A97AB; pointer-events: none;
    }
    .sf-combo-input {
        width: 100%; padding: 12px 40px 12px 42px;
        border: none; outline: none; background: transparent;
        font-size: 16px; font-family: var(--font-family);
        color: var(--text-primary); text-overflow: ellipsis;
    }
    .sf-combo-input::placeholder { color: #8A97AB; }
    .sf-combo--has-badge .sf-combo-input { padding-right: 190px; }
    .sf-combo-tag {
        position: absolute; right: 36px; top: 50%; transform: translateY(-50%);
        padding: 4px 10px; background: #E6F4F8; border-radius: 4px; pointer-events: none;
        font-size: 12px; font-weight: 600; color: #0C7D9E; letter-spacing: 0.06em;
    }
    .sf-combo-chevron {
        position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
        pointer-events: none; display: flex; transition: transform 0.15s;
    }
    .sf-combo.is-open .sf-combo-chevron { transform: translateY(-50%) rotate(180deg); }
    .sf-combo-list {
        position: absolute; top: calc(100% + 4px); left: -1px; right: -1px; z-index: 30;
        margin: 0; padding: 4px 0; list-style: none; max-height: 260px; overflow-y: auto;
        background: var(--white); border: 1px solid var(--stroke); border-radius: 4px;
        box-shadow: 0 8px 24px rgba(11, 31, 58, 0.12);
    }
    .sf-combo-item { padding: 10px 16px; font-size: 16px; color: var(--text-primary); cursor: pointer; }
    .sf-combo-item:hover, .sf-combo-item.is-active { background: #F1F5FA; }
    .sf-combo-item.is-selected { color: var(--primary); font-weight: 600; }
    .sf-combo-empty { padding: 12px 16px; font-size: 14px; color: var(--text-secondary); }

    /* Link template dan hint */
    .sf-hint-row { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; }
    .sf-hint-left { display: flex; align-items: center; gap: 6px; }
    .sf-hint-text { font-size: 14px; color: var(--text-secondary); }
    .sf-hint-text--muted { color: var(--text-muted); }
    .sf-link { font-size: 14px; color: var(--primary); }
    .sf-link--strong { font-weight: 600; text-decoration: underline; }
    .sf-dosen-section { margin-top: 16px; }

    /* ===== Upload ===== */
    .sf-dropzone {
        padding: 32px; background: #F5FAFC; border: 2px solid #9DD3E3; border-radius: 12px;
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        gap: 20px; cursor: pointer; transition: all 0.2s;
    }
    .sf-dropzone:hover,
    .sf-dropzone.is-drag-over {
        border-color: var(--primary);
        background: #E6F4F8;
        box-shadow: 0 0 0 4px rgba(12, 125, 158, 0.14);
        transform: translateY(-1px);
    }
    .sf-dropzone-text { text-align: center; }
    .sf-dropzone-title { font-size: 16px; font-weight: 500; color: var(--text-primary); margin: 0 0 6px; }
    .sf-dropzone-title span { color: var(--primary); font-weight: 700; text-decoration: underline; }
    .sf-dropzone-sub { font-size: 12px; color: var(--text-secondary); margin: 0; line-height: 18px; }

    /* Input file disembunyikan secara visual (bukan display:none) agar bisa dipicu oleh <label> */
    .sf-file-input {
        position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
        overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; opacity: 0;
    }

    .sf-file-card {
        align-items: center; gap: 12px; flex-wrap: wrap;
        padding: 12px 16px; background: var(--white);
        border: 1px solid var(--stroke); border-radius: 4px;
    }
    .sf-file-icon {
        width: 40px; height: 40px; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        background: var(--danger-light); border-radius: 8px;
    }
    .sf-file-info { flex: 1; min-width: 0; }
    .sf-file-name {
        font-size: 16px; font-weight: 700; color: var(--text-primary); margin: 0 0 2px;
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }
    .sf-file-size { font-size: 12px; color: var(--text-secondary); margin: 0; }
    .sf-file-side { display: flex; align-items: center; gap: 24px; flex-shrink: 0; }
    .sf-file-ok {
        padding: 4px 8px; align-items: center; gap: 4px;
        background: var(--success-light); border-radius: 4px;
        font-size: 14px; font-weight: 600; color: #15803D;
    }
    .sf-file-ok.is-pending { background: #E6F4F8; color: #0C7D9E; }
    .sf-file-ok.is-unverified { background: #F1F5F9; color: #475569; }
    .sf-file-ok.is-error { background: #FFF7ED; color: #9A3412; }
    .sf-file-actions { display: flex; align-items: center; gap: 16px; }
    .sf-file-replace {
        font-size: 14px; font-weight: 500; color: var(--primary);
        font-family: var(--font-family); cursor: pointer;
    }
    .sf-file-remove {
        padding: 0; display: flex; align-items: center;
        background: none; border: none; cursor: pointer;
    }
    .sf-marker {
        margin-top: 8px; padding: 10px 16px; border-radius: 4px;
        align-items: center; justify-content: space-between; gap: 12px;
    }
    .sf-marker-result { border: 1px solid #CBD5E1; background: #F8FAFC; color: #475569; }
    .sf-marker-result[data-state="success"] { border-color: #86EFAC; background: #F0FDF4; color: #166534; }
    .sf-marker-result[data-state="error"] { border-color: #FDBA74; background: #FFF7ED; color: #9A3412; }
    .sf-marker-result[data-state="pending"] { border-color: #9DD3E3; background: #F0F9FC; color: #0C7D9E; }
    .sf-help { font-size: 14px; color: var(--text-secondary); margin: 8px 0 0; }

    /* ===== Checkbox dan tombol ===== */
    .sf-check-group { margin-bottom: 24px; }
    .sf-check-group--tight { margin-bottom: 12px; }
    .sf-check { display: flex; align-items: center; gap: 8px; }
    .sf-check--top { align-items: flex-start; }
    .sf-check input[type="checkbox"] {
        width: 18px; height: 18px; cursor: pointer; accent-color: var(--primary);
    }
    .sf-check--top input[type="checkbox"] { margin-top: 2px; }
    .sf-check label { font-size: 14px; color: var(--text-primary); cursor: pointer; }
    .sf-check--top label { line-height: 1.5; }

    .sf-footer {
        padding-top: 24px; border-top: 1px solid var(--stroke);
        display: flex; justify-content: flex-end; gap: 12px;
    }
    .sf-btn-cancel {
        padding: 10px 24px; display: inline-flex; align-items: center;
        background: var(--white); border: 1px solid var(--stroke); border-radius: 8px;
        font-size: 16px; font-weight: 700; color: var(--text-secondary); text-decoration: none;
    }
    .sf-btn-submit {
        padding: 10px 24px; display: inline-flex; align-items: center; gap: 8px;
        background: var(--primary); border: none; border-radius: 4px;
        font-size: 16px; font-weight: 700; color: #fff; cursor: pointer; font-family: var(--font-family);
    }

    /* ===== Panel samping ===== */
    .sf-card {
        padding: 20px; background: var(--white); border: 1px solid var(--stroke);
        border-radius: 4px; box-shadow: var(--shadow-card);
    }
    .sf-card--flow { padding: 24px; }
    .sf-card-row { display: flex; align-items: flex-start; gap: 14px; }
    .sf-card-icon {
        width: 40px; height: 40px; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        background: var(--primary-light); border-radius: 8px;
    }
    .sf-card-name { font-size: 14px; font-weight: 600; color: var(--text-primary); margin: 0 0 4px; }
    .sf-card-name--lg { font-size: 16px; }
    .sf-card-desc { font-size: 12px; color: var(--text-secondary); margin: 0; line-height: 1.5; }
    .sf-card-desc--lg { font-size: 14px; }
    .sf-card-heading { font-size: 20px; font-weight: 700; color: var(--primary-dark); margin: 0 0 16px; }

    .sf-callout {
        padding: 20px; display: flex; align-items: flex-start; gap: 12px;
        background: var(--white); border-left: 4px solid var(--primary);
    }
    .sf-callout-icon { flex-shrink: 0; margin-top: 2px; }
    .sf-callout-text { font-size: 14px; color: var(--text-primary); margin: 0; line-height: 1.6; }
    .sf-callout-text--dark { color: var(--primary-dark); }
    .sf-callout-code {
        padding: 1px 4px; background: rgba(255, 255, 255, 0.7); border-radius: 4px;
        font-size: 12px; font-weight: 700; color: var(--primary-dark);
    }

    /* ===== Alur dokumen ===== */
    .sf-flow-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; }
    .sf-flow-draft {
        padding: 4px 8px; background: #F1F5FA; border-radius: 4px;
        font-size: 12px; font-weight: 600; color: #8A97AB; letter-spacing: 0.05em; text-transform: uppercase;
    }
    .sf-flow-title { font-size: 20px; font-weight: 700; color: var(--primary-dark); margin: 0 0 2px; }
    .sf-flow-subtitle { font-size: 14px; color: var(--text-secondary); margin: 0; }
    .sf-flow-steps { display: flex; flex-direction: column; }
    .sf-flow-step { display: flex; gap: 15px; align-items: stretch; }
    .sf-flow-axis { display: flex; flex-direction: column; align-items: center; width: 28px; flex-shrink: 0; }
    .sf-flow-dot {
        width: 36px; height: 36px; flex-shrink: 0; box-sizing: border-box;
        display: flex; align-items: center; justify-content: center;
        border-radius: 9999px; background: var(--white); border: 1px solid var(--stroke);
    }
    .sf-flow-dot--done { background: var(--primary); border: 0; }
    .sf-flow-dot--current {
        background: var(--primary); border: 0;
        outline: 3px solid var(--warning); outline-offset: -3px;
    }
    .sf-flow-dot--numbered { border-width: 2px; }
    .sf-flow-dot-core { width: 8px; height: 8px; background: #fff; border-radius: 9999px; }
    .sf-flow-dot-num { font-size: 14px; font-weight: 600; color: #8A97AB; font-family: 'IBM Plex Mono', monospace; }
    .sf-flow-line { width: 2px; flex: 1; min-height: 44px; background: var(--stroke); }
    .sf-flow-line--done { background: var(--primary); }
    .sf-flow-body { flex: 1; min-width: 0; padding-top: 4px; }
    .sf-flow-body--split { display: flex; justify-content: space-between; align-items: flex-start; }
    .sf-flow-label { font-size: 16px; font-weight: 700; color: var(--text-primary); margin: 0 0 2px; }
    .sf-flow-label--muted { font-weight: 500; color: #8A97AB; }
    .sf-flow-label--pending { color: var(--text-secondary); }
    .sf-flow-sub { font-size: 14px; color: var(--text-secondary); margin: 0; line-height: 1.4; }
    .sf-flow-sub--muted { color: #8A97AB; }
    .sf-flow-sub--pending { color: rgba(91, 107, 130, 0.6); }
    .sf-flow-badge {
        flex-shrink: 0; margin-left: 8px; padding: 2px 8px;
        display: flex; align-items: center; gap: 4px;
        background: var(--primary-light); color: var(--primary-dark);
        border-radius: 4px; font-size: 14px; font-weight: 600;
    }
    .sf-flow-badge--sign { background: #FFEDD5; color: #9A3412; }
    .sf-flow-badge--pending { opacity: 0.5; }
</style>

<div class="sf-page">

    <!-- Page Header -->
    <div class="sf-header">
        <h1 class="sf-header-title">Ajukan Dokumen</h1>
        <p class="sf-header-sub">Pilih jenis dokumen, unggah berkas, lalu pantau alurnya setelah diajukan.</p>
        <!-- Accent Line Horizontal -->
        <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
    </div>

    <!-- Error global -->
    <?php if (!empty($errors['general'])): ?>
        <div class="sf-alert-error"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <!-- Konten utama: form (kiri) + panel alur (kanan) -->
    <div class="sf-layout">

        <!-- ================================================================
             KOLOM KIRI: Formulir pengajuan
             ================================================================ -->
        <form id="submissionForm"
              class="sf-form"
              method="POST"
              action="<?= base_url('/submissions/store') ?>"
              data-validate-upload-url="<?= e(base_url('/submissions/validate-upload')) ?>"
              enctype="multipart/form-data">
            <?= csrf_field() ?>

            <!-- ---- BAGIAN 1: Jenis dokumen ---- -->
            <section class="sf-section">
                <div class="sf-step-heading">
                    <div class="sf-step-badge">1</div>
                    <span class="sf-step-title">Jenis dokumen</span>
                </div>

                <div class="form-field <?= !empty($errors['document_type_id']) ? 'has-error' : '' ?>">
                    <div class="sf-combo<?= $isDocTypeSelected ? ' sf-combo--has-badge' : '' ?><?= !empty($errors['document_type_id']) ? ' sf-combo--error' : '' ?>" data-combo>
                        <svg class="sf-combo-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text"
                               id="documentTypeInput"
                               class="sf-combo-input"
                               autocomplete="off"
                               role="combobox"
                               aria-expanded="false"
                               aria-controls="documentTypeList"
                               placeholder="Cari atau pilih jenis dokumen...">
                        <ul class="sf-combo-list" id="documentTypeList" role="listbox" hidden></ul>

                        <select id="documentTypeSelect"
                                name="document_type_id"
                                class="sf-combo-native"
                                onchange="handleDocTypeChange(this)"
                                tabindex="-1"
                                aria-hidden="true">
                            <option value="" <?= !$isDocTypeSelected ? 'selected' : '' ?>>Pilih jenis dokumen...</option>
                            <?php foreach ($documentTypes as $dt): ?>
                                <option value="<?= e((string) $dt['id']) ?>"
                                        data-category="<?= e($dt['category']) ?>"
                                        data-name="<?= e($dt['name']) ?>"
                                        <?= ((string) $selectedTypeId === (string) $dt['id']) ? 'selected' : '' ?>>
                                    <?= e($dt['name']) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="lainnya" <?= (($oldInput['document_type_id'] ?? '') === 'lainnya' || (string) $selectedTypeId === 'lainnya') ? 'selected' : '' ?>>
                                Lainnya
                            </option>
                        </select>

                        <?php if ($isDocTypeSelected): ?>
                            <span class="sf-combo-tag"><?= e($catLabel) ?></span>
                        <?php endif; ?>

                        <span class="sf-combo-chevron">
                            <svg width="10" height="6" viewBox="0 0 10 6" fill="none">
                                <path d="M1 1L5 5L9 1" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                        </span>
                    </div>
                    <?php if (!empty($errors['document_type_id'])): ?>
                        <p class="sf-error"><?= e($errors['document_type_id']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Link template dan hint -->
                <div class="sf-hint-row">
                    <div class="sf-hint-left">
                        <?php if ($isDocTypeSelected): ?>
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                                <path d="M6 2V8M6 8L4 6M6 8L8 6M2 10H10" stroke="#0C7D9E" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                            <a href="<?= base_url('/templates') ?>" class="sf-link">Unduh template untuk jenis ini</a>
                        <?php else: ?>
                            <a href="<?= base_url('/submissions/create?type=lainnya') ?>" class="sf-link">
                                Tidak menemukan jenis dokumen? <span class="sf-link--strong">Pilih Lainnya.</span>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php if ($isDocTypeSelected): ?>
                        <span class="sf-hint-text">
                            Tidak menemukan jenis dokumen?
                            <a href="<?= base_url('/submissions/create?type=lainnya') ?>" class="sf-link sf-link--strong">Pilih Lainnya.</a>
                        </span>
                    <?php else: ?>
                        <span class="sf-hint-text sf-hint-text--muted">Wajib dipilih</span>
                    <?php endif; ?>
                </div>
                <?php if ($isDocTypeSelected && !empty($selectedType['description'])): ?>
                    <p class="sf-help"><?= e($selectedType['description']) ?></p>
                <?php endif; ?>

                <!-- Dosen tujuan: tampil hanya untuk kategori langsung_dosen / "Lainnya" -->
                <div id="dosenTujuanSection"
                     class="sf-dosen-section"
                     style="display: <?= $isDirectDosen ? 'block' : 'none' ?>;">
                    <input type="hidden" name="is_direct_to_signer" id="isDirectSignerInput" value="<?= $isDirectDosen ? '1' : '0' ?>">
                    <label for="targetSignerInput" class="sf-label">DOSEN TUJUAN</label>
                    <div class="sf-combo<?= !empty($errors['target_signer_id']) ? ' sf-combo--error' : '' ?>" data-combo>
                        <svg class="sf-combo-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text"
                               id="targetSignerInput"
                               class="sf-combo-input"
                               autocomplete="off"
                               role="combobox"
                               aria-expanded="false"
                               aria-controls="targetSignerList"
                               placeholder="Cari atau pilih dosen tujuan...">
                        <ul class="sf-combo-list" id="targetSignerList" role="listbox" hidden></ul>
                        <select name="target_signer_id" class="sf-combo-native" tabindex="-1" aria-hidden="true">
                            <option value="">Pilih dosen tujuan...</option>
                            <?php foreach ($allSigners as $signer): ?>
                                <option value="<?= e((string) $signer['id']) ?>"
                                        <?= (isset($oldInput['target_signer_id']) && $oldInput['target_signer_id'] == $signer['id']) ? 'selected' : '' ?>>
                                    <?= e($signer['name'] . (!empty($signer['unit_name']) ? ' - ' . $signer['unit_name'] : '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="sf-combo-chevron">
                            <svg width="10" height="6" viewBox="0 0 10 6" fill="none">
                                <path d="M1 1L5 5L9 1" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                        </span>
                    </div>
                    <?php if (!empty($errors['target_signer_id'])): ?>
                        <p class="sf-error"><?= e($errors['target_signer_id']) ?></p>
                    <?php endif; ?>
                </div>
            </section>

            <div class="sf-divider"></div>

            <!-- ---- BAGIAN 2: Unggah dokumen ---- -->
            <section class="sf-section">
                <div class="sf-step-heading">
                    <div class="sf-step-badge">2</div>
                    <span class="sf-step-title">Unggah Dokumen</span>
                </div>

                <!-- Drop zone (state kosong), disembunyikan oleh JS saat ada file -->
                <div id="dropZone"
                     class="sf-dropzone"
                     onclick="document.getElementById('fileInput').click()"
                     ondragenter="onDragEnter(event)"
                     ondragover="onDragOver(event)"
                     ondragleave="onDragLeave(event)"
                     ondrop="onDrop(event)">
                    <svg width="77" height="56" viewBox="0 0 77 56" fill="none">
                        <path d="M38.5 2L52 18H42V40H35V18H25L38.5 2Z" fill="#0C7D9E"/>
                        <rect x="10" y="42" width="57" height="6" rx="2" fill="#9DD3E3"/>
                        <rect x="10" y="51" width="30" height="4" rx="2" fill="#C8E9F2"/>
                    </svg>
                    <div class="sf-dropzone-text">
                        <p class="sf-dropzone-title">
                            Tarik &amp; lepas berkas PDF di sini, atau <span>Pilih Berkas</span>
                        </p>
                        <p class="sf-dropzone-sub">Format PDF saja, ukuran maksimal 10 MB.</p>
                    </div>
                </div>

                <!-- Input file (tersembunyi secara visual, dipicu oleh dropzone dan label "Ganti berkas") -->
                <input type="file"
                       id="fileInput"
                       name="document"
                       class="sf-file-input"
                       accept="application/pdf,.pdf"
                       required
                       onchange="onFileSelected(this)">

                <!-- Preview file (state terisi, display diatur oleh JS) -->
                <div id="filePreviewCard" class="sf-file-card" style="display: none;">
                    <div class="sf-file-icon">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path d="M4 2H13L17 6V18H4V2Z" fill="#DC2626"/>
                            <path d="M12 2V7H17" fill="#FCA5A5"/>
                            <text x="6" y="14" font-size="5" fill="white" font-weight="600">PDF</text>
                        </svg>
                    </div>

                    <div class="sf-file-info">
                        <p id="filePreviewName" class="sf-file-name"></p>
                        <p id="filePreviewSize" class="sf-file-size"></p>
                    </div>

                    <div class="sf-file-side">
                        <span id="fileBadgeOk" class="sf-file-ok" style="display: none;">
                            <svg id="fileStatusIcon" width="12" height="12" viewBox="0 0 12 12" fill="none" style="vertical-align: middle;">
                                <path d="M2 6L5 9L10 3" stroke="#15803D" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                            <span id="fileStatusText">Memeriksa penanda...</span>
                        </span>
                        <div class="sf-file-actions">
                            <label for="fileInput" class="sf-file-replace">Ganti berkas</label>
                            <button type="button" class="sf-file-remove" onclick="clearFile()" aria-label="Hapus berkas">
                                <svg width="11" height="11" viewBox="0 0 11 11" fill="none">
                                    <path d="M1 1L10 10M1 10L10 1" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="markerBadge" class="sf-marker sf-marker-result" role="status" aria-live="polite" style="display: none; margin-top: 12px;"></div>

                <?php if ($isDocTypeSelected && $systemPlaceholders !== []): ?>
                    <div class="sf-marker" style="display: block; margin-top: 12px;">
                        <strong>Penanda sistem template:</strong>
                        <?= e(implode(', ', $systemPlaceholders)) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors['document'])): ?>
                    <p class="sf-error" style="margin-top: 8px;"><?= e($errors['document']) ?></p>
                <?php endif; ?>

                <p class="sf-help">Format PDF, maksimal 10 MB.</p>
            </section>

            <div class="sf-divider"></div>

            <!-- ---- BAGIAN 3: Keterangan ---- -->
            <section class="sf-section">
                <div class="sf-step-heading">
                    <div class="sf-step-badge">3</div>
                    <span class="sf-step-title">Keterangan</span>
                </div>

                <!-- Perihal -->
                <div class="sf-field">
                    <label for="titleInput" class="sf-label">PERIHAL</label>
                    <input type="text"
                           id="titleInput"
                           name="title"
                           class="sf-input<?= !empty($errors['title']) ? ' sf-input--error' : '' ?>"
                           value="<?= e($oldInput['title'] ?? '') ?>"
                           placeholder="<?= e($titlePlaceholder) ?>">
                    <?php if (!empty($errors['title'])): ?>
                        <p class="sf-error"><?= e($errors['title']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Catatan -->
                <div class="sf-field">
                    <label for="notesInput" class="sf-label">
                        CATATAN UNTUK PEMERIKSA
                        <span class="sf-label-note">(opsional)</span>
                    </label>
                    <textarea id="notesInput"
                              name="notes"
                              rows="5"
                              class="sf-input sf-input--area"
                              placeholder="Contoh: surat dibutuhkan sebelum 5 November."><?= e($oldInput['notes'] ?? '') ?></textarea>
                    <div class="sf-info-row">
                        <svg width="13" height="13" viewBox="0 0 13 13" fill="none">
                            <circle cx="6.5" cy="6.5" r="5.5" stroke="#0C7D9E" stroke-width="1.2"/>
                            <path d="M6.5 5.5V9.5M6.5 4V4.5" stroke="#0C7D9E" stroke-width="1.2" stroke-linecap="round"/>
                        </svg>
                        <span style="color: #0C7D9E;">Pemeriksa dapat memperbaiki format kecil sebelum dokumen diteruskan.</span>
                    </div>
                </div>

                <!-- Disclaimer jalur langsung_dosen -->
                <?php if ($isDirectDosen): ?>
                    <div class="sf-check-group sf-check-group--tight">
                        <div class="sf-check sf-check--top">
                            <input type="checkbox" name="declaration_no_stamp" id="decNoStamp" checked>
                            <label for="decNoStamp" style="font-size: 16px;">Dokumen ini tidak memerlukan tanda tangan pejabat atau cap institusi.</label>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Deklarasi utama -->
                <div class="sf-check-group">
                    <div class="sf-check">
                        <input type="checkbox" name="declaration" id="declarationCheck"
                               <?= !empty($oldInput['declaration']) ? 'checked' : '' ?>>
                        <label for="declarationCheck" style="font-size: 16px; font-size: 500;">Saya menyatakan isi dokumen sudah benar dan sesuai template.</label>
                    </div>
                    <?php if (!empty($errors['declaration'])): ?>
                        <p class="sf-error"><?= e($errors['declaration']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Tombol aksi -->
                <div class="sf-footer">
                    <a href="<?= base_url('/dashboard') ?>" class="sf-btn-cancel">Batal</a>
                    <button type="submit" id="submitBtn" class="sf-btn-submit">
                        <svg width="15" height="12" viewBox="0 0 15 12" fill="none">
                            <path d="M1 6H14M14 6L9 1M14 6L9 11" stroke="white" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                        Ajukan Dokumen
                    </button>
                </div>
            </section>
        </form>

        <!-- ================================================================
             KOLOM KANAN: Panel alur dokumen
             ================================================================ -->
        <aside class="sf-side">

            <!-- Card: Alur dokumen -->
            <div class="sf-card sf-card--flow">
                <div class="sf-flow-head">
                    <div>
                        <h3 class="sf-flow-title">Alur dokumen</h3>
                        <p class="sf-flow-subtitle">
                            <?= $isDocTypeSelected
                                ? e($routeDescription)
                                : 'Pilih jenis dokumen untuk melihat alur verifikasi' ?>
                        </p>
                    </div>
                    <?php if (!$isDocTypeSelected): ?>
                        <span class="sf-flow-draft">Draft</span>
                    <?php endif; ?>
                </div>

                <div class="sf-flow-steps">
                    <?php if (!$isDocTypeSelected): ?>
                        <!-- State kosong: langkah placeholder -->
                        <?php foreach ($placeholderSteps as $i => $step):
                            $isLast = $i === count($placeholderSteps) - 1;
                        ?>
                            <div class="sf-flow-step">
                                <div class="sf-flow-axis">
                                    <?php if ($step['done']): ?>
                                        <div class="sf-flow-dot sf-flow-dot--done">
                                            <svg width="11" height="8" viewBox="0 0 11 8" fill="none">
                                                <path d="M1 4L4 7L10 1" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                                            </svg>
                                        </div>
                                    <?php else: ?>
                                        <div class="sf-flow-dot sf-flow-dot--numbered">
                                            <span class="sf-flow-dot-num"><?= $i + 1 ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!$isLast): ?>
                                        <div class="sf-flow-line"></div>
                                    <?php endif; ?>
                                </div>
                                <div class="sf-flow-body">
                                    <p class="sf-flow-label<?= $step['done'] ? '' : ' sf-flow-label--muted' ?>"><?= e($step['label']) ?></p>
                                    <p class="sf-flow-sub sf-flow-sub--muted"><?= e($step['sub']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <!-- State terisi: langkah sesuai jenis dokumen -->
                        <?php foreach ($routeSteps as $i => $step):
                            $isLast    = $i === count($routeSteps) - 1;
                            $stepType  = $step['type'] ?? 'pending';
                            $isDone    = $stepType === 'done';
                            $isCurrent = $stepType === 'current';
                            $isMuted   = !($isDone || $isCurrent);
                            $dotClass  = $isDone ? 'sf-flow-dot--done' : ($isCurrent ? 'sf-flow-dot--current' : '');
                        ?>
                            <div class="sf-flow-step">
                                <div class="sf-flow-axis">
                                    <div class="sf-flow-dot <?= $dotClass ?>">
                                        <?php if ($isDone): ?>
                                            <svg width="11" height="8" viewBox="0 0 11 8" fill="none">
                                                <path d="M1 4L4 7L10 1" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                                            </svg>
                                        <?php elseif ($isCurrent): ?>
                                            <div class="sf-flow-dot-core"></div>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!$isLast): ?>
                                        <div class="sf-flow-line<?= $isDone ? ' sf-flow-line--done' : '' ?>"></div>
                                    <?php endif; ?>
                                </div>

                                <div class="sf-flow-body sf-flow-body--split">
                                    <div>
                                        <p class="sf-flow-label<?= $isMuted ? ' sf-flow-label--pending' : '' ?>"><?= e($step['label']) ?></p>
                                        <p class="sf-flow-sub<?= $isMuted ? ' sf-flow-sub--pending' : '' ?>"><?= e($step['sub']) ?></p>
                                    </div>
                                    <?php if (!empty($step['badge'])): ?>
                                        <span class="sf-flow-badge<?= $step['badge'] === 'Tanda Tangan' ? ' sf-flow-badge--sign' : '' ?><?= $stepType === 'pending' ? ' sf-flow-badge--pending' : '' ?>">
                                            <?= e($step['badge']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($isDocTypeSelected): ?>
                <div class="sf-card">
                    <h3 class="sf-card-heading">Aturan template</h3>
                    <?php foreach ([
                        'Boleh diubah' => $selectedType['editable_rules'] ?? [],
                        'Jangan diubah' => $selectedType['restricted_rules'] ?? [],
                        'Format' => $selectedType['format_rules'] ?? [],
                    ] as $ruleTitle => $rules): ?>
                        <?php if (is_array($rules) && $rules !== []): ?>
                            <div style="margin-bottom: 12px;">
                                <p class="sf-card-name"><?= e($ruleTitle) ?></p>
                                <ul style="margin: 4px 0 0; padding-left: 20px; color: var(--text-secondary); font-size: 13px; line-height: 1.6;">
                                    <?php foreach ($rules as $rule): ?><li><?= e($rule) ?></li><?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if (
                        empty($selectedType['editable_rules'])
                        && empty($selectedType['restricted_rules'])
                        && empty($selectedType['format_rules'])
                        && $systemPlaceholders === []
                    ): ?>
                        <p class="sf-card-desc">Belum ada aturan atau penanda sistem yang dikonfigurasi untuk jenis dokumen ini.</p>
                    <?php endif; ?>
                    <?php if ($systemPlaceholders !== []): ?>
                        <p class="sf-card-name">Penanda sistem</p>
                        <p class="sf-card-desc"><?= e(implode(', ', $systemPlaceholders)) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Card: Pemeriksa pertama (jalur pejabat) -->
            <?php if ($isDocTypeSelected && $isPejabat && $assignedStaff): ?>
                <div class="sf-card sf-card-row">
                    <div class="sf-card-icon">
                        <svg width="20" height="10" viewBox="0 0 20 10" fill="none">
                            <path d="M10 1L18 5L10 9L2 5L10 1Z" fill="#0C7D9E"/>
                        </svg>
                    </div>
                    <div>
                        <p class="sf-card-name"><?= e($assignedStaff['name']) ?></p>
                        <p class="sf-card-desc">Pemeriksa pertama. Dokumen Anda otomatis diarahkan sesuai prodi.</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Card: Diteruskan ke dosen (jalur langsung) -->
            <?php if ($isDocTypeSelected && $isDirectDosen): ?>
                <div class="sf-card">
                    <p class="sf-card-heading">Diteruskan ke</p>
                    <div class="sf-card-row">
                        <div class="sf-card-icon">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                                <circle cx="8" cy="6" r="3" fill="#0C7D9E"/>
                                <path d="M2 14c0-3 2.7-5 6-5s6 2 6 5" stroke="#0C7D9E" stroke-width="1.5"/>
                            </svg>
                        </div>
                        <div>
                            <p class="sf-card-name sf-card-name--lg">Dosen tujuan Anda</p>
                            <p class="sf-card-desc sf-card-desc--lg">
                                Dokumen tidak melalui pemeriksaan TU. Dosen dapat mengalihkannya ke TU bila diperlukan.
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Callout info -->
            <div class="sf-callout">
                <div class="sf-callout-icon">
                    <svg width="17" height="17" viewBox="0 0 17 17" fill="none">
                        <circle cx="8.5" cy="8.5" r="7.5" stroke="#0C7D9E" stroke-width="1.3"/>
                        <path d="M8.5 7V11.5M8.5 5.5V6" stroke="#0C7D9E" stroke-width="1.3" stroke-linecap="round"/>
                    </svg>
                </div>
                <?php if ($isDocTypeSelected): ?>
                    <p class="sf-callout-text sf-callout-text--dark">
                        Nomor dokumen dan tanda tangan diisi otomatis oleh sistem lewat penanda di template.
                        Jangan menghapus atau mengubah penanda
                        <code class="sf-callout-code">{{ ... }}</code>
                    </p>
                <?php else: ?>
                    <p class="sf-callout-text">
                        Pilih jenis dokumen terlebih dahulu untuk mengetahui instansi/pejabat pemeriksa
                        dan estimasi waktu proses verifikasi.
                    </p>
                <?php endif; ?>
            </div>
        </aside>

    </div><!-- end .sf-layout -->
</div>

<!-- File upload JS -->
<script src="<?= asset('js/file-upload.js') ?>"></script>
<script>
// Muat ulang halaman dengan query ?type=xxx saat jenis dokumen berubah
function handleDocTypeChange(select) {
    const base = '<?= base_url('/submissions/create') ?>';
    window.location.href = select.value ? base + '?type=' + encodeURIComponent(select.value) : base;
}

// Combobox: ketik untuk mencari atau pilih dari daftar. <select> asli tetap dipakai untuk submit form.
(function () {
    function initCombo(root) {
        var select = root.querySelector('select');
        var input  = root.querySelector('.sf-combo-input');
        var list   = root.querySelector('.sf-combo-list');
        if (!select || !input || !list) return;

        var items = Array.prototype.slice.call(select.options)
            .filter(function (o) { return o.value !== ''; })
            .map(function (o) {
                var li = document.createElement('li');
                li.className = 'sf-combo-item';
                li.setAttribute('role', 'option');
                li.dataset.value = o.value;
                li.textContent = o.text.trim();
                list.appendChild(li);
                return li;
            });

        var empty = document.createElement('li');
        empty.className = 'sf-combo-empty';
        empty.textContent = 'Tidak ada hasil yang cocok';
        empty.hidden = true;
        list.appendChild(empty);

        var activeIndex = -1;

        function selectedLabel() {
            var opt = select.options[select.selectedIndex];
            return opt && opt.value !== '' ? opt.text.trim() : '';
        }

        function visibleItems() {
            return items.filter(function (li) { return !li.hidden; });
        }

        function setActive(index) {
            var visible = visibleItems();
            items.forEach(function (li) { li.classList.remove('is-active'); });
            if (!visible.length) { activeIndex = -1; return; }
            activeIndex = (index + visible.length) % visible.length;
            visible[activeIndex].classList.add('is-active');
            visible[activeIndex].scrollIntoView({ block: 'nearest' });
        }

        function filter(query) {
            var q = query.trim().toLowerCase();
            var count = 0;
            items.forEach(function (li) {
                var match = !q || li.textContent.toLowerCase().indexOf(q) !== -1;
                li.hidden = !match;
                if (match) count++;
            });
            empty.hidden = count > 0;
            items.forEach(function (li) { li.classList.remove('is-active'); });
            activeIndex = -1;
            if (q && count) setActive(0);
        }

        function openList() {
            items.forEach(function (li) {
                li.classList.toggle('is-selected', li.dataset.value === select.value);
            });
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            root.classList.add('is-open');
        }

        function closeList() {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            root.classList.remove('is-open');
            input.value = selectedLabel();
            filter('');
        }

        function choose(li) {
            var changed = select.value !== li.dataset.value;
            select.value = li.dataset.value;
            closeList();
            if (changed) select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        input.value = selectedLabel();

        input.addEventListener('focus', function () {
            filter('');
            openList();
            input.select();
        });
        input.addEventListener('click', function () {
            if (list.hidden) { filter(''); openList(); }
        });
        input.addEventListener('input', function () {
            filter(input.value);
            openList();
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (list.hidden) openList();
                if (e.key === 'ArrowDown') setActive(activeIndex + 1);
                else setActive(activeIndex < 0 ? -1 : activeIndex - 1);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                var visible = visibleItems();
                var target = visible[activeIndex] || (visible.length === 1 ? visible[0] : null);
                if (target) choose(target);
            } else if (e.key === 'Escape') {
                closeList();
            }
        });
        input.addEventListener('blur', closeList);

        // mousedown (bukan click) supaya input tidak kehilangan fokus sebelum item terpilih
        list.addEventListener('mousedown', function (e) {
            e.preventDefault();
            var li = e.target.closest('.sf-combo-item');
            if (li) choose(li);
        });
    }

    document.querySelectorAll('[data-combo]').forEach(initCombo);
})();
</script>
