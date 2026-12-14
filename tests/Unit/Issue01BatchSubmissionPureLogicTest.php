<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\BatchSubmissionController;
use RuntimeException;
use Throwable;

/**
 * Pengujian unit murni (tanpa koneksi DB) untuk Issue 01:
 * Pengajuan Massal — Deteksi Pemohon Fleksibel, Validasi Penuh & Penanda ADR-0016.
 */
class Issue01BatchSubmissionPureLogicTest {
    public function runAll(): array {
        $results = [];
        $methods = [
            'testFlexibleFilenameDetectionSupportsNimFirstNameFirstAndSeparators',
            'testPartialNameOrOsDuplicateSuffixMatchesWithNonBlockingWarning',
            'testNonMatchingNimReturnsNoMatch',
            'testCollectExistingQueueConflictsNormalizesFileNamesAndNims',
            'testFindOrphanSignatureMarkersInPdfDetectsUnboundTtdAndAllowsExactMatch',
            'testBuildValidatedRouteStepsRejectsDuplicateStructuralRoleAndNormalizesDosenLabel',
            'testIdempotencyStoreDeduplicatesCompletedBatchKeyPerUser',
            'testBatchViewJsLogicAndUiContracts',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')'
            );
        }
    }

    public function testFlexibleFilenameDetectionSupportsNimFirstNameFirstAndSeparators(): void {
        $exactCases = [
            ['4332301001_Danar Mahasiswa.pdf', '4332301001', 'Danar Mahasiswa'],
            ['Danar Mahasiswa_4332301001.pdf', '4332301001', 'Danar Mahasiswa'],
            ['4332301001-Danar Mahasiswa.pdf', '4332301001', 'Danar Mahasiswa'],
            ['Danar Mahasiswa-4332301001.pdf', '4332301001', 'Danar Mahasiswa'],
            ['4332301001 Danar Mahasiswa.pdf', '4332301001', 'Danar Mahasiswa'],
            ['Danar Mahasiswa 4332301001.pdf', '4332301001', 'Danar Mahasiswa'],
            ['4332301001_Danar_Mahasiswa.pdf', '4332301001', 'Danar Mahasiswa'],
            ['Danar-Mahasiswa_4332301001.pdf', '4332301001', 'Danar Mahasiswa'],
            // Panjang NIM bervariasi sesuai basis data (termasuk <4 digit atau alfanumerik)
            ['210741_Siti Rahma.pdf', '210741', 'Siti Rahma'],
            ['Siti Rahma_20230100123456.pdf', '20230100123456', 'Siti Rahma'],
            ['TI01_Budi Santoso.pdf', 'TI01', 'Budi Santoso'],
            ['Budi Santoso-007.pdf', '007', 'Budi Santoso'],
        ];

        foreach ($exactCases as [$fileName, $nim, $name]) {
            $res = BatchSubmissionController::matchFilenameToStudent($fileName, $nim, $name);
            $this->assertSame(true, $res['matched'] ?? null, "File {$fileName} harus cocok dengan NIM {$nim}.");
            $this->assertSame(true, $res['exact'] ?? null, "File {$fileName} harus cocok persis tanpa warning.");
            $this->assertTrue(array_key_exists('warning', $res), "File {$fileName} harus menyertakan key warning.");
            $this->assertSame(null, $res['warning'], "File {$fileName} tidak boleh menghasilkan warning.");
        }
    }

    public function testPartialNameOrOsDuplicateSuffixMatchesWithNonBlockingWarning(): void {
        $warningCases = [
            ['4332301001_Danar.pdf', '4332301001', 'Danar Mahasiswa'],
            ['Danar_4332301001.pdf', '4332301001', 'Danar Mahasiswa'],
            ['4332301001_Danar Mahasiswa (1).pdf', '4332301001', 'Danar Mahasiswa'],
            ['Danar Mahasiswa_4332301001 (2).pdf', '4332301001', 'Danar Mahasiswa'],
            ['4332301001-Danar Mhs.pdf', '4332301001', 'Danar Mahasiswa'],
        ];

        foreach ($warningCases as [$fileName, $nim, $name]) {
            $res = BatchSubmissionController::matchFilenameToStudent($fileName, $nim, $name);
            $this->assertSame(true, $res['matched'] ?? null, "File {$fileName} harus tetap terdeteksi berdasarkan NIM {$nim}.");
            $this->assertSame(false, $res['exact'] ?? null, "File {$fileName} harus ditandai tidak identik 100%.");
            $this->assertTrue(
                is_string($res['warning'] ?? null) && trim($res['warning']) !== '',
                "File {$fileName} harus menyertakan catatan peringatan ringan non-pemblokir."
            );
        }
    }

    public function testNonMatchingNimReturnsNoMatch(): void {
        $noMatchCases = [
            ['4332301999_Danar Mahasiswa.pdf', '4332301001', 'Danar Mahasiswa'],
            ['Surat_Aktif_Danar.pdf', '4332301001', 'Danar Mahasiswa'],
            ['Danar_Mahasiswa.pdf', '4332301001', 'Danar Mahasiswa'],
        ];

        foreach ($noMatchCases as [$fileName, $nim, $name]) {
            $res = BatchSubmissionController::matchFilenameToStudent($fileName, $nim, $name);
            $this->assertSame(false, $res['matched'] ?? null, "File {$fileName} tidak boleh cocok dengan NIM {$nim}.");
        }
    }

    public function testCollectExistingQueueConflictsNormalizesFileNamesAndNims(): void {
        $conflicts = BatchSubmissionController::collectExistingQueueConflicts([
            ['index' => 0, 'file_name' => '  4332301001_Danar.PDF ', 'nim' => ' 4332301001 '],
            ['index' => 1, 'file_name' => 'Surat_Lain.pdf', 'nim' => ''],
            'invalid-entry',
        ]);

        $this->assertSame(true, $conflicts['file_names']['4332301001_danar.pdf'] ?? false, 'Nama berkas antrean harus dinormalisasi lowercase.');
        $this->assertSame(true, $conflicts['file_names']['surat_lain.pdf'] ?? false, 'Nama berkas tanpa NIM tetap harus dicatat untuk cek duplikasi nama.');
        $this->assertSame(true, $conflicts['nims']['4332301001'] ?? false, 'NIM antrean harus dicatat untuk cek duplikasi NIM.');
        $this->assertSame(1, count($conflicts['nims']), 'NIM kosong tidak boleh dicatat sebagai konflik.');
    }

    /**
     * @param array<int, array{text:string, x:int, y:int}> $items
     */
    private function createMinimalPdf(array $items): string {
        $streamLines = [];
        foreach ($items as $item) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $item['text']);
            $x = (int) $item['x'];
            $y = (int) $item['y'];
            $streamLines[] = "BT\n/F1 12 Tf\n{$x} {$y} Td\n({$escaped}) Tj\nET";
        }
        $stream = implode("\n", $streamLines) . "\n";
        $len = strlen($stream);
        $pdf = "%PDF-1.4\n"
            . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            . "4 0 obj << /Length {$len} >> stream\n{$stream}endstream endobj\n"
            . "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 6\n"
            . "0000000000 65535 f \n"
            . "0000000009 00000 n \n"
            . "0000000058 00000 n \n"
            . "0000000115 00000 n \n"
            . "0000000241 00000 n \n"
            . "0000000350 00000 n \n"
            . "trailer << /Size 6 /Root 1 0 R >>\n"
            . "startxref\n{$xrefPos}\n%%EOF\n";
        $path = sys_get_temp_dir() . '/issue01_pure_' . bin2hex(random_bytes(6)) . '.pdf';
        file_put_contents($path, $pdf);
        return $path;
    }

    public function testFindOrphanSignatureMarkersInPdfDetectsUnboundTtdAndAllowsExactMatch(): void {
        $pdfClean = $this->createMinimalPdf([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);
        $pdfOrphanNumbered = $this->createMinimalPdf([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 72, 'y' => 180],
        ]);
        $pdfOrphanSingle = $this->createMinimalPdf([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd}}', 'x' => 360, 'y' => 520],
        ]);
        try {
            $cleanRes = BatchSubmissionController::findOrphanSignatureMarkersInPdf($pdfClean, ['{{ttd_1}}']);
            $this->assertSame(true, $cleanRes['success'] ?? null, 'PDF tanpa penanda yatim harus sukses.');
            $this->assertSame([], $cleanRes['orphan_markers'] ?? null, 'PDF bersih tidak boleh melaporkan penanda yatim.');

            $orphanNumRes = BatchSubmissionController::findOrphanSignatureMarkersInPdf($pdfOrphanNumbered, ['{{ttd_1}}']);
            $this->assertSame(true, $orphanNumRes['success'] ?? null, 'Scan PDF ber-orphan harus sukses dipindai.');
            $this->assertSame(['{{ttd_2}}'], $orphanNumRes['orphan_markers'] ?? null, '{{ttd_2}} yang tidak terikat langkah sign harus terdeteksi sebagai orphan.');

            $orphanSingleRes = BatchSubmissionController::findOrphanSignatureMarkersInPdf($pdfOrphanSingle, ['{{ttd_1}}']);
            $this->assertSame(['{{ttd}}'], $orphanSingleRes['orphan_markers'] ?? null, '{{ttd}} yang tidak terikat langkah sign harus terdeteksi sebagai orphan.');
        } finally {
            @unlink($pdfClean);
            @unlink($pdfOrphanNumbered);
            @unlink($pdfOrphanSingle);
        }
    }

    public function testBuildValidatedRouteStepsRejectsDuplicateStructuralRoleAndNormalizesDosenLabel(): void {
        $positions = [
            1 => ['id' => 1, 'holder_user_id' => 3, 'short_role' => 'Kaprodi', 'holder_name' => 'Kaprodi TI'],
            2 => ['id' => 2, 'holder_user_id' => 4, 'short_role' => 'Kajur', 'holder_name' => 'Kajur JTIK'],
            3 => ['id' => 3, 'holder_user_id' => 11, 'short_role' => 'Kepala Program Studi', 'holder_name' => 'Kaprodi RKS'],
            5 => ['id' => 5, 'holder_user_id' => 5, 'short_role' => 'Dosen Penguji / Pembimbing', 'holder_name' => 'Dr. Budi'],
            7 => ['id' => 7, 'holder_user_id' => 7, 'short_role' => 'Dosen Jurusan TIK', 'holder_name' => 'Dr. Rina'],
        ];

        // 1. Duplikasi Jabatan Struktural (dua Kaprodi berbeda unit/label) harus ditolak
        $dupStructural = BatchSubmissionController::buildValidatedRouteSteps([
            ['position_id' => 1, 'action_type' => 'verify'],
            ['position_id' => 3, 'action_type' => 'sign'],
        ], $positions);
        $this->assertSame(false, $dupStructural['success'] ?? null, 'Duplikasi jabatan struktural Kaprodi harus ditolak.');
        $this->assertTrue(
            str_contains(strtolower((string) ($dupStructural['message'] ?? '')), 'duplikat'),
            'Pesan error harus menjelaskan duplikasi jabatan struktural. Dapat: ' . ($dupStructural['message'] ?? '')
        );

        // 2. Multi-Dosen fungsional diizinkan dan dinormalisasi ke role_label = 'Dosen'
        $multiDosen = BatchSubmissionController::buildValidatedRouteSteps([
            ['position_id' => 5, 'action_type' => 'verify'],
            ['position_id' => 7, 'action_type' => 'sign'],
            ['position_id' => 2, 'action_type' => 'sign'],
        ], $positions);
        $this->assertSame(true, $multiDosen['success'] ?? null, 'Multi-Dosen fungsional + Kajur harus diterima. Error: ' . ($multiDosen['message'] ?? ''));
        $steps = $multiDosen['steps'] ?? [];
        $this->assertSame('Dosen', $steps[0]['role_label'] ?? null, 'Langkah dosen fungsional 1 harus memakai role_label kanonik Dosen.');
        $this->assertSame('Dosen', $steps[1]['role_label'] ?? null, 'Langkah dosen fungsional 2 harus memakai role_label kanonik Dosen.');
        $this->assertSame('Kajur', $steps[2]['role_label'] ?? null, 'Langkah jabatan struktural Kajur tetap memakai label Kajur.');
        $this->assertSame('{{ttd_1}}', $steps[1]['signature_marker'] ?? null, 'Langkah sign pertama mendapat {{ttd_1}}.');
        $this->assertSame('{{ttd_2}}', $steps[2]['signature_marker'] ?? null, 'Langkah sign kedua mendapat {{ttd_2}}.');

        // 3. Normalisasi pasca-resolveRouteForStudent menjaga label kanonik 'Dosen' meski short_role dosen non-struktural berubah
        $postResolved = BatchSubmissionController::normalizeResolvedRouteStepLabels([
            ['role_label' => 'Dosen Penguji / Pembimbing'],
            ['role_label' => 'Lektor'],
            ['role_label' => 'Kaprodi'],
            ['role_label' => 'Kajur'],
        ]);
        $this->assertSame('Dosen', $postResolved[0]['role_label'], 'Dosen Penguji / Pembimbing harus dinormalkan ke Dosen.');
        $this->assertSame('Dosen', $postResolved[1]['role_label'], 'Lektor harus dinormalkan ke Dosen.');
        $this->assertSame('Kaprodi', $postResolved[2]['role_label'], 'Kaprodi tetap Kaprodi.');
        $this->assertSame('Kajur', $postResolved[3]['role_label'], 'Kajur tetap Kajur.');
    }

    public function testIdempotencyStoreDeduplicatesCompletedBatchKeyPerUser(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $token = BatchSubmissionController::generateIdempotencyToken();
        $this->assertTrue(strlen($token) >= 16, 'Token idempotensi harus cukup acak dan panjang.');
        $this->assertSame(null, BatchSubmissionController::readIdempotencyRecord(1002, $token), 'Token baru belum boleh tercatat.');

        BatchSubmissionController::writeIdempotencyRecord(1002, $token, [
            'status'       => 'completed',
            'batch_result' => ['batch_id' => 'BATCH-TEST-1', 'total_submitted' => 2],
        ]);
        $stored = BatchSubmissionController::readIdempotencyRecord(1002, $token);
        $this->assertSame('completed', $stored['status'] ?? null, 'Record completed harus terbaca untuk user yang sama.');
        $this->assertSame(null, BatchSubmissionController::readIdempotencyRecord(1001, $token), 'Record idempotensi harus terisolasi per user.');

        BatchSubmissionController::clearIdempotencyRecord(1002, $token);
        $this->assertSame(null, BatchSubmissionController::readIdempotencyRecord(1002, $token), 'Record yang dihapus tidak boleh terbaca lagi.');

        // Cek TTL expiry untuk status processing agar tidak terkunci 409 permanen
        $this->assertSame(false, BatchSubmissionController::isIdempotencyProcessingExpired(['started_at' => 1000], 1060), 'Record processing 60 detik belum kedaluwarsa.');
        $this->assertSame(true, BatchSubmissionController::isIdempotencyProcessingExpired(['started_at' => 1000], 1120), 'Record processing >=120 detik harus dianggap kedaluwarsa.');
        $this->assertSame(true, BatchSubmissionController::isIdempotencyProcessingExpired([], 1120), 'Record tanpa started_at harus dianggap kedaluwarsa.');
    }

    public function testBatchViewJsLogicAndUiContracts(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/batch-submission/index.php';
        $html = file_get_contents($viewPath);
        if ($html === false) {
            throw new RuntimeException('Gagal membaca view batch-submission/index.php.');
        }

        // 1. Tombol "Ubah pemohon" selalu tampil (tidak dibatasi file.manualSelection)
        if (!preg_match('/function\s+renderTable\s*\(\s*\)\s*\{(.*?)\n\}/s', $html, $renderTableMatch)) {
            throw new RuntimeException('Fungsi JS renderTable() tidak ditemukan.');
        }
        $renderTableBody = $renderTableMatch[1];
        $this->assertTrue(
            str_contains($renderTableBody, 'Ubah pemohon')
            && !str_contains($renderTableBody, '${file.manualSelection ? `<button type="button" class="btn-select-student"'),
            'Tombol "Ubah pemohon" harus selalu tersedia pada baris pemohon (baik otomatis maupun manual).'
        );

        // 2. Validasi inkremental mengirim existing_queue lintas seluruh antrean
        $this->assertTrue(
            str_contains($html, "formData.append('existing_queue'") && str_contains($html, 'const existingQueue = []'),
            'Validasi inkremental harus mengirim existing_queue berisi seluruh baris non-pending di antrean.'
        );

        // 3. Proteksi idempotensi & anti-double-submit pada form dan XHR
        $this->assertTrue(
            str_contains($html, 'id="hiddenIdempotencyKey"')
            && str_contains($html, 'X-Idempotency-Key')
            && str_contains($html, 'isSubmittingBatch'),
            'View Pengajuan Massal harus menyertakan input idempotency_key, header X-Idempotency-Key, dan guard isSubmittingBatch.'
        );

        // 4. Eksekusi langsung fungsi JS deteksi nama berkas & klasifikasi jabatan melalui Node.js
        if (!preg_match('/<script>(.*)<\/script>/s', $html, $scriptMatch)) {
            throw new RuntimeException('Blok <script> tidak ditemukan di batch-submission/index.php.');
        }
        $jsSource = preg_replace('/<\?=.*?\?>/s', '""', $scriptMatch[1]);
        $jsSource = str_replace(
            ['const MASTER_STUDENTS = "";', 'const MAX_FILES = "";'],
            [
                'const MASTER_STUDENTS = [{ name: "Danar Mahasiswa", nim_nip: "4332301001", unit_name: "Teknik Informatika" }, { name: "Siti Rahma", nim_nip: "210741", unit_name: "RKS" }];',
                'const MAX_FILES = 20;',
            ],
            (string) $jsSource
        );

        $harness = <<<'JS'
const document = {
    addEventListener: () => {},
    getElementById: () => ({ value: '', style: {}, classList: { toggle: () => {}, add: () => {}, remove: () => {} } })
};
const window = { crypto: null };
JS . "\n" . $jsSource . "\n" . <<<'JS'
const c1 = matchStudentFromFilename('Danar Mahasiswa_4332301001.pdf');
const c2 = matchStudentFromFilename('4332301001-Danar Mahasiswa.pdf');
const c3 = matchStudentFromFilename('4332301001 Danar (1).pdf');
const c4 = matchStudentFromFilename('210741_Siti Rahma.pdf');
const c5 = matchStudentFromFilename('9999999999_Bukan_Mahasiswa.pdf');
const dupCheck = hasDuplicateStructuralPosition([{ structuralPositionId: 10 }, { structuralPositionId: 10 }]);
const distinctKaprodiCheck = hasDuplicateStructuralPosition([{ structuralPositionId: 10 }, { structuralPositionId: 11 }]);
const multiDosenCheck = hasDuplicateStructuralPosition([{ structuralPositionId: null }, { structuralPositionId: null }, { structuralPositionId: 10 }]);
const dupUserCheck = hasDuplicateApproverUser([{ approverUserId: 5 }, { approverUserId: 5 }]);
console.log(JSON.stringify({
    c1Nim: c1 && c1.student.nim_nip, c1Exact: c1 && c1.exact, c1Warn: c1 && c1.warning,
    c2Nim: c2 && c2.student.nim_nip, c2Exact: c2 && c2.exact,
    c3Nim: c3 && c3.student.nim_nip, c3Exact: c3 && c3.exact, c3HasWarn: Boolean(c3 && c3.warning),
    c4Nim: c4 && c4.student.nim_nip, c4Exact: c4 && c4.exact,
    c5Null: c5 === null,
    dupCheck,
    distinctKaprodiCheck,
    multiDosenCheck,
    dupUserCheck,
    canonDosen: canonicalStepRole('Dosen Penguji / Pembimbing'),
    canonKajur: canonicalStepRole('Kajur'),
}));
JS;

        $tmpJs = sys_get_temp_dir() . '/issue01_batch_js_' . bin2hex(random_bytes(6)) . '.js';
        file_put_contents($tmpJs, $harness);
        try {
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = proc_open('node ' . escapeshellarg($tmpJs), $descriptors, $pipes, BASE_PATH);
            if (!is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan Node.js untuk verifikasi JS view.');
            }
            fclose($pipes[0]);
            $stdout = (string) stream_get_contents($pipes[1]);
            $stderr = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            if ($code !== 0) {
                throw new RuntimeException("Eksekusi JS batch-submission gagal (exit {$code}): {$stderr}");
            }
            $out = json_decode(trim($stdout), true);
            if (!is_array($out)) {
                throw new RuntimeException("Output JS bukan JSON valid: {$stdout}");
            }
            $this->assertSame('4332301001', $out['c1Nim'] ?? null, 'JS harus mendeteksi Nama_NIM.pdf.');
            $this->assertSame(true, $out['c1Exact'] ?? null, 'JS Nama_NIM.pdf cocok persis.');
            $this->assertSame('4332301001', $out['c2Nim'] ?? null, 'JS harus mendeteksi NIM-Nama.pdf.');
            $this->assertSame('4332301001', $out['c3Nim'] ?? null, 'JS harus tetap mendeteksi NIM dengan nama parsial + (1).');
            $this->assertSame(false, $out['c3Exact'] ?? null, 'JS nama parsial + (1) bukan exact match.');
            $this->assertSame(true, $out['c3HasWarn'] ?? null, 'JS nama parsial + (1) harus menghasilkan peringatan non-pemblokir.');
            $this->assertSame('210741', $out['c4Nim'] ?? null, 'JS harus mendukung panjang NIM aktif dari database.');
            $this->assertSame(true, $out['c5Null'] ?? null, 'JS tidak boleh mencocokkan NIM di luar cakupan.');
            $this->assertSame(true, $out['dupCheck'] ?? null, 'JS harus mendeteksi duplikasi jabatan struktural yang sama.');
            $this->assertSame(false, $out['distinctKaprodiCheck'] ?? null, 'JS harus mengizinkan dua jabatan struktural berbeda.');
            $this->assertSame(false, $out['multiDosenCheck'] ?? null, 'JS harus mengizinkan multi-Dosen.');
            $this->assertSame(true, $out['dupUserCheck'] ?? null, 'JS harus mendeteksi duplikasi personil approver_user_id.');
            $this->assertSame('Dosen', $out['canonDosen'] ?? null, 'JS harus menormalkan dosen fungsional ke Dosen.');
            $this->assertSame('Kajur', $out['canonKajur'] ?? null, 'JS harus mempertahankan label jabatan struktural.');
        } finally {
            @unlink($tmpJs);
        }
    }
}
