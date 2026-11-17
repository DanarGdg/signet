<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\AcademicUnit;
use App\Models\User;
use App\Models\Position;
use App\Models\LecturerAffiliation;
use App\Models\Document;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Helpers\AuditLog;
use App\Helpers\Validator;

class AdminController extends Controller {

    protected AcademicUnit $unitModel;
    protected User $userModel;
    protected Position $positionModel;
    protected LecturerAffiliation $affiliationModel;

    public function __construct() {
        $this->unitModel = new AcademicUnit();
        $this->userModel = new User();
        $this->positionModel = new Position();
        $this->affiliationModel = new LecturerAffiliation();
    }

    /**
     * Redirect default /admin ke /admin/beranda
     */
    public function index(Request $request, Response $response): void {
        $this->redirect('/admin/beranda');
    }

    /**
     * FRAME 1: Master Admin — Beranda (Figma #395:2)
     */
    public function beranda(Request $request, Response $response): void {
        // Statistik Ringkasan
        $jurusans = $this->unitModel->getAllJurusanWithProdiCount();
        $jurusanCount = count($jurusans);
        
        $allProdis = $this->unitModel->getAllProdis();
        $prodiCount = count($allProdis);

        $allUsers = $this->userModel->getAllUsersWithProfiles();
        $userTotalCount = count($allUsers);
        $userActiveCount = 0;
        $userInactiveCount = 0;
        foreach ($allUsers as $u) {
            if ((int)$u['is_active'] === 1) {
                $userActiveCount++;
            } else {
                $userInactiveCount++;
            }
        }

        // Peringatan yang perlu ditindaklanjuti
        $allPositions = $this->positionModel->getAllWithDetails();
        $kosongCount = 0;
        $pltExpiringCount = 0;
        $today = date('Y-m-d');
        $expiringLimit = date('Y-m-d', strtotime('+14 days'));

        foreach ($allPositions as $pos) {
            if ($pos['status'] === 'kosong') {
                $kosongCount++;
            } elseif ($pos['status'] === 'plt' && !empty($pos['end_date'])) {
                if ($pos['end_date'] >= $today && $pos['end_date'] <= $expiringLimit) {
                    $pltExpiringCount++;
                }
            }
        }

        // Dokumen bulan ini (data asli dari tabel documents)
        $docModel = new Document();
        $allDocs = $docModel->all();
        $docMonthCount = 0;
        $currentMonth = date('Y-m');
        foreach ($allDocs as $doc) {
            if (str_starts_with((string) ($doc['created_at'] ?? ''), $currentMonth)) {
                $docMonthCount++;
            }
        }

        // Aktivitas terbaru lintas jurusan (read-only, data asli)
        $recentLogs = AuditLog::getLogs(null, null, null, null, null, null);

        $this->render('admin.beranda', [
            'title'             => 'Beranda',
            'jurusanCount'      => $jurusanCount,
            'prodiCount'        => $prodiCount,
            'userTotalCount'    => $userTotalCount,
            'userActiveCount'   => $userActiveCount,
            'userInactiveCount' => $userInactiveCount,
            'docMonthCount'     => $docMonthCount,
            'kosongCount'       => $kosongCount,
            'pltExpiringCount'  => $pltExpiringCount,
            'recentLogs'        => array_slice($recentLogs, 0, 5),
            'stylesheets'       => ['css/admin-beranda.css'],
            'scripts'           => ['js/admin-beranda.js'],
        ], 'admin');
    }

    /**
     * FRAME 2: Master Admin — Jurusan dan Prodi (Figma #395:111)
     */
    public function jurusanProdi(Request $request, Response $response): void {
        $search = $request->input('search');
        $status = $request->input('status');

        $jurusans = $this->unitModel->getAllJurusanWithProdiCount();
        $allProdis = $this->unitModel->getAllProdis();

        // Client/server filter
        if (!empty($search)) {
            $jurusans = array_filter($jurusans, function($j) use ($search) {
                return stripos($j['name'], $search) !== false || stripos($j['code'], $search) !== false;
            });
        }
        if ($status !== null && $status !== '' && $status !== 'semua') {
            $isActive = ($status === 'aktif' || $status === '1') ? 1 : 0;
            $jurusans = array_filter($jurusans, function($j) use ($isActive) {
                return (int)$j['is_active'] === $isActive;
            });
        }

        // Ambil daftar staf untuk pemilihan admin prodi di modal
        $staffUsers = $this->userModel->getAllUsersWithProfiles('admin_prodi');
        $pagination = $this->paginate(array_values($jurusans), (int) $request->input('page', 1), 10);

        $this->render('admin.jurusan-prodi', [
            'title'        => 'Jurusan dan Prodi',
            'jurusans'     => $pagination['items'],
            'pagination'   => $pagination,
            'jurusanCount' => $pagination['total'],
            'prodiCount'   => count($allProdis),
            'allJurusans'  => $this->unitModel->getAllJurusanWithProdiCount(),
            'staffUsers'   => $staffUsers,
            'search'       => $search,
            'status'       => $status,
            'stylesheets'  => ['css/admin-jurusan.css'],
            'scripts'      => ['js/admin-jurusan.js'],
        ], 'admin');
    }

    /**
     * FRAME 6: Master Admin — Program studi (Figma #395:880)
     */
    public function programStudi(Request $request, Response $response): void {
        $jurusanId = (int) $request->input('jurusan_id', 1); // Default JTIK
        $jurusan = $this->unitModel->find($jurusanId);
        if (!$jurusan || $jurusan['type'] !== 'jurusan') {
            $jurusanId = 1;
            $jurusan = $this->unitModel->find(1);
        }

        $prodis = $this->unitModel->getProdisByJurusan($jurusanId);
        $allJurusans = $this->unitModel->getAllJurusanWithProdiCount();
        $allProdis = $this->unitModel->getAllProdis();
        $staffUsers = $this->userModel->getAllUsersWithProfiles('admin_prodi');
        $pagination = $this->paginate($prodis, (int) $request->input('page', 1), 10);

        $this->render('admin.program-studi', [
            'title'        => 'Jurusan dan Prodi',
            'activeJurusan'=> $jurusan,
            'prodis'       => $pagination['items'],
            'pagination'   => $pagination,
            'allJurusans'  => $allJurusans,
            'jurusanCount' => count($allJurusans),
            'prodiCount'   => count($allProdis),
            'staffUsers'   => $staffUsers,
            'stylesheets'  => ['css/admin-prodi.css'],
            'scripts'      => ['js/admin-prodi.js'],
        ], 'admin');
    }

    /**
     * FRAME 3: Master Admin — Pengguna (Figma #395:220)
     */
    public function pengguna(Request $request, Response $response): void {
        $category = (string) $request->input('kategori', 'semua');
        $unitId = (int) $request->input('jurusan_id', 0);
        $status = (string) $request->input('status', 'semua');
        $search = (string) $request->input('search', '');

        $users = $this->userModel->getAllUsersWithProfiles($category, $unitId, $status, $search);
        $jurusans = $this->unitModel->getAllJurusanWithProdiCount();
        $allUnits = $this->unitModel->getActiveUnits();

        // Hitung total ringkasan dan jumlah per kategori (data asli)
        $totalAll = 0;
        $totalAktif = 0;
        $totalNonaktif = 0;
        $allRawUsers = $this->userModel->getAllUsersWithProfiles();
        foreach ($allRawUsers as $u) {
            $totalAll++;
            if ((int)$u['is_active'] === 1) {
                $totalAktif++;
            } else {
                $totalNonaktif++;
            }
        }

        $categoryCounts = [
            'semua'         => count($allRawUsers),
            'mahasiswa'     => count($this->userModel->getAllUsersWithProfiles('mahasiswa')),
            'dosen'         => count($this->userModel->getAllUsersWithProfiles('dosen')),
            'admin_prodi'   => count($this->userModel->getAllUsersWithProfiles('admin_prodi')),
            'admin_jurusan' => count($this->userModel->getAllUsersWithProfiles('admin_jurusan')),
            'admin_keuangan'=> count($this->userModel->getAllUsersWithProfiles('admin_keuangan')),
            'master_admin'  => count($this->userModel->getAllUsersWithProfiles('master_admin')),
        ];
        $pagination = $this->paginate($users, (int) $request->input('page', 1), 10);

        $this->render('admin.pengguna', [
            'title'         => 'Pengguna',
            'users'         => $pagination['items'],
            'pagination'    => $pagination,
            'jurusans'      => $jurusans,
            'allUnits'      => $allUnits,
            'lecturers'     => $this->userModel->getAllUsersWithProfiles('dosen'),
            'staffOptions'  => array_merge(
                $this->userModel->getAllUsersWithProfiles('admin_prodi'),
                $this->userModel->getAllUsersWithProfiles('admin_jurusan'),
                $this->userModel->getAllUsersWithProfiles('admin_keuangan'),
                $this->userModel->getAllUsersWithProfiles('master_admin')
            ),
            'currentKategori'=> $category,
            'currentUnitId' => $unitId,
            'currentStatus' => $status,
            'currentSearch' => $search,
            'categoryCounts'=> $categoryCounts,
            'totalAll'      => $totalAll,
            'totalAktif'    => $totalAktif,
            'totalNonaktif' => $totalNonaktif,
            'stylesheets'   => ['css/admin-pengguna.css'],
            'scripts'       => ['js/admin-pengguna.js'],
        ], 'admin');
    }

    /**
     * FRAME 4: Master Admin — Jabatan (Figma #395:329)
     */
    public function jabatan(Request $request, Response $response): void {
        $unitId = (int) $request->input('jurusan_id', 0);
        $jabatanName = (string) $request->input('jabatan', '');
        $status = (string) $request->input('status', '');

        $positions = $this->positionModel->getAllWithDetails($unitId, $status, $jabatanName);
        $jurusans = $this->unitModel->getAllJurusanWithProdiCount();
        $allUnits = $this->unitModel->getActiveUnits();
        
        // Ambil daftar dosen untuk dropdown pemegang jabatan
        $lecturers = $this->userModel->getAllUsersWithProfiles('dosen');
        $pagination = $this->paginate($positions, (int) $request->input('page', 1), 10);

        // Hitung peringatan penugasan
        $kosongCount = 0;
        $pltCount = 0;
        $today = date('Y-m-d');
        $limitDate = date('Y-m-d', strtotime('+14 days'));
        foreach ($positions as $p) {
            if ($p['status'] === 'kosong') {
                $kosongCount++;
            } elseif ($p['status'] === 'plt' && !empty($p['end_date']) && $p['end_date'] <= $limitDate) {
                $pltCount++;
            }
        }

        $this->render('admin.jabatan', [
            'title'          => 'Jabatan',
            'positions'      => $pagination['items'],
            'pagination'     => $pagination,
            'jurusans'       => $jurusans,
            'allUnits'       => $allUnits,
            'lecturers'      => $lecturers,
            'currentUnitId'  => $unitId,
            'currentJabatan' => $jabatanName,
            'currentStatus'  => $status,
            'kosongCount'    => $kosongCount,
            'pltCount'       => $pltCount,
            'totalPositions' => $pagination['total'],
            'stylesheets'    => ['css/admin-jabatan.css'],
            'scripts'        => ['js/admin-jabatan.js'],
        ], 'admin');
    }

    /**
     * FRAME 5: Master Admin — Log Audit (Figma #395:438)
     */
    public function logAudit(Request $request, Response $response): void {
        $search = $request->input('search');
        $unitId = (int) $request->input('jurusan_id', 0);
        $role = $request->input('peran');
        $action = $request->input('aktivitas');
        $periode = $request->input('periode');

        $startDate = null;
        $endDate = null;
        switch ($periode) {
            case 'hari_ini':
                $startDate = date('Y-m-d');
                $endDate = date('Y-m-d');
                break;
            case '7_hari':
                $startDate = date('Y-m-d', strtotime('-6 days'));
                $endDate = date('Y-m-d');
                break;
            case '30_hari':
                $startDate = date('Y-m-d', strtotime('-29 days'));
                $endDate = date('Y-m-d');
                break;
            case 'bulan_ini':
                $startDate = date('Y-m-01');
                $endDate = date('Y-m-t');
                break;
            default:
                $periode = 'semua';
                break;
        }

        $logs = AuditLog::getLogs($search, $unitId, $role, $action, $startDate, $endDate);
        $jurusans = $this->unitModel->getAllJurusanWithProdiCount();
        $actionOptions = AuditLog::getActions();
        $pagination = $this->paginate($logs, (int) $request->input('page', 1), 15);

        $this->render('admin.log-audit', [
            'title'         => 'Log Audit',
            'logs'          => $pagination['items'],
            'pagination'    => $pagination,
            'jurusans'      => $jurusans,
            'actionOptions' => $actionOptions,
            'search'        => $search,
            'unitId'        => $unitId,
            'role'          => $role,
            'action'        => $action,
            'periode'       => $periode,
            'totalLogs'     => $pagination['total'],
            'stylesheets'   => ['css/admin-audit.css'],
            'scripts'       => ['js/admin-audit.js'],
        ], 'admin');
    }

    // =========================================================================
    // POST ACTION HANDLERS
    // =========================================================================

    public function storeJurusan(Request $request, Response $response): void {
        $name = trim((string)$request->input('name', ''));
        $code = strtoupper(trim((string)$request->input('code', '')));
        $format = trim((string)$request->input('letter_format', ''));

        if (empty($name) || empty($code)) {
            Flash::set('danger', 'Nama jurusan dan kode unit wajib diisi.');
            $this->redirect('/admin/jurusan-prodi');
            return;
        }

        $this->unitModel->createJurusan([
            'name'          => $name,
            'code'          => $code,
            'letter_format' => $format,
            'is_active'     => 1,
        ]);

        AuditLog::log('master_admin.jurusan_create', "Menambahkan jurusan baru: $name ($code)");
        Flash::set('success', "Jurusan $name berhasil ditambahkan.");
        $this->redirect('/admin/jurusan-prodi');
    }

    public function updateJurusan(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $name = trim((string)$request->input('name', ''));
        $code = strtoupper(trim((string)$request->input('code', '')));
        $format = trim((string)$request->input('letter_format', ''));

        if ($id <= 0 || empty($name) || empty($code)) {
            Flash::set('danger', 'Data jurusan tidak valid.');
            $this->redirect('/admin/jurusan-prodi');
            return;
        }

        $this->unitModel->updateJurusan($id, [
            'name'          => $name,
            'code'          => $code,
            'letter_format' => $format,
        ]);

        AuditLog::log('master_admin.jurusan_update', "Memperbarui data jurusan: $name ($code)");
        Flash::set('success', "Data jurusan $name berhasil diperbarui.");
        $this->redirect('/admin/jurusan-prodi');
    }

    public function storeProdi(Request $request, Response $response): void {
        $name = trim((string)$request->input('name', ''));
        $code = trim((string)$request->input('code', ''));
        $parentId = (int) $request->input('parent_id', 0);
        $degree = (string) $request->input('degree_level', 'D4');
        $adminUserId = $request->input('admin_user_id') ? (int)$request->input('admin_user_id') : null;

        if (empty($name) || empty($code) || $parentId <= 0) {
            Flash::set('danger', 'Nama prodi, kode unit, dan jurusan induk wajib dipilih.');
            $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
            return;
        }

        $this->unitModel->createProdi([
            'name'          => $name,
            'code'          => $code,
            'parent_id'     => $parentId,
            'degree_level'  => $degree,
            'admin_user_id' => $adminUserId,
        ]);

        AuditLog::log('master_admin.prodi_create', "Menambahkan prodi baru: $name ($code)");
        Flash::set('success', "Program studi $name berhasil ditambahkan.");
        $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
    }

    public function updateProdi(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $name = trim((string)$request->input('name', ''));
        $code = trim((string)$request->input('code', ''));
        $parentId = (int) $request->input('parent_id', 0);
        $degree = (string) $request->input('degree_level', 'D4');
        $adminUserId = $request->input('admin_user_id') ? (int)$request->input('admin_user_id') : null;

        if ($id <= 0 || empty($name) || empty($code)) {
            Flash::set('danger', 'Data program studi tidak valid.');
            $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
            return;
        }

        $this->unitModel->updateProdi($id, [
            'name'          => $name,
            'code'          => $code,
            'parent_id'     => $parentId,
            'degree_level'  => $degree,
            'admin_user_id' => $adminUserId,
        ]);

        AuditLog::log('master_admin.prodi_update', "Memperbarui prodi: $name ($code)");
        Flash::set('success', "Program studi $name berhasil diperbarui.");
        $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
    }

    public function deleteProdi(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $parentId = (int) $request->input('parent_id', 1);

        if ($id > 0) {
            $prodi = $this->unitModel->find($id);
            if (!$prodi || $prodi['type'] !== 'prodi') {
                Flash::set('danger', 'Program studi tidak ditemukan.');
                $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
                return;
            }

            // Nonaktifkan (soft delete) agar relasi dokumen/pegawai tidak rusak.
            $this->unitModel->update($id, ['is_active' => 0]);
            AuditLog::log('master_admin.prodi_delete', 'Menonaktifkan prodi: ' . ($prodi['name'] ?? "ID $id"));
            Flash::set('success', 'Program studi ' . $prodi['name'] . ' berhasil dinonaktifkan.');
        }

        $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
    }

    public function storePengguna(Request $request, Response $response): void {
        $data = $request->getBody();
        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $role = (string) ($data['role'] ?? '');
        $nimNip = trim((string) ($data['nim_nip'] ?? ''));

        $allowedRoles = ['mahasiswa', 'staff_tu', 'dosen', 'verifikator', 'penandatangan', 'master_admin'];
        if ($name === '' || $email === '' || !in_array($role, $allowedRoles, true)) {
            Flash::set('danger', 'Nama, email, dan peran akun wajib diisi dengan benar.');
            $this->redirect('/admin/pengguna');
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flash::set('danger', 'Format email tidak valid.');
            $this->redirect('/admin/pengguna');
            return;
        }
        if ($nimNip === '') {
            Flash::set('danger', 'NIM/NIP wajib diisi.');
            $this->redirect('/admin/pengguna');
            return;
        }
        if ($this->userModel->findByEmail($email) !== null) {
            Flash::set('danger', 'Email sudah digunakan oleh akun lain.');
            $this->redirect('/admin/pengguna');
            return;
        }

        $data['name'] = $name;
        $data['email'] = $email;
        $data['role'] = $role;
        $data['nim_nip'] = $nimNip;

        $this->userModel->createUserWithProfile($data);
        AuditLog::log('master_admin.user_create', "Membuat akun pengguna: $name ($email)");
        Flash::set('success', "Akun $name berhasil dibuat.");
        $this->redirect('/admin/pengguna');
    }

    public function updatePengguna(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $name = trim((string)$request->input('name', ''));
        $email = trim((string)$request->input('email', ''));

        if ($id <= 0 || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flash::set('danger', 'Data pengguna tidak valid.');
            $this->redirect('/admin/pengguna');
            return;
        }

        $existing = $this->userModel->findByEmail($email);
        if ($existing !== null && (int) $existing['id'] !== $id) {
            Flash::set('danger', 'Email sudah digunakan oleh akun lain.');
            $this->redirect('/admin/pengguna');
            return;
        }

        $phone = trim((string) $request->input('phone', ''));
        $this->userModel->updateUserWithProfile($id, [
            'email' => $email,
            'name'  => $name,
            'phone' => $phone !== '' ? $phone : null,
        ]);
        AuditLog::log('master_admin.user_update', "Memperbarui data akun pengguna ID $id: $name");
        Flash::set('success', "Akun $name berhasil diperbarui.");
        $this->redirect('/admin/pengguna');
    }

    public function toggleStatusPengguna(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $user = $this->userModel->find($id);

        if ($id > 0 && $id === (int) Session::get('user_id')) {
            Flash::set('danger', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        } elseif ($user) {
            $newStatus = ((int)$user['is_active'] === 1) ? 0 : 1;
            $this->userModel->update($id, ['is_active' => $newStatus]);

            $statusText = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
            AuditLog::log('master_admin.user_toggle', "Status akun {$user['name']} ($id) diubah menjadi $statusText");
            Flash::set('success', "Akun {$user['name']} berhasil $statusText.");
        }

        $this->redirect('/admin/pengguna');
    }

    public function deletePengguna(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $user = $id > 0 ? $this->userModel->find($id) : null;

        if (!$user) {
            Flash::set('danger', 'Akun pengguna tidak ditemukan.');
            $this->redirect('/admin/pengguna');
            return;
        }

        if ($id === (int) Session::get('user_id')) {
            Flash::set('danger', 'Anda tidak dapat menghapus akun Anda sendiri.');
            $this->redirect('/admin/pengguna');
            return;
        }

        if ($this->userModel->hasActivity($id)) {
            Flash::set('danger', 'Akun ' . $user['name'] . ' memiliki riwayat dokumen/aktivitas sehingga tidak dapat dihapus. Nonaktifkan akun ini sebagai gantinya.');
            $this->redirect('/admin/pengguna');
            return;
        }

        $this->userModel->delete($id);
        AuditLog::log('master_admin.user_delete', "Menghapus akun pengguna: {$user['name']} ($id)");
        Flash::set('success', "Akun {$user['name']} berhasil dihapus.");
        $this->redirect('/admin/pengguna');
    }

    public function savePemetaan(Request $request, Response $response): void {
        $prodiId = (int) $request->input('prodi_id', 0);
        $adminUserId = $request->input('admin_user_id') ? (int)$request->input('admin_user_id') : null;

        if ($prodiId > 0) {
            $this->unitModel->update($prodiId, ['admin_user_id' => $adminUserId]);
            AuditLog::log('master_admin.map_admin_prodi', "Memperbarui pemetaan admin prodi ID $prodiId ke User ID $adminUserId");
            Flash::set('success', 'Pemetaan admin prodi berhasil disimpan.');
        }

        // Cek jika ada input afiliasi dosen
        $lecturerId = (int) $request->input('lecturer_id', 0);
        $affiliations = (array) $request->input('affiliation_unit_ids', []);
        $primaryUnitId = (int) $request->input('primary_unit_id', 0);
        if ($lecturerId > 0 && !empty($affiliations)) {
            $this->affiliationModel->syncAffiliations($lecturerId, $affiliations, $primaryUnitId ?: null);
            AuditLog::log('master_admin.map_lecturer_affiliations', "Memperbarui afiliasi multi-unit dosen ID $lecturerId");
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $redirectTo = '/admin/pengguna';
        if ($referer !== '') {
            $path = (string) parse_url($referer, PHP_URL_PATH);
            $query = parse_url($referer, PHP_URL_QUERY);
            $adminPos = strpos($path, '/admin/');
            if ($adminPos !== false) {
                $redirectTo = substr($path, $adminPos) . ($query ? '?' . $query : '');
            }
        }
        $this->redirect($redirectTo);
    }

    /**
     * Impor akun via CSV: hanya memvalidasi dan mencatat batch (tidak membuat akun massal).
     */
    public function importPengguna(Request $request, Response $response): void {
        $file = $_FILES['import_file'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Flash::set('danger', 'Pilih berkas CSV yang akan divalidasi.');
            $this->redirect('/admin/pengguna');
            return;
        }

        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            Flash::set('danger', 'Berkas harus berformat .csv.');
            $this->redirect('/admin/pengguna');
            return;
        }

        $raw = (string) file_get_contents($file['tmp_name']);
        $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];
        $total = 0;
        $valid = 0;
        $invalid = 0;

        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }
            $cols = str_getcsv($line);
            if ($index === 0 && isset($cols[0]) && stripos((string) $cols[0], 'email') !== false) {
                continue; // header
            }
            $total++;
            $email = trim((string) ($cols[0] ?? ''));
            $name = trim((string) ($cols[1] ?? ''));
            $role = trim((string) ($cols[2] ?? ''));
            $allowed = ['mahasiswa', 'staff_tu', 'dosen', 'verifikator', 'penandatangan', 'master_admin'];
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || !in_array($role, $allowed, true)) {
                $invalid++;
                continue;
            }
            $valid++;
        }

        $status = $invalid > 0 ? 'rejected' : 'validated';
        $notes = $invalid > 0
            ? $invalid . ' baris tidak valid dan perlu diperbaiki sebelum impor.'
            : 'Seluruh baris valid dan siap diimpor.';

        $stmt = \Core\Database::getInstance()->getConnection()->prepare("
            INSERT INTO admin_import_batches (file_name, total_rows, valid_rows, invalid_rows, status, notes, created_by)
            VALUES (:file_name, :total, :valid, :invalid, :status, :notes, :created_by)
        ");
        $stmt->execute([
            'file_name'  => (string) $file['name'],
            'total'      => $total,
            'valid'      => $valid,
            'invalid'    => $invalid,
            'status'     => $status,
            'notes'      => $notes,
            'created_by' => (int) Session::get('user_id'),
        ]);

        AuditLog::log('master_admin.user_import_validate', 'Validasi impor ' . $file['name'] . ": $valid valid, $invalid tidak valid.");
        Flash::set($invalid > 0 ? 'warning' : 'success', "Validasi selesai: $valid baris valid, $invalid baris tidak valid dari $total baris.");
        $this->redirect('/admin/pengguna');
    }

    /**
     * JSON ringkasan dampak dokumen sebelum pemegang jabatan diubah.
     */
    public function jabatanImpact(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $position = $id > 0 ? $this->positionModel->findWithDetails($id) : null;

        if (!$position) {
            $this->json(['status' => 'error', 'message' => 'Jabatan tidak ditemukan.'], 404);
            return;
        }

        $docs = $this->positionModel->getImpactedDocuments($id);
        $historyStmt = \Core\Database::getInstance()->getConnection()->prepare("
            SELECT ph.*, lp.name AS previous_name, ln.name AS new_name
            FROM position_history ph
            LEFT JOIN lecturers lp ON ph.previous_lecturer_id = lp.id
            LEFT JOIN lecturers ln ON ph.new_lecturer_id = ln.id
            WHERE ph.position_id = :pid
            ORDER BY ph.created_at DESC
            LIMIT 5
        ");
        $historyStmt->execute(['pid' => $id]);
        $history = $historyStmt->fetchAll() ?: [];

        $this->json([
            'status' => 'success',
            'position' => [
                'id'        => (int) $position['id'],
                'name'      => $position['name'],
                'unit_name' => $position['unit_name'],
                'lecturer'  => $position['lecturer_name'] ?? null,
                'status'    => $position['status'],
            ],
            'impact' => [
                'count' => count($docs),
                'documents' => array_map(static function (array $d): array {
                    return [
                        'code'  => $d['submission_code'] ?? '-',
                        'title' => $d['title'] ?? '-',
                        'student' => $d['student_name'] ?? '-',
                        'status'  => $d['status'] ?? '-',
                    ];
                }, $docs),
            ],
            'history' => array_map(static function (array $h): array {
                return [
                    'date'    => $h['created_at'] ?? '',
                    'previous'=> $h['previous_name'] ?? '-',
                    'new'     => $h['new_name'] ?? '-',
                    'status'  => $h['status'] ?? '-',
                    'affected'=> (int) ($h['affected_documents_count'] ?? 0),
                    'notes'   => $h['notes'] ?? '',
                ];
            }, $history),
        ]);
    }

    public function storeJabatan(Request $request, Response $response): void {
        $name = trim((string)$request->input('name', ''));
        $unitId = (int) $request->input('academic_unit_id', 0);
        $lecturerId = $request->input('lecturer_id') ? (int)$request->input('lecturer_id') : null;
        $status = (string) $request->input('status', 'definitif');
        $startDate = $request->input('start_date') ?: null;
        $endDate = $request->input('end_date') ?: null;

        if (empty($name) || $unitId <= 0) {
            Flash::set('danger', 'Nama jabatan dan unit akademik wajib diisi.');
            $this->redirect('/admin/jabatan');
            return;
        }

        $this->positionModel->create([
            'name'             => $name,
            'academic_unit_id' => $unitId,
            'lecturer_id'      => $lecturerId,
            'status'           => $status,
            'start_date'       => $startDate,
            'end_date'         => $endDate,
        ]);

        AuditLog::log('master_admin.position_create', "Menetapkan jabatan baru: $name pada unit ID $unitId");
        Flash::set('success', "Jabatan $name berhasil ditetapkan.");
        $this->redirect('/admin/jabatan');
    }

    public function updateJabatan(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $name = trim((string)$request->input('name', ''));
        $unitId = (int) $request->input('academic_unit_id', 0);
        $lecturerId = $request->input('lecturer_id') ? (int)$request->input('lecturer_id') : null;
        $status = (string) $request->input('status', 'definitif');
        $startDate = $request->input('start_date') ?: null;
        $endDate = $request->input('end_date') ?: null;
        $notes = (string) $request->input('notes', 'Perubahan pemegang jabatan oleh Master Admin.');

        if ($id <= 0) {
            Flash::set('danger', 'Data jabatan tidak valid.');
            $this->redirect('/admin/jabatan');
            return;
        }

        $userId = (int) Session::get('user_id');
        $this->positionModel->updateWithHistory($id, [
            'name'             => $name,
            'academic_unit_id' => $unitId,
            'lecturer_id'      => $lecturerId,
            'status'           => $status,
            'start_date'       => $startDate,
            'end_date'         => $endDate,
            'notes'            => $notes,
        ], $userId);

        AuditLog::log('master_admin.position_update', "Memperbarui pemegang jabatan ID $id menjadi status $status");
        Flash::set('success', 'Penugasan jabatan berhasil diperbarui. Ringkasan dampak dokumen telah dicatat.');
        $this->redirect('/admin/jabatan');
    }

    /**
     * Potong data untuk pagination server-side sederhana.
     *
     * @return array{items: array, page: int, pages: int, total: int, per_page: int}
     */
    private function paginate(array $rows, int $page, int $perPage = 10): array {
        $total = count($rows);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));

        return [
            'items'    => array_slice($rows, ($page - 1) * $perPage, $perPage),
            'page'     => $page,
            'pages'    => $pages,
            'total'    => $total,
            'per_page' => $perPage,
        ];
    }
}
