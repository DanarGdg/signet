<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\LampiranPermintaanDosen;
use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use App\Models\User;
use App\Helpers\FileUpload;
use App\Helpers\Session;
use App\Helpers\Flash;

class PermintaanDosenController extends Controller {
    private const MAX_INT32 = 2147483647;
    private PermintaanDosen $requestModel;
    private LampiranPermintaanDosen $lampiranModel;
    private StaffSubmission $staffSubmissionModel;
    private User $userModel;

    public function __construct() {
        $this->requestModel = new PermintaanDosen();
        $this->lampiranModel = new LampiranPermintaanDosen();
        $this->staffSubmissionModel = new StaffSubmission();
        $this->userModel = new User();
    }

    /**
     * Menyelesaikan cakupan unit Jurusan induk Staff TU secara fail-closed.
     *
     * @return int[]
     */
    private function resolveStaffJurusanUnitIds(int $userId): array {
        $ctx = $this->staffSubmissionModel->staffContext($userId);
        if ($ctx === null) {
            return [];
        }
        return array_values(array_unique(array_filter(
            array_map('intval', (array) ($ctx['jurusan_unit_ids'] ?? [])),
            static fn(int $id): bool => $id > 0
        )));
    }

    /**
     * Memastikan ID tiket valid (INT32 PostgreSQL) dan data Tiket Permintaan Dosen tersedia dalam cakupan Jurusan induk Staff TU.
     *
     * @param int[] $jurusanUnitIds
     */
    private function findAuthorizedTicketOrRedirect(string $id, array $jurusanUnitIds): ?array {
        if (!ctype_digit($id) || (int) $id <= 0 || (int) $id > self::MAX_INT32) {
            Flash::set('danger', 'Tiket Permintaan Dosen tidak ditemukan.');
            $this->redirect('/staff/permintaan-dosen');
            return null;
        }
        $numericId = (int) $id;
        $ticket = $this->requestModel->getDetail($numericId, $jurusanUnitIds);
        if (!$ticket) {
            $msg = $this->requestModel->existsById($numericId)
                ? 'Akses ditolak: Tiket Permintaan Dosen berada di luar cakupan jurusan Anda.'
                : 'Tiket Permintaan Dosen tidak ditemukan.';
            Flash::set('danger', $msg);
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
        $staffCtx = $this->staffSubmissionModel->staffContext((int) ($user['id'] ?? 0));
        $jurusanUnitIds = $staffCtx !== null
            ? array_values(array_unique(array_filter(
                array_map('intval', (array) ($staffCtx['jurusan_unit_ids'] ?? [])),
                static fn(int $id): bool => $id > 0
            )))
            : [];
        $staffUnitId = (int) ($staffCtx['unit_id'] ?? 0);
        $jurusanId = (int) ($staffCtx['jurusan_id'] ?? 0);

        $tab = PermintaanDosen::normalizeTab((string) $request->input('tab', 'semua_aktif'));
        $search = trim((string) $request->input('search', ''));
        $docType = trim((string) $request->input('doc_type', 'semua'));
        if ($docType === '') {
            $docType = 'semua';
        }
        $scopeParam = strtolower(trim((string) $request->input('scope', 'mine')));
        $scope = $scopeParam === 'jurusan' ? 'jurusan' : 'mine';
        $targetUnitId = $scope === 'mine' ? $staffUnitId : null;

        $page = max(1, (int) $request->input('page', 1));
        $perPage = 10;

        $totalItems = $this->requestModel->countList($tab, $search, $docType, $jurusanUnitIds, $targetUnitId);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $requests = $this->requestModel->getList($tab, $search, $docType, $jurusanUnitIds, $perPage, $offset, $targetUnitId);
        $counts = $this->requestModel->getCounts($jurusanUnitIds, $targetUnitId);
        $scopeCounts = [
            'mine'    => $this->requestModel->countList($tab, $search, $docType, $jurusanUnitIds, $staffUnitId),
            'jurusan' => $this->requestModel->countList($tab, $search, $docType, $jurusanUnitIds, null),
        ];
        $documentTypes = $jurusanId > 0
            ? $this->requestModel->getAvailableDocumentTypes($jurusanId, true)
            : [];

        $unitName = trim((string) ($staffCtx['unit_name'] ?? ''));
        $unitType = trim((string) ($staffCtx['unit_type'] ?? 'prodi'));
        $targetUnitLabel = $unitName !== ''
            ? format_staff_tu_unit_label($unitName, $unitType)
            : 'Unit Belum Terpetakan';

        $this->render('staff.permintaan-dosen.index', [
            'title'           => 'Permintaan Dosen',
            'requests'        => $requests,
            'counts'          => $counts,
            'scopeCounts'     => $scopeCounts,
            'documentTypes'   => $documentTypes,
            'targetUnitLabel' => $targetUnitLabel,
            'scope'           => $scope,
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
        $jurusanUnitIds = $this->resolveStaffJurusanUnitIds((int) $user['id']);

        $item = $this->findAuthorizedTicketOrRedirect($id, $jurusanUnitIds);
        if ($item === null) {
            return;
        }

        $staffCtx = $this->staffSubmissionModel->staffContext((int) $user['id']);
        $staffUnitId = (int) ($staffCtx['unit_id'] ?? 0);

        $this->render('staff.permintaan-dosen.detail', [
            'title'       => 'Detail Permintaan Dosen',
            'item'        => $item,
            'requestId'   => (string) $item['id'],
            'staffUnitId' => $staffUnitId,
            'user'        => $user,
            'breadcrumbs' => [
                ['label' => 'Permintaan Dosen', 'url' => '/staff/permintaan-dosen'],
                ['label' => 'Detail Permintaan'],
            ],
        ], 'staff');
    }

    /**
     * Memastikan tiket masih dapat dimutasi (belum final dan tidak memiliki dokumen resmi aktif).
     */
    private function guardMutableTicket(array $ticket, string $verb): bool {
        $numericId = (int) $ticket['id'];
        if (PermintaanDosen::isFinalStatus((string) ($ticket['status'] ?? ''))) {
            Flash::set('danger', 'Tiket Permintaan Dosen sudah berstatus final (' . $ticket['status'] . ') sehingga tidak dapat ' . $verb . '.');
            $this->redirect('/staff/permintaan-dosen/' . $numericId);
            return false;
        }
        if (PermintaanDosen::hasActiveLinkedDocument($ticket)) {
            Flash::set('danger', 'Tiket Permintaan Dosen sedang memiliki dokumen resmi aktif sehingga tidak dapat ' . $verb . '.');
            $this->redirect('/staff/permintaan-dosen/' . $numericId);
            return false;
        }
        return true;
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
        $jurusanUnitIds = $this->resolveStaffJurusanUnitIds($userId);

        $ticket = $this->findAuthorizedTicketOrRedirect($id, $jurusanUnitIds);
        if ($ticket === null) {
            return;
        }
        $numericId = (int) $ticket['id'];
        if (!$this->guardMutableTicket($ticket, 'dikirim langsung')) {
            return;
        }

        if (PermintaanDosen::hasActiveLinkedDocument($ticket)) {
            Flash::set('danger', 'Tiket Permintaan Dosen ini sudah memiliki dokumen resmi aktif sehingga tidak dapat dikirim langsung.');
            $this->redirect('/staff/permintaan-dosen/' . $numericId);
            return;
        }

        $note = trim((string) $request->input('note', ''));

        // Validasi ketat berkas surat hasil (MIME nyata, kesesuaian ekstensi PDF/DOC/DOCX, maks 10 MB, izin direktori aman 0755)
        $upload = FileUpload::handleLecturerSentFileUpload($_FILES['sent_file'] ?? []);
        if (!$upload['success'] || empty($upload['rel_path']) || empty($upload['file_name'])) {
            Flash::set('danger', (string) ($upload['error'] ?? 'Berkas surat hasil tidak valid.'));
            $this->redirect('/staff/permintaan-dosen/' . $numericId);
            return;
        }

        $ok = $this->requestModel->sendDirectly($numericId, [
            'file_name'                => (string) $upload['file_name'],
            'file_path'                => (string) $upload['rel_path'],
            'file_size'                => (int) ($upload['file_size'] ?? 0),
            'sent_note'                => $note ?: 'Surat telah disiapkan oleh Staff TU dan siap digunakan.',
            'is_sent_without_official' => 1,
        ], $userId, $jurusanUnitIds);

        if (!$ok) {
            FileUpload::deleteStoredFile((string) $upload['rel_path']);
            Flash::set('danger', 'Tiket Permintaan Dosen tidak dapat diproses karena sudah berstatus final, memiliki dokumen resmi aktif, atau berada di luar cakupan jurusan Anda.');
            $this->redirect('/staff/permintaan-dosen/' . $numericId);
            return;
        }

        Flash::set('success', 'Surat berhasil dikirimkan ke dosen pemohon.');
        $this->redirect('/staff/permintaan-dosen/' . $numericId);
    }

    /**
     * Unduh Lampiran Permintaan Dosen secara terautentikasi dan terisolasi per Jurusan induk.
     */
    public function downloadAttachment(Request $request, Response $response, string $id, string $attachmentId): void {
        $ticket = $this->resolveAuthorizedTicketForDownload($request, $response, $id);
        if ($ticket === null) {
            return;
        }

        if (!ctype_digit($attachmentId) || (int) $attachmentId <= 0 || (int) $attachmentId > self::MAX_INT32) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $attachment = $this->lampiranModel->getById((int) $attachmentId);
        if (!$attachment || (int) ($attachment['request_id'] ?? 0) !== (int) $ticket['id']) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $base = rtrim(BASE_PATH, '/\\');
        $allowedDirs = [
            $base . '/storage/uploads/permintaan_dosen',
            $base . '/public/uploads/permintaan_dosen',
            $base . '/storage/uploads/lr',
            $base . '/public/uploads/lr',
        ];
        $targetPath = FileUpload::resolveContainedFilePath($attachment['file_path'] ?? null, $allowedDirs);
        if ($targetPath === null) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $downloadName = trim((string) ($attachment['file_name'] ?? '')) ?: basename($targetPath);
        $this->streamDownloadFile($response, $targetPath, $downloadName);
    }

    /**
     * Unduh berkas surat terkirim langsung secara terautentikasi dan terisolasi per Jurusan induk.
     */
    public function downloadSentFile(Request $request, Response $response, string $id): void {
        $ticket = $this->resolveAuthorizedTicketForDownload($request, $response, $id);
        if ($ticket === null) {
            return;
        }

        $sentPath = trim((string) ($ticket['sent_file_path'] ?? ''));
        if ($sentPath === '') {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $base = rtrim(BASE_PATH, '/\\');
        $allowedDirs = [
            $base . '/storage/uploads/permintaan_dosen/selesai',
            $base . '/public/uploads/permintaan_dosen/selesai',
            $base . '/storage/uploads/permintaan_dosen',
            $base . '/public/uploads/permintaan_dosen',
        ];
        $targetPath = FileUpload::resolveContainedFilePath($sentPath, $allowedDirs);
        if ($targetPath === null) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $downloadName = trim((string) ($ticket['sent_file_name'] ?? '')) ?: basename($targetPath);
        $this->streamDownloadFile($response, $targetPath, $downloadName);
    }

    /**
     * Memvalidasi sesi staff_tu dan cakupan Jurusan induk untuk endpoint unduhan.
     * Mengembalikan 403 jika tiket ada di jurusan lain, dan 404 jika tidak ditemukan.
     *
     * @return array<string, mixed>|null
     */
    private function resolveAuthorizedTicketForDownload(Request $request, Response $response, string $id): ?array {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return null;
        }

        if (!ctype_digit($id) || (int) $id <= 0 || (int) $id > self::MAX_INT32) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return null;
        }

        $numericId = (int) $id;
        $jurusanUnitIds = $this->resolveStaffJurusanUnitIds((int) $user['id']);
        $ticket = $this->requestModel->getDetail($numericId, $jurusanUnitIds);
        if ($ticket !== null) {
            return $ticket;
        }

        if ($this->requestModel->existsById($numericId)) {
            $response->setStatusCode(403);
            $this->render('errors.403', [], 'none');
            return null;
        }

        $response->setStatusCode(404);
        $this->render('errors.404', [], 'none');
        return null;
    }

    /**
     * Streaming unduhan berkas yang aman dengan header MIME sesuai ekstensi dan nosniff.
     */
    private function streamDownloadFile(Response $response, string $absPath, string $downloadName): void {
        $safeName = basename(str_replace(['\\', "\r", "\n", '"'], ['/', '', '', ''], $downloadName));
        if ($safeName === '') {
            $safeName = basename($absPath);
        }

        $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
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
        header('Content-Length: ' . (string) filesize($absPath));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        readfile($absPath);
        exit;
    }

    /**
     * Menolak tiket permintaan dosen
     */
    public function reject(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];
        $jurusanUnitIds = $this->resolveStaffJurusanUnitIds($userId);

        $ticket = $this->findAuthorizedTicketOrRedirect($id, $jurusanUnitIds);
        if ($ticket === null) {
            return;
        }
        $numericId = (int) $ticket['id'];
        if (!$this->guardMutableTicket($ticket, 'ditolak')) {
            return;
        }

        if (PermintaanDosen::hasActiveLinkedDocument($ticket)) {
            Flash::set('danger', 'Tiket Permintaan Dosen ini sudah memiliki dokumen resmi aktif sehingga tidak dapat ditolak.');
            $this->redirect('/staff/permintaan-dosen/' . $numericId);
            return;
        }

        $reason = trim((string) $request->input('reason', ''));
        if (empty($reason)) {
            Flash::set('danger', 'Alasan penolakan wajib diisi.');
            $this->redirect('/staff/permintaan-dosen/' . $numericId);
            return;
        }

        $ok = $this->requestModel->rejectRequest($numericId, $reason, $userId, $jurusanUnitIds);
        if (!$ok) {
            Flash::set('danger', 'Tiket Permintaan Dosen tidak dapat ditolak karena sudah berstatus final, memiliki dokumen resmi aktif, atau berada di luar cakupan jurusan Anda.');
            $this->redirect('/staff/permintaan-dosen/' . $numericId);
            return;
        }

        Flash::set('success', 'Tiket Permintaan Dosen berhasil ditolak.');
        $this->redirect('/staff/permintaan-dosen/' . $numericId);
    }
}
