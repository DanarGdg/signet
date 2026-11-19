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

        // 2. Tombol aksi sesuai Figma
        $this->assertStringContains('Lihat di Antrean', $html, 'Tombol Lihat di Antrean harus ada');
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
