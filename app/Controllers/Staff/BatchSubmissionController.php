<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Helpers\FileUpload;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\DocumentType;
use App\Models\StaffSubmission;
use App\Models\User;
use App\Services\DocumentWorkflow;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;

class BatchSubmissionController extends Controller {
    private const MAX_STEPS = 8;
    private const MAX_FILES = 50;

    private DocumentType $documentTypeModel;
    private User $userModel;
    private StaffSubmission $staffSubmissionModel;

    public function __construct() {
        $this->documentTypeModel = new DocumentType();
        $this->userModel = new User();
        $this->staffSubmissionModel = new StaffSubmission();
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

        $docTypeUnitIds  = $context['doc_type_unit_ids'];
        $positionUnitIds = $context['jurusan_unit_ids'];
        $documentTypes   = $this->staffSubmissionModel->documentTypes($docTypeUnitIds);
        $positions       = $this->staffSubmissionModel->positionsFor($positionUnitIds);
        $students = array_map(static fn(array $student): array => [
            'name'      => (string) $student['name'],
            'nim_nip'   => (string) $student['nim_nip'],
            'unit_name' => (string) ($student['unit_name'] ?? ''),
        ], $this->userModel->getStudents((int) $context['unit_id']));
        $defaultRoutesByType = [];

        foreach ($documentTypes as $type) {
            $typeId = (int) $type['id'];
            $defaultRoutesByType[$typeId] = $this->staffSubmissionModel->defaultStepsFor(
                $typeId,
                $positionUnitIds,
                (int) $context['unit_id'],
                (int) $context['jurusan_id']
            );
        }

        $this->render('staff.batch-submission.index', [
            'title'               => 'Pengajuan Massal',
            'user'                => $currentUser,
            'unitName'            => $context['unit_name'],
            'unitType'            => $context['unit_type'],
            'documentTypes'       => $documentTypes,
            'positions'           => $positions,
            'defaultRoutesByType' => $defaultRoutesByType,
            'maxFiles'            => $this->maxUploadedFiles(),
            'students'            => $students,
            'breadcrumbs'         => [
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
            $_FILES['documents'] ?? []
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

        $prepared = $this->prepareBatchSubmission(
            $request->getBody(),
            $context,
            $_FILES['documents'] ?? []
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
        $db = Database::getInstance()->getConnection();
        if (!$db instanceof PDO) {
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

        $storedPaths = [];
        $createdDocuments = [];

        try {
            $db->beginTransaction();
            foreach ($validatedDocuments as $document) {
                $file = $document['file'];
                $student = $document['student'];
                $studentRouteSteps = $document['route_steps'];
                $initialStatus = $studentRouteSteps[0]['action_type'] === 'sign'
                    ? 'waiting_signature'
                    : 'in_verification';
                $upload = FileUpload::handlePdfUpload($file);
                if (!$upload['success'] || empty($upload['path']) || empty($upload['size'])) {
                    throw new \RuntimeException((string) ($upload['error'] ?? 'Gagal menyimpan salah satu berkas.'));
                }
                $storedPaths[] = (string) $upload['path'];

                $title = (string) $docType['name'] . ' — ' . (string) $student['name'];
                $documentId = DocumentWorkflow::createSubmission([
                    'title'                      => $title,
                    'subject'                    => 'Pengajuan Massal',
                    'document_type_id'           => (int) $typeId,
                    'created_by'                 => $userId,
                    'applicant_type'             => 'mahasiswa',
                    'applicant_user_id'          => (int) $student['user_id'],
                    'applicant_academic_unit_id' => (int) $student['academic_unit_id'],
                    'route_type'                 => 'pejabat',
                    'status'                     => $initialStatus,
                    'current_step'               => 1,
                    'notes'                      => 'Pengajuan massal oleh Staff TU. Pemeriksaan TU dilewati.',
                    'change_notes'               => 'Pengajuan massal berkas PDF',
                ], $studentRouteSteps, $userId, (string) $upload['path'], (int) $upload['size']);

                $firstRouteStep = $studentRouteSteps[0];
                $persistedFirstStep = $db->prepare("
                    SELECT d.status, d.current_step, das.approver_user_id, das.action_type
                    FROM documents d
                    JOIN document_approval_steps das
                      ON das.document_id = d.id AND das.step_order = 1
                    WHERE d.id = :document_id
                    LIMIT 1
                ");
                $persistedFirstStep->execute(['document_id' => $documentId]);
                $persisted = $persistedFirstStep->fetch(PDO::FETCH_ASSOC);
                if (
                    !$persisted
                    || (int) $persisted['current_step'] !== 1
                    || (int) $persisted['approver_user_id'] !== (int) $firstRouteStep['approver_user_id']
                    || (string) $persisted['action_type'] !== (string) $firstRouteStep['action_type']
                    || (string) $persisted['status'] !== $initialStatus
                ) {
                    throw new \RuntimeException('Langkah pertama alur tidak tersimpan sesuai pejabat tujuan.');
                }

                $codeQuery = $db->prepare('SELECT submission_code FROM documents WHERE id = ? LIMIT 1');
                $codeQuery->execute([$documentId]);
                $submissionCode = (string) $codeQuery->fetchColumn();
                $firstPosition = $positions[(int) $studentRouteSteps[0]['position_id']] ?? null;
                $firstRole = (string) $studentRouteSteps[0]['role_label'];
                $firstSigner = $firstPosition['holder_name'] ?? $firstRole;

                $createdDocuments[] = [
                    'id'              => $documentId,
                    'submission_code' => $submissionCode,
                    'title'           => (string) $docType['name'],
                    'fileName'        => (string) $file['name'],
                    'studentName'     => (string) $student['name'],
                    'nim'             => (string) $student['nim'],
                    'status'          => $initialStatus,
                    'targetSigner'    => $firstSigner . ' (' . $firstRole . ')',
                    'createdAt'       => date('d M Y, H:i') . ' WIB',
                ];
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->removeStoredFiles($storedPaths);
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

        Session::set('batch_result', [
            'batch_id'           => 'BATCH-' . date('Ymd-His'),
            'document_type_id'   => (int) $typeId,
            'doc_type_name'      => (string) $docType['name'],
            'total_submitted'    => count($createdDocuments),
            'submitted_at'       => date('d M Y, H:i') . ' WIB',
            'documents'          => $createdDocuments,
        ]);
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
     * Validasi satu batch tanpa memindahkan berkas atau membuat pengajuan.
     *
     * @return array<string, mixed>
     */
    private function prepareBatchSubmission(array $body, array $context, array $rawFiles): array {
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

        $rawSteps = json_decode((string) ($body['route_steps'] ?? ''), true);
        if (!is_array($rawSteps) || $rawSteps === [] || count($rawSteps) > self::MAX_STEPS) {
            return $this->invalidBatchPayload('Alur dokumen harus memiliki 1 sampai ' . self::MAX_STEPS . ' langkah yang valid.');
        }

        $routeSteps = [];
        foreach (array_values($rawSteps) as $index => $rawStep) {
            if (!is_array($rawStep)) {
                return $this->invalidBatchPayload('Format alur dokumen tidak valid.');
            }
            $positionId = filter_var($rawStep['position_id'] ?? null, FILTER_VALIDATE_INT);
            $actionType = (string) ($rawStep['action_type'] ?? '');
            if (
                $positionId === false
                || !isset($positions[(int) $positionId])
                || !in_array($actionType, ['sign', 'verify'], true)
            ) {
                return $this->invalidBatchPayload('Pejabat atau tindakan pada alur tidak valid untuk cakupan unit Anda.');
            }

            $position = $positions[(int) $positionId];
            $routeSteps[] = [
                'step_order'       => $index + 1,
                'position_id'      => (int) $position['id'],
                'approver_user_id' => (int) $position['holder_user_id'],
                'role_type'        => $actionType === 'sign' ? 'penandatangan' : 'verifikator',
                'role_label'       => (string) $position['short_role'],
                'action_type'      => $actionType,
            ];
        }

        if (!in_array('sign', array_column($routeSteps, 'action_type'), true)) {
            return $this->invalidBatchPayload('Alur harus memiliki minimal 1 langkah Tanda Tangan.');
        }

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

        $baseRequiredMarkers = array_values(array_unique(array_merge(
            ['{{nomor_surat}}', '{{qr_verifikasi}}'],
            $this->documentTypeModel->getActiveTemplateMarkers((int) $typeId)
        )));
        $validatedDocuments = [];
        $fileResults = [];
        $errors = [];
        $seenFileNames = [];
        $seenNims = [];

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
                'error' => null,
            ];

            if (isset($seenFileNames[$normalizedFileName])) {
                $fileResult['error'] = 'Berkas duplikat dalam satu batch (' . $fileName . ').';
                $errors[] = $fileName . ': ' . $fileResult['error'];
                $fileResults[] = $fileResult;
                continue;
            }
            $seenFileNames[$normalizedFileName] = true;

            if (!is_array($metadata)) {
                $fileResult['error'] = 'Metadata pemohon tidak valid.';
                $errors[] = $fileName . ': ' . $fileResult['error'];
                $fileResults[] = $fileResult;
                continue;
            }

            $fileValidation = FileUpload::validatePdfUpload($file);
            if (!$fileValidation['success']) {
                $fileResult['error'] = (string) ($fileValidation['error'] ?? 'Berkas PDF tidak valid.');
                $errors[] = $fileName . ': ' . $fileResult['error'];
                $fileResults[] = $fileResult;
                continue;
            }

            $nim = trim((string) ($metadata['nim'] ?? ''));
            $student = $nim !== ''
                ? $this->staffSubmissionModel->findStudentByNim($nim, $context['student_unit_ids'])
                : null;
            if ($student === null) {
                $fileResult['error'] = 'Mahasiswa tidak ditemukan dalam cakupan unit Anda.';
                $errors[] = $fileName . ': ' . $fileResult['error'];
                $fileResults[] = $fileResult;
                continue;
            }

            $fileResult['student_name'] = (string) $student['name'];
            $fileResult['nim'] = (string) $student['nim'];
            $studentNim = (string) $student['nim'];
            if (isset($seenNims[$studentNim])) {
                $fileResult['error'] = 'NIM ganda (' . $studentNim . ') untuk jenis dokumen yang sama dalam satu batch.';
                $errors[] = $fileName . ': ' . $fileResult['error'];
                $fileResults[] = $fileResult;
                continue;
            }
            $seenNims[$studentNim] = true;
            $manualSelection = filter_var($metadata['manual'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (!$manualSelection) {
                $fileIdentity = $this->filenameStudentIdentity($fileName);
                $fileNameMatchesStudent = $fileIdentity !== null
                    && $fileIdentity['nim'] === (string) $student['nim']
                    && $this->normalizeStudentName($fileIdentity['name']) === $this->normalizeStudentName((string) $student['name']);
                if (!$fileNameMatchesStudent) {
                    $fileResult['error'] = 'Gunakan format NIM_Nama.pdf yang cocok, atau pilih pemohon secara manual.';
                    $errors[] = $fileName . ': ' . $fileResult['error'];
                    $fileResults[] = $fileResult;
                    continue;
                }
            }

            try {
                $remapKaprodiByStudentUnit = strtolower(trim((string) ($context['unit_type'] ?? ''))) === 'jurusan';
                $studentRouteSteps = $this->staffSubmissionModel->resolveRouteForStudent(
                    $routeSteps,
                    $positions,
                    $student,
                    $remapKaprodiByStudentUnit
                );
            } catch (\RuntimeException $e) {
                $fileResult['error'] = $e->getMessage();
                $errors[] = $fileName . ': ' . $fileResult['error'];
                $fileResults[] = $fileResult;
                continue;
            }

            $requiredMarkers = array_values(array_unique(array_merge(
                $baseRequiredMarkers,
                $this->signatureMarkersForRoute($studentRouteSteps)
            )));
            $fileResult['expected_markers'] = $requiredMarkers;
            $markerScan = FileUpload::scanPdfMarkers((string) $file['tmp_name'], $requiredMarkers);
            $fileResult['found_markers'] = (array) ($markerScan['markers'] ?? []);
            $fileResult['missing_markers'] = (array) ($markerScan['missing'] ?? $requiredMarkers);
            if (!$markerScan['success']) {
                $fileResult['error'] = (string) ($markerScan['error'] ?? 'Penanda dokumen tidak lengkap.');
                $errors[] = $fileName . ': ' . $fileResult['error'];
                $fileResults[] = $fileResult;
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

    private function signatureMarkersForRoute(array $routeSteps): array {
        $markers = [];
        foreach ($routeSteps as $step) {
            if (($step['action_type'] ?? '') === 'sign') {
                $markers[] = DocumentType::signatureMarkerForRole((string) $step['role_label']);
            }
        }
        return $markers;
    }

    private function filenameStudentIdentity(string $fileName): ?array {
        $baseName = basename(str_replace('\\', '/', $fileName));
        if (preg_match('/^(\d{8,12})_(.+)\.pdf$/iu', $baseName, $matches) !== 1) {
            return null;
        }

        return [
            'nim' => (string) $matches[1],
            'name' => str_replace('_', ' ', trim((string) $matches[2])),
        ];
    }

    private function normalizeStudentName(string $name): string {
        $normalized = str_replace('_', ' ', trim($name));
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
        return mb_strtolower($normalized, 'UTF-8');
    }

    private function removeStoredFiles(array $relativePaths): void {
        $protectedDirs = [
            realpath(BASE_PATH . '/public/uploads') ?: (BASE_PATH . '/public/uploads'),
            realpath(BASE_PATH . '/public/uploads/documents') ?: (BASE_PATH . '/public/uploads/documents'),
            realpath(BASE_PATH . '/uploads') ?: (BASE_PATH . '/uploads'),
            realpath(BASE_PATH . '/uploads/documents') ?: (BASE_PATH . '/uploads/documents'),
        ];

        foreach ($relativePaths as $relativePath) {
            $relativePath = ltrim(str_replace('\\', '/', (string) $relativePath), '/');
            foreach ([BASE_PATH . '/' . $relativePath, BASE_PATH . '/public/' . $relativePath] as $path) {
                if (is_file($path)) {
                    @unlink($path);
                    $dir = dirname($path);
                    $realDir = realpath($dir) ?: $dir;
                    if (is_dir($dir) && !in_array($realDir, $protectedDirs, true)) {
                        $entries = @scandir($dir);
                        if (is_array($entries) && count(array_diff($entries, ['.', '..'])) === 0) {
                            @rmdir($dir);
                        }
                    }
                }
            }
        }
    }
}
