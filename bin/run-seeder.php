<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/core/Database.php';

$args = array_slice($argv ?? [], 1);
$fresh = in_array('--fresh', $args, true);
$withTesting = in_array('--with-testing', $args, true);

$pdo = \Core\Database::getInstance()->getConnection();
if (!$pdo) {
    echo "Koneksi database gagal.\n";
    exit(1);
}

$files = [];
if ($fresh) {
    $files[] = BASE_PATH . '/database/schema.sql';
    $files[] = BASE_PATH . '/database/plpgsql.sql';
}
$files[] = BASE_PATH . '/database/seeds.sql';
if ($withTesting) {
    $files[] = BASE_PATH . '/database/seeds_testing.sql';
}

foreach ($files as $file) {
    if (!file_exists($file)) {
        echo "File tidak ditemukan: " . basename($file) . "\n";
        exit(1);
    }
}

try {
    if ($fresh) {
        $pdo->exec('DROP SCHEMA public CASCADE; CREATE SCHEMA public;');
        echo "Schema public berhasil di-reset.\n";
    }

    foreach ($files as $file) {
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new \RuntimeException("Gagal membaca file: " . basename($file));
        }
        $pdo->exec($sql);
        echo basename($file) . " berhasil dieksekusi ke database signet_db!\n";
    }
} catch (\Throwable $e) {
    echo "Error eksekusi SQL: " . $e->getMessage() . "\n";
    exit(1);
}
