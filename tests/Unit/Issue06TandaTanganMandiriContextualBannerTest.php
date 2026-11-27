<?php

declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class Issue06TandaTanganMandiriContextualBannerTest
{
    public function runAll(): array
    {
        $results = [];
        $methods = [
            'testUnconfiguredStateRemovesRedundantElements',
            'testMissingPinOnlyShowsSpecimenAndContextualPinBanner',
            'testConfiguredStateRemovesRedundantStatusAndShowsUbahPin',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[] = ['name' => $method, 'passed' => true, 'message' => 'OK'];
            } catch (\Throwable $e) {
                $results[] = ['name' => $method, 'passed' => false, 'message' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function getViews(): array
    {
        $base = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        return [
            'Mahasiswa' => [
                'path' => $base . '/app/Views/mahasiswa/self-sign/index.php',
                'sigUrl' => '/settings/signature',
                'pinUrl' => '/settings/pin',
            ],
            'Dosen' => [
                'path' => $base . '/app/Views/dosen/tanda-tangan-sendiri/index.php',
                'sigUrl' => '/dosen/pengaturan/tanda-tangan',
                'pinUrl' => '/dosen/pengaturan/keamanan-pin',
            ],
        ];
    }

    private function renderView(string $viewPath, array $user, bool $isConfigured): string
    {
        $recentSelfSigned = [];
        $totalSelfSigned = 0;
        $currentPage = 1;
        $totalPages = 1;

        ob_start();
        include $viewPath;
        return (string) ob_get_clean();
    }

    private function assertContains(string $needle, string $haystack, string $message): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException($message . " (expected: {$needle})");
        }
    }

    private function assertNotContains(string $needle, string $haystack, string $message): void
    {
        if (str_contains($haystack, $needle)) {
            throw new RuntimeException($message . " (unexpected: {$needle})");
        }
    }

    public function testUnconfiguredStateRemovesRedundantElements(): void
    {
        foreach ($this->getViews() as $role => $cfg) {
            $html = $this->renderView($cfg['path'], [
                'signature_image' => '',
                'pin_hash' => '',
            ], false);

            $this->assertNotContains('Ketentuan Pengguna', $html, "{$role}: Ketentuan Pengguna should be removed");
            $this->assertNotContains('Tanda tangan belum diatur', $html, "{$role}: redundant unconfigured signature status should be removed");
            $this->assertNotContains('PIN belum dibuat', $html, "{$role}: redundant unconfigured PIN status should be removed");
            $this->assertNotContains('Belum diatur', $html, "{$role}: Belum diatur badge should be removed");
            $this->assertContains('Atur Tanda Tangan', $html, "{$role}: banner should show Atur Tanda Tangan when specimen is missing");
            $this->assertContains($cfg['sigUrl'], $html, "{$role}: banner should link to signature settings when specimen is missing");
        }
    }

    public function testMissingPinOnlyShowsSpecimenAndContextualPinBanner(): void
    {
        $dummyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        foreach ($this->getViews() as $role => $cfg) {
            $html = $this->renderView($cfg['path'], [
                'signature_image' => $dummyPng,
                'pin_hash' => '',
            ], false);

            $this->assertContains('id="configuredSignatureImg"', $html, "{$role}: specimen preview should be rendered when specimen exists without PIN");
            $this->assertContains('Ubah Tanda Tangan', $html, "{$role}: Ubah Tanda Tangan button should be shown");
            $this->assertContains('Buat PIN', $html, "{$role}: Buat PIN button should be shown when PIN is missing");
            $this->assertContains($cfg['pinUrl'], $html, "{$role}: banner should link to PIN settings when only PIN is missing");
            $this->assertContains('Buat PIN keamanan 6 digit terlebih dahulu', $html, "{$role}: banner should show PIN-specific message");
            $this->assertNotContains('Tanda tangan tersimpan', $html, "{$role}: Tanda tangan tersimpan should be removed");
            $this->assertNotContains('PIN aktif', $html, "{$role}: PIN aktif should be removed");
            $this->assertNotContains('Diperbarui ', $html, "{$role}: Diperbarui text should be removed");
        }
    }

    public function testConfiguredStateRemovesRedundantStatusAndShowsUbahPin(): void
    {
        $dummyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        foreach ($this->getViews() as $role => $cfg) {
            $html = $this->renderView($cfg['path'], [
                'signature_image' => $dummyPng,
                'pin_hash' => '$2y$10$examplehash',
                'updated_at' => '2026-11-20 10:00:00',
            ], true);

            $this->assertContains('Ubah PIN', $html, "{$role}: Ubah PIN should be shown when PIN is configured");
            $this->assertNotContains('Tanda tangan tersimpan', $html, "{$role}: Tanda tangan tersimpan should be removed in configured state");
            $this->assertNotContains('PIN aktif', $html, "{$role}: PIN aktif should be removed in configured state");
            $this->assertNotContains('Diperbarui ', $html, "{$role}: Diperbarui text should be removed in configured state");
        }
    }
}
