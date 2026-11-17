<?php
declare(strict_types=1);

/**
 * SIGNET Master Admin Routing SQL Harness (bin/test-master-admin-routing.php)
 *
 * Creates a disposable MySQL database, imports the baseline schema/seeds, then
 * applies database/master_admin.sql and database/seeds_master_admin.sql twice
 * to prove both files are idempotent. Finally it asserts the routing fixtures
 * exist exactly once.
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

$dbName = $argv[1] ?? (getenv('SIGNET_TEST_DB_NAME') ?: 'signet_test_routing_' . getmypid());
if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) {
    fwrite(STDERR, "Invalid temporary database name: {$dbName}\n");
    exit(1);
}
if (stripos($dbName, 'test') === false) {
    fwrite(STDERR, "Refusing to use '{$dbName}': the temporary database name must contain 'test'.\n");
    exit(1);
}

$files = [
    'schema' => BASE_PATH . '/database/schema.sql',
    'baseline seeds' => BASE_PATH . '/database/seeds.sql',
    'migration' => BASE_PATH . '/database/master_admin.sql',
    'fixtures' => BASE_PATH . '/database/seeds_master_admin.sql',
];

echo "================================================================================\n";
echo "SIGNET MASTER ADMIN UNIT-ROUTING SQL HARNESS\n";
echo "================================================================================\n";
echo "Temporary DB : {$dbName}\n";
echo "Server       : {$host}:{$port}\n";
echo "--------------------------------------------------------------------------------\n";

$missing = [];
foreach ($files as $label => $path) {
    if (!is_file($path)) {
        $missing[] = "{$label}: {$path}";
    }
}
if ($missing !== []) {
    echo "[FAIL] Required SQL file(s) missing:\n";
    foreach ($missing as $item) {
        echo "       - {$item}\n";
    }
    echo "RESULT: harness cannot run until the SQL foundation exists.\n";
    exit(1);
}

$failures = 0;
$checks = 0;

function check(bool $condition, string $label, string $detail = ''): void
{
    global $failures, $checks;
    $checks++;
    if ($condition) {
        echo "  [PASS] {$label}\n";
        return;
    }
    $failures++;
    echo "  [FAIL] {$label}" . ($detail !== '' ? " ({$detail})" : '') . "\n";
}

function scalar(PDO $pdo, string $sql, array $params = []): mixed
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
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

$pdo = null;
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
    $pdo->exec("USE `{$dbName}`");
    echo "[1/4] Importing baseline schema and seeds\n";
    runSqlFile($pdo, $files['schema'], 'schema.sql');
    runSqlFile($pdo, $files['baseline seeds'], 'seeds.sql');

    echo "[2/4] Applying master_admin.sql + seeds_master_admin.sql (round 1)\n";
    runSqlFile($pdo, $files['migration'], 'master_admin.sql round 1');
    runSqlFile($pdo, $files['fixtures'], 'seeds_master_admin.sql round 1');

    echo "[3/4] Re-applying master_admin.sql + seeds_master_admin.sql (round 2)\n";
    runSqlFile($pdo, $files['migration'], 'master_admin.sql round 2');
    runSqlFile($pdo, $files['fixtures'], 'seeds_master_admin.sql round 2');

    echo "[4/4] Asserting schema, fixtures, and idempotence\n";

    $column = $pdo->query("
        SELECT DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'document_types'
          AND COLUMN_NAME = 'review_scope'
    ")->fetch();

    check($column !== false, 'document_types.review_scope column exists');
    if ($column !== false) {
        $type = strtolower((string) $column['DATA_TYPE']);
        $columnType = strtolower((string) $column['COLUMN_TYPE']);
        check(
            $type === 'enum' || $type === 'varchar',
            'review_scope uses an enum (or safe varchar) type',
            "got {$type}"
        );
        check(
            str_contains($columnType, 'prodi')
                && str_contains($columnType, 'jurusan')
                && str_contains($columnType, 'dosen'),
            'review_scope restricts values to prodi|jurusan|dosen',
            "got {$columnType}"
        );
        check($column['IS_NULLABLE'] === 'NO', 'review_scope is NOT NULL');
        check(
            strtolower((string) $column['COLUMN_DEFAULT']) === 'prodi',
            'review_scope defaults to prodi',
            'got ' . (string) $column['COLUMN_DEFAULT']
        );
    }

    check(
        (int) scalar($pdo, "SELECT COUNT(*) FROM document_types WHERE review_scope IS NULL OR review_scope NOT IN ('prodi','jurusan','dosen')") === 0,
        'every document type has a valid review scope'
    );

    $scope = fn (string $sql, array $params = []): mixed => scalar($pdo, $sql, $params);

    // Backfill semantics from the existing seed data.
    check(
        (string) $scope("SELECT review_scope FROM document_types WHERE code = 'ACC-TA'") === 'dosen',
        'direct-Dosen type ACC-TA is backfilled to dosen scope'
    );
    check(
        (string) $scope("SELECT review_scope FROM document_types WHERE code = 'SK-AKTIF'") === 'jurusan',
        'Jurusan-owned pejabat type SK-AKTIF is backfilled to jurusan scope'
    );

    // Baseline rows must not be duplicated by either round.
    check((int) $scope("SELECT COUNT(*) FROM academic_units WHERE code = 'JTIK'") === 1, 'baseline academic unit JTIK remains unique');
    check((int) $scope("SELECT COUNT(*) FROM users WHERE email = 'stafftu@politeknik.ac.id'") === 1, 'baseline staff account remains unique');
    check((int) $scope("SELECT COUNT(*) FROM document_types WHERE code = 'SK-AKTIF'") === 1, 'baseline document type remains unique');

    // Fixture hierarchy.
    $jurusan = $pdo->query("SELECT id, type, parent_id, is_active FROM academic_units WHERE code = 'JTK'")->fetch();
    check($jurusan !== false, 'fixture Jurusan JTK exists exactly once');
    if ($jurusan !== false) {
        check($jurusan['type'] === 'jurusan', 'fixture JTK is a Jurusan');
        check($jurusan['parent_id'] === null, 'fixture JTK has no parent');
        check((int) $jurusan['is_active'] === 1, 'fixture JTK is active');
    }

    foreach (['TK01' => 'D4 Teknologi Kimia Industri', 'TK02' => 'D3 Teknik Kimia'] as $code => $name) {
        $prodi = $pdo->query("SELECT id, name, type, parent_id FROM academic_units WHERE code = '{$code}'")->fetch();
        check($prodi !== false, "fixture Prodi {$code} exists exactly once");
        if ($prodi !== false) {
            check($prodi['type'] === 'prodi', "fixture {$code} is a Prodi");
            check((string) $prodi['name'] === $name, "fixture {$code} has the expected name");
            check((int) $prodi['parent_id'] === 501, "fixture {$code} belongs to Jurusan JTK (501)");
        }
    }

    check(
        (int) $scope("SELECT COUNT(*) FROM academic_units WHERE code IN ('JTK','TK01','TK02')") === 3,
        'all three fixture academic units exist exactly once'
    );

    // Fixture Staff TU: one per Prodi plus one Jurusan owner.
    $staffFixtures = [
        'fixture.staff.jurusan@politeknik.ac.id' => ['nip' => '199001012020011950', 'unit' => 501],
        'fixture.staff.tk01@politeknik.ac.id' => ['nip' => '199001012020011951', 'unit' => 5011],
        'fixture.staff.tk02@politeknik.ac.id' => ['nip' => '199001012020011952', 'unit' => 5012],
    ];
    foreach ($staffFixtures as $email => $expected) {
        $row = $pdo->prepare("
            SELECT u.role, u.is_active, s.nip, s.academic_unit_id
            FROM users u JOIN staff s ON s.user_id = u.id
            WHERE u.email = :email
        ");
        $row->execute(['email' => $email]);
        $staff = $row->fetch();
        check($staff !== false, "fixture staff {$email} exists exactly once");
        if ($staff !== false) {
            check($staff['role'] === 'staff_tu', "fixture {$email} authenticates as staff_tu");
            check((int) $staff['is_active'] === 1, "fixture {$email} is active");
            check((string) $staff['nip'] === $expected['nip'], "fixture {$email} has the expected NIP");
            check((int) $staff['academic_unit_id'] === $expected['unit'], "fixture {$email} is attached to unit {$expected['unit']}");
        }
    }

    // Fixture students: one per tested Prodi.
    $studentFixtures = [
        'fixture.mhs.tk01@politeknik.ac.id' => ['nim' => '4332501501', 'unit' => 5011],
        'fixture.mhs.tk02@politeknik.ac.id' => ['nim' => '4332501502', 'unit' => 5012],
    ];
    foreach ($studentFixtures as $email => $expected) {
        $row = $pdo->prepare("
            SELECT u.role, st.nim, st.academic_unit_id
            FROM users u JOIN students st ON st.user_id = u.id
            WHERE u.email = :email
        ");
        $row->execute(['email' => $email]);
        $student = $row->fetch();
        check($student !== false, "fixture student {$email} exists exactly once");
        if ($student !== false) {
            check($student['role'] === 'mahasiswa', "fixture {$email} authenticates as mahasiswa");
            check((string) $student['nim'] === $expected['nim'], "fixture {$email} has the expected NIM");
            check((int) $student['academic_unit_id'] === $expected['unit'], "fixture {$email} is attached to unit {$expected['unit']}");
        }
    }

    // Fixture lecturer used by direct-Dosen submissions.
    $lecturer = $pdo->prepare("
        SELECT u.role, l.nip, l.academic_unit_id
        FROM users u JOIN lecturers l ON l.user_id = u.id
        WHERE u.email = :email
    ");
    $lecturer->execute(['email' => 'fixture.dosen.tk01@politeknik.ac.id']);
    $lecturerRow = $lecturer->fetch();
    check($lecturerRow !== false, 'fixture Dosen TK01 exists exactly once');
    if ($lecturerRow !== false) {
        check($lecturerRow['role'] === 'dosen', 'fixture Dosen TK01 authenticates as dosen');
        check((string) $lecturerRow['nip'] === '199001012020011970', 'fixture Dosen TK01 has the expected NIP');
        check((int) $lecturerRow['academic_unit_id'] === 5011, 'fixture Dosen TK01 belongs to Prodi TK01');
    }

    // Fixture document types exercise all three explicit review scopes.
    $typeFixtures = [
        'FIX-PRODI-TK01' => ['scope' => 'prodi', 'unit' => 5011],
        'FIX-JURUSAN-JTK' => ['scope' => 'jurusan', 'unit' => 501],
        'FIX-DOSEN-TK01' => ['scope' => 'dosen', 'unit' => 5011],
    ];
    foreach ($typeFixtures as $code => $expected) {
        $typeRow = $pdo->query("SELECT review_scope, academic_unit_id, is_active FROM document_types WHERE code = '{$code}'")->fetch();
        check($typeRow !== false, "fixture type {$code} exists exactly once");
        if ($typeRow !== false) {
            check($typeRow['review_scope'] === $expected['scope'], "fixture type {$code} has {$expected['scope']} scope");
            check((int) $typeRow['academic_unit_id'] === $expected['unit'], "fixture type {$code} is owned by unit {$expected['unit']}");
            check((int) $typeRow['is_active'] === 1, "fixture type {$code} is active");
        }
    }

    check(
        (int) $scope("SELECT COUNT(*) FROM document_types WHERE code IN ('FIX-PRODI-TK01','FIX-JURUSAN-JTK','FIX-DOSEN-TK01')") === 3,
        'all three fixture document types exist exactly once'
    );

    $routes = [
        'FIX-PRODI-TK01' => 3,
        'FIX-JURUSAN-JTK' => 3,
        'FIX-DOSEN-TK01' => 0,
    ];
    foreach ($routes as $code => $expectedCount) {
        $count = (int) $scope("
            SELECT COUNT(*)
            FROM approval_routes ar
            JOIN document_types dt ON dt.id = ar.document_type_id
            WHERE dt.code = :code
        ", ['code' => $code]);
        check($count === $expectedCount, "fixture type {$code} has {$expectedCount} approval route step(s)", "got {$count}");
    }

    check(
        (int) $scope("SELECT COUNT(*) FROM staff WHERE nip IN ('199001012020011950','199001012020011951','199001012020011952')") === 3,
        'fixture staff rows exist exactly once after two rounds'
    );
    check(
        (int) $scope("SELECT COUNT(*) FROM students WHERE nim IN ('4332501501','4332501502')") === 2,
        'fixture student rows exist exactly once after two rounds'
    );

    echo "--------------------------------------------------------------------------------\n";
    if ($failures === 0) {
        echo "RESULT: PASS ({$checks}/{$checks} checks)\n";
    } else {
        echo "RESULT: FAIL ({$failures} of {$checks} checks failed)\n";
    }
    echo "================================================================================\n";
    $exitCode = $failures === 0 ? 0 : 1;
} catch (Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    echo "RESULT: FAIL (harness aborted)\n";
    $exitCode = 1;
} finally {
    if ($pdo instanceof PDO) {
        if ($keep) {
            echo "Temporary database kept: {$dbName}\n";
        } else {
            try {
                $pdo->exec("USE `mysql`");
                $pdo->exec("DROP DATABASE IF EXISTS `{$dbName}`");
            } catch (Throwable $e) {
                echo "[WARN] Could not drop temporary database {$dbName}: " . $e->getMessage() . "\n";
            }
        }
    }
}

exit($exitCode ?? 1);
