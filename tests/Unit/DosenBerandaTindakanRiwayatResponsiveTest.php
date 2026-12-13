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
        $check('pt_sort_box_mobile', str_contains($perluTindakanCss, '.dpt-sort-box { width: 100%;'), 'dosen-perlu-tindakan.css must make .dpt-sort-box full width at <=576px');

        // 3. Perlu Tindakan Detail (detail.php + dosen-perlu-tindakan-detail.css)
        $detailCss = file_get_contents($baseDir . '/public/css/dosen-perlu-tindakan-detail.css') ?: '';
        $check('detail_1200', str_contains($detailCss, '@media (max-width: 1200px)'), 'dosen-perlu-tindakan-detail.css must use 1200px breakpoint');
        $check('detail_no_1100', !str_contains($detailCss, '@media (max-width: 1100px)'), 'dosen-perlu-tindakan-detail.css must not use legacy 1100px breakpoint');
        $check('detail_576', str_contains($detailCss, '@media (max-width: 576px)'), 'dosen-perlu-tindakan-detail.css must have 576px breakpoint');
        $check('detail_55dvh', str_contains($detailCss, 'height: 55dvh;'), 'dosen-perlu-tindakan-detail.css must scale PDF preview with 55dvh on mobile');
        $detail576Block = strstr($detailCss, '@media (max-width: 576px)') ?: '';
        $check('detail_pin_flex', str_contains($detail576Block, 'flex: 1 1 0;'), 'dosen-perlu-tindakan-detail.css must size 6-digit PIN boxes flexibly on <=576px');
        $check('detail_info_stack', str_contains($detail576Block, '.dptd-info-list > div {') && str_contains($detail576Block, 'text-align: left;'), 'dosen-perlu-tindakan-detail.css must stack metadata rows left-aligned on <=576px');

        $detailView = file_get_contents($baseDir . '/app/Views/dosen/perlu-tindakan/detail.php') ?: '';
        $check('detail_pdf_open_btn', str_contains($detailView, 'id="dosenPdfOpenBtn"'), 'detail.php must render Buka PDF button for mobile');
        $check('detail_pdf_download_btn', str_contains($detailView, 'id="dosenPdfDownloadBtn"'), 'detail.php must render Unduh PDF button for mobile');

        // 4. Riwayat Dosen (index.php + dosen.css)
        $riwayatView = file_get_contents($baseDir . '/app/Views/dosen/riwayat/index.php') ?: '';
        $check('riwayat_table_responsive', str_contains($riwayatView, 'class="table-responsive"'), 'Riwayat table must be wrapped in .table-responsive');
        $check('riwayat_no_inline_style', !str_contains($riwayatView, '<style>'), 'Riwayat view must not contain inline <style> block');
        $check('riwayat_empty_no_inline_padding', !str_contains($riwayatView, 'padding: 80px 24px;'), 'Riwayat empty state must not hardcode inline padding that overrides mobile CSS');

        $dosenCss = file_get_contents($baseDir . '/public/css/dosen.css') ?: '';
        $check('riwayat_css_576', str_contains($dosenCss, '@media (max-width: 576px)'), 'dosen.css must have 576px responsive rules for Riwayat');
        $check('riwayat_css_min', str_contains($dosenCss, 'min(280px, 100%)'), 'dosen.css must use min(280px, 100%) for Riwayat search form');
        $check('riwayat_empty_class', str_contains($dosenCss, '.dosen-riwayat-empty {'), 'dosen.css must define base .dosen-riwayat-empty styles');

        // 5. Tanda Tangan Mandiri Dosen (tanda-tangan-sendiri/create.php & index.php + partial bersama)
        $tandaTanganMandiriCreateView = file_get_contents($baseDir . '/app/Views/dosen/tanda-tangan-sendiri/create.php') ?: '';
        if (str_contains($tandaTanganMandiriCreateView, 'self-sign-create-page.php')) {
            $tandaTanganMandiriCreateView .= "\n" . (file_get_contents($baseDir . '/app/Views/components/self-sign-create-page.php') ?: '');
        }
        $check('tanda_tangan_mandiri_file_card_actions_class', str_contains($tandaTanganMandiriCreateView, 'class="wizard-file-card-actions"'), 'Dosen Tanda Tangan Mandiri create.php must use .wizard-file-card-actions instead of inline margin-left');
        $check('tanda_tangan_mandiri_detail_row_class', str_contains($tandaTanganMandiriCreateView, 'class="wizard-detail-row"'), 'Dosen Tanda Tangan Mandiri create.php must use .wizard-detail-row for wrapping detail rows');

        $tandaTanganMandiriIndexView = file_get_contents($baseDir . '/app/Views/dosen/tanda-tangan-sendiri/index.php') ?: '';
        if (str_contains($tandaTanganMandiriIndexView, 'self-sign-index-page.php')) {
            $tandaTanganMandiriIndexView .= "\n" . (file_get_contents($baseDir . '/app/Views/components/self-sign-index-page.php') ?: '');
        }
        $check('tanda_tangan_mandiri_empty_no_inline_padding', !str_contains($tandaTanganMandiriIndexView, 'padding: 64px 32px;'), 'Dosen Tanda Tangan Mandiri index.php empty state must not hardcode inline padding');

        return $results;
    }
}
