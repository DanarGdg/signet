<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AuditLog;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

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
            'testAuditLogModelReturnsNoFakeFallbacksForEmptyOptionalColumns',
            'testActivityLogViewRendersNeutralEmptyMarkers',
            'testStructuredMetadataRecordedForFlowAndConfig',
            'testDocumentTypeFlowAuditMetadataMatchesAuditLogTab',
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
            RETURNING id
        ");
        $stmt->execute([
            'doc_id' => $testDocId ?: null,
            'json'   => $sampleJson,
        ]);
        $insertedId = (int)$stmt->fetchColumn();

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
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            $this->db->exec("DELETE FROM audit_logs WHERE id = {$insertedId}");
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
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

    public function testAuditLogModelReturnsNoFakeFallbacksForEmptyOptionalColumns(): void {
        $marker = 'TEST_NO_FAKE_' . uniqid();
        $insertedIds = [];

        try {
            // 1. Entri aktivitas tanpa document_id dan tanpa description
            $stmt1 = $this->db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (NULL, NULL, :action, NULL, NOW())
                RETURNING id
            ");
            $stmt1->execute(['action' => $marker . '_ACT']);
            $idAct = (int)$stmt1->fetchColumn();
            $insertedIds[] = $idAct;

            // 2. Entri alur tanpa flow_before dan tanpa alasan
            $stmt2 = $this->db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, changes_json, created_at)
                VALUES (NULL, NULL, 'UPDATE_FLOW', :desc, :json, NOW())
                RETURNING id
            ");
            $stmt2->execute([
                'desc' => $marker . '_ALUR',
                'json' => json_encode(['flow_after' => [['name' => 'Kajur', 'status' => 'added']]]),
            ]);
            $idAlur = (int)$stmt2->fetchColumn();
            $insertedIds[] = $idAlur;

            // 3. Entri dosen tanpa document_id / dosen_tujuan
            $stmt3 = $this->db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (NULL, NULL, 'SUBMIT_LECTURER_REQUEST', :desc, NOW())
                RETURNING id
            ");
            $stmt3->execute(['desc' => $marker . '_DOSEN']);
            $idDosen = (int)$stmt3->fetchColumn();
            $insertedIds[] = $idDosen;

            // 4. Entri pengaturan tanpa alasan dan tanpa description
            $stmt4 = $this->db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (NULL, NULL, :action, NULL, NOW())
                RETURNING id
            ");
            $stmt4->execute(['action' => 'settings.' . $marker]);
            $idPengaturan = (int)$stmt4->fetchColumn();
            $insertedIds[] = $idPengaturan;

            // Verifikasi tab aktivitas
            $resAct = $this->auditLogModel->getFilteredLogs([
                'tab' => 'aktivitas', 'subtab' => 'semua', 'search' => $marker . '_ACT', 'periode' => 'semua', 'pelaku' => 'all', 'page' => 1, 'perPage' => 10,
            ]);
            $rowAct = $resAct['logs'][0] ?? null;
            if (!$rowAct) {
                throw new RuntimeException("Entri uji tab aktivitas tidak ditemukan");
            }
            if ($rowAct['no_dokumen'] === 'PGJ-2026-0000' || $rowAct['no_dokumen'] !== '-') {
                throw new RuntimeException("no_dokumen harus '-' saat kosong, bukan: " . ($rowAct['no_dokumen'] ?? 'null'));
            }
            if ($rowAct['dokumen_title'] !== '-') {
                throw new RuntimeException("dokumen_title harus '-' saat document_id NULL, bukan: " . ($rowAct['dokumen_title'] ?? 'null'));
            }
            if ($rowAct['catatan'] !== '-') {
                throw new RuntimeException("catatan harus '-' saat description NULL, bukan: " . ($rowAct['catatan'] ?? 'null'));
            }

            // Verifikasi tab alur
            $resAlur = $this->auditLogModel->getFilteredLogs([
                'tab' => 'alur', 'subtab' => 'alur_default', 'search' => $marker . '_ALUR', 'periode' => 'semua', 'pelaku' => 'all', 'page' => 1, 'perPage' => 10,
            ]);
            $rowAlur = $resAlur['logs'][0] ?? null;
            if (!$rowAlur) {
                throw new RuntimeException("Entri uji tab alur tidak ditemukan");
            }
            if (!empty($rowAlur['flow_before'])) {
                throw new RuntimeException("flow_before tidak boleh diisi alur default buatan ketika kosong");
            }
            if ($rowAlur['alasan'] !== '-') {
                throw new RuntimeException("alasan pada tab alur harus '-' ketika kosong");
            }

            // Verifikasi tab dosen
            $resDosen = $this->auditLogModel->getFilteredLogs([
                'tab' => 'dosen', 'subtab' => '', 'search' => $marker . '_DOSEN', 'periode' => 'semua', 'pelaku' => 'all', 'page' => 1, 'perPage' => 10,
            ]);
            $rowDosen = $resDosen['logs'][0] ?? null;
            if (!$rowDosen) {
                throw new RuntimeException("Entri uji tab dosen tidak ditemukan");
            }
            if ($rowDosen['dosen_tujuan'] === 'Dr. Rina Setyowati, M.Kom' || $rowDosen['dosen_tujuan'] !== '-') {
                throw new RuntimeException("dosen_tujuan harus '-' saat kosong, bukan: " . ($rowDosen['dosen_tujuan'] ?? 'null'));
            }

            // Verifikasi tab pengaturan
            $resPeng = $this->auditLogModel->getFilteredLogs([
                'tab' => 'pengaturan', 'subtab' => '', 'search' => 'settings.' . $marker, 'periode' => 'semua', 'pelaku' => 'all', 'page' => 1, 'perPage' => 10,
            ]);
            $rowPeng = $resPeng['logs'][0] ?? null;
            if (!$rowPeng) {
                throw new RuntimeException("Entri uji tab pengaturan tidak ditemukan");
            }
            if ($rowPeng['alasan'] === 'Penyesuaian konfigurasi sistem oleh pengguna.' || $rowPeng['alasan'] !== '-') {
                throw new RuntimeException("alasan pada tab pengaturan harus '-' saat kosong, bukan: " . ($rowPeng['alasan'] ?? 'null'));
            }
            if ($rowPeng['perubahan'] !== '-') {
                throw new RuntimeException("perubahan pada tab pengaturan harus '-' saat description NULL, bukan: " . ($rowPeng['perubahan'] ?? 'null'));
            }
        } finally {
            if (!empty($insertedIds)) {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
                $this->db->exec("DELETE FROM audit_logs WHERE id IN (" . implode(',', $insertedIds) . ")");
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            }
        }
    }

    public function testActivityLogViewRendersNeutralEmptyMarkers(): void {
        $badgeCounts = ['aktivitas' => 1, 'alur' => 1, 'dosen' => 0, 'pengaturan' => 0];
        $subfilterCountsAktivitas = ['semua' => 1, 'pemeriksaan' => 1, 'pengajuan' => 0, 'nomor' => 0, 'alur' => 0];
        $subfilterCountsAlur = ['per_dokumen' => 1, 'alur_default' => 0];
        $totalFiltered = 1;
        $currentPage = 1;
        $totalPages = 1;
        $perPage = 7;
        $startRow = 1;
        $endRow = 1;
        $staffRoleBadge = 'Admin Prodi Teknik Informatika';
        $unitName = 'Teknik Informatika';
        $pelakuList = [];
        $search = '';
        $periode = '30';
        $pelaku = 'all';
        $prodi = 'all';

        // 1. Tab aktivitas dengan kolom opsional null/kosong
        ob_start();
        $tab = 'aktivitas';
        $subtab = 'semua';
        $logs = [[
            'id'                    => 9991,
            'waktu_tanggal'         => '17 November 2026',
            'waktu_jam'             => '11.00',
            'pelaku_name'           => null,
            'pelaku_role'           => null,
            'aktivitas_label'       => 'Memeriksa',
            'aktivitas_badge_class' => 'badge-forward',
            'dokumen_title'         => null,
            'no_dokumen'            => null,
            'catatan'               => null,
            'ip_address'            => null,
            'doc_id'                => null,
        ]];
        require BASE_PATH . '/app/Views/staff/activity-logs/index.php';
        $htmlAktivitas = ob_get_clean();

        if (str_contains($htmlAktivitas, '<div class="staff-doc-title">Dokumen Pengajuan</div>')) {
            throw new RuntimeException("View aktivitas tidak boleh mengarang judul 'Dokumen Pengajuan' saat kosong");
        }
        if (str_contains($htmlAktivitas, "log.ip_address || '127.0.0.1'")) {
            throw new RuntimeException("Modal detail JS tidak boleh mengarang IP '127.0.0.1' saat kosong");
        }

        // 2. Tab alur dengan flow_before kosong
        ob_start();
        $tab = 'alur';
        $subtab = 'per_dokumen';
        $logs = [[
            'id'            => 9992,
            'waktu_tanggal' => '17 November 2026',
            'waktu_jam'     => '11.05',
            'pelaku_name'   => 'Sistem',
            'pelaku_role'   => 'Sistem',
            'dokumen_title' => '-',
            'no_dokumen'    => '-',
            'flow_before'   => [],
            'flow_after'    => [['name' => 'Kajur', 'status' => 'added']],
            'alasan'        => '-',
            'ip_address'    => '-',
            'doc_id'        => null,
        ]];
        require BASE_PATH . '/app/Views/staff/activity-logs/index.php';
        $htmlAlur = ob_get_clean();

        if (!str_contains($htmlAlur, '<span class="staff-flow-step pending">-</span>')) {
            throw new RuntimeException("View alur harus menampilkan penanda '-' saat flow_before kosong");
        }
    }

    public function testStructuredMetadataRecordedForFlowAndConfig(): void {
        $marker = 'TEST_STRUCT_' . uniqid();
        $insertedIds = [];

        try {
            // 1. Uji helper AuditLog::log dengan parameter $changes terstruktur
            \App\Helpers\AuditLog::log(
                'settings.' . $marker,
                'Mengubah konfigurasi ' . $marker,
                null,
                null,
                null,
                [
                    'komponen'  => 'Format Penomoran Surat Otomatis',
                    'perubahan' => 'Format nomor diubah ke {SEQ}/PL3/{YEAR}',
                    'alasan'    => 'Standarisasi penomoran tahunan ' . $marker,
                ]
            );

            $stmt = $this->db->prepare("SELECT id, changes_json FROM audit_logs WHERE action = :act ORDER BY id DESC LIMIT 1");
            $stmt->execute(['act' => 'settings.' . $marker]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new RuntimeException("AuditLog::log gagal menyimpan log konfigurasi");
            }
            $insertedIds[] = (int)$row['id'];

            if (empty($row['changes_json'])) {
                throw new RuntimeException("AuditLog::log harus menyimpan changes_json terstruktur");
            }

            $resPeng = $this->auditLogModel->getFilteredLogs([
                'tab' => 'pengaturan', 'subtab' => '', 'search' => $marker, 'periode' => 'semua', 'pelaku' => 'all', 'page' => 1, 'perPage' => 5,
            ]);
            $foundPeng = $resPeng['logs'][0] ?? null;
            if (!$foundPeng || ($foundPeng['alasan'] ?? '') !== 'Standarisasi penomoran tahunan ' . $marker) {
                throw new RuntimeException("alasan terstruktur dari changes_json gagal terbaca di tab pengaturan");
            }
            if (($foundPeng['perubahan'] ?? '') !== 'Format nomor diubah ke {SEQ}/PL3/{YEAR}') {
                throw new RuntimeException("perubahan terstruktur dari changes_json gagal terbaca di tab pengaturan");
            }
            if (($foundPeng['komponen'] ?? '') !== 'Format Penomoran Surat Otomatis') {
                throw new RuntimeException("komponen terstruktur dari changes_json gagal terbaca di tab pengaturan");
            }

            // 2. Uji DocumentWorkflow::forwardByStaff mencatat metadata alur & penugasan terstruktur
            $staffId = (int)$this->db->query("SELECT user_id FROM staff LIMIT 1")->fetchColumn();
            $docRow = $this->db->query("SELECT id FROM documents WHERE status = 'checking_staff' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($staffId > 0 && $docRow) {
                $docId = (int)$docRow['id'];
                $origDoc = $this->db->query("SELECT status, current_step, is_route_customized, file_path FROM documents WHERE id = {$docId}")->fetch(PDO::FETCH_ASSOC);
                $origSteps = $this->db->query("SELECT * FROM document_approval_steps WHERE document_id = {$docId}")->fetchAll(PDO::FETCH_ASSOC);
                $tempPdfRel = 'storage/uploads/documents/test_actlog_' . $marker . '.pdf';
                $tempPdfAbs = BASE_PATH . '/public/' . $tempPdfRel;
                if (!is_dir(dirname($tempPdfAbs))) {
                    mkdir(dirname($tempPdfAbs), 0755, true);
                }
                $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
                $outEsc = str_replace('\\', '/', $tempPdfAbs);
                $nodeCmd = 'node -e ' . escapeshellarg("const fs=require('fs'),{PDFDocument,StandardFonts}=require('{$pdfLibPath}');(async()=>{const d=await PDFDocument.create(),p=d.addPage([595,842]),f=await d.embedFont(StandardFonts.Helvetica);p.drawText('Uji Log Aktivitas {{ttd_1}}',{x:60,y:700,size:11,font:f});fs.writeFileSync('{$outEsc}',await d.save());})();");
                exec($nodeCmd . ' 2>&1', $nodeOut, $nodeCode);
                if ($nodeCode !== 0) {
                    throw new RuntimeException('Gagal membuat PDF uji: ' . implode("\n", $nodeOut));
                }

                TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($tempPdfRel, $docId): void {
                    $pdo->prepare("UPDATE documents SET file_path = :fp WHERE id = :id")->execute(['fp' => $tempPdfRel, 'id' => $docId]);
                });

                try {
                    \App\Services\DocumentWorkflow::forwardByStaff(
                        $docId,
                        $staffId,
                        [[
                            'step_order'       => 1,
                            'role_type'        => 'penandatangan',
                            'role_label'       => 'Kaprodi',
                            'action_type'      => 'sign',
                            'signature_marker' => '{{ttd_1}}',
                        ]],
                        'Teruskan uji ' . $marker
                    );
                    $fwdRow = $this->db->query("SELECT id, changes_json FROM audit_logs WHERE document_id = {$docId} AND action = 'FORWARD_DOCUMENT' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                    if (!$fwdRow || empty($fwdRow['changes_json'])) {
                        throw new RuntimeException("DocumentWorkflow::forwardByStaff harus mencatat changes_json ke audit_logs");
                    }
                    $insertedIds[] = (int)$fwdRow['id'];
                    $fwdChanges = json_decode((string)$fwdRow['changes_json'], true);
                    if (!is_array($fwdChanges) || empty($fwdChanges['flow_after']) || empty($fwdChanges['assignments'])) {
                        throw new RuntimeException("changes_json pada FORWARD_DOCUMENT harus memuat flow_after dan assignments");
                    }
                } finally {
                    if (is_file($tempPdfAbs)) {
                        @unlink($tempPdfAbs);
                    }
                    $this->db->exec("DELETE FROM document_approval_steps WHERE document_id = {$docId}");
                    if (!empty($origSteps)) {
                        $insStep = $this->db->prepare("
                            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at)
                            VALUES (:document_id, :step_order, :approver_user_id, :role_type, :role_label, :action_type, :signature_marker, :status, :created_at)
                        ");
                        foreach ($origSteps as $os) {
                            $insStep->execute([
                                'document_id'      => $os['document_id'],
                                'step_order'       => $os['step_order'],
                                'approver_user_id' => $os['approver_user_id'],
                                'role_type'        => $os['role_type'],
                                'role_label'       => $os['role_label'],
                                'action_type'      => $os['action_type'],
                                'signature_marker' => $os['signature_marker'] ?? null,
                                'status'           => $os['status'],
                                'created_at'       => $os['created_at'],
                            ]);
                        }
                    }
                    TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($origDoc, $docId): void {
                        $pdo->prepare("UPDATE documents SET status = :st, current_step = :cs, is_route_customized = :rc, file_path = :fp WHERE id = :id")->execute([
                            'st' => $origDoc['status'],
                            'cs' => $origDoc['current_step'],
                            'rc' => $origDoc['is_route_customized'],
                            'fp' => $origDoc['file_path'],
                            'id' => $docId,
                        ]);
                    });
                    $this->db->exec("DELETE FROM notifications WHERE document_id = {$docId} AND title = 'Dokumen Masuk' AND created_at >= NOW() - INTERVAL '1 minute'");
                }
            }
        } finally {
            if (!empty($insertedIds)) {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
                $this->db->exec("DELETE FROM audit_logs WHERE id IN (" . implode(',', $insertedIds) . ")");
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            }
        }
    }

    /**
     * 9. Memastikan AuditLog UPDATE_FLOW pada DocumentTypeController::store/update
     *    mencatat flow_before dan flow_after nyata dari approval_routes serta selaras dengan tab Alur.
     */
    public function testDocumentTypeFlowAuditMetadataMatchesAuditLogTab(): void {
        $uniqueName = 'Uji Audit Alur Jenis Dokumen ' . uniqid();
        $createdTypeId = 0;

        try {
            $storeSnippet = sprintf(
                'define("BASE_PATH", %s); require BASE_PATH . "/app/Helpers/functions.php"; '
                . '$_SESSION["user"] = ["id" => 911, "user_id" => 911, "role" => "staff_tu", "academic_unit_id" => 1, "academic_unit_type" => "jurusan", "service_category" => "Admin Jurusan"]; '
                . '$_SESSION["user_id"] = 911; $_SESSION["role"] = "staff_tu"; '
                . '$_SERVER["REQUEST_METHOD"] = "POST"; '
                . '$_POST = ["name" => %s, "description" => "Uji audit", "review_scope" => "jurusan", "academic_unit_id" => 1]; '
                . '(new \App\Controllers\Staff\DocumentTypeController())->store(new \Core\Request(), new \Core\Response());',
                var_export(BASE_PATH, true),
                var_export($uniqueName, true)
            );
            $this->runPhpSnippet($storeSnippet);

            $stmtType = $this->db->prepare("SELECT id FROM document_types WHERE name = :name ORDER BY id DESC LIMIT 1");
            $stmtType->execute(['name' => $uniqueName]);
            $createdTypeId = (int) $stmtType->fetchColumn();
            if ($createdTypeId <= 0) {
                throw new RuntimeException("Jenis dokumen uji gagal tersimpan oleh DocumentTypeController::store.");
            }

            // Update review_scope dari jurusan -> none agar approval_routes berubah dan tercatat di flow_before & flow_after
            $updateSnippet = sprintf(
                'define("BASE_PATH", %s); require BASE_PATH . "/app/Helpers/functions.php"; '
                . '$_SESSION["user"] = ["id" => 911, "user_id" => 911, "role" => "staff_tu", "academic_unit_id" => 1, "academic_unit_type" => "jurusan", "service_category" => "Admin Jurusan"]; '
                . '$_SESSION["user_id"] = 911; $_SESSION["role"] = "staff_tu"; '
                . '$_SERVER["REQUEST_METHOD"] = "POST"; '
                . '$_POST = ["name" => %s, "description" => "Uji audit updated", "review_scope" => "none", "academic_unit_id" => 1]; '
                . '(new \App\Controllers\Staff\DocumentTypeController())->update(new \Core\Request(), new \Core\Response(), %s);',
                var_export(BASE_PATH, true),
                var_export($uniqueName, true),
                var_export((string) $createdTypeId, true)
            );
            $this->runPhpSnippet($updateSnippet);

            $resAlur = $this->auditLogModel->getFilteredLogs([
                'tab'     => 'alur',
                'subtab'  => 'alur_default',
                'search'  => $uniqueName,
                'periode' => 'semua',
                'pelaku'  => 'all',
                'page'    => 1,
                'perPage' => 10,
            ]);

            $logs = $resAlur['logs'] ?? [];
            if (count($logs) < 2) {
                throw new RuntimeException("AuditLog UPDATE_FLOW untuk store & update Jenis Dokumen harus muncul di tab Alur (subtab alur_default).");
            }

            // Item terbaru adalah update (jurusan -> none)
            $latestUpdate = $logs[0];
            if (($latestUpdate['subtab'] ?? '') !== 'alur_default') {
                throw new RuntimeException("Subtab AuditLog harus 'alur_default'.");
            }
            if (empty($latestUpdate['flow_before'])) {
                throw new RuntimeException("flow_before pada update Jenis Dokumen harus terisi dari approval_routes sebelumnya.");
            }
            if (empty($latestUpdate['flow_after'])) {
                throw new RuntimeException("flow_after pada update Jenis Dokumen harus terisi dari approval_routes sesudahnya.");
            }
            if (empty($latestUpdate['alasan']) || $latestUpdate['alasan'] === '-') {
                throw new RuntimeException("alasan pada update Jenis Dokumen harus terisi.");
            }
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            $delAudit = $this->db->prepare("DELETE FROM audit_logs WHERE description LIKE :desc");
            $delAudit->execute(['desc' => '%' . $uniqueName . '%']);
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            if ($createdTypeId > 0) {
                $this->db->exec("DELETE FROM approval_routes WHERE document_type_id = {$createdTypeId}");
                $this->db->exec("DELETE FROM document_types WHERE id = {$createdTypeId}");
            }
        }
    }

    private function runPhpSnippet(string $code): string {
        $tmpFile = tempnam(sys_get_temp_dir(), 'signet_audit_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara.');
        }
        $bootstrap = "<?php\n"
            . "spl_autoload_register(function (\$class) {\n"
            . "    foreach (['Core\\\\' => 'core/', 'App\\\\' => 'app/'] as \$prefix => \$dir) {\n"
            . "        if (strncmp(\$prefix, \$class, strlen(\$prefix)) === 0) {\n"
            . "            \$file = " . var_export(BASE_PATH . '/', true) . " . \$dir . str_replace('\\\\', '/', substr(\$class, strlen(\$prefix))) . '.php';\n"
            . "            if (file_exists(\$file)) require_once \$file;\n"
            . "        }\n"
            . "    }\n"
            . "});\n"
            . $code;
        file_put_contents($tmpFile, $bootstrap);
        $output = shell_exec('php ' . escapeshellarg($tmpFile) . ' 2>&1') ?? '';
        @unlink($tmpFile);
        return $output;
    }
}
