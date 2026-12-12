<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Services\StudentProposedFlowService;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

class LainnyaEndpointValidationAndSubmissionTest {
    private PDO $db;
    private array $cleanupDocIds = [];
    private array $cleanupFiles = [];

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
            'testValidateUploadEnforcesStrictProposedFlowMarkersAndDetectsLetterNumber',
            'testStoreLainnyaRejectsInvalidFlowAndStrictMarkerMismatchWithoutCreatingDocumentOrFile',
            'testStoreLainnyaSingleAndMultiSignerPersistSysLainnyaStaffTuQueueAndArchiveScope',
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
        $this->cleanupFiles = [];
    }

    private function tearDown(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    private function assertSame($expected, $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ' (expected: ' . var_export($expected, true) . ', actual: ' . var_export($actual, true) . ')');
        }
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function testValidateUploadEnforcesStrictProposedFlowMarkersAndDetectsLetterNumber(): void {
        $student = $this->findActiveProdiStudent();
        [$structPos, $lecturer] = $this->pickDistinctStructuralAndLecturer((int) $student['academic_unit_id']);

        $proposedFlow = [
            ['type' => 'dosen', 'user_id' => (int) ($lecturer['user_id'] ?? $lecturer['id'])],
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
        ];

        $pdfMissing = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
        ]);
        $pdfOrphanOld = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
            ['text' => '{{ttd_2}}', 'x' => 280, 'y' => 600],
            ['text' => '{{ttd}}', 'x' => 420, 'y' => 600],
        ]);
        $pdfOrphanExtra = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
            ['text' => '{{ttd_2}}', 'x' => 280, 'y' => 600],
            ['text' => '{{ttd_3}}', 'x' => 420, 'y' => 600],
        ]);
        $pdfValidNoQrNoNum = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
            ['text' => '{{ttd_2}}', 'x' => 280, 'y' => 600],
        ]);
        $pdfValidWithQrAndNum = $this->createPdfWithMarkers([
            ['text' => '{{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
            ['text' => '{{ttd_2}}', 'x' => 280, 'y' => 600],
            ['text' => '{{qr_verifikasi}}', 'x' => 440, 'y' => 560],
        ]);

        // 1. Tolak usulan alur kosong
        $resEmptyFlow = $this->runMahasiswaValidateUpload($student, 'lainnya', $pdfValidNoQrNoNum, []);
        $this->assertSame(false, $resEmptyFlow['success'] ?? null, 'validateUpload harus menolak usulan alur kosong pada Lainnya.');

        // 2. Tolak penanda kurang ({{ttd_2}} tidak ada)
        $resMissing = $this->runMahasiswaValidateUpload($student, 'lainnya', $pdfMissing, $proposedFlow);
        $this->assertSame(false, $resMissing['success'] ?? null, 'validateUpload harus menolak PDF yang kekurangan {{ttd_2}}.');
        $this->assertTrue(in_array('{{ttd_2}}', (array) ($resMissing['missing'] ?? []), true), 'Response missing harus mencantumkan {{ttd_2}}.');

        // 3. Tolak penanda yatim {{ttd}} dan {{ttd_3}}
        $resOrphanOld = $this->runMahasiswaValidateUpload($student, 'lainnya', $pdfOrphanOld, $proposedFlow);
        $this->assertSame(false, $resOrphanOld['success'] ?? null, 'validateUpload harus menolak penanda yatim {{ttd}}.');
        $this->assertTrue(in_array('{{ttd}}', (array) ($resOrphanOld['orphan_markers'] ?? []), true), 'orphan_markers harus memuat {{ttd}}.');

        $resOrphanExtra = $this->runMahasiswaValidateUpload($student, 'lainnya', $pdfOrphanExtra, $proposedFlow);
        $this->assertSame(false, $resOrphanExtra['success'] ?? null, 'validateUpload harus menolak penanda yatim {{ttd_3}}.');
        $this->assertTrue(in_array('{{ttd_3}}', (array) ($resOrphanExtra['orphan_markers'] ?? []), true), 'orphan_markers harus memuat {{ttd_3}}.');

        // 4. Terima PDF dengan {{ttd_1}}, {{ttd_2}} tanpa QR dan tanpa {{nomor_surat}}
        $resNoNum = $this->runMahasiswaValidateUpload($student, 'lainnya', $pdfValidNoQrNoNum, $proposedFlow);
        $this->assertSame(true, $resNoNum['success'] ?? null, 'validateUpload harus menerima PDF dengan {{ttd_1}}, {{ttd_2}} tanpa QR.');
        $this->assertSame(false, $resNoNum['has_nomor_surat'] ?? null, 'has_nomor_surat harus false bila {{nomor_surat}} tidak ada.');

        // 5. Terima PDF dengan {{ttd_1}}, {{ttd_2}}, {{qr_verifikasi}}, {{nomor_surat}}
        $resWithNum = $this->runMahasiswaValidateUpload($student, 'lainnya', $pdfValidWithQrAndNum, $proposedFlow);
        $this->assertSame(true, $resWithNum['success'] ?? null, 'validateUpload harus menerima PDF lengkap dengan QR dan {{nomor_surat}}.');
        $this->assertSame(true, $resWithNum['has_nomor_surat'] ?? null, 'has_nomor_surat harus true bila {{nomor_surat}} terdeteksi.');
    }

    public function testStoreLainnyaRejectsInvalidFlowAndStrictMarkerMismatchWithoutCreatingDocumentOrFile(): void {
        $student = $this->findActiveProdiStudent();
        [$structPos, $lecturer] = $this->pickDistinctStructuralAndLecturer((int) $student['academic_unit_id']);
        $structHolderUid = (int) $structPos['approver_user_id'];

        $countBefore = (int) $this->db->query('SELECT COUNT(*) FROM documents')->fetchColumn();

        $pdfTwoMarkers = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
            ['text' => '{{ttd_2}}', 'x' => 280, 'y' => 600],
        ]);
        $pdfOneMarker = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
        ]);
        $pdfOrphanMarker = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
            ['text' => '{{ttd}}', 'x' => 280, 'y' => 600],
        ]);

        // 1. Tolak duplikasi silang (dosen & jabatan struktural berpejabat sama)
        $dupCrossFlow = [
            ['type' => 'dosen', 'user_id' => $structHolderUid],
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
        ];
        $errCross = $this->runMahasiswaStoreExpectErrors($student, 'lainnya', $pdfTwoMarkers, $dupCrossFlow, 'Uji Duplikasi Silang');
        $this->assertTrue(!empty($errCross['proposed_flow']), 'store harus menolak duplikasi silang pada proposed_flow.');

        // 2. Tolak > 5 penandatangan
        $sixFlow = array_fill(0, 6, ['type' => 'dosen', 'user_id' => (int) ($lecturer['user_id'] ?? $lecturer['id'])]);
        $errSix = $this->runMahasiswaStoreExpectErrors($student, 'lainnya', $pdfTwoMarkers, $sixFlow, 'Uji Lebih 5');
        $this->assertTrue(!empty($errSix['proposed_flow']), 'store harus menolak > 5 penandatangan.');

        // 3. Tolak penanda kurang ({{ttd_2}} tidak ada untuk 2 penandatangan)
        $validTwoFlow = [
            ['type' => 'dosen', 'user_id' => (int) ($lecturer['user_id'] ?? $lecturer['id'])],
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
        ];
        $errMissing = $this->runMahasiswaStoreExpectErrors($student, 'lainnya', $pdfOneMarker, $validTwoFlow, 'Uji Penanda Kurang');
        $this->assertTrue(!empty($errMissing['document']), 'store harus menolak PDF yang kekurangan {{ttd_2}}.');

        // 4. Tolak penanda yatim {{ttd}} untuk 1 penandatangan
        $validOneFlow = [
            ['type' => 'dosen', 'user_id' => (int) ($lecturer['user_id'] ?? $lecturer['id'])],
        ];
        $errOrphan = $this->runMahasiswaStoreExpectErrors($student, 'lainnya', $pdfOrphanMarker, $validOneFlow, 'Uji Penanda Yatim');
        $this->assertTrue(!empty($errOrphan['document']), 'store harus menolak PDF dengan penanda yatim {{ttd}}.');

        $countAfter = (int) $this->db->query('SELECT COUNT(*) FROM documents')->fetchColumn();
        $this->assertSame($countBefore, $countAfter, 'Input tidak sah tidak boleh membuat baris dokumen di database.');
    }

    public function testStoreLainnyaSingleAndMultiSignerPersistSysLainnyaStaffTuQueueAndArchiveScope(): void {
        $student = $this->findActiveProdiStudent();
        $prodiId = (int) $student['academic_unit_id'];
        $jurusanId = (int) $student['parent_id'];

        [$structPos, $lecturer] = $this->pickDistinctStructuralAndLecturer($prodiId);
        $structHolderUid = (int) $structPos['approver_user_id'];
        $lecturerUid = (int) ($lecturer['user_id'] ?? $lecturer['id']);

        // A. Simpan 1 penandatangan (Dosen) tanpa {{nomor_surat}} & tanpa QR
        $pdfSingle = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
        ]);
        $titleSingle = 'Uji Lainnya 1 Penandatangan ' . bin2hex(random_bytes(3));
        $docIdSingle = $this->runMahasiswaStoreSuccess($student, 'lainnya', $pdfSingle, [
            ['type' => 'dosen', 'user_id' => $lecturerUid],
        ], $titleSingle);
        $this->cleanupDocIds[] = $docIdSingle;

        $docSingle = $this->fetchDocumentRow($docIdSingle);
        $this->assertSame(DocumentType::CODE_LAINNYA, (string) $docSingle['doc_type_code'], 'Dokumen harus tersimpan di bawah SYS-LAINNYA.');
        $this->assertSame('pejabat', (string) $docSingle['route_type'], 'route_type harus pejabat.');
        $this->assertSame('checking_staff', (string) $docSingle['status'], 'status awal harus checking_staff.');
        $this->assertSame(0, (int) $docSingle['has_letter_number_marker'], 'has_letter_number_marker harus 0 bila tanpa {{nomor_surat}}.');

        $stepsSingle = $this->fetchDocumentSteps($docIdSingle);
        $this->assertSame(2, count($stepsSingle), 'Harus ada 2 langkah (step 0 Staff TU + step 1 Penandatangan).');
        $this->assertSame(0, (int) $stepsSingle[0]['step_order'], 'Langkah awal harus step_order = 0.');
        $this->assertSame('staff_tu', (string) $stepsSingle[0]['role_type'], 'Langkah awal harus staff_tu.');
        $this->assertSame(1, (int) $stepsSingle[1]['step_order'], 'Langkah penandatangan harus step_order = 1.');
        $this->assertSame($lecturerUid, (int) $stepsSingle[1]['approver_user_id'], 'Penandatangan 1 harus sesuai usulan.');
        $this->assertSame('{{ttd_1}}', (string) $stepsSingle[1]['signature_marker'], 'signature_marker langkah 1 harus {{ttd_1}}.');

        // B. Simpan multi-penandatangan (Dosen + Jabatan Struktural) dengan {{nomor_surat}} & {{qr_verifikasi}}
        $pdfMulti = $this->createPdfWithMarkers([
            ['text' => '{{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
            ['text' => '{{ttd_2}}', 'x' => 280, 'y' => 600],
            ['text' => '{{qr_verifikasi}}', 'x' => 440, 'y' => 560],
        ]);
        $titleMulti = 'Uji Lainnya Multi Penandatangan ' . bin2hex(random_bytes(3));
        $docIdMulti = $this->runMahasiswaStoreSuccess($student, 'lainnya', $pdfMulti, [
            ['type' => 'dosen', 'user_id' => $lecturerUid],
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
        ], $titleMulti);
        $this->cleanupDocIds[] = $docIdMulti;

        $docMulti = $this->fetchDocumentRow($docIdMulti);
        $this->assertSame(DocumentType::CODE_LAINNYA, (string) $docMulti['doc_type_code'], 'Dokumen multi harus tersimpan di bawah SYS-LAINNYA.');
        $this->assertSame('pejabat', (string) $docMulti['route_type'], 'route_type multi harus pejabat.');
        $this->assertSame('checking_staff', (string) $docMulti['status'], 'status awal multi harus checking_staff.');
        $this->assertSame(1, (int) $docMulti['has_letter_number_marker'], 'has_letter_number_marker harus 1 bila {{nomor_surat}} terdeteksi.');

        $stepsMulti = $this->fetchDocumentSteps($docIdMulti);
        $this->assertSame(3, count($stepsMulti), 'Harus ada 3 langkah (step 0 Staff TU + step 1..2 Penandatangan).');
        $this->assertSame(0, (int) $stepsMulti[0]['step_order'], 'Langkah awal harus step_order = 0.');
        $this->assertSame('staff_tu', (string) $stepsMulti[0]['role_type'], 'Langkah awal harus staff_tu.');
        $this->assertSame('{{ttd_1}}', (string) $stepsMulti[1]['signature_marker'], 'Langkah 1 harus {{ttd_1}}.');
        $this->assertSame($lecturerUid, (int) $stepsMulti[1]['approver_user_id'], 'Penandatangan 1 harus Dosen.');
        $this->assertSame('{{ttd_2}}', (string) $stepsMulti[2]['signature_marker'], 'Langkah 2 harus {{ttd_2}}.');
        $this->assertSame($structHolderUid, (int) $stepsMulti[2]['approver_user_id'], 'Penandatangan 2 harus pemegang Jabatan Struktural.');

        // C. Isolasi Antrean Staff TU (ADR-0018)
        $staffProdiAsal = $this->findActiveStaffByUnit($prodiId);
        $staffJurusan = $this->findActiveStaffByUnit($jurusanId);
        $staffProdiLain = $this->findActiveOtherProdiStaff($prodiId);

        $queueAsal = $this->runStaffApiQueue($staffProdiAsal);
        $queueIdsAsal = array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $queueAsal);
        $this->assertTrue(in_array($docIdSingle, $queueIdsAsal, true), 'Pengajuan Bebas Template 1 penandatangan harus muncul di antrean Staff TU Prodi asal.');
        $this->assertTrue(in_array($docIdMulti, $queueIdsAsal, true), 'Pengajuan Bebas Template multi-penandatangan harus muncul di antrean Staff TU Prodi asal.');

        $detailCodeAsal = $this->runStaffQueueDetailStatus($staffProdiAsal, $docIdMulti);
        $this->assertSame(200, $detailCodeAsal, 'Staff TU Prodi asal harus dapat membuka detail Pengajuan Bebas Template (HTTP 200).');

        $queueJurusan = $this->runStaffApiQueue($staffJurusan);
        $queueIdsJurusan = array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $queueJurusan);
        $this->assertTrue(!in_array($docIdMulti, $queueIdsJurusan, true), 'Pengajuan Bebas Template tidak boleh muncul di antrean Staff TU Jurusan.');
        $this->assertSame(403, $this->runStaffQueueDetailStatus($staffJurusan, $docIdMulti), 'Staff TU Jurusan harus ditolak 403 saat mengakses detail antrean Pengajuan Bebas Template.');

        if ($staffProdiLain !== null) {
            $queueLain = $this->runStaffApiQueue($staffProdiLain);
            $queueIdsLain = array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $queueLain);
            $this->assertTrue(!in_array($docIdMulti, $queueIdsLain, true), 'Pengajuan Bebas Template tidak boleh muncul di antrean Staff TU Prodi lain.');
            $this->assertSame(403, $this->runStaffQueueDetailStatus($staffProdiLain, $docIdMulti), 'Staff TU Prodi lain harus ditolak 403 saat mengakses detail antrean Pengajuan Bebas Template.');
        }

        // D. Tidak langsung masuk ke antrean Penandatangan sebelum diteruskan Staff TU
        $dosenPendingCount = (int) $this->db->query("
            SELECT COUNT(*)
            FROM documents d
            JOIN document_approval_steps das ON das.document_id = d.id AND das.step_order = d.current_step
            WHERE d.id IN ({$docIdSingle}, {$docIdMulti})
              AND d.status IN ('in_verification', 'waiting_signature')
              AND das.approver_user_id = {$lecturerUid}
        ")->fetchColumn();
        $this->assertSame(0, $dosenPendingCount, 'Pengajuan Bebas Template baru tidak boleh masuk ke antrean Penandatangan sebelum diteruskan Staff TU.');

        // E. Cakupan Buku Besar Arsip (v_buku_besar_arsip untuk route_type = 'pejabat' pada status arsip)
        $this->db->exec("UPDATE documents SET status = 'waiting_signature' WHERE id = {$docIdMulti}");
        $archiveCount = (int) $this->db->query("SELECT COUNT(*) FROM v_buku_besar_arsip WHERE document_id = {$docIdMulti}")->fetchColumn();
        $this->assertSame(1, $archiveCount, 'Pengajuan Bebas Template (route_type = pejabat) harus tercakup dalam v_buku_besar_arsip.');
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function pickDistinctStructuralAndLecturer(int $academicUnitId): array {
        $options = (new StudentProposedFlowService())->getRecipientOptions($academicUnitId);
        $this->assertTrue(!empty($options['structural_positions']), 'Harus tersedia Jabatan Struktural aktif untuk unit mahasiswa.');
        $this->assertTrue(!empty($options['lecturers']), 'Harus tersedia Dosen aktif untuk unit mahasiswa.');

        $structPos = $options['structural_positions'][0];
        $structHolderUid = (int) $structPos['approver_user_id'];
        foreach ($options['lecturers'] as $cand) {
            $candUid = (int) ($cand['user_id'] ?? $cand['id'] ?? 0);
            if ($candUid > 0 && $candUid !== $structHolderUid) {
                return [$structPos, $cand];
            }
        }
        throw new RuntimeException('Harus tersedia Dosen aktif berbeda dari pemegang jabatan struktural.');
    }

    /**
     * @return array{user_id: int, academic_unit_id: int, parent_id: int, unit_name: string}
     */
    private function findActiveProdiStudent(): array {
        $stmt = $this->db->query("
            SELECT u.id AS user_id, s.academic_unit_id, au.parent_id, au.name AS unit_name
            FROM users u
            JOIN students s ON s.user_id = u.id
            JOIN academic_units au ON au.id = s.academic_unit_id
            WHERE u.role = 'mahasiswa'
              AND u.is_active = 1
              AND au.type = 'prodi'
              AND au.is_active = 1
              AND au.parent_id IS NOT NULL
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException('Tidak ada mahasiswa aktif pada program studi untuk pengujian.');
        }
        return [
            'user_id'          => (int) $row['user_id'],
            'academic_unit_id' => (int) $row['academic_unit_id'],
            'parent_id'        => (int) $row['parent_id'],
            'unit_name'        => (string) $row['unit_name'],
        ];
    }

    private function findActiveStaffByUnit(int $unitId): int {
        $stmt = $this->db->prepare("
            SELECT u.id
            FROM users u
            JOIN staff st ON st.user_id = u.id
            WHERE u.role = 'staff_tu' AND u.is_active = 1 AND st.academic_unit_id = :uid
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $stmt->execute(['uid' => $unitId]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new RuntimeException('Tidak ditemukan Staff TU aktif untuk unit ' . $unitId);
        }
        return (int) $id;
    }

    private function findActiveOtherProdiStaff(int $excludeProdiId): ?int {
        $stmt = $this->db->prepare("
            SELECT u.id
            FROM users u
            JOIN staff st ON st.user_id = u.id
            JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.role = 'staff_tu' AND u.is_active = 1 AND au.type = 'prodi' AND st.academic_unit_id != :uid
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $stmt->execute(['uid' => $excludeProdiId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /**
     * @param array<int, array<string, mixed>> $proposedFlow
     * @return array<string, string>
     */
    private function runMahasiswaStoreExpectErrors(array $student, string $typeId, string $pdfPath, array $proposedFlow, string $title): array {
        $uid = (int) $student['user_id'];
        $unitId = (int) $student['academic_unit_id'];
        $typeExport = var_export($typeId, true);
        $pdfExport = var_export($pdfPath, true);
        $flowJsonExport = var_export(json_encode($proposedFlow, JSON_UNESCAPED_UNICODE), true);
        $titleExport = var_export($title, true);
        $size = (int) filesize($pdfPath);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'document_type_id' => {$typeExport},
    'proposed_flow'    => {$flowJsonExport},
    'title'            => {$titleExport},
    'declaration'      => '1',
    'submission_token' => '',
];
\$_FILES = [
    'document' => [
        'name'     => 'uji.pdf',
        'type'     => 'application/pdf',
        'tmp_name' => {$pdfExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('academic_unit_id', {$unitId});
\\App\\Helpers\\Session::set('role', 'mahasiswa');
\\App\\Helpers\\Session::set('user', ['id' => {$uid}, 'academic_unit_id' => {$unitId}, 'role' => 'mahasiswa']);
register_shutdown_function(static function (): void {
    echo json_encode(['form_errors' => \$_SESSION['form_errors'] ?? []], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Mahasiswa\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_lainnya_store_err_');

        if ($res['code'] !== 0) {
            throw new RuntimeException('SubmissionController::store gagal dieksekusi: ' . $res['stderr']);
        }
        $decoded = json_decode(trim($res['stdout']), true);
        return is_array($decoded) ? ($decoded['form_errors'] ?? []) : [];
    }

    /**
     * @param array<int, array<string, mixed>> $proposedFlow
     */
    private function runMahasiswaStoreSuccess(array $student, string $typeId, string $pdfPath, array $proposedFlow, string $title): int {
        $uid = (int) $student['user_id'];
        $unitId = (int) $student['academic_unit_id'];
        $typeExport = var_export($typeId, true);
        $pdfExport = var_export($pdfPath, true);
        $flowJsonExport = var_export(json_encode($proposedFlow, JSON_UNESCAPED_UNICODE), true);
        $titleExport = var_export($title, true);
        $size = (int) filesize($pdfPath);

        $res = $this->runWithUploadMock(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'document_type_id' => {$typeExport},
    'proposed_flow'    => {$flowJsonExport},
    'title'            => {$titleExport},
    'declaration'      => '1',
    'submission_token' => '',
];
\$_FILES = [
    'document' => [
        'name'     => 'uji.pdf',
        'type'     => 'application/pdf',
        'tmp_name' => {$pdfExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('academic_unit_id', {$unitId});
\\App\\Helpers\\Session::set('role', 'mahasiswa');
\\App\\Helpers\\Session::set('user', ['id' => {$uid}, 'academic_unit_id' => {$unitId}, 'role' => 'mahasiswa']);
register_shutdown_function(static function (): void {
    echo json_encode([
        'form_errors' => \$_SESSION['form_errors'] ?? [],
        'flash'       => \$_SESSION['flash'] ?? [],
    ], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Mahasiswa\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
PHP);

        if ($res['code'] !== 0) {
            throw new RuntimeException('SubmissionController::store gagal dieksekusi: ' . $res['stderr']);
        }
        $decoded = json_decode(trim($res['stdout']), true);
        $errors = is_array($decoded) ? ($decoded['form_errors'] ?? []) : [];
        if ($errors !== []) {
            throw new RuntimeException('SubmissionController::store mengembalikan error: ' . json_encode($errors, JSON_UNESCAPED_UNICODE));
        }

        $stmt = $this->db->prepare("SELECT id, file_path FROM documents WHERE title = :t ORDER BY id DESC LIMIT 1");
        $stmt->execute(['t' => $title]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException('Dokumen hasil store() tidak ditemukan di database.');
        }
        $relPath = (string) ($row['file_path'] ?? '');
        if ($relPath !== '') {
            $this->cleanupFiles[] = BASE_PATH . '/' . ltrim($relPath, '/');
            $this->cleanupFiles[] = BASE_PATH . '/public/' . ltrim($relPath, '/');
        }
        return (int) $row['id'];
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchDocumentRow(int $docId): array {
        $stmt = $this->db->prepare("
            SELECT d.*, dt.code AS doc_type_code
            FROM documents d
            JOIN document_types dt ON dt.id = d.document_type_id
            WHERE d.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $docId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException("Dokumen {$docId} tidak ditemukan.");
        }
        return $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchDocumentSteps(int $docId): array {
        $stmt = $this->db->prepare("
            SELECT * FROM document_approval_steps WHERE document_id = :id ORDER BY step_order ASC
        ");
        $stmt->execute(['id' => $docId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function runStaffApiQueue(int $staffUserId): array {
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$staffUserId}, 'role' => 'staff_tu']);
(new \\App\\Controllers\\Staff\\DocumentQueueController())->apiQueue(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_staff_queue_');
        if ($res['code'] !== 0) {
            throw new RuntimeException('apiQueue gagal: ' . $res['stderr']);
        }
        $decoded = json_decode(trim($res['stdout']), true);
        return is_array($decoded['documents'] ?? null) ? $decoded['documents'] : (is_array($decoded['data'] ?? null) ? $decoded['data'] : []);
    }

    private function runStaffQueueDetailStatus(int $staffUserId, int $docId): int {
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$staffUserId}, 'role' => 'staff_tu']);
register_shutdown_function(static function (): void {
    echo "\n__HTTP_CODE__:" . http_response_code();
});
ob_start();
(new \\App\\Controllers\\Staff\\DocumentQueueController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
ob_end_clean();
PHP, '.tmp_staff_detail_');
        if ($res['code'] !== 0) {
            throw new RuntimeException('detail gagal: ' . $res['stderr']);
        }
        if (preg_match('/__HTTP_CODE__:(\d+)/', $res['stdout'], $m)) {
            return (int) $m[1];
        }
        return 200;
    }

    /**
     * @param array<int, array<string, mixed>> $proposedFlow
     * @return array<string, mixed>
     */
    private function runMahasiswaValidateUpload(array $student, string $typeId, string $pdfPath, array $proposedFlow): array {
        $uid = (int) $student['user_id'];
        $unitId = (int) $student['academic_unit_id'];
        $typeExport = var_export($typeId, true);
        $pdfExport = var_export($pdfPath, true);
        $flowJsonExport = var_export(json_encode($proposedFlow, JSON_UNESCAPED_UNICODE), true);
        $size = (int) filesize($pdfPath);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'document_type_id' => {$typeExport},
    'proposed_flow'    => {$flowJsonExport},
];
\$_FILES = [
    'document' => [
        'name'     => 'uji.pdf',
        'type'     => 'application/pdf',
        'tmp_name' => {$pdfExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('academic_unit_id', {$unitId});
\\App\\Helpers\\Session::set('role', 'mahasiswa');
\\App\\Helpers\\Session::set('user', ['id' => {$uid}, 'academic_unit_id' => {$unitId}, 'role' => 'mahasiswa']);
(new \\App\\Controllers\\Mahasiswa\\SubmissionController())->validateUpload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_lainnya_val_');

        if ($res['code'] !== 0) {
            throw new RuntimeException('validateUpload gagal dieksekusi: ' . $res['stderr']);
        }
        $decoded = json_decode(trim($res['stdout']), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Output JSON validateUpload tidak valid: ' . $res['stdout']);
        }
        return $decoded;
    }

    /**
     * @return array{code: int, stdout: string, stderr: string}
     */
    private function runWithUploadMock(string $bodyCode): array {
        $basePath = var_export(BASE_PATH, true);
        $script = <<<PHP
<?php
namespace App\\Helpers {
    function is_uploaded_file(string \$filename): bool {
        return is_file(\$filename);
    }
    function move_uploaded_file(string \$from, string \$to): bool {
        return copy(\$from, \$to);
    }
}
namespace {
    define('BASE_PATH', {$basePath});
    require_once BASE_PATH . '/app/Helpers/functions.php';
    spl_autoload_register(static function (string \$class): void {
        \$prefixes = ['Core\\\\' => BASE_PATH . '/core/', 'App\\\\' => BASE_PATH . '/app/'];
        foreach (\$prefixes as \$prefix => \$dir) {
            \$len = strlen(\$prefix);
            if (strncmp(\$prefix, \$class, \$len) === 0) {
                \$file = \$dir . str_replace('\\\\', '/', substr(\$class, \$len)) . '.php';
                if (file_exists(\$file)) {
                    require_once \$file;
                    return;
                }
            }
        }
    });
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    {$bodyCode}
}
PHP;
        $tmpFile = BASE_PATH . '/tests/Unit/.tmp_lainnya_upload_' . uniqid() . '.php';
        file_put_contents($tmpFile, $script);
        try {
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = proc_open('php ' . escapeshellarg($tmpFile), $descriptors, $pipes, BASE_PATH);
            if (!is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan proses PHP terisolasi.');
            }
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]) ?: '';
            $stderr = stream_get_contents($pipes[2]) ?: '';
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            return ['code' => $code, 'stdout' => $stdout, 'stderr' => $stderr];
        } finally {
            @unlink($tmpFile);
        }
    }

    /**
     * @param array<int, array{text: string, x: int, y: int}> $markers
     */
    private function createPdfWithMarkers(array $markers): string {
        $tmpPdf = sys_get_temp_dir() . '/signet_lainnya_' . bin2hex(random_bytes(6)) . '.pdf';
        $streamLines = ["BT", "/F1 12 Tf"];
        foreach ($markers as $m) {
            $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $m['text']);
            $streamLines[] = sprintf("1 0 0 1 %d %d Tm (%s) Tj", (int) $m['x'], (int) $m['y'], $text);
        }
        $streamLines[] = "ET";
        $stream = implode("\n", $streamLines) . "\n";

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>",
            4 => "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        file_put_contents($tmpPdf, $pdf);
        $this->cleanupFiles[] = $tmpPdf;
        return $tmpPdf;
    }
}
