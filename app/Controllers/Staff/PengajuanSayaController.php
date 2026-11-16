<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\User;

/**
 * PengajuanSayaController - Daftar pengajuan milik Staff TU sendiri.
 *
 * Routes:
 *   GET /staff/pengajuan-saya/dalam-proses → inProgress()
 *   GET /staff/pengajuan-saya/perlu-revisi → revision()
 *   GET /staff/pengajuan-saya/selesai → completed()
 *   GET /staff/pengajuan-saya/ditarik → withdrawn()
 */
class PengajuanSayaController extends Controller {
    public function inProgress(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $search   = trim((string) $request->input('search', ''));
        $ownerKey = (string) $request->input('atas_nama', 'all');

        // TODO: Ganti data dummy pengajuan dengan data asli dari model (Document / Submission).
        // owner: internal | student | lecturer
        // steps: state 'done' (centang), 'active' (sedang berjalan), 'pending' (belum)
        // action pada langkah 'active': 'sign' (pena) atau 'verify' (perisai)
        $allDocuments = [
            [
                'title'     => 'Surat Peminjaman Laboratorium',
                'id'        => 101,
                'code'      => 'PGJ-2026-0117',
                'date'      => '2026-10-20',
                'mass'      => false,
                'owner'     => 'internal',
                'owner_name' => null,
                'owner_nim' => null,
                'steps'     => [
                    ['label' => 'Kaprodi', 'state' => 'active', 'action' => 'sign'],
                    ['label' => 'Kajur',   'state' => 'pending'],
                ],
                'status'    => 'waiting_signature',
            ],
            [
                'title'     => 'Surat Permohonan Kunjungan Industri',
                'id'        => 102,
                'code'      => 'PGJ-2026-0118',
                'date'      => '2026-10-22',
                'mass'      => false,
                'owner'     => 'internal',
                'owner_name' => null,
                'owner_nim' => null,
                'steps'     => [
                    ['label' => 'Kajur', 'state' => 'active', 'action' => 'sign'],
                ],
                'status'    => 'waiting_signature',
            ],
            [
                'title'     => 'Surat Permohonan Kunjungan Industri',
                'id'        => 103,
                'code'      => 'PGJ-2026-0119',
                'date'      => '2026-10-22',
                'mass'      => false,
                'owner'     => 'internal',
                'owner_name' => null,
                'owner_nim' => null,
                'steps'     => [
                    ['label' => 'Kajur', 'state' => 'active', 'action' => 'sign'],
                ],
                'status'    => 'waiting_signature',
            ],
            [
                'title'     => 'Surat Persetujuan MBKM',
                'id'        => 104,
                'code'      => 'PGJ-2026-0120',
                'date'      => '2026-10-21',
                'mass'      => false,
                'owner'     => 'lecturer',
                'owner_name' => '[Nama]',
                'owner_nim' => null,
                'steps'     => [
                    ['label' => 'Kaprodi', 'state' => 'done'],
                    ['label' => 'Kajur',   'state' => 'active', 'action' => 'sign'],
                ],
                'status'    => 'waiting_signature',
            ],
            [
                'title'     => 'Surat Rekomendasi Lomba',
                'id'        => 105,
                'code'      => 'PGJ-2026-0121',
                'date'      => '2026-10-27',
                'mass'      => false,
                'owner'     => 'student',
                'owner_name' => '[Nama]',
                'owner_nim' => '2507411087',
                'steps'     => [
                    ['label' => 'Kajur', 'state' => 'active', 'action' => 'sign'],
                ],
                'status'    => 'waiting_signature',
            ],
            [
                'title'     => 'Surat Rekomendasi Lomba',
                'id'        => 106,
                'code'      => 'PGJ-2026-0122',
                'date'      => '2026-10-27',
                'mass'      => false,
                'owner'     => 'student',
                'owner_name' => '[Nama]',
                'owner_nim' => '2507411088',
                'steps'     => [
                    ['label' => 'Kajur', 'state' => 'active', 'action' => 'sign'],
                ],
                'status'    => 'waiting_signature',
            ],
            [
                'title'     => 'Surat Keterangan Mahasiswa Aktif',
                'id'        => 107,
                'code'      => 'PGJ-2026-0123',
                'date'      => '2026-10-27',
                'mass'      => true,
                'owner'     => 'internal',
                'owner_name' => null,
                'owner_nim' => null,
                'steps'     => [
                    ['label' => 'Kaprodi', 'state' => 'active', 'action' => 'verify'],
                    ['label' => 'Kajur',   'state' => 'pending'],
                ],
                'status'    => 'waiting_verification',
            ],
            [
                'title'     => 'Surat Keterangan Mahasiswa Aktif',
                'id'        => 108,
                'code'      => 'PGJ-2026-0124',
                'date'      => '2026-10-27',
                'mass'      => true,
                'owner'     => 'internal',
                'owner_name' => null,
                'owner_nim' => null,
                'steps'     => [
                    ['label' => 'Kaprodi', 'state' => 'active', 'action' => 'verify'],
                    ['label' => 'Kajur',   'state' => 'pending'],
                ],
                'status'    => 'waiting_verification',
            ],
        ];

        $documents = array_values(array_filter($allDocuments, function (array $doc) use ($search, $ownerKey): bool {
            if ($search !== '' && stripos($doc['title'] . ' ' . $doc['code'], $search) === false) {
                return false;
            }
            if ($ownerKey !== 'all' && $doc['owner'] !== $ownerKey) {
                return false;
            }
            return true;
        }));

        $documents = array_map(function (array $doc): array {
            $doc['date_label'] = $this->formatTanggalIndoHari($doc['date']);
            return $doc;
        }, $documents);

        $this->render('staff.pengajuan-saya.dalam-proses', [
            'title'         => 'Pengajuan Saya Dalam Proses',
            'user'          => $user,
            'documents'     => $documents,
            'totalCount'    => count($allDocuments),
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
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $search = trim((string) $request->input('search', ''));

        // TODO: Ganti data dummy pengajuan ditolak dengan data asli dari model (Document / Submission).
        // steps: state 'done' (centang hijau), 'rejected' (X merah), 'pending' (belum)
        // rejected_at / rejected_by: data penolakan terakhir dari riwayat verifikasi
        $allDocuments = [
            [
                'id'          => 144,
                'title'       => 'Surat Undangan Rapat Jurusan',
                'code'        => 'PGJ-2026-0144',
                'date'        => '2026-10-30',
                'owner'       => 'internal',
                'owner_name'  => null,
                'owner_nim'   => null,
                'steps'       => [
                    ['label' => 'Diajukan', 'state' => 'done'],
                    ['label' => 'Kaprodi',  'state' => 'done'],
                    ['label' => 'Kajur',    'state' => 'rejected'],
                ],
                'rejected_by' => 'Kajur',
                'rejected_at' => '2026-11-03',
                'reason'      => 'Tanggal rapat pada surat berbeda dengan nota dinas. Mohon sesuaikan lalu ajukan ulang.',
            ],
            [
                'id'          => 151,
                'title'       => 'Surat Permohonan Kunjungan Industri',
                'code'        => 'PGJ-2026-0151',
                'date'        => '2026-11-02',
                'owner'       => 'lecturer',
                'owner_name'  => '[Nama]',
                'owner_nim'   => null,
                'steps'       => [
                    ['label' => 'Diajukan', 'state' => 'done'],
                    ['label' => 'Kaprodi',  'state' => 'rejected'],
                    ['label' => 'Kajur',    'state' => 'pending'],
                ],
                'rejected_by' => 'Kaprodi',
                'rejected_at' => '2026-11-04',
                'reason'      => 'Lampiran proposal kegiatan belum ada. Silakan lengkapi lampiran sebelum diajukan ulang.',
            ],
            [
                'id'          => 157,
                'title'       => 'Surat Rekomendasi Lomba',
                'code'        => 'PGJ-2026-0157',
                'date'        => '2026-11-05',
                'owner'       => 'student',
                'owner_name'  => '[Nama]',
                'owner_nim'   => '2507411087',
                'steps'       => [
                    ['label' => 'Diajukan', 'state' => 'done'],
                    ['label' => 'Kaprodi',  'state' => 'done'],
                    ['label' => 'Kajur',    'state' => 'rejected'],
                ],
                'rejected_by' => 'Kajur',
                'rejected_at' => '2026-11-06',
                'reason'      => 'Nomor surat pengantar tidak sesuai dengan format terbaru. Perbaiki nomor lalu ajukan ulang.',
            ],
        ];

        $documents = array_values(array_filter($allDocuments, function (array $doc) use ($search): bool {
            return $search === '' || stripos($doc['title'] . ' ' . $doc['code'], $search) !== false;
        }));

        $documents = array_map(function (array $doc): array {
            $doc['date_label']        = $this->formatTanggalIndoPendek($doc['date']);
            $doc['rejected_at_label'] = $this->formatTanggalIndoPanjang($doc['rejected_at']);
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
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $search   = trim((string) $request->input('search', ''));
        $ownerKey = (string) $request->input('atas_nama', 'all');

        // TODO: Ganti data dummy pengajuan selesai dengan data asli dari model (Document / Submission).
        // signers: penandatangan sesuai alur dokumen, dirender sebagai chip
        $allDocuments = [
            [
                'title'        => 'Surat Peminjaman Laboratorium',
                'id'           => 201,
                'code'         => 'PGJ-2026-0201',
                'date'         => '2026-10-20',
                'mass'         => false,
                'owner'        => 'internal',
                'owner_name'   => null,
                'owner_nim'    => null,
                'official_no'  => 'ST/TI/0201/2026',
                'signers'      => ['Kaprodi', 'Kajur'],
                'completed_at' => '2026-10-22',
            ],
            [
                'title'        => 'Surat Permohonan Kunjungan Industri',
                'id'           => 202,
                'code'         => 'PGJ-2026-0202',
                'date'         => '2026-10-22',
                'mass'         => false,
                'owner'        => 'internal',
                'owner_name'   => null,
                'owner_nim'    => null,
                'official_no'  => 'ST/TI/0202/2026',
                'signers'      => ['Kaprodi'],
                'completed_at' => '2026-10-23',
            ],
            [
                'title'        => 'Surat Permohonan Kunjungan Industri',
                'id'           => 203,
                'code'         => 'PGJ-2026-0203',
                'date'         => '2026-10-22',
                'mass'         => false,
                'owner'        => 'internal',
                'owner_name'   => null,
                'owner_nim'    => null,
                'official_no'  => 'ST/TI/0203/2026',
                'signers'      => ['Kajur'],
                'completed_at' => '2026-10-24',
            ],
            [
                'title'        => 'Surat Persetujuan MBKM',
                'id'           => 204,
                'code'         => 'PGJ-2026-0204',
                'date'         => '2026-10-21',
                'mass'         => false,
                'owner'        => 'lecturer',
                'owner_name'   => '[Nama]',
                'owner_nim'    => null,
                'official_no'  => 'ST/TI/0204/2026',
                'signers'      => ['Kaprodi', 'Kajur'],
                'completed_at' => '2026-10-23',
            ],
            [
                'title'        => 'Surat Rekomendasi Lomba',
                'id'           => 205,
                'code'         => 'PGJ-2026-0205',
                'date'         => '2026-10-27',
                'mass'         => false,
                'owner'        => 'student',
                'owner_name'   => '[Nama]',
                'owner_nim'    => '2507411087',
                'official_no'  => 'ST/TI/0205/2026',
                'signers'      => ['Kaprodi', 'Kajur'],
                'completed_at' => '2026-10-28',
            ],
            [
                'title'        => 'Surat Rekomendasi Lomba',
                'id'           => 206,
                'code'         => 'PGJ-2026-0206',
                'date'         => '2026-10-27',
                'mass'         => false,
                'owner'        => 'student',
                'owner_name'   => '[Nama]',
                'owner_nim'    => '2507411088',
                'official_no'  => 'ST/TI/0206/2026',
                'signers'      => ['Kaprodi', 'Kajur'],
                'completed_at' => '2026-10-29',
            ],
            [
                'title'        => 'Surat Keterangan Mahasiswa Aktif',
                'id'           => 207,
                'code'         => 'PGJ-2026-0207',
                'date'         => '2026-10-27',
                'mass'         => true,
                'owner'        => 'internal',
                'owner_name'   => null,
                'owner_nim'    => null,
                'official_no'  => 'ST/TI/0207/2026',
                'signers'      => ['Kaprodi', 'Kajur'],
                'completed_at' => '2026-10-30',
            ],
            [
                'title'        => 'Surat Keterangan Mahasiswa Aktif',
                'id'           => 208,
                'code'         => 'PGJ-2026-0208',
                'date'         => '2026-10-27',
                'mass'         => true,
                'owner'        => 'internal',
                'owner_name'   => null,
                'owner_nim'    => null,
                'official_no'  => 'ST/TI/0208/2026',
                'signers'      => ['Kaprodi', 'Kajur'],
                'completed_at' => '2026-10-30',
            ],
        ];

        $documents = array_values(array_filter($allDocuments, function (array $doc) use ($search, $ownerKey): bool {
            if ($search !== '' && stripos($doc['title'] . ' ' . $doc['code'], $search) === false) {
                return false;
            }
            if ($ownerKey !== 'all' && $doc['owner'] !== $ownerKey) {
                return false;
            }
            return true;
        }));

        $documents = array_map(function (array $doc): array {
            $doc['date_label']      = $this->formatTanggalIndoHari($doc['date']);
            $doc['completed_label'] = $this->formatTanggalIndoHari($doc['completed_at']);
            return $doc;
        }, $documents);

        $this->render('staff.pengajuan-saya.selesai', [
            'title'         => 'Pengajuan Saya Selesai',
            'user'          => $user,
            'documents'     => $documents,
            'totalCount'    => count($allDocuments),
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
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $search   = trim((string) $request->input('search', ''));
        $ownerKey = (string) $request->input('atas_nama', 'all');

        // TODO: Ganti data dummy pengajuan ditarik dengan data asli dari model (Document / Submission).
        // steps: state 'done' (centang hijau) atau 'pending' (abu-abu, belum dijalankan)
        $allDocuments = [
            [
                'id'           => 301,
                'title'        => 'Surat Peminjaman Laboratorium',
                'code'         => 'PGJ-2026-0301',
                'date'         => '2026-10-20',
                'mass'         => false,
                'owner'        => 'internal',
                'owner_name'   => null,
                'owner_nim'    => null,
                'steps'        => [
                    ['label' => 'Diajukan', 'state' => 'done'],
                    ['label' => 'Kaprodi',  'state' => 'pending'],
                    ['label' => 'Kajur',    'state' => 'pending'],
                ],
                'withdrawn_at' => '2026-10-21',
            ],
            [
                'id'           => 302,
                'title'        => 'Surat Persetujuan MBKM',
                'code'         => 'PGJ-2026-0302',
                'date'         => '2026-10-21',
                'mass'         => false,
                'owner'        => 'lecturer',
                'owner_name'   => '[Nama]',
                'owner_nim'    => null,
                'steps'        => [
                    ['label' => 'Diajukan', 'state' => 'done'],
                    ['label' => 'Kaprodi',  'state' => 'done'],
                    ['label' => 'Kajur',    'state' => 'pending'],
                ],
                'withdrawn_at' => '2026-10-23',
            ],
            [
                'id'           => 303,
                'title'        => 'Surat Rekomendasi Lomba',
                'code'         => 'PGJ-2026-0303',
                'date'         => '2026-10-27',
                'mass'         => true,
                'owner'        => 'student',
                'owner_name'   => '[Nama]',
                'owner_nim'    => '2507411089',
                'steps'        => [
                    ['label' => 'Diajukan', 'state' => 'done'],
                    ['label' => 'Kaprodi',  'state' => 'pending'],
                    ['label' => 'Kajur',    'state' => 'pending'],
                ],
                'withdrawn_at' => '2026-10-28',
            ],
        ];

        $documents = array_values(array_filter($allDocuments, function (array $doc) use ($search, $ownerKey): bool {
            if ($search !== '' && stripos($doc['title'] . ' ' . $doc['code'], $search) === false) {
                return false;
            }
            if ($ownerKey !== 'all' && $doc['owner'] !== $ownerKey) {
                return false;
            }
            return true;
        }));

        $documents = array_map(function (array $doc): array {
            $doc['date_label']      = $this->formatTanggalIndoHari($doc['date']);
            $doc['withdrawn_label'] = $this->formatTanggalIndoHari($doc['withdrawn_at']);
            return $doc;
        }, $documents);

        $this->render('staff.pengajuan-saya.ditarik', [
            'title'         => 'Pengajuan Saya Ditarik',
            'user'          => $user,
            'documents'     => $documents,
            'totalCount'    => count($allDocuments),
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
        $submission = $this->findSubmission((int) $id);

        if (!$submission) {
            Flash::set('danger', 'Pengajuan tidak ditemukan.');
            $this->redirect('/staff/pengajuan-saya/dalam-proses');
            return;
        }

        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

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
        $submission = $this->findSubmission((int) $id);

        if (!$submission) {
            Flash::set('danger', 'Pengajuan tidak ditemukan.');
            $this->redirect('/staff/pengajuan-saya/dalam-proses');
            return;
        }

        $detailUrl = '/staff/pengajuan/' . (int) $id;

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

        // TODO: Logika penarikan belum dibuat. Saat sudah ada: ubah status menjadi 'ditarik',
        // simpan $reason ke log aktivitas, dan kirim notifikasi ke penerima (mis. Kaprodi yang sedang menerima dokumen).
        Flash::set('warning', 'Fitur tarik pengajuan belum tersedia.');
        $this->redirect($detailUrl);
    }

    private function findSubmission(int $id): ?array {
        // TODO: Ganti dengan query pengajuan dari model (Document / Submission) berdasarkan ID.
        return $this->dummySubmissions()[$id] ?? null;
    }

    private function dummySubmissions(): array {
        $items = [];

        // Dalam Proses: data lengkap. ID sama dengan tombol Lihat Detail di halaman daftar.
        $inProgress = [
            ['id' => 101, 'title' => 'Surat Peminjaman Laboratorium', 'code' => 'PGJ-2026-0117', 'date' => '2026-10-20', 'owner' => 'internal', 'steps' => ['Kaprodi', 'Kajur'], 'active' => 'Kaprodi'],
            ['id' => 102, 'title' => 'Surat Permohonan Kunjungan Industri', 'code' => 'PGJ-2026-0118', 'date' => '2026-10-22', 'owner' => 'internal', 'steps' => ['Kajur'], 'active' => 'Kajur'],
            ['id' => 103, 'title' => 'Surat Permohonan Kunjungan Industri', 'code' => 'PGJ-2026-0119', 'date' => '2026-10-22', 'owner' => 'internal', 'steps' => ['Kajur'], 'active' => 'Kajur'],
            ['id' => 104, 'title' => 'Surat Persetujuan MBKM', 'code' => 'PGJ-2026-0120', 'date' => '2026-10-21', 'owner' => 'lecturer', 'steps' => ['Kaprodi', 'Kajur'], 'active' => 'Kajur'],
            ['id' => 105, 'title' => 'Surat Rekomendasi Lomba', 'code' => 'PGJ-2026-0121', 'date' => '2026-10-27', 'owner' => 'student', 'nim' => '2507411087', 'steps' => ['Kajur'], 'active' => 'Kajur'],
            ['id' => 106, 'title' => 'Surat Rekomendasi Lomba', 'code' => 'PGJ-2026-0122', 'date' => '2026-10-27', 'owner' => 'student', 'nim' => '2507411088', 'steps' => ['Kajur'], 'active' => 'Kajur'],
            ['id' => 107, 'title' => 'Surat Keterangan Mahasiswa Aktif', 'code' => 'PGJ-2026-0123', 'date' => '2026-10-27', 'owner' => 'internal', 'mass' => true, 'steps' => ['Kaprodi', 'Kajur'], 'active' => 'Kaprodi', 'action' => 'verify'],
            ['id' => 108, 'title' => 'Surat Keterangan Mahasiswa Aktif', 'code' => 'PGJ-2026-0124', 'date' => '2026-10-27', 'owner' => 'internal', 'mass' => true, 'steps' => ['Kaprodi', 'Kajur'], 'active' => 'Kaprodi', 'action' => 'verify'],
        ];
        foreach ($inProgress as $row) {
            $items[$row['id']] = $this->buildDalamProses($row);
        }

        // Perlu Revisi: ID dan data penolakan sama dengan daftar Perlu Revisi.
        // TODO: Ganti dengan riwayat penolakan asli dari model (document_steps / verifikasi).
        $perluRevisi = [
            ['id' => 144, 'title' => 'Surat Undangan Rapat Jurusan', 'code' => 'PGJ-2026-0144', 'date' => '2026-10-30', 'owner' => 'internal', 'steps' => ['Kaprodi', 'Kajur'], 'rejected_step' => 'Kajur', 'rejected_by' => 'Kajur Teknik Informatika dan Komputer', 'rejected_at' => '2026-11-03 13:20', 'reason' => 'Tanggal rapat pada surat berbeda dengan nota dinas. Mohon sesuaikan lalu ajukan ulang.'],
            ['id' => 151, 'title' => 'Surat Permohonan Kunjungan Industri', 'code' => 'PGJ-2026-0151', 'date' => '2026-11-02', 'owner' => 'lecturer', 'steps' => ['Kaprodi', 'Kajur'], 'rejected_step' => 'Kaprodi', 'rejected_by' => 'Kaprodi Teknik Informatika', 'rejected_at' => '2026-11-04 09:05', 'reason' => 'Lampiran proposal kegiatan belum ada. Silakan lengkapi lampiran sebelum diajukan ulang.'],
            ['id' => 157, 'title' => 'Surat Rekomendasi Lomba', 'code' => 'PGJ-2026-0157', 'date' => '2026-11-05', 'owner' => 'student', 'nim' => '2507411087', 'steps' => ['Kaprodi', 'Kajur'], 'rejected_step' => 'Kajur', 'rejected_by' => 'Kajur Teknik Informatika dan Komputer', 'rejected_at' => '2026-11-06 10:40', 'reason' => 'Nomor surat pengantar tidak sesuai dengan format terbaru. Perbaiki nomor lalu ajukan ulang.'],
        ];
        foreach ($perluRevisi as $row) {
            $items[$row['id']] = $this->buildPerluRevisi($row);
        }

        // Selesai: ID, nomor resmi, penandatangan, dan tanggal selesai sama dengan daftar Selesai.
        // TODO: Ganti dengan data dokumen final dan riwayat tanda tangan dari model.
        $selesai = [
            ['id' => 201, 'title' => 'Surat Peminjaman Laboratorium', 'code' => 'PGJ-2026-0201', 'date' => '2026-10-20', 'owner' => 'internal', 'signers' => ['Kaprodi', 'Kajur'], 'official_no' => 'ST/TI/0201/2026', 'completed_at' => '2026-10-22'],
            ['id' => 202, 'title' => 'Surat Permohonan Kunjungan Industri', 'code' => 'PGJ-2026-0202', 'date' => '2026-10-22', 'owner' => 'internal', 'signers' => ['Kaprodi'], 'official_no' => 'ST/TI/0202/2026', 'completed_at' => '2026-10-23'],
            ['id' => 203, 'title' => 'Surat Permohonan Kunjungan Industri', 'code' => 'PGJ-2026-0203', 'date' => '2026-10-22', 'owner' => 'internal', 'signers' => ['Kajur'], 'official_no' => 'ST/TI/0203/2026', 'completed_at' => '2026-10-24'],
            ['id' => 204, 'title' => 'Surat Persetujuan MBKM', 'code' => 'PGJ-2026-0204', 'date' => '2026-10-21', 'owner' => 'lecturer', 'signers' => ['Kaprodi', 'Kajur'], 'official_no' => 'ST/TI/0204/2026', 'completed_at' => '2026-10-23'],
            ['id' => 205, 'title' => 'Surat Rekomendasi Lomba', 'code' => 'PGJ-2026-0205', 'date' => '2026-10-27', 'owner' => 'student', 'nim' => '2507411087', 'signers' => ['Kaprodi', 'Kajur'], 'official_no' => 'ST/TI/0205/2026', 'completed_at' => '2026-10-28'],
            ['id' => 206, 'title' => 'Surat Rekomendasi Lomba', 'code' => 'PGJ-2026-0206', 'date' => '2026-10-27', 'owner' => 'student', 'nim' => '2507411088', 'signers' => ['Kaprodi', 'Kajur'], 'official_no' => 'ST/TI/0206/2026', 'completed_at' => '2026-10-29'],
            ['id' => 207, 'title' => 'Surat Keterangan Mahasiswa Aktif', 'code' => 'PGJ-2026-0207', 'date' => '2026-10-27', 'owner' => 'internal', 'mass' => true, 'signers' => ['Kaprodi', 'Kajur'], 'official_no' => 'ST/TI/0207/2026', 'completed_at' => '2026-10-30'],
            ['id' => 208, 'title' => 'Surat Keterangan Mahasiswa Aktif', 'code' => 'PGJ-2026-0208', 'date' => '2026-10-27', 'owner' => 'internal', 'mass' => true, 'signers' => ['Kaprodi', 'Kajur'], 'official_no' => 'ST/TI/0208/2026', 'completed_at' => '2026-10-30'],
        ];
        foreach ($selesai as $row) {
            $items[$row['id']] = $this->buildSelesai($row);
        }

        // Ditarik: ID, tanggal ajuan, dan atas nama sama dengan daftar Ditarik.
        // signed: jumlah penandatangan yang sudah menandatangani sebelum pengajuan ditarik.
        // TODO: Ganti dengan riwayat penarikan asli dari model (document_steps / audit log).
        $ditarik = [
            ['id' => 301, 'title' => 'Surat Peminjaman Laboratorium', 'code' => 'PGJ-2026-0301', 'date' => '2026-10-20', 'owner' => 'internal', 'signed' => 0, 'withdrawn_at' => '2026-10-21', 'by' => 'Nadia Putri (Pemohon)', 'reason' => 'Salah berkas, tanggal peminjaman perlu diubah.'],
            ['id' => 302, 'title' => 'Surat Persetujuan MBKM', 'code' => 'PGJ-2026-0302', 'date' => '2026-10-21', 'owner' => 'lecturer', 'signed' => 1, 'withdrawn_at' => '2026-10-23', 'by' => 'Nadia Putri (Pemohon)', 'reason' => 'Dokumen diajukan ulang dengan lampiran baru.'],
            ['id' => 303, 'title' => 'Surat Rekomendasi Lomba', 'code' => 'PGJ-2026-0303', 'date' => '2026-10-27', 'owner' => 'student', 'nim' => '2507411089', 'mass' => true, 'signed' => 0, 'withdrawn_at' => '2026-10-28', 'by' => 'Nadia Putri (Pemohon)', 'reason' => 'Penerima surat berubah, perlu surat baru.'],
        ];
        foreach ($ditarik as $row) {
            $items[$row['id']] = $this->buildDitarik($row);
        }

        // Perlu Revisi, Selesai, Ditarik: data dasar saja. View-nya masih TODO.
        // TODO: Lengkapi data untuk status ini saat tampilan detailnya dibuat.
        $others = [
        ];
        foreach ($others as $status => $rows) {
            $slug = str_replace('_', '-', $status);
            foreach ($rows as [$rid, $rtitle, $rcode]) {
                $items[$rid] = [
                    'id'        => $rid,
                    'status'    => $status,
                    'title'     => $rtitle,
                    'code'      => $rcode,
                    'mass'      => false,
                    'sidebar'   => $slug,
                    'list_url'  => '/staff/pengajuan-saya/' . $slug,
                ];
            }
        }

        return $items;
    }

    private function buildDalamProses(array $row): array {
        $isVerify = ($row['action'] ?? 'sign') === 'verify';
        $activeIdx = array_search($row['active'], $row['steps'], true);

        $steps = [[
            'label' => 'Diajukan',
            'state' => 'done',
            'sub'   => 'Nadia Putri (Staff TU)',
            'chip'  => null,
            'date'  => $this->formatTanggalIndoPanjang($row['date']),
        ]];
        foreach ($row['steps'] as $i => $label) {
            $state = $i < $activeIdx ? 'done' : ($i === $activeIdx ? 'active' : 'pending');
            $steps[] = [
                'label' => $label,
                'state' => $state,
                'sub'   => $label === 'Kaprodi' ? 'Teknik Informatika' : 'Jurusan Teknik Informatika dan Komputer',
                'chip'  => $isVerify ? 'Verifikasi' : 'Tanda Tangan',
                'date'  => $state === 'done'
                    ? $this->formatTanggalIndoPanjang(date('Y-m-d', strtotime($row['date'] . ' +1 day')))
                    : null,
            ];
        }

        $owner = $this->ownerFields($row);

        // Penandatangan pertama yang sudah selesai menandatangani; kalau ada, pengajuan tidak bisa ditarik
        $signedBy = null;
        foreach ($row['steps'] as $i => $label) {
            if ($i < $activeIdx) {
                $signedBy = $signedBy ?? $label;
            }
        }

        return [
            'id'              => $row['id'],
            'status'          => 'dalam_proses',
            'title'           => $row['title'],
            'code'            => $row['code'],
            'mass'            => !empty($row['mass']),
            'submitted_label' => $this->formatTanggalIndoPanjang($row['date']),
            'file'            => [
                'name' => strtolower(preg_replace('/\s+/', '-', $row['title'])) . '-v1.2.pdf',
                'size' => '48 KB',
                'path' => 'assets/docs/sample_template.pdf',
            ],
            'template'        => $row['title'] . ' v1.2',
            'jenis'           => $owner['jenis'],
            'atas_nama'       => $owner['atas_nama'],
            'diajukan_oleh'   => 'Nadia Putri',
            'nomor_sah'       => null,
            'active'          => [
                'name'   => $row['active'],
                'action' => $isVerify ? 'verify' : 'sign',
            ],
            'steps'           => $steps,
            'final'           => ['label' => 'Selesai & Terbit', 'sub' => 'Dokumen resmi siap untuk diunduh'],
            'signed_by'       => $signedBy,
            'sidebar'         => 'dalam-proses',
            'list_url'        => '/staff/pengajuan-saya/dalam-proses',
        ];
    }

    private function buildPerluRevisi(array $row): array {
        $rejectedIdx = array_search($row['rejected_step'], $row['steps'], true);
        $owner = $this->ownerFields($row);

        $steps = [[
            'label' => 'Diajukan',
            'state' => 'done',
            'sub'   => 'Nadia Putri (Staff TU)',
            'chip'  => null,
            'date'  => $this->formatTanggalIndoPanjang($row['date']),
        ]];
        foreach ($row['steps'] as $i => $label) {
            $state = $i < $rejectedIdx ? 'done' : ($i === $rejectedIdx ? 'rejected' : 'pending');
            $steps[] = [
                'label' => $label,
                'state' => $state,
                'sub'   => $label === 'Kaprodi' ? 'Teknik Informatika' : 'Jurusan Teknik Informatika dan Komputer',
                'chip'  => null,
                'date'  => match ($state) {
                    'done'     => $this->formatTanggalIndoPanjang(date('Y-m-d', strtotime($row['date'] . ' +1 day'))),
                    'rejected' => $this->formatTanggalWaktu($row['rejected_at']),
                    default    => null,
                },
            ];
        }

        return [
            'id'              => $row['id'],
            'status'          => 'perlu_revisi',
            'title'           => $row['title'],
            'code'            => $row['code'],
            'mass'            => false,
            'submitted_label' => $this->formatTanggalIndoPanjang($row['date']),
            'file'            => [
                'name' => strtolower(preg_replace('/\s+/', '-', $row['title'])) . '-v1.2.pdf',
                'size' => '48 KB',
                'path' => 'assets/docs/sample_template.pdf',
            ],
            'template'        => $row['title'] . ' v1.2',
            'jenis'           => $owner['jenis'],
            'atas_nama'       => $owner['atas_nama'],
            'diajukan_oleh'   => 'Nadia Putri',
            'nomor_sah'       => null,
            'rejected'        => [
                'by'     => $row['rejected_by'],
                'date'   => $this->formatTanggalIndoPanjang($row['rejected_at']),
                'reason' => $row['reason'],
            ],
            'steps'           => $steps,
            'final'           => ['label' => 'Selesai & Terbit', 'sub' => 'Dokumen resmi siap untuk diunduh'],
            'sidebar'         => 'perlu-revisi',
            'list_url'        => '/staff/pengajuan-saya/perlu-revisi',
        ];
    }

    private function buildSelesai(array $row): array {
        $owner = $this->ownerFields($row);

        $steps = [[
            'label'  => 'Diajukan',
            'state'  => 'done',
            'sub'    => 'Nadia Putri (Staff TU)',
            'chip'   => null,
            'signed' => false,
            'date'   => $this->formatTanggalIndoPanjang($row['date']),
        ]];
        foreach ($row['signers'] as $label) {
            $steps[] = [
                'label'  => $label,
                'state'  => 'done',
                'sub'    => $label === 'Kaprodi' ? '[Nama Kaprodi]' : '[Nama Kajur]',
                'chip'   => null,
                'signed' => true,
                'date'   => $this->formatTanggalIndoPanjang(date('Y-m-d', strtotime($row['date'] . ' +1 day'))),
            ];
        }

        return [
            'id'              => $row['id'],
            'status'          => 'selesai',
            'title'           => $row['title'],
            'code'            => $row['code'],
            'mass'            => !empty($row['mass']),
            'submitted_label' => $this->formatTanggalIndoPanjang($row['date']),
            'file'            => [
                'name' => strtolower(preg_replace('/\s+/', '-', $row['title'])) . '-sah.pdf',
                'size' => '312 KB',
                'path' => 'assets/docs/sample_template.pdf', // TODO: ganti dengan versi final yang sudah ditandatangani
            ],
            'template'        => $row['title'] . ' v1.2',
            'jenis'           => $owner['jenis'],
            'atas_nama'       => $owner['atas_nama'],
            'diajukan_oleh'   => 'Nadia Putri',
            'nomor_sah'       => $row['official_no'],
            'steps'           => $steps,
            'final'           => [
                'label' => 'Selesai & Terbit',
                'sub'   => 'Dokumen resmi siap untuk diunduh',
                'state' => 'done',
                'date'  => $this->formatTanggalWaktu($row['completed_at'] . ' 10:35'),
            ],
            'sidebar'         => 'selesai',
            'list_url'        => '/staff/pengajuan-saya/selesai',
        ];
    }

    private function buildDitarik(array $row): array {
        $owner = $this->ownerFields($row);
        $signers = ['Kaprodi', 'Kajur'];

        $steps = [[
            'label'  => 'Diajukan',
            'state'  => 'done',
            'sub'    => 'Nadia Putri (Staff TU)',
            'chip'   => null,
            'signed' => false,
            'date'   => $this->formatTanggalIndoPanjang($row['date']),
        ]];
        foreach ($signers as $i => $label) {
            $isDone = $i < $row['signed'];
            $steps[] = [
                'label'  => $label,
                'state'  => $isDone ? 'done' : 'stopped',
                'sub'    => $label === 'Kaprodi' ? '[Nama Kaprodi]' : '[Nama Kajur]',
                'chip'   => null,
                'signed' => $isDone,
                'date'   => $isDone ? $this->formatTanggalIndoPanjang(date('Y-m-d', strtotime($row['date'] . ' +1 day'))) : null,
            ];
        }

        return [
            'id'              => $row['id'],
            'status'          => 'ditarik',
            'title'           => $row['title'],
            'code'            => $row['code'],
            'mass'            => !empty($row['mass']),
            'submitted_label' => $this->formatTanggalIndoPanjang($row['date']),
            'file'            => [
                'name' => strtolower(preg_replace('/\s+/', '-', $row['title'])) . '-v1.2.pdf',
                'size' => '48 KB',
                'path' => 'assets/docs/sample_template.pdf',
            ],
            'template'        => $row['title'] . ' v1.2',
            'jenis'           => $owner['jenis'],
            'atas_nama'       => $owner['atas_nama'],
            'diajukan_oleh'   => 'Nadia Putri',
            'nomor_sah'       => null,
            'withdrawn'       => [
                'by'     => $row['by'],
                'date'   => $this->formatTanggalIndoPanjang($row['withdrawn_at']),
                'reason' => $row['reason'],
            ],
            'steps'           => $steps,
            'final'           => ['label' => 'Selesai & Terbit', 'sub' => 'Dokumen resmi siap untuk diunduh', 'state' => 'pending', 'date' => null],
            'sidebar'         => 'ditarik',
            'list_url'        => '/staff/pengajuan-saya/ditarik',
        ];
    }

    private function ownerFields(array $row): array {
        return [
            'atas_nama' => match ($row['owner']) {
                'internal' => 'Surat Internal Jurusan',
                'lecturer' => 'Dosen: [Nama]',
                default    => 'Mahasiswa: [Nama] (' . ($row['nim'] ?? '-') . ')',
            },
            'jenis' => match ($row['owner']) {
                'internal' => 'Surat Internal',
                'lecturer' => 'Surat Dosen',
                default    => 'Surat Mahasiswa',
            },
        ];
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
