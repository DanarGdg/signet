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
 * Ticket 04: Penyelarasan Modal Tambah Langkah Jabatan Struktural dan Pilih Dosen
 * pada Pengajuan Massal Staff TU (/staff/batch).
 */
class StaffBatchSubmissionModalAndRouteTest {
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
            'testIndexRendersTwoStageModalStructuredConfigParentJurusanScopeAndExcludesSysLainnya',
            'testValidateSupportsTwoStageMultiDosenAndRejectsDuplicatesKosongAndOutOfScope',
            'testBatchUploadEndToEndWithStructuralAndMultiDosenPersistsValidStepsForAllStudents',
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

    private function renderBatchIndexHtml(int $staffUserId): string {
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\BatchSubmissionController();
ob_start();
\$controller->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t04_batch_idx_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "BatchSubmissionController::index gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }
        return $res['stdout'];
    }

    /**
     * @return array<int, array{value:string, label:string}>
     */
    private function extractSelectOptions(string $html, string $selectId): array {
        $pattern = '/<select[^>]*id="' . preg_quote($selectId, '/') . '"[^>]*>(.*?)<\/select>/si';
        if (!preg_match($pattern, $html, $selectMatch)) {
            throw new RuntimeException("Dropdown #{$selectId} tidak ditemukan pada HTML Pengajuan Massal.");
        }

        $options = [];
        if (preg_match_all('/<option\s+value="([^"]*)"[^>]*>(.*?)<\/option>/si', $selectMatch[1], $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $options[] = [
                    'value' => trim($m[1]),
                    'label' => trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                ];
            }
        }
        return $options;
    }

    /**
     * @return array<mixed>
     */
    private function extractJsConstJson(string $html, string $constName): array {
        $pattern = '/const\s+' . preg_quote($constName, '/') . '\s*=\s*(.+?);\s*\r?\n/s';
        if (!preg_match($pattern, $html, $m)) {
            throw new RuntimeException("Konstanta JS {$constName} tidak ditemukan pada HTML Pengajuan Massal.");
        }
        $decoded = json_decode(trim($m[1]), true);
        if (!is_array($decoded)) {
            throw new RuntimeException("JSON pada {$constName} tidak valid: " . substr($m[1], 0, 200));
        }
        return $decoded;
    }

    public function testIndexRendersTwoStageModalStructuredConfigParentJurusanScopeAndExcludesSysLainnya(): void {
        $prodiHtml   = $this->renderBatchIndexHtml(1002); // Staff TU Prodi TI (JTIK)
        $jurusanHtml = $this->renderBatchIndexHtml(1001); // Staff TU Jurusan JTIK

        // 1. Elemen modal 2-tahap wajib hadir
        $this->assertTrue(str_contains($prodiHtml, 'id="modalPositionSelect"'), 'Modal harus memuat dropdown #modalPositionSelect.');
        $this->assertTrue(str_contains($prodiHtml, 'id="modalPositionHolder"'), 'Modal harus memuat pratinjau pejabat aktif #modalPositionHolder.');
        $this->assertTrue(str_contains($prodiHtml, 'id="modalDosenField"'), 'Modal harus memuat blok kondisional #modalDosenField.');
        $this->assertTrue(str_contains($prodiHtml, 'id="modalDosenSelect"'), 'Modal harus memuat dropdown #modalDosenSelect.');
        $this->assertTrue(str_contains($prodiHtml, 'Pilih Dosen'), 'Modal harus menampilkan label Pilih Dosen.');

        // 2. Opsi #modalPositionSelect hanya Jabatan Struktural aktif jurusan induk + 1 opsi Dosen
        $modalOpts = $this->extractSelectOptions($prodiHtml, 'modalPositionSelect');
        $dosenOpts = array_values(array_filter($modalOpts, static fn (array $o): bool => $o['value'] === '__dosen__'));
        $this->assertSame(1, count($dosenOpts), 'Dropdown Jabatan modal harus memuat tepat satu opsi __dosen__.');
        $this->assertSame('Dosen', $dosenOpts[0]['label'], 'Label opsi __dosen__ harus persis "Dosen".');

        foreach ($modalOpts as $opt) {
            if ($opt['value'] === '__dosen__') {
                continue;
            }
            $this->assertTrue(
                !str_contains($opt['label'], 'Dosen Jurusan') && !str_contains($opt['label'], 'Dosen Penguji'),
                'Dropdown Jabatan modal tidak boleh memuat baris teks jabatan dosen mentah: ' . $opt['label']
            );
            $this->assertTrue(
                !str_contains($opt['label'], 'Teknik Mesin'),
                'Dropdown Jabatan modal JTIK tidak boleh memuat jabatan struktural jurusan lain (JTM): ' . $opt['label']
            );
        }

        // 3. STRUCTURAL_POSITIONS & AVAILABLE_LECTURERS setara antara Staff TU Prodi TI & Jurusan JTIK
        $structProdi   = $this->extractJsConstJson($prodiHtml, 'STRUCTURAL_POSITIONS');
        $structJurusan = $this->extractJsConstJson($jurusanHtml, 'STRUCTURAL_POSITIONS');
        $lecProdi      = $this->extractJsConstJson($prodiHtml, 'AVAILABLE_LECTURERS');
        $lecJurusan    = $this->extractJsConstJson($jurusanHtml, 'AVAILABLE_LECTURERS');

        $this->assertTrue(count($structProdi) >= 2, 'STRUCTURAL_POSITIONS JTIK harus memuat Kajur dan Kaprodi.');
        $this->assertSame(
            array_column($structProdi, 'structural_position_id'),
            array_column($structJurusan, 'structural_position_id'),
            'STRUCTURAL_POSITIONS harus identik antara Staff TU Prodi TI dan Staff TU Jurusan JTIK.'
        );
        $this->assertSame(
            array_column($lecProdi, 'user_id'),
            array_column($lecJurusan, 'user_id'),
            'AVAILABLE_LECTURERS harus identik antara Staff TU Prodi TI dan Staff TU Jurusan JTIK.'
        );
        $this->assertTrue(count($lecProdi) >= 3, 'AVAILABLE_LECTURERS JTIK harus memuat dosen aktif dalam jurusan induk.');

        // 4. DEFAULT_ROUTES_BY_TYPE diperkaya structural_position_id & approver_user_id
        $defaultRoutes = $this->extractJsConstJson($prodiHtml, 'DEFAULT_ROUTES_BY_TYPE');
        $foundEnriched = false;
        foreach ($defaultRoutes as $steps) {
            foreach ((array) $steps as $step) {
                if (!empty($step['structural_position_id']) && !empty($step['approver_user_id'])) {
                    $foundEnriched = true;
                    break 2;
                }
            }
        }
        $this->assertTrue($foundEnriched, 'DEFAULT_ROUTES_BY_TYPE harus diperkaya dengan structural_position_id dan approver_user_id.');

        // 5. SYS-LAINNYA tetap dikecualikan dari dropdown #docTypeSelect pada Pengajuan Massal
        $docTypeOpts = $this->extractSelectOptions($prodiHtml, 'docTypeSelect');
        foreach ($docTypeOpts as $opt) {
            $this->assertTrue(
                !str_contains(strtolower($opt['label']), 'bebas template') && !str_contains(strtolower($opt['label']), 'lainnya'),
                'Pengajuan Massal harus tetap mengecualikan SYS-LAINNYA, ditemukan: ' . $opt['label']
            );
        }
    }

    /**
     * @param array<string, mixed> $postBody
     * @return array<string, mixed>
     */
    private function runBatchValidate(int $staffUserId, array $postBody): array {
        $postExport = var_export($postBody, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = {$postExport};
\$_FILES = [];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\BatchSubmissionController();
ob_start();
\$controller->validate(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t04_batch_val_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "BatchSubmissionController::validate gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }
        $decoded = json_decode(trim($res['stdout']), true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Respons JSON validate() tidak valid: {$res['stdout']}");
        }
        return $decoded;
    }

    private function findDocumentTypeIdByCode(string $code): int {
        $stmt = $this->db->prepare('SELECT id FROM document_types WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Jenis Dokumen dengan kode '{$code}' tidak ditemukan.");
        }
        return (int) $id;
    }

    public function testValidateSupportsTwoStageMultiDosenAndRejectsDuplicatesKosongAndOutOfScope(): void {
        $ctxProdi = $this->model->staffContext(1002); // Staff TU Prodi TI (JTIK)
        $this->assertTrue($ctxProdi !== null, 'Konteks Staff TU Prodi TI harus tersedia.');
        $magangTiId = $this->findDocumentTypeIdByCode('SP-MAGANG-TI');

        $structList = $this->model->structuralPositionsFor($ctxProdi['jurusan_unit_ids']);
        $lecturers  = $this->model->availableLecturersFor($ctxProdi['jurusan_unit_ids']);

        $kajur = null;
        $kaprodiTi = null;
        foreach ($structList as $sp) {
            $roleKey = DocumentType::classifyStructuralRole((string) $sp['name']);
            if ($roleKey === 'kajur' && $kajur === null) {
                $kajur = $sp;
            }
            if ($roleKey === 'kaprodi' && (int) $sp['academic_unit_id'] === 2 && $kaprodiTi === null) {
                $kaprodiTi = $sp;
            }
        }
        $this->assertTrue($kajur !== null && $kaprodiTi !== null, 'Kajur JTIK dan Kaprodi TI harus tersedia.');

        // Ambil 2 dosen berbeda dari cakupan JTIK yang bukan Kajur dan bukan Kaprodi TI
        $distinctDosen = array_values(array_filter(
            $lecturers,
            static fn (array $l): bool =>
                (int) $l['user_id'] !== (int) $kajur['holder_user_id']
                && (int) $l['user_id'] !== (int) $kaprodiTi['holder_user_id']
        ));
        $this->assertTrue(count($distinctDosen) >= 2, 'Harus ada minimal 2 dosen berbeda selain Kajur & Kaprodi TI.');
        $dosenA = $distinctDosen[0];
        $dosenB = $distinctDosen[1];

        // 1. Kombinasi Jabatan Struktural + 2 Dosen berbeda harus lolos validasi alur (lanjut ke cek berkas PDF)
        $validMultiDosen = $this->runBatchValidate(1002, [
            'document_type_id' => (string) $magangTiId,
            'route_steps'      => json_encode([
                [
                    'structural_position_id' => (int) $kaprodiTi['structural_position_id'],
                    'lecturer_id'            => (int) $kaprodiTi['position_id'],
                    'approver_user_id'       => (int) $kaprodiTi['holder_user_id'],
                    'position_id'            => (int) $kaprodiTi['position_id'],
                    'role_label'             => (string) $kaprodiTi['short_role'],
                    'action_type'            => 'verify',
                ],
                [
                    'structural_position_id' => null,
                    'lecturer_id'            => (int) $dosenA['id'],
                    'approver_user_id'       => (int) $dosenA['user_id'],
                    'position_id'            => (int) $dosenA['id'],
                    'role_label'             => 'Dosen',
                    'action_type'            => 'sign',
                    'signature_marker'       => '{{ttd_1}}',
                ],
                [
                    'structural_position_id' => null,
                    'lecturer_id'            => (int) $dosenB['id'],
                    'approver_user_id'       => (int) $dosenB['user_id'],
                    'position_id'            => (int) $dosenB['id'],
                    'role_label'             => 'Dosen',
                    'action_type'            => 'sign',
                    'signature_marker'       => '{{ttd_2}}',
                ],
            ]),
            'documents_data' => '[]',
        ]);
        $this->assertTrue(
            str_contains((string) ($validMultiDosen['message'] ?? ''), 'berkas PDF'),
            'Alur Jabatan Struktural + multi-Dosen berbeda harus lolos validasi rute dan lanjut ke tahap berkas PDF, didapat: ' . json_encode($validMultiDosen)
        );

        // 2. Duplikasi personil lintas peran: Kajur (struktural) + personil yang sama dipilih lagi via Dosen harus ditolak
        $crossRoleDup = $this->runBatchValidate(1002, [
            'document_type_id' => (string) $magangTiId,
            'route_steps'      => json_encode([
                [
                    'structural_position_id' => (int) $kajur['structural_position_id'],
                    'lecturer_id'            => (int) $kajur['position_id'],
                    'approver_user_id'       => (int) $kajur['holder_user_id'],
                    'position_id'            => (int) $kajur['position_id'],
                    'role_label'             => (string) $kajur['short_role'],
                    'action_type'            => 'verify',
                ],
                [
                    'structural_position_id' => null,
                    'lecturer_id'            => (int) $kajur['position_id'],
                    'approver_user_id'       => (int) $kajur['holder_user_id'],
                    'position_id'            => (int) $kajur['position_id'],
                    'role_label'             => 'Dosen',
                    'action_type'            => 'sign',
                    'signature_marker'       => '{{ttd_1}}',
                ],
            ]),
            'documents_data' => '[]',
        ]);
        $this->assertSame(false, $crossRoleDup['success'] ?? null, 'Duplikasi personil lintas Jabatan Struktural + Dosen harus ditolak.');
        $this->assertTrue(
            str_contains(strtolower((string) ($crossRoleDup['message'] ?? '')), 'personil')
                || str_contains(strtolower((string) ($crossRoleDup['message'] ?? '')), 'lebih dari sekali'),
            'Pesan error duplikasi personil lintas peran harus jelas, didapat: ' . json_encode($crossRoleDup)
        );

        // 3. Duplikasi Dosen yang sama dua kali harus ditolak
        $sameDosenDup = $this->runBatchValidate(1002, [
            'document_type_id' => (string) $magangTiId,
            'route_steps'      => json_encode([
                [
                    'structural_position_id' => null,
                    'lecturer_id'            => (int) $dosenA['id'],
                    'approver_user_id'       => (int) $dosenA['user_id'],
                    'position_id'            => (int) $dosenA['id'],
                    'role_label'             => 'Dosen',
                    'action_type'            => 'verify',
                ],
                [
                    'structural_position_id' => null,
                    'lecturer_id'            => (int) $dosenA['id'],
                    'approver_user_id'       => (int) $dosenA['user_id'],
                    'position_id'            => (int) $dosenA['id'],
                    'role_label'             => 'Dosen',
                    'action_type'            => 'sign',
                    'signature_marker'       => '{{ttd_1}}',
                ],
            ]),
            'documents_data' => '[]',
        ]);
        $this->assertSame(false, $sameDosenDup['success'] ?? null, 'Duplikasi Dosen yang sama dua kali harus ditolak.');
        $this->assertTrue(
            str_contains(strtolower((string) ($sameDosenDup['message'] ?? '')), 'personil')
                || str_contains(strtolower((string) ($sameDosenDup['message'] ?? '')), 'lebih dari sekali'),
            'Pesan error duplikasi Dosen harus jelas, didapat: ' . json_encode($sameDosenDup)
        );

        // 4. Duplikasi Jabatan Struktural yang sama harus ditolak
        $dupStruct = $this->runBatchValidate(1002, [
            'document_type_id' => (string) $magangTiId,
            'route_steps'      => json_encode([
                [
                    'structural_position_id' => (int) $kajur['structural_position_id'],
                    'lecturer_id'            => (int) $kajur['position_id'],
                    'approver_user_id'       => (int) $kajur['holder_user_id'],
                    'position_id'            => (int) $kajur['position_id'],
                    'role_label'             => (string) $kajur['short_role'],
                    'action_type'            => 'verify',
                ],
                [
                    'structural_position_id' => (int) $kajur['structural_position_id'],
                    'lecturer_id'            => (int) $kajur['position_id'],
                    'approver_user_id'       => (int) $kajur['holder_user_id'],
                    'position_id'            => (int) $kajur['position_id'],
                    'role_label'             => (string) $kajur['short_role'],
                    'action_type'            => 'sign',
                ],
            ]),
            'documents_data' => '[]',
        ]);
        $this->assertSame(false, $dupStruct['success'] ?? null, 'Duplikasi Jabatan Struktural harus ditolak.');
        $this->assertTrue(
            str_contains(strtolower((string) ($dupStruct['message'] ?? '')), 'jabatan struktural'),
            'Pesan error duplikasi Jabatan Struktural harus jelas, didapat: ' . json_encode($dupStruct)
        );

        // 5. Dosen luar jurusan (JTM tanpa afiliasi) harus ditolak
        $outsider = $this->db->query("
            SELECT l.id, l.user_id
              FROM lecturers l
              JOIN users u ON u.id = l.user_id
             WHERE u.role = 'dosen' AND u.is_active = 1
               AND l.academic_unit_id NOT IN (1, 2, 3, 4, 5, 6)
               AND NOT EXISTS (
                   SELECT 1 FROM lecturer_affiliations la
                    WHERE la.lecturer_id = l.id AND la.academic_unit_id IN (1, 2, 3, 4, 5, 6)
               )
             ORDER BY l.id ASC
             LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($outsider), 'Fixture dosen luar jurusan harus tersedia.');

        $outOfScopeDosen = $this->runBatchValidate(1002, [
            'document_type_id' => (string) $magangTiId,
            'route_steps'      => json_encode([
                [
                    'structural_position_id' => null,
                    'lecturer_id'            => (int) $outsider['id'],
                    'approver_user_id'       => (int) $outsider['user_id'],
                    'position_id'            => (int) $outsider['id'],
                    'role_label'             => 'Dosen',
                    'action_type'            => 'sign',
                    'signature_marker'       => '{{ttd_1}}',
                ],
            ]),
            'documents_data' => '[]',
        ]);
        $this->assertSame(false, $outOfScopeDosen['success'] ?? null, 'Dosen luar jurusan tanpa afiliasi harus ditolak.');

        // 6. Dua jabatan Kaprodi berbeda prodi (structural_position_id & approver_user_id berbeda) harus lolos validasi alur
        $kaprodiList = array_values(array_filter(
            $structList,
            static fn (array $sp): bool => DocumentType::classifyStructuralRole((string) ($sp['name'] ?? '')) === 'kaprodi'
        ));
        $kaprodiOther = null;
        foreach ($kaprodiList as $sp) {
            if ((int) $sp['structural_position_id'] !== (int) $kaprodiTi['structural_position_id']
                && (int) $sp['holder_user_id'] !== (int) $kaprodiTi['holder_user_id']) {
                $kaprodiOther = $sp;
                break;
            }
        }
        $this->assertTrue($kaprodiOther !== null, 'Harus ada minimal 2 posisi Kaprodi berbeda dalam cakupan JTIK.');

        $twoDistinctKaprodi = $this->runBatchValidate(1002, [
            'document_type_id' => (string) $magangTiId,
            'route_steps'      => json_encode([
                [
                    'structural_position_id' => (int) $kaprodiTi['structural_position_id'],
                    'lecturer_id'            => (int) $kaprodiTi['position_id'],
                    'approver_user_id'       => (int) $kaprodiTi['holder_user_id'],
                    'position_id'            => (int) $kaprodiTi['position_id'],
                    'role_label'             => (string) $kaprodiTi['short_role'],
                    'action_type'            => 'verify',
                ],
                [
                    'structural_position_id' => (int) $kaprodiOther['structural_position_id'],
                    'lecturer_id'            => (int) $kaprodiOther['position_id'],
                    'approver_user_id'       => (int) $kaprodiOther['holder_user_id'],
                    'position_id'            => (int) $kaprodiOther['position_id'],
                    'role_label'             => (string) $kaprodiOther['short_role'],
                    'action_type'            => 'sign',
                    'signature_marker'       => '{{ttd_1}}',
                ],
            ]),
            'documents_data' => '[]',
        ]);
        $this->assertTrue(
            str_contains((string) ($twoDistinctKaprodi['message'] ?? ''), 'berkas PDF'),
            'Dua jabatan Kaprodi berbeda (structural_position_id & approver_user_id berbeda) harus lolos validasi rute dan lanjut ke cek berkas PDF, didapat: ' . json_encode($twoDistinctKaprodi)
        );
    }

    /**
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

        $path = sys_get_temp_dir() . '/t04_batch_' . bin2hex(random_bytes(6)) . '.pdf';
        file_put_contents($path, $pdf);
        $this->cleanupFiles[] = $path;
        return $path;
    }

    /**
     * @param array<string, mixed> $post
     * @param array<int, array{name:string, tmp_name:string}> $files
     * @return array<string, mixed>
     */
    private function invokeBatchUpload(int $staffUserId, array $post, array $files): array {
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
    \$_SERVER['REQUEST_METHOD'] = 'POST';
    \$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    \$_POST = json_decode({$postJson}, true);
    \$_FILES = ['documents' => {$filesExport}];
    \\App\\Helpers\\Session::set('user_id', {$staffUserId});
    \\App\\Helpers\\Session::set('role', 'staff_tu');
    \$controller = new \\App\\Controllers\\Staff\\BatchSubmissionController();
    \$controller->upload(new \\Core\\Request(), new \\Core\\Response());
}
PHP;
        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_t04_up_' . bin2hex(random_bytes(6)) . '.php';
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
            if ($code !== 0 || !is_array($decoded)) {
                throw new RuntimeException("Batch upload gagal (exit {$code}): stdout={$stdout} stderr={$stderr}");
            }
            return $decoded;
        } finally {
            @unlink($tmpFile);
        }
    }

    public function testBatchUploadEndToEndWithStructuralAndMultiDosenPersistsValidStepsForAllStudents(): void {
        $ctxProdi = $this->model->staffContext(1002); // Staff TU Prodi TI (unit 2)
        $this->assertTrue($ctxProdi !== null, 'Konteks Staff TU Prodi TI harus tersedia.');
        $magangTiId = $this->findDocumentTypeIdByCode('SP-MAGANG-TI');

        $students = $this->db->query("
            SELECT s.nim, s.name, s.user_id
              FROM students s
              JOIN users u ON u.id = s.user_id
             WHERE s.academic_unit_id = 2 AND u.is_active = 1
             ORDER BY s.id ASC
             LIMIT 2
        ")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertTrue(count($students) === 2, 'Harus ada minimal 2 mahasiswa aktif Prodi TI.');

        $structList = $this->model->structuralPositionsFor($ctxProdi['jurusan_unit_ids']);
        $lecturers  = $this->model->availableLecturersFor($ctxProdi['jurusan_unit_ids']);

        $kaprodiTi = null;
        $kajur = null;
        foreach ($structList as $sp) {
            $roleKey = DocumentType::classifyStructuralRole((string) $sp['name']);
            if ($roleKey === 'kaprodi' && (int) $sp['academic_unit_id'] === 2 && $kaprodiTi === null) {
                $kaprodiTi = $sp;
            }
            if ($roleKey === 'kajur' && $kajur === null) {
                $kajur = $sp;
            }
        }
        $this->assertTrue($kaprodiTi !== null && $kajur !== null, 'Kaprodi TI dan Kajur JTIK harus tersedia.');

        // Dosen A: dosen non-struktural; Dosen B: pejabat struktural (Kajur) yang dipilih eksplisit sebagai Dosen
        $nonStructDosen = array_values(array_filter(
            $lecturers,
            static fn (array $l): bool =>
                (int) $l['user_id'] !== (int) $kaprodiTi['holder_user_id']
                && (int) $l['user_id'] !== (int) $kajur['holder_user_id']
        ));
        $this->assertTrue(count($nonStructDosen) >= 1, 'Harus ada minimal 1 dosen selain Kaprodi TI & Kajur.');
        $dosenA = $nonStructDosen[0];

        $pdf1 = $this->createMinimalPdfWithItems([
            ['text' => '{{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 420],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 420],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);
        $pdf2 = $this->createMinimalPdfWithItems([
            ['text' => '{{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 420],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 420],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);

        $beforeMaxId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM documents')->fetchColumn();

        $resp = $this->invokeBatchUpload(1002, [
            'document_type_id' => (string) $magangTiId,
            'route_steps'      => json_encode([
                [
                    'structural_position_id' => (int) $kaprodiTi['structural_position_id'],
                    'lecturer_id'            => (int) $kaprodiTi['position_id'],
                    'approver_user_id'       => (int) $kaprodiTi['holder_user_id'],
                    'position_id'            => (int) $kaprodiTi['position_id'],
                    'role_label'             => (string) $kaprodiTi['short_role'],
                    'action_type'            => 'verify',
                ],
                [
                    'structural_position_id' => null,
                    'lecturer_id'            => (int) $dosenA['id'],
                    'approver_user_id'       => (int) $dosenA['user_id'],
                    'position_id'            => (int) $dosenA['id'],
                    'role_label'             => 'Dosen',
                    'action_type'            => 'sign',
                    'signature_marker'       => '{{ttd_1}}',
                ],
                [
                    'structural_position_id' => null,
                    'lecturer_id'            => (int) $kajur['position_id'],
                    'approver_user_id'       => (int) $kajur['holder_user_id'],
                    'position_id'            => (int) $kajur['position_id'],
                    'role_label'             => 'Dosen',
                    'action_type'            => 'sign',
                    'signature_marker'       => '{{ttd_2}}',
                ],
            ]),
            'documents_data' => json_encode([
                ['nim' => (string) $students[0]['nim'], 'manual' => true],
                ['nim' => (string) $students[1]['nim'], 'manual' => true],
            ]),
        ], [
            ['name' => $students[0]['nim'] . '_batch_t04_1.pdf', 'tmp_name' => $pdf1],
            ['name' => $students[1]['nim'] . '_batch_t04_2.pdf', 'tmp_name' => $pdf2],
        ]);

        $createdRows = $this->db->query(
            "SELECT id, applicant_user_id, file_path FROM documents WHERE id > {$beforeMaxId} AND created_by = 1002 ORDER BY id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($createdRows as $row) {
            $this->cleanupDocIds[] = (int) $row['id'];
            $rel = ltrim((string) ($row['file_path'] ?? ''), '/');
            if ($rel !== '') {
                $this->cleanupFiles[] = BASE_PATH . '/public/' . $rel;
                $this->cleanupFiles[] = BASE_PATH . '/' . $rel;
            }
        }

        $this->assertSame(true, $resp['success'] ?? null, 'Upload batch end-to-end harus berhasil: ' . json_encode($resp));
        $this->assertSame(2, count($createdRows), 'Harus tercipta 2 dokumen untuk 2 mahasiswa terpilih.');

        foreach ($createdRows as $docRow) {
            $docId = (int) $docRow['id'];
            $stepsStmt = $this->db->prepare("
                SELECT step_order, approver_user_id, role_type, role_label, action_type, signature_marker
                  FROM document_approval_steps
                 WHERE document_id = ?
                 ORDER BY step_order ASC
            ");
            $stepsStmt->execute([$docId]);
            $steps = $stepsStmt->fetchAll(PDO::FETCH_ASSOC);

            $this->assertSame(3, count($steps), "Dokumen #{$docId} harus memiliki tepat 3 tahapan persetujuan.");
            $this->assertSame((int) $kaprodiTi['holder_user_id'], (int) $steps[0]['approver_user_id'], 'Langkah 1 harus Kaprodi TI.');
            $this->assertSame('verify', (string) $steps[0]['action_type'], 'Langkah 1 harus verify.');
            $this->assertSame(null, $steps[0]['signature_marker'], 'Langkah verify tidak boleh punya signature_marker.');

            $this->assertSame((int) $dosenA['user_id'], (int) $steps[1]['approver_user_id'], 'Langkah 2 harus Dosen A.');
            $this->assertSame('Dosen', (string) $steps[1]['role_label'], 'Langkah 2 harus berlabel peran Dosen.');
            $this->assertSame('sign', (string) $steps[1]['action_type'], 'Langkah 2 harus sign.');
            $this->assertSame('{{ttd_1}}', (string) $steps[1]['signature_marker'], 'Langkah 2 harus mendapat {{ttd_1}}.');

            $this->assertSame((int) $kajur['holder_user_id'], (int) $steps[2]['approver_user_id'], 'Langkah 3 harus Dosen B.');
            $this->assertSame('Dosen', (string) $steps[2]['role_label'], 'Langkah 3 yang dipilih sebagai Dosen harus tetap berlabel Dosen (tidak tertimpa jabatan strukturalnya).');
            $this->assertSame('sign', (string) $steps[2]['action_type'], 'Langkah 3 harus sign.');
            $this->assertSame('{{ttd_2}}', (string) $steps[2]['signature_marker'], 'Langkah 3 harus mendapat {{ttd_2}}.');
        }
    }
}
