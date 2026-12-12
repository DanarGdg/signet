<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

class SysLainnyaFoundationAndLetterNumberFlagTest {
    private PDO $db;
    private array $cleanupDocIds = [];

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
            'testFindActiveLainnyaTypeProvisionsIdempotentlyWithExpectedAttributes',
            'testSysLainnyaIsHiddenFromStudentStaffCatalogueAndDropdowns',
            'testDocumentWorkflowPersistsLetterNumberMarkerFlagWithDefaultZero',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = ['passed' => false, 'error' => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
    }

    private function tearDown(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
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

    public function testFindActiveLainnyaTypeProvisionsIdempotentlyWithExpectedAttributes(): void {
        $model = new DocumentType();

        // Hapus dulu jika belum dipakai transaksi agar menguji auto-provisi, atau verifikasi idempoten
        $hasTx = (int) $this->db->query(
            "SELECT COUNT(*) FROM documents d JOIN document_types dt ON dt.id = d.document_type_id WHERE dt.code = 'SYS-LAINNYA'"
        )->fetchColumn();

        if ($hasTx === 0) {
            $this->db->exec("DELETE FROM document_types WHERE code = 'SYS-LAINNYA'");
        }

        $first = $model->findActiveLainnyaType();
        $this->assertTrue($first !== null, 'findActiveLainnyaType() harus mengembalikan baris SYS-LAINNYA.');
        $this->assertSame('SYS-LAINNYA', (string) ($first['code'] ?? ''), 'Kode jenis sistem harus SYS-LAINNYA.');
        $this->assertSame('pejabat', (string) ($first['category'] ?? ''), 'Kategori SYS-LAINNYA harus pejabat.');
        $this->assertSame('prodi', (string) ($first['review_scope'] ?? ''), 'Review scope SYS-LAINNYA harus prodi.');
        $this->assertTrue(array_key_exists('academic_unit_id', $first), 'Kolom academic_unit_id harus ada.');
        $this->assertSame(null, $first['academic_unit_id'], 'academic_unit_id SYS-LAINNYA harus NULL.');
        $this->assertSame(0, (int) ($first['requires_letter_number'] ?? -1), 'requires_letter_number SYS-LAINNYA harus 0.');
        $this->assertSame(1, (int) ($first['is_active'] ?? 0), 'is_active SYS-LAINNYA harus 1.');

        // Panggil ulang untuk memastikan idempoten dan tidak menduplikasi baris
        $second = $model->findActiveLainnyaType();
        $this->assertSame((int) $first['id'], (int) ($second['id'] ?? 0), 'Pemanggilan ulang findActiveLainnyaType() harus idempoten.');

        $count = (int) $this->db->query("SELECT COUNT(*) FROM document_types WHERE code = 'SYS-LAINNYA'")->fetchColumn();
        $this->assertSame(1, $count, 'Hanya boleh ada tepat 1 baris SYS-LAINNYA.');

        // Pastikan SYS-LAINNYA-DOSEN sudah dibersihkan
        $oldCount = (int) $this->db->query(
            "SELECT COUNT(*) FROM document_types WHERE code = 'SYS-LAINNYA-DOSEN'"
        )->fetchColumn();
        $this->assertSame(0, $oldCount, 'SYS-LAINNYA-DOSEN tidak boleh lagi ada di database.');
    }

    public function testSysLainnyaIsHiddenFromStudentStaffCatalogueAndDropdowns(): void {
        $docTypeModel = new DocumentType();
        $lainnya = $docTypeModel->findActiveLainnyaType();
        $this->assertTrue($lainnya !== null, 'SYS-LAINNYA harus tersedia.');
        $lainnyaId = (int) $lainnya['id'];

        $prodiId = (int) $this->db->query("SELECT id FROM academic_units WHERE type = 'prodi' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $jurusanId = (int) $this->db->query("SELECT id FROM academic_units WHERE type = 'jurusan' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $this->assertTrue($prodiId > 0 && $jurusanId > 0, 'Unit prodi dan jurusan aktif harus tersedia.');

        $extractCodes = static fn(array $rows): array => array_map(
            static fn(array $r): string => (string) ($r['code'] ?? ''),
            $rows
        );

        // 1. Katalog Mahasiswa
        $this->assertTrue(
            !in_array('SYS-LAINNYA', $extractCodes($docTypeModel->getActiveTypesForStudent($prodiId)), true),
            'SYS-LAINNYA tidak boleh muncul di katalog mahasiswa.'
        );
        $this->assertSame(
            null,
            $docTypeModel->findActiveTypeForStudent($lainnyaId, $prodiId),
            'findActiveTypeForStudent() tidak boleh mengembalikan SYS-LAINNYA.'
        );

        // 2. Daftar global & unit Staff TU
        $this->assertTrue(
            !in_array('SYS-LAINNYA', $extractCodes($docTypeModel->getActiveTypes()), true),
            'SYS-LAINNYA tidak boleh muncul di getActiveTypes().'
        );
        $this->assertTrue(
            !in_array('SYS-LAINNYA', $extractCodes($docTypeModel->getActiveTypesForStaffUnit($prodiId)), true),
            'SYS-LAINNYA tidak boleh muncul di getActiveTypesForStaffUnit().'
        );
        $this->assertTrue(
            !in_array('SYS-LAINNYA', $extractCodes($docTypeModel->getActiveTypesForStaffQueue($prodiId, 'prodi')), true),
            'SYS-LAINNYA tidak boleh muncul di filter dropdown antrean prodi.'
        );

        // 3. Kelolaan master Jenis Dokumen Staff TU (baik tanpa filter unit maupun berfilter)
        $this->assertTrue(
            !in_array('SYS-LAINNYA', $extractCodes($docTypeModel->getStaffDocumentTypes(null, null, 'all', null)), true),
            'SYS-LAINNYA tidak boleh muncul di daftar kelolaan master Jenis Dokumen.'
        );
        $this->assertTrue(
            !in_array('SYS-LAINNYA', $extractCodes($docTypeModel->getStaffDocumentTypes('SYS-LAINNYA', null, 'all', null)), true),
            'SYS-LAINNYA tidak boleh ditemukan lewat pencarian master Jenis Dokumen.'
        );

        // 4. Dropdown pengajuan atas nama milik Staff TU
        $staffSub = new StaffSubmission();
        $this->assertTrue(
            !in_array('SYS-LAINNYA', $extractCodes($staffSub->documentTypes([$prodiId, $jurusanId])), true),
            'SYS-LAINNYA tidak boleh muncul di dropdown StaffSubmission::documentTypes().'
        );

        // 5. Dropdown filter Tiket Permintaan Dosen
        $permintaanDosen = new PermintaanDosen();
        $permintaanTypeIds = array_map(
            static fn(array $r): int => (int) ($r['id'] ?? 0),
            $permintaanDosen->getAvailableDocumentTypes()
        );
        $this->assertTrue(
            !in_array($lainnyaId, $permintaanTypeIds, true),
            'SYS-LAINNYA tidak boleh muncul di dropdown PermintaanDosen::getAvailableDocumentTypes().'
        );
    }

    public function testDocumentWorkflowPersistsLetterNumberMarkerFlagWithDefaultZero(): void {
        $docTypeModel = new DocumentType();
        $lainnya = $docTypeModel->findActiveLainnyaType();
        $this->assertTrue($lainnya !== null, 'SYS-LAINNYA harus tersedia.');
        $lainnyaId = (int) $lainnya['id'];

        $studentRow = $this->db->query(
            "SELECT u.id AS user_id, s.academic_unit_id
             FROM users u
             JOIN students s ON s.user_id = u.id
             WHERE u.role = 'mahasiswa' AND u.is_active = 1
             ORDER BY u.id ASC LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($studentRow !== false, 'Mahasiswa aktif harus tersedia.');
        $studentUserId = (int) $studentRow['user_id'];
        $studentUnitId = (int) $studentRow['academic_unit_id'];

        $dosenUserId = (int) $this->db->query(
            "SELECT u.id
             FROM users u
             JOIN lecturers l ON l.user_id = u.id
             WHERE u.is_active = 1
             ORDER BY u.id ASC LIMIT 1"
        )->fetchColumn();
        $this->assertTrue($dosenUserId > 0, 'Dosen aktif harus tersedia.');

        // 1. Default (tanpa menyertakan has_letter_number_marker) -> tersimpan 0
        $docDefaultId = DocumentWorkflow::createSubmission(
            [
                'title'                      => 'Uji Default Flag Nomor Surat',
                'subject'                    => 'Subjek default',
                'document_type_id'           => $lainnyaId,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => $studentUserId,
                'applicant_academic_unit_id' => $studentUnitId,
            ],
            [[
                'step_order'       => 1,
                'approver_user_id' => $dosenUserId,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ]],
            $studentUserId,
            'storage/uploads/test-default-flag.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docDefaultId;

        $flagDefault = $this->db->query(
            "SELECT has_letter_number_marker FROM documents WHERE id = {$docDefaultId}"
        )->fetchColumn();
        $this->assertSame(0, (int) $flagDefault, 'Default has_letter_number_marker harus 0.');

        // 2. Eksplisit true / 1 -> tersimpan 1
        $docTrueId = DocumentWorkflow::createSubmission(
            [
                'title'                    => 'Uji Flag Nomor Surat Aktif',
                'subject'                  => 'Subjek dengan nomor surat',
                'document_type_id'         => $lainnyaId,
                'applicant_type'           => 'mahasiswa',
                'applicant_user_id'        => $studentUserId,
                'applicant_academic_unit_id' => $studentUnitId,
                'has_letter_number_marker' => true,
            ],
            [[
                'step_order'       => 1,
                'approver_user_id' => $dosenUserId,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ]],
            $studentUserId,
            'storage/uploads/test-true-flag.pdf',
            2048
        );
        $this->cleanupDocIds[] = $docTrueId;

        $flagTrue = $this->db->query(
            "SELECT has_letter_number_marker FROM documents WHERE id = {$docTrueId}"
        )->fetchColumn();
        $this->assertSame(1, (int) $flagTrue, 'has_letter_number_marker harus tersimpan 1 ketika diset true.');

        // 3. Dokumen jenis lain (bukan SYS-LAINNYA) tetap tersimpan normal dengan default 0
        $regularTypeId = (int) $this->db->query(
            "SELECT id FROM document_types WHERE is_active = 1 AND category = 'pejabat' AND code != 'SYS-LAINNYA' ORDER BY id ASC LIMIT 1"
        )->fetchColumn();
        $this->assertTrue($regularTypeId > 0, 'Jenis dokumen reguler aktif harus tersedia.');

        $docRegularId = DocumentWorkflow::createSubmission(
            [
                'title'                      => 'Uji Dokumen Jenis Reguler',
                'subject'                    => 'Subjek reguler',
                'document_type_id'           => $regularTypeId,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => $studentUserId,
                'applicant_academic_unit_id' => $studentUnitId,
            ],
            [[
                'step_order'       => 1,
                'approver_user_id' => $dosenUserId,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ]],
            $studentUserId,
            'storage/uploads/test-regular-type.pdf',
            1536
        );
        $this->cleanupDocIds[] = $docRegularId;

        $flagRegular = $this->db->query(
            "SELECT has_letter_number_marker FROM documents WHERE id = {$docRegularId}"
        )->fetchColumn();
        $this->assertSame(0, (int) $flagRegular, 'Pembuatan dokumen jenis lain harus tetap berjalan dan default flag = 0.');
    }
}
