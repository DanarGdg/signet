<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Issue 05:
 * Filter Interaktif Unit ("Unit Saya" / "Semua di Jurusan") & Perbaikan Tabel Daftar Tiket Staff TU.
 */
class StaffPermintaanDosenUnitFilterAndTableTest {
    private PDO $db;
    /** @var int[] */
    private array $createdRequestIds = [];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $methods = [
            'testControllerIndexDefaultsToUnitSayaAndSupportsSemuaDiJurusanForProdiAndJurusanStaff',
            'testControllerIndexOrdersByNeededByAscNullsLastThenCreatedAtAsc',
            'testControllerIndexRendersTargetUnitBadgeWithoutTypoAndRecipientPurposeSnippet',
            'testControllerIndexDocTypeDropdownIncludesOnlyPejabatInJurusanPlusLainnya',
            'testControllerIndexTabsFooterEmptyStateAndFinalStatusCountdown',
        ];

        $results = [];
        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            } finally {
                $this->cleanup();
            }
        }

        return $results;
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function cleanup(): void {
        TestDbCleanup::runInMaintenance($this->db, function (PDO $db): void {
            if (!empty($this->createdRequestIds)) {
                $marks = implode(',', array_fill(0, count($this->createdRequestIds), '?'));
                $db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$marks})")->execute($this->createdRequestIds);
                $db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$marks})")->execute($this->createdRequestIds);
                $this->createdRequestIds = [];
            }
        });
    }

    private function resolveFixtures(): array {
        $jtikProdiStaff = (int) $this->db->query("
            SELECT u.id
            FROM users u
            JOIN staff s ON s.user_id = u.id
            JOIN academic_units au ON au.id = s.academic_unit_id
            WHERE u.role = 'staff_tu' AND u.is_active = 1 AND au.type = 'prodi'
            ORDER BY u.id ASC
            LIMIT 1
        ")->fetchColumn();

        $subModel = new StaffSubmission();
        $prodiCtx = $subModel->staffContext($jtikProdiStaff);
        $this->assertTrue($prodiCtx !== null, 'Staff TU Prodi fixture harus tersedia.');
        $prodiUnitId = (int) $prodiCtx['unit_id'];
        $jurusanId = (int) $prodiCtx['jurusan_id'];

        $stmtJurStaff = $this->db->prepare("
            SELECT u.id
            FROM users u
            JOIN staff s ON s.user_id = u.id
            WHERE u.role = 'staff_tu' AND u.is_active = 1 AND s.academic_unit_id = :jid
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $stmtJurStaff->execute(['jid' => $jurusanId]);
        $jtikJurusanStaff = (int) $stmtJurStaff->fetchColumn();
        $this->assertTrue($jtikJurusanStaff > 0, 'Staff TU Jurusan fixture harus tersedia.');

        $stmtOtherStaff = $this->db->prepare("
            SELECT u.id
            FROM users u
            JOIN staff s ON s.user_id = u.id
            JOIN academic_units au ON au.id = s.academic_unit_id
            WHERE u.role = 'staff_tu' AND u.is_active = 1
              AND COALESCE(au.parent_id, au.id) <> :jid
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $stmtOtherStaff->execute(['jid' => $jurusanId]);
        $otherStaff = (int) $stmtOtherStaff->fetchColumn();
        $otherCtx = $subModel->staffContext($otherStaff);
        $this->assertTrue($otherCtx !== null, 'Staff TU jurusan lain fixture harus tersedia.');

        $stmtLec = $this->db->prepare("
            SELECT u.id
            FROM users u
            JOIN lecturers l ON l.user_id = u.id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.role = 'dosen' AND u.is_active = 1
              AND COALESCE(au.parent_id, au.id) = :jid
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $stmtLec->execute(['jid' => $jurusanId]);
        $jtikLecturer = (int) $stmtLec->fetchColumn();

        $stmtOtherLec = $this->db->prepare("
            SELECT u.id
            FROM users u
            JOIN lecturers l ON l.user_id = u.id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.role = 'dosen' AND u.is_active = 1
              AND COALESCE(au.parent_id, au.id) = :ojid
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $stmtOtherLec->execute(['ojid' => (int) $otherCtx['jurusan_id']]);
        $otherLecturer = (int) $stmtOtherLec->fetchColumn();

        $docTypeModel = new DocumentType();
        $pejabatTypes = $docTypeModel->getActivePejabatTypesForJurusan($jurusanId);
        $this->assertTrue(!empty($pejabatTypes), 'Minimal satu jenis dokumen pejabat harus tersedia.');
        $docTypeId = (int) $pejabatTypes[0]['id'];

        return [
            'prodi_staff_uid'   => $jtikProdiStaff,
            'jurusan_staff_uid' => $jtikJurusanStaff,
            'other_staff_uid'   => $otherStaff,
            'prodi_unit_id'     => $prodiUnitId,
            'jurusan_unit_id'   => $jurusanId,
            'other_unit_id'     => (int) $otherCtx['unit_id'],
            'jtik_lecturer_uid' => $jtikLecturer,
            'other_lecturer_uid'=> $otherLecturer,
            'doc_type_id'       => $docTypeId,
        ];
    }

    private function insertTicket(array $data): int {
        $code = 'REQ-I05-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, document_type_category,
                requester_id, target_academic_unit_id, target_recipient, purpose,
                needed_by, status, created_at
            ) VALUES (
                :code, :title, :doc_type_id, :cat,
                :req_id, :target_unit_id, :target_recipient, :purpose,
                :needed_by, :status, :created_at
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'             => $code,
            'title'            => $data['title'],
            'doc_type_id'      => $data['document_type_id'],
            'cat'              => $data['document_type_category'] ?? 'pejabat',
            'req_id'           => $data['requester_id'],
            'target_unit_id'   => $data['target_academic_unit_id'] ?? null,
            'target_recipient' => $data['target_recipient'] ?? null,
            'purpose'          => $data['purpose'] ?? 'Keperluan pengujian unit filter',
            'needed_by'        => $data['needed_by'] ?? null,
            'status'           => $data['status'] ?? 'baru',
            'created_at'       => $data['created_at'] ?? date('Y-m-d H:i:s'),
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $id;
        return $id;
    }

    private function runControllerIndex(int $staffUid, array $getParams = []): string {
        $getExport = var_export($getParams, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = {$getExport};
\\App\\Helpers\\Session::set('user_id', {$staffUid});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$staffUid}, 'role' => 'staff_tu', 'name' => 'Staff Uji']);
ob_start();
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP);
        $this->assertTrue($res['code'] === 0, 'Controller index gagal dijalankan: ' . $res['stderr']);
        return $res['stdout'];
    }

    public function testControllerIndexDefaultsToUnitSayaAndSupportsSemuaDiJurusanForProdiAndJurusanStaff(): void {
        $fx = $this->resolveFixtures();
        $marker = bin2hex(random_bytes(3));
        $prodiTitle = "PRODI_TICKET_{$marker}";
        $jurTitle = "JURUSAN_TICKET_{$marker}";
        $otherTitle = "OTHER_JUR_TICKET_{$marker}";

        $this->insertTicket([
            'title'                   => $prodiTitle,
            'document_type_id'        => $fx['doc_type_id'],
            'requester_id'            => $fx['jtik_lecturer_uid'],
            'target_academic_unit_id' => $fx['prodi_unit_id'],
            'status'                  => 'baru',
        ]);
        $this->insertTicket([
            'title'                   => $jurTitle,
            'document_type_id'        => $fx['doc_type_id'],
            'requester_id'            => $fx['jtik_lecturer_uid'],
            'target_academic_unit_id' => $fx['jurusan_unit_id'],
            'status'                  => 'baru',
        ]);
        $this->insertTicket([
            'title'                   => $otherTitle,
            'document_type_id'        => $fx['doc_type_id'],
            'requester_id'            => $fx['other_lecturer_uid'],
            'target_academic_unit_id' => $fx['other_unit_id'],
            'status'                  => 'baru',
        ]);

        // 1. Staff TU Prodi: default (tanpa scope) -> Unit Saya (hanya prodiTitle)
        $htmlProdiDefault = $this->runControllerIndex($fx['prodi_staff_uid'], ['search' => $marker]);
        $this->assertTrue(str_contains($htmlProdiDefault, 'Unit Saya'), 'Tombol filter Unit Saya harus tampil.');
        $this->assertTrue(str_contains($htmlProdiDefault, 'Semua di Jurusan'), 'Tombol filter Semua di Jurusan harus tampil.');
        $this->assertTrue(!str_contains($htmlProdiDefault, 'Ditujukan ke:'), 'Pill statis Ditujukan ke: harus sudah dihapus.');
        $this->assertTrue(str_contains($htmlProdiDefault, $prodiTitle), 'Default Staff TU Prodi harus menampilkan tiket ke Prodi-nya.');
        $this->assertTrue(!str_contains($htmlProdiDefault, $jurTitle), 'Default Staff TU Prodi (Unit Saya) tidak boleh menampilkan tiket ke Jurusan.');
        $this->assertTrue(!str_contains($htmlProdiDefault, $otherTitle), 'Staff TU Prodi tidak boleh melihat tiket jurusan lain.');

        // 2. Staff TU Prodi: scope=jurusan -> Semua di Jurusan (prodiTitle + jurTitle, tetap isolasi jurusan lain)
        $htmlProdiJurusan = $this->runControllerIndex($fx['prodi_staff_uid'], ['search' => $marker, 'scope' => 'jurusan']);
        $this->assertTrue(str_contains($htmlProdiJurusan, $prodiTitle), 'Semua di Jurusan harus menampilkan tiket Prodi.');
        $this->assertTrue(str_contains($htmlProdiJurusan, $jurTitle), 'Semua di Jurusan harus menampilkan tiket Jurusan.');
        $this->assertTrue(!str_contains($htmlProdiJurusan, $otherTitle), 'Semua di Jurusan tidak boleh membocorkan tiket jurusan lain.');

        // 3. Staff TU Jurusan: default (tanpa scope) -> Unit Saya (hanya jurTitle)
        $htmlJurDefault = $this->runControllerIndex($fx['jurusan_staff_uid'], ['search' => $marker]);
        $this->assertTrue(str_contains($htmlJurDefault, $jurTitle), 'Default Staff TU Jurusan harus menampilkan tiket ke Jurusan.');
        $this->assertTrue(!str_contains($htmlJurDefault, $prodiTitle), 'Default Staff TU Jurusan (Unit Saya) tidak boleh menampilkan tiket ke Prodi anak.');
        $this->assertTrue(!str_contains($htmlJurDefault, $otherTitle), 'Staff TU Jurusan tidak boleh melihat tiket jurusan lain.');

        // 4. Staff TU Jurusan: scope=jurusan -> Semua di Jurusan (prodiTitle + jurTitle)
        $htmlJurAll = $this->runControllerIndex($fx['jurusan_staff_uid'], ['search' => $marker, 'scope' => 'jurusan']);
        $this->assertTrue(str_contains($htmlJurAll, $prodiTitle), 'Staff TU Jurusan mode Semua di Jurusan harus menampilkan tiket Prodi anak.');
        $this->assertTrue(str_contains($htmlJurAll, $jurTitle), 'Staff TU Jurusan mode Semua di Jurusan harus menampilkan tiket Jurusan.');
        $this->assertTrue(!str_contains($htmlJurAll, $otherTitle), 'Staff TU Jurusan mode Semua di Jurusan tidak boleh membocorkan tiket jurusan lain.');
    }

    public function testControllerIndexOrdersByNeededByAscNullsLastThenCreatedAtAsc(): void {
        $fx = $this->resolveFixtures();
        $marker = bin2hex(random_bytes(3));
        $tNull = "ORD_NULL_{$marker}";
        $tLate = "ORD_LATE_{$marker}";
        $tUrgent = "ORD_URGENT_{$marker}";

        $this->insertTicket([
            'title'                   => $tNull,
            'document_type_id'        => $fx['doc_type_id'],
            'requester_id'            => $fx['jtik_lecturer_uid'],
            'target_academic_unit_id' => $fx['prodi_unit_id'],
            'needed_by'               => null,
            'created_at'              => date('Y-m-d H:i:s', strtotime('-3 hours')),
        ]);
        $this->insertTicket([
            'title'                   => $tLate,
            'document_type_id'        => $fx['doc_type_id'],
            'requester_id'            => $fx['jtik_lecturer_uid'],
            'target_academic_unit_id' => $fx['prodi_unit_id'],
            'needed_by'               => date('Y-m-d', strtotime('+7 days')),
            'created_at'              => date('Y-m-d H:i:s', strtotime('-2 hours')),
        ]);
        $this->insertTicket([
            'title'                   => $tUrgent,
            'document_type_id'        => $fx['doc_type_id'],
            'requester_id'            => $fx['jtik_lecturer_uid'],
            'target_academic_unit_id' => $fx['prodi_unit_id'],
            'needed_by'               => date('Y-m-d', strtotime('+1 day')),
            'created_at'              => date('Y-m-d H:i:s', strtotime('-1 hour')),
        ]);

        $html = $this->runControllerIndex($fx['prodi_staff_uid'], ['search' => $marker]);
        $posUrgent = strpos($html, $tUrgent);
        $posLate = strpos($html, $tLate);
        $posNull = strpos($html, $tNull);
        $this->assertTrue($posUrgent !== false && $posLate !== false && $posNull !== false, 'Ketiga tiket harus muncul.');
        $this->assertTrue($posUrgent < $posLate && $posLate < $posNull, 'Urutan harus needed_by ASC NULLS LAST (mendesak -> jauh -> null).');
    }

    public function testControllerIndexRendersTargetUnitBadgeWithoutTypoAndRecipientPurposeSnippet(): void {
        $fx = $this->resolveFixtures();
        $marker = bin2hex(random_bytes(3));
        $recipient = "Direktur PT Maju {$marker}";
        $purpose = "Permohonan surat pengantar penelitian lapangan {$marker}";

        $this->insertTicket([
            'title'                   => "Surat Pengantar {$marker}",
            'document_type_id'        => $fx['doc_type_id'],
            'requester_id'            => $fx['jtik_lecturer_uid'],
            'target_academic_unit_id' => $fx['jurusan_unit_id'],
            'target_recipient'        => $recipient,
            'purpose'                 => $purpose,
        ]);

        $html = $this->runControllerIndex($fx['jurusan_staff_uid'], ['search' => $marker, 'scope' => 'jurusan']);
        $this->assertTrue(!str_contains($html, 'Jurusan Jurusan'), 'Tidak boleh ada typo "Jurusan Jurusan" pada badge unit.');
        $this->assertTrue(str_contains($html, $recipient), 'Kolom permintaan harus menampilkan cuplikan Ditujukan Kepada.');
        $this->assertTrue(str_contains($html, $purpose), 'Kolom permintaan harus menampilkan cuplikan Perihal/Keperluan.');
    }

    public function testControllerIndexDocTypeDropdownIncludesOnlyPejabatInJurusanPlusLainnya(): void {
        $fx = $this->resolveFixtures();
        $html = $this->runControllerIndex($fx['prodi_staff_uid']);

        $docTypeModel = new DocumentType();
        $lainnya = $docTypeModel->findActiveLainnyaType();
        $this->assertTrue($lainnya !== null, 'SYS-LAINNYA harus tersedia.');
        $this->assertTrue(str_contains($html, 'value="' . (int) $lainnya['id'] . '"'), 'Dropdown jenis dokumen harus menyertakan opsi Lainnya.');

        $nonPejabatStmt = $this->db->query("
            SELECT id FROM document_types
            WHERE is_active = 1 AND category IN ('tanda_tangan_mandiri', 'langsung_dosen')
            LIMIT 1
        ");
        $nonPejabatId = $nonPejabatStmt->fetchColumn();
        if ($nonPejabatId !== false) {
            $this->assertTrue(!str_contains($html, 'value="' . (int) $nonPejabatId . '"'), 'Dropdown tidak boleh menyertakan jenis non-TU (tanda_tangan_mandiri / langsung_dosen).');
        }
    }

    public function testControllerIndexTabsFooterEmptyStateAndFinalStatusCountdown(): void {
        $fx = $this->resolveFixtures();
        $marker = bin2hex(random_bytes(3));
        $doneTitle = "DONE_TICKET_{$marker}";
        $rejTitle = "REJ_TICKET_{$marker}";
        $canTitle = "CAN_TICKET_{$marker}";

        $this->insertTicket([
            'title'                   => $doneTitle,
            'document_type_id'        => $fx['doc_type_id'],
            'requester_id'            => $fx['jtik_lecturer_uid'],
            'target_academic_unit_id' => $fx['prodi_unit_id'],
            'needed_by'               => date('Y-m-d', strtotime('+2 days')),
            'status'                  => 'selesai',
        ]);
        $this->insertTicket([
            'title'                   => $rejTitle,
            'document_type_id'        => $fx['doc_type_id'],
            'requester_id'            => $fx['jtik_lecturer_uid'],
            'target_academic_unit_id' => $fx['prodi_unit_id'],
            'needed_by'               => date('Y-m-d', strtotime('+2 days')),
            'status'                  => 'ditolak',
        ]);
        $this->insertTicket([
            'title'                   => $canTitle,
            'document_type_id'        => $fx['doc_type_id'],
            'requester_id'            => $fx['jtik_lecturer_uid'],
            'target_academic_unit_id' => $fx['prodi_unit_id'],
            'needed_by'               => date('Y-m-d', strtotime('+2 days')),
            'status'                  => 'dibatalkan',
        ]);

        // Tab Selesai
        $htmlSelesai = $this->runControllerIndex($fx['prodi_staff_uid'], ['tab' => 'selesai', 'search' => $marker]);
        $this->assertTrue(!str_contains($htmlSelesai, 'tab=dialihkan'), 'Tab Dialihkan harus dihapus.');
        $this->assertTrue(!str_contains($htmlSelesai, 'menunggu_info'), 'Referensi menunggu_info harus dihapus.');
        $this->assertTrue(str_contains($htmlSelesai, 'tab=ditolak'), 'Tab Ditolak harus tersedia.');
        $this->assertTrue(str_contains($htmlSelesai, 'tab=dibatalkan'), 'Tab Dibatalkan harus tersedia.');
        $this->assertTrue((bool) preg_match('/tab=selesai[^"]*"[^>]*>.*?Selesai.*?<span[^>]*>\s*\d+\s*<\/span>/s', $htmlSelesai), 'Tab Selesai harus menampilkan badge angka jumlah.');
        $this->assertTrue((bool) preg_match('/Menampilkan\s+\d+\s+dari\s+\d+\s+permintaan/', $htmlSelesai), 'Footer harus memakai teks "Menampilkan X dari Y permintaan".');
        $this->assertTrue(!str_contains($htmlSelesai, 'hari lagi'), 'Countdown tidak boleh tampil pada baris berstatus selesai.');

        // Tab Ditolak
        $htmlDitolak = $this->runControllerIndex($fx['prodi_staff_uid'], ['tab' => 'ditolak', 'search' => $marker]);
        $this->assertTrue(str_contains($htmlDitolak, $rejTitle), 'Tab Ditolak harus menampilkan tiket ditolak.');
        $this->assertTrue(!str_contains($htmlDitolak, 'hari lagi'), 'Countdown tidak boleh tampil pada baris berstatus ditolak.');

        // Tab Dibatalkan
        $htmlDibatalkan = $this->runControllerIndex($fx['prodi_staff_uid'], ['tab' => 'dibatalkan', 'search' => $marker]);
        $this->assertTrue(str_contains($htmlDibatalkan, $canTitle), 'Tab Dibatalkan harus menampilkan tiket dibatalkan.');
        $this->assertTrue(!str_contains($htmlDibatalkan, 'hari lagi'), 'Countdown tidak boleh tampil pada baris berstatus dibatalkan.');

        // Empty state kontekstual pada tab Ditolak (ketika tidak ada tiket cocok)
        $htmlEmptyDitolak = $this->runControllerIndex($fx['prodi_staff_uid'], ['tab' => 'ditolak', 'search' => 'TIDAK_ADA_' . $marker]);
        $this->assertTrue(str_contains($htmlEmptyDitolak, 'ditolak'), 'Empty state harus kontekstual.');
    }
}
