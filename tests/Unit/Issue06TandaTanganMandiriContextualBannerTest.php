<?php

declare(strict_types=1);

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        return 'http://localhost' . $path;
    }
}

if (!function_exists('asset')) {
    function asset(string $path = ''): string
    {
        return 'http://localhost/' . ltrim($path, '/');
    }
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

function assertContainsText(string $needle, string $haystack, string $message): void
{
    if (!str_contains($haystack, $needle)) {
        fwrite(STDERR, "FAILED: {$message}\nExpected to find: {$needle}\n");
        exit(1);
    }
}

function assertNotContainsText(string $needle, string $haystack, string $message): void
{
    if (str_contains($haystack, $needle)) {
        fwrite(STDERR, "FAILED: {$message}\nDid not expect to find: {$needle}\n");
        exit(1);
    }
}

function renderSelfSignView(string $viewPath, array $user, bool $isConfigured): string
{
    $recentSelfSigned = [];
    $totalSelfSigned = 0;
    $currentPage = 1;
    $totalPages = 1;

    ob_start();
    include $viewPath;
    return (string) ob_get_clean();
}

$mahasiswaView = __DIR__ . '/../../app/Views/mahasiswa/self-sign/index.php';
$dosenView = __DIR__ . '/../../app/Views/dosen/tanda-tangan-sendiri/index.php';

$views = [
    'Mahasiswa' => [
        'path' => $mahasiswaView,
        'sigUrl' => '/settings/signature',
        'pinUrl' => '/settings/pin',
    ],
    'Dosen' => [
        'path' => $dosenView,
        'sigUrl' => '/dosen/pengaturan/tanda-tangan',
        'pinUrl' => '/dosen/pengaturan/keamanan-pin',
    ],
];

foreach ($views as $role => $cfg) {
    // Case 1: Fully unconfigured (no specimen, no PIN)
    $htmlUnconfigured = renderSelfSignView($cfg['path'], [
        'signature_image' => '',
        'pin_hash' => '',
    ], false);

    assertNotContainsText('Ketentuan Pengguna', $htmlUnconfigured, "{$role}: Ketentuan Pengguna should be removed");
    assertNotContainsText('Tanda tangan belum diatur', $htmlUnconfigured, "{$role}: redundant unconfigured signature status should be removed");
    assertNotContainsText('PIN belum dibuat', $htmlUnconfigured, "{$role}: redundant unconfigured PIN status should be removed");
    assertNotContainsText('Belum diatur', $htmlUnconfigured, "{$role}: Belum diatur badge should be removed");
    assertContainsText('Atur Tanda Tangan', $htmlUnconfigured, "{$role}: banner should show Atur Tanda Tangan when specimen is missing");
    assertContainsText($cfg['sigUrl'], $htmlUnconfigured, "{$role}: banner should link to signature settings when specimen is missing");

    // Case 2: Specimen saved, PIN missing
    $htmlMissingPin = renderSelfSignView($cfg['path'], [
        'signature_image' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        'pin_hash' => '',
    ], false);

    assertContainsText('id="configuredSignatureImg"', $htmlMissingPin, "{$role}: specimen preview should be rendered when specimen exists without PIN");
    assertContainsText('Ubah Tanda Tangan', $htmlMissingPin, "{$role}: Ubah Tanda Tangan button should be shown");
    assertContainsText('Buat PIN', $htmlMissingPin, "{$role}: Buat PIN button should be shown when PIN is missing");
    assertContainsText($cfg['pinUrl'], $htmlMissingPin, "{$role}: banner should link to PIN settings when only PIN is missing");
    assertContainsText('Buat PIN keamanan 6 digit terlebih dahulu', $htmlMissingPin, "{$role}: banner should show PIN-specific message");
    assertNotContainsText('Tanda tangan tersimpan', $htmlMissingPin, "{$role}: Tanda tangan tersimpan should be removed");
    assertNotContainsText('PIN aktif', $htmlMissingPin, "{$role}: PIN aktif should be removed");
    assertNotContainsText('Diperbarui ', $htmlMissingPin, "{$role}: Diperbarui text should be removed");

    // Case 3: Fully configured (specimen + PIN)
    $htmlConfigured = renderSelfSignView($cfg['path'], [
        'signature_image' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        'pin_hash' => '$2y$10$examplehash',
        'updated_at' => '2026-11-20 10:00:00',
    ], true);

    assertContainsText('Ubah PIN', $htmlConfigured, "{$role}: Ubah PIN should be shown when PIN is configured");
    assertNotContainsText('Tanda tangan tersimpan', $htmlConfigured, "{$role}: Tanda tangan tersimpan should be removed in configured state");
    assertNotContainsText('PIN aktif', $htmlConfigured, "{$role}: PIN aktif should be removed in configured state");
    assertNotContainsText('Diperbarui ', $htmlConfigured, "{$role}: Diperbarui text should be removed in configured state");
}

echo "OK: All Issue 06 contextual banner and card simplification assertions passed.\n";
