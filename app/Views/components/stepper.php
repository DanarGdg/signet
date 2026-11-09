<?php
/**
 * Komponen Reusable: Stepper / Timeline Tracker
 * Sesuai Desain Figma Node #49:710 & #49:993
 * 
 * @var array $steps
 * @var int $currentStep
 * @var string $status
 */

$defaultSteps = [
    1 => ['title' => 'Diajukan', 'role' => 'Pemohon (Mahasiswa)'],
    2 => ['title' => 'Pemeriksaan Berkas', 'role' => 'Staff Tata Usaha'],
    3 => ['title' => 'Verifikasi Akademik', 'role' => 'KPS / Sekjur'],
    4 => ['title' => 'Penandatanganan', 'role' => 'Dosen / Kajur'],
    5 => ['title' => 'Dokumen Sah', 'role' => 'Selesai & Terverifikasi'],
];

$activeStep = (int) ($currentStep ?? 1);
$currentStatus = (string) ($status ?? 'checking_staff');
?>
<div class="stepper-timeline-container" style="display: flex; flex-direction: column; gap: 20px; padding: 8px 0;">
    <?php foreach ($defaultSteps as $stepNumber => $stepInfo): ?>
        <?php
            $isCompleted = ($stepNumber < $activeStep) || ($currentStatus === 'signed' && $stepNumber <= 5);
            $isCurrent = ($stepNumber === $activeStep) && ($currentStatus !== 'signed');
            $isRevision = ($stepNumber === $activeStep) && ($currentStatus === 'revision_needed');
        ?>
        <div class="stepper-item" style="display: flex; gap: 14px; position: relative;">
            <?php if ($stepNumber < 5): ?>
                <div class="stepper-line" style="position: absolute; left: 15px; top: 32px; bottom: -20px; width: 2px; background: <?= $isCompleted ? 'var(--primary)' : '#E2E8F0' ?>;"></div>
            <?php endif; ?>

            <div class="stepper-icon-circle" style="
                width: 32px; 
                height: 32px; 
                border-radius: 50%; 
                display: flex; 
                align-items: center; 
                justify-content: center; 
                flex-shrink: 0; 
                z-index: 2;
                font-size: 13px;
                font-weight: 600;
                <?php if ($isRevision): ?>
                    background: #FEE2E2; color: #DC2626; border: 2px solid #EF4444;
                <?php elseif ($isCompleted): ?>
                    background: var(--primary); color: #FFFFFF;
                <?php elseif ($isCurrent): ?>
                    background: #FEF3C7; color: #B45309; border: 2px solid #F59E0B;
                <?php else: ?>
                    background: #F8FAFC; color: #94A3B8; border: 2px solid #E2E8F0;
                <?php endif; ?>
            ">
                <?php if ($isRevision): ?>
                    ✕
                <?php elseif ($isCompleted): ?>
                    ✓
                <?php else: ?>
                    <?= $stepNumber ?>
                <?php endif; ?>
            </div>

            <div class="stepper-content" style="flex: 1; padding-top: 4px;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                    <div style="font-size: 14px; font-weight: 600; color: <?= ($isCompleted || $isCurrent) ? 'var(--text-primary)' : 'var(--text-secondary)' ?>;">
                        <?= e($stepInfo['title']) ?>
                    </div>
                    <?php if ($isRevision): ?>
                        <span class="badge" style="background: #FEE2E2; color: #DC2626; font-size: 11px; padding: 2px 8px; border-radius: 4px;">Perlu Revisi</span>
                    <?php elseif ($isCompleted): ?>
                        <span class="badge" style="background: #DCFCE7; color: #15803D; font-size: 11px; padding: 2px 8px; border-radius: 4px;">Disetujui</span>
                    <?php elseif ($isCurrent): ?>
                        <span class="badge" style="background: #FEF3C7; color: #B45309; font-size: 11px; padding: 2px 8px; border-radius: 4px;">Sedang Diproses</span>
                    <?php endif; ?>
                </div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">
                    <?= e($stepInfo['role']) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
