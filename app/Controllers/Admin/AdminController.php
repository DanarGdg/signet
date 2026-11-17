<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\AcademicUnit;
use App\Models\User;
use App\Models\UserProfileValidationException;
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
        $staffUsers = $this->userModel->getAdminProdiOptions();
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
        $staffUsers = $this->userModel->getAdminProdiOptions();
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
     * The generic URL remains a compatibility redirect, not a rendered user page.
     */
    public function pengguna(Request $request, Response $response): void {
        $this->redirect('/admin/pengguna/mahasiswa');
    }

    /**
     * Browse students by Jurusan, then Prodi, before showing the student table.
     */
    public function penggunaMahasiswa(Request $request, Response $response, string $jurusanId = '', string $prodiId = ''): void {
        if (($jurusanId !== '' && (!ctype_digit($jurusanId) || (int) $jurusanId <= 0))
            || ($prodiId !== '' && (!ctype_digit($prodiId) || (int) $prodiId <= 0))
            || ($prodiId !== '' && $jurusanId === '')) {
            $response->setStatusCode(404);
            $this->render('errors.404', ['title' => 'Mahasiswa tidak ditemukan'], 'none');
            return;
        }

        $jurusanId = (int) $jurusanId;
        $prodiId = (int) $prodiId;
        $jurusans = $this->unitModel->getAllJurusanWithStudentCount();
        $selectedJurusan = $jurusanId > 0 ? $this->unitModel->find($jurusanId) : null;
        $selectedProdi = $prodiId > 0 ? $this->unitModel->find($prodiId) : null;

        if (($jurusanId > 0 && (!$selectedJurusan || $selectedJurusan['type'] !== 'jurusan' || (int) $selectedJurusan['is_active'] !== 1))
            || ($prodiId > 0 && (!$selectedProdi || $selectedProdi['type'] !== 'prodi' || (int) $selectedProdi['parent_id'] !== $jurusanId || (int) $selectedProdi['is_active'] !== 1))) {
            $response->setStatusCode(404);
            $this->render('errors.404', ['title' => 'Mahasiswa tidak ditemukan'], 'none');
            return;
        }

        $status = (string) $request->input('status', 'semua');
        if (!in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            $status = 'semua';
        }
        $semester = filter_var($request->input('semester', ''), FILTER_VALIDATE_INT);
        $semester = $semester !== false && $semester >= 1 && $semester <= 14 ? $semester : null;
        $search = trim((string) $request->input('search', ''));
        $className = substr(trim((string) $request->input('class_name', '')), 0, 20);

        $students = $jurusanId > 0
            ? $this->userModel->getMahasiswaList($jurusanId, $prodiId > 0 ? $prodiId : null, $status, $search, $semester, $className ?: null)
            : [];
        $aktifCount = 0;
        $nonaktifCount = 0;
        foreach ($students as $student) {
            if ((int) $student['is_active'] === 1) {
                $aktifCount++;
            } else {
                $nonaktifCount++;
            }
        }

        $totalMahasiswaJurusan = 0;
        foreach ($jurusans as $jurusan) {
            if ((int) $jurusan['id'] === $jurusanId) {
                $totalMahasiswaJurusan = (int) ($jurusan['student_count'] ?? 0);
                break;
            }
        }

        $pagination = $this->paginate($students, (int) $request->input('page', 1), 15);
        $formState = $this->consumePenggunaFormState();
        $returnTo = $this->penggunaReturnTo($request->getPath() . '?' . http_build_query($request->query()));

        $this->render('admin.pengguna-mahasiswa', array_merge([
            'title'                 => 'Mahasiswa',
            'jurusans'              => $jurusans,
            'selectedJurusan'       => $selectedJurusan,
            'currentJurusanId'      => $jurusanId,
            'prodis'                => $jurusanId > 0 ? $this->unitModel->getProdisWithStudentCount($jurusanId) : [],
            'selectedProdi'         => $selectedProdi,
            'currentProdiId'        => $prodiId,
            'currentStatus'         => $status,
            'currentSemester'       => $semester,
            'currentClassName'      => $className,
            'currentSearch'         => $search,
            'students'              => $pagination['items'],
            'pagination'            => $pagination,
            'totalMahasiswaJurusan' => $totalMahasiswaJurusan,
            'aktifCount'            => $aktifCount,
            'nonaktifCount'         => $nonaktifCount,
            'allProdis'             => $this->unitModel->getAllProdis(),
            'returnTo'              => $returnTo,
            'stylesheets'           => ['css/admin-pengguna.css'],
            'scripts'               => ['js/admin-pengguna.js'],
        ], $formState), 'admin');
    }

    /**
     * Dosen page; the expected list is small enough to use a single filtered table.
     */
    public function penggunaDosen(Request $request, Response $response): void {
        $unitId = max(0, (int) $request->input('unit_id', 0));
        $status = (string) $request->input('status', 'semua');
        if (!in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            $status = 'semua';
        }
        $search = trim((string) $request->input('search', ''));
        $dosenList = $this->userModel->getAllUsersWithProfiles('dosen', $unitId, $status, $search);
        $pagination = $this->paginate($dosenList, (int) $request->input('page', 1), 20);
        $formState = $this->consumePenggunaFormState();

        $this->render('admin.pengguna-dosen', array_merge([
            'title'         => 'Dosen',
            'users'         => $pagination['items'],
            'pagination'    => $pagination,
            'units'         => $this->unitModel->getActiveUnitsWithLecturerRoleStatus(),
            'currentUnitId' => $unitId,
            'currentStatus' => $status,
            'currentSearch' => $search,
            'totalDosen'    => count($dosenList),
            'returnTo'      => $this->penggunaReturnTo($request->getPath() . '?' . http_build_query($request->query())),
            'stylesheets'   => ['css/admin-pengguna.css'],
            'scripts'       => ['js/admin-pengguna.js'],
        ], $formState), 'admin');
    }

    /**
     * One Staff TU page with service category available as a table filter.
     */
    public function penggunaStaff(Request $request, Response $response): void {
        $unitId = max(0, (int) $request->input('unit_id', 0));
        $status = (string) $request->input('status', 'semua');
        if (!in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            $status = 'semua';
        }
        $serviceCategory = (string) $request->input('service_category', 'semua');
        if (!in_array($serviceCategory, ['semua', 'Admin Prodi', 'Admin Jurusan', 'Admin Keuangan'], true)) {
            $serviceCategory = 'semua';
        }
        $search = trim((string) $request->input('search', ''));
        $staffList = $this->userModel->getAllUsersWithProfiles('staff_tu', $unitId, $status, $search, $serviceCategory);
        $pagination = $this->paginate($staffList, (int) $request->input('page', 1), 20);
        $formState = $this->consumePenggunaFormState();

        $this->render('admin.pengguna-staff', array_merge([
            'title'                 => 'Staff TU',
            'users'                 => $pagination['items'],
            'pagination'            => $pagination,
            'units'                 => $this->unitModel->getActiveUnits(),
            'staffAssignmentUnits'  => $this->unitModel->getAvailableStaffAssignmentUnits(),
            'currentUnitId'         => $unitId,
            'currentStatus'         => $status,
            'currentServiceCategory'=> $serviceCategory,
            'currentSearch'         => $search,
            'totalStaff'            => count($staffList),
            'returnTo'              => $this->penggunaReturnTo($request->getPath() . '?' . http_build_query($request->query())),
            'stylesheets'           => ['css/admin-pengguna.css'],
            'scripts'               => ['js/admin-pengguna.js'],
        ], $formState), 'admin');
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
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $redirectBack = str_contains($referer, 'jurusan-prodi') ? '/admin/jurusan-prodi' : '/admin/program-studi?jurusan_id=' . $parentId;

        if (empty($name) || empty($code) || $parentId <= 0) {
            Flash::set('danger', 'Nama prodi, kode unit, dan jurusan induk wajib dipilih.');
            $this->redirect($redirectBack);
            return;
        }

        if (empty($adminUserId) || $adminUserId <= 0) {
            Flash::set('danger', 'Admin Program Studi wajib dipilih.');
            $this->redirect($redirectBack);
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
        $this->redirect($redirectBack);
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
        $returnTo = $this->penggunaReturnTo($data['return_to'] ?? null, $request->server('HTTP_REFERER'));
        $role = trim((string) ($data['role'] ?? ''));
        $adminSubRole = trim((string) ($data['admin_sub_role'] ?? ''));
        $categoryBySubRole = [
            'admin_prodi' => 'Admin Prodi',
            'admin_jurusan' => 'Admin Jurusan',
            'admin_keuangan' => 'Admin Keuangan',
        ];

        if ($role === 'admin') {
            if (!isset($categoryBySubRole[$adminSubRole])) {
                $this->failPenggunaForm(['service_category' => 'Pilih kategori Staff TU yang valid.'], $data, $returnTo);
                return;
            }
            $role = 'staff_tu';
            $data['service_category'] = $categoryBySubRole[$adminSubRole];
        } elseif (isset($categoryBySubRole[$role])) {
            $data['service_category'] = $categoryBySubRole[$role];
            $role = 'staff_tu';
        } elseif ($role === 'staff_tu') {
            if ($adminSubRole !== '' && isset($categoryBySubRole[$adminSubRole])) {
                $data['service_category'] = $categoryBySubRole[$adminSubRole];
            }
            if (isset($data['service_category']) && !in_array($data['service_category'], array_values($categoryBySubRole), true)) {
                $this->failPenggunaForm(['service_category' => 'Pilih kategori Staff TU yang valid.'], $data, $returnTo);
                return;
            }
            $data['service_category'] = $data['service_category'] ?? 'Admin Prodi';
        } elseif (!in_array($role, ['mahasiswa', 'dosen', 'master_admin'], true)) {
            $this->failPenggunaForm(['role' => 'Peran akun tidak didukung.'], $data, $returnTo);
            return;
        }

        $data['role'] = $role;
        try {
            $this->userModel->createUserWithProfile($data);
        } catch (UserProfileValidationException $e) {
            $this->failPenggunaForm($e->errors(), $data, $returnTo);
            return;
        }

        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $roleLabelText = $data['service_category'] ?? match ($role) {
            'dosen' => 'Dosen',
            'mahasiswa' => 'Mahasiswa',
            'master_admin' => 'Master Admin',
            default => 'Staff TU',
        };
        AuditLog::log('master_admin.user_create', "Membuat akun pengguna: $name ($email) sebagai $roleLabelText");
        $this->clearPenggunaFormState();
        Flash::set('success', "Akun $name berhasil dibuat sebagai $roleLabelText.");
        $this->redirect($returnTo);
    }

    public function updatePengguna(Request $request, Response $response, string $id = ''): void {
        $data = $request->getBody();
        $returnTo = $this->penggunaReturnTo($data['return_to'] ?? null, $request->server('HTTP_REFERER'));
        $userId = (int) ($id !== '' ? $id : ($data['id'] ?? 0));
        if ($userId <= 0) {
            $this->failPenggunaForm(['id' => 'Akun pengguna tidak ditemukan.'], $data, $returnTo, 'edit');
            return;
        }

        try {
            if (!$this->userModel->updateUserWithProfile($userId, $data)) {
                $this->failPenggunaForm(['id' => 'Akun atau profil pengguna tidak ditemukan.'], $data, $returnTo, 'edit');
                return;
            }
        } catch (UserProfileValidationException $e) {
            $this->failPenggunaForm($e->errors(), $data, $returnTo, 'edit');
            return;
        }

        $name = trim((string) ($data['name'] ?? ''));
        AuditLog::log('master_admin.user_update', "Memperbarui data akun pengguna ID $userId: $name");
        $this->clearPenggunaFormState();
        Flash::set('success', "Akun $name berhasil diperbarui.");
        $this->redirect($returnTo);
    }

    public function toggleStatusPengguna(Request $request, Response $response, string $id = ''): void {
        $data = $request->getBody();
        $returnTo = $this->penggunaReturnTo($data['return_to'] ?? null, $request->server('HTTP_REFERER'));
        $userId = (int) ($id !== '' ? $id : ($data['id'] ?? 0));
        $user = $userId > 0 ? $this->userModel->find($userId) : null;

        if ($userId <= 0 || !$user) {
            $this->failPenggunaForm(['id' => 'Akun pengguna tidak ditemukan.'], $data, $returnTo, 'none');
            return;
        }
        if ($userId === (int) Session::get('user_id')) {
            $this->failPenggunaForm(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.'], $data, $returnTo, 'none');
            return;
        }

        $newStatus = ((int)$user['is_active'] === 1) ? 0 : 1;
        $this->userModel->update($userId, ['is_active' => $newStatus]);
        $statusText = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
        AuditLog::log('master_admin.user_toggle', "Status akun {$user['name']} ($userId) diubah menjadi $statusText");
        $this->clearPenggunaFormState();
        Flash::set('success', "Akun {$user['name']} berhasil $statusText.");
        $this->redirect($returnTo);
    }

    public function deletePengguna(Request $request, Response $response, string $id = ''): void {
        $data = $request->getBody();
        $returnTo = $this->penggunaReturnTo($data['return_to'] ?? null, $request->server('HTTP_REFERER'));
        $userId = (int) ($id !== '' ? $id : ($data['id'] ?? 0));
        $user = $userId > 0 ? $this->userModel->find($userId) : null;

        if (!$user) {
            $this->failPenggunaForm(['id' => 'Akun pengguna tidak ditemukan.'], $data, $returnTo, 'none');
            return;
        }

        if ($userId === (int) Session::get('user_id')) {
            $this->failPenggunaForm(['id' => 'Anda tidak dapat menghapus akun Anda sendiri.'], $data, $returnTo, 'none');
            return;
        }

        if ($this->userModel->hasActivity($userId)) {
            $this->failPenggunaForm([
                'id' => 'Akun ' . $user['name'] . ' memiliki riwayat dokumen/aktivitas sehingga tidak dapat dihapus. Nonaktifkan akun ini sebagai gantinya.',
            ], $data, $returnTo, 'none');
            return;
        }

        $this->userModel->delete($userId);
        AuditLog::log('master_admin.user_delete', "Menghapus akun pengguna: {$user['name']} ($userId)");
        $this->clearPenggunaFormState();
        Flash::set('success', "Akun {$user['name']} berhasil dihapus.");
        $this->redirect($returnTo);
    }

    public function resetPasswordPengguna(Request $request, Response $response, string $id = ''): void {
        $data = $request->getBody();
        $returnTo = $this->penggunaReturnTo($data['return_to'] ?? null, $request->server('HTTP_REFERER'));
        $userId = (int) ($id !== '' ? $id : ($data['id'] ?? 0));
        $password = (string) ($data['password'] ?? '');
        $confirmation = (string) ($data['password_confirmation'] ?? '');

        if ($password !== $confirmation) {
            $this->failPenggunaForm(['password_confirmation' => 'Konfirmasi kata sandi tidak cocok.'], $data, $returnTo, 'reset');
            return;
        }

        try {
            if ($userId <= 0 || !$this->userModel->resetPassword($userId, $password)) {
                $this->failPenggunaForm(['password' => 'Kata sandi tidak dapat diubah untuk akun tersebut.'], $data, $returnTo, 'reset');
                return;
            }
        } catch (UserProfileValidationException $e) {
            $this->failPenggunaForm($e->errors(), $data, $returnTo, 'reset');
            return;
        }

        AuditLog::log('master_admin.user_password_reset', "Kata sandi akun pengguna ID $userId direset.");
        $this->clearPenggunaFormState();
        Flash::set('success', 'Kata sandi akun berhasil direset.');
        $this->redirect($returnTo);
    }

    private function penggunaReturnTo(mixed $candidate, mixed $referer = null): string {
        $default = '/admin/pengguna/mahasiswa';
        foreach ([$candidate, $referer] as $index => $source) {
            if (!is_string($source) || $source === '') {
                continue;
            }
            $parts = parse_url($source);
            if ($parts === false || ($index === 0 && (isset($parts['host']) || isset($parts['scheme']) || isset($parts['user'])))) {
                continue;
            }
            $path = $parts['path'] ?? '';
            $validPath = preg_match('#^/admin/pengguna(?:/(?:mahasiswa(?:/\\d+(?:/\\d+)?)?|dosen|staff))?$#D', $path) === 1;
            if (!$validPath) {
                continue;
            }

            parse_str((string) ($parts['query'] ?? ''), $query);
            $safeQuery = [];
            foreach (['unit_id', 'semester', 'page'] as $key) {
                if (isset($query[$key]) && is_scalar($query[$key]) && ctype_digit((string) $query[$key])) {
                    $safeQuery[$key] = (string) $query[$key];
                }
            }
            foreach (['status', 'search', 'class_name', 'service_category'] as $key) {
                if (isset($query[$key]) && is_string($query[$key])) {
                    $safeQuery[$key] = substr($query[$key], 0, 100);
                }
            }
            return $path . ($safeQuery !== [] ? '?' . http_build_query($safeQuery) : '');
        }
        return $default;
    }

    private function failPenggunaForm(array $errors, array $oldInput, string $returnTo, string $formMode = 'add'): void {
        unset($oldInput['password'], $oldInput['password_confirmation'], $oldInput['confirm_password'], $oldInput['csrf_token']);
        $oldInput['return_to'] = $returnTo;
        if ($formMode !== 'none') {
            Session::set('pengguna_errors', $errors);
            Session::set('pengguna_old_input', $oldInput);
            Session::set('pengguna_form_mode', $formMode);
        } else {
            $this->clearPenggunaFormState();
        }
        Flash::set('danger', (string) reset($errors));
        $this->redirect($returnTo);
    }

    private function consumePenggunaFormState(): array {
        $state = [
            'formErrors' => Session::get('pengguna_errors', []),
            'oldInput' => Session::get('pengguna_old_input', []),
            'formMode' => Session::get('pengguna_form_mode', ''),
        ];
        $this->clearPenggunaFormState();
        return $state;
    }

    private function clearPenggunaFormState(): void {
        Session::remove('pengguna_errors');
        Session::remove('pengguna_old_input');
        Session::remove('pengguna_form_mode');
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
     * API: Daftar prodi berdasarkan ID jurusan induk (untuk form dinamis)
     */
    public function apiProdiByJurusan(Request $request, Response $response, string $jurusanId = ''): void {
        $id = (int) $jurusanId;
        $prodis = $id > 0 ? $this->unitModel->getProdisByJurusan($id) : [];
        $result = array_map(static function(array $p): array {
            return [
                'id'           => (int) $p['id'],
                'name'         => $p['name'],
                'code'         => $p['code'],
                'degree_level' => $p['degree_level'] ?? 'D4',
            ];
        }, $prodis);
        $this->json($result);
    }

    /**
     * API: Daftar seluruh program studi aktif
     */
    public function apiAllProdis(Request $request, Response $response): void {
        $prodis = $this->unitModel->getAllProdis();
        $result = array_map(static function(array $p): array {
            return [
                'id'           => (int) $p['id'],
                'name'         => $p['name'],
                'code'         => $p['code'],
                'parent_id'    => (int) $p['parent_id'],
                'parent_name'  => $p['parent_name'] ?? '',
                'degree_level' => $p['degree_level'] ?? 'D4',
            ];
        }, $prodis);
        $this->json($result);
    }

    /**
     * API: Daftar staf untuk opsi Admin Prodi
     */
    public function apiStaffOptions(Request $request, Response $response): void {
        $staffUsers = $this->userModel->getAdminProdiOptions();
        $result = array_map(static function(array $s): array {
            return [
                'id'               => (int) $s['id'],
                'name'             => $s['name'],
                'email'            => $s['email'],
                'nim_nip'          => $s['nim_nip'] ?? '-',
                'service_category' => $s['service_category'] ?? 'Admin Prodi',
                'unit_name'        => $s['unit_name'] ?? '',
            ];
        }, $staffUsers);
        $this->json($result);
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
