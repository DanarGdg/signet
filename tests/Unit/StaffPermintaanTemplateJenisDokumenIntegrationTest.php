<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use App\Models\PermintaanDosen;
use PDO;
use RuntimeException;

/**
 * SIGNET — Staff Permintaan Dosen, Template Surat & Jenis Dokumen Integration Test (Ticket #08)
 *
 * Menguji verifikasi terintegrasi menyeluruh pada ketiga modul Staff TU:
 * 1. Integritas 6 Transaksi Seeder & Berkas Fisik Lampiran (permintaan_dosen & lampiran_permintaan_dosen)
 * 2. Halaman Index Permintaan Dosen: Eliminasi Breadcrumb, 4 Kartu Metrik, & Filter Status Tab
 * 3. Halaman Detail Permintaan Dosen: Alur Buat Surat (Prefill), Kirim Langsung, Penolakan, & Surat Terkait
 * 4. Modul Template Surat: Kolom Aksi 3 Tombol, Floating Modal Tambah Template & Unduh DOCX
 * 5. Modul Jenis Dokumen: Baris Terkunci Sistem, Status Pil, Form 2-Kolom, & Validasi Penanda / Alur Ganda
 */
class StaffPermintaanTemplateJenisDokumenIntegrationTest {
    private PDO $db;
    private PermintaanDosen $permintaanModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }

        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }

        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia untuk StaffPermintaanTemplateJenisDokumenIntegrationTest.");
        }
        $this->db = $db;
        $this->permintaanModel = new PermintaanDosen();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testSeederIntegritySixScenariosAndPhysicalFiles',
            'testStaffPermintaanDosenIndexDomAndMetricsCalculation',
            'testStaffPermintaanDosenDetailActionsAndSuratTerkait',
            'testStaffTemplatesActionColumnAndFloatingModal',
            'testStaffDocumentTypesKeyComponentsAndValidation',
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
     * Kriteria 1: Memverifikasi integritas 6 transaksi baru pada tabel permintaan_dosen dan lampiran_permintaan_dosen
     */
    public function testSeederIntegritySixScenariosAndPhysicalFiles(): void {
        $stmt = $this->db->query("SELECT request_code, status, requester_id, document_type_category, title FROM permintaan_dosen ORDER BY id ASC");
        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($tickets) < 6) {
            throw new RuntimeException("Jumlah tiket permintaan dosen kurang dari 6 skenario. Ditemukan: " . count($tickets));
        }

        $ticketMap = [];
        foreach ($tickets as $t) {
            $ticketMap[$t['request_code']] = $t;
        }

        $expectedTickets = [
            'PMT-2026-0834' => 'baru',
            'PMT-2026-0833' => 'baru',
            'PMT-2026-0830' => 'diproses',
            'PMT-2026-0828' => 'ditolak',
            'PMT-2026-0831' => 'selesai',
            'PMT-2026-0820' => 'dibatalkan',
        ];

        foreach ($expectedTickets as $expectedNum => $expectedStatus) {
            if (!isset($ticketMap[$expectedNum])) {
                throw new RuntimeException("Tiket seeder {$expectedNum} tidak ditemukan di database.");
            }
            if ($ticketMap[$expectedNum]['status'] !== $expectedStatus) {
                throw new RuntimeException("Status tiket {$expectedNum} tidak sesuai. Diharapkan: {$expectedStatus}, Aktual: {$ticketMap[$expectedNum]['status']}");
            }
        }

        // Cek tiket custom 'PMT-2026-0833'
        if (($ticketMap['PMT-2026-0833']['document_type_category'] ?? '') !== 'Lainnya') {
            throw new RuntimeException("Tiket PMT-2026-0833 harus berkategori 'Lainnya'.");
        }

        // Cek lampiran dan keberadaan berkas fisik
        $attStmt = $this->db->query("SELECT id, request_id, file_path, file_name FROM lampiran_permintaan_dosen");
        $attachments = $attStmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($attachments)) {
            throw new RuntimeException("Tabel lampiran_permintaan_dosen kosong.");
        }

        foreach ($attachments as $att) {
            $filePath = BASE_PATH . '/public/' . ltrim($att['file_path'], '/');
            if (!file_exists($filePath)) {
                $altPath = BASE_PATH . '/' . ltrim($att['file_path'], '/');
                if (!file_exists($altPath)) {
                    throw new RuntimeException("Berkas fisik lampiran {$att['file_path']} tidak ditemukan di disk.");
                }
            }
        }
    }

    /**
     * Kriteria 2: Memverifikasi halaman index Permintaan Dosen bersih dari breadcrumb,
     * filter status tab berjalan, dan kartu metrik terhitung akurat.
     */
    public function testStaffPermintaanDosenIndexDomAndMetricsCalculation(): void {
        $viewFile = BASE_PATH . '/app/Views/staff/permintaan-dosen/index.php';
        if (!file_exists($viewFile)) {
            throw new RuntimeException("Berkas view index.php permintaan dosen tidak ditemukan.");
        }

        $viewContent = file_get_contents($viewFile);

        // 1. Verifikasi ketiadaan breadcrumb
        if (stripos($viewContent, 'breadcrumb-nav') !== false || stripos($viewContent, 'Home / Permintaan Dosen') !== false) {
            throw new RuntimeException("View index permintaan dosen masih memuat markup breadcrumb.");
        }

        // 2. Verifikasi kartu metrik kanonik
        $metrics = $this->permintaanModel->getCounts();
        if (!isset($metrics['baru'], $metrics['diproses'], $metrics['selesai'], $metrics['ditolak'], $metrics['dibatalkan'], $metrics['selesai_bulan_ini'])) {
            throw new RuntimeException("Metrik permintaan dosen tidak memuat kunci lengkap (baru, diproses, selesai, ditolak, dibatalkan, selesai_bulan_ini).");
        }

        // Pastikan angka metrik mencerminkan data aktual seeder
        if ($metrics['baru'] < 2) {
            throw new RuntimeException("Metrik 'baru' harus minimal 2 berdasarkan seeder. Aktual: " . $metrics['baru']);
        }
        if ($metrics['diproses'] < 1) {
            throw new RuntimeException("Metrik 'diproses' harus minimal 1 berdasarkan seeder. Aktual: " . $metrics['diproses']);
        }
        if ($metrics['selesai_bulan_ini'] < 1) {
            throw new RuntimeException("Metrik 'selesai_bulan_ini' harus minimal 1 berdasarkan seeder. Aktual: " . $metrics['selesai_bulan_ini']);
        }

        // 3. Verifikasi filter tab status pada view (menunggu_info dan dialihkan dihapus sesuai keputusan desain)
        $expectedTabs = ['semua_aktif', 'baru', 'diproses', 'selesai', 'ditolak', 'dibatalkan'];
        foreach ($expectedTabs as $tab) {
            if (stripos($viewContent, "status={$tab}") === false && stripos($viewContent, "'{$tab}'") === false && stripos($viewContent, "\"{$tab}\"") === false) {
                throw new RuntimeException("Tab filter '{$tab}' tidak ditemukan pada view index permintaan dosen.");
            }
        }
    }

    /**
     * Kriteria 3: Memverifikasi halaman detail Permintaan Dosen untuk seluruh aksi:
     * Buat Surat (Prefill), Kirim Langsung, Tolak, dan Surat Terkait.
     */
    public function testStaffPermintaanDosenDetailActionsAndSuratTerkait(): void {
        $detailFile = BASE_PATH . '/app/Views/staff/permintaan-dosen/detail.php';
        if (!file_exists($detailFile)) {
            throw new RuntimeException("Berkas view detail.php permintaan dosen tidak ditemukan.");
        }

        $detailContent = file_get_contents($detailFile);

        // 1. Verifikasi tombol Buat Surat dengan parameter from_request
        if (stripos($detailContent, '/staff/submissions/create?from_request=') === false) {
            throw new RuntimeException("Tombol 'Buat Surat' tidak mengarah ke /staff/submissions/create?from_request= pada detail.php.");
        }

        // 2. Verifikasi modal Kirim Langsung ke Dosen (enctype multipart, file input, checkbox konfirmasi)
        if (stripos($detailContent, 'id="sendModal"') === false) {
            throw new RuntimeException("Modal 'sendModal' tidak ditemukan pada detail view.");
        }
        if (stripos($detailContent, 'multipart/form-data') === false) {
            throw new RuntimeException("Form kirim langsung tidak memiliki atribut enctype multipart/form-data.");
        }
        if (stripos($detailContent, 'id="agreeCheckbox"') === false) {
            throw new RuntimeException("Checkbox konfirmasi pengiriman langsung (agreeCheckbox) tidak ditemukan.");
        }

        // 3. Verifikasi modal Tolak Permintaan
        if (stripos($detailContent, 'id="rejectModal"') === false) {
            throw new RuntimeException("Modal tolak permintaan (rejectModal) tidak ditemukan pada detail view.");
        }

        // 4. Verifikasi panel Surat Terkait
        if (stripos($detailContent, 'Surat Terkait') === false) {
            throw new RuntimeException("Panel 'Surat Terkait' tidak ditemukan pada detail view.");
        }

        // 5. Verifikasi prefill controller/view submissions/create.php
        $createSubmissionFile = BASE_PATH . '/app/Views/staff/submissions/create.php';
        if (file_exists($createSubmissionFile)) {
            $createContent = file_get_contents($createSubmissionFile);
            if (stripos($createContent, 'from_request') === false && stripos($createContent, 'from_request_id') === false) {
                throw new RuntimeException("Halaman create submission belum mengantisipasi prefill tiket permohonan dosen.");
            }
        }
    }

    /**
     * Kriteria 4: Memverifikasi modul Template Surat:
     * Kolom aksi rapi dengan 3 tombol, modal tambah template melayang di tengah layar, dan unduh berkas.
     */
    public function testStaffTemplatesActionColumnAndFloatingModal(): void {
        $templateIndexFile = BASE_PATH . '/app/Views/staff/templates/index.php';
        if (!file_exists($templateIndexFile)) {
            throw new RuntimeException("Berkas view templates/index.php tidak ditemukan.");
        }

        $tplContent = file_get_contents($templateIndexFile);

        // 1. Verifikasi 3 kontrol ringkas pada kolom aksi (Unduh, ikon Preview, & menu kebab)
        if (stripos($tplContent, 'btn-unduh-teal') === false) {
            throw new RuntimeException("Tombol unduh template (.btn-unduh-teal) tidak ditemukan pada kolom aksi.");
        }
        if (stripos($tplContent, 'btn-template-kebab') === false || stripos($tplContent, 'template-kebab-menu') === false) {
            throw new RuntimeException("Menu dropdown kebab (.btn-template-kebab / .template-kebab-menu) tidak ditemukan pada kolom aksi.");
        }
        if (stripos($tplContent, 'btn-icon-square') === false) {
            throw new RuntimeException("Tombol ikon persegi (.btn-icon-square) tidak ditemukan pada kolom aksi.");
        }

        // 2. Verifikasi modal Tambah Template melayang (modal-signet-overlay)
        if (stripos($tplContent, 'modal-signet-overlay') === false) {
            throw new RuntimeException("Backdrop modal overlay template tidak ditemukan pada view templates/index.php.");
        }

        // 3. Verifikasi rule CSS pada public/css/staff.css
        $cssFile = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssFile)) {
            throw new RuntimeException("Berkas public/css/staff.css tidak ditemukan.");
        }

        $cssContent = file_get_contents($cssFile);
        if (stripos($cssContent, '.btn-unduh-teal') === false || stripos($cssContent, '.btn-unggah-outline') === false || stripos($cssContent, '.btn-icon-square') === false) {
            throw new RuntimeException("Rule CSS untuk ketiga tombol aksi template surat belum terdefinisi di staff.css.");
        }

        if (stripos($cssContent, '.modal-signet-overlay') === false || stripos($cssContent, 'position: fixed') === false) {
            throw new RuntimeException("Rule CSS untuk fixed floating modal backdrop template surat belum terdefinisi di staff.css.");
        }
    }

    /**
     * Kriteria 5: Memverifikasi modul Jenis Dokumen:
     * Baris terkunci sistem, filter status pil terstilisasi, form create/edit layout 2-kolom, & validasi Figma.
     */
    public function testStaffDocumentTypesKeyComponentsAndValidation(): void {
        $docTypeIndexFile = BASE_PATH . '/app/Views/staff/document-types/index.php';
        if (!file_exists($docTypeIndexFile)) {
            throw new RuntimeException("Berkas view document-types/index.php tidak ditemukan.");
        }

        $dtContent = file_get_contents($docTypeIndexFile);

        // 1. Verifikasi System Locked Row & TERKUNCI badge sudah dihapus, digantikan paginasi dinamis
        if (stripos($dtContent, 'system-locked-row') !== false || stripos($dtContent, 'TERKUNCI') !== false) {
            throw new RuntimeException("Komponen system-locked-row atau badge TERKUNCI seharusnya sudah dihapus dari index jenis dokumen.");
        }
        if (stripos($dtContent, 'partials/pagination.php') === false) {
            throw new RuntimeException("Partial paginasi dinamis tidak ditemukan pada index jenis dokumen.");
        }

        // 2. Verifikasi status filter pills
        if (stripos($dtContent, 'tab-status-group') === false && stripos($dtContent, 'status-pill') === false) {
            throw new RuntimeException("Komponen tab status filter pills tidak ditemukan pada index jenis dokumen.");
        }

        // 3. Verifikasi Create Form 2-kolom (.doc-type-grid) & radio card alur
        $createFile = BASE_PATH . '/app/Views/staff/document-types/create.php';
        if (!file_exists($createFile)) {
            throw new RuntimeException("Berkas view document-types/create.php tidak ditemukan.");
        }

        $createContent = file_get_contents($createFile);
        $routeBuilderFile = BASE_PATH . '/app/Views/staff/document-types/_route-builder.php';
        $routeBuilderContent = file_exists($routeBuilderFile) ? (string) file_get_contents($routeBuilderFile) : '';
        $combinedFormContent = $createContent . "\n" . $routeBuilderContent;
        if (stripos($createContent, 'doc-type-grid') === false) {
            throw new RuntimeException("Layout grid 2-kolom (.doc-type-grid) tidak ditemukan pada create jenis dokumen.");
        }
        if (stripos($createContent, 'radio-card-option') === false && stripos($createContent, 'flow_type') === false) {
            throw new RuntimeException("Radio card alur (Antrean TU vs Langsung ke dosen) tidak ditemukan pada create jenis dokumen.");
        }

        // 4. Verifikasi komponen validasi Figma (route-mismatch-banner & invalid-route-card / route-invalid-banner)
        if (stripos($combinedFormContent, 'route-mismatch-banner') === false && stripos($combinedFormContent, 'placeholder-mismatch-banner') === false) {
            throw new RuntimeException("Banner ketidakcocokan penanda tidak ditemukan pada form jenis dokumen.");
        }
        if (stripos($combinedFormContent, 'route-invalid-banner') === false && stripos($combinedFormContent, 'route-step-card-error') === false) {
            throw new RuntimeException("Banner alur tidak valid tidak ditemukan pada form jenis dokumen.");
        }

        // 5. Verifikasi CSS pendukung di public/css/staff.css
        $cssFile = BASE_PATH . '/public/css/staff.css';
        $cssContent = file_get_contents($cssFile);
        if (stripos($cssContent, '.doc-type-grid') === false || stripos($cssContent, '.system-locked-row') === false) {
            throw new RuntimeException("Satu atau lebih rule CSS kunci jenis dokumen (.doc-type-grid, .system-locked-row) tidak ditemukan di staff.css.");
        }
    }
}
