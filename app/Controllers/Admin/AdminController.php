<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Helpers\AuditLog;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\AcademicUnit;
use App\Models\Document;
use App\Models\LecturerAffiliation;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserProfileValidationException;
use Core\Controller;
use Core\Request;
use Core\Response;

class AdminController extends Controller {
    private const STAFF_CATEGORY_BY_SUB_ROLE = [
        'admin_prodi'    => User::STAFF_CATEGORY_PRODI,
        'admin_jurusan'  => User::STAFF_CATEGORY_JURUSAN,
        'admin_keuangan' => User::STAFF_CATEGORY_KEUANGAN,
    ];

    protected AcademicUnit $unitModel;
    protected User $userModel;
    protected LecturerAffiliation $affiliationModel;

    public function __construct() {
        $this->unitModel = new AcademicUnit();
        $this->userModel = new User();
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
            $jurusans = array_filter($jurusans, function ($j) use ($search) {
                return stripos($j['name'], $search) !== false || stripos($j['code'], $search) !== false;
            });
        }
        if ($status !== null && $status !== '' && $status !== 'semua') {
            $isActive = ($status === 'aktif' || $status === '1') ? 1 : 0;
            $jurusans = array_filter($jurusans, function ($j) use ($isActive) {
                return (int)$j['is_active'] === $isActive;
            });
        }

        $pagination = $this->paginate(array_values($jurusans), (int) $request->input('page', 1), 10);

        $this->render('admin.jurusan-prodi', [
            'title'        => 'Jurusan dan Prodi',
            'jurusans'     => $pagination['items'],
            'pagination'   => $pagination,
            'jurusanCount' => $pagination['total'],
            'prodiCount'   => count($allProdis),
            'allJurusans'  => $this->unitModel->getAllJurusanWithProdiCount(),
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
        $allJurusans = $this->unitModel->getAllJurusanWithProdiCount();
        $requestedId = (int) $request->input('jurusan_id', 0);
        $jurusan = $requestedId > 0 ? $this->unitModel->find($requestedId) : null;
        if (!$jurusan || ($jurusan['type'] ?? '') !== 'jurusan') {
            $jurusan = $allJurusans[0] ?? null;
        }
        $jurusanId = $jurusan ? (int) $jurusan['id'] : 0;

        $prodis = $jurusanId > 0 ? $this->unitModel->getProdisByJurusan($jurusanId, false) : [];
        $allProdis = $this->unitModel->getAllProdis();
        $pagination = $this->paginate($prodis, (int) $request->input('page', 1), 10);

        $this->render('admin.program-studi', [
            'title'        => 'Jurusan dan Prodi',
            'activeJurusan' => $jurusan,
            'prodis'       => $pagination['items'],
            'pagination'   => $pagination,
            'allJurusans'  => $allJurusans,
            'jurusanCount' => count($allJurusans),
            'prodiCount'   => count($allProdis),
            'stylesheets'  => ['css/admin-prodi.css'],
            'scripts'      => ['js/admin-prodi.js'],
        ], 'admin');
    }

    /**
     * Daftar akun lintas peran saat dibuka dengan filter (mis. ?status=nonaktif dari Beranda),
     * atau redirect kompatibilitas ke /admin/pengguna/mahasiswa bila tanpa filter.
     */
    public function pengguna(Request $request, Response $response): void {
        $status = (string) $request->input('status', '');
        $role = (string) $request->input('role', '');
        $search = trim((string) $request->input('search', ''));

        if ($status === '' && $role === '' && $search === '') {
            $this->redirect('/admin/pengguna/mahasiswa');
            return;
        }

        if (!in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            $status = 'semua';
        }
        if (!in_array($role, ['semua', 'mahasiswa', 'dosen', 'staff_tu', 'master_admin'], true)) {
            $role = 'semua';
        }

        $users = $this->userModel->getAllUsersWithProfiles(
            $role !== 'semua' ? $role : null,
            null,
            $status,
            $search
        );
        $pagination = $this->paginate($users, (int) $request->input('page', 1), 20);
        $returnTo = $this->penggunaReturnTo($request->getPath() . '?' . http_build_query($request->query()));

        $this->render('admin.pengguna', [
            'title'         => $status === 'nonaktif' ? 'Akun Nonaktif' : 'Daftar Pengguna',
            'breadcrumbs'   => [
                ['label' => $status === 'nonaktif' ? 'Akun Nonaktif' : 'Pengguna'],
            ],
            'users'         => $pagination['items'],
            'pagination'    => $pagination,
            'totalUsers'    => $pagination['total'],
            'currentStatus' => $status,
            'currentRole'   => $role,
            'currentSearch' => $search,
            'returnTo'      => $returnTo,
            'stylesheets'   => ['css/admin-pengguna.css'],
            'scripts'       => ['js/admin-pengguna.js'],
        ], 'admin');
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
        $semester = $semester !== false && $semester >= 1 && $semester <= 8 ? $semester : null;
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

        $breadcrumbs = [
            ['label' => 'Pengguna', 'url' => '/admin/pengguna/mahasiswa'],
            $selectedJurusan
                ? ['label' => 'Mahasiswa', 'url' => '/admin/pengguna/mahasiswa']
                : ['label' => 'Mahasiswa'],
        ];
        if ($selectedJurusan) {
            $breadcrumbs[] = $selectedProdi
                ? ['label' => (string) $selectedJurusan['name'], 'url' => '/admin/pengguna/mahasiswa/' . (int) $selectedJurusan['id']]
                : ['label' => (string) $selectedJurusan['name']];
        }
        if ($selectedProdi) {
            $breadcrumbs[] = ['label' => (string) $selectedProdi['name']];
        }

        $this->render('admin.pengguna-mahasiswa', array_merge([
            'title'                 => 'Mahasiswa',
            'breadcrumbs'           => $breadcrumbs,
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
     * Browse Dosen by Jurusan, then show structural roles before teaching staff.
     */
    public function penggunaDosen(Request $request, Response $response, string $jurusanId = ''): void {
        if ($jurusanId !== '' && (!ctype_digit($jurusanId) || (int) $jurusanId <= 0)) {
            $response->setStatusCode(404);
            $this->render('errors.404', ['title' => 'Dosen tidak ditemukan'], 'none');
            return;
        }

        $jurusanId = (int) $jurusanId;
        $jurusans = $this->unitModel->getActiveJurusanWithLecturerCount();
        $selectedJurusan = $jurusanId > 0 ? $this->unitModel->find($jurusanId) : null;
        if ($jurusanId > 0 && (!$selectedJurusan || $selectedJurusan['type'] !== 'jurusan' || (int) $selectedJurusan['is_active'] !== 1)) {
            $response->setStatusCode(404);
            $this->render('errors.404', ['title' => 'Dosen tidak ditemukan'], 'none');
            return;
        }

        $status = (string) $request->input('status', 'semua');
        if (!in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            $status = 'semua';
        }
        $search = trim((string) $request->input('search', ''));
        $dosenList = $jurusanId > 0
            ? $this->userModel->getAllUsersWithProfiles('dosen', $jurusanId, $status, $search)
            : [];
        $pagination = $this->paginate($dosenList, (int) $request->input('page', 1), 20);
        $formState = $this->consumePenggunaFormState();
        $queryWithoutProdi = array_diff_key($request->query(), ['prodi_id' => true]);
        $returnTo = $this->penggunaReturnTo($request->getPath() . ($queryWithoutProdi !== [] ? '?' . http_build_query($queryWithoutProdi) : ''));

        $breadcrumbs = $this->buildPenggunaSectionBreadcrumbs('Dosen', '/admin/pengguna/dosen', $selectedJurusan);

        $this->render('admin.pengguna-dosen', array_merge([
            'title'            => 'Dosen',
            'breadcrumbs'      => $breadcrumbs,
            'jurusans'         => $jurusans,
            'selectedJurusan'  => $selectedJurusan,
            'currentJurusanId' => $jurusanId,
            'users'            => $pagination['items'],
            'pagination'       => $pagination,
            'units'            => $this->unitModel->getActiveUnitsWithLecturerRoleStatus(),
            'currentStatus'    => $status,
            'currentSearch'    => $search,
            'totalDosen'       => count($dosenList),
            'returnTo'         => $returnTo,
            'stylesheets'      => ['css/admin-pengguna.css'],
            'scripts'          => ['js/admin-pengguna.js'],
        ], $formState), 'admin');
    }

    /**
     * Browse Staff TU assignments by Jurusan and Prodi.
     */
    public function penggunaStaff(Request $request, Response $response, string $jurusanId = ''): void {
        if ($jurusanId !== '' && (!ctype_digit($jurusanId) || (int) $jurusanId <= 0)) {
            $response->setStatusCode(404);
            $this->render('errors.404', ['title' => 'Staff TU tidak ditemukan'], 'none');
            return;
        }

        $jurusanId = (int) $jurusanId;
        $jurusans = $this->unitModel->getActiveJurusanWithProdiCount();
        $selectedJurusan = $jurusanId > 0 ? $this->unitModel->find($jurusanId) : null;
        if ($jurusanId > 0 && (!$selectedJurusan || $selectedJurusan['type'] !== 'jurusan' || (int) $selectedJurusan['is_active'] !== 1)) {
            $response->setStatusCode(404);
            $this->render('errors.404', ['title' => 'Staff TU tidak ditemukan'], 'none');
            return;
        }

        $prodis = $jurusanId > 0
            ? array_values(array_filter(
                $this->unitModel->getProdisByJurusan($jurusanId),
                static fn (array $unit): bool => (int) ($unit['is_active'] ?? 0) === 1
            ))
            : [];
        $prodiId = max(0, (int) $request->input('prodi_id', 0));
        if ($prodiId > 0 && !in_array($prodiId, array_map(static fn (array $unit): int => (int) $unit['id'], $prodis), true)) {
            $prodiId = 0;
        }
        $status = (string) $request->input('status', 'semua');
        if (!in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            $status = 'semua';
        }
        $serviceCategory = (string) $request->input('service_category', 'semua');
        if (!in_array($serviceCategory, array_merge(['semua'], User::STAFF_SERVICE_CATEGORIES), true)) {
            $serviceCategory = 'semua';
        }
        $search = trim((string) $request->input('search', ''));
        $staffList = $jurusanId > 0
            ? $this->userModel->getAllUsersWithProfiles('staff_tu', $prodiId > 0 ? $prodiId : $jurusanId, $status, $search, $serviceCategory)
            : [];
        $pagination = $this->paginate($staffList, (int) $request->input('page', 1), 20);
        $formState = $this->consumePenggunaFormState();
        $returnTo = $this->penggunaReturnTo($request->getPath() . '?' . http_build_query($request->query()));
        $staffOverview = $this->userModel->getAllUsersWithProfiles('staff_tu');

        $breadcrumbs = $this->buildPenggunaSectionBreadcrumbs('Staff TU', '/admin/pengguna/staff', $selectedJurusan);

        $this->render('admin.pengguna-staff', array_merge([
            'title'                 => 'Staff TU',
            'breadcrumbs'           => $breadcrumbs,
            'jurusans'              => $jurusans,
            'selectedJurusan'       => $selectedJurusan,
            'currentJurusanId'      => $jurusanId,
            'prodis'                => $prodis,
            'currentProdiId'        => $prodiId,
            'users'                 => $pagination['items'],
            'pagination'            => $pagination,
            'units'                 => $this->unitModel->getActiveUnits(),
            'staffAssignmentUnits'  => $this->unitModel->getAvailableStaffAssignmentUnits(),
            'staffOverview'         => $staffOverview,
            'currentUnitId'         => $prodiId,
            'currentStatus'         => $status,
            'currentServiceCategory' => $serviceCategory,
            'currentSearch'         => $search,
            'totalStaff'            => count($staffList),
            'returnTo'              => $returnTo,
            'stylesheets'           => ['css/admin-pengguna.css'],
            'scripts'               => ['js/admin-pengguna.js'],
        ], $formState), 'admin');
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

        $pagination = AuditLog::getLogsPaginated(
            $search !== null ? (string) $search : null,
            $unitId > 0 ? $unitId : null,
            $role !== null ? (string) $role : null,
            $action !== null ? (string) $action : null,
            $startDate,
            $endDate,
            (int) $request->input('page', 1),
            15
        );
        $jurusans = $this->unitModel->getAllJurusanWithProdiCount();
        $actionOptions = AuditLog::getActions();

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

        if ($this->unitModel->codeExists($code)) {
            Flash::set('danger', "Kode unit {$code} sudah digunakan oleh unit akademik lain.");
            $this->redirect('/admin/jurusan-prodi');
            return;
        }

        try {
            $this->unitModel->createJurusan([
                'name'          => $name,
                'code'          => $code,
                'letter_format' => $format,
                'is_active'     => 1,
            ]);
        } catch (\PDOException $e) {
            if ((string) ($e->errorInfo[0] ?? $e->getCode()) === '23505') {
                Flash::set('danger', "Kode unit {$code} sudah digunakan oleh unit akademik lain.");
                $this->redirect('/admin/jurusan-prodi');
                return;
            }
            throw $e;
        }

        AuditLog::log(
            'master_admin.jurusan_create',
            "Menambahkan jurusan baru: $name ($code)",
            null,
            null,
            null,
            [
                'komponen'      => 'Format Penomoran Surat Otomatis',
                'perubahan'     => "Tambah jurusan $name ($code)" . ($format !== '' ? " dengan format surat $format" : ''),
                'letter_format' => $format,
            ]
        );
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

        if ($this->unitModel->codeExists($code, $id)) {
            Flash::set('danger', "Kode unit {$code} sudah digunakan oleh unit akademik lain.");
            $this->redirect('/admin/jurusan-prodi');
            return;
        }

        try {
            $this->unitModel->updateJurusan($id, [
                'name'          => $name,
                'code'          => $code,
                'letter_format' => $format,
            ]);
        } catch (\PDOException $e) {
            if ((string) ($e->errorInfo[0] ?? $e->getCode()) === '23505') {
                Flash::set('danger', "Kode unit {$code} sudah digunakan oleh unit akademik lain.");
                $this->redirect('/admin/jurusan-prodi');
                return;
            }
            throw $e;
        }

        AuditLog::log(
            'master_admin.jurusan_update',
            "Memperbarui data jurusan: $name ($code)",
            null,
            null,
            $id,
            [
                'komponen'      => 'Format Penomoran Surat Otomatis',
                'perubahan'     => "Pembaruan jurusan $name ($code)" . ($format !== '' ? " (format surat: $format)" : ''),
                'letter_format' => $format,
            ]
        );
        Flash::set('success', "Data jurusan $name berhasil diperbarui.");
        $this->redirect('/admin/jurusan-prodi');
    }

    public function deleteJurusan(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $jurusan = $id > 0 ? $this->unitModel->find($id) : null;
        if (!$jurusan || ($jurusan['type'] ?? '') !== 'jurusan') {
            Flash::set('danger', 'Jurusan tidak ditemukan.');
            $this->redirect('/admin/jurusan-prodi');
            return;
        }

        try {
            $deleted = $this->unitModel->deleteJurusanPermanently($id);
        } catch (\Throwable $e) {
            error_log('[AdminController::deleteJurusan] ' . $e->getMessage());
            Flash::set('danger', 'Jurusan gagal dihapus. Tidak ada perubahan data yang disimpan.');
            $this->redirect('/admin/jurusan-prodi');
            return;
        }

        if ($deleted === null) {
            Flash::set('danger', 'Jurusan tidak ditemukan atau sudah dihapus.');
            $this->redirect('/admin/jurusan-prodi');
            return;
        }

        AuditLog::log(
            'master_admin.jurusan_delete',
            sprintf(
                'Menghapus permanen jurusan %s beserta %d prodi, %d akun, %d dokumen, dan %d template.',
                $jurusan['name'],
                max(0, $deleted['units'] - 1),
                $deleted['users'],
                $deleted['documents'],
                $deleted['templates']
            )
        );
        $message = 'Jurusan ' . $jurusan['name'] . ' dan seluruh data terkait berhasil dihapus permanen.';
        if ($deleted['files_failed'] > 0) {
            $message .= ' ' . $deleted['files_failed'] . ' berkas gagal dihapus dari penyimpanan.';
            Flash::set('warning', $message);
        } else {
            Flash::set('success', $message);
        }
        $this->redirect('/admin/jurusan-prodi');
    }

    public function storeProdi(Request $request, Response $response): void {
        $name = trim((string)$request->input('name', ''));
        $code = strtoupper(trim((string)$request->input('code', '')));
        $parentId = (int) $request->input('parent_id', 0);
        $degree = strtoupper(trim((string) $request->input('degree_level', 'D4')));
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $redirectBack = str_contains($referer, 'jurusan-prodi') ? '/admin/jurusan-prodi' : '/admin/program-studi?jurusan_id=' . $parentId;

        $parent = $parentId > 0 ? $this->unitModel->find($parentId) : null;
        if (empty($name) || empty($code) || !$parent || ($parent['type'] ?? '') !== 'jurusan' || (int) ($parent['is_active'] ?? 0) !== 1) {
            Flash::set('danger', 'Nama prodi, kode unit, dan jurusan induk wajib dipilih.');
            $this->redirect($redirectBack);
            return;
        }

        if (!in_array($degree, AcademicUnit::ALLOWED_DEGREE_LEVELS, true)) {
            Flash::set('danger', 'Jenjang program studi tidak valid.');
            $this->redirect($redirectBack);
            return;
        }

        if ($this->unitModel->codeExists($code)) {
            Flash::set('danger', "Kode unit {$code} sudah digunakan oleh unit akademik lain.");
            $this->redirect($redirectBack);
            return;
        }

        try {
            $this->unitModel->createProdi([
                'name'          => $name,
                'code'          => $code,
                'parent_id'     => $parentId,
                'degree_level'  => $degree,
            ]);
        } catch (\PDOException $e) {
            if ((string) ($e->errorInfo[0] ?? $e->getCode()) === '23505') {
                Flash::set('danger', "Kode unit {$code} sudah digunakan oleh unit akademik lain.");
                $this->redirect($redirectBack);
                return;
            }
            throw $e;
        }

        AuditLog::log('master_admin.prodi_create', "Menambahkan prodi baru: $name ($code)");
        Flash::set('success', "Program studi $name berhasil ditambahkan.");
        $this->redirect($redirectBack);
    }

    public function updateProdi(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $name = trim((string)$request->input('name', ''));
        $code = strtoupper(trim((string)$request->input('code', '')));
        $parentId = (int) $request->input('parent_id', 0);
        $degree = strtoupper(trim((string) $request->input('degree_level', 'D4')));
        $parent = $parentId > 0 ? $this->unitModel->find($parentId) : null;
        if ($id <= 0 || empty($name) || empty($code) || !$parent || ($parent['type'] ?? '') !== 'jurusan' || (int) ($parent['is_active'] ?? 0) !== 1) {
            Flash::set('danger', 'Data program studi tidak valid.');
            $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
            return;
        }

        if (!in_array($degree, AcademicUnit::ALLOWED_DEGREE_LEVELS, true)) {
            Flash::set('danger', 'Jenjang program studi tidak valid.');
            $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
            return;
        }

        if ($this->unitModel->codeExists($code, $id)) {
            Flash::set('danger', "Kode unit {$code} sudah digunakan oleh unit akademik lain.");
            $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
            return;
        }

        try {
            $this->unitModel->updateProdi($id, [
                'name'          => $name,
                'code'          => $code,
                'parent_id'     => $parentId,
                'degree_level'  => $degree,
            ]);
        } catch (\PDOException $e) {
            if ((string) ($e->errorInfo[0] ?? $e->getCode()) === '23505') {
                Flash::set('danger', "Kode unit {$code} sudah digunakan oleh unit akademik lain.");
                $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
                return;
            }
            throw $e;
        }

        AuditLog::log('master_admin.prodi_update', "Memperbarui prodi: $name ($code)");
        Flash::set('success', "Program studi $name berhasil diperbarui.");
        $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
    }

    public function deleteProdi(Request $request, Response $response, string $id = ''): void {
        $id = (int) ($id !== '' ? $id : $request->input('id', 0));
        $prodi = $id > 0 ? $this->unitModel->find($id) : null;

        if (!$prodi || ($prodi['type'] ?? '') !== 'prodi') {
            Flash::set('danger', 'Program studi tidak ditemukan.');
            $this->redirect('/admin/program-studi');
            return;
        }

        $parentId = (int) ($prodi['parent_id'] ?? 0);
        try {
            $deleted = $this->unitModel->deleteProdiPermanently($id);
        } catch (\Throwable $e) {
            error_log('[AdminController::deleteProdi] ' . $e->getMessage());
            Flash::set('danger', 'Program studi gagal dihapus. Tidak ada perubahan data yang disimpan.');
            $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
            return;
        }

        if ($deleted === null) {
            Flash::set('danger', 'Program studi tidak ditemukan atau sudah dihapus.');
            $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
            return;
        }

        AuditLog::log(
            'master_admin.prodi_delete',
            sprintf(
                'Menghapus permanen program studi %s beserta %d akun, %d dokumen, dan %d template.',
                $prodi['name'],
                $deleted['users'],
                $deleted['documents'],
                $deleted['templates']
            )
        );
        $message = 'Program studi ' . $prodi['name'] . ' dan seluruh data terkait berhasil dihapus permanen.';
        if ($deleted['files_failed'] > 0) {
            $message .= ' ' . $deleted['files_failed'] . ' berkas gagal dihapus dari penyimpanan.';
            Flash::set('warning', $message);
        } else {
            Flash::set('success', $message);
        }
        $this->redirect('/admin/program-studi?jurusan_id=' . $parentId);
    }

    public function storePengguna(Request $request, Response $response): void {
        $data = $request->getBody();
        $returnTo = $this->penggunaReturnTo($data['return_to'] ?? null, $request->server('HTTP_REFERER'));
        $role = trim((string) ($data['role'] ?? ''));
        $adminSubRole = trim((string) ($data['admin_sub_role'] ?? ''));
        $categoryBySubRole = self::STAFF_CATEGORY_BY_SUB_ROLE;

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
            if (isset($data['service_category']) && !in_array($data['service_category'], User::STAFF_SERVICE_CATEGORIES, true)) {
                $this->failPenggunaForm(['service_category' => 'Pilih kategori Staff TU yang valid.'], $data, $returnTo);
                return;
            }
            $data['service_category'] = $data['service_category'] ?? User::STAFF_CATEGORY_PRODI;
        } elseif (!in_array($role, ['mahasiswa', 'dosen', 'master_admin'], true)) {
            $this->failPenggunaForm(['role' => 'Peran akun tidak didukung.'], $data, $returnTo);
            return;
        }

        if ($role === 'staff_tu'
            && ($data['service_category'] ?? '') !== User::STAFF_CATEGORY_PRODI
            && !empty($data['jurusan_id'])) {
            $data['academic_unit_id'] = (int) $data['jurusan_id'];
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

        $adminSubRole = trim((string) ($data['admin_sub_role'] ?? ''));
        if ($adminSubRole !== '') {
            if (!isset(self::STAFF_CATEGORY_BY_SUB_ROLE[$adminSubRole])) {
                $this->failPenggunaForm(['service_category' => 'Pilih kategori Staff TU yang valid.'], $data, $returnTo, 'edit');
                return;
            }
            $data['service_category'] = self::STAFF_CATEGORY_BY_SUB_ROLE[$adminSubRole];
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

    public function resetPinPengguna(Request $request, Response $response, string $id = ''): void {
        if ((string) Session::get('role') !== 'master_admin') {
            $response->setStatusCode(403);
            echo 'Akses ditolak. Hanya Master Admin yang dapat mereset PIN.';
            return;
        }

        $data = $request->getBody();
        $returnTo = $this->penggunaReturnTo($data['return_to'] ?? null, $request->server('HTTP_REFERER'));
        $userId = (int) ($id !== '' ? $id : ($data['id'] ?? 0));

        if ($userId <= 0) {
            Flash::set('danger', 'Pengguna tidak valid.');
            $this->redirect($returnTo);
            return;
        }

        $user = $this->userModel->find($userId);
        if (!$user || !in_array((string) ($user['role'] ?? ''), ['mahasiswa', 'dosen'], true)) {
            Flash::set('danger', 'Reset PIN hanya berlaku untuk akun Mahasiswa atau Dosen.');
            $this->redirect($returnTo);
            return;
        }

        if (empty($user['pin_hash'])) {
            Flash::set('warning', 'Pengguna belum mengatur PIN.');
            $this->redirect($returnTo);
            return;
        }

        if (!$this->userModel->resetSignaturePin($userId)) {
            Flash::set('danger', 'Gagal mereset PIN pengguna.');
            $this->redirect($returnTo);
            return;
        }

        $targetName = (string) ($user['name'] ?? ('ID ' . $userId));
        AuditLog::log(
            'master_admin.user_pin_reset',
            "PIN kredensial penandatanganan akun {$targetName} ($userId) direset oleh Master Admin.",
            null,
            null,
            null,
            [
                'target_user_id' => $userId,
                'target_role'    => (string) $user['role'],
                'aksi'           => 'pin_hash dikosongkan menjadi NULL tanpa mengubah spesimen tanda tangan',
            ]
        );

        (new Notification())->createNotification(
            $userId,
            'PIN Keamanan Direset',
            'PIN kredensial penandatanganan Anda telah direset oleh Master Admin. Silakan buat PIN baru melalui menu Keamanan PIN. Spesimen tanda tangan Anda tetap aman.'
        );

        $this->clearPenggunaFormState();
        Flash::set('success', "PIN akun {$targetName} berhasil direset. Spesimen tanda tangan tetap aman.");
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
            $validPath = preg_match('#^/admin/pengguna(?:/(?:mahasiswa(?:/\\d+(?:/\\d+)?)?|dosen(?:/\\d+)?|staff(?:/\\d+)?))?$#D', $path) === 1;
            if (!$validPath) {
                continue;
            }

            parse_str((string) ($parts['query'] ?? ''), $query);
            $safeQuery = [];
            foreach (['unit_id', 'prodi_id', 'semester', 'page'] as $key) {
                if (isset($query[$key]) && is_scalar($query[$key]) && ctype_digit((string) $query[$key])) {
                    $safeQuery[$key] = (string) $query[$key];
                }
            }
            foreach (['status', 'role', 'search', 'class_name', 'service_category'] as $key) {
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

    /**
     * API: Daftar prodi berdasarkan ID jurusan induk (untuk form dinamis)
     */
    public function apiProdiByJurusan(Request $request, Response $response, string $jurusanId = ''): void {
        $id = (int) $jurusanId;
        $prodis = $id > 0 ? $this->unitModel->getProdisByJurusan($id) : [];
        $result = array_map(static function (array $p): array {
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
        $result = array_map(static function (array $p): array {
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
        $result = array_map(static function (array $s): array {
            return [
                'id'               => (int) $s['id'],
                'name'             => $s['name'],
                'email'            => $s['email'],
                'nim_nip'          => $s['nim_nip'] ?? '-',
                'service_category' => $s['service_category'] ?? User::STAFF_CATEGORY_PRODI,
                'unit_name'        => $s['unit_name'] ?? '',
            ];
        }, $staffUsers);
        $this->json($result);
    }

    /**
     * Susun breadcrumb standar untuk halaman daftar Pengguna (Dosen / Staff TU).
     *
     * @param array<string, mixed>|null $selectedJurusan
     * @return array<int, array{label: string, url?: string}>
     */
    private function buildPenggunaSectionBreadcrumbs(string $sectionLabel, string $sectionUrl, ?array $selectedJurusan): array {
        $breadcrumbs = [
            ['label' => 'Pengguna', 'url' => '/admin/pengguna/mahasiswa'],
            $selectedJurusan !== null
                ? ['label' => $sectionLabel, 'url' => $sectionUrl]
                : ['label' => $sectionLabel],
        ];
        if ($selectedJurusan !== null) {
            $breadcrumbs[] = ['label' => (string) $selectedJurusan['name']];
        }
        return $breadcrumbs;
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
