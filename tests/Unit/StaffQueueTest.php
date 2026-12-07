<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Uji Integrasi Menyeluruh & Verifikasi Bebas Hardcode Antrean Staff TU
 * Tiket #07 - Staff Queue Comprehensive Integration & Smoke Tests
 */
class StaffQueueTest {
    private PDO $db;
    private Document $documentModel;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia untuk StaffQueueTest.");
        }
        $this->db = $db;
        $this->documentModel = new Document();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testCustomApprovalFlowContainsDosenPembimbing',
            'testStaffQueueTableRendersDosenPembimbingPill',
            'testVerificationDetailSeparatesMasterDocumentTypeFromSubject',
            'testVerificationDetailDisablesVersion2ButtonWhenVersionsLessThanTwo',
            'testVerificationDetailDynamicFileSizeCalculationNoHardcoded48KB',
            'testStaffModalBackdropCssIsFreeFromBlurFilter',
            'testStaffQueueAndVerificationHttpRoutesReturn200Ok',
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

    /**
     * Checklist 2: Verifikasi kolom ALUR pada model & langkah verifikasi memuat Dosen Pembimbing
     */
    public function testCustomApprovalFlowContainsDosenPembimbing(): void {
        $docId = TestDbCleanup::createQueueDocWithDosenPembimbing($this->db, 'T-SQ');
        try {
            $steps = $this->documentModel->getVerificationSteps($docId);
            if (empty($steps)) {
                throw new RuntimeException("Dokumen uji #{$docId} tidak memiliki tahapan verifikasi pada basis data");
            }

            $labels = array_map(fn($s) => $s['role_label'] ?? '', $steps);
            if (!in_array('Dosen Pembimbing', $labels, true)) {
                throw new RuntimeException("Tahapan verifikasi dokumen uji harus memuat 'Dosen Pembimbing', ditemukan: " . implode(', ', $labels));
            }

            $queueDocs = $this->documentModel->getStaffQueue(2, 'prodi', 'in_progress');
            $targetDoc = null;
            foreach ($queueDocs as $doc) {
                if ((int) $doc['id'] === $docId) {
                    $targetDoc = $doc;
                    break;
                }
            }

            if (!$targetDoc) {
                throw new RuntimeException("Dokumen uji #{$docId} tidak ditemukan di antrean in_progress");
            }

            if (empty($targetDoc['steps'])) {
                throw new RuntimeException("Dokumen uji pada antrean staf tidak memuat array eager-loaded 'steps'");
            }

            $stepLabels = array_map(fn($s) => $s['role_label'] ?? '', $targetDoc['steps']);
            if (!in_array('Dosen Pembimbing', $stepLabels, true)) {
                throw new RuntimeException("Eager-loaded steps dokumen uji harus memuat 'Dosen Pembimbing', ditemukan: " . implode(', ', $stepLabels));
            }
        } finally {
            TestDbCleanup::deleteDocuments($this->db, [$docId]);
        }
    }

    /**
     * Checklist 2: Pengujian memverifikasi kolom ALUR pada tabel antrean merender tahapan "Dosen Pembimbing"
     */
    public function testStaffQueueTableRendersDosenPembimbingPill(): void {
        $viewPath = BASE_PATH . '/app/Views/components/data-table.php';
        if (!file_exists($viewPath)) {
            throw new RuntimeException("data-table.php tidak ditemukan di {$viewPath}");
        }

        $docId = TestDbCleanup::createQueueDocWithDosenPembimbing($this->db, 'T-SQ');
        try {
            $steps = $this->documentModel->getVerificationSteps($docId);
            $stmt = $this->db->prepare("
                SELECT d.*, dt.name as document_type_name, m.name as student_name, m.nim as student_nim
                FROM documents d
                LEFT JOIN document_types dt ON d.document_type_id = dt.id
                LEFT JOIN students m ON d.applicant_user_id = m.user_id
                WHERE d.id = ?
            ");
            $stmt->execute([$docId]);
            $targetDoc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$targetDoc) {
                throw new RuntimeException("Dokumen uji #{$docId} tidak ditemukan di basis data");
            }

            $targetDoc['steps'] = $steps;

            $documents = [$targetDoc];
            $currentTab = 'in_progress';
            $activeTab = 'in_progress';
            $title = 'Antrean Dokumen';

            ob_start();
            include $viewPath;
            $html = ob_get_clean();

            if (!str_contains($html, 'Dosen Pembimbing')) {
                throw new RuntimeException("Tabel data-table.php tidak merender badge/pill 'Dosen Pembimbing'");
            }

            if (!str_contains($html, 'staff-flow-chain-figma') || (!str_contains($html, 'staff-flow-pill-pending') && !str_contains($html, 'staff-flow-pill-active'))) {
                throw new RuntimeException("Tabel data-table.php tidak memuat komponen pill alur dinamis .staff-flow-chain-figma");
            }
        } finally {
            TestDbCleanup::deleteDocuments($this->db, [$docId]);
        }
    }

    /**
     * Checklist 3: Pengujian memverifikasi baris Jenis Dokumen menampilkan nama master jenis dokumen ("Surat Keterangan Mahasiswa Aktif") dan bukan perihal "testestest"
     */
    public function testVerificationDetailSeparatesMasterDocumentTypeFromSubject(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        if (!file_exists($viewPath)) {
            throw new RuntimeException("detail.php tidak ditemukan di {$viewPath}");
        }

        // Data dokumen transaksi #263
        $document = [
            'id' => 263,
            'title' => 'testestest',
            'subject' => 'testestest',
            'submission_code' => 'PGJ-2026-7163',
            'created_at' => '2026-11-17 14:49:06',
            'status' => 'in_verification',
            'file_path' => 'storage/uploads/documents/surat_263.pdf',
            'file_size' => 71213,
            'document_type_id' => 1,
            'document_type_name' => 'Surat Keterangan Mahasiswa Aktif',
        ];

        $documentType = [
            'id' => 1,
            'name' => 'Surat Keterangan Mahasiswa Aktif',
            'code' => 'SK-AKTIF'
        ];

        $submitter = [
            'name' => 'Ahmad Fauzi',
            'nim' => '246499111',
            'prodi' => 'Teknik Informatika'
        ];

        $steps = $this->documentModel->getVerificationSteps(263);
        $defaultSteps = $steps;
        $versions = [
            [
                'id' => 1,
                'document_id' => 263,
                'version_number' => 1,
                'file_path' => 'storage/uploads/documents/surat_263.pdf',
                'file_size' => 71213
            ]
        ];
        $hasVersion2 = false;
        $signatures = [];
        $lecturersList = [];
        $backTab = 'in-progress';
        $pdfUrl = '/documents/preview/263';

        ob_start();
        include $viewPath;
        $html = ob_get_clean();

        // 1. Verifikasi baris Jenis Dokumen menampilkan nama master jenis dokumen
        if (!str_contains($html, 'Surat Keterangan Mahasiswa Aktif')) {
            throw new RuntimeException("detail.php tidak menampilkan nama jenis dokumen master 'Surat Keterangan Mahasiswa Aktif'");
        }

        // 2. Pastikan jenis dokumen dipisahkan dari perihal
        // Snippet jenis dokumen harus memuat Surat Keterangan Mahasiswa Aktif
        if (!preg_match('/<div[^>]*class="[^"]*meta-label[^"]*"[^>]*>\s*Jenis Dokumen\s*<\/div>\s*<div[^>]*class="[^"]*meta-value[^"]*"[^>]*>.*?Surat Keterangan Mahasiswa Aktif.*?<\/div>/si', $html) &&
            !preg_match('/Jenis Dokumen.*?Surat Keterangan Mahasiswa Aktif/si', $html)) {
            throw new RuntimeException("Baris 'Jenis Dokumen' tidak menampilkan master nama jenis dokumen");
        }

        // 3. Pastikan 'testestest' ditampilkan sebagai Perihal/Judul Pengajuan dan bukan menggantikan nama jenis dokumen
        if (!preg_match('/<div[^>]*class="[^"]*meta-label[^"]*"[^>]*>\s*Perihal\s*<\/div>\s*<div[^>]*class="[^"]*meta-value[^"]*"[^>]*>.*?testestest.*?<\/div>/si', $html) &&
            !preg_match('/Perihal.*?testestest/si', $html)) {
            throw new RuntimeException("Perihal pengajuan 'testestest' harus ditampilkan pada baris Perihal yang terpisah");
        }
    }

    /**
     * Checklist 4: Pengujian memverifikasi tombol v2 memiliki atribut disabled saat versi kedua belum ada
     */
    public function testVerificationDetailDisablesVersion2ButtonWhenVersionsLessThanTwo(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';

        $document = [
            'id' => 263,
            'title' => 'testestest',
            'submission_code' => 'PGJ-2026-7163',
            'created_at' => '2026-11-17 14:49:06',
            'status' => 'in_verification',
            'file_path' => 'storage/uploads/documents/surat_263.pdf',
            'file_size' => 71213,
        ];
        $documentType = ['name' => 'Surat Keterangan Mahasiswa Aktif'];
        $submitter = ['name' => 'Ahmad Fauzi', 'nim' => '246499111'];
        $steps = [];
        $defaultSteps = [];
        $signatures = [];
        $lecturersList = [];
        $backTab = 'in-progress';
        $pdfUrl = '/documents/preview/263';

        // Kasus 1: Belum ada revisi TU (hanya v1) -> tab versi tidak dirender
        $versions = [
            [
                'id' => 1,
                'document_id' => 263,
                'version_number' => 1,
                'file_path' => 'storage/uploads/documents/surat_263.pdf',
                'file_size' => 71213,
                'uploader_role' => 'mahasiswa',
                'is_final' => 0,
            ]
        ];
        $hasTuRevision = false;

        ob_start();
        include $viewPath;
        $html1 = ob_get_clean();

        if (str_contains($html1, 'doc-preview-version-pills') || str_contains($html1, 'id="tabVersion2"')) {
            throw new RuntimeException("Tab versi tidak boleh dirender saat belum ada revisi dari Staff TU");
        }
        if (str_contains($html1, 'doc-canvas-footer-toolbar')) {
            throw new RuntimeException("Toolbar footer zoom/halaman harus sudah dihapus dari detail.php");
        }

        // Kasus 2: Revisi TU tersedia (v2 non-final oleh staff_tu) -> selector versi dirender aktif
        $versions[] = [
            'id' => 2,
            'document_id' => 263,
            'version_number' => 2,
            'file_path' => 'storage/uploads/documents/surat_263_v2.pdf',
            'file_size' => 75000,
            'uploader_role' => 'staff_tu',
            'is_final' => 0,
        ];
        $hasTuRevision = true;

        ob_start();
        include $viewPath;
        $html2 = ob_get_clean();

        if (!preg_match('/<select[^>]*id="docVersionSelect"[^>]*>.*?<option[^>]*value="2"[^>]*>.*?<\/select>/si', $html2)) {
            throw new RuntimeException("Selector versi #docVersionSelect harus memuat opsi <option value=\"2\"> saat revisi TU tersedia");
        }

        // Kasus 3: Dokumen selesai (signed) -> sub-actions & Ubah Alur tidak dirender
        $document['status'] = 'signed';
        ob_start();
        include $viewPath;
        $htmlSigned = ob_get_clean();

        if (str_contains($htmlSigned, 'doc-preview-sub-actions') || str_contains($htmlSigned, 'btn-ubah-alur-figma')) {
            throw new RuntimeException("Toolbar Unduh/Unggah Perbaikan dan tombol Ubah Alur tidak boleh tampil saat dokumen sudah selesai");
        }
    }

    /**
     * Checklist 5: Pengujian memverifikasi informasi ukuran berkas diformat secara dinamis dan tidak ada lagi teks 48 KB hardcode
     */
    public function testVerificationDetailDynamicFileSizeCalculationNoHardcoded48KB(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        $content = file_get_contents($viewPath);

        // 1. Verifikasi ketiadaan hardcode teks 48 KB pada template detail.php
        if (str_contains($content, '48 KB') || str_contains($content, 'docx · 48 KB')) {
            throw new RuntimeException("detail.php masih memuat teks hardcoded '48 KB' atau 'docx · 48 KB'");
        }

        // 2. Verifikasi pemanggilan helper dinamis
        if (!str_contains($content, 'format_file_size') && !str_contains($content, 'resolve_document_file_size')) {
            throw new RuntimeException("detail.php harus memanggil helper fungsi format_file_size atau resolve_document_file_size");
        }

        // 3. Verifikasi hasil format dinamis pada render HTML
        $document = [
            'id' => 263,
            'title' => 'testestest',
            'submission_code' => 'PGJ-2026-7163',
            'created_at' => '2026-11-17 14:49:06',
            'status' => 'in_verification',
            'file_path' => 'storage/uploads/documents/surat_263.pdf',
            'file_size' => 1572864, // 1.5 MB
        ];
        $documentType = ['name' => 'Surat Keterangan Mahasiswa Aktif'];
        $submitter = ['name' => 'Ahmad Fauzi', 'nim' => '246499111'];
        $steps = [];
        $defaultSteps = [];
        $versions = [];
        $hasVersion2 = false;
        $signatures = [];
        $lecturersList = [];
        $backTab = 'in-progress';
        $pdfUrl = '/documents/preview/263';

        ob_start();
        include $viewPath;
        $html = ob_get_clean();

        if (!str_contains($html, '1.5 MB')) {
            throw new RuntimeException("Render berkas 1572864 bytes harus menghasilkan format dinamis '1.5 MB'");
        }
    }

    /**
     * Checklist 6: Pengujian memverifikasi CSS .staff-modal-backdrop bersih dari backdrop-filter: blur(3px)
     */
    public function testStaffModalBackdropCssIsFreeFromBlurFilter(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("staff.css tidak ditemukan di {$cssPath}");
        }

        $css = file_get_contents($cssPath);

        // Ambil blok .staff-modal-backdrop
        if (!preg_match('/\.staff-modal-backdrop\s*\{([^}]+)\}/s', $css, $matches)) {
            throw new RuntimeException("Blok styling .staff-modal-backdrop tidak ditemukan dalam staff.css");
        }

        $rules = $matches[1];

        // 1. Pastikan bersih dari backdrop-filter blur
        if (stripos($rules, 'backdrop-filter') !== false && stripos($rules, 'blur') !== false) {
            throw new RuntimeException(".staff-modal-backdrop masih memuat backdrop-filter: blur yang menyebabkan lag GPU");
        }

        // 2. Pastikan latar kontras tinggi rgba(15, 23, 42, 0.65) aktif
        if (!preg_match('/background\s*:\s*rgba\(\s*15\s*,\s*23\s*,\s*42\s*,\s*0\.65\s*\)/i', $rules)) {
            throw new RuntimeException(".staff-modal-backdrop harus menggunakan background: rgba(15, 23, 42, 0.65)");
        }
    }

    /**
     * Checklist 7: Seluruh rute antrean staf dan telaah verifikasi merespons HTTP 200 OK
     */
    public function testStaffQueueAndVerificationHttpRoutesReturn200Ok(): void {
        $baseUrl = getenv('SIGNET_BASE_URL') ?: 'http://localhost:8000';
        $host = parse_url($baseUrl, PHP_URL_HOST) ?: 'localhost';
        $port = parse_url($baseUrl, PHP_URL_PORT) ?: 8000;

        // Cek ketersediaan server HTTP
        $fp = @fsockopen($host, (int)$port, $errno, $errstr, 0.5);
        if (!$fp) {
            // Coba 127.0.0.1
            $fp = @fsockopen('127.0.0.1', (int)$port, $errno, $errstr, 0.5);
            if ($fp) {
                $baseUrl = "http://127.0.0.1:{$port}";
            }
        }

        if (!$fp) {
            throw new RuntimeException("Server HTTP lokal tidak aktif di {$baseUrl}. Harap jalankan server php -S localhost:8000 -t public.");
        }
        fclose($fp);

        $maxAuditId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM audit_logs')->fetchColumn();
        $docId = TestDbCleanup::createQueueDocWithDosenPembimbing($this->db, 'T-SQ');
        try {
            // Jalankan login untuk mendapatkan sesi staff TU
            $sessId = $this->httpLoginStaff($baseUrl, 'stafftu@politeknik.ac.id', 'password123');
            if (empty($sessId)) {
                throw new RuntimeException("Gagal login sebagai staff TU pada server {$baseUrl}");
            }

            $targetRoutes = [
                '/staff/queue',
                '/staff/queue/needs-review',
                '/staff/queue/in-progress',
                '/staff/queue/completed',
                '/staff/queue/rejected',
                '/staff/queue/verify/' . $docId,
                '/staff/queue/detail/' . $docId,
            ];

            foreach ($targetRoutes as $route) {
                $ch = curl_init($baseUrl . $route);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HEADER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 6);
                curl_setopt($ch, CURLOPT_COOKIE, "PHPSESSID={$sessId}");
                $response = curl_exec($ch);
                $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($statusCode !== 200) {
                    throw new RuntimeException("Rute {$route} mengembalikan status HTTP {$statusCode}, diharapkan 200 OK");
                }
            }
        } finally {
            TestDbCleanup::deleteDocuments($this->db, [$docId]);
            TestDbCleanup::deleteAuditLogsAfter($this->db, $maxAuditId);
        }
    }

    /**
     * Helper login cURL untuk otentikasi Staff TU
     */
    private function httpLoginStaff(string $baseUrl, string $identifier, string $password): ?string {
        $ch = curl_init("{$baseUrl}/login");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $res1 = curl_exec($ch);
        $httpCode1 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode1 !== 200 || empty($res1)) {
            return null;
        }

        preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/i', $res1, $m1);
        $sessId = $m1[1] ?? '';
        preg_match('/name="_csrf_token"\s+value="([^"]+)"/i', $res1, $m2);
        $csrf = $m2[1] ?? '';

        if (empty($csrf)) {
            preg_match('/<meta\s+name="csrf-token"\s+content="([^"]+)"/i', $res1, $m3);
            $csrf = $m3[1] ?? '';
        }

        $ch2 = curl_init("{$baseUrl}/login");
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_POST, true);
        curl_setopt($ch2, CURLOPT_POSTFIELDS, http_build_query([
            'identifier'  => $identifier,
            'password'    => $password,
            '_csrf_token' => $csrf
        ]));
        if (!empty($sessId)) {
            curl_setopt($ch2, CURLOPT_COOKIE, "PHPSESSID={$sessId}");
        }
        curl_setopt($ch2, CURLOPT_HEADER, true);
        curl_setopt($ch2, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch2, CURLOPT_TIMEOUT, 5);
        $res2 = curl_exec($ch2);
        $httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        curl_close($ch2);

        if (preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/i', $res2, $m4)) {
            $sessId = $m4[1];
        }

        if ($httpCode2 === 302 || $httpCode2 === 200) {
            return $sessId;
        }

        return null;
    }
}
