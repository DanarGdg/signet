<?php
/**
 * Komponen Reusable: Status Badge
 * 
 * @var string $status
 */

$statusClasses = [
    'checking_staff'     => 'needs-review',
    'in_verification'   => 'in-progress',
    'waiting_signature' => 'in-progress',
    'signed'            => 'completed',
    'rejected'          => 'rejected',
    'revision_needed'   => 'rejected',
];

$statusLabels = [
    'checking_staff'     => 'Diperiksa TU',
    'in_verification'   => 'Verifikasi',
    'waiting_signature' => 'Menunggu TTD',
    'signed'            => 'Selesai',
    'rejected'          => 'Ditolak',
    'revision_needed'   => 'Perlu Revisi',
];

$badgeClass = $statusClasses[$status] ?? 'in-progress';
$badgeLabel = $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status));
?>
<span class="badge-status <?= $badgeClass ?>">
    <?= e($badgeLabel) ?>
</span>
