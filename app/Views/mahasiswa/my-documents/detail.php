<?php
/**
 * Dokumen Saya > Detail Dokumen  (selaras skema SIGNET v2)
 *
 * Data dari controller:
 * @var array       $doc              baris documents + join:
 *                                    code, title, status, kind, submitted_at, updated_at, completed_at,
 *                                    document_number, reject_reason, withdrawn_at, withdrawn_reason,
 *                                    redirected_to_tu, route_customized, batch_id, id,
 *                                    document_type_name, prodi_name, unit_name (jurusan), route_version_seq (opsional)
 * @var array       $steps            baris document_steps (urut step_order) + join:
 *                                    step_order, action ('review'|'sign'|'approve'), status
 *                                    ('pending'|'active'|'done'|'rejected'|'skipped'|'stopped'),
 *                                    reviewer_type, position_name (mis. "Kaprodi"), holder_name (pemegang jabatan
 *                                    saat ini / saat bertindak), assigned_name (dosen langsung), actor_name,
 *                                    acted_at, note
 * @var string      $pdfUrl
 * @var bool|null   $hasAdminRevision  ada versi 'tu_fix'
 * @var array|null  $activeVersion     document_versions: version_no
 * @var array|null  $studentVersion    document_versions: version_no
 * @var array|null  $adminVersion      document_versions: version_no, uploader_name, note, created_at
 */

if (!function_exists('formatTanggalDetail')) {
    function formatTanggalDetail(?string $date, string $mode = 'long'): string {
        if (empty($date)) return '-';
        $bulanPanjang = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $bulanPendek = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $ts = strtotime($date);
        $n  = (int) date('n', $ts);
        return match ($mode) {
            'short'     => date('d', $ts) . ' ' . $bulanPendek[$n] . ', ' . date('H.i', $ts),
            'shortyear' => date('d', $ts) . ' ' . $bulanPendek[$n] . ' ' . date('Y', $ts) . ', ' . date('H.i', $ts),
            default     => date('d', $ts) . ' ' . $bulanPanjang[$n] . ' ' . date('Y', $ts),
        };
    }
}

/** Peta status dokumen -> label + warna badge (enum skema v2) */
if (!function_exists('signetStatusBadge')) {
    function signetStatusBadge(string $status): array {
        return match ($status) {
            'submitted'          => ['label' => 'Diajukan',             'bg' => '#DCEFF5', 'color' => '#064559', 'dot' => '#0C7D9E'],
            'under_review'       => ['label' => 'Diperiksa TU',         'bg' => '#DCEFF5', 'color' => '#064559', 'dot' => '#0C7D9E'],
            'awaiting_approval'  => ['label' => 'Menunggu Verifikasi',  'bg' => '#FEF3C7', 'color' => '#B45309', 'dot' => '#F59E0B'],
            'awaiting_signature' => ['label' => 'Menunggu TTD',         'bg' => '#FEF3C7', 'color' => '#B45309', 'dot' => '#F59E0B'],
            'completed'          => ['label' => 'Selesai',              'bg' => '#DCFCE7', 'color' => '#15803D', 'dot' => '#16A34A'],
            'rejected'           => ['label' => 'Ditolak',              'bg' => '#FEE2E2', 'color' => '#DC2626', 'dot' => '#EF4444'],
            'withdrawn'          => ['label' => 'Ditarik',              'bg' => '#F1F5F9', 'color' => '#475569', 'dot' => '#64748B'],
            default              => ['label' => ucwords(str_replace('_', ' ', $status)), 'bg' => '#F1F5F9', 'color' => '#475569', 'dot' => '#64748B'],
        };
    }
}

/** Nama + subjudul satu langkah alur, dibangun dari baris document_steps */
if (!function_exists('signetStepInfo')) {
    function signetStepInfo(array $s, array $doc): array {
        $unit = $doc['prodi_name'] ?? $doc['unit_name'] ?? '';
        if ($s['action'] === 'review') {
            $sub = match ($s['reviewer_type'] ?? '') {
                'admin_jurusan'  => 'Admin Jurusan ' . ($doc['unit_name'] ?? ''),
                default          => 'Admin Prodi ' . $unit,
            };
            return ['name' => 'Diperiksa TU', 'sub' => $s['actor_name'] ?? $sub,
                    'chip' => 'Periksa', 'active' => 'Sedang diperiksa'];
        }
        $name = $s['position_name'] ?? ($s['assigned_name'] ?? 'Dosen Tujuan');
        $sub  = $s['actor_name'] ?? $s['holder_name'] ?? $s['assigned_name'] ?? '';
        return $s['action'] === 'approve'
            ? ['name' => $name, 'sub' => $sub, 'chip' => 'Verifikasi',    'active' => 'Menunggu verifikasi']
            : ['name' => $name, 'sub' => $sub, 'chip' => 'Tanda Tangan',  'active' => 'Menunggu TTD'];
    }
}

$status      = $doc['status'] ?? 'submitted';
$isCompleted = ($status === 'completed');
$isRejected  = ($status === 'rejected');
$isWithdrawn = ($status === 'withdrawn');
$isClosed    = $isCompleted || $isRejected || $isWithdrawn;
$isPermanentRejected = ($doc['raw_status'] ?? $status) === 'rejected'
    || ($doc['revision_origin'] ?? '') === 'rejected';
$isApproverRevision = !$isPermanentRejected && (
    ($doc['revision_origin'] ?? '') === 'revision_from_approver'
    || !empty($doc['has_rejected_step'])
);
$badge       = signetStatusBadge($status);
$steps       = $steps ?? [];

// Langkah aktif / ditolak (untuk "Posisi saat ini" dan notifikasi)
$activeStep = null; $rejectedStep = null; $anySignDone = false;
foreach ($steps as $st) {
    if ($st['status'] === 'active'   && $activeStep   === null) $activeStep   = $st;
    if ($st['status'] === 'rejected' && $rejectedStep === null) $rejectedStep = $st;
    if ($st['action'] === 'sign' && $st['status'] === 'done')   $anySignDone  = true;
}
$rejectedByName = $rejectedStep['actor_name'] ?? ($rejectedStep['holder_name'] ?? ($rejectedStep['position_name'] ?? 'Pemeriksa'));
$rejectedAt     = $rejectedStep['acted_at'] ?? $doc['updated_at'] ?? null;

// Tarik Pengajuan: hanya selama belum ada yang tanda tangan dan dokumen masih berjalan
$canWithdraw = !$isClosed && !$anySignDone;

$docNumber = $doc['document_number'] ?? null;
?>

<style>
    .detail-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 24px; align-items: start; }
    @media (max-width: 1100px) { .detail-grid { grid-template-columns: 1fr; } }

    .info-row {
        display: flex; justify-content: space-between; align-items: center; gap: 24px;
        padding: 18px 16px; border-bottom: 1px solid #E5EAF1; min-height: 60px; box-sizing: border-box;
    }
    .info-row:nth-child(odd) { background: #F8FAFC; }
    .info-row:last-child { border-bottom: none; }
    .info-label { font-size: 16px; color: #5B6B82; flex-shrink: 0; }
    .info-value { font-size: 17px; font-weight: 500; color: #0B1F3A; text-align: right; line-height: 1.4; }

    .btn-detail {
        display: inline-flex; align-items: center; gap: 10px; height: 46px; box-sizing: border-box;
        padding: 0 22px; border-radius: 4px; font-size: 16px; font-weight: 600; text-decoration: none; white-space: nowrap;
        cursor: pointer; font-family: inherit;
    }
    .tag-flag { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 4px; font-size: 13px; font-weight: 600; background: #EEF2F6; color: #3F484D; }
</style>

<div class="my-documents-container" style="display: flex; flex-direction: column; gap: 24px; width: 100%; box-sizing: border-box;">

    <!-- Header -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div style="min-width: 0; flex: 1 1 420px;">
            <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">
                <?= e($doc['title']) ?>
            </h1>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 14px;">
                <span style="font-family: 'IBM Plex Mono', monospace; font-size: 15px; font-weight: 500; color: #3F484D; background: #EEF2F6; padding: 4px 12px; border-radius: 4px;">
                    <?= e($doc['code']) ?>
                </span>
                <span style="color: #94A3B8; font-size: 14px;">•</span>
                <span style="color: #5B6B82; font-size: 16px;">Diajukan <?= formatTanggalDetail($doc['submitted_at'] ?? null) ?></span>
                <span style="color: #94A3B8; font-size: 14px;">•</span>

                <span style="display: inline-flex; align-items: center; gap: 8px; padding: 4px 12px; border-radius: 4px; font-size: 15px; font-weight: 500; background: <?= $badge['bg'] ?>; color: <?= $badge['color'] ?>;">
                    <?php if ($isCompleted): ?>
                        <svg width="12" height="10" viewBox="0 0 10 8" fill="none"><path d="M1 4.5L3.5 7L9 1" stroke="#15803D" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <?php else: ?>
                        <span style="width: 7px; height: 7px; border-radius: 50%; background: <?= $badge['dot'] ?>;"></span>
                    <?php endif; ?>
                    <span><?= e($badge['label']) ?></span>
                </span>

                <?php if (!empty($doc['redirected_to_tu'])): ?><span class="tag-flag">Dialihkan ke TU</span><?php endif; ?>
                <?php if (!empty($doc['route_customized'])): ?><span class="tag-flag">Alur disesuaikan</span><?php endif; ?>
                <?php if (!empty($doc['batch_id'])): ?><span class="tag-flag">Pengajuan massal</span><?php endif; ?>
            </div>
            <!-- Accent Line Horizontal -->
            <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
        </div>

        <!-- Tombol aksi -->
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <?php
                // Ditarik ikut daftar "Perlu Revisi" agar bisa diajukan ulang
                $backUrl = match ($status) {
                    'completed'            => base_url('/my-documents/completed'),
                    'rejected', 'withdrawn' => base_url('/my-documents/revision'),
                    default                => base_url('/my-documents/in-progress'),
                };
            ?>

            <?php if ($canWithdraw): ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- PDF Viewer -->
    <div style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25);">

        <?php
            $versions = $versions ?? [];
            $isPartiallySigned = !empty($isPartiallySigned);
            $studentVersionOptions = \App\Models\DocumentVersion::buildVersionSelectorOptions($versions, $isPartiallySigned, $doc);
            $activeVerNum = (int) ($activeVersion['version_number'] ?? $activeVersion['version_no'] ?? 1);
            $selectedStudentVal = ($isPartiallySigned && empty($activeVersion)) ? 'current' : (string) $activeVerNum;
            $activeRawPath = !empty($activeVersion['file_path']) ? (string) $activeVersion['file_path'] : (string) ($doc['file_path'] ?? '');
            $activeFileName = $activeRawPath !== '' ? basename($activeRawPath) : (($doc['title'] ?? 'dokumen') . '.pdf');
            $activeFileSize = resolve_document_file_size($doc, $activeVersion ?? null);
            $displayStudentFileInfo = $activeFileName . ' · ' . format_file_size($activeFileSize);
            $studentVersionMap = [];
            foreach ($studentVersionOptions as $opt) {
                $valKey = (string) ($opt['value'] ?? $opt['version_number']);
                $isCurrentPartial = !empty($opt['is_partial_current']);
                $vNo = (int) ($opt['version_number'] ?? 0);
                $vPath = (string) ($opt['file_path'] ?? '');
                $vFileName = $vPath !== '' ? basename($vPath) : $activeFileName;
                $vSize = $isCurrentPartial ? resolve_document_file_size($doc, null) : resolve_document_file_size($doc, $opt);
                $isTuRev = !$isCurrentPartial && in_array($opt['uploader_role'], ['staff_tu', 'admin', 'master_admin'], true) && empty($opt['is_final']);
                $studentVersionMap[$valKey] = [
                    'url'        => $isCurrentPartial
                        ? base_url('/my-documents/' . $doc['id'] . '/download?inline=1') . '#toolbar=1&navpanes=0'
                        : base_url('/my-documents/' . $doc['id'] . '/download?inline=1&version=' . $vNo) . '#toolbar=1&navpanes=0',
                    'info'       => $vFileName . ' · ' . format_file_size($vSize),
                    'is_tu_rev'  => $isTuRev,
                    'banner'     => $isTuRev
                        ? trim(($opt['uploader_name'] ?: 'Staff TU') . ' ' . ($opt['note'] ?: 'memperbaiki format dokumen') . (!empty($opt['created_at']) ? ' pada ' . formatTanggalDetail($opt['created_at']) : '') . '.')
                        : '',
                ];
            }
            $activeVerMeta = $studentVersionMap[$selectedStudentVal] ?? null;
        ?>

        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 16px; padding-bottom: 14px; border-bottom: 1px solid #E2E8F0;">
            <div style="display: flex; flex-direction: column; gap: 4px; min-width: 0;">
                <div style="font-size: 11px; font-weight: 700; color: #5B6B82; letter-spacing: 0.06em; text-transform: uppercase;">
                    PRATINJAU DOKUMEN
                </div>
                <div style="display: flex; align-items: center; gap: 6px; font-family: 'IBM Plex Mono', monospace; font-size: 13px; font-weight: 500; color: #1E293B; word-break: break-all;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                    <span id="studentDocPreviewFileInfo"><?= e($displayStudentFileInfo) ?></span>
                </div>
            </div>

            <?php if (count($studentVersionOptions) > 1): ?>
                <div class="student-doc-version-wrap" style="display: inline-flex; align-items: center; gap: 10px;">
                    <label for="studentDocVersionSelect" style="font-size: 14px; font-weight: 600; color: #475569;">Versi berkas:</label>
                    <select id="studentDocVersionSelect"
                            onchange="switchStudentDocVersion(this.value)"
                            aria-label="Pilih versi dokumen"
                            style="min-width: 240px; padding: 8px 12px; font-size: 14px; font-weight: 600; color: #1E293B; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 6px; cursor: pointer; outline: none;">
                        <?php foreach ($studentVersionOptions as $opt): ?>
                            <?php $optVal = (string) ($opt['value'] ?? $opt['version_number']); ?>
                            <option value="<?= e($optVal) ?>" <?= $optVal === $selectedStudentVal ? 'selected' : '' ?>>
                                <?= e($opt['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        </div>

        <div id="studentTuRevisionBanner" style="background: #E6F4F8; border: 1px solid #BAE6FD; border-radius: 4px; padding: 14px 16px; font-size: 15px; color: #0369A1; margin-bottom: 16px; display: <?= ($activeVerMeta && $activeVerMeta['is_tu_rev']) ? 'flex' : 'none' ?>; align-items: center; gap: 10px;">
            <img src="<?= asset('assets/icons/icon_info.svg') ?>" alt="" style="width: 20px; height: 20px; flex-shrink: 0;">
            <span id="studentTuRevisionBannerText"><?= e($activeVerMeta['banner'] ?? '') ?></span>
        </div>

        <div class="pdf-preview-actions" style="margin-bottom: 12px;">
            <a id="studentDocOpenPdfBtn" href="<?= e($pdfUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Buka PDF</a>
            <a id="studentDocDownloadPdfBtn" href="<?= e($pdfUrl) ?>" download class="btn btn-outline btn-sm">Unduh PDF</a>
        </div>

        <div class="student-doc-preview-box" style="width: 100%; height: 85vh; min-height: 720px; border: 1px solid var(--stroke); border-radius: 4px; overflow: hidden; background: #525659;">
            <iframe id="studentDocPreviewIframe" src="<?= e($pdfUrl) ?>#toolbar=1&navpanes=0" style="width: 100%; height: 100%; border: none;" type="application/pdf"></iframe>
        </div>

        <?php if (count($studentVersionOptions) > 1): ?>
            <script>
            const studentDocVersionMap = <?= json_encode($studentVersionMap, JSON_UNESCAPED_SLASHES) ?>;
            function switchStudentDocVersion(ver) {
                const key = String(ver);
                const meta = studentDocVersionMap[key];
                if (!meta) return;
                const iframe = document.getElementById('studentDocPreviewIframe');
                if (iframe && meta.url) {
                    iframe.src = meta.url;
                }
                const openPdfBtn = document.getElementById('studentDocOpenPdfBtn');
                if (openPdfBtn && meta.url) {
                    openPdfBtn.href = meta.url;
                }
                const downloadPdfBtn = document.getElementById('studentDocDownloadPdfBtn');
                if (downloadPdfBtn && meta.url) {
                    downloadPdfBtn.href = meta.url;
                }
                const infoEl = document.getElementById('studentDocPreviewFileInfo');
                if (infoEl && meta.info) {
                    infoEl.textContent = meta.info;
                }
                const banner = document.getElementById('studentTuRevisionBanner');
                const bannerText = document.getElementById('studentTuRevisionBannerText');
                if (banner && bannerText) {
                    if (meta.is_tu_rev && meta.banner) {
                        bannerText.textContent = meta.banner;
                        banner.style.display = 'flex';
                    } else {
                        banner.style.display = 'none';
                    }
                }
                if (window.history && typeof window.history.replaceState === 'function') {
                    const url = new URL(window.location.href);
                    if (key === 'current') {
                        url.searchParams.delete('v');
                    } else {
                        url.searchParams.set('v', key);
                    }
                    window.history.replaceState({}, '', url.toString());
                }
            }
            </script>
        <?php endif; ?>

        <div style="display: flex; justify-content: flex-start; align-items: center; padding-top: 16px; margin-top: 16px; border-top: 1px solid var(--stroke); flex-wrap: wrap; gap: 24px; font-size: 14px; color: #5B6B82;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 14px; height: 14px; border: 1px solid #0C7D9E; background: rgba(12, 125, 158, 0.15); border-radius: 2px;"></span>
                <span>Bagian yang diisi mahasiswa</span>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-family: 'IBM Plex Mono', monospace; font-size: 13px; font-weight: 700; color: #0C7D9E; background: #E6F4F8; border: 1px solid #BAE6FD; padding: 1px 6px; border-radius: 3px;">{}</span>
                <span>Diisi Sistem</span>
            </div>
        </div>
    </div>

    <!-- 2 kolom: Informasi Pengajuan & Alur Dokumen -->
    <div class="detail-grid">

        <!-- KOLOM KIRI -->
        <div style="display: flex; flex-direction: column; gap: 20px;">

            <?php if ($isRejected): ?>
                <div style="background: #FEF2F2; border-left: 3px solid #DC2626; border-radius: 4px; padding: 16px 18px; display: flex; gap: 14px; align-items: flex-start; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                    <img src="<?= asset('assets/icons/icon_bell_alert_red.svg') ?>" alt="" style="width: 22px; height: 22px; flex-shrink: 0; margin-top: 2px;">
                    <div style="display: flex; flex-direction: column; gap: 10px; width: 100%;">
                        <div>
                            <div style="font-size: 16px; font-weight: 700; color: #991B1B; margin-bottom: 4px;">
                                <?= $isPermanentRejected ? 'Pengajuan ditolak permanen' : ($isApproverRevision ? 'Revisi sedang ditangani Staff TU' : 'Dokumen perlu direvisi') ?>
                            </div>
                            <div style="font-size: 15px; color: #7F1D1D; line-height: 1.5;">
                                <?= !empty($doc['reject_reason']) ? e($doc['reject_reason']) : ($isPermanentRejected ? 'Pengajuan ini telah ditolak secara permanen.' : 'Silakan revisi dokumen sesuai catatan pemeriksa, lalu unggah ulang.') ?>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 600; color: rgba(153, 27, 27, 0.85);">
                            <img src="<?= asset('assets/icons/icon_user_red.svg') ?>" alt="" style="width: 14px; height: 14px;">
                            <span><?= e($rejectedByName) ?> · <?= formatTanggalDetail($rejectedAt, 'shortyear') ?></span>
                        </div>
                    </div>
                </div>
            <?php elseif ($isWithdrawn): ?>
                <div style="background: #F1F5F9; border-left: 3px solid #64748B; border-radius: 4px; padding: 16px 18px;">
                    <div style="font-size: 16px; font-weight: 700; color: #334155; margin-bottom: 4px;">Pengajuan ditarik</div>
                    <div style="font-size: 15px; color: #475569; line-height: 1.5;">
                        Ditarik pada <?= formatTanggalDetail($doc['withdrawn_at'] ?? null, 'shortyear') ?>.
                        <?= !empty($doc['withdrawn_reason']) ? e($doc['withdrawn_reason']) : '' ?>
                        Anda dapat mengajukan ulang dari halaman Dokumen Perlu Revisi.
                    </div>
                </div>
            <?php elseif (!empty($doc['redirected_to_tu'])): ?>
                <div style="background: #E6F4F8; border-left: 3px solid #0C7D9E; border-radius: 4px; padding: 16px 18px; display: flex; gap: 14px; align-items: flex-start; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                    <img src="<?= asset('assets/icons/icon_info.svg') ?>" alt="" style="width: 22px; height: 22px; flex-shrink: 0; margin-top: 2px;">
                    <div style="display: flex; flex-direction: column; gap: 6px; width: 100%;">
                        <div style="font-size: 16px; font-weight: 700; color: #064559;">Pengajuan dialihkan ke Staff TU</div>
                        <div style="font-size: 15px; color: #0C4A6E; line-height: 1.5;">
                            <?= !empty($doc['redirect_reason']) ? e($doc['redirect_reason']) : 'Dokumen dialihkan oleh dosen ke loket pemeriksaan Staff TU untuk diproses melalui alur resmi.' ?>
                        </div>
                        <?php if (!empty($doc['redirect_actor_name']) || !empty($doc['redirected_at'])): ?>
                            <div style="font-size: 14px; font-weight: 600; color: #0369A1;">
                                <?= e($doc['redirect_actor_name'] ?? 'Dosen') ?><?= !empty($doc['redirected_at']) ? ' · ' . formatTanggalDetail($doc['redirected_at'], 'shortyear') : '' ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Informasi Pengajuan -->
            <div style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="font-size: 22px; font-weight: 700; color: #064559; margin: 0; line-height: 28px;">Informasi pengajuan</h3>
                    <img src="<?= asset('assets/icons/icon_clipboard_info.svg') ?>" alt="" style="width: 22px; height: 24px;">
                </div>

                <div style="display: flex; flex-direction: column;">
                    <div class="info-row">
                        <span class="info-label">Jenis dokumen</span>
                        <span class="info-value"><?= e($doc['document_type_name'] ?? 'Lainnya') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">No pengajuan</span>
                        <span class="info-value" style="font-family: 'IBM Plex Mono', monospace; color: #3F484D;"><?= e($doc['code']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Perihal</span>
                        <span class="info-value" style="max-width: 60%;"><?= e($doc['title']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Program studi</span>
                        <span class="info-value"><?= e($doc['prodi_name'] ?? $doc['unit_name'] ?? '-') ?></span>
                    </div>

                    <!-- Posisi saat ini -->
                    <div class="info-row">
                        <span class="info-label">Posisi saat ini</span>
                        <?php
                            if ($isRejected) {
                                $posText = $isPermanentRejected
                                    ? ('Ditolak permanen oleh ' . $rejectedByName)
                                    : ($isApproverRevision
                                        ? ('Ditolak oleh ' . $rejectedByName . ' (Ditangani Staff TU)')
                                        : ('Ditolak oleh ' . $rejectedByName . ' (Perlu revisi)'));
                            } elseif ($isWithdrawn) {
                                $posText = 'Pengajuan ditarik';
                            } elseif ($isCompleted) {
                                $posText = 'Selesai & Diterbitkan';
                            } elseif ($activeStep) {
                                $info    = signetStepInfo($activeStep, $doc);
                                $who     = $info['name'] . (!empty($info['sub']) && $activeStep['action'] !== 'review' ? ' · ' . $info['sub'] : '');
                                $posText = $activeStep['action'] === 'review'
                                    ? (!empty($doc['redirected_to_tu']) ? 'Staf TU (sedang diperiksa · dialihkan oleh Dosen)' : 'Staf TU (' . strtolower($info['active']) . ')')
                                    : $who . ' (' . strtolower($info['active']) . ')';
                            } else {
                                $posText = $badge['label'];
                            }
                        ?>
                        <span style="display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 4px; font-size: 15px; font-weight: 500; background: <?= $badge['bg'] ?>; color: <?= $badge['color'] ?>;">
                            <span style="width: 7px; height: 7px; border-radius: 50%; background: <?= $badge['dot'] ?>;"></span>
                            <span><?= e($posText) ?></span>
                        </span>
                    </div>

                    <!-- Nomor dokumen sah -->
                    <div class="info-row">
                        <span class="info-label">Nomor dokumen sah</span>
                        <?php if ($docNumber): ?>
                            <span class="info-value" style="font-family: 'IBM Plex Mono', monospace; font-size: 16px; font-weight: 600;"><?= e($docNumber) ?></span>
                        <?php else: ?>
                            <span style="font-family: 'IBM Plex Mono', monospace; font-style: italic; font-size: 14px; color: #8A95A5; text-align: right; background: #F1F5F9; padding: 6px 10px; border-radius: 4px;">
                                Belum diterbitkan (Dibuat otomatis oleh sistem)
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($isRejected || $isWithdrawn): ?>
                    <div style="border-top: 1px solid #DDE3EC; padding-top: 16px; display: flex; justify-content: flex-end;">
                        <?php if ($isPermanentRejected): ?>
                            <div style="width: 100%; padding: 12px 16px; border-radius: 6px; background: #FEE2E2; border: 1px solid #FECACA; color: #991B1B; font-size: 14px; font-weight: 600;">
                                Ditolak Permanen — Dokumen ini tidak dapat diunggah ulang.
                            </div>
                        <?php elseif ($isApproverRevision): ?>
                            <div style="width: 100%; padding: 12px 16px; border-radius: 6px; background: #FEF3C7; border: 1px solid #FDE68A; color: #92400E; font-size: 14px; font-weight: 600;">
                                Revisi sedang ditinjau atau diperbaiki oleh Staff TU. Unggah ulang dinonaktifkan sementara.
                            </div>
                        <?php else: ?>
                            <button type="button"
                                    onclick="openRevisionModal(<?= (int) $doc['id'] ?>, '<?= e(addslashes($doc['title'])) ?>', '<?= e(addslashes($doc['code'])) ?>', '<?= e(addslashes($doc['reject_reason'] ?? $doc['withdrawn_reason'] ?? '')) ?>', '<?= e(addslashes($rejectedByName)) ?>')"
                                    style="display: inline-flex; align-items: center; gap: 10px; height: 48px; padding: 0 22px; border-radius: 6px; border: none; background: #0C7D9E; color: #FFFFFF; font-family: var(--font-family); font-size: 16px; font-weight: 700; cursor: pointer; box-shadow: 0px 2px 4px -2px rgba(0, 99, 126, 0.2), 0px 4px 6px -1px rgba(0, 99, 126, 0.2);">
                                <img src="<?= asset('assets/icons/icon_upload_white.svg') ?>" alt="" style="width: 18px; height: 13px;">
                                <span>Unggah Ulang</span>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- KOLOM KANAN: Alur Dokumen (dari document_steps) -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25);">
                <?php
                    $circleBase = 'width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-sizing: border-box;';
                    $chipStyle  = 'padding: 4px 10px; border-radius: 4px; font-size: 13px; font-weight: 600; white-space: nowrap;';

                    // Baris-baris timeline: semua langkah + satu langkah penutup "Selesai & Terbit"
                    $rows = [];
                    if (($doc['route_type'] ?? '') === 'tanda_tangan_mandiri') {
                        $rows[] = [
                            'state'       => $isCompleted ? 'done' : 'active',
                            'name'        => 'Tanda Tangan Mandiri',
                            'sub'         => $doc['student_name'] ?? $doc['submitter_name'] ?? 'Pemohon',
                            'chip'        => null,
                            'activeLabel' => 'Menunggu TTD Mandiri',
                            'date'        => $isCompleted ? ($doc['completed_at'] ?? $doc['updated_at'] ?? null) : null,
                        ];
                    } else {
                        foreach ($steps as $st) {
                            if ($st['status'] === 'skipped') continue;
                            $info   = signetStepInfo($st, $doc);
                            $rows[] = [
                                'state' => $st['status'], // pending|active|done|rejected|stopped
                                'name'  => $info['name'],
                                'sub'   => $info['sub'],
                                'chip'  => $info['chip'],
                                'activeLabel' => $info['active'],
                                'date'  => $st['acted_at'] ?? null,
                            ];
                        }
                    }
                    $rows[] = [
                        'state' => $isCompleted ? 'final' : 'final_pending',
                        'name'  => 'Selesai & Terbit',
                        'sub'   => 'Dokumen resmi siap untuk diunduh',
                        'chip'  => null, 'activeLabel' => null,
                        'date'  => $isCompleted ? ($doc['completed_at'] ?? $doc['updated_at'] ?? null) : null,
                    ];
                ?>

                <div style="margin-bottom: 20px;">
                    <h3 style="font-size: 22px; font-weight: 700; color: #064559; margin: 0 0 4px 0; line-height: 28px;">Alur dokumen</h3>
                    <p style="font-size: 15px; color: #5B6B82; margin: 0;">
                        <?php if (!empty($doc['route_customized'])): ?>
                            Alur disesuaikan untuk dokumen ini
                        <?php else: ?>
                            Sesuai pengaturan Jurusan <?= e($doc['unit_name'] ?? '') ?><?= !empty($doc['route_version_seq']) ? ' · alur v' . (int) $doc['route_version_seq'] : '' ?>
                        <?php endif; ?>
                    </p>
                </div>

                <div style="position: relative; display: flex; flex-direction: column; gap: 26px;">
                    <div style="position: absolute; left: 15px; top: 16px; bottom: 16px; width: 2px; background: #CBD5E1;"></div>

                    <?php foreach ($rows as $i => $r): $n = $i + 1; ?>
                        <?php if ($r['state'] === 'final' || $r['state'] === 'final_pending'): ?>
                            <?php $isFinalDone = ($r['state'] === 'final'); ?>
                            <div style="position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                                <div style="display: flex; align-items: center; gap: 14px;">
                                    <?php if ($isFinalDone): ?>
                                        <div style="<?= $circleBase ?> background: #15803D; color: #fff; font-size: 15px; font-weight: 700;">✓</div>
                                    <?php else: ?>
                                        <div style="<?= $circleBase ?> background: #F1F5F9; color: #94A3B8; border: 1px solid #CBD5E1; font-size: 15px; font-weight: 700;">✓</div>
                                    <?php endif; ?>
                                    <div>
                                        <div style="font-size: 17px; font-weight: <?= $isFinalDone ? '600' : '500' ?>; color: <?= $isFinalDone ? '#15803D' : '#5B6B82' ?>;"><?= e($r['name']) ?></div>
                                        <div style="font-size: 14px; color: <?= $isFinalDone ? '#5B6B82' : '#8A95A5' ?>;"><?= e($r['sub']) ?></div>
                                    </div>
                                </div>
                                <?php if ($isFinalDone): ?>
                                    <span style="font-size: 14px; color: #15803D; font-weight: 600; white-space: nowrap;"><?= $r['date'] ? e(formatTanggalDetail($r['date'], 'short')) : 'Selesai' ?></span>
                                <?php else: ?>
                                    <span style="font-size: 14px; color: #94A3B8; white-space: nowrap;">Menunggu</span>
                                <?php endif; ?>
                            </div>

                        <?php elseif ($r['state'] === 'rejected'): ?>
                            <div style="position: relative; z-index: 1; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                                <div style="display: flex; align-items: flex-start; gap: 14px;">
                                    <div style="<?= $circleBase ?> background: #DC2626;">
                                        <img src="<?= asset('assets/icons/icon_step_cross.svg') ?>" alt="Ditolak" style="width: 14px; height: 14px;">
                                    </div>
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                            <span style="font-size: 17px; font-weight: 600; color: #991B1B;"><?= e($r['name']) ?></span>
                                            <span style="<?= $chipStyle ?> background: #FEE2E2; color: #DC2626;">Ditolak</span>
                                        </div>
                                        <div style="font-size: 14px; color: #5B6B82; margin-top: 2px;"><?= e($r['sub']) ?></div>
                                    </div>
                                </div>
                                <span style="font-size: 14px; font-weight: 600; color: #991B1B; white-space: nowrap;"><?= e(formatTanggalDetail($r['date'] ?? $doc['updated_at'] ?? null, 'short')) ?></span>
                            </div>

                        <?php elseif ($r['state'] === 'done'): ?>
                            <div style="position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                                <div style="display: flex; align-items: center; gap: 14px;">
                                    <div style="<?= $circleBase ?> background: var(--primary); color: #fff; font-size: 15px; font-weight: 700;">✓</div>
                                    <div>
                                        <div style="font-size: 17px; font-weight: 600; color: #0B1F3A;"><?= e($r['name']) ?></div>
                                        <div style="font-size: 14px; color: #5B6B82;"><?= e($r['sub']) ?></div>
                                    </div>
                                </div>
                                <span style="font-size: 14px; color: #16A34A; font-weight: 600; white-space: nowrap;"><?= $r['date'] ? e(formatTanggalDetail($r['date'], 'short')) : 'Selesai' ?></span>
                            </div>

                        <?php elseif ($r['state'] === 'active'): ?>
                            <div style="position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                                <div style="display: flex; align-items: center; gap: 14px;">
                                    <div style="<?= $circleBase ?> background: #FEF3C7; color: #B45309; border: 2px solid #F59E0B; font-size: 14px; font-weight: 700;"><?= $n ?></div>
                                    <div>
                                        <div style="font-size: 17px; font-weight: 600; color: #0B1F3A;"><?= e($r['name']) ?></div>
                                        <div style="font-size: 14px; color: #5B6B82;"><?= e($r['sub']) ?></div>
                                    </div>
                                </div>
                                <span style="<?= $chipStyle ?> background: #FEF3C7; color: #B45309;"><?= e($r['activeLabel'] ?? 'Sedang berjalan') ?></span>
                            </div>

                        <?php else: /* pending / stopped */ ?>
                            <div style="position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                                <div style="display: flex; align-items: center; gap: 14px;">
                                    <div style="<?= $circleBase ?> background: #F1F5F9; color: #94A3B8; border: 1px solid #CBD5E1; font-size: 14px;"><?= $n ?></div>
                                    <div>
                                        <div style="font-size: 17px; font-weight: 500; color: #5B6B82;"><?= e($r['name']) ?></div>
                                        <div style="font-size: 14px; color: #8A95A5;"><?= e($r['sub']) ?></div>
                                    </div>
                                </div>
                                <?php if (!empty($r['chip'])): ?>
                                    <span style="<?= $chipStyle ?> background: #EEF2F6; color: #64748B;"><?= e($r['chip']) ?></span>
                                <?php else: ?>
                                    <span style="font-size: 14px; color: #94A3B8;">Menunggu</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="background: #E6F4F8; border-radius: 4px; padding: 16px 18px; display: flex; gap: 14px; align-items: flex-start;">
                <img src="<?= asset('assets/icons/icon_info.svg') ?>" alt="" style="width: 22px; height: 22px; margin-top: 2px; flex-shrink: 0; filter: invert(34%) sepia(90%) saturate(1000%) hue-rotate(160deg);">
                <div style="display: flex; flex-direction: column; gap: 4px;">
                    <div style="font-size: 16px; font-weight: 700; color: #064559;">Notifikasi Pemantauan</div>
                    <div style="font-size: 15px; color: #064559; line-height: 1.5;">
                        Anda akan mendapat pemberitahuan melalui sistem saat dokumen berpindah langkah atau memerlukan perbaikan lanjutan.
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal Unggah Ulang Berkas -->
<?php include BASE_PATH . '/app/Views/mahasiswa/my-documents/partials/modal-reupload.php'; ?>
