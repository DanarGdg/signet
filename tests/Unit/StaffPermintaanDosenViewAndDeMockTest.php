<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;
use App\Models\PermintaanDosen;

class StaffPermintaanDosenViewAndDeMockTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testIndexViewBreadcrumbEliminatedAndHeaderAtTop',
            'testDetailViewEliminatesDummyHardcodedFallbacks',
            'testPermintaanDosenModelGetDetailAuthenticRelations',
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

    private function renderIndexView(array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/app/Views/staff/permintaan-dosen/index.php';
        return ob_get_clean() ?: '';
    }

    private function renderDetailView(array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/app/Views/staff/permintaan-dosen/detail.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Memastikan kontainer breadcrumb-nav telah dihilangkan dan judul halaman langsung di bagian atas
     */
    public function testIndexViewBreadcrumbEliminatedAndHeaderAtTop(): void {
        $html = $this->renderIndexView([
            'requests' => [],
            'counts'   => [
                'baru'              => 0,
                'diproses'          => 0,
                'selesai'           => 0,
                'ditolak'           => 0,
                'dibatalkan'        => 0,
                'semua_aktif'       => 0,
                'selesai_bulan_ini' => 0,
            ],
            'tab'      => 'semua_aktif',
            'search'   => '',
            'docType'  => 'semua',
            'user'     => ['name' => 'Staff TU Test'],
        ]);

        if (str_contains($html, 'breadcrumb-nav')) {
            throw new RuntimeException("Elemen 'breadcrumb-nav' masih ditemukan di dalam antarmuka index Permintaan Dosen.");
        }

        if (str_contains($html, 'Home /') || str_contains($html, 'Permintaan Dosen</span>') && str_contains($html, '<nav')) {
            throw new RuntimeException("Teks navigasi breadcrumb masih ditemukan di dalam tampilan.");
        }

        if (!str_contains($html, 'class="staff-page-title"')) {
            throw new RuntimeException("Judul utama halaman dengan kelas 'staff-page-title' tidak ditemukan.");
        }
    }

    /**
     * Memastikan view detail tidak lagi menampilkan array dummy lampiran maupun fallback hardcoded fiktif
     */
    public function testDetailViewEliminatesDummyHardcodedFallbacks(): void {
        // Uji dengan item minimal tanpa field hardcoded bawaan
        $minimalItem = [
            'id'           => 888,
            'request_code' => 'PMT-2026-9999',
            'title'        => 'Surat Keterangan Bebas Pustaka',
            'created_at'   => '2026-11-18 08:00:00',
            'status'       => 'baru',
        ];

        $html = $this->renderDetailView([
            'item'      => $minimalItem,
            'requestId' => '888',
            'user'      => ['name' => 'Staff TU'],
        ]);

        // Verifikasi tidak ada lampiran dummy hardcoded saat attachments tidak diset
        if (str_contains($html, 'undangan_kunjungan.pdf')) {
            throw new RuntimeException("Lampiran dummy hardcoded 'undangan_kunjungan.pdf' masih muncul saat attachments tidak ada.");
        }

        if (str_contains($html, 'rencana_kunjungan.xlsx')) {
            throw new RuntimeException("Lampiran dummy hardcoded 'rencana_kunjungan.xlsx' masih muncul saat attachments tidak ada.");
        }

        // Verifikasi tidak ada string dummy fallback bawaan fiktif lama
        if (str_contains($html, 'Dr. Rina Kartika, M.Kom.')) {
            throw new RuntimeException("Nama dosen dummy 'Dr. Rina Kartika, M.Kom.' masih ter-fallback di view saat requester_name kosong.");
        }

        if (str_contains($html, 'PT Nusantara Digital')) {
            throw new RuntimeException("Target penerima dummy 'PT Nusantara Digital' masih ter-fallback di view saat target_recipient kosong.");
        }

        if (str_contains($html, 'Kunjungan industri mahasiswa semester 5')) {
            throw new RuntimeException("Keperluan dummy 'Kunjungan industri mahasiswa semester 5...' masih ter-fallback di view.");
        }
    }

    /**
     * Memastikan query getDetail pada model PermintaanDosen mengembalikan data otentik
     */
    public function testPermintaanDosenModelGetDetailAuthenticRelations(): void {
        $model = new PermintaanDosen();

        // Uji query ID non-existent mengembalikan null
        $nonExistent = $model->getDetail(99999999);
        if ($nonExistent !== null) {
            throw new RuntimeException("getDetail untuk ID 99999999 seharusnya mengembalikan null.");
        }

        // Ambil tiket pertama dari database
        $list = $model->getList('semua_aktif');
        if (!empty($list)) {
            $firstId = (int) $list[0]['id'];
            $detail = $model->getDetail($firstId);

            if ($detail === null) {
                throw new RuntimeException("getDetail({$firstId}) mengembalikan null padahal record ada di list.");
            }

            if (!array_key_exists('requester_name', $detail)) {
                throw new RuntimeException("Detail tidak memiliki relasi 'requester_name'.");
            }

            if (!array_key_exists('attachments', $detail)) {
                throw new RuntimeException("Detail tidak memuat relasi 'attachments'.");
            }

            if (!is_array($detail['attachments'])) {
                throw new RuntimeException("Field 'attachments' harus bertipe array.");
            }
        }
    }
}
