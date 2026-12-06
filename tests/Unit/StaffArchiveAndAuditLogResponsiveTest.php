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
}
