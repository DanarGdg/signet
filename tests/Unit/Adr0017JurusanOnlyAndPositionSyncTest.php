<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Models\UserProfileValidationException;
use Core\Database;
use PDO;
use PDOException;
use RuntimeException;
use Tests\Support\TestDbCleanup;

/**
 * Ticket 06 (ADR-0017): Verifikasi Trigger PostgreSQL Jurusan-Only,
 * Penolakan Unit Prodi untuk Dosen, Sinkronisasi Positions, dan Multi-Jurusan.
 */
class Adr0017JurusanOnlyAndPositionSyncTest {
    private PDO $db;
    private User $userModel;
    /** @var array<int> */
    private array $cleanupUserIds = [];
    /** @var array<int> */
    private array $cleanupUnitIds = [];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->userModel = new User();
    }

    public function runAll(): array {
        $methods = [
            'testDatabaseHasZeroProdiLecturersAndAffiliations',
            'testPostgresTriggersRejectProdiOnLecturersAndAffiliations',
            'testUserModelRejectsProdiHomebaseAndSyncsPositionsOnCreateAndUpdate',
            'testMigrationScriptIsIdempotent',
        ];

        $results = [];
        foreach ($methods as $method) {
            $this->cleanupUserIds = [];
            $this->cleanupUnitIds = [];
            try {
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                $this->tearDown();
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    private function tearDown(): void {
        $userIds = $this->cleanupUserIds;
        $unitIds = $this->cleanupUnitIds;
        if ($userIds === [] && $unitIds === []) {
            return;
        }

        TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($userIds, $unitIds): void {
            if ($userIds !== []) {
                $inClause = implode(',', array_map('intval', $userIds));
                $pdo->exec("UPDATE positions SET lecturer_id = NULL, status = 'kosong' WHERE lecturer_id IN (SELECT id FROM lecturers WHERE user_id IN ({$inClause}))");
                $pdo->exec("DELETE FROM lecturer_affiliations WHERE lecturer_id IN (SELECT id FROM lecturers WHERE user_id IN ({$inClause}))");
                $pdo->exec("DELETE FROM lecturers WHERE user_id IN ({$inClause})");
                $pdo->exec("DELETE FROM user_signature_credentials WHERE user_id IN ({$inClause})");
                $pdo->exec("DELETE FROM users WHERE id IN ({$inClause})");
            }
            foreach (array_reverse($unitIds) as $unitId) {
                $pdo->prepare('DELETE FROM positions WHERE academic_unit_id = ?')->execute([$unitId]);
                $pdo->prepare('DELETE FROM academic_units WHERE id = ?')->execute([$unitId]);
            }
        });
    }

    private function assertTrue(bool $cond, string $msg): void {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    private function assertCheckViolation(callable $operation, string $message): void {
        $violated = false;
        try {
            $operation();
        } catch (PDOException $e) {
            $violated = ($e->getCode() === '23514');
        }
        $this->assertTrue($violated, $message);
    }

    private function createTempJurusan(string $suffix, string $codePrefix = 'JA'): int {
        $stmt = $this->db->prepare("
            INSERT INTO academic_units (name, code, type, is_active)
            VALUES (:name, :code, 'jurusan', 1)
            RETURNING id
        ");
        $stmt->execute([
            'name' => "Jurusan Uji ADR0017 {$codePrefix} {$suffix}",
            'code' => "{$codePrefix}{$suffix}",
        ]);
        $jurusanId = (int) $stmt->fetchColumn();
        $this->cleanupUnitIds[] = $jurusanId;
        return $jurusanId;
    }

    /**
     * @return array{jurusan_id: int, prodi_id: int, suffix: string}
     */
    private function createTempJurusanWithProdi(): array {
        $suffix = strtoupper(bin2hex(random_bytes(4)));
        $jurusanId = $this->createTempJurusan($suffix, 'JA');

        $prodiStmt = $this->db->prepare("
            INSERT INTO academic_units (name, code, type, parent_id, degree_level, is_active)
            VALUES (:name, :code, 'prodi', :pid, 'D4', 1)
            RETURNING id
        ");
        $prodiStmt->execute(['name' => "Prodi Uji ADR0017 {$suffix}", 'code' => "PA{$suffix}", 'pid' => $jurusanId]);
        $prodiId = (int) $prodiStmt->fetchColumn();
        $this->cleanupUnitIds[] = $prodiId;

        return ['jurusan_id' => $jurusanId, 'prodi_id' => $prodiId, 'suffix' => $suffix];
    }

    public function testDatabaseHasZeroProdiLecturersAndAffiliations(): void {
        $prodiLecturers = (int) $this->db->query("
            SELECT COUNT(*)
            FROM lecturers l
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE au.type <> 'jurusan'
        ")->fetchColumn();
        $this->assertTrue($prodiLecturers === 0, "Ditemukan {$prodiLecturers} dosen dengan unit induk non-jurusan.");

        $prodiAffils = (int) $this->db->query("
            SELECT COUNT(*)
            FROM lecturer_affiliations la
            JOIN academic_units au ON au.id = la.academic_unit_id
            WHERE au.type <> 'jurusan'
        ")->fetchColumn();
        $this->assertTrue($prodiAffils === 0, "Ditemukan {$prodiAffils} baris lecturer_affiliations non-jurusan.");
    }

    public function testPostgresTriggersRejectProdiOnLecturersAndAffiliations(): void {
        $units = $this->createTempJurusanWithProdi();
        $jurusanId = $units['jurusan_id'];
        $prodiId = $units['prodi_id'];
        $suffix = $units['suffix'];

        $userStmt = $this->db->prepare("
            INSERT INTO users (email, password, role, is_active)
            VALUES (:email, 'hash_test', 'dosen', 1)
            RETURNING id
        ");
        $userStmt->execute(['email' => "trg_test_{$suffix}@test.pnj.ac.id"]);
        $userId = (int) $userStmt->fetchColumn();
        $this->cleanupUserIds[] = $userId;

        $this->assertCheckViolation(function () use ($userId, $suffix, $prodiId): void {
            $this->db->prepare("
                INSERT INTO lecturers (user_id, nip, name, academic_unit_id, position)
                VALUES (?, ?, 'Dosen Trigger Test', ?, 'Dosen Pengajar')
            ")->execute([$userId, "NIPTRG{$suffix}", $prodiId]);
        }, 'Trigger trg_lecturers_jurusan_only harus menolak INSERT lecturers dengan unit bertipe prodi (SQLSTATE 23514).');

        $lecturerStmt = $this->db->prepare("
            INSERT INTO lecturers (user_id, nip, name, academic_unit_id, position)
            VALUES (?, ?, 'Dosen Trigger Test', ?, 'Dosen Pengajar')
            RETURNING id
        ");
        $lecturerStmt->execute([$userId, "NIPTRG{$suffix}", $jurusanId]);
        $lecturerId = (int) $lecturerStmt->fetchColumn();

        $this->assertCheckViolation(function () use ($prodiId, $lecturerId): void {
            $this->db->prepare("UPDATE lecturers SET academic_unit_id = ? WHERE id = ?")
                ->execute([$prodiId, $lecturerId]);
        }, 'Trigger trg_lecturers_jurusan_only harus menolak UPDATE lecturers ke unit bertipe prodi.');

        $this->assertCheckViolation(function () use ($lecturerId, $prodiId): void {
            $this->db->prepare("
                INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
                VALUES (?, ?, 0)
            ")->execute([$lecturerId, $prodiId]);
        }, 'Trigger trg_lecturer_affiliations_jurusan_only harus menolak INSERT dengan unit bertipe prodi.');

        $this->db->prepare("
            INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
            VALUES (?, ?, 1)
        ")->execute([$lecturerId, $jurusanId]);

        $this->assertCheckViolation(function () use ($prodiId, $lecturerId, $jurusanId): void {
            $this->db->prepare("
                UPDATE lecturer_affiliations SET academic_unit_id = ? WHERE lecturer_id = ? AND academic_unit_id = ?
            ")->execute([$prodiId, $lecturerId, $jurusanId]);
        }, 'Trigger trg_lecturer_affiliations_jurusan_only harus menolak UPDATE ke unit bertipe prodi.');
    }

    public function testUserModelRejectsProdiHomebaseAndSyncsPositionsOnCreateAndUpdate(): void {
        $units = $this->createTempJurusanWithProdi();
        $jurusanId = $units['jurusan_id'];
        $prodiId = $units['prodi_id'];
        $suffix = $units['suffix'];
        $jurusan2Id = $this->createTempJurusan($suffix, 'JB');
        $jurusan3Id = $this->createTempJurusan($suffix, 'JC');

        // 1. Tolak unit prodi saat createUserWithProfile
        $rejectedProdi = false;
        try {
            $this->userModel->createUserWithProfile([
                'email' => "prodi_reject_{$suffix}@test.pnj.ac.id",
                'name' => "Dosen Prodi Reject {$suffix}",
                'role' => 'dosen',
                'nim_nip' => "NIPPR{$suffix}",
                'academic_unit_id' => $prodiId,
                'position' => 'Dosen Pengajar',
            ]);
        } catch (UserProfileValidationException $e) {
            $rejectedProdi = isset($e->errors()['academic_unit_id']);
        }
        $this->assertTrue($rejectedProdi, 'User::createUserWithProfile harus menolak unit prodi pada field academic_unit_id.');

        // 2. Create sebagai Kaprodi pada $prodiId (unit Jurusan $jurusanId) + multi-jurusan ($jurusan2Id)
        $userId = $this->userModel->createUserWithProfile([
            'email' => "sync_pos_{$suffix}@test.pnj.ac.id",
            'name' => "Dosen Sync Pos {$suffix}",
            'role' => 'dosen',
            'nim_nip' => "NIPSP{$suffix}",
            'academic_unit_id' => $jurusanId,
            'position' => 'Kaprodi',
            'position_prodi_id' => $prodiId,
            'affiliation_unit_ids' => [$jurusan2Id],
        ]);
        $this->cleanupUserIds[] = $userId;

        $lecturerId = (int) $this->db->query("SELECT id FROM lecturers WHERE user_id = {$userId}")->fetchColumn();
        $this->assertTrue($lecturerId > 0, 'Lecturer harus terbuat.');

        $posKaprodi = $this->db->prepare("SELECT name, status FROM positions WHERE academic_unit_id = ? AND lecturer_id = ?");
        $posKaprodi->execute([$prodiId, $lecturerId]);
        $rowKaprodi = $posKaprodi->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($rowKaprodi !== false && $rowKaprodi['status'] === 'definitif', 'Jabatan Kaprodi harus tersinkronisasi di tabel positions.');

        $affilStmt = $this->db->prepare("SELECT academic_unit_id, is_primary FROM lecturer_affiliations WHERE lecturer_id = ? ORDER BY is_primary DESC");
        $affilStmt->execute([$lecturerId]);
        $affils = $affilStmt->fetchAll(PDO::FETCH_ASSOC);
        $this->assertTrue(count($affils) === 2, 'Harus ada 2 afiliasi jurusan (utama + tambahan).');
        $this->assertTrue((int) $affils[0]['academic_unit_id'] === $jurusanId && (int) $affils[0]['is_primary'] === 1, 'Unit utama harus menjadi is_primary=1.');
        $this->assertTrue((int) $affils[1]['academic_unit_id'] === $jurusan2Id && (int) $affils[1]['is_primary'] === 0, 'Jurusan tambahan harus tersimpan dengan is_primary=0.');

        // 2b. Partial update dosen Kaprodi yang label positions.name-nya 'Ketua Program Studi' (tanpa kirim position_prodi_id)
        $this->db->prepare("UPDATE positions SET name = 'Ketua Program Studi' WHERE academic_unit_id = ? AND lecturer_id = ?")
            ->execute([$prodiId, $lecturerId]);
        $partialUpdated = $this->userModel->updateUserWithProfile($userId, [
            'academic_unit_id' => $jurusanId,
            'position' => 'Kaprodi',
            'nidn' => "NIDNPART{$suffix}",
        ]);
        $this->assertTrue($partialUpdated, 'Partial update Kaprodi dengan label positions.name Ketua Program Studi harus berhasil.');

        // 2c. Tolak string jabatan bebas saat updateUserWithProfile() pada dosen
        $rejectedFreeTextOnUpdate = false;
        try {
            $this->userModel->updateUserWithProfile($userId, [
                'academic_unit_id' => $jurusanId,
                'position' => 'Koordinator Lab Bebas',
            ]);
        } catch (UserProfileValidationException $e) {
            $rejectedFreeTextOnUpdate = isset($e->errors()['position']);
        }
        $this->assertTrue($rejectedFreeTextOnUpdate, 'User::updateUserWithProfile harus menolak string jabatan bebas pada field position.');

        // 3. Ubah ke Ketua Jurusan & perbarui afiliasi multi-jurusan -> posisi Kaprodi lama dikosongkan, Kajur terisi
        $this->userModel->updateUserWithProfile($userId, [
            'academic_unit_id' => $jurusanId,
            'position' => 'Ketua Jurusan',
            'affiliation_unit_ids_present' => 1,
            'affiliation_unit_ids' => [$jurusan3Id],
        ]);
        $oldKaprodiCount = (int) $this->db->query("SELECT COUNT(*) FROM positions WHERE academic_unit_id = {$prodiId} AND lecturer_id = {$lecturerId}")->fetchColumn();
        $this->assertTrue($oldKaprodiCount === 0, 'Jabatan Kaprodi lama harus dikosongkan saat pindah ke Ketua Jurusan.');
        $kajurActiveCount = (int) $this->db->query("SELECT COUNT(*) FROM positions WHERE academic_unit_id = {$jurusanId} AND lecturer_id = {$lecturerId} AND name = 'Kajur' AND status = 'definitif'")->fetchColumn();
        $this->assertTrue($kajurActiveCount === 1, 'Jabatan Ketua Jurusan harus tersinkronisasi di tabel positions.');

        $affilStmt->execute([$lecturerId]);
        $updatedAffils = $affilStmt->fetchAll(PDO::FETCH_ASSOC);
        $this->assertTrue(count($updatedAffils) === 2 && (int) $updatedAffils[1]['academic_unit_id'] === $jurusan3Id, 'Pembaruan afiliasi multi-jurusan harus tersimpan.');

        // 4. Ubah ke Sekretaris Jurusan -> posisi Kajur dikosongkan, Sekjur terisi
        $this->userModel->updateUserWithProfile($userId, [
            'academic_unit_id' => $jurusanId,
            'position' => 'Sekretaris Jurusan',
        ]);
        $oldKajurCount = (int) $this->db->query("SELECT COUNT(*) FROM positions WHERE academic_unit_id = {$jurusanId} AND lecturer_id = {$lecturerId} AND name = 'Kajur'")->fetchColumn();
        $this->assertTrue($oldKajurCount === 0, 'Jabatan Kajur lama harus dikosongkan saat pindah ke Sekretaris Jurusan.');
        $sekjurActiveCount = (int) $this->db->query("SELECT COUNT(*) FROM positions WHERE academic_unit_id = {$jurusanId} AND lecturer_id = {$lecturerId} AND name = 'Sekretaris Jurusan' AND status = 'definitif'")->fetchColumn();
        $this->assertTrue($sekjurActiveCount === 1, 'Jabatan Sekretaris Jurusan harus tersinkronisasi di tabel positions.');

        // 5. Ubah ke Dosen Pengajar -> seluruh jabatan struktural dikosongkan
        $this->userModel->updateUserWithProfile($userId, [
            'academic_unit_id' => $jurusanId,
            'position' => 'Dosen Pengajar',
        ]);
        $remainingStructuralCount = (int) $this->db->query("SELECT COUNT(*) FROM positions WHERE lecturer_id = {$lecturerId}")->fetchColumn();
        $this->assertTrue($remainingStructuralCount === 0, 'Seluruh jabatan struktural harus dikosongkan saat diubah ke Dosen Pengajar.');
    }

    public function testMigrationScriptIsIdempotent(): void {
        $sqlPath = BASE_PATH . '/database/migration_lecturer_jurusan_only.sql';
        $this->assertTrue(is_file($sqlPath), 'File database/migration_lecturer_jurusan_only.sql harus ada.');
        $sql = file_get_contents($sqlPath);
        $this->assertTrue($sql !== false && trim($sql) !== '', 'Isi skrip migrasi tidak boleh kosong.');

        $this->db->exec($sql);
        $this->testDatabaseHasZeroProdiLecturersAndAffiliations();
    }
}
