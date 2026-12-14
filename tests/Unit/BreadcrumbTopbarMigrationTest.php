<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Admin\AdminController;
use App\Controllers\Dosen\MintaSuratController;
use App\Controllers\LandingController;
use App\Controllers\Mahasiswa\TemplateController;
use App\Controllers\VerificationController;
use App\Helpers\Session;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Ticket 01: Pembersihan Breadcrumb Inline dan Migrasi Trail ke Topbar Lintas Portal
 */
class BreadcrumbTopbarMigrationTest
{
    private PDO $db;
    private array $createdTicketIds = [];

    public function __construct()
    {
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

    public function runAll(): array
    {
        $methods = [
            'testDosenMintaSuratDetailRendersTopbarBreadcrumbAndNoInlineBreadcrumb',
            'testMahasiswaTemplateDetailRendersTopbarBreadcrumbAndNoInlineBreadcrumb',
            'testMasterAdminPenggunaOverviewRendersTopbarBreadcrumbAndNoInlineBreadcrumb',
            'testMasterAdminPenggunaMahasiswaDrillDownTopbarBreadcrumbsAndNoInlineBreadcrumb',
            'testMasterAdminPenggunaDosenDrillDownTopbarBreadcrumbsAndNoInlineBreadcrumb',
            'testMasterAdminPenggunaStaffDrillDownTopbarBreadcrumbsAndNoInlineBreadcrumb',
            'testPublicPagesRetainLandingBreadcrumbWithoutTopbarBreadcrumb',
            'testUnusedInlineBreadcrumbCssRulesAreRemovedAndPublicCssIntact',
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

    private function setUp(): void
    {
        $this->createdTicketIds = [];
        $_GET = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/';
        $_SESSION = [];
    }

    private function tearDown(): void
    {
        $_SESSION = [];
        $_GET = [];
        $_POST = [];
        if ($this->createdTicketIds !== []) {
            TestDbCleanup::runInMaintenance($this->db, function (PDO $pdo): void {
                $in = implode(',', array_map('intval', $this->createdTicketIds));
                $pdo->exec("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$in})");
                $pdo->exec("DELETE FROM permintaan_dosen WHERE id IN ({$in})");
            });
        }
    }

    private function assertTrue(bool $cond, string $message): void
    {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function assertContains(string $haystack, string $needle, string $message): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException($message . " (missing: {$needle})");
        }
    }

    private function assertNotContains(string $haystack, string $needle, string $message): void
    {
        if (str_contains($haystack, $needle)) {
            throw new RuntimeException($message . " (unexpected: {$needle})");
        }
    }

    private function extractTopbarBreadcrumb(string $html): string
    {
        $matches = [];
        $count = preg_match_all('/<nav\s+class="breadcrumb"\s+aria-label="Breadcrumb"[^>]*>.*?<\/nav>/si', $html, $matches);
        $this->assertTrue($count === 1, "Harus terdapat tepat 1 breadcrumb topbar, ditemukan: {$count}.");
        return (string) $matches[0][0];
    }

    private function extractMainContent(string $html): string
    {
        $matches = [];
        $found = preg_match('/<main\s+class="content-area"[^>]*>(.*?)<\/main>/si', $html, $matches);
        $this->assertTrue($found === 1, 'Elemen <main class="content-area"> harus ter-render pada layout terautentikasi.');
        return (string) $matches[1];
    }

    public function testDosenMintaSuratDetailRendersTopbarBreadcrumbAndNoInlineBreadcrumb(): void
    {
        $dosen = $this->db->query("SELECT u.id, l.name, u.email, u.role FROM users u JOIN lecturers l ON l.user_id = u.id WHERE u.role = 'dosen' AND u.is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($dosen), 'Fixture dosen aktif tidak ditemukan.');

        $ticketTitle = 'Permintaan Surat Tugas Breadcrumb Test ' . bin2hex(random_bytes(3));
        $code = 'PMT-T01-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (request_code, requester_id, document_type_id, target_academic_unit_id, title, purpose, status, created_at, updated_at)
            VALUES (:code, :uid, 1, 1, :title, 'Keperluan pengujian breadcrumb topbar', 'baru', NOW(), NOW())
        ");
        $stmt->execute([
            'code'  => $code,
            'uid'   => (int) $dosen['id'],
            'title' => $ticketTitle,
        ]);
        $ticketId = (int) $this->db->lastInsertId();
        $this->createdTicketIds[] = $ticketId;

        Session::set('user_id', (int) $dosen['id']);
        Session::set('role', 'dosen');
        Session::set('user', $dosen);
        $_SERVER['REQUEST_URI'] = '/dosen/minta-surat/' . $ticketId;

        ob_start();
        (new MintaSuratController())->detail(new Request(), new Response(), (string) $ticketId);
        $html = ob_get_clean() ?: '';

        $topbar = $this->extractTopbarBreadcrumb($html);
        $main = $this->extractMainContent($html);

        $this->assertContains($topbar, 'Home', 'Topbar breadcrumb Dosen harus diawali Home.');
        $this->assertContains($topbar, '/dosen/minta-surat', 'Topbar breadcrumb detail Minta Surat harus menautkan ke /dosen/minta-surat.');
        $this->assertContains($topbar, 'Minta Surat', 'Topbar breadcrumb detail Minta Surat harus memuat label Minta Surat.');
        $this->assertContains($topbar, '<span class="breadcrumb-current">' . e($ticketTitle) . '</span>', 'Topbar breadcrumb harus menampilkan judul permintaan sebagai item aktif.');

        $this->assertNotContains($main, 'href="' . base_url('/dosen/dashboard') . '"', 'Badan halaman detail Minta Surat tidak boleh lagi menampilkan breadcrumb inline Home.');
        $this->assertNotContains($main, 'Breadcrumb Navigasi', 'Badan halaman detail Minta Surat tidak boleh memuat markup breadcrumb inline.');
    }

    public function testMahasiswaTemplateDetailRendersTopbarBreadcrumbAndNoInlineBreadcrumb(): void
    {
        $mahasiswa = $this->db->query("
            SELECT u.id, s.name, u.email, u.role, s.academic_unit_id
            FROM users u
            JOIN students s ON s.user_id = u.id
            WHERE u.role = 'mahasiswa' AND u.is_active = 1
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($mahasiswa), 'Fixture mahasiswa aktif tidak ditemukan.');

        $template = $this->db->query("SELECT id, name FROM document_templates WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($template), 'Fixture template aktif tidak ditemukan.');

        Session::set('user_id', (int) $mahasiswa['id']);
        Session::set('role', 'mahasiswa');
        Session::set('user', $mahasiswa);
        $_SERVER['REQUEST_URI'] = '/templates/' . (int) $template['id'];

        ob_start();
        (new TemplateController())->detail(new Request(), new Response(), (string) $template['id']);
        $html = ob_get_clean() ?: '';

        $topbar = $this->extractTopbarBreadcrumb($html);
        $main = $this->extractMainContent($html);

        $this->assertContains($topbar, 'Home', 'Topbar breadcrumb Mahasiswa harus diawali Home.');
        $this->assertContains($topbar, '/templates', 'Topbar breadcrumb detail Template Dokumen harus menautkan ke /templates.');
        $this->assertContains($topbar, 'Template Dokumen', 'Topbar breadcrumb detail Template Dokumen harus memuat label Template Dokumen.');
        $this->assertContains($topbar, '<span class="breadcrumb-current">' . e((string) $template['name']) . '</span>', 'Topbar breadcrumb harus menampilkan nama template sebagai item aktif.');

        $this->assertNotContains($main, 'Breadcrumb Navigasi', 'Badan halaman detail Template Dokumen tidak boleh memuat komentar/markup breadcrumb inline.');
        $this->assertNotContains($main, '<nav ', 'Badan halaman detail Template Dokumen tidak boleh merender <nav> breadcrumb inline.');
    }

    private function actAsMasterAdmin(): void
    {
        $admin = $this->db->query("SELECT id, email, role FROM users WHERE role = 'master_admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($admin), 'Fixture master_admin aktif tidak ditemukan.');
        $admin['name'] = 'Master Admin';

        Session::set('user_id', (int) $admin['id']);
        Session::set('role', 'master_admin');
        Session::set('user', $admin);
    }

    /**
     * @return array{jurusan: array<string, mixed>, prodi: array<string, mixed>}
     */
    private function findActiveJurusanAndProdi(): array
    {
        $row = $this->db->query("
            SELECT j.id AS j_id, j.name AS j_name, p.id AS p_id, p.name AS p_name
            FROM academic_units j
            JOIN academic_units p ON p.parent_id = j.id AND p.type = 'prodi' AND p.is_active = 1
            WHERE j.type = 'jurusan' AND j.is_active = 1
            ORDER BY j.id ASC, p.id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($row), 'Fixture jurusan & prodi aktif tidak ditemukan.');

        return [
            'jurusan' => ['id' => (int) $row['j_id'], 'name' => (string) $row['j_name']],
            'prodi'   => ['id' => (int) $row['p_id'], 'name' => (string) $row['p_name']],
        ];
    }

    public function testMasterAdminPenggunaOverviewRendersTopbarBreadcrumbAndNoInlineBreadcrumb(): void
    {
        $this->actAsMasterAdmin();

        // Status nonaktif
        $_GET = ['status' => 'nonaktif'];
        $_SERVER['REQUEST_URI'] = '/admin/pengguna?status=nonaktif';
        ob_start();
        (new AdminController())->pengguna(new Request(), new Response());
        $htmlNonaktif = ob_get_clean() ?: '';

        $topbarNonaktif = $this->extractTopbarBreadcrumb($htmlNonaktif);
        $mainNonaktif = $this->extractMainContent($htmlNonaktif);

        $this->assertContains($topbarNonaktif, 'Master Admin', 'Topbar admin harus diawali Master Admin.');
        $this->assertContains($topbarNonaktif, '<span class="breadcrumb-current">Akun Nonaktif</span>', 'Topbar /admin/pengguna?status=nonaktif harus menampilkan Akun Nonaktif.');
        $this->assertNotContains($mainNonaktif, 'admin-user-breadcrumb', 'Badan halaman /admin/pengguna tidak boleh merender .admin-user-breadcrumb.');

        // Status aktif
        $_GET = ['status' => 'aktif'];
        $_SERVER['REQUEST_URI'] = '/admin/pengguna?status=aktif';
        ob_start();
        (new AdminController())->pengguna(new Request(), new Response());
        $htmlAktif = ob_get_clean() ?: '';

        $topbarAktif = $this->extractTopbarBreadcrumb($htmlAktif);
        $mainAktif = $this->extractMainContent($htmlAktif);

        $this->assertContains($topbarAktif, '<span class="breadcrumb-current">Pengguna</span>', 'Topbar /admin/pengguna?status=aktif harus menampilkan Pengguna.');
        $this->assertNotContains($mainAktif, 'admin-user-breadcrumb', 'Badan halaman /admin/pengguna tidak boleh merender .admin-user-breadcrumb.');
    }

    public function testMasterAdminPenggunaMahasiswaDrillDownTopbarBreadcrumbsAndNoInlineBreadcrumb(): void
    {
        $this->actAsMasterAdmin();
        $units = $this->findActiveJurusanAndProdi();
        $jurusan = $units['jurusan'];
        $prodi = $units['prodi'];

        // Level 1: /admin/pengguna/mahasiswa
        $_GET = [];
        $_SERVER['REQUEST_URI'] = '/admin/pengguna/mahasiswa';
        ob_start();
        (new AdminController())->penggunaMahasiswa(new Request(), new Response());
        $htmlRoot = ob_get_clean() ?: '';
        $topbarRoot = $this->extractTopbarBreadcrumb($htmlRoot);
        $mainRoot = $this->extractMainContent($htmlRoot);

        $this->assertContains($topbarRoot, 'Master Admin', 'Topbar root Mahasiswa harus diawali Master Admin.');
        $this->assertContains($topbarRoot, 'Pengguna', 'Topbar root Mahasiswa harus memuat tautan Pengguna.');
        $this->assertContains($topbarRoot, '/admin/pengguna/mahasiswa', 'Tautan Pengguna harus menuju /admin/pengguna/mahasiswa.');
        $this->assertContains($topbarRoot, '<span class="breadcrumb-current">Mahasiswa</span>', 'Item aktif root Mahasiswa harus Mahasiswa.');
        $this->assertNotContains($mainRoot, 'admin-user-breadcrumb', 'View pengguna-mahasiswa tidak boleh merender .admin-user-breadcrumb.');

        // Level 2: /admin/pengguna/mahasiswa/{jurusanId}
        $_SERVER['REQUEST_URI'] = '/admin/pengguna/mahasiswa/' . $jurusan['id'];
        ob_start();
        (new AdminController())->penggunaMahasiswa(new Request(), new Response(), (string) $jurusan['id']);
        $htmlJurusan = ob_get_clean() ?: '';
        $topbarJurusan = $this->extractTopbarBreadcrumb($htmlJurusan);
        $mainJurusan = $this->extractMainContent($htmlJurusan);

        $this->assertContains($topbarJurusan, '>Mahasiswa</a>', 'Saat di level Jurusan, Mahasiswa harus berupa tautan.');
        $this->assertContains($topbarJurusan, '<span class="breadcrumb-current">' . e($jurusan['name']) . '</span>', 'Item aktif level Jurusan harus nama Jurusan.');
        $this->assertNotContains($mainJurusan, 'admin-user-breadcrumb', 'View pengguna-mahasiswa level Jurusan tidak boleh merender .admin-user-breadcrumb.');

        // Level 3: /admin/pengguna/mahasiswa/{jurusanId}/{prodiId}
        $_SERVER['REQUEST_URI'] = '/admin/pengguna/mahasiswa/' . $jurusan['id'] . '/' . $prodi['id'];
        ob_start();
        (new AdminController())->penggunaMahasiswa(new Request(), new Response(), (string) $jurusan['id'], (string) $prodi['id']);
        $htmlProdi = ob_get_clean() ?: '';
        $topbarProdi = $this->extractTopbarBreadcrumb($htmlProdi);
        $mainProdi = $this->extractMainContent($htmlProdi);

        $this->assertContains($topbarProdi, '/admin/pengguna/mahasiswa/' . $jurusan['id'], 'Saat di level Prodi, Jurusan harus berupa tautan.');
        $this->assertContains($topbarProdi, '>' . e($jurusan['name']) . '</a>', 'Saat di level Prodi, nama Jurusan harus berupa tautan.');
        $this->assertContains($topbarProdi, '<span class="breadcrumb-current">' . e($prodi['name']) . '</span>', 'Item aktif level Prodi harus nama Prodi.');
        $this->assertNotContains($mainProdi, 'admin-user-breadcrumb', 'View pengguna-mahasiswa level Prodi tidak boleh merender .admin-user-breadcrumb.');
    }

    public function testMasterAdminPenggunaDosenDrillDownTopbarBreadcrumbsAndNoInlineBreadcrumb(): void
    {
        $this->actAsMasterAdmin();
        $jurusan = $this->findActiveJurusanAndProdi()['jurusan'];

        // Level 1: /admin/pengguna/dosen
        $_GET = [];
        $_SERVER['REQUEST_URI'] = '/admin/pengguna/dosen';
        ob_start();
        (new AdminController())->penggunaDosen(new Request(), new Response());
        $htmlRoot = ob_get_clean() ?: '';
        $topbarRoot = $this->extractTopbarBreadcrumb($htmlRoot);
        $mainRoot = $this->extractMainContent($htmlRoot);

        $this->assertContains($topbarRoot, 'Pengguna', 'Topbar root Dosen harus memuat tautan Pengguna.');
        $this->assertContains($topbarRoot, '<span class="breadcrumb-current">Dosen</span>', 'Item aktif root Dosen harus Dosen.');
        $this->assertNotContains($mainRoot, 'admin-user-breadcrumb', 'View pengguna-dosen tidak boleh merender .admin-user-breadcrumb.');

        // Level 2: /admin/pengguna/dosen/{jurusanId}
        $_SERVER['REQUEST_URI'] = '/admin/pengguna/dosen/' . $jurusan['id'];
        ob_start();
        (new AdminController())->penggunaDosen(new Request(), new Response(), (string) $jurusan['id']);
        $htmlJurusan = ob_get_clean() ?: '';
        $topbarJurusan = $this->extractTopbarBreadcrumb($htmlJurusan);
        $mainJurusan = $this->extractMainContent($htmlJurusan);

        $this->assertContains($topbarJurusan, '/admin/pengguna/dosen', 'Saat di level Jurusan, Dosen harus menautkan ke /admin/pengguna/dosen.');
        $this->assertContains($topbarJurusan, '>Dosen</a>', 'Saat di level Jurusan, Dosen harus berupa tautan.');
        $this->assertContains($topbarJurusan, '<span class="breadcrumb-current">' . e($jurusan['name']) . '</span>', 'Item aktif level Jurusan Dosen harus nama Jurusan.');
        $this->assertNotContains($mainJurusan, 'admin-user-breadcrumb', 'View pengguna-dosen level Jurusan tidak boleh merender .admin-user-breadcrumb.');
    }

    public function testMasterAdminPenggunaStaffDrillDownTopbarBreadcrumbsAndNoInlineBreadcrumb(): void
    {
        $this->actAsMasterAdmin();
        $jurusan = $this->findActiveJurusanAndProdi()['jurusan'];

        // Level 1: /admin/pengguna/staff
        $_GET = [];
        $_SERVER['REQUEST_URI'] = '/admin/pengguna/staff';
        ob_start();
        (new AdminController())->penggunaStaff(new Request(), new Response());
        $htmlRoot = ob_get_clean() ?: '';
        $topbarRoot = $this->extractTopbarBreadcrumb($htmlRoot);
        $mainRoot = $this->extractMainContent($htmlRoot);

        $this->assertContains($topbarRoot, 'Pengguna', 'Topbar root Staff TU harus memuat tautan Pengguna.');
        $this->assertContains($topbarRoot, '<span class="breadcrumb-current">Staff TU</span>', 'Item aktif root Staff TU harus Staff TU.');
        $this->assertNotContains($mainRoot, 'admin-user-breadcrumb', 'View pengguna-staff tidak boleh merender .admin-user-breadcrumb.');

        // Level 2: /admin/pengguna/staff/{jurusanId}
        $_SERVER['REQUEST_URI'] = '/admin/pengguna/staff/' . $jurusan['id'];
        ob_start();
        (new AdminController())->penggunaStaff(new Request(), new Response(), (string) $jurusan['id']);
        $htmlJurusan = ob_get_clean() ?: '';
        $topbarJurusan = $this->extractTopbarBreadcrumb($htmlJurusan);
        $mainJurusan = $this->extractMainContent($htmlJurusan);

        $this->assertContains($topbarJurusan, '/admin/pengguna/staff', 'Saat di level Jurusan, Staff TU harus menautkan ke /admin/pengguna/staff.');
        $this->assertContains($topbarJurusan, '>Staff TU</a>', 'Saat di level Jurusan, Staff TU harus berupa tautan.');
        $this->assertContains($topbarJurusan, '<span class="breadcrumb-current">' . e($jurusan['name']) . '</span>', 'Item aktif level Jurusan Staff TU harus nama Jurusan.');
        $this->assertNotContains($mainJurusan, 'admin-user-breadcrumb', 'View pengguna-staff level Jurusan tidak boleh merender .admin-user-breadcrumb.');
    }

    public function testPublicPagesRetainLandingBreadcrumbWithoutTopbarBreadcrumb(): void
    {
        $_SESSION = [];
        $_GET = [];

        // Halaman landing publik (/layanan)
        $_SERVER['REQUEST_URI'] = '/layanan';
        ob_start();
        (new LandingController())->layanan(new Request(), new Response());
        $htmlLayanan = ob_get_clean() ?: '';

        $this->assertContains($htmlLayanan, 'class="landing-breadcrumb"', 'Halaman publik /layanan harus tetap merender .landing-breadcrumb.');
        $this->assertNotContains($htmlLayanan, 'class="breadcrumb"', 'Halaman publik /layanan tidak memiliki topbar breadcrumb.');

        // Halaman verifikasi publik tanpa login (/verifikasi)
        $_SERVER['REQUEST_URI'] = '/verifikasi';
        ob_start();
        (new VerificationController())->index(new Request(), new Response());
        $htmlVerifikasi = ob_get_clean() ?: '';

        $this->assertContains($htmlVerifikasi, 'class="landing-breadcrumb"', 'Halaman verifikasi publik tanpa login harus tetap merender .landing-breadcrumb.');
        $this->assertNotContains($htmlVerifikasi, 'class="breadcrumb"', 'Halaman verifikasi publik tanpa login tidak memiliki topbar breadcrumb.');
    }

    public function testUnusedInlineBreadcrumbCssRulesAreRemovedAndPublicCssIntact(): void
    {
        $adminCss = file_get_contents(BASE_PATH . '/public/css/admin-pengguna.css');
        $staffCss = file_get_contents(BASE_PATH . '/public/css/staff.css');
        $landingCss = file_get_contents(BASE_PATH . '/public/css/landing.css');

        $this->assertTrue(is_string($adminCss) && is_string($staffCss) && is_string($landingCss), 'File CSS utama harus dapat dibaca.');
        $this->assertNotContains($adminCss, '.admin-user-breadcrumb', 'CSS .admin-user-breadcrumb yang tidak terpakai harus dibersihkan dari admin-pengguna.css.');
        $this->assertNotContains($staffCss, '.staff-breadcrumb', 'CSS .staff-breadcrumb yang tidak terpakai harus dibersihkan dari staff.css.');
        $this->assertContains($landingCss, '.landing-breadcrumb', 'CSS .landing-breadcrumb pada landing.css harus tetap dipertahankan.');
    }
}
