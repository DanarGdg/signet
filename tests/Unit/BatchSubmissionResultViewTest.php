<?php
declare(strict_types=1);

namespace Tests\Unit;

class BatchSubmissionResultViewTest {
    public function runAll(): array {
        $results = [];
        $methods = [
            'testSubmissionSuccessCardRendersAndOldMetricsEliminated',
            'testBatchResultTableHorizontalScrollContainerAndColumnOrder',
            'testExcludedFilesWarningConditionalRendering',
            'testEmptyResultDoesNotRenderExampleData',
            'testBatchSubmissionUsesUploadedFilesAndScopedValidation',
            'testBatchFilesMustPassServerPreflightAndPersistFirstApprover',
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

    private function renderView(array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/app/Views/staff/batch-submission/result.php';
        return ob_get_clean() ?: '';
    }

    public function testSubmissionSuccessCardRendersAndOldMetricsEliminated(): void {
        $batchResult = [
            'batch_id'         => 'BATCH-20261118-0142',
            'doc_type_name'    => 'Surat Keterangan Mahasiswa Aktif',
            'total_submitted'  => 5,
            'submitted_at'     => '18 Nov 2026, 09:00 WIB',
            'documents'        => [
                [
                    'submission_code' => 'PGJ-2026-0241',
                    'fileName'        => '2507411087_Rani_Maharani.pdf',
                    'studentName'     => 'Rani Maharani',
                    'nim'             => '2507411087',
                    'targetSigner'    => 'Kajur JTIK',
                    'status'          => 'waiting_signature',
                    'createdAt'       => '18 Nov 2026, 09:00 WIB'
                ]
            ],
            'excluded_documents' => []
        ];

        $html = $this->renderView(['batchResult' => $batchResult]);

        // 1. Kartu "Submission success" harus ada dengan jumlah dinamis
        $this->assertStringContains('dokumen berhasil diajukan', $html, 'Judul jumlah dokumen harus memuat "dokumen berhasil diajukan"');
        $this->assertStringContains('5 dokumen berhasil diajukan', $html, 'Judul harus memuat jumlah dokumen 5');

        // 2. Tombol aksi mengarah ke Pengajuan Saya & Ajukan Massal Lagi
        $this->assertStringContains('Lihat Pengajuan Saya', $html, 'Tombol Lihat Pengajuan Saya harus ada');
        $this->assertStringContains('/staff/pengajuan-saya/dalam-proses', $html, 'Tombol CTA utama harus mengarah ke /staff/pengajuan-saya/dalam-proses');
        $this->assertStringContains('Ajukan Massal Lagi', $html, 'Tombol Ajukan Massal Lagi harus ada');

        // 3. Bilah judul ganda dan kartu metrik lama harus dihilangkan
        $this->assertStringNotContains('staff-stats-grid', $html, 'Grid 3 kartu metrik lama harus dihilangkan');
        $this->assertStringNotContains('TOTAL DITERBITKAN', $html, 'Kartu metrik TOTAL DITERBITKAN harus dihilangkan');
        $this->assertStringNotContains('STATUS ALUR', $html, 'Kartu metrik STATUS ALUR harus dihilangkan');
        $this->assertStringNotContains('staff-page-header', $html, 'Bilah judul ganda staff-page-header harus dihilangkan');
    }

    public function testBatchResultTableHorizontalScrollContainerAndColumnOrder(): void {
        $batchResult = [
            'batch_id'         => 'BATCH-20261118-0142',
            'doc_type_name'    => 'Surat Rekomendasi Magang',
            'total_submitted'  => 1,
            'submitted_at'     => '18 Nov 2026, 09:00 WIB',
            'documents'        => [
                [
                    'submission_code' => 'PGJ-2026-0301',
                    'fileName'        => '2507411099_Ahmad_Fauzi.pdf',
                    'studentName'     => 'Ahmad Fauzi',
                    'nim'             => '2507411099',
                    'targetSigner'    => 'Dr. Bambang Sutrisno (Kajur JTIK)',
                    'status'          => 'waiting_signature',
                    'createdAt'       => '18 Nov 2026, 09:00 WIB'
                ]
            ],
            'excluded_documents' => []
        ];

        $html = $this->renderView(['batchResult' => $batchResult]);

        // 1. Kontainer scroll horizontal
        $this->assertTrue(
            strpos($html, 'overflow-x: auto') !== false || strpos($html, 'overflow-x:auto') !== false || strpos($html, 'batch-table-responsive') !== false,
            'Tabel harus dibungkus dalam kontainer beroverflow horizontal (overflow-x: auto)'
        );

        // 2. Urutan Kolom: KODE PENGAJUAN, PEMOHON, JENIS DOKUMEN, POSISI SAAT INI, STATUS
        $posKode = strpos($html, 'KODE PENGAJUAN');
        $posPemohon = strpos($html, 'PEMOHON');
        $posJenis = strpos($html, 'JENIS DOKUMEN');
        $posPosisi = strpos($html, 'POSISI SAAT INI');
        $posStatus = strpos($html, 'STATUS');

        $this->assertTrue($posKode !== false, 'Header KODE PENGAJUAN harus ada');
        $this->assertTrue($posPemohon !== false, 'Header PEMOHON harus ada');
        $this->assertTrue($posJenis !== false, 'Header JENIS DOKUMEN harus ada');
        $this->assertTrue($posPosisi !== false, 'Header POSISI SAAT INI harus ada');
        $this->assertTrue($posStatus !== false, 'Header STATUS harus ada');

        $this->assertTrue(
            $posKode < $posPemohon && $posPemohon < $posJenis && $posJenis < $posPosisi && $posPosisi < $posStatus,
            'Urutan kolom harus: KODE PENGAJUAN -> PEMOHON -> JENIS DOKUMEN -> POSISI SAAT INI -> STATUS'
        );

        // 3. Chip target penandatangan dengan ikon pena
        $this->assertStringContains('batch-signer-chip', $html, 'Kolom posisi harus memiliki chip visual penandatangan');
        $this->assertStringContains('Dr. Bambang Sutrisno', $html, 'Nama target penandatangan harus tampil di chip');
    }

    public function testExcludedFilesWarningConditionalRendering(): void {
        // Kasus 1: Ada berkas yang dilewati/dikeluarkan
        $batchResultWithExcluded = [
            'batch_id'         => 'BATCH-20261118-0142',
            'doc_type_name'    => 'Surat Keterangan Mahasiswa Aktif',
            'total_submitted'  => 1,
            'submitted_at'     => '18 Nov 2026, 09:00 WIB',
            'documents'        => [
                [
                    'submission_code' => 'PGJ-2026-0241',
                    'fileName'        => '2507411087_Rani_Maharani.pdf',
                    'studentName'     => 'Rani Maharani',
                    'nim'             => '2507411087',
                    'targetSigner'    => 'Kajur JTIK',
                    'status'          => 'waiting_signature',
                    'createdAt'       => '18 Nov 2026, 09:00 WIB'
                ]
            ],
            'excluded_documents' => [
                [
                    'fileName'    => '2507419999_Unknown.pdf',
                    'studentName' => 'Mahasiswa Tidak Dikenal',
                    'nim'         => '2507419999',
                    'reason'      => 'NIM tidak ditemukan di basis data'
                ]
            ]
        ];

        $htmlWithExcluded = $this->renderView(['batchResult' => $batchResultWithExcluded]);
        $this->assertStringContains('2507419999_Unknown.pdf', $htmlWithExcluded, 'Berkas dikeluarkan harus tampil di warning');
        $this->assertStringContains('NIM tidak ditemukan di basis data', $htmlWithExcluded, 'Alasan pengeluaran harus tampil');
        $this->assertStringContains('batch-excluded-card', $htmlWithExcluded, 'Komponen peringatan berkas dikeluarkan harus tampil');

        // Kasus 2: Tidak ada berkas yang dilewati/dikeluarkan
        $batchResultClean = [
            'batch_id'         => 'BATCH-20261118-0142',
            'doc_type_name'    => 'Surat Keterangan Mahasiswa Aktif',
            'total_submitted'  => 1,
            'submitted_at'     => '18 Nov 2026, 09:00 WIB',
            'documents'        => [
                [
                    'submission_code' => 'PGJ-2026-0241',
                    'fileName'        => '2507411087_Rani_Maharani.pdf',
                    'studentName'     => 'Rani Maharani',
                    'nim'             => '2507411087',
                    'targetSigner'    => 'Kajur JTIK',
                    'status'          => 'waiting_signature',
                    'createdAt'       => '18 Nov 2026, 09:00 WIB'
                ]
            ],
            'excluded_documents' => []
        ];

        $htmlClean = $this->renderView(['batchResult' => $batchResultClean]);
        $this->assertStringNotContains('batch-excluded-card', $htmlClean, 'Komponen peringatan tidak boleh tampil jika tidak ada berkas dikeluarkan');
    }

    public function testEmptyResultDoesNotRenderExampleData(): void {
        $html = $this->renderView(['batchResult' => []]);
        $this->assertStringContains('0 dokumen berhasil diajukan', $html, 'Hasil kosong harus menampilkan nol dokumen.');
        $this->assertStringNotContains('PGJ-2026-0000', $html, 'Hasil kosong tidak boleh membuat kode pengajuan contoh.');
        $this->assertStringNotContains('Kajur JTIK', $html, 'Hasil kosong tidak boleh menampilkan pejabat contoh.');
        $this->assertStringNotContains('Surat Keterangan Mahasiswa Aktif', $html, 'Hasil kosong tidak boleh menampilkan jenis dokumen contoh.');
    }

    public function testBatchSubmissionUsesUploadedFilesAndScopedValidation(): void {
        $controller = file_get_contents(BASE_PATH . '/app/Controllers/Staff/BatchSubmissionController.php');
        $view = file_get_contents(BASE_PATH . '/app/Views/staff/batch-submission/index.php');
        $this->assertStringContains("\$_FILES['documents']", $controller, 'Controller harus membaca file PDF yang benar-benar diunggah.');
        $this->assertStringContains('normalizeUploadedFiles($rawFiles)', $controller, 'File unggahan harus dinormalisasi sebelum divalidasi.');
        $this->assertStringContains('FileUpload::scanPdfMarkers', $controller, 'Penanda harus divalidasi dari isi PDF server-side.');
        $this->assertStringContains('findStudentByNim($nim, $context[\'student_unit_ids\'])', $controller, 'Mahasiswa harus dicari di cakupan unit staff.');
        $this->assertStringContains('filenameStudentIdentity', $controller, 'Format nama file NIM_Nama harus diverifikasi pada server.');
        $this->assertStringContains('normalizeStudentName($fileIdentity[\'name\'])', $controller, 'Nama pada file harus cocok dengan nama mahasiswa di database.');
        $this->assertStringContains('normalizeStudentName(match[2])', $view, 'UI harus mengecek NIM dan nama file sebelum autofill pemohon.');
        $this->assertStringContains('manual: file.manualSelection === true', $view, 'Pemilihan manual harus diteruskan ke validasi server.');
        $this->assertStringNotContains('DEFAULT_ROUTES_MAP', $view, 'UI tidak boleh memakai alur contoh yang di-hardcode.');
        $this->assertStringNotContains('FIGMA_PRESET_FILES', $view, 'UI tidak boleh menampilkan berkas demo.');
        $this->assertStringContains('documents[]', $view, 'UI harus mengirim berkas PDF aktual.');
    }

    public function testBatchFilesMustPassServerPreflightAndPersistFirstApprover(): void {
        $controller = file_get_contents(BASE_PATH . '/app/Controllers/Staff/BatchSubmissionController.php');
        $routes = file_get_contents(BASE_PATH . '/config/routes.php');
        $view = file_get_contents(BASE_PATH . '/app/Views/staff/batch-submission/index.php');
        $this->assertStringContains('public function validate(', $controller, 'Berkas harus dapat diperiksa sebelum dibuat sebagai pengajuan.');
        $this->assertStringContains('FileUpload::scanPdfMarkers', $controller, 'Pemeriksaan harus membaca isi PDF pada server.');
        $this->assertStringContains('expected_markers', $controller, 'UI harus mendapat daftar penanda wajib untuk setiap berkas.');
        $this->assertStringContains('das.approver_user_id', $controller, 'Approver langkah pertama harus tersimpan pada dokumen.');
        $this->assertStringContains("'applicant_user_id'          => (int) \$student['user_id']", $controller, 'Dokumen massal harus terhubung ke akun mahasiswa pemohon.');
        $this->assertStringContains("'current_step'               => 1", $controller, 'Pengajuan harus dimulai dari langkah pertama alur.');
        $this->assertStringContains("'/staff/batch/validate'", $routes, 'Endpoint pemeriksaan awal harus terdaftar.');
        $this->assertStringContains('validatePendingFiles()', $view, 'UI harus menjalankan preflight saat berkas atau alur berubah.');
        $this->assertStringContains('readyCount === batchFiles.length', $view, 'Pengajuan hanya dapat dikirim jika semua berkas lolos pemeriksaan.');
        $this->assertStringContains('batchValidationBanner', $view, 'Status pemeriksaan semua berkas harus terlihat.');
        $this->assertStringNotContains('Diperiksa saat pengajuan', $view, 'Status penanda tidak boleh ditunda sampai tombol ajukan ditekan.');
    }

    // Helper assertions
    private function assertTrue(bool $condition, string $message = ''): void {
        if (!$condition) {
            throw new \AssertionError($message ?: "Failed asserting that condition is true.");
        }
    }

    private function assertStringContains(string $needle, string $haystack, string $message = ''): void {
        if (strpos($haystack, $needle) === false) {
            throw new \AssertionError($message ?: "Failed asserting that string contains '{$needle}'.");
        }
    }

    private function assertStringNotContains(string $needle, string $haystack, string $message = ''): void {
        if (strpos($haystack, $needle) !== false) {
            throw new \AssertionError($message ?: "Failed asserting that string does not contain '{$needle}'.");
        }
    }
}
