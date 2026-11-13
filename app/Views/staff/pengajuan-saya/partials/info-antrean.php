<?php
/* Kartu info dengan garis kiri biru, mengarah ke Antrean Dokumen. Dipakai di Dalam Proses dan Ditarik. */
?>
<div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; background: #F0F9FB; border: 1px solid #CDE7EF; border-left: 4px solid #0C7D9E; border-radius: 4px; padding: 14px 18px;">
    <div style="display: flex; align-items: flex-start; gap: 12px; min-width: 0;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0; margin-top: 2px;">
            <circle cx="12" cy="12" r="10"/>
            <path d="M12 16v-4M12 8h.01"/>
        </svg>
        <p style="margin: 0; font-size: 16px; color: #34445C; line-height: 1.5;">
            Di sini Anda memantau dokumen yang Anda ajukan sendiri. Dokumen mahasiswa yang perlu Anda periksa ada di <strong>Antrean Dokumen</strong>.
        </p>
    </div>
    <a href="<?= base_url('/staff/queue/needs-review') ?>" style="display: inline-flex; align-items: center; gap: 6px; font-size: 16px; font-weight: 700; color: #0C7D9E; text-decoration: none; white-space: nowrap;">
        <span>Buka Antrean</span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="9 18 15 12 9 6"></polyline>
        </svg>
    </a>
</div>
