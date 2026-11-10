<?php
$template = $template ?? [];
$user = auth_user();
?>

<style>
    .btn-detail-outline,
    .btn-detail-primary {
        font-size: 16px !important;
        padding: 10px 20px !important;
    }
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
</style>

<!-- Top Header Section (Figma Node #2:88) -->
<div class="template-detail-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
    <!-- Title & Metadata Badges -->
    <div>
        <h1 style="font-size: 28px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0;">
            <?= e($template['name'] ?? 'Detail Template') ?>
        </h1>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span style="background: #CFF4FC; color: #0C7D9E; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                <?= e($template['type_category'] ?? 'Magang') ?>
            </span>
            <span style="background: #E9EEF5; color: #64748B; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                Versi <?= e((string)($template['version'] ?? '2.1')) ?>
            </span>
            <span style="background: #E9EEF5; color: #64748B; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                Diperbarui <?= date('d M Y', strtotime($template['updated_at'] ?? 'now')) ?>
            </span>
        </div>
    </div>

    <!-- 3 Action Buttons (Figma Node #2:99) -->
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <!-- Button 1: Kembali -->
        <a href="<?= base_url('/templates') ?>" class="btn-detail-outline">
            <img src="<?= asset('assets/icons/icon_arrow_left.svg') ?>" style="width: 12px; height: 12px;" alt="">
            <span>Kembali</span>
        </a>

        <!-- Button 2: Ajukan dengan Jenis Ini -->
        <a href="<?= base_url('/submissions/create?template_id=' . ($template['id'] ?? 1)) ?>" class="btn-detail-outline">
            <span>Ajukan dengan Jenis Ini</span>
            <img src="<?= asset('assets/icons/icon_arrow_right.svg') ?>" style="width: 12px; height: 12px;" alt="">
        </a>

        <!-- Button 3: Unduh Template -->
        <a href="<?= base_url('/templates/' . ($template['id'] ?? 1) . '/download') ?>" class="btn-detail-primary">
            <img src="<?= asset('assets/icons/icon_download.svg') ?>" style="width: 14px; height: 14px; filter: brightness(0) invert(1);" alt="">
            <span>Unduh Template</span>
        </a>
    </div>
</div>

<!-- Full-Width Document Preview Card (Figma Node #2:112 - #2:113) -->
<!-- Menggunakan native browser document viewer melalui iframe sesuai instruksi user -->
<div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 20px; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.06); margin-bottom: 24px;">
    <iframe 
        src="<?= asset('assets/docs/sample_template.pdf') ?>#toolbar=1&navpanes=0" 
        style="width: 100%; height: 650px; border: 1px solid #DDE3EC; border-radius: 4px; background: #525659;" 
        type="application/pdf"
    ></iframe>
    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; font-size: 14px; color: #64748B;">
        <span>Pratinjau Dokumen Resmi SIGNET (Format PDF)</span>
        <a href="<?= asset('assets/docs/sample_template.pdf') ?>" target="_blank" style="color: #0C7D9E; font-weight: 500; font-size: 14px">
            Buka di jendela penuh &nearr;
        </a>
    </div>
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

        <!-- 5-Step Stepper List (Node #2:310 - #2:371) -->
        <div class="figma-stepper-container" style="display: flex; flex-direction: column; gap: 0;">
            
            <!-- Step 1: Diajukan -->
            <div class="figma-stepper-row">
                <div class="figma-stepper-axis">
                    <div class="figma-stepper-circle">1</div>
                    <div class="figma-stepper-line"></div>
                </div>
                <div class="figma-stepper-content">
                    <div style="font-size: 16px; font-weight: 600; color: #191C1F;">Diajukan</div>
                    <div style="font-size: 14px; color: #64748B;">Anda</div>
                </div>
            </div>

            <!-- Step 2: Diperiksa TU -->
            <div class="figma-stepper-row">
                <div class="figma-stepper-axis">
                    <div class="figma-stepper-circle">2</div>
                    <div class="figma-stepper-line"></div>
                </div>
                <div class="figma-stepper-content" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="font-size: 16px; font-weight: 600; color: #191C1F;">Diperiksa TU</div>
                        <div style="font-size: 14px; color: #64748B;">Admin Prodi TI</div>
                    </div>
                    <div class="figma-stepper-badge">
                        <img src="<?= asset('assets/icons/icon_check_tu.svg') ?>" style="width: 10px; height: 11px;" alt="">
                        <span>Periksa</span>
                    </div>
                </div>
            </div>

            <!-- Step 3: Kaprodi -->
            <div class="figma-stepper-row">
                <div class="figma-stepper-axis">
                    <div class="figma-stepper-circle">3</div>
                    <div class="figma-stepper-line"></div>
                </div>
                <div class="figma-stepper-content" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="font-size: 16px; font-weight: 600; color: #191C1F;">Kaprodi</div>
                        <div style="font-size: 14px; color: #64748B;">Teknik Informatika</div>
                    </div>
                    <div class="figma-stepper-badge">
                        <img src="<?= asset('assets/icons/icon_sign_badge.svg') ?>" style="width: 11px; height: 10px;" alt="">
                        <span>Tanda Tangan</span>
                    </div>
                </div>
            </div>

            <!-- Step 4: Kajur -->
            <div class="figma-stepper-row">
                <div class="figma-stepper-axis">
                    <div class="figma-stepper-circle">4</div>
                    <div class="figma-stepper-line"></div>
                </div>
                <div class="figma-stepper-content" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="font-size: 16px; font-weight: 600; color: #191C1F;">Kajur</div>
                        <div style="font-size: 14px; color: #64748B;">JTIK</div>
                    </div>
                    <div class="figma-stepper-badge">
                        <img src="<?= asset('assets/icons/icon_sign_badge.svg') ?>" style="width: 11px; height: 10px;" alt="">
                        <span>Tanda Tangan</span>
                    </div>
                </div>
            </div>

            <!-- Step 5: Selesai -->
            <div class="figma-stepper-row">
                <div class="figma-stepper-axis">
                    <div class="figma-stepper-circle">5</div>
                </div>
                <div class="figma-stepper-content">
                    <div style="font-size: 16px; font-weight: 600; color: #191C1F;">Selesai</div>
                    <div style="font-size: 14px; color: #64748B;">Dokumen dapat diunduh</div>
                </div>
            </div>

        </div>
    </div>

</div>