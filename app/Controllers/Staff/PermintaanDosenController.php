<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\PermintaanDosen;
use App\Models\User;
use App\Helpers\Session;
use App\Helpers\Flash;

class PermintaanDosenController extends Controller {
    private PermintaanDosen $requestModel;
    private User $userModel;

    public function __construct() {
        $this->requestModel = new PermintaanDosen();
        $this->userModel = new User();
    }

    /**
     * Memastikan ID tiket valid dan data Tiket Permintaan Dosen tersedia.
     */
    private function findTicketOrRedirect(string $id): ?array {
        if (!ctype_digit($id) || (int) $id <= 0) {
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

        $tab = (string) $request->input('tab', 'semua_aktif');
        $search = trim((string) $request->input('search', ''));
        $docType = (string) $request->input('doc_type', 'semua');

        $requests = $this->requestModel->getList($tab, $search, $docType);
        $counts = $this->requestModel->getCounts();

        $this->render('staff.permintaan-dosen.index', [
            'title'     => 'Permintaan Dosen',
            'requests'  => $requests,
            'counts'    => $counts,
            'tab'       => $tab,
            'search'    => $search,
            'docType'   => $docType,
            'user'      => $user,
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

        $item = $this->requestModel->getDetail($id);

        if (!$item) {
            $this->redirect('/staff/permintaan-dosen');
            return;
        }

        $this->render('staff.permintaan-dosen.detail', [
            'title'     => 'Detail Permintaan Dosen',
            'item'      => $item,
            'requestId' => $id,
            'user'      => $user,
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
        $fileName = trim((string) $request->input('file_name', ''));
        if (empty($fileName)) {
            $cleanTitle = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)($ticket['title'] ?? 'Surat_Permintaan_Dosen'));
            $fileName = trim($cleanTitle, '_') . '_Final.pdf';
        }

        $sentFilePath = 'uploads/permintaan_dosen/selesai/' . $fileName;
        $sentFileSize = 198000;

        // Periksa apakah ada berkas fisik yang diunggah staf
        if (!empty($_FILES['sent_file']['name']) && $_FILES['sent_file']['error'] === UPLOAD_ERR_OK) {
            $uploadedName = basename($_FILES['sent_file']['name']);
            $fileExt = strtolower(pathinfo($uploadedName, PATHINFO_EXTENSION));
            if (in_array($fileExt, ['pdf', 'docx', 'doc'])) {
                $dir = BASE_PATH . '/public/uploads/permintaan_dosen/selesai';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
                $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '', $uploadedName);
                if (move_uploaded_file($_FILES['sent_file']['tmp_name'], $dir . '/' . $safeName)) {
                    $sentFilePath = 'uploads/permintaan_dosen/selesai/' . $safeName;
                    $fileName = $uploadedName;
                    $sentFileSize = (int) $_FILES['sent_file']['size'];
                }
            }
        } else {
            // Pastikan direktori dan dummy berkas tersedia di storage publik
            $dir = BASE_PATH . '/public/uploads/permintaan_dosen/selesai';
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            $target = $dir . '/' . $fileName;
            if (!file_exists($target)) {
                @file_put_contents($target, "%PDF-1.4\n% SIGNET Surat Permintaan Dosen Selesai\n%%EOF");
            }
            $sentFileSize = file_exists($target) ? (int) filesize($target) : 198000;
        }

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
