<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\StaffSubmission;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;

/**
 * Pengujian Issue 02:
 * Pemisahan Konteks Cakupan Unit dan Filter Jenis Dokumen pada Ajukan Dokumen Staff TU.
 */
class StaffSubmissionContextAndDocTypeScopeTest {
    private PDO $db;
    private StaffSubmission $model;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->model = new StaffSubmission();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffContextSeparatesDocTypeStudentAndParentJurusanScopes',
            'testCreateDropdownForStaffProgramStudiShowsOwnProdiParentJurusanAndGlobalPejabatOnly',
            'testCreateDropdownForStaffJurusanAndCrossJurusanRespectsUnitAndPejabatCategory',
            'testStoreRejectsOutOfScopeAndExcludedDocumentTypesOnServer',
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
     * @param int[] $actual
     * @param int[] $expected
     */
    private function assertIntSetEquals(array $actual, array $expected, string $label): void {
        $a = array_values(array_unique(array_map('intval', $actual)));
        $e = array_values(array_unique(array_map('intval', $expected)));
        sort($a);
        sort($e);
        if ($a !== $e) {
            throw new RuntimeException(
                "{$label} tidak sesuai. Diharapkan [" . implode(', ', $e) . "], didapat [" . implode(', ', $a) . '].'
            );
        }
    }

    public function testStaffContextSeparatesDocTypeStudentAndParentJurusanScopes(): void {
        $jtikUnits = [1, 2, 3, 4, 5, 6];
        $jtmUnits  = [101, 201, 202, 203, 204, 205, 206, 207];

        $cases = [
            [
                'user_id'           => 1002,
                'label'             => 'Staff TU Program Studi TI',
                'jurusan_name'      => 'Jurusan Teknik Informatika dan Komputer',
                'doc_type_unit_ids' => [1, 2],
                'student_unit_ids'  => [2],
                'jurusan_unit_ids'  => $jtikUnits,
            ],
            [
                'user_id'           => 1001,
                'label'             => 'Staff TU Jurusan JTIK',
                'jurusan_name'      => 'Jurusan Teknik Informatika dan Komputer',
                'doc_type_unit_ids' => $jtikUnits,
                'student_unit_ids'  => $jtikUnits,
                'jurusan_unit_ids'  => $jtikUnits,
            ],
            [
                'user_id'           => 1201,
                'label'             => 'Staff TU Program Studi Teknik Mesin',
                'jurusan_name'      => 'Jurusan Teknik Mesin',
                'doc_type_unit_ids' => [101, 201],
                'student_unit_ids'  => [201],
                'jurusan_unit_ids'  => $jtmUnits,
            ],
            [
                'user_id'           => 1101,
                'label'             => 'Staff TU Jurusan JTM',
                'jurusan_name'      => 'Jurusan Teknik Mesin',
                'doc_type_unit_ids' => $jtmUnits,
                'student_unit_ids'  => $jtmUnits,
                'jurusan_unit_ids'  => $jtmUnits,
            ],
        ];

        foreach ($cases as $case) {
            $ctx = $this->model->staffContext($case['user_id']);
            if ($ctx === null) {
                throw new RuntimeException("staffContext({$case['user_id']}) tidak ditemukan.");
            }
            if (($ctx['jurusan_name'] ?? '') !== $case['jurusan_name']) {
                throw new RuntimeException(
                    "jurusan_name untuk {$case['label']} harus '{$case['jurusan_name']}', didapat: " . var_export($ctx['jurusan_name'] ?? null, true)
                );
            }
            if (!isset($ctx['doc_type_unit_ids'], $ctx['student_unit_ids'], $ctx['jurusan_unit_ids'])) {
                throw new RuntimeException("staffContext({$case['user_id']}) harus menyediakan doc_type_unit_ids, student_unit_ids, dan jurusan_unit_ids.");
            }

            $this->assertIntSetEquals($ctx['doc_type_unit_ids'], $case['doc_type_unit_ids'], "doc_type_unit_ids {$case['label']}");
            $this->assertIntSetEquals($ctx['student_unit_ids'], $case['student_unit_ids'], "student_unit_ids {$case['label']}");
            $this->assertIntSetEquals($ctx['jurusan_unit_ids'], $case['jurusan_unit_ids'], "jurusan_unit_ids {$case['label']}");
            $this->assertIntSetEquals($ctx['unit_ids'], $case['jurusan_unit_ids'], "unit_ids (kompatibilitas) {$case['label']}");
        }
    }

    /**
     * Mengeksekusi SubmissionController::create() dalam proses PHP terisolasi
     * dan mengembalikan HTML yang dirender.
     */
    private function renderCreateHtml(int $staffUserId): string {
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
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

        return $res['stdout'];
    }

    /**
     * Mengekstrak opsi <select id="ssDocumentType"> (kecuali opsi placeholder kosong).
     *
     * @return array<int, string> map id => label
     */
    private function extractDocumentTypeOptions(string $html): array {
        if (!preg_match('/<select[^>]*id="ssDocumentType"[^>]*>(.*?)<\/select>/si', $html, $selectMatch)) {
            throw new RuntimeException('Dropdown #ssDocumentType tidak ditemukan pada HTML Ajukan Dokumen.');
        }

        $options = [];
        if (preg_match_all('/<option\s+value="([^"]*)"[^>]*>(.*?)<\/option>/si', $selectMatch[1], $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $val = trim($m[1]);
                if ($val === '') {
                    continue;
                }
                $label = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $options[(int) $val] = $label;
            }
        }

        return $options;
    }

    /**
     * @param string[] $actualLabels
     * @param string[] $expectedNames
     */
    private function assertOptionsPresent(array $actualLabels, array $expectedNames, string $context): void {
        foreach ($expectedNames as $name) {
            if (!in_array($name, $actualLabels, true)) {
                throw new RuntimeException(
                    "Dropdown {$context} harus memuat '{$name}'. Opsi ditemukan: " . implode(', ', $actualLabels)
                );
            }
        }
    }

    /**
     * @param string[] $actualLabels
     * @param string[] $forbiddenNames
     */
    private function assertOptionsAbsent(array $actualLabels, array $forbiddenNames, string $context): void {
        foreach ($forbiddenNames as $name) {
            if (in_array($name, $actualLabels, true)) {
                throw new RuntimeException("Dropdown {$context} TIDAK BOLEH memuat '{$name}'.");
            }
        }
    }

    /**
     * Menyisipkan beberapa baris Jenis Dokumen sementara untuk keperluan uji.
     *
     * @param array<string, array{name:string, code:string, category:string, scope:string, unit_id:?int, is_active:int}> $fixtures
     * @return array<string, int>
     */
    private function insertTempDocumentTypes(array $fixtures): array {
        $insert = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active)
            VALUES (:name, :code, :category, :scope, :unit_id, 1, 'Uji otomatis Issue 02', :is_active)
            RETURNING id
        ");

        $createdIds = [];
        foreach ($fixtures as $key => $row) {
            $insert->execute($row);
            $createdIds[$key] = (int) $insert->fetchColumn();
        }

        return $createdIds;
    }

    /**
     * @param int[] $ids
     */
    private function deleteTempDocumentTypes(array $ids): void {
        if ($ids === []) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("DELETE FROM document_types WHERE id IN ({$placeholders})");
        $stmt->execute(array_values($ids));
    }

    public function testCreateDropdownForStaffProgramStudiShowsOwnProdiParentJurusanAndGlobalPejabatOnly(): void {
        $suffix = uniqid();
        $fixtures = [
            'global_pejabat'   => ['name' => "Surat Uji Global Pejabat {$suffix}",     'code' => "TEST-SUB-GLB-{$suffix}",  'category' => 'pejabat', 'scope' => 'jurusan', 'unit_id' => null, 'is_active' => 1],
            'ti_inactive'      => ['name' => "Surat Uji TI Nonaktif {$suffix}",        'code' => "TEST-SUB-OFF-{$suffix}",  'category' => 'pejabat', 'scope' => 'prodi',   'unit_id' => 2,    'is_active' => 0],
            'jtm_jurusan'      => ['name' => "Surat Uji JTM Jurusan {$suffix}",        'code' => "TEST-SUB-JTM-{$suffix}",  'category' => 'pejabat', 'scope' => 'jurusan', 'unit_id' => 101,  'is_active' => 1],
        ];
        $createdIds = $this->insertTempDocumentTypes($fixtures);

        try {
            // Staff TU Program Studi Teknik Informatika (user 1002, unit 2, parent JTIK 1)
            $labels = array_values($this->extractDocumentTypeOptions($this->renderCreateHtml(1002)));

            $this->assertOptionsPresent($labels, [
                'Surat Pengantar Magang — TI',
                'Surat Persetujuan MBKM',
                'Surat Keterangan Mahasiswa Aktif',
                'Surat Rekomendasi Lomba',
                $fixtures['global_pejabat']['name'],
            ], 'Ajukan Dokumen Staff TU Program Studi TI');

            $this->assertOptionsAbsent($labels, [
                'Surat Pengantar Magang — RKS',
                'Surat Pengantar Magang — TKJ',
                'Surat Pengantar Magang — TMD',
                'Surat Pengantar Magang — TMJ',
                'Pengajuan Bebas Template (Lainnya)',
                'Persetujuan Pembimbing Tugas Akhir',
                'Surat Bebas Perpustakaan / Mandiri',
                $fixtures['ti_inactive']['name'],
                $fixtures['jtm_jurusan']['name'],
            ], 'Ajukan Dokumen Staff TU Program Studi TI');
        } finally {
            $this->deleteTempDocumentTypes(array_values($createdIds));
        }
    }

    public function testCreateDropdownForStaffJurusanAndCrossJurusanRespectsUnitAndPejabatCategory(): void {
        $suffix = uniqid();
        $fixtures = [
            'global_pejabat' => ['name' => "Surat Uji Global Pejabat {$suffix}", 'code' => "TEST-SUBJ-GLB-{$suffix}",  'category' => 'pejabat',              'scope' => 'jurusan', 'unit_id' => null, 'is_active' => 1],
            'jtm_jurusan'    => ['name' => "Surat Uji JTM Jurusan {$suffix}",    'code' => "TEST-SUBJ-JTM-{$suffix}",  'category' => 'pejabat',              'scope' => 'jurusan', 'unit_id' => 101,  'is_active' => 1],
            'd3tm_prodi'     => ['name' => "Surat Uji D3TM Prodi {$suffix}",     'code' => "TEST-SUBJ-D3TM-{$suffix}", 'category' => 'pejabat',              'scope' => 'prodi',   'unit_id' => 201,  'is_active' => 1],
            'd3tke_prodi'    => ['name' => "Surat Uji D3TKE Prodi {$suffix}",    'code' => "TEST-SUBJ-TKE-{$suffix}",  'category' => 'pejabat',              'scope' => 'prodi',   'unit_id' => 202,  'is_active' => 1],
            'jtik_inactive'  => ['name' => "Surat Uji JTIK Nonaktif {$suffix}",  'code' => "TEST-SUBJ-OFF-{$suffix}",  'category' => 'pejabat',              'scope' => 'jurusan', 'unit_id' => 1,    'is_active' => 0],
            'jtm_mandiri'    => ['name' => "Surat Uji JTM Mandiri {$suffix}",    'code' => "TEST-SUBJ-MND-{$suffix}",  'category' => 'tanda_tangan_mandiri', 'scope' => 'none',    'unit_id' => 101,  'is_active' => 1],
        ];
        $createdIds = $this->insertTempDocumentTypes($fixtures);

        try {
            // 1. Staff TU Jurusan JTIK (user 1001, unit 1)
            $jtikLabels = array_values($this->extractDocumentTypeOptions($this->renderCreateHtml(1001)));
            $this->assertOptionsPresent($jtikLabels, [
                'Surat Keterangan Mahasiswa Aktif',
                'Surat Rekomendasi Lomba',
                'Surat Persetujuan MBKM',
                'Surat Pengantar Magang — TI',
                'Surat Pengantar Magang — TMD',
                'Surat Pengantar Magang — TMJ',
                'Surat Pengantar Magang — RKS',
                'Surat Pengantar Magang — TKJ',
                $fixtures['global_pejabat']['name'],
            ], 'Ajukan Dokumen Staff TU Jurusan JTIK');

            $this->assertOptionsAbsent($jtikLabels, [
                $fixtures['jtm_jurusan']['name'],
                $fixtures['d3tm_prodi']['name'],
                $fixtures['d3tke_prodi']['name'],
                $fixtures['jtik_inactive']['name'],
                $fixtures['jtm_mandiri']['name'],
                'Pengajuan Bebas Template (Lainnya)',
                'Persetujuan Pembimbing Tugas Akhir',
                'Surat Bebas Perpustakaan / Mandiri',
            ], 'Ajukan Dokumen Staff TU Jurusan JTIK');

            // 2. Staff TU Jurusan JTM (user 1101, unit 101)
            $jtmLabels = array_values($this->extractDocumentTypeOptions($this->renderCreateHtml(1101)));
            $this->assertOptionsPresent($jtmLabels, [
                $fixtures['jtm_jurusan']['name'],
                $fixtures['d3tm_prodi']['name'],
                $fixtures['d3tke_prodi']['name'],
                $fixtures['global_pejabat']['name'],
            ], 'Ajukan Dokumen Staff TU Jurusan JTM');

            $this->assertOptionsAbsent($jtmLabels, [
                'Surat Keterangan Mahasiswa Aktif',
                'Surat Rekomendasi Lomba',
                'Surat Persetujuan MBKM',
                'Surat Pengantar Magang — TI',
                $fixtures['jtm_mandiri']['name'],
                'Pengajuan Bebas Template (Lainnya)',
                'Persetujuan Pembimbing Tugas Akhir',
                'Surat Bebas Perpustakaan / Mandiri',
            ], 'Ajukan Dokumen Staff TU Jurusan JTM');

            // 3. Staff TU Program Studi Teknik Mesin di bawah JTM (user 1201, unit 201)
            $d3tmLabels = array_values($this->extractDocumentTypeOptions($this->renderCreateHtml(1201)));
            $this->assertOptionsPresent($d3tmLabels, [
                $fixtures['d3tm_prodi']['name'],
                $fixtures['jtm_jurusan']['name'],
                $fixtures['global_pejabat']['name'],
            ], 'Ajukan Dokumen Staff TU Program Studi Teknik Mesin');

            $this->assertOptionsAbsent($d3tmLabels, [
                $fixtures['d3tke_prodi']['name'],
                $fixtures['jtm_mandiri']['name'],
                'Surat Pengantar Magang — TI',
                'Surat Keterangan Mahasiswa Aktif',
                'Pengajuan Bebas Template (Lainnya)',
                'Persetujuan Pembimbing Tugas Akhir',
                'Surat Bebas Perpustakaan / Mandiri',
            ], 'Ajukan Dokumen Staff TU Program Studi Teknik Mesin');
        } finally {
            $this->deleteTempDocumentTypes(array_values($createdIds));
        }
    }

    /**
     * Mengeksekusi SubmissionController::store() dalam proses PHP terisolasi dan
     * mengembalikan form_errors yang disimpan ke sesi saat validasi gagal.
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

    private function findDocumentTypeIdByCode(string $code): int {
        $stmt = $this->db->prepare('SELECT id FROM document_types WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Jenis Dokumen dengan kode '{$code}' tidak ditemukan di basis data.");
        }
        return (int) $id;
    }

    private function assertStoreDocumentTypeDecision(
        int $staffUserId,
        int $documentTypeId,
        bool $shouldBeRejected,
        string $scenarioLabel
    ): void {
        $uniqueTitle = 'Uji Validasi Store Issue 02 ' . uniqid();
        $errors = $this->runStoreAndCaptureFormErrors($staffUserId, [
            'title'            => $uniqueTitle,
            'subject_type'     => 'internal',
            'document_type_id' => (string) $documentTypeId,
            'declaration'      => '1',
            'route_steps'      => '[]',
        ]);

        $docCountStmt = $this->db->prepare('SELECT COUNT(*) FROM documents WHERE title = ?');
        $docCountStmt->execute([$uniqueTitle]);
        if ((int) $docCountStmt->fetchColumn() !== 0) {
            throw new RuntimeException("Skenario '{$scenarioLabel}' tidak boleh menyisipkan baris ke tabel documents.");
        }

        $docTypeError = $errors['document_type_id'] ?? null;
        if ($shouldBeRejected) {
            if (!is_string($docTypeError) || trim($docTypeError) === '') {
                throw new RuntimeException(
                    "Skenario '{$scenarioLabel}' (user {$staffUserId}, type {$documentTypeId}) harus ditolak pada validasi document_type_id, tetapi tidak ada error validasi."
                );
            }
            if (!str_contains($docTypeError, 'tidak valid untuk unit Anda')) {
                throw new RuntimeException(
                    "Pesan kesalahan validasi untuk '{$scenarioLabel}' harus jelas (memuat 'tidak valid untuk unit Anda'), didapat: '{$docTypeError}'."
                );
            }
        } elseif ($docTypeError !== null) {
            throw new RuntimeException(
                "Skenario '{$scenarioLabel}' (user {$staffUserId}, type {$documentTypeId}) seharusnya diterima sebagai Jenis Dokumen sah, tetapi ditolak: '{$docTypeError}'."
            );
        }
    }

    public function testStoreRejectsOutOfScopeAndExcludedDocumentTypesOnServer(): void {
        $sysLainnyaId   = $this->findDocumentTypeIdByCode('SYS-LAINNYA');
        $langsungDosenId = $this->findDocumentTypeIdByCode('ACC-TA');
        $mandiriId       = $this->findDocumentTypeIdByCode('SBM-01');
        $magangTiId      = $this->findDocumentTypeIdByCode('SP-MAGANG-TI');
        $magangRksId     = $this->findDocumentTypeIdByCode('SP-MAGANG-RKS');
        $skAktifId       = $this->findDocumentTypeIdByCode('SK-AKTIF');

        $suffix = uniqid();
        $fixtures = [
            'global_pejabat' => ['name' => "Surat Uji Store Global {$suffix}",   'code' => "TEST-STR-GLB-{$suffix}",  'category' => 'pejabat', 'scope' => 'jurusan', 'unit_id' => null, 'is_active' => 1],
            'jtm_jurusan'    => ['name' => "Surat Uji Store JTM {$suffix}",      'code' => "TEST-STR-JTM-{$suffix}",  'category' => 'pejabat', 'scope' => 'jurusan', 'unit_id' => 101,  'is_active' => 1],
            'd3tm_prodi'     => ['name' => "Surat Uji Store D3TM {$suffix}",     'code' => "TEST-STR-D3TM-{$suffix}", 'category' => 'pejabat', 'scope' => 'prodi',   'unit_id' => 201,  'is_active' => 1],
            'd3tke_prodi'    => ['name' => "Surat Uji Store D3TKE {$suffix}",    'code' => "TEST-STR-TKE-{$suffix}",  'category' => 'pejabat', 'scope' => 'prodi',   'unit_id' => 202,  'is_active' => 1],
            'ti_inactive'    => ['name' => "Surat Uji Store TI Nonaktif {$suffix}", 'code' => "TEST-STR-OFF-{$suffix}", 'category' => 'pejabat', 'scope' => 'prodi', 'unit_id' => 2,    'is_active' => 0],
        ];
        $createdIds = $this->insertTempDocumentTypes($fixtures);

        try {
            // 1. Staff TU Program Studi TI (user 1002): tolak prodi saudara, jurusan lain, non-pejabat, nonaktif; terima SYS-LAINNYA (Amandemen ADR-0021)
            $this->assertStoreDocumentTypeDecision(1002, $magangRksId, true, 'Staff TU Program Studi TI -> prodi saudara (RKS)');
            $this->assertStoreDocumentTypeDecision(1002, $createdIds['jtm_jurusan'], true, 'Staff TU Program Studi TI -> jurusan lain (JTM)');
            $this->assertStoreDocumentTypeDecision(1002, $sysLainnyaId, false, 'Staff TU Program Studi TI -> SYS-LAINNYA');
            $this->assertStoreDocumentTypeDecision(1002, $langsungDosenId, true, 'Staff TU Program Studi TI -> langsung_dosen');
            $this->assertStoreDocumentTypeDecision(1002, $mandiriId, true, 'Staff TU Program Studi TI -> tanda_tangan_mandiri');
            $this->assertStoreDocumentTypeDecision(1002, $createdIds['ti_inactive'], true, 'Staff TU Program Studi TI -> jenis nonaktif');
            // Sah untuk Staff TU Program Studi TI: prodi sendiri, jurusan induk, global
            $this->assertStoreDocumentTypeDecision(1002, $magangTiId, false, 'Staff TU Program Studi TI -> prodi sendiri (TI)');
            $this->assertStoreDocumentTypeDecision(1002, $skAktifId, false, 'Staff TU Program Studi TI -> jurusan induk (JTIK)');
            $this->assertStoreDocumentTypeDecision(1002, $createdIds['global_pejabat'], false, 'Staff TU Program Studi TI -> global pejabat');

            // 2. Staff TU Jurusan JTIK (user 1001): tolak jurusan lain & non-pejabat; terima prodi anak, jurusan, global, & SYS-LAINNYA
            $this->assertStoreDocumentTypeDecision(1001, $createdIds['jtm_jurusan'], true, 'Staff TU Jurusan JTIK -> jurusan lain (JTM)');
            $this->assertStoreDocumentTypeDecision(1001, $createdIds['d3tm_prodi'], true, 'Staff TU Jurusan JTIK -> prodi jurusan lain (D3TM)');
            $this->assertStoreDocumentTypeDecision(1001, $sysLainnyaId, false, 'Staff TU Jurusan JTIK -> SYS-LAINNYA');
            $this->assertStoreDocumentTypeDecision(1001, $langsungDosenId, true, 'Staff TU Jurusan JTIK -> langsung_dosen');
            $this->assertStoreDocumentTypeDecision(1001, $mandiriId, true, 'Staff TU Jurusan JTIK -> tanda_tangan_mandiri');
            $this->assertStoreDocumentTypeDecision(1001, $magangRksId, false, 'Staff TU Jurusan JTIK -> prodi anak (RKS)');
            $this->assertStoreDocumentTypeDecision(1001, $skAktifId, false, 'Staff TU Jurusan JTIK -> jurusan sendiri (JTIK)');
            $this->assertStoreDocumentTypeDecision(1001, $createdIds['global_pejabat'], false, 'Staff TU Jurusan JTIK -> global pejabat');

            // 3. Staff TU jurusan berbeda: JTM (1101) & Program Studi Teknik Mesin (1201)
            $this->assertStoreDocumentTypeDecision(1101, $skAktifId, true, 'Staff TU Jurusan JTM -> jurusan lain (JTIK)');
            $this->assertStoreDocumentTypeDecision(1101, $magangTiId, true, 'Staff TU Jurusan JTM -> prodi jurusan lain (TI)');
            $this->assertStoreDocumentTypeDecision(1101, $sysLainnyaId, false, 'Staff TU Jurusan JTM -> SYS-LAINNYA');
            $this->assertStoreDocumentTypeDecision(1101, $createdIds['jtm_jurusan'], false, 'Staff TU Jurusan JTM -> jurusan sendiri (JTM)');
            $this->assertStoreDocumentTypeDecision(1101, $createdIds['d3tke_prodi'], false, 'Staff TU Jurusan JTM -> prodi anak (D3TKE)');

            $this->assertStoreDocumentTypeDecision(1201, $createdIds['d3tke_prodi'], true, 'Staff TU Program Studi D3TM -> prodi saudara (D3TKE)');
            $this->assertStoreDocumentTypeDecision(1201, $magangTiId, true, 'Staff TU Program Studi D3TM -> jurusan lain (TI)');
            $this->assertStoreDocumentTypeDecision(1201, $createdIds['d3tm_prodi'], false, 'Staff TU Program Studi D3TM -> prodi sendiri (D3TM)');
            $this->assertStoreDocumentTypeDecision(1201, $createdIds['jtm_jurusan'], false, 'Staff TU Program Studi D3TM -> jurusan induk (JTM)');
        } finally {
            $this->deleteTempDocumentTypes(array_values($createdIds));
        }
    }
}
