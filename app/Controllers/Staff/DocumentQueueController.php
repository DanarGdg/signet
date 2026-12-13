<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Helpers\Session;
use App\Models\AcademicUnit;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\Position;
use App\Models\StaffSubmission;
use App\Models\User;
use Core\Controller;
use Core\Request;
use Core\Response;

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
     * - tanda_tangan_mandiri (ADR-0015): eksklusif pemilik (created_by), menolak Staff TU & Master Admin (403)
     * - draft: eksklusif Pembuat Dokumen (created_by), menolak seluruh peran lain termasuk Staff TU non-pembuat & Master Admin (403)
     * - staff_tu: menolak langsung_dosen yang belum dialihkan; sesuai lingkup unit akademik atau pembuat dokumen
     * - mahasiswa: hanya dokumen miliknya (created_by / applicant_user_id)
     * - dosen: dokumen miliknya, ditugaskan pada tahapan persetujuan, atau pernah dialihkan ke Staff TU (ADR-0014)
     * - master_admin: diizinkan selain tanda_tangan_mandiri dan draft non-pembuat
     */
    private function documentAccessDenied(int $documentId, array $doc, array $user): bool {
        $userId = (int) ($user['id'] ?? Session::get('user_id') ?? 0);
        $role   = (string) ($user['role'] ?? Session::get('role') ?? '');
        if ($userId <= 0 || $role === '') {
            return true;
        }

        $routeType = (string) ($doc['route_type'] ?? '');

        // ADR-0015: Dokumen Tanda Tangan Mandiri bersifat privat eksklusif pemilik (menolak Staff TU & Master Admin)
        if ($routeType === 'tanda_tangan_mandiri') {
            return (int) ($doc['created_by'] ?? 0) !== $userId;
        }

        // Dokumen berstatus draft bersifat privat eksklusif bagi Pembuat Dokumen sebelum dikirim
        if ((string) ($doc['status'] ?? '') === 'draft') {
            return (int) ($doc['created_by'] ?? 0) !== $userId;
        }

        if ($role === 'staff_tu') {
            if ($routeType === 'langsung_dosen') {
                return true;
            }
            return $this->staffScopeDenied($documentId, $user);
        }

        if ($role === 'master_admin') {
            return false;
        }

        if ((int) ($doc['created_by'] ?? 0) === $userId || (int) ($doc['applicant_user_id'] ?? 0) === $userId) {
            return false;
        }

        if ($role === 'dosen') {
            if ($this->documentModel->userIsAssignedApprover($documentId, $userId)) {
                return false;
            }
            return !$this->documentModel->userForwardedDocumentToStaff($documentId, $userId);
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
     * Resolusi parameter filter/paginasi dan pengambilan data antrean untuk renderQueue() serta apiQueue().
     *
     * @return array<string, mixed>
     */
    private function fetchStaffQueuePayload(string $tab, Request $request, int $unitId, string $unitType, int $excludeId): array {
        $normalizedTab = Document::normalizeStaffQueueTab($tab);
        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('type') ? (int) $request->input('type') : null;
        $sort = ((string) $request->input('sort', 'newest')) === 'oldest' ? 'oldest' : 'newest';
        $perPage = max(1, min(50, (int) $request->input('per_page', 15)));
        $requestedPage = max(1, (int) $request->input('page', 1));

        $total = $this->documentModel->countStaffQueue($unitId, $unitType, $normalizedTab, $search, $typeId, $excludeId);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($requestedPage, $totalPages);
        $offset = ($page - 1) * $perPage;

        $documents = $this->documentModel->getStaffQueue($unitId, $unitType, $normalizedTab, $search, $typeId, $excludeId, $perPage, $offset, $sort);
        $counts = $this->documentModel->getStaffQueueCounts($unitId, $unitType, $excludeId);

        return [
            'tab'        => $normalizedTab,
            'search'     => $search,
            'typeId'     => $typeId,
            'sort'       => $sort,
            'page'       => $page,
            'perPage'    => $perPage,
            'total'      => $total,
            'totalPages' => $totalPages,
            'documents'  => $documents,
            'counts'     => $counts,
        ];
    }

    /**
     * Render antrean dokumen berdasarkan tab aktif
     */
    private function renderQueue(string $tab, Request $request): void {
        [$user, $unitId, $unitType, $academicUnit] = $this->resolveStaffContext();
        $excludeId = (int) ($user['id'] ?? 0);
        $q = $this->fetchStaffQueuePayload($tab, $request, $unitId, $unitType, $excludeId);
        $documentTypes = $this->documentTypeModel->getActiveTypesForStaffQueue($unitId, $unitType);

        $this->render('staff.document-queue.index', [
            'title'         => 'Antrean Dokumen',
            'user'          => $user,
            'academicUnit'  => $academicUnit,
            'unitType'      => $unitType,
            'tab'           => $q['tab'],
            'documents'     => $q['documents'],
            'counts'        => $q['counts'],
            'documentTypes' => $documentTypes,
            'search'        => $q['search'],
            'typeId'        => $q['typeId'],
            'sort'          => $q['sort'],
            'page'          => $q['page'],
            'perPage'       => $q['perPage'],
            'total'         => $q['total'],
            'totalPages'    => $q['totalPages'],
        ], 'staff');
    }

    /**
     * API JSON: Get queue items with search, filter, and counts
     */
    public function apiQueue(Request $request, Response $response): void {
        [$user, $unitId, $unitType] = $this->resolveStaffContext();
        $q = $this->fetchStaffQueuePayload((string) $request->input('tab', 'needs_review'), $request, $unitId, $unitType, (int) ($user['id'] ?? 0));

        $response->json([
            'success'     => true,
            'data'        => $q['documents'],
            'counts'      => $q['counts'],
            'total'       => $q['total'],
            'page'        => $q['page'],
            'per_page'    => $q['perPage'],
            'total_pages' => $q['totalPages'],
            'tab'         => $q['tab'],
            'sort'        => $q['sort'],
        ]);
    }

    /**
     * API JSON: Get single document detail including verification steps
     */
    public function apiDetail(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);
        $user = Session::get('user') ?? $this->userModel->find((int) Session::get('user_id')) ?? [];

        if (!$doc) {
            $response->status(404)->json([
                'success' => false,
                'message' => 'Dokumen tidak ditemukan.',
            ]);
            return;
        }

        $actorId = (int) ($user['id'] ?? Session::get('user_id') ?? 0);
        $isDraftNonCreator = ((string) ($doc['status'] ?? '') === 'draft')
            && ((int) ($doc['created_by'] ?? 0) !== $actorId);
        if ($isDraftNonCreator || $this->staffScopeDenied($docId, $user, enforceQueueScope: true)) {
            $response->status(403)->json([
                'success' => false,
                'message' => 'Akses ditolak. Dokumen berada di luar lingkup antrean unit Anda.',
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

        if (!$doc) {
            $this->flash('danger', 'Dokumen tidak ditemukan.');
            $this->redirect('/staff/queue');
            return;
        }

        $actorId = (int) ($user['id'] ?? Session::get('user_id') ?? 0);
        $isDraftNonCreator = ((string) ($doc['status'] ?? '') === 'draft')
            && ((int) ($doc['created_by'] ?? 0) !== $actorId);
        if ($isDraftNonCreator || $this->staffScopeDenied($docId, $user, enforceQueueScope: true)) {
            $response->setStatusCode(403);
            $this->render('errors.403', [], 'none');
            return;
        }

        $steps = $this->documentModel->getVerificationSteps($docId);
        $signatures = $this->documentModel->getSignatures($docId);
        $documentType = $this->attachDocumentTypeName($doc);

        $submitter = $this->resolveSubmitter($doc);

        // Ambil rute default berdasarkan document_type_id untuk keperluan reset di modal
        $docTypeIdForDefault = (int) ($doc['document_type_id'] ?? 0);
        $defaultSteps = $docTypeIdForDefault > 0
            ? $this->documentModel->getDefaultApprovalSteps($docTypeIdForDefault)
            : [];

        // ADR-0013 §3: Staff TU Prodi & Staff TU Jurusan berbagi cakupan pilihan pejabat Jurusan induk (fail-closed)
        $positionsScopeUnitId = $this->documentModel->resolveOfficialScopeJurusanId($doc, $unitId, $submitter);
        $lecturersList = $positionsScopeUnitId > 0 ? $this->documentModel->getAvailableLecturers($positionsScopeUnitId) : [];
        $positionsList = $positionsScopeUnitId > 0 ? $this->positionModel->getPositionsForDocumentUnit($positionsScopeUnitId) : [];

        // Tentukan tab asal untuk tombol kembali
        $docStatus = (string) ($doc['status'] ?? 'checking_staff');
        $backTab = match (true) {
            in_array($docStatus, ['in_verification', 'waiting_signature'], true) => 'in-progress',
            $docStatus === 'signed'                                          => 'completed',
            $docStatus === 'rejected'                                        => 'rejected',
            default                                                          => 'needs-review',
        };

        // Ambil riwayat versi berkas dokumen
        $versions = $this->documentVersionModel->getByDocumentId($docId);
        $isPartiallySigned = $this->documentVersionModel->isPartiallySignedForDocument($doc, $versions);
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
        $pdfSignatureMarkers = [];
        $hiddenPdfSignatureMarkers = [];
        $hasScannedPdfFile = false;
        $docAbsPath = resolve_stored_file_path($doc['file_path'] ?? null);
        if ($docAbsPath !== null && is_file($docAbsPath)) {
            $stepMarkers = array_values(array_filter(array_map(
                static fn (array $s): string => trim((string) ($s['signature_marker'] ?? '')),
                $steps
            )));
            $scan = \App\Helpers\PdfSigner::discoverSignatureMarkers($docAbsPath, $stepMarkers);
            if (($scan['status'] ?? '') === 'success') {
                $hasScannedPdfFile = true;
                $pdfSignatureMarkers = $scan['markers'] ?? [];
                $hiddenPdfSignatureMarkers = $scan['hidden_markers'] ?? [];
            }
        }

        $isReview = ($docStatus === 'checking_staff');
        $pageTitle = $isReview ? 'Periksa Dokumen' : 'Detail Dokumen';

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
            'pdfSignatureMarkers'       => $pdfSignatureMarkers,
            'hiddenPdfSignatureMarkers' => $hiddenPdfSignatureMarkers,
            'hasScannedPdfFile'         => $hasScannedPdfFile,
            'backTab'                => $backTab,
            'pdfUrl'                 => $pdfUrl,
            'versions'               => $versions,
            'isPartiallySigned'      => $isPartiallySigned,
            'hasTuRevision'          => $hasTuRevision,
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
            if (ob_get_level()) {
                ob_end_clean();
            }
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

        $requestedVersion = (int) $request->input('v', 0);
        $rawPath = $doc['file_path'] ?? null;
        if ($requestedVersion > 0) {
            $verRow = $this->documentVersionModel->getByDocumentIdAndVersion($docId, $requestedVersion);
            if (!$verRow || empty($verRow['file_path'])) {
                $response->setStatusCode(404);
                $this->render('errors.404', [], 'none');
                return;
            }
            $rawPath = $verRow['file_path'];
        }

        $targetFilePath = resolve_stored_file_path($rawPath);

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
