<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AcademicUnit;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

/**
 * Audit Ticket 01: Perbaikan Unggah Lampiran, Ketangguhan Form, Prodi Aktif, & Alokasi Kode Tiket Dosen
 */
class DosenMintaSuratUploadFormResilienceAndCodeAllocationTest {
    private PDO $db;
    private array $createdUnitIds = [];
    private array $createdLecturers = [];
    private array $createdDocTypeIds = [];
    private array $createdTicketIds = [];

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
            'testCreateFormAndUnitResolverExcludeInactiveProdi',
            'testCreateViewEnforcesUploadContractZeroByteValidationSafeAjaxRecoveryAndModalJson',
            'testCreateRequestAllocatesUniqueCodesUnderConcurrentTransactions',
            'testStoreSeparatesAttachmentStorageErrorsFromUnexpectedDatabaseErrors',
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
        $this->createdUnitIds = [];
        $this->createdLecturers = [];
        $this->createdDocTypeIds = [];
        $this->createdTicketIds = [];
    }

    private function tearDown(): void {
        $userIds = array_map(static fn (array $l): int => $l['user_id'], $this->createdLecturers);
        TestDbCleanup::runInMaintenance($this->db, function (PDO $pdo) use ($userIds): void {
            $ticketIds = $this->createdTicketIds;
            if ($userIds !== []) {
                $uPh = implode(',', array_fill(0, count($userIds), '?'));
                $stmtU = $pdo->prepare("SELECT id FROM permintaan_dosen WHERE requester_id IN ({$uPh})");
                $stmtU->execute($userIds);
                $ticketIds = array_merge($ticketIds, array_map('intval', $stmtU->fetchAll(PDO::FETCH_COLUMN)));
            }
            $ticketIds = array_values(array_unique(array_filter($ticketIds, static fn (int $id): bool => $id > 0)));
            if ($ticketIds !== []) {
                $tPh = implode(',', array_fill(0, count($ticketIds), '?'));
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

            foreach ($this->createdLecturers as $fixture) {
                $pdo->prepare('DELETE FROM lecturer_affiliations WHERE lecturer_id = ?')->execute([$fixture['lecturer_id']]);
                $pdo->prepare('DELETE FROM lecturers WHERE id = ?')->execute([$fixture['lecturer_id']]);
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$fixture['user_id']]);
            }

            foreach (array_reverse($this->createdUnitIds) as $unitId) {
                $pdo->prepare('DELETE FROM academic_units WHERE id = ?')->execute([$unitId]);
            }
        });

        $this->createdUnitIds = [];
        $this->createdLecturers = [];
        $this->createdDocTypeIds = [];
        $this->createdTicketIds = [];
    }

    public function testCreateFormAndUnitResolverExcludeInactiveProdi(): void {
        $tag = bin2hex(random_bytes(3));
        $jurusanId = $this->createUnit("Jurusan Uji Aktif {$tag}", "JUA-{$tag}", 'jurusan', null, 1);
        $activeProdiId = $this->createUnit("Prodi Aktif {$tag}", "PA-{$tag}", 'prodi', $jurusanId, 1);
        $inactiveProdiId = $this->createUnit("Prodi Nonaktif {$tag}", "PN-{$tag}", 'prodi', $jurusanId, 0);

        $unitModel = new AcademicUnit();
        $activeOnlyIds = array_map(
            static fn (array $row): int => (int) $row['id'],
            $unitModel->getProdisByJurusan($jurusanId)
        );
        $this->assertTrue(in_array($activeProdiId, $activeOnlyIds, true), 'getProdisByJurusan() harus menyertakan prodi aktif.');
        $this->assertFalse(in_array($inactiveProdiId, $activeOnlyIds, true), 'getProdisByJurusan() tidak boleh menyertakan prodi nonaktif.');

        $allProdiIds = array_map(
            static fn (array $row): int => (int) $row['id'],
            $unitModel->getProdisByJurusan($jurusanId, false)
        );
        $this->assertTrue(in_array($activeProdiId, $allProdiIds, true), 'getProdisByJurusan($id, false) harus menyertakan prodi aktif.');
        $this->assertTrue(in_array($inactiveProdiId, $allProdiIds, true), 'getProdisByJurusan($id, false) harus tetap menyertakan prodi nonaktif untuk kebutuhan admin.');

        $dosen = $this->createLecturerFixture($jurusanId);
        $uid = $dosen['user_id'];
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t01_prodi_');

        $this->assertSame(0, $res['code'], 'MintaSuratController::create harus keluar bersih: ' . $res['stderr']);
        $html = $res['stdout'];
        $this->assertTrue(str_contains($html, "Prodi Aktif {$tag}"), 'Form create harus menampilkan prodi aktif.');
        $this->assertFalse(str_contains($html, "Prodi Nonaktif {$tag}"), 'Form create tidak boleh menampilkan prodi nonaktif.');
    }

    public function testCreateViewEnforcesUploadContractZeroByteValidationSafeAjaxRecoveryAndModalJson(): void {
        $tag = bin2hex(random_bytes(3));
        $jurusanId = $this->createUnit("Jurusan Uji Form {$tag}", "JUF-{$tag}", 'jurusan', null, 1);
        $this->createUnit("Prodi Uji Form {$tag}", "PUF-{$tag}", 'prodi', $jurusanId, 1);
        $dosen = $this->createLecturerFixture($jurusanId);
        $uid = $dosen['user_id'];

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('success_modal', [
    'id'           => 999,
    'request_code' => 'PMT-2026-0099',
    'directed_to'  => "Admin Prodi 'Uji' <script>alert(1)</script>",
]);
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t01_view_');

        $this->assertSame(0, $res['code'], 'MintaSuratController::create harus keluar bersih: ' . $res['stderr']);
        $html = $res['stdout'];

        // 1. Teks dropzone menyebut PDF, Word, dan Excel (bukan hanya "berkas PDF di sini")
        $this->assertFalse(
            str_contains($html, 'Tarik & lepas berkas PDF di sini, atau'),
            'Teks panduan dropzone tidak boleh hanya menyebut PDF.'
        );
        $this->assertTrue(
            str_contains($html, 'Tarik & lepas berkas PDF, Word, atau Excel di sini, atau'),
            'Teks panduan dropzone harus menyebut PDF, Word, atau Excel.'
        );

        // 2. handleFileSelect mengambil salinan input.files dan mengosongkan input.value SEBELUM handleIncomingFiles
        if (!preg_match('/function\s+handleFileSelect\s*\([^)]*\)\s*\{(.*?)\n\}/s', $html, $mSelect)) {
            throw new RuntimeException('Fungsi handleFileSelect tidak ditemukan di HTML.');
        }
        $selectBody = $mSelect[1];
        $posClear = strpos($selectBody, "input.value = ''");
        $posHandle = strpos($selectBody, 'handleIncomingFiles(');
        $this->assertTrue($posClear !== false && $posHandle !== false && $posClear < $posHandle, 'handleFileSelect harus mereset input.value sebelum handleIncomingFiles agar file tidak hilang dan file sama bisa dipilih ulang.');

        // 3. handleIncomingFiles menolak file 0 byte dengan pesan jelas
        if (!preg_match('/function\s+handleIncomingFiles\s*\([^)]*\)\s*\{(.*?)\n\}/s', $html, $mIncoming)) {
            throw new RuntimeException('Fungsi handleIncomingFiles tidak ditemukan di HTML.');
        }
        $this->assertTrue(
            preg_match('/file\.size\s*<=\s*0/', $mIncoming[1]) === 1,
            'handleIncomingFiles harus menolak berkas berukuran 0 byte.'
        );

        // 4. formatFileSize klien tidak membulatkan berkas kecil non-kosong ke 0 KB
        if (!preg_match('/function\s+formatFileSize\s*\([^)]*\)\s*\{(.*?)\n\}/s', $html, $mSize)) {
            throw new RuntimeException('Fungsi formatFileSize tidak ditemukan di HTML.');
        }
        $this->assertTrue(
            str_contains($mSize[1], 'Math.max(1,'),
            'formatFileSize klien harus menggunakan Math.max(1, ...) agar berkas kecil non-kosong tidak tampil 0 KB.'
        );

        // 5. AJAX FormData secara eksplisit menyertakan seluruh stagedFiles sebagai attachments[]
        $this->assertTrue(str_contains($html, "formData.delete('attachments[]')"), 'AJAX submit harus menghapus entri attachments[] bawaan sebelum melampirkan stagedFiles.');
        $this->assertTrue(str_contains($html, "stagedFiles.forEach(file => formData.append('attachments[]', file))"), 'AJAX submit harus melampirkan seluruh stagedFiles ke FormData sebagai attachments[].');

        // 6. AJAX error recovery: tidak memanggil form.submit() dan mengecek content-type JSON
        $this->assertFalse(str_contains($html, 'form.submit()'), 'AJAX catch block tidak boleh memanggil form.submit() yang berisiko menciptakan tiket ganda.');
        $this->assertTrue(str_contains($html, "content-type") && str_contains($html, "application/json"), 'AJAX handler harus memverifikasi respons JSON sebelum memanggil response.json().');

        // 7. Sticky footer merujuk ke kelas sidebar yang benar (.sidebar, bukan .sidebar-dosen-container)
        $this->assertFalse(str_contains($html, '.sidebar-dosen-container'), 'Sticky footer tidak boleh merujuk kelas .sidebar-dosen-container yang tidak ada.');
        $this->assertTrue(str_contains($html, "document.querySelector('.sidebar')"), 'Sticky footer harus merujuk kelas .sidebar.');

        // 8. Enkoding modal sukses dari session menggunakan JSON aman tanpa kutip mentah atau <script> unescaped
        $this->assertFalse(
            str_contains($html, "Admin Prodi 'Uji' <script>"),
            'Data session modal sukses tidak boleh diinterpolasi mentah dengan <script> atau tanda kutip tunggal.'
        );
        $this->assertTrue(
            str_contains($html, 'const unit = "Admin Prodi \u0027Uji\u0027 \u003Cscript\u003Ealert(1)\u003C\/script\u003E";'),
            'Data session modal sukses harus dienkode menggunakan json_encode aman dengan JSON_HEX_TAG dan JSON_HEX_APOS.'
        );
    }

    public function testCreateRequestAllocatesUniqueCodesUnderConcurrentTransactions(): void {
        $tag = bin2hex(random_bytes(3));
        $jurusanId = $this->createUnit("Jurusan Uji Race {$tag}", "JUR-{$tag}", 'jurusan', null, 1);
        $prodiId = $this->createUnit("Prodi Uji Race {$tag}", "PUR-{$tag}", 'prodi', $jurusanId, 1);
        $dosen = $this->createLecturerFixture($jurusanId);
        $uid = $dosen['user_id'];

        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $this->assertTrue($docTypeId > 0, 'Harus ada document_type aktif untuk uji konkurensi.');

        $basePath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $readyFile = $basePath . '/tests/Unit/.tmp_t01_race_ready_' . uniqid();
        $scriptA = $basePath . '/tests/Unit/.tmp_t01_race_a_' . uniqid() . '.php';
        $scriptB = $basePath . '/tests/Unit/.tmp_t01_race_b_' . uniqid() . '.php';

        $bootstrap = <<<'PHP'
<?php
define('BASE_PATH', dirname(__DIR__, 2));
require_once BASE_PATH . '/app/Helpers/functions.php';
spl_autoload_register(function ($class) {
    $prefixes = [
        'Core\\' => BASE_PATH . '/core/',
        'App\\'  => BASE_PATH . '/app/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        if (strncmp($prefix, $class, strlen($prefix)) === 0) {
            $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }
});
PHP;

        $readyExport = var_export($readyFile, true);
        file_put_contents($scriptA, $bootstrap . "\n" . <<<PHP
\$db = \\Core\\Database::getInstance()->getConnection();
\$db->beginTransaction();
\$model = new \\App\\Models\\PermintaanDosen();
\$created = \$model->createRequest([
    'user_id'                 => {$uid},
    'title'                   => 'Uji Konkurensi A {$tag}',
    'document_type_id'        => {$docTypeId},
    'purpose'                 => 'Uji race condition A',
    'needed_by'               => date('Y-m-d', strtotime('+3 days')),
    'directed_to'             => 'Admin Prodi Uji Race {$tag}',
    'target_academic_unit_id' => {$prodiId},
]);
file_put_contents({$readyExport}, 'ready');
usleep(450000);
\$db->commit();
echo json_encode(\$created);
PHP);

        file_put_contents($scriptB, $bootstrap . "\n" . <<<PHP
\$deadline = microtime(true) + 5.0;
while (!is_file({$readyExport}) && microtime(true) < \$deadline) {
    usleep(20000);
}
\$model = new \\App\\Models\\PermintaanDosen();
\$created = \$model->createRequest([
    'user_id'                 => {$uid},
    'title'                   => 'Uji Konkurensi B {$tag}',
    'document_type_id'        => {$docTypeId},
    'purpose'                 => 'Uji race condition B',
    'needed_by'               => date('Y-m-d', strtotime('+3 days')),
    'directed_to'             => 'Admin Prodi Uji Race {$tag}',
    'target_academic_unit_id' => {$prodiId},
]);
echo json_encode(\$created);
PHP);

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $procA = proc_open('php ' . escapeshellarg($scriptA), $descriptors, $pipesA, $basePath);
        $procB = proc_open('php ' . escapeshellarg($scriptB), $descriptors, $pipesB, $basePath);
        try {
            if (!is_resource($procA) || !is_resource($procB)) {
                throw new RuntimeException('Gagal membuka proses paralel uji konkurensi.');
            }
            fclose($pipesA[0]);
            fclose($pipesB[0]);

            $stdoutA = stream_get_contents($pipesA[1]) ?: '';
            $stderrA = stream_get_contents($pipesA[2]) ?: '';
            $stdoutB = stream_get_contents($pipesB[1]) ?: '';
            $stderrB = stream_get_contents($pipesB[2]) ?: '';
            fclose($pipesA[1]);
            fclose($pipesA[2]);
            fclose($pipesB[1]);
            fclose($pipesB[2]);

            $codeA = proc_close($procA);
            $codeB = proc_close($procB);

            $this->assertSame(0, $codeA, 'Proses A harus sukses: ' . $stderrA);
            $this->assertSame(0, $codeB, 'Proses B harus sukses tanpa bentrok unique request_code: ' . $stderrB);

            $resA = json_decode(trim($stdoutA), true);
            $resB = json_decode(trim($stdoutB), true);
            $this->assertTrue(is_array($resA) && !empty($resA['id']), 'Output proses A harus valid JSON: ' . $stdoutA);
            $this->assertTrue(is_array($resB) && !empty($resB['id']), 'Output proses B harus valid JSON: ' . $stdoutB);

            $this->createdTicketIds[] = (int) $resA['id'];
            $this->createdTicketIds[] = (int) $resB['id'];

            $this->assertTrue(
                ($resA['request_code'] ?? '') !== ($resB['request_code'] ?? ''),
                'Dua pengajuan bersamaan harus menghasilkan kode tiket PMT-YYYY-XXXX yang berbeda.'
            );
            $this->assertTrue(
                preg_match('/^PMT-\d{4}-\d{4,}$/', (string) $resA['request_code']) === 1
                && preg_match('/^PMT-\d{4}-\d{4,}$/', (string) $resB['request_code']) === 1,
                'Kedua kode tiket harus mengikuti format PMT-YYYY-XXXX.'
            );
        } finally {
            @unlink($readyFile);
            @unlink($scriptA);
            @unlink($scriptB);
        }
    }

    public function testStoreSeparatesAttachmentStorageErrorsFromUnexpectedDatabaseErrors(): void {
        $tag = bin2hex(random_bytes(3));
        $jurusanId = $this->createUnit("Jurusan Uji Err {$tag}", "JUE-{$tag}", 'jurusan', null, 1);
        $prodiId = $this->createUnit("Prodi Uji Err {$tag}", "PUE-{$tag}", 'prodi', $jurusanId, 1);
        $dosen = $this->createLecturerFixture($jurusanId);
        $uid = $dosen['user_id'];

        $dtStmt = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, is_active, created_at, updated_at)
            VALUES (:name, :code, 'pejabat', 'jurusan', :unit_id, 1, NOW(), NOW())
            RETURNING id
        ");
        $dtStmt->execute([
            'name'    => "Surat Uji Err {$tag}",
            'code'    => "SUE-{$tag}",
            'unit_id' => $jurusanId,
        ]);
        $docTypeId = (int) $dtStmt->fetchColumn();
        $this->createdDocTypeIds[] = $docTypeId;

        $neededBy = date('Y-m-d', strtotime('+5 days'));
        $directedTo = "Admin Prodi Prodi Uji Err {$tag}";
        $directedToExport = var_export($directedTo, true);
        $neededByExport = var_export($neededBy, true);

        // Case A: AJAX + PDOException (non-lampiran) tidak boleh bocor ke errors.attachments
        $resDbAjax = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'document_type_id'        => '{$docTypeId}',
    'purpose'                 => 'Uji pemisahan error database',
    'needed_by'               => {$neededByExport},
    'directed_to'             => {$directedToExport},
    'target_academic_unit_id' => '{$prodiId}',
];
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');

\$stubService = new class extends \\App\\Services\\PermintaanDosenService {
    public function createRequestWithAttachments(
        array \$data,
        array \$validatedAttachments = [],
        ?callable \$attachmentStorer = null,
        ?\\App\\Models\\LampiranPermintaanDosen \$lampiranModel = null
    ): array {
        throw new \\PDOException('SQLSTATE[23503]: Foreign key violation: detail rahasia internal');
    }
};

\$mockResp = new class extends \\Core\\Response {
    public ?int \$capturedStatus = null;
    public ?array \$capturedData = null;
    public function json(array \$data, ?int \$code = null): void {
        \$this->capturedStatus = \$code ?? \$this->getStatusCode();
        \$this->capturedData = \$data;
    }
};

\$controller = new \\App\\Controllers\\Dosen\\MintaSuratController(\$stubService);
\$controller->store(new \\Core\\Request(), \$mockResp);
echo json_encode([
    'status' => \$mockResp->capturedStatus,
    'body'   => \$mockResp->capturedData,
    'raw'    => json_encode(\$mockResp->capturedData),
]);
PHP, '.tmp_t01_err_db_ajax_');

        $this->assertSame(0, $resDbAjax['code'], 'Case A harus keluar bersih: ' . $resDbAjax['stderr']);
        $outDbAjax = json_decode(trim($resDbAjax['stdout']), true);
        $this->assertTrue(is_array($outDbAjax), 'Output Case A harus valid JSON: ' . $resDbAjax['stdout']);
        $this->assertSame(500, $outDbAjax['status'] ?? null, 'Pengecualian database harus mengembalikan HTTP 500.');
        $this->assertSame(false, $outDbAjax['body']['success'] ?? null, 'success harus false.');
        $this->assertFalse(isset($outDbAjax['body']['errors']['attachments']), 'Pengecualian database tidak boleh ditempatkan pada errors.attachments.');
        $this->assertFalse(str_contains((string) ($outDbAjax['raw'] ?? ''), 'SQLSTATE'), 'Pesan teknis SQLSTATE tidak boleh bocor ke respons klien.');
        $this->assertFalse(str_contains((string) ($outDbAjax['raw'] ?? ''), 'detail rahasia internal'), 'Detail pengecualian internal tidak boleh bocor ke respons klien.');

        // Case B: Non-AJAX + PDOException tidak boleh mengisi validation_errors['attachments'] atau membocorkan SQLSTATE
        $resDbNonAjax = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'document_type_id'        => '{$docTypeId}',
    'purpose'                 => 'Uji pemisahan error database non-ajax',
    'needed_by'               => {$neededByExport},
    'directed_to'             => {$directedToExport},
    'target_academic_unit_id' => '{$prodiId}',
];
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');

\$stubService = new class extends \\App\\Services\\PermintaanDosenService {
    public function createRequestWithAttachments(
        array \$data,
        array \$validatedAttachments = [],
        ?callable \$attachmentStorer = null,
        ?\\App\\Models\\LampiranPermintaanDosen \$lampiranModel = null
    ): array {
        throw new \\PDOException('SQLSTATE[42P01]: Undefined table rahasia');
    }
};

\$mockResp = new class extends \\Core\\Response {
    public ?string \$redirectTo = null;
    public function redirect(string \$url): void {
        \$this->redirectTo = \$url;
    }
};

\$controller = new \\App\\Controllers\\Dosen\\MintaSuratController(\$stubService);
\$controller->store(new \\Core\\Request(), \$mockResp);
echo json_encode([
    'redirect'          => \$mockResp->redirectTo,
    'validation_errors' => \\App\\Helpers\\Session::get('validation_errors'),
    'flash'             => \\App\\Helpers\\Flash::all(),
]);
PHP, '.tmp_t01_err_db_nonajax_');

        $this->assertSame(0, $resDbNonAjax['code'], 'Case B harus keluar bersih: ' . $resDbNonAjax['stderr']);
        $outDbNonAjax = json_decode(trim($resDbNonAjax['stdout']), true);
        $this->assertSame('/dosen/minta-surat/create', $outDbNonAjax['redirect'] ?? null, 'Non-AJAX harus redirect kembali ke /dosen/minta-surat/create.');
        $valErrors = is_array($outDbNonAjax['validation_errors'] ?? null) ? $outDbNonAjax['validation_errors'] : [];
        $this->assertFalse(isset($valErrors['attachments']), 'Non-AJAX DB error tidak boleh menulis validation_errors.attachments.');
        $this->assertFalse(str_contains(json_encode($outDbNonAjax), 'SQLSTATE'), 'Flash non-AJAX tidak boleh membocorkan SQLSTATE.');

        // Case C: AJAX + AttachmentStorageException harus tetap dipetakan ke HTTP 422 & errors.attachments
        $resAttAjax = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'document_type_id'        => '{$docTypeId}',
    'purpose'                 => 'Uji error penyimpanan lampiran',
    'needed_by'               => {$neededByExport},
    'directed_to'             => {$directedToExport},
    'target_academic_unit_id' => '{$prodiId}',
];
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');

\$stubService = new class extends \\App\\Services\\PermintaanDosenService {
    public function createRequestWithAttachments(
        array \$data,
        array \$validatedAttachments = [],
        ?callable \$attachmentStorer = null,
        ?\\App\\Models\\LampiranPermintaanDosen \$lampiranModel = null
    ): array {
        throw new \\App\\Exceptions\\AttachmentStorageException('Gagal menyimpan berkas lampiran ke direktori unggahan.');
    }
};

\$mockResp = new class extends \\Core\\Response {
    public ?int \$capturedStatus = null;
    public ?array \$capturedData = null;
    public function json(array \$data, ?int \$code = null): void {
        \$this->capturedStatus = \$code ?? \$this->getStatusCode();
        \$this->capturedData = \$data;
    }
};

\$controller = new \\App\\Controllers\\Dosen\\MintaSuratController(\$stubService);
\$controller->store(new \\Core\\Request(), \$mockResp);
echo json_encode([
    'status' => \$mockResp->capturedStatus,
    'body'   => \$mockResp->capturedData,
]);
PHP, '.tmp_t01_err_att_ajax_');

        $this->assertSame(0, $resAttAjax['code'], 'Case C harus keluar bersih: ' . $resAttAjax['stderr']);
        $outAttAjax = json_decode(trim($resAttAjax['stdout']), true);
        $this->assertSame(422, $outAttAjax['status'] ?? null, 'AttachmentStorageException harus mengembalikan HTTP 422.');
        $this->assertSame(
            'Gagal menyimpan berkas lampiran ke direktori unggahan.',
            $outAttAjax['body']['errors']['attachments'] ?? null,
            'AttachmentStorageException harus dipetakan ke errors.attachments.'
        );
    }

    private function createUnit(string $name, string $code, string $type, ?int $parentId, int $isActive): int {
        $stmt = $this->db->prepare("
            INSERT INTO academic_units (name, code, type, parent_id, is_active, created_at, updated_at)
            VALUES (:name, :code, :type, :parent_id, :is_active, NOW(), NOW())
            RETURNING id
        ");
        $stmt->execute([
            'name'      => $name,
            'code'      => $code,
            'type'      => $type,
            'parent_id' => $parentId,
            'is_active' => $isActive,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdUnitIds[] = $id;
        return $id;
    }

    private function createLecturerFixture(int $academicUnitId): array {
        $tag = bin2hex(random_bytes(4));
        $stmtU = $this->db->prepare("
            INSERT INTO users (email, password, role, is_active, created_at, updated_at)
            VALUES (:email, :password, 'dosen', 1, NOW(), NOW())
            RETURNING id
        ");
        $stmtU->execute([
            'email'    => "dosen.t01.{$tag}@signet.test",
            'password' => password_hash('Test1234!', PASSWORD_BCRYPT),
        ]);
        $userId = (int) $stmtU->fetchColumn();

        $stmtL = $this->db->prepare("
            INSERT INTO lecturers (user_id, nip, name, academic_unit_id, created_at, updated_at)
            VALUES (:uid, :nip, :name, :unit_id, NOW(), NOW())
            RETURNING id
        ");
        $stmtL->execute([
            'uid'     => $userId,
            'nip'     => '19900101' . random_int(100000, 999999),
            'name'    => "Dosen Uji T01 {$tag}",
            'unit_id' => $academicUnitId,
        ]);
        $lecturerId = (int) $stmtL->fetchColumn();

        $stmtA = $this->db->prepare("
            INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary, created_at)
            VALUES (:lid, :uid, 1, NOW())
        ");
        $stmtA->execute(['lid' => $lecturerId, 'uid' => $academicUnitId]);

        $fixture = ['user_id' => $userId, 'lecturer_id' => $lecturerId];
        $this->createdLecturers[] = $fixture;
        return $fixture;
    }

    private function assertTrue(bool $cond, string $msg): void {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    private function assertFalse(bool $cond, string $msg): void {
        if ($cond) {
            throw new RuntimeException($msg);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $msg): void {
        if ($expected !== $actual) {
            throw new RuntimeException($msg . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')');
        }
    }
}
