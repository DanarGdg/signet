<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Submission;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class MahasiswaRevisionAndReuploadTest {
    private PDO $db;
    private array $cleanupDocIds = [];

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
            'testFindDocumentForRevisionWorksWithNativePdoEmulateFalse',
            'testRevisionLookupAndSubmitRevisionTransitionsToCheckingStaff',
            'testRevisionViewOmitsDownloadLatestTemplateLink',
            'testDetailFlowComponentOmitsRejectedHelperText',
            'testStaffQueueDetailRendersRejectionBannerAndRejectedFlowStep',
            'testStaffUploadRevisionPersistsNewVersionAndAuditLog',
            'testStaffUploadRevisionModalHasTextareaCssDragDropAndDisabledSubmit',
            'testStaffUploadRevisionControllerUsesIsAjaxAndHandlesErrorsWithoutFatal',
            'testDocumentVersionFormatOptionsLabelsAndAllPortalsRenderSelect',
            'testForwardRemovesDefaultThreeOfThreeNoteAndUsesInspectorNote',
            'testArchiveViewDeduplicatesMultiSignerDocuments',
        ];

        foreach ($methods as $method) {
            try {
                $this->cleanupDocIds = [];
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function tearDown(): void {
        if (!empty($this->cleanupDocIds)) {
            $inClause = implode(',', array_map('intval', $this->cleanupDocIds));
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            try {
                $this->db->exec("DELETE FROM letter_numbers WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM document_versions WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM signatures WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM notifications WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM audit_logs WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM documents WHERE id IN ({$inClause})");
            } finally {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            }
            $this->cleanupDocIds = [];
        }
    }

    private function renderView(string $relativePath, array $data): string {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include BASE_PATH . '/' . ltrim($relativePath, '/');
        } finally {
            $out = (string) ob_get_clean();
        }
        return $out;
    }

    public function testFindDocumentForRevisionWorksWithNativePdoEmulateFalse(): void {
        $subCode = 'TEST-REV-PDO-' . bin2hex(random_bytes(4));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji PDO HY093 Revision Lookup',
                'subject'                    => 'Surat Keterangan Aktif',
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'checking_staff',
            ],
            [],
            1,
            'storage/uploads/test_pdo_v1.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        $submissionModel = new Submission();
        $found = $submissionModel->findDocumentForRevision($docId, 1);
        if (!$found || (int) $found['id'] !== $docId) {
            throw new RuntimeException('findDocumentForRevision harus mengembalikan dokumen milik pemohon.');
        }

        $notOwner = $submissionModel->findDocumentForRevision($docId, 999999);
        if ($notOwner !== null) {
            throw new RuntimeException('findDocumentForRevision harus mengembalikan null untuk user lain.');
        }
    }

    public function testRevisionLookupAndSubmitRevisionTransitionsToCheckingStaff(): void {
        $subCode = 'TEST-REV-FLOW-' . bin2hex(random_bytes(4));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Reupload Revisi v2',
                'subject'                    => 'Surat Keterangan Aktif',
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'checking_staff',
            ],
            [],
            1,
            'storage/uploads/test_reupload_v1.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        DocumentWorkflow::returnForRevisionByStaff($docId, 2, 'Perlu perbaikan lampiran.');

        $submissionModel = new Submission();
        $doc = $submissionModel->findDocumentForRevision($docId, 1);
        if (!$doc || $doc['status'] !== 'revision_needed') {
            throw new RuntimeException('Dokumen harus berstatus revision_needed sebelum submitRevision.');
        }

        $ok = DocumentWorkflow::submitRevision($docId, 1, 'storage/uploads/test_reupload_v2.pdf', 2048, 'Sudah diperbaiki.');
        if (!$ok) {
            throw new RuntimeException('DocumentWorkflow::submitRevision harus mengembalikan true.');
        }

        $stmt = $this->db->prepare('SELECT status, rejection_reason FROM documents WHERE id = :id');
        $stmt->execute(['id' => $docId]);
        $updated = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$updated || $updated['status'] !== 'checking_staff' || $updated['rejection_reason'] !== null) {
            throw new RuntimeException('Status dokumen harus kembali ke checking_staff dan rejection_reason menjadi NULL.');
        }
    }

    public function testRevisionViewOmitsDownloadLatestTemplateLink(): void {
        $html = $this->renderView('app/Views/mahasiswa/my-documents/revision.php', [
            'documents' => [
                [
                    'id'                   => 16,
                    'title'                => 'Case 2 - Uji Revisi SK Aktif',
                    'submission_code'      => 'PGJ-2026-0016',
                    'created_at'           => '2026-12-01 10:00:00',
                    'updated_at'           => '2026-12-01 11:00:00',
                    'rejected_at'          => '2026-12-01 11:00:00',
                    'rejected_by_name'     => 'Agus Setiawan',
                    'rejection_reason'     => 'Semester dan keterangan keperluan pada isi surat belum lengkap.',
                    'current_step_display' => 1,
                    'total_steps'          => 3,
                ],
            ],
            'counts'        => ['all' => 1, 'pemeriksa' => 1, 'pejabat' => 0],
            'currentFilter' => 'all',
            'currentSearch' => '',
        ]);

        if (str_contains($html, 'Unduh template terbaru')) {
            throw new RuntimeException('Teks "Unduh template terbaru" tidak boleh muncul di halaman revisi mahasiswa.');
        }
    }

    public function testDetailFlowComponentOmitsRejectedHelperText(): void {
        $html = $this->renderView('app/Views/mahasiswa/my-documents/detail.php', [
            'doc' => [
                'id'                 => 16,
                'title'              => 'Case 2 - Uji Revisi SK Aktif',
                'code'               => 'PGJ-2026-0016',
                'raw_status'         => 'revision_needed',
                'document_type_name' => 'Surat Keterangan Mahasiswa Aktif',
                'prodi_name'         => 'Teknik Informatika',
                'reject_reason'      => 'Isi surat belum lengkap.',
                'route_type'         => 'pejabat',
                'created_at'         => '2026-12-01 10:00:00',
                'updated_at'         => '2026-12-01 11:00:00',
            ],
            'steps' => [
                [
                    'role'       => 'staff_tu',
                    'role_label' => 'Staff TU (Pemeriksaan Awal)',
                    'action'     => 'review',
                    'status'     => 'rejected',
                    'acted_at'   => '2026-12-01 11:00:00',
                ],
            ],
            'versions' => [],
            'pdfUrl'   => '/documents/preview/16',
        ]);

        if (str_contains($html, 'Ditolak atau perlu perbaikan berkas')) {
            throw new RuntimeException('Teks "Ditolak atau perlu perbaikan berkas" harus dihapus dari komponen Alur dokumen mahasiswa.');
        }
        if (!str_contains($html, 'Ditolak')) {
            throw new RuntimeException('Badge "Ditolak" harus tetap tampil pada step yang ditolak.');
        }
    }

    public function testStaffQueueDetailRendersRejectionBannerAndRejectedFlowStep(): void {
        $css = file_get_contents(BASE_PATH . '/public/css/staff.css') ?: '';
        foreach (['.detail-alert-box.danger', '.step-circle.rejected', '.timeline-step-badge.rejected', '.timeline-step-badge.stopped'] as $selector) {
            if (!str_contains($css, $selector)) {
                throw new RuntimeException("Selector CSS {$selector} belum ditambahkan di public/css/staff.css.");
            }
        }

        $html = $this->renderView('app/Views/staff/document-queue/detail.php', [
            'document' => [
                'id'               => 16,
                'title'            => 'Case 2 - Uji Revisi SK Aktif',
                'submission_code'  => 'PGJ-2026-0016',
                'status'           => 'revision_needed',
                'rejection_reason' => 'Semester dan keterangan keperluan pada isi surat belum lengkap, mohon unggah ulang.',
                'created_at'       => '2026-12-01 10:00:00',
            ],
            'documentType' => [
                'name'         => 'Surat Keterangan Mahasiswa Aktif',
                'review_scope' => 'jurusan',
            ],
            'submitter' => [
                'name'               => 'Danar Mahasiswa',
                'nim'                => '4332301001',
                'academic_unit_name' => 'Teknik Informatika',
            ],
            'academicUnit' => ['id' => 1, 'name' => 'Jurusan Teknik Informatika dan Komputer'],
            'steps' => [
                [
                    'role_type'     => 'staff_tu',
                    'role_label'    => 'Staff TU (Pemeriksaan Awal)',
                    'action_type'   => 'verify',
                    'status'        => 'rejected',
                    'verifier_name' => '-',
                ],
                [
                    'role_type'     => 'penandatangan',
                    'role_label'    => 'Kajur',
                    'action_type'   => 'sign',
                    'status'        => 'pending',
                    'verifier_name' => 'Dr. Hata Maulana, S.Si., M.T.',
                ],
            ],
            'positions' => [],
            'lecturers' => [],
            'backTab'   => 'rejected',
            'pdfUrl'    => '/documents/preview/16',
        ]);

        if (!str_contains($html, 'detail-alert-box danger')) {
            throw new RuntimeException('Banner detail-alert-box danger harus dirender pada halaman detail staff.');
        }
        if (!str_contains($html, 'step-circle rejected') || !str_contains($html, 'timeline-step-badge rejected') || !str_contains($html, 'Perlu Revisi')) {
            throw new RuntimeException('Step Staff TU yang ditolak harus merender step-circle rejected dan badge Perlu Revisi.');
        }
        if (str_contains($html, '<div class="step-subtitle">-</div>')) {
            throw new RuntimeException('Step Staff TU tidak boleh menampilkan subjudul "-".');
        }
        $alurPos = strpos($html, 'alur-dokumen-card');
        $alurSection = $alurPos !== false ? substr($html, $alurPos, 4000) : $html;
        if (str_contains($alurSection, 'ACC (Persetujuan)')) {
            throw new RuntimeException('Step Staff TU pada Alur dokumen tidak boleh menampilkan badge "ACC (Persetujuan)".');
        }
        if (!str_contains($html, 'Dihentikan')) {
            throw new RuntimeException('Langkah lanjutan setelah penolakan harus diredam menjadi "Dihentikan".');
        }
    }

    public function testStaffUploadRevisionPersistsNewVersionAndAuditLog(): void {
        $subCode = 'TEST-STAFF-REV-' . bin2hex(random_bytes(4));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Upload Perbaikan Staff TU',
                'subject'                    => 'Surat Keterangan Aktif',
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'checking_staff',
            ],
            [],
            1,
            'storage/uploads/test_staff_v1.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        $newVersion = DocumentWorkflow::uploadStaffRevision(
            $docId,
            2,
            'storage/uploads/test_staff_v2.pdf',
            2048,
            'Perbaikan format kop oleh Staff TU'
        );

        if ($newVersion !== 2) {
            throw new RuntimeException("Versi baru harus 2, ditemukan {$newVersion}.");
        }

        $stmtDoc = $this->db->prepare('SELECT file_path FROM documents WHERE id = :id');
        $stmtDoc->execute(['id' => $docId]);
        $filePath = $stmtDoc->fetchColumn();
        if ($filePath !== 'storage/uploads/test_staff_v2.pdf') {
            throw new RuntimeException('documents.file_path harus diperbarui ke berkas perbaikan Staff TU.');
        }

        $stmtAudit = $this->db->prepare("SELECT COUNT(*) FROM audit_logs WHERE document_id = :id AND action = 'STAFF_UPLOAD_REVISION'");
        $stmtAudit->execute(['id' => $docId]);
        if ((int) $stmtAudit->fetchColumn() !== 1) {
            throw new RuntimeException('Audit log STAFF_UPLOAD_REVISION harus tercatat.');
        }
    }

    public function testStaffUploadRevisionModalHasTextareaCssDragDropAndDisabledSubmit(): void {
        $css = file_get_contents(BASE_PATH . '/public/css/staff.css') ?: '';
        foreach (['.staff-textarea', '.upload-dropzone-box.dragover', '.btn-staff-submit-primary:disabled'] as $selector) {
            if (!str_contains($css, $selector)) {
                throw new RuntimeException("Selector CSS {$selector} tidak ditemukan di public/css/staff.css.");
            }
        }

        $html = $this->renderView('app/Views/staff/document-queue/modals/upload-revision-modal.php', [
            'document' => [
                'id'              => 16,
                'title'           => 'Case 2 - Uji Revisi SK Aktif',
                'submission_code' => 'PGJ-2026-1653',
            ],
        ]);

        if (!str_contains($html, 'class="staff-textarea"') || str_contains($html, 'staff-field-textarea')) {
            throw new RuntimeException('Textarea catatan perbaikan harus memakai class staff-textarea.');
        }
        if (!str_contains($html, 'ondragover=') || !str_contains($html, 'ondrop=')) {
            throw new RuntimeException('Dropzone modal harus memiliki handler drag & drop (ondragover, ondrop).');
        }
        if (!str_contains($html, 'accept=".pdf"') || !str_contains($html, '/staff/documents/16/upload-revision')) {
            throw new RuntimeException('Form modal harus mengarah ke /staff/documents/16/upload-revision dan membatasi accept=".pdf".');
        }
        if (!str_contains($html, 'id="btnSubmitStaffRevision"') || !str_contains($html, 'disabled')) {
            throw new RuntimeException('Tombol Simpan Perbaikan harus disabled secara default.');
        }
    }

    public function testStaffUploadRevisionControllerUsesIsAjaxAndHandlesErrorsWithoutFatal(): void {
        $controllerSrc = file_get_contents(BASE_PATH . '/app/Controllers/Staff/DocumentActionController.php') ?: '';
        if (str_contains($controllerSrc, 'expectsJson(')) {
            throw new RuntimeException('DocumentActionController tidak boleh memanggil Core\\Request::expectsJson() yang tidak tersedia.');
        }

        $subCode = 'TEST-STAFF-CTRL-' . bin2hex(random_bytes(4));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Controller Upload Revision AJAX',
                'subject'                    => 'Surat Keterangan Aktif',
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'checking_staff',
            ],
            [],
            1,
            'storage/uploads/test_ctrl_v1.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        $res = \Tests\Support\IsolatedPhpRunner::run(sprintf(<<<'PHP'
$_SESSION['user_id'] = 911;
$_SESSION['role'] = 'staff_tu';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_FILES = [];
$ctrl = new \App\Controllers\Staff\DocumentActionController();
$ctrl->uploadRevision(new \Core\Request(), new \Core\Response(), '%d');
PHP, $docId), '.tmp_staff_upload_rev_');

        if ($res['code'] !== 0) {
            throw new RuntimeException("IsolatedPhpRunner gagal (code {$res['code']}): {$res['stderr']}");
        }
        $json = json_decode(trim($res['stdout']), true);
        if (!is_array($json) || ($json['success'] ?? true) !== false) {
            throw new RuntimeException('Respons JSON validasi error tidak sesuai: ' . $res['stdout']);
        }
    }

    public function testDocumentVersionFormatOptionsLabelsAndAllPortalsRenderSelect(): void {
        $versions = [
            ['version_number' => 4, 'uploader_role' => 'staff_tu', 'is_final' => 0, 'file_path' => 'a/v4.pdf', 'file_size' => 4000, 'uploader_name' => 'Agus Setiawan', 'note' => 'Perbaikan kop', 'created_at' => '2026-12-01 17:11:00'],
            ['version_number' => 2, 'uploader_role' => 'mahasiswa', 'is_final' => 0, 'file_path' => 'a/v2.pdf', 'file_size' => 2000, 'uploader_name' => 'Danar', 'note' => 'Revisi mhs', 'created_at' => '2026-12-01 16:33:00'],
            ['version_number' => 1, 'uploader_role' => 'mahasiswa', 'is_final' => 0, 'file_path' => 'a/v1.pdf', 'file_size' => 1000, 'uploader_name' => 'Danar', 'note' => 'Awal', 'created_at' => '2026-12-01 16:01:00'],
        ];

        $opts = \App\Models\DocumentVersion::formatVersionOptions($versions);
        if (($opts[0]['label'] ?? '') !== 'v4 — Perbaikan Staff TU (Terbaru)') {
            throw new RuntimeException('Label v4 tidak sesuai: ' . ($opts[0]['label'] ?? ''));
        }
        if (($opts[1]['label'] ?? '') !== 'v2 — Revisi Pemohon') {
            throw new RuntimeException('Label v2 tidak sesuai: ' . ($opts[1]['label'] ?? ''));
        }
        if (($opts[2]['label'] ?? '') !== 'v1 — Pengajuan Awal') {
            throw new RuntimeException('Label v1 tidak sesuai: ' . ($opts[2]['label'] ?? ''));
        }

        // Staff detail + modal subtitle dinamis (v5)
        $staffHtml = $this->renderView('app/Views/staff/document-queue/detail.php', [
            'document'     => ['id' => 16, 'title' => 'Uji Versi', 'submission_code' => 'PGJ-2026-1653', 'status' => 'checking_staff'],
            'documentType' => ['name' => 'SK Aktif', 'review_scope' => 'jurusan'],
            'submitter'    => ['name' => 'Danar', 'nim' => '4332301001'],
            'academicUnit' => ['id' => 1, 'name' => 'JTIK'],
            'steps'        => [],
            'versions'     => $versions,
            'positions'    => [],
            'lecturers'    => [],
            'backTab'      => 'needs-review',
            'pdfUrl'       => '/documents/preview/16',
        ]);
        if (!str_contains($staffHtml, 'id="docVersionSelect"') || !str_contains($staffHtml, 'v4 — Perbaikan Staff TU (Terbaru)') || !str_contains($staffHtml, '(v5)')) {
            throw new RuntimeException('Staff detail harus merender select versi lengkap dan subjudul modal (v5).');
        }
        if (!str_contains($staffHtml, 'id="flowAlertWarningMarkers"') || str_contains($staffHtml, 'required>Kaprodi hanya perlu menyetujui')) {
            throw new RuntimeException('Modal Ubah alur dokumen harus memakai marker dinamis #flowAlertWarningMarkers dan textarea alasan kosong.');
        }

        // Mahasiswa detail
        $mhsHtml = $this->renderView('app/Views/mahasiswa/my-documents/detail.php', [
            'doc'           => ['id' => 16, 'title' => 'Uji Versi', 'code' => 'PGJ-2026-1653', 'raw_status' => 'checking_staff', 'document_type_name' => 'SK Aktif', 'route_type' => 'pejabat'],
            'steps'         => [],
            'versions'      => $versions,
            'activeVersion' => $versions[0],
            'pdfUrl'        => '/my-documents/16/download?inline=1&version=4',
        ]);
        if (!str_contains($mhsHtml, 'id="studentDocVersionSelect"') || !str_contains($mhsHtml, 'v2 — Revisi Pemohon')) {
            throw new RuntimeException('Detail Mahasiswa harus merender select#studentDocVersionSelect dengan label peran.');
        }
        if (!str_contains($mhsHtml, 'PRATINJAU DOKUMEN') || !str_contains($mhsHtml, 'id="studentDocPreviewFileInfo"') || !str_contains($mhsHtml, 'v4.pdf')) {
            throw new RuntimeException('Detail Mahasiswa harus merender PRATINJAU DOKUMEN beserta nama berkas aktif.');
        }

        // Dosen detail
        $dosenHtml = $this->renderView('app/Views/dosen/perlu-tindakan/detail.php', [
            'mode'     => 'acc',
            'listUrl'  => '/dosen/perlu-tindakan/acc',
            'fileUrl'  => '/dosen/perlu-tindakan/acc/16/pdf',
            'versions' => $versions,
            'document' => [
                'id'             => 16,
                'title'          => 'Uji Versi',
                'code'           => 'PGJ-2026-1653',
                'submitted_date' => '1 Des 2026',
                'status'         => 'Menunggu ACC',
                'applicant'      => 'Danar',
                'reviewer'       => 'Kajur',
                'checked_by'     => 'Agus Setiawan',
                'timeline'       => [],
            ],
        ]);
        if (!str_contains($dosenHtml, 'id="dosenDocVersionSelect"') || !str_contains($dosenHtml, 'v1 — Pengajuan Awal')) {
            throw new RuntimeException('Detail Dosen harus merender select#dosenDocVersionSelect dengan label peran.');
        }
    }

    public function testForwardRemovesDefaultThreeOfThreeNoteAndUsesInspectorNote(): void {
        $forwardModalSrc = file_get_contents(BASE_PATH . '/app/Views/staff/document-queue/modals/forward-modal.php') ?: '';
        $staffDetailSrc = file_get_contents(BASE_PATH . '/app/Views/staff/document-queue/detail.php') ?: '';
        if (str_contains($forwardModalSrc, 'Kriteria kelayakan berkas awal terpenuhi') || str_contains($staffDetailSrc, 'Kriteria kelayakan berkas awal terpenuhi')) {
            throw new RuntimeException('Kalimat default 3/3 tidak boleh ada lagi di forward-modal.php maupun detail.php.');
        }

        $subCode = 'TEST-FWD-NOTE-' . bin2hex(random_bytes(4));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Catatan Teruskan Opsional',
                'subject'                    => 'Surat Keterangan Aktif',
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'checking_staff',
            ],
            [
                ['step_order' => 1, 'approver_user_id' => 4, 'role_type' => 'penandatangan', 'role_label' => 'Kajur', 'action_type' => 'sign', 'signature_marker' => '{{ttd_1}}'],
            ],
            1,
            'storage/templates/template_surat_aktif_jtik.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        DocumentWorkflow::forwardByStaff($docId, 2, null, null);

        $stmt = $this->db->prepare("SELECT decision_note FROM document_approval_steps WHERE document_id = :id AND role_type = 'staff_tu' LIMIT 1");
        $stmt->execute(['id' => $docId]);
        $note = $stmt->fetchColumn();
        if ($note !== null && $note !== false) {
            throw new RuntimeException('decision_note harus NULL saat Staff TU tidak mengisi catatan pemeriksa.');
        }

        $dosenDetail = (new \App\Models\DosenDashboard())->findDetailForUser('tanda_tangan', $docId, 4);
        if (!$dosenDetail || ($dosenDetail['check_note'] ?? null) !== '') {
            throw new RuntimeException('check_note pada DosenDashboard harus kosong saat tidak ada catatan pemeriksa.');
        }
    }

    public function testArchiveViewDeduplicatesMultiSignerDocuments(): void {
        $dups = $this->db->query("SELECT document_id, COUNT(*) AS cnt FROM v_buku_besar_arsip GROUP BY document_id HAVING COUNT(*) > 1")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($dups)) {
            throw new RuntimeException('Ditemukan baris duplikat di v_buku_besar_arsip: ' . json_encode($dups));
        }

        $subCode = 'TEST-ARCH-DUP-' . bin2hex(random_bytes(4));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Arsip Multi Penandatangan',
                'subject'                    => 'Surat Pengantar Magang',
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'signed',
            ],
            [],
            1,
            'storage/uploads/test_arch_dup.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        $insSig = $this->db->prepare("
            INSERT INTO signatures (document_id, user_id, signature_type, signature_hash, signed_at)
            VALUES (:doc_id, :uid, 'digital', :sh, NOW())
        ");
        $insSig->execute(['doc_id' => $docId, 'uid' => 3, 'sh' => str_repeat('b', 64)]);
        $insSig->execute(['doc_id' => $docId, 'uid' => 4, 'sh' => str_repeat('d', 64)]);

        $cntStmt = $this->db->prepare("SELECT COUNT(*) FROM v_buku_besar_arsip WHERE document_id = :doc_id");
        $cntStmt->execute(['doc_id' => $docId]);
        if ((int) $cntStmt->fetchColumn() !== 1) {
            throw new RuntimeException('Dokumen dengan 2 tanda tangan digital harus tampil tepat 1 baris di v_buku_besar_arsip.');
        }
    }
}
