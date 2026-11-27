<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentTemplate;
use App\Models\Submission;
use Core\Database;
use RuntimeException;
use Tests\Support\SeededTemplateRulesFixtures;

require_once dirname(__DIR__) . '/Support/SeededTemplateRulesFixtures.php';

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
            'testFlowCardSbm10RendersTandaTanganMandiriStepsChecklistAndActionButton',
            'testFlowCardRecLomba7RendersTuAndKajurStepsAndDynamicJurusanSubtitle',
            'testFlowCardDirectToLecturerAndOtherUnitsRenderDynamicSubtitlesAndNoFallback',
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
        $routeSteps = $this->submissionModel->getDefaultRouteStepsForDisplay((int) $detail['document_type_id'], $detail, 2);

        return $this->renderDetailView([
            'template'       => $detail,
            'approvalRoutes' => $approvalRoutes,
            'routeSteps'     => $routeSteps,
        ]);
    }

    private function extractDocumentFlowCardHtml(string $html): string {
        $start = strpos($html, 'data-section="document-flow"');
        if ($start === false) {
            throw new RuntimeException('Kartu Alur Dokumen (data-section="document-flow") tidak ditemukan pada hasil render detail template.');
        }
        return substr($html, $start);
    }

    /**
     * Mengekstrak daftar nomor urut pada lingkaran stepper serta memverifikasi node Selesai
     * menggunakan ikon checklist tanpa angka.
     *
     * @return string[]
     */
    private function extractNumberedCircleValues(string $flowCardHtml): array {
        $matches = [];
        preg_match_all('/<div class="figma-stepper-circle">\s*(\d+)\s*<\/div>/i', $flowCardHtml, $matches);
        return $matches[1] ?? [];
    }

    private function assertChecklistFinalStepWithoutNumber(string $flowCardHtml, string $context): void {
        if (!preg_match('/class="[^"]*figma-stepper-circle-done[^"]*"[^>]*>\s*<svg\b/i', $flowCardHtml)) {
            throw new RuntimeException("{$context}: node Selesai harus menampilkan lingkaran ikon checklist SVG tanpa angka.");
        }
        if (str_contains($flowCardHtml, 'Diajukan')) {
            throw new RuntimeException("{$context}: kartu Alur Dokumen tidak boleh menampilkan node 'Diajukan'.");
        }
    }

    private function extractEditingRulesCardHtml(string $html): string {
        $start = strpos($html, 'data-section="editing-rules"');
        $end = strpos($html, 'Alur Dokumen');
        if ($start === false || $end === false || $end <= $start) {
            throw new RuntimeException('Kartu Aturan Pengeditan tidak ditemukan pada hasil render detail template.');
        }
        return substr($html, $start, $end - $start);
    }

    private function assertTuNoticeBoxHidden(string $rulesCardHtml, string $context): void {
        foreach (['icon_warning_note.svg', 'admin prodi', 'admin jurusan'] as $forbidden) {
            if (str_contains(strtolower($rulesCardHtml), $forbidden)) {
                throw new RuntimeException("{$context} tidak boleh menampilkan kotak catatan kuning TU ('{$forbidden}').");
            }
        }
    }

    /**
     * @param string[] $expectedTokens
     */
    private function assertAllPresent(string $haystack, array $expectedTokens, string $context): void {
        foreach ($expectedTokens as $expected) {
            if (!str_contains($haystack, $expected)) {
                throw new RuntimeException("{$context} harus menampilkan '{$expected}' pada kartu Aturan Pengeditan.");
            }
        }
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

        $expected = array_merge(
            ['Aturan Pengeditan', 'BOLEH DIUBAH', 'icon_check_green.svg', 'JANGAN DIUBAH', 'icon_ban_red.svg', 'PENANDA SISTEM', 'Format Standar', 'icon_warning_note.svg', 'admin jurusan'],
            SeededTemplateRulesFixtures::REC_LOMBA['editable_rules'],
            SeededTemplateRulesFixtures::REC_LOMBA['restricted_rules'],
            SeededTemplateRulesFixtures::REC_LOMBA['format_rules'],
            SeededTemplateRulesFixtures::REC_LOMBA['system_placeholders']
        );
        $this->assertAllPresent($rulesCardHtml, $expected, 'REC-LOMBA (ID 7)');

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

        $expected = array_merge(
            ['BOLEH DIUBAH', 'JANGAN DIUBAH', 'PENANDA SISTEM', 'Format Standar'],
            SeededTemplateRulesFixtures::SBM_01['editable_rules'],
            SeededTemplateRulesFixtures::SBM_01['restricted_rules'],
            SeededTemplateRulesFixtures::SBM_01['format_rules'],
            SeededTemplateRulesFixtures::SBM_01['system_placeholders']
        );
        $this->assertAllPresent($rulesCardHtml, $expected, 'SBM-01 (ID 10)');

        foreach (['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}'] as $forbidden) {
            if (str_contains($rulesCardHtml, $forbidden)) {
                throw new RuntimeException("SBM-01 (ID 10) tidak boleh menampilkan '{$forbidden}' pada kartu Aturan Pengeditan.");
            }
        }
        $this->assertTuNoticeBoxHidden($rulesCardHtml, 'SBM-01 (ID 10)');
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
        $this->assertTuNoticeBoxHidden($taRulesHtml, 'ACC-TA (langsung_dosen)');
        if (!preg_match('/\{\{ttd_dosen\}\}<\/code>\s*<span[^>]*>\s*Dosen Pembimbing\s*<\/span>/i', $taRulesHtml)) {
            throw new RuntimeException('ACC-TA harus menampilkan token {{ttd_dosen}} beserta label jabatan Dosen Pembimbing dari approval_routes.');
        }

        // 3. pejabat + review_scope = none -> kotak catatan kuning disembunyikan; langkah verify tidak mengikat token ttd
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
                ['step_order' => 1, 'role_type' => 'penandatangan', 'role_label' => 'Dosen Wali', 'action_type' => 'verify'],
                ['step_order' => 2, 'role_type' => 'penandatangan', 'role_label' => 'Dosen Pembimbing', 'action_type' => 'sign'],
                ['step_order' => 3, 'role_type' => 'penandatangan', 'role_label' => 'Kajur', 'action_type' => 'sign'],
            ],
        ]);
        $noneScopeRulesHtml = $this->extractEditingRulesCardHtml($noneScopeHtml);
        $this->assertTuNoticeBoxHidden($noneScopeRulesHtml, 'Template review_scope=none');
        if (!preg_match('/\{\{ttd_dosen\}\}<\/code>\s*<span[^>]*>\s*Dosen Pembimbing\s*<\/span>/i', $noneScopeRulesHtml)
            || str_contains($noneScopeRulesHtml, 'Dosen Wali')
        ) {
            throw new RuntimeException('Penanda tanda tangan hanya boleh mencocokkan label jabatan dengan action_type=sign, bukan action_type=verify.');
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
     * /templates/10 (SBM-01: Surat Bebas Perpustakaan Mandiri) menampilkan:
     * - Alur: 1. Tanda Tangan Mandiri -> Selesai (ikon checklist tanpa angka)
     * - Tanpa Diajukan, Diperiksa TU, Kaprodi, atau Kajur
     * - Subjudul: "Tanda tangan mandiri oleh Anda"
     * - Header tetap menampilkan badge kategori, Versi, dan Diperbarui
     * - Tombol aksi utama mengarah ke /self-sign/create berlabel "Tandatangani Sendiri"
     */
    public function testFlowCardSbm10RendersTandaTanganMandiriStepsChecklistAndActionButton(): void {
        $html = $this->loadAndRenderTemplateFromDb(10);
        $flowCardHtml = $this->extractDocumentFlowCardHtml($html);

        $this->assertChecklistFinalStepWithoutNumber($flowCardHtml, 'SBM-01 (ID 10)');
        if ($this->extractNumberedCircleValues($flowCardHtml) !== ['1']) {
            throw new RuntimeException('SBM-01 (ID 10) harus hanya memiliki 1 langkah bernomor (1. Tanda Tangan Mandiri), didapat: ' . json_encode($this->extractNumberedCircleValues($flowCardHtml)));
        }
        foreach (['Alur Dokumen', 'Tanda tangan mandiri oleh Anda', 'Tanda Tangan Mandiri', 'Selesai'] as $expected) {
            if (!str_contains($flowCardHtml, $expected)) {
                throw new RuntimeException("SBM-01 (ID 10) harus menampilkan '{$expected}' pada kartu Alur Dokumen.");
            }
        }
        foreach (['Diajukan', 'Diperiksa TU', 'Kaprodi', 'Kajur', 'Prodi Jurusan', 'Sesuai pengaturan'] as $forbidden) {
            if (str_contains($flowCardHtml, $forbidden)) {
                throw new RuntimeException("SBM-01 (ID 10) tidak boleh menampilkan '{$forbidden}' pada kartu Alur Dokumen.");
            }
        }

        // Header badges tetap ada & tombol aksi utama mengarah ke /self-sign/create berlabel "Tandatangani Sendiri"
        foreach (['Akademik', 'Versi v1.0', 'Diperbarui'] as $badge) {
            if (!str_contains($html, $badge)) {
                throw new RuntimeException("Header SBM-01 (ID 10) harus mempertahankan badge '{$badge}'.");
            }
        }
        if (!preg_match('/<a\s+href="[^"]*\/self-sign\/create"[^>]*class="btn-detail-submit"[^>]*>.*?Tandatangani Sendiri.*?<\/a>/is', $html)) {
            throw new RuntimeException('Header SBM-01 (ID 10) harus menampilkan tombol "Tandatangani Sendiri" yang mengarah ke /self-sign/create.');
        }
        if (str_contains($html, 'Ajukan dengan Jenis Ini')) {
            throw new RuntimeException('Header SBM-01 (ID 10) tidak boleh menampilkan tombol "Ajukan dengan Jenis Ini".');
        }
    }

    /**
     * /templates/7 (REC-LOMBA: Surat Rekomendasi Lomba JTIK) menampilkan:
     * - Alur: 1. Diperiksa TU -> 2. Kajur -> Selesai (ikon checklist tanpa angka)
     * - Subjudul: "Sesuai pengaturan Jurusan Teknik Informatika dan Komputer" (tanpa "Prodi Jurusan")
     * - Tombol aksi utama tetap "Ajukan dengan Jenis Ini" -> /submissions/create?type=6
     */
    public function testFlowCardRecLomba7RendersTuAndKajurStepsAndDynamicJurusanSubtitle(): void {
        $html = $this->loadAndRenderTemplateFromDb(7);
        $flowCardHtml = $this->extractDocumentFlowCardHtml($html);

        $this->assertChecklistFinalStepWithoutNumber($flowCardHtml, 'REC-LOMBA (ID 7)');
        if ($this->extractNumberedCircleValues($flowCardHtml) !== ['1', '2']) {
            throw new RuntimeException('REC-LOMBA (ID 7) harus memiliki langkah bernomor [1, 2], didapat: ' . json_encode($this->extractNumberedCircleValues($flowCardHtml)));
        }
        foreach (['Sesuai pengaturan Jurusan Teknik Informatika dan Komputer', 'Diperiksa TU', 'Periksa', 'Kajur', 'Tanda Tangan', 'Selesai'] as $expected) {
            if (!str_contains($flowCardHtml, $expected)) {
                throw new RuntimeException("REC-LOMBA (ID 7) harus menampilkan '{$expected}' pada kartu Alur Dokumen.");
            }
        }
        foreach (['Diajukan', 'Kaprodi', 'Prodi Jurusan', 'Jurusan Jurusan'] as $forbidden) {
            if (str_contains($flowCardHtml, $forbidden)) {
                throw new RuntimeException("REC-LOMBA (ID 7) tidak boleh menampilkan '{$forbidden}' pada kartu Alur Dokumen.");
            }
        }

        foreach (['Kegiatan', 'Versi v1.0', 'Diperbarui'] as $badge) {
            if (!str_contains($html, $badge)) {
                throw new RuntimeException("Header REC-LOMBA (ID 7) harus mempertahankan badge '{$badge}'.");
            }
        }
        if (!preg_match('/<a\s+href="[^"]*\/submissions\/create\?type=6"[^>]*class="btn-detail-submit"[^>]*>.*?Ajukan dengan Jenis Ini.*?<\/a>/is', $html)) {
            throw new RuntimeException('Header REC-LOMBA (ID 7) harus mempertahankan tombol "Ajukan dengan Jenis Ini" menuju /submissions/create?type=6.');
        }
    }

    /**
     * Memverifikasi jalur langsung_dosen (ACC-TA ID 9), prodi (Magang TI ID 1),
     * template jurusan dengan review_scope=prodi (ACC-MBKM ID 8), dan kasus approval_routes kosong
     * tidak fallback ke Kaprodi -> Kajur dan tidak mengulang "Prodi Jurusan".
     */
    public function testFlowCardDirectToLecturerAndOtherUnitsRenderDynamicSubtitlesAndNoFallback(): void {
        // 1. ACC-TA (ID 9, langsung_dosen)
        $taHtml = $this->loadAndRenderTemplateFromDb(9);
        $taFlowHtml = $this->extractDocumentFlowCardHtml($taHtml);
        $this->assertChecklistFinalStepWithoutNumber($taFlowHtml, 'ACC-TA (ID 9)');
        if ($this->extractNumberedCircleValues($taFlowHtml) !== ['1']) {
            throw new RuntimeException('ACC-TA (ID 9) harus memiliki langkah bernomor [1], didapat: ' . json_encode($this->extractNumberedCircleValues($taFlowHtml)));
        }
        foreach (['Dosen tujuan dipilih saat pengajuan', 'Dosen Tujuan', 'Selesai'] as $expected) {
            if (!str_contains($taFlowHtml, $expected)) {
                throw new RuntimeException("ACC-TA (ID 9) harus menampilkan '{$expected}' pada kartu Alur Dokumen.");
            }
        }
        foreach (['Diperiksa TU', 'Kaprodi', 'Kajur'] as $forbidden) {
            if (str_contains($taFlowHtml, $forbidden)) {
                throw new RuntimeException("ACC-TA (ID 9) tidak boleh menampilkan '{$forbidden}'.");
            }
        }
        if (!preg_match('/<a\s+href="[^"]*\/submissions\/create\?type=4"[^>]*class="btn-detail-submit"[^>]*>.*?Ajukan dengan Jenis Ini.*?<\/a>/is', $taHtml)) {
            throw new RuntimeException('Header ACC-TA (ID 9) harus mempertahankan tombol "Ajukan dengan Jenis Ini" menuju /submissions/create?type=4.');
        }

        // 2. SP-MAGANG-TI (ID 1, prodi)
        $magangHtml = $this->loadAndRenderTemplateFromDb(1);
        $magangFlowHtml = $this->extractDocumentFlowCardHtml($magangHtml);
        $this->assertChecklistFinalStepWithoutNumber($magangFlowHtml, 'SP-MAGANG-TI (ID 1)');
        if ($this->extractNumberedCircleValues($magangFlowHtml) !== ['1', '2', '3']) {
            throw new RuntimeException('SP-MAGANG-TI (ID 1) harus memiliki langkah bernomor [1, 2, 3].');
        }
        if (!str_contains($magangFlowHtml, 'Sesuai pengaturan Prodi Teknik Informatika')) {
            throw new RuntimeException('SP-MAGANG-TI (ID 1) harus menampilkan subjudul "Sesuai pengaturan Prodi Teknik Informatika".');
        }

        // 3. ACC-MBKM (ID 8, review_scope=prodi, unit=Jurusan TIK) -> tidak boleh "Prodi Jurusan"
        $mbkmHtml = $this->loadAndRenderTemplateFromDb(8);
        $mbkmFlowHtml = $this->extractDocumentFlowCardHtml($mbkmHtml);
        $this->assertChecklistFinalStepWithoutNumber($mbkmFlowHtml, 'ACC-MBKM (ID 8)');
        if ($this->extractNumberedCircleValues($mbkmFlowHtml) !== ['1', '2']) {
            throw new RuntimeException('ACC-MBKM (ID 8) harus memiliki langkah bernomor [1, 2].');
        }
        if (!str_contains($mbkmFlowHtml, 'Sesuai pengaturan Jurusan Teknik Informatika dan Komputer')
            || str_contains($mbkmFlowHtml, 'Prodi Jurusan')
        ) {
            throw new RuntimeException('ACC-MBKM (ID 8) harus menampilkan subjudul unit Jurusan tanpa mengulang "Prodi Jurusan".');
        }

        // 4. Fallback view saat routeSteps dan approvalRoutes kosong tidak boleh menyuntikkan Kaprodi -> Kajur
        $emptyRouteHtml = $this->renderDetailView([
            'template' => [
                'id'                 => 88,
                'name'               => 'Surat Uji Tanpa Rute Pejabat',
                'document_type_id'   => 88,
                'category'           => 'pejabat',
                'type_category'      => 'pejabat',
                'review_scope'       => 'prodi',
                'version'            => 'v1.0',
                'unit_name'          => 'Teknik Informatika',
                'academic_unit_name' => 'Teknik Informatika',
                'academic_unit_type' => 'prodi',
                'file_path'          => 'storage/templates/template_surat_aktif_jtik.pdf',
                'file_name'          => 'template_surat_aktif_jtik.pdf',
            ],
            'approvalRoutes' => [],
            'routeSteps'     => [],
        ]);
        $emptyFlowHtml = $this->extractDocumentFlowCardHtml($emptyRouteHtml);
        $this->assertChecklistFinalStepWithoutNumber($emptyFlowHtml, 'Template pejabat tanpa approval_routes');
        foreach (['Kaprodi', 'Kajur'] as $forbidden) {
            if (str_contains($emptyFlowHtml, $forbidden)) {
                throw new RuntimeException("View detail tidak boleh fallback ke '{$forbidden}' saat routeSteps & approvalRoutes kosong.");
            }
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
