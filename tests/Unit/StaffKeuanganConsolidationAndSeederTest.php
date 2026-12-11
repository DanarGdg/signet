<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AcademicUnit;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserProfileValidationException;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;

/**
 * Pengujian Konsolidasi Kategori & Integritas Seeder Staff TU Keuangan (Admin Keuangan).
 */
class StaffKeuanganConsolidationAndSeederTest {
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

        if (!function_exists('auth_user')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testSeederIntegrityForStaffKeuanganJtikOnly',
            'testCentralizedStaffServiceCategoryPredicatesInUserModel',
            'testMasterAdminStaffSlotRulesKeepAdminKeuanganSeparateFromAdminJurusan',
            'testDocumentTypeEndpointsReturn403AndSidebarHidesMenuForAdminKeuangan',
            'testNoHardcodedAdminKeuanganFallbackInMahasiswaOrDosenViews',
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

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ' Expected: ' . var_export($expected, true) . ', Actual: ' . var_export($actual, true));
        }
    }

    public function testSeederIntegrityForStaffKeuanganJtikOnly(): void {
        $seedFiles = [
            'seeds.sql' => BASE_PATH . '/database/seeds.sql',
            'seeds_master.sql' => BASE_PATH . '/database/seeds_master.sql',
        ];

        foreach ($seedFiles as $label => $path) {
            $sql = file_get_contents($path);
            $this->assertTrue($sql !== false, "Gagal membaca {$label}.");

            $this->assertTrue(
                preg_match("/\(\s*912\s*,\s*'maya\.kartika@politeknik\.ac\.id'\s*,[^)]*'staff_tu'\s*,\s*1\s*\)/", $sql) === 1,
                "{$label} harus mendefinisikan user 912 (maya.kartika@politeknik.ac.id) dengan role staff_tu aktif."
            );

            preg_match_all("/\(\s*\d+\s*,\s*\d+\s*,\s*'[^']+'\s*,\s*'[^']+'\s*,\s*(\d+)\s*,\s*'Admin Keuangan'\s*,/", $sql, $matches);
            $unitIds = array_map('intval', $matches[1] ?? []);
            $this->assertSame([1], $unitIds, "{$label} harus memiliki tepat 1 seeder Admin Keuangan hanya pada Jurusan TIK (unit_id=1).");
        }

        $stmt = $this->db->query("
            SELECT u.id, u.email, u.role, u.is_active, st.academic_unit_id, st.service_category, au.type AS unit_type
            FROM users u
            JOIN staff st ON st.user_id = u.id
            JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.id = 912
        ");
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
        $this->assertTrue(is_array($row), 'Akun Staff TU Keuangan seeder (id=912) harus ada di database.');
        $this->assertSame('staff_tu', $row['role'], 'Role akun 912 harus staff_tu.');
        $this->assertSame(1, (int) $row['academic_unit_id'], 'Akun 912 harus berada di Jurusan TIK (unit 1).');
        $this->assertSame('Admin Keuangan', $row['service_category'], 'Kategori layanan akun 912 harus Admin Keuangan.');
        $this->assertSame('jurusan', $row['unit_type'], 'Unit akademik akun 912 harus bertipe jurusan.');
    }

    public function testCentralizedStaffServiceCategoryPredicatesInUserModel(): void {
        $this->assertSame('Admin Prodi', User::STAFF_CATEGORY_PRODI, 'Konstanta STAFF_CATEGORY_PRODI tidak sesuai.');
        $this->assertSame('Admin Jurusan', User::STAFF_CATEGORY_JURUSAN, 'Konstanta STAFF_CATEGORY_JURUSAN tidak sesuai.');
        $this->assertSame('Admin Keuangan', User::STAFF_CATEGORY_KEUANGAN, 'Konstanta STAFF_CATEGORY_KEUANGAN tidak sesuai.');
        $this->assertSame(
            ['Admin Prodi', 'Admin Jurusan', 'Admin Keuangan'],
            User::STAFF_SERVICE_CATEGORIES,
            'Daftar STAFF_SERVICE_CATEGORIES tidak sesuai.'
        );

        $keuangan = [
            'id' => 912,
            'role' => 'staff_tu',
            'academic_unit_type' => 'jurusan',
            'service_category' => 'Admin Keuangan',
        ];
        $this->assertTrue(User::isStaffKeuangan($keuangan), 'Admin Keuangan harus terdeteksi oleh User::isStaffKeuangan().');
        $this->assertTrue(User::isStaffJurusanLevel($keuangan), 'Admin Keuangan termasuk Staff TU tingkat jurusan.');
        $this->assertTrue(!User::isStaffProdi($keuangan), 'Admin Keuangan bukan Staff TU Prodi.');
        $this->assertTrue(!User::canManageDocumentTypes($keuangan), 'Admin Keuangan tidak boleh mengelola Jenis Dokumen.');
        $this->assertSame('Admin Keuangan', User::resolveStaffCategory($keuangan), 'Kategori Admin Keuangan harus terselesaikan.');

        $jurusan = [
            'id' => 911,
            'role' => 'staff_tu',
            'academic_unit_type' => 'jurusan',
            'service_category' => 'Admin Jurusan',
        ];
        $this->assertTrue(!User::isStaffKeuangan($jurusan), 'Admin Jurusan bukan Admin Keuangan.');
        $this->assertTrue(User::isStaffJurusanLevel($jurusan), 'Admin Jurusan termasuk Staff TU tingkat jurusan.');
        $this->assertTrue(!User::isStaffProdi($jurusan), 'Admin Jurusan bukan Staff TU Prodi.');
        $this->assertTrue(User::canManageDocumentTypes($jurusan), 'Admin Jurusan berwenang mengelola Jenis Dokumen.');
        $this->assertSame('Admin Jurusan', User::resolveStaffCategory($jurusan), 'Kategori Admin Jurusan harus terselesaikan.');

        $prodi = [
            'id' => 910,
            'role' => 'staff_tu',
            'academic_unit_type' => 'prodi',
            'service_category' => 'Admin Prodi',
        ];
        $this->assertTrue(!User::isStaffKeuangan($prodi), 'Admin Prodi bukan Admin Keuangan.');
        $this->assertTrue(!User::isStaffJurusanLevel($prodi), 'Admin Prodi bukan tingkat jurusan.');
        $this->assertTrue(User::isStaffProdi($prodi), 'Admin Prodi harus terdeteksi oleh User::isStaffProdi().');
        $this->assertTrue(!User::canManageDocumentTypes($prodi), 'Admin Prodi tidak boleh mengelola Jenis Dokumen.');
        $this->assertSame('Admin Prodi', User::resolveStaffCategory($prodi), 'Kategori Admin Prodi harus terselesaikan.');

        $legacyProdi = [
            'id' => 2,
            'role' => 'staff_tu',
            'academic_unit_type' => 'prodi',
            'staff_service_category' => 'Layanan Akademik & Kemahasiswaan TI',
        ];
        $this->assertTrue(User::isStaffProdi($legacyProdi), 'Staff TU unit prodi dengan label layanan legacy harus dianggap Staff TU Program Studi.');
        $this->assertTrue(!User::canManageDocumentTypes($legacyProdi), 'Staff TU prodi legacy tidak boleh mengelola Jenis Dokumen.');
        $this->assertSame('Admin Prodi', User::resolveStaffCategory($legacyProdi), 'Kategori fallback prodi legacy harus Admin Prodi.');

        foreach (['mahasiswa', 'dosen', 'master_admin'] as $otherRole) {
            $other = ['id' => 999, 'role' => $otherRole, 'academic_unit_type' => 'jurusan', 'service_category' => 'Admin Jurusan'];
            $this->assertTrue(!User::isStaffKeuangan($other), "Role {$otherRole} tidak boleh dianggap Staff TU Keuangan.");
            $this->assertTrue(!User::isStaffJurusanLevel($other), "Role {$otherRole} tidak boleh dianggap Staff TU Jurusan.");
            $this->assertTrue(!User::canManageDocumentTypes($other), "Role {$otherRole} tidak boleh mengelola Jenis Dokumen.");
        }
        $this->assertTrue(!User::canManageDocumentTypes(null), 'Null user tidak boleh mengelola Jenis Dokumen.');

        $this->assertSame(
            'Staff TU Keuangan',
            AuditLog::formatRole('staff_tu', 'jurusan', 'Admin Keuangan'),
            'AuditLog::formatRole() harus memetakan Admin Keuangan ke label Staff TU Keuangan.'
        );
        $this->assertSame(
            'Staff TU Jurusan',
            AuditLog::formatRole('staff_tu', 'jurusan', 'Admin Jurusan'),
            'AuditLog::formatRole() harus memetakan Admin Jurusan ke label Staff TU Jurusan.'
        );
        $this->assertSame(
            'Staff TU Program Studi',
            AuditLog::formatRole('staff_tu', 'prodi', 'Admin Prodi'),
            'AuditLog::formatRole() harus memetakan Admin Prodi ke label Staff TU Program Studi.'
        );
        $this->assertSame(
            'Staff TU Program Studi',
            AuditLog::formatRole('staff_tu', 'prodi', 'Layanan Akademik & Kemahasiswaan TI'),
            'AuditLog::formatRole() harus memetakan layanan prodi legacy ke label Staff TU Program Studi.'
        );
    }

    public function testMasterAdminStaffSlotRulesKeepAdminKeuanganSeparateFromAdminJurusan(): void {
        $unitModel = new AcademicUnit();
        $userModel = new User();

        // Buat unit jurusan baru yang masih kosong kedua slotnya (Admin Jurusan & Admin Keuangan)
        $suffix = bin2hex(random_bytes(3));
        $stmt = $this->db->prepare("
            INSERT INTO academic_units (name, code, type, is_active)
            VALUES (:name, :code, 'jurusan', 1)
            RETURNING id
        ");
        $stmt->execute([
            'name' => 'Jurusan Uji Slot ' . $suffix,
            'code' => 'JUS-' . $suffix,
        ]);
        $jurusanId = (int) $stmt->fetchColumn();
        $createdUserIds = [];

        try {
            $available = $unitModel->getAvailableStaffAssignmentUnits();
            $slotInfo = null;
            foreach ($available as $row) {
                if ((int) ($row['id'] ?? 0) === $jurusanId) {
                    $slotInfo = $row;
                    break;
                }
            }
            $this->assertTrue($slotInfo !== null, 'Jurusan baru harus muncul pada daftar slot tersedia.');
            $this->assertSame(1, (int) ($slotInfo['available_admin_jurusan'] ?? 0), 'Slot Admin Jurusan harus tersedia.');
            $this->assertSame(1, (int) ($slotInfo['available_admin_keuangan'] ?? 0), 'Slot Admin Keuangan harus tersedia.');

            // Isi Admin Jurusan terlebih dahulu -> slot Admin Keuangan tetap harus tersedia
            $jurusanUserId = $userModel->createUserWithProfile([
                'email' => 'jurusan_' . $suffix . '@test.local',
                'name' => 'Staff Jurusan Uji ' . $suffix,
                'role' => 'staff_tu',
                'nim_nip' => 'NIPJ' . $suffix,
                'academic_unit_id' => $jurusanId,
                'service_category' => User::STAFF_CATEGORY_JURUSAN,
            ]);
            $createdUserIds[] = $jurusanUserId;

            $availableAfterJurusan = $unitModel->getAvailableStaffAssignmentUnits();
            $slotAfterJurusan = null;
            foreach ($availableAfterJurusan as $row) {
                if ((int) ($row['id'] ?? 0) === $jurusanId) {
                    $slotAfterJurusan = $row;
                    break;
                }
            }
            $this->assertTrue($slotAfterJurusan !== null, 'Jurusan tetap harus tersedia untuk slot Admin Keuangan.');
            $this->assertSame(0, (int) ($slotAfterJurusan['available_admin_jurusan'] ?? 0), 'Slot Admin Jurusan harus tertutup.');
            $this->assertSame(1, (int) ($slotAfterJurusan['available_admin_keuangan'] ?? 0), 'Slot Admin Keuangan harus tetap terbuka.');

            // Isi Admin Keuangan pada jurusan yang sama -> harus berhasil
            $keuanganUserId = $userModel->createUserWithProfile([
                'email' => 'keuangan_' . $suffix . '@test.local',
                'name' => 'Staff Keuangan Uji ' . $suffix,
                'role' => 'staff_tu',
                'nim_nip' => 'NIPK' . $suffix,
                'academic_unit_id' => $jurusanId,
                'service_category' => User::STAFF_CATEGORY_KEUANGAN,
            ]);
            $createdUserIds[] = $keuanganUserId;

            // Tambah Admin Keuangan kedua pada jurusan yang sama -> harus ditolak
            $rejected = false;
            try {
                $dupId = $userModel->createUserWithProfile([
                    'email' => 'keuangan_dup_' . $suffix . '@test.local',
                    'name' => 'Staff Keuangan Duplikat ' . $suffix,
                    'role' => 'staff_tu',
                    'nim_nip' => 'NIPD' . $suffix,
                    'academic_unit_id' => $jurusanId,
                    'service_category' => User::STAFF_CATEGORY_KEUANGAN,
                ]);
                $createdUserIds[] = $dupId;
            } catch (UserProfileValidationException $e) {
                $rejected = isset($e->errors()['academic_unit_id']);
            }
            $this->assertTrue($rejected, 'Slot Admin Keuangan kedua pada jurusan yang sama harus ditolak.');

            // Update Admin Jurusan -> Admin Keuangan pada jurusan yang sudah punya Admin Keuangan -> harus ditolak
            $updateRejected = false;
            try {
                $userModel->updateUserWithProfile($jurusanUserId, [
                    'service_category' => User::STAFF_CATEGORY_KEUANGAN,
                    'academic_unit_id' => $jurusanId,
                ]);
            } catch (UserProfileValidationException $e) {
                $updateRejected = isset($e->errors()['academic_unit_id']);
            }
            $this->assertTrue($updateRejected, 'Update ke slot Admin Keuangan yang sudah terisi harus ditolak.');
        } finally {
            foreach ($createdUserIds as $uid) {
                $this->db->prepare("DELETE FROM staff WHERE user_id = ?")->execute([$uid]);
                $this->db->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
            }
            $this->db->prepare("DELETE FROM academic_units WHERE id = ?")->execute([$jurusanId]);
        }
    }

    public function testDocumentTypeEndpointsReturn403AndSidebarHidesMenuForAdminKeuangan(): void {
        // 1. Sidebar Admin Keuangan menyembunyikan Jenis Dokumen, Admin Jurusan menampilkannya
        $sidebarKeuangan = IsolatedPhpRunner::run(<<<'PHP'
\App\Helpers\Session::set('user_id', 912);
\App\Helpers\Session::set('user', [
    'id' => 912,
    'user_id' => 912,
    'role' => 'staff_tu',
    'academic_unit_id' => 1,
    'academic_unit_type' => 'jurusan',
    'service_category' => 'Admin Keuangan',
    'unit_name' => 'Jurusan Teknik Informatika dan Komputer',
]);
require BASE_PATH . '/app/Views/components/sidebar-staff.php';
PHP, '.tmp_keuangan_sidebar_');
        $this->assertTrue(
            !str_contains($sidebarKeuangan['stdout'], '/staff/document-types')
            && !str_contains($sidebarKeuangan['stdout'], 'Jenis Dokumen'),
            'Sidebar Admin Keuangan tidak boleh menampilkan menu Jenis Dokumen.'
        );

        $sidebarJurusan = IsolatedPhpRunner::run(<<<'PHP'
\App\Helpers\Session::set('user_id', 911);
\App\Helpers\Session::set('user', [
    'id' => 911,
    'user_id' => 911,
    'role' => 'staff_tu',
    'academic_unit_id' => 1,
    'academic_unit_type' => 'jurusan',
    'service_category' => 'Admin Jurusan',
    'unit_name' => 'Jurusan Teknik Informatika dan Komputer',
]);
require BASE_PATH . '/app/Views/components/sidebar-staff.php';
PHP, '.tmp_jurusan_sidebar_');
        $this->assertTrue(
            str_contains($sidebarJurusan['stdout'], '/staff/document-types')
            && str_contains($sidebarJurusan['stdout'], 'Jenis Dokumen'),
            'Sidebar Admin Jurusan non-Keuangan harus tetap menampilkan menu Jenis Dokumen.'
        );

        // 2. Seluruh endpoint DocumentTypeController harus mengembalikan HTTP 403 untuk Admin Keuangan
        $endpoints = [
            'index' => '$c->index(new \Core\Request(), new \Core\Response());',
            'create' => '$c->create(new \Core\Request(), new \Core\Response());',
            'store' => '$_SERVER["REQUEST_METHOD"] = "POST"; $c->store(new \Core\Request(), new \Core\Response());',
            'edit' => '$c->edit(new \Core\Request(), new \Core\Response(), "1");',
            'update' => '$_SERVER["REQUEST_METHOD"] = "POST"; $c->update(new \Core\Request(), new \Core\Response(), "1");',
            'toggleStatus' => '$_SERVER["REQUEST_METHOD"] = "POST"; $c->toggleStatus(new \Core\Request(), new \Core\Response(), "1");',
            'destroy' => '$_SERVER["REQUEST_METHOD"] = "POST"; $c->destroy(new \Core\Request(), new \Core\Response(), "1");',
            'validateTemplateUpload' => '$_SERVER["REQUEST_METHOD"] = "POST"; $c->validateTemplateUpload(new \Core\Request(), new \Core\Response());',
        ];

        foreach ($endpoints as $name => $call) {
            $res = IsolatedPhpRunner::run(<<<PHP
\App\Helpers\Session::set('user_id', 912);
\App\Helpers\Session::set('user', [
    'id' => 912,
    'user_id' => 912,
    'role' => 'staff_tu',
    'academic_unit_id' => 1,
    'academic_unit_type' => 'jurusan',
    'service_category' => 'Admin Keuangan',
]);
register_shutdown_function(static function (): void {
    echo "\nHTTP_STATUS=" . http_response_code();
});
\$c = new \App\Controllers\Staff\DocumentTypeController();
{$call}
PHP, '.tmp_keuangan_403_' . $name . '_');

            $this->assertTrue(
                str_contains($res['stdout'], 'HTTP_STATUS=403'),
                "Endpoint DocumentTypeController::{$name} harus mengembalikan HTTP 403 untuk Admin Keuangan. Output: " . $res['stdout']
            );
        }

        // 3. Admin Jurusan non-Keuangan tetap dapat mengakses DocumentTypeController::index (HTTP 200)
        $resAllowed = IsolatedPhpRunner::run(<<<'PHP'
\App\Helpers\Session::set('user_id', 911);
\App\Helpers\Session::set('user', [
    'id' => 911,
    'user_id' => 911,
    'role' => 'staff_tu',
    'academic_unit_id' => 1,
    'academic_unit_type' => 'jurusan',
    'service_category' => 'Admin Jurusan',
]);
register_shutdown_function(static function (): void {
    $code = http_response_code();
    echo "\nHTTP_STATUS=" . ($code === false ? 200 : $code);
});
$c = new \App\Controllers\Staff\DocumentTypeController();
$c->index(new \Core\Request(), new \Core\Response());
PHP, '.tmp_jurusan_200_');
        $this->assertTrue(
            str_contains($resAllowed['stdout'], 'HTTP_STATUS=200')
            && str_contains($resAllowed['stdout'], 'Jenis Dokumen'),
            'Endpoint DocumentTypeController::index harus tetap dapat diakses oleh Admin Jurusan non-Keuangan.'
        );
    }

    public function testNoHardcodedAdminKeuanganFallbackInMahasiswaOrDosenViews(): void {
        $dirs = [
            BASE_PATH . '/app/Views/mahasiswa',
            BASE_PATH . '/app/Views/dosen',
        ];
        foreach ($dirs as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if (!$file->isFile()) {
                    continue;
                }
                $content = file_get_contents($file->getPathname());
                $this->assertTrue(
                    $content !== false && stripos($content, 'Admin Keuangan') === false,
                    'Tidak boleh ada sisa label hardcoded Admin Keuangan di ' . $file->getPathname()
                );
            }
        }
    }
}
