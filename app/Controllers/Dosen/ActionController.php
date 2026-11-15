<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Models\User;

class ActionController extends Controller {
    public function signature(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        // TODO: Ganti data dummy berikut dengan query dokumen yang menunggu tanda tangan dosen yang login (dikelompokkan per jenis dokumen).
        $groups = $this->dummySignatureGroups();

        $this->render('dosen.perlu-tindakan.tanda-tangan', [
            'title'       => 'Perlu Tanda Tangan',
            'breadcrumbs' => [
                ['label' => 'Perlu Tindakan', 'url' => '/dosen/perlu-tindakan/tanda-tangan'],
                ['label' => 'Tanda Tangan']
            ],
            'user'        => $user,
            'stylesheets' => ['css/pengajuan-saya.css', 'css/dosen-perlu-tindakan.css'],
            'groups'      => $groups,
            'roleOptions' => $this->roleOptions($groups),
            'defaultRole' => '',
        ], 'dosen');
    }

    // =========================================================================
    // GET /dosen/perlu-tindakan/acc
    // =========================================================================
    public function acc(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        // TODO: Ganti data dummy berikut dengan query dokumen yang menunggu ACC dosen yang login (dikelompokkan per jenis dokumen).
        $groups = $this->dummyAccGroups();

        $this->render('dosen.perlu-tindakan.acc', [
            'title'       => 'Perlu ACC',
            'breadcrumbs' => [
                ['label' => 'Perlu Tindakan', 'url' => '/dosen/perlu-tindakan/tanda-tangan'],
                ['label' => 'ACC']
            ],
            'user'        => $user,
            'stylesheets' => ['css/pengajuan-saya.css', 'css/dosen-perlu-tindakan.css'],
            'groups'      => $groups,
            'roleOptions' => $this->roleOptions($groups),
            // Filter jabatan aktif saat halaman dibuka (chip "Sebagai Kaprodi TI").
            // TODO: Ambil dari preferensi pengguna atau parameter URL saat sudah dari database.
            'defaultRole' => 'Kaprodi TI',
        ], 'dosen');
    }

    public function signatureDetail(Request $request, Response $response, string $id): void {
        $this->showDetail($response, 'tanda_tangan', $id);
    }

    public function accDetail(Request $request, Response $response, string $id): void {
        $this->showDetail($response, 'acc', $id);
    }

    public function studentDetail(Request $request, Response $response, string $id): void {
        $this->showDetail($response, 'dari_mahasiswa', $id);
    }

    /** Compatibility route for old notification and in-app links. */
    public function review(Request $request, Response $response, string $id): void {
        $mode = ((int) $id >= 201 && (int) $id <= 204) ? 'dari_mahasiswa' : (((int) $id >= 101 && (int) $id <= 106) ? 'acc' : 'tanda_tangan');
        $this->showDetail($response, $mode, $id);
    }

    private function showDetail(Response $response, string $mode, string $id): void {
        $doc = $this->findDetailDocument($mode, (int) $id);
        if ($doc === null || (int) Session::get('user_id') < 1) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');
        $roleTitle = is_array($user) ? ($user['role_title'] ?? $user['role_name'] ?? 'Dosen') : (is_object($user) ? ($user->role_title ?? $user->role_name ?? 'Dosen') : 'Dosen');
        $doc['reviewer'] = $roleTitle === 'Dosen' ? 'Dosen' : $roleTitle;
        $doc['owner_id'] = $userId; // TODO: Ganti dengan pemeriksaan kepemilikan/penugasan saat sumber dokumen memakai database.
        $doc['submitted_date'] = $doc['submitted_date'] ?? '23 Oktober 2026';
        $doc['checked_by'] = $doc['checked_by'] ?? 'Nadia Putri';
        $doc['checked_date'] = $doc['checked_date'] ?? '9 November 2026';
        $doc['check_note'] = $doc['check_note'] ?? 'Format tanggal dirapikan.';
        $doc['document_type'] = $doc['document_type'] ?? $doc['title'];
        $doc['class'] = $doc['class'] ?? ($doc['applicant_meta'] ?? '');
        $doc['timeline'] = $mode === 'dari_mahasiswa'
            ? [['label' => 'Diajukan', 'name' => $doc['applicant'], 'state' => 'done'], ['label' => 'Dosen Anda', 'name' => $doc['reviewer'], 'state' => 'active'], ['label' => 'Selesai', 'name' => 'Dokumen diteruskan ke pemohon', 'state' => 'pending']]
            : [['label' => 'Diajukan', 'name' => $doc['applicant'], 'state' => 'done'], ['label' => 'Diperiksa TU', 'name' => $doc['checked_by'], 'state' => 'done'], ['label' => $mode === 'acc' ? 'Kaprodi' : 'Kaprodi Anda', 'name' => $doc['reviewer'], 'state' => 'active'], ['label' => 'Kajur', 'name' => 'Menunggu tindakan berikutnya', 'state' => 'pending'], ['label' => 'Selesai', 'name' => 'Dokumen diteruskan ke pemohon', 'state' => 'pending']];

        $modeLabels = ['tanda_tangan' => 'Tanda Tangan', 'acc' => 'ACC', 'dari_mahasiswa' => 'Dari Mahasiswa'];
        $modePaths = ['tanda_tangan' => '/dosen/perlu-tindakan/tanda-tangan', 'acc' => '/dosen/perlu-tindakan/acc', 'dari_mahasiswa' => '/dosen/perlu-tindakan/dari-mahasiswa'];
        $modeSlugs = ['tanda_tangan' => 'tanda-tangan', 'acc' => 'acc', 'dari_mahasiswa' => 'dari-mahasiswa'];
        $this->render('dosen.perlu-tindakan.detail', [
            'title' => $doc['title'], 'user' => $user, 'mode' => $mode, 'modeLabel' => $modeLabels[$mode],
            'listUrl' => $modePaths[$mode], 'fileUrl' => '/dosen/perlu-tindakan/' . $modeSlugs[$mode] . '/' . (int) $id . '/pdf', 'document' => $doc,
            'breadcrumbs' => [['label' => 'Perlu Tindakan', 'url' => $modePaths[$mode]], ['label' => $modeLabels[$mode], 'url' => $modePaths[$mode]], ['label' => $doc['title']]],
            'stylesheets' => ['css/dosen-perlu-tindakan-detail.css'],
        ], 'dosen');
    }

    public function detailPdf(Request $request, Response $response, string $mode, string $id): void {
        $allowedModes = ['tanda-tangan' => 'tanda_tangan', 'acc' => 'acc', 'dari-mahasiswa' => 'dari_mahasiswa'];
        $normalizedMode = $allowedModes[$mode] ?? '';
        if ($normalizedMode === '' || $this->findDetailDocument($normalizedMode, (int) $id) === null || (int) Session::get('user_id') < 1) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        // PDF unggahan berada di luar public/; sajikan inline lewat route dosen yang terautentikasi.
        $files = glob(BASE_PATH . '/storage/uploads/documents/*.pdf') ?: [];
        sort($files, SORT_STRING);
        if (!$files) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }
        $filePath = $files[(((int) $id) - 1) % count($files)];
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . (string) filesize($filePath));
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }

    /** Mock-only detail data sourced from the three existing list datasets. */
    private function findDetailDocument(string $mode, int $id): ?array {
        if ($mode === 'acc') {
            foreach ($this->dummyAccGroups() as $group) foreach ($group['documents'] as $doc) if ((int) $doc['id'] === $id) return $doc + ['title' => $group['name'], 'status' => 'Menunggu Verifikasi', 'applicant_meta' => $doc['applicant_meta']];
        } elseif ($mode === 'tanda_tangan') {
            foreach ($this->dummySignatureGroups() as $group) foreach ($group['documents'] as $doc) if ((int) $doc['id'] === $id) return $doc + ['title' => $group['name'], 'status' => 'Menunggu TTD'];
        } elseif ($mode === 'dari_mahasiswa') {
            foreach ($this->dummyFromStudentCards() as $doc) if ((int) $doc['id'] === $id) return $doc + ['status' => 'Menunggu Tindakan Dosen', 'applicant_meta' => $doc['nim'] . ' · ' . $doc['class'], 'waiting_days' => (int) ceil(($doc['waiting_hours'] ?? 24) / 24)];
        }
        return null;
    }

    public function submitDetailAction(Request $request, Response $response, string $mode, string $id): void {
        $allowedModes = ['tanda-tangan' => 'tanda_tangan', 'acc' => 'acc', 'dari-mahasiswa' => 'dari_mahasiswa'];
        $normalizedMode = $allowedModes[$mode] ?? '';
        $doc = $normalizedMode !== '' ? $this->findDetailDocument($normalizedMode, (int) $id) : null;
        if ($doc === null || (int) Session::get('user_id') < 1) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }
        $action = (string) $request->input('action', '');
        $reason = trim((string) $request->input('reason', ''));
        $note = trim((string) $request->input('note', ''));
        $pin = (string) $request->input('pin', '');
        $allowedActions = match ($normalizedMode) {
            'tanda_tangan' => ['sign', 'reject'],
            'acc' => ['approve', 'reject'],
            'dari_mahasiswa' => ['sign', 'reject', 'forward'],
            default => [],
        };
        if (!in_array($action, $allowedActions, true)) {
            Flash::set('error', 'Tindakan tidak tersedia untuk mode dokumen ini.');
            $this->redirect('/dosen/perlu-tindakan/' . $mode . '/' . (int) $id);
        }
        $error = match ($action) {
            'sign', 'approve' => !preg_match('/^\d{6}$/', $pin) ? 'PIN harus terdiri dari 6 angka.' : ($pin !== '123456' ? 'PIN dummy tidak sesuai.' : ''),
            'reject' => $reason === '' ? 'Alasan penolakan wajib diisi.' : '',
            'forward' => $note === '' ? 'Catatan pengalihan wajib diisi.' : '',
            default => 'Tindakan tidak dikenal.',
        };
        if ($error !== '') {
            Flash::set('error', $error);
            $this->redirect('/dosen/perlu-tindakan/' . $mode . '/' . (int) $id);
        }
        // TODO: Dummy only. Jangan menjalankan tanda tangan, persetujuan, penolakan, atau pengalihan sungguhan.
        Flash::set('success', match ($action) { 'sign' => 'Simulasi tanda tangan berhasil.', 'approve' => 'Simulasi persetujuan berhasil.', 'reject' => 'Simulasi penolakan berhasil.', 'forward' => 'Simulasi pengalihan ke TU berhasil.' });
        $this->redirect('/dosen/perlu-tindakan/' . $mode);
    }

    /** Daftar jabatan untuk filter, diambil dari data dokumen. */
    private function roleOptions(array $groups): array {
        // TODO: Ambil daftar jabatan dari data asli saat sudah dari database.
        $roles = [];
        foreach ($groups as $group) {
            foreach ($group['documents'] as $doc) {
                $roles[$doc['role']] = $doc['role'];
            }
        }
        ksort($roles);
        return array_values($roles);
    }

    /**
     * Data dummy ACC: dokumen yang menunggu persetujuan (ACC) dosen, dikelompokkan per jenis dokumen.
     * TODO: Pindahkan ke model/query saat data sudah dari database.
     *
     * @return array<int, array{key: string, name: string, documents: array<int, array<string, mixed>>}>
     */
    private function dummyAccGroups(): array {
        $flowAwaitingKaprodi = [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Periksa', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'active'], ['label' => 'Kajur', 'state' => 'pending']];
        $flowAwaitingKajur   = [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Periksa', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'done'], ['label' => 'Kajur', 'state' => 'active']];
        $flowShortLab        = [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'active'], ['label' => 'Kajur', 'state' => 'pending']];

        return [
            [
                'key'       => 'pengantar-magang',
                'name'      => 'Surat Pengantar Magang',
                'documents' => [
                    ['id' => 101, 'code' => 'PGJ-2026-0201', 'applicant' => 'Intan Permata', 'applicant_meta' => '2507411105 · TI 5A', 'role' => 'Kaprodi TI', 'waiting_days' => 3, 'steps' => $flowAwaitingKaprodi],
                    ['id' => 102, 'code' => 'PGJ-2026-0205', 'applicant' => 'Rizki Ananda', 'applicant_meta' => '2507411108 · TI 5B', 'role' => 'Kaprodi TI', 'waiting_days' => 1, 'steps' => $flowAwaitingKaprodi],
                    ['id' => 103, 'code' => 'PGJ-2026-0209', 'applicant' => 'Dewi Lestari', 'applicant_meta' => '2507411112 · SI 3A', 'role' => 'Kaprodi TI', 'waiting_days' => 6, 'steps' => $flowAwaitingKaprodi],
                ],
            ],
            [
                'key'       => 'rekomendasi-magang',
                'name'      => 'Surat Rekomendasi Magang',
                'documents' => [
                    ['id' => 104, 'code' => 'PGJ-2026-0212', 'applicant' => 'Yusuf Maulana', 'applicant_meta' => '2507411120 · TI 5A', 'role' => 'Kaprodi TI', 'waiting_days' => 2, 'steps' => $flowAwaitingKaprodi],
                    ['id' => 105, 'code' => 'PGJ-2026-0216', 'applicant' => 'Lintang Ayu', 'applicant_meta' => '2507411150 · TI 3B', 'role' => 'Kajur TIK', 'waiting_days' => 5, 'steps' => $flowAwaitingKajur],
                ],
            ],
            [
                'key'       => 'peminjaman-lab',
                'name'      => 'Surat Peminjaman Laboratorium',
                'documents' => [
                    ['id' => 106, 'code' => 'PGJ-2026-0220', 'applicant' => 'Nadia Omara', 'applicant_meta' => 'Staff TU · Prodi TI', 'role' => 'Kaprodi TI', 'waiting_days' => 4, 'steps' => $flowShortLab],
                ],
            ],
        ];
    }

    /**
     * Data dummy: dokumen yang menunggu tanda tangan dosen, dikelompokkan per jenis dokumen.
     * TODO: Pindahkan ke model/query saat data sudah dari database.
     *
     * @return array<int, array{key: string, name: string, documents: array<int, array<string, mixed>>}>
     */
    private function dummySignatureGroups(): array {
        return [
            [
                'key'       => 'pengantar-magang',
                'name'      => 'Surat Pengantar Magang',
                'documents' => [
                    ['id' => 1, 'code' => 'PGJ-2026-0117', 'applicant' => 'Intan Permata', 'applicant_meta' => '2507411105 · TI 5A', 'role' => 'Kaprodi TI', 'waiting_days' => 3, 'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Periksa', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'active'], ['label' => 'Kajur', 'state' => 'pending']]],
                    ['id' => 2, 'code' => 'PGJ-2026-0118', 'applicant' => 'Rizki Ananda', 'applicant_meta' => '2507411108 · TI 5B', 'role' => 'Kaprodi TI', 'waiting_days' => 1, 'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Periksa', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'active'], ['label' => 'Kajur', 'state' => 'pending']]],
                    ['id' => 3, 'code' => 'PGJ-2026-0121', 'applicant' => 'Dewi Lestari', 'applicant_meta' => '2507411112 · SI 3A', 'role' => 'Kaprodi TI', 'waiting_days' => 6, 'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Periksa', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'active'], ['label' => 'Kajur', 'state' => 'pending']]],
                    ['id' => 4, 'code' => 'PGJ-2026-0124', 'applicant' => 'Yusuf Maulana', 'applicant_meta' => '2507411120 · TI 5A', 'role' => 'Kaprodi TI', 'waiting_days' => 2, 'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Periksa', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'active'], ['label' => 'Kajur', 'state' => 'pending']]],
                    ['id' => 5, 'code' => 'PGJ-2026-0126', 'applicant' => 'Salsabila Putri', 'applicant_meta' => '2507411131 · TI 3C', 'role' => 'Kajur TIK', 'waiting_days' => 4, 'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Periksa', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'done'], ['label' => 'Kajur', 'state' => 'active']]],
                ],
            ],
            [
                'key'       => 'rekomendasi-magang',
                'name'      => 'Surat Rekomendasi Magang',
                'documents' => [
                    ['id' => 6, 'code' => 'PGJ-2026-0130', 'applicant' => 'Bagas Pratama', 'applicant_meta' => '2507411140 · SI 5A', 'role' => 'Kaprodi TI', 'waiting_days' => 2, 'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Periksa', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'active'], ['label' => 'Kajur', 'state' => 'pending']]],
                    ['id' => 7, 'code' => 'PGJ-2026-0133', 'applicant' => 'Lintang Ayu', 'applicant_meta' => '2507411150 · TI 3B', 'role' => 'Kajur TIK', 'waiting_days' => 5, 'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Periksa', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'done'], ['label' => 'Kajur', 'state' => 'active']]],
                ],
            ],
            [
                'key'       => 'peminjaman-lab',
                'name'      => 'Surat Peminjaman Laboratorium',
                'documents' => [
                    ['id' => 8, 'code' => 'PGJ-2026-0140', 'applicant' => 'Nadia Omara', 'applicant_meta' => 'Staff TU · Prodi TI', 'role' => 'Kaprodi TI', 'waiting_days' => 3, 'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'active'], ['label' => 'Kajur', 'state' => 'pending']]],
                ],
            ],
        ];
    }

    public function fromStudent(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        // TODO: Ganti data dummy berikut dengan query dokumen langsung dari mahasiswa yang menunggu tindakan dosen yang login.
        $cards = $this->dummyFromStudentCards();

        $roleOptions = array_values(array_unique(array_column($cards, 'role')));
        sort($roleOptions);

        $this->render('dosen.perlu-tindakan.dari-mahasiswa', [
            'title'       => 'Dari Mahasiswa',
            'breadcrumbs' => [
                ['label' => 'Perlu Tindakan', 'url' => '/dosen/perlu-tindakan/tanda-tangan'],
                ['label' => 'Dari Mahasiswa']
            ],
            'user'        => $user,
            'stylesheets' => ['css/pengajuan-saya.css', 'css/dosen-perlu-tindakan.css', 'css/dosen-dari-mahasiswa.css'],
            'cards'       => $cards,
            'roleOptions' => $roleOptions,
            // Filter jabatan aktif saat halaman dibuka (chip "Sebagai Dosen").
            // TODO: Ambil dari preferensi pengguna atau parameter URL saat sudah dari database.
            'defaultRole' => 'Dosen',
        ], 'dosen');
    }

    /**
     * Data dummy: dokumen langsung dari mahasiswa yang menunggu tindakan dosen.
     * TODO: Pindahkan ke model/query saat data sudah dari database.
     * waiting_hours: dipakai untuk urutan dan label ("N jam" di bawah 24 jam, selain itu "N hari").
     *
     * @return array<int, array<string, mixed>>
     */
    private function dummyFromStudentCards(): array {
        return [
            [
                'id' => 201, 'title' => 'Logbook Bimbingan PKL', 'code' => 'PGJ-2026-0151',
                'applicant' => 'Aulia Rahma', 'nim' => '2507411100', 'class' => 'TI-3C',
                'route_label' => 'Langsung ke dosen', 'submitted_label' => '6 November 2026',
                'waiting_hours' => 5, 'role' => 'Dosen',
                'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Dosen', 'state' => 'active'], ['label' => 'Selesai', 'state' => 'pending']],
            ],
            [
                'id' => 202, 'title' => 'Surat Permohonan Bimbingan Skripsi', 'code' => 'PGJ-2026-0158',
                'applicant' => 'Dewi Lestari', 'nim' => '2507411112', 'class' => 'SI-3A',
                'route_label' => 'Langsung ke dosen', 'submitted_label' => '5 November 2026',
                'waiting_hours' => 52, 'role' => 'Dosen',
                'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Kaprodi', 'state' => 'done'], ['label' => 'Dosen', 'state' => 'active'], ['label' => 'Selesai', 'state' => 'pending']],
            ],
            [
                'id' => 203, 'title' => 'Surat Keterangan Pembimbing Tugas Akhir', 'code' => 'PGJ-2026-0163',
                'applicant' => 'Rizki Ananda', 'nim' => '2507411108', 'class' => 'TI-5B',
                'route_label' => 'Dari mahasiswa bimbingan', 'submitted_label' => '7 November 2026',
                'waiting_hours' => 30, 'role' => 'Kaprodi TI',
                'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Dosen', 'state' => 'active'], ['label' => 'Selesai', 'state' => 'pending']],
            ],
            [
                'id' => 204, 'title' => 'Permohonan Penggantian Dosen Pembimbing', 'code' => 'PGJ-2026-0170',
                'applicant' => 'Intan Permata', 'nim' => '2507411105', 'class' => 'TI-5A',
                'route_label' => 'Langsung ke dosen', 'submitted_label' => '8 November 2026',
                'waiting_hours' => 3, 'role' => 'Dosen',
                'steps' => [['label' => 'Diajukan', 'state' => 'done'], ['label' => 'Dosen', 'state' => 'active'], ['label' => 'Selesai', 'state' => 'pending']],
            ],
        ];
    }
}
