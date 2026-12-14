<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Models\StaffSubmission;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Ticket 03: Modal Tambah Langkah Berbasis Jabatan Struktural dan Pilih Dosen
 * pada Ajukan Dokumen Satuan Staff TU.
 */
class StaffSubmissionModalStructuralAndDosenTest {
    private PDO $db;
    private StaffSubmission $model;

    /** @var int[] */
    private array $cleanupDocIds = [];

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
        $this->model = new StaffSubmission();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStructuralPositionsAndAvailableLecturersRespectParentJurusanKosongAndAffiliations',
            'testStoreSupportsMultipleDosenStepsWithDistinctPersonnelAndMarkers',
            'testStoreRejectsOutOfScopeKosongDuplicateStructuralAndCrossRoleDuplicatePersonnel',
            'testCreateRendersTwoStageModalAndStructuredConfigWithoutRawLecturerPositionText',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            } finally {
                $this->cleanup();
            }
        }

        return $results;
    }

    private function cleanup(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }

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
                $message . ' | Expected: ' . var_export($expected, true) . ', Actual: ' . var_export($actual, true)
            );
        }
    }

    /**
     * Slice 1: structuralPositionsFor() & availableLecturersFor()
     * - Hanya mengembalikan jabatan struktural aktif (status != 'kosong') dalam cakupan jurusan induk
     *   (sama bagi Staff TU Prodi TI dan Staff TU Jurusan JTIK).
     * - Mengecualikan jabatan berstatus 'kosong' serta jabatan jurusan lain.
     * - Daftar dosen memuat dosen homebase + Afiliasi Mengajar (ADR-0017), terurut alfabetis,
     *   dan mengecualikan dosen jurusan lain tanpa afiliasi.
     */
    public function testStructuralPositionsAndAvailableLecturersRespectParentJurusanKosongAndAffiliations(): void {
        $this->db->beginTransaction();
        try {
            $ctxProdi   = $this->model->staffContext(1002); // Staff TU Prodi TI (JTIK)
            $ctxJurusan = $this->model->staffContext(1001); // Staff TU Jurusan JTIK
            $this->assertTrue($ctxProdi !== null && $ctxJurusan !== null, 'Konteks Staff TU JTIK harus tersedia.');

            // Tambahkan satu jabatan struktural kosong di bawah JTIK (unit 2) untuk memastikan dikecualikan.
            $this->db->exec("
                INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
                VALUES (99031, 'Sekretaris Prodi Uji', 2, NULL, 'kosong', '2025-01-01', NULL)
                ON CONFLICT (id) DO UPDATE SET
                    name = EXCLUDED.name,
                    academic_unit_id = EXCLUDED.academic_unit_id,
                    lecturer_id = NULL,
                    status = 'kosong'
            ");

            // Cari satu dosen aktif dari jurusan lain (bukan JTIK, mis. JTM/JTE) yang belum terafiliasi ke JTIK.
            $otherLecStmt = $this->db->query("
                SELECT l.id, l.user_id, l.name, l.academic_unit_id
                FROM lecturers l
                JOIN users u ON u.id = l.user_id
                WHERE u.role = 'dosen' AND u.is_active = 1
                  AND l.academic_unit_id NOT IN (1, 2, 3, 4, 5, 6)
                  AND NOT EXISTS (
                      SELECT 1 FROM lecturer_affiliations la
                      WHERE la.lecturer_id = l.id AND la.academic_unit_id IN (1, 2, 3, 4, 5, 6)
                  )
                  AND NOT EXISTS (
                      SELECT 1 FROM positions p
                      WHERE p.lecturer_id = l.id AND p.status IN ('definitif', 'plt') AND p.academic_unit_id IN (1, 2, 3, 4, 5, 6)
                  )
                ORDER BY l.id ASC
                LIMIT 2
            ");
            $otherLecs = $otherLecStmt->fetchAll(PDO::FETCH_ASSOC);
            $this->assertTrue(count($otherLecs) >= 2, 'Fixture harus memiliki minimal 2 dosen aktif dari jurusan lain.');
            $affiliatedLec = $otherLecs[0];
            $outsiderLec   = $otherLecs[1];

            // Beri Afiliasi Mengajar ke JTIK (unit 1) hanya untuk $affiliatedLec.
            $stmtAff = $this->db->prepare("
                INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
                VALUES (?, 1, 0)
                ON CONFLICT DO NOTHING
            ");
            $stmtAff->execute([(int) $affiliatedLec['id']]);

            $structProdi   = $this->model->structuralPositionsFor($ctxProdi['jurusan_unit_ids']);
            $structJurusan = $this->model->structuralPositionsFor($ctxJurusan['jurusan_unit_ids']);

            $this->assertTrue(count($structProdi) >= 2, 'Jabatan struktural JTIK harus terisi (minimal Kajur + Kaprodi).');
            $this->assertSame(
                array_column($structProdi, 'structural_position_id'),
                array_column($structJurusan, 'structural_position_id'),
                'Daftar jabatan struktural Staff TU Prodi dan Staff TU Jurusan dalam jurusan induk yang sama harus identik (ADR-0013 #3).'
            );

            $structIds = array_map('intval', array_column($structProdi, 'structural_position_id'));
            $this->assertTrue(!in_array(99031, $structIds, true), 'Jabatan struktural berstatus kosong harus dikecualikan.');

            foreach ($structProdi as $sp) {
                $this->assertTrue(
                    in_array((int) $sp['academic_unit_id'], $ctxProdi['jurusan_unit_ids'], true),
                    'Setiap jabatan struktural harus berada dalam cakupan unit jurusan induk.'
                );
                $this->assertTrue(
                    in_array((string) ($sp['status'] ?? ''), ['definitif', 'plt'], true),
                    'Status jabatan struktural harus aktif (definitif/plt).'
                );
                $this->assertTrue(
                    (int) ($sp['holder_user_id'] ?? 0) > 0 && trim((string) ($sp['holder_name'] ?? '')) !== '',
                    'Setiap jabatan struktural aktif harus memiliki pejabat aktif.'
                );
                $this->assertTrue(
                    stripos((string) $sp['label'], 'Dosen Jurusan') === false,
                    'Dropdown jabatan struktural tidak boleh berisi teks jabatan bebas "Dosen Jurusan ...".'
                );
            }

            // Periksa daftar dosen aktif (homebase + Afiliasi Mengajar), terurut alfabetis
            $lecturers = $this->model->availableLecturersFor($ctxProdi['jurusan_unit_ids']);
            $lecIds = array_map('intval', array_column($lecturers, 'id'));
            $this->assertTrue(
                in_array((int) $affiliatedLec['id'], $lecIds, true),
                'Dosen dengan Afiliasi Mengajar ke JTIK harus muncul di availableLecturersFor().'
            );
            $this->assertTrue(
                !in_array((int) $outsiderLec['id'], $lecIds, true),
                'Dosen jurusan lain tanpa Afiliasi Mengajar tidak boleh muncul di availableLecturersFor().'
            );

            // Pastikan terurut alfabetis (case-insensitive)
            $names = array_map(static fn (array $l): string => mb_strtolower((string) $l['name']), $lecturers);
            $sortedNames = $names;
            sort($sortedNames, SORT_STRING);
            $this->assertSame($sortedNames, $names, 'availableLecturersFor() harus terurut alfabetis berdasarkan nama dosen.');
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    private function createMinimalPdfWithText(string $text): string {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT\n/F1 12 Tf\n72 720 Td\n({$escaped}) Tj\nET\n";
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

        $path = sys_get_temp_dir() . '/t03_modal_' . bin2hex(random_bytes(6)) . '.pdf';
        file_put_contents($path, $pdf);
        $this->cleanupFiles[] = $path;

        return $path;
    }

    /**
     * @return array{exitCode:int, stdout:string, stderr:string}
     */
    private function runWithUploadMock(string $bodyCode): array {
        $basePath = var_export(BASE_PATH, true);
        $script = <<<PHP
<?php
namespace App\\Helpers {
    function is_uploaded_file(string \$filename): bool {
        return is_file(\$filename);
    }
    function move_uploaded_file(string \$from, string \$to): bool {
        return copy(\$from, \$to);
    }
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
                if (file_exists(\$file)) {
                    require_once \$file;
                    return;
                }
            }
        }
    });
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    {$bodyCode}
}
PHP;
        $tmpScript = sys_get_temp_dir() . '/t03_runner_' . bin2hex(random_bytes(6)) . '.php';
        file_put_contents($tmpScript, $script);
        $this->cleanupFiles[] = $tmpScript;

        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tmpScript);
        $spec = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open($cmd, $spec, $pipes, BASE_PATH);
        if (!is_resource($proc)) {
            throw new RuntimeException('Gagal menjalankan proses PHP terisolasi.');
        }
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);

        return ['exitCode' => $exitCode, 'stdout' => $stdout, 'stderr' => $stderr];
    }

    /**
     * Helper mengeksekusi SubmissionController::store() dan mengembalikan form_errors sesi bila gagal.
     *
     * @param array<int, array<string, mixed>> $routeSteps
     * @return array{errors:array<string,string>, stdout:string, stderr:string}
     */
    private function postStore(int $staffUserId, int $docTypeId, string $title, array $routeSteps, string $pdfPath): array {
        $res = $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'staff_tu');
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'staff_tu', 'name' => 'Staff TI']);
            $token = \App\Helpers\SubmissionIdempotency::issue('staff');
            $_POST = [
                'submission_token' => $token,
                'title'            => %s,
                'subject_type'     => 'internal',
                'document_type_id' => '%d',
                'route_steps'      => %s,
                'declaration'      => '1',
            ];
            $_FILES = ['document' => [
                'name' => 't03.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            register_shutdown_function(static function (): void {
                echo 'ERRORS_JSON:' . json_encode($_SESSION['form_errors'] ?? [], JSON_UNESCAPED_UNICODE);
            });
            (new \App\Controllers\Staff\SubmissionController())->store(new \Core\Request(), new \Core\Response());
PHP,
            $staffUserId,
            $staffUserId,
            var_export($title, true),
            $docTypeId,
            var_export(json_encode($routeSteps), true),
            var_export($pdfPath, true),
            var_export($pdfPath, true)
        ));

        $errors = [];
        if (preg_match('/ERRORS_JSON:(\{.*\}|\[\])/', $res['stdout'], $m)) {
            $decoded = json_decode($m[1], true);
            if (is_array($decoded)) {
                $errors = $decoded;
            }
        }

        return ['errors' => $errors, 'stdout' => $res['stdout'], 'stderr' => $res['stderr']];
    }

    /**
     * Slice 2a: SubmissionController::store() mendukung multi-Dosen berbeda (Verifikator + Penandatangan)
     * bersama Jabatan Struktural berbeda, dengan role_label = 'Dosen', approver_user_id akurat,
     * serta signature_marker bernomor {{ttd_1}}, {{ttd_2}}.
     */
    public function testStoreSupportsMultipleDosenStepsWithDistinctPersonnelAndMarkers(): void {
        $staffUserId = 1002; // Staff TU Prodi TI (JTIK)
        $ctx = $this->model->staffContext($staffUserId);
        $this->assertTrue($ctx !== null, 'Konteks Staff TU Prodi TI harus tersedia.');

        $docTypes = $this->model->documentTypes($ctx['doc_type_unit_ids']);
        $this->assertTrue(!empty($docTypes), 'Harus ada jenis dokumen pejabat untuk Staff TU Prodi TI.');
        $typeId = (int) $docTypes[0]['id'];

        $structural = $this->model->structuralPositionsFor($ctx['jurusan_unit_ids']);
        $lecturers  = $this->model->availableLecturersFor($ctx['jurusan_unit_ids']);
        $this->assertTrue(count($structural) >= 1, 'Minimal 1 jabatan struktural aktif JTIK harus tersedia.');

        $pickedStruct = $structural[0];
        $distinctLecturers = array_values(array_filter(
            $lecturers,
            static fn (array $l): bool => (int) $l['user_id'] !== (int) $pickedStruct['holder_user_id']
        ));
        $this->assertTrue(count($distinctLecturers) >= 2, 'Harus tersedia minimal 2 dosen lain di JTIK selain pejabat struktural pertama.');

        $dosenA = $distinctLecturers[0];
        $dosenB = $distinctLecturers[1];

        $title = 'Multi Dosen T03 ' . bin2hex(random_bytes(4));
        $pdfPath = $this->createMinimalPdfWithText('{{nomor_surat}} {{ttd_1}} {{ttd_2}} {{qr_verifikasi}}');

        // 3 langkah: Dosen A (approve), Dosen B (sign -> {{ttd_1}}), Structural (sign -> {{ttd_2}})
        $routeSteps = [
            [
                'structural_position_id' => null,
                'lecturer_id'            => (int) $dosenA['id'],
                'approver_user_id'       => (int) $dosenA['user_id'],
                'position_id'            => (int) $dosenA['id'],
                'action'                 => 'approve',
                'role_label'             => DocumentType::ROLE_DOSEN,
            ],
            [
                'structural_position_id' => null,
                'lecturer_id'            => (int) $dosenB['id'],
                'approver_user_id'       => (int) $dosenB['user_id'],
                'position_id'            => (int) $dosenB['id'],
                'action'                 => 'sign',
                'role_label'             => DocumentType::ROLE_DOSEN,
            ],
            [
                'structural_position_id' => (int) $pickedStruct['structural_position_id'],
                'lecturer_id'            => (int) $pickedStruct['position_id'],
                'approver_user_id'       => (int) $pickedStruct['holder_user_id'],
                'position_id'            => (int) $pickedStruct['position_id'],
                'action'                 => 'sign',
                'role_label'             => (string) $pickedStruct['short_role'],
            ],
        ];

        $res = $this->postStore($staffUserId, $typeId, $title, $routeSteps, $pdfPath);
        $this->assertSame([], $res['errors'], 'Pengajuan multi-Dosen berbeda + jabatan struktural harus lolos validasi.');

        $stmtDoc = $this->db->prepare("
            SELECT d.id, dv.file_path
            FROM documents d
            LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version_number = 1
            WHERE d.title = ?
            ORDER BY d.id DESC
            LIMIT 1
        ");
        $stmtDoc->execute([$title]);
        $doc = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($doc !== false, 'Dokumen multi-Dosen harus tersimpan di database.');
        $docId = (int) $doc['id'];
        $this->cleanupDocIds[] = $docId;
        if (!empty($doc['file_path'])) {
            $rel = ltrim((string) $doc['file_path'], '/');
            $this->cleanupFiles[] = BASE_PATH . '/' . $rel;
            $this->cleanupFiles[] = BASE_PATH . '/public/' . $rel;
        }

        $stmtSteps = $this->db->prepare("
            SELECT step_order, approver_user_id, role_label, action_type, signature_marker
            FROM document_approval_steps
            WHERE document_id = ?
            ORDER BY step_order ASC
        ");
        $stmtSteps->execute([$docId]);
        $saved = $stmtSteps->fetchAll(PDO::FETCH_ASSOC);

        $this->assertSame(3, count($saved), 'Harus tersimpan tepat 3 langkah persetujuan.');
        $this->assertSame((int) $dosenA['user_id'], (int) $saved[0]['approver_user_id'], 'Langkah 1 harus mengarah ke Dosen A.');
        $this->assertSame('Dosen', (string) $saved[0]['role_label'], 'Langkah 1 harus berlabel Dosen.');
        $this->assertSame('verify', (string) $saved[0]['action_type'], 'Langkah 1 harus bertipe verify.');
        $this->assertSame(null, $saved[0]['signature_marker'], 'Langkah verify tidak boleh memiliki signature_marker.');

        $this->assertSame((int) $dosenB['user_id'], (int) $saved[1]['approver_user_id'], 'Langkah 2 harus mengarah ke Dosen B.');
        $this->assertSame('Dosen', (string) $saved[1]['role_label'], 'Langkah 2 harus berlabel Dosen.');
        $this->assertSame('sign', (string) $saved[1]['action_type'], 'Langkah 2 harus bertipe sign.');
        $this->assertSame('{{ttd_1}}', (string) $saved[1]['signature_marker'], 'Penandatangan pertama (Dosen B) harus mendapat {{ttd_1}}.');

        $this->assertSame((int) $pickedStruct['holder_user_id'], (int) $saved[2]['approver_user_id'], 'Langkah 3 harus mengarah ke pejabat struktural.');
        $this->assertSame((string) $pickedStruct['short_role'], (string) $saved[2]['role_label'], 'Langkah 3 harus berlabel jabatan struktural.');
        $this->assertSame('{{ttd_2}}', (string) $saved[2]['signature_marker'], 'Penandatangan kedua harus mendapat {{ttd_2}}.');
    }

    /**
     * Slice 2b: SubmissionController::store() menolak:
     * - Jabatan struktural kosong (status = 'kosong')
     * - Jabatan struktural / Dosen di luar cakupan jurusan induk
     * - Duplikasi jabatan struktural
     * - Duplikasi personil lintas 2x Dosen maupun lintas Jabatan Struktural + Dosen (kedua urutan)
     */
    public function testStoreRejectsOutOfScopeKosongDuplicateStructuralAndCrossRoleDuplicatePersonnel(): void {
        $staffUserId = 1002; // Staff TU Prodi TI (JTIK)
        $ctx = $this->model->staffContext($staffUserId);
        $this->assertTrue($ctx !== null, 'Konteks Staff TU Prodi TI harus tersedia.');

        $docTypes = $this->model->documentTypes($ctx['doc_type_unit_ids']);
        $typeId = (int) $docTypes[0]['id'];
        $structural = $this->model->structuralPositionsFor($ctx['jurusan_unit_ids']);
        $lecturers  = $this->model->availableLecturersFor($ctx['jurusan_unit_ids']);
        $pickedStruct = $structural[0];

        $pdfOne = $this->createMinimalPdfWithText('{{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}');
        $pdfTwo = $this->createMinimalPdfWithText('{{nomor_surat}} {{ttd_1}} {{ttd_2}} {{qr_verifikasi}}');

        // 1. Duplikasi personil lintas Jabatan Struktural + Dosen (Structural lalu Dosen)
        $resCross1 = $this->postStore($staffUserId, $typeId, 'Dup Cross 1 ' . bin2hex(random_bytes(3)), [
            [
                'structural_position_id' => (int) $pickedStruct['structural_position_id'],
                'position_id'            => (int) $pickedStruct['position_id'],
                'approver_user_id'       => (int) $pickedStruct['holder_user_id'],
                'action'                 => 'sign',
                'role_label'             => (string) $pickedStruct['short_role'],
            ],
            [
                'structural_position_id' => null,
                'lecturer_id'            => (int) $pickedStruct['position_id'],
                'approver_user_id'       => (int) $pickedStruct['holder_user_id'],
                'position_id'            => (int) $pickedStruct['position_id'],
                'action'                 => 'approve',
                'role_label'             => 'Dosen',
            ],
        ], $pdfOne);
        $this->assertTrue(!empty($resCross1['errors']['route_steps']), 'Server harus menolak duplikasi personil (Jabatan Struktural + Dosen).');

        // 2. Duplikasi personil lintas Dosen + Jabatan Struktural (Dosen lalu Structural)
        $resCross2 = $this->postStore($staffUserId, $typeId, 'Dup Cross 2 ' . bin2hex(random_bytes(3)), [
            [
                'structural_position_id' => null,
                'lecturer_id'            => (int) $pickedStruct['position_id'],
                'approver_user_id'       => (int) $pickedStruct['holder_user_id'],
                'position_id'            => (int) $pickedStruct['position_id'],
                'action'                 => 'approve',
                'role_label'             => 'Dosen',
            ],
            [
                'structural_position_id' => (int) $pickedStruct['structural_position_id'],
                'position_id'            => (int) $pickedStruct['position_id'],
                'approver_user_id'       => (int) $pickedStruct['holder_user_id'],
                'action'                 => 'sign',
                'role_label'             => (string) $pickedStruct['short_role'],
            ],
        ], $pdfOne);
        $this->assertTrue(!empty($resCross2['errors']['route_steps']), 'Server harus menolak duplikasi personil (Dosen + Jabatan Struktural).');

        // 3. Duplikasi 2x Dosen dengan personil sama
        $lec = $lecturers[0];
        $resDupDosen = $this->postStore($staffUserId, $typeId, 'Dup Dosen ' . bin2hex(random_bytes(3)), [
            [
                'structural_position_id' => null,
                'lecturer_id'            => (int) $lec['id'],
                'approver_user_id'       => (int) $lec['user_id'],
                'position_id'            => (int) $lec['id'],
                'action'                 => 'approve',
                'role_label'             => 'Dosen',
            ],
            [
                'structural_position_id' => null,
                'lecturer_id'            => (int) $lec['id'],
                'approver_user_id'       => (int) $lec['user_id'],
                'position_id'            => (int) $lec['id'],
                'action'                 => 'sign',
                'role_label'             => 'Dosen',
            ],
        ], $pdfOne);
        $this->assertTrue(!empty($resDupDosen['errors']['route_steps']), 'Server harus menolak 2 langkah Dosen dengan personil yang sama.');

        // 4. Duplikasi jabatan struktural yang sama
        $resDupStruct = $this->postStore($staffUserId, $typeId, 'Dup Struct ' . bin2hex(random_bytes(3)), [
            [
                'structural_position_id' => (int) $pickedStruct['structural_position_id'],
                'position_id'            => (int) $pickedStruct['position_id'],
                'action'                 => 'sign',
            ],
            [
                'structural_position_id' => (int) $pickedStruct['structural_position_id'],
                'position_id'            => (int) $pickedStruct['position_id'],
                'action'                 => 'sign',
            ],
        ], $pdfTwo);
        $this->assertTrue(!empty($resDupStruct['errors']['route_steps']), 'Server harus menolak duplikasi jabatan struktural.');

        // 5. Jabatan struktural kosong (status = 'kosong')
        $this->db->exec("
            INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
            VALUES (99032, 'Jabatan Kosong Uji', 2, NULL, 'kosong', '2025-01-01', NULL)
            ON CONFLICT (id) DO UPDATE SET lecturer_id = NULL, status = 'kosong'
        ");
        try {
            $resKosong = $this->postStore($staffUserId, $typeId, 'Kosong Struct ' . bin2hex(random_bytes(3)), [
                [
                    'structural_position_id' => 99032,
                    'position_id'            => 0,
                    'action'                 => 'sign',
                ],
            ], $pdfOne);
            $this->assertTrue(!empty($resKosong['errors']['route_steps']), 'Server harus menolak jabatan struktural berstatus kosong.');
        } finally {
            $this->db->exec("DELETE FROM positions WHERE id = 99032");
        }

        // 6. Dosen di luar cakupan jurusan induk (jurusan lain tanpa afiliasi ke JTIK)
        $outLecStmt = $this->db->query("
            SELECT l.id, l.user_id
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            WHERE u.role = 'dosen' AND u.is_active = 1
              AND l.academic_unit_id NOT IN (1, 2, 3, 4, 5, 6)
              AND NOT EXISTS (
                  SELECT 1 FROM lecturer_affiliations la
                  WHERE la.lecturer_id = l.id AND la.academic_unit_id IN (1, 2, 3, 4, 5, 6)
              )
              AND NOT EXISTS (
                  SELECT 1 FROM positions p
                  WHERE p.lecturer_id = l.id AND p.status IN ('definitif', 'plt') AND p.academic_unit_id IN (1, 2, 3, 4, 5, 6)
              )
            ORDER BY l.id ASC
            LIMIT 1
        ");
        $outLec = $outLecStmt->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($outLec !== false, 'Harus ada dosen jurusan lain untuk uji isolasi cakupan.');

        $resOutLec = $this->postStore($staffUserId, $typeId, 'Out Scope Dosen ' . bin2hex(random_bytes(3)), [
            [
                'structural_position_id' => null,
                'lecturer_id'            => (int) $outLec['id'],
                'approver_user_id'       => (int) $outLec['user_id'],
                'position_id'            => (int) $outLec['id'],
                'action'                 => 'sign',
                'role_label'             => 'Dosen',
            ],
        ], $pdfOne);
        $this->assertTrue(!empty($resOutLec['errors']['route_steps']), 'Server harus menolak dosen dari jurusan lain tanpa afiliasi.');

        // 7. Jabatan struktural dari jurusan lain
        $outPosStmt = $this->db->query("
            SELECT p.id, p.lecturer_id, l.user_id
            FROM positions p
            JOIN lecturers l ON l.id = p.lecturer_id
            JOIN users u ON u.id = l.user_id AND u.is_active = 1
            WHERE p.status IN ('definitif', 'plt')
              AND p.academic_unit_id NOT IN (1, 2, 3, 4, 5, 6)
            ORDER BY p.id ASC
            LIMIT 1
        ");
        $outPos = $outPosStmt->fetch(PDO::FETCH_ASSOC);
        if ($outPos !== false) {
            $resOutPos = $this->postStore($staffUserId, $typeId, 'Out Scope Struct ' . bin2hex(random_bytes(3)), [
                [
                    'structural_position_id' => (int) $outPos['id'],
                    'position_id'            => (int) $outPos['lecturer_id'],
                    'approver_user_id'       => (int) $outPos['user_id'],
                    'action'                 => 'sign',
                ],
            ], $pdfOne);
            $this->assertTrue(!empty($resOutPos['errors']['route_steps']), 'Server harus menolak jabatan struktural dari jurusan lain.');
        }
    }

    /**
     * Slice 3: SubmissionController::create() merender modal Tambah Langkah 2-tahap
     * (#ssModalPosition + #ssModalDosenField hidden + #ssModalDosen berlabel "Pilih Dosen")
     * serta mengirimkan structuralPositions & availableLecturers pada #ssConfig.
     */
    public function testCreateRendersTwoStageModalAndStructuredConfigWithoutRawLecturerPositionText(): void {
        $res = IsolatedPhpRunner::run(<<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'GET';
\App\Helpers\Session::set('user_id', 1002);
\App\Helpers\Session::set('role', 'staff_tu');
$controller = new \App\Controllers\Staff\SubmissionController();
ob_start();
$controller->create(new \Core\Request(), new \Core\Response());
echo ob_get_clean();
PHP, '.tmp_t03_create_');

        if ($res['code'] !== 0) {
            throw new RuntimeException("SubmissionController::create gagal (exit {$res['code']}): {$res['stderr']}");
        }

        $html = $res['stdout'];
        $this->assertTrue(str_contains($html, 'id="ssAddStepModal"'), 'Modal #ssAddStepModal harus ter-render.');
        $this->assertTrue(str_contains($html, 'id="ssModalPosition"'), 'Dropdown #ssModalPosition harus ter-render.');
        $this->assertTrue(str_contains($html, 'id="ssModalDosenField"'), 'Blok kondisional #ssModalDosenField harus ter-render.');
        $this->assertTrue(str_contains($html, 'for="ssModalDosen"'), 'Label Pilih Dosen untuk #ssModalDosen harus ter-render.');
        $this->assertTrue(str_contains($html, 'Pilih Dosen'), 'Teks label "Pilih Dosen" harus ada di modal Tambah Langkah.');
        $this->assertTrue(str_contains($html, 'id="ssModalDosen"'), 'Dropdown #ssModalDosen harus ter-render.');

        $this->assertTrue(
            preg_match('/<script[^>]*id="ssConfig"[^>]*>(.*?)<\/script>/si', $html, $m) === 1,
            'Script #ssConfig harus ditemukan pada HTML Ajukan Dokumen.'
        );
        $cfg = json_decode(trim($m[1]), true);
        $this->assertTrue(is_array($cfg), 'JSON #ssConfig harus valid.');
        $this->assertTrue(
            isset($cfg['structuralPositions']) && is_array($cfg['structuralPositions']) && count($cfg['structuralPositions']) >= 2,
            '#ssConfig harus menyertakan structuralPositions aktif jurusan induk.'
        );
        $this->assertTrue(
            isset($cfg['availableLecturers']) && is_array($cfg['availableLecturers']) && count($cfg['availableLecturers']) >= 2,
            '#ssConfig harus menyertakan availableLecturers aktif jurusan induk.'
        );

        foreach ($cfg['structuralPositions'] as $sp) {
            $this->assertTrue(
                !empty($sp['structural_position_id']) && !empty($sp['holder_user_id']) && !empty($sp['holder_name']),
                'Setiap item structuralPositions di #ssConfig harus memiliki structural_position_id, holder_user_id, dan holder_name.'
            );
            $this->assertTrue(
                stripos((string) ($sp['label'] ?? ''), 'Dosen Jurusan') === false,
                'structuralPositions di #ssConfig tidak boleh memuat teks jabatan mentah "Dosen Jurusan ...".'
            );
        }
    }
}
