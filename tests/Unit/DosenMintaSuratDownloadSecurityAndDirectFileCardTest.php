<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Dosen\MintaSuratController;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Ticket 03:
 * Pengamanan unduhan surat dosen (status selesai, path containment, nosniff,
 * sanitasi Content-Disposition, MIME .pdf/.doc/.docx, batas INT32 404)
 * serta tampilan dinamis kartu Berkas dari Staff TU.
 */
class DosenMintaSuratDownloadSecurityAndDirectFileCardTest {
    private PDO $db;
    /** @var int[] */
    private array $createdRequestIds = [];
    /** @var int[] */
    private array $createdDocIds = [];
    /** @var string[] */
    private array $createdFiles = [];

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
            'testDownloadRejectsLinkedOfficialDocumentBeforeSelesaiAndAllowsWhenSelesai',
            'testDirectSentDownloadEnforcesContainmentNosniffSanitizedDispositionAndOfficeMimes',
            'testDownloadAttachmentRejectsOutOfRangeInt32IdsWith404',
            'testDirectSentFileCardRendersDynamicBadgeAndAccurateSize',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            } finally {
                $this->cleanup();
            }
        }

        return $results;
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function cleanup(): void {
        $_SESSION = [];
        TestDbCleanup::runInMaintenance($this->db, function (PDO $db): void {
            if (!empty($this->createdRequestIds)) {
                $marks = implode(',', array_fill(0, count($this->createdRequestIds), '?'));
                $stmtCodes = $db->prepare("SELECT request_code FROM permintaan_dosen WHERE id IN ({$marks})");
                $stmtCodes->execute($this->createdRequestIds);
                foreach ($stmtCodes->fetchAll(PDO::FETCH_COLUMN) as $code) {
                    if (is_string($code) && $code !== '') {
                        $db->prepare('DELETE FROM notifications WHERE message LIKE ?')->execute(["%{$code}%"]);
                        $db->prepare('DELETE FROM audit_logs WHERE description LIKE ?')->execute(["%{$code}%"]);
                    }
                }
                $db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$marks})")->execute($this->createdRequestIds);
                $db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$marks})")->execute($this->createdRequestIds);
                $this->createdRequestIds = [];
            }

            if (!empty($this->createdDocIds)) {
                TestDbCleanup::deleteDocuments($db, $this->createdDocIds);
                $this->createdDocIds = [];
            }
        });

        foreach ($this->createdFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->createdFiles = [];
    }

    /**
     * @return array{lecturer_uid:int, doc_type_id:int, unit_id:int}
     */
    private function resolveFixtures(): array {
        $lect = $this->db->query("
            SELECT l.user_id, l.academic_unit_id
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            WHERE u.is_active = 1 AND u.role = 'dosen'
            ORDER BY l.user_id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($lect !== false, 'Harus tersedia Dosen aktif untuk pengujian.');

        $docTypeId = (int) $this->db->query('SELECT id FROM document_types WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetchColumn();
        $this->assertTrue($docTypeId > 0, 'Harus tersedia jenis dokumen aktif.');

        return [
            'lecturer_uid' => (int) $lect['user_id'],
            'unit_id'      => (int) $lect['academic_unit_id'],
            'doc_type_id'  => $docTypeId,
        ];
    }

    private function insertTempDocument(int $docTypeId, int $applicantUid, int $unitId, string $status): int {
        $code = 'DOC-T03-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, document_type_id, applicant_user_id,
                applicant_type, applicant_academic_unit_id, created_by, status, route_type, current_step,
                created_at, updated_at
            ) VALUES (
                :code, :title, :dtid, :app_uid,
                'dosen', :unit_id, :created_by, :status, 'pejabat', 1,
                NOW(), NOW()
            ) RETURNING id
        ");
        $stmt->execute([
            'code'       => $code,
            'title'      => 'Dokumen Uji Ticket 03 ' . $code,
            'dtid'       => $docTypeId,
            'app_uid'    => $applicantUid,
            'unit_id'    => $unitId,
            'created_by' => $applicantUid,
            'status'     => $status,
        ]);
        $docId = (int) $stmt->fetchColumn();
        $this->createdDocIds[] = $docId;
        return $docId;
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertTempTicket(array $overrides): int {
        $code = 'PMT-2099-' . strtoupper(bin2hex(random_bytes(3)));
        $data = array_merge([
            'request_code'             => $code,
            'title'                    => 'Tiket Uji Ticket 03',
            'document_type_id'         => 1,
            'requester_id'             => 1,
            'target_recipient'         => 'Tujuan Uji',
            'purpose'                  => 'Keperluan Uji',
            'status'                   => 'diproses',
            'is_sent_without_official' => 0,
            'related_document_id'      => null,
            'sent_file_name'           => null,
            'sent_file_path'           => null,
            'sent_file_size'           => null,
            'sent_note'                => null,
        ], $overrides);

        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, requester_id,
                target_recipient, purpose, status, is_sent_without_official,
                related_document_id, sent_file_name, sent_file_path, sent_file_size, sent_note,
                created_at, updated_at
            ) VALUES (
                :request_code, :title, :document_type_id, :requester_id,
                :target_recipient, :purpose, :status, :is_sent_without_official,
                :related_document_id, :sent_file_name, :sent_file_path, :sent_file_size, :sent_note,
                NOW(), NOW()
            ) RETURNING id
        ");
        $stmt->execute($data);
        $ticketId = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $ticketId;
        return $ticketId;
    }

    /**
     * AC 1: Endpoint unduhan surat hasil milik Dosen menolak pengunduhan dokumen resmi tertaut
     * selama status tiket bukan 'selesai' (mis. 'diproses'), dan mengizinkannya ketika 'selesai'.
     */
    public function testDownloadRejectsLinkedOfficialDocumentBeforeSelesaiAndAllowsWhenSelesai(): void {
        $fx = $this->resolveFixtures();
        $dosenId = $fx['lecturer_uid'];

        $draftDocId = $this->insertTempDocument($fx['doc_type_id'], $dosenId, $fx['unit_id'], 'in_verification');
        $diprosesTicketId = $this->insertTempTicket([
            'title'               => 'Tiket Diproses Dokumen Draf',
            'document_type_id'    => $fx['doc_type_id'],
            'requester_id'        => $dosenId,
            'status'              => 'diproses',
            'related_document_id' => $draftDocId,
        ]);

        // 1. Saat status 'diproses', download() HARUS menolak (403) dan TIDAK mengarahkan ke /documents/download/{docId}
        $resDiproses = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$dosenId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$dosenId}, 'role' => 'dosen', 'name' => 'Dosen Uji']);
\$resp = new \\Core\\Response();
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->download(new \\Core\\Request(), \$resp, '{$diprosesTicketId}');
\$body = ob_get_clean();
echo 'STATUS=' . \$resp->getStatusCode() . PHP_EOL;
echo 'HAS_DOC_REDIRECT=' . (str_contains(\$body, '/documents/download/{$draftDocId}') ? '1' : '0') . PHP_EOL;
PHP);
        $this->assertTrue(
            str_contains($resDiproses['stdout'], 'STATUS=403'),
            'Unduhan tiket berstatus diproses harus ditolak dengan HTTP 403. Output: ' . $resDiproses['stdout'] . ' Err: ' . $resDiproses['stderr']
        );
        $this->assertTrue(
            str_contains($resDiproses['stdout'], 'HAS_DOC_REDIRECT=0'),
            'Unduhan tiket berstatus diproses tidak boleh mengarahkan ke /documents/download/. Output: ' . $resDiproses['stdout']
        );

        // 2. Saat status 'selesai' dengan dokumen resmi tertaut, download() mengarahkan ke /documents/download/{docId}
        $signedDocId = $this->insertTempDocument($fx['doc_type_id'], $dosenId, $fx['unit_id'], 'signed');
        $selesaiTicketId = $this->insertTempTicket([
            'title'               => 'Tiket Selesai Dokumen Sah',
            'document_type_id'    => $fx['doc_type_id'],
            'requester_id'        => $dosenId,
            'status'              => 'selesai',
            'related_document_id' => $signedDocId,
        ]);

        $resSelesai = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$dosenId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$dosenId}, 'role' => 'dosen', 'name' => 'Dosen Uji']);
\$resp = new class extends \\Core\\Response {
    public string \$redirectTarget = '';
    public function redirect(string \$url, int \$statusCode = 302): void {
        \$this->redirectTarget = \$url;
        \$this->setStatusCode(\$statusCode);
    }
};
(new \\App\\Controllers\\Dosen\\MintaSuratController())->download(new \\Core\\Request(), \$resp, '{$selesaiTicketId}');
echo 'STATUS=' . \$resp->getStatusCode() . PHP_EOL;
echo 'REDIRECT=' . \$resp->redirectTarget . PHP_EOL;
PHP);
        $this->assertTrue(
            str_contains($resSelesai['stdout'], 'REDIRECT=/documents/download/' . $signedDocId),
            'Unduhan tiket berstatus selesai dengan dokumen resmi tertaut harus mengarah ke /documents/download/' . $signedDocId . '. Output: ' . $resSelesai['stdout']
        );
    }

    /**
     * AC 2: Endpoint unduhan surat hasil milik Dosen menegakkan path containment,
     * header X-Content-Type-Options: nosniff, sanitasi Content-Disposition, dan MIME .pdf/.doc/.docx.
     */
    public function testDirectSentDownloadEnforcesContainmentNosniffSanitizedDispositionAndOfficeMimes(): void {
        $fx = $this->resolveFixtures();
        $dosenId = $fx['lecturer_uid'];

        // 1. Path traversal / di luar direktori yang diizinkan -> HTTP 404, tidak membocorkan isi berkas
        $traversalTicketId = $this->insertTempTicket([
            'title'                    => 'Tiket Path Traversal Kirim Langsung',
            'document_type_id'         => $fx['doc_type_id'],
            'requester_id'             => $dosenId,
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
            'sent_file_name'           => 'rahasia.pdf',
            'sent_file_path'           => 'app/Helpers/functions.php',
            'sent_file_size'           => 512,
        ]);

        $resOutOfBounds = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$dosenId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$dosenId}, 'role' => 'dosen', 'name' => 'Dosen Uji']);
\$resp = new \\Core\\Response();
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->download(new \\Core\\Request(), \$resp, '{$traversalTicketId}');
\$body = ob_get_clean();
echo 'STATUS=' . \$resp->getStatusCode() . PHP_EOL;
echo 'LEAKED=' . (str_contains(\$body, 'function format_file_size') ? '1' : '0') . PHP_EOL;
PHP);
        $this->assertTrue(
            str_contains($resOutOfBounds['stdout'], 'STATUS=404'),
            'Path berkas kirim langsung di luar direktori yang diizinkan harus ditolak 404. Output: ' . $resOutOfBounds['stdout']
        );
        $this->assertTrue(
            str_contains($resOutOfBounds['stdout'], 'LEAKED=0'),
            'Path berkas di luar direktori yang diizinkan tidak boleh membocorkan isi file.'
        );

        // Siapkan berkas fisik .pdf, .doc, dan .docx di storage/uploads/permintaan_dosen/selesai/
        $sentDir = BASE_PATH . '/storage/uploads/permintaan_dosen/selesai';
        if (!is_dir($sentDir)) {
            mkdir($sentDir, 0750, true);
        }
        $suffix = bin2hex(random_bytes(4));
        $cases = [
            'pdf' => [
                'rel'      => "storage/uploads/permintaan_dosen/selesai/t03_{$suffix}.pdf",
                'content'  => "%PDF-1.4\n%%EOF\n",
                'filename' => 'Surat_Hasil_Final.pdf',
                'mime'     => 'application/pdf',
            ],
            'doc' => [
                'rel'      => "storage/uploads/permintaan_dosen/selesai/t03_{$suffix}.doc",
                'content'  => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1DOC_CONTENT",
                'filename' => "surat\"jahat\r\n;inject\\path.doc",
                'mime'     => 'application/msword',
            ],
            'docx' => [
                'rel'      => "storage/uploads/permintaan_dosen/selesai/t03_{$suffix}.docx",
                'content'  => "PK\x03\x04DOCX_CONTENT",
                'filename' => "Surat_Tugas\"Uji;2026\r\n.docx",
                'mime'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ],
        ];

        $_SESSION['user_id'] = $dosenId;
        $_SESSION['role'] = 'dosen';
        $_SESSION['user'] = ['id' => $dosenId, 'role' => 'dosen', 'name' => 'Dosen Uji'];

        $controller = new class extends MintaSuratController {
            /** @var string[] */
            public array $capturedHeaders = [];
            public string $capturedFilePath = '';

            /** @param string[] $headers */
            protected function emitFileResponse(string $filePath, array $headers): void {
                $this->capturedFilePath = $filePath;
                $this->capturedHeaders = $headers;
            }
        };

        $docxTicketId = 0;
        foreach ($cases as $ext => $cfg) {
            $abs = BASE_PATH . '/' . $cfg['rel'];
            file_put_contents($abs, $cfg['content']);
            $this->createdFiles[] = $abs;

            $ticketId = $this->insertTempTicket([
                'title'                    => 'Tiket Kirim Langsung ' . strtoupper($ext),
                'document_type_id'         => $fx['doc_type_id'],
                'requester_id'             => $dosenId,
                'status'                   => 'selesai',
                'is_sent_without_official' => 1,
                'sent_file_name'           => $cfg['filename'],
                'sent_file_path'           => $cfg['rel'],
                'sent_file_size'           => strlen($cfg['content']),
            ]);
            if ($ext === 'docx') {
                $docxTicketId = $ticketId;
            }

            $controller->capturedHeaders = [];
            $controller->capturedFilePath = '';
            $controller->download(new Request(), new Response(), (string) $ticketId);

            $headersText = implode("\n", $controller->capturedHeaders);
            $this->assertTrue(
                $controller->capturedFilePath !== '' && realpath($controller->capturedFilePath) === realpath($abs),
                "download() untuk .{$ext} harus mengarah ke berkas terkurung yang benar. Aktual: " . $controller->capturedFilePath
            );
            $this->assertTrue(
                str_contains($headersText, 'Content-Type: ' . $cfg['mime']),
                "download() untuk .{$ext} harus mengirim Content-Type: {$cfg['mime']}. Header:\n{$headersText}"
            );
            $this->assertTrue(
                str_contains($headersText, 'X-Content-Type-Options: nosniff'),
                "download() untuk .{$ext} wajib menyertakan X-Content-Type-Options: nosniff. Header:\n{$headersText}"
            );
            $this->assertTrue(
                preg_match('/^Content-Disposition:\s*attachment;\s*filename="[^"\r\n;\\\\\/]+\.' . $ext . '"$/mi', $headersText) === 1,
                "Content-Disposition untuk .{$ext} harus disanitasi dari kutip, CR/LF, titik koma, dan pemisah direktori. Header:\n{$headersText}"
            );
        }

        // 2. Verifikasi streaming end-to-end proses terisolasi untuk berkas .docx
        $resStream = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$dosenId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$dosenId}, 'role' => 'dosen', 'name' => 'Dosen Uji']);
(new \\App\\Controllers\\Dosen\\MintaSuratController())->download(new \\Core\\Request(), new \\Core\\Response(), '{$docxTicketId}');
PHP);
        $this->assertTrue(
            $resStream['stdout'] === $cases['docx']['content'],
            'Streaming unduhan .docx harus mengirim isi byte berkas yang utuh.'
        );
    }

    /**
     * AC 3: Endpoint unduhan Lampiran Permintaan Dosen milik Dosen menolak ID tiket atau ID lampiran
     * di luar rentang INT32 (> 2147483647) dengan HTTP 404 bersih (bukan galat PostgreSQL 500).
     */
    public function testDownloadAttachmentRejectsOutOfRangeInt32IdsWith404(): void {
        $fx = $this->resolveFixtures();
        $dosenId = $fx['lecturer_uid'];

        $ticketId = $this->insertTempTicket([
            'title'            => 'Tiket Uji Batas INT32 Lampiran',
            'document_type_id' => $fx['doc_type_id'],
            'requester_id'     => $dosenId,
            'status'           => 'baru',
        ]);

        $_SESSION['user_id'] = $dosenId;
        $_SESSION['role'] = 'dosen';
        $_SESSION['user'] = ['id' => $dosenId, 'role' => 'dosen', 'name' => 'Dosen Uji'];

        $controller = new MintaSuratController();

        // 1. Attachment ID > MAX_INT32 (2147483648 dan angka sangat besar) -> 404 bersih
        foreach (['2147483648', '999999999999999'] as $badAttId) {
            $resp = new Response();
            ob_start();
            $controller->downloadAttachment(new Request(), $resp, (string) $ticketId, $badAttId);
            ob_end_clean();
            $this->assertTrue(
                $resp->getStatusCode() === 404,
                "downloadAttachment() dengan attachmentId={$badAttId} harus mengembalikan 404. Aktual: " . $resp->getStatusCode()
            );
        }

        // 2. Ticket ID > MAX_INT32 (2147483648 dan angka sangat besar) -> 404 bersih
        foreach (['2147483648', '999999999999999'] as $badTicketId) {
            $resp = new Response();
            ob_start();
            $controller->downloadAttachment(new Request(), $resp, $badTicketId, '1');
            ob_end_clean();
            $this->assertTrue(
                $resp->getStatusCode() === 404,
                "downloadAttachment() dengan ticketId={$badTicketId} harus mengembalikan 404. Aktual: " . $resp->getStatusCode()
            );
        }
    }

    /**
     * AC 4: Kartu Berkas dari Staff TU pada halaman detail Dosen menampilkan badge ikon & label
     * ekstensi dinamis (PDF merah, DOC/DOCX biru) beserta ukuran berkas akurat tanpa fallback palsu (193 KB).
     */
    public function testDirectSentFileCardRendersDynamicBadgeAndAccurateSize(): void {
        $fx = $this->resolveFixtures();
        $dosenId = $fx['lecturer_uid'];

        $sentDir = BASE_PATH . '/storage/uploads/permintaan_dosen/selesai';
        if (!is_dir($sentDir)) {
            mkdir($sentDir, 0750, true);
        }
        $suffix = bin2hex(random_bytes(4));

        // 1. Berkas .docx kecil (300 byte) -> badge biru DOCX + ukuran 1 KB (bukan 0 KB, bukan 193 KB)
        $docxTicketId = $this->insertTempTicket([
            'title'                    => 'Tiket Kartu Kirim Langsung DOCX',
            'document_type_id'         => $fx['doc_type_id'],
            'requester_id'             => $dosenId,
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
            'sent_file_name'           => 'Surat_Keterangan_Aktif.docx',
            'sent_file_path'           => "storage/uploads/permintaan_dosen/selesai/card_{$suffix}.docx",
            'sent_file_size'           => 300,
        ]);

        // 2. Berkas .doc tanpa sent_file_size di DB tapi berkas fisik 2048 byte ada -> badge biru DOC + 2 KB (bukan 193 KB)
        $docRel = "storage/uploads/permintaan_dosen/selesai/card_{$suffix}.doc";
        $docAbs = BASE_PATH . '/' . $docRel;
        file_put_contents($docAbs, str_repeat('A', 2048));
        $this->createdFiles[] = $docAbs;

        $docTicketId = $this->insertTempTicket([
            'title'                    => 'Tiket Kartu Kirim Langsung DOC',
            'document_type_id'         => $fx['doc_type_id'],
            'requester_id'             => $dosenId,
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
            'sent_file_name'           => 'Formulir_Revisi.doc',
            'sent_file_path'           => $docRel,
            'sent_file_size'           => null,
        ]);

        // 3. Berkas .pdf tanpa sent_file_size & tanpa file fisik -> badge merah PDF + tidak ada angka palsu 193 KB
        $pdfTicketId = $this->insertTempTicket([
            'title'                    => 'Tiket Kartu Kirim Langsung PDF',
            'document_type_id'         => $fx['doc_type_id'],
            'requester_id'             => $dosenId,
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
            'sent_file_name'           => 'Surat_Pengantar.pdf',
            'sent_file_path'           => "storage/uploads/permintaan_dosen/selesai/missing_{$suffix}.pdf",
            'sent_file_size'           => null,
        ]);

        $renderCard = function (int $ticketId) use ($dosenId): string {
            $res = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$dosenId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$dosenId}, 'role' => 'dosen', 'name' => 'Dosen Uji']);
(new \\App\\Controllers\\Dosen\\MintaSuratController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}');
PHP);
            $html = $res['stdout'];
            $pos = strpos($html, 'Berkas dari Staff TU');
            $this->assertTrue($pos !== false, 'Halaman detail harus merender kartu Berkas dari Staff TU untuk tiket ' . $ticketId);
            return substr($html, $pos, 4000);
        };

        $docxCard = $renderCard($docxTicketId);
        $this->assertTrue(str_contains($docxCard, '#EFF6FF') && str_contains($docxCard, '#1D4ED8'), 'Kartu berkas .docx harus memakai warna badge biru (#EFF6FF / #1D4ED8).');
        $this->assertTrue(str_contains($docxCard, '>DOCX<'), 'Kartu berkas .docx harus menampilkan label ekstensi DOCX.');
        $this->assertTrue(!str_contains($docxCard, '>PDF<'), 'Kartu berkas .docx tidak boleh menampilkan label PDF.');
        $this->assertTrue(str_contains($docxCard, '1 KB'), 'Berkas 300 byte harus diformat sebagai 1 KB (bukan 0 KB). Card: ' . $docxCard);
        $this->assertTrue(!str_contains($docxCard, '193 KB'), 'Kartu berkas tidak boleh memakai ukuran fallback palsu 193 KB.');

        $docCard = $renderCard($docTicketId);
        $this->assertTrue(str_contains($docCard, '#EFF6FF') && str_contains($docCard, '#1D4ED8'), 'Kartu berkas .doc harus memakai warna badge biru (#EFF6FF / #1D4ED8).');
        $this->assertTrue(str_contains($docCard, '>DOC<'), 'Kartu berkas .doc harus menampilkan label ekstensi DOC.');
        $this->assertTrue(str_contains($docCard, '2 KB'), 'Berkas .doc 2048 byte dengan sent_file_size NULL harus membaca ukuran fisik 2 KB.');
        $this->assertTrue(!str_contains($docCard, '193 KB'), 'Kartu berkas .doc tidak boleh memakai ukuran fallback palsu 193 KB.');

        $pdfCard = $renderCard($pdfTicketId);
        $this->assertTrue(str_contains($pdfCard, '#FFF1F0') && str_contains($pdfCard, '#BA1A1A'), 'Kartu berkas .pdf harus memakai warna badge merah (#FFF1F0 / #BA1A1A).');
        $this->assertTrue(str_contains($pdfCard, '>PDF<'), 'Kartu berkas .pdf harus menampilkan label ekstensi PDF.');
        $this->assertTrue(!str_contains($pdfCard, '193 KB'), 'Kartu berkas .pdf tanpa ukuran tidak boleh memakai angka fallback palsu 193 KB.');
    }
}
