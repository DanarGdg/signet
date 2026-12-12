<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\Submission;
use App\Services\DocumentWorkflow;
use App\Helpers\Session;
use App\Helpers\Flash;

class MyDocumentController extends Controller {
    private Document $documentModel;
    private DocumentType $documentTypeModel;
    private DocumentVersion $versionModel;
    private Submission $submissionModel;

    public function __construct() {
        $this->documentModel = new Document();
        $this->documentTypeModel = new DocumentType();
        $this->versionModel = new DocumentVersion();
        $this->submissionModel = new Submission();
    }

    private const PER_PAGE = 10;

    private function resolveStudentAcademicUnitId(): int {
        $raw = Session::get('academic_unit_id');
        if ($raw === null || $raw === '') {
            $user = Session::get('user') ?? [];
            $raw = $user['academic_unit_id'] ?? 0;
        }
        return max(0, (int) $raw);
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     pagination: array{page: int, per_page: int, total: int, total_pages: int, start: int, end: int}
     * }
     */
    private function paginateItems(array $items, int $page, int $perPage = self::PER_PAGE): array {
        $total = count($items);
        $perPage = max(1, $perPage);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;
        $sliced = array_slice($items, $offset, $perPage);
        $shown = count($sliced);

        return [
            'items'      => $sliced,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $totalPages,
                'start'       => $shown > 0 ? ($offset + 1) : 0,
                'end'         => $shown > 0 ? ($offset + $shown) : 0,
            ],
        ];
    }

    /**
     * 1. Halaman Dalam Proses (/my-documents/in-progress)
     */
    public function inProgress(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $academicUnitId = $this->resolveStudentAcademicUnitId();
        $status = (string) $request->input('status', 'all');
        if ($status === 'submitted') {
            $status = 'checking_staff';
        }
        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('type') ? (int) $request->input('type') : null;
        $page   = max(1, (int) $request->input('page', 1));

        $allDocuments = $this->documentModel->getInProgress($userId, $status, $search, $typeId);
        $paged = $this->paginateItems($allDocuments, $page);
        $counts = $this->documentModel->getStatusCounts($userId);
        $documentTypes = $academicUnitId > 0
            ? $this->documentTypeModel->getActiveTypesForStudent($academicUnitId)
            : [];

        $this->render('mahasiswa.my-documents.in-progress', [
            'title'         => 'Dokumen Saya — Dalam Proses',
            'documents'     => $paged['items'],
            'pagination'    => $paged['pagination'],
            'counts'        => $counts,
            'documentTypes' => $documentTypes,
            'currentStatus' => $status,
            'currentSearch' => $search,
            'currentType'   => $typeId,
        ], 'app');
    }

    /**
     * 2. Halaman Ditolak (/my-documents/rejected, alias /my-documents/revision)
     */
    public function rejected(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $filter = (string) $request->input('filter', 'all');
        $search = trim((string) $request->input('search', ''));
        $page   = max(1, (int) $request->input('page', 1));

        $allDocuments = $this->documentModel->getRevisions($userId, $filter, $search);
        $paged = $this->paginateItems($allDocuments, $page);
        $counts = $this->documentModel->getRevisionCounts($userId);

        $this->render('mahasiswa.my-documents.revision', [
            'title'         => 'Dokumen Saya — Ditolak',
            'documents'     => $paged['items'],
            'pagination'    => $paged['pagination'],
            'counts'        => $counts,
            'currentFilter' => $filter,
            'currentSearch' => $search,
        ], 'app');
    }

    public function revision(Request $request, Response $response): void {
        $this->rejected($request, $response);
    }

    /**
     * 3. Halaman Selesai (/my-documents/completed)
     */
    public function completed(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $academicUnitId = $this->resolveStudentAcademicUnitId();
        $category = (string) $request->input('category', 'semua');
        $search = trim((string) $request->input('search', ''));
        $period = (string) $request->input('period', 'all');
        $typeId = $request->input('type') ? (int) $request->input('type') : null;
        $page   = max(1, (int) $request->input('page', 1));

        $allDocuments = $this->documentModel->getCompleted($userId, $category, $search, $period, $typeId);
        $totalAllCompleted = ($category === 'semua' && $search === '' && $period === 'all' && $typeId === null)
            ? count($allDocuments)
            : count($this->documentModel->getCompleted($userId, 'semua', null, 'all', null));
        $paged = $this->paginateItems($allDocuments, $page);
        $documentTypes = $academicUnitId > 0
            ? $this->documentTypeModel->getActiveTypesForStudent($academicUnitId)
            : [];

        $this->render('mahasiswa.my-documents.completed', [
            'title'             => 'Dokumen Saya — Selesai',
            'documents'         => $paged['items'],
            'pagination'        => $paged['pagination'],
            'totalAllCount'     => $totalAllCompleted,
            'documentTypes'     => $documentTypes,
            'currentCategory'   => $category,
            'currentSearch'     => $search,
            'currentPeriod'     => $period,
            'currentType'       => $typeId,
        ], 'app');
    }

    /**
     * 4. Halaman Ditandatangani Sendiri (/my-documents/self-signed)
     */
    public function selfSigned(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $academicUnitId = $this->resolveStudentAcademicUnitId();
        $period = (string) $request->input('period', 'all');
        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('type') ? (int) $request->input('type') : null;
        $page   = max(1, (int) $request->input('page', 1));

        $allDocuments = $this->documentModel->getSelfSigned($userId, $period, $search, $typeId);
        $totalAllSelfSigned = ($period === 'all' && $search === '' && $typeId === null)
            ? count($allDocuments)
            : count($this->documentModel->getSelfSigned($userId, 'all', null, null));
        $paged = $this->paginateItems($allDocuments, $page);
        $documentTypes = $academicUnitId > 0
            ? $this->documentTypeModel->getActiveTypesForStudent($academicUnitId, true)
            : [];

        $this->render('mahasiswa.my-documents.self-signed', [
            'title'         => 'Dokumen Saya — Ditandatangani Sendiri',
            'documents'     => $paged['items'],
            'pagination'    => $paged['pagination'],
            'totalAllCount' => $totalAllSelfSigned,
            'documentTypes' => $documentTypes,
            'currentPeriod' => $period,
            'currentSearch' => $search,
            'currentType'   => $typeId,
        ], 'app');
    }

    /**
     * 5. Halaman Detail Dokumen (/my-documents/{id})
     */
    public function detail(Request $request, Response $response, string $id): void {
        $userId = (int) Session::get('user_id');
        $document = $this->documentModel->getDetailById((int) $id, $userId);

        if (!$document) {
            Flash::set('danger', 'Dokumen tidak ditemukan atau Anda tidak memiliki akses.');
            $this->redirect('/my-documents/in-progress');
            return;
        }

        $versions = $this->versionModel->getByDocumentId((int) $id);
        $isPartiallySigned = $this->versionModel->isPartiallySignedForDocument($document, $versions);

        // Identifikasi versi mahasiswa dan versi admin / staf TU
        $adminVersion = null;
        $studentVersion = null;
        $studentUserId = (int) ($document['applicant_user_id'] ?? $document['created_by'] ?? $userId);

        foreach ($versions as $v) {
            $isTuRevision = in_array($v['uploader_role'] ?? '', ['staff_tu', 'admin', 'master_admin'], true)
                && empty($v['is_final']);

            if ($isTuRevision) {
                if ($adminVersion === null || $v['version_number'] > $adminVersion['version_number']) {
                    $adminVersion = $v;
                }
            } elseif ((int) ($v['uploaded_by'] ?? 0) === $studentUserId) {
                if ($studentVersion === null || $v['version_number'] > $studentVersion['version_number']) {
                    $studentVersion = $v;
                }
            }
        }

        $hasAdminRevision = ($adminVersion !== null);

        // Tentukan versi aktif yang sedang dilihat
        $selectedVerNum = $request->input('v') ? (int) $request->input('v') : null;
        $activeVersion = null;
        if ($selectedVerNum !== null) {
            foreach ($versions as $v) {
                if ((int)$v['version_number'] === $selectedVerNum) {
                    $activeVersion = $v;
                    break;
                }
            }
        }

        if ($activeVersion) {
            $document['file_path'] = $activeVersion['file_path'];
            $document['file_size'] = $activeVersion['file_size'];
            $document['version_number'] = $activeVersion['version_number'];
            $pdfUrl = base_url('/my-documents/' . $document['id'] . '/download?inline=1&version=' . $activeVersion['version_number']);
            $downloadUrl = base_url('/my-documents/' . $document['id'] . '/download?version=' . $activeVersion['version_number']);
        } else {
            if (!$isPartiallySigned && !empty($versions)) {
                $activeVersion = $versions[0];
                if (empty($document['file_path'])) {
                    $document['file_path'] = $activeVersion['file_path'];
                    $document['file_size'] = $activeVersion['file_size'];
                }
                $document['version_number'] = $activeVersion['version_number'];
            }
            $pdfUrl = base_url('/my-documents/' . $document['id'] . '/download?inline=1');
            $downloadUrl = base_url('/my-documents/' . $document['id'] . '/download');
        }

        // Ambil visual stepper tahapan persetujuan
        $steps = $this->documentModel->getApprovalSteps(
            (int) $id,
            (int) ($document['current_step'] ?? 1),
            (string) ($document['raw_status'] ?? $document['status'])
        );

        $rawStatus = (string) ($document['raw_status'] ?? $document['status']);
        $breadcrumbs = ['Dokumen Saya' => '/my-documents/in-progress'];
        if (($document['route_type'] ?? '') === 'tanda_tangan_mandiri') {
            $breadcrumbs['Ditandatangani Sendiri'] = '/my-documents/self-signed';
        } elseif ($rawStatus === 'rejected' || $document['status'] === 'rejected') {
            $breadcrumbs['Ditolak'] = '/my-documents/rejected';
        } elseif ($rawStatus === 'signed' || $document['status'] === 'completed') {
            $breadcrumbs['Selesai'] = '/my-documents/completed';
        } else {
            $breadcrumbs['Dalam Proses'] = '/my-documents/in-progress';
        }
        $breadcrumbs[$document['title']] = null;

        $this->render('mahasiswa.my-documents.detail', [
            'title'             => $document['title'],
            'doc'               => $document,
            'steps'             => $steps,
            'versions'          => $versions,
            'activeVersion'     => $activeVersion,
            'isPartiallySigned' => $isPartiallySigned,
            'adminVersion'      => $adminVersion,
            'studentVersion'    => $studentVersion,
            'hasAdminRevision'  => $hasAdminRevision,
            'pdfUrl'            => $pdfUrl,
            'downloadUrl'       => $downloadUrl,
            'breadcrumbs'       => $breadcrumbs,
        ], 'app');
    }

    /**
     * 6. Download Dokumen (/my-documents/{id}/download)
     */
    public function download(Request $request, Response $response, string $id): void {
        $userId = (int) Session::get('user_id');
        $document = $this->documentModel->getDetailById((int) $id, $userId);

        if (!$document) {
            Flash::set('danger', 'Dokumen tidak ditemukan.');
            $this->redirect('/my-documents/in-progress');
            return;
        }

        // Ambil versi tertentu jika diminta, atau berkas aktif dokumen terkini
        $versionParam = $request->input('version');
        if (!empty($versionParam) && is_numeric($versionParam) && (int) $versionParam > 0) {
            $targetVersion = $this->versionModel->getByDocumentIdAndVersion((int) $id, (int) $versionParam);
            if (!$targetVersion || empty($targetVersion['file_path'])) {
                $response->setStatusCode(404);
                $this->render('errors.404', [], 'none');
                return;
            }
            $targetFilePath = resolve_stored_file_path($targetVersion['file_path']);
        } else {
            $targetFilePath = resolve_stored_file_path($document['file_path'] ?? null);
            if ($targetFilePath === null) {
                $latestVersion = $this->versionModel->getLatestByDocumentId((int) $id);
                $targetFilePath = resolve_stored_file_path($latestVersion['file_path'] ?? null);
            }
        }

        if (!$targetFilePath) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $safeTitle = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $document['title']);
        $fileName = (!str_ends_with(strtolower($safeTitle), '.pdf')) ? $safeTitle . '.pdf' : $safeTitle;
        $fileSize = (int) filesize($targetFilePath);

        $isInline = (string)$request->input('inline') === '1';
        $disposition = $isInline ? 'inline' : 'attachment';

        // Bersihkan output buffer sebelum streaming binary file
        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $fileName . '"');
        header('Content-Length: ' . $fileSize);
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');

        if (!$isInline) {
            \App\Helpers\AuditLog::log('document.downloaded', "Mengunduh berkas dokumen: '{$document['title']}'", (int)$id, $userId);
        }

        readfile($targetFilePath);
        exit;
    }
}
