<?php
/**
 * Partial bersama halaman wizard Tanda Tangan Mandiri (Tahap 1 sampai Tahap 3)
 * untuk peran Mahasiswa dan Dosen.
 *
 * Variabel yang diharapkan:
 * - array $user
 * - int $step
 * - array $docDraft
 * - array $selfSignCreateConfig:
 *   - string route_prefix
 *   - string pin_settings_url
 *   - string step2_back_label
 *   - string success_location_prefix
 *   - string success_location_link_url
 *   - string success_location_link_label
 *   - bool show_signer_status_dot
 *   - string default_signer_name
 *   - string indexed_db_name
 *   - string session_meta_key
 */

$user = $user ?? auth_user();
$step = (int) ($step ?? 1);
$docDraft = $docDraft ?? [
    'file_name'  => '',
    'file_size'  => '',
    'file_url'   => '',
    'uploaded'   => false,
];

$selfSignCreateConfig = $selfSignCreateConfig ?? [];
$routePrefix = (string) ($selfSignCreateConfig['route_prefix'] ?? '/self-sign');
$pinSettingsPath = (string) ($selfSignCreateConfig['pin_settings_url'] ?? '/settings/pin');
$step2BackLabel = (string) ($selfSignCreateConfig['step2_back_label'] ?? 'Ganti Berkas');
$successLocationPrefix = (string) ($selfSignCreateConfig['success_location_prefix'] ?? 'Dokumen tersimpan di Dokumen Saya');
$successLocationLinkUrl = (string) ($selfSignCreateConfig['success_location_link_url'] ?? '/my-documents/self-signed');
$successLocationLinkLabel = (string) ($selfSignCreateConfig['success_location_link_label'] ?? 'Ditandatangani Sendiri.');
$showSignerStatusDot = !empty($selfSignCreateConfig['show_signer_status_dot']);
$defaultSignerName = (string) ($selfSignCreateConfig['default_signer_name'] ?? 'Mahasiswa');
$indexedDbName = (string) ($selfSignCreateConfig['indexed_db_name'] ?? 'signet_selfsign_db');
$sessionMetaKey = (string) ($selfSignCreateConfig['session_meta_key'] ?? 'signet_pdf_meta');

$step2PdfUrl = !empty($docDraft['final_pdf_url']) ? $docDraft['final_pdf_url'] : base_url($routePrefix . '/draft-preview');
$step2DownloadUrl = !empty($docDraft['download_pdf_url']) ? $docDraft['download_pdf_url'] : base_url($routePrefix . '/draft-preview?download=1');
$finalPdfUrl = !empty($docDraft['final_pdf_url']) ? $docDraft['final_pdf_url'] : '';
$finalDownloadUrl = !empty($docDraft['download_pdf_url']) ? $docDraft['download_pdf_url'] : $finalPdfUrl;
$trackingCode = trim((string) ($_GET['code'] ?? ($docDraft['tracking_code'] ?? '')));
$verifyHref = base_url('/verification' . ($trackingCode !== '' ? '?code=' . urlencode($trackingCode) : ''));
$isUploaded = !empty($docDraft['uploaded']);
$openPinModalOnLoad = (isset($_GET['modal']) && $_GET['modal'] === 'pin');
?>

<div class="selfsign-page wizard-page" data-page="self-sign-wizard" data-step="<?= $step ?>">
    <!-- Top Header: Title & Subtitle -->
    <div class="selfsign-header" style="margin-bottom: 8px;">
        <div class="selfsign-title-group">
            <h1 class="selfsign-title">Tandatangani Dokumen</h1>
            <p class="selfsign-subtitle">Ikuti tiga langkah untuk menandatangani dokumen Anda sendiri.</p>
        </div>
    </div>
    <div class="selfsign-accent-bar" style="margin-bottom: 24px;"></div>

    <!-- ================================================================= -->
    <!-- STEPPER CARD 3 TAHAP                                              -->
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

        <!-- Step 2: Konfirmasi PIN -->
        <div class="stepper-step" id="stepperNode2" data-step-num="2">
            <div class="stepper-circle-wrapper">
                <div class="stepper-circle-outer" id="stepperOuter2">
                    <div class="stepper-circle-inner" id="stepperInner2">2</div>
                </div>
                <div class="stepper-line" id="stepperLine2"></div>
            </div>
            <p class="stepper-label-title" id="stepperTitle2">Konfirmasi PIN</p>
            <p class="stepper-label-sub" id="stepperSub2">Berikutnya</p>
        </div>

        <!-- Step 3: Selesai -->
        <div class="stepper-step" id="stepperNode3" data-step-num="3">
            <div class="stepper-circle-wrapper">
                <div class="stepper-circle-outer" id="stepperOuter3">
                    <div class="stepper-circle-inner" id="stepperInner3">3</div>
                </div>
            </div>
            <p class="stepper-label-title" id="stepperTitle3">Selesai</p>
            <p class="stepper-label-sub" id="stepperSub3">Akhir</p>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- TAHAP 1: UNGGAH PDF                                               -->
    <!-- ================================================================= -->
    <div id="wizardStepPanel1" class="wizard-step-panel" style="<?= $step === 1 ? 'display: block;' : 'display: none;' ?> width: 100%;">
        <form action="<?= base_url($routePrefix . '/upload') ?>" method="POST" enctype="multipart/form-data" id="formUploadPdf" onsubmit="return handleStep1Submit(event)">
            <?= csrf_field() ?>
            <input type="file" name="document_file" id="inputPdfFile" accept="application/pdf,.pdf" style="display: none;" onchange="handleFileChange(event)">

            <div class="wizard-step1-layout" style="display: flex; gap: 24px; align-items: flex-start; width: 100%;">
                <!-- Kolom Kiri: Card Unggah Dokumen + Tombol Bawah -->
                <div class="wizard-step1-main" style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 20px;">
                    <div class="selfsign-card" style="padding: 24px; display: flex; flex-direction: column; gap: 24px;">
                        <h2 class="selfsign-card-title" style="margin: 0; font-size: 20px;">Unggah dokumen</h2>

                        <!-- STATE A: Empty Dropzone -->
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

                        <!-- STATE B: Uploaded File Card -->
                        <div id="step1FileCard" style="<?= $isUploaded ? 'display: flex;' : 'display: none;' ?> background: #F9FAFC; border: 1px solid #DDE3EC; border-radius: 4px; padding: 20px; align-items: center; justify-content: space-between; box-sizing: border-box;">
                            <div style="display: flex; align-items: center; gap: 16px; min-width: 0;">
                                <img src="<?= asset('assets/icons/figma_pdf_red.svg?v=2') ?>" alt="PDF" style="width: 45px; height: 45px; flex-shrink: 0; display: block;">
                                <div style="display: flex; flex-direction: column; gap: 6px; min-width: 0;">
                                    <p id="step1FileName" style="font-size: 16px; font-weight: 700; color: #0B1F3A; margin: 0; word-break: break-all;">
                                        <?= e($docDraft['file_name'] ?? '') ?>
                                    </p>
                                    <p id="step1FileMeta" style="font-size: 12px; font-weight: 400; color: #5B6B82; margin: 0;">
                                        <?= e($docDraft['file_size'] ?? '') ?> • 1 halaman
                                    </p>
                                    <div id="step1BadgeContainer" style="display: flex; align-items: center; gap: 10px; padding-top: 6px; flex-wrap: wrap;">
                                        <!-- Badge: Berkas sesuai / tidak sesuai -->
                                        <span id="step1Badge" style="background: #DCFCE7; padding: 4px 10px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                            <img id="step1BadgeIcon" src="<?= asset('assets/icons/figma_badge_check_green.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                                            <span id="step1BadgeText" style="font-size: 12px; font-weight: 700; color: #15803D;">Berkas sesuai</span>
                                        </span>
                                    </div>
                                    <p id="step1ValidationNote" style="font-size: 12px; margin: 2px 0 0 0; color: #047857; display: none;"></p>
                                </div>
                            </div>

                            <div class="wizard-file-card-actions">
                                <button type="button" onclick="document.getElementById('inputPdfFile').click()" style="font-size: 14px; font-weight: 700; color: #0C7D9E; text-decoration: underline; background: none; border: none; cursor: pointer; padding: 0;">
                                    Ganti berkas
                                </button>
                                <button type="button" onclick="clearSelectedFile()" title="Hapus berkas" style="width: 36px; height: 36px; border-radius: 8px; background: transparent; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; padding: 0;">
                                    <img src="<?= asset('assets/icons/figma_trash_red.svg?v=2') ?>" alt="Hapus" style="width: 36px; height: 36px; display: block;">
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi Bawah Tahap 1 -->
                    <div class="wizard-step1-actions" style="display: flex; justify-content: flex-end; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <a href="<?= base_url($routePrefix) ?>" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 4px; font-size: 14px; font-weight: 700; color: #0C7D9E; text-decoration: none;">
                            <img src="<?= asset('assets/icons/figma_arrow_back_teal.svg?v=2') ?>" alt="" style="width: 8px; height: 8px; display: block;">
                            <span>Batal</span>
                        </a>
                        <button type="submit" id="btnStep1Next" <?= $isUploaded ? '' : 'disabled' ?> style="<?= $isUploaded ? 'background: #0C7D9E; color: #FFFFFF; cursor: pointer;' : 'background: #C7D2E0; color: #8A97AB; cursor: not-allowed;' ?> display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 4px; font-size: 14px; font-weight: 700; border: none;">
                            <span>Lanjut ke Konfirmasi PIN</span>
                            <img id="btnStep1NextIcon" src="<?= asset($isUploaded ? 'assets/icons/figma_arrow_next_white.svg?v=2' : 'assets/icons/figma_arrow_next_disabled.svg?v=2') ?>" alt="" style="width: 8px; height: 8px; display: block;">
                        </button>
                    </div>
                </div>

                <!-- Kolom Kanan (Width 301.53px): Tips & Ketentuan Berkas -->
                <div class="wizard-step1-sidebar" style="width: 301.53px; flex-shrink: 0; display: flex; flex-direction: column; gap: 16px;">
                    <!-- CARD 1: Tips Posisi Tanda Tangan -->
                    <div class="selfsign-card" style="padding: 20px; display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="background: #E6F4F8; border-radius: 8px; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <img src="<?= asset('assets/icons/figma_tips_info.svg?v=2') ?>" alt="" style="width: 13.33px; height: 13.33px; display: block;">
                            </div>
                            <h3 style="font-size: 16px; font-weight: 700; color: #064559; margin: 0;">Tips posisi tanda tangan</h3>
                        </div>
                        <p style="font-size: 14px; color: #5B6B82; line-height: 22.4px; margin: 0;">
                            Tulis penanda sistem <span style="background: #F5F6FA; color: #0C7D9E; font-family: 'IBM Plex Mono', monospace; font-weight: 700; padding: 2px 6px; border-radius: 4px;">{{ttd}}</span> (wajib) dan <span style="background: #F5F6FA; color: #0C7D9E; font-family: 'IBM Plex Mono', monospace; font-weight: 700; padding: 2px 6px; border-radius: 4px;">{{qr_verifikasi}}</span> (opsional) langsung di dalam berkas dokumen Anda. Sistem akan menempatkan tanda tangan dan QR validasi tepat pada posisi penanda tersebut.
                        </p>
                    </div>

                    <!-- CARD 2: Ketentuan Berkas -->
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
    <!-- TAHAP 2: KONFIRMASI PIN & PRATINJAU DOKUMEN                       -->
    <!-- ================================================================= -->
    <div id="wizardStepPanel2" class="wizard-step-panel" style="<?= $step === 2 ? 'display: block;' : 'display: none;' ?> width: 100%;">
        <div class="selfsign-card" style="padding: 24px; display: flex; flex-direction: column; gap: 20px; width: 100%; box-sizing: border-box;">
            <!-- Header Card: Pratinjau dokumen + Tombol Aksi -->
            <div class="wizard-preview-header" style="border-bottom: 1px solid #DDE3EC; padding-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <h2 class="selfsign-card-title" style="margin: 0; font-size: 20px;">Pratinjau dokumen</h2>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <img src="<?= asset('assets/icons/figma_doc_mini_gray.svg?v=2') ?>" alt="" style="width: 12px; height: 15px; display: block;">
                        <span class="pdf-meta-label" style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; color: #6F787E;">
                            <?= e($docDraft['file_name'] ?? '') ?><?= !empty($docDraft['file_size']) ? ' · ' . e($docDraft['file_size']) : '' ?>
                        </span>
                    </div>
                </div>

                <div class="wizard-preview-actions" style="display: flex; align-items: center; gap: 12px;">
                    <button type="button" onclick="goToWizardStep(1)" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; border-radius: 8px; font-size: 14px; font-weight: 700; color: #0C7D9E; background: transparent; border: 1px solid #0C7D9E; cursor: pointer;">
                        <img src="<?= asset('assets/icons/figma_arrow_back_teal.svg?v=2') ?>" alt="" style="width: 8px; height: 8px; display: block;">
                        <span><?= e($step2BackLabel) ?></span>
                    </button>
                    <button type="button" id="btnOpenPinModal" onclick="openPinConfirmModal()" style="background: #0C7D9E; color: #FFFFFF; padding: 12px 24px; border-radius: 8px; display: inline-flex; align-items: center; gap: 10px; font-size: 15px; font-weight: 700; border: none; cursor: pointer; box-shadow: 0px 2px 4px rgba(12, 125, 158, 0.2);">
                        <img src="<?= asset('assets/icons/figma_btn_konfirmasi_pen.svg?v=2') ?>" alt="" style="width: 16px; height: 16px; display: block;">
                        <span>Konfirmasi &amp; Tandatangani</span>
                    </button>
                </div>
            </div>

            <!-- PDF Viewer Frame Besar Bersih Tanpa Background Abu-Abu -->
            <div class="wizard-pdf-mobile-bar">
                <a id="step2MobileOpenPdf" href="<?= e($step2PdfUrl) ?>" target="_blank" rel="noopener noreferrer" class="wizard-pdf-mobile-btn wizard-pdf-mobile-btn--secondary">Buka PDF</a>
                <a id="step2MobileDownloadPdf" href="<?= e($step2DownloadUrl) ?>" download class="wizard-pdf-mobile-btn wizard-pdf-mobile-btn--primary">Unduh PDF</a>
            </div>
            <div style="width: 100%; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 8px; overflow: hidden; box-shadow: 0px 1px 3px rgba(0, 0, 0, 0.08); box-sizing: border-box;">
                <iframe id="pdfFrameStep2" src="<?= e($step2PdfUrl) ?>" type="application/pdf" class="pdf-viewer-frame" style="width: 100%; height: 850px; min-height: 750px; border: none; display: block;"></iframe>
            </div>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- MODAL DIALOG KONFIRMASI PIN                                       -->
    <!-- ================================================================= -->
    <div id="pinConfirmModal" style="<?= ($step === 2 && $openPinModalOnLoad) ? 'display: flex;' : 'display: none;' ?> position: fixed; inset: 0; background: rgba(11, 31, 58, 0.6); align-items: center; justify-content: center; z-index: 9999; padding: 20px; box-sizing: border-box;">
        <div class="wizard-pin-modal-dialog" style="background: #FFFFFF; border-radius: 4px; box-shadow: 0px 20px 50px 0px rgba(11, 31, 58, 0.3); width: 520px; max-width: 100%; padding: 32px; display: flex; flex-direction: column; gap: 24px; box-sizing: border-box;">
            <!-- Header Modal -->
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <h2 style="font-size: 20px; font-weight: 700; color: #064559; margin: 0;">Konfirmasi PIN Tanda Tangan</h2>
                <button type="button" onclick="closePinConfirmModal()" style="width: 32px; height: 32px; border-radius: 8px; background: transparent; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;">
                    <img src="<?= asset('assets/icons/figma_modal_close_x.svg?v=2') ?>" alt="Tutup" style="width: 11.67px; height: 11.67px; display: block;">
                </button>
            </div>

            <!-- PIN Input Section -->
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <label style="font-size: 14px; font-weight: 700; color: #0B1F3A; text-align: center; display: block;">Masukkan 6-Digit PIN Anda</label>
                <div id="modalPinBoxes" class="wizard-pin-boxes" style="display: flex; gap: 10px; justify-content: center; padding: 4px 0;">
                    <?php for ($i = 0; $i < 6; $i++): ?>
                    <input type="password" inputmode="numeric" maxlength="1" class="modal-pin-digit" data-pin-idx="<?= $i ?>"
                           oninput="handleModalPinInput(event, <?= $i ?>)"
                           onkeydown="handleModalPinKeydown(event, <?= $i ?>)"
                           style="width: 44px; height: 52px; border-radius: 8px; background: #F2F3F7; border: none; text-align: center; font-size: 20px; font-weight: 700; color: #064559; outline: none; box-sizing: border-box;">
                    <?php endfor; ?>
                </div>
                <div id="signingPinError" style="display: none; background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; padding: 8px 12px; border-radius: 4px; font-size: 12px; text-align: center;"></div>
                <div style="text-align: right;">
                    <a href="<?= base_url($pinSettingsPath) ?>" style="font-size: 12px; font-weight: 700; color: #0C7D9E; text-decoration: none;">Lupa PIN?</a>
                </div>
            </div>

            <!-- Footer Buttons -->
            <div class="wizard-pin-modal-footer" style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; padding-top: 8px;">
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
    <!-- TAHAP 3: SELESAI                                                  -->
    <!-- ================================================================= -->
    <div id="wizardStepPanel3" class="wizard-step-panel" style="<?= $step === 3 ? 'display: flex;' : 'display: none;' ?> flex-direction: column; gap: 24px; width: 100%;">
        <!-- Top Success Banner Card -->
        <div class="selfsign-card" style="padding: 32px 24px; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 12px; width: 100%; box-sizing: border-box;">
            <div style="background: #DCFCE7; border-radius: 50%; width: 64px; height: 64px; display: flex; align-items: center; justify-content: center;">
                <img src="<?= asset('assets/icons/figma_step4_success_check.svg?v=2') ?>" alt="" style="width: 30px; height: 30px; display: block;">
            </div>
            <div>
                <h2 style="font-size: 24px; font-weight: 600; color: #064559; margin: 0 0 4px 0;">Dokumen berhasil ditandatangani</h2>
                <p style="font-size: 14px; color: #5B6B82; margin: 0;">
                    <?= e($successLocationPrefix) ?> &gt;
                    <a href="<?= base_url($successLocationLinkUrl) ?>" style="color: #0C7D9E; font-weight: 600; text-decoration: underline;"><?= e($successLocationLinkLabel) ?></a>
                </p>
            </div>
        </div>

        <!-- Bottom 2-Column Layout: Pratinjau Dokumen & Detail Dokumen -->
        <div class="wizard-step3-layout" style="display: flex; gap: 24px; align-items: flex-start; width: 100%;">
            <!-- Left Card: Pratinjau Dokumen -->
            <div class="selfsign-card wizard-step3-preview" style="flex: 1; min-width: 0; padding: 24px; display: flex; flex-direction: column; gap: 16px; box-sizing: border-box;">
                <div style="border-bottom: 1px solid #DDE3EC; padding-bottom: 16px; display: flex; flex-direction: column; gap: 6px;">
                    <h3 class="selfsign-card-title" style="margin: 0; font-size: 20px;">Pratinjau dokumen</h3>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <img src="<?= asset('assets/icons/figma_doc_mini_gray.svg?v=2') ?>" alt="" style="width: 12px; height: 15px; display: block;">
                        <span class="pdf-meta-label" style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; color: #6F787E;">
                            <?= e($docDraft['file_name'] ?? '') ?><?= !empty($docDraft['file_size']) ? ' · ' . e($docDraft['file_size']) : '' ?>
                        </span>
                    </div>
                </div>

                <!-- PDF Viewer Besar Tanpa Background Abu-Abu -->
                <div class="wizard-pdf-mobile-bar">
                    <a id="step3MobileOpenPdf" href="<?= e($finalPdfUrl) ?>" target="_blank" rel="noopener noreferrer" class="wizard-pdf-mobile-btn wizard-pdf-mobile-btn--secondary">Buka PDF</a>
                    <a id="step3MobileDownloadPdf" href="<?= e($finalDownloadUrl) ?>" download class="wizard-pdf-mobile-btn wizard-pdf-mobile-btn--primary">Unduh PDF</a>
                </div>
                <div style="width: 100%; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 8px; overflow: hidden; box-shadow: 0px 1px 3px rgba(0, 0, 0, 0.08); box-sizing: border-box;">
                    <iframe id="pdfFrameStep3" src="<?= e($finalPdfUrl) ?>" type="application/pdf" class="pdf-viewer-frame" style="width: 100%; height: 850px; min-height: 750px; border: none; display: block;"></iframe>
                </div>
            </div>

            <!-- Right Column: Detail Dokumen -->
            <div class="wizard-step3-details" style="width: 389.33px; flex-shrink: 0; display: flex; flex-direction: column; gap: 16px;">
                <!-- Card 1: Detail dokumen -->
                <div style="background: #FFFFFF; border-radius: 12px; box-shadow: 0px 1px 1px 0px rgba(0, 0, 0, 0.25); padding: 24px; display: flex; flex-direction: column; gap: 14px; box-sizing: border-box;">
                    <h3 style="font-size: 16px; font-weight: 700; color: #064559; margin: 0;">Detail dokumen</h3>

                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <div class="wizard-detail-row" style="border-bottom: 1px solid #F0F3F8; padding-bottom: 11px; display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: 14px; color: #5B6B82;">Nomor dokumen</span>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span id="step4TrackingCode" style="font-size: 14px; font-weight: 700; color: #0B1F3A;"><?= e($trackingCode) ?></span>
                                <button type="button" onclick="copyTrackingCode()" title="Salin Nomor Dokumen" style="background: #F2F3F7; width: 24px; height: 24px; border-radius: 4px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;">
                                    <img src="<?= asset('assets/icons/figma_step4_copy.svg?v=2') ?>" alt="Salin" style="width: 10px; height: 11.67px; display: block;">
                                </button>
                            </div>
                        </div>

                        <div class="wizard-detail-row" style="border-bottom: 1px solid #F0F3F8; padding-bottom: 11px; display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: 14px; color: #5B6B82;">Ditandatangani</span>
                            <span id="step4SignedAt" style="font-size: 14px; font-weight: 600; color: #0B1F3A;"><?= date('d M Y, H.i') ?> WIB</span>
                        </div>

                        <div class="wizard-detail-row" style="border-bottom: 1px solid #F0F3F8; padding-bottom: 11px; display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: 14px; color: #5B6B82;">Penandatangan</span>
                            <span style="display: inline-flex; align-items: center; gap: 6px;">
                                <?php if ($showSignerStatusDot): ?>
                                <span style="width: 8px; height: 8px; border-radius: 50%; background: #0C7D9E;"></span>
                                <?php endif; ?>
                                <span style="font-size: 14px; font-weight: 600; color: #0B1F3A;"><?= e($user['name'] ?? $defaultSignerName) ?></span>
                            </span>
                        </div>

                        <div class="wizard-detail-row" style="display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: 14px; color: #5B6B82;">Status</span>
                            <span style="background: #DCFCE7; padding: 4px 12px; border-radius: 9999px; display: inline-flex; align-items: center; gap: 6px;">
                                <img src="<?= asset('assets/icons/figma_step4_status_check.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                                <span style="font-size: 12px; font-weight: 700; color: #15803D;">Dokumen asli</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Action Buttons Stack -->
                <div style="background: #FFFFFF; border-radius: 12px; box-shadow: 0px 1px 1px 0px rgba(0, 0, 0, 0.25); padding: 24px; display: flex; flex-direction: column; gap: 10px; box-sizing: border-box;">
                    <a id="btnStep4Download" href="<?= e($finalDownloadUrl) ?>" download="<?= e($docDraft['file_name'] ?? 'Dokumen_Bertanda_Tangan.pdf') ?>" style="background: #0C7D9E; color: #FFFFFF; height: 44px; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; font-weight: 700; text-decoration: none; width: 100%; box-sizing: border-box;">
                        <img src="<?= asset('assets/icons/figma_step4_download.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                        <span>Unduh Dokumen</span>
                    </a>

                    <button type="button" onclick="copyVerifyLink()" style="background: transparent; color: #0C7D9E; height: 44px; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; font-weight: 700; border: none; cursor: pointer; width: 100%;">
                        <img src="<?= asset('assets/icons/figma_step4_link.svg?v=2') ?>" alt="" style="width: 15px; height: 7.5px; display: block;">
                        <span id="labelCopyVerifyLink">Salin Tautan Verifikasi</span>
                    </button>

                    <a id="btnStep4Verify" href="<?= e($verifyHref) ?>" style="background: transparent; color: #0C7D9E; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; font-weight: 700; text-decoration: none; width: 100%;">
                        <img src="<?= asset('assets/icons/figma_step4_verify_shield.svg?v=2') ?>" alt="" style="width: 12px; height: 15px; display: block;">
                        <span>Verifikasi Dokumen</span>
                    </a>

                    <a href="<?= base_url($routePrefix . '/create?step=1&new=1') ?>" onclick="clearStoredPdf(); return true;" style="background: transparent; color: #0C7D9E; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; font-weight: 700; text-decoration: none; width: 100%;">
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
const SELF_SIGN_DB_NAME = '<?= addslashes($indexedDbName) ?>';
const SELF_SIGN_META_KEY = '<?= addslashes($sessionMetaKey) ?>';
const SELF_SIGN_UPLOAD_URL = '<?= base_url($routePrefix . '/upload') ?>';
const SELF_SIGN_SIGN_URL = '<?= base_url($routePrefix . '/sign') ?>';

let wizardState = {
    step: <?= $step ?>,
    fileName: '<?= addslashes($docDraft['file_name'] ?? '') ?>',
    fileSize: '<?= addslashes($docDraft['file_size'] ?? '') ?>',
    pageCount: 1,
    pdfBlobUrl: null
};

// === IndexedDB helper so the uploaded PDF Blob persists across page reloads ===
function openPdfDb() {
    return new Promise((resolve) => {
        if (!window.indexedDB) return resolve(null);
        const req = indexedDB.open(SELF_SIGN_DB_NAME, 1);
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
        sessionStorage.setItem(SELF_SIGN_META_KEY, JSON.stringify(meta));
        const db = await openPdfDb();
        if (!db) return;
        const tx = db.transaction('pdfs', 'readwrite');
        tx.objectStore('pdfs').put(file, 'current_pdf');
    } catch (e) {
        console.warn('[self-sign] Gagal menyimpan draf PDF lokal:', e);
    }
}

async function loadPdfFromDb() {
    try {
        if (wizardState.step === 3 || wizardState.step === 2) {
            // Pada tahap 2/3, jangan timpa viewer dengan dokumen mentah dari IndexedDB
            return;
        }
        const metaRaw = sessionStorage.getItem(SELF_SIGN_META_KEY);
        if (metaRaw) {
            const meta = JSON.parse(metaRaw);
            if (meta.fileName) wizardState.fileName = meta.fileName;
            if (meta.fileSize) wizardState.fileSize = meta.fileSize;
            if (meta.pageCount) wizardState.pageCount = meta.pageCount;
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
    } catch (e) {
        console.warn('[self-sign] Gagal memuat draf PDF lokal:', e);
    }
}

async function clearStoredPdf() {
    try {
        sessionStorage.removeItem(SELF_SIGN_META_KEY);
        const db = await openPdfDb();
        if (!db) return;
        const tx = db.transaction('pdfs', 'readwrite');
        tx.objectStore('pdfs').delete('current_pdf');
    } catch (e) {
        console.warn('[self-sign] Gagal membersihkan draf PDF lokal:', e);
    }
}

function applyPdfViewerUrl(url) {
    if (!url) return;
    // Jika berada di Step 2 atau 3 dan frame sudah memuat signed PDF, jangan timpa dengan blob mentah
    const frame2 = document.getElementById('pdfFrameStep2');
    if (frame2 && (!frame2.src || !frame2.src.includes('signed_')) && wizardState.step !== 3) {
        frame2.setAttribute('src', url);
    }
    const dlBtn = document.getElementById('btnStep4Download');
    if (dlBtn && wizardState.step !== 3 && (!dlBtn.href || !dlBtn.href.includes('signed_'))) {
        dlBtn.setAttribute('href', url);
        dlBtn.setAttribute('download', wizardState.fileName);
    }
    document.querySelectorAll('.pdf-name-label').forEach(el => {
        el.textContent = wizardState.fileName;
    });
    document.querySelectorAll('.pdf-meta-label').forEach(el => {
        el.textContent = wizardState.fileName + ' · ' + wizardState.fileSize;
    });
}

// === Render Stepper (3 Tahap) ===
function renderStepper(step) {
    const subLabels = {
        1: step === 1 ? 'Sedang dikerjakan' : 'Selesai',
        2: step < 2 ? 'Berikutnya' : (step === 2 ? 'Sedang dikerjakan' : 'Selesai'),
        3: step < 3 ? 'Akhir' : 'Selesai'
    };

    for (let i = 1; i <= 3; i++) {
        const outer = document.getElementById('stepperOuter' + i);
        const inner = document.getElementById('stepperInner' + i);
        const title = document.getElementById('stepperTitle' + i);
        const sub = document.getElementById('stepperSub' + i);
        const line = document.getElementById('stepperLine' + i);

        const isCompleted = (i < step) || (i === 3 && step === 3);
        const isActive = (i === step && step < 3);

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
    for (let i = 1; i <= 3; i++) {
        const panel = document.getElementById('wizardStepPanel' + i);
        if (!panel) continue;
        if (i === step) {
            panel.style.display = (i === 3) ? 'flex' : 'block';
        } else {
            panel.style.display = 'none';
        }
    }
    renderStepper(step);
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

window.addEventListener('popstate', () => {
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
        } catch (err) {
            console.warn('[self-sign] Gagal menyinkronkan berkas ke input file:', err);
        }
        processSelectedPdf(e.dataTransfer.files[0]);
    }
}

let isDocumentValid = <?= ($isUploaded && !empty($docDraft['has_marker'])) ? 'true' : 'false' ?>;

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
    try {
        const rawText = await file.text();
        const matches = rawText.match(/\/Type\s*\/Page\b/g);
        if (matches && matches.length > 0) {
            pageCount = matches.length;
        }
    } catch (err) {
        console.warn('[self-sign] Gagal membaca jumlah halaman PDF:', err);
    }

    wizardState.fileName = file.name;
    wizardState.fileSize = sizeStr;
    wizardState.pageCount = pageCount;

    if (wizardState.pdfBlobUrl) {
        URL.revokeObjectURL(wizardState.pdfBlobUrl);
    }
    wizardState.pdfBlobUrl = URL.createObjectURL(file);

    // Update UI Tahap 1 ke status memeriksa
    document.getElementById('step1DropzoneEmpty').style.display = 'none';
    document.getElementById('step1FileCard').style.display = 'flex';
    document.getElementById('step1FileName').textContent = wizardState.fileName;
    document.getElementById('step1FileMeta').textContent = `${wizardState.fileSize} • ${wizardState.pageCount} halaman`;

    const badge = document.getElementById('step1Badge');
    const badgeIcon = document.getElementById('step1BadgeIcon');
    const badgeText = document.getElementById('step1BadgeText');
    const noteEl = document.getElementById('step1ValidationNote');
    const nextBtn = document.getElementById('btnStep1Next');
    const nextIcon = document.getElementById('btnStep1NextIcon');

    // Tampilkan status memeriksa
    badge.style.background = '#FEF3C7';
    badgeText.style.color = '#92400E';
    badgeText.textContent = 'Memeriksa penanda dokumen...';
    noteEl.style.display = 'none';

    // Kunci tombol terlebih dahulu selama validasi
    isDocumentValid = false;
    nextBtn.disabled = true;
    nextBtn.style.background = '#C7D2E0';
    nextBtn.style.color = '#8A97AB';
    nextBtn.style.cursor = 'not-allowed';
    if (nextIcon) nextIcon.src = ARROW_NEXT_DISABLED;

    applyPdfViewerUrl(wizardState.pdfBlobUrl);

    // Upload & validasi penanda {{ttd}} (wajib) dan {{qr_verifikasi}} (opsional)
    try {
        const fd = new FormData();
        fd.append('_csrf_token', '<?= csrf_token() ?>');
        fd.append('document_file', file);
        const res = await fetch(SELF_SIGN_UPLOAD_URL, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '<?= csrf_token() ?>',
                'Accept': 'application/json'
            },
            body: fd
        });
        const data = await res.json();

        if (res.ok && data && data.valid) {
            isDocumentValid = true;
            await savePdfToDb(file, {
                fileName: wizardState.fileName,
                fileSize: wizardState.fileSize,
                pageCount: wizardState.pageCount
            });

            // Badge Valid
            badge.style.background = '#DCFCE7';
            badgeText.style.color = '#15803D';
            badgeText.textContent = 'Berkas sesuai';
            if (badgeIcon) badgeIcon.src = '<?= asset('assets/icons/figma_badge_check_green.svg?v=2') ?>';

            noteEl.style.display = 'block';
            noteEl.style.color = '#047857';
            noteEl.textContent = (data.draft && data.draft.has_qr)
                ? 'Penanda {{ttd}} dan {{qr_verifikasi}} terdeteksi.'
                : 'Penanda {{ttd}} terdeteksi.';

            if (data.warning) {
                noteEl.style.color = '#B45309';
                noteEl.textContent = 'Penanda terdeteksi, tetapi pratinjau tanda tangan gagal dibuat: ' + data.warning;
            }

            // Aktifkan tombol Lanjut
            nextBtn.disabled = false;
            nextBtn.style.background = '#0C7D9E';
            nextBtn.style.color = '#FFFFFF';
            nextBtn.style.cursor = 'pointer';
            if (nextIcon) nextIcon.src = ARROW_NEXT_WHITE;

            // Tampilkan berkas yang sudah dibubuhi tanda tangan di pratinjau Tahap 2 & 3
            if (data.signed_pdf_url) {
                const previewUrl = data.signed_pdf_url;
                const draftDownloadUrl = previewUrl + (previewUrl.includes('?') ? '&download=1' : '?download=1');
                const frame2 = document.getElementById('pdfFrameStep2');
                if (frame2) frame2.setAttribute('src', previewUrl);
                const mob2Open = document.getElementById('step2MobileOpenPdf');
                if (mob2Open) mob2Open.setAttribute('href', previewUrl);
                const mob2Dl = document.getElementById('step2MobileDownloadPdf');
                if (mob2Dl) mob2Dl.setAttribute('href', draftDownloadUrl);
                const frame3 = document.getElementById('pdfFrameStep3');
                if (frame3) frame3.setAttribute('src', previewUrl);
                const dlBtn = document.getElementById('btnStep4Download');
                if (dlBtn) dlBtn.setAttribute('href', draftDownloadUrl);
            }

            if (data.tracking_code) {
                const codeEl = document.getElementById('step4TrackingCode');
                if (codeEl) codeEl.textContent = data.tracking_code;
                const verifyBtn = document.getElementById('btnStep4Verify');
                if (verifyBtn) verifyBtn.setAttribute('href', '<?= base_url('/verification') ?>?code=' + encodeURIComponent(data.tracking_code));
            }
        } else {
            isDocumentValid = false;
            const missingVars = (data && data.missing && data.missing.length > 0)
                ? data.missing.join(' dan ')
                : '{{ttd}}';
            const scanFailed = !!(data && data.scan && data.scan.status === 'error');

            // Badge Tidak Valid
            badge.style.background = '#FEE2E2';
            badgeText.style.color = '#DC2626';
            badgeText.textContent = scanFailed ? 'Gagal memindai berkas' : 'Berkas tidak valid';

            noteEl.style.display = 'block';
            noteEl.style.color = '#DC2626';
            if (scanFailed && data.message) {
                // Tampilkan penyebab teknis yang sebenarnya (dependensi Node.js
                // belum terpasang, PDF rusak, dsb.) agar bisa langsung diperbaiki.
                noteEl.textContent = data.message;
            } else {
                noteEl.textContent = `Penanda ${missingVars} tidak ditemukan. Dokumen wajib memuat penanda sistem {{ttd}}.`;
            }

            // Tetap kunci tombol Lanjut
            nextBtn.disabled = true;
            nextBtn.style.background = '#C7D2E0';
            nextBtn.style.color = '#8A97AB';
            nextBtn.style.cursor = 'not-allowed';
            if (nextIcon) nextIcon.src = ARROW_NEXT_DISABLED;
        }
    } catch (e) {
        badge.style.background = '#FEE2E2';
        badgeText.style.color = '#DC2626';
        badgeText.textContent = 'Gagal memvalidasi berkas';
        noteEl.style.display = 'block';
        noteEl.style.color = '#DC2626';
        noteEl.textContent = 'Terjadi kesalahan koneksi saat memeriksa dokumen.';
    }
}

function clearSelectedFile() {
    const input = document.getElementById('inputPdfFile');
    if (input) input.value = '';
    document.getElementById('step1DropzoneEmpty').style.display = 'flex';
    document.getElementById('step1FileCard').style.display = 'none';

    isDocumentValid = false;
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
    if (!isDocumentValid) {
        alert('Dokumen tidak valid. Harap unggah dokumen yang memuat penanda {{ttd}}.');
        return false;
    }
    goToWizardStep(2);
    return false;
}

// === PIN Confirmation Modal ===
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

async function handleFinalSign() {
    const digits = Array.from(document.querySelectorAll('.modal-pin-digit')).map(el => el.value).join('');
    const errEl = document.getElementById('signingPinError');
    const btn = document.getElementById('btnSubmitSign');
    const btnLbl = document.getElementById('btnSubmitSignLabel');
    errEl.style.display = 'none';

    if (digits.length !== 6) {
        errEl.textContent = 'Silakan masukkan 6 digit PIN keamanan Anda.';
        errEl.style.display = 'block';
        return;
    }

    btn.disabled = true;
    if (btnLbl) btnLbl.textContent = 'Memproses...';
    if (typeof showLoading === 'function') {
        showLoading('Membubuhkan tanda tangan digital & QR code verifikasi...');
    }

    try {
        const res = await fetch(SELF_SIGN_SIGN_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '<?= csrf_token() ?>'
            },
            body: new URLSearchParams({
                _csrf_token: '<?= csrf_token() ?>',
                pin: digits,
                title: wizardState.fileName
            })
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.message || 'Gagal menandatangani dokumen.');

        if (json.tracking_number) {
            const codeEl = document.getElementById('step4TrackingCode');
            if (codeEl) codeEl.textContent = json.tracking_number;
            const verifyBtn = document.getElementById('btnStep4Verify');
            if (verifyBtn) verifyBtn.setAttribute('href', '<?= base_url('/verification') ?>?code=' + encodeURIComponent(json.tracking_number));
        }
        if (json.signed_at) {
            const dateEl = document.getElementById('step4SignedAt');
            if (dateEl) dateEl.textContent = json.signed_at;
        }

        const previewUrl = json.preview_url || json.download_url || '';
        const downloadUrl = json.download_url || previewUrl;
        if (downloadUrl) {
            const dlBtn = document.getElementById('btnStep4Download');
            if (dlBtn) dlBtn.setAttribute('href', downloadUrl);
            const mob3Dl = document.getElementById('step3MobileDownloadPdf');
            if (mob3Dl) mob3Dl.setAttribute('href', downloadUrl);
        }
        if (previewUrl) {
            const frame3 = document.getElementById('pdfFrameStep3');
            if (frame3) frame3.setAttribute('src', previewUrl);
            const mob3Open = document.getElementById('step3MobileOpenPdf');
            if (mob3Open) mob3Open.setAttribute('href', previewUrl);
            wizardState.pdfBlobUrl = null;
        }

        await clearStoredPdf();
        closePinConfirmModal();
        goToWizardStep(3);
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
    const code = document.getElementById('step4TrackingCode')?.textContent || '';
    if (code && navigator.clipboard) {
        navigator.clipboard.writeText(code);
    }
}

function copyVerifyLink() {
    const code = document.getElementById('step4TrackingCode')?.textContent || '';
    if (!code) return;
    const link = '<?= base_url('/verification') ?>?code=' + encodeURIComponent(code);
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
    // Jika berada di step 1 dan dibuka langsung (bukan navigasi mundur), bersihkan penyimpanan lokal
    const urlParams = new URLSearchParams(window.location.search);
    const hasExplicitStep = urlParams.has('step');
    if (wizardState.step === 1 && !hasExplicitStep) {
        await clearStoredPdf();
    } else if (wizardState.step === 2) {
        await loadPdfFromDb();
    }
});
</script>
