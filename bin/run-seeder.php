<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/core/Database.php';

$pdo = \Core\Database::getInstance()->getConnection();
if (!$pdo) {
    echo "Koneksi database gagal.\n";
    exit(1);
}

$seedsFile = BASE_PATH . '/database/seeds.sql';
if (!file_exists($seedsFile)) {
    echo "File seeds.sql tidak ditemukan.\n";
    exit(1);
}

$sql = file_get_contents($seedsFile);

// Execute multiple statements
try {
    $pdo->exec($sql);
    echo "seeds.sql berhasil dieksekusi ke database yang dikonfigurasi.\n";
} catch (\PDOException $e) {
    echo "Error eksekusi seeds.sql: " . $e->getMessage() . "\n";
    exit(1);
}
