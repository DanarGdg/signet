<?php
declare(strict_types=1);

/**
 * Disposable MySQL test for the consolidated schema.sql + seeds.sql setup.
 *
 * Usage:
 *   php bin/test-master-admin-routing.php [database_name]
 *
 * Environment:
 *   SIGNET_TEST_DB_HOST  (default 127.0.0.1)
 *   SIGNET_TEST_DB_PORT  (default 3306)
 *   SIGNET_TEST_DB_USER  (default root)
 *   SIGNET_TEST_DB_PASS  (default empty)
 *   SIGNET_TEST_DB_NAME  (overridden by the first CLI argument)
 *   SIGNET_TEST_DB_KEEP  (1 = keep the temporary database for inspection)
 */

define('BASE_PATH', dirname(__DIR__));

$host = getenv('SIGNET_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('SIGNET_TEST_DB_PORT') ?: '3306';
$user = getenv('SIGNET_TEST_DB_USER') ?: 'root';
$pass = getenv('SIGNET_TEST_DB_PASS');
$pass = $pass === false ? '' : $pass;
$keep = getenv('SIGNET_TEST_DB_KEEP') === '1';

$dbName = $argv[1] ?? (getenv('SIGNET_TEST_DB_NAME') ?: 'signet_test_schema_' . getmypid());
if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName) || stripos($dbName, 'test') === false) {
    fwrite(STDERR, "Temporary database name must contain only letters, numbers, underscores, and include 'test'.\n");
    exit(1);
}

$files = [
    'schema' => BASE_PATH . '/database/schema.sql',
    'seeds' => BASE_PATH . '/database/seeds.sql',
];

foreach ($files as $label => $path) {
    if (!is_file($path)) {
        fwrite(STDERR, "Required {$label} file not found: {$path}\n");
        exit(1);
    }
}

function runSqlFile(PDO $pdo, string $path, string $label): void
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException("Unable to read {$path}");
    }
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        throw new RuntimeException("SQL failed in {$label}: " . $e->getMessage(), 0, $e);
    }
}

function assertCount(PDO $pdo, string $sql, int $expected, string $label): void
{
    $actual = (int) $pdo->query($sql)->fetchColumn();
    if ($actual !== $expected) {
        throw new RuntimeException("{$label}: expected {$expected}, got {$actual}");
    }
    echo "  [PASS] {$label}: {$actual}\n";
}

$pdo = null;
$created = false;
$failure = null;
try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $pdo->exec("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    $pdo->exec("USE `{$dbName}`");

    echo "[1/3] Importing schema.sql\n";
    runSqlFile($pdo, $files['schema'], 'schema.sql');

    echo "[2/3] Rebuilding schema with seeded data and verifying seed idempotence\n";
    runSqlFile($pdo, $files['seeds'], 'seeds.sql (before schema rebuild)');
    assertCount($pdo, 'SELECT @@FOREIGN_KEY_CHECKS', 1, 'foreign key checks remain enabled for schema rebuild');
    runSqlFile($pdo, $files['schema'], 'schema.sql (rebuild with foreign keys enabled)');
    runSqlFile($pdo, $files['seeds'], 'seeds.sql (round 1)');
    runSqlFile($pdo, $files['seeds'], 'seeds.sql (round 2)');

    echo "[3/3] Checking schema and baseline data\n";
    assertCount($pdo, "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'document_types' AND COLUMN_NAME = 'review_scope'", 1, 'document_types.review_scope exists');
    assertCount($pdo, "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'class_name' AND CHARACTER_MAXIMUM_LENGTH >= 50", 1, 'formatted student class column exists');
    assertCount($pdo, "SELECT COUNT(*) FROM academic_units WHERE type = 'jurusan'", 7, 'PNJ departments seeded');
    assertCount($pdo, "SELECT COUNT(*) FROM academic_units WHERE type = 'prodi'", 40, 'PNJ study programs seeded');
    assertCount($pdo, "SELECT COUNT(*) FROM academic_units", 47, 'no academic unit duplicates after second seed');
    assertCount($pdo, "SELECT COUNT(*) FROM users", 5, 'five example accounts seeded once');
    assertCount($pdo, "SELECT COUNT(*) FROM users WHERE email IN ('mahasiswa@politeknik.ac.id','stafftu@politeknik.ac.id','verifikator@politeknik.ac.id','dosen@politeknik.ac.id','admin@politeknik.ac.id')", 5, 'each example account exists once');
    assertCount($pdo, "SELECT COUNT(*) FROM academic_units child LEFT JOIN academic_units parent ON parent.id = child.parent_id WHERE child.type = 'prodi' AND (parent.id IS NULL OR parent.type <> 'jurusan')", 0, 'every study program has a department parent');
    assertCount($pdo, "SELECT COUNT(*) FROM lecturers", 2, 'one Kaprodi and one Kajur profile seeded');
    assertCount($pdo, "SELECT COUNT(*) FROM staff", 1, 'one Staff TU profile seeded for workflow testing');
    assertCount($pdo, "SELECT COUNT(*) FROM admins", 1, 'one Master Admin profile seeded');
    assertCount($pdo, "SELECT COUNT(*) FROM positions WHERE name IN ('Kaprodi','Kajur')", 2, 'Kaprodi and Kajur assignments seeded once');
    assertCount($pdo, "SELECT COUNT(*) FROM approval_routes", 3, 'sample approval route seeded once');
    assertCount($pdo, "SELECT COUNT(*) FROM document_types WHERE code = 'SYS-LAINNYA-DOSEN' AND review_scope = 'dosen' AND academic_unit_id IS NULL", 1, 'shared Lainnya type seeded once');

    echo "RESULT: PASS\n";
} catch (Throwable $e) {
    fwrite(STDERR, "RESULT: FAIL - {$e->getMessage()}\n");
    $failure = $e;
} finally {
    if ($pdo instanceof PDO && $created && !$keep) {
        try {
            $pdo->exec("DROP DATABASE `{$dbName}`");
        } catch (Throwable $e) {
            fwrite(STDERR, "Warning: unable to drop temporary database {$dbName}: {$e->getMessage()}\n");
        }
    } elseif ($created) {
        echo "Temporary database retained: {$dbName}\n";
    }
}

if ($failure !== null) {
    exit(1);
}
