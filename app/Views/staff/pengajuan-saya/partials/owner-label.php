<?php
/**
 * Isi kolom "Atas Nama": ikon + teks.
 * Dipakai lewat include di dalam foreach, sehingga $doc berasal dari halaman pemanggil
 * (Dalam Proses, Selesai, Ditarik, dan Perlu Revisi).
 *
 * @var array{owner: string, owner_name?: string, owner_nim?: string} $doc
 */
$owner     = (string) ($doc['owner'] ?? '');
$ownerName = (string) ($doc['owner_name'] ?? '');
$ownerNim  = (string) ($doc['owner_nim'] ?? '');
?>
<div style="display: flex; align-items: flex-start; gap: 8px;">
    <?php if ($owner === 'internal'): ?>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0; margin-top: 2px;">
            <rect x="4" y="2" width="16" height="20" rx="1"/>
            <path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>
        </svg>
        <span style="white-space: nowrap;">Surat Internal Jurusan</span>
    <?php elseif ($owner === 'lecturer'): ?>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0; margin-top: 2px;">
            <circle cx="12" cy="8" r="4"/>
            <path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>
        </svg>
        <span style="white-space: nowrap;">Dosen: <?= e($ownerName) ?></span>
    <?php else: ?>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0; margin-top: 2px;">
            <path d="M22 10L12 5 2 10l10 5 10-5z"/>
            <path d="M6 12v5c3 3 9 3 12 0v-5"/>
        </svg>
        <div>
            <div style="white-space: nowrap;">Mahasiswa: <?= e($ownerName) ?></div>
            <?php if ($ownerNim !== ''): ?>
                <div style="font-size: 13px; color: #94A3B8; font-family: 'IBM Plex Mono', monospace;"><?= e($ownerNim) ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
