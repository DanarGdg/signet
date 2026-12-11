<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use App\Models\StaffSubmission;
use Core\Database;
use PDO;
use RuntimeException;

class StaffDashboardTest {
    private Document $documentModel;
    private PDO $db;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
        $this->documentModel = new Document();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffDashboardStatsStructureAndCounts',
            'testStaffDashboardStatsJurusanScoping',
            'testOldestStaffQueueDocumentsDynamicFlow',
            'testOldestStaffQueueNonExistentUnitReturnsEmpty',
            'testBerandaViewRenderWithLiveAndEmptyData',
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

    public function testBerandaViewRenderWithLiveAndEmptyData(): void {
        // 1. Uji render view dengan koleksi dokumen kosong (Empty State)
        ob_start();
        $user = [
            'name'               => 'Siti Staff',
            'academic_unit_type' => 'prodi',
            'unit_name'          => 'Teknik Informatika',
        ];
        $stats = [
            ['label' => 'Perlu Diperiksa', 'value' => 0, 'icon' => 'icon_clipboard_info.svg'],
            ['label' => 'Menunggu Pejabat', 'value' => 0, 'icon' => 'icon_sign_badge.svg'],
            ['label' => 'Pengajuan dalam Proses', 'value' => 0, 'icon' => 'icon_flow_route.svg'],
            ['label' => 'Permintaan Dosen', 'value' => 0, 'icon' => 'icon_user.svg'],
        ];
        $quickActions = [];
        $banners = [];
        $oldestDocuments = [];

        require BASE_PATH . '/app/Views/staff/beranda/index.php';
        $htmlEmpty = ob_get_clean();

        if (str_contains($htmlEmpty, 'Bagas Wicaksono')) {
            throw new RuntimeException("View masih memuat string mock hardcoded 'Bagas Wicaksono'");
        }
        if (!str_contains($htmlEmpty, 'Tidak ada antrean dokumen')) {
            throw new RuntimeException("View harus merender empty state 'Tidak ada antrean dokumen' jika koleksi kosong");
        }
        if (!str_contains($htmlEmpty, 'Selamat datang, Siti')) {
            throw new RuntimeException("View harus menampilkan sapaan nama depan dinamis 'Selamat datang, Siti'");
        }

        // 2. Uji render view dengan dokumen nyata
        ob_start();
        $oldestDocuments = [
            [
                'id'      => 42,
                'code'    => 'PGJ-2026-9999',
                'title'   => 'Surat Pengantar Riset',
                'direct'  => false,
                'name'    => 'Ahmad Fauzi',
                'nim'     => '246499111',
                'flow'    => [
                    ['label' => 'Periksa', 'is_current' => true, 'status' => 'active'],
                    ['label' => 'Kaprodi', 'is_current' => false, 'status' => 'pending'],
                    ['label' => 'Kajur', 'is_current' => false, 'status' => 'pending'],
                ],
                'waiting' => '2 hari',
            ]
        ];
        $banners = [
            [
                'icon'      => 'figma_banner_warn.svg',
                'text'      => '1 dokumen sudah menunggu lebih dari 2 hari.',
                'link'      => base_url('/staff/queue/needs-review'),
                'link_text' => 'Lihat dokumen terlama',
            ]
        ];
        require BASE_PATH . '/app/Views/staff/beranda/index.php';
        $htmlWithDoc = ob_get_clean();

        if (!str_contains($htmlWithDoc, 'PGJ-2026-9999')) {
            throw new RuntimeException("View harus merender nomor pengajuan nyata 'PGJ-2026-9999'");
        }
        if (!str_contains($htmlWithDoc, 'Ahmad Fauzi')) {
            throw new RuntimeException("View harus merender nama pemohon nyata 'Ahmad Fauzi'");
        }
        if (!str_contains($htmlWithDoc, '/staff/queue/verify/42')) {
            throw new RuntimeException("Tombol 'Periksa' harus mengarah ke /staff/queue/verify/42");
        }
        if (!str_contains($htmlWithDoc, '1 dokumen sudah menunggu lebih dari 2 hari.')) {
            throw new RuntimeException("Banner harus tampil jika banners tidak kosong");
        }
    }

    public function testStaffDashboardStatsStructureAndCounts(): void {
        $stats = $this->documentModel->getStaffDashboardStats(2, 'prodi');

        $requiredKeys = [
            'count_checking_staff',
            'count_in_process',
            'count_waiting_signature',
            'count_signed_today',
            'count_waiting_over_2_days',
            'count_new_lecturer_requests',
        ];

        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $stats)) {
                throw new RuntimeException("Key {$key} tidak ditemukan pada getStaffDashboardStats()");
            }
            if (!is_int($stats[$key])) {
                throw new RuntimeException("Key {$key} harus bernilai integer");
            }
        }

        if ($stats['count_checking_staff'] < 0) {
            throw new RuntimeException("count_checking_staff tidak boleh negatif");
        }
    }

    public function testStaffDashboardStatsJurusanScoping(): void {
        $prodiStats   = $this->documentModel->getStaffDashboardStats(2, 'prodi');
        $jurusanStats = $this->documentModel->getStaffDashboardStats(1, 'jurusan');
        $prodiQueue   = $this->documentModel->getStaffQueueCounts(2, 'prodi');
        $jurusanQueue = $this->documentModel->getStaffQueueCounts(1, 'jurusan');

        // ADR-0018: Dashboard jurusan dan prodi terisolasi per lingkup pemeriksaan dan sinkron dengan antrean masing-masing
        if ($prodiStats['count_checking_staff'] !== $prodiQueue['needs_review']) {
            throw new RuntimeException("Hitungan checking_staff prodi ({$prodiStats['count_checking_staff']}) harus sama dengan needs_review prodi ({$prodiQueue['needs_review']})");
        }
        if ($jurusanStats['count_checking_staff'] !== $jurusanQueue['needs_review']) {
            throw new RuntimeException("Hitungan checking_staff jurusan ({$jurusanStats['count_checking_staff']}) harus sama dengan needs_review jurusan ({$jurusanQueue['needs_review']})");
        }
    }

    public function testOldestStaffQueueDocumentsDynamicFlow(): void {
        $docs = $this->documentModel->getOldestStaffQueueDocuments(2, 'prodi', 5);

        if (!is_array($docs)) {
            throw new RuntimeException("getOldestStaffQueueDocuments harus mengembalikan array");
        }

        if (!empty($docs)) {
            $doc = $docs[0];
            $requiredFields = ['id', 'code', 'title', 'direct', 'name', 'nim', 'flow', 'waiting'];
            foreach ($requiredFields as $field) {
                if (!array_key_exists($field, $doc)) {
                    throw new RuntimeException("Field {$field} tidak ditemukan pada baris dokumen");
                }
            }

            // Validasi rantai alur dinamis
            if (!is_array($doc['flow']) || empty($doc['flow'])) {
                throw new RuntimeException("Rantai alur (flow) dokumen harus berupa array tidak kosong");
            }

            // Langkah pertama harus merupakan tahap pemeriksaan staf ('Periksa') dan aktif
            $firstStep = $doc['flow'][0];
            $firstLabel = is_array($firstStep) ? ($firstStep['label'] ?? '') : $firstStep;
            if ($firstLabel !== 'Periksa') {
                throw new RuntimeException("Langkah pertama alur antrean staf harus 'Periksa', didapat: " . $firstLabel);
            }

            if (is_array($firstStep) && empty($firstStep['is_current'])) {
                throw new RuntimeException("Langkah 'Periksa' pada status checking_staff harus berstatus is_current = true");
            }

            // Pastikan tidak ada data tiruan hardcoded 'Bagas Wicaksono' jika di database menggunakan nama riil
            if ($doc['name'] === 'Bagas Wicaksono') {
                // Cek apakah memang ada student bernama Bagas di database
                $check = $this->db->query("SELECT 1 FROM students WHERE name = 'Bagas Wicaksono'");
                if (!$check || !$check->fetch()) {
                    throw new RuntimeException("Dokumen masih menggunakan nama fiktif hardcoded 'Bagas Wicaksono'");
                }
            }
        }
    }

    public function testOldestStaffQueueNonExistentUnitReturnsEmpty(): void {
        $docs = $this->documentModel->getOldestStaffQueueDocuments(999999, 'prodi', 5);
        if (!empty($docs)) {
            throw new RuntimeException("Unit non-existent harus mengembalikan antrean kosong");
        }
    }
}
