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
            'testCreateAlwaysShowsLainnyaAtEndAndAutoSelectsOnlyForLainnyaTicket',
            'testRegularSysLainnyaValidatePdfAndStoreForAllSubjectTypesAndBatchExclusion',
            'testStoreAndValidatePdfAcceptSysLainnyaWithOptionalQrAndNomorSuratMarkers',
            'testHistoricalCategoryLainnyaTicketWithNonSysDocTypeIdSupportsCreateValidateAndStore',
            'testFinalizationSignedUpdatesTicketToSelesaiWithAndWithoutNomorSurat',
            'testRejectAndWithdrawResetLainnyaTicketToBaruWithNullDocument',
            'testTemplateFieldHiddenAndResetWhenSysLainnyaSelected',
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

    /**
     * @param array<string, mixed> $oldInput
     * @param array<string, string> $formErrors
     */
    private function renderCreate(int $staffUid, ?int $fromRequestId = null, array $oldInput = [], array $formErrors = []): string {
        $getAssign = $fromRequestId !== null ? "\$_GET = ['from_request' => '{$fromRequestId}'];" : "\$_GET = [];";
        $oldExport = var_export($oldInput, true);
        $errExport = var_export($formErrors, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
{$getAssign}
\\App\\Helpers\\Session::set('user_id', {$staffUid});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$staffUid}, 'role' => 'staff_tu', 'name' => 'Staff TU']);
if ({$oldExport} !== []) {
    \\App\\Helpers\\Session::set('old_input', {$oldExport});
}
if ({$errExport} !== []) {
    \\App\\Helpers\\Session::set('form_errors', {$errExport});
}
ob_start();
(new \\App\\Controllers\\Staff\\SubmissionController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP);
        if ($res['code'] !== 0) {
            throw new RuntimeException('Isolated create() gagal: ' . $res['stderr']);
        }
        return $res['stdout'];
    }

    public function testCreateAlwaysShowsLainnyaAtEndAndAutoSelectsOnlyForLainnyaTicket(): void {
        $fx = $this->resolveFixtures();

        $staffProdiUid = (int) $this->db->query(
            "SELECT s.user_id
               FROM staff s
               JOIN academic_units au ON s.academic_unit_id = au.id
              WHERE au.type = 'prodi' AND au.parent_id = 1
              ORDER BY s.user_id ASC
              LIMIT 1"
        )->fetchColumn();
        $staffJurusanUid = (int) $this->db->query(
            "SELECT s.user_id
               FROM staff s
               JOIN academic_units au ON s.academic_unit_id = au.id
              WHERE au.type = 'jurusan' AND au.id = 1
              ORDER BY s.user_id ASC
              LIMIT 1"
        )->fetchColumn();
        $this->assertTrue($staffProdiUid > 0 && $staffJurusanUid > 0, 'Fixture Staff TU Prodi dan Staff TU Jurusan JTIK harus tersedia.');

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

        $extractOptions = function (string $html): array {
            if (!preg_match('/<select[^>]*id="ssDocumentType"[^>]*>(.*?)<\/select>/si', $html, $m)) {
                throw new RuntimeException('Dropdown #ssDocumentType tidak ditemukan.');
            }
            $opts = [];
            if (preg_match_all('/<option\s+value="([^"]*)"([^>]*)>(.*?)<\/option>/si', $m[1], $matches, PREG_SET_ORDER)) {
                foreach ($matches as $row) {
                    if (trim($row[1]) === '') {
                        continue;
                    }
                    $opts[] = [
                        'id'       => (int) $row[1],
                        'selected' => (bool) preg_match('/\bselected\b/i', $row[2]),
                        'label'    => trim(html_entity_decode(strip_tags($row[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                    ];
                }
            }
            return $opts;
        };

        // (a) Regular load untuk Staff TU Program Studi & Staff TU Jurusan:
        // SYS-LAINNYA selalu di akhir daftar, bukan terpilih awal (jenis resmi pertama tetap terpilih).
        foreach (['Staff TU Prodi' => $staffProdiUid, 'Staff TU Jurusan' => $staffJurusanUid] as $label => $uid) {
            $htmlRegular = $this->renderCreate($uid, null);
            $opts = $extractOptions($htmlRegular);
            $this->assertTrue(count($opts) >= 2, "{$label} harus memiliki minimal 1 jenis resmi dan Lainnya (Bebas Template).");
            $lastOpt = $opts[count($opts) - 1];
            $firstOpt = $opts[0];
            $this->assertSame($fx['sys_lainnya_id'], $lastOpt['id'], "{$label}: SYS-LAINNYA harus berada di akhir dropdown.");
            $this->assertSame('Lainnya (Bebas Template)', $lastOpt['label'], "{$label}: label opsi SYS-LAINNYA harus 'Lainnya (Bebas Template)'.");
            $this->assertTrue(!$lastOpt['selected'], "{$label}: SYS-LAINNYA tidak boleh terpilih otomatis pada pengajuan reguler.");
            $this->assertTrue($firstOpt['selected'], "{$label}: jenis dokumen resmi pertama harus tetap terpilih otomatis pada pengajuan reguler.");

            // defaultStepsByType untuk SYS-LAINNYA harus kosong []
            if (!preg_match('/<script[^>]*id="ssConfig"[^>]*>(.*?)<\/script>/si', $htmlRegular, $cfgMatch)) {
                throw new RuntimeException("{$label}: #ssConfig tidak ditemukan.");
            }
            $cfg = json_decode(trim($cfgMatch[1]), true);
            $this->assertTrue(is_array($cfg), "{$label}: #ssConfig harus JSON valid.");
            $this->assertSame([], $cfg['defaultStepsByType'][(string) $fx['sys_lainnya_id']] ?? null, "{$label}: defaultStepsByType untuk SYS-LAINNYA harus kosong.");
        }

        // (b) from_request ke tiket Lainnya -> opsi Lainnya (Bebas Template) tetap di akhir & terpilih otomatis
        $htmlLainnya = $this->renderCreate($fx['jtik_staff_uid'], $lainnyaTicket['id']);
        $optsLainnya = $extractOptions($htmlLainnya);
        $lastLainnya = $optsLainnya[count($optsLainnya) - 1];
        $this->assertSame($fx['sys_lainnya_id'], $lastLainnya['id'], 'Tiket Lainnya: SYS-LAINNYA harus berada di akhir dropdown.');
        $this->assertSame('Lainnya (Bebas Template)', $lastLainnya['label'], 'Tiket Lainnya: label opsi harus Lainnya (Bebas Template).');
        $this->assertTrue($lastLainnya['selected'], 'Tiket Lainnya: SYS-LAINNYA harus terpilih otomatis.');

        // (c) from_request ke tiket non-Lainnya -> SYS-LAINNYA tetap ada di akhir, tetapi tidak terpilih otomatis
        $htmlNonLainnyaTicket = $this->renderCreate($fx['jtik_staff_uid'], $regularTicket['id']);
        $optsNonLainnya = $extractOptions($htmlNonLainnyaTicket);
        $lastNonLainnya = $optsNonLainnya[count($optsNonLainnya) - 1];
        $this->assertSame($fx['sys_lainnya_id'], $lastNonLainnya['id'], 'Tiket non-Lainnya: SYS-LAINNYA tetap berada di akhir dropdown.');
        $this->assertTrue(!$lastNonLainnya['selected'], 'Tiket non-Lainnya: SYS-LAINNYA tidak boleh terpilih otomatis.');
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

    public function testRegularSysLainnyaValidatePdfAndStoreForAllSubjectTypesAndBatchExclusion(): void {
        $fx = $this->resolveFixtures();

        $studentUid = (int) $this->db->query(
            "SELECT st.user_id
               FROM students st
               JOIN users u ON u.id = st.user_id
               JOIN academic_units au ON st.academic_unit_id = au.id
              WHERE u.is_active = 1
                AND (au.id = 2 OR au.parent_id = 1)
              ORDER BY st.user_id ASC
              LIMIT 1"
        )->fetchColumn();
        $this->assertTrue($studentUid > 0, 'Fixture mahasiswa JTIK harus tersedia.');

        $pdfNoNomor = sys_get_temp_dir() . '/signet_sys_lainnya_reg_no_num_' . bin2hex(random_bytes(4)) . '.pdf';
        $pdfWithNomor = sys_get_temp_dir() . '/signet_sys_lainnya_reg_with_num_' . bin2hex(random_bytes(4)) . '.pdf';
        $pdfExtraTtd = sys_get_temp_dir() . '/signet_sys_lainnya_reg_extra_ttd_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdfNoNomor;
        $this->cleanupFiles[] = $pdfWithNomor;
        $this->cleanupFiles[] = $pdfExtraTtd;

        $this->createTestPdfWithMarkers($pdfNoNomor, [
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
        ]);
        $this->createTestPdfWithMarkers($pdfWithNomor, [
            ['text' => '{{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
        ]);
        $this->createTestPdfWithMarkers($pdfExtraTtd, [
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
            ['text' => '{{ttd_2}}', 'x' => 300, 'y' => 600],
        ]);

        $stepsJson = json_encode([
            ['position_id' => $fx['signer_position_id'], 'action' => 'sign', 'signature_marker' => '{{ttd_1}}'],
        ]);

        // 1. validatePdf reguler tanpa from_request_id: tanpa {{nomor_surat}} -> valid, hanya mewajibkan {{ttd_1}}
        $valNoNomor = $this->callValidatePdf($fx['jtik_staff_uid'], $fx['sys_lainnya_id'], $stepsJson, $pdfNoNomor, null);
        $this->assertTrue(
            !empty($valNoNomor['success']) && !empty($valNoNomor['verified']) && ($valNoNomor['required'] ?? []) === ['{{ttd_1}}'],
            'validatePdf reguler SYS-LAINNYA tanpa {{nomor_surat}} harus valid. Response: ' . json_encode($valNoNomor)
        );

        // 2. validatePdf reguler dengan {{nomor_surat}} -> valid
        $valWithNomor = $this->callValidatePdf($fx['jtik_staff_uid'], $fx['sys_lainnya_id'], $stepsJson, $pdfWithNomor, null);
        $this->assertTrue(
            !empty($valWithNomor['success']) && !empty($valWithNomor['verified']),
            'validatePdf reguler SYS-LAINNYA dengan {{nomor_surat}} harus valid. Response: ' . json_encode($valWithNomor)
        );

        // 2b. validatePdf reguler dengan ekstra {{ttd_2}} (melanggar 1-ke-1) -> ditolak dengan orphan_markers
        $valExtraTtd = $this->callValidatePdf($fx['jtik_staff_uid'], $fx['sys_lainnya_id'], $stepsJson, $pdfExtraTtd, null);
        $this->assertTrue(
            empty($valExtraTtd['verified']) && in_array('{{ttd_2}}', (array) ($valExtraTtd['orphan_markers'] ?? []), true),
            'validatePdf reguler SYS-LAINNYA dengan ekstra {{ttd_2}} harus ditolak sebagai orphan marker. Response: ' . json_encode($valExtraTtd)
        );

        // 3. store reguler tanpa langkah Penandatangan (alur kosong) -> ditolak
        $resEmptyRoute = $this->callStore($fx['jtik_staff_uid'], [
            'title'            => 'SYS-LAINNYA Tanpa Penandatangan',
            'subject_type'     => 'internal',
            'document_type_id' => (string) $fx['sys_lainnya_id'],
            'route_steps'      => '[]',
            'declaration'      => '1',
        ], $pdfNoNomor);
        $this->assertTrue(
            !empty($resEmptyRoute['errors']['route_steps']),
            'store() reguler SYS-LAINNYA tanpa langkah penandatangan harus ditolak pada route_steps. Output: ' . $resEmptyRoute['stdout']
        );

        // 4. store reguler dengan ekstra {{ttd_2}} (melanggar 1-ke-1) -> ditolak
        $resExtraTtd = $this->callStore($fx['jtik_staff_uid'], [
            'title'            => 'SYS-LAINNYA Ekstra TTD',
            'subject_type'     => 'internal',
            'document_type_id' => (string) $fx['sys_lainnya_id'],
            'route_steps'      => $stepsJson,
            'declaration'      => '1',
        ], $pdfExtraTtd);
        $this->assertTrue(
            !empty($resExtraTtd['errors']['document']),
            'store() reguler SYS-LAINNYA dengan ekstra {{ttd_2}} tidak terikat harus ditolak. Output: ' . $resExtraTtd['stdout']
        );

        // 5. store reguler untuk ketiga tipe Subjek Pemohon: internal, mahasiswa, dosen
        $cases = [
            [
                'label'                  => 'internal (tanpa nomor surat)',
                'subject_type'           => 'internal',
                'applicant_id'           => '',
                'pdf'                    => $pdfNoNomor,
                'expected_applicant_type'=> 'unit_internal',
                'expected_has_nomor'     => 0,
            ],
            [
                'label'                  => 'mahasiswa (dengan nomor surat)',
                'subject_type'           => 'mahasiswa',
                'applicant_id'           => (string) $studentUid,
                'pdf'                    => $pdfWithNomor,
                'expected_applicant_type'=> 'mahasiswa',
                'expected_has_nomor'     => 1,
            ],
            [
                'label'                  => 'dosen (tanpa nomor surat)',
                'subject_type'           => 'dosen',
                'applicant_id'           => (string) $fx['jtik_lecturer_uid'],
                'pdf'                    => $pdfNoNomor,
                'expected_applicant_type'=> 'dosen',
                'expected_has_nomor'     => 0,
            ],
        ];

        foreach ($cases as $case) {
            $title = 'SYS-LAINNYA Reguler ' . $case['subject_type'] . ' ' . bin2hex(random_bytes(3));
            $post = [
                'title'            => $title,
                'subject_type'     => $case['subject_type'],
                'document_type_id' => (string) $fx['sys_lainnya_id'],
                'route_steps'      => $stepsJson,
                'declaration'      => '1',
            ];
            if ($case['applicant_id'] !== '') {
                $post['applicant_id'] = $case['applicant_id'];
            }

            $res = $this->callStore($fx['jtik_staff_uid'], $post, $case['pdf']);
            $this->assertSame([], $res['errors'], "store() reguler SYS-LAINNYA ({$case['label']}) seharusnya sukses tanpa error.");

            $stmt = $this->db->prepare(
                'SELECT id, document_type_id, applicant_type, has_letter_number_marker, file_path
                   FROM documents
                  WHERE title = ?
                  ORDER BY id DESC
                  LIMIT 1'
            );
            $stmt->execute([$title]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->assertTrue(is_array($doc), "Dokumen reguler SYS-LAINNYA ({$case['label']}) harus tersimpan di tabel documents.");
            $this->createdDocIds[] = (int) $doc['id'];
            $this->assertSame($fx['sys_lainnya_id'], (int) $doc['document_type_id'], "document_type_id ({$case['label']}) harus SYS-LAINNYA.");
            $this->assertSame($case['expected_applicant_type'], (string) $doc['applicant_type'], "applicant_type ({$case['label']}) tidak sesuai.");
            $this->assertSame($case['expected_has_nomor'], (int) $doc['has_letter_number_marker'], "has_letter_number_marker ({$case['label']}) tidak sesuai.");
        }

        // 6. Pengajuan Massal (/staff/batch) tetap mengecualikan SYS-LAINNYA dari dropdown
        $batchRes = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$fx['jtik_staff_uid']});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$fx['jtik_staff_uid']}, 'role' => 'staff_tu', 'name' => 'Staff TU']);
ob_start();
(new \\App\\Controllers\\Staff\\BatchSubmissionController())->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP);
        $this->assertSame(0, $batchRes['code'], 'BatchSubmissionController::index() gagal: ' . $batchRes['stderr']);
        $this->assertTrue(
            !str_contains($batchRes['stdout'], 'Lainnya (Bebas Template)')
            && !str_contains($batchRes['stdout'], 'SYS-LAINNYA'),
            'Pengajuan Massal (/staff/batch) tidak boleh menampilkan opsi SYS-LAINNYA / Lainnya (Bebas Template).'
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

    public function testTemplateFieldHiddenAndResetWhenSysLainnyaSelected(): void {
        $fx = $this->resolveFixtures();

        // 1. Pengajuan reguler (jenis dokumen resmi pertama terpilih) -> #ssTemplateField tampil (tidak hidden)
        $htmlRegular = $this->renderCreate($fx['jtik_staff_uid'], null);
        $this->assertTrue(
            (bool) preg_match('/<div\b[^>]*id="ssTemplateField"[^>]*>/', $htmlRegular, $mReg),
            'Blok field Template (opsional) harus memiliki kontainer #ssTemplateField.'
        );
        $this->assertTrue(
            !preg_match('/\bhidden\b/i', $mReg[0]),
            'Blok #ssTemplateField harus tampil (tanpa atribut hidden) ketika jenis dokumen resmi terpilih.'
        );

        // 2. Muatan awal dari tiket Lainnya -> #ssTemplateField tersembunyi (hidden)
        $lainnyaTicket = $this->insertTempTicket(
            $fx['sys_lainnya_id'],
            $fx['jtik_lecturer_uid'],
            'Surat Bebas Template Uji Sembunyi Template'
        );
        $htmlLainnya = $this->renderCreate($fx['jtik_staff_uid'], $lainnyaTicket['id']);
        $this->assertTrue(
            (bool) preg_match('/<div\b[^>]*id="ssTemplateField"[^>]*>/', $htmlLainnya, $mLainnya),
            'Blok #ssTemplateField harus ada di markup saat tiket Lainnya dibuka.'
        );
        $this->assertTrue(
            (bool) preg_match('/\bhidden\b/i', $mLainnya[0]),
            'Blok #ssTemplateField harus tersembunyi (memiliki atribut hidden) ketika SYS-LAINNYA terpilih.'
        );

        // 3. Reload akibat error validasi dengan old_input[document_type_id]=SYS-LAINNYA dan template_id lama ->
        // #ssTemplateField tetap tersembunyi dan nilai template tereset bersih.
        $htmlReload = $this->renderCreate(
            $fx['jtik_staff_uid'],
            null,
            [
                'document_type_id' => (string) $fx['sys_lainnya_id'],
                'template_id'      => '999',
                'title'            => '',
            ],
            [
                'title'       => 'Perihal wajib diisi.',
                'template_id' => 'Template tidak valid.',
            ]
        );
        $this->assertTrue(
            (bool) preg_match('/<div\b[^>]*id="ssTemplateField"[^>]*>/', $htmlReload, $mReload)
            && (bool) preg_match('/\bhidden\b/i', $mReload[0]),
            'Blok #ssTemplateField harus tetap tersembunyi saat reload error validasi dengan SYS-LAINNYA.'
        );
        $this->assertTrue(
            str_contains($htmlReload, '<span class="ss-select-name is-placeholder" id="ssTemplateName">Pilih template (opsional)</span>'),
            'Tampilan pilihan template harus tereset ke placeholder saat SYS-LAINNYA terpilih pada reload validasi.'
        );

        // 4. Skrip client-side (public/js/staff-submission.js) menyinkronkan visibilitas & reset nilai #ssTemplateField
        $jsSource = (string) file_get_contents(BASE_PATH . '/public/js/staff-submission.js');
        $this->assertTrue(
            str_contains($jsSource, 'syncTemplateFieldVisibility')
            && str_contains($jsSource, 'ssTemplateField'),
            'public/js/staff-submission.js harus memiliki syncTemplateFieldVisibility untuk menyembunyikan dan mereset #ssTemplateField saat SYS-LAINNYA dipilih.'
        );
    }
}
