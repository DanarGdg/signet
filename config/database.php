<?php
declare(strict_types=1);
/**
 * Konfigurasi Koneksi Database PostgreSQL
 */

$envFile = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__)) . '/.env';
$envVars = [];

if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            if (
                (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                (str_starts_with($val, "'") && str_ends_with($val, "'"))
            ) {
                $val = substr($val, 1, -1);
            }
            $envVars[$key] = $val;
        }
    }
}

$getEnv = static function (string $key, mixed $default = null) use ($envVars): mixed {
    if (array_key_exists($key, $envVars)) {
        return $envVars[$key];
    }
    $val = getenv($key);
    return $val !== false ? $val : $default;
};

return [
    'driver'    => (string) $getEnv('DB_DRIVER', 'pgsql'),
    'host'      => (string) $getEnv('DB_HOST', '127.0.0.1'),
    'port'      => (int) $getEnv('DB_PORT', 5432),
    'database'  => (string) $getEnv('DB_DATABASE', 'signet_db'),
    'username'  => (string) $getEnv('DB_USERNAME', 'postgres'),
    'password'  => (string) $getEnv('DB_PASSWORD', ''),
    'charset'   => 'UTF8',
    'options'   => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ],
];
