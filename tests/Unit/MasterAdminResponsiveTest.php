<?php

declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class MasterAdminResponsiveTest
{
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
}
