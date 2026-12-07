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
 * Pengujian Issue 08:
 * Cutover Penanda Bernomor & `signature_marker` pada Pengajuan Massal Staff TU.
 */
class Issue08BatchSubmissionNumberedMarkersTest {
    private PDO $db;
    /** @var int[] */
    private array $cleanupDocIds = [];
    /** @var int[] */
    private array $cleanupTypeIds = [];
    /** @var int[] */
    private array $cleanupTemplateIds = [];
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
            'testBatchValidateUsesNumberedSignatureMarkersAndRejectsMissingOrLegacyPdf',
            'testBatchUploadPersistsSignatureMarkersAndSupportsBulkAndSingleSigning',
            'testBatchViewSerializesSignatureMarkerAndDisplaysSlotWithoutBreakingDropdownLayout',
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
        $this->cleanupTemplateIds = [];
        $this->cleanupFiles = [];
    }

    private function tearDown(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
        foreach ($this->cleanupTemplateIds as $tplId) {
            $this->db->prepare('DELETE FROM document_template_versions WHERE template_id = ?')->execute([$tplId]);
            $this->db->prepare('DELETE FROM document_templates WHERE id = ?')->execute([$tplId]);
        }
        $this->cleanupTemplateIds = [];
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

    /**
     * Membuat berkas PDF minimal yang valid dengan beberapa baris teks pada koordinat terpisah
     * agar dapat dipindai oleh scan_markers.js dan dibubuhi tanda tangan oleh stamp_pdf.js.
     *
     * @param array<int, array{text:string, x:int, y:int}> $items
     */
    private function createMinimalPdfWithItems(array $items): string {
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

        $path = sys_get_temp_dir() . '/issue08_batch_' . bin2hex(random_bytes(6)) . '.pdf';
        file_put_contents($path, $pdf);
        $this->cleanupFiles[] = $path;

        return $path;
    }

    /**
     * Menjalankan skrip PHP terisolasi dengan mock is_uploaded_file/move_uploaded_file.
     *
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
        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_i08_' . bin2hex(random_bytes(6)) . '.php';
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
            return ['exitCode' => $code, 'stdout' => $stdout, 'stderr' => $stderr];
        } finally {
            @unlink($tmpFile);
        }
    }

    /**
     * @param array<string, mixed> $post
     * @param array<int, array{name:string, tmp_name:string}> $files
     * @return array<string, mixed>
     */
    private function invokeBatchEndpoint(string $method, int $staffUserId, array $post, array $files): array {
        $postJson = var_export(json_encode($post, JSON_UNESCAPED_UNICODE), true);
        $filesPhp = [
            'name' => [],
            'type' => [],
            'tmp_name' => [],
            'error' => [],
            'size' => [],
        ];
        foreach ($files as $f) {
            $filesPhp['name'][] = $f['name'];
            $filesPhp['type'][] = 'application/pdf';
            $filesPhp['tmp_name'][] = $f['tmp_name'];
            $filesPhp['error'][] = UPLOAD_ERR_OK;
            $filesPhp['size'][] = is_file($f['tmp_name']) ? filesize($f['tmp_name']) : 0;
        }
        $filesExport = var_export($filesPhp, true);

        $res = $this->runWithUploadMock(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = json_decode({$postJson}, true);
\$_FILES = ['documents' => {$filesExport}];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\BatchSubmissionController();
\$controller->{$method}(new \\Core\\Request(), new \\Core\\Response());
PHP);

        $decoded = json_decode(trim($res['stdout']), true);
        if (!is_array($decoded)) {
            throw new RuntimeException(
                "Response BatchSubmissionController::{$method}() bukan JSON valid (exit {$res['exitCode']}): stdout={$res['stdout']} stderr={$res['stderr']}"
            );
        }
        return $decoded;
    }

    /**
     * @param array<string, mixed> $post
     * @param array<int, array{name:string, tmp_name:string}> $files
     * @return array<string, mixed>
     */
    private function invokeBatchValidate(int $staffUserId, array $post, array $files): array {
        return $this->invokeBatchEndpoint('validate', $staffUserId, $post, $files);
    }

    public function testBatchValidateUsesNumberedSignatureMarkersAndRejectsMissingOrLegacyPdf(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        // Staff TU Prodi TI (user_id = 1002, unit 2), mahasiswa TI: 4332301001 & 4332301101
        // Pejabat JTIK: lecturer id 1 (Kaprodi TI, user 3), lecturer id 2 (Kajur JTIK, user 4)
        $stmtType = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active, created_at, updated_at)
            VALUES (:name, :code, 'pejabat', 'prodi', 2, :req_num, 1, NOW(), NOW())
            RETURNING id
        ");
        $stmtType->execute([
            'name'    => "Surat Uji Batch Nomor {$suffix}",
            'code'    => "TST-I08-NUM-{$suffix}",
            'req_num' => 1,
        ]);
        $typeWithNumId = (int) $stmtType->fetchColumn();
        $this->cleanupTypeIds[] = $typeWithNumId;

        // Sisipkan template aktif yang MASIH memuat penanda lama {{ttd_kajur}} pada metadata
        // agar memastikan validasi batch tidak memaksa penanda jabatan lama ketika rute memakai {{ttd_1}}/{{ttd_2}}
        $stmtTpl = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, version, file_path, is_active, uploaded_by)
            VALUES (:dt_id, 2, :name, 1, 'storage/templates/template_surat_aktif.pdf', 1, 1002)
            RETURNING id
        ");
        $stmtTpl->execute(['dt_id' => $typeWithNumId, 'name' => "Template Legacy Meta {$suffix}"]);
        $tplId = (int) $stmtTpl->fetchColumn();
        $this->cleanupTemplateIds[] = $tplId;
        $this->db->prepare("
            INSERT INTO document_template_versions (template_id, version_string, version_number, file_path, is_active, uploaded_by, system_placeholders)
            VALUES (:tpl_id, '1.0', 1, 'storage/templates/template_surat_aktif.pdf', 1, 1002, :ph)
        ")->execute([
            'tpl_id' => $tplId,
            'ph'     => json_encode(['{{nomor_surat}}', '{{qr_verifikasi}}', '{{ttd_kajur}}']),
        ]);

        // 1. PDF lengkap dengan {{nomor_surat}}, {{qr_verifikasi}}, {{ttd_1}}, {{ttd_2}} harus LOLOS
        $pdfValid = $this->createMinimalPdfWithItems([
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 72, 'y' => 740],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);
        // 2. PDF hanya punya penanda lama {{ttd_kaprodi}} & {{ttd_kajur}} harus DITOLAK
        $pdfLegacyOnly = $this->createMinimalPdfWithItems([
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 72, 'y' => 740],
            ['text' => '{{ttd_kaprodi}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_kajur}}', 'x' => 360, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);
        // 3. PDF kurang {{ttd_2}} harus DITOLAK dengan missing_markers berisi {{ttd_2}}
        $pdfMissingTtd2 = $this->createMinimalPdfWithItems([
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 72, 'y' => 740],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);

        $routeTwoSigners = [
            ['position_id' => 1, 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}'],
            ['position_id' => 2, 'action_type' => 'sign', 'signature_marker' => '{{ttd_2}}'],
        ];

        $validResp = $this->invokeBatchValidate(1002, [
            'document_type_id' => (string) $typeWithNumId,
            'route_steps'      => json_encode($routeTwoSigners),
            'documents_data'   => json_encode([
                ['nim' => '4332301001', 'manual' => true],
            ]),
        ], [
            ['name' => '4332301001_Danar_Mahasiswa.pdf', 'tmp_name' => $pdfValid],
        ]);

        $this->assertSame(
            true,
            $validResp['success'] ?? null,
            'PDF ber-{{ttd_1}}/{{ttd_2}} + {{nomor_surat}} + {{qr_verifikasi}} harus lolos validasi batch. Response: ' . json_encode($validResp)
        );
        $expectedMarkers = (array) ($validResp['files'][0]['expected_markers'] ?? []);
        $this->assertTrue(
            in_array('{{ttd_1}}', $expectedMarkers, true)
            && in_array('{{ttd_2}}', $expectedMarkers, true)
            && in_array('{{nomor_surat}}', $expectedMarkers, true)
            && in_array('{{qr_verifikasi}}', $expectedMarkers, true)
            && !in_array('{{ttd_kajur}}', $expectedMarkers, true)
            && !in_array('{{ttd_kaprodi}}', $expectedMarkers, true),
            'expected_markers batch harus memakai {{ttd_1}} & {{ttd_2}} tanpa penanda jabatan lama. Dapat: ' . json_encode($expectedMarkers)
        );

        // Uji penolakan PDF penanda lama & PDF kurang {{ttd_2}} dalam satu batch
        $rejectResp = $this->invokeBatchValidate(1002, [
            'document_type_id' => (string) $typeWithNumId,
            'route_steps'      => json_encode($routeTwoSigners),
            'documents_data'   => json_encode([
                ['nim' => '4332301001', 'manual' => true],
                ['nim' => '4332301101', 'manual' => true],
            ]),
        ], [
            ['name' => '4332301001_Legacy.pdf', 'tmp_name' => $pdfLegacyOnly],
            ['name' => '4332301101_MissingTtd2.pdf', 'tmp_name' => $pdfMissingTtd2],
        ]);

        $this->assertSame(
            false,
            $rejectResp['success'] ?? null,
            'Batch berisi PDF penanda jabatan lama atau tanpa {{ttd_2}} harus ditolak.'
        );
        $this->assertSame(false, $rejectResp['files'][0]['success'] ?? null, 'PDF dengan {{ttd_kaprodi}}/{{ttd_kajur}} saja harus ditolak.');
        $this->assertTrue(
            in_array('{{ttd_1}}', (array) ($rejectResp['files'][0]['missing_markers'] ?? []), true)
            && in_array('{{ttd_2}}', (array) ($rejectResp['files'][0]['missing_markers'] ?? []), true),
            'missing_markers PDF legacy harus melaporkan {{ttd_1}} dan {{ttd_2}}. Dapat: ' . json_encode($rejectResp['files'][0]['missing_markers'] ?? [])
        );
        $this->assertSame(false, $rejectResp['files'][1]['success'] ?? null, 'PDF tanpa {{ttd_2}} harus ditolak.');
        $this->assertTrue(
            in_array('{{ttd_2}}', (array) ($rejectResp['files'][1]['missing_markers'] ?? []), true)
            && !in_array('{{ttd_1}}', (array) ($rejectResp['files'][1]['missing_markers'] ?? []), true),
            'missing_markers PDF kedua harus melaporkan {{ttd_2}} saja. Dapat: ' . json_encode($rejectResp['files'][1]['missing_markers'] ?? [])
        );

        // 4. Uji penolakan signature_marker non-bernomor pada payload route_steps
        $invalidSlotResp = $this->invokeBatchValidate(1002, [
            'document_type_id' => (string) $typeWithNumId,
            'route_steps'      => json_encode([
                ['position_id' => 2, 'action_type' => 'sign', 'signature_marker' => '{{ttd_kajur}}'],
            ]),
            'documents_data'   => json_encode([
                ['nim' => '4332301001', 'manual' => true],
            ]),
        ], [
            ['name' => '4332301001_Danar_Mahasiswa.pdf', 'tmp_name' => $pdfValid],
        ]);
        $this->assertSame(
            false,
            $invalidSlotResp['success'] ?? null,
            'Payload route_steps dengan signature_marker berbasis jabatan ({{ttd_kajur}}) harus ditolak.'
        );

        // 4b. Uji penolakan signature_marker bernomor ganda pada dua langkah Tanda Tangan
        $duplicateSlotResp = $this->invokeBatchValidate(1002, [
            'document_type_id' => (string) $typeWithNumId,
            'route_steps'      => json_encode([
                ['position_id' => 1, 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}'],
                ['position_id' => 2, 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}'],
            ]),
            'documents_data'   => json_encode([
                ['nim' => '4332301001', 'manual' => true],
            ]),
        ], [
            ['name' => '4332301001_Danar_Mahasiswa.pdf', 'tmp_name' => $pdfValid],
        ]);
        $this->assertSame(
            false,
            $duplicateSlotResp['success'] ?? null,
            'Payload route_steps dengan signature_marker ganda ({{ttd_1}} dipakai dua langkah) harus ditolak.'
        );

        // 5. Jenis dokumen tanpa nomor surat (requires_letter_number = 0): tidak mewajibkan {{nomor_surat}}, tetap wajib {{qr_verifikasi}} + {{ttd_1}}
        $stmtType->execute([
            'name'    => "Surat Uji Batch Non-Nomor {$suffix}",
            'code'    => "TST-I08-NONUM-{$suffix}",
            'req_num' => 0,
        ]);
        $typeNoNumId = (int) $stmtType->fetchColumn();
        $this->cleanupTypeIds[] = $typeNoNumId;

        $pdfNoNum = $this->createMinimalPdfWithItems([
            ['text' => '{{ttd_1}}', 'x' => 120, 'y' => 500],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);
        $noNumResp = $this->invokeBatchValidate(1002, [
            'document_type_id' => (string) $typeNoNumId,
            'route_steps'      => json_encode([
                ['position_id' => 1, 'action_type' => 'verify'],
                ['position_id' => 2, 'action_type' => 'sign'],
            ]),
            'documents_data'   => json_encode([
                ['nim' => '4332301001', 'manual' => true],
            ]),
        ], [
            ['name' => '4332301001_NonNomor.pdf', 'tmp_name' => $pdfNoNum],
        ]);
        $this->assertSame(
            true,
            $noNumResp['success'] ?? null,
            'PDF tanpa {{nomor_surat}} untuk jenis dokumen requires_letter_number=0 dengan {{ttd_1}} & {{qr_verifikasi}} harus lolos. Response: ' . json_encode($noNumResp)
        );
        $noNumExpected = (array) ($noNumResp['files'][0]['expected_markers'] ?? []);
        $this->assertTrue(
            in_array('{{ttd_1}}', $noNumExpected, true)
            && in_array('{{qr_verifikasi}}', $noNumExpected, true)
            && !in_array('{{nomor_surat}}', $noNumExpected, true),
            'expected_markers untuk requires_letter_number=0 harus berisi {{qr_verifikasi}} & {{ttd_1}} tanpa {{nomor_surat}}. Dapat: ' . json_encode($noNumExpected)
        );
    }

    /**
     * @param array<string, mixed> $post
     * @param array<int, array{name:string, tmp_name:string}> $files
     * @return array<string, mixed>
     */
    private function invokeBatchUpload(int $staffUserId, array $post, array $files): array {
        return $this->invokeBatchEndpoint('upload', $staffUserId, $post, $files);
    }

    public function testBatchUploadPersistsSignatureMarkersAndSupportsBulkAndSingleSigning(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $stmtType = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active, created_at, updated_at)
            VALUES (:name, :code, 'pejabat', 'prodi', 2, 1, 1, NOW(), NOW())
            RETURNING id
        ");
        $stmtType->execute([
            'name' => "Surat Uji Batch Sign {$suffix}",
            'code' => "TST-I08-SGN-{$suffix}",
        ]);
        $typeId = (int) $stmtType->fetchColumn();
        $this->cleanupTypeIds[] = $typeId;

        // Cari 1 verifikator aktif di JTIK (selain user 3 & 4) serta pastikan lecturer id untuk user 3 & 4
        $lecturers = $this->db->query("
            SELECT l.id, l.user_id
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            WHERE u.is_active = 1 AND l.user_id IN (3, 4, 6)
        ")->fetchAll(PDO::FETCH_KEY_PAIR);
        $lecturerByUser = array_flip($lecturers);
        $this->assertTrue(
            isset($lecturerByUser[3], $lecturerByUser[4], $lecturerByUser[6]),
            'Dosen uji user_id 3, 4, dan 6 harus aktif pada tabel lecturers.'
        );
        $verifierPosId = (int) $lecturerByUser[6];
        $signer1PosId  = (int) $lecturerByUser[3];
        $signer2PosId  = (int) $lecturerByUser[4];

        $pdf1 = $this->createMinimalPdfWithItems([
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 72, 'y' => 740],
            ['text' => '{{ttd_1}}', 'x' => 90, 'y' => 480],
            ['text' => '{{ttd_2}}', 'x' => 350, 'y' => 480],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 160],
        ]);
        $pdf2 = $this->createMinimalPdfWithItems([
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 72, 'y' => 740],
            ['text' => '{{ttd_1}}', 'x' => 90, 'y' => 480],
            ['text' => '{{ttd_2}}', 'x' => 350, 'y' => 480],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 160],
        ]);

        $routeSteps = [
            ['position_id' => $verifierPosId, 'action_type' => 'verify'],
            ['position_id' => $signer1PosId,  'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}'],
            ['position_id' => $signer2PosId,  'action_type' => 'sign', 'signature_marker' => '{{ttd_2}}'],
        ];

        $uploadResp = $this->invokeBatchUpload(1002, [
            'document_type_id' => (string) $typeId,
            'route_steps'      => json_encode($routeSteps),
            'documents_data'   => json_encode([
                ['nim' => '4332301001', 'manual' => true],
                ['nim' => '4332301101', 'manual' => true],
            ]),
        ], [
            ['name' => '4332301001_Batch1.pdf', 'tmp_name' => $pdf1],
            ['name' => '4332301101_Batch2.pdf', 'tmp_name' => $pdf2],
        ]);

        $this->assertSame(
            true,
            $uploadResp['success'] ?? null,
            'Upload batch ber-{{ttd_1}}/{{ttd_2}} harus berhasil. Response: ' . json_encode($uploadResp)
        );

        // Ambil 2 dokumen yang baru dibuat untuk document_type_id ini
        $stmtDocs = $this->db->prepare('SELECT id, status, current_step, file_path FROM documents WHERE document_type_id = ? ORDER BY id ASC');
        $stmtDocs->execute([$typeId]);
        $docs = $stmtDocs->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame(2, count($docs), 'Batch harus menyimpan tepat 2 dokumen ke PostgreSQL.');

        $docIds = [];
        foreach ($docs as $doc) {
            $docId = (int) $doc['id'];
            $docIds[] = $docId;
            $this->cleanupDocIds[] = $docId;
            if (!empty($doc['file_path'])) {
                $this->cleanupFiles[] = BASE_PATH . '/public/' . ltrim((string) $doc['file_path'], '/');
                $this->cleanupFiles[] = BASE_PATH . '/' . ltrim((string) $doc['file_path'], '/');
            }

            $this->assertSame('in_verification', (string) $doc['status'], "Dokumen #{$docId} harus berstatus in_verification.");
            $this->assertSame(1, (int) $doc['current_step'], "Dokumen #{$docId} harus berada pada current_step 1.");

            $stmtSteps = $this->db->prepare('
                SELECT step_order, approver_user_id, action_type, signature_marker
                FROM document_approval_steps
                WHERE document_id = ?
                ORDER BY step_order ASC
            ');
            $stmtSteps->execute([$docId]);
            $steps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC);
            $this->assertSame(3, count($steps), "Dokumen #{$docId} harus memiliki 3 baris document_approval_steps.");

            $this->assertSame('verify', (string) $steps[0]['action_type'], 'Langkah 1 harus verify.');
            $this->assertSame(null, $steps[0]['signature_marker'], 'Langkah verify wajib menyimpan signature_marker = NULL.');

            $this->assertSame('sign', (string) $steps[1]['action_type'], 'Langkah 2 harus sign.');
            $this->assertSame('{{ttd_1}}', $steps[1]['signature_marker'], 'Langkah sign pertama wajib menyimpan signature_marker = {{ttd_1}}.');

            $this->assertSame('sign', (string) $steps[2]['action_type'], 'Langkah 3 harus sign.');
            $this->assertSame('{{ttd_2}}', $steps[2]['signature_marker'], 'Langkah sign kedua wajib menyimpan signature_marker = {{ttd_2}}.');
        }

        // Langkah 1: Verifikator (user 6) menyetujui kedua dokumen
        foreach ($docIds as $docId) {
            \App\Services\DocumentWorkflow::approveStep($docId, 1, 6, 'Disetujui pada uji batch Issue 08');
        }

        // Langkah 2: Penandatangan 1 (user 3) menandatangani massal (bulk sign) kedua dokumen pada slot {{ttd_1}}
        $bulkRes = $this->runWithUploadMock(sprintf(<<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'action'       => 'sign',
    'pin'          => '123456',
    'document_ids' => [%d, %d],
];
\App\Helpers\Session::set('user_id', 3);
\App\Helpers\Session::set('role', 'dosen');
$controller = new \App\Controllers\Dosen\ActionController();
$controller->submitMassAction(new \Core\Request(), new \Core\Response());
PHP, $docIds[0], $docIds[1]));

        $bulkJson = json_decode(trim($bulkRes['stdout']), true);
        $this->assertTrue(
            is_array($bulkJson) && !empty($bulkJson['ok']) && count($bulkJson['success_ids'] ?? []) === 2,
            'Bulk sign tahap {{ttd_1}} pada dokumen hasil batch harus berhasil untuk 2 dokumen. Output: ' . $bulkRes['stdout'] . ' ' . $bulkRes['stderr']
        );

        // Langkah 3: Penandatangan 2 (user 4) menandatangani satuan setiap dokumen pada slot {{ttd_2}}
        foreach ($docIds as $docId) {
            \App\Services\DocumentWorkflow::signStep($docId, 3, 4, 'password123', hash('sha256', 'batch-test-' . $docId), [
                'decision_note' => 'Disahkan pada slot {{ttd_2}}',
            ]);
            $finalDoc = $this->db->prepare('SELECT status, letter_number, file_path FROM documents WHERE id = ?');
            $finalDoc->execute([$docId]);
            $row = $finalDoc->fetch(PDO::FETCH_ASSOC);
            $this->assertSame('signed', (string) ($row['status'] ?? ''), "Dokumen batch #{$docId} harus berstatus signed setelah seluruh slot disahkan.");
            $this->assertTrue(trim((string) ($row['letter_number'] ?? '')) !== '', "Dokumen batch #{$docId} harus memiliki letter_number resmi.");

            $finalRel = ltrim((string) ($row['file_path'] ?? ''), '/');
            $finalAbs = is_file(BASE_PATH . '/public/' . $finalRel)
                ? BASE_PATH . '/public/' . $finalRel
                : BASE_PATH . '/' . $finalRel;
            $this->cleanupFiles[] = $finalAbs;
            $this->assertTrue(is_file($finalAbs) && filesize($finalAbs) > 0, "Berkas PDF tersahkan untuk dokumen #{$docId} harus ada.");

            // Pastikan tidak ada marker {{ttd_1}} atau {{ttd_2}} yang tersisa terbuka tanpa tertutup di PDF final
            $scanAfter = \App\Helpers\PdfSigner::scanMarkers($finalAbs);
            $this->assertSame('success', (string) ($scanAfter['status'] ?? ''), 'Pemindaian PDF final hasil batch harus sukses.');
            $visibleRemaining = [];
            foreach ((array) ($scanAfter['markers'] ?? []) as $key => $meta) {
                if (in_array($key, ['ttd_1', 'ttd_2'], true) && empty($meta['covered'])) {
                    $visibleRemaining[] = $key;
                }
            }
            $this->assertSame(
                [],
                $visibleRemaining,
                "Seluruh slot {{ttd_1}} dan {{ttd_2}} pada PDF final dokumen #{$docId} harus sudah tertimpa tanda tangan."
            );
        }
    }

    public function testBatchViewSerializesSignatureMarkerAndDisplaysSlotWithoutBreakingDropdownLayout(): void {
        $res = $this->runWithUploadMock(<<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'GET';
\App\Helpers\Session::set('user_id', 1002);
\App\Helpers\Session::set('role', 'staff_tu');
$controller = new \App\Controllers\Staff\BatchSubmissionController();
ob_start();
$controller->index(new \Core\Request(), new \Core\Response());
echo ob_get_clean();
PHP);

        $this->assertSame(0, $res['exitCode'], 'BatchSubmissionController::index() harus exit 0: ' . $res['stderr']);
        $html = $res['stdout'];

        // 1. DEFAULT_ROUTES_BY_TYPE menyertakan signature_marker bernomor pada langkah Tanda Tangan
        if (!preg_match('/const\s+DEFAULT_ROUTES_BY_TYPE\s*=\s*(.+?);\s*\r?\n/s', $html, $m)) {
            throw new RuntimeException('Konstanta DEFAULT_ROUTES_BY_TYPE tidak ditemukan pada view Pengajuan Massal.');
        }
        $defaultRoutes = json_decode(trim($m[1]), true);
        $this->assertTrue(is_array($defaultRoutes) && $defaultRoutes !== [], 'DEFAULT_ROUTES_BY_TYPE harus berupa array non-kosong.');
        $foundSignMarker = false;
        foreach ($defaultRoutes as $steps) {
            if (!is_array($steps)) {
                continue;
            }
            foreach ($steps as $step) {
                if (($step['action_type'] ?? '') === 'sign') {
                    $marker = (string) ($step['signature_marker'] ?? '');
                    $this->assertTrue(
                        preg_match(\App\Models\DocumentType::NUMBERED_TTD_PATTERN, $marker) === 1,
                        'Setiap langkah sign pada DEFAULT_ROUTES_BY_TYPE harus memiliki signature_marker bernomor. Dapat: ' . json_encode($step)
                    );
                    $foundSignMarker = true;
                }
            }
        }
        $this->assertTrue($foundSignMarker, 'Minimal satu rute default pada Pengajuan Massal harus memiliki langkah sign ber-signature_marker.');

        // 2. createBatchFormData() menyertakan signature_marker pada serialisasi hiddenRouteSteps
        if (!preg_match('/function\s+createBatchFormData\s*\([^)]*\)\s*\{(.*?)\n\}/s', $html, $formDataFn)) {
            throw new RuntimeException('Fungsi JS createBatchFormData() tidak ditemukan.');
        }
        $this->assertTrue(
            str_contains($formDataFn[1], 'signature_marker'),
            'createBatchFormData() harus menyertakan signature_marker dalam serialisasi route_steps.'
        );

        // 3. handleDocTypeChange() membaca step.signature_marker dan sinkronisasi slot {{ttd_N}} tersedia
        $this->assertTrue(
            str_contains($html, 'function syncStepSignatureMarkers()') && str_contains($html, '{{ttd_'),
            'View Pengajuan Massal harus memiliki helper syncStepSignatureMarkers() untuk slot bernomor {{ttd_N}}.'
        );

        // 4. renderWorkflowSteps() menampilkan badge signatureMarker tanpa merusak dropdown pejabat (.batch-step-position-select)
        if (!preg_match('/function\s+renderWorkflowSteps\s*\(\s*\)\s*\{(.*?)\n\}/s', $html, $renderFn)) {
            throw new RuntimeException('Fungsi JS renderWorkflowSteps() tidak ditemukan.');
        }
        $this->assertTrue(
            str_contains($renderFn[1], 'signatureMarker') && str_contains($renderFn[1], 'batch-step-marker-tag'),
            'renderWorkflowSteps() harus menampilkan badge penanda signatureMarker (.batch-step-marker-tag) pada langkah Tanda Tangan.'
        );
        $this->assertTrue(
            str_contains($renderFn[1], 'batch-step-position-select') && !str_contains($renderFn[1], 'position.short_role'),
            'renderWorkflowSteps() harus mempertahankan dropdown pejabat (.batch-step-position-select) tanpa position.short_role.'
        );

        // 5. renderTimelinePreview() juga menampilkan slot penanda untuk langkah Tanda Tangan
        if (!preg_match('/function\s+renderTimelinePreview\s*\(\s*\)\s*\{(.*?)\n\}/s', $html, $timelineFn)) {
            throw new RuntimeException('Fungsi JS renderTimelinePreview() tidak ditemukan.');
        }
        $this->assertTrue(
            str_contains($timelineFn[1], 'signatureMarker'),
            'renderTimelinePreview() harus menampilkan informasi slot signatureMarker pada langkah Tanda Tangan.'
        );
    }
}
