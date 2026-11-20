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

    <!-- Action Button -->
    <a href="<?= base_url('/submissions/create?type=' . (int) ($template['document_type_id'] ?? 0)) ?>" class="btn-detail-outline"
       style="display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 50px; box-sizing: border-box; padding: 0 28px !important; font-weight: 600; border-radius: 8px; white-space: nowrap; text-decoration: none; background: #0C7D9E; box-shadow: 0 2px 4px -2px rgba(0, 99, 126, 0.25), 0 4px 8px -2px rgba(0, 99, 126, 0.2); transition: background 0.2s;"
       onmouseover="this.style.background='#096A86'" onmouseout="this.style.background='#0C7D9E'">
        <span>Ajukan dengan Jenis Ini</span>
        <img src="<?= asset('assets/icons/icon_arrow_right.svg') ?>" style="width: 14px; height: 14px;" alt="">
    </a>
</div>

<div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 20px; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.06); margin-bottom: 24px;">
    <?php if ($templateExtension === 'pdf'): ?>
        <iframe
            src="<?= base_url('/templates/' . (int) $template['id'] . '/download?inline=1') ?>"
            style="width: 100%; height: 650px; border: 1px solid #DDE3EC; border-radius: 4px; background: #525659;"
            type="application/pdf"
            title="Pratinjau <?= e($template['name'] ?? 'template') ?>"
        ></iframe>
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
                    array_map(static function (array $step) use ($unitName): array {
                        return [
                            'label' => $step['label'] ?? 'Pejabat',
                            'sub' => $unitName,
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
