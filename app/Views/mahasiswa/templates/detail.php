<?php
$template = $template ?? [];
$user = auth_user();
$editableRules = is_array($template['editable_rules'] ?? null) ? $template['editable_rules'] : [];
$restrictedRules = is_array($template['restricted_rules'] ?? null) ? $template['restricted_rules'] : [];
$formatRules = is_array($template['format_rules'] ?? null) ? $template['format_rules'] : [];
$systemPlaceholders = is_array($template['system_placeholders'] ?? null) ? $template['system_placeholders'] : [];
$approvalSteps = is_array($template['approval_steps'] ?? null) ? $template['approval_steps'] : [];
$isDirectFlow = ($template['review_scope'] ?? '') === 'dosen';
$unitName = (string) ($template['unit_name'] ?? 'unit akademik terkait');
if ($isDirectFlow && $approvalSteps === []) {
    $approvalSteps = [['label' => 'Dosen Tujuan', 'badge' => 'Tanda Tangan']];
}
$templateExtension = strtolower(pathinfo((string) ($template['file_name'] ?? $template['file_path'] ?? ''), PATHINFO_EXTENSION));
$templateDescription = !empty($template['type_description'])
    ? $template['type_description']
    : ($template['description'] ?? '');
?>

<style>
    .template-detail-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .template-detail-action {
        min-height: 42px;
        padding: 0 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: 1px solid #0C7D9E;
        border-radius: 4px;
        background: #FFFFFF;
        color: #0C7D9E;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        transition: background 0.18s ease, color 0.18s ease, transform 0.18s ease;
    }
    .template-detail-action:hover {
        background: #F0F9FC;
        transform: translateY(-1px);
    }
    .template-detail-action--primary {
        background: #0C7D9E;
        color: #FFFFFF;
    }
    .template-detail-action--primary:hover {
        background: #096A86;
        color: #FFFFFF;
    }
    .template-detail-preview {
        background: #FFFFFF;
        border: 1px solid #DDE3EC;
        border-radius: 4px;
        padding: 20px;
        margin-bottom: 24px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.06);
    }
    .template-detail-preview iframe {
        width: 100%;
        height: 650px;
        border: 1px solid #DDE3EC;
        border-radius: 4px;
        background: #525659;
    }
    .docx-preview-stage {
        min-height: 568px;
        max-height: 720px;
        overflow: auto;
        border: 1px solid #DDE3EC;
        border-radius: 4px;
        background: #747B7F;
        padding: 20px;
    }
    .docx-preview-status {
        min-height: 520px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #FFFFFF;
        font-size: 14px;
        text-align: center;
    }
    .docx-preview-status[hidden] {
        display: none;
    }
    .docx-preview-content .docx-wrapper {
        background: transparent !important;
        padding: 0 !important;
    }
    .docx-preview-content .docx-wrapper > section.docx {
        margin: 0 auto 16px !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
    }
    .docx-preview-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 10px;
        color: #64748B;
        font-size: 12px;
    }
    .docx-preview-controls {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .docx-preview-zoom-button {
        width: 24px;
        height: 24px;
        border: 1px solid #CBD5E1;
        border-radius: 4px;
        background: #FFFFFF;
        color: #0B1F3A;
        cursor: pointer;
    }
    .docx-preview-zoom-button:hover {
        border-color: #0C7D9E;
        color: #0C7D9E;
    }
    .docx-preview-legend {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .docx-preview-legend-chip {
        width: 12px;
        height: 12px;
        border: 1px solid #7DD3FC;
        border-radius: 2px;
        background: #E0F2FE;
    }
    @media (max-width: 900px) {
        .template-detail-header { align-items: flex-start !important; }
        .template-detail-actions { width: 100%; }
        .detail-bottom-grid { flex-direction: column !important; }
        .detail-bottom-grid > .card { width: 100% !important; box-sizing: border-box; }
    }
    @media (max-width: 600px) {
        .template-detail-actions > a { flex: 1 1 100%; }
        .template-detail-preview { padding: 12px; }
        .template-detail-preview iframe { height: 480px; }
    }
    .btn-detail-outline,
    .btn-detail-primary {
        font-size: 16px !important;
        padding: 10px 20px !important;
        background-color: #0C7D9E;
        color: #FFFFFF;
    }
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
</style>

<!-- Top Header Section -->
<div class="template-detail-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 20px;">
    <!-- Title, Metadata Badges & Accent Line -->
    <div style="min-width: 0; flex: 1 1 420px;">
        <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 12px 0; letter-spacing: -0.01em; line-height: 1.2;">
            <?= e($template['name'] ?? 'Detail Template') ?>
        </h1>
        <?php if ($templateDescription !== ''): ?>
            <p style="font-size: 16px; color: #5B6B82; line-height: 1.5; margin: 0 0 12px;">
                <?= e($templateDescription) ?>
            </p>
        <?php endif; ?>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 14px;">
            <span style="background: #CFF4FC; color: #0C7D9E; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                <?= e($template['type_category'] ?? 'Magang') ?>
            </span>
            <span style="background: #E9EEF5; color: #64748B; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                Versi <?= e((string)($template['version'] ?? '2.1')) ?>
            </span>
            <span style="background: #E9EEF5; color: #64748B; font-size: 14px; font-weight: 600; padding: 4px 12px; border-radius: 4px;">
                Diperbarui <?= date('d M Y', strtotime($template['updated_at'] ?? 'now')) ?>
            </span>
        </div>
        <!-- Accent Line Horizontal -->
        <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
    </div>

    <div class="template-detail-actions">
        <a href="<?= base_url('/templates') ?>" class="template-detail-action" aria-label="Kembali ke daftar template">
            <span aria-hidden="true">&larr;</span> Kembali
        </a>
        <a href="<?= base_url('/submissions/create?type=' . (int) ($template['document_type_id'] ?? 0)) ?>" class="template-detail-action template-detail-action--primary">
            <span>Ajukan dengan Jenis Ini</span>
            <img src="<?= asset('assets/icons/icon_arrow_right.svg') ?>" style="width: 14px; height: 14px; filter: brightness(0) invert(1);" alt="">
        </a>
        <a href="<?= base_url('/templates/' . (int) $template['id'] . '/download') ?>" class="template-detail-action">
            <span aria-hidden="true">&#8595;</span> Unduh Template
        </a>
    </div>
</div>

<div class="template-detail-preview">
    <div style="display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px;">
        <h2 style="font-size: 20px; font-weight: 700; color: #064559; margin: 0;">Pratinjau template</h2>
        <span style="font-size: 13px; color: #64748B;">
            <?= e($template['file_name'] ?? basename(str_replace('\\', '/', (string) ($template['file_path'] ?? 'Berkas template')))) ?>
            <?php if (!empty($template['file_size_kb'])): ?> · <?= (int) $template['file_size_kb'] ?> KB<?php endif; ?>
        </span>
    </div>
    <?php if ($templateExtension === 'pdf'): ?>
        <iframe
            src="<?= base_url('/templates/' . (int) $template['id'] . '/download?inline=1') ?>"
            type="application/pdf"
            title="Pratinjau <?= e($template['name'] ?? 'template') ?>"
        ></iframe>
    <?php elseif ($templateExtension === 'docx'): ?>
        <div
            id="docxPreviewStage"
            class="docx-preview-stage"
            data-preview-url="<?= e(base_url('/templates/' . (int) $template['id'] . '/download')) ?>"
            role="region"
            aria-label="Pratinjau template DOCX"
        >
            <div id="docxPreviewStatus" class="docx-preview-status" role="status" aria-live="polite">
                Memuat pratinjau template...
            </div>
            <div id="docxPreviewStyles"></div>
            <div id="docxPreviewContent" class="docx-preview-content"></div>
        </div>
        <div class="docx-preview-footer">
            <div class="docx-preview-legend">
                <span class="docx-preview-legend-chip" aria-hidden="true"></span>
                <span>Penanda sistem pada template</span>
            </div>
            <div class="docx-preview-controls">
                <span id="docxPreviewPageCount">Menyiapkan halaman...</span>
                <button type="button" class="docx-preview-zoom-button" id="docxPreviewZoomOut" aria-label="Perkecil pratinjau">-</button>
                <span id="docxPreviewZoomLabel">100%</span>
                <button type="button" class="docx-preview-zoom-button" id="docxPreviewZoomIn" aria-label="Perbesar pratinjau">+</button>
            </div>
        </div>
    <?php else: ?>
        <div style="min-height: 220px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; text-align: center; background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 4px; padding: 24px;">
            <img src="<?= asset('assets/icons/icon-template-dokumen.svg') ?>" style="width: 32px; height: 40px;" alt="">
            <strong style="font-size: 16px; color: #0B1F3A;"><?= e($template['file_name'] ?? 'Berkas template') ?></strong>
            <span style="font-size: 14px; color: #64748B;">Pratinjau browser tidak tersedia untuk format DOCX. Unduh untuk melihat template yang digunakan.</span>
            <a href="<?= base_url('/templates/' . (int) $template['id'] . '/download') ?>" class="btn-detail-outline" style="text-decoration: none; border-radius: 4px;">Unduh template</a>
        </div>
    <?php endif; ?>
    <?php if ($templateExtension === 'pdf'): ?>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; font-size: 14px; color: #64748B;">
            <span>Pratinjau berkas template aktif: <?= e($template['file_name'] ?? '') ?></span>
            <a href="<?= base_url('/templates/' . (int) $template['id'] . '/download') ?>" style="color: #0C7D9E; font-weight: 500; font-size: 14px">Unduh template</a>
        </div>
    <?php endif; ?>
</div>
<?php if ($templateExtension === 'docx'): ?>
    <script src="<?= e(asset('vendor/jszip.min.js')) ?>"></script>
    <script src="<?= e(asset('vendor/docx-preview.min.js')) ?>"></script>
    <script>
    (function () {
        const stage = document.getElementById('docxPreviewStage');
        const status = document.getElementById('docxPreviewStatus');
        const content = document.getElementById('docxPreviewContent');
        const styles = document.getElementById('docxPreviewStyles');
        const pageCount = document.getElementById('docxPreviewPageCount');
        const zoomLabel = document.getElementById('docxPreviewZoomLabel');
        const zoomOut = document.getElementById('docxPreviewZoomOut');
        const zoomIn = document.getElementById('docxPreviewZoomIn');
        if (!stage || !status || !content || !styles || !pageCount || !zoomLabel || !zoomOut || !zoomIn) return;

        let zoom = 100;
        function applyZoom() {
            content.style.zoom = zoom + '%';
            zoomLabel.textContent = zoom + '%';
        }
        zoomOut.addEventListener('click', function () {
            zoom = Math.max(50, zoom - 10);
            applyZoom();
        });
        zoomIn.addEventListener('click', function () {
            zoom = Math.min(150, zoom + 10);
            applyZoom();
        });

        function updatePageCount() {
            const pages = Array.from(content.querySelectorAll('.docx-wrapper > section.docx'));
            if (pages.length === 0) return;
            const stageCenter = stage.getBoundingClientRect().top + stage.clientHeight / 2;
            let currentPage = 0;
            let closestDistance = Infinity;
            pages.forEach(function (page, index) {
                const bounds = page.getBoundingClientRect();
                if (bounds.top <= stageCenter && bounds.bottom >= stageCenter) {
                    currentPage = index;
                    closestDistance = 0;
                    return;
                }
                const distance = Math.min(
                    Math.abs(bounds.top - stageCenter),
                    Math.abs(bounds.bottom - stageCenter)
                );
                if (distance < closestDistance) {
                    closestDistance = distance;
                    currentPage = index;
                }
            });
            pageCount.textContent = 'Halaman ' + (currentPage + 1) + ' dari ' + pages.length;
        }
        stage.addEventListener('scroll', updatePageCount, { passive: true });

        async function renderDocxPreview() {
            try {
                if (!window.docx || typeof window.docx.renderAsync !== 'function') {
                    throw new Error('Renderer DOCX tidak tersedia.');
                }
                const response = await fetch(stage.dataset.previewUrl, { credentials: 'same-origin' });
                if (!response.ok) throw new Error('Berkas template tidak dapat dimuat.');
                await window.docx.renderAsync(
                    await response.blob(),
                    content,
                    styles,
                    {
                        inWrapper: true,
                        ignoreWidth: false,
                        ignoreHeight: false,
                        breakPages: true,
                        renderHeaders: true,
                        renderFooters: true,
                        useBase64URL: true,
                    }
                );

                pageCount.textContent = 'Halaman 1 dari ' + Math.max(content.querySelectorAll('.docx-wrapper > section.docx').length, 1);
                updatePageCount();
                status.hidden = true;
            } catch (error) {
                console.error('Gagal memuat pratinjau DOCX:', error);
                const message = error instanceof Error ? error.message : String(error);
                status.replaceChildren(
                    document.createTextNode('Pratinjau tidak dapat dimuat: ' + message + ' '),
                    document.createElement('br')
                );
                const downloadLink = document.createElement('a');
                downloadLink.href = stage.dataset.previewUrl;
                downloadLink.textContent = 'Unduh template';
                downloadLink.style.cssText = 'color:#FFFFFF;font-weight:700;';
                status.appendChild(downloadLink);
                pageCount.textContent = '';
            }
        }

        renderDocxPreview();
    })();
    </script>
    <div style="margin: -14px 0 24px; text-align: right; font-size: 11px; color: #64748B;">
        Pratinjau DOCX oleh docx-preview ·
        <a href="<?= e(asset('vendor/docx-preview-LICENSE.txt')) ?>" target="_blank" rel="noopener" style="color: #0C7D9E;">Lisensi Apache 2.0</a>
        · <a href="<?= e(asset('vendor/jszip-LICENSE.txt')) ?>" target="_blank" rel="noopener" style="color: #0C7D9E;">Lisensi JSZip</a>
    </div>
<?php endif; ?>

<!-- Bottom Row: 2-Column Cards (Figma Node #2:238) -->
<div class="detail-bottom-grid" style="display: flex; gap: 24px; align-items: flex-start; margin-bottom: 32px;">

    <!-- Card Kiri: Aturan Pengeditan (Node #2:239, flex: 1) -->
    <div class="card" style="flex: 1; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.06);">
        <!-- Title -->
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 24px;">
            <img src="<?= asset('assets/icons/icon_rules_edit.svg') ?>" style="width: 18px; height: 18px;" alt="">
            <span style="font-size: 24px; font-weight: 700; color: #191C1F;">Aturan Pengeditan</span>
        </div>

        <?php foreach ([
            ['title' => 'BOLEH DIUBAH', 'items' => $editableRules, 'icon' => 'icon_check_green.svg'],
            ['title' => 'JANGAN DIUBAH', 'items' => $restrictedRules, 'icon' => 'icon_ban_red.svg'],
        ] as $ruleGroup): ?>
            <div style="margin-bottom: 24px;">
                <div class="rule-title"><?= e($ruleGroup['title']) ?></div>
                <?php if ($ruleGroup['items'] === []): ?>
                    <p class="rule-desc">Belum ada aturan yang ditetapkan.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php foreach ($ruleGroup['items'] as $rule): ?>
                            <div class="rule-desc" style="display: flex; align-items: center; gap: 10px;">
                                <img src="<?= asset('assets/icons/' . $ruleGroup['icon']) ?>" style="width: 12px; height: 12px; flex-shrink: 0;" alt="">
                                <span><?= e($rule) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div style="margin-bottom: 24px;">
            <div class="rule-title" style="display: flex; align-items: center; gap: 6px;">
                <img src="<?= asset('assets/icons/icon_system_tag.svg') ?>" style="width: 18px; height: 10px;" alt="">
                <span>PENANDA SISTEM (JANGAN DIHAPUS ATAU DIUBAH)</span>
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 4px; padding: 14px 16px;">
                <?php if ($systemPlaceholders === []): ?>
                    <span class="rule-desc">Belum ada penanda sistem yang dikonfigurasi untuk template ini.</span>
                <?php else: ?>
                    <?php foreach ($systemPlaceholders as $marker): ?>
                        <div class="rule-desc" style="display: flex; align-items: center; gap: 12px;">
                            <code style="background: #F1F5F9; color: #0C7D9E; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: 14px;"><?= e($marker) ?></code>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($formatRules !== []): ?>
            <div class="rule-desc" style="border-top: 1px solid #DDE3EC; padding-top: 14px; margin-bottom: 16px;">
                <strong>Format:</strong>
                <?= e(implode(' • ', $formatRules)) ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Card Kanan: Alur Dokumen (Node #2:303, width: 374px) -->
    <div class="card" style="width: 374px; flex-shrink: 0; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.06); display: flex; flex-direction: column;">
        <!-- Header -->
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
            <img src="<?= asset('assets/icons/icon_flow_route.svg') ?>" style="width: 16px; height: 16px;" alt="">
            <span style="font-size: 20px; font-weight: 700; color: #191C1F;">Alur Dokumen</span>
        </div>
        <div style="font-size: 14px; color: #64748B; margin-bottom: 24px;">
            Sesuai pengaturan <?= e($unitName) ?>
        </div>

        <div class="figma-stepper-container" style="display: flex; flex-direction: column; gap: 0;">
            <?php
                $flowRows = array_merge(
                    [['label' => 'Diajukan', 'sub' => 'Anda', 'badge' => null]],
                    array_map(static function (array $step): array {
                        return [
                            'label' => $step['label'] ?? 'Pejabat',
                            'sub' => $step['sub'] ?? 'Nama belum ditentukan',
                            'badge' => $step['badge'] ?? null,
                        ];
                    }, $approvalSteps),
                    [['label' => 'Selesai', 'sub' => 'Dokumen dapat diunduh', 'badge' => null]]
                );
            ?>
            <?php foreach ($flowRows as $index => $step): ?>
                <?php $last = $index === count($flowRows) - 1; ?>
                <div class="figma-stepper-row">
                    <div class="figma-stepper-axis">
                        <div class="figma-stepper-circle"><?= $index + 1 ?></div>
                        <?php if (!$last): ?><div class="figma-stepper-line"></div><?php endif; ?>
                    </div>
                    <div class="figma-stepper-content" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                        <div>
                            <div style="font-size: 16px; font-weight: 600; color: #191C1F;"><?= e($step['label']) ?></div>
                            <div style="font-size: 14px; color: #64748B;"><?= e($step['sub']) ?></div>
                        </div>
                        <?php if (!empty($step['badge'])): ?>
                            <span class="<?= $step['badge'] === 'Tanda Tangan' ? 'figma-stepper-badge-sign' : 'figma-stepper-badge' ?>">
                                <?= e($step['badge']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>
