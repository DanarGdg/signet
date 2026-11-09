<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentType;
use App\Models\Submission;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Helpers\FileUpload;

/**
 * SubmissionController — Menangani pengajuan dokumen baru oleh mahasiswa.
 *
 * Routes:
 *   GET  /submissions/create  → create()
 *   POST /submissions/store   → store()
 *   GET  /submissions/{id}/success → success()
 */
class SubmissionController extends Controller {
    private DocumentType $docTypeModel;
    private Submission   $submissionModel;

    public function __construct() {
        $this->docTypeModel    = new DocumentType();
        $this->submissionModel = new Submission();
    }

    // =========================================================================
    // GET /submissions/create — Tampilkan formulir pengajuan
    // =========================================================================
    public function create(Request $request, Response $response): void {
        $user   = Session::get('user') ?? [];
        $userId = (int) Session::get('user_id');

        // Ambil data untuk form
        $documentTypes     = $this->docTypeModel->getActiveTypes();
        $selectedTypeParam = $request->input('type');
        $selectedTypeId    = null;
        $selectedType      = null;
        $routeSteps        = [];
        $assignedStaff     = null;

        if ($selectedTypeParam === 'lainnya') {
            $selectedTypeId = 'lainnya';
            $selectedType = [
                'id'                 => 'lainnya',
                'name'               => 'Lainnya',
                'category'           => 'langsung_dosen',
                'academic_unit_name' => 'Teknik Informatika',
            ];
            $routeSteps = [
                ['label' => 'Diajukan',     'sub' => 'Anda',                       'type' => 'done',    'badge' => null],
                ['label' => 'Dosen Tujuan', 'sub' => 'Menunggu pemilihan dosen',   'type' => 'current', 'badge' => 'Tanda Tangan'],
                ['label' => 'Selesai',      'sub' => 'Dokumen dapat diunduh',      'type' => 'end',     'badge' => null],
            ];
        } elseif (!empty($selectedTypeParam) && is_numeric($selectedTypeParam)) {
            $selectedTypeId = (int) $selectedTypeParam;
            $selectedType   = $this->docTypeModel->getTypeWithRoute($selectedTypeId);
            if ($selectedType) {
                $routeSteps    = $this->buildRouteSteps($selectedType);
                $assignedStaff = $this->docTypeModel->getStaffByUnit((int)($user['academic_unit_id'] ?? 1));
            }
        }

        // Daftar dosen untuk dropdown "Lainnya" / langsung_dosen
        $allSigners = $this->docTypeModel->getAllSigners();

        $this->render('mahasiswa.submissions.create', [
            'title'          => 'Ajukan Dokumen',
            'documentTypes'  => $documentTypes,
            'selectedTypeId' => $selectedTypeId,
            'selectedType'   => $selectedType,
            'routeSteps'     => $routeSteps,
            'allSigners'     => $allSigners,
            'assignedStaff'  => $assignedStaff,
            'user'           => $user,
            'errors'         => Session::get('form_errors', []),
            'oldInput'       => Session::get('old_input', []),
        ], 'app');

        // Hapus flash setelah dirender
        Session::remove('form_errors');
        Session::remove('old_input');
    }

    // =========================================================================
    // POST /submissions/store — Simpan pengajuan
    // =========================================================================
    public function store(Request $request, Response $response): void {
        $user   = Session::get('user') ?? [];
        $userId = (int) Session::get('user_id');

        // --- 1. Ambil input ---
        $body           = $request->getBody();
        $rawTypeId      = $body['document_type_id'] ?? '';
        $isLainnya      = ($rawTypeId === 'lainnya');
        $title          = trim($body['title'] ?? '');
        $notes          = trim($body['notes'] ?? '');
        $targetSignerId = !empty($body['target_signer_id']) ? (int) $body['target_signer_id'] : null;
        $declaration    = !empty($body['declaration']);

        if ($isLainnya) {
            $directTypes    = array_filter($this->docTypeModel->getActiveTypes(), fn($t) => ($t['category'] ?? '') === 'langsung_dosen');
            $firstDirect    = !empty($directTypes) ? reset($directTypes) : null;
            $documentTypeId = $firstDirect ? (int)$firstDirect['id'] : 4;
        } else {
            $documentTypeId = (int) $rawTypeId;
        }

        // --- 2. Validasi input ---
        $errors = [];

        if (!$documentTypeId && !$isLainnya) {
            $errors['document_type_id'] = 'Jenis dokumen wajib dipilih.';
        }
        if ($isLainnya && !$targetSignerId) {
            $errors['target_signer_id'] = 'Dosen tujuan wajib dipilih.';
        }
        if (empty($title)) {
            $errors['title'] = 'Perihal pengajuan wajib diisi.';
        } elseif (strlen($title) > 255) {
            $errors['title'] = 'Perihal maksimal 255 karakter.';
        }
        if (!$declaration) {
            $errors['declaration'] = 'Anda harus menyatakan kebenaran isi dokumen.';
        }

        // --- 3. Validasi file upload ---
        $uploadResult = ['success' => false, 'error' => 'Berkas PDF wajib diunggah.'];
        if (!empty($_FILES['document']['tmp_name'])) {
            $uploadResult = FileUpload::handlePdfUpload($_FILES['document']);
        }
        if (!$uploadResult['success']) {
            $errors['document'] = $uploadResult['error'];
        }

        // --- 4. Jika ada error, kembali ke form ---
        if (!empty($errors)) {
            Session::set('form_errors', $errors);
            Session::set('old_input', array_merge($body, ['document_type_id' => $rawTypeId]));
            $this->redirect('/submissions/create' . ($rawTypeId ? "?type={$rawTypeId}" : ''));
            return;
        }

        // --- 5. Tentukan routing logic berdasarkan kategori jenis dokumen ---
        $unitId          = (int) ($user['academic_unit_id'] ?? 1);
        $assignedStaff   = null;
        $assignedStaffId = null;
        $status          = 'submitted';
        $currentStep     = 1;

        if ($isLainnya) {
            $routeType = 'langsung_dosen';
        } else {
            $docType   = $this->docTypeModel->getTypeWithRoute($documentTypeId);
            $routeType = $docType['category'] ?? 'pejabat';
        }

        if ($routeType === 'pejabat') {
            // Jalur pejabat: dikirim ke Staff TU unit mahasiswa
            $assignedStaff   = $this->docTypeModel->getStaffByUnit($unitId);
            $assignedStaffId = $assignedStaff ? (int)$assignedStaff['id'] : null;
            $status          = 'submitted';
            $currentStep     = 1;
        } elseif ($routeType === 'langsung_dosen') {
            // Jalur langsung ke dosen
            if (!$targetSignerId) {
                $signersInUnit  = $this->docTypeModel->getAllSigners();
                $targetSignerId = !empty($signersInUnit) ? (int)$signersInUnit[0]['id'] : null;
            }
            $status      = 'submitted';
            $currentStep = 1;
        } elseif ($routeType === 'tanda_tangan_mandiri') {
            $status      = 'signed';
            $currentStep = 1;
        }

        // --- 6. Simpan ke database ---
        $documentId = $this->submissionModel->createSubmission(
            [
                'title'             => $title,
                'document_type_id'  => $documentTypeId,
                'submitted_by'      => $userId,
                'assigned_staff_id' => $assignedStaffId,
                'target_signer_id'  => $targetSignerId,
                'route_type'        => $routeType,
                'status'            => $status,
                'current_step'      => $currentStep,
                'notes'             => $notes ?: null,
            ],
            $uploadResult['path'],
            $uploadResult['size']
        );

        if (!$documentId) {
            Flash::set('error', 'Terjadi kesalahan saat menyimpan pengajuan. Silakan coba lagi.');
            $this->redirect('/submissions/create');
            return;
        }

        \App\Helpers\AuditLog::log('document.submitted', "Mengajukan dokumen: '{$title}'", $documentId, $userId);

        // --- 7. Redirect ke halaman sukses ---
        $this->redirect("/submissions/{$documentId}/success");
    }

    // =========================================================================
    // GET /submissions/{id}/success — Halaman sukses setelah pengajuan
    // =========================================================================
    public function success(Request $request, Response $response, string $id): void {
        $documentId = (int) $id;
        $userId     = (int) Session::get('user_id');

        if (!$documentId) {
            $this->redirect('/submissions/create');
            return;
        }

        $document = $this->submissionModel->getSubmittedDocument($documentId);

        // Pastikan dokumen milik user yang login
        if (!$document || (int)$document['submitted_by'] !== $userId) {
            $this->redirect('/my-documents/in-progress');
            return;
        }

        $this->render('mahasiswa.submissions.success', [
            'title'    => 'Dokumen Berhasil Diajukan',
            'document' => $document,
        ], 'app');
    }

    // =========================================================================
    // Helper: Build route steps untuk panel "Alur dokumen" di sidebar
    // =========================================================================
    private function buildRouteSteps(array $docType): array {
        $category = $docType['category'] ?? 'pejabat';

        return match($category) {
            'pejabat' => [
                ['label' => 'Diajukan',     'sub' => 'Anda',              'type' => 'done',    'badge' => null],
                ['label' => 'Diperiksa TU', 'sub' => 'Admin Prodi',       'type' => 'current', 'badge' => 'Periksa'],
                ['label' => 'Kaprodi',      'sub' => $docType['academic_unit_name'] ?? '', 'type' => 'pending', 'badge' => 'Tanda Tangan'],
                ['label' => 'Kajur',        'sub' => 'Jurusan TIK',       'type' => 'pending', 'badge' => 'Tanda Tangan'],
                ['label' => 'Selesai',      'sub' => 'Dokumen dapat diunduh', 'type' => 'end', 'badge' => null],
            ],
            'langsung_dosen' => [
                ['label' => 'Diajukan',     'sub' => 'Anda',              'type' => 'done',    'badge' => null],
                ['label' => 'Dosen Tujuan', 'sub' => '—',                 'type' => 'current', 'badge' => 'Tanda Tangan'],
                ['label' => 'Selesai',      'sub' => 'Dokumen dapat diunduh', 'type' => 'end', 'badge' => null],
            ],
            default => [
                ['label' => 'Diajukan', 'sub' => 'Anda', 'type' => 'done', 'badge' => null],
                ['label' => 'Selesai',  'sub' => 'Dokumen dapat diunduh', 'type' => 'end', 'badge' => null],
            ],
        };
    }
}

