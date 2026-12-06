<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\AcademicUnit;
use App\Models\User;
use App\Models\StaffSubmission;
use App\Models\Position;
use App\Helpers\Session;

class DocumentQueueController extends Controller {
    private Document $documentModel;
    private DocumentType $documentTypeModel;
    private DocumentVersion $documentVersionModel;
    private AcademicUnit $academicUnitModel;
    private User $userModel;
    private StaffSubmission $staffSubmissionModel;
    private Position $positionModel;

    public function __construct() {
        $this->documentModel = new Document();
        $this->documentTypeModel = new DocumentType();
        $this->documentVersionModel = new DocumentVersion();
        $this->academicUnitModel = new AcademicUnit();
        $this->userModel = new User();
        $this->staffSubmissionModel = new StaffSubmission();
        $this->positionModel = new Position();
    }

    /**
     * Konteks Staff TU yang sedang login: user, unit kerja, dan tipe unit.
     *
     * @return array{0: array<string,mixed>, 1: int, 2: string, 3: array<string,mixed>|null}
     */
    private function resolveStaffContext(): array {
        $userId = (int) Session::get('user_id');
        $user   = Session::get('user') ?? $this->userModel->find($userId) ?? [];
        $ctx    = $this->staffSubmissionModel->staffContext($userId);

        $unitId = (int) ($ctx['unit_id'] ?? ($user['academic_unit_id'] ?? 0));
        $academicUnit = $unitId > 0 ? $this->academicUnitModel->find($unitId) : null;
        if (!$academicUnit && $ctx !== null) {
            $academicUnit = [
                'id'   => $unitId,
                'name' => $ctx['unit_name'],
                'type' => $ctx['unit_type'],
            ];
        }
        $unitType = (string) ($academicUnit['type'] ?? ($ctx['unit_type'] ?? 'prodi'));

        return [$user, $unitId, $unitType, $academicUnit];
    }

    /**
     * Pemohon dokumen: mahasiswa, dosen atas nama, atau internal jurusan.
     *
     * @return array<string, mixed>
     */
    private function resolveSubmitter(array $doc): array {
        return $this->documentModel->resolveSubmitter($doc);
    }

    /**
     * Resolusi dan penyematan atribut document_type_name pada entitas dokumen.
     *
     * @return array<string, mixed>|null
     */
    private function attachDocumentTypeName(array &$doc): ?array {
        $documentType = $this->documentTypeModel->find((int) ($doc['document_type_id'] ?? 0));
        if ($documentType && !empty($documentType['name'])) {
            $doc['document_type_name'] = $documentType['name'];
        }
        return $documentType;
    }

    /**
     * Menolak akses lintas unit untuk Staff TU.
     */
    private function staffScopeDenied(int $documentId, array $user, bool $enforceQueueScope = false): bool {
        $role = (string) ($user['role'] ?? Session::get('role') ?? '');
        if ($role !== 'staff_tu') {
            return false;
        }

        $userId = (int) ($user['id'] ?? Session::get('user_id') ?? 0);
        return !$this->documentModel->staffCanAccessDocument($documentId, $userId, $enforceQueueScope);
    }

    /**
     * Memvalidasi hak akses pratinjau/unduhan dokumen untuk seluruh peran:
     * - staff_tu: sesuai lingkup unit akademik atau pembuat dokumen
     * - mahasiswa: hanya dokumen miliknya (created_by / applicant_user_id)
     * - dosen: dokumen yang diajukan olehnya atau menugaskannya pada tahapan persetujuan
     * - master_admin: diizinkan
     */
    private function documentAccessDenied(int $documentId, array $doc, array $user): bool {
        $userId = (int) ($user['id'] ?? Session::get('user_id') ?? 0);
        $role   = (string) ($user['role'] ?? Session::get('role') ?? '');
        if ($userId <= 0 || $role === '') {
            return true;
        }

        if ($role === 'staff_tu') {
            return $this->staffScopeDenied($documentId, $user);
        }

        if ($role === 'master_admin') {
            return false;
        }

        if ((int) ($doc['created_by'] ?? 0) === $userId || (int) ($doc['applicant_user_id'] ?? 0) === $userId) {
            return false;
        }

        if ($role === 'dosen') {
            return !$this->documentModel->userIsAssignedApprover($documentId, $userId);
        }

        return true;
    }

    /**
     * Mengambil data pengguna yang sedang login dari sesi dan basis data.
     *
     * @return array<string, mixed>
     */
    private function resolveCurrentUser(): array {
        $userId = (int) Session::get('user_id');
        if ($userId <= 0) {
            return [];
        }
        return $this->userModel->find($userId) ?? Session::get('user') ?? [];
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
        [$user, $unitId, $unitType, $academicUnit] = $this->resolveStaffContext();

        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('type') ? (int) $request->input('type') : null;

        // Ambil data antrean dan counts (kecualikan dokumen yang diajukan sendiri oleh staf)
        $documents = $this->documentModel->getStaffQueue($unitId, $unitType, $tab, $search, $typeId, (int) $user['id']);
        $counts = $this->documentModel->getStaffQueueCounts($unitId, $unitType, (int) $user['id']);
        $documentTypes = $this->documentTypeModel->getActiveTypesForStaffQueue($unitId, $unitType);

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
        [$user, $unitId, $unitType] = $this->resolveStaffContext();

        $tab = (string) $request->input('tab', 'needs_review');
        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('type') ? (int) $request->input('type') : null;

        $documents = $this->documentModel->getStaffQueue($unitId, $unitType, $tab, $search, $typeId, (int) $user['id']);
        $counts = $this->documentModel->getStaffQueueCounts($unitId, $unitType, (int) $user['id']);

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
        $user = Session::get('user') ?? $this->userModel->find((int) Session::get('user_id')) ?? [];

        if (!$doc || $this->staffScopeDenied($docId, $user, enforceQueueScope: true)) {
            $response->status(404)->json([
                'success' => false,
                'message' => 'Dokumen tidak ditemukan.',
            ]);
            return;
        }

        $steps = $this->documentModel->getVerificationSteps($docId);
        $signatures = $this->documentModel->getSignatures($docId);
        $documentType = $this->attachDocumentTypeName($doc);
        $submitter = $this->resolveSubmitter($doc);
        $submitterUnit = $submitter ? [
            'name' => $submitter['academic_unit_name'] ?? null,
            'code' => $submitter['academic_unit_code'] ?? null,
        ] : null;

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
        [$user, $unitId, $unitType, $academicUnit] = $this->resolveStaffContext();

        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc || $this->staffScopeDenied($docId, $user, enforceQueueScope: true)) {
            $this->flash('danger', 'Dokumen tidak ditemukan.');
            $this->redirect('/staff/queue');
            return;
        }

        $steps = $this->documentModel->getVerificationSteps($docId);
        $signatures = $this->documentModel->getSignatures($docId);
        $documentType = $this->attachDocumentTypeName($doc);

        $submitter = $this->resolveSubmitter($doc);

        // Ambil rute default berdasarkan document_type_id untuk keperluan reset di modal
        $defaultSteps = $this->documentModel->getDefaultApprovalSteps((int) ($doc['document_type_id'] ?? 2));

        // ADR-0013 §3: Staff TU Prodi & Staff TU Jurusan berbagi cakupan pilihan pejabat Jurusan induk yang sama
        $docUnitId = (int) ($doc['applicant_academic_unit_id'] ?? ($submitter['academic_unit_id'] ?? $unitId));
        $parentJurusanId = $this->documentModel->resolveParentJurusanId($unitId > 0 ? $unitId : $docUnitId);
        $positionsScopeUnitId = $parentJurusanId > 0 ? $parentJurusanId : $docUnitId;
        $lecturersList = $this->documentModel->getAvailableLecturers($positionsScopeUnitId);
        $positionsList = $this->positionModel->getPositionsForDocumentUnit($positionsScopeUnitId);

        // Tentukan tab asal untuk tombol kembali
        $docStatus = (string) ($doc['status'] ?? 'checking_staff');
        $backTab = match (true) {
            in_array($docStatus, ['in_verification', 'waiting_signature'], true) => 'in-progress',
            $docStatus === 'signed'                                          => 'completed',
            in_array($docStatus, ['rejected', 'revision_needed'], true)      => 'rejected',
            default                                                          => 'needs-review',
        };

        // Ambil riwayat versi berkas dokumen
        $versions = $this->documentVersionModel->getByDocumentId($docId);
        $hasTuRevision = false;
        foreach ($versions as $v) {
            if (
                in_array($v['uploader_role'] ?? '', ['staff_tu', 'admin', 'master_admin'], true)
                && empty($v['is_final'])
            ) {
                $hasTuRevision = true;
                break;
            }
        }

        $pdfUrl = base_url('/documents/preview/' . $docId);

        $isReview = $docStatus === 'checking_staff';
        $pageTitle = $isReview ? 'Periksa Dokumen' : 'Detail Dokumen';
        $isRevisionFromApprover = $this->documentModel->isRevisionFromApprover($docId, $docStatus);

        $this->render('staff.document-queue.detail', [
            'title'                  => $pageTitle,
            'breadcrumbs'            => [
                'Antrean Dokumen' => '/staff/queue/' . $backTab,
                $pageTitle        => null,
            ],
            'user'                   => $user,
            'academicUnit'           => $academicUnit,
            'unitType'               => $unitType,
            'document'               => $doc,
            'documentType'           => $documentType,
            'submitter'              => $submitter,
            'steps'                  => $steps,
            'defaultSteps'           => $defaultSteps,
            'signatures'             => $signatures,
            'lecturersList'          => $lecturersList,
            'positionsList'          => $positionsList,
            'backTab'                => $backTab,
            'pdfUrl'                 => $pdfUrl,
            'versions'               => $versions,
            'hasTuRevision'          => $hasTuRevision,
            'isRevisionFromApprover' => $isRevisionFromApprover,
        ], 'staff');
    }

    /**
     * Pratinjau Dokumen untuk Iframe (Stream PDF jika ada, Fallback view jika belum ada)
     */
    public function preview(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);
        if (!$doc) {
            $response->setStatusCode(404);
            echo "Dokumen tidak ditemukan.";
            return;
        }

        $user = $this->resolveCurrentUser();
        if ($this->documentAccessDenied($docId, $doc, $user)) {
            $response->setStatusCode(403);
            echo "Akses ditolak.";
            return;
        }

        // Periksa apakah berkas fisik PDF tersedia (mendukung ?v= untuk versi spesifik)
        $requestedVersion = (int) $request->input('v', 0);
        $rawPath = $doc['file_path'] ?? null;
        if ($requestedVersion > 0) {
            $verRow = $this->documentVersionModel->getByDocumentIdAndVersion($docId, $requestedVersion);
            if ($verRow && !empty($verRow['file_path'])) {
                $rawPath = $verRow['file_path'];
            }
        }
        $targetFilePath = resolve_stored_file_path($rawPath);

        if ($targetFilePath && str_ends_with(strtolower($targetFilePath), '.pdf')) {
            if (ob_get_level()) ob_end_clean();
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($targetFilePath) . '"');
            header('Content-Length: ' . filesize($targetFilePath));
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            readfile($targetFilePath);
            exit;
        }

        $response->setStatusCode(404);
        $this->render('errors.404', [], 'none');
    }

    /**
     * Download / Stream Document PDF
     */
    public function download(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);
        if (!$doc) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $user = $this->resolveCurrentUser();
        if ($this->documentAccessDenied($docId, $doc, $user)) {
            $response->setStatusCode(403);
            $this->render('errors.403', [], 'none');
            return;
        }

        $targetFilePath = resolve_stored_file_path($doc['file_path'] ?? null);

        if (!$targetFilePath) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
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

