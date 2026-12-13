<?php
declare(strict_types=1);
/**
 * Konfigurasi Umum Aplikasi SIGNET
 */

$envUrl = trim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''));
if ($envUrl !== '') {
    $detectedBaseUrl = rtrim($envUrl, '/');
} elseif (!empty($_SERVER['HTTP_HOST'])) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $protocol = $isHttps ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    $baseFolder = trim(str_replace(['\\', '/public'], ['/', ''], $scriptDir), '/');
    $detectedBaseUrl = $protocol . $host . ($baseFolder !== '' ? '/' . $baseFolder : '');
} else {
    $detectedBaseUrl = 'https://signet.pnj.ac.id';
}

return [
    'name'     => 'SIGNET — Sistem Tanda Tangan Elektronik & Watermark',
    'base_url' => $detectedBaseUrl,
    'env'      => 'development',
    'timezone' => 'Asia/Jakarta',
];
