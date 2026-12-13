<?php
/**
 * View: Detail Permintaan Surat & Pelacak Alur Vertikal Dosen
 * Figma Nodes: #528:3209 (Baru), #533:3941 (Selesai), #534:4342 (Kirim Langsung), #535:4851 (Ditolak)
 */

$status = $request['status'] ?? 'baru';
$isSentWithoutOfficial = !empty($request['is_sent_without_official']);
$isRejectedByStaff = \App\Models\PermintaanDosen::isRejectedByStaff($request);
$isCancelledByDosen = \App\Models\PermintaanDosen::isCancelledByDosen($request);
$isTerminated = $isRejectedByStaff || $isCancelledByDosen;
$documentNumber = $request['document_number'] ?? ($request['related_submission_code'] ?? ($request['request_code'] ?? '-'));
$signedByInfo = array_key_exists('signed_by_info', $request)
    ? (string) ($request['signed_by_info'] ?? '')
    : (format_lecturer_request_signed_by_info($request) ?? '');
$unitFallback = !empty($request['directed_to'])
    ? (string) $request['directed_to']
    : (!empty($request['requester_unit']) ? 'Staff TU ' . (string) $request['requester_unit'] : 'Staff TU');
$staffName = !empty($request['assigned_staff_name']) ? (string) $request['assigned_staff_name'] : $unitFallback;
$targetRecipient = trim((string) ($request['target_recipient'] ?? ''));
$attachments = $request['attachments'] ?? [];
$requesterName = $request['requester_name'] ?? ($user['name'] ?? 'Dosen');
[$step1State, $step2State, $step3State, $step4State] = \App\Models\PermintaanDosen::resolveStepperStates($status);
?>

<div style="display: flex; flex-direction: column; gap: 20px; font-family: 'DM Sans', sans-serif;">

    <!-- 1. Breadcrumb Navigasi (Figma #528:3209) -->
    <div style="display: flex; align-items: center; gap: 8px; font-size: 14px; color: #5B6B82;">
        <a href="<?= base_url('/dosen/dashboard') ?>" style="color: #5B6B82; text-decoration: none; transition: color 0.2s ease;">Home</a>
        <span>/</span>
        <a href="<?= base_url('/dosen/minta-surat') ?>" style="color: #5B6B82; text-decoration: none; transition: color 0.2s ease;">Minta Surat</a>
        <span>/</span>
        <span style="color: #0B1F3A; font-weight: 500;"><?= e($request['title'] ?? 'Surat Permintaan') ?></span>
    </div>

    <!-- 2. Page Header: Judul Surat + Kode Chip + Badge Status + Tombol Kembali (Figma #528:3209) -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <h1 style="font-family: 'DM Sans', sans-serif; font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0; line-height: 1.2; letter-spacing: -0.01em;">
                <?= e($request['title'] ?? 'Surat Permintaan') ?>
            </h1>
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <!-- Request Code Chip -->
                <div style="background: #E0F2FE; border-radius: 4px; padding: 2px 8px; font-family: 'IBM Plex Mono', monospace; font-size: 14px; font-weight: 500; color: #0284C7; line-height: 20px;">
                    <?= e($request['request_code'] ?? 'PMT-2026-0001') ?>
                </div>

                <!-- Timestamp -->
                <span style="font-size: 14px; color: #5B6B82;">
                    Diminta <?= format_indo_date($request['created_at'] ?? 'now', true, true) ?> WIB
                </span>

                <!-- Status Badge -->
                <?php if ($status === 'baru'): ?>
                    <div style="display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500; background: #E2E8F0; color: #334155; border: 1px solid #CBD5E1;">
                        • Baru
                    </div>
                <?php elseif ($status === 'diproses'): ?>
                    <div style="display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500; background: #FEF3C7; color: #D97706; border: 1px solid #FDE68A;">
                        • Diproses
                    </div>
                <?php elseif ($status === 'selesai'): ?>
                    <div style="display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500; background: #ECFDF5; color: #059669; border: 1px solid #A7F3D0;">
                        <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M2.5 6L5 8.5L9.5 3.5" stroke="#059669" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Selesai</span>
                    </div>
                <?php elseif ($isRejectedByStaff): ?>
                    <div style="display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500; background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA;">
                        <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="6" cy="6" r="5" stroke="#DC2626" stroke-width="1.2"/>
                            <path d="M4 4L8 8M8 4L4 8" stroke="#DC2626" stroke-width="1.2" stroke-linecap="round"/>
                        </svg>
                        <span>Ditolak</span>
                    </div>
                <?php elseif ($isCancelledByDosen): ?>
                    <div style="display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500; background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;">
                        <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="6" cy="6" r="5" stroke="#475569" stroke-width="1.2"/>
                            <path d="M4 4L8 8M8 4L4 8" stroke="#475569" stroke-width="1.2" stroke-linecap="round"/>
                        </svg>
                        <span>Dibatalkan</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tombol Kembali (Figma #531:3806) -->
        <a href="<?= base_url('/dosen/minta-surat') ?>" style="display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 16px; border: 1px solid #CBD5E1; border-radius: 6px; background: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; color: #34445C; text-decoration: none; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: background-color 0.2s ease;">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M7.99923 3.33276L3.33203 7.99996L7.99923 12.6672M3.33203 7.99996H12.6664" stroke-width="1.7" stroke-linecap="round" stroke="#34445C"/>
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <!-- 3. Layout Grid 2 Kolom (Kiri: Rincian & Lampiran, Kanan: Stepper & Hasil Surat) -->
    <div style="display: flex; gap: 24px; align-items: flex-start; flex-wrap: wrap;">

        <!-- KOLOM KIRI: RINCIAN PERMINTAAN & LAMPIRAN (~674px) -->
        <div class="minta-surat-detail-main">

            <!-- Card: Rincian Permintaan (Figma #528:3209) -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column; gap: 16px;">
                <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                    Rincian Permintaan
                </h2>

                <div style="display: flex; flex-direction: column;">
                    <!-- Row 1: Jenis Surat -->
                    <div class="minta-surat-kv-row">
                        <span class="minta-surat-kv-label">Jenis surat</span>
                        <div class="minta-surat-kv-value minta-surat-kv-value--inline">
                            <span class="minta-surat-kv-text">
                                <?= e($request['document_type_name'] ?? $request['title']) ?>
                            </span>
                            <?php if (!empty($request['document_type_category'])): ?>
                                <span style="background: #E0F2FE; color: #0284C7; font-size: 12px; font-weight: 500; padding: 2px 8px; border-radius: 4px;">
                                    <?= e(\App\Models\PermintaanDosen::categoryLabel($request['document_type_category'])) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($targetRecipient !== ''): ?>
                        <!-- Row 2: Ditujukan Kepada (opsional, disembunyikan saat kosong) -->
                        <div class="minta-surat-kv-row">
                            <span class="minta-surat-kv-label">Ditujukan Kepada</span>
                            <span class="minta-surat-kv-value minta-surat-kv-text">
                                <?= e($targetRecipient) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <!-- Row 3: Keperluan -->
                    <div class="minta-surat-kv-row minta-surat-kv-row--top">
                        <span class="minta-surat-kv-label" style="padding-top: 2px;">Keperluan</span>
                        <span class="minta-surat-kv-value minta-surat-kv-value--purpose">
                            <?= e($request['purpose'] ?? '-') ?>
                        </span>
                    </div>

                    <!-- Row 4: Dibutuhkan Paling Lambat -->
                    <div class="minta-surat-kv-row">
                        <span class="minta-surat-kv-label">Dibutuhkan paling lambat</span>
                        <div class="minta-surat-kv-value minta-surat-kv-value--stack">
                            <span class="minta-surat-kv-text">
                                <?= !empty($request['needed_by']) ? format_indo_date($request['needed_by'], false, true) : '-' ?>
                            </span>
                            <?php if (!empty($relativeDaysText)): ?>
                                <span style="font-size: 14px; color: #5B6B82;">
                                    <?= e($relativeDaysText) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Row 5: Ditujukan Ke -->
                    <div class="minta-surat-kv-row minta-surat-kv-row--last">
                        <span class="minta-surat-kv-label">Ditujukan ke</span>
                        <span class="minta-surat-kv-value minta-surat-kv-text">
                            <?= e(!empty($request['directed_to']) ? $request['directed_to'] : 'Staff TU') ?>
                        </span>
                    </div>
                </div>

                <!-- Box Catatan Dosen (Figma #535:4991 & #528:3209) -->
                <?php if (!empty($request['requester_note'])): ?>
                    <div style="background: #E6F4F8; border-radius: 4px; padding: 14px 16px; display: flex; gap: 12px; align-items: flex-start; border: 1px solid rgba(186, 230, 253, 0.4); margin-top: 4px;">
                        <div style="flex-shrink: 0; margin-top: 2px;">
                            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M16.5002 12.75C16.5002 13.1479 16.3422 13.5294 16.0608 13.8107C15.7795 14.092 15.398 14.2501 15.0001 14.2501H5.12031C4.72249 14.2501 4.34099 14.4082 4.05973 14.6896L2.4081 16.3411C2.33362 16.4155 2.23874 16.4662 2.13544 16.4868C2.03215 16.4073 1.92508 16.4968 1.82778 16.4565C1.73048 16.4162 1.64731 16.3479 1.58879 16.2604C1.53028 16.1728 1.49904 16.0699 1.49902 15.9646V3.75001C1.49902 3.35218 1.65707 2.97065 1.9384 2.68934C2.21973 2.40804 2.60129 2.25 2.99914 2.25H15.0001C15.398 2.25 15.7795 2.40804 16.0608 2.68934C16.3422 2.97065 16.5002 3.35218 16.5002 3.75001V12.75Z" stroke-width="1.7" stroke-linecap="round" stroke="#0C7D9E"/>
                            </svg>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 4px;">
                            <div style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; color: #0C7D9E;">
                                Catatan dosen
                            </div>
                            <div style="font-family: 'DM Sans', sans-serif; font-size: 15px; color: #334155; line-height: 1.4;">
                                <?= nl2br(e($request['requester_note'])) ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Card: Lampiran (Figma #535:4997 & #528:3209) -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column; gap: 16px;">
                <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                    Lampiran
                </h2>

                <?php if (empty($attachments)): ?>
                    <p style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #5B6B82; font-style: italic; margin: 0;">
                        Tidak ada berkas lampiran yang diunggah.
                    </p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php foreach ($attachments as $att): ?>
                            <?php
                            $ext = strtolower($att['file_type'] ?? pathinfo($att['file_name'] ?? '', PATHINFO_EXTENSION));
                            $isPdf = ($ext === 'pdf');
                            $sizeKb = round(($att['file_size'] ?? 0) / 1024);
                            $downloadUrl = (!empty($request['id']) && !empty($att['id']))
                                ? base_url('/dosen/minta-surat/' . (int) $request['id'] . '/lampiran/' . (int) $att['id'] . '/download')
                                : '#';
                            ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border: 1px solid #E2E8F0; border-radius: 6px; background: #FFFFFF;">
                                <div style="display: flex; align-items: center; gap: 14px; min-width: 0;">
                                    <!-- Format Badge -->
                                    <?php if ($isPdf): ?>
                                        <div style="width: 38px; height: 44px; border-radius: 4px; background: #FFF1F0; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #BA1A1A; flex-shrink: 0;">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14 2 14 8 20 8"></polyline>
                                            </svg>
                                            <span style="font-size: 8px; font-weight: 700; margin-top: 2px; letter-spacing: 0.5px;">PDF</span>
                                        </div>
                                    <?php else: ?>
                                        <div style="width: 38px; height: 44px; border-radius: 4px; background: #ECF5EF; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #347554; flex-shrink: 0;">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14 2 14 8 20 8"></polyline>
                                            </svg>
                                            <span style="font-size: 8px; font-weight: 700; margin-top: 2px; letter-spacing: 0.5px; text-transform: uppercase;"><?= e($ext) ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Filename & Filesize -->
                                    <div style="display: flex; flex-direction: column; gap: 2px; min-width: 0;">
                                        <span style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; font-weight: 500; color: #0B1F3A; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                            <?= e($att['file_name']) ?>
                                        </span>
                                        <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; color: #5B6B82;">
                                            <?= $sizeKb ?> KB
                                        </span>
                                    </div>
                                </div>

                                <!-- Action Unduh Button -->
                                <a href="<?= e($downloadUrl) ?>" download style="display: inline-flex; align-items: center; gap: 6px; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; color: #0C7D9E; text-decoration: none; padding: 4px 8px; flex-shrink: 0;">
                                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M6 9L2.25 5.25L3.3 4.1625L5.25 6.1125V0H6.75V6.1125L8.7 4.1625L9.75 5.25L6 9M1.5 12C1.0875 12 0.734375 11.8531 0.440625 11.5594C0.146875 11.2656 0 10.9125 0 10.5V8.25H1.5V10.5H10.5V8.25H12V10.5C12 10.9125 11.8531 11.2656 11.5594 11.5594C11.2656 11.8531 10.9125 12 10.5 12H1.5V12" fill="#0C7D9E"/>
                                    </svg>
                                    <span>Unduh</span>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- KOLOM KANAN: STATUS STEPPER & KARTU SURAT TERBIT (412px) -->
        <div class="minta-surat-detail-tracker">

            <!-- Card A: Status Permintaan (Vertical Stepper, Figma #531:3880) -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column;">
                <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 700; color: #064559; margin: 0 0 24px 0;">
                    Status Permintaan
                </h2>

                <!-- Stepper Vertical Rows -->
                <div style="display: flex; flex-direction: column;">

                    <!-- STEP 1: Diminta -->
                    <div data-step="1" data-state="<?= e($step1State) ?>" style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center; width: 28px;">
                            <!-- Completed: Teal Fill + White Checkmark (icon_stepper_check_533_4267.svg) -->
                            <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 3px solid #0C7D9E; display: flex; align-items: center; justify-content: center; flex-shrink: 0; z-index: 2;">
                                <svg width="14" height="10" viewBox="0 0 14 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M4.89571 10L0 5.25988L1.22393 4.07484L4.89571 7.62994L12.7761 0L14 1.18503L4.89571 10Z" fill="white"/>
                                </svg>
                            </div>
                            <!-- Vertical Line to Step 2 -->
                            <div style="width: 2px; height: 54px; background: <?= ($status !== 'baru') ? '#0C7D9E' : '#E2E8F0' ?>;"></div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 2px; padding-bottom: 24px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A; line-height: 20px;">
                                Diminta
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82; line-height: 18px;">
                                <?= e($requesterName) ?> – (Anda) • <?= format_indo_date($request['created_at'] ?? 'now') ?>
                            </span>
                        </div>
                    </div>

                    <!-- STEP 2: Diperiksa TU -->
                    <div data-step="2" data-state="<?= e($step2State) ?>" style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center; width: 28px;">
                            <?php if ($status === 'baru'): ?>
                                <!-- Active: Teal Fill + Gold Border + White Dot -->
                                <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 3px solid #FFCC00; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.05); flex-shrink: 0; z-index: 2;">
                                    <div style="width: 6px; height: 6px; border-radius: 9999px; background: #FFFFFF;"></div>
                                </div>
                            <?php elseif ($status === 'diproses' || $status === 'selesai'): ?>
                                <!-- Completed: Teal Check -->
                                <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 3px solid #0C7D9E; display: flex; align-items: center; justify-content: center; flex-shrink: 0; z-index: 2;">
                                    <svg width="14" height="10" viewBox="0 0 14 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M4.89571 10L0 5.25988L1.22393 4.07484L4.89571 7.62994L12.7761 0L14 1.18503L4.89571 10Z" fill="white"/>
                                    </svg>
                                </div>
                            <?php elseif ($isRejectedByStaff): ?>
                                <!-- Rejected: Red Circle + X (icon_reject_step_x_535_5043.svg) -->
                                <div style="width: 28px; height: 28px; border-radius: 9999px; background: #DC2626; border: 3px solid #DC2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0; z-index: 2;">
                                    <svg width="10" height="10" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M1 1L13 13M13 1L1 13" stroke="white" stroke-width="2.2" stroke-linecap="round"/>
                                    </svg>
                                </div>
                            <?php elseif ($isCancelledByDosen): ?>
                                <!-- Cancelled: Slate Circle + X -->
                                <div style="width: 28px; height: 28px; border-radius: 9999px; background: #64748B; border: 3px solid #64748B; display: flex; align-items: center; justify-content: center; flex-shrink: 0; z-index: 2;">
                                    <svg width="10" height="10" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M1 1L13 13M13 1L1 13" stroke="white" stroke-width="2.2" stroke-linecap="round"/>
                                    </svg>
                                </div>
                            <?php endif; ?>
                            <!-- Vertical Line to Step 3 -->
                            <div style="width: 2px; height: 54px; background: <?= in_array($status, ['diproses', 'selesai'], true) ? '#0C7D9E' : '#E2E8F0' ?>;"></div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 2px; padding-bottom: 24px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: <?= $isRejectedByStaff ? '#DC2626' : ($isCancelledByDosen ? '#475569' : '#0B1F3A') ?>; line-height: 20px;">
                                Diperiksa TU
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: <?= $isRejectedByStaff ? '#DC2626' : ($isCancelledByDosen ? '#475569' : '#5B6B82') ?>; line-height: 18px;">
                                <?php if ($status === 'baru'): ?>
                                    Menunggu Penugasan Staff TU
                                <?php elseif ($status === 'diproses'): ?>
                                    <?= e($staffName) ?> • <?= format_indo_date($request['updated_at'] ?? 'now') ?>
                                <?php elseif ($status === 'selesai'): ?>
                                    <?= e($staffName) ?> • <?= format_indo_date($request['sent_at'] ?? $request['updated_at'] ?? 'now') ?>
                                <?php elseif ($isRejectedByStaff): ?>
                                    Ditolak • <?= format_indo_date($request['updated_at'] ?? 'now') ?>
                                <?php elseif ($isCancelledByDosen): ?>
                                    Dibatalkan • <?= format_indo_date($request['updated_at'] ?? 'now') ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <!-- STEP 3: Surat Diajukan -->
                    <div data-step="3" data-state="<?= e($step3State) ?>" style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center; width: 28px;">
                            <?php if ($step3State === 'completed'): ?>
                                <!-- Completed: Teal Check -->
                                <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 3px solid #0C7D9E; display: flex; align-items: center; justify-content: center; flex-shrink: 0; z-index: 2;">
                                    <svg width="14" height="10" viewBox="0 0 14 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M4.89571 10L0 5.25988L1.22393 4.07484L4.89571 7.62994L12.7761 0L14 1.18503L4.89571 10Z" fill="white"/>
                                    </svg>
                                </div>
                            <?php elseif ($status === 'diproses'): ?>
                                <!-- Active: Teal Fill + Gold Border + White Dot -->
                                <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 3px solid #FFCC00; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.05); flex-shrink: 0; z-index: 2;">
                                    <div style="width: 6px; height: 6px; border-radius: 9999px; background: #FFFFFF;"></div>
                                </div>
                            <?php else: ?>
                                <!-- Pending: Number 3, gray border -->
                                <div style="width: 28px; height: 28px; border-radius: 9999px; background: #FFFFFF; border: 2px solid #CBD5E1; display: flex; align-items: center; justify-content: center; flex-shrink: 0; z-index: 2; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; color: #64748B;">
                                    3
                                </div>
                            <?php endif; ?>
                            <!-- Vertical Line to Step 4 -->
                            <div style="width: 2px; height: 54px; background: <?= ($step4State === 'completed') ? '#0C7D9E' : '#E2E8F0' ?>;"></div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 2px; padding-bottom: 24px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A; line-height: 20px;">
                                Surat Diajukan
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #5B6B82; line-height: 18px;">
                                <?php if ($status === 'selesai'): ?>
                                    <?php if ($isSentWithoutOfficial): ?>
                                        Berkas dikirim langsung oleh Staff TU
                                    <?php else: ?>
                                        Ditandatangani <?= e($signedByInfo) ?>
                                    <?php endif; ?>
                                <?php elseif ($status === 'diproses'): ?>
                                    Sedang diproses untuk penandatanganan pejabat
                                <?php elseif ($isTerminated): ?>
                                    Tidak dilanjutkan
                                <?php else: ?>
                                    Ditandatangani pejabat bila diperlukan
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <!-- STEP 4: Terkirim ke Anda -->
                    <div data-step="4" data-state="<?= e($step4State) ?>" style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center; width: 28px;">
                            <?php if ($step4State === 'completed'): ?>
                                <!-- Completed: Teal Check -->
                                <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 3px solid #0C7D9E; display: flex; align-items: center; justify-content: center; flex-shrink: 0; z-index: 2;">
                                    <svg width="14" height="10" viewBox="0 0 14 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M4.89571 10L0 5.25988L1.22393 4.07484L4.89571 7.62994L12.7761 0L14 1.18503L4.89571 10Z" fill="white"/>
                                    </svg>
                                </div>
                            <?php else: ?>
                                <!-- Pending: Number 4, gray border -->
                                <div style="width: 28px; height: 28px; border-radius: 9999px; background: #FFFFFF; border: 2px solid #CBD5E1; display: flex; align-items: center; justify-content: center; flex-shrink: 0; z-index: 2; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; color: #64748B;">
                                    4
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 2px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A; line-height: 20px;">
                                Terkirim ke Anda
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #5B6B82; line-height: 18px;">
                                Dokumen dapat diunduh.
                            </span>
                        </div>
                    </div>

                </div>

                <!-- Tombol Batalkan Permintaan (Hanya tampil saat status == 'baru', Figma #531:3920) -->
                <?php if ($status === 'baru'): ?>
                    <div style="border-top: 1px solid #E6EBF2; margin-top: 24px; padding-top: 20px; display: flex; flex-direction: column; align-items: center; gap: 8px;">
                        <form method="POST" action="<?= base_url('/dosen/minta-surat/' . e($request['id']) . '/cancel') ?>" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan tiket ini?');" style="margin: 0; width: 100%; display: flex; flex-direction: column; gap: 8px;">
                            <?= csrf_field() ?>
                            <input type="text" name="cancel_reason" placeholder="Alasan pembatalan (opsional)" maxlength="255" style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid #CBD5E1; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 13px; color: #0B1F3A; box-sizing: border-box;">
                            <button type="submit" style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; background: none; border: none; cursor: pointer; padding: 6px 0; color: #DC2626; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; transition: opacity 0.2s ease;">
                                <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M4.8 11.25L7.5 8.55L10.2 11.25L11.25 10.2L8.55 7.5L11.25 4.8L10.2 3.75L7.5 6.45L4.8 3.75L3.75 4.8L6.45 7.5L3.75 10.2L4.8 11.25V11.25M7.5 15C6.4625 15 5.4875 14.8031 4.575 14.4094C3.6625 14.0156 2.86875 13.4812 2.19375 12.8062C1.51875 12.1312 0.984375 11.3375 0.590625 10.425C0.196875 9.5125 0 8.5375 0 7.5C0 6.4625 0.196875 5.4875 0.590625 4.575C0.984375 3.6625 1.51875 2.86875 2.19375 2.19375C2.86875 1.51875 3.6625 0.984375 4.575 0.590625C5.4875 0.196875 6.4625 0 7.5 0C8.5375 0 9.5125 0.196875 10.425 0.590625C11.3375 0.984375 12.1312 1.51875 12.8062 2.19375C13.4812 2.86875 14.0156 3.6625 14.4094 4.575C14.8031 5.4875 15 6.4625 15 7.5C15 8.5375 14.8031 9.5125 14.4094 10.425C14.0156 11.3375 13.4812 12.1312 12.8062 12.8062C12.1312 13.4812 11.3375 14.0156 10.425 14.4094C9.5125 14.8031 8.5375 15 7.5 15V15M7.5 13.5C9.175 13.5 10.5938 12.9188 11.7563 11.7563C12.9188 10.5938 13.5 9.175 13.5 7.5C13.5 5.825 12.9188 4.40625 11.7563 3.24375C10.5938 2.08125 9.175 1.5 7.5 1.5C5.825 1.5 4.40625 2.08125 3.24375 3.24375C2.08125 4.40625 1.5 5.825 1.5 7.5C1.5 9.175 2.08125 10.5938 3.24375 11.7563C4.40625 12.9188 5.825 13.5 7.5 13.5V13.5Z" fill="#DC2626"/>
                                </svg>
                                <span>Batalkan Permintaan</span>
                            </button>
                        </form>
                        <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #5B6B82;">
                            Hanya selama belum diproses.
                        </span>
                    </div>
                <?php endif; ?>

            </div>

            <!-- Card B: Area Surat Terbit / Placeholder (Figma #531:3937, #533:4306, #534:4342, #535:4851) -->
            <?php if ($status === 'selesai' && !$isSentWithoutOfficial): ?>
                <!-- KASUS 1: Surat Terbit Resmi dengan Tanda Tangan Pejabat (Figma #533:4306) -->
                <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #E6EBF2;">
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Surat terbit
                        </h2>
                        <!-- Badge Sah & Berlaku (Figma #533:4311) -->
                        <div style="display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 4px; background: #ECFDF5; border: 1px solid #A7F3D0; color: #059669; font-size: 14px; font-weight: 400;">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M4.14534 11.4542L3.10901 9.70883L1.14542 9.27247L1.33633 7.25435L0 5.72712L1.33633 4.19989L1.14542 2.18176L3.10901 1.74541L4.14534 0L5.99984 0.790887L7.85433 0L8.89067 1.74541L10.8542 2.18176L10.6633 4.19989L11.9997 5.72712L10.6633 7.25435L10.8542 9.27247L8.89067 9.70883L7.85433 11.4542L5.99984 10.6633L4.14534 11.4542M4.60896 10.0634L5.99984 9.46338L7.41798 10.0634L8.18159 8.75431L9.68155 8.39977L9.54519 6.87254L10.5543 5.72712L9.54519 4.55442L9.68155 3.02719L8.18159 2.69993L7.39071 1.39087L5.99984 1.99085L4.58169 1.39087L3.81808 2.69993L2.31812 3.02719L2.45448 4.55442L1.44542 5.72712L2.45448 6.87254L2.31812 8.42704L3.81808 8.75431L4.60896 10.0634M5.42712 7.66343L8.50886 4.58169L7.74524 3.79081L5.42712 6.10892L4.25443 4.9635L3.49081 5.72712L5.42712 7.66343" fill="#059669"/>
                            </svg>
                            <span>Sah &amp; Berlaku</span>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; padding: 16px 0; border-bottom: 1px solid #E6EBF2; gap: 14px;">
                        <!-- Nomor Dokumen + Copy Button (Figma #533:4317) -->
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                            <span style="font-size: 14px; color: #5B6B82;">Nomor dokumen</span>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span id="docNumberText" style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 500; color: #064559; overflow-wrap: anywhere;">
                                    <?= e($documentNumber) ?>
                                </span>
                                <button type="button" onclick="copyDocNumber()" title="Salin nomor dokumen" style="background: none; border: none; padding: 2px 4px; cursor: pointer; color: #5B6B82; display: flex; align-items: center; border-radius: 4px;">
                                    <svg width="12" height="14" viewBox="0 0 12 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M4.20003 11.2001C3.81502 11.2001 3.48544 11.063 3.21127 10.7888C2.9371 10.5146 2.80002 10.1851 2.80002 9.80006V1.40001C2.80002 1.01501 2.9371 0.685421 3.21127 0.411253C3.48544 0.137084 3.81502 0 4.20003 0H10.5001C10.8851 0 11.2147 0.137084 11.4888 0.411253C11.763 0.685421 11.9001 1.01501 11.9001 1.40001V9.80006C11.9001 10.1851 11.763 10.5146 11.4888 10.7888C11.2147 11.063 10.8851 11.2001 10.5001 11.2001H4.20003M1.40001 14.0001C1.01501 14.0001 0.685421 13.863 0.411253 13.5888C0.137084 13.3147 0 12.9851 0 12.6001V2.80002H1.40001V12.6001H9.10006V14.0001H1.40001Z" fill="#5B6B82"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Ditandatangani -->
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; border-top: 1px solid #E6EBF2; padding-top: 14px;">
                            <span style="font-size: 14px; color: #5B6B82;">Ditandatangani</span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 500; color: #334155;">
                                <?= e($signedByInfo) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Action Buttons (Figma #533:4330) -->
                    <div style="display: flex; flex-direction: column; gap: 10px; padding-top: 20px;">
                        <?php
                        $sentDownloadUrl = base_url('/dosen/minta-surat/' . urlencode((string) $request['id']) . '/download');
                        $sentFileName = $request['sent_file_name'] ?? ('Surat_Sah_' . ($request['request_code'] ?? 'PMT') . '.pdf');
                        ?>
                        <a href="<?= e($sentDownloadUrl) ?>" download="<?= e($sentFileName) ?>" style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; box-sizing: border-box; padding: 12px 20px; border-radius: 8px; background: #0C7D9E; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; text-decoration: none; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: background-color 0.2s ease;">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M6 9L2.25 5.25L3.3 4.1625L5.25 6.1125V0H6.75V6.1125L8.7 4.1625L9.75 5.25L6 9M1.5 12C1.0875 12 0.734375 11.8531 0.440625 11.5594C0.146875 11.2656 0 10.9125 0 10.5V8.25H1.5V10.5H10.5V8.25H12V10.5C12 10.9125 11.8531 11.2656 11.5594 11.5594C11.2656 11.8531 10.9125 12 10.5 12H1.5V12" fill="white"/>
                            </svg>
                            <span>Unduh Surat Sah</span>
                        </a>

                        <a href="<?= base_url('/verification?code=' . urlencode((string) $documentNumber)) ?>" style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; box-sizing: border-box; padding: 12px 20px; border-radius: 8px; border: 1px solid #0C7D9E; background: #FFFFFF; color: #0C7D9E; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 500; text-decoration: none; transition: background-color 0.2s ease;">
                            <svg width="12" height="15" viewBox="0 0 12 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M5.2125 10.1625L9.45 5.925L8.38125 4.85625L5.2125 8.025L3.6375 6.45L2.56875 7.51875L5.2125 10.1625M6 15C4.2625 14.5625 2.82812 13.5656 1.69687 12.0094C0.565625 10.4531 0 8.725 0 6.825V2.25L6 0L12 2.25V6.825C12 8.725 11.4344 10.4531 10.3031 12.0094C9.17188 13.5656 7.7375 14.5625 6 15M6 13.425C7.3 13.0125 8.375 12.1875 9.225 10.95C10.075 9.7125 10.5 8.3375 10.5 6.825V3.28125L6 1.59375L1.5 3.28125V6.825C1.5 8.3375 1.925 9.7125 2.775 10.95C3.625 12.1875 4.7 13.0125 6 13.425Z" fill="#0C7D9E"/>
                            </svg>
                            <span>Verifikasi Dokumen</span>
                        </a>
                    </div>
                </div>

            <?php elseif ($status === 'selesai' && $isSentWithoutOfficial): ?>
                <!-- KASUS 2: Berkas dari Staff TU (Dikirim Langsung Tanpa TTE, Figma #534:4342) -->
                <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #E6EBF2;">
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Berkas dari Staff TU
                        </h2>
                        <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 4px; background: #F1F5F9; border: 1px solid #CBD5E1; color: #475569; font-size: 12px; font-weight: 500;">
                            ▷ Dikirim langsung
                        </span>
                    </div>

                    <?php if (!empty($request['sent_note'])): ?>
                        <div style="margin-top: 14px; padding: 12px; border-radius: 4px; background: #F8FAFC; border: 1px solid #E2E8F0; font-size: 13px; color: #475569; line-height: 1.5;">
                            <?= nl2br(e($request['sent_note'])) ?>
                        </div>
                    <?php endif; ?>

                    <?php
                        $sentFileName = trim((string) ($request['sent_file_name'] ?? ''));
                        if ($sentFileName === '' && !empty($request['sent_file_path'])) {
                            $sentFileName = basename((string) $request['sent_file_path']);
                        }
                        if ($sentFileName === '') {
                            $sentFileName = 'Berkas_Hasil_Staff_TU.pdf';
                        }
                        $sentExt = strtolower(pathinfo($sentFileName, PATHINFO_EXTENSION));
                        if ($sentExt === '' && !empty($request['sent_file_path'])) {
                            $sentExt = strtolower(pathinfo((string) $request['sent_file_path'], PATHINFO_EXTENSION));
                        }
                        if ($sentExt === 'pdf') {
                            $sentBadgeBg = '#FFF1F0';
                            $sentBadgeColor = '#BA1A1A';
                            $sentExtLabel = 'PDF';
                        } elseif (in_array($sentExt, ['doc', 'docx'], true)) {
                            $sentBadgeBg = '#EFF6FF';
                            $sentBadgeColor = '#1D4ED8';
                            $sentExtLabel = strtoupper($sentExt);
                        } elseif (in_array($sentExt, ['xls', 'xlsx'], true)) {
                            $sentBadgeBg = '#ECF5EF';
                            $sentBadgeColor = '#347554';
                            $sentExtLabel = strtoupper($sentExt);
                        } else {
                            $sentBadgeBg = '#F1F5F9';
                            $sentBadgeColor = '#475569';
                            $sentExtLabel = $sentExt !== '' ? strtoupper($sentExt) : 'FILE';
                        }

                        $sentFileSizeBytes = (isset($request['sent_file_size']) && is_numeric($request['sent_file_size']))
                            ? (int) $request['sent_file_size']
                            : 0;
                        if ($sentFileSizeBytes <= 0 && !empty($request['sent_file_path']) && defined('BASE_PATH')) {
                            $sentBase = rtrim(BASE_PATH, '/\\');
                            $resolvedSentPath = \App\Helpers\FileUpload::resolveContainedFilePath(
                                (string) $request['sent_file_path'],
                                [
                                    $sentBase . '/storage/uploads/permintaan_dosen/selesai',
                                    $sentBase . '/public/uploads/permintaan_dosen/selesai',
                                    $sentBase . '/storage/uploads/permintaan_dosen',
                                    $sentBase . '/public/uploads/permintaan_dosen',
                                ]
                            );
                            if ($resolvedSentPath !== null) {
                                $diskSize = @filesize($resolvedSentPath);
                                if ($diskSize !== false && $diskSize > 0) {
                                    $sentFileSizeBytes = (int) $diskSize;
                                }
                            }
                        }
                        $sentFileSizeLabel = format_file_size($sentFileSizeBytes);
                    ?>
                    <div style="margin-top: 16px; padding: 12px 16px; border: 1px solid #E2E8F0; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; background: #FFFFFF;">
                        <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                            <div style="width: 38px; height: 44px; border-radius: 4px; background: <?= $sentBadgeBg ?>; color: <?= $sentBadgeColor ?>; display: flex; flex-direction: column; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                </svg>
                                <span style="font-size: 8px; font-weight: 700; margin-top: 2px;"><?= e($sentExtLabel) ?></span>
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 2px; min-width: 0;">
                                <span style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; font-weight: 500; color: #0B1F3A; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                    <?= e($sentFileName) ?>
                                </span>
                                <span style="font-size: 12px; color: #5B6B82;">
                                    <?= e($sentFileSizeLabel) ?>
                                </span>
                            </div>
                        </div>

                        <a href="<?= e(base_url('/dosen/minta-surat/' . urlencode((string) $request['id']) . '/download')) ?>" download style="display: inline-flex; align-items: center; gap: 6px; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; color: #0C7D9E; text-decoration: none; padding: 4px 8px; flex-shrink: 0;">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M6 9L2.25 5.25L3.3 4.1625L5.25 6.1125V0H6.75V6.1125L8.7 4.1625L9.75 5.25L6 9M1.5 12C1.0875 12 0.734375 11.8531 0.440625 11.5594C0.146875 11.2656 0 10.9125 0 10.5V8.25H1.5V10.5H10.5V8.25H12V10.5C12 10.9125 11.8531 11.2656 11.5594 11.5594C11.2656 11.8531 10.9125 12 10.5 12H1.5V12" fill="#0C7D9E"/>
                            </svg>
                            <span>Unduh</span>
                        </a>
                    </div>
                </div>

            <?php elseif ($isTerminated): ?>
                <!-- KASUS 3: Kartu Alasan Terminasi Tiket -->
                <?php
                    $terminationCard = $isRejectedByStaff ? [
                        'bg'         => 'rgba(254, 242, 242, 0.6)',
                        'border'     => '#FCA5A5',
                        'accent'     => '#DC2626',
                        'divider'    => 'rgba(254, 202, 202, 0.6)',
                        'titleColor' => '#7F1D1D',
                        'title'      => 'Alasan Penolakan',
                        'text'       => $request['cancel_reason'] ?? $request['sent_note'] ?? $request['rejection_note'] ?? 'Tiket ditolak oleh Staff TU.',
                        'meta'       => e($staffName) . ' · ' . format_indo_date($request['updated_at'] ?? 'now', true, true),
                    ] : [
                        'bg'         => '#F8FAFC',
                        'border'     => '#CBD5E1',
                        'accent'     => '#64748B',
                        'divider'    => '#E2E8F0',
                        'titleColor' => '#1E293B',
                        'title'      => 'Alasan Pembatalan',
                        'text'       => $request['cancel_reason'] ?? 'Dibatalkan oleh dosen pemohon.',
                        'meta'       => e($requesterName) . ' · Dibatalkan oleh dosen · ' . format_indo_date($request['updated_at'] ?? 'now', true, true),
                    ];
                ?>
                <div style="background: <?= $terminationCard['bg'] ?>; border: 1px solid <?= $terminationCard['border'] ?>; border-left: 4px solid <?= $terminationCard['accent'] ?>; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column;">
                    <div style="display: flex; align-items: center; gap: 8px; padding-bottom: 12px; border-bottom: 1px solid <?= $terminationCard['divider'] ?>;">
                        <svg width="19" height="19" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M10 18.3333C14.6 18.3333 18.3333 14.6 18.3333 10C18.3333 5.4 14.6 1.66667 10 1.66667C5.4 1.66667 1.66667 5.4 1.66667 10C1.66667 14.6 5.4 18.3333 10 18.3333Z" stroke="<?= $terminationCard['accent'] ?>" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M10 6.66667V10" stroke="<?= $terminationCard['accent'] ?>" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="10" cy="13.3333" r="1" fill="<?= $terminationCard['accent'] ?>"/>
                        </svg>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: <?= $terminationCard['titleColor'] ?>; margin: 0;">
                            <?= e($terminationCard['title']) ?>
                        </h2>
                    </div>

                    <div style="padding-top: 12px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #334155; line-height: 1.5;">
                        <?= e($terminationCard['text']) ?>
                    </div>

                    <div style="margin-top: 12px; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; color: #5B6B82;">
                        <?= $terminationCard['meta'] ?>
                    </div>

                    <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid <?= $terminationCard['divider'] ?>; display: flex; flex-direction: column; align-items: center; gap: 8px;">
                        <a href="<?= base_url('/dosen/minta-surat/create?reapply=' . urlencode($request['id'])) ?>" style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; box-sizing: border-box; padding: 12px 16px; border-radius: 4px; background: #0C7D9E; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; text-decoration: none; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: background-color 0.2s ease;">
                            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M14 8C14 11.3137 11.3137 14 8 14C4.68629 14 2 11.3137 2 8C2 4.68629 4.68629 2 8 2C10.1508 2 12.0463 3.13113 13.1111 4.84615M13.1111 4.84615V1.5M13.1111 4.84615H9.77778" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Ajukan Ulang</span>
                        </a>
                        <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #5B6B82;">
                            Data permintaan disalin ke formulir baru.
                        </span>
                    </div>
                </div>

            <?php else: ?>
                <!-- KASUS 4: Placeholder Pratinjau Terkunci (Figma #531:3937) -->
                <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column; gap: 16px;">
                    <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                        Surat
                    </h2>
                    <div style="background: #FAFCFD; border: 1.5px dashed #CBD5E1; border-radius: 4px; padding: 32px 24px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 9999px; background: #F1F5F9; display: flex; align-items: center; justify-content: center; color: #64748B;">
                        <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <p style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #475569; max-width: 240px; margin: 0; line-height: 1.5;">
                        Surat akan tersedia di sini setelah ditandatangani dan terkirim.
                    </p>
                    <button type="button" disabled style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #64748B; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; border-radius: 6px; cursor: not-allowed; opacity: 0.85; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                        <svg width="10" height="13" viewBox="0 0 10 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1.2381 13C0.897619 13 0.606151 12.8788 0.36369 12.6363C0.12123 12.3938 0 12.1024 0 11.7619V5.57143C0 5.23095 0.12123 4.93948 0.36369 4.69702C0.606151 4.45456 0.897619 4.33333 1.2381 4.33333H1.85714V3.09524C1.85714 2.23889 2.15893 1.50893 2.7625 0.905357C3.36607 0.301786 4.09603 0 4.95238 0C5.80873 0 6.53869 0.301786 7.14226 0.905357C7.74583 1.50893 8.04762 2.23889 8.04762 3.09524V4.33333H8.66667C9.00714 4.33333 9.29861 4.45456 9.54107 4.69702C9.78353 4.93948 9.90476 5.23095 9.90476 5.57143V11.7619C9.90476 12.1024 9.78353 12.3938 9.54107 12.6363C9.29861 12.8788 9.00714 13 8.66667 13H1.2381V13M1.2381 11.7619H8.66667V11.7619V11.7619V5.57143V5.57143V5.57143H1.2381V5.57143V5.57143V11.7619V11.7619V11.7619V11.7619M4.95238 9.90476C5.29286 9.90476 5.58433 9.78353 5.82679 9.54107C6.06925 9.29861 6.19048 9.00714 6.19048 8.66667C6.19048 8.32619 6.06925 8.03472 5.82679 7.79226C5.58433 7.5498 5.29286 7.42857 4.95238 7.42857C4.6119 7.42857 4.32044 7.5498 4.07798 7.79226C3.83552 8.03472 3.71429 8.32619 3.71429 8.66667C3.71429 9.00714 3.83552 9.29861 4.07798 9.54107C4.32044 9.78353 4.6119 9.90476 4.95238 9.90476V9.90476M3.09524 4.33333H6.80952V3.09524C6.80952 2.57937 6.62897 2.14087 6.26786 1.77976C5.90675 1.41865 5.46825 1.2381 4.95238 1.2381C4.43651 1.2381 3.99802 1.41865 3.6369 1.77976C3.27579 2.14087 3.09524 2.57937 3.09524 3.09524V4.33333V4.33333M1.2381 11.7619V11.7619V11.7619V5.57143V5.57143V5.57143V5.57143V5.57143V5.57143V11.7619V11.7619V11.7619V11.7619V11.7619" fill="#5B6B82"/>
                        </svg>
                        <span>Pratinjau terkunci</span>
                    </button>
                </div>
            </div>
            <?php endif; ?>

        </div>

    </div>

</div>

<!-- Copy Document Number Helper -->
<script>
function copyDocNumber() {
    const textEl = document.getElementById('docNumberText');
    const text = textEl ? textEl.innerText.trim() : '';
    if (text) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Nomor dokumen disalin: ' + text);
            }).catch(() => {
                prompt('Salin nomor dokumen:', text);
            });
        } else {
            prompt('Salin nomor dokumen:', text);
        }
    }
}
</script>
