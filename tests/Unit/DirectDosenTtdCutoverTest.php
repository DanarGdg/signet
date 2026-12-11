<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Models\Submission;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

class DirectDosenTtdCutoverTest {
    private PDO $db;
    private array $cleanupDocIds = [];
    private array $cleanupDocTypeIds = [];
    private array $cleanupFiles = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testResolveRequiredMarkersUsesSingleTtdForLainnyaAndDosenScopeWithoutActiveTemplate',
            'testSubmissionCreateViewDisplaysTtdGuideAndOmitsTtdDosen',
            'testValidateUploadAndStoreSubmissionEnforceTtdAndPersistSignatureMarker',
            'testSubmissionModelCreateSubmissionPersistsTtdMarkerForDirectDosen',
            'testDosenPreviewSingleSignAndBulkSignStampAtTtdCoordinatesWithAndWithoutQr',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = ['passed' => false, 'error' => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
        $this->cleanupDocTypeIds = [];
        $this->cleanupFiles = [];
    }

    private function tearDown(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
        foreach (array_reverse($this->cleanupDocTypeIds) as $dtId) {
            $stmt = $this->db->prepare('DELETE FROM document_types WHERE id = :id');
            $stmt->execute(['id' => $dtId]);
        }
        $this->cleanupDocTypeIds = [];
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    private function assertSame($expected, $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ' (expected: ' . var_export($expected, true) . ', actual: ' . var_export($actual, true) . ')');
        }
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function testResolveRequiredMarkersUsesSingleTtdForLainnyaAndDosenScopeWithoutActiveTemplate(): void {
        $docTypeModel = new DocumentType();

        // 1. SYS-LAINNYA-DOSEN (baik via row DB maupun array fallback controller) wajib hanya ['{{ttd}}']
        $sysLainnya = $docTypeModel->findActiveFallbackDosenType();
        $this->assertTrue($sysLainnya !== null, 'SYS-LAINNYA-DOSEN harus tersedia di database.');
        $lainnyaMarkers = $docTypeModel->resolveRequiredMarkers($sysLainnya, 1);
        $this->assertSame(['{{ttd}}'], $lainnyaMarkers, 'SYS-LAINNYA-DOSEN harus mewajibkan {{ttd}} saja ({{qr_verifikasi}} opsional).');

        $inlineLainnyaMarkers = $docTypeModel->resolveRequiredMarkers([
            'code'         => 'SYS-LAINNYA-DOSEN',
            'review_scope' => 'dosen',
        ], 1);
        $this->assertSame(['{{ttd}}'], $inlineLainnyaMarkers, 'Inline SYS-LAINNYA-DOSEN harus mewajibkan {{ttd}} saja.');

        // 2. Jenis dokumen berlingkup 'dosen' tanpa metadata template aktif wajib {{ttd}} (tanpa {{ttd_dosen}} & {{ttd_saya}})
        $code = 'TST-DOSEN-' . substr(bin2hex(random_bytes(4)), 0, 6);
        $stmt = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active)
            VALUES (:name, :code, 'langsung_dosen', 'dosen', 1, 0, 1)
            RETURNING id
        ");
        $stmt->execute([
            'name' => 'Persetujuan TA Tanpa Metadata Template',
            'code' => $code,
        ]);
        $dtId = (int) $stmt->fetchColumn();
        $this->cleanupDocTypeIds[] = $dtId;

        $docType = (array) $docTypeModel->find($dtId);
        $markers = $docTypeModel->resolveRequiredMarkers($docType, 1);

        $this->assertTrue(in_array('{{ttd}}', $markers, true), 'Jenis berlingkup dosen tanpa template aktif harus mewajibkan {{ttd}}.');
        $this->assertTrue(!in_array('{{ttd_dosen}}', $markers, true), 'Jenis berlingkup dosen tidak boleh lagi mewajibkan {{ttd_dosen}}.');
        $this->assertTrue(!in_array('{{ttd_saya}}', $markers, true), 'Jenis berlingkup dosen tidak boleh lagi mewajibkan {{ttd_saya}}.');
    }

    public function testSubmissionCreateViewDisplaysTtdGuideAndOmitsTtdDosen(): void {
        $viewPath = BASE_PATH . '/app/Views/mahasiswa/submissions/create.php';
        $source = (string) file_get_contents($viewPath);
        $this->assertTrue(!str_contains($source, '{{ttd_dosen}}'), 'Source view submissions/create.php tidak boleh lagi menyebut {{ttd_dosen}}.');

        $renderCreate = static function (array $vars): string {
            extract($vars, EXTR_SKIP);
            ob_start();
            require BASE_PATH . '/app/Views/mahasiswa/submissions/create.php';
            return (string) ob_get_clean();
        };

        // 1. Jalur Pengajuan Bebas Template (Lainnya)
        $lainnyaHtml = $renderCreate([
            'documentTypes'      => [],
            'selectedTypeId'     => 'lainnya',
            'selectedType'       => [
                'id'                 => 'lainnya',
                'name'               => 'Lainnya',
                'category'           => 'langsung_dosen',
                'review_scope'       => 'dosen',
                'academic_unit_name' => 'Teknik Informatika',
            ],
            'routeSteps'         => [],
            'systemPlaceholders' => ['{{ttd}}'],
            'activeTemplateId'   => null,
            'allSigners'         => [],
            'assignedStaff'      => null,
            'submissionToken'    => 'tok-lainnya',
            'user'               => ['id' => 1, 'name' => 'Mhs Uji'],
            'errors'             => [],
            'oldInput'           => [],
        ]);

        $this->assertTrue(str_contains($lainnyaHtml, '{{ttd}}'), 'Form Lainnya wajib menampilkan panduan penanda {{ttd}}.');
        $this->assertTrue(!str_contains($lainnyaHtml, '{{ttd_dosen}}'), 'Form Lainnya tidak boleh lagi menyebut {{ttd_dosen}}.');
        $this->assertTrue(str_contains($lainnyaHtml, 'opsional'), 'Form Lainnya tetap menjelaskan {{qr_verifikasi}} opsional.');

        // 2. Jalur Pengajuan Langsung ke Dosen (mis. ACC-TA)
        $directHtml = $renderCreate([
            'documentTypes'      => [],
            'selectedTypeId'     => 9,
            'selectedType'       => [
                'id'                 => 9,
                'code'               => 'ACC-TA',
                'name'               => 'Persetujuan Tugas Akhir',
                'category'           => 'langsung_dosen',
                'review_scope'       => 'dosen',
                'academic_unit_name' => 'Jurusan Teknik Informatika & Komputer',
            ],
            'routeSteps'         => [],
            'systemPlaceholders' => ['{{ttd_saya}}', '{{ttd_dosen}}', '{{qr_verifikasi}}'],
            'activeTemplateId'   => 9,
            'allSigners'         => [],
            'assignedStaff'      => null,
            'submissionToken'    => 'tok-direct',
            'user'               => ['id' => 1, 'name' => 'Mhs Uji'],
            'errors'             => [],
            'oldInput'           => [],
        ]);

        $this->assertTrue(str_contains($directHtml, '{{ttd}}'), 'Form Pengajuan Langsung ke Dosen wajib menampilkan panduan penanda {{ttd}}.');
        $this->assertTrue(!str_contains($directHtml, '{{ttd_dosen}}'), 'Form Pengajuan Langsung ke Dosen tidak boleh lagi menyebut {{ttd_dosen}}.');
    }

    public function testValidateUploadAndStoreSubmissionEnforceTtdAndPersistSignatureMarker(): void {
        $student = $this->findActiveStudent();
        $lecturer = $this->findActiveLecturerInStudentScope((int) $student['academic_unit_id']);
        $sysLainnya = (new DocumentType())->findActiveFallbackDosenType();
        $this->assertTrue($sysLainnya !== null, 'SYS-LAINNYA-DOSEN wajib tersedia.');

        $pdfWithoutMarker = $this->makeTempPdf('no_marker', [['text' => 'Dokumen tanpa penanda', 'x' => 120, 'y' => 500]]);
        $pdfOldTtdDosen = $this->makeTempPdf('old_ttd_dosen', [['text' => '{{ttd_dosen}}', 'x' => 180, 'y' => 480]]);
        $pdfTtdOnly = $this->makeTempPdf('ttd_only', [['text' => '{{ttd}}', 'x' => 180, 'y' => 480]]);
        $pdfTtdAndQr = $this->makeTempPdf('ttd_and_qr', [
            ['text' => '{{ttd}}', 'x' => 180, 'y' => 480],
            ['text' => '{{qr_verifikasi}}', 'x' => 420, 'y' => 480],
        ]);

        // 1. validateUpload untuk 'lainnya': tolak tanpa {{ttd}} dan tolak {{ttd_dosen}}, terima {{ttd}} (tanpa & dengan QR)
        $resNoMarker = $this->runMahasiswaValidateUpload($student, 'lainnya', $pdfWithoutMarker);
        $this->assertSame(false, $resNoMarker['success'] ?? null, 'validateUpload harus menolak PDF tanpa penanda pada Lainnya.');

        $resOldDosen = $this->runMahasiswaValidateUpload($student, 'lainnya', $pdfOldTtdDosen);
        $this->assertSame(false, $resOldDosen['success'] ?? null, 'validateUpload harus menolak PDF ber-{{ttd_dosen}} pada Lainnya.');
        $this->assertTrue(in_array('{{ttd}}', $resOldDosen['missing'] ?? [], true), 'Missing markers harus menyebut {{ttd}}.');

        $resTtdOnly = $this->runMahasiswaValidateUpload($student, 'lainnya', $pdfTtdOnly);
        $this->assertSame(true, $resTtdOnly['success'] ?? null, 'validateUpload harus menerima PDF ber-{{ttd}} tanpa {{qr_verifikasi}} pada Lainnya.');

        $resTtdAndQr = $this->runMahasiswaValidateUpload($student, 'lainnya', $pdfTtdAndQr);
        $this->assertSame(true, $resTtdAndQr['success'] ?? null, 'validateUpload harus menerima PDF ber-{{ttd}} dan {{qr_verifikasi}} pada Lainnya.');

        // 2. SubmissionController::store harus menolak PDF ber-{{ttd_dosen}} pada Lainnya
        $storeErrors = $this->runMahasiswaStoreExpectErrors($student, (int) $lecturer['user_id'], 'lainnya', $pdfOldTtdDosen);
        $this->assertTrue(!empty($storeErrors['document']), 'SubmissionController::store harus menolak PDF ber-{{ttd_dosen}} dengan error document.');

        // 3. SubmissionController::store harus menyematkan signature_marker = '{{ttd}}' pada routeSteps & DocumentWorkflow::createSubmission menyimpannya ke DB
        $controllerCode = (string) file_get_contents(BASE_PATH . '/app/Controllers/Mahasiswa/SubmissionController.php');
        $this->assertTrue(
            str_contains($controllerCode, "'signature_marker' => '{{ttd}}'"),
            "SubmissionController::store harus mengisi 'signature_marker' => '{{ttd}}' untuk jalur langsung_dosen."
        );

        $docId = $this->createDirectDosenSubmission(
            'Uji Direct Dosen Cutover ' . bin2hex(random_bytes(3)),
            (int) $sysLainnya['id'],
            $student,
            (int) $lecturer['user_id'],
            $pdfTtdOnly
        );

        $stmtStep = $this->db->prepare("
            SELECT signature_marker, role_label, action_type, approver_user_id
            FROM document_approval_steps
            WHERE document_id = :doc_id AND step_order = 1
            LIMIT 1
        ");
        $stmtStep->execute(['doc_id' => $docId]);
        $stepRow = $stmtStep->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($stepRow), 'Baris document_approval_steps langkah 1 harus tersimpan.');
        $this->assertSame('{{ttd}}', $stepRow['signature_marker'] ?? null, 'signature_marker pada document_approval_steps harus {{ttd}}.');
    }

    public function testSubmissionModelCreateSubmissionPersistsTtdMarkerForDirectDosen(): void {
        $student = $this->findActiveStudent();
        $lecturer = $this->findActiveLecturerInStudentScope((int) $student['academic_unit_id']);
        $sysLainnya = (new DocumentType())->findActiveFallbackDosenType();
        $this->assertTrue($sysLainnya !== null, 'SYS-LAINNYA-DOSEN wajib tersedia.');

        $pdfTtdOnly = $this->makeTempPdf('model_ttd_only', [['text' => '{{ttd}}', 'x' => 180, 'y' => 480]]);
        $relPath = $this->copyTempPdfToUploads($pdfTtdOnly);

        $submissionModel = new Submission();
        $docId = $submissionModel->createSubmission(
            [
                'title'                      => 'Uji Model Submission Direct Dosen ' . bin2hex(random_bytes(3)),
                'subject'                    => 'Uji Model Submission Direct Dosen',
                'document_type_id'           => (int) $sysLainnya['id'],
                'created_by'                 => (int) $student['user_id'],
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => (int) $student['user_id'],
                'applicant_academic_unit_id' => (int) $student['academic_unit_id'],
                'route_type'                 => 'langsung_dosen',
                'target_signer_id'           => (int) $lecturer['user_id'],
                'status'                     => 'waiting_signature',
                'current_step'               => 1,
            ],
            $relPath,
            (int) filesize($pdfTtdOnly)
        );
        $this->assertTrue($docId !== null && $docId > 0, 'Submission::createSubmission harus mengembalikan ID dokumen.');
        $this->cleanupDocIds[] = (int) $docId;

        $stmtStep = $this->db->prepare("
            SELECT signature_marker, role_label, action_type, approver_user_id
            FROM document_approval_steps
            WHERE document_id = :doc_id AND step_order = 1
            LIMIT 1
        ");
        $stmtStep->execute(['doc_id' => $docId]);
        $stepRow = $stmtStep->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($stepRow), 'Baris document_approval_steps langkah 1 harus tersimpan.');
        $this->assertSame('{{ttd}}', $stepRow['signature_marker'] ?? null, 'Submission::createSubmission wajib menyimpan signature_marker = {{ttd}}.');
    }

    public function testDosenPreviewSingleSignAndBulkSignStampAtTtdCoordinatesWithAndWithoutQr(): void {
        $student = $this->findActiveStudent();
        $sysLainnya = (new DocumentType())->findActiveFallbackDosenType();
        $this->assertTrue($sysLainnya !== null, 'SYS-LAINNYA-DOSEN wajib tersedia.');

        // Cari dosen dengan spesimen tanda tangan dan PIN aktif
        $dosen = $this->findDosenWithSignatureAndPin(['123456', 'password123']);
        $dosenId = (int) $dosen['user_id'];
        $rawPin = (string) $dosen['pin'];
        $uiPin = $rawPin === 'password123' ? '123456' : $rawPin;

        $pdfNoQr = $this->makeTempPdf('dosen_ttd_no_qr', [
            ['text' => '{{ttd}}', 'x' => 180, 'y' => 480],
        ]);
        $pdfWithQr = $this->makeTempPdf('dosen_ttd_with_qr', [
            ['text' => '{{ttd}}', 'x' => 180, 'y' => 480],
            ['text' => '{{qr_verifikasi}}', 'x' => 420, 'y' => 140],
        ]);

        // Buat 2 pengajuan langsung_dosen ber-signature_marker = '{{ttd}}'
        $doc1Id = $this->createDirectDosenSubmission(
            'Uji Single Sign Tanpa QR ' . bin2hex(random_bytes(3)),
            (int) $sysLainnya['id'],
            $student,
            $dosenId,
            $pdfNoQr
        );

        $doc2Id = $this->createDirectDosenSubmission(
            'Uji Bulk Sign Dengan QR ' . bin2hex(random_bytes(3)),
            (int) $sysLainnya['id'],
            $student,
            $dosenId,
            $pdfWithQr
        );

        // 1. Pratinjau tanda tangan Dosen pada kedua dokumen menempel tepat di koordinat {{ttd}} (y=480)
        foreach ([$doc1Id, $doc2Id] as $dId) {
            $previewBytes = DocumentWorkflow::createSignaturePreviewPdf($dId, $dosenId);
            $previewPath = sys_get_temp_dir() . '/signet_prev_dosen_' . $dId . '_' . bin2hex(random_bytes(3)) . '.pdf';
            $this->cleanupFiles[] = $previewPath;
            file_put_contents($previewPath, $previewBytes);

            $prevInspect = $this->inspectStampedPdf($previewPath, 480.0);
            $this->assertTrue(empty($prevInspect['hasCornerBadge']), "Pratinjau dokumen {$dId} tidak boleh memakai corner fallback.");
            $this->assertTrue(!empty($prevInspect['hasWhiteCoverNearY']), "Pratinjau dokumen {$dId} harus menempel presisi pada koordinat {{ttd}} (y=480).");
            $this->assertTrue(($prevInspect['imageCount'] ?? 0) >= 1, "Pratinjau dokumen {$dId} harus menyematkan gambar spesimen TTD.");
        }

        // 2. Pengesahan satuan (doc1 tanpa QR)
        DocumentWorkflow::signStep($doc1Id, 1, $dosenId, $rawPin, hash('sha256', 'doc1-' . $doc1Id), [
            'decision_note' => 'Disahkan satuan uji cutover {{ttd}}',
        ]);
        $doc1After = $this->fetchDocStatusAndPath($doc1Id);
        $this->assertSame('signed', $doc1After['status'], 'Dokumen 1 harus berstatus signed setelah signStep.');
        $doc1SignedAbs = BASE_PATH . '/public/' . ltrim((string) $doc1After['file_path'], '/');
        $this->cleanupFiles[] = $doc1SignedAbs;
        $doc1Inspect = $this->inspectStampedPdf($doc1SignedAbs, 480.0);
        $this->assertTrue(empty($doc1Inspect['hasCornerBadge']), 'Dokumen 1 tidak boleh memakai corner fallback.');
        $this->assertTrue(!empty($doc1Inspect['hasWhiteCoverNearY']), 'Dokumen 1 harus tertempel presisi pada {{ttd}} (y=480).');
        $this->assertSame(1, (int) ($doc1Inspect['imageCount'] ?? 0), 'Dokumen 1 tanpa {{qr_verifikasi}} hanya menyematkan 1 gambar (spesimen TTD).');

        // 3. Pengesahan melalui Tanda Tangan Massal (doc2 dengan QR)
        $bulkRes = $this->runDosenBulkSign($dosenId, [$doc2Id], $uiPin);
        $this->assertSame(true, $bulkRes['ok'] ?? null, 'submitMassAction harus mengembalikan ok=true.');
        $this->assertTrue(in_array($doc2Id, $bulkRes['success_ids'] ?? [], true), 'Dokumen 2 harus berhasil disahkan melalui Tanda Tangan Massal.');

        $doc2After = $this->fetchDocStatusAndPath($doc2Id);
        $this->assertSame('signed', $doc2After['status'], 'Dokumen 2 harus berstatus signed setelah Tanda Tangan Massal.');
        $doc2SignedAbs = BASE_PATH . '/public/' . ltrim((string) $doc2After['file_path'], '/');
        $this->cleanupFiles[] = $doc2SignedAbs;
        $doc2Inspect = $this->inspectStampedPdf($doc2SignedAbs, 480.0);
        $this->assertTrue(empty($doc2Inspect['hasCornerBadge']), 'Dokumen 2 tidak boleh memakai corner fallback.');
        $this->assertTrue(!empty($doc2Inspect['hasWhiteCoverNearY']), 'Dokumen 2 harus tertempel presisi pada {{ttd}} (y=480).');
        $this->assertTrue(($doc2Inspect['imageCount'] ?? 0) >= 2, 'Dokumen 2 dengan {{qr_verifikasi}} harus menyematkan gambar spesimen TTD dan QR.');
    }

    /**
     * @param string[] $candidatePins
     * @return array<string, mixed>
     */
    private function findDosenWithSignatureAndPin(array $candidatePins): array {
        $stmt = $this->db->query("
            SELECT u.id AS user_id, usc.pin_hash, usc.signature_image
            FROM users u
            JOIN lecturers l ON l.user_id = u.id
            JOIN user_signature_credentials usc ON usc.user_id = u.id
            WHERE u.role = 'dosen' AND u.is_active = 1
              AND usc.pin_hash IS NOT NULL AND usc.pin_hash != ''
              AND usc.signature_image IS NOT NULL AND usc.signature_image != ''
            ORDER BY u.id ASC
        ");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $sigPath = DocumentWorkflow::resolveStoredFilePath((string) $row['signature_image']);
            if ($sigPath === null || !is_file($sigPath)) {
                continue;
            }
            foreach ($candidatePins as $pin) {
                if (password_verify($pin, (string) $row['pin_hash'])) {
                    $row['pin'] = $pin;
                    return $row;
                }
            }
        }
        throw new RuntimeException('Tidak ditemukan dosen aktif dengan spesimen TTD valid dan PIN uji.');
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchDocStatusAndPath(int $docId): array {
        $stmt = $this->db->prepare('SELECT status, file_path FROM documents WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $docId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException("Dokumen {$docId} tidak ditemukan.");
        }
        return $row;
    }

    /**
     * @param int[] $docIds
     * @return array<string, mixed>
     */
    private function runDosenBulkSign(int $dosenId, array $docIds, string $pin): array {
        $idsExport = var_export($docIds, true);
        $pinExport = var_export($pin, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'action'       => 'sign',
    'pin'          => {$pinExport},
    'document_ids' => {$idsExport},
];
\\App\\Helpers\\Session::set('user_id', {$dosenId});
\\App\\Helpers\\Session::set('role', 'dosen');
(new \\App\\Controllers\\Dosen\\ActionController())->submitMassAction(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_dosen_bulk_');

        if ($res['code'] !== 0) {
            throw new RuntimeException('submitMassAction gagal dieksekusi: ' . $res['stderr']);
        }
        $decoded = json_decode(trim($res['stdout']), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Output JSON submitMassAction tidak valid: ' . $res['stdout']);
        }
        return $decoded;
    }

    /**
     * @return array<string, mixed>
     */
    private function inspectStampedPdf(string $pdfPath, float $expectedY = 480.0): array {
        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $pdfEsc = str_replace('\\', '/', $pdfPath);
        $template = <<<'JS'
const fs = require('fs');
const zlib = require('zlib');
const { PDFDocument, PDFName, PDFRawStream } = require('__PDF_LIB__');
(async () => {
    const bytes = fs.readFileSync('__PDF_PATH__');
    const doc = await PDFDocument.load(bytes, { ignoreEncryption: true });
    const page = doc.getPages()[0];
    const contents = page.node.Contents();
    const refs = contents.asArray ? contents.asArray() : [page.node.get(PDFName.of('Contents'))];
    let text = '';
    for (const ref of refs) {
        const stream = doc.context.lookup(ref);
        if (stream instanceof PDFRawStream) {
            let buf = Buffer.from(stream.contents);
            try { buf = zlib.inflateSync(buf); } catch (_) {}
            text += buf.toString('latin1') + '\n';
        }
    }
    const resources = page.node.Resources();
    const xObj = resources ? resources.lookup(PDFName.of('XObject')) : null;
    const imageCount = xObj && xObj.dict ? xObj.dict.size : 0;

    const rectMatches = [...text.matchAll(/([\d.-]+)\s+([\d.-]+)\s+([\d.-]+)\s+([\d.-]+)\s+re/g)];
    const cmMatches = [...text.matchAll(/1\s+0\s+0\s+1\s+([\d.-]+)\s+([\d.-]+)\s+cm/g)];
    const moveMatches = [...text.matchAll(/([\d.-]+)\s+([\d.-]+)\s+m\b/g)];
    const nearY = (y) => Math.abs(parseFloat(y) - __EXPECTED_Y__) < 35;
    const hasWhiteCoverNearY =
        rectMatches.some((m) => nearY(m[2])) ||
        cmMatches.some((m) => nearY(m[2])) ||
        moveMatches.some((m) => nearY(m[2]));

    console.log(JSON.stringify({ imageCount, hasWhiteCoverNearY }));
})().catch((err) => { console.error(err); process.exit(1); });
JS;
        $js = str_replace(
            ['__PDF_LIB__', '__PDF_PATH__', '__EXPECTED_Y__'],
            [$pdfLibPath, $pdfEsc, (string) $expectedY],
            $template
        );
        $tmpJs = sys_get_temp_dir() . '/signet_inspect_' . bin2hex(random_bytes(4)) . '.js';
        $this->cleanupFiles[] = $tmpJs;
        file_put_contents($tmpJs, $js);
        $out = [];
        $code = 0;
        exec('node ' . escapeshellarg($tmpJs) . ' 2>&1', $out, $code);
        if ($code !== 0) {
            throw new RuntimeException('Gagal menginspeksi PDF hasil stempel: ' . implode("\n", $out));
        }
        $decoded = json_decode(implode("\n", $out), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Output inspeksi PDF tidak valid.');
        }

        $script = BASE_PATH . '/bin/extract_pdf_text.js';
        $txtOut = [];
        $txtCode = 0;
        exec('node ' . escapeshellarg($script) . ' ' . escapeshellarg($pdfPath), $txtOut, $txtCode);
        $extractedText = '';
        if ($txtCode === 0) {
            foreach (array_reverse($txtOut) as $line) {
                $d = json_decode(trim($line), true);
                if (is_array($d) && isset($d['text'])) {
                    $extractedText = (string) $d['text'];
                    break;
                }
            }
        }
        $decoded['hasCornerBadge'] =
            str_contains($extractedText, 'Yang menyatakan,')
            || str_contains($extractedText, 'NIM. ');

        return $decoded;
    }

    /**
     * @param array<string, mixed> $student
     */
    private function createDirectDosenSubmission(string $title, int $docTypeId, array $student, int $dosenId, string $pdfPath): int {
        $docId = DocumentWorkflow::createSubmission(
            [
                'title'                      => $title,
                'subject'                    => $title,
                'document_type_id'           => $docTypeId,
                'created_by'                 => (int) $student['user_id'],
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => (int) $student['user_id'],
                'applicant_academic_unit_id' => (int) $student['academic_unit_id'],
                'route_type'                 => 'langsung_dosen',
                'status'                     => 'waiting_signature',
                'current_step'               => 1,
            ],
            [[
                'step_order'       => 1,
                'approver_user_id' => $dosenId,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen Tujuan',
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd}}',
            ]],
            (int) $student['user_id'],
            $this->copyTempPdfToUploads($pdfPath),
            (int) filesize($pdfPath)
        );
        $this->cleanupDocIds[] = $docId;
        return $docId;
    }

    /**
     * @return array<string, mixed>
     */
    private function findActiveStudent(): array {
        $stmt = $this->db->query("
            SELECT u.id AS user_id, s.academic_unit_id
            FROM users u
            JOIN students s ON s.user_id = u.id
            WHERE u.role = 'mahasiswa' AND u.is_active = 1 AND s.academic_unit_id IS NOT NULL
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException('Tidak ada mahasiswa aktif untuk pengujian.');
        }
        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function findActiveLecturerInStudentScope(int $studentUnitId): array {
        $signers = (new DocumentType())->getSignersByUnit($studentUnitId);
        if ($signers === []) {
            throw new RuntimeException('Tidak ada dosen penandatangan aktif untuk unit mahasiswa ' . $studentUnitId);
        }
        return ['user_id' => (int) $signers[0]['id'], 'name' => (string) ($signers[0]['name'] ?? 'Dosen Uji')];
    }

    /**
     * @return array<string, mixed>
     */
    private function runMahasiswaValidateUpload(array $student, string $typeId, string $pdfPath): array {
        $uid = (int) $student['user_id'];
        $unitId = (int) $student['academic_unit_id'];
        $typeExport = var_export($typeId, true);
        $pdfExport = var_export($pdfPath, true);
        $size = (int) filesize($pdfPath);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['document_type_id' => {$typeExport}];
\$_FILES = [
    'document' => [
        'name'     => 'uji.pdf',
        'type'     => 'application/pdf',
        'tmp_name' => {$pdfExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('academic_unit_id', {$unitId});
\\App\\Helpers\\Session::set('role', 'mahasiswa');
\\App\\Helpers\\Session::set('user', ['id' => {$uid}, 'academic_unit_id' => {$unitId}, 'role' => 'mahasiswa']);
(new \\App\\Controllers\\Mahasiswa\\SubmissionController())->validateUpload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_mhs_val_');

        if ($res['code'] !== 0) {
            throw new RuntimeException('validateUpload gagal dieksekusi: ' . $res['stderr']);
        }
        $decoded = json_decode(trim($res['stdout']), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Output JSON validateUpload tidak valid: ' . $res['stdout']);
        }
        return $decoded;
    }

    /**
     * @return array<string, string>
     */
    private function runMahasiswaStoreExpectErrors(array $student, int $lecturerId, string $typeId, string $pdfPath): array {
        $uid = (int) $student['user_id'];
        $unitId = (int) $student['academic_unit_id'];
        $typeExport = var_export($typeId, true);
        $pdfExport = var_export($pdfPath, true);
        $size = (int) filesize($pdfPath);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'document_type_id' => {$typeExport},
    'target_signer_id' => '{$lecturerId}',
    'title'            => 'Uji Tolak Marker Lama',
    'declaration'      => '1',
    'submission_token' => '',
];
\$_FILES = [
    'document' => [
        'name'     => 'uji.pdf',
        'type'     => 'application/pdf',
        'tmp_name' => {$pdfExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('academic_unit_id', {$unitId});
\\App\\Helpers\\Session::set('role', 'mahasiswa');
\\App\\Helpers\\Session::set('user', ['id' => {$uid}, 'academic_unit_id' => {$unitId}, 'role' => 'mahasiswa']);
register_shutdown_function(static function (): void {
    echo json_encode(['form_errors' => \$_SESSION['form_errors'] ?? []], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Mahasiswa\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_mhs_store_');

        if ($res['code'] !== 0) {
            throw new RuntimeException('SubmissionController::store gagal dieksekusi: ' . $res['stderr']);
        }
        $decoded = json_decode(trim($res['stdout']), true);
        return is_array($decoded) ? ($decoded['form_errors'] ?? []) : [];
    }

    private function copyTempPdfToUploads(string $srcPath): string {
        $relDir = 'storage/uploads/documents/test_cutover_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3));
        $absDir = BASE_PATH . '/' . $relDir;
        $pubDir = BASE_PATH . '/public/' . $relDir;
        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }
        if (!is_dir($pubDir)) {
            mkdir($pubDir, 0755, true);
        }
        $fileName = basename($srcPath);
        copy($srcPath, $absDir . '/' . $fileName);
        copy($srcPath, $pubDir . '/' . $fileName);
        $this->cleanupFiles[] = $absDir . '/' . $fileName;
        $this->cleanupFiles[] = $pubDir . '/' . $fileName;
        return $relDir . '/' . $fileName;
    }

    /**
     * @param array<int, array{text: string, x: int, y: int}> $markers
     */
    private function makeTempPdf(string $prefix, array $markers): string {
        $pdfPath = sys_get_temp_dir() . '/signet_' . $prefix . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdfPath;
        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $pdfEsc = str_replace('\\', '/', $pdfPath);
        $markersJson = json_encode($markers, JSON_UNESCAPED_SLASHES);

        $js = <<<JS
const fs = require('fs');
const { PDFDocument, StandardFonts, rgb } = require('{$pdfLibPath}');
(async () => {
    const doc = await PDFDocument.create();
    const page = doc.addPage([595.28, 841.89]);
    const font = await doc.embedFont(StandardFonts.Helvetica);
    page.drawText('Dokumen Uji Pengajuan Langsung Dosen', { x: 60, y: 760, size: 14, font, color: rgb(0, 0, 0) });
    const markers = {$markersJson};
    for (const m of markers) {
        page.drawText(m.text, { x: m.x, y: m.y, size: 11, font, color: rgb(0, 0, 0) });
    }
    fs.writeFileSync('{$pdfEsc}', await doc.save());
})().catch((err) => { console.error(err); process.exit(1); });
JS;
        $tmpJs = sys_get_temp_dir() . '/signet_gen_' . bin2hex(random_bytes(4)) . '.js';
        $this->cleanupFiles[] = $tmpJs;
        file_put_contents($tmpJs, $js);
        $out = [];
        $code = 0;
        exec('node ' . escapeshellarg($tmpJs) . ' 2>&1', $out, $code);
        if ($code !== 0) {
            throw new RuntimeException('Gagal membuat PDF uji: ' . implode("\n", $out));
        }
        return $pdfPath;
    }
}
