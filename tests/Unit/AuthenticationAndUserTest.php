<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Models\AcademicUnit;
use App\Models\DocumentType;
use App\Models\LecturerAffiliation;
use Core\Database;
use Core\Router;
use PDO;
use RuntimeException;

class AuthenticationAndUserTest {
    private PDO $db;
    private User $userModel;
    private array $cleanupUserIds = [];
    private array $cleanupUnitIds = [];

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
            'testRoleSpecificDirectoryRoutesAndFilters',
            'testAtomicUserCRUD',
            'testPermanentAcademicUnitDeletion',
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
        $this->cleanupUnitIds = [];
    }

    private function tearDown(): void {
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            if (!empty($this->cleanupUserIds)) {
                $inClause = implode(',', array_map('intval', $this->cleanupUserIds));
                $this->db->exec("DELETE FROM letter_numbers WHERE document_id IN (SELECT id FROM documents WHERE created_by IN ({$inClause}) OR applicant_user_id IN ({$inClause}))");
                $this->db->exec("DELETE FROM signatures WHERE document_id IN (SELECT id FROM documents WHERE created_by IN ({$inClause}) OR applicant_user_id IN ({$inClause}))");
                $this->db->exec("DELETE FROM document_versions WHERE document_id IN (SELECT id FROM documents WHERE created_by IN ({$inClause}) OR applicant_user_id IN ({$inClause}))");
                $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN (SELECT id FROM documents WHERE created_by IN ({$inClause}) OR applicant_user_id IN ({$inClause}))");
                $this->db->exec("DELETE FROM documents WHERE created_by IN ({$inClause}) OR applicant_user_id IN ({$inClause})");
                $this->db->exec("DELETE FROM document_templates WHERE uploaded_by IN ({$inClause})");
                $this->db->exec("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN (SELECT id FROM permintaan_dosen WHERE requester_id IN ({$inClause}) OR assigned_staff_id IN ({$inClause}))");
                $this->db->exec("DELETE FROM permintaan_dosen WHERE requester_id IN ({$inClause}) OR assigned_staff_id IN ({$inClause})");
                $this->db->exec("DELETE FROM students WHERE user_id IN ({$inClause})");
                $this->db->exec("DELETE FROM lecturers WHERE user_id IN ({$inClause})");
                $this->db->exec("DELETE FROM staff WHERE user_id IN ({$inClause})");
                $this->db->exec("DELETE FROM admins WHERE user_id IN ({$inClause})");
                $this->db->exec("DELETE FROM user_signature_credentials WHERE user_id IN ({$inClause})");
                $this->db->exec("DELETE FROM users WHERE id IN ({$inClause})");
                $this->cleanupUserIds = [];
            }
            foreach (array_reverse($this->cleanupUnitIds) as $unitId) {
                $stmt = $this->db->prepare('DELETE FROM academic_units WHERE id = :id');
                $stmt->execute(['id' => $unitId]);
            }
            $this->cleanupUnitIds = [];
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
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

        $adminResetPassword = $routes['POST']['/admin/pengguna/{id}/reset-password'] ?? null;
        $this->assertTrue($adminResetPassword !== null, "Rute POST reset-password harus terdaftar");
        $this->assertTrue(in_array('role:master_admin', $adminResetPassword['middleware'] ?? [], true), "Rute reset-password harus diproteksi role:master_admin");
        $this->assertTrue(in_array('csrf', $adminResetPassword['middleware'] ?? [], true), "Rute reset-password harus diproteksi CSRF");
        $jurusanDelete = $routes['POST']['/admin/jurusan/{id}/delete'] ?? null;
        $this->assertTrue($jurusanDelete !== null, 'Rute hapus Jurusan harus terdaftar');
        $this->assertTrue(in_array('csrf', $jurusanDelete['middleware'] ?? [], true), 'Rute hapus Jurusan harus diproteksi CSRF');

        foreach ([
            '/admin/pengguna/mahasiswa',
            '/admin/pengguna/mahasiswa/{jurusanId}',
            '/admin/pengguna/mahasiswa/{jurusanId}/{prodiId}',
            '/admin/pengguna/dosen',
            '/admin/pengguna/dosen/{jurusanId}',
            '/admin/pengguna/staff',
            '/admin/pengguna/staff/{jurusanId}',
        ] as $path) {
            $userPage = $routes['GET'][$path] ?? null;
            $this->assertTrue($userPage !== null, "Rute GET {$path} harus terdaftar");
            $this->assertTrue(in_array('role:master_admin', $userPage['middleware'] ?? [], true), "Rute {$path} harus diproteksi role:master_admin");
        }
        $this->assertFalse(isset($routes['GET']['/admin/pengguna/admin-prodi']), "Kategori Staff TU lama tidak boleh menjadi rute halaman terpisah");

        $controller = new \App\Controllers\Admin\AdminController();
        $returnToMethod = new \ReflectionMethod($controller, 'penggunaReturnTo');
        $returnToMethod->setAccessible(true);
        $this->assertEquals(
            '/admin/pengguna/mahasiswa/501/5011?page=2&search=Rina',
            $returnToMethod->invoke($controller, '/admin/pengguna/mahasiswa/501/5011?search=Rina&page=2&ignored=value'),
            'Return path valid mempertahankan konteks yang diizinkan'
        );
        $this->assertEquals(
            '/admin/pengguna/mahasiswa',
            $returnToMethod->invoke($controller, 'https://evil.example/admin/pengguna/dosen'),
            'Return path eksternal harus ditolak'
        );
        $this->assertEquals(
            '/admin/pengguna/staff/501?prodi_id=5011&search=admin',
            $returnToMethod->invoke($controller, '/admin/pengguna/staff/501?prodi_id=5011&search=admin'),
            'Return path detail Staff mempertahankan filter Jurusan yang diizinkan'
        );

        // Cek rute dosen: pengaturan tanda tangan harus menggunakan role:dosen murni
        $dosenSettings = $routes['GET']['/dosen/pengaturan/tanda-tangan'] ?? null;
        $this->assertTrue($dosenSettings !== null, "Rute GET /dosen/pengaturan/tanda-tangan harus terdaftar");
        $this->assertTrue(in_array('role:dosen', $dosenSettings['middleware'] ?? [], true), "Rute dosen harus menggunakan role:dosen murni");
        $this->assertFalse(in_array('role:dosen,verifikator,penandatangan', $dosenSettings['middleware'] ?? [], true), "Rute dosen tidak boleh memuat peran legacy");
    }

    /**
     * Verify the new role-page filters remain scoped to their profile type.
     */
    public function testRoleSpecificDirectoryRoutesAndFilters(): void {
        $student = $this->db->query("
            SELECT s.academic_unit_id, s.class_name, au.parent_id
            FROM users u
            JOIN students s ON s.user_id = u.id
            JOIN academic_units au ON au.id = s.academic_unit_id
            WHERE u.email = 'mahasiswa@politeknik.ac.id'
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($student !== false, "Profil mahasiswa seed harus tersedia untuk filter direktori");

        $students = $this->userModel->getMahasiswaList(
            (int) $student['parent_id'],
            null,
            'semua',
            null,
            null,
            (string) $student['class_name']
        );
        $this->assertTrue($students !== [], "Filter kelas harus mengembalikan mahasiswa pada kelas seed");
        foreach ($students as $row) {
            $this->assertEquals((string) $student['class_name'], (string) $row['class_name'], "Filter kelas tidak boleh mencampur kelas lain");
        }
        $noStudents = $this->userModel->getMahasiswaList(
            (int) $student['parent_id'],
            null,
            'semua',
            null,
            null,
            '__kelas_tidak_ada__'
        );
        $this->assertEquals([], $noStudents, "Kelas yang tidak cocok harus menghasilkan daftar kosong");

        $staff = $this->userModel->getAllUsersWithProfiles('staff_tu', null, 'semua', null, 'Admin Prodi');
        $this->assertTrue($staff !== [], "Filter kategori layanan harus menemukan Staff TU seed");
        foreach ($staff as $row) {
            $this->assertEquals('staff_tu', $row['role'], "Halaman Staff TU hanya boleh memuat role staff_tu");
            $this->assertEquals('Admin Prodi', $row['service_category'], "Filter kategori harus exact-match");
        }

        $dosen = $this->userModel->getAllUsersWithProfiles('dosen');
        foreach ($dosen as $row) {
            $this->assertEquals('dosen', $row['role'], "Halaman Dosen tidak boleh memuat role legacy");
        }
    }

    /**
     * 6. Uji CRUD user atomik (Task 4)
     */
    public function testAtomicUserCRUD(): void {
        $check501 = $this->db->query("SELECT id FROM academic_units WHERE id = 501")->fetchColumn();
        if (!$check501) {
            $this->db->exec("INSERT INTO academic_units (id, name, code, type, is_active) VALUES (501, 'Jurusan Teknik Kimia', 'JTK', 'jurusan', 1)");
            $this->cleanupUnitIds[] = 501;
        }
        $check5011 = $this->db->query("SELECT id FROM academic_units WHERE id = 5011")->fetchColumn();
        if (!$check5011) {
            $this->db->exec("INSERT INTO academic_units (id, name, code, type, parent_id, degree_level, is_active) VALUES (5011, 'D4 Teknologi Kimia Industri', 'TK01', 'prodi', 501, 'D4', 1)");
            $this->cleanupUnitIds[] = 5011;
        }

        // 1. Create Mahasiswa dengan profil lengkap
        $mhsEmail = 'crud_mhs_' . bin2hex(random_bytes(4)) . '@test.com';
        $mhsData = [
            'email' => $mhsEmail,
            'name' => 'CRUD Mahasiswa',
            'role' => 'mahasiswa',
            'nim_nip' => 'NIM-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => 5011,
            'semester' => 5,
            'class_name' => 'TK01 CCIT 5B',
            'collaboration_path' => 'CCIT',
            'entry_year' => 2024,
            'phone' => '08123456789',
            'password' => 'secret123'
        ];
        $mhsUserId = $this->userModel->createUserWithProfile($mhsData);
        $this->cleanupUserIds[] = $mhsUserId;
        $this->assertTrue($mhsUserId > 0, "Create user mahasiswa harus berhasil");

        $mhsProfile = $this->userModel->findProfile($mhsUserId);
        $this->assertEquals('CRUD Mahasiswa', $mhsProfile['name']);
        $this->assertEquals(2024, (int)($mhsProfile['entry_year'] ?? 0), "Entry year harus tersimpan");
        $this->assertEquals(5, (int)($mhsProfile['semester'] ?? 0));
        $this->assertEquals('TK01 CCIT 5B', $mhsProfile['class_name']);
        $this->assertEquals($mhsData['nim_nip'], $mhsProfile['nim_nip']);

        $this->assertCreateRejected(array_merge($mhsData, [
            'email' => 'invalid_semester_' . bin2hex(random_bytes(4)) . '@test.com',
            'nim_nip' => 'NIM-' . bin2hex(random_bytes(4)),
            'semester' => 9,
            'class_name' => 'TK01 CCIT 9A',
        ]), 'semester');
        $this->assertCreateRejected(array_merge($mhsData, [
            'email' => 'mismatched_class_' . bin2hex(random_bytes(4)) . '@test.com',
            'nim_nip' => 'NIM-' . bin2hex(random_bytes(4)),
            'semester' => 2,
            'class_name' => 'TK01 CCIT 3C',
        ]), 'class_name');
        $this->assertCreateRejected(array_merge($mhsData, [
            'email' => 'invalid_class_letter_' . bin2hex(random_bytes(4)) . '@test.com',
            'nim_nip' => 'NIM-' . bin2hex(random_bytes(4)),
            'semester' => 5,
            'class_name' => 'TK01 CCIT 5D',
        ]), 'class_name');
        $this->assertCreateRejected(array_merge($mhsData, [
            'email' => 'invalid_collaboration_' . bin2hex(random_bytes(4)) . '@test.com',
            'nim_nip' => 'NIM-' . bin2hex(random_bytes(4)),
            'collaboration_path' => 'INVALID',
            'class_name' => 'TK01 INVALID 5A',
        ]), 'collaboration_path');

        // 2. Create Dosen dengan NIDN
        $dsnEmail = 'crud_dsn_' . bin2hex(random_bytes(4)) . '@test.com';
        $nidnValue = 'NIDN-' . bin2hex(random_bytes(4));
        $nipValue = 'NIP-' . bin2hex(random_bytes(4));
        $dsnData = [
            'email' => $dsnEmail,
            'name' => 'CRUD Dosen',
            'role' => 'dosen',
            'nim_nip' => $nipValue,
            'nidn' => $nidnValue,
            'academic_unit_id' => 501,
            'position' => 'Ketua Jurusan',
            'phone' => '08223456789'
        ];
        $dsnUserId = $this->userModel->createUserWithProfile($dsnData);
        $this->cleanupUserIds[] = $dsnUserId;
        $this->assertTrue($dsnUserId > 0, "Create user dosen harus berhasil");

        $dsnProfile = $this->userModel->findProfile($dsnUserId);
        $this->assertEquals($nidnValue, $dsnProfile['nidn'] ?? '', "NIDN harus tersimpan");
        $this->assertEquals($nipValue, $dsnProfile['nim_nip']);
        $this->assertEquals('Ketua Jurusan', $dsnProfile['position']);

        $unitModel = new AcademicUnit();
        $testJurusanId = (int) $unitModel->createJurusan([
            'name' => 'Afiliasi Test ' . bin2hex(random_bytes(3)),
            'code' => 'AT' . strtoupper(bin2hex(random_bytes(4))),
        ]);
        $this->cleanupUnitIds[] = $testJurusanId;
        $testProdiId = (int) $unitModel->createProdi([
            'name' => 'Prodi Afiliasi Test',
            'code' => 'PAT' . strtoupper(bin2hex(random_bytes(3))),
            'parent_id' => $testJurusanId,
        ]);
        $this->cleanupUnitIds[] = $testProdiId;

        $affiliatedLecturerId = $this->userModel->createUserWithProfile([
            'email' => 'affiliated_lecturer_' . bin2hex(random_bytes(4)) . '@test.com',
            'name' => 'Dosen Afiliasi Test',
            'role' => 'dosen',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => 501,
            'position' => 'Dosen Pengajar',
            'affiliation_unit_ids' => [$testJurusanId],
        ]);
        $this->cleanupUserIds[] = $affiliatedLecturerId;
        $affiliationRows = $this->db->prepare("
            SELECT la.academic_unit_id, la.is_primary
            FROM lecturer_affiliations la
            JOIN lecturers l ON l.id = la.lecturer_id
            WHERE l.user_id = :user_id
            ORDER BY la.is_primary DESC
        ");
        $affiliationRows->execute(['user_id' => $affiliatedLecturerId]);
        $affiliations = $affiliationRows->fetchAll(PDO::FETCH_ASSOC);
        $this->assertEquals(2, count($affiliations), 'Homebase dan unit mengajar tambahan harus tersimpan sebagai afiliasi.');
        $this->assertEquals(1, (int) $affiliations[0]['is_primary'], 'Homebase harus menjadi afiliasi utama.');
        $this->assertEquals($testJurusanId, (int) $affiliations[1]['academic_unit_id'], 'Afiliasi tambahan harus tersimpan sebagai Jurusan.');
        $signerIds = array_map(
            static fn (array $row): int => (int) ($row['id'] ?? 0),
            (new DocumentType())->getAllSigners()
        );
        $this->assertTrue(in_array($affiliatedLecturerId, $signerIds, true), 'Dosen baru harus tersedia sebagai dosen tujuan untuk pengajuan Lainnya.');
        $lecturerProfileId = (int) $this->db->query("SELECT id FROM lecturers WHERE user_id = " . $affiliatedLecturerId)->fetchColumn();
        $legacyProdiAffiliationRejected = false;
        try {
            (new LecturerAffiliation())->syncAffiliations($lecturerProfileId, [5011, $testProdiId], 5011);
        } catch (\InvalidArgumentException $e) {
            $legacyProdiAffiliationRejected = true;
        }
        $this->assertTrue($legacyProdiAffiliationRejected, 'Endpoint pemetaan lama juga harus menolak afiliasi tambahan berupa Prodi.');
        $crossJurusanLecturers = $this->userModel->getAllUsersWithProfiles('dosen', $testJurusanId);
        $this->assertTrue(
            in_array($affiliatedLecturerId, array_map(static fn (array $row): int => (int) $row['id'], $crossJurusanLecturers), true),
            'Dosen yang berafiliasi ke Prodi harus muncul pada direktori Jurusan tersebut.'
        );
        $jurusanCards = $unitModel->getActiveJurusanWithLecturerCount();
        $testJurusanCard = array_values(array_filter(
            $jurusanCards,
            static fn (array $row): bool => (int) $row['id'] === $testJurusanId
        ));
        $this->assertEquals(1, (int) ($testJurusanCard[0]['lecturer_count'] ?? 0), 'Kartu Jurusan harus menghitung dosen yang mengajar melalui afiliasi.');
        $this->assertCreateRejected([
            'email' => 'invalid_prodi_affiliation_' . bin2hex(random_bytes(4)) . '@test.com',
            'name' => 'Invalid Prodi Affiliation',
            'role' => 'dosen',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => 501,
            'position' => 'Dosen Pengajar',
            'affiliation_unit_ids' => [$testProdiId],
        ], 'affiliation_unit_ids');
        $this->assertTrue($this->userModel->updateUserWithProfile($affiliatedLecturerId, [
            'academic_unit_id' => 501,
            'position' => 'Dosen Pengajar',
            'affiliation_unit_ids_present' => 1,
        ]), 'Afiliasi dosen harus dapat diperbarui tanpa pilihan unit tambahan.');
        $affiliationCount = $this->db->prepare("
            SELECT COUNT(*)
            FROM lecturer_affiliations la
            JOIN lecturers l ON l.id = la.lecturer_id
            WHERE l.user_id = :user_id
        ");
        $affiliationCount->execute(['user_id' => $affiliatedLecturerId]);
        $this->assertEquals(1, (int) $affiliationCount->fetchColumn(), 'Menghapus semua afiliasi tambahan harus mempertahankan homebase utama.');
        $this->assertTrue($unitModel->deleteJurusanPermanently($testJurusanId) !== null, 'Jurusan dan Prodi turunannya harus dapat dihapus permanen.');
        $this->assertEquals(null, $unitModel->find($testJurusanId), 'Jurusan yang dihapus harus tidak lagi tersimpan.');
        $this->assertEquals(null, $unitModel->find($testProdiId), 'Prodi turunan harus ikut terhapus permanen.');
        $this->assertTrue($this->userModel->find($affiliatedLecturerId) !== null, 'Akun Dosen yang hanya ber-homebase di luar unit tetap dipertahankan setelah afiliasi dihapus.');

        $roleAvailability = [];
        foreach ((new AcademicUnit())->getActiveUnitsWithLecturerRoleStatus() as $unit) {
            $roleAvailability[(int) $unit['id']] = $unit;
        }

        $this->assertEquals(1, (int) $roleAvailability[501]['has_kajur']);
        $this->assertEquals(1, (int) $roleAvailability[2]['has_kaprodi']);

        $this->assertCreateRejected([
            'email' => 'duplicate_kajur_' . bin2hex(random_bytes(4)) . '@test.com',
            'name' => 'Duplicate Ketua Jurusan',
            'role' => 'dosen',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => 501,
            'position' => 'Ketua Jurusan',
        ], 'position');
        $this->assertCreateRejected([
            'email' => 'duplicate_kaprodi_' . bin2hex(random_bytes(4)) . '@test.com',
            'name' => 'Duplicate Kaprodi',
            'role' => 'dosen',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => 1,
            'position_prodi_id' => 2,
            'position' => 'Kaprodi',
        ], 'position_prodi_id');
        $this->assertCreateRejected([
            'email' => 'invalid_dosen_position_' . bin2hex(random_bytes(4)) . '@test.com',
            'name' => 'Invalid Lecturer Position',
            'role' => 'dosen',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => 501,
            'position' => 'Ketua Program Studi',
        ], 'position');

        // 3. Create Staff TU and Master Admin with their role profiles
        $unitModelForCrud = new AcademicUnit();
        $staffAssignmentUnits = $unitModelForCrud->getAvailableStaffAssignmentUnits();
        $availableJurusanId = 0;
        $availableProdiId = 0;
        $availableFinanceJurusanId = 0;
        foreach ($staffAssignmentUnits as $assignmentUnit) {
            if ($assignmentUnit['type'] === 'jurusan'
                && (int) ($assignmentUnit['available_admin_jurusan'] ?? 0) === 1
                && $availableJurusanId === 0) {
                $availableJurusanId = (int) $assignmentUnit['id'];
            }
            if ($assignmentUnit['type'] === 'jurusan'
                && (int) ($assignmentUnit['available_admin_keuangan'] ?? 0) === 1
                && $availableFinanceJurusanId === 0) {
                $availableFinanceJurusanId = (int) $assignmentUnit['id'];
            }
            if ($assignmentUnit['type'] === 'prodi'
                && (int) ($assignmentUnit['available_admin_prodi'] ?? 0) === 1
                && $availableProdiId === 0) {
                $availableProdiId = (int) $assignmentUnit['id'];
            }
        }
        if ($availableJurusanId === 0 || $availableProdiId === 0 || $availableFinanceJurusanId === 0) {
            $tmpSuffix = strtoupper(bin2hex(random_bytes(2)));
            $tmpJurId = $unitModelForCrud->createJurusan([
                'name' => 'Jurusan Uji Slot ' . $tmpSuffix,
                'code' => 'JUS' . $tmpSuffix,
            ]);
            $this->cleanupUnitIds[] = $tmpJurId;
            $tmpProdiId = $unitModelForCrud->createProdi([
                'parent_id' => $tmpJurId,
                'name' => 'Prodi Uji Slot ' . $tmpSuffix,
                'code' => 'PUS' . $tmpSuffix,
                'jenjang' => 'D4',
            ]);
            $this->cleanupUnitIds[] = $tmpProdiId;
            if ($availableJurusanId === 0) {
                $availableJurusanId = $tmpJurId;
            }
            if ($availableFinanceJurusanId === 0) {
                $availableFinanceJurusanId = $tmpJurId;
            }
            if ($availableProdiId === 0) {
                $availableProdiId = $tmpProdiId;
            }
        }
        $this->assertTrue($availableJurusanId > 0, 'Setidaknya ada satu Jurusan tanpa Admin Jurusan.');
        $this->assertTrue($availableProdiId > 0, 'Setidaknya ada satu Prodi tanpa Admin Prodi.');
        $this->assertTrue($availableFinanceJurusanId > 0, 'Setidaknya ada satu Jurusan tanpa Admin Keuangan.');

        $staffEmail = 'crud_staff_' . bin2hex(random_bytes(4)) . '@test.com';
        $staffNip = 'NIP-' . bin2hex(random_bytes(4));
        $staffUserId = $this->userModel->createUserWithProfile([
            'email' => $staffEmail,
            'name' => 'CRUD Staff TU',
            'role' => 'staff_tu',
            'nim_nip' => $staffNip,
            'academic_unit_id' => $availableJurusanId,
            'service_category' => 'Admin Jurusan',
            'phone' => '08333456789',
        ]);
        $this->cleanupUserIds[] = $staffUserId;
        $staffProfile = $this->userModel->findProfile($staffUserId);
        $this->assertEquals('Admin Jurusan', $staffProfile['service_category']);
        $this->assertEquals($staffNip, $staffProfile['nim_nip']);
        $this->assertCreateRejected([
            'email' => 'duplicate_jurusan_admin_' . bin2hex(random_bytes(4)) . '@test.com',
            'name' => 'Duplicate Admin Jurusan',
            'role' => 'staff_tu',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => $availableJurusanId,
            'service_category' => 'Admin Jurusan',
        ], 'academic_unit_id');

        $financeUserId = $this->userModel->createUserWithProfile([
            'email' => 'crud_finance_' . bin2hex(random_bytes(4)) . '@test.com',
            'name' => 'CRUD Admin Keuangan',
            'role' => 'staff_tu',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => $availableFinanceJurusanId,
            'service_category' => 'Admin Keuangan',
        ]);
        $this->cleanupUserIds[] = $financeUserId;
        $this->assertCreateRejected([
            'email' => 'duplicate_finance_' . bin2hex(random_bytes(4)) . '@test.com',
            'name' => 'Duplicate Admin Keuangan',
            'role' => 'staff_tu',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => $availableFinanceJurusanId,
            'service_category' => 'Admin Keuangan',
        ], 'academic_unit_id');

        $prodiStaffId = $this->userModel->createUserWithProfile([
            'email' => 'crud_prodi_staff_' . bin2hex(random_bytes(4)) . '@test.com',
            'name' => 'CRUD Admin Prodi',
            'role' => 'staff_tu',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => $availableProdiId,
            'service_category' => 'Admin Prodi',
        ]);
        $this->cleanupUserIds[] = $prodiStaffId;
        $this->assertCreateRejected([
            'email' => 'duplicate_prodi_admin_' . bin2hex(random_bytes(4)) . '@test.com',
            'name' => 'Duplicate Admin Prodi',
            'role' => 'staff_tu',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
            'academic_unit_id' => $availableProdiId,
            'service_category' => 'Admin Prodi',
        ], 'academic_unit_id');

        try {
            $this->userModel->updateUserWithProfile($staffUserId, [
                'service_category' => 'Admin Keuangan',
                'academic_unit_id' => $availableFinanceJurusanId,
            ]);
            $this->assertTrue(false, 'Update tidak boleh mengisi slot Admin Keuangan yang sudah terisi.');
        } catch (\App\Models\UserProfileValidationException $e) {
            $this->assertTrue(isset($e->errors()['academic_unit_id']), 'Konflik slot Admin Keuangan harus menjadi error unit.');
        }

        $adminEmail = 'crud_admin_' . bin2hex(random_bytes(4)) . '@test.com';
        $adminNip = 'NIP-' . bin2hex(random_bytes(4));
        $adminUserId = $this->userModel->createUserWithProfile([
            'email' => $adminEmail,
            'name' => 'CRUD Master Admin',
            'role' => 'master_admin',
            'nim_nip' => $adminNip,
        ]);
        $this->cleanupUserIds[] = $adminUserId;
        $adminProfile = $this->userModel->findProfile($adminUserId);
        $this->assertEquals('CRUD Master Admin', $adminProfile['name']);
        $this->assertEquals($adminNip, $adminProfile['nim_nip']);
        $updatedAdminNip = 'NIP-UPDATED-' . bin2hex(random_bytes(4));
        $this->assertTrue($this->userModel->updateUserWithProfile($adminUserId, ['nim_nip' => $updatedAdminNip]));
        $this->assertEquals($updatedAdminNip, $this->userModel->findProfile($adminUserId)['nim_nip']);

        $updatedLecturerNidn = 'NIDN-UPDATED-' . bin2hex(random_bytes(4));
        $this->assertTrue($this->userModel->updateUserWithProfile($dsnUserId, [
            'nidn' => $updatedLecturerNidn,
            'academic_unit_id' => 501,
            'position_prodi_id' => 5011,
            'position' => 'Kaprodi',
        ]));
        $dsnProfile = $this->userModel->findProfile($dsnUserId);
        $this->assertEquals($updatedLecturerNidn, $dsnProfile['nidn']);
        $this->assertEquals('Kaprodi', $dsnProfile['position']);
        $this->assertEquals(501, (int) $dsnProfile['academic_unit_id']);
        $dsnData['nidn'] = $updatedLecturerNidn;

        // 4. Role-specific update and reset password
        $updatedEmail = 'crud_updated_' . bin2hex(random_bytes(4)) . '@test.com';
        $updatedNim = 'NIM-UPDATED-' . bin2hex(random_bytes(4));
        $this->assertTrue($this->userModel->updateUserWithProfile($mhsUserId, [
            'email' => $updatedEmail,
            'name' => 'CRUD Mahasiswa Updated',
            'nim_nip' => $updatedNim,
            'academic_unit_id' => 5011,
            'semester' => 6,
            'class_name' => 'TK01 CCIT 6A',
            'collaboration_path' => 'CCIT',
            'entry_year' => 2025,
            'phone' => '08111111111',
        ]));
        $updatedProfile = $this->userModel->findProfile($mhsUserId);
        $this->assertEquals('CRUD Mahasiswa Updated', $updatedProfile['name']);
        $this->assertEquals(2025, (int)$updatedProfile['entry_year']);
        $this->assertEquals(6, (int)$updatedProfile['semester']);
        $this->assertEquals('TK01 CCIT 6A', $updatedProfile['class_name']);
        $this->assertEquals($updatedEmail, $updatedProfile['email']);

        try {
            $this->userModel->updateUserWithProfile($mhsUserId, [
                'semester' => 2,
                'class_name' => 'TK01 CCIT 3B',
                'collaboration_path' => 'CCIT',
            ]);
            throw new RuntimeException('Kelas yang tidak sesuai dengan semester harus ditolak saat update');
        } catch (\App\Models\UserProfileValidationException $e) {
            $this->assertTrue(isset($e->errors()['class_name']), 'Kelas tidak sesuai harus dilaporkan sebagai error saat update.');
        }

        $resetResult = $this->userModel->resetPassword($mhsUserId, 'newpassword');
        $this->assertTrue($resetResult, "Reset password harus berhasil");

        $mhsCheck = $this->userModel->find($mhsUserId);
        $this->assertTrue(password_verify('newpassword', $mhsCheck['password']), "Password baru harus valid");

        // 5. Duplicate email, NIM, NIP, and NIDN must be rejected.
        $this->assertCreateRejected(array_merge($mhsData, ['email' => $updatedEmail]), 'email', $mhsUserId);
        $this->assertCreateRejected(array_merge($mhsData, [
            'email' => 'dup_nim_' . bin2hex(random_bytes(4)) . '@test.com',
            'nim_nip' => $updatedNim,
        ]), 'nim_nip');
        $this->assertCreateRejected(array_merge($dsnData, [
            'email' => 'dup_nip_' . bin2hex(random_bytes(4)) . '@test.com',
        ]), 'nim_nip');
        $this->assertCreateRejected(array_merge($dsnData, [
            'email' => 'dup_nidn_' . bin2hex(random_bytes(4)) . '@test.com',
            'nim_nip' => 'NIP-' . bin2hex(random_bytes(4)),
        ]), 'nidn');
        $this->assertCreateRejected(array_merge($mhsData, [
            'email' => 'legacy_role_' . bin2hex(random_bytes(4)) . '@test.com',
            'role' => 'verifikator',
        ]), 'role');

        try {
            $this->userModel->updateUserWithProfile($mhsUserId, ['email' => $dsnEmail]);
            throw new RuntimeException("Update dengan email duplikat harus ditolak");
        } catch (\App\Models\UserProfileValidationException $e) {
            $this->assertTrue(isset($e->errors()['email']), "Email duplikat saat update harus menjadi error field");
        }

        // An FK failure after the user insert must roll back the user row as well.
        $failedEmail = 'crud_rollback_' . bin2hex(random_bytes(4)) . '@test.com';
        try {
            $this->userModel->createUserWithProfile(array_merge($mhsData, [
                'email' => $failedEmail,
                'nim_nip' => 'NIM-' . bin2hex(random_bytes(4)),
                'academic_unit_id' => 99999999,
            ]));
            throw new RuntimeException("Profil dengan unit yang tidak ada harus ditolak");
        } catch (\App\Models\UserProfileValidationException $e) {
            $this->assertTrue(isset($e->errors()['academic_unit_id']), "Kesalahan FK harus ditampilkan sebagai error unit");
            $this->assertFalse($this->userModel->findByEmail($failedEmail) !== null, "User orphan harus di-rollback");
        }

        // User with document history cannot be deleted by the controller.
        $this->assertTrue($this->userModel->hasActivity(1), "User seed 1 memiliki riwayat dokumen");
    }

    private function assertCreateRejected(array $data, string $field, ?int $existingUserId = null): void {
        try {
            $this->userModel->createUserWithProfile($data);
        } catch (\App\Models\UserProfileValidationException $e) {
            $this->assertTrue(isset($e->errors()[$field]), "Duplikasi {$field} harus dilaporkan sebagai error field");
            $user = $this->userModel->findByEmail($data['email']);
            if ($existingUserId !== null) {
                $this->assertEquals($existingUserId, (int) ($user['id'] ?? 0), "Email harus tetap menunjuk ke akun lama");
            } else {
                $this->assertFalse($user !== null, "Akun gagal tidak boleh tersimpan");
            }
            return;
        }

        throw new RuntimeException("Duplikasi {$field} seharusnya ditolak");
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
    public function testPermanentAcademicUnitDeletion(): void {
        $unitModel = new AcademicUnit();
        $suffix = strtoupper(bin2hex(random_bytes(5)));
        $jurusanId = (int) $unitModel->createJurusan([
            'name' => 'Hapus Permanen ' . $suffix,
            'code' => 'HP' . $suffix,
        ]);
        $this->cleanupUnitIds[] = $jurusanId;
        $prodiId = (int) $unitModel->createProdi([
            'name' => 'Prodi Hapus ' . $suffix,
            'code' => 'PH' . $suffix,
            'parent_id' => $jurusanId,
        ]);
        $this->cleanupUnitIds[] = $prodiId;
        $siblingProdiId = (int) $unitModel->createProdi([
            'name' => 'Prodi Tetap ' . $suffix,
            'code' => 'PT' . $suffix,
            'parent_id' => $jurusanId,
        ]);
        $this->cleanupUnitIds[] = $siblingProdiId;

        $studentId = $this->userModel->createUserWithProfile([
            'email' => 'delete_student_' . strtolower($suffix) . '@test.com',
            'name' => 'Mahasiswa Hapus ' . $suffix,
            'role' => 'mahasiswa',
            'nim_nip' => 'NIM-' . $suffix,
            'academic_unit_id' => $prodiId,
        ]);
        $this->cleanupUserIds[] = $studentId;
        $siblingStudentId = $this->userModel->createUserWithProfile([
            'email' => 'keep_student_' . strtolower($suffix) . '@test.com',
            'name' => 'Mahasiswa Tetap ' . $suffix,
            'role' => 'mahasiswa',
            'nim_nip' => 'NIMK-' . $suffix,
            'academic_unit_id' => $siblingProdiId,
        ]);
        $this->cleanupUserIds[] = $siblingStudentId;
        $staffId = $this->userModel->createUserWithProfile([
            'email' => 'delete_staff_' . strtolower($suffix) . '@test.com',
            'name' => 'Staff Hapus ' . $suffix,
            'role' => 'staff_tu',
            'nim_nip' => 'NIPST-' . $suffix,
            'academic_unit_id' => $prodiId,
            'service_category' => 'Admin Prodi',
        ]);
        $this->cleanupUserIds[] = $staffId;
        $lecturerId = $this->userModel->createUserWithProfile([
            'email' => 'delete_lecturer_' . strtolower($suffix) . '@test.com',
            'name' => 'Dosen Hapus ' . $suffix,
            'role' => 'dosen',
            'nim_nip' => 'NIPDS-' . $suffix,
            'academic_unit_id' => $jurusanId,
            'position' => 'Dosen Pengajar',
        ]);
        $this->cleanupUserIds[] = $lecturerId;
        $this->db->prepare('UPDATE academic_units SET admin_user_id = :user_id WHERE id = :unit_id')
            ->execute(['user_id' => $staffId, 'unit_id' => $prodiId]);

        $typeStmt = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, description, is_active)
            VALUES (:name, :code, 'pejabat', 'prodi', :unit_id, 'Permanent delete test.', 1)
            RETURNING id
        ");
        $typeStmt->execute([
            'name' => 'Jenis Hapus ' . $suffix,
            'code' => 'DEL-' . $suffix,
            'unit_id' => $prodiId,
        ]);
        $prodiTypeId = (int) $typeStmt->fetchColumn();
        $typeStmt->execute([
            'name' => 'Jenis Jurusan ' . $suffix,
            'code' => 'DELJ-' . $suffix,
            'unit_id' => $jurusanId,
        ]);
        $jurusanTypeId = (int) $typeStmt->fetchColumn();

        $templateStmt = $this->db->prepare("
            INSERT INTO document_templates
                (document_type_id, academic_unit_id, name, file_path, uploaded_by, is_active)
            VALUES (:type_id, :unit_id, :name, :path, :uploader, 1)
            RETURNING id
        ");
        $templateStmt->execute([
            'type_id' => $prodiTypeId,
            'unit_id' => $prodiId,
            'name' => 'Template Hapus ' . $suffix,
            'path' => 'storage/templates/delete-' . strtolower($suffix) . '.docx',
            'uploader' => $staffId,
        ]);
        $prodiTemplateId = (int) $templateStmt->fetchColumn();
        $templateStmt->execute([
            'type_id' => $jurusanTypeId,
            'unit_id' => $jurusanId,
            'name' => 'Template Jurusan Hapus ' . $suffix,
            'path' => 'storage/templates/delete-jurusan-' . strtolower($suffix) . '.docx',
            'uploader' => $staffId,
        ]);
        $jurusanTemplateId = (int) $templateStmt->fetchColumn();

        $documentStmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, document_type_id, created_by, applicant_type,
                applicant_user_id, applicant_academic_unit_id, route_type, status, current_step
            ) VALUES (:code, :title, :type_id, :creator, 'mahasiswa', :applicant, :unit_id, 'pejabat', 'signed', 1)
            RETURNING id
        ");
        $documentStmt->execute([
            'code' => 'DEL-' . $suffix,
            'title' => 'Dokumen Hapus Prodi ' . $suffix,
            'type_id' => $prodiTypeId,
            'creator' => $studentId,
            'applicant' => $studentId,
            'unit_id' => $prodiId,
        ]);
        $prodiDocumentId = (int) $documentStmt->fetchColumn();
        $documentStmt->execute([
            'code' => 'DELJ-' . $suffix,
            'title' => 'Dokumen Hapus Jurusan ' . $suffix,
            'type_id' => $jurusanTypeId,
            'creator' => $siblingStudentId,
            'applicant' => $siblingStudentId,
            'unit_id' => $siblingProdiId,
        ]);
        $jurusanDocumentId = (int) $documentStmt->fetchColumn();

        $stepStmt = $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_label, status)
            VALUES (:document_id, 1, :approver, 'Kaprodi', 'approved')
            RETURNING id
        ");
        $stepStmt->execute(['document_id' => $prodiDocumentId, 'approver' => $lecturerId]);
        $stepId = (int) $stepStmt->fetchColumn();
        $this->db->prepare("
            INSERT INTO signatures (document_id, user_id, document_approval_step_id, signature_type)
            VALUES (:document_id, :user_id, :step_id, 'digital')
        ")->execute(['document_id' => $prodiDocumentId, 'user_id' => $lecturerId, 'step_id' => $stepId]);
        $this->db->prepare("
            INSERT INTO letter_numbers
                (document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by)
            VALUES (:document_id, :unit_id, :number, 9991, 2026, :user_id)
        ")->execute([
            'document_id' => $prodiDocumentId,
            'unit_id' => $prodiId,
            'number' => 'DEL/' . $suffix,
            'user_id' => $staffId,
        ]);

        $requestStmt = $this->db->prepare("
            INSERT INTO permintaan_dosen
                (request_code, title, document_type_id, requester_id, assigned_staff_id, purpose)
            VALUES (:code, :title, :type_id, :requester, :staff, 'Permanent delete test.')
            RETURNING id
        ");
        $requestStmt->execute([
            'code' => 'DEL-' . $suffix,
            'title' => 'Permintaan Hapus ' . $suffix,
            'type_id' => $prodiTypeId,
            'requester' => $lecturerId,
            'staff' => $staffId,
        ]);
        $requestId = (int) $requestStmt->fetchColumn();
        $this->db->prepare("
            INSERT INTO lampiran_permintaan_dosen (request_id, file_name, file_path, file_size)
            VALUES (:request_id, 'fixture.docx', :path, 100)
        ")->execute([
            'request_id' => $requestId,
            'path' => 'uploads/permintaan_dosen/delete-' . strtolower($suffix) . '.docx',
        ]);

        $deletedProdi = (new AcademicUnit())->deleteProdiPermanently($prodiId);
        $this->assertTrue($deletedProdi !== null, 'Penghapusan permanen Prodi harus berhasil.');
        $this->assertEquals(1, (int) $deletedProdi['units'], 'Penghapusan Prodi hanya menghapus satu unit.');
        $this->assertEquals(1, (int) $deletedProdi['students'], 'Jumlah mahasiswa Prodi terhapus harus dilaporkan.');
        $this->assertEquals(null, $unitModel->find($prodiId), 'Prodi yang dihapus tidak lagi ada.');
        $this->assertTrue($unitModel->find($jurusanId) !== null, 'Jurusan induk tetap ada saat Prodi dihapus.');
        $this->assertTrue($unitModel->find($siblingProdiId) !== null, 'Prodi saudara tetap ada saat Prodi dihapus.');
        foreach ([$studentId, $staffId] as $deletedUserId) {
            $this->assertEquals(null, $this->userModel->find($deletedUserId), 'Akun yang terkait Prodi ikut terhapus.');
        }
        $this->assertTrue($this->userModel->find($lecturerId) !== null, 'Dosen dengan homebase Jurusan tetap ada saat Prodi dihapus.');
        $this->assertTrue($this->userModel->find($siblingStudentId) !== null, 'Mahasiswa di Prodi saudara tetap ada.');
        $this->assertEquals(0, (int) $this->scalar('SELECT COUNT(*) FROM documents WHERE id = :id', ['id' => $prodiDocumentId]), 'Dokumen terkait Prodi ikut terhapus.');
        $this->assertEquals(0, (int) $this->scalar('SELECT COUNT(*) FROM document_templates WHERE id = :id', ['id' => $prodiTemplateId]), 'Template terkait Prodi ikut terhapus.');
        $this->assertEquals(0, (int) $this->scalar('SELECT COUNT(*) FROM document_types WHERE id = :id', ['id' => $prodiTypeId]), 'Jenis dokumen terkait Prodi ikut terhapus.');
        $this->assertEquals(0, (int) $this->scalar('SELECT COUNT(*) FROM letter_numbers WHERE document_id = :id', ['id' => $prodiDocumentId]), 'Nomor surat terkait Prodi ikut terhapus.');
        $this->assertEquals(0, (int) $this->scalar('SELECT COUNT(*) FROM permintaan_dosen WHERE id = :id', ['id' => $requestId]), 'Permintaan dan lampirannya terkait Prodi ikut terhapus.');
        $this->assertTrue($unitModel->find($jurusanId) !== null && $unitModel->find($siblingProdiId) !== null, 'Penghapusan Prodi tidak menghapus Jurusan atau Prodi lainnya.');

        $deletedJurusan = (new AcademicUnit())->deleteJurusanPermanently($jurusanId);
        $this->assertTrue($deletedJurusan !== null, 'Penghapusan permanen Jurusan harus berhasil.');
        $this->assertEquals(2, (int) $deletedJurusan['units'], 'Penghapusan Jurusan mencakup Jurusan dan Prodi yang tersisa.');
        $this->assertEquals(1, (int) $deletedJurusan['students'], 'Mahasiswa di seluruh Prodi Jurusan ikut terhapus.');
        $this->assertEquals(null, $unitModel->find($jurusanId), 'Jurusan yang dihapus tidak lagi ada.');
        $this->assertEquals(null, $unitModel->find($siblingProdiId), 'Prodi tersisa ikut terhapus bersama Jurusan.');
        $this->assertEquals(null, $this->userModel->find($siblingStudentId), 'Mahasiswa Prodi turunan ikut terhapus bersama Jurusan.');
        $this->assertEquals(null, $this->userModel->find($lecturerId), 'Dosen Jurusan ikut terhapus bersama Jurusan.');
        $this->assertEquals(0, (int) $this->scalar('SELECT COUNT(*) FROM documents WHERE id = :id', ['id' => $jurusanDocumentId]), 'Dokumen terkait Jurusan ikut terhapus.');
        $this->assertEquals(0, (int) $this->scalar('SELECT COUNT(*) FROM document_templates WHERE id = :id', ['id' => $jurusanTemplateId]), 'Template terkait Jurusan ikut terhapus.');
        $this->assertEquals(0, (int) $this->scalar('SELECT COUNT(*) FROM document_types WHERE id = :id', ['id' => $jurusanTypeId]), 'Jenis dokumen terkait Jurusan ikut terhapus.');
    }

    private function scalar(string $sql, array $params = []): mixed {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

}
