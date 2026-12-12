<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Dosen\ActionController;
use App\Helpers\Session;
use App\Models\Document;
use App\Models\DosenDashboard;
use App\Models\PermintaanDosen;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use ReflectionMethod;
use RuntimeException;

/**
 * Test Suite untuk Issue 08:
 * Portal Dosen — Tindakan ACC/TTD, Riwayat, Beranda & Minta Surat.
 */
class Issue08DosenPortalActionsHistoryDashboardMintaSuratTest {
    private PDO $db;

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
            'testAccQuickActionOpensConfirmModalDirectly',
            'testSingleAndMassSigningVerifyActiveSignatureSpecimen',
            'testRiwayatPaginationCoversPage4AndAllActivePages',
            'testRiwayatSupportsDosenSearchDynamicUnitAndTandaTanganMandiriLabel',
            'testDetailPageReflectsReviewScopeHidesActionBarWhenTerminalOrInactiveAndBadgesOnlyOwnStep',
            'testSekretarisJurusanRecognizedInStructuralRoleFilterAndMassJsUsesBaseUrl',
            'testAjaxForwardReturnsJsonForValidationErrorAndSuccess',
            'testBerandaDosenCoversAccAndFromStudentQueuesAndRemovesHardcodedFallbackName',
            'testMintaSuratCreateFormOptionalActivityDateValidationErrorsAndNoHardcodedFallbacks',
            'testMintaSuratIndexAndDetailRemoveDuplicateGearHardcodedFallbacksAndUnifyStepper',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    /**
     * 1. Tombol aksi cepat "Setujui" pada daftar /dosen/perlu-tindakan/acc membuka modal konfirmasi ACC (?modal=confirm),
     *    sedangkan /dosen/perlu-tindakan/tanda-tangan tetap menggunakan ?modal=signature-preview.
     */
    public function testAccQuickActionOpensConfirmModalDirectly(): void {
        $sampleGroups = [[
            'key'       => 'surat-pengantar',
            'name'      => 'Surat Pengantar',
            'documents' => [[
                'id'             => 777,
                'code'           => 'PGJ-2026-0777',
                'applicant'      => 'Mahasiswa Uji',
                'applicant_meta' => '4332301001 · TI-5A',
                'role'           => 'Kaprodi TI',
                'waiting_days'   => 2,
                'steps'          => [
                    ['label' => 'Diajukan', 'state' => 'done'],
                    ['label' => 'Kaprodi TI', 'state' => 'active'],
                ],
            ]],
        ]];

        $accHtml = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/perlu-tindakan/acc.php', [
            'groups'      => $sampleGroups,
            'roleOptions' => [],
            'defaultRole' => '',
            'user'        => ['name' => 'Dosen Uji', 'lecturer_position' => 'Kaprodi TI'],
        ]);

        $this->assertTrue(
            str_contains($accHtml, '/dosen/perlu-tindakan/acc/777?modal=confirm'),
            'Tombol aksi cepat Setujui di /dosen/perlu-tindakan/acc harus mengarah ke ?modal=confirm'
        );
        $this->assertFalse(
            str_contains($accHtml, '/dosen/perlu-tindakan/acc/777?modal=signature-preview'),
            'Tombol aksi cepat Setujui di /dosen/perlu-tindakan/acc tidak boleh mengarah ke ?modal=signature-preview'
        );

        $ttdHtml = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/perlu-tindakan/tanda-tangan.php', [
            'groups'      => $sampleGroups,
            'roleOptions' => [],
            'defaultRole' => '',
            'user'        => ['name' => 'Dosen Uji', 'lecturer_position' => 'Kaprodi TI'],
        ]);

        $this->assertTrue(
            str_contains($ttdHtml, '/dosen/perlu-tindakan/tanda-tangan/777?modal=signature-preview'),
            'Tombol aksi cepat Tanda Tangani di /dosen/perlu-tindakan/tanda-tangan harus tetap mengarah ke ?modal=signature-preview'
        );
    }

    /**
     * 2. Penandatanganan tunggal maupun massal oleh Dosen wajib memverifikasi bahwa spesimen
     *    gambar tanda tangan aktif tersedia sebelum menandatangani.
     */
    public function testSingleAndMassSigningVerifyActiveSignatureSpecimen(): void {
        $dosenRow = $this->db->query("
            SELECT u.id, u.email, l.name
            FROM users u
            JOIN lecturers l ON l.user_id = u.id
            WHERE u.role = 'dosen' AND u.is_active = 1
            ORDER BY u.id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($dosenRow), 'Harus ada dosen aktif pada basis data pengujian');
        $dosenId = (int) $dosenRow['id'];

        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $unitId = (int) $this->db->query("SELECT id FROM academic_units ORDER BY id ASC LIMIT 1")->fetchColumn();

        // Backup kredensial dosen asli
        $origCred = $this->db->prepare("SELECT signature_image, pin_hash FROM user_signature_credentials WHERE user_id = :uid LIMIT 1");
        $origCred->execute(['uid' => $dosenId]);
        $backupCred = $origCred->fetch(PDO::FETCH_ASSOC) ?: null;

        $createdDocId = 0;
        $origSession = $_SESSION ?? [];
        $origPost = $_POST;
        $origServer = $_SERVER;

        try {
            // Pasang PIN valid tetapi kosongkan signature_image (tidak ada spesimen aktif)
            $pinHash = password_hash('654321', PASSWORD_BCRYPT);
            $this->db->prepare("
                INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, updated_at)
                VALUES (:uid, NULL, :pin, NOW())
                ON CONFLICT (user_id) DO UPDATE SET signature_image = NULL, pin_hash = EXCLUDED.pin_hash, updated_at = NOW()
            ")->execute(['uid' => $dosenId, 'pin' => $pinHash]);

            $code = 'TST-ISS08-SIG-' . bin2hex(random_bytes(3));
            $insDoc = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, title, document_type_id, applicant_type, applicant_user_id,
                    applicant_academic_unit_id, created_by, route_type, status, current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, 'Dokumen Uji Spesimen Issue 08', :dtid, 'dosen', :uid,
                    :unit_id, :uid2, 'pejabat', 'waiting_signature', 1, 'storage/uploads/documents/dummy.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $insDoc->execute([
                'code'    => $code,
                'dtid'    => $docTypeId,
                'uid'     => $dosenId,
                'unit_id' => $unitId,
                'uid2'    => $dosenId,
            ]);
            $createdDocId = (int) $insDoc->fetchColumn();

            $this->db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
                ) VALUES (
                    :doc_id, 1, :uid, 'penandatangan', 'Ketua Jurusan', 'sign', 'pending', NOW()
                )
            ")->execute(['doc_id' => $createdDocId, 'uid' => $dosenId]);

            Session::set('user_id', $dosenId);
            Session::set('user', ['id' => $dosenId, 'role' => 'dosen', 'name' => $dosenRow['name']]);

            // Uji 1: Single sign tanpa spesimen aktif
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
            $_SERVER['HTTP_ACCEPT'] = 'application/json';
            $_POST = ['action' => 'sign', 'pin' => '654321'];

            $singleResp = $this->createCaptureResponse();
            $controller = new ActionController();
            $controller->submitDetailAction(new Request(), $singleResp, 'tanda-tangan', (string) $createdDocId);

            $this->assertEquals(422, $singleResp->capturedStatus, 'Single sign tanpa spesimen TTD harus ditolak dengan HTTP 422');
            $this->assertFalse((bool) ($singleResp->capturedJson['ok'] ?? true), 'Single sign tanpa spesimen TTD harus mengembalikan ok=false');
            $this->assertTrue(
                !empty($singleResp->capturedJson['signature_not_configured']),
                'Single sign tanpa spesimen TTD harus menyertakan flag signature_not_configured=true'
            );

            // Uji 2: Mass sign tanpa spesimen aktif
            $_POST = [
                'action'       => 'sign',
                'pin'          => '654321',
                'document_ids' => [$createdDocId],
            ];
            $massResp = $this->createCaptureResponse();
            $controller->submitMassAction(new Request(), $massResp);

            $this->assertEquals(422, $massResp->capturedStatus, 'Mass sign tanpa spesimen TTD harus ditolak dengan HTTP 422');
            $this->assertFalse((bool) ($massResp->capturedJson['ok'] ?? true), 'Mass sign tanpa spesimen TTD harus mengembalikan ok=false');
            $this->assertTrue(
                !empty($massResp->capturedJson['signature_not_configured']),
                'Mass sign tanpa spesimen TTD harus menyertakan flag signature_not_configured=true'
            );

            // Uji 3: Path spesimen rusak (file fisik tidak ada) juga harus ditolak sebelum sign
            $this->db->prepare("
                UPDATE user_signature_credentials SET signature_image = 'storage/uploads/signatures/does-not-exist-iss08.png' WHERE user_id = :uid
            ")->execute(['uid' => $dosenId]);

            $brokenMassResp = $this->createCaptureResponse();
            $controller->submitMassAction(new Request(), $brokenMassResp);
            $this->assertEquals(422, $brokenMassResp->capturedStatus, 'Mass sign dengan berkas spesimen hilang harus ditolak dengan HTTP 422');
            $this->assertFalse((bool) ($brokenMassResp->capturedJson['ok'] ?? true), 'Mass sign dengan berkas spesimen hilang harus ok=false');
        } finally {
            $_SESSION = $origSession;
            $_POST = $origPost;
            $_SERVER = $origServer;

            if ($createdDocId > 0) {
                $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id = :id")->execute(['id' => $createdDocId]);
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $createdDocId]);
            }

            if ($backupCred !== null) {
                $this->db->prepare("
                    UPDATE user_signature_credentials
                    SET signature_image = :sig, pin_hash = :pin
                    WHERE user_id = :uid
                ")->execute([
                    'sig' => $backupCred['signature_image'],
                    'pin' => $backupCred['pin_hash'],
                    'uid' => $dosenId,
                ]);
            } else {
                $this->db->prepare("DELETE FROM user_signature_credentials WHERE user_id = :uid")->execute(['uid' => $dosenId]);
            }
        }
    }

    /**
     * 3a. Halaman /dosen/riwayat menampilkan pagination dinamis lengkap (mencakup halaman 4 dan halaman aktif mana pun).
     */
    public function testRiwayatPaginationCoversPage4AndAllActivePages(): void {
        $dummyItems = [[
            'document_id'     => 1,
            'submission_code' => 'PGJ-2026-0001',
            'document_title'  => 'Surat Uji Paginasi',
            'requester_name'  => 'Budi',
            'requester_nim'   => '19800101',
            'prodi_name'      => 'Teknik Elektro',
            'semester_class'  => '-',
            'action_type'     => 'signed',
            'role_name'       => 'Tanda Tangan Mandiri',
            'letter_number'   => null,
            'document_status' => 'signed',
            'action_time'     => '2026-12-10 10:00:00',
        ]];

        $html4 = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/riwayat/index.php', [
            'items'      => $dummyItems,
            'total'      => 40,
            'page'       => 4,
            'perPage'    => 10,
            'totalPages' => 4,
            'search'     => '',
            'period'     => 'all',
            'user'       => ['name' => 'Dosen Uji'],
        ]);
        $this->assertTrue(
            str_contains($html4, 'page=4'),
            'Paginasi /dosen/riwayat saat totalPages=4 harus menampilkan tautan halaman 4'
        );

        $html8 = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/riwayat/index.php', [
            'items'      => $dummyItems,
            'total'      => 80,
            'page'       => 5,
            'perPage'    => 10,
            'totalPages' => 8,
            'search'     => '',
            'period'     => 'all',
            'user'       => ['name' => 'Dosen Uji'],
        ]);
        $this->assertTrue(
            str_contains($html8, 'page=4') && str_contains($html8, 'page=5') && str_contains($html8, 'page=6') && str_contains($html8, 'page=8'),
            'Paginasi /dosen/riwayat saat totalPages=8 dan page=5 harus menampilkan halaman aktif 5 beserta halaman sekitarnya'
        );
    }

    /**
     * 3b. /dosen/riwayat mendukung pencarian pemohon Dosen (nama/NIP), nama Unit Akademik dinamis
     *     (tanpa hardcode "Teknik Informatika"/"TI - "), dan label "Tanda Tangan Mandiri".
     */
    public function testRiwayatSupportsDosenSearchDynamicUnitAndTandaTanganMandiriLabel(): void {
        $dosenRow = $this->db->query("
            SELECT u.id, l.name, l.nip, l.academic_unit_id, au.name AS unit_name
            FROM users u
            JOIN lecturers l ON l.user_id = u.id
            LEFT JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.role = 'dosen' AND u.is_active = 1 AND l.nip IS NOT NULL AND l.nip != ''
            ORDER BY CASE WHEN au.name ILIKE '%Teknik Informatika%' THEN 1 ELSE 0 END, u.id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($dosenRow), 'Harus ada dosen aktif dengan NIP pada basis data');
        $dosenId = (int) $dosenRow['id'];
        $dosenName = (string) $dosenRow['name'];
        $dosenNip = (string) $dosenRow['nip'];

        $nonTiUnit = $this->db->query("
            SELECT id, name FROM academic_units
            WHERE name NOT ILIKE '%Teknik Informatika%'
            ORDER BY id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $unitId = $nonTiUnit ? (int) $nonTiUnit['id'] : (int) ($dosenRow['academic_unit_id'] ?? 1);
        $unitName = $nonTiUnit ? (string) $nonTiUnit['name'] : (string) ($dosenRow['unit_name'] ?? '');

        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $createdDocId = 0;

        try {
            $code = 'MND-ISS08-' . bin2hex(random_bytes(3));
            $ins = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, title, document_type_id, applicant_type, applicant_user_id,
                    applicant_academic_unit_id, created_by, route_type, status, current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, 'Dokumen Mandiri Uji Issue 08', :dtid, 'dosen', :uid,
                    :unit_id, :uid2, 'tanda_tangan_mandiri', 'signed', 1, 'storage/uploads/self_sign/dummy.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $ins->execute([
                'code'    => $code,
                'dtid'    => $docTypeId,
                'uid'     => $dosenId,
                'unit_id' => $unitId,
                'uid2'    => $dosenId,
            ]);
            $createdDocId = (int) $ins->fetchColumn();

            $this->db->prepare("
                INSERT INTO signatures (document_id, user_id, signature_type, signature_hash, signed_at)
                VALUES (:doc_id, :uid, 'self_sign', :hash, NOW())
            ")->execute([
                'doc_id' => $createdDocId,
                'uid'    => $dosenId,
                'hash'   => hash('sha256', $code),
            ]);

            $docModel = new Document();

            // Pencarian berdasarkan NIP dosen
            $byNip = $docModel->getAuditHistoryForLecturer($dosenId, $dosenNip, 'all', 1, 20);
            $matchedByNip = array_values(array_filter($byNip['items'], static fn(array $r): bool => (int) $r['document_id'] === $createdDocId));
            $this->assertTrue(count($matchedByNip) === 1, 'Pencarian /dosen/riwayat berdasarkan NIP dosen harus menemukan dokumen');

            // Pencarian berdasarkan Nama dosen
            $byName = $docModel->getAuditHistoryForLecturer($dosenId, $dosenName, 'all', 1, 20);
            $matchedByName = array_values(array_filter($byName['items'], static fn(array $r): bool => (int) $r['document_id'] === $createdDocId));
            $this->assertTrue(count($matchedByName) === 1, 'Pencarian /dosen/riwayat berdasarkan nama dosen harus menemukan dokumen');

            $row = $matchedByNip[0];
            $this->assertEquals('Tanda Tangan Mandiri', $row['role_name'], 'Dokumen mandiri di /dosen/riwayat harus berlabel "Tanda Tangan Mandiri"');
            if ($unitName !== '') {
                $this->assertEquals($unitName, $row['prodi_name'], 'Unit akademik di /dosen/riwayat harus dinamis sesuai unit dokumen');
            }
            $this->assertFalse(
                str_starts_with((string) ($row['semester_class'] ?? ''), 'TI - '),
                'Kolom semester_class di /dosen/riwayat tidak boleh me-hardcode awalan "TI - "'
            );
        } finally {
            if ($createdDocId > 0) {
                $this->db->prepare("DELETE FROM signatures WHERE document_id = :id")->execute(['id' => $createdDocId]);
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $createdDocId]);
            }
        }
    }

    /**
     * 4a. Halaman detail tindakan menampilkan review_scope sebenarnya, menyembunyikan bilah aksi
     *     saat dokumen terminal atau langkah tidak aktif, dan menempelkan badge "Anda" hanya pada langkah dosen login.
     */
    public function testDetailPageReflectsReviewScopeHidesActionBarWhenTerminalOrInactiveAndBadgesOnlyOwnStep(): void {
        $lecturers = $this->db->query("
            SELECT u.id, l.name
            FROM users u
            JOIN lecturers l ON l.user_id = u.id
            WHERE u.role = 'dosen' AND u.is_active = 1
            ORDER BY u.id ASC
            LIMIT 2
        ")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertTrue(count($lecturers) >= 2, 'Butuh minimal 2 dosen aktif untuk pengujian multi-langkah');

        $dosen1Id = (int) $lecturers[0]['id'];
        $dosen2Id = (int) $lecturers[1]['id'];
        $dosen1Name = (string) $lecturers[0]['name'];
        $dosen2Name = (string) $lecturers[1]['name'];

        $jurusanDocTypeId = (int) $this->db->query("
            SELECT id FROM document_types WHERE review_scope = 'jurusan' AND is_active = 1 ORDER BY id ASC LIMIT 1
        ")->fetchColumn();
        $createdTempDocTypeId = 0;
        if ($jurusanDocTypeId <= 0) {
            $insDt = $this->db->prepare("
                INSERT INTO document_types (code, name, category, review_scope, is_active, created_at)
                VALUES (:code, 'Uji Scope Jurusan Issue 08', 'Internal', 'jurusan', 1, NOW())
                RETURNING id
            ");
            $insDt->execute(['code' => 'ISS08-' . bin2hex(random_bytes(2))]);
            $jurusanDocTypeId = (int) $insDt->fetchColumn();
            $createdTempDocTypeId = $jurusanDocTypeId;
        }

        $unitId = (int) $this->db->query("SELECT id FROM academic_units ORDER BY id ASC LIMIT 1")->fetchColumn();
        $createdDocId = 0;

        try {
            $code = 'TST-ISS08-DTL-' . bin2hex(random_bytes(3));
            $insDoc = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, title, document_type_id, applicant_type, applicant_user_id,
                    applicant_academic_unit_id, created_by, route_type, status, current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, 'Dokumen Uji Detail Issue 08', :dtid, 'dosen', :uid,
                    :unit_id, :uid2, 'pejabat', 'in_verification', 1, 'storage/uploads/documents/dummy.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $insDoc->execute([
                'code'    => $code,
                'dtid'    => $jurusanDocTypeId,
                'uid'     => $dosen1Id,
                'unit_id' => $unitId,
                'uid2'    => $dosen1Id,
            ]);
            $createdDocId = (int) $insDoc->fetchColumn();

            $insStep = $this->db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
                ) VALUES (:doc_id, :ord, :uid, :rtype, :rlabel, :atype, 'pending', NOW())
            ");
            $insStep->execute([
                'doc_id' => $createdDocId, 'ord' => 1, 'uid' => $dosen1Id,
                'rtype'  => 'verifikator', 'rlabel' => 'Sekretaris Jurusan', 'atype' => 'verify',
            ]);
            $insStep->execute([
                'doc_id' => $createdDocId, 'ord' => 2, 'uid' => $dosen2Id,
                'rtype'  => 'penandatangan', 'rlabel' => 'Ketua Jurusan', 'atype' => 'sign',
            ]);

            $dashboardModel = new DosenDashboard();

            // Dosen 2 membuka detail saat masih di step 1 (langkah belum aktif bagi Dosen 2)
            $docForDosen2 = $dashboardModel->findDetailForUser('tanda_tangan', $createdDocId, $dosen2Id);
            $this->assertTrue($docForDosen2 !== null, 'findDetailForUser harus menemukan dokumen untuk Dosen 2');
            $this->assertEquals('jurusan', $docForDosen2['review_scope'] ?? null, 'findDetailForUser harus menyertakan review_scope aktual dari document_types');
            $this->assertFalse((bool) ($docForDosen2['can_take_action'] ?? true), 'can_take_action harus false saat langkah dosen belum aktif (step 2 vs current_step 1)');

            $htmlInactive = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/perlu-tindakan/detail.php', [
                'mode'              => 'tanda_tangan',
                'document'          => $docForDosen2,
                'user'              => ['id' => $dosen2Id, 'name' => $dosen2Name, 'pin_hash' => 'x', 'signature_image' => 'x'],
                'listUrl'           => '/dosen/perlu-tindakan/tanda-tangan',
                'fileUrl'           => '/dosen/perlu-tindakan/tanda-tangan/' . $createdDocId . '/pdf',
                'versions'          => [],
                'isPartiallySigned' => false,
            ]);

            $this->assertTrue(
                str_contains($htmlInactive, 'Admin Jurusan'),
                'Detail tindakan harus menampilkan "Admin Jurusan" untuk dokumen dengan review_scope=jurusan'
            );
            $this->assertFalse(
                str_contains($htmlInactive, '<footer class="dptd-actionbar">'),
                'Bilah aksi harus disembunyikan saat langkah dosen belum aktif'
            );
            $this->assertFalse(
                str_contains($htmlInactive, 'Spesimen tanda tangan Anda belum diatur.'),
                'Banner peringatan spesimen tidak boleh tampil saat langkah dosen belum aktif atau dokumen terminal'
            );
            // Badge "Anda" hanya boleh menempel di langkah Ketua Jurusan (milik Dosen 2), bukan di Sekretaris Jurusan (Dosen 1)
            $this->assertFalse(
                (bool) preg_match('/Sekretaris Jurusan<\/strong>\s*<span class="dptd-badge-you">Anda<\/span>/s', $htmlInactive),
                'Badge "Anda" tidak boleh menempel pada langkah aktif milik dosen lain'
            );
            $this->assertTrue(
                (bool) preg_match('/Ketua Jurusan<\/strong>\s*<span class="dptd-badge-you">Anda<\/span>/s', $htmlInactive),
                'Badge "Anda" harus menempel pada langkah milik dosen login'
            );

            // Sekarang ubah status dokumen menjadi terminal ('withdrawn') padahal step 1 tetap 'pending'
            $this->db->prepare("UPDATE documents SET status = 'withdrawn' WHERE id = :id")->execute(['id' => $createdDocId]);
            $docTerminal = $dashboardModel->findDetailForUser('acc', $createdDocId, $dosen1Id);
            $this->assertFalse((bool) ($docTerminal['can_take_action'] ?? true), 'can_take_action harus false pada dokumen terminal (withdrawn)');

            $htmlTerminal = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/perlu-tindakan/detail.php', [
                'mode'              => 'acc',
                'document'          => $docTerminal,
                'user'              => ['id' => $dosen1Id, 'name' => $dosen1Name, 'pin_hash' => 'x'],
                'listUrl'           => '/dosen/perlu-tindakan/acc',
                'fileUrl'           => '/dosen/perlu-tindakan/acc/' . $createdDocId . '/pdf',
                'versions'          => [],
                'isPartiallySigned' => false,
            ]);
            $this->assertFalse(
                str_contains($htmlTerminal, '<footer class="dptd-actionbar">'),
                'Bilah aksi harus disembunyikan pada dokumen terminal (withdrawn/rejected/signed)'
            );
        } finally {
            if ($createdDocId > 0) {
                $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id = :id")->execute(['id' => $createdDocId]);
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $createdDocId]);
            }
            if ($createdTempDocTypeId > 0) {
                $this->db->prepare("DELETE FROM document_types WHERE id = :id")->execute(['id' => $createdTempDocTypeId]);
            }
        }
    }

    /**
     * 4b. Sekretaris Jurusan dikenali sebagai kunci struktural 'sekjur' terpisah dari 'kajur',
     *     dan JS aksi massal menggunakan meta base-url dinamis serta pesan selesai akurat.
     */
    public function testSekretarisJurusanRecognizedInStructuralRoleFilterAndMassJsUsesBaseUrl(): void {
        $dashboardModel = new DosenDashboard();
        $resolved = $dashboardModel->resolveStructuralRoleForUser(0, [
            'lecturer_position'  => 'Sekretaris Jurusan',
            'academic_unit_code' => 'JTIK',
            'academic_unit_type' => 'jurusan',
        ]);
        $this->assertEquals('sekjur', $resolved['key'], 'Sekretaris Jurusan harus dikenali dengan key "sekjur"');
        $this->assertEquals('Sekjur JTIK', $resolved['label'], 'Label Sekretaris Jurusan harus "Sekjur JTIK"');

        $controller = new ActionController();
        $ref = new ReflectionMethod($controller, 'buildJabatanFilter');
        $ref->setAccessible(true);
        $filter = $ref->invoke(
            $controller,
            0,
            ['lecturer_position' => 'Sekretaris Jurusan', 'academic_unit_code' => 'JTIK', 'academic_unit_type' => 'jurusan'],
            [[
                'key'       => 'g1',
                'name'      => 'Surat',
                'documents' => [
                    ['role' => 'Sekretaris Jurusan'],
                    ['role' => 'Ketua Jurusan'],
                ],
            ]],
            false
        );

        $optionValues = array_column($filter['options'], 'value');
        $this->assertTrue(in_array('sekjur', $optionValues, true), 'Opsi filter jabatan harus menyertakan "sekjur"');
        $this->assertTrue(in_array('kajur', $optionValues, true), 'Opsi filter jabatan harus memisahkan "kajur" dari "sekjur"');
        $this->assertEquals('sekjur', $filter['defaultRole'], 'Default filter untuk Sekretaris Jurusan harus "sekjur"');

        $jsContent = (string) file_get_contents(BASE_PATH . '/public/js/dosen-perlu-tindakan.js');
        $this->assertTrue(
            str_contains($jsContent, "sekretaris jurusan") && str_contains($jsContent, "'sekjur'"),
            'dosen-perlu-tindakan.js harus mengenali Sekretaris Jurusan (sekjur) pada normalizeRoleKey'
        );
        $this->assertTrue(
            str_contains($jsContent, 'meta[name="base-url"]'),
            'dosen-perlu-tindakan.js harus membaca meta[name="base-url"] secara dinamis'
        );
        $this->assertFalse(
            str_contains($jsContent, "fetch('/dosen/perlu-tindakan/massal'"),
            'dosen-perlu-tindakan.js tidak boleh me-hardcode fetch(\'/dosen/perlu-tindakan/massal\') tanpa base-url'
        );
    }

    /**
     * 4c. Aksi forward (Pengalihan ke Staff TU) mengembalikan respons JSON saat dipanggil via AJAX.
     */
    public function testAjaxForwardReturnsJsonForValidationErrorAndSuccess(): void {
        $dosenRow = $this->db->query("
            SELECT u.id, l.name
            FROM users u
            JOIN lecturers l ON l.user_id = u.id
            WHERE u.role = 'dosen' AND u.is_active = 1
            ORDER BY u.id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($dosenRow), 'Harus ada dosen aktif');
        $dosenId = (int) $dosenRow['id'];

        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $unitId = (int) $this->db->query("SELECT id FROM academic_units ORDER BY id ASC LIMIT 1")->fetchColumn();

        $origSession = $_SESSION ?? [];
        $origPost = $_POST;
        $origServer = $_SERVER;

        $this->db->beginTransaction();
        try {
            $code = 'TST-ISS08-FWD-' . bin2hex(random_bytes(3));
            $insDoc = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, title, document_type_id, applicant_type, applicant_user_id,
                    applicant_academic_unit_id, created_by, route_type, status, current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, 'Dokumen Uji Forward AJAX Issue 08', :dtid, 'mahasiswa', :uid,
                    :unit_id, :uid2, 'langsung_dosen', 'waiting_signature', 1, 'storage/uploads/documents/dummy.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $insDoc->execute([
                'code'    => $code,
                'dtid'    => $docTypeId,
                'uid'     => $dosenId,
                'unit_id' => $unitId,
                'uid2'    => $dosenId,
            ]);
            $createdDocId = (int) $insDoc->fetchColumn();

            $this->db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
                ) VALUES (:doc_id, 1, :uid, 'penandatangan', 'Dosen', 'sign', 'pending', NOW())
            ")->execute(['doc_id' => $createdDocId, 'uid' => $dosenId]);

            Session::set('user_id', $dosenId);
            Session::set('user', ['id' => $dosenId, 'role' => 'dosen', 'name' => $dosenRow['name']]);

            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
            $_SERVER['HTTP_ACCEPT'] = 'application/json';

            $controller = new ActionController();

            // 1. Forward tanpa catatan -> HTTP 422 JSON
            $_POST = ['action' => 'forward', 'note' => ''];
            $errResp = $this->createCaptureResponse();
            $controller->submitDetailAction(new Request(), $errResp, 'dari-mahasiswa', (string) $createdDocId);
            $this->assertEquals(422, $errResp->capturedStatus, 'AJAX forward tanpa catatan harus mengembalikan HTTP 422');
            $this->assertFalse((bool) ($errResp->capturedJson['ok'] ?? true), 'AJAX forward tanpa catatan harus mengembalikan ok=false');

            // 2. Forward dengan catatan valid -> HTTP 200 JSON
            $_POST = ['action' => 'forward', 'note' => 'Memerlukan cap resmi jurusan'];
            $okResp = $this->createCaptureResponse();
            $controller->submitDetailAction(new Request(), $okResp, 'dari-mahasiswa', (string) $createdDocId);
            $this->assertEquals(200, $okResp->capturedStatus, 'AJAX forward valid harus mengembalikan HTTP 200');
            $this->assertTrue((bool) ($okResp->capturedJson['ok'] ?? false), 'AJAX forward valid harus mengembalikan ok=true');
            $this->assertTrue(!empty($okResp->capturedJson['redirect']), 'AJAX forward valid harus menyertakan URL redirect');
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $_SESSION = $origSession;
            $_POST = $origPost;
            $_SERVER = $origServer;
        }
    }

    /**
     * 5. Beranda Dosen mencakup antrean ACC & Dari Mahasiswa pada kartu aksi cepat & tautan dokumen terlama,
     *    serta tidak menggunakan nama fallback hardcoded "Aulia".
     */
    public function testBerandaDosenCoversAccAndFromStudentQueuesAndRemovesHardcodedFallbackName(): void {
        $htmlAcc = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/dashboard/index.php', [
            'user'       => ['name' => ''],
            'stats'      => ['signature' => 0, 'approval' => 3, 'students' => 2, 'completed' => 1],
            'olderCount' => 2,
            'documents'  => [[
                'id'              => 99,
                'submission_code' => 'PGJ-2026-0099',
                'title'           => 'Surat ACC Terlama',
                'applicant'       => 'Mahasiswa Uji',
                'role_label'      => 'Kaprodi TI',
                'action_label'    => 'ACC',
                'waiting_days'    => 4,
                'action_url'      => '/dosen/perlu-tindakan/acc/99',
            ]],
        ]);

        $this->assertFalse(str_contains($htmlAcc, 'Aulia'), 'Beranda Dosen tidak boleh me-hardcode fallback nama "Aulia"');
        $this->assertTrue(str_contains($htmlAcc, 'Selamat datang, Dosen'), 'Fallback nama Beranda Dosen harus netral ("Dosen")');
        $this->assertTrue(
            str_contains($htmlAcc, 'href="' . base_url('/dosen/perlu-tindakan/acc') . '"')
            && str_contains($htmlAcc, '<span class="dosen-quick-count">3</span>'),
            'Kartu aksi cepat pertama harus menjumlahkan antrean TTD + ACC (3) dan mengarah ke /dosen/perlu-tindakan/acc saat TTD=0 & ACC>0'
        );
        $this->assertTrue(
            str_contains($htmlAcc, 'href="' . base_url('/dosen/perlu-tindakan/acc/99') . '">Lihat dokumen terlama'),
            'Tautan "Lihat dokumen terlama" harus mengarah ke dokumen terlama aktual (bisa dari antrean ACC / Dari Mahasiswa)'
        );

        // Uji ketika hanya antrean Dari Mahasiswa yang terisi
        $htmlMhs = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/dashboard/index.php', [
            'user'       => ['name' => 'Dr. Siti'],
            'stats'      => ['signature' => 0, 'approval' => 0, 'students' => 4, 'completed' => 0],
            'olderCount' => 1,
            'documents'  => [[
                'id'              => 101,
                'submission_code' => 'PGJ-2026-0101',
                'title'           => 'Logbook Mahasiswa',
                'applicant'       => 'Mahasiswa Bimbingan',
                'role_label'      => 'Dosen',
                'action_label'    => 'Tanda tangan',
                'waiting_days'    => 5,
                'action_url'      => '/dosen/perlu-tindakan/dari-mahasiswa/101',
            ]],
        ]);
        $this->assertTrue(
            str_contains($htmlMhs, 'href="' . base_url('/dosen/perlu-tindakan/dari-mahasiswa/101') . '">Lihat dokumen terlama'),
            'Tautan "Lihat dokumen terlama" harus mengarah ke dokumen Dari Mahasiswa saat dokumen terlama berasal dari mahasiswa'
        );
        $this->assertTrue(
            str_contains($htmlMhs, 'href="' . base_url('/dosen/perlu-tindakan/dari-mahasiswa') . '">Lihat semua</a>'),
            'Tautan "Lihat semua" harus mengarah ke /dosen/perlu-tindakan/dari-mahasiswa saat hanya antrean mahasiswa yang terisi'
        );
    }

    /**
     * 6a. Form Minta Surat menjadikan activity_date opsional di HTML, menampilkan error validasi
     *     directed_to/signer_role, serta bebas dari tautan mati href="#" dan nama fallback hardcoded.
     */
    public function testMintaSuratCreateFormOptionalActivityDateValidationErrorsAndNoHardcodedFallbacks(): void {
        $html = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/minta-surat/create.php', [
            'user'          => ['id' => 1, 'name' => null],
            'documentTypes' => [['id' => 1, 'name' => 'Surat Tugas', 'category' => 'Internal']],
            'unitHandlers'  => [
                'jurusan'  => ['id' => 10, 'name' => 'Teknik Elektro', 'code' => 'TE'],
                'prodis'   => [['id' => 11, 'name' => 'Teknik Listrik', 'code' => 'TL']],
                'jurusans' => [[
                    'jurusan'    => ['id' => 10, 'name' => 'Teknik Elektro', 'code' => 'TE'],
                    'prodis'     => [['id' => 11, 'name' => 'Teknik Listrik', 'code' => 'TL']],
                    'is_primary' => true,
                ]],
            ],
            'oldInput' => [],
            'reapply'  => null,
        ]);

        // activity_date tidak boleh memiliki atribut required
        $this->assertTrue(
            (bool) preg_match('/<input\b[^>]*id="input-activity-date"[^>]*>/i', $html, $m)
            && !preg_match('/\brequired\b/i', $m[0]),
            'Input #input-activity-date pada form Minta Surat harus bersifat opsional (tanpa atribut required)'
        );
        $this->assertFalse(str_contains($html, 'Ir. Hendra Wijaya'), 'Form Minta Surat tidak boleh memuat nama fallback hardcoded Ir. Hendra Wijaya');
        $this->assertFalse(str_contains($html, 'Admin Prodi Teknik Informatika'), 'Form Minta Surat tidak boleh memuat fallback hardcoded Admin Prodi Teknik Informatika');
        $this->assertFalse(str_contains($html, 'href="#"'), 'Form Minta Surat tidak boleh memiliki tautan mati href="#"');
        $this->assertTrue(
            str_contains($html, "directed_to: { id: 'unit-handler-cards'")
            && str_contains($html, "signer_role: { id: 'select-signer-role'"),
            'showFieldErrors pada form Minta Surat harus menangani error validasi directed_to dan signer_role'
        );

        // Pastikan fallback kosong juga bebas dari hardcode JTIK / Teknik Informatika
        $emptyUnitHtml = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/minta-surat/create.php', [
            'user'          => ['id' => 1, 'name' => null],
            'documentTypes' => [['id' => 1, 'name' => 'Surat Tugas', 'category' => 'Internal']],
            'unitHandlers'  => ['jurusan' => null, 'prodis' => [], 'jurusans' => []],
            'oldInput'      => [],
            'reapply'       => null,
        ]);
        $this->assertFalse(str_contains($emptyUnitHtml, 'Teknik Informatika dan Komputer'), 'Form Minta Surat tanpa unit tidak boleh fallback ke Teknik Informatika dan Komputer');
        $this->assertFalse(str_contains($emptyUnitHtml, '(JTIK)'), 'Form Minta Surat tanpa unit tidak boleh fallback ke (JTIK)');
    }

    /**
     * 6b. Daftar & detail Tiket Permintaan Dosen menghapus tombol gear duplikat, menghapus fallback
     *     hardcoded ("Nadia Putri"), dan menyamakan status stepper antara halaman daftar dan detail.
     */
    public function testMintaSuratIndexAndDetailRemoveDuplicateGearHardcodedFallbacksAndUnifyStepper(): void {
        $indexHtml = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/minta-surat/index.php', [
            'user'     => ['id' => 1, 'name' => 'Dosen Uji'],
            'tab'      => 'selesai',
            'search'   => '',
            'counts'   => ['aktif' => 0, 'selesai' => 1, 'ditolak' => 0],
            'requests' => [[
                'id'                      => 55,
                'request_code'            => 'PMT-2026-0055',
                'title'                   => 'Surat Tugas Seminar',
                'status'                  => 'selesai',
                'document_type_category'  => 'Kegiatan',
                'directed_to'             => null,
                'created_at'              => '2026-12-01 09:00:00',
                'needed_by'               => '2026-12-10',
                'sent_at'                 => '2026-12-05 10:00:00',
                'document_number'         => '0055/TE/ST/2026',
                'signer_role'             => 'Kajur',
            ]],
        ]);

        $this->assertFalse(
            str_contains($indexHtml, 'title="Pengaturan Dokumen"'),
            'Daftar Minta Surat (tab Selesai) tidak boleh memiliki tombol gear duplikat "Pengaturan Dokumen"'
        );
        $this->assertFalse(
            str_contains($indexHtml, 'Admin Prodi Teknik Informatika'),
            'Daftar Minta Surat tidak boleh me-hardcode fallback "Admin Prodi Teknik Informatika"'
        );

        // Uji keseragaman stepper via PermintaanDosen::resolveStepperStates()
        $this->assertTrue(
            method_exists(PermintaanDosen::class, 'resolveStepperStates'),
            'PermintaanDosen harus menyediakan helper resolveStepperStates() yang dipakai bersama oleh daftar dan detail'
        );
        $baruStates = PermintaanDosen::resolveStepperStates('baru');
        $this->assertEquals(['completed', 'active', 'pending', 'pending'], $baruStates, 'Status baru harus [completed, active, pending, pending]');

        $diprosesStates = PermintaanDosen::resolveStepperStates('diproses');
        $this->assertEquals(['completed', 'completed', 'active', 'pending'], $diprosesStates, 'Status diproses harus [completed, completed, active, pending]');

        $menungguInfoStates = PermintaanDosen::resolveStepperStates('menunggu_info');
        $this->assertEquals(['completed', 'warning', 'pending', 'pending'], $menungguInfoStates, 'Status menunggu_info harus [completed, warning, pending, pending]');

        $selesaiStates = PermintaanDosen::resolveStepperStates('selesai');
        $this->assertEquals(['completed', 'completed', 'completed', 'completed'], $selesaiStates, 'Status selesai harus seluruhnya completed');

        $ditolakStates = PermintaanDosen::resolveStepperStates('dialihkan');
        $this->assertEquals(['completed', 'rejected', 'pending', 'pending'], $ditolakStates, 'Status dialihkan/ditolak harus [completed, rejected, pending, pending]');

        // Render detail untuk status 'baru' dan 'diproses' tanpa assigned_staff_name
        $detailBaru = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/minta-surat/detail.php', [
            'user'             => ['id' => 1, 'name' => 'Dosen Uji'],
            'relativeDaysText' => '3 hari lagi',
            'request'          => [
                'id'                  => 56,
                'request_code'        => 'PMT-2026-0056',
                'title'               => 'Surat Tugas Baru',
                'status'              => 'baru',
                'directed_to'         => null,
                'assigned_staff_name' => null,
                'created_at'          => '2026-12-10 08:00:00',
                'needed_by'           => '2026-12-15',
                'attachments'         => [],
            ],
        ]);
        $this->assertFalse(str_contains($detailBaru, 'Nadia Putri'), 'Detail Minta Surat tidak boleh me-hardcode fallback "Nadia Putri"');
        $this->assertFalse(str_contains($detailBaru, 'Admin Prodi Teknik Informatika'), 'Detail Minta Surat tidak boleh me-hardcode fallback "Admin Prodi Teknik Informatika"');
        $this->assertTrue(
            str_contains($detailBaru, 'data-step="1" data-state="completed"')
            && str_contains($detailBaru, 'data-step="2" data-state="active"'),
            'Stepper detail status "baru" harus menyamakan Step 1=completed dan Step 2=active seperti halaman daftar'
        );

        $detailDiproses = $this->renderPhpView(BASE_PATH . '/app/Views/dosen/minta-surat/detail.php', [
            'user'             => ['id' => 1, 'name' => 'Dosen Uji'],
            'relativeDaysText' => '2 hari lagi',
            'request'          => [
                'id'                  => 57,
                'request_code'        => 'PMT-2026-0057',
                'title'               => 'Surat Tugas Diproses',
                'status'              => 'diproses',
                'directed_to'         => 'Admin Jurusan Teknik Elektro',
                'assigned_staff_name' => null,
                'created_at'          => '2026-12-10 08:00:00',
                'needed_by'           => '2026-12-15',
                'attachments'         => [],
            ],
        ]);
        $this->assertTrue(
            str_contains($detailDiproses, 'data-step="1" data-state="completed"')
            && str_contains($detailDiproses, 'data-step="2" data-state="completed"')
            && str_contains($detailDiproses, 'data-step="3" data-state="active"'),
            'Stepper detail status "diproses" harus menyamakan Step 1=completed, Step 2=completed, Step 3=active seperti halaman daftar'
        );
    }

    private function createCaptureResponse(): Response {
        return new class extends Response {
            public int $capturedStatus = 200;
            public ?array $capturedJson = null;
            public ?string $capturedRedirect = null;

            public function json(array $data, ?int $code = null): void {
                $this->capturedStatus = $code ?? $this->getStatusCode();
                $this->capturedJson = $data;
            }

            public function redirect(string $url): void {
                $this->capturedStatus = 302;
                $this->capturedRedirect = $url;
            }
        };
    }

    private function renderPhpView(string $path, array $vars = []): string {
        extract($vars, EXTR_SKIP);
        ob_start();
        include $path;
        return (string) ob_get_clean();
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException('Assertion failed: ' . $message);
        }
    }

    private function assertFalse(bool $condition, string $message): void {
        if ($condition) {
            throw new RuntimeException('Assertion failed: ' . $message);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException("Assertion failed: {$message} (Expected: " . var_export($expected, true) . ', Got: ' . var_export($actual, true) . ')');
        }
    }
}
