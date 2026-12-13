<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Archive;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;

/**
 * Pengujian Issue 05:
 * Isolasi Unit Akademik, Filter Prodi & Jenis Dokumen Dinamis, dan Proteksi Drawer
 * pada Buku Besar Arsip Staff TU (sesuai ADR-0013).
 */
class StaffArchiveUnitScopingAndDynamicFiltersTest {
    private PDO $db;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testArchiveTableCardsAndTabsEnforceUnitIsolationAcrossRoles',
            'testDrawerEndpointEnforcesUnitIsolationAndDeniesCrossUnitAccess',
            'testProdiDropdownDynamicForJurusanHiddenAndIgnoredForProdi',
            'testDocumentTypeDropdownDynamicScopedAndFiltersPreciselyByDocumentTypeId',
            'testArchiveSubtitleDisplaysLoggedInStaffAcademicUnitDynamically',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    /**
     * @param array<string, mixed> $getParams
     */
    private function renderArchiveIndexHtml(int $staffUserId, array $getParams = []): string {
        $getExport = var_export($getParams, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_GET = {$getExport};
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\ArchiveController();
ob_start();
\$controller->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_archive_idx_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "Eksekusi ArchiveController::index gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }

        return $res['stdout'];
    }

    /**
     * Mengeksekusi ArchiveController::drawer dalam proses PHP terisolasi dan
     * mengembalikan kode status HTTP serta payload JSON terdekode.
     *
     * @return array{status:int, payload:array<string,mixed>}
     */
    private function fetchDrawerJson(int $staffUserId, int $docId): array {
        $res = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(function () {
    fwrite(STDERR, 'HTTP_STATUS:' . http_response_code() . "\\n");
});
\$controller = new \\App\\Controllers\\Staff\\ArchiveController();
\$controller->drawer(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP, '.tmp_archive_drw_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "Eksekusi ArchiveController::drawer gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }

        $status = 200;
        if (preg_match('/HTTP_STATUS:(\d+)/', $res['stderr'], $m)) {
            $status = (int) $m[1];
        }

        $decoded = json_decode($res['stdout'], true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Respons drawer bukan JSON valid: {$res['stdout']}");
        }

        return ['status' => $status, 'payload' => $decoded];
    }

    /**
     * Mengekstrak opsi <select name="..."> (value => label) dari HTML, mengabaikan opsi 'semua'.
     * Mengembalikan null jika elemen <select> tidak dirender.
     *
     * @return array<string, string>|null
     */
    private function extractSelectOptions(string $html, string $selectName): ?array {
        $pattern = '/<select[^>]*name="' . preg_quote($selectName, '/') . '"[^>]*>(.*?)<\/select>/si';
        if (!preg_match($pattern, $html, $selectMatch)) {
            return null;
        }

        $options = [];
        if (preg_match_all('/<option\s+value="([^"]*)"[^>]*>(.*?)<\/option>/si', $selectMatch[1], $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $val = trim($m[1]);
                if ($val === '' || $val === 'semua') {
                    continue;
                }
                $label = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $options[$val] = $label;
            }
        }
        return $options;
    }

    private function extractSubtitle(string $html): string {
        if (!preg_match('/<p[^>]*class="staff-page-subtitle"[^>]*>(.*?)<\/p>/si', $html, $m)) {
            throw new RuntimeException('Elemen .staff-page-subtitle tidak ditemukan pada HTML Buku Besar Arsip.');
        }
        return trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Mengekstrak nilai 4 kartu statistik atas dari HTML Buku Besar Arsip.
     *
     * @return array{total_surat:int, bulan_ini:int, menunggu_ttd:int, dibatalkan:int}
     */
    private function extractStatCards(string $html): array {
        $map = [
            'TOTAL SURAT'  => 'total_surat',
            'BULAN INI'    => 'bulan_ini',
            'MENUNGGU TTD' => 'menunggu_ttd',
            'DIBATALKAN'   => 'dibatalkan',
        ];
        $result = [];
        foreach ($map as $label => $key) {
            $pattern = '/' . preg_quote($label, '/') . '<\/span>\s*<span[^>]*class="staff-stat-value"[^>]*>\s*(\d+)\s*<\/span>/si';
            if (!preg_match($pattern, $html, $m)) {
                throw new RuntimeException("Kartu statistik '{$label}' tidak ditemukan pada HTML Buku Besar Arsip.");
            }
            $result[$key] = (int) $m[1];
        }
        return $result;
    }

    /**
     * Mengekstrak angka badge 4 tab status dari HTML Buku Besar Arsip.
     *
     * @return array{semua:int, menunggu_ttd:int, selesai:int, dibatalkan:int}
     */
    private function extractTabCounts(string $html): array {
        $map = [
            'Semua'        => 'semua',
            'Menunggu TTD' => 'menunggu_ttd',
            'Selesai'      => 'selesai',
            'Dibatalkan'   => 'dibatalkan',
        ];
        $result = [];
        foreach ($map as $label => $key) {
            $pattern = '/<span>\s*' . preg_quote($label, '/') . '\s*<\/span>\s*<span[^>]*>\s*(\d+)\s*<\/span>/si';
            if (!preg_match($pattern, $html, $m)) {
                throw new RuntimeException("Badge tab '{$label}' tidak ditemukan pada HTML Buku Besar Arsip.");
            }
            $result[$key] = (int) $m[1];
        }
        return $result;
    }

    /**
     * Menyisipkan dokumen uji lintas unit & jenis pemohon ke tabel documents (+ 1 tiket permintaan_dosen).
     *
     * @return array{tag:string, doc_ids:array<string,int>, ticket_ids:int[]}
     */
    private function seedCrossUnitArchiveFixtures(): array {
        $tag = 'ARC05-' . strtoupper(substr(uniqid(), -6));
        $docIds = [];
        $ticketIds = [];

        $insertDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, letter_number, file_path,
                created_at, updated_at
            ) VALUES (
                :code, :title, :subject, :dt_id, :created_by,
                :app_type, :app_uid, :unit_id,
                'pejabat', :status, 1, :letter_no, 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                '2025-06-15 10:00:00', '2025-06-15 10:00:00'
            ) RETURNING id
        ");

        $specs = [
            'mhs_ti' => [
                'code'       => "{$tag}-MHS-TI",
                'title'      => "Arsip Uji {$tag} Mahasiswa TI",
                'subject'    => "Subjek {$tag} Mahasiswa TI",
                'dt_id'      => 2, // SP-MAGANG-TI
                'created_by' => 1002,
                'app_type'   => 'mahasiswa',
                'app_uid'    => 4002, // Mahasiswa TI
                'unit_id'    => 2,
                'status'     => 'signed',
                'letter_no'  => "901/{$tag}/TI/2025",
            ],
            'mhs_tmd' => [
                'code'       => "{$tag}-MHS-TMD",
                'title'      => "Arsip Uji {$tag} Mahasiswa TMD",
                'subject'    => "Subjek {$tag} Mahasiswa TMD",
                'dt_id'      => 7, // SP-MAGANG-TMD
                'created_by' => 1003,
                'app_type'   => 'mahasiswa',
                'app_uid'    => 4003, // Mahasiswa TMD
                'unit_id'    => 3,
                'status'     => 'signed',
                'letter_no'  => "902/{$tag}/TMD/2025",
            ],
            'dosen_jtik_ticket' => [
                'code'       => "{$tag}-DSN-JTIK",
                'title'      => "Arsip Uji {$tag} Dosen Tiket JTIK",
                'subject'    => "Subjek {$tag} Dosen Tiket JTIK",
                'dt_id'      => 6, // REC-LOMBA (JTIK)
                'created_by' => 1001,
                'app_type'   => 'dosen',
                'app_uid'    => 7, // Dr. Rina Kartika (JTIK)
                'unit_id'    => 1,
                'status'     => 'signed',
                'letter_no'  => "903/{$tag}/JTIK/2025",
            ],
            'dosen_tmd_waiting' => [
                'code'       => "{$tag}-DSN-TMD",
                'title'      => "Arsip Uji {$tag} Dosen TMD Menunggu",
                'subject'    => "Subjek {$tag} Dosen TMD Menunggu",
                'dt_id'      => 1, // SK-AKTIF (JTIK)
                'created_by' => 1003,
                'app_type'   => 'dosen',
                'app_uid'    => 2003, // Mira Rosalina (TMD, parent JTIK)
                'unit_id'    => 3,
                'status'     => 'waiting_signature',
                'letter_no'  => null,
            ],
            'unit_internal_jtik' => [
                'code'       => "{$tag}-INT-JTIK",
                'title'      => "Arsip Uji {$tag} Unit Internal JTIK",
                'subject'    => "Subjek {$tag} Unit Internal JTIK",
                'dt_id'      => 1,
                'created_by' => 1001,
                'app_type'   => 'unit_internal',
                'app_uid'    => null,
                'unit_id'    => 1,
                'status'     => 'rejected',
                'letter_no'  => null,
            ],
            'mhs_jtm' => [
                'code'       => "{$tag}-MHS-JTM",
                'title'      => "Arsip Uji {$tag} Mahasiswa JTM",
                'subject'    => "Subjek {$tag} Mahasiswa JTM",
                'dt_id'      => 1,
                'created_by' => 1201,
                'app_type'   => 'mahasiswa',
                'app_uid'    => 4201, // Mahasiswa D3-TM
                'unit_id'    => 201,
                'status'     => 'signed',
                'letter_no'  => "904/{$tag}/JTM/2025",
            ],
            'dosen_jtm' => [
                'code'       => "{$tag}-DSN-JTM",
                'title'      => "Arsip Uji {$tag} Dosen JTM",
                'subject'    => "Subjek {$tag} Dosen JTM",
                'dt_id'      => 1,
                'created_by' => 1101,
                'app_type'   => 'dosen',
                'app_uid'    => 921, // Yusuf Hakim (JTM)
                'unit_id'    => 101,
                'status'     => 'waiting_signature',
                'letter_no'  => null,
            ],
        ];

        $this->db->beginTransaction();
        try {
            $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
            foreach ($specs as $key => $row) {
                $insertDoc->execute($row);
                $docIds[$key] = (int) $insertDoc->fetchColumn();
            }

            // Hubungkan dokumen dosen_jtik_ticket ke sebuah Tiket Permintaan Dosen nyata
            $stmtTicket = $this->db->prepare("
                INSERT INTO permintaan_dosen (
                    request_code, requester_id, document_type_id, title, purpose,
                    status, related_document_id, assigned_staff_id
                ) VALUES (
                    :rcode, 7, 6, :title, 'Uji arsip tiket dosen',
                    'selesai', :doc_id, 1001
                ) RETURNING id
            ");
            $stmtTicket->execute([
                'rcode'  => "PMT-{$tag}",
                'title'  => "Tiket {$tag} Dosen JTIK",
                'doc_id' => $docIds['dosen_jtik_ticket'],
            ]);
            $ticketIds[] = (int) $stmtTicket->fetchColumn();
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return ['tag' => $tag, 'doc_ids' => $docIds, 'ticket_ids' => $ticketIds];
    }

    /**
     * @param array{tag:string, doc_ids:array<string,int>, ticket_ids:int[]} $fixtures
     */
    private function cleanupCrossUnitArchiveFixtures(array $fixtures): void {
        $docIds = array_values($fixtures['doc_ids']);
        $ticketIds = $fixtures['ticket_ids'];

        $this->db->beginTransaction();
        try {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', true)");
            $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
            if ($ticketIds !== []) {
                $inT = implode(',', array_fill(0, count($ticketIds), '?'));
                $this->db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$inT})")->execute($ticketIds);
            }
            if ($docIds !== []) {
                $inD = implode(',', array_fill(0, count($docIds), '?'));
                $this->db->prepare("DELETE FROM audit_logs WHERE document_id IN ({$inD})")->execute($docIds);
                $this->db->prepare("DELETE FROM documents WHERE id IN ({$inD})")->execute($docIds);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function testArchiveTableCardsAndTabsEnforceUnitIsolationAcrossRoles(): void {
        $fixtures = $this->seedCrossUnitArchiveFixtures();
        $tag = $fixtures['tag'];

        try {
            // 1. Staff TU Program Studi TI (user 1002, unit 2, parent JTIK 1) — tahun 2025 (hanya fixture kita)
            $tiHtml = $this->renderArchiveIndexHtml(1002, ['year' => '2025', 'search' => $tag]);
            foreach ([
                "Arsip Uji {$tag} Mahasiswa TI",
                "Arsip Uji {$tag} Dosen Tiket JTIK",
                "Arsip Uji {$tag} Dosen TMD Menunggu",
                "Arsip Uji {$tag} Unit Internal JTIK",
            ] as $expected) {
                if (!str_contains($tiHtml, $expected)) {
                    throw new RuntimeException("Staff TU Prodi TI seharusnya melihat '{$expected}' pada tabel Buku Besar Arsip.");
                }
            }
            foreach ([
                "Arsip Uji {$tag} Mahasiswa TMD",
                "Arsip Uji {$tag} Mahasiswa JTM",
                "Arsip Uji {$tag} Dosen JTM",
            ] as $forbidden) {
                if (str_contains($tiHtml, $forbidden)) {
                    throw new RuntimeException("Kebocoran isolasi: Staff TU Prodi TI tidak boleh melihat '{$forbidden}'.");
                }
            }

            // Verifikasi 4 kartu statistik dan 4 badge tab untuk Staff TU Prodi TI di tahun 2025 (4 dokumen: 2 selesai, 1 menunggu_ttd, 1 dibatalkan)
            $tiCards = $this->extractStatCards($tiHtml);
            $tiTabs = $this->extractTabCounts($tiHtml);
            if ($tiCards['total_surat'] !== 4 || $tiCards['menunggu_ttd'] !== 1 || $tiCards['dibatalkan'] !== 1) {
                throw new RuntimeException('Kartu statistik Staff TU Prodi TI (tahun 2025) tidak sesuai isolasi: ' . json_encode($tiCards));
            }
            if ($tiTabs['semua'] !== 4 || $tiTabs['selesai'] !== 2 || $tiTabs['menunggu_ttd'] !== 1 || $tiTabs['dibatalkan'] !== 1) {
                throw new RuntimeException('Badge tab Staff TU Prodi TI (tahun 2025) tidak sesuai isolasi: ' . json_encode($tiTabs));
            }

            // 2. Staff TU Jurusan JTIK (user 1001, unit 1) — melihat seluruh 5 dokumen JTIK (TI + TMD + Dosen + Internal), bukan JTM
            $jtikHtml = $this->renderArchiveIndexHtml(1001, ['year' => '2025', 'search' => $tag]);
            foreach ([
                "Arsip Uji {$tag} Mahasiswa TI",
                "Arsip Uji {$tag} Mahasiswa TMD",
                "Arsip Uji {$tag} Dosen Tiket JTIK",
                "Arsip Uji {$tag} Dosen TMD Menunggu",
                "Arsip Uji {$tag} Unit Internal JTIK",
            ] as $expected) {
                if (!str_contains($jtikHtml, $expected)) {
                    throw new RuntimeException("Staff TU Jurusan JTIK seharusnya melihat '{$expected}'.");
                }
            }
            foreach ([
                "Arsip Uji {$tag} Mahasiswa JTM",
                "Arsip Uji {$tag} Dosen JTM",
            ] as $forbidden) {
                if (str_contains($jtikHtml, $forbidden)) {
                    throw new RuntimeException("Kebocoran lintas jurusan: Staff TU Jurusan JTIK tidak boleh melihat '{$forbidden}'.");
                }
            }

            $jtikCards = $this->extractStatCards($jtikHtml);
            $jtikTabs = $this->extractTabCounts($jtikHtml);
            if ($jtikCards['total_surat'] !== 5 || $jtikCards['menunggu_ttd'] !== 1 || $jtikCards['dibatalkan'] !== 1) {
                throw new RuntimeException('Kartu statistik Staff TU Jurusan JTIK (tahun 2025) tidak sesuai isolasi: ' . json_encode($jtikCards));
            }
            if ($jtikTabs['semua'] !== 5 || $jtikTabs['selesai'] !== 3 || $jtikTabs['menunggu_ttd'] !== 1 || $jtikTabs['dibatalkan'] !== 1) {
                throw new RuntimeException('Badge tab Staff TU Jurusan JTIK (tahun 2025) tidak sesuai isolasi: ' . json_encode($jtikTabs));
            }

            // 3. Staff TU Jurusan JTM (user 1101, unit 101) — hanya melihat 2 dokumen JTM, nol dokumen JTIK
            $jtmHtml = $this->renderArchiveIndexHtml(1101, ['year' => '2025', 'search' => $tag]);
            foreach ([
                "Arsip Uji {$tag} Mahasiswa JTM",
                "Arsip Uji {$tag} Dosen JTM",
            ] as $expected) {
                if (!str_contains($jtmHtml, $expected)) {
                    throw new RuntimeException("Staff TU Jurusan JTM seharusnya melihat '{$expected}'.");
                }
            }
            foreach ([
                "Arsip Uji {$tag} Mahasiswa TI",
                "Arsip Uji {$tag} Mahasiswa TMD",
                "Arsip Uji {$tag} Dosen Tiket JTIK",
                "Arsip Uji {$tag} Unit Internal JTIK",
            ] as $forbidden) {
                if (str_contains($jtmHtml, $forbidden)) {
                    throw new RuntimeException("Kebocoran lintas jurusan: Staff TU Jurusan JTM tidak boleh melihat '{$forbidden}'.");
                }
            }

            $jtmCards = $this->extractStatCards($jtmHtml);
            $jtmTabs = $this->extractTabCounts($jtmHtml);
            if ($jtmCards['total_surat'] !== 2 || $jtmCards['menunggu_ttd'] !== 1 || $jtmCards['dibatalkan'] !== 0) {
                throw new RuntimeException('Kartu statistik Staff TU Jurusan JTM (tahun 2025) tidak sesuai isolasi: ' . json_encode($jtmCards));
            }
            if ($jtmTabs['semua'] !== 2 || $jtmTabs['selesai'] !== 1 || $jtmTabs['menunggu_ttd'] !== 1 || $jtmTabs['dibatalkan'] !== 0) {
                throw new RuntimeException('Badge tab Staff TU Jurusan JTM (tahun 2025) tidak sesuai isolasi: ' . json_encode($jtmTabs));
            }

            // 4. Verifikasi isolasi kartu BULAN INI pada bulan berjalan (CURRENT_DATE) lintas peran
            $curYear = (string) $this->db->query("SELECT EXTRACT(YEAR FROM CURRENT_DATE)::INT")->fetchColumn();
            $baseTiBulanIni = $this->extractStatCards($this->renderArchiveIndexHtml(1002, ['year' => $curYear]))['bulan_ini'];
            $baseJtikBulanIni = $this->extractStatCards($this->renderArchiveIndexHtml(1001, ['year' => $curYear]))['bulan_ini'];
            $baseJtmBulanIni = $this->extractStatCards($this->renderArchiveIndexHtml(1101, ['year' => $curYear]))['bulan_ini'];

            $this->db->beginTransaction();
            try {
                $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
                $insCur = $this->db->prepare("
                    INSERT INTO documents (
                        submission_code, title, subject, document_type_id, created_by,
                        applicant_type, applicant_user_id, applicant_academic_unit_id,
                        route_type, status, current_step, file_path, created_at, updated_at
                    ) VALUES (
                        :code, :title, :title, 1, :created_by,
                        :app_type, :app_uid, :unit_id,
                        'pejabat', 'waiting_signature', 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                        CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                    ) RETURNING id
                ");
                $insCur->execute(['code' => "{$tag}-CUR-TI", 'title' => "Bulan Ini {$tag} TI", 'created_by' => 1002, 'app_type' => 'mahasiswa', 'app_uid' => 4002, 'unit_id' => 2]);
                $fixtures['doc_ids']['cur_ti'] = (int) $insCur->fetchColumn();
                $insCur->execute(['code' => "{$tag}-CUR-TMD", 'title' => "Bulan Ini {$tag} TMD", 'created_by' => 1003, 'app_type' => 'mahasiswa', 'app_uid' => 4003, 'unit_id' => 3]);
                $fixtures['doc_ids']['cur_tmd'] = (int) $insCur->fetchColumn();
                $insCur->execute(['code' => "{$tag}-CUR-JTM", 'title' => "Bulan Ini {$tag} JTM", 'created_by' => 1201, 'app_type' => 'mahasiswa', 'app_uid' => 4201, 'unit_id' => 201]);
                $fixtures['doc_ids']['cur_jtm'] = (int) $insCur->fetchColumn();
                $this->db->commit();
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }

            $afterTiBulanIni = $this->extractStatCards($this->renderArchiveIndexHtml(1002, ['year' => $curYear]))['bulan_ini'];
            $afterJtikBulanIni = $this->extractStatCards($this->renderArchiveIndexHtml(1001, ['year' => $curYear]))['bulan_ini'];
            $afterJtmBulanIni = $this->extractStatCards($this->renderArchiveIndexHtml(1101, ['year' => $curYear]))['bulan_ini'];

            if (($afterTiBulanIni - $baseTiBulanIni) !== 1) {
                throw new RuntimeException('Kartu BULAN INI Staff TU Prodi TI seharusnya bertambah +1 (hanya TI), didapat delta: ' . ($afterTiBulanIni - $baseTiBulanIni));
            }
            if (($afterJtikBulanIni - $baseJtikBulanIni) !== 2) {
                throw new RuntimeException('Kartu BULAN INI Staff TU Jurusan JTIK seharusnya bertambah +2 (TI + TMD), didapat delta: ' . ($afterJtikBulanIni - $baseJtikBulanIni));
            }
            if (($afterJtmBulanIni - $baseJtmBulanIni) !== 1) {
                throw new RuntimeException('Kartu BULAN INI Staff TU Jurusan JTM seharusnya bertambah +1 (hanya JTM), didapat delta: ' . ($afterJtmBulanIni - $baseJtmBulanIni));
            }
        } finally {
            $this->cleanupCrossUnitArchiveFixtures($fixtures);
        }
    }

    public function testDrawerEndpointEnforcesUnitIsolationAndDeniesCrossUnitAccess(): void {
        $fixtures = $this->seedCrossUnitArchiveFixtures();
        $ids = $fixtures['doc_ids'];

        // Tambahkan 1 dokumen berstatus non-arsip (in_verification) milik mahasiswa TMD untuk memverifikasi fallback query getDetail()
        $fallbackDocId = 0;
        $this->db->beginTransaction();
        try {
            $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
            $stmt = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, title, subject, document_type_id, created_by,
                    applicant_type, applicant_user_id, applicant_academic_unit_id,
                    route_type, status, current_step, file_path
                ) VALUES (
                    :code, :title, :subject, 7, 1003,
                    'mahasiswa', 4003, 3,
                    'pejabat', 'in_verification', 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf'
                ) RETURNING id
            ");
            $stmt->execute([
                'code'    => "{$fixtures['tag']}-FALLBACK-TMD",
                'title'   => "Fallback Uji {$fixtures['tag']} TMD",
                'subject' => "Subjek Fallback {$fixtures['tag']}",
            ]);
            $fallbackDocId = (int) $stmt->fetchColumn();
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->cleanupCrossUnitArchiveFixtures($fixtures);
            throw $e;
        }

        try {
            // 1. Staff TU Prodi TI (1002): boleh mhs_ti, dosen_jtik_ticket, dosen_tmd_waiting, unit_internal_jtik
            foreach (['mhs_ti', 'dosen_jtik_ticket', 'dosen_tmd_waiting', 'unit_internal_jtik'] as $allowedKey) {
                $resp = $this->fetchDrawerJson(1002, $ids[$allowedKey]);
                if ($resp['status'] !== 200 || ($resp['payload']['success'] ?? false) !== true || empty($resp['payload']['data'])) {
                    throw new RuntimeException("Staff TU Prodi TI seharusnya diizinkan membuka drawer '{$allowedKey}', didapat: " . json_encode($resp));
                }
            }

            // Staff TU Prodi TI (1002): ditolak mhs_tmd, fallback TMD, mhs_jtm, dosen_jtm
            foreach ([
                'mhs_tmd'      => $ids['mhs_tmd'],
                'fallback_tmd' => $fallbackDocId,
                'mhs_jtm'      => $ids['mhs_jtm'],
                'dosen_jtm'    => $ids['dosen_jtm'],
            ] as $label => $docId) {
                $resp = $this->fetchDrawerJson(1002, $docId);
                if (($resp['payload']['success'] ?? true) !== false || ($resp['payload']['data'] ?? null) !== null || $resp['status'] < 400) {
                    throw new RuntimeException("Drawer seharusnya menolak akses Staff TU Prodi TI ke '{$label}', didapat: " . json_encode($resp));
                }
            }

            // 2. Staff TU Jurusan JTIK (1001): boleh mhs_ti & mhs_tmd (berstatus arsip), ditolak fallback_tmd (non-arsip in_verification per ADR-0008/Tiket 07) serta mhs_jtm & dosen_jtm
            foreach (['mhs_ti' => $ids['mhs_ti'], 'mhs_tmd' => $ids['mhs_tmd']] as $label => $docId) {
                $resp = $this->fetchDrawerJson(1001, $docId);
                if ($resp['status'] !== 200 || ($resp['payload']['success'] ?? false) !== true) {
                    throw new RuntimeException("Staff TU Jurusan JTIK seharusnya diizinkan membuka drawer '{$label}', didapat: " . json_encode($resp));
                }
            }
            foreach (['fallback_tmd' => $fallbackDocId, 'mhs_jtm' => $ids['mhs_jtm'], 'dosen_jtm' => $ids['dosen_jtm']] as $label => $docId) {
                $resp = $this->fetchDrawerJson(1001, $docId);
                if (($resp['payload']['success'] ?? true) !== false || ($resp['payload']['data'] ?? null) !== null || $resp['status'] < 400) {
                    throw new RuntimeException("Drawer seharusnya menolak akses Staff TU Jurusan JTIK ke '{$label}', didapat: " . json_encode($resp));
                }
            }

            // 3. Staff TU Jurusan JTM (1101): boleh mhs_jtm & dosen_jtm, ditolak mhs_ti & dosen_jtik_ticket
            foreach (['mhs_jtm' => $ids['mhs_jtm'], 'dosen_jtm' => $ids['dosen_jtm']] as $label => $docId) {
                $resp = $this->fetchDrawerJson(1101, $docId);
                if ($resp['status'] !== 200 || ($resp['payload']['success'] ?? false) !== true) {
                    throw new RuntimeException("Staff TU Jurusan JTM seharusnya diizinkan membuka drawer '{$label}', didapat: " . json_encode($resp));
                }
            }
            foreach (['mhs_ti' => $ids['mhs_ti'], 'dosen_jtik_ticket' => $ids['dosen_jtik_ticket']] as $label => $docId) {
                $resp = $this->fetchDrawerJson(1101, $docId);
                if (($resp['payload']['success'] ?? true) !== false || ($resp['payload']['data'] ?? null) !== null || $resp['status'] < 400) {
                    throw new RuntimeException("Drawer seharusnya menolak akses Staff TU Jurusan JTM ke '{$label}', didapat: " . json_encode($resp));
                }
            }
        } finally {
            if ($fallbackDocId > 0) {
                $fixtures['doc_ids']['fallback_tmd'] = $fallbackDocId;
            }
            $this->cleanupCrossUnitArchiveFixtures($fixtures);
        }
    }

    public function testProdiDropdownDynamicForJurusanHiddenAndIgnoredForProdi(): void {
        $fixtures = $this->seedCrossUnitArchiveFixtures();
        $tag = $fixtures['tag'];

        try {
            // 1. Staff TU Jurusan JTIK (1001): dropdown Prodi tampil dan memuat seluruh 5 prodi aktif JTIK
            $jtikHtml = $this->renderArchiveIndexHtml(1001, ['year' => '2025', 'search' => $tag]);
            $jtikProdiOpts = $this->extractSelectOptions($jtikHtml, 'prodi');
            if ($jtikProdiOpts === null) {
                throw new RuntimeException('Dropdown Prodi seharusnya tampil untuk Staff TU Jurusan JTIK.');
            }
            foreach ([
                '2' => 'Teknik Informatika',
                '3' => 'Teknik Multimedia Digital',
                '4' => 'Teknik Multimedia dan Jaringan',
                '5' => 'Rekayasa Keamanan Siber',
                '6' => 'Teknik Komputer dan Jaringan',
            ] as $unitId => $unitName) {
                if (($jtikProdiOpts[$unitId] ?? null) !== $unitName) {
                    throw new RuntimeException("Opsi Prodi JTIK harus memuat [{$unitId} => '{$unitName}'], didapat: " . json_encode($jtikProdiOpts));
                }
            }
            if (array_key_exists('201', $jtikProdiOpts) || in_array('Teknik Mesin', $jtikProdiOpts, true)) {
                throw new RuntimeException('Dropdown Prodi JTIK tidak boleh memuat prodi jurusan lain (Teknik Mesin).');
            }

            // Filter ?prodi=3 (TMD) bagi Staff TU Jurusan JTIK menyaring tepat ke unit 3 (mhs_tmd & dosen_tmd_waiting), bukan mhs_ti
            $jtikTmdHtml = $this->renderArchiveIndexHtml(1001, ['year' => '2025', 'search' => $tag, 'prodi' => '3']);
            if (!str_contains($jtikTmdHtml, "Arsip Uji {$tag} Mahasiswa TMD")) {
                throw new RuntimeException('Filter ?prodi=3 bagi Staff TU Jurusan JTIK seharusnya menampilkan dokumen Mahasiswa TMD.');
            }
            if (str_contains($jtikTmdHtml, "Arsip Uji {$tag} Mahasiswa TI")) {
                throw new RuntimeException('Filter ?prodi=3 bagi Staff TU Jurusan JTIK tidak boleh menampilkan dokumen Mahasiswa TI.');
            }

            // Filter ?prodi=TI (kode unit) bagi Staff TU Jurusan JTIK hanya menampilkan unit TI, tidak membocorkan JTIK dosen/unit_internal
            $jtikCodeTiHtml = $this->renderArchiveIndexHtml(1001, ['year' => '2025', 'search' => $tag, 'prodi' => 'TI']);
            if (!str_contains($jtikCodeTiHtml, "Arsip Uji {$tag} Mahasiswa TI")) {
                throw new RuntimeException('Filter ?prodi=TI bagi Staff TU Jurusan JTIK seharusnya menampilkan dokumen Mahasiswa TI.');
            }
            if (str_contains($jtikCodeTiHtml, "Arsip Uji {$tag} Dosen Tiket JTIK") || str_contains($jtikCodeTiHtml, "Arsip Uji {$tag} Unit Internal JTIK") || str_contains($jtikCodeTiHtml, "Arsip Uji {$tag} Mahasiswa TMD")) {
                throw new RuntimeException('Filter ?prodi=TI tidak boleh membocorkan dokumen unit JTIK atau TMD.');
            }

            // Filter ?prodi=0 tidak boleh diperlakukan sebagai 'semua'
            $jtikZeroProdiHtml = $this->renderArchiveIndexHtml(1001, ['year' => '2025', 'search' => $tag, 'prodi' => '0']);
            if (str_contains($jtikZeroProdiHtml, "Arsip Uji {$tag}")) {
                throw new RuntimeException('Filter ?prodi=0 tidak boleh meloloskan seluruh dokumen arsip.');
            }

            // Filter ?prodi=201 (prodi JTM) oleh Staff TU Jurusan JTIK tidak boleh membocorkan dokumen JTM
            $jtikCrossHtml = $this->renderArchiveIndexHtml(1001, ['year' => '2025', 'search' => $tag, 'prodi' => '201']);
            if (str_contains($jtikCrossHtml, "Arsip Uji {$tag} Mahasiswa JTM")) {
                throw new RuntimeException('Parameter ?prodi=201 tidak boleh membocorkan dokumen JTM ke Staff TU Jurusan JTIK.');
            }

            // 2. Staff TU Jurusan JTM (1101): dropdown Prodi memuat prodi aktif JTM, bukan JTIK
            $jtmHtml = $this->renderArchiveIndexHtml(1101, ['year' => '2025']);
            $jtmProdiOpts = $this->extractSelectOptions($jtmHtml, 'prodi');
            if ($jtmProdiOpts === null) {
                throw new RuntimeException('Dropdown Prodi seharusnya tampil untuk Staff TU Jurusan JTM.');
            }
            if (($jtmProdiOpts['201'] ?? null) !== 'Teknik Mesin') {
                throw new RuntimeException('Dropdown Prodi JTM seharusnya memuat [201 => Teknik Mesin], didapat: ' . json_encode($jtmProdiOpts));
            }
            if (array_key_exists('2', $jtmProdiOpts) || in_array('Teknik Informatika', $jtmProdiOpts, true)) {
                throw new RuntimeException('Dropdown Prodi JTM tidak boleh memuat prodi JTIK.');
            }

            // 3. Staff TU Program Studi TI (1002): dropdown Prodi disembunyikan & query ?prodi=3 diabaikan
            $tiHtml = $this->renderArchiveIndexHtml(1002, ['year' => '2025', 'search' => $tag, 'prodi' => '3']);
            $tiProdiOpts = $this->extractSelectOptions($tiHtml, 'prodi');
            if ($tiProdiOpts !== null) {
                throw new RuntimeException('Dropdown Prodi harus disembunyikan bagi Staff TU Program Studi.');
            }
            if (!str_contains($tiHtml, "Arsip Uji {$tag} Mahasiswa TI")) {
                throw new RuntimeException('Query ?prodi=3 harus diabaikan bagi Staff TU Program Studi TI sehingga arsip TI tetap tampil.');
            }
            if (str_contains($tiHtml, "Arsip Uji {$tag} Mahasiswa TMD")) {
                throw new RuntimeException('Query ?prodi=3 tidak boleh membocorkan arsip Mahasiswa TMD ke Staff TU Program Studi TI.');
            }
            if (str_contains($tiHtml, 'prodi=3')) {
                throw new RuntimeException('Query ?prodi=3 yang diabaikan tidak boleh diteruskan ke tautan tab/paginasi Staff TU Program Studi.');
            }
        } finally {
            $this->cleanupCrossUnitArchiveFixtures($fixtures);
        }
    }

    public function testDocumentTypeDropdownDynamicScopedAndFiltersPreciselyByDocumentTypeId(): void {
        $fixtures = $this->seedCrossUnitArchiveFixtures();
        $tag = $fixtures['tag'];

        try {
            // 1. Staff TU Prodi TI (1002): dropdown Jenis Dokumen dinamis (cakupan Ticket 02: TI + JTIK + global pejabat)
            $tiHtml = $this->renderArchiveIndexHtml(1002, ['year' => '2025', 'search' => $tag]);
            $tiDocTypes = $this->extractSelectOptions($tiHtml, 'doc_type');
            if ($tiDocTypes === null) {
                throw new RuntimeException('Dropdown doc_type tidak ditemukan untuk Staff TU Prodi TI.');
            }
            foreach ([
                '1'  => 'Surat Keterangan Mahasiswa Aktif',
                '2'  => 'Surat Pengantar Magang — TI',
                '3'  => 'Surat Persetujuan MBKM',
                '6'  => 'Surat Rekomendasi Lomba',
                '11' => 'Pengajuan Bebas Template (Lainnya)',
            ] as $dtId => $dtName) {
                if (($tiDocTypes[$dtId] ?? null) !== $dtName) {
                    throw new RuntimeException("Dropdown doc_type Staff TU Prodi TI harus memuat [{$dtId} => '{$dtName}'], didapat: " . json_encode($tiDocTypes));
                }
            }
            foreach (['7', '8', '9', '10', '4', '5'] as $forbiddenId) {
                if (array_key_exists($forbiddenId, $tiDocTypes)) {
                    throw new RuntimeException("Dropdown doc_type Staff TU Prodi TI tidak boleh memuat jenis ID {$forbiddenId} ({$tiDocTypes[$forbiddenId]}).");
                }
            }

            // 2. Staff TU Jurusan JTIK (1001): dropdown Jenis Dokumen mencakup JTIK + 5 prodi anaknya + SYS-LAINNYA (ADR-0021), tanpa non-pejabat
            $jtikHtml = $this->renderArchiveIndexHtml(1001, ['year' => '2025', 'search' => $tag]);
            $jtikDocTypes = $this->extractSelectOptions($jtikHtml, 'doc_type');
            if ($jtikDocTypes === null) {
                throw new RuntimeException('Dropdown doc_type tidak ditemukan untuk Staff TU Jurusan JTIK.');
            }
            foreach (['1', '2', '3', '6', '7', '8', '9', '10', '11'] as $expectedId) {
                if (!array_key_exists($expectedId, $jtikDocTypes)) {
                    throw new RuntimeException("Dropdown doc_type Staff TU Jurusan JTIK seharusnya memuat jenis ID {$expectedId}.");
                }
            }
            foreach (['4', '5'] as $forbiddenId) {
                if (array_key_exists($forbiddenId, $jtikDocTypes)) {
                    throw new RuntimeException("Dropdown doc_type Staff TU Jurusan JTIK tidak boleh memuat jenis non-pejabat ID {$forbiddenId}.");
                }
            }

            // 3. Filter presisi berdasarkan document_type_id (?doc_type=2 vs ?doc_type=7)
            $jtikMagangTiHtml = $this->renderArchiveIndexHtml(1001, ['year' => '2025', 'search' => $tag, 'doc_type' => '2']);
            if (!str_contains($jtikMagangTiHtml, "Arsip Uji {$tag} Mahasiswa TI")) {
                throw new RuntimeException('Filter ?doc_type=2 seharusnya menampilkan dokumen SP-MAGANG-TI.');
            }
            if (str_contains($jtikMagangTiHtml, "Arsip Uji {$tag} Mahasiswa TMD") || str_contains($jtikMagangTiHtml, "Arsip Uji {$tag} Dosen Tiket JTIK")) {
                throw new RuntimeException('Filter ?doc_type=2 tidak boleh menampilkan dokumen dengan document_type_id berbeda.');
            }

            // Filter ?doc_type=0 tidak boleh diperlakukan sebagai 'semua'
            $jtikZeroDocTypeHtml = $this->renderArchiveIndexHtml(1001, ['year' => '2025', 'search' => $tag, 'doc_type' => '0']);
            if (str_contains($jtikZeroDocTypeHtml, "Arsip Uji {$tag}")) {
                throw new RuntimeException('Filter ?doc_type=0 tidak boleh meloloskan seluruh dokumen arsip.');
            }

            // 4. Kompatibilitas mundur pemanggilan model Archive tanpa parameter cakupan dan doc_type string lama
            $archiveModel = new Archive();
            $legacyRows = $archiveModel->getArchives('semua', $tag, '2025', 'pengantar', 'semua');
            $legacyTitles = array_column($legacyRows, 'title');
            if (!in_array("Arsip Uji {$tag} Mahasiswa TI", $legacyTitles, true) || !in_array("Arsip Uji {$tag} Mahasiswa TMD", $legacyTitles, true)) {
                throw new RuntimeException('Kompatibilitas mundur filter string doc_type lama pada Archive::getArchives gagal: ' . json_encode($legacyTitles));
            }
        } finally {
            $this->cleanupCrossUnitArchiveFixtures($fixtures);
        }
    }

    public function testArchiveSubtitleDisplaysLoggedInStaffAcademicUnitDynamically(): void {
        // 1. Staff TU Prodi TI (1002)
        $tiSubtitle = $this->extractSubtitle($this->renderArchiveIndexHtml(1002));
        if (!str_contains($tiSubtitle, 'Teknik Informatika')) {
            throw new RuntimeException("Subjudul Buku Besar Arsip Staff TU Prodi TI harus memuat 'Teknik Informatika', didapat: '{$tiSubtitle}'");
        }
        if (str_contains($tiSubtitle, 'Periksa dan teruskan dokumen yang diajukan mahasiswa Teknik Informatika')) {
            throw new RuntimeException("Subjudul Buku Besar Arsip masih memuat teks statis lama: '{$tiSubtitle}'");
        }

        // 2. Staff TU Jurusan JTIK (1001)
        $jtikSubtitle = $this->extractSubtitle($this->renderArchiveIndexHtml(1001));
        if (!str_contains($jtikSubtitle, 'Jurusan Teknik Informatika dan Komputer')) {
            throw new RuntimeException("Subjudul Buku Besar Arsip Staff TU Jurusan JTIK harus memuat nama jurusan, didapat: '{$jtikSubtitle}'");
        }
        if (str_contains($jtikSubtitle, 'mahasiswa Teknik Informatika')) {
            throw new RuntimeException("Subjudul Staff TU Jurusan JTIK tidak boleh hardcoded 'mahasiswa Teknik Informatika': '{$jtikSubtitle}'");
        }

        // 3. Staff TU Prodi Teknik Mesin (1201)
        $tmSubtitle = $this->extractSubtitle($this->renderArchiveIndexHtml(1201));
        if (!str_contains($tmSubtitle, 'Teknik Mesin') || str_contains($tmSubtitle, 'Teknik Informatika')) {
            throw new RuntimeException("Subjudul Staff TU Prodi Teknik Mesin tidak dinamis, didapat: '{$tmSubtitle}'");
        }

        // 4. Staff TU Jurusan JTM (1101)
        $jtmSubtitle = $this->extractSubtitle($this->renderArchiveIndexHtml(1101));
        if (!str_contains($jtmSubtitle, 'Jurusan Teknik Mesin') || str_contains($jtmSubtitle, 'Teknik Informatika')) {
            throw new RuntimeException("Subjudul Staff TU Jurusan JTM tidak dinamis, didapat: '{$jtmSubtitle}'");
        }
    }
}
