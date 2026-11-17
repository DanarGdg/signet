<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use Core\Database;
use Core\Router;
use PDO;
use RuntimeException;

class AuthenticationAndUserTest {
    private PDO $db;
    private User $userModel;
    private array $cleanupUserIds = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database signet_v2 tidak tersedia.");
        }
        $this->db = $db;
        $this->userModel = new User();

        // Pastikan helper functions dimuat jika belum
        if (!function_exists('home_url_for_role')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testHomeUrlForRoleMapping',
            'testMasterAdminProfileResolution',
            'testStudentAndLecturerCredentialsAndPinVerification',
            'testUserHasActivityV2',
            'testRoutesAdminAndDosenProtection',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $this->tearDown();
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupUserIds = [];
    }

    private function tearDown(): void {
        if (!empty($this->cleanupUserIds)) {
            $inClause = implode(',', array_map('intval', $this->cleanupUserIds));
            $this->db->exec("DELETE FROM students WHERE user_id IN ({$inClause})");
            $this->db->exec("DELETE FROM lecturers WHERE user_id IN ({$inClause})");
            $this->db->exec("DELETE FROM staff WHERE user_id IN ({$inClause})");
            $this->db->exec("DELETE FROM admins WHERE user_id IN ({$inClause})");
            $this->db->exec("DELETE FROM user_signature_credentials WHERE user_id IN ({$inClause})");
            $this->db->exec("DELETE FROM users WHERE id IN ({$inClause})");
            $this->cleanupUserIds = [];
        }
    }

    /**
     * 1. Uji pemetaan home_url_for_role untuk 4 peran resmi
     */
    public function testHomeUrlForRoleMapping(): void {
        $this->assertEquals('/admin/beranda', home_url_for_role('master_admin'), "master_admin harus ke /admin/beranda");
        $this->assertEquals('/staff/dashboard', home_url_for_role('staff_tu'), "staff_tu harus ke /staff/dashboard");
        $this->assertEquals('/dosen/beranda', home_url_for_role('dosen'), "dosen harus ke /dosen/beranda");
        $this->assertEquals('/dashboard', home_url_for_role('mahasiswa'), "mahasiswa harus ke /dashboard");
        $this->assertEquals('/dashboard', home_url_for_role(null), "null role harus fallback ke /dashboard");
        $this->assertEquals('/dashboard', home_url_for_role('unknown_role'), "role tidak dikenal harus ke /dashboard");
    }

    /**
     * 2. Uji resolusi profil Master Admin (users + admins)
     */
    public function testMasterAdminProfileResolution(): void {
        $admin = $this->userModel->findByEmail('admin@politeknik.ac.id');
        $this->assertTrue($admin !== null, "Akun admin@politeknik.ac.id harus ditemukan");
        $this->assertEquals('master_admin', $admin['role'], "Role admin harus master_admin");
        $this->assertEquals('198001012005011001', (string) $admin['nim_nip'], "NIP admin harus sesuai seed");
        $this->assertTrue(!empty($admin['admin_id']), "admin_id harus terisi dari tabel admins");
        $this->assertTrue(!empty($admin['name']), "Nama admin harus ter-resolusi");

        // Cari via findByNimOrNip
        $adminByNip = $this->userModel->findByNimOrNip('198001012005011001');
        $this->assertTrue($adminByNip !== null, "Admin harus ditemukan via NIP");
        $this->assertEquals((int) $admin['id'], (int) $adminByNip['id'], "ID admin harus konsisten");

        // Cari via findProfile
        $adminById = $this->userModel->findProfile((int) $admin['id']);
        $this->assertTrue($adminById !== null, "Admin harus ditemukan via findProfile");
        $this->assertEquals('master_admin', $adminById['role'], "Role pada findProfile harus master_admin");
    }

    /**
     * 3. Uji integritas kredensial mahasiswa dan dosen dari user_signature_credentials
     */
    public function testStudentAndLecturerCredentialsAndPinVerification(): void {
        // Mahasiswa
        $mhs = $this->userModel->findByEmail('mahasiswa@politeknik.ac.id');
        $this->assertTrue($mhs !== null, "Akun mahasiswa harus ditemukan");
        $this->assertTrue((bool) $mhs['has_pin'], "Mahasiswa harus memiliki PIN terkonfigurasi");
        $this->assertTrue((bool) $mhs['has_signature'], "Mahasiswa harus memiliki tanda tangan terkonfigurasi");
        $this->assertTrue($this->userModel->verifyPin((int) $mhs['id'], '123456'), "PIN 123456 mahasiswa harus valid");
        $this->assertFalse($this->userModel->verifyPin((int) $mhs['id'], '999999'), "PIN salah harus ditolak");

        // Dosen
        $dosen = $this->userModel->findByEmail('verifikator@politeknik.ac.id');
        $this->assertTrue($dosen !== null, "Akun dosen verifikator harus ditemukan");
        $this->assertEquals('dosen', $dosen['role'], "Role dosen harus dosen murni");
        $this->assertTrue((bool) $dosen['has_pin'], "Dosen harus memiliki PIN terkonfigurasi");
        $this->assertTrue($this->userModel->verifyPin((int) $dosen['id'], '123456'), "PIN 123456 dosen harus valid");
    }

    /**
     * 4. Uji hasActivity v2: mendeteksi aktivitas dokumen/approval/signature/position tanpa kolom sparse
     */
    public function testUserHasActivityV2(): void {
        // Mahasiswa seed memiliki dokumen di signet_v2
        $mhs = $this->userModel->findByEmail('mahasiswa@politeknik.ac.id');
        $this->assertTrue($mhs !== null, "Akun mahasiswa harus ada");
        $this->assertTrue($this->userModel->hasActivity((int) $mhs['id']), "Mahasiswa dengan riwayat dokumen harus hasActivity = true");

        // Dosen seed memiliki approval steps / signatures / positions
        $dosen = $this->userModel->findByEmail('verifikator@politeknik.ac.id');
        $this->assertTrue($dosen !== null, "Akun dosen harus ada");
        $this->assertTrue($this->userModel->hasActivity((int) $dosen['id']), "Dosen dengan riwayat approval harus hasActivity = true");

        // Buat user baru bersih tanpa aktivitas apapun
        $cleanEmail = 'clean_user_' . bin2hex(random_bytes(4)) . '@test.com';
        $cleanUserId = (int) $this->userModel->create([
            'email'     => $cleanEmail,
            'password'  => password_hash('123456', PASSWORD_BCRYPT),
            'role'      => 'mahasiswa',
            'is_active' => 1,
        ]);
        $this->cleanupUserIds[] = $cleanUserId;

        $hasAct = $this->userModel->hasActivity($cleanUserId);
        $this->assertFalse($hasAct, "User baru tanpa dokumen/persetujuan/jabatan harus hasActivity = false");
    }

    /**
     * 5. Uji proteksi rute Master Admin (/admin/*) dan Dosen (/dosen/*)
     */
    public function testRoutesAdminAndDosenProtection(): void {
        $router = new Router();
        require BASE_PATH . '/config/routes.php';
        $routes = $router->getRoutes();

        // Cek rute GET /admin/beranda
        $adminBeranda = $routes['GET']['/admin/beranda'] ?? null;
        $this->assertTrue($adminBeranda !== null, "Rute GET /admin/beranda harus terdaftar");
        $this->assertTrue(in_array('role:master_admin', $adminBeranda['middleware'] ?? [], true), "Rute /admin/beranda harus diproteksi role:master_admin");

        // Cek rute POST /admin/pengguna/store
        $adminPenggunaStore = $routes['POST']['/admin/pengguna/store'] ?? null;
        $this->assertTrue($adminPenggunaStore !== null, "Rute POST /admin/pengguna/store harus terdaftar");
        $this->assertTrue(in_array('role:master_admin', $adminPenggunaStore['middleware'] ?? [], true), "Rute /admin/pengguna/store harus diproteksi role:master_admin");

        // Cek rute dosen: pengaturan tanda tangan harus menggunakan role:dosen murni
        $dosenSettings = $routes['GET']['/dosen/pengaturan/tanda-tangan'] ?? null;
        $this->assertTrue($dosenSettings !== null, "Rute GET /dosen/pengaturan/tanda-tangan harus terdaftar");
        $this->assertTrue(in_array('role:dosen', $dosenSettings['middleware'] ?? [], true), "Rute dosen harus menggunakan role:dosen murni");
        $this->assertFalse(in_array('role:dosen,verifikator,penandatangan', $dosenSettings['middleware'] ?? [], true), "Rute dosen tidak boleh memuat peran legacy");
    }

    private function assertEquals($expected, $actual, string $message = ''): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . " (Expected: " . var_export($expected, true) . ", Got: " . var_export($actual, true) . ")");
        }
    }

    private function assertTrue(bool $condition, string $message = ''): void {
        if (!$condition) {
            throw new RuntimeException($message . " (Condition is not true)");
        }
    }

    private function assertFalse(bool $condition, string $message = ''): void {
        if ($condition) {
            throw new RuntimeException($message . " (Condition is not false)");
        }
    }
}
