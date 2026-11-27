<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentTemplate;
use App\Models\Submission;
use Core\Database;
use RuntimeException;

/**
 * Test Suite untuk Komponen Aturan Pengeditan Dinamis Berbasis Database & Stepper Alur Dokumen
 */
class MahasiswaTemplateDetailRulesAndStepperTest {
    private DocumentTemplate $templateModel;
    private Submission $submissionModel;

    private const FORBIDDEN_HARDCODED_STRINGS = [
        'Nama, NIM, dan program studi pemohon',
        'Nama perusahaan/instansi mitra dan kota tujuan magang',
        'Rentang periode tanggal pelaksanaan magang',
        'Tanggal pembuatan surat pengantar',
        'Kop surat kementerian, logo kampus, dan pembatas resmi institusi',
        'Susunan struktur paragraf permohonan dan klausul penutup baku',
        'Diisi otomatis oleh sistem TU setelah disetujui',
        'Terisi tanda tangan digital saat Ketua Prodi menyetujui',
        'Terisi tanda tangan digital saat Ketua Jurusan menyetujui',
        'QR code kriptografis untuk validasi publik di SIGNET',
    ];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->templateModel = new DocumentTemplate();
        $this->submissionModel = new Submission();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testRulesCardRendersDatabaseRulesForRecLombaTemplate',
            'testRulesCardRendersDatabaseRulesForSbmTandaTanganMandiriTemplate',
            'testRulesCardNoticeBoxFollowsLingkupPemeriksaanAndJenisDokumen',
            'testRulesCardHidesEmptySectionsWithoutHardcodedFallback',
            'testFlowCardRendersDynamicStepperFromApprovalRoutes',
            'testFlowCardHandlesDirectToLecturerAndFallbackApprovalFlows',
            'testStepperConnectorLinesAndResponsiveGridStyles',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function renderDetailView(array $data = []): string {
        $template = $data['template'] ?? [
            'id'                  => 1,
            'name'                => 'Surat Pengantar Magang - D4 Teknik Informatika',
            'document_type_id'    => 2,
            'type_name'           => 'Surat Pengantar Magang — TI',
            'type_category'       => 'pejabat',
            'review_scope'        => 'prodi',
            'version'             => 'v1.0',
            'unit_name'           => 'Teknik Informatika',
            'file_path'           => 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            'file_name'           => 'template_pengantar_magang_prodi_TI.pdf',
            'file_size_kb'        => 4,
            'updated_at'          => '2026-11-24 08:00:00',
            'editable_rules'      => ['Nama, NIM, dan program studi', 'Tanggal surat'],
            'restricted_rules'    => ['Kop surat resmi dan logo PNJ'],
            'format_rules'        => ['Times New Roman 12 • Kertas A4'],
            'system_placeholders' => ['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}', '{{qr_verifikasi}}'],
        ];

        $approvalRoutes = $data['approvalRoutes'] ?? [
            [
                'step_order'  => 1,
                'role_type'   => 'penandatangan',
                'role_label'  => 'Kaprodi',
                'action_type' => 'sign',
            ],
            [
                'step_order'  => 2,
                'role_type'   => 'penandatangan',
                'role_label'  => 'Kajur',
                'action_type' => 'sign',
            ],
        ];

        $routeSteps = $data['routeSteps'] ?? [
            ['label' => 'Diperiksa TU', 'sub' => 'Admin Prodi TI',     'type' => 'current', 'badge' => 'Periksa'],
            ['label' => 'Kaprodi',      'sub' => 'Teknik Informatika', 'type' => 'pending', 'badge' => 'Tanda Tangan'],
            ['label' => 'Kajur',        'sub' => 'JTIK',               'type' => 'pending', 'badge' => 'Tanda Tangan'],
            ['label' => 'Selesai',      'sub' => 'Dokumen dapat diunduh', 'type' => 'end',  'badge' => null],
        ];

        ob_start();
        extract([
            'template'       => $template,
            'approvalRoutes' => $approvalRoutes,
            'routeSteps'     => $routeSteps,
        ]);
        include BASE_PATH . '/app/Views/mahasiswa/templates/detail.php';
        return ob_get_clean() ?: '';
    }

    private function assertNoHardcodedInternshipTexts(string $html, string $context): void {
        foreach (self::FORBIDDEN_HARDCODED_STRINGS as $forbidden) {
            if (str_contains($html, $forbidden)) {
                throw new RuntimeException("{$context} masih mengandung teks hardcoded yang harus dihapus: '{$forbidden}'.");
            }
        }
    }

    private function loadAndRenderTemplateFromDb(int $templateId): string {
        $detail = $this->templateModel->getDetailsById($templateId, 2);
        if (!$detail) {
            throw new RuntimeException("Template ID {$templateId} tidak ditemukan untuk Mahasiswa TI.");
        }
        $approvalRoutes = $this->submissionModel->getDefaultApprovalRoutes((int) $detail['document_type_id']);
        $routeSteps = $this->submissionModel->getDefaultRouteStepsForDisplay((int) $detail['document_type_id'], $detail);

        return $this->renderDetailView([
            'template'       => $detail,
            'approvalRoutes' => $approvalRoutes,
            'routeSteps'     => $routeSteps,
        ]);
    }

    private function extractEditingRulesCardHtml(string $html): string {
        $start = strpos($html, 'data-section="editing-rules"');
        $end = strpos($html, 'Alur Dokumen');
        if ($start === false || $end === false || $end <= $start) {
            throw new RuntimeException('Kartu Aturan Pengeditan tidak ditemukan pada hasil render detail template.');
        }
        return substr($html, $start, $end - $start);
    }

    /**
     * REC-LOMBA (ID 7) merender seluruh aturan dari database tanpa teks magang hardcoded,
     * menampilkan badge penanda sistem dari DB (+ label jabatan Kajur dari approval_routes),
     * serta kotak catatan kuning menyebut admin jurusan.
     */
    public function testRulesCardRendersDatabaseRulesForRecLombaTemplate(): void {
        $html = $this->loadAndRenderTemplateFromDb(7);
        $rulesCardHtml = $this->extractEditingRulesCardHtml($html);

        $this->assertNoHardcodedInternshipTexts($html, 'REC-LOMBA (ID 7)');

        foreach ([
            'Aturan Pengeditan',
            'BOLEH DIUBAH',
            'icon_check_green.svg',
            'Nama, NIM, dan program studi peserta',
            'Nama kompetisi, penyelenggara, dan tanggal pelaksanaan',
            'Judul karya atau kategori lomba',
            'JANGAN DIUBAH',
            'icon_ban_red.svg',
            'Kop surat resmi dan logo PNJ',
            'Susunan paragraf rekomendasi pimpinan',
            'Blok tanda tangan Kajur dan penanda sistem',
            'PENANDA SISTEM',
            '{{nomor_surat}}',
            '{{ttd_kajur}}',
            '{{qr_verifikasi}}',
            'Format Standar',
            'Times New Roman 12 • Kertas A4',
            'Simpan dan unggah dalam format PDF maksimal 5 MB',
            'icon_warning_note.svg',
            'admin jurusan',
        ] as $expected) {
            if (!str_contains($rulesCardHtml, $expected)) {
                throw new RuntimeException("REC-LOMBA (ID 7) harus menampilkan '{$expected}' pada kartu Aturan Pengeditan.");
            }
        }

        if (!preg_match('/\{\{ttd_kajur\}\}<\/code>\s*<span[^>]*>\s*Kajur\s*<\/span>/i', $rulesCardHtml)) {
            throw new RuntimeException('PENANDA SISTEM REC-LOMBA harus menampilkan label jabatan Kajur dari approval_routes di samping {{ttd_kajur}}.');
        }
        if (str_contains($rulesCardHtml, '{{ttd_kaprodi}}')) {
            throw new RuntimeException('REC-LOMBA (ID 7) tidak boleh menampilkan penanda {{ttd_kaprodi}}.');
        }
        if (str_contains(strtolower($rulesCardHtml), 'admin prodi')) {
            throw new RuntimeException('REC-LOMBA (ID 7) ber-review_scope jurusan tidak boleh menyebut admin prodi.');
        }
    }

    /**
     * SBM-01 (ID 10) merender aturan bebas pustaka mandiri dari database, hanya menampilkan
     * penanda {{ttd_saya}} dan {{qr_verifikasi}}, dan menyembunyikan kotak catatan kuning.
     */
    public function testRulesCardRendersDatabaseRulesForSbmTandaTanganMandiriTemplate(): void {
        $html = $this->loadAndRenderTemplateFromDb(10);
        $rulesCardHtml = $this->extractEditingRulesCardHtml($html);

        $this->assertNoHardcodedInternshipTexts($html, 'SBM-01 (ID 10)');

        foreach ([
            'BOLEH DIUBAH',
            'Nama lengkap, NIM, dan program studi',
            'Tanggal pernyataan bebas pustaka',
            'JANGAN DIUBAH',
            'Kop dan judul surat pernyataan',
            'Isi pernyataan bebas pinjaman perpustakaan',
            'Penanda tanda tangan mandiri dan QR verifikasi',
            'PENANDA SISTEM',
            '{{ttd_saya}}',
            '{{qr_verifikasi}}',
            'Format Standar',
            'Times New Roman 12 • Kertas A4',
            'Simpan dan unggah dalam format PDF maksimal 5 MB',
        ] as $expected) {
            if (!str_contains($rulesCardHtml, $expected)) {
                throw new RuntimeException("SBM-01 (ID 10) harus menampilkan '{$expected}' pada kartu Aturan Pengeditan.");
            }
        }

        foreach (['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}', 'icon_warning_note.svg', 'admin prodi', 'admin jurusan'] as $forbidden) {
            if (str_contains(strtolower($rulesCardHtml), strtolower($forbidden))) {
                throw new RuntimeException("SBM-01 (ID 10) tidak boleh menampilkan '{$forbidden}' pada kartu Aturan Pengeditan.");
            }
        }
    }

    /**
     * Kotak catatan kuning hanya muncul untuk jalur pemeriksaan TU (prodi -> admin prodi,
     * jurusan -> admin jurusan) dan disembunyikan untuk langsung_dosen, tanda_tangan_mandiri, serta review_scope = none.
     */
    public function testRulesCardNoticeBoxFollowsLingkupPemeriksaanAndJenisDokumen(): void {
        // 1. SP-MAGANG-TI (ID 1): pejabat + review_scope = prodi -> menampilkan admin prodi
        $magangHtml = $this->loadAndRenderTemplateFromDb(1);
        $magangRulesHtml = $this->extractEditingRulesCardHtml($magangHtml);
        $this->assertNoHardcodedInternshipTexts($magangHtml, 'SP-MAGANG-TI (ID 1)');
        if (!str_contains($magangRulesHtml, 'icon_warning_note.svg') || !str_contains($magangRulesHtml, 'admin prodi')) {
            throw new RuntimeException('SP-MAGANG-TI (review_scope=prodi) harus menampilkan kotak catatan kuning dengan teks admin prodi.');
        }
        if (str_contains(strtolower($magangRulesHtml), 'admin jurusan')) {
            throw new RuntimeException('SP-MAGANG-TI (review_scope=prodi) tidak boleh menyebut admin jurusan.');
        }
        if (!preg_match('/\{\{ttd_kaprodi\}\}<\/code>\s*<span[^>]*>\s*Kaprodi\s*<\/span>/i', $magangRulesHtml)
            || !preg_match('/\{\{ttd_kajur\}\}<\/code>\s*<span[^>]*>\s*Kajur\s*<\/span>/i', $magangRulesHtml)
        ) {
            throw new RuntimeException('PENANDA SISTEM SP-MAGANG-TI harus menampilkan label jabatan Kaprodi dan Kajur dari approval_routes.');
        }

        // 2. ACC-TA (ID 9): langsung_dosen -> kotak catatan kuning disembunyikan; penanda {{ttd_dosen}} tampil dengan label Dosen Pembimbing
        $taHtml = $this->loadAndRenderTemplateFromDb(9);
        $taRulesHtml = $this->extractEditingRulesCardHtml($taHtml);
        $this->assertNoHardcodedInternshipTexts($taHtml, 'ACC-TA (ID 9)');
        if (str_contains($taRulesHtml, 'icon_warning_note.svg') || str_contains(strtolower($taRulesHtml), 'admin prodi') || str_contains(strtolower($taRulesHtml), 'admin jurusan')) {
            throw new RuntimeException('ACC-TA (langsung_dosen) tidak boleh menampilkan kotak catatan kuning TU.');
        }
        if (!preg_match('/\{\{ttd_dosen\}\}<\/code>\s*<span[^>]*>\s*Dosen Pembimbing\s*<\/span>/i', $taRulesHtml)) {
            throw new RuntimeException('ACC-TA harus menampilkan token {{ttd_dosen}} beserta label jabatan Dosen Pembimbing dari approval_routes.');
        }

        // 3. pejabat + review_scope = none -> kotak catatan kuning disembunyikan
        $noneScopeHtml = $this->renderDetailView([
            'template' => [
                'id'                  => 50,
                'name'                => 'Surat Langsung Pejabat Tanpa TU',
                'document_type_id'    => 50,
                'type_category'       => 'pejabat',
                'review_scope'        => 'none',
                'version'             => 'v1.0',
                'unit_name'           => 'Teknik Informatika',
                'file_path'           => 'storage/templates/template_surat_aktif_jtik.pdf',
                'file_name'           => 'template_surat_aktif_jtik.pdf',
                'editable_rules'      => ['Isi data pemohon'],
                'restricted_rules'    => [],
                'format_rules'        => [],
                'system_placeholders' => ['{{ttd_dosen}}', '{{ttd_kajur}}'],
            ],
            'approvalRoutes' => [
                ['step_order' => 1, 'role_type' => 'verifikator', 'role_label' => 'Dosen Wali', 'action_type' => 'verify'],
                ['step_order' => 2, 'role_type' => 'penandatangan', 'role_label' => 'Dosen Pembimbing', 'action_type' => 'sign'],
                ['step_order' => 3, 'role_type' => 'penandatangan', 'role_label' => 'Kajur', 'action_type' => 'sign'],
            ],
        ]);
        $noneScopeRulesHtml = $this->extractEditingRulesCardHtml($noneScopeHtml);
        if (str_contains($noneScopeRulesHtml, 'icon_warning_note.svg') || str_contains(strtolower($noneScopeRulesHtml), 'admin prodi') || str_contains(strtolower($noneScopeRulesHtml), 'admin jurusan')) {
            throw new RuntimeException('Template dengan review_scope=none tidak boleh menampilkan kotak catatan kuning TU.');
        }
        if (!preg_match('/\{\{ttd_dosen\}\}<\/code>\s*<span[^>]*>\s*Dosen Pembimbing\s*<\/span>/i', $noneScopeRulesHtml)
            || str_contains($noneScopeRulesHtml, 'Dosen Wali')
        ) {
            throw new RuntimeException('Penanda tanda tangan hanya boleh mencocokkan label jabatan penandatangan (action_type=sign), bukan verifikator ACC.');
        }
    }

    /**
     * Bila seluruh atau sebagian kolom aturan kosong di database, seksi terkait disembunyikan
     * tanpa menampilkan fallback teks magang hardcoded.
     */
    public function testRulesCardHidesEmptySectionsWithoutHardcodedFallback(): void {
        $emptyHtml = $this->renderDetailView([
            'template' => [
                'id'                  => 77,
                'name'                => 'Template Tanpa Aturan',
                'document_type_id'    => 77,
                'type_category'       => 'pejabat',
                'review_scope'        => 'none',
                'version'             => 'v1.0',
                'unit_name'           => 'Teknik Informatika',
                'file_path'           => 'storage/templates/template_bebas_pustaka_mandiri.pdf',
                'file_name'           => 'template_bebas_pustaka_mandiri.pdf',
                'editable_rules'      => [],
                'restricted_rules'    => [],
                'format_rules'        => [],
                'system_placeholders' => [],
            ],
            'approvalRoutes' => [],
        ]);
        $emptyRulesHtml = $this->extractEditingRulesCardHtml($emptyHtml);

        $this->assertNoHardcodedInternshipTexts($emptyHtml, 'Kasus aturan kosong');

        foreach (['BOLEH DIUBAH', 'JANGAN DIUBAH', 'PENANDA SISTEM', 'Format Standar', 'icon_warning_note.svg'] as $hiddenSection) {
            if (str_contains($emptyRulesHtml, $hiddenSection)) {
                throw new RuntimeException("Seksi '{$hiddenSection}' harus disembunyikan saat datanya kosong di database.");
            }
        }

        // Kasus parsial: hanya editable_rules terisi
        $partialHtml = $this->renderDetailView([
            'template' => [
                'id'                  => 78,
                'name'                => 'Template Aturan Parsial',
                'document_type_id'    => 78,
                'type_category'       => 'pejabat',
                'review_scope'        => 'none',
                'version'             => 'v1.0',
                'unit_name'           => 'Teknik Informatika',
                'file_path'           => 'storage/templates/template_bebas_pustaka_mandiri.pdf',
                'file_name'           => 'template_bebas_pustaka_mandiri.pdf',
                'editable_rules'      => ['Hanya nama pemohon yang boleh diubah'],
                'restricted_rules'    => [],
                'format_rules'        => [],
                'system_placeholders' => [],
            ],
            'approvalRoutes' => [],
        ]);
        $partialRulesHtml = $this->extractEditingRulesCardHtml($partialHtml);

        if (!str_contains($partialRulesHtml, 'BOLEH DIUBAH') || !str_contains($partialRulesHtml, 'Hanya nama pemohon yang boleh diubah')) {
            throw new RuntimeException('Seksi BOLEH DIUBAH harus tampil ketika editable_rules berisi data.');
        }
        foreach (['JANGAN DIUBAH', 'PENANDA SISTEM', 'Format Standar'] as $hiddenSection) {
            if (str_contains($partialRulesHtml, $hiddenSection)) {
                throw new RuntimeException("Seksi '{$hiddenSection}' harus tetap disembunyikan pada kasus parsial.");
            }
        }
    }

    /**
     * Uji Stepper Alur Dokumen Dinamis Terhubung ke Rute Persetujuan
     */
    public function testFlowCardRendersDynamicStepperFromApprovalRoutes(): void {
        $customRouteSteps = [
            ['label' => 'Diperiksa TU', 'sub' => 'Admin Prodi TI', 'badge' => 'Periksa'],
            ['label' => 'Dosen Pembimbing', 'sub' => 'Dosen Pembimbing Akademik', 'badge' => 'Verifikasi'],
            ['label' => 'Ketua Jurusan', 'sub' => 'Jurusan TIK', 'badge' => 'Tanda Tangan'],
            ['label' => 'Selesai', 'sub' => 'Dokumen dapat diunduh', 'badge' => null],
        ];

        $html = $this->renderDetailView([
            'routeSteps' => $customRouteSteps,
        ]);

        if (!str_contains($html, 'Alur Dokumen')) {
            throw new RuntimeException("Header 'Alur Dokumen' tidak ditemukan.");
        }
        if (!str_contains($html, 'Diajukan') || !str_contains($html, 'Anda')) {
            throw new RuntimeException("Tahap 1 'Diajukan (Anda)' tidak ditemukan.");
        }
        if (!str_contains($html, 'Diperiksa TU') || !str_contains($html, 'Periksa')) {
            throw new RuntimeException("Tahap Diperiksa TU dengan badge Periksa tidak ditemukan.");
        }
        if (!str_contains($html, 'Dosen Pembimbing') || !str_contains($html, 'Verifikasi')) {
            throw new RuntimeException("Tahap dinamis Dosen Pembimbing dengan badge Verifikasi tidak ditemukan.");
        }
        if (!str_contains($html, 'Ketua Jurusan') || !str_contains($html, 'Tanda Tangan')) {
            throw new RuntimeException("Tahap dinamis Ketua Jurusan dengan badge Tanda Tangan tidak ditemukan.");
        }
        if (!str_contains($html, 'Selesai') || !str_contains($html, 'Dokumen dapat diunduh')) {
            throw new RuntimeException("Tahap akhir Selesai tidak ditemukan.");
        }
    }

    /**
     * Uji Stepper untuk Rute Langsung Dosen atau Mandiri
     */
    public function testFlowCardHandlesDirectToLecturerAndFallbackApprovalFlows(): void {
        $directSteps = [
            ['label' => 'Dosen Tujuan', 'sub' => 'Menunggu pemilihan dosen', 'badge' => 'Tanda Tangan'],
            ['label' => 'Selesai',      'sub' => 'Dokumen dapat diunduh',     'badge' => null],
        ];

        $html = $this->renderDetailView([
            'routeSteps' => $directSteps,
        ]);

        if (!str_contains($html, 'Diajukan') || !str_contains($html, 'Dosen Tujuan') || !str_contains($html, 'Selesai')) {
            throw new RuntimeException("Tahap dinamis langsung dosen tidak ter-render dengan benar.");
        }
    }

    /**
     * Uji Garis Penghubung Stepper & Responsivitas Layout
     */
    public function testStepperConnectorLinesAndResponsiveGridStyles(): void {
        $html = $this->renderDetailView();

        if (!str_contains($html, 'figma-stepper-line')) {
            throw new RuntimeException("Elemen figma-stepper-line tidak ditemukan untuk menghubungkan nomor urut stepper.");
        }
        if (!str_contains($html, 'detail-bottom-grid')) {
            throw new RuntimeException("Class container detail-bottom-grid tidak ditemukan.");
        }
    }
}
