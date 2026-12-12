<?php

namespace Tests\Unit;

class DosenMintaSuratResponsiveTest
{
    public function runAll(): array
    {
        $tests = [
            'testDosenCssHasMintaSuratBreakpointsAndNoImportant',
            'testIndexViewUsesStepperAndStatusClasses',
            'testCreateViewUsesResponsiveLayoutClasses',
            'testDetailViewUsesTrackerAndKeyValueClasses',
        ];

        $results = [];
        foreach ($tests as $test) {
            try {
                $this->$test();
                $results[$test] = ['passed' => true];
            } catch (\Throwable $e) {
                $results[$test] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    public function testDosenCssHasMintaSuratBreakpointsAndNoImportant(): void
    {
        $css = file_get_contents(dirname(__DIR__, 2) . '/public/css/dosen.css');
        assert($css !== false, 'public/css/dosen.css must exist');
        assert(str_contains($css, '@media (max-width: 992px)'), 'dosen.css must use 992px breakpoint');
        assert(str_contains($css, '@media (max-width: 768px)'), 'dosen.css must use 768px breakpoint');
        assert(str_contains($css, '@media (max-width: 576px)'), 'dosen.css must use 576px breakpoint');
        assert(str_contains($css, '.minta-surat-stepper'), 'dosen.css must style .minta-surat-stepper');
        assert(str_contains($css, '.minta-surat-sticky-bar'), 'dosen.css must style .minta-surat-sticky-bar');
        assert(str_contains($css, '.minta-surat-detail-tracker'), 'dosen.css must style .minta-surat-detail-tracker');
        assert(str_contains($css, '.minta-surat-kv-row'), 'dosen.css must style .minta-surat-kv-row');
        assert(str_contains($css, '.minta-surat-kv-value'), 'dosen.css must style .minta-surat-kv-value');
        assert(str_contains($css, '.minta-surat-search-form'), 'dosen.css must style .minta-surat-search-form');
        assert(str_contains($css, '.minta-surat-success-card') && str_contains($css, 'max-height: 90dvh;'), 'dosen.css must bound .minta-surat-success-card to 90dvh');
        assert(!str_contains($css, '!important'), 'dosen.css must not rely on !important');
    }

    public function testIndexViewUsesStepperAndStatusClasses(): void
    {
        $indexView = file_get_contents(dirname(__DIR__, 2) . '/app/Views/dosen/minta-surat/index.php');
        assert($indexView !== false, 'dosen/minta-surat/index.php must exist');
        assert(!str_contains($indexView, '<style>'), 'index.php must not contain inline <style> blocks');
        assert(str_contains($indexView, 'minta-surat-stepper'), 'index.php must use .minta-surat-stepper');
        assert(str_contains($indexView, 'minta-surat-status-col'), 'index.php must use .minta-surat-status-col');
        assert(str_contains($indexView, 'minta-surat-tabs'), 'index.php must use .minta-surat-tabs');
        assert(str_contains($indexView, 'minta-surat-tab'), 'index.php must use .minta-surat-tab for status tabs');
        assert(!str_contains($indexView, 'padding: 12px 20px;'), 'index.php tabs must not hardcode inline padding that overrides responsive CSS');
        assert(str_contains($indexView, 'minta-surat-search-form'), 'index.php must use .minta-surat-search-form');
        assert(!str_contains($indexView, 'min-width: 240px;'), 'index.php search input must not hardcode inline min-width: 240px');
    }

    public function testCreateViewUsesResponsiveLayoutClasses(): void
    {
        $createView = file_get_contents(dirname(__DIR__, 2) . '/app/Views/dosen/minta-surat/create.php');
        assert($createView !== false, 'dosen/minta-surat/create.php must exist');
        assert(!str_contains($createView, '@media (max-width: 992px)'), 'create.php must not contain inline responsive @media blocks');
        assert(!str_contains($createView, '@media (max-width: 1024px)'), 'create.php must not override sticky bar at 1024px (collides with desktop sidebar on 993px-1024px)');
        assert(str_contains($createView, 'minta-surat-sticky-bar'), 'create.php must use .minta-surat-sticky-bar');
        assert(str_contains($createView, 'minta-surat-form-col'), 'create.php must use .minta-surat-form-col');
        assert(str_contains($createView, 'minta-surat-help-col'), 'create.php must use .minta-surat-help-col');
        assert(str_contains($createView, 'minta-surat-success-card'), 'create.php must use .minta-surat-success-card for bounded success modal');
    }

    public function testDetailViewUsesTrackerAndKeyValueClasses(): void
    {
        $detailView = file_get_contents(dirname(__DIR__, 2) . '/app/Views/dosen/minta-surat/detail.php');
        assert($detailView !== false, 'dosen/minta-surat/detail.php must exist');
        assert(!str_contains($detailView, '<style>'), 'detail.php must not contain inline <style> blocks');
        assert(str_contains($detailView, 'minta-surat-detail-main'), 'detail.php must use .minta-surat-detail-main');
        assert(str_contains($detailView, 'minta-surat-detail-tracker'), 'detail.php must use .minta-surat-detail-tracker');
        assert(str_contains($detailView, 'minta-surat-kv-row'), 'detail.php must use .minta-surat-kv-row');
        assert(str_contains($detailView, 'minta-surat-kv-value'), 'detail.php must use .minta-surat-kv-value');
        assert(!str_contains($detailView, 'text-align: right;'), 'detail.php key-value rows must not inline text-align: right (overrides mobile left alignment)');
    }
}
