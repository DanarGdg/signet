<?php
declare(strict_types=1);

/**
 * SIGNET — Single Entry Point
 * Sistem Tanda Tangan Elektronik & Watermark
 */

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/core/App.php';

\Core\App::run();
