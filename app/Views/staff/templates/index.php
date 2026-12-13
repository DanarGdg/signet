<?php
$currentCategory = $category ?? 'Semua';
$searchQuery = $search ?? '';
$unitLabel = !empty($unitName) ? $unitName : 'Unit Akademik Anda';
$canCreateTemplate = isset($canCreateTemplate) ? (bool) $canCreateTemplate : true;
?>

<style>
@media (max-width: 768px) {
    .staff-templates-table-wrap {
        border: none !important;
        background: transparent !important;
        overflow-x: visible !important;
    }
    .staff-templates-table {
        min-width: 0 !important;
        width: 100% !important;
        display: block;
    }
    .staff-templates-table thead {
        display: none;
    }
    .staff-templates-table tbody {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .staff-templates-table tbody tr {
        display: block;
        background: #FFFFFF;
        border: 1px solid #DDE3EC !important;
        border-radius: 8px;
        padding: 14px;
    }
    .staff-templates-table tbody td {
        display: block;
        width: 100%;
        padding: 6px 0 !important;
        text-align: left !important;
        border: none !important;
    }
    .staff-templates-table tbody td:first-child {
        padding-top: 0 !important;
        padding-bottom: 10px !important;
        border-bottom: 1px solid #EEF2F6 !important;
        margin-bottom: 6px;
    }
    .staff-templates-table .staff-template-sub-row {
        flex-wrap: wrap;
        gap: 6px;
    }
    .staff-templates-table .staff-actions-group {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        justify-content: flex-start !important;
        gap: 8px !important;
        width: 100%;
        padding-top: 8px;
        border-top: 1px solid #EEF2F6;
        margin-top: 4px;
    }
    .staff-templates-table .btn-unduh-teal {
        flex: 1 1 auto;
        justify-content: center;
    }
    .staff-templates-table .btn-template-preview,
    .staff-templates-table .btn-template-kebab {
        flex: 0 0 36px;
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
        border-radius: 10px 10px 6px 6px !important;
    }
    .modal-signet-footer {
        flex-direction: column-reverse !important;
        align-items: stretch !important;
    }
    .modal-signet-footer > button,
    .modal-signet-footer > a {
        width: 100% !important;
        justify-content: center !important;
    }
    #add-file-filled-state > div {
        flex-wrap: wrap !important;
    }
}
</style>

<div class="staff-queue-container" style="padding-bottom: 48px;">
    <!-- Page Header (Figma #276:414) -->
    <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 24px;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
            <div>
                <h1 class="staff-page-title">Template Surat</h1>
                <p class="staff-page-subtitle" style="margin-bottom: 0;">Format surat yang dipakai Staff TU saat pengajuan dokumen. Dibagikan ke semua Staff TU <?= e($unitLabel) ?>.</p>
            </div>
            <?php if ($canCreateTemplate): ?>
            <div class="staff-header-actions">
                <button type="button" class="btn-staff-primary" id="btn-open-add-template">
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 1V11M1 6H11" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Tambah Template</span>
                </button>
            </div>
            <?php endif; ?>
        </div>
        <div class="staff-accent-line"></div>
    </div>

    <!-- Main Outer Card Wrapper (Figma #276:505) -->
    <div class="staff-card-wrapper">
        <!-- Filter & Search Bar inside Card (Figma #276:508) -->
        <form method="GET" action="<?= base_url('/staff/templates') ?>" class="staff-filter-bar" style="margin-bottom: 24px;">
            <div class="staff-search-input-wrapper">
                <svg class="staff-search-icon" width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6.875 11.875C9.63642 11.875 11.875 9.63642 11.875 6.875C11.875 4.11358 9.63642 1.875 6.875 1.875C4.11358 1.875 1.875 4.11358 1.875 6.875C1.875 9.63642 4.11358 11.875 6.875 11.875Z" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M13.125 13.125L10.4062 10.4062" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <input type="text" name="search" value="<?= e($searchQuery) ?>" placeholder="Cari nama atau berkas template" class="staff-search-input">
            </div>

            <div class="staff-filter-dropdown-wrapper" style="width: 264px;">
                <span class="staff-filter-label" style="font-size: 14px; color: #5B6B82;">Kategori</span>
                <select name="category" onchange="this.form.submit()" class="staff-filter-select" style="font-size: 14px; font-weight: 400; color: #0B1F3A;">
                    <?php foreach (\App\Models\DocumentTemplate::getStaffCatalogFilterOptions() as $optionLabel): ?>
                        <option value="<?= e($optionLabel) ?>" <?= $currentCategory === $optionLabel ? 'selected' : '' ?>><?= e($optionLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>

        <!-- Table Rounded Container (Figma #276:519) -->
        <div class="table-responsive staff-templates-table-wrap" style="border: 1px solid #DDE3EC; border-radius: 4px; overflow-x: auto; background: #FFFFFF;">
            <table class="staff-table staff-templates-table" style="min-width: 100%; width: 100%;">
                <thead>
                    <tr style="background: #F1F5FA; border-bottom: 1px solid #DDE3EC;">
                        <th style="padding: 12px 16px 12px 24px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase;">TEMPLATE</th>
                        <th style="padding: 12px 12px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: center; white-space: nowrap;">VERSI</th>
                        <th style="padding: 12px 12px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: center; white-space: nowrap;">PENANDA</th>
                        <th style="padding: 12px 16px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; white-space: nowrap;">DIPERBARUI</th>
                        <th style="padding: 12px 24px 12px 12px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: right; white-space: nowrap; width: 1%;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($templates)): ?>
                        <tr>
                            <td colspan="5" style="padding: 48px 24px; text-align: center; color: #6F787E;">
                                Tidak ada template surat yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($templates as $idx => $t): ?>
                            <?php
                            $tplId = (int) ($t['id'] ?? ($idx + 1));
                            $tplName = $t['name'] ?? '-';
                            $fileName = $t['file_name'] ?? '-';
                            $version = $t['version'] ?? '-';
                            $categoryBadge = $t['category_badge'] ?? 'Umum';
                            $placeholdersCount = (int) ($t['placeholders_count'] ?? 0);
                            $updatedAt = $t['updated_at_formatted'] ?? ($t['updated_at'] ?? '-');
                            $updatedBy = $t['uploader_name'] ?? ($t['updated_by'] ?? '-');
                            $isLast = ($idx === count($templates) - 1);
                            $unitScopeType = strtolower(trim((string) ($t['unit_scope_type'] ?? '')));
                            $unitScopeLabel = trim((string) ($t['unit_scope_label'] ?? ''));
                            if ($unitScopeLabel === '' && array_key_exists('academic_unit_id', $t)) {
                                $tplUnitIdVal = $t['academic_unit_id'] !== null ? (int) $t['academic_unit_id'] : null;
                                $tplUnitTypeVal = isset($t['academic_unit_type']) ? (string) $t['academic_unit_type'] : null;
                                $unitScopeLabel = \App\Models\DocumentTemplate::resolveUnitScopeLabel(
                                    $tplUnitIdVal,
                                    isset($t['academic_unit_name']) ? (string) $t['academic_unit_name'] : null,
                                    $tplUnitTypeVal
                                );
                                if ($unitScopeType === '') {
                                    $unitScopeType = $tplUnitIdVal === null ? 'global' : (strtolower(trim((string) $tplUnitTypeVal)) ?: 'unit');
                                }
                            }
                            $unitScopeClass = match ($unitScopeType) {
                                'jurusan' => 'badge-unit-scope badge-unit-scope-jurusan',
                                'prodi'   => 'badge-unit-scope badge-unit-scope-prodi',
                                'global'  => 'badge-unit-scope badge-unit-scope-global',
                                default   => 'badge-unit-scope',
                            };
                            ?>
                            <tr style="<?= $isLast ? 'border-bottom: none;' : 'border-bottom: 1px solid #DDE3EC;' ?>">
                                <!-- Column 1: TEMPLATE -->
                                <td style="padding: 18px 24px; vertical-align: middle;">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div class="staff-doc-icon-box">
                                            <svg width="14" height="17" viewBox="0 0 14 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M8.5 1H2.5C1.96957 1 1.46086 1.21071 1.08579 1.58579C0.710714 1.96086 0.5 2.46957 0.5 3V14.3333C0.5 14.8638 0.710714 15.3725 1.08579 15.7475C1.46086 16.1226 1.96957 16.3333 2.5 16.3333H11.1667C11.6971 16.3333 12.2058 16.1226 12.5809 15.7475C12.956 15.3725 13.1667 14.8638 13.1667 14.3333V5.66667L8.5 1Z" stroke="#00637E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M8.5 1V5.66667H13.1667" stroke="#00637E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M3.83334 9.66667H9.83334" stroke="#00637E" stroke-width="1.3" stroke-linecap="round"/>
                                                <path d="M3.83334 12.3333H7.83334" stroke="#00637E" stroke-width="1.3" stroke-linecap="round"/>
                                            </svg>
                                        </div>
                                        <div class="staff-template-meta">
                                            <div class="staff-template-title-row">
                                                <a href="<?= base_url('/staff/templates/' . $tplId . '/versions') ?>" class="staff-template-name" style="text-decoration: none;">
                                                    <?= e($tplName) ?>
                                                </a>
                                            </div>
                                            <div class="staff-template-sub-row">
                                                <span class="badge-cat-pill"><?= e($categoryBadge) ?></span>
                                                <?php if ($unitScopeLabel !== ''): ?>
                                                    <span class="<?= e($unitScopeClass) ?>"><?= e($unitScopeLabel) ?></span>
                                                <?php endif; ?>
                                                <?php if ((int) ($t['is_active'] ?? 1) === 0): ?>
                                                    <span class="badge-template-inactive">Nonaktif</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Column 2: VERSI -->
                                <td style="padding: 18px 16px; vertical-align: middle; text-align: center;">
                                    <span class="staff-version-pill"><?= e($version) ?></span>
                                </td>

                                <!-- Column 3: PENANDA -->
                                <td style="padding: 18px 16px; vertical-align: middle; text-align: center;">
                                    <span class="staff-penanda-badge">
                                        <svg width="10" height="12" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <rect x="1" y="5" width="8" height="6" rx="1.2" fill="#334155"/>
                                            <path d="M2.8 5V3.4C2.8 2.18497 3.78497 1.2 5 1.2C6.21503 1.2 7.2 2.18497 7.2 3.4V5" stroke="#334155" stroke-width="1.3"/>
                                        </svg>
                                        <span><?= $placeholdersCount ?> penanda</span>
                                    </span>
                                </td>

                                <!-- Column 4: DIPERBARUI -->
                                <td style="padding: 18px 16px; vertical-align: middle;">
                                    <div class="staff-updated-time"><?= e($updatedAt) ?></div>
                                    <div class="staff-updated-uploader">oleh <?= e($updatedBy) ?></div>
                                </td>

                                <!-- Column 5: AKSI -->
                                <td style="padding: 18px 24px 18px 12px; vertical-align: middle; text-align: right; white-space: nowrap;">
                                    <?php
                                    $canEditRow = array_key_exists('can_edit', $t)
                                        ? !empty($t['can_edit'])
                                        : (!array_key_exists('can_manage', $t) || !empty($t['can_manage']));
                                    $canDeleteRow = array_key_exists('can_delete', $t)
                                        ? !empty($t['can_delete'])
                                        : (!array_key_exists('can_manage', $t) || !empty($t['can_manage']));
                                    $canToggleActiveRow = array_key_exists('can_toggle_active', $t)
                                        ? !empty($t['can_toggle_active'])
                                        : $canDeleteRow;
                                    $nextVerAttr = (string) ($t['next_version'] ?? ('v' . (((int) ($t['version_number'] ?? 1)) + 1) . '.0'));
                                    $tplUnitIdAttr = !empty($t['academic_unit_id']) ? (int) $t['academic_unit_id'] : 0;
                                    $kebabMenuId = 'template-kebab-menu-' . $tplId;
                                    ?>
                                    <div class="staff-actions-group">
                                        <!-- Unduh (Aksi Primer) -->
                                        <a href="<?= base_url('/staff/templates/' . $tplId . '/download') ?>" class="btn-unduh-teal">
                                            <svg width="11" height="11" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M6 1.5V8.25M6 8.25L3.375 5.625M6 8.25L8.625 5.625M1.5 10.5H10.5" stroke="white" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <span>Unduh</span>
                                        </a>

                                        <?php if (!empty($t['can_preview_inline'])): ?>
                                        <!-- Preview PDF (Ikon Mata Saja) -->
                                        <a href="<?= base_url('/staff/templates/' . $tplId . '/preview') ?>" target="_blank" rel="noopener noreferrer" class="btn-icon-square btn-template-preview" title="Pratinjau PDF" aria-label="Pratinjau PDF <?= e($tplName) ?>">
                                            <svg width="15" height="15" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                <path d="M1.333 8C1.333 8 3.667 3.333 8 3.333C12.333 3.333 14.667 8 14.667 8C14.667 8 12.333 12.667 8 12.667C3.667 12.667 1.333 8 1.333 8Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                                <circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.4"/>
                                            </svg>
                                        </a>
                                        <?php endif; ?>

                                        <!-- Menu Aksi Kebab (⋮) -->
                                        <div class="template-kebab-wrap">
                                            <button type="button"
                                                    class="btn-icon-square btn-template-kebab"
                                                    aria-haspopup="menu"
                                                    aria-expanded="false"
                                                    aria-controls="<?= e($kebabMenuId) ?>"
                                                    data-kebab-target="<?= e($kebabMenuId) ?>"
                                                    title="Aksi lainnya"
                                                    aria-label="Aksi lainnya untuk <?= e($tplName) ?>">
                                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                    <circle cx="8" cy="3.25" r="1.25" fill="currentColor"/>
                                                    <circle cx="8" cy="8" r="1.25" fill="currentColor"/>
                                                    <circle cx="8" cy="12.75" r="1.25" fill="currentColor"/>
                                                </svg>
                                            </button>
                                            <div id="<?= e($kebabMenuId) ?>" class="template-kebab-menu" role="menu" aria-hidden="true" hidden>
                                                <a href="<?= base_url('/staff/templates/' . $tplId . '/versions') ?>" class="template-kebab-item" role="menuitem">
                                                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                        <path d="M7 12.25C9.8995 12.25 12.25 9.8995 12.25 7C12.25 4.1005 9.8995 1.75 7 1.75C4.1005 1.75 1.75 4.1005 1.75 7C1.75 9.8995 4.1005 12.25 7 12.25Z" stroke="currentColor" stroke-width="1.3"/>
                                                        <path d="M7 4.375V7L8.75 8.75" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    <span>Riwayat Versi</span>
                                                </a>

                                                <?php if ($canEditRow): ?>
                                                <button type="button"
                                                        class="template-kebab-item btn-open-upload-modal"
                                                        role="menuitem"
                                                        data-id="<?= $tplId ?>"
                                                        data-name="<?= e($tplName) ?>"
                                                        data-version="<?= e($version) ?>"
                                                        data-next-version="<?= e($nextVerAttr) ?>"
                                                        data-placeholders-count="<?= $placeholdersCount ?>"
                                                        data-filename="<?= e($fileName) ?>">
                                                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                        <path d="M7 9.625V1.75M7 1.75L4 4.75M7 1.75L10 4.75M1.75 12.25H12.25" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    <span>Unggah Versi Baru</span>
                                                </button>

                                                <button type="button"
                                                        class="template-kebab-item btn-open-edit-modal"
                                                        role="menuitem"
                                                        data-id="<?= $tplId ?>"
                                                        data-name="<?= e($tplName) ?>"
                                                        data-doc-type-id="<?= (int) ($t['document_type_id'] ?? 0) ?>"
                                                        data-category="<?= e($categoryBadge) ?>"
                                                        data-description="<?= e((string) ($t['description'] ?? '')) ?>"
                                                        data-is-active="<?= (int) ($t['is_active'] ?? 1) ?>"
                                                        data-has-preview="<?= !empty($t['can_preview_inline']) ? '1' : '0' ?>"
                                                        data-unit-scope-type="<?= e($unitScopeType) ?>"
                                                        data-unit-id="<?= $tplUnitIdAttr ?>"
                                                        data-can-toggle-active="<?= $canToggleActiveRow ? '1' : '0' ?>">
                                                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                        <path d="M8.5 2.5L11.5 5.5M1.75 12.25H4.75L11.875 5.125C12.275 4.725 12.5 4.182 12.5 3.616C12.5 3.05 12.275 2.507 11.875 2.107C11.475 1.707 10.932 1.482 10.366 1.482C9.8 1.482 9.257 1.707 8.857 2.107L1.75 9.25V12.25Z" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    <span>Edit Info</span>
                                                </button>
                                                <?php endif; ?>

                                                <?php if ($canDeleteRow): ?>
                                                <div class="template-kebab-divider" role="separator"></div>
                                                <form method="POST" action="<?= base_url('/staff/templates/' . $tplId . '/delete') ?>" class="template-kebab-delete-form" onsubmit="return confirm('Hapus template surat &quot;<?= e($tplName) ?>&quot; beserta seluruh riwayat versinya?');">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="template-kebab-item template-kebab-item-danger" role="menuitem">
                                                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                            <path d="M2.333 3.5H11.667M5.25 3.5V2.333C5.25 1.98 5.39 1.64 5.64 1.39C5.89 1.14 6.23 1 6.583 1H7.417C7.77 1 8.11 1.14 8.36 1.39C8.61 1.64 8.75 1.98 8.75 2.333V3.5M10.5 3.5V11.667C10.5 12.02 10.36 12.36 10.11 12.61C9.86 12.86 9.52 13 9.167 13H4.833C4.48 13 4.14 12.86 3.89 12.61C3.64 12.36 3.5 12.02 3.5 11.667V3.5H10.5Z" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                                        </svg>
                                                        <span>Hapus</span>
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar (Figma #276:814) -->
        <?php
            $pg = $pagination ?? [];
            $itemCount = count($templates);
            $filteredCount = (int) ($pg['total'] ?? $itemCount);
            $currentPage = max(1, (int) ($pg['page'] ?? 1));
            $totalPages = max(1, (int) ($pg['total_pages'] ?? 1));
            $paginationPath = '/staff/templates';
            $itemLabel = 'template';
            $queryParams = [];
            if (!empty($searchQuery)) $queryParams['search'] = $searchQuery;
            if (!empty($currentCategory) && $currentCategory !== 'Semua') $queryParams['category'] = $currentCategory;
            include BASE_PATH . '/app/Views/staff/pengajuan-saya/partials/pagination.php';
        ?>
    </div>
</div>

<?php if ($canCreateTemplate): ?>
<!-- Modal 1: Tambah template (Figma #279:3026 State Kosong -> #278:2380 State Terisi) -->
<div id="modal-add-template" class="modal-signet-overlay" style="display: none;">
    <div class="modal-signet-dialog" style="max-width: 686px; width: 100%; padding: 24px; border-radius: 4px; border: 1px solid #DDE3EC; box-shadow: 0px 1px 1px rgba(0, 0, 0, 0.25);">
        <div class="modal-signet-header" style="margin-bottom: 24px; align-items: flex-start; justify-content: space-between;">
            <div style="max-width: 553px;">
                <h3 class="modal-signet-title" style="font-size: 20px; font-weight: 700; color: #0F172A; line-height: 1.3;">Tambah template</h3>
                <p class="modal-signet-subtitle" style="font-size: 14px; font-weight: 400; color: #64748B; margin-top: 4px; line-height: 1.35;">Template ini dibagikan ke semua Staff TU di <?= e($unitLabel) ?>.</p>
            </div>
            <button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup" style="width: 20px; height: 20px; padding: 0; display: inline-flex; align-items: center; justify-content: center; color: #64748B; font-size: 22px; line-height: 1;">&times;</button>
        </div>

        <form id="form-add-template" method="POST" action="<?= base_url('/staff/templates/upload') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <!-- NAMA TEMPLATE -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        NAMA TEMPLATE
                    </label>
                    <input type="text" id="input-add-name" name="name" required value="" placeholder="Contoh: Surat Peminjaman Ruang" oninput="updateAddModalSubmitState()" style="width: 100%; padding: 12px 17px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 16px; color: #0F172A; font-family: inherit; outline: none;">
                </div>

                <!-- JENIS DOKUMEN -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        JENIS DOKUMEN <span style="color: #DC2626;">*</span>
                    </label>
                    <select id="input-add-doc-type" name="document_type_id" required onchange="handleAddDocTypeChange(this)" style="width: 100%; padding: 12px 17px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 16px; color: #94A3B8; background: #FFFFFF; font-family: inherit; outline: none;">
                        <option value="" disabled selected style="color: #94A3B8;">Pilih jenis dokumen (jalur pejabat)</option>
                        <?php foreach (($eligibleDocTypes ?? []) as $dtOpt): ?>
                            <?php
                            $dtCat = (string) ($dtOpt['category_badge'] ?? \App\Models\DocumentTemplate::BADGE_UMUM);
                            $dtUnitLabel = !empty($dtOpt['academic_unit_name']) ? (' · ' . $dtOpt['academic_unit_name']) : ' · Global';
                            ?>
                            <option value="<?= (int) $dtOpt['id'] ?>" data-category="<?= e($dtCat) ?>" style="color: #0F172A;">
                                <?= e((string) ($dtOpt['name'] ?? '')) ?><?= e($dtUnitLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- KATEGORI -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        KATEGORI
                    </label>
                    <select id="input-add-category" name="category" required onchange="this.style.color = this.value ? '#0F172A' : '#94A3B8'; updateAddModalSubmitState();" style="width: 100%; padding: 12px 17px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 16px; color: #94A3B8; background: #FFFFFF; font-family: inherit; outline: none;">
                        <option value="" disabled selected style="color: #94A3B8;">Pilih kategori</option>
                        <?php foreach (\App\Models\DocumentTemplate::getStaffCategoryOptions() as $categoryOption): ?>
                            <option value="<?= e($categoryOption) ?>" style="color: #0F172A;"><?= e($categoryOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- KETERANGAN PENGGUNAAN (OPSIONAL) -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        KETERANGAN PENGGUNAAN (OPSIONAL)
                    </label>
                    <textarea id="input-add-notes" name="notes" rows="4" placeholder="Kapan template ini dipakai?" style="width: 100%; height: 130px; padding: 13px 17px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 16px; color: #0F172A; font-family: inherit; outline: none; resize: vertical;"></textarea>
                </div>

                <!-- BERKAS TEMPLATE -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        BERKAS TEMPLATE
                    </label>
                    <input type="file" id="input-file-add-template" name="template_file" accept=".docx,.pdf" style="display: none;" onchange="handleFileSelectAdd(this)">

                    <!-- Empty Dropzone State (Figma #279:3051) -->
                    <div id="add-file-empty-state" onclick="document.getElementById('input-file-add-template').click()" style="background: #F5FAFC; border: 2px dashed #9DD3E3; border-radius: 8px; padding: 16px 18px; min-height: 106px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; cursor: pointer; text-align: center;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 16.5V9.75M12 9.75L9 12.75M12 9.75L15 12.75M6.75 19.5C4.67893 19.5 3 17.8211 3 15.75C3 13.9355 4.28862 12.4222 6.00051 12.0751C6.00017 11.9669 6 11.8585 6 11.75C6 8.29822 8.79822 5.5 12.25 5.5C15.2225 5.5 17.7107 7.57505 18.3422 10.3547C19.8655 10.9037 20.9531 12.3638 20.9531 14.0781C20.9531 16.5203 18.9734 18.5 16.5312 18.5" stroke="#0C7D9E" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <div style="font-size: 14px; font-weight: 600; color: #1E293B; line-height: 1.3;">
                            Tarik berkas template ke sini atau <span style="font-weight: 400; color: #0C7D9E; text-decoration: underline;">pilih dari komputer</span>
                        </div>
                        <div style="font-size: 12px; font-weight: 400; color: #94A3B8; line-height: 1.3;">
                            Format DOCX atau PDF, maksimal 5 MB.
                        </div>
                    </div>

                    <!-- Filled File State (Figma #278:2406) -->
                    <div id="add-file-filled-state" style="display: none; flex-direction: column; gap: 6px;">
                        <div style="border: 1px solid #E2E8F0; border-radius: 8px; padding: 15px 17px; display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #FFFFFF;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div class="staff-doc-icon-box" style="width: 40px; height: 40px; background: #F0FDFA; border: 1px solid #CCFBF1; border-radius: 8px;">
                                    <svg width="16" height="20" viewBox="0 0 14 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M8.5 1H2.5C1.4 1 0.5 1.9 0.5 3V14.3333C0.5 15.4333 1.4 16.3333 2.5 16.3333H11.1667C12.2667 16.3333 13.1667 15.4333 13.1667 14.3333V5.66667L8.5 1Z" fill="#0C7D9E"/>
                                        <path d="M3.5 9.5H10M3.5 12H7.5" stroke="white" stroke-width="1.3" stroke-linecap="round"/>
                                    </svg>
                                </div>
                                <div>
                                    <div id="add-file-selected-name" style="font-size: 14px; font-weight: 600; color: #1E293B;">Belum ada berkas dipilih</div>
                                    <div id="add-file-selected-size" style="font-size: 12px; color: #94A3B8; margin-top: 2px;">-</div>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 18px;">
                                <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 500; color: #059669;">
                                    <svg width="15" height="15" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <circle cx="7" cy="7" r="6" stroke="#10B981" stroke-width="1.3"/>
                                        <path d="M4.5 7L6.2 8.7L9.5 5.3" stroke="#10B981" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span>Berkas dipilih</span>
                                </span>
                                <button type="button" onclick="document.getElementById('input-file-add-template').click()" style="background: none; border: none; color: #0C7D9E; font-size: 12px; font-weight: 600; cursor: pointer; padding: 0;">
                                    Ganti berkas
                                </button>
                            </div>
                        </div>
                        <div style="font-size: 12px; color: #94A3B8; line-height: 16px;">Format DOCX (untuk diunduh &amp; diedit) atau PDF, maksimal 5 MB.</div>
                    </div>
                </div>

                <!-- BERKAS PRATINJAU PDF (OPSIONAL) -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        BERKAS PRATINJAU PDF (OPSIONAL)
                    </label>
                    <input type="file" id="input-file-add-preview-pdf" name="preview_pdf_file" accept=".pdf" style="width: 100%; padding: 10px 14px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 14px; color: #0F172A; background: #FFFFFF;">
                    <div style="font-size: 12px; color: #94A3B8; line-height: 16px;">Unggah versi PDF dari template DOCX di atas agar pengguna dapat melihat pratinjau langsung di browser sebelum mengunduh DOCX (maks. 5 MB).</div>
                </div>

                <!-- PENANDA SISTEM -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <div id="add-penanda-empty-state" style="display: flex; flex-direction: column; gap: 6px;">
                        <div style="font-size: 12px; font-weight: 600; color: #5B6B82; line-height: 20px;">
                            Penanda sistem
                        </div>
                        <div style="font-size: 13px; font-weight: 400; color: #64748B; line-height: 1.4;">
                            Penanda sistem pada berkas DOCX (mis. <code>{{nomor_surat}}</code>, <code>{{ttd_1}}</code>, <code>{{ttd_2}}</code>, <code>{{ttd}}</code>, <code>{{qr_verifikasi}}</code>) akan dipindai otomatis saat template disimpan.
                        </div>
                    </div>

                    <div id="add-penanda-filled-state" style="display: none; flex-direction: column; gap: 6px;">
                        <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                            PENANDA SISTEM
                        </label>
                        <div style="background: #F0F9FC; border: 1px solid #BAE6FD; border-radius: 6px; padding: 10px 14px; display: flex; align-items: flex-start; gap: 8px; font-size: 12px; color: #0C5068; line-height: 1.45;">
                            <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0; margin-top: 1px;">
                                <circle cx="7.5" cy="7.5" r="6.5" stroke="#0C7D9E" stroke-width="1.3"/>
                                <path d="M7.5 6.8V10.5M7.5 4.8H7.508" stroke="#0C7D9E" stroke-width="1.3" stroke-linecap="round"/>
                            </svg>
                            <div>
                                Berkas siap diunggah. Penanda sistem di dalam dokumen <code>.docx</code> akan dipindai dan disimpan otomatis oleh server.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- NOMOR VERSI AWAL -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        NOMOR VERSI AWAL
                    </label>
                    <input type="text" value="v1.0" readonly style="width: 100%; padding: 12px 17px; background: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 8px; font-size: 16px; color: #0F172A; font-family: inherit;">
                    <div style="font-size: 12px; color: #94A3B8; line-height: 16px;">Dibuat otomatis</div>
                </div>

                <!-- Checkbox Beri Tahu & Info Banner -->
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 600; color: #1E293B; cursor: pointer;">
                        <input type="checkbox" name="notify_staff" value="1" checked style="width: 18px; height: 18px; accent-color: #0C7D9E; border-radius: 4px;">
                        <span>Beri tahu rekan Staff TU dalam cakupan template ini.</span>
                    </label>

                    <!-- Info Banner (Figma #279:3071) -->
                    <div style="background: #E6F4F8; border-radius: 8px; padding: 10px 12px; display: flex; align-items: flex-start; gap: 10px; font-size: 12px; color: #0C5068; line-height: 19.5px;">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0; margin-top: 2px;">
                            <circle cx="8" cy="8" r="6.8" fill="#0C7D9E"/>
                            <path d="M8 7.2V11.2M8 5H8.008" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                        <span>Semua Staff TU dalam cakupan jurusan dapat melihat dan mengunduh template ini; pembaruan versi hanya dapat dilakukan oleh Staff TU unit pemilik atau Staff TU Jurusan.</span>
                    </div>
                </div>
            </div>

            <div class="modal-signet-footer" style="border-top: 1px solid #DDE3EC; padding-top: 16px; margin-top: 24px; gap: 12px;">
                <button type="button" data-close-modal style="padding: 11px 21px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; font-size: 14px; font-weight: 500; color: #334155; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" id="btn-submit-add-template" disabled style="padding: 10px 20px; background: #C7D2E0; border: none; border-radius: 4px; font-size: 16px; font-weight: 600; color: #8A97AB; cursor: not-allowed; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0px 1px 1px rgba(0, 0, 0, 0.05);">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3.5 8L6.5 11L12.5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Simpan Template</span>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($canCreateTemplate): ?>
<!-- Modal 2: Unggah versi baru (Figma #281:4669) -->
<div id="modal-upload-version" class="modal-signet-overlay" style="display: none;">
    <div class="modal-signet-dialog" style="max-width: 560px; padding: 28px 32px; border-radius: 8px;">
        <div class="modal-signet-header" style="margin-bottom: 18px;">
            <div>
                <h3 class="modal-signet-title" style="font-size: 20px; font-weight: 700; color: #0B1C30;">Unggah versi baru</h3>
                <p class="modal-signet-subtitle" id="modal-version-subtitle" style="font-size: 13px; color: #6F787E; margin-top: 4px;">
                    -
                </p>
            </div>
            <button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button>
        </div>

        <form id="form-upload-version" method="POST" action="" enctype="multipart/form-data" onsubmit="return validateUploadVersionForm(event)">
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
                            <div id="version-file-selected-name" style="font-size: 13px; font-weight: 600; color: #0F172A; word-break: break-word;">Belum ada berkas dipilih</div>
                            <div id="version-file-selected-size" style="font-size: 11px; color: #94A3B8; margin-top: 2px;">Format DOCX atau PDF, maksimal 5 MB</div>
                        </div>
                    </div>
                    <div style="flex-shrink: 0;">
                        <button type="button" onclick="document.getElementById('input-file-version').click()" style="background: none; border: none; color: #0C7D9E; font-size: 12px; font-weight: 600; cursor: pointer; padding: 0;">
                            Pilih berkas
                        </button>
                        <input type="file" id="input-file-version" name="template_file" accept=".docx,.pdf" style="display: none;" onchange="handleFileVersionSelect(this)">
                    </div>
                </div>

                <!-- Pratinjau PDF Opsional -->
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                        Berkas Pratinjau PDF (Opsional)
                    </label>
                    <input type="file" id="input-file-version-preview-pdf" name="preview_pdf_file" accept=".pdf" style="width: 100%; padding: 9px 12px; border: 1px solid #DDE3EC; border-radius: 6px; font-size: 13px; color: #0F172A; background: #FFFFFF;">
                    <div style="font-size: 11px; color: #94A3B8; margin-top: 4px;">Jika template berformat DOCX, unggah file PDF-nya agar pratinjau langsung tetap tersedia.</div>
                </div>

                <!-- Informasi Penanda Sistem -->
                <div style="background: #F0F9FC; border: 1px solid #BAE6FD; border-radius: 6px; padding: 10px 12px; display: flex; align-items: flex-start; gap: 8px; font-size: 12px; color: #0C5068; line-height: 1.45;">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0; margin-top: 1px;">
                        <circle cx="7" cy="7" r="6" stroke="#0C7D9E" stroke-width="1.2"/>
                        <path d="M7 6.3V9.8M7 4.4H7.007" stroke="#0C7D9E" stroke-width="1.2" stroke-linecap="round"/>
                    </svg>
                    <span id="version-penanda-summary">Penanda sistem pada berkas DOCX versi baru akan dipindai otomatis saat diunggah.</span>
                </div>

                <!-- Nomor versi -->
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px;">Nomor versi</label>
                    <input type="text" name="version_string" id="target-next-version" value="" readonly style="width: 100%; padding: 10px 14px; background: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 6px; font-size: 14px; color: #0F172A; font-family: inherit;">
                    <div style="font-size: 11px; color: #94A3B8; margin-top: 4px;">Dibuat otomatis.</div>
                </div>

                <!-- Catatan perubahan * -->
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                        Catatan perubahan <span style="color: #DC2626;">*</span>
                    </label>
                    <textarea name="change_notes" id="input-version-change-notes" rows="3" required placeholder="Jelaskan perubahan template pada versi ini..." style="width: 100%; padding: 10px 14px; border: 1px solid #DDE3EC; border-radius: 6px; font-size: 13px; color: #0F172A; font-family: inherit; outline: none; resize: vertical;"></textarea>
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
<!-- Modal 3: Edit Template Surat -->
<div id="modal-edit-template" class="modal-signet-overlay" style="display: none;">
    <div class="modal-signet-dialog" style="max-width: 620px; width: 100%; padding: 24px; border-radius: 8px; border: 1px solid #DDE3EC;">
        <div class="modal-signet-header" style="margin-bottom: 20px;">
            <div>
                <h3 class="modal-signet-title" style="font-size: 20px; font-weight: 700; color: #0F172A;">Edit Template Surat</h3>
                <p class="modal-signet-subtitle" style="font-size: 13px; color: #64748B; margin-top: 4px;">Perbarui informasi template atau unggah/ganti berkas pratinjau PDF.</p>
            </div>
            <button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button>
        </div>

        <form id="form-edit-template" method="POST" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; margin-bottom: 6px;">NAMA TEMPLATE</label>
                    <input type="text" id="input-edit-name" name="name" required style="width: 100%; padding: 11px 14px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 15px; color: #0F172A; font-family: inherit;">
                </div>

                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; margin-bottom: 6px;">JENIS DOKUMEN</label>
                    <select id="input-edit-doc-type" name="document_type_id" required style="width: 100%; padding: 11px 14px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 15px; color: #0F172A; background: #FFFFFF; font-family: inherit;">
                        <?php foreach (($eligibleDocTypes ?? []) as $dtOpt): ?>
                            <?php
                            $dtUnitId = !empty($dtOpt['academic_unit_id']) ? (int) $dtOpt['academic_unit_id'] : 0;
                            $dtUnitType = $dtUnitId > 0
                                ? strtolower(trim((string) ($dtOpt['academic_unit_type'] ?? '')))
                                : 'global';
                            $dtUnitLabel = !empty($dtOpt['academic_unit_name']) ? (' · ' . $dtOpt['academic_unit_name']) : ' · Global';
                            ?>
                            <option value="<?= (int) $dtOpt['id'] ?>" data-unit-id="<?= $dtUnitId ?>" data-unit-type="<?= e($dtUnitType) ?>"><?= e((string) ($dtOpt['name'] ?? '')) ?><?= e($dtUnitLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div id="edit-doc-type-scope-hint" style="display: none; font-size: 12px; color: #0369A1; margin-top: 4px;">
                        Template tingkat jurusan hanya dapat menggunakan Jenis Dokumen berlingkup jurusan terkait atau global.
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; margin-bottom: 6px;">KATEGORI</label>
                    <select id="input-edit-category" name="category" required style="width: 100%; padding: 11px 14px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 15px; color: #0F172A; background: #FFFFFF; font-family: inherit;">
                        <?php foreach (\App\Models\DocumentTemplate::getStaffCategoryOptions() as $categoryOption): ?>
                            <option value="<?= e($categoryOption) ?>"><?= e($categoryOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; margin-bottom: 6px;">KETERANGAN PENGGUNAAN</label>
                    <textarea id="input-edit-description" name="description" rows="3" style="width: 100%; padding: 11px 14px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 14px; color: #0F172A; font-family: inherit; resize: vertical;"></textarea>
                </div>

                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; margin-bottom: 6px;">UNGGAH / GANTI PRATINJAU PDF (OPSIONAL)</label>
                    <input type="file" id="input-edit-preview-pdf" name="preview_pdf_file" accept=".pdf" style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 14px; color: #0F172A; background: #FFFFFF;">
                    <div id="edit-preview-status-hint" style="font-size: 12px; color: #64748B; margin-top: 4px;">Biarkan kosong jika tidak ingin mengubah file pratinjau PDF.</div>
                </div>

                <div id="edit-is-active-wrapper" style="display: flex; flex-direction: column; gap: 4px;">
                    <label id="edit-is-active-label" style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #1E293B; cursor: pointer;">
                        <input type="hidden" id="input-edit-is-active-fallback" name="is_active" value="0">
                        <input type="checkbox" id="input-edit-is-active" name="is_active" value="1" checked style="width: 16px; height: 16px; accent-color: #0C7D9E;">
                        <span>Aktif (tampilkan di katalog template pengguna)</span>
                    </label>
                    <div id="edit-is-active-lock-note" style="display: none; font-size: 12px; color: #64748B; padding-left: 24px;">
                        Status aktif/nonaktif template jurusan hanya dapat diubah oleh Staff TU Jurusan.
                    </div>
                </div>
            </div>

            <div class="modal-signet-footer" style="border-top: 1px solid #DDE3EC; padding-top: 16px; margin-top: 20px; gap: 12px;">
                <button type="button" data-close-modal style="padding: 10px 18px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 6px; font-size: 14px; font-weight: 500; color: #334155; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" style="padding: 10px 18px; background: #0C7D9E; border: none; border-radius: 6px; font-size: 14px; font-weight: 600; color: #FFFFFF; cursor: pointer;">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnOpenAdd = document.getElementById('btn-open-add-template');
    const modalAdd = document.getElementById('modal-add-template');
    const modalEdit = document.getElementById('modal-edit-template');
    const formEditTemplate = document.getElementById('form-edit-template');
    const modalVersion = document.getElementById('modal-upload-version');
    const formUploadVersion = document.getElementById('form-upload-version');
    const subtitleEl = document.getElementById('modal-version-subtitle');
    const targetVersionInput = document.getElementById('target-next-version');
    const filenameEl = document.getElementById('version-file-selected-name');
    const filesizeEl = document.getElementById('version-file-selected-size');
    const penandaSummaryEl = document.getElementById('version-penanda-summary');

    let activeKebabTrigger = null;
    let activeKebabMenu = null;

    function closeAllKebabMenus() {
        document.querySelectorAll('.template-kebab-menu.is-open').forEach(function(menu) {
            menu.classList.remove('is-open');
            menu.setAttribute('aria-hidden', 'true');
            menu.setAttribute('hidden', '');
        });
        document.querySelectorAll('.btn-template-kebab[aria-expanded="true"]').forEach(function(trigger) {
            trigger.setAttribute('aria-expanded', 'false');
        });
        activeKebabTrigger = null;
        activeKebabMenu = null;
    }

    function positionKebabMenu(trigger, menu) {
        const rect = trigger.getBoundingClientRect();
        const viewportW = window.innerWidth || document.documentElement.clientWidth || 1024;
        const viewportH = window.innerHeight || document.documentElement.clientHeight || 768;
        const margin = 8;
        const gap = 6;

        const menuW = menu.offsetWidth || 196;
        const menuH = menu.offsetHeight || 160;

        let left = rect.right - menuW;
        if (left < margin) {
            left = margin;
        }
        if (left + menuW > viewportW - margin) {
            left = Math.max(margin, viewportW - menuW - margin);
        }

        let top = rect.bottom + gap;
        if (top + menuH > viewportH - margin && rect.top - gap - menuH >= margin) {
            top = rect.top - gap - menuH;
        } else if (top + menuH > viewportH - margin) {
            top = Math.max(margin, viewportH - menuH - margin);
        }

        menu.style.left = Math.round(left) + 'px';
        menu.style.top = Math.round(top) + 'px';
    }

    function openKebabMenu(trigger, menu) {
        closeAllKebabMenus();
        menu.removeAttribute('hidden');
        menu.classList.add('is-open');
        menu.setAttribute('aria-hidden', 'false');
        trigger.setAttribute('aria-expanded', 'true');
        positionKebabMenu(trigger, menu);
        activeKebabTrigger = trigger;
        activeKebabMenu = menu;
    }

    document.querySelectorAll('.btn-template-kebab').forEach(function(trigger) {
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const targetId = this.getAttribute('data-kebab-target') || '';
            const menu = targetId ? document.getElementById(targetId) : null;
            if (!menu) return;
            const isOpen = this.getAttribute('aria-expanded') === 'true';
            if (isOpen) {
                closeAllKebabMenus();
            } else {
                openKebabMenu(this, menu);
            }
        });
    });

    document.addEventListener('click', function(e) {
        if (!activeKebabMenu) return;
        const target = e.target;
        if (activeKebabMenu.contains(target) || (activeKebabTrigger && activeKebabTrigger.contains(target))) {
            return;
        }
        closeAllKebabMenus();
    });

    window.addEventListener('scroll', function() {
        if (activeKebabMenu) {
            closeAllKebabMenus();
        }
    }, true);

    window.addEventListener('resize', function() {
        if (activeKebabMenu) {
            closeAllKebabMenus();
        }
    });

    if (btnOpenAdd && modalAdd) {
        btnOpenAdd.addEventListener('click', function() {
            closeAllKebabMenus();
            resetAddTemplateModal();
            modalAdd.style.display = 'flex';
        });
    }

    document.querySelectorAll('.btn-open-upload-modal').forEach(function(btn) {
        btn.addEventListener('click', function() {
            closeAllKebabMenus();
            const id = this.getAttribute('data-id') || '';
            const name = this.getAttribute('data-name') || 'Template Surat';
            const currentVer = this.getAttribute('data-version') || 'v1.0';
            const dataNextVer = this.getAttribute('data-next-version') || '';
            const placeholdersCount = parseInt(this.getAttribute('data-placeholders-count') || '0', 10);

            let nextVer = dataNextVer;
            if (!nextVer) {
                const verMatch = currentVer.match(/v?(\d+)/i);
                nextVer = verMatch ? ('v' + (parseInt(verMatch[1], 10) + 1) + '.0') : 'v2.0';
            }

            if (formUploadVersion) {
                formUploadVersion.reset();
                formUploadVersion.action = '<?= base_url('/staff/templates/') ?>' + id + '/versions/upload';
            }
            if (subtitleEl) {
                subtitleEl.textContent = name + ' · versi aktif saat ini ' + currentVer;
            }
            if (targetVersionInput) {
                targetVersionInput.value = nextVer;
            }
            if (filenameEl) {
                filenameEl.textContent = 'Belum ada berkas dipilih';
            }
            if (filesizeEl) {
                filesizeEl.textContent = 'Format DOCX atau PDF, maksimal 5 MB';
            }
            if (penandaSummaryEl) {
                penandaSummaryEl.textContent = placeholdersCount > 0
                    ? ('Versi aktif saat ini memiliki ' + placeholdersCount + ' penanda sistem. Penanda berkas baru (.docx) akan dipindai otomatis saat diunggah.')
                    : 'Penanda sistem pada berkas DOCX versi baru akan dipindai otomatis saat diunggah.';
            }
            if (modalVersion) {
                modalVersion.style.display = 'flex';
            }
        });
    });

    function filterEditDocTypeOptions(docTypeEl, unitScopeType, templateUnitId, currentDocTypeId) {
        if (!docTypeEl) return;
        const isJurusanTemplate = (unitScopeType || '').toLowerCase() === 'jurusan';
        const scopeHintEl = document.getElementById('edit-doc-type-scope-hint');
        const currentVal = String(currentDocTypeId || '');

        Array.from(docTypeEl.options).forEach(function(opt) {
            if (!isJurusanTemplate) {
                opt.hidden = false;
                opt.disabled = false;
                return;
            }
            const optUnitId = parseInt(opt.getAttribute('data-unit-id') || '0', 10);
            const optUnitType = (opt.getAttribute('data-unit-type') || '').toLowerCase();
            const isGlobal = optUnitId === 0 || optUnitType === 'global';
            const isSameJurusan = templateUnitId > 0
                ? (optUnitId === templateUnitId)
                : (optUnitType === 'jurusan');
            const isCurrent = currentVal !== '' && opt.value === currentVal;
            const allowed = isGlobal || isSameJurusan || isCurrent;
            opt.hidden = !allowed;
            opt.disabled = !allowed;
        });

        if (scopeHintEl) {
            scopeHintEl.style.display = isJurusanTemplate ? 'block' : 'none';
        }
    }

    function applyEditActiveToggleState(canToggleActive, isActive) {
        const activeEl = document.getElementById('input-edit-is-active');
        const fallbackEl = document.getElementById('input-edit-is-active-fallback');
        const labelEl = document.getElementById('edit-is-active-label');
        const lockNoteEl = document.getElementById('edit-is-active-lock-note');

        if (activeEl) {
            activeEl.checked = isActive;
            activeEl.disabled = !canToggleActive;
        }
        if (fallbackEl) {
            fallbackEl.disabled = !canToggleActive;
        }
        if (labelEl) {
            labelEl.style.opacity = canToggleActive ? '1' : '0.65';
            labelEl.style.cursor = canToggleActive ? 'pointer' : 'not-allowed';
        }
        if (lockNoteEl) {
            lockNoteEl.style.display = canToggleActive ? 'none' : 'block';
        }
    }

    document.querySelectorAll('.btn-open-edit-modal').forEach(function(btn) {
        btn.addEventListener('click', function() {
            closeAllKebabMenus();
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name') || '';
            const docTypeId = this.getAttribute('data-doc-type-id') || '';
            const category = this.getAttribute('data-category') || '';
            const description = this.getAttribute('data-description') || '';
            const isActive = this.getAttribute('data-is-active') === '1';
            const hasPreview = this.getAttribute('data-has-preview') === '1';
            const unitScopeType = (this.getAttribute('data-unit-scope-type') || '').toLowerCase();
            const templateUnitId = parseInt(this.getAttribute('data-unit-id') || '0', 10);
            const canToggleActive = this.getAttribute('data-can-toggle-active') !== '0';

            if (formEditTemplate) {
                formEditTemplate.reset();
                formEditTemplate.action = '<?= base_url('/staff/templates/') ?>' + id + '/update';
            }
            const nameEl = document.getElementById('input-edit-name');
            const docTypeEl = document.getElementById('input-edit-doc-type');
            const catEl = document.getElementById('input-edit-category');
            const descEl = document.getElementById('input-edit-description');
            const hintEl = document.getElementById('edit-preview-status-hint');

            if (nameEl) nameEl.value = name;
            filterEditDocTypeOptions(docTypeEl, unitScopeType, templateUnitId, docTypeId);
            if (docTypeEl && docTypeId) docTypeEl.value = docTypeId;
            if (catEl && category) catEl.value = category;
            if (descEl) descEl.value = description;
            applyEditActiveToggleState(canToggleActive, isActive);
            if (hintEl) {
                hintEl.textContent = hasPreview
                    ? 'Template saat ini sudah memiliki pratinjau PDF. Unggah file baru hanya jika ingin menggantinya.'
                    : 'Template belum memiliki pratinjau PDF. Unggah file PDF agar pengguna bisa melihat pratinjau di browser.';
            }
            if (modalEdit) {
                modalEdit.style.display = 'flex';
            }
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (modalAdd) modalAdd.style.display = 'none';
            if (modalEdit) modalEdit.style.display = 'none';
            if (modalVersion) modalVersion.style.display = 'none';
        });
    });

    window.addEventListener('click', function(e) {
        if (e.target === modalAdd) modalAdd.style.display = 'none';
        if (e.target === modalEdit) modalEdit.style.display = 'none';
        if (e.target === modalVersion) modalVersion.style.display = 'none';
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' || e.key === 'Esc') {
            closeAllKebabMenus();
            if (modalAdd) modalAdd.style.display = 'none';
            if (modalEdit) modalEdit.style.display = 'none';
            if (modalVersion) modalVersion.style.display = 'none';
        }
    });
});

function resetAddTemplateModal() {
    const form = document.getElementById('form-add-template');
    if (form) form.reset();

    const docTypeSelect = document.getElementById('input-add-doc-type');
    if (docTypeSelect) {
        docTypeSelect.value = '';
        docTypeSelect.style.color = '#94A3B8';
    }

    const catSelect = document.getElementById('input-add-category');
    if (catSelect) {
        catSelect.value = '';
        catSelect.style.color = '#94A3B8';
    }

    const emptyFile = document.getElementById('add-file-empty-state');
    const filledFile = document.getElementById('add-file-filled-state');
    const emptyPenanda = document.getElementById('add-penanda-empty-state');
    const filledPenanda = document.getElementById('add-penanda-filled-state');

    if (emptyFile) emptyFile.style.display = 'flex';
    if (filledFile) filledFile.style.display = 'none';
    if (emptyPenanda) emptyPenanda.style.display = 'flex';
    if (filledPenanda) filledPenanda.style.display = 'none';

    updateAddModalSubmitState();
}

function handleAddDocTypeChange(selectEl) {
    if (!selectEl) return;
    selectEl.style.color = selectEl.value ? '#0F172A' : '#94A3B8';
    const selectedOpt = selectEl.options[selectEl.selectedIndex];
    const autoCat = selectedOpt ? (selectedOpt.getAttribute('data-category') || '') : '';
    const catSelect = document.getElementById('input-add-category');
    if (catSelect && autoCat) {
        const matched = Array.from(catSelect.options).find(opt => opt.value.toLowerCase() === autoCat.toLowerCase());
        if (matched) {
            catSelect.value = matched.value;
            catSelect.style.color = '#0F172A';
        }
    }
    updateAddModalSubmitState();
}

function updateAddModalSubmitState() {
    const nameInput = document.getElementById('input-add-name');
    const docTypeSelect = document.getElementById('input-add-doc-type');
    const catSelect = document.getElementById('input-add-category');
    const fileInput = document.getElementById('input-file-add-template');
    const submitBtn = document.getElementById('btn-submit-add-template');

    if (!submitBtn) return;

    const hasName = nameInput && nameInput.value.trim().length > 0;
    const hasDocType = !docTypeSelect || docTypeSelect.value !== '';
    const hasCat = catSelect && catSelect.value !== '';
    const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;

    if (hasName && hasDocType && hasCat && hasFile) {
        submitBtn.disabled = false;
        submitBtn.style.background = '#0C7D9E';
        submitBtn.style.color = '#FFFFFF';
        submitBtn.style.cursor = 'pointer';
    } else {
        submitBtn.disabled = true;
        submitBtn.style.background = '#C7D2E0';
        submitBtn.style.color = '#8A97AB';
        submitBtn.style.cursor = 'not-allowed';
    }
}

function validateUploadVersionForm(event) {
    const fileInput = document.getElementById('input-file-version');
    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
        if (event) event.preventDefault();
        alert('Berkas template versi baru wajib dipilih terlebih dahulu.');
        return false;
    }
    return true;
}

function handleFileSelectAdd(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const nameEl = document.getElementById('add-file-selected-name');
        const sizeEl = document.getElementById('add-file-selected-size');
        const emptyFile = document.getElementById('add-file-empty-state');
        const filledFile = document.getElementById('add-file-filled-state');
        const emptyPenanda = document.getElementById('add-penanda-empty-state');
        const filledPenanda = document.getElementById('add-penanda-filled-state');

        const isPdf = /\.pdf$/i.test(file.name);
        if (nameEl) nameEl.textContent = file.name;
        if (sizeEl) {
            const kb = Math.max(1, Math.round(file.size / 1024));
            sizeEl.textContent = kb + ' KB · ' + (isPdf ? 'PDF (.pdf)' : 'Word (.docx)');
        }
        if (emptyFile) emptyFile.style.display = 'none';
        if (filledFile) filledFile.style.display = 'flex';
        if (emptyPenanda) emptyPenanda.style.display = 'none';
        if (filledPenanda) filledPenanda.style.display = 'flex';
    }
    updateAddModalSubmitState();
}

function handleFileVersionSelect(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const nameEl = document.getElementById('version-file-selected-name');
        const sizeEl = document.getElementById('version-file-selected-size');
        if (nameEl) nameEl.textContent = file.name;
        if (sizeEl) {
            const kb = Math.max(1, Math.round(file.size / 1024));
            sizeEl.textContent = kb + ' KB';
        }
    }
}
</script>
