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

    /**
     * 1. Halaman Dalam Proses (/my-documents/in-progress)
     */
    public function inProgress(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $status = (string) $request->input('status', 'all');
        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('type') ? (int) $request->input('type') : null;

        $documents = $this->documentModel->getInProgress($userId, $status, $search, $typeId);
        $counts = $this->documentModel->getStatusCounts($userId);
        $documentTypes = $this->documentTypeModel->getActiveTypes();

        $this->render('mahasiswa.my-documents.in-progress', [
            'title'         => 'Dokumen Saya — Dalam Proses',
            'documents'     => $documents,
            'counts'        => $counts,
            'documentTypes' => $documentTypes,
            'currentStatus' => $status,
            'currentSearch' => $search,
            'currentType'   => $typeId,
        ], 'app');
    }

    /**
     * 2. Halaman Perlu Revisi (/my-documents/revision)
     */
    public function revision(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $filter = (string) $request->input('filter', 'all');
        $search = trim((string) $request->input('search', ''));

        $documents = $this->documentModel->getRevisions($userId, $filter, $search);
        $counts = $this->documentModel->getRevisionCounts($userId);

        $this->render('mahasiswa.my-documents.revision', [
            'title'         => 'Perlu Revisi',
            'documents'     => $documents,
            'counts'        => $counts,
            'currentFilter' => $filter,
            'currentSearch' => $search,
        ], 'app');
    }

    /**
     * 3. Halaman Selesai (/my-documents/completed)
     */
    public function completed(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $category = (string) $request->input('category', 'semua');
        $search = trim((string) $request->input('search', ''));
        $period = (string) $request->input('period', 'all');
        $typeId = $request->input('type') ? (int) $request->input('type') : null;

        $documents = $this->documentModel->getCompleted($userId, $category, $search, $period, $typeId);
        $documentTypes = $this->documentTypeModel->getActiveTypes();

        $this->render('mahasiswa.my-documents.completed', [
            'title'           => 'Dokumen Saya — Selesai',
            'documents'       => $documents,
            'documentTypes'   => $documentTypes,
            'currentCategory' => $category,
            'currentSearch'   => $search,
            'currentPeriod'   => $period,
            'currentType'     => $typeId,
        ], 'app');
    }

    /**
     * 4. Halaman Ditandatangani Sendiri (/my-documents/self-signed)
     */
    public function selfSigned(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $period = (string) $request->input('period', 'all');
        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('type') ? (int) $request->input('type') : null;

        $documents = $this->documentModel->getSelfSigned($userId, $period, $search);
        $documentTypes = $this->documentTypeModel->getActiveTypes();

        $this->render('mahasiswa.my-documents.self-signed', [
            'title'         => 'Dokumen Saya — Ditandatangani Sendiri',
            'documents'     => $documents,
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
        }

        // Ambil visual stepper tahapan persetujuan
        $steps = $this->documentModel->getApprovalSteps(
            (int) $id,
            (int) ($document['current_step'] ?? 1),
            (string) ($document['raw_status'] ?? $document['status'])
        );

        $rawStatus = (string) ($document['raw_status'] ?? $document['status']);
        $breadcrumbs = ['Dokumen Saya' => '/my-documents/in-progress'];
        if ($rawStatus === 'revision_needed' || $document['status'] === 'rejected') {
            $breadcrumbs['Perlu Revisi'] = '/my-documents/revision';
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

        \App\Helpers\AuditLog::log('document.downloaded', "Mengunduh berkas dokumen: '{$document['title']}'", (int)$id, $userId);

        readfile($targetFilePath);
        exit;
    }

    /**
     * 7. Re-upload Berkas Revisi (POST /my-documents/{id}/reupload)
     */
    public function reupload(Request $request, Response $response, string $id): void {
        $userId = (int) Session::get('user_id');
        $document = $this->documentModel->getDetailById((int) $id, $userId)
            ?? $this->submissionModel->findDocumentForRevision((int) $id, $userId);

        $docStatus = $document['raw_status'] ?? $document['status'] ?? '';
        $isApproverRevision = ($document['revision_origin'] ?? '') === 'revision_from_approver'
            || $this->documentModel->isRevisionFromApprover((int) $id, (string) $docStatus);

        if (!$document || $docStatus !== 'revision_needed') {
            Flash::set('danger', 'Dokumen tidak dapat direvisi atau bukan milik Anda.');
            $this->redirect('/my-documents/revision');
            return;
        }

        if ($isApproverRevision) {
            Flash::set('danger', 'Revisi sedang ditinjau atau diperbaiki oleh Staff TU. Anda tidak dapat mengunggah ulang saat ini.');
            $this->redirect('/my-documents/revision');
            return;
        }

        $file = $_FILES['revised_file'] ?? null;
        $notes = trim((string) $request->input('notes', ''));

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            Flash::set('danger', 'Wajib memilih berkas PDF perbaikan.');
            $this->redirect('/my-documents/revision');
            return;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf' || $file['size'] > 10 * 1024 * 1024) {
            Flash::set('danger', 'Format berkas harus PDF dengan ukuran maksimal 10MB.');
            $this->redirect('/my-documents/revision');
            return;
        }

        $uploadDir = BASE_PATH . '/storage/uploads/documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $destName = 'doc_' . $document['id'] . '_rev_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $destPath = $uploadDir . $destName;
        $relPath  = 'storage/uploads/documents/' . $destName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            Flash::set('danger', 'Gagal menyimpan berkas unggahan perbaikan.');
            $this->redirect('/my-documents/revision');
            return;
        }

        try {
            $success = DocumentWorkflow::submitRevision(
                (int) $id,
                $userId,
                $relPath,
                (int) $file['size'],
                $notes ?: null
            );
        } catch (\Throwable $e) {
            error_log('[MyDocumentController::reupload] Error: ' . $e->getMessage());
            Flash::set('danger', 'Gagal memproses perbaikan: ' . $e->getMessage());
            $this->redirect('/my-documents/revision');
            return;
        }

        if ($success) {
            Flash::set('success', 'Dokumen perbaikan berhasil dikirim ke verifikator TU.');
            $this->redirect('/my-documents/in-progress');
        } else {
            Flash::set('danger', 'Gagal memproses perbaikan dokumen.');
            $this->redirect('/my-documents/revision');
        }
    }
}
