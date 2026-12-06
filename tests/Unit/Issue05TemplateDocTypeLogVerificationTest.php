<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\TemplateController;
use App\Controllers\VerificationController;
use App\Models\AuditLog;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateVersion;
use App\Models\DocumentType;
use Core\Database;
use PDO;
use ReflectionMethod;
use RuntimeException;

/**
 * Pengujian Ticket 05 (Gelombang 2 Medium/Low):
 * - Template Surat: history-modal dihapus, versions empty state & tanpa dummy fallback,
 *   formatIndonesianDate(null) => '-', getDetailsById(..., true) filter is_active, batas INT32, rute canonical.
 * - Jenis Dokumen: kategori fungsional tersimpan & tersinkron ke dropdown filter, tidak ada v2.1 palsu,
 *   DOM XSS tertutup, CSS .staff-card-wrapper & .badge-timeline-ttd, fetch base_url().
 * - Riwayat & Log: getActivityLogCounts($periode) sinkron dengan periode, Log Alur tidak menarik log PIN/TTD,
 *   Alur Default menampilkan nama dari changes_json, subtab Alur mempertahankan pelaku, formatRole(),
 *   tab Dosen status rejected/revision_needed/withdrawn + ORDER BY dosen_tujuan, colspan dinamis,
 *   ellipsis paginasi kedua sisi, dan media query .log-modal-box / .log-detail-grid.
 * - Verifikasi Dokumen: determineStatusType('withdrawn') => 'withdrawn', Coba Lagi tab upload,
 *   step rejected menampilkan Ditolak, redirect ?tab=upload, sidebar /verifikasi, dan #pdf-filename-display mobile.
 */
class Issue05TemplateDocTypeLogVerificationTest {
    private PDO $db;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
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
            'testTemplateSuratFixesAndInt32Bounds',
            'testDocumentTypeCategorySyncNoFakeV21AndSecurity',
            'testActivityLogPeriodCountsColspanRoleAndStatusMapping',
            'testVerificationWithdrawnStatusRejectedStepAndSidebar',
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

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')'
            );
        }
    }

    public function testTemplateSuratFixesAndInt32Bounds(): void {
        $this->assertTrue(
            !file_exists(BASE_PATH . '/app/Views/staff/templates/history-modal.php'),
            'File yatim history-modal.php harus dihapus.'
        );

        $this->assertSame('-', DocumentTemplateVersion::formatIndonesianDate(null), 'Timestamp null harus menghasilkan "-".');
        $this->assertSame('-', DocumentTemplateVersion::formatIndonesianDate(''), 'Timestamp kosong harus menghasilkan "-".');

        // Cek batas INT32 pada TemplateController::parsePositiveInt32Id
        $ctrl = new TemplateController();
        $rm = new ReflectionMethod($ctrl, 'parsePositiveInt32Id');
        $rm->setAccessible(true);
        $this->assertSame(1, $rm->invoke($ctrl, '1'), 'ID 1 valid.');
        $this->assertSame(2147483647, $rm->invoke($ctrl, '2147483647'), 'ID INT32 max valid.');
        $this->assertSame(null, $rm->invoke($ctrl, '2147483648'), 'ID > INT32 max harus ditolak.');
        $this->assertSame(null, $rm->invoke($ctrl, '0'), 'ID 0 harus ditolak.');
        $this->assertSame(null, $rm->invoke($ctrl, '-5'), 'ID negatif harus ditolak.');
        $this->assertSame(null, $rm->invoke($ctrl, 'abc'), 'ID non-digit harus ditolak.');

        // Cek getDetailsById(..., true) memfilter dt.is_active = 1
        $this->db->beginTransaction();
        try {
            $docTypeId = (int) $this->db->query("SELECT id FROM document_types LIMIT 1")->fetchColumn();
            $unitId = (int) $this->db->query("SELECT id FROM academic_units LIMIT 1")->fetchColumn();
            $userId = (int) $this->db->query("SELECT id FROM users LIMIT 1")->fetchColumn();
            $stmt = $this->db->prepare("
                INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, uploaded_by, is_active, created_at, updated_at)
                VALUES (:dt_id, :unit_id, 'Template Nonaktif Uji 05', 'Desc', 'storage/templates/nonaktif.docx', :uid, 0, NOW(), NOW())
                RETURNING id
            ");
            $stmt->execute(['dt_id' => $docTypeId, 'unit_id' => $unitId, 'uid' => $userId]);
            $inactiveId = (int) $stmt->fetchColumn();

            $tplModel = new DocumentTemplate();
            $this->assertTrue($tplModel->getDetailsById($inactiveId, null, true) === null, 'getDetailsById dengan onlyActive=true harus menolak template nonaktif.');
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }

        // Cek versions.php empty state & tanpa dummy fallback
        ob_start();
        $template = ['id' => 10, 'name' => 'Template Uji'];
        $versions = [];
        $templateId = 10;
        include BASE_PATH . '/app/Views/staff/templates/versions.php';
        $versionsHtml = ob_get_clean() ?: '';

        $this->assertTrue(str_contains($versionsHtml, 'Belum ada riwayat versi'), 'versions.php harus menampilkan empty state saat versi kosong.');
        $this->assertTrue(!str_contains($versionsHtml, 'Dewi Lestari'), 'versions.php tidak boleh memuat nama dummy Dewi Lestari.');

        // Cek index.php placeholder & pagination label template
        ob_start();
        $templates = [];
        $search = '';
        $category = 'Semua';
        $unitName = 'JTK';
        $pagination = ['page' => 1, 'per_page' => 10, 'total' => 0, 'total_pages' => 1];
        include BASE_PATH . '/app/Views/staff/templates/index.php';
        $indexHtml = ob_get_clean() ?: '';

        $this->assertTrue(str_contains($indexHtml, 'Cari nama atau berkas template'), 'Placeholder pencarian template harus sesuai.');
        $this->assertTrue(str_contains($indexHtml, 'dari 0 template'), 'Footer paginasi harus memakai satuan "template".');
        $this->assertTrue(str_contains($indexHtml, '/versions/upload'), 'Form unggah versi di index.php harus memakai rute canonical /versions/upload.');
    }

    public function testDocumentTypeCategorySyncNoFakeV21AndSecurity(): void {
        $newId = 0;
        try {
            $unitId = (int) $this->db->query("SELECT id FROM academic_units WHERE type = 'jurusan' LIMIT 1")->fetchColumn();
            if ($unitId <= 0) {
                $unitId = (int) $this->db->query("SELECT id FROM academic_units LIMIT 1")->fetchColumn();
            }

            $dtModel = new DocumentType();
            $newId = $dtModel->createType([
                'name'                => 'Surat Undangan Rapat Uji 05',
                'functional_category' => 'Undangan',
                'description'         => 'Deskripsi uji',
                'review_scope'        => 'jurusan',
                'academic_unit_id'    => $unitId,
            ]);

            $fetched = $dtModel->getTypeWithRoute($newId);
            $this->assertTrue($fetched !== null, 'Jenis dokumen baru harus ditemukan.');
            $this->assertSame('Undangan', $fetched['category_badge'], 'Kategori fungsional Undangan harus tersimpan dan dikembalikan.');

            $filtered = $dtModel->getStaffDocumentTypes('Surat Undangan Rapat Uji 05', 'Undangan', 'all');
            $this->assertTrue(count($filtered) >= 1, 'Filter kategori Undangan harus menemukan jenis dokumen yang disimpan.');
            $this->assertSame('-', $filtered[0]['template_version'], 'Jenis dokumen tanpa template tidak boleh menampilkan versi palsu v2.1.');
            $this->assertTrue($filtered[0]['template_version'] !== 'v2.1', 'Versi template tidak boleh fallback ke v2.1.');

            $dtModel->updateType($newId, [
                'name'                => 'Surat Undangan Rapat Uji 05',
                'functional_category' => 'Kegiatan',
                'description'         => 'Deskripsi uji updated',
                'review_scope'        => 'jurusan',
                'academic_unit_id'    => $unitId,
            ]);
            $updated = $dtModel->getTypeWithRoute($newId);
            $this->assertSame('Kegiatan', $updated['category_badge'] ?? null, 'Update kategori fungsional ke Kegiatan harus tersimpan.');
        } finally {
            if ($newId > 0) {
                $this->db->prepare("DELETE FROM approval_routes WHERE document_type_id = :id")->execute(['id' => $newId]);
                $this->db->prepare("DELETE FROM document_types WHERE id = :id")->execute(['id' => $newId]);
            }
        }

        // Cek index.php dropdown filter mencakup Undangan & placeholder sesuai
        ob_start();
        $types = [];
        $search = '';
        $category = 'Semua';
        $status = 'all';
        $totalCount = 0;
        $activeCount = 0;
        $inactiveCount = 0;
        $filteredCount = 0;
        $currentPage = 1;
        $totalPages = 1;
        include BASE_PATH . '/app/Views/staff/document-types/index.php';
        $dtIndexHtml = ob_get_clean() ?: '';

        $this->assertTrue(str_contains($dtIndexHtml, 'value="Undangan"'), 'Dropdown filter Jenis Dokumen harus mencakup kategori Undangan.');
        $this->assertTrue(str_contains($dtIndexHtml, 'Cari nama atau kode jenis dokumen'), 'Placeholder pencarian Jenis Dokumen harus sesuai.');

        // Cek DOM XSS fix & fetch base_url & CSS
        $createContent = file_get_contents(BASE_PATH . '/app/Views/staff/document-types/create.php') ?: '';
        $this->assertTrue(str_contains($createContent, 'span.textContent = input.files[0].name'), 'Pratinjau nama berkas di create.php harus memakai textContent.');
        $this->assertTrue(!str_contains($createContent, "display.innerHTML = '<span style=\"color: #0C7D9E;\">' + input.files[0].name"), 'DOM XSS innerHTML pada create.php harus dihapus.');

        $routeBuilderContent = file_get_contents(BASE_PATH . '/app/Views/staff/document-types/_route-builder.php') ?: '';
        $this->assertTrue(str_contains($routeBuilderContent, 'function escapeHtml('), '_route-builder.php harus memiliki helper escapeHtml.');
        $this->assertTrue(str_contains($routeBuilderContent, "base_url('/staff/document-types/validate-template')"), 'fetch di _route-builder.php harus memakai base_url().');

        $staffCss = file_get_contents(BASE_PATH . '/public/css/staff.css') ?: '';
        $this->assertTrue(str_contains($staffCss, '.staff-card-wrapper'), 'staff.css harus mendefinisikan .staff-card-wrapper.');
        $this->assertTrue(str_contains($staffCss, '.badge-timeline-ttd'), 'staff.css harus mendefinisikan .badge-timeline-ttd.');
    }

    public function testActivityLogPeriodCountsColspanRoleAndStatusMapping(): void {
        // Uji formatRole()
        $this->assertSame('Staff TU Jurusan', AuditLog::formatRole('staff_tu', 'jurusan', 'Admin Jurusan'), 'Staff TU Jurusan harus dibedakan.');
        $this->assertSame('Staff TU Program Studi', AuditLog::formatRole('staff_tu', 'prodi', 'Admin Prodi'), 'Staff TU Program Studi harus dibedakan.');
        $this->assertSame('Master Admin', AuditLog::formatRole('master_admin'), 'Master Admin harus dipetakan.');
        $this->assertSame('Master Admin', AuditLog::formatRole('admin'), 'Admin harus dipetakan sebagai Master Admin.');

        $this->db->beginTransaction();
        try {
            // Sisipkan log lama (45 hari lalu) dan log baru (hari ini) termasuk settings.pin + UPDATE_FLOW
            $stmtOld = $this->db->prepare("
                INSERT INTO audit_logs (action, description, changes_json, created_at)
                VALUES ('settings.pin', 'Ubah PIN lama', '{\"komponen\":\"PIN\"}', NOW() - INTERVAL '45 days')
            ");
            $stmtOld->execute();

            $stmtPinNow = $this->db->prepare("
                INSERT INTO audit_logs (action, description, changes_json, created_at)
                VALUES ('settings.pin', 'Ubah PIN baru', '{\"komponen\":\"PIN\"}', NOW())
            ");
            $stmtPinNow->execute();

            $stmtFlowNow = $this->db->prepare("
                INSERT INTO audit_logs (action, description, changes_json, created_at)
                VALUES ('UPDATE_FLOW', 'Update alur default', '{\"subtab\":\"alur_default\",\"name\":\"Surat Uji Alur 05\"}', NOW())
            ");
            $stmtFlowNow->execute();

            $auditModel = new AuditLog();
            $counts30 = $auditModel->getActivityLogCounts('30');
            $countsAll = $auditModel->getActivityLogCounts('semua');

            $this->assertTrue(
                $countsAll['badgeCounts']['pengaturan'] >= $counts30['badgeCounts']['pengaturan'] + 1,
                'getActivityLogCounts(30) harus memfilter periode 30 hari sehingga lebih sedikit dari periode semua.'
            );

            $alurLogs = $auditModel->getFilteredLogs([
                'tab'     => 'alur',
                'subtab'  => 'alur_default',
                'periode' => '30',
                'search'  => 'Surat Uji Alur 05',
            ]);
            $this->assertTrue(count($alurLogs['logs']) >= 1, 'Log Alur Default harus ditemukan.');
            $this->assertSame('Surat Uji Alur 05', $alurLogs['logs'][0]['dokumen_title'], 'Alur Default harus menampilkan nama jenis dokumen dari changes_json.');

            // Pastikan wildcard ILIKE (% dan _) pada pencarian log di-escape dengan aman
            $wildcardLogs = $auditModel->getFilteredLogs([
                'tab'     => 'alur',
                'subtab'  => 'alur_default',
                'periode' => '30',
                'search'  => 'Surat %Uji',
            ]);
            $this->assertSame(0, count($wildcardLogs['logs']), 'Karakter % pada pencarian AuditLog tidak boleh bertindak sebagai wildcard ILIKE.');

            // Pastikan settings.pin dengan changes_json tidak masuk ke tab alur
            $pinInAlur = $auditModel->getFilteredLogs([
                'tab'     => 'alur',
                'subtab'  => 'alur_default',
                'periode' => '30',
                'search'  => 'Ubah PIN baru',
            ]);
            $this->assertSame(0, count($pinInAlur['logs']), 'Log settings.pin tidak boleh masuk ke tab Log Alur.');

            // Uji pemetaan status rejected, revision_needed, withdrawn pada tab dosen
            $unitId = (int) $this->db->query("SELECT id FROM academic_units LIMIT 1")->fetchColumn();
            $docTypeId = (int) $this->db->query("SELECT id FROM document_types LIMIT 1")->fetchColumn();
            $userId = (int) $this->db->query("SELECT id FROM users LIMIT 1")->fetchColumn();

            foreach (['rejected' => 'Ditolak', 'revision_needed' => 'Perlu Revisi', 'withdrawn' => 'Ditarik'] as $st => $expectedLabel) {
                $code = 'UJI05-' . strtoupper($st) . '-' . random_int(100, 999);
                $dStmt = $this->db->prepare("
                    INSERT INTO documents (created_by, applicant_academic_unit_id, document_type_id, title, submission_code, route_type, status, file_path, created_at, updated_at)
                    VALUES (:uid, :auid, :dtid, :title, :code, 'langsung_dosen', :status, 'storage/dummy.pdf', NOW(), NOW())
                    RETURNING id
                ");
                $dStmt->execute([
                    'uid'    => $userId,
                    'auid'   => $unitId,
                    'dtid'   => $docTypeId,
                    'title'  => 'Doc ' . $code,
                    'code'   => $code,
                    'status' => $st,
                ]);
                $docId = (int) $dStmt->fetchColumn();

                $aStmt = $this->db->prepare("
                    INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                    VALUES (:uid, :did, 'SUBMIT_LECTURER_REQUEST', 'Pengajuan uji', NOW())
                ");
                $aStmt->execute(['uid' => $userId, 'did' => $docId]);

                $dosenLogs = $auditModel->getFilteredLogs([
                    'tab'     => 'dosen',
                    'periode' => '30',
                    'search'  => $code,
                ]);
                $this->assertTrue(count($dosenLogs['logs']) >= 1, "Log dosen untuk status {$st} harus ditemukan.");
                $this->assertSame($expectedLabel, $dosenLogs['logs'][0]['status'], "Status {$st} di tab Dosen harus dipetakan ke {$expectedLabel}.");
            }
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }

        // Uji colspan dinamis & ellipsis paginasi kedua sisi
        $renderLogsView = static function (string $tabName, int $currentPage = 1, int $totalPages = 1, int $totalFiltered = 0): string {
            $tab = $tabName;
            $subtab = $tabName === 'alur' ? 'per_dokumen' : 'semua';
            $search = '';
            $periode = '30';
            $pelaku = 'all';
            $badgeCounts = ['aktivitas' => 0, 'alur' => 0, 'dosen' => 0, 'pengaturan' => 0];
            $subfilterCountsAktivitas = ['semua' => 0, 'pemeriksaan' => 0, 'pengajuan' => 0, 'nomor' => 0, 'alur' => 0];
            $subfilterCountsAlur = ['per_dokumen' => 0, 'alur_default' => 0];
            $logs = [];
            $perPage = 7;
            $startRow = $totalFiltered > 0 ? 1 : 0;
            $endRow = $totalFiltered > 0 ? 7 : 0;
            $staffRoleBadge = 'Staff TU';
            $unitName = 'TI';
            $pelakuList = [];
            ob_start();
            include BASE_PATH . '/app/Views/staff/activity-logs/index.php';
            return ob_get_clean() ?: '';
        };

        $this->assertTrue(str_contains($renderLogsView('dosen'), 'colspan="8"'), 'Empty state tab dosen harus colspan="8".');
        $this->assertTrue(str_contains($renderLogsView('pengaturan'), 'colspan="6"'), 'Empty state tab pengaturan harus colspan="6".');
        $this->assertTrue(str_contains($renderLogsView('aktivitas'), 'colspan="7"'), 'Empty state tab aktivitas harus colspan="7".');

        $paginatedHtml = $renderLogsView('aktivitas', 5, 10, 70);
        $this->assertSame(2, substr_count($paginatedHtml, '>...<'), 'Paginasi halaman 5 dari 10 harus menampilkan ellipsis "..." pada kedua sisi.');

        $alurSubtabHtml = $renderLogsView('alur');
        $this->assertTrue(str_contains($alurSubtabHtml, 'subtab=alur_default&periode=30&pelaku=all'), 'Tautan subtab Alur Default harus mempertahankan filter pelaku.');

        $activityCss = file_get_contents(BASE_PATH . '/public/css/activity-logs.css') ?: '';
        $this->assertTrue(str_contains($activityCss, '.log-detail-grid'), 'activity-logs.css media query harus menargetkan .log-detail-grid.');
        $this->assertTrue(str_contains($activityCss, '.log-modal-box'), 'activity-logs.css media query harus menargetkan .log-modal-box.');

        $auditPhp = file_get_contents(BASE_PATH . '/app/Models/AuditLog.php') ?: '';
        $this->assertTrue(str_contains($auditPhp, 'ORDER BY (CASE WHEN das2.action_type = \'sign\' THEN 0 ELSE 1 END) ASC, das2.step_order ASC'), 'Subquery dosen_tujuan harus memiliki ORDER BY deterministik.');
    }

    public function testVerificationWithdrawnStatusRejectedStepAndSidebar(): void {
        $ctrl = new VerificationController();
        $rm = new ReflectionMethod($ctrl, 'determineStatusType');
        $rm->setAccessible(true);

        $this->assertSame('withdrawn', $rm->invoke($ctrl, ['status' => 'withdrawn']), 'Status withdrawn harus menghasilkan statusType "withdrawn".');
        $this->assertSame('rejected', $rm->invoke($ctrl, ['status' => 'rejected']), 'Status rejected harus menghasilkan statusType "rejected".');

        // Render verification view dengan withdrawn dan step rejected
        ob_start();
        $searched = true;
        $searchCode = 'TEST-WD-01';
        $activeTab = 'upload';
        $pdfFilename = 'surat-ditarik.pdf';
        $isFileVerified = false;
        $document = [
            'id'              => 99,
            'title'           => 'Surat Uji Ditarik',
            'submission_code' => 'TEST-WD-01',
            'status'          => 'withdrawn',
            'route_type'      => 'pejabat',
            'submitter_name'  => 'Mahasiswa Uji',
            'submitter_unit'  => 'D4 Teknik Informatika',
            'submitter_unit_type' => 'prodi',
            'submitter_parent_unit' => 'Jurusan Teknik Komputer',
        ];
        $verificationSteps = [
            [
                'step_order'        => 1,
                'role_type'         => 'verifikator',
                'verifier_name'     => 'Dr. Budi',
                'role_label'        => 'Kaprodi',
                'action_type'       => 'verify',
                'raw_status'        => 'rejected',
                'status'            => 'rejected',
                'action_at'         => '2026-12-01 10:00:00',
            ],
        ];
        $signatures = [];
        $statusType = 'withdrawn';
        include BASE_PATH . '/app/Views/mahasiswa/verification/index.php';
        $verifHtml = ob_get_clean() ?: '';

        $this->assertTrue(str_contains($verifHtml, 'Dokumen ditarik'), 'Verification view harus menampilkan status "Dokumen ditarik" untuk status withdrawn.');
        $this->assertTrue(str_contains($verifHtml, 'Ditolak'), 'Tahapan berstatus rejected harus menampilkan keterangan "Ditolak" (bukan "Menunggu").');
        $this->assertTrue(str_contains($verifHtml, 'Nama disamarkan'), 'Verification view harus menampilkan badge "Nama disamarkan" di samping nama pemohon yang disamarkan.');
        $this->assertTrue(str_contains($verifHtml, "const uploadSection = document.getElementById('verify-upload-section')"), 'focusSearchInput() harus mendukung tab upload.');

        // Sidebar Staff TU menyorot /verifikasi
        $prevUri = $_SERVER['REQUEST_URI'] ?? null;
        $_SERVER['REQUEST_URI'] = '/verifikasi';
        ob_start();
        $currentPath = '/verifikasi';
        $user = ['role' => 'staff_tu', 'service_category' => 'Admin Jurusan', 'academic_unit_type' => 'jurusan'];
        include BASE_PATH . '/app/Views/components/sidebar-staff.php';
        $sidebarHtml = ob_get_clean() ?: '';
        if ($prevUri === null) {
            unset($_SERVER['REQUEST_URI']);
        } else {
            $_SERVER['REQUEST_URI'] = $prevUri;
        }
        $this->assertTrue(
            preg_match('/class="sidebar-item active">\s*<a href="[^"]*\/verification"/s', $sidebarHtml) === 1,
            'Sidebar Staff TU harus menyorot menu Verifikasi Dokumen saat path adalah /verifikasi.'
        );

        // VerificationController redirect ?tab=upload
        $verifCtrlSrc = file_get_contents(BASE_PATH . '/app/Controllers/VerificationController.php') ?: '';
        $this->assertTrue(str_contains($verifCtrlSrc, "'/verification?tab=upload'"), 'VerificationController harus mempertahankan ?tab=upload saat validasi unggahan gagal.');

        // responsive.css #pdf-filename-display mobile
        $respCss = file_get_contents(BASE_PATH . '/public/css/responsive.css') ?: '';
        $this->assertTrue(str_contains($respCss, '#pdf-filename-display'), 'responsive.css harus mengatur #pdf-filename-display untuk layar mobile.');
    }
}
