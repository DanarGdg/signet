<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\BerandaController;
use App\Helpers\Session;
use App\Models\Document;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;

class Issue02BerandaAndQueueTest {
    private PDO $db;
    private Document $documentModel;

    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->documentModel = new Document();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testBerandaLinksGreetingAndEmptyFlowCell',
            'testStaffQueuePaginationSortTabWhitelistAndDeadBatchCleanup',
            'testVersionDownloadValidationAndDetailToolbarSync',
            'testUploadRevisionValidatesSizeMimeAndMagicBytes',
            'testRejectModalOptionsPreserveTextareaAndDynamicApplicantMessage',
            'testDetailCssTuStepDomIntegrityAndScriptCleanliness',
            'testCodeReviewRevisionsPaginationFooterRejectStepIlikeEscapeAndFileUpload',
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

    private function assert(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function testBerandaLinksGreetingAndEmptyFlowCell(): void {
        // 1. Render beranda/index.php dengan user tanpa nama dan dokumen ber-flow kosong
        $user = [
            'name' => '',
            'academic_unit_type' => 'prodi',
            'unit_name' => 'Teknik Informatika',
        ];
        $stats = [];
        $quickActions = [
            [
                'href' => base_url('/staff/submissions/create'),
                'icon' => 'icon_cta_ajukan.svg',
                'text' => 'Saya ingin mengajukan dokumen untuk ditandatangani',
                'count' => null,
                'subtext' => 'atau ajukan banyak sekaligus',
                'subtext_href' => base_url('/staff/batch'),
            ],
        ];
        $banners = [
            [
                'icon' => 'figma_banner_warn.svg',
                'text' => '1 dokumen sudah menunggu lebih dari 2 hari.',
                'link' => base_url('/staff/queue/needs-review?sort=oldest'),
                'link_text' => 'Lihat dokumen terlama',
            ],
        ];
        $oldestDocuments = [
            [
                'id' => 999,
                'code' => 'DOC-EMPTY-FLOW',
                'direct' => false,
                'title' => 'Surat Tanpa Alur',
                'name' => 'Budi',
                'nim' => '2307411001',
                'flow' => [],
                'waiting' => '1 hari',
            ],
        ];

        ob_start();
        include BASE_PATH . '/app/Views/staff/beranda/index.php';
        $html = ob_get_clean() ?: '';

        $this->assert(
            !str_contains($html, 'Selamat datang, Aulia'),
            'beranda/index.php tidak boleh menggunakan fallback sapaan hardcoded Aulia'
        );
        $this->assert(
            str_contains($html, '/staff/batch') && str_contains($html, 'atau ajukan banyak sekaligus'),
            'Tautan "atau ajukan banyak sekaligus" harus mengarah ke /staff/batch'
        );
        $this->assert(
            !preg_match('/<a\b[^>]*>.*?<a\b[^>]*>atau ajukan banyak sekaligus/s', $html),
            'Tidak boleh ada nested <a> di dalam kartu aksi cepat Beranda'
        );
        $this->assert(
            str_contains($html, '/staff/queue/needs-review?sort=oldest'),
            'Banner "Lihat dokumen terlama" harus mengarah ke /staff/queue/needs-review?sort=oldest'
        );
        $this->assert(
            (bool) preg_match('/<div class="staff-flow-chain">\s*-\s*<\/div>/', $html),
            'Sel kolom Alur yang kosong harus menampilkan "-"'
        );

        // 2. Pastikan BerandaController juga menghasilkan link /staff/batch dan ?sort=oldest
        $controllerSrc = file_get_contents(BASE_PATH . '/app/Controllers/Staff/BerandaController.php') ?: '';
        $this->assert(
            str_contains($controllerSrc, "'/staff/batch'") && str_contains($controllerSrc, "'/staff/queue/needs-review?sort=oldest'"),
            'BerandaController harus mengisi subtext_href ke /staff/batch dan link banner ke /staff/queue/needs-review?sort=oldest'
        );
    }

    public function testStaffQueuePaginationSortTabWhitelistAndDeadBatchCleanup(): void {
        // Cari staff prodi dan 1 dokumen checking_staff + 1 dokumen draft di unitnya (atau buat sementara)
        $staffRow = $this->db->query("
            SELECT u.id, s.academic_unit_id, au.type AS unit_type
            FROM users u
            JOIN staff s ON u.id = s.user_id
            JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE u.role = 'staff_tu' AND au.type = 'prodi'
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assert($staffRow !== false, 'Harus ada akun staff_tu prodi untuk pengujian.');

        $staffUserId = (int) $staffRow['id'];
        $unitId = (int) $staffRow['academic_unit_id'];
        $unitType = (string) $staffRow['unit_type'];

        $studentRow = $this->db->query("SELECT user_id, academic_unit_id FROM students WHERE academic_unit_id = {$unitId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$studentRow) {
            $studentRow = $this->db->query("SELECT user_id, academic_unit_id FROM students LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        }
        $docTypeRow = $this->db->query("SELECT id FROM document_types WHERE is_active = 1 AND review_scope = 'prodi' AND (academic_unit_id = {$unitId} OR academic_unit_id IS NULL) LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assert($studentRow !== false && $docTypeRow !== false, 'Harus ada student dan document_type aktif.');

        $createdIds = [];
        try {
            $ins = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, applicant_user_id, applicant_type, applicant_academic_unit_id, created_by, status, route_type, current_step, created_at, updated_at)
                VALUES (:code, :title, :dt_id, :app_id, 'mahasiswa', :unit_id, :created_by, :status, 'pejabat', 0, :created_at, :created_at)
                RETURNING id
            ");

            // 1 dokumen draft (tidak boleh bocor oleh tab invalid)
            $ins->execute([
                'code' => 'TEST-DRAFT-' . bin2hex(random_bytes(3)),
                'title' => 'Dokumen Draft Rahasia Uji Tab',
                'dt_id' => (int) $docTypeRow['id'],
                'app_id' => (int) $studentRow['user_id'],
                'unit_id' => $unitId,
                'created_by' => (int) $studentRow['user_id'],
                'status' => 'draft',
                'created_at' => '2026-01-01 10:00:00',
            ]);
            $draftId = (int) $ins->fetchColumn();
            $createdIds[] = $draftId;

            // 3 dokumen checking_staff dengan timestamp berbeda untuk uji LIMIT/OFFSET & sort=oldest
            $timestamps = ['2026-01-02 08:00:00', '2026-01-02 09:00:00', '2026-01-02 10:00:00'];
            $checkingIds = [];
            foreach ($timestamps as $idx => $ts) {
                $ins->execute([
                    'code' => 'TEST-PAG-' . $idx . '-' . bin2hex(random_bytes(3)),
                    'title' => 'Dokumen Paginasi Uji #' . ($idx + 1),
                    'dt_id' => (int) $docTypeRow['id'],
                    'app_id' => (int) $studentRow['user_id'],
                    'unit_id' => $unitId,
                    'created_by' => (int) $studentRow['user_id'],
                    'status' => 'checking_staff',
                    'created_at' => $ts,
                ]);
                $id = (int) $ins->fetchColumn();
                $createdIds[] = $id;
                $checkingIds[] = $id;
            }

            // A. Tab tidak sah pada getStaffQueue() tidak boleh membocorkan draft
            $invalidTabDocs = $this->documentModel->getStaffQueue($unitId, $unitType, 'invalid_tab_xyz', null, null, $staffUserId);
            foreach ($invalidTabDocs as $d) {
                $this->assert((int) $d['id'] !== $draftId, 'Tab tidak valid membocorkan dokumen draft');
                $this->assert($d['status'] === 'checking_staff', 'Tab tidak valid harus dinormalisasi ke needs_review (checking_staff)');
            }

            // B. Paginasi nyata LIMIT/OFFSET dan countStaffQueue()
            $totalNeedsReview = $this->documentModel->countStaffQueue($unitId, $unitType, 'needs_review', 'Dokumen Paginasi Uji', null, $staffUserId);
            $this->assert($totalNeedsReview === 3, "countStaffQueue harus mengembalikan 3, didapat: {$totalNeedsReview}");

            $page1 = $this->documentModel->getStaffQueue($unitId, $unitType, 'needs_review', 'Dokumen Paginasi Uji', null, $staffUserId, 2, 0, 'oldest');
            $page2 = $this->documentModel->getStaffQueue($unitId, $unitType, 'needs_review', 'Dokumen Paginasi Uji', null, $staffUserId, 2, 2, 'oldest');
            $this->assert(count($page1) === 2, 'Halaman 1 dengan limit=2 harus berisi 2 dokumen');
            $this->assert(count($page2) === 1, 'Halaman 2 dengan limit=2, offset=2 harus berisi 1 dokumen');
            $this->assert((int) $page1[0]['id'] === $checkingIds[0], 'sort=oldest harus mengurutkan dokumen terlama pertama');
            $this->assert((int) $page2[0]['id'] === $checkingIds[2], 'Halaman 2 sort=oldest harus berisi dokumen terbaru');

            // C. apiQueue() mengembalikan metadata paginasi dan menormalisasi tab
            $apiRes = \Tests\Support\IsolatedPhpRunner::run(<<<PHP
\$_GET = ['tab' => 'nonexistent_tab', 'search' => 'Dokumen Paginasi Uji', 'page' => '1', 'per_page' => '2', 'sort' => 'oldest'];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\DocumentQueueController();
ob_start();
\$controller->apiQueue(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_api_queue_');
            $json = json_decode($apiRes['stdout'], true);
            $this->assert(is_array($json) && !empty($json['success']), 'apiQueue harus mengembalikan JSON sukses');
            $this->assert(($json['total'] ?? null) === 3, 'apiQueue total harus 3');
            $this->assert(($json['total_pages'] ?? null) === 2, 'apiQueue total_pages harus 2');
            $this->assert(count($json['data'] ?? []) === 2, 'apiQueue data halaman 1 per_page=2 harus 2 item');

            // D. Dead batchAction dan cursor: grab palsu sudah dibersihkan
            $this->assert(
                !method_exists(\App\Controllers\Staff\DocumentActionController::class, 'batchAction'),
                'Method mati DocumentActionController::batchAction() harus dihapus'
            );
            $routesSrc = file_get_contents(BASE_PATH . '/config/routes.php') ?: '';
            $this->assert(
                !str_contains($routesSrc, '/api/staff/documents/batch'),
                'Rute mati /api/staff/documents/batch harus dihapus dari routes.php'
            );
            $detailSrc = file_get_contents(BASE_PATH . '/app/Views/staff/document-queue/detail.php') ?: '';
            $this->assert(
                !str_contains($detailSrc, 'cursor: grab'),
                'cursor: grab palsu pada kartu langkah di detail.php harus dihapus'
            );
        } finally {
            if (!empty($createdIds)) {
                $placeholders = implode(',', array_fill(0, count($createdIds), '?'));
                $this->db->prepare("DELETE FROM documents WHERE id IN ({$placeholders})")->execute($createdIds);
            }
        }
    }

    public function testVersionDownloadValidationAndDetailToolbarSync(): void {
        $staffRow = $this->db->query("
            SELECT u.id, s.academic_unit_id
            FROM users u
            JOIN staff s ON u.id = s.user_id
            JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE u.role = 'staff_tu' AND au.type = 'prodi'
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assert($staffRow !== false, 'Harus ada staff_tu prodi.');
        $staffUserId = (int) $staffRow['id'];
        $unitId = (int) $staffRow['academic_unit_id'];

        $studentRow = $this->db->query("SELECT user_id FROM students WHERE academic_unit_id = {$unitId} LIMIT 1")->fetch(PDO::FETCH_ASSOC)
            ?: $this->db->query("SELECT user_id FROM students LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $docTypeRow = $this->db->query("SELECT id FROM document_types WHERE is_active = 1 AND review_scope = 'prodi' AND (academic_unit_id = {$unitId} OR academic_unit_id IS NULL) LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assert($studentRow !== false && $docTypeRow !== false, 'Harus ada student dan document_type.');

        $tmpDir = BASE_PATH . '/storage/uploads/documents';
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        $v1Rel = 'storage/uploads/documents/test_v1_' . bin2hex(random_bytes(4)) . '.pdf';
        $v2Rel = 'storage/uploads/documents/test_v2_' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents(BASE_PATH . '/' . $v1Rel, "%PDF-1.4\n%V1_CONTENT\n");
        file_put_contents(BASE_PATH . '/' . $v2Rel, "%PDF-1.4\n%V2_CONTENT\n");

        $docId = 0;
        $otherDocId = 0;
        try {
            $ins = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, applicant_user_id, applicant_type, applicant_academic_unit_id, created_by, status, route_type, current_step, file_path)
                VALUES (:code, :title, :dt_id, :app_id, 'mahasiswa', :unit_id, :created_by, 'in_verification', 'pejabat', 1, :file_path)
                RETURNING id
            ");
            $ins->execute([
                'code' => 'TEST-VER-' . bin2hex(random_bytes(3)),
                'title' => 'Dokumen Uji Versi',
                'dt_id' => (int) $docTypeRow['id'],
                'app_id' => (int) $studentRow['user_id'],
                'unit_id' => $unitId,
                'created_by' => (int) $studentRow['user_id'],
                'file_path' => $v2Rel,
            ]);
            $docId = (int) $ins->fetchColumn();

            $ins->execute([
                'code' => 'TEST-VER-OTH-' . bin2hex(random_bytes(3)),
                'title' => 'Dokumen Lain',
                'dt_id' => (int) $docTypeRow['id'],
                'app_id' => (int) $studentRow['user_id'],
                'unit_id' => $unitId,
                'created_by' => (int) $studentRow['user_id'],
                'file_path' => $v1Rel,
            ]);
            $otherDocId = (int) $ins->fetchColumn();

            $insVer = $this->db->prepare("
                INSERT INTO document_versions (document_id, version_number, file_path, file_size, uploaded_by)
                VALUES (:doc_id, :ver, :path, :sz, :uid)
            ");
            $insVer->execute(['doc_id' => $docId, 'ver' => 1, 'path' => $v1Rel, 'sz' => 24, 'uid' => (int) $studentRow['user_id']]);
            $insVer->execute(['doc_id' => $docId, 'ver' => 2, 'path' => $v2Rel, 'sz' => 24, 'uid' => $staffUserId]);
            $insVer->execute(['doc_id' => $otherDocId, 'ver' => 9, 'path' => $v1Rel, 'sz' => 24, 'uid' => (int) $studentRow['user_id']]);

            // 1. Download ?v=1 milik docId harus mengembalikan isi v1
            $dlV1 = \Tests\Support\IsolatedPhpRunner::run(<<<PHP
\$_GET = ['v' => '1'];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$controller->download(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP, '.tmp_dl_v1_');
            $this->assert(
                str_contains($dlV1['stdout'], '%V1_CONTENT'),
                'Endpoint /documents/download/{id}?v=1 harus mengunduh berkas versi 1, bukan file_path utama'
            );

            // 2. Download ?v=9 (milik dokumen lain, bukan docId) harus mengembalikan 404
            $dlInvalid = \Tests\Support\IsolatedPhpRunner::run(<<<PHP
\$_GET = ['v' => '9'];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\DocumentQueueController();
ob_start();
\$controller->download(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
ob_end_clean();
echo 'HTTP_CODE:' . http_response_code();
PHP, '.tmp_dl_v9_');
            $this->assert(
                str_contains($dlInvalid['stdout'], 'HTTP_CODE:404'),
                'Endpoint /documents/download/{id}?v=9 (versi milik dokumen lain) harus mengembalikan 404'
            );

            // 3. Render detail.php untuk status non-handle (in_verification) harus tetap menampilkan Buka & Unduh Dokumen, tanpa Unggah Perbaikan
            $detailHtml = \Tests\Support\IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\DocumentQueueController();
ob_start();
\$controller->detail(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
echo ob_get_clean();
PHP, '.tmp_detail_nonhandle_');
            $html = $detailHtml['stdout'];
            $this->assert(
                str_contains($html, 'Buka') && str_contains($html, 'Unduh Dokumen'),
                'Toolbar Buka dan Unduh Dokumen harus tetap tersedia pada status non-handle (in_verification)'
            );
            $this->assert(
                !str_contains($html, 'onclick="openModal(\'modal-upload-revision\')"'),
                'Tombol Unggah Perbaikan tidak boleh tampil pada status non-handle'
            );
            $this->assert(
                str_contains($html, '/documents/download/' . $docId . '?v=2'),
                'Href awal Unduh Dokumen harus menyertakan ?v= versi aktif'
            );
            $this->assert(
                str_contains($html, 'btnPreviewDownload') && str_contains($html, 'btnPreviewOpen'),
                'detail.php harus memiliki elemen sinkronisasi href Buka & Unduh Dokumen di switchDocVersion'
            );
        } finally {
            @unlink(BASE_PATH . '/' . $v1Rel);
            @unlink(BASE_PATH . '/' . $v2Rel);
            foreach (array_filter([$docId, $otherDocId]) as $id) {
                $this->db->prepare("DELETE FROM document_versions WHERE document_id = ?")->execute([$id]);
                $this->db->prepare("DELETE FROM documents WHERE id = ?")->execute([$id]);
            }
        }
    }

    public function testUploadRevisionValidatesSizeMimeAndMagicBytes(): void {
        $staffRow = $this->db->query("
            SELECT u.id, s.academic_unit_id
            FROM users u
            JOIN staff s ON u.id = s.user_id
            JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE u.role = 'staff_tu' AND au.type = 'prodi'
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assert($staffRow !== false, 'Harus ada staff_tu prodi.');
        $staffUserId = (int) $staffRow['id'];
        $unitId = (int) $staffRow['academic_unit_id'];

        $studentRow = $this->db->query("SELECT user_id FROM students WHERE academic_unit_id = {$unitId} LIMIT 1")->fetch(PDO::FETCH_ASSOC)
            ?: $this->db->query("SELECT user_id FROM students LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $docTypeRow = $this->db->query("SELECT id FROM document_types WHERE is_active = 1 AND review_scope = 'prodi' AND (academic_unit_id = {$unitId} OR academic_unit_id IS NULL) LIMIT 1")->fetch(PDO::FETCH_ASSOC);

        $docId = 0;
        $tmpTextFile = tempnam(sys_get_temp_dir(), 'fakepdf_');
        file_put_contents($tmpTextFile, "NOT A PDF FILE CONTENT");
        $tmpEmptyFile = tempnam(sys_get_temp_dir(), 'emptypdf_');
        file_put_contents($tmpEmptyFile, "");

        try {
            $ins = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, applicant_user_id, applicant_type, applicant_academic_unit_id, created_by, status, route_type, current_step)
                VALUES (:code, :title, :dt_id, :app_id, 'mahasiswa', :unit_id, :created_by, 'checking_staff', 'pejabat', 0)
                RETURNING id
            ");
            $ins->execute([
                'code' => 'TEST-UP-' . bin2hex(random_bytes(3)),
                'title' => 'Dokumen Uji Upload',
                'dt_id' => (int) $docTypeRow['id'],
                'app_id' => (int) $studentRow['user_id'],
                'unit_id' => $unitId,
                'created_by' => (int) $studentRow['user_id'],
            ]);
            $docId = (int) $ins->fetchColumn();

            // 1. Ukuran 0 byte harus ditolak
            $emptyExport = var_export($tmpEmptyFile, true);
            $resEmpty = \Tests\Support\IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_FILES['revision_file'] = ['name' => 'empty.pdf', 'type' => 'application/pdf', 'tmp_name' => {$emptyExport}, 'error' => UPLOAD_ERR_OK, 'size' => 0];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\DocumentActionController();
ob_start();
\$controller->uploadRevision(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
echo ob_get_clean();
PHP, '.tmp_up_empty_');
            $jsonEmpty = json_decode($resEmpty['stdout'], true);
            $this->assert(
                is_array($jsonEmpty) && ($jsonEmpty['success'] ?? true) === false && str_contains((string) ($jsonEmpty['message'] ?? ''), 'kosong'),
                'uploadRevision harus menolak berkas berukuran 0 byte dengan pesan validasi ukuran'
            );

            // 2. Berkas berekstensi .pdf tetapi MIME text/plain / tanpa magic bytes %PDF- harus ditolak
            $fakeExport = var_export($tmpTextFile, true);
            $resFake = \Tests\Support\IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_FILES['revision_file'] = ['name' => 'fake.pdf', 'type' => 'application/pdf', 'tmp_name' => {$fakeExport}, 'error' => UPLOAD_ERR_OK, 'size' => 23];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\DocumentActionController();
ob_start();
\$controller->uploadRevision(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
echo ob_get_clean();
PHP, '.tmp_up_fake_');
            $jsonFake = json_decode($resFake['stdout'], true);
            $this->assert(
                is_array($jsonFake) && ($jsonFake['success'] ?? true) === false && str_contains((string) ($jsonFake['message'] ?? ''), 'MIME/header PDF'),
                'uploadRevision harus menolak berkas palsu tanpa MIME application/pdf dan magic bytes %PDF-'
            );
        } finally {
            @unlink($tmpTextFile);
            @unlink($tmpEmptyFile);
            if ($docId > 0) {
                $this->db->prepare("DELETE FROM documents WHERE id = ?")->execute([$docId]);
            }
        }
    }

    public function testRejectModalOptionsPreserveTextareaAndDynamicApplicantMessage(): void {
        // 1. reject-modal.php harus memiliki opsi radio reject_type: revision_needed (Minta Revisi) dan rejected (Tolak Permanen)
        $docId = 123;
        $isRevisionFromApprover = true;
        $docTitle = 'Surat Uji';
        $trackingCode = 'CODE-123';
        ob_start();
        include BASE_PATH . '/app/Views/staff/document-queue/modals/reject-modal.php';
        $modalHtml = ob_get_clean() ?: '';

        $this->assert(
            str_contains($modalHtml, 'name="reject_type"') && str_contains($modalHtml, 'value="revision_needed"') && str_contains($modalHtml, 'value="rejected"'),
            'reject-modal.php harus menyediakan pilihan reject_type revision_needed dan rejected'
        );
        $this->assert(
            str_contains($modalHtml, 'Minta Revisi') && str_contains($modalHtml, 'Tolak Permanen'),
            'reject-modal.php harus menampilkan label Minta Revisi dan Tolak Permanen'
        );

        // 2. openRejectModal() di detail.php tidak boleh menimpa textarea saat isRevisionFromApprover = true
        $detailSrc = file_get_contents(BASE_PATH . '/app/Views/staff/document-queue/detail.php') ?: '';
        $this->assert(
            str_contains($detailSrc, 'isRevisionFromApprover') && str_contains($detailSrc, '!isRevisionFromApprover'),
            'openRejectModal() harus menjaga isi textarea agar tidak ditimpa saat isRevisionFromApprover aktif'
        );

        // 3. DocumentActionController::reject() untuk pemohon dosen tidak boleh hardcoded "mahasiswa"
        $staffRow = $this->db->query("
            SELECT u.id, s.academic_unit_id
            FROM users u
            JOIN staff s ON u.id = s.user_id
            JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE u.role = 'staff_tu' AND au.type = 'prodi'
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $dosenRow = $this->db->query("SELECT user_id FROM lecturers LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $docTypeRow = $this->db->query("SELECT id FROM document_types WHERE is_active = 1 AND review_scope = 'prodi' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assert($staffRow !== false && $dosenRow !== false && $docTypeRow !== false, 'Harus ada staff, dosen, dan document_type.');

        $staffUserId = (int) $staffRow['id'];
        $unitId = (int) $staffRow['academic_unit_id'];
        $dosenDocId = 0;

        try {
            $ins = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, applicant_user_id, applicant_type, applicant_academic_unit_id, created_by, status, route_type, current_step)
                VALUES (:code, :title, :dt_id, :app_id, 'dosen', :unit_id, :created_by, 'checking_staff', 'pejabat', 0)
                RETURNING id
            ");
            $ins->execute([
                'code' => 'TEST-DOSEN-REJ-' . bin2hex(random_bytes(3)),
                'title' => 'Surat Dosen Uji Revisi',
                'dt_id' => (int) $docTypeRow['id'],
                'app_id' => (int) $dosenRow['user_id'],
                'unit_id' => $unitId,
                'created_by' => (int) $dosenRow['user_id'],
            ]);
            $dosenDocId = (int) $ins->fetchColumn();

            $rejRes = \Tests\Support\IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = ['rejection_reason' => 'Perlu perbaikan format', 'reject_type' => 'revision_needed'];
\$_REQUEST = \$_POST;
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\DocumentActionController();
ob_start();
\$controller->reject(new \\Core\\Request(), new \\Core\\Response(), '{$dosenDocId}');
echo ob_get_clean();
PHP, '.tmp_rej_dosen_');
            $json = json_decode($rejRes['stdout'], true);
            $this->assert(
                is_array($json) && !empty($json['success']),
                'reject() harus berhasil memproses revisi dokumen dosen, output: ' . $rejRes['stdout'] . ' stderr: ' . $rejRes['stderr']
            );
            $msg = (string) ($json['message'] ?? '');
            $this->assert(
                !str_contains(strtolower($msg), 'mahasiswa') && str_contains(strtolower($msg), 'dosen'),
                "Pesan sukses revisi dokumen dosen harus menyebut dosen (bukan mahasiswa), didapat: {$msg}"
            );
        } finally {
            $this->cleanupTestDocument($dosenDocId);
        }
    }

    public function testDetailCssTuStepDomIntegrityAndScriptCleanliness(): void {
        // 1. CSS .signed, .in-verification, .waiting-signature ada di public/css/staff.css
        $css = file_get_contents(BASE_PATH . '/public/css/staff.css') ?: '';
        foreach (['.badge-status-detail.in-verification', '.badge-status-detail.waiting-signature', '.badge-status-detail.signed'] as $sel) {
            $this->assert(str_contains($css, $sel), "public/css/staff.css harus mendefinisikan {$sel}");
        }

        // 2. detail.php tidak memiliki escapeHtml() ganda, e(addslashes(...)), fallback alasan fiktif, atau style ganda di Move Up/Down
        $detailSrc = file_get_contents(BASE_PATH . '/app/Views/staff/document-queue/detail.php') ?: '';
        $this->assert(
            substr_count($detailSrc, 'function escapeHtml(') === 1,
            'escapeHtml() tidak boleh dideklarasikan ganda di detail.php'
        );
        $this->assert(
            !str_contains($detailSrc, 'e(addslashes('),
            'detail.php tidak boleh menggunakan e(addslashes(...))'
        );
        $this->assert(
            !str_contains($detailSrc, 'Format tanggal dan nomor halaman belum sesuai template terbaru.'),
            'Fallback alasan penolakan fiktif di detail.php harus dihapus'
        );
        $this->assert(
            !preg_match('/class="btn-step-move-(up|down)"[^>]*style="[^"]*"[^>]*class="btn-step-move-|style="[^"]*"[^>]*class="btn-step-move-(up|down)"[^>]*style="/', $detailSrc),
            'Atribut style ganda pada tombol Move Up/Down harus digabung'
        );

        // 3. staff-queue.js tidak melakukan double-encoding docCode
        $jsSrc = file_get_contents(BASE_PATH . '/public/js/staff-queue.js') ?: '';
        $this->assert(
            !str_contains($jsSrc, 'encodeURIComponent(docCode)'),
            'staff-queue.js tidak boleh memanggil encodeURIComponent(docCode) pada docCode yang sudah di-escapeHtml'
        );

        // 4. DocumentQueueController::detail() judul halaman "Periksa Dokumen" untuk revisi dari pejabat
        $ctrlSrc = file_get_contents(BASE_PATH . '/app/Controllers/Staff/DocumentQueueController.php') ?: '';
        $this->assert(
            str_contains($ctrlSrc, '$isRevisionFromApprover') && (bool) preg_match('/\$isReview\s*=.*\$isRevisionFromApprover/', $ctrlSrc),
            'DocumentQueueController::detail() harus menampilkan judul "Periksa Dokumen" saat $isRevisionFromApprover true'
        );

        // 5. Render detail.php dengan staff_tu step pada checking_staff:
        //    - langkah staff_tu aktif disorot
        //    - sticky bar </div> utuh (seimbang)
        //    - forward-modal.php menampilkan langkah aktual (bukan hardcoded Kaprodi/Kajur)
        $docId = 777;
        $document = [
            'id' => $docId,
            'title' => "Surat 'Uji' & DOM",
            'submission_code' => 'SUB-777',
            'status' => 'checking_staff',
            'created_at' => '2026-01-01 08:00:00',
            'rejection_reason' => '',
            'applicant_type' => 'mahasiswa',
        ];
        $documentType = ['id' => 1, 'name' => 'Surat Aktif', 'review_scope' => 'prodi'];
        $submitter = ['name' => 'Budi', 'nim' => '2307411001', 'academic_unit_name' => 'Teknik Multimedia Digital', 'class_name' => 'TI-3A'];
        $academicUnit = ['id' => 3, 'name' => 'Teknik Multimedia Digital', 'type' => 'prodi'];
        $steps = [
            ['id' => 1, 'step_order' => 0, 'role_type' => 'staff_tu', 'role_label' => 'Staff TU', 'action_type' => 'verify', 'status' => 'pending', 'verifier_name' => '-'],
            ['id' => 2, 'step_order' => 1, 'role_type' => 'verifikator', 'role_label' => 'Wakil Direktur I', 'action_type' => 'sign', 'status' => 'pending', 'verifier_name' => 'Dr. Andi'],
        ];
        $defaultSteps = $steps;
        $lecturersList = [];
        $positionsList = [];
        $signatures = [];
        $versions = [];
        $backTab = 'needs-review';
        $isRevisionFromApprover = false;

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        $rendered = ob_get_clean() ?: '';

        $this->assert(
            (bool) preg_match('/<div class="timeline-step-row active">.*?Staff TU/s', $rendered),
            'Langkah staff_tu di detail.php harus disorot active saat status checking_staff'
        );
        $this->assert(
            str_contains($rendered, 'Dokumen akan diteruskan ke Wakil Direktur I.'),
            'forward-modal.php harus menampilkan teks pratinjau default sesuai langkah aktual'
        );

        // Cek keseimbangan tag <div> pada blok sticky bar
        $stickyPos = strpos($rendered, '<div class="staff-decision-bar-sticky">');
        $modalPos = strpos($rendered, '<!-- Include Modals');
        $this->assert($stickyPos !== false && $modalPos !== false, 'Sticky bar dan modal forward harus dirender');
        $stickySegment = substr($rendered, $stickyPos, $modalPos - $stickyPos);
        $this->assert(
            substr_count($stickySegment, '<div') === substr_count($stickySegment, '</div>'),
            'Blok staff-decision-bar-sticky di detail.php harus memiliki jumlah tag <div> dan </div> yang seimbang'
        );
    }

    public function testCodeReviewRevisionsPaginationFooterRejectStepIlikeEscapeAndFileUpload(): void {
        // 1. staff-queue.js: ensureQueueTableElements() harus menyertakan .staff-table-footer
        $jsSrc = file_get_contents(BASE_PATH . '/public/js/staff-queue.js') ?: '';
        $fnStart = strpos($jsSrc, 'function ensureQueueTableElements');
        $fnEnd = strpos($jsSrc, 'function renderQueueTable');
        $this->assert($fnStart !== false && $fnEnd !== false, 'ensureQueueTableElements harus ada di staff-queue.js');
        $ensureFn = substr($jsSrc, $fnStart, $fnEnd - $fnStart);
        $this->assert(
            str_contains($ensureFn, 'staff-table-footer') && str_contains($ensureFn, 'tablePaginationInfo') && str_contains($ensureFn, 'staffPaginationControls'),
            'ensureQueueTableElements() di staff-queue.js harus membangun ulang .staff-table-footer beserta #tablePaginationInfo dan #staffPaginationControls'
        );

        // 2. reject-modal.php & detail.php: label $isRevisionFromApprover harus dinamis sesuai jenis pemohon
        $docId = 456;
        $isRevisionFromApprover = true;
        $docTitle = 'Surat Dosen';
        $trackingCode = 'DOSEN-456';
        $document = ['id' => $docId, 'applicant_type' => 'dosen'];
        ob_start();
        include BASE_PATH . '/app/Views/staff/document-queue/modals/reject-modal.php';
        $modalDosenHtml = ob_get_clean() ?: '';
        $this->assert(
            str_contains($modalDosenHtml, 'Kembalikan ke Dosen') && !str_contains($modalDosenHtml, 'Kembalikan ke Mahasiswa'),
            'reject-modal.php tidak boleh hardcoded "Kembalikan ke Mahasiswa" jika applicant_type adalah dosen'
        );

        // 3. DocumentActionController::reject() saat status revision_needed & reject_type=rejected -> step 0, bukan current_step pejabat
        //    dan Document::buildStaffQueueWhere() meng-escape wildcard ILIKE (% dan _)
        $staffRow = $this->db->query("
            SELECT u.id, s.academic_unit_id
            FROM users u
            JOIN staff s ON u.id = s.user_id
            JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE u.role = 'staff_tu' AND au.type = 'prodi'
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $dosenRow = $this->db->query("SELECT user_id FROM lecturers LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $studentRow = $this->db->query("SELECT user_id FROM students WHERE academic_unit_id = " . (int) $staffRow['academic_unit_id'] . " LIMIT 1")->fetch(PDO::FETCH_ASSOC)
            ?: $this->db->query("SELECT user_id FROM students LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $docTypeRow = $this->db->query("SELECT id FROM document_types WHERE is_active = 1 AND review_scope = 'prodi' AND (academic_unit_id = " . (int) $staffRow['academic_unit_id'] . " OR academic_unit_id IS NULL) LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assert($staffRow !== false && $dosenRow !== false && $studentRow !== false && $docTypeRow !== false, 'Data uji tidak lengkap.');

        $staffUserId = (int) $staffRow['id'];
        $unitId = (int) $staffRow['academic_unit_id'];
        $revDocId = 0;
        $wildDocId = 0;

        try {
            $ins = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, applicant_user_id, applicant_type, applicant_academic_unit_id, created_by, status, route_type, current_step)
                VALUES (:code, :title, :dt_id, :app_id, :app_type, :unit_id, :created_by, :status, 'pejabat', :cur_step)
                RETURNING id
            ");

            // 3a. Dokumen revision_needed dengan current_step = 1 (langkah pejabat)
            $ins->execute([
                'code' => 'TEST-REVPERM-' . bin2hex(random_bytes(3)),
                'title' => 'Dokumen Uji Tolak Permanen Dari Revisi',
                'dt_id' => (int) $docTypeRow['id'],
                'app_id' => (int) $dosenRow['user_id'],
                'app_type' => 'dosen',
                'unit_id' => $unitId,
                'created_by' => (int) $dosenRow['user_id'],
                'status' => 'revision_needed',
                'cur_step' => 1,
            ]);
            $revDocId = (int) $ins->fetchColumn();

            $stepIns = $this->db->prepare("
                INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status, rejection_reason)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stepIns->execute([$revDocId, 0, $staffUserId, 'staff_tu', 'Staff TU', 'verify', 'approved', null]);
            $stepIns->execute([$revDocId, 1, (int) $dosenRow['user_id'], 'verifikator', 'Kaprodi', 'verify', 'rejected', 'Catatan asli Kaprodi']);

            $rejRes = \Tests\Support\IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = ['rejection_reason' => 'Ditolak permanen oleh TU', 'reject_type' => 'rejected'];
\$_REQUEST = \$_POST;
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\DocumentActionController();
ob_start();
\$controller->reject(new \\Core\\Request(), new \\Core\\Response(), '{$revDocId}');
echo ob_get_clean();
PHP, '.tmp_rev_perm_');
            $json = json_decode($rejRes['stdout'], true);
            $this->assert(is_array($json) && !empty($json['success']), 'Tolak permanen atas revision_needed harus berhasil: ' . $rejRes['stdout']);

            $stepRows = $this->db->prepare("SELECT step_order, status, rejection_reason FROM document_approval_steps WHERE document_id = ? ORDER BY step_order ASC");
            $stepRows->execute([$revDocId]);
            $stepsAfter = $stepRows->fetchAll(PDO::FETCH_ASSOC);
            $this->assert(
                ($stepsAfter[0]['status'] ?? '') === 'rejected' && ($stepsAfter[0]['rejection_reason'] ?? '') === 'Ditolak permanen oleh TU',
                'Tolak permanen oleh TU atas revision_needed harus mencatat penolakan pada step 0 (staff_tu)'
            );
            $this->assert(
                ($stepsAfter[1]['rejection_reason'] ?? '') === 'Catatan asli Kaprodi',
                'Tolak permanen oleh TU tidak boleh menimpa rejection_reason pada langkah pejabat (step 1)'
            );

            // 3b. ILIKE wildcard escaping di Document::buildStaffQueueWhere()
            $ins->execute([
                'code' => 'TEST-WILD-' . bin2hex(random_bytes(3)),
                'title' => 'Surat Khusus LiteralABC',
                'dt_id' => (int) $docTypeRow['id'],
                'app_id' => (int) $studentRow['user_id'],
                'app_type' => 'mahasiswa',
                'unit_id' => $unitId,
                'created_by' => (int) $studentRow['user_id'],
                'status' => 'checking_staff',
                'cur_step' => 0,
            ]);
            $wildDocId = (int) $ins->fetchColumn();

            $wildcardHits = $this->documentModel->getStaffQueue($unitId, 'prodi', 'needs_review', 'Khusus %Literal', null, $staffUserId);
            foreach ($wildcardHits as $hit) {
                $this->assert((int) $hit['id'] !== $wildDocId, 'Karakter % pada search tidak boleh bertindak sebagai wildcard ILIKE');
            }

            // 4. DocumentActionController::uploadRevision() harus menggunakan FileUpload::validatePdfUpload
            $actionCtrlSrc = file_get_contents(BASE_PATH . '/app/Controllers/Staff/DocumentActionController.php') ?: '';
            $this->assert(
                str_contains($actionCtrlSrc, 'FileUpload::validatePdfUpload'),
                'DocumentActionController::uploadRevision() harus menggunakan FileUpload::validatePdfUpload()'
            );
        } finally {
            foreach (array_filter([$revDocId, $wildDocId]) as $id) {
                $this->cleanupTestDocument((int) $id);
            }
        }
    }

    private function cleanupTestDocument(int $docId): void {
        if ($docId <= 0) {
            return;
        }
        $this->db->beginTransaction();
        try {
            $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
            $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id = ?")->execute([$docId]);
            $this->db->prepare("DELETE FROM document_versions WHERE document_id = ?")->execute([$docId]);
            $this->db->prepare("DELETE FROM notifications WHERE document_id = ?")->execute([$docId]);
            $this->db->prepare("DELETE FROM audit_logs WHERE document_id = ?")->execute([$docId]);
            $this->db->prepare("DELETE FROM documents WHERE id = ?")->execute([$docId]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
