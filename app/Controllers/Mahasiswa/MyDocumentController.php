<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Helpers\Session;
use App\Helpers\Flash;

class MyDocumentController extends Controller {
    private Document $documentModel;
    private DocumentType $documentTypeModel;
    private DocumentVersion $versionModel;

    public function __construct() {
        $this->documentModel = new Document();
        $this->documentTypeModel = new DocumentType();
        $this->versionModel = new DocumentVersion();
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
        $pdfUrl = asset('assets/docs/sample_template.pdf');

        $breadcrumbs = ['Dokumen Saya' => base_url('/my-documents/in-progress')];
        if ($document['status'] === 'revision_needed') {
            $breadcrumbs['Perlu Revisi'] = base_url('/my-documents/revision');
        } elseif ($document['status'] === 'signed') {
            $breadcrumbs['Selesai'] = base_url('/my-documents/completed');
        } else {
            $breadcrumbs['Dalam Proses'] = base_url('/my-documents/in-progress');
        }
        $breadcrumbs[$document['title']] = null;

        $this->render('mahasiswa.my-documents.detail', [
            'title'       => $document['title'],
            'doc'         => $document,
            'versions'    => $versions,
            'pdfUrl'      => $pdfUrl,
            'breadcrumbs' => $breadcrumbs,
        ], 'app');
    }

    /**
     * 6. Download Dokumen (/my-documents/{id}/download)
     */
    public function download(Request $request, Response $response, string $id): void {
        $userId = (int) Session::get('user_id', 1);
        $document = $this->documentModel->getDetailById((int) $id, $userId);

        if (!$document) {
            Flash::set('danger', 'Dokumen tidak ditemukan.');
            $this->redirect('/my-documents/in-progress');
            return;
        }

        $targetPath = BASE_PATH . '/public/assets/docs/sample_template.pdf';
        if (!empty($document['notes'])) {
            $notesData = json_decode((string) $document['notes'], true);
            if (is_array($notesData) && !empty($notesData['file_path'])) {
                $candidate = BASE_PATH . '/public/' . ltrim((string) $notesData['file_path'], '/');
                if (file_exists($candidate)) {
                    $targetPath = $candidate;
                }
            }
        }

        $rawTitle = (string) ($document['title'] ?? 'Dokumen');
        if (str_ends_with(strtolower($rawTitle), '.pdf')) {
            $rawTitle = substr($rawTitle, 0, -4);
        }
        $fileName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $rawTitle) . '.pdf';

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . filesize($targetPath));
        readfile($targetPath);
        exit;
    }

    /**
     * 7. Re-upload Berkas Revisi (POST /my-documents/{id}/reupload)
     */
    public function reupload(Request $request, Response $response, string $id): void {
        $userId = (int) Session::get('user_id');
        $document = $this->documentModel->getDetailById((int) $id, $userId);

        if (!$document || $document['status'] !== 'revision_needed') {
            Flash::set('danger', 'Dokumen tidak dapat direvisi.');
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

        $uploadDir = BASE_PATH . '/storage/documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $destName = 'doc_' . $document['id'] . '_rev_' . time() . '.pdf';
        $destPath = $uploadDir . $destName;

        move_uploaded_file($file['tmp_name'], $destPath);

        $success = $this->documentModel->submitRevision(
            (int) $id,
            $userId,
            'storage/documents/' . $destName,
            (int) $file['size'],
            $notes
        );

        if ($success) {
            Flash::set('success', 'Dokumen perbaikan berhasil dikirim ke verifikator TU.');
            $this->redirect('/my-documents/in-progress');
        } else {
            Flash::set('danger', 'Gagal memproses perbaikan dokumen.');
            $this->redirect('/my-documents/revision');
        }
    }
}
