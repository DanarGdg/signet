<?php
/**
 * View Detail Permintaan Dosen - Staff TU
 * Sesuai Desain Figma:
 * - POV: PERMINTAAN DOSEN > DETAIL PERMINTAAN (Foto 3)
 * - POV: PERMINTAAN DOSEN > DETAIL - KIRIM LANGSUNG KE DOSEN (Modal) (Foto 4)
 * - POV: PERMINTAAN DOSEN > DETAIL (setelah dikirim langsung) (Foto 5)
 * 
 * @var array $item
 * @var string $requestId
 * @var array $user
 */

$isSentDirectly = !empty($item['is_sent_without_official']) || ($item['status'] ?? '') === 'selesai';
$code = $item['request_code'] ?? '-';
$title = $item['title'] ?? '-';
$category = $item['document_type_category'] ?? ($item['document_type_name'] ?? 'Umum');
$requesterName = $item['requester_name'] ?? '-';
$requesterUnit = $item['requester_unit'] ?? '-';
$staffName = $item['assigned_staff_name'] ?? '-';
$recipient = $item['target_recipient'] ?? '-';
$purpose = $item['purpose'] ?? '-';
$activityDate = !empty($item['activity_date']) ? date('j M Y', strtotime($item['activity_date'])) : '-';
$neededBy = !empty($item['needed_by']) ? date('j M Y', strtotime($item['needed_by'])) : '-';
$directedTo = $item['directed_to'] ?? '-';
$signerRole = $item['signer_role'] ?? '-';
$requesterNote = $item['requester_note'] ?? null;
$createdAt = !empty($item['created_at']) ? date('j M Y, H.i', strtotime($item['created_at'])) . ' WIB' : '-';
$sentFileName = $item['sent_file_name'] ?? null;
$sentFileSize = !empty($item['sent_file_size']) ? round($item['sent_file_size'] / 1024) . ' KB' : null;
$sentDate = !empty($item['sent_at']) ? date('j F Y', strtotime($item['sent_at'])) : null;

// Initials for avatar
$nameParts = explode(' ', str_replace(['Dr.', 'Ir.', 'Prof.', 'M.Kom.', 'M.T.', ',', '.'], '', $requesterName));
$cleanParts = array_values(array_filter($nameParts));
$initials = '';
if (!empty($cleanParts[0])) $initials .= strtoupper($cleanParts[0][0]);
if (!empty($cleanParts[1])) $initials .= strtoupper($cleanParts[1][0]);
if (empty($initials)) $initials = 'D';

$attachments = $item['attachments'] ?? [];
?>

<div class="staff-queue-container" style="max-width: 1200px; margin: 0 auto; padding: 24px 20px;">
    <!-- Breadcrumb -->
    <nav class="breadcrumb-nav" style="font-size: 13px; color: #64748B; margin-bottom: 16px; display: flex; align-items: center; gap: 8px;">
        <a href="<?= base_url('/staff/queue') ?>" style="color: #64748B; text-decoration: none;">Home</a>
        <span>/</span>
        <a href="<?= base_url('/staff/permintaan-dosen') ?>" style="color: #64748B; text-decoration: none;">Permintaan Dosen</a>
        <span>/</span>
        <span style="color: #1E293B; font-weight: 500;">Detail Permintaan</span>
    </nav>

    <!-- Header Section with Back Button -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1 style="font-size: 22px; font-weight: 700; color: #1E293B; margin: 0 0 6px 0;"><?= e($title) ?></h1>
            <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #64748B; flex-wrap: wrap;">
                <span><?= e($code) ?></span>
                <span>·</span>
                <span>Diminta <?= e($createdAt) ?></span>
                <?php
                $currentStatus = $item['status'] ?? 'baru';
                $statusConfig = [
                    'baru'          => ['label' => 'Baru',          'bg' => '#F1F5F9', 'color' => '#475569', 'border' => '#CBD5E1'],
                    'diproses'      => ['label' => 'Diproses',      'bg' => '#E6F4F8', 'color' => '#0C7D9E', 'border' => '#BAE6FD'],
                    'menunggu_info' => ['label' => 'Menunggu Info', 'bg' => '#FFF7ED', 'color' => '#C2410C', 'border' => '#FFEDD5'],
                    'selesai'       => ['label' => 'Selesai',       'bg' => '#ECFDF5', 'color' => '#059669', 'border' => '#A7F3D0'],
                    'dialihkan'     => ['label' => 'Dialihkan',     'bg' => '#FEF2F2', 'color' => '#DC2626', 'border' => '#FECACA'],
                ];
                $badge = $statusConfig[$currentStatus] ?? ['label' => ucfirst($currentStatus), 'bg' => '#F1F5F9', 'color' => '#475569', 'border' => '#CBD5E1'];
                ?>
                <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: <?= $badge['bg'] ?>; color: <?= $badge['color'] ?>; border: 1px solid <?= $badge['border'] ?>;">
                    <?= $badge['label'] ?>
                </span>
            </div>
        </div>
        <div>
            <a href="<?= base_url('/staff/permintaan-dosen') ?>"
               style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; font-weight: 500; color: #475569; text-decoration: none;">
                <span>&larr;</span>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    <!-- Main 2-Column Grid Layout -->
    <div style="display: grid; grid-template-columns: 1fr 340px; gap: 24px; align-items: start;">
        <!-- Left Column: Rincian Permintaan & Lampiran -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <!-- Card 1: Rincian Permintaan -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                <h2 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 20px 0;">Rincian Permintaan</h2>

                <div style="display: flex; flex-direction: column; gap: 16px; font-size: 13px;">
                    <!-- Dosen -->
                    <div style="display: grid; grid-template-columns: 180px 1fr; gap: 16px;">
                        <div style="color: #64748B;">Dosen</div>
                        <div>
                            <div style="font-weight: 600; color: #1E293B;"><?= e($requesterName) ?></div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($requesterUnit) ?></div>
                        </div>
                    </div>

                    <!-- Jenis surat -->
                    <div style="display: grid; grid-template-columns: 180px 1fr; gap: 16px; align-items: center;">
                        <div style="color: #64748B;">Jenis surat</div>
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span style="font-weight: 600; color: #1E293B;"><?= e($title) ?></span>
                            <?php if (!empty($category)): ?>
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #E6F4F8; color: #0C7D9E; border: 1px solid #BAE6FD;">
                                    <?= e($category) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Tujuan surat -->
                    <div style="display: grid; grid-template-columns: 180px 1fr; gap: 16px;">
                        <div style="color: #64748B;">Tujuan surat</div>
                        <div style="color: #1E293B;"><?= e($recipient) ?></div>
                    </div>

                    <!-- Keperluan -->
                    <div style="display: grid; grid-template-columns: 180px 1fr; gap: 16px;">
                        <div style="color: #64748B;">Keperluan</div>
                        <div style="color: #1E293B; line-height: 1.5;"><?= e($purpose) ?></div>
                    </div>

                    <!-- Tanggal kegiatan -->
                    <?php if (!empty($activityDate)): ?>
                        <div style="display: grid; grid-template-columns: 180px 1fr; gap: 16px;">
                            <div style="color: #64748B;">Tanggal kegiatan</div>
                            <div style="color: #1E293B;"><?= e($activityDate) ?></div>
                        </div>
                    <?php endif; ?>

                    <!-- Dibutuhkan paling lambat -->
                    <div style="display: grid; grid-template-columns: 180px 1fr; gap: 16px;">
                        <div style="color: #64748B;">Dibutuhkan paling lambat</div>
                        <div>
                            <div style="color: #1E293B; font-weight: 500;"><?= e($neededBy) ?></div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;">7 hari lagi</div>
                        </div>
                    </div>

                    <!-- Ditujukan ke -->
                    <div style="display: grid; grid-template-columns: 180px 1fr; gap: 16px;">
                        <div style="color: #64748B;">Ditujukan ke</div>
                        <div style="color: #1E293B;"><?= e($directedTo) ?></div>
                    </div>

                    <!-- Penandatangan -->
                    <div style="display: grid; grid-template-columns: 180px 1fr; gap: 16px;">
                        <div style="color: #64748B;">Penandatangan</div>
                        <div style="color: #1E293B;"><?= e($signerRole) ?></div>
                    </div>

                    <!-- Catatan dosen -->
                    <?php if (!empty($requesterNote)): ?>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 14px 16px; margin-top: 6px;">
                            <div style="display: flex; align-items: center; gap: 8px; color: #0C7D9E; font-size: 13px; font-weight: 600; margin-bottom: 6px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                </svg>
                                <span>Catatan dosen</span>
                            </div>
                            <div style="color: #475569; font-size: 13px; line-height: 1.5;">
                                <?= e($requesterNote) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Catatan Staf TU untuk Menunggu Info -->
                    <?php if (!empty($item['sent_note']) && ($item['status'] ?? '') === 'menunggu_info'): ?>
                        <div style="background: #FFF7ED; border: 1px solid #FED7AA; border-radius: 6px; padding: 14px 16px; margin-top: 6px;">
                            <div style="display: flex; align-items: center; gap: 8px; color: #C2410C; font-size: 13px; font-weight: 600; margin-bottom: 6px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="8" x2="12" y2="12"></line>
                                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                </svg>
                                <span>Catatan Staf (Menunggu Kelengkapan Info)</span>
                            </div>
                            <div style="color: #9A3412; font-size: 13px; line-height: 1.5;">
                                <?= e($item['sent_note']) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Alasan Pembatalan / Pengalihan -->
                    <?php if (!empty($item['cancel_reason']) || ($item['status'] ?? '') === 'dialihkan'): ?>
                        <div style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 6px; padding: 14px 16px; margin-top: 6px;">
                            <div style="display: flex; align-items: center; gap: 8px; color: #DC2626; font-size: 13px; font-weight: 600; margin-bottom: 6px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="15" y1="9" x2="9" y2="15"></line>
                                    <line x1="9" y1="9" x2="15" y2="15"></line>
                                </svg>
                                <span>Permintaan Dibatalkan oleh Dosen Pemohon</span>
                            </div>
                            <div style="color: #991B1B; font-size: 13px; line-height: 1.5;">
                                <?= e($item['cancel_reason'] ?? 'Dibatalkan oleh dosen pemohon.') ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card 2: Lampiran -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                <h2 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 16px 0;">Lampiran</h2>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php if (empty($attachments)): ?>
                        <div style="padding: 16px; text-align: center; color: #64748B; font-size: 13px; background: #F8FAFC; border-radius: 6px; border: 1px dashed #CBD5E1;">
                            Tidak ada berkas lampiran pendukung yang diunggah oleh pemohon.
                        </div>
                    <?php else: ?>
                        <?php foreach ($attachments as $att): ?>
                        <?php
                            $ext = strtolower(pathinfo($att['file_name'], PATHINFO_EXTENSION));
                            $isPdf = ($ext === 'pdf');
                            $sizeKb = round(($att['file_size'] ?? 102400) / 1024);
                        ?>
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border: 1px solid #E2E8F0; border-radius: 6px; background: #FFFFFF;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <?php if ($isPdf): ?>
                                    <div style="width: 32px; height: 32px; border-radius: 4px; background: #FEE2E2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700;">
                                        PDF
                                    </div>
                                <?php else: ?>
                                    <div style="width: 32px; height: 32px; border-radius: 4px; background: #DCFCE7; color: #16A34A; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700;">
                                        XLSX
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div style="font-size: 13px; font-weight: 600; color: #1E293B;"><?= e($att['file_name']) ?></div>
                                    <div style="font-size: 11px; color: #64748B; margin-top: 1px;"><?= $sizeKb ?> KB</div>
                                </div>
                            </div>
                            <div>
                                <?php
                                $attDownloadPath = base_url(ltrim($att['file_path'] ?? ('uploads/permintaan_dosen/' . $att['file_name']), '/\\'));
                                ?>
                                <a href="<?= e($attDownloadPath) ?>" download="<?= e($att['file_name']) ?>" target="_blank" style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: #0C7D9E; text-decoration: none;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="7 10 12 15 17 10"></polyline>
                                        <line x1="12" y1="15" x2="12" y2="3"></line>
                                    </svg>
                                    <span>Unduh</span>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: Status Permintaan, Tindakan / Surat Terkirim, Surat Terkait -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <!-- Card 1: Status Permintaan Stepper -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                <h2 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 20px 0;">Status permintaan</h2>

                <div style="position: relative; padding-left: 28px;">
                    <!-- Vertical Line -->
                    <div style="position: absolute; left: 10px; top: 10px; bottom: 20px; width: 2px; background: #E2E8F0;"></div>

                    <?php if ($isSentDirectly): ?>
                        <!-- 3 Steps: All checked (Foto 5) -->
                        <!-- Step 1: Diminta -->
                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diminta</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($requesterName) ?></div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;">5 Nov 2026, 08.40</div>
                        </div>

                        <!-- Step 2: Diproses TU -->
                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diproses TU</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($staffName) ?></div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;">8 Nov 2026, 09.15</div>
                        </div>

                        <!-- Step 3: Terkirim ke dosen -->
                        <div style="position: relative;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Terkirim ke dosen</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;">Dikirim langsung, tanpa tanda tangan pejabat</div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;"><?= e($sentDate) ?></div>
                        </div>

                    <?php else: ?>
                        <!-- 4 Steps: In progress (Foto 3) -->
                        <!-- Step 1: Diminta (Done) -->
                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diminta</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($requesterName) ?></div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;">5 Nov 2026, 08.40</div>
                        </div>

                        <!-- Step 2: Diproses TU (Current) -->
                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FFFFFF; border: 4px solid #0C7D9E; display: flex; align-items: center; justify-content: center; box-sizing: border-box;">
                                <div style="width: 6px; height: 6px; border-radius: 50%; background: #F59E0B;"></div>
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diproses TU</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($staffName) ?></div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;">Menunggu</div>
                        </div>

                        <!-- Step 3: Surat diajukan (Pending) -->
                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FFFFFF; border: 2px solid #CBD5E1;"></div>
                            <div style="font-size: 13px; font-weight: 500; color: #64748B;">Surat diajukan</div>
                        </div>

                        <!-- Step 4: Selesai (Pending) -->
                        <div style="position: relative;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FFFFFF; border: 2px solid #CBD5E1;"></div>
                            <div style="font-size: 13px; font-weight: 500; color: #64748B;">Selesai</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card 2: Tindakan OR Surat Terkirim -->
            <?php if ($isSentDirectly): ?>
                <!-- Surat Terkirim (Foto 5) -->
                <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                    <h2 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 16px 0;">Surat terkirim</h2>

                    <div style="margin-bottom: 12px;">
                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #F1F5F9; color: #475569; border: 1px solid #E2E8F0;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                            <span>Dikirim langsung</span>
                        </span>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; border: 1px solid #E2E8F0; border-radius: 6px; background: #FFFFFF; margin-bottom: 12px;">
                        <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                            <div style="width: 28px; height: 28px; border-radius: 4px; background: #FEE2E2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 9px; font-weight: 700; flex-shrink: 0;">
                                PDF
                            </div>
                            <div style="min-width: 0;">
                                <div style="font-size: 12px; font-weight: 600; color: #1E293B; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    <?= e($sentFileName) ?>
                                </div>
                                <div style="font-size: 11px; color: #64748B;"><?= e($sentFileSize) ?></div>
                            </div>
                        </div>
                        <div>
                            <?php
                            $sentDownloadPath = base_url(ltrim($item['sent_file_path'] ?? ('uploads/permintaan_dosen/selesai/' . $sentFileName), '/\\'));
                            ?>
                            <a href="<?= e($sentDownloadPath) ?>" download="<?= e($sentFileName) ?>" target="_blank" style="font-size: 12px; font-weight: 600; color: #0C7D9E; text-decoration: none;">
                                Unduh
                            </a>
                        </div>
                    </div>

                    <p style="font-size: 12px; color: #64748B; margin: 0; line-height: 1.4;">
                        Tanpa nomor dokumen dan QR verifikasi. Tercatat di Riwayat dan Log.
                    </p>
                </div>
            <?php else: ?>
                <!-- Tindakan Card (Foto 3) -->
                <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                    <h2 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 16px 0;">Tindakan</h2>

                    <!-- Action 1: Buat Surat -->
                    <div style="margin-bottom: 16px;">
                        <a href="<?= base_url('/submissions/create') ?>"
                           style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 10px 16px; background: #0C7D9E; color: #FFFFFF; font-size: 13px; font-weight: 600; border-radius: 4px; text-decoration: none; box-sizing: border-box;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="12" y1="18" x2="12" y2="12"></line>
                                <line x1="9" y1="15" x2="15" y2="15"></line>
                            </svg>
                            <span>Buat Surat</span>
                        </a>
                        <p style="font-size: 11px; color: #64748B; margin: 6px 0 0 0; line-height: 1.4;">
                            Surat ditandatangani pejabat. Membuka Ajukan Dokumen dengan data permintaan ini.
                        </p>
                    </div>

                    <!-- Action 2: Kirim Langsung ke Dosen -->
                    <div style="margin-bottom: 20px;">
                        <button type="button" onclick="openSendModal()"
                                style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 10px 16px; background: #FFFFFF; color: #0C7D9E; border: 1px solid #0C7D9E; font-size: 13px; font-weight: 600; border-radius: 4px; cursor: pointer; box-sizing: border-box; font-family: inherit;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                            <span>Kirim Langsung ke Dosen</span>
                        </button>
                        <p style="font-size: 11px; color: #64748B; margin: 6px 0 0 0; line-height: 1.4;">
                            Tanpa tanda tangan pejabat dan tanpa nomor dokumen.
                        </p>
                    </div>

                    <!-- Action 3: Tolak Permintaan -->
                    <div style="text-align: center;">
                        <a href="javascript:void(0)" onclick="if(confirm('Tolak permintaan ini?')) { alert('Permintaan ditolak'); }"
                           style="font-size: 13px; font-weight: 600; color: #E11D48; text-decoration: none;">
                            Tolak Permintaan
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Card 3: Surat Terkait -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                <h2 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 16px 0;">Surat terkait</h2>

                <?php if ($isSentDirectly): ?>
                    <p style="font-size: 13px; color: #64748B; margin: 0;">
                        Tidak ada pengajuan terkait.
                    </p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; align-items: center; text-align: center; padding: 12px 0;">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 8px;">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                        <p style="font-size: 12px; color: #64748B; margin: 0; line-height: 1.4;">
                            Belum ada surat. Setelah diproses, kode pengajuan akan tampil di sini.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Kirim Langsung ke Dosen (Foto 4) -->
<div id="sendModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 8px; width: 520px; max-width: 100%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04); overflow: hidden;">
        <!-- Modal Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 18px 24px; border-bottom: 1px solid #E2E8F0;">
            <h3 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0;">Kirim langsung ke dosen</h3>
            <button type="button" onclick="closeSendModal()" style="background: none; border: none; font-size: 20px; color: #94A3B8; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
        </div>

        <form action="<?= base_url('/staff/permintaan-dosen/' . ($item['id'] ?? 1) . '/send') ?>" method="POST" style="margin: 0;">
            <?= csrf_field() ?>

            <!-- Modal Body -->
            <div style="padding: 24px; display: flex; flex-direction: column; gap: 18px;">
                <!-- Penerima Section -->
                <div>
                    <div style="display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 10px;">
                        <span>Penerima</span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 36px; height: 36px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center;">
                            <?= e($initials) ?>
                        </div>
                        <div>
                            <div style="font-size: 13px; font-weight: 600; color: #1E293B;"><?= e($requesterName) ?></div>
                            <div style="font-size: 12px; color: #64748B;"><?= e($requesterUnit) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Berkas Surat Section -->
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 8px;">
                        Berkas surat
                    </label>
                    <div style="border: 1px solid #E2E8F0; border-radius: 6px; padding: 12px 14px; background: #FFFFFF; display: flex; align-items: center; justify-content: space-between;">
                        <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                            <div style="width: 28px; height: 28px; border-radius: 4px; background: #FEE2E2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 9px; font-weight: 700; flex-shrink: 0;">
                                PDF
                            </div>
                            <div style="min-width: 0;">
                                <div style="font-size: 13px; font-weight: 600; color: #1E293B; font-family: monospace;">
                                    Surat_Kunjungan_Industri_Final.pdf
                                </div>
                                <div style="display: inline-flex; align-items: center; gap: 4px; font-size: 11px; color: #16A34A; font-weight: 500; margin-top: 2px;">
                                    <span>&#10003;</span>
                                    <span>Berkas sesuai</span>
                                </div>
                            </div>
                        </div>
                        <div>
                            <a href="javascript:void(0)" onclick="alert('Pilih berkas baru')" style="font-size: 12px; font-weight: 600; color: #0C7D9E; text-decoration: none;">
                                Ganti berkas
                            </a>
                        </div>
                    </div>
                    <div style="font-size: 11px; color: #94A3B8; margin-top: 6px;">
                        Format PDF, maksimal 10 MB.
                    </div>
                </div>

                <!-- Catatan untuk dosen (opsional) -->
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 8px;">
                        Catatan untuk dosen (opsional)
                    </label>
                    <textarea name="note" rows="3" placeholder="Contoh: surat sudah disesuaikan dengan undangan perusahaan."
                              style="width: 100%; padding: 10px 14px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #1E293B; outline: none; font-family: inherit; resize: vertical; box-sizing: border-box;"></textarea>
                </div>

                <!-- Warning Box (Amber) -->
                <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 6px; padding: 12px 14px; display: flex; gap: 10px;">
                    <div style="color: #D97706; flex-shrink: 0; margin-top: 1px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </div>
                    <div>
                        <div style="font-size: 12px; font-weight: 700; color: #92400E; margin-bottom: 4px;">
                            Surat tidak memiliki nomor dan QR
                        </div>
                        <div style="font-size: 12px; color: #B45309; line-height: 1.4;">
                            Surat ini dikirim tanpa tanda tangan pejabat, tanpa nomor dokumen, dan tidak dapat diverifikasi. Gunakan Buat Surat bila memerlukan surat resmi.
                        </div>
                    </div>
                </div>

                <!-- Agreement Checkbox -->
                <div style="display: flex; align-items: flex-start; gap: 8px;">
                    <input type="checkbox" id="agreeCheckbox" required onchange="toggleSubmitBtn(this.checked)"
                           style="margin-top: 3px; cursor: pointer; accent-color: #0C7D9E;">
                    <label for="agreeCheckbox" style="font-size: 12px; color: #1E293B; cursor: pointer; line-height: 1.4;">
                        Saya memahami surat ini dikirim tanpa tanda tangan pejabat.
                    </label>
                </div>
            </div>

            <!-- Modal Footer -->
            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 12px; padding: 16px 24px; border-top: 1px solid #E2E8F0; background: #F8FAFC;">
                <button type="button" onclick="closeSendModal()"
                        style="padding: 9px 16px; background: transparent; border: none; font-size: 13px; font-weight: 500; color: #64748B; cursor: pointer; font-family: inherit;">
                    Batal
                </button>
                <button type="submit" id="btnSubmitSend" disabled
                        style="display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; background: #94A3B8; color: #FFFFFF; border: none; font-size: 13px; font-weight: 600; border-radius: 4px; cursor: not-allowed; font-family: inherit; transition: background 0.15s;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="22" y1="2" x2="11" y2="13"></line>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                    <span>Kirim ke Dosen</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openSendModal() {
    const modal = document.getElementById('sendModal');
    if (modal) {
        modal.style.display = 'flex';
    }
}

function closeSendModal() {
    const modal = document.getElementById('sendModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

function toggleSubmitBtn(checked) {
    const btn = document.getElementById('btnSubmitSend');
    if (btn) {
        if (checked) {
            btn.disabled = false;
            btn.style.background = '#0C7D9E';
            btn.style.cursor = 'pointer';
        } else {
            btn.disabled = true;
            btn.style.background = '#94A3B8';
            btn.style.cursor = 'not-allowed';
        }
    }
}

// Close modal when clicking on backdrop
window.addEventListener('click', function(e) {
    const modal = document.getElementById('sendModal');
    if (e.target === modal) {
        closeSendModal();
    }
});
</script>

