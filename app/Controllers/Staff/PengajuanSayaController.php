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

    private StaffSubmission $submissionModel;
    private User $userModel;

    public function __construct() {
        $this->submissionModel = new StaffSubmission();
        $this->userModel       = new User();
    }

    public function inProgress(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user   = $this->userModel->find($userId) ?? Session::get('user');

        $search   = trim((string) $request->input('search', ''));
        $ownerKey = (string) $request->input('atas_nama', 'all');

        $documents  = $this->submissionModel->getSubmissionsByStaff($userId, 'dalam_proses', $search, $ownerKey);
        $totalCount = $this->submissionModel->countSubmissionsByStaff($userId, 'dalam_proses');

        $documents = array_map(function (array $doc): array {
            $doc['date_label'] = $this->formatTanggalIndoHari($doc['date']);
            return $doc;
        }, $documents);

        $this->render('staff.pengajuan-saya.dalam-proses', [
            'title'         => 'Pengajuan Saya Dalam Proses',
            'user'          => $user,
            'documents'     => $documents,
            'totalCount'    => $totalCount,
            'currentSearch' => $search,
            'currentOwner'  => $ownerKey,
            'breadcrumbs'   => [
                'Pengajuan Saya' => null,
                'Dalam Proses'   => null,
            ],
            'stylesheets'   => ['css/pengajuan-saya.css'],
        ], 'staff');
    }

    public function revision(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user   = $this->userModel->find($userId) ?? Session::get('user');

        $search    = trim((string) $request->input('search', ''));
        $documents = $this->submissionModel->getSubmissionsByStaff($userId, 'perlu_revisi', $search);

        $documents = array_map(function (array $doc): array {
            $doc['date_label']        = $this->formatTanggalIndoPendek($doc['date']);
            $doc['rejected_at_label'] = $this->formatTanggalIndoPanjang((string) $doc['rejected_at']);
            return $doc;
        }, $documents);

        $this->render('staff.pengajuan-saya.perlu-revisi', [
            'title'         => 'Pengajuan Saya Perlu Revisi',
            'user'          => $user,
            'documents'     => $documents,
            'currentSearch' => $search,
            'breadcrumbs'   => [
                'Pengajuan Saya' => null,
                'Perlu Revisi'   => null,
            ],
            'stylesheets'   => ['css/pengajuan-saya.css'],
        ], 'staff');
    }

    public function completed(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user   = $this->userModel->find($userId) ?? Session::get('user');

        $search   = trim((string) $request->input('search', ''));
        $ownerKey = (string) $request->input('atas_nama', 'all');

        $documents  = $this->submissionModel->getSubmissionsByStaff($userId, 'selesai', $search, $ownerKey);
        $totalCount = $this->submissionModel->countSubmissionsByStaff($userId, 'selesai');

        $documents = array_map(function (array $doc): array {
            $doc['date_label']      = $this->formatTanggalIndoHari($doc['date']);
            $doc['completed_label'] = $this->formatTanggalIndoHari((string) $doc['completed_at']);
            return $doc;
        }, $documents);

        $this->render('staff.pengajuan-saya.selesai', [
            'title'         => 'Pengajuan Saya Selesai',
            'user'          => $user,
            'documents'     => $documents,
            'totalCount'    => $totalCount,
            'currentSearch' => $search,
            'currentOwner'  => $ownerKey,
            'breadcrumbs'   => [
                'Pengajuan Saya' => null,
                'Selesai'        => null,
            ],
            'stylesheets'   => ['css/pengajuan-saya.css'],
        ], 'staff');
    }

    public function withdrawn(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user   = $this->userModel->find($userId) ?? Session::get('user');

        $search   = trim((string) $request->input('search', ''));
        $ownerKey = (string) $request->input('atas_nama', 'all');

        $documents  = $this->submissionModel->getSubmissionsByStaff($userId, 'ditarik', $search, $ownerKey);
        $totalCount = $this->submissionModel->countSubmissionsByStaff($userId, 'ditarik');

        $documents = array_map(function (array $doc): array {
            $doc['date_label']      = $this->formatTanggalIndoHari($doc['date']);
            $doc['withdrawn_label'] = $this->formatTanggalIndoHari((string) $doc['withdrawn_at']);
            return $doc;
        }, $documents);

        $this->render('staff.pengajuan-saya.ditarik', [
            'title'         => 'Pengajuan Saya Ditarik',
            'user'          => $user,
            'documents'     => $documents,
            'totalCount'    => $totalCount,
            'currentSearch' => $search,
            'currentOwner'  => $ownerKey,
            'breadcrumbs'   => [
                'Pengajuan Saya' => null,
                'Ditarik'        => null,
            ],
            'stylesheets'   => ['css/pengajuan-saya.css'],
        ], 'staff');
    }

    public function detail(Request $request, Response $response, string $id): void {
        $userId = (int) Session::get('user_id');
        $docId  = (int) $id;

        $submission = $this->submissionModel->findSubmissionDetail($docId, $userId);

        if (!$submission) {
            Flash::set('danger', 'Pengajuan tidak ditemukan.');
            $this->redirect('/staff/pengajuan-saya/dalam-proses');
            return;
        }

        $user = $this->userModel->find($userId) ?? Session::get('user');

        $this->render('staff.pengajuan-saya.detail', [
            'title'         => $submission['title'],
            'user'          => $user,
            'submission'    => $submission,
            'sidebarActive' => $submission['sidebar'],
            'breadcrumbs'   => [
                'Pengajuan Saya'       => base_url($submission['list_url']),
                $submission['title']   => null,
            ],
            'stylesheets'   => ['css/staff-pengajuan-detail.css'],
        ], 'staff');
    }

    public function withdraw(Request $request, Response $response, string $id): void {
        $userId = (int) Session::get('user_id');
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
