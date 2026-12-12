<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\DocumentTypeController;
use App\Models\DocumentType;
use App\Models\Submission;
use Core\Database;
use Core\Request;
use PDO;
use PharData;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;
use ZipArchive;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';

/**
 * Pengujian Issue 04:
 * - Peran fungsional `Dosen` generik pada route builder Jenis Dokumen (boleh multi-langkah)
 * - Penetapan slot eksplisit `signature_marker` (`{{ttd_1}}`, `{{ttd_2}}`, dst. & `{{ttd}}` untuk langsung ke dosen)
 * - Validasi ketat 1-ke-1 berkas `.docx` terhadap slot `Tanda Tangan` (klien & server)
 * - Pembaruan panduan penanda pada Jenis Dokumen & Template Surat (tanpa `{{ttd_kajur}}`)
 * - Pemetaan chip `token + role_label` pada Detail Template Dokumen Mahasiswa
 */
class DocumentTypeDosenRoleAndNumberedSlotTest {
    private PDO $db;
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
            'testCreateEditAndTemplateViewsExposeDosenRoleSlotSelectorsAndNumberedExamples',
            'testControllerValidationAllowsMultipleDosenRejectsDuplicateStructuralAndEnforcesStrict1To1Docx',
            'testDocumentTypePersistsMultiDosenAndExplicitSwappedSignatureMarkersToPostgres',
            'testIsolatedControllerStoreSavesMultiDosenSwappedSlotsAndRejectsMismatchedDocx',
            'testMahasiswaTemplateDetailMapsSignatureMarkerToRoleLabelChips',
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
        $this->cleanupTypeIds = [];
        $this->cleanupFiles = [];
        $_POST = [];
        $_FILES = [];
        $_SERVER['REQUEST_METHOD'] = 'POST';
    }

    private function tearDown(): void {
        $_POST = [];
        $_FILES = [];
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

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function createTestDocx(string $bodyText): string {
        $tmpFile = tempnam(sys_get_temp_dir(), 'issue04_docx_') . '.docx';
        $xml = '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . '<w:p><w:r><w:t>' . htmlspecialchars($bodyText, ENT_XML1, 'UTF-8') . '</w:t></w:r></w:p>'
            . '</w:body></w:document>';

        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat berkas DOCX uji.');
            }
            $zip->addFromString('word/document.xml', $xml);
            $zip->close();
        } else {
            $zipBase = tempnam(sys_get_temp_dir(), 'issue04_phar_') . '.zip';
            $phar = new PharData($zipBase);
            $phar->addFromString('word/document.xml', $xml);
            unset($phar);
            rename($zipBase, $tmpFile);
        }

        $this->cleanupFiles[] = $tmpFile;
        return $tmpFile;
    }

    private function stageDocxUpload(string $bodyText): void {
        $path = $this->createTestDocx($bodyText);
        $_FILES['template_file'] = [
            'name'     => 'template_uji.docx',
            'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'tmp_name' => $path,
            'error'    => UPLOAD_ERR_OK,
            'size'     => (int) filesize($path),
        ];
    }

    private function renderView(string $relativePath, array $vars = []): string {
        ob_start();
        extract($vars);
        include BASE_PATH . '/' . ltrim($relativePath, '/');
        return ob_get_clean() ?: '';
    }

    public function testCreateEditAndTemplateViewsExposeDosenRoleSlotSelectorsAndNumberedExamples(): void {
        $units = [
            ['id' => 1, 'name' => 'Jurusan Teknik Informatika dan Komputer', 'code' => 'JTIK', 'type' => 'jurusan'],
            ['id' => 2, 'name' => 'D4 Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];
        $structuralRoles = (new DocumentType())->getRouteRoleOptions();

        $createHtml = $this->renderView('app/Views/staff/document-types/create.php', [
            'units'           => $units,
            'defaultUnitId'   => 1,
            'defaultUnitType' => 'jurusan',
            'structuralRoles' => $structuralRoles,
        ]);

        $editHtml = $this->renderView('app/Views/staff/document-types/edit.php', [
            'units'           => $units,
            'structuralRoles' => $structuralRoles,
            'type'            => [
                'id'                  => 99,
                'name'                => 'Berita Acara Sidang TA',
                'category'            => 'Akademik',
                'category_badge'      => 'Akademik',
                'description'         => 'Dokumen multi-dosen dengan slot tertukar.',
                'review_scope'        => 'prodi',
                'academic_unit_id'    => 2,
                'academic_unit_name'  => 'D4 Teknik Informatika',
                'system_placeholders' => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
                'approval_routes'     => [
                    ['step_order' => 1, 'role_type' => 'staff_tu', 'role_label' => 'Admin Prodi', 'action_type' => 'verify', 'signature_marker' => null],
                    ['step_order' => 2, 'role_type' => 'verifikator', 'role_label' => 'Dosen', 'action_type' => 'verify', 'signature_marker' => null],
                    ['step_order' => 3, 'role_type' => 'penandatangan', 'role_label' => 'Dosen', 'action_type' => 'sign', 'signature_marker' => '{{ttd_2}}'],
                    ['step_order' => 4, 'role_type' => 'penandatangan', 'role_label' => 'Kajur', 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}'],
                ],
            ],
        ]);

        $templateIndexHtml = $this->renderView('app/Views/staff/templates/index.php', [
            'templates'  => [],
            'category'   => 'Semua',
            'search'     => '',
            'unitName'   => 'JTIK',
            'pagination' => ['total' => 0, 'page' => 1, 'total_pages' => 1],
        ]);

        // 1. Opsi peran Dosen tersedia di route builder (create & edit)
        $this->assertTrue(
            str_contains($createHtml, '"Dosen"') || str_contains($createHtml, "'Dosen'"),
            'Halaman create Jenis Dokumen harus menyertakan opsi peran "Dosen" pada daftar peran route builder.'
        );
        $this->assertTrue(
            preg_match('/<option\s+value="Dosen"[^>]*>\s*Dosen\s*<\/option>/i', $editHtml) === 1,
            'Halaman edit Jenis Dokumen harus merender opsi <option value="Dosen">Dosen</option> pada dropdown peran.'
        );

        // 2. Kontrol pemilih slot signature_marker tampil pada langkah Tanda Tangan & mempertahankan slot tersimpan
        $this->assertTrue(
            str_contains($editHtml, 'name="workflow_markers[]"'),
            'Route builder harus mengirimkan input/select workflow_markers[] untuk menyimpan slot signature_marker.'
        );
        $this->assertTrue(
            preg_match('/<option\s+value="\{\{ttd_2\}\}"[^>]*selected/i', $editHtml) === 1
            && preg_match('/<option\s+value="\{\{ttd_1\}\}"[^>]*selected/i', $editHtml) === 1,
            'Halaman edit harus merender slot signature_marker tersimpan ({{ttd_2}} dan {{ttd_1}}) pada langkah Tanda Tangan.'
        );

        // 3. Kotak terkunci Langsung ke Dosen mengikat dan menampilkan slot {{ttd}}
        foreach (['create' => $createHtml, 'edit' => $editHtml] as $label => $html) {
            $lockedStart = strpos($html, 'id="direct-lecturer-locked-box"');
            $this->assertTrue($lockedStart !== false, "View {$label} harus memuat #direct-lecturer-locked-box.");
            $lockedSnippet = substr($html, (int) $lockedStart, 1200);
            $this->assertTrue(
                str_contains($lockedSnippet, '{{ttd}}'),
                "Kotak terkunci Langsung ke Dosen pada {$label} harus menampilkan slot {{ttd}}."
            );
        }

        // 4. Contoh penanda & panduan teks pada Jenis Dokumen dan Template Surat memakai {{ttd_1}}, {{ttd_2}}, {{ttd}} tanpa {{ttd_kajur}}
        foreach (['create' => $createHtml, 'edit' => $editHtml, 'staff/templates/index' => $templateIndexHtml] as $viewName => $html) {
            $this->assertTrue(
                !str_contains($html, '{{ttd_kajur}}'),
                "View {$viewName} tidak boleh lagi menampilkan contoh penanda berbasis jabatan lama '{{ttd_kajur}}'."
            );
        }
        $this->assertTrue(
            str_contains($createHtml, '{{ttd_1}}') && str_contains($createHtml, '{{ttd_2}}') && str_contains($createHtml, '{{ttd}}'),
            'Halaman Jenis Dokumen harus menampilkan panduan penanda {{ttd_1}}, {{ttd_2}}, dan {{ttd}}.'
        );
        $this->assertTrue(
            str_contains($templateIndexHtml, '{{ttd_1}}') && str_contains($templateIndexHtml, '{{ttd_2}}') && str_contains($templateIndexHtml, '{{ttd}}'),
            'Halaman Template Surat harus menampilkan panduan penanda {{ttd_1}}, {{ttd_2}}, dan {{ttd}}.'
        );
    }

    public function testControllerValidationAllowsMultipleDosenRejectsDuplicateStructuralAndEnforcesStrict1To1Docx(): void {
        $controller = new DocumentTypeController();

        // A. Multi-langkah Dosen (verifikator + 2 penandatangan) dengan .docx cocok 1-ke-1 ({{ttd_1}}, {{ttd_2}}) -> LOLOS
        $this->stageDocxUpload('Nomor {{nomor_surat}} Penguji 1 {{ttd_1}} Penguji 2 {{ttd_2}} {{qr_verifikasi}}');
        $_POST = [
            'review_scope'     => 'prodi',
            'workflow_steps'   => ['Admin Prodi', 'Dosen', 'Dosen', 'Dosen'],
            'workflow_actions' => ['verify', 'verify', 'sign', 'sign'],
            'workflow_markers' => ['', '', '{{ttd_1}}', '{{ttd_2}}'],
        ];
        $err = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue($err === null, 'Multi-langkah Dosen dengan .docx 1-ke-1 seharusnya lolos, didapat: ' . (string) $err);

        // B. Penukaran slot ({{ttd_2}} lalu {{ttd_1}}) dengan .docx berisi {{ttd_1}} & {{ttd_2}} -> LOLOS
        $_POST['workflow_markers'] = ['', '', '{{ttd_2}}', '{{ttd_1}}'];
        $errSwap = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue($errSwap === null, 'Penukaran slot {{ttd_2}} dan {{ttd_1}} seharusnya lolos, didapat: ' . (string) $errSwap);

        // C. Duplikasi jabatan struktural (dua Kaprodi / dua Kajur) -> DITOLAK
        $_FILES = [];
        $_POST = [
            'review_scope'     => 'prodi',
            'workflow_steps'   => ['Admin Prodi', 'Kaprodi', 'Kaprodi'],
            'workflow_actions' => ['verify', 'verify', 'sign'],
            'workflow_markers' => ['', '', '{{ttd_1}}'],
        ];
        $errDup = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue(
            is_string($errDup) && str_contains(strtolower($errDup), 'jabatan ganda'),
            'Dua langkah Kaprodi harus tetap ditolak sebagai jabatan ganda.'
        );

        // D. .docx kurang slot (route butuh {{ttd_1}} & {{ttd_2}}, .docx hanya punya {{ttd_1}}) -> DITOLAK
        $this->stageDocxUpload('Nomor {{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}');
        $_POST = [
            'review_scope'     => 'prodi',
            'workflow_steps'   => ['Admin Prodi', 'Kaprodi', 'Kajur'],
            'workflow_actions' => ['verify', 'sign', 'sign'],
            'workflow_markers' => ['', '{{ttd_1}}', '{{ttd_2}}'],
        ];
        $errMissing = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue(
            is_string($errMissing) && str_contains($errMissing, '{{ttd_2}}'),
            'Validasi harus memblokir .docx yang kekurangan slot {{ttd_2}}.'
        );

        // E. .docx memiliki slot yatim tidak terpakai (route hanya 1 sign {{ttd_1}}, .docx punya {{ttd_1}} & {{ttd_2}}) -> DITOLAK
        $this->stageDocxUpload('Nomor {{nomor_surat}} {{ttd_1}} {{ttd_2}} {{qr_verifikasi}}');
        $_POST = [
            'review_scope'     => 'prodi',
            'workflow_steps'   => ['Admin Prodi', 'Kaprodi', 'Kajur'],
            'workflow_actions' => ['verify', 'verify', 'sign'],
            'workflow_markers' => ['', '', '{{ttd_1}}'],
        ];
        $errOrphan = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue(
            is_string($errOrphan) && str_contains($errOrphan, '{{ttd_2}}'),
            'Validasi harus memblokir .docx yang memiliki slot yatim {{ttd_2}}.'
        );

        // F. .docx masih memakai penanda jabatan lama {{ttd_kajur}} -> DITOLAK
        $this->stageDocxUpload('Nomor {{nomor_surat}} {{ttd_kajur}} {{qr_verifikasi}}');
        $_POST = [
            'review_scope'     => 'jurusan',
            'workflow_steps'   => ['Admin Jurusan', 'Kajur'],
            'workflow_actions' => ['verify', 'sign'],
            'workflow_markers' => ['', '{{ttd_1}}'],
        ];
        $errLegacy = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue(
            is_string($errLegacy) && str_contains($errLegacy, '{{ttd_kajur}}'),
            'Validasi harus memblokir .docx yang masih memakai penanda jabatan lama {{ttd_kajur}}.'
        );

        // G. Jalur Langsung ke Dosen (review_scope = 'dosen') -> cocok 1-ke-1 dengan {{ttd}}
        $this->stageDocxUpload('Persetujuan Dosen {{ttd}} {{qr_verifikasi}}');
        $_POST = [
            'review_scope' => 'dosen',
        ];
        $errDirectOk = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue($errDirectOk === null, 'Jalur review_scope=dosen dengan .docx berisi {{ttd}} harus lolos, didapat: ' . (string) $errDirectOk);

        // H. Jalur Langsung ke Dosen dengan {{ttd_dosen}} atau {{ttd_1}} -> DITOLAK
        $this->stageDocxUpload('Persetujuan Dosen {{ttd_dosen}}');
        $errDirectLegacy = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue(
            is_string($errDirectLegacy) && str_contains($errDirectLegacy, '{{ttd_dosen}}'),
            'Jalur review_scope=dosen harus menolak {{ttd_dosen}} lama.'
        );

        $this->stageDocxUpload('Persetujuan Dosen {{ttd}} {{ttd_1}}');
        $errDirectOrphan = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue(
            is_string($errDirectOrphan) && str_contains($errDirectOrphan, '{{ttd_1}}'),
            'Jalur review_scope=dosen harus menolak slot yatim {{ttd_1}} di samping {{ttd}}.'
        );

        // I. Dua langkah sign memilih slot signature_marker yang sama -> DITOLAK
        $_FILES = [];
        $_POST = [
            'review_scope'     => 'prodi',
            'workflow_steps'   => ['Admin Prodi', 'Dosen', 'Kajur'],
            'workflow_actions' => ['verify', 'sign', 'sign'],
            'workflow_markers' => ['', '{{ttd_1}}', '{{ttd_1}}'],
        ];
        $errDupSlot = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue(
            is_string($errDupSlot) && str_contains($errDupSlot, '{{ttd_1}}'),
            'Validasi harus menolak dua langkah Tanda Tangan yang memakai slot {{ttd_1}} yang sama.'
        );
    }

    public function testDocumentTypePersistsMultiDosenAndExplicitSwappedSignatureMarkersToPostgres(): void {
        $typeModel = new DocumentType();

        // 1. Create dengan multi-Dosen dan auto-assign slot tanpa mengirim workflow_markers eksplisit
        $newId = $typeModel->createType([
            'name'             => 'Uji Issue 04 Multi Dosen ' . uniqid(),
            'description'      => 'Pengujian persistensi signature_marker',
            'review_scope'     => 'prodi',
            'academic_unit_id' => 2,
            'workflow_steps'   => ['Admin Prodi', 'Dosen', 'Dosen', 'Kajur'],
            'workflow_actions' => ['verify', 'verify', 'sign', 'sign'],
        ]);
        $this->cleanupTypeIds[] = $newId;

        $loaded = $typeModel->getTypeWithRoute($newId);
        $this->assertTrue($loaded !== null, 'Jenis dokumen baru harus dapat dimuat kembali.');
        $routes = $loaded['approval_routes'] ?? [];
        $this->assertTrue(count($routes) === 4, 'Harus tersimpan 4 langkah di approval_routes, didapat: ' . count($routes));

        $this->assertTrue(($routes[0]['signature_marker'] ?? null) === null, 'Langkah Periksa Staff TU harus memiliki signature_marker NULL.');
        $this->assertTrue(($routes[1]['signature_marker'] ?? null) === null, 'Langkah Verifikasi (ACC) Dosen harus memiliki signature_marker NULL.');
        $this->assertTrue(($routes[2]['role_label'] ?? '') === 'Dosen' && ($routes[2]['signature_marker'] ?? null) === '{{ttd_1}}', 'Langkah Tanda Tangan ke-1 (Dosen) harus otomatis mendapat {{ttd_1}}.');
        $this->assertTrue(($routes[3]['role_label'] ?? '') === 'Kajur' && ($routes[3]['signature_marker'] ?? null) === '{{ttd_2}}', 'Langkah Tanda Tangan ke-2 (Kajur) harus otomatis mendapat {{ttd_2}}.');

        // 2. Update dengan penukaran slot eksplisit ({{ttd_2}} untuk Dosen, {{ttd_1}} untuk Kajur)
        $updated = $typeModel->updateType($newId, [
            'name'             => $loaded['name'],
            'description'      => $loaded['description'],
            'review_scope'     => 'prodi',
            'academic_unit_id' => 2,
            'workflow_steps'   => ['Admin Prodi', 'Dosen', 'Dosen', 'Kajur'],
            'workflow_actions' => ['verify', 'verify', 'sign', 'sign'],
            'workflow_markers' => ['', '', '{{ttd_2}}', '{{ttd_1}}'],
        ]);
        $this->assertTrue($updated, 'updateType harus berhasil memperbarui slot signature_marker.');

        $reloaded = $typeModel->getTypeWithRoute($newId);
        $reloadedRoutes = $reloaded['approval_routes'] ?? [];
        $this->assertTrue(($reloadedRoutes[2]['signature_marker'] ?? null) === '{{ttd_2}}', 'Slot tertukar langkah ke-3 harus tersimpan sebagai {{ttd_2}}.');
        $this->assertTrue(($reloadedRoutes[3]['signature_marker'] ?? null) === '{{ttd_1}}', 'Slot tertukar langkah ke-4 harus tersimpan sebagai {{ttd_1}}.');

        // 3. Submission::getDefaultApprovalRoutes juga mengembalikan signature_marker
        $submissionRoutes = (new Submission())->getDefaultApprovalRoutes($newId);
        $this->assertTrue(count($submissionRoutes) === 3, 'getDefaultApprovalRoutes harus mengembalikan 3 langkah non-staff_tu.');
        $this->assertTrue(($submissionRoutes[0]['signature_marker'] ?? null) === null, 'Langkah verify non-TU harus memiliki signature_marker null.');
        $this->assertTrue(($submissionRoutes[1]['signature_marker'] ?? null) === '{{ttd_2}}', 'getDefaultApprovalRoutes harus menyertakan signature_marker {{ttd_2}}.');
        $this->assertTrue(($submissionRoutes[2]['signature_marker'] ?? null) === '{{ttd_1}}', 'getDefaultApprovalRoutes harus menyertakan signature_marker {{ttd_1}}.');
    }

    public function testIsolatedControllerStoreSavesMultiDosenSwappedSlotsAndRejectsMismatchedDocx(): void {
        $staffSession = <<<'PHP'
\App\Helpers\Session::set('user_id', 911);
\App\Helpers\Session::set('user', [
    'id'                 => 911,
    'user_id'            => 911,
    'role'               => 'staff_tu',
    'academic_unit_id'   => 1,
    'academic_unit_type' => 'jurusan',
    'service_category'   => 'Admin Jurusan',
]);
PHP;

        // 1. Store dengan .docx mismatch ({{ttd_kajur}} lama) harus diblokir tanpa menyisakan baris di DB
        $badName = 'Uji Isolated Reject ' . uniqid();
        $badDocx = $this->createTestDocx('Nomor {{nomor_surat}} {{ttd_kajur}}');
        $badDocxExport = var_export($badDocx, true);
        $badDocxSize = (int) filesize($badDocx);
        $badNameExport = var_export($badName, true);
        $resReject = IsolatedPhpRunner::run(<<<PHP
{$staffSession}
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => {$badNameExport},
    'description'      => 'Harus ditolak',
    'review_scope'     => 'jurusan',
    'academic_unit_id' => '1',
    'workflow_steps'   => ['Admin Jurusan', 'Dosen', 'Dosen'],
    'workflow_actions' => ['verify', 'sign', 'sign'],
    'workflow_markers' => ['', '{{ttd_2}}', '{{ttd_1}}'],
];
\$_FILES = [
    'template_file' => [
        'name'     => 'legacy.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => {$badDocxExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$badDocxSize},
    ],
];
register_shutdown_function(static function (): void {
    echo json_encode(['danger' => \App\Helpers\Flash::get('danger'), 'success' => \App\Helpers\Flash::get('success')]);
});
(new \App\Controllers\Staff\DocumentTypeController())->store(new \Core\Request(), new \Core\Response());
PHP);
        $rejectPayload = json_decode(trim((string) ($resReject['stdout'] ?? '')), true) ?: [];
        $this->assertTrue(
            is_string($rejectPayload['danger'] ?? null) && str_contains((string) $rejectPayload['danger'], '{{ttd_kajur}}'),
            'store() terisolasi harus menolak .docx dengan {{ttd_kajur}}. Output: ' . (string) ($resReject['stdout'] ?? '')
        );
        $chkStmt = $this->db->prepare('SELECT id FROM document_types WHERE name = ? LIMIT 1');
        $chkStmt->execute([$badName]);
        $this->assertTrue($chkStmt->fetchColumn() === false, 'Jenis dokumen yang ditolak tidak boleh tersimpan di DB.');

        // 2. Store dengan multi-Dosen, slot tertukar, dan .docx cocok 1-ke-1 harus tersimpan lengkap
        $okName = 'Uji Isolated Multi Dosen ' . uniqid();
        $okDocx = $this->createTestDocx('Nomor {{nomor_surat}} {{ttd_1}} {{ttd_2}} {{qr_verifikasi}}');
        $okDocxExport = var_export($okDocx, true);
        $okDocxSize = (int) filesize($okDocx);
        $okNameExport = var_export($okName, true);
        $resOk = IsolatedPhpRunner::run(<<<PHP
{$staffSession}
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => {$okNameExport},
    'description'      => 'Multi dosen slot tertukar',
    'review_scope'     => 'jurusan',
    'academic_unit_id' => '1',
    'workflow_steps'   => ['Admin Jurusan', 'Dosen', 'Dosen'],
    'workflow_actions' => ['verify', 'sign', 'sign'],
    'workflow_markers' => ['', '{{ttd_2}}', '{{ttd_1}}'],
    'template_markers' => '{{nomor_surat}}, {{ttd_1}}, {{ttd_2}}, {{qr_verifikasi}}',
];
\$_FILES = [
    'template_file' => [
        'name'     => 'valid_multi.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => {$okDocxExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$okDocxSize},
    ],
];
register_shutdown_function(static function (): void {
    echo json_encode(['danger' => \App\Helpers\Flash::get('danger'), 'success' => \App\Helpers\Flash::get('success')]);
});
(new \App\Controllers\Staff\DocumentTypeController())->store(new \Core\Request(), new \Core\Response());
PHP);
        $okPayload = json_decode(trim((string) ($resOk['stdout'] ?? '')), true) ?: [];
        $this->assertTrue(
            is_string($okPayload['success'] ?? null) && ($okPayload['danger'] ?? null) === null,
            'store() terisolasi dengan multi-Dosen dan .docx 1-ke-1 harus berhasil. Output: ' . (string) ($resOk['stdout'] ?? '')
        );

        $chkStmt->execute([$okName]);
        $savedId = (int) $chkStmt->fetchColumn();
        $this->assertTrue($savedId > 0, 'Jenis dokumen hasil store() terisolasi harus ada di DB.');
        $this->cleanupTypeIds[] = $savedId;

        // Bersihkan template & file fisik yang terbuat selama uji store() terisolasi
        $tmplStmt = $this->db->prepare('SELECT id, file_path FROM document_templates WHERE document_type_id = ?');
        $tmplStmt->execute([$savedId]);
        foreach ($tmplStmt->fetchAll(PDO::FETCH_ASSOC) as $tpl) {
            if (!empty($tpl['file_path'])) {
                \App\Helpers\FileUpload::deleteStoredFile((string) $tpl['file_path']);
            }
            $this->db->prepare('DELETE FROM document_template_versions WHERE template_id = ?')->execute([(int) $tpl['id']]);
            $this->db->prepare('DELETE FROM document_templates WHERE id = ?')->execute([(int) $tpl['id']]);
        }

        $loaded = (new DocumentType())->getTypeWithRoute($savedId);
        $routes = $loaded['approval_routes'] ?? [];
        $this->assertTrue(count($routes) === 3, 'Harus ada 3 langkah approval_routes hasil store().');
        $this->assertTrue(($routes[0]['signature_marker'] ?? null) === null, 'Langkah Admin Jurusan harus signature_marker NULL.');
        $this->assertTrue(($routes[1]['role_label'] ?? '') === 'Dosen' && ($routes[1]['signature_marker'] ?? null) === '{{ttd_2}}', 'Langkah Dosen pertama harus menyimpan slot tertukar {{ttd_2}}.');
        $this->assertTrue(($routes[2]['role_label'] ?? '') === 'Dosen' && ($routes[2]['signature_marker'] ?? null) === '{{ttd_1}}', 'Langkah Dosen kedua harus menyimpan slot tertukar {{ttd_1}}.');
    }

    public function testMahasiswaTemplateDetailMapsSignatureMarkerToRoleLabelChips(): void {
        // 1. Multi-penandatangan pejabat dengan slot tertukar + 1 langkah verify (tidak boleh mengikat token)
        $html = $this->renderView('app/Views/mahasiswa/templates/detail.php', [
            'template' => [
                'id'                  => 901,
                'name'                => 'Surat Pengantar Magang Bernomor',
                'document_type_id'    => 901,
                'type_category'       => 'pejabat',
                'review_scope'        => 'prodi',
                'version'             => 'v2.0',
                'unit_name'           => 'Teknik Informatika',
                'file_path'           => 'storage/templates/template_surat_aktif_jtik.pdf',
                'file_name'           => 'template_surat_aktif_jtik.pdf',
                'editable_rules'      => ['Nama dan NIM'],
                'restricted_rules'    => ['Kop surat'],
                'format_rules'        => ['A4'],
                'system_placeholders' => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
            ],
            'approvalRoutes' => [
                ['step_order' => 1, 'role_type' => 'verifikator', 'role_label' => 'Dosen', 'action_type' => 'verify', 'signature_marker' => null],
                ['step_order' => 2, 'role_type' => 'penandatangan', 'role_label' => 'Kaprodi', 'action_type' => 'sign', 'signature_marker' => '{{ttd_2}}'],
                ['step_order' => 3, 'role_type' => 'penandatangan', 'role_label' => 'Kajur', 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}'],
            ],
            'routeSteps' => [
                ['label' => 'Diperiksa TU', 'sub' => 'Admin Prodi TI', 'type' => 'current', 'badge' => 'Periksa'],
                ['label' => 'Kaprodi', 'sub' => 'Teknik Informatika', 'type' => 'pending', 'badge' => 'Tanda Tangan'],
                ['label' => 'Kajur', 'sub' => 'JTIK', 'type' => 'pending', 'badge' => 'Tanda Tangan'],
                ['label' => 'Selesai', 'sub' => 'Dokumen dapat diunduh', 'type' => 'end', 'badge' => null],
            ],
        ]);

        $this->assertTrue(
            preg_match('/\{\{ttd_1\}\}<\/code>\s*<span[^>]*>\s*Kajur\s*<\/span>/i', $html) === 1,
            'Detail Template Mahasiswa harus memetakan chip {{ttd_1}} dengan role_label Kajur sesuai signature_marker.'
        );
        $this->assertTrue(
            preg_match('/\{\{ttd_2\}\}<\/code>\s*<span[^>]*>\s*Kaprodi\s*<\/span>/i', $html) === 1,
            'Detail Template Mahasiswa harus memetakan chip {{ttd_2}} dengan role_label Kaprodi sesuai signature_marker.'
        );

        // 2. Jalur Langsung ke Dosen dengan {{ttd}} -> menampilkan chip {{ttd}} + Dosen
        $directHtml = $this->renderView('app/Views/mahasiswa/templates/detail.php', [
            'template' => [
                'id'                  => 902,
                'name'                => 'Lembar Persetujuan Tugas Akhir',
                'document_type_id'    => 902,
                'type_category'       => 'langsung_dosen',
                'review_scope'        => 'dosen',
                'version'             => 'v2.0',
                'unit_name'           => 'Teknik Informatika',
                'file_path'           => 'storage/templates/template_persetujuan_ta_jtik.pdf',
                'file_name'           => 'template_persetujuan_ta_jtik.pdf',
                'editable_rules'      => ['Judul TA'],
                'restricted_rules'    => [],
                'format_rules'        => [],
                'system_placeholders' => ['{{ttd}}', '{{qr_verifikasi}}'],
            ],
            'approvalRoutes' => [],
            'routeSteps'     => [
                ['label' => 'Dosen Tujuan', 'sub' => 'Menunggu pemilihan dosen', 'type' => 'current', 'badge' => 'Tanda Tangan'],
                ['label' => 'Selesai', 'sub' => 'Dokumen dapat diunduh', 'type' => 'end', 'badge' => null],
            ],
        ]);

        $this->assertTrue(
            preg_match('/\{\{ttd\}\}<\/code>\s*<span[^>]*>\s*Dosen\s*<\/span>/i', $directHtml) === 1,
            'Detail Template Mahasiswa jalur langsung_dosen harus menampilkan chip {{ttd}} dengan role_label Dosen.'
        );
    }
}
