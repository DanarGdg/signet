<?php
$steps = $steps ?? [];
$flush = !empty($flushSteps);
?>
<div class="landing-steps-list <?= $flush ? 'is-flush' : '' ?>">
    <?php foreach ($steps as $index => $step): ?>
        <div class="landing-step-item">
            <span class="landing-step-num"><?= sprintf('%02d', $index + 1) ?></span>
            <div class="landing-step-body">
                <div class="landing-step-title"><?= e($step['title']) ?></div>
                <div class="landing-step-desc"><?= e($step['desc']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
