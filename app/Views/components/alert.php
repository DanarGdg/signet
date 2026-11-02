<?php
use App\Helpers\Flash;
$flashes = Flash::all();
?>
<?php if (!empty($flashes)): ?>
    <div class="alert-container">
        <?php foreach ($flashes as $type => $message): ?>
            <div class="alert alert-<?= e($type) ?>" role="alert">
                <span><?= e($message) ?></span>
                <button type="button" onclick="this.parentElement.remove()" style="background: none; border: none; font-size: 16px; cursor: pointer; color: inherit; opacity: 0.7;">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
