<?php
/**
 * Konfigurasi Umum Aplikasi SIGNET
 */

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
$baseFolder = trim(str_replace(['\\', '/public'], ['/', ''], $scriptDir), '/');
$detectedBaseUrl = $protocol . $host . ($baseFolder !== '' ? '/' . $baseFolder : '');

return [
    'name'     => 'SIGNET — Sistem Tanda Tangan Elektronik & Watermark',
    'base_url' => $detectedBaseUrl,
    'env'      => 'development',
    'timezone' => 'Asia/Jakarta',
];
