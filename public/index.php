<?php
declare(strict_types=1);

/**
 * SIGNET — Single Entry Point
 * Sistem Tanda Tangan Elektronik & Watermark
 */

if (PHP_SAPI === 'cli-server') {
    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $staticFile = __DIR__ . ($reqPath ?: '');
    if ($reqPath && $reqPath !== '/' && is_file($staticFile)) {
        return false;
    }
}

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/core/App.php';

\Core\App::run();
