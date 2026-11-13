<?php
/**
 * Komponen Reusable: Stat Metric Cards Staff TU
 * Berdasarkan Desain Figma Node #151:4692 - #151:4714
 * 
 * @var array $counts
 */
?>
<div class="staff-stats-grid">
    <!-- 1. PERLU DIPERIKSA (Frame 421) -->
    <div class="staff-stat-card">
        <div class="staff-stat-icon-wrapper card-needs-review">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
        </div>
        <div class="staff-stat-info">
            <span class="staff-stat-label">PERLU DIPERIKSA</span>
            <span class="staff-stat-value"><?= (int) ($counts['needs_review'] ?? 0) ?></span>
        </div>
    </div>

    <!-- 2. SEDANG BERJALAN (Frame 422) -->
    <div class="staff-stat-card">
        <div class="staff-stat-icon-wrapper card-in-progress">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
        </div>
        <div class="staff-stat-info">
            <span class="staff-stat-label">SEDANG BERJALAN</span>
            <span class="staff-stat-value"><?= (int) ($counts['in_progress'] ?? 0) ?></span>
        </div>
    </div>

    <!-- 3. MENUNGGU PEJABAT (Frame 423) -->
    <div class="staff-stat-card">
        <div class="staff-stat-icon-wrapper card-waiting-signature">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
        </div>
        <div class="staff-stat-info">
            <span class="staff-stat-label">MENUNGGU PEJABAT</span>
            <span class="staff-stat-value"><?= (int) ($counts['waiting_signature'] ?? 0) ?></span>
        </div>
    </div>

    <!-- 4. SELESAI HARI INI (Frame 424) -->
    <div class="staff-stat-card">
        <div class="staff-stat-icon-wrapper card-completed">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
        </div>
        <div class="staff-stat-info">
            <span class="staff-stat-label">SELESAI HARI INI</span>
            <span class="staff-stat-value"><?= (int) ($counts['completed_today'] ?? 0) ?></span>
        </div>
    </div>
</div>
