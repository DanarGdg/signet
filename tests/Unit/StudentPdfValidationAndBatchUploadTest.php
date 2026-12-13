<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\PdfSigner;
use RuntimeException;
use Throwable;

class StudentPdfValidationAndBatchUploadTest {
    public function runAll(): array {
        $results = [];
        $methods = [
            'testScanMarkersHandlesMissingFileSafely',
            'testStudentSubmissionRoutesAndControllerEndpointsExist',
            'testBatchSubmissionControllerHasRealProgressAndVerificationMethods',
            'testStudentSubmissionViewContainsAjaxValidationHook',
            'testSelfSignViewHandlesScanErrorSafely',
            'testUserGetStudentsWithUnitIdExecutesWithoutPdoException',
            'testRequiredMarkersPrioritizeActiveTemplateAndRespectLetterNumberFallback',
            'testOfficialTemplatesPassAndMissingMarkerPdfFailsValidation',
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

    public function testScanMarkersHandlesMissingFileSafely(): void {
        $scan = PdfSigner::scanMarkers('/path/to/missing_file.pdf');
        if (($scan['status'] ?? '') !== 'error' || ($scan['code'] ?? '') !== 'file_not_found') {
            throw new RuntimeException('PdfSigner::scanMarkers harus menangani berkas tidak ditemukan secara aman tanpa crash.');
        }
    }

    public function testStudentSubmissionRoutesAndControllerEndpointsExist(): void {
        $routes = file_get_contents(BASE_PATH . '/config/routes.php');
        $controller = file_get_contents(BASE_PATH . '/app/Controllers/Mahasiswa/SubmissionController.php');

        if ($routes === false || !str_contains($routes, '/submissions/validate-upload')) {
            throw new RuntimeException('Route /submissions/validate-upload harus terdaftar pada config/routes.php.');
        }

        if ($controller === false || !str_contains($controller, 'public function validateUpload(')) {
            throw new RuntimeException('SubmissionController harus memiliki method validateUpload().');
        }

        if (!str_contains($controller, 'resolveRequiredMarkers(')) {
            throw new RuntimeException('SubmissionController harus memindai penanda variabel template wajib melalui resolveRequiredMarkers().');
        }
    }

    public function testBatchSubmissionControllerHasRealProgressAndVerificationMethods(): void {
        $routes = file_get_contents(BASE_PATH . '/config/routes.php');
        $controller = file_get_contents(BASE_PATH . '/app/Controllers/Staff/BatchSubmissionController.php');
        $view = file_get_contents(BASE_PATH . '/app/Views/staff/batch-submission/index.php');

        if ($routes === false || !str_contains($routes, '/staff/batch/validate')) {
            throw new RuntimeException('Route /staff/batch/validate harus terdaftar pada config/routes.php.');
        }

        if ($controller === false || !str_contains($controller, 'public function validate(')) {
            throw new RuntimeException('BatchSubmissionController harus memiliki method validate().');
        }

        if ($view === false || !str_contains($view, 'new XMLHttpRequest()') || !str_contains($view, 'xhr.upload.onprogress')) {
            throw new RuntimeException('Halaman batch upload staf TU harus mengimplementasikan progress bar riil via XMLHttpRequest onprogress.');
        }
    }

    public function testStudentSubmissionViewContainsAjaxValidationHook(): void {
        $view = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/submissions/create.php');
        $js = file_get_contents(BASE_PATH . '/public/js/file-upload.js');

        if ($view === false || !str_contains($view, 'data-validate-upload-url')) {
            throw new RuntimeException('Form pengajuan mahasiswa harus memiliki data-validate-upload-url.');
        }

        if ($js === false || !str_contains($js, 'validatePdfMarkers(')) {
            throw new RuntimeException('Script file-upload.js harus memvalidasi penanda PDF via AJAX.');
        }
    }

    public function testSelfSignViewHandlesScanErrorSafely(): void {
        $sharedCreate = file_get_contents(BASE_PATH . '/app/Views/components/self-sign-create-page.php');
        $mhsView = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/self-sign/create.php');
        $dosenView = file_get_contents(BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/create.php');

        foreach (['Mahasiswa' => $mhsView, 'Dosen' => $dosenView] as $role => $content) {
            if ($content !== false && str_contains($content, 'self-sign-create-page.php') && $sharedCreate !== false) {
                $content .= "\n" . $sharedCreate;
            }
            if ($content === false || !str_contains($content, 'scanFailed') || !str_contains($content, 'Gagal memindai berkas')) {
                throw new RuntimeException("Form tanda tangan mandiri {$role} harus menangani status kegagalan pemindaian dengan banner deskriptif.");
            }
        }
    }

    public function testUserGetStudentsWithUnitIdExecutesWithoutPdoException(): void {
        $userModel = new \App\Models\User();

        // 1. Uji tanpa filter unit (null)
        $all = $userModel->getStudents(null);
        if (!is_array($all)) {
            throw new RuntimeException('User::getStudents(null) harus mengembalikan array data mahasiswa.');
        }

        // 2. Uji dengan ID unit prodi (cth: 2 = Teknik Informatika)
        $byProdi = $userModel->getStudents(2);
        if (!is_array($byProdi)) {
            throw new RuntimeException('User::getStudents(2) harus mengembalikan array mahasiswa prodi.');
        }

        // 3. Uji dengan ID unit jurusan (cth: 1 = JTIK)
        $byJurusan = $userModel->getStudents(1);
        if (!is_array($byJurusan)) {
            throw new RuntimeException('User::getStudents(1) harus mengembalikan array mahasiswa jurusan.');
        }
    }

    private const UNIT_TI_ID = 2;

    private function findDocTypeByCode(\PDO $db, string $code): array {
        $stmt = $db->prepare('SELECT * FROM document_types WHERE code = :code LIMIT 1');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException("Jenis dokumen {$code} harus tersedia di database.");
        }
        return $row;
    }

    /**
     * @param string[] $actual
     * @param string[] $expected
     * @param string[] $forbidden
     */
    private function assertMarkerSet(array $actual, array $expected, array $forbidden, string $context): void {
        foreach ($forbidden as $marker) {
            if (in_array($marker, $actual, true)) {
                throw new RuntimeException("{$context} tidak boleh mewajibkan {$marker}.");
            }
        }
        foreach ($expected as $marker) {
            if (!in_array($marker, $actual, true)) {
                throw new RuntimeException("{$context} harus mewajibkan {$marker}. Ditemukan: " . json_encode($actual));
            }
        }
    }

    public function testRequiredMarkersPrioritizeActiveTemplateAndRespectLetterNumberFallback(): void {
        $docTypeModel = new \App\Models\DocumentType();
        $db = \Core\Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }

        // 1. ACC-TA memakai penanda template aktif ({{ttd}}, {{qr_verifikasi}}) tanpa {{nomor_surat}}, sedangkan SBM-01 wajib {{ttd}}
        $accTa = $this->findDocTypeByCode($db, 'ACC-TA');
        $accTaMarkers = $docTypeModel->resolveRequiredMarkers($accTa, self::UNIT_TI_ID);
        $this->assertMarkerSet($accTaMarkers, ['{{ttd}}', '{{qr_verifikasi}}'], ['{{nomor_surat}}', '{{ttd_saya}}', '{{ttd_dosen}}'], 'ACC-TA');

        $sbm01 = $this->findDocTypeByCode($db, 'SBM-01');
        $sbm01Markers = $docTypeModel->resolveRequiredMarkers($sbm01, self::UNIT_TI_ID);
        $this->assertMarkerSet($sbm01Markers, ['{{ttd}}'], ['{{nomor_surat}}', '{{ttd_saya}}', '{{qr_verifikasi}}'], 'SBM-01');

        // 2. Fallback ketika tidak ada template aktif: hormati requires_letter_number & Rute Persetujuan Default
        $cleanupIds = [];
        try {
            $stmt = $db->prepare("
                INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active)
                VALUES (:name, :code, :category, :scope, :unit_id, :req_num, 1)
                RETURNING id
            ");
            $stmt->execute([
                'name' => 'Fallback Tanpa Nomor',
                'code' => 'TMP-NONUM-' . uniqid(),
                'category' => 'langsung_dosen',
                'scope' => 'dosen',
                'unit_id' => self::UNIT_TI_ID,
                'req_num' => 0,
            ]);
            $noNumId = (int) $stmt->fetchColumn();
            $cleanupIds[] = $noNumId;

            $noNumMarkers = $docTypeModel->resolveRequiredMarkers((array) $docTypeModel->find($noNumId), self::UNIT_TI_ID);
            $this->assertMarkerSet(
                $noNumMarkers,
                ['{{ttd}}', '{{qr_verifikasi}}'],
                ['{{nomor_surat}}', '{{ttd_saya}}', '{{ttd_dosen}}'],
                'Fallback langsung_dosen (requires_letter_number=0)'
            );

            $stmt->execute([
                'name' => 'Fallback Mandiri Tanpa Nomor',
                'code' => 'TMP-MANDIRI-' . uniqid(),
                'category' => 'tanda_tangan_mandiri',
                'scope' => 'jurusan',
                'unit_id' => self::UNIT_TI_ID,
                'req_num' => 0,
            ]);
            $mandiriId = (int) $stmt->fetchColumn();
            $cleanupIds[] = $mandiriId;

            $mandiriMarkers = $docTypeModel->resolveRequiredMarkers((array) $docTypeModel->find($mandiriId), self::UNIT_TI_ID);
            $this->assertMarkerSet(
                $mandiriMarkers,
                ['{{ttd}}'],
                ['{{nomor_surat}}', '{{qr_verifikasi}}'],
                'Fallback tanda_tangan_mandiri (requires_letter_number=0)'
            );

            $stmt->execute([
                'name' => 'Fallback Dengan Nomor',
                'code' => 'TMP-WITHNUM-' . uniqid(),
                'category' => 'pejabat',
                'scope' => 'prodi',
                'unit_id' => self::UNIT_TI_ID,
                'req_num' => 1,
            ]);
            $withNumId = (int) $stmt->fetchColumn();
            $cleanupIds[] = $withNumId;

            $db->prepare("
                INSERT INTO approval_routes (document_type_id, step_order, role_type, role_label, action_type)
                VALUES (:dt_id, 1, 'penandatangan', 'Ketua Prodi', 'sign')
            ")->execute(['dt_id' => $withNumId]);

            $withNumMarkers = $docTypeModel->resolveRequiredMarkers((array) $docTypeModel->find($withNumId), self::UNIT_TI_ID);
            $this->assertMarkerSet(
                $withNumMarkers,
                ['{{nomor_surat}}', '{{qr_verifikasi}}', '{{ttd_1}}'],
                [],
                'Fallback pejabat (requires_letter_number=1)'
            );
        } finally {
            foreach ($cleanupIds as $cid) {
                $db->prepare("DELETE FROM approval_routes WHERE document_type_id = :id")->execute(['id' => $cid]);
                $db->prepare("DELETE FROM document_types WHERE id = :id")->execute(['id' => $cid]);
            }
        }
    }

    public function testOfficialTemplatesPassAndMissingMarkerPdfFailsValidation(): void {
        $docTypeModel = new \App\Models\DocumentType();
        $db = \Core\Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }

        $cases = [
            'ACC-TA' => BASE_PATH . '/storage/templates/template_persetujuan_ta_jtik.pdf',
            'SK-AKTIF' => BASE_PATH . '/storage/templates/template_surat_aktif_jtik.pdf',
        ];

        foreach ($cases as $code => $pdfPath) {
            if (!is_file($pdfPath)) {
                throw new RuntimeException("Template resmi {$code} tidak ditemukan: {$pdfPath}");
            }
            $docType = $this->findDocTypeByCode($db, $code);
            $required = $docTypeModel->resolveRequiredMarkers($docType, self::UNIT_TI_ID);
            $scan = \App\Helpers\FileUpload::scanPdfMarkers($pdfPath, $required);
            if (empty($scan['success'])) {
                throw new RuntimeException("PDF resmi {$code} seharusnya lulus validasi penanda. Error: " . ($scan['error'] ?? 'unknown'));
            }
        }

        // SBM-01 (tanda_tangan_mandiri) wajib {{ttd}}, dan template hasil regenerasi Issue 09 lulus validasi
        $sbm01 = $this->findDocTypeByCode($db, 'SBM-01');
        $sbmRequired = $docTypeModel->resolveRequiredMarkers($sbm01, self::UNIT_TI_ID);
        $sbmScan = \App\Helpers\FileUpload::scanPdfMarkers(
            BASE_PATH . '/storage/templates/template_bebas_pustaka_mandiri.pdf',
            $sbmRequired
        );
        if (empty($sbmScan['success'])) {
            throw new RuntimeException('SBM-01 harus lulus validasi pada template_bebas_pustaka_mandiri.pdf ber-{{ttd}}.');
        }

        // Uji penolakan PDF jenis pejabat (SK-AKTIF) jika diuji dengan berkas yang kehilangan penanda wajib ({{ttd_1}} & {{nomor_surat}})
        $skAktif = $this->findDocTypeByCode($db, 'SK-AKTIF');
        $skRequired = $docTypeModel->resolveRequiredMarkers($skAktif, self::UNIT_TI_ID);
        $incompleteScan = \App\Helpers\FileUpload::scanPdfMarkers(
            BASE_PATH . '/storage/templates/template_bebas_pustaka_mandiri.pdf',
            $skRequired
        );
        if (!empty($incompleteScan['success'])) {
            throw new RuntimeException('PDF yang kehilangan penanda wajib SK-AKTIF harus ditolak.');
        }
        if (!in_array('{{nomor_surat}}', $incompleteScan['missing'] ?? [], true) || !in_array('{{ttd_1}}', $incompleteScan['missing'] ?? [], true)) {
            throw new RuntimeException('Daftar missing_markers harus melaporkan penanda wajib yang hilang: ' . json_encode($incompleteScan['missing'] ?? []));
        }
    }
}
