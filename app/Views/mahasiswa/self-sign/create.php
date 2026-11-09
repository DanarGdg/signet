<?php
$user = $user ?? auth_user();
$step = (int) ($step ?? 1);
$docDraft = $docDraft ?? [
    'file_name'  => 'Surat_Pernyataan_Kesanggupan_Magang.pdf',
    'file_size'  => '245 KB',
    'file_url'   => '/assets/docs/sample_template.pdf',
    'page'       => 1,
    'position'   => 'bottom_left',
    'has_marker' => false,
    'uploaded'   => false,
];

$pdfUrl = base_url($docDraft['file_url'] ?? '/assets/docs/sample_template.pdf');
$finalPdfUrl = !empty($docDraft['final_pdf_url']) ? $docDraft['final_pdf_url'] : $pdfUrl;
$trackingCode = $_GET['code'] ?? 'TS/' . date('Y') . '/0413';
$hasMarker = !empty($docDraft['has_marker']);
$isUploaded = !empty($docDraft['uploaded']);
$openPinModalOnLoad = (isset($_GET['modal']) && $_GET['modal'] === 'pin');

$sigImgSrc = asset('assets/icons/figma_sig_aulia.svg?v=2');
if (!empty($user['signature_image']) && $user['signature_image'] !== 'storage/uploads/signatures/sample-preview.png') {
    $sigImgSrc = asset($user['signature_image']);
} elseif (file_exists(BASE_PATH . '/public/storage/uploads/signatures/sig_1_1793888155.png')) {
    $sigImgSrc = asset('storage/uploads/signatures/sig_1_1793888155.png');
}
?>

<div class="selfsign-page wizard-page" data-page="self-sign-wizard" data-step="<?= $step ?>" data-has-marker="<?= $hasMarker ? '1' : '0' ?>">
    <!-- Top Header: Title & Subtitle (1:1 Figma Nodes 7:1929, 11:2342, 15:3125, 17:3642) -->
    <div class="selfsign-header" style="margin-bottom: 8px;">
        <div class="selfsign-title-group">
            <h1 class="selfsign-title">Tandatangani Dokumen</h1>
            <p class="selfsign-subtitle">Ikuti empat langkah untuk menandatangani dokumen Anda sendiri.</p>
        </div>
    </div>
    <div class="selfsign-accent-bar" style="margin-bottom: 24px;"></div>

    <!-- ================================================================= -->
    <!-- STEPPER CARD 4 TAHAP (1:1 Figma Nodes 7:1937, 11:2350, 15:3120, 17:3630) -->
    <!-- ================================================================= -->
    <div class="wizard-stepper-card" id="wizardStepperCard" style="margin-bottom: 24px;">
        <!-- Step 1: Unggah PDF -->
        <div class="stepper-step" id="stepperNode1" data-step-num="1">
            <div class="stepper-circle-wrapper">
                <div class="stepper-circle-outer" id="stepperOuter1">
                    <div class="stepper-circle-inner" id="stepperInner1">1</div>
                </div>
                <div class="stepper-line" id="stepperLine1"></div>
            </div>
            <p class="stepper-label-title" id="stepperTitle1">Unggah PDF</p>
            <p class="stepper-label-sub" id="stepperSub1">Sedang dikerjakan</p>
        </div>

        <!-- Step 2: Pilih posisi -->
        <div class="stepper-step" id="stepperNode2" data-step-num="2">
            <div class="stepper-circle-wrapper">
                <div class="stepper-circle-outer" id="stepperOuter2">
                    <div class="stepper-circle-inner" id="stepperInner2">2</div>
                </div>
                <div class="stepper-line" id="stepperLine2"></div>
            </div>
            <p class="stepper-label-title" id="stepperTitle2">Pilih posisi</p>
            <p class="stepper-label-sub" id="stepperSub2">Berikutnya</p>
        </div>

        <!-- Step 3: Konfirmasi PIN -->
        <div class="stepper-step" id="stepperNode3" data-step-num="3">
            <div class="stepper-circle-wrapper">
                <div class="stepper-circle-outer" id="stepperOuter3">
                    <div class="stepper-circle-inner" id="stepperInner3">3</div>
                </div>
                <div class="stepper-line" id="stepperLine3"></div>
            </div>
            <p class="stepper-label-title" id="stepperTitle3">Konfirmasi PIN</p>
            <p class="stepper-label-sub" id="stepperSub3">Berikutnya</p>
        </div>

        <!-- Step 4: Selesai -->
        <div class="stepper-step" id="stepperNode4" data-step-num="4">
            <div class="stepper-circle-wrapper">
                <div class="stepper-circle-outer" id="stepperOuter4">
                    <div class="stepper-circle-inner" id="stepperInner4">4</div>
                </div>
            </div>
            <p class="stepper-label-title" id="stepperTitle4">Selesai</p>
            <p class="stepper-label-sub" id="stepperSub4">Akhir</p>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- TAHAP 1: UNGGAH PDF (1:1 Figma Nodes 7:1928 Unconfigured & 7:2130 Configured) -->
    <!-- ================================================================= -->
    <div id="wizardStepPanel1" class="wizard-step-panel" style="<?= $step === 1 ? 'display: block;' : 'display: none;' ?> width: 100%;">
        <form action="<?= base_url('/self-sign/upload') ?>" method="POST" enctype="multipart/form-data" id="formUploadPdf" onsubmit="return handleStep1Submit(event)">
            <?= csrf_field() ?>
            <input type="hidden" name="has_marker" id="inputHasMarker" value="<?= $hasMarker ? '1' : '0' ?>">
            <input type="file" name="document_file" id="inputPdfFile" accept="application/pdf,.pdf" style="display: none;" onchange="handleFileChange(event)">

            <div style="display: flex; gap: 24px; align-items: flex-start; width: 100%;">
                <!-- Kolom Kiri: Card Unggah Dokumen + Tombol Bawah -->
                <div style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 20px;">
                    <div class="selfsign-card" style="padding: 24px; display: flex; flex-direction: column; gap: 24px;">
                        <h2 class="selfsign-card-title" style="margin: 0; font-size: 20px;">Unggah dokumen</h2>

                        <!-- STATE A: Unconfigured Empty Dropzone (1:1 Figma Node 7:1985) -->
                        <div id="step1DropzoneEmpty" 
                             onclick="document.getElementById('inputPdfFile').click()"
                             ondragover="event.preventDefault(); this.classList.add('dragover');"
                             ondragleave="this.classList.remove('dragover');"
                             ondrop="handleFileDrop(event)"
                             style="<?= $isUploaded ? 'display: none;' : 'display: flex;' ?> background: #F5FAFC; border: 2px dashed #9DD3E3; border-radius: 12px; padding: 34px 24px; flex-direction: column; align-items: center; justify-content: center; gap: 20px; cursor: pointer; box-sizing: border-box;">
                            <div style="width: 64px; height: 64px; display: flex; align-items: center; justify-content: center;">
                                <img src="<?= asset('assets/icons/figma_dropzone_cloud.svg?v=2') ?>" alt="" style="width: 77px; height: 56px; display: block;">
                            </div>
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center;">
                                <p style="font-size: 16px; font-weight: 500; color: #0B1F3A; margin: 0;">
                                    Tarik &amp; lepas berkas PDF di sini, atau 
                                    <span style="color: #0C7D9E; font-weight: 700; text-decoration: underline;">Pilih Berkas</span>
                                </p>
                                <p style="font-size: 12px; font-weight: 400; color: #5B6B82; margin: 0;">
                                    Format PDF saja, ukuran maksimal 10 MB.
                                </p>
                            </div>
                        </div>

                        <!-- STATE B: Configured Uploaded File Card (1:1 Figma Node 7:2187) -->
                        <div id="step1FileCard" style="<?= $isUploaded ? 'display: flex;' : 'display: none;' ?> background: #F9FAFC; border: 1px solid #DDE3EC; border-radius: 4px; padding: 20px; align-items: center; justify-content: space-between; box-sizing: border-box;">
                            <div style="display: flex; align-items: center; gap: 16px; min-width: 0;">
                                <img src="<?= asset('assets/icons/figma_pdf_red.svg?v=2') ?>" alt="PDF" style="width: 45px; height: 45px; flex-shrink: 0; display: block;">
                                <div style="display: flex; flex-direction: column; gap: 6px; min-width: 0;">
                                    <p id="step1FileName" style="font-size: 16px; font-weight: 700; color: #0B1F3A; margin: 0; word-break: break-all;">
                                        <?= e($docDraft['file_name'] ?? 'Surat_Pernyataan_Kesanggupan_Magang.pdf') ?>
                                    </p>
                                    <p id="step1FileMeta" style="font-size: 12px; font-weight: 400; color: #5B6B82; margin: 0;">
                                        <?= e($docDraft['file_size'] ?? '245 KB') ?> • 1 halaman
                                    </p>
                                    <div style="display: flex; align-items: center; gap: 10px; padding-top: 6px; flex-wrap: wrap;">
                                        <!-- Badge 1: Berkas sesuai -->
                                        <span style="background: #DCFCE7; padding: 4px 10px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <img src="<?= asset('assets/icons/figma_badge_check_green.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                                            <span style="font-size: 12px; font-weight: 700; color: #15803D;">Berkas sesuai</span>
                                        </span>
                                        <!-- Badge 2: Penanda {{ttd_saya}} terdeteksi (clickable to toggle marker state for testing) -->
                                        <button type="button" id="step1MarkerBadge" onclick="toggleMarkerMode()" title="Klik untuk beralih simulasi Penanda Ditemukan / Tidak Ditemukan" style="background: #E6F4F8; padding: 4px 10px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px; border: none; cursor: pointer;">
                                            <img src="<?= asset('assets/icons/figma_badge_info_teal.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                                            <span id="step1MarkerBadgeText" style="font-size: 12px; font-weight: 700; color: #064559;">
                                                Penanda <span style="font-family: 'IBM Plex Mono', monospace;">{{ttd_saya}}</span> terdeteksi
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; align-items: center; gap: 12px; flex-shrink: 0; margin-left: 16px;">
                                <button type="button" onclick="document.getElementById('inputPdfFile').click()" style="font-size: 14px; font-weight: 700; color: #0C7D9E; text-decoration: underline; background: none; border: none; cursor: pointer; padding: 0;">
                                    Ganti berkas
                                </button>
                                <button type="button" onclick="clearSelectedFile()" title="Hapus berkas" style="width: 36px; height: 36px; border-radius: 8px; background: transparent; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; padding: 0;">
                                    <img src="<?= asset('assets/icons/figma_trash_red.svg?v=2') ?>" alt="Hapus" style="width: 36px; height: 36px; display: block;">
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi Bawah Tahap 1 (1:1 Figma Node 7:2006 & 7:2213) -->
                    <div style="display: flex; justify-content: flex-end; align-items: center; gap: 12px;">
                        <a href="<?= base_url('/self-sign') ?>" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 4px; font-size: 14px; font-weight: 700; color: #0C7D9E; text-decoration: none;">
                            <img src="<?= asset('assets/icons/figma_arrow_back_teal.svg?v=2') ?>" alt="" style="width: 8px; height: 8px; display: block;">
                            <span>Batal</span>
                        </a>
                        <button type="submit" id="btnStep1Next" <?= $isUploaded ? '' : 'disabled' ?> style="<?= $isUploaded ? 'background: #0C7D9E; color: #FFFFFF; cursor: pointer;' : 'background: #C7D2E0; color: #8A97AB; cursor: not-allowed;' ?> display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 4px; font-size: 14px; font-weight: 700; border: none;">
                            <span>Lanjut ke Posisi</span>
                            <img id="btnStep1NextIcon" src="<?= asset($isUploaded ? 'assets/icons/figma_arrow_next_white.svg?v=2' : 'assets/icons/figma_arrow_next_disabled.svg?v=2') ?>" alt="" style="width: 8px; height: 8px; display: block;">
                        </button>
                    </div>
                </div>

                <!-- Kolom Kanan (Width 301.53px): Card Tips & Ketentuan Berkas (1:1 Figma Node 7:2015) -->
                <div style="width: 301.53px; flex-shrink: 0; display: flex; flex-direction: column; gap: 16px;">
                    <!-- CARD 1: Tips Posisi Tanda Tangan (Figma Node 7:2016) -->
                    <div class="selfsign-card" style="padding: 20px; display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="background: #E6F4F8; border-radius: 8px; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <img src="<?= asset('assets/icons/figma_tips_info.svg?v=2') ?>" alt="" style="width: 13.33px; height: 13.33px; display: block;">
                            </div>
                            <h3 style="font-size: 16px; font-weight: 700; color: #064559; margin: 0;">Tips posisi tanda tangan</h3>
                        </div>
                        <p style="font-size: 14px; color: #5B6B82; line-height: 22.4px; margin: 0;">
                            Ingin posisi yang tepat? Tulis penanda <span style="background: #F5F6FA; color: #0C7D9E; font-family: 'IBM Plex Mono', monospace; font-weight: 700; padding: 2px 6px; border-radius: 4px;">{{ttd_saya}}</span> di dokumen sebelum dijadikan PDF. Sistem akan menaruh tanda tangan Anda di tempat itu secara otomatis.
                        </p>
                    </div>

                    <!-- CARD 2: Ketentuan Berkas (Figma Node 7:2029) -->
                    <div class="selfsign-card" style="padding: 20px; display: flex; flex-direction: column; gap: 12px;">
                        <h3 style="font-size: 16px; font-weight: 700; color: #064559; margin: 0;">Ketentuan berkas</h3>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="background: #0C7D9E; border-radius: 4px; width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <img src="<?= asset('assets/icons/figma_check_white_small.svg?v=2') ?>" alt="" style="width: 6.75px; height: 4.67px; display: block;">
                            </div>
                            <span style="font-size: 14px; color: #0B1F3A; line-height: 20px;">Format PDF, maksimal 10 MB.</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="background: #0C7D9E; border-radius: 4px; width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <img src="<?= asset('assets/icons/figma_check_white_small.svg?v=2') ?>" alt="" style="width: 6.75px; height: 4.67px; display: block;">
                            </div>
                            <span style="font-size: 14px; color: #0B1F3A; line-height: 20px;">Berkas tidak dilindungi kata sandi.</span>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- ================================================================= -->
    <!-- TAHAP 2: PILIH POSISI (1:1 Figma Nodes 11:2341 & 12:2695)         -->
    <!-- ================================================================= -->
    <div id="wizardStepPanel2" class="wizard-step-panel" style="<?= $step === 2 ? 'display: flex;' : 'display: none;' ?> flex-direction: column; gap: 24px; width: 100%;">
        <!-- TOP CARD: Pratinjau template (1:1 Figma Node 11:2391 & 12:2745) -->
        <div class="selfsign-card" style="padding: 29px; display: flex; flex-direction: column; gap: 16px; width: 100%; box-sizing: border-box;">
            <div style="border-bottom: 1px solid #DDE3EC; padding-bottom: 16px; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <h2 class="selfsign-card-title" style="margin: 0; font-size: 20px;">Pratinjau template</h2>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <img src="<?= asset('assets/icons/figma_doc_mini_gray.svg?v=2') ?>" alt="" style="width: 12px; height: 15px; display: block;">
                        <span class="pdf-meta-label" style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; color: #6F787E;">
                            <?= e($docDraft['file_name'] ?? 'Surat_Pernyataan_Kesanggupan_Magang.pdf') ?> · <?= e($docDraft['file_size'] ?? '245 KB') ?>
                        </span>
                    </div>
                </div>

                <!-- Right Status Badge (Klik untuk beralih antara Penanda Tidak Ditemukan 11:2341 & Penanda Ditemukan 12:2695) -->
                <div>
                    <button type="button" id="badgeStep2NotFound" onclick="toggleMarkerMode()" title="Klik untuk beralih ke mode Penanda Ditemukan" style="<?= $hasMarker ? 'display: none;' : 'display: inline-flex;' ?> background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 7px 13px; align-items: center; gap: 6px; cursor: pointer;">
                        <img src="<?= asset('assets/icons/figma_eye_preview.svg?v=2') ?>" alt="" style="width: 16.5px; height: 11.25px; display: block;">
                        <span style="font-size: 12px; font-weight: 600; color: #0C7D9E;">Pratinjau</span>
                    </button>

                    <button type="button" id="badgeStep2Found" onclick="toggleMarkerMode()" title="Klik untuk beralih ke mode Penanda Tidak Ditemukan" style="<?= $hasMarker ? 'display: inline-flex;' : 'display: none;' ?> background: #DCFCE7; border: 1px solid #86EFAC; border-radius: 4px; padding: 7px 13px; align-items: center; gap: 6px; cursor: pointer;">
                        <img src="<?= asset('assets/icons/figma_badge_sesuai_check.svg?v=2') ?>" alt="" style="width: 12.5px; height: 12.1px; display: block;">
                        <span style="font-size: 12px; font-weight: 600; color: #15803D;">Sesuai penanda</span>
                    </button>
                </div>
            </div>

            <!-- Grey Canvas Container with REAL PDF Viewer + Live Signature & QR Position Overlay -->
            <div style="background: #6F787E; min-height: 620px; padding: 28px; display: flex; align-items: center; justify-content: center; position: relative; border-radius: 2px; box-sizing: border-box;">
                <div style="position: relative; width: 100%; max-width: 860px; height: 640px; background: #FFFFFF; box-shadow: 0px 8px 16px rgba(0, 0, 0, 0.16); border-radius: 2px; overflow: hidden;">
                    <iframe id="pdfFrameStep2" src="<?= e($pdfUrl) ?>" type="application/pdf" class="pdf-viewer-frame" style="width: 100%; height: 100%; border: none; display: block;"></iframe>

                    <!-- Floating Signature & QR Overlay Bar (1:1 Figma Node 11:2441 / 12:2792) -->
                    <div id="overlayBarStep2" style="position: absolute; left: 28px; right: 28px; bottom: 20px; display: flex; align-items: flex-end; justify-content: space-between; pointer-events: none; z-index: 10;">
                        <!-- Signature Box (Posisi Terpilih / {{ttd_saya}}) -->
                        <div id="sigBoxStep2" style="background: rgba(230, 244, 248, 0.92); border: 2px dashed #0C7D9E; border-radius: 8px; padding: 14px 18px; width: 220px; position: relative; display: flex; flex-direction: column; align-items: center; text-align: center; box-sizing: border-box; pointer-events: auto; box-shadow: 0 4px 12px rgba(11, 31, 58, 0.12);">
                            <span id="sigBoxBadgeStep2" style="position: absolute; top: -11px; left: 10px; background: #0C7D9E; color: #FFFFFF; font-family: 'IBM Plex Mono', monospace; font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 4px;">
                                <?= $hasMarker ? '{{ttd_saya}}' : 'Posisi Terpilih' ?>
                            </span>
                            <p class="sig-date-text" style="font-size: 11px; color: #475569; margin: 0 0 2px 0;">Depok, <?= date('j F Y') ?></p>
                            <p style="font-size: 11px; color: #475569; margin: 0 0 6px 0;">Yang menyatakan,</p>
                            <img src="<?= $sigImgSrc ?>" alt="TTD" style="width: 130px; height: 42px; object-fit: contain; margin: 2px 0; display: block;">
                            <p class="sig-name-text" style="font-size: 12px; font-weight: 700; color: #0F172A; border-bottom: 1px solid #1E293B; padding-bottom: 2px; margin: 4px 0 2px 0;">
                                <?= e($user['name'] ?? 'Aulia Rahma') ?>
                            </p>
                            <p class="sig-nim-text" style="font-size: 10px; color: #475569; margin: 0;">
                                NIM. <?= e($user['nim_nip'] ?? '250741110') ?>
                            </p>
                        </div>

                        <!-- QR Verification Box (Otomatis di sisi berlawanan) -->
                        <div id="qrBoxStep2" style="background: rgba(230, 244, 248, 0.92); border: 2px dashed #0C7D9E; border-radius: 8px; padding: 12px 14px; width: 170px; position: relative; display: flex; flex-direction: column; align-items: center; gap: 6px; box-sizing: border-box; pointer-events: auto; box-shadow: 0 4px 12px rgba(11, 31, 58, 0.12);">
                            <span style="position: absolute; top: -11px; left: 10px; background: #0C7D9E; color: #FFFFFF; font-family: 'IBM Plex Mono', monospace; font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 4px;">
                                {{qr_verifikasi}}
                            </span>
                            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 6px;">
                                <img src="<?= asset('assets/images/figma_qr_pnj.png?v=2') ?>" alt="QR" style="width: 72px; height: 72px; display: block;">
                            </div>
                            <span style="font-size: 10px; font-weight: 600; color: #475569;">Validasi PNJ TTE</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BOTTOM 2-COLUMN ROW: Posisi tanda tangan + Ringkasan (1:1 Figma Node 11:2490 & 12:2841) -->
        <div style="display: flex; gap: 24px; align-items: flex-start; width: 100%;">
            <!-- Left Card: Posisi tanda tangan (flex-1) -->
            <div class="selfsign-card" style="flex: 1; min-width: 0; padding: 24px; display: flex; flex-direction: column; gap: 20px;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <h2 class="selfsign-card-title" style="margin: 0; font-size: 20px;">Posisi tanda tangan</h2>
                    <!-- Badge Terkunci (Hanya tampil saat Penanda Ditemukan - Node 12:2845) -->
                    <span id="badgeStep2Terkunci" style="<?= $hasMarker ? 'display: inline-flex;' : 'display: none;' ?> background: rgba(189, 233, 255, 0.5); padding: 4px 10px; border-radius: 4px; align-items: center; gap: 6px;">
                        <img src="<?= asset('assets/icons/figma_lock_terkunci.svg?v=2') ?>" alt="" style="width: 9.33px; height: 12.25px; display: block;">
                        <span style="font-size: 12px; font-weight: 600; color: #064559;">Terkunci</span>
                    </span>
                </div>

                <!-- Alert Penanda Tidak Ditemukan (Node 11:2494) -->
                <div id="alertStep2NotFound" style="<?= $hasMarker ? 'display: none;' : 'display: flex;' ?> background: #E2F1F8; padding: 12px 14px; border-radius: 4px; align-items: center; gap: 10px;">
                    <img src="<?= asset('assets/icons/figma_info_circle_teal.svg?v=2') ?>" alt="" style="width: 13.33px; height: 13.33px; flex-shrink: 0; display: block;">
                    <p style="font-size: 12px; color: #064559; margin: 0; line-height: 16px;">
                        Penanda <strong style="font-family: 'IBM Plex Mono', monospace; font-weight: 700;">{{ttd_saya}}</strong> tidak ditemukan di dokumen. Posisi mengikuti pilihan Anda.
                    </p>
                </div>

                <!-- Alert Penanda Ditemukan (Node 12:2850) -->
                <div id="alertStep2Found" style="<?= $hasMarker ? 'display: flex;' : 'display: none;' ?> background: #DCFCE7; padding: 12px 14px; border-radius: 4px; align-items: center; gap: 10px;">
                    <img src="<?= asset('assets/icons/figma_alert_check_green.svg?v=2') ?>" alt="" style="width: 16px; height: 16px; flex-shrink: 0; display: block;">
                    <p style="font-size: 12px; font-weight: 500; color: #15803D; margin: 0; line-height: 19.2px;">
                        Penanda <span style="background: rgba(255, 255, 255, 0.7); padding: 1px 5px; border-radius: 4px; font-family: 'IBM Plex Mono', monospace; font-weight: 700;">{{ttd_saya}}</span> ditemukan di Halaman 1. Posisi tanda tangan mengikuti penanda dan tidak perlu diatur manual.
                    </p>
                </div>

                <!-- Section HALAMAN (Node 11:2500 / 12:2856) -->
                <div id="sectionHalaman" style="display: flex; flex-direction: column; gap: 10px; <?= $hasMarker ? 'opacity: 0.6; pointer-events: none;' : '' ?>">
                    <span id="labelHalamanTitle" style="font-size: 12px; font-weight: 700; color: <?= $hasMarker ? '#94A3B8' : '#0B1F3A' ?>; text-transform: uppercase; letter-spacing: 0.6px;">HALAMAN</span>
                    <div style="display: flex; gap: 10px; width: 100%;">
                        <!-- Option 1: Halaman terakhir -->
                        <div class="page-option-card selected" data-page-opt="last" onclick="selectPageOption('last', this)" style="flex: 1; padding: 13px; border-radius: 4px; border: 1px solid #0C7D9E; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: space-between; cursor: pointer;">
                            <div>
                                <div class="opt-title" style="font-size: 14px; font-weight: 600;">Halaman terakhir</div>
                                <div class="opt-sub" style="font-size: 12px; color: rgba(255,255,255,0.85);">Hal. <span class="total-pages-num">1</span></div>
                            </div>
                            <div class="opt-radio" style="width: 18px; height: 18px; border-radius: 50%; background: #FFFFFF; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <span class="opt-radio-dot" style="width: 6px; height: 6px; border-radius: 50%; background: #0C7D9E;"></span>
                            </div>
                        </div>

                        <!-- Option 2: Halaman pertama -->
                        <div class="page-option-card" data-page-opt="first" onclick="selectPageOption('first', this)" style="flex: 1; padding: 13px; border-radius: 4px; border: 1px solid #DDE3EC; background: #FFFFFF; color: #0B1F3A; display: flex; align-items: center; justify-content: space-between; cursor: pointer;">
                            <div>
                                <div class="opt-title" style="font-size: 14px; font-weight: 600;">Halaman pertama</div>
                                <div class="opt-sub" style="font-size: 12px; color: #5B6B82;">Hal. 1</div>
                            </div>
                            <div class="opt-radio" style="width: 18px; height: 18px; border-radius: 50%; border: 1px solid #DDE3EC; background: transparent; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <span class="opt-radio-dot" style="display: none; width: 6px; height: 6px; border-radius: 50%; background: #0C7D9E;"></span>
                            </div>
                        </div>

                        <!-- Option 3: Nomor Tertentu -->
                        <div class="page-option-card" data-page-opt="custom" onclick="selectPageOption('custom', this)" style="flex: 1; padding: 13px; border-radius: 4px; border: 1px solid #DDE3EC; background: #FFFFFF; color: #0B1F3A; display: flex; align-items: center; justify-content: space-between; cursor: pointer;">
                            <div>
                                <div class="opt-title" style="font-size: 14px; font-weight: 600;">Nomor Tertentu</div>
                                <div class="opt-sub" style="font-size: 12px; color: #5B6B82;">1</div>
                            </div>
                            <div class="opt-radio" style="width: 18px; height: 18px; border-radius: 50%; border: 1px solid #DDE3EC; background: transparent; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <span class="opt-radio-dot" style="display: none; width: 6px; height: 6px; border-radius: 50%; background: #0C7D9E;"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section POSISI (Node 11:2526 / 12:2879) -->
                <div id="sectionPosisi" style="display: flex; flex-direction: column; gap: 10px; <?= $hasMarker ? 'opacity: 0.6; pointer-events: none;' : '' ?>">
                    <span id="labelPosisiTitle" style="font-size: 12px; font-weight: 700; color: <?= $hasMarker ? '#94A3B8' : '#0B1F3A' ?>; text-transform: uppercase; letter-spacing: 0.6px;">POSISI</span>
                    <div style="display: flex; gap: 10px; width: 100%;">
                        <!-- Kiri Bawah -->
                        <div class="pos-option-card selected" data-pos-opt="bottom_left" onclick="selectPositionOption('bottom_left', this)" style="flex: 1; padding: 13px; border-radius: 4px; border: 1px solid #0C7D9E; background: #0C7D9E; color: #FFFFFF; display: flex; flex-direction: column; gap: 10px; cursor: pointer;">
                            <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                                <span class="pos-title" style="font-size: 14px; font-weight: 600;">Kiri Bawah</span>
                                <div class="pos-radio" style="width: 18px; height: 18px; border-radius: 50%; background: #FFFFFF; display: flex; align-items: center; justify-content: center;">
                                    <span class="pos-radio-dot" style="width: 6px; height: 6px; border-radius: 50%; background: #0C7D9E;"></span>
                                </div>
                            </div>
                            <div style="width: 38px; height: 42px; background: #FFFFFF; border: 1px solid #0C7D9E; border-radius: 3px; padding: 4px; display: flex; flex-direction: column; justify-content: space-between; box-sizing: border-box;">
                                <div style="display: flex; flex-direction: column; gap: 3px;">
                                    <div style="height: 3px; background: #E2E8F0; border-radius: 2px;"></div>
                                    <div style="height: 3px; background: #E2E8F0; border-radius: 2px;"></div>
                                    <div style="height: 3px; width: 70%; background: #E2E8F0; border-radius: 2px;"></div>
                                </div>
                                <div style="display: flex; justify-content: flex-start;">
                                    <div style="width: 12px; height: 10px; background: #0C7D9E; border-radius: 2px;"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Tengah Bawah -->
                        <div class="pos-option-card" data-pos-opt="bottom_center" onclick="selectPositionOption('bottom_center', this)" style="flex: 1; padding: 13px; border-radius: 4px; border: 1px solid #DDE3EC; background: #FFFFFF; color: #0B1F3A; display: flex; flex-direction: column; gap: 10px; cursor: pointer;">
                            <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                                <span class="pos-title" style="font-size: 14px; font-weight: 600;">Tengah Bawah</span>
                                <div class="pos-radio" style="width: 18px; height: 18px; border-radius: 50%; border: 1px solid #DDE3EC; background: transparent; display: flex; align-items: center; justify-content: center;">
                                    <span class="pos-radio-dot" style="display: none; width: 6px; height: 6px; border-radius: 50%; background: #0C7D9E;"></span>
                                </div>
                            </div>
                            <div style="width: 38px; height: 42px; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 3px; padding: 4px; display: flex; flex-direction: column; justify-content: space-between; box-sizing: border-box;">
                                <div style="display: flex; flex-direction: column; gap: 3px;">
                                    <div style="height: 3px; background: #E2E8F0; border-radius: 2px;"></div>
                                    <div style="height: 3px; background: #E2E8F0; border-radius: 2px;"></div>
                                    <div style="height: 3px; width: 70%; background: #E2E8F0; border-radius: 2px;"></div>
                                </div>
                                <div style="display: flex; justify-content: center;">
                                    <div style="width: 12px; height: 10px; background: #0C7D9E; border-radius: 2px;"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Kanan Bawah -->
                        <div class="pos-option-card" data-pos-opt="bottom_right" onclick="selectPositionOption('bottom_right', this)" style="flex: 1; padding: 13px; border-radius: 4px; border: 1px solid #DDE3EC; background: #FFFFFF; color: #0B1F3A; display: flex; flex-direction: column; gap: 10px; cursor: pointer;">
                            <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                                <span class="pos-title" style="font-size: 14px; font-weight: 600;">Kanan Bawah</span>
                                <div class="pos-radio" style="width: 18px; height: 18px; border-radius: 50%; border: 1px solid #DDE3EC; background: transparent; display: flex; align-items: center; justify-content: center;">
                                    <span class="pos-radio-dot" style="display: none; width: 6px; height: 6px; border-radius: 50%; background: #0C7D9E;"></span>
                                </div>
                            </div>
                            <div style="width: 38px; height: 42px; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 3px; padding: 4px; display: flex; flex-direction: column; justify-content: space-between; box-sizing: border-box;">
                                <div style="display: flex; flex-direction: column; gap: 3px;">
                                    <div style="height: 3px; background: #E2E8F0; border-radius: 2px;"></div>
                                    <div style="height: 3px; background: #E2E8F0; border-radius: 2px;"></div>
                                    <div style="height: 3px; width: 70%; background: #E2E8F0; border-radius: 2px;"></div>
                                </div>
                                <div style="display: flex; justify-content: flex-end;">
                                    <div style="width: 12px; height: 10px; background: #0C7D9E; border-radius: 2px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section TAMPILKAN DI BAWAH TANDA TANGAN (Node 11:2574 / 12:2921) -->
                <div style="border-top: 1px solid #DDE3EC; padding-top: 17px; display: flex; flex-direction: column; gap: 10px;">
                    <span style="font-size: 12px; font-weight: 700; color: #0B1F3A; text-transform: uppercase; letter-spacing: 0.6px;">TAMPILKAN DI BAWAH TANDA TANGAN</span>
                    <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
                        <label onclick="toggleSigMeta('name')" style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                            <span id="chkShowName" style="width: 18px; height: 18px; border-radius: 4px; background: #0C7D9E; display: inline-flex; align-items: center; justify-content: center;">
                                <img src="<?= asset('assets/icons/figma_checkbox_tick.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                            </span>
                            <span style="font-size: 14px; font-weight: 500; color: #0B1F3A;">Nama (<?= e($user['name'] ?? 'Aulia Rahma') ?>)</span>
                        </label>

                        <label onclick="toggleSigMeta('date')" style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                            <span id="chkShowDate" style="width: 18px; height: 18px; border-radius: 4px; background: #0C7D9E; display: inline-flex; align-items: center; justify-content: center;">
                                <img src="<?= asset('assets/icons/figma_checkbox_tick.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                            </span>
                            <span style="font-size: 14px; font-weight: 500; color: #0B1F3A;">Tanggal penandatangan</span>
                        </label>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px; padding-top: 2px;">
                        <img src="<?= asset('assets/icons/figma_qr_note_icon.svg?v=2') ?>" alt="" style="width: 10.5px; height: 10.5px; display: block;">
                        <span style="font-size: 12px; color: #5B6B82;">QR verifikasi ditempatkan otomatis di sisi berlawanan.</span>
                    </div>
                </div>
            </div>

            <!-- Right Card: Ringkasan (w-[401px] - Node 11:2591 / 12:2938) -->
            <div class="selfsign-card" style="width: 401px; flex-shrink: 0; padding: 24px; display: flex; flex-direction: column; gap: 16px;">
                <h2 class="selfsign-card-title" style="margin: 0; font-size: 20px;">Ringkasan</h2>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <div style="border-bottom: 1px solid #F0F3F8; padding-bottom: 11px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                        <span style="font-size: 14px; color: #5B6B82; flex-shrink: 0;">Berkas</span>
                        <span class="pdf-name-label" style="font-size: 14px; font-weight: 600; color: #0B1F3A; text-align: right; word-break: break-all;">
                            <?= e($docDraft['file_name'] ?? 'Surat_Pernyataan.pdf') ?>
                        </span>
                    </div>
                    <div style="border-bottom: 1px solid #F0F3F8; padding-bottom: 11px; display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 14px; color: #5B6B82;">Halaman</span>
                        <span id="summaryPagePositionText" style="font-size: 14px; font-weight: 600; color: #0B1F3A;">
                            <?= $hasMarker ? 'Hal. 1 (Penanda)' : 'Hal. 1 • Kiri bawah' ?>
                        </span>
                    </div>
                    <div style="border-bottom: 1px solid #F0F3F8; padding-bottom: 11px; display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 14px; color: #5B6B82;">Penandatangan</span>
                        <span style="display: inline-flex; align-items: center; gap: 6px;">
                            <span style="width: 8px; height: 8px; border-radius: 50%; background: #0C7D9E;"></span>
                            <span style="font-size: 14px; font-weight: 600; color: #0B1F3A;"><?= e($user['name'] ?? 'Aulia Rahma') ?></span>
                        </span>
                    </div>
                </div>
                <div style="background: #F2F3F7; padding: 12px; border-radius: 8px; display: flex; flex-direction: column; gap: 2px;">
                    <span style="font-size: 12px; color: #5B6B82;">Nomor dokumen</span>
                    <span style="font-size: 14px; font-weight: 700; color: #064559;">Dibuat otomatis setelah ditandatangani</span>
                </div>
            </div>
        </div>

        <!-- Bottom Action Row Tahap 2 (Node 11:2612 / 12:2959) -->
        <div style="display: flex; justify-content: flex-end; align-items: center; gap: 12px; width: 100%;">
            <button type="button" onclick="goToWizardStep(1)" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 4px; font-size: 14px; font-weight: 700; color: #0C7D9E; background: transparent; border: none; cursor: pointer;">
                <img src="<?= asset('assets/icons/figma_arrow_back_teal.svg?v=2') ?>" alt="" style="width: 8px; height: 8px; display: block;">
                <span>Kembali</span>
            </button>
            <button type="button" onclick="goToWizardStep(3)" style="background: #0C7D9E; color: #FFFFFF; display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 4px; font-size: 14px; font-weight: 700; border: none; cursor: pointer;">
                <span>Lanjut ke PIN</span>
                <img src="<?= asset('assets/icons/figma_arrow_next_white.svg?v=2') ?>" alt="" style="width: 8px; height: 8px; display: block;">
            </button>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- TAHAP 3: KONFIRMASI PIN (1:1 Figma Nodes 15:3070 & 15:3451)       -->
    <!-- ================================================================= -->
    <div id="wizardStepPanel3" class="wizard-step-panel" style="<?= $step === 3 ? 'display: block;' : 'display: none;' ?> width: 100%;">
        <div class="selfsign-card" style="padding: 29px; display: flex; flex-direction: column; gap: 16px; width: 100%; box-sizing: border-box;">
            <!-- Header Card: Pratinjau template + Tombol Konfirmasi & Tandatangani (1:1 Figma Node 15:3125) -->
            <div style="border-bottom: 1px solid #DDE3EC; padding-bottom: 16px; display: flex; flex-direction: column; align-items: flex-start; gap: 12px;">
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <h2 class="selfsign-card-title" style="margin: 0; font-size: 20px;">Pratinjau template</h2>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <img src="<?= asset('assets/icons/figma_doc_mini_gray.svg?v=2') ?>" alt="" style="width: 12px; height: 15px; display: block;">
                        <span class="pdf-meta-label" style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; color: #6F787E;">
                            <?= e($docDraft['file_name'] ?? 'Surat_Pernyataan_Kesanggupan_Magang.pdf') ?> · <?= e($docDraft['file_size'] ?? '245 KB') ?>
                        </span>
                    </div>
                </div>

                <button type="button" id="btnOpenPinModal" onclick="openPinConfirmModal()" style="background: #0C7D9E; color: #FFFFFF; padding: 12px 20px; border-radius: 8px; display: inline-flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 700; border: none; cursor: pointer;">
                    <img src="<?= asset('assets/icons/figma_btn_konfirmasi_pen.svg?v=2') ?>" alt="" style="width: 16px; height: 16px; display: block;">
                    <span>Konfirmasi &amp; Tandatangani</span>
                </button>
            </div>

            <!-- Grey Canvas Container with REAL PDF Viewer + Final Signature Preview -->
            <div style="background: #6F787E; min-height: 620px; padding: 28px; display: flex; align-items: center; justify-content: center; position: relative; border-radius: 2px; box-sizing: border-box;">
                <div style="position: relative; width: 100%; max-width: 860px; height: 640px; background: #FFFFFF; box-shadow: 0px 8px 16px rgba(0, 0, 0, 0.16); border-radius: 2px; overflow: hidden;">
                    <iframe id="pdfFrameStep3" src="<?= e($pdfUrl) ?>" type="application/pdf" class="pdf-viewer-frame" style="width: 100%; height: 100%; border: none; display: block;"></iframe>

                    <!-- Floating Signature & QR Overlay Bar (Tahap 3) -->
                    <div id="overlayBarStep3" style="position: absolute; left: 28px; right: 28px; bottom: 20px; display: flex; align-items: flex-end; justify-content: space-between; pointer-events: none; z-index: 10;">
                        <div style="background: rgba(230, 244, 248, 0.92); border: 2px dashed #0C7D9E; border-radius: 8px; padding: 14px 18px; width: 220px; position: relative; display: flex; flex-direction: column; align-items: center; text-align: center; box-sizing: border-box;">
                            <span style="position: absolute; top: -11px; left: 10px; background: #0C7D9E; color: #FFFFFF; font-family: 'IBM Plex Mono', monospace; font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 4px;">
                                {{ttd_saya}}
                            </span>
                            <p class="sig-date-text" style="font-size: 11px; color: #475569; margin: 0 0 2px 0;">Depok, <?= date('j F Y') ?></p>
                            <p style="font-size: 11px; color: #475569; margin: 0 0 6px 0;">Yang menyatakan,</p>
                            <img src="<?= $sigImgSrc ?>" alt="TTD" style="width: 130px; height: 42px; object-fit: contain; margin: 2px 0; display: block;">
                            <p class="sig-name-text" style="font-size: 12px; font-weight: 700; color: #0F172A; border-bottom: 1px solid #1E293B; padding-bottom: 2px; margin: 4px 0 2px 0;">
                                <?= e($user['name'] ?? 'Aulia Rahma') ?>
                            </p>
                            <p class="sig-nim-text" style="font-size: 10px; color: #475569; margin: 0;">
                                NIM. <?= e($user['nim_nip'] ?? '250741110') ?>
                            </p>
                        </div>

                        <div style="background: rgba(230, 244, 248, 0.92); border: 2px dashed #0C7D9E; border-radius: 8px; padding: 12px 14px; width: 170px; position: relative; display: flex; flex-direction: column; align-items: center; gap: 6px; box-sizing: border-box;">
                            <span style="position: absolute; top: -11px; left: 10px; background: #0C7D9E; color: #FFFFFF; font-family: 'IBM Plex Mono', monospace; font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 4px;">
                                {{qr_verifikasi}}
                            </span>
                            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 6px;">
                                <img src="<?= asset('assets/images/figma_qr_pnj.png?v=2') ?>" alt="QR" style="width: 72px; height: 72px; display: block;">
                            </div>
                            <span style="font-size: 10px; font-weight: 600; color: #475569;">Validasi PNJ TTE</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- MODAL DIALOG KONFIRMASI PIN (1:1 Figma Node 15:3451)              -->
    <!-- ================================================================= -->
    <div id="pinConfirmModal" style="<?= ($step === 3 && $openPinModalOnLoad) ? 'display: flex;' : 'display: none;' ?> position: fixed; inset: 0; background: rgba(11, 31, 58, 0.6); align-items: center; justify-content: center; z-index: 9999; padding: 20px; box-sizing: border-box;">
        <div style="background: #FFFFFF; border-radius: 4px; box-shadow: 0px 20px 50px 0px rgba(11, 31, 58, 0.3); width: 520px; max-width: 100%; padding: 32px; display: flex; flex-direction: column; gap: 24px; box-sizing: border-box;">
            <!-- Header Modal (Node 15:3452) -->
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <h2 style="font-size: 20px; font-weight: 700; color: #064559; margin: 0;">Konfirmasi PIN Tanda Tangan</h2>
                <button type="button" onclick="closePinConfirmModal()" style="width: 32px; height: 32px; border-radius: 8px; background: transparent; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;">
                    <img src="<?= asset('assets/icons/figma_modal_close_x.svg?v=2') ?>" alt="Tutup" style="width: 11.67px; height: 11.67px; display: block;">
                </button>
            </div>

            <!-- Document Summary Box (Node 15:3457) -->
            <div style="background: #F2F3F7; padding: 14px; border-radius: 8px; display: flex; align-items: center; gap: 12px;">
                <div style="background: #FFFFFF; width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <img src="<?= asset('assets/icons/figma_modal_doc_teal.svg?v=2') ?>" alt="" style="width: 12px; height: 15px; display: block;">
                </div>
                <p style="font-size: 14px; color: #0B1F3A; line-height: 20px; margin: 0;">
                    Anda akan menandatangani <strong class="pdf-name-label" style="font-weight: 700;"><?= e($docDraft['file_name'] ?? 'Surat_Pernyataan_Kesanggupan_Magang.pdf') ?></strong> sebagai <strong style="font-weight: 700;"><?= e($user['name'] ?? 'Aulia Rahma') ?></strong>.
                </p>
            </div>

            <!-- PIN Input Section (Node 15:3463) -->
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <label style="font-size: 14px; font-weight: 700; color: #0B1F3A; text-align: center; display: block;">Masukkan 6-Digit PIN Anda</label>
                <div id="modalPinBoxes" style="display: flex; gap: 10px; justify-content: center; padding: 4px 0;">
                    <?php for ($i = 0; $i < 6; $i++): ?>
                    <input type="password" inputmode="numeric" maxlength="1" class="modal-pin-digit" data-pin-idx="<?= $i ?>"
                           oninput="handleModalPinInput(event, <?= $i ?>)"
                           onkeydown="handleModalPinKeydown(event, <?= $i ?>)"
                           style="width: 44px; height: 52px; border-radius: 8px; background: #F2F3F7; border: none; text-align: center; font-size: 20px; font-weight: 700; color: #064559; outline: none; box-sizing: border-box;">
                    <?php endfor; ?>
                </div>
                <div id="signingPinError" style="display: none; background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; padding: 8px 12px; border-radius: 4px; font-size: 12px; text-align: center;"></div>
                <div style="text-align: right;">
                    <a href="<?= base_url('/settings/pin') ?>" style="font-size: 12px; font-weight: 700; color: #0C7D9E; text-decoration: none;">Lupa PIN?</a>
                </div>
            </div>

            <!-- Legal Attestation Checkbox Box (Node 15:3482) -->
            <label onclick="toggleLegalCheck(event)" style="background: #F2F3F7; padding: 12px; border-radius: 8px; display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                <span id="modalLegalCheckbox" data-checked="1" style="width: 18px; height: 18px; border-radius: 4px; background: #0C7D9E; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px;">
                    <img id="modalLegalCheckIcon" src="<?= asset('assets/icons/figma_checkbox_tick.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                </span>
                <span style="font-size: 12px; color: #0B1F3A; line-height: 19.2px;">
                    Saya menyatakan menandatangani dokumen ini atas nama sendiri dan memahami bahwa ini bukan tanda tangan pejabat institusi.
                </span>
            </label>

            <!-- Footer Buttons (Node 15:3487) -->
            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; padding-top: 8px;">
                <button type="button" onclick="closePinConfirmModal()" style="background: #F2F3F7; color: #0C7D9E; padding: 12px 24px; border-radius: 8px; font-size: 14px; font-weight: 700; border: none; cursor: pointer;">
                    Batal
                </button>
                <button type="button" id="btnSubmitSign" onclick="handleFinalSign()" style="background: #0C7D9E; color: #FFFFFF; padding: 12px 24px; border-radius: 8px; display: inline-flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 700; border: none; cursor: pointer;">
                    <img src="<?= asset('assets/icons/figma_modal_proses_shield.svg?v=2') ?>" alt="" style="width: 13.5px; height: 12.8px; display: block;">
                    <span id="btnSubmitSignLabel">Proses Tanda Tangan</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- TAHAP 4: SELESAI (1:1 Figma Node 17:3581)                         -->
    <!-- ================================================================= -->
    <div id="wizardStepPanel4" class="wizard-step-panel" style="<?= $step === 4 ? 'display: flex;' : 'display: none;' ?> flex-direction: column; gap: 24px; width: 100%;">
        <!-- Top Success Banner Card (1:1 Figma Node 17:3637) -->
        <div class="selfsign-card" style="padding: 32px 24px; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 12px; width: 100%; box-sizing: border-box;">
            <div style="background: #DCFCE7; border-radius: 50%; width: 64px; height: 64px; display: flex; align-items: center; justify-content: center;">
                <img src="<?= asset('assets/icons/figma_step4_success_check.svg?v=2') ?>" alt="" style="width: 30px; height: 30px; display: block;">
            </div>
            <div>
                <h2 style="font-size: 24px; font-weight: 600; color: #064559; margin: 0 0 4px 0;">Dokumen berhasil ditandatangani</h2>
                <p style="font-size: 14px; color: #5B6B82; margin: 0;">
                    Dokumen tersimpan di Dokumen Saya &gt; 
                    <a href="<?= base_url('/my-documents/self-signed') ?>" style="color: #0C7D9E; font-weight: 600; text-decoration: underline;">Ditandatangani Sendiri.</a>
                </p>
            </div>
        </div>

        <!-- Bottom 2-Column Layout: Pratinjau template & Detail dokumen (1:1 Figma Node 17:3645) -->
        <div style="display: flex; gap: 24px; align-items: flex-start; width: 100%;">
            <!-- Left Card: Pratinjau template (flex-1 - Node 17:3646) -->
            <div class="selfsign-card" style="flex: 1; min-width: 0; padding: 29px; display: flex; flex-direction: column; gap: 16px; box-sizing: border-box;">
                <div style="border-bottom: 1px solid #DDE3EC; padding-bottom: 16px; display: flex; flex-direction: column; gap: 8px;">
                    <h3 class="selfsign-card-title" style="margin: 0; font-size: 20px;">Pratinjau template</h3>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <img src="<?= asset('assets/icons/figma_doc_mini_gray.svg?v=2') ?>" alt="" style="width: 12px; height: 15px; display: block;">
                        <span class="pdf-meta-label" style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; color: #6F787E;">
                            <?= e($docDraft['file_name'] ?? 'Surat_Pernyataan_Kesanggupan_Magang.pdf') ?> · <?= e($docDraft['file_size'] ?? '245 KB') ?>
                        </span>
                    </div>
                </div>

                <div style="background: #6F787E; min-height: 620px; padding: 28px; display: flex; align-items: center; justify-content: center; position: relative; border-radius: 2px; box-sizing: border-box;">
                    <div style="position: relative; width: 100%; max-width: 860px; height: 640px; background: #FFFFFF; box-shadow: 0px 8px 16px rgba(0, 0, 0, 0.16); border-radius: 2px; overflow: hidden;">
                        <iframe id="pdfFrameStep4" src="<?= e($finalPdfUrl) ?>" type="application/pdf" class="pdf-viewer-frame" style="width: 100%; height: 100%; border: none; display: block;"></iframe>

                        <!-- Final Signed Overlay (Tahap 4) -->
                        <div style="position: absolute; left: 28px; right: 28px; bottom: 20px; display: flex; align-items: flex-end; justify-content: space-between; pointer-events: none; z-index: 10;">
                            <div style="background: rgba(230, 244, 248, 0.92); border: 2px dashed #0C7D9E; border-radius: 8px; padding: 14px 18px; width: 220px; position: relative; display: flex; flex-direction: column; align-items: center; text-align: center; box-sizing: border-box;">
                                <span style="position: absolute; top: -11px; left: 10px; background: #0C7D9E; color: #FFFFFF; font-family: 'IBM Plex Mono', monospace; font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 4px;">
                                    {{ttd_saya}}
                                </span>
                                <p class="sig-date-text" style="font-size: 11px; color: #475569; margin: 0 0 2px 0;">Depok, <?= date('j F Y') ?></p>
                                <p style="font-size: 11px; color: #475569; margin: 0 0 6px 0;">Yang menyatakan,</p>
                                <img src="<?= $sigImgSrc ?>" alt="TTD" style="width: 130px; height: 42px; object-fit: contain; margin: 2px 0; display: block;">
                                <p class="sig-name-text" style="font-size: 12px; font-weight: 700; color: #0F172A; border-bottom: 1px solid #1E293B; padding-bottom: 2px; margin: 4px 0 2px 0;">
                                    <?= e($user['name'] ?? 'Aulia Rahma') ?>
                                </p>
                                <p class="sig-nim-text" style="font-size: 10px; color: #475569; margin: 0;">
                                    NIM. <?= e($user['nim_nip'] ?? '250741110') ?>
                                </p>
                            </div>

                            <div style="background: rgba(230, 244, 248, 0.92); border: 2px dashed #0C7D9E; border-radius: 8px; padding: 12px 14px; width: 170px; position: relative; display: flex; flex-direction: column; align-items: center; gap: 6px; box-sizing: border-box;">
                                <span style="position: absolute; top: -11px; left: 10px; background: #0C7D9E; color: #FFFFFF; font-family: 'IBM Plex Mono', monospace; font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 4px;">
                                    {{qr_verifikasi}}
                                </span>
                                <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 6px;">
                                    <img src="<?= asset('assets/images/figma_qr_pnj.png?v=2') ?>" alt="QR" style="width: 72px; height: 72px; display: block;">
                                </div>
                                <span style="font-size: 10px; font-weight: 600; color: #475569;">Validasi PNJ TTE</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column (w-[389.33px] - Node 17:3741) -->
            <div style="width: 389.33px; flex-shrink: 0; display: flex; flex-direction: column; gap: 16px;">
                <!-- Card 1: Detail dokumen (Node 17:3742) -->
                <div style="background: #FFFFFF; border-radius: 12px; box-shadow: 0px 1px 1px 0px rgba(0, 0, 0, 0.25); padding: 24px; display: flex; flex-direction: column; gap: 14px; box-sizing: border-box;">
                    <h3 style="font-size: 16px; font-weight: 700; color: #064559; margin: 0;">Detail dokumen</h3>

                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <div style="border-bottom: 1px solid #F0F3F8; padding-bottom: 11px; display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: 14px; color: #5B6B82;">Nomor dokumen</span>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span id="step4TrackingCode" style="font-size: 14px; font-weight: 700; color: #0B1F3A;"><?= e($trackingCode) ?></span>
                                <button type="button" onclick="copyTrackingCode()" title="Salin Nomor Dokumen" style="background: #F2F3F7; width: 24px; height: 24px; border-radius: 4px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;">
                                    <img src="<?= asset('assets/icons/figma_step4_copy.svg?v=2') ?>" alt="Salin" style="width: 10px; height: 11.67px; display: block;">
                                </button>
                            </div>
                        </div>

                        <div style="border-bottom: 1px solid #F0F3F8; padding-bottom: 11px; display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: 14px; color: #5B6B82;">Ditandatangani</span>
                            <span id="step4SignedAt" style="font-size: 14px; font-weight: 600; color: #0B1F3A;">31 Okt 2026, 13.10 WIB</span>
                        </div>

                        <div style="border-bottom: 1px solid #F0F3F8; padding-bottom: 11px; display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: 14px; color: #5B6B82;">Penandatangan</span>
                            <span style="display: inline-flex; align-items: center; gap: 6px;">
                                <span style="width: 8px; height: 8px; border-radius: 50%; background: #0C7D9E;"></span>
                                <span style="font-size: 14px; font-weight: 600; color: #0B1F3A;"><?= e($user['name'] ?? 'Aulia Rahma') ?></span>
                            </span>
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: 14px; color: #5B6B82;">Status</span>
                            <span style="background: #DCFCE7; padding: 4px 12px; border-radius: 9999px; display: inline-flex; align-items: center; gap: 6px;">
                                <img src="<?= asset('assets/icons/figma_step4_status_check.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                                <span style="font-size: 12px; font-weight: 700; color: #15803D;">Dokumen asli</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Action Buttons Stack (Node 17:3775) -->
                <div style="background: #FFFFFF; border-radius: 12px; box-shadow: 0px 1px 1px 0px rgba(0, 0, 0, 0.25); padding: 24px; display: flex; flex-direction: column; gap: 10px; box-sizing: border-box;">
                    <a id="btnStep4Download" href="<?= e($finalPdfUrl) ?>" download="<?= e($docDraft['file_name'] ?? 'Dokumen_Bertanda_Tangan.pdf') ?>" style="background: #0C7D9E; color: #FFFFFF; height: 44px; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; font-weight: 700; text-decoration: none; width: 100%; box-sizing: border-box;">
                        <img src="<?= asset('assets/icons/figma_step4_download.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                        <span>Unduh Dokumen</span>
                    </a>

                    <button type="button" onclick="copyVerifyLink()" style="background: transparent; color: #0C7D9E; height: 44px; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; font-weight: 700; border: none; cursor: pointer; width: 100%;">
                        <img src="<?= asset('assets/icons/figma_step4_link.svg?v=2') ?>" alt="" style="width: 15px; height: 7.5px; display: block;">
                        <span id="labelCopyVerifyLink">Salin Tautan Verifikasi</span>
                    </button>

                    <a href="<?= base_url('/verification') ?>" style="background: transparent; color: #0C7D9E; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; font-weight: 700; text-decoration: none; width: 100%;">
                        <img src="<?= asset('assets/icons/figma_step4_verify_shield.svg?v=2') ?>" alt="" style="width: 12px; height: 15px; display: block;">
                        <span>Verifikasi Dokumen</span>
                    </a>

                    <a href="<?= base_url('/self-sign/create?step=1&new=1') ?>" onclick="clearStoredPdf(); return true;" style="background: transparent; color: #0C7D9E; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; font-weight: 700; text-decoration: none; width: 100%;">
                        <img src="<?= asset('assets/icons/figma_step4_plus.svg?v=2') ?>" alt="" style="width: 10.5px; height: 10.5px; display: block;">
                        <span>Tandatangani Dokumen Lain</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const CHECK_WHITE_ICON = '<?= asset('assets/icons/figma_step_check_white.svg?v=2') ?>';
const ARROW_NEXT_WHITE = '<?= asset('assets/icons/figma_arrow_next_white.svg?v=2') ?>';
const ARROW_NEXT_DISABLED = '<?= asset('assets/icons/figma_arrow_next_disabled.svg?v=2') ?>';

let wizardState = {
    step: <?= $step ?>,
    hasMarker: <?= $hasMarker ? 'true' : 'false' ?>,
    fileName: '<?= addslashes($docDraft['file_name'] ?? 'Surat_Pernyataan_Kesanggupan_Magang.pdf') ?>',
    fileSize: '<?= addslashes($docDraft['file_size'] ?? '245 KB') ?>',
    pageCount: 1,
    pdfBlobUrl: null,
    selectedPageOpt: 'last',
    selectedPosOpt: 'bottom_left',
    showName: true,
    showDate: true
};

// === IndexedDB helper so the uploaded PDF Blob persists across page reloads ===
function openPdfDb() {
    return new Promise((resolve, reject) => {
        if (!window.indexedDB) return resolve(null);
        const req = indexedDB.open('signet_selfsign_db', 1);
        req.onupgradeneeded = (e) => {
            const db = e.target.result;
            if (!db.objectStoreNames.contains('pdfs')) {
                db.createObjectStore('pdfs');
            }
        };
        req.onsuccess = (e) => resolve(e.target.result);
        req.onerror = () => resolve(null);
    });
}

async function savePdfToDb(file, meta) {
    try {
        sessionStorage.setItem('signet_pdf_meta', JSON.stringify(meta));
        const db = await openPdfDb();
        if (!db) return;
        const tx = db.transaction('pdfs', 'readwrite');
        tx.objectStore('pdfs').put(file, 'current_pdf');
    } catch (e) {}
}

async function loadPdfFromDb() {
    try {
        const metaRaw = sessionStorage.getItem('signet_pdf_meta');
        if (metaRaw) {
            const meta = JSON.parse(metaRaw);
            if (meta.fileName) wizardState.fileName = meta.fileName;
            if (meta.fileSize) wizardState.fileSize = meta.fileSize;
            if (meta.pageCount) wizardState.pageCount = meta.pageCount;
            if (typeof meta.hasMarker === 'boolean' && !window.location.search.includes('marker=')) {
                wizardState.hasMarker = meta.hasMarker;
            }
        }
        const db = await openPdfDb();
        if (!db) return;
        return new Promise((resolve) => {
            const tx = db.transaction('pdfs', 'readonly');
            const req = tx.objectStore('pdfs').get('current_pdf');
            req.onsuccess = () => {
                if (req.result instanceof Blob) {
                    if (wizardState.pdfBlobUrl) URL.revokeObjectURL(wizardState.pdfBlobUrl);
                    wizardState.pdfBlobUrl = URL.createObjectURL(req.result);
                    applyPdfViewerUrl(wizardState.pdfBlobUrl);
                }
                resolve();
            };
            req.onerror = () => resolve();
        });
    } catch (e) {}
}

async function clearStoredPdf() {
    try {
        sessionStorage.removeItem('signet_pdf_meta');
        const db = await openPdfDb();
        if (!db) return;
        const tx = db.transaction('pdfs', 'readwrite');
        tx.objectStore('pdfs').delete('current_pdf');
    } catch (e) {}
}

function applyPdfViewerUrl(url) {
    if (!url) return;
    const targetFrames = (wizardState.step === 4) ? ['pdfFrameStep2', 'pdfFrameStep3'] : ['pdfFrameStep2', 'pdfFrameStep3', 'pdfFrameStep4'];
    targetFrames.forEach(id => {
        const frame = document.getElementById(id);
        if (frame && frame.getAttribute('src') !== url) {
            frame.setAttribute('src', url);
        }
    });
    const dlBtn = document.getElementById('btnStep4Download');
    if (dlBtn && wizardState.step !== 4) {
        dlBtn.setAttribute('href', url);
        dlBtn.setAttribute('download', wizardState.fileName);
    }
    document.querySelectorAll('.pdf-name-label').forEach(el => {
        el.textContent = wizardState.fileName;
    });
    document.querySelectorAll('.pdf-meta-label').forEach(el => {
        el.textContent = wizardState.fileName + ' · ' + wizardState.fileSize;
    });
    document.querySelectorAll('.total-pages-num').forEach(el => {
        el.textContent = String(wizardState.pageCount || 1);
    });
}

// === Render Stepper 1:1 with Figma Nodes ===
function renderStepper(step) {
    const subLabels = {
        1: step === 1 ? 'Sedang dikerjakan' : 'Selesai',
        2: step < 2 ? 'Berikutnya' : (step === 2 ? 'Sedang Dikerjakan' : 'Selesai'),
        3: step < 3 ? 'Berikutnya' : (step === 3 ? 'Sedang dikerjakan' : 'Selesai'),
        4: step < 4 ? 'Akhir' : 'Selesai'
    };

    for (let i = 1; i <= 4; i++) {
        const outer = document.getElementById('stepperOuter' + i);
        const inner = document.getElementById('stepperInner' + i);
        const title = document.getElementById('stepperTitle' + i);
        const sub = document.getElementById('stepperSub' + i);
        const line = document.getElementById('stepperLine' + i);

        const isCompleted = (i < step) || (i === 4 && step === 4);
        const isActive = (i === step && step < 4);

        if (isCompleted) {
            if (i === 1) {
                outer.style.cssText = 'width:44px;height:44px;border-radius:50%;background:#0C7D9E;display:flex;align-items:center;justify-content:center;margin:0 auto;position:relative;z-index:2;';
                inner.style.cssText = 'display:flex;align-items:center;justify-content:center;';
            } else {
                outer.style.cssText = 'width:44px;height:44px;border-radius:50%;background:#FFCC00;padding:2px;display:flex;align-items:center;justify-content:center;margin:0 auto;box-sizing:border-box;position:relative;z-index:2;';
                inner.style.cssText = 'width:40px;height:40px;border-radius:50%;background:#0C7D9E;border:2px solid #FFFFFF;display:flex;align-items:center;justify-content:center;box-sizing:border-box;';
            }
            inner.innerHTML = `<img src="${CHECK_WHITE_ICON}" alt="✓" style="width:12px;height:9px;display:block;">`;
            title.style.color = '#0B1F3A';
            sub.style.color = '#5B6B82';
            sub.style.fontWeight = '400';
        } else if (isActive) {
            outer.style.cssText = 'width:44px;height:44px;border-radius:50%;background:#FFCC00;padding:2px;display:flex;align-items:center;justify-content:center;margin:0 auto;box-sizing:border-box;position:relative;z-index:2;';
            inner.style.cssText = 'width:40px;height:40px;border-radius:50%;background:#0C7D9E;border:2px solid #FFFFFF;color:#FFFFFF;font-size:16px;font-weight:700;display:flex;align-items:center;justify-content:center;box-sizing:border-box;';
            inner.textContent = String(i);
            title.style.color = '#0B1F3A';
            sub.style.color = '#0C7D9E';
            sub.style.fontWeight = '500';
        } else {
            outer.style.cssText = 'width:44px;height:44px;border-radius:50%;background:#F1F5FA;border:2px solid #DDE3EC;display:flex;align-items:center;justify-content:center;margin:0 auto;box-sizing:border-box;position:relative;z-index:2;';
            inner.style.cssText = 'color:#8A97AB;font-size:16px;font-weight:700;display:flex;align-items:center;justify-content:center;';
            inner.textContent = String(i);
            title.style.color = '#8A97AB';
            sub.style.color = '#5B6B82';
            sub.style.fontWeight = '400';
        }

        sub.textContent = subLabels[i];

        if (line) {
            line.style.background = (i < step) ? '#0C7D9E' : '#DDE3EC';
        }
    }
}

function goToWizardStep(step, pushUrl = true) {
    wizardState.step = step;
    for (let i = 1; i <= 4; i++) {
        const panel = document.getElementById('wizardStepPanel' + i);
        if (!panel) continue;
        if (i === step) {
            panel.style.display = (i === 2 || i === 4) ? 'flex' : 'block';
        } else {
            panel.style.display = 'none';
        }
    }
    renderStepper(step);
    renderMarkerState();
    if (wizardState.pdfBlobUrl) {
        applyPdfViewerUrl(wizardState.pdfBlobUrl);
    }
    if (pushUrl && window.history && window.history.pushState) {
        const url = new URL(window.location.href);
        url.searchParams.set('step', String(step));
        window.history.pushState({ step }, '', url.toString());
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

window.addEventListener('popstate', (e) => {
    const params = new URLSearchParams(window.location.search);
    const s = parseInt(params.get('step') || '1', 10);
    goToWizardStep(s, false);
});

// === File Upload & Real PDF Viewer Handling ===
function handleFileDrop(e) {
    e.preventDefault();
    e.currentTarget.classList.remove('dragover');
    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
        const input = document.getElementById('inputPdfFile');
        try {
            input.files = e.dataTransfer.files;
        } catch (err) {}
        processSelectedPdf(e.dataTransfer.files[0]);
    }
}

function handleFileChange(e) {
    const file = e.target.files && e.target.files[0];
    if (file) {
        processSelectedPdf(file);
    }
}

async function processSelectedPdf(file) {
    if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
        alert('Hanya berkas berformat PDF yang diperbolehkan.');
        return;
    }
    if (file.size > 10 * 1024 * 1024) {
        alert('Ukuran berkas melebihi batas maksimal 10 MB.');
        return;
    }

    const sizeKb = Math.max(1, Math.round(file.size / 1024));
    const sizeStr = sizeKb >= 1024 ? (file.size / 1024 / 1024).toFixed(2) + ' MB' : sizeKb + ' KB';

    let pageCount = 1;
    let detectedMarker = false;
    try {
        const rawText = await file.text();
        const matches = rawText.match(/\/Type\s*\/Page\b/g);
        if (matches && matches.length > 0) {
            pageCount = matches.length;
        }
        if (rawText.includes('{{ttd_saya}}') || file.name.toLowerCase().includes('ttd_saya') || file.name.toLowerCase().includes('penanda')) {
            detectedMarker = true;
        }
    } catch (err) {}

    wizardState.fileName = file.name;
    wizardState.fileSize = sizeStr;
    wizardState.pageCount = pageCount;
    wizardState.hasMarker = detectedMarker;

    if (wizardState.pdfBlobUrl) {
        URL.revokeObjectURL(wizardState.pdfBlobUrl);
    }
    wizardState.pdfBlobUrl = URL.createObjectURL(file);

    await savePdfToDb(file, {
        fileName: wizardState.fileName,
        fileSize: wizardState.fileSize,
        pageCount: wizardState.pageCount,
        hasMarker: wizardState.hasMarker
    });

    // Update UI Tahap 1 -> Configured State (Node 7:2130)
    document.getElementById('step1DropzoneEmpty').style.display = 'none';
    document.getElementById('step1FileCard').style.display = 'flex';
    document.getElementById('step1FileName').textContent = wizardState.fileName;
    document.getElementById('step1FileMeta').textContent = `${wizardState.fileSize} • ${wizardState.pageCount} halaman`;

    const nextBtn = document.getElementById('btnStep1Next');
    nextBtn.disabled = false;
    nextBtn.style.background = '#0C7D9E';
    nextBtn.style.color = '#FFFFFF';
    nextBtn.style.cursor = 'pointer';
    document.getElementById('btnStep1NextIcon').src = ARROW_NEXT_WHITE;

    applyPdfViewerUrl(wizardState.pdfBlobUrl);
    renderMarkerState();

    // Also upload in background to PHP session if within PHP upload limit
    try {
        const fd = new FormData();
        fd.append('_csrf_token', '<?= csrf_token() ?>');
        fd.append('document_file', file);
        fd.append('has_marker', wizardState.hasMarker ? '1' : '0');
        fetch('<?= base_url('/self-sign/upload') ?>', {
            method: 'POST',
            headers: { 
                'X-Requested-With': 'XMLHttpRequest', 
                'X-CSRF-TOKEN': '<?= csrf_token() ?>',
                'Accept': 'application/json' 
            },
            body: fd
        }).catch(() => {});
    } catch (e) {}
}

function clearSelectedFile() {
    const input = document.getElementById('inputPdfFile');
    if (input) input.value = '';
    document.getElementById('step1DropzoneEmpty').style.display = 'flex';
    document.getElementById('step1FileCard').style.display = 'none';

    const nextBtn = document.getElementById('btnStep1Next');
    nextBtn.disabled = true;
    nextBtn.style.background = '#C7D2E0';
    nextBtn.style.color = '#8A97AB';
    nextBtn.style.cursor = 'not-allowed';
    document.getElementById('btnStep1NextIcon').src = ARROW_NEXT_DISABLED;
    clearStoredPdf();
}

function handleStep1Submit(e) {
    e.preventDefault();
    goToWizardStep(2);
    return false;
}

// === Marker Found (12:2695) vs Not Found (11:2341) State ===
function toggleMarkerMode() {
    wizardState.hasMarker = !wizardState.hasMarker;
    document.getElementById('inputHasMarker').value = wizardState.hasMarker ? '1' : '0';
    try {
        const metaRaw = sessionStorage.getItem('signet_pdf_meta');
        if (metaRaw) {
            const meta = JSON.parse(metaRaw);
            meta.hasMarker = wizardState.hasMarker;
            sessionStorage.setItem('signet_pdf_meta', JSON.stringify(meta));
        }
    } catch (e) {}
    renderMarkerState();
}

function renderMarkerState() {
    const has = wizardState.hasMarker;
    const bNotFound = document.getElementById('badgeStep2NotFound');
    const bFound = document.getElementById('badgeStep2Found');
    const bTerkunci = document.getElementById('badgeStep2Terkunci');
    const aNotFound = document.getElementById('alertStep2NotFound');
    const aFound = document.getElementById('alertStep2Found');
    const secHal = document.getElementById('sectionHalaman');
    const secPos = document.getElementById('sectionPosisi');
    const lblHal = document.getElementById('labelHalamanTitle');
    const lblPos = document.getElementById('labelPosisiTitle');
    const sigBadge = document.getElementById('sigBoxBadgeStep2');

    if (bNotFound) bNotFound.style.display = has ? 'none' : 'inline-flex';
    if (bFound) bFound.style.display = has ? 'inline-flex' : 'none';
    if (bTerkunci) bTerkunci.style.display = has ? 'inline-flex' : 'none';
    if (aNotFound) aNotFound.style.display = has ? 'none' : 'flex';
    if (aFound) aFound.style.display = has ? 'flex' : 'none';

    if (secHal) {
        secHal.style.opacity = has ? '0.6' : '1';
        secHal.style.pointerEvents = has ? 'none' : 'auto';
    }
    if (secPos) {
        secPos.style.opacity = has ? '0.6' : '1';
        secPos.style.pointerEvents = has ? 'none' : 'auto';
    }
    if (lblHal) lblHal.style.color = has ? '#94A3B8' : '#0B1F3A';
    if (lblPos) lblPos.style.color = has ? '#94A3B8' : '#0B1F3A';
    if (sigBadge) sigBadge.textContent = has ? '{{ttd_saya}}' : 'Posisi Terpilih';

    updateSummaryText();
}

function selectPageOption(opt, el) {
    wizardState.selectedPageOpt = opt;
    document.querySelectorAll('.page-option-card').forEach(card => {
        const isSel = (card === el);
        card.style.background = isSel ? '#0C7D9E' : '#FFFFFF';
        card.style.borderColor = isSel ? '#0C7D9E' : '#DDE3EC';
        card.style.color = isSel ? '#FFFFFF' : '#0B1F3A';
        const sub = card.querySelector('.opt-sub');
        if (sub) sub.style.color = isSel ? 'rgba(255,255,255,0.85)' : '#5B6B82';
        const radio = card.querySelector('.opt-radio');
        const dot = card.querySelector('.opt-radio-dot');
        if (radio) {
            radio.style.background = isSel ? '#FFFFFF' : 'transparent';
            radio.style.border = isSel ? 'none' : '1px solid #DDE3EC';
        }
        if (dot) dot.style.display = isSel ? 'block' : 'none';
    });
    updateSummaryText();
}

function selectPositionOption(pos, el) {
    wizardState.selectedPosOpt = pos;
    document.querySelectorAll('.pos-option-card').forEach(card => {
        const isSel = (card === el);
        card.style.background = isSel ? '#0C7D9E' : '#FFFFFF';
        card.style.borderColor = isSel ? '#0C7D9E' : '#DDE3EC';
        card.style.color = isSel ? '#FFFFFF' : '#0B1F3A';
        const radio = card.querySelector('.pos-radio');
        const dot = card.querySelector('.pos-radio-dot');
        if (radio) {
            radio.style.background = isSel ? '#FFFFFF' : 'transparent';
            radio.style.border = isSel ? 'none' : '1px solid #DDE3EC';
        }
        if (dot) dot.style.display = isSel ? 'block' : 'none';
    });

    // Update overlay bar alignment in Step 2 & Step 3
    ['overlayBarStep2', 'overlayBarStep3'].forEach(barId => {
        const bar = document.getElementById(barId);
        if (!bar) return;
        if (pos === 'bottom_right') {
            bar.style.flexDirection = 'row-reverse';
        } else {
            bar.style.flexDirection = 'row';
        }
    });
    updateSummaryText();
}

function updateSummaryText() {
    const el = document.getElementById('summaryPagePositionText');
    if (!el) return;
    if (wizardState.hasMarker) {
        el.textContent = 'Hal. 1 (Penanda)';
        return;
    }
    const pageNum = wizardState.selectedPageOpt === 'last' ? (wizardState.pageCount || 1) : 1;
    const posLabels = {
        bottom_left: 'Kiri bawah',
        bottom_center: 'Tengah bawah',
        bottom_right: 'Kanan bawah'
    };
    el.textContent = `Hal. ${pageNum} • ${posLabels[wizardState.selectedPosOpt] || 'Kiri bawah'}`;
}

function toggleSigMeta(type) {
    if (type === 'name') {
        wizardState.showName = !wizardState.showName;
        const chk = document.getElementById('chkShowName');
        if (chk) chk.style.opacity = wizardState.showName ? '1' : '0.35';
        document.querySelectorAll('.sig-name-text').forEach(el => {
            el.style.display = wizardState.showName ? 'block' : 'none';
        });
    } else if (type === 'date') {
        wizardState.showDate = !wizardState.showDate;
        const chk = document.getElementById('chkShowDate');
        if (chk) chk.style.opacity = wizardState.showDate ? '1' : '0.35';
        document.querySelectorAll('.sig-date-text').forEach(el => {
            el.style.display = wizardState.showDate ? 'block' : 'none';
        });
    }
}

// === Step 3 PIN Confirmation Modal (Node 15:3451) ===
function openPinConfirmModal() {
    const modal = document.getElementById('pinConfirmModal');
    if (!modal) return;
    modal.style.display = 'flex';
    const digits = modal.querySelectorAll('.modal-pin-digit');
    digits.forEach((d, idx) => {
        d.value = '';
        styleModalPinBox(d, idx === 0);
    });
    if (digits[0]) digits[0].focus();
}

function closePinConfirmModal() {
    const modal = document.getElementById('pinConfirmModal');
    if (modal) modal.style.display = 'none';
}

function styleModalPinBox(input, isFocused) {
    if (isFocused) {
        input.style.background = '#FFFFFF';
        input.style.boxShadow = '0px 0px 0px 2px #0C7D9E';
    } else {
        input.style.background = '#F2F3F7';
        input.style.boxShadow = 'none';
    }
}

function handleModalPinInput(e, idx) {
    const input = e.target;
    input.value = input.value.replace(/\D/g, '').slice(0, 1);
    const digits = document.querySelectorAll('.modal-pin-digit');
    if (input.value && idx < 5 && digits[idx + 1]) {
        styleModalPinBox(input, false);
        styleModalPinBox(digits[idx + 1], true);
        digits[idx + 1].focus();
    }
}

function handleModalPinKeydown(e, idx) {
    const digits = document.querySelectorAll('.modal-pin-digit');
    if (e.key === 'Backspace' && !e.target.value && idx > 0 && digits[idx - 1]) {
        styleModalPinBox(e.target, false);
        styleModalPinBox(digits[idx - 1], true);
        digits[idx - 1].focus();
    }
}

document.querySelectorAll('.modal-pin-digit').forEach(inp => {
    inp.addEventListener('focus', () => {
        document.querySelectorAll('.modal-pin-digit').forEach(other => styleModalPinBox(other, other === inp));
    });
});

function toggleLegalCheck(e) {
    e.preventDefault();
    const box = document.getElementById('modalLegalCheckbox');
    const icon = document.getElementById('modalLegalCheckIcon');
    const isChecked = box.getAttribute('data-checked') === '1';
    if (isChecked) {
        box.setAttribute('data-checked', '0');
        box.style.background = '#FFFFFF';
        box.style.border = '1px solid #CBD5E1';
        icon.style.display = 'none';
    } else {
        box.setAttribute('data-checked', '1');
        box.style.background = '#0C7D9E';
        box.style.border = 'none';
        icon.style.display = 'block';
    }
}

async function handleFinalSign() {
    const digits = Array.from(document.querySelectorAll('.modal-pin-digit')).map(el => el.value).join('');
    const errEl = document.getElementById('signingPinError');
    const btn = document.getElementById('btnSubmitSign');
    const btnLbl = document.getElementById('btnSubmitSignLabel');
    const legalBox = document.getElementById('modalLegalCheckbox');
    errEl.style.display = 'none';

    if (digits.length !== 6) {
        errEl.textContent = 'Silakan masukkan 6 digit PIN keamanan Anda.';
        errEl.style.display = 'block';
        return;
    }

    if (legalBox && legalBox.getAttribute('data-checked') !== '1') {
        errEl.textContent = 'Harap centang pernyataan persetujuan terlebih dahulu.';
        errEl.style.display = 'block';
        return;
    }

    btn.disabled = true;
    if (btnLbl) btnLbl.textContent = 'Memproses...';
    if (typeof showLoading === 'function') {
        showLoading('Membubuhkan tanda tangan digital & QR code verifikasi...');
    }

    try {
        const res = await fetch('<?= base_url('/self-sign/sign') ?>', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '<?= csrf_token() ?>'
            },
            body: new URLSearchParams({
                _csrf_token: '<?= csrf_token() ?>',
                pin: digits,
                title: wizardState.fileName,
                page: wizardState.selectedPageOpt,
                position: wizardState.selectedPosOpt
            })
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.message || 'Gagal menandatangani dokumen.');

        if (json.tracking_number) {
            const codeEl = document.getElementById('step4TrackingCode');
            if (codeEl) codeEl.textContent = json.tracking_number;
        }
        if (json.signed_at) {
            const dateEl = document.getElementById('step4SignedAt');
            if (dateEl) dateEl.textContent = json.signed_at;
        }

        if (json.download_url) {
            const dlBtn = document.getElementById('btnStep4Download');
            if (dlBtn) dlBtn.setAttribute('href', json.download_url);
            const frame4 = document.getElementById('pdfFrameStep4');
            if (frame4) frame4.setAttribute('src', json.download_url);
        }

        closePinConfirmModal();
        goToWizardStep(4);
    } catch (err) {
        errEl.textContent = err.message;
        errEl.style.display = 'block';
    } finally {
        if (typeof hideLoading === 'function') {
            hideLoading();
        }
        btn.disabled = false;
        if (btnLbl) btnLbl.textContent = 'Proses Tanda Tangan';
    }
}

function copyTrackingCode() {
    const code = document.getElementById('step4TrackingCode')?.textContent || 'TS/2026/0413';
    if (navigator.clipboard) {
        navigator.clipboard.writeText(code);
    }
}

function copyVerifyLink() {
    const code = document.getElementById('step4TrackingCode')?.textContent || 'TS/2026/0413';
    const link = window.location.origin + '<?= base_url('/verification') ?>?code=' + encodeURIComponent(code);
    if (navigator.clipboard) {
        navigator.clipboard.writeText(link);
    }
    const lbl = document.getElementById('labelCopyVerifyLink');
    if (lbl) {
        lbl.textContent = 'Tautan Verifikasi Tersalin!';
        setTimeout(() => { lbl.textContent = 'Salin Tautan Verifikasi'; }, 2000);
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    renderStepper(wizardState.step);
    await loadPdfFromDb();
    renderMarkerState();
});
</script>
