<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\PermintaanDosen;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Ticket 04: Pembaruan Pembatalan (`dibatalkan`), Detail Alasan, Pencarian & Polish UI Sisi Dosen
 */
class DosenMintaSuratCancelDetailSearchPolishTest {
    private PDO $db;
    private array $createdDocTypeIds = [];
    private array $createdTicketIds = [];
    private array $createdLecturers = [];
    private array $createdStaff = [];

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
        $methods = [
            'testCancelTransitionsBaruToDibatalkanWithReasonAndRejectsNonBaru',
            'testDetailViewDistinguishesDitolakVsDibatalkanAndOmitsNadiaPutri',
            'testDetailStepperMatchesDiprosesActiveStepAndDirectSendText',
            'testIndexSearchPreservesTabAndReloadValueAndSeparatesDitolakDibatalkanWithoutGearOrDialihkan',
            'testRevisionSearchPurposeRecipientIndoDatesCategoryLabelsAndFinalCountdownHidden',
        ];

        $results = [];
        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->createdDocTypeIds = [];
        $this->createdTicketIds = [];
        $this->createdLecturers = [];
        $this->createdStaff = [];
    }

    private function tearDown(): void {
        TestDbCleanup::runInMaintenance($this->db, function (PDO $pdo): void {
            if (!empty($this->createdTicketIds)) {
                $in = implode(',', array_map('intval', $this->createdTicketIds));
                $pdo->exec("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$in})");
                $pdo->exec("DELETE FROM permintaan_dosen WHERE id IN ({$in})");
            }
            if (!empty($this->createdDocTypeIds)) {
                $in = implode(',', array_map('intval', $this->createdDocTypeIds));
                $pdo->exec("DELETE FROM permintaan_dosen WHERE document_type_id IN ({$in})");
                $pdo->exec("DELETE FROM document_types WHERE id IN ({$in})");
            }
            foreach ($this->createdLecturers as $fixture) {
                $pdo->prepare('DELETE FROM audit_logs WHERE user_id = ?')->execute([$fixture['user_id']]);
                $pdo->prepare('DELETE FROM lecturer_affiliations WHERE lecturer_id = ?')->execute([$fixture['lecturer_id']]);
                $pdo->prepare('DELETE FROM lecturers WHERE id = ?')->execute([$fixture['lecturer_id']]);
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$fixture['user_id']]);
            }
            foreach ($this->createdStaff as $fixture) {
                $pdo->prepare('DELETE FROM staff WHERE id = ?')->execute([$fixture['staff_id']]);
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$fixture['user_id']]);
            }
        });
    }

    private function assertTrue(bool $cond, string $msg): void {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    private function assertFalse(bool $cond, string $msg): void {
        if ($cond) {
            throw new RuntimeException($msg);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $msg): void {
        if ($expected !== $actual) {
            throw new RuntimeException($msg . ' (expected=' . var_export($expected, true) . ', actual=' . var_export($actual, true) . ')');
        }
    }

    private function createLecturerFixture(int $unitId = 1): array {
        $suffix = bin2hex(random_bytes(4));
        $email = "dosen_t04_{$suffix}@signet.test";
        $hash = password_hash('Test1234!', PASSWORD_BCRYPT);

        $this->db->prepare("INSERT INTO users (email, password, role, is_active) VALUES (?, ?, 'dosen', 1)")
            ->execute([$email, $hash]);
        $userId = (int) $this->db->lastInsertId();

        $nip = '19900101' . strtoupper(substr($suffix, 0, 8));
        $name = "Dosen T04 {$suffix}";
        $this->db->prepare("INSERT INTO lecturers (user_id, name, nip, academic_unit_id) VALUES (?, ?, ?, ?)")
            ->execute([$userId, $name, $nip, $unitId]);
        $lecturerId = (int) $this->db->lastInsertId();

        $this->db->prepare("INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary) VALUES (?, ?, 1)")
            ->execute([$lecturerId, $unitId]);

        $fixture = ['user_id' => $userId, 'lecturer_id' => $lecturerId, 'name' => $name, 'unit_id' => $unitId];
        $this->createdLecturers[] = $fixture;
        return $fixture;
    }

    private function createStaffFixture(int $unitId = 1, string $name = 'Staff Penolak T04'): array {
        $suffix = bin2hex(random_bytes(4));
        $email = "staff_t04_{$suffix}@signet.test";
        $hash = password_hash('Test1234!', PASSWORD_BCRYPT);

        $this->db->prepare("INSERT INTO users (email, password, role, is_active) VALUES (?, ?, 'staff_tu', 1)")
            ->execute([$email, $hash]);
        $userId = (int) $this->db->lastInsertId();

        $nip = '19880202' . strtoupper(substr($suffix, 0, 8));
        $this->db->prepare("INSERT INTO staff (user_id, name, nip, academic_unit_id) VALUES (?, ?, ?, ?)")
            ->execute([$userId, $name, $nip, $unitId]);
        $staffId = (int) $this->db->lastInsertId();

        $fixture = ['user_id' => $userId, 'staff_id' => $staffId, 'name' => $name];
        $this->createdStaff[] = $fixture;
        return $fixture;
    }

    private function createDocTypeFixture(int $unitId = 1): int {
        $tag = bin2hex(random_bytes(3));
        $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active)
            VALUES (?, ?, 'pejabat', 'jurusan', ?, 0, 1)
        ")->execute(["Jenis T04 {$tag}", "T04-{$tag}", $unitId]);
        $id = (int) $this->db->lastInsertId();
        $this->createdDocTypeIds[] = $id;
        return $id;
    }

    private function createTicket(array $overrides = []): int {
        $tag = strtoupper(bin2hex(random_bytes(3)));
        $defaults = [
            'request_code'             => "PMT-2026-{$tag}",
            'requester_id'             => $overrides['requester_id'] ?? 1,
            'document_type_id'         => $overrides['document_type_id'] ?? 1,
            'document_type_category'   => $overrides['document_type_category'] ?? 'pejabat',
            'title'                    => "Tiket Uji T04 {$tag}",
            'purpose'                  => 'Keperluan pengujian otomatis Ticket 04',
            'target_recipient'         => $overrides['target_recipient'] ?? 'Penerima Default T04',
            'directed_to'              => 'Admin Jurusan JTIK',
            'target_academic_unit_id'  => 1,
            'status'                   => 'baru',
            'assigned_staff_id'        => null,
            'cancel_reason'            => null,
            'is_sent_without_official' => 0,
            'sent_file_name'           => null,
            'sent_file_path'           => null,
            'sent_file_size'           => null,
            'sent_note'                => null,
            'sent_at'                  => null,
            'needed_by'                => $overrides['needed_by'] ?? null,
        ];
        $data = array_merge($defaults, $overrides);

        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, requester_id, document_type_id, document_type_category, title, purpose,
                target_recipient, directed_to, target_academic_unit_id, status, assigned_staff_id,
                cancel_reason, is_sent_without_official, sent_file_name, sent_file_path,
                sent_file_size, sent_note, sent_at, needed_by
            ) VALUES (
                :request_code, :requester_id, :document_type_id, :document_type_category, :title, :purpose,
                :target_recipient, :directed_to, :target_academic_unit_id, :status, :assigned_staff_id,
                :cancel_reason, :is_sent_without_official, :sent_file_name, :sent_file_path,
                :sent_file_size, :sent_note, :sent_at, :needed_by
            )
        ");
        $stmt->execute($data);
        $id = (int) $this->db->lastInsertId();
        $this->createdTicketIds[] = $id;
        return $id;
    }

    public function testCancelTransitionsBaruToDibatalkanWithReasonAndRejectsNonBaru(): void {
        $dosen = $this->createLecturerFixture(1);
        $docTypeId = $this->createDocTypeFixture(1);

        $baruId = $this->createTicket([
            'requester_id'     => $dosen['user_id'],
            'document_type_id' => $docTypeId,
            'status'           => 'baru',
        ]);
        $diprosesId = $this->createTicket([
            'requester_id'     => $dosen['user_id'],
            'document_type_id' => $docTypeId,
            'status'           => 'diproses',
        ]);

        $uid = $dosen['user_id'];
        $resBaru = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST['cancel_reason'] = 'Jadwal kegiatan berubah sehingga surat tidak diperlukan.';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
(new \\App\\Controllers\\Dosen\\MintaSuratController())->cancel(new \\Core\\Request(), new \\Core\\Response(), '{$baruId}');
PHP, '.tmp_t04_cancel_baru_');
        $this->assertSame(0, $resBaru['code'], 'Controller cancel pada tiket baru harus keluar bersih: ' . $resBaru['stderr']);

        $rowBaru = $this->db->query("SELECT status, cancel_reason FROM permintaan_dosen WHERE id = {$baruId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('dibatalkan', $rowBaru['status'] ?? null, 'Pembatalan tiket baru harus menyimpan status dibatalkan.');
        $this->assertSame(
            'Jadwal kegiatan berubah sehingga surat tidak diperlukan.',
            $rowBaru['cancel_reason'] ?? null,
            'Alasan pembatalan harus tersimpan di cancel_reason.'
        );

        // Tiket diproses tidak boleh dibatalkan
        $resDiproses = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST['cancel_reason'] = 'Mencoba membatalkan tiket yang sudah diproses';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
(new \\App\\Controllers\\Dosen\\MintaSuratController())->cancel(new \\Core\\Request(), new \\Core\\Response(), '{$diprosesId}');
PHP, '.tmp_t04_cancel_diproses_');
        $this->assertSame(0, $resDiproses['code'], 'Controller cancel pada tiket diproses harus keluar bersih: ' . $resDiproses['stderr']);

        $rowDiproses = $this->db->query("SELECT status, cancel_reason FROM permintaan_dosen WHERE id = {$diprosesId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('diproses', $rowDiproses['status'] ?? null, 'Tiket berstatus diproses tidak boleh berubah saat dibatalkan.');
        $this->assertSame(null, $rowDiproses['cancel_reason'] ?? null, 'cancel_reason tiket diproses harus tetap null.');
    }

    private function renderDetail(int $uid, int $ticketId): string {
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}');
echo ob_get_clean();
PHP, '.tmp_t04_detail_');
        if ($res['code'] !== 0) {
            throw new RuntimeException('Detail controller gagal: ' . $res['stderr']);
        }
        return $res['stdout'];
    }

    public function testDetailViewDistinguishesDitolakVsDibatalkanAndOmitsNadiaPutri(): void {
        $dosen = $this->createLecturerFixture(1);
        $staff = $this->createStaffFixture(1, 'Rina Staff TU');
        $docTypeId = $this->createDocTypeFixture(1);

        $ditolakId = $this->createTicket([
            'requester_id'      => $dosen['user_id'],
            'document_type_id'  => $docTypeId,
            'status'            => 'ditolak',
            'assigned_staff_id' => $staff['user_id'],
            'cancel_reason'     => 'Format lampiran belum sesuai ketentuan unit.',
        ]);
        $dibatalkanId = $this->createTicket([
            'requester_id'      => $dosen['user_id'],
            'document_type_id'  => $docTypeId,
            'status'            => 'dibatalkan',
            'assigned_staff_id' => null,
            'cancel_reason'     => 'Kegiatan ditunda ke semester depan.',
        ]);
        $baruNoStaffId = $this->createTicket([
            'requester_id'      => $dosen['user_id'],
            'document_type_id'  => $docTypeId,
            'status'            => 'baru',
            'assigned_staff_id' => null,
            'directed_to'       => 'Admin Jurusan JTIK',
        ]);

        $uid = $dosen['user_id'];
        $htmlDitolak = $this->renderDetail($uid, $ditolakId);
        $this->assertTrue(str_contains($htmlDitolak, 'Alasan Penolakan') || str_contains($htmlDitolak, 'Alasan penolakan'), 'Tiket ditolak harus menampilkan kartu Alasan Penolakan.');
        $this->assertTrue(str_contains($htmlDitolak, 'Rina Staff TU'), 'Tiket ditolak harus menampilkan identitas Staff TU penolak.');
        $this->assertTrue(str_contains($htmlDitolak, 'Format lampiran belum sesuai ketentuan unit.'), 'Tiket ditolak harus menampilkan alasan penolakan.');
        $this->assertFalse(str_contains($htmlDitolak, 'Dibatalkan dosen'), 'Tiket ditolak tidak boleh bertuliskan "Dibatalkan dosen".');
        $this->assertFalse(str_contains($htmlDitolak, 'Alasan pembatalan') || str_contains($htmlDitolak, 'Alasan Pembatalan'), 'Tiket ditolak tidak boleh menampilkan judul Alasan Pembatalan.');
        $this->assertFalse(str_contains($htmlDitolak, 'Nadia Putri'), 'Detail tidak boleh memuat fallback hardcoded Nadia Putri.');

        $htmlDibatalkan = $this->renderDetail($uid, $dibatalkanId);
        $this->assertTrue(str_contains($htmlDibatalkan, 'Alasan Pembatalan') || str_contains($htmlDibatalkan, 'Alasan pembatalan'), 'Tiket dibatalkan harus menampilkan kartu Alasan Pembatalan.');
        $this->assertTrue(str_contains($htmlDibatalkan, $dosen['name']), 'Tiket dibatalkan harus menampilkan identitas Dosen pemohon.');
        $this->assertTrue(str_contains($htmlDibatalkan, 'Kegiatan ditunda ke semester depan.'), 'Tiket dibatalkan harus menampilkan alasan pembatalan.');
        $this->assertTrue(str_contains($htmlDibatalkan, 'Dibatalkan'), 'Tiket dibatalkan harus menampilkan label status Dibatalkan.');
        $this->assertFalse(str_contains($htmlDibatalkan, 'Alasan penolakan') || str_contains($htmlDibatalkan, 'Alasan Penolakan'), 'Tiket dibatalkan tidak boleh menampilkan Alasan Penolakan.');
        $this->assertFalse(str_contains($htmlDibatalkan, 'Nadia Putri'), 'Detail tiket dibatalkan tidak boleh memuat Nadia Putri.');

        $htmlBaru = $this->renderDetail($uid, $baruNoStaffId);
        $this->assertFalse(str_contains($htmlBaru, 'Nadia Putri'), 'Detail tiket baru tanpa staff tidak boleh memuat fallback hardcoded Nadia Putri.');
        $this->assertTrue(str_contains($htmlBaru, 'name="cancel_reason"'), 'Halaman detail tiket baru harus menyediakan input alasan pembatalan.');
    }

    public function testDetailStepperMatchesDiprosesActiveStepAndDirectSendText(): void {
        $dosen = $this->createLecturerFixture(1);
        $docTypeId = $this->createDocTypeFixture(1);

        $diprosesId = $this->createTicket([
            'requester_id'      => $dosen['user_id'],
            'document_type_id'  => $docTypeId,
            'status'            => 'diproses',
            'assigned_staff_id' => null,
            'directed_to'       => 'Admin Jurusan JTIK',
        ]);
        $directSendId = $this->createTicket([
            'requester_id'             => $dosen['user_id'],
            'document_type_id'         => $docTypeId,
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
            'sent_file_name'           => 'hasil-tu.pdf',
            'sent_file_path'           => 'storage/uploads/hasil-tu.pdf',
            'sent_file_size'           => 1024,
            'sent_at'                  => '2026-12-10 10:00:00',
        ]);

        $uid = $dosen['user_id'];
        $htmlDiproses = $this->renderDetail($uid, $diprosesId);
        $this->assertFalse(str_contains($htmlDiproses, 'Nadia Putri'), 'Detail diproses tanpa staff tidak boleh memuat Nadia Putri.');
        // Pada status diproses, Step 3 (Surat Diajukan) harus memiliki indikator aktif (#FFCC00), bukan angka 3 pending
        if (!preg_match('/<!-- STEP 3: Surat Diajukan -->(.*?)<!-- STEP 4: Terkirim ke Anda -->/s', $htmlDiproses, $mStep3)) {
            throw new RuntimeException('Gagal mengekstrak blok STEP 3 pada detail.php');
        }
        $this->assertTrue(str_contains($mStep3[1], '#FFCC00'), 'Pada status diproses, STEP 3 (Surat Diajukan) harus aktif dengan ring #FFCC00.');

        $htmlDirect = $this->renderDetail($uid, $directSendId);
        if (!preg_match('/<!-- STEP 3: Surat Diajukan -->(.*?)<!-- STEP 4: Terkirim ke Anda -->/s', $htmlDirect, $mStep3Direct)) {
            throw new RuntimeException('Gagal mengekstrak blok STEP 3 pada detail.php (kirim langsung)');
        }
        $this->assertFalse(str_contains($mStep3Direct[1], 'Ditandatangani'), 'Pada tiket kirim langsung (is_sent_without_official=1), STEP 3 tidak boleh menuliskan Ditandatangani.');
        $this->assertTrue(
            str_contains($mStep3Direct[1], 'dikirim langsung oleh Staff TU') || str_contains($mStep3Direct[1], 'Dikirim langsung oleh Staff TU'),
            'Pada tiket kirim langsung, STEP 3 harus menjelaskan bahwa berkas dikirim langsung oleh Staff TU.'
        );
    }

    public function testIndexSearchPreservesTabAndReloadValueAndSeparatesDitolakDibatalkanWithoutGearOrDialihkan(): void {
        $dosen = $this->createLecturerFixture(1);
        $staff = $this->createStaffFixture(1, 'Staff Index T04');
        $docTypeId = $this->createDocTypeFixture(1);

        $this->createTicket([
            'requester_id'     => $dosen['user_id'],
            'document_type_id' => $docTypeId,
            'status'           => 'baru',
            'title'            => 'Undangan Seminar Alpha',
        ]);
        $this->createTicket([
            'requester_id'     => $dosen['user_id'],
            'document_type_id' => $docTypeId,
            'status'           => 'diproses',
            'title'            => 'Surat Tugas Beta',
        ]);
        $this->createTicket([
            'requester_id'     => $dosen['user_id'],
            'document_type_id' => $docTypeId,
            'status'           => 'selesai',
            'title'            => 'Surat Selesai Gamma',
        ]);
        $this->createTicket([
            'requester_id'      => $dosen['user_id'],
            'document_type_id'  => $docTypeId,
            'status'            => 'ditolak',
            'assigned_staff_id' => $staff['user_id'],
            'title'             => 'Surat Ditolak Delta',
        ]);
        $this->createTicket([
            'requester_id'      => $dosen['user_id'],
            'document_type_id'  => $docTypeId,
            'status'            => 'dibatalkan',
            'assigned_staff_id' => null,
            'title'             => 'Surat Dibatalkan Epsilon',
        ]);

        $uid = $dosen['user_id'];
        $renderIndex = static function (string $tab, string $search = '') use ($uid): string {
            $tabEsc = addslashes($tab);
            $searchEsc = addslashes($search);
            $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET['tab'] = '{$tabEsc}';
\$_GET['search'] = '{$searchEsc}';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t04_index_');
            if ($res['code'] !== 0) {
                throw new RuntimeException('Index controller gagal: ' . $res['stderr']);
            }
            return $res['stdout'];
        };

        // 1. Pencarian pada tab aktif mempertahankan tab & nilai input search saat reload + stepper diproses aktif di Step 3
        $htmlSearch = $renderIndex('aktif', 'Beta');
        $this->assertTrue(str_contains($htmlSearch, 'name="search"'), 'Halaman daftar harus memiliki input pencarian name="search".');
        $this->assertTrue(str_contains($htmlSearch, 'value="Beta"'), 'Input pencarian harus menampilkan kata kunci Beta saat reload.');
        $this->assertTrue(str_contains($htmlSearch, 'name="tab"') && str_contains($htmlSearch, 'value="aktif"'), 'Form pencarian harus mempertahankan tab aktif.');
        $this->assertTrue(str_contains($htmlSearch, 'Surat Tugas Beta'), 'Hasil pencarian harus menampilkan tiket yang cocok.');
        $this->assertFalse(str_contains($htmlSearch, 'Undangan Seminar Alpha'), 'Hasil pencarian tidak boleh menampilkan tiket aktif lain yang tidak cocok.');
        $this->assertTrue(str_contains($htmlSearch, 'tab=dibatalkan'), 'Halaman daftar harus memiliki tab Dibatalkan terpisah dari Ditolak.');
        $this->assertFalse(str_contains($htmlSearch, 'Dialihkan'), 'Halaman daftar tidak boleh menggunakan istilah Dialihkan.');
        if (!preg_match('/<!-- Step 3: Surat Diajukan -->(.*?)<!-- Step 4: Terkirim ke Anda -->/s', $htmlSearch, $mIdxStep3)) {
            throw new RuntimeException('Gagal mengekstrak blok Step 3 pada index.php');
        }
        $this->assertTrue(str_contains($mIdxStep3[1], '#FFCC00'), 'Pada status diproses di halaman daftar, Step 3 (Surat Diajukan) harus aktif dengan ring #FFCC00.');

        // 2. Tab ditolak & tab dibatalkan terpisah dan tanpa istilah Dialihkan
        $htmlDitolak = $renderIndex('ditolak');
        $this->assertTrue(str_contains($htmlDitolak, 'Surat Ditolak Delta'), 'Tab ditolak harus menampilkan tiket ditolak.');
        $this->assertFalse(str_contains($htmlDitolak, 'Surat Dibatalkan Epsilon'), 'Tab ditolak tidak boleh menampilkan tiket dibatalkan.');
        $this->assertFalse(str_contains($htmlDitolak, 'Dialihkan'), 'Tab ditolak tidak boleh menggunakan istilah Dialihkan.');

        $htmlDibatalkan = $renderIndex('dibatalkan');
        $this->assertTrue(str_contains($htmlDibatalkan, 'Surat Dibatalkan Epsilon'), 'Tab dibatalkan harus menampilkan tiket dibatalkan.');
        $this->assertFalse(str_contains($htmlDibatalkan, 'Surat Ditolak Delta'), 'Tab dibatalkan tidak boleh menampilkan tiket ditolak.');
        $this->assertFalse(str_contains($htmlDibatalkan, 'Dialihkan'), 'Tab dibatalkan tidak boleh menggunakan istilah Dialihkan.');

        // 3. Tab selesai tidak memiliki tombol ikon gerigi (Pengaturan Dokumen) duplikat
        $htmlSelesai = $renderIndex('selesai');
        $this->assertTrue(str_contains($htmlSelesai, 'Surat Selesai Gamma'), 'Tab selesai harus menampilkan tiket selesai.');
        $this->assertFalse(str_contains($htmlSelesai, 'Pengaturan Dokumen'), 'Kartu tiket selesai tidak boleh memiliki tombol gerigi Pengaturan Dokumen duplikat.');
    }

    public function testRevisionSearchPurposeRecipientIndoDatesCategoryLabelsAndFinalCountdownHidden(): void {
        $dosen = $this->createLecturerFixture(1);
        $docTypeId = $this->createDocTypeFixture(1);
        $futureDate = date('Y-m-d', strtotime('+5 days'));

        $futureAugustDate = ((int) date('Y') + 1) . '-08-17';

        $activeId = $this->createTicket([
            'requester_id'           => $dosen['user_id'],
            'document_type_id'       => $docTypeId,
            'document_type_category' => 'pejabat',
            'status'                 => 'baru',
            'title'                  => 'Surat Pengantar Riset',
            'purpose'                => 'Validasi keperluan unik RisetKriptografi99',
            'target_recipient'       => 'Dekan FTI Unik77',
            'needed_by'              => $futureAugustDate,
        ]);

        $finalSelesaiId = $this->createTicket([
            'requester_id'           => $dosen['user_id'],
            'document_type_id'       => $docTypeId,
            'document_type_category' => 'langsung_dosen',
            'status'                 => 'selesai',
            'title'                  => 'Surat Selesai Final',
            'needed_by'              => $futureDate,
            'sent_at'                => '2026-05-10 09:00:00',
        ]);

        $finalDitolakId = $this->createTicket([
            'requester_id'           => $dosen['user_id'],
            'document_type_id'       => $docTypeId,
            'document_type_category' => 'tanda_tangan_mandiri',
            'status'                 => 'ditolak',
            'title'                  => 'Surat Ditolak Final',
            'needed_by'              => $futureDate,
            'cancel_reason'          => 'Alasan penolakan uji.',
        ]);

        $finalDibatalkanId = $this->createTicket([
            'requester_id'           => $dosen['user_id'],
            'document_type_id'       => $docTypeId,
            'document_type_category' => 'pejabat',
            'status'                 => 'dibatalkan',
            'title'                  => 'Surat Dibatalkan Final',
            'needed_by'              => $futureDate,
            'cancel_reason'          => 'Alasan pembatalan uji.',
        ]);

        $uid = $dosen['user_id'];
        $renderIndex = static function (string $tab, string $search = '') use ($uid): string {
            $tabEsc = addslashes($tab);
            $searchEsc = addslashes($search);
            $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET['tab'] = '{$tabEsc}';
\$_GET['search'] = '{$searchEsc}';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t04_rev_idx_');
            if ($res['code'] !== 0) {
                throw new RuntimeException('Index controller gagal: ' . $res['stderr']);
            }
            return $res['stdout'];
        };

        // 1. Pencarian berdasarkan purpose dan target_recipient + placeholder diperbarui + kategori manusiawi
        $htmlPurpose = $renderIndex('aktif', 'RisetKriptografi99');
        $this->assertTrue(str_contains($htmlPurpose, 'Surat Pengantar Riset'), 'Pencarian berdasarkan purpose harus menemukan tiket yang cocok.');
        $this->assertTrue(str_contains($htmlPurpose, 'Cari judul, keperluan, penerima, atau kode...'), 'Placeholder pencarian harus diperbarui.');
        $this->assertTrue(str_contains($htmlPurpose, 'Penandatanganan Pejabat'), 'Index harus memetakan kategori pejabat menjadi label manusiawi.');
        $this->assertFalse(str_contains($htmlPurpose, '>pejabat<'), 'Index tidak boleh merender slug mentah pejabat.');

        $htmlRecipient = $renderIndex('aktif', 'Dekan FTI Unik77');
        $this->assertTrue(str_contains($htmlRecipient, 'Surat Pengantar Riset'), 'Pencarian berdasarkan target_recipient harus menemukan tiket yang cocok.');

        // 2. Detail aktif: format tanggal Indonesia, label kategori manusiawi, dan countdown tampil
        $futureAugustYear = (int) date('Y') + 1;
        $htmlActiveDetail = $this->renderDetail($uid, $activeId);
        $this->assertTrue(
            str_contains($htmlActiveDetail, "17 Agu {$futureAugustYear}") || str_contains($htmlActiveDetail, "17 Agustus {$futureAugustYear}"),
            'Tanggal tenggat pada detail harus diformat Bahasa Indonesia (Agu/Agustus).'
        );
        $this->assertFalse(str_contains($htmlActiveDetail, "17 Aug {$futureAugustYear}"), 'Tanggal detail tidak boleh menggunakan bulan bahasa Inggris (Aug).');
        $this->assertTrue(str_contains($htmlActiveDetail, 'Penandatanganan Pejabat'), 'Detail harus memetakan kategori pejabat menjadi label manusiawi.');
        $this->assertFalse(str_contains($htmlActiveDetail, '>pejabat<'), 'Detail tidak boleh merender slug mentah pejabat.');
        $this->assertTrue(str_contains($htmlActiveDetail, 'hari lagi'), 'Tiket aktif harus tetap menampilkan countdown tenggat.');

        // 3. Detail final (selesai, ditolak, dibatalkan): countdown disembunyikan, tanggal Indonesia, tanpa slug mentah
        $htmlSelesaiDetail = $this->renderDetail($uid, $finalSelesaiId);
        $this->assertFalse(str_contains($htmlSelesaiDetail, 'hari lagi') || str_contains($htmlSelesaiDetail, 'hari lalu'), 'Tiket selesai tidak boleh menampilkan countdown tenggat.');
        $this->assertTrue(str_contains($htmlSelesaiDetail, '10 Mei 2026'), 'Tanggal selesai harus memakai format Indonesia (Mei).');
        $this->assertFalse(str_contains($htmlSelesaiDetail, '10 May 2026'), 'Tanggal selesai tidak boleh memakai bulan Inggris (May).');
        $this->assertTrue(str_contains($htmlSelesaiDetail, 'Langsung ke Dosen'), 'Detail harus memetakan kategori langsung_dosen menjadi Langsung ke Dosen.');
        $this->assertFalse(str_contains($htmlSelesaiDetail, 'langsung_dosen'), 'Detail tidak boleh merender slug mentah langsung_dosen.');

        $htmlDitolakDetail = $this->renderDetail($uid, $finalDitolakId);
        $this->assertFalse(str_contains($htmlDitolakDetail, 'hari lagi') || str_contains($htmlDitolakDetail, 'hari lalu'), 'Tiket ditolak tidak boleh menampilkan countdown tenggat.');
        $this->assertTrue(str_contains($htmlDitolakDetail, 'Tanda Tangan Mandiri'), 'Detail harus memetakan kategori tanda_tangan_mandiri menjadi Tanda Tangan Mandiri.');
        $this->assertFalse(str_contains($htmlDitolakDetail, 'tanda_tangan_mandiri'), 'Detail tidak boleh merender slug mentah tanda_tangan_mandiri.');

        $htmlDibatalkanDetail = $this->renderDetail($uid, $finalDibatalkanId);
        $this->assertFalse(str_contains($htmlDibatalkanDetail, 'hari lagi') || str_contains($htmlDibatalkanDetail, 'hari lalu'), 'Tiket dibatalkan tidak boleh menampilkan countdown tenggat.');
    }
}
