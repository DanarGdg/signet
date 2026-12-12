<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\StaffSubmission;
use App\Services\DocumentWorkflow;

/**
 * PengajuanSayaController - Pemantauan dan penarikan pengajuan milik Staff TU sendiri (ADR 0002, ADR 0020).
 *
 * Routes:
 *   GET  /staff/pengajuan-saya/dalam-proses → inProgress()
 *   GET  /staff/pengajuan-saya/ditolak      → rejected() (alias: /perlu-revisi)
 *   GET  /staff/pengajuan-saya/selesai      → completed()
 *   GET  /staff/pengajuan-saya/ditarik      → withdrawn()
 *   GET  /staff/pengajuan/{id}              → detail()
 *   POST /staff/pengajuan/{id}/tarik        → withdraw()
 */
class PengajuanSayaController extends Controller {

    private const PER_PAGE = 10;

    private StaffSubmission $submissionModel;

    public function __construct() {
        $this->submissionModel = new StaffSubmission();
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

    public function rejected(Request $request, Response $response): void {
        $this->renderPaginatedTab($request, $response, 'ditolak', 'staff.pengajuan-saya.perlu-revisi', [
            'title'      => 'Pengajuan Saya Ditolak',
            'breadcrumb' => 'Ditolak',
            'basePath'   => '/staff/pengajuan-saya/ditolak',
            'mapper'     => function (array $doc): array {
                $doc['date_label']        = $this->formatTanggalIndoPendek($doc['date'] ?? null);
                $doc['rejected_at_label'] = $this->formatTanggalIndoPanjang($doc['rejected_at'] ?? null);
                return $doc;
            },
        ]);
    }

    public function revision(Request $request, Response $response): void {
        $this->rejected($request, $response);
    }

    public function completed(Request $request, Response $response): void {
        $this->renderPaginatedTab($request, $response, 'selesai', 'staff.pengajuan-saya.selesai', [
            'title'      => 'Pengajuan Saya Selesai',
            'breadcrumb' => 'Selesai',
            'basePath'   => '/staff/pengajuan-saya/selesai',
            'mapper'     => function (array $doc): array {
                $doc['date_label']      = $this->formatTanggalIndoHari($doc['date'] ?? null);
                $doc['completed_label'] = $this->formatTanggalIndoHari($doc['completed_at'] ?? null);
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
                $doc['date_label']      = $this->formatTanggalIndoHari($doc['date'] ?? null);
                $doc['withdrawn_label'] = $this->formatTanggalIndoHari($doc['withdrawn_at'] ?? null);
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
        $ctx    = $this->submissionModel->staffContext($userId);
        $jurusanUnitIds = $ctx !== null ? (array) ($ctx['jurusan_unit_ids'] ?? []) : [];

        $submission = $this->submissionModel->findSubmissionDetail($docId, $userId, $jurusanUnitIds);

        if (!$submission) {
            Flash::set('danger', 'Pengajuan tidak ditemukan.');
            $this->redirect('/staff/pengajuan-saya/dalam-proses');
            return;
        }

        $isCreator = (bool) ($submission['is_creator'] ?? true);
        $breadcrumbs = (!$isCreator && !empty($submission['linked_request_id']))
            ? [
                'Permintaan Dosen'   => '/staff/permintaan-dosen',
                'Detail Permintaan'  => '/staff/permintaan-dosen/' . (int) $submission['linked_request_id'],
                $submission['title'] => null,
            ]
            : [
                'Pengajuan Saya'     => $submission['list_url'],
                $submission['title'] => null,
            ];

        $versionModel = new \App\Models\DocumentVersion();
        $versions = $versionModel->getByDocumentId($docId);
        foreach ($versions as &$vRow) {
            $vRow['page_count'] = \App\Helpers\FileUpload::countPdfPages(
                (string) ($vRow['file_path'] ?? ($submission['file']['path'] ?? ''))
            );
        }
        unset($vRow);
        $isPartiallySigned = $versionModel->isPartiallySignedForDocument([
            'id'         => $docId,
            'raw_status' => $submission['raw_status'] ?? '',
            'status'     => $submission['status'] ?? '',
            'file_path'  => $submission['file']['path'] ?? '',
        ], $versions);

        $this->render('staff.pengajuan-saya.detail', [
            'title'             => $submission['title'],
            'user'              => $user,
            'submission'        => $submission,
            'versions'          => $versions,
            'isPartiallySigned' => $isPartiallySigned,
            'sidebarActive'     => $submission['sidebar'],
            'breadcrumbs'       => $breadcrumbs,
            'stylesheets'       => ['css/staff-pengajuan-detail.css'],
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

    private function formatTanggalIndoHari(?string $date): string {
        return $this->formatTanggalIndo($date, 'hari');
    }

    private function formatTanggalIndoPendek(?string $date): string {
        return $this->formatTanggalIndo($date, 'pendek');
    }

    private function formatTanggalIndoPanjang(?string $date): string {
        return $this->formatTanggalIndo($date, 'panjang');
    }

    private function formatTanggalIndo(?string $date, string $style): string {
        $formatted = format_indo_date($date, false, $style === 'pendek');
        if ($formatted === '-') {
            return '-';
        }
        if ($style === 'hari') {
            $ts = strtotime((string) $date);
            if ($ts === false) {
                return '-';
            }
            $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            return $hari[(int) date('w', $ts)] . ', ' . $formatted;
        }
        return $formatted;
    }
}
