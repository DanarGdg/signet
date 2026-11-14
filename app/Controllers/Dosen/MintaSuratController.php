<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\PermintaanDosen;
use App\Models\DocumentType;
use App\Models\User;
use App\Helpers\Session;

class MintaSuratController extends Controller {
    private PermintaanDosen $requestModel;
    private DocumentType $docTypeModel;
    private User $userModel;

    public function __construct() {
        $this->requestModel = new PermintaanDosen();
        $this->docTypeModel = new DocumentType();
        $this->userModel = new User();
    }

    /**
     * Halaman index daftar permintaan surat dosen (Figma #521:1009 & #518:2)
     */
    public function index(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $tab = (string) $request->input('tab', 'aktif');
        $search = trim((string) $request->input('search', ''));

        // Ambil data spesifik dosen pengaju
        $requests = $this->requestModel->getListByRequester($userId, $tab, $search);
        if ($request->input('empty') === '1') {
            $requests = [];
        }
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
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');
        $documentTypes = $this->docTypeModel->getActiveTypes();

        $this->render('dosen.minta-surat.create', [
            'title'         => 'Buat Permintaan Surat',
            'breadcrumbs'   => [
                ['label' => 'Minta Surat', 'url' => '/dosen/minta-surat'],
                ['label' => 'Buat Permintaan'],
            ],
            'user'          => $user,
            'documentTypes' => $documentTypes,
        ], 'dosen');
    }

    /**
     * Simpan pengajuan surat baru dari dosen (Ticket 03, 04, 05)
     */
    public function store(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        if (!$userId) {
            $userId = 4; // Fallback demo dosen user
        }

        $docTypeId = $request->input('document_type_id');
        $customDocName = trim((string) $request->input('nama_surat_kustom', ''));
        $targetRecipient = trim((string) $request->input('target_recipient', ''));
        $purpose = trim((string) $request->input('purpose', ''));
        $activityDate = $request->input('activity_date');
        $neededBy = $request->input('needed_by');
        $directedTo = trim((string) $request->input('directed_to', 'Admin Prodi Teknik Informatika'));
        if (empty($directedTo)) {
            $directedTo = 'Admin Prodi Teknik Informatika';
        }
        $signerRole = $request->input('signer_role', 'Biar Staff TU yang menentukan');
        $requesterNote = trim((string) $request->input('requester_note', ''));

        // 1. Validasi Server
        $errors = [];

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

            \App\Helpers\Flash::set('danger', 'Mohon periksa kembali formulir Anda. Beberapa isian wajib belum terisi.');
            \App\Helpers\Flash::set('validation_errors', $errors);
            \App\Helpers\Flash::set('old', $_POST);
            $response->redirect('/dosen/minta-surat/create');
            return;
        }

        // Menentukan judul surat
        $title = 'Surat Permintaan';
        if ($docTypeId === 'lainnya') {
            $title = !empty($customDocName) ? $customDocName : 'Surat Lainnya';
            $numericDocTypeId = 0;
        } else {
            $numericDocTypeId = (int) $docTypeId;
            $dt = $this->docTypeModel->find($numericDocTypeId);
            if ($dt) {
                $title = $dt['name'];
            }
        }

        // 2. Simpan ke database dengan status 'baru' dan nomor otomatis PMT-YYYY-XXXX
        $created = $this->requestModel->createRequest([
            'user_id'          => $userId,
            'title'            => $title,
            'document_type_id' => $numericDocTypeId,
            'target_recipient' => $targetRecipient,
            'purpose'          => $purpose,
            'activity_date'    => $activityDate ?: null,
            'needed_by'        => $neededBy ?: null,
            'directed_to'      => $directedTo,
            'signer_role'      => $signerRole,
            'requester_note'   => $requesterNote ?: null,
        ]);

        $requestId = (int) ($created['id'] ?? $created);
        $requestCode = (string) ($created['request_code'] ?? ('PMT-' . date('Y') . '-' . str_pad((string)$requestId, 4, '0', STR_PAD_LEFT)));

        // 3. Handling multi-attachment upload berkas (Ticket 04 & 05)
        if (!empty($_FILES['attachments']['name']) && is_array($_FILES['attachments']['name'])) {
            $publicUploadDir = BASE_PATH . '/public/uploads/permintaan_dosen';
            $storageUploadDir = BASE_PATH . '/storage/uploads/permintaan_dosen';

            if (!is_dir($publicUploadDir)) {
                @mkdir($publicUploadDir, 0777, true);
            }
            if (!is_dir($storageUploadDir)) {
                @mkdir($storageUploadDir, 0777, true);
            }

            $count = count($_FILES['attachments']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['attachments']['error'][$i] === UPLOAD_ERR_OK) {
                    $originalName = basename($_FILES['attachments']['name'][$i]);
                    $fileSize = (int) $_FILES['attachments']['size'][$i];
                    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

                    $allowedExts = ['pdf', 'docx', 'doc', 'xlsx', 'xls'];
                    if (in_array($ext, $allowedExts) && $fileSize <= 10 * 1024 * 1024) {
                        $safeFileName = time() . '_' . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '', $originalName);
                        $targetPublic = $publicUploadDir . '/' . $safeFileName;
                        $targetStorage = $storageUploadDir . '/' . $safeFileName;
                        $publicRelPath = 'uploads/permintaan_dosen/' . $safeFileName;

                        if (move_uploaded_file($_FILES['attachments']['tmp_name'][$i], $targetPublic)) {
                            @copy($targetPublic, $targetStorage);
                            $this->requestModel->addAttachment($requestId, [
                                'file_name' => $originalName,
                                'file_path' => $publicRelPath,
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
     * Detail rincian permintaan dosen (Ticket 06)
     */
    public function detail(Request $request, Response $response, string $id): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');
        $item = $this->requestModel->getDetail($id);

        if (!$item) {
            $response->redirect('/dosen/minta-surat?tab=aktif');
            return;
        }

        $response->redirect('/dosen/minta-surat?tab=aktif&highlight=' . $id);
    }
}
