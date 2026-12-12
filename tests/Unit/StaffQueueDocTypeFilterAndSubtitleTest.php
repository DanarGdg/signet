<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;

/**
 * Pengujian Issue 01:
 * Filter Jenis Dokumen & Subjudul Dinamis pada Antrean Dokumen Staff TU.
 */
class StaffQueueDocTypeFilterAndSubtitleTest {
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
            'testStaffProdiDropdownOnlyShowsOwnProdiParentJurusanAndGlobalLingkupPemeriksaanProdi',
            'testStaffJurusanAndCrossJurusanDropdownRespectUnitAndLingkupPemeriksaan',
            'testQueueSubtitleDisplaysLoggedInStaffAcademicUnitNameDynamically',
            'testDocumentTypeFilterWorksSynchronouslyOnFullLoadAndAjaxQueue',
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
     * Mengeksekusi aksi pada DocumentQueueController dalam proses PHP terisolasi
     * menggunakan sesi Staff TU tertentu.
     *
     * @param array<string, mixed> $getParams
     */
    private function runQueueControllerAction(int $staffUserId, string $method, array $getParams = []): string {
        $getExport = var_export($getParams, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_GET = {$getExport};
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\DocumentQueueController();
ob_start();
\$controller->{$method}(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_queue_scope_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "Eksekusi DocumentQueueController::{$method} gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }

        return $res['stdout'];
    }

    /**
     * @param array<string, mixed> $getParams
     */
    private function renderQueueHtml(int $staffUserId, array $getParams = []): string {
        return $this->runQueueControllerAction($staffUserId, 'index', $getParams);
    }

    /**
     * @param array<string, mixed> $getParams
     * @return array<string, mixed>
     */
    private function fetchApiQueueJson(int $staffUserId, array $getParams = []): array {
        $stdout = $this->runQueueControllerAction($staffUserId, 'apiQueue', $getParams);
        $decoded = json_decode($stdout, true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Respons apiQueue bukan JSON valid: {$stdout}");
        }

        return $decoded;
    }

    /**
     * Mengekstrak daftar label <option> (kecuali opsi default kosong) dari dropdown #queueTypeSelect.
     *
     * @return array<int, string> map id => label
     */
    private function extractQueueTypeOptions(string $html): array {
        if (!preg_match('/<select[^>]*id="queueTypeSelect"[^>]*>(.*?)<\/select>/si', $html, $selectMatch)) {
            throw new RuntimeException('Dropdown #queueTypeSelect tidak ditemukan pada HTML Antrean Dokumen.');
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

    private function extractPageSubtitle(string $html): string {
        if (!preg_match('/<p[^>]*class="[^"]*staff-page-subtitle[^"]*"[^>]*>(.*?)<\/p>/si', $html, $m)) {
            throw new RuntimeException('Elemen subjudul .staff-page-subtitle tidak ditemukan pada HTML Antrean Dokumen.');
        }

        return trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Menyisipkan beberapa baris Jenis Dokumen sementara untuk keperluan uji.
     *
     * @param array<string, array{name:string, code:string, scope:string, unit_id:?int, is_active:int}> $fixtures
     * @return array<string, int>
     */
    private function insertTempDocumentTypes(array $fixtures): array {
        $insert = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active)
            VALUES (:name, :code, 'pejabat', :scope, :unit_id, 1, 'Uji otomatis', :is_active)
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
     * Menghapus baris Jenis Dokumen sementara yang dibuat selama uji.
     *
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

    public function testStaffProdiDropdownOnlyShowsOwnProdiParentJurusanAndGlobalLingkupPemeriksaanProdi(): void {
        // Tambahkan sementara satu Jenis Dokumen global berlingkup pemeriksaan prodi aktif dan satu tipe prodi TI nonaktif
        $suffix = uniqid();
        $fixtures = [
            'global'   => ['name' => "Surat Uji Global Prodi {$suffix}", 'code' => "TEST-GLB-PRODI-{$suffix}",   'scope' => 'prodi', 'unit_id' => null, 'is_active' => 1],
            'inactive' => ['name' => "Surat Uji Nonaktif TI {$suffix}",  'code' => "TEST-INACTIVE-TI-{$suffix}", 'scope' => 'prodi', 'unit_id' => 2,    'is_active' => 0],
        ];
        $createdIds = $this->insertTempDocumentTypes($fixtures);

        try {
            // Staff TU Program Studi Teknik Informatika (user 1002, unit 2, parent JTIK 1)
            $labels = array_values($this->extractQueueTypeOptions($this->renderQueueHtml(1002)));

            $this->assertOptionsPresent($labels, [
                'Surat Pengantar Magang — TI',
                'Surat Persetujuan MBKM',
                $fixtures['global']['name'],
            ], 'Staff TU Program Studi TI');

            $this->assertOptionsAbsent($labels, [
                'Surat Pengantar Magang — RKS',
                'Surat Pengantar Magang — TKJ',
                'Surat Pengantar Magang — TMD',
                'Surat Pengantar Magang — TMJ',
                'Surat Keterangan Mahasiswa Aktif',
                'Surat Rekomendasi Lomba',
                'Persetujuan Pembimbing Tugas Akhir',
                'Surat Bebas Perpustakaan / Mandiri',
                'Pengajuan Bebas Template (Lainnya)',
                $fixtures['inactive']['name'],
            ], 'Staff TU Program Studi TI');
        } finally {
            $this->deleteTempDocumentTypes(array_values($createdIds));
        }
    }

    public function testStaffJurusanAndCrossJurusanDropdownRespectUnitAndLingkupPemeriksaan(): void {
        $suffix = uniqid();
        $fixtures = [
            'global_jurusan' => ['name' => "Surat Uji Global Jurusan {$suffix}", 'code' => "TEST-GLB-JUR-{$suffix}",  'scope' => 'jurusan', 'unit_id' => null, 'is_active' => 1],
            'global_prodi'   => ['name' => "Surat Uji Global Prodi {$suffix}",   'code' => "TEST-GLB-PRD-{$suffix}",  'scope' => 'prodi',   'unit_id' => null, 'is_active' => 1],
            'jtm_jurusan'    => ['name' => "Surat Uji JTM Jurusan {$suffix}",    'code' => "TEST-JTM-JUR-{$suffix}",  'scope' => 'jurusan', 'unit_id' => 101,  'is_active' => 1],
            'jtm_prodi'      => ['name' => "Surat Uji D3TM Prodi {$suffix}",     'code' => "TEST-D3TM-PRD-{$suffix}", 'scope' => 'prodi',   'unit_id' => 201,  'is_active' => 1],
            'jtik_inactive'  => ['name' => "Surat Uji JTIK Nonaktif {$suffix}",  'code' => "TEST-JTIK-OFF-{$suffix}", 'scope' => 'jurusan', 'unit_id' => 1,    'is_active' => 0],
        ];
        $createdIds = $this->insertTempDocumentTypes($fixtures);

        try {
            // 1. Staff TU Jurusan JTIK (user 1001, unit 1) — hanya berlingkup jurusan (ADR-0018)
            $jtikLabels = array_values($this->extractQueueTypeOptions($this->renderQueueHtml(1001)));
            $this->assertOptionsPresent($jtikLabels, [
                'Surat Keterangan Mahasiswa Aktif',
                'Surat Rekomendasi Lomba',
                $fixtures['global_jurusan']['name'],
            ], 'Staff TU Jurusan JTIK');

            $this->assertOptionsAbsent($jtikLabels, [
                'Surat Persetujuan MBKM',
                'Surat Pengantar Magang — TI',
                'Surat Pengantar Magang — TMD',
                'Surat Pengantar Magang — TMJ',
                'Surat Pengantar Magang — RKS',
                'Surat Pengantar Magang — TKJ',
                $fixtures['global_prodi']['name'],
                $fixtures['jtm_jurusan']['name'],
                $fixtures['jtm_prodi']['name'],
                $fixtures['jtik_inactive']['name'],
                'Persetujuan Pembimbing Tugas Akhir',
                'Surat Bebas Perpustakaan / Mandiri',
                'Pengajuan Bebas Template (Lainnya)',
            ], 'Staff TU Jurusan JTIK');

            // 1b. Staff TU Keuangan JTIK (user 912, unit 1) — selaras dengan Staff TU Jurusan (ADR-0018)
            $keuanganLabels = array_values($this->extractQueueTypeOptions($this->renderQueueHtml(912)));
            $this->assertOptionsPresent($keuanganLabels, [
                'Surat Keterangan Mahasiswa Aktif',
                'Surat Rekomendasi Lomba',
                $fixtures['global_jurusan']['name'],
            ], 'Staff TU Keuangan JTIK');

            $this->assertOptionsAbsent($keuanganLabels, [
                'Surat Persetujuan MBKM',
                'Surat Pengantar Magang — TI',
                $fixtures['global_prodi']['name'],
                $fixtures['jtm_jurusan']['name'],
                $fixtures['jtm_prodi']['name'],
            ], 'Staff TU Keuangan JTIK');

            // 2. Staff TU Jurusan JTM (user 1101, unit 101) — hanya berlingkup jurusan (ADR-0018)
            $jtmLabels = array_values($this->extractQueueTypeOptions($this->renderQueueHtml(1101)));
            $this->assertOptionsPresent($jtmLabels, [
                $fixtures['jtm_jurusan']['name'],
                $fixtures['global_jurusan']['name'],
            ], 'Staff TU Jurusan JTM');

            $this->assertOptionsAbsent($jtmLabels, [
                $fixtures['jtm_prodi']['name'],
                $fixtures['global_prodi']['name'],
                'Surat Keterangan Mahasiswa Aktif',
                'Surat Rekomendasi Lomba',
                'Surat Persetujuan MBKM',
                'Surat Pengantar Magang — TI',
                'Persetujuan Pembimbing Tugas Akhir',
                'Surat Bebas Perpustakaan / Mandiri',
                'Pengajuan Bebas Template (Lainnya)',
            ], 'Staff TU Jurusan JTM');

            // 3. Staff TU Program Studi Teknik Mesin di bawah JTM (user 1201, unit 201)
            $d3tmLabels = array_values($this->extractQueueTypeOptions($this->renderQueueHtml(1201)));
            $this->assertOptionsPresent($d3tmLabels, [
                $fixtures['jtm_prodi']['name'],
                $fixtures['global_prodi']['name'],
            ], 'Staff TU Program Studi Teknik Mesin');

            $this->assertOptionsAbsent($d3tmLabels, [
                $fixtures['jtm_jurusan']['name'],
                $fixtures['global_jurusan']['name'],
                'Surat Pengantar Magang — TI',
                'Surat Persetujuan MBKM',
            ], 'Staff TU Program Studi Teknik Mesin');
        } finally {
            $this->deleteTempDocumentTypes(array_values($createdIds));
        }
    }

    public function testQueueSubtitleDisplaysLoggedInStaffAcademicUnitNameDynamically(): void {
        $cases = [
            [
                'user_id'       => 1002,
                'must_contain'  => 'Teknik Informatika',
                'must_not_have' => null,
                'label'         => 'Staff TU Program Studi TI',
            ],
            [
                'user_id'       => 1003,
                'must_contain'  => 'Teknik Multimedia Digital',
                'must_not_have' => 'Teknik Informatika',
                'label'         => 'Staff TU Program Studi TMD',
            ],
            [
                'user_id'       => 1001,
                'must_contain'  => 'Jurusan Teknik Informatika dan Komputer',
                'must_not_have' => null,
                'label'         => 'Staff TU Jurusan JTIK',
            ],
            [
                'user_id'       => 1101,
                'must_contain'  => 'Jurusan Teknik Mesin',
                'must_not_have' => 'Teknik Informatika',
                'label'         => 'Staff TU Jurusan JTM',
            ],
            [
                'user_id'       => 1201,
                'must_contain'  => 'Teknik Mesin',
                'must_not_have' => 'Teknik Informatika',
                'label'         => 'Staff TU Program Studi Teknik Mesin',
            ],
        ];

        foreach ($cases as $case) {
            $subtitle = $this->extractPageSubtitle($this->renderQueueHtml($case['user_id']));
            if (!str_contains($subtitle, $case['must_contain'])) {
                throw new RuntimeException(
                    "Subjudul {$case['label']} harus memuat '{$case['must_contain']}', ditemukan: '{$subtitle}'."
                );
            }
            if ($case['must_not_have'] !== null && str_contains($subtitle, $case['must_not_have'])) {
                throw new RuntimeException(
                    "Subjudul {$case['label']} tidak boleh memuat teks hardcoded '{$case['must_not_have']}', ditemukan: '{$subtitle}'."
                );
            }
        }
    }

    public function testDocumentTypeFilterWorksSynchronouslyOnFullLoadAndAjaxQueue(): void {
        $suffix = uniqid();
        $codeMagang = "TEST-QFLT-MAGANG-{$suffix}";
        $codeMbkm   = "TEST-QFLT-MBKM-{$suffix}";
        $codeAktif  = "TEST-QFLT-AKTIF-{$suffix}";

        $insert = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id,
                created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, is_route_customized, file_path, notes, created_at, updated_at
            ) VALUES (
                :code, :title, :title, :type_id,
                1, 'mahasiswa', 1, 2,
                'pejabat', 'checking_staff', 1, 0, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 'Uji filter antrean', NOW(), NOW()
            )
            RETURNING id
        ");

        // Tekan trigger fallback audit secara transaction-local (ADR-0012) saat menyiapkan fixture uji
        $this->db->beginTransaction();
        try {
            $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
            $insert->execute(['code' => $codeMagang, 'title' => "Uji Filter Magang {$suffix}", 'type_id' => 2]);
            $docMagangId = (int) $insert->fetchColumn();

            $insert->execute(['code' => $codeMbkm, 'title' => "Uji Filter MBKM {$suffix}", 'type_id' => 3]);
            $docMbkmId = (int) $insert->fetchColumn();

            $insert->execute(['code' => $codeAktif, 'title' => "Uji Filter SK Aktif {$suffix}", 'type_id' => 1]);
            $docAktifId = (int) $insert->fetchColumn();
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        try {
            // 1. Full page load dengan ?type=2 untuk Staff TU Program Studi TI (user 1002)
            $fullHtml = $this->renderQueueHtml(1002, ['type' => '2']);
            if (!preg_match('/<option\s+value="2"\s+selected>/i', $fullHtml)) {
                throw new RuntimeException('Muat halaman penuh dengan ?type=2 harus menandai opsi value="2" sebagai selected.');
            }
            if (!str_contains($fullHtml, $codeMagang)) {
                throw new RuntimeException("Muat halaman penuh dengan ?type=2 harus menampilkan dokumen {$codeMagang}.");
            }
            if (str_contains($fullHtml, $codeMbkm)) {
                throw new RuntimeException("Muat halaman penuh dengan ?type=2 TIDAK BOLEH menampilkan dokumen jenis lain ({$codeMbkm}).");
            }

            // 2. Pembaruan AJAX (apiQueue) dengan type=3 untuk Staff TU Program Studi TI (user 1002)
            $ajaxProdi = $this->fetchApiQueueJson(1002, ['tab' => 'needs_review', 'type' => '3']);
            if (empty($ajaxProdi['success'])) {
                throw new RuntimeException('apiQueue harus mengembalikan success=true untuk Staff TU Program Studi TI.');
            }
            $prodiCodes = array_column($ajaxProdi['data'] ?? [], 'submission_code');
            if (!in_array($codeMbkm, $prodiCodes, true)) {
                throw new RuntimeException("apiQueue dengan type=3 harus memuat dokumen {$codeMbkm}.");
            }
            if (in_array($codeMagang, $prodiCodes, true)) {
                throw new RuntimeException("apiQueue dengan type=3 TIDAK BOLEH memuat dokumen jenis lain ({$codeMagang}).");
            }

            // 3. Pembaruan AJAX dengan type=1 (jurusan) & type=2 (prodi) untuk Staff TU Jurusan JTIK (user 1001) & isolasi JTM (user 1101)
            $ajaxJtikJur = $this->fetchApiQueueJson(1001, ['tab' => 'needs_review', 'type' => '1']);
            $jtikJurCodes = array_column($ajaxJtikJur['data'] ?? [], 'submission_code');
            if (!in_array($codeAktif, $jtikJurCodes, true) || in_array($codeMagang, $jtikJurCodes, true) || in_array($codeMbkm, $jtikJurCodes, true)) {
                throw new RuntimeException('apiQueue Staff TU Jurusan JTIK dengan type=1 harus menyaring akurat ke dokumen berlingkup jurusan saja.');
            }

            $ajaxJtikProdi = $this->fetchApiQueueJson(1001, ['tab' => 'needs_review', 'type' => '2']);
            $jtikProdiCodes = array_column($ajaxJtikProdi['data'] ?? [], 'submission_code');
            if (in_array($codeMagang, $jtikProdiCodes, true) || in_array($codeMbkm, $jtikProdiCodes, true)) {
                throw new RuntimeException('apiQueue Staff TU Jurusan JTIK TIDAK BOLEH membocorkan dokumen prodi meski parameter type=2 dikirim.');
            }

            $ajaxJtm = $this->fetchApiQueueJson(1101, ['tab' => 'needs_review', 'type' => '1']);
            $jtmCodes = array_column($ajaxJtm['data'] ?? [], 'submission_code');
            if (in_array($codeAktif, $jtmCodes, true) || in_array($codeMagang, $jtmCodes, true) || in_array($codeMbkm, $jtmCodes, true)) {
                throw new RuntimeException('apiQueue Staff TU Jurusan JTM TIDAK BOLEH membocorkan dokumen JTIK meski parameter type=1 dikirim.');
            }
        } finally {
            $this->db->beginTransaction();
            try {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', true)");
                $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");

                $auditStmt = $this->db->prepare('DELETE FROM audit_logs WHERE document_id IN (:id1, :id2, :id3)');
                $auditStmt->execute(['id1' => $docMagangId, 'id2' => $docMbkmId, 'id3' => $docAktifId]);

                $stmt = $this->db->prepare('DELETE FROM documents WHERE id IN (:id1, :id2, :id3)');
                $stmt->execute(['id1' => $docMagangId, 'id2' => $docMbkmId, 'id3' => $docAktifId]);
                $this->db->commit();
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }
        }
    }
}
