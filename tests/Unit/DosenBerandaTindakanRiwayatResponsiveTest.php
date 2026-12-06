<?php

declare(strict_types=1);

namespace Tests\Unit;

class DosenBerandaTindakanRiwayatResponsiveTest
{
    public function runAll(): array
    {
        $baseDir = dirname(__DIR__, 2);
        $results = [];

        $check = function (string $name, bool $condition, string $message) use (&$results): void {
            $results[$name] = [
                'passed' => $condition,
                'error' => $condition ? '' : $message,
            ];
        };

        // 1. Beranda Dosen (dosen-dashboard.css)
        $dashboardCss = file_get_contents($baseDir . '/public/css/dosen-dashboard.css') ?: '';
        $check('dashboard_992', str_contains($dashboardCss, '@media (max-width: 992px)'), 'dosen-dashboard.css must use 992px breakpoint');
        $check('dashboard_576', str_contains($dashboardCss, '@media (max-width: 576px)'), 'dosen-dashboard.css must use 576px breakpoint');
        $check('dashboard_no_900', !str_contains($dashboardCss, '@media (max-width: 900px)'), 'dosen-dashboard.css must not use legacy 900px breakpoint');
        $check('dashboard_no_600', !str_contains($dashboardCss, '@media (max-width: 600px)'), 'dosen-dashboard.css must not use legacy 600px breakpoint');
        $check('dashboard_stat_1col', str_contains($dashboardCss, '.dosen-stat-grid { grid-template-columns: 1fr;'), 'dosen-stat-grid must collapse to 1 column at <=576px');

        // 2. Perlu Tindakan (dosen-perlu-tindakan.css)
        $perluTindakanCss = file_get_contents($baseDir . '/public/css/dosen-perlu-tindakan.css') ?: '';
        $check('pt_1200', str_contains($perluTindakanCss, '@media (max-width: 1200px)'), 'dosen-perlu-tindakan.css must use 1200px breakpoint');
        $check('pt_992', str_contains($perluTindakanCss, '@media (max-width: 992px)'), 'dosen-perlu-tindakan.css must use 992px breakpoint');
        $check('pt_768', str_contains($perluTindakanCss, '@media (max-width: 768px)'), 'dosen-perlu-tindakan.css must use 768px breakpoint');
        $check('pt_576', str_contains($perluTindakanCss, '@media (max-width: 576px)'), 'dosen-perlu-tindakan.css must use 576px breakpoint');
        $check('pt_no_600', !str_contains($perluTindakanCss, '@media (max-width: 600px)'), 'dosen-perlu-tindakan.css must not use legacy 600px breakpoint');

        // 3. Perlu Tindakan Detail (detail.php + dosen-perlu-tindakan-detail.css)
        $detailCss = file_get_contents($baseDir . '/public/css/dosen-perlu-tindakan-detail.css') ?: '';
        $check('detail_1200', str_contains($detailCss, '@media (max-width: 1200px)'), 'dosen-perlu-tindakan-detail.css must use 1200px breakpoint');
        $check('detail_no_1100', !str_contains($detailCss, '@media (max-width: 1100px)'), 'dosen-perlu-tindakan-detail.css must not use legacy 1100px breakpoint');
        $check('detail_576', str_contains($detailCss, '@media (max-width: 576px)'), 'dosen-perlu-tindakan-detail.css must have 576px breakpoint');
        $check('detail_55dvh', str_contains($detailCss, 'height: 55dvh;'), 'dosen-perlu-tindakan-detail.css must scale PDF preview with 55dvh on mobile');

        $detailView = file_get_contents($baseDir . '/app/Views/dosen/perlu-tindakan/detail.php') ?: '';
        $check('detail_pdf_open_btn', str_contains($detailView, 'id="dosenPdfOpenBtn"'), 'detail.php must render Buka PDF button for mobile');
        $check('detail_pdf_download_btn', str_contains($detailView, 'id="dosenPdfDownloadBtn"'), 'detail.php must render Unduh PDF button for mobile');

        // 4. Riwayat Dosen (index.php + dosen.css)
        $riwayatView = file_get_contents($baseDir . '/app/Views/dosen/riwayat/index.php') ?: '';
        $check('riwayat_table_responsive', str_contains($riwayatView, 'class="table-responsive"'), 'Riwayat table must be wrapped in .table-responsive');
        $check('riwayat_no_inline_style', !str_contains($riwayatView, '<style>'), 'Riwayat view must not contain inline <style> block');

        $dosenCss = file_get_contents($baseDir . '/public/css/dosen.css') ?: '';
        $check('riwayat_css_576', str_contains($dosenCss, '@media (max-width: 576px)'), 'dosen.css must have 576px responsive rules for Riwayat');
        $check('riwayat_css_min', str_contains($dosenCss, 'min(280px, 100%)'), 'dosen.css must use min(280px, 100%) for Riwayat search form');

        // 5. Notifikasi Drawer (dosen-notification-drawer.css)
        $notifCss = file_get_contents($baseDir . '/public/css/dosen-notification-drawer.css') ?: '';
        $check('notif_576', str_contains($notifCss, '@media (max-width: 576px)'), 'dosen-notification-drawer.css must use 576px breakpoint');
        $check('notif_no_520', !str_contains($notifCss, '@media (max-width: 520px)'), 'dosen-notification-drawer.css must not use legacy 520px breakpoint');
        $check('notif_full_width', str_contains($notifCss, '.dosen-notif-drawer { width: 100vw; }'), 'dosen-notification-drawer.css must go full width at <=576px');

        return $results;
    }
}
