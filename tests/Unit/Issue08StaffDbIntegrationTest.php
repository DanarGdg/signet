<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Archive;
use App\Models\DocumentTemplate;
use App\Models\Position;
use Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class Issue08StaffDbIntegrationTest {
    private PDO $db;

    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testArchiveViewRendersActualCancelReasonNoStaticTabFallbacksAndServerPagination',
            'testArchiveModelSupportsLimitOffsetPaginationAndCount',
            'testTemplateCatalogViewDisplaysDynamicCountPaginationAndUnitName',
            'testDocumentTemplateModelSupportsPaginatedStaffTemplates',
            'testPermintaanDosenIndexComputesUrgencyFromNeededByAndRemovesInlineDefaults',
            'testStaffQueueDetailRemovesFictionalOfficialFallbacksAndPreservesDosenPembimbing',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function renderView(string $relativePath, array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/' . $relativePath;
        return ob_get_clean() ?: '';
    }

    public function testArchiveViewRendersActualCancelReasonNoStaticTabFallbacksAndServerPagination(): void {
        $customReason = 'Berkas lampiran tidak terbaca oleh Staff TU';
        $html = $this->renderView('app/Views/staff/archive/index.php', [
            'archives' => [
                [
                    'id'             => 101,
                    'letter_number'  => '010/UN27/TU/2026',
                    'title'          => 'Surat Keterangan Lulus',
                    'category'       => 'Akademik',
                    'creator_name'   => 'Andi Pratama',
                    'creator_role'   => 'Mahasiswa - TI',
                    'checked_by'     => 'Staff TU',
                    'signers'        => ['Kajur'],
                    'published_at'   => '10 Nov 2026',
                    'status'         => 'dibatalkan',
                    'cancel_reason'  => $customReason,
                    'has_action_btn' => false,
                ],
            ],
            'counts' => [
                'total_surat'  => 15,
                'bulan_ini'    => 3,
                'menunggu_ttd' => 2,
                'dibatalkan'   => 1,
                // sengaja kosongkan tab_* untuk menguji fallback tidak memakai 8/6
            ],
            'tab'        => 'semua',
            'search'     => '',
            'year'       => '2026',
            'docType'    => 'semua',
            'prodi'      => 'semua',
            'pagination' => [
                'page'        => 2,
                'per_page'    => 10,
                'total'       => 15,
                'total_pages' => 2,
            ],
        ]);

        if (str_contains($html, 'Pemohon mengajukan ulang')) {
            throw new RuntimeException("Teks statis 'Pemohon mengajukan ulang' masih ada di view Buku Besar Arsip.");
        }
        if (!str_contains($html, $customReason)) {
            throw new RuntimeException("Nilai cancel_reason aktual tidak dirender di view Buku Besar Arsip.");
        }
        if (preg_match('/Menunggu TTD<\/span>\s*<span[^>]*>\s*8\s*<\/span>/s', $html)) {
            throw new RuntimeException("Fallback angka tab statis '8' masih muncul saat counts tab kosong.");
        }
        if (str_contains($html, '>22</span>')) {
            throw new RuntimeException("Paginasi statis halaman '22' masih muncul di Buku Besar Arsip.");
        }
        if (!str_contains($html, 'Menampilkan 1 dari 15 dokumen') && !str_contains($html, 'Menampilkan 11–15 dari 15 dokumen') && !str_contains($html, 'dari 15 dokumen')) {
            throw new RuntimeException("Ringkasan paginasi server tidak menampilkan total 15 dokumen.");
        }
        if (!str_contains($html, 'page=1')) {
            throw new RuntimeException("Tautan paginasi server ke halaman 1 tidak ditemukan.");
        }
    }

    public function testArchiveModelSupportsLimitOffsetPaginationAndCount(): void {
        $model = new Archive();
        if (!method_exists($model, 'countArchives')) {
            throw new RuntimeException("Archive::countArchives() belum diimplementasikan.");
        }
        $total = $model->countArchives('semua', '', 'semua', 'semua', 'semua');
        $all = $model->getArchives('semua', '', 'semua', 'semua', 'semua');
        if ($total !== count($all)) {
            throw new RuntimeException("countArchives() ({$total}) tidak sama dengan jumlah total getArchives() (" . count($all) . ").");
        }
        if ($total >= 2) {
            $page1 = $model->getArchives('semua', '', 'semua', 'semua', 'semua', 1, 0);
            $page2 = $model->getArchives('semua', '', 'semua', 'semua', 'semua', 1, 1);
            if (count($page1) !== 1 || count($page2) !== 1) {
                throw new RuntimeException("Limit/offset pagination pada Archive::getArchives() tidak mengembalikan jumlah baris yang sesuai.");
            }
            if ($page1[0]['id'] === $page2[0]['id']) {
                throw new RuntimeException("Halaman 1 dan halaman 2 mengembalikan dokumen yang sama.");
            }
        }
    }

    public function testTemplateCatalogViewDisplaysDynamicCountPaginationAndUnitName(): void {
        $unitName = 'Program Studi Teknik Multimedia Digital';
        $html = $this->renderView('app/Views/staff/templates/index.php', [
            'templates' => [
                [
                    'id'                   => 1,
                    'name'                 => 'Surat Keterangan Aktif',
                    'file_name'            => 'sk_aktif.docx',
                    'version'              => 'v1.0',
                    'category_badge'       => 'Akademik',
                    'placeholders_count'   => 3,
                    'updated_at_formatted' => '20 Nov 2026',
                    'uploader_name'        => 'Staff TU TMD',
                ],
            ],
            'search'     => '',
            'category'   => 'Semua',
            'unitName'   => $unitName,
            'pagination' => [
                'page'        => 1,
                'per_page'    => 10,
                'total'       => 14,
                'total_pages' => 2,
            ],
        ]);

        if (str_contains($html, 'Menampilkan 5 dari 5 dokumen')) {
            throw new RuntimeException("Jumlah templat statis 'Menampilkan 5 dari 5 dokumen' masih ada.");
        }
        if (!str_contains($html, 'Menampilkan 1 dari 14 template')) {
            throw new RuntimeException("Jumlah templat dinamis 'Menampilkan 1 dari 14 template' tidak ditemukan.");
        }
        if (str_contains($html, 'Jurusan Teknik Informatika dan Komputer')) {
            throw new RuntimeException("Nama unit akademik hardcoded 'Jurusan Teknik Informatika dan Komputer' masih ada.");
        }
        if (!str_contains($html, $unitName)) {
            throw new RuntimeException("Nama Unit Akademik '{$unitName}' tidak ditampilkan.");
        }
        if (!str_contains($html, 'page=2')) {
            throw new RuntimeException("Tautan paginasi fungsional ke halaman 2 tidak ditemukan.");
        }
    }

    public function testDocumentTemplateModelSupportsPaginatedStaffTemplates(): void {
        $model = new DocumentTemplate();
        if (!method_exists($model, 'getStaffTemplatesPaginated')) {
            throw new RuntimeException("DocumentTemplate::getStaffTemplatesPaginated() belum diimplementasikan.");
        }
        $res = $model->getStaffTemplatesPaginated(null, null, null, 1, 2);
        if (!isset($res['items'], $res['total'], $res['total_pages'], $res['page'])) {
            throw new RuntimeException("Format kembalian getStaffTemplatesPaginated() tidak lengkap.");
        }
        if ($res['total'] >= 2 && count($res['items']) !== 2) {
            throw new RuntimeException("Paginasi perPage=2 tidak membatasi jumlah item.");
        }

        $html = $this->renderView('app/Views/staff/templates/index.php', [
            'templates'  => $res['items'],
            'search'     => '',
            'category'   => 'Semua',
            'unitName'   => 'Jurusan Teknik Informatika dan Komputer',
            'pagination' => $res,
        ]);

        if (stripos($html, 'Baru diperbarui') !== false || str_contains($html, 'badge-new-updated')) {
            throw new RuntimeException("Render /staff/templates dengan data DB nyata tidak boleh memuat badge 'Baru diperbarui'.");
        }
        foreach (['VERSI', 'PENANDA', 'DIPERBARUI', 'AKSI', 'Unduh', 'Unggah Versi Baru'] as $expected) {
            if (!str_contains($html, $expected)) {
                throw new RuntimeException("Render /staff/templates dengan data DB nyata harus mempertahankan '{$expected}'.");
            }
        }
    }

    public function testPermintaanDosenIndexComputesUrgencyFromNeededByAndRemovesInlineDefaults(): void {
        $urgentDate = date('Y-m-d', strtotime('+2 days'));
        $normalDate = date('Y-m-d', strtotime('+10 days'));

        $html = $this->renderView('app/Views/staff/permintaan-dosen/index.php', [
            'requests' => [
                [
                    // id=3 tapi needed_by 10 hari lagi -> TIDAK boleh mendesak!
                    'id'        => 3,
                    'title'     => 'Permintaan Non-Mendesak ID 3',
                    'needed_by' => $normalDate,
                    'status'    => 'baru',
                ],
                [
                    // id=99 tapi needed_by 2 hari lagi -> HARUS mendesak!
                    'id'        => 99,
                    'title'     => 'Permintaan Mendesak ID 99',
                    'needed_by' => $urgentDate,
                    'status'    => 'baru',
                ],
            ],
            'counts'  => [],
            'tab'     => 'semua_aktif',
            'search'  => '',
            'docType' => 'semua',
        ]);

        // Pastikan tidak ada nilai contoh inline
        foreach (['5 Nov 2026', '12 November 2026', 'undangan_kunjungan.pdf', 'Dr. Rina Kartika, M.Kom.', 'Teknik Informatika', 'PMT-2026-0803'] as $forbidden) {
            if (str_contains($html, $forbidden)) {
                throw new RuntimeException("Nilai default contoh inline '{$forbidden}' masih muncul di tabel Permintaan Dosen.");
            }
        }

        // Pastikan id=3 tidak mendapat warna mendesak (#E11D48) dan menampilkan 10 hari lagi
        if (!str_contains($html, '10 hari lagi')) {
            throw new RuntimeException("Selisih hari dinamis '10 hari lagi' tidak ditemukan.");
        }
        // Pastikan id=99 mendapat badge mendesak (2 hari lagi)
        if (!preg_match('/color:\s*#E11D48[^>]*>.*?2 hari lagi/s', $html)) {
            throw new RuntimeException("Selisih hari dinamis '2 hari lagi' tidak tampil dengan gaya mendesak (#E11D48).");
        }
        if (preg_match('/color:\s*#E11D48[^>]*>.*?10 hari lagi/s', $html)) {
            throw new RuntimeException("Tiket id=3 (10 hari lagi) tidak boleh ditandai mendesak (#E11D48).");
        }
    }

    public function testStaffQueueDetailRemovesFictionalOfficialFallbacksAndPreservesDosenPembimbing(): void {
        $baseData = [
            'document' => [
                'id'                 => 501,
                'title'              => 'Surat Keterangan Mahasiswa',
                'submission_code'    => 'SUB-2026-0501',
                'status'             => 'submitted',
                'document_type_name' => 'Surat Keterangan',
            ],
            'submitter' => [
                'name'               => 'Mahasiswa Uji',
                'nim'                => '2307412001',
                'academic_unit_name' => 'Teknik Informatika',
            ],
            'academicUnit' => ['id' => 2, 'name' => 'Teknik Informatika'],
            'positions'    => [],
            'lecturers'    => [],
            'backTab'      => 'waiting',
            'pdfUrl'       => '/uploads/test.pdf',
        ];

        $htmlWithSteps = $this->renderView('app/Views/staff/document-queue/detail.php', array_merge($baseData, [
            'steps' => [
                [
                    'role_label'    => 'Kaprodi',
                    'action_type'   => 'verify',
                    'status'        => 'pending',
                    'verifier_name' => null,
                ],
            ],
        ]));

        $htmlEmptySteps = $this->renderView('app/Views/staff/document-queue/detail.php', array_merge($baseData, [
            'steps' => [],
        ]));

        foreach ([$htmlWithSteps, $htmlEmptySteps] as $html) {
            foreach (['Bambang Warsuta', 'Dr. Hata Maulana', 'Kaprodi TI', 'Kajur JTIK'] as $fictional) {
                if (str_contains($html, $fictional)) {
                    throw new RuntimeException("Fallback nama pejabat fiktif '{$fictional}' masih ditemukan di halaman detail antrean Staff TU.");
                }
            }
        }

        // Pastikan peran fungsional 'Dosen' generik menggantikan 'Dosen Pembimbing' pada layanan posisi kustomisasi rute
        $posModel = new Position();
        $positions = $posModel->getPositionsForDocumentUnit(2);
        $names = array_column($positions, 'name');
        if (!in_array('Dosen', $names, true) || in_array('Dosen Pembimbing', $names, true)) {
            throw new RuntimeException("Peran fungsional 'Dosen' harus menggantikan 'Dosen Pembimbing' di Position::getPositionsForDocumentUnit().");
        }
    }
}
