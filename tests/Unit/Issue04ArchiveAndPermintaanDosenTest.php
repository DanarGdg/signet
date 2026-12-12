<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Archive;
use Core\Database;
use PDO;
use RuntimeException;

class Issue04ArchiveAndPermintaanDosenTest {
    private PDO $db;
    private Archive $archiveModel;

    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->archiveModel = new Archive();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testArchiveExcludesNonTuRoutesAndHasNoFakeFallbacks',
            'testArchiveBulanIniCardMatchesThisMonthDateFilter',
            'testArchiveClassSmtIncludesSemesterAndIndonesianDates',
            'testArchiveWildcardSearchIsEscaped',
            'testArchiveControllerValidatesYearTabAndPreservesArsipSuratAlias',
            'testArchiveViewSecurityKeyboardEmptyStateAndUnmappedUnit',
            'testPermintaanDosenPaginationDynamicDocTypesAndWildcardEscape',
            'testPermintaanDosenInt32OverflowAndDetailAlignment',
            'testPermintaanDosenIndexViewPreservesDocTypeDynamicOptionsTargetUnitAndPagination',
            'testPermintaanDosenDetailViewDynamicDatesRejectionHeadingExtensionBadgeAndNoDuplicateBreadcrumb',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    public function testArchiveExcludesNonTuRoutesAndHasNoFakeFallbacks(): void {
        // 1. v_buku_besar_arsip tidak boleh memuat tanda_tangan_mandiri atau langsung_dosen
        $stmt = $this->db->query("
            SELECT COUNT(*) FROM v_buku_besar_arsip
            WHERE route_type IN ('tanda_tangan_mandiri', 'langsung_dosen')
        ");
        $nonTuCount = (int) $stmt->fetchColumn();
        if ($nonTuCount > 0) {
            throw new RuntimeException("v_buku_besar_arsip masih memuat {$nonTuCount} dokumen non-TU (tanda_tangan_mandiri/langsung_dosen).");
        }

        // 2. Uji dokumen resmi tanpa langkah staff_tu dan tanpa tanda tangan: tidak boleh fallback palsu
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types ORDER BY id ASC LIMIT 1")->fetchColumn();
        $unitId = (int) $this->db->query("SELECT id FROM academic_units WHERE type = 'prodi' ORDER BY id ASC LIMIT 1")->fetchColumn();
        $studentUserId = (int) $this->db->query("SELECT user_id FROM students ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($docTypeId <= 0 || $unitId <= 0 || $studentUserId <= 0) {
            throw new RuntimeException('Data master tidak mencukupi untuk uji arsip.');
        }

        $code = 'TEST-ARC-' . uniqid();
        $stmtIns = $this->db->prepare("
            INSERT INTO documents (
                submission_code, document_type_id, title, subject,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                created_by, route_type, status, current_step, file_path
            ) VALUES (
                :code, :dt, 'Uji Arsip Tanpa Fallback', 'Perihal Uji Arsip',
                'mahasiswa', :uid, :unit,
                :uid, 'pejabat', 'waiting_signature', 1, 'uploads/test.pdf'
            ) RETURNING id
        ");
        $stmtIns->execute(['code' => $code, 'dt' => $docTypeId, 'uid' => $studentUserId, 'unit' => $unitId]);
        $docId = (int) $stmtIns->fetchColumn();

        try {
            $detail = $this->archiveModel->getDetail($docId);
            if ($detail === null) {
                throw new RuntimeException('Archive::getDetail gagal membaca dokumen uji.');
            }
            if ($detail['checked_by'] !== '-') {
                throw new RuntimeException("checked_by seharusnya '-' bila tidak ada langkah staff_tu, didapat: '{$detail['checked_by']}'.");
            }
            if (!empty($detail['signers'])) {
                throw new RuntimeException('signers seharusnya kosong [] bila belum ada final_signer_name, didapat: ' . json_encode($detail['signers']));
            }
        } finally {
            $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
        }
    }

    public function testArchiveBulanIniCardMatchesThisMonthDateFilter(): void {
        $thisMonth = Archive::resolveDateFilter('this_month');
        $currentYear = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y');

        $counts = $this->archiveModel->getCounts($currentYear);
        $filteredCount = $this->archiveModel->countArchives('semua', null, $currentYear, 'semua', 'semua', null, $thisMonth);

        if ($counts['bulan_ini'] !== $filteredCount) {
            throw new RuntimeException("Kartu BULAN INI ({$counts['bulan_ini']}) tidak cocok dengan filter preset Bulan ini ({$filteredCount}).");
        }
    }

    public function testArchiveClassSmtIncludesSemesterAndIndonesianDates(): void {
        $stmt = $this->db->query("
            SELECT d.id, s.class_name, s.semester
            FROM documents d
            JOIN students s ON d.applicant_user_id = s.user_id
            WHERE d.applicant_type = 'mahasiswa'
              AND d.status IN ('signed', 'rejected', 'withdrawn', 'waiting_signature')
              AND COALESCE(d.route_type, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen')
              AND s.semester IS NOT NULL
            LIMIT 1
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return;
        }

        $detail = $this->archiveModel->getDetail((int) $row['id']);
        if ($detail === null) {
            throw new RuntimeException('Gagal memuat detail arsip mahasiswa.');
        }

        $sem = (string) $row['semester'];
        if (!str_contains((string) $detail['class_smt'], $sem)) {
            throw new RuntimeException("Kolom class_smt ('{$detail['class_smt']}') belum menyertakan semester ('{$sem}').");
        }

        // Pastikan number_taken_info tidak mengandung 'WIB' jika tidak ada jam
        if (str_contains((string) $detail['number_taken_info'], 'WIB') && !preg_match('/\d{2}\.\d{2}/', (string) $detail['number_taken_info'])) {
            throw new RuntimeException("number_taken_info mengandung 'WIB' tanpa jam: '{$detail['number_taken_info']}'.");
        }
    }

    public function testArchiveWildcardSearchIsEscaped(): void {
        // Pencarian literal '%' tidak boleh cocok dengan semua dokumen
        $allCount = $this->archiveModel->countArchives('semua', null, 'semua');
        if ($allCount === 0) {
            return;
        }
        $pctCount = $this->archiveModel->countArchives('semua', '%', 'semua');
        if ($pctCount === $allCount && $allCount > 0) {
            throw new RuntimeException("Pencarian ILIKE dengan '%' tidak di-escape sehingga mengembalikan seluruh {$allCount} dokumen.");
        }
    }

    public function testArchiveControllerValidatesYearTabAndPreservesArsipSuratAlias(): void {
        \App\Helpers\Session::set('user_id', 2);
        \App\Helpers\Session::set('role', 'staff_tu');
        \App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'name' => 'Staff TU']);

        $origUri = $_SERVER['REQUEST_URI'] ?? null;
        $origGet = $_GET;
        $_SERVER['REQUEST_URI'] = '/staff/arsip-surat?year=abc&tab=bogus';
        $_GET = ['year' => 'abc', 'tab' => 'bogus'];

        try {
            $controller = new \App\Controllers\Staff\ArchiveController();
            ob_start();
            $controller->index(new \Core\Request(), new \Core\Response());
            $html = ob_get_clean() ?: '';
        } finally {
            $_GET = $origGet;
            if ($origUri === null) {
                unset($_SERVER['REQUEST_URI']);
            } else {
                $_SERVER['REQUEST_URI'] = $origUri;
            }
        }

        if (!str_contains($html, '/staff/arsip-surat')) {
            throw new RuntimeException('Alias /staff/arsip-surat tidak dipertahankan pada form/tab/paginasi.');
        }
        $currentYear = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y');
        if (!str_contains($html, 'value="' . $currentYear . '" selected')) {
            throw new RuntimeException("Input ?year=abc seharusnya fallback ke tahun berjalan ({$currentYear}).");
        }
    }

    public function testArchiveViewSecurityKeyboardEmptyStateAndUnmappedUnit(): void {
        if (file_exists(BASE_PATH . '/app/Views/staff/archive/detail-drawer.php')) {
            throw new RuntimeException('File mati app/Views/staff/archive/detail-drawer.php masih ada.');
        }

        $render = static function (array $vars): string {
            extract($vars);
            ob_start();
            include BASE_PATH . '/app/Views/staff/archive/index.php';
            return ob_get_clean() ?: '';
        };

        $baseCounts = [
            'total_surat' => 0, 'bulan_ini' => 0, 'menunggu_ttd' => 0, 'dibatalkan' => 0,
            'tab_semua' => 0, 'tab_menunggu_ttd' => 0, 'tab_selesai' => 0, 'tab_dibatalkan' => 0,
        ];

        // 1. Empty state tanpa filter vs dengan filter + peringatan unit belum terpetakan
        $emptyNoFilter = $render([
            'archives' => [], 'counts' => $baseCounts, 'tab' => 'semua', 'search' => '',
            'year' => '2026', 'defaultYear' => '2026', 'yearOptions' => ['2026'],
            'docType' => 'semua', 'prodi' => 'semua', 'isUnitUnmapped' => true,
        ]);
        if (str_contains($emptyNoFilter, 'Hapus semua filter')) {
            throw new RuntimeException('Empty state tanpa filter tidak boleh menampilkan tautan Hapus semua filter.');
        }
        if (!str_contains($emptyNoFilter, 'belum terhubung ke Unit Akademik')) {
            throw new RuntimeException('Peringatan akun Staff TU belum terhubung ke Unit Akademik tidak tampil.');
        }

        // 2. Row dengan withdrawn ('Ditarik'), tanda petik di letter_number, dan signers kosong
        $rowHtml = $render([
            'archives' => [[
                'id' => 99, 'letter_number' => "001/O'Reilly/2026", 'year' => '2026',
                'title' => 'Surat Uji', 'category' => 'Akademik', 'subject' => 'Uji',
                'creator_name' => 'Danar', 'creator_role' => 'Mahasiswa - TI',
                'creator_nim' => '123', 'class_smt' => '5C · Semester 5', 'prodi' => 'TI',
                'checked_by' => '-', 'signers' => [], 'published_at' => null,
                'status' => 'dibatalkan', 'status_label' => 'Ditarik',
                'cancel_reason' => 'Ditarik pemohon', 'cancelled_by' => 'Danar', 'cancelled_at' => '18 Nov 2026',
                'number_taken_info' => 'Tidak dialokasikan', 'file_name' => 'a.pdf', 'file_size' => '10 KB',
                'file_path' => 'a.pdf', 'download_url' => '/documents/download/99',
            ]],
            'counts' => $baseCounts, 'tab' => 'semua', 'search' => '',
            'year' => '2026', 'defaultYear' => '2026', 'yearOptions' => ['2026'],
            'docType' => 'semua', 'prodi' => 'semua',
        ]);

        if (str_contains($rowHtml, "copyToClipboard('")) {
            throw new RuntimeException('Tombol salin masih memakai interpolasi string mentah dalam onclick.');
        }
        if (!str_contains($rowHtml, 'data-letter-number=')) {
            throw new RuntimeException('Tombol salin harus menggunakan atribut data-letter-number.');
        }
        if (!str_contains($rowHtml, '<span>Ditarik</span>')) {
            throw new RuntimeException('Status withdrawn harus menampilkan label Ditarik pada tabel.');
        }
        if (!str_contains($rowHtml, 'clearTimeout(')) {
            throw new RuntimeException('showToast() harus memanggil clearTimeout().');
        }
        if (!str_contains($rowHtml, 'activeDrawerRequestSeq')) {
            throw new RuntimeException('openArchiveDrawer() harus memiliki guard urutan request (activeDrawerRequestSeq).');
        }
        if (!str_contains($rowHtml, 'closeArchiveDrawer()')) {
            throw new RuntimeException('Handler Escape harus menutup #archiveDrawer.');
        }
    }

    public function testPermintaanDosenPaginationDynamicDocTypesAndWildcardEscape(): void {
        $model = new \App\Models\PermintaanDosen();

        $totalAll = $model->countList('semua', null, 'semua');
        if ($totalAll >= 2) {
            $page1 = $model->getList('semua', null, 'semua', 1, 0);
            $page2 = $model->getList('semua', null, 'semua', 1, 1);
            if (count($page1) !== 1 || count($page2) !== 1 || $page1[0]['id'] === $page2[0]['id']) {
                throw new RuntimeException('Paginasi database nyata pada PermintaanDosen::getList() tidak berjalan.');
            }
        }

        if ($totalAll > 0) {
            $pctCount = $model->countList('semua', '%', 'semua');
            if ($pctCount === $totalAll) {
                throw new RuntimeException('Pencarian ILIKE pada PermintaanDosen tidak meng-escape wildcard %.');
            }
        }

        $docTypes = $model->getAvailableDocumentTypes();
        if (!is_array($docTypes) || empty($docTypes)) {
            throw new RuntimeException('PermintaanDosen::getAvailableDocumentTypes() harus mengembalikan daftar jenis dokumen dinamis.');
        }
    }

    public function testPermintaanDosenInt32OverflowAndDetailAlignment(): void {
        $model = new \App\Models\PermintaanDosen();
        $res = $model->getDetail('9999999999999');
        if ($res !== null) {
            throw new RuntimeException('PermintaanDosen::getDetail dengan ID > INT32 harus mengembalikan null.');
        }

        require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
        $isolated = \Tests\Support\IsolatedPhpRunner::run(<<<'PHP'
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'name' => 'Staff TU']);
register_shutdown_function(function () {
    $flash = \App\Helpers\Flash::get('danger');
    echo 'FLASH:' . ($flash ?? '');
});
$controller = new \App\Controllers\Staff\PermintaanDosenController();
$controller->detail(new \Core\Request(), new \Core\Response(), '9999999999999');
PHP);
        if ($isolated['code'] !== 0 || !str_contains($isolated['stdout'], 'FLASH:Tiket Permintaan Dosen tidak ditemukan.')) {
            throw new RuntimeException("detail() gagal menangani ID > INT32: code={$isolated['code']}, stdout={$isolated['stdout']}, stderr={$isolated['stderr']}");
        }
    }

    public function testPermintaanDosenIndexViewPreservesDocTypeDynamicOptionsTargetUnitAndPagination(): void {
        $render = static function (array $vars): string {
            extract($vars);
            ob_start();
            include BASE_PATH . '/app/Views/staff/permintaan-dosen/index.php';
            return ob_get_clean() ?: '';
        };

        $html = $render([
            'requests' => [[
                'id' => 1, 'request_code' => 'PMT-2026-0001', 'title' => 'Surat Tugas',
                'created_at' => '2026-03-01 08:00:00', 'needed_by' => '2026-03-10',
                'requester_name' => 'Dr. Budi', 'requester_unit' => 'JTIK',
                'attachments_count' => 1, 'first_attachment_name' => 'tor.pdf', 'status' => 'baru',
            ]],
            'counts' => [
                'baru' => 1, 'diproses' => 0, 'menunggu_info' => 0,
                'selesai' => 0, 'dialihkan' => 0, 'semua_aktif' => 1, 'selesai_bulan_ini' => 0,
            ],
            'documentTypes' => [['id' => 7, 'name' => 'Surat Tugas Uji']],
            'targetUnitLabel' => 'Staff TU Jurusan TIK',
            'tab' => 'semua_aktif',
            'search' => 'Budi',
            'docType' => '7',
            'pagination' => ['page' => 2, 'per_page' => 10, 'total' => 15, 'total_pages' => 2],
        ]);

        if (!str_contains($html, 'doc_type=7')) {
            throw new RuntimeException('Link tab tidak mempertahankan filter doc_type=7.');
        }
        if (!str_contains($html, 'Surat Tugas Uji')) {
            throw new RuntimeException('Dropdown doc_type tidak memuat opsi dinamis dari $documentTypes.');
        }
        if (str_contains($html, 'Ditujukan ke: Admin Prodi')) {
            throw new RuntimeException('Label "Ditujukan ke" masih hardcoded "Admin Prodi".');
        }
        if (!str_contains($html, 'Unit Saya') || !str_contains($html, 'Semua di Jurusan') || !str_contains($html, 'Staff TU Jurusan TIK')) {
            throw new RuntimeException('Filter interaktif unit tujuan harus menampilkan "Unit Saya", "Semua di Jurusan", dan label unit aktual.');
        }
        if (!str_contains($html, 'dari 15 permintaan') || !str_contains($html, 'page=1')) {
            throw new RuntimeException('Paginasi nyata tidak ter-render pada view index Permintaan Dosen.');
        }
    }

    public function testPermintaanDosenDetailViewDynamicDatesRejectionHeadingExtensionBadgeAndNoDuplicateBreadcrumb(): void {
        $render = static function (array $vars): string {
            extract($vars);
            ob_start();
            include BASE_PATH . '/app/Views/staff/permintaan-dosen/detail.php';
            return ob_get_clean() ?: '';
        };

        $tz = new \DateTimeZone('Asia/Jakarta');
        $neededByDate = (new \DateTimeImmutable('today', $tz))->modify('+3 days')->format('Y-m-d');

        $htmlRejectedByTu = $render([
            'item' => [
                'id' => 55, 'request_code' => 'PMT-2026-0055', 'title' => 'Surat Tugas',
                'status' => 'dialihkan', 'assigned_staff_id' => 2, 'cancel_reason' => 'Berkas kurang',
                'created_at' => '2026-03-10 10:20:00', 'needed_by' => $neededByDate,
                'requester_name' => 'Dr. Rina', 'requester_unit' => 'TI',
                'attachments' => [
                    ['file_name' => 'proposal.docx', 'file_size' => 20480, 'file_path' => 'uploads/proposal.docx'],
                ],
            ],
            'requestId' => '55',
            'user' => ['name' => 'Staff TU'],
        ]);

        if (str_contains($htmlRejectedByTu, 'breadcrumb-nav')) {
            throw new RuntimeException('Breadcrumb manual duplikat (breadcrumb-nav) masih ada di detail.php.');
        }
        if (str_contains($htmlRejectedByTu, '7 hari lagi')) {
            throw new RuntimeException('detail.php masih menampilkan hardcoded "7 hari lagi".');
        }
        if (str_contains($htmlRejectedByTu, '3 hari lagi')) {
            throw new RuntimeException('detail.php harus menyembunyikan hitung mundur (3 hari lagi) pada tiket berstatus final.');
        }

        $htmlActive = $render([
            'item' => [
                'id' => 57, 'request_code' => 'PMT-2026-0057', 'title' => 'Surat Tugas Aktif',
                'status' => 'baru', 'created_at' => '2026-03-10 10:20:00', 'needed_by' => $neededByDate,
                'requester_name' => 'Dr. Rina', 'requester_unit' => 'TI', 'attachments' => [],
            ],
            'requestId' => '57',
            'user' => ['name' => 'Staff TU'],
        ]);
        if (!str_contains($htmlActive, '3 hari lagi')) {
            throw new RuntimeException('detail.php harus menghitung sisa hari needed_by secara dinamis (3 hari lagi) pada tiket aktif.');
        }
        if (str_contains($htmlRejectedByTu, '5 Nov 2026, 08.40') || str_contains($htmlRejectedByTu, '8 Nov 2026, 09.15')) {
            throw new RuntimeException('detail.php masih menampilkan timestamp stepper hardcoded.');
        }
        if (!str_contains($htmlRejectedByTu, 'Ditolak oleh Staff TU')) {
            throw new RuntimeException('detail.php harus menampilkan tajuk "Ditolak oleh Staff TU" saat ditolak TU.');
        }
        if (!str_contains($htmlRejectedByTu, 'DOCX') || str_contains($htmlRejectedByTu, '>XLSX<')) {
            throw new RuntimeException('Badge ekstensi lampiran harus menampilkan DOCX bukan hardcoded XLSX.');
        }

        // Kasus dibatalkan dosen sendiri (assigned_staff_id null)
        $htmlCancelledByDosen = $render([
            'item' => [
                'id' => 56, 'request_code' => 'PMT-2026-0056', 'title' => 'Surat Tugas',
                'status' => 'dialihkan', 'assigned_staff_id' => null, 'cancel_reason' => 'Batal acara',
                'created_at' => '2026-03-10 10:20:00', 'needed_by' => $neededByDate,
                'requester_name' => 'Dr. Rina', 'requester_unit' => 'TI',
                'attachments' => [],
            ],
            'requestId' => '56',
            'user' => ['name' => 'Staff TU'],
        ]);
        if (!str_contains($htmlCancelledByDosen, 'Dibatalkan oleh Dosen Pemohon')) {
            throw new RuntimeException('detail.php harus menampilkan "Dibatalkan oleh Dosen Pemohon" saat dibatalkan oleh dosen.');
        }
    }
}
