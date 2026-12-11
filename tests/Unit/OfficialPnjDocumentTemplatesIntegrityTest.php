<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\FileUpload;
use RuntimeException;

class OfficialPnjDocumentTemplatesIntegrityTest {
    private string $templatesDir;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $this->templatesDir = BASE_PATH . '/storage/templates';
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testAllFourteenTemplatePdfFilesExistAndAreValidPdfs',
            'testProdiTkjTemplateHasPnjOfficialsAndRequiredMarkers',
            'testDepartmentTemplatesHaveExactMarkerSpecifications',
            'testThesisApprovalHasSingleTtdAndQrMarkers',
            'testSelfClearanceHasSingleTtdAndQrMarkers',
            'testAllFiveProdiInternshipTemplatesHaveUniqueKaprodiAndSharedKajur',
            'testAllFourteenTemplatesPassRealPdfEngineScanWithoutLegacyTokens',
            'testInternshipTemplatesKeepAllMarkersOnPageOneWithSafeQrMargin',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    /**
     * Memastikan seluruh 14 berkas fisik template PDF (10 utama + 4 alias) tersedia di storage/templates/ dan valid.
     */
    public function testAllFourteenTemplatePdfFilesExistAndAreValidPdfs(): void {
        $expectedFiles = [
            'template_pengantar_magang_prodi_TI.pdf',
            'template_pengantar_magang_prodi_TMD.pdf',
            'template_pengantar_magang_prodi_TMJ.pdf',
            'template_pengantar_magang_prodi_RKS.pdf',
            'template_pengantar_magang_prodi_TKJ.pdf',
            'template_surat_aktif_jtik.pdf',
            'template_rekomendasi_lomba_jtik.pdf',
            'template_persetujuan_mbkm_jtik.pdf',
            'template_persetujuan_ta_jtik.pdf',
            'template_bebas_pustaka_mandiri.pdf',
            'template_pengantar_magang.pdf',
            'template_surat_aktif.pdf',
            'template_rekomendasi_lomba.pdf',
            'template_rekomendasi_magang.pdf',
        ];

        foreach ($expectedFiles as $file) {
            $path = $this->templatesDir . '/' . $file;
            if (!file_exists($path)) {
                throw new RuntimeException("Berkas template PDF wajib tidak ditemukan: {$file}");
            }

            $content = file_get_contents($path);
            if ($content === false || strlen($content) < 500) {
                throw new RuntimeException("Berkas template PDF kosong atau korup: {$file}");
            }

            if (!str_starts_with($content, '%PDF-')) {
                throw new RuntimeException("Berkas template bukan PDF valid (missing header %PDF-): {$file}");
            }

            if (!str_contains($content, '%%EOF')) {
                throw new RuntimeException("Berkas template PDF tidak memiliki penanda akhir %%EOF: {$file}");
            }
        }
    }

    /**
     * Memastikan berkas template_pengantar_magang_prodi_TKJ.pdf diterbitkan dengan kop PNJ,
     * Kaprodi Eko Prasetyo, Kajur Dr. Hata Maulana, dan 4 penanda sistem ADR-0016.
     */
    public function testProdiTkjTemplateHasPnjOfficialsAndRequiredMarkers(): void {
        $path = $this->templatesDir . '/template_pengantar_magang_prodi_TKJ.pdf';
        if (!file_exists($path)) {
            throw new RuntimeException("Berkas template TKJ belum diterbitkan.");
        }

        $content = file_get_contents($path);
        $markers = FileUpload::extractMarkers($content);

        $expectedMarkers = ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'];
        sort($expectedMarkers);
        $actualMarkers = $markers;
        sort($actualMarkers);

        if ($expectedMarkers !== $actualMarkers) {
            throw new RuntimeException(
                "Penanda template TKJ tidak cocok. Diharapkan: " . json_encode($expectedMarkers) .
                ", Didapat: " . json_encode($actualMarkers)
            );
        }

        // Memastikan memuat identitas Kaprodi TKJ dan Kajur JTIK
        if (!str_contains($content, 'Eko Prasetyo') && !str_contains($content, '198304042008041006')) {
            throw new RuntimeException("Template TKJ harus memuat nama/NIP Kaprodi Eko Prasetyo.");
        }

        if (!str_contains($content, 'Hata Maulana') && !str_contains($content, '197905042006041002')) {
            throw new RuntimeException("Template TKJ harus memuat nama/NIP Kajur Dr. Hata Maulana.");
        }
    }

    /**
     * Memastikan berkas tingkat jurusan memiliki penanda sesuai ketentuan ADR-0016:
     * - SK-AKTIF: {{nomor_surat}}, {{ttd_1}}, {{qr_verifikasi}}
     * - REC-LOMBA: {{nomor_surat}}, {{ttd_1}}, {{qr_verifikasi}}
     * - ACC-MBKM: {{nomor_surat}}, {{ttd_1}}, {{qr_verifikasi}}
     */
    public function testDepartmentTemplatesHaveExactMarkerSpecifications(): void {
        $expectedSingleOfficial = ['{{nomor_surat}}', '{{qr_verifikasi}}', '{{ttd_1}}'];
        sort($expectedSingleOfficial);

        // 1. SK Aktif
        $skAktifPath = $this->templatesDir . '/template_surat_aktif_jtik.pdf';
        if (!file_exists($skAktifPath)) {
            throw new RuntimeException("Berkas template_surat_aktif_jtik.pdf belum diterbitkan.");
        }
        $skMarkers = FileUpload::extractMarkers(file_get_contents($skAktifPath));
        sort($skMarkers);
        if ($skMarkers !== $expectedSingleOfficial) {
            throw new RuntimeException("Penanda SK Aktif salah: " . json_encode($skMarkers));
        }

        // 2. Rekomendasi Lomba
        $lombaPath = $this->templatesDir . '/template_rekomendasi_lomba_jtik.pdf';
        if (!file_exists($lombaPath)) {
            throw new RuntimeException("Berkas template_rekomendasi_lomba_jtik.pdf belum diterbitkan.");
        }
        $lombaMarkers = FileUpload::extractMarkers(file_get_contents($lombaPath));
        sort($lombaMarkers);
        if ($lombaMarkers !== $expectedSingleOfficial) {
            throw new RuntimeException("Penanda Rekomendasi Lomba salah: " . json_encode($lombaMarkers));
        }

        // 3. Persetujuan MBKM
        $mbkmPath = $this->templatesDir . '/template_persetujuan_mbkm_jtik.pdf';
        if (!file_exists($mbkmPath)) {
            throw new RuntimeException("Berkas template_persetujuan_mbkm_jtik.pdf belum diterbitkan.");
        }
        $mbkmMarkers = FileUpload::extractMarkers(file_get_contents($mbkmPath));
        sort($mbkmMarkers);
        if ($mbkmMarkers !== $expectedSingleOfficial) {
            throw new RuntimeException("Penanda Persetujuan MBKM salah: " . json_encode($mbkmMarkers));
        }
    }

    /**
     * Memastikan berkas template_persetujuan_ta_jtik.pdf (ACC-TA) memuat 2 penanda ADR-0016:
     * {{ttd}} dan {{qr_verifikasi}} (tanpa {{ttd_saya}} dan {{ttd_dosen}}).
     */
    public function testThesisApprovalHasSingleTtdAndQrMarkers(): void {
        $path = $this->templatesDir . '/template_persetujuan_ta_jtik.pdf';
        if (!file_exists($path)) {
            throw new RuntimeException("Berkas template_persetujuan_ta_jtik.pdf belum diterbitkan.");
        }

        $markers = FileUpload::extractMarkers(file_get_contents($path));
        sort($markers);
        $expected = ['{{qr_verifikasi}}', '{{ttd}}'];
        sort($expected);

        if ($markers !== $expected) {
            throw new RuntimeException("Penanda Lembar Pengesahan TA harus {{ttd}} & {{qr_verifikasi}}: " . json_encode($markers));
        }
    }

    /**
     * Memastikan berkas template_bebas_pustaka_mandiri.pdf (SBM-01) memuat 2 penanda ADR-0016:
     * {{ttd}} dan {{qr_verifikasi}} (tanpa {{ttd_saya}}).
     */
    public function testSelfClearanceHasSingleTtdAndQrMarkers(): void {
        $path = $this->templatesDir . '/template_bebas_pustaka_mandiri.pdf';
        if (!file_exists($path)) {
            throw new RuntimeException("Berkas template_bebas_pustaka_mandiri.pdf belum diterbitkan.");
        }

        $markers = FileUpload::extractMarkers(file_get_contents($path));
        sort($markers);
        $expected = ['{{qr_verifikasi}}', '{{ttd}}'];
        sort($expected);

        if ($markers !== $expected) {
            throw new RuntimeException("Penanda Bebas Pustaka Mandiri harus {{ttd}} & {{qr_verifikasi}}: " . json_encode($markers));
        }
    }

    /**
     * Memastikan ke-5 template magang prodi (TI, TMD, TMJ, RKS, TKJ) masing-masing memuat
     * Kaprodi spesifiknya dan Kajur bersama Dr. Hata Maulana beserta 4 penanda ADR-0016.
     */
    public function testAllFiveProdiInternshipTemplatesHaveUniqueKaprodiAndSharedKajur(): void {
        $prodis = [
            'TI'  => ['kaprodi' => 'Bambang Warsuta', 'nip' => '197300781002045008'],
            'TMD' => ['kaprodi' => 'Mira Rosalina', 'nip' => '198001012005012003'],
            'TMJ' => ['kaprodi' => 'Susana Dwi Yulianti', 'nip' => '198102022006021004'],
            'RKS' => ['kaprodi' => 'Iik Muhamad Malik Matin', 'nip' => '199408202022031009'],
            'TKJ' => ['kaprodi' => 'Eko Prasetyo', 'nip' => '198304042008041006'],
        ];

        foreach ($prodis as $code => $info) {
            $fileName = "template_pengantar_magang_prodi_{$code}.pdf";
            $path = $this->templatesDir . '/' . $fileName;

            if (!file_exists($path)) {
                throw new RuntimeException("Berkas {$fileName} tidak ditemukan.");
            }

            $content = file_get_contents($path);
            $markers = FileUpload::extractMarkers($content);
            sort($markers);

            $expectedMarkers = ['{{nomor_surat}}', '{{qr_verifikasi}}', '{{ttd_1}}', '{{ttd_2}}'];
            sort($expectedMarkers);

            if ($markers !== $expectedMarkers) {
                throw new RuntimeException("Penanda {$fileName} tidak lengkap atau salah: " . json_encode($markers));
            }

            if (!str_contains($content, $info['kaprodi']) && !str_contains($content, $info['nip'])) {
                throw new RuntimeException("Template {$fileName} tidak memuat identitas Kaprodi {$info['kaprodi']}");
            }

            if (!str_contains($content, 'Hata Maulana') && !str_contains($content, '197905042006041002')) {
                throw new RuntimeException("Template {$fileName} tidak memuat identitas Kajur Dr. Hata Maulana");
            }
        }
    }

    /**
     * Memastikan pemindaian engine PDF nyata (PdfSigner::scanMarkers & discoverSignatureMarkers)
     * pada seluruh 14 berkas template PDF fisik menemukan tepat penanda ADR-0016 tanpa sisa token legacy.
     */
    public function testAllFourteenTemplatesPassRealPdfEngineScanWithoutLegacyTokens(): void {
        $matrix = [
            'template_pengantar_magang_prodi_TI.pdf'  => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}', '{{ttd_2}}']],
            'template_pengantar_magang_prodi_TMD.pdf' => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}', '{{ttd_2}}']],
            'template_pengantar_magang_prodi_TMJ.pdf' => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}', '{{ttd_2}}']],
            'template_pengantar_magang_prodi_RKS.pdf' => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}', '{{ttd_2}}']],
            'template_pengantar_magang_prodi_TKJ.pdf' => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}', '{{ttd_2}}']],
            'template_pengantar_magang.pdf'           => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}', '{{ttd_2}}']],
            'template_surat_aktif_jtik.pdf'           => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}']],
            'template_surat_aktif.pdf'                => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}']],
            'template_rekomendasi_lomba_jtik.pdf'     => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}']],
            'template_rekomendasi_lomba.pdf'          => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}']],
            'template_persetujuan_mbkm_jtik.pdf'      => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}']],
            'template_rekomendasi_magang.pdf'         => ['all' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd_1}}']],
            'template_persetujuan_ta_jtik.pdf'        => ['all' => ['{{ttd}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd}}']],
            'template_bebas_pustaka_mandiri.pdf'      => ['all' => ['{{ttd}}', '{{qr_verifikasi}}'], 'ttd' => ['{{ttd}}']],
        ];

        $legacyTokens = ['{{ttd_kaprodi}}', '{{ttd_kajur}}', '{{ttd_saya}}', '{{ttd_dosen}}'];

        foreach ($matrix as $fileName => $spec) {
            $path = $this->templatesDir . '/' . $fileName;
            $raw = file_get_contents($path);
            if ($raw === false) {
                throw new RuntimeException("Gagal membaca berkas {$fileName}.");
            }
            foreach ($legacyTokens as $legacy) {
                if (str_contains($raw, $legacy)) {
                    throw new RuntimeException("Berkas {$fileName} masih mengandung token legacy {$legacy}.");
                }
            }

            $scan = \App\Helpers\PdfSigner::scanMarkers($path, $spec['all']);
            if (($scan['status'] ?? '') !== 'success' || empty($scan['has_markers'])) {
                throw new RuntimeException(
                    "Pemindaian PdfSigner::scanMarkers gagal pada {$fileName}: " . json_encode($scan['missing'] ?? $scan)
                );
            }

            $discovered = \App\Helpers\PdfSigner::discoverSignatureMarkers($path);
            if (($discovered['status'] ?? '') !== 'success') {
                throw new RuntimeException("PdfSigner::discoverSignatureMarkers gagal pada {$fileName}.");
            }
            $foundTtd = $discovered['markers'] ?? [];
            $expectedTtd = $spec['ttd'];
            sort($foundTtd);
            sort($expectedTtd);
            if ($foundTtd !== $expectedTtd) {
                throw new RuntimeException(
                    "Penanda TTD hasil discover pada {$fileName} tidak cocok. Diharapkan: " .
                    json_encode($expectedTtd) . ", Didapat: " . json_encode($foundTtd)
                );
            }
        }
    }

    /**
     * Memastikan seluruh penanda pada template magang berada di halaman 1
     * dan {{qr_verifikasi}} memiliki margin bawah yang aman (y >= 180).
     */
    public function testInternshipTemplatesKeepAllMarkersOnPageOneWithSafeQrMargin(): void {
        $path = $this->templatesDir . '/template_pengantar_magang_prodi_TI.pdf';
        $scan = \App\Helpers\PdfSigner::scanMarkers($path, ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}']);
        $markers = $scan['markers'] ?? [];

        foreach (['nomor_surat', 'ttd_1', 'ttd_2', 'qr_verifikasi'] as $key) {
            if (empty($markers[$key])) {
                throw new RuntimeException("Marker {$key} tidak terdeteksi oleh PdfSigner::scanMarkers.");
            }
            $page = (int) ($markers[$key]['page'] ?? 0);
            if ($page !== 1) {
                throw new RuntimeException("Marker {$key} harus berada di halaman 1, didapat halaman {$page}.");
            }
        }

        $qrY = (float) ($markers['qr_verifikasi']['y'] ?? 0);
        if ($qrY < 180.0) {
            throw new RuntimeException("Posisi Y {{qr_verifikasi}} terlalu rendah ({$qrY}), berisiko terdorong ke halaman 2.");
        }
    }
}
