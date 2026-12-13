<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Dosen\SelfSignController as DosenSelfSignController;
use App\Controllers\Mahasiswa\SelfSignController as MahasiswaSelfSignController;
use Core\Database;
use PDO;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;

/**
 * Pengujian deduplikasi modul Tanda Tangan Mandiri untuk Mahasiswa dan Dosen.
 */
class SelfSignDeduplicationTest {
    private PDO $db;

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
        $results = [];
        $methods = [
            'testBothRoleControllersExtendSharedBaseSelfSignController',
            'testBothRoleControllersRedirectDirectStepAccessAndFailClosedPreviewDraft',
            'testBothRoleControllersEnforceAntiIdorOnStepThreeByCode',
            'testBothIndexViewsUseSharedPartialAndRenderRoleSpecificUrls',
            'testBothCreateViewsUseSharedPartialAndRenderRoleSpecificEndpoints',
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
            }
        }

        return $results;
    }

    public function testBothRoleControllersExtendSharedBaseSelfSignController(): void {
        $baseClass = 'App\\Controllers\\BaseSelfSignController';
        $this->assertTrue(class_exists($baseClass), 'App\\Controllers\\BaseSelfSignController wajib tersedia.');

        $baseRef = new ReflectionClass($baseClass);
        $this->assertTrue($baseRef->isAbstract(), 'BaseSelfSignController harus dideklarasikan abstract.');

        $expectedActions = ['index', 'create', 'previewDraft', 'uploadDocument', 'verifyPin', 'signDocument'];
        foreach ([MahasiswaSelfSignController::class, DosenSelfSignController::class] as $ctrlClass) {
            $ref = new ReflectionClass($ctrlClass);
            $parent = $ref->getParentClass();
            $this->assertTrue(
                $parent !== false && $parent->getName() === $baseClass,
                "{$ctrlClass} wajib mewarisi {$baseClass}."
            );

            foreach ($expectedActions as $action) {
                $this->assertTrue($ref->hasMethod($action), "{$ctrlClass} wajib memiliki aksi {$action}().");
                $methodRef = new ReflectionMethod($ctrlClass, $action);
                $this->assertEquals(
                    $baseClass,
                    $methodRef->getDeclaringClass()->getName(),
                    "Aksi {$ctrlClass}::{$action}() harus didefinisikan pada {$baseClass} agar tidak duplikat."
                );
            }
        }
    }

    public function testBothRoleControllersRedirectDirectStepAccessAndFailClosedPreviewDraft(): void {
        $roles = [
            'mahasiswa' => [
                'controller' => MahasiswaSelfSignController::class,
                'role'       => 'mahasiswa',
            ],
            'dosen' => [
                'controller' => DosenSelfSignController::class,
                'role'       => 'dosen',
            ],
        ];

        foreach ($roles as $label => $cfg) {
            $userId = $this->findConfiguredUserId($cfg['role']);
            $this->assertTrue($userId > 0, "Fixture akun {$label} terkonfigurasi harus tersedia di DB.");

            $ctrlFqcn = '\\' . $cfg['controller'];

            // Akses ?step=2 tanpa draf harus dialihkan bersih (302)
            $phpStep2 = <<<PHP
\$_SESSION['user_id'] = {$userId};
\$_SESSION['role'] = '{$cfg['role']}';
\$_GET['step'] = '2';
register_shutdown_function(function () {
    echo 'STATUS:' . http_response_code();
});
(new {$ctrlFqcn}())->create(new \\Core\\Request(), new \\Core\\Response());
PHP;
            $resStep2 = IsolatedPhpRunner::run($phpStep2, '.tmp_selfsign_dedup_step2_');
            $this->assertTrue(
                str_contains($resStep2['stdout'], 'STATUS:302'),
                "Akses ?step=2 tanpa draf pada {$label} harus mengembalikan 302. Output: {$resStep2['stdout']}"
            );

            // previewDraft tanpa draf di sesi harus fail-closed (404)
            $phpDraft = <<<PHP
\$_SESSION['user_id'] = {$userId};
\$_SESSION['role'] = '{$cfg['role']}';
ob_start();
(new {$ctrlFqcn}())->previewDraft(new \\Core\\Request(), new \\Core\\Response());
ob_end_clean();
echo 'STATUS:' . http_response_code();
PHP;
            $resDraft = IsolatedPhpRunner::run($phpDraft, '.tmp_selfsign_dedup_draft_');
            $this->assertTrue(
                str_contains($resDraft['stdout'], 'STATUS:404'),
                "previewDraft tanpa draf pada {$label} harus mengembalikan 404. Output: {$resDraft['stdout']}"
            );

            // verifyPin tanpa sesi login harus mengembalikan 401 JSON
            $phpVerify = <<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['pin' => '123456'];
register_shutdown_function(function () {
    echo "\\nSTATUS:" . http_response_code();
});
(new {$ctrlFqcn}())->verifyPin(new \\Core\\Request(), new \\Core\\Response());
PHP;
            $resVerify = IsolatedPhpRunner::run($phpVerify, '.tmp_selfsign_dedup_pin_');
            $this->assertTrue(
                str_contains($resVerify['stdout'], 'STATUS:401') && str_contains($resVerify['stdout'], '"status": "error"'),
                "verifyPin tanpa sesi pada {$label} harus mengembalikan 401 JSON. Output: {$resVerify['stdout']}"
            );
        }
    }

    public function testBothRoleControllersEnforceAntiIdorOnStepThreeByCode(): void {
        $mhsId = $this->findConfiguredUserId('mahasiswa');
        $dosenId = $this->findConfiguredUserId('dosen');
        $this->assertTrue($mhsId > 0 && $dosenId > 0, 'Akun mahasiswa dan dosen terkonfigurasi harus tersedia.');

        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE category = 'tanda_tangan_mandiri' LIMIT 1")->fetchColumn();
        $this->assertTrue($docTypeId > 0, 'Jenis dokumen tanda_tangan_mandiri harus tersedia.');

        $code = 'MND-DEDUP-' . random_int(10000, 99999);
        $ins = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, route_type, status, file_path)
            VALUES (:code, 'Dokumen_Privat_Anti_Idor.pdf', :dt, :owner, 'mahasiswa', :owner2, 'tanda_tangan_mandiri', 'signed', 'storage/uploads/documents/privat_anti_idor.pdf')
            RETURNING id
        ");
        $ins->execute(['code' => $code, 'dt' => $docTypeId, 'owner' => $mhsId, 'owner2' => $mhsId]);
        $docId = (int) $ins->fetchColumn();

        try {
            // Dosen mencoba membuka ?step=3&code= milik Mahasiswa -> wajib 403 tanpa bocor judul
            $php = <<<PHP
\$_SESSION['user_id'] = {$dosenId};
\$_SESSION['role'] = 'dosen';
\$_GET['step'] = '3';
\$_GET['code'] = '{$code}';
register_shutdown_function(function () {
    echo "\\nSTATUS:" . http_response_code();
});
ob_start();
(new \\App\\Controllers\\Dosen\\SelfSignController())->create(new \\Core\\Request(), new \\Core\\Response());
\$out = ob_get_clean();
echo str_contains(\$out, 'Dokumen_Privat_Anti_Idor.pdf') ? 'LEAKED' : 'SAFE';
PHP;
            $res = IsolatedPhpRunner::run($php, '.tmp_selfsign_dedup_idor_');
            $this->assertTrue(
                !str_contains($res['stdout'], 'LEAKED') && str_contains($res['stdout'], 'STATUS:403'),
                'Dosen tidak boleh mengakses ?step=3&code= dokumen Tanda Tangan Mandiri milik Mahasiswa (wajib 403). Output: ' . $res['stdout']
            );
        } finally {
            $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
        }
    }

    public function testBothIndexViewsUseSharedPartialAndRenderRoleSpecificUrls(): void {
        $sharedPartial = BASE_PATH . '/app/Views/components/self-sign-index-page.php';
        $this->assertTrue(is_file($sharedPartial), 'Partial bersama self-sign-index-page.php wajib tersedia.');

        $cases = [
            'mahasiswa' => [
                'view'            => BASE_PATH . '/app/Views/mahasiswa/self-sign/index.php',
                'create_url'      => '/self-sign/create',
                'sig_url'         => '/settings/signature',
                'pin_url'         => '/settings/pin',
                'see_all_url'     => '/my-documents/self-signed',
                'download_url'    => '/my-documents/42/download',
                'pagination_url'  => '/self-sign?page=2',
                'has_dl_attr'     => false,
            ],
            'dosen' => [
                'view'            => BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/index.php',
                'create_url'      => '/dosen/tanda-tangan-sendiri/create',
                'sig_url'         => '/dosen/pengaturan/tanda-tangan',
                'pin_url'         => '/dosen/pengaturan/keamanan-pin',
                'see_all_url'     => '/dosen/riwayat',
                'download_url'    => '/documents/download/42',
                'pagination_url'  => '/dosen/tanda-tangan-sendiri?page=2',
                'has_dl_attr'     => true,
            ],
        ];

        foreach ($cases as $role => $cfg) {
            $wrapperSrc = (string) file_get_contents($cfg['view']);
            $this->assertTrue(
                str_contains($wrapperSrc, 'self-sign-index-page.php'),
                "View index {$role} wajib menyertakan partial bersama self-sign-index-page.php."
            );

            $html = $this->renderView($cfg['view'], [
                'user' => [
                    'id'              => 1,
                    'name'            => ucfirst($role) . ' Uji',
                    'signature_image' => 'uploads/signatures/real_specimen.png',
                    'pin_hash'        => '$2y$10$examplehash',
                ],
                'isConfigured' => true,
                'recentSelfSigned' => [
                    [
                        'id'              => 42,
                        'title'           => 'Dokumen_Uji_Mandiri.pdf',
                        'tracking_number' => 'MND-2026-0042',
                        'signed_at_label' => '18 Nov 2026',
                    ],
                ],
                'totalSelfSigned' => 6,
                'currentPage'     => 1,
                'totalPages'      => 2,
            ]);

            $this->assertTrue(str_contains($html, 'Tanda Tangan Sendiri'), "View index {$role} wajib menjaga label UI Tanda Tangan Sendiri.");
            $this->assertTrue(str_contains($html, '{{ttd}}'), "View index {$role} wajib menampilkan penanda {{ttd}}.");
            $this->assertTrue(!str_contains($html, '{{ttd_saya}}'), "View index {$role} tidak boleh menampilkan penanda lama {{ttd_saya}}.");
            $this->assertTrue(str_contains($html, $cfg['create_url']), "View index {$role} wajib memuat tautan buat {$cfg['create_url']}.");
            $this->assertTrue(str_contains($html, $cfg['sig_url']), "View index {$role} wajib memuat tautan pengaturan tanda tangan {$cfg['sig_url']}.");
            $this->assertTrue(str_contains($html, $cfg['pin_url']), "View index {$role} wajib memuat tautan pengaturan PIN {$cfg['pin_url']}.");
            $this->assertTrue(str_contains($html, $cfg['see_all_url']), "View index {$role} wajib memuat tautan lihat semua {$cfg['see_all_url']}.");
            $this->assertTrue(str_contains($html, $cfg['download_url']), "View index {$role} wajib memuat tautan unduh {$cfg['download_url']}.");
            $this->assertTrue(str_contains($html, $cfg['pagination_url']), "View index {$role} wajib memuat tautan paginasi {$cfg['pagination_url']}.");
            if ($cfg['has_dl_attr']) {
                $this->assertTrue(
                    str_contains($html, 'download="Dokumen_Uji_Mandiri.pdf"'),
                    "View index {$role} wajib mempertahankan atribut download pada tautan unduh."
                );
            }
        }
    }

    public function testBothCreateViewsUseSharedPartialAndRenderRoleSpecificEndpoints(): void {
        $sharedPartial = BASE_PATH . '/app/Views/components/self-sign-create-page.php';
        $this->assertTrue(is_file($sharedPartial), 'Partial bersama self-sign-create-page.php wajib tersedia.');

        $cases = [
            'mahasiswa' => [
                'view'                => BASE_PATH . '/app/Views/mahasiswa/self-sign/create.php',
                'route_prefix'        => '/self-sign',
                'pin_settings_url'    => '/settings/pin',
                'step2_back_label'    => '<span>Ganti Berkas</span>',
                'success_prefix'      => 'Dokumen tersimpan di Dokumen Saya',
                'success_link_url'    => '/my-documents/self-signed',
                'success_link_label'  => 'Ditandatangani Sendiri.',
                'indexed_db_name'     => 'signet_selfsign_db',
                'session_meta_key'    => 'signet_pdf_meta',
                'expect_status_dot'   => false,
            ],
            'dosen' => [
                'view'                => BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/create.php',
                'route_prefix'        => '/dosen/tanda-tangan-sendiri',
                'pin_settings_url'    => '/dosen/pengaturan/keamanan-pin',
                'step2_back_label'    => '<span>Ganti Berkas / Kembali</span>',
                'success_prefix'      => 'Dokumen tersimpan di Tanda Tangan Sendiri',
                'success_link_url'    => '/dosen/tanda-tangan-sendiri',
                'success_link_label'  => 'Riwayat Terbaru.',
                'indexed_db_name'     => 'signet_dosen_selfsign_db',
                'session_meta_key'    => 'signet_dosen_pdf_meta',
                'expect_status_dot'   => true,
            ],
        ];

        foreach ($cases as $role => $cfg) {
            $wrapperSrc = (string) file_get_contents($cfg['view']);
            $this->assertTrue(
                str_contains($wrapperSrc, 'self-sign-create-page.php'),
                "View create {$role} wajib menyertakan partial bersama self-sign-create-page.php."
            );

            $html = $this->renderView($cfg['view'], [
                'user' => ['id' => 1, 'name' => ucfirst($role) . ' Uji'],
                'step' => 1,
                'docDraft' => [
                    'file_name'  => '',
                    'file_size'  => '',
                    'file_url'   => '',
                    'uploaded'   => false,
                ],
            ]);

            $this->assertTrue(str_contains($html, $cfg['route_prefix'] . '/upload'), "View create {$role} wajib memuat endpoint upload.");
            $this->assertTrue(str_contains($html, $cfg['route_prefix'] . '/sign'), "View create {$role} wajib memuat endpoint sign.");
            $this->assertTrue(str_contains($html, $cfg['route_prefix'] . '/draft-preview'), "View create {$role} wajib memuat endpoint draft-preview.");
            $this->assertTrue(str_contains($html, $cfg['route_prefix'] . '/create?step=1&new=1'), "View create {$role} wajib memuat tautan ulangi wizard.");
            $this->assertTrue(str_contains($html, $cfg['pin_settings_url']), "View create {$role} wajib memuat tautan Lupa PIN.");
            $this->assertTrue(str_contains($html, $cfg['step2_back_label']), "View create {$role} wajib menjaga label tombol kembali Tahap 2.");
            $this->assertTrue(str_contains($html, $cfg['success_prefix']), "View create {$role} wajib menjaga teks lokasi penyimpanan Tahap 3.");
            $this->assertTrue(str_contains($html, $cfg['success_link_url']), "View create {$role} wajib menjaga tautan lokasi penyimpanan Tahap 3.");
            $this->assertTrue(str_contains($html, $cfg['success_link_label']), "View create {$role} wajib menjaga label tautan lokasi penyimpanan Tahap 3.");
            $this->assertTrue(str_contains($html, $cfg['indexed_db_name']), "View create {$role} wajib menjaga nama IndexedDB peran.");
            $this->assertTrue(str_contains($html, $cfg['session_meta_key']), "View create {$role} wajib menjaga kunci sessionStorage peran.");
            $this->assertTrue(str_contains($html, '{{ttd}}') && str_contains($html, '{{qr_verifikasi}}'), "View create {$role} wajib menyebut {{ttd}} dan {{qr_verifikasi}}.");
            $this->assertTrue(!str_contains($html, '{{ttd_saya}}'), "View create {$role} tidak boleh memuat {{ttd_saya}}.");
            $this->assertTrue(str_contains($html, 'class="wizard-file-card-actions"') && str_contains($html, 'class="wizard-detail-row"'), "View create {$role} wajib memuat kelas responsif wizard.");
            $this->assertTrue(str_contains($html, 'btnStep4Verify') && str_contains($html, 'step2MobileOpenPdf') && str_contains($html, 'step3MobileOpenPdf'), "View create {$role} wajib memuat ID tautan verifikasi dan pratinjau mobile.");
            $this->assertTrue(str_contains($html, 'scanFailed') && str_contains($html, 'Gagal memindai berkas'), "View create {$role} wajib menangani kegagalan pemindaian PDF.");
        }
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function renderView(string $viewPath, array $vars): string {
        extract($vars, EXTR_SKIP);
        ob_start();
        include $viewPath;
        return (string) ob_get_clean();
    }

    private function findConfiguredUserId(string $role): int {
        $stmt = $this->db->prepare("
            SELECT u.id, usc.signature_image
            FROM users u
            JOIN user_signature_credentials usc ON usc.user_id = u.id
            WHERE u.role = :role AND u.is_active = 1
              AND usc.pin_hash IS NOT NULL AND usc.pin_hash <> ''
              AND usc.signature_image IS NOT NULL AND usc.signature_image <> ''
        ");
        $stmt->execute(['role' => $role]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $sig = ltrim((string) ($row['signature_image'] ?? ''), '/');
            if ($sig !== '' && is_file(BASE_PATH . '/public/' . $sig)) {
                return (int) $row['id'];
            }
        }
        return 0;
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new \AssertionError($message);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new \AssertionError($message . ' (expected: ' . var_export($expected, true) . ', actual: ' . var_export($actual, true) . ')');
        }
    }
}
