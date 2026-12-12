<?php
$template = $template ?? [];
$user = auth_user();
$detectedRole = strtolower(trim((string) (\App\Helpers\Session::get('role') ?: ($user['role'] ?? ''))));
$canSubmitDocument = isset($canSubmitDocument)
    ? (bool) $canSubmitDocument
    : ($detectedRole === '' || $detectedRole === 'mahasiswa');

// Resolusi properti template untuk header, info berkas aktual, dan pratinjau
$templateId = (int) ($template['id'] ?? 1);
$templateName = (string) ($template['name'] ?? 'Detail Template');
$categoryBadge = (string) ($template['category_badge'] ?? $template['category'] ?? $template['type_category'] ?? 'Umum');
$versionString = (string) ($template['version'] ?? '2.1');
$updatedAt = !empty($template['updated_at']) ? date('d M Y', strtotime($template['updated_at'])) : '12 Agu 2026';

$hasResolvedMeta = array_key_exists('can_preview_inline', $template)
    && isset($template['file_format_label'], $template['file_size_formatted']);
$fileMeta = $hasResolvedMeta
    ? $template
    : \App\Models\DocumentTemplate::resolveFileMetadata($template);
$fileName = (string) ($fileMeta['file_name'] ?? '');
$fileFormatLabel = (string) ($fileMeta['file_format_label'] ?? 'Tidak diketahui');
$canPreviewInline = (bool) ($fileMeta['can_preview_inline'] ?? false);
$hasSeparatePreviewPdf = (bool) ($fileMeta['has_separate_preview_pdf'] ?? false);
$fileSizeLabel = (string) ($fileMeta['file_size_formatted'] ?? '');

$previewUrl = base_url('/templates/' . $templateId . '/preview');
$downloadUrl = base_url('/templates/' . $templateId . '/download');
$downloadPdfUrl = $hasSeparatePreviewPdf
    ? base_url('/templates/' . $templateId . '/download?format=pdf')
    : $downloadUrl;

// Resolusi data alur, CTA utama, dan aturan pengeditan murni dari model/controller
$approvalRoutes = $approvalRoutes ?? [];
$routeSteps = $routeSteps ?? [];
$flowView = $flowView ?? \App\Services\TemplateDetailPresenter::resolveDetailFlowPresentation($template, $routeSteps);
$primaryActionUrl = base_url($flowView['primary_action_path']);
$primaryActionLabel = $flowView['primary_action_label'];
$flowSubtitle = $flowView['subtitle'];
$flowSteps = $flowView['steps'];

// Resolusi aturan pengeditan 100% dari database (tanpa fallback hardcoded magang)
$editingRules = $editingRules ?? \App\Models\DocumentType::resolveEditingRules($template, $approvalRoutes);
$editableRules = $editingRules['editable_rules'] ?? [];
$restrictedRules = $editingRules['restricted_rules'] ?? [];
$formatRules = $editingRules['format_rules'] ?? [];
$placeholderItems = $editingRules['placeholder_items'] ?? [];
$tuNoticeRole = match ($editingRules['tu_review_scope'] ?? null) {
    'prodi'   => 'admin prodi',
    'jurusan' => 'admin jurusan',
    default   => null,
};
$ruleListSections = [
    [
        'title' => 'BOLEH DIUBAH',
        'items' => $editableRules,
        'icon'  => 'assets/icons/icon_check_green.svg',
        'size'  => 'width: 12px; height: 10px;',
    ],
    [
        'title' => 'JANGAN DIUBAH',
        'items' => $restrictedRules,
        'icon'  => 'assets/icons/icon_ban_red.svg',
        'size'  => 'width: 11px; height: 11px;',
    ],
];
$hasUpperRuleSections = $editableRules !== [] || $restrictedRules !== [] || $placeholderItems !== [];
?>

<style>
    /* Styling Navigasi & Tombol Header Sesuai Figma #2:2 */
    .btn-detail-back {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 44px;
        padding: 0 18px !important;
        background: #FFFFFF !important;
        border: 1.5px solid #0C7D9E !important;
        color: #0C7D9E !important;
        border-radius: 8px !important;
        font-weight: 600 !important;
        font-size: 15px !important;
        text-decoration: none !important;
        transition: all 0.2s ease !important;
    }
    .btn-detail-back:hover {
        background: #F0F9FF !important;
        border-color: #096A86 !important;
        color: #096A86 !important;
    }

    .btn-detail-submit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 44px;
        padding: 0 20px !important;
        background: #FFFFFF !important;
        border: 1.5px solid #0C7D9E !important;
        color: #0C7D9E !important;
        border-radius: 8px !important;
        font-weight: 600 !important;
        font-size: 15px !important;
        text-decoration: none !important;
        transition: all 0.2s ease !important;
    }
    .btn-detail-submit:hover {
        background: #F0F9FF !important;
        border-color: #096A86 !important;
        color: #096A86 !important;
    }

    .btn-detail-download {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 44px;
        padding: 0 22px !important;
        background: #0C7D9E !important;
        border: 1.5px solid #0C7D9E !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        font-weight: 600 !important;
        font-size: 15px !important;
        text-decoration: none !important;
        box-shadow: 0 2px 4px rgba(12, 125, 158, 0.2) !important;
        transition: all 0.2s ease !important;
    }
    .btn-detail-download:hover {
        background: #096A86 !important;
        border-color: #096A86 !important;
        color: #FFFFFF !important;
    }

    /* Bilah info berkas ringkas di atas pratinjau */
    .document-file-banner {
        width: 100%;
        background: #FFFFFF;
        border: 1px solid #DCE3EC;
        border-radius: 6px;
        padding: 10px 16px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 14px;
        box-sizing: border-box;
    }

    /* Styling Aturan & Stepper Bawah */
    .rule-title {
        font-size: 14px !important;
        color: #064559 !important;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 10px;
        letter-spacing: 0.5px;
    }
    .rule-desc {
        font-size: 16px !important;
        color: #6F787E !important;
    }

    /* Alur dokumen: stepper & garis penghubung */
    .figma-stepper-row {
        display: flex !important;
        align-items: stretch !important;
        gap: 12px !important;
    }
    .figma-stepper-axis {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        flex-shrink: 0 !important;
        width: 28px !important;
    }
    .figma-stepper-circle {
        width: 28px !important;
        height: 28px !important;
        flex-shrink: 0 !important;
        border-radius: 50% !important;
        background: #0B7A96 !important;
        color: #FFFFFF !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .figma-stepper-circle-done {
        background: #15803D !important;
        color: #FFFFFF !important;
    }
    .figma-stepper-line {
        flex: 1 !important;
        width: 2px !important;
        min-height: 24px !important;
        margin: 4px 0 !important;
        background: #CBD5E1 !important;
        border-radius: 1px !important;
    }
    .figma-stepper-content {
        flex: 1 !important;
        padding: 2px 0 20px 0 !important;
    }
    .figma-stepper-row:last-child .figma-stepper-content {
        padding-bottom: 0 !important;
    }

    .figma-stepper-badge {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        background: #E6F4F8 !important;
        color: #064559 !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        padding: 4px 10px !important;
        border-radius: 4px !important;
    }
    .figma-stepper-badge-sign {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        background: #FFEDD5 !important;
        color: #9A3412 !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        padding: 4px 10px !important;
        border-radius: 4px !important;
    }
    .figma-stepper-badge-sign img {
        filter: invert(27%) sepia(85%) saturate(1478%) hue-rotate(357deg) brightness(94%) contrast(92%);
    }

    @media (max-width: 900px) {
        .detail-bottom-grid {
            flex-direction: column !important;
        }
        .detail-bottom-grid > div {
            width: 100% !important;
        }
    }

    @media (max-width: 768px) {
        .template-detail-header > div:first-child {
            flex: 1 1 100% !important;
        }
        .template-detail-header h1 {
            font-size: 24px !important;
        }
        .template-detail-header > div:last-child {
            width: 100%;
        }
        .document-file-banner {
            flex-wrap: wrap;
            gap: 8px;
        }
        .document-file-banner > div > div:last-child {
            min-width: 0;
            word-break: break-word;
        }
        .detail-bottom-grid .card {
            padding: 16px !important;
        }
        .template-preview-iframe {
            height: 60dvh !important;
            min-height: 400px !important;
        }
    }

    @media (max-width: 576px) {
        .template-detail-header h1 {
            font-size: 21px !important;
        }
        .template-preview-iframe {
            height: 55dvh !important;
            min-height: 360px !important;
        }
        .pdf-preview-actions > a {
            flex: 1 1 100% !important;
        }
        .rule-desc {
            font-size: 14px !important;
        }
    }
</style>

<!-- Breadcrumb Navigasi Sesuai Figma -->
<nav style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 14px; margin-bottom: 16px; color: #64748B;">
    <a href="<?= base_url('/dashboard') ?>" style="color: #64748B; text-decoration: none;">Home</a>
    <span>/</span>
    <a href="<?= base_url('/templates') ?>" style="color: #64748B; text-decoration: none;">Template Dokumen</a>
    <span>/</span>
    <span style="color: #0C7D9E; font-weight: 600;"><?= e($templateName) ?></span>
</nav>

<!-- Top Header Section: Judul, Badges & 3 Tombol Aksi Lengkap Sesuai Figma #2:2 -->
<div class="template-detail-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 20px;">
    <!-- Sisi Kiri: Judul, Metadata Badges & Accent Line -->
    <div style="min-width: 0; flex: 1 1 420px;">
        <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 12px 0; letter-spacing: -0.01em; line-height: 1.2;">
            <?= e($templateName) ?>
        </h1>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 14px;">
            <span style="background: #CFF4FC; color: #0C7D9E; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                <?= e($categoryBadge) ?>
            </span>
            <span style="background: #E9EEF5; color: #64748B; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                Versi <?= e($versionString) ?>
            </span>
            <span style="background: #E9EEF5; color: #64748B; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                Diperbarui <?= e($updatedAt) ?>
            </span>
        </div>
        <!-- Accent Line Horizontal Emas -->
        <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
    </div>

    <!-- Sisi Kanan: 3 Tombol Aksi Lengkap -->
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <!-- 1. Tombol Outline "Kembali" -->
        <a href="<?= base_url('/templates') ?>" class="btn-detail-back">
            <img src="<?= asset('assets/icons/icon_arrow_left.svg') ?>" style="width: 13px; height: 13px;" alt="">
            <span>Kembali</span>
        </a>

        <?php if ($canSubmitDocument): ?>
        <!-- 2. Tombol Aksi Utama (khusus Mahasiswa) -->
        <a href="<?= e($primaryActionUrl) ?>" class="btn-detail-submit">
            <span><?= e($primaryActionLabel) ?></span>
            <img src="<?= asset('assets/icons/icon_arrow_right.svg') ?>" style="width: 13px; height: 13px;" alt="">
        </a>
        <?php endif; ?>

        <!-- 3. Tombol Solid Primer Toska "Unduh Template" -->
        <a href="<?= e($downloadUrl) ?>" class="btn-detail-download">
            <img src="<?= asset('assets/icons/icon_unduh_btn.svg') ?>" style="width: 13px; height: 13px;" alt="">
            <span>Unduh Template<?= $fileFormatLabel !== 'Tidak diketahui' ? ' (' . e($fileFormatLabel) . ')' : '' ?></span>
        </a>
    </div>
</div>

<!-- Pratinjau Berkas Template Asli -->
<div style="margin-bottom: 24px;">
    <!-- Bilah Info Berkas Ringkas -->
    <div class="document-file-banner">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 32px; height: 32px; background: #E0F2FE; border-radius: 6px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <img src="<?= asset('assets/icons/figma_doc_mini_gray.svg') ?>" style="width: 14px; height: 16px;" alt="">
            </div>
            <div>
                <div style="font-weight: 600; color: #0F172A;"><?= e($fileName) ?></div>
                <div style="font-size: 12px; color: #64748B;">
                    Format <?= e($fileFormatLabel) ?><?= $fileSizeLabel !== '' ? ' &bull; ' . e($fileSizeLabel) : '' ?><?= $hasSeparatePreviewPdf ? ' &bull; Pratinjau PDF tersedia' : '' ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($canPreviewInline): ?>
        <iframe
            class="template-preview-iframe"
            src="<?= e($previewUrl) ?>"
            title="Pratinjau <?= e($templateName) ?>"
            style="width: 100%; height: 80vh; min-height: 700px; border: 0; display: block;"
        ></iframe>
        <div class="pdf-preview-actions" style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px;">
            <a href="<?= e($previewUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-detail-back" style="flex: 1 1 160px;">
                <span>Buka PDF</span>
            </a>
            <a href="<?= e($downloadPdfUrl) ?>" class="btn-detail-back" style="flex: 1 1 160px;">
                <span>Unduh PDF</span>
            </a>
            <?php if ($hasSeparatePreviewPdf): ?>
            <a href="<?= e($downloadUrl) ?>" class="btn-detail-download" style="flex: 1 1 160px;">
                <img src="<?= asset('assets/icons/icon_unduh_btn.svg') ?>" style="width: 13px; height: 13px;" alt="">
                <span>Unduh <?= e($fileFormatLabel) ?></span>
            </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 32px 24px; text-align: center;">
            <div style="font-size: 16px; font-weight: 600; color: #0F172A; margin-bottom: 8px;">
                Pratinjau langsung hanya tersedia untuk berkas PDF
            </div>
            <p style="font-size: 14px; color: #64748B; margin: 0 0 18px 0;">
                Berkas template ini berformat <strong><?= e($fileFormatLabel) ?></strong> sehingga tidak dapat ditampilkan langsung di browser. Silakan unduh berkas untuk membukanya.
            </p>
            <a href="<?= e($downloadUrl) ?>" class="btn-detail-download">
                <img src="<?= asset('assets/icons/icon_unduh_btn.svg') ?>" style="width: 13px; height: 13px;" alt="">
                <span>Unduh Berkas <?= e($fileFormatLabel) ?></span>
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Bottom Row: 2-Column Cards (Figma Node #2:238) -->
<div class="detail-bottom-grid" style="display: flex; gap: 24px; align-items: flex-start; margin-bottom: 32px;">

    <!-- Card Kiri: Aturan Pengeditan (Node #2:239, flex: 1) -->
    <div class="card" data-section="editing-rules" style="flex: 1; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.06);">
        <!-- Title -->
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 24px;">
            <img src="<?= asset('assets/icons/icon_rules_edit.svg') ?>" style="width: 18px; height: 18px;" alt="">
            <span style="font-size: 24px; font-weight: 700; color: #191C1F;">Aturan Pengeditan</span>
        </div>

        <?php foreach ($ruleListSections as $ruleSection): ?>
            <?php if ($ruleSection['items'] === []) continue; ?>
            <div style="margin-bottom: 24px;">
                <div class="rule-title">
                    <?= e($ruleSection['title']) ?>
                </div>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <?php foreach ($ruleSection['items'] as $rule): ?>
                        <div class="rule-desc" style="display: flex; align-items: center; gap: 10px;">
                            <img src="<?= asset($ruleSection['icon']) ?>" style="<?= $ruleSection['size'] ?> flex-shrink: 0;" alt="">
                            <span><?= e($rule) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($placeholderItems !== []): ?>
            <!-- Section 3: PENANDA SISTEM -->
            <div style="margin-bottom: 24px;">
                <div class="rule-title" style="display: flex; align-items: center; gap: 6px;">
                    <img src="<?= asset('assets/icons/icon_system_tag.svg') ?>" style="width: 18px; height: 10px;" alt="">
                    <span>PENANDA SISTEM (JANGAN DIHAPUS ATAU DIUBAH)</span>
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 10px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 4px; padding: 14px 16px;">
                    <?php foreach ($placeholderItems as $placeholder): ?>
                        <div style="display: inline-flex; align-items: center; gap: 6px; background: #FFFFFF; border: 1px solid #DCE3EC; border-radius: 4px; padding: 4px 10px;">
                            <code style="background: #F1F5F9; color: #0C7D9E; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: 14px;"><?= e($placeholder['token']) ?></code>
                            <?php if (!empty($placeholder['role_label'])): ?>
                                <span style="font-size: 13px; color: #475569; font-weight: 500;"><?= e($placeholder['role_label']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($formatRules !== []): ?>
            <!-- Format Standar -->
            <div class="rule-desc" style="<?= $hasUpperRuleSections ? 'border-top: 1px solid #DDE3EC; padding-top: 14px; ' : '' ?><?= $tuNoticeRole !== null ? 'margin-bottom: 16px; ' : '' ?>display: flex; align-items: center; gap: 8px;">
                <img src="<?= asset('assets/icons/icon_doc_standard.svg') ?>" style="width: 14px; height: 18px; flex-shrink: 0;" alt="">
                <span><strong>Format Standar:</strong> <?= implode(' &bull; ', array_map(static fn (string $rule): string => e($rule), $formatRules)) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($tuNoticeRole !== null): ?>
            <!-- Yellow Notice Warning Box (Node #2:299) -->
            <div style="background: rgba(255, 224, 139, 0.25); border: 1px solid #FDE68A; border-radius: 4px; padding: 12px 14px; display: flex; gap: 10px; align-items: flex-start;">
                <img src="<?= asset('assets/icons/icon_warning_note.svg') ?>" style="width: 18px; height: 16px; flex-shrink: 0; margin-top: 2px;" alt="">
                <span style="font-size: 14px; color: #745B00; line-height: 1.5;">
                    Jika ada kesalahan format kecil saat pengajuan, <?= e($tuNoticeRole) ?> dapat memperbaikinya terlebih dahulu sebelum berkas diteruskan ke tahap selanjutnya.
                </span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Card Kanan: Alur Dokumen (Node #2:303, width: 374px) -->
    <div class="card" data-section="document-flow" style="width: 374px; flex-shrink: 0; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.06); display: flex; flex-direction: column;">
        <!-- Header -->
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
            <img src="<?= asset('assets/icons/icon_flow_route.svg') ?>" style="width: 16px; height: 16px;" alt="">
            <span style="font-size: 20px; font-weight: 700; color: #191C1F;">Alur Dokumen</span>
        </div>
        <div style="font-size: 14px; color: #64748B; margin-bottom: 24px;">
            <?= e($flowSubtitle) ?>
        </div>

        <!-- Stepper List Dinamis Sesuai Alur Dokumen (mulai 1., ditutup Selesai berikon checklist) -->
        <div class="figma-stepper-container" style="display: flex; flex-direction: column; gap: 0;">
            <?php
            $lastIdx = count($flowSteps) - 1;
            foreach ($flowSteps as $idx => $step):
                $isLast = ($idx === $lastIdx);
                $badge = $step['badge'] ?? null;
            ?>
                <div class="figma-stepper-row">
                    <div class="figma-stepper-axis">
                        <?php if (!empty($step['is_final'])): ?>
                            <div class="figma-stepper-circle figma-stepper-circle-done" aria-label="Selesai">
                                <svg width="13" height="10" viewBox="0 0 13 10" fill="none" aria-hidden="true">
                                    <path d="M1.5 5L4.8 8.3L11.5 1.7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                        <?php else: ?>
                            <div class="figma-stepper-circle"><?= (int) $step['number'] ?></div>
                        <?php endif; ?>
                        <?php if (!$isLast): ?>
                            <div class="figma-stepper-line"></div>
                        <?php endif; ?>
                    </div>
                    <div class="figma-stepper-content" style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div>
                            <div style="font-size: 16px; font-weight: 600; color: #191C1F;"><?= e($step['label']) ?></div>
                            <div style="font-size: 14px; color: #64748B; white-space: pre-line;"><?= e($step['sub']) ?></div>
                        </div>
                        <?php if (!empty($badge)): ?>
                            <?php if ($badge === 'Periksa'): ?>
                                <div class="figma-stepper-badge">
                                    <img src="<?= asset('assets/icons/icon_check_tu.svg') ?>" style="width: 10px; height: 11px;" alt="">
                                    <span><?= e($badge) ?></span>
                                </div>
                            <?php else: ?>
                                <div class="figma-stepper-badge-sign">
                                    <img src="<?= asset('assets/icons/icon_sign_badge.svg') ?>" style="width: 11px; height: 10px;" alt="">
                                    <span><?= e($badge) ?></span>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>
