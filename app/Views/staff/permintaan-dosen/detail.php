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

$currentStatus = strtolower((string) ($item['status'] ?? 'baru'));
$isSentDirectly = !empty($item['is_sent_without_official']);
$isCompleted = ($currentStatus === 'selesai');
$isCompletedOfficial = $isCompleted && !$isSentDirectly;
$isRejectedByStaff = \App\Models\PermintaanDosen::isRejectedByStaff($item);
$isCancelledByDosen = \App\Models\PermintaanDosen::isCancelledByDosen($item);
$hasActiveLinkedDoc = \App\Models\PermintaanDosen::hasActiveLinkedDocument($item);
$isFinal = \App\Models\PermintaanDosen::isFinalStatus($currentStatus);
$code = $item['request_code'] ?? '-';
$title = $item['title'] ?? '-';
$rawCategory = trim((string) ($item['document_type_category'] ?? ($item['document_type_name'] ?? 'Umum')));
$categoryLabelMap = [
    'langsung_dosen'       => 'Langsung ke Dosen',
    'tanda_tangan_mandiri' => 'Tanda Tangan Mandiri',
    'pejabat'              => 'Penandatanganan Pejabat',
];
$category = $categoryLabelMap[strtolower($rawCategory)] ?? $rawCategory;
$dedupUnitPhrase = static function (string $value): string {
    $cleaned = preg_replace('/\b(Jurusan|Program\s+Studi|Prodi)\s+\1\b/i', '$1', trim($value));
    return $cleaned !== null ? $cleaned : trim($value);
};
$requesterName = $item['requester_name'] ?? '-';
$requesterUnit = $dedupUnitPhrase((string) ($item['requester_unit'] ?? '-'));
$staffName = $item['assigned_staff_name'] ?? '-';
$recipient = $item['target_recipient'] ?? '-';
$purpose = $item['purpose'] ?? '-';
$activityDate = !empty($item['activity_date']) ? format_indo_date((string) $item['activity_date'], false, true) : '-';
$neededBy = !empty($item['needed_by']) ? format_indo_date((string) $item['needed_by'], false, true) : '-';
$neededByRemainingText = '';
if (!$isFinal && !empty($item['needed_by'])) {
    $tzJakarta = new DateTimeZone('Asia/Jakarta');
    $targetDt = (new DateTimeImmutable((string) $item['needed_by'], $tzJakarta))->setTime(0, 0);
    $todayDt = new DateTimeImmutable('today', $tzJakarta);
    $daysLeft = (int) $todayDt->diff($targetDt)->format('%r%a');
    if ($daysLeft < 0) {
        $neededByRemainingText = 'Terlambat ' . abs($daysLeft) . ' hari';
    } elseif ($daysLeft === 0) {
        $neededByRemainingText = 'Hari ini';
    } else {
        $neededByRemainingText = $daysLeft . ' hari lagi';
    }
}
$directedTo = $dedupUnitPhrase((string) ($item['directed_to'] ?? '-'));
$signerRole = $item['signer_role'] ?? '-';
$requesterNote = $item['requester_note'] ?? null;
$createdAt = !empty($item['created_at']) ? format_indo_date((string) $item['created_at'], true, true) . ' WIB' : '-';
$createdAtStep = !empty($item['created_at']) ? format_indo_date((string) $item['created_at'], true, true) : '-';
$sentFileName = $item['sent_file_name'] ?? null;
$sentFileSize = !empty($item['sent_file_size']) ? round($item['sent_file_size'] / 1024) . ' KB' : null;
$sentDate = !empty($item['sent_at']) ? format_indo_date((string) $item['sent_at'], false, false) : null;
$processedStepTime = !empty($item['sent_at'])
    ? format_indo_date((string) $item['sent_at'], true, true)
    : (!empty($item['updated_at']) ? format_indo_date((string) $item['updated_at'], true, true) : '-');

// Initials for avatar
$nameParts = explode(' ', str_replace(['Dr.', 'Ir.', 'Prof.', 'M.Kom.', 'M.T.', ',', '.'], '', $requesterName));
$cleanParts = array_values(array_filter($nameParts));
$initials = '';
if (!empty($cleanParts[0])) $initials .= strtoupper($cleanParts[0][0]);
if (!empty($cleanParts[1])) $initials .= strtoupper($cleanParts[1][0]);
if (empty($initials)) $initials = 'D';

$staffUnitId = (int) ($staffUnitId ?? 0);
$targetUnitId = (int) ($item['target_academic_unit_id'] ?? 0);
$isCrossUnitTicket = ($staffUnitId > 0 && $targetUnitId > 0 && $targetUnitId !== $staffUnitId);
$targetUnitNameRaw = trim((string) ($item['target_unit_name'] ?? ''));
$targetUnitTypeRaw = trim((string) ($item['target_unit_type'] ?? 'prodi'));
$targetUnitDisplay = $dedupUnitPhrase(
    $targetUnitNameRaw !== ''
        ? format_unit_label($targetUnitNameRaw, $targetUnitTypeRaw === 'jurusan' ? 'Jurusan' : 'Program Studi')
        : trim((string) ($item['directed_to'] ?? 'unit lain'))
);

$attachments = $item['attachments'] ?? [];
?>

<div class="staff-queue-container" style="max-width: 1200px; margin: 0 auto; padding: 24px 20px;">
    <!-- Header Section with Back Button -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1 style="font-size: 22px; font-weight: 700; color: #1E293B; margin: 0 0 6px 0;"><?= e($title) ?></h1>
            <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #64748B; flex-wrap: wrap;">
                <span><?= e($code) ?></span>
                <span>·</span>
                <span>Diminta <?= e($createdAt) ?></span>
                <?php
                $statusConfig = [
                    'baru'          => ['label' => 'Baru',          'bg' => '#F1F5F9', 'color' => '#475569', 'border' => '#CBD5E1'],
                    'diproses'      => ['label' => 'Diproses',      'bg' => '#E6F4F8', 'color' => '#0C7D9E', 'border' => '#BAE6FD'],
                    'menunggu_info' => ['label' => 'Menunggu Info', 'bg' => '#FFF7ED', 'color' => '#C2410C', 'border' => '#FFEDD5'],
                    'selesai'       => ['label' => 'Selesai',       'bg' => '#ECFDF5', 'color' => '#059669', 'border' => '#A7F3D0'],
                    'ditolak'       => ['label' => 'Ditolak',       'bg' => '#FEF2F2', 'color' => '#DC2626', 'border' => '#FECACA'],
                    'dibatalkan'    => ['label' => 'Dibatalkan',    'bg' => '#F1F5F9', 'color' => '#475569', 'border' => '#CBD5E1'],
                    'dialihkan'     => $isRejectedByStaff
                        ? ['label' => 'Ditolak',    'bg' => '#FEF2F2', 'color' => '#DC2626', 'border' => '#FECACA']
                        : ['label' => 'Dibatalkan', 'bg' => '#F1F5F9', 'color' => '#475569', 'border' => '#CBD5E1'],
                ];
                $badge = $statusConfig[$currentStatus] ?? ['label' => ucfirst($currentStatus), 'bg' => '#F1F5F9', 'color' => '#475569', 'border' => '#CBD5E1'];
                ?>
                <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: <?= $badge['bg'] ?>; color: <?= $badge['color'] ?>; border: 1px solid <?= $badge['border'] ?>;">
                    <?= e($badge['label']) ?>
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

    <!-- Banner Penanda Tiket Lintas-Unit (ADR-0013 & ADR-0018) -->
    <?php if ($isCrossUnitTicket): ?>
        <div data-cross-unit-banner="1" style="background: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 6px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: flex-start; gap: 12px;">
            <div style="color: #1D4ED8; flex-shrink: 0; margin-top: 1px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
            </div>
            <div style="font-size: 13px; color: #1E3A8A; line-height: 1.5;">
                <strong style="font-weight: 700;">Tiket Lintas Unit dalam Satu Jurusan:</strong>
                Permintaan ini ditujukan ke <strong><?= e($targetUnitDisplay) ?></strong>. Anda tetap dapat menindaklanjuti atau membantu pemrosesan tiket ini karena masih berada dalam cakupan jurusan induk yang sama.
            </div>
        </div>
    <?php endif; ?>

    <!-- Main 2-Column Grid Layout -->
    <div class="layout-two-col">
        <!-- Left Column: Rincian Permintaan & Lampiran -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <!-- Card 1: Rincian Permintaan -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                <h2 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 20px 0;">Rincian Permintaan</h2>

                <div style="display: flex; flex-direction: column; gap: 16px; font-size: 13px;">
                    <!-- Dosen -->
                    <div class="permintaan-detail-row">
                        <div style="color: #64748B;">Dosen</div>
                        <div>
                            <div style="font-weight: 600; color: #1E293B;"><?= e($requesterName) ?></div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($requesterUnit) ?></div>
                        </div>
                    </div>

                    <!-- Jenis surat -->
                    <div class="permintaan-detail-row permintaan-detail-row--center">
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
                    <div class="permintaan-detail-row">
                        <div style="color: #64748B;">Tujuan surat</div>
                        <div style="color: #1E293B;"><?= e($recipient) ?></div>
                    </div>

                    <!-- Keperluan -->
                    <div class="permintaan-detail-row">
                        <div style="color: #64748B;">Keperluan</div>
                        <div style="color: #1E293B; line-height: 1.5;"><?= e($purpose) ?></div>
                    </div>

                    <!-- Tanggal kegiatan -->
                    <?php if (!empty($activityDate)): ?>
                        <div class="permintaan-detail-row">
                            <div style="color: #64748B;">Tanggal kegiatan</div>
                            <div style="color: #1E293B;"><?= e($activityDate) ?></div>
                        </div>
                    <?php endif; ?>

                    <!-- Dibutuhkan paling lambat -->
                    <div class="permintaan-detail-row">
                        <div style="color: #64748B;">Dibutuhkan paling lambat</div>
                        <div>
                            <div style="color: #1E293B; font-weight: 500;"><?= e($neededBy) ?></div>
                            <?php if ($neededByRemainingText !== ''): ?>
                                <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($neededByRemainingText) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Ditujukan ke -->
                    <div class="permintaan-detail-row">
                        <div style="color: #64748B;">Ditujukan ke</div>
                        <div style="color: #1E293B;"><?= e($directedTo) ?></div>
                    </div>

                    <!-- Penandatangan -->
                    <div class="permintaan-detail-row">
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

                    <!-- Alasan Penolakan / Pembatalan -->
                    <?php if (!empty($item['cancel_reason']) || $isRejectedByStaff || $isCancelledByDosen): ?>
                        <div style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 6px; padding: 14px 16px; margin-top: 6px;">
                            <div style="display: flex; align-items: center; gap: 8px; color: #DC2626; font-size: 13px; font-weight: 600; margin-bottom: 6px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="15" y1="9" x2="9" y2="15"></line>
                                    <line x1="9" y1="9" x2="15" y2="15"></line>
                                </svg>
                                <span><?= $isRejectedByStaff ? 'Permintaan Ditolak oleh Staff TU' : 'Permintaan Dibatalkan oleh Dosen Pemohon' ?></span>
                            </div>
                            <div style="color: #991B1B; font-size: 13px; line-height: 1.5;">
                                <?= e($item['cancel_reason'] ?? ($isRejectedByStaff ? 'Ditolak oleh Staff TU.' : 'Dibatalkan oleh dosen pemohon.')) ?>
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
                            $ext = strtolower(pathinfo((string) $att['file_name'], PATHINFO_EXTENSION));
                            $isPdf = ($ext === 'pdf');
                            $extLabel = strtoupper($ext !== '' ? $ext : 'FILE');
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
                                        <?= e($extLabel) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div style="font-size: 13px; font-weight: 600; color: #1E293B;"><?= e($att['file_name']) ?></div>
                                    <div style="font-size: 11px; color: #64748B; margin-top: 1px;"><?= $sizeKb ?> KB</div>
                                </div>
                            </div>
                            <div>
                                <?php
                                $attDownloadPath = base_url('/staff/permintaan-dosen/' . (int) ($item['id'] ?? 0) . '/lampiran/' . (int) ($att['id'] ?? 0) . '/download');
                                ?>
                                <a href="<?= e($attDownloadPath) ?>" style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: #0C7D9E; text-decoration: none;">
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
                        <!-- 3 Steps: All checked (Foto 5 — Kirim Langsung Tanpa Dokumen Resmi) -->
                        <!-- Step 1: Diminta -->
                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diminta</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($requesterName) ?></div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;"><?= e($createdAtStep) ?></div>
                        </div>

                        <!-- Step 2: Diproses TU -->
                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diproses TU</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($staffName) ?></div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;"><?= e($processedStepTime) ?></div>
                        </div>

                        <!-- Step 3: Terkirim ke dosen -->
                        <div style="position: relative;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Terkirim ke dosen</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;">Berkas diserahkan ke dosen</div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;"><?= e($sentDate ?? '-') ?></div>
                        </div>

                    <?php elseif ($isCompletedOfficial): ?>
                        <!-- 4 Steps: All checked (Selesai melalui jalur Dokumen Resmi — ADR-0007) -->
                        <?php $completedOfficialDate = !empty($item['updated_at']) ? format_indo_date((string) $item['updated_at'], false, false) : ($sentDate ?? '-'); ?>
                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diminta</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($requesterName) ?></div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;"><?= e($createdAt) ?></div>
                        </div>

                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diproses TU</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($staffName) ?></div>
                        </div>

                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Surat diajukan</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;">Melalui jalur pengajuan dokumen resmi</div>
                        </div>

                        <div style="position: relative;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #059669; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Selesai</div>
                            <div style="font-size: 12px; color: #059669; margin-top: 2px;">Dokumen resmi telah disahkan</div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;"><?= e($completedOfficialDate) ?></div>
                        </div>

                    <?php else: ?>
                        <!-- 4 Steps: Baru / Diproses / Ditolak / Dibatalkan -->
                        <!-- Step 1: Diminta (Done) -->
                        <div style="position: relative; margin-bottom: 24px;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                &#10003;
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diminta</div>
                            <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($requesterName) ?></div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;"><?= e($createdAtStep) ?></div>
                        </div>

                        <!-- Step 2: Diproses TU -->
                        <div style="position: relative; margin-bottom: 24px;">
                            <?php if ($currentStatus === 'diproses' && !$hasActiveLinkedDoc): ?>
                                <div data-step-diproses-active="1" style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FFFFFF; border: 4px solid #0C7D9E; display: flex; align-items: center; justify-content: center; box-sizing: border-box;">
                                    <div style="width: 6px; height: 6px; border-radius: 50%; background: #F59E0B;"></div>
                                </div>
                                <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diproses TU</div>
                                <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($staffName) ?></div>
                                <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;">Sedang diproses</div>
                            <?php elseif ($currentStatus === 'diproses' && $hasActiveLinkedDoc): ?>
                                <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                    &#10003;
                                </div>
                                <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diproses TU</div>
                                <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($staffName) ?></div>
                            <?php elseif ($isRejectedByStaff || $isCancelledByDosen): ?>
                                <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FEE2E2; border: 2px solid #DC2626; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; box-sizing: border-box;">
                                    &times;
                                </div>
                                <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Diproses TU</div>
                                <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($staffName) ?></div>
                                <div style="font-size: 11px; color: #DC2626; margin-top: 1px;"><?= $isRejectedByStaff ? 'Ditolak oleh Staff TU' : 'Dibatalkan oleh Dosen' ?></div>
                            <?php else: ?>
                                <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FFFFFF; border: 2px solid #CBD5E1; box-sizing: border-box;"></div>
                                <div style="font-size: 13px; font-weight: 500; color: #64748B;">Diproses TU</div>
                                <?php if ($staffName !== '-'): ?>
                                    <div style="font-size: 12px; color: #64748B; margin-top: 2px;"><?= e($staffName) ?></div>
                                <?php endif; ?>
                                <div style="font-size: 11px; color: #94A3B8; margin-top: 1px;">Menunggu penanganan</div>
                            <?php endif; ?>
                        </div>

                        <!-- Step 3: Surat diajukan -->
                        <div style="position: relative; margin-bottom: 24px;">
                            <?php if (!empty($item['related_document']) && $hasActiveLinkedDoc): ?>
                                <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FFFFFF; border: 4px solid #0C7D9E; display: flex; align-items: center; justify-content: center; box-sizing: border-box;">
                                    <div style="width: 6px; height: 6px; border-radius: 50%; background: #F59E0B;"></div>
                                </div>
                                <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Surat diajukan</div>
                            <?php elseif (!empty($item['related_document'])): ?>
                                <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 11px;">
                                    &#10003;
                                </div>
                                <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Surat diajukan</div>
                            <?php else: ?>
                                <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FFFFFF; border: 2px solid #CBD5E1;"></div>
                                <div style="font-size: 13px; font-weight: 500; color: #64748B;">Surat diajukan</div>
                            <?php endif; ?>
                        </div>

                        <!-- Step 4: Selesai (Pending) -->
                        <div style="position: relative;">
                            <div style="position: absolute; left: -28px; top: 0; width: 22px; height: 22px; border-radius: 50%; background: #FFFFFF; border: 2px solid #CBD5E1;"></div>
                            <div style="font-size: 13px; font-weight: 500; color: #64748B;">Selesai</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card 2: Tindakan OR Surat Terkirim OR Surat Resmi Selesai -->
            <?php if ($isSentDirectly): ?>
                <!-- Surat Terkirim (Foto 5 — Kirim Langsung Tanpa Dokumen Resmi) -->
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

                    <?php
                    $sentExtLabel = strtoupper(pathinfo((string) ($sentFileName ?? 'PDF'), PATHINFO_EXTENSION) ?: 'PDF');
                    $sentDownloadPath = base_url('/staff/permintaan-dosen/' . (int) ($item['id'] ?? 0) . '/sent-file/download');
                    ?>
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; border: 1px solid #E2E8F0; border-radius: 6px; background: #FFFFFF; margin-bottom: 12px;">
                        <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                            <div style="width: 32px; height: 28px; border-radius: 4px; background: #FEE2E2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 9px; font-weight: 700; flex-shrink: 0;">
                                <?= e($sentExtLabel) ?>
                            </div>
                            <div style="min-width: 0;">
                                <div style="font-size: 12px; font-weight: 600; color: #1E293B; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    <?= e($sentFileName ?? 'Berkas terkirim') ?>
                                </div>
                                <?php if ($sentFileSize !== null): ?>
                                    <div style="font-size: 11px; color: #64748B;"><?= e($sentFileSize) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <a href="<?= e($sentDownloadPath) ?>" style="font-size: 12px; font-weight: 600; color: #0C7D9E; text-decoration: none;">
                                Unduh
                            </a>
                        </div>
                    </div>

                    <p style="font-size: 12px; color: #64748B; margin: 0; line-height: 1.4;">
                        Tanpa nomor dokumen dan QR verifikasi. Tercatat di Riwayat dan Log.
                    </p>
                </div>
            <?php elseif ($isCompletedOfficial): ?>
                <!-- Selesai lewat jalur Dokumen Resmi (is_sent_without_official = 0) -->
                <div style="background: #FFFFFF; border: 1px solid #A7F3D0; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                    <h2 style="font-size: 16px; font-weight: 700; color: #059669; margin: 0 0 12px 0;">Permintaan selesai</h2>

                    <div style="margin-bottom: 12px;">
                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #ECFDF5; color: #059669; border: 1px solid #A7F3D0;">
                            <span>&#10003;</span>
                            <span>Disahkan melalui Dokumen Resmi</span>
                        </span>
                    </div>

                    <?php if (!empty($item['document_number'])): ?>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 4px; padding: 10px 12px; font-size: 12px; color: #1E293B; margin-bottom: 12px;">
                            <div style="color: #64748B; font-size: 11px; margin-bottom: 2px;">Nomor Surat Resmi</div>
                            <div style="font-weight: 700; font-family: monospace;"><?= e((string) $item['document_number']) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($item['related_document']['id'])): ?>
                        <a href="<?= e(base_url('/documents/download/' . (int) $item['related_document']['id'])) ?>"
                           style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 10px 16px; background: #0C7D9E; color: #FFFFFF; font-size: 13px; font-weight: 600; border-radius: 4px; text-decoration: none; box-sizing: border-box; margin-bottom: 10px;">
                            <span>Unduh Dokumen Sah</span>
                        </a>
                    <?php elseif (!empty($item['sent_file_path'])): ?>
                        <a href="<?= e(base_url('/staff/permintaan-dosen/' . (int) ($item['id'] ?? 0) . '/sent-file/download')) ?>"
                           style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 10px 16px; background: #0C7D9E; color: #FFFFFF; font-size: 13px; font-weight: 600; border-radius: 4px; text-decoration: none; box-sizing: border-box; margin-bottom: 10px;">
                            <span>Unduh Surat Hasil</span>
                        </a>
                    <?php endif; ?>

                    <p style="font-size: 12px; color: #64748B; margin: 0; line-height: 1.4;">
                        Tiket ini telah selesai melalui pengesahan dokumen resmi sehingga tindakan pemrosesan ulang dinonaktifkan.
                    </p>
                </div>
            <?php elseif ($isRejectedByStaff || $isCancelledByDosen): ?>
                <!-- Status Ditolak / Dibatalkan -->
                <div style="background: #FFFFFF; border: 1px solid #FECACA; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                    <h2 style="font-size: 16px; font-weight: 700; color: #DC2626; margin: 0 0 12px 0;">
                        <?= $isRejectedByStaff ? 'Permintaan Ditolak' : 'Permintaan Dibatalkan' ?>
                    </h2>
                    <p style="font-size: 13px; color: #7F1D1D; margin: 0 0 12px 0; line-height: 1.5;">
                        <?= $isRejectedByStaff
                            ? 'Tiket ini telah ditolak oleh Staff TU sehingga tindakan pemrosesan dinonaktifkan.'
                            : 'Tiket ini telah dibatalkan oleh dosen pemohon sehingga tindakan pemrosesan dinonaktifkan.' ?>
                    </p>
                    <?php if (!empty($item['cancel_reason'])): ?>
                        <div style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 4px; padding: 10px 12px; font-size: 12px; color: #991B1B; line-height: 1.4;">
                            <strong>Alasan:</strong> <?= e($item['cancel_reason']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php elseif ($currentStatus === 'diproses' && $hasActiveLinkedDoc): ?>
                <!-- Ringkasan Status Sedang Diproses (Terkunci selama Dokumen Resmi aktif) -->
                <?php
                $linkedDocId = (int) ($item['related_document']['id'] ?? ($item['related_document_id'] ?? 0));
                $linkedDocCode = trim((string) ($item['related_document']['submission_code'] ?? ($item['related_submission_code'] ?? '')));
                ?>
                <div style="background: #FFFFFF; border: 1px solid #BAE6FD; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                    <h2 style="font-size: 16px; font-weight: 700; color: #0C7D9E; margin: 0 0 12px 0;">Sedang Diproses</h2>
                    <div style="margin-bottom: 12px;">
                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #E6F4F8; color: #0C7D9E; border: 1px solid #BAE6FD;">
                            <span>Dokumen Resmi Aktif<?= $linkedDocCode !== '' ? ' · ' . e($linkedDocCode) : '' ?></span>
                        </span>
                    </div>
                    <p style="font-size: 13px; color: #475569; margin: 0 0 16px 0; line-height: 1.5;">
                        Tiket ini sedang diproses melalui pengajuan dokumen resmi. Seluruh tombol tindakan dikunci hingga dokumen resmi selesai disahkan atau dibatalkan/ditarik.
                    </p>
                    <?php if ($linkedDocId > 0): ?>
                        <a href="<?= e(base_url('/staff/pengajuan/' . $linkedDocId)) ?>"
                           style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 10px 16px; background: #0C7D9E; color: #FFFFFF; font-size: 13px; font-weight: 600; border-radius: 4px; text-decoration: none; box-sizing: border-box;">
                            <span>Lihat Detail Dokumen Resmi</span>
                            <span>&rarr;</span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Tindakan Card (Foto 3) -->
                <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                    <h2 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 16px 0;">Tindakan</h2>

                    <!-- Action 1: Buat Surat -->
                    <div style="margin-bottom: 16px;">
                        <a href="<?= base_url('/staff/submissions/create?from_request=' . ($item['id'] ?? 1)) ?>"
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
                        <button type="button" onclick="openRejectModal()"
                                style="background: none; border: none; font-size: 13px; font-weight: 600; color: #E11D48; cursor: pointer; text-decoration: none; font-family: inherit;">
                            Tolak Permintaan
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!$isSentDirectly): ?>
            <!-- Card 3: Surat Terkait (Figma Frame #300:18308) -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                <h2 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 16px 0;">Surat terkait</h2>

                <?php if (!empty($item['related_document'])): ?>
                    <?php
                    $relDoc = $item['related_document'];
                    $docStatusMap = [
                        'draft'             => ['label' => 'Draf',            'bg' => '#F1F5F9', 'color' => '#475569', 'border' => '#CBD5E1'],
                        'checking_staff'    => ['label' => 'Pemeriksaan TU',  'bg' => '#EFF6FF', 'color' => '#1D4ED8', 'border' => '#BFDBFE'],
                        'in_verification'   => ['label' => 'Verifikasi',      'bg' => '#E6F4F8', 'color' => '#0C7D9E', 'border' => '#BAE6FD'],
                        'waiting_signature' => ['label' => 'Menunggu TTD',    'bg' => '#FFF7ED', 'color' => '#C2410C', 'border' => '#FFEDD5'],
                        'signed'            => ['label' => 'Disetujui',       'bg' => '#ECFDF5', 'color' => '#059669', 'border' => '#A7F3D0'],
                        'rejected'          => ['label' => 'Ditolak',         'bg' => '#FEF2F2', 'color' => '#DC2626', 'border' => '#FECACA'],
                        'withdrawn'         => ['label' => 'Ditarik',         'bg' => '#F8FAFC', 'color' => '#64748B', 'border' => '#E2E8F0'],
                    ];
                    $stBadge = $docStatusMap[$relDoc['status'] ?? 'draft'] ?? ['label' => ucfirst($relDoc['status'] ?? 'Draf'), 'bg' => '#F1F5F9', 'color' => '#475569', 'border' => '#CBD5E1'];
                    $relDate = !empty($relDoc['created_at']) ? format_indo_date((string) $relDoc['created_at'], true, true) . ' WIB' : '-';
                    ?>
                    <div style="border: 1px solid #E2E8F0; border-radius: 6px; padding: 14px 16px; background: #F8FAFC; display: flex; flex-direction: column; gap: 10px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                            <span style="font-size: 13px; font-weight: 700; color: #0C7D9E; font-family: monospace;">
                                <?= e($relDoc['submission_code'] ?? 'PGJ-') ?>
                            </span>
                            <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: <?= $stBadge['bg'] ?>; color: <?= $stBadge['color'] ?>; border: 1px solid <?= $stBadge['border'] ?>;">
                                <?= e($stBadge['label']) ?>
                            </span>
                        </div>
                        <div>
                            <div style="font-size: 13px; font-weight: 600; color: #1E293B; line-height: 1.4;">
                                <?= e($relDoc['title'] ?? '-') ?>
                            </div>
                            <div style="font-size: 11px; color: #64748B; margin-top: 4px;">
                                Diajukan <?= e($relDate) ?>
                            </div>
                        </div>
                        <div style="margin-top: 4px; padding-top: 8px; border-top: 1px dashed #CBD5E1;">
                            <a href="<?= base_url('/staff/pengajuan/' . ($relDoc['id'] ?? 1)) ?>" style="display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 600; color: #0C7D9E; text-decoration: none;">
                                <span>Buka Pengajuan Resmi</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; align-items: center; text-align: center; padding: 12px 0;">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 8px;">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                        <p style="font-size: 12px; color: #64748B; margin: 0; line-height: 1.5;">
                            Belum ada dokumen resmi dibuat. Klik tombol <strong>Buat Surat</strong> di atas untuk memproses draf dokumen resmi ber-TTD pejabat.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!$isFinal && !($currentStatus === 'diproses' && $hasActiveLinkedDoc)): ?>
<!-- Modal: Kirim Langsung ke Dosen (Foto 4 / Figma Frame #300:18378) -->
<div id="sendModal" class="modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div class="modal-dialog" style="background: #FFFFFF; border-radius: 8px; width: 520px; max-width: 100%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);">
        <!-- Modal Header -->
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; padding: 18px 24px; border-bottom: 1px solid #E2E8F0;">
            <h3 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0;">Kirim langsung ke dosen</h3>
            <button type="button" onclick="closeSendModal()" style="background: none; border: none; font-size: 20px; color: #94A3B8; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
        </div>

        <form action="<?= base_url('/staff/permintaan-dosen/' . ($item['id'] ?? 1) . '/send') ?>" method="POST" enctype="multipart/form-data" style="margin: 0; display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0;">
            <?= csrf_field() ?>

            <!-- Modal Body -->
            <div class="modal-body" style="padding: 24px; display: flex; flex-direction: column; gap: 18px;">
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
                    <label for="modalSentFileInput" style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 8px;">
                        Berkas surat <span style="color: #DC2626;">*</span>
                    </label>
                    <input type="file" name="sent_file" id="modalSentFileInput" required accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" style="display: none;" onchange="handleModalFileSelect(this)">
                    <input type="hidden" name="file_name" id="modalFileNameHidden" value="">
                    
                    <div style="border: 1px solid #E2E8F0; border-radius: 6px; padding: 12px 14px; background: #FFFFFF; display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                        <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                            <div id="modalFileBadge" style="width: 32px; height: 28px; border-radius: 4px; background: #F1F5F9; color: #64748B; display: flex; align-items: center; justify-content: center; font-size: 9px; font-weight: 700; flex-shrink: 0;">
                                FILE
                            </div>
                            <div style="min-width: 0;">
                                <div id="modalFileNameText" style="font-size: 13px; font-weight: 600; color: #64748B; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    Belum ada berkas dipilih
                                </div>
                                <div id="modalFileStatusText" style="display: inline-flex; align-items: center; gap: 4px; font-size: 11px; color: #D97706; font-weight: 500; margin-top: 2px;">
                                    Pilih berkas surat terlebih dahulu (wajib)
                                </div>
                            </div>
                        </div>
                        <div style="flex-shrink: 0;">
                            <button type="button" id="modalFilePickBtn" onclick="document.getElementById('modalSentFileInput').click()" style="background: none; border: none; font-size: 12px; font-weight: 600; color: #0C7D9E; cursor: pointer; text-decoration: none; font-family: inherit;">
                                Pilih berkas
                            </button>
                        </div>
                    </div>
                    <div style="font-size: 11px; color: #94A3B8; margin-top: 6px;">
                        Format PDF, DOC, atau DOCX, maksimal 10 MB.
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
                    <input type="checkbox" id="agreeCheckbox" required onchange="updateSendSubmitState()"
                           style="margin-top: 3px; cursor: pointer; accent-color: #0C7D9E;">
                    <label for="agreeCheckbox" style="font-size: 12px; color: #1E293B; cursor: pointer; line-height: 1.4;">
                        Saya memahami surat ini dikirim tanpa tanda tangan pejabat.
                    </label>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer" style="display: flex; justify-content: flex-end; align-items: center; gap: 12px; padding: 16px 24px; border-top: 1px solid #E2E8F0; background: #F8FAFC;">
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

<!-- Modal: Tolak Permintaan (Issue 03) -->
<div id="rejectModal" class="modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div class="modal-dialog" style="background: #FFFFFF; border-radius: 8px; width: 480px; max-width: 100%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; padding: 18px 24px; border-bottom: 1px solid #E2E8F0;">
            <h3 style="font-size: 16px; font-weight: 700; color: #DC2626; margin: 0; display: flex; align-items: center; gap: 8px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
                <span>Tolak Permintaan Surat</span>
            </h3>
            <button type="button" onclick="closeRejectModal()" style="background: none; border: none; font-size: 20px; color: #94A3B8; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
        </div>
        <form action="<?= base_url('/staff/permintaan-dosen/' . ($item['id'] ?? 1) . '/reject') ?>" method="POST" style="margin: 0; display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0;">
            <?= csrf_field() ?>
            <div class="modal-body" style="padding: 24px; display: flex; flex-direction: column; gap: 16px;">
                <p style="font-size: 13px; color: #475569; margin: 0; line-height: 1.5;">
                    Permintaan tiket <strong><?= e($code) ?></strong> akan ditandai sebagai ditolak. Dosen pemohon akan menerima notifikasi di sistem mengenai alasan penolakan ini.
                </p>
                <div>
                    <label for="rejectReason" style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 8px;">
                        Alasan Penolakan <span style="color: #DC2626;">*</span>
                    </label>
                    <textarea id="rejectReason" name="reason" rows="3" required placeholder="Tuliskan alasan penolakan secara jelas (contoh: berkas pendukung belum lengkap)..."
                              style="width: 100%; padding: 10px 14px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 13px; background: #FFFFFF; color: #1E293B; outline: none; font-family: inherit; resize: vertical; box-sizing: border-box;"></textarea>
                </div>
            </div>
            <div class="modal-footer" style="display: flex; justify-content: flex-end; align-items: center; gap: 12px; padding: 16px 24px; border-top: 1px solid #E2E8F0; background: #F8FAFC;">
                <button type="button" onclick="closeRejectModal()"
                        style="padding: 9px 16px; background: transparent; border: none; font-size: 13px; font-weight: 500; color: #64748B; cursor: pointer; font-family: inherit;">
                    Batal
                </button>
                <button type="submit"
                        style="display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; background: #DC2626; color: #FFFFFF; border: none; font-size: 13px; font-weight: 600; border-radius: 4px; cursor: pointer; font-family: inherit; transition: background 0.15s;">
                    <span>Tolak Permintaan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function togglePermintaanModal(modalId, shouldOpen) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    if (shouldOpen) {
        if (window.SignetModal && typeof window.SignetModal.open === 'function') {
            window.SignetModal.open(modal);
        } else {
            modal.style.display = 'flex';
            modal.classList.add('active');
            document.body.classList.add('modal-open');
        }
    } else {
        if (window.SignetModal && typeof window.SignetModal.close === 'function') {
            window.SignetModal.close(modal);
        } else {
            modal.classList.remove('active');
            modal.style.display = 'none';
            document.body.classList.remove('modal-open');
        }
    }
}

function openSendModal() {
    togglePermintaanModal('sendModal', true);
    updateSendSubmitState();
}

function closeSendModal() {
    togglePermintaanModal('sendModal', false);
}

function openRejectModal() {
    togglePermintaanModal('rejectModal', true);
}

function closeRejectModal() {
    togglePermintaanModal('rejectModal', false);
}

function updateSendSubmitState() {
    const btn = document.getElementById('btnSubmitSend');
    const checkbox = document.getElementById('agreeCheckbox');
    const fileInput = document.getElementById('modalSentFileInput');
    if (!btn) return;

    const hasFile = Boolean(fileInput && fileInput.files && fileInput.files.length > 0);
    const isChecked = Boolean(checkbox && checkbox.checked);
    if (hasFile && isChecked) {
        btn.disabled = false;
        btn.style.background = '#0C7D9E';
        btn.style.cursor = 'pointer';
    } else {
        btn.disabled = true;
        btn.style.background = '#94A3B8';
        btn.style.cursor = 'not-allowed';
    }
}

function handleModalFileSelect(input) {
    const nameEl = document.getElementById('modalFileNameText');
    const statusEl = document.getElementById('modalFileStatusText');
    const hiddenEl = document.getElementById('modalFileNameHidden');
    const badgeEl = document.getElementById('modalFileBadge');
    const pickBtn = document.getElementById('modalFilePickBtn');

    if (input && input.files && input.files[0]) {
        const file = input.files[0];
        const ext = (file.name.split('.').pop() || 'FILE').toUpperCase();
        if (nameEl) {
            nameEl.textContent = file.name;
            nameEl.style.color = '#1E293B';
            nameEl.style.fontFamily = 'monospace';
        }
        if (hiddenEl) hiddenEl.value = file.name;
        if (badgeEl) {
            badgeEl.textContent = ext.slice(0, 4);
            badgeEl.style.background = ext === 'PDF' ? '#FEE2E2' : '#E0F2FE';
            badgeEl.style.color = ext === 'PDF' ? '#DC2626' : '#0369A1';
        }
        if (statusEl) {
            const sizeLabel = file.size >= 1024 * 1024
                ? (file.size / (1024 * 1024)).toFixed(1) + ' MB'
                : Math.max(1, Math.round(file.size / 1024)) + ' KB';
            statusEl.textContent = '\u2713 ' + sizeLabel + ' (Dipilih)';
            statusEl.style.color = '#16A34A';
        }
        if (pickBtn) pickBtn.textContent = 'Ganti berkas';
    } else {
        if (nameEl) {
            nameEl.textContent = 'Belum ada berkas dipilih';
            nameEl.style.color = '#64748B';
            nameEl.style.fontFamily = 'inherit';
        }
        if (hiddenEl) hiddenEl.value = '';
        if (badgeEl) {
            badgeEl.textContent = 'FILE';
            badgeEl.style.background = '#F1F5F9';
            badgeEl.style.color = '#64748B';
        }
        if (statusEl) {
            statusEl.textContent = 'Pilih berkas surat terlebih dahulu (wajib)';
            statusEl.style.color = '#D97706';
        }
        if (pickBtn) pickBtn.textContent = 'Pilih berkas';
    }
    updateSendSubmitState();
}

// Close modals on Escape if global modal.js is not loaded
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !(window.SignetModal && typeof window.SignetModal.close === 'function')) {
        closeSendModal();
        closeRejectModal();
    }
});
</script>
<?php endif; ?>


