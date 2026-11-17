<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentType;
use App\Models\Submission;
use App\Services\DocumentWorkflow;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Helpers\FileUpload;

/**
 * SubmissionController - Menangani pengajuan dokumen baru oleh mahasiswa.
 *
 * Routes:
 *   GET  /submissions/create  → create()
 *   POST /submissions/store   → store()
 */
class SubmissionController extends Controller {
    private DocumentType $docTypeModel;
    private Submission   $submissionModel;

    public function __construct() {
        $this->docTypeModel    = new DocumentType();
        $this->submissionModel = new Submission();
    }

    // =========================================================================
    // GET /submissions/create - Tampilkan formulir pengajuan
    // =========================================================================
    public function create(Request $request, Response $response): void {
        $user           = Session::get('user') ?? [];
        $userId         = (int) Session::get('user_id');
        $academicUnitId = (int) (Session::get('academic_unit_id') ?? ($user['academic_unit_id'] ?? 2));

        // Ambil data jenis dokumen aktif untuk prodi mahasiswa
        $documentTypes     = $this->docTypeModel->getActiveTypes($academicUnitId);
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
            $routeSteps = $this->submissionModel->getDefaultRouteStepsForDisplay(0, $selectedType);
            $assignedStaff = null;
        } elseif (!empty($selectedTypeParam) && is_numeric($selectedTypeParam)) {
            $selectedTypeId = (int) $selectedTypeParam;
            $selectedType   = $this->docTypeModel->getTypeWithRoute($selectedTypeId);
            if ($selectedType) {
                $routeSteps    = $this->submissionModel->getDefaultRouteStepsForDisplay($selectedTypeId, $selectedType);
                $assignedStaff = $this->docTypeModel->getStaffByUnit((int)($selectedType['academic_unit_id'] ?? $academicUnitId));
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
    // POST /submissions/store - Simpan pengajuan
    // =========================================================================
    public function store(Request $request, Response $response): void {
        $user           = Session::get('user') ?? [];
        $userId         = (int) Session::get('user_id');
        $academicUnitId = (int) (Session::get('academic_unit_id') ?? ($user['academic_unit_id'] ?? 2));

        // --- 1. Ambil input ---
        $body           = $request->getBody();
        $rawTypeId      = $body['document_type_id'] ?? '';
        $isLainnya      = ($rawTypeId === 'lainnya');
        $title          = trim($body['title'] ?? '');
        $notes          = trim($body['notes'] ?? '');
        $targetSignerId = !empty($body['target_signer_id']) ? (int) $body['target_signer_id'] : null;
        $declaration    = !empty($body['declaration']);

        if ($isLainnya) {
            $directTypes    = array_filter($this->docTypeModel->getActiveTypes($academicUnitId), fn($t) => ($t['category'] ?? '') === 'langsung_dosen');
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
        if (($isLainnya || (isset($docType['category']) && $docType['category'] === 'langsung_dosen')) && !$targetSignerId) {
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

        // --- 5. Tentukan routing logic & approval steps berdasarkan kategori ---
        if ($isLainnya) {
            $routeType  = 'langsung_dosen';
            $status     = 'waiting_signature';
            $routeSteps = [
                [
                    'step_order'       => 1,
                    'approver_user_id' => $targetSignerId,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Dosen Tujuan',
                    'action_type'      => 'sign',
                ]
            ];
        } else {
            $docType   = $this->docTypeModel->getTypeWithRoute($documentTypeId);
            $routeType = $docType['category'] ?? 'pejabat';

            if ($routeType === 'langsung_dosen') {
                $status     = 'waiting_signature';
                $routeSteps = [
                    [
                        'step_order'       => 1,
                        'approver_user_id' => $targetSignerId,
                        'role_type'        => 'penandatangan',
                        'role_label'       => 'Dosen Tujuan',
                        'action_type'      => 'sign',
                    ]
                ];
            } elseif ($routeType === 'tanda_tangan_mandiri') {
                $status     = 'draft';
                $routeSteps = [];
            } else {
                $status     = 'checking_staff';
                $routeSteps = $this->submissionModel->getDefaultApprovalRoutes($documentTypeId);
            }
        }

        // --- 6. Simpan via DocumentWorkflow State Machine Terpusat ---
        $documentData = [
            'title'                      => $title,
            'subject'                    => $title,
            'document_type_id'           => $documentTypeId,
            'created_by'                 => $userId,
            'applicant_type'             => 'mahasiswa',
            'applicant_user_id'          => $userId,
            'applicant_academic_unit_id' => $academicUnitId,
            'route_type'                 => $routeType,
            'status'                     => $status,
            'current_step'               => 1,
            'notes'                      => $notes ?: null,
            'ip_address'                 => $request->getIp() ?? '127.0.0.1',
        ];

        try {
            $documentId = DocumentWorkflow::createSubmission(
                $documentData,
                $routeSteps,
                $userId,
                $uploadResult['path'],
                (int) $uploadResult['size']
            );
        } catch (\Throwable $e) {
            error_log('[SubmissionController::store] Error: ' . $e->getMessage());
            Flash::set('danger', 'Terjadi kesalahan saat menyimpan pengajuan: ' . $e->getMessage());
            $this->redirect('/submissions/create');
            return;
        }

        // --- 7. Redirect ke halaman daftar dokumen dengan flash success ---
        Flash::set('submission_success', (string) $documentId);
        $this->redirect('/my-documents/in-progress');
    }
}