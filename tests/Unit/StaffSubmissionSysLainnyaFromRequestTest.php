<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Tiket 08 (Perbaikan alur tiket permintaan dosen):
 * Dukungan Eksklusif Lainnya (Bebas Template) (SYS-LAINNYA) pada Buat Surat dari Tiket Lainnya.
 */
class StaffSubmissionSysLainnyaFromRequestTest {
    private PDO $db;
    /** @var int[] */
    private array $createdRequestIds = [];
    /** @var int[] */
    private array $createdDocIds = [];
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
            'testCreateShowsAndAutoSelectsLainnyaOnlyForActiveLainnyaTicket',
            'testStoreRejectsSysLainnyaOutsideLainnyaTicketContext',
            'testStoreAndValidatePdfAcceptSysLainnyaWithOptionalQrAndNomorSuratMarkers',
            'testHistoricalCategoryLainnyaTicketWithNonSysDocTypeIdSupportsCreateValidateAndStore',
            'testFinalizationSignedUpdatesTicketToSelesaiWithAndWithoutNomorSurat',
            'testRejectAndWithdrawResetLainnyaTicketToBaruWithNullDocument',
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

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ' (expected=' . var_export($expected, true) . ', actual=' . var_export($actual, true) . ')');
        }
    }

    private function cleanup(): void {
        TestDbCleanup::deleteDocuments($this->db, $this->createdDocIds, true);
        $this->createdDocIds = [];
        if ($this->createdRequestIds !== []) {
            $placeholders = implode(',', array_fill(0, count($this->createdRequestIds), '?'));
            $this->db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$placeholders})")->execute($this->createdRequestIds);
            $this->db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$placeholders})")->execute($this->createdRequestIds);
            $this->createdRequestIds = [];
        }
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    /**
     * @return array{
     *   jtik_staff_uid:int,
     *   jtik_jurusan_id:int,
     *   jtik_lecturer_uid:int,
     *   regular_doc_type_id:int,
     *   sys_lainnya_id:int,
     *   signer_position_id:int,
     *   signer_user_id:int
     * }
     */
    private function resolveFixtures(): array {
        $staffRow = $this->db->query(
            "SELECT s.user_id, COALESCE(au.parent_id, au.id) AS jurusan_id
               FROM staff s
               JOIN academic_units au ON s.academic_unit_id = au.id
              WHERE au.id = 2 OR au.parent_id = 1
              LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);

        $lectUid = (int) $this->db->query(
            "SELECT l.user_id
               FROM lecturers l
               JOIN academic_units au ON l.academic_unit_id = au.id
              WHERE (au.id = 1 OR au.parent_id = 1)
              LIMIT 1"
        )->fetchColumn();

        $regularDocTypeId = (int) $this->db->query(
            "SELECT id
               FROM document_types
              WHERE is_active = 1
                AND category = 'pejabat'
                AND code <> 'SYS-LAINNYA'
                AND (academic_unit_id IS NULL OR academic_unit_id IN (1, 2))
              ORDER BY id ASC
              LIMIT 1"
        )->fetchColumn();

        $lainnyaType = (new DocumentType())->findActiveLainnyaType();
        $sysLainnyaId = (int) ($lainnyaType['id'] ?? 0);

        $signerRow = $this->db->query(
            "SELECT l.id AS position_id, l.user_id AS signer_user_id
               FROM lecturers l
               JOIN users u ON u.id = l.user_id
               JOIN academic_units au ON l.academic_unit_id = au.id
              WHERE u.is_active = 1
                AND (au.id = 1 OR au.parent_id = 1)
              ORDER BY l.id ASC
              LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);

        if (!$staffRow || $lectUid <= 0 || $regularDocTypeId <= 0 || $sysLainnyaId <= 0 || !$signerRow) {
            throw new RuntimeException('Fixture JTIK / SYS-LAINNYA / penandatangan tidak lengkap.');
        }

        return [
            'jtik_staff_uid'      => (int) $staffRow['user_id'],
            'jtik_jurusan_id'     => (int) $staffRow['jurusan_id'],
            'jtik_lecturer_uid'   => $lectUid,
            'regular_doc_type_id' => $regularDocTypeId,
            'sys_lainnya_id'      => $sysLainnyaId,
            'signer_position_id'  => (int) $signerRow['position_id'],
            'signer_user_id'      => (int) $signerRow['signer_user_id'],
        ];
    }

    private function insertTempTicket(int $docTypeId, int $requesterId, string $purpose, string $status = 'baru', ?string $docTypeCategory = null): array {
        $code = 'PMT-TEST-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen
                (request_code, title, document_type_id, document_type_category, requester_id, purpose, needed_by, status)
            VALUES
                (:request_code, :title, :document_type_id, :document_type_category, :requester_id, :purpose, :needed_by, :status)
            RETURNING id
        ");
        $stmt->execute([
            'request_code'           => $code,
            'title'                  => 'Permintaan Test',
            'document_type_id'       => $docTypeId,
            'document_type_category' => $docTypeCategory,
            'requester_id'           => $requesterId,
            'purpose'                => $purpose,
            'needed_by'              => '2026-12-28',
            'status'                 => $status,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $id;
        return ['id' => $id, 'request_code' => $code];
    }

    private function renderCreate(int $staffUid, ?int $fromRequestId = null): string {
        $getAssign = $fromRequestId !== null ? "\$_GET = ['from_request' => '{$fromRequestId}'];" : "\$_GET = [];";
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
{$getAssign}
\\App\\Helpers\\Session::set('user_id', {$staffUid});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$staffUid}, 'role' => 'staff_tu', 'name' => 'Staff TU']);
ob_start();
(new \\App\\Controllers\\Staff\\SubmissionController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP);
        if ($res['code'] !== 0) {
            throw new RuntimeException('Isolated create() gagal: ' . $res['stderr']);
        }
        return $res['stdout'];
    }

    public function testCreateShowsAndAutoSelectsLainnyaOnlyForActiveLainnyaTicket(): void {
        $fx = $this->resolveFixtures();

        $lainnyaTicket = $this->insertTempTicket(
            $fx['sys_lainnya_id'],
            $fx['jtik_lecturer_uid'],
            'Surat Pengantar Kerja Sama Riset Bebas Template'
        );
        $regularTicket = $this->insertTempTicket(
            $fx['regular_doc_type_id'],
            $fx['jtik_lecturer_uid'],
            'Permohonan Surat Tugas Reguler'
        );

        // (a) from_request ke tiket Lainnya -> opsi Lainnya (Bebas Template) muncul & terpilih otomatis
        $htmlLainnya = $this->renderCreate($fx['jtik_staff_uid'], $lainnyaTicket['id']);
        $expectedOption = '<option value="' . $fx['sys_lainnya_id'] . '" data-category="pejabat" selected>Lainnya (Bebas Template)</option>';
        $this->assertTrue(
            str_contains($htmlLainnya, $expectedOption),
            'Dropdown Jenis Dokumen harus menyertakan dan memilih otomatis opsi Lainnya (Bebas Template) untuk tiket Lainnya.'
        );

        // (b1) Buat Surat reguler (tanpa from_request) -> opsi Lainnya (Bebas Template) tidak boleh muncul
        $htmlRegular = $this->renderCreate($fx['jtik_staff_uid'], null);
        $this->assertTrue(
            !str_contains($htmlRegular, 'Lainnya (Bebas Template)')
            && !str_contains($htmlRegular, 'value="' . $fx['sys_lainnya_id'] . '"'),
            'Buat Surat reguler tanpa from_request tidak boleh menampilkan opsi Lainnya (Bebas Template) / SYS-LAINNYA.'
        );

        // (b2) from_request ke tiket non-Lainnya -> opsi Lainnya (Bebas Template) tidak boleh muncul
        $htmlNonLainnyaTicket = $this->renderCreate($fx['jtik_staff_uid'], $regularTicket['id']);
        $this->assertTrue(
            !str_contains($htmlNonLainnyaTicket, 'Lainnya (Bebas Template)')
            && !str_contains($htmlNonLainnyaTicket, 'value="' . $fx['sys_lainnya_id'] . '"'),
            'Buat Surat dari tiket non-Lainnya tidak boleh menampilkan opsi Lainnya (Bebas Template) / SYS-LAINNYA.'
        );
    }

    /**
     * @param array<int, array{text:string, x:int|float, y:int|float}> $items
     */
    private function createTestPdfWithMarkers(string $outputPath, array $items): void {
        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $itemsJson = json_encode($items, JSON_UNESCAPED_UNICODE);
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
})().catch((err) => { console.error(err); process.exit(1); });
JS;
        $tmpJs = sys_get_temp_dir() . '/signet_pdfgen_' . bin2hex(random_bytes(4)) . '.js';
        $this->cleanupFiles[] = $tmpJs;
        file_put_contents($tmpJs, $js);
        $output = [];
        $code = 0;
        exec('node ' . escapeshellarg($tmpJs) . ' 2>&1', $output, $code);
        if ($code !== 0 || !is_file($outputPath)) {
            throw new RuntimeException('Gagal membuat PDF uji: ' . implode("\n", $output));
        }
    }

    /**
     * @param array<string, mixed> $post
     * @return array{redirect:string, errors:array<string,string>, flash:array<string,string>, stdout:string}
     */
    private function callStore(int $staffUid, array $post, string $pdfPath, string $pdfName = 'surat.pdf'): array {
        $postExport = var_export($post, true);
        $pdfEsc = var_export($pdfPath, true);
        $pdfNameEsc = var_export($pdfName, true);
        $basePathEsc = var_export(BASE_PATH, true);

        $script = <<<PHP
<?php
namespace App\Helpers {
    function move_uploaded_file(string \$from, string \$to): bool {
        return @copy(\$from, \$to);
    }
}
namespace {
    define('BASE_PATH', {$basePathEsc});
    require_once BASE_PATH . '/app/Helpers/functions.php';
    spl_autoload_register(function (\$class) {
        \$prefixes = [
            'Core\\\\' => BASE_PATH . '/core/',
            'App\\\\'  => BASE_PATH . '/app/',
        ];
        foreach (\$prefixes as \$prefix => \$baseDir) {
            if (strncmp(\$prefix, \$class, strlen(\$prefix)) === 0) {
                \$file = \$baseDir . str_replace('\\\\', '/', substr(\$class, strlen(\$prefix))) . '.php';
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
    register_shutdown_function(function () {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        echo "\n__JSON__=" . json_encode([
            'errors' => \\App\\Helpers\\Session::get('form_errors', []),
            'flash'  => \\App\\Helpers\\Session::get('_flash', []),
        ]);
    });
    echo "BEFORE\n";
    \$_SERVER['REQUEST_METHOD'] = 'POST';
    \$_POST = {$postExport};
    \$_FILES = [
        'document' => [
            'name'     => {$pdfNameEsc},
            'type'     => 'application/pdf',
            'tmp_name' => {$pdfEsc},
            'error'    => UPLOAD_ERR_OK,
            'size'     => (int) filesize({$pdfEsc}),
        ],
    ];
    \\App\\Helpers\\Session::set('user_id', {$staffUid});
    \\App\\Helpers\\Session::set('role', 'staff_tu');
    \\App\\Helpers\\Session::set('user', ['id' => {$staffUid}, 'role' => 'staff_tu', 'name' => 'Staff TU']);
    \$_POST['submission_token'] = \\App\\Helpers\\SubmissionIdempotency::issue('staff');

    (new \\App\\Controllers\\Staff\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
}
PHP;
        $tmpScript = sys_get_temp_dir() . '/signet_iso_store_' . bin2hex(random_bytes(4)) . '.php';
        file_put_contents($tmpScript, $script);
        try {
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = proc_open('php ' . escapeshellarg($tmpScript), $descriptors, $pipes, BASE_PATH);
            if (!is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan proses PHP terisolasi.');
            }
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]) ?: '';
            $stderr = stream_get_contents($pipes[2]) ?: '';
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            $res = ['code' => $code, 'stdout' => $stdout, 'stderr' => $stderr];
        } finally {
            @unlink($tmpScript);
        }

        if ($res['code'] !== 0) {
            throw new RuntimeException('Isolated store() gagal: ' . $res['stderr']);
        }
        $redirect = '';
        if (preg_match("/window\\.location\\.href = '([^']+)';/", $res['stdout'], $m)) {
            $redirect = stripslashes($m[1]);
        }
        $decoded = [];
        if (preg_match('/__JSON__=(.+)$/s', $res['stdout'], $jm)) {
            $parsed = json_decode(trim($jm[1]), true);
            if (is_array($parsed)) {
                $decoded = $parsed;
            }
        }
        return [
            'redirect' => $redirect,
            'errors'   => is_array($decoded['errors'] ?? null) ? $decoded['errors'] : [],
            'flash'    => is_array($decoded['flash'] ?? null) ? $decoded['flash'] : [],
            'stdout'   => $res['stdout'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function callValidatePdf(int $staffUid, int $docTypeId, string $routeStepsJson, string $pdfPath, ?int $fromRequestId = null): array {
        $stepsEsc = var_export($routeStepsJson, true);
        $pdfEsc = var_export($pdfPath, true);
        $fromReqAssign = $fromRequestId !== null ? "'from_request_id' => '{$fromRequestId}'," : '';
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'document_type_id' => '{$docTypeId}',
    'route_steps'      => {$stepsEsc},
    {$fromReqAssign}
];
\$_FILES = [
    'document' => [
        'name'     => 'uji.pdf',
        'type'     => 'application/pdf',
        'tmp_name' => {$pdfEsc},
        'error'    => UPLOAD_ERR_OK,
        'size'     => (int) filesize({$pdfEsc}),
    ],
];
\\App\\Helpers\\Session::set('user_id', {$staffUid});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$staffUid}, 'role' => 'staff_tu', 'name' => 'Staff TU']);
ob_start();
(new \\App\\Controllers\\Staff\\SubmissionController())->validatePdf(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP);
        if ($res['code'] !== 0) {
            throw new RuntimeException('Isolated validatePdf() gagal: ' . $res['stderr']);
        }
        $decoded = json_decode($res['stdout'], true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Output validatePdf() bukan JSON valid: ' . $res['stdout']);
        }
        return $decoded;
    }

    public function testStoreRejectsSysLainnyaOutsideLainnyaTicketContext(): void {
        $fx = $this->resolveFixtures();
        $pdf = sys_get_temp_dir() . '/signet_sys_lainnya_rej_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdf;
        $this->createTestPdfWithMarkers($pdf, [
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
        ]);

        $stepsJson = json_encode([
            ['position_id' => $fx['signer_position_id'], 'action' => 'sign', 'signature_marker' => '{{ttd_1}}'],
        ]);

        // 1. Pengajuan reguler (tanpa from_request_id) mencoba kirim SYS-LAINNYA -> ditolak
        $resRegular = $this->callStore($fx['jtik_staff_uid'], [
            'title'            => 'Percobaan SYS-LAINNYA Reguler',
            'subject_type'     => 'dosen',
            'applicant_id'     => (string) $fx['jtik_lecturer_uid'],
            'document_type_id' => (string) $fx['sys_lainnya_id'],
            'route_steps'      => $stepsJson,
            'declaration'      => '1',
        ], $pdf);
        $this->assertTrue(
            !empty($resRegular['errors']['document_type_id']),
            'store() reguler dengan SYS-LAINNYA harus ditolak pada document_type_id. Output: ' . $resRegular['stdout']
        );

        // 2. Pengajuan dari tiket non-Lainnya mencoba kirim SYS-LAINNYA -> ditolak
        $regularTicket = $this->insertTempTicket(
            $fx['regular_doc_type_id'],
            $fx['jtik_lecturer_uid'],
            'Permohonan Surat Tugas Reguler'
        );
        $resNonLainnya = $this->callStore($fx['jtik_staff_uid'], [
            'from_request_id'  => (string) $regularTicket['id'],
            'title'            => 'Percobaan SYS-LAINNYA dari Tiket Reguler',
            'subject_type'     => 'dosen',
            'applicant_id'     => (string) $fx['jtik_lecturer_uid'],
            'document_type_id' => (string) $fx['sys_lainnya_id'],
            'route_steps'      => $stepsJson,
            'declaration'      => '1',
        ], $pdf);
        $this->assertTrue(
            !empty($resNonLainnya['errors']['document_type_id']),
            'store() dari tiket non-Lainnya dengan SYS-LAINNYA harus ditolak pada document_type_id. Output: ' . $resNonLainnya['stdout']
        );
    }

    public function testStoreAndValidatePdfAcceptSysLainnyaWithOptionalQrAndNomorSuratMarkers(): void {
        $fx = $this->resolveFixtures();
        $lainnyaTicket = $this->insertTempTicket(
            $fx['sys_lainnya_id'],
            $fx['jtik_lecturer_uid'],
            'Permohonan Surat Pengantar Kunjungan Industri Bebas Template'
        );

        // PDF hanya memuat {{ttd_1}} (tanpa {{qr_verifikasi}} dan tanpa {{nomor_surat}})
        $pdf = sys_get_temp_dir() . '/signet_sys_lainnya_ok_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdf;
        $this->createTestPdfWithMarkers($pdf, [
            ['text' => 'Surat Pengantar Kunjungan Industri', 'x' => 72, 'y' => 750],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 580],
        ]);

        $stepsJson = json_encode([
            ['position_id' => $fx['signer_position_id'], 'action' => 'sign', 'signature_marker' => '{{ttd_1}}'],
        ]);

        // 1. validatePdf() harus lolos hanya dengan {{ttd_1}} saat disertai from_request_id tiket Lainnya
        $scan = $this->callValidatePdf($fx['jtik_staff_uid'], $fx['sys_lainnya_id'], $stepsJson, $pdf, $lainnyaTicket['id']);
        $this->assertTrue(
            !empty($scan['success']) && !empty($scan['verified']),
            'validatePdf() untuk SYS-LAINNYA harus lolos tanpa {{qr_verifikasi}} dan {{nomor_surat}}. Response: ' . json_encode($scan)
        );

        // 2. store() harus berhasil membuat dokumen pejabat, menautkan related_document_id, dan mengubah status tiket ke diproses
        $resStore = $this->callStore($fx['jtik_staff_uid'], [
            'from_request_id'  => (string) $lainnyaTicket['id'],
            'title'            => 'Surat Pengantar Kunjungan Industri Bebas Template',
            'subject_type'     => 'dosen',
            'applicant_id'     => (string) $fx['jtik_lecturer_uid'],
            'document_type_id' => (string) $fx['sys_lainnya_id'],
            'route_steps'      => $stepsJson,
            'declaration'      => '1',
        ], $pdf, 'pengantar_bebas_template.pdf');

        $this->assertTrue(
            empty($resStore['errors']) && str_contains($resStore['redirect'], '/staff/pengajuan-saya/dalam-proses'),
            'store() SYS-LAINNYA dari tiket Lainnya harus berhasil dan redirect ke dalam-proses. Output: ' . $resStore['stdout']
        );

        $ticketRow = $this->db->query("SELECT status, related_document_id FROM permintaan_dosen WHERE id = " . (int) $lainnyaTicket['id'])->fetch(PDO::FETCH_ASSOC);
        $docId = (int) ($ticketRow['related_document_id'] ?? 0);
        if ($docId > 0) {
            $this->createdDocIds[] = $docId;
        }
        $this->assertSame('diproses', (string) ($ticketRow['status'] ?? ''), 'Status tiket harus berpindah ke diproses.');
        $this->assertTrue($docId > 0, 'related_document_id pada tiket harus tertaut.');

        $docRow = $this->db->query("SELECT document_type_id, route_type, applicant_academic_unit_id, has_letter_number_marker FROM documents WHERE id = {$docId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame($fx['sys_lainnya_id'], (int) ($docRow['document_type_id'] ?? 0), 'document_type_id harus SYS-LAINNYA.');
        $this->assertSame('pejabat', (string) ($docRow['route_type'] ?? ''), 'route_type harus pejabat.');
        $this->assertSame($fx['jtik_jurusan_id'], (int) ($docRow['applicant_academic_unit_id'] ?? 0), 'applicant_academic_unit_id harus jurusan induk.');
        $this->assertSame(0, (int) ($docRow['has_letter_number_marker'] ?? -1), 'has_letter_number_marker harus 0 bila PDF tidak memuat {{nomor_surat}}.');
    }

    public function testHistoricalCategoryLainnyaTicketWithNonSysDocTypeIdSupportsCreateValidateAndStore(): void {
        $fx = $this->resolveFixtures();
        // Simulasi tiket historis/seeder (seperti PMT-2026-0833): document_type_id non-SYS-LAINNYA, document_type_category = 'Lainnya'
        $histTicket = $this->insertTempTicket(
            $fx['regular_doc_type_id'],
            $fx['jtik_lecturer_uid'],
            'Surat Pengantar Historis Kategori Lainnya',
            'baru',
            'Lainnya'
        );

        // 1. create(?from_request=...) harus menyertakan & memilih otomatis Lainnya (Bebas Template)
        $html = $this->renderCreate($fx['jtik_staff_uid'], $histTicket['id']);
        $expectedOption = '<option value="' . $fx['sys_lainnya_id'] . '" data-category="pejabat" selected>Lainnya (Bebas Template)</option>';
        $this->assertTrue(
            str_contains($html, $expectedOption),
            'Tiket historis dengan document_type_category=Lainnya harus menyertakan dan memilih otomatis Lainnya (Bebas Template).'
        );

        // 2. validatePdf() harus lolos hanya dengan {{ttd_1}} untuk tiket kategori Lainnya
        $pdf = sys_get_temp_dir() . '/signet_sys_lainnya_hist_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdf;
        $this->createTestPdfWithMarkers($pdf, [
            ['text' => 'Surat Pengantar Historis', 'x' => 72, 'y' => 750],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 580],
        ]);
        $stepsJson = json_encode([
            ['position_id' => $fx['signer_position_id'], 'action' => 'sign', 'signature_marker' => '{{ttd_1}}'],
        ]);
        $scan = $this->callValidatePdf($fx['jtik_staff_uid'], $fx['sys_lainnya_id'], $stepsJson, $pdf, $histTicket['id']);
        $this->assertTrue(
            !empty($scan['success']) && !empty($scan['verified']),
            'validatePdf() harus menerima SYS-LAINNYA untuk tiket document_type_category=Lainnya. Response: ' . json_encode($scan)
        );

        // 3. store() harus menerima SYS-LAINNYA, menautkan dokumen ke tiket, dan mengubah status ke diproses
        $resStore = $this->callStore($fx['jtik_staff_uid'], [
            'from_request_id'  => (string) $histTicket['id'],
            'title'            => 'Surat Pengantar Historis Kategori Lainnya',
            'subject_type'     => 'dosen',
            'applicant_id'     => (string) $fx['jtik_lecturer_uid'],
            'document_type_id' => (string) $fx['sys_lainnya_id'],
            'route_steps'      => $stepsJson,
            'declaration'      => '1',
        ], $pdf, 'historis_lainnya.pdf');
        $this->assertTrue(
            empty($resStore['errors']) && str_contains($resStore['redirect'], '/staff/pengajuan-saya/dalam-proses'),
            'store() harus menerima SYS-LAINNYA untuk tiket document_type_category=Lainnya. Output: ' . $resStore['stdout']
        );

        $ticketRow = $this->db->query("SELECT status, related_document_id FROM permintaan_dosen WHERE id = " . (int) $histTicket['id'])->fetch(PDO::FETCH_ASSOC);
        $docId = (int) ($ticketRow['related_document_id'] ?? 0);
        if ($docId > 0) {
            $this->createdDocIds[] = $docId;
        }
        $this->assertSame('diproses', (string) ($ticketRow['status'] ?? ''), 'Status tiket historis harus berpindah ke diproses.');
        $this->assertTrue($docId > 0, 'related_document_id pada tiket historis harus tertaut.');
    }

    public function testFinalizationSignedUpdatesTicketToSelesaiWithAndWithoutNomorSurat(): void {
        $fx = $this->resolveFixtures();
        $stepsJson = json_encode([
            ['position_id' => $fx['signer_position_id'], 'action' => 'sign', 'signature_marker' => '{{ttd_1}}'],
        ]);

        // Kasus A: Tanpa {{nomor_surat}} -> signed, tanpa alokasi nomor surat, tiket -> selesai
        $ticketNoNum = $this->insertTempTicket(
            $fx['sys_lainnya_id'],
            $fx['jtik_lecturer_uid'],
            'Surat Bebas Template Tanpa Nomor'
        );
        $pdfNoNum = sys_get_temp_dir() . '/signet_sys_lainnya_nonum_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdfNoNum;
        $this->createTestPdfWithMarkers($pdfNoNum, [
            ['text' => 'Dokumen Bebas Template Tanpa Nomor', 'x' => 72, 'y' => 750],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 580],
        ]);
        $resNoNum = $this->callStore($fx['jtik_staff_uid'], [
            'from_request_id'  => (string) $ticketNoNum['id'],
            'title'            => 'Surat Bebas Template Tanpa Nomor',
            'subject_type'     => 'dosen',
            'applicant_id'     => (string) $fx['jtik_lecturer_uid'],
            'document_type_id' => (string) $fx['sys_lainnya_id'],
            'route_steps'      => $stepsJson,
            'declaration'      => '1',
        ], $pdfNoNum, 'tanpa_nomor.pdf');
        $this->assertTrue(empty($resNoNum['errors']), 'store() tanpa {{nomor_surat}} harus berhasil.');
        $docNoNumId = (int) $this->db->query("SELECT related_document_id FROM permintaan_dosen WHERE id = " . (int) $ticketNoNum['id'])->fetchColumn();
        $this->createdDocIds[] = $docNoNumId;

        $allocatedNoNum = \App\Services\DocumentWorkflow::signStep(
            $docNoNumId,
            1,
            $fx['signer_user_id'],
            'password123',
            hash('sha256', 'sys-lainnya-nonum-' . $docNoNumId)
        );
        $this->assertSame('', trim((string) $allocatedNoNum), 'SYS-LAINNYA tanpa {{nomor_surat}} tidak boleh mengalokasikan Nomor Surat Resmi.');
        $docNoNumAfter = $this->db->query("SELECT status, letter_number FROM documents WHERE id = {$docNoNumId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('signed', (string) ($docNoNumAfter['status'] ?? ''), 'Status dokumen harus signed.');
        $this->assertTrue(empty($docNoNumAfter['letter_number']), 'letter_number harus kosong.');
        $ticketNoNumAfter = $this->db->query("SELECT status FROM permintaan_dosen WHERE id = " . (int) $ticketNoNum['id'])->fetchColumn();
        $this->assertSame('selesai', (string) $ticketNoNumAfter, 'Tiket harus otomatis berubah ke selesai saat dokumen signed.');

        // Kasus B: Dengan {{nomor_surat}} -> signed, mengalokasikan nomor surat jurusan induk, tiket -> selesai
        $ticketWithNum = $this->insertTempTicket(
            $fx['sys_lainnya_id'],
            $fx['jtik_lecturer_uid'],
            'Surat Bebas Template Dengan Nomor'
        );
        $pdfWithNum = sys_get_temp_dir() . '/signet_sys_lainnya_withnum_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdfWithNum;
        $this->createTestPdfWithMarkers($pdfWithNum, [
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 72, 'y' => 760],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 580],
            ['text' => '{{qr_verifikasi}}', 'x' => 420, 'y' => 580],
        ]);
        $resWithNum = $this->callStore($fx['jtik_staff_uid'], [
            'from_request_id'  => (string) $ticketWithNum['id'],
            'title'            => 'Surat Bebas Template Dengan Nomor',
            'subject_type'     => 'dosen',
            'applicant_id'     => (string) $fx['jtik_lecturer_uid'],
            'document_type_id' => (string) $fx['sys_lainnya_id'],
            'route_steps'      => $stepsJson,
            'declaration'      => '1',
        ], $pdfWithNum, 'dengan_nomor.pdf');
        $this->assertTrue(empty($resWithNum['errors']), 'store() dengan {{nomor_surat}} harus berhasil.');
        $docWithNumId = (int) $this->db->query("SELECT related_document_id FROM permintaan_dosen WHERE id = " . (int) $ticketWithNum['id'])->fetchColumn();
        $this->createdDocIds[] = $docWithNumId;

        $allocatedWithNum = \App\Services\DocumentWorkflow::signStep(
            $docWithNumId,
            1,
            $fx['signer_user_id'],
            'password123',
            hash('sha256', 'sys-lainnya-withnum-' . $docWithNumId)
        );
        $this->assertTrue(trim((string) $allocatedWithNum) !== '', 'SYS-LAINNYA dengan {{nomor_surat}} harus mengalokasikan Nomor Surat Resmi.');
        $docWithNumAfter = $this->db->query("SELECT status, letter_number FROM documents WHERE id = {$docWithNumId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('signed', (string) ($docWithNumAfter['status'] ?? ''), 'Status dokumen harus signed.');
        $this->assertSame((string) $allocatedWithNum, (string) ($docWithNumAfter['letter_number'] ?? ''), 'letter_number harus tersimpan pada dokumen.');
        $issuingUnitId = (int) $this->db->query("SELECT academic_unit_id FROM letter_numbers WHERE document_id = {$docWithNumId} ORDER BY id DESC LIMIT 1")->fetchColumn();
        $this->assertSame($fx['jtik_jurusan_id'], $issuingUnitId, 'Nomor Surat Resmi harus diterbitkan oleh jurusan induk (ADR-0013).');
        $ticketWithNumAfter = $this->db->query("SELECT status FROM permintaan_dosen WHERE id = " . (int) $ticketWithNum['id'])->fetchColumn();
        $this->assertSame('selesai', (string) $ticketWithNumAfter, 'Tiket harus otomatis berubah ke selesai saat dokumen signed.');
    }

    public function testRejectAndWithdrawResetLainnyaTicketToBaruWithNullDocument(): void {
        $fx = $this->resolveFixtures();
        $stepsJson = json_encode([
            ['position_id' => $fx['signer_position_id'], 'action' => 'sign', 'signature_marker' => '{{ttd_1}}'],
        ]);

        // 1. Penolakan Dokumen -> tiket kembali ke baru & related_document_id = NULL
        $ticketRej = $this->insertTempTicket(
            $fx['sys_lainnya_id'],
            $fx['jtik_lecturer_uid'],
            'Surat Bebas Template Uji Tolak'
        );
        $pdfRej = sys_get_temp_dir() . '/signet_sys_lainnya_rejdoc_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdfRej;
        $this->createTestPdfWithMarkers($pdfRej, [['text' => '{{ttd_1}}', 'x' => 100, 'y' => 580]]);

        $this->callStore($fx['jtik_staff_uid'], [
            'from_request_id'  => (string) $ticketRej['id'],
            'title'            => 'Surat Bebas Template Uji Tolak',
            'subject_type'     => 'dosen',
            'applicant_id'     => (string) $fx['jtik_lecturer_uid'],
            'document_type_id' => (string) $fx['sys_lainnya_id'],
            'route_steps'      => $stepsJson,
            'declaration'      => '1',
        ], $pdfRej, 'uji_tolak.pdf');
        $docRejId = (int) $this->db->query("SELECT related_document_id FROM permintaan_dosen WHERE id = " . (int) $ticketRej['id'])->fetchColumn();
        $this->createdDocIds[] = $docRejId;
        $this->assertTrue($docRejId > 0, 'Dokumen untuk uji tolak harus terbentuk.');

        \App\Services\DocumentWorkflow::rejectDocument($docRejId, $fx['signer_user_id'], 'Format bebas template perlu diperbaiki', 1);
        $ticketRejAfter = $this->db->query("SELECT status, related_document_id FROM permintaan_dosen WHERE id = " . (int) $ticketRej['id'])->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('baru', (string) ($ticketRejAfter['status'] ?? ''), 'Penolakan dokumen resmi harus mengembalikan status tiket ke baru.');
        $this->assertSame(null, $ticketRejAfter['related_document_id'], 'Penolakan dokumen resmi harus mengosongkan related_document_id.');

        // 2. Penarikan Dokumen -> tiket kembali ke baru & related_document_id = NULL
        $ticketWd = $this->insertTempTicket(
            $fx['sys_lainnya_id'],
            $fx['jtik_lecturer_uid'],
            'Surat Bebas Template Uji Tarik'
        );
        $pdfWd = sys_get_temp_dir() . '/signet_sys_lainnya_wddoc_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdfWd;
        $this->createTestPdfWithMarkers($pdfWd, [['text' => '{{ttd_1}}', 'x' => 100, 'y' => 580]]);

        $this->callStore($fx['jtik_staff_uid'], [
            'from_request_id'  => (string) $ticketWd['id'],
            'title'            => 'Surat Bebas Template Uji Tarik',
            'subject_type'     => 'dosen',
            'applicant_id'     => (string) $fx['jtik_lecturer_uid'],
            'document_type_id' => (string) $fx['sys_lainnya_id'],
            'route_steps'      => $stepsJson,
            'declaration'      => '1',
        ], $pdfWd, 'uji_tarik.pdf');
        $docWdId = (int) $this->db->query("SELECT related_document_id FROM permintaan_dosen WHERE id = " . (int) $ticketWd['id'])->fetchColumn();
        $this->createdDocIds[] = $docWdId;
        $this->assertTrue($docWdId > 0, 'Dokumen untuk uji tarik harus terbentuk.');

        \App\Services\DocumentWorkflow::withdraw($docWdId, $fx['jtik_staff_uid'], 'Ditarik oleh Staff TU untuk koreksi');
        $ticketWdAfter = $this->db->query("SELECT status, related_document_id FROM permintaan_dosen WHERE id = " . (int) $ticketWd['id'])->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('baru', (string) ($ticketWdAfter['status'] ?? ''), 'Penarikan dokumen resmi harus mengembalikan status tiket ke baru.');
        $this->assertSame(null, $ticketWdAfter['related_document_id'], 'Penarikan dokumen resmi harus mengosongkan related_document_id.');
    }
}
