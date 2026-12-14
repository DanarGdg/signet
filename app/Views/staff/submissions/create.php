<?php
/**
 * Ajukan Dokumen (Staff TU) - tampilan.
 * Berkas: app/Views/staff/submissions/create.php
 * Perilaku: public/js/staff-submission.js (konfigurasi dibaca dari #ssConfig)
 * Gaya: public/css/staff-submission.css
 */
$errors             = $errors ?? [];
$old                = $old ?? [];
$templates          = $templates ?? [];
$templatesByType    = $templatesByType ?? [];
$defaultStepsByType = $defaultStepsByType ?? [];
$documentTypes      = $documentTypes ?? [];
$selectedTypeId      = (int) ($selectedTypeId ?? 0);
$positions           = $positions ?? [];
$structuralPositions = $structuralPositions ?? [];
$availableLecturers  = $availableLecturers ?? [];
$initialSteps        = $initialSteps ?? [];
$subjectType        = $subjectType ?? 'mahasiswa';
$selectedApplicant  = $selectedApplicant ?? null;
$staff              = $staff ?? ['name' => 'Staff TU', 'role_label' => 'Staff TU', 'prodi_name' => 'Teknik Informatika'];
$fromRequestId      = (int) ($fromRequestId ?? 0);
$requestTicket      = $requestTicket ?? null;

$isInternal           = $subjectType === 'internal';
$applicantLabel       = $subjectType === 'dosen' ? 'Dosen' : 'Pemohon';
$applicantPlaceholder = $subjectType === 'dosen' ? 'Cari nama atau NIP/NIDN dosen...' : 'Cari nama atau NIM mahasiswa...';
$previewApplicant     = $isInternal ? 'Surat internal jurusan' : ($selectedApplicant['name'] ?? '-');
$prodiName            = $staff['prodi_name'] ?? 'Teknik Informatika';

$selectedTypeName = '';
$selectedTypeCode = '';
foreach ($documentTypes as $type) {
    if ((int) $type['id'] === $selectedTypeId) {
        $selectedTypeName = (string) ($type['name'] ?? '');
        $selectedTypeCode = (string) ($type['code'] ?? '');
    }
}
$isSelectedLainnya = ($selectedTypeCode === \App\Models\DocumentType::CODE_LAINNYA);

$oldTemplateId    = $isSelectedLainnya ? '' : (string) ($old['template_id'] ?? '');
$selectedTemplate = '';
$selectedTemplateVersion = '';
if (!$isSelectedLainnya) {
    foreach ($templates as $tpl) {
        if ((string) $tpl['id'] === $oldTemplateId) {
            $selectedTemplate        = $tpl['name'];
            $selectedTemplateVersion = 'v' . (int) ($tpl['version'] ?? 1);
        }
    }
}

$stepsForInput = array_map(
    static function (array $s): array {
        $row = [
            'structural_position_id' => !empty($s['structural_position_id']) ? (int) $s['structural_position_id'] : null,
            'lecturer_id'            => !empty($s['lecturer_id']) ? (int) $s['lecturer_id'] : (int) ($s['position_id'] ?? 0),
            'approver_user_id'       => !empty($s['approver_user_id'])
                ? (int) $s['approver_user_id']
                : (!empty($s['holder_user_id']) ? (int) $s['holder_user_id'] : null),
            'position_id'            => (int) ($s['position_id'] ?? ($s['lecturer_id'] ?? 0)),
            'action'                 => $s['action'],
        ];
        if (!empty($s['role_label'])) {
            $row['role_label'] = (string) $s['role_label'];
        }
        if (($s['action'] ?? '') === 'sign' && !empty($s['signature_marker'])) {
            $row['signature_marker'] = (string) $s['signature_marker'];
        }
        return $row;
    },
    $initialSteps
);

$jsConfig = [
    'positions'           => $positions,
    'structuralPositions' => $structuralPositions,
    'availableLecturers'  => $availableLecturers,
    'steps'               => $initialSteps,
    'subject'            => $subjectType,
    'applicant'          => $selectedApplicant,
    'documentTypes'      => $documentTypes,
    'selectedType'       => $selectedTypeId,
    'templatesByType'    => $templatesByType,
    'defaultStepsByType' => $defaultStepsByType,
    'applicants'         => base_url('/staff/submissions/applicants'),
    'validatePdf'        => base_url('/staff/submissions/validate-pdf'),
    'templateDownload'   => base_url('/staff/templates'),
    'maxSteps'           => 8,
    'maxFileMb'          => 10,
];

$subjects = [
    'internal'  => ['Surat internal jurusan', 'Tanpa pemohon tertentu.'],
    'mahasiswa' => ['Mahasiswa', 'Dibuat atas nama mahasiswa.'],
    'dosen'     => ['Dosen', 'Dibuat atas nama dosen.'],
];

$iconUser = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>';
$iconBuilding = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="1"></rect><path d="M9 7h1M14 7h1M9 11h1M14 11h1M10 21v-4h4v4"></path></svg>';
$iconChevron = '<svg width="12" height="8" viewBox="0 0 9 6" fill="none" aria-hidden="true"><path d="M1 1L4.5 4.5L8 1" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>';
$iconPdf = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>';
$iconClose = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
$iconCap = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10L12 5 2 10l10 5 10-5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path><line x1="22" y1="10" x2="22" y2="16"></line></svg>';
$iconSearch = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>';
$iconLayers = '<svg width="15" height="16" viewBox="0 0 17 18" fill="none" aria-hidden="true"><path d="M8.5 2L1.5 5.8L8.5 9.6L15.5 5.8L8.5 2Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M1.5 9.5L8.5 13.3L15.5 9.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M1.5 13.2L8.5 17L15.5 13.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$iconSend = '<svg width="14" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>';
$iconPlus = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>';
$iconLock = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>';
$iconDownload = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>';

$initials = '';
foreach (preg_split('/\s+/', trim((string) $staff['name'])) as $part) {
    if ($part !== '') {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    if (mb_strlen($initials) >= 2) {
        break;
    }
}
?>
<div class="ss-page">
    <header class="ss-header">
        <div>
            <h1 class="ss-header-title">Ajukan Dokumen</h1>
            <p class="ss-header-sub">Ajukan surat untuk ditandatangani</p>
            <div class="ss-accent"></div>
        </div>
        <a class="ss-btn-outline" href="<?= e(base_url('/staff/batch')) ?>"><?= $iconLayers ?><span>Pengajuan Massal</span></a>
    </header>

    <?php if (!empty($errors['general'])): ?>
        <div class="ss-alert-error" role="alert"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form id="staffSubmissionForm" method="POST" action="<?= e(base_url('/staff/submissions/store')) ?>" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="submission_token" value="<?= e($submissionToken ?? '') ?>">
        <input type="hidden" name="subject_type" id="subjectTypeInput" value="<?= e($subjectType) ?>">
        <input type="hidden" name="applicant_id" id="applicantIdInput" value="<?= e((string) ($selectedApplicant['id'] ?? '')) ?>">
        <input type="hidden" name="route_steps" id="routeStepsInput" value="<?= e(json_encode($stepsForInput)) ?>">

        <?php if ($fromRequestId > 0): ?>
            <input type="hidden" name="from_request_id" value="<?= e((string)$fromRequestId) ?>">
        <?php endif; ?>

        <?php if ($fromRequestId > 0 && !empty($requestTicket)): ?>
            <?php
            $ticketPurpose = trim((string) ($requestTicket['purpose'] ?? ''));
            $ticketPurposeDisplay = $ticketPurpose !== '' ? $ticketPurpose : (string) ($requestTicket['title'] ?? '-');
            $ticketNeededBy = !empty($requestTicket['needed_by'])
                ? format_indo_date((string) $requestTicket['needed_by'], false, false)
                : '-';
            $ticketRecipient = trim((string) ($requestTicket['target_recipient'] ?? ''));
            $ticketNote = trim((string) ($requestTicket['requester_note'] ?? ''));
            $ticketAttachments = $requestTicket['attachments'] ?? [];
            $ticketUnit = trim((string) ($requestTicket['requester_unit'] ?? ''));
            ?>
            <section class="ss-ticket-card" aria-labelledby="ssTicketSummaryTitle">
                <div class="ss-ticket-head">
                    <div class="ss-ticket-head-left">
                        <span class="ss-ticket-code"><?= e($requestTicket['request_code'] ?? '-') ?></span>
                        <h2 class="ss-ticket-title" id="ssTicketSummaryTitle">Ringkasan Tiket Permintaan Dosen</h2>
                    </div>
                    <a class="ss-ticket-detail-link" href="<?= e(base_url('/staff/permintaan-dosen/' . $fromRequestId)) ?>" target="_blank" rel="noopener">Lihat Detail Tiket</a>
                </div>

                <dl class="ss-ticket-grid">
                    <div class="ss-ticket-item">
                        <dt>Dosen Pemohon</dt>
                        <dd>
                            <strong><?= e($requestTicket['requester_name'] ?? '-') ?></strong>
                            <?php if ($ticketUnit !== ''): ?>
                                <span class="ss-ticket-sub"><?= e($ticketUnit) ?></span>
                            <?php endif; ?>
                        </dd>
                    </div>

                    <div class="ss-ticket-item">
                        <dt>Dibutuhkan Paling Lambat</dt>
                        <dd><?= e($ticketNeededBy) ?></dd>
                    </div>

                    <?php if ($ticketRecipient !== ''): ?>
                        <div class="ss-ticket-item ss-ticket-item--full">
                            <dt>Ditujukan Kepada</dt>
                            <dd><?= e($ticketRecipient) ?></dd>
                        </div>
                    <?php endif; ?>

                    <div class="ss-ticket-item ss-ticket-item--full">
                        <dt>Perihal / Keperluan</dt>
                        <dd><?= e($ticketPurposeDisplay) ?></dd>
                    </div>
                </dl>

                <?php if ($ticketNote !== ''): ?>
                    <div class="ss-ticket-note">
                        <div class="ss-ticket-note-label">Catatan Pemohon</div>
                        <div class="ss-ticket-note-text"><?= e($ticketNote) ?></div>
                    </div>
                <?php endif; ?>

                <div class="ss-ticket-attachments">
                    <h3 class="ss-ticket-att-title">Lampiran Referensi dari Dosen</h3>
                    <?php if (empty($ticketAttachments)): ?>
                        <p class="ss-ticket-att-empty">Tidak ada lampiran referensi dari dosen.</p>
                    <?php else: ?>
                        <ul class="ss-ticket-att-list">
                            <?php foreach ($ticketAttachments as $att): ?>
                                <?php
                                $attId = (int) ($att['id'] ?? 0);
                                $attName = (string) ($att['file_name'] ?? 'Lampiran');
                                $attSizeKb = !empty($att['file_size']) ? round((int) $att['file_size'] / 1024) . ' KB' : '';
                                $attUrl = base_url('/staff/permintaan-dosen/' . $fromRequestId . '/lampiran/' . $attId . '/download');
                                ?>
                                <li class="ss-ticket-att-item">
                                    <div class="ss-ticket-att-info">
                                        <span class="ss-ticket-att-name"><?= e($attName) ?></span>
                                        <?php if ($attSizeKb !== ''): ?>
                                            <span class="ss-ticket-att-size"><?= e($attSizeKb) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <a class="ss-ticket-att-download" href="<?= e($attUrl) ?>" target="_blank" rel="noopener">
                                        <?= $iconDownload ?><span>Unduh</span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <div class="ss-layout">
            <section class="ss-form">

                <!-- 1. Dokumen -->
                <div class="ss-section">
                    <div class="ss-heading">
                        <span class="ss-badge">1</span>
                        <h2 class="ss-title">Dokumen</h2>
                    </div>

                    <div class="ss-field">
                        <label class="ss-label" for="ssDocumentType">Jenis Dokumen <span class="ss-required">*</span></label>
                        <div class="ss-select-wrap">
                            <select name="document_type_id" id="ssDocumentType" class="ss-input ss-select has-overlay" aria-label="Jenis Dokumen">
                                <option value="">Pilih jenis dokumen</option>
                                <?php foreach ($documentTypes as $type): ?>
                                    <option value="<?= (int) $type['id'] ?>" data-category="<?= e($type['category']) ?>"<?= (int) $type['id'] === $selectedTypeId ? ' selected' : '' ?>><?= e($type['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="ss-select-display">
                                <span class="ss-select-name<?= $selectedTypeName === '' ? ' is-placeholder' : '' ?>" id="ssDocumentTypeName"><?= e($selectedTypeName !== '' ? $selectedTypeName : 'Pilih jenis dokumen') ?></span>
                            </div>
                            <span class="ss-select-chevron"><?= $iconChevron ?></span>
                        </div>
                        <p class="ss-error" id="ssDocumentTypeError"<?= empty($errors['document_type_id']) ? ' hidden' : '' ?>><?= e($errors['document_type_id'] ?? '') ?></p>
                    </div>

                    <div class="ss-field">
                        <label class="ss-label" for="ssTitle">Perihal <span class="ss-required">*</span></label>
                        <input type="text" name="title" id="ssTitle" class="ss-input<?= empty($errors['title']) ? '' : ' is-invalid' ?>"
                               maxlength="255" placeholder="Contoh: Surat Permohonan Kunjungan Industri"
                               value="<?= e($old['title'] ?? '') ?>">
                        <p class="ss-error" id="ssTitleError"<?= empty($errors['title']) ? ' hidden' : '' ?>><?= e($errors['title'] ?? '') ?></p>
                    </div>

                    <div class="ss-field" id="ssTemplateField"<?= $isSelectedLainnya ? ' hidden' : '' ?>>
                        <label class="ss-label" for="ssTemplate">Template <span class="ss-label-note">(opsional)</span></label>
                        <div class="ss-select-wrap">
                            <select name="template_id" id="ssTemplate" class="ss-input ss-select has-overlay" aria-label="Template">
                                <option value="">Pilih template (opsional)</option>
                                <?php foreach ($templates as $tpl): ?>
                                    <option value="<?= (int) $tpl['id'] ?>" data-version="v<?= (int) ($tpl['version'] ?? 1) ?>"<?= (string) $tpl['id'] === $oldTemplateId ? ' selected' : '' ?>><?= e($tpl['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="ss-select-display">
                                <span class="ss-select-name<?= $selectedTemplate === '' ? ' is-placeholder' : '' ?>" id="ssTemplateName"><?= e($selectedTemplate !== '' ? $selectedTemplate : 'Pilih template (opsional)') ?></span>
                                <span class="ss-select-tag" id="ssTemplateScope"<?= $selectedTemplate === '' ? ' hidden' : '' ?>><?= e($selectedTemplateVersion !== '' ? $selectedTemplateVersion : 'Template') ?></span>
                            </div>
                            <span class="ss-select-chevron"><?= $iconChevron ?></span>
                        </div>
                        <p class="ss-error" id="ssTemplateError"<?= ($isSelectedLainnya || empty($errors['template_id'])) ? ' hidden' : '' ?>><?= e($isSelectedLainnya ? '' : ($errors['template_id'] ?? '')) ?></p>
                        <div class="ss-hint-row">
                            <a class="ss-link is-disabled" id="ssTemplateDownload" href="#" aria-disabled="true"><?= $iconDownload ?><span>Unduh template untuk jenis ini</span></a>
                            <span class="ss-hint-text">Daftar template mengikuti jenis dokumen.</span>
                        </div>
                    </div>

                    <div class="ss-field">
                        <label class="ss-label" for="ssNotes">Catatan untuk penandatanganan <span class="ss-label-note">(opsional)</span></label>
                        <textarea name="notes" id="ssNotes" class="ss-input ss-input--area" maxlength="500"
                                  placeholder="Contoh: mohon ditandatangani sebelum 12 November."><?= e($old['notes'] ?? '') ?></textarea>
                        <p class="ss-error"<?= empty($errors['notes']) ? ' hidden' : '' ?>><?= e($errors['notes'] ?? '') ?></p>
                    </div>
                </div>

                <div class="ss-divider"></div>

                <!-- 2. Atas Nama -->
                <div class="ss-section">
                    <div class="ss-heading">
                        <span class="ss-badge">2</span>
                        <h2 class="ss-title">Atas Nama</h2>
                    </div>

                    <div class="ss-radio-grid" id="ssSubjectCards">
                        <?php foreach ($subjects as $key => [$name, $desc]): $on = $subjectType === $key; ?>
                            <label class="ss-radio-card<?= $on ? ' is-checked' : '' ?>" data-subject="<?= e($key) ?>">
                                <input type="radio" name="subject_type_choice" value="<?= e($key) ?>"<?= $on ? ' checked' : '' ?>>
                                <span class="ss-radio-top">
                                    <span class="ss-radio-icon"><?= $key === 'internal' ? $iconBuilding : ($key === 'mahasiswa' ? $iconCap : $iconUser) ?></span>
                                    <span class="ss-radio-circle"></span>
                                </span>
                                <div>
                                    <div class="ss-radio-title"><?= e($name) ?></div>
                                    <div class="ss-radio-desc"><?= e($desc) ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="ss-field" id="ssApplicantField"<?= $isInternal ? ' hidden' : '' ?>>
                        <label class="ss-label" id="ssApplicantLabel" for="ssApplicantInput"><?= e($applicantLabel) ?> <span class="ss-required">*</span></label>
                        <div class="ss-combo" id="ssApplicantCombo">
                            <span class="ss-combo-icon"><?= $iconSearch ?></span>
                            <input type="text" class="ss-input" id="ssApplicantInput" autocomplete="off"
                                   role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="ssApplicantList"
                                   placeholder="<?= e($applicantPlaceholder) ?>"
                                   value="<?= e($selectedApplicant['name'] ?? '') ?>">
                            <button type="button" class="ss-combo-clear" id="ssApplicantClear" aria-label="Hapus pemohon"<?= $selectedApplicant ? '' : ' hidden' ?>><?= $iconClose ?></button>
                            <button type="button" class="ss-combo-toggle" id="ssApplicantToggle" aria-label="Tampilkan daftar">
                                <?= $iconChevron ?>
                            </button>
                            <ul class="ss-combo-list" id="ssApplicantList" role="listbox" hidden></ul>
                        </div>
                        <p class="ss-applicant-meta" id="ssApplicantMeta"<?= $selectedApplicant ? '' : ' hidden' ?>><?= e($selectedApplicant['meta'] ?? '') ?></p>
                        <p class="ss-error" id="ssApplicantError"<?= empty($errors['applicant_id']) ? ' hidden' : '' ?>><?= e($errors['applicant_id'] ?? '') ?></p>
                    </div>
                </div>

                <div class="ss-divider"></div>

                <!-- 3. Alur Dokumen -->
                <div class="ss-section">
                    <div class="ss-heading">
                        <span class="ss-badge">3</span>
                        <h2 class="ss-title">Alur Dokumen</h2>
                    </div>

                    <p class="ss-error" id="ssFlowError"<?= empty($errors['route_steps']) ? ' hidden' : '' ?>><?= e($errors['route_steps'] ?? '') ?></p>

                    <div class="ss-flow-list">
                        <div class="ss-step ss-step--locked">
                            <div class="ss-step-left">
                                <div class="ss-step-num">1</div>
                                <div class="ss-step-info">
                                    <div class="ss-step-role">Diajukan — Staff TU (Anda)</div>
                                </div>
                            </div>
                            <div class="ss-step-right">
                                <span class="ss-step-auto"><?= $iconLock ?><span>Otomatis</span></span>
                            </div>
                        </div>
                        <div class="ss-flow-steps" id="ssFlowSteps"></div>
                    </div>

                    <button type="button" class="ss-add-step" id="ssAddStepBtn"><?= $iconPlus ?><span>Tambah Langkah</span></button>

                    <div class="ss-flow-status" id="ssFlowStatus"></div>
                </div>

                <div class="ss-divider"></div>

                <!-- 4. Unggah Dokumen -->
                <div class="ss-section">
                    <div class="ss-heading">
                        <span class="ss-badge">4</span>
                        <h2 class="ss-title">Unggah Dokumen</h2>
                    </div>

                    <div class="ss-field">
                        <label class="ss-label">Berkas PDF <span class="ss-required">*</span></label>
                        <div class="ss-dropzone<?= empty($errors['document']) ? '' : ' is-invalid' ?>" id="ssDropzone" role="button" tabindex="0" aria-label="Pilih berkas PDF">
                            <div class="ss-dropzone-text">
                                <p class="ss-dropzone-title">Seret berkas PDF ke sini atau <span>pilih berkas</span></p>
                            </div>
                        </div>
                        <input type="file" name="document" id="ssFileInput" class="ss-file-input" accept="application/pdf,.pdf">
                        <div class="ss-file-card" id="ssFileCard" hidden>
                            <div class="ss-file-icon"><?= $iconPdf ?></div>
                            <div class="ss-file-info">
                                <p class="ss-file-name" id="ssFileName"></p>
                                <p class="ss-file-size" id="ssFileSize">—</p>
                            </div>
                            <div class="ss-file-side">
                                <span class="ss-file-ok" id="ssFileBadge">Berkas sesuai</span>
                                <button type="button" class="ss-file-replace" id="ssFileReplace">Ganti berkas</button>
                                <button type="button" class="ss-file-remove" id="ssFileRemove" aria-label="Hapus berkas"><?= $iconClose ?></button>
                            </div>
                        </div>
                        <p class="ss-error" id="ssFileError"<?= empty($errors['document']) ? ' hidden' : '' ?>><?= e($errors['document'] ?? '') ?></p>
                        <div class="ss-marker" id="ssMarkerBox" hidden>
                            <p class="ss-marker-title" id="ssMarkerTitle"></p>
                            <div class="ss-marker-tags" id="ssMarkerTags"></div>
                        </div>
                        <p class="ss-help">Format PDF, maksimal 10 MB.</p>
                    </div>

                    <div class="ss-check<?= !empty($errors['declaration']) ? ' has-error is-invalid' : '' ?>" id="ssDeclarationBox">
                        <input type="checkbox" name="declaration" id="ssDeclaration" value="1"<?= empty($old['declaration']) ? '' : ' checked' ?>>
                        <label for="ssDeclaration">Saya menyatakan isi dokumen sudah benar dan alur penandatangan sudah sesuai.</label>
                    </div>
                    <p class="ss-error" id="ssDeclarationError"<?= empty($errors['declaration']) ? ' hidden' : '' ?>><?= e($errors['declaration'] ?? '') ?></p>
                </div>

                <?php
                $cancelUrl = ($fromRequestId > 0 && !empty($requestTicket))
                    ? base_url('/staff/permintaan-dosen/' . $fromRequestId)
                    : base_url('/staff/pengajuan-saya/dalam-proses');
                ?>
                <div class="ss-footer">
                    <a class="ss-btn-cancel" href="<?= e($cancelUrl) ?>">Batal</a>
                    <button type="submit" class="ss-btn-submit" id="ssSubmitBtn">
                        <?= $iconSend ?><span>Ajukan Dokumen</span>
                    </button>
                </div>
            </section>

            <aside class="ss-side">
                <div class="ss-card ss-card--flow">
                    <h3 class="ss-card-title">Pratinjau Alur</h3>
                    <p class="ss-card-sub">Sesuai pengaturan <?= e(format_unit_label($prodiName, ($staff['unit_type'] ?? 'prodi') === 'jurusan' ? 'Jurusan' : 'Prodi')) ?></p>
                    <div class="ss-timeline" id="ssTimeline"></div>
                </div>

                <div class="ss-card">
                    <p class="ss-submitter-eyebrow">Diajukan oleh</p>
                    <div class="ss-submitter-row">
                        <span class="ss-avatar"><?= e($initials !== '' ? $initials : 'ST') ?></span>
                        <div>
                            <p class="ss-submitter-name"><?= e($staff['name']) ?></p>
                            <p class="ss-submitter-role"><?= e($staff['role_label']) ?> · <?= e($prodiName) ?></p>
                        </div>
                    </div>
                    <div class="ss-submitter-foot">
                        <span class="ss-submitter-foot-label">Atas nama:</span>
                        <span class="ss-submitter-foot-value" id="ssPreviewApplicant"><?= e($previewApplicant) ?></span>
                    </div>
                </div>
            </aside>
        </div>
    </form>

    <!-- Modal: tambah langkah -->
    <div class="ss-modal" id="ssAddStepModal" hidden role="dialog" aria-modal="true" aria-labelledby="ssAddStepTitle">
        <div class="ss-modal-card">
            <div class="ss-modal-head">
                <h2 class="ss-modal-title" id="ssAddStepTitle">Tambah Langkah</h2>
                <button type="button" class="ss-modal-close" data-ss-close aria-label="Tutup">&times;</button>
            </div>
            <div class="ss-modal-body">
                <div class="ss-field">
                    <label class="ss-label" for="ssModalPosition">Jabatan</label>
                    <select id="ssModalPosition" class="ss-input"></select>
                    <p class="ss-modal-hint" id="ssModalHolder"></p>
                </div>
                <div class="ss-field" id="ssModalDosenField" hidden>
                    <label class="ss-label" for="ssModalDosen">Pilih Dosen <span class="ss-required">*</span></label>
                    <select id="ssModalDosen" class="ss-input"></select>
                </div>
                <div class="ss-field">
                    <label class="ss-label" for="ssModalAction">Tindakan</label>
                    <select id="ssModalAction" class="ss-input">
                        <option value="sign">Tanda Tangan</option>
                        <option value="approve">ACC</option>
                    </select>
                </div>
            </div>
            <div class="ss-modal-foot">
                <button type="button" class="ss-btn-cancel" data-ss-close>Batal</button>
                <button type="button" class="ss-btn-submit" id="ssModalConfirm">Tambahkan</button>
            </div>
        </div>
    </div>

    <!-- Modal: konfirmasi pengajuan -->
    <div class="ss-modal" id="ssConfirmModal" hidden role="dialog" aria-modal="true" aria-labelledby="ssConfirmTitle">
        <div class="ss-modal-card">
            <div class="ss-modal-head">
                <h2 class="ss-modal-title" id="ssConfirmTitle">Konfirmasi Pengajuan</h2>
                <button type="button" class="ss-modal-close" data-ss-close aria-label="Tutup">&times;</button>
            </div>
            <div class="ss-modal-body">
                <p class="ss-modal-eyebrow">Alur persetujuan</p>
                <div class="ss-modal-flow" id="ssConfirmFlow"></div>
                <dl class="ss-detail">
                    <dt>Perihal</dt>
                    <dd id="ssConfirmTitleText">-</dd>
                    <dt>Atas nama</dt>
                    <dd id="ssConfirmApplicant">-</dd>
                </dl>
                <p class="ss-modal-warning">Setelah diajukan, dokumen akan langsung dikirim ke langkah pertama. Anda tetap dapat menyesuaikan alur atau menarik pengajuan selama dokumen belum selesai.</p>
            </div>
            <div class="ss-modal-foot">
                <button type="button" class="ss-btn-cancel" data-ss-close>Periksa Lagi</button>
                <button type="button" class="ss-btn-submit" id="ssConfirmSubmit">Ya, Ajukan</button>
            </div>
        </div>
    </div>
</div>

<script id="ssConfig" type="application/json"><?= json_encode($jsConfig, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/staff-submission.js')) ?>"></script>
