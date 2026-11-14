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
     * Simpan pengajuan surat baru dari dosen
     */
    public function store(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');

        $docTypeId = $request->input('document_type_id');
        $customDocName = trim((string) $request->input('nama_surat_kustom', ''));
        $targetRecipient = trim((string) $request->input('target_recipient', ''));
        $purpose = trim((string) $request->input('purpose', ''));
        $activityDate = $request->input('activity_date');
        $neededBy = $request->input('needed_by');
        $directedTo = $request->input('directed_to', 'Admin Prodi TI');
        $signerRole = $request->input('signer_role', 'Biar Staff TU yang menentukan');
        $requesterNote = trim((string) $request->input('requester_note', ''));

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

        $this->requestModel->createRequest([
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

        \App\Helpers\Flash::set('success', 'Permintaan surat berhasil dibuat dan dikirim ke ' . $directedTo);
        $response->redirect('/dosen/minta-surat?tab=aktif');
    }
}
