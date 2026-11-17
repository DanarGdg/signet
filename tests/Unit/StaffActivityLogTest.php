<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AuditLog;
use Core\Database;
use PDO;
use RuntimeException;

class StaffActivityLogTest {
    private AuditLog $auditLogModel;
    private PDO $db;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
        $this->auditLogModel = new AuditLog();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testAuditLogModelGetDbAuditLogsAndCounts',
            'testAuditLogModelPaginationAndFiltering',
            'testAuditLogFlowChangesJsonDissection',
            'testActivityLogControllerViewRenderWithoutHardcodedMock',
            'testAuditLogModelDirectDosenAndSettingsTabs',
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

    public function testAuditLogModelGetDbAuditLogsAndCounts(): void {
        $counts = $this->auditLogModel->getActivityLogCounts();

        if (!isset($counts['badgeCounts'], $counts['subfilterCountsAktivitas'], $counts['subfilterCountsAlur'])) {
            throw new RuntimeException("Format getCounts() tidak memuat badgeCounts atau subfilterCounts");
        }

        $badge = $counts['badgeCounts'];
        foreach (['aktivitas', 'alur', 'dosen', 'pengaturan'] as $tabKey) {
            if (!array_key_exists($tabKey, $badge)) {
                throw new RuntimeException("badgeCounts kehilangan tab: {$tabKey}");
            }
            if ($badge[$tabKey] < 0) {
                throw new RuntimeException("Nilai count badge {$tabKey} tidak valid (< 0)");
            }
        }

        $subAktivitas = $counts['subfilterCountsAktivitas'];
        foreach (['semua', 'pemeriksaan', 'pengajuan', 'nomor', 'alur'] as $subKey) {
            if (!array_key_exists($subKey, $subAktivitas)) {
                throw new RuntimeException("subfilterCountsAktivitas kehilangan kategori: {$subKey}");
            }
        }
    }

    public function testAuditLogModelPaginationAndFiltering(): void {
        // Query tab aktivitas dengan pagination
        $result = $this->auditLogModel->getFilteredLogs([
            'tab'     => 'aktivitas',
            'subtab'  => 'semua',
            'search'  => '',
            'periode' => 'semua',
            'pelaku'  => 'all',
            'page'    => 1,
            'perPage' => 5,
        ]);

        if (!isset($result['logs'], $result['totalFiltered'], $result['totalPages'])) {
            throw new RuntimeException("getFilteredLogs harus mengembalikan logs, totalFiltered, dan totalPages");
        }

        if (count($result['logs']) > 5) {
            throw new RuntimeException("Jumlah log melebihi perPage (5)");
        }

        // Test search filter
        $searchResult = $this->auditLogModel->getFilteredLogs([
            'tab'     => 'aktivitas',
            'subtab'  => 'semua',
            'search'  => 'NON_EXISTENT_QUERY_XYZ_999',
            'periode' => 'semua',
            'pelaku'  => 'all',
            'page'    => 1,
            'perPage' => 5,
        ]);

        if ($searchResult['totalFiltered'] !== 0 || !empty($searchResult['logs'])) {
            throw new RuntimeException("Pencarian non-existent harus menghasilkan 0 totalFiltered");
        }
    }

    public function testAuditLogFlowChangesJsonDissection(): void {
        // Insert sample alur log with changes_json to test parsing
        $testDocId = (int)$this->db->query("SELECT id FROM documents LIMIT 1")->fetchColumn();
        $sampleJson = json_encode([
            'flow_before' => [
                ['name' => 'Periksa', 'status' => 'normal'],
                ['name' => 'Kaprodi', 'status' => 'normal'],
            ],
            'flow_after' => [
                ['name' => 'Periksa', 'status' => 'normal'],
                ['name' => 'Kaprodi', 'status' => 'modified'],
                ['name' => 'Kajur', 'status' => 'added'],
            ],
            'alasan' => 'Perlu pengesahan tingkat jurusan.',
            'subtab' => 'per_dokumen',
        ]);

        $stmt = $this->db->prepare("
            INSERT INTO audit_logs (user_id, document_id, action, description, changes_json, created_at)
            VALUES (1, :doc_id, 'CUSTOMIZE_APPROVAL_ROUTE', 'Penyesuaian alur uji coba', :json, NOW())
        ");
        $stmt->execute([
            'doc_id' => $testDocId ?: null,
            'json'   => $sampleJson,
        ]);
        $insertedId = (int)$this->db->lastInsertId();

        try {
            $alurLogs = $this->auditLogModel->getFilteredLogs([
                'tab'     => 'alur',
                'subtab'  => 'per_dokumen',
                'search'  => '',
                'periode' => 'semua',
                'pelaku'  => 'all',
                'page'    => 1,
                'perPage' => 10,
            ]);

            $found = null;
            foreach ($alurLogs['logs'] as $log) {
                if (($log['id'] ?? 0) === $insertedId) {
                    $found = $log;
                    break;
                }
            }

            if (!$found) {
                throw new RuntimeException("Log alur yang baru dimasukkan tidak ditemukan di hasil getFilteredLogs('alur')");
            }

            if (empty($found['flow_before']) || count($found['flow_before']) !== 2) {
                throw new RuntimeException("flow_before gagal dibedah dari changes_json");
            }

            if (empty($found['flow_after']) || count($found['flow_after']) !== 3) {
                throw new RuntimeException("flow_after gagal dibedah dari changes_json");
            }

            if (($found['alasan'] ?? '') !== 'Perlu pengesahan tingkat jurusan.') {
                throw new RuntimeException("alasan alur gagal diekstrak dari changes_json");
            }
        } finally {
            // Cleanup test row
            $this->db->exec("DELETE FROM audit_logs WHERE id = {$insertedId}");
        }
    }

    public function testActivityLogControllerViewRenderWithoutHardcodedMock(): void {
        ob_start();
        $tab = 'aktivitas';
        $subtab = 'semua';
        $search = '';
        $periode = '30';
        $pelaku = 'all';
        $prodi = 'all';
        $badgeCounts = ['aktivitas' => 1, 'alur' => 0, 'dosen' => 0, 'pengaturan' => 0];
        $subfilterCountsAktivitas = ['semua' => 1, 'pemeriksaan' => 1, 'pengajuan' => 0, 'nomor' => 0, 'alur' => 0];
        $subfilterCountsAlur = ['per_dokumen' => 0, 'alur_default' => 0];
        $logs = [
            [
                'id'                    => 9999,
                'waktu_tanggal'         => '17 November 2026',
                'waktu_jam'             => '11.00',
                'pelaku_name'           => 'Staff Nyata',
                'pelaku_role'           => 'Admin Prodi',
                'aktivitas_label'       => 'Memeriksa',
                'aktivitas_badge_class' => 'badge-forward',
                'dokumen_title'         => 'Dokumen Uji Coba Dinamis',
                'no_dokumen'            => 'PGJ-2026-TEST',
                'catatan'               => 'Uji coba view dinamis tanpa mock figma',
                'ip_address'            => '127.0.0.1',
                'doc_id'                => 1,
            ]
        ];
        $totalFiltered = 1;
        $currentPage = 1;
        $totalPages = 1;
        $perPage = 7;
        $startRow = 1;
        $endRow = 1;
        $staffRoleBadge = 'Admin Prodi Teknik Informatika';
        $unitName = 'Teknik Informatika';
        $pelakuList = [
            ['name' => 'Staff Nyata', 'role_label' => 'Admin Prodi'],
        ];

        require BASE_PATH . '/app/Views/staff/activity-logs/index.php';
        $renderedHtml = ob_get_clean();

        // Verifikasi tidak ada nama fiktif Figma
        foreach (['Nadia Putri', 'Kaylay', 'Rudi Hartono', 'Dewi Lestari'] as $mockName) {
            if (str_contains($renderedHtml, "<option value=\"{$mockName}\"")) {
                throw new RuntimeException("View masih memuat dropdown mock hardcoded: {$mockName}");
            }
        }

        // Verifikasi badge identitas dinamis pada header
        if (!str_contains($renderedHtml, 'Admin Prodi Teknik Informatika')) {
            throw new RuntimeException("Header view harus menampilkan badge peran dinamis staf");
        }

        // Verifikasi data log tampil
        if (!str_contains($renderedHtml, 'Dokumen Uji Coba Dinamis') || !str_contains($renderedHtml, 'PGJ-2026-TEST')) {
            throw new RuntimeException("Data log nyata tidak ter-render dengan benar");
        }
    }

    public function testAuditLogModelDirectDosenAndSettingsTabs(): void {
        // Uji query tab dosen
        $dosenResult = $this->auditLogModel->getFilteredLogs([
            'tab'     => 'dosen',
            'subtab'  => '',
            'search'  => '',
            'periode' => 'semua',
            'pelaku'  => 'all',
            'page'    => 1,
            'perPage' => 10,
        ]);
        if (!isset($dosenResult['logs'], $dosenResult['totalFiltered'])) {
            throw new RuntimeException("Hasil query tab dosen tidak valid");
        }

        // Uji query tab pengaturan
        $pengaturanResult = $this->auditLogModel->getFilteredLogs([
            'tab'     => 'pengaturan',
            'subtab'  => '',
            'search'  => '',
            'periode' => 'semua',
            'pelaku'  => 'all',
            'page'    => 1,
            'perPage' => 10,
        ]);
        if (!isset($pengaturanResult['logs'], $pengaturanResult['totalFiltered'])) {
            throw new RuntimeException("Hasil query tab pengaturan tidak valid");
        }
    }
}
