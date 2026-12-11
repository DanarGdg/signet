<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;

/**
 * Pengujian Issue 03:
 * Isolasi Subjek Pemohon Mahasiswa & Cakupan Jurusan Subjek Pemohon Dosen pada Ajukan Dokumen.
 */
class StaffSubmissionApplicantScopingTest {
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
        $results = [];
        $methods = [
            'testMahasiswaApplicantSearchAndStoreIsolationByStaffRole',
            'testDosenApplicantSearchAffiliationsNidnAndRoleSpecificSubtitle',
            'testDosenStorePersistsParentJurusanUnitAndOfficialsParity',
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

    /**
     * Mengeksekusi GET /staff/submissions/applicants dalam proses PHP terisolasi
     * dan mengembalikan array items JSON.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchApplicants(int $staffUserId, string $type, string $q = ''): array {
        $typeExport = var_export($type, true);
        $qExport    = var_export($q, true);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['type' => {$typeExport}, 'q' => {$qExport}];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\SubmissionController();
ob_start();
\$controller->applicants(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_staff_sub_app_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "Eksekusi SubmissionController::applicants gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }

        $decoded = json_decode(trim($res['stdout']), true);
        if (!is_array($decoded) || !isset($decoded['items']) || !is_array($decoded['items'])) {
            throw new RuntimeException("Respons JSON applicants() tidak valid: {$res['stdout']}");
        }

        return $decoded['items'];
    }

    /**
     * Mengeksekusi POST /staff/submissions/store dalam proses PHP terisolasi dan
     * mengembalikan form_errors sesi (saat validasi gagal).
     *
     * @param array<string, mixed> $postBody
     * @return array<string, string>
     */
    private function runStoreAndCaptureFormErrors(int $staffUserId, array $postBody): array {
        $postExport = var_export($postBody, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = {$postExport};
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode([
        'form_errors' => \$_SESSION['form_errors'] ?? [],
    ], JSON_UNESCAPED_UNICODE);
});
\$controller = new \\App\\Controllers\\Staff\\SubmissionController();
\$controller->store(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_staff_sub_store_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "Eksekusi SubmissionController::store gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }

        $decoded = json_decode(trim($res['stdout']), true);
        if (!is_array($decoded) || !isset($decoded['form_errors']) || !is_array($decoded['form_errors'])) {
            throw new RuntimeException("Output shutdown store() tidak valid: {$res['stdout']}");
        }

        return $decoded['form_errors'];
    }

    /**
     * Mengeksekusi SubmissionController::create() dengan opsional old_input sesi
     * dan mengekstrak konfigurasi JSON #ssConfig.
     *
     * @param array<string, mixed> $oldInput
     * @return array<string, mixed>
     */
    private function extractCreateConfig(int $staffUserId, array $oldInput = []): array {
        $oldExport = var_export($oldInput, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$oldInput = {$oldExport};
if (\$oldInput !== []) {
    \\App\\Helpers\\Session::set('old_input', \$oldInput);
}
\$controller = new \\App\\Controllers\\Staff\\SubmissionController();
ob_start();
\$controller->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_staff_sub_create_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "Eksekusi SubmissionController::create gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }

        if (!preg_match('/<script[^>]*id="ssConfig"[^>]*>(.*?)<\/script>/si', $res['stdout'], $m)) {
            throw new RuntimeException('Script #ssConfig tidak ditemukan pada HTML Ajukan Dokumen.');
        }

        $cfg = json_decode(trim($m[1]), true);
        if (!is_array($cfg)) {
            throw new RuntimeException('JSON #ssConfig tidak valid.');
        }

        return $cfg;
    }

    /**
     * Membuat berkas PDF minimal sementara untuk pengujian store() melalui prefilled_file_path.
     *
     * @return string path relatif terhadap BASE_PATH
     */
    private function createTempPdfFixture(): string {
        $relDir = 'storage/uploads/tmp_test_issue03';
        $absDir = BASE_PATH . '/' . $relDir;
        if (!is_dir($absDir) && !mkdir($absDir, 0755, true) && !is_dir($absDir)) {
            throw new RuntimeException('Gagal membuat direktori fixture PDF sementara.');
        }
        $relPath = $relDir . '/fixture_' . uniqid() . '.pdf';
        $absPath = BASE_PATH . '/' . $relPath;
        $stream = "BT\n/F1 12 Tf\n72 720 Td\n(Dokumen Uji {{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}) Tj\nET\n";
        $len = strlen($stream);
        $minimalPdf = "%PDF-1.4\n"
            . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            . "4 0 obj << /Length {$len} >> stream\n{$stream}endstream endobj\n"
            . "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";
        $xrefPos = strlen($minimalPdf);
        $minimalPdf .= "xref\n0 6\n"
            . "0000000000 65535 f \n"
            . "0000000009 00000 n \n"
            . "0000000058 00000 n \n"
            . "0000000115 00000 n \n"
            . "0000000241 00000 n \n"
            . "0000000350 00000 n \n"
            . "trailer << /Size 6 /Root 1 0 R >>\n"
            . "startxref\n{$xrefPos}\n%%EOF\n";
        file_put_contents($absPath, $minimalPdf);
        return $relPath;
    }

    /**
     * Menghapus dokumen uji beserta berkas fisik dan audit_logs-nya (ADR-0012 maintenance mode).
     *
     * @param int[] $documentIds
     */
    private function cleanupCreatedDocuments(array $documentIds): void {
        if ($documentIds === []) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($documentIds), '?'));
        $fileStmt = $this->db->prepare("SELECT file_path FROM document_versions WHERE document_id IN ({$placeholders})");
        $fileStmt->execute($documentIds);
        $storedPaths = $fileStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        $this->db->beginTransaction();
        try {
            $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
            $this->db->exec("SET LOCAL signet.audit_logged = '1'");
            $this->db->prepare("UPDATE permintaan_dosen SET related_document_id = NULL WHERE related_document_id IN ({$placeholders})")->execute($documentIds);
            $this->db->prepare("DELETE FROM audit_logs WHERE document_id IN ({$placeholders})")->execute($documentIds);
            $this->db->prepare("DELETE FROM notifications WHERE document_id IN ({$placeholders})")->execute($documentIds);
            $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id IN ({$placeholders})")->execute($documentIds);
            $this->db->prepare("DELETE FROM document_versions WHERE document_id IN ({$placeholders})")->execute($documentIds);
            $this->db->prepare("DELETE FROM documents WHERE id IN ({$placeholders})")->execute($documentIds);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        foreach ($storedPaths as $relPath) {
            $clean = ltrim(str_replace('\\', '/', (string) $relPath), '/');
            if ($clean === '') {
                continue;
            }
            foreach ([BASE_PATH . '/' . $clean, BASE_PATH . '/public/' . $clean] as $absFile) {
                if (is_file($absFile)) {
                    @unlink($absFile);
                    @rmdir(dirname($absFile));
                }
            }
        }
    }

    private function findDocumentTypeIdByCode(string $code): int {
        $stmt = $this->db->prepare('SELECT id FROM document_types WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Jenis Dokumen dengan kode '{$code}' tidak ditemukan di basis data.");
        }
        return (int) $id;
    }

    private function assertStoreApplicantDecision(
        int $staffUserId,
        int $documentTypeId,
        string $subjectType,
        int $applicantId,
        bool $shouldBeRejected,
        string $scenarioLabel
    ): void {
        $uniqueTitle = 'Uji Validasi Pemohon Issue 03 ' . uniqid();
        $errors = $this->runStoreAndCaptureFormErrors($staffUserId, [
            'title'            => $uniqueTitle,
            'subject_type'     => $subjectType,
            'applicant_id'     => (string) $applicantId,
            'document_type_id' => (string) $documentTypeId,
            'declaration'      => '1',
            'route_steps'      => '[]',
        ]);

        $docCountStmt = $this->db->prepare('SELECT COUNT(*) FROM documents WHERE title = ?');
        $docCountStmt->execute([$uniqueTitle]);
        if ((int) $docCountStmt->fetchColumn() !== 0) {
            throw new RuntimeException("Skenario '{$scenarioLabel}' tidak boleh menyisipkan baris ke tabel documents.");
        }

        $applicantError = $errors['applicant_id'] ?? null;
        if ($shouldBeRejected) {
            if (!is_string($applicantError) || trim($applicantError) === '') {
                throw new RuntimeException(
                    "Skenario '{$scenarioLabel}' (staff {$staffUserId}, {$subjectType} {$applicantId}) harus ditolak pada validasi applicant_id."
                );
            }
        } elseif ($applicantError !== null) {
            throw new RuntimeException(
                "Skenario '{$scenarioLabel}' (staff {$staffUserId}, {$subjectType} {$applicantId}) seharusnya diterima, tetapi ditolak: '{$applicantError}'."
            );
        }
    }

    public function testMahasiswaApplicantSearchAndStoreIsolationByStaffRole(): void {
        $skAktifId = $this->findDocumentTypeIdByCode('SK-AKTIF');

        // 1. Staff TU Program Studi TI (user 1002, unit 2): hanya mahasiswa aktif prodi TI
        $suffix = substr(bin2hex(random_bytes(4)), 0, 8);
        $inactiveEmail = "test.mhs.off.{$suffix}@stu.pnj.ac.id";
        $inactiveNim   = '433299' . substr(preg_replace('/\D/', '', uniqid('', true)) ?: '1234', 0, 4);
        $insUser = $this->db->prepare("INSERT INTO users (email, password, role, is_active) VALUES (?, 'hash_test_only', 'mahasiswa', 0) RETURNING id");
        $insUser->execute([$inactiveEmail]);
        $inactiveStudentUserId = (int) $insUser->fetchColumn();
        $insStud = $this->db->prepare("INSERT INTO students (user_id, nim, name, academic_unit_id) VALUES (?, ?, ?, 2) RETURNING id");
        $insStud->execute([$inactiveStudentUserId, $inactiveNim, "Mahasiswa Uji Nonaktif {$suffix}"]);
        $inactiveStudentId = (int) $insStud->fetchColumn();

        try {
            $prodiTiItems = $this->fetchApplicants(1002, 'mahasiswa', '');
            $prodiTiUserIds = array_map(static fn(array $r): int => (int) $r['user_id'], $prodiTiItems);
            if (!in_array(1, $prodiTiUserIds, true) || !in_array(4002, $prodiTiUserIds, true)) {
                throw new RuntimeException('Pencarian Mahasiswa Staff TU Program Studi TI harus memuat mahasiswa prodi TI (user 1 & 4002).');
            }
            if (in_array($inactiveStudentUserId, $prodiTiUserIds, true) || $this->fetchApplicants(1002, 'mahasiswa', $inactiveNim) !== []) {
                throw new RuntimeException('Pencarian Mahasiswa Staff TU Program Studi TI tidak boleh memuat mahasiswa nonaktif di prodi sendiri.');
            }
            foreach ($prodiTiItems as $item) {
                if ((int) ($item['academic_unit_id'] ?? 0) !== 2) {
                    throw new RuntimeException(
                        "Pencarian Mahasiswa Staff TU Program Studi TI membocorkan mahasiswa luar prodi TI: {$item['name']} (unit {$item['academic_unit_id']})."
                    );
                }
            }

            // Cari mahasiswa prodi saudara (TMD 4003, RKS 4005) & jurusan lain (JTM 4201) -> harus kosong
            if ($this->fetchApplicants(1002, 'mahasiswa', 'Dimas Aditya') !== []) {
                throw new RuntimeException('Staff TU Program Studi TI tidak boleh menemukan mahasiswa prodi saudara (TMD).');
            }
            if ($this->fetchApplicants(1002, 'mahasiswa', '202400501') !== []) {
                throw new RuntimeException('Staff TU Program Studi TI tidak boleh menemukan mahasiswa prodi saudara (RKS) lewat NIM.');
            }
            if ($this->fetchApplicants(1002, 'mahasiswa', 'Bayu Wicaksono') !== []) {
                throw new RuntimeException('Staff TU Program Studi TI tidak boleh menemukan mahasiswa jurusan lain (JTM).');
            }

            // Validasi store() sisi server untuk Staff TU Program Studi TI
            $this->assertStoreApplicantDecision(1002, $skAktifId, 'mahasiswa', 1, false, 'Staff TU Program Studi TI -> Mahasiswa prodi sendiri (TI)');
            $this->assertStoreApplicantDecision(1002, $skAktifId, 'mahasiswa', $inactiveStudentUserId, true, 'Staff TU Program Studi TI -> Mahasiswa nonaktif di prodi sendiri');
            $this->assertStoreApplicantDecision(1002, $skAktifId, 'mahasiswa', 4003, true, 'Staff TU Program Studi TI -> Mahasiswa prodi saudara (TMD)');
            $this->assertStoreApplicantDecision(1002, $skAktifId, 'mahasiswa', 4005, true, 'Staff TU Program Studi TI -> Mahasiswa prodi saudara (RKS)');
            $this->assertStoreApplicantDecision(1002, $skAktifId, 'mahasiswa', 4201, true, 'Staff TU Program Studi TI -> Mahasiswa jurusan lain (JTM)');

            // 2. Staff TU Jurusan JTIK (user 1001, unit 1): seluruh prodi di bawah JTIK, menolak jurusan lain
            $jurusanJtikItems = $this->fetchApplicants(1001, 'mahasiswa', '');
            $jtikStudentIds = array_map(static fn(array $r): int => (int) $r['user_id'], $jurusanJtikItems);
            foreach ([1, 4003, 4004, 4005, 4006] as $expectedStudentUserId) {
                if (!in_array($expectedStudentUserId, $jtikStudentIds, true)) {
                    throw new RuntimeException(
                        "Pencarian Mahasiswa Staff TU Jurusan JTIK harus memuat mahasiswa user_id={$expectedStudentUserId}."
                    );
                }
            }
            if (in_array($inactiveStudentUserId, $jtikStudentIds, true)) {
                throw new RuntimeException('Pencarian Mahasiswa Staff TU Jurusan JTIK tidak boleh memuat mahasiswa nonaktif.');
            }
            foreach ($jurusanJtikItems as $item) {
                if (!in_array((int) ($item['academic_unit_id'] ?? 0), [1, 2, 3, 4, 5, 6], true)) {
                    throw new RuntimeException(
                        "Pencarian Mahasiswa Staff TU Jurusan JTIK membocorkan mahasiswa luar jurusan: {$item['name']} (unit {$item['academic_unit_id']})."
                    );
                }
            }
            if ($this->fetchApplicants(1001, 'mahasiswa', 'Bayu Wicaksono') !== []) {
                throw new RuntimeException('Staff TU Jurusan JTIK tidak boleh menemukan mahasiswa jurusan lain (JTM).');
            }

            // Validasi store() sisi server untuk Staff TU Jurusan JTIK
            $this->assertStoreApplicantDecision(1001, $skAktifId, 'mahasiswa', 1, false, 'Staff TU Jurusan JTIK -> Mahasiswa prodi TI');
            $this->assertStoreApplicantDecision(1001, $skAktifId, 'mahasiswa', 4005, false, 'Staff TU Jurusan JTIK -> Mahasiswa prodi RKS');
            $this->assertStoreApplicantDecision(1001, $skAktifId, 'mahasiswa', $inactiveStudentUserId, true, 'Staff TU Jurusan JTIK -> Mahasiswa nonaktif');
            $this->assertStoreApplicantDecision(1001, $skAktifId, 'mahasiswa', 4201, true, 'Staff TU Jurusan JTIK -> Mahasiswa jurusan lain (JTM)');

            // 3. Cross-jurusan: Staff TU Program Studi Teknik Mesin (user 1201, unit 201) & Staff TU Jurusan JTM (user 1101, unit 101)
            $prodiTmItems = $this->fetchApplicants(1201, 'mahasiswa', '');
            $prodiTmIds = array_map(static fn(array $r): int => (int) $r['user_id'], $prodiTmItems);
            if (!in_array(4201, $prodiTmIds, true)) {
                throw new RuntimeException('Pencarian Mahasiswa Staff TU Program Studi Teknik Mesin harus memuat mahasiswa prodi sendiri (4201).');
            }
            if (in_array(4202, $prodiTmIds, true) || in_array(1, $prodiTmIds, true)) {
                throw new RuntimeException('Pencarian Mahasiswa Staff TU Program Studi Teknik Mesin tidak boleh memuat mahasiswa prodi saudara (D3-TKE) maupun JTIK.');
            }

            $jurusanJtmItems = $this->fetchApplicants(1101, 'mahasiswa', '');
            $jurusanJtmIds = array_map(static fn(array $r): int => (int) $r['user_id'], $jurusanJtmItems);
            if (!in_array(4201, $jurusanJtmIds, true) || !in_array(4202, $jurusanJtmIds, true)) {
                throw new RuntimeException('Pencarian Mahasiswa Staff TU Jurusan JTM harus memuat seluruh mahasiswa prodi di bawah JTM (4201 & 4202).');
            }
            if (in_array(1, $jurusanJtmIds, true)) {
                throw new RuntimeException('Pencarian Mahasiswa Staff TU Jurusan JTM tidak boleh memuat mahasiswa JTIK.');
            }
        } finally {
            $this->db->prepare('DELETE FROM students WHERE id = ?')->execute([$inactiveStudentId]);
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$inactiveStudentUserId]);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function indexByUserIdWithoutDuplicates(array $items, string $context): array {
        $indexed = [];
        foreach ($items as $item) {
            $uid = (int) ($item['user_id'] ?? 0);
            if (isset($indexed[$uid])) {
                throw new RuntimeException("Hasil pencarian {$context} mengandung duplikasi user_id={$uid} ({$item['name']}).");
            }
            $indexed[$uid] = $item;
        }
        return $indexed;
    }

    public function testDosenApplicantSearchAffiliationsNidnAndRoleSpecificSubtitle(): void {
        // Tambahkan sementara afiliasi sekunder lintas jurusan (Ir. Gatot Subroto, lecturer_id=2201, homebase unit 201 Teknik Mesin)
        // ke unit JTIK (unit 1) untuk memverifikasi cakupan lecturer_affiliations sekaligus anti-duplikasi.
        $insertAffil = $this->db->prepare("
            INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
            VALUES (2201, ?, 0)
            ON CONFLICT (lecturer_id, academic_unit_id) DO NOTHING
        ");
        $insertAffil->execute([1]);

        // Tambahkan juga 1 dosen sementara aktif dengan NIDN alfanumerik huruf campur dan 1 dosen nonaktif di JTIK
        $suffix = substr(bin2hex(random_bytes(4)), 0, 8);
        $activeUserEmail   = "test.dosen.nidn.{$suffix}@pnj.ac.id";
        $inactiveUserEmail = "test.dosen.off.{$suffix}@pnj.ac.id";
        $mixedNidn         = "NIDN-Ab{$suffix}";
        $activeNip         = '19999901' . substr(preg_replace('/\D/', '', uniqid('', true)) ?: '1234567890', 0, 10);
        $inactiveNip       = '19999902' . substr(preg_replace('/\D/', '', uniqid('', true)) ?: '0987654321', 0, 10);

        $insertUser = $this->db->prepare("
            INSERT INTO users (email, password, role, is_active)
            VALUES (?, 'hash_test_only', 'dosen', ?)
            RETURNING id
        ");
        $insertUser->execute([$activeUserEmail, 1]);
        $tempActiveUserId = (int) $insertUser->fetchColumn();
        $insertUser->execute([$inactiveUserEmail, 0]);
        $tempInactiveUserId = (int) $insertUser->fetchColumn();

        $insertLecturer = $this->db->prepare("
            INSERT INTO lecturers (user_id, nip, nidn, name, academic_unit_id, position)
            VALUES (?, ?, ?, ?, ?, 'Dosen Pengajar')
            RETURNING id
        ");
        $insertLecturer->execute([$tempActiveUserId, $activeNip, $mixedNidn, "Dr. Uji NIDN {$suffix}", 1]);
        $tempActiveLecturerId = (int) $insertLecturer->fetchColumn();
        $insertLecturer->execute([$tempInactiveUserId, $inactiveNip, "OFF{$suffix}", "Dr. Uji Nonaktif {$suffix}", 1]);
        $tempInactiveLecturerId = (int) $insertLecturer->fetchColumn();

        try {
            // 1. Staff TU Program Studi TI (user 1002): melihat seluruh dosen JTIK + terafiliasi, tanpa duplikasi, subtitle = Jurusan induk
            $prodiItems = $this->fetchApplicants(1002, 'dosen', '');
            $prodiByUid = $this->indexByUserIdWithoutDuplicates($prodiItems, 'Dosen Staff TU Program Studi TI');

            foreach ([4, 3, 2003, 2005, 2201, $tempActiveUserId] as $expectedUid) {
                if (!isset($prodiByUid[$expectedUid])) {
                    throw new RuntimeException(
                        "Dropdown Dosen Staff TU Program Studi TI harus memuat user_id={$expectedUid}."
                    );
                }
            }
            if (isset($prodiByUid[2101])) {
                throw new RuntimeException('Dropdown Dosen Staff TU Program Studi TI tidak boleh memuat dosen JTM tanpa afiliasi (user_id=2101).');
            }
            if (isset($prodiByUid[$tempInactiveUserId])) {
                throw new RuntimeException('Dropdown Dosen Staff TU Program Studi TI tidak boleh memuat dosen nonaktif.');
            }
            // Validasi store() sisi server juga menolak dosen nonaktif dalam jurusan
            $skAktifId = $this->findDocumentTypeIdByCode('SK-AKTIF');
            $this->assertStoreApplicantDecision(
                1002,
                $skAktifId,
                'dosen',
                $tempInactiveUserId,
                true,
                'Staff TU Program Studi TI -> Dosen nonaktif dalam jurusan'
            );
            $this->assertStoreApplicantDecision(
                1001,
                $skAktifId,
                'dosen',
                $tempInactiveUserId,
                true,
                'Staff TU Jurusan JTIK -> Dosen nonaktif dalam jurusan'
            );

            // Cek subtitle untuk Staff TU Program Studi TI: wajib menampilkan nama Jurusan induk
            $expectedProdiMeta = [
                4    => '197905042006041002 — Jurusan Teknik Informatika dan Komputer',
                3    => '197300781002045008 — Jurusan Teknik Informatika dan Komputer',
                2003 => '198001012005012003 — Jurusan Teknik Informatika dan Komputer',
                2201 => '197701012002121201 — Jurusan Teknik Informatika dan Komputer',
            ];
            foreach ($expectedProdiMeta as $uid => $expectedMeta) {
                if (($prodiByUid[$uid]['meta'] ?? '') !== $expectedMeta) {
                    throw new RuntimeException(
                        "Subtitle Dosen user_id={$uid} untuk Staff TU Program Studi TI diharapkan '{$expectedMeta}', didapat '" . ($prodiByUid[$uid]['meta'] ?? '') . "'."
                    );
                }
            }

            // 2. Staff TU Jurusan JTIK (user 1001): daftar dosen setara, tetapi subtitle menampilkan nama Unit Akademik asli masing-masing dosen
            $jurusanItems = $this->fetchApplicants(1001, 'dosen', '');
            $jurusanByUid = $this->indexByUserIdWithoutDuplicates($jurusanItems, 'Dosen Staff TU Jurusan JTIK');

            foreach ([4, 3, 2003, 2005, 2201, $tempActiveUserId] as $expectedUid) {
                if (!isset($jurusanByUid[$expectedUid])) {
                    throw new RuntimeException(
                        "Dropdown Dosen Staff TU Jurusan JTIK harus memuat user_id={$expectedUid}."
                    );
                }
            }
            if (isset($jurusanByUid[2101]) || isset($jurusanByUid[$tempInactiveUserId])) {
                throw new RuntimeException('Dropdown Dosen Staff TU Jurusan JTIK tidak boleh memuat dosen JTM tanpa afiliasi atau dosen nonaktif.');
            }

            $expectedJurusanMeta = [
                4    => '197905042006041002 — Jurusan Teknik Informatika dan Komputer',
                3    => '197300781002045008 — Jurusan Teknik Informatika dan Komputer',
                2003 => '198001012005012003 — Jurusan Teknik Informatika dan Komputer',
                2005 => '199408202022031009 — Jurusan Teknik Informatika dan Komputer',
                2201 => '197701012002121201 — Jurusan Teknik Mesin',
            ];
            foreach ($expectedJurusanMeta as $uid => $expectedMeta) {
                if (($jurusanByUid[$uid]['meta'] ?? '') !== $expectedMeta) {
                    throw new RuntimeException(
                        "Subtitle Dosen user_id={$uid} untuk Staff TU Jurusan JTIK diharapkan '{$expectedMeta}', didapat '" . ($jurusanByUid[$uid]['meta'] ?? '') . "'."
                    );
                }
            }

            // 3. Pencarian case-insensitive: Nama, NIP, dan NIDN
            $byName = $this->fetchApplicants(1002, 'dosen', 'mira ROSALINA');
            if (count($byName) !== 1 || (int) $byName[0]['user_id'] !== 2003) {
                throw new RuntimeException('Pencarian Dosen dengan nama tidak peka huruf besar/kecil gagal menemukan Mira Rosalina.');
            }
            $byNip = $this->fetchApplicants(1002, 'dosen', '198001012005012003');
            if (count($byNip) !== 1 || (int) $byNip[0]['user_id'] !== 2003) {
                throw new RuntimeException('Pencarian Dosen dengan NIP gagal menemukan Mira Rosalina.');
            }
            $byNidnNumeric = $this->fetchApplicants(1002, 'dosen', '0001018003');
            if (count($byNidnNumeric) !== 1 || (int) $byNidnNumeric[0]['user_id'] !== 2003) {
                throw new RuntimeException('Pencarian Dosen dengan NIDN gagal menemukan Mira Rosalina (NIDN 0001018003).');
            }
            $byNidnMixedCase = $this->fetchApplicants(1001, 'dosen', strtolower($mixedNidn));
            if (count($byNidnMixedCase) !== 1 || (int) $byNidnMixedCase[0]['user_id'] !== $tempActiveUserId) {
                throw new RuntimeException('Pencarian Dosen dengan NIDN tidak peka huruf besar/kecil gagal menemukan dosen uji.');
            }

            // 4. Cross-jurusan: Staff TU Program Studi Teknik Mesin (1201) vs Staff TU Jurusan JTM (1101)
            $jtmProdiByUid = $this->indexByUserIdWithoutDuplicates(
                $this->fetchApplicants(1201, 'dosen', ''),
                'Dosen Staff TU Program Studi Teknik Mesin'
            );
            $jtmJurusanByUid = $this->indexByUserIdWithoutDuplicates(
                $this->fetchApplicants(1101, 'dosen', ''),
                'Dosen Staff TU Jurusan JTM'
            );
            if (!isset($jtmProdiByUid[2202]) || ($jtmProdiByUid[2202]['meta'] ?? '') !== '197802022003121202 — Jurusan Teknik Mesin') {
                throw new RuntimeException('Staff TU Program Studi Teknik Mesin harus melihat dosen D3-TKE dengan subtitle Jurusan Teknik Mesin.');
            }
            if (!isset($jtmJurusanByUid[2202]) || ($jtmJurusanByUid[2202]['meta'] ?? '') !== '197802022003121202 — Jurusan Teknik Mesin') {
                throw new RuntimeException('Staff TU Jurusan JTM harus melihat dosen D3-TKE dengan subtitle Jurusan Teknik Mesin.');
            }
            if (isset($jtmProdiByUid[2003]) || isset($jtmJurusanByUid[2003])) {
                throw new RuntimeException('Staff TU JTM tidak boleh melihat dosen JTIK yang tidak terafiliasi ke JTM.');
            }
        } finally {
            $delAffil = $this->db->prepare('DELETE FROM lecturer_affiliations WHERE lecturer_id = 2201 AND academic_unit_id IN (1, 2) AND is_primary = 0');
            $delAffil->execute();
            $delLect = $this->db->prepare('DELETE FROM lecturers WHERE id IN (?, ?)');
            $delLect->execute([$tempActiveLecturerId, $tempInactiveLecturerId]);
            $delUser = $this->db->prepare('DELETE FROM users WHERE id IN (?, ?)');
            $delUser->execute([$tempActiveUserId, $tempInactiveUserId]);
        }
    }

    public function testDosenStorePersistsParentJurusanUnitAndOfficialsParity(): void {
        $skAktifId = $this->findDocumentTypeIdByCode('SK-AKTIF');
        $tempPdfRel = $this->createTempPdfFixture();
        $createdDocIds = [];

        // Buat tiket Permintaan Dosen JTIK sementara agar prefilled_file_path sah sesuai validasi kepemilikan lampiran
        $fixtureReqCode = 'PMT-TEST-SCOPE-' . strtoupper(bin2hex(random_bytes(3)));
        $stmtTicket = $this->db->prepare("
            INSERT INTO permintaan_dosen (request_code, title, document_type_id, requester_id, target_academic_unit_id, purpose, status, created_at, updated_at)
            VALUES (:code, 'Tiket Fixture Scoping Applicant', :dt, 3, 1, 'Uji otomatis scoping pemohon', 'baru', NOW(), NOW())
            RETURNING id
        ");
        $stmtTicket->execute(['code' => $fixtureReqCode, 'dt' => $skAktifId]);
        $fixtureTicketId = (int) $stmtTicket->fetchColumn();
        $this->db->prepare("
            INSERT INTO lampiran_permintaan_dosen (request_id, file_name, file_path, file_size, file_type, uploaded_at)
            VALUES (:rid, :fname, :fpath, :fsize, 'pdf', NOW())
        ")->execute([
            'rid'   => $fixtureTicketId,
            'fname' => basename($tempPdfRel),
            'fpath' => $tempPdfRel,
            'fsize' => (int) filesize(BASE_PATH . '/' . $tempPdfRel),
        ]);

        // Tambahkan afiliasi sementara dosen JTM (lecturer_id=2201, user_id=2201) ke JTIK (unit 1)
        $this->db->prepare("
            INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
            VALUES (2201, 1, 0)
            ON CONFLICT (lecturer_id, academic_unit_id) DO NOTHING
        ")->execute();

        try {
            // 1. Tolak dosen dari jurusan lain tanpa afiliasi (user_id=2101, JTM)
            //    serta tolak ID non-user_id yang hanya cocok lecturers.id=1 (users.id=1 adalah Mahasiswa, bukan Dosen)
            $this->assertStoreApplicantDecision(1002, $skAktifId, 'dosen', 2101, true, 'Staff TU Program Studi TI -> Dosen JTM tanpa afiliasi');
            $this->assertStoreApplicantDecision(1001, $skAktifId, 'dosen', 2101, true, 'Staff TU Jurusan JTIK -> Dosen JTM tanpa afiliasi');
            $this->assertStoreApplicantDecision(1002, $skAktifId, 'dosen', 1, true, 'Staff TU Program Studi TI -> applicant_id=1 bukan user_id dosen');

            // 2. Kesetaraan pilihan pejabat Alur Dokumen antara Staff TU Program Studi TI (1002) dan Staff TU Jurusan JTIK (1001)
            $prodiCfg   = $this->extractCreateConfig(1002, ['subject_type' => 'dosen', 'applicant_id' => 2003]);
            $jurusanCfg = $this->extractCreateConfig(1001, ['subject_type' => 'dosen', 'applicant_id' => 2003]);

            $prodiPosIds = array_map(static fn(array $p): int => (int) $p['id'], $prodiCfg['positions'] ?? []);
            $jurusanPosIds = array_map(static fn(array $p): int => (int) $p['id'], $jurusanCfg['positions'] ?? []);
            sort($prodiPosIds);
            sort($jurusanPosIds);

            if ($prodiPosIds === [] || $prodiPosIds !== $jurusanPosIds) {
                throw new RuntimeException(
                    'Daftar pilihan pejabat Alur Dokumen antara Staff TU Program Studi TI dan Staff TU Jurusan JTIK harus setara (seluruh pejabat satu Jurusan induk).'
                );
            }
            if (!in_array(2, $prodiPosIds, true) || !in_array(2003, $prodiPosIds, true) || !in_array(2005, $prodiPosIds, true)) {
                throw new RuntimeException('Daftar pejabat Alur Dokumen Staff TU Program Studi TI harus mencakup Kajur JTIK (2) dan Kaprodi lintas prodi dalam JTIK (2003, 2005).');
            }
            if (in_array(2101, $prodiPosIds, true)) {
                throw new RuntimeException('Daftar pejabat Alur Dokumen JTIK tidak boleh mencakup pejabat JTM (2101).');
            }

            // Cek konsistensi meta selectedApplicant saat form create() di-prefill untuk Dosen
            if (($prodiCfg['applicant']['meta'] ?? '') !== '198001012005012003 — Jurusan Teknik Informatika dan Komputer') {
                throw new RuntimeException(
                    'Prefill selectedApplicant.meta untuk Staff TU Program Studi TI harus menampilkan nama Jurusan induk, didapat: '
                    . var_export($prodiCfg['applicant']['meta'] ?? null, true)
                );
            }
            if (($jurusanCfg['applicant']['meta'] ?? '') !== '198001012005012003 — Jurusan Teknik Informatika dan Komputer') {
                throw new RuntimeException(
                    'Prefill selectedApplicant.meta untuk Staff TU Jurusan JTIK harus menampilkan Jurusan homebase dosen, didapat: '
                    . var_export($jurusanCfg['applicant']['meta'] ?? null, true)
                );
            }

            $syncFixtureTicketRequester = function (int $requesterUid) use ($fixtureTicketId): void {
                $this->db->prepare("
                    UPDATE permintaan_dosen
                    SET requester_id = ?, status = 'baru', related_document_id = NULL
                    WHERE id = ?
                ")->execute([$requesterUid, $fixtureTicketId]);
            };

            // 3. Simpan nyata atas nama Dosen prodi saudara (Mira Rosalina, user 2003, homebase unit 3 TMD)
            //    oleh Staff TU Program Studi TI (1002), dengan langkah alur memakai pejabat prodi saudara (2005) & Kajur (2)
            $syncFixtureTicketRequester(2003);
            $createdDocIds[] = $this->storeAndAssertPersistedApplicant(
                1002,
                $skAktifId,
                'dosen',
                2003,
                json_encode([['position_id' => 2005, 'action' => 'approve'], ['position_id' => 2, 'action' => 'sign']]),
                $tempPdfRel,
                $fixtureTicketId,
                'dosen',
                2003,
                1,
                'Dosen prodi saudara oleh Staff TU Program Studi TI'
            );

            // 4. Simpan nyata atas nama Dosen user_id=3 (Bambang Warsuta, lecturers.id=1) yang bertabrakan dengan lecturers.id=3 (Dr. Budi Santoso)
            $syncFixtureTicketRequester(3);
            $createdDocIds[] = $this->storeAndAssertPersistedApplicant(
                1002,
                $skAktifId,
                'dosen',
                3,
                json_encode([['position_id' => 2, 'action' => 'sign']]),
                $tempPdfRel,
                $fixtureTicketId,
                'dosen',
                3,
                1,
                'Dosen Bambang Warsuta (user_id=3) tanpa salah resolusi ke lecturers.id=3'
            );

            // 5. Simpan nyata atas nama Dosen terafiliasi sekunder (Ir. Gatot Subroto, user 2201, homebase unit 201 JTM)
            //    oleh Staff TU Jurusan JTIK (1001) -> tersimpan pada Jurusan induk JTIK (1)
            $syncFixtureTicketRequester(2201);
            $createdDocIds[] = $this->storeAndAssertPersistedApplicant(
                1001,
                $skAktifId,
                'dosen',
                2201,
                json_encode([['position_id' => 2, 'action' => 'sign']]),
                $tempPdfRel,
                $fixtureTicketId,
                'dosen',
                2201,
                1,
                'Dosen terafiliasi sekunder oleh Staff TU Jurusan JTIK'
            );

            // 6. Simpan nyata atas nama Mahasiswa prodi RKS (4005) oleh Staff TU Jurusan JTIK (1001)
            //    -> mempertahankan applicant_academic_unit_id prodi asli mahasiswa (5 = RKS) tanpa menautkan tiket permintaan dosen
            $staffSubModel = new \App\Models\StaffSubmission();
            $jtikJurusanCtx = $staffSubModel->staffContext(1001);
            $studentApplicant = $jtikJurusanCtx !== null
                ? $staffSubModel->findApplicant(4005, 'mahasiswa', $staffSubModel->applicantScopeForContext($jtikJurusanCtx, 'mahasiswa'))
                : null;
            if ($studentApplicant === null) {
                throw new RuntimeException('Mahasiswa RKS (4005) harus ditemukan dalam cakupan Staff TU Jurusan JTIK.');
            }
            $mhsTitle = 'Uji Simpan Issue 03 ' . uniqid();
            $mhsCreated = $staffSubModel->createDocument([
                'title'                      => $mhsTitle,
                'subject'                    => null,
                'document_type_id'           => $skAktifId,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => (int) $studentApplicant['user_id'],
                'applicant_academic_unit_id' => (int) $studentApplicant['academic_unit_id'],
                'route_type'                 => 'pejabat',
                'status'                     => 'waiting_signature',
                'current_step'               => 1,
                'notes'                      => null,
                'submitter_user_id'          => 1001,
            ], [
                [
                    'approver_user_id' => 4,
                    'role_label'       => 'Kajur',
                    'role_type'        => 'penandatangan',
                    'action_type'      => 'sign',
                ],
            ], [
                'file_path' => $tempPdfRel,
                'file_size' => (int) filesize(BASE_PATH . '/' . $tempPdfRel),
                'note'      => 'Pengajuan Staff TU atas nama Mahasiswa',
            ]);
            if ($mhsCreated === null) {
                throw new RuntimeException("Penyimpanan skenario 'Mahasiswa RKS oleh Staff TU Jurusan JTIK' gagal.");
            }
            $mhsDoc = $this->findDocumentByTitle($mhsTitle);
            if ((string) $mhsDoc['applicant_type'] !== 'mahasiswa'
                || (int) $mhsDoc['applicant_user_id'] !== 4005
                || (int) $mhsDoc['applicant_academic_unit_id'] !== 5) {
                throw new RuntimeException(
                    "Skenario 'Mahasiswa RKS oleh Staff TU Jurusan JTIK' diharapkan menyimpan applicant_type=mahasiswa, applicant_user_id=4005, applicant_academic_unit_id=5, didapat: "
                    . json_encode($mhsDoc)
                );
            }
            $createdDocIds[] = (int) $mhsDoc['id'];
        } finally {
            $this->cleanupCreatedDocuments($createdDocIds);
            $this->db->prepare('DELETE FROM lampiran_permintaan_dosen WHERE request_id = ?')->execute([$fixtureTicketId]);
            $this->db->prepare('DELETE FROM permintaan_dosen WHERE id = ?')->execute([$fixtureTicketId]);
            $this->db->prepare('DELETE FROM lecturer_affiliations WHERE lecturer_id = 2201 AND academic_unit_id = 1 AND is_primary = 0')->execute();
            $absTempPdf = BASE_PATH . '/' . $tempPdfRel;
            if (is_file($absTempPdf)) {
                @unlink($absTempPdf);
            }
            @rmdir(dirname($absTempPdf));
        }
    }

    private function storeAndAssertPersistedApplicant(
        int $staffUserId,
        int $documentTypeId,
        string $subjectType,
        int $applicantId,
        string $routeStepsJson,
        string $tempPdfRel,
        int $fromRequestId,
        string $expectedApplicantType,
        int $expectedApplicantUserId,
        int $expectedAcademicUnitId,
        string $scenarioLabel
    ): int {
        $title = 'Uji Simpan Issue 03 ' . uniqid();
        $errors = $this->runStoreAndCaptureFormErrors($staffUserId, [
            'title'               => $title,
            'subject_type'        => $subjectType,
            'applicant_id'        => (string) $applicantId,
            'document_type_id'    => (string) $documentTypeId,
            'declaration'         => '1',
            'route_steps'         => $routeStepsJson,
            'from_request_id'     => (string) $fromRequestId,
            'prefilled_file_path' => $tempPdfRel,
        ]);
        if ($errors !== []) {
            throw new RuntimeException("Penyimpanan skenario '{$scenarioLabel}' gagal: " . json_encode($errors));
        }

        $doc = $this->findDocumentByTitle($title);
        if ((string) $doc['applicant_type'] !== $expectedApplicantType
            || (int) $doc['applicant_user_id'] !== $expectedApplicantUserId
            || (int) $doc['applicant_academic_unit_id'] !== $expectedAcademicUnitId) {
            throw new RuntimeException(
                "Skenario '{$scenarioLabel}' diharapkan menyimpan applicant_type={$expectedApplicantType}, "
                . "applicant_user_id={$expectedApplicantUserId}, applicant_academic_unit_id={$expectedAcademicUnitId}, "
                . 'didapat: ' . json_encode($doc)
            );
        }

        return (int) $doc['id'];
    }

    /** @return array<string, mixed> */
    private function findDocumentByTitle(string $title): array {
        $stmt = $this->db->prepare('SELECT id, applicant_type, applicant_user_id, applicant_academic_unit_id FROM documents WHERE title = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$title]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw new RuntimeException("Dokumen dengan judul '{$title}' tidak ditemukan di tabel documents.");
        }
        return $row;
    }
}
