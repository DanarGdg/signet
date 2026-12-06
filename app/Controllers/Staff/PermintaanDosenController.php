<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use App\Helpers\Flash;

class PermintaanDosenController extends Controller {
    private const MAX_INT32 = 2147483647;
    private PermintaanDosen $requestModel;
    private StaffSubmission $staffSubmissionModel;

    public function __construct() {
        $this->requestModel = new PermintaanDosen();
        $this->staffSubmissionModel = new StaffSubmission();
    }

    /**
     * Memastikan ID tiket valid (INT32 PostgreSQL) dan data Tiket Permintaan Dosen tersedia.
     */
    private function findTicketOrRedirect(string $id): ?array {
        if (!ctype_digit($id) || (int) $id <= 0 || (int) $id > self::MAX_INT32) {
            Flash::set('danger', 'Tiket Permintaan Dosen tidak ditemukan.');
            $this->redirect('/staff/permintaan-dosen');
            return null;
        }
        $ticket = $this->requestModel->getDetail((int) $id);
        if (!$ticket) {
            Flash::set('danger', 'Tiket Permintaan Dosen tidak ditemukan.');
            $this->redirect('/staff/permintaan-dosen');
            return null;
        }
        return $ticket;
    }

    /**
     * Dashboard daftar antrean permintaan dosen di Staff TU
     */
    public function index(Request $request, Response $response): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }

        $tab = PermintaanDosen::normalizeTab((string) $request->input('tab', 'semua_aktif'));
        $search = trim((string) $request->input('search', ''));
        $docType = trim((string) $request->input('doc_type', 'semua'));
        if ($docType === '') {
            $docType = 'semua';
        }

        $page = max(1, (int) $request->input('page', 1));
        $perPage = 10;

        $totalItems = $this->requestModel->countList($tab, $search, $docType);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $requests = $this->requestModel->getList($tab, $search, $docType, $perPage, $offset);
        $counts = $this->requestModel->getCounts();
        $documentTypes = $this->requestModel->getAvailableDocumentTypes();

        $staffCtx = $this->staffSubmissionModel->staffContext((int) ($user['id'] ?? 0));
        $unitName = trim((string) ($staffCtx['unit_name'] ?? ''));
        $unitType = trim((string) ($staffCtx['unit_type'] ?? 'prodi'));
        $targetUnitLabel = $unitName !== ''
            ? format_staff_tu_unit_label($unitName, $unitType)
            : 'Unit Belum Terpetakan';

        $this->render('staff.permintaan-dosen.index', [
            'title'           => 'Permintaan Dosen',
            'requests'        => $requests,
            'counts'          => $counts,
            'documentTypes'   => $documentTypes,
            'targetUnitLabel' => $targetUnitLabel,
            'tab'             => $tab,
            'search'          => $search,
            'docType'         => $docType,
            'user'            => $user,
            'pagination'      => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $totalItems,
                'total_pages' => $totalPages,
            ],
        ], 'staff');
    }

    /**
     * Detail rincian permintaan dosen beserta telaah lampiran
     */
    public function detail(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }

        $item = $this->findTicketOrRedirect($id);
        if ($item === null) {
            return;
        }

        $this->render('staff.permintaan-dosen.detail', [
            'title'       => 'Detail Permintaan Dosen',
            'item'        => $item,
            'requestId'   => $id,
            'user'        => $user,
            'breadcrumbs' => [
                ['label' => 'Permintaan Dosen', 'url' => '/staff/permintaan-dosen'],
                ['label' => 'Detail Permintaan'],
            ],
        ], 'staff');
    }

    /**
     * Kirim berkas jadi ke dosen pemohon (Status otomatis menjadi 'selesai')
     * Rujukan Skenario C.5 (04-screen-queries.sql baris 986-1002)
     */
    public function send(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];

        $ticket = $this->findTicketOrRedirect($id);
        if ($ticket === null) {
            return;
        }
        $numericId = (int) $id;

        $note = trim((string) $request->input('note', ''));

        // Wajib menyertakan unggahan berkas fisik nyata (PDF/DOC/DOCX)
        if (
            empty($_FILES['sent_file']['tmp_name'])
            || ($_FILES['sent_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_uploaded_file($_FILES['sent_file']['tmp_name'])
        ) {
            Flash::set('danger', 'Berkas surat hasil wajib diunggah sebelum dikirim ke dosen.');
            $this->redirect('/staff/permintaan-dosen/' . $id);
            return;
        }

        $uploadedName = basename((string) ($_FILES['sent_file']['name'] ?? ''));
        $fileExt = strtolower(pathinfo($uploadedName, PATHINFO_EXTENSION));
        if (!in_array($fileExt, ['pdf', 'docx', 'doc'], true)) {
            Flash::set('danger', 'Format berkas surat hasil harus berupa PDF, DOC, atau DOCX.');
            $this->redirect('/staff/permintaan-dosen/' . $id);
            return;
        }

        $dir = BASE_PATH . '/public/uploads/permintaan_dosen/selesai';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '', $uploadedName);
        $targetPath = $dir . '/' . $safeName;
        if (!move_uploaded_file($_FILES['sent_file']['tmp_name'], $targetPath)) {
            Flash::set('danger', 'Gagal menyimpan berkas surat hasil ke penyimpanan.');
            $this->redirect('/staff/permintaan-dosen/' . $id);
            return;
        }

        $sentFilePath = 'uploads/permintaan_dosen/selesai/' . $safeName;
        $fileName = $uploadedName;
        $sentFileSize = (int) ($_FILES['sent_file']['size'] ?: filesize($targetPath));

        $this->requestModel->sendDirectly($numericId, [
            'file_name'                => $fileName,
            'file_path'                => $sentFilePath,
            'file_size'                => $sentFileSize,
            'sent_note'                => $note ?: 'Surat telah disiapkan oleh Staff TU dan siap digunakan.',
            'is_sent_without_official' => 1,
        ], $userId);

        Flash::set('success', 'Surat berhasil dikirimkan ke dosen pemohon.');
        $this->redirect('/staff/permintaan-dosen/' . $id);
    }

    /**
     * Menolak/mengalihkan tiket permintaan dosen
     */
    public function reject(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];

        $ticket = $this->findTicketOrRedirect($id);
        if ($ticket === null) {
            return;
        }
        $numericId = (int) $id;

        $reason = trim((string) $request->input('reason', ''));
        if (empty($reason)) {
            Flash::set('danger', 'Alasan penolakan wajib diisi.');
            $this->redirect('/staff/permintaan-dosen/' . $id);
            return;
        }

        $this->requestModel->rejectRequest($numericId, $reason, $userId);

        Flash::set('success', 'Permintaan surat berhasil ditolak dan dialihkan.');
        $this->redirect('/staff/permintaan-dosen/' . $id);
    }
}
