<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/core/Database.php';

$pdo = \Core\Database::getInstance()->getConnection();
if (!$pdo) {
    echo "Koneksi database gagal.\n";
    exit(1);
}

try {
    $requiredColumns = [
        'document_types' => ['review_scope', 'editable_rules', 'restricted_rules', 'format_rules', 'system_placeholders'],
        'students' => ['class_name'],
    ];
    $columnCheck = $pdo->prepare("
        SELECT CHARACTER_MAXIMUM_LENGTH
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = :table
          AND COLUMN_NAME = :column
    ");
    $missing = [];

    foreach ($requiredColumns as $table => $columns) {
        foreach ($columns as $column) {
            $columnCheck->execute(['table' => $table, 'column' => $column]);
            $length = $columnCheck->fetchColumn();
            if ($length === false || ($table === 'students' && $column === 'class_name' && (int) $length < 50)) {
                $missing[] = "{$table}.{$column}";
            }
        }
    }

    if ($missing !== []) {
        echo "Schema database belum mencakup versi saat ini (belum ada: " . implode(', ', $missing) . "). database/schema.sql adalah skema instalasi baru dan tidak aman dijalankan pada database berisi data.\n";
        exit(1);
    }

    echo "Skema database sudah mencakup perubahan SIGNET; migrasi terpisah tidak diperlukan.\n";
} catch (\PDOException $e) {
    echo "Error saat memeriksa skema database: " . $e->getMessage() . "\n";
    exit(1);
}
