<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\AcademicUnit;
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
        $academicUnitId = (int) (Session::get('academic_unit_id') ?? ($user['academic_unit_id'] ?? 0));

        // Ambil data jenis dokumen aktif yang benar-benar boleh diajukan Prodi mahasiswa
        $documentTypes     = $academicUnitId > 0 ? $this->docTypeModel->getActiveTypesForStudent($academicUnitId) : [];
        $selectedTypeParam = $request->input('type');
        $selectedTypeId    = null;
        $selectedType      = null;
        $routeSteps        = [];
        $assignedStaff     = null;

        $academicUnitModel = new AcademicUnit();
        $studentUnit       = $academicUnitId > 0 ? $academicUnitModel->find($academicUnitId) : null;
        $studentUnitName   = $studentUnit['name'] ?? 'Institusi';

        if ($selectedTypeParam === 'lainnya') {
            $selectedTypeId = 'lainnya';
            $selectedType = [
                'id'                 => 'lainnya',
                'name'               => 'Lainnya',
                'category'           => 'langsung_dosen',
                'academic_unit_name' => $studentUnitName,
            ];
            $routeSteps = $this->submissionModel->getDefaultRouteStepsForDisplay(0, $selectedType);
            $assignedStaff = null;
        } elseif (!empty($selectedTypeParam) && is_numeric($selectedTypeParam)) {
            $selectedTypeId = (int) $selectedTypeParam;
            $selectedType   = $academicUnitId > 0
                ? $this->docTypeModel->findActiveTypeForStudent($selectedTypeId, $academicUnitId)
                : null;
            if ($selectedType) {
                $routeSteps    = $this->submissionModel->getDefaultRouteStepsForDisplay($selectedTypeId, $selectedType);
                $staffUnitId   = $this->resolveStaffReviewUnitId($selectedType, $academicUnitId);
                $assignedStaff = $this->docTypeModel->getStaffByUnit($staffUnitId);
            } else {
                $selectedTypeId = null;
            }
        }

        $allSigners = $academicUnitId > 0
            ? $this->docTypeModel->getSignersByUnit($academicUnitId)
            : [];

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
        $academicUnitId = (int) (Session::get('academic_unit_id') ?? ($user['academic_unit_id'] ?? 0));

        // --- 1. Ambil input ---
        $body           = $request->getBody();
        $rawTypeId      = trim((string) ($body['document_type_id'] ?? ''));
        $isLainnya      = ($rawTypeId === 'lainnya');
        $title          = trim((string) ($body['title'] ?? ''));
        $notes          = trim((string) ($body['notes'] ?? ''));
        $targetSignerId = !empty($body['target_signer_id']) ? (int) $body['target_signer_id'] : null;
        $declaration    = !empty($body['declaration']);

        // --- 2. Muat dan otorisasi jenis dokumen SEBELUM berkas/workflow dibuat ---
        $errors         = [];
        $docType        = null;
        $documentTypeId = 0;

        if ($academicUnitId <= 0) {
            $errors['document_type_id'] = 'Program studi akun Anda belum terhubung. Hubungi administrator.';
        } elseif ($isLainnya) {
            $docType = $this->docTypeModel->findActiveFallbackDosenType();
            if ($docType === null) {
                $errors['document_type_id'] = 'Jenis sistem "Lainnya" belum tersedia. Hubungi administrator.';
            } else {
                $documentTypeId = (int) $docType['id'];
            }
        } elseif ($rawTypeId === '' || !ctype_digit($rawTypeId)) {
            $errors['document_type_id'] = 'Jenis dokumen wajib dipilih.';
        } else {
            $documentTypeId = (int) $rawTypeId;
            $docType = $this->docTypeModel->findActiveTypeForStudent($documentTypeId, $academicUnitId);
            if ($docType === null) {
                $errors['document_type_id'] = 'Jenis dokumen tidak tersedia untuk program studi Anda.';
            }
        }

        $reviewScope = $docType !== null ? (string) ($docType['review_scope'] ?? 'prodi') : null;
        $isDirectToDosen = $reviewScope === 'dosen';

        if ($docType !== null && $isDirectToDosen) {
            if (!$targetSignerId) {
                $errors['target_signer_id'] = 'Dosen tujuan wajib dipilih.';
            } else {
                $allowedSigners = $academicUnitId > 0
                    ? $this->docTypeModel->getSignersByUnit($academicUnitId)
                    : [];
                $allowedSignerIds = array_map(
                    static fn (array $signer): int => (int) ($signer['id'] ?? 0),
                    $allowedSigners
                );
                if (!in_array($targetSignerId, $allowedSignerIds, true)) {
                    $errors['target_signer_id'] = 'Pilih dosen tujuan yang masih aktif.';
                }
            }
        }

        if ($title === '') {
            $errors['title'] = 'Perihal pengajuan wajib diisi.';
        } elseif (mb_strlen($title) > 255) {
            $errors['title'] = 'Perihal maksimal 255 karakter.';
        }
        if (!$declaration) {
            $errors['declaration'] = 'Anda harus menyatakan kebenaran isi dokumen.';
        }

        // Kembalikan sebelum menyentuh berkas bila jenis dokumen/dosen tidak sah.
        if (!empty($errors)) {
            $this->returnWithSubmissionErrors($errors, $body, $rawTypeId);
            return;
        }

        // --- 3. Validasi file upload ---
        $uploadResult = ['success' => false, 'error' => 'Berkas PDF wajib diunggah.'];
        if (!empty($_FILES['document']['tmp_name'])) {
            $uploadResult = FileUpload::handlePdfUpload($_FILES['document']);
        }
        if (!$uploadResult['success']) {
            $errors['document'] = $uploadResult['error'];
            $this->returnWithSubmissionErrors($errors, $body, $rawTypeId);
            return;
        }

        // --- 4. Tentukan routing berdasarkan review_scope yang tersimpan ---
        $legacyCategory = (string) ($docType['category'] ?? 'pejabat');

        if ($isDirectToDosen) {
            // Dosen Langsung: tidak ada langkah Staff TU dan tidak ada notifikasi Staff TU.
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
        } elseif ($legacyCategory === 'tanda_tangan_mandiri') {
            $routeType  = 'tanda_tangan_mandiri';
            $status     = 'draft';
            $routeSteps = [];
        } else {
            // pemeriksaan awal Prodi atau Jurusan tetap dimulai dari antrean Staff TU
            $routeType  = 'pejabat';
            $status     = 'checking_staff';
            $routeSteps = $this->submissionModel->getDefaultApprovalRoutes($documentTypeId);
        }

        // --- 5. Simpan via DocumentWorkflow State Machine Terpusat ---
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

        // --- 6. Redirect ke halaman daftar dokumen dengan flash success ---
        Flash::set('submission_success', (string) $documentId);
        $this->redirect('/my-documents/in-progress');
    }

    /**
     * Simpan error validasi dan kembalikan mahasiswa ke formulir.
     * Hanya tipe yang dikenal ('lainnya' atau ID numerik) yang dipakai pada URL.
     *
     * @param array<string, string> $errors
     * @param array<string, mixed>  $body
     */
    private function returnWithSubmissionErrors(array $errors, array $body, string $rawTypeId): void {
        Session::set('form_errors', $errors);
        Session::set('old_input', array_merge($body, ['document_type_id' => $rawTypeId]));

        $query = '';
        if ($rawTypeId === 'lainnya') {
            $query = '?type=lainnya';
        } elseif ($rawTypeId !== '' && ctype_digit($rawTypeId)) {
            $query = '?type=' . $rawTypeId;
        }

        $this->redirect('/submissions/create' . $query);
    }

    /**
     * Resolusi unit akademik untuk penugasan Staff TU pemeriksa dokumen mahasiswa.
     * Bila lingkup pemeriksaan adalah tingkat jurusan, prioritaskan ID jurusan jenis dokumen
     * atau resolusikan jurusan induk dari program studi mahasiswa.
     *
     * @param array<string, mixed> $selectedType
     */
    private function resolveStaffReviewUnitId(array $selectedType, int $academicUnitId): int {
        $reviewScope = $selectedType['review_scope'] ?? 'prodi';

        if ($reviewScope === 'jurusan') {
            if (!empty($selectedType['academic_unit_id'])) {
                return (int) $selectedType['academic_unit_id'];
            }
            $parentJurusanId = $this->docTypeModel->resolveParentJurusanId($academicUnitId);
            return $parentJurusanId ?? $academicUnitId;
        }

        return $academicUnitId;
    }
}