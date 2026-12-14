<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Helpers\FileUpload;
use App\Helpers\Flash;
use App\Helpers\PdfSigner;
use App\Helpers\Session;
use App\Models\DocumentType;
use App\Models\StaffSubmission;
use App\Models\User;
use App\Services\BatchSubmissionService;
use Core\Controller;
use Core\Request;
use Core\Response;

class BatchSubmissionController extends Controller {
    private const MAX_STEPS = 8;
    private const MAX_FILES = 50;
    private const IDEMPOTENCY_SESSION_KEY = 'batch_submission_idempotency';
    private const MAX_IDEMPOTENCY_RECORDS = 20;
    private const IDEMPOTENCY_PROCESSING_TTL_SECONDS = 120;

    private DocumentType $documentTypeModel;
    private User $userModel;
    private StaffSubmission $staffSubmissionModel;
    private BatchSubmissionService $batchSubmissionService;

    public function __construct() {
        $this->documentTypeModel = new DocumentType();
        $this->userModel = new User();
        $this->staffSubmissionModel = new StaffSubmission();
        $this->batchSubmissionService = new BatchSubmissionService();
    }

    public function index(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $currentUser = $this->userModel->find($userId) ?? Session::get('user');
        $context = $this->staffSubmissionModel->staffContext($userId);

        if ($context === null) {
            Flash::set('error', 'Data Staff TU tidak ditemukan atau belum terhubung ke unit akademik.');
            $this->redirect('/staff/dashboard');
            return;
        }

        $docTypeUnitIds      = $context['doc_type_unit_ids'];
        $positionUnitIds     = $context['jurusan_unit_ids'];
        $documentTypes       = $this->staffSubmissionModel->documentTypes($docTypeUnitIds);
        $positions           = $this->staffSubmissionModel->positionsFor($positionUnitIds);
        $structuralPositions = $this->staffSubmissionModel->structuralPositionsFor($positionUnitIds);
        $availableLecturers  = $this->staffSubmissionModel->availableLecturersFor($positionUnitIds);
        $students = array_map(static fn (array $student): array => [
            'name'      => (string) $student['name'],
            'nim_nip'   => (string) $student['nim_nip'],
            'unit_name' => (string) ($student['unit_name'] ?? ''),
        ], $this->userModel->getStudents((int) $context['unit_id']));
        $defaultRoutesByType = [];

        foreach ($documentTypes as $type) {
            $typeId = (int) $type['id'];
            $defaultRoutesByType[$typeId] = $this->staffSubmissionModel->enrichStepsWithStructuralPositions(
                $this->staffSubmissionModel->defaultStepsFor(
                    $typeId,
                    $positionUnitIds,
                    (int) $context['unit_id'],
                    (int) $context['jurusan_id']
                ),
                $structuralPositions
            );
        }

        $this->render('staff.batch-submission.index', [
            'title'                 => 'Pengajuan Massal',
            'user'                  => $currentUser,
            'unitName'              => $context['unit_name'],
            'unitType'              => $context['unit_type'],
            'documentTypes'         => $documentTypes,
            'positions'             => $positions,
            'structuralPositions'   => $structuralPositions,
            'availableLecturers'    => $availableLecturers,
            'defaultRoutesByType'   => $defaultRoutesByType,
            'maxFiles'              => $this->maxUploadedFiles(),
            'students'              => $students,
            'batchIdempotencyToken' => self::generateIdempotencyToken(),
            'breadcrumbs'           => [
                ['label' => 'Pengajuan Massal', 'url' => '/staff/batch'],
            ],
        ], 'staff');
    }

    public function validate(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $context = $this->staffSubmissionModel->staffContext($userId);
        if ($context === null) {
            $response->status(403)->json([
                'success' => false,
                'message' => 'Data Staff TU tidak ditemukan atau belum terhubung ke unit akademik.',
            ]);
            return;
        }

        $prepared = $this->prepareBatchSubmission(
            $request->getBody(),
            $context,
            $_FILES['documents'] ?? [],
            allowExistingQueue: true
        );
        if (!$prepared['success']) {
            $response->status(422)->json([
                'success' => false,
                'message' => $prepared['message'],
                'files' => $prepared['files'],
            ]);
            return;
        }

        $response->json([
            'success' => true,
            'files' => $prepared['files'],
        ]);
    }

    public function upload(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $context = $this->staffSubmissionModel->staffContext($userId);
        if ($context === null) {
            if ($request->isAjax()) {
                $response->status(403)->json([
                    'success' => false,
                    'message' => 'Data Staff TU tidak ditemukan atau belum terhubung ke unit akademik.',
                ]);
                return;
            }
            Flash::set('error', 'Data Staff TU tidak ditemukan atau belum terhubung ke unit akademik.');
            $this->redirect('/staff/dashboard');
            return;
        }

        $body = $request->getBody();
        $rawIdempotencyKey = trim((string) ($body['idempotency_key'] ?? ''));
        if ($rawIdempotencyKey === '') {
            $rawIdempotencyKey = trim((string) ($request->header('X-Idempotency-Key') ?? ''));
        }
        $idempotencyKey = self::normalizeIdempotencyKey($rawIdempotencyKey);
        if ($idempotencyKey !== '') {
            $existingRecord = self::readIdempotencyRecord($userId, $idempotencyKey);
            if ($existingRecord !== null) {
                $recordStatus = (string) ($existingRecord['status'] ?? '');
                if ($recordStatus === 'completed') {
                    if (is_array($existingRecord['batch_result'] ?? null)) {
                        Session::set('batch_result', $existingRecord['batch_result']);
                    }
                    if ($request->isAjax()) {
                        $response->json([
                            'success'      => true,
                            'deduplicated' => true,
                            'redirect'     => base_url('/staff/batch/result'),
                        ]);
                        return;
                    }
                    $this->redirect('/staff/batch/result');
                    return;
                }
                if ($recordStatus === 'processing' && !self::isIdempotencyProcessingExpired($existingRecord)) {
                    if ($request->isAjax()) {
                        $response->status(409)->json([
                            'success' => false,
                            'message' => 'Pengajuan batch yang sama sedang diproses. Mohon tunggu.',
                        ]);
                        return;
                    }
                    Flash::set('warning', 'Pengajuan batch yang sama sedang diproses. Mohon tunggu.');
                    $this->redirect('/staff/batch');
                    return;
                }
            }
        }

        $prepared = $this->prepareBatchSubmission(
            $body,
            $context,
            $_FILES['documents'] ?? [],
            allowExistingQueue: false
        );
        if (!$prepared['success']) {
            if ($request->isAjax()) {
                $response->status(422)->json([
                    'success' => false,
                    'message' => $prepared['message'],
                    'files' => $prepared['files'],
                ]);
                return;
            }
            Flash::set('danger', $prepared['message']);
            $this->redirect('/staff/batch');
            return;
        }

        $typeId = $prepared['type_id'];
        $docType = $prepared['doc_type'];
        $positions = $prepared['positions'];
        $validatedDocuments = $prepared['validated_documents'];
        if (!$this->batchSubmissionService->isDatabaseAvailable()) {
            if ($request->isAjax()) {
                $response->status(503)->json([
                    'success' => false,
                    'message' => 'Koneksi database tidak tersedia. Tidak ada dokumen yang diajukan.',
                ]);
                return;
            }
            Flash::set('danger', 'Koneksi database tidak tersedia. Tidak ada dokumen yang diajukan.');
            $this->redirect('/staff/batch');
            return;
        }

        if ($idempotencyKey !== '') {
            self::writeIdempotencyRecord($userId, $idempotencyKey, [
                'status'     => 'processing',
                'started_at' => time(),
            ]);
        }

        try {
            $createdDocuments = $this->batchSubmissionService->persistBatchDocuments(
                $userId,
                $docType,
                $positions,
                $validatedDocuments
            );
        } catch (\Throwable $e) {
            if ($idempotencyKey !== '') {
                self::clearIdempotencyRecord($userId, $idempotencyKey);
            }
            error_log('[BatchSubmissionController::upload] ' . $e->getMessage());
            if ($request->isAjax()) {
                $response->status(500)->json([
                    'success' => false,
                    'message' => 'Pengajuan massal gagal disimpan. Tidak ada dokumen yang diajukan; periksa konfigurasi alur dan coba lagi.',
                ]);
                return;
            }
            Flash::set('danger', 'Pengajuan massal gagal disimpan. Tidak ada dokumen yang diajukan; periksa konfigurasi alur dan coba lagi.');
            $this->redirect('/staff/batch');
            return;
        }

        $batchResult = [
            'batch_id'           => 'BATCH-' . date('Ymd-His'),
            'document_type_id'   => (int) $typeId,
            'doc_type_name'      => (string) $docType['name'],
            'total_submitted'    => count($createdDocuments),
            'submitted_at'       => date('d M Y, H:i') . ' WIB',
            'documents'          => $createdDocuments,
            'excluded_documents' => [],
        ];
        Session::set('batch_result', $batchResult);
        if ($idempotencyKey !== '') {
            self::writeIdempotencyRecord($userId, $idempotencyKey, [
                'status'       => 'completed',
                'completed_at' => time(),
                'batch_result' => $batchResult,
            ]);
        }
        Flash::set('success', count($createdDocuments) . ' dokumen berhasil diajukan secara massal.');
        if ($request->isAjax()) {
            $response->json([
                'success' => true,
                'redirect' => base_url('/staff/batch/result'),
            ]);
            return;
        }
        $this->redirect('/staff/batch/result');
    }

    /**
     * Mendelegasikan persistensi seluruh dokumen massal tervalidasi ke BatchSubmissionService.
     * Dipertahankan sebagai delegator tipis untuk kompatibilitas pemanggil pengujian yang ada.
     *
     * @param array<string, mixed> $docType
     * @param array<int, array<string, mixed>> $positions
     * @param array<int, array<string, mixed>> $validatedDocuments
     * @param callable|null $filePersister Opsional pengganti FileUpload::handlePdfUpload untuk pengujian terisolasi
     * @return array<int, array<string, mixed>>
     */
    public function persistBatchDocuments(
        ?\PDO $db,
        int $userId,
        array $docType,
        array $positions,
        array $validatedDocuments,
        ?callable $filePersister = null
    ): array {
        return $this->batchSubmissionService->persistBatchDocuments(
            $userId,
            $docType,
            $positions,
            $validatedDocuments,
            $filePersister,
            $db
        );
    }

    /**
     * Mendelegasikan pembersihan berkas rollback ke BatchSubmissionService.
     * Dipertahankan sebagai delegator tipis untuk kompatibilitas pengujian yang ada.
     *
     * @param string[] $relativePaths
     */
    protected function removeStoredFiles(array $relativePaths): void {
        $this->batchSubmissionService->removeStoredFiles($relativePaths);
    }

    /**
     * Validasi satu batch tanpa memindahkan berkas atau membuat pengajuan.
     *
     * @return array<string, mixed>
     */
    private function prepareBatchSubmission(
        array $body,
        array $context,
        array $rawFiles,
        bool $allowExistingQueue = false
    ): array {
        $typeId = filter_var($body['document_type_id'] ?? null, FILTER_VALIDATE_INT);
        $docType = null;
        foreach ($this->staffSubmissionModel->documentTypes($context['doc_type_unit_ids']) as $type) {
            if ((int) $type['id'] === (int) $typeId) {
                $docType = $type;
                break;
            }
        }
        if ($typeId === false || $typeId <= 0 || $docType === null) {
            return $this->invalidBatchPayload('Jenis dokumen tidak valid atau tidak tersedia untuk unit Anda.');
        }

        $positions = [];
        foreach ($this->staffSubmissionModel->positionsFor($context['jurusan_unit_ids']) as $position) {
            $positions[(int) $position['id']] = $position;
        }
        $structuralPositions = $this->staffSubmissionModel->structuralPositionsFor($context['jurusan_unit_ids']);
        $availableLecturers  = $this->staffSubmissionModel->availableLecturersFor($context['jurusan_unit_ids']);

        $rawSteps = json_decode((string) ($body['route_steps'] ?? ''), true);
        if (!is_array($rawSteps)) {
            return $this->invalidBatchPayload('Alur dokumen harus memiliki 1 sampai ' . self::MAX_STEPS . ' langkah yang valid.');
        }

        $validatedRoute = self::buildValidatedRouteSteps($rawSteps, $positions, $structuralPositions, $availableLecturers);
        if (!$validatedRoute['success']) {
            return $this->invalidBatchPayload((string) ($validatedRoute['message'] ?? 'Format alur dokumen tidak valid.'));
        }
        $routeSteps = $validatedRoute['steps'];

        $documentsPayload = json_decode((string) ($body['documents_data'] ?? ''), true);
        $uploadedFiles = $this->normalizeUploadedFiles($rawFiles);
        $maxFiles = $this->maxUploadedFiles();
        if (
            !is_array($documentsPayload)
            || $uploadedFiles === []
            || count($uploadedFiles) > $maxFiles
            || count($uploadedFiles) !== count($documentsPayload)
        ) {
            return $this->invalidBatchPayload(
                'Pilih 1 sampai ' . $maxFiles . ' berkas PDF untuk setiap pemeriksaan atau pengajuan.'
            );
        }

        $defaultAcademicUnitId = (int) ($context['unit_id'] ?? 0);
        $baseRequiredMarkers = $this->buildRequiredMarkersForDocument($docType, $defaultAcademicUnitId, $routeSteps);
        $validatedDocuments = [];
        $fileResults = [];
        $errors = [];
        $seenFileNames = [];
        $seenNims = [];
        if ($allowExistingQueue && isset($body['existing_queue'])) {
            $rawExisting = is_string($body['existing_queue'])
                ? json_decode($body['existing_queue'], true)
                : $body['existing_queue'];
            if (is_array($rawExisting)) {
                $existingConflicts = self::collectExistingQueueConflicts($rawExisting);
                $seenFileNames = $existingConflicts['file_names'];
                $seenNims = $existingConflicts['nims'];
            }
        }

        foreach ($uploadedFiles as $index => $file) {
            $metadata = $documentsPayload[$index] ?? null;
            $fileName = (string) ($file['name'] ?? 'Berkas ke-' . ($index + 1));
            $normalizedFileName = mb_strtolower(trim($fileName), 'UTF-8');
            $fileResult = [
                'index' => $index,
                'file_name' => $fileName,
                'student_name' => '',
                'nim' => '',
                'success' => false,
                'expected_markers' => $baseRequiredMarkers,
                'found_markers' => [],
                'missing_markers' => $baseRequiredMarkers,
                'orphan_markers' => [],
                'conflict_type' => null,
                'warning' => null,
                'error' => null,
            ];

            if (isset($seenFileNames[$normalizedFileName])) {
                $fileResult['conflict_type'] = 'duplicate_file';
                $this->rejectBatchFile($fileResult, 'Berkas duplikat dalam satu batch (' . $fileName . ').', $errors, $fileResults);
                continue;
            }
            $seenFileNames[$normalizedFileName] = true;

            if (!is_array($metadata)) {
                $this->rejectBatchFile($fileResult, 'Metadata pemohon tidak valid.', $errors, $fileResults);
                continue;
            }

            $fileValidation = FileUpload::validatePdfUpload($file);
            if (!$fileValidation['success']) {
                $this->rejectBatchFile($fileResult, (string) ($fileValidation['error'] ?? 'Berkas PDF tidak valid.'), $errors, $fileResults);
                continue;
            }

            $nim = trim((string) ($metadata['nim'] ?? ''));
            $student = $nim !== ''
                ? $this->staffSubmissionModel->findStudentByNim($nim, $context['student_unit_ids'])
                : null;
            if ($student === null) {
                $this->rejectBatchFile($fileResult, 'Mahasiswa tidak ditemukan dalam cakupan unit Anda.', $errors, $fileResults);
                continue;
            }

            $fileResult['student_name'] = (string) $student['name'];
            $fileResult['nim'] = (string) $student['nim'];
            $studentNim = (string) $student['nim'];
            if (isset($seenNims[$studentNim])) {
                $fileResult['conflict_type'] = 'duplicate_nim';
                $this->rejectBatchFile($fileResult, 'NIM ganda (' . $studentNim . ') untuk jenis dokumen yang sama dalam satu batch.', $errors, $fileResults);
                continue;
            }
            $seenNims[$studentNim] = true;
            $manualSelection = filter_var($metadata['manual'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (!$manualSelection) {
                $identityMatch = self::matchFilenameToStudent($fileName, (string) $student['nim'], (string) $student['name']);
                if (!$identityMatch['matched']) {
                    $this->rejectBatchFile(
                        $fileResult,
                        'Format nama berkas tidak memuat NIM mahasiswa yang cocok. Gunakan format NIM_Nama.pdf atau Nama_NIM.pdf, atau pilih pemohon secara manual.',
                        $errors,
                        $fileResults
                    );
                    continue;
                }
                if ($identityMatch['warning'] !== null) {
                    $fileResult['warning'] = $identityMatch['warning'];
                }
            }

            try {
                $remapKaprodiByStudentUnit = strtolower(trim((string) ($context['unit_type'] ?? ''))) === 'jurusan';
                $studentRouteSteps = self::normalizeResolvedRouteStepLabels(
                    $this->staffSubmissionModel->resolveRouteForStudent(
                        $routeSteps,
                        $positions,
                        $student,
                        $remapKaprodiByStudentUnit
                    )
                );
                $seenStudentApprovers = [];
                foreach ($studentRouteSteps as $resolvedStep) {
                    $uid = (int) ($resolvedStep['approver_user_id'] ?? 0);
                    if ($uid > 0) {
                        if (isset($seenStudentApprovers[$uid])) {
                            throw new \RuntimeException('Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu dokumen.');
                        }
                        $seenStudentApprovers[$uid] = true;
                    }
                }
            } catch (\RuntimeException $e) {
                $this->rejectBatchFile($fileResult, $e->getMessage(), $errors, $fileResults);
                continue;
            }

            $targetUnitId = (int) ($student['academic_unit_id'] ?? $defaultAcademicUnitId);
            $requiredMarkers = $this->buildRequiredMarkersForDocument($docType, $targetUnitId, $studentRouteSteps);
            $fileResult['expected_markers'] = $requiredMarkers;
            $markerScan = FileUpload::scanPdfMarkers((string) $file['tmp_name'], $requiredMarkers);
            $fileResult['found_markers'] = (array) ($markerScan['markers'] ?? []);
            $fileResult['missing_markers'] = (array) ($markerScan['missing'] ?? $requiredMarkers);
            if (!$markerScan['success']) {
                $this->rejectBatchFile($fileResult, (string) ($markerScan['error'] ?? 'Penanda dokumen tidak lengkap.'), $errors, $fileResults);
                continue;
            }

            $orphanScan = self::findOrphanSignatureMarkersInPdf(
                (string) $file['tmp_name'],
                $this->signatureMarkersForRoute($studentRouteSteps)
            );
            if (!$orphanScan['success']) {
                $this->rejectBatchFile($fileResult, (string) ($orphanScan['error'] ?? 'Gagal memindai penanda tanda tangan pada PDF.'), $errors, $fileResults);
                continue;
            }
            if ($orphanScan['orphan_markers'] !== []) {
                $fileResult['orphan_markers'] = $orphanScan['orphan_markers'];
                $orphanList = implode(', ', $orphanScan['orphan_markers']);
                $this->rejectBatchFile(
                    $fileResult,
                    "Berkas PDF masih menyisakan penanda tanda tangan yatim ({$orphanList}) yang tidak terikat pada langkah Tanda Tangan mana pun (ADR-0016).",
                    $errors,
                    $fileResults
                );
                continue;
            }

            $fileResult['success'] = true;
            $fileResults[] = $fileResult;
            $validatedDocuments[] = [
                'file' => $file,
                'student' => $student,
                'nim' => (string) $student['nim'],
                'route_steps' => $studentRouteSteps,
            ];
        }

        return [
            'success' => $errors === [] && count($validatedDocuments) === count($uploadedFiles),
            'message' => $errors === []
                ? 'Semua berkas lolos pemeriksaan.'
                : implode(' ', array_slice($errors, 0, 5)),
            'files' => $fileResults,
            'type_id' => (int) $typeId,
            'doc_type' => $docType,
            'positions' => $positions,
            'route_steps' => $routeSteps,
            'validated_documents' => $validatedDocuments,
        ];
    }

    private function invalidBatchPayload(string $message): array {
        return [
            'success' => false,
            'message' => $message,
            'files' => [],
            'validated_documents' => [],
        ];
    }

    private function maxUploadedFiles(): int {
        $configuredLimit = filter_var(ini_get('max_file_uploads'), FILTER_VALIDATE_INT);
        return min(self::MAX_FILES, $configuredLimit !== false && $configuredLimit > 0 ? $configuredLimit : self::MAX_FILES);
    }

    public function result(Request $request, Response $response): void {
        $batchResult = Session::get('batch_result');
        if (!is_array($batchResult)) {
            Flash::set('error', 'Hasil pengajuan massal tidak ditemukan. Silakan ajukan dokumen terlebih dahulu.');
            $this->redirect('/staff/batch');
            return;
        }

        $this->render('staff.batch-submission.result', [
            'title'       => 'Hasil Pengajuan Massal',
            'batchResult' => $batchResult,
            'breadcrumbs' => [
                ['label' => 'Pengajuan Massal', 'url' => '/staff/batch'],
                ['label' => 'Hasil Pengajuan', 'url' => ''],
            ],
        ], 'staff');
    }

    private function normalizeUploadedFiles(array $files): array {
        if (!isset($files['name']) || !is_array($files['name'])) {
            return [];
        }

        $normalized = [];
        foreach ($files['name'] as $index => $name) {
            $normalized[(int) $index] = [
                'name'     => (string) $name,
                'type'     => (string) ($files['type'][$index] ?? ''),
                'tmp_name' => (string) ($files['tmp_name'][$index] ?? ''),
                'error'    => (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE),
                'size'     => (int) ($files['size'][$index] ?? 0),
            ];
        }
        ksort($normalized);
        return array_values($normalized);
    }

    /**
     * Memvalidasi dan menormalisasi langkah alur Pengajuan Massal:
     * - mendukung payload 2-tahap (`structural_position_id`, `lecturer_id`, `approver_user_id`, `role_label`)
     *   maupun payload legacy (`position_id`),
     * - menolak jabatan kosong, jabatan/dosen luar cakupan, duplikasi Jabatan Struktural,
     *   dan duplikasi personil (`approver_user_id`) lintas jabatan & dosen sambil mengizinkan multi-Dosen berbeda,
     * - menormalkan role_label dosen fungsional menjadi kanonik `'Dosen'`,
     * - memvalidasi dan menetapkan slot `signature_marker` bernomor (`{{ttd_1}}`, `{{ttd_2}}`, dst.).
     *
     * @param array<int, mixed> $rawSteps
     * @param array<int, array<string, mixed>> $positions
     * @param array<int, array<string, mixed>>|null $structuralPositions
     * @param array<int, array<string, mixed>>|null $availableLecturers
     * @return array{success: bool, steps: array<int, array<string, mixed>>, message: ?string}
     */
    public static function buildValidatedRouteSteps(
        array $rawSteps,
        array $positions,
        ?array $structuralPositions = null,
        ?array $availableLecturers = null
    ): array {
        if ($rawSteps === [] || count($rawSteps) > self::MAX_STEPS) {
            return [
                'success' => false,
                'steps'   => [],
                'message' => 'Alur dokumen harus memiliki 1 sampai ' . self::MAX_STEPS . ' langkah yang valid.',
            ];
        }

        if ($structuralPositions !== null && $availableLecturers !== null) {
            $normalizedInput = [];
            foreach (array_values($rawSteps) as $rawStep) {
                if (!is_array($rawStep)) {
                    return ['success' => false, 'steps' => [], 'message' => 'Format alur dokumen tidak valid.'];
                }
                $actionType = (string) ($rawStep['action_type'] ?? '');
                if (!in_array($actionType, ['sign', 'verify'], true)) {
                    return [
                        'success' => false,
                        'steps'   => [],
                        'message' => 'Pejabat atau tindakan pada alur tidak valid untuk cakupan unit Anda.',
                    ];
                }

                $structId = isset($rawStep['structural_position_id']) && is_numeric($rawStep['structural_position_id'])
                    ? (int) $rawStep['structural_position_id']
                    : null;
                $lecturerId = isset($rawStep['lecturer_id']) && is_numeric($rawStep['lecturer_id'])
                    ? (int) $rawStep['lecturer_id']
                    : null;
                $approverUserId = isset($rawStep['approver_user_id']) && is_numeric($rawStep['approver_user_id'])
                    ? (int) $rawStep['approver_user_id']
                    : null;
                $positionId = isset($rawStep['position_id']) && is_numeric($rawStep['position_id'])
                    ? (int) $rawStep['position_id']
                    : 0;

                if (($structId === null || $structId <= 0)
                    && ($lecturerId === null || $lecturerId <= 0)
                    && ($approverUserId === null || $approverUserId <= 0)
                    && $positionId <= 0) {
                    return [
                        'success' => false,
                        'steps'   => [],
                        'message' => 'Pejabat atau tindakan pada alur tidak valid untuk cakupan unit Anda.',
                    ];
                }

                $rawRoleLabel = isset($rawStep['role_label']) ? trim((string) $rawStep['role_label']) : '';
                $rawMarker = isset($rawStep['signature_marker']) ? strtolower(trim((string) $rawStep['signature_marker'])) : '';

                $normalizedInput[] = [
                    'structural_position_id' => ($structId !== null && $structId > 0) ? $structId : null,
                    'lecturer_id'            => ($lecturerId !== null && $lecturerId > 0) ? $lecturerId : null,
                    'approver_user_id'       => ($approverUserId !== null && $approverUserId > 0) ? $approverUserId : null,
                    'position_id'            => $positionId,
                    'action'                 => $actionType === 'sign' ? 'sign' : 'approve',
                    'role_label'             => $rawRoleLabel !== '' ? $rawRoleLabel : null,
                    'signature_marker'       => ($actionType === 'sign' && $rawMarker !== '') ? $rawMarker : null,
                ];
            }

            $staffModel = new StaffSubmission();
            $validated = $staffModel->validateAndResolveRouteSteps(
                $normalizedInput,
                $structuralPositions,
                $availableLecturers,
                self::MAX_STEPS
            );
            if ($validated['error'] !== null) {
                $errMsg = (string) $validated['error'];
                $lowerErr = strtolower($errMsg);
                $isScopeOrInvalidOfficial = str_contains($lowerErr, 'tidak valid')
                    || str_contains($lowerErr, 'luar cakupan')
                    || str_contains($lowerErr, 'tidak konsisten')
                    || str_contains($lowerErr, 'belum memiliki pemegang');
                if ($isScopeOrInvalidOfficial && !str_contains($lowerErr, 'slot penanda') && !str_contains($lowerErr, 'penanda')) {
                    $errMsg = 'Pejabat atau tindakan pada alur tidak valid: ' . $errMsg;
                }
                return [
                    'success' => false,
                    'steps'   => [],
                    'message' => $errMsg,
                ];
            }

            $routeSteps = [];
            $seenStructuralRoles = [];
            foreach (array_values($validated['steps']) as $index => $resolved) {
                $actionType = ($resolved['action'] ?? '') === 'sign' ? 'sign' : 'verify';
                $isStructural = !empty($resolved['is_structural']);
                if ($isStructural) {
                    $structuralRoleKey = DocumentType::classifyStructuralRole((string) ($resolved['role_label'] ?? ''));
                    if ($structuralRoleKey !== null) {
                        if (isset($seenStructuralRoles[$structuralRoleKey])) {
                            return [
                                'success' => false,
                                'steps'   => [],
                                'message' => 'Jabatan struktural ' . (string) $resolved['role_label'] . ' tidak boleh duplikat dalam satu alur.',
                            ];
                        }
                        $seenStructuralRoles[$structuralRoleKey] = true;
                    }
                }
                $routeSteps[] = [
                    'step_order'             => $index + 1,
                    'structural_position_id' => $resolved['structural_position_id'] ?? null,
                    'position_id'            => (int) $resolved['position_id'],
                    'approver_user_id'       => (int) $resolved['approver_user_id'],
                    'holder_name'            => (string) ($resolved['holder_name'] ?? ''),
                    'role_type'              => $actionType === 'sign' ? 'penandatangan' : 'verifikator',
                    'role_label'             => $isStructural ? (string) $resolved['role_label'] : DocumentType::ROLE_DOSEN,
                    'action_type'            => $actionType,
                    'signature_marker'       => $actionType === 'sign' ? ($resolved['signature_marker'] ?? null) : null,
                ];
            }

            return [
                'success' => true,
                'steps'   => self::resolveRouteSignatureMarkers($routeSteps),
                'message' => null,
            ];
        }

        $routeSteps = [];
        $usedSignatureMarkers = [];
        $seenStructuralRoles = [];
        $seenApproverUserIds = [];

        foreach (array_values($rawSteps) as $index => $rawStep) {
            if (!is_array($rawStep)) {
                return ['success' => false, 'steps' => [], 'message' => 'Format alur dokumen tidak valid.'];
            }
            $positionId = filter_var($rawStep['position_id'] ?? null, FILTER_VALIDATE_INT);
            $actionType = (string) ($rawStep['action_type'] ?? '');
            if (
                $positionId === false
                || !isset($positions[(int) $positionId])
                || !in_array($actionType, ['sign', 'verify'], true)
            ) {
                return [
                    'success' => false,
                    'steps'   => [],
                    'message' => 'Pejabat atau tindakan pada alur tidak valid untuk cakupan unit Anda.',
                ];
            }

            $position = $positions[(int) $positionId];
            $approverUserId = (int) ($position['holder_user_id'] ?? 0);
            if ($approverUserId > 0) {
                if (isset($seenApproverUserIds[$approverUserId])) {
                    return [
                        'success' => false,
                        'steps'   => [],
                        'message' => 'Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu dokumen.',
                    ];
                }
                $seenApproverUserIds[$approverUserId] = true;
            }

            $rawRoleLabel = isset($rawStep['role_label']) ? trim((string) $rawStep['role_label']) : '';
            $isExplicitDosen = strcasecmp($rawRoleLabel, DocumentType::ROLE_DOSEN) === 0;
            $shortRole = (string) ($position['short_role'] ?? '');
            $structuralRole = $isExplicitDosen ? null : DocumentType::classifyStructuralRole($shortRole);
            if ($structuralRole !== null) {
                if (isset($seenStructuralRoles[$structuralRole])) {
                    return [
                        'success' => false,
                        'steps'   => [],
                        'message' => 'Jabatan struktural ' . $shortRole . ' tidak boleh duplikat dalam satu alur.',
                    ];
                }
                $seenStructuralRoles[$structuralRole] = true;
                $canonicalRoleLabel = $shortRole;
            } else {
                $canonicalRoleLabel = DocumentType::ROLE_DOSEN;
            }

            $rawMarker = isset($rawStep['signature_marker']) ? strtolower(trim((string) $rawStep['signature_marker'])) : '';
            if ($actionType === 'sign' && $rawMarker !== '') {
                if (preg_match(DocumentType::NUMBERED_TTD_PATTERN, $rawMarker) !== 1) {
                    return [
                        'success' => false,
                        'steps'   => [],
                        'message' => 'Slot penanda ' . $rawMarker . ' tidak valid. Gunakan format bernomor seperti {{ttd_1}}, {{ttd_2}}, dst.',
                    ];
                }
                if (isset($usedSignatureMarkers[$rawMarker])) {
                    return [
                        'success' => false,
                        'steps'   => [],
                        'message' => 'Slot penanda ' . $rawMarker . ' dipilih oleh lebih dari satu langkah Tanda Tangan.',
                    ];
                }
                $usedSignatureMarkers[$rawMarker] = true;
            }

            $routeSteps[] = [
                'step_order'       => $index + 1,
                'position_id'      => (int) $position['id'],
                'approver_user_id' => $approverUserId,
                'holder_name'      => (string) ($position['holder_name'] ?? ''),
                'role_type'        => $actionType === 'sign' ? 'penandatangan' : 'verifikator',
                'role_label'       => $canonicalRoleLabel,
                'action_type'      => $actionType,
                'signature_marker' => $actionType === 'sign' && $rawMarker !== '' ? $rawMarker : null,
            ];
        }

        if (!in_array('sign', array_column($routeSteps, 'action_type'), true)) {
            return [
                'success' => false,
                'steps'   => [],
                'message' => 'Alur harus memiliki minimal 1 langkah Tanda Tangan.',
            ];
        }

        return [
            'success' => true,
            'steps'   => self::resolveRouteSignatureMarkers($routeSteps),
            'message' => null,
        ];
    }

    /**
     * Memastikan setiap langkah non-struktural hasil resolusi per mahasiswa tetap memakai
     * `role_label = 'Dosen'` kanonik (ADR-0016), tidak tertimpa jabatan teks bebas dosen.
     *
     * @param array<int, array<string, mixed>> $steps
     * @return array<int, array<string, mixed>>
     */
    public static function normalizeResolvedRouteStepLabels(array $steps): array {
        foreach ($steps as &$step) {
            $label = (string) ($step['role_label'] ?? '');
            if (DocumentType::classifyStructuralRole($label) === null) {
                $step['role_label'] = DocumentType::ROLE_DOSEN;
            }
        }
        unset($step);
        return $steps;
    }

    public static function generateIdempotencyToken(): string {
        return 'batch_' . bin2hex(random_bytes(16));
    }

    private static function normalizeIdempotencyKey(string $rawKey): string {
        $cleaned = preg_replace('/[^a-zA-Z0-9_\-]/', '', trim($rawKey)) ?? '';
        return substr($cleaned, 0, 128);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function readIdempotencyRecord(int $userId, string $key): ?array {
        $normalized = self::normalizeIdempotencyKey($key);
        if ($normalized === '') {
            return null;
        }
        $store = Session::get(self::IDEMPOTENCY_SESSION_KEY, []);
        if (!is_array($store)) {
            return null;
        }
        $compositeKey = $userId . ':' . $normalized;
        return isset($store[$compositeKey]) && is_array($store[$compositeKey])
            ? $store[$compositeKey]
            : null;
    }

    /**
     * @param array<string, mixed> $record
     */
    public static function writeIdempotencyRecord(int $userId, string $key, array $record): void {
        $normalized = self::normalizeIdempotencyKey($key);
        if ($normalized === '') {
            return;
        }
        $store = Session::get(self::IDEMPOTENCY_SESSION_KEY, []);
        if (!is_array($store)) {
            $store = [];
        }
        $compositeKey = $userId . ':' . $normalized;
        $store[$compositeKey] = $record;
        if (count($store) > self::MAX_IDEMPOTENCY_RECORDS) {
            $store = array_slice($store, -self::MAX_IDEMPOTENCY_RECORDS, null, true);
        }
        Session::set(self::IDEMPOTENCY_SESSION_KEY, $store);
    }

    /**
     * Memeriksa apakah record idempotensi berstatus `processing` sudah melewati TTL
     * sehingga tidak mengunci token secara permanen jika proses sebelumnya terhenti paksa.
     *
     * @param array<string, mixed> $record
     */
    public static function isIdempotencyProcessingExpired(array $record, ?int $now = null): bool {
        $startedAt = (int) ($record['started_at'] ?? 0);
        if ($startedAt <= 0) {
            return true;
        }
        $currentTime = $now ?? time();
        return ($currentTime - $startedAt) >= self::IDEMPOTENCY_PROCESSING_TTL_SECONDS;
    }

    public static function clearIdempotencyRecord(int $userId, string $key): void {
        $normalized = self::normalizeIdempotencyKey($key);
        if ($normalized === '') {
            return;
        }
        $store = Session::get(self::IDEMPOTENCY_SESSION_KEY, []);
        if (!is_array($store)) {
            return;
        }
        unset($store[$userId . ':' . $normalized]);
        Session::set(self::IDEMPOTENCY_SESSION_KEY, $store);
    }

    /**
     * Menetapkan slot `signature_marker` bernomor (`{{ttd_1}}`, `{{ttd_2}}`, dst.)
     * secara eksplisit pada seluruh langkah bertipe `sign` dan `null` pada langkah `verify`.
     *
     * @param array<int, array<string, mixed>> $routeSteps
     * @return array<int, array<string, mixed>>
     */
    private static function resolveRouteSignatureMarkers(array $routeSteps): array {
        $signRawMarkers = [];
        foreach ($routeSteps as $step) {
            if (($step['action_type'] ?? '') === 'sign') {
                $signRawMarkers[] = $step['signature_marker'] ?? null;
            }
        }
        $assigned = DocumentType::assignNumberedSignatureMarkers($signRawMarkers);
        $signIdx = 0;

        foreach ($routeSteps as &$step) {
            if (($step['action_type'] ?? '') === 'sign') {
                $step['signature_marker'] = $assigned[$signIdx++] ?? null;
            } else {
                $step['signature_marker'] = null;
            }
        }
        unset($step);

        return $routeSteps;
    }

    /**
     * @param array<int, array<string, mixed>> $routeSteps
     * @return string[]
     */
    private function signatureMarkersForRoute(array $routeSteps): array {
        $markers = [];
        foreach ($routeSteps as $step) {
            if (($step['action_type'] ?? '') === 'sign' && !empty($step['signature_marker'])) {
                $markers[] = (string) $step['signature_marker'];
            }
        }
        return $markers;
    }

    /**
     * Menyusun daftar penanda wajib untuk satu berkas pengajuan massal dengan
     * meneruskan academicUnitId target ke getActiveTemplateMarkers() serta menghormati
     * kolom requires_letter_number pada Jenis Dokumen. Penanda tanda tangan selalu
     * diambil dari `signature_marker` bernomor pada rute yang dikonfigurasi.
     *
     * @param array<string, mixed> $docType
     * @param array<int, array<string, mixed>> $routeSteps
     * @return string[]
     */
    private function buildRequiredMarkersForDocument(array $docType, int $targetUnitId, array $routeSteps = []): array {
        $requiresLetterNumber = !empty($docType['requires_letter_number']);
        $systemMarkers = $requiresLetterNumber
            ? ['{{nomor_surat}}', '{{qr_verifikasi}}']
            : ['{{qr_verifikasi}}'];

        $templateMarkers = $this->documentTypeModel->getActiveTemplateMarkers(
            (int) ($docType['id'] ?? 0),
            $targetUnitId > 0 ? $targetUnitId : null
        );
        $templateMarkers = array_values(array_filter(
            $templateMarkers,
            static function (string $marker) use ($requiresLetterNumber): bool {
                $normalized = strtolower(trim($marker));
                if (!$requiresLetterNumber && $normalized === '{{nomor_surat}}') {
                    return false;
                }
                return preg_match(DocumentType::ANY_TTD_PATTERN, $normalized) !== 1;
            }
        ));

        return array_values(array_unique(array_merge(
            $systemMarkers,
            $templateMarkers,
            $this->signatureMarkersForRoute($routeSteps)
        )));
    }

    /**
     * Mengekstrak kandidat pasangan (nim, name) dari nama berkas PDF dengan pola fleksibel:
     * `NIM_Nama.pdf`, `Nama_NIM.pdf`, pemisah `_`, `-`, atau spasi, serta akhiran duplikat OS `(1)`.
     *
     * @return array<int, array{nim: string, name: string, has_duplicate_suffix: bool}>
     */
    public static function parseFilenameStudentCandidates(string $fileName): array {
        $baseName = basename(str_replace('\\', '/', trim($fileName)));
        if (preg_match('/^(.+)\.pdf$/iu', $baseName, $extMatch) !== 1) {
            return [];
        }

        $stem = trim((string) $extMatch[1]);
        $hasDuplicateSuffix = false;
        if (preg_match('/^(.*?)\s*\(\d+\)\s*$/u', $stem, $dupMatch) === 1) {
            $stem = trim((string) $dupMatch[1]);
            $hasDuplicateSuffix = true;
        }
        if ($stem === '') {
            return [];
        }

        $candidates = [];
        // Pola 1: NIM di awal (NIM_Nama, NIM-Nama, NIM Nama)
        if (preg_match('/^(\d{4,25})[\s_\-]+(.+)$/u', $stem, $m) === 1) {
            $candidates[] = [
                'nim'                  => (string) $m[1],
                'name'                 => trim((string) $m[2]),
                'has_duplicate_suffix' => $hasDuplicateSuffix,
            ];
        }
        // Pola 2: NIM di akhir (Nama_NIM, Nama-NIM, Nama NIM)
        if (preg_match('/^(.+?)[\s_\-]+(\d{4,25})$/u', $stem, $m) === 1) {
            $nim = (string) $m[2];
            $alreadyAdded = false;
            foreach ($candidates as $existing) {
                if ($existing['nim'] === $nim) {
                    $alreadyAdded = true;
                    break;
                }
            }
            if (!$alreadyAdded) {
                $candidates[] = [
                    'nim'                  => $nim,
                    'name'                 => trim((string) $m[1]),
                    'has_duplicate_suffix' => $hasDuplicateSuffix,
                ];
            }
        }
        // Pola 3: hanya NIM saja (mis. 4332301001.pdf)
        if ($candidates === [] && preg_match('/^(\d{4,25})$/u', $stem, $m) === 1) {
            $candidates[] = [
                'nim'                  => (string) $m[1],
                'name'                 => '',
                'has_duplicate_suffix' => $hasDuplicateSuffix,
            ];
        }

        return $candidates;
    }

    /**
     * Mencocokkan nama berkas PDF dengan identitas Mahasiswa target berdasarkan NIM.
     * Bila NIM cocok namun segmen nama berbeda sebagian atau ada akhiran duplikat OS `(1)`,
     * tetap dianggap cocok dengan peringatan ringan non-pemblokir.
     *
     * @return array{matched: bool, exact: bool, warning: ?string}
     */
    public static function matchFilenameToStudent(string $fileName, string $studentNim, string $studentName): array {
        $targetNim = trim($studentNim);
        if ($targetNim === '') {
            return ['matched' => false, 'exact' => false, 'warning' => null];
        }

        $normalizedTargetName = self::normalizeStudentNameValue($studentName);
        foreach (self::parseFilenameStudentCandidates($fileName) as $candidate) {
            if ($candidate['nim'] !== $targetNim) {
                continue;
            }
            $normalizedCandidateName = self::normalizeStudentNameValue($candidate['name']);
            $isExact = !$candidate['has_duplicate_suffix']
                && $normalizedCandidateName !== ''
                && $normalizedCandidateName === $normalizedTargetName;

            return [
                'matched' => true,
                'exact'   => $isExact,
                'warning' => $isExact
                    ? null
                    : 'NIM cocok, tetapi nama pada berkas tidak identik 100% dengan data terdaftar. Periksa atau ubah pemohon jika perlu.',
            ];
        }

        // Fallback berbasis NIM aktif aktual dari basis data (mendukung panjang NIM apa pun atau format alfanumerik)
        $baseName = basename(str_replace('\\', '/', trim($fileName)));
        if (preg_match('/^(.+)\.pdf$/iu', $baseName, $extMatch) === 1) {
            $stem = trim((string) $extMatch[1]);
            $hasDuplicateSuffix = false;
            if (preg_match('/^(.*?)\s*\(\d+\)\s*$/u', $stem, $dupMatch) === 1) {
                $stem = trim((string) $dupMatch[1]);
                $hasDuplicateSuffix = true;
            }
            $escapedNim = preg_quote($targetNim, '/');
            $matchedName = null;
            if (preg_match('/^' . $escapedNim . '[\s_\-]+(.+)$/iu', $stem, $m) === 1) {
                $matchedName = trim((string) $m[1]);
            } elseif (preg_match('/^(.+?)[\s_\-]+' . $escapedNim . '$/iu', $stem, $m) === 1) {
                $matchedName = trim((string) $m[1]);
            } elseif (strcasecmp($stem, $targetNim) === 0) {
                $matchedName = '';
            }
            if ($matchedName !== null) {
                $normalizedCandidateName = self::normalizeStudentNameValue($matchedName);
                $isExact = !$hasDuplicateSuffix
                    && $normalizedCandidateName !== ''
                    && $normalizedCandidateName === $normalizedTargetName;
                return [
                    'matched' => true,
                    'exact'   => $isExact,
                    'warning' => $isExact
                        ? null
                        : 'NIM cocok, tetapi nama pada berkas tidak identik 100% dengan data terdaftar. Periksa atau ubah pemohon jika perlu.',
                ];
            }
        }

        return ['matched' => false, 'exact' => false, 'warning' => null];
    }

    private static function normalizeStudentNameValue(string $name): string {
        $normalized = preg_replace('/[_\-]+/u', ' ', trim($name)) ?? trim($name);
        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;
        return mb_strtolower(trim($normalized), 'UTF-8');
    }

    /**
     * Mengumpulkan set nama berkas dan NIM dari baris antrean batch yang sudah ada
     * agar validasi inkremental dapat mendeteksi konflik lintas seluruh antrean.
     *
     * @param array<int, mixed> $existingQueue
     * @return array{file_names: array<string, bool>, nims: array<string, bool>}
     */
    public static function collectExistingQueueConflicts(array $existingQueue): array {
        $fileNames = [];
        $nims = [];
        foreach ($existingQueue as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $rawName = trim((string) ($entry['file_name'] ?? ''));
            if ($rawName !== '') {
                $fileNames[mb_strtolower($rawName, 'UTF-8')] = true;
            }
            $rawNim = trim((string) ($entry['nim'] ?? ''));
            if ($rawNim !== '') {
                $nims[$rawNim] = true;
            }
        }

        return [
            'file_names' => $fileNames,
            'nims'       => $nims,
        ];
    }

    /**
     * Memindai seluruh penanda tanda tangan terlihat (`{{ttd}}` / `{{ttd_*}}`) pada PDF
     * dan melaporkan penanda yatim yang tidak terikat pada langkah `sign` mana pun (ADR-0016).
     *
     * @param string[] $boundSignatureMarkers
     * @return array{success: bool, visible_markers: string[], orphan_markers: string[], error: ?string}
     */
    public static function findOrphanSignatureMarkersInPdf(string $pdfPath, array $boundSignatureMarkers): array {
        $discovery = PdfSigner::discoverSignatureMarkers($pdfPath);
        if (($discovery['status'] ?? '') !== 'success') {
            return [
                'success'         => false,
                'visible_markers' => [],
                'orphan_markers'  => [],
                'error'           => (string) ($discovery['message'] ?? 'Gagal memindai penanda tanda tangan pada PDF.'),
            ];
        }

        $normalizedBound = array_values(array_unique(array_map(
            static fn (string $m): string => strtolower(trim($m)),
            $boundSignatureMarkers
        )));
        $visibleMarkers = array_values(array_unique(array_map(
            static fn (mixed $m): string => strtolower(trim((string) $m)),
            (array) ($discovery['markers'] ?? [])
        )));
        $orphanMarkers = array_values(array_diff($visibleMarkers, $normalizedBound));

        return [
            'success'         => true,
            'visible_markers' => $visibleMarkers,
            'orphan_markers'  => $orphanMarkers,
            'error'           => null,
        ];
    }

    private function rejectBatchFile(array $fileResult, string $message, array &$errors, array &$fileResults): void {
        $fileResult['error'] = $message;
        $errors[] = (string) ($fileResult['file_name'] ?? 'Berkas') . ': ' . $message;
        $fileResults[] = $fileResult;
    }
}
