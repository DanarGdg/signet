<?php

declare(strict_types=1);

namespace Tests\Unit;

class StaffArchiveAndAuditLogResponsiveTest
{
    public function runAll(): array
    {
        $results = [];
        $methods = [
            'testBukuBesarArsipAndDrawerResponsive',
            'testLogAuditStaffTuResponsive',
            'testStickyDecisionBarAlignsWithSidebarAt993To1024px',
            'testArchiveAndPermintaanDosenAvoidInlineDoublePadding',
            'testPermintaanDosenAndPengajuanSayaFiltersWrapSafelyAt320px',
            'testPengajuanSayaDetailMobilePreviewAndTimelineResponsive',
            'testPermintaanDosenDetailModalsUseSharedResponsiveCloseAndFooter',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'message' => 'OK'];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'message' => $e->getMessage()];
            }
        }

        return $results;
    }

    public function testBukuBesarArsipAndDrawerResponsive(): void
    {
        $baseDir = dirname(__DIR__, 2);

        $archiveView = file_get_contents($baseDir . '/app/Views/staff/archive/index.php');
        if ($archiveView === false) {
            throw new \RuntimeException('staff/archive/index.php must exist');
        }
        if (!str_contains($archiveView, '<div class="table-responsive">')) {
            throw new \RuntimeException('Tabel Buku Besar Arsip harus dibungkus dalam <div class="table-responsive">');
        }
        if (!str_contains($archiveView, 'archive-stats-grid')) {
            throw new \RuntimeException('Grid metrik Buku Besar Arsip harus memakai kelas .archive-stats-grid');
        }
        if (!str_contains($archiveView, 'archive-kv-row')) {
            throw new \RuntimeException('Baris kunci-nilai drawer arsip harus memakai kelas .archive-kv-row');
        }
        if (!str_contains($archiveView, 'archive-drawer-footer-actions')) {
            throw new \RuntimeException('Tombol footer drawer arsip harus memakai kelas .archive-drawer-footer-actions');
        }

        $staffCss = file_get_contents($baseDir . '/public/css/staff.css');
        if ($staffCss === false) {
            throw new \RuntimeException('public/css/staff.css must exist');
        }
        if (!str_contains($staffCss, '@media (max-width: 992px)') || !str_contains($staffCss, '@media (max-width: 576px)')) {
            throw new \RuntimeException('staff.css harus memiliki breakpoint 992px dan 576px untuk Buku Besar Arsip');
        }
        if (!str_contains($staffCss, '100vw') || !str_contains($staffCss, '100dvh')) {
            throw new \RuntimeException('Drawer Buku Besar Arsip harus menggunakan 100vw dan 100dvh pada layar sempit');
        }
    }

    public function testLogAuditStaffTuResponsive(): void
    {
        $baseDir = dirname(__DIR__, 2);

        $auditCss = file_get_contents($baseDir . '/public/css/activity-logs.css');
        if ($auditCss === false) {
            throw new \RuntimeException('public/css/activity-logs.css must exist');
        }
        if (!str_contains($auditCss, '@media (max-width: 992px)') || !str_contains($auditCss, '@media (max-width: 576px)')) {
            throw new \RuntimeException('activity-logs.css harus memiliki breakpoint 992px dan 576px untuk Log Audit');
        }
        if (!str_contains($auditCss, '.activity-main-tabs')) {
            throw new \RuntimeException('activity-logs.css harus menata .activity-main-tabs');
        }
        if (!str_contains($auditCss, 'min-width: 0')) {
            throw new \RuntimeException('Bilah filter Log Audit harus fleksibel pada ponsel (min-width: 0)');
        }

        $auditView = file_get_contents($baseDir . '/app/Views/staff/activity-logs/index.php');
        if ($auditView === false) {
            throw new \RuntimeException('staff/activity-logs/index.php must exist');
        }
        if (!str_contains($auditView, 'table-responsive') && !str_contains($auditCss, 'overflow-x: auto')) {
            throw new \RuntimeException('Tabel Log Audit harus berada dalam kontainer gulir aman');
        }
    }

    public function testStickyDecisionBarAlignsWithSidebarAt993To1024px(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $staffCss = file_get_contents($baseDir . '/public/css/staff.css');
        if ($staffCss === false) {
            throw new \RuntimeException('public/css/staff.css must exist');
        }

        if ($this->mediaBlocksMatch($staffCss, '@media (max-width: 1024px)', '/\.staff-decision-bar-sticky\s*\{[^}]*left:\s*0\b/s')) {
            throw new \RuntimeException('.staff-decision-bar-sticky tidak boleh memakai left: 0 pada @media (max-width: 1024px) karena sidebar masih tampil hingga > 992px');
        }

        if (!$this->mediaBlocksMatch($staffCss, '@media (max-width: 992px)', '/\.staff-decision-bar-sticky\s*\{[^}]*left:\s*0\b/s')) {
            throw new \RuntimeException('.staff-decision-bar-sticky harus berpindah ke left: 0 pada @media (max-width: 992px)');
        }
    }

    private function mediaBlocksMatch(string $css, string $query, string $pattern): bool
    {
        $offset = 0;
        $step = strlen($query);
        while (($pos = strpos($css, $query, $offset)) !== false) {
            if (preg_match($pattern, $this->extractBraceBlock($css, $pos)) === 1) {
                return true;
            }
            $offset = $pos + $step;
        }
        return false;
    }

    private function extractBraceBlock(string $css, int $startPos): string
    {
        $openPos = strpos($css, '{', $startPos);
        if ($openPos === false) {
            return '';
        }
        $depth = 0;
        $len = strlen($css);
        for ($i = $openPos; $i < $len; $i++) {
            if ($css[$i] === '{') {
                $depth++;
            } elseif ($css[$i] === '}') {
                $depth--;
                if ($depth === 0) {
                    return substr($css, $openPos, $i - $openPos + 1);
                }
            }
        }
        return substr($css, $openPos);
    }

    public function testArchiveAndPermintaanDosenAvoidInlineDoublePadding(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $views = [
            'app/Views/staff/archive/index.php',
            'app/Views/staff/permintaan-dosen/index.php',
            'app/Views/staff/permintaan-dosen/detail.php',
        ];

        foreach ($views as $relPath) {
            $html = file_get_contents($baseDir . '/' . $relPath);
            if ($html === false) {
                throw new \RuntimeException("{$relPath} must exist");
            }
            if (preg_match('/class="[^"]*staff-queue-container[^"]*"[^>]*style="[^"]*padding:\s*24px\s+20px/', $html) === 1) {
                throw new \RuntimeException("{$relPath} tidak boleh memakai inline padding: 24px 20px pada kontainer utama (menyebabkan double padding di mobile/tablet)");
            }
            if (!str_contains($html, 'staff-padded-page')) {
                throw new \RuntimeException("{$relPath} harus memakai kelas .staff-padded-page agar padding desktop terjaga dan 0 di <= 992px");
            }
        }

        $staffCss = file_get_contents($baseDir . '/public/css/staff.css');
        if ($staffCss === false || !str_contains($staffCss, '.staff-padded-page')) {
            throw new \RuntimeException('staff.css harus mendefinisikan .staff-padded-page beserta override padding: 0 pada <= 992px');
        }
    }

    public function testPermintaanDosenAndPengajuanSayaFiltersWrapSafelyAt320px(): void
    {
        $baseDir = dirname(__DIR__, 2);

        $permintaanIndex = file_get_contents($baseDir . '/app/Views/staff/permintaan-dosen/index.php');
        if ($permintaanIndex === false) {
            throw new \RuntimeException('staff/permintaan-dosen/index.php must exist');
        }
        if (str_contains($permintaanIndex, 'class="permintaan-filter-target"') && preg_match('/class="permintaan-filter-target"[^>]*style="[^"]*display:\s*inline-flex/', $permintaanIndex) === 1) {
            throw new \RuntimeException('.permintaan-filter-target tidak boleh memakai inline display: inline-flex agar aturan responsif di staff.css dapat membungkus rapi di 320px');
        }

        $ownerFilter = file_get_contents($baseDir . '/app/Views/staff/pengajuan-saya/partials/owner-filter.php');
        if ($ownerFilter === false) {
            throw new \RuntimeException('staff/pengajuan-saya/partials/owner-filter.php must exist');
        }
        if (preg_match('/style="[^"]*width:\s*220px/', $ownerFilter) === 1) {
            throw new \RuntimeException('owner-filter.php tidak boleh memakai inline width: 220px karena meluap di layar 320px');
        }
        if (!str_contains($ownerFilter, 'pengajuan-owner-filter') || !str_contains($ownerFilter, 'pengajuan-owner-select')) {
            throw new \RuntimeException('owner-filter.php harus memakai kelas semantik .pengajuan-owner-filter dan .pengajuan-owner-select');
        }

        $pengajuanCss = file_get_contents($baseDir . '/public/css/pengajuan-saya.css');
        if ($pengajuanCss === false || !str_contains($pengajuanCss, '.pengajuan-owner-filter') || !str_contains($pengajuanCss, '.pengajuan-owner-select')) {
            throw new \RuntimeException('pengajuan-saya.css harus menata .pengajuan-owner-filter dan .pengajuan-owner-select termasuk responsif <= 576px');
        }
    }

    public function testPengajuanSayaDetailMobilePreviewAndTimelineResponsive(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $detailCss = file_get_contents($baseDir . '/public/css/staff-pengajuan-detail.css');
        if ($detailCss === false) {
            throw new \RuntimeException('public/css/staff-pengajuan-detail.css must exist');
        }

        $pos768 = strpos($detailCss, '@media (max-width: 768px)');
        if ($pos768 === false) {
            throw new \RuntimeException('staff-pengajuan-detail.css harus memiliki @media (max-width: 768px)');
        }
        $mobileCss = substr($detailCss, $pos768);

        if (!str_contains($mobileCss, '.spd-preview {') && !str_contains($mobileCss, '.spd-preview{')) {
            throw new \RuntimeException('staff-pengajuan-detail.css harus menyesuaikan tinggi .spd-preview di mobile agar tidak terkunci 720px');
        }
        if (!str_contains($mobileCss, '.spd-title') || !str_contains($mobileCss, '.spd-card')) {
            throw new \RuntimeException('staff-pengajuan-detail.css harus merapikan ukuran .spd-title dan padding .spd-card pada <= 576px');
        }
        if (!str_contains($mobileCss, '.spd-step-date') || !str_contains($mobileCss, 'white-space: normal')) {
            throw new \RuntimeException('staff-pengajuan-detail.css harus membiarkan .spd-step-date membungkus rapi pada layar sempit');
        }
    }

    public function testPermintaanDosenDetailModalsUseSharedResponsiveCloseAndFooter(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $detailView = file_get_contents($baseDir . '/app/Views/staff/permintaan-dosen/detail.php');
        if ($detailView === false) {
            throw new \RuntimeException('app/Views/staff/permintaan-dosen/detail.php must exist');
        }

        if (preg_match('/class="[^"]*\bmodal-footer\b[^"]*"[^>]*style="/', $detailView) === 1) {
            throw new \RuntimeException('Modal footer pada staff/permintaan-dosen/detail.php tidak boleh memakai inline style yang menimpa responsive.css <= 576px');
        }
        if (substr_count($detailView, 'class="modal-close permintaan-modal-close"') < 2) {
            throw new \RuntimeException('Tombol tutup #sendModal dan #rejectModal wajib memakai kelas .modal-close agar target sentuh 44x44px coarse pointer berlaku');
        }
        if (substr_count($detailView, 'class="modal-footer permintaan-modal-footer"') < 2) {
            throw new \RuntimeException('Footer #sendModal dan #rejectModal wajib memakai kelas .modal-footer.permintaan-modal-footer');
        }

        $staffCss = file_get_contents($baseDir . '/public/css/staff.css');
        if ($staffCss === false || !str_contains($staffCss, '.permintaan-modal-footer') || !str_contains($staffCss, '.permintaan-modal-close')) {
            throw new \RuntimeException('public/css/staff.css harus mendefinisikan .permintaan-modal-footer dan .permintaan-modal-close');
        }
    }
}
