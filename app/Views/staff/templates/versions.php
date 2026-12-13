<?php
$tplName = $template['name'] ?? '-';
$tplId = (int) ($template['id'] ?? $templateId);
$canManage = isset($canEditTemplate)
    ? (bool) $canEditTemplate
    : (isset($canManageTemplate) ? (bool) $canManageTemplate : true);

$activeVersion = null;
$maxVerNum = 0;
foreach ($versions as $v) {
    $num = (int) ($v['version_number'] ?? 0);
    if ($num > $maxVerNum) {
        $maxVerNum = $num;
    }
    if ((int) ($v['is_active'] ?? 0) === 1 && $activeVersion === null) {
        $activeVersion = $v;
    }
}
$activeVerString = $activeVersion ? ($activeVersion['version_string'] ?? ('v' . ($activeVersion['version_number'] ?? '1.0'))) : 'v1.0';
$suggestedNextVersion = 'v' . ($maxVerNum > 0 ? ($maxVerNum + 1) . '.0' : '1.0');
?>

<style>
@media (max-width: 768px) {
    .staff-page-header {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 12px !important;
    }
    .staff-page-header .staff-header-actions {
        width: 100%;
        display: flex;
        flex-wrap: wrap;
        gap: 8px !important;
    }
    .staff-page-header .staff-header-actions > a,
    .staff-page-header .staff-header-actions > button {
        flex: 1 1 auto;
        justify-content: center;
    }
    .version-file-info {
        flex-wrap: wrap;
        min-width: 0;
        width: 100%;
    }
    .version-filename {
        word-break: break-all;
    }
    .version-actions-row > form,
    .version-actions-row > a {
        flex: 1 1 auto;
    }
    .version-actions-row .btn-activate-version,
    .version-actions-row .btn-download-version {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 576px) {
    .modal-signet-overlay {
        padding: 10px !important;
        align-items: flex-end !important;
    }
    .modal-signet-dialog {
        padding: 16px !important;
        max-height: 92dvh !important;
    }
    .modal-signet-footer {
        flex-direction: column-reverse !important;
        align-items: stretch !important;
    }
    .modal-signet-footer > button {
        width: 100% !important;
        justify-content: center !important;
    }
}
</style>

<div class="staff-queue-container" style="padding-bottom: 48px;">
    <!-- Page Header (Figma #268:794 — Screenshot 78) -->
    <div class="staff-page-header" style="align-items: center; margin-bottom: 24px;">
        <div>
            <h1 class="staff-page-title">
                <?= e($tplName) ?>
            </h1>
            <p class="staff-page-subtitle" style="margin: 0;">Riwayat Versi Update</p>
        </div>
        <div class="staff-header-actions" style="gap: 12px;">
            <a href="<?= base_url('/staff/templates') ?>" class="btn-back-shadow">
                <svg width="14" height="12" viewBox="0 0 14 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M13 6H1M1 6L6 1M1 6L6 11" stroke="#0B1C30" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Kembali</span>
            </a>
            <?php if ($canManage): ?>
            <button type="button" class="btn-staff-primary" id="btn-open-upload-version-page">
                <svg width="12" height="12" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6.5 9V1.5M6.5 1.5L3.5 4.5M6.5 1.5L9.5 4.5M1.5 11.5H11.5" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Unggah Versi Baru</span>
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Version Cards Stack (Figma #268:794) -->
    <div class="version-cards-stack">
        <?php if (empty($versions)): ?>
            <div class="version-card-inactive" style="text-align: center; padding: 40px 24px;">
                <p style="font-size: 15px; font-weight: 600; color: #0B1F3A; margin: 0 0 6px 0;">Belum ada riwayat versi</p>
                <p style="font-size: 13px; color: #6F787E; margin: 0;">Unggah versi pertama berkas template untuk mulai melacak pembaruan.</p>
            </div>
        <?php else: ?>
        <?php foreach ($versions as $v): ?>
            <?php
            $isActive = (int) ($v['is_active'] ?? 0) === 1;
            $verString = $v['version_string'] ?? ('v' . ($v['version_number'] ?? '1') . '.0');
            $createdDate = $v['created_at_formatted'] ?? \App\Models\DocumentTemplateVersion::formatIndonesianDate($v['created_at'] ?? null);
            $uploader = !empty($v['uploader_name']) ? $v['uploader_name'] : '-';
            $notes = $v['change_notes'] ?? '-';
            $fileName = !empty($v['file_name']) ? $v['file_name'] : '-';
            $fileSize = (int) ($v['file_size_kb'] ?? 0);
            $versionId = (int) ($v['id'] ?? 0);
            ?>

            <div class="<?= $isActive ? 'version-card-active' : 'version-card-inactive' ?>">
                <div class="version-card-header">
                    <div class="version-tag-row">
                        <span class="version-number-title"><?= e($verString) ?></span>
                        <?php if ($isActive): ?>
                            <span class="badge-active-version">
                                <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="6" cy="6" r="5" stroke="#15803D" stroke-width="1.2"/>
                                    <path d="M3.8 6L5.3 7.5L8.2 4.5" stroke="#15803D" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Versi aktif</span>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="version-uploader-date">
                        <?= e($createdDate) ?> · oleh <?= e($uploader) ?>
                    </div>
                </div>

                <div class="version-change-notes" style="max-width: 540px;">
                    <?= nl2br(e($notes)) ?>
                </div>

                <div class="version-file-strip">
                    <div class="version-file-info">
                        <?php if ($isActive): ?>
                            <svg width="14" height="17" viewBox="0 0 14 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M8.5 1H2.5C1.4 1 0.5 1.9 0.5 3V14.3333C0.5 15.4333 1.4 16.3333 2.5 16.3333H11.1667C12.2667 16.3333 13.1667 15.4333 13.1667 14.3333V5.66667L8.5 1Z" stroke="#0C7D9E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M8.5 1V5.66667H13.1667" stroke="#0C7D9E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M3.5 9.5H10M3.5 12H7.5" stroke="#0C7D9E" stroke-width="1.3" stroke-linecap="round"/>
                            </svg>
                        <?php else: ?>
                            <svg width="14" height="17" viewBox="0 0 14 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M8.5 1H2.5C1.4 1 0.5 1.9 0.5 3V14.3333C0.5 15.4333 1.4 16.3333 2.5 16.3333H11.1667C12.2667 16.3333 13.1667 15.4333 13.1667 14.3333V5.66667L8.5 1Z" stroke="#6F787E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M8.5 1V5.66667H13.1667" stroke="#6F787E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M3.5 9.5H10M3.5 12H7.5" stroke="#6F787E" stroke-width="1.3" stroke-linecap="round"/>
                            </svg>
                        <?php endif; ?>
                        <span class="version-filename"><?= e($fileName) ?></span>
                        <span class="version-filesize">· <?= $fileSize ?> KB</span>
                        <?php if (!empty($v['preview_pdf_path'])): ?>
                            <span style="display: inline-block; padding: 2px 7px; border-radius: 4px; background: #DCFCE7; color: #166534; font-size: 11px; font-weight: 600;">+ Preview PDF</span>
                        <?php endif; ?>
                    </div>

                    <div class="version-actions-row">
                        <?php if (!$isActive && $canManage): ?>
                            <form method="POST" action="<?= base_url('/staff/templates/' . $tplId . '/versions/' . $versionId . '/activate') ?>" style="margin: 0;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-activate-version">
                                    <svg width="13" height="13" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M1.5 6.5C1.5 3.73858 3.73858 1.5 6.5 1.5C9.26142 1.5 11.5 3.73858 11.5 6.5C11.5 9.26142 9.26142 11.5 6.5 11.5C4.65 11.5 3.04 10.49 2.18 9" stroke="#475569" stroke-width="1.3" stroke-linecap="round"/>
                                        <path d="M1.5 4V6.5H4" stroke="#475569" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span>Jadikan versi aktif</span>
                                </button>
                            </form>
                        <?php endif; ?>

                        <a href="<?= base_url('/staff/templates/' . $tplId . '/versions/' . $versionId . '/download') ?>" class="btn-download-version <?= $isActive ? 'active-version' : 'inactive-version' ?>">
                            <svg width="11" height="11" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M6 1.5V8.25M6 8.25L3.375 5.625M6 8.25L8.625 5.625M1.5 10.5H10.5" stroke="<?= $isActive ? '#0C7D9E' : '#475569' ?>" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Unduh</span>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php if ($canManage): ?>
<!-- Modal Unggah versi baru (Figma #281:4669 — Screenshot 106) -->
<div id="modal-upload-version-page" class="modal-signet-overlay" style="display: none;">
    <div class="modal-signet-dialog" style="max-width: 560px; padding: 28px 32px; border-radius: 8px;">
        <div class="modal-signet-header" style="margin-bottom: 18px;">
            <div>
                <h3 class="modal-signet-title" style="font-size: 20px; font-weight: 700; color: #0B1C30;">Unggah versi baru</h3>
                <p class="modal-signet-subtitle" style="font-size: 13px; color: #6F787E; margin-top: 4px;">
                    <?= e($tplName) ?> · versi aktif saat ini <?= e($activeVerString) ?>
                </p>
            </div>
            <button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button>
        </div>

        <form method="POST" action="<?= base_url('/staff/templates/' . $tplId . '/versions/upload') ?>" enctype="multipart/form-data" onsubmit="return validateUploadVersionPageForm(event)">
            <?= csrf_field() ?>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <!-- File Box -->
                <div style="border: 1px solid #E2E8F0; border-radius: 8px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #FFFFFF;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <div class="staff-doc-icon-box" style="width: 36px; height: 36px; min-width: 36px; background: #E6F4F8; border-radius: 8px;">
                            <svg width="14" height="17" viewBox="0 0 14 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M8.5 1H2.5C1.4 1 0.5 1.9 0.5 3V14.3333C0.5 15.4333 1.4 16.3333 2.5 16.3333H11.1667C12.2667 16.3333 13.1667 15.4333 13.1667 14.3333V5.66667L8.5 1Z" stroke="#00637E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M8.5 1V5.66667H13.1667" stroke="#00637E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div style="min-width: 0;">
                            <div id="version-page-file-name" style="font-size: 13px; font-weight: 600; color: #0F172A; word-break: break-word;">Belum ada berkas dipilih</div>
                            <div id="version-page-file-size" style="font-size: 11px; color: #94A3B8; margin-top: 2px;">Format DOCX atau PDF, maksimal 5 MB</div>
                        </div>
                    </div>
                    <div style="flex-shrink: 0;">
                        <button type="button" onclick="document.getElementById('input-file-version-page').click()" style="background: none; border: none; color: #0C7D9E; font-size: 12px; font-weight: 600; cursor: pointer; padding: 0;">
                            Pilih berkas
                        </button>
                        <input type="file" id="input-file-version-page" name="template_file" accept=".docx,.pdf" style="display: none;" onchange="handleFileVersionSelectPage(this)">
                    </div>
                </div>

                <!-- Berkas Pratinjau PDF Opsional -->
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px;">Berkas Pratinjau PDF (Opsional)</label>
                    <input type="file" name="preview_pdf_file" accept=".pdf" style="width: 100%; padding: 9px 12px; border: 1px solid #DDE3EC; border-radius: 6px; font-size: 13px; color: #0F172A; background: #FFFFFF;">
                    <div style="font-size: 11px; color: #94A3B8; margin-top: 4px;">Jika versi baru berformat DOCX, unggah file PDF-nya agar pratinjau langsung tetap tersedia.</div>
                </div>

                <!-- Penanda sistem versi aktif -->
                <?php $currentPlaceholders = is_array($template['system_placeholders'] ?? null) ? $template['system_placeholders'] : []; ?>
                <div>
                    <div style="font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 8px;">Penanda sistem versi aktif</div>
                    <?php if (!empty($currentPlaceholders)): ?>
                        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                            <?php foreach ($currentPlaceholders as $tag): ?>
                                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; background: #F1F5FA; border-radius: 4px; font-family: 'IBM Plex Mono', monospace; font-size: 12px; color: #334155;">
                                    <svg width="10" height="12" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect x="1" y="5" width="8" height="6" rx="1" stroke="#475569" stroke-width="1.2"/>
                                        <path d="M2.8 5V3.4C2.8 2.18 3.78 1.2 5 1.2C6.22 1.2 7.2 2.18 7.2 3.4V5" stroke="#475569" stroke-width="1.2"/>
                                    </svg>
                                    <span><?= e((string) $tag) ?></span>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div style="background: #F0F9FC; border: 1px solid #BAE6FD; border-radius: 6px; padding: 9px 12px; display: flex; align-items: center; gap: 8px; font-size: 12px; color: #0C5068;">
                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                            <circle cx="7" cy="7" r="6" stroke="#0C7D9E" stroke-width="1.2"/>
                            <path d="M7 6.3V9.8M7 4.4H7.007" stroke="#0C7D9E" stroke-width="1.2" stroke-linecap="round"/>
                        </svg>
                        <span>Penanda sistem pada berkas DOCX versi baru akan dipindai otomatis saat diunggah.</span>
                    </div>
                </div>

                <!-- Nomor versi -->
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px;">Nomor versi</label>
                    <input type="text" name="version_string" value="<?= e($suggestedNextVersion) ?>" readonly style="width: 100%; padding: 10px 14px; background: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 6px; font-size: 14px; color: #0F172A; font-family: inherit;">
                    <div style="font-size: 11px; color: #94A3B8; margin-top: 4px;">Dibuat otomatis.</div>
                </div>

                <!-- Catatan perubahan * -->
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                        Catatan perubahan <span style="color: #DC2626;">*</span>
                    </label>
                    <textarea name="change_notes" rows="3" required placeholder="Jelaskan perubahan template pada versi ini..." style="width: 100%; padding: 10px 14px; border: 1px solid #DDE3EC; border-radius: 6px; font-size: 13px; color: #0F172A; font-family: inherit; outline: none; resize: vertical;"></textarea>
                    <div style="font-size: 11px; color: #94A3B8; margin-top: 4px;">Catatan ditampilkan di riwayat dan dikirim ke Staff TU lain bila opsi pemberitahuan dicentang.</div>
                </div>

                <!-- Checkbox Beri Tahu -->
                <label style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 500; color: #334155; cursor: pointer;">
                    <input type="checkbox" name="notify_staff" value="1" checked style="width: 15px; height: 15px; accent-color: #0C7D9E;">
                    <span>Beri tahu rekan Staff TU dalam cakupan template ini.</span>
                </label>
            </div>

            <div class="modal-signet-footer" style="border-top: 1px solid #EEF2F6; padding-top: 16px; margin-top: 18px;">
                <button type="button" data-close-modal style="background: none; border: none; padding: 8px 14px; font-size: 13px; font-weight: 600; color: #334155; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" style="padding: 9px 16px; background: #0C7D9E; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; color: #FFFFFF; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <svg width="12" height="14" viewBox="0 0 12 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 1H2.5C1.67 1 1 1.67 1 2.5V11.5C1 12.33 1.67 13 2.5 13H9.5C10.33 13 11 12.33 11 11.5V5L7 1Z" stroke="white" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M7 1V5H11" stroke="white" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Unggah Versi Baru</span>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnOpenModal = document.getElementById('btn-open-upload-version-page');
    const modal = document.getElementById('modal-upload-version-page');

    if (btnOpenModal && modal) {
        btnOpenModal.addEventListener('click', function() {
            modal.style.display = 'flex';
        });
    }

    document.querySelectorAll('[data-close-modal]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (modal) modal.style.display = 'none';
        });
    });

    window.addEventListener('click', function(e) {
        if (e.target === modal) modal.style.display = 'none';
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal && modal.style.display === 'flex') {
            modal.style.display = 'none';
        }
    });
});

function validateUploadVersionPageForm(event) {
    const fileInput = document.getElementById('input-file-version-page');
    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
        if (event) event.preventDefault();
        alert('Berkas template versi baru wajib dipilih terlebih dahulu.');
        return false;
    }
    return true;
}

function handleFileVersionSelectPage(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const nameEl = document.getElementById('version-page-file-name');
        const sizeEl = document.getElementById('version-page-file-size');
        if (nameEl) nameEl.textContent = file.name;
        if (sizeEl) {
            const kb = Math.max(1, Math.round(file.size / 1024));
            sizeEl.textContent = kb + ' KB';
        }
    }
}
</script>
