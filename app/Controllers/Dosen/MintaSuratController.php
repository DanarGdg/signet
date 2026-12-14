<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use App\Exceptions\AttachmentStorageException;
use App\Helpers\FileUpload;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\AcademicUnit;
use App\Models\DocumentType;
use App\Models\LampiranPermintaanDosen;
use App\Models\PermintaanDosen;
use App\Models\User;
use App\Services\PermintaanDosenService;
use Core\Controller;
use Core\Request;
use Core\Response;

class MintaSuratController extends Controller {
    private PermintaanDosen $requestModel;
    private LampiranPermintaanDosen $lampiranModel;
    private PermintaanDosenService $requestService;
    private DocumentType $docTypeModel;
    private AcademicUnit $unitModel;
    private User $userModel;

    public function __construct(?PermintaanDosenService $requestService = null) {
        $this->requestModel = new PermintaanDosen();
        $this->lampiranModel = new LampiranPermintaanDosen();
        $this->requestService = $requestService ?? new PermintaanDosenService($this->requestModel, $this->lampiranModel);
        $this->docTypeModel = new DocumentType();
        $this->unitModel = new AcademicUnit();
        $this->userModel = new User();
    }

    /**
     * Halaman index daftar permintaan surat dosen (Figma #521:1009 & #518:2)
     */
    public function index(Request $request, Response $response): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'dosen');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];

        $tab = strtolower(trim((string) $request->input('tab', 'aktif')));
        if (!in_array($tab, ['aktif', 'selesai', 'ditolak', 'dibatalkan'], true)) {
            $tab = 'aktif';
        }
        $search = trim((string) $request->input('search', ''));

        // Ambil data spesifik dosen pengaju
        $requests = $this->requestModel->getListByRequester($userId, $tab, $search);
        $counts = $this->requestModel->getCountsByRequester($userId);

        $this->render('dosen.minta-surat.index', [
            'title'    => 'Minta Surat',
            'user'     => $user,
            'requests' => $requests,
            'counts'   => $counts,
            'tab'      => $tab,
            'search'   => $search,
        ], 'dosen');
    }

    /**
     * Form pembuatan permintaan surat baru (Figma #524:1272 & #525:1705)
     */
    public function create(Request $request, Response $response): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'dosen');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];
        $userProfile = $this->userModel->findProfile($userId) ?? $user;
        $unitHandlers = $this->resolveAvailableDirectedToUnits($userProfile);

        $reapplyItem = null;
        $reapplyId = trim((string) $request->input('reapply', ''));
        if ($reapplyId !== '') {
            $candidate = $this->requestModel->getDetail($reapplyId);
            if ($candidate && (int) ($candidate['requester_id'] ?? 0) === $userId) {
                $reapplyItem = $candidate;
            }
        }

        $oldInput = Session::get('old_input', Session::get('old', []));
        $oldInputArr = is_array($oldInput) ? $oldInput : [];
        $validationErrors = Session::get('validation_errors', []);
        $validationErrorsArr = is_array($validationErrors) ? $validationErrors : [];

        $documentTypesByJurusan = [];
        foreach ($unitHandlers['jurusans'] ?? [] as $group) {
            $gJurusanId = (int) ($group['jurusan']['id'] ?? 0);
            if ($gJurusanId > 0 && !isset($documentTypesByJurusan[$gJurusanId])) {
                $documentTypesByJurusan[$gJurusanId] = $this->docTypeModel->getActivePejabatTypesForJurusan($gJurusanId);
            }
        }

        $activeJurusanId = $this->resolveActiveJurusanId($unitHandlers, $oldInputArr, $reapplyItem);
        if ($activeJurusanId > 0) {
            $documentTypes = $documentTypesByJurusan[$activeJurusanId] ?? $this->docTypeModel->getActivePejabatTypesForJurusan($activeJurusanId);
        } elseif (!empty($unitHandlers['prodis'][0]['id'])) {
            $fallbackProdiId = (int) $unitHandlers['prodis'][0]['id'];
            $documentTypes = $this->docTypeModel->getActivePejabatTypesForJurusan($fallbackProdiId);
        } else {
            $documentTypes = [];
        }

        $this->render('dosen.minta-surat.create', [
            'title'                  => 'Buat Permintaan Surat',
            'breadcrumbs'            => [
                ['label' => 'Minta Surat', 'url' => '/dosen/minta-surat'],
                ['label' => 'Buat Permintaan'],
            ],
            'user'                   => $userProfile,
            'documentTypes'          => $documentTypes,
            'documentTypesByJurusan' => $documentTypesByJurusan,
            'activeJurusanId'        => $activeJurusanId,
            'unitHandlers'           => $unitHandlers,
            'oldInput'               => $oldInputArr,
            'validationErrors'       => $validationErrorsArr,
            'reapply'                => $reapplyItem,
        ], 'dosen');
        Session::remove('old_input');
        Session::remove('validation_errors');
    }

    /**
     * Simpan pengajuan surat baru dari dosen (Ticket 03, 04, 05)
     */
    public function store(Request $request, Response $response): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'dosen');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];
        $userProfile = $this->userModel->findProfile($userId) ?? $user;

        $docTypeRaw = trim((string) ($request->input('document_type_id') ?? ''));
        $customDocName = trim((string) $request->input('nama_surat_kustom', ''));
        $targetRecipient = trim((string) $request->input('target_recipient', ''));
        $purpose = trim((string) $request->input('purpose', ''));
        $neededBy = trim((string) ($request->input('needed_by') ?? ''));
        $directedTo = trim((string) $request->input('directed_to', ''));
        $targetUnitRaw = $request->input('target_academic_unit_id');
        if ($targetUnitRaw === null || $targetUnitRaw === '') {
            $targetAcademicUnitId = null;
        } elseif (ctype_digit((string) $targetUnitRaw) && (int) $targetUnitRaw > 0) {
            $targetAcademicUnitId = (int) $targetUnitRaw;
        } else {
            $targetAcademicUnitId = 0; // Non-digit / non-positive ID will fail validation
        }
        $requesterNote = trim((string) $request->input('requester_note', ''));

        // 1. Validasi Server
        $errors = [];

        // Validasi Directed To & Target Unit ID
        $unitErrors = $this->validateDirectedToUnit($userProfile, $directedTo, $targetAcademicUnitId);
        if (!empty($unitErrors)) {
            $errors = array_merge($errors, $unitErrors);
        }

        $resolvedTargetUnitId = empty($unitErrors)
            ? $this->resolveTargetAcademicUnitId($userProfile, $directedTo, $targetAcademicUnitId)
            : null;

        // Validasi Jenis Surat / Judul
        $selectedDocType = null;
        $lainnyaType = null;
        if ($docTypeRaw === '') {
            $errors['document_type_id'] = 'Jenis surat wajib dipilih.';
        } elseif ($docTypeRaw === 'lainnya') {
            if ($customDocName === '') {
                $errors['nama_surat_kustom'] = 'Nama surat kustom wajib diisi jika memilih opsi Lainnya.';
            } elseif (mb_strlen($customDocName) > 255) {
                $errors['nama_surat_kustom'] = 'Nama surat kustom maksimal 255 karakter.';
            } else {
                $lainnyaType = $this->docTypeModel->findActiveLainnyaType();
                if (!$lainnyaType || empty($lainnyaType['id'])) {
                    $errors['document_type_id'] = 'Jenis dokumen sistem untuk pengajuan lainnya tidak tersedia.';
                }
            }
        } elseif (!ctype_digit($docTypeRaw) || (int) $docTypeRaw <= 0) {
            $errors['document_type_id'] = 'Jenis surat yang dipilih tidak valid.';
        } elseif ($resolvedTargetUnitId !== null && $resolvedTargetUnitId > 0) {
            $selectedDocType = $this->docTypeModel->findActivePejabatTypeForUnit((int) $docTypeRaw, $resolvedTargetUnitId);
            if ($selectedDocType === null) {
                $errors['document_type_id'] = 'Jenis surat tidak tersedia atau berada di luar cakupan unit tujuan.';
            }
        }

        // Validasi Ditujukan Kepada (Opsional)
        if ($targetRecipient !== '' && mb_strlen($targetRecipient) > 255) {
            $errors['target_recipient'] = 'Ditujukan kepada maksimal 255 karakter.';
        }

        // Validasi Keperluan Surat
        if ($purpose === '') {
            $errors['purpose'] = 'Keperluan surat wajib diisi secara ringkas dan jelas.';
        }

        // Validasi Batas Waktu Dibutuhkan (needed_by) dengan tanggal kalender Y-m-d ketat
        $validatedNeededBy = null;
        if ($neededBy === '') {
            $errors['needed_by'] = 'Batas waktu dibutuhkan surat wajib diisi.';
        } else {
            $neededDate = \DateTimeImmutable::createFromFormat('Y-m-d', $neededBy);
            $dateErrors = \DateTimeImmutable::getLastErrors();
            $hasDateIssues = is_array($dateErrors)
                && (($dateErrors['warning_count'] ?? 0) > 0 || ($dateErrors['error_count'] ?? 0) > 0);
            $today = date('Y-m-d');
            if ($neededDate === false || $hasDateIssues || $neededDate->format('Y-m-d') !== $neededBy) {
                $errors['needed_by'] = 'Format tanggal batas waktu tidak valid.';
            } elseif ($neededDate->format('Y-m-d') < $today) {
                $errors['needed_by'] = 'Batas waktu tidak boleh sebelum hari ini (' . date('d/m/Y') . ').';
            } else {
                $validatedNeededBy = $neededDate->format('Y-m-d');
            }
        }

        // Validasi eksplisit seluruh Lampiran Permintaan Dosen sebelum membuat tiket
        $validatedAttachments = [];
        if (!empty($_FILES['attachments']) && is_array($_FILES['attachments'])) {
            $attValidation = FileUpload::validateLecturerAttachments($_FILES['attachments']);
            if (!$attValidation['success']) {
                $errors['attachments'] = $attValidation['error'] ?? 'Berkas lampiran tidak valid.';
            } else {
                $validatedAttachments = $attValidation['files'];
            }
        }

        $isAjax = $request->isAjax()
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || str_contains($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '', 'XMLHttpRequest');

        if (!empty($errors)) {
            if ($isAjax) {
                $response->json([
                    'success' => false,
                    'errors'  => $errors,
                    'message' => 'Terdapat beberapa isian wajib yang belum lengkap atau tidak valid.',
                ], 422);
                return;
            }

            Flash::set('danger', 'Mohon periksa kembali formulir Anda. Beberapa isian wajib belum terisi atau tidak valid.');
            Session::set('validation_errors', $errors);
            Session::set('old_input', $_POST);
            $response->redirect('/dosen/minta-surat/create');
            return;
        }

        // Menentukan judul surat dan foreign key document_type_id
        if ($docTypeRaw === 'lainnya') {
            $title = $customDocName;
            $category = 'Lainnya';
            $numericDocTypeId = (int) $lainnyaType['id'];
        } else {
            $numericDocTypeId = (int) $selectedDocType['id'];
            $title = (string) $selectedDocType['name'];
            $category = (string) ($selectedDocType['category'] ?? DocumentType::CATEGORY_PEJABAT);
        }

        // 2 & 3. Simpan tiket dan lampiran secara atomik agar tidak ada state parsial saat gagal simpan
        try {
            $created = $this->requestService->createRequestWithAttachments([
                'user_id'                 => $userId,
                'title'                   => $title,
                'document_type_id'        => $numericDocTypeId,
                'document_type_category'  => $category,
                'target_recipient'        => $targetRecipient !== '' ? $targetRecipient : null,
                'purpose'                 => $purpose,
                'needed_by'               => $validatedNeededBy,
                'directed_to'             => $directedTo,
                'target_academic_unit_id' => $resolvedTargetUnitId,
                'requester_note'          => $requesterNote !== '' ? $requesterNote : null,
            ], $validatedAttachments);

            $requestId = (int) ($created['id'] ?? 0);
            $requestCode = (string) ($created['request_code'] ?? '');
        } catch (AttachmentStorageException $e) {
            $storageErrors = [
                'attachments' => $e->getMessage() !== ''
                    ? $e->getMessage()
                    : 'Gagal menyimpan lampiran Tiket Permintaan Dosen. Silakan coba lagi.',
            ];
            if ($isAjax) {
                $response->json([
                    'success' => false,
                    'errors'  => $storageErrors,
                    'message' => $storageErrors['attachments'],
                ], 422);
                return;
            }

            Flash::set('danger', $storageErrors['attachments']);
            Session::set('validation_errors', $storageErrors);
            Session::set('old_input', $_POST);
            $response->redirect('/dosen/minta-surat/create');
            return;
        } catch (\Throwable $e) {
            error_log('[MintaSuratController::store] ' . $e->getMessage());
            $safeMessage = 'Terjadi kesalahan sistem saat menyimpan Tiket Permintaan Dosen. Silakan coba lagi.';
            if ($isAjax) {
                $response->json([
                    'success' => false,
                    'message' => $safeMessage,
                ], 500);
                return;
            }

            Flash::set('danger', $safeMessage);
            Session::set('old_input', $_POST);
            $response->redirect('/dosen/minta-surat/create');
            return;
        }

        // 4. Respon sukses
        if ($isAjax) {
            $response->json([
                'success'      => true,
                'request_id'   => $requestId,
                'request_code' => $requestCode,
                'title'        => $title,
                'directed_to'  => $directedTo,
                'message'      => 'Permintaan surat berhasil dibuat dan dikirim ke ' . $directedTo,
            ]);
            return;
        }

        Session::set('success_modal', [
            'id'           => $requestId,
            'request_code' => $requestCode,
            'title'        => $title,
            'directed_to'  => $directedTo,
        ]);
        \App\Helpers\Flash::set('success', 'Permintaan surat berhasil dibuat dan dikirim ke ' . $directedTo);
        $response->redirect('/dosen/minta-surat/create?submitted=1');
    }

    /**
     * Detail rincian permohonan surat dosen (Ticket 06 - Figma #528:3209, #533:3941, #534:4342, #535:4851)
     */
    public function detail(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'dosen');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];
        $item = $this->requestModel->getDetail($id);

        if (!$item) {
            \App\Helpers\Flash::set('danger', 'Permintaan surat tidak ditemukan.');
            $response->redirect('/dosen/minta-surat');
            return;
        }

        // Authorization check: Dosen hanya dapat mengakses Tiket Permintaan Dosen miliknya
        $requesterId = (int) ($item['requester_id'] ?? 0);
        if ($requesterId !== $userId) {
            \App\Helpers\Flash::set('danger', 'Akses Ditolak: Anda tidak memiliki hak akses untuk melihat rincian permohonan surat ini.');
            $response->redirect('/dosen/minta-surat');
            return;
        }

        // Hitung selisih hari untuk badge relative days pada needed_by (hanya untuk tiket aktif/non-final)
        $relativeDaysText = null;
        if (!empty($item['needed_by']) && !PermintaanDosen::isFinalStatus($item['status'] ?? null)) {
            $diff = (int) ceil((strtotime($item['needed_by']) - time()) / 86400);
            if ($diff < 0) {
                $relativeDaysText = abs($diff) . ' hari lalu';
            } elseif ($diff === 0) {
                $relativeDaysText = 'Hari ini';
            } else {
                $relativeDaysText = $diff . ' hari lagi';
            }
        }

        $detailTitle = (string) ($item['title'] ?? 'Rincian Permintaan Surat');
        $sentFileSize = !empty($item['is_sent_without_official'])
            ? PermintaanDosen::resolveDirectSentFileSize($item)
            : 0;
        $this->render('dosen.minta-surat.detail', [
            'title'            => $detailTitle,
            'breadcrumbs'      => [
                ['label' => 'Minta Surat', 'url' => '/dosen/minta-surat'],
                ['label' => $detailTitle],
            ],
            'user'             => $user,
            'request'          => $item,
            'relativeDaysText' => $relativeDaysText,
            'sentFileSize'     => $sentFileSize,
        ], 'dosen');
    }

    /**
     * Batalkan permohonan surat dosen jika status masih 'baru' (Ticket 06)
     */
    public function cancel(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'dosen');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];
        $item = $this->requestModel->getDetail($id);

        if (!$item) {
            \App\Helpers\Flash::set('danger', 'Permintaan surat tidak ditemukan.');
            $response->redirect('/dosen/minta-surat');
            return;
        }

        $requesterId = (int) ($item['requester_id'] ?? 0);
        if ($requesterId !== $userId) {
            \App\Helpers\Flash::set('danger', 'Anda tidak berhak membatalkan permohonan ini.');
            $response->redirect('/dosen/minta-surat');
            return;
        }

        if (($item['status'] ?? '') !== 'baru') {
            \App\Helpers\Flash::set('warning', 'Hanya permohonan berstatus Baru yang dapat dibatalkan.');
            $response->redirect('/dosen/minta-surat/' . $id);
            return;
        }

        $reason = trim((string) $request->input('cancel_reason', $request->input('reason', '')));
        $ok = $this->requestModel->cancelRequest((int) $item['id'], $userId, $reason);
        if ($ok) {
            \App\Helpers\Flash::set('success', 'Permintaan surat ' . htmlspecialchars($item['request_code']) . ' berhasil dibatalkan.');
        } else {
            \App\Helpers\Flash::set('danger', 'Gagal membatalkan permintaan surat.');
        }
        $response->redirect('/dosen/minta-surat');
    }

    /**
     * Mengunduh Lampiran Permintaan Dosen milik dosen pemohon secara terautentikasi
     * (/dosen/minta-surat/{id}/lampiran/{attachmentId}/download).
     */
    public function downloadAttachment(Request $request, Response $response, string $id, string $attachmentId): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'dosen');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];
        if (ctype_digit($id) && !$this->isValidPositiveInt32($id)) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $item = $this->requestModel->getDetail($id);

        if (!$item) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        if ((int) ($item['requester_id'] ?? 0) !== $userId) {
            $response->setStatusCode(403);
            $this->render('errors.403', [], 'none');
            return;
        }

        if (!$this->isValidPositiveInt32($attachmentId)) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $attachment = $this->lampiranModel->getById((int) $attachmentId);
        if (!$attachment || (int) ($attachment['request_id'] ?? 0) !== (int) $item['id']) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $base = rtrim(BASE_PATH, '/\\');
        $targetPath = FileUpload::resolveContainedFilePath($attachment['file_path'] ?? null, [
            $base . '/storage/uploads/permintaan_dosen',
            $base . '/public/uploads/permintaan_dosen',
            $base . '/storage/uploads/lr',
            $base . '/public/uploads/lr',
        ]);
        if ($targetPath === null) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $downloadName = trim((string) ($attachment['file_name'] ?? '')) ?: basename($targetPath);
        $safeName = $this->sanitizeDownloadFilename($downloadName, basename($targetPath));
        $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
        $mime = $this->resolveDownloadMimeType($ext, 'application/octet-stream');

        $response->setStatusCode(200);
        $this->emitFileResponse($targetPath, [
            'Content-Type: ' . $mime,
            'X-Content-Type-Options: nosniff',
            'Content-Disposition: attachment; filename="' . $safeName . '"',
            'Content-Length: ' . (string) filesize($targetPath),
            'Cache-Control: private, max-age=0, must-revalidate',
            'Pragma: public',
        ]);
    }

    /**
     * Mengunduh berkas surat hasil permintaan dosen (/dosen/minta-surat/{id}/download).
     */
    public function download(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'dosen');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];
        $item = $this->requestModel->getDetail($id);

        if (!$item) {
            \App\Helpers\Flash::set('danger', 'Permintaan surat tidak ditemukan.');
            $response->redirect('/dosen/minta-surat');
            return;
        }

        $requesterId = (int) ($item['requester_id'] ?? 0);
        if ($requesterId !== $userId) {
            \App\Helpers\Flash::set('danger', 'Akses Ditolak.');
            $response->redirect('/dosen/minta-surat');
            return;
        }

        if (strtolower((string) ($item['status'] ?? '')) !== 'selesai') {
            $response->setStatusCode(403);
            $this->render('errors.403', [], 'none');
            return;
        }

        $sentPath = trim((string) ($item['sent_file_path'] ?? ''));
        if ($sentPath === '') {
            if (!empty($item['related_document_id'])) {
                $response->redirect('/documents/download/' . (int) $item['related_document_id']);
                return;
            }
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $targetPath = PermintaanDosen::resolveDirectSentFilePath($sentPath);
        if ($targetPath === null) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
        $downloadName = trim((string) ($item['sent_file_name'] ?? ''));
        if ($downloadName === '') {
            $safeCode = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string) ($item['request_code'] ?? 'surat'));
            $downloadName = $safeCode . ($ext !== '' ? '.' . $ext : '.pdf');
        }
        $safeName = $this->sanitizeDownloadFilename($downloadName, basename($targetPath));
        $mime = $this->resolveDownloadMimeType($ext, 'application/octet-stream');

        $response->setStatusCode(200);
        $this->emitFileResponse($targetPath, [
            'Content-Type: ' . $mime,
            'X-Content-Type-Options: nosniff',
            'Content-Disposition: attachment; filename="' . $safeName . '"',
            'Content-Length: ' . (string) filesize($targetPath),
            'Cache-Control: private, max-age=0, must-revalidate',
            'Pragma: public',
        ]);
    }

    private function isValidPositiveInt32(string $value): bool {
        return ctype_digit($value) && strlen($value) <= 10 && (int) $value > 0 && (int) $value <= PermintaanDosen::MAX_INT32;
    }

    private function sanitizeDownloadFilename(string $filename, string $fallback): string {
        $safeName = basename(str_replace(['\\', "\r", "\n", '"', ';'], ['/', '', '', '', '_'], $filename));
        $safeName = preg_replace('/[\x00-\x1F\x7F]+/', '', $safeName) ?? '';
        $safeName = trim($safeName);
        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            return $fallback;
        }
        return $safeName;
    }

    private function resolveDownloadMimeType(string $ext, string $fallback = 'application/octet-stream'): string {
        return match (strtolower($ext)) {
            'pdf'         => 'application/pdf',
            'docx'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc'         => 'application/msword',
            'xlsx'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'         => 'application/vnd.ms-excel',
            'png'         => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default       => $fallback,
        };
    }

    /**
     * Mengirim header unduhan dan isi berkas fisik ke klien.
     *
     * @param string[] $headers
     */
    protected function emitFileResponse(string $filePath, array $headers): void {
        if (ob_get_level()) {
            ob_end_clean();
        }
        foreach ($headers as $header) {
            header($header);
        }
        readfile($filePath);
        exit;
    }

    /**
     * Resolves all available unit handlers for the lecturer based on their homebase
     * and additional lecturer_affiliations (jurusan + child prodis per jurusan).
     */
    public function resolveAvailableDirectedToUnits(?array $userProfile): array {
        $homebaseJurusan = null;
        $homebaseProdis = [];
        $jurusanGroups = [];
        $seenJurusanIds = [];

        $unitId = (int) ($userProfile['academic_unit_id'] ?? 0);
        $unit = $unitId > 0 ? $this->unitModel->find($unitId) : null;

        if ($unit) {
            if (($unit['type'] ?? '') === 'jurusan') {
                $homebaseJurusan = $unit;
                $homebaseProdis = $this->unitModel->getProdisByJurusan((int) $unit['id']);
            } elseif (($unit['type'] ?? '') === 'prodi') {
                $parentId = (int) ($unit['parent_id'] ?? 0);
                if ($parentId > 0) {
                    $homebaseJurusan = $this->unitModel->find($parentId);
                    $homebaseProdis = $this->unitModel->getProdisByJurusan($parentId);
                } else {
                    $homebaseProdis = ((int) ($unit['is_active'] ?? 1) === 1) ? [$unit] : [];
                }
            }
        }

        if ($homebaseJurusan && !empty($homebaseJurusan['id'])) {
            $homebaseId = (int) $homebaseJurusan['id'];
            $seenJurusanIds[$homebaseId] = true;
            $jurusanGroups[] = [
                'jurusan'    => $homebaseJurusan,
                'prodis'     => $homebaseProdis,
                'is_primary' => true,
            ];
        }

        $lecturerId = (int) ($userProfile['lecturer_id'] ?? 0);
        if ($lecturerId > 0) {
            $affiliatedJurusans = $this->unitModel->getAffiliatedJurusansByLecturer($lecturerId);
            foreach ($affiliatedJurusans as $affJurusan) {
                $affId = (int) ($affJurusan['id'] ?? 0);
                if ($affId <= 0 || isset($seenJurusanIds[$affId])) {
                    continue;
                }
                $seenJurusanIds[$affId] = true;
                $affProdis = $this->unitModel->getProdisByJurusan($affId);
                $jurusanGroups[] = [
                    'jurusan'    => $affJurusan,
                    'prodis'     => $affProdis,
                    'is_primary' => false,
                ];
                if ($homebaseJurusan === null) {
                    $homebaseJurusan = $affJurusan;
                    $homebaseProdis = $affProdis;
                }
            }
        }

        return [
            'jurusan'  => $homebaseJurusan,
            'prodis'   => $homebaseProdis,
            'jurusans' => $jurusanGroups,
        ];
    }

    /**
     * Resolves the initially active Jurusan ID for create() based on old_input, reapply target unit,
     * or primary/first affiliated Jurusan.
     */
    private function resolveActiveJurusanId(array $unitHandlers, array $oldInput, ?array $reapplyItem): int {
        $jurusanGroups = $unitHandlers['jurusans'] ?? [];
        $targetUnitRaw = (string) ($oldInput['target_academic_unit_id'] ?? (is_array($reapplyItem) ? ($reapplyItem['target_academic_unit_id'] ?? '') : ''));
        $targetUnitId = ($targetUnitRaw !== '' && ctype_digit($targetUnitRaw)) ? (int) $targetUnitRaw : 0;

        if ($targetUnitId > 0) {
            foreach ($jurusanGroups as $grp) {
                $gId = (int) ($grp['jurusan']['id'] ?? 0);
                if ($gId === $targetUnitId) {
                    return $gId;
                }
                foreach ($grp['prodis'] ?? [] as $p) {
                    if ((int) ($p['id'] ?? 0) === $targetUnitId) {
                        return $gId;
                    }
                }
            }
        }

        $directedTo = trim((string) ($oldInput['directed_to'] ?? (is_array($reapplyItem) ? ($reapplyItem['directed_to'] ?? '') : '')));
        if ($directedTo !== '') {
            foreach ($jurusanGroups as $grp) {
                $gJurusan = $grp['jurusan'] ?? null;
                if (is_array($gJurusan) && $this->matchesUnitTarget($directedTo, 'jurusan', $gJurusan)) {
                    return (int) ($gJurusan['id'] ?? 0);
                }
                foreach ($grp['prodis'] ?? [] as $p) {
                    if ($this->matchesUnitTarget($directedTo, 'prodi', $p)) {
                        return (int) ($gJurusan['id'] ?? 0);
                    }
                }
            }
        }

        foreach ($jurusanGroups as $grp) {
            if (!empty($grp['is_primary']) && !empty($grp['jurusan']['id'])) {
                return (int) $grp['jurusan']['id'];
            }
        }

        if (!empty($jurusanGroups[0]['jurusan']['id'])) {
            return (int) $jurusanGroups[0]['jurusan']['id'];
        }

        return (int) ($unitHandlers['jurusan']['id'] ?? 0);
    }

    /**
     * Collects all allowed target units (jurusan & prodi) keyed by unit ID,
     * including orphan homebase prodi fallback when jurusans is empty.
     *
     * @return array<int, array{type: string, unit: array}>
     */
    private function collectAllowedTargetUnits(array $available): array {
        $allowedUnits = [];
        foreach ($available['jurusans'] ?? [] as $group) {
            if (!empty($group['jurusan']['id'])) {
                $j = $group['jurusan'];
                $allowedUnits[(int) $j['id']] = ['type' => 'jurusan', 'unit' => $j];
            }
            foreach ($group['prodis'] ?? [] as $p) {
                if (!empty($p['id'])) {
                    $allowedUnits[(int) $p['id']] = ['type' => 'prodi', 'unit' => $p];
                }
            }
        }
        if ($allowedUnits === [] && !empty($available['prodis'])) {
            foreach ($available['prodis'] as $p) {
                if (!empty($p['id'])) {
                    $allowedUnits[(int) $p['id']] = ['type' => 'prodi', 'unit' => $p];
                }
            }
        }
        return $allowedUnits;
    }

    /**
     * Checks whether a directed_to label matches a specific academic unit (exact or flexible).
     */
    private function matchesUnitTarget(string $trimDirected, string $type, array $unit): bool {
        if ($trimDirected === '') {
            return false;
        }
        $name = (string) ($unit['name'] ?? '');
        $strippedName = strip_unit_prefix($name);
        $code = (string) ($unit['code'] ?? '');
        $prefix = $type === 'jurusan' ? 'Admin Jurusan ' : 'Admin Prodi ';
        $staffPrefix = $type === 'jurusan' ? 'Staff TU Jurusan ' : 'Staff TU Prodi ';

        if (
            strcasecmp($trimDirected, $prefix . $name) === 0
            || ($strippedName !== '' && strcasecmp($trimDirected, $prefix . $strippedName) === 0)
            || strcasecmp($trimDirected, $staffPrefix . $name) === 0
            || ($strippedName !== '' && strcasecmp($trimDirected, $staffPrefix . $strippedName) === 0)
            || ($code !== '' && strcasecmp($trimDirected, $prefix . $code) === 0)
            || ($type === 'jurusan' && strcasecmp($trimDirected, 'Admin Jurusan') === 0)
        ) {
            return true;
        }

        $matchesKind = $type === 'jurusan'
            ? (str_contains($trimDirected, 'Jurusan') || str_contains($trimDirected, 'Staff TU'))
            : (str_contains($trimDirected, 'Prodi') || str_contains($trimDirected, 'Staff TU'));

        return $matchesKind && (
            ($name !== '' && str_contains($trimDirected, $name))
            || ($strippedName !== '' && str_contains($trimDirected, $strippedName))
            || ($code !== '' && str_contains($trimDirected, $code))
        );
    }

    /**
     * Resolves the canonical target_academic_unit_id (jurusan or prodi) for a lecturer request.
     */
    public function resolveTargetAcademicUnitId(?array $userProfile, string $directedTo, ?int $submittedUnitId = null): ?int {
        $available = $this->resolveAvailableDirectedToUnits($userProfile);
        $allowedUnits = $this->collectAllowedTargetUnits($available);

        if ($submittedUnitId !== null && isset($allowedUnits[$submittedUnitId])) {
            return $submittedUnitId;
        }

        $trimDirected = trim($directedTo);
        foreach ($allowedUnits as $unitId => $meta) {
            if ($this->matchesUnitTarget($trimDirected, $meta['type'], $meta['unit'])) {
                return $unitId;
            }
        }

        if (!empty($available['jurusan']['id'])) {
            return (int) $available['jurusan']['id'];
        }

        return null;
    }

    /**
     * Validates directed_to unit and optional target_academic_unit_id against domain boundaries.
     */
    public function validateDirectedToUnit(?array $userProfile, string $directedTo, ?int $targetAcademicUnitId = null): array {
        $errors = [];
        $available = $this->resolveAvailableDirectedToUnits($userProfile);

        $allowedUnits = $this->collectAllowedTargetUnits($available);
        $trimDirected = trim($directedTo);

        if ($targetAcademicUnitId !== null) {
            if (!isset($allowedUnits[$targetAcademicUnitId])) {
                $errors['directed_to'] = 'Unit tujuan surat harus berada di lingkup jurusan afiliasi atau prodi Anda.';
                return $errors;
            }
            $targetMeta = $allowedUnits[$targetAcademicUnitId];
            if ($trimDirected !== '' && !$this->matchesUnitTarget($trimDirected, $targetMeta['type'], $targetMeta['unit'])) {
                $errors['directed_to'] = 'Unit tujuan surat tidak sesuai dengan ID unit akademik yang dipilih.';
                return $errors;
            }
        }

        $isValidUnit = false;
        foreach ($allowedUnits as $meta) {
            if ($this->matchesUnitTarget($trimDirected, $meta['type'], $meta['unit'])) {
                $isValidUnit = true;
                break;
            }
        }

        if (!$isValidUnit) {
            $errors['directed_to'] = 'Unit penangan surat harus berada di lingkup jurusan afiliasi atau prodi Anda.';
        }

        return $errors;
    }
}
