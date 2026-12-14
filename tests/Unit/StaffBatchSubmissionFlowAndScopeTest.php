<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;

/**
 * Pengujian Issue 04:
 * Perbaikan Alur Dokumen, Overflow Tampilan, dan Cakupan pada Pengajuan Massal.
 */
class StaffBatchSubmissionFlowAndScopeTest {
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
            'testIndexScopesDocumentTypesStudentsDefaultRoutesAndEqualizesPositionsWithUnitId',
            'testValidateEnforcesDocumentTypeAndOfficialParityOnServer',
            'testFindStudentByNimAndResolveRouteForStudentRespectUnitScopeAndKepalaProdi',
            'testViewDropdownShowsHolderNameOnlyInStepRowAndKeepsRoleInAddStepModal',
            'testCssEnforcesFlexOverflowPreventionOnWorkflowStepRows',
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

    private function renderBatchIndexHtml(int $staffUserId): string {
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\BatchSubmissionController();
ob_start();
\$controller->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_staff_batch_index_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "Eksekusi BatchSubmissionController::index gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }

        return $res['stdout'];
    }

    /**
     * @return array<int, string> map value => label (kecuali placeholder kosong)
     */
    private function extractSelectOptions(string $html, string $selectId): array {
        $pattern = '/<select[^>]*id="' . preg_quote($selectId, '/') . '"[^>]*>(.*?)<\/select>/si';
        if (!preg_match($pattern, $html, $selectMatch)) {
            throw new RuntimeException("Dropdown #{$selectId} tidak ditemukan pada HTML Pengajuan Massal.");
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

    private function assertValidateRejectsDocumentType(
        int $staffUserId,
        int $docTypeId,
        string $routeStepsJson,
        string $scenarioLabel
    ): void {
        $resp = $this->runBatchValidate($staffUserId, [
            'document_type_id' => (string) $docTypeId,
            'route_steps'      => $routeStepsJson,
            'documents_data'   => '[]',
        ]);
        if (($resp['success'] ?? true) !== false || !str_contains((string) ($resp['message'] ?? ''), 'Jenis dokumen tidak valid')) {
            throw new RuntimeException(
                "Batch validate() untuk {$scenarioLabel} harus menolak Jenis Dokumen tidak sah, didapat: " . json_encode($resp)
            );
        }
    }

    /**
     * @return array<mixed>
     */
    private function extractJsConstJson(string $html, string $constName): array {
        $pattern = '/const\s+' . preg_quote($constName, '/') . '\s*=\s*(.+?);\s*\r?\n/s';
        if (!preg_match($pattern, $html, $m)) {
            throw new RuntimeException("Konstanta JS {$constName} tidak ditemukan pada HTML Pengajuan Massal.");
        }
        $decoded = json_decode(trim($m[1]), true);
        if (!is_array($decoded)) {
            throw new RuntimeException("JSON pada {$constName} tidak valid: " . substr($m[1], 0, 200));
        }
        return $decoded;
    }

    /**
     * @param string[] $actualLabels
     * @param string[] $expectedNames
     */
    private function assertLabelsPresent(array $actualLabels, array $expectedNames, string $context): void {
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
    private function assertLabelsAbsent(array $actualLabels, array $forbiddenNames, string $context): void {
        foreach ($forbiddenNames as $name) {
            if (in_array($name, $actualLabels, true)) {
                throw new RuntimeException("Dropdown {$context} TIDAK BOLEH memuat '{$name}'.");
            }
        }
    }

    /**
     * @param array<string, array{name:string, code:string, category:string, scope:string, unit_id:?int, is_active:int}> $fixtures
     * @return array<string, int>
     */
    private function insertTempDocumentTypes(array $fixtures): array {
        $insert = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active)
            VALUES (:name, :code, :category, :scope, :unit_id, 1, 'Uji otomatis Issue 04', :is_active)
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
     * @param int[] $docTypeIds
     */
    private function deleteTempDocumentTypes(array $docTypeIds): void {
        if ($docTypeIds === []) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($docTypeIds), '?'));
        $this->db->prepare("DELETE FROM approval_routes WHERE document_type_id IN ({$placeholders})")->execute(array_values($docTypeIds));
        $this->db->prepare("DELETE FROM document_types WHERE id IN ({$placeholders})")->execute(array_values($docTypeIds));
    }

    public function testIndexScopesDocumentTypesStudentsDefaultRoutesAndEqualizesPositionsWithUnitId(): void {
        $suffix = uniqid();
        $fixtures = [
            'global_pejabat' => ['name' => "Surat Uji Batch Global {$suffix}",     'code' => "TEST-BCH-GLB-{$suffix}",  'category' => 'pejabat',              'scope' => 'jurusan', 'unit_id' => null, 'is_active' => 1],
            'ti_inactive'    => ['name' => "Surat Uji Batch TI Nonaktif {$suffix}", 'code' => "TEST-BCH-OFF-{$suffix}", 'category' => 'pejabat',              'scope' => 'prodi',   'unit_id' => 2,    'is_active' => 0],
            'jtm_jurusan'    => ['name' => "Surat Uji Batch JTM {$suffix}",        'code' => "TEST-BCH-JTM-{$suffix}",  'category' => 'pejabat',              'scope' => 'jurusan', 'unit_id' => 101,  'is_active' => 1],
            'd3tm_prodi'     => ['name' => "Surat Uji Batch D3TM {$suffix}",       'code' => "TEST-BCH-D3TM-{$suffix}", 'category' => 'pejabat',              'scope' => 'prodi',   'unit_id' => 201,  'is_active' => 1],
            'd3tke_prodi'    => ['name' => "Surat Uji Batch D3TKE {$suffix}",      'code' => "TEST-BCH-TKE-{$suffix}",  'category' => 'pejabat',              'scope' => 'prodi',   'unit_id' => 202,  'is_active' => 1],
            'jtm_mandiri'    => ['name' => "Surat Uji Batch Mandiri {$suffix}",    'code' => "TEST-BCH-MND-{$suffix}",  'category' => 'tanda_tangan_mandiri', 'scope' => 'none',    'unit_id' => 101,  'is_active' => 1],
        ];
        $createdIds = $this->insertTempDocumentTypes($fixtures);

        // Tambahkan Rute Persetujuan Default tanpa assigned_user_id pada jenis global untuk menguji fallback berbasis cakupan unit
        $routeInsert = $this->db->prepare("
            INSERT INTO approval_routes (document_type_id, step_order, role_type, role_label, action_type, assigned_user_id)
            VALUES (?, ?, ?, ?, ?, NULL)
        ");
        $routeInsert->execute([$createdIds['global_pejabat'], 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify']);
        $routeInsert->execute([$createdIds['global_pejabat'], 2, 'verifikator', 'Kaprodi', 'verify']);
        $routeInsert->execute([$createdIds['global_pejabat'], 3, 'penandatangan', 'Kajur', 'sign']);

        try {
            $prodiTiHtml     = $this->renderBatchIndexHtml(1002);
            $prodiRksHtml    = $this->renderBatchIndexHtml(1005);
            $jurusanJtikHtml = $this->renderBatchIndexHtml(1001);
            $prodiTmHtml     = $this->renderBatchIndexHtml(1201);
            $jurusanJtmHtml  = $this->renderBatchIndexHtml(1101);

            // 1. Cakupan Jenis Dokumen pada dropdown #docTypeSelect (selaras Ticket 02)
            $prodiTiLabels = array_values($this->extractSelectOptions($prodiTiHtml, 'docTypeSelect'));
            $this->assertLabelsPresent($prodiTiLabels, [
                'Surat Pengantar Magang — TI',
                'Surat Persetujuan MBKM',
                'Surat Keterangan Mahasiswa Aktif',
                'Surat Rekomendasi Lomba',
                $fixtures['global_pejabat']['name'],
            ], 'Pengajuan Massal Staff TU Program Studi TI');
            $this->assertLabelsAbsent($prodiTiLabels, [
                'Surat Pengantar Magang — RKS',
                'Surat Pengantar Magang — TKJ',
                'Surat Pengantar Magang — TMD',
                'Surat Pengantar Magang — TMJ',
                'Pengajuan Bebas Template (Lainnya)',
                'Persetujuan Pembimbing Tugas Akhir',
                'Surat Bebas Perpustakaan / Mandiri',
                $fixtures['ti_inactive']['name'],
                $fixtures['jtm_jurusan']['name'],
            ], 'Pengajuan Massal Staff TU Program Studi TI');

            $jurusanJtikLabels = array_values($this->extractSelectOptions($jurusanJtikHtml, 'docTypeSelect'));
            $this->assertLabelsPresent($jurusanJtikLabels, [
                'Surat Keterangan Mahasiswa Aktif',
                'Surat Pengantar Magang — TI',
                'Surat Pengantar Magang — RKS',
                'Surat Pengantar Magang — TMD',
                $fixtures['global_pejabat']['name'],
            ], 'Pengajuan Massal Staff TU Jurusan JTIK');
            $this->assertLabelsAbsent($jurusanJtikLabels, [
                $fixtures['jtm_jurusan']['name'],
                $fixtures['d3tm_prodi']['name'],
                $fixtures['jtm_mandiri']['name'],
                'Pengajuan Bebas Template (Lainnya)',
                'Persetujuan Pembimbing Tugas Akhir',
                'Surat Bebas Perpustakaan / Mandiri',
            ], 'Pengajuan Massal Staff TU Jurusan JTIK');

            $prodiTmLabels = array_values($this->extractSelectOptions($prodiTmHtml, 'docTypeSelect'));
            $this->assertLabelsPresent($prodiTmLabels, [
                $fixtures['d3tm_prodi']['name'],
                $fixtures['jtm_jurusan']['name'],
                $fixtures['global_pejabat']['name'],
            ], 'Pengajuan Massal Staff TU Program Studi Teknik Mesin');
            $this->assertLabelsAbsent($prodiTmLabels, [
                $fixtures['d3tke_prodi']['name'],
                $fixtures['jtm_mandiri']['name'],
                'Surat Pengantar Magang — TI',
                'Surat Keterangan Mahasiswa Aktif',
                'Pengajuan Bebas Template (Lainnya)',
            ], 'Pengajuan Massal Staff TU Program Studi Teknik Mesin');

            // 2. Kesetaraan daftar pejabat MASTER_POSITIONS antara Staff TU Prodi & Staff TU Jurusan + keberadaan academic_unit_id
            $prodiTiPositions     = $this->extractJsConstJson($prodiTiHtml, 'MASTER_POSITIONS');
            $jurusanJtikPositions = $this->extractJsConstJson($jurusanJtikHtml, 'MASTER_POSITIONS');

            $prodiTiPosIds = array_map(static fn(array $p): int => (int) ($p['id'] ?? 0), $prodiTiPositions);
            $jtikPosIds    = array_map(static fn(array $p): int => (int) ($p['id'] ?? 0), $jurusanJtikPositions);
            sort($prodiTiPosIds);
            sort($jtikPosIds);

            if ($prodiTiPosIds === [] || $prodiTiPosIds !== $jtikPosIds) {
                throw new RuntimeException(
                    'MASTER_POSITIONS pada Pengajuan Massal harus setara antara Staff TU Program Studi TI dan Staff TU Jurusan JTIK. '
                    . 'Prodi TI: [' . implode(',', $prodiTiPosIds) . '], Jurusan JTIK: [' . implode(',', $jtikPosIds) . '].'
                );
            }
            if (!in_array(1, $prodiTiPosIds, true) || !in_array(2, $prodiTiPosIds, true) || !in_array(2003, $prodiTiPosIds, true) || !in_array(2005, $prodiTiPosIds, true)) {
                throw new RuntimeException('MASTER_POSITIONS JTIK harus memuat Kajur (2), Kaprodi TI (1), Kaprodi TMD (2003), dan Kaprodi RKS (2005).');
            }
            if (in_array(2101, $prodiTiPosIds, true)) {
                throw new RuntimeException('MASTER_POSITIONS JTIK tidak boleh memuat pejabat JTM (2101).');
            }

            $posById = [];
            foreach ($prodiTiPositions as $pos) {
                if (!isset($pos['academic_unit_id']) || (int) $pos['academic_unit_id'] <= 0) {
                    throw new RuntimeException('Setiap entri MASTER_POSITIONS wajib menyertakan academic_unit_id valid: ' . json_encode($pos));
                }
                $posById[(int) $pos['id']] = (int) $pos['academic_unit_id'];
            }
            if (($posById[2] ?? 0) !== 1 || ($posById[1] ?? 0) !== 2 || ($posById[2003] ?? 0) !== 3) {
                throw new RuntimeException('Atribut academic_unit_id pada MASTER_POSITIONS tidak cocok dengan unit pejabat sebenarnya.');
            }

            // 3. Penentuan langkah default rute (DEFAULT_ROUTES_BY_TYPE) menghormati cakupan unit aktif
            $globalKey = (string) $createdIds['global_pejabat'];
            $prodiTiRoutes = $this->extractJsConstJson($prodiTiHtml, 'DEFAULT_ROUTES_BY_TYPE')[$globalKey] ?? [];
            $prodiTmRoutes = $this->extractJsConstJson($prodiTmHtml, 'DEFAULT_ROUTES_BY_TYPE')[$globalKey] ?? [];
            $jurusanJtmRoutes = $this->extractJsConstJson($jurusanJtmHtml, 'DEFAULT_ROUTES_BY_TYPE')[$globalKey] ?? [];

            if (count($prodiTiRoutes) !== 2
                || (int) ($prodiTiRoutes[0]['position_id'] ?? 0) !== 1
                || (int) ($prodiTiRoutes[1]['position_id'] ?? 0) !== 2) {
                throw new RuntimeException(
                    'Rute default global untuk Staff TU Program Studi TI harus memilih Kaprodi TI (1) lalu Kajur JTIK (2), didapat: ' . json_encode($prodiTiRoutes)
                );
            }

            if (count($prodiTmRoutes) !== 2
                || (int) ($prodiTmRoutes[0]['position_id'] ?? 0) !== 2201
                || (int) ($prodiTmRoutes[1]['position_id'] ?? 0) !== 2101) {
                throw new RuntimeException(
                    'Rute default global untuk Staff TU Program Studi Teknik Mesin harus memilih Kaprodi D3-TM (2201) lalu Kajur JTM (2101), didapat: ' . json_encode($prodiTmRoutes)
                );
            }

            if (count($jurusanJtmRoutes) !== 2
                || !in_array((int) ($jurusanJtmRoutes[0]['academic_unit_id'] ?? 0), [201, 202, 203, 204, 205, 206, 207], true)
                || (int) ($jurusanJtmRoutes[1]['position_id'] ?? 0) !== 2101) {
                throw new RuntimeException(
                    'Rute default global untuk Staff TU Jurusan JTM harus memilih Kaprodi di bawah JTM lalu Kajur JTM (2101), didapat: ' . json_encode($jurusanJtmRoutes)
                );
            }

            // Staff TU Program Studi RKS (1005, unit 5) membuka ACC-MBKM (jenis jurusan JTIK yang default-nya assigned ke Kaprodi TI user 3)
            // harus mengarahkan langkah Kaprodi ke Kaprodi RKS (2005), bukan Kaprodi TI (1)
            $mbkmId = (string) $this->findDocumentTypeIdByCode('ACC-MBKM');
            $prodiRksMbkmRoutes = $this->extractJsConstJson($prodiRksHtml, 'DEFAULT_ROUTES_BY_TYPE')[$mbkmId] ?? [];
            if (count($prodiRksMbkmRoutes) !== 1 || (int) ($prodiRksMbkmRoutes[0]['position_id'] ?? 0) !== 2005) {
                throw new RuntimeException(
                    'Rute default ACC-MBKM untuk Staff TU Program Studi RKS harus mengarah ke Kaprodi RKS (2005), didapat: ' . json_encode($prodiRksMbkmRoutes)
                );
            }

            // 4. Daftar mahasiswa MASTER_STUDENTS menghormati isolasi prodi vs jurusan
            $prodiTiStudents = $this->extractJsConstJson($prodiTiHtml, 'MASTER_STUDENTS');
            $prodiTiUnits    = array_values(array_unique(array_column($prodiTiStudents, 'unit_name')));
            if ($prodiTiStudents === [] || $prodiTiUnits !== ['Teknik Informatika']) {
                throw new RuntimeException(
                    'MASTER_STUDENTS untuk Staff TU Program Studi TI hanya boleh memuat mahasiswa Teknik Informatika, didapat unit: ' . json_encode($prodiTiUnits)
                );
            }
            $jtikStudents = $this->extractJsConstJson($jurusanJtikHtml, 'MASTER_STUDENTS');
            $jtikUnits    = array_values(array_unique(array_column($jtikStudents, 'unit_name')));
            if (!in_array('Teknik Informatika', $jtikUnits, true)
                || !in_array('Rekayasa Keamanan Siber', $jtikUnits, true)
                || in_array('Teknik Mesin', $jtikUnits, true)) {
                throw new RuntimeException(
                    'MASTER_STUDENTS untuk Staff TU Jurusan JTIK harus mencakup seluruh prodi JTIK dan mengecualikan JTM, didapat: ' . json_encode($jtikUnits)
                );
            }
        } finally {
            $this->deleteTempDocumentTypes(array_values($createdIds));
        }
    }

    /**
     * Mengeksekusi POST /staff/batch/validate dalam proses PHP terisolasi dan mengembalikan JSON respons.
     *
     * @param array<string, mixed> $postBody
     * @return array<string, mixed>
     */
    private function runBatchValidate(int $staffUserId, array $postBody): array {
        $postExport = var_export($postBody, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = {$postExport};
\$_FILES = [];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\BatchSubmissionController();
ob_start();
\$controller->validate(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_staff_batch_val_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "Eksekusi BatchSubmissionController::validate gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }

        $decoded = json_decode(trim($res['stdout']), true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Respons JSON validate() tidak valid: {$res['stdout']}");
        }

        return $decoded;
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

    public function testValidateEnforcesDocumentTypeAndOfficialParityOnServer(): void {
        $sysLainnyaId    = $this->findDocumentTypeIdByCode('SYS-LAINNYA');
        $langsungDosenId = $this->findDocumentTypeIdByCode('ACC-TA');
        $mandiriId       = $this->findDocumentTypeIdByCode('SBM-01');
        $magangTiId      = $this->findDocumentTypeIdByCode('SP-MAGANG-TI');
        $magangRksId     = $this->findDocumentTypeIdByCode('SP-MAGANG-RKS');
        $skAktifId       = $this->findDocumentTypeIdByCode('SK-AKTIF');

        $suffix = uniqid();
        $createdIds = $this->insertTempDocumentTypes([
            'jtm_jurusan' => [
                'name'      => "Surat Uji Validate JTM {$suffix}",
                'code'      => "TEST-BVAL-JTM-{$suffix}",
                'category'  => 'pejabat',
                'scope'     => 'jurusan',
                'unit_id'   => 101,
                'is_active' => 1,
            ],
        ]);

        try {
            $jtikValidSteps = json_encode([
                ['position_id' => 2, 'action_type' => 'sign'],
            ]);

            // 1. Staff TU Program Studi TI (1002): tolak prodi saudara, jurusan lain, sistem tersembunyi, dan non-pejabat
            $forbiddenForTi = [
                'prodi saudara (RKS)'  => $magangRksId,
                'jurusan lain (JTM)'   => $createdIds['jtm_jurusan'],
                'SYS-LAINNYA'          => $sysLainnyaId,
                'langsung_dosen'       => $langsungDosenId,
                'tanda_tangan_mandiri' => $mandiriId,
            ];
            foreach ($forbiddenForTi as $label => $docTypeId) {
                $this->assertValidateRejectsDocumentType(1002, $docTypeId, $jtikValidSteps, "Staff TU Program Studi TI -> {$label}");
            }

            // 2. Staff TU Jurusan JTIK (1001): tolak JTM & SYS-LAINNYA, terima SP-MAGANG-RKS (lanjut ke tahap berkas)
            foreach (['JTM' => $createdIds['jtm_jurusan'], 'SYS-LAINNYA' => $sysLainnyaId] as $label => $docTypeId) {
                $this->assertValidateRejectsDocumentType(1001, $docTypeId, $jtikValidSteps, "Staff TU Jurusan JTIK -> {$label}");
            }
            $jtikRksResp = $this->runBatchValidate(1001, [
                'document_type_id' => (string) $magangRksId,
                'route_steps'      => $jtikValidSteps,
                'documents_data'   => '[]',
            ]);
            if (str_contains((string) ($jtikRksResp['message'] ?? ''), 'Jenis dokumen tidak valid')) {
                throw new RuntimeException(
                    'Batch validate() untuk Staff TU Jurusan JTIK harus menerima SP-MAGANG-RKS, didapat: ' . json_encode($jtikRksResp)
                );
            }

            // 3. Staff TU Jurusan JTM (1101): tolak SK-AKTIF milik JTIK
            $this->assertValidateRejectsDocumentType(
                1101,
                $skAktifId,
                json_encode([['position_id' => 2101, 'action_type' => 'sign']]),
                'Staff TU Jurusan JTM -> SK-AKTIF JTIK'
            );

            // 4. Kesetaraan pejabat pada validate(): Staff TU Program Studi TI (1002) dapat memilih pejabat prodi saudara (Kaprodi RKS 2005)
            //    dan menolak pejabat jurusan lain (Kajur JTM 2101)
            $prodiSiblingOfficialResp = $this->runBatchValidate(1002, [
                'document_type_id' => (string) $magangTiId,
                'route_steps'      => json_encode([
                    ['position_id' => 2005, 'action_type' => 'verify'],
                    ['position_id' => 2, 'action_type' => 'sign'],
                ]),
                'documents_data'   => '[]',
            ]);
            if (str_contains((string) ($prodiSiblingOfficialResp['message'] ?? ''), 'Pejabat atau tindakan pada alur tidak valid')) {
                throw new RuntimeException(
                    'Batch validate() untuk Staff TU Program Studi TI harus menerima pejabat aktif satu Jurusan induk (Kaprodi RKS 2005), didapat: ' . json_encode($prodiSiblingOfficialResp)
                );
            }
            if (!str_contains((string) ($prodiSiblingOfficialResp['message'] ?? ''), 'berkas PDF')) {
                throw new RuntimeException(
                    'Setelah Jenis Dokumen & pejabat lulus validasi, validate() harus lanjut ke pemeriksaan berkas PDF, didapat: ' . json_encode($prodiSiblingOfficialResp)
                );
            }

            $prodiCrossJurusanOfficialResp = $this->runBatchValidate(1002, [
                'document_type_id' => (string) $magangTiId,
                'route_steps'      => json_encode([
                    ['position_id' => 2101, 'action_type' => 'sign'],
                ]),
                'documents_data'   => '[]',
            ]);
            if (($prodiCrossJurusanOfficialResp['success'] ?? true) !== false
                || !str_contains((string) ($prodiCrossJurusanOfficialResp['message'] ?? ''), 'Pejabat atau tindakan pada alur tidak valid')) {
                throw new RuntimeException(
                    'Batch validate() untuk Staff TU Program Studi TI harus menolak pejabat jurusan lain (Kajur JTM 2101), didapat: ' . json_encode($prodiCrossJurusanOfficialResp)
                );
            }
        } finally {
            $this->deleteTempDocumentTypes(array_values($createdIds));
        }
    }

    public function testFindStudentByNimAndResolveRouteForStudentRespectUnitScopeAndKepalaProdi(): void {
        $model = new \App\Models\StaffSubmission();
        $tiCtx    = $model->staffContext(1002);
        $jtikCtx  = $model->staffContext(1001);
        $d3tmCtx  = $model->staffContext(1201);
        $jtmCtx   = $model->staffContext(1101);
        if ($tiCtx === null || $jtikCtx === null || $d3tmCtx === null || $jtmCtx === null) {
            throw new RuntimeException('Konteks Staff TU uji tidak lengkap.');
        }

        // 1. Pencarian mahasiswa berdasarkan NIM menghormati cakupan unit aktif
        $tiOwn = $model->findStudentByNim('4332301001', $tiCtx['student_unit_ids']);
        if ($tiOwn === null || (int) $tiOwn['academic_unit_id'] !== 2) {
            throw new RuntimeException('Staff TU Program Studi TI harus menemukan mahasiswa prodi sendiri (4332301001).');
        }
        if ($model->findStudentByNim('202400501', $tiCtx['student_unit_ids']) !== null) {
            throw new RuntimeException('Staff TU Program Studi TI tidak boleh menemukan mahasiswa prodi saudara RKS (202400501).');
        }
        if ($model->findStudentByNim('202420101', $tiCtx['student_unit_ids']) !== null) {
            throw new RuntimeException('Staff TU Program Studi TI tidak boleh menemukan mahasiswa jurusan lain JTM (202420101).');
        }

        $jtikRks = $model->findStudentByNim('202400501', $jtikCtx['student_unit_ids']);
        if ($jtikRks === null || (int) $jtikRks['academic_unit_id'] !== 5) {
            throw new RuntimeException('Staff TU Jurusan JTIK harus menemukan mahasiswa prodi RKS (202400501).');
        }
        if ($model->findStudentByNim('202420101', $jtikCtx['student_unit_ids']) !== null) {
            throw new RuntimeException('Staff TU Jurusan JTIK tidak boleh menemukan mahasiswa JTM (202420101).');
        }

        if ($model->findStudentByNim('202420101', $d3tmCtx['student_unit_ids']) === null
            || $model->findStudentByNim('202420201', $d3tmCtx['student_unit_ids']) !== null) {
            throw new RuntimeException('Staff TU Program Studi Teknik Mesin hanya boleh menemukan mahasiswa D3-TM dan menolak D3-TKE.');
        }
        if ($model->findStudentByNim('202420201', $jtmCtx['student_unit_ids']) === null
            || $model->findStudentByNim('4332301001', $jtmCtx['student_unit_ids']) !== null) {
            throw new RuntimeException('Staff TU Jurusan JTM harus menemukan mahasiswa D3-TKE dan menolak mahasiswa JTIK.');
        }
        if ($model->findStudentByNim('4332301001', []) !== null) {
            throw new RuntimeException('findStudentByNim dengan cakupan unit kosong [] harus mengembalikan null.');
        }
        if ($model->findStudentByNim('202400501') === null) {
            throw new RuntimeException('findStudentByNim tanpa argumen kedua harus tetap kompatibel mundur.');
        }

        // 2. Resolusi rute per mahasiswa mencocokkan academic_unit_id & posisi "Kepala Program Studi ..." secara akurat
        $positions = [];
        foreach ($model->positionsFor($jtikCtx['jurusan_unit_ids']) as $pos) {
            $positions[(int) $pos['id']] = $pos;
        }
        $routeTemplate = [
            [
                'step_order'       => 1,
                'position_id'      => 1,
                'approver_user_id' => 3,
                'role_type'        => 'verifikator',
                'role_label'       => (string) $positions[1]['short_role'],
                'action_type'      => 'verify',
            ],
            [
                'step_order'       => 2,
                'position_id'      => 2,
                'approver_user_id' => 4,
                'role_type'        => 'penandatangan',
                'role_label'       => (string) $positions[2]['short_role'],
                'action_type'      => 'sign',
            ],
        ];

        $resolvedForRks = $model->resolveRouteForStudent($routeTemplate, $positions, $jtikRks);
        if ((int) ($resolvedForRks[0]['position_id'] ?? 0) !== 2005
            || (int) ($resolvedForRks[0]['approver_user_id'] ?? 0) !== 2005
            || (int) ($resolvedForRks[1]['position_id'] ?? 0) !== 2
            || (int) ($resolvedForRks[1]['approver_user_id'] ?? 0) !== 4) {
            throw new RuntimeException(
                'Resolusi rute untuk mahasiswa RKS harus memetakan Kaprodi ke Kaprodi RKS (2005) dan Kajur ke Kajur JTIK (2), didapat: '
                . json_encode($resolvedForRks)
            );
        }

        $resolvedForTi = $model->resolveRouteForStudent($routeTemplate, $positions, $tiOwn, true);
        if ((int) ($resolvedForTi[0]['position_id'] ?? 0) !== 1
            || (int) ($resolvedForTi[0]['approver_user_id'] ?? 0) !== 3
            || (int) ($resolvedForTi[1]['position_id'] ?? 0) !== 2) {
            throw new RuntimeException(
                'Resolusi rute untuk mahasiswa TI harus memetakan Kaprodi ke Kaprodi TI (1) dan Kajur ke Kajur JTIK (2), didapat: '
                . json_encode($resolvedForTi)
            );
        }

        // Staff TU Program Studi (remapKaprodiByStudentUnit = false) yang secara eksplisit memilih Kaprodi prodi saudara (RKS 2005)
        // untuk mahasiswa TI harus mempertahankan pilihan tersebut tanpa ditimpa diam-diam ke Kaprodi TI (1)
        $explicitSiblingRoute = [
            [
                'step_order'       => 1,
                'position_id'      => 2005,
                'approver_user_id' => 2005,
                'role_type'        => 'verifikator',
                'role_label'       => (string) $positions[2005]['short_role'],
                'action_type'      => 'verify',
            ],
            [
                'step_order'       => 2,
                'position_id'      => 2,
                'approver_user_id' => 4,
                'role_type'        => 'penandatangan',
                'role_label'       => (string) $positions[2]['short_role'],
                'action_type'      => 'sign',
            ],
        ];
        $resolvedExplicitForProdiStaff = $model->resolveRouteForStudent($explicitSiblingRoute, $positions, $tiOwn, false);
        if ((int) ($resolvedExplicitForProdiStaff[0]['position_id'] ?? 0) !== 2005
            || (int) ($resolvedExplicitForProdiStaff[0]['approver_user_id'] ?? 0) !== 2005
            || (int) ($resolvedExplicitForProdiStaff[1]['position_id'] ?? 0) !== 2) {
            throw new RuntimeException(
                'Staff TU Program Studi yang memilih Kaprodi prodi saudara (2005) secara eksplisit tidak boleh ditimpa diam-diam ke Kaprodi TI, didapat: '
                . json_encode($resolvedExplicitForProdiStaff)
            );
        }

        // 3. Klasifikasi jabatan struktural untuk posisi "Kepala Program Studi ..." dan "Kepala Jurusan ..."
        if (\App\Models\DocumentType::classifyStructuralRole('Kepala Program Studi Rekayasa Keamanan Siber') !== 'kaprodi') {
            throw new RuntimeException('classifyStructuralRole untuk Kepala Program Studi harus mengembalikan kaprodi.');
        }
        if (\App\Models\DocumentType::classifyStructuralRole('Kepala Jurusan Teknik Mesin') !== 'kajur') {
            throw new RuntimeException('classifyStructuralRole untuk Kepala Jurusan harus mengembalikan kajur.');
        }
    }

    public function testViewDropdownShowsHolderNameOnlyInStepRowAndKeepsRoleInAddStepModal(): void {
        $html = $this->renderBatchIndexHtml(1002);

        // 1. Modal Tambah Langkah (#modalPositionSelect) memakai pola 2-tahap:
        //    Jabatan Struktural aktif dalam jurusan induk + satu opsi "Dosen" + dropdown kondisional Pilih Dosen
        $modalLabels = array_values($this->extractSelectOptions($html, 'modalPositionSelect'));
        $expectedModalSnippets = [
            'Kaprodi Teknik Informatika',
            'Kajur Jurusan Teknik Informatika dan Komputer',
            'Kaprodi Rekayasa Keamanan Siber',
            'Dosen',
        ];
        foreach ($expectedModalSnippets as $snippet) {
            $found = false;
            foreach ($modalLabels as $label) {
                if (str_contains($label, $snippet)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                throw new RuntimeException(
                    "Dropdown modal Tambah Langkah harus memuat jabatan struktural aktif / opsi 'Dosen': '{$snippet}'."
                );
            }
        }
        if (!str_contains($html, 'id="modalDosenField"') || !str_contains($html, 'id="modalDosenSelect"') || !str_contains($html, 'id="modalPositionHolder"')) {
            throw new RuntimeException(
                'Modal Tambah Langkah harus menyertakan pratinjau pejabat (#modalPositionHolder) dan dropdown kondisional Pilih Dosen (#modalDosenField / #modalDosenSelect).'
            );
        }

        // 2. Baris langkah Alur Dokumen (renderWorkflowSteps) menampilkan nama dosen + nama unit (bukan short_role)
        if (!preg_match('/function\s+renderWorkflowSteps\s*\(\s*\)\s*\{(.*?)\n\}/s', $html, $renderFn)) {
            throw new RuntimeException('Fungsi JS renderWorkflowSteps() tidak ditemukan pada view Pengajuan Massal.');
        }
        $fnBody = $renderFn[1];
        if (str_contains($fnBody, 'position.short_role')) {
            throw new RuntimeException(
                'Dropdown pejabat pada baris langkah Alur Dokumen tidak boleh menampilkan short_role.'
            );
        }
        if (!str_contains($fnBody, 'position.unit_name')) {
            throw new RuntimeException(
                'Dropdown pejabat pada baris langkah Alur Dokumen wajib menampilkan nama unit (position.unit_name).'
            );
        }
        if (!str_contains($fnBody, 'position.holder_name')) {
            throw new RuntimeException(
                'Dropdown pejabat pada baris langkah Alur Dokumen wajib merender position.holder_name.'
            );
        }
        if (!str_contains($fnBody, 'batch-step-position-select')) {
            throw new RuntimeException(
                'Select pejabat pada baris langkah Alur Dokumen harus memiliki class batch-step-position-select untuk kontrol overflow.'
            );
        }

        // 3. Helper JS isKaprodiRole & isKajurRole mengenali format seeded "Kepala Program Studi" & "Kepala Jurusan"
        if (!preg_match('/function\s+isKaprodiRole\s*\([^)]*\)\s*\{(.*?)\n\}/s', $html, $kaprodiFn)
            || !str_contains($kaprodiFn[1], 'kepala program studi')) {
            throw new RuntimeException('isKaprodiRole() harus mengenali jabatan "Kepala Program Studi".');
        }
        if (!preg_match('/function\s+isKajurRole\s*\([^)]*\)\s*\{(.*?)\n\}/s', $html, $kajurFn)
            || !str_contains($kajurFn[1], 'kepala jurusan')) {
            throw new RuntimeException('isKajurRole() harus mengenali jabatan "Kepala Jurusan".');
        }
    }

    /**
     * Mengekstrak blok deklarasi CSS untuk selector tertentu di luar @media (aturan desktop dasar).
     */
    private function extractTopLevelCssDeclarations(string $css, string $selector): string {
        $noComments = (string) preg_replace('/\/\*.*?\*\//s', '', $css);
        // Hilangkan blok @media { ... } bersarang satu tingkat agar kita hanya memverifikasi aturan desktop dasar
        $topLevel = (string) preg_replace('/@media[^{]+\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}/s', '', $noComments);

        $declarations = [];
        if (preg_match_all('/([^{}]+)\{([^{}]*)\}/s', $topLevel, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $selectors = array_map('trim', explode(',', $m[1]));
                if (in_array($selector, $selectors, true)) {
                    $declarations[] = $m[2];
                }
            }
        }
        return implode("\n", $declarations);
    }

    public function testCssEnforcesFlexOverflowPreventionOnWorkflowStepRows(): void {
        $cssPath = BASE_PATH . '/public/css/batch-submission.css';
        $css = file_get_contents($cssPath);
        if ($css === false) {
            throw new RuntimeException("Stylesheet {$cssPath} tidak ditemukan.");
        }

        $minWidthSelectors = [
            '.batch-left-column',
            '.batch-step-item',
            '.batch-step-left',
            '.batch-step-info',
            '.batch-step-user-row',
        ];
        foreach ($minWidthSelectors as $selector) {
            $decl = $this->extractTopLevelCssDeclarations($css, $selector);
            if (!preg_match('/\bmin-width\s*:\s*0(?:px)?\s*;/i', $decl)) {
                throw new RuntimeException(
                    "Aturan CSS desktop untuk {$selector} wajib menyertakan 'min-width: 0;' untuk mencegah flex overflow."
                );
            }
        }

        $flexShrinkSelectors = [
            '.batch-step-user-icon',
            '.batch-step-right',
        ];
        foreach ($flexShrinkSelectors as $selector) {
            $decl = $this->extractTopLevelCssDeclarations($css, $selector);
            if (!preg_match('/\bflex-shrink\s*:\s*0\s*;/i', $decl)) {
                throw new RuntimeException(
                    "Aturan CSS desktop untuk {$selector} wajib menyertakan 'flex-shrink: 0;' agar ikon dan kontrol aksi tetap utuh."
                );
            }
        }

        $selectDecl = $this->extractTopLevelCssDeclarations($css, '.batch-step-user-row .batch-step-action-select')
            . "\n" . $this->extractTopLevelCssDeclarations($css, '.batch-step-position-select');
        foreach ([
            'max-width: 100%'        => '/\bmax-width\s*:\s*100%\s*;/i',
            'min-width: 0'           => '/\bmin-width\s*:\s*0(?:px)?\s*;/i',
            'overflow: hidden'       => '/\boverflow\s*:\s*hidden\s*;/i',
            'text-overflow: ellipsis' => '/\btext-overflow\s*:\s*ellipsis\s*;/i',
        ] as $ruleLabel => $pattern) {
            if (!preg_match($pattern, $selectDecl)) {
                throw new RuntimeException(
                    "Aturan CSS select pejabat pada baris langkah (.batch-step-user-row .batch-step-action-select / .batch-step-position-select) wajib memiliki '{$ruleLabel}'."
                );
            }
        }
    }
}
