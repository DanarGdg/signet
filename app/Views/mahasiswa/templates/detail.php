<?php
$template = $template ?? [];
$user = auth_user();

// Resolusi properti template untuk header, info berkas aktual, dan pratinjau
$templateId = (int) ($template['id'] ?? 1);
$docTypeId = (int) ($template['document_type_id'] ?? 1);
$templateName = (string) ($template['name'] ?? 'Detail Template');
$typeCategory = (string) ($template['type_category'] ?? $template['category_badge'] ?? 'Magang');
$versionString = (string) ($template['version'] ?? '2.1');
$updatedAt = !empty($template['updated_at']) ? date('d M Y', strtotime($template['updated_at'])) : '12 Agu 2026';
$unitName = (string) ($template['unit_name'] ?? 'Teknik Informatika');

$hasResolvedMeta = array_key_exists('is_pdf', $template)
    && isset($template['file_format_label'], $template['file_size_formatted']);
$fileMeta = $hasResolvedMeta
    ? $template
    : \App\Models\DocumentTemplate::resolveFileMetadata($template);
$fileName = (string) ($fileMeta['file_name'] ?? '');
$fileFormatLabel = (string) ($fileMeta['file_format_label'] ?? 'Tidak diketahui');
$isPdf = (bool) ($fileMeta['is_pdf'] ?? false);
$fileSizeLabel = (string) ($fileMeta['file_size_formatted'] ?? '');

$previewUrl = base_url('/templates/' . $templateId . '/preview');
$downloadUrl = base_url('/templates/' . $templateId . '/download');

// Resolusi alur langkah dokumen dinamis untuk kartu Alur Dokumen
$approvalRoutes = $approvalRoutes ?? [];
$routeSteps = $routeSteps ?? [];

// Membangun alur stepper lengkap: Step 1 (Diajukan - Anda) + Intermediate Steps + Step Akhir (Selesai)
$flowSteps = [];

// Tahap 1: Selalu Diajukan (Anda)
$flowSteps[] = [
    'label' => 'Diajukan',
    'sub'   => 'Anda',
    'badge' => null,
];

if (!empty($routeSteps)) {
    foreach ($routeSteps as $rs) {
        $label = trim((string)($rs['label'] ?? ''));
        // Hindari duplikasi jika routeSteps sudah memiliki Diajukan atau Selesai
        if (strcasecmp($label, 'Diajukan') === 0) {
            continue;
        }
        $flowSteps[] = [
            'label' => $label,
            'sub'   => (string)($rs['sub'] ?? ''),
            'badge' => !empty($rs['badge']) ? (string)$rs['badge'] : null,
        ];
    }
} elseif (!empty($approvalRoutes)) {
    // Fallback jika hanya $approvalRoutes yang dikirim
    $reviewScope = (string)($template['review_scope'] ?? 'prodi');
    $examinerSub = $reviewScope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi ' . ($template['unit_name'] ?? 'TI');
    $flowSteps[] = [
        'label' => 'Diperiksa TU',
        'sub'   => $examinerSub,
        'badge' => 'Periksa',
    ];

    foreach ($approvalRoutes as $ar) {
        $badge = (($ar['action_type'] ?? '') === 'sign') ? 'Tanda Tangan' : 'Verifikasi';
        $flowSteps[] = [
            'label' => (string)($ar['role_label'] ?? 'Pejabat'),
            'sub'   => (string)($ar['sub'] ?? ($template['unit_name'] ?? 'JTIK')),
            'badge' => $badge,
        ];
    }

    $flowSteps[] = [
        'label' => 'Selesai',
        'sub'   => 'Dokumen dapat diunduh',
        'badge' => null,
    ];
} else {
    // Default 5 tahap standar Figma #2:2
    $flowSteps[] = [
        'label' => 'Diperiksa TU',
        'sub'   => 'Admin Prodi TI',
        'badge' => 'Periksa',
    ];
    $flowSteps[] = [
        'label' => 'Kaprodi',
        'sub'   => e($unitName),
        'badge' => 'Tanda Tangan',
    ];
    $flowSteps[] = [
        'label' => 'Kajur',
        'sub'   => 'JTIK',
        'badge' => 'Tanda Tangan',
    ];
    $flowSteps[] = [
        'label' => 'Selesai',
        'sub'   => 'Dokumen dapat diunduh',
        'badge' => null,
    ];
}

// Pastikan tahap terakhir adalah Selesai jika belum ada
$lastStep = end($flowSteps);
if (!$lastStep || strcasecmp((string)$lastStep['label'], 'Selesai') !== 0) {
    $flowSteps[] = [
        'label' => 'Selesai',
        'sub'   => 'Dokumen dapat diunduh',
        'badge' => null,
    ];
}
?>

<style>
    /* Styling Navigasi & Tombol Header Sesuai Figma #2:2 */
    .btn-detail-back {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 44px;
        padding: 0 18px !important;
        background: #FFFFFF !important;
        border: 1.5px solid #0C7D9E !important;
        color: #0C7D9E !important;
        border-radius: 8px !important;
        font-weight: 600 !important;
        font-size: 15px !important;
        text-decoration: none !important;
        transition: all 0.2s ease !important;
    }
    .btn-detail-back:hover {
        background: #F0F9FF !important;
        border-color: #096A86 !important;
        color: #096A86 !important;
    }

    .btn-detail-submit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 44px;
        padding: 0 20px !important;
        background: #FFFFFF !important;
        border: 1.5px solid #0C7D9E !important;
        color: #0C7D9E !important;
        border-radius: 8px !important;
        font-weight: 600 !important;
        font-size: 15px !important;
        text-decoration: none !important;
        transition: all 0.2s ease !important;
    }
    .btn-detail-submit:hover {
        background: #F0F9FF !important;
        border-color: #096A86 !important;
        color: #096A86 !important;
    }

    .btn-detail-download {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 44px;
        padding: 0 22px !important;
        background: #0C7D9E !important;
        border: 1.5px solid #0C7D9E !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        font-weight: 600 !important;
        font-size: 15px !important;
        text-decoration: none !important;
        box-shadow: 0 2px 4px rgba(12, 125, 158, 0.2) !important;
        transition: all 0.2s ease !important;
    }
    .btn-detail-download:hover {
        background: #096A86 !important;
        border-color: #096A86 !important;
        color: #FFFFFF !important;
    }

    /* Bilah info berkas ringkas di atas pratinjau */
    .document-file-banner {
        width: 100%;
        background: #FFFFFF;
        border: 1px solid #DCE3EC;
        border-radius: 6px;
        padding: 10px 16px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 14px;
        box-sizing: border-box;
    }

    /* Styling Aturan & Stepper Bawah */
    .rule-title {
        font-size: 14px !important;
        color: #064559 !important;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 10px;
        letter-spacing: 0.5px;
    }
    .rule-desc {
        font-size: 16px !important;
        color: #6F787E !important;
    }

    /* Alur dokumen: stepper & garis penghubung */
    .figma-stepper-row {
        display: flex !important;
        align-items: stretch !important;
        gap: 12px !important;
    }
    .figma-stepper-axis {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        flex-shrink: 0 !important;
        width: 28px !important;
    }
    .figma-stepper-circle {
        width: 28px !important;
        height: 28px !important;
        flex-shrink: 0 !important;
        border-radius: 50% !important;
        background: #0B7A96 !important;
        color: #FFFFFF !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .figma-stepper-line {
        flex: 1 !important;
        width: 2px !important;
        min-height: 24px !important;
        margin: 4px 0 !important;
        background: #CBD5E1 !important;
        border-radius: 1px !important;
    }
    .figma-stepper-content {
        flex: 1 !important;
        padding: 2px 0 20px 0 !important;
    }
    .figma-stepper-row:last-child .figma-stepper-content {
        padding-bottom: 0 !important;
    }

    .figma-stepper-badge {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        background: #E6F4F8 !important;
        color: #064559 !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        padding: 4px 10px !important;
        border-radius: 4px !important;
    }
    .figma-stepper-badge-sign {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        background: #FFEDD5 !important;
        color: #9A3412 !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        padding: 4px 10px !important;
        border-radius: 4px !important;
    }
    .figma-stepper-badge-sign img {
        filter: invert(27%) sepia(85%) saturate(1478%) hue-rotate(357deg) brightness(94%) contrast(92%);
    }

    @media (max-width: 900px) {
        .detail-bottom-grid {
            flex-direction: column !important;
        }
        .detail-bottom-grid > div {
            width: 100% !important;
        }
    }
</style>

<!-- Breadcrumb Navigasi Sesuai Figma -->
<nav style="display: flex; align-items: center; gap: 8px; font-size: 14px; margin-bottom: 16px; color: #64748B;">
    <a href="<?= base_url('/dashboard') ?>" style="color: #64748B; text-decoration: none;">Home</a>
    <span>/</span>
    <a href="<?= base_url('/templates') ?>" style="color: #64748B; text-decoration: none;">Template Dokumen</a>
    <span>/</span>
    <span style="color: #0C7D9E; font-weight: 600;"><?= e($templateName) ?></span>
</nav>

<!-- Top Header Section: Judul, Badges & 3 Tombol Aksi Lengkap Sesuai Figma #2:2 -->
<div class="template-detail-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 20px;">
    <!-- Sisi Kiri: Judul, Metadata Badges & Accent Line -->
    <div style="min-width: 0; flex: 1 1 420px;">
        <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 12px 0; letter-spacing: -0.01em; line-height: 1.2;">
            <?= e($templateName) ?>
        </h1>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 14px;">
            <span style="background: #CFF4FC; color: #0C7D9E; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                <?= e($typeCategory) ?>
            </span>
            <span style="background: #E9EEF5; color: #64748B; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                Versi <?= e($versionString) ?>
            </span>
            <span style="background: #E9EEF5; color: #64748B; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                Diperbarui <?= e($updatedAt) ?>
            </span>
        </div>
        <!-- Accent Line Horizontal Emas -->
        <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
    </div>

    <!-- Sisi Kanan: 3 Tombol Aksi Lengkap -->
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <!-- 1. Tombol Outline "Kembali" -->
        <a href="<?= base_url('/templates') ?>" class="btn-detail-back">
            <img src="<?= asset('assets/icons/icon_arrow_left.svg') ?>" style="width: 13px; height: 13px;" alt="">
            <span>Kembali</span>
        </a>

        <!-- 2. Tombol Outline "Ajukan dengan Jenis Ini" -->
        <a href="<?= base_url('/submissions/create?type=' . $docTypeId) ?>" class="btn-detail-submit">
            <span>Ajukan dengan Jenis Ini</span>
            <img src="<?= asset('assets/icons/icon_arrow_right.svg') ?>" style="width: 13px; height: 13px;" alt="">
        </a>

        <!-- 3. Tombol Solid Primer Toska "Unduh Template" -->
        <a href="<?= e($downloadUrl) ?>" class="btn-detail-download">
            <img src="<?= asset('assets/icons/icon_unduh_btn.svg') ?>" style="width: 13px; height: 13px;" alt="">
            <span>Unduh Template</span>
        </a>
    </div>
</div>

<!-- Pratinjau Berkas Template Asli -->
<div style="margin-bottom: 24px;">
    <!-- Bilah Info Berkas Ringkas -->
    <div class="document-file-banner">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 32px; height: 32px; background: #E0F2FE; border-radius: 6px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <img src="<?= asset('assets/icons/figma_doc_mini_gray.svg') ?>" style="width: 14px; height: 16px;" alt="">
            </div>
            <div>
                <div style="font-weight: 600; color: #0F172A;"><?= e($fileName) ?></div>
                <div style="font-size: 12px; color: #64748B;">
                    Format <?= e($fileFormatLabel) ?><?= $fileSizeLabel !== '' ? ' &bull; ' . e($fileSizeLabel) : '' ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($isPdf): ?>
        <iframe
            src="<?= e($previewUrl) ?>"
            title="Pratinjau <?= e($templateName) ?>"
            style="width: 100%; height: 80vh; min-height: 700px; border: 0; display: block;"
        ></iframe>
    <?php else: ?>
        <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 32px 24px; text-align: center;">
            <div style="font-size: 16px; font-weight: 600; color: #0F172A; margin-bottom: 8px;">
                Pratinjau langsung hanya tersedia untuk berkas PDF
            </div>
            <p style="font-size: 14px; color: #64748B; margin: 0 0 18px 0;">
                Berkas template ini berformat <strong><?= e($fileFormatLabel) ?></strong> sehingga tidak dapat ditampilkan langsung di browser. Silakan unduh berkas untuk membukanya.
            </p>
            <a href="<?= e($downloadUrl) ?>" class="btn-detail-download">
                <img src="<?= asset('assets/icons/icon_unduh_btn.svg') ?>" style="width: 13px; height: 13px;" alt="">
                <span>Unduh Berkas <?= e($fileFormatLabel) ?></span>
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Bottom Row: 2-Column Cards (Figma Node #2:238) -->
<div class="detail-bottom-grid" style="display: flex; gap: 24px; align-items: flex-start; margin-bottom: 32px;">

    <!-- Card Kiri: Aturan Pengeditan (Node #2:239, flex: 1) -->
    <div class="card" style="flex: 1; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.06);">
        <!-- Title -->
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 24px;">
            <img src="<?= asset('assets/icons/icon_rules_edit.svg') ?>" style="width: 18px; height: 18px;" alt="">
            <span style="font-size: 24px; font-weight: 700; color: #191C1F;">Aturan Pengeditan</span>
        </div>

        <!-- Section 1: BOLEH DIUBAH -->
        <div style="margin-bottom: 24px;">
            <div class="rule-title">
                BOLEH DIUBAH
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div class="rule-desc" style="display: flex; align-items: center; gap: 10px;">
                    <img src="<?= asset('assets/icons/icon_check_green.svg') ?>" style="width: 12px; height: 10px; flex-shrink: 0;" alt="">
                    <span>Nama, NIM, dan program studi pemohon</span>
                </div>
                <div class="rule-desc" style="display: flex; align-items: center; gap: 10px;">
                    <img src="<?= asset('assets/icons/icon_check_green.svg') ?>" style="width: 12px; height: 10px; flex-shrink: 0;" alt="">
                    <span>Nama perusahaan/instansi mitra dan kota tujuan magang</span>
                </div>
                <div class="rule-desc" style="display: flex; align-items: center; gap: 10px;">
                    <img src="<?= asset('assets/icons/icon_check_green.svg') ?>" style="width: 12px; height: 10px; flex-shrink: 0;" alt="">
                    <span>Rentang periode tanggal pelaksanaan magang</span>
                </div>
                <div class="rule-desc" style="display: flex; align-items: center; gap: 10px;">
                    <img src="<?= asset('assets/icons/icon_check_green.svg') ?>" style="width: 12px; height: 10px; flex-shrink: 0;" alt="">
                    <span>Tanggal pembuatan surat pengantar</span>
                </div>
            </div>
        </div>

        <!-- Section 2: JANGAN DIUBAH -->
        <div style="margin-bottom: 24px;">
            <div class="rule-title">
                JANGAN DIUBAH
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div class="rule-desc" style="display: flex; align-items: center; gap: 10px;">
                    <img src="<?= asset('assets/icons/icon_ban_red.svg') ?>" style="width: 11px; height: 11px; flex-shrink: 0;" alt="">
                    <span>Kop surat kementerian, logo kampus, dan pembatas resmi institusi</span>
                </div>
                <div class="rule-desc" style="display: flex; align-items: center; gap: 10px;">
                    <img src="<?= asset('assets/icons/icon_ban_red.svg') ?>" style="width: 11px; height: 11px; flex-shrink: 0;" alt="">
                    <span>Susunan struktur paragraf permohonan dan klausul penutup baku</span>
                </div>
            </div>
        </div>

        <!-- Section 3: PENANDA SISTEM -->
        <div style="margin-bottom: 24px;">
            <div class="rule-title" style="display: flex; align-items: center; gap: 6px;">
                <img src="<?= asset('assets/icons/icon_system_tag.svg') ?>" style="width: 18px; height: 10px;" alt="">
                <span>PENANDA SISTEM (JANGAN DIHAPUS ATAU DIUBAH)</span>
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 4px; padding: 14px 16px;">
                <div class="rule-desc" style="display: grid; grid-template-columns: 150px 1fr; column-gap: 12px; align-items: center;">
                    <div><code style="background: #F1F5F9; color: #0C7D9E; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: 14px;">{{nomor_surat}}</code></div>
                    <span>Diisi otomatis oleh sistem TU setelah disetujui</span>
                </div>
                <div class="rule-desc" style="display: grid; grid-template-columns: 150px 1fr; column-gap: 12px; align-items: center;">
                    <div><code style="background: #F1F5F9; color: #0C7D9E; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: 14px;">{{ttd_kaprodi}}</code></div>
                    <span>Terisi tanda tangan digital saat Ketua Prodi menyetujui</span>
                </div>
                <div class="rule-desc" style="display: grid; grid-template-columns: 150px 1fr; column-gap: 12px; align-items: center;">
                    <div><code style="background: #F1F5F9; color: #0C7D9E; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: 14px;">{{ttd_kajur}}</code></div>
                    <span>Terisi tanda tangan digital saat Ketua Jurusan menyetujui</span>
                </div>
                <div class="rule-desc" style="display: grid; grid-template-columns: 150px 1fr; column-gap: 12px; align-items: center;">
                    <div><code style="background: #F1F5F9; color: #0C7D9E; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: 14px;">{{qr_verifikasi}}</code></div>
                    <span>QR code kriptografis untuk validasi publik di SIGNET</span>
                </div>
            </div>
        </div>

        <!-- Divider Line -->
        <div class="rule-desc" style="border-top: 1px solid #DDE3EC; padding-top: 14px; margin-bottom: 16px; display: flex; align-items: center; gap: 8px;">
            <img src="<?= asset('assets/icons/icon_doc_standard.svg') ?>" style="width: 14px; height: 18px;" alt="">
            <span><strong>Format Standar:</strong> Times New Roman 12 &bull; Kertas A4 &bull; Simpan sebagai PDF</span>
        </div>

        <!-- Yellow Notice Warning Box (Node #2:299) -->
        <div style="background: rgba(255, 224, 139, 0.25); border: 1px solid #FDE68A; border-radius: 4px; padding: 12px 14px; display: flex; gap: 10px; align-items: flex-start;">
            <img src="<?= asset('assets/icons/icon_warning_note.svg') ?>" style="width: 18px; height: 16px; flex-shrink: 0; margin-top: 2px;" alt="">
            <span style="font-size: 14px; color: #745B00; line-height: 1.5;">
                Jika ada kesalahan format kecil saat pengajuan, admin prodi dapat memperbaikinya terlebih dahulu sebelum berkas diteruskan ke tahap selanjutnya.
            </span>
        </div>
    </div>

    <!-- Card Kanan: Alur Dokumen (Node #2:303, width: 374px) -->
    <div class="card" style="width: 374px; flex-shrink: 0; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.06); display: flex; flex-direction: column;">
        <!-- Header -->
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
            <img src="<?= asset('assets/icons/icon_flow_route.svg') ?>" style="width: 16px; height: 16px;" alt="">
            <span style="font-size: 20px; font-weight: 700; color: #191C1F;">Alur Dokumen</span>
        </div>
        <div style="font-size: 14px; color: #64748B; margin-bottom: 24px;">
            Sesuai pengaturan Prodi <?= e($template['unit_name'] ?? 'Teknik Informatika') ?>
        </div>

        <!-- Stepper List Dinamis Sesuai Alur Dokumen & Figma #2:2 -->
        <div class="figma-stepper-container" style="display: flex; flex-direction: column; gap: 0;">
            <?php foreach ($flowSteps as $idx => $step): 
                $stepNumber = $idx + 1;
                $isLast = ($idx === count($flowSteps) - 1);
                $badge = $step['badge'] ?? null;
            ?>
                <div class="figma-stepper-row">
                    <div class="figma-stepper-axis">
                        <div class="figma-stepper-circle"><?= $stepNumber ?></div>
                        <?php if (!$isLast): ?>
                            <div class="figma-stepper-line"></div>
                        <?php endif; ?>
                    </div>
                    <div class="figma-stepper-content" style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-size: 16px; font-weight: 600; color: #191C1F;"><?= e($step['label']) ?></div>
                            <div style="font-size: 14px; color: #64748B;"><?= e($step['sub']) ?></div>
                        </div>
                        <?php if (!empty($badge)): ?>
                            <?php if ($badge === 'Periksa'): ?>
                                <div class="figma-stepper-badge">
                                    <img src="<?= asset('assets/icons/icon_check_tu.svg') ?>" style="width: 10px; height: 11px;" alt="">
                                    <span><?= e($badge) ?></span>
                                </div>
                            <?php else: ?>
                                <div class="figma-stepper-badge-sign">
                                    <img src="<?= asset('assets/icons/icon_sign_badge.svg') ?>" style="width: 11px; height: 10px;" alt="">
                                    <span><?= e($badge) ?></span>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>
