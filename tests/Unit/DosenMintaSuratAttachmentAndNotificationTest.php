<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\FileUpload;
use App\Models\DocumentType;
use App\Models\PermintaanDosen;
use Core\Database;
use PDO;
use PharData;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

/**
 * Ticket 03: Validasi Lampiran Eksplisit & Pengiriman Notifikasi ke Staff TU Unit Tujuan
 */
class DosenMintaSuratAttachmentAndNotificationTest {
    private PDO $db;
    private array $createdDocTypeIds = [];
    private array $createdTicketIds = [];
    private array $createdLecturers = [];
    private array $createdStaff = [];
    private array $createdExtraUsers = [];
    private array $createdUnitIds = [];
    private array $createdTempFiles = [];
    private array $createdStorageFiles = [];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $methods = [
            'testStoreRejectsOverLimitOversizeDisallowedExtAndSpoofedAttachmentsWithoutPartialState',
            'testStoreAcceptsValidPdfDocxXlsxDocXlsAttachmentsAndPersistsFilesAndDbRows',
            'testCreateViewDisplaysAllValidationErrorsForNonAjaxAndMapsAllKeysInAjaxJs',
            'testCreateRequestNotifiesAllActiveTargetUnitStaffAndFallsBackToParentJurusanWithoutCrossJurusanLeak',
        ];

        $results = [];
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
        $this->createdDocTypeIds = [];
        $this->createdTicketIds = [];
        $this->createdLecturers = [];
        $this->createdStaff = [];
        $this->createdExtraUsers = [];
        $this->createdUnitIds = [];
        $this->createdTempFiles = [];
        $this->createdStorageFiles = [];
    }

    private function tearDown(): void {
        foreach ($this->createdTempFiles as $f) {
            if (is_string($f) && is_file($f)) {
                @unlink($f);
            }
        }
        foreach ($this->createdStorageFiles as $f) {
            if (is_string($f) && is_file($f)) {
                @unlink($f);
            }
        }

        $userIds = array_values(array_unique(array_merge(
            array_map(static fn(array $l): int => $l['user_id'], $this->createdLecturers),
            array_map(static fn(array $s): int => $s['user_id'], $this->createdStaff),
            $this->createdExtraUsers
        )));

        TestDbCleanup::runInMaintenance($this->db, function (PDO $pdo) use ($userIds): void {
            $ticketIds = $this->createdTicketIds;
            if ($userIds !== []) {
                $uPh = implode(',', array_fill(0, count($userIds), '?'));
                $stmtU = $pdo->prepare("SELECT id FROM permintaan_dosen WHERE requester_id IN ({$uPh})");
                $stmtU->execute($userIds);
                $ticketIds = array_merge($ticketIds, array_map('intval', $stmtU->fetchAll(PDO::FETCH_COLUMN)));
            }
            if ($this->createdDocTypeIds !== []) {
                $dtPh = implode(',', array_fill(0, count($this->createdDocTypeIds), '?'));
                $stmtDt = $pdo->prepare("SELECT id FROM permintaan_dosen WHERE document_type_id IN ({$dtPh})");
                $stmtDt->execute($this->createdDocTypeIds);
                $ticketIds = array_merge($ticketIds, array_map('intval', $stmtDt->fetchAll(PDO::FETCH_COLUMN)));
            }
            $ticketIds = array_values(array_unique(array_filter($ticketIds, static fn(int $id): bool => $id > 0)));
            if ($ticketIds !== []) {
                $tPh = implode(',', array_fill(0, count($ticketIds), '?'));
                $stmtPaths = $pdo->prepare("SELECT file_path FROM lampiran_permintaan_dosen WHERE request_id IN ({$tPh})");
                $stmtPaths->execute($ticketIds);
                foreach ($stmtPaths->fetchAll(PDO::FETCH_COLUMN) as $relPath) {
                    FileUpload::deleteStoredFile((string) $relPath);
                }
                $pdo->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$tPh})")->execute($ticketIds);
                $pdo->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$tPh})")->execute($ticketIds);
            }

            if ($userIds !== []) {
                $uPh = implode(',', array_fill(0, count($userIds), '?'));
                $pdo->prepare("DELETE FROM notifications WHERE user_id IN ({$uPh})")->execute($userIds);
                $pdo->prepare("DELETE FROM audit_logs WHERE user_id IN ({$uPh})")->execute($userIds);
            }
            $pdo->exec("DELETE FROM notifications WHERE message LIKE '%PMT-%' AND title = 'Permintaan Surat Baru dari Dosen' AND created_at >= NOW() - INTERVAL '5 minutes'");

            if ($this->createdDocTypeIds !== []) {
                $dtPh = implode(',', array_fill(0, count($this->createdDocTypeIds), '?'));
                $pdo->prepare("DELETE FROM document_types WHERE id IN ({$dtPh})")->execute($this->createdDocTypeIds);
            }

            if ($this->createdUnitIds !== []) {
                $unPh = implode(',', array_fill(0, count($this->createdUnitIds), '?'));
                $pdo->prepare("UPDATE academic_units SET admin_user_id = NULL WHERE id IN ({$unPh})")->execute($this->createdUnitIds);
            }

            foreach ($this->createdLecturers as $fixture) {
                $pdo->prepare('DELETE FROM lecturer_affiliations WHERE lecturer_id = ?')->execute([$fixture['lecturer_id']]);
                $pdo->prepare('DELETE FROM lecturers WHERE id = ?')->execute([$fixture['lecturer_id']]);
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$fixture['user_id']]);
            }

            foreach ($this->createdStaff as $sFixture) {
                $pdo->prepare('DELETE FROM staff WHERE id = ?')->execute([$sFixture['staff_id']]);
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$sFixture['user_id']]);
            }

            if ($this->createdExtraUsers !== []) {
                $euPh = implode(',', array_fill(0, count($this->createdExtraUsers), '?'));
                $pdo->prepare("DELETE FROM users WHERE id IN ({$euPh})")->execute($this->createdExtraUsers);
            }

            foreach (array_reverse($this->createdUnitIds) as $unitId) {
                $pdo->prepare('DELETE FROM academic_units WHERE id = ?')->execute([$unitId]);
            }
        });

        $this->createdDocTypeIds = [];
        $this->createdTicketIds = [];
        $this->createdLecturers = [];
        $this->createdStaff = [];
        $this->createdExtraUsers = [];
        $this->createdUnitIds = [];
        $this->createdTempFiles = [];
        $this->createdStorageFiles = [];
    }

    public function testStoreRejectsOverLimitOversizeDisallowedExtAndSpoofedAttachmentsWithoutPartialState(): void {
        $dosen = $this->createLecturerFixture(1);
        $tag = bin2hex(random_bytes(3));
        $docTypeId = $this->insertDocType("Uji Lampiran {$tag}", "UJI-ATT-{$tag}", 'pejabat', 'jurusan', 1, 1);

        $basePost = [
            'document_type_id'        => (string) $docTypeId,
            'target_recipient'        => 'Mitra Lampiran',
            'purpose'                 => 'Uji penolakan lampiran tidak valid',
            'needed_by'               => date('Y-m-d', strtotime('+3 days')),
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Informatika dan Komputer',
            'target_academic_unit_id' => '1',
        ];

        $storageDir = BASE_PATH . '/storage/uploads/permintaan_dosen';
        $beforeFiles = $this->listDirFiles($storageDir);

        // A. Lebih dari 5 file (6 PDF valid) -> ditolak 422
        $sixPdfs = [];
        for ($i = 1; $i <= 6; $i++) {
            $sixPdfs[] = [
                'name'     => "lampiran_{$i}.pdf",
                'tmp_name' => $this->createValidPdfFile(),
                'error'    => UPLOAD_ERR_OK,
            ];
        }
        $resOverLimit = $this->invokeStore($dosen['user_id'], $basePost, $this->buildMultiFilesArray($sixPdfs));
        $this->assertSame(422, $resOverLimit['status'], 'Lebih dari 5 berkas lampiran harus ditolak dengan HTTP 422.');
        $this->assertTrue(!empty($resOverLimit['body']['errors']['attachments']), 'Penolakan >5 berkas harus mengisi errors.attachments.');
        $this->assertZeroTicketsForRequester($dosen['user_id'], 'Lebih dari 5 berkas tidak boleh membuat tiket.');

        // B. Ukuran > 10 MB -> ditolak 422
        $oversizePdf = $this->createTempFile('oversize_', '.pdf', "%PDF-1.4\n" . str_repeat('A', 10 * 1024 * 1024 + 512) . "\n%%EOF\n");
        $resOversize = $this->invokeStore($dosen['user_id'], $basePost, $this->buildMultiFilesArray([
            ['name' => 'kebesaran.pdf', 'tmp_name' => $oversizePdf, 'error' => UPLOAD_ERR_OK],
        ]));
        $this->assertSame(422, $resOversize['status'], 'Lampiran > 10 MB harus ditolak dengan HTTP 422.');
        $this->assertTrue(!empty($resOversize['body']['errors']['attachments']), 'Penolakan >10 MB harus mengisi errors.attachments.');
        $this->assertZeroTicketsForRequester($dosen['user_id'], 'Lampiran >10 MB tidak boleh membuat tiket.');

        // C. Kode error upload PHP (UPLOAD_ERR_INI_SIZE) -> ditolak 422
        $resUploadErr = $this->invokeStore($dosen['user_id'], $basePost, $this->buildMultiFilesArray([
            ['name' => 'gagal_ini.pdf', 'tmp_name' => '', 'size' => 0, 'error' => UPLOAD_ERR_INI_SIZE],
        ]));
        $this->assertSame(422, $resUploadErr['status'], 'UPLOAD_ERR_INI_SIZE harus ditolak dengan HTTP 422.');
        $this->assertTrue(!empty($resUploadErr['body']['errors']['attachments']), 'UPLOAD_ERR_INI_SIZE harus mengisi errors.attachments.');
        $this->assertZeroTicketsForRequester($dosen['user_id'], 'UPLOAD_ERR_INI_SIZE tidak boleh membuat tiket.');

        // D. Ekstensi tidak diizinkan (.php berisi header PDF) -> ditolak 422
        $phpDisguised = $this->createTempFile('shell_', '.php', "%PDF-1.4\n<?php echo 'x'; ?>\n%%EOF\n");
        $resBadExt = $this->invokeStore($dosen['user_id'], $basePost, $this->buildMultiFilesArray([
            ['name' => 'evil.php', 'tmp_name' => $phpDisguised, 'error' => UPLOAD_ERR_OK],
        ]));
        $this->assertSame(422, $resBadExt['status'], 'Ekstensi .php harus ditolak dengan HTTP 422.');
        $this->assertTrue(!empty($resBadExt['body']['errors']['attachments']), 'Ekstensi .php harus mengisi errors.attachments.');
        $this->assertZeroTicketsForRequester($dosen['user_id'], 'Ekstensi terlarang tidak boleh membuat tiket.');

        // E. Spoofed MIME & struktur tidak valid (pdf, docx, xlsx, doc, xls, dan campuran valid+spoofed)
        $spoofedCases = [
            'fake_pdf'        => ['name' => 'palsu.pdf', 'tmp_name' => $this->createTempFile('fpdf_', '.pdf', 'Ini teks biasa bukan PDF'), 'error' => UPLOAD_ERR_OK],
            'fake_docx_txt'   => ['name' => 'palsu.docx', 'tmp_name' => $this->createTempFile('fdocx_', '.docx', 'Ini teks biasa bukan DOCX'), 'error' => UPLOAD_ERR_OK],
            'fake_docx_zip'   => ['name' => 'zip_bukan_docx.docx', 'tmp_name' => $this->createZipWithExtension('.docx', ['other/file.txt' => 'hello']), 'error' => UPLOAD_ERR_OK],
            'fake_xlsx_txt'   => ['name' => 'palsu.xlsx', 'tmp_name' => $this->createTempFile('fxlsx_', '.xlsx', 'Ini teks biasa bukan XLSX'), 'error' => UPLOAD_ERR_OK],
            'fake_xlsx_zip'   => ['name' => 'zip_bukan_xlsx.xlsx', 'tmp_name' => $this->createZipWithExtension('.xlsx', ['other/file.txt' => 'hello']), 'error' => UPLOAD_ERR_OK],
            'fake_xlsx_docx'  => ['name' => 'docx_disguised.xlsx', 'tmp_name' => $this->createZipWithExtension('.xlsx', ['[Content_Types].xml' => '<Types/>', 'word/document.xml' => '<w:document/>']), 'error' => UPLOAD_ERR_OK],
            'fake_doc_txt'    => ['name' => 'palsu.doc', 'tmp_name' => $this->createTempFile('fdoc_', '.doc', 'Ini teks biasa bukan DOC'), 'error' => UPLOAD_ERR_OK],
            'fake_xls_txt'    => ['name' => 'palsu.xls', 'tmp_name' => $this->createTempFile('fxls_', '.xls', 'Ini teks biasa bukan XLS'), 'error' => UPLOAD_ERR_OK],
        ];
        foreach ($spoofedCases as $label => $entry) {
            $resSpoof = $this->invokeStore($dosen['user_id'], $basePost, $this->buildMultiFilesArray([$entry]));
            $this->assertSame(422, $resSpoof['status'], "Kasus {$label} harus ditolak dengan HTTP 422.");
            $this->assertTrue(!empty($resSpoof['body']['errors']['attachments']), "Kasus {$label} harus mengisi errors.attachments.");
            $this->assertZeroTicketsForRequester($dosen['user_id'], "Kasus {$label} tidak boleh membuat tiket.");
        }

        // Campuran 1 PDF valid + 1 XLSX palsu -> seluruh pengajuan gagal, zero partial state
        $resMixed = $this->invokeStore($dosen['user_id'], $basePost, $this->buildMultiFilesArray([
            ['name' => 'valid_pertama.pdf', 'tmp_name' => $this->createValidPdfFile(), 'error' => UPLOAD_ERR_OK],
            ['name' => 'palsu_kedua.xlsx', 'tmp_name' => $this->createTempFile('mix_', '.xlsx', 'bukan xlsx'), 'error' => UPLOAD_ERR_OK],
        ]));
        $this->assertSame(422, $resMixed['status'], 'Campuran berkas valid + spoofed harus ditolak seluruhnya (422).');
        $this->assertTrue(!empty($resMixed['body']['errors']['attachments']), 'Campuran berkas valid + spoofed harus mengisi errors.attachments.');
        $this->assertZeroTicketsForRequester($dosen['user_id'], 'Campuran berkas valid + spoofed tidak boleh membuat tiket parsial.');

        // F. Non-AJAX submission dengan lampiran palsu -> redirect + Flash + validation_errors['attachments'] + old_input
        $postExport = var_export($basePost, true);
        $fakePdfPath = var_export($this->createTempFile('nonajax_fake_', '.pdf', 'plain text disguised'), true);
        $uid = $dosen['user_id'];
        $resNonAjax = IsolatedPhpRunner::run(<<<PHP
\$resp = new class extends \Core\Response {
    public ?string \$redirectedTo = null;
    public function redirect(string \$url): void {
        \$this->redirectedTo = \$url;
    }
};
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = {$postExport};
\$_FILES = [
    'attachments' => [
        'name'     => ['lampiran_palsu.pdf'],
        'type'     => ['application/pdf'],
        'tmp_name' => [{$fakePdfPath}],
        'error'    => [UPLOAD_ERR_OK],
        'size'     => [filesize({$fakePdfPath})],
    ],
];
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
(new \\App\\Controllers\\Dosen\\MintaSuratController())->store(new \\Core\\Request(), \$resp);
echo json_encode([
    'redirect'          => \$resp->redirectedTo,
    'validation_errors' => \\App\\Helpers\\Session::get('validation_errors'),
    'old_input'         => \\App\\Helpers\\Session::get('old_input'),
    'flash_danger'      => \\App\\Helpers\\Flash::get('danger'),
]);
PHP, '.tmp_t03_nonajax_att_');

        $this->assertSame(0, $resNonAjax['code'], 'Non-AJAX store() gagal lampiran harus selesai bersih: ' . $resNonAjax['stderr']);
        $nonAjaxData = json_decode(trim($resNonAjax['stdout']), true);
        $this->assertTrue(is_array($nonAjaxData), 'Output JSON non-AJAX tidak valid: ' . $resNonAjax['stdout']);
        $this->assertSame('/dosen/minta-surat/create', $nonAjaxData['redirect'] ?? null, 'Non-AJAX gagal lampiran harus redirect ke /dosen/minta-surat/create.');
        $this->assertTrue(!empty($nonAjaxData['validation_errors']['attachments']), 'Non-AJAX gagal lampiran harus menyimpan validation_errors[attachments] di Session.');
        $this->assertTrue(!empty($nonAjaxData['flash_danger']), 'Non-AJAX gagal lampiran harus menyetel Flash danger.');
        $this->assertSame('Uji penolakan lampiran tidak valid', $nonAjaxData['old_input']['purpose'] ?? null, 'Non-AJAX gagal lampiran harus mempertahankan old_input.');
        $this->assertZeroTicketsForRequester($dosen['user_id'], 'Non-AJAX gagal lampiran tidak boleh membuat tiket.');

        $afterFiles = $this->listDirFiles($storageDir);
        $this->assertSame($beforeFiles, $afterFiles, 'Tidak boleh ada berkas tersisa di storage/uploads/permintaan_dosen setelah seluruh penolakan.');
    }

    public function testStoreAcceptsValidPdfDocxXlsxDocXlsAttachmentsAndPersistsFilesAndDbRows(): void {
        $dosen = $this->createLecturerFixture(1);
        $tag = bin2hex(random_bytes(3));
        $docTypeId = $this->insertDocType("Uji Lampiran Valid {$tag}", "UJI-ATTV-{$tag}", 'pejabat', 'jurusan', 1, 1);

        $basePost = [
            'document_type_id'        => (string) $docTypeId,
            'target_recipient'        => 'Mitra Valid',
            'purpose'                 => 'Uji simpan lampiran valid',
            'needed_by'               => date('Y-m-d', strtotime('+4 days')),
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Informatika dan Komputer',
            'target_academic_unit_id' => '1',
        ];

        $pdfPath = $this->createValidPdfFile();
        $docxPath = $this->createValidDocxFile();
        $xlsxPath = $this->createValidXlsxFile();
        $docPath = $this->createValidOle2File('.doc');
        $xlsPath = $this->createValidOle2File('.xls');

        $files = $this->buildMultiFilesArray([
            ['name' => 'tor_kegiatan.pdf', 'tmp_name' => $pdfPath, 'error' => UPLOAD_ERR_OK],
            ['name' => 'draft_surat.docx', 'tmp_name' => $docxPath, 'error' => UPLOAD_ERR_OK],
            ['name' => 'rekap_peserta.xlsx', 'tmp_name' => $xlsxPath, 'error' => UPLOAD_ERR_OK],
            ['name' => 'lampiran_lama.doc', 'tmp_name' => $docPath, 'error' => UPLOAD_ERR_OK],
            ['name' => 'tabel_anggaran.xls', 'tmp_name' => $xlsPath, 'error' => UPLOAD_ERR_OK],
        ]);

        $res = $this->invokeStore($dosen['user_id'], $basePost, $files);
        $this->assertSame(200, $res['status'], 'Unggah 5 lampiran valid (pdf, docx, xlsx, doc, xls) harus berhasil (200). Body: ' . $res['raw']);
        $this->assertSame(true, $res['body']['success'] ?? null, 'Response JSON harus success=true.');

        $requestId = (int) ($res['body']['request_id'] ?? 0);
        $this->assertTrue($requestId > 0, 'request_id harus terisi.');
        $this->createdTicketIds[] = $requestId;

        $stmt = $this->db->prepare("SELECT file_name, file_path, file_size, file_type FROM lampiran_permintaan_dosen WHERE request_id = ? ORDER BY id ASC");
        $stmt->execute([$requestId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame(5, count($rows), 'Harus tersimpan tepat 5 baris lampiran_permintaan_dosen.');

        $expectedNames = ['tor_kegiatan.pdf', 'draft_surat.docx', 'rekap_peserta.xlsx', 'lampiran_lama.doc', 'tabel_anggaran.xls'];
        $expectedTypes = ['pdf', 'docx', 'xlsx', 'doc', 'xls'];
        foreach ($rows as $idx => $row) {
            $this->assertSame($expectedNames[$idx], $row['file_name'], 'file_name lampiran harus sesuai.');
            $this->assertSame($expectedTypes[$idx], $row['file_type'], 'file_type lampiran harus sesuai.');
            $this->assertTrue((int) $row['file_size'] > 0, 'file_size lampiran harus > 0.');
            $relPath = (string) $row['file_path'];
            $this->assertTrue(str_starts_with($relPath, 'storage/uploads/permintaan_dosen/'), 'file_path harus di storage/uploads/permintaan_dosen/. Aktual: ' . $relPath);
            $absPath = BASE_PATH . '/' . $relPath;
            $this->createdStorageFiles[] = $absPath;
            $this->assertTrue(is_file($absPath), 'Berkas fisik lampiran harus ada di disk: ' . $absPath);
        }
    }

    public function testCreateViewDisplaysAllValidationErrorsForNonAjaxAndMapsAllKeysInAjaxJs(): void {
        $dosen = $this->createLecturerFixture(1);
        $uid = $dosen['user_id'];
        $tag = bin2hex(random_bytes(3));

        $validationErrors = [
            'document_type_id'        => "ERR_DOC_TYPE_{$tag}",
            'nama_surat_kustom'       => "ERR_CUSTOM_NAME_{$tag}",
            'target_recipient'        => "ERR_RECIPIENT_{$tag}",
            'purpose'                 => "ERR_PURPOSE_{$tag}",
            'needed_by'               => "ERR_NEEDED_BY_{$tag}",
            'directed_to'             => "ERR_DIRECTED_TO_{$tag}",
            'target_academic_unit_id' => "ERR_TARGET_UNIT_{$tag}",
            'attachments'             => "ERR_ATTACHMENTS_{$tag}",
            'extra_unknown_key'       => "ERR_EXTRA_KEY_{$tag}",
        ];
        $errorsExport = var_export($validationErrors, true);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('validation_errors', {$errorsExport});
\\App\\Helpers\\Session::set('old_input', ['document_type_id' => 'lainnya']);
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->create(new \\Core\\Request(), new \\Core\\Response());
\$html = ob_get_clean();
\$stillHasErrors = \\App\\Helpers\\Session::has('validation_errors') ? '1' : '0';
echo json_encode(['html' => \$html, 'still_has_errors' => \$stillHasErrors]);
PHP, '.tmp_t03_create_errs_');

        $this->assertSame(0, $res['code'], 'MintaSuratController::create() harus render bersih: ' . $res['stderr']);
        $payload = json_decode(trim($res['stdout']), true);
        $this->assertTrue(is_array($payload), 'Output JSON create() tidak valid.');
        $this->assertSame('0', $payload['still_has_errors'] ?? null, 'Session validation_errors harus dihapus setelah create() merender view.');

        $html = (string) ($payload['html'] ?? '');
        foreach ($validationErrors as $key => $msg) {
            $this->assertTrue(str_contains($html, $msg), "Rendered HTML harus menampilkan pesan error untuk kunci '{$key}' ({$msg}).");
        }

        $this->assertTrue(str_contains($html, 'id="top-error-banner"'), 'Rendered HTML harus memuat #top-error-banner ketika terdapat validationErrors.');
        $this->assertTrue(str_contains($html, 'id="unit-target-error"'), 'Rendered HTML harus memuat wadah error #unit-target-error untuk directed_to / target_academic_unit_id.');

        // Pastikan #dropzone-error-container terlihat (display: flex, bukan display: none) saat attachments error ada
        if (!preg_match('/<div[^>]*id="dropzone-error-container"[^>]*>/i', $html, $dzMatch)) {
            throw new RuntimeException('#dropzone-error-container tidak ditemukan pada HTML.');
        }
        $this->assertTrue(str_contains($dzMatch[0], 'display: flex'), '#dropzone-error-container harus tampil (display: flex) ketika ada error attachments.');
        $this->assertFalse(str_contains($dzMatch[0], 'display: none'), '#dropzone-error-container tidak boleh tetap display: none ketika ada error attachments.');

        // Pastikan JS showFieldErrors memetakan seluruh key termasuk directed_to, target_academic_unit_id, attachments, dan fallback banner
        $this->assertTrue(str_contains($html, "field === 'directed_to'") || str_contains($html, "'directed_to'"), 'JS showFieldErrors harus menangani key directed_to.');
        $this->assertTrue(str_contains($html, "'target_academic_unit_id'"), 'JS showFieldErrors harus menangani key target_academic_unit_id.');
        $this->assertTrue(str_contains($html, "'attachments'"), 'JS showFieldErrors harus menangani key attachments.');
        $this->assertTrue(str_contains($html, 'showValidationBanner'), 'JS showFieldErrors harus memiliki fallback ke showValidationBanner.');
    }

    public function testCreateRequestNotifiesAllActiveTargetUnitStaffAndFallsBackToParentJurusanWithoutCrossJurusanLeak(): void {
        $tag = strtoupper(bin2hex(random_bytes(3)));

        // Unit A: Jurusan A + Prodi A1 (punya staff aktif) + Prodi A2 (tanpa staff aktif)
        $jurusanA = $this->createAcademicUnit("Jurusan Uji A {$tag}", "JUA-{$tag}", 'jurusan', null);
        $prodiA1 = $this->createAcademicUnit("Prodi Uji A1 {$tag}", "PA1-{$tag}", 'prodi', $jurusanA);
        $prodiA2 = $this->createAcademicUnit("Prodi Uji A2 {$tag}", "PA2-{$tag}", 'prodi', $jurusanA);

        // Unit B: Jurusan B + Prodi B1 (lintas jurusan untuk uji isolasi)
        $jurusanB = $this->createAcademicUnit("Jurusan Uji B {$tag}", "JUB-{$tag}", 'jurusan', null);
        $prodiB1 = $this->createAcademicUnit("Prodi Uji B1 {$tag}", "PB1-{$tag}", 'prodi', $jurusanB);

        // Staff TU Jurusan A: 1 via staff.academic_unit_id (aktif), 1 via academic_units.admin_user_id (aktif), 1 nonaktif
        $staffJurA1 = $this->createStaffFixture($jurusanA, 'Admin Jurusan', 1);
        $adminJurA2UserId = $this->createStandaloneStaffUser(1);
        $this->db->prepare("UPDATE academic_units SET admin_user_id = ? WHERE id = ?")->execute([$adminJurA2UserId, $jurusanA]);
        $staffJurAInactive = $this->createStaffFixture($jurusanA, 'Admin Jurusan', 0);

        // Staff TU Prodi A1: 1 via staff.academic_unit_id (aktif), 1 via academic_units.admin_user_id (aktif), 1 nonaktif
        $staffProdiA1_1 = $this->createStaffFixture($prodiA1, 'Admin Prodi', 1);
        $adminProdiA1_2UserId = $this->createStandaloneStaffUser(1);
        $this->db->prepare("UPDATE academic_units SET admin_user_id = ? WHERE id = ?")->execute([$adminProdiA1_2UserId, $prodiA1]);
        $staffProdiA1Inactive = $this->createStaffFixture($prodiA1, 'Admin Prodi', 0);

        // Staff TU Prodi A2: hanya 1 staff NONAKTIF (0 aktif -> wajib fallback ke Jurusan A)
        $staffProdiA2Inactive = $this->createStaffFixture($prodiA2, 'Admin Prodi', 0);

        // Staff TU Jurusan B & Prodi B1 (aktif -> tidak boleh pernah menerima notifikasi untuk unit A)
        $staffJurB = $this->createStaffFixture($jurusanB, 'Admin Jurusan', 1);
        $staffProdiB1 = $this->createStaffFixture($prodiB1, 'Admin Prodi', 1);

        $allTestStaffUserIds = [
            $staffJurA1['user_id'],
            $adminJurA2UserId,
            $staffJurAInactive['user_id'],
            $staffProdiA1_1['user_id'],
            $adminProdiA1_2UserId,
            $staffProdiA1Inactive['user_id'],
            $staffProdiA2Inactive['user_id'],
            $staffJurB['user_id'],
            $staffProdiB1['user_id'],
        ];

        $dosen = $this->createLecturerFixture($jurusanA, [$jurusanB]);
        $docTypeId = $this->insertDocType("Surat Uji Notif {$tag}", "UJI-NTF-{$tag}", 'pejabat', 'jurusan', $jurusanA, 1);

        // Skenario 1: Target Prodi A1 (punya 2 staff aktif) via MintaSuratController::store()
        $resProdiA1 = $this->invokeStore($dosen['user_id'], [
            'document_type_id'        => (string) $docTypeId,
            'target_recipient'        => 'Mitra Prodi A1',
            'purpose'                 => 'Uji notifikasi Prodi A1 ber-staff',
            'needed_by'               => date('Y-m-d', strtotime('+3 days')),
            'directed_to'             => "Admin Prodi Prodi Uji A1 {$tag}",
            'target_academic_unit_id' => (string) $prodiA1,
        ]);
        $this->assertSame(200, $resProdiA1['status'], 'Store ke Prodi A1 harus berhasil: ' . $resProdiA1['raw']);
        $this->createdTicketIds[] = (int) $resProdiA1['body']['request_id'];
        $code1 = (string) $resProdiA1['body']['request_code'];

        $notified1 = $this->getNotifiedUserIdsForRequestCode($code1, $allTestStaffUserIds);
        $this->assertSame(
            $this->sortedInts([$staffProdiA1_1['user_id'], $adminProdiA1_2UserId]),
            $notified1,
            'Target Prodi A1 ber-staff hanya boleh mengirim notifikasi ke seluruh Staff TU aktif Prodi A1 (staff + admin_user_id), bukan nonaktif/jurusan/jurusan lain.'
        );

        // Skenario 2: Target Jurusan A via MintaSuratController::store()
        $resJurA = $this->invokeStore($dosen['user_id'], [
            'document_type_id'        => (string) $docTypeId,
            'target_recipient'        => 'Mitra Jurusan A',
            'purpose'                 => 'Uji notifikasi Jurusan A',
            'needed_by'               => date('Y-m-d', strtotime('+3 days')),
            'directed_to'             => "Admin Jurusan Jurusan Uji A {$tag}",
            'target_academic_unit_id' => (string) $jurusanA,
        ]);
        $this->assertSame(200, $resJurA['status'], 'Store ke Jurusan A harus berhasil: ' . $resJurA['raw']);
        $this->createdTicketIds[] = (int) $resJurA['body']['request_id'];
        $code2 = (string) $resJurA['body']['request_code'];

        $notified2 = $this->getNotifiedUserIdsForRequestCode($code2, $allTestStaffUserIds);
        $this->assertSame(
            $this->sortedInts([$staffJurA1['user_id'], $adminJurA2UserId]),
            $notified2,
            'Target Jurusan A harus mengirim notifikasi ke seluruh Staff TU aktif Jurusan A (staff + admin_user_id), tanpa nonaktif atau Jurusan B.'
        );

        // Skenario 3: Target Prodi A2 (0 staff aktif) -> fallback ke seluruh Staff TU aktif induk Jurusan A
        $resProdiA2 = $this->invokeStore($dosen['user_id'], [
            'document_type_id'        => (string) $docTypeId,
            'target_recipient'        => 'Mitra Prodi A2 Fallback',
            'purpose'                 => 'Uji fallback notifikasi Prodi A2 tanpa staff aktif ke Jurusan A',
            'needed_by'               => date('Y-m-d', strtotime('+3 days')),
            'directed_to'             => "Admin Prodi Prodi Uji A2 {$tag}",
            'target_academic_unit_id' => (string) $prodiA2,
        ]);
        $this->assertSame(200, $resProdiA2['status'], 'Store ke Prodi A2 harus berhasil: ' . $resProdiA2['raw']);
        $this->createdTicketIds[] = (int) $resProdiA2['body']['request_id'];
        $code3 = (string) $resProdiA2['body']['request_code'];

        $notified3 = $this->getNotifiedUserIdsForRequestCode($code3, $allTestStaffUserIds);
        $this->assertSame(
            $this->sortedInts([$staffJurA1['user_id'], $adminJurA2UserId]),
            $notified3,
            'Target Prodi A2 tanpa staff aktif harus fallback ke seluruh Staff TU aktif Jurusan induk A, dan tidak bocor ke Jurusan B.'
        );

        // Skenario 4: createRequest() dengan target_academic_unit_id = null -> fallback ke homebase dosen (Jurusan A)
        $requestModel = new PermintaanDosen();
        $createdNullTarget = $requestModel->createRequest([
            'user_id'                 => $dosen['user_id'],
            'title'                   => "Uji Null Target {$tag}",
            'document_type_id'        => $docTypeId,
            'document_type_category'  => 'pejabat',
            'purpose'                 => 'Uji fallback homebase saat target_academic_unit_id null',
            'needed_by'               => date('Y-m-d', strtotime('+3 days')),
            'directed_to'             => "Admin Jurusan Jurusan Uji A {$tag}",
            'target_academic_unit_id' => null,
        ]);
        $this->createdTicketIds[] = (int) $createdNullTarget['id'];
        $code4 = (string) $createdNullTarget['request_code'];

        $notified4 = $this->getNotifiedUserIdsForRequestCode($code4, $allTestStaffUserIds);
        $this->assertSame(
            $this->sortedInts([$staffJurA1['user_id'], $adminJurA2UserId]),
            $notified4,
            'target_academic_unit_id null harus fallback ke unit homebase dosen (Jurusan A) dan tidak mengirim ke Jurusan B.'
        );
    }

    /**
     * @param int[] $candidateUserIds
     * @return int[]
     */
    private function getNotifiedUserIdsForRequestCode(string $requestCode, array $candidateUserIds): array {
        if ($candidateUserIds === []) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($candidateUserIds), '?'));
        $params = array_merge(["%({$requestCode})%"], $candidateUserIds);
        $stmt = $this->db->prepare("
            SELECT DISTINCT user_id
            FROM notifications
            WHERE title = 'Permintaan Surat Baru dari Dosen'
              AND message LIKE ?
              AND user_id IN ({$ph})
            ORDER BY user_id ASC
        ");
        $stmt->execute($params);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * @param int[] $ids
     * @return int[]
     */
    private function sortedInts(array $ids): array {
        $ints = array_values(array_unique(array_map('intval', $ids)));
        sort($ints);
        return $ints;
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed>|null $files
     * @return array{status: int, body: array<string, mixed>, raw: string}
     */
    private function invokeStore(int $userId, array $post, ?array $files = null): array {
        $postExport = var_export($post, true);
        $filesExport = $files !== null ? var_export(['attachments' => $files], true) : '[]';
        $res = IsolatedPhpRunner::run(<<<PHP
register_shutdown_function(static function (): void {
    echo "\n__HTTP_STATUS__=" . http_response_code();
});
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = {$postExport};
\$_FILES = {$filesExport};
\\App\\Helpers\\Session::set('user_id', {$userId});
\\App\\Helpers\\Session::set('role', 'dosen');
(new \\App\\Controllers\\Dosen\\MintaSuratController())->store(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_t03_store_');

        $raw = $res['stdout'];
        $status = 200;
        if (preg_match('/\n__HTTP_STATUS__=(\d+)\s*$/', $raw, $m)) {
            $status = (int) $m[1];
            $rawJson = substr($raw, 0, -strlen($m[0]));
        } else {
            $rawJson = $raw;
        }
        $decoded = json_decode(trim($rawJson), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Response store() bukan JSON valid: ' . $raw . ' | stderr: ' . $res['stderr']);
        }
        return [
            'status' => $status,
            'body'   => $decoded,
            'raw'    => $raw,
        ];
    }

    /**
     * @param list<array{name: string, tmp_name: string, error: int, size?: int, type?: string}> $entries
     * @return array{name: list<string>, type: list<string>, tmp_name: list<string>, error: list<int>, size: list<int>}
     */
    private function buildMultiFilesArray(array $entries): array {
        $multi = ['name' => [], 'type' => [], 'tmp_name' => [], 'error' => [], 'size' => []];
        foreach ($entries as $entry) {
            $tmp = (string) ($entry['tmp_name'] ?? '');
            $size = isset($entry['size']) ? (int) $entry['size'] : (($tmp !== '' && is_file($tmp)) ? (int) filesize($tmp) : 0);
            $multi['name'][] = (string) $entry['name'];
            $multi['type'][] = (string) ($entry['type'] ?? 'application/octet-stream');
            $multi['tmp_name'][] = $tmp;
            $multi['error'][] = (int) $entry['error'];
            $multi['size'][] = $size;
        }
        return $multi;
    }

    private function createTempFile(string $prefix, string $ext, string $content): string {
        $path = sys_get_temp_dir() . '/' . $prefix . bin2hex(random_bytes(5)) . $ext;
        file_put_contents($path, $content);
        $this->createdTempFiles[] = $path;
        return $path;
    }

    private function createValidPdfFile(): string {
        return $this->createTempFile('valid_pdf_', '.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF\n");
    }

    private function createValidDocxFile(): string {
        return $this->createZipWithExtension('.docx', [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>',
            'word/document.xml'   => '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Lampiran Valid</w:t></w:r></w:p></w:body></w:document>',
        ]);
    }

    private function createValidXlsxFile(): string {
        return $this->createZipWithExtension('.xlsx', [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>',
            'xl/workbook.xml'     => '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheets/></workbook>',
        ]);
    }

    private function createValidOle2File(string $ext): string {
        $header = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\0", 504);
        return $this->createTempFile('valid_ole2_', $ext, $header);
    }

    /**
     * @param array<string, string> $entries
     */
    private function createZipWithExtension(string $ext, array $entries): string {
        $zipPath = sys_get_temp_dir() . '/zip_build_' . bin2hex(random_bytes(5)) . '.zip';
        $phar = new PharData($zipPath);
        foreach ($entries as $entryName => $content) {
            $phar->addFromString($entryName, $content);
        }
        unset($phar);

        $targetPath = sys_get_temp_dir() . '/zip_build_' . bin2hex(random_bytes(5)) . $ext;
        rename($zipPath, $targetPath);
        $this->createdTempFiles[] = $targetPath;
        return $targetPath;
    }

    /**
     * @return string[]
     */
    private function listDirFiles(string $dir): array {
        if (!is_dir($dir)) {
            return [];
        }
        $items = array_values(array_diff(scandir($dir) ?: [], ['.', '..']));
        sort($items);
        return $items;
    }

    private function assertZeroTicketsForRequester(int $requesterUserId, string $message): void {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM permintaan_dosen WHERE requester_id = ?');
        $stmt->execute([$requesterUserId]);
        $count = (int) $stmt->fetchColumn();
        $this->assertSame(0, $count, $message);
    }

    private function insertDocType(
        string $name,
        string $code,
        string $category,
        string $reviewScope,
        ?int $academicUnitId,
        int $isActive
    ): int {
        $this->db->exec(
            "SELECT setval(pg_get_serial_sequence('document_types', 'id'), COALESCE((SELECT MAX(id) FROM document_types), 1), (SELECT MAX(id) IS NOT NULL FROM document_types))"
        );
        $stmt = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active)
            VALUES (:name, :code, :category, :review_scope, :unit_id, 0, :is_active)
            RETURNING id
        ");
        $stmt->execute([
            'name'         => $name,
            'code'         => $code,
            'category'     => $category,
            'review_scope' => $reviewScope,
            'unit_id'      => $academicUnitId,
            'is_active'    => $isActive,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdDocTypeIds[] = $id;
        return $id;
    }

    private function createAcademicUnit(string $name, string $code, string $type, ?int $parentId): int {
        $this->db->exec(
            "SELECT setval(pg_get_serial_sequence('academic_units', 'id'), COALESCE((SELECT MAX(id) FROM academic_units), 1), (SELECT MAX(id) IS NOT NULL FROM academic_units))"
        );
        $stmt = $this->db->prepare("
            INSERT INTO academic_units (name, code, type, parent_id, is_active)
            VALUES (:name, :code, :type, :parent_id, 1)
            RETURNING id
        ");
        $stmt->execute([
            'name'      => $name,
            'code'      => $code,
            'type'      => $type,
            'parent_id' => $parentId,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdUnitIds[] = $id;
        return $id;
    }

    private function createStandaloneStaffUser(int $isActive = 1): int {
        $suffix = bin2hex(random_bytes(4));
        $stmtUser = $this->db->prepare("INSERT INTO users (email, password, role, is_active) VALUES (:email, 'hash', 'staff_tu', :active) RETURNING id");
        $stmtUser->execute(['email' => "test.t03.adm.{$suffix}@politeknik.ac.id", 'active' => $isActive]);
        $userId = (int) $stmtUser->fetchColumn();
        $this->createdExtraUsers[] = $userId;
        return $userId;
    }

    /**
     * @return array{user_id: int, staff_id: int}
     */
    private function createStaffFixture(int $academicUnitId, string $serviceCategory = 'Admin Jurusan', int $isActive = 1): array {
        $suffix = bin2hex(random_bytes(4));
        $email = "test.t03.stf.{$suffix}@politeknik.ac.id";
        $nip = '6666' . str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);

        $stmtUser = $this->db->prepare("INSERT INTO users (email, password, role, is_active) VALUES (:email, 'hash', 'staff_tu', :active) RETURNING id");
        $stmtUser->execute(['email' => $email, 'active' => $isActive]);
        $userId = (int) $stmtUser->fetchColumn();

        $stmtStaff = $this->db->prepare("INSERT INTO staff (user_id, nip, name, academic_unit_id, service_category) VALUES (:uid, :nip, :name, :unit_id, :cat) RETURNING id");
        $stmtStaff->execute([
            'uid'     => $userId,
            'nip'     => $nip,
            'name'    => "Staff T03 {$suffix}",
            'unit_id' => $academicUnitId,
            'cat'     => $serviceCategory,
        ]);
        $staffId = (int) $stmtStaff->fetchColumn();

        $fixture = ['user_id' => $userId, 'staff_id' => $staffId];
        $this->createdStaff[] = $fixture;
        return $fixture;
    }

    /**
     * @param int[] $extraJurusanIds
     * @return array{user_id: int, lecturer_id: int}
     */
    private function createLecturerFixture(int $homebaseJurusanId, array $extraJurusanIds = []): array {
        $suffix = bin2hex(random_bytes(4));
        $email = "test.t03.dsn.{$suffix}@politeknik.ac.id";
        $nip = '5555' . str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);

        $stmtUser = $this->db->prepare("INSERT INTO users (email, password, role, is_active) VALUES (:email, 'hash', 'dosen', 1) RETURNING id");
        $stmtUser->execute(['email' => $email]);
        $userId = (int) $stmtUser->fetchColumn();

        $stmtLect = $this->db->prepare("INSERT INTO lecturers (user_id, nip, name, academic_unit_id, position) VALUES (:uid, :nip, :name, :unit_id, 'Dosen Pengajar') RETURNING id");
        $stmtLect->execute([
            'uid'     => $userId,
            'nip'     => $nip,
            'name'    => "Dosen T03 {$suffix}",
            'unit_id' => $homebaseJurusanId,
        ]);
        $lecturerId = (int) $stmtLect->fetchColumn();

        $stmtAff = $this->db->prepare("INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary) VALUES (:lid, :uid, :is_primary)");
        $stmtAff->execute(['lid' => $lecturerId, 'uid' => $homebaseJurusanId, 'is_primary' => 1]);
        foreach ($extraJurusanIds as $extraId) {
            $stmtAff->execute(['lid' => $lecturerId, 'uid' => $extraId, 'is_primary' => 0]);
        }

        $fixture = ['user_id' => $userId, 'lecturer_id' => $lecturerId];
        $this->createdLecturers[] = $fixture;
        return $fixture;
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertFalse(bool $condition, string $message): void {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ' (expected: ' . var_export($expected, true) . ', actual: ' . var_export($actual, true) . ')');
        }
    }
}
