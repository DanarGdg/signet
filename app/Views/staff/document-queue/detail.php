<?php
/**
 * Halaman Detail / Pemeriksaan Dokumen Staff TU (Prodi & Jurusan)
 * Slicing Pixel-Perfect Sesuai Desain Figma:
 * - FULL : ANTEREAN DOKUMEN > PERLU DIPERIKSA (#230:812)
 * - Header & Tombol Kembali ke Antrean (#230:896 - #230:913)
 * - Card Pratinjau Dokumen Full-Width (#230:914 - #230:1060)
 * - 2-Kolom Metadata Bawah (#230:1061)
 *   - Kolom Kiri: Kriteria Kelayakan Berkas Awal (#230:1063) & Informasi Pengajuan (#230:1098)
 *   - Kolom Kanan: Alur Dokumen (#230:1135, Lebar 483px, Tinggi 474px)
 * - Sticky Bottom Bar Keputusan Pemeriksaan 100% Width (#230:1207 / #230:846)
 */

$docId = (int) ($document['id'] ?? 0);
$docTitle = $document['title'] ?? ($documentType['name'] ?? '-');
$documentTypeName = $documentType['name'] ?? ($document['document_type_name'] ?? '-');
$trackingCode = $document['submission_code'] ?? ($document['tracking_number'] ?? '-');
$createdAt = !empty($document['created_at']) ? date('j M Y', strtotime($document['created_at'])) : '-';
$status = $document['status'] ?? 'checking_staff';

// Status labels & badges
$statusLabels = [
    'draft'              => 'Draf',
    'submitted'          => 'Perlu Diperiksa',
    'checking_staff'     => 'Diperiksa TU',
    'in_verification'    => 'Menunggu Verifikator',
    'verified_by_staff'  => 'Menunggu Verifikator',
    'waiting_signature'  => 'Menunggu Penandatangan',
    'signed_by_kaprodi'  => 'Menunggu Penandatangan',
    'signed'             => 'Selesai & Sah',
    'completed'          => 'Selesai & Sah',
    'rejected'           => 'Ditolak',
    'withdrawn'          => 'Ditarik',
];
$currentStatusLabel = $statusLabels[$status] ?? 'Diperiksa TU';

$studentName = $submitter['name'] ?? '-';
$studentNim = $submitter['nim'] ?? '-';
$studentProdi = $submitter['academic_unit_name'] ?? '-';
$studentClass = $submitter['class'] ?? ($submitter['class_name'] ?? '-');
$studentSubject = !empty($document['subject']) ? $document['subject'] : (!empty($document['title']) ? $document['title'] : '-');
$studentNotes = !empty($document['notes']) ? $document['notes'] : '-';
$rejectionReason = $document['rejection_reason'] ?? '';

// Resolusi berkas dokumen aktif & riwayat versi
$versions = $versions ?? [];
$tuRevisionVersion = null;
foreach ($versions as $v) {
    $vNum = (int) ($v['version_number'] ?? $v['version_no'] ?? 1);
    if (
        in_array($v['uploader_role'] ?? '', ['staff_tu', 'admin', 'master_admin'], true)
        && empty($v['is_final'])
        && ($tuRevisionVersion === null || $vNum > (int) ($tuRevisionVersion['version_number'] ?? $tuRevisionVersion['version_no'] ?? 0))
    ) {
        $tuRevisionVersion = $v;
    }
}
$hasTuRevision = !empty($hasTuRevision) || ($tuRevisionVersion !== null);

$isPartiallySigned = !empty($isPartiallySigned);
$activeVersion = (!$isPartiallySigned && !empty($versions)) ? $versions[0] : null;
$activeVersionNumber = (int) ($activeVersion['version_number'] ?? $activeVersion['version_no'] ?? 1);
$selectedStaffVal = $isPartiallySigned ? 'current' : (string) $activeVersionNumber;
$versionOptions = \App\Models\DocumentVersion::buildVersionSelectorOptions($versions, $isPartiallySigned, $document);
$rawFilePath = !empty($activeVersion['file_path']) ? $activeVersion['file_path'] : ($document['file_path'] ?? '');
$actualFileName = !empty($rawFilePath) ? basename($rawFilePath) : ($docTitle . '.pdf');
$actualFileSize = resolve_document_file_size($document, $activeVersion);
$actualFileSizeFormatted = format_file_size($actualFileSize);
$displayDocFileInfo = $actualFileName . ' · ' . $actualFileSizeFormatted;
$iframePreviewUrl = $pdfUrl ?? base_url('/documents/preview/' . $docId);

$isNeedsReview = in_array($status, ['submitted', 'checking_staff']);
$isCompleted   = in_array($status, ['completed', 'signed']);
$isRejected    = ($status === 'rejected');
$isWithdrawn   = ($status === 'withdrawn');
$isInProgress  = in_array($status, ['in_verification', 'waiting_signature', 'signed_by_kaprodi', 'in_progress', 'verified_by_staff']);
$canStaffHandle = $isNeedsReview;
$isSysLainnya = (($documentType['code'] ?? '') === \App\Models\DocumentType::CODE_LAINNYA);
$hasNomorSuratMarker = !empty($document['has_letter_number_marker']);
?>

<div class="staff-detail-page-container <?= $canStaffHandle ? 'has-sticky-bar' : '' ?>">
    <!-- Header Dokumen & Tombol Kembali Sejajar di Kanan (Figma #230:896 - #230:913) -->
    <div class="staff-detail-header-row">
        <div class="staff-detail-header-left">
            <h1 class="staff-detail-title"><?= e($docTitle) ?></h1>
            <div class="staff-detail-badges">
                <span class="badge-tracking-number font-mono"><?= e($trackingCode) ?></span>
                <span class="dot-separator">•</span>
                <span class="detail-submission-date">Diajukan <?= e($createdAt) ?></span>
                <span class="dot-separator">•</span>
                <span class="badge-status-detail <?= str_replace('_', '-', $status) ?>"><?= e($currentStatusLabel) ?></span>
            </div>
        </div>
        <div class="staff-detail-header-right" style="display: flex; align-items: center; gap: 10px;">
            <a href="<?= base_url('/staff/queue/' . $backTab) ?>" class="btn-staff-back-antrean">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Kembali ke Antrean</span>
            </a>

            <?php if ($isCompleted): ?>
                <a href="<?= base_url('/verification?code=' . urlencode($trackingCode)) ?>" class="btn-staff-header-verify" title="Verifikasi Keaslian Dokumen">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    <span>Verifikasi</span>
                </a>
                <a href="<?= base_url('/documents/download/' . $docId) ?>" class="btn-staff-header-download" title="Unduh Dokumen Sah">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Unduh Dokumen Sah</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($status === 'rejected'): ?>
        <div class="detail-alert-box danger" style="margin-bottom: 24px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <div>
                <strong>Alasan Penolakan Permanen:</strong>
                <p style="margin: 4px 0 0 0;"><?= e($rejectionReason !== '' ? $rejectionReason : '-') ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- ============================================================== -->
    <!-- SECTION 2: CARD PRATINJAU DOKUMEN FULL-WIDTH (Figma #230:914)  -->
    <!-- ============================================================== -->
    <div class="doc-preview-card-full">
        <!-- Baris 1: Label, Nama Berkas & Pill Versi (Figma #230:917 - #230:930) -->
        <div class="doc-preview-top-row">
            <div class="doc-preview-info-box">
                <div class="doc-preview-label-caption">PRATINJAU DOKUMEN</div>
                <div class="doc-preview-filename font-mono">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                    <span id="docPreviewFileInfo"><?= e($displayDocFileInfo) ?></span>
                </div>
            </div>
            <?php if (count($versionOptions) > 1): ?>
            <div class="doc-preview-version-select-wrap">
                <select id="docVersionSelect" class="staff-version-select" onchange="switchDocVersion(this.value)" aria-label="Pilih versi dokumen">
                    <?php foreach ($versionOptions as $opt): ?>
                        <?php $optVal = (string) ($opt['value'] ?? $opt['version_number']); ?>
                        <option value="<?= e($optVal) ?>" <?= $optVal === $selectedStaffVal ? 'selected' : '' ?>>
                            <?= e($opt['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </div>

        <!-- Baris 2: Sub-actions Toolbar (Figma #230:931 - #230:942) -->
        <?php if (!in_array($status, ['signed', 'completed'], true)): ?>
        <?php
            $initialDownloadUrl = base_url('/documents/download/' . $docId);
        ?>
        <div class="doc-preview-sub-actions">
            <div class="doc-preview-action-buttons">
                <a href="<?= e($iframePreviewUrl) ?>" id="btnPreviewOpen" target="_blank" rel="noopener" class="btn-preview-outline-action" title="Buka Pratinjau di Tab Baru">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                        <polyline points="15 3 21 3 21 9"></polyline>
                        <line x1="10" y1="14" x2="21" y2="3"></line>
                    </svg>
                    <span>Buka</span>
                </a>
                <a href="<?= e($initialDownloadUrl) ?>" id="btnPreviewDownload" class="btn-preview-outline-action" title="Unduh Berkas">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Unduh Dokumen</span>
                </a>
                <?php if ($canStaffHandle): ?>
                <button type="button" class="btn-preview-outline-action" onclick="openModal('modal-upload-revision')" title="Unggah Perbaikan">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    <span>Unggah Perbaikan</span>
                </button>
                <?php endif; ?>
            </div>
            <?php if ($canStaffHandle): ?>
            <div class="doc-preview-disclaimer">
                <span>Perbaikan disimpan sebagai versi baru. Berkas asli tetap tersimpan.</span>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Pratinjau Dokumen 1 Halaman Penuh Memakai Iframe (Figma #230:943) -->
        <div class="doc-iframe-container-full" id="docIframeContainer">
            <iframe 
                src="<?= e($iframePreviewUrl) ?>" 
                class="doc-preview-iframe-full" 
                id="docPreviewIframe"
                title="Pratinjau Dokumen <?= e($docTitle) ?>">
            </iframe>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 3: ROW 2-KOLOM METADATA DI BAWAH PRATINJAU (#230:1061) -->
    <!-- ============================================================== -->
    <div class="staff-detail-meta-row">
        <!-- ========================================== -->
        <!-- KOLOM KIRI: Info Pengajuan                 -->
        <!-- ========================================== -->
        <div class="meta-col-left">
            <!-- Card 2: Informasi Pengajuan Dinamis (Figma #230:1098 - #230:1134) -->
            <div class="detail-sidebar-card">
                <div class="card-header-flex" style="margin-bottom: 12px;">
                    <h3 class="card-title">Informasi pengajuan</h3>
                    <svg width="18" height="20" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </div>

                <!-- List Baris Rata Kanan Sesuai Figma #230:1104 - #230:1128 -->
                <?php
                $isDosenApplicant = (($document['applicant_type'] ?? '') === 'dosen') || (($submitter['owner_type'] ?? '') === 'lecturer');
                $isUnitInternalApplicant = (($document['applicant_type'] ?? '') === 'unit_internal');
                $identifierLabel = $isDosenApplicant ? 'NIP' : 'NIM';
                $unitFieldLabel = $isDosenApplicant ? 'Unit Akademik' : 'Program studi';
                ?>
                <div class="detail-info-list-figma">
                    <div class="detail-info-row-figma">
                        <span class="info-row-label">Pemohon</span>
                        <span class="info-row-value"><?= e($studentName) ?></span>
                    </div>
                    <?php if (!$isUnitInternalApplicant): ?>
                    <div class="detail-info-row-figma">
                        <span class="info-row-label"><?= e($identifierLabel) ?></span>
                        <span class="info-row-value font-mono"><?= e($studentNim) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="detail-info-row-figma">
                        <span class="info-row-label"><?= e($unitFieldLabel) ?></span>
                        <span class="info-row-value"><?= e($studentProdi) ?></span>
                    </div>
                    <?php if (!$isDosenApplicant && !$isUnitInternalApplicant): ?>
                    <div class="detail-info-row-figma">
                        <span class="info-row-label">Kelas</span>
                        <span class="info-row-value"><?= e($studentClass) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="detail-info-row-figma">
                        <span class="info-row-label">Jenis dokumen</span>
                        <span class="info-row-value"><?= e($documentTypeName) ?></span>
                    </div>
                    <div class="detail-info-row-figma">
                        <span class="info-row-label">Perihal</span>
                        <span class="info-row-value"><?= e($studentSubject) ?></span>
                    </div>
                    <?php if ($isSysLainnya): ?>
                    <div class="detail-info-row-figma" id="sysLainnyaLetterNumberRow">
                        <span class="info-row-label">Nomor Surat Resmi</span>
                        <span class="info-row-value">
                            <?php if ($hasNomorSuratMarker): ?>
                                <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 9999px; background: #DCFCE7; color: #15803D; font-size: 12px; font-weight: 600;">Aktif</span>
                            <?php else: ?>
                                <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 9999px; background: #F1F5F9; color: #475569; font-size: 12px; font-weight: 600;">Tidak Bernomor Surat</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($isSysLainnya): ?>
                <div id="sysLainnyaLetterNumberStatus" style="margin-top: 12px; padding: 10px 12px; border-radius: 8px; border: 1px solid <?= $hasNomorSuratMarker ? '#86EFAC' : '#CBD5E1' ?>; background: <?= $hasNomorSuratMarker ? '#F0FDF4' : '#F8FAFC' ?>; font-size: 12px; line-height: 1.45; color: #334155;">
                    <?php if ($hasNomorSuratMarker): ?>
                        Penanda <code style="font-family: 'IBM Plex Mono', monospace; font-weight: 600;">{{nomor_surat}}</code> terdeteksi pada berkas PDF aktif. <strong>Nomor Surat Resmi</strong> akan diterbitkan otomatis atas nama <strong>Program Studi</strong> saat dokumen disahkan.
                    <?php else: ?>
                        Penanda <code style="font-family: 'IBM Plex Mono', monospace; font-weight: 600;">{{nomor_surat}}</code> tidak ditemukan pada berkas PDF aktif. Dokumen ini <strong>Tidak Bernomor Surat</strong> resmi saat disahkan.
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Box Catatan dari Pemohon (Figma #230:1129 - #230:1134) -->
                <div class="student-note-callout-figma">
                    <div class="note-callout-header-figma">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <span>Catatan dari pemohon</span>
                    </div>
                    <div class="note-callout-body-figma">
                        "<?= e($studentNotes) ?>"
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- KOLOM KANAN: Alur Dokumen Dinamis (483px)  -->
        <!-- ========================================== -->
        <div class="meta-col-right">
            <!-- Card 3: Alur Dokumen (Figma #230:1135 - #230:1206) -->
            <div class="detail-sidebar-card alur-dokumen-card">
                <div class="card-header-flex">
                    <div>
                        <h3 class="card-title">Alur dokumen</h3>
                        <p class="card-subtitle">Alur verifikasi <?= e($documentTypeName) ?></p>
                    </div>
                    <?php if (!$isCompleted && !$isRejected && !$isWithdrawn): ?>
                    <button type="button" class="btn-ubah-alur-figma" onclick="startForwardFlow(<?= $docId ?>, <?= e(json_encode((string) $trackingCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>, <?= e(json_encode((string) $docTitle, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>, 'change-route')">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="16 3 21 3 21 8"></polyline>
                            <line x1="4" y1="20" x2="21" y2="3"></line>
                            <polyline points="21 16 21 21 16 21"></polyline>
                        </svg>
                        <span>Ubah Alur</span>
                    </button>
                    <?php endif; ?>
                </div>

                <?php if ($isSysLainnya): ?>
                <div id="sysLainnyaProposedFlowBanner" style="margin: 12px 0 4px 0; padding: 10px 12px; border-radius: 8px; background: #E0F2FE; border: 1px solid #BAE6FD; display: flex; align-items: flex-start; gap: 10px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0369A1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; margin-top: 2px;">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                    <div style="font-size: 12.5px; line-height: 1.45; color: #0C4A6E;">
                        <strong style="display: block; margin-bottom: 2px;">Usulan Alur Mahasiswa</strong>
                        <span id="sysLainnyaProposedFlowBannerText">
                        <?php if (empty($document['is_route_customized'])): ?>
                            Rangkaian tahapan awal ini merupakan <strong>Usulan Alur</strong> dari <strong>Mahasiswa</strong> yang perlu diperiksa dan diverifikasi sebelum diteruskan.
                        <?php else: ?>
                            Dokumen berasal dari <strong>Usulan Alur</strong> Mahasiswa dan telah disesuaikan oleh Staff TU.
                        <?php endif; ?>
                        </span>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Timeline Vertikal Dinamis -->
                <div class="detail-route-timeline-figma">
                    <!-- Step 1: Diajukan Pemohon -->
                    <div class="timeline-step-row done">
                        <div class="timeline-step-indicator">
                            <div class="step-circle done">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </div>
                            <div class="step-line active"></div>
                        </div>
                        <div class="timeline-step-info">
                            <div class="step-title">Diajukan</div>
                            <div class="step-subtitle"><?= e($studentName) ?> (Pemohon)</div>
                        </div>
                        <div class="timeline-step-badge done">
                            <span>Selesai</span>
                        </div>
                    </div>

                    <!-- Step 2: Diperiksa TU (hanya jika review_scope prodi/jurusan dan belum ada di $steps) -->
                    <?php
                        $tuScope = (string) ($documentType['review_scope'] ?? ($academicUnit['type'] ?? 'prodi'));
                        $resolvedTuUnitName = ($tuScope === 'prodi' && !empty($submitter['academic_unit_name']) && ($academicUnit['type'] ?? '') === 'jurusan')
                            ? trim((string) $submitter['academic_unit_name'])
                            : trim((string) ($academicUnit['name'] ?? ($submitter['academic_unit_name'] ?? '')));
                        $resolvedTuUnitLabel = $resolvedTuUnitName !== '' && $resolvedTuUnitName !== '-'
                            ? format_staff_tu_unit_label($resolvedTuUnitName, $tuScope)
                            : 'Staff TU';

                        $hasStaffTuInSteps = false;
                        foreach ($steps as $st) {
                            if (($st['role_type'] ?? '') === 'staff_tu') {
                                $hasStaffTuInSteps = true;
                                break;
                            }
                        }
                        $showStaticTuNode = in_array($documentType['review_scope'] ?? 'prodi', ['prodi', 'jurusan'], true) && !$hasStaffTuInSteps;
                    ?>
                    <?php if ($showStaticTuNode): ?>
                    <?php 
                        $hasAnyStepActed = false;
                        foreach ($steps as $stCheck) {
                            if (in_array($stCheck['status'] ?? '', ['approved', 'rejected'], true)) {
                                $hasAnyStepActed = true;
                                break;
                            }
                        }
                        $isTuRejected = $isRejected && !$hasAnyStepActed;
                        $isTuActive = !$isTuRejected && ($status === 'checking_staff' || $status === 'submitted');
                        $isTuDone = !$isTuRejected && !in_array($status, ['submitted', 'checking_staff']);
                        $tuRowClass = $isTuRejected ? 'rejected' : ($isTuDone ? 'done' : ($isTuActive ? 'active' : 'pending'));
                    ?>
                    <div class="timeline-step-row <?= $tuRowClass ?>">
                        <div class="timeline-step-indicator">
                            <div class="step-circle <?= $tuRowClass ?>">
                                <?php if ($isTuRejected): ?>
                                    <svg width="11" height="11" viewBox="0 0 12 12" fill="none"><path d="M1.2 12L0 10.8L4.8 6L0 1.2L1.2 0L6 4.8L10.8 0L12 1.2L7.2 6L12 10.8L10.8 12L6 7.2L1.2 12Z" fill="white"/></svg>
                                <?php elseif ($isTuDone): ?>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                <?php elseif ($isTuActive): ?>
                                    <div class="pulse-inner-dot"></div>
                                <?php endif; ?>
                            </div>
                            <div class="step-line <?= $isTuDone ? 'active' : '' ?>"></div>
                        </div>
                        <div class="timeline-step-info">
                            <div class="step-title">Diperiksa TU</div>
                            <div class="step-subtitle"><?= e($resolvedTuUnitLabel) ?></div>
                        </div>
                        <div class="timeline-step-badge <?= $isTuRejected ? 'rejected' : ($isTuDone ? 'done' : ($isTuActive ? 'active' : 'pending-sign')) ?>">
                            <?php if ($isTuRejected): ?>
                                <span>Ditolak</span>
                            <?php elseif ($isTuActive): ?>
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                <span>Sedang Periksa</span>
                            <?php else: ?>
                                <span><?= $isTuDone ? 'Selesai' : 'Menunggu' ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php endif; ?>

                    <!-- Step 3 & Seterusnya (Dinamis dari $steps) -->
                    <div id="sidebarTimelineDynamicSteps" style="display: contents;">
                    <?php if (!empty($steps)): ?>
                        <?php $hasRejectedStep = false; ?>
                        <?php foreach ($steps as $idx => $s): ?>
                            <?php 
                                $stepStatus = (string) ($s['status'] ?? 'pending');
                                $isStaffTuStep = ($s['role_type'] ?? '') === 'staff_tu';
                                $isStepDone = ($stepStatus === 'approved');
                                $isStepRejected = ($stepStatus === 'rejected');
                                $isStepActive = !$isRejected && !$hasRejectedStep && (
                                    ($isStaffTuStep && in_array($status, ['checking_staff', 'submitted'], true))
                                    || ($status !== 'checking_staff' && ($stepStatus === 'active' || ($status === 'in_verification' && $idx === 0 && !$isStepDone)))
                                );
                                $isStepStopped = !$isStepDone && !$isStepRejected && ($isRejected || $hasRejectedStep || $stepStatus === 'stopped');
                                if ($isStepRejected) {
                                    $hasRejectedStep = true;
                                }

                                if ($isStaffTuStep) {
                                    $actionLabel = 'Periksa';
                                } else {
                                    $actionLabel = ($s['action_type'] === 'verify') ? 'ACC (Persetujuan)' : 'Tanda Tangan';
                                }

                                $roleTitle = $s['role_label'] ?? 'Verifikator';
                                $rawVerifier = trim((string) ($s['verifier_name'] ?? ''));
                                if ($rawVerifier !== '' && $rawVerifier !== '-') {
                                    $actorName = $rawVerifier;
                                } elseif ($isStaffTuStep) {
                                    $actorName = $resolvedTuUnitLabel;
                                } else {
                                    $actorName = 'Menunggu penetapan Dosen';
                                }

                                $rowStateClass = $isStepRejected ? 'rejected' : ($isStepDone ? 'done' : ($isStepActive ? 'active' : ($isStepStopped ? 'stopped' : 'pending')));
                                $badgeClass = $isStepRejected ? 'rejected' : ($isStepDone ? 'done' : ($isStepStopped ? 'stopped' : (($isStaffTuStep && $isStepActive) ? 'active' : 'pending-sign')));
                                $badgeText = $isStepRejected
                                    ? 'Ditolak'
                                    : ($isStepDone ? 'Selesai' : ($isStepStopped ? 'Dihentikan' : (($isStaffTuStep && $isStepActive) ? 'Sedang Periksa' : $actionLabel)));
                            ?>
                            <div class="timeline-step-row <?= $rowStateClass ?>">
                                <div class="timeline-step-indicator">
                                    <div class="step-circle <?= $rowStateClass ?>">
                                        <?php if ($isStepRejected): ?>
                                            <svg width="11" height="11" viewBox="0 0 12 12" fill="none"><path d="M1.2 12L0 10.8L4.8 6L0 1.2L1.2 0L6 4.8L10.8 0L12 1.2L7.2 6L12 10.8L10.8 12L6 7.2L1.2 12Z" fill="white"/></svg>
                                        <?php elseif ($isStepDone): ?>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        <?php elseif ($isStepActive): ?>
                                            <div class="pulse-inner-dot"></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="step-line <?= $isStepDone ? 'active' : '' ?>"></div>
                                </div>
                                <div class="timeline-step-info">
                                    <div class="step-title"><?= e($roleTitle) ?></div>
                                    <div class="step-subtitle"><?= e($actorName) ?></div>
                                </div>
                                <div class="timeline-step-badge <?= $badgeClass ?>">
                                    <?php if (!$isStepRejected && !$isStepDone && !$isStepStopped && $s['action_type'] === 'sign'): ?>
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M12 19l7-7 3 3-7 7-3-3z"></path><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path>
                                        </svg>
                                    <?php endif; ?>
                                    <span><?= e($badgeText) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Belum ada tahapan persetujuan yang ditetapkan -->
                        <div class="timeline-step-row pending">
                            <div class="timeline-step-indicator">
                                <div class="step-circle pending"></div>
                                <div class="step-line"></div>
                            </div>
                            <div class="timeline-step-info">
                                <div class="step-title">Tahapan Persetujuan</div>
                                <div class="step-subtitle">Menunggu penetapan rute persetujuan</div>
                            </div>
                            <div class="timeline-step-badge pending-sign">
                                <span>Menunggu</span>
                            </div>
                        </div>
                    <?php endif; ?>
                    </div>

                    <!-- Step Final: Selesai -->
                    <?php $isFinalDone = ($status === 'signed'); ?>
                    <div class="timeline-step-row <?= $isFinalDone ? 'done' : 'final' ?>">
                        <div class="timeline-step-indicator">
                            <div class="step-circle <?= $isFinalDone ? 'done' : 'final' ?>">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="<?= $isFinalDone ? '#FFFFFF' : '#94A3B8' ?>" stroke-width="<?= $isFinalDone ? '3' : '2' ?>" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </div>
                        </div>
                        <div class="timeline-step-info">
                            <div class="step-title">Selesai</div>
                            <div class="step-subtitle"><?= ($isSysLainnya && !$hasNomorSuratMarker) ? 'Dokumen disahkan & QR verifikasi tersemat (tanpa nomor surat resmi)' : 'Nomor dokumen dibuat otomatis & QR tersemat' ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- SECTION 4: STICKY BOTTOM BAR KEPUTUSAN PEMERIKSAAN (100% WIDTH) -->
<!-- HANYA DITAMPILKAN PADA DOKUMEN STATUS PERLU DIPERIKSA (Figma #230:1207) -->
<!-- ============================================================== -->
<?php if ($canStaffHandle): ?>
    <div class="staff-decision-bar-sticky">
        <div class="decision-card-label">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <span>Keputusan pemeriksaan</span>
        </div>
        <div class="decision-card-actions">
            <button type="button" class="btn-decision-reject-figma" onclick="openRejectModal()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
                <span>Tolak Dokumen</span>
            </button>
            <?php
                $firstNextStepLabel = '';
                foreach ($steps as $st) {
                    if (($st['role_type'] ?? '') !== 'staff_tu' && (int) ($st['step_order'] ?? 0) !== 0) {
                        $firstNextStepLabel = trim((string) ($st['role_label'] ?? ''));
                        break;
                    }
                }
                $forwardBtnLabel = $firstNextStepLabel !== '' ? ('Teruskan ke ' . $firstNextStepLabel) : 'Teruskan Dokumen';
            ?>
            <button type="button" class="btn-decision-forward-figma" id="btnDecisionForward" onclick="startForwardFlow(<?= $docId ?>, <?= e(json_encode((string) $trackingCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>, <?= e(json_encode((string) $docTitle, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>, 'forward')" title="Teruskan dokumen ke verifikator berikutnya">
                <span><?= e($forwardBtnLabel) ?></span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </button>
        </div>
    </div>
<?php endif; ?>

<!-- Include Modals Sesuai Alur Figma -->
<?php 
    include __DIR__ . '/modals/forward-modal.php';
    include __DIR__ . '/modals/reject-modal.php';
    include __DIR__ . '/modals/change-route-modal.php';
    include __DIR__ . '/modals/upload-revision-modal.php'; 
?>

<!-- Detail Page Script -->
<?php
    $versionPreviewMap = \App\Models\DocumentVersion::buildVersionPreviewMap(
        $versionOptions,
        $document,
        static fn(bool $isPartial, int $vNo): string => $isPartial
            ? base_url('/documents/preview/' . $docId)
            : base_url('/documents/preview/' . $docId . '?v=' . $vNo),
        static fn(bool $isPartial, int $vNo): string => $isPartial
            ? base_url('/documents/download/' . $docId)
            : base_url('/documents/download/' . $docId . '?v=' . $vNo),
        $actualFileName,
        $actualFileSizeFormatted
    );
    $tuLatestVerNum = $tuRevisionVersion ? (int) ($tuRevisionVersion['version_number'] ?? $tuRevisionVersion['version_no'] ?? 2) : 2;
?>
<script>
    const docVersionPreviewMap = <?= json_encode($versionPreviewMap, JSON_UNESCAPED_SLASHES) ?>;

    function switchDocVersion(ver) {
        const key = String(ver);
        const selectEl = document.getElementById('docVersionSelect');
        if (selectEl && String(selectEl.value) !== key) {
            selectEl.value = key;
        }
        const meta = docVersionPreviewMap[key];
        if (meta) {
            const iframe = document.getElementById('docPreviewIframe');
            if (iframe && meta.url) {
                iframe.src = meta.url;
            }
            const openBtn = document.getElementById('btnPreviewOpen');
            if (openBtn && meta.url) {
                openBtn.href = meta.url;
            }
            const downloadBtn = document.getElementById('btnPreviewDownload');
            if (downloadBtn && meta.download_url) {
                downloadBtn.href = meta.download_url;
            }
            const infoEl = document.getElementById('docPreviewFileInfo');
            if (infoEl && meta.info) {
                infoEl.textContent = meta.info;
            }
        }
    }

    let currentForwardValidationError = '';

    /**
     * Penyelarasan domain model GLOSSARY.md: Kriteria Kelayakan Berkas Awal
     * Gateway kontrol tombol kirim di dalam Modal Teruskan (#btnSubmitForward)
     */
    function updateEligibilityCriteriaCount() {
        const c1 = document.getElementById('chk1')?.checked;
        const c2 = document.getElementById('chk2')?.checked;
        const c3 = document.getElementById('chk3')?.checked;
        const count = [c1, c2, c3].filter(Boolean).length;
        const badge = document.getElementById('checklistBadge');
        if (badge) {
            badge.textContent = `${count}/3 Terpenuhi`;
            if (count === 3) {
                badge.style.background = 'rgba(16, 185, 129, 0.12)';
                badge.style.color = '#059669';
            } else {
                badge.style.background = '#FEF3C7';
                badge.style.color = '#D97706';
            }
        }

        const submitBtn = document.getElementById('btnSubmitForward');
        if (submitBtn) {
            const canSubmit = (count === 3) && (currentForwardValidationError === '');
            if (canSubmit) {
                submitBtn.disabled = false;
                submitBtn.removeAttribute('disabled');
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
                submitBtn.style.pointerEvents = 'auto';
                submitBtn.title = 'Teruskan dokumen ke verifikator berikutnya';
            } else {
                submitBtn.disabled = true;
                submitBtn.setAttribute('disabled', 'disabled');
                submitBtn.style.opacity = '0.5';
                submitBtn.style.cursor = 'not-allowed';
                submitBtn.style.pointerEvents = 'none';
                submitBtn.title = currentForwardValidationError !== ''
                    ? currentForwardValidationError
                    : 'Lengkapi seluruh kriteria kelayakan berkas awal (3/3) sebelum meneruskan';
            }
        }

        // Sinkronisasi catatan pemeriksa (opsional) ke hidden input modal teruskan
        syncInspectorNoteToForwardModal();
    }

    function syncInspectorNoteToForwardModal() {
        const inspectorEl = document.getElementById('inspectorNotes');
        const noteVal = inspectorEl ? inspectorEl.value.trim() : '';
        const forwardNoteInput = document.getElementById('forwardNoteInput');
        const forwardDecisionNoteInput = document.getElementById('forwardDecisionNoteInput');
        if (forwardNoteInput) forwardNoteInput.value = noteVal;
        if (forwardDecisionNoteInput) forwardDecisionNoteInput.value = noteVal;
    }

    // Alias kompatibilitas pengujian dan pemanggilan yang sudah ada
    function updateChecklistCount() {
        updateEligibilityCriteriaCount();
    }

    function resetStaffRevisionDropzone() {
        const fileInput = document.getElementById('revisionFileInput');
        const fileNameElem = document.getElementById('revisionFileName');
        const fileMetaElem = document.getElementById('revisionFileMeta');
        const submitBtn = document.getElementById('btnSubmitStaffRevision');
        if (fileInput) fileInput.value = '';
        if (fileNameElem) fileNameElem.textContent = 'Pilih berkas atau seret ke sini';
        if (fileMetaElem) fileMetaElem.textContent = 'Format didukung: PDF (Maksimal 10MB)';
        if (submitBtn) submitBtn.disabled = true;
    }

    function applyStaffRevisionFile(files) {
        if (!files || files.length === 0) {
            resetStaffRevisionDropzone();
            return;
        }
        const file = files[0];
        if (!file.name.toLowerCase().endsWith('.pdf')) {
            alert('Format berkas harus PDF.');
            resetStaffRevisionDropzone();
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            alert('Ukuran berkas maksimal 10 MB.');
            resetStaffRevisionDropzone();
            return;
        }
        const fileNameElem = document.getElementById('revisionFileName');
        const fileMetaElem = document.getElementById('revisionFileMeta');
        const submitBtn = document.getElementById('btnSubmitStaffRevision');
        if (fileNameElem) fileNameElem.textContent = file.name;
        if (fileMetaElem) {
            const sizeMb = file.size / (1024 * 1024);
            fileMetaElem.textContent = (sizeMb < 0.1 ? Math.max(1, Math.round(file.size / 1024)) + ' KB' : sizeMb.toFixed(1) + ' MB') + ' · Siap diunggah';
        }
        if (submitBtn) submitBtn.disabled = false;
    }

    function handleRevisionFileSelected(input) {
        applyStaffRevisionFile(input?.files);
    }

    function handleStaffRevisionDragOver(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('staffRevisionDropzone')?.classList.add('dragover');
    }

    function handleStaffRevisionDragLeave(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('staffRevisionDropzone')?.classList.remove('dragover');
    }

    function handleStaffRevisionDrop(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('staffRevisionDropzone')?.classList.remove('dragover');
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            const fileInput = document.getElementById('revisionFileInput');
            if (fileInput) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(e.dataTransfer.files[0]);
                    fileInput.files = dt.files;
                } catch (_) {
                    fileInput.files = e.dataTransfer.files;
                }
            }
            applyStaffRevisionFile(e.dataTransfer.files);
        }
    }

    // Modal Helpers (Mendukung SignetModal global & direct fallback)
    function openModal(modalId) {
        if (window.SignetModal && typeof window.SignetModal.open === 'function') {
            window.SignetModal.open(modalId);
        } else {
            const m = document.getElementById(modalId);
            if (m) {
                m.style.display = 'flex';
                m.classList.add('active');
                document.body.classList.add('modal-open');
            }
        }
    }

    function closeModal(modalId) {
        if (window.SignetModal && typeof window.SignetModal.close === 'function') {
            window.SignetModal.close(modalId);
        } else {
            const m = document.getElementById(modalId);
            if (m) {
                m.style.display = 'none';
                m.classList.remove('active');
                if (!document.querySelector('.modal-overlay.active, .staff-modal-backdrop.active')) {
                    document.body.classList.remove('modal-open');
                }
            }
        }
    }

    // ========================================================
    // SignetFlowBuilder: Dynamic Route Management (Figma Frame 517 & 521)
    // ========================================================
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    const initialStepsData = <?= json_encode($steps ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const defaultStepsData = <?= json_encode($defaultSteps ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const lecturersData = <?= json_encode($lecturersList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const positionsData = <?= json_encode($positionsList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const pdfSignatureMarkersData = <?= json_encode($pdfSignatureMarkers ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const hiddenPdfSignatureMarkersData = <?= json_encode($hiddenPdfSignatureMarkers ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const hasScannedPdfFileData = <?= !empty($hasScannedPdfFile) ? 'true' : 'false' ?>;
    const isSysLainnyaData = <?= $isSysLainnya ? 'true' : 'false' ?>;
    const canStaffHandleDocument = <?= $canStaffHandle ? 'true' : 'false' ?>;
    const documentAcademicUnitId = <?= (int) ($document['applicant_academic_unit_id'] ?? ($submitter['academic_unit_id'] ?? 0)) ?>;
    const staffUnitFallbackName = <?= json_encode(
        trim((string) ($academicUnit['name'] ?? '')) !== ''
            ? ('Staff TU ' . trim((string) ($academicUnit['name'] ?? '')))
            : (trim((string) ($submitter['academic_unit_name'] ?? '')) !== '' ? ('Staff TU ' . trim((string) ($submitter['academic_unit_name'] ?? ''))) : 'Staff TU'),
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;
    const initialStaffTuStep = Array.isArray(initialStepsData)
        ? (initialStepsData.find(s => (s.role_type || '') === 'staff_tu' || Number(s.step_order) === 0) || null)
        : null;

    class FlowBuilder {
        constructor() {
            this.steps = [];
            this.isSysLainnya = Boolean(typeof isSysLainnyaData !== 'undefined' && isSysLainnyaData);
            this.positions = positionsData || [];
            this.defaultSteps = defaultStepsData && defaultStepsData.length > 0 ? JSON.parse(JSON.stringify(defaultStepsData)) : [];
            this.lecturers = lecturersData || [];
            this.pdfSignatureMarkers = Array.isArray(pdfSignatureMarkersData) ? pdfSignatureMarkersData : [];
            this.hiddenPdfSignatureMarkers = Array.isArray(hiddenPdfSignatureMarkersData) ? hiddenPdfSignatureMarkersData : [];
            this.hasScannedPdfFile = Boolean(hasScannedPdfFileData);
            this.container = document.getElementById('dynamicStepsContainer');
            this.serializedInput = document.getElementById('serializedStepsInput');
            this.statusBanner = document.getElementById('flowStatusBanner');
            this.statusText = document.getElementById('flowStatusText');
            this.statusIcon = document.getElementById('flowStatusIcon');
            this.warningBanner = document.getElementById('flowAlertWarning');
            this.reasonInput = document.getElementById('route_change_reason');
            this.submitBtn = document.getElementById('btnSubmitChangeRoute');

            this.loadFromServerSteps(initialStepsData);
        }

        isFunctionalLabel(label) {
            const normalized = String(label || '').trim().toLowerCase();
            return normalized === 'dosen' || normalized.startsWith('dosen ');
        }

        getPositionKey(pos) {
            if (!pos) return '';
            if (pos.position_id) {
                return `pos:${pos.position_id}`;
            }
            return `func:${(pos.name || '').toLowerCase()}`;
        }

        findPositionForStep(step, options = {}) {
            if (!step) return null;
            const preferDocumentUnit = Boolean(options && options.preferDocumentUnit);
            const rawLabel = String(step.role_label || '').trim();
            const labelMatch = rawLabel.match(/^(.+?)\s*\(([^)]+)\)\s*$/);
            const baseLabel = (labelMatch ? labelMatch[1] : rawLabel).trim().toLowerCase();
            const labelUnitCode = labelMatch ? labelMatch[2].trim().toLowerCase() : '';
            const verifierId = step.verifier_id ? parseInt(step.verifier_id, 10) : null;
            const stepUnitId = step.academic_unit_id ? parseInt(step.academic_unit_id, 10) : 0;

            if (this.isFunctionalLabel(baseLabel)) {
                const funcPos = this.positions.find(p => Boolean(p.is_functional));
                if (funcPos) return funcPos;
            }

            if (preferDocumentUnit && documentAcademicUnitId > 0) {
                const byDocUnit = this.positions.find(p =>
                    !p.is_functional
                    && Number(p.academic_unit_id) === documentAcademicUnitId
                    && (p.name || '').toLowerCase() === baseLabel
                );
                if (byDocUnit) return byDocUnit;
            }

            if (step.position_id) {
                const byId = this.positions.find(p => Number(p.position_id) === Number(step.position_id));
                if (byId) return byId;
            }
            if (stepUnitId > 0) {
                const byUnitAndName = this.positions.find(p =>
                    !p.is_functional
                    && Number(p.academic_unit_id) === stepUnitId
                    && (p.name || '').toLowerCase() === baseLabel
                );
                if (byUnitAndName) return byUnitAndName;
            }
            if (labelUnitCode) {
                const byCodeAndName = this.positions.find(p =>
                    !p.is_functional
                    && (p.unit_code || '').toLowerCase() === labelUnitCode
                    && (p.name || '').toLowerCase() === baseLabel
                );
                if (byCodeAndName) return byCodeAndName;
            }
            if (verifierId) {
                const byVerifierAndName = this.positions.find(p =>
                    !p.is_functional
                    && Number(p.verifier_id) === verifierId
                    && (p.name || '').toLowerCase() === baseLabel
                );
                if (byVerifierAndName) return byVerifierAndName;
            }
            const nameMatches = this.positions.filter(p => (p.name || '').toLowerCase() === baseLabel);
            if (nameMatches.length > 0) {
                if (documentAcademicUnitId > 0) {
                    const preferred = nameMatches.find(p => Number(p.academic_unit_id) === documentAcademicUnitId);
                    if (preferred) return preferred;
                }
                return nameMatches[0];
            }
            return null;
        }

        formatPositionRoleLabel(pos) {
            if (!pos) return 'Verifikator';
            const sameNameCount = this.positions.filter(p => !p.is_functional && (p.name || '').toLowerCase() === (pos.name || '').toLowerCase()).length;
            if (!pos.is_functional && sameNameCount > 1 && pos.unit_code) {
                return `${pos.name} (${pos.unit_code})`;
            }
            return pos.name;
        }

        resolveStepData(s, idx = 0) {
            const roleLabel = s.role_label || 'Verifikator';
            const matchedPos = this.findPositionForStep(s);
            const rawStatus = s.raw_status || s.status || 'pending';
            const isLocked = rawStatus === 'approved' || Boolean(s.is_locked);
            let verifierId = s.verifier_id;
            let verifierName = s.verifier_name || '';

            if (matchedPos && !matchedPos.is_functional && !isLocked) {
                // Posisi struktural: otomatis mengunci ke Dosen definitif pada posisi/unit tersebut
                verifierId = matchedPos.verifier_id || verifierId;
                verifierName = matchedPos.verifier_name || verifierName;
            } else if (!verifierId && !isLocked && this.lecturers.length > 0) {
                verifierId = parseInt(this.lecturers[0].user_id, 10);
                verifierName = this.lecturers[0].name;
            }

            return {
                id: s.id ? parseInt(s.id, 10) : null,
                role_label: roleLabel,
                position_id: matchedPos && matchedPos.position_id ? parseInt(matchedPos.position_id, 10) : (s.position_id ? parseInt(s.position_id, 10) : null),
                academic_unit_id: matchedPos && matchedPos.academic_unit_id ? parseInt(matchedPos.academic_unit_id, 10) : (s.academic_unit_id ? parseInt(s.academic_unit_id, 10) : null),
                action_type: s.action_type || (idx === 0 ? 'verify' : 'sign'),
                signature_marker: (s.action_type || (idx === 0 ? 'verify' : 'sign')) === 'sign' ? (s.signature_marker || null) : null,
                verifier_id: verifierId ? parseInt(verifierId, 10) : null,
                verifier_name: verifierName,
                status: rawStatus,
                is_locked: isLocked,
                is_modified: false
            };
        }

        loadFromServerSteps(rawSteps) {
            // Inisialisasi data langkah awal (kecualikan langkah Staff TU karena sudah terkunci sebagai Langkah 1 di modal)
            const editableInitialSteps = Array.isArray(rawSteps)
                ? rawSteps.filter(s => (s.role_type || '') !== 'staff_tu' && Number(s.step_order) !== 0)
                : [];
            if (editableInitialSteps.length > 0) {
                this.steps = JSON.parse(JSON.stringify(editableInitialSteps)).map((s, idx) => this.resolveStepData(s, idx));
            } else if (this.defaultSteps.length > 0) {
                this.steps = JSON.parse(JSON.stringify(this.defaultSteps)).map((s, idx) => this.resolveStepData(s, idx));
            } else {
                const fallbackMarker = (this.hasScannedPdfFile && this.pdfSignatureMarkers.length > 0)
                    ? this.pdfSignatureMarkers[0]
                    : '{{ttd_1}}';
                const structuralPositions = this.positions.filter(p => !p.is_functional && p.verifier_id);
                const preferredDocPos = structuralPositions.find(p => Number(p.academic_unit_id) === documentAcademicUnitId);
                const otherStructural = structuralPositions.find(p => p !== preferredDocPos);
                const defaultPos1 = preferredDocPos || structuralPositions[0] || this.positions[0] || { name: 'Kaprodi', position_id: null, academic_unit_id: null, verifier_id: null, verifier_name: '' };
                const defaultPos2 = otherStructural || (structuralPositions[1] && structuralPositions[1] !== defaultPos1 ? structuralPositions[1] : null);
                if (defaultPos2) {
                    this.steps = [
                        { role_label: this.formatPositionRoleLabel(defaultPos1), position_id: defaultPos1.position_id || null, academic_unit_id: defaultPos1.academic_unit_id || null, action_type: 'verify', signature_marker: null, verifier_id: defaultPos1.verifier_id, verifier_name: defaultPos1.verifier_name, status: 'pending', is_locked: false, is_modified: false },
                        { role_label: this.formatPositionRoleLabel(defaultPos2), position_id: defaultPos2.position_id || null, academic_unit_id: defaultPos2.academic_unit_id || null, action_type: 'sign', signature_marker: fallbackMarker, verifier_id: defaultPos2.verifier_id, verifier_name: defaultPos2.verifier_name, status: 'pending', is_locked: false, is_modified: false }
                    ];
                } else {
                    const singlePos = defaultPos1;
                    const singleVerifierId = singlePos.is_functional
                        ? (this.lecturers[0] ? parseInt(this.lecturers[0].user_id, 10) : null)
                        : (singlePos.verifier_id || null);
                    const singleVerifierName = singlePos.is_functional
                        ? (this.lecturers[0] ? this.lecturers[0].name : '')
                        : (singlePos.verifier_name || '');
                    this.steps = [
                        { role_label: this.formatPositionRoleLabel(singlePos), position_id: singlePos.position_id || null, academic_unit_id: singlePos.academic_unit_id || null, action_type: 'sign', signature_marker: fallbackMarker, verifier_id: singleVerifierId, verifier_name: singleVerifierName, status: 'pending', is_locked: false, is_modified: false }
                    ];
                }
            }
            this.syncSignatureMarkers();
        }

        getLockedOrHiddenMarkersSet() {
            const blocked = new Set((this.hiddenPdfSignatureMarkers || []).map(m => String(m || '').trim()).filter(Boolean));
            this.steps.forEach(s => {
                if (s && s.is_locked && s.action_type === 'sign' && s.signature_marker) {
                    blocked.add(String(s.signature_marker).trim());
                }
            });
            return blocked;
        }

        getAvailableSignatureMarkers() {
            const blocked = this.getLockedOrHiddenMarkersSet();
            const slots = [];
            const pushUnique = (token) => {
                const t = String(token || '').trim();
                if (t && !blocked.has(t) && !slots.includes(t)) {
                    slots.push(t);
                }
            };
            this.pdfSignatureMarkers.forEach(pushUnique);
            if (!this.hasScannedPdfFile) {
                const signCount = Math.max(this.steps.filter(s => s && s.action_type === 'sign').length, 1);
                for (let i = 1; i <= signCount + blocked.size; i++) {
                    pushUnique(`{{ttd_${i}}}`);
                }
            }
            this.steps.forEach(s => {
                if (s && !s.is_locked && s.action_type === 'sign' && s.signature_marker) {
                    pushUnique(s.signature_marker);
                }
            });
            return slots;
        }

        syncSignatureMarkers() {
            const used = this.getLockedOrHiddenMarkersSet();
            this.steps.forEach(s => {
                if (!s) return;
                if (s.action_type !== 'sign') {
                    s.signature_marker = null;
                    return;
                }
            });

            this.steps.forEach(s => {
                if (!s || s.is_locked || s.action_type !== 'sign') return;
                const current = String(s.signature_marker || '').trim();
                const existsInScannedPdf = !this.hasScannedPdfFile
                    || this.pdfSignatureMarkers.length === 0
                    || this.pdfSignatureMarkers.includes(current);
                if (current && !used.has(current) && existsInScannedPdf) {
                    s.signature_marker = current;
                    used.add(current);
                } else {
                    s.signature_marker = null;
                }
            });

            let nextIndex = 1;
            this.steps.forEach(s => {
                if (!s || s.is_locked || s.action_type !== 'sign' || s.signature_marker) return;
                const availablePdfSlot = this.pdfSignatureMarkers.find(m => !used.has(m));
                if (availablePdfSlot) {
                    s.signature_marker = availablePdfSlot;
                    used.add(availablePdfSlot);
                    return;
                }
                while (used.has(`{{ttd_${nextIndex}}}`)) {
                    nextIndex++;
                }
                s.signature_marker = `{{ttd_${nextIndex}}}`;
                used.add(s.signature_marker);
                nextIndex++;
            });
        }

        init() {
            if (this.reasonInput && !this.reasonInput.dataset.boundValidation) {
                this.reasonInput.dataset.boundValidation = '1';
                this.reasonInput.addEventListener('input', () => this.updateValidation());
                this.reasonInput.addEventListener('change', () => this.updateValidation());
            }
            this.render();
            this.updateValidation();
        }

        isFunctionalStep(step) {
            const matchedPos = this.findPositionForStep(step);
            if (matchedPos) {
                return Boolean(matchedPos.is_functional);
            }
            return this.isFunctionalLabel(step?.role_label);
        }

        render() {
            if (!this.container) return;
            this.container.innerHTML = '';

            const firstEditableIndex = this.steps.findIndex(s => !s.is_locked);

            this.steps.forEach((step, index) => {
                const stepNum = index + 2; // Step 1 adalah Staff TU
                const isSign = step.action_type === 'sign';
                const isLocked = Boolean(step.is_locked);

                const card = document.createElement('div');
                card.className = 'flow-step-card-517';
                card.style.cssText = `
                    background: ${isLocked ? '#F1F5F9' : '#FFFFFF'}; 
                    border: 1px solid ${isLocked ? '#CBD5E1' : '#DDE3EC'}; 
                    ${!isLocked && isSign ? 'border-left: 4px solid #FFCC00;' : ''} 
                    border-radius: 4px; 
                    padding: 12px 16px; 
                    display: flex; 
                    align-items: center; 
                    justify-content: space-between; 
                    gap: 12px;
                    flex-wrap: wrap;
                    box-sizing: border-box;
                    width: 100%;
                    box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.03);
                `;

                if (isLocked) {
                    const lockedActionLabel = isSign ? 'Tanda Tangan' : 'ACC';
                    const lockedActor = step.verifier_name ? ` — ${step.verifier_name}` : '';
                    const lockedSlot = isSign && step.signature_marker ? ` · Slot ${step.signature_marker}` : '';
                    card.innerHTML = `
                        <div style="display: flex; align-items: center; gap: 12px; flex: 1;">
                            <div style="width: 28px; height: 28px; border-radius: 9999px; background: #10B981; color: #FFFFFF; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                ${stepNum}
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 2px; flex: 1;">
                                <div style="font-size: 13px; font-weight: 600; color: #1E293B;">${escapeHtml(step.role_label)}${escapeHtml(lockedActor)}</div>
                                <div style="font-size: 12px; color: #64748B;">${escapeHtml(lockedActionLabel)}${escapeHtml(lockedSlot)} · Sudah disetujui (terkunci)</div>
                            </div>
                        </div>
                        <div style="padding: 2px 8px; background: #DCFCE7; border: 1px solid #86EFAC; border-radius: 4px; font-size: 11px; color: #15803D; font-weight: 600; flex-shrink: 0;">
                            Selesai
                        </div>
                    `;
                    this.container.appendChild(card);
                    if (index < this.steps.length - 1) {
                        const conn = document.createElement('div');
                        conn.className = 'flow-step-connector-517';
                        conn.style.cssText = 'padding-left: 60px; height: 16px; display: flex; align-items: center;';
                        conn.innerHTML = '<div style="width: 1px; height: 100%; background: #CBD5E1;"></div>';
                        this.container.appendChild(conn);
                    }
                    return;
                }

                // Options untuk Posisi dari data database dengan kunci unik position_id
                let roleOptionsHtml = '';
                const matchedPos = this.findPositionForStep(step);
                const matchedKey = matchedPos ? this.getPositionKey(matchedPos) : '';
                this.positions.forEach(pos => {
                    const posKey = this.getPositionKey(pos);
                    const selected = matchedKey !== '' && posKey === matchedKey;
                    const unitSuffix = pos.unit_type === 'prodi' && pos.unit_code ? ` (${pos.unit_code})` : '';
                    roleOptionsHtml += `<option value="${escapeHtml(posKey)}" data-position-id="${pos.position_id || ''}" data-unit-id="${pos.academic_unit_id || ''}" data-functional="${pos.is_functional ? '1' : '0'}" ${selected ? 'selected' : ''}>${escapeHtml(pos.name)}${unitSuffix}</option>`;
                });

                if (!matchedPos && step.role_label) {
                    roleOptionsHtml += `<option value="custom:${escapeHtml(step.role_label)}" data-functional="0" selected>${escapeHtml(step.role_label)}</option>`;
                }

                const isFunctional = this.isFunctionalStep(step);

                // Sisi Verifikator / Penandatangan:
                let verifierControlHtml = '';
                if (isFunctional) {
                    // Peran fungsional: Pilihan bebas dari daftar dosen aktif dalam Jurusan induk
                    let lecturerOptionsHtml = '<option value="">-- Pilih Dosen Aktif --</option>';
                    this.lecturers.forEach(l => {
                        const lUserId = parseInt(l.user_id, 10);
                        const isLecSelected = (parseInt(step.verifier_id, 10) === lUserId);
                        lecturerOptionsHtml += `<option value="${lUserId}" ${isLecSelected ? 'selected' : ''}>${escapeHtml(l.name)}</option>`;
                    });

                    verifierControlHtml = `
                        <div style="display: flex; flex-direction: column; gap: 4px; flex: 1.2; min-width: 170px;">
                            <label style="font-size: 12px; color: #64748B; margin: 0; display: flex; align-items: center; gap: 4px;">
                                <span>Pilih Dosen</span>
                                <span style="font-size: 10px; background: #E0F2FE; color: #0369A1; padding: 1px 5px; border-radius: 4px; font-weight: 600;">Bebas</span>
                            </label>
                            <div style="position: relative;">
                                <select class="staff-flow-select" onchange="window.signetFlowBuilder.onVerifierChange(${index}, this.value, this.options[this.selectedIndex].text)" style="width: 100%; box-sizing: border-box; padding: 6px 28px 6px 10px; background: #FFFFFF; border: 1px solid #0C7D9E; border-radius: 4px; font-size: 13px; color: #1E293B; outline: none; appearance: none; cursor: pointer;">
                                    ${lecturerOptionsHtml}
                                </select>
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); pointer-events: none;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </div>
                        </div>
                    `;
                }

                const canMoveUp = index > firstEditableIndex;
                const canMoveDown = index < this.steps.length - 1;
                const availableSlots = isSign ? this.getAvailableSignatureMarkers() : [];
                let slotControlHtml = '';
                if (isSign) {
                    let slotOptionsHtml = '';
                    availableSlots.forEach(slot => {
                        const isSlotSelected = (step.signature_marker || '') === slot;
                        const isMissingInPdf = this.hasScannedPdfFile && !this.pdfSignatureMarkers.includes(slot);
                        const slotLabel = isMissingInPdf ? `${slot} (tidak ada di PDF)` : slot;
                        slotOptionsHtml += `<option value="${escapeHtml(slot)}" ${isSlotSelected ? 'selected' : ''}>${escapeHtml(slotLabel)}</option>`;
                    });
                    slotControlHtml = `
                        <div style="display: flex; flex-direction: column; gap: 4px; min-width: 108px;">
                            <label style="font-size: 12px; color: #64748B; margin: 0;">Slot TTD</label>
                            <div style="position: relative;">
                                <select class="staff-flow-select flow-signature-marker-select" onchange="window.signetFlowBuilder.onSignatureMarkerChange(${index}, this.value)" style="width: 100%; box-sizing: border-box; padding: 6px 26px 6px 10px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; font-family: 'IBM Plex Mono', monospace; font-size: 12px; font-weight: 600; color: #0C4A6E; outline: none; appearance: none; cursor: pointer;">
                                    ${slotOptionsHtml}
                                </select>
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); pointer-events: none;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </div>
                        </div>
                    `;
                }

                card.innerHTML = `
                    <div class="flow-step-left-517" style="display: flex; align-items: center; gap: 12px; flex: 1; min-width: 0; flex-wrap: wrap;">
                        <!-- Drag Handle -->
                        <div style="color: #94A3B8; line-height: 1; display: flex; align-items: center; flex-shrink: 0;">
                            <svg width="10" height="15" viewBox="0 0 10 16" fill="currentColor">
                                <circle cx="3" cy="3" r="1.5"></circle>
                                <circle cx="7" cy="3" r="1.5"></circle>
                                <circle cx="3" cy="8" r="1.5"></circle>
                                <circle cx="7" cy="8" r="1.5"></circle>
                                <circle cx="3" cy="13" r="1.5"></circle>
                                <circle cx="7" cy="13" r="1.5"></circle>
                            </svg>
                        </div>

                        <!-- Number Badge Circle -->
                        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; color: #FFFFFF; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            ${stepNum}
                        </div>

                        <!-- Inputs: Posisi, Verifikator, & Aksi -->
                        <div class="flow-step-inputs-517" style="display: flex; align-items: center; gap: 10px; flex: 1; min-width: 0; flex-wrap: wrap;">
                            <!-- Posisi -->
                            <div style="display: flex; flex-direction: column; gap: 4px; min-width: 130px;">
                                <label style="font-size: 12px; color: #64748B; margin: 0;">Posisi</label>
                                <div style="position: relative;">
                                    <select class="staff-flow-select" onchange="window.signetFlowBuilder.onRoleChange(${index}, this.value)" style="width: 100%; box-sizing: border-box; padding: 6px 26px 6px 10px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; font-size: 13px; color: #1E293B; outline: none; appearance: none; cursor: pointer;">
                                        ${roleOptionsHtml}
                                    </select>
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); pointer-events: none;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                </div>
                            </div>

                            <!-- Verifikator / Penandatangan Dinamis -->
                            ${verifierControlHtml}

                            <!-- Aksi -->
                            <div style="display: flex; flex-direction: column; gap: 4px; min-width: 110px;">
                                <label style="font-size: 12px; color: #64748B; margin: 0;">Aksi</label>
                                <div style="position: relative;">
                                    <select class="staff-flow-select" onchange="window.signetFlowBuilder.onActionChange(${index}, this.value)" style="width: 100%; box-sizing: border-box; padding: 6px 26px 6px 28px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; font-size: 13px; color: #1E293B; font-weight: 500; outline: none; appearance: none; cursor: pointer;">
                                        <option value="verify" ${!isSign ? 'selected' : ''}>ACC</option>
                                        <option value="sign" ${isSign ? 'selected' : ''}>Tanda Tangan</option>
                                    </select>
                                    ${!isSign ? `
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="position: absolute; left: 8px; top: 50%; transform: translateY(-50%); pointer-events: none;">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="9 12 11 14 15 10"></polyline>
                                        </svg>
                                    ` : `
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position: absolute; left: 8px; top: 50%; transform: translateY(-50%); pointer-events: none;">
                                            <path d="M12 19l7-7 3 3-7 7-3-3z"></path>
                                            <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path>
                                        </svg>
                                    `}
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); pointer-events: none;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                </div>
                            </div>

                            <!-- Slot signature_marker (hanya untuk Tanda Tangan) -->
                            ${slotControlHtml}

                            <!-- Badge Diubah -->
                            <div class="flow-step-badge-517" style="padding: 2px 7px; background: #CCFBF1; border: 1px solid #99F6E4; border-radius: 4px; font-size: 11px; color: #0F766E; margin-top: 18px; flex-shrink: 0;">
                                ${step.is_modified ? 'Diubah' : 'Aktif'}
                            </div>
                        </div>
                    </div>

                    <!-- Right: Action Buttons (Up, Down, Delete) -->
                    <div class="flow-step-actions-517" style="display: flex; align-items: center; gap: 4px; flex-shrink: 0; margin-top: 18px;">
                        <button type="button" title="Pindah ke Atas" onclick="window.signetFlowBuilder.moveUp(${index})" ${!canMoveUp ? 'disabled' : ''} class="btn-step-move-up" style="width: 28px; height: 28px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; color: #64748B; padding: 0; ${!canMoveUp ? 'opacity: 0.35; cursor: not-allowed;' : 'cursor: pointer;'}">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"></polyline></svg>
                        </button>
                        <button type="button" title="Pindah ke Bawah" onclick="window.signetFlowBuilder.moveDown(${index})" ${!canMoveDown ? 'disabled' : ''} class="btn-step-move-down" style="width: 28px; height: 28px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; color: #64748B; padding: 0; ${!canMoveDown ? 'opacity: 0.35; cursor: not-allowed;' : 'cursor: pointer;'}">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <button type="button" title="Hapus Langkah" onclick="window.signetFlowBuilder.removeStep(${index})" class="btn-step-delete" style="width: 28px; height: 28px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; color: #DC2626; padding: 0;">
                            <svg width="11" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                    </div>
                `;

                this.container.appendChild(card);

                // Connector line jika ada langkah berikutnya
                if (index < this.steps.length - 1) {
                    const conn = document.createElement('div');
                    conn.className = 'flow-step-connector-517';
                    conn.style.cssText = 'padding-left: 60px; height: 16px; display: flex; align-items: center;';
                    conn.innerHTML = '<div style="width: 1px; height: 100%; background: #CBD5E1;"></div>';
                    this.container.appendChild(conn);
                }
            });

            this.updateSerializedInput();
        }

        addStep() {
            const usedPositionKeys = new Set(this.steps.map(s => {
                const pos = this.findPositionForStep(s);
                return pos ? this.getPositionKey(pos) : '';
            }));
            let candidate = this.positions.find(p => !usedPositionKeys.has(this.getPositionKey(p)));
            if (!candidate) {
                candidate = this.positions.find(p => p.is_functional) || this.positions[0] || {
                    name: 'Dosen',
                    position_id: null,
                    academic_unit_id: null,
                    is_functional: true,
                    verifier_id: this.lecturers[0] ? this.lecturers[0].user_id : null,
                    verifier_name: this.lecturers[0] ? this.lecturers[0].name : ''
                };
            }

            const hasSigner = this.steps.some(s => s.action_type === 'sign');
            const defaultVerifierId = candidate.is_functional
                ? (this.lecturers[0] ? parseInt(this.lecturers[0].user_id, 10) : null)
                : (candidate.verifier_id ? parseInt(candidate.verifier_id, 10) : null);
            const defaultVerifierName = candidate.is_functional
                ? (this.lecturers[0] ? this.lecturers[0].name : '')
                : (candidate.verifier_name || '');

            this.steps.push({
                id: null,
                role_label: this.formatPositionRoleLabel(candidate),
                position_id: candidate.position_id ? parseInt(candidate.position_id, 10) : null,
                academic_unit_id: candidate.academic_unit_id ? parseInt(candidate.academic_unit_id, 10) : null,
                action_type: hasSigner ? 'verify' : 'sign',
                signature_marker: null,
                verifier_id: defaultVerifierId,
                verifier_name: defaultVerifierName,
                status: 'pending',
                is_locked: false,
                is_modified: true
            });

            this.syncSignatureMarkers();
            this.render();
            this.updateValidation();
        }

        removeStep(index) {
            if (!this.steps[index] || this.steps[index].is_locked) {
                return;
            }
            const editableCount = this.steps.filter(s => !s.is_locked).length;
            if (editableCount <= 1) {
                alert('Dokumen harus memiliki setidaknya 1 langkah persetujuan/tanda tangan aktif.');
                return;
            }
            this.steps.splice(index, 1);
            this.syncSignatureMarkers();
            this.render();
            this.updateValidation();
        }

        moveUp(index) {
            if (index <= 0 || !this.steps[index] || this.steps[index].is_locked || this.steps[index - 1].is_locked) return;
            const temp = this.steps[index];
            this.steps[index] = this.steps[index - 1];
            this.steps[index - 1] = temp;
            this.steps[index].is_modified = true;
            this.steps[index - 1].is_modified = true;
            this.render();
            this.updateValidation();
        }

        moveDown(index) {
            if (index >= this.steps.length - 1 || !this.steps[index] || this.steps[index].is_locked) return;
            const temp = this.steps[index];
            this.steps[index] = this.steps[index + 1];
            this.steps[index + 1] = temp;
            this.steps[index].is_modified = true;
            this.steps[index + 1].is_modified = true;
            this.render();
            this.updateValidation();
        }

        onRoleChange(index, selectedKey) {
            if (!this.steps[index] || this.steps[index].is_locked) {
                return;
            }
            const matched = this.positions.find(p => this.getPositionKey(p) === selectedKey);
            if (matched) {
                this.steps[index].role_label = this.formatPositionRoleLabel(matched);
                this.steps[index].position_id = matched.position_id ? parseInt(matched.position_id, 10) : null;
                this.steps[index].academic_unit_id = matched.academic_unit_id ? parseInt(matched.academic_unit_id, 10) : null;
                if (!matched.is_functional) {
                    // Posisi struktural: otomatis mengunci ke Dosen definitif pada posisi/unit yang dipilih
                    this.steps[index].verifier_id = matched.verifier_id ? parseInt(matched.verifier_id, 10) : null;
                    this.steps[index].verifier_name = matched.verifier_name || '';
                } else {
                    if (!this.steps[index].verifier_id && this.lecturers.length > 0) {
                        this.steps[index].verifier_id = parseInt(this.lecturers[0].user_id, 10);
                        this.steps[index].verifier_name = this.lecturers[0].name;
                    }
                }
            } else {
                const cleanRole = String(selectedKey || '').replace(/^custom:/, '');
                this.steps[index].role_label = cleanRole || 'Verifikator';
                this.steps[index].position_id = null;
                this.steps[index].academic_unit_id = null;
            }
            this.steps[index].is_modified = true;
            this.render();
            this.updateValidation();
        }

        onVerifierChange(index, verifierId, verifierName) {
            if (this.steps[index] && !this.steps[index].is_locked) {
                this.steps[index].verifier_id = verifierId ? parseInt(verifierId, 10) : null;
                this.steps[index].verifier_name = verifierName || '';
                this.steps[index].is_modified = true;
                this.updateSerializedInput();
                this.updateValidation();
            }
        }

        onActionChange(index, newAction) {
            if (this.steps[index] && !this.steps[index].is_locked) {
                this.steps[index].action_type = newAction;
                this.steps[index].is_modified = true;
                this.syncSignatureMarkers();
                this.render();
                this.updateValidation();
            }
        }

        onSignatureMarkerChange(index, newMarker) {
            if (!this.steps[index] || this.steps[index].is_locked || this.steps[index].action_type !== 'sign') {
                return;
            }
            const targetMarker = String(newMarker || '').trim();
            if (!targetMarker) return;
            const previousMarker = this.steps[index].signature_marker || null;
            const otherIdx = this.steps.findIndex((s, i) =>
                i !== index && s && !s.is_locked && s.action_type === 'sign' && s.signature_marker === targetMarker
            );
            if (otherIdx !== -1 && previousMarker) {
                this.steps[otherIdx].signature_marker = previousMarker;
                this.steps[otherIdx].is_modified = true;
            }
            this.steps[index].signature_marker = targetMarker;
            this.steps[index].is_modified = true;
            this.render();
            this.updateValidation();
        }

        getValidationState() {
            const editableSteps = this.steps.filter(s => !s.is_locked);
            const allSignSteps = this.steps.filter(s => s && s.action_type === 'sign');
            const pendingSignSteps = this.steps.filter(s => s && !s.is_locked && s.action_type === 'sign');
            const signCount = allSignSteps.length;
            const pendingSignCount = pendingSignSteps.length;
            const hasMissingFunctionalVerifier = editableSteps.some(s => this.isFunctionalStep(s) && !s.verifier_id);
            const reasonFilled = this.reasonInput ? this.reasonInput.value.trim().length > 0 : true;

            const seenAllMarkers = new Set();
            const seenPendingMarkers = new Set();
            let hasDuplicateMarker = false;
            let hasEmptyMarker = false;
            const missingInPdfMarkers = [];

            allSignSteps.forEach(s => {
                const m = String(s.signature_marker || '').trim();
                if (!m) {
                    if (!s.is_locked && this.hasScannedPdfFile) {
                        hasEmptyMarker = true;
                    }
                    return;
                }
                if (seenAllMarkers.has(m)) {
                    hasDuplicateMarker = true;
                }
                seenAllMarkers.add(m);
                if (!s.is_locked) {
                    seenPendingMarkers.add(m);
                    if (this.hasScannedPdfFile && !this.pdfSignatureMarkers.includes(m)) {
                        missingInPdfMarkers.push(m);
                    }
                }
            });

            const seenStructuralPositions = new Set();
            let hasDuplicateStructuralPosition = false;
            let duplicateStructuralLabel = '';
            this.steps.forEach(s => {
                if (!s) return;
                const matchedPos = this.findPositionForStep(s);
                if (matchedPos && !matchedPos.is_functional && matchedPos.position_id) {
                    const posKey = this.getPositionKey(matchedPos);
                    if (seenStructuralPositions.has(posKey)) {
                        hasDuplicateStructuralPosition = true;
                        duplicateStructuralLabel = s.role_label || matchedPos.name || 'Jabatan struktural';
                    }
                    seenStructuralPositions.add(posKey);
                }
            });

            const exceedsPdfSlots = this.hasScannedPdfFile && pendingSignCount > this.pdfSignatureMarkers.length;
            const orphanPdfMarkers = this.hasScannedPdfFile
                ? this.pdfSignatureMarkers.filter(m => !seenPendingMarkers.has(m))
                : [];
            const mustRejectOrphanOnSave = !canStaffHandleDocument;

            const isRouteValid = editableSteps.length >= 1
                && signCount >= 1
                && !hasMissingFunctionalVerifier
                && !hasDuplicateStructuralPosition
                && !hasDuplicateMarker
                && !hasEmptyMarker
                && !exceedsPdfSlots
                && missingInPdfMarkers.length === 0
                && (!mustRejectOrphanOnSave || orphanPdfMarkers.length === 0);

            return {
                editableSteps,
                signCount,
                pendingSignCount,
                hasMissingFunctionalVerifier,
                hasDuplicateStructuralPosition,
                duplicateStructuralLabel,
                hasDuplicateMarker,
                hasEmptyMarker,
                exceedsPdfSlots,
                missingInPdfMarkers,
                orphanPdfMarkers,
                reasonFilled,
                isRouteValid,
                canSubmit: isRouteValid && reasonFilled,
                canForward: isRouteValid && orphanPdfMarkers.length === 0
            };
        }

        getValidationErrorMessage(vState, forForward = false) {
            if (!vState.isRouteValid) {
                if (vState.signCount < 1) {
                    return 'Alur tidak valid: harus ada minimal 1 penandatangan.';
                }
                if (vState.hasMissingFunctionalVerifier) {
                    return 'Alur tidak valid: pilih dosen untuk semua peran fungsional.';
                }
                if (vState.hasDuplicateStructuralPosition) {
                    return `Alur tidak valid: jabatan struktural ${vState.duplicateStructuralLabel || ''} tidak boleh diduplikasi dalam satu alur dokumen.`.replace(/\s+/g, ' ');
                }
                if (vState.hasDuplicateMarker) {
                    return 'Alur tidak valid: satu slot penanda TTD tidak boleh dipakai oleh lebih dari satu langkah.';
                }
                if (vState.exceedsPdfSlots) {
                    return `Alur tidak valid: jumlah penandatangan aktif (${vState.pendingSignCount}) melebihi slot penanda di PDF aktif (${this.pdfSignatureMarkers.length}).`;
                }
                if (vState.hasEmptyMarker) {
                    return 'Alur tidak valid: setiap langkah tanda tangan wajib memilih slot penanda PDF.';
                }
                if (vState.missingInPdfMarkers.length > 0) {
                    return `Alur tidak valid: slot ${vState.missingInPdfMarkers.join(', ')} tidak ditemukan pada berkas PDF aktif.`;
                }
                if (vState.orphanPdfMarkers.length > 0) {
                    return `Berkas PDF aktif masih menyisakan slot penanda yatim (${vState.orphanPdfMarkers.join(', ')}) yang belum terikat pada langkah Tanda Tangan mana pun.`;
                }
                return 'Alur belum valid.';
            }
            if (forForward && vState.orphanPdfMarkers.length > 0) {
                return `Berkas PDF aktif masih menyisakan slot penanda yatim (${vState.orphanPdfMarkers.join(', ')}) yang belum terikat pada langkah Tanda Tangan mana pun. Unggah ulang berkas atau tolak pengajuan agar penanda mentah tidak tercetak pada surat final.`;
            }
            return '';
        }

        isFormValid() {
            return this.getValidationState().canSubmit;
        }

        updateValidation() {
            const vState = this.getValidationState();
            const { signCount, orphanPdfMarkers, reasonFilled, isRouteValid, canSubmit } = vState;

            if (this.statusBanner) {
                if (isRouteValid) {
                    this.statusBanner.style.background = '#DCFCE7';
                    this.statusBanner.style.border = '1px solid #86EFAC';
                    this.statusText.textContent = `Alur valid: ada ${signCount} penandatangan.`;
                    this.statusIcon.innerHTML = `
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="8 12 11 15 16 9" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></polyline>
                    `;
                    this.statusIcon.setAttribute('fill', '#15803D');
                } else {
                    this.statusBanner.style.background = '#FEE2E2';
                    this.statusBanner.style.border = '1px solid #FCA5A5';
                    this.statusText.textContent = this.getValidationErrorMessage(vState, false);
                    this.statusIcon.innerHTML = `
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"></line>
                    `;
                    this.statusIcon.setAttribute('fill', '#DC2626');
                }
            }

            if (this.submitBtn) {
                this.submitBtn.disabled = !canSubmit;
                if (!isRouteValid) {
                    this.submitBtn.title = this.statusText ? this.statusText.textContent : 'Alur belum memenuhi kriteria.';
                } else if (!reasonFilled) {
                    this.submitBtn.title = 'Isi alasan perubahan alur terlebih dahulu.';
                } else {
                    this.submitBtn.removeAttribute('title');
                }
            }

            // Peringatan penanda tanda tangan yang ada pada PDF tetapi belum terikat ke langkah Tanda Tangan mana pun
            if (this.warningBanner) {
                const markerSpan = document.getElementById('flowAlertWarningMarkers');
                if (markerSpan && orphanPdfMarkers.length > 0) {
                    markerSpan.textContent = orphanPdfMarkers.join(', ');
                }
                this.warningBanner.style.display = orphanPdfMarkers.length > 0 ? 'flex' : 'none';
            }
        }

        updateSerializedInput() {
            if (this.serializedInput) {
                const editableSteps = this.steps.filter(s => !s.is_locked);
                this.serializedInput.value = JSON.stringify(editableSteps.map((s, i) => ({
                    step_order: i + 1,
                    role_label: s.role_label,
                    position_id: s.position_id || null,
                    academic_unit_id: s.academic_unit_id || null,
                    verifier_id: s.verifier_id || null,
                    action_type: s.action_type,
                    signature_marker: s.action_type === 'sign' ? (s.signature_marker || null) : null
                })));
            }
        }

        resetToDefault() {
            if (this.isSysLainnya) {
                return;
            }
            const lockedSteps = this.steps.filter(s => s.is_locked);
            const lockedPositionKeys = new Set();
            const lockedRoleActionKeys = new Set();
            lockedSteps.forEach(ls => {
                const pos = this.findPositionForStep(ls);
                if (pos && !pos.is_functional && pos.position_id) {
                    lockedPositionKeys.add(this.getPositionKey(pos));
                }
                const normRole = String(ls.role_label || '').trim().toLowerCase();
                if (normRole) {
                    lockedRoleActionKeys.add(`${normRole}|${ls.action_type || 'verify'}`);
                }
            });

            const base = Array.isArray(this.defaultSteps)
                ? JSON.parse(JSON.stringify(this.defaultSteps))
                : [];

            const restored = [];
            base.forEach((s, idx) => {
                const candidate = { ...s };
                const matched = this.findPositionForStep(candidate, { preferDocumentUnit: true });
                if (matched && !matched.is_functional) {
                    candidate.position_id = matched.position_id ? parseInt(matched.position_id, 10) : null;
                    candidate.academic_unit_id = matched.academic_unit_id ? parseInt(matched.academic_unit_id, 10) : null;
                    candidate.verifier_id = matched.verifier_id ? parseInt(matched.verifier_id, 10) : null;
                    candidate.verifier_name = matched.verifier_name || '';
                    if (matched.position_id && lockedPositionKeys.has(this.getPositionKey(matched))) {
                        return;
                    }
                }
                const resolved = this.resolveStepData(candidate, idx);
                const resolvedNormRole = String(resolved.role_label || '').trim().toLowerCase();
                if (resolved.position_id && lockedPositionKeys.has(this.getPositionKey(resolved))) {
                    return;
                }
                if (!resolved.position_id && resolvedNormRole && lockedRoleActionKeys.has(`${resolvedNormRole}|${resolved.action_type || 'verify'}`)) {
                    return;
                }
                resolved.is_locked = false;
                resolved.status = 'pending';
                restored.push(resolved);
            });

            this.steps = [...lockedSteps, ...restored];
            this.syncSignatureMarkers();

            const reasonInput = document.getElementById('route_change_reason');
            if (reasonInput) reasonInput.value = 'Kembali ke alur default standar jurusan.';
            this.render();
            this.updateValidation();
        }
    }

    // Instansiasi FlowBuilder dan inisialisasi Checklist Gateway saat halaman dimuat
    document.addEventListener('DOMContentLoaded', () => {
        window.signetFlowBuilder = new FlowBuilder();
        window.signetFlowBuilder.init();
        updateChecklistCount();
    });

    function filterNonStaffSteps(steps) {
        if (!Array.isArray(steps)) return [];
        return steps.filter(s => (s.role_type || '') !== 'staff_tu' && Number(s.step_order) !== 0);
    }

    function updateForwardButtonLabel(steps) {
        const forwardBtnSpan = document.querySelector('#btnDecisionForward span');
        if (!forwardBtnSpan) return;
        const approverSteps = filterNonStaffSteps(steps);
        const firstNext = approverSteps.find(s => (s.raw_status || s.status || 'pending') !== 'approved') || approverSteps[0];
        if (firstNext && firstNext.role_label) {
            forwardBtnSpan.textContent = `Teruskan ke ${firstNext.role_label}`;
        } else {
            forwardBtnSpan.textContent = 'Teruskan Dokumen';
        }
    }

    function updateHeaderStatusBadge(newStatus) {
        if (!newStatus) return;
        const badge = document.querySelector('.badge-status-detail');
        if (!badge) return;
        const labels = {
            submitted: 'Perlu Diperiksa',
            checking_staff: 'Diperiksa TU',
            in_verification: 'Menunggu Verifikator',
            waiting_signature: 'Menunggu Penandatangan',
            signed: 'Selesai & Sah',
            rejected: 'Ditolak',
            withdrawn: 'Ditarik'
        };
        if (labels[newStatus]) {
            badge.className = 'badge-status-detail ' + String(newStatus).replace(/_/g, '-');
            badge.textContent = labels[newStatus];
        }
    }

    // Helper untuk update live preview di Modal Teruskan (Frame 521)
    function renderForwardModalPreview(steps, isCustom = true) {
        const approverSteps = filterNonStaffSteps(steps);
        const badgesContainer = document.getElementById('forwardModalRouteBadges');
        const customPill = document.getElementById('forwardModalCustomBadge');
        if (customPill) customPill.style.display = isCustom ? 'inline-flex' : 'none';

        if (badgesContainer && approverSteps.length > 0) {
            let html = '';
            approverSteps.forEach((s, idx) => {
                const isSign = (s.action_type === 'sign');
                const actionLabel = isSign ? '' : ' (ACC)';
                const iconSvg = isSign 
                    ? `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#8A97AB" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19l7-7 3 3-7 7-3-3z"></path><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path></svg>`
                    : `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="9 12 11 14 15 10"></polyline></svg>`;

                html += `
                    <div style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                        ${iconSvg}
                        <span style="font-size: 14px; font-weight: 400; color: #064559;">${escapeHtml(s.role_label)}${actionLabel}</span>
                    </div>
                `;

                if (idx < approverSteps.length - 1) {
                    html += `<span style="color: #8A97AB; font-size: 14px; font-weight: 500;">&rarr;</span>`;
                }
            });
            badgesContainer.innerHTML = html;
        }

        // Update teks subtitle target teruskan & label tombol teruskan
        const subtitle = document.querySelector('#modal-forward-doc .staff-modal-subtitle');
        const firstNext = approverSteps.find(s => (s.raw_status || s.status || 'pending') !== 'approved') || approverSteps[0];
        if (subtitle && firstNext && firstNext.role_label) {
            subtitle.textContent = `Dokumen akan diteruskan ke ${firstNext.role_label}.`;
        }
        updateForwardButtonLabel(approverSteps);
    }

    // Helper untuk update live timeline di sidebar kanan (mempertahankan node Staff TU)
    function updateDetailTimeline(steps) {
        const container = document.getElementById('sidebarTimelineDynamicSteps');
        if (!container || !Array.isArray(steps) || steps.length === 0) return;

        const hasStaffTuNode = steps.some(s => (s.role_type || '') === 'staff_tu' || Number(s.step_order) === 0);
        const timelineSteps = (!hasStaffTuNode && initialStaffTuStep)
            ? [initialStaffTuStep, ...steps]
            : steps;

        let html = '';
        timelineSteps.forEach((s) => {
            const stepStatus = String(s.status || 'pending');
            const isStaffTuStep = (s.role_type || '') === 'staff_tu' || Number(s.step_order) === 0;
            const isDone = stepStatus === 'approved';
            const isActive = stepStatus === 'active';
            const isRejected = stepStatus === 'rejected';
            const actionLabel = isStaffTuStep
                ? 'Periksa'
                : (s.action_type === 'verify' ? 'ACC (Persetujuan)' : 'Tanda Tangan');
            const roleTitle = s.role_label || (isStaffTuStep ? 'Staff TU (Pemeriksaan Awal)' : 'Verifikator');
            const rawVerifier = String(s.verifier_name || '').trim();
            const actorName = (rawVerifier !== '' && rawVerifier !== '-')
                ? rawVerifier
                : (isStaffTuStep ? staffUnitFallbackName : 'Menunggu penetapan Dosen');

            const rowClass = isRejected ? 'rejected' : (isDone ? 'done' : (isActive ? 'active' : 'pending'));
            const badgeClass = isRejected ? 'rejected' : (isDone ? 'done' : 'pending-sign');
            const badgeText = isRejected ? 'Ditolak' : (isDone ? 'Selesai' : actionLabel);

            html += `
                <div class="timeline-step-row ${rowClass}">
                    <div class="timeline-step-indicator">
                        <div class="step-circle ${rowClass}">
                            ${isDone ? `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>` : (isActive ? `<div class="pulse-inner-dot"></div>` : '')}
                        </div>
                        <div class="step-line ${isDone ? 'active' : ''}"></div>
                    </div>
                    <div class="timeline-step-info">
                        <div class="step-title">${escapeHtml(roleTitle)}</div>
                        <div class="step-subtitle">${escapeHtml(actorName)}</div>
                    </div>
                    <div class="timeline-step-badge ${badgeClass}">
                        ${!isStaffTuStep && !isDone && !isRejected && s.action_type === 'sign' ? `
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 19l7-7 3 3-7 7-3-3z"></path><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path>
                            </svg>
                        ` : ''}
                        <span>${escapeHtml(badgeText)}</span>
                    </div>
                </div>
            `;
        });
        container.innerHTML = html;
    }

    // Alur Tombol Teruskan / Ubah Alur:
    // - mode 'forward': langsung buka modal konfirmasi 'Teruskan dokumen' (checklist ada di dalam modal)
    // - mode 'change-route': langsung buka modal 'Ubah alur dokumen' tanpa syarat checklist
    function startForwardFlow(docId, code, title, mode = 'forward') {
        if (mode === 'change-route') {
            openChangeRouteModal(docId, code, title);
        } else {
            openForwardModal(docId, code, title);
        }
    }

    // 2. Klik 'Simpan Alur' pada Ubah Alur -> Simpan konfigurasi alur, perbarui timeline & label tombol, lalu tutup modal Ubah Alur
    async function proceedFromChangeRouteToForward() {
        const form = document.getElementById('formChangeRoute');
        const submitBtn = document.getElementById('btnSubmitChangeRoute');
        const originalText = submitBtn ? submitBtn.textContent : '';

        if (window.signetFlowBuilder) {
            if (!window.signetFlowBuilder.isFormValid()) {
                window.signetFlowBuilder.updateValidation();
                return;
            }
            window.signetFlowBuilder.updateSerializedInput();
        }

        let savedSteps = null;
        let updatedStatus = null;

        if (form && submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';

            try {
                const formData = new FormData(form);
                const resp = await fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const resJson = await resp.json();
                if (resp.ok && resJson && resJson.success) {
                    savedSteps = resJson.steps || resJson.data?.steps || window.signetFlowBuilder?.steps;
                    updatedStatus = resJson.new_status || resJson.data?.new_status || null;
                    if (window.showToastNotification) {
                        window.showToastNotification(resJson.message || 'Alur verifikasi berhasil diperbarui.', 'success');
                    }
                } else {
                    alert((resJson && resJson.message) ? resJson.message : 'Gagal menyimpan perubahan alur dokumen.');
                    return;
                }
            } catch (err) {
                console.warn('Gagal menyimpan alur dokumen:', err);
                alert('Terjadi kesalahan jaringan saat menyimpan perubahan alur dokumen. Silakan coba lagi.');
                return;
            } finally {
                submitBtn.textContent = originalText;
                if (window.signetFlowBuilder) {
                    window.signetFlowBuilder.updateValidation();
                } else {
                    submitBtn.disabled = false;
                }
            }
        }

        // Sinkronisasi data ke FlowBuilder, langkah tersimpan, modal teruskan, label tombol teruskan, status header, dan timeline detail
        hasCustomizedRouteInSession = true;
        const proposedBannerText = document.getElementById('sysLainnyaProposedFlowBannerText');
        if (proposedBannerText) {
            proposedBannerText.innerHTML = 'Dokumen berasal dari <strong>Usulan Alur</strong> Mahasiswa dan telah disesuaikan oleh Staff TU.';
        }
        const currentSteps = savedSteps || window.signetFlowBuilder?.steps || [];
        persistedApproverSteps = filterNonStaffSteps(currentSteps);
        if (window.signetFlowBuilder && Array.isArray(savedSteps) && savedSteps.length > 0) {
            window.signetFlowBuilder.loadFromServerSteps(savedSteps);
            window.signetFlowBuilder.render();
            window.signetFlowBuilder.updateValidation();
        }
        renderForwardModalPreview(persistedApproverSteps, true);
        updateDetailTimeline(currentSteps);
        updateForwardButtonLabel(currentSteps);
        if (updatedStatus) {
            updateHeaderStatusBadge(updatedStatus);
        }

        closeModal('modal-change-route');
    }

    // 3. Pada modal 'Teruskan dokumen', klik 'Ubah alur' -> Kembali ke modal 'Ubah alur dokumen'
    function switchFromForwardToChangeRoute() {
        closeModal('modal-forward-doc');
        const docId = document.getElementById('forwardDocId')?.value || '<?= $docId ?>';
        const code = document.getElementById('forwardModalDocCode')?.textContent || <?= json_encode((string) $trackingCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const title = document.getElementById('forwardModalDocTitle')?.textContent || <?= json_encode((string) $docTitle, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        openChangeRouteModal(docId, code, title);
    }

    let hasCustomizedRouteInSession = <?= !empty($document['is_route_customized']) ? 'true' : 'false' ?>;
    let persistedApproverSteps = filterNonStaffSteps(initialStepsData);

    function validatePersistedStepsForForward(steps) {
        const approverSteps = filterNonStaffSteps(steps);
        if (approverSteps.length === 0) {
            return 'Dokumen belum memiliki langkah verifikator atau penandatangan tersimpan. Atur dan simpan alur melalui Ubah Alur sebelum meneruskan dokumen.';
        }

        const missingActorStep = approverSteps.find(s => {
            const actorId = Number(s?.verifier_id ?? s?.approver_user_id ?? 0);
            return !Number.isFinite(actorId) || actorId <= 0;
        });
        if (missingActorStep) {
            const label = String(missingActorStep.role_label || 'Dosen').trim() || 'Dosen';
            return `Langkah "${label}" belum memiliki personil konkret tersimpan. Pilih personil dan simpan melalui Ubah Alur sebelum meneruskan dokumen.`;
        }

        if (!hasScannedPdfFileData) {
            return 'Berkas PDF dokumen tidak ditemukan atau gagal dipindai. Pastikan berkas PDF valid atau tolak pengajuan sebelum meneruskan dokumen.';
        }

        const allSignSteps = approverSteps.filter(s => s && s.action_type === 'sign');
        if (allSignSteps.length < 1) {
            return 'Alur tidak valid: harus ada minimal 1 penandatangan tersimpan sebelum meneruskan dokumen.';
        }

        const seenAllMarkers = new Set();
        const seenPendingMarkers = new Set();
        const visiblePdfMarkers = Array.isArray(pdfSignatureMarkersData) ? pdfSignatureMarkersData : [];
        const hiddenPdfMarkers = Array.isArray(hiddenPdfSignatureMarkersData) ? hiddenPdfSignatureMarkersData : [];
        let pendingSignCount = 0;

        for (const s of allSignSteps) {
            const rawStatus = String(s.raw_status || s.status || 'pending');
            const isApproved = rawStatus === 'approved';
            const marker = String(s.signature_marker || '').trim();
            if (!isApproved) {
                pendingSignCount++;
                if (!marker) {
                    return 'Alur tidak valid: terdapat langkah tanda tangan aktif tanpa slot penanda PDF. Atur ulang melalui Ubah Alur.';
                }
            }
            if (marker) {
                if (seenAllMarkers.has(marker)) {
                    return `Alur tidak valid: slot penanda ${marker} dipakai ganda oleh lebih dari satu langkah tanda tangan.`;
                }
                seenAllMarkers.add(marker);
                if (!isApproved) {
                    seenPendingMarkers.add(marker);
                    if (!visiblePdfMarkers.includes(marker)) {
                        if (hiddenPdfMarkers.includes(marker)) {
                            return `Slot penanda ${marker} sudah terpakai pada berkas PDF aktif.`;
                        }
                        return `Slot penanda ${marker} tidak ditemukan pada berkas PDF aktif.`;
                    }
                }
            }
        }

        if (pendingSignCount > visiblePdfMarkers.length) {
            return `Alur tidak valid: jumlah penandatangan aktif (${pendingSignCount}) melebihi slot penanda di PDF aktif (${visiblePdfMarkers.length}).`;
        }

        const orphanPdfMarkers = visiblePdfMarkers.filter(m => !seenPendingMarkers.has(m));
        if (orphanPdfMarkers.length > 0) {
            return `Berkas PDF aktif masih menyisakan slot penanda yatim (${orphanPdfMarkers.join(', ')}) yang belum terikat pada langkah Tanda Tangan mana pun. Unggah ulang berkas atau tolak pengajuan agar penanda mentah tidak tercetak pada surat final.`;
        }

        return '';
    }

    function openForwardModal(docId, code, title) {
        const dId = docId || '<?= $docId ?>';
        const fId = document.getElementById('forwardDocId');
        if (fId) fId.value = dId;
        if (code) {
            const fCode = document.getElementById('forwardModalDocCode');
            if (fCode) fCode.textContent = code;
        }
        if (title) {
            const fTitle = document.getElementById('forwardModalDocTitle');
            if (fTitle) fTitle.textContent = title;
        }
        const form = document.getElementById('formForwardDoc');
        if (form) form.action = `<?= base_url('/staff/documents/') ?>` + dId + '/forward';

        renderForwardModalPreview(persistedApproverSteps, hasCustomizedRouteInSession);

        // Reset checklist kelayakan & catatan pemeriksa setiap kali modal Teruskan dibuka untuk sesi baru
        ['chk1', 'chk2', 'chk3'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.checked = false;
        });
        const inspectorEl = document.getElementById('inspectorNotes');
        if (inspectorEl) inspectorEl.value = '';
        syncInspectorNoteToForwardModal();

        const forwardAlert = document.getElementById('forwardModalValidationAlert');
        const forwardAlertText = document.getElementById('forwardModalValidationText');
        currentForwardValidationError = validatePersistedStepsForForward(persistedApproverSteps);
        if (forwardAlert && forwardAlertText) {
            if (currentForwardValidationError !== '') {
                forwardAlertText.textContent = currentForwardValidationError;
                forwardAlert.style.display = 'flex';
            } else {
                forwardAlertText.textContent = '';
                forwardAlert.style.display = 'none';
            }
        }
        updateEligibilityCriteriaCount();

        openModal('modal-forward-doc');
    }

    function openRejectModal(docId, code, title) {
        const dId = docId || '<?= $docId ?>';
        const rId = document.getElementById('rejectDocId');
        if (rId) rId.value = dId;
        if (code) {
            const rCode = document.getElementById('rejectModalDocCode');
            if (rCode) rCode.textContent = code;
        }
        if (title) {
            const rTitle = document.getElementById('rejectModalDocTitle');
            if (rTitle) rTitle.textContent = title;
        }
        const form = document.getElementById('formRejectDoc');
        if (form) form.action = `<?= base_url('/staff/documents/') ?>` + dId + '/reject';

        const reasonTextarea = document.getElementById('rejection_reason');
        if (reasonTextarea && !reasonTextarea.value) {
            reasonTextarea.value = '';
        }

        openModal('modal-reject-doc');
    }

    function openChangeRouteModal(docId, code, title) {
        const dId = docId || '<?= $docId ?>';
        const cId = document.getElementById('changeRouteDocId');
        if (cId) cId.value = dId;
        if (code) {
            const cCode = document.getElementById('changeRouteModalDocCode');
            if (cCode) cCode.textContent = code;
        }
        if (title) {
            const cTitle = document.getElementById('changeRouteModalDocTitle');
            if (cTitle) cTitle.textContent = title;
        }
        const form = document.getElementById('formChangeRoute');
        if (form) form.action = `<?= base_url('/staff/documents/') ?>` + dId + '/change-route';
        if (window.signetFlowBuilder) {
            window.signetFlowBuilder.updateValidation();
        }
        openModal('modal-change-route');
    }
</script>
