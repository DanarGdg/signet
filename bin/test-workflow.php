<?php
declare(strict_types=1);

/**
 * SIGNET — Document Workflow & Letter Number Service Test Runner (bin/test-workflow.php)
 * Runner mandiri CLI untuk menguji logika modul alur dokumen terpadu dan penomoran surat resmi.
 */

define('BASE_PATH', dirname(__DIR__));

// Muat autoloader native PSR-4 untuk App, Core, dan Tests
spl_autoload_register(function (string $class) {
    $prefixes = [
        'App\\'   => BASE_PATH . '/app/',
        'Core\\'  => BASE_PATH . '/core/',
        'Tests\\' => BASE_PATH . '/tests/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }

        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

$dbConfig = require BASE_PATH . '/config/database.php';
$targetDb = $dbConfig['database'] ?? 'unknown';

echo "================================================================================\n";
echo "SIGNET DOCUMENT WORKFLOW & LETTER NUMBER TEST RUNNER\n";
echo "================================================================================\n";
echo "Database Aktif : {$targetDb}\n";
echo "Waktu Mulai    : " . date('Y-m-d H:i:s') . "\n";
echo "--------------------------------------------------------------------------------\n\n";

$startTime = microtime(true);
$totalTests = 0;
$totalPassed = 0;
$totalFailed = 0;
$allResults = [];

$testSuites = [
    'Unit: Layanan Nomor Surat Resmi (LetterNumberService)' => new \Tests\Unit\LetterNumberServiceTest(),
    'Integrasi: State Machine Alur Dokumen (DocumentWorkflow)' => new \Tests\Unit\DocumentWorkflowTest(),
    'Unit: Otentikasi, Peran & Profil Pengguna (AuthenticationAndUser)' => new \Tests\Unit\AuthenticationAndUserTest(),
    'Unit: Model Jabatan & Suksesi Approval (PositionModel)' => new \Tests\Unit\PositionModelTest(),
    'Unit: Dashboard Staff TU & Antrean Terlama (StaffDashboard)' => new \Tests\Unit\StaffDashboardTest(),
    'Unit: Log Aktivitas & Riwayat Staff TU (StaffActivityLog)' => new \Tests\Unit\StaffActivityLogTest(),
    'Unit: Tanda Tangan Mandiri Mahasiswa & De-mock (MahasiswaSelfSign)' => new \Tests\Unit\MahasiswaSelfSignTest(),
    'Unit: Banner Kontekstual & Penyederhanaan Kartu Tanda Tangan Mandiri (Issue06)' => new \Tests\Unit\Issue06TandaTanganMandiriContextualBannerTest(),
    'Integrasi: Tanda Tangan Mandiri Mahasiswa & Dosen (TandaTanganMandiriFullIntegration)' => new \Tests\Unit\TandaTanganMandiriFullIntegrationTest(),
    'Unit: Kinerja Modal Antrean Staff TU & Isolasi Iframe (StaffQueueVerificationModal)' => new \Tests\Unit\StaffQueueVerificationModalTest(),
    'Unit: Ukuran Berkas Dinamis & Disable Tab v2 (StaffQueueDynamicFileSizeAndV2)' => new \Tests\Unit\StaffQueueDynamicFileSizeAndV2Test(),
    'Unit: Posisi Berbasis Database pada Modal Ubah Alur (ChangeRouteDatabasePositions)' => new \Tests\Unit\ChangeRouteDatabasePositionsTest(),
    'Unit: Alur Dinamis Tabel Antrean Staff TU (StaffQueueDynamicApprovalFlow)' => new \Tests\Unit\StaffQueueDynamicApprovalFlowTest(),
    'Unit: Checklist Kelayakan Gateway & Draf Penolakan (StaffQueueVerificationChecklist)' => new \Tests\Unit\StaffQueueVerificationChecklistTest(),
    'Unit: Uji Integrasi Menyeluruh & Verifikasi Antrean Bebas Hardcode (StaffQueueTest)' => new \Tests\Unit\StaffQueueTest(),
    'Unit: Buku Besar Arsip & Tab Menunggu TTD (StaffArchiveWaitingSignature)' => new \Tests\Unit\StaffArchiveWaitingSignatureTest(),
    'Unit: UI Hasil Pengajuan Massal & Scrollable (BatchSubmissionResultView)' => new \Tests\Unit\BatchSubmissionResultViewTest(),
    'Unit: Eliminasi Breadcrumb & Tautan Unduh Arsip (StaffArchiveView)' => new \Tests\Unit\StaffArchiveViewTest(),
    'Unit: 6 Skenario Seeder Permintaan Dosen & Berkas Fisik (PermintaanDosenSeeder)' => new \Tests\Unit\PermintaanDosenSeederTest(),
    'Unit: Eliminasi Breadcrumb & De-mock Permintaan Dosen (StaffPermintaanDosenViewAndDeMock)' => new \Tests\Unit\StaffPermintaanDosenViewAndDeMockTest(),
    'Unit: Alur Tindakan Permintaan Dosen (StaffPermintaanDosenActionFlow)' => new \Tests\Unit\StaffPermintaanDosenActionFlowTest(),
    'Unit: Kolom Aksi Tabel & Floating Modal Template Surat (StaffTemplateSuratActionModal)' => new \Tests\Unit\StaffTemplateSuratActionModalTest(),
    'Unit: Pemulihan CSS Komponen Kunci Index Jenis Dokumen (StaffDocumentTypeCssAndKeyComponents)' => new \Tests\Unit\StaffDocumentTypeCssAndKeyComponentsTest(),
    'Unit: Styling Form Tambah & Edit Jenis Dokumen (StaffDocumentTypeFormStylingAndInteractivity)' => new \Tests\Unit\StaffDocumentTypeFormStylingAndInteractivityTest(),
    'Unit: Validasi Alur & Penanda Mismatch Jenis Dokumen (StaffDocumentTypeValidationAndMismatch)' => new \Tests\Unit\StaffDocumentTypeValidationAndMismatchTest(),
    'Unit: Penyatuan Editor Alur Default & Persistensi Rute (Issue03UnifiedRouteBuilderAndPersistence)' => new \Tests\Unit\Issue03UnifiedRouteBuilderAndPersistenceTest(),
    'Unit: Validasi Penanda Template Berbasis DOCX (Issue04DocxMarkerValidation)' => new \Tests\Unit\Issue04DocxMarkerValidationTest(),
    'Unit: Helper Duplikasi Berkas & Ekstraksi Penanda Sistem (FileUpload)' => new \Tests\Unit\FileUploadTest(),
    'Integrasi: Pengujian Terintegrasi Arsip Surat & Hasil Pengajuan Massal (StaffArchiveAndBatchResult)' => new \Tests\Unit\StaffArchiveAndBatchResultTest(),
    'Integrasi: Verifikasi Terintegrasi Tiga Modul Staff TU (StaffPermintaanTemplateJenisDokumenIntegration)' => new \Tests\Unit\StaffPermintaanTemplateJenisDokumenIntegrationTest(),
    'Unit: Layout Sidebar & Topbar Profil Staff TU (StaffSidebarAndTopbar)' => new \Tests\Unit\StaffSidebarAndTopbarTest(),
    'Unit: UX Validasi Deklarasi Pengajuan Dokumen Staff (StaffSubmissionDeclarationValidation)' => new \Tests\Unit\StaffSubmissionDeclarationValidationTest(),
    'Unit: Riwayat Versi & Modal Upload Template Surat Sesuai Figma (StaffTemplateVersionsFigmaAlignment)' => new \Tests\Unit\StaffTemplateVersionsFigmaAlignmentTest(),
    'Unit: Otorisasi Pratinjau Dokumen Surat Dosen Staff TU (StaffDocumentPreviewAuthorization)' => new \Tests\Unit\StaffDocumentPreviewAuthorizationTest(),
    'Unit: Resolusi Kredensial Penandatanganan Dosen (DosenActionSigningCredential)' => new \Tests\Unit\DosenActionSigningCredentialTest(),
    'Unit: Seeder Staff TU Seluruh Unit Akademik (MultiUnitStaffSeeder)' => new \Tests\Unit\MultiUnitStaffSeederTest(),
    'Unit: Seeder Pejabat Struktural & Dosen Lintas Jurusan (DepartmentStructuralPositionsAndLecturersSeeder)' => new \Tests\Unit\DepartmentStructuralPositionsAndLecturersSeederTest(),
    'Unit: Penegakan Isolasi Dosen pada Pengajuan Mahasiswa (MahasiswaSubmissionScoping)' => new \Tests\Unit\MahasiswaSubmissionScopingTest(),
    'Unit: Seeder Mahasiswa 33 Prodi & Jenis Dokumen Institusi (MultiUnitStudentProfilesAndGlobalDocTypes)' => new \Tests\Unit\MultiUnitStudentProfilesAndGlobalDocTypesTest(),
    'Unit: Transaksi Sampel Multi-Jurusan & Integritas Seeder (MultiDepartmentSampleTransactionsAndIntegrity)' => new \Tests\Unit\MultiDepartmentSampleTransactionsAndIntegrityTest(),
    'Unit: Seeder Pejabat Riil PNJ di JTIK (RealPnjStructuralOfficialsSeeder)' => new \Tests\Unit\RealPnjStructuralOfficialsSeederTest(),
    'Unit: Generator Berkas Fisik Template PDF Resmi PNJ (OfficialPnjDocumentTemplatesIntegrity)' => new \Tests\Unit\OfficialPnjDocumentTemplatesIntegrityTest(),
    'Unit: Validasi Penanda PDF & Unggah Massal Staf (StudentPdfValidationAndBatchUpload)' => new \Tests\Unit\StudentPdfValidationAndBatchUploadTest(),
    'Unit: Scoping Controller & Berkas Template Mahasiswa (TemplateControllerBackendScoping)' => new \Tests\Unit\TemplateControllerBackendScopingTest(),
    'Unit: UI Penyelarasan Katalog Template Dokumen Mahasiswa (StudentTemplateCatalogView)' => new \Tests\Unit\StudentTemplateCatalogViewTest(),
    'Unit: Pratinjau Kanvas Dokumen Template Mahasiswa (MahasiswaTemplateDetailPreviewCanvas)' => new \Tests\Unit\MahasiswaTemplateDetailPreviewCanvasTest(),
    'Unit: Aturan Pengeditan & Stepper Alur Dokumen Dinamis Mahasiswa (MahasiswaTemplateDetailRulesAndStepper)' => new \Tests\Unit\MahasiswaTemplateDetailRulesAndStepperTest(),
    'Unit: Penyederhanaan Panel, Nama Alur & Tautan Template Pengajuan Mahasiswa (MahasiswaSubmissionCreateView)' => new \Tests\Unit\MahasiswaSubmissionCreateViewTest(),
];

$filterArg = $argv[1] ?? null;
if ($filterArg !== null) {
    $testSuites = array_filter(
        $testSuites,
        fn ($key) => stripos($key, $filterArg) !== false,
        ARRAY_FILTER_USE_KEY
    );
}

foreach ($testSuites as $suiteTitle => $suiteInstance) {
    echo ">> [SUITE] {$suiteTitle}\n";
    $suiteResults = $suiteInstance->runAll();

    foreach ($suiteResults as $testName => $result) {
        $totalTests++;
        if ($result['passed']) {
            $totalPassed++;
            echo sprintf("   \033[32m[PASS]\033[0m %-55s (OK)\n", $testName);
        } else {
            $totalFailed++;
            echo sprintf("   \033[31m[FAIL]\033[0m %-55s (Error: %s)\n", $testName, $result['error']);
        }
        $allResults[] = array_merge(['suite' => $suiteTitle, 'test' => $testName], $result);
    }
    echo "\n";
}

$elapsedTime = round((microtime(true) - $startTime) * 1000, 2);

echo "================================================================================\n";
echo "RINGKASAN PENGUJIAN WORKFLOW & LETTER NUMBER\n";
echo "================================================================================\n";
echo sprintf("Total Kasus Uji : %d\n", $totalTests);
echo sprintf("Lolos (Passed)  : %d (%0.1f%%)\n", $totalPassed, $totalTests > 0 ? ($totalPassed / $totalTests) * 100 : 0);
echo sprintf("Gagal (Failed)  : %d (%0.1f%%)\n", $totalFailed, $totalTests > 0 ? ($totalFailed / $totalTests) * 100 : 0);
echo sprintf("Durasi Eksekusi : %0.2f ms\n", $elapsedTime);
echo "================================================================================\n\n";

if ($totalFailed > 0) {
    echo "\033[31m[GAGAL] Terdapat {$totalFailed} kasus pengujian yang belum lolos.\033[0m\n\n";
    exit(1);
}

echo "\033[32m[SUKSES] Seluruh pengujian DocumentWorkflow dan LetterNumberService lolos 100%!\033[0m\n\n";
exit(0);
