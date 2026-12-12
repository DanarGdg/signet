<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Integrasi Issue 01:
 * Pengajuan Massal — Deteksi Pemohon Fleksibel, Validasi Inkremental Lintas Antrean,
 * Penolakan Penanda Yatim ADR-0016, Anti-Duplikasi Jabatan Struktural, Label Dosen Kanonik,
 * Idempotensi Upload, serta Cakupan Pemohon Lintas Prodi bagi Staff TU Jurusan & Keuangan.
 */
class Issue01BatchSubmissionAuditFixTest {
    private PDO $db;
    /** @var int[] */
    private array $cleanupDocIds = [];
    /** @var int[] */
    private array $cleanupTypeIds = [];
    /** @var string[] */
    private array $cleanupFiles = [];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testValidateAcceptsFlexibleFilenamesAndFlagsPartialNameWarningWithoutBlocking',
            'testValidateDetectsCrossQueueDuplicateNimAndFilenameIncrementally',
            'testValidateRejectsOrphanSignatureMarkersPerAdr0016',
            'testValidateRejectsDuplicateStructuralRoleAndUploadPersistsCanonicalDosenAndIdempotency',
            'testStaffJurusanAndStaffKeuanganCanSelectStudentsAcrossProdisInSameJurusan',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
        $this->cleanupTypeIds = [];
        $this->cleanupFiles = [];
    }

    private function tearDown(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
        foreach ($this->cleanupTypeIds as $typeId) {
            $this->db->prepare('DELETE FROM approval_routes WHERE document_type_id = ?')->execute([$typeId]);
            $this->db->prepare('DELETE FROM document_types WHERE id = ?')->execute([$typeId]);
        }
        $this->cleanupTypeIds = [];
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')'
            );
        }
    }

    private function createTempDocType(int $unitId = 2, int $requiresLetterNumber = 1): int {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $stmt = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active, created_at, updated_at)
            VALUES (:name, :code, 'pejabat', 'prodi', :unit_id, :req_num, 1, NOW(), NOW())
            RETURNING id
        ");
        $stmt->execute([
            'name'    => "Surat Uji Issue01 {$suffix}",
            'code'    => "TST-I01-{$suffix}",
            'unit_id' => $unitId,
            'req_num' => $requiresLetterNumber,
        ]);
        $typeId = (int) $stmt->fetchColumn();
        $this->cleanupTypeIds[] = $typeId;
        return $typeId;
    }

    /**
     * @param array<int, array{text:string, x:int, y:int}> $items
     */
    private function createMinimalPdf(array $items): string {
        $streamLines = [];
        foreach ($items as $item) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $item['text']);
            $x = (int) $item['x'];
            $y = (int) $item['y'];
            $streamLines[] = "BT\n/F1 12 Tf\n{$x} {$y} Td\n({$escaped}) Tj\nET";
        }
        $stream = implode("\n", $streamLines) . "\n";
        $len = strlen($stream);
        $pdf = "%PDF-1.4\n"
            . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            . "4 0 obj << /Length {$len} >> stream\n{$stream}endstream endobj\n"
            . "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 6\n"
            . "0000000000 65535 f \n"
            . "0000000009 00000 n \n"
            . "0000000058 00000 n \n"
            . "0000000115 00000 n \n"
            . "0000000241 00000 n \n"
            . "0000000350 00000 n \n"
            . "trailer << /Size 6 /Root 1 0 R >>\n"
            . "startxref\n{$xrefPos}\n%%EOF\n";

        $path = sys_get_temp_dir() . '/issue01_int_' . bin2hex(random_bytes(6)) . '.pdf';
        file_put_contents($path, $pdf);
        $this->cleanupFiles[] = $path;
        return $path;
    }

    /**
     * @param array<string, mixed> $post
     * @param array<int, array{name:string, tmp_name:string}> $files
     * @return array<string, mixed>
     */
    private function invokeBatchEndpoint(string $method, int $staffUserId, array $post, array $files): array {
        $basePath = var_export(BASE_PATH, true);
        $postJson = var_export(json_encode($post, JSON_UNESCAPED_UNICODE), true);
        $filesPhp = ['name' => [], 'type' => [], 'tmp_name' => [], 'error' => [], 'size' => []];
        foreach ($files as $f) {
            $filesPhp['name'][] = $f['name'];
            $filesPhp['type'][] = 'application/pdf';
            $filesPhp['tmp_name'][] = $f['tmp_name'];
            $filesPhp['error'][] = UPLOAD_ERR_OK;
            $filesPhp['size'][] = is_file($f['tmp_name']) ? filesize($f['tmp_name']) : 0;
        }
        $filesExport = var_export($filesPhp, true);

        $script = <<<PHP
<?php
namespace App\\Helpers {
    function is_uploaded_file(string \$filename): bool { return is_file(\$filename); }
    function move_uploaded_file(string \$from, string \$to): bool { return copy(\$from, \$to); }
}
namespace {
    define('BASE_PATH', {$basePath});
    require_once BASE_PATH . '/app/Helpers/functions.php';
    spl_autoload_register(static function (string \$class): void {
        \$prefixes = ['Core\\\\' => BASE_PATH . '/core/', 'App\\\\' => BASE_PATH . '/app/'];
        foreach (\$prefixes as \$prefix => \$dir) {
            \$len = strlen(\$prefix);
            if (strncmp(\$prefix, \$class, \$len) === 0) {
                \$file = \$dir . str_replace('\\\\', '/', substr(\$class, \$len)) . '.php';
                if (file_exists(\$file)) { require_once \$file; return; }
            }
        }
    });
    if (session_status() === PHP_SESSION_NONE) { @session_start(); }
    \$_SERVER['REQUEST_METHOD'] = 'POST';
    \$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    \$_POST = json_decode({$postJson}, true);
    \$_FILES = ['documents' => {$filesExport}];
    \\App\\Helpers\\Session::set('user_id', {$staffUserId});
    \\App\\Helpers\\Session::set('role', 'staff_tu');
    \$controller = new \\App\\Controllers\\Staff\\BatchSubmissionController();
    \$controller->{$method}(new \\Core\\Request(), new \\Core\\Response());
}
PHP;
        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_i01_' . bin2hex(random_bytes(6)) . '.php';
        file_put_contents($tmpFile, $script);
        try {
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = proc_open('php ' . escapeshellarg($tmpFile), $descriptors, $pipes, BASE_PATH);
            if (!is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan sub-proses PHP.');
            }
            fclose($pipes[0]);
            $stdout = (string) stream_get_contents($pipes[1]);
            $stderr = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            $decoded = json_decode(trim($stdout), true);
            if (!is_array($decoded)) {
                throw new RuntimeException("Response {$method}() bukan JSON valid (exit {$code}): stdout={$stdout} stderr={$stderr}");
            }
            return $decoded;
        } finally {
            @unlink($tmpFile);
        }
    }

    public function testValidateAcceptsFlexibleFilenamesAndFlagsPartialNameWarningWithoutBlocking(): void {
        $typeId = $this->createTempDocType(2, 0);
        $pdf = $this->createMinimalPdf([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);
        $route = [['position_id' => 2, 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}']];

        // 1. Nama_NIM.pdf cocok persis tanpa warning
        $respExact = $this->invokeBatchEndpoint('validate', 1002, [
            'document_type_id' => (string) $typeId,
            'route_steps'      => json_encode($route),
            'documents_data'   => json_encode([['nim' => '4332301001', 'manual' => false]]),
        ], [
            ['name' => 'Danar Mahasiswa_4332301001.pdf', 'tmp_name' => $pdf],
        ]);
        $this->assertSame(true, $respExact['success'] ?? null, 'Nama_NIM.pdf harus lolos validate(). Response: ' . json_encode($respExact));
        $this->assertSame(null, $respExact['files'][0]['warning'] ?? 'NON_NULL', 'Nama_NIM.pdf identik tidak boleh punya warning.');

        // 2. Nama parsial + akhiran OS (1) tetap lolos (non-pemblokir) dengan warning ringan
        $respPartial = $this->invokeBatchEndpoint('validate', 1002, [
            'document_type_id' => (string) $typeId,
            'route_steps'      => json_encode($route),
            'documents_data'   => json_encode([['nim' => '4332301001', 'manual' => false]]),
        ], [
            ['name' => '4332301001-Danar (1).pdf', 'tmp_name' => $pdf],
        ]);
        $this->assertSame(true, $respPartial['success'] ?? null, 'Nama parsial + (1) harus tetap lolos validate(). Response: ' . json_encode($respPartial));
        $this->assertTrue(
            is_string($respPartial['files'][0]['warning'] ?? null) && trim((string) $respPartial['files'][0]['warning']) !== '',
            'Nama parsial + (1) harus mengembalikan warning non-pemblokir.'
        );
    }

    public function testValidateDetectsCrossQueueDuplicateNimAndFilenameIncrementally(): void {
        $typeId = $this->createTempDocType(2, 0);
        $pdf = $this->createMinimalPdf([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);
        $route = [['position_id' => 2, 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}']];

        // 1. Duplikasi NIM terhadap baris ready di existing_queue
        $dupNimResp = $this->invokeBatchEndpoint('validate', 1002, [
            'document_type_id' => (string) $typeId,
            'route_steps'      => json_encode($route),
            'documents_data'   => json_encode([['nim' => '4332301001', 'manual' => true]]),
            'existing_queue'   => json_encode([['index' => 0, 'file_name' => '4332301001_Danar_Mahasiswa.pdf', 'nim' => '4332301001']]),
        ], [
            ['name' => 'Berkas_Lain_4332301001.pdf', 'tmp_name' => $pdf],
        ]);
        $this->assertSame(false, $dupNimResp['success'] ?? null, 'Duplikasi NIM terhadap existing_queue harus langsung ditolak.');
        $this->assertTrue(
            str_contains((string) ($dupNimResp['files'][0]['error'] ?? ''), 'NIM ganda'),
            'Error harus menyebutkan NIM ganda. Dapat: ' . json_encode($dupNimResp)
        );

        // 2. Duplikasi nama berkas terhadap baris ready di existing_queue
        $dupFileResp = $this->invokeBatchEndpoint('validate', 1002, [
            'document_type_id' => (string) $typeId,
            'route_steps'      => json_encode($route),
            'documents_data'   => json_encode([['nim' => '4332301101', 'manual' => true]]),
            'existing_queue'   => json_encode([['index' => 0, 'file_name' => '4332301001_Danar.pdf', 'nim' => '4332301001']]),
        ], [
            ['name' => '4332301001_Danar.pdf', 'tmp_name' => $pdf],
        ]);
        $this->assertSame(false, $dupFileResp['success'] ?? null, 'Duplikasi nama berkas terhadap existing_queue harus langsung ditolak.');
        $this->assertTrue(
            str_contains((string) ($dupFileResp['files'][0]['error'] ?? ''), 'Berkas duplikat'),
            'Error harus menyebutkan Berkas duplikat. Dapat: ' . json_encode($dupFileResp)
        );
    }

    public function testValidateRejectsOrphanSignatureMarkersPerAdr0016(): void {
        $typeId = $this->createTempDocType(2, 0);
        $pdfWithOrphan = $this->createMinimalPdf([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);
        $routeOneSigner = [['position_id' => 2, 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}']];

        $resp = $this->invokeBatchEndpoint('validate', 1002, [
            'document_type_id' => (string) $typeId,
            'route_steps'      => json_encode($routeOneSigner),
            'documents_data'   => json_encode([['nim' => '4332301001', 'manual' => true]]),
        ], [
            ['name' => '4332301001_Orphan.pdf', 'tmp_name' => $pdfWithOrphan],
        ]);
        $this->assertSame(false, $resp['success'] ?? null, 'PDF dengan {{ttd_2}} yatim harus ditolak sesuai ADR-0016.');
        $this->assertSame(['{{ttd_2}}'], $resp['files'][0]['orphan_markers'] ?? null, 'orphan_markers harus melaporkan {{ttd_2}}.');
    }

    public function testValidateRejectsDuplicateStructuralRoleAndUploadPersistsCanonicalDosenAndIdempotency(): void {
        $typeId = $this->createTempDocType(2, 0);
        $pdf = $this->createMinimalPdf([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);

        // 1. Duplikasi Jabatan Struktural (Kaprodi TI id=1 dan Kaprodi RKS id=2005) harus ditolak
        $dupRoleResp = $this->invokeBatchEndpoint('validate', 1002, [
            'document_type_id' => (string) $typeId,
            'route_steps'      => json_encode([
                ['position_id' => 1, 'action_type' => 'verify'],
                ['position_id' => 2005, 'action_type' => 'sign'],
            ]),
            'documents_data'   => json_encode([['nim' => '4332301001', 'manual' => true]]),
        ], [
            ['name' => '4332301001_Danar.pdf', 'tmp_name' => $pdf],
        ]);
        $this->assertSame(false, $dupRoleResp['success'] ?? null, 'Duplikasi jabatan struktural Kaprodi harus ditolak.');

        // 2. Upload dengan langkah Dosen fungsional + token idempotensi (2x call dengan token sama -> hanya 1 dokumen tercipta)
        $lectStmt = $this->db->query("SELECT id FROM lecturers WHERE user_id = 5 LIMIT 1");
        $dosenPositionId = (int) $lectStmt->fetchColumn();
        $this->assertTrue($dosenPositionId > 0, 'Dosen fungsional (user_id=5) harus tersedia di seed.');

        $idempotencyKey = 'batch_test_' . bin2hex(random_bytes(8));
        $basePath = var_export(BASE_PATH, true);
        $pdfPathExport = var_export($pdf, true);
        $routeJson = var_export(json_encode([
            ['position_id' => $dosenPositionId, 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}'],
        ]), true);
        $docsJson = var_export(json_encode([['nim' => '4332301001', 'manual' => true]]), true);
        $keyExport = var_export($idempotencyKey, true);

        $script = <<<PHP
<?php
namespace App\\Helpers {
    function is_uploaded_file(string \$filename): bool { return is_file(\$filename); }
    function move_uploaded_file(string \$from, string \$to): bool { return copy(\$from, \$to); }
}
namespace {
    define('BASE_PATH', {$basePath});
    require_once BASE_PATH . '/app/Helpers/functions.php';
    spl_autoload_register(static function (string \$class): void {
        \$prefixes = ['Core\\\\' => BASE_PATH . '/core/', 'App\\\\' => BASE_PATH . '/app/'];
        foreach (\$prefixes as \$prefix => \$dir) {
            \$len = strlen(\$prefix);
            if (strncmp(\$prefix, \$class, \$len) === 0) {
                \$file = \$dir . str_replace('\\\\', '/', substr(\$class, \$len)) . '.php';
                if (file_exists(\$file)) { require_once \$file; return; }
            }
        }
    });
    if (session_status() === PHP_SESSION_NONE) { @session_start(); }
    \$_SERVER['REQUEST_METHOD'] = 'POST';
    \$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    \$_POST = [
        'document_type_id' => '{$typeId}',
        'route_steps'      => {$routeJson},
        'documents_data'   => {$docsJson},
        'idempotency_key'  => {$keyExport},
    ];
    \$_FILES = ['documents' => [
        'name' => ['4332301001_DosenStep.pdf'],
        'type' => ['application/pdf'],
        'tmp_name' => [{$pdfPathExport}],
        'error' => [UPLOAD_ERR_OK],
        'size' => [filesize({$pdfPathExport})],
    ]];
    \\App\\Helpers\\Session::set('user_id', 1002);
    \\App\\Helpers\\Session::set('role', 'staff_tu');
    \$controller = new \\App\\Controllers\\Staff\\BatchSubmissionController();

    ob_start();
    \$controller->upload(new \\Core\\Request(), new \\Core\\Response());
    \$firstOut = ob_get_clean();

    ob_start();
    \$controller->upload(new \\Core\\Request(), new \\Core\\Response());
    \$secondOut = ob_get_clean();

    echo json_encode([
        'first'  => json_decode(trim((string) \$firstOut), true),
        'second' => json_decode(trim((string) \$secondOut), true),
    ]);
}
PHP;
        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_i01_idem_' . bin2hex(random_bytes(6)) . '.php';
        file_put_contents($tmpFile, $script);
        try {
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = proc_open('php ' . escapeshellarg($tmpFile), $descriptors, $pipes, BASE_PATH);
            fclose($pipes[0]);
            $stdout = (string) stream_get_contents($pipes[1]);
            $stderr = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);

            $decoded = json_decode(trim($stdout), true);
            $this->assertTrue(is_array($decoded), "Output idempotensi bukan JSON valid: {$stdout} {$stderr}");
            $this->assertSame(true, $decoded['first']['success'] ?? null, 'Upload pertama harus sukses.');
            $this->assertSame(true, $decoded['second']['success'] ?? null, 'Upload kedua dengan idempotency_key sama harus mengembalikan sukses deduplikasi.');
            $this->assertSame(true, $decoded['second']['deduplicated'] ?? null, 'Upload kedua harus ditandai deduplicated=true.');

            $stmtDocs = $this->db->prepare('SELECT id FROM documents WHERE document_type_id = ?');
            $stmtDocs->execute([$typeId]);
            $docIds = array_map('intval', $stmtDocs->fetchAll(PDO::FETCH_COLUMN));
            $this->cleanupDocIds = array_merge($this->cleanupDocIds, $docIds);

            $this->assertSame(1, count($docIds), 'Hanya boleh ada 1 dokumen tercipta meski upload() dipanggil 2x dengan token idempotensi sama.');

            $stmtStep = $this->db->prepare('SELECT role_label FROM document_approval_steps WHERE document_id = ? AND step_order = 1');
            $stmtStep->execute([$docIds[0]]);
            $this->assertSame('Dosen', (string) $stmtStep->fetchColumn(), 'Langkah dosen fungsional harus tersimpan dengan role_label kanonik Dosen.');
        } finally {
            @unlink($tmpFile);
        }
    }

    public function testStaffJurusanAndStaffKeuanganCanSelectStudentsAcrossProdisInSameJurusan(): void {
        $typeId = $this->createTempDocType(1, 0); // Jenis dokumen tingkat Jurusan JTIK
        $pdf = $this->createMinimalPdf([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);
        $route = [['position_id' => 2, 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}']];

        // Ambil 2 mahasiswa aktif dari prodi berbeda di bawah JTIK (unit 1)
        $stmtStudents = $this->db->query("
            SELECT DISTINCT ON (s.academic_unit_id) s.nim, s.name, s.academic_unit_id
              FROM students s
              JOIN users u ON u.id = s.user_id
              JOIN academic_units au ON au.id = s.academic_unit_id
             WHERE u.is_active = 1 AND au.parent_id = 1
             ORDER BY s.academic_unit_id ASC, s.id ASC
             LIMIT 2
        ");
        $crossProdiStudents = $stmtStudents->fetchAll(PDO::FETCH_ASSOC);
        $this->assertTrue(count($crossProdiStudents) === 2, 'Seed JTIK harus memiliki minimal 2 mahasiswa dari 2 prodi berbeda.');

        // Uji Staff TU Jurusan (1001) dan Staff TU Keuangan (912)
        foreach ([1001 => 'Staff TU Jurusan', 912 => 'Staff TU Keuangan'] as $staffUserId => $label) {
            $resp = $this->invokeBatchEndpoint('validate', $staffUserId, [
                'document_type_id' => (string) $typeId,
                'route_steps'      => json_encode($route),
                'documents_data'   => json_encode([
                    ['nim' => (string) $crossProdiStudents[0]['nim'], 'manual' => true],
                    ['nim' => (string) $crossProdiStudents[1]['nim'], 'manual' => true],
                ]),
            ], [
                ['name' => $crossProdiStudents[0]['nim'] . '_CrossProdi1.pdf', 'tmp_name' => $pdf],
                ['name' => $crossProdiStudents[1]['nim'] . '_CrossProdi2.pdf', 'tmp_name' => $pdf],
            ]);
            $this->assertSame(
                true,
                $resp['success'] ?? null,
                "{$label} (user {$staffUserId}) harus diperbolehkan memilih pemohon lintas prodi dalam JTIK. Response: " . json_encode($resp)
            );
        }
    }
}
