<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/core/Database.php';

$pdo = \Core\Database::getInstance()->getConnection();
if (!$pdo) {
    echo "Koneksi database gagal.\n";
    exit(1);
}

$migrationFile = BASE_PATH . '/database/master_admin.sql';
if (!file_exists($migrationFile)) {
    echo "File master_admin.sql tidak ditemukan.\n";
    exit(1);
}

$sql = file_get_contents($migrationFile);

try {
    $pdo->exec($sql);
    echo "database/master_admin.sql berhasil dieksekusi ke database signet_db!\n";
} catch (\PDOException $e) {
    echo "Error eksekusi master_admin.sql: " . $e->getMessage() . "\n";
    exit(1);
}

// Check columns and values
$stmt = $pdo->query("SHOW COLUMNS FROM document_types LIKE 'review_scope'");
$col = $stmt->fetch();
if ($col) {
    echo "Column review_scope exists: {$col['Type']}, default: {$col['Default']}\n";
} else {
    echo "Warning: column review_scope was not found!\n";
}

$types = $pdo->query("SELECT id, code, name, category, review_scope FROM document_types")->fetchAll();
echo "Document Types in signet_db:\n";
foreach ($types as $t) {
    echo " - [{$t['id']}] {$t['code']}: category={$t['category']}, review_scope={$t['review_scope']}\n";
}
