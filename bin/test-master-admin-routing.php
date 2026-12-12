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
require_once BASE_PATH . '/app/Helpers/functions.php';

spl_autoload_register(function (string $class): void {
    $prefixes = [
        'App\\' => BASE_PATH . '/app/',
        'Core\\' => BASE_PATH . '/core/',
        'Tests\\' => BASE_PATH . '/tests/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }

        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

$dbConfig = file_exists(BASE_PATH . '/config/database.php') ? require BASE_PATH . '/config/database.php' : [];
$host = getenv('SIGNET_TEST_DB_HOST') ?: ($dbConfig['host'] ?? '127.0.0.1');
$port = getenv('SIGNET_TEST_DB_PORT') ?: (string) ($dbConfig['port'] ?? '5432');
$user = getenv('SIGNET_TEST_DB_USER') ?: ($dbConfig['username'] ?? 'postgres');
$pass = getenv('SIGNET_TEST_DB_PASS');
$pass = $pass === false ? ($dbConfig['password'] ?? '') : $pass;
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
    'plpgsql' => BASE_PATH . '/database/plpgsql.sql',
    'baseline seeds' => BASE_PATH . '/database/seeds.sql',
    'student class migration' => BASE_PATH . '/database/migration_student_class_format.sql',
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

function codes(array $rows): array
{
    return array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $rows);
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
$adminPdo = null;
try {
    $pdoOptions = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $adminPdo = new PDO(
        "pgsql:host={$host};port={$port};dbname=postgres",
        $user,
        $pass,
        $pdoOptions
    );

    $adminPdo->exec("DROP DATABASE IF EXISTS \"{$dbName}\" WITH (FORCE)");
    $adminPdo->exec("CREATE DATABASE \"{$dbName}\" ENCODING 'UTF8'");

    $pdo = new PDO(
        "pgsql:host={$host};port={$port};dbname={$dbName}",
        $user,
        $pass,
        $pdoOptions
    );
    echo "[1/4] Importing baseline schema and seeds\n";
    runSqlFile($pdo, $files['schema'], 'schema.sql');
    runSqlFile($pdo, $files['plpgsql'], 'plpgsql.sql');
    runSqlFile($pdo, $files['baseline seeds'], 'seeds.sql');
    runSqlFile($pdo, $files['student class migration'], 'student class migration round 1');

    echo "[2/4] Applying master_admin.sql + seeds_master_admin.sql (round 1)\n";
    runSqlFile($pdo, $files['migration'], 'master_admin.sql round 1');
    runSqlFile($pdo, $files['fixtures'], 'seeds_master_admin.sql round 1');

    echo "[3/4] Re-applying master_admin.sql + seeds_master_admin.sql (round 2)\n";
    runSqlFile($pdo, $files['migration'], 'master_admin.sql round 2');
    runSqlFile($pdo, $files['fixtures'], 'seeds_master_admin.sql round 2');
    runSqlFile($pdo, $files['student class migration'], 'student class migration round 2');

    echo "[4/4] Asserting schema, fixtures, and idempotence\n";

    $column = $pdo->query("
        SELECT data_type, is_nullable, column_default
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'document_types'
          AND column_name = 'review_scope'
    ")->fetch();

    check($column !== false, 'document_types.review_scope column exists');
    if ($column !== false) {
        $type = strtolower((string) $column['data_type']);
        $checkDef = (string) ($pdo->query("
            SELECT pg_get_constraintdef(c.oid)
            FROM pg_constraint c
            JOIN pg_class t ON c.conrelid = t.oid
            JOIN pg_namespace n ON t.relnamespace = n.oid
            WHERE n.nspname = 'public'
              AND t.relname = 'document_types'
              AND c.contype = 'c'
              AND pg_get_constraintdef(c.oid) ILIKE '%review_scope%'
            LIMIT 1
        ")->fetchColumn() ?: '');
        check(
            str_contains($type, 'character') || $type === 'text' || $type === 'user-defined',
            'review_scope uses a safe character/enum type',
            "got {$type}"
        );
        check(
            str_contains($checkDef, 'prodi')
                && str_contains($checkDef, 'jurusan')
                && str_contains($checkDef, 'dosen'),
            'review_scope restricts values to prodi|jurusan|dosen',
            "got {$checkDef}"
        );
        check($column['is_nullable'] === 'NO', 'review_scope is NOT NULL');
        check(
            str_contains(strtolower((string) $column['column_default']), 'prodi'),
            'review_scope defaults to prodi',
            'got ' . (string) $column['column_default']
        );
    }

    $classColumn = $pdo->query("
        SELECT character_maximum_length
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'students'
          AND column_name = 'class_name'
    ")->fetchColumn();
    check((int) $classColumn >= 50, 'student class_name can store the formatted Prodi and collaboration path');

    check(
        (int) scalar($pdo, "SELECT COUNT(*) FROM document_types WHERE review_scope IS NULL OR review_scope NOT IN ('prodi','jurusan','none','dosen')") === 0,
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
    check(
        (int) $scope("SELECT COUNT(*) FROM document_types WHERE code = 'SYS-LAINNYA-DOSEN' AND review_scope = 'dosen' AND academic_unit_id IS NULL AND is_active = 1") === 1,
        'shared system type for student Lainnya exists exactly once'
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
        check((int) $lecturerRow['academic_unit_id'] === 501, 'fixture Dosen TK01 belongs to Jurusan JTK');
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

    // ---------------------------------------------------------------------
    // Model-level scope, forged-submission, and ownership behavior.
    // Database is a singleton; inject the disposable PDO connection so the
    // production models exercise the temporary database, never db_signet.
    // ---------------------------------------------------------------------
    $dbReflection = new ReflectionClass(\Core\Database::class);
    $dbInstance = $dbReflection->newInstanceWithoutConstructor();
    $connectionProperty = $dbReflection->getProperty('connection');
    $connectionProperty->setAccessible(true);
    $connectionProperty->setValue($dbInstance, $pdo);
    $instanceProperty = $dbReflection->getProperty('instance');
    $instanceProperty->setAccessible(true);
    $instanceProperty->setValue(null, $dbInstance);

    $typeModel = new \App\Models\DocumentType();

    check(
        method_exists($typeModel, 'getActiveTypesForStudent'),
        'DocumentType exposes getActiveTypesForStudent()'
    );
    check(
        method_exists($typeModel, 'findActiveTypeForStudent'),
        'DocumentType exposes findActiveTypeForStudent()'
    );

    if (method_exists($typeModel, 'getActiveTypesForStudent')) {
        $tk01Codes = codes($typeModel->getActiveTypesForStudent(5011));
        check(in_array('FIX-PRODI-TK01', $tk01Codes, true), 'TK01 student sees the Prodi-scoped TK01 type');
        check(in_array('FIX-JURUSAN-JTK', $tk01Codes, true), 'TK01 student sees the parent Jurusan-scoped type');
        check(in_array('FIX-DOSEN-TK01', $tk01Codes, true), 'TK01 student sees the direct-Dosen TK01 type');
        check(!in_array('SK-AKTIF', $tk01Codes, true), 'TK01 student does not see a type owned by the JTIK Jurusan');
        check(!in_array('ACC-TA', $tk01Codes, true), 'TK01 student does not see a type owned by another Jurusan');

        $tk02Codes = codes($typeModel->getActiveTypesForStudent(5012));
        check(!in_array('FIX-PRODI-TK01', $tk02Codes, true), 'TK02 student does not see the exact-Prodi TK01 type');
        check(!in_array('FIX-DOSEN-TK01', $tk02Codes, true), 'TK02 student does not see the TK01-owned direct-Dosen type');
        check(in_array('FIX-JURUSAN-JTK', $tk02Codes, true), 'TK02 student sees the shared parent Jurusan-scoped type');
    }
    if (method_exists($typeModel, 'findActiveFallbackDosenType')) {
        $fallbackType = $typeModel->findActiveFallbackDosenType();
        check(($fallbackType['code'] ?? null) === 'SYS-LAINNYA-DOSEN', 'Lainnya resolves to its dedicated system type');
        check(!in_array('SYS-LAINNYA-DOSEN', codes($typeModel->getActiveTypesForStudent(5011)), true), 'system Lainnya type is hidden from the normal document catalogue');
        check(!in_array('SYS-LAINNYA-DOSEN', codes($typeModel->getActiveTypes()), true), 'system Lainnya type is hidden from global type lists');
    }

    if (method_exists($typeModel, 'findActiveTypeForStudent')) {
        $found = $typeModel->findActiveTypeForStudent(9501, 5011);
        check(($found['code'] ?? null) === 'FIX-PRODI-TK01', 'exact-Prodi type is accepted for its own Prodi');
        check($typeModel->findActiveTypeForStudent(9501, 5012) === null, 'forged POST with a foreign-Prodi type is rejected');
        check($typeModel->findActiveTypeForStudent(9502, 5012) !== null, 'parent Jurusan type is accepted for a child Prodi');
        check($typeModel->findActiveTypeForStudent(4, 5011) === null, 'forged POST with a type from another Jurusan is rejected');

        $pdo->exec("UPDATE document_types SET is_active = 0 WHERE id = 9501");
        try {
            check($typeModel->findActiveTypeForStudent(9501, 5011) === null, 'inactive type is rejected for submission');
            check(!in_array('FIX-PRODI-TK01', codes($typeModel->getActiveTypesForStudent(5011)), true), 'inactive type is hidden from the student catalogue');
        } finally {
            $pdo->exec("UPDATE document_types SET is_active = 1 WHERE id = 9501");
        }
    }

    $signerIds = array_map(
        static fn (array $row): int => (int) ($row['id'] ?? 0),
        $typeModel->getSignersByUnit(5011)
    );
    check(in_array(970, $signerIds, true), 'direct-Dosen candidates include the active Dosen in the student Prodi');
    check(!in_array(3, $signerIds, true), 'direct-Dosen candidates exclude a lecturer from an unrelated Jurusan');
    check(!in_array(4, $signerIds, true), 'direct-Dosen candidates do not rely on the hard-coded JTIK unit');
    $allSignerIds = array_map(
        static fn (array $row): int => (int) ($row['id'] ?? 0),
        $typeModel->getAllSigners()
    );
    check(in_array(970, $allSignerIds, true), 'all active Dosen are available for the Lainnya destination field');

    $jurusanOwnedProdiTypeId = 0;
    try {
        $dosenTypeId = $typeModel->createType([
            'name' => 'Fixture Scope Dosen',
            'code' => 'FIX-SCOPE-DOSEN',
            'review_scope' => 'dosen',
            'academic_unit_id' => 5011,
            'description' => 'Scope persistence fixture.',
        ]);
        $dosenType = $pdo->query("SELECT category, review_scope FROM document_types WHERE id = {$dosenTypeId}")->fetch();
        check($dosenType !== false && $dosenType['category'] === 'langsung_dosen', 'review_scope=dosen maps to category langsung_dosen');
        check($dosenType !== false && $dosenType['review_scope'] === 'dosen', 'review_scope=dosen is persisted');
        check((int) $scope("SELECT COUNT(*) FROM approval_routes WHERE document_type_id = :id", ['id' => $dosenTypeId]) === 0, 'review_scope=dosen creates no Staff TU approval route');

        $jurusanOwnedProdiTypeId = $typeModel->createType([
            'name' => 'Fixture Jurusan-Owned Prodi Review',
            'code' => 'FIX-JURUSAN-PRODI-REVIEW',
            'review_scope' => 'prodi',
            'academic_unit_id' => 501,
            'description' => 'Jurusan-owned type routed to the applicant Prodi.',
        ]);
        $tk01Codes = codes($typeModel->getActiveTypesForStudent(5011));
        $tk02Codes = codes($typeModel->getActiveTypesForStudent(5012));
        $jtkCodes = codes($typeModel->getActiveTypesForStudent(2));
        check(in_array('FIX-JURUSAN-PRODI-REVIEW', $tk01Codes, true), 'Jurusan-owned Prodi-review type is visible in its child Prodi');
        check(in_array('FIX-JURUSAN-PRODI-REVIEW', $tk02Codes, true), 'Jurusan-owned Prodi-review type is visible to sibling Prodi students');
        check(!in_array('FIX-JURUSAN-PRODI-REVIEW', $jtkCodes, true), 'Jurusan-owned type is hidden from students in another Jurusan');
        $prodiRecipients = \App\Services\DocumentWorkflow::resolveStaffRecipients(9501, 5011);
        $ownedTypeRecipients = \App\Services\DocumentWorkflow::resolveStaffRecipients($jurusanOwnedProdiTypeId, 5011);
        check($prodiRecipients !== [] && $ownedTypeRecipients === $prodiRecipients, 'Jurusan-owned Prodi-review type routes to the applicant Prodi admin');
        check(\App\Services\DocumentWorkflow::resolveStaffRecipients($jurusanOwnedProdiTypeId, 2) === [], 'Jurusan-owned Prodi-review type cannot route outside its Jurusan');

        $templateInsert = $pdo->prepare("
            INSERT INTO document_templates (
                document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active
            ) VALUES (
                :type_id, 501, 'Fixture Template Jurusan JTK', 'Jurusan-scoped template visibility fixture.',
                'storage/templates/fixture-jtk.docx', 1, 950, 1
            )
            RETURNING id
        ");
        $templateInsert->execute(['type_id' => $jurusanOwnedProdiTypeId]);
        $jurusanTemplateId = (int) $templateInsert->fetchColumn();
        $templateModel = new \App\Models\DocumentTemplate();
        $tk01TemplateIds = array_map('intval', array_column($templateModel->getTemplatesForUser(5011), 'id'));
        $tk02TemplateIds = array_map('intval', array_column($templateModel->getTemplatesForUser(5012), 'id'));
        $otherJurusanTemplateIds = array_map('intval', array_column($templateModel->getTemplatesForUser(2), 'id'));
        check(in_array($jurusanTemplateId, $tk01TemplateIds, true), 'Jurusan template is visible to its first child Prodi');
        check(in_array($jurusanTemplateId, $tk02TemplateIds, true), 'Jurusan template is visible to its sibling Prodi');
        check(!in_array($jurusanTemplateId, $otherJurusanTemplateIds, true), 'Jurusan template is hidden from students in another Jurusan');
        check($templateModel->getDetailsById($jurusanTemplateId, 5011) !== null, 'child-Prodi student can open a Jurusan template detail');
        check($templateModel->getDetailsById($jurusanTemplateId, 2) === null, 'student cannot open another Jurusan template by direct URL');
    } catch (Throwable $e) {
        check(false, 'review scopes persist and route according to type ownership', $e->getMessage());
    }

    $invalidScopeRejected = false;
    try {
        $invalidId = $typeModel->createType([
            'name' => 'Fixture Invalid Scope',
            'code' => 'FIX-SCOPE-INVALID',
            'review_scope' => 'unit_lain',
            'academic_unit_id' => 5011,
            'description' => 'Must be rejected.',
        ]);
    } catch (InvalidArgumentException $e) {
        $invalidScopeRejected = true;
    } catch (Throwable $e) {
        // A database enum error is not the explicit server validation we require.
    }
    check($invalidScopeRejected, 'unknown review_scope is rejected by explicit validation');

    $inconsistentScopeRejected = false;
    $inconsistentId = null;
    try {
        $inconsistentId = $typeModel->createType([
            'name' => 'Fixture Inconsistent Scope',
            'code' => 'FIX-SCOPE-INCONSISTENT',
            'review_scope' => 'jurusan',
            'academic_unit_id' => 5011,
            'description' => 'Prodi owner with Jurusan scope must be rejected.',
        ]);
    } catch (InvalidArgumentException $e) {
        $inconsistentScopeRejected = true;
    }
    check($inconsistentScopeRejected, 'Jurusan review requires a Jurusan-owned type');

    $ownedCodes = codes($typeModel->getStaffDocumentTypes(null, null, null, [501]));
    check($ownedCodes === ['FIX-JURUSAN-JTK', 'FIX-JURUSAN-PRODI-REVIEW'], 'Staff type list is limited to the managed Jurusan unit', implode(',', $ownedCodes));
    check($typeModel->getTypeWithRoute(9501, [501]) === null, 'Staff cannot edit a type owned by a child Prodi outside the managed set');
    check($typeModel->getTypeWithRoute(9502, [501]) !== null, 'Staff can edit a type owned by the managed Jurusan');

    $toggleRefused = $typeModel->toggleStatus(9502, [5011]) === false;
    check($toggleRefused, 'Staff cannot toggle a type outside the managed units');
    check((int) $scope("SELECT is_active FROM document_types WHERE id = 9502") === 1, 'refused toggle leaves the type unchanged');

    $ownershipId = (int) $pdo->query("
        INSERT INTO document_types
            (name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active)
        VALUES
            ('Fixture Ownership Test', 'FIX-OWNERSHIP-TEST', 'pejabat', 'prodi', 5011, 0, 'Ownership fixture.', 1)
        RETURNING id
    ")->fetchColumn();
    try {
        $typeModel->updateType($ownershipId, [
            'name' => 'Hijacked By Foreign Staff',
            'review_scope' => 'prodi',
            'academic_unit_id' => 5011,
            'description' => 'Must not change.',
        ], [501]);
        check(
            (string) $scope("SELECT name FROM document_types WHERE id = :id", ['id' => $ownershipId]) !== 'Hijacked By Foreign Staff',
            'Staff cannot update a type outside the managed units'
        );

        $typeModel->deleteType($ownershipId, [501]);
        check(
            (int) $scope("SELECT COUNT(*) FROM document_types WHERE id = :id", ['id' => $ownershipId]) === 1,
            'Staff cannot delete a type outside the managed units'
        );
    } finally {
        $pdo->exec("DELETE FROM approval_routes WHERE document_type_id = {$ownershipId}");
        $pdo->exec("DELETE FROM document_types WHERE id = {$ownershipId}");
    }

    // ---------------------------------------------------------------------
    // Task 3: Staff TU queue, dashboard, recipient, and guessed-ID isolation.
    // ---------------------------------------------------------------------
    $insertDocument = static function (
        PDO $pdo,
        string $code,
        int $typeId,
        int $applicantUserId,
        int $applicantUnitId,
        string $routeType,
        string $status
    ): int {
        $stmt = $pdo->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, created_at, updated_at
            ) VALUES (
                :code, :title, :subject, :type_id, :created_by,
                'mahasiswa', :applicant_user_id, :applicant_unit_id,
                :route_type, :status, 1, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code' => $code,
            'title' => 'Fixture isolation ' . $code,
            'subject' => 'Fixture isolation',
            'type_id' => $typeId,
            'created_by' => $applicantUserId,
            'applicant_user_id' => $applicantUserId,
            'applicant_unit_id' => $applicantUnitId,
            'route_type' => $routeType,
            'status' => $status,
        ]);
        return (int) $stmt->fetchColumn();
    };

    $prodiDocId = $insertDocument($pdo, 'FIX-DOC-PRODI-TK01', 9501, 960, 5011, 'pejabat', 'checking_staff');
    $jurusanDocId = $insertDocument($pdo, 'FIX-DOC-JURUSAN-TK01', 9502, 960, 5011, 'pejabat', 'checking_staff');
    $jurusanTk02DocId = $insertDocument($pdo, 'FIX-DOC-JURUSAN-TK02', 9502, 961, 5012, 'pejabat', 'checking_staff');
    $dosenDocId = $insertDocument($pdo, 'FIX-DOC-DOSEN-TK01', 9503, 960, 5011, 'langsung_dosen', 'waiting_signature');

    $docModel = new \App\Models\Document();

    check(method_exists($docModel, 'staffCanAccessDocument'), 'Document exposes staffCanAccessDocument()');
    if (method_exists($docModel, 'staffCanAccessDocument')) {
        check($docModel->staffCanAccessDocument($prodiDocId, 951) === true, 'Prodi Staff TU can access its own Prodi-scoped review');
        check($docModel->staffCanAccessDocument($prodiDocId, 952) === false, 'another Prodi Staff TU cannot access the Prodi-scoped review');
        check($docModel->staffCanAccessDocument($prodiDocId, 950) === false, 'Jurusan Staff TU cannot access a Prodi-scoped review');
        check($docModel->staffCanAccessDocument($jurusanDocId, 950) === true, 'Jurusan Staff TU can access its Jurusan-scoped review');
        check($docModel->staffCanAccessDocument($jurusanTk02DocId, 950) === true, 'Jurusan Staff TU can access a review from another child Prodi');
        check($docModel->staffCanAccessDocument($jurusanDocId, 951) === false, 'Prodi Staff TU cannot access a Jurusan-scoped review');
        check($docModel->staffCanAccessDocument($dosenDocId, 951) === false, 'direct-Dosen review is not accessible to Staff TU');
        check($docModel->staffCanAccessDocument($dosenDocId, 950) === false, 'direct-Dosen review is not accessible to Jurusan Staff TU');
    }

    $prodiQueueIds = array_map('intval', array_column($docModel->getStaffQueue(5011, 'prodi', 'needs_review'), 'id'));
    check(in_array($prodiDocId, $prodiQueueIds, true), 'Prodi queue includes the Prodi-scoped review');
    check(!in_array($jurusanDocId, $prodiQueueIds, true), 'Prodi queue hides the Jurusan-scoped review');
    check(!in_array($jurusanTk02DocId, $prodiQueueIds, true), 'Prodi queue hides another Prodi review');
    check(!in_array($dosenDocId, $prodiQueueIds, true), 'Prodi queue hides a direct-Dosen review');

    $jurusanQueueIds = array_map('intval', array_column($docModel->getStaffQueue(501, 'jurusan', 'needs_review'), 'id'));
    check(in_array($jurusanDocId, $jurusanQueueIds, true), 'Jurusan queue includes a child-Prodi Jurusan-scoped review');
    check(in_array($jurusanTk02DocId, $jurusanQueueIds, true), 'Jurusan queue includes the other child Prodi Jurusan-scoped review');
    check(!in_array($prodiDocId, $jurusanQueueIds, true), 'Jurusan queue hides the Prodi-scoped review');
    check(!in_array($dosenDocId, $jurusanQueueIds, true), 'Jurusan queue hides a direct-Dosen review');

    $prodiInProgressIds = array_map('intval', array_column($docModel->getStaffQueue(5011, 'prodi', 'in_progress'), 'id'));
    $jurusanInProgressIds = array_map('intval', array_column($docModel->getStaffQueue(501, 'jurusan', 'in_progress'), 'id'));
    check(!in_array($dosenDocId, $prodiInProgressIds, true), 'Prodi in-progress queue hides a direct-Dosen review');
    check(!in_array($dosenDocId, $jurusanInProgressIds, true), 'Jurusan in-progress queue hides a direct-Dosen review');

    $prodiCounts = $docModel->getStaffQueueCounts(5011, 'prodi');
    $jurusanCounts = $docModel->getStaffQueueCounts(501, 'jurusan');
    check((int) $prodiCounts['needs_review'] === 1, 'Prodi queue counter counts only the Prodi-scoped review', 'got ' . $prodiCounts['needs_review']);
    check((int) $jurusanCounts['needs_review'] === 2, 'Jurusan queue counter counts both child-Prodi Jurusan reviews', 'got ' . $jurusanCounts['needs_review']);
    check((int) $prodiCounts['in_progress'] === 0, 'Prodi queue counter excludes direct-Dosen reviews', 'got ' . $prodiCounts['in_progress']);
    check((int) $jurusanCounts['in_progress'] === 0, 'Jurusan queue counter excludes direct-Dosen reviews', 'got ' . $jurusanCounts['in_progress']);

    $prodiStats = $docModel->getStaffDashboardStats(5011, 'prodi');
    $jurusanStats = $docModel->getStaffDashboardStats(501, 'jurusan');
    check((int) $prodiStats['count_checking_staff'] === 1, 'Prodi dashboard counts only its Prodi-scoped review', 'got ' . $prodiStats['count_checking_staff']);
    check((int) $jurusanStats['count_checking_staff'] === 2, 'Jurusan dashboard counts both child-Prodi Jurusan reviews', 'got ' . $jurusanStats['count_checking_staff']);
    check((int) $prodiStats['count_in_process'] === 0, 'Prodi dashboard excludes direct-Dosen reviews', 'got ' . $prodiStats['count_in_process']);
    check((int) $jurusanStats['count_in_process'] === 0, 'Jurusan dashboard excludes direct-Dosen reviews', 'got ' . $jurusanStats['count_in_process']);

    $prodiOldestIds = array_map('intval', array_column($docModel->getOldestStaffQueueDocuments(5011, 'prodi'), 'id'));
    check(in_array($prodiDocId, $prodiOldestIds, true), 'Prodi oldest-queue includes its Prodi-scoped review');
    check(!in_array($jurusanDocId, $prodiOldestIds, true), 'Prodi oldest-queue hides the Jurusan-scoped review');
    check(!in_array($dosenDocId, $prodiOldestIds, true), 'Prodi oldest-queue hides a direct-Dosen review');

    check(
        method_exists(\App\Services\DocumentWorkflow::class, 'resolveStaffRecipients'),
        'DocumentWorkflow exposes resolveStaffRecipients()'
    );

    // Notification isolation through the real submission state machine.
    $submissionModel = new \App\Models\Submission();
    $createWorkflowDoc = static function (
        int $typeId,
        int $applicantUserId,
        int $applicantUnitId,
        string $routeType,
        string $status,
        array $routeSteps
    ): int {
        return \App\Services\DocumentWorkflow::createSubmission([
            'title' => 'Fixture workflow ' . $typeId,
            'subject' => 'Fixture workflow',
            'document_type_id' => $typeId,
            'created_by' => $applicantUserId,
            'applicant_type' => 'mahasiswa',
            'applicant_user_id' => $applicantUserId,
            'applicant_academic_unit_id' => $applicantUnitId,
            'route_type' => $routeType,
            'status' => $status,
            'current_step' => 1,
        ], $routeSteps, $applicantUserId, 'storage/templates/template_surat_aktif.pdf', 1024);
    };

    $notifiedUserIds = static function (PDO $pdo, int $documentId): array {
        $stmt = $pdo->prepare("SELECT DISTINCT user_id FROM notifications WHERE document_id = :id ORDER BY user_id");
        $stmt->execute(['id' => $documentId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    };

    $prodiWorkflowDoc = $createWorkflowDoc(9501, 960, 5011, 'pejabat', 'checking_staff', $submissionModel->getDefaultApprovalRoutes(9501));
    check($notifiedUserIds($pdo, $prodiWorkflowDoc) === [951], 'Prodi-scoped submission notifies only the Prodi Staff TU');
    $prodiQueueAfterSubmission = array_map('intval', array_column($docModel->getStaffQueue(5011, 'prodi', 'needs_review'), 'id'));
    check(in_array($prodiWorkflowDoc, $prodiQueueAfterSubmission, true), 'new Prodi-scoped submission enters the Admin Prodi review queue');
    \App\Services\DocumentWorkflow::forwardByStaff($prodiWorkflowDoc, 951, null, 'Lolos pemeriksaan Admin Prodi');
    $forwardedDoc = $pdo->prepare("SELECT status, current_step FROM documents WHERE id = :id");
    $forwardedDoc->execute(['id' => $prodiWorkflowDoc]);
    $forwardedState = $forwardedDoc->fetch(PDO::FETCH_ASSOC);
    check(
        $forwardedState !== false && $forwardedState['status'] === 'in_verification' && (int) $forwardedState['current_step'] === 1,
        'Admin Prodi forwarding activates the first configured document-type approval step'
    );
    $forwardedRoute = $pdo->prepare("
        SELECT role_label, action_type
        FROM document_approval_steps
        WHERE document_id = :id AND step_order = 1
    ");
    $forwardedRoute->execute(['id' => $prodiWorkflowDoc]);
    $forwardedRouteStep = $forwardedRoute->fetch(PDO::FETCH_ASSOC);
    check(
        $forwardedRouteStep !== false
            && $forwardedRouteStep['role_label'] === 'Ketua Program Studi'
            && $forwardedRouteStep['action_type'] === 'verify',
        'Admin Prodi forwarding follows the first approval_routes entry for the document type'
    );
    $prodiQueueAfterForward = array_map('intval', array_column($docModel->getStaffQueue(5011, 'prodi', 'needs_review'), 'id'));
    check(!in_array($prodiWorkflowDoc, $prodiQueueAfterForward, true), 'forwarded document leaves the Admin Prodi needs-review queue');

    $pdo->exec("
        INSERT INTO users (id, email, password, role, is_active)
        VALUES
            (971, 'fixture.kaprodi.tk01@politeknik.ac.id', 'test-hash', 'dosen', 1),
            (972, 'fixture.kajur.jtk@politeknik.ac.id', 'test-hash', 'dosen', 1)
    ");
    $pdo->exec("
        INSERT INTO lecturers (id, user_id, nip, name, academic_unit_id, position)
        VALUES
            (971, 971, 'TEST-KAPRODI-971', 'Fixture Kaprodi TK01', 501, 'Kaprodi'),
            (972, 972, 'TEST-KAJUR-972', 'Fixture Kajur JTK', 501, 'Ketua Jurusan')
    ");
    $pdo->exec("
        INSERT INTO positions (name, academic_unit_id, lecturer_id, status)
        VALUES
            ('Kepala Program Studi', 5011, 971, 'definitif'),
            ('Ketua Jurusan', 501, 972, 'definitif')
    ");
    $roleRoutedDoc = $createWorkflowDoc(9501, 960, 5011, 'pejabat', 'checking_staff', [
        ['step_order' => 1, 'approver_user_id' => null, 'role_type' => 'verifikator', 'role_label' => 'Ketua Program Studi', 'action_type' => 'verify'],
        ['step_order' => 2, 'approver_user_id' => null, 'role_type' => 'penandatangan', 'role_label' => 'Ketua Jurusan', 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}'],
    ]);
    $pdo->prepare("
        UPDATE document_approval_steps
        SET approver_user_id = NULL
        WHERE document_id = :id AND status = 'pending'
    ")->execute(['id' => $roleRoutedDoc]);
    \App\Services\DocumentWorkflow::forwardByStaff($roleRoutedDoc, 951, null, 'Lolos pemeriksaan Admin Prodi');

    $roleSteps = $pdo->prepare("
        SELECT step_order, approver_user_id
        FROM document_approval_steps
        WHERE document_id = :id
        ORDER BY step_order
    ");
    $roleSteps->execute(['id' => $roleRoutedDoc]);
    $assignedRoleSteps = $roleSteps->fetchAll(PDO::FETCH_KEY_PAIR);
    check((int) ($assignedRoleSteps[1] ?? 0) === 971, 'Admin Prodi forwarding assigns the document to the Kaprodi profile');
    check((int) ($assignedRoleSteps[2] ?? 0) === 972, 'Admin Prodi forwarding assigns the next step to the Kajur profile');

    $lecturerDashboard = new \App\Models\DosenDashboard();
    $kaprodiQueueIds = [];
    foreach ($lecturerDashboard->getAccQueueForUser(971) as $group) {
        foreach ($group['documents'] as $queuedDocument) {
            $kaprodiQueueIds[] = (int) $queuedDocument['id'];
        }
    }
    check(in_array($roleRoutedDoc, $kaprodiQueueIds, true), 'forwarded document appears in the Kaprodi ACC queue');

    \App\Services\DocumentWorkflow::approveStep($roleRoutedDoc, 1, 971, 'Disetujui Kaprodi');
    $kajurQueueIds = [];
    foreach ($lecturerDashboard->getSignatureQueueForUser(972) as $group) {
        foreach ($group['documents'] as $queuedDocument) {
            $kajurQueueIds[] = (int) $queuedDocument['id'];
        }
    }
    check(in_array($roleRoutedDoc, $kajurQueueIds, true), 'approved document appears in the Kajur signature queue');

    if ($jurusanOwnedProdiTypeId > 0) {
        $jurusanOwnedProdiWorkflowDoc = $createWorkflowDoc(
            $jurusanOwnedProdiTypeId,
            960,
            5011,
            'pejabat',
            'checking_staff',
            $submissionModel->getDefaultApprovalRoutes($jurusanOwnedProdiTypeId)
        );
        check($notifiedUserIds($pdo, $jurusanOwnedProdiWorkflowDoc) === [951], 'Jurusan-owned Prodi-review submission notifies the applicant Prodi admin');
        check($docModel->staffCanAccessDocument($jurusanOwnedProdiWorkflowDoc, 951), 'applicant Prodi admin can access a Jurusan-owned Prodi-review submission');
        check(!$docModel->staffCanAccessDocument($jurusanOwnedProdiWorkflowDoc, 950), 'Jurusan admin cannot access a type routed through Prodi review');
        check(!$docModel->staffCanAccessDocument($jurusanOwnedProdiWorkflowDoc, 952), 'another Prodi admin cannot access a Jurusan-owned Prodi-review submission');
        $ownerProdiQueueIds = array_map('intval', array_column($docModel->getStaffQueue(5011, 'prodi', 'needs_review'), 'id'));
        $ownerJurusanQueueIds = array_map('intval', array_column($docModel->getStaffQueue(501, 'jurusan', 'needs_review'), 'id'));
        check(in_array($jurusanOwnedProdiWorkflowDoc, $ownerProdiQueueIds, true), 'Jurusan-owned Prodi-review submission enters its applicant Prodi queue');
        check(!in_array($jurusanOwnedProdiWorkflowDoc, $ownerJurusanQueueIds, true), 'Jurusan-owned Prodi-review submission stays out of the Jurusan queue');
    }

    $jurusanWorkflowDoc = $createWorkflowDoc(9502, 961, 5012, 'pejabat', 'checking_staff', $submissionModel->getDefaultApprovalRoutes(9502));
    check($notifiedUserIds($pdo, $jurusanWorkflowDoc) === [950], 'Jurusan-scoped submission notifies only the Jurusan Staff TU');

    $dosenWorkflowDoc = $createWorkflowDoc(9503, 960, 5011, 'langsung_dosen', 'waiting_signature', [[
        'step_order' => 1,
        'approver_user_id' => 970,
        'role_type' => 'penandatangan',
        'role_label' => 'Dosen Tujuan',
        'action_type' => 'sign',
    ]]);
    check($notifiedUserIds($pdo, $dosenWorkflowDoc) === [970], 'direct-Dosen submission notifies only the selected Dosen');

    // Permanent rejection (ADR-0020) must lock document as rejected and notify applicant.
    $rejectWorkflowDoc = $createWorkflowDoc(9501, 960, 5011, 'pejabat', 'checking_staff', $submissionModel->getDefaultApprovalRoutes(9501));
    \App\Services\DocumentWorkflow::rejectDocument($rejectWorkflowDoc, 951, 'Ditolak permanen fixture', 0);
    $rejectRecipients = [];
    $stmtRejNotif = $pdo->prepare("
        SELECT DISTINCT user_id FROM notifications
        WHERE document_id = :id AND title = 'Pengajuan Dokumen Ditolak'
        ORDER BY user_id
    ");
    $stmtRejNotif->execute(['id' => $rejectWorkflowDoc]);
    $rejectRecipients = array_map('intval', $stmtRejNotif->fetchAll(PDO::FETCH_COLUMN));
    check($rejectRecipients === [960], 'permanent rejection notifies the document applicant', implode(',', $rejectRecipients));

    $pdo->prepare("
        UPDATE document_approval_steps
        SET approver_user_id = 970
        WHERE approver_user_id IN (971, 972)
    ")->execute();
    $pdo->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
    $pdo->exec("DELETE FROM notifications WHERE user_id IN (971, 972)");
    $pdo->exec("UPDATE audit_logs SET user_id = 970 WHERE user_id IN (971, 972)");
    $pdo->exec("DELETE FROM positions WHERE lecturer_id IN (971, 972)");
    $pdo->exec("DELETE FROM lecturers WHERE user_id IN (971, 972)");
    $pdo->exec("DELETE FROM users WHERE id IN (971, 972)");
    $pdo->exec("SELECT set_config('signet.allow_maintenance', 'off', false)");

    $userTests = new \Tests\Unit\AuthenticationAndUserTest();
    $userTestSetup = new ReflectionMethod($userTests, 'setUp');
    $userTestSetup->setAccessible(true);
    $userTestTeardown = new ReflectionMethod($userTests, 'tearDown');
    $userTestTeardown->setAccessible(true);
    foreach (['testRoleSpecificDirectoryRoutesAndFilters', 'testAtomicUserCRUD', 'testPermanentAcademicUnitDeletion'] as $testName) {
        $userTestSetup->invoke($userTests);
        try {
            $userTests->{$testName}();
            check(true, "AuthenticationAndUserTest::{$testName}");
        } catch (Throwable $e) {
            check(false, "AuthenticationAndUserTest::{$testName}", $e->getMessage());
        } finally {
            $userTestTeardown->invoke($userTests);
        }
    }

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
    $pdo = null;
    if ($adminPdo instanceof PDO) {
        if ($keep) {
            echo "Temporary database kept: {$dbName}\n";
        } else {
            try {
                $adminPdo->exec("DROP DATABASE IF EXISTS \"{$dbName}\" WITH (FORCE)");
            } catch (Throwable $e) {
                echo "[WARN] Could not drop temporary database {$dbName}: " . $e->getMessage() . "\n";
            }
        }
    }
    $adminPdo = null;
}

exit($exitCode ?? 1);
