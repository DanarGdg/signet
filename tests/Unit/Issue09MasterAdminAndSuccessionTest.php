<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Admin\AdminController;
use App\Helpers\AuditLog as AuditLogHelper;
use App\Models\AcademicUnit;
use App\Models\User;
use App\Models\UserProfileValidationException;
use Core\Database;
use PDO;
use PDOException;
use ReflectionMethod;
use RuntimeException;
use Tests\Support\TestDbCleanup;

/**
 * Issue 09: Portal Master Admin & Suksesi Jabatan Struktural (PL/pgSQL).
 */
class Issue09MasterAdminAndSuccessionTest {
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
        $methods = [
            'testAdminLogAuditUnitFilterPaginationBeyond100AndCanonicalRoles',
            'testDeleteJurusanPreservesCrossJurusanAffiliatedLecturerAndDocuments',
            'testStructuralPositionSuccessionViaEditDosenAndPlpgsqlProcedure',
            'testStaffAdminUserIdSyncKeuanganFilterAndDosenOrdering',
            'testCrudValidationPostgresErrorsPasswordLengthInactiveLinkModalOverflowAndDeadRoutes',
        ];

        $results = [];
        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    private function assert(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function testAdminLogAuditUnitFilterPaginationBeyond100AndCanonicalRoles(): void {
        $jurusan = $this->db->query("SELECT id, name FROM academic_units WHERE type = 'jurusan' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assert($jurusan !== false, 'Harus ada minimal satu jurusan aktif di database.');
        $jurusanId = (int) $jurusan['id'];

        $prodiStmt = $this->db->prepare("SELECT id FROM academic_units WHERE type = 'prodi' AND parent_id = :jid AND is_active = 1 ORDER BY id ASC LIMIT 1");
        $prodiStmt->execute(['jid' => $jurusanId]);
        $prodiId = (int) ($prodiStmt->fetchColumn() ?: 0);

        $tag = 'ISSUE09_AUDIT_' . bin2hex(random_bytes(4));
        $insertedIds = [];

        try {
            // Insert 105 rows: 103 on jurusanId + 2 on child prodiId (if available)
            $stmt = $this->db->prepare("
                INSERT INTO audit_logs (action, description, academic_unit_id, ip_address, created_at)
                VALUES (:action, :desc, :unit_id, '127.0.0.1', NOW())
                RETURNING id
            ");
            for ($i = 1; $i <= 105; $i++) {
                $targetUnit = ($prodiId > 0 && $i > 103) ? $prodiId : $jurusanId;
                $stmt->execute([
                    'action'  => $tag,
                    'desc'    => "Row {$i} for {$tag}",
                    'unit_id' => $targetUnit,
                ]);
                $insertedIds[] = (int) $stmt->fetchColumn();
            }

            // 1. AuditLog::getLogs with unitId must not fail on duplicate :unit_id PDO param
            $logs = AuditLogHelper::getLogs($tag, $jurusanId, null, $tag, null, null);
            $this->assert(count($logs) > 0, 'AuditLog::getLogs dengan filter jurusan_id tidak boleh mengembalikan kosong.');

            // 2. Database-level pagination must see all 105 rows beyond the 100-row limit
            $this->assert(
                method_exists(AuditLogHelper::class, 'getLogsPaginated'),
                'AuditLog::getLogsPaginated() harus tersedia untuk pagination penuh di luar batas 100 baris.'
            );
            $page1 = AuditLogHelper::getLogsPaginated($tag, $jurusanId, null, $tag, null, null, 1, 15);
            $this->assert((int) ($page1['total'] ?? 0) === 105, 'Total pagination harus 105 baris, dapat: ' . (int) ($page1['total'] ?? 0));
            $this->assert((int) ($page1['pages'] ?? 0) === 7, 'Jumlah halaman harus 7 (ceil(105/15)), dapat: ' . (int) ($page1['pages'] ?? 0));
            $this->assert(count($page1['items'] ?? []) === 15, 'Halaman 1 harus berisi 15 baris.');

            $page7 = AuditLogHelper::getLogsPaginated($tag, $jurusanId, null, $tag, null, null, 7, 15);
            $this->assert(count($page7['items'] ?? []) === 15, 'Halaman 7 harus berisi 15 baris.');

            // 3. View log-audit.php role filter dropdown must only contain canonical ADR-0001 roles
            $viewContent = (string) file_get_contents(BASE_PATH . '/app/Views/admin/log-audit.php');
            $this->assert(
                !str_contains($viewContent, "'verifikator'") && !str_contains($viewContent, "'penandatangan'"),
                'Dropdown filter peran pada log-audit.php tidak boleh memuat peran usang verifikator/penandatangan.'
            );
        } finally {
            if ($insertedIds !== []) {
                TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($insertedIds): void {
                    $in = implode(',', array_map('intval', $insertedIds));
                    $pdo->exec("DELETE FROM audit_logs WHERE id IN ({$in})");
                });
            }
        }
    }

    public function testDeleteJurusanPreservesCrossJurusanAffiliatedLecturerAndDocuments(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $unitModel = new AcademicUnit();
        $userModel = new User();

        $jurusanAId = (int) $unitModel->createJurusan([
            'name' => "Jurusan Keep {$suffix}",
            'code' => "JK{$suffix}",
        ]);
        $jurusanBId = (int) $unitModel->createJurusan([
            'name' => "Jurusan Del {$suffix}",
            'code' => "JD{$suffix}",
        ]);

        $lecturerAUserId = 0;
        $lecturerBUserId = 0;
        $docAId = 0;

        try {
            $lecturerAUserId = $userModel->createUserWithProfile([
                'role'                 => 'dosen',
                'name'                 => "Dosen Lintas {$suffix}",
                'email'                => strtolower("dosen.lintas.{$suffix}@pnj.ac.id"),
                'nim_nip'              => "19900101{$suffix}01",
                'academic_unit_id'     => $jurusanAId,
                'affiliation_unit_ids' => [$jurusanAId, $jurusanBId],
                'position'             => 'Dosen Pengajar',
            ]);
            $lecturerBUserId = $userModel->createUserWithProfile([
                'role'                 => 'dosen',
                'name'                 => "Dosen Homebase B {$suffix}",
                'email'                => strtolower("dosen.homeb.{$suffix}@pnj.ac.id"),
                'nim_nip'              => "19900101{$suffix}02",
                'academic_unit_id'     => $jurusanBId,
                'affiliation_unit_ids' => [$jurusanBId],
                'position'             => 'Dosen Pengajar',
            ]);

            $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
            $docStmt = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, title, subject, document_type_id, created_by,
                    applicant_type, applicant_user_id, applicant_academic_unit_id,
                    route_type, status, current_step
                ) VALUES (
                    :code, :title, :subject, :dtid, :cby,
                    'dosen', :auid, :unit_id,
                    'pejabat', 'draft', 1
                )
                RETURNING id
            ");
            $docStmt->execute([
                'code'    => "I09-DOC-{$suffix}",
                'title'   => "Dokumen Dosen Lintas {$suffix}",
                'subject' => 'Uji preservasi ADR-0017',
                'dtid'    => $docTypeId,
                'cby'     => $lecturerAUserId,
                'auid'    => $lecturerAUserId,
                'unit_id' => $jurusanAId,
            ]);
            $docAId = (int) $docStmt->fetchColumn();

            $deleted = $unitModel->deleteJurusanPermanently($jurusanBId);
            $this->assert($deleted !== null, 'deleteJurusanPermanently harus berhasil menghapus Jurusan B.');

            // Homebase lecturer B must be deleted
            $existsB = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE id = {$lecturerBUserId}")->fetchColumn();
            $this->assert($existsB === 0, 'Dosen ber-homebase di Jurusan B harus ikut terhapus.');

            // Cross-jurusan lecturer A and their document MUST survive!
            $existsA = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE id = {$lecturerAUserId}")->fetchColumn();
            $this->assert($existsA === 1, 'Dosen dari Jurusan A yang hanya berafiliasi sekunder di Jurusan B TIDAK boleh terhapus.');

            $existsDocA = (int) $this->db->query("SELECT COUNT(*) FROM documents WHERE id = {$docAId}")->fetchColumn();
            $this->assert($existsDocA === 1, 'Dokumen milik Dosen Jurusan A TIDAK boleh ikut terhapus saat Jurusan B dihapus.');

            $remainingAffB = (int) $this->db->query("SELECT COUNT(*) FROM lecturer_affiliations WHERE academic_unit_id = {$jurusanBId}")->fetchColumn();
            $this->assert($remainingAffB === 0, 'Baris afiliasi sekunder ke Jurusan B harus sudah bersih.');
        } finally {
            TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($docAId, $lecturerAUserId, $lecturerBUserId, $jurusanAId, $jurusanBId): void {
                if ($docAId > 0) {
                    $pdo->exec("DELETE FROM audit_logs WHERE document_id = {$docAId}");
                    $pdo->exec("DELETE FROM documents WHERE id = {$docAId}");
                }
                foreach ([$lecturerAUserId, $lecturerBUserId] as $uid) {
                    if ($uid > 0) {
                        $pdo->exec("DELETE FROM audit_logs WHERE user_id = {$uid}");
                        $pdo->exec("DELETE FROM lecturer_affiliations WHERE lecturer_id IN (SELECT id FROM lecturers WHERE user_id = {$uid})");
                        $pdo->exec("DELETE FROM lecturers WHERE user_id = {$uid}");
                        $pdo->exec("DELETE FROM users WHERE id = {$uid}");
                    }
                }
                foreach ([$jurusanBId, $jurusanAId] as $jid) {
                    if ($jid > 0) {
                        $pdo->exec("DELETE FROM audit_logs WHERE academic_unit_id = {$jid}");
                        $pdo->exec("DELETE FROM positions WHERE academic_unit_id = {$jid}");
                        $pdo->exec("DELETE FROM academic_units WHERE id = {$jid}");
                    }
                }
            });
        }
    }

    public function testStructuralPositionSuccessionViaEditDosenAndPlpgsqlProcedure(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $unitModel = new AcademicUnit();
        $userModel = new User();

        $jurusanId = (int) $unitModel->createJurusan([
            'name' => "Jurusan Suksesi {$suffix}",
            'code' => "JS{$suffix}",
        ]);
        $prodiId = (int) $unitModel->createProdi([
            'name'         => "Prodi Suksesi {$suffix}",
            'code'         => "PS{$suffix}",
            'parent_id'    => $jurusanId,
            'degree_level' => 'D4',
        ]);

        $lect1UserId = 0;
        $lect2UserId = 0;
        $docIds = [];

        try {
            $lect1UserId = $userModel->createUserWithProfile([
                'role'              => 'dosen',
                'name'              => "Kaprodi Lama {$suffix}",
                'email'             => strtolower("kaprodi.lama.{$suffix}@pnj.ac.id"),
                'nim_nip'           => "19850101{$suffix}01",
                'academic_unit_id'  => $jurusanId,
                'position'          => 'Kaprodi',
                'position_prodi_id' => $prodiId,
            ]);
            $lect2UserId = $userModel->createUserWithProfile([
                'role'             => 'dosen',
                'name'             => "Kaprodi Baru {$suffix}",
                'email'            => strtolower("kaprodi.baru.{$suffix}@pnj.ac.id"),
                'nim_nip'          => "19850101{$suffix}02",
                'academic_unit_id' => $jurusanId,
                'position'         => 'Dosen Pengajar',
            ]);

            $lect1Id = (int) $this->db->query("SELECT id FROM lecturers WHERE user_id = {$lect1UserId}")->fetchColumn();
            $lect2Id = (int) $this->db->query("SELECT id FROM lecturers WHERE user_id = {$lect2UserId}")->fetchColumn();
            $posId = (int) $this->db->query("SELECT id FROM positions WHERE academic_unit_id = {$prodiId} ORDER BY id ASC LIMIT 1")->fetchColumn();
            $this->assert($posId > 0, 'Baris posisi Kaprodi harus terbentuk saat createUserWithProfile.');

            $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();

            $insertDocWithStep = function (string $code, string $status, string $roleLabel, ?int $approverUid) use ($docTypeId, $lect1UserId, $prodiId, &$docIds): int {
                $stmt = $this->db->prepare("
                    INSERT INTO documents (
                        submission_code, title, subject, document_type_id, created_by,
                        applicant_type, applicant_user_id, applicant_academic_unit_id,
                        route_type, status, current_step
                    ) VALUES (
                        :code, :title, :subject, :dtid, :cby,
                        'dosen', :auid, :unit_id,
                        'pejabat', :status, 1
                    )
                    RETURNING id
                ");
                $stmt->execute([
                    'code'    => $code,
                    'title'   => "Dokumen {$code}",
                    'subject' => 'Uji suksesi jabatan',
                    'dtid'    => $docTypeId,
                    'cby'     => $lect1UserId,
                    'auid'    => $lect1UserId,
                    'unit_id' => $prodiId,
                    'status'  => $status,
                ]);
                $docId = (int) $stmt->fetchColumn();
                $docIds[] = $docId;

                $stepStmt = $this->db->prepare("
                    INSERT INTO document_approval_steps (
                        document_id, step_order, approver_user_id, role_type, role_label, action_type, status
                    ) VALUES (
                        :doc_id, 1, :approver_uid, 'verifikator', :role_label, 'verify', 'pending'
                    )
                ");
                $stepStmt->execute([
                    'doc_id'       => $docId,
                    'approver_uid' => $approverUid,
                    'role_label'   => $roleLabel,
                ]);
                return $docId;
            };

            $activeDocId = $insertDocWithStep("I09-ACT-{$suffix}", 'in_verification', 'Kepala Program Studi', $lect1UserId);
            $rejectedDocId = $insertDocWithStep("I09-REJ-{$suffix}", 'rejected', 'Kepala Prodi', $lect1UserId);
            $withdrawnDocId = $insertDocWithStep("I09-WDR-{$suffix}", 'withdrawn', 'Kaprodi', $lect1UserId);
            $signedDocId = $insertDocWithStep("I09-SGN-{$suffix}", 'signed', 'Kepala Program Studi', $lect1UserId);

            // 1. Vacate Kaprodi via Edit Dosen (updateUserWithProfile)
            $userModel->updateUserWithProfile($lect1UserId, [
                'position' => 'Dosen Pengajar',
            ]);

            $activeApproverAfterVacate = $this->db->query("SELECT approver_user_id FROM document_approval_steps WHERE document_id = {$activeDocId}")->fetchColumn();
            $this->assert(
                $activeApproverAfterVacate === null || $activeApproverAfterVacate === false,
                'Pengosongan jabatan Kaprodi harus mengosongkan approver_user_id = NULL pada dokumen aktif berlabel Kepala Program Studi.'
            );

            foreach ([$rejectedDocId => 'rejected', $withdrawnDocId => 'withdrawn', $signedDocId => 'signed'] as $termDocId => $label) {
                $termApprover = (int) $this->db->query("SELECT approver_user_id FROM document_approval_steps WHERE document_id = {$termDocId}")->fetchColumn();
                $this->assert(
                    $termApprover === $lect1UserId,
                    "Dokumen terminal ({$label}) TIDAK boleh dimutasi oleh sp_update_position_with_history."
                );
            }

            $vacateHistory = $this->db->query("
                SELECT previous_lecturer_id, new_lecturer_id, affected_documents_count
                FROM position_history
                WHERE position_id = {$posId}
                ORDER BY id DESC LIMIT 1
            ")->fetch(PDO::FETCH_ASSOC);
            $this->assert(
                $vacateHistory !== false
                    && (int) $vacateHistory['previous_lecturer_id'] === $lect1Id
                    && $vacateHistory['new_lecturer_id'] === null
                    && (int) $vacateHistory['affected_documents_count'] === 1,
                'position_history harus mencatat pengosongan jabatan dengan affected_documents_count = 1.'
            );

            // 2. Appoint Lecturer 2 as Kaprodi via Edit Dosen (updateUserWithProfile)
            $userModel->updateUserWithProfile($lect2UserId, [
                'position'          => 'Kaprodi',
                'position_prodi_id' => $prodiId,
            ]);

            $activeApproverAfterAssign = (int) $this->db->query("SELECT approver_user_id FROM document_approval_steps WHERE document_id = {$activeDocId}")->fetchColumn();
            $this->assert(
                $activeApproverAfterAssign === $lect2UserId,
                'Pengangkatan Kaprodi baru harus mengalihkan langkah pending berlabel Kepala Program Studi ke pejabat baru.'
            );

            // 3. Also verify Kepala Jurusan label via Kajur appointment
            $kajurDocId = $insertDocWithStep("I09-KJR-{$suffix}", 'waiting_signature', 'Kepala Jurusan', null);
            $userModel->updateUserWithProfile($lect1UserId, [
                'position' => 'Ketua Jurusan',
            ]);
            $kajurApprover = (int) $this->db->query("SELECT approver_user_id FROM document_approval_steps WHERE document_id = {$kajurDocId}")->fetchColumn();
            $this->assert(
                $kajurApprover === $lect1UserId,
                'sp_update_position_with_history harus mengenali label Kepala Jurusan saat pengangkatan Ketua Jurusan.'
            );
        } finally {
            TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($docIds, $lect1UserId, $lect2UserId, $prodiId, $jurusanId): void {
                foreach ($docIds as $did) {
                    $pdo->exec("DELETE FROM audit_logs WHERE document_id = {$did}");
                    $pdo->exec("DELETE FROM document_approval_steps WHERE document_id = {$did}");
                    $pdo->exec("DELETE FROM documents WHERE id = {$did}");
                }
                foreach ([$prodiId, $jurusanId] as $uid) {
                    $pdo->exec("DELETE FROM position_history WHERE position_id IN (SELECT id FROM positions WHERE academic_unit_id = {$uid})");
                    $pdo->exec("DELETE FROM positions WHERE academic_unit_id = {$uid}");
                }
                foreach ([$lect1UserId, $lect2UserId] as $uid) {
                    if ($uid > 0) {
                        $pdo->exec("DELETE FROM audit_logs WHERE user_id = {$uid}");
                        $pdo->exec("DELETE FROM lecturer_affiliations WHERE lecturer_id IN (SELECT id FROM lecturers WHERE user_id = {$uid})");
                        $pdo->exec("DELETE FROM lecturers WHERE user_id = {$uid}");
                        $pdo->exec("DELETE FROM users WHERE id = {$uid}");
                    }
                }
                foreach ([$prodiId, $jurusanId] as $uid) {
                    if ($uid > 0) {
                        $pdo->exec("DELETE FROM academic_units WHERE id = {$uid}");
                    }
                }
            });
        }
    }

    public function testStaffAdminUserIdSyncKeuanganFilterAndDosenOrdering(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $unitModel = new AcademicUnit();
        $userModel = new User();

        $jurusanId = (int) $unitModel->createJurusan([
            'name' => "Jurusan Staff {$suffix}",
            'code' => "JT{$suffix}",
        ]);
        $prodiId = (int) $unitModel->createProdi([
            'name'         => "Prodi Staff {$suffix}",
            'code'         => "PT{$suffix}",
            'parent_id'    => $jurusanId,
            'degree_level' => 'D4',
        ]);

        $createdUserIds = [];

        try {
            // 1. Create Admin Jurusan -> syncs academic_units.admin_user_id
            $staffJurusanUid = $userModel->createUserWithProfile([
                'role'             => 'staff_tu',
                'name'             => "Admin Jurusan {$suffix}",
                'email'            => strtolower("adm.jur.{$suffix}@pnj.ac.id"),
                'nim_nip'          => "19910101{$suffix}01",
                'academic_unit_id' => $jurusanId,
                'service_category' => User::STAFF_CATEGORY_JURUSAN,
            ]);
            $createdUserIds[] = $staffJurusanUid;

            $jurAdmin = (int) $this->db->query("SELECT COALESCE(admin_user_id, 0) FROM academic_units WHERE id = {$jurusanId}")->fetchColumn();
            $this->assert($jurAdmin === $staffJurusanUid, 'Membuat Admin Jurusan harus mengisi academic_units.admin_user_id.');

            // 2. Create Admin Keuangan on same Jurusan -> must NOT overwrite admin_user_id
            $staffKeuUid = $userModel->createUserWithProfile([
                'role'             => 'staff_tu',
                'name'             => "Admin Keuangan {$suffix}",
                'email'            => strtolower("adm.keu.{$suffix}@pnj.ac.id"),
                'nim_nip'          => "19910101{$suffix}02",
                'academic_unit_id' => $jurusanId,
                'service_category' => User::STAFF_CATEGORY_KEUANGAN,
            ]);
            $createdUserIds[] = $staffKeuUid;

            $jurAdminAfterKeu = (int) $this->db->query("SELECT COALESCE(admin_user_id, 0) FROM academic_units WHERE id = {$jurusanId}")->fetchColumn();
            $this->assert($jurAdminAfterKeu === $staffJurusanUid, 'Membuat Admin Keuangan tidak boleh menimpa academic_units.admin_user_id milik Admin Jurusan.');

            // 3. Filter 'admin_jurusan' must NOT mix in Admin Keuangan
            $admJurRows = $userModel->getAllUsersWithProfiles('admin_jurusan', $jurusanId);
            $admJurIds = array_map(static fn (array $r): int => (int) $r['id'], $admJurRows);
            $this->assert(in_array($staffJurusanUid, $admJurIds, true), "Filter 'admin_jurusan' harus memuat Admin Jurusan.");
            $this->assert(!in_array($staffKeuUid, $admJurIds, true), "Filter 'admin_jurusan' TIDAK boleh mencampurkan Admin Keuangan.");

            // 4. Overview card in pengguna-staff.php must count BOTH Admin Jurusan + Admin Keuangan = 2
            $jurusans = [['id' => $jurusanId, 'name' => "Jurusan Staff {$suffix}", 'code' => "JT{$suffix}", 'prodi_count' => 1]];
            $staffOverview = $userModel->getAllUsersWithProfiles('staff_tu', $jurusanId);
            $selectedJurusan = null;
            $currentJurusanId = 0;
            $units = $unitModel->getActiveUnits();
            $staffAssignmentUnits = $unitModel->getAvailableStaffAssignmentUnits();
            ob_start();
            include BASE_PATH . '/app/Views/admin/pengguna-staff.php';
            $staffHtml = (string) ob_get_clean();
            $this->assert(
                str_contains($staffHtml, '2 penugasan Staff TU'),
                'Kartu ringkasan Jurusan di pengguna-staff.php harus menghitung Admin Jurusan + Admin Keuangan (2 penugasan Staff TU).'
            );
            $this->assert(
                str_contains($staffHtml, 'id="editUserUnit"') && str_contains($staffHtml, 'data-unit-type='),
                'Modal Edit Staff TU harus menyediakan atribut data-unit-type pada opsi #editUserUnit.'
            );

            // 5. Move Admin Jurusan to Prodi as Admin Prodi -> clears old Jurusan admin_user_id, sets Prodi admin_user_id
            $userModel->updateUserWithProfile($staffJurusanUid, [
                'academic_unit_id' => $prodiId,
                'service_category' => User::STAFF_CATEGORY_PRODI,
            ]);
            $jurAdminAfterMove = $this->db->query("SELECT admin_user_id FROM academic_units WHERE id = {$jurusanId}")->fetchColumn();
            $prodiAdminAfterMove = (int) $this->db->query("SELECT COALESCE(admin_user_id, 0) FROM academic_units WHERE id = {$prodiId}")->fetchColumn();
            $this->assert($jurAdminAfterMove === null || $jurAdminAfterMove === false, 'Memindahkan Admin Jurusan ke Prodi harus mengosongkan admin_user_id Jurusan lama.');
            $this->assert($prodiAdminAfterMove === $staffJurusanUid, 'Memindahkan ke Admin Prodi harus mengisi admin_user_id Prodi baru.');

            // 6. Dosen ordering: Kajur -> Sekjur -> Kaprodi -> Dosen Pengajar (prioritizing positions table)
            $dosenBiasaUid = $userModel->createUserWithProfile([
                'role'             => 'dosen',
                'name'             => "Aaa Dosen Biasa {$suffix}",
                'email'            => strtolower("dos.biasa.{$suffix}@pnj.ac.id"),
                'nim_nip'          => "19920101{$suffix}01",
                'academic_unit_id' => $jurusanId,
                'position'         => 'Dosen Pengajar',
            ]);
            $kaprodiUid = $userModel->createUserWithProfile([
                'role'              => 'dosen',
                'name'              => "Bbb Kaprodi {$suffix}",
                'email'             => strtolower("dos.kaprodi.{$suffix}@pnj.ac.id"),
                'nim_nip'           => "19920101{$suffix}02",
                'academic_unit_id'  => $jurusanId,
                'position'          => 'Kaprodi',
                'position_prodi_id' => $prodiId,
            ]);
            $sekjurUid = $userModel->createUserWithProfile([
                'role'             => 'dosen',
                'name'             => "Ccc Sekjur {$suffix}",
                'email'            => strtolower("dos.sekjur.{$suffix}@pnj.ac.id"),
                'nim_nip'          => "19920101{$suffix}03",
                'academic_unit_id' => $jurusanId,
                'position'         => 'Sekretaris Jurusan',
            ]);
            $kajurUid = $userModel->createUserWithProfile([
                'role'             => 'dosen',
                'name'             => "Ddd Kajur {$suffix}",
                'email'            => strtolower("dos.kajur.{$suffix}@pnj.ac.id"),
                'nim_nip'          => "19920101{$suffix}04",
                'academic_unit_id' => $jurusanId,
                'position'         => 'Ketua Jurusan',
            ]);
            array_push($createdUserIds, $dosenBiasaUid, $kaprodiUid, $sekjurUid, $kajurUid);

            // Simulate stale text in lecturers.position for Sekjur so ordering MUST trust positions table
            $this->db->exec("UPDATE lecturers SET position = 'Dosen Pengajar' WHERE user_id = {$sekjurUid}");

            $orderedDosen = $userModel->getAllUsersWithProfiles('dosen', $jurusanId);
            $orderedIds = array_map(static fn (array $r): int => (int) $r['id'], $orderedDosen);
            $this->assert(
                $orderedIds === [$kajurUid, $sekjurUid, $kaprodiUid, $dosenBiasaUid],
                'Urutan daftar Dosen harus memprioritaskan Kajur -> Sekretaris Jurusan -> Kaprodi -> Dosen Pengajar berdasarkan tabel positions. Dapat: ' . implode(',', $orderedIds)
            );
        } finally {
            TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($createdUserIds, $prodiId, $jurusanId): void {
                foreach ([$prodiId, $jurusanId] as $uid) {
                    $pdo->exec("UPDATE academic_units SET admin_user_id = NULL WHERE id = {$uid}");
                    $pdo->exec("DELETE FROM position_history WHERE position_id IN (SELECT id FROM positions WHERE academic_unit_id = {$uid})");
                    $pdo->exec("DELETE FROM positions WHERE academic_unit_id = {$uid}");
                }
                foreach ($createdUserIds as $uid) {
                    $pdo->exec("DELETE FROM audit_logs WHERE user_id = {$uid}");
                    $pdo->exec("DELETE FROM staff WHERE user_id = {$uid}");
                    $pdo->exec("DELETE FROM lecturer_affiliations WHERE lecturer_id IN (SELECT id FROM lecturers WHERE user_id = {$uid})");
                    $pdo->exec("DELETE FROM lecturers WHERE user_id = {$uid}");
                    $pdo->exec("DELETE FROM users WHERE id = {$uid}");
                }
                foreach ([$prodiId, $jurusanId] as $uid) {
                    $pdo->exec("DELETE FROM academic_units WHERE id = {$uid}");
                }
            });
        }
    }

    public function testCrudValidationPostgresErrorsPasswordLengthInactiveLinkModalOverflowAndDeadRoutes(): void {
        $userModel = new User();

        // 1. Password < 8 chars on user creation must fail with UserProfileValidationException
        $jurusan = $this->db->query("SELECT id FROM academic_units WHERE type = 'jurusan' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $jurusanId = (int) $jurusan['id'];
        $shortPassRejected = false;
        try {
            $userModel->createUserWithProfile([
                'role'             => 'dosen',
                'name'             => 'Short Pass Test',
                'email'            => 'short.pass.' . bin2hex(random_bytes(3)) . '@pnj.ac.id',
                'nim_nip'          => '1999' . random_int(100000, 999999),
                'academic_unit_id' => $jurusanId,
                'position'         => 'Dosen Pengajar',
                'password'         => '1234567',
            ]);
        } catch (UserProfileValidationException $e) {
            $shortPassRejected = array_key_exists('password', $e->errors());
        }
        $this->assert($shortPassRejected, 'createUserWithProfile harus menolak kata sandi non-kosong kurang dari 8 karakter.');

        // 2. PostgreSQL SQLSTATE 23505 and 23503 mapping in User::validationExceptionForConstraint
        $mapMethod = new ReflectionMethod(User::class, 'validationExceptionForConstraint');
        $mapMethod->setAccessible(true);

        $uniqueEx = new PDOException('SQLSTATE[23505]: Unique violation: 7 ERROR:  duplicate key value violates unique constraint "users_email_key"');
        $uniqueEx->errorInfo = ['23505', 7, 'ERROR:  duplicate key value violates unique constraint "users_email_key"'];
        $mappedUnique = $mapMethod->invoke($userModel, $uniqueEx);
        $this->assert(
            $mappedUnique instanceof UserProfileValidationException && array_key_exists('email', $mappedUnique->errors()),
            'SQLSTATE 23505 pada users_email_key harus dipetakan ke UserProfileValidationException(email).'
        );

        $fkEx = new PDOException('SQLSTATE[23503]: Foreign key violation: 7 ERROR:  insert or update on table "students" violates foreign key constraint "fk_students_unit"');
        $fkEx->errorInfo = ['23503', 7, 'ERROR:  insert or update on table "students" violates foreign key constraint "fk_students_unit"'];
        $mappedFk = $mapMethod->invoke($userModel, $fkEx);
        $this->assert(
            $mappedFk instanceof UserProfileValidationException && array_key_exists('academic_unit_id', $mappedFk->errors()),
            'SQLSTATE 23503 harus dipetakan ke UserProfileValidationException(academic_unit_id).'
        );

        // 3. AcademicUnit::codeExists() and no hardcoded $jurusanId = 1 in AdminController::programStudi
        $unitModel = new AcademicUnit();
        $this->assert(method_exists($unitModel, 'codeExists'), 'AcademicUnit::codeExists() harus tersedia untuk validasi keunikan kode unit.');
        $existingCode = (string) $this->db->query("SELECT code FROM academic_units ORDER BY id ASC LIMIT 1")->fetchColumn();
        $this->assert($unitModel->codeExists(strtolower($existingCode)) === true, 'codeExists harus mendeteksi kode duplikat secara case-insensitive.');

        $controllerSrc = (string) file_get_contents(BASE_PATH . '/app/Controllers/Admin/AdminController.php');
        $this->assert(
            !str_contains($controllerSrc, '$jurusanId = 1;') && !str_contains($controllerSrc, 'find(1)'),
            'AdminController::programStudi() tidak boleh memakai fallback hardcoded $jurusanId = 1.'
        );

        // 4. Dead routes and handlers removed
        $routesSrc = (string) file_get_contents(BASE_PATH . '/config/routes.php');
        $this->assert(!str_contains($routesSrc, '/admin/pengguna/import'), 'Rute mati /admin/pengguna/import harus dihapus dari config/routes.php.');
        $this->assert(!str_contains($routesSrc, '/admin/pengguna/pemetaan'), 'Rute mati /admin/pengguna/pemetaan harus dihapus dari config/routes.php.');
        $this->assert(!method_exists(AdminController::class, 'importPengguna'), 'Handler mati AdminController::importPengguna harus dihapus.');
        $this->assert(!method_exists(AdminController::class, 'savePemetaan'), 'Handler mati AdminController::savePemetaan harus dihapus.');

        // 5. Stacked modal body overflow guard in admin-global.js
        $globalJs = (string) file_get_contents(BASE_PATH . '/public/js/admin-global.js');
        $this->assert(
            str_contains($globalJs, ".admin-modal-backdrop.show") && str_contains($globalJs, "length === 0"),
            'admin-global.js harus memeriksa apakah masih ada modal terbuka sebelum mengembalikan document.body.style.overflow.'
        );

        // 6. Inactive accounts view (/admin/pengguna?status=nonaktif) is implemented in app/Views/admin/pengguna.php
        $penggunaView = (string) file_get_contents(BASE_PATH . '/app/Views/admin/pengguna.php');
        $this->assert(
            str_contains($penggunaView, 'admin-table') && str_contains($penggunaView, 'toggle-status'),
            'app/Views/admin/pengguna.php harus merender daftar akun nonaktif/terfilter lintas peran yang berfungsi.'
        );
    }
}
