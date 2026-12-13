<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use App\Helpers\FileUpload;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Helpers\SubmissionIdempotency;
use App\Models\DocumentType;
use App\Models\Submission;
use App\Services\DocumentWorkflow;
use App\Services\StudentProposedFlowService;
use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * SubmissionController - Menangani pengajuan dokumen baru oleh mahasiswa.
 *
 * Routes:
 *   GET  /submissions/create  → create()
 *   POST /submissions/store   → store()
 */
class SubmissionController extends Controller {
    private DocumentType               $docTypeModel;
    private Submission                 $submissionModel;
    private StudentProposedFlowService $proposedFlowService;

    public function __construct() {
        $this->docTypeModel        = new DocumentType();
        $this->submissionModel     = new Submission();
        $this->proposedFlowService = new StudentProposedFlowService();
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
        $systemPlaceholders = [];
        $activeTemplateId  = null;
        $proposedFlowOptions = ['structural_positions' => [], 'lecturers' => []];

        if ($academicUnitId <= 0) {
            $selectedTypeParam = null;
        }

        if ($selectedTypeParam === 'lainnya') {
            $selectedTypeId = 'lainnya';
            $studentUnitName = $this->docTypeModel->getAcademicUnitName($academicUnitId)
                ?? (string) ($user['academic_unit_name'] ?? 'Unit Akademik Anda');
            $lainnyaDocType = $this->docTypeModel->findActiveLainnyaType();
            $selectedType = [
                'id'                 => 'lainnya',
                'code'               => $lainnyaDocType['code'] ?? DocumentType::CODE_LAINNYA,
                'name'               => 'Lainnya',
                'category'           => $lainnyaDocType['category'] ?? DocumentType::CATEGORY_PEJABAT,
                'review_scope'       => $lainnyaDocType['review_scope'] ?? DocumentType::REVIEW_SCOPE_PRODI,
                'academic_unit_name' => $studentUnitName,
            ];
            $assignedStaff = $academicUnitId > 0
                ? $this->docTypeModel->getStaffByUnit($academicUnitId, 'Admin Prodi')
                : null;
            $proposedFlowOptions = $academicUnitId > 0
                ? $this->proposedFlowService->getRecipientOptions($academicUnitId)
                : ['structural_positions' => [], 'lecturers' => []];
            $routeSteps = $this->submissionModel->getDefaultRouteStepsForDisplay(0, $selectedType, $academicUnitId, $assignedStaff);
            $systemPlaceholders = [];
        } elseif (!empty($selectedTypeParam) && is_numeric($selectedTypeParam)) {
            $selectedTypeId = (int) $selectedTypeParam;
            $selectedType   = $academicUnitId > 0
                ? $this->docTypeModel->findActiveTypeForStudent($selectedTypeId, $academicUnitId)
                : null;
            if ($selectedType) {
                $systemPlaceholders = $this->docTypeModel->resolveRequiredMarkers($selectedType, $academicUnitId);
                $activeTemplateId   = $this->docTypeModel->findActiveTemplateId($selectedTypeId, $academicUnitId);
                $reviewScope = (string) ($selectedType['review_scope'] ?? 'prodi');
                $staffCategory = match ($reviewScope) {
                    'jurusan' => 'Admin Jurusan',
                    'none', 'dosen' => null,
                    default => 'Admin Prodi',
                };
                if ($reviewScope === 'jurusan') {
                    $typeUnitId = !empty($selectedType['academic_unit_id']) ? (int) $selectedType['academic_unit_id'] : 0;
                    $staffUnitId = $typeUnitId > 0
                        ? $typeUnitId
                        : ($this->docTypeModel->resolveParentJurusanId($academicUnitId) ?? $academicUnitId);
                } else {
                    $staffUnitId = $academicUnitId;
                }
                $assignedStaff = $staffCategory === null
                    ? null
                    : $this->docTypeModel->getStaffByUnit($staffUnitId, $staffCategory);
                $routeSteps = $this->submissionModel->getDefaultRouteStepsForDisplay($selectedTypeId, $selectedType, $academicUnitId, $assignedStaff);
            } else {
                $selectedTypeId = null;
            }
        }

        $allSigners = $academicUnitId > 0
            ? $this->docTypeModel->getSignersByUnit($academicUnitId)
            : [];

        $submissionToken = SubmissionIdempotency::issue('mahasiswa');

        $oldInput = Session::get('old_input', []);
        $initialProposedFlow = [];
        if ($selectedTypeId === 'lainnya') {
            foreach ($this->parseProposedFlowInput($oldInput['proposed_flow'] ?? null) as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                $entryType = strtolower(trim((string) ($entry['type'] ?? '')));
                if ($entryType === 'structural' && !empty($entry['position_id'])) {
                    $initialProposedFlow[] = ['type' => 'structural', 'position_id' => (int) $entry['position_id']];
                } elseif ($entryType === 'dosen' && !empty($entry['user_id'])) {
                    $initialProposedFlow[] = ['type' => 'dosen', 'user_id' => (int) $entry['user_id']];
                } else {
                    $initialProposedFlow[] = ['type' => ''];
                }
            }
            if ($initialProposedFlow === []) {
                $initialProposedFlow = [['type' => '']];
            }
        }

        $formErrors = Session::get('form_errors', []);
        if ($academicUnitId <= 0 && empty($formErrors['general']) && empty($formErrors['document_type_id'])) {
            $formErrors['general'] = 'Program studi akun Anda belum terhubung. Hubungi Master Admin.';
        }

        $this->render('mahasiswa.submissions.create', [
            'title'          => 'Ajukan Dokumen',
            'documentTypes'  => $documentTypes,
            'selectedTypeId' => $selectedTypeId,
            'selectedType'   => $selectedType,
            'routeSteps'     => $routeSteps,
            'systemPlaceholders' => $systemPlaceholders,
            'activeTemplateId'   => $activeTemplateId,
            'allSigners'     => $allSigners,
            'assignedStaff'  => $assignedStaff,
            'proposedFlowOptions' => $proposedFlowOptions,
            'initialProposedFlow' => $initialProposedFlow,
            'submissionToken' => $submissionToken,
            'user'           => $user,
            'errors'         => $formErrors,
            'oldInput'       => $oldInput,
        ], 'app');

        // Hapus flash setelah dirender
        Session::remove('form_errors');
        Session::remove('old_input');
    }

    public function validateUpload(Request $request, Response $response): void {
        $academicUnitId = (int) (Session::get('academic_unit_id') ?? (Session::get('user')['academic_unit_id'] ?? 0));
        if ($academicUnitId <= 0) {
            $this->json(['success' => false, 'error' => 'Program studi akun Anda belum terhubung. Hubungi Master Admin.'], 422);
            return;
        }

        $rawTypeId = trim((string) $request->input('document_type_id', ''));
        $isLainnya = ($rawTypeId === 'lainnya');
        $docType = null;
        $documentTypeId = 0;
        $proposedSteps = [];

        if ($isLainnya) {
            $resolved = $this->resolveLainnyaFlow($academicUnitId, $request->input('proposed_flow'));
            if (!$resolved['success']) {
                $this->json(['success' => false, 'error' => $resolved['error']], 422);
                return;
            }
            $docType = $resolved['doc_type'];
            $documentTypeId = (int) $docType['id'];
            $proposedSteps = $resolved['steps'];
        } else {
            if (!ctype_digit($rawTypeId)) {
                $this->json(['success' => false, 'error' => 'Pilih jenis dokumen sebelum memeriksa penanda PDF.'], 422);
                return;
            }
            $documentTypeId = (int) $rawTypeId;
            $docType = $this->docTypeModel->findActiveTypeForStudent($documentTypeId, $academicUnitId);
            if ($docType === null || DocumentType::resolveCategory($docType) === DocumentType::CATEGORY_TANDA_TANGAN_MANDIRI) {
                $this->json(['success' => false, 'error' => 'Jenis dokumen tidak tersedia untuk pengajuan resmi program studi Anda.'], 422);
                return;
            }
        }

        $file = $_FILES['document'] ?? [];
        $validation = FileUpload::validatePdfUpload(is_array($file) ? $file : []);
        if (!$validation['success']) {
            $this->json(['success' => false, 'error' => $validation['error']], 422);
            return;
        }

        ['required_markers' => $requiredMarkers, 'scan' => $scan] = $this->scanUploadedPdfForSubmission(
            (string) $file['tmp_name'],
            $isLainnya,
            $docType,
            $academicUnitId,
            $proposedSteps
        );

        if (!$scan['success']) {
            $this->json([
                'success' => false,
                'verified' => $scan['verified'],
                'required' => $requiredMarkers,
                'markers' => $scan['markers'],
                'missing' => $scan['missing'],
                'hidden' => $scan['hidden'],
                'orphan_markers' => $scan['orphan_markers'] ?? [],
                'has_nomor_surat' => (bool) ($scan['has_nomor_surat'] ?? false),
                'error' => $scan['error'],
            ], 422);
            return;
        }

        $this->json([
            'success' => true,
            'verified' => true,
            'required' => $requiredMarkers,
            'markers' => $scan['markers'],
            'missing' => [],
            'orphan_markers' => [],
            'has_nomor_surat' => (bool) ($scan['has_nomor_surat'] ?? false),
            'message' => 'Semua penanda wajib ditemukan pada PDF.',
        ]);
    }

    // =========================================================================
    // POST /submissions/store - Simpan pengajuan
    // =========================================================================
    public function store(Request $request, Response $response): void {
        $user           = Session::get('user') ?? [];
        $userId         = (int) Session::get('user_id');
        $academicUnitId = (int) (Session::get('academic_unit_id') ?? ($user['academic_unit_id'] ?? 0));

        // --- 1. Ambil input ---
        $body            = $request->getBody();
        $submissionToken = (string) ($body['submission_token'] ?? '');
        if (SubmissionIdempotency::peekStatus('mahasiswa', $submissionToken) === 'duplicate') {
            $this->redirect('/my-documents/in-progress');
            return;
        }
        $rawTypeId       = trim((string) ($body['document_type_id'] ?? ''));
        $isLainnya      = ($rawTypeId === 'lainnya');
        $title          = trim((string) ($body['title'] ?? ''));
        $notes          = trim((string) ($body['notes'] ?? ''));
        $targetSignerId = !empty($body['target_signer_id']) ? (int) $body['target_signer_id'] : null;
        $declaration    = !empty($body['declaration']);

        // --- 2. Muat dan otorisasi jenis dokumen SEBELUM berkas/workflow dibuat ---
        $errors             = [];
        $docType            = null;
        $documentTypeId     = 0;
        $proposedRouteSteps = [];

        if ($academicUnitId <= 0) {
            $errors['document_type_id'] = 'Program studi akun Anda belum terhubung. Hubungi Master Admin.';
        } elseif ($isLainnya) {
            $resolved = $this->resolveLainnyaFlow($academicUnitId, $body['proposed_flow'] ?? null);
            if (!$resolved['success']) {
                $errors[(string) $resolved['error_key']] = (string) $resolved['error'];
            } else {
                $docType            = $resolved['doc_type'];
                $documentTypeId     = (int) $docType['id'];
                $proposedRouteSteps = $resolved['steps'];
            }
        } elseif ($rawTypeId === '' || !ctype_digit($rawTypeId)) {
            $errors['document_type_id'] = 'Jenis dokumen wajib dipilih.';
        } else {
            $documentTypeId = (int) $rawTypeId;
            $docType = $this->docTypeModel->findActiveTypeForStudent($documentTypeId, $academicUnitId);
            if ($docType === null || DocumentType::resolveCategory($docType) === DocumentType::CATEGORY_TANDA_TANGAN_MANDIRI) {
                $errors['document_type_id'] = 'Jenis dokumen tidak tersedia untuk pengajuan resmi program studi Anda.';
                $docType = null;
            }
        }

        $reviewScope = $docType !== null ? (string) ($docType['review_scope'] ?? 'prodi') : null;
        $isDirectToDosen = !$isLainnya && $docType !== null && DocumentType::isDirectToDosen($docType);

        if ($docType !== null && $isDirectToDosen) {
            if (!$targetSignerId) {
                $errors['target_signer_id'] = 'Dosen tujuan wajib dipilih.';
            } else {
                $allowedSignerIds = array_map(
                    static fn (array $signer): int => (int) ($signer['id'] ?? 0),
                    $this->docTypeModel->getSignersByUnit($academicUnitId)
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

        // --- 3. Validasi file dan penanda template sebelum menyimpan ---
        $uploadResult = ['success' => false, 'error' => 'Berkas PDF wajib diunggah.'];
        $hasLetterNumberMarker = 0;
        if (!empty($_FILES['document']['tmp_name'])) {
            $uploadValidation = FileUpload::validatePdfUpload($_FILES['document']);
            if (!$uploadValidation['success']) {
                $errors['document'] = $uploadValidation['error'];
                $this->returnWithSubmissionErrors($errors, $body, $rawTypeId);
                return;
            }

            ['scan' => $markerScan] = $this->scanUploadedPdfForSubmission(
                (string) $_FILES['document']['tmp_name'],
                $isLainnya,
                $docType,
                $academicUnitId,
                $proposedRouteSteps
            );
            $hasLetterNumberMarker = $isLainnya && !empty($markerScan['has_nomor_surat']) ? 1 : 0;

            if (!$markerScan['success']) {
                $errors['document'] = $markerScan['error'];
                $this->returnWithSubmissionErrors($errors, $body, $rawTypeId);
                return;
            }

            $uploadResult = FileUpload::handlePdfUpload($_FILES['document']);
        }
        if (!$uploadResult['success']) {
            $errors['document'] = $uploadResult['error'];
            $this->returnWithSubmissionErrors($errors, $body, $rawTypeId);
            return;
        }

        // --- 4. Tentukan routing berdasarkan review_scope yang tersimpan ---
        $legacyCategory = (string) ($docType['category'] ?? 'pejabat');

        if ($isLainnya) {
            $routeType  = 'pejabat';
            $status     = 'checking_staff';
            $routeSteps = $proposedRouteSteps;
        } elseif ($isDirectToDosen) {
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
                    'signature_marker' => '{{ttd}}',
                ]
            ];
        } else {
            $routeType  = 'pejabat';
            $routeSteps = $this->submissionModel->getDefaultApprovalRoutes($documentTypeId);
            $requiresTuReview = in_array($reviewScope, ['prodi', 'jurusan'], true);
            $status = $requiresTuReview
                ? 'checking_staff'
                : (((string) ($routeSteps[0]['action_type'] ?? 'verify') === 'sign') ? 'waiting_signature' : 'in_verification');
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
            'has_letter_number_marker'   => $hasLetterNumberMarker,
            'notes'                      => $notes ?: null,
            'ip_address'                 => $request->getIp() ?? '127.0.0.1',
        ];

        if (SubmissionIdempotency::consume('mahasiswa', $submissionToken) === 'duplicate') {
            $this->redirect('/my-documents/in-progress');
            return;
        }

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
     * Memvalidasi jenis sistem SYS-LAINNYA dan Usulan Alur mahasiswa secara seragam
     * untuk endpoint validateUpload() dan store().
     *
     * @return array{
     *   success: bool,
     *   doc_type: ?array<string, mixed>,
     *   steps: array<int, array<string, mixed>>,
     *   error_key: string,
     *   error: ?string
     * }
     */
    private function resolveLainnyaFlow(int $academicUnitId, mixed $rawProposedFlow): array {
        if ($academicUnitId <= 0) {
            return [
                'success'   => false,
                'doc_type'  => null,
                'steps'     => [],
                'error_key' => 'document_type_id',
                'error'     => 'Program studi akun Anda belum terhubung. Hubungi Master Admin.',
            ];
        }

        $docType = $this->docTypeModel->findActiveLainnyaType();
        if ($docType === null) {
            return [
                'success'   => false,
                'doc_type'  => null,
                'steps'     => [],
                'error_key' => 'document_type_id',
                'error'     => 'Jenis sistem "Lainnya" belum tersedia. Hubungi Master Admin.',
            ];
        }

        $proposedEntries = $this->parseProposedFlowInput($rawProposedFlow);
        $flowResult = $this->proposedFlowService->validateAndBuildRouteSteps($academicUnitId, $proposedEntries);
        if (!$flowResult['success']) {
            return [
                'success'   => false,
                'doc_type'  => $docType,
                'steps'     => [],
                'error_key' => 'proposed_flow',
                'error'     => $flowResult['error'],
            ];
        }

        return [
            'success'   => true,
            'doc_type'  => $docType,
            'steps'     => $flowResult['steps'],
            'error_key' => '',
            'error'     => null,
        ];
    }

    /**
     * Memindai penanda PDF untuk validateUpload() dan store() dengan mode ketat 1-ke-1
     * khusus Pengajuan Bebas Template (SYS-LAINNYA).
     *
     * @param array<string, mixed> $docType
     * @param array<int, array<string, mixed>> $proposedSteps
     * @return array{required_markers: string[], scan: array<string, mixed>}
     */
    private function scanUploadedPdfForSubmission(
        string $tmpPath,
        bool $isLainnya,
        array $docType,
        int $academicUnitId,
        array $proposedSteps
    ): array {
        if ($isLainnya) {
            $requiredMarkers = array_values(array_map(
                static fn (array $step): string => (string) $step['signature_marker'],
                $proposedSteps
            ));
            return [
                'required_markers' => $requiredMarkers,
                'scan'             => FileUpload::scanPdfMarkers($tmpPath, $requiredMarkers, ['strict_ttd' => true]),
            ];
        }

        $requiredMarkers = $this->docTypeModel->resolveRequiredMarkers($docType, $academicUnitId);
        return [
            'required_markers' => $requiredMarkers,
            'scan'             => FileUpload::scanPdfMarkers($tmpPath, $requiredMarkers),
        ];
    }

    /**
     * Mem-parsing input `proposed_flow` dari JSON string maupun array POST.
     *
     * @return array<int, mixed>
     */
    private function parseProposedFlowInput(mixed $raw): array {
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }
            $decoded = json_decode($trimmed, true);
            return is_array($decoded) ? array_values($decoded) : [];
        }
        if (is_array($raw)) {
            return array_values($raw);
        }
        return [];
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
}
