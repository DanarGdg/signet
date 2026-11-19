<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Archive;
use Core\Database;
use PDO;
use RuntimeException;

class StaffArchiveWaitingSignatureTest {
    private Archive $archiveModel;
    private PDO $db;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
        $this->archiveModel = new Archive();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testViewBukuBesarArsipIncludesWaitingSignature',
            'testArchiveModelGetArchivesMenungguTtdTab',
            'testArchiveModelGetArchivesSemuaTabIncludesWaitingSignature',
            'testArchiveModelGetCountsDynamicAndNonZero',
            'testGlossaryAndAdrContainWaitingSignatureInBukuBesar',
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
     * Memastikan database view v_buku_besar_arsip menyertakan dokumen berstatus 'waiting_signature'.
     */
    public function testViewBukuBesarArsipIncludesWaitingSignature(): void {
        $stmt = $this->db->query("SELECT * FROM v_buku_besar_arsip WHERE document_status = 'waiting_signature'");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            throw new RuntimeException("v_buku_besar_arsip tidak memuat dokumen berstatus 'waiting_signature'.");
        }

        $codes = array_column($rows, 'submission_code');
        if (!in_array('PGJ-2026-0153', $codes, true)) {
            throw new RuntimeException("Dokumen PGJ-2026-0153 tidak ditemukan dalam v_buku_besar_arsip.");
        }
    }

    /**
     * Memastikan model Archive::getArchives('menunggu_ttd') memuat dokumen waiting_signature dengan label status yang sesuai.
     */
    public function testArchiveModelGetArchivesMenungguTtdTab(): void {
        $results = $this->archiveModel->getArchives('menunggu_ttd');

        if (empty($results)) {
            throw new RuntimeException("getArchives('menunggu_ttd') mengembalikan array kosong.");
        }

        $found153 = false;
        foreach ($results as $item) {
            if (($item['status'] ?? '') !== 'menunggu_ttd') {
                throw new RuntimeException("Item pada tab 'menunggu_ttd' memiliki status '{$item['status']}'.");
            }
            if (($item['status_label'] ?? '') !== 'Menunggu TTD') {
                throw new RuntimeException("Item pada tab 'menunggu_ttd' memiliki status_label '{$item['status_label']}'.");
            }
            if (isset($item['letter_number']) && str_contains($item['letter_number'], '0153')) {
                $found153 = true;
            }
            // Atau memeriksa lewat id/subject
            if (($item['id'] ?? 0) === 2) {
                $found153 = true;
            }
        }

        if (!$found153) {
            throw new RuntimeException("Dokumen PGJ-2026-0153 (ID: 2) tidak ditemukan pada hasil getArchives('menunggu_ttd').");
        }
    }

    /**
     * Memastikan tab 'semua' turut memuat dokumen berstatus 'waiting_signature'.
     */
    public function testArchiveModelGetArchivesSemuaTabIncludesWaitingSignature(): void {
        $results = $this->archiveModel->getArchives('semua');
        $foundWaiting = false;

        foreach ($results as $item) {
            if (($item['status'] ?? '') === 'menunggu_ttd') {
                $foundWaiting = true;
                break;
            }
        }

        if (!$foundWaiting) {
            throw new RuntimeException("Tab 'semua' tidak memuat satupun dokumen dengan status 'menunggu_ttd'.");
        }
    }

    /**
     * Memastikan kartu metrik 'menunggu_ttd' dan 'tab_menunggu_ttd' dihitung dinamis dari basis data dan bukan 0 hardcoded.
     */
    public function testArchiveModelGetCountsDynamicAndNonZero(): void {
        $counts = $this->archiveModel->getCounts();

        if (!array_key_exists('menunggu_ttd', $counts)) {
            throw new RuntimeException("Key 'menunggu_ttd' tidak ada dalam hasil getCounts().");
        }

        if ($counts['menunggu_ttd'] <= 0) {
            throw new RuntimeException("Nilai counts['menunggu_ttd'] bernilai {$counts['menunggu_ttd']}, diharapkan > 0 dinamis dari database.");
        }

        if ($counts['tab_menunggu_ttd'] <= 0) {
            throw new RuntimeException("Nilai counts['tab_menunggu_ttd'] bernilai {$counts['tab_menunggu_ttd']}, diharapkan > 0 dinamis dari database.");
        }

        if ($counts['menunggu_ttd'] !== $counts['tab_menunggu_ttd']) {
            throw new RuntimeException("Ketidaksesuaian antara counts['menunggu_ttd'] ({$counts['menunggu_ttd']}) dan counts['tab_menunggu_ttd'] ({$counts['tab_menunggu_ttd']}).");
        }
    }

    /**
     * Memastikan GLOSSARY.md dan ADR 0008 telah diperbarui mencakup status waiting_signature.
     */
    public function testGlossaryAndAdrContainWaitingSignatureInBukuBesar(): void {
        $glossaryPath = BASE_PATH . '/GLOSSARY.md';
        $glossaryContent = file_get_contents($glossaryPath);
        if ($glossaryContent === false) {
            throw new RuntimeException("Tidak dapat membaca GLOSSARY.md.");
        }

        // Cari bagian Buku Besar Arsip
        if (!str_contains($glossaryContent, 'menunggu tanda tangan') && !str_contains($glossaryContent, 'antrean penandatanganan')) {
            throw new RuntimeException("GLOSSARY.md belum mencakup dokumen dalam antrean penandatanganan/menunggu tanda tangan.");
        }

        $adrPath = BASE_PATH . '/docs/adr/0008-arsip-transaksional-audit-dan-notifikasi.md';
        $adrContent = file_get_contents($adrPath);
        if ($adrContent === false) {
            throw new RuntimeException("Tidak dapat membaca ADR 0008.");
        }

        if (!str_contains($adrContent, 'waiting_signature') && !str_contains($adrContent, 'menunggu tanda tangan')) {
            throw new RuntimeException("ADR 0008 belum mencakup status waiting_signature / menunggu tanda tangan.");
        }
    }
}
