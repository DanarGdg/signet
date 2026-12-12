<?php

declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class MasterAdminResponsiveTest
{
    private const MODAL_VIEWS = [
        'app/Views/admin/jurusan-prodi.php',
        'app/Views/admin/program-studi.php',
        'app/Views/admin/log-audit.php',
        'app/Views/admin/pengguna.php',
        'app/Views/admin/pengguna-mahasiswa.php',
        'app/Views/admin/pengguna-dosen.php',
        'app/Views/admin/pengguna-staff.php',
    ];

    private string $baseDir;

    public function __construct()
    {
        $this->baseDir = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
    }

    public function runAll(): array
    {
        $results = [];
        $methods = [
            'testBerandaMasterAdminResponsive',
            'testUnitAkademikResponsive',
            'testPenggunaResponsive',
            'testLogAuditMasterAdminResponsive',
            'testSearchInputAndFiltersSafeOnNarrowMobile',
            'testCardPaddingAndPaginationWrapOnMobile',
            'testMasterAdminModalsUseDynamicViewportAndScrollableBody',
            'testAllMasterAdminTablesIsolatedScrollAndTouchTargets',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function assertContains(string $haystack, string $needle, string $message): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException($message);
        }
    }

    private function assertMatches(string $pattern, string $subject, string $message): void
    {
        if (preg_match($pattern, $subject) !== 1) {
            throw new RuntimeException($message);
        }
    }

    private function readFileOrFail(string $relativePath): string
    {
        $content = file_get_contents($this->baseDir . '/' . $relativePath);
        if ($content === false) {
            throw new RuntimeException("File not found: {$relativePath}");
        }
        return $content;
    }

    public function testBerandaMasterAdminResponsive(): void
    {
        $berandaCss = $this->readFileOrFail('public/css/admin-beranda.css');
        $this->assertContains($berandaCss, '@media (max-width: 992px)', 'admin-beranda.css must have 992px breakpoint');
        $this->assertContains($berandaCss, '@media (max-width: 768px)', 'admin-beranda.css must have 768px breakpoint');
        $this->assertContains($berandaCss, '@media (max-width: 576px)', 'admin-beranda.css must have 576px breakpoint');
        $this->assertContains($berandaCss, 'repeat(2,', 'admin-beranda.css .admin-stats-grid must drop to 2 columns at <= 992px');
        $this->assertContains($berandaCss, '.admin-attention-item', 'admin-beranda.css must style .admin-attention-item');

        $berandaView = $this->readFileOrFail('app/Views/admin/beranda.php');
        $this->assertContains($berandaView, 'admin-table-responsive', 'beranda.php summary table must be wrapped in .admin-table-responsive');
    }

    public function testUnitAkademikResponsive(): void
    {
        $jurusanCss = $this->readFileOrFail('public/css/admin-jurusan.css');
        $this->assertContains($jurusanCss, '@media (max-width: 768px)', 'admin-jurusan.css must have 768px breakpoint');

        $prodiCss = $this->readFileOrFail('public/css/admin-prodi.css');
        $this->assertContains($prodiCss, '@media (max-width: 768px)', 'admin-prodi.css must have 768px breakpoint');

        $jurusanView = $this->readFileOrFail('app/Views/admin/jurusan-prodi.php');
        $this->assertContains($jurusanView, 'admin-table-responsive', 'jurusan-prodi.php table must be wrapped in .admin-table-responsive');

        $prodiView = $this->readFileOrFail('app/Views/admin/program-studi.php');
        $this->assertContains($prodiView, 'admin-table-responsive', 'program-studi.php table must be wrapped in .admin-table-responsive');
    }

    public function testPenggunaResponsive(): void
    {
        $penggunaCss = $this->readFileOrFail('public/css/admin-pengguna.css');
        $this->assertContains($penggunaCss, '@media (max-width: 768px)', 'admin-pengguna.css must have 768px breakpoint');
        $this->assertContains($penggunaCss, '@media (max-width: 576px)', 'admin-pengguna.css must have 576px breakpoint');
        if (!str_contains($penggunaCss, 'min-width: 40px') && !str_contains($penggunaCss, 'min-height: 40px')) {
            throw new RuntimeException('admin-pengguna.css action buttons must have >= 40px touch target');
        }

        $globalCss = $this->readFileOrFail('public/css/admin-global.css');
        $this->assertContains($globalCss, '@media (max-width: 768px)', 'admin-global.css must have 768px breakpoint');
        $this->assertContains($globalCss, '@media (max-width: 576px)', 'admin-global.css must have 576px breakpoint');
    }

    public function testLogAuditMasterAdminResponsive(): void
    {
        $auditCss = $this->readFileOrFail('public/css/admin-audit.css');
        $this->assertContains($auditCss, '@media (max-width: 768px)', 'admin-audit.css must have 768px breakpoint');
        $this->assertContains($auditCss, '@media (max-width: 576px)', 'admin-audit.css must have 576px breakpoint');

        $auditView = $this->readFileOrFail('app/Views/admin/log-audit.php');
        $this->assertContains($auditView, 'admin-table-responsive', 'log-audit.php table must be wrapped in .admin-table-responsive');
    }

    private function extractMediaBlocks(string $css, string $query): string
    {
        $combined = '';
        $offset = 0;
        while (($pos = strpos($css, $query, $offset)) !== false) {
            $openPos = strpos($css, '{', $pos);
            if ($openPos === false) {
                break;
            }
            $depth = 0;
            $len = strlen($css);
            for ($i = $openPos; $i < $len; $i++) {
                if ($css[$i] === '{') {
                    $depth++;
                } elseif ($css[$i] === '}') {
                    $depth--;
                    if ($depth === 0) {
                        $combined .= substr($css, $openPos, $i - $openPos + 1) . "\n";
                        $offset = $i + 1;
                        break;
                    }
                }
            }
            if ($depth !== 0) {
                $combined .= substr($css, $openPos) . "\n";
                break;
            }
        }
        return $combined;
    }

    public function testSearchInputAndFiltersSafeOnNarrowMobile(): void
    {
        $globalCss = $this->readFileOrFail('public/css/admin-global.css');
        $mobileGlobal576 = $this->extractMediaBlocks($globalCss, '@media (max-width: 576px)');

        $this->assertMatches(
            '/\.admin-search-input-wrap[^{]*\{[^}]*min-width:\s*0\b/s',
            $mobileGlobal576,
            'admin-global.css @media (max-width: 576px) must reset .admin-search-input-wrap min-width: 0 to prevent card overflow at 320px'
        );
        $this->assertMatches(
            '/\.admin-filter-select[^{]*\{[^}]*min-width:\s*0\b/s',
            $mobileGlobal576,
            'admin-global.css @media (max-width: 576px) must reset .admin-filter-select min-width: 0 for narrow viewports'
        );

        $penggunaCss = $this->readFileOrFail('public/css/admin-pengguna.css');
        $mobilePengguna = $this->extractMediaBlocks($penggunaCss, '@media (max-width: 768px)')
            . $this->extractMediaBlocks($penggunaCss, '@media (max-width: 576px)');
        $this->assertContains(
            $mobilePengguna,
            '.admin-user-filter .admin-filter-select',
            'admin-pengguna.css must size .admin-user-filter .admin-filter-select safely on mobile'
        );
    }

    public function testCardPaddingAndPaginationWrapOnMobile(): void
    {
        $globalCss = $this->readFileOrFail('public/css/admin-global.css');
        $mobileGlobal576 = $this->extractMediaBlocks($globalCss, '@media (max-width: 576px)');

        $this->assertMatches(
            '/\.admin-card\s*\{[^}]*padding:/s',
            $mobileGlobal576,
            'admin-global.css @media (max-width: 576px) must tighten .admin-card padding for small screens'
        );
        $this->assertMatches(
            '/\.admin-pagination-controls\s*\{[^}]*flex-wrap:\s*wrap\b/s',
            $globalCss,
            'admin-global.css .admin-pagination-controls must enable flex-wrap: wrap to avoid horizontal overflow'
        );
    }

    public function testMasterAdminModalsUseDynamicViewportAndScrollableBody(): void
    {
        $globalCss = $this->readFileOrFail('public/css/admin-global.css');
        $responsiveCss = $this->readFileOrFail('public/css/responsive.css');

        $this->assertContains($globalCss, '90dvh', 'admin-global.css .admin-modal-content must use 90dvh dynamic viewport cap');
        $this->assertContains($responsiveCss, '.admin-modal-content', 'responsive.css must bound .admin-modal-content');
        $this->assertContains($responsiveCss, '.modal-signet-dialog', 'responsive.css must bound .modal-signet-dialog');
        $this->assertContains($responsiveCss, '.admin-modal-body', 'responsive.css must make .admin-modal-body scrollable');
        $this->assertContains($responsiveCss, '.modal-signet-body', 'responsive.css must make .modal-signet-body scrollable');

        foreach (self::MODAL_VIEWS as $viewPath) {
            $html = $this->readFileOrFail($viewPath);
            $this->assertContains($html, 'admin-modal-backdrop', "{$viewPath} must use .admin-modal-backdrop");
            $this->assertContains($html, 'admin-modal-content', "{$viewPath} must use .admin-modal-content");
            $this->assertContains($html, 'admin-modal-body', "{$viewPath} must use .admin-modal-body");
        }
    }

    public function testAllMasterAdminTablesIsolatedScrollAndTouchTargets(): void
    {
        $globalCss = $this->readFileOrFail('public/css/admin-global.css');
        $this->assertMatches(
            '/\.admin-table-responsive\s*\{[^}]*max-width:\s*100%/s',
            $globalCss,
            'admin-global.css .admin-table-responsive must enforce max-width: 100% for isolated horizontal scroll'
        );

        $mobileGlobal768 = $this->extractMediaBlocks($globalCss, '@media (max-width: 768px)');
        $this->assertMatches(
            '/\.admin-table\s+\.staff-icon-action\s*\{[^}]*min-width:\s*40px[^}]*min-height:\s*40px/s',
            $mobileGlobal768,
            'admin-global.css @media (max-width: 768px) must keep .admin-table .staff-icon-action at >= 40px touch target'
        );

        $tableViews = array_merge(['app/Views/admin/beranda.php'], self::MODAL_VIEWS);
        foreach ($tableViews as $viewPath) {
            $html = $this->readFileOrFail($viewPath);
            $this->assertContains($html, 'admin-table-responsive', "{$viewPath} must wrap its table in .admin-table-responsive");
        }
    }
}
