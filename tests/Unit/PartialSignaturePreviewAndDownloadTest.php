<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\PdfSigner;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

class PartialSignaturePreviewAndDownloadTest {
    private PDO $db;
    private array $cleanupDocIds = [];
    private array $cleanupFiles = [];

    public function __construct() {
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
            'testPartialSignaturePreviewDownloadAndVersionSelectorAcrossAllPortals',
            'testStaffPengajuanSayaDetailShowsPartialSignaturePreviewAndVersionSelector',
            'testSignedDocumentOnDosenDetailIsNotClassifiedAsPartiallySigned',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
        $this->cleanupFiles = [];
    }

    private function tearDown(): void {
        if (!empty($this->cleanupDocIds)) {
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

    private function assert(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function createTestPdfWithMarkers(string $outputPath, array $markers): void {
        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $itemsJson = json_encode($markers, JSON_UNESCAPED_UNICODE);
        $outEsc = str_replace('\\', '/', $outputPath);
        $js = <<<JS
const fs = require('fs');
const { PDFDocument, StandardFonts } = require('{$pdfLibPath}');
(async () => {
    const doc = await PDFDocument.create();
    const page = doc.addPage([595, 842]);
    const font = await doc.embedFont(StandardFonts.Helvetica);
    const items = {$itemsJson};
    for (const item of items) {
        page.drawText(item.text, { x: item.x, y: item.y, size: 11, font });
    }
    fs.writeFileSync('{$outEsc}', await doc.save());
})().catch(e => { console.error(e); process.exit(1); });
JS;
        $tmpJs = sys_get_temp_dir() . '/signet_pdf_gen_' . bin2hex(random_bytes(4)) . '.js';
        file_put_contents($tmpJs, $js);
        $cmd = 'node ' . escapeshellarg($tmpJs) . ' 2>&1';
        $out = [];
        $code = 0;
        exec($cmd, $out, $code);
        @unlink($tmpJs);
        if ($code !== 0 || !is_file($outputPath)) {
            throw new RuntimeException('Gagal membuat PDF uji: ' . implode("\n", $out));
        }
    }

    private function ensurePenandatanganCredential(int $userId): void {
        $stmt = $this->db->prepare("SELECT user_id, signature_image FROM user_signature_credentials WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['signature_image'])) {
            return;
        }
        $sigRel = 'storage/signatures/test_partial_' . $userId . '.png';
        $sigAbs = BASE_PATH . '/' . $sigRel;
        if (!is_dir(dirname($sigAbs))) {
            mkdir(dirname($sigAbs), 0775, true);
        }
        if (!is_file($sigAbs)) {
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
            file_put_contents($sigAbs, $png);
            $this->cleanupFiles[] = $sigAbs;
        }
        if ($row) {
            $this->db->prepare("UPDATE user_signature_credentials SET signature_image = :img, pin_hash = :pin WHERE user_id = :uid")
                ->execute(['img' => $sigRel, 'pin' => password_hash('123456', PASSWORD_DEFAULT), 'uid' => $userId]);
        } else {
            $this->db->prepare("INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash) VALUES (:uid, :img, :pin)")
                ->execute(['uid' => $userId, 'img' => $sigRel, 'pin' => password_hash('123456', PASSWORD_DEFAULT)]);
        }
    }

    private function runIsolatedEndpoint(string $phpSnippet): array {
        $res = IsolatedPhpRunner::run($phpSnippet);
        if (($res['code'] ?? 1) !== 0) {
            throw new RuntimeException('Isolated endpoint gagal (code ' . ($res['code'] ?? 1) . '): ' . ($res['stderr'] ?: $res['stdout'] ?: 'unknown'));
        }
        return $res;
    }

    public function testPartialSignaturePreviewDownloadAndVersionSelectorAcrossAllPortals(): void {
        $subCode = 'TEST-PARTIAL-' . bin2hex(random_bytes(4));
        $relDraftPath = 'uploads/documents/test_partial_draft_' . bin2hex(random_bytes(4)) . '.pdf';
        $absDraftPath = BASE_PATH . '/public/' . $relDraftPath;
        $this->cleanupFiles[] = $absDraftPath;

        $this->createTestPdfWithMarkers($absDraftPath, [
            ['text' => 'Dokumen Uji Parsial', 'x' => 80, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 120, 'y' => 450],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 450],
        ]);
        $draftBytes = file_get_contents($absDraftPath);
        $this->assert($draftBytes !== false && strlen($draftBytes) > 100, 'Draft PDF harus valid.');

        $studentId = 1;
        $staffId = 2;
        $penandatangan1Id = 3;
        $penandatangan2Id = 4;
        $this->ensurePenandatanganCredential($penandatangan1Id);

        $routeSteps = [
            [
                'step_order'       => 1,
                'approver_user_id' => $penandatangan1Id,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
            ],
            [
                'step_order'       => 2,
                'approver_user_id' => $penandatangan2Id,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
            ],
        ];

        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Pratinjau Parsial Lintas Portal',
                'subject'                    => 'Uji Parsial',
                'document_type_id'           => 2,
                'created_by'                 => $studentId,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => $studentId,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'draft',
            ],
            $routeSteps,
            $studentId,
            $relDraftPath,
            (int) filesize($absDraftPath)
        );
        $this->cleanupDocIds[] = $docId;

        $this->db->prepare("UPDATE document_approval_steps SET signature_marker = '{{ttd_1}}' WHERE document_id = :id AND step_order = 1")
            ->execute(['id' => $docId]);
        $this->db->prepare("UPDATE document_approval_steps SET signature_marker = '{{ttd_2}}' WHERE document_id = :id AND step_order = 2")
            ->execute(['id' => $docId]);

        DocumentWorkflow::submitDraft($docId, $studentId);
        DocumentWorkflow::forwardByStaff($docId, $staffId, null, 'Diteruskan ke penandatangan 1');

        // Penandatangan #1 menandatangani (tahap antara)
        DocumentWorkflow::signStep($docId, 1, $penandatangan1Id, 'password123', hash('sha256', $subCode . '-S1'), [
            'decision_note' => 'TTD Tahap 1',
        ]);

        // 1. Pastikan tabel document_versions TIDAK bertambah baris baru (tetap 1 baris v1)
        $versions = (new DocumentVersion())->getByDocumentId($docId);
        $this->assert(count($versions) === 1, 'Tabel document_versions tidak boleh bertambah baris baru saat intermediate signing.');
        $this->assert((int) ($versions[0]['version_number'] ?? 0) === 1, 'Versi historis harus tetap v1.');

        $stmtDoc = $this->db->prepare('SELECT status, file_path FROM documents WHERE id = :id');
        $stmtDoc->execute(['id' => $docId]);
        $docRow = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        $this->assert(($docRow['status'] ?? '') === 'waiting_signature', 'Status dokumen harus waiting_signature.');
        $partialRelPath = (string) ($docRow['file_path'] ?? '');
        $this->assert($partialRelPath !== '' && $partialRelPath !== $relDraftPath, 'file_path aktif harus berbeda dari draf v1.');
        $partialAbsPath = resolve_stored_file_path($partialRelPath);
        $this->assert($partialAbsPath !== null && is_file($partialAbsPath), 'Berkas bertanda tangan parsial harus ada di disk.');
        $this->cleanupFiles[] = $partialAbsPath;
        $partialBytes = file_get_contents($partialAbsPath);
        $this->assert($partialBytes !== false && $partialBytes !== $draftBytes, 'Konten PDF parsial harus berbeda dari draf v1.');

        // 2. Portal Mahasiswa: Document::getDetailById & MyDocumentController::detail + download
        $mhsDoc = (new Document())->getDetailById($docId, $studentId);
        $this->assert($mhsDoc !== null, 'Mahasiswa harus dapat melihat detail dokumen.');
        $this->assert(($mhsDoc['file_path'] ?? '') === $partialRelPath, 'Document::getDetailById harus mengembalikan file_path aktif bertanda tangan parsial.');

        $mhsDetailRes = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$studentId}, 'user_role' => 'mahasiswa', 'role' => 'mahasiswa', 'user' => ['id' => {$studentId}, 'role' => 'mahasiswa']];
            \$_GET = []; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Mahasiswa\\MyDocumentController())->detail(\$req, \$res, '{$docId}');
        ");
        $mhsHtml = (string) $mhsDetailRes['stdout'];
        $this->assert(str_contains($mhsHtml, 'id="studentDocVersionSelect"'), 'Mahasiswa detail harus menampilkan dropdown Versi Berkas saat bertanda tangan parsial.');
        $this->assert(str_contains($mhsHtml, 'Dokumen Terkini (Tanda Tangan Parsial)'), 'Dropdown Mahasiswa harus memiliki opsi Dokumen Terkini (Tanda Tangan Parsial).');
        $this->assert(str_contains($mhsHtml, 'v1 — Pengajuan Awal'), 'Dropdown Mahasiswa harus tetap menyertakan versi historis v1.');
        $this->assert(
            str_contains($mhsHtml, 'id="studentDocPreviewIframe" src="' . base_url('/my-documents/' . $docId . '/download?inline=1') . '#toolbar=1&navpanes=0"'),
            'Iframe bawaan Mahasiswa harus memuat endpoint tanpa parameter version=.'
        );
        $this->assert(
            str_contains($mhsHtml, 'id="studentDocDownloadPdfBtn" href="' . base_url('/my-documents/' . $docId . '/download') . '"'),
            'Tombol unduh bawaan Mahasiswa tidak boleh memaksa parameter version= maupun inline=1.'
        );

        $mhsDefaultDownload = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$studentId}, 'user_role' => 'mahasiswa', 'role' => 'mahasiswa', 'user' => ['id' => {$studentId}, 'role' => 'mahasiswa']];
            \$_GET = ['inline' => '1']; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Mahasiswa\\MyDocumentController())->download(\$req, \$res, '{$docId}');
        ");
        $this->assert($mhsDefaultDownload['stdout'] === $partialBytes, 'Unduh/pratinjau bawaan Mahasiswa harus menyajikan berkas bertanda tangan parsial.');

        $mhsV1Download = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$studentId}, 'user_role' => 'mahasiswa', 'role' => 'mahasiswa', 'user' => ['id' => {$studentId}, 'role' => 'mahasiswa']];
            \$_GET = ['inline' => '1', 'version' => '1']; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Mahasiswa\\MyDocumentController())->download(\$req, \$res, '{$docId}');
        ");
        $this->assert($mhsV1Download['stdout'] === $draftBytes, 'Unduh/pratinjau Mahasiswa dengan ?version=1 harus tetap menyajikan draf v1.');

        // 3. Portal Dosen (Penandatangan #2): ActionController::signatureDetail + detailPdf
        $dosenDetailRes = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$penandatangan2Id}, 'user_role' => 'dosen', 'role' => 'dosen', 'user' => ['id' => {$penandatangan2Id}, 'role' => 'dosen']];
            \$_GET = []; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Dosen\\ActionController())->signatureDetail(\$req, \$res, '{$docId}');
        ");
        $dosenHtml = (string) $dosenDetailRes['stdout'];
        $this->assert(str_contains($dosenHtml, 'id="dosenDocVersionSelect"'), 'Dosen detail harus menampilkan dropdown Versi Berkas saat bertanda tangan parsial.');
        $this->assert(str_contains($dosenHtml, 'Dokumen Terkini (Tanda Tangan Parsial)'), 'Dropdown Dosen harus memiliki opsi Dokumen Terkini (Tanda Tangan Parsial).');
        $this->assert(str_contains($dosenHtml, 'v1 — Pengajuan Awal'), 'Dropdown Dosen harus tetap menyertakan versi historis v1.');
        $this->assert(
            str_contains($dosenHtml, '/dosen/perlu-tindakan/tanda-tangan/' . $docId . '/pdf#toolbar=1&navpanes=0'),
            'Iframe & tautan unduh bawaan Dosen harus memuat endpoint PDF tanpa parameter ?v=.'
        );

        $dosenDefaultPdf = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$penandatangan2Id}, 'user_role' => 'dosen', 'role' => 'dosen', 'user' => ['id' => {$penandatangan2Id}, 'role' => 'dosen']];
            \$_GET = []; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Dosen\\ActionController())->detailPdf(\$req, \$res, 'tanda-tangan', '{$docId}');
        ");
        $this->assert($dosenDefaultPdf['stdout'] === $partialBytes, 'detailPdf bawaan Dosen (tanpa ?v=) harus menyajikan berkas bertanda tangan parsial.');

        $dosenV1Pdf = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$penandatangan2Id}, 'user_role' => 'dosen', 'role' => 'dosen', 'user' => ['id' => {$penandatangan2Id}, 'role' => 'dosen']];
            \$_GET = ['v' => '1']; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Dosen\\ActionController())->detailPdf(\$req, \$res, 'tanda-tangan', '{$docId}');
        ");
        $this->assert($dosenV1Pdf['stdout'] === $draftBytes, 'detailPdf Dosen dengan ?v=1 harus tetap menyajikan draf v1.');

        // 4. Portal Staff TU (Antrean/Arsip): DocumentQueueController::detail + preview + download
        $staffDetailRes = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$staffId}, 'user_role' => 'staff_tu', 'role' => 'staff_tu', 'user' => ['id' => {$staffId}, 'role' => 'staff_tu']];
            \$_GET = []; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Staff\\DocumentQueueController())->detail(\$req, \$res, '{$docId}');
        ");
        $staffHtml = (string) $staffDetailRes['stdout'];
        $this->assert(str_contains($staffHtml, 'id="docVersionSelect"'), 'Staff detail harus menampilkan dropdown Versi Berkas saat bertanda tangan parsial.');
        $this->assert(str_contains($staffHtml, 'Dokumen Terkini (Tanda Tangan Parsial)'), 'Dropdown Staff harus memiliki opsi Dokumen Terkini (Tanda Tangan Parsial).');
        $this->assert(str_contains($staffHtml, 'v1 — Pengajuan Awal'), 'Dropdown Staff harus tetap menyertakan versi historis v1.');
        $this->assert(
            str_contains($staffHtml, 'src="' . base_url('/documents/preview/' . $docId) . '"'),
            'Iframe Staff harus memuat endpoint pratinjau bawaan tanpa ?v=.'
        );
        $this->assert(
            str_contains($staffHtml, 'href="' . base_url('/documents/download/' . $docId) . '" id="btnPreviewDownload"'),
            'Tombol unduh Staff harus memuat endpoint unduh bawaan tanpa ?v=.'
        );

        $staffDefaultPreview = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$staffId}, 'user_role' => 'staff_tu', 'role' => 'staff_tu', 'user' => ['id' => {$staffId}, 'role' => 'staff_tu']];
            \$_GET = []; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Staff\\DocumentQueueController())->preview(\$req, \$res, '{$docId}');
        ");
        $this->assert($staffDefaultPreview['stdout'] === $partialBytes, 'Preview bawaan Staff (tanpa ?v=) harus menyajikan berkas bertanda tangan parsial.');

        $staffDefaultDownload = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$staffId}, 'user_role' => 'staff_tu', 'role' => 'staff_tu', 'user' => ['id' => {$staffId}, 'role' => 'staff_tu']];
            \$_GET = []; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Staff\\DocumentQueueController())->download(\$req, \$res, '{$docId}');
        ");
        $this->assert($staffDefaultDownload['stdout'] === $partialBytes, 'Download bawaan Staff (tanpa ?v=) harus menyajikan berkas bertanda tangan parsial.');

        $staffV1Preview = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$staffId}, 'user_role' => 'staff_tu', 'role' => 'staff_tu', 'user' => ['id' => {$staffId}, 'role' => 'staff_tu']];
            \$_GET = ['v' => '1']; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Staff\\DocumentQueueController())->preview(\$req, \$res, '{$docId}');
        ");
        $this->assert($staffV1Preview['stdout'] === $draftBytes, 'Preview Staff dengan ?v=1 harus tetap menyajikan draf v1.');

        $staffV1Download = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$staffId}, 'user_role' => 'staff_tu', 'role' => 'staff_tu', 'user' => ['id' => {$staffId}, 'role' => 'staff_tu']];
            \$_GET = ['v' => '1']; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Staff\\DocumentQueueController())->download(\$req, \$res, '{$docId}');
        ");
        $this->assert($staffV1Download['stdout'] === $draftBytes, 'Download Staff dengan ?v=1 harus tetap menyajikan draf v1.');
    }

    public function testStaffPengajuanSayaDetailShowsPartialSignaturePreviewAndVersionSelector(): void {
        $subCode = 'TEST-SP-PARTIAL-' . bin2hex(random_bytes(4));
        $relDraftPath = 'uploads/documents/test_sp_partial_' . bin2hex(random_bytes(4)) . '.pdf';
        $absDraftPath = BASE_PATH . '/public/' . $relDraftPath;
        $this->cleanupFiles[] = $absDraftPath;

        $this->createTestPdfWithMarkers($absDraftPath, [
            ['text' => 'Pengajuan Staff Parsial', 'x' => 80, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 120, 'y' => 450],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 450],
        ]);

        $staffId = 2;
        $penandatangan1Id = 3;
        $penandatangan2Id = 4;
        $this->ensurePenandatanganCredential($penandatangan1Id);

        $routeSteps = [
            [
                'step_order'       => 1,
                'approver_user_id' => $penandatangan1Id,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
            ],
            [
                'step_order'       => 2,
                'approver_user_id' => $penandatangan2Id,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
            ],
        ];

        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Pengajuan Saya Parsial',
                'subject'                    => 'Uji Pengajuan Staff',
                'document_type_id'           => 2,
                'created_by'                 => $staffId,
                'applicant_type'             => 'unit_internal',
                'applicant_user_id'          => $staffId,
                'applicant_academic_unit_id' => 1,
                'route_type'                 => 'pejabat',
                'status'                     => 'waiting_signature',
            ],
            $routeSteps,
            $staffId,
            $relDraftPath,
            (int) filesize($absDraftPath)
        );
        $this->cleanupDocIds[] = $docId;

        $this->db->prepare("UPDATE document_approval_steps SET signature_marker = '{{ttd_1}}' WHERE document_id = :id AND step_order = 1")
            ->execute(['id' => $docId]);
        $this->db->prepare("UPDATE document_approval_steps SET signature_marker = '{{ttd_2}}' WHERE document_id = :id AND step_order = 2")
            ->execute(['id' => $docId]);

        DocumentWorkflow::signStep($docId, 1, $penandatangan1Id, 'password123', hash('sha256', $subCode . '-S1'), [
            'decision_note' => 'TTD Tahap 1',
        ]);

        $stmtDoc = $this->db->prepare('SELECT file_path FROM documents WHERE id = :id');
        $stmtDoc->execute(['id' => $docId]);
        $partialRelPath = (string) $stmtDoc->fetchColumn();
        $partialAbsPath = resolve_stored_file_path($partialRelPath);
        if ($partialAbsPath) {
            $this->cleanupFiles[] = $partialAbsPath;
        }

        $spDetailRes = $this->runIsolatedEndpoint("
            \$_SESSION = ['user_id' => {$staffId}, 'user_role' => 'staff_tu', 'role' => 'staff_tu', 'user' => ['id' => {$staffId}, 'role' => 'staff_tu']];
            \$_GET = []; \$_POST = [];
            \$req = new \\Core\\Request();
            \$res = new \\Core\\Response();
            (new \\App\\Controllers\\Staff\\PengajuanSayaController())->detail(\$req, \$res, '{$docId}');
        ");
        $spHtml = (string) $spDetailRes['stdout'];
        $this->assert(str_contains($spHtml, 'id="spdDocVersionSelect"'), 'Pengajuan Saya detail harus menampilkan dropdown Versi Berkas saat bertanda tangan parsial.');
        $this->assert(str_contains($spHtml, 'Dokumen Terkini (Tanda Tangan Parsial)'), 'Dropdown Pengajuan Saya harus memiliki opsi Dokumen Terkini (Tanda Tangan Parsial).');
        $this->assert(str_contains($spHtml, 'v1 — '), 'Dropdown Pengajuan Saya harus menyertakan versi historis v1.');
        $this->assert(str_contains($spHtml, basename($partialRelPath)), 'Metadata file Pengajuan Saya harus menampilkan nama file berkas parsial terkini.');
    }

    public function testSignedDocumentOnDosenDetailIsNotClassifiedAsPartiallySigned(): void {
        $subCode = 'TEST-SIGNED-DOSEN-' . bin2hex(random_bytes(4));
        $relDraftPath = 'uploads/documents/test_signed_dosen_draft_' . bin2hex(random_bytes(4)) . '.pdf';
        $absDraftPath = BASE_PATH . '/public/' . $relDraftPath;
        $this->cleanupFiles[] = $absDraftPath;

        $this->createTestPdfWithMarkers($absDraftPath, [
            ['text' => 'Dokumen Uji Final Dosen', 'x' => 80, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 120, 'y' => 450],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 450],
        ]);

        $studentId = 1;
        $staffId = 2;
        $penandatangan1Id = 3;
        $penandatangan2Id = 4;
        $this->ensurePenandatanganCredential($penandatangan1Id);

        $routeSteps = [
            [
                'step_order'       => 1,
                'approver_user_id' => $penandatangan1Id,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
            ],
            [
                'step_order'       => 2,
                'approver_user_id' => $penandatangan2Id,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
            ],
        ];

        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Dokumen Final pada Detail Dosen',
                'subject'                    => 'Uji Final Dosen',
                'document_type_id'           => 2,
                'created_by'                 => $studentId,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => $studentId,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'draft',
            ],
            $routeSteps,
            $studentId,
            $relDraftPath,
            (int) filesize($absDraftPath)
        );
        $this->cleanupDocIds[] = $docId;

        $this->db->prepare("UPDATE document_approval_steps SET signature_marker = '{{ttd_1}}' WHERE document_id = :id AND step_order = 1")
            ->execute(['id' => $docId]);
        $this->db->prepare("UPDATE document_approval_steps SET signature_marker = '{{ttd_2}}' WHERE document_id = :id AND step_order = 2")
            ->execute(['id' => $docId]);

        DocumentWorkflow::submitDraft($docId, $studentId);
        DocumentWorkflow::forwardByStaff($docId, $staffId, null, 'Diteruskan ke penandatangan 1');

        // Penandatangan #1 menandatangani (tahap antara)
        DocumentWorkflow::signStep($docId, 1, $penandatangan1Id, 'password123', hash('sha256', $subCode . '-S1'), [
            'decision_note' => 'TTD Tahap 1',
        ]);

        // Simulasikan dokumen sudah berstatus final 'signed' meskipun file_path aktif berbeda dari draf v1
        $this->db->prepare("UPDATE documents SET status = 'signed', updated_at = NOW() WHERE id = :id")
            ->execute(['id' => $docId]);

        $dosenDashboard = new \App\Models\DosenDashboard();
        $dosenDoc = $dosenDashboard->findDetailForUser('tanda_tangan', $docId, $penandatangan1Id);
        $this->assert($dosenDoc !== null, 'DosenDashboard::findDetailForUser harus menemukan dokumen.');
        $this->assert(($dosenDoc['document_status'] ?? '') === 'signed', 'document_status harus bernilai signed.');
        $this->assert(($dosenDoc['raw_status'] ?? '') === 'signed', 'DosenDashboard::findDetailForUser harus menyertakan raw_status = signed.');

        $versions = (new DocumentVersion())->getByDocumentId($docId);
        $this->assert(
            !DocumentVersion::isPartiallySigned($this->db, $dosenDoc, $versions),
            'Dokumen berstatus final signed pada DosenDashboard tidak boleh diklasifikasikan sebagai tanda tangan parsial.'
        );
    }
}
