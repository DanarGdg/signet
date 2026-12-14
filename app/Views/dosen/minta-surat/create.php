<?php
/**
 * View Form Pembuatan Permintaan Surat Dosen (Figma #524:1272 & #525:1705)
 *
 * Variables:
 * - $title: string
 * - $user: array user data
 * - $documentTypes: array list jenis dokumen aktif dari master database
 * - $reapply: array|null data permintaan lama saat mengajukan ulang
 */
$reapply = $reapply ?? null;
$oldInput = is_array($oldInput ?? null) ? $oldInput : [];
$validationErrors = is_array($validationErrors ?? null) ? $validationErrors : [];
$fieldError = static fn(string $key): ?string => (isset($validationErrors[$key]) && is_string($validationErrors[$key]) && trim($validationErrors[$key]) !== '')
    ? trim($validationErrors[$key])
    : null;
$resolveOld = static function (string $key, mixed $default = '') use ($oldInput): mixed {
    return array_key_exists($key, $oldInput) ? $oldInput[$key] : old($key, $default);
};
$documentTypes = $documentTypes ?? [];
$documentTypesByJurusan = $documentTypesByJurusan ?? [];
$activeJurusanId = isset($activeJurusanId) ? (int) $activeJurusanId : 0;
$unitHandlers = $unitHandlers ?? ['jurusan' => null, 'prodis' => [], 'jurusans' => []];
$homebaseJurusan = $unitHandlers['jurusan'] ?? null;
$homebaseProdis = $unitHandlers['prodis'] ?? [];
$jurusanGroups = $unitHandlers['jurusans'] ?? [];
if (empty($jurusanGroups) && ($homebaseJurusan !== null || !empty($homebaseProdis))) {
    $jurusanGroups = [[
        'jurusan'    => $homebaseJurusan,
        'prodis'     => $homebaseProdis,
        'is_primary' => true,
    ]];
}

$prefillTargetUnitIdRaw = (string) $resolveOld('target_academic_unit_id', is_array($reapply) ? (string) ($reapply['target_academic_unit_id'] ?? '') : '');
$prefillTargetUnitId = ($prefillTargetUnitIdRaw !== '' && ctype_digit($prefillTargetUnitIdRaw)) ? (int) $prefillTargetUnitIdRaw : 0;
$prefillDirectedToInput = (string) $resolveOld('directed_to', is_array($reapply) ? (string) ($reapply['directed_to'] ?? '') : '');

$activeGroupIndex = 0;
if ($activeJurusanId > 0) {
    foreach ($jurusanGroups as $idx => $grp) {
        if ((int) ($grp['jurusan']['id'] ?? 0) === $activeJurusanId) {
            $activeGroupIndex = $idx;
            break;
        }
    }
}
if ($prefillTargetUnitId > 0) {
    foreach ($jurusanGroups as $idx => $grp) {
        if ((int) ($grp['jurusan']['id'] ?? 0) === $prefillTargetUnitId) {
            $activeGroupIndex = $idx;
            break;
        }
        foreach ($grp['prodis'] ?? [] as $p) {
            if ((int) ($p['id'] ?? 0) === $prefillTargetUnitId) {
                $activeGroupIndex = $idx;
                break 2;
            }
        }
    }
} elseif ($prefillDirectedToInput !== '') {
    foreach ($jurusanGroups as $idx => $grp) {
        $gName = (string) ($grp['jurusan']['name'] ?? '');
        if ($gName !== '' && str_contains($prefillDirectedToInput, $gName)) {
            $activeGroupIndex = $idx;
            break;
        }
        foreach ($grp['prodis'] ?? [] as $p) {
            $pName = (string) ($p['name'] ?? '');
            if ($pName !== '' && str_contains($prefillDirectedToInput, $pName)) {
                $activeGroupIndex = $idx;
                break 2;
            }
        }
    }
}

$activeGroup = $jurusanGroups[$activeGroupIndex] ?? ['jurusan' => $homebaseJurusan, 'prodis' => $homebaseProdis, 'is_primary' => true];
$activeJurusan = $activeGroup['jurusan'] ?? $homebaseJurusan;
$activeProdis = $activeGroup['prodis'] ?? $homebaseProdis;

$jurusanId = (int) ($activeJurusan['id'] ?? 0);
$jurusanName = (string) ($activeJurusan['name'] ?? '');
$jurusanCode = (string) ($activeJurusan['code'] ?? '');
$jurusanDirectedTarget = $jurusanName !== '' ? ('Admin Jurusan ' . strip_unit_prefix($jurusanName)) : 'Admin Jurusan';

$firstProdi = !empty($activeProdis) ? $activeProdis[0] : null;
$firstProdiId = (int) ($firstProdi['id'] ?? 0);
$firstProdiName = (string) ($firstProdi['name'] ?? '');
$firstProdiDirectedTarget = $firstProdiName !== '' ? ('Admin Prodi ' . $firstProdiName) : 'Admin Prodi';

$reapplyIsLainnya = is_array($reapply) && (
    strcasecmp((string) ($reapply['document_type_category'] ?? ''), 'Lainnya') === 0
    || (string) ($reapply['document_type_code'] ?? '') === \App\Models\DocumentType::CODE_LAINNYA
);
$prefillDocTypeId = (string) $resolveOld('document_type_id', $reapplyIsLainnya ? 'lainnya' : (is_array($reapply) ? (string) ($reapply['document_type_id'] ?? '') : ''));
if ($prefillDocTypeId !== '' && $prefillDocTypeId !== 'lainnya') {
    $availableDocTypeIds = array_map(
        static fn(array $dt): string => (string) ($dt['id'] ?? ''),
        $documentTypes
    );
    if (!in_array($prefillDocTypeId, $availableDocTypeIds, true)) {
        $prefillDocTypeId = '';
    }
}
$prefillIsCustom = $prefillDocTypeId === 'lainnya';
$prefillCustomName = (string) $resolveOld('nama_surat_kustom', $reapplyIsLainnya ? (string) ($reapply['title'] ?? '') : '');
$prefillRecipient = (string) $resolveOld('target_recipient', is_array($reapply) ? (string) ($reapply['target_recipient'] ?? '') : '');
$prefillPurpose = (string) $resolveOld('purpose', is_array($reapply) ? (string) ($reapply['purpose'] ?? '') : '');
$prefillNeededByRaw = (string) $resolveOld('needed_by', is_array($reapply) && !empty($reapply['needed_by']) ? date('Y-m-d', strtotime((string) $reapply['needed_by'])) : '');
$prefillNeededBy = ($prefillNeededByRaw !== '' && strtotime($prefillNeededByRaw) >= strtotime(date('Y-m-d'))) ? $prefillNeededByRaw : '';

$defaultDirected = $firstProdi !== null ? $firstProdiDirectedTarget : $jurusanDirectedTarget;
$defaultTargetUnitId = $firstProdiId > 0 ? $firstProdiId : $jurusanId;
$prefillDirectedTo = $prefillDirectedToInput !== '' ? $prefillDirectedToInput : $defaultDirected;
$prefillUnitRadio = str_contains(strtolower($prefillDirectedTo), 'jurusan') ? 'jurusan' : ($firstProdi !== null ? 'prodi' : 'jurusan');
if ($prefillTargetUnitId <= 0) {
    if ($prefillUnitRadio === 'jurusan') {
        $prefillTargetUnitId = $jurusanId;
    } else {
        $matchedProdiId = 0;
        if ($prefillDirectedToInput !== '') {
            foreach ($activeProdis as $p) {
                $pName = (string) ($p['name'] ?? '');
                $pCode = (string) ($p['code'] ?? '');
                if (
                    strcasecmp($prefillDirectedToInput, 'Admin Prodi ' . $pName) === 0
                    || strcasecmp($prefillDirectedToInput, 'Staff TU Prodi ' . $pName) === 0
                    || ($pCode !== '' && strcasecmp($prefillDirectedToInput, 'Admin Prodi ' . $pCode) === 0)
                ) {
                    $matchedProdiId = (int) ($p['id'] ?? 0);
                    break;
                }
            }
            if ($matchedProdiId <= 0) {
                foreach ($activeProdis as $p) {
                    $pName = (string) ($p['name'] ?? '');
                    $pCode = (string) ($p['code'] ?? '');
                    if (($pName !== '' && str_contains($prefillDirectedToInput, $pName)) || ($pCode !== '' && str_contains($prefillDirectedToInput, $pCode))) {
                        $matchedProdiId = (int) ($p['id'] ?? 0);
                        break;
                    }
                }
            }
        }
        $prefillTargetUnitId = $matchedProdiId > 0 ? $matchedProdiId : $defaultTargetUnitId;
    }
}
$prefillNote = (string) $resolveOld('requester_note', is_array($reapply) ? (string) ($reapply['requester_note'] ?? '') : '');
?>
<div class="buat-permintaan-container">

    <!-- 1. Header Page (Figma #524:1466 & #525:2026) -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
        <div style="display: flex; flex-direction: column; gap: 4px;">
            <h1 style="font-family: 'DM Sans', sans-serif; font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0; letter-spacing: -0.01em; line-height: 1.2;">
                Buat permintaan surat
            </h1>
            <p style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82; margin: 4px 0 0 0;">
                Isi data yang dibutuhkan Staff TU agar surat dapat dibuat tanpa bertanya ulang.
            </p>
            <div style="width: 60px; height: 2px; background-color: #FFCC00; margin-top: 8px;"></div>
        </div>
    </div>

    <!-- 2. Form Grid: Kolom Kiri (Form) + Kolom Kanan (Informasi Bantuan) (Figma #524:1477) -->
    <div style="display: flex; gap: 24px; align-items: flex-start; flex-wrap: wrap;">
        
        <!-- KOLOM KIRI: FORM UTAMA (Figma #524:1478, width: 690px) -->
        <div class="minta-surat-form-col">
            <form action="<?= base_url('/dosen/minta-surat/store') ?>" method="POST" enctype="multipart/form-data" id="form-buat-permintaan" style="display: flex; flex-direction: column; gap: 24px; margin: 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="directed_to" id="input-directed-to" value="<?= e($prefillDirectedTo) ?>">
                <input type="hidden" name="target_academic_unit_id" id="input-target-academic-unit-id" value="<?= e((string) $prefillTargetUnitId) ?>">

                <?php if ($validationErrors !== []): ?>
                    <div id="top-error-banner" role="alert" style="background: #FEF2F2; border: 1px solid #F87171; border-radius: 8px; padding: 12px 16px; color: #991B1B; font-family: 'DM Sans', sans-serif; font-size: 14px; display: flex; flex-direction: column; gap: 6px;">
                        <strong>Mohon periksa kembali isian formulir Anda:</strong>
                        <ul style="margin: 0; padding-left: 18px; display: flex; flex-direction: column; gap: 2px;">
                            <?php foreach ($validationErrors as $errMsg): ?>
                                <?php if (is_string($errMsg) && trim($errMsg) !== ''): ?>
                                    <li><?= e($errMsg) ?></li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- BAGIAN 1: Surat yang Diminta (Figma #524:1480) -->
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Section Header -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background-color: #0C7D9E; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; flex-shrink: 0;">
                            1
                        </div>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Surat yang Diminta
                        </h2>
                    </div>

                    <!-- Dropdown Jenis Surat (Figma #524:1485) -->
                    <?php $docTypeErr = $fieldError('document_type_id'); ?>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label for="select-jenis-surat" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Jenis Surat <span style="color: #F43F5E;">*</span>
                        </label>
                        <div style="position: relative;">
                            <select name="document_type_id" id="select-jenis-surat" required class="<?= $docTypeErr !== null ? 'is-invalid-input' : '' ?>"
                                    style="width: 100%; padding: 12px 36px 12px 16px; border: 1px solid <?= $docTypeErr !== null ? '#DC2626' : '#DDE3EC' ?>; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none; appearance: none; -webkit-appearance: none; cursor: pointer; transition: border-color 0.2s ease;">
                                <option value="" disabled <?= $prefillDocTypeId === '' ? 'selected' : '' ?>>Pilih jenis surat...</option>
                                <?php foreach ($documentTypes as $dt): ?>
                                    <option value="<?= e((string) $dt['id']) ?>" data-name="<?= e($dt['name']) ?>"<?= ($prefillDocTypeId === (string) $dt['id']) ? ' selected' : '' ?>>
                                        <?= e($dt['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                                <option value="lainnya"<?= $prefillDocTypeId === 'lainnya' ? ' selected' : '' ?>>Lainnya (Tulis Sendiri)</option>
                            </select>
                            <svg width="12" height="8" viewBox="0 0 12 8" fill="none" xmlns="http://www.w3.org/2000/svg" style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); pointer-events: none;">
                                <path d="M1 1.5L6 6.5L11 1.5" stroke="#64748B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <?php if ($docTypeErr !== null): ?>
                            <span class="server-error-feedback" style="color: #DC2626; font-size: 12px; font-family: 'DM Sans', sans-serif; display: block;"><?= e($docTypeErr) ?></span>
                        <?php endif; ?>
                        <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #6F787E;">
                            Pilih dari daftar atau Lainnya untuk menulis sendiri.
                        </span>
                    </div>

                    <!-- Input Dinamis Nama Surat Kustom (Muncul Saat Opsi 'Lainnya' Dipilih, Figma #525:2057) -->
                    <?php $customNameErr = $fieldError('nama_surat_kustom'); ?>
                    <div id="container-nama-surat-kustom" style="display: <?= ($prefillIsCustom || $customNameErr !== null) ? 'flex' : 'none' ?>; flex-direction: column; gap: 8px; margin-top: 4px;">
                        <label for="input-nama-surat-kustom" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Nama Surat <span style="color: #F43F5E;">*</span>
                        </label>
                        <input type="text" name="nama_surat_kustom" id="input-nama-surat-kustom" value="<?= e($prefillCustomName) ?>" placeholder="Contoh: Surat Pengantar Magang" class="<?= $customNameErr !== null ? 'is-invalid-input' : '' ?>"
                               style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid <?= $customNameErr !== null ? '#DC2626' : '#DDE3EC' ?>; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none;">
                        <?php if ($customNameErr !== null): ?>
                            <span class="server-error-feedback" style="color: #DC2626; font-size: 12px; font-family: 'DM Sans', sans-serif; display: block;"><?= e($customNameErr) ?></span>
                        <?php endif; ?>
                        
                        <!-- Info Alert Box (Figma #525:2064) -->
                        <div style="background: #E6F4F8; border: 1px solid #BAE6FD; border-radius: 8px; padding: 12px 16px; display: flex; align-items: center; gap: 10px; margin-top: 4px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="16" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            </svg>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #064559; line-height: 1.4;">
                                Staff TU akan menentukan format dan alur penandatanganan.
                            </span>
                        </div>
                    </div>

                    <!-- Input Ditujukan Kepada (Opsional) -->
                    <?php $recipientErr = $fieldError('target_recipient'); ?>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label for="input-target-recipient" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Ditujukan Kepada <span style="font-weight: 400; color: #64748B;">(Opsional)</span>
                        </label>
                        <input type="text" name="target_recipient" id="input-target-recipient" value="<?= e($prefillRecipient) ?>" placeholder="Contoh: PT Telekomunikasi Indonesia / Panitia ICETAS 2026" class="<?= $recipientErr !== null ? 'is-invalid-input' : '' ?>"
                               style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid <?= $recipientErr !== null ? '#DC2626' : '#DDE3EC' ?>; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none; transition: border-color 0.2s ease;">
                        <?php if ($recipientErr !== null): ?>
                            <span class="server-error-feedback" style="color: #DC2626; font-size: 12px; font-family: 'DM Sans', sans-serif; display: block;"><?= e($recipientErr) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Input Perihal / Keperluan (Figma #524:1503) -->
                    <?php $purposeErr = $fieldError('purpose'); ?>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label for="textarea-purpose" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Perihal / Keperluan <span style="color: #F43F5E;">*</span>
                        </label>
                        <textarea name="purpose" id="textarea-purpose" required rows="3" placeholder="Contoh: Pengantar observasi penelitian dosen untuk 20 SMK mitra." class="<?= $purposeErr !== null ? 'is-invalid-input' : '' ?>"
                                  style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid <?= $purposeErr !== null ? '#DC2626' : '#DDE3EC' ?>; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none; resize: vertical; line-height: 1.4; transition: border-color 0.2s ease;"><?= e($prefillPurpose) ?></textarea>
                        <?php if ($purposeErr !== null): ?>
                            <span class="server-error-feedback" style="color: #DC2626; font-size: 12px; font-family: 'DM Sans', sans-serif; display: block;"><?= e($purposeErr) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="height: 1px; background: #F1F5F9;"></div>

                <!-- BAGIAN 2: Waktu (Figma #524:1510) -->
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Section Header -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background-color: #0C7D9E; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; flex-shrink: 0;">
                            2
                        </div>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Waktu
                        </h2>
                    </div>

                    <!-- Batas Waktu Dibutuhkan -->
                    <?php $neededByErr = $fieldError('needed_by'); ?>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label for="input-needed-by" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Dibutuhkan Paling Lambat <span style="color: #F43F5E;">*</span>
                        </label>
                        <input type="date" name="needed_by" id="input-needed-by" value="<?= e($prefillNeededBy) ?>" min="<?= date('Y-m-d') ?>" required class="<?= $neededByErr !== null ? 'is-invalid-input' : '' ?>"
                               style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid <?= $neededByErr !== null ? '#DC2626' : '#DDE3EC' ?>; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none;">
                        <?php if ($neededByErr !== null): ?>
                            <span class="server-error-feedback" style="color: #DC2626; font-size: 12px; font-family: 'DM Sans', sans-serif; display: block;"><?= e($neededByErr) ?></span>
                        <?php endif; ?>
                    </div>
                    <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #6F787E;">
                        Surat memerlukan waktu pemeriksaan dan tanda tangan.
                    </span>
                </div>

                <div style="height: 1px; background: #F1F5F9;"></div>

                <!-- BAGIAN 3: Penanganan (Figma #524:1535) -->
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Section Header -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background-color: #0C7D9E; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; flex-shrink: 0;">
                            3
                        </div>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Penanganan
                        </h2>
                    </div>

                    <!-- Pilihan Jurusan Afiliasi (tampil jika dosen memiliki > 1 jurusan afiliasi) -->
                    <?php if (count($jurusanGroups) > 1): ?>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label for="select-jurusan-affiliation" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Jurusan Tujuan <span style="color: #F43F5E;">*</span>
                        </label>
                        <div style="position: relative;">
                            <select id="select-jurusan-affiliation" onchange="onJurusanAffiliationChange(this.value)"
                                    style="width: 100%; padding: 12px 36px 12px 16px; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none; appearance: none; -webkit-appearance: none; cursor: pointer;">
                                <?php foreach ($jurusanGroups as $grp): ?>
                                    <?php
                                    $gJurusan = $grp['jurusan'] ?? null;
                                    if (!$gJurusan) {
                                        continue;
                                    }
                                    $gId = (int) ($gJurusan['id'] ?? 0);
                                    $gLabel = (string) ($gJurusan['name'] ?? '') . (!empty($gJurusan['code']) ? ' (' . $gJurusan['code'] . ')' : '');
                                    $gBadge = !empty($grp['is_primary']) ? ' — Homebase' : ' — Afiliasi';
                                    ?>
                                    <option value="<?= e((string) $gId) ?>" <?= $gId === $jurusanId ? 'selected' : '' ?>>
                                        <?= e($gLabel . $gBadge) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <svg width="12" height="8" viewBox="0 0 12 8" fill="none" xmlns="http://www.w3.org/2000/svg" style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); pointer-events: none;">
                                <path d="M1 1.5L6 6.5L11 1.5" stroke="#64748B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <span style="font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 400; color: #6F787E;">
                            Pilih jurusan atau program studi di bawahnya yang menangani surat ini.
                        </span>
                    </div>
                    <?php endif; ?>

                    <!-- 2 Radio Box Cards: Staff TU Program Studi vs Staff TU Jurusan (Figma #524:1541) -->
                    <div id="unit-handler-cards" style="display: flex; gap: 12px; align-items: stretch; flex-wrap: wrap;">
                        <!-- Card 1: Staff TU Program Studi -->
                        <div id="card-admin-prodi" onclick="selectUnitHandler('prodi')" 
                             style="flex: 1 1 240px; padding: 16px; border: <?= $prefillUnitRadio === 'prodi' ? '2px solid #0C7D9E' : '1px solid #E2E8F0' ?>; background: <?= $prefillUnitRadio === 'prodi' ? '#F0F9FB' : '#FFFFFF' ?>; border-radius: 4px; cursor: pointer; display: flex; flex-direction: column; gap: 12px; transition: all 0.2s ease;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #CCFBF1; display: flex; align-items: center; justify-content: center;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0D9488" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                </div>
                                <div id="radio-indicator-prodi" style="width: 16px; height: 16px; border-radius: 9999px; background: #FFFFFF; border: <?= $prefillUnitRadio === 'prodi' ? '4px solid #0C7D9E' : '1px solid #CBD5E1' ?>; box-sizing: border-box;"></div>
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0F172A;">
                                    Staff TU Program Studi
                                </span>
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #64748B;">
                                    <?= count($jurusanGroups) > 1 ? 'Surat di lingkup Program Studi pada jurusan terpilih.' : 'Surat di lingkup Program Studi homebase Anda.' ?>
                                </span>
                            </div>
                            <div id="container-select-prodi-target" style="margin-top: 4px; <?= empty($activeProdis) ? 'display:none;' : '' ?>" onclick="event.stopPropagation();">
                                <label for="select-prodi-target" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 12px; font-weight: 600; color: #475569; display: block; margin-bottom: 4px;">
                                    Pilih Program Studi:
                                </label>
                                <select id="select-prodi-target" onchange="onProdiUnitChange(this.value)" 
                                        style="width: 100%; padding: 8px 12px; border: 1px solid #CBD5E1; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 13px; color: #0F172A; background: #FFFFFF; outline: none; cursor: pointer;">
                                    <?php foreach ($activeProdis as $p): ?>
                                        <?php 
                                        $val = 'Admin Prodi ' . $p['name'];
                                        $isSelected = ($prefillTargetUnitId > 0 && (int) $p['id'] === $prefillTargetUnitId) || ($prefillTargetUnitId === 0 && $prefillDirectedTo === $val);
                                        ?>
                                        <option value="<?= e($val) ?>" data-unit-id="<?= e((string) $p['id']) ?>" data-name="<?= e($p['name']) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                            <?= e($p['name']) ?> (<?= e($p['code'] ?? 'Prodi') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Card 2: Staff TU Jurusan -->
                        <div id="card-admin-jurusan" onclick="selectUnitHandler('jurusan')" 
                             style="flex: 1 1 240px; padding: 16px; border: <?= $prefillUnitRadio === 'jurusan' ? '2px solid #0C7D9E' : '1px solid #E2E8F0' ?>; background: <?= $prefillUnitRadio === 'jurusan' ? '#F0F9FB' : '#FFFFFF' ?>; border-radius: 4px; cursor: pointer; display: flex; flex-direction: column; gap: 12px; transition: all 0.2s ease;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #F1F5F9; display: flex; align-items: center; justify-content: center;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect>
                                        <path d="M9 22v-4h6v4"></path>
                                        <path d="M8 6h.01"></path>
                                        <path d="M16 6h.01"></path>
                                        <path d="M12 6h.01"></path>
                                        <path d="M12 10h.01"></path>
                                        <path d="M12 14h.01"></path>
                                        <path d="M16 10h.01"></path>
                                        <path d="M16 14h.01"></path>
                                        <path d="M8 10h.01"></path>
                                        <path d="M8 14h.01"></path>
                                    </svg>
                                </div>
                                <div id="radio-indicator-jurusan" style="width: 16px; height: 16px; border-radius: 9999px; background: #FFFFFF; border: <?= $prefillUnitRadio === 'jurusan' ? '4px solid #0C7D9E' : '1px solid #CBD5E1' ?>; box-sizing: border-box;"></div>
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0F172A;">
                                    Staff TU Jurusan
                                </span>
                                <span id="label-jurusan-subtitle" style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #64748B;">
                                    <?= e($jurusanName !== '' ? ($jurusanName . ($jurusanCode !== '' ? ' (' . $jurusanCode . ')' : '')) : 'Unit Jurusan') ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php
                    $unitTargetErrors = array_values(array_filter([
                        $fieldError('directed_to'),
                        $fieldError('target_academic_unit_id'),
                    ]));
                    ?>
                    <div id="unit-target-error" style="display: <?= $unitTargetErrors !== [] ? 'flex' : 'none' ?>; flex-direction: column; gap: 4px; padding: 10px 14px; background: #FEF2F2; border: 1px solid #FECACA; border-radius: 6px; color: #DC2626; font-family: 'DM Sans', sans-serif; font-size: 13px;">
                        <?php foreach ($unitTargetErrors as $uErr): ?>
                            <span><?= e($uErr) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="height: 1px; background: #F1F5F9;"></div>

                <!-- BAGIAN 4: Lampiran (Figma #524:1576) -->
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Section Header -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background-color: #0C7D9E; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; flex-shrink: 0;">
                            4
                        </div>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Lampiran
                        </h2>
                    </div>

                    <!-- Dropzone (Figma #524:1582) -->
                    <?php $attachmentsErr = $fieldError('attachments'); ?>
                    <div id="dropzone-box" onclick="document.getElementById('file-input-attachments').click()" class="<?= $attachmentsErr !== null ? 'is-invalid-input' : '' ?>"
                         style="background: #F5FAFC; border: 2px dashed <?= $attachmentsErr !== null ? '#DC2626' : '#9DD3E3' ?>; border-radius: 12px; padding: 32px 20px; min-height: 189px; box-sizing: border-box; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 20px; cursor: pointer; transition: all 0.2s ease;">
                        
                        <!-- Authentic Cloud Upload Icon (Figma #524:1585) -->
                        <div style="display: flex; align-items: center; justify-content: center;">
                            <svg width="77" height="56" viewBox="0 0 77 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M19.25 56C13.9417 56 9.40625 54.1625 5.64375 50.4875C1.88125 46.8125 0 42.3208 0 37.0125C0 32.4625 1.37083 28.4083 4.1125 24.85C6.85417 21.2917 10.4417 19.0167 14.875 18.025C16.3333 12.6583 19.25 8.3125 23.625 4.9875C28 1.6625 32.9583 0 38.5 0C45.325 0 51.1146 2.37708 55.8687 7.13125C60.6229 11.8854 63 17.675 63 24.5C67.025 24.9667 70.3646 26.7021 73.0188 29.7062C75.6729 32.7104 77 36.225 77 40.25C77 44.625 75.4688 48.3438 72.4062 51.4062C69.3438 54.4688 65.625 56 61.25 56H42C40.075 56 38.4271 55.3146 37.0563 53.9437C35.6854 52.5729 35 50.925 35 49V30.975L29.4 36.4L24.5 31.5L38.5 17.5L52.5 31.5L47.6 36.4L42 30.975V49H61.25C63.7 49 65.7708 48.1542 67.4625 46.4625C69.1542 44.7708 70 42.7 70 40.25C70 37.8 69.1542 35.7292 67.4625 34.0375C65.7708 32.3458 63.7 31.5 61.25 31.5H56V24.5C56 19.6583 54.2938 15.5312 50.8812 12.1188C47.4688 8.70625 43.3417 7 38.5 7C33.6583 7 29.5312 8.70625 26.1187 12.1188C22.7062 15.5312 21 19.6583 21 24.5H19.25C15.8667 24.5 12.9792 25.6958 10.5875 28.0875C8.19583 30.4792 7 33.3667 7 36.75C7 40.1333 8.19583 43.0208 10.5875 45.4125C12.9792 47.8042 15.8667 49 19.25 49H28V56H19.25Z" fill="#0C7D9E"/>
                            </svg>
                        </div>

                        <div style="display: flex; flex-direction: column; align-items: center; gap: 6px; text-align: center;">
                            <div style="display: flex; align-items: center; justify-content: center; gap: 4px; flex-wrap: wrap;">
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 500; color: #0B1F3A; line-height: 21px;">
                                    Tarik & lepas berkas PDF, Word, atau Excel di sini, atau
                                </span>
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0C7D9E; line-height: 21px; text-decoration: underline;">
                                    Pilih Berkas
                                </span>
                            </div>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 400; color: #5B6B82; line-height: 18px;">
                                PDF, Word, atau Excel, maksimal 10 MB per berkas, hingga 5 berkas.
                            </span>
                        </div>
                        <input type="file" name="attachments[]" id="file-input-attachments" multiple accept=".pdf,.doc,.docx,.xls,.xlsx" style="display: none;" onchange="handleFileSelect(this)">
                    </div>

                    <!-- Notifikasi Peringatan Validasi Klien & Server (Maks 10MB, Format, Maks 5 Berkas, MIME) -->
                    <div id="dropzone-error-container" style="display: <?= $attachmentsErr !== null ? 'flex' : 'none' ?>; padding: 12px 16px; background: #FEF2F2; border: 1px solid #FECACA; border-radius: 6px; color: #DC2626; font-family: 'DM Sans', sans-serif; font-size: 13px; align-items: center; gap: 10px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <span id="dropzone-error-message" style="flex: 1;"><?= $attachmentsErr !== null ? e($attachmentsErr) : '' ?></span>
                        <button type="button" onclick="this.parentElement.style.display='none'" style="background: none; border: none; font-size: 18px; color: #DC2626; cursor: pointer; padding: 0 4px;">&times;</button>
                    </div>

                    <!-- Daftar Berkas Terpilih (Figma #524:1591 & #524:1603) -->
                    <div id="file-preview-list" style="display: flex; flex-direction: column; gap: 8px;"></div>
                </div>

                <div style="height: 1px; background: #F1F5F9;"></div>

                <!-- BAGIAN 5: Catatan (Opsional) (Figma #524:1615) -->
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Section Header -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background-color: #0C7D9E; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; flex-shrink: 0;">
                            5
                        </div>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Catatan <span style="font-weight: 400; color: #64748B;">(Opsional)</span>
                        </h2>
                    </div>

                    <textarea name="requester_note" id="textarea-requester-note" rows="3" placeholder="Contoh: surat atas nama jurusan, daftar peserta menyusul." 
                              style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none; resize: vertical; line-height: 1.4;"><?= e($prefillNote) ?></textarea>
                </div>

            </form>
        </div>

        <!-- KOLOM KANAN: INFORMASI BANTUAN (Figma #524:1623, width: 340px) -->
        <div class="minta-surat-help-col">
            
            <!-- CARD A: Alur Permintaan (Figma #530:3720) -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column; gap: 20px;">
                <h3 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 700; color: #064559; margin: 0;">
                    Alur Permintaan
                </h3>

                <!-- Vertical Steps -->
                <div style="display: flex; flex-direction: column; width: 100%;">
                    
                    <!-- Step 1: Diajukan -->
                    <div style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <div style="width: 40px; height: 40px; border-radius: 9999px; background: #FFFFFF; border: 2px solid #0C7D9E; display: flex; align-items: center; justify-content: center; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; color: #0C7D9E; flex-shrink: 0;">
                                1
                            </div>
                            <div style="width: 2px; height: 50px; background: #DDE3EC;"></div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 4px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A;">
                                Diajukan
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82;">
                                <?= e(($user['name'] ?? '') !== '' ? $user['name'] : 'Dosen') ?> - (Anda)
                            </span>
                        </div>
                    </div>

                    <!-- Step 2: Diperiksa TU -->
                    <div style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <div style="width: 40px; height: 40px; border-radius: 9999px; background: #FFFFFF; border: 2px solid #DDE3EC; display: flex; align-items: center; justify-content: center; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; color: #94A3B8; flex-shrink: 0;">
                                2
                            </div>
                            <div style="width: 2px; height: 50px; background: #DDE3EC;"></div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 4px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A;">
                                Diperiksa TU
                            </span>
                            <span id="label-alur-admin" style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82;">
                                <?= e($prefillDirectedTo ?: 'Staff TU') ?>
                            </span>
                        </div>
                    </div>

                    <!-- Step 3: Surat Diajukan -->
                    <div style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <div style="width: 40px; height: 40px; border-radius: 9999px; background: #FFFFFF; border: 2px solid #DDE3EC; display: flex; align-items: center; justify-content: center; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; color: #94A3B8; flex-shrink: 0;">
                                3
                            </div>
                            <div style="width: 2px; height: 50px; background: #DDE3EC;"></div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 4px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A;">
                                Surat Diajukan
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82;">
                                Ditandatangani pejabat bila diperlukan
                            </span>
                        </div>
                    </div>

                    <!-- Step 4: Terkirim ke Anda -->
                    <div style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <div style="width: 40px; height: 40px; border-radius: 9999px; background: #FFFFFF; border: 2px solid #CBD5E1; display: flex; align-items: center; justify-content: center; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; color: #94A3B8; flex-shrink: 0;">
                                4
                            </div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 4px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A;">
                                Terkirim ke Anda
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82;">
                                Dokumen dapat diunduh.
                            </span>
                        </div>
                    </div>

                </div>
            </div>

        </div>

    </div>

</div>

<!-- 3. STICKY BOTTOM ACTION FOOTER BAR (Figma #524:1689 & #525:2010) -->
<div id="sticky-footer-bar" class="minta-surat-sticky-bar">
    
    <!-- Sisi Kiri: Pesan Info Pengiriman (Figma #524:1690) -->
    <div class="minta-surat-sticky-info">
        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #E6F4F8; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
        </div>
        <span id="sticky-info-text" style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #064559;">
            Permintaan dikirim ke <?= e($prefillDirectedTo ?: 'Staff TU') ?>.
        </span>
    </div>

    <!-- Sisi Kanan: Tombol Batal & Kirim Permintaan (Figma #524:1696) -->
    <div class="minta-surat-sticky-actions">
        <!-- Tombol Batal -->
        <a href="<?= base_url('/dosen/minta-surat') ?>" 
           style="display: inline-flex; align-items: center; justify-content: center; height: 44px; padding: 0 24px; border: 1px solid #0C7D9E; border-radius: 8px; color: #0C7D9E; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 500; text-decoration: none; background: transparent; transition: all 0.2s ease;">
            Batal
        </a>

        <!-- Tombol Kirim Permintaan -->
        <button type="submit" form="form-buat-permintaan" id="btn-kirim-permintaan" 
                style="display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 28px; background-color: #0C7D9E; border: none; border-radius: 8px; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; cursor: pointer; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); transition: background-color 0.2s ease;">
            <span>Kirim Permintaan</span>
            <svg width="15" height="13" viewBox="0 0 15 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M1.5 11.5L13.5 6.5L1.5 1.5V5.38889L10.0714 6.5L1.5 7.61111V11.5Z" fill="white" stroke="white" stroke-width="0.5" stroke-linejoin="round"/>
            </svg>
        </button>
    </div>
</div>

<style>
.drag-over {
    border-color: #0C7D9E !important;
    border-style: solid !important;
    background: #EBF5F8 !important;
}
.btn-remove-attachment:hover {
    background-color: #FEE2E2 !important;
}
.btn-remove-attachment:hover path {
    fill: #DC2626 !important;
}
</style>

<!-- 4. Interactive JavaScript Logic for Form & Multi-Attachment Dropzone -->
<script>
// State penyimpan berkas lampiran
let stagedFiles = [];

function syncCustomTypeVisibility(shouldFocus) {
    const selectJenisSurat = document.getElementById('select-jenis-surat');
    const containerNamaKustom = document.getElementById('container-nama-surat-kustom');
    const inputNamaKustom = document.getElementById('input-nama-surat-kustom');
    if (!selectJenisSurat || !containerNamaKustom || !inputNamaKustom) return;

    if (selectJenisSurat.value === 'lainnya') {
        containerNamaKustom.style.display = 'flex';
        inputNamaKustom.setAttribute('required', 'required');
        if (shouldFocus) inputNamaKustom.focus();
    } else if (!shouldFocus && containerNamaKustom.querySelector('.server-error-feedback')) {
        containerNamaKustom.style.display = 'flex';
        inputNamaKustom.removeAttribute('required');
    } else {
        containerNamaKustom.style.display = 'none';
        inputNamaKustom.removeAttribute('required');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const selectJenisSurat = document.getElementById('select-jenis-surat');
    const dropzone = document.getElementById('dropzone-box');
    const fileInput = document.getElementById('file-input-attachments');

    // Handler Opsi "Lainnya (Tulis Sendiri)"
    if (selectJenisSurat) {
        selectJenisSurat.addEventListener('change', function() {
            syncCustomTypeVisibility(true);
        });
    }
    syncCustomTypeVisibility(false);
    <?php if (is_array($reapply) || !empty($prefillDirectedTo)): ?>
    selectUnitHandler(<?= json_encode($prefillUnitRadio) ?>);
    document.getElementById('input-directed-to').value = <?= json_encode($prefillDirectedTo) ?>;
    <?php endif; ?>

    // Drag and drop event listeners
    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('drag-over');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('drag-over');
            }, false);
        });

        dropzone.addEventListener('drop', function(e) {
            const dt = e.dataTransfer;
            if (dt && dt.files && dt.files.length) {
                handleIncomingFiles(dt.files);
            }
        });
    }

    // Responsif Sticky Footer terhadap Sidebar collapse (jika ada)
    window.addEventListener('resize', updateStickyFooterLeft);
    function updateStickyFooterLeft() {
        const sidebar = document.querySelector('.sidebar');
        const footer = document.getElementById('sticky-footer-bar');
        if (sidebar && footer) {
            const width = sidebar.offsetWidth;
            footer.style.left = width + 'px';
        }
    }
    updateStickyFooterLeft();
});

// Handler Interaktif Pemilihan Unit Penanganan & Multi-Jurusan
const affiliatedJurusansData = <?= json_encode(array_values(array_map(static function (array $grp): array {
    $j = $grp['jurusan'] ?? [];
    return [
        'id'         => (int) ($j['id'] ?? 0),
        'name'       => (string) ($j['name'] ?? ''),
        'code'       => (string) ($j['code'] ?? ''),
        'is_primary' => !empty($grp['is_primary']),
        'prodis'     => array_values(array_map(static function (array $p): array {
            return [
                'id'   => (int) ($p['id'] ?? 0),
                'name' => (string) ($p['name'] ?? ''),
                'code' => (string) ($p['code'] ?? 'Prodi'),
            ];
        }, $grp['prodis'] ?? [])),
    ];
}, $jurusanGroups))) ?>;
let targetJurusanId = <?= json_encode($jurusanId) ?>;
let targetJurusanFullName = <?= json_encode($jurusanDirectedTarget) ?>;
let targetJurusanName = <?= json_encode($jurusanName) ?>;
const docTypesByJurusan = <?= json_encode((object) array_map(static function (array $items): array {
    return array_values(array_map(static function (array $dt): array {
        return [
            'id'   => (int) ($dt['id'] ?? 0),
            'name' => (string) ($dt['name'] ?? ''),
        ];
    }, $items));
}, $documentTypesByJurusan), JSON_UNESCAPED_UNICODE) ?>;

function stripUnitPrefix(unitName) {
    return String(unitName || '').trim().replace(/^(?:staff\s+tu\s+)?(?:jurusan|program\s+studi|prodi)\s+/i, '').trim();
}

function onJurusanAffiliationChange(selectedJurusanId) {
    const jid = parseInt(selectedJurusanId, 10);
    const group = affiliatedJurusansData.find(g => g.id === jid);
    if (!group) return;

    targetJurusanId = group.id;
    targetJurusanName = group.name;
    targetJurusanFullName = 'Admin Jurusan ' + stripUnitPrefix(group.name);

    const subtitleEl = document.getElementById('label-jurusan-subtitle');
    if (subtitleEl) {
        subtitleEl.textContent = group.name + (group.code ? ' (' + group.code + ')' : '');
    }

    const selectJenis = document.getElementById('select-jenis-surat');
    const typesForJurusan = docTypesByJurusan && Array.isArray(docTypesByJurusan[String(jid)])
        ? docTypesByJurusan[String(jid)]
        : null;
    if (selectJenis && typesForJurusan !== null) {
        const prevVal = selectJenis.value;
        selectJenis.innerHTML = '';

        const placeholderOpt = document.createElement('option');
        placeholderOpt.value = '';
        placeholderOpt.disabled = true;
        placeholderOpt.textContent = 'Pilih jenis surat...';
        selectJenis.appendChild(placeholderOpt);

        typesForJurusan.forEach(dt => {
            const opt = document.createElement('option');
            opt.value = String(dt.id);
            opt.dataset.name = dt.name || '';
            opt.textContent = dt.name || '';
            selectJenis.appendChild(opt);
        });

        const lainnyaOpt = document.createElement('option');
        lainnyaOpt.value = 'lainnya';
        lainnyaOpt.textContent = 'Lainnya (Tulis Sendiri)';
        selectJenis.appendChild(lainnyaOpt);

        const stillExists = prevVal === 'lainnya' || typesForJurusan.some(dt => String(dt.id) === prevVal);
        if (stillExists && prevVal !== '') {
            selectJenis.value = prevVal;
        } else {
            selectJenis.value = '';
            placeholderOpt.selected = true;
        }
        syncCustomTypeVisibility(false);
    }

    const selectProdi = document.getElementById('select-prodi-target');
    const prodiContainer = document.getElementById('container-select-prodi-target');
    if (selectProdi) {
        selectProdi.innerHTML = '';
        group.prodis.forEach(p => {
            const opt = document.createElement('option');
            opt.value = 'Admin Prodi ' + p.name;
            opt.dataset.unitId = String(p.id);
            opt.dataset.name = p.name;
            opt.textContent = p.name + ' (' + (p.code || 'Prodi') + ')';
            selectProdi.appendChild(opt);
        });
    }
    if (prodiContainer) {
        prodiContainer.style.display = group.prodis.length > 0 ? '' : 'none';
    }

    if (group.prodis.length > 0) {
        selectUnitHandler('prodi');
    } else {
        selectUnitHandler('jurusan');
    }
}

function updateDirectedToDisplay(directedVal, targetUnitIdVal) {
    const inputDirectedTo = document.getElementById('input-directed-to');
    const inputTargetUnitId = document.getElementById('input-target-academic-unit-id');
    const stickyInfoText = document.getElementById('sticky-info-text');
    const labelAlurAdmin = document.getElementById('label-alur-admin');
    const modalDescUnit = document.getElementById('modal-desc-unit');

    inputDirectedTo.value = directedVal;
    if (inputTargetUnitId) {
        inputTargetUnitId.value = targetUnitIdVal ? String(targetUnitIdVal) : '';
    }
    stickyInfoText.textContent = 'Permintaan dikirim ke ' + directedVal + '.';
    if (labelAlurAdmin) labelAlurAdmin.textContent = directedVal;
    if (modalDescUnit) modalDescUnit.textContent = directedVal + ' akan memproses permintaan Anda. Anda mendapat pemberitahuan saat surat selesai.';
}

function onProdiUnitChange(prodiVal) {
    const selectProdi = document.getElementById('select-prodi-target');
    const selectedUnitId = (selectProdi && selectProdi.selectedOptions.length > 0)
        ? (selectProdi.selectedOptions[0].dataset.unitId || '')
        : '';
    updateDirectedToDisplay(prodiVal, selectedUnitId);
}

function selectUnitHandler(unitType) {
    const cardProdi = document.getElementById('card-admin-prodi');
    const cardJurusan = document.getElementById('card-admin-jurusan');
    const radioProdi = document.getElementById('radio-indicator-prodi');
    const radioJurusan = document.getElementById('radio-indicator-jurusan');
    const selectProdi = document.getElementById('select-prodi-target');

    const hasProdiOptions = selectProdi && selectProdi.options.length > 0;
    const isJurusan = !hasProdiOptions || (unitType === 'jurusan' || unitType === 'Admin Jurusan' || (typeof unitType === 'string' && unitType.toLowerCase().includes('jurusan')));

    if (!isJurusan) {
        cardProdi.style.border = '2px solid #0C7D9E';
        cardProdi.style.background = '#F0F9FB';
        radioProdi.style.border = '4px solid #0C7D9E';

        cardJurusan.style.border = '1px solid #E2E8F0';
        cardJurusan.style.background = '#FFFFFF';
        radioJurusan.style.border = '1px solid #CBD5E1';

        const activeProdi = selectProdi ? selectProdi.value : (typeof unitType === 'string' && unitType.startsWith('Admin Prodi') ? unitType : <?= json_encode($firstProdiDirectedTarget) ?>);
        const selectedUnitId = (selectProdi && selectProdi.selectedOptions.length > 0)
            ? (selectProdi.selectedOptions[0].dataset.unitId || String(targetJurusanId || ''))
            : String(targetJurusanId || '');
        updateDirectedToDisplay(activeProdi, selectedUnitId);
    } else {
        cardJurusan.style.border = '2px solid #0C7D9E';
        cardJurusan.style.background = '#F0F9FB';
        radioJurusan.style.border = '4px solid #0C7D9E';

        cardProdi.style.border = '1px solid #E2E8F0';
        cardProdi.style.background = '#FFFFFF';
        radioProdi.style.border = '1px solid #CBD5E1';

        updateDirectedToDisplay(targetJurusanFullName, targetJurusanId);
    }
}

// Handler Dropzone File Input
function handleFileSelect(input) {
    if (input.files && input.files.length > 0) {
        const pickedFiles = Array.from(input.files);
        // Reset file input sebelum sinkronisasi agar event change bisa dipicu lagi untuk file yang sama tanpa menghapus dt.files
        input.value = '';
        handleIncomingFiles(pickedFiles);
    }
}

// Validasi & Sinkronisasi File Masuk (Ticket 04)
function handleIncomingFiles(fileList) {
    const errorContainer = document.getElementById('dropzone-error-container');
    const errorMessage = document.getElementById('dropzone-error-message');
    const maxFiles = 5;
    const maxFileSize = 10 * 1024 * 1024; // 10 MB
    const allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
    let errorText = null;

    Array.from(fileList).forEach(file => {
        if (stagedFiles.length >= maxFiles) {
            errorText = `Maksimal ${maxFiles} berkas lampiran yang diperbolehkan.`;
            return;
        }

        const ext = file.name.split('.').pop().toLowerCase();
        if (!allowedExtensions.includes(ext)) {
            errorText = `Format berkas "${file.name}" tidak didukung. Hanya PDF, Word, atau Excel yang diperbolehkan.`;
            return;
        }

        if (file.size <= 0) {
            errorText = `Berkas "${file.name}" kosong (0 byte) dan tidak dapat diunggah.`;
            return;
        }

        if (file.size > maxFileSize) {
            const formatted = formatFileSize(file.size);
            errorText = `Ukuran berkas "${file.name}" (${formatted}) melebihi batas 10 MB.`;
            return;
        }

        // Cek duplikasi
        const isDuplicate = stagedFiles.some(f => f.name === file.name && f.size === file.size);
        if (!isDuplicate) {
            stagedFiles.push(file);
        }
    });

    if (errorText) {
        errorMessage.textContent = errorText;
        errorContainer.style.display = 'flex';
    } else {
        errorContainer.style.display = 'none';
    }

    syncInputAndRender();
}

// Hapus berkas dari daftar terpilih
function removeAttachment(index) {
    stagedFiles.splice(index, 1);
    const errorContainer = document.getElementById('dropzone-error-container');
    if (stagedFiles.length < 5 && errorContainer) {
        errorContainer.style.display = 'none';
    }
    syncInputAndRender();
}

// Sinkronisasi ke input[type=file] via DataTransfer dan render HTML card (Figma #524:1591 & #524:1603)
function syncInputAndRender() {
    const fileInput = document.getElementById('file-input-attachments');
    const previewList = document.getElementById('file-preview-list');

    // Update input files menggunakan DataTransfer
    try {
        const dt = new DataTransfer();
        stagedFiles.forEach(file => dt.items.add(file));
        fileInput.files = dt.files;
    } catch (err) {
        // Fallback for older browsers
    }

    previewList.innerHTML = '';

    stagedFiles.forEach((file, index) => {
        const ext = file.name.split('.').pop().toLowerCase();
        const isPdf = ext === 'pdf';
        const isExcel = ext === 'xlsx' || ext === 'xls';
        const isWord = ext === 'docx' || ext === 'doc';

        let badgeBg = '#FEE2E2';
        let badgeRadius = '8px';
        let iconSvg = '';

        if (isPdf) {
            badgeBg = '#FEE2E2';
            badgeRadius = '8px';
            iconSvg = `
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7 10.5H8V8.5H9C9.28333 8.5 9.52083 8.40417 9.7125 8.2125C9.90417 8.02083 10 7.78333 10 7.5V6.5C10 6.21667 9.90417 5.97917 9.7125 5.7875C9.52083 5.59583 9.28333 5.5 9 5.5H7V10.5M8 7.5V6.5H9V7.5H8M11 10.5H13C13.2833 10.5 13.5208 10.4042 13.7125 10.2125C13.9042 10.0208 14 9.78333 14 9.5V6.5C14 6.21667 13.9042 5.97917 13.7125 5.7875C13.5208 5.59583 13.2833 5.5 13 5.5H11V10.5M12 9.5V6.5H13V9.5H12M15 10.5H16V8.5H17V7.5H16V6.5H17V5.5H15V10.5M6 16C5.45 16 4.97917 15.8042 4.5875 15.4125C4.19583 15.0208 4 14.55 4 14V2C4 1.45 4.19583 0.979167 4.5875 0.5875C4.97917 0.195833 5.45 0 6 0H18C18.55 0 19.0208 0.195833 19.4125 0.5875C19.8042 0.979167 20 1.45 20 2V14C20 14.55 19.8042 15.0208 19.4125 15.4125C19.0208 15.8042 18.55 16 18 16H6M6 14H18V2H6V14M2 20C1.45 20 0.979167 19.8042 0.5875 19.4125C0.195833 19.0208 0 18.55 0 18V4H2V18H16V20H2" fill="#DC2626"/>
                </svg>
            `;
        } else if (isExcel) {
            badgeBg = '#ECFDF5';
            badgeRadius = '4px';
            iconSvg = `
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M0 5.55556V2.22222C0 1.61111 0.217593 1.08796 0.652778 0.652778C1.08796 0.217593 1.61111 0 2.22222 0H17.7778C18.3889 0 18.912 0.217593 19.3472 0.652778C19.7824 1.08796 20 1.61111 20 2.22222V5.55556H0ZM2.22222 20C1.61111 20 1.08796 19.7824 0.652778 19.3472C0.217593 18.912 0 18.3889 0 17.7778V7.77778H5V20H2.22222ZM15 20V7.77778H20V17.7778C20 18.3889 19.7824 18.912 19.3472 19.3472C18.912 19.7824 18.3889 20 17.7778 20H15ZM7.22222 20V7.77778H12.7778V20H7.22222Z" fill="#00692E"/>
                </svg>
            `;
        } else {
            badgeBg = '#EFF6FF';
            badgeRadius = '4px';
            iconSvg = `
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
            `;
        }

        const itemEl = document.createElement('div');
        itemEl.className = 'file-preview-item';
        itemEl.style.cssText = 'background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.02); transition: all 0.2s ease;';
        
        itemEl.innerHTML = `
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 40px; height: 40px; border-radius: ${badgeRadius}; background: ${badgeBg}; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    ${iconSvg}
                </div>
                <div style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; color: #0B1F3A; word-break: break-all;">
                        ${escapeHtml(file.name)}
                    </span>
                    <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 400; color: #5B6B82;">
                        ${formatFileSize(file.size)}
                    </span>
                </div>
            </div>
            <button type="button" class="btn-remove-attachment" onclick="removeAttachment(${index})" title="Hapus berkas" 
                    style="background: transparent; border: none; padding: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; border-radius: 4px; transition: all 0.2s ease;">
                <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M1.1 11L0 9.9L4.4 5.5L0 1.1L1.1 0L5.5 4.4L9.9 0L11 1.1L6.6 5.5L11 9.9L9.9 11L5.5 6.6L1.1 11V11" fill="#5B6B82"/>
                </svg>
            </button>
        `;
        previewList.appendChild(itemEl);
    });
}

// Format ukuran berkas (KB / MB)
function formatFileSize(bytes) {
    if (!bytes || bytes <= 0) return '0 KB';
    if (bytes < 1024 * 1024) {
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Handler Submit Form Pembuatan Permintaan Surat (Ticket 05)
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('form-buat-permintaan');
    const submitBtn = document.getElementById('btn-kirim-permintaan');
    const modalOverlay = document.getElementById('modal-konfirmasi-berhasil');

    if (!form || !submitBtn) return;

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        // 1. Bersihkan error sebelumnya
        clearFieldErrors();

        // 2. Client-side validity check
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        // 3. Set UI ke status loading
        submitBtn.disabled = true;
        submitBtn.style.opacity = '0.75';
        submitBtn.style.cursor = 'not-allowed';
        const originalBtnContent = submitBtn.innerHTML;
        submitBtn.innerHTML = `
            <span>Mengirim...</span>
            <svg class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
                <path d="M12 2a10 10 0 0 1 10 10"></path>
            </svg>
        `;

        syncInputAndRender();
        const formData = new FormData(form);
        formData.delete('attachments[]');
        stagedFiles.forEach(file => formData.append('attachments[]', file));

        const restoreSubmitButton = () => {
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.style.cursor = 'pointer';
            submitBtn.innerHTML = originalBtnContent;
        };

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.toLowerCase().includes('application/json')) {
                throw new Error('Respons server tidak valid.');
            }

            const data = await response.json();

            if (response.ok && data.success) {
                // Tampilkan data berhasil di Modal Figma #527:3179
                document.getElementById('modal-request-code').textContent = data.request_code || 'PMT-2026-0001';
                const unitName = data.directed_to || 'Staff TU';
                document.getElementById('modal-desc-unit').textContent = `${unitName} akan memproses permintaan Anda. Anda mendapat pemberitahuan saat surat selesai.`;
                document.getElementById('modal-btn-lihat').href = '<?= base_url('/dosen/minta-surat/') ?>' + (data.request_id || '');

                // Tampilkan overlay modal
                modalOverlay.style.display = 'flex';
                document.body.style.overflow = 'hidden';

                // Reset tombol
                restoreSubmitButton();
            } else {
                // Kembalikan tombol
                restoreSubmitButton();

                if (data && data.errors) {
                    showFieldErrors(data.errors);
                } else if (data && data.message) {
                    showValidationBanner(data.message);
                } else {
                    showValidationBanner('Permintaan tidak dapat diproses. Silakan periksa kembali isian formulir Anda.');
                }
            }
        } catch (error) {
            restoreSubmitButton();
            showValidationBanner('Gagal mengirim permintaan karena gangguan jaringan atau respons server tidak valid. Periksa daftar permintaan Anda sebelum mencoba lagi.');
        }
    });

    function clearFieldErrors() {
        document.querySelectorAll('.is-invalid-input').forEach(el => {
            el.classList.remove('is-invalid-input');
            el.style.borderColor = el.id === 'dropzone-box' ? '#9DD3E3' : '#DDE3EC';
        });
        document.querySelectorAll('.client-error-feedback, .server-error-feedback').forEach(el => el.remove());
        const unitErrEl = document.getElementById('unit-target-error');
        if (unitErrEl) {
            unitErrEl.innerHTML = '';
            unitErrEl.style.display = 'none';
        }
        const dzErrBox = document.getElementById('dropzone-error-container');
        if (dzErrBox) {
            dzErrBox.style.display = 'none';
        }
        const banner = document.getElementById('top-error-banner');
        if (banner) banner.remove();
    }

    function showFieldErrors(errors) {
        let firstInvalid = null;
        const unitErrorMessages = [];
        const bannerMessages = [];

        for (const [field, message] of Object.entries(errors)) {
            if (field === 'attachments') {
                const dzErrBox = document.getElementById('dropzone-error-container');
                const dzErrMsg = document.getElementById('dropzone-error-message');
                const dzBox = document.getElementById('dropzone-box');
                if (dzErrBox && dzErrMsg) {
                    dzErrMsg.textContent = message;
                    dzErrBox.style.display = 'flex';
                    if (!firstInvalid) firstInvalid = dzErrBox;
                }
                if (dzBox) {
                    dzBox.classList.add('is-invalid-input');
                    dzBox.style.borderColor = '#DC2626';
                }
                continue;
            }

            if (field === 'directed_to' || field === 'target_academic_unit_id') {
                unitErrorMessages.push(message);
                const unitErrEl = document.getElementById('unit-target-error');
                if (unitErrEl && !firstInvalid) {
                    firstInvalid = unitErrEl;
                }
                continue;
            }

            let input = null;
            if (field === 'document_type_id') input = document.getElementById('select-jenis-surat');
            else if (field === 'nama_surat_kustom') {
                input = document.getElementById('input-nama-surat-kustom');
                const customContainer = document.getElementById('container-nama-surat-kustom');
                if (customContainer) customContainer.style.display = 'flex';
            }
            else if (field === 'target_recipient') input = document.getElementById('input-target-recipient');
            else if (field === 'purpose') input = document.getElementById('textarea-purpose');
            else if (field === 'needed_by') input = document.getElementById('input-needed-by');

            if (input) {
                input.classList.add('is-invalid-input');
                if (input.matches('input, select, textarea')) {
                    input.style.borderColor = '#DC2626';
                }

                const errorMsg = document.createElement('span');
                errorMsg.className = 'client-error-feedback';
                errorMsg.style.cssText = 'color: #DC2626; font-size: 12px; font-family: "DM Sans", sans-serif; margin-top: 4px; display: block;';
                errorMsg.textContent = message;

                const fieldWrap = input.parentElement && input.parentElement.style.position === 'relative'
                    ? input.parentElement.parentElement
                    : input.parentElement;
                if (fieldWrap) {
                    fieldWrap.appendChild(errorMsg);
                }

                if (!firstInvalid) firstInvalid = input;
            } else {
                bannerMessages.push(message);
            }
        }

        if (unitErrorMessages.length > 0) {
            const unitErrEl = document.getElementById('unit-target-error');
            if (unitErrEl) {
                unitErrEl.innerHTML = '';
                unitErrorMessages.forEach(msg => {
                    const span = document.createElement('span');
                    span.textContent = msg;
                    unitErrEl.appendChild(span);
                });
                unitErrEl.style.display = 'flex';
            }
        }

        if (bannerMessages.length > 0) {
            showValidationBanner(bannerMessages.join(' | '));
        }

        if (firstInvalid) {
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (typeof firstInvalid.focus === 'function') {
                firstInvalid.focus();
            }
        }
    }

    function showValidationBanner(msg) {
        let banner = document.getElementById('top-error-banner');
        if (!banner) {
            banner = document.createElement('div');
            banner.id = 'top-error-banner';
            banner.style.cssText = 'background: #FEF2F2; border: 1px solid #F87171; border-radius: 8px; padding: 12px 16px; color: #991B1B; font-family: "DM Sans", sans-serif; font-size: 14px; margin-bottom: 16px;';
            form.prepend(banner);
        }
        banner.textContent = msg;
        banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>

<!-- 5. MODAL KONFIRMASI BERHASIL (Figma #527:2830, #527:3179, #527:3180) -->
<div id="modal-konfirmasi-berhasil" class="minta-surat-success-modal" style="display: none;">
    
    <div id="modal-card" class="minta-surat-success-card">
        
        <!-- Ikon Sukses Figma #527:3183 & #527:3185 -->
        <div style="width: 64px; height: 64px; border-radius: 9999px; background: #DCFCE7; display: flex; align-items: center; justify-content: center; margin-bottom: 16px; flex-shrink: 0;">
            <svg width="27" height="27" viewBox="0 0 27 27" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M11.6099 19.7098L21.1272 10.1924L19.2373 8.3024L11.6099 15.9298L7.76241 12.0824L5.87243 13.9723L11.6099 19.7098V19.7098M13.4998 26.9997C11.6324 26.9997 9.87738 26.6453 8.2349 25.9366C6.59242 25.2278 5.16369 24.266 3.9487 23.051C2.73372 21.836 1.77185 20.4073 1.06311 18.7648C0.354371 17.1223 0 15.3673 0 13.4998C0 11.6324 0.354371 9.87738 1.06311 8.2349C1.77185 6.59242 2.73372 5.16369 3.9487 3.9487C5.16369 2.73372 6.59242 1.77185 8.2349 1.06311C9.87738 0.354371 11.6324 0 13.4998 0C15.3673 0 17.1223 0.354371 18.7648 1.06311C20.4073 1.77185 21.836 2.73372 23.051 3.9487C24.266 5.16369 25.2278 6.59242 25.9366 8.2349C26.6453 9.87738 26.9997 11.6324 26.9997 13.4998C26.9997 15.3673 26.6453 17.1223 25.9366 18.7648C25.2278 20.4073 24.266 21.836 23.051 23.051C21.836 24.266 20.4073 25.2278 18.7648 25.9366C17.1223 26.6453 15.3673 26.9997 13.4998 26.9997V26.9997M13.4998 24.2997C16.5148 24.2997 19.0685 23.2535 21.161 21.161C23.2535 19.0685 24.2997 16.5148 24.2997 13.4998C24.2997 10.4849 23.2535 7.93115 21.161 5.83868C19.0685 3.7462 16.5148 2.69997 13.4998 2.69997C10.4849 2.69997 7.93115 3.7462 5.83868 5.83868C3.7462 7.93115 2.69997 10.4849 2.69997 13.4998C2.69997 16.5148 3.7462 19.0685 5.83868 21.161C7.93115 23.2535 10.4849 24.2997 13.4998 24.2997V24.2997M13.4998 13.4998V13.4998V13.4998V13.4998V13.4998V13.4998V13.4998V13.4998V13.4998V13.4998" fill="#15803D"/>
            </svg>
        </div>

        <!-- Judul Modal Figma #527:3189 -->
        <h3 style="font-family: 'DM Sans', sans-serif; font-size: 24px; font-weight: 600; color: #064559; margin: 0 0 8px 0; line-height: 1.2;">
            Permintaan Terkirim
        </h3>

        <!-- Kode Permintaan Figma #527:3190 & #527:3191 -->
        <div style="display: inline-flex; align-items: center; justify-content: center; padding: 4px 12px; background: #F1F5F9; border: 1px solid #DDE3EC; border-radius: 4px; margin-bottom: 16px;">
            <span id="modal-request-code" style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; font-weight: 500; line-height: 19.5px; color: #064559;">
                PMT-2026-0036
            </span>
        </div>

        <!-- Penjelasan Tujuan Unit & Status Figma #527:3193 -->
        <p id="modal-desc-unit" style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #64748B; margin: 0 0 24px 0; text-align: center; line-height: 1.5; max-width: 380px;">
            <?= e($prefillDirectedTo ?: 'Staff TU') ?> akan memproses permintaan Anda. Anda mendapat pemberitahuan saat surat selesai.
        </p>

        <!-- Container Tombol Aksi Figma #527:3194 -->
        <div style="width: 100%; display: flex; flex-direction: column; align-items: stretch; gap: 12px;">
            <!-- Tombol Primer: Lihat Permintaan Figma #527:3196 -->
            <a id="modal-btn-lihat" href="<?= base_url('/dosen/minta-surat') ?>" 
               style="display: flex; align-items: center; justify-content: center; height: 44px; padding: 12px 16px; background-color: #0C7D9E; border-radius: 8px; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 500; text-decoration: none; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); transition: background-color 0.2s ease; box-sizing: border-box;">
                Lihat Permintaan
            </a>

            <!-- Tombol Sekunder / Link: Buat Permintaan Lain Figma #527:3200 -->
            <a href="<?= base_url('/dosen/minta-surat/create') ?>" 
               style="display: inline-block; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 400; line-height: 20px; color: #0C7D9E; text-decoration: none; text-align: center; cursor: pointer; transition: color 0.2s ease;">
                Buat Permintaan Lain
            </a>
        </div>

    </div>
</div>

<style>
@keyframes modalFadeIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}
.animate-spin {
    animation: spin 1s linear infinite;
}
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>

<?php
$sessionModal = \App\Helpers\Session::get('success_modal');
if ($sessionModal):
    \App\Helpers\Session::remove('success_modal');
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const code = <?= json_encode((string) ($sessionModal['request_code'] ?? 'PMT-2026-0001'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    const unit = <?= json_encode((string) ($sessionModal['directed_to'] ?? 'Staff TU'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    const reqId = <?= json_encode((string) ($sessionModal['id'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    
    document.getElementById('modal-request-code').textContent = code;
    document.getElementById('modal-desc-unit').textContent = unit + ' akan memproses permintaan Anda. Anda mendapat pemberitahuan saat surat selesai.';
    document.getElementById('modal-btn-lihat').href = '<?= base_url('/dosen/minta-surat/') ?>' + reqId;
    document.getElementById('modal-konfirmasi-berhasil').style.display = 'flex';
    document.body.style.overflow = 'hidden';
});
</script>
<?php endif; ?>

