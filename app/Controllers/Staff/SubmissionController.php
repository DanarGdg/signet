<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Helpers\FileUpload;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Helpers\SubmissionIdempotency;
use App\Models\DocumentType;
use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * Ajukan Dokumen (Staff TU).
 * Berkas: app/Controllers/Staff/SubmissionController.php
 *
 * Routes:
 *   GET  /staff/submissions/create      -> create()
 *   POST /staff/submissions/store       -> store()
 *   GET  /staff/submissions/applicants  -> applicants()   (JSON, pencarian pemohon)
 *
 * Skema: database/schema.sql + database/seeds.sql
 *   documents(staff_id, student_id, signer_id, on_behalf_type, on_behalf_lecturer_id,
 *             route_type, status, current_step)
 *   verification_steps(verifier_id -> lecturers.id, role_label, action_type)
 *
 * Tiga jenis pemohon: mahasiswa (student), dosen (lecturer), internal (surat jurusan).
 */
class SubmissionController extends Controller {
    private const REDIRECT_AFTER_STORE = '/staff/pengajuan-saya/dalam-proses';
    private const MAX_STEPS            = 8;
    private const MAX_FILE_BYTES       = 10 * 1024 * 1024;

    private StaffSubmission $model;

    public function __construct() {
        $this->model = new StaffSubmission();
    }

    // =========================================================================
    // GET /staff/submissions/create
    // =========================================================================
    public function create(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user   = Session::get('user') ?? [];
        $ctx    = $this->model->staffContext($userId);

        if ($ctx === null) {
            Flash::set('error', 'Data Staff TU tidak ditemukan. Hubungi Master Admin.');
            $this->redirect('/staff/dashboard');
            return;
        }

        $old    = Session::get('old_input', []);
        $errors = Session::get('form_errors', []);

        // Deteksi parameter ?from=<id> dari tombol Ajukan Ulang / Unggah Ulang pada Pengajuan Saya (Ticket 07)
        $fromDocId = (int) ($request->input('from') ?? $request->query('from', 0));
        if ($fromDocId > 0) {
            $resubmitSource = $this->model->findResubmissionSource($fromDocId, $userId);
            if ($resubmitSource !== null) {
                if (empty($old['title'])) {
                    $old['title'] = $resubmitSource['title'];
                }
                if (empty($old['document_type_id']) && $resubmitSource['document_type_id'] > 0) {
                    $old['document_type_id'] = $resubmitSource['document_type_id'];
                }
                if (empty($old['subject_type'])) {
                    $old['subject_type'] = $resubmitSource['subject_type'];
                }
                if (empty($old['applicant_id']) && $resubmitSource['applicant_id'] > 0) {
                    $old['applicant_id'] = $resubmitSource['applicant_id'];
                }
                if ((!isset($old['notes']) || $old['notes'] === '') && $resubmitSource['notes'] !== '') {
                    $old['notes'] = $resubmitSource['notes'];
                }
                if (empty($old['route_steps']) && !empty($resubmitSource['route_steps'])) {
                    $old['route_steps'] = json_encode($resubmitSource['route_steps']);
                }
            }
        }

        // Deteksi parameter from_request dari Tiket Permintaan Dosen (ADR-0007, isolasi Jurusan induk & status aktif)
        $rawFromRequest = $request->input('from_request') ?? $request->query('from_request', $old['from_request_id'] ?? 0);
        $fromRequestId = is_numeric($rawFromRequest) ? (int) $rawFromRequest : 0;
        $requestTicket = null;

        if ($fromRequestId > 0) {
            $resolvedTicket = $this->resolveProcessableRequestTicket($fromRequestId, (array) ($ctx['jurusan_unit_ids'] ?? []));
            if ($resolvedTicket['ticket'] !== null) {
                $requestTicket = $resolvedTicket['ticket'];
                if (empty($old['title'])) {
                    $purposeTitle = trim((string) ($requestTicket['purpose'] ?? ''));
                    $old['title'] = $purposeTitle !== '' ? $purposeTitle : (string) ($requestTicket['title'] ?? '');
                }
                if (empty($old['subject_type'])) {
                    $old['subject_type'] = 'dosen';
                }
                if (empty($old['applicant_id'])) {
                    $old['applicant_id'] = (int) ($requestTicket['requester_id'] ?? 0);
                }
            } else {
                // Tolak prefill untuk tiket jurusan lain, berstatus final, atau sudah tertaut dokumen resmi aktif
                if (empty($errors) && $resolvedTicket['error'] !== null) {
                    Flash::set('danger', $resolvedTicket['error']);
                }
                $fromRequestId = 0;
                $requestTicket = null;
            }
        }

        $subjectType = in_array((string) ($old['subject_type'] ?? ''), ['mahasiswa', 'dosen', 'internal'], true)
            ? (string) $old['subject_type']
            : 'mahasiswa';

        $documentTypes = $this->model->documentTypes($ctx['doc_type_unit_ids']);
        if ($this->isLainnyaRequestTicket($requestTicket)) {
            $lainnyaEntry = $this->findSystemLainnyaEntry();
            if ($lainnyaEntry !== null) {
                $documentTypes = $this->prependSystemLainnyaType($documentTypes, $lainnyaEntry);
                if (empty($old['document_type_id']) && !$request->query('type')) {
                    $selectedTypeId = (int) $lainnyaEntry['id'];
                }
            }
        }
        $activeDocTypeIds = array_map(static fn (array $t): int => (int) $t['id'], $documentTypes);

        $selectedTypeId = $selectedTypeId ?? (int) ($old['document_type_id'] ?? $request->query('type', 0));
        if ($selectedTypeId <= 0 && $requestTicket && !empty($requestTicket['document_type_id'])) {
            $ticketDocTypeId = (int) $requestTicket['document_type_id'];
            if (in_array($ticketDocTypeId, $activeDocTypeIds, true)) {
                $selectedTypeId = $ticketDocTypeId;
            } elseif (empty($errors)) {
                Flash::set('warning', 'Jenis dokumen pada Tiket Permintaan Dosen tidak aktif atau berada di luar cakupan unit Anda. Silakan pilih jenis dokumen yang sesuai.');
            }
        }
        if ($selectedTypeId > 0 && !in_array($selectedTypeId, $activeDocTypeIds, true)) {
            $selectedTypeId = 0;
        }
        if ($selectedTypeId <= 0 && !empty($documentTypes)) {
            $selectedTypeId = (int) $documentTypes[0]['id'];
        }

        // Data bantu per jenis dokumen agar pergantian jenis di form tidak perlu reload.
        $templatesByType    = [];
        $defaultStepsByType = [];
        foreach ($documentTypes as $type) {
            $typeId = (int) $type['id'];
            $templatesByType[$typeId]    = $this->model->templatesFor($typeId, $ctx['doc_type_unit_ids']);
            $defaultStepsByType[$typeId] = $this->model->defaultStepsFor(
                $typeId,
                $ctx['jurusan_unit_ids'],
                (int) $ctx['unit_id'],
                (int) $ctx['jurusan_id']
            );
        }

        $positions = $this->model->positionsFor($ctx['jurusan_unit_ids']);

        $selectedApplicant = null;
        if ($subjectType !== 'internal' && !empty($old['applicant_id'])) {
            $unitLabelOverride = $this->model->applicantUnitLabelForContext($ctx, $subjectType);
            $selectedApplicant = $this->model->findApplicant(
                (int) $old['applicant_id'],
                $subjectType,
                $this->model->applicantScopeForContext($ctx, $subjectType),
                $unitLabelOverride
            );
            if ($selectedApplicant === null && $requestTicket && (int) $old['applicant_id'] === (int) $requestTicket['requester_id']) {
                $ticketUnitLabel = $unitLabelOverride ?? (string) ($requestTicket['requester_unit'] ?? '');
                $selectedApplicant = [
                    'id'               => (int) $requestTicket['requester_id'],
                    'user_id'          => (int) $requestTicket['requester_id'],
                    'name'             => (string) ($requestTicket['requester_name'] ?? 'Dosen Pemohon'),
                    'meta'             => (string) ($requestTicket['requester_nip'] ?? '') . ($ticketUnitLabel !== '' ? ' — ' . $ticketUnitLabel : ''),
                    'type'             => 'dosen',
                    'academic_unit_id' => (int) ($ctx['jurusan_id'] ?? $requestTicket['academic_unit_id'] ?? $ctx['unit_id'] ?? 1),
                ];
            }
        }

        // Langkah alur: pakai isian lama bila valid, jika tidak pakai default approval_routes.
        $validPositionIds = array_map('intval', array_column($positions, 'id'));
        $initialSteps     = [];
        foreach ($this->decodeSteps((string) ($old['route_steps'] ?? '')) as $step) {
            if (in_array($step['position_id'], $validPositionIds, true)) {
                $initialSteps[] = $step;
            }
        }
        if (empty($initialSteps)) {
            $initialSteps = $defaultStepsByType[$selectedTypeId] ?? [];
        }

        $templates = $templatesByType[$selectedTypeId] ?? [];

        $staff = [
            'name'       => (string) ($ctx['name'] ?? ($user['name'] ?? 'Staff TU')),
            'role_label' => 'Staff TU',
            'unit_name'  => (string) ($ctx['unit_name'] ?? ''),
            'unit_type'  => (string) ($ctx['unit_type'] ?? 'prodi'),
            'prodi_name' => (string) ($ctx['unit_name'] ?? 'Teknik Informatika'),
        ];

        $submissionToken = SubmissionIdempotency::issue('staff');

        $this->render('staff.submissions.create', [
            'title'              => 'Ajukan Dokumen',
            'stylesheets'        => ['css/staff-submission.css'],
            'user'               => $user,
            'staff'              => $staff,
            'documentTypes'      => $documentTypes,
            'selectedTypeId'     => $selectedTypeId,
            'templates'          => $templates,
            'templatesByType'    => $templatesByType,
            'defaultStepsByType' => $defaultStepsByType,
            'positions'          => $positions,
            'initialSteps'       => $initialSteps,
            'subjectType'        => $subjectType,
            'selectedApplicant'  => $selectedApplicant,
            'fromRequestId'      => $fromRequestId,
            'requestTicket'      => $requestTicket,
            'submissionToken'    => $submissionToken,
            'old'                => $old,
            'errors'             => $errors,
        ], 'staff');

        Session::remove('form_errors');
        Session::remove('old_input');
    }

    // =========================================================================
    // GET /staff/submissions/applicants?type=mahasiswa|dosen&q=...  (JSON)
    // =========================================================================
    public function applicants(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $ctx    = $this->model->staffContext($userId);

        $type = (string) $request->input('type');
        if ($ctx === null || !in_array($type, ['mahasiswa', 'dosen'], true)) {
            $this->json(['items' => []]);
            return;
        }

        $q     = trim((string) $request->input('q'));
        $items = $this->model->searchApplicants(
            $type,
            $this->model->applicantScopeForContext($ctx, $type),
            $q,
            20,
            $this->model->applicantUnitLabelForContext($ctx, $type)
        );

        $this->json(['items' => $items]);
    }

    // =========================================================================
    // POST /staff/submissions/validate-pdf  (JSON, pindai penanda PDF nyata)
    // =========================================================================
    public function validatePdf(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $ctx    = $this->model->staffContext($userId);

        if ($ctx === null) {
            $response->status(403)->json([
                'success' => false,
                'verified' => false,
                'error' => 'Data Staff TU tidak ditemukan. Hubungi Master Admin.',
            ]);
            return;
        }

        $file = $_FILES['document'] ?? [];
        $validation = FileUpload::validatePdfUpload(is_array($file) ? $file : []);
        if (!$validation['success']) {
            $response->status(422)->json([
                'success' => false,
                'verified' => false,
                'error' => $validation['error'],
            ]);
            return;
        }

        $expectedMarkers = [];
        $rawRouteSteps = (string) $request->input('route_steps', '');
        if ($rawRouteSteps !== '') {
            $decodedSteps = $this->decodeSteps($rawRouteSteps);
            if ($decodedSteps !== []) {
                foreach ($decodedSteps as $decodedStep) {
                    if ($decodedStep['action'] === 'sign'
                        && !empty($decodedStep['signature_marker'])
                        && preg_match(DocumentType::NUMBERED_TTD_PATTERN, (string) $decodedStep['signature_marker']) !== 1) {
                        $response->status(422)->json([
                            'success'  => false,
                            'verified' => false,
                            'error'    => 'Slot penanda ' . $decodedStep['signature_marker'] . ' tidak valid. Gunakan format bernomor seperti {{ttd_1}}, {{ttd_2}}, dst.',
                        ]);
                        return;
                    }
                }
                $resolvedSteps = $this->resolveStepSignatureMarkers($decodedSteps);
                $requiresLetterNumber = true;
                $isSysLainnya = false;
                $typeId = (int) $request->input('document_type_id', 0);
                if ($typeId > 0) {
                    $foundType = false;
                    foreach ($this->model->documentTypes($ctx['doc_type_unit_ids']) as $docType) {
                        if ((int) $docType['id'] === $typeId) {
                            $requiresLetterNumber = (int) ($docType['requires_letter_number'] ?? 1) === 1;
                            $isSysLainnya = (string) ($docType['code'] ?? '') === DocumentType::CODE_LAINNYA;
                            $foundType = true;
                            break;
                        }
                    }
                    if (!$foundType) {
                        $lainnyaEntry = $this->findSystemLainnyaEntry();
                        $fromRequestId = (int) $request->input('from_request_id', 0);
                        if ($lainnyaEntry !== null && (int) $lainnyaEntry['id'] === $typeId && $fromRequestId > 0) {
                            $resolvedTicket = $this->resolveProcessableRequestTicket($fromRequestId, (array) ($ctx['jurusan_unit_ids'] ?? []));
                            if ($this->isLainnyaRequestTicket($resolvedTicket['ticket'])) {
                                $requiresLetterNumber = false;
                                $isSysLainnya = true;
                            }
                        }
                    }
                }
                $expectedMarkers = $this->buildExpectedPdfMarkers($resolvedSteps, $requiresLetterNumber, $isSysLainnya);
            }
        }

        if ($expectedMarkers === []) {
            $rawMarkers = $request->input('markers', '');
            $decodedMarkers = is_string($rawMarkers) ? json_decode($rawMarkers, true) : $rawMarkers;
            if (is_array($decodedMarkers)) {
                foreach ($decodedMarkers as $marker) {
                    $m = trim((string) $marker);
                    if ($m !== '') {
                        $expectedMarkers[] = $m;
                    }
                }
            }
        }
        if ($expectedMarkers === []) {
            $expectedMarkers = ['{{nomor_surat}}', '{{qr_verifikasi}}'];
        }
        $expectedMarkers = array_values(array_unique($expectedMarkers));

        $scan = FileUpload::scanPdfMarkers((string) $file['tmp_name'], $expectedMarkers);
        if (!$scan['success']) {
            $response->status(422)->json([
                'success'  => false,
                'verified' => false,
                'required' => $expectedMarkers,
                'markers'  => $scan['markers'],
                'missing'  => $scan['missing'],
                'hidden'   => $scan['hidden'],
                'error'    => $scan['error'],
            ]);
            return;
        }

        // ADR-0016: tolak berkas dengan penanda {{ttd_*}} / {{ttd}} yatim yang tidak terikat langkah Tanda Tangan
        $boundSignMarkers = array_values(array_filter(
            $expectedMarkers,
            static fn (string $m): bool => $m === '{{ttd}}' || str_starts_with($m, '{{ttd_')
        ));
        $discovery = \App\Helpers\PdfSigner::discoverSignatureMarkers((string) $file['tmp_name']);
        $discoveryOk = ($discovery['status'] ?? '') === 'success';
        $visibleSignMarkers = $discoveryOk ? array_values((array) ($discovery['markers'] ?? [])) : [];
        $orphanMarkers = $discoveryOk ? array_values(array_diff($visibleSignMarkers, $boundSignMarkers)) : [];
        if (!$discoveryOk || $orphanMarkers !== []) {
            $orphanList = implode(', ', $orphanMarkers);
            $errMsg = !$discoveryOk
                ? (string) ($discovery['message'] ?? 'Gagal memindai penanda tanda tangan pada PDF.')
                : "Berkas PDF masih menyisakan penanda tanda tangan yatim ({$orphanList}) yang tidak terikat ke langkah Tanda Tangan mana pun (ADR-0016).";
            $response->status(422)->json([
                'success'        => false,
                'verified'       => false,
                'required'       => $expectedMarkers,
                'markers'        => $scan['markers'],
                'missing'        => [],
                'hidden'         => $scan['hidden'],
                'orphan_markers' => $orphanMarkers,
                'error'          => $errMsg,
            ]);
            return;
        }

        $response->json([
            'success'        => true,
            'verified'       => true,
            'required'       => $expectedMarkers,
            'markers'        => $scan['markers'],
            'missing'        => [],
            'hidden'         => [],
            'orphan_markers' => [],
            'message'        => 'Semua penanda wajib ditemukan pada PDF.',
        ]);
    }

    // =========================================================================
    // POST /staff/submissions/store
    // =========================================================================
    public function store(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $ctx    = $this->model->staffContext($userId);

        if ($ctx === null) {
            Flash::set('error', 'Data Staff TU tidak ditemukan. Hubungi Master Admin.');
            $this->redirect('/staff/dashboard');
            return;
        }

        $body            = $request->getBody();
        $submissionToken = (string) ($body['submission_token'] ?? '');
        if (SubmissionIdempotency::peekStatus('staff', $submissionToken) === 'duplicate') {
            $this->redirect(self::REDIRECT_AFTER_STORE);
            return;
        }
        $title           = trim((string) ($body['title'] ?? ''));
        $notes       = trim((string) ($body['notes'] ?? ''));
        $subjectType = (string) ($body['subject_type'] ?? '');
        $typeId      = (int) ($body['document_type_id'] ?? 0);
        $declaration = !empty($body['declaration']);
        $errors      = [];

        // --- 1. Validasi input teks ---
        if ($title === '') {
            $errors['title'] = 'Perihal wajib diisi.';
        } elseif (mb_strlen($title) > 255) {
            $errors['title'] = 'Perihal maksimal 255 karakter.';
        }
        if (mb_strlen($notes) > 500) {
            $errors['notes'] = 'Catatan maksimal 500 karakter.';
        }
        if (!in_array($subjectType, ['mahasiswa', 'dosen', 'internal'], true)) {
            $errors['general'] = 'Jenis "Atas Nama" tidak valid.';
        }
        if (!$declaration) {
            $errors['declaration'] = 'Anda harus mencentang pernyataan ini sebelum mengajukan dokumen.';
        }

        // --- 2. Resolusi Tiket Permintaan Dosen (jika diajukan dari from_request_id) & validasi jenis dokumen ---
        $fromRequestId = (int) ($body['from_request_id'] ?? 0);
        $linkedTicket  = null;
        if ($fromRequestId > 0) {
            $resolvedTicket = $this->resolveProcessableRequestTicket($fromRequestId, (array) ($ctx['jurusan_unit_ids'] ?? []));
            if ($resolvedTicket['ticket'] !== null) {
                $linkedTicket = $resolvedTicket['ticket'];
            } else {
                $errors['general'] = $resolvedTicket['error'] ?? 'Tiket Permintaan Dosen tidak valid.';
            }
        }

        $documentTypes = $this->model->documentTypes($ctx['doc_type_unit_ids']);
        if ($this->isLainnyaRequestTicket($linkedTicket)) {
            $lainnyaEntry = $this->findSystemLainnyaEntry();
            if ($lainnyaEntry !== null) {
                $documentTypes = $this->prependSystemLainnyaType($documentTypes, $lainnyaEntry);
            }
        }
        $typeById = [];
        foreach ($documentTypes as $type) {
            $typeById[(int) $type['id']] = $type;
        }
        if ($typeId <= 0) {
            $errors['document_type_id'] = 'Jenis dokumen wajib dipilih.';
        } elseif (!isset($typeById[$typeId])) {
            $errors['document_type_id'] = 'Jenis dokumen tidak valid untuk unit Anda.';
        }

        // --- 3. Validasi pemohon ---
        $applicantId = (int) ($body['applicant_id'] ?? 0);
        $applicant   = null;
        if ($subjectType === 'mahasiswa' || $subjectType === 'dosen') {
            $applicant = $applicantId > 0
                ? $this->model->findApplicant(
                    $applicantId,
                    $subjectType,
                    $this->model->applicantScopeForContext($ctx, $subjectType)
                )
                : null;
            if ($applicant === null) {
                $errors['applicant_id'] = 'Pemohon wajib dipilih dari daftar.';
            }
        } else {
            $applicantId = 0;
        }

        // --- 3b. Validasi kesesuaian pemohon dengan Tiket Permintaan Dosen ---
        if ($linkedTicket !== null) {
            $expectedRequesterId = (int) ($linkedTicket['requester_id'] ?? 0);
            if ($subjectType !== 'dosen' || $applicant === null || (int) $applicant['user_id'] !== $expectedRequesterId) {
                $requesterLabel = (string) ($linkedTicket['requester_name'] ?? 'Dosen Pemohon');
                $errors['applicant_id'] = 'Pemohon dokumen resmi harus sesuai dengan dosen pemohon pada Tiket Permintaan Dosen (' . $requesterLabel . ').';
            }
        }

        // --- 4. Validasi alur (verification_steps) ---
        $positions = [];
        foreach ($this->model->positionsFor($ctx['jurusan_unit_ids']) as $position) {
            $positions[(int) $position['id']] = $position;
        }

        $routeType    = isset($typeById[$typeId]) ? (string) $typeById[$typeId]['category'] : 'pejabat';
        $requireSteps = $routeType !== 'tanda_tangan_mandiri';
        $rawSteps     = $this->decodeSteps((string) ($body['route_steps'] ?? ''));

        if ($requireSteps) {
            $stepError = $this->validateSteps($rawSteps, $positions);
            if ($stepError !== null) {
                $errors['route_steps'] = $stepError;
            }
        } else {
            // Dokumen tanda tangan mandiri tidak melewati verifikasi berjenjang.
            $rawSteps = [];
        }

        // --- 5. Validasi berkas ---
        $upload = ['success' => false, 'path' => null, 'size' => null, 'error' => 'Harap unggah dokumen terlebih dahulu.'];
        $docFile = $_FILES['document'] ?? null;
        $hasDocumentUploadAttempt = is_array($docFile)
            && (int) ($docFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($hasDocumentUploadAttempt) {
            // Jika pengguna mencoba mengunggah berkas baru (termasuk bila melebihi batas PHP seperti UPLOAD_ERR_INI_SIZE),
            // jangan pernah diam-diam mundur ke lampiran praisi lama.
            $upload = FileUpload::handlePdfUpload($docFile);
        } elseif (!empty($body['prefilled_file_path'])) {
            $verifiedAttachmentPath = ($linkedTicket !== null)
                ? $this->model->findAuthorizedRequestAttachmentPath(
                    $fromRequestId,
                    (string) $body['prefilled_file_path'],
                    (array) ($ctx['jurusan_unit_ids'] ?? [])
                )
                : null;
            if ($verifiedAttachmentPath === null) {
                $upload = [
                    'success' => false,
                    'path'    => null,
                    'size'    => null,
                    'error'   => 'Berkas lampiran praisi tidak valid atau bukan milik tiket permintaan dosen yang sah.',
                ];
            } else {
                $upload = FileUpload::copyExistingFileToDocumentStorage($verifiedAttachmentPath);
            }
        }
        if (!$upload['success']) {
            $errors['document'] = $upload['error'] ?? 'Berkas tidak valid.';
        }

        $hasLetterNumberMarker = 0;
        if ($requireSteps && empty($errors)) {
            $rawSteps = $this->resolveStepSignatureMarkers($rawSteps);
            $requiresLetterNumber = (int) ($typeById[$typeId]['requires_letter_number'] ?? 1) === 1;
            $isSysLainnya = (string) ($typeById[$typeId]['code'] ?? '') === DocumentType::CODE_LAINNYA;
            $expectedMarkers = $this->buildExpectedPdfMarkers($rawSteps, $requiresLetterNumber, $isSysLainnya);
            $storedPdfAbs = BASE_PATH . '/' . ltrim((string) $upload['path'], '/');
            $markerScan = FileUpload::scanPdfMarkers($storedPdfAbs, $expectedMarkers);
            if (!$markerScan['success']) {
                $errors['document'] = $markerScan['error'] ?? 'Penanda sistem wajib belum lengkap pada PDF.';
            } else {
                $hasLetterNumberMarker = ($requiresLetterNumber || !empty($markerScan['has_nomor_surat'])) ? 1 : 0;
                $boundSignMarkers = array_values(array_filter(
                    array_map(
                        static fn (array $s): string => ($s['action'] === 'sign' && !empty($s['signature_marker'])) ? (string) $s['signature_marker'] : '',
                        $rawSteps
                    ),
                    static fn (string $m): bool => $m !== ''
                ));
                try {
                    \App\Services\DocumentWorkflow::validatePdfSignatureMarkers(
                        (string) $upload['path'],
                        $boundSignMarkers,
                        [],
                        requireAllPdfMarkersBound: true,
                        failClosedOnMissingPdf: true
                    );
                } catch (\RuntimeException $e) {
                    $errors['document'] = $e->getMessage();
                }
            }
        }

        if (!empty($errors)) {
            if (!empty($upload['path'])) {
                FileUpload::deleteStoredFile((string) $upload['path'], true);
            }
            $preserveFromRequest = $linkedTicket !== null ? $fromRequestId : null;
            $this->backWithErrors($errors, $body, $preserveFromRequest);
            return;
        }

        // --- 6. Susun data dokumen polimorfik v2 (ADR 0002) ---
        $applicantType = match ($subjectType) {
            'dosen'    => 'dosen',
            'internal' => 'unit_internal',
            default    => 'mahasiswa',
        };

        $applicantUserId = null;
        $applicantUnitId = null;

        if ($applicantType === 'unit_internal') {
            $applicantUnitId = (int) $ctx['jurusan_id'];
        } elseif ($applicant !== null) {
            $applicantUserId = (int) $applicant['user_id'];
            $applicantUnitId = $applicantType === 'dosen'
                ? (int) $ctx['jurusan_id']
                : (int) ($applicant['academic_unit_id'] ?? $ctx['unit_id']);
        }

        // Bangun langkah persetujuan dengan signature_marker eksplisit
        $steps = [];
        foreach ($rawSteps as $step) {
            $position = $positions[$step['position_id']];
            $action   = $step['action'] === 'sign' ? 'sign' : 'verify';
            $roleLabel = !empty($step['role_label'])
                ? (string) $step['role_label']
                : (string) ($position['short_role'] ?? ($position['label'] ?? 'Verifikator'));

            $steps[] = [
                'approver_user_id' => (int) $position['holder_user_id'],
                'role_label'       => $roleLabel,
                'role_type'        => $action === 'sign' ? 'penandatangan' : 'verifikator',
                'action_type'      => $action,
                'signature_marker' => $action === 'sign' ? ($step['signature_marker'] ?? null) : null,
            ];
        }

        // Status awal: langsung ke verifikator/penandatangan pertama karena pemeriksaan TU dilewati
        $status = 'in_verification';
        if (!empty($steps) && ($steps[0]['action_type'] ?? '') === 'sign') {
            $status = 'waiting_signature';
        } elseif ($routeType === 'tanda_tangan_mandiri') {
            $status = 'signed';
        }

        if (SubmissionIdempotency::consume('staff', $submissionToken) === 'duplicate') {
            if (!empty($upload['path'])) {
                FileUpload::deleteStoredFile((string) $upload['path'], true);
            }
            $this->redirect(self::REDIRECT_AFTER_STORE);
            return;
        }

        $docPayload = [
            'title'                      => $title,
            'subject'                    => null,
            'document_type_id'           => $typeId,
            'applicant_type'             => $applicantType,
            'applicant_user_id'          => $applicantUserId,
            'applicant_academic_unit_id' => $applicantUnitId,
            'route_type'                 => $routeType,
            'status'                     => $status,
            'current_step'               => 1,
            'has_letter_number_marker'   => $hasLetterNumberMarker,
            'notes'                      => $notes !== '' ? $notes : null,
            'submitter_user_id'          => $userId,
        ];
        $versionPayload = [
            'file_path' => (string) $upload['path'],
            'file_size' => (int) $upload['size'],
            'note'      => 'Pengajuan Staff TU atas nama ' . ($subjectType === 'internal' ? 'Unit Internal' : ucfirst($subjectType)),
        ];

        $result = null;
        if ($linkedTicket !== null && $fromRequestId > 0) {
            // Bungkus pembuatan dokumen + penautan Tiket Permintaan Dosen dalam satu transaksi atomik
            // agar perubahan status tiket bersamaan (TOCTOU) tidak meninggalkan dokumen yatim.
            $db = \Core\Database::getInstance()->getConnection();
            $reqModel = new PermintaanDosen();
            if ($db !== null) {
                $startedTx = !$db->inTransaction();
                if ($startedTx) {
                    $db->beginTransaction();
                    $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
                }
                try {
                    $result = $this->model->createDocument($docPayload, $steps, $versionPayload);
                    if ($result === null) {
                        throw new \RuntimeException('Gagal membuat dokumen resmi.');
                    }
                    $linkedOk = $reqModel->linkOfficialDocument(
                        $fromRequestId,
                        (int) $result['id'],
                        $title,
                        (string) $result['code'],
                        $userId,
                        (array) ($ctx['jurusan_unit_ids'] ?? []),
                        $status
                    );
                    if (!$linkedOk) {
                        if ($startedTx && $db->inTransaction()) {
                            $db->rollBack();
                        }
                        FileUpload::deleteStoredFile((string) $upload['path'], true);
                        Flash::set('danger', 'Tiket Permintaan Dosen sudah berstatus final atau tertaut ke dokumen resmi lain sehingga pengajuan dibatalkan.');
                        $this->redirect('/staff/permintaan-dosen/' . $fromRequestId);
                        return;
                    }
                    if ($startedTx) {
                        $db->commit();
                    }
                } catch (\Throwable $e) {
                    if ($startedTx && $db->inTransaction()) {
                        $db->rollBack();
                    }
                    $result = null;
                }
            }
        } else {
            $result = $this->model->createDocument($docPayload, $steps, $versionPayload);
        }

        if ($result === null) {
            FileUpload::deleteStoredFile((string) ($upload['path'] ?? ''), true);
            Session::set('old_input', $body);
            Flash::set('error', 'Terjadi kesalahan saat menyimpan pengajuan. Silakan coba lagi.');
            $retryUrl = '/staff/submissions/create';
            if ($linkedTicket !== null && $fromRequestId > 0) {
                $retryUrl .= '?from_request=' . $fromRequestId;
            }
            $this->redirect($retryUrl);
            return;
        }

        Flash::set('success', 'Pengajuan "' . $title . '" berhasil disimpan dengan nomor ' . $result['code'] . '.');
        $this->redirect(self::REDIRECT_AFTER_STORE);
    }

    // =========================================================================
    // Pembantu
    // =========================================================================

    private function backWithErrors(array $errors, array $body, ?int $preserveFromRequestId = null): void {
        if (!empty($errors['document'])) {
            unset($body['prefilled_file_path'], $body['prefilled_file_name']);
        }
        Session::set('form_errors', $errors);
        Session::set('old_input', $body);
        $url = '/staff/submissions/create';
        if ($preserveFromRequestId !== null && $preserveFromRequestId > 0) {
            $url .= '?from_request=' . $preserveFromRequestId;
        }
        $this->redirect($url);
    }

    /**
     * Membaca JSON langkah dari form; menerima position_id, action, serta opsional role_label & signature_marker.
     *
     * @return array<int, array{position_id:int, action:string, role_label:?string, signature_marker:?string}>
     */
    private function decodeSteps(string $json): array {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }

        $steps = [];
        foreach ($data as $row) {
            if (!is_array($row)
                || !isset($row['position_id'], $row['action'])
                || !is_numeric($row['position_id'])
                || !in_array($row['action'], ['sign', 'approve', 'verify'], true)) {
                return [];
            }

            $action = $row['action'] === 'sign' ? 'sign' : 'approve';
            $rawRoleLabel = isset($row['role_label']) ? trim((string) $row['role_label']) : '';
            $rawMarker = isset($row['signature_marker']) ? strtolower(trim((string) $row['signature_marker'])) : '';

            $steps[] = [
                'position_id'      => (int) $row['position_id'],
                'action'           => $action,
                'role_label'       => $rawRoleLabel !== '' ? $rawRoleLabel : null,
                'signature_marker' => ($action === 'sign' && $rawMarker !== '') ? $rawMarker : null,
            ];
        }

        return $steps;
    }

    /** @param array<int, array<string, mixed>> $positions */
    private function validateSteps(array $steps, array $positions): ?string {
        if (!$steps) {
            return 'Alur harus memiliki minimal 1 langkah.';
        }
        if (count($steps) > self::MAX_STEPS) {
            return 'Alur maksimal ' . self::MAX_STEPS . ' langkah.';
        }
        if (!in_array('sign', array_column($steps, 'action'), true)) {
            return 'Tambahkan minimal 1 langkah Tanda Tangan.';
        }
        if (count(array_unique(array_column($steps, 'position_id'))) !== count($steps)) {
            return 'Satu jabatan hanya boleh muncul sekali dalam alur.';
        }

        $usedMarkers = [];
        foreach ($steps as $step) {
            if (!isset($positions[$step['position_id']])) {
                return 'Ada jabatan yang tidak valid untuk jurusan ini.';
            }

            $position = $positions[$step['position_id']];
            if (empty($position['holder_name'])) {
                return 'Jabatan ' . ($position['label'] ?? '') . ' belum memiliki pemegang.';
            }

            if ($step['action'] === 'sign' && !empty($step['signature_marker'])) {
                $marker = (string) $step['signature_marker'];
                if (preg_match(DocumentType::NUMBERED_TTD_PATTERN, $marker) !== 1) {
                    return 'Slot penanda ' . $marker . ' tidak valid. Gunakan format bernomor seperti {{ttd_1}}, {{ttd_2}}, dst.';
                }
                if (isset($usedMarkers[$marker])) {
                    return 'Slot penanda ' . $marker . ' dipilih oleh lebih dari satu langkah Tanda Tangan.';
                }
                $usedMarkers[$marker] = true;
            }
        }

        return null;
    }

    /**
     * Mengisi otomatis slot `{{ttd_1}}`, `{{ttd_2}}`, dst. pada langkah `sign`
     * yang belum memiliki `signature_marker` eksplisit.
     *
     * @param array<int, array{position_id:int, action:string, role_label:?string, signature_marker:?string}> $steps
     * @return array<int, array{position_id:int, action:string, role_label:?string, signature_marker:?string}>
     */
    private function resolveStepSignatureMarkers(array $steps): array {
        $signRawMarkers = [];
        foreach ($steps as $step) {
            if ($step['action'] === 'sign') {
                $signRawMarkers[] = $step['signature_marker'] ?? null;
            }
        }
        $assigned = DocumentType::assignNumberedSignatureMarkers($signRawMarkers);
        $signIdx = 0;

        foreach ($steps as &$step) {
            if ($step['action'] === 'sign') {
                $step['signature_marker'] = $assigned[$signIdx++] ?? null;
            } else {
                $step['signature_marker'] = null;
            }
        }
        unset($step);

        return $steps;
    }

    /**
     * Menghitung daftar penanda PDF wajib dari konfigurasi nomor surat dan slot `signature_marker` langkah `sign`.
     * Untuk jenis sistem SYS-LAINNYA, `{{nomor_surat}}` dan `{{qr_verifikasi}}` bersifat opsional.
     *
     * @param array<int, array{position_id:int, action:string, role_label:?string, signature_marker:?string}> $steps
     * @return string[]
     */
    private function buildExpectedPdfMarkers(array $steps, bool $requiresLetterNumber = true, bool $isSysLainnya = false): array {
        $markers = [];
        if ($requiresLetterNumber) {
            $markers[] = '{{nomor_surat}}';
        }
        foreach ($steps as $step) {
            if ($step['action'] === 'sign' && !empty($step['signature_marker'])) {
                $markers[] = (string) $step['signature_marker'];
            }
        }
        if (!$isSysLainnya) {
            $markers[] = '{{qr_verifikasi}}';
        }
        return array_values(array_unique($markers));
    }

    /**
     * Memeriksa kelayakan Tiket Permintaan Dosen (dalam cakupan jurusan, berstatus aktif,
     * dan belum tertaut ke dokumen resmi aktif).
     *
     * @param int[] $jurusanUnitIds
     * @return array{ticket:?array<string,mixed>, error:?string}
     */
    private function resolveProcessableRequestTicket(int $fromRequestId, array $jurusanUnitIds): array {
        if ($fromRequestId <= 0) {
            return ['ticket' => null, 'error' => null];
        }
        $candidateTicket = (new PermintaanDosen())->getDetail($fromRequestId, $jurusanUnitIds);
        if ($candidateTicket === null) {
            return [
                'ticket' => null,
                'error'  => 'Tiket Permintaan Dosen tidak ditemukan atau berada di luar cakupan jurusan Anda.',
            ];
        }
        if (!PermintaanDosen::isActiveStatus((string) ($candidateTicket['status'] ?? ''))) {
            return [
                'ticket' => null,
                'error'  => 'Tiket Permintaan Dosen sudah berstatus final (' . $candidateTicket['status'] . ') dan tidak dapat diproses ulang.',
            ];
        }
        if (PermintaanDosen::hasActiveLinkedDocument($candidateTicket)) {
            return [
                'ticket' => null,
                'error'  => 'Tiket Permintaan Dosen ini sudah tertaut ke dokumen resmi yang sedang diproses.',
            ];
        }
        return ['ticket' => $candidateTicket, 'error' => null];
    }

    /**
     * Menentukan apakah Tiket Permintaan Dosen bertipe `Lainnya` (baik melalui
     * kode sistem `SYS-LAINNYA` maupun `document_type_category = 'Lainnya'`).
     *
     * @param array<string,mixed>|null $ticket
     */
    private function isLainnyaRequestTicket(?array $ticket): bool {
        if ($ticket === null) {
            return false;
        }
        if ((string) ($ticket['document_type_code'] ?? '') === DocumentType::CODE_LAINNYA) {
            return true;
        }
        return strcasecmp(trim((string) ($ticket['document_type_category'] ?? '')), 'Lainnya') === 0;
    }

    /**
     * @param array<int, array<string,mixed>> $documentTypes
     * @param array<string,mixed> $lainnyaEntry
     * @return array<int, array<string,mixed>>
     */
    private function prependSystemLainnyaType(array $documentTypes, array $lainnyaEntry): array {
        $lainnyaId = (int) $lainnyaEntry['id'];
        foreach ($documentTypes as $existingType) {
            if ((int) $existingType['id'] === $lainnyaId) {
                return $documentTypes;
            }
        }
        array_unshift($documentTypes, $lainnyaEntry);
        return $documentTypes;
    }

    /**
     * @return array{id:int, name:string, code:string, category:string, requires_letter_number:int}|null
     */
    private function findSystemLainnyaEntry(): ?array {
        $lainnyaType = (new DocumentType())->findActiveLainnyaType();
        if ($lainnyaType === null) {
            return null;
        }
        return [
            'id'                     => (int) $lainnyaType['id'],
            'name'                   => 'Lainnya (Bebas Template)',
            'code'                   => DocumentType::CODE_LAINNYA,
            'category'               => (string) ($lainnyaType['category'] ?? DocumentType::CATEGORY_PEJABAT),
            'requires_letter_number' => 0,
        ];
    }
}
