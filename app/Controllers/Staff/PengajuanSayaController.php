<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\User;
use App\Models\StaffSubmission;
use App\Services\DocumentWorkflow;

/**
 * PengajuanSayaController - Pemantauan dan penarikan pengajuan milik Staff TU sendiri (ADR 0002).
 *
 * Routes:
 *   GET  /staff/pengajuan-saya/dalam-proses → inProgress()
 *   GET  /staff/pengajuan-saya/perlu-revisi → revision()
 *   GET  /staff/pengajuan-saya/selesai      → completed()
 *   GET  /staff/pengajuan-saya/ditarik      → withdrawn()
 *   GET  /staff/pengajuan/{id}              → detail()
 *   POST /staff/pengajuan/{id}/tarik        → withdraw()
 */
class PengajuanSayaController extends Controller {

    private const PER_PAGE = 10;

    private StaffSubmission $submissionModel;
    private User $userModel;

    public function __construct() {
        $this->submissionModel = new StaffSubmission();
        $this->userModel       = new User();
    }

    public function inProgress(Request $request, Response $response): void {
        $this->renderPaginatedTab($request, $response, 'dalam_proses', 'staff.pengajuan-saya.dalam-proses', [
            'title'      => 'Pengajuan Saya Dalam Proses',
            'breadcrumb' => 'Dalam Proses',
            'basePath'   => '/staff/pengajuan-saya/dalam-proses',
            'mapper'     => function (array $doc): array {
                $doc['date_label'] = $this->formatTanggalIndoHari($doc['date']);
                return $doc;
            },
        ]);
    }

    public function revision(Request $request, Response $response): void {
        $this->renderPaginatedTab($request, $response, 'perlu_revisi', 'staff.pengajuan-saya.perlu-revisi', [
            'title'      => 'Pengajuan Saya Perlu Revisi',
            'breadcrumb' => 'Perlu Revisi',
            'basePath'   => '/staff/pengajuan-saya/perlu-revisi',
            'mapper'     => function (array $doc): array {
                $doc['date_label']        = $this->formatTanggalIndoPendek($doc['date']);
                $doc['rejected_at_label'] = $this->formatTanggalIndoPanjang((string) $doc['rejected_at']);
                return $doc;
            },
        ]);
    }

    public function completed(Request $request, Response $response): void {
        $this->renderPaginatedTab($request, $response, 'selesai', 'staff.pengajuan-saya.selesai', [
            'title'      => 'Pengajuan Saya Selesai',
            'breadcrumb' => 'Selesai',
            'basePath'   => '/staff/pengajuan-saya/selesai',
            'mapper'     => function (array $doc): array {
                $doc['date_label']      = $this->formatTanggalIndoHari($doc['date']);
                $doc['completed_label'] = $this->formatTanggalIndoHari((string) $doc['completed_at']);
                return $doc;
            },
        ]);
    }

    public function withdrawn(Request $request, Response $response): void {
        $this->renderPaginatedTab($request, $response, 'ditarik', 'staff.pengajuan-saya.ditarik', [
            'title'      => 'Pengajuan Saya Ditarik',
            'breadcrumb' => 'Ditarik',
            'basePath'   => '/staff/pengajuan-saya/ditarik',
            'mapper'     => function (array $doc): array {
                $doc['date_label']      = $this->formatTanggalIndoHari($doc['date']);
                $doc['withdrawn_label'] = $this->formatTanggalIndoHari((string) $doc['withdrawn_at']);
                return $doc;
            },
        ]);
    }

    /**
     * Render salah satu tab Pengajuan Saya dengan paginasi server berbasis basis data.
     *
     * @param array{title:string, breadcrumb:string, basePath:string, mapper:callable} $config
     */
    private function renderPaginatedTab(Request $request, Response $response, string $tab, string $view, array $config): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];

        $search   = trim((string) $request->input('search', ''));
        $ownerKey = (string) $request->input('atas_nama', 'all');
        if (!in_array($ownerKey, ['all', 'internal', 'student', 'lecturer'], true)) {
            $ownerKey = 'all';
        }

        $totalCount    = $this->submissionModel->countSubmissionsByStaff($userId, $tab);
        $filteredCount = ($search === '' && $ownerKey === 'all')
            ? $totalCount
            : $this->submissionModel->countSubmissionsByStaff($userId, $tab, $search, $ownerKey);

        $totalPages  = max(1, (int) ceil($filteredCount / self::PER_PAGE));
        $currentPage = max(1, (int) $request->input('page', 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * self::PER_PAGE;

        $documents = $this->submissionModel->getSubmissionsByStaff(
            $userId,
            $tab,
            $search,
            $ownerKey,
            self::PER_PAGE,
            $offset
        );
        $documents = array_map($config['mapper'], $documents);

        $this->render($view, [
            'title'          => $config['title'],
            'user'           => $user,
            'documents'      => $documents,
            'totalCount'     => $totalCount,
            'filteredCount'  => $filteredCount,
            'currentPage'    => $currentPage,
            'totalPages'     => $totalPages,
            'perPage'        => self::PER_PAGE,
            'currentSearch'  => $search,
            'currentOwner'   => $ownerKey,
            'paginationPath' => $config['basePath'],
            'breadcrumbs'    => [
                'Pengajuan Saya'      => null,
                $config['breadcrumb'] => null,
            ],
            'stylesheets'    => ['css/pengajuan-saya.css'],
        ], 'staff');
    }

    public function detail(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];
        $docId  = (int) $id;

        $submission = $this->submissionModel->findSubmissionDetail($docId, $userId);

        if (!$submission) {
            Flash::set('danger', 'Pengajuan tidak ditemukan.');
            $this->redirect('/staff/pengajuan-saya/dalam-proses');
            return;
        }

        $this->render('staff.pengajuan-saya.detail', [
            'title'         => $submission['title'],
            'user'          => $user,
            'submission'    => $submission,
            'sidebarActive' => $submission['sidebar'],
            'breadcrumbs'   => [
                'Pengajuan Saya'       => $submission['list_url'],
                $submission['title']   => null,
            ],
            'stylesheets'   => ['css/staff-pengajuan-detail.css'],
        ], 'staff');
    }

    public function withdraw(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }
        $userId = (int) $user['id'];
        $docId  = (int) $id;
        $detailUrl = '/staff/pengajuan/' . $docId;

        $submission = $this->submissionModel->findSubmissionDetail($docId, $userId);

        if (!$submission) {
            Flash::set('danger', 'Pengajuan tidak ditemukan.');
            $this->redirect('/staff/pengajuan-saya/dalam-proses');
            return;
        }

        if ($submission['status'] !== 'dalam_proses') {
            Flash::set('danger', 'Pengajuan ini tidak dapat ditarik.');
            $this->redirect($detailUrl);
            return;
        }

        if (!empty($submission['signed_by'])) {
            Flash::set('danger', 'Dokumen sudah ditandatangani dan tidak dapat ditarik.');
            $this->redirect($detailUrl);
            return;
        }

        $reason = trim((string) $request->input('reason', ''));
        if ($reason === '') {
            Flash::set('danger', 'Alasan penarikan wajib diisi.');
            $this->redirect($detailUrl);
            return;
        }

        try {
            DocumentWorkflow::withdraw($docId, $userId, $reason);
            Flash::set('success', 'Pengajuan berhasil ditarik.');
            $this->redirect('/staff/pengajuan-saya/ditarik');
        } catch (\Throwable $e) {
            Flash::set('danger', 'Gagal menarik pengajuan: ' . $e->getMessage());
            $this->redirect($detailUrl);
        }
    }

    private function formatTanggalWaktu(string $datetime): string {
        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $ts = strtotime($datetime);
        return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ', ' . date('H.i', $ts);
    }

    private function formatTanggalIndoHari(string $date): string {
        $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $ts = strtotime($date);
        return $hari[(int) date('w', $ts)] . ', ' . date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }

    private function formatTanggalIndoPendek(string $date): string {
        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $ts = strtotime($date);
        return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }

    private function formatTanggalIndoPanjang(string $date): string {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $ts = strtotime($date);
        return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }
}
