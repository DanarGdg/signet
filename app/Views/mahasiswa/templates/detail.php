<?php
$template = $template ?? [];
$user = auth_user();

// Resolusi properti template untuk mockup dan aksi
$templateId = (int) ($template['id'] ?? 1);
$docTypeId = (int) ($template['document_type_id'] ?? 1);
$templateName = (string) ($template['name'] ?? 'Detail Template');
$typeCategory = (string) ($template['type_category'] ?? $template['category_badge'] ?? 'Magang');
$versionString = (string) ($template['version'] ?? '2.1');
$updatedAt = !empty($template['updated_at']) ? date('d M Y', strtotime($template['updated_at'])) : '12 Agu 2026';
$fileName = (string) ($template['file_name'] ?? 'template-surat-pengantar-magang-v2.1.docx');
$fileSizeKb = (int) ($template['file_size_kb'] ?? 38);
$unitName = (string) ($template['unit_name'] ?? 'Teknik Informatika');

// Data spesifik jenis dokumen untuk mockup badan surat
$prodiName = $unitName;
if (!str_starts_with($prodiName, 'D4') && !str_starts_with($prodiName, 'D1') && !str_starts_with($prodiName, 'Jurusan')) {
    $prodiName = 'D4 ' . $prodiName;
}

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

    /* Kanvas Dokumen Mockup A4 */
    .document-preview-wrapper {
        background: #EAEEF3;
        border: 1px solid #DDE3EC;
        border-radius: 8px;
        padding: 32px 24px;
        margin-bottom: 24px;
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        overflow-x: auto;
    }

    .document-file-banner {
        width: 100%;
        max-width: 820px;
        background: #FFFFFF;
        border: 1px solid #DCE3EC;
        border-radius: 6px;
        padding: 10px 16px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 14px;
    }

    .document-sheet-viewport {
        display: flex;
        justify-content: center;
        width: 100%;
        transition: transform 0.2s ease;
        transform-origin: top center;
    }

    .document-sheet-a4 {
        width: 794px;
        min-height: 1123px;
        background: #FFFFFF;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
        padding: 48px 56px;
        box-sizing: border-box;
        color: #111827;
        font-family: 'Times New Roman', Times, serif;
        position: relative;
    }

    /* Kop Surat Resmi PNJ & JTIK */
    .kop-container {
        text-align: center;
        margin-bottom: 14px;
        position: relative;
    }
    .kop-instansi {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 13.5px;
        font-weight: 700;
        letter-spacing: 0.5px;
        color: #000000;
        line-height: 1.3;
        text-transform: uppercase;
    }
    .kop-kampus {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 17px;
        font-weight: 800;
        letter-spacing: 0.8px;
        color: #000000;
        line-height: 1.3;
        margin: 2px 0;
        text-transform: uppercase;
    }
    .kop-jurusan {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 14.5px;
        font-weight: 700;
        letter-spacing: 0.5px;
        color: #000000;
        line-height: 1.3;
        text-transform: uppercase;
    }
    .kop-alamat {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 11px;
        color: #333333;
        margin-top: 4px;
        line-height: 1.4;
    }
    .kop-kontak {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10.5px;
        color: #333333;
        line-height: 1.4;
    }
    .kop-divider-double {
        margin-top: 10px;
        border: none;
        border-top: 2.5px solid #000000;
        border-bottom: 1px solid #000000;
        height: 4px;
    }

    /* Konten Surat Mockup */
    .doc-meta-table {
        width: 100%;
        margin-top: 18px;
        font-size: 13px;
        line-height: 1.6;
    }
    .doc-meta-table td {
        vertical-align: top;
        padding: 2px 0;
    }

    .doc-title-block {
        text-align: center;
        margin: 20px 0 16px 0;
    }
    .doc-title-text {
        font-size: 15px;
        font-weight: bold;
        text-decoration: underline;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-block;
    }
    .doc-nomor-surat {
        font-size: 13px;
        margin-top: 4px;
        font-family: 'Courier New', Courier, monospace;
        font-weight: bold;
    }

    .doc-body-paragraph {
        font-size: 13px;
        line-height: 1.7;
        text-align: justify;
        margin-bottom: 14px;
    }

    .doc-student-data-table {
        width: 100%;
        margin: 12px 0 16px 20px;
        font-size: 13px;
        line-height: 1.8;
    }
    .doc-student-data-table td {
        vertical-align: middle;
        padding: 3px 0;
    }

    /* Penanda Bidang Mahasiswa (Biru Lembut) */
    .field-tag-student {
        background: #E0F2FE;
        color: #0369A1;
        border: 1px dashed #7DD3FC;
        padding: 2px 8px;
        border-radius: 4px;
        font-family: 'Times New Roman', Times, serif;
        font-weight: 600;
        font-size: 13px;
        display: inline-block;
    }

    /* Penanda Sistem Kriptografis (Monospace Abu / Biru) */
    .field-tag-system {
        background: #F1F5F9;
        color: #0C7D9E;
        border: 1px solid #CBD5E1;
        padding: 2px 8px;
        border-radius: 4px;
        font-family: 'Courier New', Courier, monospace;
        font-weight: bold;
        font-size: 12.5px;
        display: inline-block;
    }

    /* Blok Penandatangan */
    .doc-signature-grid {
        display: flex;
        justify-content: space-between;
        margin-top: 28px;
        font-size: 13px;
        line-height: 1.4;
    }
    .signature-column {
        width: 45%;
    }

    /* Bilah Kontrol Bawah & Legenda */
    .preview-canvas-controls {
        width: 100%;
        max-width: 820px;
        margin-top: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        background: #FFFFFF;
        border: 1px solid #DCE3EC;
        border-radius: 6px;
        padding: 10px 18px;
    }

    .canvas-legend-group {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
        font-size: 13px;
    }
    .canvas-legend-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .legend-color-box {
        width: 14px;
        height: 14px;
        border-radius: 3px;
    }

    .canvas-zoom-group {
        display: flex;
        align-items: center;
        gap: 6px;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 6px;
        padding: 2px 6px;
    }
    .btn-zoom {
        background: transparent;
        border: none;
        color: #475569;
        width: 28px;
        height: 28px;
        font-size: 16px;
        font-weight: 700;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 4px;
        transition: background 0.2s;
    }
    .btn-zoom:hover {
        background: #E2E8F0;
        color: #0F172A;
    }
    .zoom-level-text {
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        min-width: 44px;
        text-align: center;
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
        <a href="<?= base_url('/templates/' . $templateId . '/download') ?>" class="btn-detail-download">
            <img src="<?= asset('assets/icons/icon_unduh_btn.svg') ?>" style="width: 13px; height: 13px;" alt="">
            <span>Unduh Template</span>
        </a>
    </div>
</div>

<!-- Lembar Kanvas Pratinjau Dokumen Mockup A4 Resmi Sesuai Figma #2:2 -->
<div class="document-preview-wrapper">

    <!-- Bilah Informasi Berkas Asli -->
    <div class="document-file-banner">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 32px; height: 32px; background: #E0F2FE; border-radius: 6px; display: flex; align-items: center; justify-content: center;">
                <img src="<?= asset('assets/icons/figma_doc_mini_gray.svg') ?>" style="width: 14px; height: 16px;" alt="">
            </div>
            <div>
                <div style="font-weight: 600; color: #0F172A;"><?= e($fileName) ?></div>
                <div style="font-size: 12px; color: #64748B;">Format Microsoft Word (.docx) &bull; <?= e((string)$fileSizeKb) ?> KB &bull; Dilengkapi penanda otomatis</div>
            </div>
        </div>
        <div>
            <a href="<?= base_url('/templates/' . $templateId . '/download') ?>" style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #0C7D9E; text-decoration: none;">
                <img src="<?= asset('assets/icons/icon_download.svg') ?>" style="width: 12px; height: 12px;" alt="">
                <span>Unduh Berkas Mentah</span>
            </a>
        </div>
    </div>

    <!-- Lembar Dokumen Mockup A4 Presisi -->
    <div class="document-sheet-viewport" id="documentSheetViewport">
        <div class="document-sheet-a4" id="documentSheetA4">

            <!-- KOP RESMI PNJ & JTIK -->
            <div class="kop-container">
                <div class="kop-instansi">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</div>
                <div class="kop-kampus">POLITEKNIK NEGERI JAKARTA</div>
                <div class="kop-jurusan">JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER</div>
                <div class="kop-alamat">Jalan Prof. DR. G. A. Siwabessy, Kampus UI, Depok 16425</div>
                <div class="kop-kontak">Telepon (021) 7270036, Laman: http://www.pnj.ac.id, Posel: humas@pnj.ac.id</div>
                <hr class="kop-divider-double">
            </div>

            <!-- TABEL META SURAT (Nomor, Lampiran, Perihal & Tanggal) -->
            <table class="doc-meta-table">
                <tr>
                    <td style="width: 90px;">Nomor</td>
                    <td style="width: 15px;">:</td>
                    <td><span class="field-tag-system">{{nomor_surat}}</span></td>
                    <td style="text-align: right; width: 220px;">Depok, <?= date('d F Y') ?></td>
                </tr>
                <tr>
                    <td>Lampiran</td>
                    <td>:</td>
                    <td>-</td>
                    <td></td>
                </tr>
                <tr>
                    <td>Perihal</td>
                    <td>:</td>
                    <td><strong>Permohonan Praktik Kerja Lapangan (PKL) / Magang</strong></td>
                    <td></td>
                </tr>
            </table>

            <!-- TUJUAN SURAT -->
            <div style="margin: 20px 0 16px 0; font-size: 13px; line-height: 1.6;">
                Yth. Pimpinan Perusahaan / Instansi Mitra<br>
                <span class="field-tag-student">[Nama Instansi / Perusahaan Tujuan]</span><br>
                di <span class="field-tag-student">[Kota Tujuan Magang]</span>
            </div>

            <!-- PARAGRAF PEMBUKA -->
            <div class="doc-body-paragraph">
                Dengan hormat, sehubungan dengan kurikulum akademik Politeknik Negeri Jakarta yang mewajibkan mahasiswa untuk melaksanakan Praktik Kerja Lapangan (PKL) / Magang industri guna mengaplikasikan keilmuan secara komprehensif, maka dengan ini kami mengajukan permohonan agar mahasiswa kami:
            </div>

            <!-- BLOK IDENTITAS MAHASISWA DENGAN PENANDA BIRU JELAS -->
            <table class="doc-student-data-table">
                <tr>
                    <td style="width: 170px;">Nama Mahasiswa</td>
                    <td style="width: 15px;">:</td>
                    <td><span class="field-tag-student">[Nama Mahasiswa]</span></td>
                </tr>
                <tr>
                    <td>Nomor Induk Mahasiswa (NIM)</td>
                    <td>:</td>
                    <td><span class="field-tag-student">[NIM]</span></td>
                </tr>
                <tr>
                    <td>Program Studi</td>
                    <td>:</td>
                    <td><span class="field-tag-student">[Program Studi]</span></td>
                </tr>
                <tr>
                    <td>Rencana Periode Pelaksanaan</td>
                    <td>:</td>
                    <td><span class="field-tag-student">[Periode Magang]</span></td>
                </tr>
            </table>

            <!-- PARAGRAF PENUTUP -->
            <div class="doc-body-paragraph">
                dapat diberikan kesempatan untuk melaksanakan kegiatan magang pada instansi/perusahaan yang Bapak/Ibu pimpin. Demikian surat pengantar ini kami sampaikan, atas perhatian dan kerja sama yang baik kami ucapkan terima kasih.
            </div>

            <!-- BLOK TANDA TANGAN PEJABAT STRUKTURAL & VALIDASI QR -->
            <div class="doc-signature-grid">
                <!-- Tanda Tangan Kiri: Kaprodi -->
                <div class="signature-column">
                    <div>Mengetahui,</div>
                    <div style="font-weight: bold; margin-bottom: 8px;">Kepala Program Studi <?= e($unitName) ?></div>
                    <div style="height: 68px; display: flex; align-items: center; justify-content: flex-start;">
                        <span class="field-tag-system">{{ttd_kaprodi}}</span>
                    </div>
                    <div style="font-weight: bold; text-decoration: underline; margin-top: 4px;">Bambang Warsuta, S.Kom., M.T.I.</div>
                    <div style="font-size: 11.5px; color: #4B5563;">NIP 197300781002045008</div>
                </div>

                <!-- Tanda Tangan Kanan: Kajur JTIK -->
                <div class="signature-column" style="text-align: left; padding-left: 20px;">
                    <div>Mengesahkan,</div>
                    <div style="font-weight: bold; margin-bottom: 8px;">Ketua Jurusan TIK</div>
                    <div style="height: 68px; display: flex; align-items: center; justify-content: flex-start;">
                        <span class="field-tag-system">{{ttd_kajur}}</span>
                    </div>
                    <div style="font-weight: bold; text-decoration: underline; margin-top: 4px;">Dr. Hata Maulana, S.Si., M.T.</div>
                    <div style="font-size: 11.5px; color: #4B5563;">NIP 197905042006041002</div>
                </div>
            </div>

            <!-- BLOK QR CODE VERIFIKASI KEABSAHAN (BAGIAN BAWAH) -->
            <div style="margin-top: 40px; padding-top: 14px; border-top: 1px dashed #CBD5E1; display: flex; align-items: center; justify-content: space-between;">
                <div style="font-size: 11px; color: #64748B; max-width: 460px; line-height: 1.4;">
                    Dokumen ini diterbitkan secara elektronik melalui SIGNET Politeknik Negeri Jakarta. Validasi keaslian dokumen dapat dipindai melalui kode QR di samping atau mengunjungi tautan verifikasi resmi.
                </div>
                <div style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
                    <div style="width: 58px; height: 58px; border: 1px solid #CBD5E1; border-radius: 4px; display: flex; align-items: center; justify-content: center; background: #F8FAFC;">
                        <img src="<?= asset('assets/icons/figma_qr_mockup.svg') ?>" style="width: 44px; height: 44px;" alt="QR Code">
                    </div>
                    <span class="field-tag-system" style="font-size: 10px; padding: 1px 4px;">{{qr_verifikasi}}</span>
                </div>
            </div>

        </div>
    </div>

    <!-- Bilah Kontrol Bawah Kanvas: Legenda Warna & Zoom Controls -->
    <div class="preview-canvas-controls">
        <!-- Legenda Warna -->
        <div class="canvas-legend-group">
            <div class="canvas-legend-item">
                <div class="legend-color-box" style="background: #E0F2FE; border: 1px dashed #7DD3FC;"></div>
                <span style="color: #334155; font-weight: 500;">Bagian yang diisi mahasiswa (Edit di Word)</span>
            </div>
            <div class="canvas-legend-item">
                <div class="legend-color-box" style="background: #F1F5F9; border: 1px solid #CBD5E1;"></div>
                <span style="color: #334155; font-weight: 500;">Diisi Sistem (Jangan Dihapus / Diubah)</span>
            </div>
        </div>

        <!-- Tombol Zoom (- / 100% / +) -->
        <div class="canvas-zoom-group">
            <button type="button" class="btn-zoom" id="btnZoomOut" title="Perkecil Kanvas" onclick="zoomCanvas(-0.1)">&minus;</button>
            <span class="zoom-level-text" id="zoomLevelText">100%</span>
            <button type="button" class="btn-zoom" id="btnZoomIn" title="Perbesar Kanvas" onclick="zoomCanvas(0.1)">&plus;</button>
            <button type="button" class="btn-zoom" title="Reset Zoom" onclick="resetCanvasZoom()" style="font-size: 12px; width: auto; padding: 0 6px;">Reset</button>
        </div>
    </div>

</div>

<!-- Interactive Zoom Logic Script -->
<script>
    let currentScale = 1.0;
    const minScale = 0.6;
    const maxScale = 1.4;

    function applyZoom() {
        const viewport = document.getElementById('documentSheetViewport');
        const zoomText = document.getElementById('zoomLevelText');
        if (viewport) {
            viewport.style.transform = `scale(${currentScale})`;
            // Adjust margin bottom to avoid layout collapse when scaled
            const extraHeight = (document.getElementById('documentSheetA4').offsetHeight * (currentScale - 1));
            viewport.style.marginBottom = currentScale > 1 ? `${extraHeight}px` : '0px';
        }
        if (zoomText) {
            zoomText.textContent = `${Math.round(currentScale * 100)}%`;
        }
    }

    function zoomCanvas(delta) {
        let newScale = Math.round((currentScale + delta) * 10) / 10;
        if (newScale >= minScale && newScale <= maxScale) {
            currentScale = newScale;
            applyZoom();
        }
    }

    function resetCanvasZoom() {
        currentScale = 1.0;
        applyZoom();
    }
</script>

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
