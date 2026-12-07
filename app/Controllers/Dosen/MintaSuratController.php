<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\PermintaanDosen;
use App\Models\LampiranPermintaanDosen;
use App\Models\DocumentType;
use App\Models\AcademicUnit;
use App\Models\User;
use App\Helpers\FileUpload;
use App\Helpers\Session;
use App\Helpers\Flash;

class MintaSuratController extends Controller {
    private PermintaanDosen $requestModel;
    private LampiranPermintaanDosen $lampiranModel;
    private DocumentType $docTypeModel;
    private AcademicUnit $unitModel;
    private User $userModel;

    public function __construct() {
        $this->requestModel = new PermintaanDosen();
        $this->lampiranModel = new LampiranPermintaanDosen();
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

        $tab = (string) $request->input('tab', 'aktif');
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
        $documentTypes = $this->docTypeModel->getActiveTypes();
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
        Session::remove('old_input');

        $this->render('dosen.minta-surat.create', [
            'title'         => 'Buat Permintaan Surat',
            'breadcrumbs'   => [
                ['label' => 'Minta Surat', 'url' => '/dosen/minta-surat'],
                ['label' => 'Buat Permintaan'],
            ],
            'user'          => $userProfile,
            'documentTypes' => $documentTypes,
            'unitHandlers'  => $unitHandlers,
            'oldInput'      => $oldInput,
            'reapply'       => $reapplyItem,
        ], 'dosen');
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

        $docTypeId = $request->input('document_type_id');
        $customDocName = trim((string) $request->input('nama_surat_kustom', ''));
        $targetRecipient = trim((string) $request->input('target_recipient', ''));
        $purpose = trim((string) $request->input('purpose', ''));
        $activityDate = $request->input('activity_date');
        $neededBy = $request->input('needed_by');
        $directedTo = trim((string) $request->input('directed_to', ''));
        $signerRole = (string) $request->input('signer_role', 'Biar Staff TU yang menentukan');
        $requesterNote = trim((string) $request->input('requester_note', ''));

        // 1. Validasi Server
        $errors = [];

        // Validasi Directed To & Usulan Penandatangan
        $unitSignerErrors = $this->validateDirectedToAndSigner($userProfile, $directedTo, $signerRole);
        if (!empty($unitSignerErrors)) {
            $errors = array_merge($errors, $unitSignerErrors);
        }

        // Validasi Jenis Surat / Judul
        if (empty($docTypeId)) {
            $errors['document_type_id'] = 'Jenis surat wajib dipilih.';
        } elseif ($docTypeId === 'lainnya') {
            if (empty($customDocName)) {
                $errors['nama_surat_kustom'] = 'Nama surat kustom wajib diisi jika memilih opsi Lainnya.';
            } elseif (mb_strlen($customDocName) > 255) {
                $errors['nama_surat_kustom'] = 'Nama surat kustom maksimal 255 karakter.';
            }
        }

        // Validasi Tujuan Surat
        if (empty($targetRecipient)) {
            $errors['target_recipient'] = 'Tujuan surat wajib diisi.';
        } elseif (mb_strlen($targetRecipient) > 255) {
            $errors['target_recipient'] = 'Tujuan surat maksimal 255 karakter.';
        }

        // Validasi Keperluan Surat
        if (empty($purpose)) {
            $errors['purpose'] = 'Keperluan surat wajib diisi secara ringkas dan jelas.';
        }

        // Validasi Batas Waktu Dibutuhkan (needed_by)
        if (empty($neededBy)) {
            $errors['needed_by'] = 'Batas waktu dibutuhkan surat wajib diisi.';
        } else {
            $today = date('Y-m-d');
            if (strtotime($neededBy) < strtotime($today)) {
                $errors['needed_by'] = 'Batas waktu tidak boleh sebelum hari ini (' . date('d/m/Y') . ').';
            }
        }

        // Validasi Tanggal Kegiatan (jika diisi)
        if (!empty($activityDate) && !strtotime($activityDate)) {
            $errors['activity_date'] = 'Format tanggal kegiatan tidak valid.';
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
            Flash::set('validation_errors', $errors);
            Flash::set('old', $_POST);
            Session::set('old_input', $_POST);
            $response->redirect('/dosen/minta-surat/create');
            return;
        }

        // Menentukan judul surat dan foreign key document_type_id
        $title = 'Surat Permintaan';
        $category = 'Kegiatan';
        if ($docTypeId === 'lainnya') {
            $title = !empty($customDocName) ? $customDocName : 'Surat Lainnya';
            $category = 'Lainnya';
            $fallbackType = $this->docTypeModel->findActiveFallbackDosenType();
            if (!$fallbackType) {
                $activeTypes = $this->docTypeModel->getActiveTypes();
                $fallbackType = $activeTypes[0] ?? null;
            }
            if (!$fallbackType || empty($fallbackType['id'])) {
                $msg = 'Jenis dokumen sistem untuk pengajuan lainnya tidak tersedia.';
                if ($isAjax) {
                    $response->json(['success' => false, 'message' => $msg, 'errors' => ['document_type_id' => $msg]], 422);
                    return;
                }
                Flash::set('danger', $msg);
                $response->redirect('/dosen/minta-surat/create');
                return;
            }
            $numericDocTypeId = (int) $fallbackType['id'];
        } else {
            $numericDocTypeId = (int) $docTypeId;
            $dt = $this->docTypeModel->find($numericDocTypeId);
            if ($dt) {
                $title = $dt['name'];
                $category = $dt['category'] ?? 'Kegiatan';
            }
        }

        // 2. Simpan ke database dengan status 'baru' dan nomor otomatis PMT-YYYY-XXXX
        $created = $this->requestModel->createRequest([
            'user_id'                => $userId,
            'title'                  => $title,
            'document_type_id'       => $numericDocTypeId,
            'document_type_category' => $category,
            'target_recipient'       => $targetRecipient,
            'purpose'                => $purpose,
            'activity_date'          => $activityDate ?: null,
            'needed_by'              => $neededBy ?: null,
            'directed_to'            => $directedTo,
            'signer_role'            => $signerRole,
            'requester_note'         => $requesterNote ?: null,
        ]);

        $requestId = (int) ($created['id'] ?? 0);
        $requestCode = (string) ($created['request_code'] ?? '');

        // 3. Handling multi-attachment upload berkas (disimpan di luar public/ agar wajib lewat endpoint terautentikasi)
        if (!empty($_FILES['attachments']['name']) && is_array($_FILES['attachments']['name'])) {
            $storageUploadDir = BASE_PATH . '/storage/uploads/permintaan_dosen';

            if (!is_dir($storageUploadDir)) {
                @mkdir($storageUploadDir, 0755, true);
            }

            $count = count($_FILES['attachments']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['attachments']['error'][$i] === UPLOAD_ERR_OK) {
                    $originalName = basename($_FILES['attachments']['name'][$i]);
                    $fileSize = (int) $_FILES['attachments']['size'][$i];
                    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

                    $allowedExts = ['pdf', 'docx', 'doc', 'xlsx', 'xls'];
                    if (in_array($ext, $allowedExts, true) && $fileSize > 0 && $fileSize <= 10 * 1024 * 1024) {
                        $safeFileName = time() . '_' . bin2hex(random_bytes(6)) . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '', $originalName);
                        $targetStorage = $storageUploadDir . '/' . $safeFileName;
                        $storageRelPath = 'storage/uploads/permintaan_dosen/' . $safeFileName;

                        if (move_uploaded_file($_FILES['attachments']['tmp_name'][$i], $targetStorage)) {
                            $this->lampiranModel->addAttachment($requestId, [
                                'file_name' => $originalName,
                                'file_path' => $storageRelPath,
                                'file_size' => $fileSize,
                                'file_type' => $ext,
                            ]);
                        }
                    }
                }
            }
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

        // Hitung selisih hari untuk badge relative days pada needed_by
        $relativeDaysText = null;
        if (!empty($item['needed_by'])) {
            $diff = (int) ceil((strtotime($item['needed_by']) - time()) / 86400);
            if ($diff < 0) {
                $relativeDaysText = abs($diff) . ' hari lalu';
            } elseif ($diff === 0) {
                $relativeDaysText = 'Hari ini';
            } else {
                $relativeDaysText = $diff . ' hari lagi';
            }
        }

        $this->render('dosen.minta-surat.detail', [
            'title'            => $item['title'] ?? 'Rincian Permintaan Surat',
            'user'             => $user,
            'request'          => $item,
            'relativeDaysText' => $relativeDaysText,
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

        $ok = $this->requestModel->cancelRequest((int) $item['id'], $userId);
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

        if (!ctype_digit($attachmentId) || (int) $attachmentId <= 0) {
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
        $safeName = basename(str_replace(['\\', "\r", "\n", '"'], ['/', '', '', ''], $downloadName)) ?: basename($targetPath);
        $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf'  => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc'  => 'application/msword',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'  => 'application/vnd.ms-excel',
            'png'  => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'application/octet-stream',
        };

        $response->setStatusCode(200);
        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . (string) filesize($targetPath));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        readfile($targetPath);
        exit;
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

        $targetPath = resolve_stored_file_path($item['sent_file_path'] ?? null);
        if (!$targetPath && !empty($item['related_document_id'])) {
            $response->redirect('/documents/download/' . (int) $item['related_document_id']);
            return;
        }

        if (!$targetPath) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $downloadName = trim((string) ($item['sent_file_name'] ?? ''));
        if ($downloadName === '') {
            $safeCode = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string) ($item['request_code'] ?? 'surat'));
            $downloadName = $safeCode . '.pdf';
        }
        $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
        $mime = $ext === 'pdf' ? 'application/pdf' : 'application/octet-stream';

        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . basename($downloadName) . '"');
        header('Content-Length: ' . (string) filesize($targetPath));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        readfile($targetPath);
        exit;
    }

    /**
     * Resolves the available unit handlers for the lecturer based on their homebase academic unit.
     */
    public function resolveAvailableDirectedToUnits(?array $userProfile): array {
        $jurusan = null;
        $prodis = [];

        $unitId = (int) ($userProfile['academic_unit_id'] ?? 0);
        $unit = $unitId > 0 ? $this->unitModel->find($unitId) : null;

        if ($unit) {
            if ($unit['type'] === 'jurusan') {
                $jurusan = $unit;
                $prodis = $this->unitModel->getProdisByJurusan((int) $unit['id']);
            } elseif ($unit['type'] === 'prodi') {
                $parentId = (int) ($unit['parent_id'] ?? 0);
                if ($parentId > 0) {
                    $jurusan = $this->unitModel->find($parentId);
                    $prodis = $this->unitModel->getProdisByJurusan($parentId);
                } else {
                    $prodis = [$unit];
                }
            }
        }

        return [
            'jurusan' => $jurusan,
            'prodis'  => $prodis,
        ];
    }

    /**
     * Validates directed_to unit and signer_role against domain boundaries.
     */
    public function validateDirectedToAndSigner(?array $userProfile, string $directedTo, string $signerRole): array {
        $errors = [];
        $available = $this->resolveAvailableDirectedToUnits($userProfile);

        // Validasi signer_role
        $allowedSignerRoles = [
            'Biar Staff TU yang menentukan',
            'Kajur',
            'Sekjur',
            'Kaprodi',
            'Ketua Jurusan',
            'Sekretaris Jurusan',
            'Ketua Program Studi',
        ];
        if (!in_array($signerRole, $allowedSignerRoles, true)) {
            $errors['signer_role'] = 'Peran penandatangan usulan tidak valid.';
        }

        // Kumpulkan target yang diizinkan
        $allowedTargets = [];
        if (!empty($available['jurusan'])) {
            $j = $available['jurusan'];
            $allowedTargets[] = 'Admin Jurusan ' . $j['name'];
            $allowedTargets[] = 'Staff TU Jurusan ' . $j['name'];
            $allowedTargets[] = 'Admin Jurusan ' . ($j['code'] ?? '');
            $allowedTargets[] = 'Admin Jurusan';
            if (!empty($j['code'])) {
                $allowedTargets[] = 'Admin Jurusan ' . $j['code'];
            }
        }

        if (!empty($available['prodis'])) {
            foreach ($available['prodis'] as $p) {
                $allowedTargets[] = 'Admin Prodi ' . $p['name'];
                $allowedTargets[] = 'Staff TU Prodi ' . $p['name'];
                $allowedTargets[] = 'Admin Prodi ' . ($p['code'] ?? '');
                if (!empty($p['code'])) {
                    $allowedTargets[] = 'Admin Prodi ' . $p['code'];
                }
            }
        }

        // Cek apakah $directedTo cocok dengan salah satu target atau contains jurusan/prodi name
        $isValidUnit = false;
        $trimDirected = trim($directedTo);

        foreach ($allowedTargets as $target) {
            if (strcasecmp($trimDirected, $target) === 0) {
                $isValidUnit = true;
                break;
            }
        }

        if (!$isValidUnit) {
            // Evaluasi fleksibel: mengandung nama atau kode jurusan/prodi yang sah
            if (!empty($available['jurusan'])) {
                $jName = $available['jurusan']['name'];
                $jCode = $available['jurusan']['code'] ?? '';
                if ((str_contains($trimDirected, 'Jurusan') || str_contains($trimDirected, 'Staff TU'))
                    && (str_contains($trimDirected, $jName) || (!empty($jCode) && str_contains($trimDirected, $jCode)))) {
                    $isValidUnit = true;
                }
            }

            if (!$isValidUnit && !empty($available['prodis'])) {
                foreach ($available['prodis'] as $p) {
                    if ((str_contains($trimDirected, 'Prodi') || str_contains($trimDirected, 'Staff TU'))
                        && (str_contains($trimDirected, $p['name']) || (!empty($p['code']) && str_contains($trimDirected, $p['code'])))) {
                        $isValidUnit = true;
                        break;
                    }
                }
            }
        }

        if (!$isValidUnit) {
            $errors['directed_to'] = 'Unit penangan surat harus berada di lingkup homebase jurusan atau prodi Anda.';
        }

        return $errors;
    }
}
