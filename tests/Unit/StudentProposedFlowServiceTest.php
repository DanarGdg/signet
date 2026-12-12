<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\StudentProposedFlowService;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;
use Throwable;

class StudentProposedFlowServiceTest {
    private PDO $db;
    private array $createdUnitIds = [];
    private array $createdUserIds = [];
    private array $createdLecturerIds = [];
    private array $createdPositionIds = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testGetRecipientOptionsIsolatesStructuralPositionsAndHidesVacant',
            'testGetRecipientOptionsIncludesJurusanLecturersAndTeachingAffiliations',
            'testValidateEnforcesBoundsRejectsVerifyAndRejectsInvalidRecipients',
            'testValidateRejectsDirectAndCrossPersonDuplicates',
            'testValidateBuildsOrderedSignStepsWithNumberedTtdMarkers',
        ];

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
                    'error' => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->createdUnitIds = [];
        $this->createdUserIds = [];
        $this->createdLecturerIds = [];
        $this->createdPositionIds = [];
    }

    private function tearDown(): void {
        TestDbCleanup::runInMaintenance($this->db, function (PDO $pdo): void {
            if ($this->createdPositionIds !== []) {
                $ph = implode(',', array_fill(0, count($this->createdPositionIds), '?'));
                $pdo->prepare("DELETE FROM positions WHERE id IN ({$ph})")->execute($this->createdPositionIds);
            }
            if ($this->createdLecturerIds !== []) {
                $ph = implode(',', array_fill(0, count($this->createdLecturerIds), '?'));
                $pdo->prepare("DELETE FROM lecturer_affiliations WHERE lecturer_id IN ({$ph})")->execute($this->createdLecturerIds);
                $pdo->prepare("DELETE FROM lecturers WHERE id IN ({$ph})")->execute($this->createdLecturerIds);
            }
            if ($this->createdUserIds !== []) {
                $ph = implode(',', array_fill(0, count($this->createdUserIds), '?'));
                $pdo->prepare("DELETE FROM users WHERE id IN ({$ph})")->execute($this->createdUserIds);
            }
            if ($this->createdUnitIds !== []) {
                $ph = implode(',', array_fill(0, count($this->createdUnitIds), '?'));
                $pdo->prepare("DELETE FROM academic_units WHERE id IN ({$ph})")->execute($this->createdUnitIds);
            }
        });
    }

    private function assertSame($expected, $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' Expected: ' . var_export($expected, true) . ', Actual: ' . var_export($actual, true)
            );
        }
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function createUnit(string $name, string $code, string $type, ?int $parentId = null, int $isActive = 1): int {
        $stmt = $this->db->prepare(
            "INSERT INTO academic_units (name, code, type, parent_id, is_active) VALUES (?, ?, ?, ?, ?) RETURNING id"
        );
        $stmt->execute([$name, $code, $type, $parentId, $isActive]);
        $id = (int) $stmt->fetchColumn();
        $this->createdUnitIds[] = $id;
        return $id;
    }

    private function createDosen(string $username, string $name, string $nip, int $unitId, int $isActive = 1): array {
        $stmtU = $this->db->prepare(
            "INSERT INTO users (email, password, role, is_active) VALUES (?, 'hash', 'dosen', ?) RETURNING id"
        );
        $stmtU->execute([$username . '@test.local', $isActive]);
        $userId = (int) $stmtU->fetchColumn();
        $this->createdUserIds[] = $userId;

        $stmtL = $this->db->prepare(
            "INSERT INTO lecturers (user_id, name, nip, academic_unit_id) VALUES (?, ?, ?, ?) RETURNING id"
        );
        $stmtL->execute([$userId, $name, $nip, $unitId]);
        $lecturerId = (int) $stmtL->fetchColumn();
        $this->createdLecturerIds[] = $lecturerId;

        return ['user_id' => $userId, 'lecturer_id' => $lecturerId, 'name' => $name];
    }

    private function createPosition(string $name, int $unitId, ?int $lecturerId, string $status): int {
        $stmt = $this->db->prepare(
            "INSERT INTO positions (name, academic_unit_id, lecturer_id, status) VALUES (?, ?, ?, ?) RETURNING id"
        );
        $stmt->execute([$name, $unitId, $lecturerId, $status]);
        $id = (int) $stmt->fetchColumn();
        $this->createdPositionIds[] = $id;
        return $id;
    }

    public function testGetRecipientOptionsIsolatesStructuralPositionsAndHidesVacant(): void {
        $suffix = (string) mt_rand(10000, 99999);
        $jurusanId = $this->createUnit('Jurusan Uji ' . $suffix, 'JUR' . $suffix, 'jurusan');
        $otherJurusanId = $this->createUnit('Jurusan Lain ' . $suffix, 'JURL' . $suffix, 'jurusan');
        $prodiOwnId = $this->createUnit('Prodi Sendiri ' . $suffix, 'PRO' . $suffix, 'prodi', $jurusanId);
        $prodiSiblingId = $this->createUnit('Prodi Tetangga ' . $suffix, 'PRT' . $suffix, 'prodi', $jurusanId);

        $kajur = $this->createDosen('kajur_' . $suffix, 'Dr. Kajur ' . $suffix, '198001' . $suffix, $jurusanId, 1);
        $kaprodiOwn = $this->createDosen('kaprodi_own_' . $suffix, 'Dr. Kaprodi Own ' . $suffix, '198002' . $suffix, $jurusanId, 1);
        $kaprodiSib = $this->createDosen('kaprodi_sib_' . $suffix, 'Dr. Kaprodi Sib ' . $suffix, '198003' . $suffix, $jurusanId, 1);
        $kajurOther = $this->createDosen('kajur_oth_' . $suffix, 'Dr. Kajur Other ' . $suffix, '198004' . $suffix, $otherJurusanId, 1);
        $inactiveHolder = $this->createDosen('inactive_h_' . $suffix, 'Dr. Inactive ' . $suffix, '198005' . $suffix, $jurusanId, 0);

        $posKajurId = $this->createPosition('Kajur', $jurusanId, $kajur['lecturer_id'], 'definitif');
        $posKaprodiOwnId = $this->createPosition('Kaprodi', $prodiOwnId, $kaprodiOwn['lecturer_id'], 'plt');
        $posSekjurVacantId = $this->createPosition('Sekretaris Jurusan', $jurusanId, null, 'kosong');
        $posInactiveHolderId = $this->createPosition('Koordinator Lab', $prodiOwnId, $inactiveHolder['lecturer_id'], 'definitif');
        $posKaprodiSibId = $this->createPosition('Kaprodi', $prodiSiblingId, $kaprodiSib['lecturer_id'], 'definitif');
        $posKajurOtherId = $this->createPosition('Kajur', $otherJurusanId, $kajurOther['lecturer_id'], 'definitif');

        $service = new StudentProposedFlowService();
        $options = $service->getRecipientOptions($prodiOwnId);

        $positions = $options['structural_positions'] ?? [];
        $positionIds = array_map(static fn (array $p): int => (int) $p['position_id'], $positions);

        $this->assertTrue(in_array($posKajurId, $positionIds, true), 'Kajur jurusan induk harus muncul.');
        $this->assertTrue(in_array($posKaprodiOwnId, $positionIds, true), 'Kaprodi prodi sendiri harus muncul.');
        $this->assertTrue(!in_array($posSekjurVacantId, $positionIds, true), 'Jabatan kosong harus disembunyikan.');
        $this->assertTrue(!in_array($posInactiveHolderId, $positionIds, true), 'Jabatan dengan pemegang nonaktif harus disembunyikan.');
        $this->assertTrue(!in_array($posKaprodiSibId, $positionIds, true), 'Jabatan prodi lain dalam jurusan yang sama tidak boleh muncul.');
        $this->assertTrue(!in_array($posKajurOtherId, $positionIds, true), 'Jabatan jurusan lain tidak boleh muncul.');

        // Verifikasi metadata tiap opsi jabatan struktural
        $byId = [];
        foreach ($positions as $pos) {
            $byId[(int) $pos['position_id']] = $pos;
        }
        $this->assertSame('Kaprodi', $byId[$posKaprodiOwnId]['name'] ?? null, 'Nama jabatan harus sesuai.');
        $this->assertSame($kaprodiOwn['name'], $byId[$posKaprodiOwnId]['holder_name'] ?? null, 'Nama pejabat aktif harus sesuai.');
        $this->assertSame($kaprodiOwn['user_id'], (int) ($byId[$posKaprodiOwnId]['approver_user_id'] ?? 0), 'approver_user_id harus sesuai.');
    }

    public function testGetRecipientOptionsIncludesJurusanLecturersAndTeachingAffiliations(): void {
        $suffix = (string) mt_rand(10000, 99999);
        $jurusanId = $this->createUnit('Jurusan A ' . $suffix, 'JURA' . $suffix, 'jurusan');
        $otherJurusanId = $this->createUnit('Jurusan B ' . $suffix, 'JURB' . $suffix, 'jurusan');
        $prodiId = $this->createUnit('Prodi A1 ' . $suffix, 'PRA1' . $suffix, 'prodi', $jurusanId);

        $dosenHome = $this->createDosen('dosen_home_' . $suffix, 'Dosen Home ' . $suffix, '198101' . $suffix, $jurusanId, 1);
        $dosenAffiliated = $this->createDosen('dosen_aff_' . $suffix, 'Dosen Afiliasi ' . $suffix, '198102' . $suffix, $otherJurusanId, 1);
        $dosenOther = $this->createDosen('dosen_oth_' . $suffix, 'Dosen Luar ' . $suffix, '198103' . $suffix, $otherJurusanId, 1);
        $dosenInactive = $this->createDosen('dosen_inact_' . $suffix, 'Dosen Nonaktif ' . $suffix, '198104' . $suffix, $jurusanId, 0);

        $stmtAff = $this->db->prepare(
            "INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary) VALUES (?, ?, 0)"
        );
        $stmtAff->execute([$dosenAffiliated['lecturer_id'], $jurusanId]);

        $service = new StudentProposedFlowService();
        $options = $service->getRecipientOptions($prodiId);
        $lecturers = $options['lecturers'] ?? [];
        $lecturerUserIds = array_map(static fn (array $l): int => (int) ($l['user_id'] ?? $l['id'] ?? 0), $lecturers);

        $this->assertTrue(in_array($dosenHome['user_id'], $lecturerUserIds, true), 'Dosen aktif jurusan induk harus muncul.');
        $this->assertTrue(in_array($dosenAffiliated['user_id'], $lecturerUserIds, true), 'Dosen afiliasi mengajar ke jurusan induk harus muncul.');
        $this->assertTrue(!in_array($dosenOther['user_id'], $lecturerUserIds, true), 'Dosen jurusan lain tanpa afiliasi tidak boleh muncul.');
        $this->assertTrue(!in_array($dosenInactive['user_id'], $lecturerUserIds, true), 'Dosen nonaktif tidak boleh muncul.');
    }

    public function testValidateEnforcesBoundsRejectsVerifyAndRejectsInvalidRecipients(): void {
        $suffix = (string) mt_rand(10000, 99999);
        $jurusanId = $this->createUnit('Jurusan V ' . $suffix, 'JURV' . $suffix, 'jurusan');
        $otherJurusanId = $this->createUnit('Jurusan V2 ' . $suffix, 'JURV2' . $suffix, 'jurusan');
        $prodiOwnId = $this->createUnit('Prodi V1 ' . $suffix, 'PRV1' . $suffix, 'prodi', $jurusanId);
        $prodiSibId = $this->createUnit('Prodi V2 ' . $suffix, 'PRV2' . $suffix, 'prodi', $jurusanId);

        $d1 = $this->createDosen('dv1_' . $suffix, 'Dosen 1', '198201' . $suffix, $jurusanId, 1);
        $d2 = $this->createDosen('dv2_' . $suffix, 'Dosen 2', '198202' . $suffix, $jurusanId, 1);
        $d3 = $this->createDosen('dv3_' . $suffix, 'Dosen 3', '198203' . $suffix, $jurusanId, 1);
        $d4 = $this->createDosen('dv4_' . $suffix, 'Dosen 4', '198204' . $suffix, $jurusanId, 1);
        $d5 = $this->createDosen('dv5_' . $suffix, 'Dosen 5', '198205' . $suffix, $jurusanId, 1);
        $d6 = $this->createDosen('dv6_' . $suffix, 'Dosen 6', '198206' . $suffix, $jurusanId, 1);
        $dInactive = $this->createDosen('dvin_' . $suffix, 'Dosen Inactive', '198207' . $suffix, $jurusanId, 0);
        $dOther = $this->createDosen('dvot_' . $suffix, 'Dosen Other', '198208' . $suffix, $otherJurusanId, 1);

        $posVacant = $this->createPosition('Sekjur Kosong', $jurusanId, null, 'kosong');
        $posSib = $this->createPosition('Kaprodi Sib', $prodiSibId, $d2['lecturer_id'], 'definitif');

        $service = new StudentProposedFlowService();

        // 0 penerima -> ditolak
        $emptyRes = $service->validateAndBuildRouteSteps($prodiOwnId, []);
        $this->assertSame(false, $emptyRes['success'] ?? null, '0 penerima harus ditolak.');

        // 6 penerima -> ditolak
        $sixRes = $service->validateAndBuildRouteSteps($prodiOwnId, [
            ['type' => 'dosen', 'user_id' => $d1['user_id']],
            ['type' => 'dosen', 'user_id' => $d2['user_id']],
            ['type' => 'dosen', 'user_id' => $d3['user_id']],
            ['type' => 'dosen', 'user_id' => $d4['user_id']],
            ['type' => 'dosen', 'user_id' => $d5['user_id']],
            ['type' => 'dosen', 'user_id' => $d6['user_id']],
        ]);
        $this->assertSame(false, $sixRes['success'] ?? null, 'Lebih dari 5 penerima harus ditolak.');

        // Langkah Verifikator (ACC) -> ditolak
        $verifyRes = $service->validateAndBuildRouteSteps($prodiOwnId, [
            ['type' => 'dosen', 'user_id' => $d1['user_id'], 'action_type' => 'verify'],
        ]);
        $this->assertSame(false, $verifyRes['success'] ?? null, 'Langkah verify tidak boleh diterima.');

        $verifikatorRoleRes = $service->validateAndBuildRouteSteps($prodiOwnId, [
            ['type' => 'dosen', 'user_id' => $d1['user_id'], 'role_type' => 'verifikator'],
        ]);
        $this->assertSame(false, $verifikatorRoleRes['success'] ?? null, 'Role verifikator tidak boleh diterima.');

        // Jabatan kosong -> ditolak
        $vacantRes = $service->validateAndBuildRouteSteps($prodiOwnId, [
            ['type' => 'structural', 'position_id' => $posVacant],
        ]);
        $this->assertSame(false, $vacantRes['success'] ?? null, 'Jabatan kosong harus ditolak.');

        // Jabatan dengan pemegang nonaktif -> ditolak
        $posInactiveHolder = $this->createPosition('Koordinator Lab', $prodiOwnId, $dInactive['lecturer_id'], 'definitif');
        $inactHolderRes = $service->validateAndBuildRouteSteps($prodiOwnId, [
            ['type' => 'structural', 'position_id' => $posInactiveHolder],
        ]);
        $this->assertSame(false, $inactHolderRes['success'] ?? null, 'Jabatan dengan pemegang nonaktif harus ditolak.');

        // Entri malformed (non-array) -> ditolak
        $malformedRes = $service->validateAndBuildRouteSteps($prodiOwnId, [
            ['type' => 'dosen', 'user_id' => $d1['user_id']],
            'invalid-scalar',
        ]);
        $this->assertSame(false, $malformedRes['success'] ?? null, 'Entri non-array harus ditolak.');

        // Jabatan prodi lain -> ditolak
        $sibRes = $service->validateAndBuildRouteSteps($prodiOwnId, [
            ['type' => 'structural', 'position_id' => $posSib],
        ]);
        $this->assertSame(false, $sibRes['success'] ?? null, 'Jabatan prodi lain harus ditolak.');

        // Dosen nonaktif -> ditolak
        $inactRes = $service->validateAndBuildRouteSteps($prodiOwnId, [
            ['type' => 'dosen', 'user_id' => $dInactive['user_id']],
        ]);
        $this->assertSame(false, $inactRes['success'] ?? null, 'Dosen nonaktif harus ditolak.');

        // Dosen luar jurusan -> ditolak
        $otherRes = $service->validateAndBuildRouteSteps($prodiOwnId, [
            ['type' => 'dosen', 'user_id' => $dOther['user_id']],
        ]);
        $this->assertSame(false, $otherRes['success'] ?? null, 'Dosen luar jurusan harus ditolak.');
    }

    public function testValidateRejectsDirectAndCrossPersonDuplicates(): void {
        $suffix = (string) mt_rand(10000, 99999);
        $jurusanId = $this->createUnit('Jurusan D ' . $suffix, 'JURD' . $suffix, 'jurusan');
        $prodiId = $this->createUnit('Prodi D1 ' . $suffix, 'PRD1' . $suffix, 'prodi', $jurusanId);

        $kaprodi = $this->createDosen('dkap_' . $suffix, 'Dr. Kaprodi D', '198301' . $suffix, $jurusanId, 1);
        $dosen2 = $this->createDosen('ddos2_' . $suffix, 'Dosen D2', '198302' . $suffix, $jurusanId, 1);
        $posKaprodi = $this->createPosition('Kaprodi', $prodiId, $kaprodi['lecturer_id'], 'definitif');

        $service = new StudentProposedFlowService();

        // 1. Duplikasi Jabatan Struktural yang sama
        $dupPos = $service->validateAndBuildRouteSteps($prodiId, [
            ['type' => 'structural', 'position_id' => $posKaprodi],
            ['type' => 'structural', 'position_id' => $posKaprodi],
        ]);
        $this->assertSame(false, $dupPos['success'] ?? null, 'Duplikasi jabatan struktural yang sama harus ditolak.');

        // 2. Duplikasi personil Dosen yang sama
        $dupDosen = $service->validateAndBuildRouteSteps($prodiId, [
            ['type' => 'dosen', 'user_id' => $dosen2['user_id']],
            ['type' => 'dosen', 'user_id' => $dosen2['user_id']],
        ]);
        $this->assertSame(false, $dupDosen['success'] ?? null, 'Duplikasi personil dosen yang sama harus ditolak.');

        // 3. Duplikasi silang: Dosen dipilih personal lalu dipilih lagi lewat Jabatan Strukturalnya
        $cross1 = $service->validateAndBuildRouteSteps($prodiId, [
            ['type' => 'dosen', 'user_id' => $kaprodi['user_id']],
            ['type' => 'structural', 'position_id' => $posKaprodi],
        ]);
        $this->assertSame(false, $cross1['success'] ?? null, 'Duplikasi silang dosen -> jabatan harus ditolak.');

        // 4. Duplikasi silang sebaliknya: Jabatan Struktural lalu Dosen personal yang sama
        $cross2 = $service->validateAndBuildRouteSteps($prodiId, [
            ['type' => 'structural', 'position_id' => $posKaprodi],
            ['type' => 'dosen', 'user_id' => $kaprodi['user_id']],
        ]);
        $this->assertSame(false, $cross2['success'] ?? null, 'Duplikasi silang jabatan -> dosen harus ditolak.');
    }

    public function testValidateBuildsOrderedSignStepsWithNumberedTtdMarkers(): void {
        $suffix = (string) mt_rand(10000, 99999);
        $jurusanId = $this->createUnit('Jurusan M ' . $suffix, 'JURM' . $suffix, 'jurusan');
        $otherJurusanId = $this->createUnit('Jurusan M2 ' . $suffix, 'JURM2' . $suffix, 'jurusan');
        $prodiId = $this->createUnit('Prodi M1 ' . $suffix, 'PRM1' . $suffix, 'prodi', $jurusanId);

        $d1 = $this->createDosen('dm1_' . $suffix, 'Dosen M1', '198401' . $suffix, $jurusanId, 1);
        $dAff = $this->createDosen('dmaff_' . $suffix, 'Dosen Afiliasi M', '198402' . $suffix, $otherJurusanId, 1);
        $kaprodi = $this->createDosen('dmkap_' . $suffix, 'Kaprodi M', '198403' . $suffix, $jurusanId, 1);
        $kajur = $this->createDosen('dmkaj_' . $suffix, 'Kajur M', '198404' . $suffix, $jurusanId, 1);
        $d5 = $this->createDosen('dm5_' . $suffix, 'Dosen M5', '198405' . $suffix, $jurusanId, 1);

        $this->db->prepare(
            "INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary) VALUES (?, ?, 0)"
        )->execute([$dAff['lecturer_id'], $jurusanId]);

        $posKaprodi = $this->createPosition('Kaprodi', $prodiId, $kaprodi['lecturer_id'], 'definitif');
        $posKajur = $this->createPosition('Kajur', $jurusanId, $kajur['lecturer_id'], 'plt');

        $service = new StudentProposedFlowService();

        // Uji 1 penandatangan (batas bawah)
        $single = $service->validateAndBuildRouteSteps($prodiId, [
            ['type' => 'dosen', 'user_id' => $d1['user_id']],
        ]);
        $this->assertSame(true, $single['success'] ?? null, '1 penandatangan harus valid.');
        $this->assertSame(1, count($single['steps'] ?? []), 'Harus menghasilkan 1 langkah.');
        $this->assertSame('{{ttd_1}}', $single['steps'][0]['signature_marker'] ?? null, 'Marker 1 penandatangan harus {{ttd_1}}.');

        // Uji 5 penandatangan campuran (batas atas) dan verifikasi urutan persis
        $five = $service->validateAndBuildRouteSteps($prodiId, [
            ['type' => 'dosen', 'user_id' => $dAff['user_id']],
            ['type' => 'structural', 'position_id' => $posKaprodi],
            ['type' => 'dosen', 'user_id' => $d1['user_id']],
            ['type' => 'structural', 'position_id' => $posKajur],
            ['type' => 'dosen', 'user_id' => $d5['user_id']],
        ]);

        $this->assertSame(true, $five['success'] ?? null, '5 penandatangan campuran harus valid.');
        $steps = $five['steps'] ?? [];
        $this->assertSame(5, count($steps), 'Harus menghasilkan 5 langkah.');

        $expectedUsers = [
            $dAff['user_id'],
            $kaprodi['user_id'],
            $d1['user_id'],
            $kajur['user_id'],
            $d5['user_id'],
        ];
        $expectedLabels = ['Dosen', 'Kaprodi', 'Dosen', 'Kajur', 'Dosen'];

        for ($i = 0; $i < 5; $i++) {
            $stepNum = $i + 1;
            $this->assertSame($stepNum, $steps[$i]['step_order'] ?? null, "step_order #{$stepNum} harus {$stepNum}.");
            $this->assertSame('penandatangan', $steps[$i]['role_type'] ?? null, "role_type #{$stepNum} harus penandatangan.");
            $this->assertSame('sign', $steps[$i]['action_type'] ?? null, "action_type #{$stepNum} harus sign.");
            $this->assertSame('{{ttd_' . $stepNum . '}}', $steps[$i]['signature_marker'] ?? null, "signature_marker #{$stepNum} harus {{ttd_{$stepNum}}}.");
            $this->assertSame($expectedUsers[$i], $steps[$i]['approver_user_id'] ?? null, "approver_user_id #{$stepNum} harus sesuai urutan.");
            $this->assertSame($expectedLabels[$i], $steps[$i]['role_label'] ?? null, "role_label #{$stepNum} harus sesuai.");
        }
    }
}
