<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\AcademicUnit;
use App\Models\User;
use App\Helpers\Session;

class DocumentQueueController extends Controller {
    private Document $documentModel;
    private DocumentType $documentTypeModel;
    private AcademicUnit $academicUnitModel;
    private User $userModel;

    public function __construct() {
        $this->documentModel = new Document();
        $this->documentTypeModel = new DocumentType();
        $this->academicUnitModel = new AcademicUnit();
        $this->userModel = new User();
    }

    /**
     * Default index: redirect atau tampilkan tab needs_review
     */
    public function index(Request $request, Response $response): void {
        $this->renderQueue('needs_review', $request);
    }

    public function needsReview(Request $request, Response $response): void {
        $this->renderQueue('needs_review', $request);
    }

    public function inProgress(Request $request, Response $response): void {
        $this->renderQueue('in_progress', $request);
    }

    public function completed(Request $request, Response $response): void {
        $this->renderQueue('completed', $request);
    }

    public function rejected(Request $request, Response $response): void {
        $this->renderQueue('rejected', $request);
    }

    /**
     * Render antrean dokumen berdasarkan tab aktif
     */
    private function renderQueue(string $tab, Request $request): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $unitId = (int) ($user['academic_unit_id'] ?? 1);
        $academicUnit = $this->academicUnitModel->find($unitId);
        $unitType = (string) ($academicUnit['type'] ?? 'prodi'); // 'prodi' atau 'jurusan'

        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('type') ? (int) $request->input('type') : null;

        // Ambil data antrean dan counts
        $documents = $this->documentModel->getStaffQueue($unitId, $unitType, $tab, $search, $typeId);
        $counts = $this->documentModel->getStaffQueueCounts($unitId, $unitType);
        $documentTypes = $this->documentTypeModel->getActiveTypes();

        $this->render('staff.document-queue.index', [
            'title'         => 'Antrean Dokumen',
            'user'          => $user,
            'academicUnit'  => $academicUnit,
            'unitType'      => $unitType,
            'tab'           => $tab,
            'documents'     => $documents,
            'counts'        => $counts,
            'documentTypes' => $documentTypes,
            'search'        => $search,
            'typeId'        => $typeId,
        ], 'staff');
    }

    /**
     * API JSON: Get queue items with search, filter, and counts
     */
    public function apiQueue(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $unitId = (int) ($user['academic_unit_id'] ?? 1);
        $academicUnit = $this->academicUnitModel->find($unitId);
        $unitType = (string) ($academicUnit['type'] ?? 'prodi');

        $tab = (string) $request->input('tab', 'needs_review');
        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('type') ? (int) $request->input('type') : null;

        $documents = $this->documentModel->getStaffQueue($unitId, $unitType, $tab, $search, $typeId);
        $counts = $this->documentModel->getStaffQueueCounts($unitId, $unitType);

        $response->json([
            'success' => true,
            'data'    => $documents,
            'counts'  => $counts,
            'total'   => count($documents),
        ]);
    }

    /**
     * API JSON: Get single document detail including verification steps
     */
    public function apiDetail(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc) {
            $response->status(404)->json([
                'success' => false,
                'message' => 'Dokumen tidak ditemukan.',
            ]);
            return;
        }

        $steps = $this->documentModel->getVerificationSteps($docId);
        $signatures = $this->documentModel->getSignatures($docId);
        $documentType = $this->documentTypeModel->find((int) ($doc['document_type_id'] ?? 0));
        $studentId = (int) ($doc['student_id'] ?? ($doc['submitted_by'] ?? 0));
        $pdo = \Core\Database::getInstance()->getConnection();
        $submitterStmt = $pdo->prepare("
            SELECT s.*, s.name, u.email, au.name AS academic_unit_name, au.code AS academic_unit_code
            FROM students s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE s.id = :sid
            LIMIT 1
        ");
        $submitterStmt->execute(['sid' => $studentId]);
        $submitter = $submitterStmt->fetch() ?: null;
        $submitterUnit = $submitter ? ['id' => $submitter['academic_unit_id'], 'name' => $submitter['academic_unit_name'] ?? 'Teknik Informatika'] : null;

        $response->json([
            'success' => true,
            'data'    => [
                'document'      => $doc,
                'document_type' => $documentType,
                'submitter'     => $submitter,
                'academic_unit' => $submitterUnit,
                'steps'         => $steps,
                'signatures'    => $signatures,
            ],
        ]);
    }

    /**
     * Halaman Detail / Pemeriksaan Dokumen (Figma Frame #230:812)
     */
    public function detail(Request $request, Response $response, string $id): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $unitId = (int) ($user['academic_unit_id'] ?? 1);
        $academicUnit = $this->academicUnitModel->find($unitId);
        $unitType = (string) ($academicUnit['type'] ?? 'prodi');

        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc) {
            $this->flash('error', 'Dokumen tidak ditemukan.');
            $this->redirect('/staff/queue');
            return;
        }

        $steps = $this->documentModel->getVerificationSteps($docId);
        $signatures = $this->documentModel->getSignatures($docId);
        $documentType = $this->documentTypeModel->find((int) ($doc['document_type_id'] ?? 0));
        
        $studentId = (int) ($doc['student_id'] ?? ($doc['submitted_by'] ?? 0));
        $pdo = \Core\Database::getInstance()->getConnection();
        $submitterStmt = $pdo->prepare("
            SELECT s.*, s.name, s.class_name AS class, u.email, au.name AS academic_unit_name, au.code AS academic_unit_code
            FROM students s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE s.id = :sid
            LIMIT 1
        ");
        $submitterStmt->execute(['sid' => $studentId]);
        $submitter = $submitterStmt->fetch() ?: null;

        // Ambil rute default berdasarkan document_type_id untuk keperluan reset di modal
        $defaultRouteStmt = $pdo->prepare("
            SELECT ar.step_order, ar.role_label, ar.action_type, 'pending' AS status,
                   ar.assigned_lecturer_id AS verifier_id,
                   l.name AS verifier_name, l.position AS verifier_position, au.name AS verifier_unit
            FROM approval_routes ar
            LEFT JOIN lecturers l ON ar.assigned_lecturer_id = l.id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            WHERE ar.document_type_id = :type_id AND ar.role_type != 'staff_tu'
            ORDER BY ar.step_order ASC
        ");
        $defaultRouteStmt->execute(['type_id' => (int) ($doc['document_type_id'] ?? 2)]);
        $defaultSteps = $defaultRouteStmt->fetchAll() ?: [];

        // Jika tahapan verifikasi belum diisi, ambil default dari approval_routes
        if (empty($steps)) {
            $steps = $defaultSteps;
        }

        // Ambil daftar verifikator / dosen yang tersedia untuk modal ubah alur
        $lecturersStmt = $pdo->query("
            SELECT l.id, l.name, l.position, au.name AS academic_unit_name
            FROM lecturers l
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            ORDER BY l.id ASC
        ");
        $lecturersList = $lecturersStmt->fetchAll();

        // Tentukan tab asal untuk tombol kembali
        $backTab = 'needs-review';
        $docStatus = (string) ($doc['status'] ?? 'submitted');
        if (in_array($docStatus, ['in_progress', 'verified_by_staff', 'signed_by_kaprodi', 'in_verification', 'waiting_signature'])) {
            $backTab = 'in-progress';
        } elseif (in_array($docStatus, ['completed', 'signed'])) {
            $backTab = 'completed';
        } elseif (in_array($docStatus, ['rejected', 'revision_needed'])) {
            $backTab = 'rejected';
        }

        $pdfUrl = base_url('/documents/preview/' . $docId);

        $isReview = in_array($docStatus, ['submitted', 'checking_staff']);
        $pageTitle = $isReview ? 'Periksa Dokumen' : 'Detail Dokumen';

        $this->render('staff.document-queue.detail', [
            'title'         => $pageTitle,
            'breadcrumbs'   => [
                'Antrean Dokumen' => base_url('/staff/queue/' . $backTab),
                $pageTitle        => null,
            ],
            'user'          => $user,
            'academicUnit'  => $academicUnit,
            'unitType'      => $unitType,
            'document'      => $doc,
            'documentType'  => $documentType,
            'submitter'     => $submitter,
            'steps'         => $steps,
            'defaultSteps'  => $defaultSteps,
            'signatures'    => $signatures,
            'lecturersList' => $lecturersList,
            'backTab'       => $backTab,
            'pdfUrl'        => $pdfUrl,
        ], 'staff');
    }

    /**
     * Pratinjau Dokumen untuk Iframe (Stream PDF jika ada, Fallback view jika belum ada)
     */
    public function preview(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc) {
            http_response_code(404);
            echo "Dokumen tidak ditemukan.";
            exit;
        }

        // Periksa apakah berkas fisik PDF tersedia
        $targetFilePath = null;
        if (!empty($doc['file_path'])) {
            $relPath = ltrim($doc['file_path'], '/\\');
            $candidate1 = BASE_PATH . '/' . $relPath;
            $candidate2 = BASE_PATH . '/public/' . $relPath;
            if (file_exists($candidate1) && is_readable($candidate1)) {
                $targetFilePath = $candidate1;
            } elseif (file_exists($candidate2) && is_readable($candidate2)) {
                $targetFilePath = $candidate2;
            }
        }

        if ($targetFilePath && file_exists($targetFilePath) && str_ends_with(strtolower($targetFilePath), '.pdf')) {
            if (ob_get_level()) ob_end_clean();
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($targetFilePath) . '"');
            header('Content-Length: ' . filesize($targetFilePath));
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            readfile($targetFilePath);
            exit;
        }

        // Fallback: Render tampilan surat resmi PNJ yang responsif di dalam iframe
        $studentId = (int) ($doc['student_id'] ?? ($doc['submitted_by'] ?? 0));
        $pdo = \Core\Database::getInstance()->getConnection();
        $submitterStmt = $pdo->prepare("
            SELECT s.*, au.name AS academic_unit_name
            FROM students s
            LEFT JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE s.id = :sid LIMIT 1
        ");
        $submitterStmt->execute(['sid' => $studentId]);
        $submitter = $submitterStmt->fetch() ?: [];

        include BASE_PATH . '/app/Views/documents/fallback-preview.php';
        exit;
    }

    /**
     * Download / Stream Document PDF
     */
    public function download(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc) {
            $this->flash('error', 'Dokumen tidak ditemukan.');
            $this->redirect('/staff/queue');
            return;
        }

        $targetFilePath = null;
        if (!empty($doc['file_path'])) {
            $relPath = ltrim($doc['file_path'], '/\\');
            $candidate1 = BASE_PATH . '/' . $relPath;
            $candidate2 = BASE_PATH . '/public/' . $relPath;
            if (file_exists($candidate1) && is_readable($candidate1)) {
                $targetFilePath = $candidate1;
            } elseif (file_exists($candidate2) && is_readable($candidate2)) {
                $targetFilePath = $candidate2;
            }
        }

        // Fallback aman jika berkas fisik belum ada
        if (!$targetFilePath || !file_exists($targetFilePath)) {
            $targetFilePath = BASE_PATH . '/public/assets/docs/sample_template.pdf';
        }

        $safeTitle = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', (string) ($doc['title'] ?? 'Dokumen'));
        $fileName = (!str_ends_with(strtolower($safeTitle), '.pdf')) ? $safeTitle . '.pdf' : $safeTitle;
        $fileSize = (int) filesize($targetFilePath);

        $isInline = (string) $request->input('inline') === '1';
        $disposition = $isInline ? 'inline' : 'attachment';

        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $fileName . '"');
        header('Content-Length: ' . $fileSize);
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');

        readfile($targetFilePath);
        exit;
    }
}

